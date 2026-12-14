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

class MASTERBOOKINGS extends REST {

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
        
        
        $email_content_details = $this->getEmailContentData($admin_id);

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

        try {
            $query = "SELECT b.id,
					b.reference_no as booking_id,b.assessment_city,b.pickup_city,b.drop_city,b.booking_datetime,b.assessment_code,b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.pickup_datetime_taxivaxi,b.time_range,b.bus_type_priority_1,bus_type_allocated,b.is_invoice,g.group_name,g.zone_name,ga.name `approver2_name`, b.pnr_number, b.taxivaxi_comment, b.auth_reject_reason, b.reason_of_booking, b.preferred_bus, b.boarding_point, b.boarding_point_taxivaxi, 
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge,i.tax 'tax_on_cancellation',i.is_auto_cleared_by_spoc,bill.bill_reference_no
					from bus_bookings `b`
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join bus_invoice i on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.admin_id = '$admin_id'";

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

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    /* if($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1')
                      continue;
                      if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                      continue; */

                    $rlt2 = array();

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

    public function addMasterBooking() {
        
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $sms_nodes = array();
        $user_type = $this->_request['user'];

        $auth_id = 0;
        $spoc_id = $this->_request['spoc_id'];

        if ($this->_request['user'] == 'Taxivaxi')
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        else
            $emp_id = $this->checkPeople($token_id);
            
            
        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $no_of_seats = $this->_request['no_of_seats'];
        $has_single_employee = $this->_request['has_single_employee'];
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];
        
        $ass_code = !empty($this->_request['ass_code']) ? mysqli_escape_string($this->db, $this->_request['ass_code']) : '';
        $assessment_city = !empty($this->_request['ass_city']) ? mysqli_escape_string($this->db, $this->_request['ass_city']) : '';
        $reason_booking = !empty($this->_request['reason_booking']) ? mysqli_escape_string($this->db, $this->_request['reason_booking']) : '';

        
        $booking_details = $this->_request['Booking_details'];
        
        if (is_string($booking_details)) {
            $booking_details = json_decode($booking_details, true); 
        } else {
            $booking_details = $booking_details; 
        }
        
        $bus_bookings =[];
        $hotel_bookings =[];
        $flight_bookings =[];
        $train_bookings =[];
        $local_bookings =[];
        $outstation_bookings =[];
        
        $index = 0;
        
        foreach ($booking_details as $booking) {
            $form_name = $booking['formName'];
            $data = $booking['data'];
            
            $parts = explode('_', $form_name);
            $module_type = strtolower($parts[0]); 
            $form_index = isset($parts[1]) ? intval($parts[1]) : 0;
            
            $sql_zone = mysqli_query($this->db, "SELECT p.id, p.people_name, p.people_contact
                FROM people `p` where p.id = '$emp_id'");
                    
            $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
            
            
            $index = $index+1;
            
            switch ($module_type) {
                case 'bus':
                    
                    $bus =[];
                    
                    $bus['sequence'] = $index;
                    $bus['pickup_city'] = preg_replace('/[^a-zA-Z0-9 ]/', '', $data['pickupLocation']);
                    $bus['drop_city'] =  preg_replace('/[^a-zA-Z0-9 ]/', '', $data['dropLocation']);
                    $bus['boarding_point'] = preg_replace('/[^a-zA-Z0-9 ]/', '', $data['boarding']);
                    $bus['preferred_bus'] = $data['preferred'];
                    $bus['time_range'] = $data['time_range'];
                    
                    $time_range = $data['time_range'];
                    $bus['bus_type_priority_1'] = $data['busPriority_1'];
                    $bus['bus_type_priority_2'] = $data['busPriority_2'];
                    $bus['bus_type_priority_3'] = $data['busPriority_3'];
                    
                    $bus['pickup_datetime_from'] = explode("::", $time_range)[1];
                    $bus['pickup_datetime_to'] = explode("::", $time_range)[0];
                    
                    $bus['date_of_journey'] = $bus['pickup_datetime_from'];
                    
                    $bus['booking_datetime'] = date('Y-m-d H:i', time());
                    $bus['remark'] = $data['remark'];
                    
                    array_push($bus_bookings, $bus);
                    
                    break;
    
                case 'local':
                    
                    $local =[];
                    
                    $local['sequence'] = $index;
                    $local['city_id'] = $data['pickupCity'];
                    $local['pickup_location'] = preg_replace('/[^a-zA-Z0-9 ]/', '', $data['pickupLocation']);
                    $local['taxi_type'] = $data['taxiType'];
                    $local['pickup_datetime'] = $data['pickupDateTime'];
                    
                    $local['days'] = $data['numberOfDays2'];
                    $local['tour_type'] = 1;
                    $local['rate_id'] = $data['packages'];
                    $local['booking_type'] = $data['booking_type'];
                    
                    $booking_datetime = $data['booking_date'];
                    
                     if (! $booking_datetime)
                        $local['booking_date'] = date('Y-m-d H:i');
                    
                    $expected_hrs = 0;
                    $expected_kms = 0;
                    
                    if($data['expected_hrs'])
                        $local['expected_hrs'] = $data['expected_hrs'];
                    
                    if($data['expected_kms'])
                        $local['expected_kms'] = $data['expected_kms'];
                    
                    if($data['booking_type'])
                    	$local['booking_type'] = $data['booking_type'];
                    else
                    	$local['booking_type'] = '';
                    	
                    if($data['dropLocation'])
                        $local['drop_location'] = preg_replace('/[^a-zA-Z0-9 ]/', '',$data['dropLocation']);
                    else
                        $local['drop_location'] = 'NA';
                    	
                    $local['remark'] = $data['remark'];
                    
                    $local['passenger_details'] = $rlt_p['people_name'] . " (".$rlt_p['people_contact'].")<br>";
                    
                    array_push($local_bookings, $local);
    
                    break;
    
                case 'train':
                    
                    $train =[];
                    
                    $train['sequence'] = $index;
                    $train['from_city'] = $data['from_station'];
                    $train['to_city'] =  $data['to_station'];
                    
                    $train['time_range'] = $data['time_range'];
                    $train['coach_priority_1'] = $data['coach_priority_1'];
                    $train['coach_priority_2'] = $data['coach_priority_2'];
                    $train['coach_priority_3'] = $data['coach_priority_3'];
                    $train['boarding_point'] = $data['boarding'];
                    $train['preferred_trains'] = $data['Preferred'];
                    
                    $time_range = $data['time_range'];
                    
                    $train['pickup_datetime_from'] = explode("::", $time_range)[1];
                    $train['pickup_datetime_to'] = explode("::", $time_range)[0];
                    
                    $train['date_of_journey'] =  $train['pickup_datetime_from'];
                    
                    $booking_datetime = $data['booking_date'];
                    
                    if (! $booking_datetime)
                        $train['booking_datetime'] = date('Y-m-d H:i');
                        
                    $train['remark'] = $data['remark'];
                    
                    array_push($train_bookings, $train);
    
                    break;
                
                case 'outstation':
                    
                    $outstation =[];
                    
                    $outstation['sequence'] = $index;
                    $outstation['city_id'] = $data['pickupCity'];
                    $outstation['pickup_location'] = preg_replace('/[^a-zA-Z0-9 ]/', '', $data['pickupLocation']);
                    $outstation['taxi_type'] = $data['taxiType'];
                    $outstation['pickup_datetime'] = $data['pickupDateTime'];
                    
                    $outstation['days'] = $data['numberOfDays2'];
                    $outstation['tour_type'] = 2;
                    $outstation['rate_id'] = $data['packages'];
                    
                    $outstation['booking_type'] = $data['booking_type'];
                    
                    $booking_datetime = $data['booking_date'];
                    
                     if (! $booking_datetime)
                        $outstation['booking_date'] = date('Y-m-d H:i');
                    
                    $expected_hrs = 0;
                    $expected_kms = 0;
                    
                    if($data['expected_hrs'])
                        $outstation['expected_hrs'] = $data['expected_hrs'];
                    
                    if($data['expected_kms'])
                        $outstation['expected_kms'] = $data['expected_kms'];
                    
                    if($data['booking_type'])
                    	$outstation['booking_type'] = $data['booking_type'];
                    else
                    	$outstation['booking_type'] = '';
                    	
                    if($data['dropLocation'])
                        $outstation['drop_location'] = preg_replace('/[^a-zA-Z0-9 ]/', '', $data['dropLocation']);
                    else
                        $outstation['drop_location'] = 'NA';
                    
                    
                    $outstation['remark'] = $data['remark'];
                    
                    $outstation['passenger_details'] = $rlt_p['people_name'] . " (".$rlt_p['people_contact'].")<br>";
                    
                    
                    array_push($outstation_bookings, $outstation);
    
                    break;
                    
                case 'hotel':
                    
                    $hotel =[];
                    
                    $hotel['sequence'] = $index;
                    $hotel['check_in_date'] = date('Y-m-d H:i', strtotime($data['check_in']));
                    $hotel['check_out_date'] = date('Y-m-d H:i', strtotime($data['check_out']));
                    $hotel['days'] = $data['number_of_days'];
                    $hotel['city'] = $data['Location'];
                    $hotel['to_city'] = $data['Location'];
                    $hotel['city_id'] = $data['city_id'];
                    $hotel['room_occupancy'] = $data['room_occupancy'];
                    $hotel['nearby_location'] = preg_replace('/[^a-zA-Z0-9 ]/', '', $data['nearby_location']);
                    $hotel['preferred_hotel'] = $data['Preferred'];
                    $hotel['contact_1'] = $data['contact_1'];
                    $hotel['is_employee_available'] = $data['is_employee_available'];
                    
                    $hotel['room_type'] = '1';
                    $hotel['room_type_2'] = '2';
                    $hotel['extra_bed'] = "No";
                    $hotel['daily_breakfast'] = "No";
                    
                    $booking_datetime = $data['booking_date'];
                    
                    $hotel['days'] = $this->calculateRoomDays($hotel['check_in_date'], $hotel['check_out_date']);
                    
                    if (! $booking_datetime)
                        $hotel['booking_datetime'] = date('Y-m-d H:i');
                        
                    $hotel['is_offline'] = 0;
                    if ($data['is_offline']) {
                        $hotel['is_offline'] = $data['is_offline'];
                    }
                    
                    $hotel['remark'] = $data['remark'];
                    
                    $hotel['passenger_details'] = $rlt_p['people_name'] . " (".$rlt_p['people_contact'].")<br>";
                    
                    array_push($hotel_bookings, $hotel);
    
                    break;
                    
                case 'flight':
                    
                    $flight =[];
                    
                    $flight['sequence'] = $index;
                    $flight['from_city'] = $data['from_city'];
                    $flight['to_city'] = $data['to_city'];
                    $flight['departure_date'] = $data['departure_date'];
                    $flight['return_date'] = $data['return_date'];
                    $flight['seat_type'] = $data['class'];
                    $flight['preferred_flight'] = $data['Preferred'];
                    $flight['trip_type'] = $data['Trip_Type'];
                    $flight['flight_type'] = $data['Flight_Type'];
                    $flight['approver_id'] = 0;
                    
                    $flight['booking_datetime'] = date('Y-m-d H:i:s', time());
                    
                    if ($data['usage_type']) {
                        $flight['usage_type'] = $data['usage_type'];
                    } else {
                        $flight['usage_type'] = 'Flight';
                    }
                    
                    $flight['remark'] = $data['remark'];
                    
                    
                    
                    $flight['passenger_details'] = $rlt_p['people_name'] . " (".$rlt_p['people_contact'].")<br>";
                    
                    array_push($flight_bookings, $flight);
    
                    break;
                    
                    
            }
        }
        
        
        $oes = array();

        $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
                    FROM people `p`
                    INNER JOIN users `u` ON p.user_id = u.id 
                    INNER JOIN admins `a` ON p.admin_id = a.id 
                    left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
                    LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$emp_id'");
                    
                    $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                    $oes[] = $rlt_p;
                    $zone_name = $rlt_p['zone_name'];
                    $admin_id = $rlt_p['admin_id'];
                    $group_id = $rlt_p['group_id'];
                    $subgroup_id = $rlt_p['subgroup_id'];
                    $spoc_id = $rlt_p['user_id'];
                    $has_auth_level = $rlt_p['has_auth_level'];
                    $corporate_code = $rlt_p['corporate_code'];
                    $notification_to_passengers = $rlt_p['notification_to_passengers'];
                    $user_name = $rlt_p['user_name'];
                    $user_email = $rlt_p['user_email'];
                    $user_cid = $rlt_p['user_cid'];
                    $user_contact = $rlt_p['user_contact'];
                    $corporate_name = $rlt_p['corporate_name'];
                    $people_cid = $rlt_p['people_cid'];
                    $people_name = $rlt_p['people_name'];
                    $people_email = $rlt_p['people_email'];
                    $people_contact = $rlt_p['people_contact'];
                    $sms_sender_id = $rlt_p['sms_sender_id'];
                    $is_whatsapp_sent = $rlt_p['is_whatsapp_sent'];
                    $is_sms_sent = $rlt_p['is_sms_sent'];
                    
                    $billing_entity = $rlt_p['entity_name'];
                    
                    if (strtotime($pickup_datetime_to) < strtotime($pickup_datetime_from)) {
                        $response = array('success' => "0", 'error' => 'Please select proper date range. To Datetime cannot be less than From Datetime');
                        $this->response($this->json($response), 200);
                    }

        

                    $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM people WHERE id = '$emp_id'");
                    $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
                    $is_self_approver = $rlt_approval_check['is_self_approver'];
            
                    if($is_self_approver == '1') //If Approver for himself, then no approval required
                        $has_auth_level = '0';
            
                    if ($has_auth_level == '1') {
                        $auth_1_status = '0';
                        $auth_2_status = '0';
                        $auth_accept_time ='';
                    } else {
                        $auth_1_status = '1';
                        $auth_2_status = '0';
                        $auth_accept_time = date('Y-m-d H:i', time());
                    }
                    
                    
                    
                    if(!empty($flight_bookings)){
                        
                        if($auth_1_status == '1'){
                            foreach($flight_bookings as &$flight_booking){
                                $flight_booking['status_approver'] = 1;
                                $flight_booking['status'] = 2;
                            }
                            
                            unset($flight_booking);
                        }else{
                            foreach($flight_bookings as &$flight_booking){
                                $flight_booking['status_approver'] = 0;
                                $flight_booking['status'] = 1;
                            }
                            
                            unset($flight_booking);
                        }
                    }
                    
                if(!empty($hotel_bookings)){    
                    if ($has_auth_level == '1') 
                    {
                        foreach($hotel_bookings as &$hotel_booking){
                            $hotel_booking['status'] = 'Pending for Approval';
                            $hotel_booking['is_tba_booking'] = 0;
                            
                            if($hotel_booking['is_employee_available'] == '0'){
                                $hotel_booking['status'] = 'TBA Unassigned | Pending for Approval';
                                $hotel_booking['is_tba_booking'] = 1;
                            }
                        
                        }
                            
                        unset($hotel_booking);
                        
                    }else{
                        foreach($hotel_bookings as &$hotel_booking){
                            $hotel_booking['status'] = null;
                            $hotel_booking['is_tba_booking'] = 0;
                            
                        }
                            
                        unset($hotel_booking);
                    }
                }
                
                
        // print_r($train_bookings);die;
        
        mysqli_query($this->db, "SET @out_booking_ids = ''");
        $query = "CALL CreateMasterBooking(
            $admin_id,
            $group_id,
            $subgroup_id,
            $spoc_id,
            '$ass_code',
            '$assessment_city',
            '$reason_booking',
            $no_of_seats,
            $is_cotrav_taxivaxi,
            '$auth_1_status',
            '$auth_2_status',
            '$auth_accept_time',
            '$corporate_code',
            $emp_id,
            '$billing_entity',
            '$user_type',
            '" . json_encode($bus_bookings) . "',
            '" . json_encode($flight_bookings) . "',
            '" . json_encode($hotel_bookings) . "',
            '" . json_encode($outstation_bookings) . "',
            '" . json_encode($train_bookings) . "',
            '" . json_encode($local_bookings) . "',
            @out_booking_ids
        )";
        
        if (mysqli_multi_query($this->db, $query)) {
            do {
                if ($result = mysqli_store_result($this->db)) {
                    // Process each result set
                    while ($row = mysqli_fetch_assoc($result)) {
                        // Handle each row
                    }
                    mysqli_free_result($result);
                }
            } while (mysqli_next_result($this->db));
        
            // Now fetch the output parameter
            $result = mysqli_query($this->db, "SELECT @out_booking_ids AS booking_ids");
            $row = mysqli_fetch_assoc($result);
            $bookingIds = $row['booking_ids'];
            
            // print_r($bookingIds);die;
            
            $bookingIdArray = explode(',', $bookingIds);

            $firstBooking = $bookingIdArray[0] ?? '';
            $remainingBookings = array_slice($bookingIdArray, 1);
            $remainingBookingStr = implode(',', $remainingBookings);
            
            if($firstBooking){
                $query = "SELECT mb.*,a.sms_sender_id,a.is_whatsapp_sent,ga.name as approver2_name,ga.email approver2_email,ga.contact_no approver2_contact,
                sga.name as approver1_name,sga.email approver1_email,sga.contact_no approver1_contact,u.user_cid,u.user_name,u.email as user_email,u.user_contact,p.people_name,p.people_email
                from master_bookings mb
                INNER join admins a on a.id = mb.admin_id
                left join people p on p.id = mb.people_id
                INNER join subgroups `sg` on p.subgroup_id = sg.id
                INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                INNER join users `u` on p.user_id = u.id
				INNER join `groups` `g` on p.group_id = g.id
    			INNER join group_authenticater `ga` on ga.id = g.authenticater_id
                where mb.id='$firstBooking'
                group by mb.id ";
                
                $sql = mysqli_query($this->db, $query);

                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $master_booking_reference = $rlt['master_booking_id'];
                    $sms_sender_id = $rlt['sms_sender_id'];
                    $is_whatsapp_sent = $rlt['is_whatsapp_sent'];
                    
                    $rlt['assessment_code'] = $ass_code;
                    $rlt['billing_entity'] = $billing_entity;
                    $rlt['reason_of_booking'] = $reason_booking;
                    
                    $bookings = [];
                    
                    $querytrain = "SELECT tr.*,'train' as module FROM train_bookings tr WHERE tr.journey_id = '$firstBooking'
                    ORDER BY tr.master_booking_sequence";
        
                    $sqltrain = mysqli_query($this->db, $querytrain);
                    
                    while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                        $bookings[] = $rlttrain;
                    }
                    
                    
                    $querybus = "SELECT bs.*,'bus' as module FROM bus_bookings bs WHERE bs.journey_id = '$firstBooking'
                    ORDER BY bs.master_booking_sequence";
        
                    $sqlbus = mysqli_query($this->db, $querybus);
                    
                    while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                        $bookings[] = $rltbus;
                    }
                    
                    $querytaxi = "SELECT tx.*,'taxi' as module,r.package_name,tt.name as car_type_name
                    FROM bookings tx 
                    left join rates `r` on tx.rate_id = r.id
                    left join taxi_types `tt` on tx.taxi_type_id = tt.id
                    WHERE tx.journey_id = '$firstBooking'
                    ORDER BY tx.master_booking_sequence";
        
                    $sqltaxi = mysqli_query($this->db, $querytaxi);
                    
                    while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                        $tour_type = $rlttaxi['tour_type'];
                        
                        if ($tour_type == '0') {
                            $rlttaxi['trip'] = 'Radio Taxi';
                            $rlttaxi['package'] = 'Pick-Drop';
                        } elseif ($tour_type == '1') {
                            $rlttaxi['trip'] = 'Local Package';
                            $rlttaxi['package'] = $rlttaxi['package_name'];
                        } else {
                            $rlttaxi['trip'] = 'Outstation';
                            $rlttaxi['package'] = $rlttaxi['days'] . " Days";
                        }
                        
                        
                        if ($tour_type == '0') {
                            $rlttaxi['car_type'] = 'Radio Taxi';
                        } else {
                            $rlttaxi['car_type'] = $rlttaxi['car_type_name'];
                        }
                        
                        $bookings[] = $rlttaxi;
                    }
                    
                    
                    $queryflight = "SELECT fl.*,'flight' as module FROM flight_bookings fl WHERE fl.journey_id = '$firstBooking'
                    ORDER BY fl.master_booking_sequence";
        
