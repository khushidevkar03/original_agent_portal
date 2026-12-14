<?php

ini_set('memory_limit', '-1');
//ini_set('display_errors', 1);
header("Access-Control-Allow-Origin: *");
// error_reporting(E_ALL);
///require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "mail_templates.php";
// include "ct_mail_templates.php";
include "updated_ct_mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");
require_once('../phpMailer/class.phpmailer.php');

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");

define("TAXIVAXI_FLIGHT_NUMBER", "8010412355, 9654491644");
//define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
define("TAXIVAXI_FLIGHT_EMAILS", "corporate.oe@taxivaxi.com");
// define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");

class API extends REST {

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

    function createTicketHTML($rlt, $flights) {
        $booking_ref_no = $rlt['reference_no'];
        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";

        switch ($no_of_stops) {
            case 0: {
                    $str_stops = "Non Stop";
                    break;
                }
            case 1: {
                    $str_stops = "1 Stop";
                    break;
                }
            default: {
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
						<img src="taxi-head-format.png">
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
										<p style="margin:0;padding-left:5px;">BAI Infosolutions Private Limited<br>
											1/1075/1/2 GF 4, Mehrauli<br>
											New Delhi 110030<br>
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
													<td width="60%;">07AAGCB3556P1Z7</td>
												</tr>
												<tr>
													<th align="left">Pan Number : </th>
													<td>AAGCB3556P</td>
												</tr>
												<tr>
													<th align="left">CIN Number : </th>
													<td>U72200DL2015PTC283027</td>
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
						<p>Check-In(Adult & Child) 15 KG / person</p>
						<p>Cabin(Adult & Child) 7 KG / person</p>
						<p>Please check with the airline on the dimensions of the baggage. The baggage policy is only indicative and can change any time. You are advised to check with the airline before travel to know latest baggage policy.</p>
						<p>
						 You are advised to check with the airline for extra baggage charges Terms & Conditions.
						</p><br>
						<p>
							<strong>*Please reach the airport 2 hrs prior to the flight time to avoid last minute issues if any.</p>
						</p>
						<p>
							<strong>*Please Check for the RTPCR Test requirement before boarding.</p>
						</p>
					</div>


				</div>
				<!--<div id="footer" style="position: absolute; bottom: 0; background-color: #efefef; text-align: center; width: 100%;">BAI INFOSOLUTIONS PRIVATE LIMITED</div>-->
			</body>
			</html>';
        return $html;
    }

    function createTravelParoTicketHTML($rlt, $flights) {
        $booking_ref_no = $rlt['reference_no'];
        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";

        switch ($no_of_stops) {
            case 0: {
                    $str_stops = "Non Stop";
                    break;
                }
            case 1: {
                    $str_stops = "1 Stop";
                    break;
                }
            default: {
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
						<p>Check-In(Adult & Child) 15 KG / person</p>
						<p>Cabin(Adult & Child) 7 KG / person</p>
						<p>Please check with the airline on the dimensions of the baggage. The baggage policy is only indicative and can change any time. You are advised to check with the airline before travel to know latest baggage policy.</p>
						<p>
						 You are advised to check with the airline for extra baggage charges Terms & Conditions.
						</p><br>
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

    public function createPDF($rlt, $html) {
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

        $people = $rlt['People'][0];
        $people_name = str_ireplace(' ', '_', $people['people_name']);
        $output_path = "/home2/taxvaxin/public_html/business/images/flight_tickets/";
        //$output_path = "C:\\xampp\\htdocs\\corp.tv\\public_html\\sxlsx\\flight_tickets\\";
        $pdf->Output($output_path . $reference_no . '-' . $people_name . '.pdf', 'F');

        //============================================================+
        // END OF FILE
        //============================================================+
        $pdf_url = BASE_URL_IMG . "flight_tickets/" . $reference_no . '-' . $people_name . '.pdf';
        return $output_path . $reference_no . '-' . $people_name . '.pdf';
    }

    //----------------------------------Bookings-Company Admin------------------------------//


    private function adminClearFlightInvoice() {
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

    private function adminCommentFlightInvoice() {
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

    //Add Flight Booking

    public function addFlightBooking() {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        //$spoc_id = $this->_request['spoc_id'];
        $user_type = $this->_request['user'];

        $spoc_id = $this->checkSpoc($token_id);

        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);
        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);
        $spoc_comment = "";
        $ass_code = $this->_request['ass_code'];
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        if($this->_request['flight_type']){
            $flight_type = $this->_request['flight_type'];
        }else{
            $flight_type = 'Domestic';
        }

        $departure_date = $this->_request['departure_date'];
        $return_date = $this->_request['return_date'];
        //$usage_type = $this->_request['usage_type'];
        $seat_type = $this->_request['seat_type'];
        $trip_type = $this->_request['trip_type'];
        $no_of_seats = $this->_request['no_of_seats'];
        $preferred_flight = $this->_request['preferred_flight'];
        $has_single_employee = $this->_request['has_single_employee'];
        $send_email = '1';
        $send_sms = '1';
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $assessment_city = $this->_request['assessment_city'];

        $booking_datetime = date('Y-m-d H:i:s', time());
        $send_email = '1';
        $send_sms = '1';

        $i = 1;
        $a_id = array();
        $a_name = array();
        $a_contact = array();
        $a_age = array();
        $a_gender = array();
        $a_id_proof_type = array();
        $a_id_proof_no = array();
        $a_email = array();

        if ($has_single_employee == '1') {
            $no_of_seats = 1;
            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");
            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
            array_push($a_id, $rltp['id']);
            array_push($a_name, $rltp['people_name']);
            array_push($a_contact, $rltp['people_contact']);
            array_push($a_email, $rltp['people_email']);
            array_push($a_age, $rltp['age']);
            array_push($a_gender, $rltp['gender']);
            array_push($a_id_proof_type, $rltp['id_proof_type']);
            array_push($a_id_proof_no, $rltp['id_proof_no']);
        } 
        else
        {
            for ($i; $i <= (int) $no_of_seats; $i++) {
                array_push($a_id, $this->_request['employee_id_' . $i]);
                //array_push($a_name,$this->_request['employee_name_'.$i]);
                array_push($a_contact, $this->_request['contact_' . $i]);
                array_push($a_age, $this->_request['age_' . $i]);
                array_push($a_gender, $this->_request['gender_' . $i]);
                array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);
                array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);
                //array_push($a_email,$this->_request['employee_email_'.$i]);
            }
        }
        
        
                
        foreach($a_id as $emp_id){
            $sql_emp = mysqli_query($this->db, "SELECT b.is_invoice,b.id,b.reference_no,u.user_name,b.status_spoc,b.status_employee,b.status_approver,b.status_auth_taxivaxi
            from flight_bookings `b`
            left join users `u` on b.user_id = u.id
            left join people_flight_bookings `pfb` on b.id = pfb.booking_id
            where from_city = '$from_city' and departure_date = '$departure_date' and pfb.people_id = '$emp_id' 
            and b.status_spoc != 2 and b.status_approver != 2 and b.status_auth_taxivaxi != 2");
            
            if(mysqli_num_rows($sql_emp) > 0) {
                $rlt_emp = mysqli_fetch_array($sql_emp, MYSQLI_ASSOC);
                $refno = $rlt_emp['reference_no'];
                $spoc = $rlt_emp['user_name'];
                $is_invoice = $rlt_emp['is_invoice'];
                $booking_id = $rlt_emp['id'];
                
                if($is_invoice == 1){
                    $sql_emp1 = mysqli_query($this->db, "SELECT b.is_cancelled
                    from flight_invoice `b`
                    where b.booking_id = '$booking_id' and b.is_cancelled = 0 ");
                    
                    if(mysqli_num_rows($sql_emp1) > 0) {
                        $response = array('success' => "0", 'error' => "As per the given details, Booking ID $refno has already been created by $spoc.");
                        $this->response($this->json($response), 200);
                    }
                }else{
                    $response = array('success' => "0", 'error' => "As per the given details, Booking ID $refno has already been created by $spoc.");
                    $this->response($this->json($response), 200);
                }
                
               
            }
            
        }

        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];
        $corporate_code = $rlt_auth_check['corporate_code'];
        $auth_accept_time = 'NULL';
        $status = 1; //Pending for Approval
        if ($has_auth_level == '1') {
            $status_approver = '0'; // Need to be changed
            $auth_accept_time = '0000-00-00 00:00:00';
        }  
        else {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; //Approved
        }

        $sql_approver = mysqli_query($this->db, "SELECT * from flight_approvers WHERE admin_id='$admin_id' LIMIT 1");
        
        
        if (mysqli_num_rows($sql_approver) > 0) {
            $rlt_approver = mysqli_fetch_array($sql_approver, MYSQLI_ASSOC);
            if ($rlt_approver['id']) {
    
                $approver_id = $rlt_approver['id'];
    
            }
        }else {

            $approver_id = 0;

        }

        $query = "INSERT into flight_bookings (admin_id, group_id, subgroup_id,approver_id,
				user_id, from_city, to_city, seat_type, departure_date,return_date, preferred_flight, no_of_seats, 
				assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,assessment_city,trip_type,flight_type) 
				VALUES 
				('$admin_id', '$group_id', '$subgroup_id','$approver_id','$spoc_id', '$from_city', '$to_city', '$seat_type','$departure_date','$return_date', '$preferred_flight', $no_of_seats,'$ass_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time', $status, '$booking_datetime', 'Flight','$assessment_city','$trip_type','$flight_type')";

        if (!mysqli_query($this->db, $query)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        
        $query = "UPDATE flight_bookings set
	           created_by = '$spoc_id',created_type ='spoc',is_app_web ='2',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        mysqli_query($this->db, $query);
            
        $reference_no = "TV" . "FLY" . str_pad($booking_id, 4, "0", STR_PAD_LEFT);
        try {
            $query = "UPDATE flight_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }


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


        $sql = mysqli_query($this->db, "select b.*, ssi.sender_id `sms_sender_id`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,a.is_sms_sent,a.is_whatsapp_sent from flight_bookings `b` 
				INNER join users `u` on b.user_id = u.id
				INNER join `groups` `g` on b.group_id = g.id
				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				INNER join subgroups `sg` on b.subgroup_id = sg.id
				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				INNER join admins `a` on b.admin_id = a.id
				INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id 
				where b.id = '$booking_id'");

        $oes = array();
        $booking_details = array();
        $passenger_name_contact_no = '';
    
        if (mysqli_num_rows($sql) > 0) 
        {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $booking_details['sms_sender_id'];
            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        
            $is_sms_sent = $booking_details['is_sms_sent'];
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


        $sms_nodes = array();
        //Email to Employee
            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Flight');
            $user_type='spoc';
          //  $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Flight',$sms_sender_id,$has_auth_level,'flight@cotrav.co','Add-Booking');
            $to="";
            $cc_addresses = "";
     
        if ($has_auth_level == '1') {

            if ($send_email == '1') {

                if ($sms_sender_id == 'TXIVXI'){
                    //Communication to Approver
                    $mail_body = flightBookingCreatedToApprover($booking_details, $oes);
                     $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Need Approval ", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");

                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingCreatedToApprover($booking_details,'Approver 2', $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                }

            }
        }else{
                
            if (in_array($user_type, ['Employee', 'employee','Employee (online)'])) {
                //Email to Employee
                foreach ($oes as $oe) {

                if ($send_email == '1') {

                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = flightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | New Flight Booking ", $mail_body,"", "flight@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Flight Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
            }
            }else{
                //Communication to Spoc
                if ($send_email == '1') {
    
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = flightBookingCreatedToSPOC($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | New Flight Booking ", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");
    
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Flight Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                    }
    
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

        if($sms_sender_id == 'TXIVXI'){
            //sms to spoc
            if ($has_auth_level == '1')
                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
            else
                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
    
            $data['contact_no'] = $booking_details['user_contact'];
            $data['msg'] = $m;
            $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
            //*sendESMS($booking_details['user_contact'], $m);
        }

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

                    $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                    
                    $regards = $email_content_details['regards'];

                    
                    
                    if($is_whatsapp_sent){
                        
                        // $dynamicData2 = [$approver1,$refno,'Flight'];
                        
                        $dynamicData2 = [$approver1,$refno,'Flight',$regards];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData2);
    
                            
                        if($approver1contact != $approver2contact){
                            // $dynamicData1 = [$approver2,$refno,'Flight'];
                                                    
                            $dynamicData1 = [$approver2,$refno,'Flight',$regards];
                                
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData1);
                        }
                        
                        
                    }
                    
                    

                }

            }

        }

        if ($has_auth_level != '1') {

            if ($send_sms == '1') {
    
                if ($sms_sender_id == 'TXIVXI'){
    
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $from_city . "<br>To: " . $to_city . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>TaxiVaxi";
    
                     $this->sendAsyncEmail("sendEmail",TAXIVAXI_FLIGHT_EMAILS, "$ref_no | New Flight Booking ", $mail_body,"", "flight@cotrav.co","","","");
    
                }else if ($sms_sender_id == 'COTRAV'){
    
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $from_city . "<br>To: " . $to_city . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>Cotrav";

                    $this->sendAsyncEmail("sendCotravEmail",'flight@cotrav.co', "$ref_no | New Flight Booking ", $mail_body,"", "flight@cotrav.co","","","");
    
                }
    
                if($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $dynamicData = ['flight',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                       

                    }

                    

                }
    
            }
        }
            
        $result = array('access_token' => $token_id, 'Message' => "Booking $ref_no Added Successfully", 'booking_id' => $booking_id, 'booking_details' => $booking_details,);
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    //----------------------------------People -Dashboard------------------------------//
    //*********************************************************************************************************************//
    //Group Auth (Level 2)
    //**************************************************************************************************//


    private function getAllApproverFlightBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkApprover($token_id);
        $type = $this->_request['type'];
        try {
            switch ($type) {
                case '1':  //ALL
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id'  
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_approver NOT IN (0,2,4) AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '2':  //Active Pending
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id' and b.is_invoice = 0
						AND b.departure_date > DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc = 1 AND b.status_employee = 1 AND b.status_approver IN (0,4) AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '3':  //Active Approved
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id' and b.is_invoice = 0
						AND b.departure_date > DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_approver = 1 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '4':  //Archived
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id' and b.is_invoice = 0
						AND b.departure_date <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_approver != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '5':  //Cancelled
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id' and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2)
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


    
    private function getAllAuthoneFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $type = $this->_request['type'];
        
        $page_no = $this->_request['page_no'];
        
        if (empty($page_no))
            $page_no = 1;
        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';
        
        try {

            $query = "SELECT b.*,
						sg.subgroup_name, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date
						from flight_bookings `b`
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')";

            switch ($type) {
                case 'approved': {
                        $query .= " AND (b.departure_date >= CURDATE()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2) AND (b.status_approver = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND (b.departure_date >= CURDATE()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2) AND (b.status_approver = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND (b.departure_date < NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }
            $query2 = $query . " order by b.id desc LIMIT $next_limit_from,10";
            $query.= " order by b.id desc LIMIT $limit_from,10";

            $sql = mysqli_query($this->db, $query);
            
            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = 'blue';

                    $status_approver = $rlt['status_approver'];

                    $status_company = '';
                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

                    if ($status_approver == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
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
                    
                    $people = array();
                    $sql2 = mysqli_query($this->db, "SELECT * from people `p` left join people_flight_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        array_push($people, $rlt2);
                    }
                    $rlt['People'] = $people;

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($departure_date) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
                }
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings,'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAdminFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];
        $type = $this->_request['type'];
        
        $page_no = $this->_request['page_no'];
        
        if (empty($page_no))
            $page_no = 1;
        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';
        
        try {

            $query = "SELECT b.*,
						sg.subgroup_name, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date
						from flight_bookings `b`
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.admin_id = '$admin_id'";

            switch ($type) {
                case 'approved': {
                        $query .= " AND (b.departure_date >= CURDATE()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2) AND (b.status_approver = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND (b.departure_date >= CURDATE()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2) AND (b.status_approver = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND (b.departure_date < NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }
            $query2 = $query . " order by b.id desc LIMIT $next_limit_from,10";
            $query.= " order by b.id desc LIMIT $limit_from,10";
            
            // echo $query;die;

            $sql = mysqli_query($this->db, $query);
            
            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = 'blue';

                    $status_approver = $rlt['status_approver'];

                    $status_company = '';
                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

                    if ($status_approver == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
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
                    
                    $people = array();
                    $sql2 = mysqli_query($this->db, "SELECT * from people `p` left join people_flight_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        array_push($people, $rlt2);
                    }
                    $rlt['People'] = $people;

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($departure_date) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
                }
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings,'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) {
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
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')";

            switch ($type) {
                case 'approved': {
                        $query .= " AND (b.departure_date >= CURDATE()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2) AND (b.status_approver = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND (b.departure_date >= CURDATE()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2) AND (b.status_approver = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND (b.departure_date < NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_approver != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }
            $query.= " order by b.id desc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = 'blue';

                    $status_approver = $rlt['status_approver'];

                    $status_company = '';
                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    } elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

                    if ($status_approver == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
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
                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($departure_date) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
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

    private function acceptAuthtwoFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];

        $sql = mysqli_query($this->db, "SELECT id, admin_id FROM flight_bookings where id = '$booking_id' and 
        group_id IN (SELECT id from `groups` where authenticater_id = '$auth_id')");

        if (!mysqli_num_rows($sql) > 0) {
            $this->sendErrorResponse("You are not authorized to Approve this Booking");
        }

        $status = 'Approved';
        try {
            $sql_query = mysqli_query($this->db,"SELECT status_approver from flight_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_approver'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
                $this->response($this->json($response), 200); 
            }
            
            $q = "UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 2', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status' where id = '$booking_id'";

            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, u.user_cid,
                ssi.sender_id `sms_sender_id`, a.corporate_name,ga.name as approver2_name
					from flight_bookings `b`
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Found");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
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


                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Flight',$sms_sender_id,'1','flight@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    //Email to spoc

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 2', 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");

                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingApprovedSpoc($booking_details, $oes, $booking_details['approver2_name'], 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                    }
                }else{
                    foreach ($oes as $oe) 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
    
                                $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");
    
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctflightBookingApproved($booking_details, $oes, $booking_details['approver2_name'], 'oe', $oe["people_name"],$email_content_details);
                                $cc_addresses .= ",parmod.yadav@cotrav.co";
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            }
                    }
                }
                
                if ($sms_sender_id == 'TXIVXI'){
                    //Whatsapp Message to TaxiVaxi
                    $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
    
                    $dynamicData = ["$ref_no", "$corporate_name", "$spoc_name", "$from_city", "$to_city", "$departure_date", "$spoc_contact"];
                    
                    if($admin_id != '1')
                    {
                        $to_numbers = ["918010412355","918750940991"];
                        //$to_numbers = ["917620167793","919881102875"];
                        sendMultiplePostURL("new_flight_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                    }
                }else if($sms_sender_id == 'COTRAV'){

                     if ($admin_id != '1' && $admin_id != '76') {
                        $to_numbers = ["918010412355","918750940991"];
                     
                        $dynamicData = ['flight', $ref_no]; // Make sure $ref_no is defined
                    
                        // Send to all numbers asynchronously
                        foreach ($to_numbers as $number) {
                            $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$number,'accepted_msg_to_taxivaxi_agents',$dynamicData);
                        }
                    
                        // Send to special numbers asynchronously
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7979033267','accepted_msg_to_taxivaxi_agents',$dynamicData);
                    
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7223003615','accepted_msg_to_taxivaxi_agents',$dynamicData);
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
                ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from flight_bookings `b`
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					INNER join admins `a` on b.admin_id = a.id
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
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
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

               $raised_by = $booking_details['created_type'];
                
                if($raised_by != "Employee" || $raised_by != "employee"){

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 1', 'spoc',$booking_details['user_name']);

                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body,"", "flight@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Flight');

                        $mail_body = ctflightBookingRejectedSpoc($booking_details, $oes, $booking_details['approver1_name'], 'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }
                }

                



                //Email to Employees

                foreach ($oes as $oe) 

                {

                    

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,"", "flight@cotrav.co","","","");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Flight');

                            $mail_body = ctflightBookingRejected($booking_details, $oes, $booking_details['approver1_name'], 'oe', $oe["people_name"],$email_content_details);


                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }

                        }

                       

                    

                }
                
                
                $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                
                $regards = $email_content_details['regards'];
                
                $support_number = $email_content_details['flight_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . TAXIVAXI_HOTEL_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    //sendESMS($booking_details['user_contact'], $m);



                    //SMS to Approver 1

                    /* $m = "Dear ".$booking_details['approver1_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_HOTEL_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['approver2_contact'], $m); */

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

                    

                    // $dynamicData = [$user_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Flight',$support_number,$regards];
                    
                    if($is_whatsapp_sent){
                    $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$booking_details['user_contact'],'booking_rejected_by_approver_to_user',$dynamicData);
                    }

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

                        

                        // $dynamicData = [$people_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Flight',$support_number,$regards];
                        
                        if($is_whatsapp_sent){
                            $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$oe['people_contact'],'booking_rejected_by_approver_to_user',$dynamicData);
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

    private function acceptAuthoneFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];

        $sql = mysqli_query($this->db, "SELECT id, admin_id FROM flight_bookings where id = '$booking_id' and subgroup_id IN (SELECT id from subgroups where authenticater_id = '$auth_id')");

        if (!mysqli_num_rows($sql) > 0) {
            $this->sendErrorResponse("You are not authorized to Approve this Booking");
        }

        $status = 'Approved';
        try {
            $sql_query = mysqli_query($this->db,"SELECT status_approver from flight_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_approver'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
                $this->response($this->json($response), 200); 
            }
            
            $q = "UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 1', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status' where id = '$booking_id'";

            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, u.user_cid,
                ssi.sender_id `sms_sender_id`, a.corporate_name,sga.name as approver1_name
					from flight_bookings `b`
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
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

                

                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Flight',$sms_sender_id,'1','flight@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 1', 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");

                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingApprovedSpoc($booking_details, $oes, $booking_details['approver1_name'], 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                    }
                }else{
                foreach ($oes as $oe) 
                {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingApproved($booking_details, $oes, $booking_details['approver1_name'], 'oe', $oe["people_name"],$email_content_details);
                            $cc_addresses .= ",parmod.yadav@cotrav.co";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                }  
                }

                
                
                if ($sms_sender_id == 'TXIVXI'){

                    //Whatsapp Message to TaxiVaxi
                    $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
    
                    $dynamicData = ["$ref_no", "$corporate_name", "$spoc_name", "$from_city", "$to_city", "$departure_date", "$spoc_contact"];
                    
                    if($admin_id != '1')
                    {
                        $to_numbers = ["918010412355","918750940991"];
                        //$to_numbers = ["917620167793","919881102875"];
                        sendMultiplePostURL("new_flight_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                    }
                }else if($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $to_numbers = ["918010412355","918750940991"];

                        foreach($to_numbers as $number){

                            $dynamicData = ['flight',$ref_no];

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($number,'accepted_msg_to_taxivaxi_agents', $dynamicData);

                        }

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                       

                    }

                    

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else {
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
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        }

        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver', rejected_by='Approver 2' where id = '$booking_id'");
            if (mysqli_affected_rows($this->db) > 0) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from flight_bookings `b`
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					INNER join admins `a` on b.admin_id = a.id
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
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];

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
                
                $raised_by = $booking_details['created_type'];
                
                if($raised_by != "Employee" || $raised_by != "employee"){
                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 2', 'spoc',$booking_details['user_name']);

                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body,"", "flight@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Flight');

                        $mail_body = ctflightBookingRejectedSpoc($booking_details, $oes, $booking_details['approver2_name'], 'spoc',$booking_details['user_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }
                }

                



                //Email to Employees

                foreach ($oes as $oe) 

                {

                    
                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,"", "flight@cotrav.co","","","");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Flight');

                            $mail_body = ctflightBookingRejected($booking_details, $oes, $booking_details['approver2_name'], 'oe', $oe["people_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }

                        }



                }
                
                
                $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                
                $regards = $email_content_details['regards'];
                
                $support_number = $email_content_details['flight_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    //sendESMS($booking_details['user_contact'], $m);

                    //SMS to Approver 1

                    /* $m = "Dear ".$booking_details['approver2_name'].",\n\nflight Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nflight Type: ".$booking_details['flight_type_priority_1']."\n\nPlease call at ".TAXIVAXI_FLIGHT_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['approver2_contact'], $m); */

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

                    

                    // $dynamicData = [$user_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Flight',$support_number,$regards];
                    
                    if($is_whatsapp_sent){
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$booking_details['user_contact'],'booking_rejected_by_approver_to_user',$dynamicData);
                    }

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

                        

                        // $dynamicData = [$people_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                        
                         $dynamicData = [$people_name,$refno,'Flight',$support_number,$regards];
                        
                        if($is_whatsapp_sent){

                            $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$oe['people_contact'],'booking_rejected_by_approver_to_user',$dynamicData);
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
                $response = array('success' => "0", 'error' => 'Oops!!! Something Went Wrong while rejecting the booking!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    private function rejectSpocFlightBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkSpoc($token_id);
        $booking_id = $this->_request['booking_id'];
        
        if($this->_request['reason_cancel']){
            $reason = $this->_request['reason_cancel'];
        }else{
            $reason = 'NA';
        }
        
        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_spoc = '2', spoc_cancel_date=now(),status='Cancelled By SPOC',spoc_cancel_reason='$reason' where id = '$booking_id'");
            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name,ssi.sender_id `sms_sender_id` from flight_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb);

                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['reference_no'] = $resultb['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $admin_id = $booking_details['admin_id'];
                
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_flight_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                
                //Email to Employees
                foreach ($oes as $oe) 
                {
                    if($oe['people_email'] != $booking_details['email'])
                    {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,"", "flight@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                            $mail_body = ctflightBookingRejected($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"],$email_content_details);
                              $this->sendAsyncEmail("sendCotravEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,"", "flight@cotrav.co","","","");
                        }
                        
                    }
                }
                
                if ($sms_sender_id == 'COTRAV'){
                    
                    foreach ($oes as $oe) {
                    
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

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);
                    
                    
                    }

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
    //Get All Bookings with Details 
    private function getAllFlightBookings() {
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

    private function getAllTaxivaxiFlightBookings() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {

            switch ($type) {
                case '1':  //Active (Unassigned)
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						WHERE b.departure_date > DATE_SUB(now(), INTERVAL 1 DAY)
						AND b.status_spoc != 2 AND b.status_employee != 2 and b.status_approver != 2 and b.status_auth_taxivaxi NOT IN (2,3)";
                        break;
                    }
                case '4':  //Archived Assigned
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id 
						where b.departure_datetime_taxivaxi < DATE_SUB(NOW(), INTERVAL 1 DAY)
						AND b.status_spoc = 1 AND b.status_employee = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and b.is_invoice = 1 order by b.departure_date desc";
                        break;
                    }
                case '3':  //Archived Unassigned
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id 
						where b.departure_date < DATE_SUB(NOW(), INTERVAL 1 DAY) 
						AND b.status_spoc = 1 AND b.status_employee = 1 and b.status_approver = 1 and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 order by b.departure_date desc";
                        break;
                    }
                case '5': //Cancelled /Rejected
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 2 OR b.status_employee = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2 order by b.departure_date desc";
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
						AND b.status_spoc = 1 AND b.status_employee = 1  and b.status_approver = 1 and b.status_auth_taxivaxi = 3 order by b.departure_date asc";
                        break;
                    }
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

                    if (mysqli_num_rows($sql2) > 0) {
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $rlt['employee_name'] = $rlt2['employee_name'];
                        $rlt['employee_contact'] = $rlt2['employee_contact'];
                        $rlt['employee_email'] = $rlt2['employee_email'];
                        $rlt['employee_cid'] = $rlt2['employee_cid'];
                    }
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

    private function acceptTaxivaxiFlightBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='Accepted By TaxiVaxi' where id = '$booking_id'");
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

    private function rejectTaxivaxiFlightBooking() {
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

        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];
        $img_name = $this->save_image($img_string, $img_ext, 'cancel_request_proofs', $booking_id);
        $image_url = BASE_URL_IMG . "cancel_request_proofs/" . $img_name;
        if (!$cancelled_by)
            $cancelled_by = 'TaxiVaxi';

        try {
            if ($cancelled_by) {
                switch ($cancelled_by) {
                    case 'Spoc': {
                            $query = mysqli_query($this->db, "UPDATE flight_bookings set 
							status_spoc = '2' , spoc_cancel_date = now(), spoc_cancel_reason = '$reason',status='Cancelled By SPOC'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 1': {
                            $query = mysqli_query($this->db, "UPDATE flight_bookings set 
							status_auth1 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 1'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 2': {
                            $query = mysqli_query($this->db, "UPDATE flight_bookings set 
							status_auth2 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 2'
							where id = '$booking_id'");
                            break;
                        }
                    case 'TaxiVaxi': {
                            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_auth_taxivaxi = '2' , taxivaxi_reject_time = now(), taxivaxi_comment = '$reason',status='Rejected By TaxiVaxi' where id = '$booking_id'");
                            break;
                        }
                }
            }

            if ($query) {
                mysqli_query($this->db, "INSERT INTO flight_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email` 
					from flight_bookings `b` 
					left join room_types `rt` on b.room_type = rt.id 
					left join users `u` on b.user_id = u.id 
					left join admins `a` on b.admin_id = a.id 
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
                    $checkin_date = date('d M Y', strtotime($booking_details['arrival_datetime']));
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Rejected");
                    $this->response($this->json($response), 200);
                }
                if ($is_assign == 0) {
                    //SMS to SPOC
                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by TaxiVaxi.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: $checkin_date\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $sms_spoc);
                    //SMS to Employee
                    /* $m = "Dear ".$booking_details['user_name'].",\n\nYour Hotel Booking is rejected by TaxiVaxi.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: $checkin_date\nRoom Type: ".$booking_details['room_type_name']."\nRoom Occupancy: ".$booking_details['room_occupancy']."\n\nPlease call at ".TAXIVAXI_FLIGHT_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
                      //sendESMS($booking_details['people_contact'],$m); */
                }
                /* else
                  { */
                if ($admin_id == 1) {  //If Client is TCS
                    if ($is_invoice == 1) {
                        if ($sub_total)
                            mysqli_query($this->db, "UPDATE meal_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='8' where id = '$invoice_id' ");
                    }
                }
                //}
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

    private function assignFlightBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $seat_type = $this->_request['seat_type'];
        $trip_type = $this->_request['trip_type'];
        $flight_type = $this->_request['flight_type'];
        $booking_id = $this->_request['booking_id'];
        $flight_name = $this->_request['flight_name_0'];
        $flight_number = $this->_request['flight_no_0'];
        $ticket_number = $this->_request['ticket_number'];
        $pnr_number = $this->_request['pnr_no_0'];
        $portal_used = $this->_request['portal_used'];
        $departure_datetime_taxivaxi = $this->_request['depart_0'];
        $departure_point_taxivaxi = $this->_request['from_0'];
        $total = $this->_request['total'];
        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $no_of_stops = $this->_request['no_of_stops'];
        $vendor_bill_no = $this->_request['vendor_bill_no'];

        //Each flight details
        $flights = array();
        for ($i = 0; $i <= $no_of_stops; $i++) {
            $flights[$i]['from_city'] = $this->_request['from_' . $i];
            $flights[$i]['to_city'] = $this->_request['to_' . $i];
            $flights[$i]['departure_datetime'] = $this->_request['depart_' . $i];
            $flights[$i]['arrival_datetime'] = $this->_request['arrival_' . $i];
            $flights[$i]['flight_name'] = $this->_request['flight_name_' . $i];
            $flights[$i]['flight_no'] = $this->_request['flight_no_' . $i];
            $flights[$i]['pnr_no'] = $this->_request['pnr_no_' . $i];
        }

        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set seat_type = '$seat_type', trip_type = '$trip_type', flight_type = '$flight_type', flight_name = '$flight_name', flight_number = '$flight_number', departure_datetime_taxivaxi = '$departure_datetime_taxivaxi', ticket_number ='$ticket_number', pnr_number = '$pnr_number', portal_used = '$portal_used', departure_point_taxivaxi = '$departure_point_taxivaxi', no_of_stops = $no_of_stops, is_assign = 1, status_auth_taxivaxi = 3, status = 'Assigned' , taxivaxi_assign_time=now(), vendor_bill_no = '$vendor_bill_no'
				where id = '$booking_id'");

            if ($query) {
                //If assigned previously, then delete previous details
                mysqli_query($this->db, "DELETE from flight_booking_flights where booking_id = '$booking_id'");
                //Insert each flight details
                foreach ($flights as $flight) {
                    mysqli_query($this->db, "INSERT INTO flight_booking_flights (booking_id, flight_name, flight_no, pnr_no, from_city, to_city, departure_datetime, arrival_datetime) VALUES ('$booking_id', '" . $flight['flight_name'] . "', '" . $flight['flight_no'] . "', '" . $flight['pnr_no'] . "', '" . $flight['from_city'] . "', '" . $flight['to_city'] . "', '" . $flight['departure_datetime'] . "', '" . $flight['arrival_datetime'] . "')");
                }

                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.flight_mgmt_fee,a.flight_mgmt_fee_international,
					a.flight_mgmt_fee_business, a.flight_mgmt_fee_web_checkin, a.billing_state_id,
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

                $is_archived_booking = 0;

                if (strtotime($depart_date) < time()) {
                    $is_archived_booking = 1;
                }

                //Shall be replaced with proper Sender Name from the Database Later
                if ($sms_sender_id == 'TLPARO') {
                    $sms_sender_name = 'TravelParo';
                    $send_email = 0;
                    $is_archived_booking = 1;
                } else
                    $sms_sender_name = 'TaxiVaxi';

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

                /* $response = array('success' => "0", 'error' => $booking_details);
                  $this->response($this->json($response),200); */
                //$this->sendErrorResponse($trip_type." - ".$flight_type);

                $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
                if ($flight_type == 'Domestic')
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
                else {
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee_international']; //Percentage
                    $flight_mgmt_fee = ($total * $flight_mgmt_fee) / 100;
                }

                if ($seat_type == 'Business')
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee_business'];

                if ($resultb['usage_type'] == 'Web Checkin')
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee_web_checkin'];

                if ($trip_type == 'Round Trip')  //If Round Trip
                    $flight_mgmt_fee = $flight_mgmt_fee * 2;


                $flight_mgmt_fee = round($flight_mgmt_fee * $no_of_seats, 2);

                //Create Invoice 
                $taxivaxi_tax_rate = 18;
                /* $taxivaxi_sbc_rate = 0.5;
                  $taxivaxi_kkc_rate = 0.5;
                  $taxivaxi_service_tax = ($flight_mgmt_fee * $taxivaxi_tax_rate)/100;
                  $taxivaxi_sbc = ($flight_mgmt_fee * $taxivaxi_sbc_rate)/100;
                  $taxivaxi_kkc = ($flight_mgmt_fee * $taxivaxi_kkc_rate)/100; */

                $taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_sbc + $taxivaxi_kkc;

                $mgmt_fee_igst_rate = 18; //floatval($this->_request['mgmt_fee_igst_rate']);
                $mgmt_fee_cgst_rate = 9; //floatval($this->_request['mgmt_fee_cgst_rate']);
                $mgmt_fee_sgst_rate = 9; //floatval($this->_request['mgmt_fee_sgst_rate']);
                $mgmt_fee_igst = ($taxivaxi_charge * $mgmt_fee_igst_rate) / 100; //floatval($this->_request['mgmt_fee_igst']);
                $mgmt_fee_cgst = ($taxivaxi_charge * $mgmt_fee_cgst_rate) / 100; //floatval($this->_request['mgmt_fee_cgst']);
                $mgmt_fee_sgst = ($taxivaxi_charge * $mgmt_fee_sgst_rate) / 100; //floatval($this->_request['mgmt_fee_sgst']);

                $billing_state_id = $booking_details['billing_state_id'];
                if ($billing_state_id != 35) { // If not Delhi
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
                $ticket_html = '';
                if ($sms_sender_id == 'TLPARO')
                    $ticket_html = $this->createTravelParoTicketHTML($booking_details, $flights);
                else
                    $ticket_html = $this->createTicketHTML($booking_details, $flights);

                $file_path = $this->createPDF($booking_details, $ticket_html);
                $file_name = basename($file_path);
                $ticket = BASE_URL_IMG . "flight_tickets/" . $file_name;

                if (!$invoice_id) {
                    /* mysqli_query($this->db,"INSERT INTO flight_invoice (booking_id,ticket,total,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_sbc_rate,taxivaxi_kkc_rate,taxivaxi_service_tax,taxivaxi_sbc,taxivaxi_kkc,taxivaxi_tax_charge,sub_total,created_by,paid_by_taxivaxi) VALUES ('$booking_id','$ticket','$total','$flight_mgmt_fee','$taxivaxi_tax_rate','$taxivaxi_sbc_rate','$taxivaxi_kkc_rate','$taxivaxi_service_tax','$taxivaxi_sbc','$taxivaxi_kkc','$taxivaxi_tax_charge','$sub_total','$auth_id','$paid_by_taxivaxi')"); */
                    mysqli_query($this->db, "INSERT INTO flight_invoice (booking_id,ticket,total,taxivaxi_charge,taxivaxi_tax_rate,mgmt_fee_igst_rate,mgmt_fee_cgst_rate,mgmt_fee_sgst_rate,mgmt_fee_igst,mgmt_fee_cgst,mgmt_fee_sgst,taxivaxi_tax_charge,sub_total,created_by,paid_by_taxivaxi) VALUES ('$booking_id','$ticket','$total','$flight_mgmt_fee','$taxivaxi_tax_rate','$mgmt_fee_igst_rate','$mgmt_fee_cgst_rate','$mgmt_fee_sgst_rate','$mgmt_fee_igst','$mgmt_fee_cgst','$mgmt_fee_sgst','$taxivaxi_tax_charge','$sub_total','$auth_id','$paid_by_taxivaxi')");
                    $invoice_id = mysqli_insert_id($this->db);
                } else
                    mysqli_query($this->db, "UPDATE flight_invoice set ticket='$ticket', total = '$total',taxivaxi_charge = '$flight_mgmt_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate',mgmt_fee_igst_rate ='$mgmt_fee_igst_rate' ,mgmt_fee_cgst_rate = '$mgmt_fee_igst_rate',mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate',mgmt_fee_igst = '$mgmt_fee_igst',mgmt_fee_cgst = '$mgmt_fee_cgst',mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' WHERE  id = '$invoice_id'");

                mysqli_query($this->db, "UPDATE flight_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Invoice Created' where id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO flight_invoice_log (booking_id,ticket_price,paid_by_taxivaxi,created_by) VALUES ('$booking_id','$total','$paid_by_taxivaxi','$auth_id')");

                $oes = array();
                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");

                if (mysqli_num_rows($sqlp) > 0) {
                    $i = 1;
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $people_id = $rltp['id'];
                        $people_name = $rltp['people_name'];

                        if ($is_archived_booking == 0) {
                            $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nFlight: $flight_name ($flight_number)\nPNR No.: $pnr_number\nFlight Type: $flight_type\nSeat Type: $seat_type\nTrip Type: $trip_type\nBoarding Time: $depart_date\nBoarding at:$departure_point_taxivaxi\n\nIn case of any query, please call at " . TAXIVAXI_FLIGHT_NUMBER . ".\n\nRegards,\nTaxiVaxi";
                            sendESMS($rltp['people_contact'], $msg);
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
                    $mail_body = flightBookingAssigned($booking_details, $oes, 'spoc');

                    $mail_subject = $booking_details['reference_no'] . " - " . $oes[0]['people_name'] . " - " . $booking_details['from_city'] . "-" . $booking_details['to_city'] . " Confirmed";

                    //sendSwiftMail($booking_details['user_email'],"Flight Booking Confirmation - ".$booking_details['reference_no'],$mail_body,'','',$file_path);

                    $this->sendAsyncEmail("sendEmail",$booking_details['user_email'], $mail_subject, $mail_body,"", "flight@cotrav.co","","",$file_path);
                    
                    

                    //Email to employee
                    foreach ($oes as $oe) {
                        if ($oe['people_email'] != '' && $oe['people_email'] != 'NA') {
                            $mail_body = flightBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                            $mail_subject = $booking_details['reference_no'] . " - " . $oe['people_name'] . " - " . $booking_details['from_city'] . "-" . $booking_details['to_city'] . " Confirmed";
                            //sendSwiftMail($oe['people_email'],"Flight Booking Confirmation - ".$booking_details['reference_no'],$mail_body,'','',$file_path);
                              $this->sendAsyncEmail("sendEmail",$oe['people_email'], $mail_subject, $mail_body,"", "flight@cotrav.co","","",$file_path);
                        }
                    }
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

    private function getAllFlightInvoices() {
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
            if ($type != '3') { //This can be 3 or 7
                $query = "SELECT 
						b.*,bl.bill_reference_no,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
						u.user_cid, u.user_name, u.user_contact,
						a.corporate_code, a.corporate_name
						from flight_bookings `b`
						INNER join users `u` on b.user_id = u.id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on g.authenticater_id = ga.id
						left join flight_invoice `i` on b.invoice_id = i.id
						left join bills `bl` on i.bill_id = bl.id
						INNER join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1 and i.status = '$type'";
            } else {
                $query = "SELECT 
						b.*,bl.bill_reference_no,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
						u.user_cid, u.user_name, u.user_contact,
						a.corporate_code, a.corporate_name
						from flight_bookings `b`
						INNER join users `u` on b.user_id = u.id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on g.authenticater_id = ga.id
						left join flight_invoice `i` on b.invoice_id = i.id
						INNER join admins `a` on b.admin_id=a.id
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
                    $sql2 = mysqli_query($this->db, "SELECT p.* from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");

                    $people = array();
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $people[] = $rlt2;
                    }
                    $rlt['People'] = $people;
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

    private function viewFlightBooking() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = preg_replace('/\D/', '', $this->_request['booking_id']);
        
        $user_type = $this->_request['user_type'];
        $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'flight');
        
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, 
					u.user_name, u.email `user_email`, u.user_contact,
					i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.voucher `ticket`, i.ticket `ticket_with_price`, i.paid_by_taxivaxi,
					i.created `invoice_created`,i.is_billed,bills.bill_reference_no,bills.created_at `bill_created`,i.comment_client, i.comment_taxivaxi, i.status `invoice_status`
					,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
			        sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`
					from flight_bookings `b` 
					INNER join users `u` on b.user_id = u.id
					left join flight_invoice `i` on b.invoice_id = i.id
					left join bills on i.bill_id = bills.id
					INNER JOIN subgroups `sg` ON b.subgroup_id = sg.id
                    INNER JOIN subgroup_authenticater `sga` ON sga.id = sg.authenticater_id
                    INNER JOIN `groups` `g` ON b.group_id = g.id
                    INNER JOIN group_authenticater `ga` ON ga.id = g.authenticater_id
					where  b.id = '$booking_id'");

            //$sql = mysqli_query("CALL insert('$booking_id')");
            
            
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_assoc($sql);
                $no_of_seats = $result['no_of_seats'];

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

                $result2 = array();
                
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
                        (SELECT AVG(rating) FROM flight_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                    from flight_services_feedback `tsf`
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
				
                $sql2 = mysqli_query($this->db, "SELECT 
							p.*,d.name as designation
							from people `p`
							left join people_flight_bookings `pb` on pb.people_id = p.id 
							left join designations d on d.id = p.designation
							where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_assoc($sql2)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_assoc($sql2)) {
                    array_push($result2, $rlt2);
                }
                $result['Flights'] = $result2;
                
                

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

    /* Add Hotel Voucher */

    private function addMealVoucher() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters 
        $invoice_id = $this->_request['invoice_id'];
        $voucher = $this->_request['voucher'];

        try {
            $query = "update meal_invoice set voucher = '$voucher' where id = '$invoice_id'";
            mysqli_query($this->db, $query);

            $result = array('invoice_id' => $invoice_id, 'image' => $voucher);
            $result = array('access_token' => $token_id, 'invoice' => $result);
            $success = array('success' => "1", 'message' => "Hotel Voucher Added Successfully!!!", 'error' => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function spocCommentMealInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin_id = $this->checkEmployee($token_id);
        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE meal_invoice SET previous_status=status, status=3, 
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', spoc_reject_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }

    private function spocClearMealInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $admin_id = $this->checkEmployee($token_id);
        $accepted_by = $this->_request['accepted_by'];

        $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from meal_invoice `i` left join flight_bookings `b` on i.booking_id = b.id left join admins `a` on b.admin_id = a.id where i.id = '$invoice_id'");
        $has_billing_spoc_auth_level;
        $has_billing_admin_auth_level;
        if (mysqli_num_rows($sql) > 0) {
            $result_a = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];
            $has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];
        }

        if ($has_billing_spoc_auth_level == '1' && $has_billing_admin_auth_level == '0') {
            $query = mysqli_query($this->db, "UPDATE meal_invoice SET previous_status=2, 
				status=6, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
        } else {
            $query = mysqli_query($this->db, "UPDATE meal_invoice SET previous_status=status, 
				status=2, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
        }

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }

    //Request for Higher Bucket Approval By TaxiVaxi
    private function requestHighPriceApproval() {  //If price is more than 5000/-
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $price_range = $this->_request['price_range'];
        $reason = '';
        if ($this->_request['reason_high_price_approval'])
            $reason = $this->_request['reason_high_price_approval'];

        $key = md5(time());

        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_approver = 4, reason_high_price_approval = '$reason', price_range = '$price_range', high_price_request_time = now(), status_auth_taxivaxi = 4,status='Pending for Price Approval', approval_key = '$key' where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,fa.name `approver_name`, fa.email `approver_email`, fa.contact_no `approver_contact`, ga.name `zom_name`, ga.contact_no `zom_contact` 
					from flight_bookings `b` 
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on g.authenticater_id = ga.id
					left join flight_approvers `fa` on b.approver_id = fa.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Error in fetching Booking");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];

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


                //Email to approvers
                $mail_body = "Dear Sir/Ma'am,<br><br>TaxiVaxi has requested for price approval for the Flight Booking Raised By Your Team. Request you to do the needful.<br><br>ID: " . $booking_details['reference_no'] . "<br>ZOM: " . $booking_details['zom_name'] . " (" . $booking_details['zom_contact'] . ")<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Departure Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Class: " . $booking_details['seat_type'] . "<br>Trip Type: " . $booking_details['trip_type'] . "<br>Price Range Available: " . $price_range . "<br>TaxiVaxi Comment: " . $reason . "<br><br>Please call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.<br><br><a href='https://corporate.taxivaxi.com/accept-flight-booking/" . $booking_id . "/" . $key . "' target='_blank'><button class='btn-success'>Accept</button></a>&nbsp;&nbsp;&nbsp;<a href='https://corporate.taxivaxi.com/reject-flight-booking/" . $booking_id . "/" . $key . "' target='_blank'><button class='btn-danger'>Reject</button></a><br><br>Regards,<br>TaxiVaxi Corporate";
                $this->sendAsyncEmail("sendEmail",$booking_details['approver_email'], "$ref_no - Request for Price Approval", $mail_body,"", "flight@cotrav.co","","","");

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



    private function getAllCities() {
        $token_id = $this->_request['access_token'];
        $employee_id = $this->checkEmployee($token_id);

        $admin_id = $this->_request['admin_id'];

        try {
            $sql = mysqli_query($this->db, "select * from cities where is_meal = 1");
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

    private function login() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];
        $password = $this->_request['password'];

        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username) and !empty($password)) {
                /* if(filter_var($username, FILTER_VALIDATE_EMAIL))
                  { */

                $sql = mysqli_query($this->db, "SELECT fa.* from flight_approvers `fa` left join admins `a` on fa.admin_id=a.id where fa.username = '$username' AND fa.password = '$enc_pwd' LIMIT 1");

                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $user_id = $result['id'];
                    if ($result['status'] == '0') {
                        $response = array('success' => "0", "error" => "You are not allowed to login into system");
                        $this->response($this->json($response), 200);
                    }


                    // If success everythig is good send header as "OK" and user details
                    mysqli_query($this->db, "INSERT into flight_approver_access_tokens (approver_id, access_token, login_time) VALUES ('$user_id', '$token',now())");
                    $result = array('access_token' => $token, 'user' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => "Invalid Username or Password");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", "error" => "Please Enter Username and Password");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }

        // If invalid inputs "Bad Request" status message and reason
        $response = array('success' => "0", "error" => "Please Enter Username and Password");
        $this->response($this->json($response), 200);
    }

    private function logout() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkApprover($token_id);

        try {
            mysqli_query($this->db, "DELETE from flight_approver_access_tokens  where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from flight_approvers where id = '$auth_id' LIMIT 1");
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

    private function approverHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkApprover($token_id);

        try {
            $query = "CALL `flightApproverHome`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array('access_token' => $token, 'TotalBookings' => $total_bookings);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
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

    public function checkApprover($token_id) {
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

    public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL) {
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name)
            $img_name = $image_name . "." . $image_ext;
        else
            $img_name = time() . "." . $image_ext;
        $output_path = "/home/taxivaxiin/public_html/business/images/" . $folder_name . "/" . $img_name;
        //$output_path .= "images/".$folder_name."/".$img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; //return image name to save in database
    }

    private function getAllCodes() {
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

    private function getAdminFlightBookingReport() {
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

        try {
            $query = "SELECT b.id,b.assessment_city,
					b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,
					b.status_spoc,b.status_employee,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name,g.zone_name,
					sg.subgroup_name,u.user_name,u.user_cid,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
					from flight_bookings `b` 
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join flight_invoice i on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.admin_id = '$admin_id'";

            if ($from_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.created between '$from_date' and now()";
                else
                    $query .= " and b.departure_date between '$from_date' and now()";
            }
            if ($from_date && $to_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.created between '$from_date' and '$to_date'";
                else
                    $query .= " and b.departure_date between '$from_date' and '$to_date'";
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
                    
                    $rlt2['Employee Cancel Date'] = "";
                    $rlt2['Employee Cancel Time'] = "";

                    if ($rlt['employee_cancel_date']) {
                        $rlt2['Employee Cancel Date'] = explode(' ', $rlt['employee_cancel_date'])[0];
                        $rlt2['Employee Cancel Time'] = explode(' ', $rlt['employee_cancel_date'])[1];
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

                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Cancellation Charge'] = "NA";
                    $rlt2['Tax On Cancellation'] = "NA";
                    if ($rlt['is_invoice_cancelled'] == '1') {
                        $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                        $rlt2['Tax On Cancellation'] = $rlt['tax'];
                    }
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (@15%)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    if ($rlt['is_auto_cleared_by_spoc'] == '1')
                        $rlt2['Is Auto Approved'] = 'Yes';
                    else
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

    private function getAllEmployeeFlightBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token_id);
        $type = $this->_request['type'];

        try {
            switch ($type) {
                case '1':  //Active Assigned  current
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from flight_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_flight_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join flight_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND (tb.departure_date  between now()  and tb.return_date)
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_approver != 2 AND tb.status_auth_taxivaxi = 3
						order by tb.id desc";
                        break;
                    }
                case '2':  //Active Upcoming
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from flight_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_flight_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join flight_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND tb.departure_date > NOW()
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_approver != 2 AND tb.status_auth_taxivaxi != 2
						order by tb.id desc";
                        break;
                    }
                case '3':  //Archived
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from flight_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_flight_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join flight_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						and tb.is_invoice = 0
						AND tb.departure_date < now()
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_approver != 2 AND tb.status_auth_taxivaxi != 2
						order by tb.id desc";
                        break;
                    }
                case '4':  //Cancelled
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from flight_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_flight_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join flight_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						and tb.is_invoice = 0
						and (tb.status_spoc = 2 OR tb.status_employee = 2 OR tb.status_approver = 2 OR tb.status_auth_taxivaxi = 2)
						order by tb.id desc";
                        break;
                    }
            }
            $current_time = time();
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['departure_date'] = date('d M Y', strtotime($rlt['departure_date']));
                    $rlt['return_date'] = date('d M Y', strtotime($rlt['return_date']));

                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_approver = $rlt['status_approver'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    if ($status_auth_taxivaxi == '0')
                        $rlt['is_cancel_allowed'] = 1;
                    else
                        $rlt['is_cancel_allowed'] = 0;

                    $status_company = 'NA';
                    $status_taxivaxi = 'NA';

                    if ($status_spoc == '2')
                        $status_company = "Cancelled | SPOC";
                    elseif ($status_employee == '2')
                        $status_company = "Cancelled | Employee";
                    elseif ($status_approver == '0')
                        $status_company = 'Pending for Approval';
                    elseif ($status_approver == '1')
                        $status_company = 'Approved';
                    elseif ($status_approver == '2')
                        $status_company = 'Rejected | Approver';

                    if ($status_auth_taxivaxi == '0')
                        $status_taxivaxi = 'Pending';
                    if ($status_auth_taxivaxi == '1')
                        $status_taxivaxi = 'Accepted';
                    if ($status_auth_taxivaxi == '2')
                        $status_taxivaxi = 'Rejected';
                    if ($status_auth_taxivaxi == '3')
                        $status_taxivaxi = 'Assigned';

                    $rlt['status_company'] = $status_company;
                    $rlt['status_tv'] = $status_taxivaxi;

                    $booking_id = $rlt['id'];
                    $sql2 = mysqli_query($this->db, "SELECT p.*, pb.comment from people `p` inner join people_flight_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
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

    private function getAllSPOCFlightBookings() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token_id);
        $page_no = $this->_request['page_no'];
        //$people_id = $this->checkEmployee($token_id);
        $type = $this->_request['type'];
        if (empty($page_no))
            $page_no = 1;
        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';
        try {
            switch ($type) {
                case '1':  //Active Assigned  current
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
                                u.user_name, u.user_contact, u.email `user_email`, u.user_cid
                                from flight_bookings `tb`
                                left join users `u` on u.id = tb.user_id
                                left join subgroups `sg` on sg.id = tb.subgroup_id
                                left join flight_invoice `i` on tb.invoice_id = i.id
                                where tb.user_id = $spoc_id
                                AND (tb.departure_date BETWEEN NOW() and tb.return_date)
                                AND tb.status_spoc != 2 AND tb.status_employee != 2  AND tb.status_approver != 2 AND tb.status_auth_taxivaxi = 3
                                ";
                        break;
                    }
                case '2':  //Active Upcoming
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
                            u.user_name, u.user_contact, u.email `user_email`, u.user_cid
                            from flight_bookings `tb`
                            left join users `u` on u.id = tb.user_id
                            left join subgroups `sg` on sg.id = tb.subgroup_id

                            left join flight_invoice `i` on tb.invoice_id = i.id
                            where tb.user_id = $spoc_id
                            AND tb.departure_date >= CURDATE()
                            AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_approver != 2 AND tb.status_auth_taxivaxi != 2
                            ";
                        break;
                    }
                case '3':  //Archived
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
                            u.user_name, u.user_contact, u.email `user_email`, u.user_cid
                            from flight_bookings `tb`
                            left join users `u` on u.id = tb.user_id
                            left join subgroups `sg` on sg.id = tb.subgroup_id

                            left join flight_invoice `i` on tb.invoice_id = i.id
                            where tb.user_id = $spoc_id
                            and tb.is_invoice = 0
                            AND tb.departure_date < now()
                            AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_approver != 2 AND tb.status_auth_taxivaxi != 2
                            ";
                        break;
                    }
                case '4':  //Cancelled
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
                            u.user_name, u.user_contact, u.email `user_email`, u.user_cid
                            from flight_bookings `tb`
                            left join users `u` on u.id = tb.user_id
                            left join subgroups `sg` on sg.id = tb.subgroup_id

                            left join flight_invoice `i` on tb.invoice_id = i.id
                            where tb.user_id = $spoc_id
                            and tb.is_invoice = 0
                            and (tb.status_spoc = 2 OR tb.status_employee = 2 OR tb.status_approver = 2 OR tb.status_auth_taxivaxi = 2)
                            ";
                        break;
                    }
            }
            $query2 = $query . " order by tb.departure_date asc LIMIT $next_limit_from,10";
            if($type=='1' || $type=='2')
            $query .= " order by tb.departure_date asc LIMIT $limit_from,10";
            else
            $query .= " order by tb.departure_date DESC LIMIT $limit_from,10";

            $result = array();

            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);
            $current_time = time();
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_approver = $rlt['status_approver'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    if ($status_auth_taxivaxi == '0')
                        $rlt['is_cancel_allowed'] = 1;
                    else
                        $rlt['is_cancel_allowed'] = 0;

                    $status_company = 'NA';
                    $status_taxivaxi = 'NA';

                    if ($status_spoc == '2')
                        $status_company = "Cancelled | SPOC";
                    elseif ($status_employee == '2')
                        $status_company = "Cancelled | Employee";
                    elseif ($status_approver == '0')
                        $status_company = 'Pending for Approval';
                    elseif ($status_approver == '1')
                        $status_company = 'Approved';
                    elseif ($status_approver == '2')
                        $status_company = 'Rejected | Approver';

                    if ($status_auth_taxivaxi == '0')
                        $status_taxivaxi = 'Pending';
                    if ($status_auth_taxivaxi == '1')
                        $status_taxivaxi = 'Accepted';
                    if ($status_auth_taxivaxi == '2')
                        $status_taxivaxi = 'Rejected';
                    if ($status_auth_taxivaxi == '3')
                        $status_taxivaxi = 'Assigned';

                    $rlt['status_company'] = $status_company;
                    $rlt['status_tv'] = $status_taxivaxi;

                    $booking_id = $rlt['id'];
                    $sql2 = mysqli_query($this->db, "SELECT p.*, pb.comment from people `p` inner join people_flight_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    array_push($result, $rlt);
                }
            }
            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'spoc_id' => $spoc_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function createBillFlightInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $invoice_count = count(explode(',', $invoice_ids));
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM flight_invoice WHERE id IN(" . $invoice_ids . ")";
        $sql = mysqli_query($this->db, $sql_query2);
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $sum_amount = round($result['sub_total'], 2);

        $bk_id = explode(",", $booking_ids)[0];
        $sql_query3 = "SELECT b.admin_id, a.corporate_code FROM flight_bookings `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bk_id'";
        $sql3 = mysqli_query($this->db, $sql_query3);
        $result = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $admin_id = $result['admin_id'];
        $corporate_code = $result['corporate_code'];

        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id, invoice_count) VALUES ('$invoice_ids', '$booking_ids', '$sum_amount', 6, '$admin_id','$invoice_count')");
        $bill_id = (string) mysqli_insert_id($this->db);

        $sql_query = "UPDATE flight_invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $success = array('success' => "1", "error" => "", "response" => $result['sub_total'], "bill_id" => $bill_ref_no);
        $this->response($this->json($success), 200);
    }

    private function searchFlightBookings() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'Taxivaxi': {
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
            case 'cadmin': {
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $pnr_no = $this->_request['pnr_no'];
        $city = $this->_request['city'];
        $pickup_date = $this->_request['pickup_date'];
        $spoc_id = $this->_request['spoc_id'];

        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email, a.corporate_name from flight_bookings `b` left join users `u` on b.user_id = u.id left join admins `a` on b.admin_id=a.id";

        $query .= " WHERE b.reference_no like '%$booking_id%'";

        if ($pnr_no) {
            if ($booking_id)
                $query .= " OR (b.pnr_number like '%$pnr_no%' OR b.ticket_number like '%$pnr_no')";
            else
                $query .= " AND (b.pnr_number like '%$pnr_no%' OR b.ticket_number like '%$pnr_no')";
        }

        if ($city) {
            if ($booking_id)
                $query .= " OR b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.departure_point_taxivaxi like '%$city%'";
            else
                $query .= " AND (b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.departure_point_taxivaxi like '%$city%')";
        }

        if ($pickup_date) {
            if ($booking_id)
                $query .= " OR b.departure_date like '%$pickup_date%' OR b.departure_datetime_taxivaxi like '%$pickup_date%'";
            else
                $query .= " AND (b.departure_date like '%$pickup_date%' OR b.departure_datetime_taxivaxi like '%$pickup_date%')";
        }

        if ($spoc_id) {
            if ($booking_id)
                $query .= " OR b.user_id = '$spoc_id'";
            else
                $query .= " AND b.user_id = '$spoc_id'";
        }

        if ($user_type == 'cadmin')
            $query .= " AND b.admin_id = '$auth_id'";

        $query .= " ORDER BY b.departure_date desc";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    if ($rlt['status_spoc'] == '1' && $rlt['status_employee'] == '1') {
                        if ($rlt['status_approver'] == '0') {
                            $rlt['status'] = "Pending for Approval";
                            $rlt['status_color'] = 'orange';
                        } elseif ($rlt['status_approver'] == '2') {
                            $rlt['status'] = "Cancelled By Approver";
                            $rlt['status_color'] = 'red';
                        } else {
                            if ($rlt['status_auth_taxivaxi'] == '0') {
                                $rlt['status'] = "Approved";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '1') {
                                $rlt['status'] = "Confirmed By TaxiVaxi";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                                $rlt['status'] = "Cancelled By TaxiVaxi";
                                $rlt['status_color'] = 'red';
                            } elseif ($rlt['status_auth_taxivaxi'] == '3') {
                                $rlt['status'] = "Assigned";
                                $rlt['status_color'] = 'green';
                            } elseif ($rlt['status_auth_taxivaxi'] == '4') {
                                $rlt['status'] = "Requested Price Approval";
                                $rlt['status_color'] = 'orange';
                            }
                        }
                    } else {
                        if($rlt['status_spoc'] == '2'){
                            $rlt['status'] = "Cancelled By Spoc";
                            $rlt['status_color'] = 'red';
                        }elseif($rlt['status_employee'] == '2'){
                            $rlt['status'] = "Cancelled By Employee";
                            $rlt['status_color'] = 'red';
                        }
                           
                    }

                    $sqlp = mysqli_query($this->db, "SELECT p.people_name, p.people_contact from people `p` inner join people_flight_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id' order by pb.id LIMIT 1");
                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

                    $rlt['people_name'] = $rltp['people_name'];
                    $rlt['people_contact'] = $rltp['people_contact'];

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

    public function checkSpoc($token_id) {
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

    

    /*
     * 	Encode array into JSON
     */

    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
    
    private function getEmailContentData($admin_id,$service_type){
        if (empty($service_type)) 
        $service_type='';
        $email_content_record = mysqli_query($this->db, "SELECT id FROM admin_email_customize where admin_email_customize.admin_id = '$admin_id'");
        if (mysqli_num_rows($email_content_record) > 0) {
            $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
            where admin_email_customize.admin_id = '$admin_id' AND service_type='$service_type'");
        
            if (mysqli_num_rows($email_content) > 0) {
                $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
            }else{
               $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
                where admin_email_customize.admin_id = '$admin_id' AND service_type=''");
             $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
            }
        }else{
             
           $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
            where admin_email_customize.admin_id = 0 AND service_type='$service_type'");
          
            if (mysqli_num_rows($email_content) == 0) {
                $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
                where admin_email_customize.admin_id = 0 AND service_type=''");
            }
            $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);  
        }
            
        return $email_content_details;
    }
    
    private function searchFlightBooking() {

    $token_id = $this->_request['access_token'];
    $spoc_id = $this->checkSpoc($token_id);

    $booking_id      = isset($this->_request['booking_id']) ? $this->_request['booking_id'] : '';
    $ass_code        = isset($this->_request['assessment_code']) ? $this->_request['assessment_code'] : '';
    $date_type       = isset($this->_request['date_type']) ? $this->_request['date_type'] : '';
    $from_date       = isset($this->_request['from_date']) ? $this->_request['from_date'] : '';
    $to_date         = isset($this->_request['to_date']) ? $this->_request['to_date'] : '';
    $passenger_name  = isset($this->_request['passenger_name']) ? $this->_request['passenger_name'] : '';
    $pnr_number  = isset($this->_request['pnr_number']) ? $this->_request['pnr_number'] : '';
    $flight_number  = isset($this->_request['flight_number']) ? $this->_request['flight_number'] : '';
    $from_city  = isset($this->_request['from_city']) ? $this->_request['from_city'] : '';
	$to_city    = isset($this->_request['to_city']) ? $this->_request['to_city'] : '';
    $flight_name    = isset($this->_request['flight_name']) ? $this->_request['flight_name'] : '';
   

    $extra_where = "";

    if (!empty($booking_id)) {
        $extra_where .= " AND (b.id = '$booking_id' OR b.reference_no = '$booking_id') ";
    }

    if (!empty($ass_code)) {
        $extra_where .= " AND b.assessment_code = '$ass_code' ";
    }

    if (!empty($pnr_number)) {
	   $extra_where .= " AND b.pnr_number = '$pnr_number' ";
	}

    if (!empty($flight_number)) {
	   $extra_where .= " AND b.flight_number = '$flight_number' ";
	}


    if (!empty($from_city)) {
		$extra_where .= " AND b.from_city LIKE '%$from_city%' ";
	}

	if (!empty($to_city)) {
		$extra_where .= " AND b.to_city LIKE '%$to_city%' ";
	}

    if (!empty($flight_name)) {
		$extra_where .= " AND b.flight_name LIKE '%$flight_name%' ";
	}

    if (!empty($passenger_name)) {
        $extra_where .= " AND b.passenger_details LIKE '%$passenger_name%' ";
    }

   
        $date_type = strtolower(trim($date_type));

        if ($date_type == 'booking_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.booking_datetime) BETWEEN '$from_date' AND '$to_date' ";
        }

        if ($date_type == 'assign_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' ";
        }


        if ($date_type == 'departure_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.departure_date) BETWEEN '$from_date' AND '$to_date' ";
        }

 


    try {

        $sql = mysqli_query($this->db, "SELECT b.*, 
            u.user_name, u.email `user_email`, u.user_contact,
            i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.voucher `ticket`,
            i.ticket `ticket_with_price`, i.paid_by_taxivaxi,
            i.created `invoice_created`,i.is_billed,bills.bill_reference_no,
            bills.created_at `bill_created`,i.comment_client, i.comment_taxivaxi,
            i.status `invoice_status`
            FROM flight_bookings `b` 
            LEFT JOIN users `u` ON b.user_id = u.id
            LEFT JOIN flight_invoice `i` ON b.invoice_id = i.id
            LEFT JOIN bills ON i.bill_id = bills.id
            WHERE b.user_id = '$spoc_id' $extra_where
        ");

        if (mysqli_num_rows($sql) > 0) {

            $all_bookings = array();

            while ($result = mysqli_fetch_assoc($sql)) {

                $no_of_seats = $result['no_of_seats'];
                $flight_id = $result['id'];

                   $status_taxivaxi = $result['status_auth_taxivaxi'];

                    switch ($status_taxivaxi) {
                        case '0':
                            $status_tv = 'Pending';
                            break;

                        case '1':
                            $status_tv = 'Accepted';
                            break;

                        case '2':
                            $status_tv = 'Rejected';
                            break;

                        case '3':
                            $status_tv = 'Assigned';
                            break;

                        default:
                            $status_tv = '';
                    }

                    $result['status_tv'] = $status_tv;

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
                }

                $status_company = 'NA';

                if ($result['status_spoc'] == '2')
                    $status_company = "Cancelled | SPOC";
                elseif ($result['status_employee'] == '2')
                    $status_company = "Cancelled | Employee";
                elseif ($result['status_approver'] == '0')
                    $status_company = 'Pending for Approval';
                elseif ($result['status_approver'] == '1')
                    $status_company = 'Approved';
                elseif ($result['status_approver'] == '2')
                    $status_company = 'Rejected | Approver';

                $result['status_company'] = $status_company;

                // ===== PEOPLE =====
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT 
                        p.*
                        FROM people `p`
                        LEFT JOIN people_flight_bookings `pb` ON pb.people_id = p.id 
                        WHERE pb.booking_id = '$flight_id'");

                while ($rlt2 = mysqli_fetch_assoc($sql2)) {
                    array_push($result2, $rlt2);
                }

                $result['People'] = $result2;

                // ===== FLIGHTS =====
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * 
                        FROM flight_booking_flights 
                        WHERE booking_id = '$flight_id'");

                while ($rlt2 = mysqli_fetch_assoc($sql2)) {
                    array_push($result2, $rlt2);
                }

                $result['Flights'] = $result2;

                array_push($all_bookings, $result);
            }

            $result = array(
                'access_token' => $token_id,
                'Bookings' => $all_bookings
            );

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
            );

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

    
    
    public function isBookingAvailable(){
        
        $a_id = $this->_request['employees'];
        $departure_date = $this->_request['departure_date'];
        
        if (is_string($a_id)) {
            $a_id = json_decode($a_id, true); 
           
        }
        
        foreach($a_id as $emp_id){
           
            $sql_emp = mysqli_query($this->db, "SELECT b.id,b.reference_no,u.user_name,p.people_name
            from flight_bookings `b`
            left join users `u` on b.user_id = u.id
            left join people_flight_bookings `pfb` on b.id = pfb.booking_id
            left join people `p` on p.id = pfb.people_id
            where departure_date = '$departure_date' and pfb.people_id = '$emp_id' 
            and b.status_spoc != 2 and b.status_employee != 2 and b.status_approver != 2 and b.status_auth_taxivaxi != 2");
            
            
            if(mysqli_num_rows($sql_emp) > 0) {
                $rlt_emp = mysqli_fetch_array($sql_emp, MYSQLI_ASSOC);
                $refno = $rlt_emp['reference_no'];
                $spoc = $rlt_emp['user_name'];
                $is_invoice = $rlt_emp['is_invoice'];
                $booking_id = $rlt_emp['id'];
                
                if($is_invoice == 1){
                    $sql_emp1 = mysqli_query($this->db, "SELECT b.is_cancelled
                    from flight_invoice `b`
                    where b.booking_id = '$booking_id' and b.is_cancelled = 0 ");
                    
                    if(mysqli_num_rows($sql_emp1) > 0) {
                        $response = array('success' => "0", 'error' => "Booking ID $refno has already been created for $spoc. Please confirm if you'd like to proceed with the booking..?");
                        $this->response($this->json($response), 200);
                    }
                }else{
                    $response = array('success' => "0", 'error' => "Booking ID $refno has already been created for $spoc. Please confirm if you'd like to proceed with the booking..?");
                    $this->response($this->json($response), 200);
                }
                
               
            }
             
        }
        
        $response = array('success' => "1", 'error' => "",'Message' => $a_id);
        $this->response($this->json($response), 200);
    }
    
    private function addFlightFeedbackBooking()

    {

        $booking_id = $this->_request['booking_id'];

        $rating = $this->_request['rating'];

        $issue_type = $this->_request['issue_type'];

         $issue_detail = $this->_request['issue_detail'];

        $comment = $this->_request['comment'];

        $user_id = $this->_request['user_id'];

        $user_type = $this->_request['user_type'];

        

        try{

            mysqli_query($this->db, "DELETE from flight_services_feedback where booking_id='$booking_id'");

            mysqli_query($this->db, "INSERT INTO flight_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");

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
    
    private function getauthorize($type,$token,$booking_id,$service){
        if($type == 'spoc'){
            $id = $this->checkspoc($token);
            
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
            $id = $this->checkAdmin($token);
            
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
            $id = $this->checkEmployee($token);
            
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
    
    private function getCotravFlightOptions(){
        try{
        $access_token = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];

        if (empty($booking_id)) {
            $response = array('success' => "0", 'error' => "Booking ID field id required.");
            $this->response($this->json($response), 200);
        }
        
        $result=[];
        $query1 = mysqli_query($this->db, "SELECT MAX(created) AS latest_date FROM flight_options WHERE booking_id='$booking_id'");
            $rlt1=mysqli_fetch_array($query1,MYSQLI_ASSOC);
            $latest_date=$rlt1['latest_date'];
            
        $query=mysqli_query($this->db,"SELECT * FROM flight_options where booking_id='$booking_id' AND created='$latest_date'");
        while($rlt=mysqli_fetch_array($query,MYSQLI_ASSOC)){
            $result[]=$rlt;
        }

        $response = array('success' => "1", 'data'=> $result, 'message' => 'Flight Options Fetch Successfully');
        $this->response($this->json($response), 200);
        
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
       
    }
    
    public function approveFlightOptions(){
        try{
            // $rawData = file_get_contents("php://input");
            // $data = json_decode($rawData, true);
            $option_id_arrays = $this->_request['flight_option_ids'];
            $option_id_array=json_decode($option_id_arrays,true);
            $first_option=$option_id_array[0];
          
            if(!empty($option_id_array)){
            foreach($option_id_array as $option_id){
                mysqli_query($this->db,"UPDATE flight_options SET is_approved = 1,approve_date=NOW() WHERE id='$option_id'"); 
            }

                $sql=mysqli_query($this->db,"SELECT booking_id FROM flight_options WHERE id= '$first_option'");
            
            
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
                    $booking_id = $rlt['booking_id']; 
                mysqli_query($this->db,"UPDATE flight_bookings SET status_approver = 1,auth_accept_time=now() WHERE id='$booking_id'"); 
            
            if(mysqli_error($this->db)){
                $response = array('success' => "0", 'error' => "Flight option not approve");
                $this->response($this->json($response), 200);
            }else{
                $response = array('success' => "1", 'data'=> $result, 'message' => 'Flight options approved successfully.');
                $this->response($this->json($response), 200);
            }
            }else{
                   $response = array('success' => "0", 'error' => "Please enter option id");
                            $this->response($this->json($response), 200);
            }

        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
       


    }
    
    
    private function getFlightTravelPolicyByPeople(){
        $token_id = $this->_request['access_token'];
        // $people_id = $this->checkPeople($token_id);
        
        $people_id = $this->_request['people_id'];
        
        $query = "SELECT 
            d.name AS designation_name,
            fbp.max_budget AS flight_budget,fbp.cabin_class_allowed as flight_cabin_class_allowed,fbp.trip_type as flight_type
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        INNER JOIN flight_budget_policies fbp ON fbp.designation_id = d.id
        WHERE p.id = '$people_id' 
        group by p.id,fbp.trip_type";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        
                        
                        
                        $flight = $rlt['flight_cabin_class_allowed'];
        
                        $flight_values = explode(',', $flight);
                        
                        $flight_names = array();
                        
                        foreach ($flight_values as $flight_value) {
                            switch (trim($flight_value)) {
                                case '1':
                                    $flight_names[] = "First Class";
                                    break;
                                case '2':
                                    $flight_names[] = "Business";
                                    break;
                                case '3':
                                    $flight_names[] = "Premium Economy";
                                    break;
                                case '4':
                                    $flight_names[] = "Economy";
                                    break;
                                default:
                                    $flight_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['flight_eligibility'] = implode(', ', $flight_names);
                        
                        
                        $flight_type = $rlt['flight_type'];
                        
                        $type ='';
                        
                        if($flight_type === "1"){
                            
                            $type = "Domestic";
                            
                        }else if($flight_type === "2"){
                            
                            $type = "International";
                            
                        }else{
                            $type = "NA";
                        }
                        
                        $rlt['flight_trip_type'] = $type;
                        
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
    
    
    private function acceptAuthAdminFlightBooking()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_login_id'];

        $booking_id = $this->_request['booking_id'];

        $admin_approver_reason = $this->_request['admin_approver_reason'];

        $sms_nodes = array();

        $sql = mysqli_query($this->db, "SELECT id, admin_id FROM flight_bookings where id = '$booking_id'");



        if (!mysqli_num_rows($sql) > 0) {

            $this->sendErrorResponse("You are not authorized to Approve this Booking");

        }



        $status = 'Approved';

        try {
            
            $sql_query = mysqli_query($this->db,"SELECT status_approver from flight_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_approver'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
                $this->response($this->json($response), 200); 
            }

            $q = "UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 1', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status',admin_approve_by='$main_admin_id',admin_approver_reason='$admin_approver_reason' where id = '$booking_id'";



            $query = mysqli_query($this->db, $q);

            if ($query) {

                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, u.user_cid,

                ssi.sender_id `sms_sender_id`, a.corporate_name,a.is_sms_sent,a.is_whatsapp_sent,sga.name as approver1_name,sga.email as approver1_email,ga.email as approver2_email

					from flight_bookings `b`

					INNER join users `u` on b.user_id = u.id

					INNER join `groups` `g` on b.group_id = g.id

					INNER join group_authenticater `ga` on ga.id = g.authenticater_id

					INNER join subgroups `sg` on b.subgroup_id = sg.id

					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    INNER join admins `a` on b.admin_id = a.id

                    INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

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

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }



                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $project_code = $booking_details['assessment_code'];
                
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        
                $is_sms_sent = $booking_details['is_sms_sent'];

                $admin_id = $booking_details['admin_id'];

                $corporate_name = $booking_details['corporate_name'];

                $spoc_name = $booking_details['user_name'];

                $spoc_contact = $booking_details['user_contact'];

                $from_city = $booking_details['from_city'];

                $to_city = $booking_details['to_city'];

                $project_code = $booking_details['assessment_code'];

                $departure_date = date('d M Y',strtotime($booking_details['departure_date']));

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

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


                
                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Flight',$sms_sender_id,'1','flight@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 1', 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");

                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingApprovedSpoc($booking_details, $oes, $booking_details['approver1_name'], 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                    }
                }else{
                    foreach ($oes as $oe) 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");
    
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctflightBookingApproved($booking_details, $oes, $booking_details['approver1_name'], 'oe', $oe["people_name"],$email_content_details);
                                $cc_addresses .= ",parmod.yadav@cotrav.co";
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            }
                    }
                }


                //Whatsapp Message to TaxiVaxi

                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";



                $dynamicData = ["$ref_no", "$corporate_name", "$spoc_name", "$from_city", "$to_city", "$departure_date", "$spoc_contact"];

                if ($sms_sender_id == 'TXIVXI'){

                    if($admin_id != '1')

                    {

                        $to_numbers = ["918010412355","918750940991"];

                        sendMultiplePostURL("new_flight_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);

                    }

                }else if($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $to_numbers = ["918010412355","918750940991"];

                        foreach($to_numbers as $number){

                            $dynamicData = ['flight',$ref_no];

                            $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$number,'accepted_msg_to_taxivaxi_agents',$dynamicData);

                        }
                        
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7979033267','accepted_msg_to_taxivaxi_agents',$dynamicData);
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7223003615','accepted_msg_to_taxivaxi_agents',$dynamicData);
                       

                    }

                    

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
    
    
    private function rejectAuthAdminFlightBooking()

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



            $query = "SELECT id from flight_bookings where id = '$booking_id' and status_auth_taxivaxi = 0";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) <= 0) {

                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');

                $this->response($this->json($response), 200);

            }



            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver', rejected_by = 'Approver 1',admin_reject_by='$main_admin_id',admin_reject_reason='$reason' where id = '$booking_id'");

            if ($query) {



                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no 

                `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,

                ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from flight_bookings `b`

					INNER join users `u` on b.user_id = u.id

					INNER join `groups` `g` on b.group_id = g.id

					INNER join group_authenticater `ga` on ga.id = g.authenticater_id

					INNER join subgroups `sg` on b.subgroup_id = sg.id

					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    INNER join admins `a` on b.admin_id = a.id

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
                
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        
                $is_sms_sent = $booking_details['is_sms_sent'];

                $admin_id = $booking_details['admin_id'];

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

                $raised_by = $booking_details['created_type'];
                
                if($raised_by != "Employee" || $raised_by != "employee"){

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 1', 'spoc',$booking_details['user_name']);

                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body,"", "flight@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Flight');

                        $mail_body = ctflightBookingRejectedSpoc($booking_details, $oes, $booking_details['approver1_name'], 'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }
                }

                



                //Email to Employees

                foreach ($oes as $oe) 

                {

                    

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,"", "flight@cotrav.co","","","");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Flight');

                            $mail_body = ctflightBookingRejected($booking_details, $oes, $booking_details['approver1_name'], 'oe', $oe["people_name"],$email_content_details);


                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }

                        }

                       

                    

                }
                
                
                $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                
                $regards = $email_content_details['regards'];
                
                $support_number = $email_content_details['flight_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . TAXIVAXI_HOTEL_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    //sendESMS($booking_details['user_contact'], $m);



                    //SMS to Approver 1

                    /* $m = "Dear ".$booking_details['approver1_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_HOTEL_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['approver2_contact'], $m); */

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

                    

                    // $dynamicData = [$user_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Flight',$support_number,$regards];
                    
                    if($is_whatsapp_sent){

                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$booking_details['user_contact'],'booking_rejected_by_approver_to_user',$dynamicData);
                    }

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

                        

                        // $dynamicData = [$people_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Flight',$support_number,$regards];
                        
                        if($is_whatsapp_sent){
                                $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$oe['people_contact'],'booking_rejected_by_approver_to_user',$dynamicData);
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

    public function sendAsyncEmail($function_name,$to_email,$subject,$mail_body,$short_name,$from_email_id,$cc,$bcc,$file_path){
        
    }
    
    public function sendAsyncWhatsapp($function_name,$number,$subject,$data){
            if (is_array($data)) {
                $data = base64_encode(json_encode($data));
            }

         $cmd = "php /home/taxivaxi/public_html/demo/public_html/api/background_whatsapp.php "
                                    . escapeshellarg($function_name) . " "
                                    . escapeshellarg($number) . " "
                                    . escapeshellarg($subject) . " "
                                    . escapeshellarg($data);
                                
        shell_exec($cmd . " > /dev/null 2>/dev/null &");
    }
    
    private function getSpocFlightBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token_id);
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
					b.status_spoc,b.status_employee,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name,g.zone_name,
					sg.subgroup_name,u.user_name,u.user_cid,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
					from flight_bookings `b`
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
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
                    $rlt2['Employee Cancel Date'] = "";
                    $rlt2['Employee Cancel Time'] = "";
                    if ($rlt['employee_cancel_date']) {
                        $rlt2['Employee Cancel Date'] = explode(' ', $rlt['employee_cancel_date'])[0];
                        $rlt2['Employee Cancel Time'] = explode(' ', $rlt['employee_cancel_date'])[1];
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
    
    private function getPeopleEmailsCsv($oes,$cotrav_service_email) {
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
        $oe_emails = $this->getPeopleEmailsCsv($oes,$cotrav_service_email); 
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

    // private function getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type, $sms_sender_id, $has_auth_level,$cotrav_service_email,$event)
    // {
         
    //     $emailSendDetails = array();
    //     // Get is_email_send_to_spoc
    //     if ($booking_details['no_of_seats'] == 1) {
    //         $people_cid = $oes[0]['people_cid'];
    //         if(empty($people_cid)){
    //            $this->response($this->json(array('success' => "0", 'error' => 'People CID is empty')), 200);
    //         }
    //         $sql = mysqli_query($this->db, "select is_email_send_to_spoc from people where people_cid = '$people_cid' LIMIT 1");
    //     } else {
    //         $sql = mysqli_query($this->db, "select is_email_send_to_spoc from admins where id = '$admin_id' LIMIT 1");
    //     }

    //     $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //     $emailSendDetails['is_email_send_to_spoc'] = $rlt['is_email_send_to_spoc'];
    //     $spoc_email = ($emailSendDetails['is_email_send_to_spoc'] == 1) ? $booking_details['email'] : '';
    //     if($booking_details['approver1_email']!=$booking_details['approver2_email'])
    //     $approver_emails = $booking_details['approver1_email']."," . $booking_details['approver2_email'];
    //     else
    //     $approver_emails = $booking_details['approver1_email'];
        
    //     $email_content_details = [];
    //         if ($sms_sender_id == 'COTRAV') {
    //             $email_content_details = $this->getEmailContentData($admin_id, $service_type);
    //         }
    //         // Get TO and CC
    //         if (in_array($user_type, ['Employee', 'Employee (online)'])) {
    //             if ($has_auth_level == '1') {
    //                 if($event=='Add-Booking'){
    //                     $emailSendDetails['to'] = $approver_emails;
    //                     $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
    //                     $emailSendDetails['cc_email'] = $cc;

    //                 }elseif($event=='Approved'){
    //                     $emailSendDetails['to'] = $oes[0]['people_email'];
    //                     $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
    //                     $emailSendDetails['cc_email'] = $cc;
    //                 }elseif($event=='Assigned'){
    //                     $emailSendDetails['to'] = $oes[0]['people_email'];
    //                      $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
    //                      $emailSendDetails['cc_email'] = $cc;
    //                 }
    //             }else {

    //                 if($event=='Add-Booking'){
    //                     $emailSendDetails['to'] = $oes[0]['people_email'];
    //                     $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,'');
    //                     $emailSendDetails['cc_email'] = $cc;
    //                 }elseif($event=='Assigned'){
    //                     $emailSendDetails['to'] = $oes[0]['people_email'];
    //                      $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
    //                     $emailSendDetails['cc_email'] = $cc;
    //                 }
    //             }
    //         } else {
    //             if ($has_auth_level == '1') {
    //                 if($event=='Add-Booking'){
    //                     $emailSendDetails['to'] = $approver_emails;
    //                     $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
    //                     $emailSendDetails['cc_email'] = $cc;
    //                 }elseif($event=='Approved'){
    //                     $emailSendDetails['to'] = $booking_details['email'];
    //                     $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
    //                     $emailSendDetails['cc_email'] = $cc;
    //                 }elseif($event=='Assigned'){
    //                     $emailSendDetails['to'] = $booking_details['email'];
    //                      $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
    //                     $emailSendDetails['cc_email'] = $cc;
    //                 }
    //             }else {

    //                 if($event=='Add-Booking'){
    //                     $emailSendDetails['to'] = $booking_details['email'];
    //                     $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,'');
    //                     $emailSendDetails['cc_email'] = $cc;
    //                 }elseif($event=='Assigned'){
    //                     $emailSendDetails['to'] = $booking_details['email'];
    //                      $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
    //                     $emailSendDetails['cc_email'] = $cc;
    //                 }
    //             }
    //         }
    //     return $emailSendDetails;
    // }
    
    // Need to remove becuase in frontend "s" extra added
    private function acceptAuthtwoFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];

        $sql = mysqli_query($this->db, "SELECT id, admin_id FROM flight_bookings where id = '$booking_id' and 
        group_id IN (SELECT id from `groups` where authenticater_id = '$auth_id')");

        if (!mysqli_num_rows($sql) > 0) {
            $this->sendErrorResponse("You are not authorized to Approve this Booking");
        }

        $status = 'Approved';
        try {
            $sql_query = mysqli_query($this->db,"SELECT status_approver from flight_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            // if ((int)$sql_rlt['status_approver'] == 1) {
            //     $response = array('success' => "0", 'error' => 'Booking Already Approved');
            //     $this->response($this->json($response), 200); 
            // }
            
            $q = "UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 2', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status' where id = '$booking_id'";

            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, u.user_cid,
                ssi.sender_id `sms_sender_id`, a.corporate_name,ga.name as approver2_name
					from flight_bookings `b`
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Found");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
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


                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                
                //$emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Flight',$sms_sender_id,'1','flight@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = "";
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    //Email to spoc

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 2', 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");

                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingApprovedSpoc($booking_details, $oes, $booking_details['approver2_name'], 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                    }
                }else{
                    foreach ($oes as $oe) 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
    
                                $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Approved", $mail_body,"", "flight@cotrav.co",$cc_addresses,"","");
    
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctflightBookingApproved($booking_details, $oes, $booking_details['approver2_name'], 'oe', $oe["people_name"],$email_content_details);
                                $cc_addresses .= ",parmod.yadav@cotrav.co";
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            }
                    }
                }
                
                if ($sms_sender_id == 'TXIVXI'){
                    //Whatsapp Message to TaxiVaxi
                    $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
    
                    $dynamicData = ["$ref_no", "$corporate_name", "$spoc_name", "$from_city", "$to_city", "$departure_date", "$spoc_contact"];
                    
                    if($admin_id != '1')
                    {
                        $to_numbers = ["918010412355","919654491644","918178001970","918750940991"];
                        //$to_numbers = ["917620167793","919881102875"];
                        sendMultiplePostURL("new_flight_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                    }
                }else if($sms_sender_id == 'COTRAV'){

                    if ($admin_id != '1' && $admin_id != '76') {
                        $to_numbers = ["918010412355","919645649395","918750940991","919953928682"];
                     
                        $dynamicData = ['flight', $ref_no]; // Make sure $ref_no is defined
                    
                        // Send to all numbers asynchronously
                        foreach ($to_numbers as $number) {
                            $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$number,'accepted_msg_to_taxivaxi_agents',$dynamicData);
                        }
                    
                        // Send to special numbers asynchronously
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7979033267','accepted_msg_to_taxivaxi_agents',$dynamicData);
                    
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7223003615','accepted_msg_to_taxivaxi_agents',$dynamicData);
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

}

// Initiiate Library
$api = new API;
$api->processApi();
?>