<?php

ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "mail_templates.php";
// include "ct_mail_templates.php";
include "updated_ct_mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");
require_once('../phpMailer/PHPMailer.php');
require_once('../phpMailer/SMTP.php');
require_once('../phpMailer/Exception.php');

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/");
define("BASE_URL", "https://corporate.taxivaxi.com/");
define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 9649874123");  //Jana, Rekha

define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
define("TAXIVAXI_BUS_TRAIN_EMAILS", "jana.shinde@taxivaxi.in");
define("TV_SMS_API", "http://corporate.taxivaxi.com/api/sendSMS");

require '../../../vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;
use Aws\Exception\AwsException;
use Aws\S3\ObjectUploader;

define('AMAZON_BUCKET', 'aws-pdf-bucket');
define('AMAZON_REGION', 'us-east-2');
define('AMAZON_VERSION', '2006-03-01');
define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
define('AMAZON_SECRET', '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');

define("CROMA_API_BASE_URL", "https://demo");
if (!defined("TCS_CROMA_BASE_URL")) {
    define("TCS_CROMA_BASE_URL", "https://uat.chroma.tcsapps.com/t/tcsion.in/HCMUAT4/1");
}
if (!defined("TCS_CROMA_OAUTH2_URL")) {
    define("TCS_CROMA_OAUTH2_URL", "https://uat.chroma.tcsapps.com/oauth2/token");
}
if (!defined("TCS_CROMA_APITOKEN_URL")) {
    define("TCS_CROMA_APITOKEN_URL", rtrim(TCS_CROMA_BASE_URL, '/') . "/apitoken");
}
if (!defined("TCS_CROMA_BASIC_TOKEN")) {
    define("TCS_CROMA_BASIC_TOKEN", "UE5pcWhvVDRlbnRCYnY4Mm5Na3dMQlhpY1ZRYTpPc2xRZ2dCMXpUTW9fUFpvSFg5UnVOek9mQ2dh");
}
if (!defined("TCS_CROMA_USERNAME")) {
    define("TCS_CROMA_USERNAME", "tcsion@tcsion.in");
}
if (!defined("TCS_CROMA_PASSWORD")) {
    define("TCS_CROMA_PASSWORD", "Tcsion@2025");
}
if (!defined("TCS_CROMA_APITOKEN_USERNAME")) {
    define("TCS_CROMA_APITOKEN_USERNAME", "ION_000000");
}
if (!defined("TCS_CROMA_APITOKEN_PASSWORD")) {
    define("TCS_CROMA_APITOKEN_PASSWORD", "password");
}

include_once dirname(__FILE__) . '/../cancel_request_assignment_helper.php';


class BUS extends REST {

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

    public function get_base_url() {
        $base_url = "https://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on")
            $http = "https://";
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

    //---------------------------------------------------------------------//
    
    function createTicketHTML($rlt, $amount) {
        $amount = number_format($amount, 2);
        $pickup_city = $rlt['pickup_city'];
        $drop_city = $rlt['drop_city'];
        $pnr_no = $rlt['pnr_number'];
        $ticket_no = $rlt['ticket_number'];
        $bus_type_allocated = $rlt['bus_type_allocated'];
        $seat_no = $rlt['seat_number'];
        $boarding_point_taxivaxi = $rlt['boarding_point_taxivaxi'];
        $pickup_datetime_taxivaxi = $rlt['pickup_datetime_taxivaxi'];
        $boarding_date = date('d-m-Y', strtotime($pickup_datetime_taxivaxi));
        $boarding_time = date('h:i A', strtotime($pickup_datetime_taxivaxi));
        $booking_datetime = $rlt['taxivaxi_assign_time'];
        if (strtotime($booking_datetime) > strtotime($pickup_datetime_taxivaxi)) {
            $booking_datetime = $pickup_datetime_taxivaxi;
        }
        $booking_date = date('m/d/Y', strtotime($booking_datetime));
        $booking_time = date('h:i A', strtotime($booking_datetime));
        $operator_name = $rlt['operator_name'];
        $operator_contact = $rlt['operator_contact'];

        $no_of_seats = $rlt['no_of_seats'];

        /* $ts = strtotime($pickup_datetime_taxivaxi);
          $pickup_date = date('d-m-Y',$ts);
          $pickup_time = date('h:i A',$ts);
          $reporting_time = date('h:i A',$ts-1800);
          //$booking_date = date('d-m-Y',strtotime($rlt['taxivaxi_assign_time']));
          $booking_date = ''; */
        $html = '
				<!DOCTYPE HTML>
			<html>
			<head>
			<title></title>
			<meta name="" content="">
			<meta charset="UTF-8">
			</head>
			<body style="font-family: PT Sans; font-size: 10px; margin: 0px; padding: 0px;">
				<div>' . $booking_date . '</div>
				<table style="width: 640px; margin-right: 50px; margin-left: 50px" cellpadding="2px" cellspacing="2px">
					<tr>
						<td colspan="9" style="font-weight: bold; text-align: center; font-size: 15px">BAI Infosolutions Pvt. Ltd.</td>
					</tr>
					<tr>
						<td colspan="9" style="text-align: center;">Electronic Reservation Slip</td>
					</tr>
					<tr>
						<td colspan="9" style="font-weight: bold; text-align: center;">&nbsp;</td>
					</tr>
					<tr>
						<td colspan="2" style="font-weight: bold">' . $pickup_city . ' - ' . $drop_city . '</td>
						<td colspan="5">&nbsp;</td>
						<td colspan="2" style="text-align:right"><strong>PNR: &nbsp;&nbsp;' . $pnr_no . '</strong></td>
					</tr>
					<tr>
						<td colspan="9" style="border-top: solid 1px #1f1f1f">&nbsp;</td>
					</tr>
					<tr>
						<td>Ticket No.: </td>
						<td style="width: 100px">' . $ticket_no . '</td>
						<td colspan="3">&nbsp;</td>
						<td colspan="2">Booking Date: </td>
						<td colspan="2">' . date('d-m-Y', strtotime($booking_datetime)) . '</td>
					</tr>
					<tr>
						<td>From - To: </td>
						<td>' . $pickup_city . ' - ' . $drop_city . '</td>
						<td colspan="3">&nbsp;</td>
						<td colspan="2">Journey Date: </td>
						<td colspan="2" style="font-weight:bold; font-size:13px">' . $boarding_date . '</td>
					</tr>
					<tr>
						<td>Operator: </td>
						<td>' . $operator_name . '</td>
						<td colspan="3">&nbsp;</td>
						<td colspan="2">Boarding Time: </td>
						<td colspan="2" style="font-weight:bold; font-size:13px">' . $boarding_time . '</td>
					</tr>
					<tr>
						<td>No. of PAX: </td>
						<td>' . $no_of_seats . '</td>
						<td colspan="3">&nbsp;</td>
						<td colspan="2">Bus Type: </td>
						<td colspan="2">' . $bus_type_allocated . '</td>
	
					</tr>
					<tr>
						<td>Total Fare: </td>
						<td>' . $amount . '</td>
						<td colspan="7">&nbsp;</td>
					</tr>
					<tr>
						<td colspan="9" style="font-weight: bold; border-top: solid 1px #1f1f1f; width: 100%">Passenger Details</td>
					</tr>
					<tr style="font-weight: bold">
						<td colspan="3">Name</td>
						<td >Contact No</td>
						<td>&nbsp;</td>
						<td>Gender</td>
						<td>Age</td>
						<td>Seat No.</td>
						<td>&nbsp;</td>
						
					</tr>';

        foreach ($rlt['People'] as $peoples) {
            $html = $html . '<tr><td colspan="3">' . $peoples['people_name'] . '</td>
						<td >' . $peoples['people_contact'] . '</td>
						<td>&nbsp;</td>';
            if ($peoples['gender'] == '') {
                $html = $html . '<td>NA</td>';
            } else {
                $html = $html . '<td>' . $peoples['gender'] . '</td>';
            }
            if ($peoples['age'] == '') {
                $html = $html . '<td>NA</td>';
            } else {
                $html = $html . '<td>' . $peoples['age'] . '</td>';
            }
            $html = $html . '
						<td>' . $peoples['seat_no'] . '</td>
						<td>&nbsp;</td>	
									
					</tr>';
        }
        $html = $html . '<tr>
						<td colspan="9" style="font-weight: bold; border-top: solid 1px #1f1f1f">Boarding Point Address</td>
					</tr>
					<tr>
						<td colspan="9">Location: ' . $boarding_point_taxivaxi . '</td>
					</tr>
					<tr>
						<td colspan="9">Contact Numbers: ' . $operator_contact . '</td>
					</tr>
					<tr>
						<td colspan="9" style="border-top: solid 1px #1f1f1f">&nbsp;</td>
					</tr>
					<tr>
						<td colspan="9">
							Note: Printout of this ticket has to be produced at the time of boarding. Please be present atleast 15 mins prior to time of departure at the boarding point.
						</td>
					</tr>
					<tr>
						<td colspan="9" style="border-top: solid 1px #1f1f1f">&nbsp;</td>
					</tr>
					<tr>
						<td colspan="9">
							<strong>Terms and conditions:</strong><br>
			BAI Infosolutions is responsible for: <br>(1) Issuing valid ticket (a ticket that will be accepted by the bus operators or their network)<br>(2) Providing refund & support in case of	cancellations.<br><br>
			BAI Infosolutions is not responsible for: <br>(1) Bus not departing or reaching on time <br>(2) The bus operator\'s employees being rude.<br>(3) Bus seats etc. not being upto expectation of the customer <br>(4) The bus operator cancelling the trip due to unavoidable reasons <br>(5) Stolen/Lost/Damaged baggage during the journey <br>(6) Bus
			operator changing allotted seat at the last moment to accomodate a lady/child <br>(7) Customer waiting at the wrong boarding point or getting delayed in reaching the
			boarding point <br>(8) Bus operator changing the boarding point and/or using a pickup vehicle at the boarding point to take customer to the bus departure point.<br><br>
			The arrival and departure time on the ticket is tentative. However, bus will not leave the source before scheduled departure.Passengers are required to furnish a
			valid identity proof (driving license, student/company card, Passport, PAN or Voter id). Failing to do so can result in boarding being denied by the bus operator.
						</td>
					</tr>
				</table>
	
			</body>
			</html>';
        return $html;
    }

    function createCotravTicketHTML($rlt, $amount) {
        $amount = number_format($amount, 2);
        $pickup_city = $rlt['pickup_city'];
        $drop_city = $rlt['drop_city'];
        $pnr_no = $rlt['pnr_number'];
        $ticket_no = $rlt['ticket_number'];
        $bus_type_allocated = $rlt['bus_type_allocated'];
        $seat_no = $rlt['seat_number'];
        $boarding_point_taxivaxi = $rlt['boarding_point_taxivaxi'];
        $pickup_datetime_taxivaxi = $rlt['pickup_datetime_taxivaxi'];
        $boarding_date = date('d-m-Y', strtotime($pickup_datetime_taxivaxi));
        $boarding_time = date('h:i A', strtotime($pickup_datetime_taxivaxi));
        $booking_datetime = $rlt['taxivaxi_assign_time'];
        if (strtotime($booking_datetime) > strtotime($pickup_datetime_taxivaxi)) {
            $booking_datetime = $pickup_datetime_taxivaxi;
        }
        $booking_date = date('m/d/Y', strtotime($booking_datetime));
        $booking_time = date('h:i A', strtotime($booking_datetime));
        $operator_name = $rlt['operator_name'];
        $operator_contact = $rlt['operator_contact'];

        $no_of_seats = $rlt['no_of_seats'];
        
        $admin_id = $rlt['admin_id'];
        $billing_entity = $rlt['billing_entity'];
        
        
        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);

        /* $ts = strtotime($pickup_datetime_taxivaxi);
          $pickup_date = date('d-m-Y',$ts);
          $pickup_time = date('h:i A',$ts);
          $reporting_time = date('h:i A',$ts-1800);
          //$booking_date = date('d-m-Y',strtotime($rlt['taxivaxi_assign_time']));
          $booking_date = ''; */
        $html = '
				<!DOCTYPE HTML>
			<html>
			<head>
			<title></title>
			<meta name="" content="">
			<meta charset="UTF-8">
			</head>
			<body style="font-family: PT Sans; font-size: 10px; margin: 0px; padding: 0px;">
				<div>' . $booking_date . '</div>
				<table style="width: 640px; margin-right: 50px; margin-left: 50px" cellpadding="2px" cellspacing="2px">
					<tr>
						<td colspan="9" style="font-weight: bold; text-align: center; font-size: 15px">'.$email_content_details['company_name'].'</td>
					</tr>
					<tr>
						<td colspan="9" style="text-align: center;">Electronic Reservation Slip</td>
					</tr>
					<tr>
						<td colspan="9" style="font-weight: bold; text-align: center;">&nbsp;</td>
					</tr>
					<tr>
						<td colspan="2" style="font-weight: bold">' . $pickup_city . ' - ' . $drop_city . '</td>
						<td colspan="5">&nbsp;</td>
						<td colspan="2" style="text-align:right"><strong>PNR: &nbsp;&nbsp;' . $pnr_no . '</strong></td>
					</tr>
					<tr>
						<td colspan="9" style="border-top: solid 1px #1f1f1f">&nbsp;</td>
					</tr>
					<tr>
						<td>Ticket No.: </td>
						<td style="width: 100px">' . $ticket_no . '</td>
						<td colspan="3">&nbsp;</td>
						<td colspan="2">Booking Date: </td>
						<td colspan="2">' . date('d-m-Y', strtotime($booking_datetime)) . '</td>
					</tr>
					<tr>
						<td>From - To: </td>
						<td>' . $pickup_city . ' - ' . $drop_city . '</td>
						<td colspan="3">&nbsp;</td>
						<td colspan="2">Journey Date: </td>
						<td colspan="2" style="font-weight:bold; font-size:13px">' . $boarding_date . '</td>
					</tr>
					<tr>
						<td>Operator: </td>
						<td>' . $operator_name . '</td>
						<td colspan="3">&nbsp;</td>
						<td colspan="2">Boarding Time: </td>
						<td colspan="2" style="font-weight:bold; font-size:13px">' . $boarding_time . '</td>
					</tr>
					<tr>
						<td>No. of PAX: </td>
						<td>' . $no_of_seats . '</td>
						<td colspan="3">&nbsp;</td>
						<td colspan="2">Bus Type: </td>
						<td colspan="2">' . $bus_type_allocated . '</td>
	
					</tr>
					<tr>
						<td>Total Fare: </td>
						<td>' . $amount . '</td>
						<td colspan="7">&nbsp;</td>
					</tr>
					<tr>
						<td colspan="9" style="font-weight: bold; border-top: solid 1px #1f1f1f; width: 100%">Passenger Details</td>
					</tr>
					<tr style="font-weight: bold">
						<td colspan="3">Name</td>
						<td >Contact No</td>
						<td>&nbsp;</td>
						<td>Gender</td>
						<td>Age</td>
						<td>Seat No.</td>
						<td>&nbsp;</td>
						
					</tr>';

        foreach ($rlt['People'] as $peoples) {
            $html = $html . '<tr><td colspan="3">' . $peoples['people_name'] . '</td>
						<td >' . $peoples['people_contact'] . '</td>
						<td>&nbsp;</td>';
            if ($peoples['gender'] == '') {
                $html = $html . '<td>NA</td>';
            } else {
                $html = $html . '<td>' . $peoples['gender'] . '</td>';
            }
            if ($peoples['age'] == '') {
                $html = $html . '<td>NA</td>';
            } else {
                $html = $html . '<td>' . $peoples['age'] . '</td>';
            }
            $html = $html . '
						<td>' . $peoples['seat_no'] . '</td>
						<td>&nbsp;</td>	
									
					</tr>';
        }
        $html = $html . '<tr>
						<td colspan="9" style="font-weight: bold; border-top: solid 1px #1f1f1f">Boarding Point Address</td>
					</tr>
					<tr>
						<td colspan="9">Location: ' . $boarding_point_taxivaxi . '</td>
					</tr>
					<tr>
						<td colspan="9">Contact Numbers: ' . $operator_contact . '</td>
					</tr>
					<tr>
						<td colspan="9" style="border-top: solid 1px #1f1f1f">&nbsp;</td>
					</tr>
					<tr>
						<td colspan="9">
							Note: Printout of this ticket has to be produced at the time of boarding. Please be present atleast 15 mins prior to time of departure at the boarding point.
						</td>
					</tr>
					<tr>
						<td colspan="9" style="border-top: solid 1px #1f1f1f">&nbsp;</td>
					</tr>
					<tr>
						<td colspan="9">
							<strong>Terms and conditions:</strong><br>
			'.$email_content_details['from_email_name'].' is responsible for: <br>(1) Issuing valid ticket (a ticket that will be accepted by the bus operators or their network)<br>(2) Providing refund & support in case of	cancellations.<br><br>
			'.$email_content_details['from_email_name'].' is not responsible for: <br>(1) Bus not departing or reaching on time <br>(2) The bus operator\'s employees being rude.<br>(3) Bus seats etc. not being upto expectation of the customer <br>(4) The bus operator cancelling the trip due to unavoidable reasons <br>(5) Stolen/Lost/Damaged baggage during the journey <br>(6) Bus
			operator changing allotted seat at the last moment to accomodate a lady/child <br>(7) Customer waiting at the wrong boarding point or getting delayed in reaching the
			boarding point <br>(8) Bus operator changing the boarding point and/or using a pickup vehicle at the boarding point to take customer to the bus departure point.<br><br>
			The arrival and departure time on the ticket is tentative. However, bus will not leave the source before scheduled departure.Passengers are required to furnish a
			valid identity proof (driving license, student/company card, Passport, PAN or Voter id). Failing to do so can result in boarding being denied by the bus operator.
						</td>
					</tr>
				</table>
	
			</body>
			</html>';
        return $html;
    }

    public function createPDF($rlt, $html) {
        $reference_no = $rlt['reference_no'];
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor($rlt['operator_name']);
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
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

        // set image scale factor
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // set some language-dependent strings (optional)
        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
            require_once(dirname(__FILE__) . '/lang/eng.php');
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
        if ($image_name)
            $img_name = $image_name . "." . $image_ext;
        else
            $img_name = time() . "." . $image_ext;
        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/bus_tickets/";
        //$output_path = "C:\\xampp\\htdocs\\business.tv\\public_html\\sxlsx\\bus_tickets\\";
        $pdf->Output($output_path . $reference_no . '.pdf', 'F');

        //============================================================+
        // END OF FILE
        //============================================================+
        $pdf_url = $this->get_image_url() . "bus_tickets/" . $reference_no . '.pdf';
        return $pdf_url;
    }

    private function addBusTicket() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters
        $invoice_id = $this->_request['invoice_id'];
        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];
        $ticket_url = $this->_request['ticket_url'];

        try {
            /* $img_name = $this->save_image($img_string,$img_ext,'bus_tickets',$invoice_id);
              $image_url = BASE_URL_IMG."images/bus_tickets/".$img_name; */
            $query = "update bus_invoice set ticket = '$ticket_url' where id = '$invoice_id'";
            mysqli_query($this->db, $query);

            $result = array('invoice_id' => $invoice_id, 'image' => $ticket_url);
            $result = array('access_token' => $token_id, 'invoice' => $result);
            $success = array('success' => "1", 'message' => "BUS Ticket added successfully", 'error' => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function addVendorTicket() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters
        $invoice_id = $this->_request['invoice_id'];
        $vendor_ticket = $this->_request['vendor_ticket'];

        try {
            $query = "update bus_invoice set vendor_ticket = '$vendor_ticket' where id = '$invoice_id'";
            mysqli_query($this->db, $query);

            $result = array('invoice_id' => $invoice_id, 'image' => $vendor_ticket);
            $result = array('access_token' => $token_id, 'invoice' => $result);
            $success = array('success' => "1", 'message' => "Vendor Ticket Added Successfully!!!", 'error' => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAdminBusBookingReport() {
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
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];
        $ass_code = $this->_request['ass_code'];
        $people_id = $this->_request['people_id'];

        try {
            $query = "SELECT b.id,b.billing_entity,
					b.reference_no as booking_id,b.assessment_city,b.pickup_city,b.drop_city,b.booking_datetime,b.assessment_code,b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.pickup_datetime_taxivaxi,b.time_range,b.bus_type_priority_1,bus_type_allocated,b.is_invoice,g.group_name,g.zone_name,ga.name `approver2_name`, b.pnr_number, b.taxivaxi_comment, b.auth_reject_reason, b.reason_of_booking, b.preferred_bus, b.boarding_point, b.boarding_point_taxivaxi, 
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge,i.tax 'tax_on_cancellation',i.is_auto_cleared_by_spoc,bill.bill_reference_no
					from bus_bookings `b`
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id";
					
					if($people_id)

        			{
        
        				$query .= " left join people_bus_bookings `pb` on pb.booking_id = b.id";
        
        			}
					$query .= " INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join bus_invoice i on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.admin_id = '$admin_id'";
					
				if($spoc_id)

    			{
    
    				$query .= " and b.user_id = '$spoc_id'";
    
    			}
					
				if($people_id)

    			{
    
    				$query .= " and pb.people_id = '$people_id'";
    
    			}

            if ($from_date && $to_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
                else
                    $query .= " and b.date_of_journey between '$from_date' and '$to_date'";
            } elseif ($from_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.booking_datetime between '$from_date' and now()";
                else
                    $query .= " and b.date_of_journey between '$from_date' and now()";
            }

            if ($ass_code) {
                $query .= " and b.assessment_code = '$ass_code'";
            }
            if ($is_invoice) {  //For invoice report
                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";
            }
            $query .= " order by b.id asc";
            
            // echo $query;die;

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    /* if($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1')
                      continue;
                      if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                      continue; */

                    $rlt2 = array();

                    if($admin_id == '1'){

                        $rlt2['Booking ID'] = '';
                        $rlt2['Assessment Code'] = '';
                        $rlt2['Assessment City'] = '';
                        $rlt2['Zone'] = '';
                        $rlt2['Group Name'] = '';
                        $rlt2['Subgroup Name'] = '';
                        $rlt2['SPOC Name'] = '';
                        $rlt2['Passengers'] = '';
                        $rlt2['Booking Date'] = '';
                        $rlt2['Booking Time'] = '';
                        $rlt2['SPOC Status'] = '';
                        $rlt2['Approver Name'] = '';
                        $rlt2['Approved Date'] = '';
                        $rlt2['Approved Time'] = '';
                        $rlt2['Approver Status'] = '';
                        $rlt2['Pickup City'] = '';
                        $rlt2['Drop City'] = '';
                        $rlt2['Preferred Boarding Point'] = '';
                        $rlt2['Preferred Bus'] = '';
                        $rlt2['SPOC Remark'] = '';
                        $rlt2['Journey Date'] = '';
                        $rlt2['Journey Time'] = '';
                        $rlt2['TaxiVaxi Status'] = '';
                        $rlt2['Assign Date'] = '';
                        $rlt2['Assign Time'] = '';
                        $rlt2['Rejected By'] = '';
                        $rlt2['Reject Reason'] = '';
                        $rlt2['Reject Date'] = '';
                        $rlt2['Reject Time'] = '';
                        $rlt2['Current Booking Status'] = '';
                        $rlt2['Bus Type Allocated'] = '';
                        $rlt2['PNR Number'] = '';
                        $rlt2['Ticket Price'] = '';
                        $rlt2['Cancellation Charge'] = 'NA';
                        $rlt2['Service Tax on Cancellation'] = 'NA';
                        $rlt2['Management Fee'] = '';
                        $rlt2['GST'] = '';
                        $rlt2['Sub Total'] = '';
                        $rlt2['Is Auto Approved'] = '';
                        $rlt2['Bill ID'] = '';
    
                        $rlt2['Booking ID'] = $rlt['booking_id'];
                        $rlt2['Assessment Code'] = $rlt['assessment_code'];
                        $rlt2['Assessment City'] = $rlt['assessment_city'];
                        $rlt2['Pickup City'] = $rlt['pickup_city'];
                        $rlt2['Drop City'] = $rlt['drop_city'];
                        $rlt2['Preferred Boarding Point'] = $rlt['boarding_point'];
                        $rlt2['Preferred Bus'] = $rlt['preferred_bus'];
                        $rlt2['SPOC Remark'] = $rlt['reason_of_booking'];
                        $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                        $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                        if ($rlt['pickup_datetime_taxivaxi']) {
                            $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                            $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                        } else {
                            $time_range = $rlt['time_range'];
                            $journey_datetime = explode("::", $time_range)[1];
                            $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                            $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                        }

                        switch ($rlt['status_spoc']) {
                            case '1': {
                                    $rlt2['SPOC Status'] = 'Active';
                                    break;
                                }
                            case '2': {
                                    $rlt2['SPOC Status'] = 'Cancelled';
                                    break;
                                }
                        }
                        
                        switch ($rlt['status_employee']) {
                            case '1': {
                                    $rlt2['Employee Status'] = 'Active';
                                    break;
                                }
                            case '2': {
                                    $rlt2['Employee Status'] = 'Cancelled';
                                    break;
                                }
                        }
    
                        /* $rlt2['SPOC Cancel Date'] = "";
                          $rlt2['SPOC Cancel Time'] = "";
    
                          if($rlt['spoc_cancel_date'])
                          {
                          $rlt2['SPOC Cancel Date'] = explode(' ',$rlt['spoc_cancel_date'])[0];
                          $rlt2['SPOC Cancel Time'] = explode(' ',$rlt['spoc_cancel_date'])[1];
                          } */
    
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
                            $rlt2['Approver Status'] = 'No Action';
                        }
                        if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
                            $rlt2['Approver Status'] = 'Approved';
                            if ($rlt['status_auth1'] == '1')
                                $rlt2['Approver Name'] = $rlt['approver1_name'];
                            else
                                $rlt2['Approver Name'] = $rlt['approver2_name'];
                        }
                        if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                            $rlt2['Approver Status'] = 'Cancelled';
                        }
    
                        $rlt2['Approved Date'] = "";
                        $rlt2['Approved Time'] = "";
                        $rlt2['Reject Date'] = "";
                        $rlt2['Reject Time'] = "";
    
                        if ($rlt['auth_accept_time']) {
                            $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                            $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                        }
    
                        if ($rlt2['Approved Date'] == '1970-01-01' || $rlt2['Approved Date'] == '0000-00-00') {
                            $rlt2['Approved Date'] = 'NA';
                            $rlt2['Approved Time'] = 'NA';
                        }
    
                        if ($rlt['auth_reject_time']) {
                            $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
                            $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];
                        }
    
                        if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                            if ($rlt['status_auth1'] == '2')
                                $rlt2['Rejected By'] = $rlt['approver1_name'];
                            else
                                $rlt2['Rejected By'] = $rlt['approver2_name'];
    
                            $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
                        } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                            $rlt2['Rejected By'] = "TaxiVaxi";
                            $rlt2['Reject Date'] = explode(' ', $rlt['taxivaxi_reject_time'])[0];
                            $rlt2['Reject Time'] = explode(' ', $rlt['taxivaxi_reject_time'])[1];
                            $rlt2['Reject Reason'] = $rlt['taxivaxi_comment'];
                        }
    
                        switch ($rlt['status_auth_taxivaxi']) {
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
                        }

                        if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_spoc'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
                            $rlt2['Current Booking Status'] = 'Cancelled';
                        elseif ($rlt['status_auth_taxivaxi'] == '1')
                            $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
                        elseif ($rlt['status_auth_taxivaxi'] == '3')
                            $rlt2['Current Booking Status'] = 'Assigned';
                        elseif ($rlt['status_auth_taxivaxi'] == '0') {
                            if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                                $rlt2['Current Booking Status'] = 'Pending | Approver';
                            else
                                $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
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
                        $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
    
                        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                            $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
                        }

                        $passenger_names = rtrim($passenger_names, ", ");
                        $rlt2['Passengers'] = $passenger_names;
                        
                        $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                        $rlt2['PNR Number'] = $rlt['pnr_number'];
                        $rlt2['Ticket Price'] = $rlt['total'];
                        if (($rlt2['SPOC Status'] == 'Cancelled' || $rlt2['Approver1 Status'] == 'Cancelled' || $rlt2['Approver2 Status'] == 'Cancelled') && $rlt['is_invoice'] == '1') {
                            $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                            $rlt2['Service Tax on Cancellation'] = $rlt['tax_on_cancellation'];
                        } else {
                            $rlt2['Cancellation Charge'] = 'NA';
                            $rlt2['Service Tax on Cancellation'] = 'NA';
                        }
                        $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                        $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                        $rlt2['Sub Total'] = $rlt['sub_total'];
    
                        $rlt2['Is Auto Approved'] = 'NA';
                        if ($rlt['is_auto_cleared_by_spoc'] == '1')
                            $rlt2['Is Auto Approved'] = 'Yes';
                        elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
                            $rlt2['Is Auto Approved'] = 'No';
    
                        $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                        array_push($result, $rlt2);
                    }else{
                        $rlt2['Booking ID'] = '';
    
                        $rlt2['Billing Entity'] = '';
    
                        $rlt2['Booking Status'] = '';
    
                        $rlt2['Booking Date'] = '';
    
                        $rlt2['Project Code'] = '';
                        
                        $rlt2['Pickup City'] = '';
                        
                        $rlt2['Drop City'] = '';
    
                        $rlt2['SPOC Name'] = '';
                        
                        $rlt2['Passenger Names'] = '';
                        
                        $rlt2['Passenger Contacts'] = '';
                        
                        $rlt2['Bus Type Allocated'] = '';
                        
                        $rlt2['Journey Date'] = '';
                        
                        $rlt2['Journey Time'] = '';
                        
                        $rlt2['Ticket Price'] = '';
                        
                        $rlt2['Cancellation Charge'] = '';
                        
                        $rlt2['Service Tax on Cancellation'] = '';
                        
                        $rlt2['Management Fee'] = '';
                        
                        $rlt2['GST'] = '';
                        
                        $rlt2['Sub Total'] = '';
                        
                        $rlt2['Remark'] = '';
                        
                        
                        
                        $rlt2['Booking ID'] = mysqli_escape_string($this->db, $rlt['booking_id']);
                        
                        $rlt2['Billing Entity'] = mysqli_escape_string($this->db, $rlt['billing_entity']);
                        
                        if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_spoc'] == '2' || $rlt['status_employee'] == '2')
                            $rlt2['Booking Status'] = 'Cancelled By Client';
                        elseif($rlt['status_auth_taxivaxi'] == '2')
                            $rlt2['Booking Status'] = 'Cancelled By Vendor';
                        elseif ($rlt['status_auth_taxivaxi'] == '1')
                            $rlt2['Booking Status'] = 'Accepted By Vendor';
                        elseif ($rlt['status_auth_taxivaxi'] == '3')
                            $rlt2['Booking Status'] = 'Assigned';
                        elseif ($rlt['status_auth_taxivaxi'] == '0') {
                            if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                                $rlt2['Booking Status'] = 'Pending from Client';
                            else
                                $rlt2['Booking Status'] = 'Pending from Vendor';
                        }

                        
    
                        $rlt2['Booking Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[0]);
                        
                        $rlt2['Project Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);
                        
                        $rlt2['Pickup City'] = $rlt['pickup_city'];
                        
                        $rlt2['Drop City'] = $rlt['drop_city'];
    
                        $rlt2['SPOC Name'] = mysqli_escape_string($this->db, $rlt['user_name']);;
                        
                        $booking_id = $rlt['id'];
    
                        $passenger_names = '';
                        
                        $passenger_contact = '';
    
                        $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_contact from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
    
                        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
    
                            $passenger_names .= $rlt3['people_name'] . ", ";
                            
                            $passenger_contact .= $rlt3['people_contact'] . ", ";
    
                        }
    
                        $passenger_names = rtrim($passenger_names, ", ");
                        
                        $passenger_contact = rtrim($passenger_contact, ", ");
    
                        $rlt2['Passenger Names'] = mysqli_escape_string($this->db, $passenger_names);
                        
                        $rlt2['Passenger Contacts'] = mysqli_escape_string($this->db, $passenger_contact);
                        
                        $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                        
                        if ($rlt['pickup_datetime_taxivaxi']) {
                            $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                            $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                        } else {
                            $time_range = $rlt['time_range'];
                            $journey_datetime = explode("::", $time_range)[1];
                            $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                            $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                        }
                        
                        
                        $rlt2['Ticket Price'] = $rlt['total'];
                        if (($rlt['status_spoc'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') && $rlt['is_invoice'] == '1') {
                            $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                            $rlt2['Service Tax on Cancellation'] = $rlt['tax_on_cancellation'];
                        } else {
                            $rlt2['Cancellation Charge'] = 'NA';
                            $rlt2['Service Tax on Cancellation'] = 'NA';
                        }
                        $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                        $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                        $rlt2['Sub Total'] = $rlt['sub_total'];
    
                        $rlt2['Remark'] = '';
                        
                        array_push($result, $rlt2);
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

    private function getTaxiVaxiBusBookingReport() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $is_invoice = $this->_request['is_invoice'];
        $invoice_status = $this->_request['invoice_status'];
        $admin_id = $this->_request['admin_id'];
        /* $subgroup_id = $this->_request['subgroup_id'];
          $spoc_id = $this->_request['spoc_id']; */
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        /* $response = array('success' => "0", 'error' => 'Data Taken');
          $this->response($this->json($response),200); */

        try {
            $query = "SELECT b.reference_no as booking_id,b.operator_name,b.operator_contact,b.pickup_city,b.drop_city,b.booking_datetime,b.assessment_code,b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.pickup_datetime_taxivaxi,b.time_range,b.bus_type_priority_1,bus_type_allocated,g.group_name,ga.name `approver2_name`,sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc from bus_bookings `b`
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join bus_invoice i on i.booking_id = b.id where 1";

            if ($from_date) {
                $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and now()";
            }
            if ($from_date && $to_date) {
                $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
            }
            if ($is_invoice) {  //For invoice report
                $query .= " and b.is_invoice = 1";
            }
            $query .= " order by b.id asc";

            /* $response = array('success' => "0", 'error' => $query);
              $this->response($this->json($response),200); */

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $booking_id = $rlt['booking_id'];
                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $rlt2['Operator Name'] = $rlt['operator_name'];
                    $rlt2['Operator Contact'] = $rlt['operator_contact'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Pickup City'] = $rlt['pickup_city'];
                    $rlt2['Drop City'] = $rlt['drop_city'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    if ($rlt['pickup_datetime_taxivaxi']) {
                        $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                        $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                    } else {
                        $time_range = $rlt['time_range'];
                        $journey_datetime = explode("::", $time_range)[1];
                        $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                        $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                    }

                   
                    $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                    $rlt2['Approver2 Name'] = $rlt['approver2_name'];

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }

                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    
                    $passengers = array();
                    $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;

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

    private function getSpocBusBookingReport() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkEmployee($token_id);
        $is_invoice = $this->_request['is_invoice'];
        $invoice_status = $this->_request['invoice_status'];
        $group_id = $this->_request['group_id'];
        $subgroup_id = $this->_request['subgroup_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        try {
            $query = "SELECT b.assessment_city, b.reason_of_booking, 
					b.reference_no as booking_id,b.pickup_city,b.drop_city,b.booking_datetime,b.assessment_code,b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.pickup_datetime_taxivaxi,b.time_range,b.bus_type_priority_1,bus_type_allocated,g.group_name,ga.name `approver2_name`,
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, p.people_name, p.people_cid
					from bus_bookings `b`
					INNER join users `u` on u.id = b.user_id
					left join people `p` on p.id = b.people_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join bus_invoice i on i.booking_id = b.id
					where b.user_id = '$spoc_id'";

            if ($from_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.booking_datetime between '$from_date' and now()";
                else
                    $query .= " and b.date_of_journey between '$from_date' and now()";
            }
            if ($from_date && $to_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
                else
                    $query .= " and b.date_of_journey between '$from_date' and '$to_date'";
            }
            if ($is_invoice) {  //For invoice report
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
                    $rlt2['Booking Remarks'] = $rlt['reason_of_booking'];
                    $rlt2['Pickup City'] = $rlt['pickup_city'];
                    $rlt2['Drop City'] = $rlt['drop_city'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    if ($rlt['pickup_datetime_taxivaxi']) {
                        $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                        $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                    } else {
                        $time_range = $rlt['time_range'];
                        $journey_datetime = explode("::", $time_range)[1];
                        $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                        $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                    }

                    switch ($rlt['status_spoc']) {
                        case '1': {
                                $rlt2['SPOC Status'] = 'Active';
                                break;
                            }
                        case '2': {
                                $rlt2['SPOC Status'] = 'Cancelled';
                                break;
                            }
                    }
                    
                    switch ($rlt['status_employee']) {
                        case '1': {
                                $rlt2['Employee Status'] = 'Active';
                                break;
                            }
                        case '2': {
                                $rlt2['Employee Status'] = 'Cancelled';
                                break;
                            }
                    }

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

                    switch ($rlt['status_auth1']) {
                        case '0': {
                                $rlt2['Approver1 Status'] = 'No Action';
                                break;
                            }
                        case '1': {
                                $rlt2['Approver1 Status'] = 'Approved';
                                break;
                            }
                        case '2': {
                                $rlt2['Approver1 Status'] = 'Cancelled';
                                break;
                            }
                    }

                    $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                    switch ($rlt['status_auth2']) {
                        case '0': {
                                $rlt2['Approver2 Status'] = 'No Action';
                                break;
                            }
                        case '1': {
                                $rlt2['Approver2 Status'] = 'Approved';
                                break;
                            }
                        case '2': {
                                $rlt2['Approver2 Status'] = 'Cancelled';
                                break;
                            }
                    }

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

                    switch ($rlt['status_auth_taxivaxi']) {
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
                    }

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }

                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Passenger'] = $rlt['people_name'] . " (" . $rlt['people_cid'] . ")";
                    $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    if ($rlt['is_auto_cleared_by_spoc'] == '1')
                        $rlt2['Is Auto Approved'] = 'Yes';
                    else
                        $rlt2['Is Auto Approved'] = 'No';
                    array_push($result, $rlt2);
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $spoc_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllAuthtwoBusInvoices() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $type_id = $this->_request['type'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					b.*, a.corporate_code,
					i.sub_total `bill_amount`, i.bill_id,
					u.user_cid, u.user_name
					from bus_bookings `b`
					left join bus_invoice `i` on b.invoice_id = i.id
					INNER join admins `a` on b.admin_id = a.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on g.authenticater_id = ga.id
					where ga.id = '$auth_id' and i.status = '$type_id'
					order by b.id desc;");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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

    private function getAllSpocBusInvoices() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $employee_id = $this->checkEmployee($token_id);
        try {
            $sql;
            if ($type != 3) {
                $sql = mysqli_query($this->db, "SELECT
						b.*,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled,
						p.people_cid `user_cid`, p.people_name `user_name`,
						a.corporate_code
						from bus_bookings `b`
						left join bus_invoice `i` on b.invoice_id = i.id
						left join people `p` on b.people_id = p.id
						left join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1  and b.user_id = '$employee_id' and i.status = '$type'
						order by b.id desc");
            } else {
                $sql = mysqli_query($this->db, "SELECT
						b.*,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,
						u.user_cid, u.user_name,
						a.corporate_code
						from bus_bookings `b`
						left join bus_invoice `i` on b.invoice_id = i.id
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1  and b.user_id = '$employee_id' and ((i.status = '3') or (i.status = '1' and i.previous_status = '3') or (i.status = '1' and i.previous_status = '7') or (i.status=7))
						order by b.id desc");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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

    function getData($query) {
        $result = mysqli_query($this->db, $query);
        $data = array();
        foreach ($result as $row) {
            $data[] = $row;
        }
        return $data;
    }

    private function getAllAdminBusBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $pending_invoices = array();

        try {
            $query = "CALL `AllAdminBusBookings`($admin_id)";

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
                    $rlt['is_cancel_request_raised'] = '0';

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
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                    }
                    $date_of_journey = $rlt['date_of_journey'];
                    if (($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') && $rlt['is_invoice'] == '1' && $rlt['admin_id'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                $pending_invoices[] = $rlt['id'];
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
                            case '9':
                                $rlt['booking_type'] = 'pending_billing_approval';
                                break;
                        }
                    }elseif ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    }else if ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                $pending_invoices[] = $rlt['id'];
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
                            case '9':
                                $rlt['booking_type'] = 'pending_billing_approval';
                                break;
                        }
                    } elseif (time() < (strtotime($date_of_journey) + 43200)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }

                    if($rlt['admin_id'] == '1' && $rlt['is_assign'] == '1' && ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')){
                       $rlt['booking_invoice_status']='Invoice Cancelled'; 
                    }else{
                        $rlt['booking_invoice_status']='';
                    }

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);
                }

                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    $extra_result = mysqli_store_result($this->db);
                    if ($extra_result) {
                        mysqli_free_result($extra_result);
                    }
                }

                $booking_ids = array();
                    foreach ($result as $booking_row) {
                        if (isset($booking_row['id']) && intval($booking_row['id']) > 0) {
                            $booking_ids[intval($booking_row['id'])] = intval($booking_row['id']);
                        }
                    }
                    
                    // set defaults first
                    foreach ($result as $result_key => $booking_row) {
                        $result[$result_key]['is_cancel_request_raised'] = '0';
                        $result[$result_key]['cancel_request_raised_by_name'] = '';
                        $result[$result_key]['cancel_request_raised_at'] = '';
                        $result[$result_key]['cancel_request_reason'] = '';
                    }
                    
                    if (count($booking_ids) > 0) {
                        $booking_ids_csv = implode(',', $booking_ids);
                        $sql_cancel_requests = mysqli_query($this->db, "SELECT fcr.booking_id, fcr.reason, fcr.created_at,
                                CASE
                                    WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                    ELSE ''
                                END `requested_by_name`
                            from bus_cancel_requests `fcr`
                            where fcr.booking_id IN ($booking_ids_csv) AND fcr.request_status IN ('REQUESTED','PROCESSING')
                            ORDER BY fcr.created_at DESC");
                    
                        $cancel_request_details = array();
                        if ($sql_cancel_requests && mysqli_num_rows($sql_cancel_requests) > 0) {
                            while ($cancel_request = mysqli_fetch_array($sql_cancel_requests, MYSQLI_ASSOC)) {
                                $cr_booking_id = intval($cancel_request['booking_id']);
                                // ORDER BY created_at DESC above, so the first row seen per booking_id is the latest request
                                if (!isset($cancel_request_details[$cr_booking_id])) {
                                    $cancel_request_details[$cr_booking_id] = array(
                                        'raised_by_name' => isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '',
                                        'raised_at'      => isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '',
                                        'reason'         => isset($cancel_request['reason']) ? $cancel_request['reason'] : '',
                                    );
                                }
                            }
                        }
                    
                        foreach ($result as $result_key => $booking_row) {
                            $row_booking_id = isset($booking_row['id']) ? intval($booking_row['id']) : 0;
                            if (isset($cancel_request_details[$row_booking_id])) {
                                $result[$result_key]['is_cancel_request_raised'] = '1';
                                $result[$result_key]['cancel_request_raised_by_name'] = $cancel_request_details[$row_booking_id]['raised_by_name'];
                                $result[$result_key]['cancel_request_raised_at'] = $cancel_request_details[$row_booking_id]['raised_at'];
                                $result[$result_key]['cancel_request_reason'] = $cancel_request_details[$row_booking_id]['reason'];
                            }
                        }
                    }

                $result = array('access_token' => $token_id, 'Bookings' => $result, 'PendingInvoices' => $pending_invoices);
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

    private function getAllSPOCBusBookings() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkEmployee($token_id);

        try {
            $query = "CALL `AllSPOCBusBookings`($spoc_id)";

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
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    }

                    switch ($status_taxivaxi) {
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                        case '5': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                    }
                    $date_of_journey = $rlt['date_of_journey'];
                    
                    if(($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') && $rlt['is_invoice'] == '1' && $rlt['admin_id'] == '1'){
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
                    }elseif ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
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
                    } elseif (time() < (strtotime($date_of_journey) + 86400)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }
                    
                    
                    if($rlt['admin_id'] == '1' && $rlt['is_assign'] == '1' && ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')){
                       $rlt['booking_invoice_status']='Invoice Cancelled'; 
                    }else{
                        $rlt['booking_invoice_status']='';
                    }

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($date_of_journey) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
                }

                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    $extra_result = mysqli_store_result($this->db);
                    if ($extra_result) {
                        mysqli_free_result($extra_result);
                    }
                }

                $booking_ids = array();
                foreach ($result as $booking_row) {
                    if (isset($booking_row['id']) && intval($booking_row['id']) > 0) {
                        $booking_ids[intval($booking_row['id'])] = intval($booking_row['id']);
                    }
                }
                
                // set defaults first
                foreach ($result as $result_key => $booking_row) {
                    $result[$result_key]['is_cancel_request_raised'] = '0';
                    $result[$result_key]['cancel_request_raised_by_name'] = '';
                    $result[$result_key]['cancel_request_raised_at'] = '';
                    $result[$result_key]['cancel_request_reason'] = '';
                }
                
                if (count($booking_ids) > 0) {
                    $booking_ids_csv = implode(',', $booking_ids);
                    $sql_cancel_requests = mysqli_query($this->db, "SELECT fcr.booking_id, fcr.reason, fcr.created_at,
                            CASE
                                WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                ELSE ''
                            END `requested_by_name`
                        from bus_cancel_requests `fcr`
                        where fcr.booking_id IN ($booking_ids_csv) AND fcr.request_status IN ('REQUESTED','PROCESSING')
                        ORDER BY fcr.created_at DESC");
                
                    $cancel_request_details = array();
                    if ($sql_cancel_requests && mysqli_num_rows($sql_cancel_requests) > 0) {
                        while ($cancel_request = mysqli_fetch_array($sql_cancel_requests, MYSQLI_ASSOC)) {
                            $cr_booking_id = intval($cancel_request['booking_id']);
                            // ORDER BY created_at DESC above, so the first row seen per booking_id is the latest request
                            if (!isset($cancel_request_details[$cr_booking_id])) {
                                $cancel_request_details[$cr_booking_id] = array(
                                    'raised_by_name' => isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '',
                                    'raised_at'      => isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '',
                                    'reason'         => isset($cancel_request['reason']) ? $cancel_request['reason'] : '',
                                );
                            }
                        }
                    }
                
                    foreach ($result as $result_key => $booking_row) {
                        $row_booking_id = isset($booking_row['id']) ? intval($booking_row['id']) : 0;
                        if (isset($cancel_request_details[$row_booking_id])) {
                            $result[$result_key]['is_cancel_request_raised'] = '1';
                            $result[$result_key]['cancel_request_raised_by_name'] = $cancel_request_details[$row_booking_id]['raised_by_name'];
                            $result[$result_key]['cancel_request_raised_at'] = $cancel_request_details[$row_booking_id]['raised_at'];
                            $result[$result_key]['cancel_request_reason'] = $cancel_request_details[$row_booking_id]['reason'];
                        }
                    }
                }

                $result = array('access_token' => $token_id, 'Bookings' => $result, 'PendingInvoices' => $pending_invoices);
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


    public function addBusBooking() {
        try{
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $sms_nodes = array();
        $user_type = $this->_request['user'];
        $userType=$this->_request['user_type'];

        $auth_id = 0;
        $spoc_id = $this->_request['spoc_id'];
        $admin_id = intval($this->_request['admin_id']);

        if ($this->_request['user'] == 'Taxivaxi'){
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        }elseif ($this->_request['user'] == 'Admin (online)' || $this->_request['user'] == 'Admin'){
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else{
            $spoc_id = $this->checkEmployee($token_id);
        }
        
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $pickup_city = mysqli_escape_string($this->db, $this->_request['pickup_city']);
        $drop_city = mysqli_escape_string($this->db, $this->_request['drop_city']);
        $time_range = $this->_request['time_range'];
        $age = $this->_request['age'];
        $gender = $this->_request['gender'];
        $id_proof_type = $this->_request['id_proof_type'];
        $id_proof_no = mysqli_escape_string($this->db, $this->_request['id_proof_no']);
        $pickup_datetime_from = explode("::", $time_range)[1];
        $pickup_datetime_to = explode("::", $time_range)[0];
        //$date_of_journey = explode(" ",$pickup_datetime_from)[0];
        $date_of_journey = $pickup_datetime_from;
        $bus_type_priority_1 = $this->_request['bus_type_priority_1'];
        $bus_type_priority_2 = $this->_request['bus_type_priority_2'];
        $bus_type_priority_3 = $this->_request['bus_type_priority_3'];
        $boarding_point = mysqli_escape_string($this->db, $this->_request['boarding_point']);
        $people_id = $this->_request['people_id'];
        $assessment_city = $this->_request['assessment_city'];
        $billing_entity = $this->_request['billing_entity'];
        $billing_entity_id = $this->_request['billing_entity_id'];
        $no_of_seats = $this->_request['no_of_seats'];
        $booking_email = $this->_request['booking_email'];
        $tr_no = $this->_request['tr_no'];
        $preferred_bus = mysqli_escape_string($this->db, $this->_request['preferred_bus']);
        $has_single_employee = $this->_request['has_single_employee'];

        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];
        $event_id = $this->_request['event_id'];
        $is_personal_booking = $this->_request['is_personal_booking'];
  
        $oes = array();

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
        $assessment_center_ids = array();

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
                array_push($assessment_center_ids, $this->_request['assessment_center_id_' . $i]);
            }
        }

        if ($user_type == "Taxivaxi") {

            $emp_id = 0;
            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];
                $assessment_center_id=$assessment_center_ids[$i];
                $has_dummy_email = 0;

                if ($a_id_new[$i] != '')
                    $ecid = $a_id_new[$i];
                elseif ($a_id_old[$i] != '')
                    $ecid = $a_id_old[$i];
                else
                    $ecid = time() + $i;

                if (!$eemail) {
                    $eemail = 'a' . time() . $i . "@cotrav.co";
                    $has_dummy_email = 1;
                }

                if ($a_id[$i]) {
                    $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename' where id = '$eid'";
                    if($userType != 'spoc') {
                    mysqli_query($this->db, $q);
                    }

                    $emp_id = $a_id[$i];
                    //$q      = "INSERT into people_bus_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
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

                    //$q = "INSERT into people_bus_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                }
                //mysqli_query($this->db, $q);
                $eid = NULL;
            }
            $people_id = $emp_id;
        }


        if (strtotime($pickup_datetime_to) < strtotime($pickup_datetime_from)) {
            $response = array('success' => "0", 'error' => 'Please select proper date range. To Datetime cannot be less than From Datetime');
            $this->response($this->json($response), 200);
        }

        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];
        $auth_accept_time = null;

        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';

        if ($has_auth_level == '1') {
            $auth_1_status = '0';
            $auth_2_status = '0';
            $auth_accept_time = null;
        } else {
            $auth_1_status = '1';
            $auth_2_status = '0';
            $auth_accept_time = date('Y-m-d H:i', time());
        }

        if ($user_type == 'Taxivaxi' || $user_type == 'Admin' || $user_type == 'Admin (online)') {
            $auth_1_status = '1';
            $auth_2_status = '0';
            $booking_datetime = $this->_request['booking_datetime'];
            if ($user_type == 'Admin' || $user_type == 'Admin (online)') {
                $booking_datetime = date('Y-m-d H:i', time());
            } 
            $auth_accept_time = $booking_datetime;
            $has_auth_level = '0';
        } else
            $booking_datetime = date('Y-m-d H:i', time());
            
        

        $query11 = "INSERT into bus_bookings (admin_id, group_id, subgroup_id,
				people_id, user_id, pickup_city, drop_city, gender,
				time_range,date_of_journey,age, id_proof_type, id_proof_no, bus_type_priority_1, bus_type_priority_2, bus_type_priority_3,
				boarding_point, no_of_seats,
				assessment_code, reason_of_booking,
				booking_datetime, created, modified,
				status_auth1, status_auth2,assessment_city, billing_entity, billing_entity_id,auth_accept_time, booking_email, tr_no, preferred_bus,event_id,is_personal_booking) values ('$admin_id', '$group_id', '$subgroup_id',
				'$people_id', '$spoc_id', '$pickup_city', '$drop_city', '$gender',
				'$time_range','$date_of_journey','$age', '$id_proof_type','$id_proof_no', '$bus_type_priority_1', '$bus_type_priority_2', '$bus_type_priority_3','$boarding_point', '$no_of_seats','$ass_code', '$reason_booking','$booking_datetime', now(), now(),
				'$auth_1_status', '$auth_2_status','$assessment_city','$billing_entity','$billing_entity_id' ,'$auth_accept_time','$booking_email','$tr_no', '$preferred_bus','$event_id','$is_personal_booking')";

				
		mysqli_query($this->db, $query11);

        $booking_id = mysqli_insert_id($this->db);
        
        if($user_type == 'Taxivaxi'){
            $query = "UPDATE bus_bookings set
	           created_by = '$auth_id',created_type ='Cotrav',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        }elseif($user_type == 'Admin' || $user_type == 'Admin (online)'){
            $query = "UPDATE bus_bookings set
	           created_by = '$admin_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        }else{
            $query = "UPDATE bus_bookings set
	           created_by = '$spoc_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        }
        mysqli_query($this->db, $query);
            
        $cq = mysqli_query($this->db, "SELECT corporate_code FROM admins where id='$admin_id'");
        $cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);
        $corporate_code = $cqr['corporate_code'];
        $reference_no = "TV" . $corporate_code . "BUS" . $booking_id;
        
        try {

            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $assessment_center_id=$assessment_center_ids[$i];
                $q = "INSERT into people_bus_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$eid','$assessment_center_id')";
                mysqli_query($this->db, $q);
            }

            $query = "UPDATE bus_bookings set
	                	reference_no = '$reference_no'
	                	where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
        //$booking_details['booking_id'] = "TVTCS".$resulta['bk_id'];
        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'";
        $sql = mysqli_query($this->db, $query);
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $oes[] = $rlt2;
            }
        } else {
            $response = array('success' => "0", 'error' => 'Booking Not Added');
            $this->response($this->json($response), 200);
        }
        $sql = mysqli_query($this->db, "SELECT * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = " . $booking_details['subgroup_id'] . ")");
        if (mysqli_num_rows($sql) > 0) {
            $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $booking_details['approver1_contact'] = $approver1['contact_no'];
            $booking_details['approver1_name'] = $approver1['name'];
            $booking_details['approver1_email'] = $approver1['email'];
            $booking_details['approver1_cid'] = $approver1['cid'];
        }
        $sql = mysqli_query($this->db, "SELECT * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");
        if (mysqli_num_rows($sql) > 0) {
            $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $booking_details['approver2_contact'] = $approver2['contact_no'];
            $booking_details['approver2_name'] = $approver2['name'];
            $booking_details['approver2_email'] = $approver2['email'];
            $booking_details['approver2_cid'] = $approver2['cid'];
        }
        $booking_details['booking_id'] = $booking_details['reference_no'];
        $ref_no = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        $user_details = $user_details . 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

        $employee_details = $employee_details . 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';
        // $sms_sender_id = 'TXIVXI';
        //Communication to Spoc
        //$mail_body = busBookingCreated($booking_details, $user_details, $employee_details,'spoc');
         if($booking_details['assessment_code'] =='' || $booking_details['assessment_code'] ==NULL)
            $assessment_code='NA';
        else
            $assessment_code=$booking_details['assessment_code'];
      if($booking_details['billing_entity'])
				$billing_entity = $booking_details['billing_entity'];
			else
				$billing_entity = 'NA';
			if($booking_details['reason_of_booking'])
				$reason_of_booking=$booking_details['reason_of_booking'];
			else
				$reason_of_booking='NA';
					
			$service_refno='BUS|'.$refno."|".$subgroup_id."|".$group_id;
			
        if ($send_email) {
            if ($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
            
            //sms / email to approvers
            if ($has_auth_level == '1') {
                $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,$has_auth_level,'bus-train@cotrav.co','Add-Booking',$billing_entity);
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
           
                if ($sms_sender_id == 'TXIVXI'){
                    //Communication to Approver 
                    $mail_body = busBookingCreatedToApprover($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$to, " $ref_no | Bus Booking Need Approval ",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                   
                            $dynamicInteractiveData2 = [$booking_details['approver2_name'],$refno,$assessment_code,$billing_entity,$reason_of_booking,$booking_details['pickup_city'],$booking_details['drop_city'],$pickup_datetime_from,$pickup_datetime_to,$booking_details['bus_type_priority_1']];
                            sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader($booking_details['approver2_contact'],'bus_booking_approval_request', $dynamicInteractiveData2,$service_refno);
                            if($booking_details['approver2_contact'] != $booking_details['approver1_contact']){
                                $dynamicInteractiveData1 = [$booking_details['approver1_name'],$refno,$assessment_code,$billing_entity,$reason_of_booking,$booking_details['pickup_city'],$booking_details['drop_city'],$pickup_datetime_from,$pickup_datetime_to,$booking_details['bus_type_priority_1']];
                                sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader($booking_details['approver1_contact'],'bus_booking_approval_request', $dynamicInteractiveData1,$service_refno);
                            }
               
                }else if ($sms_sender_id == 'COTRAV'){
                    //Communication to Approver 
                        
                    $mail_body = ctbusBookingCreatedToApprover($booking_details,'Approver 1', $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | Bus Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                }
                
                if ($send_sms && $is_sms_sent) {

                    if ($sms_sender_id == 'TXIVXI'){
                        $template_name = "Bus Booking to Approve"; 
                        $placeholders = [
                            'name' => $booking_details['approver2_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'from_city' => $booking_details['pickup_city'],
                            'to_city' => $booking_details['drop_city'],
                            'journey_date' => $booking_details['date_of_journey'],
                            'bus_type' => $booking_details['bus_type_priority_1'],
                            'number' => TAXIVAXI_BUS_TRN_NUMBER
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['approver2_contact'],
                            'placeholders' => $placeholders
                        ];

                        $placeholders = [
                            'name' => $booking_details['approver1_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'from_city' => $booking_details['pickup_city'],
                            'to_city' => $booking_details['drop_city'],
                            'journey_date' => $booking_details['date_of_journey'],
                            'bus_type' => $booking_details['bus_type_priority_1'],
                            'number' => TAXIVAXI_BUS_TRN_NUMBER
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['approver1_contact'],
                            'placeholders' => $placeholders
                        ];
                    }else if ($sms_sender_id == 'COTRAV'){
                        
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                        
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
                        $placeholders = [
                            'name' => $booking_details['approver2_name'],
                            'reference_no' => $booking_details['reference_no'],
                        ];
        
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['approver2_contact'],
                            'placeholders' => $placeholders
                        ];
                        
                        if($is_whatsapp_sent){
                            $regards = $email_content_details['regards'];
                            
                            $approver1 = $booking_details['approver1_name'];
                            $approver2 = $booking_details['approver2_name'];
                            $approver1contact = $booking_details['approver1_contact'];
                            $approver2contact = $booking_details['approver2_contact'];
                            
                            $refno = $booking_details['reference_no'];
                            
                            // $dynamicData2 = [$approver2,$refno,'Bus'];
                            $dynamicData2 = [$approver2,$refno,'Bus',$regards];
                            
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                            
                            if($approver2contact != $approver1contact)
                                // $dynamicData1 = [$approver1,$refno,'Bus'];
                                $dynamicData1 = [$approver1,$refno,'Bus',$regards];
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                        }
                        
                        
                    }
                
                    // $m = "Dear " . $booking_details['approver2_name'] . ",\n\nWe have received a bus booking with id " . $booking_details['reference_no'] . ".\nWe request you to take appropriate action on the same.\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    // sendSMS($booking_details['approver2_contact'], $m);

                    // $m = "Dear " . $booking_details['approver1_name'] . ",\n\nWe have received a bus booking with id " . $booking_details['reference_no'] . ".\nWe request you to take appropriate action on the same.\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    // sendSMS($booking_details['approver1_contact'], $m);
                }
            }
            else {
                $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,$has_auth_level,'bus-train@cotrav.co','Add-Booking',$billing_entity);
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                
                
               
                //Send Email to Employees
                if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                foreach ($oes as $oe) {
                    if ($send_email == 1) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$to, " $ref_no | New Bus Booking ",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                            $mail_body = ctbusBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Bus Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                        
                    }
                }
                }else{
                  if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = busBookingCreatedToSPOC($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$to, " $ref_no | New Bus Booking ",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctbusBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Bus Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }  
                }
            
                // if ($send_sms) {
                //     foreach ($oes as $oe) {
                //         if ($sms_sender_id == 'TXIVXI'){
                //             $m = "Dear " . $oe['people_name'] . ",\n\nYour Bus Booking is created.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . date('d M Y H:i', strtotime($booking_details['date_of_journey'])) . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                //             sendESMS($oe['people_contact'], $m);
                //         }else if ($sms_sender_id == 'COTRAV'){
                //             $template_name = "booking_received"; 
                //             $placeholders = [
                //                 'name' => $oe['people_name'],
                //                 'reference_no' => $booking_details['reference_no'],
                //             ];
            
                //             $sms_nodes[] = [
                //                 'template_name' => $template_name,
                //                 'contact_no' => $oe['people_contact'],
                //                 'placeholders' => $placeholders
                //             ];
                //         }
                //     }
                // }
            }
            if ($has_auth_level == '1') {
                if ($send_sms && $is_sms_sent) {
                    if ($sms_sender_id == 'TXIVXI'){
                        //sms to spoc
                        $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is created and sent for approval.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        //sendESMS($booking_details['user_contact'], $m);
                        //sms to taxivaxi
                        $m = "New Bus Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi";
                        //sendESMS('9004850047', $m);
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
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

                    //     foreach ($oes as $oe) {
                            
                    //             $template_name = "booking_pending_for_approval"; 
                    //             $placeholders = [
                    //                 'name' => $oe['people_name'],
                    //                 'reference_no' => $booking_details['reference_no'],
                    //             ];
                    //             $sms_nodes[] = [
                    //                 'template_name' => $template_name,
                    //                 'contact_no' => $oe['people_contact'],
                    //                 'placeholders' => $placeholders
                    //             ];
                            
                    //     }
                    // }
                }
                
            }

            if ($has_auth_level != '1') {
                // if ($send_sms) {
                //     if ($sms_sender_id == 'COTRAV'){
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
                
                if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $ref_no = $booking_details['reference_no'];
                        $dynamicData = ['bus',$ref_no];
                        
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        
                    }
                    
                }
                //sms / email to TaxiVaxi
                //$m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                if ($sms_sender_id == 'TXIVXI'){
                    $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, "New Bus Booking - " . $booking_details['reference_no'], $m,"",'bus-train@cotrav.co',"","","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                    $this->sendAsyncEmail("sendCotravEmail",TAXIVAXI_BUS_TRAIN_EMAILS, "New Bus Booking - " . $booking_details['reference_no'], $m,"",'bus-train@cotrav.co',"","","");
                }
                
            }
        }
        if($is_sms_sent){
            newsmstemplatefunction($sms_nodes,$sms_sender_id);
        }
        $result = array('access_token' => $token_id, 'Message' => "Booking #$ref_no Added Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function editBusBooking() {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $pickup_city = $this->_request['pickup_city'];
        $drop_city = $this->_request['drop_city'];
        $date_of_journey = $this->_request['journey_datetime'];
        $time_range = $date_of_journey . "::" . $date_of_journey;
        $tr_no = $this->_request['tr_no'];
        $assessment_code = $this->_request['assessment_code'];
        // $booking_email = $this->_request['booking_email'];
        $cancelled_email = $this->_request['cancelled_email'];
        $booking_datetime = $this->_request['booking_datetime'];
        // $billing_entity = $this->_request['billing_entity'];
        // $user_id = $this->_request['user_id'];
        // $company_id = $this->_request['company_id'];
        
        mysqli_query($this->db, "UPDATE bus_bookings set pickup_city = '$pickup_city',drop_city = '$drop_city',date_of_journey = '$date_of_journey',time_range = '$time_range', cancelled_email='$cancelled_email', tr_no = '$tr_no', assessment_code = '$assessment_code', booking_datetime = '$booking_datetime' where id = '$booking_id'");
        

        // mysqli_query($this->db, "UPDATE bus_bookings set pickup_city = '$pickup_city',drop_city = '$drop_city',date_of_journey = '$date_of_journey',time_range = '$time_range', booking_email = '$booking_email',cancelled_email='$cancelled_email', tr_no = '$tr_no', assessment_code = '$assessment_code', booking_datetime = '$booking_datetime' where id = '$booking_id'");
        if (!mysqli_error($this->db)) {
            mysqli_query($this->db, "INSERT INTO bus_booking_edit_log(booking_id, taxivaxi_user_id, pickup_city, drop_city, date_of_journey, cancelled_email, tr_no, assessment_code, booking_datetime) VALUES ('$booking_id','$taxivaxi_admin_id','$pickup_city','$drop_city','$date_of_journey','$cancelled_email', '$tr_no', '$assessment_code', '$booking_datetime')");
            $result = array('access_token' => $token_id, 'message' => 'Booking Edited Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }

    private function editBusPassengerBooking() {

        $booking_id = $this->_request['booking_id'];
        $no_of_seats = $this->_request['no_of_seats'];
        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $spoc_id = intval($this->_request['spoc_id']);
        $user_type = $this->_request['user'];
        $deleted_emp_ids = $this->_request['emp_ids'];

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

        if(!empty($deleted_emp_ids)){
            $deleted_emp_id_string=implode(",",$deleted_emp_ids);
            $deleted_emp_id_array=explode(",",$deleted_emp_id_string);

            foreach($deleted_emp_id_array as $deleted_emp_id_arr){
                mysqli_query($this->db, "DELETE FROM people_bus_bookings where booking_id='$booking_id' AND people_id='$deleted_emp_id_arr'");
            }

            $q = "UPDATE bus_bookings set no_of_seats = '$no_of_seats' where id = '$booking_id'";
            mysqli_query($this->db, $q);
        }


        if ($a_id[$i]) {

            for ($i = 0; $i < (int) $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $q1 = "UPDATE bus_bookings set people_id = '$eid' where id = '$booking_id'";
                mysqli_query($this->db, $q1);
            }

            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];

                $q = "UPDATE people set people_contact = '$econtact',people_name = '$ename',people_email = '$eemail' where id = '$eid'";
                mysqli_query($this->db, $q);
            }
        } else {
        
            $sq=mysqli_query($this->db,"SELECT count(id) `count` from people_bus_bookings WHERE booking_id = '$booking_id'");
            $rlt=mysqli_fetch_array($sq,MYSQLI_ASSOC);
            $count=$rlt['count'];

            for ($i = 0; $i < (int) $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];
                $has_dummy_email = 0;
                if ($a_id_new[$i] != '')
                    $ecid = $a_id_new[$i];
                elseif ($a_id_old[$i] != '')
                    $ecid = $a_id_old[$i];
                else
                    $ecid = time() + $i;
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

                $q = "UPDATE bus_bookings set people_id = '$emp_id' where id = '$booking_id'";
                mysqli_query($this->db, $q);

                if ($i < $count) {
                    $sql2 = mysqli_query($this->db, "SELECT id FROM people_bus_bookings WHERE booking_id = '$booking_id' LIMIT 1 OFFSET $i");
                    $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                    $record_id = $rlt2['id'];

                    $update_sql = "UPDATE people_bus_bookings SET people_id = '$emp_id' WHERE id = '$record_id'";
                    mysqli_query($this->db, $update_sql);
                }

                
            }
            
            $result = array('access_token' => $token_id, 'message' => 'Passenger Updated Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
        }
    }

    private function getAllAuthoneBusBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        try {
            $query = "CALL `AllAuthoneBusBookings`($auth_id)";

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
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                        case '5': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                    }
                    $date_of_journey = $rlt['date_of_journey'];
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
                    } elseif (time() < (strtotime($date_of_journey) + 86400)) {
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
                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($date_of_journey) + 86400)) && $status_taxivaxi == 'Assigned') {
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

    private function acceptAuthoneBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];

        $oes = array();
        $sms_nodes = array();
        try {
            
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from bus_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] !== 1 && (int)$sql_rlt['status_auth2'] !== 1) {
                $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '1', auth_accept_time=now() where id = '$booking_id'");
                if ($query) {
    
                    $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'";
                    $sql = mysqli_query($this->db, $query);
                    if (mysqli_num_rows($sql) > 0) {
                        $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $oes[] = $rlt2;
                        }
                    } else {
                        $response = array('success' => "0", 'error' => 'Booking Not Added');
                        $this->response($this->json($response), 200);
                    }
    
                    $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");
    
                    if (mysqli_num_rows($sql) > 0) {
                        $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $booking_details['approver1_contact'] = $approver1['contact_no'];
                        $booking_details['approver1_name'] = $approver1['name'];
                        $booking_details['approver1_email'] = $approver1['email'];
                        $booking_details['approver1_cid'] = $approver1['cid'];
                    }
    
                    $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");
    
                    if (mysqli_num_rows($sql) > 0) {
                        $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $booking_details['approver2_contact'] = $approver2['contact_no'];
                        $booking_details['approver2_name'] = $approver2['name'];
                        $booking_details['approver2_email'] = $approver2['email'];
                        $booking_details['approver2_cid'] = $approver2['cid'];
                    }
    
                    $booking_details['booking_id'] = $booking_details['reference_no'];
                    $ref_no = $booking_details['reference_no'];
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                    $is_sms_sent = $booking_details['is_sms_sent'];
                    $admin_id = $booking_details['admin_id'];
                    $project_code = $booking_details['assessment_code'];
                    
                    $billing_entity = $booking_details['billing_entity'];
    
                    $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';
    
                    $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';
                    
                    $raised_by = $booking_details['created_type'];
                    if ($sms_sender_id == 'COTRAV')
                    $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                    
                    $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,'1','bus-train@cotrav.co','Approved',$billing_entity);
                    $to=$emailSendDetails['to'];
                    $cc_addresses = $emailSendDetails['cc_email'];
                        
                    if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                        //Email to spoc
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingApproved($booking_details, $oes, $to, $oe_name = '');
                            $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Bus Booking Approved", $mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                        }
                        else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctbusBookingApprovedSpoc($booking_details,$booking_details['approver1_name'], $oes, $to, $booking_details['user_name'],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                    }else{
                        foreach($oes as $oe){
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = busBookingApproved($booking_details, $oes, $to, $oe['people_name']);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Bus Booking Approved",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                            }
                            else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctbusBookingApproved($booking_details,$booking_details['approver1_name'], $oes, $to,  $oe['people_name'],$email_content_details);
                                $cc_addresses.=',parmod.yadav@cotrav.co';
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            }
                        } 
                    }
    
                    // $sms_sender_id = 'COTRAV';
                    
                    if ($sms_sender_id == 'TXIVXI'){
                        //SMS to Spoc
                        $m = "Dear " . $booking_details['user_name'] . ",\n\nYour  Booking  ID  " . $booking_details['reference_no'] . "  has  been  approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        sendSMS($booking_details['user_contact'], $m);
                    
                        //SMS to passenger
                        $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        sendESMS($booking_details['people_contact'], $m);
    
                        //SMS to Approver 1
                        $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        sendESMS($booking_details['approver1_contact'], $m);
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_approved"; 
                    //     //SMS to Spoc
                    //     $placeholders = [
                    //         'name' => $booking_details['user_name'],
                    //         'reference_no' => $booking_details['reference_no'],
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['user_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    //     //SMS to passenger
                    //     $placeholders = [
                    //         'name' => $booking_details['people_name'],
                    //         'reference_no' => $booking_details['reference_no'],
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['people_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    // }
    
                    //SMS/Email to TaxiVaxi
                    /* $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                      sendESMS('9004850047', $m); */
                    if ($sms_sender_id == 'TXIVXI'){
                        $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                        $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking ",$mail_body,"",'bus-train@cotrav.co',"","","");
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                    //     sendCotravEmail(TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking " , $m);
                    // }
                    
                    if ($sms_sender_id == 'TXIVXI'){
                        // SMS to Taxivaxi
                        $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                        sendESMS('9004850047', $m);
                    }else if ($sms_sender_id == 'COTRAV'){
                        if($admin_id != '1' && $admin_id != '76')
                        {
                            $dynamicData = ['bus',$ref_no];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('9004850047','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            
                            
                        }
                        
                    }
    
                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                    $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                    $success = array('success' => "1", "error" => "", "response" => $result);
    
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'Could not Accept!!');
                    $this->response($this->json($response), 200);
                }
            }else{
               $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function acceptAuthoneBusBookingtrail() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];

        $oes = array();
        $sms_nodes = array();
        try {
            
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from bus_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
            
            $sql_rlt['status_auth1'] = 0;
            $sql_rlt['status_auth2'] = 0;
     
            if ((int)$sql_rlt['status_auth1'] !== 1 && (int)$sql_rlt['status_auth2'] !== 1) {
                $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '1', auth_accept_time=now() where id = '$booking_id'");
                if ($query) {
    
                    $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'";
                    $sql = mysqli_query($this->db, $query);
                    if (mysqli_num_rows($sql) > 0) {
                        $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $oes[] = $rlt2;
                        }
                    } else {
                        $response = array('success' => "0", 'error' => 'Booking Not Added');
                        $this->response($this->json($response), 200);
                    }
    
                    $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");
    
                    if (mysqli_num_rows($sql) > 0) {
                        $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $booking_details['approver1_contact'] = $approver1['contact_no'];
                        $booking_details['approver1_name'] = $approver1['name'];
                        $booking_details['approver1_email'] = $approver1['email'];
                        $booking_details['approver1_cid'] = $approver1['cid'];
                    }
    
                    $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");
    
                    if (mysqli_num_rows($sql) > 0) {
                        $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $booking_details['approver2_contact'] = $approver2['contact_no'];
                        $booking_details['approver2_name'] = $approver2['name'];
                        $booking_details['approver2_email'] = $approver2['email'];
                        $booking_details['approver2_cid'] = $approver2['cid'];
                    }
    
                    $booking_details['booking_id'] = $booking_details['reference_no'];
                    $ref_no = $booking_details['reference_no'];
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                    $is_sms_sent = $booking_details['is_sms_sent'];
                    $admin_id = $booking_details['admin_id'];
                    $project_code = $booking_details['assessment_code'];
                    
                    $billing_entity = $booking_details['billing_entity'];
    
                    $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';
    
                    $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';
                    
                    $raised_by = $booking_details['created_type'];
                    if ($sms_sender_id == 'COTRAV')
                    $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                    
                    $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,'1','bus-train@cotrav.co','Approved',$billing_entity);
                    $to=$emailSendDetails['to'];
                    $cc_addresses = $emailSendDetails['cc_email'];
                    
                    
                        
                    if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                        //Email to spoc
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingApproved($booking_details, $oes, $to, $oe_name = '');
                            $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Bus Booking Approved", $mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                        }
                        else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctbusBookingApprovedSpoc($booking_details,$booking_details['approver1_name'], $oes, $to, $booking_details['user_name'],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                    }else{
                        foreach($oes as $oe){
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = busBookingApproved($booking_details, $oes, $to, $oe['people_name']);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Bus Booking Approved",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                            }
                            else if ($sms_sender_id == 'COTRAV'){
                                
                                $mail_body = ctbusBookingApprovedtrail($booking_details,$booking_details['approver1_name'], $oes, $to,  $oe['people_name'],$email_content_details);
                                
                                
                                $cc_addresses.=',parmod.yadav@cotrav.co';
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                                
                                // var_dump($to);die;
                            }
                        } 
                    }
    
                    // $sms_sender_id = 'COTRAV';
                    
                    if ($sms_sender_id == 'TXIVXI'){
                        //SMS to Spoc
                        $m = "Dear " . $booking_details['user_name'] . ",\n\nYour  Booking  ID  " . $booking_details['reference_no'] . "  has  been  approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        sendSMS($booking_details['user_contact'], $m);
                    
                        //SMS to passenger
                        $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        sendESMS($booking_details['people_contact'], $m);
    
                        //SMS to Approver 1
                        $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        sendESMS($booking_details['approver1_contact'], $m);
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_approved"; 
                    //     //SMS to Spoc
                    //     $placeholders = [
                    //         'name' => $booking_details['user_name'],
                    //         'reference_no' => $booking_details['reference_no'],
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['user_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    //     //SMS to passenger
                    //     $placeholders = [
                    //         'name' => $booking_details['people_name'],
                    //         'reference_no' => $booking_details['reference_no'],
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['people_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    // }
    
                    //SMS/Email to TaxiVaxi
                    /* $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                      sendESMS('9004850047', $m); */
                    if ($sms_sender_id == 'TXIVXI'){
                        $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                        $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking ",$mail_body,"",'bus-train@cotrav.co',"","","");
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                    //     sendCotravEmail(TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking " , $m);
                    // }
                    
                    if ($sms_sender_id == 'TXIVXI'){
                        // SMS to Taxivaxi
                        $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                        sendESMS('9004850047', $m);
                    }else if ($sms_sender_id == 'COTRAV'){
                        if($admin_id != '1' && $admin_id != '76')
                        {
                            $dynamicData = ['bus',$ref_no];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('9004850047','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            
                            
                        }
                        
                    }
    
                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                    $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                    $success = array('success' => "1", "error" => "", "response" => $result);
    
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'Could not Accept!!');
                    $this->response($this->json($response), 200);
                }
            }else{
               $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function acceptAuthAdminBusBooking() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_id'];
        $booking_id = $this->_request['booking_id'];
        
        $admin_approver_reason = $this->_request['admin_approver_reason'];

        $oes = array();
        $sms_nodes = array();
        try {
             $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from bus_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] !== 1 && (int)$sql_rlt['status_auth2'] !== 1) {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '1',admin_approve_by='$main_admin_id',admin_approver_reason='$admin_approver_reason', auth_accept_time=now() where id = '$booking_id'");
            if ($query) {

                $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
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
                    
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
                } else {
                    $response = array('success' => "0", 'error' => 'Booking Not Added');
                    $this->response($this->json($response), 200);
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
                $project_code = $booking_details['assessment_code'];
                $billing_entity = $booking_details['billing_entity'];

                $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';

                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,'1','bus-train@cotrav.co','Approved',$billing_entity);
                $to_email=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $oes, $to, $oe_name = '');
                        $this->sendAsyncEmail("sendEmail",$to_email, "$ref_no | Bus Booking Approved",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctbusBookingApprovedSpoc($booking_details,$booking_details['approver1_name'], $oes, $to, $booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to_email, "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }else{
                    foreach($oes as $oe){
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $oes, $to, $oe['people_name']);
                        $this->sendAsyncEmail("sendEmail",$to_email, "$ref_no | Bus Booking Approved",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctbusBookingApproved($booking_details,$booking_details['approver1_name'], $oes, $to,  $oe['people_name'],$email_content_details);
                        $cc_addresses .= ",parmod.yadav@cotrav.co";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to_email, "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }
                }

                // $sms_sender_id = 'COTRAV';
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour  Booking  ID  " . $booking_details['reference_no'] . "  has  been  approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendSMS($booking_details['user_contact'], $m);
                
                    //SMS to passenger
                    $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['people_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver1_contact'], $m);
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_approved"; 
                //     //SMS to Spoc
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                //     //SMS to passenger
                //     $placeholders = [
                //         'name' => $booking_details['people_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['people_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }

                //SMS/Email to TaxiVaxi
                /* $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                  sendESMS('9004850047', $m); */
                if ($sms_sender_id == 'TXIVXI'){
                    $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking ",$mail_body,"",'bus-train@cotrav.co',"","","");
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                //     sendCotravEmail(TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking " , $m);
                // }
                
                if ($sms_sender_id == 'TXIVXI'){
                    // SMS to Taxivaxi
                    $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                    sendESMS('9004850047', $m);
                }else if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['bus',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('9004850047','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        
                    }
                    
                }

                // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Accept!!');
                $this->response($this->json($response), 200);
            }
            }else{
               $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function acceptAuthtwoBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        $sms_nodes = array();
        $oes = array();
        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from bus_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);

            if ((int)$sql_rlt['status_auth1'] !== 1 && (int)$sql_rlt['status_auth2'] !== 1) {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth2 = '1', auth_accept_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id' group by b.id");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = (select authenticater_id from `subgroups` where id = " . $booking_details['subgroup_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
                $project_code = $booking_details['assessment_code'];
                $billing_entity = $booking_details['billing_entity'];

                $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';

                $raised_by = $booking_details['created_type'];
                
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                
                // print_r($email_content_details);die;
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,'1','bus-train@cotrav.co','Approved',$billing_entity);
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];

                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $user_details, $employee_details, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no  | Bus Booking Approved",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                        //Email to Employee
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctbusBookingApprovedSpoc($booking_details,$booking_details['approver2_name'], $oes, $employee_details, $booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no  | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
               
                    }
                }else{
                    foreach($oes as $oe){
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $user_details, $employee_details,  $oe['people_name']);
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no  | Bus Booking Approved",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                        $mail_body = ctbusBookingApproved($booking_details,$booking_details['approver2_name'], $oes, $employee_details,  $oe['people_name'],$email_content_details);
                        $cc_addresses .= ",parmod.yadav@cotrav.co";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no  | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        
                    }
                }
                }

                
                // $sms_sender_id = 'COTRAV';
                //SMS to Spoc
                if ($sms_sender_id == 'TXIVXI'){
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);
                    //SMS to Approver 2
                    $m = "Dear " . $booking_details['approver2_name'] . ",\n\nBus Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver2_contact'], $m);

                    //sms to taxivaxi
                    $m = "Bus Booking Approved.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi.";

                    //sms to neeraj
                    $m = "New Bus Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi";
                    //sendESMS('8860375872', $m);
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_approved"; 
                //     //SMS to Spoc
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];

                //     $placeholders = [
                //         'name' => $booking_details['people_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['people_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
                
                if ($sms_sender_id == 'TXIVXI'){
                    // SMS to Taxivaxi
                    $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                    sendESMS('9004850047', $m);
                }else if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['bus',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('9004850047','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                    }
                    
                }

                // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Accept!!');
                $this->response($this->json($response), 200);
            }
            }else{
               $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectAuthoneBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = $this->_request['reason_cancel'];
        $sms_nodes = array();
        $oes = array();
        try {
            
            
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
            
            if ($query) {
                
                $sql = mysqli_query($this->db, "SELECT b.*,a.corporate_name,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id' and b.status_auth_taxivaxi = 0 ");
            
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
                } else {
                    $response = array('success' => "0", 'error' => "You are not allowed to cancel this booking!");
                    $this->response($this->json($response), 200);
                }
                   
                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
                $billing_entity = $booking_details['billing_entity'];
                // $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                // $employee_details =array();
                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     $employee_details =$em;
                // }
                
                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){
                
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingRejected($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected",$mail_body,"",'bus-train@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                        $mail_body = ctbusBookingRejectedSpoc($booking_details, $oes,$booking_details['user_name'],$booking_details['approver1_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                

                //Email to Employees
                foreach ($oes as $oe) {
                    
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                                 $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected",$mail_body,"",'bus-train@cotrav.co',"","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                            $mail_body = ctbusBookingRejected($booking_details, $oes,$oe["people_name"],$booking_details['approver1_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    
                }
                // //Email to spoc
                // if ($sms_sender_id == 'TXIVXI'){
                //     $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                //     sendEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                // }else if ($sms_sender_id == 'COTRAV'){
                //     $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                //     sendCotravEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                // }

                // //Email to spoc
                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     if ($sms_sender_id == 'TXIVXI'){
                //         $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }else if ($sms_sender_id == 'COTRAV'){
                //         $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendCotravEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }
                // }
                
                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver1_contact'], $m);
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
                    
                    // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Bus',$support_number,$regards];
                    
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
                        
                        // $dynamicData = [$people_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Bus',$support_number,$regards];
                        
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
    
    private function rejectAuthAdminBusBooking() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_id'];
        $booking_id = $this->_request['booking_id'];
        $reason = $this->_request['reason_cancel'];
        $sms_nodes = array();
        $oes = array();
        try {
            
            
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),admin_reject_by='$main_admin_id',admin_reject_reason='$reason' where id = '$booking_id'");
            
            if ($query) {
                
                $sql = mysqli_query($this->db, "SELECT b.*,a.corporate_name,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id' and b.status_auth_taxivaxi = 0 ");
            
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
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
                } else {
                    $response = array('success' => "0", 'error' => "You are not allowed to cancel this booking!");
                    $this->response($this->json($response), 200);
                }
                   
                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
                $billing_entity = $booking_details['billing_entity'];
                // $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                // $employee_details =array();
                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     $employee_details =$em;
                // }
                
                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){
                
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingRejected($booking_details, $oes);
                         $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected",$mail_body,"",'bus-train@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                        $mail_body = ctbusBookingRejectedSpoc($booking_details, $oes,$booking_details['user_name'],$booking_details['approver1_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                

                //Email to Employees
                foreach ($oes as $oe) {
                    
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                                 $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected",$mail_body,"",'bus-train@cotrav.co',"","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                            $mail_body = ctbusBookingRejected($booking_details, $oes,$oe["people_name"],$booking_details['approver1_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    
                }
                // //Email to spoc
                // if ($sms_sender_id == 'TXIVXI'){
                //     $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                //     sendEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                // }else if ($sms_sender_id == 'COTRAV'){
                //     $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                //     sendCotravEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                // }

                // //Email to spoc
                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     if ($sms_sender_id == 'TXIVXI'){
                //         $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }else if ($sms_sender_id == 'COTRAV'){
                //         $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendCotravEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }
                // }
                
                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver1_contact'], $m);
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
                    
                    // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Bus',$support_number,$regards];
                    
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
                        
                        // $dynamicData = [$people_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Bus',$support_number,$regards];
                        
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

    private function getAllAuthtwoBusBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);

        try {
            $query = "CALL `AllAuthtwoBusBookings`($auth_id)";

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
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    }

                    switch ($status_taxivaxi) {
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                        case '5': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                    }
                    $date_of_journey = $rlt['date_of_journey'];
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
                    } elseif (time() < (strtotime($date_of_journey) + 86400)) {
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
                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($date_of_journey) + 86400)) && $status_taxivaxi == 'Assigned') {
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

    private function rejectAuthtwoBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        $sms_nodes = array();
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        } else {
            $reason = '';
        }

        try {
            
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
            if ($query) {
                $sql = mysqli_query($this->db, "SELECT b.*,a.corporate_name,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id' and b.status_auth_taxivaxi = 0 ");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $sql2 = mysqli_query($this->db, "SELECT p.* from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }


                } else {
                    $response = array('success' => "0", 'error' => "You are not allowed to cancel this booking!");
                    $this->response($this->json($response), 200);
                }
                

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = " . $booking_details['subgroup_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
                $billing_entity = $booking_details['billing_entity'];
                // $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                // $employee_details =array();
                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     $employee_details =$em;
                // }
                
                

                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     if ($sms_sender_id == 'TXIVXI'){
                //         $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }else if ($sms_sender_id == 'COTRAV'){
                //         $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendCotravEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }
                // }
                
                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){
                
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingRejected($booking_details, $oes, 'spoc');
                         $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected",$mail_body,"",'bus-train@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                        $mail_body = ctbusBookingRejectedSpoc($booking_details, $oes, $booking_details['user_name'],$booking_details['approver2_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                

                //Email to Employees
                foreach ($oes as $oe) {
                    
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected",$mail_body,"",'bus-train@cotrav.co',"","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                            $mail_body = ctbusBookingRejected($booking_details, $oes, $oe["people_name"],$booking_details['approver2_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    
                }
                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver2_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver2_contact'], $m);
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
                    
                    // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Bus',$support_number,$regards];
                    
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
                        
                        // $dynamicData = [$people_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Bus',$support_number,$regards];
                        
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

    //Bus Booking Rejected by SPOC
    private function rejectSpocBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);
        $booking_id = $this->_request['booking_id'];
        
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        } else {
            $reason = 'NA';
        }
        
        $cancellation_charge = 0;
        $total = 0;  //Ticket Price (Will be 0 as the ticket is not assigned)
        $taxivaxi_charge = 0; //Management Fee
        $has_billing_spoc_auth_level;
        $has_billing_admin_auth_level;
        $taxivaxi_charge = 0;
        $taxivaxi_tax_rate = 15;
        $sms_nodes = array();
        $sql = mysqli_query($this->db, "SELECT b.id, b.status_auth_taxivaxi,a.id `admin_id`,a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from bus_bookings `b` left join admins `a` on b.admin_id = a.id where b.id = '$booking_id'");
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
            if ($status_auth_taxivaxi > 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }
            $admin_id = $rlt['admin_id'];
            $has_billing_spoc_auth_level = $rlt['has_billing_spoc_auth_level']; //Will be used later
            $has_billing_admin_auth_level = $rlt['has_billing_admin_auth_level']; //Will be used later
            if ($status_auth_taxivaxi == '1')
                $taxivaxi_charge = 100;
            else
                $taxivaxi_charge = 0;
            $taxivaxi_tax_charge = ($taxivaxi_charge * $taxivaxi_tax_rate) / 100;
            $sub_total = $total + $taxivaxi_charge + $taxivaxi_tax_charge;
        } else {
            $response = array('success' => "0", 'error' => 'Invalid Booking ID');
            $this->response($this->json($response), 200);
        }
        try {
            if ($admin_id == '1') {
                mysqli_query($this->db, "INSERT into bus_invoice (booking_id,
					total,taxivaxi_charge, taxivaxi_tax_rate, taxivaxi_tax_charge, sub_total,
					is_paid, created, modified, is_cancelled, cancelled_by, cancellation_charge,status)
					VALUES ('$booking_id','$total', '$taxivaxi_charge', '$taxivaxi_tax_rate', '$taxivaxi_tax_charge', '$sub_total',
						0, now(), now(), 1, 'Spoc', '$cancellation_charge',8)");

                $invoice_id = mysqli_insert_id($this->db);
                $query = mysqli_query($this->db, "UPDATE bus_bookings set status_spoc = 2, spoc_cancel_reason = '$reason', spoc_cancel_date=now(),is_invoice = 1, invoice_id = '$invoice_id' where id = '$booking_id'");
                if (mysqli_error($this->db)) {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }else{
                    $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                    if (mysqli_num_rows($sql) > 0) {
                        $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $booking_details['booking_id'] = $booking_details['reference_no'];
                        $sms_sender_id = $booking_details['sms_sender_id'];
                        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                        $is_sms_sent = $booking_details['is_sms_sent'];
                        $billing_entity = $booking_details['billing_entity'];

                        $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_bus_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                        $oes = array();
                        while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                            $oes[] = $resultt;
                        }
                        
                        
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
                                
                                $dynamicData = [$booking_details["user_name"],$refno,'Bus',$support_number,$regards];
                                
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
                            }
                            
                        }
                        $ref_no = $booking_details['reference_no'];
                        
                        
                        if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                            $mail_body = ctbusBookingRejected($booking_details, $oes, $booking_details["user_name"],'spoc',$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }

                        foreach ($oes as $oe) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected",$mail_body,"",'bus-train@cotrav.co',"","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                                $mail_body = ctbusBookingRejected($booking_details, $oes, $oe["people_name"],'spoc',$email_content_details);
                                
                                if(empty($email_content_details['cc_emails'])){
                                    if($oe['people_email'] != $booking_details['email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }else{
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }
                            }
                        }
                    }
                }
            }else{
                $query = mysqli_query($this->db, "UPDATE bus_bookings set status_spoc = '2' , spoc_cancel_date = now(), spoc_cancel_reason = '$reason' where id = '$booking_id'");

                if ($query) {
                   
                    // mysqli_query($this->db, "INSERT INTO bus_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");
                    
                    mysqli_query($this->db, "UPDATE bus_bookings set last_reject_reason = '$reason',last_reject_date = now() where id = '$booking_id'");
    
                    $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");
                    
                    if (mysqli_num_rows($sql) > 0) {
                        
                        $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $sms_sender_id = $booking_details['sms_sender_id'];
                        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                        $is_sms_sent = $booking_details['is_sms_sent'];
                        $booking_details['booking_id'] = $booking_details['reference_no'];
                        $billing_entity = $booking_details['billing_entity'];
                        
                        
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                
                        $regards = $email_content_details['regards'];
                        $support_number = $email_content_details['bus_support_number'];
                        
                        
                        $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_bus_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                        $oes = array();
                        while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                            $oes[] = $resultt;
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
                                
                                $user_name = $oe["people_name"];
                                $refno = $booking_details['reference_no'];
                                
                                // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                                
                                $dynamicData = [$user_name,$refno,'Bus',$support_number,$regards];
                                
                                if($is_whatsapp_sent){
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);
                                }
                            }
                            
                        }
                        $ref_no = $booking_details['reference_no'];
                        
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
                                
                                $dynamicData = [$booking_details["user_name"],$refno,'Bus',$support_number,$regards];
                                
                                if($is_whatsapp_sent){
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);
                                }
                            }
                            
                            if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                                $mail_body = ctbusBookingRejected($booking_details, $oes, $booking_details["user_name"],'spoc',$email_content_details);
                                
                                if(empty($email_content_details['cc_emails']))
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }

                        foreach ($oes as $oe) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected",$mail_body,"",'bus-train@cotrav.co',"","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                                $mail_body = ctbusBookingRejected($booking_details, $oes, $oe["people_name"],'spoc',$email_content_details);
                                
                                if(empty($email_content_details['cc_emails'])){
                                    if($oe['people_email'] != $booking_details['email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }else{
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }
                            }
                        }
                    }
                }
    
            }
            if($is_sms_sent){
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
            }
            
            $result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
            //}
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxivaxiBusBookings() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $booking_segment = isset($this->_request['booking_segment']) ? strtolower(trim((string)$this->_request['booking_segment'])) : 'all';
        if (!in_array($booking_segment, array('all', 'new_todo'))) {
            $booking_segment = 'all';
        }

        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            //DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime
            //$sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id where b.status_spoc = 1 and (b.status_auth1 = 1 || b.status_auth2 = 1) order by b.time_range asc");
            $current_time = time();
            switch ($type) {
                case '1': //Active Unassigned
                    {
                        if ($booking_segment === 'new_todo') {
                            $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact, a.corporate_name ,tb.username `assign_by_name`,tc.username `assign_to_name`,ta.username mark_booked_by_name from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join admins `a` on b.admin_id=a.id left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id left join taxivaxi_admins `ta` ON b.mark_booked_by = ta.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id where b.is_deleted = 0 and EXISTS (SELECT 1 FROM bus_booking_todo_data td WHERE td.booking_id = b.id AND (td.todo_action_complete_at = '0000-00-00 00:00:00' OR td.todo_action_complete_at IS NULL))";
                            break;
                        }
                        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact, a.corporate_name ,tb.username `assign_by_name`,tc.username `assign_to_name`,ta.username mark_booked_by_name from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join admins `a` on b.admin_id=a.id left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id left join taxivaxi_admins `ta` ON b.mark_booked_by = ta.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id where b.is_deleted = 0 and  (((b.status_auth1 = 1 or b.status_auth2 = 1) OR (TRIM(IFNULL(b.external_booking_id, '')) != '' AND b.status_auth1 = 0 AND b.status_auth2 = 0)) and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth_taxivaxi < 2 OR b.status_auth_taxivaxi=5)) and b.is_assign = 0 and b.date_of_journey > DATE_SUB(NOW(), INTERVAL 24 HOUR) AND b.is_cancelled=0";
                        break;
                    }
                case '3': //Archived Assigned
                    {
                        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact, a.corporate_name,tb.username `assign_by_name`,tc.username `assign_to_name` from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join admins `a` on b.admin_id=a.id left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id where b.is_deleted = 0 and  b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0  ";
                        break;
                    }
                case '5': //Archived Unassigned
                    {
                        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact, a.corporate_name ,tb.username `assign_by_name`,tc.username `assign_to_name` from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join admins `a` on b.admin_id=a.id left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id where b.is_deleted = 0 and  b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and b.date_of_journey < DATE_SUB(NOW(), INTERVAL 24 HOUR) ";
                        break;
                    }
                case '4': //Rejected
                    {
                        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact, a.corporate_name ,tb.username `assign_by_name`,tc.username `assign_to_name` from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join admins `a` on b.admin_id=a.id left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id where b.is_deleted = 0 and  (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) and b.is_invoice = 0 ";
                        break;
                    }
                case '2': //Active Assigned
                    {
                        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact, a.corporate_name ,tb.username `assign_by_name`,tc.username `assign_to_name` from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join admins `a` on b.admin_id=a.id left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id where b.is_deleted = 0 and  ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and b.status_auth_taxivaxi = 3 and b.date_of_journey > DATE_SUB(NOW(), INTERVAL 24 HOUR)) ";
                        break;
                    }
            }

            // Get Operation Management Access Details
            $user_id = $this->_request['user_id'];
            $sql_get_access = mysqli_query($this->db, "SELECT admin_id from admin_oms where om_id = '$user_id' and service_type_id = 4");
            $rslt_access = "";
            while ($rlt = mysqli_fetch_array($sql_get_access, MYSQLI_ASSOC)) {
                //array_push($rslt_access, $rlt);
                $rslt_access = $rlt['admin_id'] . ",";
            }

            if (mysqli_num_rows($sql_get_access) > 0) {
                $query .= " AND b.admin_id IN ('$rslt_access')";
            }

            if ($type == '2' || $type == '4' || $type == '1' || $type == '3' || $type == '5') {
                $query .= " order by b.date_of_journey asc";
            } else {
                $query .= " order by b.date_of_journey asc";
            }
            // END Get Operation Management Access Details



            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from 
						bus_booking_accept_log `bbal`
						left join taxivaxi_admins `ta` on bbal.taxivaxi_user_id = ta.id
						WHERE bbal.booking_id = '$booking_id' ORDER BY bbal.accept_time desc LIMIT 1");

                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $rlt['accepted_by_name'] = $rlta['accepted_by_name'];
                    } else {
                        $rlt['accepted_by_name'] = '';
                    }

                    $sqlslslsl = "SELECT tbts.*,ta.username from bus_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.created desc LIMIT 1";
                    $sql3 = mysqli_query($this->db, $sqlslslsl);

                    if ($rlt3 = mysqli_fetch_array($sql3)) {
                        $taxivaxi_comment1 = "<strong>" . $rlt3['username'] . "</strong>" . " [" . date('d M Y', strtotime($rlt3['status_date'])) . "] : " . $rlt3['tracking_status'] . "<br>";

                        $taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to " . $rlt3['assign_to_name'] . " </strong>";
                    } else {
                        $taxivaxi_comment1 = "";
                        $taxivaxi_comment2 = "";
                    }

                    $rlt['taxi_booking_status'] = $taxivaxi_comment1;
                    $rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;
                    $reassign_sql = mysqli_query($this->db, "SELECT brr.id, brr.reason, brr.request_status, brr.requested_by, brr.approved_at, brr.used_at, ta.username `requested_by_name`
                        FROM bus_reassign_requests `brr`
                        LEFT JOIN taxivaxi_admins `ta` ON ta.id = brr.requested_by
                        WHERE brr.booking_id = '$booking_id'
                          AND brr.request_status IN ('PENDING','APPROVED')
                          AND brr.used_at IS NULL
                        ORDER BY brr.id DESC LIMIT 1");
                    $rlt['reassign_request_id'] = '';
                    $rlt['reassign_request_status'] = '';
                    $rlt['reassign_request_reason'] = '';
                    $rlt['reassign_requested_by_name'] = '';
                    $rlt['has_pending_reassign_request'] = '0';
                    $rlt['has_pending_reassign_request_for_user'] = '0';
                    $rlt['is_reassign_approved_for_user'] = '0';
                    $rlt['approved_reassign_request_id'] = '';
                    if ($reassign_sql && mysqli_num_rows($reassign_sql) > 0) {
                        $reassign_request = mysqli_fetch_array($reassign_sql, MYSQLI_ASSOC);
                        $rlt['reassign_request_id'] = $reassign_request['id'];
                        $rlt['reassign_request_status'] = $reassign_request['request_status'];
                        $rlt['reassign_request_reason'] = $reassign_request['reason'];
                        $rlt['reassign_requested_by_name'] = $reassign_request['requested_by_name'];
                        if (strtoupper($reassign_request['request_status']) === 'PENDING') {
                            $rlt['has_pending_reassign_request'] = '1';
                        }
                        if ((string)$reassign_request['requested_by'] === (string)$auth_id && strtoupper($reassign_request['request_status']) === 'PENDING') {
                            $rlt['has_pending_reassign_request_for_user'] = '1';
                        }
                        $last_assign_time = (!empty($rlt['last_assign_time']) && $rlt['last_assign_time'] !== '0000-00-00 00:00:00') ? $rlt['last_assign_time'] : (isset($rlt['taxivaxi_assign_time']) ? $rlt['taxivaxi_assign_time'] : '');
                        $is_approved_reassign_still_valid = empty($last_assign_time) || $last_assign_time === '0000-00-00 00:00:00' || (!empty($reassign_request['approved_at']) && strtotime($reassign_request['approved_at']) >= strtotime($last_assign_time));
                        if ((string)$reassign_request['requested_by'] === (string)$auth_id && strtoupper($reassign_request['request_status']) === 'APPROVED' && $is_approved_reassign_still_valid) {
                            $rlt['is_reassign_approved_for_user'] = '1';
                            $rlt['approved_reassign_request_id'] = $reassign_request['id'];
                        }
                    }
                    if ($rlt['has_pending_reassign_request_for_user'] !== '1') {
                        $pending_reassign_sql = mysqli_query($this->db, "SELECT id, reason, request_status FROM bus_reassign_requests
                            WHERE booking_id = '$booking_id'
                              AND requested_by = '".(int)$auth_id."'
                              AND request_status = 'PENDING'
                              AND used_at IS NULL
                            ORDER BY id DESC LIMIT 1");
                        if ($pending_reassign_sql && mysqli_num_rows($pending_reassign_sql) > 0) {
                            $pending_reassign = mysqli_fetch_array($pending_reassign_sql, MYSQLI_ASSOC);
                            $rlt['reassign_request_id'] = $pending_reassign['id'];
                            $rlt['reassign_request_status'] = $pending_reassign['request_status'];
                            $rlt['reassign_request_reason'] = $pending_reassign['reason'];
                            $rlt['has_pending_reassign_request_for_user'] = '1';
                        }
                    }
                    if ($rlt['is_reassign_approved_for_user'] !== '1') {
                        $approved_reassign_sql = mysqli_query($this->db, "SELECT id, approved_at FROM bus_reassign_requests
                            WHERE booking_id = '$booking_id'
                              AND requested_by = '".(int)$auth_id."'
                              AND request_status = 'APPROVED'
                              AND used_at IS NULL
                            ORDER BY id DESC LIMIT 1");
                        if ($approved_reassign_sql && mysqli_num_rows($approved_reassign_sql) > 0) {
                            $approved_reassign = mysqli_fetch_array($approved_reassign_sql, MYSQLI_ASSOC);
                            $last_assign_time = (!empty($rlt['last_assign_time']) && $rlt['last_assign_time'] !== '0000-00-00 00:00:00') ? $rlt['last_assign_time'] : (isset($rlt['taxivaxi_assign_time']) ? $rlt['taxivaxi_assign_time'] : '');
                            if (empty($last_assign_time) || $last_assign_time === '0000-00-00 00:00:00' || (!empty($approved_reassign['approved_at']) && strtotime($approved_reassign['approved_at']) >= strtotime($last_assign_time))) {
                                $rlt['is_reassign_approved_for_user'] = '1';
                                $rlt['approved_reassign_request_id'] = $approved_reassign['id'];
                            }
                        }
                    }
                    if ($type == '2') {
                        $tracking_comments = array();
                        $sql_comments = mysqli_query($this->db, "SELECT tbts.id,tbts.tracking_status,tbts.booking_id,tbts.user_id,tbts.status_date,tbts.remark_category,ta.username from bus_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.status_date DESC,tbts.id DESC");
                        if ($sql_comments) {
                            while ($rlt_comment = mysqli_fetch_array($sql_comments, MYSQLI_ASSOC)) {
                                array_push($tracking_comments, $rlt_comment);
                            }
                        }
                        $rlt['tracking_comments'] = $tracking_comments;
                    }

                    $passengers = array();
                    $query_p = "select pb.id,p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;

                    $todo_list_arr = array();
                    $todo_pending_filter = ($booking_segment === 'new_todo') ? " AND (todo_action_complete_at = '0000-00-00 00:00:00' OR todo_action_complete_at IS NULL)" : "";
                    $sql_todos = mysqli_query($this->db, "SELECT id `todo_action_id`, todo_action_text, todo_action_source, todo_action_proof, todo_action_complete_at FROM bus_booking_todo_data WHERE booking_id = $booking_id$todo_pending_filter ORDER BY todo_action_taken_at ASC");
                    if ($sql_todos && mysqli_num_rows($sql_todos) > 0) {
                        while ($rlt_todo = mysqli_fetch_array($sql_todos, MYSQLI_ASSOC)) {
                            $todo_list_arr[] = $rlt_todo;
                        }
                    }
                    $rlt['todo_list'] = $todo_list_arr;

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

    private function acceptTaxivaxiBusBooking() 
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT id from bus_bookings WHERE id = '$booking_id' and status_auth_taxivaxi in (1,3)");
            if (mysqli_num_rows($sql) > 0) {
                $response = array('success' => "0", 'error' => "Bus Booking # $booking_id is already accepted.");
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now() where id = '$booking_id'");
            if ($query) {
                mysqli_query($this->db, "INSERT INTO bus_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");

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
    
   private function rejectTaxivaxiBusBooking() {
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
        
        $sq=mysqli_query($this->db,"select date_of_journey,is_invoice from bus_bookings where id='$booking_id'");
        $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
        $pickup_datetime = $rlt['date_of_journey'];
        $is_invoice = $rlt['is_invoice'];

        $pickup_ts = strtotime($pickup_datetime);
        $limit_ts  = strtotime('+2 days', $pickup_ts);
        if ((time() > $limit_ts) && $is_invoice==1) {
            $success = array(
                'success' => "0",
                'error' => "Journey date has already passed. You cannot cancel this booking."
            );
            $this->response($this->json($success), 200);
        }

        if (!$cancelled_by)
            $cancelled_by = 'TaxiVaxi';
            
        $sq=mysqli_query($this->db,"select date_of_journey,is_invoice from bus_bookings where id='$booking_id'");
        $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
        $pickup_datetime = $rlt['date_of_journey'];
        $is_invoice = $rlt['is_invoice'];

        $pickup_ts = strtotime($pickup_datetime);
        $limit_ts  = strtotime('+2 days', $pickup_ts);
        if ((time() > $limit_ts) && $is_invoice==1) {
            $success = array(
                'success' => "0",
                'error' => "Journey date has already passed. You cannot cancel this booking."
            );
            $this->response($this->json($success), 200);
        }
        
        try {
            if ($cancelled_by) {
                switch ($cancelled_by) {
                    case 'Spoc': {
                            $query = mysqli_query($this->db, "UPDATE bus_bookings set
							status_spoc = '2' , spoc_cancel_date = now(), spoc_cancel_reason = '$reason'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 1': {
                            $query = mysqli_query($this->db, "UPDATE bus_bookings set
							status_auth1 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 2': {
                            $query = mysqli_query($this->db, "UPDATE bus_bookings set
							status_auth2 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason'
							where id = '$booking_id'");
                            break;
                        }
                    case 'TaxiVaxi': {
                            $query = mysqli_query($this->db, "UPDATE bus_bookings set taxivaxi_reject_time = now(), taxivaxi_comment = '$reason' where id = '$booking_id'");
                            break;
                        }
                }
            }

            if ($query) {
                mysqli_query($this->db, "INSERT INTO bus_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");

                mysqli_query($this->db, "UPDATE bus_bookings set status_auth_taxivaxi = 2,is_cancelled=1,last_rejected_by = '$auth_id',last_reject_reason = '$reason',last_reject_date = now() where id = '$booking_id'");

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                $is_assign = 0;
                $admin_id = 0;
                $is_invoice = 0;
                $invoice_id = 0;
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['booking_id'] = $booking_details['reference_no'];
                    $is_assign = $booking_details['is_assign'];
                    $reference_no = $booking_details['reference_no'];
                    $admin_id = $booking_details['admin_id'];
                    $is_invoice = $booking_details['is_invoice'];
                    $invoice_id = $booking_details['invoice_id'];
                    $sql2 = mysqli_query($this->db, "SELECT p.* from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }

                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Rejected");
                    $this->response($this->json($response), 200);
                }


                $portalUsedRes = mysqli_query($this->db, "
                    SELECT portal_used 
                    FROM bus_bookings 
                    WHERE id = '$booking_id'
                    LIMIT 1
                ");

                $portalRow = mysqli_fetch_assoc($portalUsedRes);
                $portal_used = trim($portalRow['portal_used']);

                if (!empty($portal_used)) {

                    $portalRes = mysqli_query($this->db, "
                        SELECT p.id AS portal_id, pw.wallet_balance
                        FROM portals p
                        LEFT JOIN portal_wallets pw ON pw.portal_id = p.id
                        WHERE p.name = '$portal_used'
                        LIMIT 1
                    ");
                    if (mysqli_num_rows($portalRes) > 0) {

                        $portal = mysqli_fetch_assoc($portalRes);

                        $portal_id      = $portal['portal_id'];
                        $balance_before = floatval($portal['wallet_balance']);
                        $balance_after  = $balance_before + $cancellation_paid_by_taxivaxi;

              
                        mysqli_query($this->db, "
                            UPDATE portal_wallets
                            SET wallet_balance = '$balance_after',
                                modified_by = '$admin_id',
                                modified_at = NOW()
                            WHERE portal_id = '$portal_id'
                        ");

                   
                        $remarks = mysqli_real_escape_string(
                            $this->db,
                            'Refund due to bus booking cancel'
                        );

                        mysqli_query($this->db, "
                            INSERT INTO wallet_passbook
                            (portal_id, service_type, transaction_type, amount,
                            balance_before, balance_after,
                            transaction_date, booking_id,
                            created_by, created_at, remarks)
                            VALUES
                            ('$portal_id', 'Flight', 'credit', '$cancellation_paid_by_taxivaxi',
                            '$balance_before', '$balance_after',
                            NOW(), '$reference_no',
                            '$admin_id', NOW(), '$remarks')
                        ");
                    }
                }

                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $billing_entity = $booking_details['billing_entity'];
                
                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                $action_by = $email_content_details['action_by'];
                        
                if ($is_assign == 0) {
                    if ($sms_sender_id == 'TXIVXI'){
                        //SMS to SPOC
                        $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Booking Id " . $booking_details['reference_no'] . " has been rejected by TaxiVaxi due to unavailability of Bus.\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                        sendESMS($booking_details['user_contact'], $m);

                        //SMS to Employee
                        $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Booking Id " . $booking_details['reference_no'] . " has been rejected by TaxiVaxi due to unavailability of Bus.\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                        sendESMS($booking_details['people_contact'], $m);
                    }
                    else if ($sms_sender_id == 'COTRAV'){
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

                        // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$user_name,$refno,'Bus',$action_by,$support_number,$regards];
                        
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
                            
                            $people_name = $oe['people_name'];
                            $refno = $booking_details['reference_no'];
                        
                            // $dynamicData = [$people_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                            
                            $dynamicData = [$people_name,$refno,'Bus',$action_by,$support_number,$regards];
                            
                            if($is_whatsapp_sent){
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);
                            }
                        }
                    }

                    if ($sms_sender_id == 'TXIVXI'){
                        //Send Email to SPOC
                        $mail_body = busBookingRejected($booking_details, '', '', 'spoc', 'TaxiVaxi');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Bus Booking Rejected By Taxivaxi",$mail_body,"",'bus-train@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        //Send Email to SPOC
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                        $mail_body = ctbusBookingRejectedSpoc($booking_details, $oes, $booking_details['user_name'],'Vendor',$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }


                    foreach ($oes as $oe) {
                        if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                            $mail_body = ctbusBookingRejected($booking_details, $oes, $oe['people_name'],'Vendor',$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                 $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    }
                    
                } else {
                        if ($is_invoice == 1) {
                            if($is_billable == '1')
                             mysqli_query($this->db, "UPDATE bus_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='1',cancellation_paid_by_taxivaxi='$cancellation_paid_by_taxivaxi' where id = '$invoice_id' ");
                        else
                            mysqli_query($this->db, "UPDATE bus_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='8',cancellation_paid_by_taxivaxi='$cancellation_paid_by_taxivaxi' where id = '$invoice_id' ");
                            }
                }

                // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Id '.$booking_details['booking_id'].' has been cancelled successfully.');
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
    
    private function assignTaxivaxiBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $boarding_point_taxivaxi = mysqli_escape_string($this->db, $this->_request['boarding_point_taxivaxi']);
        $pickup_datetime_taxivaxi = $this->_request['pickup_datetime_taxivaxi'];
        $ticket_number = mysqli_escape_string($this->db, $this->_request['ticket_number']);
        $pnr_number = mysqli_escape_string($this->db, $this->_request['pnr_number']);
        $bus_type_allocated = $this->_request['bus_type_allocated'];
        $operator_name = mysqli_escape_string($this->db, $this->_request['operator_name']);
        $operator_contact = $this->_request['operator_contact'];
        $seat_number = $this->_request['seat_number'];
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        $portal_used = $this->_request['account_used'];
        $booked_by = $this->_request['booked_by'];
        if($booked_by){
            $booked_by_string = implode(',', $booked_by);
        }else{
            $booked_by_string = '';
        }
        
        $sq=mysqli_query($this->db,"select date_of_journey from bus_bookings where  is_deleted = 0 and id='$booking_id'");
        $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
        $pickup_datetime = $rlt['date_of_journey'];

        $pickup_ts = strtotime($pickup_datetime);
        $limit_ts  = strtotime('+2 days', $pickup_ts);
        if ((time() > $limit_ts) && ( $auth_id!='103' && $auth_id!='8')) {
        
            $success = array(
                'success' => "0",
                'error' => "Journey date has already passed. You cannot assign or reassign."
            );
        
            $this->response($this->json($success), 200);
        }
        
        //  $feb_1 = strtotime('2025-02-01');  
        //     if ($auth_id == '58') {
        //         if (($pickup_ts < $feb_1) ) {
            
        //             $success = array(
        //                 'success' => "0",
        //                 'error' => "Journey date has already passed. You cannot assign or reassign"
        //             );
            
        //             $this->response($this->json($success), 200);
        //         }
                
        //     } else {
        //         if (time() > $limit_ts && ($auth_id!='8' && $auth_id!='103')) {
            
        //             $success = array(
        //                 'success' => "0",
        //                 'error' => "Journey date has already passed. You cannot assign or reassign."
        //             );
            
        //             $this->response($this->json($success), 200);
        //         }
        //     }
        
        try {
            $sq_assign = mysqli_query($this->db, "SELECT is_assign,status_auth_taxivaxi from bus_bookings where is_deleted = 0 and id='$booking_id' LIMIT 1");
            $assign_row = ($sq_assign && mysqli_num_rows($sq_assign) > 0) ? mysqli_fetch_array($sq_assign, MYSQLI_ASSOC) : array();
            $is_assign = isset($assign_row['is_assign']) ? $assign_row['is_assign'] : '0';
            $is_reassign_bus_booking = ($is_assign == '1' || (isset($assign_row['status_auth_taxivaxi']) && $assign_row['status_auth_taxivaxi'] == '3'));

            if ($is_reassign_bus_booking && !$this->isBusReassignApprover($auth_id) && !$this->hasApprovedBusReassignRequest($booking_id, $auth_id)) {
                $this->response($this->json(array('success' => "0", 'error' => 'Bus reassign approval is required for this booking.')), 200);
            }

            $sq=mysqli_query($this->db,"SELECT id from bus_invoice where booking_id='$booking_id'");
             if (mysqli_num_rows($sq) > 0) {
                  $query = mysqli_query($this->db, "UPDATE bus_bookings set
					boarding_point_taxivaxi='$boarding_point_taxivaxi', pickup_datetime_taxivaxi='$pickup_datetime_taxivaxi', portal_used='$portal_used',
					ticket_number = '$ticket_number',
					pnr_number='$pnr_number', bus_type_allocated = '$bus_type_allocated',
					operator_name = '$operator_name', operator_contact = '$operator_contact', seat_number = '$seat_number', is_assign = 1,status_auth_taxivaxi = 3 , last_assign_time=now(),booked_by='$booked_by_string' where id = '$booking_id'");
             }else{
            $query = mysqli_query($this->db, "UPDATE bus_bookings set
					boarding_point_taxivaxi='$boarding_point_taxivaxi', pickup_datetime_taxivaxi='$pickup_datetime_taxivaxi', portal_used='$portal_used',
					ticket_number = '$ticket_number',
					pnr_number='$pnr_number', bus_type_allocated = '$bus_type_allocated',
					operator_name = '$operator_name', operator_contact = '$operator_contact', seat_number = '$seat_number', is_assign = 1,status_auth_taxivaxi = 3 , taxivaxi_assign_time=now(),booked_by='$booked_by_string' where id = '$booking_id'");
             }
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email` from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id where  b.is_deleted = 0 and b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Found");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];

                $oes = array();
                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");

                $seat_nos = ""; //Comma Separated for SMS to SPOC
                if (mysqli_num_rows($sqlp) > 0) {
                    $i = 1;
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $people_id = $rltp['id'];

                        //$coach_number = $this->_request['coach_no_'.$i];
                        $seat_number = $this->_request['seat_no_' . $i];

                        //$rltp['coach_no'] = $coach_number;
                        $rltp['seat_no'] = $seat_number;

                        if ($i == 1) {
                            $seat_nos .= $coach_number . "-" . $seat_number;
                        } else {
                            $seat_nos .= ", " . $coach_number . "-" . $seat_number;
                        }
                        mysqli_query($this->db, "UPDATE people_bus_bookings set seat_no = '$seat_number' WHERE booking_id = '$booking_id' and people_id = '$people_id'");

                        $oes[] = $rltp;
                        $i++;
                    }
                } else {
                    $response = array('success' => "0", 'error' => "Passengers Not Found");
                    $this->response($this->json($response), 200);
                }

                mysqli_query($this->db, "INSERT INTO bus_assign_log(booking_id,taxivaxi_user_id,operator_name,operator_contact,ticket_no,pnr_no,seat_no,boarding_time,boarding_point,portal_used) VALUES ('$booking_id','$auth_id','$operator_name','$operator_contact','$ticket_number','$pnr_number','NA','$pickup_datetime_taxivaxi','$boarding_point_taxivaxi','$portal_used')");
                mysqli_query($this->db, "UPDATE bus_bookings set last_assign_by = '$auth_id' where id = '$booking_id'");

                if ($is_reassign_bus_booking && !$this->isBusReassignApprover($auth_id)) {
                    $this->markBusReassignRequestUsed($booking_id, $auth_id);
                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully');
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

    private function viewBusBookingTaxivaxi() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        
        $user_type = $this->_request['user_type'];
        $booking_id = $this->_request['booking_id'];
        
        $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'bus');
        
        try {
            
            if($authorize){
                $sql = mysqli_query($this->db, "SELECT bb.*,a.bus_mgmt_fee,a.corporate_name,bi.ticket,
					u.user_name, u.email `user_email`, u.user_contact,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
					sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,
					ta.username AS booked_by_name,cta.username AS cancelled_name_taxivaxi,a.is_bus_mgmt_fee_per_booking,e.event_code,e.event_name
					from bus_bookings `bb`
					INNER join admins `a` on bb.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					left join bus_invoice `bi` on bb.id = bi.booking_id
					INNER join users `u` on bb.user_id = u.id
					INNER join `groups` `g` on bb.group_id = g.id
    				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
    				INNER join subgroups `sg` on bb.subgroup_id = sg.id
    				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
    				LEFT JOIN taxivaxi_admins `ta` ON bb.booked_by = ta.id
    				LEFT JOIN taxivaxi_admins `cta` ON bb.last_rejected_by = cta.id
    				LEFT JOIN events `e` ON bb.event_id = e.id
    			    where  bb.id = '$booking_id'");
					
					

                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $sms_sender_id = $result['sms_sender_id'];
                    $is_whatsapp_sent = $result['is_whatsapp_sent'];
                    $is_sms_sent = $result['is_sms_sent'];
    
                    $result['booking_status'] = '';
                    if ($result['status_spoc'] == '1' && $result['status_employee'] == '1') {
                        if ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                            if ($result['status_auth_taxivaxi'] == '1'){
                                if($sms_sender_id == 'TXIVXI')
                                    $result['booking_status'] = 'Accepted By TaxiVaxi';
                                else if($sms_sender_id == 'COTRAV')
                                    $result['booking_status'] = 'Accepted By Vendor';
                            }
                            elseif($result['status_auth_taxivaxi'] == '2'){
                                if($sms_sender_id == 'TXIVXI')
                                    $result['booking_status'] = 'Rejected By TaxiVaxi';
                                else if($sms_sender_id == 'COTRAV')
                                    $result['booking_status'] = 'Rejected By Vendor';
                            }
                            elseif ($result['status_auth_taxivaxi'] == '3')
                                $result['booking_status'] = 'Assigned';
                            else
                                $result['booking_status'] = 'Approved';
                        } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2')
                            $result['booking_status'] = 'Rejected By Approver';
                        else
                            $result['booking_status'] = 'Pending for Approval';
                    } else {
                        if($result['status_spoc'] == '2'){
                            $result['booking_status'] = 'Cancelled By SPOC';
                        }elseif($result['status_employee'] == '2'){
                            $result['booking_status'] = 'Cancelled By Employee';
                        }
                        
                    }
                    
                    // if ($result['status_spoc'] == '1'){
                    //     if ($result['status_auth1'] == '0' || $result['status_auth2'] == '0' || $result['status_auth_taxivaxi'] == '0') {
                    //         $result['booking_status'] = 'Pending for Approval';
                    //     }else if($result['status_auth1'] == '1' || $result['status_auth2'] == '1' || $result['status_auth_taxivaxi'] == '0'){
                    //         $result['booking_status'] = 'Approved';
                    //     }else if($result['status_auth1'] == '1' || $result['status_auth2'] == '1' || $result['status_auth_taxivaxi'] == '1'){
                    //         if($sms_sender_id == 'TXIVXI')
                    //             $result['booking_status'] = 'Accepted By TaxiVaxi';
                    //         else if($sms_sender_id == 'COTRAV')
                    //             $result['booking_status'] = 'Accepted By Cotrav';
                    //     }else if($result['status_auth1'] == '1' || $result['status_auth2'] == '1' || $result['status_auth_taxivaxi'] == '2'){
                    //         if($sms_sender_id == 'TXIVXI')
                    //             $result['booking_status'] = 'Rejected By TaxiVaxi';
                    //         else if($sms_sender_id == 'COTRAV')
                    //             $result['booking_status'] = 'Rejected By Cotrav';
                    //     }else if($result['status_auth1'] == '1' || $result['status_auth2'] == '1' || $result['status_auth_taxivaxi'] == '3'){
                    //         $result['booking_status'] = 'Assigned';
                    //     }
                    // }else{
                    //     $result['booking_status'] = 'Cancelled By SPOC';
                    // }
                    
                    
                      $result['taxivaxi_comment'] = $result['taxivaxi_comment'];
                      $result['is_cancelled'] = $result['is_cancelled'];
                      
                    $sqlfeedback = mysqli_query($this->db, "SELECT *
    					from feedback_types
    					where service_id = 0");
    				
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
                            (SELECT AVG(rating) FROM bus_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                        from bus_services_feedback `tsf`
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
    				
    				$invoice_id = $result['invoice_id'];
                    $passengers = array();
                    $query_p = "select p.id,pb.id as people_booking_id, pb.seat_no,p.people_name,p.people_contact,p.people_email,p.people_cid,p.age,p.gender,p.id_proof_type,p.id_proof_no,
                    p.has_dummy_email,d.name AS designation_name,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`
                    from people `p` 
                    inner join people_bus_bookings `pb` on pb.people_id = p.id 
                    LEFT JOIN designations d ON d.id = p.designation
                    LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id
                    where pb.booking_id = '$booking_id'";
    
                    $sql_p = mysqli_query($this->db, $query_p);
    
                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $bus = $rlt_p['bus_class'];
                        
        
                            $bus_values = explode(',', $bus);
                            
                            $bus_names = array();
                            
                            foreach ($bus_values as $bus_value) {
                                switch (trim($bus_value)) {
                                    case '1':
                                        $bus_names[] = "AC Sleeper";
                                        break;
                                    case '2':
                                        $bus_names[] = "AC Seater";
                                        break;
                                    case '3':
                                        $bus_names[] = "NON AC Sleeper";
                                        break;
                                    case '4':
                                        $bus_names[] = "NON AC Seater";
                                        break;
                                    default:
                                        $bus_names[] = "No Limit"; 
                                        break;
                                }
                            }
                            
                            $rlt_p['bus_eligibilty'] = implode(', ', $bus_names);
                            $passengers[] = $rlt_p;
                        }
                    }
                    //$rlt['Passengers'] = $passengers;
                    $result['People'] = $passengers;
    
                    $sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name`, bbal.accept_time from 
    						bus_booking_accept_log `bbal`
    						left join taxivaxi_admins `ta` on bbal.taxivaxi_user_id = ta.id
    						WHERE bbal.booking_id = '$booking_id' ORDER BY bbal.accept_time desc LIMIT 1");
    
                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $result['accepted_by_name'] = $rlta['accepted_by_name'];
                        $result['accept_time'] = date('d M Y H:i', strtotime($rlta['accept_time']));
                    } else {
                        $result['accepted_by_name'] = 'NA';
                        $result['accept_time'] = 'NA';
                    }
    
                    $sqla = mysqli_query($this->db, "SELECT ta.username `assigned_by_name`, bbal.assign_date from 
    						bus_assign_log `bbal`
    						left join taxivaxi_admins `ta` on bbal.taxivaxi_user_id = ta.id
    						WHERE bbal.booking_id = '$booking_id' ORDER BY bbal.assign_date desc LIMIT 1");
    
                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $result['assigned_by_name'] = $rlta['assigned_by_name'];
                        $result['assign_time'] = date('d M Y H:i', strtotime($rlta['assign_date']));
                    } else {
                        $result['assigned_by_name'] = 'NA';
                        $result['assign_time'] = 'NA';
                    }
    
                    $result2 = array();
                    if ($invoice_id) {
                        $sql2 = mysqli_query($this->db, "SELECT i.*, bills.bill_reference_no, bills.created_at `bill_created`
    							from bus_invoice `i`
    							left join bills on i.bill_id = bills.id
    							where i.id = '$invoice_id'");
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) 
                        {
                            $is_invoice_cancelled = $rlt2['is_cancelled'];
                            if($is_invoice_cancelled == '1')
                            {
                                $result['booking_status'] = 'Invoice Cancelled';
                            }
                            $invoice_status = $rlt2['status'];
                            switch ($invoice_status) {
                                case '1':
                                    $rlt2['invoice_status_str'] = 'Pending SPOC Approval';
                                    break;
                                case '2':
                                    $rlt2['invoice_status_str'] = 'Pending Admin Approval';
                                    break;
                                case '3':
                                    $rlt2['invoice_status_str'] = 'Comment By Client';
                                    break;
                                case '4':
                                    $rlt2['invoice_status_str'] = 'Billed';
                                    break;
                                case '5':
                                    $rlt2['invoice_status_str'] = 'Paid';
                                    break;
                                case '6':
                                    $rlt2['invoice_status_str'] = 'Cleared for Billing';
                                    break;
                                case '7':
                                    $rlt2['invoice_status_str'] = 'Invoice Rejected By Client';
                                    $rlt2['status'] = '3';
                                    break;
                                case '8':
                                    $rlt2['invoice_status_str'] = 'Not to be Billed';
                                    break;
                                case '9':
                                    $rlt2['invoice_status_str'] = 'Pending for Billing Approval';
                                    break;
                                case '10':
                                    $rlt2['invoice_status_str'] = 'Proforma Invoice Generated';
                                    break;
                            }
                            array_push($result2, $rlt2);
                        }
                    }
                    $result['InvoiceDetail'] = $result2;
    
                    $result = array('access_token' => $token_id, 'BookingDetail' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                    $this->response($this->json($response), 200);
                }
            }else{
                $response = array('success' => "0", 'error' => 'You are not authorized to view or manage this booking.', 'id' => $booking_id);
                $this->response($this->json($response), 200);
            }
            
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function viewBusBookingTaxivaxiByInvoiceId() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $invoice_id = $this->_request['booking_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT bb.*,
					u.user_name, u.email `user_email`, u.user_contact
					from bus_bookings `bb`
					left join users `u` on bb.user_id = u.id
					where  bb.invoice_id = '$invoice_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT
							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age,p.gender,p.id_proof_type,p.id_proof_no 
							from people `p`
							left join bus_bookings `bb` on bb.people_id = p.id
							where bb.invoice_id = '$invoice_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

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

    private function getAllTaxivaxiadminBusInvoices() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            if($type == '100')
            {
                $sql = mysqli_query($this->db, "SELECT
                        b.*,
                        i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,
                        u.user_cid, u.user_name, u.user_contact,
                        p.people_cid, p.people_name, p.people_contact,
                        a.corporate_code, a.corporate_name
                        from bus_bookings `b`
                        left join users `u` on b.user_id = u.id
                        left join people `p` on b.people_id = p.id
                        left join bus_invoice `i` on b.invoice_id = i.id
                        left join admins `a` on b.admin_id=a.id
                        where b.is_invoice = 1 and i.status IN (1,2,3,6,7) AND b.booking_datetime > '2023-04-01'
                        order by b.id desc");
            }
            elseif ($type != 3) { //This can be 3 or 7
                $sql = mysqli_query($this->db, "SELECT
                            b.*,
                            i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,
                            u.user_cid, u.user_name, u.user_contact,
                            p.people_cid, p.people_name, p.people_contact,
                            a.corporate_code, a.corporate_name
                            from bus_bookings `b`
                            left join users `u` on b.user_id = u.id
                            left join people `p` on b.people_id = p.id
                            left join bus_invoice `i` on b.invoice_id = i.id
                            left join admins `a` on b.admin_id=a.id
                            where b.is_invoice = 1 and i.status = '$type'
                            order by b.id desc");
            } else {
                $sql = mysqli_query($this->db, "SELECT
                    b.*,
                    i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,
                    u.user_cid, u.user_name, u.user_contact,
                    p.people_cid, p.people_name, p.people_contact,
                    a.corporate_code, a.corporate_name
                    from bus_bookings `b`
                    left join users `u` on b.user_id = u.id
                    left join people `p` on b.people_id = p.id
                    left join bus_invoice `i` on b.invoice_id = i.id
                    left join admins `a` on b.admin_id=a.id
                    where b.is_invoice = 1 and (i.status =3 or i.status=7)
                    order by b.id desc");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];
                    $passengers = array();
                    $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;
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

    private function getAllAdminBusInvoices() {
        $token_id = $this->_request['access_token'];
        $type = intval($this->_request['type']);
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        try {
            $query = "CALL `getAllAdminBusInvoices`('$admin_id', '$type')";
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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

    private function addBusInvoice() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $sms_nodes = array();
        $booking_id = $this->_request['booking_id'];

        $boarding_point_taxivaxi = mysqli_escape_string($this->db, $this->_request['boarding_point_taxivaxi']);
        $pickup_datetime_taxivaxi = $this->_request['pickup_datetime_taxivaxi'];
        $ticket_number = mysqli_escape_string($this->db, $this->_request['ticket_number']);
        $pnr_number = mysqli_escape_string($this->db, $this->_request['pnr_number']);
        $bus_type_allocated = $this->_request['bus_type_allocated'];
        $operator_name = mysqli_escape_string($this->db, $this->_request['operator_name']);
        $operator_contact = $this->_request['operator_contact'];
        $seat_number = $this->_request['seat_number'];
        $portal_used = $this->_request['account_used'];

        $vendor_bill_no = $this->_request['vendor_bill_no'];
        $vendor_tax_amount = $this->_request['vendor_tax_amount'];
        $total_ex_tax = $this->_request['total_ex_tax'];
        $vendor_gst_id = $this->_request['vendor_gst_id'];
        $sac_code = $this->_request['sac_code'];
        $vendor_bill_date = $this->_request['vendor_bill_date'];
        $is_vendor_registered = $this->_request['is_vendor_registered'];

        $operator_total = floatval($this->_request['operator_total']);
        $operator_commission = floatval($this->_request['operator_commission']);
        $operator_commission_is_percent = floatval($this->_request['operator_commission_is_percent']);
        $total = floatval($this->_request['total']);
        
        $sq=mysqli_query($this->db,"select date_of_journey from bus_bookings where id='$booking_id'");
         $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
         $pickup_datetime=$rlt['date_of_journey'];
         $pickup_ts = strtotime($pickup_datetime);
         $limit_ts  = strtotime('+2 days', $pickup_ts);
         
        if ((time() > $limit_ts) && ($auth_id!='103' && $auth_id!='8')) {
            $success = array( 'success' => "0", "error" => "Journey date has already passed. You cannot assign or reassign.");
            $this->response($this->json($success), 200);
        }
        
        // 1,2,3,6,7
        //  $feb_1 = strtotime('2025-02-01');  
            
        //     if ($auth_id == '58') {
        //         if ($pickup_ts < $feb_1) {
            
        //             $success = array(
        //                 'success' => "0",
        //                 'error' => "Journey date has already passed. You cannot assign or reassign"
        //             );
            
        //             $this->response($this->json($success), 200);
        //         }
              
            
        //     } else {
        //         if (time() > $limit_ts && ($auth_id!='8' && $auth_id!='103' && $auth_id!='142')) {
            
        //             $success = array(
        //                 'success' => "0",
        //                 'error' => "Journey date has already passed. You cannot assign or reassign."
        //             );
            
        //             $this->response($this->json($success), 200);
        //         }
        //     }
        
        
        $sqlt=mysqli_query($this->db,"SELECT a.is_bus_mgmt_fee_per_booking,a.bus_mgmt_fee FROM `admins` `a` INNER JOIN bus_bookings `bb` ON a.id=bb.admin_id WHERE bb.id='$booking_id' LIMIT 1");
        if (mysqli_num_rows($sqlt) > 0) {
                $result_a = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
                $is_bus_mgmt_fee_per_booking = $result_a['is_bus_mgmt_fee_per_booking'];
                $bus_mgmt_fee = $result_a['bus_mgmt_fee'];
        }
            if($is_bus_mgmt_fee_per_booking)
            $taxivaxi_charge=$bus_mgmt_fee;
            else
        $taxivaxi_charge = floatval($this->_request['taxivaxi_charge']);
        $taxivaxi_tax_rate = floatval($this->_request['taxivaxi_tax_rate']);
        $taxivaxi_tax_charge = floatval($this->_request['taxivaxi_tax_charge']);
        $mgmt_fee_igst_rate = 18; //floatval($this->_request['mgmt_fee_igst_rate']);
        $mgmt_fee_cgst_rate = 0; //floatval($this->_request['mgmt_fee_cgst_rate']);
        $mgmt_fee_sgst_rate = 0; //floatval($this->_request['mgmt_fee_sgst_rate']);
        $mgmt_fee_igst = ($taxivaxi_charge * $mgmt_fee_igst_rate) / 100; //floatval($this->_request['mgmt_fee_igst']);
        $mgmt_fee_cgst = ($taxivaxi_charge * $mgmt_fee_cgst_rate) / 100; //floatval($this->_request['mgmt_fee_cgst']);
        $mgmt_fee_sgst = ($taxivaxi_charge * $mgmt_fee_sgst_rate) / 100; //floatval($this->_request['mgmt_fee_sgst']);
        $sub_total = floatval($total + $taxivaxi_charge + $taxivaxi_tax_charge);
        $generate_ticket = $this->_request['generate_ticket'];
        $ticket_url = $this->_request['ticket_url'];
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];

        $oes = array();

        try 
        {
            mysqli_query($this->db, "UPDATE bus_bookings set
                boarding_point_taxivaxi='$boarding_point_taxivaxi', pickup_datetime_taxivaxi='$pickup_datetime_taxivaxi',
                ticket_number = '$ticket_number', pnr_number='$pnr_number', bus_type_allocated = '$bus_type_allocated',
                operator_name = '$operator_name', operator_contact = '$operator_contact', seat_number = '$seat_number' where id='$booking_id'"
            );

            $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level,ssi.sender_id `sms_sender_id` from bus_bookings `b` 
            left join admins `a` on b.admin_id = a.id 
            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
            where b.id = '$booking_id'");
            $has_billing_spoc_auth_level;
            $has_billing_admin_auth_level;
            if (mysqli_num_rows($sql) > 0) {
                $result_a = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];
                $has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];
                $sms_sender_id = $result_a['sms_sender_id'];
            }
            
            
            
            
            $sql = mysqli_query($this->db, "SELECT id from bus_invoice WHERE booking_id = '$booking_id'");
           
            if (mysqli_num_rows($sql) > 0) {
               
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $invoice_id = $rlt['id'];
              
                if ($generate_ticket) {
                    
                    $sql = mysqli_query($this->db, "select b.* from bus_bookings `b` where b.id = '$booking_id' LIMIT 1");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $people = array();
                    $sqlp = mysqli_query($this->db, "SELECT p.*,pb.seat_no from people `p` inner join people_bus_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $people[] = $rltp;
                    }
                    $rlt['People'] = $people;
                    $oes = $people;
                       
                    if ($sms_sender_id == 'TXIVXI'){
                        $html = $this->createTicketHTML($rlt, $total);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $html = $this->createCotravTicketHTML($rlt, $total);
                    }

                    /* $response = array('success' => "0", 'error' => $html);
                      $this->response($this->json($response),200); */
                    $ticket_url = $this->createPDF($rlt, $html);
                }
                mysqli_query($this->db, "UPDATE bus_invoice set ticket = '$ticket_url', operator_total='$operator_total', operator_commission='$operator_commission', operator_commission_is_percent='$operator_commission_is_percent', total = '$total',taxivaxi_charge='$taxivaxi_charge',taxivaxi_tax_rate = '$taxivaxi_tax_rate',taxivaxi_tax_charge = '$taxivaxi_tax_charge', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst', sub_total = '$sub_total', vendor_bill_no = '$vendor_bill_no', vendor_gst_id = '$vendor_gst_id', vendor_tax_amount = '$vendor_tax_amount', sac_code = '$sac_code', vendor_bill_date = now(), total_ex_tax = '$total_ex_tax', is_vendor_registered = '0' WHERE booking_id = '$booking_id'");
                //$query = mysqli_query($this->db,"UPDATE bus_bookings set is_invoice=1, invoice_id='$invoice_id' WHERE id = '$booking_id'");
            } else {
                try {
                    $status = 1;
                    $previous_status = 0;

                    if ($has_billing_spoc_auth_level == '0' && $has_billing_admin_auth_level == '0') {
                        $status = 6;
                        $previous_status = 2;
                    } elseif ($has_billing_spoc_auth_level == '0' && $has_billing_admin_auth_level == '1') {
                        $status = 2;
                        $previous_status = 1;
                    }

                    mysqli_query($this->db, "INSERT into bus_invoice (booking_id,
							operator_total, operator_commission, operator_commission_is_percent,
							mgmt_fee_igst_rate,mgmt_fee_cgst_rate,mgmt_fee_sgst_rate,
							mgmt_fee_igst,mgmt_fee_cgst,mgmt_fee_sgst,
							total,taxivaxi_charge, taxivaxi_tax_rate, taxivaxi_tax_charge, sub_total,
							is_paid, created, modified,status, previous_status, vendor_bill_no, vendor_gst_id, vendor_tax_amount, sac_code, vendor_bill_date, total_ex_tax, is_vendor_registered)
							VALUES ('$booking_id',
							'$operator_total', '$operator_commission', '$operator_commission_is_percent',
							'$mgmt_fee_igst_rate','$mgmt_fee_cgst_rate','$mgmt_fee_sgst_rate',
							'$mgmt_fee_igst','$mgmt_fee_cgst','$mgmt_fee_sgst',
							'$total', '$taxivaxi_charge', '$taxivaxi_tax_rate', '$taxivaxi_tax_charge', '$sub_total',
							0, now(), now(),$status, $previous_status, '$vendor_bill_no', '$vendor_gst_id','$vendor_tax_amount','$sac_code',now(),'$total_ex_tax', '1')");

                    $invoice_id = mysqli_insert_id($this->db);
                    
                    if ($invoice_id) {
                        try {
                            if ($generate_ticket) {
                                $sql = mysqli_query($this->db, "select b.* from bus_bookings `b` where b.id = '$booking_id' LIMIT 1");
                                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                                $people = array();
                                $sqlp = mysqli_query($this->db, "SELECT p.*,pb.seat_no from people `p` inner join people_bus_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                                while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                                    $people[] = $rltp;
                                }
                                $rlt['People'] = $people;
                                $oes = $people;

                                if ($sms_sender_id == 'TXIVXI'){
                                    $html = $this->createTicketHTML($rlt, $total);
                                }else if ($sms_sender_id == 'COTRAV'){
                                    $html = $this->createCotravTicketHTML($rlt, $total);
                                }
                                $ticket_url = $this->createPDF($rlt, $html);
                            }
                            mysqli_query($this->db, "UPDATE bus_bookings set is_invoice=1, invoice_id='$invoice_id' WHERE id = '$booking_id'");
                            //SET Bus Ticket URL
                            mysqli_query($this->db, "UPDATE bus_invoice set ticket = '$ticket_url' WHERE booking_id = '$booking_id'");
                        } catch (Exception $e) {
                            $response = array('success' => "0", 'error' => $e->getMessage());
                            $this->response($this->json($response), 200);
                        }
                    } else {
                        $response = array('success' => "0", 'error' => "Invoice Not Created");
                        $this->response($this->json($response), 200);
                    }
                } catch (Exception $e) {
                    $response = array('success' => "0", 'error' => $e->getMessage());
                    $this->response($this->json($response), 200);
                }
            }
            
            $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            } else {
                $response = array('success' => "0", 'error' => "Booking Not Added");
                $this->response($this->json($response), 200);
            }
            $booking_details['booking_id'] = $booking_details['reference_no'];
            $reference_no = $booking_details['reference_no'];
            $sms_sender_id = $booking_details['sms_sender_id'];
            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
            $is_sms_sent = $booking_details['is_sms_sent'];
            $admin_id = $booking_details['admin_id'];
            $raised_by = $booking_details['created_type'];
            $billing_entity = $booking_details['billing_entity'];
            
            $sql = mysqli_query($this->db, "SELECT * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = " . $booking_details['subgroup_id'] . ")");
            if (mysqli_num_rows($sql) > 0) {
                $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $booking_details['approver1_contact'] = $approver1['contact_no'];
                $booking_details['approver1_name'] = $approver1['name'];
                $booking_details['approver1_email'] = $approver1['email'];
                $booking_details['approver1_cid'] = $approver1['cid'];
            }
            $sql = mysqli_query($this->db, "SELECT * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");
            if (mysqli_num_rows($sql) > 0) {
                $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $booking_details['approver2_contact'] = $approver2['contact_no'];
                $booking_details['approver2_name'] = $approver2['name'];
                $booking_details['approver2_email'] = $approver2['email'];
                $booking_details['approver2_cid'] = $approver2['cid'];
            }

            $sql = mysqli_query($this->db, "select b.* from bus_bookings `b` where b.id = '$booking_id' LIMIT 1");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $people = array();
            $sqlp = mysqli_query($this->db, "SELECT p.*,pb.seat_no from people `p` inner join people_bus_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
            while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                $people[] = $rltp;
            }
            $rlt['People'] = $people;
            $oes = $people;
            
            // $html = $this->createTicketHTML($rlt, $total);
            // $ticket_url = $this->createPDF($rlt, $html);
            
            // $response = array('success' => "0", 'error' => $ticket_url);
            // $this->response($this->json($response), 200);
             
            $user_details = $user_details . 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';
            $raised_by=$booking_details['created_type'];
               if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,'1','bus-train@cotrav.co','Assigned',$billing_entity);
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
              
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($send_email == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            //Email to spoc
                            $mail_body = busBookingAssigned_New($booking_details, $user_details, $oes, 'spoc',$booking_details['user_name']);
        
                            if ($booking_details['admin_id'] == '138')
                                $cc_addresses .= "sapna@pragati.group";
                                $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Bus Details Confirmed " ,$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"",$ticket_url);
                            
                        }else if ($sms_sender_id == 'COTRAV'){
                            //Email to spoc
                            $mail_body = ctbusBookingAssigned_NewSpoc($booking_details, $user_details, $oes, 'spoc',$booking_details['user_name'],$email_content_details);
                            if ($booking_details['admin_id'] == '138')
                                $cc_addresses .= "sapna@pragati.group";
                                
                             $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Bus Details Confirmed ",$mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$ticket_url);
                        }
                    }
                }else{
                    if ($send_email == '1') {
                        foreach ($oes as $oe) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = busBookingAssigned_New($booking_details, $user_details, $oes, 'employee',$oe['people_name']);
                                 $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Bus Details Confirmed ",$mail_body,"",'bus-train@cotrav.co',$cc_addresses,"",$ticket_url);
                            }else  if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctbusBookingAssigned_NewEmployee($booking_details, $user_details, $oes, 'employee',$oe['people_name'],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Bus Details Confirmed " ,$mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$ticket_url);
                             
                            }
                        }
                        }
                    }
            
           
            if ($send_sms == '1') {
                //SMS to Employees
                foreach ($oes as $oe) 
                {
                    $people_name = $oe['people_name'];
                    $seat_number = $oe['seat_no'];
                    $people_contact = $oe['people_contact'];
                    $taxivaxi_pickup_time = taxivaxi_date($pickup_datetime_taxivaxi, true);
                    
                    $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train',$billing_entity);
                    $support_contact = $email_content_details['bus_support_number'];
                    $regards = $email_content_details['regards'];
                    
                    
                    
                    
                    
                    if ($sms_sender_id == 'TXIVXI'){
                        $msg = "Dear " . $people_name . "\n\nYour Booking ID " . $booking_details['reference_no'] . " is assigned.\n\nOperator: $operator_name\nPNR No: $pnr_number\nTicket No: $ticket_number\nSeat No: " . $oe['seat_no'] . "\nBus Type: $bus_type_allocated\nBoarding Time: " . taxivaxi_date($pickup_datetime_taxivaxi, true) . "\nBoarding Point: $boarding_point_taxivaxi\n\nIn case of any query, please call at $operator_contact.\n\nRgrds,\nTaxiVaxi";
                        sendESMS($people_contact, $msg);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_assigned"; 
                        //SMS to Spoc
                        $placeholders = [
                            'name' => $people_name,
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $people_contact,
                            'placeholders' => $placeholders
                        ];
                    }
                    
                    // $response = array('success' => "0", 'error' => $ticket_url);
                    // $this->response($this->json($response), 200);
            
                    //Send WhatsApp Message
                    if ($sms_sender_id == 'COTRAV') {
                        if($is_whatsapp_sent){
                            
                            $dynamicData = [$people_name,$reference_no,$operator_name,$pnr_number,$ticket_number,$seat_number,$bus_type_allocated,$taxivaxi_pickup_time,$boarding_point_taxivaxi,$support_contact,$regards];
                            sendCheerioWhatsTXIVXIappMessage($people_contact,'bus_booking_assigned2', $dynamicData,$ticket_url,$reference_no);
                        }
                        
                    }else if($sms_sender_id == 'TXIVXI'){
                        $dynamicData = [$people_name,$reference_no,$operator_name,$pnr_number,$ticket_number,$seat_number,$bus_type_allocated,$taxivaxi_pickup_time,$boarding_point_taxivaxi,$operator_contact];
                        sendWhatsappMessage('bus_booking_assigned', $dynamicData, $ticket_url, '91'.$people_contact,$reference_no);
                    }
                }
            }
            if($is_sms_sent){
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
            }
            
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
                                modified_by = '$admin_id', 
                                modified_at = NOW()
                            WHERE portal_id = '$old_portal_id'
                        ");
            
                        $refundInsert = "
                            INSERT INTO wallet_passbook
                            (portal_id, service_type, transaction_type, amount, balance_before, balance_after, transaction_date, booking_id, created_by, created_at, remarks)
                            VALUES
                            (
                                '$old_portal_id', 'Bus', 'credit', '$old_amount',
                                (SELECT wallet_balance - $old_amount FROM portal_wallets WHERE portal_id='$old_portal_id'),
                                (SELECT wallet_balance FROM portal_wallets WHERE portal_id='$old_portal_id'),
                                NOW(), '$reference_no', '$admin_id', NOW(), '$refund_remarks'
                            )
                        ";
                        if (!mysqli_query($this->db, $refundInsert)) {
                            echo "Error (refund insert): " . mysqli_error($this->db);
                        }
                    }
            
                    // Debit new portal
                    $debit_remarks = mysqli_real_escape_string($this->db, "Booking reassigned, debit amount");
                    $new_balance = $current_balance - $operator_total;
            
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
                        ('$portal_id', 'Bus', 'debit', '$operator_total', '$current_balance', '$new_balance', '$reference_no', NOW(), '$admin_id', NOW(), '$debit_remarks')
                    ";
                    if (!mysqli_query($this->db, $debitInsert)) {
                        echo "Error (debit insert): " . mysqli_error($this->db);
                    }
            
                } else {
            
                   
                   $diff = $operator_total - $old_amount;

                                if ($diff != 0) {

                                
                                    $refund_balance = $current_balance + $old_amount;
                                    $refund_remarks = mysqli_real_escape_string(
                                        $this->db,
                                        "Booking amount change, old amount refunded"
                                    );

                                    mysqli_query($this->db, "
                                        UPDATE portal_wallets
                                        SET wallet_balance = '$refund_balance',
                                            modified_by = '$admin_id',
                                            modified_at = NOW()
                                        WHERE portal_id = '$portal_id'
                                    ");

                                    mysqli_query($this->db, "
                                        INSERT INTO wallet_passbook
                                        (portal_id, service_type, transaction_type, amount,
                                        balance_before, balance_after, transaction_date,
                                        booking_id, created_by, created_at, remarks)
                                        VALUES
                                        ('$portal_id', 'Bus', 'credit', '$old_amount',
                                        '$current_balance', '$refund_balance',
                                        NOW(), '$reference_no', '$admin_id', NOW(), '$refund_remarks')
                                    ");

                                    
                                    $new_balance = $refund_balance - $operator_total;
                                    $debit_remarks = mysqli_real_escape_string(
                                        $this->db,
                                        "Booking assign amount debited"
                                    );

                                    mysqli_query($this->db, "
                                        UPDATE portal_wallets
                                        SET wallet_balance = '$new_balance',
                                            modified_by = '$admin_id',
                                            modified_at = NOW()
                                        WHERE portal_id = '$portal_id'
                                    ");

                                    mysqli_query($this->db, "
                                        INSERT INTO wallet_passbook
                                        (portal_id, service_type, transaction_type, amount,
                                        balance_before, balance_after, transaction_date,
                                        booking_id, created_by, created_at, remarks)
                                        VALUES
                                        ('$portal_id', 'Bus', 'debit', '$operator_total',
                                        '$refund_balance', '$new_balance',
                                        NOW(), '$reference_no', '$admin_id', NOW(), '$debit_remarks')
                                    ");
                                }
                }
            }
            
            //Insert Assign Log
            mysqli_query($this->db, "INSERT INTO bus_assign_log(booking_id,taxivaxi_user_id,operator_name,operator_contact,ticket_no,pnr_no,seat_no,boarding_time,boarding_point,portal_used) VALUES ('$booking_id','$auth_id','$operator_name','$operator_contact','$ticket_number','$pnr_number','NA','$pickup_datetime_taxivaxi','$boarding_point_taxivaxi','$portal_used')");

            mysqli_query($this->db, "UPDATE bus_bookings set last_assign_by = '$auth_id' where id = '$booking_id'");

            $croma_post_booking_call = array('called' => false);
            $croma_base_url = defined('TCS_CROMA_BASE_URL') ? trim((string)TCS_CROMA_BASE_URL) : '';
            $is_valid_croma_base_url = (stripos($croma_base_url, 'http://') === 0 || stripos($croma_base_url, 'https://') === 0);

            $request_id_for_croma = '';
            if (!empty($booking_details['external_booking_id'])) {
                $request_id_for_croma = trim((string)$booking_details['external_booking_id']);
            } elseif (!empty($booking_details['tr_no'])) {
                $request_id_for_croma = trim((string)$booking_details['tr_no']);
            } else {
                $request_id_for_croma = trim((string)$booking_details['reference_no']);
            }

            $seat_number_for_croma = isset($seat_number) ? trim((string)$seat_number) : '';
            if ($seat_number_for_croma === '' && !empty($oes) && isset($oes[0]['seat_no'])) {
                $seat_number_for_croma = trim((string)$oes[0]['seat_no']);
            }

            $ticket_link_for_croma = '';
            if (!empty($ticket_url)) {
                $ticket_link_for_croma = (string)$ticket_url;
            } elseif (!empty($this->_request['ticket_url'])) {
                $ticket_link_for_croma = trim((string)$this->_request['ticket_url']);
            }

            $bus_options_to = array(
                array(
                    "fromCity" => isset($booking_details['pickup_city']) ? (string)$booking_details['pickup_city'] : "",
                    "toCity" => isset($booking_details['drop_city']) ? (string)$booking_details['drop_city'] : "",
                    "busCompany" => isset($operator_name) ? (string)$operator_name : "",
                    "busNo" => isset($ticket_number) ? (string)$ticket_number : "",
                    "priceBusTicket" => (string)$total,
                    "departureDateTimeBus" => $this->formatCromaDateTimeBus(isset($pickup_datetime_taxivaxi) ? $pickup_datetime_taxivaxi : ""),
                    "arrivalDateTimeBus" => $this->formatCromaDateTimeBus(isset($pickup_datetime_taxivaxi) ? $pickup_datetime_taxivaxi : ""),
                    "departureStop" => isset($boarding_point_taxivaxi) ? (string)$boarding_point_taxivaxi : "",
                    "arrivalStop" => isset($booking_details['drop_city']) ? (string)$booking_details['drop_city'] : "",
                    "attachLink" => $ticket_link_for_croma,
                    "busTicketNo" => isset($ticket_number) ? (string)$ticket_number : "",
                    "busPnrNo" => isset($pnr_number) ? (string)$pnr_number : "",
                    "busSeatNo" => $seat_number_for_croma,
                    "finalPrice" => (string)$total,
                )
            );

            $croma_payload = array(
                "tenantToken" => "ION",
                "role" => "TRAVEL_VENDOR",
                "action" => "Submitted",
                "requestId" => $request_id_for_croma,
                "busOptions" => array(
                    array(
                        "busOptionsTo" => $bus_options_to
                    )
                )
            );

            if ($is_valid_croma_base_url) {
                $croma_post_booking_url = rtrim($croma_base_url, '/') . '/api/v1/travelVendorPostBookingDetails';
                $croma_tokens = $this->generateTcsCromaTokenBus();
                if (!$croma_tokens['success']) {
                    $croma_post_booking_resp = array(
                        "success" => false,
                        "status" => "ERROR",
                        "message" => "Unable to generate Croma access tokens",
                        "statuscode" => "502",
                        "token_error" => $croma_tokens
                    );
                } else {
                    $croma_post_booking_resp = $this->postJsonPayloadWithCromaTokensBus(
                        $croma_post_booking_url,
                        $croma_payload,
                        $croma_tokens
                    );
                }
                $croma_exchange_log_file = $this->saveCromaApiExchangeLogBus(
                    'postBookingDetailsBus',
                    $booking_id,
                    $reference_no,
                    $croma_post_booking_url,
                    true,
                    $croma_payload,
                    $croma_post_booking_resp
                );
                $croma_post_booking_call = array(
                    'called' => true,
                    'url' => $croma_post_booking_url,
                    'request' => $croma_payload,
                    'response' => $croma_post_booking_resp,
                    'exchange_log_file' => $croma_exchange_log_file
                );
            } else {
                $croma_exchange_log_file = $this->saveCromaApiExchangeLogBus(
                    'postBookingDetailsBus',
                    $booking_id,
                    $reference_no,
                    '',
                    false,
                    $croma_payload,
                    array('success' => false, 'message' => 'CROMA_API_BASE_URL is missing or invalid')
                );
                $croma_post_booking_call = array(
                    'called' => false,
                    'reason' => 'CROMA_API_BASE_URL is missing or invalid',
                    'configured_base_url' => $croma_base_url,
                    'request' => $croma_payload,
                    'exchange_log_file' => $croma_exchange_log_file
                );
            }

            $result = array('message' => 'Invoice Generated Successfully', 'invoice_id' => $invoice_id);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    private function editBusInvoice() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $boarding_point_taxivaxi = mysqli_escape_string($this->db, $this->_request['boarding_point_taxivaxi']);
        $pickup_datetime_taxivaxi = $this->_request['pickup_datetime_taxivaxi'];
        $ticket_number = mysqli_escape_string($this->db, $this->_request['ticket_number']);
        $pnr_number = mysqli_escape_string($this->db, $this->_request['pnr_number']);
        $bus_type_allocated = $this->_request['bus_type_allocated'];
        $operator_name = mysqli_escape_string($this->db, $this->_request['operator_name']);
        $operator_contact = $this->_request['operator_contact'];
        $seat_number = $this->_request['seat_number'];

        $total = floatval($this->_request['total']);
        //$random_add = mt_rand(70,100);
        $sqlt=mysqli_query($this->db,"SELECT a.is_bus_mgmt_fee_per_booking,a.bus_mgmt_fee FROM `admins` `a` INNER JOIN bus_bookings `bb` ON a.id=bb.admin_id WHERE bb.id= (SELECT booking_id FROM bus_invoice WHERE id = '$invoice_id' LIMIT 1) LIMIT 1");
        if (mysqli_num_rows($sqlt) > 0) {
                $result_a = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
                $is_bus_mgmt_fee_per_booking = $result_a['is_bus_mgmt_fee_per_booking'];
                $bus_mgmt_fee = $result_a['bus_mgmt_fee'];
        }
        if($is_bus_mgmt_fee_per_booking)
        $taxivaxi_charge=$bus_mgmt_fee;
        else
        $taxivaxi_charge = floatval($this->_request['taxivaxi_charge']);
        $taxivaxi_tax_rate = floatval($this->_request['taxivaxi_tax_rate']);
        $taxivaxi_tax_charge = floatval($this->_request['taxivaxi_tax_charge']);
        $mgmt_fee_igst_rate = 18; //floatval($this->_request['mgmt_fee_igst_rate']);
        $mgmt_fee_cgst_rate = 0; //floatval($this->_request['mgmt_fee_cgst_rate']);
        $mgmt_fee_sgst_rate = 0; //floatval($this->_request['mgmt_fee_sgst_rate']);
        $mgmt_fee_igst = ($taxivaxi_charge * $mgmt_fee_igst_rate) / 100; //floatval($this->_request['mgmt_fee_igst']);
        $mgmt_fee_cgst = ($taxivaxi_charge * $mgmt_fee_cgst_rate) / 100; //floatval($this->_request['mgmt_fee_cgst']);
        $mgmt_fee_sgst = ($taxivaxi_charge * $mgmt_fee_sgst_rate) / 100; //floatval($this->_request['mgmt_fee_sgst']);
        $sub_total = floatval($this->_request['sub_total']);

        try {
            /* mysqli_query($this->db,"UPDATE bus_invoice SET
              total='$total',
              taxivaxi_charge='$taxivaxi_charge',
              taxivaxi_tax_rate='$taxivaxi_tax_rate', taxivaxi_tax_charge='$taxivaxi_tax_charge',
              sub_total='$sub_total', modified=now()
              where id='$invoice_id'"
              ); */

            $sql = mysqli_query($this->db, "select b.*,p.people_name,ssi.sender_id `sms_sender_id` from bus_bookings `b` 
            left join people `p` on b.people_id = p.id 
            left join admins `a` on b.admin_id = a.id 
            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
            where b.id = (SELECT booking_id FROM bus_invoice WHERE id = '$invoice_id') LIMIT 1");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            
            $sms_sender_id = $rlt['sms_sender_id'];

            $people = array();
            $sqlp = mysqli_query($this->db, "SELECT p.*,pb.seat_no from people `p` inner join people_bus_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
            while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                $people[] = $rltp;
            }
            $rlt['People'] = $people;
            
                                if ($sms_sender_id == 'TXIVXI'){
                                    $html = $this->createTicketHTML($rlt, $total);
                                }else if ($sms_sender_id == 'COTRAV'){
                                    $html = $this->createCotravTicketHTML($rlt, $total);
                                }

            // $html = $this->createTicketHTML($rlt, $total);
            $ticket_url = $this->createPDF($rlt, $html);

            $query = "UPDATE bus_invoice set ticket = '$ticket_url', total = '$total',taxivaxi_charge='$taxivaxi_charge',taxivaxi_tax_rate = '$taxivaxi_tax_rate',taxivaxi_tax_charge = '$taxivaxi_tax_charge', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst', sub_total = '$sub_total' WHERE id = '$invoice_id'";

            //echo $query; die;
            mysqli_query($this->db, "UPDATE bus_invoice set ticket = '$ticket_url', total = '$total',taxivaxi_charge='$taxivaxi_charge',taxivaxi_tax_rate = '$taxivaxi_tax_rate',taxivaxi_tax_charge = '$taxivaxi_tax_charge', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst', sub_total = '$sub_total' WHERE id = '$invoice_id'");

            mysqli_query($this->db, "UPDATE bus_bookings set
					boarding_point_taxivaxi='$boarding_point_taxivaxi', pickup_datetime_taxivaxi='$pickup_datetime_taxivaxi',
					ticket_number = '$ticket_number',
					pnr_number='$pnr_number', bus_type_allocated = '$bus_type_allocated',
					operator_name = '$operator_name', operator_contact = '$operator_contact', seat_number = '$seat_number' where id IN (SELECT booking_id FROM bus_invoice WHERE id = '$invoice_id')"
            );

            $success = array('success' => "1", "error" => "", "response" => "Update Successfully");
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function viewBusInvoice() {
        $token_id = $this->_request['access_token'];
        // $admin_id = $this->checkAdmin($token_id);
        $invoice_id = $this->_request['booking_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					i.*,
					b.reference_no, b.booking_datetime,b.operator_name,b.operator_contact,b.date_of_journey,b.pickup_datetime_taxivaxi
				 	from bus_invoice `i`
				 	left join bus_bookings `b` on i.booking_id=b.id
				 	where i.id = '$invoice_id'");

            $sql2 = mysqli_query($this->db, "SELECT b.*,
					r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
					tm.name `taxi_model_name_o`,
					u.user_name, u.email `user_email`, u.user_contact, u.user_cid,
					i.sub_total
					from bus_bookings `b`
					left join rates `r` on b.rate_id = r.id
					left join taxi_models `tm` on b.taxi_model_id = tm.id
					left join user_bookings `ub` on ub.booking_id = b.id
					left join users `u` on b.user_id = u.id
					left join bus_invoice `i` on b.invoice_id = i.id
					where  i.id = '$invoice_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                $result = array('access_token' => $token_id, 'Invoice' => $result, 'BookingDetails' => $result2);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => $booking_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Billings

    private function adminCommentBusInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE bus_invoice SET previous_status=status, status=7,
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', admin_reject_time=now() WHERE id = $invoice_id");
        $sql = mysqli_query($this->db, "SELECT i.booking_id from bus_invoice `i` inner join bus_bookings `b` on i.booking_id = b.id where i.status = 2 and b.admin_id = '$admin_id' order by i.booking_id");

        $pending_invoices = array();
        if (mysqli_num_rows($sql) > 0) {
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $pending_invoices[] = $row['booking_id'];
            }
        }

        $success = array('success' => "1", "error" => "", "response" => array('message' => "Success", 'PendingInvoices' => $pending_invoices));
        $this->response($this->json($success), 200);
    }

    private function adminClearBusInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $accepted_by = $this->_request['accepted_by'];

        $query = mysqli_query($this->db, "UPDATE bus_invoice SET previous_status=status,
				status=6, accepted_by='$accepted_by', admin_accept_time=now() WHERE id = $invoice_id");

        $q = "SELECT i.booking_id from bus_invoice `i` inner join bus_bookings `b` on i.booking_id = b.id where i.status = 2 and b.admin_id = '$admin_id' order by i.booking_id";
        $sql = mysqli_query($this->db, $q);

        $pending_invoices = array();
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $pending_invoices[] = $rlt['booking_id'];
            }
        }

        $success = array('success' => "1", "error" => "", "response" => array('message' => "Success", 'PendingInvoices' => $pending_invoices));
        $this->response($this->json($success), 200);
    }

    private function spocCommentBusInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin_id = $this->checkEmployee($token_id);
        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE bus_invoice SET previous_status=status, status=3,
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', spoc_reject_time=now() WHERE id = $invoice_id");

        $q = "SELECT i.booking_id from bus_invoice `i` inner join bus_bookings `b` on i.booking_id = b.id where i.status =1 and b.user_id = '$admin_id' order by i.booking_id";
        $sql = mysqli_query($this->db, $q);

        $pending_invoices = array();
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $pending_invoices[] = $rlt['booking_id'];
            }
        }

        $success = array('success' => "1", "error" => "", "response" => array('message' => "Success", 'PendingInvoices' => $pending_invoices));
        $this->response($this->json($success), 200);
    }

    private function spocClearBusInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $admin_id = $this->checkEmployee($token_id);
        $accepted_by = $this->_request['accepted_by'];

        $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from bus_invoice `i` left join bus_bookings `b` on i.booking_id = b.id left join admins `a` on b.admin_id = a.id where i.id = '$invoice_id'");
        $has_billing_spoc_auth_level;
        $has_billing_admin_auth_level;
        if (mysqli_num_rows($sql) > 0) {
            $result_a = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];
            $has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];
        }


        if ($has_billing_spoc_auth_level == '1' && $has_billing_admin_auth_level == '0') {
            $query = mysqli_query($this->db, "UPDATE bus_invoice SET previous_status=2, status=6, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
        } else {
            $query = mysqli_query($this->db, "UPDATE bus_invoice SET previous_status=status,
				status=2, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
        }

        $q = "SELECT i.booking_id from bus_invoice `i` inner join bus_bookings `b` on i.booking_id = b.id where i.status =1 and b.user_id = '$admin_id' order by i.booking_id";
        $sql = mysqli_query($this->db, $q);

        $pending_invoices = array();
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $pending_invoices[] = $rlt['booking_id'];
            }
        }

        $success = array('success' => "1", "error" => "", "response" => array('message' => "Success", 'PendingInvoices' => $pending_invoices));
        $this->response($this->json($success), 200);
    }

    private function taxivaxiAdminCommentBusInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = mysqli_query($this->db, "UPDATE bus_invoice SET previous_status=status, status=1, comment_taxivaxi='$comment' WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }

    public function businvoiceStatusBilled() {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM bus_invoice WHERE id IN(" . $invoice_ids . ")";
        $sql = mysqli_query($this->db, $sql_query2);
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $sum_amount = $result['sub_total'];

        $bk_id = explode(",", $booking_ids)[0];
        $sql_query3 = "SELECT b.admin_id, a.corporate_code FROM bus_bookings `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bk_id'";
        $sql3 = mysqli_query($this->db, $sql_query3);
        $result = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $admin_id = $result['admin_id'];
        $corporate_code = $result['corporate_code'];

        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id) VALUES ('$invoice_ids', '$booking_ids', '$sum_amount', 3, '$admin_id')");
        $bill_id = (string) mysqli_insert_id($this->db);

        $sql_query = "UPDATE bus_invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $success = array('success' => "1", "error" => "", "response" => $result['sub_total'], "bill_id" => $bill_ref_no);
        $this->response($this->json($success), 200);
    }

    public function billStatusPaid() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $bill_type = $this->_request['bill_type'];
        $payment_date = $this->_request['payment_date'];
        $payment_amount = $this->_request['payment_amount'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_account_no = $this->_request['payment_account_no'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query = "UPDATE bills SET
				is_paid=1, payment_date='$payment_date', payment_amount='$payment_amount',
				payment_mode='$payment_mode', payment_account_no='$payment_account_no'
				WHERE id='$bill_id'";
        $query = mysqli_query($this->db, $sql_query);

        $invoice_ids = '';
        $sql = mysqli_query($this->db, "SELECT invoice_ids FROM bills WHERE id IN (" . $bill_id . ")");
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
                $invoice_ids = $invoice_ids . $rlt['invoice_ids'] . ",";
        }
        $invoice_ids = rtrim($invoice_ids, ",");

        $sql_query2 = '';
        if ($bill_type == '3')
            $sql_query2 = "UPDATE bus_invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
        else
            $sql_query2 = "UPDATE invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
        $query2 = mysqli_query($this->db, $sql_query2);

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }

    //End Billing

    private function getAllCIBusInvoices() {
        $token_id = $this->_request['access_token'];

        if ($token_id != '2FZTQVr4YV6XpJRX') {
            $response = array('success' => "0", 'error' => 'You are not authorized to this page');
            $this->response($this->json($response), 200);
        }
        try {
            $sql = mysqli_query($this->db, "SELECT
					b.*,
					i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,bills.created_at `bill_raised`,bills.payment_date,bills.payment_account_no `payment_ref_no`,i.created `invoice_created`,
					u.user_cid, u.user_name,
					a.corporate_code
					from bus_bookings `b`
					left join invoice `i` on b.invoice_id = i.id
					left join bills on i.bill_id = bills.id
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id=a.id
					where b.is_invoice = '1' and b.admin_id = '1' and i.status = '5'
					order by b.id desc");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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

    // ******* BUS LOGINS START *********//

    private function getallBusIds() {
        $token_id = $this->_request['access_token'];
        // $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $today = date('Y-m-d');
        $last = date('Y-m-t', strtotime($today));
        $year = date('Y');
        $month = date('m');
        $first = $year . "-" . $month . "-01";

        try {
            $query = "SELECT * from portals WHERE is_bus='1' order by name";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $name = strtolower($rlt['name']);

                    $query2 = "SELECT id from bus_bookings where portal_used='$name' and `taxivaxi_assign_time` >= '" . $first . "' and `taxivaxi_assign_time` <= '" . $last . "'";
                    $sql2 = mysqli_query($this->db, $query2);
                    $result2 = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            array_push($result2, $rlt2['id']);
                        }
                    }

                    $rlt['booking_ids'] = $result2;
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Logins' => $result, 'result_month_name' => $result_month_name, 'result_month_count' => $result_month_count);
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

    public function addBusId() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $username = $this->_request['username'];
        $password = $this->_request['password'];
        $name = $this->_request['name'];

        mysqli_query($this->db, "INSERT INTO bus_booking_portals(username, password, name) VALUES ('$username', '$password', '$name')");
        $bus_id = (string) mysqli_insert_id($this->db);

        if ($bus_id) {
            $success = array('success' => "1", "error" => "", "response" => 'Success');
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => 'Name Not Unique');
            $this->response($this->json($response), 200);
        }
    }

    // ******* BUS LOGINS START *********//

    /* Core Integra - Ends */

    /* Operators */

    private function operatorRecentMargin() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $pickup_city = $this->_request['pickup_city'];
        $drop_city = $this->_request['drop_city'];
        $operator_name = $this->_request['operator_name'];
        $operator_total = $this->_request['operator_total'];

        try {
            $query = "SELECT i.* FROM bus_bookings `b` left join bus_invoice `i` on b.id=i.booking_id WHERE b.operator_name='$operator_name' and b.pickup_city='$pickup_city' and b.drop_city='$drop_city' and i.operator_total='$operator_total' order by i.id desc";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result = array('operator_commission' => $rlt['operator_commission'], 'operator_commission_is_percent' => $rlt['operator_commission_is_percent'], 'total' => $rlt['total']);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                }
                $result = array('access_token' => $token_id, 'Logins' => $result, 'result_month_name' => $result_month_name, 'result_month_count' => $result_month_count);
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

    private function getVendorInvoiceReport() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $date_type = $this->_request['date_type']; //Booking Date or Service Date
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $admin_id = $this->_request['admin_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        /* if(strtotime($from_date) < strtotime('2017-10-01'))
          {
          $response = array('success' => "0", 'error' => 'Report Available Only After 1st Oct 2017. Please contact Admin for previous dates report.');
          $this->response($this->json($response),200);
          } */

        $query = "SELECT b.id, b.reference_no, ta.username as assigned_by,b.no_of_seats, b.pickup_city, b.drop_city, b.booking_datetime, "
                . "b.pickup_datetime_taxivaxi, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, "
                . "b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, "
                . "b.assessment_code, u.user_name, p.people_name, p.people_cid, i.vendor_gst_id, "
                . "i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax,i.status as bus_invoice_status, "
                . "i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, "
                . "i.operator_commission, i.operator_commission_is_percent, i.created `invoice_created`,"
                . "i.is_cancelled, i.cancellation_charge, a.corporate_name, b.billing_entity, "
                . "bills.bill_reference_no, bills.created_at `bill_date`,b.last_reject_date as reject_time,b.last_reject_reason as reject_reason "
                . "FROM bus_bookings `b` "
                . "INNER JOIN admins `a` ON b.admin_id = a.id "
                . "INNER JOIN users `u` on u.id = b.user_id "
                . "LEFT JOIN people `p` on p.id = b.people_id "
                . "LEFT JOIN bus_invoice `i` on b.invoice_id = i.id "
                . "LEFT JOIN bills ON bills.id = i.bill_id "
                . "LEFT JOIN taxivaxi_admins `ta` ON b.last_assign_by = ta.id"
                . "WHERE i.status != 8";

        if ($date_type == "booking_date") {
            $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
        } else {
            $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
        }
        if ($admin_id != 'all') {
            $query .= " and b.admin_id = '$admin_id'";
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
            $rlt2['Assessment Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);
            $rlt2['Travel request Code'] = $rlt['tr_no'];
            $rlt2['From City'] = mysqli_escape_string($this->db, $rlt['pickup_city']);
            $rlt2['To City'] = mysqli_escape_string($this->db, $rlt['drop_city']);
            $rlt2['SPOC Name'] = $rlt['user_name'];
            $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
            $rlt2['Passengers'] = '';
            $rlt2['Booking Date'] = date('Y-m-d', strtotime($rlt['booking_datetime']));
            $rlt2['Booking Time'] = date('H:i', strtotime($rlt['booking_datetime']));
            $rlt2['Boarding Date'] = date('Y-m-d', strtotime($rlt['pickup_datetime_taxivaxi']));
            $rlt2['Assigned By'] = $rlt['assigned_by'];
            if ($rlt['is_cancelled'] == '1') {
                $rlt2['Booking Status'] = 'Invoice Cancelled';
            }else if(!empty($rlt['invoice_created'])){
                $rlt2['Booking Status'] = 'Invoice Created';
            }else{
                $rlt2['Booking Status'] = '';
            }
            $rlt2['Boarding Time'] = date('H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
            $rlt2['Boarding Point'] = mysqli_escape_string($this->db, $rlt['boarding_point_taxivaxi']);
            $rlt2['Portal Used'] = mysqli_escape_string($this->db, $rlt['portal_used']);
            $rlt2['Operator Name'] = mysqli_escape_string($this->db, $rlt['operator_name']);
            $rlt2['Operator Contact'] = mysqli_escape_string($this->db, $rlt['operator_contact']);
            $rlt2['Ticket No.'] = mysqli_escape_string($this->db, $rlt['ticket_number']);
            $rlt2['PNR No.'] = mysqli_escape_string($this->db, $rlt['pnr_number']);
            $rlt2['Bus Type'] = $rlt['bus_type_allocated'];
            $rlt2['Ticket Price'] = $rlt['total'];
            $rlt2['Cancellation Charge'] = '';
            if ($rlt['is_cancelled'] == '1') {
                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
            }
            $rlt2['Cancellation Date'] = $rlt['reject_time'];
            $rlt2['Cancellation Reason'] = $rlt['reject_reason'];
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt2['Tax On Management Fee'] = $rlt['taxivaxi_tax_charge'];
            $rlt2['Sub Total'] = $rlt['sub_total'];
            $rlt2['Vendor Amount'] = $rlt['operator_total'];
            $rlt2['Vendor GST Amount'] = $rlt['vendor_tax_amount'];
            $rlt2['Vendor Bill Date'] = date('Y-m-d', strtotime($rlt['vendor_bill_date']));
            //$rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];
            //$rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];
            //$rlt2['HSN/SAC Code'] = $rlt['sac_code'];
            $operator_commission = $rlt['operator_commission'];
            $is_commission_percent = $rlt['operator_commission_is_percent'];
            if ($is_commission_percent == '1') {
                $operator_commission = ($operator_commission * $rlt['operator_total']) / 100;
            }

            $rlt2['Commission Earned'] = round($operator_commission, 2);

            $rlt2['Invoice Created'] = date('Y-m-d', strtotime($rlt['invoice_created']));
            
            $rlt2['Client Bill ID'] = $rlt['bill_reference_no'];
            if($rlt2['Client Bill ID'] != '')
                $rlt2['Bill Created'] = date('Y-m-d', strtotime($rlt['bill_date']));
            else
                $rlt2['Bill Created'] = 'NA';

            $passenger_names = '';
            $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

            while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
            }

            $passenger_names = rtrim($passenger_names, ", ");
            $rlt2['Passengers'] = $passenger_names;

           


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

    public function checkAdmin($token_id) {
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

    public function checkEmployee($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['user_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkAuthone($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['subgroup_authenticater_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkAuthtwo($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['group_authenticater_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['taxivaxi_admin_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL) {
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name)
            $img_name = $image_name . "." . $image_ext;
        else
            $img_name = time() . "." . $image_ext;
        $output_path = "/home2/taxvaxin/public_html/business/images/" . $folder_name . "/" . $img_name;
        //$output_path .= "images/".$folder_name."/".$img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; //return image name to save in database
    }

    //Generate Password
    private function randomPassword() {
        $alphabet = "abcdefghijklmnopqrstuwxyzABCDEFGHIJKLMNOPQRSTUWXYZ0123456789";
        $pass = array(); //remember to declare $pass as an array
        $alphaLength = strlen($alphabet) - 1; //put the length -1 in cache
        for ($i = 0; $i < 8; $i++) {
            $n = rand(0, $alphaLength);
            $pass[] = $alphabet[$n];
        }
        return implode($pass); //turn the array into a string
    }

    private function getDistance() {
        $pickup_location = $this->_request['pickup_location'];
        $garage_location = $this->_request['garage_location'];

        $pickup_location = str_replace(' ', '%20', $pickup_location);
        $garage_location = str_replace(' ', '%20', $garage_location);

        $garage_distance = distance($pickup_location, $garage_location);

        $this->sendSuccessResponse('data', array('pickup_location' => $pickup_location, 'garage_location' => $garage_location, 'garage_distance' => $garage_distance), "Garage Distance Found", "NA");
    }

    private function sendErrorResponse($error_msg) {
        $response = array('success' => "0", 'error' => $error_msg);
        $this->response($this->json($response), 200);
    }

    private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token) {
        if ($resultArrLabel != '')
            $result = array('access_token' => $access_token, "$resultArrLabel" => $resultArr, 'message' => $success_msg);
        else
            $result = array('access_token' => $access_token, 'message' => $success_msg);
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }



    private function sendSMS() {
        $msg = $this->_request['msg'];
        $contact_no = $this->_request['contact_no'];
        sendESMS($contact_no, $msg);
    }

    private function clean($string) {
        $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
        $string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

        return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
    }

    /*
     * 	Encode array into JSON
     */

    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

    private function getAllVendors() {
        $token_id = $this->_request['access_token'];
        //$admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT * FROM bus_vendors");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $vendor_id = $rlt['id'];
                    $sql2 = mysqli_query($this->db, "SELECT * from bus_vendor_contacts where vendor_id = '$vendor_id'");
                    $contacts = array();
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $contacts[] = $rlt2;
                    }
                    $rlt['Contacts'] = $contacts;

                    // $sql2 = mysqli_query($this->db,"SELECT sum(vendor_price + delivery_fee) `total_vendor_amount` from bus_booking_quant_time where vendor_id = '$vendor_id' and created > '2018-01-23'");
                    // $rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
                    // $rlt['total_vendor_amount'] = $rlt2['total_vendor_amount'];
                    // $sql2 = mysqli_query($this->db,"SELECT sum(payment_amount) `amount_paid` from bus_vendor_payments where vendor_id = '$vendor_id' and payment_date > '2018-03-01'");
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

    private function addVendor() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_details = $this->_request['operator_details'];

        $contacts = $operator_details['contacts'];

        try {
            $query = "INSERT INTO bus_vendors (name, email, contact, address,website,beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,is_service_tax_applicable,gst_id) VALUES ('" . $operator_details['name'] . "','" . $operator_details['email'] . "','" . $operator_details['contact'] . "','" . $operator_details['address'] . "','" . $operator_details['website'] . "','" . $operator_details['beneficiary_name'] . "','" . $operator_details['beneficiary_account_no'] . "','" . $operator_details['bank_name'] . "','" . $operator_details['ifsc_code'] . "','" . $operator_details['is_service_tax_applicable'] . "','" . $operator_details['gst_id'] . "')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $vendor_id = mysqli_insert_id($this->db);

                for ($i = 0; $i < count($contacts); $i++) {
                    if ($contacts[$i]['name'] && $contacts[$i]['phone']) {
                        $query = "INSERT INTO bus_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id','" . $contacts[$i]['name'] . "','" . $contacts[$i]['email'] . "','" . $contacts[$i]['phone'] . "')";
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

    private function editVendor() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $vendor_id = $this->_request['vendor_id'];
        $vendor_details = $this->_request['vendor_details'];

        $contacts = $vendor_details['contacts'];

        try {

            $query = "UPDATE bus_vendors set name = '" . $vendor_details['vendor_name'] . "', email = '" . $vendor_details['vendor_email'] . "', contact = '" . $vendor_details['vendor_contact'] . "',address = '" . $vendor_details['vendor_address'] . "',website = '" . $vendor_details['website'] . "',beneficiary_name = '" . $vendor_details['beneficiary_name'] . "',beneficiary_account_no = '" . $vendor_details['beneficiary_account_no'] . "',bank_name = '" . $vendor_details['bank_name'] . "',ifsc_code = '" . $vendor_details['ifsc_code'] . "',is_service_tax_applicable = '" . $vendor_details['is_service_tax_applicable'] . "',gst_id = '" . $vendor_details['gst_id'] . "',modified = now() where id = '$vendor_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                foreach ($contacts as $contact) {
                    if ($contact['name'] && $contact['phone']) {
                        $name = $contact['name'];
                        $email = $contact['email'];
                        $phone = $contact['phone'];

                        $query = "INSERT INTO bus_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id', '$name', '$email', '$phone') ON DUPLICATE KEY UPDATE name='$name';";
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

    private function getVendorDetails() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $vendor_id = $this->_request['vendor_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * FROM bus_vendors where id = '$vendor_id'");

            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $vendor_id = $rlt['id'];
                $sql2 = mysqli_query($this->db, "SELECT * from bus_vendor_contacts where vendor_id = '$vendor_id'");
                $contacts = array();
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    $contacts[] = $rlt2;
                }
                $rlt['Contacts'] = $contacts;

                $sql2 = mysqli_query($this->db, "SELECT * from bus_vendor_payments where vendor_id = '$vendor_id'");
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

    private function downloadBusBookingReport() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_type = $this->_request['booking_type'];
        $filter_by = $this->_request['filter_by'];
        $download_from_date = $this->_request['download_from_date'];
        $download_to_date = $this->_request['download_to_date'];
        $booking_company_id = $this->_request['booking_company_id'];
        $booking_status = $this->_request['booking_status'];
        $invoice_id = $this->_request['invoice_id'];

        if (empty($booking_type))
            $booking_type = "1";

        if (empty($invoice_id)) {
            switch ($booking_status) {
                case '1': //Active Unassigned
                    {
                        $query = "SELECT b.id, b.reference_no, b.no_of_seats, b.pickup_city, b.drop_city, b.booking_datetime, b.pickup_datetime_taxivaxi, b.date_of_journey, b.is_assign, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.assessment_code, u.user_name, p.people_name, p.people_cid, i.vendor_gst_id, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, i.operator_commission, i.created `invoice_created` from bus_bookings `b` inner join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join bus_invoice `i` on b.invoice_id = i.id where ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and b.status_auth_taxivaxi < 2) and b.is_assign = 0 and b.date_of_journey > DATE_SUB(NOW(), INTERVAL 24 HOUR) ";
                        break;
                    }
                case '3': //Archived Assigned
                    {
                        $query = "SELECT b.id, b.reference_no, b.no_of_seats, b.pickup_city, b.drop_city, b.booking_datetime, b.pickup_datetime_taxivaxi, b.date_of_journey, b.is_assign, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.assessment_code, u.user_name, p.people_name, p.people_cid, i.vendor_gst_id, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, i.operator_commission, i.created `invoice_created` from bus_bookings `b` inner join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join bus_invoice `i` on b.invoice_id = i.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 ";
                        break;
                    }
                case '5': //Archived Unassigned
                    {
                        $query = "SELECT b.id, b.reference_no, b.no_of_seats, b.pickup_city, b.drop_city, b.booking_datetime, b.pickup_datetime_taxivaxi, b.date_of_journey, b.is_assign, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.assessment_code, u.user_name, p.people_name, p.people_cid, i.vendor_gst_id, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, i.operator_commission, i.created `invoice_created` from bus_bookings `b` inner join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join bus_invoice `i` on b.invoice_id = i.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and b.date_of_journey < DATE_SUB(NOW(), INTERVAL 24 HOUR) ";
                        break;
                    }
                case '4': //Rejected
                    {
                        $query = "SELECT b.id, b.reference_no, b.no_of_seats, b.pickup_city, b.drop_city, b.booking_datetime, b.pickup_datetime_taxivaxi, b.date_of_journey, b.is_assign, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.assessment_code, u.user_name, p.people_name, p.people_cid, i.vendor_gst_id, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, i.operator_commission, i.created `invoice_created` from bus_bookings `b` inner join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join bus_invoice `i` on b.invoice_id = i.id where (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) and b.is_invoice = 0 ";
                        break;
                    }
                case '2': //Active Assigned
                    {
                        $query = "SELECT b.id, b.reference_no, b.no_of_seats, b.pickup_city, b.drop_city, b.booking_datetime, b.pickup_datetime_taxivaxi, b.date_of_journey, b.is_assign, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.assessment_code, u.user_name, p.people_name, p.people_cid, i.vendor_gst_id, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, i.operator_commission, i.created `invoice_created` from bus_bookings `b` inner join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join bus_invoice `i` on b.invoice_id = i.id where ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and b.status_auth_taxivaxi = 3 and b.date_of_journey > DATE_SUB(NOW(), INTERVAL 24 HOUR))";
                        break;
                    }
                case 'all': {
                        $query = "SELECT b.id, b.reference_no, b.no_of_seats, b.pickup_city, b.drop_city, b.booking_datetime, b.pickup_datetime_taxivaxi, b.date_of_journey, b.is_assign, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.assessment_code, u.user_name, p.people_name, p.people_cid, i.vendor_gst_id, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, i.operator_commission, i.created `invoice_created` from bus_bookings `b` inner join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id left join bus_invoice `i` on b.invoice_id = i.id WHERE 1";
                    }

                    break;
            }
        } else {

            if ($booking_status != 'all') { 
                $query = "SELECT
						b.*,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.vendor_gst_id, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, i.operator_commission, i.created `invoice_created`, i.spoc_accept_time,
						u.user_cid, u.user_name, u.user_contact,
						p.people_cid, p.people_name, p.people_contact,
						a.corporate_code, a.corporate_name
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id
						left join people `p` on b.people_id = p.id
						left join bus_invoice `i` on b.invoice_id = i.id
						left join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1 and i.status = '$booking_status' ";
            } else {
                $query = "SELECT
						b.*,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.vendor_gst_id, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, i.operator_commission, i.spoc_accept_time,
						u.user_cid, u.user_name, u.user_contact,
						p.people_cid, p.people_name, p.people_contact,
						a.corporate_code, a.corporate_name
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id
						left join people `p` on b.people_id = p.id
						left join bus_invoice `i` on b.invoice_id = i.id
						left join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1 ";
            }
        } //
        // if service type = 0 means Booking Date else Service date
        if ($filter_by == '0') {
            if ($download_from_date == $download_to_date) {
                
            } else
                $query .= " AND b.booking_datetime between '$download_from_date' and '$download_to_date'";
        } elseif ($filter_by == '0' && $booking_type == '2' || $booking_type == '3' || $booking_type == '4') {
            if ($download_from_date == $download_to_date) {
                
            } else
                $query .= " AND b.pickup_datetime_taxivaxi between '$download_from_date' and '$download_to_date'";
        } else {
            if ($download_from_date == $download_to_date) {
                
            } else
                $query .= " AND b.time_of_journey between '$download_from_date' and '$download_to_date'";
        }

        if (!empty($booking_company_id)) {
            $query .= " AND b.admin_id = '$booking_company_id'";
        }



        $query .= " order by b.date_of_journey asc";

        //$response = array('success' => "0", 'error' => $query);
        //$this->response($this->json($response),200);

        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $booking_id = $rlt['id'];
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $rlt2['Assessment Code'] = $rlt['assessment_code'];
            $rlt2['Travel request Code'] = $rlt['tr_no'];
            $rlt2['From City'] = $rlt['pickup_city'];
            $rlt2['To City'] = $rlt['drop_city'];
            $rlt2['SPOC Name'] = $rlt['user_name'];
            $rlt2['No. Of Seats'] = $rlt['no_of_seats'];

            $passenger_names = '';
            $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

            while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
            }

            $passenger_names = rtrim($passenger_names, ", ");
            $rlt2['Passengers'] = $passenger_names;

            $booking_datetime = explode(' ', $rlt['booking_datetime']);

            $rlt2['Booking Date'] = $booking_datetime[0];
            $rlt2['Booking Time'] = $booking_datetime[1];

            $pickup_datetime_taxivaxi = explode(' ', $rlt['pickup_datetime_taxivaxi']);
            $journey_datetime = explode(' ', $rlt['journey_date']);

            if ($rlt['is_assign'] == '1')
                $rlt2['Boarding Date'] = $pickup_datetime_taxivaxi[0];
            else
                $rlt2['Boarding Date'] = $journey_datetime[0];

            if ($rlt['is_assign'] == '1')
                $rlt2['Boarding Time'] = $pickup_datetime_taxivaxi[1];
            else
                $rlt2['Boarding Time'] = $journey_datetime[1];


            $rlt2['Boarding Point'] = $rlt['boarding_point_taxivaxi'];
            $rlt2['Portal Used'] = $rlt['portal_used'];
            $rlt2['Operator Name'] = $rlt['operator_name'];
            $rlt2['Operator Contact'] = $rlt['operator_contact'];
            $rlt2['Ticket No.'] = $rlt['ticket_number'];
            $rlt2['PNR No.'] = $rlt['pnr_number'];
            $rlt2['Bus Type'] = $rlt['bus_type_allocated'];
            $rlt2['Ticket Price'] = $rlt['total'];
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt2['Tax On Management Fee'] = $rlt['taxivaxi_tax_charge'];
            $rlt2['Sub Total'] = $rlt['sub_total'];
            $rlt2['Vendor Amount'] = $rlt['operator_total'];
            $rlt2['Vendor GST Amount'] = $rlt['vendor_tax_amount'];

            if (!empty($rlt['vendor_bill_date']))
                $rlt2['Vendor Bill Date'] = date('Y-m-d', strtotime($rlt['vendor_bill_date']));
            else
                $rlt2['Vendor Bill Date'] = " ";

            $rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];
            $rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];
            $rlt2['HSN/SAC Code'] = $rlt['sac_code'];

            if (!empty($rlt['invoice_created']))
                $rlt2['Invoice Created'] = date('Y-m-d H:i', strtotime($rlt['invoice_created']));
            else
                $rlt2['Invoice Created'] = "";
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

    private function getBusInvoicesSumAmountByType() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;

        $query = "select SUM(total) as 'inv_total',SUM(operator_total) as 'inv_total_operator',"
                . "SUM(sub_total) as 'inv_total_sub', SUM(taxivaxi_tax_charge) as 'inv_total_gst' , "
                . "SUM(taxivaxi_charge) as 'inv_total_mgmt'  "
                . "from bus_invoice `i` where i.status ='$type'";
        if($type == '100')
        {
            $query = "select SUM(total) as 'inv_total',SUM(operator_total) as 'inv_total_operator',"
                . "SUM(sub_total) as 'inv_total_sub', SUM(taxivaxi_tax_charge) as 'inv_total_gst' , "
                . "SUM(taxivaxi_charge) as 'inv_total_mgmt'  "
                . "from bus_invoice `i` where i.status IN (1,2,3,6,7)";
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

    private function addBusBookingTrackingStatus() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $status_booking_id = $this->_request['status_booking_id'];
        $booking_status = mysqli_real_escape_string($this->db, $this->_request['booking_status']);
        $remark_category = isset($this->_request['remark_category']) ? $this->_request['remark_category'] : '';
        $remark_category = mysqli_real_escape_string($this->db, $remark_category);

        if ($remark_category == 'HOD Remarks') {
            $hod_sql = mysqli_query($this->db, "SELECT is_bus_hod from taxivaxi_admins where id = '$admin_id' LIMIT 1");
            $hod_user = $hod_sql ? mysqli_fetch_array($hod_sql, MYSQLI_ASSOC) : array();
            if (empty($hod_user) || $hod_user['is_bus_hod'] != '1') {
                $response = array(
                    'success' => "0",
                    'error' => 'Only Bus HOD can add HOD Remarks'
                );
                $this->response($this->json($response), 200);
                return;
            }
        }

        if ($remark_category != '') {
            mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,remark_category,booking_id,user_id,status_date) VALUES ('$booking_status','$remark_category','$status_booking_id','$admin_id',NOW())");
        } else {
            mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$booking_status','$status_booking_id','$admin_id',NOW())");
        }

        $booking_status_id = mysqli_insert_id($this->db);

        if (!$booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        } else {
            $response = array(
                'success' => "1",
                'error' => 'Status Added Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function addBusBookingAssignTo() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $booking_status = $this->_request['booking_status'];
        $agent_id = $this->_request['agent_id'];

        mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,booking_id,user_id,assigned_by_agent_id,assigned_to_agent_id,status_date) VALUES ('$booking_status','$booking_id','$admin_id','$admin_id','$agent_id',NOW())");

        $booking_status_id = mysqli_insert_id($this->db);

        if ($agent_id)
            mysqli_query($this->db, "UPDATE bus_bookings set assigned_by_agent_id = '$admin_id', assigned_to_agent_id = '$agent_id'where id = '$booking_id'");

        if (!$booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        } else {
            $response = array(
                'success' => "1",
                'error' => 'Status Added Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getBusBookingTrackingStatus() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;

        $query = "select tbts.*,ta.username from bus_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id order by tbts.created desc";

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
                    'Trackings' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

        private function getBusBookingTrackingStatusByID() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $booking_id = $this->_request['booking_id'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;

        $hasRemarkCategory = $this->hasTableColumnBus('bus_booking_tracking_status', 'remark_category');
        $hasAssignedByAgent = $this->hasTableColumnBus('bus_booking_tracking_status', 'assigned_by_agent_id');
        $hasAssignedToAgent = $this->hasTableColumnBus('bus_booking_tracking_status', 'assigned_to_agent_id');
        $remarkCategorySelect = $hasRemarkCategory ? "remark_category" : "'' AS remark_category";
        $assignedBySelect = $hasAssignedByAgent ? "assigned_by_agent_id" : "'' AS assigned_by_agent_id";
        $assignedToSelect = $hasAssignedToAgent ? "assigned_to_agent_id" : "'' AS assigned_to_agent_id";

        $query = "SELECT id,tracking_status,booking_id,user_id,status_date,$remarkCategorySelect,$assignedBySelect,$assignedToSelect FROM bus_booking_tracking_status WHERE booking_id = '$booking_id' ORDER BY status_date DESC,id DESC";

        try {
            $sql = mysqli_query($this->db, $query);
            if ($sql && mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['username'] = '';
                    $rlt['assign_by_name'] = '';
                    $rlt['assign_to_name'] = '';

                    if (!empty($rlt['user_id'])) {
                        $user_id = mysqli_real_escape_string($this->db, $rlt['user_id']);
                        $user_sql = mysqli_query($this->db, "SELECT username FROM taxivaxi_admins WHERE id = '$user_id' LIMIT 1");
                        if ($user_sql && $user_data = mysqli_fetch_array($user_sql, MYSQLI_ASSOC)) {
                            $rlt['username'] = $user_data['username'];
                        }
                    }

                    if (!empty($rlt['assigned_by_agent_id'])) {
                        $assigned_by = mysqli_real_escape_string($this->db, $rlt['assigned_by_agent_id']);
                        $assign_by_sql = mysqli_query($this->db, "SELECT username FROM taxivaxi_admins WHERE id = '$assigned_by' LIMIT 1");
                        if ($assign_by_sql && $assign_by_data = mysqli_fetch_array($assign_by_sql, MYSQLI_ASSOC)) {
                            $rlt['assign_by_name'] = $assign_by_data['username'];
                        }
                    }

                    if (!empty($rlt['assigned_to_agent_id'])) {
                        $assigned_to = mysqli_real_escape_string($this->db, $rlt['assigned_to_agent_id']);
                        $assign_to_sql = mysqli_query($this->db, "SELECT username FROM taxivaxi_admins WHERE id = '$assigned_to' LIMIT 1");
                        if ($assign_to_sql && $assign_to_data = mysqli_fetch_array($assign_to_sql, MYSQLI_ASSOC)) {
                            $rlt['assign_to_name'] = $assign_to_data['username'];
                        }
                    }

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Trackings' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => "No data found"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getDistinctBusCity() {
        $user_id = $this->_request['user_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT DISTINCT pickup_city from bus_bookings
											WHERE user_id = '$user_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result2 = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt['pickup_city']);
                    array_push($result2, $rlt['drop_city']);
                }
                $result = array('access_token' => $token_id, 'pickup_city' => $result, 'drop_city' => $result2);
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

    private function upload_bus_ticket_file_on_s3_server($output_path, $reference_no) {
        $s3Client = new S3Client([
            'region' => AMAZON_REGION,
            'version' => AMAZON_VERSION,
            'credentials' => [
                'key' => AMAZON_KEY,
                'secret' => AMAZON_SECRET,
            ]
        ]);

        $directory_name = 'BusTickets/' . date('Y') . '/' . date('m') . '/' . date('d');
        $bucket = 'aws-taxivaxi-bucket';

        $key = $directory_name . '/' . $reference_no . '.pdf';
        $source = fopen($output_path . $reference_no . '.pdf', 'rb');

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
                return $output_path . $reference_no . '.pdf';
            }
            //print($result);
        } catch (MultipartUploadException $e) {
            rewind($source);
            $uploader = new MultipartUploader($s3Client, $source, [
                'state' => $e->getState(),
            ]);
            return $uploader;
        }

        return $output_path . $reference_no . '.pdf';
    }

    

    private function simplemail(){
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get POST data
            $to = isset($_POST['to']) ? $_POST['to'] : '';
            $subject = isset($_POST['subject']) ? $_POST['subject'] : '';
            $message = isset($_POST['message']) ? $_POST['message'] : '';
            $headers = isset($_POST['headers']) ? $_POST['headers'] : '';
    
            // Validate input
            if (empty($to) || empty($subject) || empty($message)) {
                echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
                exit;
            }
    
            // Set additional headers if provided
            $headers = empty($headers) ? 'From: your-email@example.com' : $headers;
    
            // Send email
            if (mail($to, $subject, $message, $headers)) {
                echo json_encode(['status' => 'success', 'message' => 'Email sent successfully']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to send email']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
        }
    }
    
    // private function getEmailContentData($admin_id,$service_type,$billing_entity){
    //     if (empty($service_type)) 
    //     $service_type='';
        
    //     $billing_email_content_record = mysqli_query($this->db, "SELECT be.id FROM billing_entities be
    //     where be.entity_name = '$billing_entity' and be.admin_id ='$admin_id'");
        
    //     if (mysqli_num_rows($billing_email_content_record) > 0) {
            
    //             $details = mysqli_fetch_array($billing_email_content_record, MYSQLI_ASSOC);
                
    //             $billing_entity_id = $details['id'];
            
    //             $email_content = mysqli_query($this->db, "SELECT aec.*,aec.from_email_name as short_name FROM admin_email_customize aec 
    //             where aec.billing_entity_id ='$billing_entity_id' AND aec.service_type='$service_type' and aec.admin_id ='$admin_id'");
                
    //             // return $query;die;
            
    //             if (mysqli_num_rows($email_content) > 0) {
    //                 $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
    //             }else{
    //                 $email_content_record = mysqli_query($this->db, "SELECT id FROM admin_email_customize where admin_email_customize.admin_id = '$admin_id'");
    //                 if (mysqli_num_rows($email_content_record) > 0) {
    //                     $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
    //                     where admin_email_customize.admin_id = '$admin_id' AND service_type='$service_type'");
                    
    //                     if (mysqli_num_rows($email_content) > 0) {
    //                         $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
    //                     }else{
    //                       $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
    //                         where admin_email_customize.admin_id = '$admin_id' AND service_type=''");
    //                      $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
    //                     }
    //                 }else{
                         
    //                   $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
    //                     where admin_email_customize.admin_id = 0 AND service_type='$service_type'");
                      
    //                     if (mysqli_num_rows($email_content) == 0) {
    //                         $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
    //                         where admin_email_customize.admin_id = 0 AND service_type=''");
    //                     }
    //                     $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);  
    //                 }
                    
    //             }
    //     }else{
        
    //         $email_content_record = mysqli_query($this->db, "SELECT id FROM admin_email_customize where admin_email_customize.admin_id = '$admin_id'");
    //         if (mysqli_num_rows($email_content_record) > 0) {
    //             $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
    //             where admin_email_customize.admin_id = '$admin_id' AND service_type='$service_type'");
            
    //             if (mysqli_num_rows($email_content) > 0) {
    //                 $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
    //             }else{
    //               $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
    //                 where admin_email_customize.admin_id = '$admin_id' AND service_type=''");
    //              $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
    //             }
    //         }else{
                 
    //           $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
    //             where admin_email_customize.admin_id = 0 AND service_type='$service_type'");
              
    //             if (mysqli_num_rows($email_content) == 0) {
    //                 $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
    //                 where admin_email_customize.admin_id = 0 AND service_type=''");
    //             }
    //             $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);  
    //         }
    //     }
            
    //     return $email_content_details;
    // }
    
    private function getEmailContentData($admin_id, $service_type = '', $billing_entity = '')
    {
        $billing_entity_id = 0;
    
        if (!empty($billing_entity)) {
            $sql = mysqli_query($this->db,"
                SELECT id
                FROM billing_entities
                WHERE entity_name='$billing_entity'
                AND admin_id='$admin_id'
                LIMIT 1
            ");
    
            if (mysqli_num_rows($sql) > 0) {
                $billing_entity_id = mysqli_fetch_assoc($sql)['id'];
            }
        }
    
        // 1. Billing Entity + Service Type
        if ($billing_entity_id > 0) {
            $query = "
                SELECT *, from_email_name AS short_name
                FROM admin_email_customize
                WHERE billing_entity_id='$billing_entity_id'
                AND service_type='$service_type'
                AND admin_id='$admin_id'
                LIMIT 1";
                
            $result = mysqli_query($this->db, $query);
    
            if (mysqli_num_rows($result) > 0) {
                return mysqli_fetch_assoc($result);
            }
        }
    
        // 2. Admin + Service Type
        $query = "
            SELECT *, from_email_name AS short_name
            FROM admin_email_customize
            WHERE admin_id='$admin_id'
            AND service_type='$service_type'
            LIMIT 1";
    
        $result = mysqli_query($this->db, $query);
    
        if (mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
    
        // 3. Admin + Blank Service Type
        $query = "
            SELECT *, from_email_name AS short_name
            FROM admin_email_customize
            WHERE admin_id='$admin_id'
            AND service_type=''
            LIMIT 1";
    
        $result = mysqli_query($this->db, $query);
    
        if (mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
    
        // 4. Default (admin_id = 0)
        $query = "
            SELECT *, from_email_name AS short_name
            FROM admin_email_customize
            WHERE admin_id='0'
            AND service_type='$service_type'
            LIMIT 1";
    
        $result = mysqli_query($this->db, $query);
    
        if (mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
    
        // 5. Default blank service type
        $query = "
            SELECT *, from_email_name AS short_name
            FROM admin_email_customize
            WHERE admin_id='0'
            AND service_type=''
            LIMIT 1";
    
        $result = mysqli_query($this->db, $query);
    
        return mysqli_fetch_assoc($result);
    }
    
    private function addBusFeedbackBooking()
    {
        $booking_id = $this->_request['booking_id'];
        $rating = $this->_request['rating'];
        $issue_type = $this->_request['issue_type'];
        $issue_detail = $this->_request['issue_detail'];
        $comment = $this->_request['comment'];
        $user_id = $this->_request['user_id'];
        $user_type = $this->_request['user_type'];
        
        try{
            mysqli_query($this->db, "INSERT INTO bus_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");
            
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
    
    private function uploadbusbookingemail()
    {
        $booking_id = $this->_request['booking_id'];
        $booking_email = $this->_request['booking_email'];
        
        mysqli_query($this->db, "UPDATE bus_bookings set booking_email = '$booking_email' where id = '$booking_id'");
        

        if (!mysqli_error($this->db)) {
            mysqli_query($this->db, "INSERT INTO bus_booking_edit_log(booking_id, booking_email) VALUES ('$booking_id','$booking_email')");
            $result = array('access_token' => $token_id, 'message' => 'Booking Eamil Upload Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }
    
    private function updateBusCompanyDetails()
    {
        $token_id = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];
        $admin_id = $this->_request['admin_id'];
        $billing_entity = $this->_request['billing_entity'];
        $billing_entity_id = $this->_request['billing_entity_id'];
        $user_id = $this->_request['user_id'];
        
            $sqluser = mysqli_query($this->db, "SELECT * from users where id = '$user_id'");

            if (mysqli_num_rows($sqluser) > 0) {
                $rltuser = mysqli_fetch_array($sqluser, MYSQLI_ASSOC);
                $group_id = $rltuser['group_id'];
                $subgroup_id = $rltuser['subgroup_id'];
            }
        mysqli_query($this->db, "UPDATE bus_bookings set admin_id = '$admin_id',billing_entity='$billing_entity',billing_entity_id='$billing_entity_id',user_id ='$user_id',group_id='$group_id',subgroup_id='$subgroup_id' where id = '$booking_id'");


        if (!mysqli_error($this->db)) {
            
            $result = array('access_token' => $token_id, 'message' => 'Booking Details Updated Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }
    
    public function checkPeople($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT people_id from people_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $employee = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $employee_id = $employee['people_id'];
                return $employee_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    private function getauthorize($type,$token,$booking_id,$service){
        if($type == 'spoc'){
            $id = $this->checkEmployee($token);
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bus_bookings `bb`
				where  bb.id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from flight_bookings `bb`
				where  bb.id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from hotel_bookings `bb`
				where  bb.id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from train_bookings `bb`
				where  bb.id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from user_bookings `bb`
				where  bb.booking_id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
            
            
        }else if($type == 'approver1'){
            $id = $this->checkAuthone($token);
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bus_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from flight_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from hotel_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from train_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from user_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.booking_id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
            
            
        }else if($type == 'approver2'){
            $id = $this->checkAuthtwo($token);
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bus_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from flight_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from hotel_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from train_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from user_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where bb.booking_id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
        }else if($type == 'admin'){
            $admin = $this->checkAdmin($token);
            $id = $admin['admin_id'];
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bus_bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from flight_bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from hotel_bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from train_bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
            
        }else if($type == 'employee'){
            $id = $this->checkPeople($token);
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_bus_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_flight_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_hotel_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_train_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
        }else{
            return true;
        }
    }
    
    private function getBusAnalytic(){
        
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
            SUM(CASE WHEN b.admin_id = 1 THEN b.no_of_seats ELSE 0 END) AS tcs_seats,
            SUM(CASE WHEN b.admin_id != 1 THEN b.no_of_seats ELSE 0 END) AS non_tcs_seats,
            SUM(CASE WHEN b.admin_id = 1 THEN i.total ELSE 0 END) AS tcs_ticket,
            SUM(CASE WHEN b.admin_id != 1 THEN i.total ELSE 0 END) AS non_tcs_ticket,
            SUM(CASE WHEN b.admin_id = 1 THEN i.taxivaxi_charge ELSE 0 END) AS tcs_mngt,
            SUM(CASE WHEN b.admin_id != 1 THEN i.taxivaxi_charge ELSE 0 END) AS non_tcs_mngt,
            SUM(CASE WHEN b.admin_id = 1 THEN i.taxivaxi_tax_charge ELSE 0 END) AS tcs_gst,
            SUM(CASE WHEN b.admin_id != 1 THEN i.taxivaxi_tax_charge ELSE 0 END) AS non_tcs_gst,
            SUM(CASE 
                WHEN b.is_cancelled = 1 AND b.admin_id = 1 THEN i.cancellation_charge - i.cancellation_paid_by_taxivaxi
                WHEN b.is_cancelled = 0 AND b.admin_id = 1 THEN (i.total + i.operator_commission) - i.operator_total
                ELSE 0
            END) AS tcs_profit,
            SUM(CASE 
                WHEN b.is_cancelled = 1 AND b.admin_id != 1 THEN i.cancellation_charge - i.cancellation_paid_by_taxivaxi
                WHEN b.is_cancelled = 0 AND b.admin_id != 1 THEN (i.total + i.operator_commission) - i.operator_total
                ELSE 0
            END) AS non_tcs_profit
            from bus_bookings `b`
            left join bus_invoice i on i.booking_id = b.id
            WHERE YEAR(b.date_of_journey) = $year AND MONTH(b.date_of_journey) = $month";
            
        $sql = mysqli_query($this->db, $query);
        
        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $rlt['tcs_gross_profit'] = $rlt['tcs_profit'] + $rlt['tcs_mngt']; 
        $rlt['non_tcs_gross_profit'] = $rlt['non_tcs_profit'] + $rlt['non_tcs_mngt']; 
        
        
        $response = array('success' => "1", 'data'=> $rlt);
        $this->response($this->json($response), 200);
        
        
        
    }
    
    
    private function getBusTravelPolicyByPeople(){
        $token_id = $this->_request['access_token'];
        // $people_id = $this->checkPeople($token_id);
        
        $people_id = $this->_request['people_id'];
        
        $query = "SELECT 
            d.name AS designation_name,
            bbp.max_budget AS bus_budget,bbp.class as bus_class
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        INNER JOIN bus_budget_policies bbp ON bbp.designation_id = d.id
        WHERE p.id = '$people_id' 
        group by p.id";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        $bus = $rlt['bus_class'];
                        
        
                        $bus_values = explode(',', $bus);
                        
                        $bus_names = array();
                        
                        foreach ($bus_values as $bus_value) {
                            switch (trim($bus_value)) {
                                case '1':
                                    $bus_names[] = "AC Sleeper";
                                    break;
                                case '2':
                                    $bus_names[] = "AC Seater";
                                    break;
                                case '3':
                                    $bus_names[] = "NON AC Sleeper";
                                    break;
                                case '4':
                                    $bus_names[] = "NON AC Seater";
                                    break;
                                default:
                                    $bus_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['bus_eligibilty'] = implode(', ', $bus_names);
                        
                        
                        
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
    
    private function bookingMarkAsBook(){
        try {
            
            $token_id = $this->_request['access_token'];
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
            $booking_id =$this->_request['booking_id'];

                $query = "UPDATE bus_bookings SET mark_booked_by='$auth_id',status_auth_taxivaxi=5,mark_booked_at=now() where id='$booking_id'";

                $sql = mysqli_query($this->db, $query);
                if (mysqli_error($this->db)) {
                    $response = array('success' => "0", 'error' => 'Booking not marked as booked.');
                    $this->response($this->json($response), 200);
                   
                } else {
                     $success = array('success' => "1", "error" => "", "response" => 'Booking marked as booked successfully.');
                    $this->response($this->json($success), 200);
                }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    // Bus booking analytics (Pending & Assign Booking) 
    private function bookingAnalytics(){
        try{

            $token_id = $this->_request['access_token'];
            // $auth_id = $this->checkTaxivaxiAdmin($token_id);

            $filter_by = $this->_request['filter_by'];
            $fromDate= $this->_request['from_date'];
            $toDate= $this->_request['to_date'];
            $from_date = $this->_request['from_date']."  00:00:00";
            $to_date = $this->_request['to_date'] . " 23:59:59";

            $result=array();
            $rltt = [
                'total_bookings' => [],
                'total_assign_bookings' => [],
                'rm_wise_assign_data' => [],
                'client_wise_assign_data' => [],
                'spoc_wise_assign_data' => [],
                'non_tcs_spoc_wise_assign_data' => [],
                'TAT_wise_data' => [],
                'TAT_wise_difference_data' => [],
                'rm_wise_created_data'=>[]
            ];

            if(!$filter_by){
            // total booking count
            $query="SELECT COUNT(b.id) AS total_bookings 
            FROM bus_bookings `b`
            LEFT JOIN users `u` ON b.user_id = u.id
            LEFT JOIN admins `a` ON b.admin_id = a.id WHERE ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth_taxivaxi < 2 OR b.status_auth_taxivaxi=5)) and b.is_assign = 0 and b.date_of_journey > DATE_SUB(NOW(), INTERVAL 24 HOUR) AND b.is_cancelled=0 AND b.admin_id != '76'";


            $sql=mysqli_query($this->db,$query);
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
            $rltt['total_bookings']=$rlt;
            }

            // Total assign booking count
            $query5="SELECT count(b.id) `total_assign_bookings` from bus_bookings `b` WHERE DATE(b.taxivaxi_assign_time) = CURDATE() AND b.is_cancelled=0";  
            if($filter_by == 'total_booking_filter'){
                $query5="SELECT count(b.id) `total_assign_bookings` from bus_bookings `b` WHERE DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' AND b.is_cancelled=0";  
            }
            $sql5=mysqli_query($this->db,$query5);
            $rlt5=mysqli_fetch_array($sql5,MYSQLI_ASSOC);
            $rltt['total_assign_bookings']=$rlt5;
           
            
            // Total RM wise assign booking
            $query1="SELECT COUNT(bb.id) AS total_bookings,ta.username `assigned_by_rm_name` FROM bus_bookings `bb` INNER JOIN users `u` ON bb.user_id=u.id INNER JOIN taxivaxi_admins `ta` ON bb.last_assign_by=ta.id WHERE DATE(bb.taxivaxi_assign_time) = CURDATE() AND bb.is_cancelled=0 AND bb.admin_id != '76' GROUP BY bb.last_assign_by";
            if($filter_by == 'rm_wise_filter'){
              $query1= "SELECT COUNT(bb.id) AS total_bookings,ta.username `assigned_by_rm_name` FROM bus_bookings `bb` INNER JOIN users `u` ON bb.user_id=u.id INNER JOIN taxivaxi_admins `ta` ON bb.last_assign_by=ta.id WHERE DATE(bb.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' AND bb.is_cancelled=0 AND bb.is_cancelled=0 AND bb.admin_id != '76' GROUP BY bb.last_assign_by";
            }
            
            $sql1=mysqli_query($this->db,$query1);
            while($rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC)){
                $rltt['rm_wise_assign_data'][]=$rlt1;
            }

            // Total Client wise asssing booking
            $query2="SELECT * FROM (SELECT a.corporate_name,
                    SUM(CASE WHEN ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth_taxivaxi < 2 OR b.status_auth_taxivaxi=5)) and b.is_assign = 0 and b.date_of_journey > DATE_SUB(NOW(), INTERVAL 24 HOUR) AND b.is_cancelled=0 AND b.admin_id != '76' THEN 1 ELSE 0 END) AS total_pending_bookings,
            SUM(CASE WHEN DATE(b.taxivaxi_assign_time) = CURDATE() THEN 1 ELSE 0 END) AS total_assigned_bookings
                FROM bus_bookings b
                INNER JOIN admins a ON b.admin_id = a.id
                WHERE b.is_cancelled=0 GROUP BY a.corporate_name
            ) AS result
            WHERE total_pending_bookings > 0 OR total_assigned_bookings > 0";

            if($filter_by == 'client_wise_filter'){
              $query2= "SELECT * FROM (SELECT a.corporate_name,
                    'NA' AS total_pending_bookings,
            SUM(CASE WHEN DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' THEN 1 ELSE 0 END) AS total_assigned_bookings
                FROM bus_bookings b
                INNER JOIN admins a ON b.admin_id = a.id
                WHERE b.is_cancelled=0 AND b.admin_id != '76' GROUP BY a.corporate_name
            ) AS result
            WHERE total_assigned_bookings > 0";
            }

            $sql2=mysqli_query($this->db,$query2);
            while($rlt2=mysqli_fetch_array($sql2,MYSQLI_ASSOC)){
                $rltt['client_wise_assign_data'][]=$rlt2;
            }

            // total TCS spoc wise assign booking
            $query3="SELECT *
                FROM (SELECT a.corporate_name `client_name`,u.user_name `spoc_name`,
                       SUM(CASE WHEN ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth_taxivaxi < 2 OR b.status_auth_taxivaxi=5)) and b.is_assign = 0 and b.date_of_journey > DATE_SUB(NOW(), INTERVAL 24 HOUR) AND b.is_cancelled=0 THEN 1 ELSE 0 END) AS total_pending_bookings,
                SUM(CASE WHEN DATE(b.taxivaxi_assign_time) = CURDATE() THEN 1 ELSE 0 END) AS total_assigned_bookings
                    FROM bus_bookings b
                    INNER JOIN admins a ON b.admin_id = a.id
                    INNER JOIN users `u` ON b.user_id=u.id
                    WHERE b.admin_id=1 AND b.is_cancelled=0 AND b.admin_id != '76' GROUP BY b.user_id
                ) AS result
                WHERE total_pending_bookings > 0 OR total_assigned_bookings > 0";

            if($filter_by == 'spoc_wise_filter'){
              $query3= "SELECT *
                FROM (SELECT a.corporate_name `client_name`,u.user_name `spoc_name`,
                      'NA' AS total_pending_bookings,
                SUM(CASE WHEN DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' THEN 1 ELSE 0 END) AS total_assigned_bookings
                    FROM bus_bookings b
                    INNER JOIN admins a ON b.admin_id = a.id
                    INNER JOIN users `u` ON b.user_id=u.id
                    WHERE b.admin_id=1 AND b.is_cancelled=0 AND b.admin_id != '76' GROUP BY b.user_id
                ) AS result
                WHERE total_assigned_bookings > 0;";
            }

            $sql3=mysqli_query($this->db,$query3);
            while($rlt3=mysqli_fetch_array($sql3,MYSQLI_ASSOC)){
                $rltt['spoc_wise_assign_data'][]=$rlt3;
            }

            // total TAT by data
            $query4="SELECT COUNT(CASE WHEN b.date_of_journey > NOW() AND b.date_of_journey < NOW() + INTERVAL 12 HOUR THEN 1 ELSE NULL END) AS `Pending (<12 hour)`,

                    COUNT(CASE 
                        WHEN b.date_of_journey >= NOW() + INTERVAL 12 HOUR
                            AND b.date_of_journey < NOW() + INTERVAL 24 HOUR 
                        THEN 1 ELSE NULL 
                    END) AS `Pending (12-24 hour)`,

                    COUNT(CASE 
                        WHEN b.date_of_journey >= NOW() + INTERVAL 24 HOUR
                        THEN 1 ELSE NULL 
                    END) AS `Pending (>24 hour)`

                FROM bus_bookings b
                INNER JOIN admins a ON b.admin_id = a.id
                WHERE ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth_taxivaxi < 2 OR b.status_auth_taxivaxi=5)) and b.is_assign = 0 AND b.is_cancelled=0 AND b.admin_id != '76'";

           
            $sql4=mysqli_query($this->db,$query4);
            $rlt4=mysqli_fetch_array($sql4,MYSQLI_ASSOC);
            $rltt['TAT_wise_data'][]=$rlt4;
            
             // total non TCS spoc wise assign booking
            $query6="SELECT *
                FROM (SELECT a.corporate_name `client_name`,u.user_name `spoc_name`,
                       SUM(CASE WHEN ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth_taxivaxi < 2 OR b.status_auth_taxivaxi=5)) and b.is_assign = 0 and b.date_of_journey > DATE_SUB(NOW(), INTERVAL 24 HOUR) AND b.is_cancelled=0 AND b.admin_id != '76' THEN 1 ELSE 0 END) AS total_pending_bookings,
                SUM(CASE WHEN DATE(b.taxivaxi_assign_time) = CURDATE() THEN 1 ELSE 0 END) AS total_assigned_bookings
                    FROM bus_bookings b
                    INNER JOIN admins a ON b.admin_id = a.id
                    INNER JOIN users `u` ON b.user_id=u.id
                    WHERE b.admin_id!=1  AND b.is_cancelled=0 AND b.admin_id != '76' GROUP BY b.user_id
                ) AS result
                WHERE total_pending_bookings > 0 OR total_assigned_bookings > 0;";

            if($filter_by == 'non_tcs_spoc_wise_filter'){
              $query6= "SELECT *
                FROM (SELECT a.corporate_name `client_name`,u.user_name `spoc_name`,
                       'NA' AS total_pending_bookings,
                SUM(CASE WHEN DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' THEN 1 ELSE 0 END) AS total_assigned_bookings
                    FROM bus_bookings b
                    INNER JOIN admins a ON b.admin_id = a.id
                    INNER JOIN users `u` ON b.user_id=u.id
                    WHERE b.admin_id!=1 AND b.is_cancelled=0 AND b.admin_id != '76' GROUP BY b.user_id
                ) AS result
                WHERE total_assigned_bookings > 0;";
            }

            $sql6=mysqli_query($this->db,$query6);
            while($rlt6=mysqli_fetch_array($sql6,MYSQLI_ASSOC)){
                $rltt['non_tcs_spoc_wise_assign_data'][]=$rlt6;
            }
            
            $query7="SELECT COUNT(CASE WHEN b.date_of_journey >= NOW() AND TIMESTAMPDIFF(HOUR, b.auth_accept_time, CONCAT(b.date_of_journey)) < 12 THEN 1 
                END) AS `Pending (<12 hour)`,

                COUNT(CASE WHEN b.date_of_journey >= NOW() AND TIMESTAMPDIFF(HOUR, b.auth_accept_time, CONCAT(b.date_of_journey)) >= 12
                        AND TIMESTAMPDIFF(HOUR, b.auth_accept_time, CONCAT(b.date_of_journey)) < 24 THEN 1 
                END) AS `Pending (12-24 hour)`,

                COUNT(CASE 
                    WHEN b.date_of_journey >= NOW()
                        AND TIMESTAMPDIFF(HOUR, b.auth_accept_time, CONCAT(b.date_of_journey)) >= 24
                    THEN 1 
                END) AS `Pending (>24 hour)`

            FROM bus_bookings b
            INNER JOIN admins a ON b.admin_id = a.id
            WHERE ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth_taxivaxi < 2 OR b.status_auth_taxivaxi=5)) and b.is_assign = 0 AND b.is_cancelled=0 AND b.admin_id != '76'";
            
            
            $sql7=mysqli_query($this->db,$query7);
            $rlt7=mysqli_fetch_array($sql7,MYSQLI_ASSOC);
            $rltt['TAT_wise_difference_data'][]=$rlt7;
            
            // Total RM wise Created booking
            $query8="SELECT COUNT(bb.id) AS total_bookings,ta.username `created_by_rm_name` FROM bus_bookings `bb` INNER JOIN users `u` ON bb.user_id=u.id INNER JOIN taxivaxi_admins `ta` ON bb.created_by=ta.id WHERE DATE(bb.created) = CURDATE() AND bb.is_cancelled=0 AND bb.admin_id != '76' GROUP BY bb.created_by";
            if($filter_by == 'rm_wise_created_filter'){
              $query8= "SELECT COUNT(bb.id) AS total_bookings,ta.username `created_by_rm_name` FROM bus_bookings `bb` INNER JOIN users `u` ON bb.user_id=u.id INNER JOIN taxivaxi_admins `ta` ON bb.created_by=ta.id WHERE DATE(bb.created) BETWEEN '$from_date' AND '$to_date' AND bb.is_cancelled=0 AND bb.is_cancelled=0 AND bb.admin_id != '76' GROUP BY bb.created_by";
            }
      
            $sql8=mysqli_query($this->db,$query8);
            while($rlt8=mysqli_fetch_array($sql8,MYSQLI_ASSOC)){
                $rltt['rm_wise_created_data'][]=$rlt8;
            }
            
            // Total RM wise Booked booking
            $query9="SELECT COUNT(bb.id) AS total_bookings,ta.username `booked_by_rm_name` FROM bus_bookings `bb` INNER JOIN users `u` ON bb.user_id=u.id INNER JOIN taxivaxi_admins `ta` ON bb.booked_by=ta.id WHERE DATE(bb.taxivaxi_assign_time) = CURDATE() AND bb.is_cancelled=0 AND bb.admin_id != '76' GROUP BY bb.booked_by";
            if($filter_by == 'rm_wise_booked_filter'){
              $query9= "SELECT COUNT(bb.id) AS total_bookings,ta.username `booked_by_rm_name` FROM bus_bookings `bb` INNER JOIN users `u` ON bb.user_id=u.id INNER JOIN taxivaxi_admins `ta` ON bb.booked_by=ta.id WHERE DATE(bb.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' AND bb.is_cancelled=0 AND bb.is_cancelled=0 AND bb.admin_id != '76' GROUP BY bb.booked_by";
            }
            
            $sql9=mysqli_query($this->db,$query9);
            while($rlt9=mysqli_fetch_array($sql9,MYSQLI_ASSOC)){
                $rltt['rm_wise_booked_data'][]=$rlt9;
            }
            $result[]=$rltt;
            $response = array('success' => "1", 'error' => '','data'=>$result);
            $this->response($this->json($response), 200);

        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAdminInvoiceBusBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $month = $this->_request['month'];
        $year = $this->_request['year'];
        $startDate = $year . '-' . $month . '-01';
        $endDate = date("Y-m-t", strtotime($startDate)); 
        $endDate = $endDate." 23:59:59";
        $status = $this->_request['status'];
        $billing_date_basis = $this->_request['billing_date_basis'];

        $pending_invoices = array();
        $is_filter = $this->_request['is_filter'];
        $invoice_status = $this->_request['invoice_status']; 

        if(!empty($invoice_status)){
            if (is_string($invoice_status)) {
                if($invoice_status != 'all'){
                    $invoice_status = explode(',', $invoice_status);
                }
            }
        }
        
        
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        
        $from_date_formatted = date("Y-m-d 00:00:00", strtotime($from_date));
        $to_date_formatted   = date("Y-m-d 00:00:00", strtotime($to_date));
        
        $people_id = $this->_request['people_id'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        
        $assessment_codes_with_comma = '';
        if ($ass_code) { // For invoice report
            $assessment_codes_with_comma = "'" . implode("', '", $ass_code) . "'";
        }
        
        
        $booking_id = $this->_request['booking_id'];
        
        try {
            $query = "SELECT 
            g.group_name,g.zone_name,ga.name `approver2_name`,  
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge,
					i.tax 'tax_on_cancellation',i.is_auto_cleared_by_spoc,bills.bill_reference_no,ob.tax_invoice_id,ob.reimbursement_invoice_id,
					
                b.*, 
                u.user_contact, 
                i.created AS `invoice_created`, 
                i.spoc_accept_time, 
                i.admin_accept_time, 
                i.is_billed, 
                i.status AS `invoice_status`, 
                i.previous_status, 
                i.comment_client, 
                i.rejected_by, 
                i.spoc_reject_time, 
                i.admin_reject_time, 
                bills.is_paid, 
                bills.created_at AS `bill_date`, 
                bills.payment_date,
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
        
            FROM 
                bus_bookings AS `b`
                LEFT JOIN bus_invoice AS `i` ON b.invoice_id = i.id 
                LEFT JOIN bills ON i.bill_id = bills.id
                LEFT JOIN users AS `u` ON b.user_id = u.id
                LEFT JOIN subgroups AS `sg` ON b.subgroup_id = sg.id
                LEFT join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                LEFT JOIN `groups` AS `g` ON b.group_id = g.id  -- Escape 'groups' with backticks
                LEFT join group_authenticater `ga` on ga.id = g.authenticater_id
                LEFT JOIN people_bus_bookings AS pb ON b.id = pb.booking_id
                LEFT JOIN people AS p ON pb.people_id = p.id
                left join bus_services_feedback `tsf` on tsf.booking_id = b.id
                left join feedback_types `ft` on ft.id = tsf.issue_type
                left join feedback_details `fd` on fd.id = tsf.issue_detail
                left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
                left join bills_offline ob on ob.id = b.offline_bill_id 
            WHERE 
                b.admin_id = '$admin_id'";
               
                
                    if($is_filter ==1){
                        if($billing_date_basis=='service_date'){
                            $query .= " AND b.date_of_journey BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }else{
                            $query .= " AND b.booking_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                $query .= " AND i.status IN ($status_list) ";
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)  ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND b.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_bus_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
					}elseif($is_filter == 2){
					    
					    if($booking_id){
                            $query .= " AND (b.id = '$booking_id' or b.reference_no = '$booking_id' ) ";
                        }
                        
                        if($from_date){
                        
                            if($billing_date_basis=='service_date'){
                                $query .= " AND b.date_of_journey BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }else{
                                $query .= " AND b.booking_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                if($status_list){
                                    $query .= " AND i.status IN ($status_list) ";
                                }
                                
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)  ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND b.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_bus_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
					}else{
					    if($billing_date_basis=='service_date'){
                            $query .= " AND b.date_of_journey BETWEEN '$startDate' AND '$endDate' ";
                        }else{
                            $query .= " AND b.booking_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }
            
					}
					
					
            
            
            // if(!empty($user_id)){
            //     $query .= " AND b.user_id='$user_id' ";
            // }
            
            // if(!empty($people_id)){
            //     $query .= " AND p.id='$people_id' ";
            // }
            
            // b.is_invoice = 0 AND b.status_auth_taxivaxi != 2 AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 and
            
            // if($status == '1'){
            //     $query .= " and i.status IN (4,5,9,10) ";
            // }else{
            //     $query .= " and i.status IN (1,2,3,6,7) ";
            // }
            
            $query .= " GROUP BY b.id ";
            if($billing_date_basis=='service_date'){
                $query .= "ORDER BY b.date_of_journey";
            }else{
                $query .= "ORDER BY b.booking_datetime";
            }
            // $response = array('success' => "0", 'error' => $query );
            //     $this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result1=array();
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
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                    }
                    $date_of_journey = $rlt['date_of_journey'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    }else if ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                $pending_invoices[] = $rlt['id'];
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
                    } elseif (time() < (strtotime($date_of_journey) + 43200)) {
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
                    array_push($result, $rlt);
                    
                        $booking_datetime = $rlt['booking_datetime'];
    
                        $booking_date = explode(' ', $booking_datetime)[0];
    
                        $booking_time = explode(' ', $booking_datetime)[1];
    
                        $pickup_datetime = $rlt['date_of_journey'];
    
                        $pickup_date = explode(' ', $pickup_datetime)[0];
    
                        $pickup_time = explode(' ', $pickup_datetime)[1];

                        
                        
                        if($admin_id == '1'){

                            $rlt2['Booking ID'] = '';
                            $rlt2['Assessment Code'] = '';
                            $rlt2['Assessment City'] = '';
                            $rlt2['Zone'] = '';
                            $rlt2['Group Name'] = '';
                            $rlt2['Subgroup Name'] = '';
                            $rlt2['SPOC Name'] = '';
                            $rlt2['Passengers'] = '';
                            $rlt2['Booking Date'] = '';
                            $rlt2['Booking Time'] = '';
                            $rlt2['SPOC Status'] = '';
                            $rlt2['Approver Name'] = '';
                            $rlt2['Approved Date'] = '';
                            $rlt2['Approved Time'] = '';
                            $rlt2['Approver Status'] = '';
                            $rlt2['Pickup City'] = '';
                            $rlt2['Drop City'] = '';
                            $rlt2['Preferred Boarding Point'] = '';
                            $rlt2['Preferred Bus'] = '';
                            $rlt2['SPOC Remark'] = '';
                            $rlt2['Journey Date'] = '';
                            $rlt2['Journey Time'] = '';
                            $rlt2['TaxiVaxi Status'] = '';
                            $rlt2['Assign Date'] = '';
                            $rlt2['Assign Time'] = '';
                            $rlt2['Rejected By'] = '';
                            $rlt2['Reject Reason'] = '';
                            $rlt2['Reject Date'] = '';
                            $rlt2['Reject Time'] = '';
                            $rlt2['Current Booking Status'] = '';
                            $rlt2['Bus Type Allocated'] = '';
                            $rlt2['PNR Number'] = '';
                            $rlt2['Ticket Price'] = '';
                            $rlt2['Cancellation Charge'] = 'NA';
                            $rlt2['Service Tax on Cancellation'] = 'NA';
                            $rlt2['Management Fee'] = '';
                            $rlt2['GST'] = '';
                            $rlt2['Sub Total'] = '';
                            $rlt2['Is Auto Approved'] = '';
                            $rlt2['Bill ID'] = '';
        
                            $rlt2['Booking ID'] = $rlt['reference_no'];
                            $rlt2['Assessment Code'] = $rlt['assessment_code'];
                            $rlt2['Assessment City'] = $rlt['assessment_city'];
                            $rlt2['Pickup City'] = $rlt['pickup_city'];
                            $rlt2['Drop City'] = $rlt['drop_city'];
                            $rlt2['Preferred Boarding Point'] = $rlt['boarding_point'];
                            $rlt2['Preferred Bus'] = $rlt['preferred_bus'];
                            $rlt2['SPOC Remark'] = $rlt['reason_of_booking'];
                            $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                            $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                            if ($rlt['pickup_datetime_taxivaxi']) {
                                $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                            } else {
                                $time_range = $rlt['time_range'];
                                $journey_datetime = explode("::", $time_range)[1];
                                $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                                $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                            }
    
                            switch ($rlt['status_spoc']) {
                                case '1': {
                                        $rlt2['SPOC Status'] = 'Active';
                                        break;
                                    }
                                case '2': {
                                        $rlt2['SPOC Status'] = 'Cancelled';
                                        break;
                                    }
                            }
                            
                            switch ($rlt['status_employee']) {
                                case '1': {
                                        $rlt2['Employee Status'] = 'Active';
                                        break;
                                    }
                                case '2': {
                                        $rlt2['Employee Status'] = 'Cancelled';
                                        break;
                                    }
                            }
        
                            /* $rlt2['SPOC Cancel Date'] = "";
                              $rlt2['SPOC Cancel Time'] = "";
        
                              if($rlt['spoc_cancel_date'])
                              {
                              $rlt2['SPOC Cancel Date'] = explode(' ',$rlt['spoc_cancel_date'])[0];
                              $rlt2['SPOC Cancel Time'] = explode(' ',$rlt['spoc_cancel_date'])[1];
                              } */
        
                            if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
                                $rlt2['Approver Status'] = 'No Action';
                            }
                            if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
                                $rlt2['Approver Status'] = 'Approved';
                                if ($rlt['status_auth1'] == '1')
                                    $rlt2['Approver Name'] = $rlt['approver1_name'];
                                else
                                    $rlt2['Approver Name'] = $rlt['approver2_name'];
                            }
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                                $rlt2['Approver Status'] = 'Cancelled';
                            }
        
                            $rlt2['Approved Date'] = "";
                            $rlt2['Approved Time'] = "";
                            $rlt2['Reject Date'] = "";
                            $rlt2['Reject Time'] = "";
        
                            if ($rlt['auth_accept_time']) {
                                $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                                $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                            }
        
                            if ($rlt2['Approved Date'] == '1970-01-01' || $rlt2['Approved Date'] == '0000-00-00') {
                                $rlt2['Approved Date'] = 'NA';
                                $rlt2['Approved Time'] = 'NA';
                            }
        
                            if ($rlt['auth_reject_time']) {
                                $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
                                $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];
                            }
        
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                                if ($rlt['status_auth1'] == '2')
                                    $rlt2['Rejected By'] = $rlt['approver1_name'];
                                else
                                    $rlt2['Rejected By'] = $rlt['approver2_name'];
        
                                $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
                            } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                                $rlt2['Rejected By'] = "TaxiVaxi";
                                $rlt2['Reject Date'] = explode(' ', $rlt['taxivaxi_reject_time'])[0];
                                $rlt2['Reject Time'] = explode(' ', $rlt['taxivaxi_reject_time'])[1];
                                $rlt2['Reject Reason'] = $rlt['taxivaxi_comment'];
                            }
        
                            switch ($rlt['status_auth_taxivaxi']) {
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
                            }
    
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_spoc'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
                                $rlt2['Current Booking Status'] = 'Cancelled';
                            elseif ($rlt['status_auth_taxivaxi'] == '1')
                                $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
                            elseif ($rlt['status_auth_taxivaxi'] == '3')
                                $rlt2['Current Booking Status'] = 'Assigned';
                            elseif ($rlt['status_auth_taxivaxi'] == '0') {
                                if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                                    $rlt2['Current Booking Status'] = 'Pending | Approver';
                                else
                                    $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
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
                            $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
        
                            while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
                            }
    
                            $passenger_names = rtrim($passenger_names, ", ");
                            $rlt2['Passengers'] = $passenger_names;
                            
                            $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                            $rlt2['PNR Number'] = $rlt['pnr_number'];
                            $rlt2['Ticket Price'] = $rlt['total'];
                            if (($rlt2['SPOC Status'] == 'Cancelled' || $rlt2['Approver1 Status'] == 'Cancelled' || $rlt2['Approver2 Status'] == 'Cancelled') && $rlt['is_invoice'] == '1') {
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Service Tax on Cancellation'] = $rlt['tax_on_cancellation'];
                            } else {
                                $rlt2['Cancellation Charge'] = 'NA';
                                $rlt2['Service Tax on Cancellation'] = 'NA';
                            }
                            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                            $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                            $rlt2['Sub Total'] = $rlt['sub_total'];
        
                            $rlt2['Is Auto Approved'] = 'NA';
                            if ($rlt['is_auto_cleared_by_spoc'] == '1')
                                $rlt2['Is Auto Approved'] = 'Yes';
                            elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
                                $rlt2['Is Auto Approved'] = 'No';
        
                            $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                            array_push($result1, $rlt2);
                        }else{
                            $rlt2['Booking ID'] = '';
        
                            $rlt2['Billing Entity'] = '';
        
                            $rlt2['Booking Status'] = '';
        
                            $rlt2['Booking Date'] = '';
        
                            $rlt2['Project Code'] = '';
                            
                            $rlt2['Pickup City'] = '';
                            
                            $rlt2['Drop City'] = '';
        
                            $rlt2['SPOC Name'] = '';
                            
                            $rlt2['Passenger Names'] = '';
                            
                            $rlt2['Passenger Contacts'] = '';
                            
                            $rlt2['Bus Type Allocated'] = '';
                            
                            $rlt2['Journey Date'] = '';
                            
                            $rlt2['Journey Time'] = '';
                            
                            $rlt2['Ticket Price'] = '';
                            
                            $rlt2['Cancellation Charge'] = '';
                            
                            $rlt2['Service Tax on Cancellation'] = '';
                            
                            $rlt2['Management Fee'] = '';
                            
                            $rlt2['GST'] = '';
                            
                            $rlt2['Sub Total'] = '';
                            
                            $rlt2['Remark'] = '';
                            
                            
                            
                            $rlt2['Booking ID'] = mysqli_escape_string($this->db, $rlt['reference_no']);
                            
                            $rlt2['Billing Entity'] = mysqli_escape_string($this->db, $rlt['billing_entity']);
                            
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_spoc'] == '2' || $rlt['status_employee'] == '2')
                                $rlt2['Booking Status'] = 'Cancelled By Client';
                            elseif($rlt['status_auth_taxivaxi'] == '2')
                                $rlt2['Booking Status'] = 'Cancelled By Vendor';
                            elseif ($rlt['status_auth_taxivaxi'] == '1')
                                $rlt2['Booking Status'] = 'Accepted By Vendor';
                            elseif ($rlt['status_auth_taxivaxi'] == '3')
                                $rlt2['Booking Status'] = 'Assigned';
                            elseif ($rlt['status_auth_taxivaxi'] == '0') {
                                if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                                    $rlt2['Booking Status'] = 'Pending from Client';
                                else
                                    $rlt2['Booking Status'] = 'Pending from Vendor';
                            }
    
                            
        
                            $rlt2['Booking Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[0]);
                            
                            $rlt2['Project Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);
                            
                            $rlt2['Pickup City'] = $rlt['pickup_city'];
                            
                            $rlt2['Drop City'] = $rlt['drop_city'];
        
                            $rlt2['SPOC Name'] = mysqli_escape_string($this->db, $rlt['user_name']);;
                            
                            $booking_id = $rlt['id'];
        
                            $passenger_names = '';
                            
                            $passenger_contact = '';
        
                            $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_contact from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
        
                            while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
        
                                $passenger_names .= $rlt3['people_name'] . ", ";
                                
                                $passenger_contact .= $rlt3['people_contact'] . ", ";
        
                            }
        
                            $passenger_names = rtrim($passenger_names, ", ");
                            
                            $passenger_contact = rtrim($passenger_contact, ", ");
        
                            $rlt2['Passenger Names'] = mysqli_escape_string($this->db, $passenger_names);
                            
                            $rlt2['Passenger Contacts'] = mysqli_escape_string($this->db, $passenger_contact);
                            
                            $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                            
                            if ($rlt['pickup_datetime_taxivaxi']) {
                                $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                            } else {
                                $time_range = $rlt['time_range'];
                                $journey_datetime = explode("::", $time_range)[1];
                                $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                                $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                            }
                            
                            
                            $rlt2['Ticket Price'] = $rlt['total'];
                            if (($rlt['status_spoc'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') && $rlt['is_invoice'] == '1') {
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Service Tax on Cancellation'] = $rlt['tax_on_cancellation'];
                            } else {
                                $rlt2['Cancellation Charge'] = 'NA';
                                $rlt2['Service Tax on Cancellation'] = 'NA';
                            }
                            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                            $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                            $rlt2['Sub Total'] = $rlt['sub_total'];
        
                            $rlt2['Remark'] = '';
                            $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_id'];
                            $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_id'];
                            array_push($result1, $rlt2);
                        }
                        // if(!empty($invoice_status)){
                        //     if(in_array('all', $invoice_status)){
                        //          array_push($result1, $rlt2);
                        //     }else{
                        //       if(in_array($rlt['invoice_status'], $invoice_status)) 
                        //         array_push($result1, $rlt2); 
                        //     }
                        
                        // }else{
                        //     array_push($result1, $rlt2);
                        // }
                        
                        // array_push($result1, $rlt2);
                }
                if($is_filter==1){
                    if(empty($result1)){
                       $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                        $this->response($this->json($response), 200); 
                    }
                    $filter_data_csv = generateCSVResponse($admin_id,$result1,$startDate,$endDate,'bus_invoice_data');
                    $result = array('access_token' => $token_id, 'InvoicesReport' => $filter_data_csv);
                }else{
                  $result = array('access_token' => $token_id, 'Bookings' => $result, 'PendingInvoices' => $pending_invoices);  
                }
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
    
    public function sendAsyncEmail($function_name,$to_email,$subject,$mail_body,$short_name,$from_email_id,$cc,$bcc,$file_path){
         $cmd = "php /home/taxivaxi/public_html/demo/public_html/api/background_email.php "
                                    . escapeshellarg($function_name) . " "
                                    . escapeshellarg($to_email) . " "
                                    . escapeshellarg($subject) . " "
                                    . escapeshellarg(base64_encode($mail_body)) . " "
                                    . escapeshellarg($short_name) . " "
                                    . escapeshellarg(base64_encode($from_email_id)) . " "
                                    . escapeshellarg($cc) . " "
                                    . escapeshellarg($bcc) . " "
                                    . escapeshellarg($file_path);
                                
        shell_exec($cmd . " > /dev/null 2>/dev/null &");
    }
    
    private function splitEmployeeBusBooking()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $no_of_employee = $this->_request['no_of_employee'];
        $employee_booking_ids = $this->_request['employee_booking_ids'];
        $emp_ids = implode(',', $employee_booking_ids);
        $no_of_seat = $no_of_employee - (sizeof($employee_booking_ids));
        $no_of_seats_new = (sizeof($employee_booking_ids));
        $new_pnr_no = $this->_request['pnr_no'];
        
        
        try {
            //Generate Invoice
            $sql = mysqli_query($this->db, "SELECT a.corporate_code, b.reference_no,b.no_of_seats, b.reason_of_booking from bus_bookings `b` INNER JOIN admins `a` ON b.admin_id = a.id where b.id = '$booking_id' LIMIT 1");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $corporate_code = $rlt['corporate_code'];
            $reference_no = $rlt['reference_no'];
            $old_no_of_seats = $rlt['no_of_seats'];
            $current_reason_booking = $rlt['reason_of_booking'];
            $no_of_seat = $no_of_employee - (sizeof($employee_booking_ids));
            $no_of_seats_new = (sizeof($employee_booking_ids));
            $reason_booking = "Splitted Booking of $reference_no";
            
            

            $query = "INSERT into bus_bookings (boarding_point_taxivaxi,pickup_datetime_taxivaxi,portal_used,ticket_number,pnr_number,bus_type_allocated,
                operator_name,operator_contact,seat_number,is_assign,status_auth_taxivaxi,taxivaxi_assign_time,booked_by,
                admin_id, group_id, subgroup_id,
				people_id, user_id, pickup_city, drop_city, gender,time_range,date_of_journey,age, id_proof_type, id_proof_no, bus_type_priority_1, bus_type_priority_2, bus_type_priority_3,
				boarding_point, no_of_seats,assessment_code, reason_of_booking,booking_datetime, created, modified,
				status_auth1, status_auth2,assessment_city, billing_entity, auth_accept_time, booking_email, tr_no, preferred_bus,auth1_accept_time,auth2_accept_time,taxivaxi_accept_time,created_by,created_type,is_app_web)
            SELECT boarding_point_taxivaxi,pickup_datetime_taxivaxi,portal_used,ticket_number,pnr_number,bus_type_allocated,
                operator_name,operator_contact,seat_number,is_assign,status_auth_taxivaxi,taxivaxi_assign_time,booked_by,
                admin_id, group_id, subgroup_id,
				people_id, user_id, pickup_city, drop_city, gender,time_range,date_of_journey,age, id_proof_type, id_proof_no, bus_type_priority_1, bus_type_priority_2, bus_type_priority_3,
				boarding_point, '$no_of_seats_new',assessment_code, '$reason_booking',booking_datetime, created, modified,
				status_auth1, status_auth2,assessment_city, billing_entity, auth_accept_time, booking_email, tr_no, preferred_bus,auth1_accept_time,auth2_accept_time,taxivaxi_accept_time,created_by,created_type,is_app_web
				FROM bus_bookings WHERE id = '$booking_id'";
            mysqli_query($this->db, $query);
            
            if (!mysqli_error($this->db)) {
                $new_booking_id = mysqli_insert_id($this->db);
                $reference_no = "TV" . $corporate_code . "BUS" . $new_booking_id;
                $updated_reason_booking = $current_reason_booking ." Splitted to ".$reference_no.".";
                
                $sql = mysqli_query($this->db, "select * from bus_invoice where booking_id='$booking_id'");
                
                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $operator_total = $rlt['operator_total'];
                    $operator_commission = $rlt['operator_commission'];
                    $operator_commission_is_percent = $rlt['operator_commission_is_percent'];
                    $total = $rlt['total'];
                    $taxivaxi_charge = $rlt['taxivaxi_charge'];
                    $taxivaxi_tax_rate = $rlt['taxivaxi_tax_rate'];
                    $taxivaxi_tax_charge = $rlt['taxivaxi_tax_charge'];
                    $mgmt_fee_igst_rate = $rlt['mgmt_fee_igst_rate'];
                    $mgmt_fee_cgst_rate = $rlt['mgmt_fee_cgst_rate'];
                    $mgmt_fee_sgst_rate = $rlt['mgmt_fee_sgst_rate'];
                    $mgmt_fee_igst = $rlt['mgmt_fee_igst'];
                    $mgmt_fee_cgst = $rlt['mgmt_fee_cgst'];
                    $mgmt_fee_sgst = $rlt['mgmt_fee_sgst'];
                    $sub_total = $rlt['sub_total'];
                    $vendor_bill_no = $rlt['vendor_bill_no'];
                    $vendor_gst_id = $rlt['vendor_gst_id'];
                    $vendor_tax_amount = $rlt['vendor_tax_amount'];
                    $sac_code = $rlt['sac_code'];
                    $vendor_bill_date = $rlt['vendor_bill_date'];
                    $total_ex_tax = $rlt['total_ex_tax'];
                    $is_vendor_registered = $rlt['is_vendor_registered'];
                    
                    $seats = $old_no_of_seats - $no_of_seats_new;
                    $operator_total1 = ($operator_total / $old_no_of_seats) * $no_of_seats_new;
                    $operator_commission1 = ($operator_commission / $old_no_of_seats) * $no_of_seats_new;
                    $total1 = ($total / $old_no_of_seats) * $no_of_seats_new;
                    $sqlt=mysqli_query($this->db,"SELECT a.is_bus_mgmt_fee_per_booking,a.bus_mgmt_fee FROM `admins` `a` INNER JOIN bus_bookings `bb` ON a.id=bb.admin_id WHERE bb.id= '$new_booking_id' LIMIT 1");
                    if (mysqli_num_rows($sqlt) > 0) {
                            $result_a = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
                            $is_bus_mgmt_fee_per_booking = $result_a['is_bus_mgmt_fee_per_booking'];
                            $bus_mgmt_fee = $result_a['bus_mgmt_fee'];
                    }
                    if($is_bus_mgmt_fee_per_booking)
                    $taxivaxi_charge1=$bus_mgmt_fee;
                    else
                    $taxivaxi_charge1 = ($taxivaxi_charge / $old_no_of_seats) * $no_of_seats_new;
                    $taxivaxi_tax_charge1 = ($taxivaxi_tax_charge / $old_no_of_seats) * $no_of_seats_new;
                    $mgmt_fee_igst1 = ($mgmt_fee_igst / $old_no_of_seats) * $no_of_seats_new;
                    $mgmt_fee_cgst1 = ($mgmt_fee_cgst / $old_no_of_seats) * $no_of_seats_new;
                    $mgmt_fee_sgst1 = ($mgmt_fee_sgst / $old_no_of_seats) * $no_of_seats_new;
                    $sub_total1 = ($sub_total / $old_no_of_seats) * $no_of_seats_new;
                    $vendor_tax_amount1 = ($vendor_tax_amount / $old_no_of_seats) * $no_of_seats_new;
                    $total_ex_tax1 = ($total_ex_tax / $old_no_of_seats) * $no_of_seats_new;
                    
    
                    mysqli_query($this->db, "INSERT INTO bus_invoice (operator_total,operator_commission,operator_commission_is_percent,
                        total,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_tax_charge,mgmt_fee_igst_rate,mgmt_fee_cgst_rate,mgmt_fee_sgst_rate,mgmt_fee_igst,
                        mgmt_fee_cgst,mgmt_fee_sgst,sub_total,vendor_bill_no,vendor_gst_id,vendor_tax_amount,sac_code,vendor_bill_date,total_ex_tax,is_vendor_registered,booking_id
                    ) VALUES (
                        '$operator_total1','$operator_commission1','$operator_commission_is_percent',
                        '$total1','$taxivaxi_charge1','$taxivaxi_tax_rate','$taxivaxi_tax_charge1','$mgmt_fee_igst_rate','$mgmt_fee_cgst_rate','$mgmt_fee_sgst_rate','$mgmt_fee_igst1','$mgmt_fee_cgst1',
                        '$mgmt_fee_sgst1','$sub_total1','$vendor_bill_no','$vendor_gst_id','$vendor_tax_amount1','$sac_code','$vendor_bill_date','$total_ex_tax1','$is_vendor_registered','$new_booking_id'
                    )");
                    
                    $new_invoice_id = mysqli_insert_id($this->db);
                    
                    
                    $updated_operator_total = ($operator_total / $old_no_of_seats) * $no_of_seat;
                    $updated_operator_commission = ($operator_commission / $old_no_of_seats) * $no_of_seat;
                    $updated_total = ($total / $old_no_of_seats) * $no_of_seat;
                    if($is_bus_mgmt_fee_per_booking)
                    $updated_taxivaxi_charge=$bus_mgmt_fee;
                    else
                    $updated_taxivaxi_charge = ($taxivaxi_charge / $old_no_of_seats) * $no_of_seat;
                    $updated_taxivaxi_tax_charge = ($taxivaxi_tax_charge / $old_no_of_seats) * $no_of_seat;
                    $updated_mgmt_fee_igst= ($mgmt_fee_igst / $old_no_of_seats) * $no_of_seat;
                    $updated_mgmt_fee_cgst = ($mgmt_fee_cgst / $old_no_of_seats) * $no_of_seat;
                    $updated_mgmt_fee_sgst = ($mgmt_fee_sgst / $old_no_of_seats) * $no_of_seat;
                    $updated_sub_total = ($sub_total / $old_no_of_seats) * $no_of_seat;
                    $updated_vendor_tax_amount = ($vendor_tax_amount / $old_no_of_seats) * $no_of_seat;
                    $updated_total_ex_tax = ($total_ex_tax / $old_no_of_seats) * $no_of_seat;
                    
                    
                    mysqli_query($this->db, "UPDATE bus_invoice set operator_total='$updated_operator_total', operator_commission='$updated_operator_commission',
                    total = '$updated_total',taxivaxi_charge='$updated_taxivaxi_charge',taxivaxi_tax_charge = '$updated_taxivaxi_tax_charge',mgmt_fee_igst = '$updated_mgmt_fee_igst',
                    mgmt_fee_cgst = '$updated_mgmt_fee_cgst', mgmt_fee_sgst = '$updated_mgmt_fee_sgst', sub_total = '$updated_sub_total',
                    vendor_tax_amount = '$updated_vendor_tax_amount', total_ex_tax = '$updated_total_ex_tax' WHERE booking_id = '$booking_id'");
                    
                    $query = "UPDATE bus_bookings set is_invoice =1,invoice_id = '$new_invoice_id'  where id = '$new_booking_id'";
                    mysqli_query($this->db, $query);
                }
                
                


                if (mysqli_error($this->db)) {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
                $query = "UPDATE bus_bookings set reference_no = '$reference_no' where id = '$new_booking_id'";
                mysqli_query($this->db, $query);
                $query1 = "SELECT people_id,seat_no from people_bus_bookings WHERE id IN($emp_ids)";
                $sql_1 = mysqli_query($this->db, $query1);
                $people_ids=array();
                
                // $success = array('success' => "1", "error" => "", "response" => $query1);
                // $this->response($this->json($success), 200);    
                    
                while ($rlt_p1 = mysqli_fetch_array($sql_1, MYSQLI_ASSOC)) {
                    $people_id = $rlt_p1['people_id'];
                    $seat_no = $rlt_p1['seat_no'];
                  
                    array_push($people_ids,$people_id);
                    mysqli_query($this->db, "INSERT INTO people_bus_bookings(booking_id, people_id,seat_no) VALUES ('$new_booking_id', '$people_id','$seat_no')");
                    
                    
                }

                
                
                
                
                $query1 = "DELETE from people_bus_bookings WHERE id IN($emp_ids)";
                mysqli_query($this->db, $query1);
                
                
                $query = "UPDATE bus_bookings set no_of_seats = '$no_of_seat', reason_of_booking = '$updated_reason_booking'  where id = '$booking_id'";
                
                // $success = array('success' => "1", "error" => "", "response" => $query);
                // $this->response($this->json($success), 200);
                
                mysqli_query($this->db, $query);
                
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
    
    private function getPeopleEmailsCsv($oes) {
        $emails = [];
        foreach ($oes as $oe) {
            if (!empty($oe['people_email'])) {
                $emails[] = $oe['people_email'];
            }
        }
        return implode(',', $emails);
    }

    private function buildCcList($oes, $spoc_email, $cc_emails, $cotrav_service_email, $approver_emails) {
    $emails = [];

    if (!empty($oes)) {
        $oe_emails = $this->getPeopleEmailsCsv($oes); 
        if (!empty($oe_emails)) {
            $emails = array_merge($emails, explode(',', $oe_emails));
        }
    }

    if (!empty($spoc_email)) {
        $emails[] = $spoc_email;
    }

    if (!empty($cc_emails)) {
        $emails = array_merge($emails, explode(',', $cc_emails));
    }

    if (!empty($cotrav_service_email)) {
        $emails[] = $cotrav_service_email;
    }

    if (!empty($approver_emails)) {
        $emails = array_merge($emails, explode(',', $approver_emails));
    }

    $emails = array_filter(array_unique(array_map('trim', $emails)));

    return implode(',', $emails);
    }

    private function getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type, $sms_sender_id, $has_auth_level,$cotrav_service_email,$event,$billing_entity)
    {
         
        $emailSendDetails = array();
        // Get is_email_send_to_spoc
        if ($booking_details['no_of_seats'] == 1) {
            $people_cid = $oes[0]['people_cid'];
            if(empty($people_cid)){
               $this->response($this->json(array('success' => "0", 'error' => 'People CID is empty')), 200);
            }
            $sql = mysqli_query($this->db, "select is_email_send_to_spoc from people where people_cid = '$people_cid' LIMIT 1");
        } else {
            $sql = mysqli_query($this->db, "select is_email_send_to_spoc from admins where id = '$admin_id' LIMIT 1");
        }
        
        $sqlspoc = mysqli_query($this->db, "select has_only_spoc_notify_on_approval from admins where id = '$admin_id' LIMIT 1");
        $rltspoc = mysqli_fetch_array($sqlspoc, MYSQLI_ASSOC);
        $has_only_spoc_notify_on_approval = $rltspoc['has_only_spoc_notify_on_approval'];


        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $emailSendDetails['is_email_send_to_spoc'] = $rlt['is_email_send_to_spoc'];
        $spoc_email = ($emailSendDetails['is_email_send_to_spoc'] == 1) ? $booking_details['email'] : '';
        if($booking_details['approver1_email']!=$booking_details['approver2_email'])
        $approver_emails = $booking_details['approver1_email']."," . $booking_details['approver2_email'];
        else
        $approver_emails = $booking_details['approver1_email'];
        
        $email_content_details = [];
        if ($sms_sender_id == 'COTRAV') {
            $email_content_details = $this->getEmailContentData($admin_id, $service_type,$billing_entity);
        }
            // Get TO and CC
            if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;

                    }elseif($event=='Approved'){
                        if($has_only_spoc_notify_on_approval == 1){
                            $emailSendDetails['to'] = $spoc_email;
                            $cc = $this->buildCcList('', '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                            $emailSendDetails['cc_email'] = $cc;
                        }else{
                            $emailSendDetails['to'] = $oes[0]['people_email'];
                            $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                            $emailSendDetails['cc_email'] = $cc;
                        }
                        
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                         $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
                         $emailSendDetails['cc_email'] = $cc;
                    }
                }else {

                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                        $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,'');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                         $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }
            } else {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Approved'){
                        if($has_only_spoc_notify_on_approval == 1){
                            $emailSendDetails['to'] = $booking_details['email'];
                            $cc = $this->buildCcList('', '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                            $emailSendDetails['cc_email'] = $cc;
                        }else{
                            $emailSendDetails['to'] = $booking_details['email'];
                            $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                            $emailSendDetails['cc_email'] = $cc;
                        }
                        
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $booking_details['email'];
                         $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }else {

                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $booking_details['email'];
                        $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $booking_details['email'];
                         $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }
            }
        return $emailSendDetails;
    }
    
    private function updateBusBookingActionTodo() {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $status_booking_id = isset($this->_request['status_booking_id']) ? trim((string)$this->_request['status_booking_id']) : '';
        $todo_flag_raw = isset($this->_request['is_action_to_be_taken']) ? trim((string)$this->_request['is_action_to_be_taken']) : '0';
        $action_to_be_needed_text = isset($this->_request['action_to_be_taken_text']) ? trim((string)$this->_request['action_to_be_taken_text']) : '';
        $todo_action_source_raw = isset($this->_request['todo_action_source']) ? strtolower(trim((string)$this->_request['todo_action_source'])) : '';
        $todo_action_id_raw = isset($this->_request['todo_action_id']) ? trim((string)$this->_request['todo_action_id']) : '';

        $is_action_to_be_taken = ($todo_flag_raw === '1') ? '1' : '0';
        $action_to_be_needed_text_db = ($is_action_to_be_taken === '1') ? mysqli_real_escape_string($this->db, $action_to_be_needed_text) : '';
        $allowed_sources = array('phone', 'email', 'whatsapp', 'whatsapp_email');
        $todo_action_source = in_array($todo_action_source_raw, $allowed_sources) ? $todo_action_source_raw : '';
        if ($todo_action_source === 'whatsapp_email') {
            $todo_action_source = 'whatsapp';
        }

        if ($status_booking_id === '' || !ctype_digit($status_booking_id)) {
            $response = array('success' => "0", 'error' => 'Invalid booking id');
            $this->response($this->json($response), 200);
        }

        if ($is_action_to_be_taken === '1' && $action_to_be_needed_text_db === '') {
            $response = array('success' => "0", 'error' => 'Action required is mandatory');
            $this->response($this->json($response), 200);
        }

        $todo_action_proof_name = '';
        if ($is_action_to_be_taken === '1') {
            if ($todo_action_source === '') {
                $response = array('success' => "0", 'error' => 'Todo action source is mandatory');
                $this->response($this->json($response), 200);
            }
            if (!isset($_FILES['todo_action_proof']) || !isset($_FILES['todo_action_proof']['tmp_name']) || $_FILES['todo_action_proof']['tmp_name'] === '') {
                $response = array('success' => "0", 'error' => 'Proof is mandatory');
                $this->response($this->json($response), 200);
            }
            if ((int)$_FILES['todo_action_proof']['error'] !== 0) {
                $response = array('success' => "0", 'error' => 'Unable to upload proof');
                $this->response($this->json($response), 200);
            }

            $fileName = $_FILES['todo_action_proof']['name'];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if ($todo_action_source === 'phone') {
                $allowed_ext = array('mp3', 'wav', 'm4a', 'ogg', 'aac', 'mp4');
            } else {
                $allowed_ext = array('pdf', 'jpg', 'jpeg', 'png', 'webp');
            }
            if (!in_array($ext, $allowed_ext)) {
                $response = array('success' => "0", 'error' => 'Invalid proof format for selected source');
                $this->response($this->json($response), 200);
            }

            $safeFileName = 'BUS_TODO_' . $status_booking_id . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $serviceFolder = 'bus';
            $yearFolder = date('Y');
            $monthFolder = date('m');
            $dateFolder = date('d');
            $s3Folder = 'todo_action_proof/' . $serviceFolder . '/' . $yearFolder . '/' . $monthFolder . '/' . $dateFolder . '/';
            $s3Key = $s3Folder . $safeFileName;

            if (!class_exists('Aws\\S3\\S3Client')) {
                $autoloadPath = dirname(__DIR__, 3) . '/vendor/autoload.php';
                if (file_exists($autoloadPath)) {
                    require_once $autoloadPath;
                }
            }

            if (!class_exists('Aws\\S3\\S3Client')) {
                $response = array('success' => "0", 'error' => 'AWS SDK not available for upload');
                $this->response($this->json($response), 200);
            }

            $bucket = 'aws-taxivaxi-bucket';
            $region = defined('AMAZON_REGION') ? AMAZON_REGION : 'us-east-2';
            $version = defined('AMAZON_VERSION') ? AMAZON_VERSION : '2006-03-01';
            $key = defined('AMAZON_KEY') ? AMAZON_KEY : 'AKIAUKXYWKYTSIOD3CH4';
            $secret = defined('AMAZON_SECRET') ? AMAZON_SECRET : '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';

            try {
                $s3Client = new Aws\S3\S3Client(array(
                    'region' => $region,
                    'version' => $version,
                    'credentials' => array(
                        'key' => $key,
                        'secret' => $secret
                    )
                ));
                $source = fopen($_FILES['todo_action_proof']['tmp_name'], 'rb');
                $uploader = new Aws\S3\ObjectUploader($s3Client, $bucket, $s3Key, $source);
                $s3UploadResult = $uploader->upload();
            } catch (Exception $e) {
                $response = array('success' => "0", 'error' => 'Failed to upload proof on S3');
                $this->response($this->json($response), 200);
            }

            if (!isset($s3UploadResult['@metadata']['statusCode']) || (string)$s3UploadResult['@metadata']['statusCode'] !== '200' || empty($s3UploadResult['ObjectURL'])) {
                $response = array('success' => "0", 'error' => 'Failed to upload proof on S3');
                $this->response($this->json($response), 200);
            }
            $todo_action_proof_name = $s3UploadResult['ObjectURL'];
        }

        try {
            $bookingIdInt = (int)$status_booking_id;
            $todoSourceDb = mysqli_real_escape_string($this->db, $todo_action_source);
            $todoProofDb  = mysqli_real_escape_string($this->db, $todo_action_proof_name);

            if ($is_action_to_be_taken === '1') {
                $insertSql = "INSERT INTO bus_booking_todo_data
                    (booking_id, todo_action_text, todo_action_taken_by, todo_action_taken_at, todo_action_complete_at, todo_action_source, todo_action_proof)
                    VALUES
                    ($bookingIdInt, '$action_to_be_needed_text_db', $admin_id, NOW(), '0000-00-00 00:00:00', '$todoSourceDb', '$todoProofDb')";
                if (!mysqli_query($this->db, $insertSql)) {
                    $response = array('success' => "0", 'error' => 'Unable to save todo action');
                    $this->response($this->json($response), 200);
                }
            } else {
                $todoActionIdInt = (ctype_digit($todo_action_id_raw) && (int)$todo_action_id_raw > 0) ? (int)$todo_action_id_raw : 0;
                if ($todoActionIdInt <= 0) {
                    $response = array('success' => "0", 'error' => 'Invalid todo action id');
                    $this->response($this->json($response), 200);
                }
                $completeSql = "UPDATE bus_booking_todo_data SET todo_action_complete_at=NOW() WHERE id=$todoActionIdInt AND booking_id=$bookingIdInt";
                mysqli_query($this->db, $completeSql);
            }

            $message = ($is_action_to_be_taken === '1') ? 'Booking action marked Todo successfully' : 'Booking action marked complete successfully';
            $response = array('success' => "1", 'error' => '', 'message' => $message);
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function requestHighPriceApprovalBus() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = intval($this->_request['booking_id']);
        $price_range = isset($this->_request['price_range']) ? trim($this->_request['price_range']) : '';
        $multicity_price_details = array();
        $multicity_booking_ids = array($booking_id);
        $multicity_price_by_booking_id = array();
        $multicity_route_by_booking_id = array();
        if (isset($this->_request['multicity_prices']) && trim((string)$this->_request['multicity_prices']) !== '') {
            $decoded_multicity_prices = json_decode((string)$this->_request['multicity_prices'], true);
            if (is_array($decoded_multicity_prices)) {
                foreach ($decoded_multicity_prices as $segment_price) {
                    if (!is_array($segment_price)) continue;
                    $segment_booking_id = isset($segment_price['booking_id']) ? (int)$segment_price['booking_id'] : 0;
                    $segment_from_city = isset($segment_price['fromCity']) ? trim((string)$segment_price['fromCity']) : '';
                    $segment_to_city = isset($segment_price['toCity']) ? trim((string)$segment_price['toCity']) : '';
                    $segment_price_numeric = $this->extractFirstNumericValueBus(isset($segment_price['travelModeFromPrice']) ? $segment_price['travelModeFromPrice'] : '');
                    if ($segment_booking_id <= 0 || $segment_from_city === '' || $segment_to_city === '' || $segment_price_numeric <= 0) continue;
                    $multicity_booking_ids[] = $segment_booking_id;
                    $multicity_price_by_booking_id[$segment_booking_id] = (string)$segment_price_numeric;
                    $multicity_route_by_booking_id[$segment_booking_id] = array('fromCity' => $segment_from_city, 'toCity' => $segment_to_city);
                    $multicity_price_details[] = array(
                        'travelModeFromPrice' => $segment_price_numeric,
                        'fromCity' => $segment_from_city,
                        'toCity' => $segment_to_city
                    );
                }
            }
        }
        $reason = isset($this->_request['reason_high_price_approval']) ? trim($this->_request['reason_high_price_approval']) : '';

        if ($booking_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Missing or invalid booking_id.')), 200);
            return;
        }
        if ($price_range === '') {
            $this->response($this->json(array('success' => "0", 'error' => 'Missing price_range.')), 200);
            return;
        }
        if ($reason === '') {
            $this->response($this->json(array('success' => "0", 'error' => 'Missing reason_high_price_approval.')), 200);
            return;
        }

        try {
            $sql = mysqli_query($this->db, "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`
                    FROM bus_bookings `b`
                    INNER JOIN users `u` ON b.user_id = u.id
                    INNER JOIN admins `a` ON b.admin_id = a.id
                    LEFT JOIN sms_sender_ids `ssi` ON a.sms_sender_id = ssi.id
                    WHERE b.id = '$booking_id' LIMIT 1");

            if (!$sql || mysqli_num_rows($sql) <= 0) {
                $this->sendErrorResponse("Error in fetching Bus Booking");
                return;
            }

            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $ref_no = $booking_details['reference_no'];

            $request_id = '';
            if (!empty($booking_details['external_booking_id'])) {
                $request_id = trim($booking_details['external_booking_id']);
            } elseif (!empty($booking_details['tr_no'])) {
                $request_id = trim($booking_details['tr_no']);
            } else {
                $request_id = trim($booking_details['reference_no']);
            }

            $price_numeric = $this->extractFirstNumericValueBus($price_range);
            if (!empty($multicity_price_details)) $price_numeric = 1;

            $budget_response = array();
            $is_budget_exceed = null;
            $budget_validation_summary = array();
            $budget_validation_messages = array();
            $budget_decision_by_route = array();
            $comment_with_price = "Price Range: " . $price_range . ($reason !== '' ? " | " . $reason : "");
            $comment_with_price = mysqli_escape_string($this->db, $comment_with_price);

            if ($request_id !== '' && $price_numeric > 0) {
                $from_city = isset($booking_details['pickup_city']) ? $booking_details['pickup_city'] : '';
                $to_city = isset($booking_details['drop_city']) ? $booking_details['drop_city'] : '';

                $budget_payload = array(
                    "tenantToken" => "ION",
                    "role" => "TRAVEL_VENDOR",
                    "requestId" => $request_id,
                    "busTravelpriceDetlist" => !empty($multicity_price_details) ? $multicity_price_details : array(
                        array(
                            "travelModeFromPrice" => $price_numeric,
                            "fromCity" => $from_city,
                            "toCity" => $to_city
                        )
                    )
                );

                $budget_api_url = '';
                if (defined('TCS_CROMA_BASE_URL') && trim(TCS_CROMA_BASE_URL) !== '') {
                    $budget_api_url = rtrim(trim(TCS_CROMA_BASE_URL), '/') . '/api/v1/checkBudgetException';
                }

                if ($budget_api_url === '') {
                    $budget_response = array(
                        "success" => false,
                        "status" => "ERROR",
                        "message" => "Croma budget API URL not configured",
                        "statuscode" => "500"
                    );
                } else {
                    $croma_tokens = $this->generateTcsCromaTokenBus();
                    if (!$croma_tokens['success']) {
                        $budget_response = array(
                            "success" => false,
                            "status" => "ERROR",
                            "message" => "Unable to generate Croma access tokens",
                            "statuscode" => "502",
                            "token_error" => $croma_tokens
                        );
                    } else {
                        $budget_response = $this->postJsonPayloadWithCromaTokensBus($budget_api_url, $budget_payload, $croma_tokens);
                    }
                }

                $this->saveCromaApiExchangeLogBus(
                    'checkBudgetExceptionBus',
                    $booking_id,
                    $ref_no,
                    $budget_api_url,
                    ($budget_api_url !== ''),
                    $budget_payload,
                    $budget_response,
                    array_values(array_unique(array_filter(array_map('intval', $multicity_booking_ids))))
                );

                $parsed_budget_flags = array();
                if (isset($budget_response['data']['validationList']) && is_array($budget_response['data']['validationList'])) {
                    foreach ($budget_response['data']['validationList'] as $validation_item) {
                        $validation_data = $validation_item;
                        if (isset($validation_item['validationList']) && is_array($validation_item['validationList'])) {
                            $validation_data = $validation_item['validationList'];
                        }
                        $raw_is_budget_exceed = isset($validation_data['isBudgetExceed']) ? $validation_data['isBudgetExceed'] : null;
                        $parsed_flag = null;
                        if (is_bool($raw_is_budget_exceed)) {
                            $parsed_flag = $raw_is_budget_exceed;
                        } elseif (is_numeric($raw_is_budget_exceed)) {
                            $parsed_flag = ((int)$raw_is_budget_exceed) === 1;
                        } elseif ($raw_is_budget_exceed !== null) {
                            $normalized_budget_flag = strtolower(trim((string)$raw_is_budget_exceed));
                            if (in_array($normalized_budget_flag, array('true', '1', 'yes', 'y'), true)) $parsed_flag = true;
                            elseif (in_array($normalized_budget_flag, array('false', '0', 'no', 'n', ''), true)) $parsed_flag = false;
                        }
                        if ($parsed_flag !== null) {
                            $parsed_budget_flags[] = $parsed_flag;
                            $validation_from_city = isset($validation_data['fromCity']) ? trim((string)$validation_data['fromCity']) : '';
                            $validation_to_city = isset($validation_data['toCity']) ? trim((string)$validation_data['toCity']) : '';
                            if ($validation_from_city !== '' && $validation_to_city !== '') {
                                $budget_decision_by_route[strtolower($validation_from_city) . '|' . strtolower($validation_to_city)] = $parsed_flag;
                            }
                            $validation_message = isset($validation_data['validationMsg']) ? (string)$validation_data['validationMsg'] : '';
                            if ($validation_message !== '') $budget_validation_messages[] = $validation_message;
                            $budget_validation_summary[] = array(
                                'fromCity' => $validation_from_city,
                                'toCity' => $validation_to_city,
                                'isBudgetExceed' => $parsed_flag,
                                'validationMsg' => $validation_message
                            );
                        }
                    }
                }
                if (!empty($parsed_budget_flags)) $is_budget_exceed = in_array(true, $parsed_budget_flags, true);

                $this->saveCromaApiExchangeLogBus(
                    'checkBudgetExceptionBusDecisionParsed',
                    $booking_id,
                    $ref_no,
                    $budget_api_url,
                    false,
                    array('validationList' => isset($budget_response['data']['validationList']) ? $budget_response['data']['validationList'] : array()),
                    array('is_budget_exceed' => $is_budget_exceed, 'validation_summary' => $budget_validation_summary),
                    array_values(array_unique(array_filter(array_map('intval', $multicity_booking_ids))))
                );

                if ($is_budget_exceed === null) {
                    $this->response($this->json(array(
                        'success' => "0",
                        'error' => 'Unable to determine budget decision from API response. Booking not moved to pending.',
                        'response' => array(
                            'booking_id' => $booking_id,
                            'request_id' => $request_id,
                            'emp_num' => "000000",
                            'price_numeric' => $price_numeric,
                            'budget_api_url' => $budget_api_url,
                            'budget_check' => $budget_response
                        )
                    )), 200);
                    return;
                }
            } else {
                $this->saveCromaApiExchangeLogBus(
                    'checkBudgetExceptionBusSkipped',
                    $booking_id,
                    $ref_no,
                    '',
                    false,
                    array(
                        'reason' => 'Missing preconditions',
                        'request_id' => $request_id,
                        'emp_num' => "000000",
                        'price_numeric' => $price_numeric,
                        'price_range' => $price_range
                    ),
                    array(
                        'success' => false,
                        'message' => 'Budget API skipped due to missing preconditions'
                    )
                );
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Budget API not called because required data is missing. Booking not moved to pending.',
                    'response' => array(
                        'booking_id' => $booking_id,
                        'request_id' => $request_id,
                        'emp_num' => "000000",
                        'price_numeric' => $price_numeric,
                        'price_range' => $price_range,
                        'budget_check' => array()
                    )
                )), 200);
                return;
            }

            $auto_approved_by = mysqli_escape_string($this->db, 'CHROMA Budget API Auto-Approval');
            $reason_esc = mysqli_escape_string($this->db, $reason);
            $price_range_esc = mysqli_escape_string($this->db, $price_range);
            $approval_key = md5(time() . $booking_id);
            $approval_booking_ids = array_values(array_unique(array_filter(array_map('intval', $multicity_booking_ids))));
            if (empty($approval_booking_ids)) $approval_booking_ids = array($booking_id);
            $approval_booking_ids_sql = implode(',', $approval_booking_ids);
            $reference_by_id = array();
            $approval_reference_nos = array();
            $approval_reference_sql = mysqli_query($this->db, "SELECT id, reference_no FROM bus_bookings WHERE id IN ($approval_booking_ids_sql)");
            if ($approval_reference_sql) {
                while ($approval_reference_row = mysqli_fetch_array($approval_reference_sql, MYSQLI_ASSOC)) {
                    $reference_by_id[(int)$approval_reference_row['id']] = $approval_reference_row['reference_no'];
                }
                foreach ($approval_booking_ids as $approval_booking_id) {
                    if (!empty($reference_by_id[$approval_booking_id])) $approval_reference_nos[] = $reference_by_id[$approval_booking_id];
                }
            }
            if (empty($approval_reference_nos)) $approval_reference_nos[] = $ref_no;

            $individual_price_assignment = "price_range = '$price_range_esc'";
            if (!empty($multicity_price_by_booking_id)) {
                $price_cases = array();
                foreach ($multicity_price_by_booking_id as $price_booking_id => $individual_price) {
                    $price_booking_id = (int)$price_booking_id;
                    $individual_price_esc = mysqli_escape_string($this->db, $individual_price);
                    $price_cases[] = "WHEN $price_booking_id THEN '$individual_price_esc'";
                }
                if (!empty($price_cases)) {
                    $individual_price_assignment = "price_range = CASE id " . implode(' ', $price_cases) . " ELSE price_range END";
                }
            }

            if (!empty($multicity_route_by_booking_id)) {
                $auto_approved_booking_ids = array();
                $pending_booking_ids = array();
                $missing_decision_routes = array();
                foreach ($multicity_route_by_booking_id as $decision_booking_id => $decision_route) {
                    $decision_from_city = trim((string)$decision_route['fromCity']);
                    $decision_to_city = trim((string)$decision_route['toCity']);
                    $decision_route_key = strtolower($decision_from_city) . '|' . strtolower($decision_to_city);
                    if (!array_key_exists($decision_route_key, $budget_decision_by_route)) {
                        $missing_decision_routes[] = $decision_from_city . ' to ' . $decision_to_city;
                    } elseif ($budget_decision_by_route[$decision_route_key] === true) {
                        $pending_booking_ids[] = (int)$decision_booking_id;
                    } else {
                        $auto_approved_booking_ids[] = (int)$decision_booking_id;
                    }
                }
                if (!empty($missing_decision_routes)) {
                    $this->response($this->json(array('success' => "0", 'error' => 'Budget decision missing for bus route(s): ' . implode(', ', array_unique($missing_decision_routes)))), 200);
                    return;
                }

                mysqli_begin_transaction($this->db);
                $multicity_update_ok = true;
                if (!empty($auto_approved_booking_ids)) {
                    $approved_ids_sql = implode(',', array_unique($auto_approved_booking_ids));
                    $approved_fields = array("taxivaxi_comment = '$comment_with_price'");
                    if ($this->hasTableColumnBus('bus_bookings', 'status_auth1')) $approved_fields[] = "status_auth1 = '1'";
                    if ($this->hasTableColumnBus('bus_bookings', 'status_auth_taxivaxi')) $approved_fields[] = "status_auth_taxivaxi = '0'";
                    if ($this->hasTableColumnBus('bus_bookings', 'approved_by')) $approved_fields[] = "approved_by = '$auto_approved_by'";
                    if ($this->hasTableColumnBus('bus_bookings', 'reason_high_price_approval')) $approved_fields[] = "reason_high_price_approval = '$reason_esc'";
                    if ($this->hasTableColumnBus('bus_bookings', 'price_range')) $approved_fields[] = $individual_price_assignment;
                    if ($this->hasTableColumnBus('bus_bookings', 'high_price_request_time')) $approved_fields[] = "high_price_request_time = NOW()";
                    if ($this->hasTableColumnBus('bus_bookings', 'auth_accept_time')) $approved_fields[] = "auth_accept_time = NOW()";
                    if ($this->hasTableColumnBus('bus_bookings', 'high_price_approval_time')) $approved_fields[] = "high_price_approval_time = NOW()";
                    $multicity_update_ok = (bool)mysqli_query($this->db, "UPDATE bus_bookings SET " . implode(', ', $approved_fields) . " WHERE id IN ($approved_ids_sql)");
                }
                if ($multicity_update_ok && !empty($pending_booking_ids)) {
                    $pending_ids_sql = implode(',', array_unique($pending_booking_ids));
                    $pending_fields = array("taxivaxi_comment = '$comment_with_price'");
                    if ($this->hasTableColumnBus('bus_bookings', 'status_auth1')) $pending_fields[] = "status_auth1 = '4'";
                    if ($this->hasTableColumnBus('bus_bookings', 'status_auth_taxivaxi')) $pending_fields[] = "status_auth_taxivaxi = '4'";
                    if ($this->hasTableColumnBus('bus_bookings', 'reason_high_price_approval')) $pending_fields[] = "reason_high_price_approval = '$reason_esc'";
                    if ($this->hasTableColumnBus('bus_bookings', 'price_range')) $pending_fields[] = $individual_price_assignment;
                    if ($this->hasTableColumnBus('bus_bookings', 'high_price_request_time')) $pending_fields[] = "high_price_request_time = NOW()";
                    if ($this->hasTableColumnBus('bus_bookings', 'auth_accept_time')) $pending_fields[] = "auth_accept_time = NULL";
                    if ($this->hasTableColumnBus('bus_bookings', 'high_price_approval_time')) $pending_fields[] = "high_price_approval_time = NULL";
                    if ($this->hasTableColumnBus('bus_bookings', 'approval_key')) $pending_fields[] = "approval_key = '$approval_key'";
                    $multicity_update_ok = (bool)mysqli_query($this->db, "UPDATE bus_bookings SET " . implode(', ', $pending_fields) . " WHERE id IN ($pending_ids_sql)");
                }
                if (!$multicity_update_ok) {
                    $db_error = mysqli_error($this->db);
                    mysqli_rollback($this->db);
                    $this->response($this->json(array('success' => "0", 'error' => 'Could not update bus approval statuses: ' . $db_error)), 200);
                    return;
                }
                mysqli_commit($this->db);

                $approved_reference_nos = array();
                foreach ($auto_approved_booking_ids as $approved_booking_id) if (!empty($reference_by_id[$approved_booking_id])) $approved_reference_nos[] = $reference_by_id[$approved_booking_id];
                $pending_reference_nos = array();
                foreach ($pending_booking_ids as $pending_booking_id) if (!empty($reference_by_id[$pending_booking_id])) $pending_reference_nos[] = $reference_by_id[$pending_booking_id];
                $message_parts = array();
                if (!empty($approved_reference_nos)) $message_parts[] = 'Auto-approved: ' . implode(', ', $approved_reference_nos);
                if (!empty($pending_reference_nos)) $message_parts[] = 'Pending for price approval: ' . implode(', ', $pending_reference_nos);

                $result = array(
                    'booking_id' => $booking_id,
                    'booking_ids' => array_values(array_unique(array_merge($auto_approved_booking_ids, $pending_booking_ids))),
                    'reference_nos' => $approval_reference_nos,
                    'auto_approved_booking_ids' => array_values(array_unique($auto_approved_booking_ids)),
                    'pending_booking_ids' => array_values(array_unique($pending_booking_ids)),
                    'message' => implode(' | ', $message_parts),
                    'budget_check' => $budget_response,
                    'budget_validation_summary' => $budget_validation_summary
                );
                $success = array('success' => "1", 'error' => "", 'response' => $result);
                $this->response($this->json($success), 200);
                return;
            }

            if ($is_budget_exceed === false) {
                $auto_update_fields = array(
                    "taxivaxi_comment = '$comment_with_price'"
                );
                if ($this->hasTableColumnBus('bus_bookings', 'status_auth1')) {
                    $auto_update_fields[] = "status_auth1 = '1'";
                }
                if ($this->hasTableColumnBus('bus_bookings', 'approved_by')) {
                    $auto_update_fields[] = "approved_by = '$auto_approved_by'";
                }
                if ($this->hasTableColumnBus('bus_bookings', 'reason_high_price_approval')) {
                    $auto_update_fields[] = "reason_high_price_approval = '$reason_esc'";
                }
                if ($this->hasTableColumnBus('bus_bookings', 'price_range')) {
                    $auto_update_fields[] = "price_range = '$price_range_esc'";
                }
                if ($this->hasTableColumnBus('bus_bookings', 'high_price_request_time')) {
                    $auto_update_fields[] = "high_price_request_time = NOW()";
                }
                if ($this->hasTableColumnBus('bus_bookings', 'auth_accept_time')) {
                    $auto_update_fields[] = "auth_accept_time = NOW()";
                }
                if ($this->hasTableColumnBus('bus_bookings', 'high_price_approval_time')) {
                    $auto_update_fields[] = "high_price_approval_time = NOW()";
                }
                $auto_update_query = "UPDATE bus_bookings SET " . implode(", ", $auto_update_fields) . " WHERE id = '$booking_id'";
                mysqli_query($this->db, $auto_update_query);

                $result = array(
                    'booking_id' => $booking_id,
                    'message' => "Price approval auto-approved successfully for Booking ID $ref_no.",
                    'budget_check' => $budget_response
                );
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
                return;
            }

            if ($is_budget_exceed !== true) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Invalid budget decision. Booking not moved to pending.',
                    'response' => array(
                        'booking_id' => $booking_id,
                        'budget_check' => $budget_response
                    )
                )), 200);
                return;
            }

            $pending_update_fields = array(
                "status_auth_taxivaxi = 4",
                "taxivaxi_comment = '$comment_with_price'"
            );
            if ($this->hasTableColumnBus('bus_bookings', 'status_auth1')) {
                $pending_update_fields[] = "status_auth1 = '4'";
            }
            if ($this->hasTableColumnBus('bus_bookings', 'reason_high_price_approval')) {
                $pending_update_fields[] = "reason_high_price_approval = '$reason_esc'";
            }
            if ($this->hasTableColumnBus('bus_bookings', 'price_range')) {
                $pending_update_fields[] = "price_range = '$price_range_esc'";
            }
            if ($this->hasTableColumnBus('bus_bookings', 'high_price_request_time')) {
                $pending_update_fields[] = "high_price_request_time = NOW()";
            }
            if ($this->hasTableColumnBus('bus_bookings', 'approval_key')) {
                $pending_update_fields[] = "approval_key = '$approval_key'";
            }
            $pending_update_query = "UPDATE bus_bookings SET " . implode(", ", $pending_update_fields) . " WHERE id = '$booking_id'";
            mysqli_query($this->db, $pending_update_query);

            $result = array(
                'booking_id' => $booking_id,
                'message' => "Price approval requested successfully for Booking ID $ref_no.",
                'budget_check' => $budget_response
            );
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
 
    private function extractFirstNumericValueBus($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return 0;
        }
        $normalized = str_replace(',', '', $value);
        if (preg_match('/(\d+(\.\d+)?)/', $normalized, $matches)) {
            return (float) $matches[1];
        }
        return 0;
    }

    private function formatCromaDateTimeBus($datetime_value) {
        $datetime_value = trim((string)$datetime_value);
        if ($datetime_value === '') {
            return '';
        }

        $timestamp = strtotime($datetime_value);
        if ($timestamp === false) {
            return $datetime_value;
        }

        return date('d-m-Y H:i', $timestamp);
    }

    private function postJsonPayloadWithCromaTokensBus($url, $payload, $tokens) {
        $raw_response = '';
        $http_code = 0;
        $error_message = '';

        if (!function_exists('curl_init')) {
            return array('success' => false, 'message' => 'cURL not available');
        }

        $oauth_access_token = $this->extractCromaAccessTokenFromValueBus(isset($tokens['oauth_access_token']) ? $tokens['oauth_access_token'] : '');
        $api_token = $this->extractCromaAccessTokenFromValueBus(isset($tokens['api_token']) ? $tokens['api_token'] : '');

        $separator = (strpos($url, '?') === false) ? '?' : '&';
        $url_with_token = $url . $separator . http_build_query(array(
            'access_token' => $api_token
        ));

        $ch = curl_init($url_with_token);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Type: application/json',
            'Authorization: Bearer ' . $oauth_access_token
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 45);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $raw_response = curl_exec($ch);
        if ($raw_response === false) {
            $error_message = curl_error($ch);
        }
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string) $raw_response, true);
        if (is_array($decoded)) {
            if (!isset($decoded['statusCode'])) {
                $decoded['statusCode'] = $http_code;
            }
            return $decoded;
        }

        return array(
            'success' => false,
            'status' => 'ERROR',
            'statuscode' => $http_code,
            'message' => $error_message !== '' ? $error_message : 'Invalid JSON response',
            'raw' => $raw_response
        );
    }

    private function generateTcsCromaTokenBus() {
        if (!function_exists('curl_init')) {
            return array('success' => false, 'error' => 'cURL not available');
        }

        $ch = curl_init(TCS_CROMA_OAUTH2_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Authorization: Basic ' . TCS_CROMA_BASIC_TOKEN,
            'Content-Type: application/x-www-form-urlencoded'
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
            'username' => TCS_CROMA_USERNAME,
            'password' => TCS_CROMA_PASSWORD,
            'grant_type' => 'password'
        )));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $raw1 = curl_exec($ch);
        $err1 = curl_error($ch);
        curl_close($ch);

        if ($raw1 === false) {
            return array('success' => false, 'error' => 'OAuth2 call failed: ' . $err1);
        }

        $oauth = json_decode((string)$raw1, true);
        if (!is_array($oauth) || empty($oauth['access_token'])) {
            return array('success' => false, 'error' => 'No access_token in OAuth2 response', 'raw' => $raw1);
        }

        $oauth_access_token = trim((string)$oauth['access_token']);
        $api_token_url = TCS_CROMA_APITOKEN_URL . '?' . http_build_query(array(
            'userName' => TCS_CROMA_APITOKEN_USERNAME,
            'password' => TCS_CROMA_APITOKEN_PASSWORD
        ));

        $ch2 = curl_init($api_token_url);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_HTTPHEADER, array(
            'Authorization: Bearer ' . $oauth_access_token
        ));
        curl_setopt($ch2, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYHOST, false);

        $raw2 = curl_exec($ch2);
        $err2 = curl_error($ch2);
        curl_close($ch2);

        if ($raw2 === false) {
            return array('success' => false, 'error' => 'API token call failed: ' . $err2);
        }

        $api_token = $this->extractCromaAccessTokenFromValueBus($raw2);
        if ($api_token === '') {
            return array('success' => false, 'error' => 'No api token in apitoken response', 'raw' => $raw2);
        }

        return array(
            'success' => true,
            'oauth_access_token' => $oauth_access_token,
            'api_token' => $api_token,
            'oauth_response' => $oauth,
            'api_token_response' => json_decode((string)$raw2, true),
            'api_token_raw' => $raw2
        );
    }

    private function extractCromaAccessTokenFromValueBus($raw_token) {
        if (is_array($raw_token)) {
            if (isset($raw_token['tokens']['access_token'])) { return trim((string)$raw_token['tokens']['access_token']); }
            if (isset($raw_token['access_token'])) { return trim((string)$raw_token['access_token']); }
            if (isset($raw_token['api_token'])) { return trim((string)$raw_token['api_token']); }
            if (isset($raw_token['token'])) { return trim((string)$raw_token['token']); }
            return '';
        }

        $token = trim((string)$raw_token);
        $decoded = json_decode($token, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $this->extractCromaAccessTokenFromValueBus($decoded);
        }

        return $token;
    }

    private function postJsonPayloadDirectBus($url, $payload) {
        $raw_response = '';
        $http_code = 0;
        $error_message = '';

        if (!function_exists('curl_init')) {
            return array('success' => false, 'message' => 'cURL not available');
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 45);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $raw_response = curl_exec($ch);
        if ($raw_response === false) {
            $error_message = curl_error($ch);
        }
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string) $raw_response, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        return array(
            'success' => false,
            'status' => 'ERROR',
            'statuscode' => $http_code,
            'message' => $error_message !== '' ? $error_message : 'Invalid JSON response',
            'raw' => $raw_response
        );
    }

    private function saveCromaApiExchangeLogBus($api_name, $booking_id, $reference_no, $url, $called, $request_payload, $response_payload, $booking_ids = array()) {
        $candidate_dirs = array(
            __DIR__ . '/logs',
            dirname(__DIR__) . '/logs',
            sys_get_temp_dir() . '/taxivaxi_logs'
        );

        $log_dir = '';
        foreach ($candidate_dirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            if (is_dir($dir) && is_writable($dir)) {
                $log_dir = $dir;
                break;
            }
        }

        if ($log_dir === '') {
            $log_dir = __DIR__;
        }

        $log_file = $log_dir . '/croma_bus_budget_exchange.log';
        $log_row = array(
            'logged_at' => date('Y-m-d H:i:s'),
            'api_name' => (string) $api_name,
            'booking_id' => (string) $booking_id,
            'reference_no' => (string) $reference_no,
            'url' => (string) $url,
            'called' => (bool) $called,
            'request' => $request_payload,
            'response' => $response_payload
        );
        if (!empty($booking_ids)) {
            $log_row['booking_ids'] = array_values(array_unique(array_map('intval', $booking_ids)));
        }

        @file_put_contents($log_file, json_encode($log_row) . PHP_EOL, FILE_APPEND);
        return $log_file;
    }

    private function hasTableColumnBus($table_name, $column_name) {
        $table_name = mysqli_escape_string($this->db, $table_name);
        $column_name = mysqli_escape_string($this->db, $column_name);
        $sql = mysqli_query($this->db, "SHOW COLUMNS FROM `$table_name` LIKE '$column_name'");
        return ($sql && mysqli_num_rows($sql) > 0);
    }
    
    private function identifybuscancelrequester($token_id)
    {
        $token_id = mysqli_real_escape_string($this->db, trim((string)$token_id));
        if ($token_id == '') {
            return false;
        }

        $sql_people = mysqli_query($this->db, "SELECT pat.people_id, p.people_name, p.user_id, p.admin_id from people_access_tokens `pat` inner join people `p` on p.id = pat.people_id where pat.access_token = '$token_id' LIMIT 1");
        if ($sql_people && mysqli_num_rows($sql_people) > 0) {
            $row = mysqli_fetch_array($sql_people, MYSQLI_ASSOC);
            return array('role' => 'employee', 'id' => intval($row['people_id']), 'name' => $row['people_name'], 'user_id' => intval($row['user_id']), 'admin_id' => intval($row['admin_id']));
        }

        $sql_spoc = mysqli_query($this->db, "SELECT uat.user_id, u.user_name, u.admin_id from users_access_tokens `uat` inner join users `u` on u.id = uat.user_id where uat.access_token = '$token_id' LIMIT 1");
        if ($sql_spoc && mysqli_num_rows($sql_spoc) > 0) {
            $row = mysqli_fetch_array($sql_spoc, MYSQLI_ASSOC);
            return array('role' => 'spoc', 'id' => intval($row['user_id']), 'name' => $row['user_name'], 'admin_id' => intval($row['admin_id']));
        }

        $sql_admin = mysqli_query($this->db, "SELECT al.id, al.name, al.admin_id from admins_access_tokens `aat` inner join admin_logins `al` on al.id = aat.admin_id where aat.access_token = '$token_id' LIMIT 1");
        if ($sql_admin && mysqli_num_rows($sql_admin) > 0) {
            $row = mysqli_fetch_array($sql_admin, MYSQLI_ASSOC);
            return array('role' => 'admin', 'id' => intval($row['id']), 'name' => $row['name'], 'admin_id' => intval($row['admin_id']));
        }

        $sql_taxivaxi = mysqli_query($this->db, "SELECT tat.taxivaxi_admin_id, ta.username from taxivaxi_admins_access_tokens `tat` inner join taxivaxi_admins `ta` on ta.id = tat.taxivaxi_admin_id where tat.access_token = '$token_id' LIMIT 1");
        if ($sql_taxivaxi && mysqli_num_rows($sql_taxivaxi) > 0) {
            $row = mysqli_fetch_array($sql_taxivaxi, MYSQLI_ASSOC);
            return array('role' => 'taxivaxi', 'id' => intval($row['taxivaxi_admin_id']), 'name' => $row['username'], 'admin_id' => 0);
        }

        return false;
    }

    private function canraisebuscancelrequest($booking, $requester)
    {
        if ($requester['role'] == 'taxivaxi') {
            return true;
        }
        if ($requester['role'] == 'employee') {
            return false;
        }
        if ($requester['role'] == 'spoc') {
            return intval($booking['user_id']) == intval($requester['id']) || intval($booking['admin_id']) == intval($requester['admin_id']);
        }
        if ($requester['role'] == 'admin') {
            return intval($booking['admin_id']) == intval($requester['admin_id']);
        }
        return false;
    }

    private function cancelbusbookingrequest()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $booking_id = isset($this->_request['booking_id']) ? intval($this->_request['booking_id']) : 0;
        $reason = isset($this->_request['reason']) ? trim($this->_request['reason']) : '';
        $reason_db = mysqli_real_escape_string($this->db, $reason);
        $assign_type = isset($this->_request['assign_type']) ? trim($this->_request['assign_type']) : '';
        $assign_team_id = isset($this->_request['assign_team_id']) ? trim($this->_request['assign_team_id']) : '';
        $assign_user_id = isset($this->_request['assign_user_id']) ? intval($this->_request['assign_user_id']) : 0;
        $assignment_remarks = isset($this->_request['assignment_remarks']) ? trim($this->_request['assignment_remarks']) : '';

        if ($booking_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid booking ID.')), 200);
        }

        $requester = $this->identifybuscancelrequester($token_id);
        if (!$requester) {
            $this->response($this->json(array('success' => "0", 'error' => 'Access Token Invalid')), 200);
        }

        $sql = mysqli_query($this->db, "SELECT b.*, a.corporate_name from bus_bookings `b` left join admins `a` on a.id = b.admin_id where b.is_deleted = 0 AND b.id = '$booking_id' LIMIT 1");
        if (!$sql || mysqli_num_rows($sql) == 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Booking not found.')), 200);
        }
        $booking = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        if (!$this->canraisebuscancelrequest($booking, $requester)) {
            $this->response($this->json(array('success' => "0", 'error' => 'You are not authorized to raise a cancellation request for this booking.')), 200);
        }

        if (isset($booking['is_cancelled']) && $booking['is_cancelled'] == '1') {
            $this->response($this->json(array('success' => "0", 'error' => 'Booking is already cancelled.')), 200);
        }

        $journey_datetime = '';
        if (!empty($booking['pickup_datetime_taxivaxi'])) {
            $journey_datetime = $booking['pickup_datetime_taxivaxi'];
        } elseif (!empty($booking['date_of_journey'])) {
            $journey_datetime = $booking['date_of_journey'];
        }
        if (!empty($journey_datetime) && strtotime($journey_datetime) !== false && (strtotime($journey_datetime) - time()) < 3600) {
            $this->response($this->json(array('success' => "0", 'error' => 'Cancellation request can be raised only before 1 hour from journey time')), 200);
        }

        $resolved = resolveCancelRequestAssignment($this->db, $assign_type, $assign_team_id, $assign_user_id, 'has_bus_booking_access', array('id' => 'bus', 'name' => 'Bus Team', 'email' => 'bus-train@cotrav.co'), 'Bus');
        if (empty($resolved['ok'])) {
            $this->response($this->json(array('success' => "0", 'error' => $resolved['error'])), 200);
        }
        $assignment = $resolved['assignment'];

        $request_created_at = date('Y-m-d H:i:s');
        $is_existing_request = false;
        $sql_dup = mysqli_query($this->db, "SELECT id, created_at from bus_cancel_requests where booking_id = '$booking_id' AND request_status IN ('REQUESTED','PROCESSING') LIMIT 1");
        if ($sql_dup && mysqli_num_rows($sql_dup) > 0) {
            $existing_request = mysqli_fetch_array($sql_dup, MYSQLI_ASSOC);
            $request_id = intval($existing_request['id']);
            $request_created_at = !empty($existing_request['created_at']) ? $existing_request['created_at'] : $request_created_at;
            $is_existing_request = true;
            mysqli_query($this->db, "UPDATE bus_cancel_requests SET reason = '$reason_db', updated_at = now() where id = '$request_id'");
        } else {
            $insert = mysqli_query($this->db, "INSERT INTO bus_cancel_requests (booking_id, requested_by, requested_by_role, request_status, reason, created_at, updated_at)
                    VALUES ('$booking_id', '".intval($requester['id'])."', '".$requester['role']."', 'REQUESTED', '$reason_db', now(), now())");
            if (!$insert) {
                if (mysqli_errno($this->db) == 1062) {
                    $this->response($this->json(array('success' => "0", 'error' => 'Cancellation request has already been raised for this booking.')), 200);
                }
                $this->response($this->json(array('success' => "0", 'error' => 'Database failure while raising cancellation request.')), 200);
            }
            $request_id = mysqli_insert_id($this->db);
        }

        $assign_result = applyCancelRequestAssignment(
            $this->db,
            'bus_cancel_requests',
            'bus',
            $request_id,
            $booking_id,
            $assignment,
            intval($requester['id']),
            isset($requester['name']) ? $requester['name'] : '',
            $requester['role'],
            $assignment_remarks
        );
        if (empty($assign_result['ok'])) {
            $this->response($this->json(array('success' => "0", 'error' => $assign_result['error'])), 200);
        }
        $assignment = $assign_result['assignment'];

        $sql_people = mysqli_query($this->db, "SELECT p.people_name, p.people_contact, p.people_email from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' order by pb.id LIMIT 1");
        $people = ($sql_people && mysqli_num_rows($sql_people) > 0) ? mysqli_fetch_array($sql_people, MYSQLI_ASSOC) : array();
        if (empty($people) && !empty($booking['people_id'])) {
            $people_id = intval($booking['people_id']);
            $sql_people = mysqli_query($this->db, "SELECT people_name, people_contact, people_email from people where id = '$people_id' LIMIT 1");
            $people = ($sql_people && mysqli_num_rows($sql_people) > 0) ? mysqli_fetch_array($sql_people, MYSQLI_ASSOC) : array();
        }

        $booking['cancel_request_time'] = $request_created_at;
        $email_content_details = $this->getEmailContentData(0, 'Bus-Train');
        $mail_body = busCancellationRequestToBusTeam($booking, $people, $requester, $reason, $request_id, $email_content_details);
        $mail_body = injectCancelRequestAssignmentIntoMailBody($mail_body, $assignment);
        $subject = "Bus Cancellation Request - Booking #".$booking['reference_no'];
        $bus_cancel_to = !empty($assignment['notify_email']) ? $assignment['notify_email'] : 'bus-train@cotrav.co';
        $from_name = isset($email_content_details['short_name']) && trim($email_content_details['short_name']) != '' ? $email_content_details['short_name'] : 'Cotrav';
        $from_email_id = isset($email_content_details['from_email_id']) && trim($email_content_details['from_email_id']) != '' ? $email_content_details['from_email_id'] : 'bus-train@cotrav.co';
        sendCotravCustomizeEmail($bus_cancel_to, $subject, $mail_body, $from_name, $from_email_id, "", "", "", 0);

        $whatsapp_sent_count = 0;
        $whatsapp_failed_count = 0;
        $journey_time = !empty($booking['pickup_datetime_taxivaxi']) ? date('d M Y | H:i', strtotime($booking['pickup_datetime_taxivaxi'])) : (!empty($booking['date_of_journey']) ? date('d M Y | H:i', strtotime($booking['date_of_journey'])) : 'NA');
        $bus_type = isset($booking['bus_type_allocated']) && trim($booking['bus_type_allocated']) != '' ? $booking['bus_type_allocated'] : (isset($booking['bus_type_priority_1']) ? $booking['bus_type_priority_1'] : 'NA');
        $whatsapp_data = array(
            isset($requester['name']) && trim($requester['name']) != '' ? $requester['name'] : 'Team',
            date('d M Y | H:i', strtotime($request_created_at)),
            $reason != '' ? $reason : 'NA',
            isset($booking['reference_no']) ? $booking['reference_no'] : $booking_id,
            isset($booking['corporate_name']) && trim($booking['corporate_name']) != '' ? $booking['corporate_name'] : 'NA',
            isset($people['people_name']) && trim($people['people_name']) != '' ? $people['people_name'] : 'NA',
            isset($booking['pickup_city']) ? $booking['pickup_city'] : 'NA',
            isset($booking['drop_city']) ? $booking['drop_city'] : 'NA',
            $journey_time,
            isset($booking['preferred_bus']) && trim($booking['preferred_bus']) != '' ? $booking['preferred_bus'] : 'NA',
            $bus_type,
            isset($booking['no_of_seats']) && trim($booking['no_of_seats']) != '' ? $booking['no_of_seats'] : 'NA'
        );
        $bus_whatsapp_number_sources = array();
        // Production: uncomment this block to send WhatsApp to all bus team members.
        // $sql_bus_team = mysqli_query($this->db, "SELECT contact_no from taxivaxi_admins where has_bus_booking_access = '1' AND contact_no IS NOT NULL AND contact_no != ''");
        // if ($sql_bus_team) {
        //     while ($bus_team = mysqli_fetch_array($sql_bus_team, MYSQLI_ASSOC)) {
        //         $bus_whatsapp_number_sources[] = $bus_team['contact_no'];
        //     }
        // }

        // Testing: comment this line when production bus team block is enabled.
        $bus_whatsapp_number_sources = array('8999463315');
        foreach ($bus_whatsapp_number_sources as $contact_no) {
            $contact_no = preg_replace('/\D+/', '', $contact_no);
            if ($contact_no == '') {
                continue;
            }
            if (strlen($contact_no) == 10) {
                $contact_no = '91'.$contact_no;
            }
            $whatsapp_response = sendCheerioWhatsTXIVXIappMessageWithoutHeader($contact_no, 'bus_cancellation_request', $whatsapp_data);
            if (is_array($whatsapp_response) && !(isset($whatsapp_response['success']) && (string)$whatsapp_response['success'] === '0') && empty($whatsapp_response['error'])) {
                $whatsapp_sent_count++;
            } else {
                $whatsapp_failed_count++;
                error_log("Bus cancellation WhatsApp failed booking_id=$booking_id request_id=$request_id contact=$contact_no response=".json_encode($whatsapp_response));
            }
        }

        $message = $is_existing_request ? 'Cancellation request already exists. Assignment updated and email notification sent successfully.' : 'Cancellation request raised, assigned and email notification sent successfully.';
        $result = array(
            'access_token' => $token_id,
            'booking_id' => $booking_id,
            'request_id' => $request_id,
            'request_status' => 'REQUESTED',
            'message' => $message,
            'whatsapp_sent_count' => $whatsapp_sent_count,
            'whatsapp_failed_count' => $whatsapp_failed_count,
            'assignment' => buildCancelRequestAssignmentResponse($assignment),
        );
        $this->response($this->json(array('success' => "1", "error" => "", "response" => $result)), 200);
    }

    private function closeBusCancellationRequest()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $request_id = isset($this->_request['request_id']) ? intval($this->_request['request_id']) : 0;
        $close_reason = isset($this->_request['close_reason']) ? trim((string)$this->_request['close_reason']) : '';

        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        if ($request_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid request ID.')), 200);
        }
        if ($close_reason === '') {
            $this->response($this->json(array('success' => "0", 'error' => 'Please enter close reason.')), 200);
        }

        $close_reason_db = mysqli_real_escape_string($this->db, $close_reason);

        $sql = mysqli_query($this->db, "UPDATE bus_cancel_requests
                SET request_status = 'CLOSED', close_reason = '$close_reason_db', closed_by = '".intval($auth_id)."', closed_by_role = 'taxivaxi', closed_at = now(), updated_at = now()
                WHERE id = '$request_id' AND request_status IN ('REQUESTED','PROCESSING')");
        if (!$sql) {
            $this->response($this->json(array('success' => "0", 'error' => 'Database failure while closing cancellation request.')), 200);
        }
        if (mysqli_affected_rows($this->db) <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Cancellation request is already closed or not found.')), 200);
        }

        $result = array('access_token' => $token_id, 'request_id' => $request_id, 'request_status' => 'CLOSED', 'message' => 'Cancellation request closed successfully.');
        $this->response($this->json(array('success' => "1", "error" => "", "response" => $result)), 200);
    }

    private function getbuscancellationrequests()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $page_no = isset($this->_request['page_no']) ? intval($this->_request['page_no']) : 1;
        if ($page_no <= 0) {
            $page_no = 1;
        }
        $limit_from = ($page_no - 1) * 10;
        $next_limit_from = $page_no * 10;
        $has_more_bookings = '0';

        $where = " WHERE b.is_deleted = 0
                AND IFNULL(b.is_cancelled, 0) != 1
                AND IFNULL(b.status_spoc, '') != '2'
                AND IFNULL(b.status_employee, '') != '2'
                AND IFNULL(b.status_auth1, '') != '2'
                AND IFNULL(b.status_auth2, '') != '2'
                AND IFNULL(b.status_auth_taxivaxi, '') != '2' ";
        if (!empty($this->_request['booking_id'])) {
            $booking_id = mysqli_real_escape_string($this->db, trim($this->_request['booking_id']));
            $where .= " AND (b.id = '$booking_id' OR b.reference_no LIKE '%$booking_id%') ";
        }
        if (!empty($this->_request['request_status'])) {
            $request_status = mysqli_real_escape_string($this->db, trim($this->_request['request_status']));
            $where .= " AND bcr.request_status = '$request_status' ";
        } else {
            $where .= " AND bcr.request_status IN ('REQUESTED','PROCESSING') ";
        }
        if (!empty($this->_request['date_from'])) {
            $date_from = mysqli_real_escape_string($this->db, trim($this->_request['date_from']));
            $where .= " AND bcr.created_at >= '$date_from 00:00:00' ";
        }
        if (!empty($this->_request['date_to'])) {
            $date_to = mysqli_real_escape_string($this->db, trim($this->_request['date_to']));
            $where .= " AND bcr.created_at <= '$date_to 23:59:59' ";
        }

        $base_query = "SELECT bcr.id `request_id`, bcr.booking_id, bcr.request_status, bcr.reason, bcr.close_reason, bcr.closed_by, bcr.closed_by_role, bcr.closed_at, bcr.created_at `requested_at`, bcr.requested_by, bcr.requested_by_role,
                    bcr.assign_type, bcr.assign_team_id, bcr.assign_user_id, bcr.assigned_by, bcr.assigned_at, bcr.assignment_remarks,
                    ta_assign.username `assign_user_name`, ta_assign.email `assign_user_email`,
                    ta_assigned_by.username `assigned_by_name`,
                    b.reference_no, b.booking_datetime, b.assessment_code, b.reason_of_booking, b.pickup_city, b.drop_city, b.date_of_journey, b.pickup_datetime_taxivaxi,
                    b.time_range, b.preferred_bus, b.operator_name, b.pnr_number, b.ticket_number, b.bus_type_priority_1, b.bus_type_allocated, b.boarding_point, b.boarding_point_taxivaxi, b.no_of_seats,
                    a.corporate_name, u.user_name `spoc_name`, u.user_contact `spoc_contact`,
                    COALESCE(p.people_name, p_primary.people_name) `passenger_name`,
                    (SELECT GROUP_CONCAT(DISTINCT CONCAT(p2.people_name, ' (', p2.people_contact, ')') ORDER BY p2.people_name SEPARATOR '<br>') from people_bus_bookings `pbb2` inner join people `p2` on p2.id = pbb2.people_id where pbb2.booking_id = bcr.booking_id) `passenger_details`,
                    CASE
                        WHEN bcr.requested_by_role = 'employee' THEN rp.people_name
                        WHEN bcr.requested_by_role = 'spoc' THEN ru.user_name
                        WHEN bcr.requested_by_role = 'taxivaxi' THEN ta.username
                        ELSE al.name
                    END `requested_by_name`
                from bus_cancel_requests `bcr`
                left join bus_bookings `b` on b.id = bcr.booking_id
                left join admins `a` on a.id = b.admin_id
                left join users `u` on u.id = b.user_id
                left join people_bus_bookings `pbb` on pbb.booking_id = bcr.booking_id AND pbb.id = (SELECT pbb3.id from people_bus_bookings `pbb3` where pbb3.booking_id = bcr.booking_id order by pbb3.id LIMIT 1)
                left join people `p` on p.id = pbb.people_id
                left join people `p_primary` on p_primary.id = b.people_id
                left join people `rp` on rp.id = bcr.requested_by AND bcr.requested_by_role = 'employee'
                left join users `ru` on ru.id = bcr.requested_by AND bcr.requested_by_role = 'spoc'
                left join admin_logins `al` on al.id = bcr.requested_by AND bcr.requested_by_role = 'admin'
                left join taxivaxi_admins `ta` on ta.id = bcr.requested_by AND bcr.requested_by_role = 'taxivaxi'
                left join taxivaxi_admins `ta_assign` on ta_assign.id = bcr.assign_user_id
                left join taxivaxi_admins `ta_assigned_by` on ta_assigned_by.id = bcr.assigned_by
                $where";

        $sql2 = mysqli_query($this->db, $base_query . " ORDER BY bcr.created_at DESC LIMIT $next_limit_from,10");
        if ($sql2 && mysqli_num_rows($sql2) > 0) {
            $has_more_bookings = '1';
        }

        $sql = mysqli_query($this->db, $base_query . " ORDER BY bcr.created_at DESC LIMIT $limit_from,10");
        if (!$sql) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }
        if ($sql && mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt['requested_by_role_label'] = ucfirst($rlt['requested_by_role']);
                $rlt['assignment_summary'] = formatCancelRequestAssignmentSummary($rlt);
                $rlt['assignment_history'] = getCancelRequestAssignmentHistory($this->db, 'bus', intval($rlt['request_id']));
                $result[] = $rlt;
            }
            $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'CancellationRequests' => $result);
            $this->response($this->json(array('success' => "1", "error" => "", "response" => $result)), 200);
        }

        $this->response($this->json(array('success' => "0", 'error' => 'No Result Found')), 200);
    }


    private function assignBusCancellationRequest()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $request_id = isset($this->_request['request_id']) ? intval($this->_request['request_id']) : 0;
        $assign_type = isset($this->_request['assign_type']) ? trim($this->_request['assign_type']) : '';
        $assign_team_id = isset($this->_request['assign_team_id']) ? trim($this->_request['assign_team_id']) : '';
        $assign_user_id = isset($this->_request['assign_user_id']) ? intval($this->_request['assign_user_id']) : 0;
        $assignment_remarks = isset($this->_request['assignment_remarks']) ? trim($this->_request['assignment_remarks']) : '';

        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        if ($request_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid request ID.')), 200);
        }

        $sql = mysqli_query($this->db, "SELECT bcr.*, b.reference_no, b.pickup_datetime_taxivaxi, b.date_of_journey, a.corporate_name
                FROM bus_cancel_requests `bcr`
                LEFT JOIN bus_bookings `b` ON b.id = bcr.booking_id
                LEFT JOIN admins `a` ON a.id = b.admin_id
                WHERE bcr.id = '$request_id' AND bcr.request_status IN ('REQUESTED','PROCESSING')
                LIMIT 1");
        if (!$sql || mysqli_num_rows($sql) == 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Open cancellation request not found.')), 200);
        }
        $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $resolved = resolveCancelRequestAssignment($this->db, $assign_type, $assign_team_id, $assign_user_id, 'has_bus_booking_access', array('id' => 'bus', 'name' => 'Bus Team', 'email' => 'bus-train@cotrav.co'), 'Bus');
        if (empty($resolved['ok'])) {
            $this->response($this->json(array('success' => "0", 'error' => $resolved['error'])), 200);
        }

        $sql_agent = mysqli_query($this->db, "SELECT username FROM taxivaxi_admins WHERE id = '".intval($auth_id)."' LIMIT 1");
        $agent_row = ($sql_agent && mysqli_num_rows($sql_agent) > 0) ? mysqli_fetch_array($sql_agent, MYSQLI_ASSOC) : array();
        $assigned_by_name = !empty($agent_row['username']) ? $agent_row['username'] : ('Taxivaxi #'.$auth_id);

        $assign_result = applyCancelRequestAssignment(
            $this->db,
            'bus_cancel_requests',
            'bus',
            $request_id,
            intval($row['booking_id']),
            $resolved['assignment'],
            intval($auth_id),
            $assigned_by_name,
            'taxivaxi',
            $assignment_remarks
        );
        if (empty($assign_result['ok'])) {
            $this->response($this->json(array('success' => "0", 'error' => $assign_result['error'])), 200);
        }
        $assignment = $assign_result['assignment'];

        $email_content_details = $this->getEmailContentData(0, 'Bus-Train');
        $people = array();
        $requester = array('name' => $assigned_by_name, 'role' => 'taxivaxi');
        $booking = $row;
        $booking['cancel_request_time'] = date('Y-m-d H:i:s');
        $mail_body = busCancellationRequestToBusTeam($booking, $people, $requester, isset($row['reason']) ? $row['reason'] : '', $request_id, $email_content_details);
        $mail_body = injectCancelRequestAssignmentIntoMailBody($mail_body, $assignment);
        $subject = "Bus Cancellation Request Reassigned - Booking #".(isset($row['reference_no']) ? $row['reference_no'] : $row['booking_id']);
        $to = !empty($assignment['notify_email']) ? $assignment['notify_email'] : 'bus-train@cotrav.co';
        $from_name = isset($email_content_details['short_name']) && trim($email_content_details['short_name']) != '' ? $email_content_details['short_name'] : 'Cotrav';
        $from_email_id = isset($email_content_details['from_email_id']) && trim($email_content_details['from_email_id']) != '' ? $email_content_details['from_email_id'] : 'bus-train@cotrav.co';
        sendCotravCustomizeEmail($to, $subject, $mail_body, $from_name, $from_email_id, "", "", "", 0);

        $result = array(
            'access_token' => $token_id,
            'request_id' => $request_id,
            'booking_id' => intval($row['booking_id']),
            'message' => 'Cancellation request assigned successfully.',
            'assignment' => buildCancelRequestAssignmentResponse($assignment),
            'assignment_history' => getCancelRequestAssignmentHistory($this->db, 'bus', $request_id),
        );
        $this->response($this->json(array('success' => "1", "error" => "", "response" => $result)), 200);
    }

    private function getBusCancelRequestAssignmentOptions()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $this->checkTaxivaxiAdmin($token_id);
        $options = getCancelRequestAssignmentOptions($this->db, 'has_bus_booking_access', array('id' => 'bus', 'name' => 'Bus Team', 'email' => 'bus-train@cotrav.co'));
        if (empty($options['ok'])) {
            $this->response($this->json(array('success' => "0", 'error' => $options['error'])), 200);
        }
        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array(
                'access_token' => $token_id,
                'teams' => $options['teams'],
                'agents' => $options['agents'],
            ),
        )), 200);
    }

    private function getBusCancelRequestAssignmentHistory()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $request_id = isset($this->_request['request_id']) ? intval($this->_request['request_id']) : 0;
        $this->checkTaxivaxiAdmin($token_id);
        if ($request_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid request ID.')), 200);
        }
        $history = getCancelRequestAssignmentHistory($this->db, 'bus', $request_id);
        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array(
                'access_token' => $token_id,
                'request_id' => $request_id,
                'AssignmentHistory' => $history,
            ),
        )), 200);
    }
    
    private function isBusReassignApprover($admin_id)
    {
        $admin_id = (int)$admin_id;
        $sql = mysqli_query($this->db, "SELECT is_super_admin FROM taxivaxi_admins WHERE id = '$admin_id' LIMIT 1");
        if ($sql && mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            return ((int)$row['is_super_admin'] === 1);
        }

        return false;
    }

    private function hasApprovedBusReassignRequest($booking_id, $admin_id)
    {
        $booking_id = (int)$booking_id;
        $admin_id = (int)$admin_id;
        $sql = mysqli_query($this->db, "SELECT brr.id, brr.approved_at, b.last_assign_time, b.taxivaxi_assign_time
            FROM bus_reassign_requests `brr`
            LEFT JOIN bus_bookings `b` ON b.id = brr.booking_id
            WHERE brr.booking_id = '$booking_id'
              AND brr.requested_by = '$admin_id'
              AND brr.request_status = 'APPROVED'
              AND brr.used_at IS NULL
            ORDER BY brr.id DESC LIMIT 1");
        if (!$sql || mysqli_num_rows($sql) == 0) {
            return false;
        }

        $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $last_assign_time = (!empty($row['last_assign_time']) && $row['last_assign_time'] !== '0000-00-00 00:00:00') ? $row['last_assign_time'] : (isset($row['taxivaxi_assign_time']) ? $row['taxivaxi_assign_time'] : '');
        return empty($last_assign_time) || $last_assign_time === '0000-00-00 00:00:00' || (!empty($row['approved_at']) && strtotime($row['approved_at']) >= strtotime($last_assign_time));
    }

    private function markBusReassignRequestUsed($booking_id, $admin_id)
    {
        $booking_id = (int)$booking_id;
        $admin_id = (int)$admin_id;
        mysqli_query($this->db, "UPDATE bus_reassign_requests
            SET used_at = now(), updated_at = now()
            WHERE booking_id = '$booking_id'
              AND requested_by = '$admin_id'
              AND request_status = 'APPROVED'
              AND used_at IS NULL
            ORDER BY id DESC LIMIT 1");
    }

    private function createBusReassignRequest()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = isset($this->_request['booking_id']) ? (int)$this->_request['booking_id'] : 0;
        $reason = isset($this->_request['reason']) ? trim((string)$this->_request['reason']) : '';

        if ($booking_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid booking ID.')), 200);
        }
        if ($reason === '') {
            $this->response($this->json(array('success' => "0", 'error' => 'Please enter reassign reason.')), 200);
        }
        if ($this->isBusReassignApprover($auth_id)) {
            $this->response($this->json(array('success' => "0", 'error' => 'Approver can reassign booking directly.')), 200);
        }

        $booking_sql = mysqli_query($this->db, "SELECT id, reference_no, status_auth_taxivaxi FROM bus_bookings WHERE id = '$booking_id' AND is_deleted = 0 LIMIT 1");
        if (!$booking_sql || mysqli_num_rows($booking_sql) == 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Bus booking not found.')), 200);
        }
        $booking = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);
        if ($booking['status_auth_taxivaxi'] != '3') {
            $this->response($this->json(array('success' => "0", 'error' => 'Reassign request can be raised only for assigned bus booking.')), 200);
        }

        $existing_sql = mysqli_query($this->db, "SELECT brr.id, brr.request_status, brr.approved_at, b.last_assign_time, b.taxivaxi_assign_time
            FROM bus_reassign_requests `brr`
            LEFT JOIN bus_bookings `b` ON b.id = brr.booking_id
            WHERE brr.booking_id = '$booking_id'
              AND brr.requested_by = '".(int)$auth_id."'
              AND brr.request_status IN ('PENDING','APPROVED')
              AND brr.used_at IS NULL
            ORDER BY brr.id DESC LIMIT 1");
        if ($existing_sql && mysqli_num_rows($existing_sql) > 0) {
            $existing = mysqli_fetch_array($existing_sql, MYSQLI_ASSOC);
            $last_assign_time = (!empty($existing['last_assign_time']) && $existing['last_assign_time'] !== '0000-00-00 00:00:00') ? $existing['last_assign_time'] : (isset($existing['taxivaxi_assign_time']) ? $existing['taxivaxi_assign_time'] : '');
            $is_existing_approved_still_valid = empty($last_assign_time) || $last_assign_time === '0000-00-00 00:00:00' || (!empty($existing['approved_at']) && strtotime($existing['approved_at']) >= strtotime($last_assign_time));
            if ($existing['request_status'] === 'PENDING' || $is_existing_approved_still_valid) {
                $message = ($existing['request_status'] === 'APPROVED') ? 'Reassign request already approved. Assign button is enabled for you.' : 'Reassign request already pending for approval.';
                $this->response($this->json(array(
                    'success' => "1",
                    'error' => "",
                    'response' => array('request_id' => $existing['id'], 'request_status' => $existing['request_status'], 'message' => $message)
                )), 200);
            }
        }

        $reason_db = mysqli_real_escape_string($this->db, $reason);
        $insert = mysqli_query($this->db, "INSERT INTO bus_reassign_requests
            (booking_id, requested_by, requested_to, reason, request_status, created_at, updated_at)
            VALUES ('$booking_id', '".(int)$auth_id."', 103, '$reason_db', 'PENDING', now(), now())");
        if (!$insert) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

        $request_id = mysqli_insert_id($this->db);
        $tracking_status = mysqli_real_escape_string($this->db, "Reassign approval requested: ".$reason);
        mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$tracking_status','$booking_id','".(int)$auth_id."',NOW())");

        $requester_name = 'Taxivaxi #'.(int)$auth_id;
        $requester_email = '';
        $requester_sql = mysqli_query($this->db, "SELECT username, email FROM taxivaxi_admins WHERE id = '".(int)$auth_id."' LIMIT 1");
        if ($requester_sql && mysqli_num_rows($requester_sql) > 0) {
            $requester = mysqli_fetch_array($requester_sql, MYSQLI_ASSOC);
            if (!empty($requester['username'])) {
                $requester_name = $requester['username'];
            }
            if (!empty($requester['email'])) {
                $requester_email = trim((string)$requester['email']);
            }
        }

        $approver_email = 'parmod.yadav@cotrav.co,kaushik.gupta@cotrav.co';

        $booking_details_sql = mysqli_query($this->db, "SELECT b.reference_no, b.booking_datetime, b.pickup_city, b.drop_city, b.date_of_journey,
                b.pickup_datetime_taxivaxi, b.boarding_point, b.boarding_point_taxivaxi, b.operator_name, b.bus_type_allocated,
                b.bus_type_priority_1, b.no_of_seats, a.corporate_name, u.user_name `spoc_name`, u.user_contact `spoc_contact`,
                GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR '<br>') `passenger_details`
            FROM bus_bookings `b`
            LEFT JOIN admins `a` ON a.id = b.admin_id
            LEFT JOIN users `u` ON u.id = b.user_id
            LEFT JOIN people_bus_bookings `pbb` ON pbb.booking_id = b.id
            LEFT JOIN people `p` ON p.id = pbb.people_id
            WHERE b.id = '$booking_id'
            GROUP BY b.id
            LIMIT 1");
        if ($booking_details_sql && mysqli_num_rows($booking_details_sql) > 0) {
            $booking = mysqli_fetch_array($booking_details_sql, MYSQLI_ASSOC);
        }

        try {
            $email_content_details = $this->getEmailContentData(0, 'Bus-Train');
            $mail_body = busReassignRequestToApprover($booking, array('name' => $requester_name), $reason, $request_id, $email_content_details);
            $subject = (isset($booking['reference_no']) ? $booking['reference_no'] : $booking_id).' | Bus Reassign Approval Request';
            $cc_email = 'vinod@cotrav.co';
            if ($requester_email !== '') {
                $cc_email .= ','.$requester_email;
            }
            $this->sendAsyncEmail("sendCotravCustomizeEmail", 'sonali.magar@cotrav.co', $subject, $mail_body, 'Cotrav', 'info@cotrav.co', '', "", "");
            $email_log = mysqli_real_escape_string($this->db, "Reassign request email queued to ".$approver_email.($requester_email !== '' ? " with CC ".$requester_email : ""));
            mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$email_log','$booking_id','".(int)$auth_id."',NOW())");
        } catch (\Throwable $e) {
            $email_error = mysqli_real_escape_string($this->db, "Reassign request email failed: ".$e->getMessage());
            mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$email_error','$booking_id','".(int)$auth_id."',NOW())");
        } catch (Exception $e) {
            $email_error = mysqli_real_escape_string($this->db, "Reassign request email failed: ".$e->getMessage());
            mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$email_error','$booking_id','".(int)$auth_id."',NOW())");
        }

        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array(
                'request_id' => $request_id,
                'request_status' => 'PENDING',
                'message' => 'Bus reassign request sent for approval.'
            )
        )), 200);
    }

    private function approveBusReassignRequest()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $request_id = isset($this->_request['request_id']) ? (int)$this->_request['request_id'] : 0;
        $action_type = isset($this->_request['action_type']) ? strtolower(trim((string)$this->_request['action_type'])) : 'approve';

        if (!$this->isBusReassignApprover($auth_id)) {
            $this->response($this->json(array('success' => "0", 'error' => 'Only super admin/HOD can approve bus reassign request.')), 200);
        }
        if ($request_id <= 0 || !in_array($action_type, array('approve', 'reject'))) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid reassign request.')), 200);
        }

        $sql = mysqli_query($this->db, "SELECT * FROM bus_reassign_requests WHERE id = '$request_id' AND request_status = 'PENDING' LIMIT 1");
        if (!$sql || mysqli_num_rows($sql) == 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Pending reassign request not found.')), 200);
        }
        $request = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $new_status = ($action_type === 'approve') ? 'APPROVED' : 'REJECTED';

        $updated = mysqli_query($this->db, "UPDATE bus_reassign_requests
            SET request_status = '$new_status', approved_by = '".(int)$auth_id."', approved_at = now(), updated_at = now()
            WHERE id = '$request_id'");
        if (!$updated) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

        $tracking_message = ($action_type === 'approve') ? 'Reassign request approved.' : 'Reassign request rejected.';
        $tracking_status = mysqli_real_escape_string($this->db, $tracking_message);
        mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$tracking_status','".(int)$request['booking_id']."','".(int)$auth_id."',NOW())");

        $message = ($action_type === 'approve') ? 'Reassign request approved. Assign button is enabled for requested user.' : 'Reassign request rejected.';
        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array('request_id' => $request_id, 'request_status' => $new_status, 'message' => $message)
        )), 200);
    }

    private function getBusReassignRequests()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        if (!$this->isBusReassignApprover($auth_id)) {
            $this->response($this->json(array('success' => "0", 'error' => 'Only super admin can view bus reassign requests.')), 200);
        }

        $page_no = isset($this->_request['page_no']) ? (int)$this->_request['page_no'] : 1;
        if ($page_no <= 0) {
            $page_no = 1;
        }
        $limit_from = ($page_no - 1) * 20;
        $next_limit_from = $page_no * 20;
        $has_more_bookings = '0';

        $where = " WHERE 1=1 ";
        if (!empty($this->_request['booking_id'])) {
            $booking_id = mysqli_real_escape_string($this->db, trim((string)$this->_request['booking_id']));
            $where .= " AND (b.id = '$booking_id' OR b.reference_no LIKE '%$booking_id%') ";
        }
        if (isset($this->_request['request_status']) && trim((string)$this->_request['request_status']) !== '') {
            $request_status = mysqli_real_escape_string($this->db, strtoupper(trim((string)$this->_request['request_status'])));
            $where .= " AND brr.request_status = '$request_status' ";
        } else {
            $where .= " AND brr.request_status = 'PENDING' ";
        }
        if (!empty($this->_request['date_from'])) {
            $date_from = mysqli_real_escape_string($this->db, trim((string)$this->_request['date_from']));
            $where .= " AND brr.created_at >= '$date_from 00:00:00' ";
        }
        if (!empty($this->_request['date_to'])) {
            $date_to = mysqli_real_escape_string($this->db, trim((string)$this->_request['date_to']));
            $where .= " AND brr.created_at <= '$date_to 23:59:59' ";
        }

        $base_query = "SELECT brr.id `request_id`, brr.booking_id, brr.reason, brr.request_status, brr.created_at `requested_at`,
                    brr.requested_by, brr.requested_to, brr.approved_by, brr.approved_at, brr.used_at,
                    requester.username `requested_by_name`, requester.email `requested_by_email`,
                    approver.username `approved_by_name`,
                    b.reference_no, b.booking_datetime, b.assessment_code, b.reason_of_booking, b.pickup_city, b.drop_city,
                    b.boarding_point, b.boarding_point_taxivaxi, b.date_of_journey, b.pickup_datetime_taxivaxi, b.operator_name,
                    b.bus_type_allocated, b.bus_type_priority_1, b.no_of_seats, b.status_auth_taxivaxi,
                    i.status `invoice_status`,
                    a.corporate_name, u.user_name `spoc_name`, u.user_contact `spoc_contact`,
                    GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR '<br>') `passenger_details`
                FROM bus_reassign_requests `brr`
                LEFT JOIN bus_bookings `b` ON b.id = brr.booking_id
                LEFT JOIN bus_invoice `i` ON i.booking_id = b.id
                LEFT JOIN admins `a` ON a.id = b.admin_id
                LEFT JOIN users `u` ON u.id = b.user_id
                LEFT JOIN people_bus_bookings `pbb` ON pbb.booking_id = brr.booking_id
                LEFT JOIN people `p` ON p.id = pbb.people_id
                LEFT JOIN taxivaxi_admins `requester` ON requester.id = brr.requested_by
                LEFT JOIN taxivaxi_admins `approver` ON approver.id = brr.approved_by
                $where
                GROUP BY brr.id";

        $sql2 = mysqli_query($this->db, $base_query . " ORDER BY brr.created_at DESC LIMIT $next_limit_from,20");
        if ($sql2 && mysqli_num_rows($sql2) > 0) {
            $has_more_bookings = '1';
        }

        $sql = mysqli_query($this->db, $base_query . " ORDER BY brr.created_at DESC LIMIT $limit_from,20");
        if (!$sql) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

        $requests = array();
        while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $row['can_approve_reassign'] = '1';
            $row['approval_block_message'] = '';
            if ($row['invoice_status'] !== null && $row['invoice_status'] !== '' && !in_array((string)$row['invoice_status'], array('1', '2', '3', '6', '7'), true)) {
                $row['can_approve_reassign'] = '0';
                $row['approval_block_message'] = 'Please confirm with billing team';
            }
            $requests[] = $row;
        }

        if (empty($requests)) {
            $this->response($this->json(array('success' => "0", 'error' => 'No Result Found')), 200);
        }

        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array(
                'access_token' => $token_id,
                'has_more_bookings' => $has_more_bookings,
                'ReassignRequests' => $requests
            )
        )), 200);
    }
}

// Initiiate Library
$api = new BUS;
$api->processApi();
?>