                    $sqlflight  = mysqli_query($this->db, $queryflight);
                    
                    while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                        $bookings[] = $rltflight;
                    }
                    
                    
                    $queryhotel = "SELECT ht.*,'hotel' as module FROM hotel_bookings ht WHERE ht.journey_id = '$firstBooking'
                    ORDER BY ht.master_booking_sequence";
        
                    $sqlhotel  = mysqli_query($this->db, $queryhotel);
                    
                    while ($rlthotel = mysqli_fetch_array($sqlhotel, MYSQLI_ASSOC)) {
                        $bookings[] = $rlthotel;
                    }
                    
                    
                    usort($bookings, function ($a, $b) {
                        return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
                    });
                    
                    $email_content_details = $this->getEmailContentData($admin_id);
                    
                    
                    
                    
                    // print_r($bookings);die;
                    
                    if ($has_auth_level == '1') {
                        
                        $cc_emails = $rlt['people_email'];
                    
                        if ($sms_sender_id == '5'){
                            if(!empty($email_content_details['cc_emails']))
                                $cc_emails .= ',' . $email_content_details['cc_emails'];
                            else
                                $cc_emails .= ',' . $rlt['user_email'];
                        
                            $mail_body = ctMasterBookingCreatedToApprover($rlt,$bookings,'Approver 1', $oes,$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['approver1_email'], " $master_booking_reference | Trip Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails,"","");
                            //Communication to Approver 2
        
                            $mail_body = ctMasterBookingCreatedToApprover($rlt,$bookings, 'Approver 2',$oes,$email_content_details);
                            if($rlt['approver2_email'] != $rlt['approver1_email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['approver2_email'], " $master_booking_reference | Trip Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails,"","");
                            
                            if($is_whatsapp_sent){
                                $regards = $email_content_details['regards'];
                                
                                $approver1 = $rlt['approver1_name'];
                                $approver2 = $rlt['approver2_name'];
                                $approver1contact = $rlt['approver1_contact'];
                                $approver2contact = $rlt['approver2_contact'];
                                
                                $refno = $rlt['reference_no'];
                                
                                $dynamicData2 = [$approver2,$master_booking_reference,$remainingBookingStr,$regards];
                                
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'master_pending_for_approval', $dynamicData2);
                                
                                if($approver2contact != $approver1contact){
                                    $dynamicData1 = [$approver1,$master_booking_reference,$remainingBookingStr,$regards];
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'master_pending_for_approval', $dynamicData1);
                                }
                                
                                
                            }
                        
                        
                        }
                    
                    }else{
                        if ($sms_sender_id == '5'){
                            $mail_body = ctMasterBookingCreatedToSPOC($rlt,$bookings, $oes,$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['user_email'], " $master_booking_reference | New Trip Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }
                        
                        //Send Email to Employees
                        if ($sms_sender_id == '5'){
                            $mail_body = ctMasterBookingCreatedToEmployee($rlt,$bookings, $oes, $rlt["people_name"],$email_content_details);
                             
                            $cc_emails = [];
                        
                            foreach ($bookings as $booking) {
                                switch ($booking['module']) {
                                    case 'taxi':
                                        $cc_emails[] = 'cab@cotrav.co';
                                        break;
                                    case 'bus':
                                    case 'train':
                                        $cc_emails[] = 'bus-train@cotrav.co';
                                        break;
                                    case 'hotel':
                                        $cc_emails[] = 'hotel@cotrav.co';
                                        break;
                                    case 'flight':
                                        $cc_emails[] = 'flight@cotrav.co';
                                        break;
                                }
                            }
                            
                            $cc_emails[] = 'parmod.yadav@cotrav.co';
                            $cc_emails[] = $rlt['approver1_email'];
                            
                            if (!empty($email_content_details['cc_emails'])) {
                                $existing_ccs = explode(',', $email_content_details['cc_emails']);
                                $cc_emails = array_merge($cc_emails, $existing_ccs);
                            }
                            
                            $unique_ccs = array_unique(array_map('trim', $cc_emails));
                            $cc_final = implode(',', $unique_ccs);
                                    
                             if(empty($email_content_details['cc_emails'])){
                                if($rlt['people_email'] != $rlt['user_email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['people_email'], " $master_booking_reference | New Trip Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_final,"","");
                             }else{
                                 $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['people_email'], " $master_booking_reference | New Trip Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_final,"","");
                             }
                                       
                        }
                        
                        
                        if ($sms_sender_id == '5'){
                            foreach($bookings as $booking){
                                $ref_no = $booking['reference_no'];
                                if($booking['module'] == 'taxi'){
                                    $dynamicData = ['cab',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('9625504125','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                                    $m = "New Taxi Booking - " . $ref_no . ".<br><br>Pickup from: " . $booking['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking['pickup_datetime'])) . ".<br>Trip Type: " . $booking['package'] . ".<br>Taxi Type: " . $booking['car_type'] . ".<br><br>Regards,<br>Cotrav";
                                    sendCotravEmail('cab@cotrav.co', $ref_no . " | New Taxi Booking " , $m);
                                }else if($booking['module'] == 'bus'){
                                    $dynamicData = ['bus',$ref_no];
                                    
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                                    $m = "New Bus Booking Requested.<br><br>ID: " . $ref_no . "<br><br>From: " . $booking['pickup_city'] . "<br>To: " . $booking['drop_city'] . "<br>Journey Date: " . date('d M Y H:i', strtotime($booking['date_of_journey'])) . "<br>Bus Type: " . $booking['bus_type_priority_1'] . "<br><br>Regards,<br>Cotrav";
                                    sendCotravEmail('bus-train@cotrav.co',  $ref_no . " | New Bus Booking " , $m);
                                }else if($booking['module'] == 'train'){
                                    $dynamicData = ['train',$ref_no];
            
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                                    $m = "New Train Booking Requested.<br><br>ID: " . $ref_no . "<br><br>From: " . $booking['from_city'] . "<br>To: " . $booking['to_city'] . "<br>Journey Date: " . date('d M Y H:i', strtotime($booking['date_of_journey'])) . "<br>Coach Type: " . $booking['coach_type_priority_1'] . "<br><br>Regards,<br>Cotrav";
                                    sendCotravEmail('bus-train@cotrav.co',  $ref_no . " | New Train Booking "  , $m);
                                }else if($booking['module'] == 'hotel'){
                                    $dynamicData = ['hotel',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                                    $m = "New Hotel Booking - " . $ref_no . ".<br><br>City: " . $booking['city'] . "<br>Check In Date: " . date('d M Y H:i', strtotime($booking['arrival_datetime'])) . ".<br>Check Out Date: " . date('d M Y H:i', strtotime($booking['dep_datetime'])) . ".<br>Near By Location: " . $booking['nearby_location'] . ".<br><br>Regards,<br>Cotrav";
                                    sendCotravEmail('hotel@cotrav.co',  $ref_no . " | New Hotel Booking "  , $m);
                                }else if($booking['module'] == 'flight'){
                                    $dynamicData = ['flight',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                                    $m = "New Flight Request Generated.<br><br>ID: " . $ref_no . "<br>From: " . $booking['from_city'] . "<br>To: " . $booking['to_city'] . "<br>Journey Date: " . date('d M Y', strtotime($booking['departure_date'])) . "<br>Seat Type: " . $booking['seat_type'] . "<br><br>Regards,<br>Cotrav";
                                    sendCotravEmail('flight@cotrav.co',  $ref_no . " | New Flight Booking " , $m,'','');
                                }
                                
                            }
                        }
                    }
                }
                
            }
            
                    
        
        } else {
            $success = array('success' => "0", "error" => mysqli_error($this->db));
            $this->response($this->json($success), 200);
        }
       
        $result = array('access_token' => $token_id, 'Message' => "Bookings #$master_booking_reference Added Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }
    
    private function getAllMasterBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkPeople($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            WHERE 
                mb.people_id = '$people_id'
            
            GROUP BY 
                mb.id;";

            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                }
    
                $finalResult[] = $mb;
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAuthoneMasterBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            left join subgroups `sg` on p.subgroup_id = sg.id
            
            where p.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')
            
            GROUP BY 
                mb.id;";


            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                }
    
                $finalResult[] = $mb;
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAuthtwoMasterBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            left join `groups` g on p.group_id = g.id
            
            where p.group_id in (select id from `groups` where authenticater_id = '$auth_id')
            
            GROUP BY 
                mb.id;";


            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                }
    
                $finalResult[] = $mb;
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllSpocMasterBookings() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
               TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            
            where p.user_id = '$user_id'
            
            GROUP BY 
                mb.id;";


            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                }
    
                $finalResult[] = $mb;
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAdminMasterBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            where mb.admin_id = '$admin_id'
            
            GROUP BY 
                mb.id;";



            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                }
    
                $finalResult[] = $mb;
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getMasterBookingDetail() {
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];
        
        
        if($user == "Employee"){
            $people_id = $this->checkPeople($token_id);
        }else if($user == "approver1"){
            $auth_id = $this->checkAuthone($token_id);
        }else if($user == "approver2"){
            $auth_id = $this->checkAuthtwo($token_id);
        }else if($user == "admin"){
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else if($user == "spoc"){
            $user_id = $this->checkEmployee($token_id);
        }
        
        $master_booking_id = $this->_request['master_booking_id'];
        
        

        try {
            
            
            if($user == "Employee"){
                $query = "SELECT mb.* FROM master_bookings mb
                WHERE mb.people_id = '$people_id' and mb.id = '$master_booking_id'
                GROUP BY mb.id";
            }else if($user == "approver1"){
                $query = "SELECT mb.* FROM master_bookings mb
                left join people `p` on p.id = mb.people_id
                left join `subgroups` `sg` on p.subgroup_id = sg.id
                
                where mb.id = '$master_booking_id' and p.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') 
                GROUP BY mb.id";
            }else if($user == "approver2"){
                $query = "SELECT mb.* FROM master_bookings mb
                left join people `p` on p.id = mb.people_id
                left join `groups` `g` on p.group_id = g.id
                
                where mb.id = '$master_booking_id' and p.group_id in (select id from `groups` where authenticater_id = '$auth_id') 
                GROUP BY mb.id";
            }else if($user == "admin"){
                $query = "SELECT mb.* FROM master_bookings mb
                WHERE mb.admin_id = '$admin_id' and mb.id = '$master_booking_id'
                GROUP BY mb.id";
            } else if($user == "spoc"){
                $query = "SELECT mb.* FROM master_bookings mb
                left join people `p` on p.id = mb.people_id
                WHERE p.user_id = '$user_id' and mb.id = '$master_booking_id'
                GROUP BY mb.id";
            }

            // echo $query;die;
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
                    $result = $rlt;
                    
                    $querytrain = "SELECT tr.*,'train' as module FROM train_bookings tr WHERE tr.journey_id = '$master_booking_id'
                    ORDER BY tr.master_booking_sequence";
        
                    $sqltrain = mysqli_query($this->db, $querytrain);
                    
                    while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                        $status_auth_taxivaxi = $rlttrain['status_auth_taxivaxi'];
                        $status_taxivaxi = $rlttrain['status_auth_taxivaxi'];
                        $status_spoc = $rlttrain['status_spoc'];
                        $status_employee = $rlttrain['status_employee'];
                        $status_taxivaxi_color = 'blue';
    
                        $status_auth1 = $rlttrain['status_auth1'];
                        $status_auth2 = $rlttrain['status_auth2'];
    
                        $status_company = '';
                        $status_company_color = 'blue';
                        
                        if ($status_spoc == '2') {
                            $status_company = 'Cancelled | SPOC';
                            $status_company_color = 'red';
                        } elseif ($status_employee == '2') {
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
                            case '12': {
                                    $status_taxivaxi = 'Book in Tatkal';
                                    $status_taxivaxi_color = 'orange';
                                    break;
                                }
                            case '13': {
                                    $status_taxivaxi = 'Not Book in Tatkal';
                                    $status_taxivaxi_color = 'red';
                                    break;
                                }
                            case '14': {
                                    $status_taxivaxi = 'Need Another Option';
                                    $status_taxivaxi_color = 'red';
                                    break;
                                }
                        }
                        
                        $rlttrain['status_company'] = $status_company;
                        $rlttrain['status_company_color'] = $status_company_color;
                        $rlttrain['status_taxivaxi'] = $status_taxivaxi;
                        $rlttrain['status_taxivaxi_color'] = $status_taxivaxi_color;
                    
                        $result['bookings'][] = $rlttrain;
                    }
                    
                    
                    $querybus = "SELECT bs.*,'bus' as module FROM bus_bookings bs WHERE bs.journey_id = '$master_booking_id'
                    ORDER BY bs.master_booking_sequence";
        
                    $sqlbus = mysqli_query($this->db, $querybus);
                    
                    while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                        $status_taxivaxi = $rltbus['status_auth_taxivaxi'];
                        $status_spoc = $rltbus['status_spoc'];
                        $status_employee = $rltbus['status_employee'];
                        $status_taxivaxi_color = 'blue';
    
                        $status_auth1 = $rltbus['status_auth1'];
                        $status_auth2 = $rltbus['status_auth2'];
    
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
                        }
                        
                        $rltbus['status_company'] = $status_company;
                        $rltbus['status_company_color'] = $status_company_color;
                        $rltbus['status_taxivaxi'] = $status_taxivaxi;
                        $rltbus['status_taxivaxi_color'] = $status_taxivaxi_color;
                    
                        $result['bookings'][] = $rltbus;
                    }
                    
                    $querytaxi = "SELECT tx.*,'taxi' as module FROM bookings tx WHERE tx.journey_id = '$master_booking_id'
                    ORDER BY tx.master_booking_sequence";
        
                    $sqltaxi = mysqli_query($this->db, $querytaxi);
                    
                    while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                        $status_auth_taxivaxi = $rlttaxi['status_auth_taxivaxi'];

                        $status_taxivaxi = $rlttaxi['status_auth_taxivaxi'];
    
                        $status_spoc = $rlttaxi['status_user'];
    
                        $status_employee = $rlttaxi['status_employee'];
    
                        $status_taxivaxi_color = 'blue';
    
                        $status_auth1 = $rlttaxi['status_auth1'];
    
                        $status_auth2 = $rlttaxi['status_auth2'];
    
                        $status_company = '';
    
                        $status_company_color = 'blue';
    
                        if ($status_spoc == '2') {
    
                            $status_company = 'Cancelled | SPOC';
    
                            $status_company_color = 'red';
    
                        } elseif ($status_employee == '2') {
    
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
    
                            case '0':
    
                                {
    
                                    $status_taxivaxi = 'Pending';
    
                                    $status_taxivaxi_color = 'orange';
    
                                    break;
    
                                }
    
                            case '1':
    
                                {
    
                                    $status_taxivaxi = 'Accepted';
    
                                    $status_taxivaxi_color = 'blue';
    
                                    break;
    
                                }
    
                            case '2':
    
                                {
    
                                    $status_taxivaxi = 'Rejected';
    
                                    $status_taxivaxi_color = 'red';
    
                                    break;
    
                                }
    
                            case '3':
    
                                {
    
                                    $status_taxivaxi = 'Assigned';
    
                                    $status_taxivaxi_color = 'green';
    
                                    break;
    
                                }
    
                        }
                    
                        $rlttaxi['status_company'] = $status_company;
    
                        $rlttaxi['status_company_color'] = $status_company_color;
    
                        $rlttaxi['status_taxivaxi'] = $status_taxivaxi;
    
                        $rlttaxi['status_taxivaxi_color'] = $status_taxivaxi_color;
                        
                        $result['bookings'][] = $rlttaxi;
                    }
                    
                    
                    $queryflight = "SELECT fl.*,'flight' as module FROM flight_bookings fl WHERE fl.journey_id = '$master_booking_id'
                    ORDER BY fl.master_booking_sequence";
        
                    $sqlflight  = mysqli_query($this->db, $queryflight);
                    
                    while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                        $status_auth_taxivaxi = $rltflight['status_auth_taxivaxi'];
                        $status_taxivaxi = $rltflight['status_auth_taxivaxi'];
                        $status_spoc = $rltflight['status_spoc'];
                        $status_employee = $rltflight['status_employee'];
                        
                        $status_taxivaxi_color = 'blue';
                        $status_approver = $rltflight['status_approver'];
    
                        $status_company = '';
                        $status_company_color = 'blue';
    
    
    
                        if ($status_spoc == '2') {
                            $status_company = 'Cancelled | SPOC';
                            $status_company_color = 'red';
                        }elseif ($status_employee == '2') {
                            $status_company = 'Cancelled | Employee';
                            $status_company_color = 'red';
                        }  elseif ($status_approver == '0') {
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
                    
                        $rltflight['status_company'] = $status_company;
                        $rltflight['status_company_color'] = $status_company_color;
                        $rltflight['status_taxivaxi'] = $status_taxivaxi;
                        $rltflight['status_taxivaxi_color'] = $status_taxivaxi_color;
                        
                        $result['bookings'][] = $rltflight;
                    }
                    
                    
                    $queryhotel = "SELECT ht.*,'hotel' as module FROM hotel_bookings ht WHERE ht.journey_id = '$master_booking_id'
                    ORDER BY ht.master_booking_sequence";
        
                    $sqlhotel  = mysqli_query($this->db, $queryhotel);
                    
                    while ($rlthotel = mysqli_fetch_array($sqlhotel, MYSQLI_ASSOC)) {
                        $status_auth_taxivaxi = $rlthotel['status_auth_taxivaxi'];

                        $status_taxivaxi = $rlthotel['status_auth_taxivaxi'];
    
                        $status_spoc = $rlthotel['status_spoc'];
    
                        
    
                        $status_employee = $rlthotel['status_employee'];
    
                        $status_taxivaxi_color = 'blue';
    
                        $status_auth1 = $rlthotel['status_auth1'];
    
                        $status_auth2 = $rlthotel['status_auth2'];
    
                        $status_company = '';
    
                        $status_company_color = 'blue';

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
                    
                        $rlthotel['status_company'] = $status_company;
    
                        $rlthotel['status_company_color'] = $status_company_color;
    
                        $rlthotel['status_taxivaxi'] = $status_taxivaxi;
    
                        $rlthotel['status_taxivaxi_color'] = $status_taxivaxi_color;
                        
                        $result['bookings'][] = $rlthotel;
                    }
                    
                    
                    usort($result['bookings'], function ($a, $b) {
                        return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
                    });


                    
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
    
    private function rejectEmployeeMasterBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkPeople($token_id);
        
        $reason = $this->_request['reason'];
        
        $booking_details = $this->_request['booking_details'];
        
        if (is_string($booking_details)) {
            $booking_details = json_decode($booking_details, true); 
        } else {
            $booking_details = $booking_details; 
        }
        
        $master_booking_id = $this->_request['master_booking_id'];
        
        $booking_ids = [];
        
        $bookings =[];

        try {
            
            foreach($booking_details as $booking_detail){
                $module = $booking_detail['module'];
                $booking_id = $booking_detail['booking_id'];
                
                $booking_reference = $booking_detail['reference_no'];
                $booking_ids[]= $booking_reference;
                // print_r($module);die;
                
                if($module == "taxi"){
                    $query = mysqli_query($this->db, "UPDATE bookings set status_employee = '2', employee_cancel_reason = '$reason', employee_cancel_date=now() where id = '$booking_id'");
        
                    if ($query) {
                        mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");
                    }
                }else if($module == "flight"){
                    mysqli_query($this->db, "UPDATE flight_bookings set status_employee = '2', employee_cancel_date=now(),status=16,employee_cancel_reason ='$reason' where id = '$booking_id'");
                }else if($module == "hotel"){
                    mysqli_query($this->db, "UPDATE hotel_bookings set status_employee = '2', employee_cancel_date=now(),status='Cancelled By Employee',employee_cancel_reason = '$reason'  where id = '$booking_id'");
                }else if($module == "train"){
                    mysqli_query($this->db, "UPDATE train_bookings set status_employee = 2, employee_cancel_date=now(),employee_cancel_reason = '$reason' where id = '$booking_id'");
                }else if($module == "bus"){
                    mysqli_query($this->db, "UPDATE bus_bookings set status_employee = '2' , employee_cancel_date = now(), employee_cancel_reason = '$reason' where id = '$booking_id'");
                }
                
            }
            
            // print_r($booking_details);die;
            
            foreach($booking_details as $booking_detail){
                $module = $booking_detail['module'];
                $booking_id = $booking_detail['booking_id'];
                
                if($module == "hotel"){
                    $sql = mysqli_query($this->db, "Select *,'hotel' as module,ass_code as assessment_code,reason_booking as reason_of_booking from hotel_bookings where id = '$booking_id'");
                
                    if (mysqli_num_rows($sql) > 0) {
                        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                            $bookings[] = $rlt;
                        }
                    }
                }else if($module == "flight"){
                
                    $sqlflight = mysqli_query($this->db, "Select *,'flight' as module  from flight_bookings where id = '$booking_id'");
                    
                    if (mysqli_num_rows($sqlflight) > 0) {
                        while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                            $bookings[] = $rltflight;
                        }
                    }
                }else if($module == "bus"){
            
                    $sqlbus = mysqli_query($this->db, "Select *,'bus' as module  from bus_bookings where id = '$booking_id'");
                    
                    if (mysqli_num_rows($sqlbus) > 0) {
                        while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                            $bookings[] = $rltbus;
                        }
                    }
                }else if($module == "train"){
                    $sqltrain = mysqli_query($this->db, "Select *,'train' as module from train_bookings where id = '$booking_id'");
                    
                    if (mysqli_num_rows($sqltrain) > 0) {
                        while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                            $bookings[] = $rlttrain;
                        }
                    }
                }else if($module == "taxi"){
            
                    $sqltaxi = mysqli_query($this->db, "Select tx.*,'taxi' as module,tx.ass_code as assessment_code,tx.reason_booking as reason_of_booking,r.package_name,tt.name as car_type_name 
                    from bookings tx
                    left join rates `r` on tx.rate_id = r.id
                    left join taxi_types `tt` on tx.taxi_type_id = tt.id
                    where tx.id = '$booking_id'");
                    
                    if (mysqli_num_rows($sqltaxi) > 0) {
                        while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                            $tour_type = $rlttaxi['tour_type'];
                                
                            if ($tour_type == '0') {
                                $rlttaxi['trip'] = 'Radio Taxi';
                                $rlttaxi['package'] = 'Pick-Drop';
                            } elseif ($tour_type == '1') {
                                $rlttaxi['trip'] = 'Local Package';
                                $rlttaxi['package'] = $rlttaxi['package_name'];
                            } else {
                                $rlttaxi['trip'] = 'Outstation';
                                $rlttaxi['package'] = $rlttaxi['days'] . " Days";
                            }
                                
                                
                            if ($tour_type == '0') {
                                $rlttaxi['car_type'] = 'Radio Taxi';
                            } else {
                                $rlttaxi['car_type'] = $rlttaxi['car_type_name'];
                            }
                            $bookings[] = $rlttaxi;
                        }
                    }
                }
            
            
            
            }
            
            
            usort($bookings, function ($a, $b) {
                return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
            });
            
            $sqlmain = mysqli_query($this->db, "Select mb.*,a.sms_sender_id,a.is_whatsapp_sent,p.people_name,p.people_contact,p.people_email,
            u.user_name,u.user_contact,u.email as user_email,ga.name as approver2_name,ga.email approver2_email,ga.contact_no approver2_contact,
            sga.name as approver1_name,sga.email approver1_email,sga.contact_no approver1_contact,p.id as people_id
            from master_bookings mb 
            INNER join admins a on a.id = mb.admin_id
            left join people p on p.id = mb.people_id
            INNER join subgroups `sg` on p.subgroup_id = sg.id
            INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
            INNER join users `u` on p.user_id = u.id
			INNER join `groups` `g` on p.group_id = g.id
    		INNER join group_authenticater `ga` on ga.id = g.authenticater_id
            where mb.id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlmain) > 0) {
                $rltmain = mysqli_fetch_array($sqlmain, MYSQLI_ASSOC);
                $admin_id = $rltmain['admin_id'];
                $sms_sender_id = $rltmain['sms_sender_id'];
                $is_whatsapp_sent = $rltmain['is_whatsapp_sent'];
                
                $people_name = $rltmain['people_name'];
                $people_contact = $rltmain['people_contact'];
                $people_email = $rltmain['people_email'];
                $user_name = $rltmain['user_name'];
                $user_contact = $rltmain['user_contact'];
                $user_email = $rltmain['user_email'];
                
                $master_booking_ref = $rltmain['master_booking_id'];
                
                $email_content_details = $this->getEmailContentData($admin_id);
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                $rltmain['assessment_code'] = '';
                $rltmain['billing_entity'] = '';
                $rltmain['reason_of_booking'] = '';
                    
                foreach($bookings as $booking){
                    if(!empty($booking['billing_entity']) && $booking['billing_entity'] != ''){
                        $rltmain['billing_entity'] = $booking['billing_entity'];
                    }
                        
                    if(!empty($booking['assessment_code']) && $booking['assessment_code'] != ''){
                        $rltmain['assessment_code'] = $booking['assessment_code'];
                    }
                        
                    if(!empty($booking['reason_of_booking']) && $booking['reason_of_booking'] != ''){
                        $rltmain['reason_of_booking'] = $booking['reason_of_booking'];
                    }
                        
                }
                
                $people_id = $rltmain['people_id'];
                    
                $oes = array();

                $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
                    FROM people `p`
                    INNER JOIN users `u` ON p.user_id = u.id 
                    INNER JOIN admins `a` ON p.admin_id = a.id 
                    left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
                    LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$people_id'");
                                
                $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                $oes[] = $rlt_p;
                
                // print_r($bookings);die;
                
                if ($sms_sender_id == '5'){
                    $mail_body = ctMasterBookingCancelled($rltmain,$bookings, $oes, $rltmain['user_name'],'Employee',$reason,$email_content_details);
                    
                    if(empty($email_content_details['cc_emails']))
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['user_email'], "$master_booking_ref | Trip Booking Cancelled", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                }
                

                //Email to Employees
                if ($sms_sender_id == '5'){
                    $mail_body = ctMasterBookingCancelled($rltmain,$bookings, $oes, $rltmain["people_name"],'Employee',$reason,$email_content_details);
                            
                    if(empty($email_content_details['cc_emails'])){
                        if($rltmain['people_email'] != $rltmain['user_email'])
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['people_email'], "$master_booking_ref | Trip Booking Cancelled", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }else{
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['people_email'], "$master_booking_ref | Trip Booking Cancelled", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                
                if($sms_sender_id == '5'){
                    if($is_whatsapp_sent){
                        
                        $remainingBookingStr = implode(',', $booking_ids);
                        
                        $dynamicData2 = [$people_name,$master_booking_ref,$remainingBookingStr,$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($people_contact,'master_cancelled ', $dynamicData2);
                    }
                }
                
            }
            

            $result = array('message' => 'Selected Bookings Cancelled Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
            
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function acceptAuthtwoMasterBooking()
    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthtwo($token_id);

        $master_booking_id = $this->_request['master_booking_id'];
        
        $bookings=[];

        try {
            $sql = mysqli_query($this->db, "Select *,'hotel' as module,ass_code as assessment_code,reason_booking as reason_of_booking from hotel_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_employee = $rlt['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlt;
                        $booking_id = $rlt['id'];
                        mysqli_query($this->db,"UPDATE hotel_bookings set status_auth2 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='Approved' where id = '$booking_id'");
                    }
                }
            }
            
            $sqlflight = mysqli_query($this->db, "Select *,'flight' as module from flight_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlflight) > 0) {
                while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                    $status_employee = $rltflight['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltflight;
                        $flight_booking_id = $rltflight['id'];
                        $status = 'Approved';
                        mysqli_query($this->db,"UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 2', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status' where id ='$flight_booking_id'");
                    }
                }
            }
            
            $sqlbus = mysqli_query($this->db, "Select *,'bus' as module from bus_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlbus) > 0) {
                while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                    $status_employee = $rltbus['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltbus;
                        $bus_booking_id = $rltbus['id'];
                        mysqli_query($this->db,"UPDATE bus_bookings set status_auth2 = '1', auth_accept_time=now() where id = '$bus_booking_id'");
                    }
                }
            }
            
            $sqltrain = mysqli_query($this->db, "Select *,'train' as module from train_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltrain) > 0) {
                while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                    $status_employee = $rlttrain['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlttrain;
                        $train_booking_id = $rlttrain['id'];
                        mysqli_query($this->db,"UPDATE train_bookings set status_auth2 = '1', auth_accept_time=now() where id = '$train_booking_id'");
                    }
                }
            }
            
            
            $sqltaxi = mysqli_query($this->db, "Select tx.*,'taxi' as module,tx.ass_code as assessment_code,tx.reason_booking as reason_of_booking,r.package_name,tt.name as car_type_name 
            from bookings tx
            left join rates `r` on tx.rate_id = r.id
            left join taxi_types `tt` on tx.taxi_type_id = tt.id
            where tx.journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltaxi) > 0) {
                while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                    
                    $status_employee = $rlttaxi['status_employee'];
                    if($status_employee != 2){
                        $tour_type = $rlttaxi['tour_type'];
                            
                        if ($tour_type == '0') {
                            $rlttaxi['trip'] = 'Radio Taxi';
                            $rlttaxi['package'] = 'Pick-Drop';
                        } elseif ($tour_type == '1') {
                            $rlttaxi['trip'] = 'Local Package';
                            $rlttaxi['package'] = $rlttaxi['package_name'];
                        } else {
                            $rlttaxi['trip'] = 'Outstation';
                            $rlttaxi['package'] = $rlttaxi['days'] . " Days";
                        }
                            
                            
                        if ($tour_type == '0') {
                            $rlttaxi['car_type'] = 'Radio Taxi';
                        } else {
                            $rlttaxi['car_type'] = $rlttaxi['car_type_name'];
                        }
                        
                        $bookings[] = $rlttaxi;
                        $taxi_booking_id = $rlttaxi['id'];
                        mysqli_query($this->db,"UPDATE bookings set status_auth2 = '1', approved_date=now() where id = '$taxi_booking_id'");
                    }
                }
            }
            
            
            usort($bookings, function ($a, $b) {
                return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
            });
            
            
            
            // print_r($bookings);die;
            
            
            if($master_booking_id){
                $query = "SELECT mb.*,a.sms_sender_id,a.is_whatsapp_sent,ga.name as approver2_name,ga.email approver2_email,ga.contact_no approver2_contact,
                sga.name as approver1_name,sga.email approver1_email,sga.contact_no approver1_contact,u.user_cid,u.user_name,u.email as user_email,u.user_contact,p.people_name,p.people_email,p.id as people_id
                from master_bookings mb
                INNER join admins a on a.id = mb.admin_id
                left join people p on p.id = mb.people_id
                INNER join subgroups `sg` on p.subgroup_id = sg.id
                INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                INNER join users `u` on p.user_id = u.id
				INNER join `groups` `g` on p.group_id = g.id
    			INNER join group_authenticater `ga` on ga.id = g.authenticater_id
                where mb.id='$master_booking_id'
                group by mb.id ";
                
                $sql = mysqli_query($this->db, $query);

                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $master_booking_reference = $rlt['master_booking_id'];
                    $sms_sender_id = $rlt['sms_sender_id'];
                    $is_whatsapp_sent = $rlt['is_whatsapp_sent'];
                    $admin_id = $rlt['admin_id'];
                    
                    
                    $rlt['assessment_code'] = '';
                    $rlt['billing_entity'] = '';
                    $rlt['reason_of_booking'] = '';
                    
                    foreach($bookings as $booking){
                        if(!empty($booking['billing_entity']) && $booking['billing_entity'] != ''){
                            $rlt['billing_entity'] = $booking['billing_entity'];
                        }
                        
                        if(!empty($booking['assessment_code']) && $booking['assessment_code'] != ''){
                            $rlt['assessment_code'] = $booking['assessment_code'];
                        }
                        
                        if(!empty($booking['reason_of_booking']) && $booking['reason_of_booking'] != ''){
                            $rlt['reason_of_booking'] = $booking['reason_of_booking'];
                        }
                        
                    }
                    
                    $people_id = $rlt['people_id'];
                    
                    $oes = array();

                    $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
                        FROM people `p`
                        INNER JOIN users `u` ON p.user_id = u.id 
                        INNER JOIN admins `a` ON p.admin_id = a.id 
                        left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
                        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$people_id'");
                                
                        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                        $oes[] = $rlt_p;
                    
                    // print_r($oes);die;
            
            
                    if ($sms_sender_id == '5'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctMasterBookingApproved($rlt,$bookings,$rlt['approver2_name'], $oes, 'spoc', $rlt['user_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['user_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }

                    if ($sms_sender_id == '5'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctMasterBookingApproved($rlt,$bookings,$rlt['approver2_name'], $oes, 'Employee',  $rlt['people_name'],$email_content_details);
                        
                        $cc_emails = [];
                        
                        foreach ($bookings as $booking) {
                            switch ($booking['module']) {
                                case 'taxi':
                                    $cc_emails[] = 'cab@cotrav.co';
                                    break;
                                case 'bus':
                                case 'train':
                                    $cc_emails[] = 'bus-train@cotrav.co';
                                    break;
                                case 'hotel':
                                    $cc_emails[] = 'hotel@cotrav.co';
                                    break;
                                case 'flight':
                                    $cc_emails[] = 'flight@cotrav.co';
                                    break;
                            }
                        }
                        
                        $cc_emails[] = 'parmod.yadav@cotrav.co';
                        $cc_emails[] = $rlt['approver1_email'];
                        
                        if (!empty($email_content_details['cc_emails'])) {
                            $existing_ccs = explode(',', $email_content_details['cc_emails']);
                            $cc_emails = array_merge($cc_emails, $existing_ccs);
                        }
                        
                        $unique_ccs = array_unique(array_map('trim', $cc_emails));
                        $cc_final = implode(',', $unique_ccs);
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($rlt['people_email'] != $rlt['user_email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['people_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_final,"","");
                        }else{
                            
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['people_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_final,"","");
                        }
                        
                    }
                    
                    
                        if ($sms_sender_id == '5'){
                            foreach($bookings as $booking){
                                $ref_no = $booking['reference_no'];
                                if($booking['module'] == 'taxi'){
                                    $dynamicData = ['cab',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('9625504125','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'bus'){
                                    $dynamicData = ['bus',$ref_no];
                                    
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'train'){
                                    $dynamicData = ['train',$ref_no];
            
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'hotel'){
                                    $dynamicData = ['hotel',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'flight'){
                                    $dynamicData = ['flight',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }
                                
                            }
                        }
                }
                    
            }   
            

            $result = array('master_booking_id' => $master_booking_id, 'message' => 'Booking Accepted Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function acceptAuthoneMasterBooking()
    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthone($token_id);

        $master_booking_id = $this->_request['master_booking_id'];
        
        $bookings=[];

        try {
            $sql = mysqli_query($this->db, "Select *,'hotel' as module,ass_code as assessment_code,reason_booking as reason_of_booking from hotel_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_employee = $rlt['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlt;
                        $booking_id = $rlt['id'];
                        mysqli_query($this->db,"UPDATE hotel_bookings set status_auth1 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='Approved' where id =  '$booking_id'");
                    }
                }
            }
            
            $sqlflight = mysqli_query($this->db, "Select *,'flight' as module from flight_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlflight) > 0) {
                while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                    $status_employee = $rltflight['status_employee'];
                    if($status_employee != 2){
                        $flight_booking_id = $rltflight['id'];
                        $bookings[] = $rltflight;
                        $status = 'Approved';
                        mysqli_query($this->db,"UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 1', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status' where id ='$flight_booking_id'");
                    }
                }
            }
            
            $sqlbus = mysqli_query($this->db, "Select *,'bus' as module from bus_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlbus) > 0) {
                while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                    $status_employee = $rltbus['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltbus;
                        $bus_booking_id = $rltbus['id'];
                        mysqli_query($this->db,"UPDATE bus_bookings set status_auth1 = '1', auth_accept_time=now() where id = '$bus_booking_id'");
                    }
                }
            }
            
            $sqltrain = mysqli_query($this->db, "Select *,'train' as module from train_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltrain) > 0) {
                while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                    $status_employee = $rlttrain['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlttrain;
                        $train_booking_id = $rlttrain['id'];
                        mysqli_query($this->db,"UPDATE train_bookings set status_auth1 = '1', auth_accept_time=now() where id = '$train_booking_id'");
                    }
                }
            }
            
            
            $sqltaxi = mysqli_query($this->db, "Select tx.*,'taxi' as module,tx.ass_code as assessment_code,tx.reason_booking as reason_of_booking,r.package_name,tt.name as car_type_name 
            from bookings tx
            left join rates `r` on tx.rate_id = r.id
            left join taxi_types `tt` on tx.taxi_type_id = tt.id
            where tx.journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltaxi) > 0) {
                while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                    
                    $status_employee = $rlttaxi['status_employee'];
                    if($status_employee != 2){
                        $tour_type = $rlttaxi['tour_type'];
                            
                        if ($tour_type == '0') {
                            $rlttaxi['trip'] = 'Radio Taxi';
                            $rlttaxi['package'] = 'Pick-Drop';
                        } elseif ($tour_type == '1') {
                            $rlttaxi['trip'] = 'Local Package';
                            $rlttaxi['package'] = $rlttaxi['package_name'];
                        } else {
                            $rlttaxi['trip'] = 'Outstation';
                            $rlttaxi['package'] = $rlttaxi['days'] . " Days";
                        }
                            
                            
                        if ($tour_type == '0') {
                            $rlttaxi['car_type'] = 'Radio Taxi';
                        } else {
                            $rlttaxi['car_type'] = $rlttaxi['car_type_name'];
                        }
                        
                        $bookings[] = $rlttaxi;
                        $taxi_booking_id = $rlttaxi['id'];
                        mysqli_query($this->db,"UPDATE bookings set status_auth1 = '1', approved_date=now() where id = '$taxi_booking_id'");
                    }
                }
            }
            
            
            usort($bookings, function ($a, $b) {
                return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
            });
            
            
            
            // print_r($bookings);die;
            
            
            if($master_booking_id){
                $query = "SELECT mb.*,a.sms_sender_id,a.is_whatsapp_sent,ga.name as approver2_name,ga.email approver2_email,ga.contact_no approver2_contact,
                sga.name as approver1_name,sga.email approver1_email,sga.contact_no approver1_contact,u.user_cid,u.user_name,u.email as user_email,u.user_contact,p.people_name,p.people_email,p.id as people_id
                from master_bookings mb
                INNER join admins a on a.id = mb.admin_id
                left join people p on p.id = mb.people_id
                INNER join subgroups `sg` on p.subgroup_id = sg.id
                INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                INNER join users `u` on p.user_id = u.id
				INNER join `groups` `g` on p.group_id = g.id
    			INNER join group_authenticater `ga` on ga.id = g.authenticater_id
                where mb.id='$master_booking_id'
                group by mb.id ";
                
                $sql = mysqli_query($this->db, $query);

                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $master_booking_reference = $rlt['master_booking_id'];
                    $sms_sender_id = $rlt['sms_sender_id'];
                    $is_whatsapp_sent = $rlt['is_whatsapp_sent'];
                    $admin_id = $rlt['admin_id'];
                    
                    
                    $rlt['assessment_code'] = '';
                    $rlt['billing_entity'] = '';
                    $rlt['reason_of_booking'] = '';
                    
                    foreach($bookings as $booking){
                        if(!empty($booking['billing_entity']) && $booking['billing_entity'] != ''){
                            $rlt['billing_entity'] = $booking['billing_entity'];
                        }
                        
                        if(!empty($booking['assessment_code']) && $booking['assessment_code'] != ''){
                            $rlt['assessment_code'] = $booking['assessment_code'];
                        }
                        
                        if(!empty($booking['reason_of_booking']) && $booking['reason_of_booking'] != ''){
                            $rlt['reason_of_booking'] = $booking['reason_of_booking'];
                        }
                        
                    }
                    
                    $people_id = $rlt['people_id'];
                    
                    $oes = array();

                    $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
                        FROM people `p`
                        INNER JOIN users `u` ON p.user_id = u.id 
                        INNER JOIN admins `a` ON p.admin_id = a.id 
                        left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
                        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$people_id'");
                                
                        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                        $oes[] = $rlt_p;
                    
                    // print_r($oes);die;
            
            
                    if ($sms_sender_id == '5'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctMasterBookingApproved($rlt,$bookings,$rlt['approver1_name'], $oes, 'spoc', $rlt['user_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['user_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }

                    if ($sms_sender_id == '5'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctMasterBookingApproved($rlt,$bookings,$rlt['approver1_name'], $oes, 'Employee',  $rlt['people_name'],$email_content_details);
                        
                        $cc_emails = [];
                        
                        foreach ($bookings as $booking) {
                            switch ($booking['module']) {
                                case 'taxi':
                                    $cc_emails[] = 'cab@cotrav.co';
                                    break;
                                case 'bus':
                                case 'train':
                                    $cc_emails[] = 'bus-train@cotrav.co';
                                    break;
                                case 'hotel':
                                    $cc_emails[] = 'hotel@cotrav.co';
                                    break;
                                case 'flight':
                                    $cc_emails[] = 'flight@cotrav.co';
                                    break;
                            }
                        }
                        
                        $cc_emails[] = 'parmod.yadav@cotrav.co';
                        $cc_emails[] = $rlt['approver1_email'];
                        
                        if (!empty($email_content_details['cc_emails'])) {
                            $existing_ccs = explode(',', $email_content_details['cc_emails']);
                            $cc_emails = array_merge($cc_emails, $existing_ccs);
                        }
                        
                        $unique_ccs = array_unique(array_map('trim', $cc_emails));
                        $cc_final = implode(',', $unique_ccs);
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($rlt['people_email'] != $rlt['user_email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['people_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_final,"","");
                        }else{
                            
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['people_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_final,"","");
                        }
                        
                    }
                    
                        if ($sms_sender_id == '5'){
                            foreach($bookings as $booking){
                                $ref_no = $booking['reference_no'];
                                if($booking['module'] == 'taxi'){
                                    $dynamicData = ['cab',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('9625504125','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'bus'){
                                    $dynamicData = ['bus',$ref_no];
                                    
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'train'){
                                    $dynamicData = ['train',$ref_no];
            
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'hotel'){
                                    $dynamicData = ['hotel',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'flight'){
                                    $dynamicData = ['flight',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }
                                
                            }
                        }
                }
                    
            }      
                

            $result = array('master_booking_id' => $master_booking_id, 'message' => 'Booking Accepted Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    private function acceptAuthAdminMasterBooking()
    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);
        
        $admin_id = $admin['admin_id'];

        $master_booking_id = $this->_request['master_booking_id'];
        
        $reason = $this->_request['reason'];
        
        $bookings=[];

        try {
            $sql = mysqli_query($this->db, "Select *,'hotel' as module,ass_code as assessment_code,reason_booking as reason_of_booking from hotel_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_employee = $rlt['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlt;
                        $booking_id = $rlt['id'];
                        mysqli_query($this->db,"UPDATE hotel_bookings set status_auth1 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='Approved',admin_approve_by='$admin_id',admin_approver_reason='$reason' where id =  '$booking_id'");
                    }
                }
            }
            
            $sqlflight = mysqli_query($this->db, "Select *,'flight' as module from flight_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlflight) > 0) {
                while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                    $status_employee = $rltflight['status_employee'];
                    if($status_employee != 2){
                        $flight_booking_id = $rltflight['id'];
                        $bookings[] = $rltflight;
                        $status = 'Approved';
                        mysqli_query($this->db,"UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 1', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status',admin_approve_by='$admin_id',admin_approver_reason='$reason' where id ='$flight_booking_id'");
                    }
                }
            }
            
            $sqlbus = mysqli_query($this->db, "Select *,'bus' as module from bus_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlbus) > 0) {
                while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                    $status_employee = $rltbus['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltbus;
                        $bus_booking_id = $rltbus['id'];
                        mysqli_query($this->db,"UPDATE bus_bookings set status_auth1 = '1', auth_accept_time=now(),admin_approve_by='$admin_id',admin_approver_reason='$reason' where id = '$bus_booking_id'");
                    }
                }
            }
            
            $sqltrain = mysqli_query($this->db, "Select *,'train' as module from train_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltrain) > 0) {
                while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                    $status_employee = $rlttrain['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlttrain;
                        $train_booking_id = $rlttrain['id'];
                        mysqli_query($this->db,"UPDATE train_bookings set status_auth1 = '1', auth_accept_time=now(),admin_approve_by='$admin_id',admin_approver_reason='$reason' where id = '$train_booking_id'");
                    }
                }
            }
            
            
            $sqltaxi = mysqli_query($this->db, "Select tx.*,'taxi' as module,tx.ass_code as assessment_code,tx.reason_booking as reason_of_booking,r.package_name,tt.name as car_type_name 
            from bookings tx
            left join rates `r` on tx.rate_id = r.id
            left join taxi_types `tt` on tx.taxi_type_id = tt.id
            where tx.journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltaxi) > 0) {
                while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                    
                    $status_employee = $rlttaxi['status_employee'];
                    if($status_employee != 2){
                        $tour_type = $rlttaxi['tour_type'];
                            
                        if ($tour_type == '0') {
                            $rlttaxi['trip'] = 'Radio Taxi';
                            $rlttaxi['package'] = 'Pick-Drop';
                        } elseif ($tour_type == '1') {
                            $rlttaxi['trip'] = 'Local Package';
                            $rlttaxi['package'] = $rlttaxi['package_name'];
                        } else {
                            $rlttaxi['trip'] = 'Outstation';
                            $rlttaxi['package'] = $rlttaxi['days'] . " Days";
                        }
                            
                            
                        if ($tour_type == '0') {
                            $rlttaxi['car_type'] = 'Radio Taxi';
                        } else {
                            $rlttaxi['car_type'] = $rlttaxi['car_type_name'];
                        }
                        
                        $bookings[] = $rlttaxi;
                        $taxi_booking_id = $rlttaxi['id'];
                        mysqli_query($this->db,"UPDATE bookings set status_auth1 = '1', approved_date=now(),admin_approve_by='$admin_id',admin_approver_reason='$reason' where id = '$taxi_booking_id'");
                    }
                }
            }
            
            
            usort($bookings, function ($a, $b) {
                return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
            });
            
            
            
            // print_r($bookings);die;
            
            
            if($master_booking_id){
                $query = "SELECT mb.*,a.sms_sender_id,a.is_whatsapp_sent,ga.name as approver2_name,ga.email approver2_email,ga.contact_no approver2_contact,
                sga.name as approver1_name,sga.email approver1_email,sga.contact_no approver1_contact,u.user_cid,u.user_name,u.email as user_email,u.user_contact,p.people_name,p.people_email,p.id as people_id
                from master_bookings mb
                INNER join admins a on a.id = mb.admin_id
                left join people p on p.id = mb.people_id
                INNER join subgroups `sg` on p.subgroup_id = sg.id
                INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                INNER join users `u` on p.user_id = u.id
				INNER join `groups` `g` on p.group_id = g.id
    			INNER join group_authenticater `ga` on ga.id = g.authenticater_id
                where mb.id='$master_booking_id'
                group by mb.id ";
                
                $sql = mysqli_query($this->db, $query);

                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $master_booking_reference = $rlt['master_booking_id'];
                    $sms_sender_id = $rlt['sms_sender_id'];
                    $is_whatsapp_sent = $rlt['is_whatsapp_sent'];
                    $admin_id = $rlt['admin_id'];
                    
                    
                    $rlt['assessment_code'] = '';
                    $rlt['billing_entity'] = '';
                    $rlt['reason_of_booking'] = '';
                    
                    foreach($bookings as $booking){
                        if(!empty($booking['billing_entity']) && $booking['billing_entity'] != ''){
                            $rlt['billing_entity'] = $booking['billing_entity'];
                        }
                        
                        if(!empty($booking['assessment_code']) && $booking['assessment_code'] != ''){
                            $rlt['assessment_code'] = $booking['assessment_code'];
                        }
                        
                        if(!empty($booking['reason_of_booking']) && $booking['reason_of_booking'] != ''){
                            $rlt['reason_of_booking'] = $booking['reason_of_booking'];
                        }
                        
                    }
                    
                    $people_id = $rlt['people_id'];
                    
                    $oes = array();

                    $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
                        FROM people `p`
                        INNER JOIN users `u` ON p.user_id = u.id 
                        INNER JOIN admins `a` ON p.admin_id = a.id 
                        left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
                        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$people_id'");
                                
                        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                        $oes[] = $rlt_p;
                    
                    // print_r($oes);die;
            
            
                    if ($sms_sender_id == '5'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctMasterBookingApproved($rlt,$bookings,$rlt['approver1_name'], $oes, 'spoc', $rlt['user_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['user_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }

                    if ($sms_sender_id == '5'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctMasterBookingApproved($rlt,$bookings,$rlt['approver1_name'], $oes, 'Employee',  $rlt['people_name'],$email_content_details);
                        
                        $cc_emails = [];
                        
                        foreach ($bookings as $booking) {
                            switch ($booking['module']) {
                                case 'taxi':
                                    $cc_emails[] = 'cab@cotrav.co';
                                    break;
                                case 'bus':
                                case 'train':
                                    $cc_emails[] = 'bus-train@cotrav.co';
                                    break;
                                case 'hotel':
                                    $cc_emails[] = 'hotel@cotrav.co';
                                    break;
                                case 'flight':
                                    $cc_emails[] = 'flight@cotrav.co';
                                    break;
                            }
                        }
                        
                        $cc_emails[] = 'parmod.yadav@cotrav.co';
                        $cc_emails[] = $rlt['approver1_email'];
                        
                        if (!empty($email_content_details['cc_emails'])) {
                            $existing_ccs = explode(',', $email_content_details['cc_emails']);
                            $cc_emails = array_merge($cc_emails, $existing_ccs);
                        }
                        
                        $unique_ccs = array_unique(array_map('trim', $cc_emails));
                        $cc_final = implode(',', $unique_ccs);
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($rlt['people_email'] != $rlt['user_email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['people_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_final,"","");
                        }else{
                            
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['people_email'], "$master_booking_reference | Trip Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_final,"","");
                        }
                        
                    }
                    
                    
                        if ($sms_sender_id == '5'){
                            foreach($bookings as $booking){
                                $ref_no = $booking['reference_no'];
                                if($booking['module'] == 'taxi'){
                                    $dynamicData = ['cab',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('9625504125','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'bus'){
                                    $dynamicData = ['bus',$ref_no];
                                    
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'train'){
                                    $dynamicData = ['train',$ref_no];
            
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'hotel'){
                                    $dynamicData = ['hotel',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }else if($booking['module'] == 'flight'){
                                    $dynamicData = ['flight',$ref_no];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }
                                
                            }
                        }
                }
                    
            }      
                

            $result = array('master_booking_id' => $master_booking_id, 'message' => 'Booking Accepted Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    private function rejectAuthtwoMasterBooking()
    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthtwo($token_id);

        $master_booking_id = $this->_request['master_booking_id'];
        
        $reason = $this->_request['reason_cancel'];
        
        $booking_ids = [];
        
        $bookings = [];

        try {
            $sql = mysqli_query($this->db, "Select *,'hotel' as module,ass_code as assessment_code,reason_booking as reason_of_booking from hotel_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_employee = $rlt['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlt;
                        $booking_id = $rlt['id'];
                        $booking_reference = $rlt['reference_no'];
                        $booking_ids[] = $booking_reference; 
                        mysqli_query($this->db,"UPDATE hotel_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
                    }
                }
            }
            
            $sqlflight = mysqli_query($this->db, "Select *,'flight' as module from flight_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlflight) > 0) {
                while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                    $status_employee = $rltflight['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltflight;
                        $flight_booking_id = $rltflight['id'];
                        $flight_reference = $rltflight['reference_no'];
                        $booking_ids[] = $flight_reference;
                        mysqli_query($this->db,"UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver', rejected_by='Approver 2' where id ='$flight_booking_id'");
                    }
                }
            }
            
            $sqlbus = mysqli_query($this->db, "Select *,'bus' as module from bus_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlbus) > 0) {
                while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                    $status_employee = $rltbus['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltbus;
                        $bus_booking_id = $rltbus['id'];
                        $bus_reference = $rltbus['reference_no'];
                        $booking_ids[] = $bus_reference;
                        mysqli_query($this->db,"UPDATE bus_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$bus_booking_id'");
                    }
                }
            }
            
            $sqltrain = mysqli_query($this->db, "Select *,'train' as module from train_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltrain) > 0) {
                while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                    $status_employee = $rlttrain['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlttrain;
                        $train_booking_id = $rlttrain['id'];
                        $train_reference = $rlttrain['reference_no'];
                        $booking_ids[] = $train_reference;
                        mysqli_query($this->db,"UPDATE train_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$train_booking_id'");
                    }
                }
            }
            
            
            $sqltaxi = mysqli_query($this->db, "Select tx.*,'taxi' as module,tx.ass_code as assessment_code,tx.reason_booking as reason_of_booking,r.package_name,tt.name as car_type_name 
            from bookings tx
            left join rates `r` on tx.rate_id = r.id
            left join taxi_types `tt` on tx.taxi_type_id = tt.id
            where tx.journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltaxi) > 0) {
                while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                    $status_employee = $rlttaxi['status_employee'];
                    if($status_employee != 2){
                        
                        $tour_type = $rlttaxi['tour_type'];
                            
                        if ($tour_type == '0') {
                            $rlttaxi['trip'] = 'Radio Taxi';
                            $rlttaxi['package'] = 'Pick-Drop';
                        } elseif ($tour_type == '1') {
                            $rlttaxi['trip'] = 'Local Package';
                            $rlttaxi['package'] = $rlttaxi['package_name'];
                        } else {
                            $rlttaxi['trip'] = 'Outstation';
                            $rlttaxi['package'] = $rlttaxi['days'] . " Days";
                        }
                            
                            
                        if ($tour_type == '0') {
                            $rlttaxi['car_type'] = 'Radio Taxi';
                        } else {
                            $rlttaxi['car_type'] = $rlttaxi['car_type_name'];
                        }
                        
                        $bookings[] = $rlttaxi;
                        $taxi_booking_id = $rlttaxi['id'];
                        $taxi_reference = $rlttaxi['reference_no'];
                        $booking_ids[] = $taxi_reference;
                        mysqli_query($this->db,"UPDATE bookings set status_auth2 = '2', cancel_reason = '$reason', rejected_date=now() where id = '$taxi_booking_id'");
                        mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$taxi_booking_id' and is_corporate = 1");
                    }
                }
            }
            
            usort($bookings, function ($a, $b) {
                return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
            });
            
           
            
            
            $sqlmain = mysqli_query($this->db, "Select mb.*,a.sms_sender_id,a.is_whatsapp_sent,p.people_name,p.people_contact,p.people_email,
            u.user_name,u.user_contact,u.email as user_email,ga.name as approver2_name,ga.email approver2_email,ga.contact_no approver2_contact,
            sga.name as approver1_name,sga.email approver1_email,sga.contact_no approver1_contact,p.id as people_id
            from master_bookings mb 
            INNER join admins a on a.id = mb.admin_id
            left join people p on p.id = mb.people_id
            INNER join subgroups `sg` on p.subgroup_id = sg.id
            INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
            INNER join users `u` on p.user_id = u.id
			INNER join `groups` `g` on p.group_id = g.id
    		INNER join group_authenticater `ga` on ga.id = g.authenticater_id
            where mb.id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlmain) > 0) {
                $rltmain = mysqli_fetch_array($sqlmain, MYSQLI_ASSOC);
                $admin_id = $rltmain['admin_id'];
                $sms_sender_id = $rltmain['sms_sender_id'];
                $is_whatsapp_sent = $rltmain['is_whatsapp_sent'];
                
                $people_name = $rltmain['people_name'];
                $people_contact = $rltmain['people_contact'];
                $people_email = $rltmain['people_email'];
                $user_name = $rltmain['user_name'];
                $user_contact = $rltmain['user_contact'];
                $user_email = $rltmain['user_email'];
                
                $master_booking_ref = $rltmain['master_booking_id'];
                
                $email_content_details = $this->getEmailContentData($admin_id);
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                $rltmain['assessment_code'] = '';
                $rltmain['billing_entity'] = '';
                $rltmain['reason_of_booking'] = '';
                    
                foreach($bookings as $booking){
                    if(!empty($booking['billing_entity']) && $booking['billing_entity'] != ''){
                        $rltmain['billing_entity'] = $booking['billing_entity'];
                    }
                        
                    if(!empty($booking['assessment_code']) && $booking['assessment_code'] != ''){
                        $rltmain['assessment_code'] = $booking['assessment_code'];
                    }
                        
                    if(!empty($booking['reason_of_booking']) && $booking['reason_of_booking'] != ''){
                        $rltmain['reason_of_booking'] = $booking['reason_of_booking'];
                    }
                        
                }
                
                $people_id = $rltmain['people_id'];
                    
                $oes = array();

                $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
                    FROM people `p`
                    INNER JOIN users `u` ON p.user_id = u.id 
                    INNER JOIN admins `a` ON p.admin_id = a.id 
                    left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
                    LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$people_id'");
                                
                $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                $oes[] = $rlt_p;
                
                if ($sms_sender_id == '5'){
                    $mail_body = ctMasterBookingRejected($rltmain,$bookings, $oes, $rltmain['user_name'],$rltmain['approver2_name'],$reason,$email_content_details);
                    
                    if(empty($email_content_details['cc_emails']))
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['user_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                }
                

                //Email to Employees
                if ($sms_sender_id == '5'){
                    $mail_body = ctMasterBookingRejected($rltmain,$bookings, $oes, $rltmain["people_name"],$rltmain['approver2_name'],$reason,$email_content_details);
                            
                    if(empty($email_content_details['cc_emails'])){
                        if($rltmain['people_email'] != $rltmain['user_email'])
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['people_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }else{
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['people_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                
                if($sms_sender_id == '5'){
                    if($is_whatsapp_sent){
                        
                        $remainingBookingStr = implode(',', $booking_ids);
                        
                        $dynamicData1 = [$user_name,$master_booking_ref,$remainingBookingStr,$support_number,$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($user_contact,'master_rejected', $dynamicData1);
                        
                                        
                        $dynamicData2 = [$people_name,$master_booking_ref,$remainingBookingStr,$support_number,$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($people_contact,'master_rejected', $dynamicData2);
                    }
                }
                
            }
            

            $result = array('master_booking_id' => $master_booking_ref, 'message' => 'Booking Rejected Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function rejectAuthoneMasterBooking()
    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthone($token_id);

        $master_booking_id = $this->_request['master_booking_id'];
        
        $reason = $this->_request['reason_cancel'];
        
        $booking_ids = [];
        
        $bookings = [];

        try {
            
            
            $sql = mysqli_query($this->db, "Select *,'hotel' as module,ass_code as assessment_code,reason_booking as reason_of_booking from hotel_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_employee = $rlt['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlt;
                        $booking_id = $rlt['id'];
                        $booking_reference = $rlt['reference_no'];
                        $booking_ids[] = $booking_reference; 
                        mysqli_query($this->db,"UPDATE hotel_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id ='$booking_id'");
                    }
                }
            }
            
            $sqlflight = mysqli_query($this->db, "Select *,'flight' as module  from flight_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlflight) > 0) {
                while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                    $status_employee = $rltflight['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltflight;
                        $flight_booking_id = $rltflight['id'];
                        $flight_reference = $rltflight['reference_no'];
                        $booking_ids[] = $flight_reference; 
                        mysqli_query($this->db,"UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver', rejected_by = 'Approver 1' where id = '$flight_booking_id'");
                    }
                }
            }
            
            $sqlbus = mysqli_query($this->db, "Select *,'bus' as module  from bus_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlbus) > 0) {
                while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                    $status_employee = $rltbus['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltbus;
                        $bus_booking_id = $rltbus['id'];
                        $bus_reference = $rltbus['reference_no'];
                        $booking_ids[] = $bus_reference;
                        mysqli_query($this->db,"UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$bus_booking_id'");
                    }
                }
            }
            
            $sqltrain = mysqli_query($this->db, "Select *,'train' as module from train_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltrain) > 0) {
                while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                    $status_employee = $rlttrain['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlttrain;
                        $train_booking_id = $rlttrain['id'];
                        $train_reference = $rlttrain['reference_no'];
                        $booking_ids[] = $train_reference;
                        mysqli_query($this->db,"UPDATE train_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$train_booking_id'");
                    }
                }
            }
            
            
            $sqltaxi = mysqli_query($this->db, "Select tx.*,'taxi' as module,tx.ass_code as assessment_code,tx.reason_booking as reason_of_booking,r.package_name,tt.name as car_type_name 
            from bookings tx
            left join rates `r` on tx.rate_id = r.id
            left join taxi_types `tt` on tx.taxi_type_id = tt.id
            where tx.journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltaxi) > 0) {
                while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                    
                    $status_employee = $rlttaxi['status_employee'];
                    if($status_employee != 2){
                        $tour_type = $rlttaxi['tour_type'];
                            
                        if ($tour_type == '0') {
                            $rlttaxi['trip'] = 'Radio Taxi';
                            $rlttaxi['package'] = 'Pick-Drop';
                        } elseif ($tour_type == '1') {
                            $rlttaxi['trip'] = 'Local Package';
                            $rlttaxi['package'] = $rlttaxi['package_name'];
                        } else {
                            $rlttaxi['trip'] = 'Outstation';
                            $rlttaxi['package'] = $rlttaxi['days'] . " Days";
                        }
                            
                            
                        if ($tour_type == '0') {
                            $rlttaxi['car_type'] = 'Radio Taxi';
                        } else {
                            $rlttaxi['car_type'] = $rlttaxi['car_type_name'];
                        }
                        $bookings[] = $rlttaxi;
                        $taxi_booking_id = $rlttaxi['id'];
                        $taxi_reference = $rlttaxi['reference_no'];
                        $booking_ids[] = $taxi_reference;
                        mysqli_query($this->db,"UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason', rejected_date=now() where id = '$taxi_booking_id'");
                        
                        mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$taxi_booking_id' and is_corporate = 1");
                    }
                }
            }
            
            
            usort($bookings, function ($a, $b) {
                return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
            });
            
            $sqlmain = mysqli_query($this->db, "Select mb.*,a.sms_sender_id,a.is_whatsapp_sent,p.people_name,p.people_contact,p.people_email,
            u.user_name,u.user_contact,u.email as user_email,ga.name as approver2_name,ga.email approver2_email,ga.contact_no approver2_contact,
            sga.name as approver1_name,sga.email approver1_email,sga.contact_no approver1_contact,p.id as people_id
            from master_bookings mb 
            INNER join admins a on a.id = mb.admin_id
            left join people p on p.id = mb.people_id
            INNER join subgroups `sg` on p.subgroup_id = sg.id
            INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
            INNER join users `u` on p.user_id = u.id
			INNER join `groups` `g` on p.group_id = g.id
    		INNER join group_authenticater `ga` on ga.id = g.authenticater_id
            where mb.id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlmain) > 0) {
                $rltmain = mysqli_fetch_array($sqlmain, MYSQLI_ASSOC);
                $admin_id = $rltmain['admin_id'];
                $sms_sender_id = $rltmain['sms_sender_id'];
                $is_whatsapp_sent = $rltmain['is_whatsapp_sent'];
                
                $people_name = $rltmain['people_name'];
                $people_contact = $rltmain['people_contact'];
                $people_email = $rltmain['people_email'];
                $user_name = $rltmain['user_name'];
                $user_contact = $rltmain['user_contact'];
                $user_email = $rltmain['user_email'];
                
                $master_booking_ref = $rltmain['master_booking_id'];
                
                $email_content_details = $this->getEmailContentData($admin_id);
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                $rltmain['assessment_code'] = '';
                $rltmain['billing_entity'] = '';
                $rltmain['reason_of_booking'] = '';
                    
                foreach($bookings as $booking){
                    if(!empty($booking['billing_entity']) && $booking['billing_entity'] != ''){
                        $rltmain['billing_entity'] = $booking['billing_entity'];
                    }
                        
                    if(!empty($booking['assessment_code']) && $booking['assessment_code'] != ''){
                        $rltmain['assessment_code'] = $booking['assessment_code'];
                    }
                        
                    if(!empty($booking['reason_of_booking']) && $booking['reason_of_booking'] != ''){
                        $rltmain['reason_of_booking'] = $booking['reason_of_booking'];
                    }
                        
                }
                
                $people_id = $rltmain['people_id'];
                    
                $oes = array();

                $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
                    FROM people `p`
                    INNER JOIN users `u` ON p.user_id = u.id 
                    INNER JOIN admins `a` ON p.admin_id = a.id 
                    left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
                    LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$people_id'");
                                
                $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                $oes[] = $rlt_p;
                // print_r($rltmain);die;
               
                
                if ($sms_sender_id == '5'){
                    $mail_body = ctMasterBookingRejected($rltmain,$bookings, $oes, $rltmain['user_name'],$rltmain['approver1_name'],$reason,$email_content_details);
                     
                    if(empty($email_content_details['cc_emails']))
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['user_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                }
                

                //Email to Employees
                if ($sms_sender_id == '5'){
                    $mail_body = ctMasterBookingRejected($rltmain,$bookings, $oes, $rltmain["people_name"],$rltmain['approver1_name'],$reason,$email_content_details);
                            
                    if(empty($email_content_details['cc_emails'])){
                        if($rltmain['people_email'] != $rltmain['user_email'])
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['people_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }else{
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['people_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                
                
                if($sms_sender_id == '5'){
                    if($is_whatsapp_sent){
                        
                        $remainingBookingStr = implode(',', $booking_ids);
                        
                        $dynamicData1 = [$user_name,$master_booking_ref,$remainingBookingStr,$support_number,$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($user_contact,'master_rejected', $dynamicData1);
                        
                                        
                        $dynamicData2 = [$people_name,$master_booking_ref,$remainingBookingStr,$support_number,$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($people_contact,'master_rejected', $dynamicData2);
                    }
                }
                
            }
            
            $result = array('master_booking_id' => $master_booking_ref, 'message' => 'Booking Rejected Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    private function rejectAuthAdminMasterBooking()
    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);
        
        $admin_id = $admin['admin_id'];

        $master_booking_id = $this->_request['master_booking_id'];
        
        $reason = $this->_request['reason_cancel'];
        
        $booking_ids = [];
        
        $bookings = [];

        try {
            
            
            $sql = mysqli_query($this->db, "Select *,'hotel' as module,ass_code as assessment_code,reason_booking as reason_of_booking from hotel_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_employee = $rlt['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlt;
                        $booking_id = $rlt['id'];
                        $booking_reference = $rlt['reference_no'];
                        $booking_ids[] = $booking_reference; 
                        mysqli_query($this->db,"UPDATE hotel_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver',admin_reject_by='$admin_id',admin_reject_reason='$reason' where id ='$booking_id'");
                    }
                }
            }
            
            $sqlflight = mysqli_query($this->db, "Select *,'flight' as module  from flight_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlflight) > 0) {
                while ($rltflight = mysqli_fetch_array($sqlflight, MYSQLI_ASSOC)) {
                    $status_employee = $rltflight['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltflight;
                        $flight_booking_id = $rltflight['id'];
                        $flight_reference = $rltflight['reference_no'];
                        $booking_ids[] = $flight_reference; 
                        mysqli_query($this->db,"UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver', rejected_by = 'Approver 1',admin_reject_by='$admin_id',admin_reject_reason='$reason' where id = '$flight_booking_id'");
                    }
                }
            }
            
            $sqlbus = mysqli_query($this->db, "Select *,'bus' as module  from bus_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlbus) > 0) {
                while ($rltbus = mysqli_fetch_array($sqlbus, MYSQLI_ASSOC)) {
                    $status_employee = $rltbus['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rltbus;
                        $bus_booking_id = $rltbus['id'];
                        $bus_reference = $rltbus['reference_no'];
                        $booking_ids[] = $bus_reference;
                        mysqli_query($this->db,"UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),admin_reject_by='$admin_id',admin_reject_reason='$reason' where id = '$bus_booking_id'");
                    }
                }
            }
            
            $sqltrain = mysqli_query($this->db, "Select *,'train' as module from train_bookings where journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltrain) > 0) {
                while ($rlttrain = mysqli_fetch_array($sqltrain, MYSQLI_ASSOC)) {
                    $status_employee = $rlttrain['status_employee'];
                    if($status_employee != 2){
                        $bookings[] = $rlttrain;
                        $train_booking_id = $rlttrain['id'];
                        $train_reference = $rlttrain['reference_no'];
                        $booking_ids[] = $train_reference;
                        mysqli_query($this->db,"UPDATE train_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),admin_reject_by='$admin_id',admin_reject_reason='$reason' where id = '$train_booking_id'");
                    }
                }
            }
            
            
            $sqltaxi = mysqli_query($this->db, "Select tx.*,'taxi' as module,tx.ass_code as assessment_code,tx.reason_booking as reason_of_booking,r.package_name,tt.name as car_type_name 
            from bookings tx
            left join rates `r` on tx.rate_id = r.id
            left join taxi_types `tt` on tx.taxi_type_id = tt.id
            where tx.journey_id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqltaxi) > 0) {
                while ($rlttaxi = mysqli_fetch_array($sqltaxi, MYSQLI_ASSOC)) {
                    
                    $status_employee = $rlttaxi['status_employee'];
                    if($status_employee != 2){
                        $tour_type = $rlttaxi['tour_type'];
                            
                        if ($tour_type == '0') {
                            $rlttaxi['trip'] = 'Radio Taxi';
                            $rlttaxi['package'] = 'Pick-Drop';
                        } elseif ($tour_type == '1') {
                            $rlttaxi['trip'] = 'Local Package';
                            $rlttaxi['package'] = $rlttaxi['package_name'];
                        } else {
                            $rlttaxi['trip'] = 'Outstation';
                            $rlttaxi['package'] = $rlttaxi['days'] . " Days";
                        }
                            
                            
                        if ($tour_type == '0') {
                            $rlttaxi['car_type'] = 'Radio Taxi';
                        } else {
                            $rlttaxi['car_type'] = $rlttaxi['car_type_name'];
                        }
                        $bookings[] = $rlttaxi;
                        $taxi_booking_id = $rlttaxi['id'];
                        $taxi_reference = $rlttaxi['reference_no'];
                        $booking_ids[] = $taxi_reference;
                        mysqli_query($this->db,"UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason', rejected_date=now(),admin_reject_by='$admin_id',admin_reject_reason='$reason' where id = '$taxi_booking_id'");
                        
                        mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$taxi_booking_id' and is_corporate = 1");
                    }
                }
            }
            
            
            usort($bookings, function ($a, $b) {
                return $a['master_booking_sequence'] <=> $b['master_booking_sequence'];
            });
            
            $sqlmain = mysqli_query($this->db, "Select mb.*,a.sms_sender_id,a.is_whatsapp_sent,p.people_name,p.people_contact,p.people_email,
            u.user_name,u.user_contact,u.email as user_email,ga.name as approver2_name,ga.email approver2_email,ga.contact_no approver2_contact,
            sga.name as approver1_name,sga.email approver1_email,sga.contact_no approver1_contact,p.id as people_id
            from master_bookings mb 
            INNER join admins a on a.id = mb.admin_id
            left join people p on p.id = mb.people_id
            INNER join subgroups `sg` on p.subgroup_id = sg.id
            INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
            INNER join users `u` on p.user_id = u.id
			INNER join `groups` `g` on p.group_id = g.id
    		INNER join group_authenticater `ga` on ga.id = g.authenticater_id
            where mb.id = '$master_booking_id'");
            
            if (mysqli_num_rows($sqlmain) > 0) {
                $rltmain = mysqli_fetch_array($sqlmain, MYSQLI_ASSOC);
                $admin_id = $rltmain['admin_id'];
                $sms_sender_id = $rltmain['sms_sender_id'];
                $is_whatsapp_sent = $rltmain['is_whatsapp_sent'];
                
                $people_name = $rltmain['people_name'];
                $people_contact = $rltmain['people_contact'];
                $people_email = $rltmain['people_email'];
                $user_name = $rltmain['user_name'];
                $user_contact = $rltmain['user_contact'];
                $user_email = $rltmain['user_email'];
                
                $master_booking_ref = $rltmain['master_booking_id'];
                
                $email_content_details = $this->getEmailContentData($admin_id);
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                $rltmain['assessment_code'] = '';
                $rltmain['billing_entity'] = '';
                $rltmain['reason_of_booking'] = '';
                    
                foreach($bookings as $booking){
                    if(!empty($booking['billing_entity']) && $booking['billing_entity'] != ''){
                        $rltmain['billing_entity'] = $booking['billing_entity'];
                    }
                        
                    if(!empty($booking['assessment_code']) && $booking['assessment_code'] != ''){
                        $rltmain['assessment_code'] = $booking['assessment_code'];
                    }
                        
                    if(!empty($booking['reason_of_booking']) && $booking['reason_of_booking'] != ''){
                        $rltmain['reason_of_booking'] = $booking['reason_of_booking'];
                    }
                        
                }
                
                $people_id = $rltmain['people_id'];
                    
                $oes = array();

                $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
                    FROM people `p`
                    INNER JOIN users `u` ON p.user_id = u.id 
                    INNER JOIN admins `a` ON p.admin_id = a.id 
                    left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
                    LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$people_id'");
                                
                $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                $oes[] = $rlt_p;
                // print_r($rltmain);die;
               
                
                if ($sms_sender_id == '5'){
                    $mail_body = ctMasterBookingRejected($rltmain,$bookings, $oes, $rltmain['user_name'],$rltmain['approver1_name'],$reason,$email_content_details);
                     
                    if(empty($email_content_details['cc_emails']))
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['user_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                }
                

                //Email to Employees
                if ($sms_sender_id == '5'){
                    $mail_body = ctMasterBookingRejected($rltmain,$bookings, $oes, $rltmain["people_name"],$rltmain['approver1_name'],$reason,$email_content_details);
                            
                    if(empty($email_content_details['cc_emails'])){
                        if($rltmain['people_email'] != $rltmain['user_email'])
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['people_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }else{
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rltmain['people_email'], "$master_booking_ref | Trip Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                
                
                if($sms_sender_id == '5'){
                    if($is_whatsapp_sent){
                        
                        $remainingBookingStr = implode(',', $booking_ids);
                        
                        $dynamicData1 = [$user_name,$master_booking_ref,$remainingBookingStr,$support_number,$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($user_contact,'master_rejected', $dynamicData1);
                        
                                        
                        $dynamicData2 = [$people_name,$master_booking_ref,$remainingBookingStr,$support_number,$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($people_contact,'master_rejected', $dynamicData2);
                    }
                }
                
            }
            
            $result = array('master_booking_id' => $master_booking_ref, 'message' => 'Booking Rejected Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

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
                    $eemail = 'a' . time() . $i . "@cotrav.co";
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

    private function ensureBookingReviewTable()
    {
        $query = "CREATE TABLE IF NOT EXISTS booking_review_acknowledgements (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            service_type VARCHAR(20) NOT NULL,
            booking_id BIGINT UNSIGNED NOT NULL,
            reference_no VARCHAR(100) NOT NULL,
            review_status VARCHAR(20) NOT NULL DEFAULT 'ok',
            review_reason VARCHAR(200) DEFAULT NULL,
            acknowledged_by INT UNSIGNED NOT NULL,
            acknowledged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY booking_review_lookup (service_type, booking_id, id),
            KEY review_status (review_status),
            KEY acknowledged_by (acknowledged_by),
            KEY acknowledged_at (acknowledged_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8";

        if (!mysqli_query($this->db, $query)) {
            throw new Exception('Unable to initialise booking review acknowledgements.');
        }

        $column_sql = mysqli_query($this->db, "SHOW COLUMNS FROM booking_review_acknowledgements LIKE 'review_status'");
        if ($column_sql && mysqli_num_rows($column_sql) === 0) {
            if (!mysqli_query($this->db, "ALTER TABLE booking_review_acknowledgements ADD review_status VARCHAR(20) NOT NULL DEFAULT 'ok' AFTER reference_no")) {
                throw new Exception('Unable to update booking review status column.');
            }
        }

        $reason_column_sql = mysqli_query($this->db, "SHOW COLUMNS FROM booking_review_acknowledgements LIKE 'review_reason'");
        if ($reason_column_sql && mysqli_num_rows($reason_column_sql) === 0) {
            if (!mysqli_query($this->db, "ALTER TABLE booking_review_acknowledgements ADD review_reason VARCHAR(200) DEFAULT NULL AFTER review_status")) {
                throw new Exception('Unable to update booking review reason column.');
            }
        }

        $unique_index_sql = mysqli_query($this->db, "SHOW INDEX FROM booking_review_acknowledgements");
        if ($unique_index_sql) {
            $unique_indexes = array();
            while ($index = mysqli_fetch_array($unique_index_sql, MYSQLI_ASSOC)) {
                if ((int) $index['Non_unique'] !== 0 || $index['Key_name'] === 'PRIMARY') {
                    continue;
                }
                $key_name = $index['Key_name'];
                if (!isset($unique_indexes[$key_name])) {
                    $unique_indexes[$key_name] = array();
                }
                $unique_indexes[$key_name][(int) $index['Seq_in_index']] = $index['Column_name'];
            }

            foreach ($unique_indexes as $key_name => $columns) {
                ksort($columns);
                $columns = array_values($columns);
                if (in_array('service_type', $columns, true) && in_array('booking_id', $columns, true)) {
                    $safe_key_name = str_replace('`', '``', $key_name);
                    if (!mysqli_query($this->db, "ALTER TABLE booking_review_acknowledgements DROP INDEX `$safe_key_name`")) {
                        throw new Exception('Unable to update booking review unique index.');
                    }
                }
            }
        }

        $lookup_index_sql = mysqli_query($this->db, "SHOW INDEX FROM booking_review_acknowledgements WHERE Key_name = 'booking_review_lookup'");
        if ($lookup_index_sql && mysqli_num_rows($lookup_index_sql) === 0) {
            if (!mysqli_query($this->db, "ALTER TABLE booking_review_acknowledgements ADD INDEX booking_review_lookup (service_type, booking_id, id)")) {
                throw new Exception('Unable to update booking review lookup index.');
            }
        }
    }

    private function normaliseBookingReviewDate($value, $fallback)
    {
        $value = trim((string) $value);
        $date = DateTime::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            return $fallback;
        }
        return $value;
    }

    private function getBookingReviewPassengerNames($service_type, $booking_id)
    {
        $tables = array(
            'taxi' => 'people_bookings',
            'bus' => 'people_bus_bookings',
            'train' => 'people_train_bookings',
            'flight' => 'people_flight_bookings',
            'hotel' => 'people_hotel_bookings'
        );
        if (!isset($tables[$service_type])) {
            return array();
        }

        $table = $tables[$service_type];
        $booking_id = (int) $booking_id;
        $sql = mysqli_query(
            $this->db,
            "SELECT DISTINCT p.people_name
             FROM $table pb
             LEFT JOIN people p ON p.id = pb.people_id
             WHERE pb.booking_id = '$booking_id'
                AND p.people_name IS NOT NULL
                AND p.people_name != ''"
        );

        $names = array();
        if ($sql) {
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $names[] = $row['people_name'];
            }
        }
        return $names;
    }

    private function validateBookingReviewEmailDocument(array $booking)
    {
        static $validation_cache = array();

        $document_url = trim((string) $booking['booking_email']);
        if ($document_url === '') {
            return array(
                'valid' => false,
                'status' => 'missing',
                'label' => 'Missing',
                'message' => 'Booking/Approval Email Not Uploaded'
            );
        }

        $service_type = strtolower((string) $booking['service_type']);
        $booking_id = (int) $booking['booking_id'];
        $journey_date = (string) $booking['journey_datetime'];
        $passenger_names = $this->getBookingReviewPassengerNames($service_type, $booking_id);
        $cache_key = md5($service_type . '|' . $booking_id . '|' . $document_url . '|' . $journey_date . '|' . implode('|', $passenger_names));
        if (isset($validation_cache[$cache_key])) {
            return $validation_cache[$cache_key];
        }

        $extension = strtolower(pathinfo(parse_url($document_url, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (!in_array($extension, array('pdf', 'jpg', 'jpeg', 'png'), true)) {
            return $validation_cache[$cache_key] = array(
                'valid' => false,
                'status' => 'invalid',
                'label' => 'Invalid',
                'message' => 'The uploaded booking/approval email must be a PDF, JPG, JPEG, or PNG file.'
            );
        }

        $temporary_file = $this->getBookingReviewTemporaryFile('booking_review_email_' . $booking_id, $extension);
        if (!$this->downloadBookingReviewDocumentToPath($document_url, $temporary_file)) {
            @unlink($temporary_file);
            return $validation_cache[$cache_key] = array(
                'valid' => false,
                'status' => 'invalid',
                'label' => 'Invalid',
                'message' => 'The uploaded booking/approval email could not be opened for validation.'
            );
        }

        $validation = $this->validateBookingReviewDocumentContent(
            $temporary_file,
            $extension,
            $service_type,
            $passenger_names,
            $journey_date
        );
        @unlink($temporary_file);

        return $validation_cache[$cache_key] = $validation;
    }

    private function getBookingReviewTemporaryFile($prefix, $extension)
    {
        $system_temp_directory = realpath(sys_get_temp_dir());
        if (!$system_temp_directory) {
            $system_temp_directory = sys_get_temp_dir();
        }
        return $system_temp_directory . DIRECTORY_SEPARATOR
            . preg_replace('/[^a-z0-9_]+/i', '_', $prefix) . '_' . uniqid('', true) . '.' . $extension;
    }

    private function downloadBookingReviewDocumentToPath($document_url, $destination_file)
    {
        $document_url = trim((string) $document_url);
        if ($document_url === '') {
            return false;
        }

        $document_url = str_replace('\\/', '/', html_entity_decode($document_url, ENT_QUOTES));
        $download_url = str_replace(' ', '%20', $document_url);
        $source_name = basename(parse_url($download_url, PHP_URL_PATH));
        $source_name = urldecode($source_name);

        $local_candidates = array();
        if (is_file($document_url)) {
            $local_candidates[] = $document_url;
        }
        if ($source_name !== '') {
            foreach (array(
                'BOOKING_EMAIL_BASE_PATH',
                'CANCELLATION_EMAIL_BASE_PATH',
                'DUTY_SLIP_BASE_PATH',
                'BUS_TICKET_BASE_PATH',
                'TRAIN_TICKET_BASE_PATH',
                'FLIGHT_TICKET_BASE_PATH'
            ) as $constant) {
                if (defined($constant)) {
                    $local_candidates[] = rtrim(constant($constant), '\\/') . DIRECTORY_SEPARATOR . $source_name;
                }
            }

            $document_root = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim($_SERVER['DOCUMENT_ROOT'], '\\/') : '';
            if ($document_root !== '') {
                $path = parse_url($download_url, PHP_URL_PATH);
                if ($path) {
                    $local_candidates[] = $document_root . '/' . ltrim($path, '/');
                }
                $local_candidates[] = $document_root . '/images/booking_emails/' . $source_name;
                $local_candidates[] = $document_root . '/images/cancellation_emails/' . $source_name;
            }

            $public_html_root = dirname(dirname(__DIR__));
            $local_candidates[] = $public_html_root . '/images/booking_emails/' . $source_name;
            $local_candidates[] = $public_html_root . '/images/cancellation_emails/' . $source_name;
            $local_candidates[] = $public_html_root . '/images/' . $source_name;
        }

        foreach (array_values(array_unique($local_candidates)) as $local_file_path) {
            if (
                is_file($local_file_path)
                && @copy($local_file_path, $destination_file)
                && $this->isValidBookingReviewDownloadedDocument($destination_file, basename($local_file_path))
            ) {
                return true;
            }
        }

        if ($source_name !== '') {
            $found_file = $this->findBookingReviewFileInLocalImageFolders($source_name);
            if (
                $found_file !== ''
                && @copy($found_file, $destination_file)
                && $this->isValidBookingReviewDownloadedDocument($destination_file, basename($found_file))
            ) {
                return true;
            }
        }

        if (!preg_match('#^(https?://|/)#i', $download_url)) {
            $download_url = rtrim($this->get_base_url(), '/') . '/images/booking_emails/' . ltrim($download_url, '/');
        } elseif (strpos($download_url, '/') === 0) {
            $download_url = rtrim($this->get_base_url(), '/') . $download_url;
        }

        if (
            @copy($download_url, $destination_file)
            && $this->isValidBookingReviewDownloadedDocument($destination_file, $source_name)
        ) {
            return true;
        }

        if (filter_var($download_url, FILTER_VALIDATE_URL) && function_exists('curl_init')) {
            $fp = fopen($destination_file, 'wb');
            if ($fp) {
                $ch = curl_init($download_url);
                curl_setopt($ch, CURLOPT_FILE, $fp);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                fclose($fp);
                if (
                    $http_code >= 200
                    && $http_code < 400
                    && $this->isValidBookingReviewDownloadedDocument($destination_file, $source_name)
                ) {
                    return true;
                }
            }
        }

        $raw = @file_get_contents($download_url);
        if (
            $raw !== false
            && @file_put_contents($destination_file, $raw) !== false
            && $this->isValidBookingReviewDownloadedDocument($destination_file, $source_name)
        ) {
            return true;
        }

        return false;
    }

    private function isValidBookingReviewDownloadedDocument($file_path, $source_name = '')
    {
        if (!is_file($file_path)) {
            return false;
        }

        $size = @filesize($file_path);
        if ($size === false || $size <= 0 || $size > 10 * 1024 * 1024) {
            return false;
        }

        $check_name = $source_name ? $source_name : basename($file_path);
        $extension = strtolower((string) pathinfo($check_name, PATHINFO_EXTENSION));

        $fp = @fopen($file_path, 'rb');
        $head = '';
        if ($fp) {
            $head = (string) fread($fp, 1024);
            fclose($fp);
        }

        $head_trim = ltrim($head);
        if ($head_trim !== '' && (stripos($head_trim, '<!doctype html') === 0 || stripos($head_trim, '<html') === 0)) {
            return false;
        }

        if ($extension === 'pdf') {
            return strncmp($head, '%PDF', 4) === 0;
        }

        if (in_array($extension, array('jpg', 'jpeg', 'png'), true)) {
            if (function_exists('exif_imagetype')) {
                return in_array(@exif_imagetype($file_path), array(IMAGETYPE_JPEG, IMAGETYPE_PNG), true);
            }
            return true;
        }

        return true;
    }

    private function findBookingReviewFileInLocalImageFolders($file_name)
    {
        $file_name = trim((string) $file_name);
        if ($file_name === '') {
            return '';
        }

        $image_roots = array();
        if (isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== '') {
            $image_roots[] = rtrim($_SERVER['DOCUMENT_ROOT'], '\\/') . DIRECTORY_SEPARATOR . 'images';
        }
        $image_roots[] = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'images';

        $cwd = getcwd();
        if ($cwd !== '') {
            $image_roots[] = rtrim($cwd, '\\/') . DIRECTORY_SEPARATOR . 'public_html' . DIRECTORY_SEPARATOR . 'images';
            $image_roots[] = rtrim($cwd, '\\/') . DIRECTORY_SEPARATOR . 'images';
        }

        foreach (array_values(array_unique($image_roots)) as $root) {
            if (!is_dir($root)) {
                continue;
            }

            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($iterator as $file) {
                    if ($file->isFile() && strcasecmp($file->getFilename(), $file_name) === 0) {
                        return $file->getPathname();
                    }
                }
            } catch (Exception $e) {
                // Continue searching the other roots.
            }
        }

        return '';
    }

    private function validateBookingReviewDocumentContent($file_path, $extension, $service_type, array $passenger_names, $journey_date)
    {
        if (!is_file($file_path) || filesize($file_path) > 10 * 1024 * 1024) {
            return array(
                'valid' => false,
                'status' => 'invalid',
                'label' => 'Invalid',
                'message' => 'The booking/approval email must be a readable file of 10 MB or smaller.'
            );
        }

        if (class_exists('finfo')) {
            $file_info = new finfo(FILEINFO_MIME_TYPE);
            $mime_type = (string) $file_info->file($file_path);
            if ($mime_type && !in_array($mime_type, array('application/pdf', 'image/jpeg', 'image/png'), true)) {
                return array(
                    'valid' => false,
                    'status' => 'invalid',
                    'label' => 'Invalid',
                    'message' => 'The uploaded booking/approval email is not a valid PDF, JPG, JPEG, or PNG document.'
                );
            }
        }

        $document_text = $this->extractBookingReviewDocumentText($file_path, $extension);
        if (!trim($document_text)) {
            return array(
                'valid' => false,
                'status' => 'invalid',
                'label' => 'Invalid',
                'message' => 'We could not read this document. Please upload a clear, searchable PDF or a high-quality image.'
            );
        }

        if (!$this->documentContainsBookingReviewPassengerName($document_text, $passenger_names)) {
            $name_type = $service_type === 'hotel' ? 'guest' : 'passenger';
            return array(
                'valid' => false,
                'status' => 'mismatch',
                'label' => 'Mismatch',
                'message' => 'Passenger name mismatch: the uploaded document must contain at least one ' . $name_type . ' name from this booking.'
            );
        }

        if (!$journey_date || !$this->documentContainsBookingReviewJourneyDate($document_text, $journey_date)) {
            $expected_date = $journey_date ? date('d M Y', strtotime($journey_date)) : 'the booked date';
            $date_label = array(
                'taxi' => 'Pickup date',
                'bus' => 'Journey date',
                'train' => 'Journey date',
                'flight' => 'Departure date',
                'hotel' => 'Check-in date'
            );
            $label = isset($date_label[$service_type]) ? $date_label[$service_type] : 'Journey date';
            return array(
                'valid' => false,
                'status' => 'mismatch',
                'label' => 'Mismatch',
                'message' => $label . ' mismatch: the uploaded document must show ' . $expected_date . '.'
            );
        }

        return array(
            'valid' => true,
            'status' => 'valid',
            'label' => 'Valid',
            'message' => 'The booking/approval email is uploaded and matches passenger name and booking date.'
        );
    }

    private function extractBookingReviewDocumentText($file_path, $extension)
    {
        if ($extension === 'pdf') {
            $pdf_to_text = $this->findBookingReviewDocumentExecutable('pdftotext');
            if ($pdf_to_text) {
                $text = $this->runBookingReviewDocumentCommand(array($pdf_to_text, '-layout', $file_path, '-'));
                if (strlen(trim($text)) >= 10) {
                    return $text;
                }
            }
            return $this->extractBookingReviewScannedPdfText($file_path);
        }

        $tesseract = $this->findBookingReviewDocumentExecutable('tesseract');
        if (!$tesseract) {
            return '';
        }
        return $this->runBookingReviewDocumentCommand(array($tesseract, $file_path, 'stdout', '-l', 'eng', '--dpi', '300'));
    }

    private function extractBookingReviewScannedPdfText($file_path)
    {
        $pdf_to_ppm = $this->findBookingReviewDocumentExecutable('pdftoppm');
        $tesseract = $this->findBookingReviewDocumentExecutable('tesseract');
        if (!$pdf_to_ppm || !$tesseract) {
            return '';
        }

        $temp_directory = $this->getBookingReviewTemporaryFile('booking_review_pdf_pages', 'tmp');
        @unlink($temp_directory);
        if (!mkdir($temp_directory, 0700, true)) {
            return '';
        }

        $image_prefix = $temp_directory . DIRECTORY_SEPARATOR . 'page';
        $this->runBookingReviewDocumentCommand(array(
            $pdf_to_ppm,
            '-f', '1',
            '-l', '5',
            '-gray',
            '-png',
            '-r', '300',
            $file_path,
            $image_prefix
        ));

        $text = '';
        $page_images = glob($image_prefix . '-*.png');
        if ($page_images) {
            sort($page_images, SORT_NATURAL);
            foreach ($page_images as $page_image) {
                $text .= "\n" . $this->runBookingReviewDocumentCommand(array($tesseract, $page_image, 'stdout', '-l', 'eng', '--dpi', '300'));
                @unlink($page_image);
            }
        }
        @rmdir($temp_directory);
        return $text;
    }

    private function documentContainsBookingReviewPassengerName($document_text, array $passenger_names)
    {
        $normalised_document = $this->normaliseBookingReviewDocumentText($document_text);
        $document_words = array_flip(array_filter(explode(' ', $normalised_document)));

        foreach ($passenger_names as $passenger_name) {
            $normalised_name = $this->normaliseBookingReviewDocumentText($passenger_name);
            if (!$normalised_name) {
                continue;
            }
            if (strpos($normalised_document, $normalised_name) !== false) {
                return true;
            }
            $name_words = array_filter(explode(' ', $normalised_name), function ($word) {
                return strlen($word) > 1;
            });
            if ($name_words && !array_diff($name_words, array_keys($document_words))) {
                return true;
            }
        }
        return false;
    }

    private function documentContainsBookingReviewJourneyDate($document_text, $journey_date)
    {
        $timestamp = strtotime($journey_date);
        if (!$timestamp) {
            return false;
        }

        $normalised_document = preg_replace('/[^a-z0-9]/', '', strtolower($document_text));
        $date_formats = array(
            'd-m-Y', 'd/m/Y', 'd.m.Y', 'd M Y', 'd F Y',
            'j-n-Y', 'j/n/Y', 'j.n.Y', 'j M Y', 'j F Y',
            'M d Y', 'F d Y', 'Y-m-d', 'Y/m/d',
            'M j Y', 'F j Y', 'Y-n-j', 'Y/n/j',
            'd-m-y', 'd/m/y', 'd.m.y', 'd M y', 'M d y',
            'j-n-y', 'j/n/y', 'j.n.y', 'j M y', 'M j y'
        );

        foreach ($date_formats as $format) {
            $candidate = preg_replace('/[^a-z0-9]/', '', strtolower(date($format, $timestamp)));
            if ($candidate && strpos($normalised_document, $candidate) !== false) {
                return true;
            }
        }
        return false;
    }

    private function normaliseBookingReviewDocumentText($value)
    {
        $value = strtolower((string) $value);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
        return trim(preg_replace('/\s+/', ' ', $value));
    }

    private function findBookingReviewDocumentExecutable($executable)
    {
        foreach (array('/usr/bin/', '/usr/local/bin/', '/opt/homebrew/bin/') as $prefix) {
            $path = $prefix . $executable;
            if (is_executable($path)) {
                return $path;
            }
        }
        return '';
    }

    private function runBookingReviewDocumentCommand(array $command)
    {
        if (!function_exists('proc_open')) {
            return '';
        }

        $escaped_command = implode(' ', array_map('escapeshellarg', $command));
        $descriptors = array(
            0 => array('pipe', 'r'),
            1 => array('pipe', 'w'),
            2 => array('pipe', 'w')
        );
        $pipes = array();
        $process = @proc_open($escaped_command, $descriptors, $pipes);
        if (!is_resource($process)) {
            return '';
        }

        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        proc_close($process);

        return (string) $output;
    }

    private function getBookingReview()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = (int) $this->checkTaxivaxiAdmin($token_id);

        try {
            $this->ensureBookingReviewTable();

            $admin_sql = mysqli_query(
                $this->db,
                "SELECT is_super_admin, username, role, is_taxi_hod, is_bus_hod, is_train_hod, is_flight_hod, is_hotel_hod
                 FROM taxivaxi_admins
                 WHERE id = '$taxivaxi_admin_id'
                 LIMIT 1"
            );
            if (!$admin_sql || mysqli_num_rows($admin_sql) === 0) {
                throw new Exception('TaxiVaxi admin not found.');
            }
            $admin = mysqli_fetch_array($admin_sql, MYSQLI_ASSOC);
            $is_super_admin = ((int) $admin['is_super_admin'] === 1);
            $admin_roles = array_filter(array_map('trim', explode(',', (string) $admin['role'])));
            $is_global_reviewer = in_array('7', $admin_roles, true) || in_array('8', $admin_roles, true);
            $service_hod_access = array(
                'taxi' => isset($admin['is_taxi_hod']) && (int) $admin['is_taxi_hod'] === 1,
                'bus' => isset($admin['is_bus_hod']) && (int) $admin['is_bus_hod'] === 1,
                'train' => isset($admin['is_train_hod']) && (int) $admin['is_train_hod'] === 1,
                'flight' => isset($admin['is_flight_hod']) && (int) $admin['is_flight_hod'] === 1,
                'hotel' => isset($admin['is_hotel_hod']) && (int) $admin['is_hotel_hod'] === 1
            );
            $taxi_assigned_filter = ($is_super_admin || $is_global_reviewer || $service_hod_access['taxi'])
                ? ''
                : " AND (b.last_assigned_by = '$taxivaxi_admin_id' OR b.assigned_by = '$taxivaxi_admin_id')";
            $bus_assigned_filter = ($is_super_admin || $is_global_reviewer || $service_hod_access['bus']) ? '' : " AND b.last_assign_by = '$taxivaxi_admin_id'";
            $train_assigned_filter = ($is_super_admin || $is_global_reviewer || $service_hod_access['train']) ? '' : " AND b.last_assign_by = '$taxivaxi_admin_id'";
            $flight_assigned_filter = ($is_super_admin || $is_global_reviewer || $service_hod_access['flight']) ? '' : " AND b.last_assigned_by = '$taxivaxi_admin_id'";
            $hotel_assigned_filter = ($is_super_admin || $is_global_reviewer || $service_hod_access['hotel'])
                ? ''
                : " AND (b.last_assigned_by = '$taxivaxi_admin_id' OR b.assigned_by = '$taxivaxi_admin_id' OR b.taxivaxi_user_id = '$taxivaxi_admin_id')";

            $today = new DateTime('today');
            $day = (int) $today->format('j');
            if ($day === 1) {
                $previous_month = new DateTime('first day of last month');
                $default_from = $previous_month->format('Y-m-16');
                $default_to = $previous_month->format('Y-m-t');
            } elseif ($day <= 16) {
                $default_from = $today->format('Y-m-01');
                $default_to = $today->format('Y-m-15');
            } else {
                $default_from = $today->format('Y-m-16');
                $default_to = $today->format('Y-m-t');
            }

            $from_date = $this->normaliseBookingReviewDate(
                isset($this->_request['from_date']) ? $this->_request['from_date'] : '',
                $default_from
            );
            $to_date = $this->normaliseBookingReviewDate(
                isset($this->_request['to_date']) ? $this->_request['to_date'] : '',
                $default_to
            );

            if (strtotime($from_date) > strtotime($to_date)) {
                $swap = $from_date;
                $from_date = $to_date;
                $to_date = $swap;
            }

            $allowed_services = array('all', 'taxi', 'bus', 'train', 'flight', 'hotel');
            $service_type = isset($this->_request['service_type'])
                ? strtolower(trim((string) $this->_request['service_type']))
                : 'all';
            if (!in_array($service_type, $allowed_services, true)) {
                $service_type = 'all';
            }

            $from_sql = mysqli_real_escape_string($this->db, $from_date . ' 00:00:00');
            $to_exclusive = date('Y-m-d 00:00:00', strtotime($to_date . ' +1 day'));
            $to_sql = mysqli_real_escape_string($this->db, $to_exclusive);
            $service_filter = '';
            if ($service_type !== 'all') {
                $service_sql = mysqli_real_escape_string($this->db, $service_type);
                $service_filter = " AND combined.service_type = '$service_sql'";
            }

            $query = "
                SELECT
                    combined.*,
                    IF(review.id IS NULL, 0, 1) AS is_reviewed,
                    IFNULL(review.review_status, '') AS review_status,
                    IFNULL(review.review_reason, '') AS review_reason,
                    review.acknowledged_at AS reviewed_at,
                    reviewer.username AS reviewed_by_name
                FROM (
                    SELECT
                        b.id AS booking_id,
                        b.reference_no,
                        'taxi' AS service_type,
                        a.corporate_name AS company_name,
                        b.billing_entity,
                        b.booking_date AS booking_datetime,
                        b.pickup_datetime AS journey_datetime,
                        b.assign_date AS assigned_datetime,
                        IFNULL(assigned_by_admin.username, 'NA') AS assigned_by_name,
                        b.booking_email,
                        CASE
                            WHEN b.status_user = 2 OR b.status_employee = 2 OR b.status_auth1 = 2
                                OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2
                            THEN b.cancelled_email ELSE ''
                        END AS cancellation_email,
                        CASE
                            WHEN b.status_user = 2 OR b.status_employee = 2 OR b.status_auth1 = 2
                                OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled
                    FROM bookings b
                    LEFT JOIN admins a ON a.id = b.admin_id
                    LEFT JOIN taxivaxi_admins assigned_by_admin
                        ON assigned_by_admin.id = COALESCE(NULLIF(b.last_assigned_by, 0), NULLIF(b.assigned_by, 0))
                    WHERE b.is_assign = 1
                        AND b.booking_date >= '$from_sql' AND b.booking_date < '$to_sql'
                        $taxi_assigned_filter

                    UNION ALL

                    SELECT
                        b.id AS booking_id,
                        b.reference_no,
                        'bus' AS service_type,
                        a.corporate_name AS company_name,
                        b.billing_entity,
                        b.booking_datetime,
                        COALESCE(NULLIF(b.pickup_datetime_taxivaxi, '0000-00-00 00:00:00'), b.date_of_journey) AS journey_datetime,
                        b.taxivaxi_assign_time AS assigned_datetime,
                        IFNULL(assigned_by_admin.username, 'NA') AS assigned_by_name,
                        b.booking_email,
                        CASE
                            WHEN b.is_cancelled = 1 OR b.status_spoc = 2 OR b.status_employee = 2
                                OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2
                            THEN b.cancelled_email ELSE ''
                        END AS cancellation_email,
                        CASE
                            WHEN b.is_cancelled = 1 OR b.status_spoc = 2 OR b.status_employee = 2
                                OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled
                    FROM bus_bookings b
                    LEFT JOIN admins a ON a.id = b.admin_id
                    LEFT JOIN taxivaxi_admins assigned_by_admin
                        ON assigned_by_admin.id = NULLIF(b.last_assign_by, 0)
                    WHERE b.is_assign = 1
                        AND b.booking_datetime >= '$from_sql' AND b.booking_datetime < '$to_sql'
                        $bus_assigned_filter

                    UNION ALL

                    SELECT
                        b.id AS booking_id,
                        b.reference_no,
                        'train' AS service_type,
                        a.corporate_name AS company_name,
                        b.billing_entity,
                        b.booking_datetime,
                        COALESCE(NULLIF(b.pickup_datetime_taxivaxi, '0000-00-00 00:00:00'), b.date_of_journey) AS journey_datetime,
                        b.taxivaxi_assign_time AS assigned_datetime,
                        IFNULL(assigned_by_admin.username, 'NA') AS assigned_by_name,
                        b.booking_email,
                        CASE
                            WHEN b.is_cancelled = 1 OR b.status_spoc = 2 OR b.status_employee = 2
                                OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2
                            THEN b.cancelled_email ELSE ''
                        END AS cancellation_email,
                        CASE
                            WHEN b.is_cancelled = 1 OR b.status_spoc = 2 OR b.status_employee = 2
                                OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled
                    FROM train_bookings b
                    LEFT JOIN admins a ON a.id = b.admin_id
                    LEFT JOIN taxivaxi_admins assigned_by_admin
                        ON assigned_by_admin.id = NULLIF(b.last_assign_by, 0)
                    WHERE b.is_assign = 1
                        AND b.booking_datetime >= '$from_sql' AND b.booking_datetime < '$to_sql'
                        $train_assigned_filter

                    UNION ALL

                    SELECT
                        b.id AS booking_id,
                        b.reference_no,
                        'flight' AS service_type,
                        a.corporate_name AS company_name,
                        b.billing_entity,
                        b.booking_datetime,
                        COALESCE(NULLIF(b.departure_datetime_taxivaxi, '0000-00-00 00:00:00'), b.departure_date) AS journey_datetime,
                        b.taxivaxi_assign_time AS assigned_datetime,
                        IFNULL(assigned_by_admin.username, 'NA') AS assigned_by_name,
                        b.booking_email,
                        CASE
                            WHEN b.is_cancelled = 1 OR b.status_spoc = 2 OR b.status_employee = 2
                                OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2
                            THEN b.cancelled_email ELSE ''
                        END AS cancellation_email,
                        CASE
                            WHEN b.is_cancelled = 1 OR b.status_spoc = 2 OR b.status_employee = 2
                                OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled
                    FROM flight_bookings b
                    LEFT JOIN admins a ON a.id = b.admin_id
                    LEFT JOIN taxivaxi_admins assigned_by_admin
                        ON assigned_by_admin.id = NULLIF(b.last_assigned_by, 0)
                    WHERE b.is_assign = 1
                        AND b.booking_datetime >= '$from_sql' AND b.booking_datetime < '$to_sql'
                        $flight_assigned_filter

                    UNION ALL

                    SELECT
                        b.id AS booking_id,
                        b.reference_no,
                        'hotel' AS service_type,
                        a.corporate_name AS company_name,
                        b.billing_entity,
                        b.booking_date AS booking_datetime,
                        b.arrival_datetime AS journey_datetime,
                        b.taxivaxi_assign_time AS assigned_datetime,
                        IFNULL(assigned_by_admin.username, 'NA') AS assigned_by_name,
                        b.booking_email,
                        CASE
                            WHEN b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2
                                OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2
                            THEN b.cancelled_email ELSE ''
                        END AS cancellation_email,
                        CASE
                            WHEN b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2
                                OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled
                    FROM hotel_bookings b
                    LEFT JOIN admins a ON a.id = b.admin_id
                    LEFT JOIN taxivaxi_admins assigned_by_admin
                        ON assigned_by_admin.id = COALESCE(NULLIF(b.last_assigned_by, 0), NULLIF(b.assigned_by, 0), NULLIF(b.taxivaxi_user_id, 0))
                    WHERE b.is_assign = 1
                        AND b.booking_date >= '$from_sql' AND b.booking_date < '$to_sql'
                        $hotel_assigned_filter
                ) combined
                LEFT JOIN (
                    SELECT review_log.*
                    FROM booking_review_acknowledgements review_log
                    INNER JOIN (
                        SELECT service_type, booking_id, MAX(id) AS latest_id
                        FROM booking_review_acknowledgements
                        GROUP BY service_type, booking_id
                    ) latest_review
                        ON latest_review.latest_id = review_log.id
                ) review
                    ON review.service_type = combined.service_type
                    AND review.booking_id = combined.booking_id
                LEFT JOIN taxivaxi_admins reviewer ON reviewer.id = review.acknowledged_by
                WHERE combined.booking_datetime >= '$from_sql'
                    AND combined.booking_datetime < '$to_sql'
                    $service_filter
                ORDER BY combined.booking_datetime DESC, combined.reference_no DESC
            ";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $bookings = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $bookings[] = $row;
            }

            $result = array(
                'access_token' => $token_id,
                'Bookings' => $bookings,
                'from_date' => $from_date,
                'to_date' => $to_date,
                'can_mark_not_ok' => $is_global_reviewer ? 1 : 0
            );
            $success = array('success' => '1', 'error' => '', 'response' => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => '0', 'error' => $e->getMessage());
            return $this->response($this->json($response), 200);
        }
    }

    private function getBookingReviewActions()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = (int) $this->checkTaxivaxiAdmin($token_id);

        try {
            $this->ensureBookingReviewTable();

            $admin_sql = mysqli_query(
                $this->db,
                "SELECT is_super_admin, role, is_taxi_hod, is_bus_hod, is_train_hod, is_flight_hod, is_hotel_hod
                 FROM taxivaxi_admins
                 WHERE id = '$taxivaxi_admin_id'
                 LIMIT 1"
            );
            if (!$admin_sql || mysqli_num_rows($admin_sql) === 0) {
                throw new Exception('TaxiVaxi admin not found.');
            }
            $admin = mysqli_fetch_array($admin_sql, MYSQLI_ASSOC);
            $is_super_admin = ((int) $admin['is_super_admin'] === 1);
            $admin_roles = array_filter(array_map('trim', explode(',', (string) $admin['role'])));
            $is_global_reviewer = in_array('7', $admin_roles, true) || in_array('8', $admin_roles, true);
            $service_hod_access = array(
                'taxi' => isset($admin['is_taxi_hod']) && (int) $admin['is_taxi_hod'] === 1,
                'bus' => isset($admin['is_bus_hod']) && (int) $admin['is_bus_hod'] === 1,
                'train' => isset($admin['is_train_hod']) && (int) $admin['is_train_hod'] === 1,
                'flight' => isset($admin['is_flight_hod']) && (int) $admin['is_flight_hod'] === 1,
                'hotel' => isset($admin['is_hotel_hod']) && (int) $admin['is_hotel_hod'] === 1
            );

            $service_type = isset($this->_request['service_type'])
                ? strtolower(trim((string) $this->_request['service_type']))
                : '';
            $booking_id = isset($this->_request['booking_id']) ? (int) $this->_request['booking_id'] : 0;
            $allowed_services = array('taxi', 'bus', 'train', 'flight', 'hotel');
            if (!in_array($service_type, $allowed_services, true) || $booking_id <= 0) {
                throw new Exception('Invalid booking.');
            }

            $queries = array(
                'taxi' => "SELECT reference_no FROM bookings b WHERE id = '$booking_id' AND is_assign = 1",
                'bus' => "SELECT reference_no FROM bus_bookings b WHERE id = '$booking_id' AND is_assign = 1",
                'train' => "SELECT reference_no FROM train_bookings b WHERE id = '$booking_id' AND is_assign = 1",
                'flight' => "SELECT reference_no FROM flight_bookings b WHERE id = '$booking_id' AND is_assign = 1",
                'hotel' => "SELECT reference_no FROM hotel_bookings b WHERE id = '$booking_id' AND is_assign = 1"
            );
            $assigned_filters = array(
                'taxi' => " AND (b.last_assigned_by = '$taxivaxi_admin_id' OR b.assigned_by = '$taxivaxi_admin_id')",
                'bus' => " AND b.last_assign_by = '$taxivaxi_admin_id'",
                'train' => " AND b.last_assign_by = '$taxivaxi_admin_id'",
                'flight' => " AND b.last_assigned_by = '$taxivaxi_admin_id'",
                'hotel' => " AND (b.last_assigned_by = '$taxivaxi_admin_id' OR b.assigned_by = '$taxivaxi_admin_id' OR b.taxivaxi_user_id = '$taxivaxi_admin_id')"
            );

            $booking_query = $queries[$service_type] . (($is_super_admin || $is_global_reviewer || $service_hod_access[$service_type]) ? '' : $assigned_filters[$service_type]) . " LIMIT 1";
            $booking_sql = mysqli_query($this->db, $booking_query);
            if (!$booking_sql || mysqli_num_rows($booking_sql) === 0) {
                throw new Exception('Booking not found.');
            }
            $booking = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);

            $service_sql = mysqli_real_escape_string($this->db, $service_type);
            $actions_sql = mysqli_query(
                $this->db,
                "SELECT
                    review.id AS review_action_id,
                    review.review_status,
                    review.review_reason,
                    review.acknowledged_at,
                    IFNULL(admin.username, 'NA') AS reviewed_by_name
                 FROM booking_review_acknowledgements review
                 LEFT JOIN taxivaxi_admins admin ON admin.id = review.acknowledged_by
                 WHERE review.service_type = '$service_sql'
                    AND review.booking_id = '$booking_id'
                 ORDER BY review.id DESC"
            );
            if (!$actions_sql) {
                throw new Exception('Unable to load booking review actions.');
            }

            $actions = array();
            while ($row = mysqli_fetch_array($actions_sql, MYSQLI_ASSOC)) {
                $row['review_label'] = strtolower((string) $row['review_status']) === 'not_ok' ? 'Not OK' : 'OK';
                $actions[] = $row;
            }

            $result = array(
                'access_token' => $token_id,
                'booking_id' => $booking_id,
                'service_type' => $service_type,
                'reference_no' => $booking['reference_no'],
                'Actions' => $actions
            );
            $success = array('success' => '1', 'error' => '', 'response' => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => '0', 'error' => $e->getMessage());
            return $this->response($this->json($response), 200);
        }
    }

    private function validateBookingReviewEmail()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = (int) $this->checkTaxivaxiAdmin($token_id);

        try {
            $admin_sql = mysqli_query(
                $this->db,
                "SELECT is_super_admin, role, is_taxi_hod, is_bus_hod, is_train_hod, is_flight_hod, is_hotel_hod
                 FROM taxivaxi_admins
                 WHERE id = '$taxivaxi_admin_id'
                 LIMIT 1"
            );
            if (!$admin_sql || mysqli_num_rows($admin_sql) === 0) {
                throw new Exception('TaxiVaxi admin not found.');
            }
            $admin = mysqli_fetch_array($admin_sql, MYSQLI_ASSOC);
            $is_super_admin = ((int) $admin['is_super_admin'] === 1);
            $admin_roles = array_filter(array_map('trim', explode(',', (string) $admin['role'])));
            $is_global_reviewer = in_array('7', $admin_roles, true) || in_array('8', $admin_roles, true);
            $service_hod_access = array(
                'taxi' => isset($admin['is_taxi_hod']) && (int) $admin['is_taxi_hod'] === 1,
                'bus' => isset($admin['is_bus_hod']) && (int) $admin['is_bus_hod'] === 1,
                'train' => isset($admin['is_train_hod']) && (int) $admin['is_train_hod'] === 1,
                'flight' => isset($admin['is_flight_hod']) && (int) $admin['is_flight_hod'] === 1,
                'hotel' => isset($admin['is_hotel_hod']) && (int) $admin['is_hotel_hod'] === 1
            );

            $service_type = isset($this->_request['service_type'])
                ? strtolower(trim((string) $this->_request['service_type']))
                : '';
            $booking_id = isset($this->_request['booking_id']) ? (int) $this->_request['booking_id'] : 0;

            $queries = array(
                'taxi' => "SELECT
                        id AS booking_id,
                        reference_no,
                        'taxi' AS service_type,
                        booking_email,
                        pickup_datetime AS journey_datetime
                    FROM bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1",
                'bus' => "SELECT
                        id AS booking_id,
                        reference_no,
                        'bus' AS service_type,
                        booking_email,
                        COALESCE(NULLIF(pickup_datetime_taxivaxi, '0000-00-00 00:00:00'), date_of_journey) AS journey_datetime
                    FROM bus_bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1",
                'train' => "SELECT
                        id AS booking_id,
                        reference_no,
                        'train' AS service_type,
                        booking_email,
                        COALESCE(NULLIF(pickup_datetime_taxivaxi, '0000-00-00 00:00:00'), date_of_journey) AS journey_datetime
                    FROM train_bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1",
                'flight' => "SELECT
                        id AS booking_id,
                        reference_no,
                        'flight' AS service_type,
                        booking_email,
                        COALESCE(NULLIF(departure_datetime_taxivaxi, '0000-00-00 00:00:00'), departure_date) AS journey_datetime
                    FROM flight_bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1",
                'hotel' => "SELECT
                        id AS booking_id,
                        reference_no,
                        'hotel' AS service_type,
                        booking_email,
                        arrival_datetime AS journey_datetime
                    FROM hotel_bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1"
            );
            $assigned_filters = array(
                'taxi' => " AND (b.last_assigned_by = '$taxivaxi_admin_id' OR b.assigned_by = '$taxivaxi_admin_id')",
                'bus' => " AND b.last_assign_by = '$taxivaxi_admin_id'",
                'train' => " AND b.last_assign_by = '$taxivaxi_admin_id'",
                'flight' => " AND b.last_assigned_by = '$taxivaxi_admin_id'",
                'hotel' => " AND (b.last_assigned_by = '$taxivaxi_admin_id' OR b.assigned_by = '$taxivaxi_admin_id' OR b.taxivaxi_user_id = '$taxivaxi_admin_id')"
            );

            if (!isset($queries[$service_type]) || $booking_id <= 0) {
                throw new Exception('Invalid booking.');
            }

            $booking_query = $queries[$service_type] . (($is_super_admin || $is_global_reviewer || $service_hod_access[$service_type]) ? '' : $assigned_filters[$service_type]) . " LIMIT 1";
            $booking_sql = mysqli_query($this->db, $booking_query);
            if (!$booking_sql || mysqli_num_rows($booking_sql) === 0) {
                throw new Exception('Booking not found.');
            }

            $booking = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);
            $validation = $this->validateBookingReviewEmailDocument($booking);

            $result = array(
                'access_token' => $token_id,
                'booking_id' => $booking_id,
                'service_type' => $service_type,
                'reference_no' => $booking['reference_no'],
                'booking_email_validation_valid' => $validation['valid'] ? 1 : 0,
                'booking_email_validation_status' => $validation['status'],
                'booking_email_validation_label' => $validation['label'],
                'booking_email_validation_message' => $validation['message']
            );
            $success = array('success' => '1', 'error' => '', 'response' => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => '0', 'error' => $e->getMessage());
            return $this->response($this->json($response), 200);
        }
    }

    private function markBookingReviewOk()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = (int) $this->checkTaxivaxiAdmin($token_id);

        try {
            $this->ensureBookingReviewTable();

            $admin_sql = mysqli_query(
                $this->db,
                "SELECT is_super_admin, username, role, is_taxi_hod, is_bus_hod, is_train_hod, is_flight_hod, is_hotel_hod
                 FROM taxivaxi_admins
                 WHERE id = '$taxivaxi_admin_id'
                 LIMIT 1"
            );
            if (!$admin_sql || mysqli_num_rows($admin_sql) === 0) {
                throw new Exception('TaxiVaxi admin not found.');
            }
            $admin = mysqli_fetch_array($admin_sql, MYSQLI_ASSOC);
            $is_super_admin = ((int) $admin['is_super_admin'] === 1);
            $admin_roles = array_filter(array_map('trim', explode(',', (string) $admin['role'])));
            $is_global_reviewer = in_array('7', $admin_roles, true) || in_array('8', $admin_roles, true);
            $service_hod_access = array(
                'taxi' => isset($admin['is_taxi_hod']) && (int) $admin['is_taxi_hod'] === 1,
                'bus' => isset($admin['is_bus_hod']) && (int) $admin['is_bus_hod'] === 1,
                'train' => isset($admin['is_train_hod']) && (int) $admin['is_train_hod'] === 1,
                'flight' => isset($admin['is_flight_hod']) && (int) $admin['is_flight_hod'] === 1,
                'hotel' => isset($admin['is_hotel_hod']) && (int) $admin['is_hotel_hod'] === 1
            );

            $service_type = isset($this->_request['service_type'])
                ? strtolower(trim((string) $this->_request['service_type']))
                : '';
            $review_status = isset($this->_request['review_status'])
                ? strtolower(trim((string) $this->_request['review_status']))
                : 'ok';
            if (!in_array($review_status, array('ok', 'not_ok'), true)) {
                $review_status = 'ok';
            }
            if ($review_status === 'not_ok' && !$is_global_reviewer) {
                throw new Exception('You are not allowed to submit Not OK.');
            }
            $review_reason = isset($this->_request['review_reason'])
                ? trim((string) $this->_request['review_reason'])
                : '';
            if (strlen($review_reason) > 200) {
                $review_reason = substr($review_reason, 0, 200);
            }
            if ($review_status === 'not_ok' && $review_reason === '') {
                throw new Exception('Reason is required for submitting Not OK.');
            }

            $booking_id = isset($this->_request['booking_id']) ? (int) $this->_request['booking_id'] : 0;
            $tables = array(
                'taxi' => 'bookings',
                'bus' => 'bus_bookings',
                'train' => 'train_bookings',
                'flight' => 'flight_bookings',
                'hotel' => 'hotel_bookings'
            );

            if (!isset($tables[$service_type]) || $booking_id <= 0) {
                throw new Exception('Invalid booking.');
            }

            $service_sql = mysqli_real_escape_string($this->db, $service_type);
            $latest_review_status = '';
            $latest_review_sql = mysqli_query(
                $this->db,
                "SELECT review_status
                 FROM booking_review_acknowledgements
                 WHERE service_type = '$service_sql' AND booking_id = '$booking_id'
                 ORDER BY id DESC
                 LIMIT 1"
            );
            if ($latest_review_sql && mysqli_num_rows($latest_review_sql) > 0) {
                $latest_review = mysqli_fetch_array($latest_review_sql, MYSQLI_ASSOC);
                $latest_review_status = strtolower((string) $latest_review['review_status']);
            }
            if ($review_status === 'ok' && $latest_review_status === 'not_ok' && $review_reason === '') {
                throw new Exception('Reason is required for submitting OK after Not OK.');
            }
            if ($review_status === 'ok' && $latest_review_status !== 'not_ok') {
                $review_reason = '';
            }

            $table = $tables[$service_type];
            $queries = array(
                    'taxi' => "SELECT
                        reference_no,
                        booking_email,
                        pickup_datetime AS journey_datetime,
                        CASE
                            WHEN status_user = 2 OR status_employee = 2 OR status_auth1 = 2
                                OR status_auth2 = 2 OR status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled,
                        CASE
                            WHEN status_user = 2 OR status_employee = 2 OR status_auth1 = 2
                                OR status_auth2 = 2 OR status_auth_taxivaxi = 2
                            THEN cancelled_email ELSE ''
                        END AS cancellation_email
                    FROM bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1",
                    'bus' => "SELECT
                        reference_no,
                        booking_email,
                        COALESCE(NULLIF(pickup_datetime_taxivaxi, '0000-00-00 00:00:00'), date_of_journey) AS journey_datetime,
                        CASE
                            WHEN is_cancelled = 1 OR status_spoc = 2 OR status_employee = 2
                                OR status_auth1 = 2 OR status_auth2 = 2 OR status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled,
                        CASE
                            WHEN is_cancelled = 1 OR status_spoc = 2 OR status_employee = 2
                                OR status_auth1 = 2 OR status_auth2 = 2 OR status_auth_taxivaxi = 2
                            THEN cancelled_email ELSE ''
                        END AS cancellation_email
                    FROM bus_bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1",
                    'train' => "SELECT
                        reference_no,
                        booking_email,
                        COALESCE(NULLIF(pickup_datetime_taxivaxi, '0000-00-00 00:00:00'), date_of_journey) AS journey_datetime,
                        CASE
                            WHEN is_cancelled = 1 OR status_spoc = 2 OR status_employee = 2
                                OR status_auth1 = 2 OR status_auth2 = 2 OR status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled,
                        CASE
                            WHEN is_cancelled = 1 OR status_spoc = 2 OR status_employee = 2
                                OR status_auth1 = 2 OR status_auth2 = 2 OR status_auth_taxivaxi = 2
                            THEN cancelled_email ELSE ''
                        END AS cancellation_email
                    FROM train_bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1",
                    'flight' => "SELECT
                        reference_no,
                        booking_email,
                        COALESCE(NULLIF(departure_datetime_taxivaxi, '0000-00-00 00:00:00'), departure_date) AS journey_datetime,
                        CASE
                            WHEN is_cancelled = 1 OR status_spoc = 2 OR status_employee = 2
                                OR status_approver = 2 OR status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled,
                        CASE
                            WHEN is_cancelled = 1 OR status_spoc = 2 OR status_employee = 2
                                OR status_approver = 2 OR status_auth_taxivaxi = 2
                            THEN cancelled_email ELSE ''
                        END AS cancellation_email
                    FROM flight_bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1",
                    'hotel' => "SELECT
                        reference_no,
                        booking_email,
                        arrival_datetime AS journey_datetime,
                        CASE
                            WHEN status_spoc = 2 OR status_employee = 2 OR status_auth1 = 2
                                OR status_auth2 = 2 OR status_auth_taxivaxi = 2
                            THEN 1 ELSE 0
                        END AS is_cancelled,
                        CASE
                            WHEN status_spoc = 2 OR status_employee = 2 OR status_auth1 = 2
                                OR status_auth2 = 2 OR status_auth_taxivaxi = 2
                            THEN cancelled_email ELSE ''
                        END AS cancellation_email
                    FROM hotel_bookings b
                    WHERE id = '$booking_id'
                        AND is_assign = 1"
            );
            $assigned_filters = array(
                'taxi' => " AND (b.last_assigned_by = '$taxivaxi_admin_id' OR b.assigned_by = '$taxivaxi_admin_id')",
                'bus' => " AND b.last_assign_by = '$taxivaxi_admin_id'",
                'train' => " AND b.last_assign_by = '$taxivaxi_admin_id'",
                'flight' => " AND b.last_assigned_by = '$taxivaxi_admin_id'",
                'hotel' => " AND (b.last_assigned_by = '$taxivaxi_admin_id' OR b.assigned_by = '$taxivaxi_admin_id' OR b.taxivaxi_user_id = '$taxivaxi_admin_id')"
            );
            $booking_query = $queries[$service_type] . (($is_super_admin || $is_global_reviewer || $service_hod_access[$service_type]) ? '' : $assigned_filters[$service_type]) . " LIMIT 1";
            $booking_sql = mysqli_query($this->db, $booking_query);
            if (!$booking_sql || mysqli_num_rows($booking_sql) === 0) {
                throw new Exception('Booking not found.');
            }

            $booking = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);
            if ($review_status === 'ok' && trim((string) $booking['booking_email']) === '') {
                throw new Exception('Booking email is missing. Please upload booking email before submitting OK.');
            }
            if ($review_status === 'ok' && (int) $booking['is_cancelled'] === 1 && trim((string) $booking['cancellation_email']) === '') {
                throw new Exception('Cancellation email is missing for this cancelled booking. Please upload cancellation email before submitting OK.');
            }

            $reference_no = mysqli_real_escape_string($this->db, $booking['reference_no']);
            $review_status_sql = mysqli_real_escape_string($this->db, $review_status);
            $review_reason_sql = mysqli_real_escape_string($this->db, $review_reason);

            $insert = "INSERT INTO booking_review_acknowledgements
                (service_type, booking_id, reference_no, review_status, review_reason, acknowledged_by, acknowledged_at)
                VALUES ('$service_sql', '$booking_id', '$reference_no', '$review_status_sql', '$review_reason_sql', '$taxivaxi_admin_id', NOW())";
            if (!mysqli_query($this->db, $insert)) {
                $this->ensureBookingReviewTable();
                if (!mysqli_query($this->db, $insert)) {
                    throw new Exception('Unable to submit review status for this booking. ' . mysqli_error($this->db));
                }
            }
            $review_action_id = (int) mysqli_insert_id($this->db);
            if ($review_action_id <= 0) {
                throw new Exception('Unable to confirm booking review action entry.');
            }

            $review_sql = mysqli_query(
                $this->db,
                "SELECT review.review_status, review.review_reason, review.acknowledged_at, admin.username AS reviewed_by_name
                 FROM booking_review_acknowledgements review
                 LEFT JOIN taxivaxi_admins admin ON admin.id = review.acknowledged_by
                 WHERE review.id = '$review_action_id'
                 LIMIT 1"
            );
            $review = array();
            if ($review_sql && mysqli_num_rows($review_sql) > 0) {
                $review = mysqli_fetch_array($review_sql, MYSQLI_ASSOC);
            }

            $reviewed_at = isset($review['acknowledged_at']) && !empty($review['acknowledged_at'])
                ? date('d M Y, H:i', strtotime($review['acknowledged_at']))
                : date('d M Y, H:i');
            $reviewed_by_name = isset($review['reviewed_by_name']) && !empty($review['reviewed_by_name'])
                ? $review['reviewed_by_name']
                : (isset($admin['username']) ? $admin['username'] : '');

            $result = array(
                'access_token' => $token_id,
                'review_action_id' => $review_action_id,
                'reference_no' => $booking['reference_no'],
                'review_status' => isset($review['review_status']) && !empty($review['review_status']) ? $review['review_status'] : $review_status,
                'review_label' => $review_status === 'not_ok' ? 'Not OK' : 'OK',
                'review_reason' => isset($review['review_reason']) ? $review['review_reason'] : $review_reason,
                'reviewed_by_name' => $reviewed_by_name,
                'reviewed_at' => $reviewed_at
            );
            $success = array('success' => '1', 'error' => '', 'response' => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => '0', 'error' => $e->getMessage());
            return $this->response($this->json($response), 200);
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
        $booking_status = $this->_request['booking_status'];

        mysqli_query($this->db, "INSERT INTO bus_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$booking_status','$status_booking_id','$admin_id',NOW())");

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

        $query = "select tbts.*,ta.username,tb.username `assign_by_name`,tc.username `assign_to_name` from bus_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id 
        left join taxivaxi_admins `tb` ON tbts.assigned_by_agent_id = tb.id 
        left join taxivaxi_admins `tc` ON tbts.assigned_to_agent_id = tc.id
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
                    'error' => $query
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
        $user_id = $this->_request['user_id'];
        
        mysqli_query($this->db, "UPDATE bus_bookings set admin_id = '$admin_id',billing_entity='$billing_entity',user_id ='$user_id' where id = '$booking_id'");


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
    
    public function sendAsyncEmail($function_name,$to_email,$subject,$mail_body,$short_name,$from_email_id,$cc,$bcc,$file_path){
         $cmd = "php /home/taxivaxi/public_html/corporate/public_html/api/background_email.php "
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
    
    private function getAllAdminMasterBookingss() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
    
        try {
            // Step 1: Get all master bookings for the admin
            $query = "
                SELECT 
                    mb.*,
                    CASE 
                        WHEN tr.journey_id IS NOT NULL THEN 'train'
                        WHEN fl.journey_id IS NOT NULL THEN 'flight'
                        WHEN ht.journey_id IS NOT NULL THEN 'hotel'
                        WHEN bs.journey_id IS NOT NULL THEN 'bus'
                        WHEN tx.journey_id IS NOT NULL THEN 'taxi'
                        ELSE 'unknown'
                    END AS first_module,
                    CASE 
                        WHEN tr.journey_id IS NOT NULL THEN tr.date_of_journey
                        WHEN fl.journey_id IS NOT NULL THEN fl.departure_date
                        WHEN ht.journey_id IS NOT NULL THEN ht.arrival_datetime
                        WHEN bs.journey_id IS NOT NULL THEN bs.date_of_journey
                        WHEN tx.journey_id IS NOT NULL THEN tx.pickup_datetime
                        ELSE NULL
                    END AS first_journey_date,
                    COALESCE(
                        tr.assessment_code,
                        fl.assessment_code,
                        ht.ass_code,
                        bs.assessment_code,
                        tx.ass_code
                    ) AS ass_code,
                    TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
                FROM master_bookings mb
                LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
                LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
                LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
                LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
                LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1
                WHERE mb.admin_id = '$admin_id'
                GROUP BY mb.id;
            ";
    
            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                }
    
                $finalResult[] = $mb;
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
    
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            return $this->response($this->json($response), 200);
        }
    }
    
    private function getAllActiveMasterBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkPeople($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            WHERE 
                mb.people_id = '$people_id'
            
            GROUP BY 
                mb.id;";

            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 0) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllArchievedMasterBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkPeople($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            WHERE 
                mb.people_id = '$people_id'
            
            GROUP BY 
                mb.id;";

            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 1) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAuthoneActiveMasterBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            left join subgroups `sg` on p.subgroup_id = sg.id
            
            where p.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')
            
            GROUP BY 
                mb.id;";


            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 0) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAuthoneArchievedMasterBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            left join subgroups `sg` on p.subgroup_id = sg.id
            
            where p.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')
            
            GROUP BY 
                mb.id;";


            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 1) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAuthtwoActiveMasterBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            left join `groups` g on p.group_id = g.id
            
            where p.group_id in (select id from `groups` where authenticater_id = '$auth_id')
            
            GROUP BY 
                mb.id;";
                
                // echo $query;die;


            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 0) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAuthtwoArchievedMasterBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            left join `groups` g on p.group_id = g.id
            
            where p.group_id in (select id from `groups` where authenticater_id = '$auth_id')
            
            GROUP BY 
                mb.id;";


           $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 1) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllSpocActiveMasterBookings() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
               TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            
            where p.user_id = '$user_id'
            
            GROUP BY 
                mb.id;";


            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 0) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllSpocArchievedMasterBookings() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);
        
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
               TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            left join people `p` on p.id = mb.people_id
            
            where p.user_id = '$user_id'
            
            GROUP BY 
                mb.id;";


            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 1) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAdminActiveMasterBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            where mb.admin_id = '$admin_id'
            
            GROUP BY 
                mb.id;";



            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 0) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAdminArchievedMasterBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        // echo $people_id;die;

        try {
            $query = "SELECT 
                mb.*,
                CASE 
                    WHEN tr.journey_id != 0 THEN 'train'
                    WHEN fl.journey_id != 0 THEN 'flight'
                    WHEN ht.journey_id != 0 THEN 'hotel'
                    WHEN bs.journey_id != 0 THEN 'bus'
                    WHEN tx.journey_id != 0 THEN 'taxi'
                    ELSE 'unknown'
                END AS first_module,
            
                CASE 
                    WHEN tr.journey_id != 0 THEN tr.date_of_journey
                    WHEN fl.journey_id != 0 THEN fl.departure_date
                    WHEN ht.journey_id != 0 THEN ht.arrival_datetime
                    WHEN bs.journey_id != 0 THEN bs.date_of_journey
                    WHEN tx.journey_id != 0 THEN tx.pickup_datetime
                    ELSE NULL
                END AS first_journey_date,
            
                COALESCE(
                    tr.assessment_code,
                    fl.assessment_code,
                    ht.ass_code,
                    bs.assessment_code,
                    tx.ass_code
                ) AS ass_code,
                
                GROUP_CONCAT(DISTINCT ref.reference_no) AS all_references,
            
                TRIM(BOTH ',' FROM CONCAT_WS(',',
                        IF(mb.train_booking_ids IS NOT NULL AND mb.train_booking_ids != 0, 'train', NULL),
                        IF(mb.flight_booking_ids IS NOT NULL AND mb.flight_booking_ids != 0, 'flight', NULL),
                        IF(mb.hotel_booking_ids IS NOT NULL AND mb.hotel_booking_ids != 0, 'hotel', NULL),
                        IF(mb.bus_booking_ids IS NOT NULL AND mb.bus_booking_ids != 0, 'bus', NULL),
                        IF(
                            (mb.taxi_local_booking_ids IS NOT NULL AND mb.taxi_local_booking_ids != 0)
                            OR (mb.taxi_outstation_booking_ids IS NOT NULL AND mb.taxi_outstation_booking_ids != 0),
                            'taxi',
                            NULL
                        )
                    )) AS modules
            
            FROM 
                master_bookings mb
                
            LEFT JOIN train_bookings tr ON tr.journey_id = mb.id AND tr.master_booking_sequence = 1
            LEFT JOIN flight_bookings fl ON fl.journey_id = mb.id AND fl.master_booking_sequence = 1
            LEFT JOIN hotel_bookings ht ON ht.journey_id = mb.id AND ht.master_booking_sequence = 1
            LEFT JOIN bus_bookings bs ON bs.journey_id = mb.id AND bs.master_booking_sequence = 1
            LEFT JOIN bookings tx ON tx.journey_id = mb.id AND tx.master_booking_sequence = 1   
            
            LEFT JOIN (
                SELECT journey_id, reference_no FROM train_bookings
                UNION
                SELECT journey_id, reference_no FROM flight_bookings
                UNION
                SELECT journey_id, reference_no FROM hotel_bookings
                UNION
                SELECT journey_id, reference_no FROM bus_bookings
                UNION
                SELECT journey_id, reference_no FROM bookings
            ) AS ref ON ref.journey_id = mb.id
            
            where mb.admin_id = '$admin_id'
            
            GROUP BY 
                mb.id;";



            $sql = mysqli_query($this->db, $query);
            $masterBookings = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $masterBookings[$row['id']] = $row;
            }
    
            if (empty($masterBookings)) {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                return $this->response($this->json($response), 200);
            }
    
            // Step 2: Fetch all bookings in a single query using UNION ALL
            $bookingQuery = "
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'train' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM train_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    date_of_journey as journey_date,
                    id,
                    reference_no,
                    'bus' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bus_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    pickup_datetime as journey_date,
                    id,
                    reference_no,
                    'taxi' AS module,
                    status_auth1,
                    status_auth2,
                    status_user AS status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM bookings
                UNION ALL
                SELECT 
                    journey_id,
                    departure_date as journey_date,
                    id,
                    reference_no,
                    'flight' AS module,
                    status_approver AS status_auth1,
                    NULL AS status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM flight_bookings
                UNION ALL
                SELECT 
                    journey_id,
                    arrival_datetime as journey_date,
                    id,
                    reference_no,
                    'hotel' AS module,
                    status_auth1,
                    status_auth2,
                    status_spoc,
                    status_employee,
                    status_auth_taxivaxi,
                    is_assign
                FROM hotel_bookings
            ";
    
            $bookingResult = mysqli_query($this->db, $bookingQuery);
            $bookingsByJourney = [];
    
            while ($booking = mysqli_fetch_assoc($bookingResult)) {
                $jid = $booking['journey_id'];
                $bookingsByJourney[$jid][] = $booking;
            }
    
            // Step 3: Process each master booking and enrich it
            $finalResult = [];
            foreach ($masterBookings as $mbId => $mb) {
                $mb['bookings'] = [];
                $mb['is_approved'] = 0;
                $mb['is_rejected'] = 0;
                $mb['is_vendor_approved'] = 0;
                $mb['is_vendor_rejected'] = 0;
                $mb['is_cancelled'] = 0;
                $mb['is_assigned'] = 0;
                
                $mb['latest_journey_date'] = null;
                $mb['is_older_than_24hrs'] = 0;
    
                $allCancelled = true;
                $allAssigned = true;
    
                if (!empty($bookingsByJourney[$mbId])) {
                    foreach ($bookingsByJourney[$mbId] as $b) {
                        // Status handling
                        $isApproved = ($b['status_auth1'] == '1' || $b['status_auth2'] == '1');
                        $isRejected = ($b['status_auth1'] == '2' || $b['status_auth2'] == '2' || $b['status_spoc'] == '2');
                        $isCancelled = ($b['status_employee'] == '2');
                        $isAssigned = ($b['is_assign'] == '1');
                        $isVendorApproved = ($b['status_auth_taxivaxi'] == '1' || $b['status_auth_taxivaxi'] == '3');
                        $isVendorRejected = ($b['status_auth_taxivaxi'] == '2');
    
                        $b['is_approved'] = $isApproved ? 1 : 0;
                        $b['is_rejected'] = $isRejected ? 1 : 0;
                        $b['is_cancelled'] = $isCancelled ? 1 : 0;
                        $b['is_assigned'] = $isAssigned ? 1 : 0;
                        $b['is_vendor_approved'] = $isVendorApproved ? 1 : 0;
                        $b['is_vendor_rejected'] = $isVendorRejected ? 1 : 0;
    
                        if ($b['is_approved']) $mb['is_approved'] = 1;
                        if ($b['is_rejected']) $mb['is_rejected'] = 1;
                        if ($b['is_vendor_approved']) $mb['is_vendor_approved'] = 1;
                        if ($b['is_vendor_rejected']) $mb['is_vendor_rejected'] = 1;
                        if (!$b['is_cancelled']) $allCancelled = false;
                        if (!$b['is_assigned']) $allAssigned = false;
                        
                        if (!empty($b['journey_date'])) {
                            $currentTimestamp = strtotime($b['journey_date']);
                            if (
                                empty($mb['latest_journey_date']) ||
                                $currentTimestamp > strtotime($mb['latest_journey_date'])
                            ) {
                                $mb['latest_journey_date'] = $b['journey_date'];
                            }
                        }
    
                        $mb['bookings'][] = $b;
                    }
    
                    $mb['is_cancelled'] = $allCancelled ? 1 : 0;
                    $mb['is_assigned'] = $allAssigned ? 1 : 0;
                    
                    if (!empty($mb['latest_journey_date'])) {
                        $latestTimestamp = strtotime($mb['latest_journey_date']);
                        $twentyFourHoursAgo = strtotime('-24 hours');
                        if ($latestTimestamp < $twentyFourHoursAgo) {
                            $mb['is_older_than_24hrs'] = 1;
                        }
                    }
                }
    
                if ($mb['is_older_than_24hrs'] == 1) {
                    $finalResult[] = $mb;
                }
            }
    
            $result = array('access_token' => $token_id, 'Bookings' => $finalResult);
            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
}

// Initiiate Library
$api = new MASTERBOOKINGS;
$api->processApi();
?>
