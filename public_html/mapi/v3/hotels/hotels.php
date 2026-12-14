<?php

ini_set('memory_limit', '-1');
ini_set('display_errors', '0');
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "mail_templates.php";
// include "ct_mail_templates.php";
include "updated_ct_mail_templates.php";
require_once("../db.php");
include "../GCM.php";
include "../FCM.php";
require_once("../Rest.inc.php");
// require_once('../phpMailer/class.phpmailer.php');

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");

define("TAXIVAXI_HOTEL_NUMBER", "8800471679, 8826241886");  //Siddharth and Anjasha
define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");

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

    function createVoucherHTML($rlt) {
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
        $checkout_date = date('d-m-Y', strtotime($rlt['dep_datetime']));
        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));

        $person_name = $rlt['people_name'];
        $person_contact = $rlt['people_contact'];
        $person_email = $rlt['people_email'];
        $no_of_seats = $rlt['no_of_seats'];
        $days = $rlt['days'];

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
					<!--<img src="http://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>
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
				<tr bgcolor="#128f07">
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
						<span>Agent Booking ID is <b>AGN5689</b></span><br>
						<span>Your Voucher ID(To be Used at the Hotel) is <b>' . $voucher_no . '</b></span><br><br>
					</td>
					<td width="10px">&nbsp;</td>
					<td width="180px" style="font-size: 10px;">
						<span>User Details</span><br>
						<span><b>Primary Guest :</b> ' . $person_name . '</span><br>
						<!--<span><b>ID Proof :</b> XXXXX51654</span><br>-->
						<span><b>Email :</b> ' . $person_email . '</span>
					</td>
				</tr>
				<tr>
					<td colspan="3">&nbsp;</td>
				</tr>
				<tr>
					<td colspan="3" bgcolor="#CCEBC0" style="padding: 8px;padding-bottom: 4px; text-align: center; width: 600px">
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
							</tr>
							</thead>
							<tbody>
								<tr style="font-size: 10px;">
									<td>' . $checkin_date . ' <br>(12:00 PM)</td>
									<td>' . $checkout_date . ' <br>(12:00 PM)</td>
									<td>' . $days . '</td>
									<td>' . $no_of_seats . '</td>
									
								</tr>
							</tbody>
							
						</table>
						<br>
						<!--<span style="font-size: 12px;"><b>Room Category:</b> ' . $room_type . '</span>-->						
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
						<span style="font-size: 10px;margin: 0;">Following Cancellation charges will be applicable :</span>
						<ul style="margin: 0;font-size: 10px;">
							<li>The standard cancellation charges shall be applicable as per the below matrix:</li>
							<ul>
								<li>If the booking is cancelled 7 days before the check-in, no charges shall apply.</li>
								<li>  If the booking is cancelled within 7 days of the check-in but before 3 days from check-in 50% of the total charge shall be applicable.</li>
								<li>If the booking is cancelled within 3 days of check-in 100% of the total charge shall be applicable.</li>
							</ul>
							<li> Please note that some of the hotels have different cancellation policy and it may vary from the above. In case of variable cancellation charges, the same shall be applicable on actual</li>
						</ul>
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
						<span style="font-size: 10px; margin: 0;">BAI Infosolutions Private Limited (&quot;TaxiVaxi&quot;) only provides a platform to enable transaction between agent, clients, users & agent\'s customers.</span>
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
						<span style="font-size: 10px;margin: 0;"><b>Email: </b>info@taxivaxi.com</span><br>
						<span style="font-size: 10px;margin: 0;"><b>Contact: </b>011 3959 5267</span>
					</td>
				</tr>
			</tbody>
		</table>

	</table><!-- End of MAIN TABLE -->

</body>
</html>';
        return $html;
    }

    public function createPDF($rlt, $html) {
        //$reference_no = $rlt['reference_no'];
        $reference_no = time();
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor($rlt['TaxiVaxi']);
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
        $output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/hotel_vouchers/";
        //$output_path = "C:\\xampp\\htdocs\\business.tv\\public_html\\sxlsx\\vouchers\\";
        $pdf->Output($output_path . $reference_no . '.pdf', 'F');

        //============================================================+
        // END OF FILE
        //============================================================+
        $pdf_url = BASE_URL_IMG . "hotel_vouchers/" . $reference_no . '.pdf';
        return $pdf_url;
    }

    //-------------------------------PROFILES------------------------------//


    //----------------------------------Bookings-Company Admin------------------------------//

    
//*********************************************************************************************************************//
    //SPOCS
    //**************************************************************************************************//
    //----------------------------------Spoc - Profile------------------------------//
    //Get All SPOC's Bookings with Details 
    private function getAllSpocHotelBookings() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token_id);
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = 0;

        try {
            $query = "SELECT b.id,b.created_type, b.reference_no, b.city, b.arrival_datetime, b.dep_datetime, 
                b.status_spoc `status_user`,b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, 
                b.is_invoice, u.user_name, u.user_contact, b.hotel_contact, i.created `invoice_created`, 
                b.ass_code `assessment_code`
                        from hotel_bookings `b`
                        left join hotel_invoice `i` on b.invoice_id = i.id 
                        left join users `u` on b.user_id = u.id
                        where b.user_id = '$spoc_id'";

            switch ($booking_type) {
                case 'current': {
                        $query .= " AND (NOW() between b.arrival_datetime and b.dep_datetime) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3)";
                        break;
                    }
                case 'upcoming': {
                        $query .= " AND b.arrival_datetime > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.arrival_datetime < now() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }

            $query2 = $query . " order by b.arrival_datetime desc LIMIT $next_limit_from,10";
            if($booking_type=='current' || $booking_type=='upcoming')
            $query .= " order by b.arrival_datetime ASC LIMIT $limit_from,10";
            else
            $query .= " order by b.arrival_datetime desc LIMIT $limit_from,10";

            $result = array();

            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['is_cancel_allowed'] = '0';
                    $booking_id = $rlt['id'];

                    //$rlt['arrival_datetime'] = date('d M Y - H:i', strtotime($rlt['arrival_datetime']));
                    //$rlt['dep_datetime'] = date('d M Y - H:i', strtotime($rlt['dep_datetime']));
                    //$rlt['booking_date'] = date('d M Y - H:i', strtotime($rlt['booking_date']));

                    $sql2 = mysqli_query($this->db, "SELECT id, people_cid, people_name, people_contact, people_email from people where id in (SELECT people_id from people_hotel_bookings where booking_id = '$booking_id')");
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
                    $taxivaxi_hotel_numbers = TAXIVAXI_HOTEL_NUMBER;
                    $rlt['taxivaxi_contact'] = $taxivaxi_hotel_numbers;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_employee = $rlt['status_employee'];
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
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

    private function getAllEmployeeHotelBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token_id);
        $type = $this->_request['type'];
        
        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3
						AND (now() between b.arrival_datetime and b.dep_datetime)
						order by b.id desc";
						
        try {
            switch ($type) {
                case '1':  //Current
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3
						AND (now() between b.arrival_datetime and b.dep_datetime)
						order by b.id desc";
                        break;
                    }
                case '2':  //Upcoming
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						AND b.arrival_datetime > now()
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '3':  //Archived
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						AND b.is_invoice = 0
						AND b.dep_datetime < now()
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '4':  //Cancelled
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) 
						order by b.id desc";
                        break;
                    }
            }

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    if ($status_auth_taxivaxi == '0' || $status_auth_taxivaxi == '4')
                        $rlt['is_cancel_allowed'] = 1;
                    else
                        $rlt['is_cancel_allowed'] = 0;

                    $status_company = 'NA';
                    $status_taxivaxi = 'NA';

                    if ($status_spoc == '2')
                        $status_company = "Cancelled | SPOC";
                    elseif ($status_employee == '2')
                        $status_company = "Cancelled | Employee";
                    elseif ($status_auth1 == '0' && $status_auth2 == '0')
                        $status_company = 'Pending for Approval';
                    elseif ($status_auth1 == '1' || $status_auth2 == '1')
                        $status_company = 'Approved';
                    elseif ($status_auth1 == '2' || $status_auth2 == '2')
                        $status_company = 'Rejected | Approver';

                    if ($status_auth_taxivaxi == '0')
                        $status_taxivaxi = 'Pending';
                    if ($status_auth_taxivaxi == '1')
                        $status_taxivaxi = 'Accepted';
                    if ($status_auth_taxivaxi == '2')
                        $status_taxivaxi = 'Rejected';
                    if ($status_auth_taxivaxi == '3')
                        $status_taxivaxi = 'Assigned';
                    if ($status_auth_taxivaxi == '4') {
                        $status_company = 'Bucket Approval Pending';
                        $status_taxivaxi = 'Higher Bucket Requested';
                    }

                    $rlt['status_company'] = $status_company;
                    $rlt['status_tv'] = $status_taxivaxi;

                    $booking_id = $rlt['id'];
                    $sql2 = mysqli_query($this->db, "SELECT 
							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no,pb.comment, pb.comment_date
							from people `p`
							left join people_hotel_bookings `pb` on pb.people_id = p.id 
							where pb.booking_id = '$booking_id'");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $rlt2['comment_date'] = date('d M Y H:i', strtotime($rlt2['comment_date']));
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
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function addHotelEmployeeFeedback() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];
        $comment = $this->_request['comment'];
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID not passed');
            $this->response($this->json($response), 200);
        }


        try {
            $query = mysqli_query($this->db, "UPDATE people_hotel_bookings set comment = '$comment', comment_date = now() where booking_id = '$booking_id'");

            $result = array('booking_id' => $booking_id, 'message' => 'Feedback Added Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function addHotelBooking() {
        $token_id = $this->_request['access_token'];
        //Spoc Id

    
        $spoc_id = $this->_request['spoc_id'];
        $user_type = $this->_request['user'];

    

        if ($this->_request['user'] == 'Taxivaxi')
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        else
            $spoc_id = $this->checkSpoc($token_id);

      


        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $has_single_employee = $this->_request['has_single_employee'];
        $room_type = '1'; //$this->_request['room_type'];
        $room_type_2 = '2'; //$this->_request['room_type_2'];
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);
        //$from_city_code = $this->_request['from_city_code'];
        $reason_booking = $this->_request['reason_booking'];
        $no_of_seats = intval($this->_request['no_of_seats']);

        $to_city = $this->_request['to_city'];
        $city_id = $this->_request['city_id'];
        //$to_city_code = $this->_request['to_city_code'];
        $arrival_datetime = $this->_request['arrival_datetime'];
        $dep_datetime = $this->_request['dep_datetime'];
        $arrival_details = $this->_request['arrival_details'];
        $preferred_hotel = mysqli_escape_string($this->db, $this->_request['preferred_hotel']);
        $preferred_hotel_address = mysqli_escape_string($this->db, $this->_request['preferred_hotel_address']);
        $nearby_location = mysqli_escape_string($this->db, $this->_request['nearby_location']);
        $ass_code = $this->_request['assessment_code'];
        $name_mainoe = $this->_request['name_mainoe'];
        $contact_1 = $this->_request['contact_1'];
        $daily_breakfast = 'No';
        $room_occupancy = $this->_request['room_occupancy'];
        $extra_bed = 'No';
        $days = $this->_request['days'];
        $people_id = $this->_request['people_id'];
        $booking_date = $this->_request['booking_date'];
        $assessment_city = $this->_request['assessment_city'];

        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];
        $is_offline = 0;

        //Check Check-In Date with Current date. Difference shall be more than 96 hours (Only For TCS)

        $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);

        if ($hourdiff < 96 && $admin_id == '1') {
            $is_offline = 1;
            //$response = array('success' => "0", 'error' => 'Check-In Date Shall be 96 Hours from now');
            //$this->response($this->json($response),200);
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
            array_push($a_age, $rltp['age']);
            array_push($a_gender, $rltp['gender']);
            array_push($a_id_proof_type, $rltp['id_proof_type']);
            array_push($a_id_proof_no, $rltp['id_proof_no']);
        } else {
            for ($i; $i <= (int) $no_of_seats; $i++) {
                array_push($a_id, $this->_request['employee_id_' . $i]);
                array_push($a_contact, $this->_request['contact_' . $i]);
                array_push($a_name, $this->_request['employee_name_' . $i]);
                array_push($a_age, $this->_request['age_' . $i]);
                array_push($a_gender, $this->_request['gender_' . $i]);
                array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);
                array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);
                array_push($a_email, $this->_request['employee_email_' . $i]);
            }
        }

        for ($i = 0; $i < $no_of_seats; $i++) {
            $eid = $a_id[$i];
            //Insert into people_bookings
            $q = "SELECT b.id, reference_no from hotel_bookings `b` INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id WHERE b.admin_id = 1 AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) OR ('$dep_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime)) AND pb.people_id = '$eid'";

            $sql = mysqli_query($this->db, $q);
            if (mysqli_num_rows($sql) > 0) {
                $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');
                $this->response($this->json($response), 200);
            }
        }

        //Get Zone
        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");
        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_zone['zone_name'];
        /* $arrival_datetime = $arrival_datetime." 12:00:00";
          $dep_datetime = $dep_datetime." 12:00:00"; */

        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];
        $corporate_code = $rlt_auth_check['corporate_code'];
        $auth_accept_timing = '0000-00-00 00:00:00';

        if ($user_type == 'Taxivaxi' || $is_offline == '1') {
            $has_auth_level = '0';
            $booking_date = $this->_request['booking_date'];
            if ($is_offline == '1' && $user_type != 'Taxivaxi')
                $booking_date = date('Y-m-d H:i', time());
            $auth_accept_timing = $booking_date;
        } else {
            $booking_date = date('Y-m-d H:i', time());
        }

        

        $query = '';
        if ($has_auth_level == '1') {
            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, name_mainoe, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, is_offline, zone_name) values ('$room_type','$room_type_2','$from_city', '$to_city','$city_id',
					now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$name_mainoe', '$contact_1', '$daily_breakfast', '$booking_date','$booking_date', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','Pending for Approval','0','0','0000-00-00 00:00:00','$assessment_city','$is_offline', '$zone_name')";
        } else {
            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, name_mainoe, contact_1, daily_breakfast,
					created, modified,user_id,
					admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, is_offline) values ('$room_type','$room_type_2','$from_city', '$to_city','$city_id',
					now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$name_mainoe', '$contact_1', '$daily_breakfast', '$booking_date','$booking_date', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','Booking Requested','1','0','$booking_date','$assessment_city', '$is_offline')";
        }

        /* $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,
          booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, name_mainoe, contact_1, daily_breakfast,
          created, modified,user_id,
          admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time) values ('$room_type','$room_type_2','$from_city', '$to_city',
          now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$name_mainoe', '$contact_1', '$daily_breakfast', now(),now(), '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','Pending for Approval','$auth_1_status','$auth_2_status',$auth_accept_timing)"; */


        mysqli_query($this->db, $query);

        if (mysqli_error($this->db)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        
        $query = "UPDATE hotel_bookings set
	           created_by = '$spoc_id',created_type ='spoc',is_app_web ='2',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        mysqli_query($this->db, $query);
            
        $reference_no = "TV" . $corporate_code . "HTL" . $booking_id;
        try {
            $query = "UPDATE hotel_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }


         $result = $this->db->query("
    SELECT procurement_id 
    FROM hotel_bookings 
    WHERE procurement_id LIKE 'HP%' 
    ORDER BY CAST(SUBSTRING(procurement_id, 3) AS UNSIGNED) DESC 
    LIMIT 1
");

$lastProcurement = $result ? $result->fetch_assoc() : null;

if ($lastProcurement && preg_match('/HP(\d{6})/', $lastProcurement['procurement_id'], $matches)) {
    $lastNumber = (int)$matches[1];
    $newNumber = str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);
} else {
    $newNumber = '000001';
}

$hotel_procurement_id = 'HP' . $newNumber;





$getCityResult = $this->db->query("SELECT `name` FROM `cities` WHERE id = '$city_id' LIMIT 1");
$cityName = ($getCityResult && $row = $getCityResult->fetch_assoc()) ? $row['name'] : '';

$getRoomtypeResult = $this->db->query("SELECT `name` AS room_type_name FROM `room_types` WHERE id = '$room_type' LIMIT 1");
$room_type_name = ($getRoomtypeResult && $row = $getRoomtypeResult->fetch_assoc()) ? $row['room_type_name'] : '';



 $booking_details = [
             
            'hotel_procurement_id' => $hotel_procurement_id,
            'city_name'        => $cityName,
            'preferred_hotel' => $preferred_hotel,
            'nearby_location'     => $nearby_location,
              'arrival_datetime'     => $arrival_datetime,
                'dep_datetime'     => $dep_datetime,
                 'room_occupancy'       => $room_occupancy,
                 'room_type'     => $room_type_name,
      
        ];


$queryprocurenmentid = "UPDATE hotel_bookings SET procurement_id = '$hotel_procurement_id' WHERE id = '$booking_id'";
mysqli_query($this->db, $queryprocurenmentid);

$mail_body = sendCityandPreferedHotelForTeamAEmail($booking_details);

//$approve_email = "ashok.kadam@taxivaxi.com"; 
$mail_sent = sendEmailforaccountdetail(
    $approve_email,
    "Please Select Hotel For Request Id: {$hotel_procurement_id}",
    $mail_body
);


        /* for($i=0;$i<$no_of_seats;$i++)
          { */

        if ($user_type != 'Taxivaxi') {
            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                //Insert into people_bookings
                $q = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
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
        } else {
            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];

                $ecid = time() + $i;

                if (!$eemail) {
                    $eemail = 'a' . $ecid . "@taxivaxi.in";
                }

                if ($a_id[$i]) {
                    $emp_id = $a_id[$i];
                    $q = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                } else {
                    mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail')");

                    $emp_id = mysqli_insert_id($this->db);
                    $q = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                }
                mysqli_query($this->db, $q);
                $eid = NULL;
            }
        }

        //}


        $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,ssi.sender_id `sms_sender_id`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`, sga.fcm_regid `approver1_regid`, ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`, ga.fcm_regid `approver2_regid`,a.is_sms_sent,a.is_whatsapp_sent
				from hotel_bookings `b`
				left join room_types `rt` on b.room_type = rt.id
				INNER join users `u` on b.user_id = u.id
				INNER join `groups` `g` on b.group_id = g.id
				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				INNER join subgroups `sg` on b.subgroup_id = sg.id
				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				INNER join admins `a` on b.admin_id = a.id
				INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id 
				where b.id = '$booking_id'");

        $booking_details = array();
        $passenger_name_contact_no = '';
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $booking_details['sms_sender_id'];
            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
            $is_sms_sent = $booking_details['is_sms_sent'];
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
        $ref_no = $booking_details['reference_no'];
        $checkin_date = date('d M Y H:i', strtotime($booking_details['arrival_datetime']));
        
        //Communication to Approvers
        $sms_approver = '';

            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
            
            $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,$has_auth_level,'hotel@cotrav.co','Add-Booking');
            $to=$emailSendDetails['to'];
            $cc_addresses = $emailSendDetails['cc_email'];
            $cc_emails = [];
            foreach ($oes as $oe) {
                if (!empty($oe['cc_emails'])) {
                    if ($sms_sender_id == 'COTRAV'){
                        if(!empty( $oe['cc_emails']))
                            $cc_emails[] = $oe['cc_emails']; 
                        }
                    }
                }
                $cc_emails = implode(',', $cc_emails);
                $cc_addresses.=",".$cc_emails;
                
        if ($has_auth_level == '1') 
        {

            if ($send_email == '1') {
                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");

                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = cthotelBookingCreatedToApprover($booking_details,'Approver 2', $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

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

                    

                    

                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                    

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
            if (in_array($user_type, ['Employee','employee', 'Employee (online)'])) {
                foreach ($oes as $oe) 
                {
                    if ($send_email == '1') 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, " $ref_no | New Hotel Booking", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = cthotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            }
                    }
            }
            }else{
                if ($send_email == '1') {
    
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = hotelBookingCreatedToSPOC($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$to, " $ref_no | New Hotel Booking", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
    
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
    
                }
    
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
        $result = array('access_token' => $token_id, 'Message' => "Booking $ref_no Added Successfully", 'booking_id' => $ref_no);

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

    //----------------------------------People -Dashboard------------------------------//
    //*********************************************************************************************************************//
    //Group Auth (Level 2)
    //**************************************************************************************************//

    private function getAllAuthtwoHotelBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);

        $booking_type = $this->_request['booking_type'];
        $page_no = $this->_request['page_no'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id,b.journey_id,b.created_type, b.reference_no, b.city, b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.hotel_contact, b.status_spoc, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, r.name `room_type_name`, r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, u.email `user_email`, i.created `invoice_created`
						from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join room_types `r2` on b.room_type_2 = r2.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND (b.arrival_datetime > NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND (b.arrival_datetime > NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND (b.arrival_datetime < NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }

            $query2 = $query . " ORDER BY b.id desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.id desc LIMIT $limit_from,10";

            //echo $query; die;
            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $result = array();
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                //$result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    //$rlt['arrival_datetime'] = date('d M Y - H:i', strtotime($rlt['arrival_datetime']));
                    //$rlt['dep_datetime'] = date('d M Y - H:i', strtotime($rlt['dep_datetime']));
                    //$rlt['booking_date'] = date('d M Y - H:i', strtotime($rlt['booking_date']));

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    //$rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = '#F95705';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '1' || $status_auth2 == '1') {
                        $status_company = 'Approved';
                        $status_company_color = '#089845';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                        $status_company_color = '#DC040E';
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
                        case '4': {
                                $status_taxivaxi = 'Higher Bucket Requested';
                                $status_taxivaxi_color = '#DC040E';
                                break;
                            }
                    }
                    $checkin_datetime = $rlt['arrival_datetime'];
                    
                    $people = array();
                    $sql2 = mysqli_query($this->db, "SELECT * from people `p` left join people_hotel_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        array_push($people, $rlt2);
                    }
                    $rlt['People'] = $people;

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    $rlt['booking_type'] = $booking_type;
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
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

    private function getAllAuthoneHotelBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        $booking_type = $this->_request['booking_type'];
        $page_no = $this->_request['page_no'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id,b.journey_id,b.created_type, b.reference_no, b.city, b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.hotel_contact, b.status_spoc, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, r.name `room_type_name`, r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, u.email `user_email`, i.created `invoice_created`, b.auth_accept_time, b.booking_date, b.days, b.ass_code `assessment_code`, b.reason_booking, b.status
						from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join room_types `r2` on b.room_type_2 = r2.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND (b.arrival_datetime > NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND (b.arrival_datetime > NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND (b.arrival_datetime < NOW()) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }

            $query2 = $query . " ORDER BY b.id desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.id desc LIMIT $limit_from,10";

            //echo $query; die;
            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $result = array();
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                //$result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    //$rlt['arrival_datetime'] = date('d M Y - H:i', strtotime($rlt['arrival_datetime']));
                    //$rlt['dep_datetime'] = date('d M Y - H:i', strtotime($rlt['dep_datetime']));
                    //$rlt['booking_date'] = date('d M Y - H:i', strtotime($rlt['booking_date']));
                    if ($booking_type == 'unapproved')
                        $rlt['auth_accept_time'] = 'NA';
                    else {
                        //$rlt['auth_accept_time'] = date('d M Y - H:i', strtotime($rlt['auth_accept_time']));
                    }


                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    //$rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = '#F95705';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '1' || $status_auth2 == '1') {
                        $status_company = 'Approved';
                        $status_company_color = '#089845';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                        $status_company_color = '#DC040E';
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
                        case '4': {
                                $status_taxivaxi = 'Higher Bucket Requested';
                                $status_taxivaxi_color = '#DC040E';
                                break;
                            }
                    }
                    $checkin_datetime = $rlt['arrival_datetime'];
                    

                    $people = array();
                    $sql2 = mysqli_query($this->db, "SELECT * from people `p` left join people_hotel_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        array_push($people, $rlt2);
                    }
                    $rlt['People'] = $people;

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    $rlt['booking_type'] = $booking_type;
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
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
    
    private function getAllAdminHotelBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $type = $this->_request['type'];
        try {
            $current_time = time();
            switch ($type) {
                case '1': //Active Unassigned
                    {
                        $query = "SELECT b.*, r.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join users `u` on b.user_id = u.id
						where ((b.status_auth1 = 1 or b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) and b.status_spoc = 1 and b.status_employee = 1 and b.status_auth_taxivaxi < 2) and b.admin_id = '$admin_id' AND (b.arrival_datetime > NOW()) order by b.arrival_datetime asc";
                        break;
                    }
                case '3': //Archived
                    {
                        $query = "SELECT b.*, r.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join users `u` on b.user_id = u.id
						where (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2) and b.is_invoice = 0 and b.arrival_datetime < DATE_SUB(NOW(), INTERVAL 24 HOUR) and b.admin_id = '$admin_id' order by b.arrival_datetime asc";
                        break;
                    }
                case '4': //Rejected
                    {
                        $query = "SELECT b.*, r.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join users `u` on b.user_id = u.id
						where (b.status_spoc = 2 OR b.status_employee = 2  OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) and b.admin_id = '$admin_id'  order by b.arrival_datetime asc";
                        break;
                    }
                case '2': //Active Assigned
                    {
                        $query = "SELECT b.*, r.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join users `u` on b.user_id = u.id
						where ((b.status_auth1 = 1 or b.status_auth2 = 1) and b.status_spoc = 1 and b.status_employee = 1 and b.status_auth_taxivaxi = 3 and b.arrival_datetime > DATE_SUB(NOW(), INTERVAL 24 HOUR)) and b.admin_id = '$admin_id' order by b.arrival_datetime asc";
                        break;
                    }
                case '5': // Unapproved
                    {
                        $query = "SELECT b.*, r.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join users `u` on b.user_id = u.id
						where ((b.status_auth1 = 0 AND b.status_auth2 = 0) and b.status_spoc = 1 and b.status_employee = 1 and b.status_auth_taxivaxi < 2) and b.admin_id = '$admin_id' AND (b.arrival_datetime > NOW()) order by b.arrival_datetime asc";
                        break;
                    }
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    //$rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = '#F95705';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '1' || $status_auth2 == '1') {
                        $status_company = 'Approved';
                        $status_company_color = '#089845';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                        $status_company_color = '#DC040E';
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
                        case '4': {
                                $status_taxivaxi = 'Higher Bucket Requested';
                                $status_taxivaxi_color = '#DC040E';
                                break;
                            }
                    }
                    
                     $people = array();
               
                    $sql3 = mysqli_query($this->db, "SELECT * from people `p` left join people_hotel_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        array_push($people, $rlt3);
                    }
                    $rlt['People'] = $people;

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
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
    
    

    private function acceptAuthtwoHotelBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        $booking_status = $this->_request['booking_status'];

        //Check Check-In Date with Current date. Difference shall be more than 72 hours (Only For TCS)
        $sql = mysqli_query($this->db, "SELECT id, admin_id, arrival_datetime FROM hotel_bookings where id = '$booking_id' and group_id IN (SELECT id from `groups` where authenticater_id = '$auth_id')");
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $arrival_datetime = $rlt['arrival_datetime'];
            $admin_id = $rlt['admin_id'];

            $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);

            if ($admin_id == '1' && $hourdiff < 72) {
                $response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');
                $this->response($this->json($response), 200);
            }
        } else {
            $response = array('success' => "0", 'error' => 'You are not authorized to Approve this Booking');
            $this->response($this->json($response), 200);
        }

        $status = 'Approved';
        $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
        if (mysqli_num_rows($sql) == 0)
            $status = 'TBA | Approved';

        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from hotel_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] == 1 || (int)$sql_rlt['status_auth2'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
            
            $q = "UPDATE hotel_bookings set status_auth2 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='$status' where id = '$booking_id'";
            if ($booking_status == '4') {
                $q = "UPDATE hotel_bookings set status_auth2 = '1',  status_auth_taxivaxi=0, bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";
            }

            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email `user_email`, u.fcm_regid `spoc_regid`, sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,
                ssi.sender_id `sms_sender_id`, a.corporate_name,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b` 
					left join room_types `rt` on b.room_type = rt.id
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
                $corporate_name = $booking_details['corporate_name'];
                $city = $booking_details['city'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];

                

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $spoc_name = $booking_details['user_name'];
                $spoc_contact = $booking_details['user_contact'];
                $nearby_location = $booking_details['nearby_location'];
                $checkin_date = date('d M Y H:i',strtotime($booking_details['arrival_datetime']));
                $checkout_date = date('d M Y H:i',strtotime($booking_details['dep_datetime']));
                $days = $booking_details['days'];
                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";

                
                if ($booking_details['new_bucket_requested'] != 'NA')
                    $booking_details['room_type_name'] = $booking_details['new_bucket_requested'];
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
                
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,'1','hotel@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
    
                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
    
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver2_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }else{
                    foreach ($oes as $oe) 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
    
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = cthotelBookingApproved($booking_details,$booking_details['approver2_name'], $oes, 'oe', $oe["people_name"],$email_content_details);
                                $cc_addresses .= ",parmod.yadav@cotrav.co";
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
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
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'8800471679','accepted_msg_to_taxivaxi_agents',$dynamicData);
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7979033267','accepted_msg_to_taxivaxi_agents',$dynamicData);
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7223003615','accepted_msg_to_taxivaxi_agents',$dynamicData);
                        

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

    private function acceptAuthoneHotelBooking() {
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

            $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);

            if ($admin_id == '1' && $hourdiff < 72) {
                $response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');
                $this->response($this->json($response), 200);
            }
        } else {
            $response = array('success' => "0", 'error' => 'You are not authorized to Approve this Booking');
            $this->response($this->json($response), 200);
        }

        $status = 'Approved';
        $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
        if (mysqli_num_rows($sql) == 0)
            $status = 'TBA | Approved';

        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from hotel_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] == 1 || (int)$sql_rlt['status_auth2'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
            
            $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='$status' where id = '$booking_id'";
            if ($booking_status == '4') {
                $q = "UPDATE hotel_bookings set status_auth1 = '1',  status_auth_taxivaxi=0, bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";
            }

            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,ssi.sender_id `sms_sender_id`,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` ,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b` 
					INNER JOIN admins `a` ON b.admin_id = a.id 
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sms_sender_id = $booking_details['sms_sender_id'];
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }


                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $corporate_name = $booking_details['corporate_name'];
                $city = $booking_details['city'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

        

                $is_sms_sent = $booking_details['is_sms_sent'];
                $spoc_name = $booking_details['user_name'];
                $spoc_contact = $booking_details['user_contact'];
                $nearby_location = $booking_details['nearby_location'];
                $checkin_date = date('d M Y H:i',strtotime($booking_details['arrival_datetime']));
                $checkout_date = date('d M Y H:i',strtotime($booking_details['dep_datetime']));
                $days = $booking_details['days'];
                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";

                if ($booking_details['new_bucket_requested'] != 'NA')
                    $booking_details['room_type_name'] = $booking_details['new_bucket_requested'];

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
                
                if ($sms_sender_id == 'COTRAV')
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                    
                    $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,'1','hotel@cotrav.co','Approved');
                    $to=$emailSendDetails['to'];
                    $cc_addresses = $emailSendDetails['cc_email'];

                    if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
    
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver1_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
    
                    }
                }else{
                    foreach ($oes as $oe) 
                    {
                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");

                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = cthotelBookingApproved($booking_details, $booking_details['approver1_name'],$oes, 'oe', $oe["people_name"],$email_content_details);
                            $cc_addresses .= ",parmod.yadav@cotrav.co";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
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

                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'8800471679','accepted_msg_to_taxivaxi_agents',$dynamicData);
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7979033267','accepted_msg_to_taxivaxi_agents',$dynamicData);
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7223003615','accepted_msg_to_taxivaxi_agents',$dynamicData);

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

private function rejectAuthtwoHotelBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = '';
        if ($this->_request['reason_cancel'])
            $reason = $this->_request['reason_cancel'];

        try {
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,ssi.sender_id `sms_sender_id`,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,a.is_sms_sent,a.is_whatsapp_sent 
					from hotel_bookings `b` 
					left join room_types `rt` on b.room_type = rt.id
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
                $sms_sender_id = $booking_details['sms_sender_id'];

                

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $admin_id = $booking_details['admin_id'];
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

                //Email to spoc

                
               $raised_by = $booking_details['created_type'];
                
                if($raised_by != "Employee" || $raised_by != "employee"){
                    //Email to spoc
    
                    if ($sms_sender_id == 'TXIVXI'){
    
                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');
    
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
    
                    }else if ($sms_sender_id == 'COTRAV'){
    
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
    
                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver2_name'], 'spoc',$booking_details['user_name'],$email_content_details);
    
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
    
                    }
                }

                

                //Email to Employees

                foreach ($oes as $oe) 

                {

                    

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver2_name'],  'oe', $oe["people_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }

                        }



                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                

                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                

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

                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                        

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
                            $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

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

    private function rejectAuthoneHotelBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = '';
        if ($this->_request['reason_cancel'])
            $reason = $this->_request['reason_cancel'];

        try {
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,ssi.sender_id `sms_sender_id`,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email, u.fcm_regid `spoc_regid`, sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` ,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b` 
					left join room_types `rt` on b.room_type = rt.id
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
    
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
    
                    }else if ($sms_sender_id == 'COTRAV'){
    
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
    
                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver1_name'],  'spoc',$booking_details['user_name'],$email_content_details);
    
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
    
                    }
                    
                }

                

                //Email to Employees

                foreach ($oes as $oe) {

                    

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver1_name'],  'oe', $oe["people_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }

                        }



                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                

                

                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                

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

                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                        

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
                            $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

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

    private function rejectSpocHotelBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkSpoc($token_id);
        $booking_id = $this->_request['booking_id'];
        
        if($this->_request['reason_cancel']){
            $reason = $this->_request['reason_cancel'];
        }else{
            $reason = 'NA';
        }
        
        try {
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_spoc = '2', spoc_cancel_date=now(),status='Cancelled By SPOC',spoc_cancel_reason='$reason' where id = '$booking_id'");
            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name,ssi.sender_id `sms_sender_id` from hotel_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb);
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['booking_id'] = $resultb['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $admin_id = $booking_details['admin_id'];
                
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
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
                        
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                            
                        $dynamicData = [$people_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                    
                }
                
                foreach ($oes as $oe) {
                    
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                            $mail_body = cthotelBookingRejected($booking_details, $oes,'spoc', 'oe', $oe["people_name"],$email_content_details);
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                        }
                        
                   
                }

    
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
                //Generete common varialble for email
                // $pickup_datetime = date();
                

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
    private function requestBucketApproval() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $bucket = $this->_request['bucket'];
        $reason = '';
        if ($this->_request['reason_bucket_approval'])
            $reason = $this->_request['reason_bucket_approval'];

        try {
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth2 = 4, reason_bucket_approval = '$reason', new_bucket_requested = '$bucket', request_bucket_time = now(), status_auth_taxivaxi = 4,status='Pending for Bucket Approval' where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` 
					from hotel_bookings `b` 
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];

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
                $mail_body = "Dear Sir/Ma'am,<br><br>TaxiVaxi has requested higher bucket approval. Request you to do the needful.<br><br>ID: " . $booking_details['reference_no'] . "<br>Area: " . $booking_details['city'] . "<br>Check-In Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "<br>Room Type: " . $booking_details['room_type_name'] . "<br>Room Occupancy: " . $booking_details['room_occupancy'] . "<br>New Bucket Requested: " . $bucket . "<br>Reason for Request: " . $reason . "<br><br>Please call at " . TAXIVAXI_HOTEL_NUMBER . " for any query.<br><br>Regards,<br>TaxiVaxi Corporate";;
                $this->sendAsyncEmail("sendEmail",$booking_details['approver1_email'] . "," . $booking_details['approver2_email'], "$ref_no - Request for Higher Bucket Approval", $mail_body,"", "hotel@cotrav.co","","","");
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
    private function getAllHotelBookings() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            $sql = mysqli_query($this->db, "SELECT b.*,rt.name `room_name`,u.user_name,u.user_contact from bookings `b` left join user_bookings `ub` on ub.booking_id = b.id left join users `u` on u.id = ub.user_id left join cities `c` on b.to_city = c.id left join room_types `rt` on b.room_type = rt.id order by arrival_datetime desc");
            $current_time = time();
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql)) {
                    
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

    private function getAllTaxivaxiHotelBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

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
						where b.status_spoc = 1 and b.status_employee = 1";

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
                    $status_employee = $rlt['status_employee'];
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
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

    private function acceptTaxivaxiHotelBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='Accepted By TaxiVaxi' where id = '$booking_id'");
            if ($query) {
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

    private function rejectTaxivaxiHotelBooking() {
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
                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set 
							status_spoc = '2' , spoc_cancel_date = now(), spoc_cancel_reason = '$reason',status='Cancelled By SPOC'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 1': {
                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set 
							status_auth1 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 1'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 2': {
                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set 
							status_auth2 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 2'
							where id = '$booking_id'");
                            break;
                        }
                    case 'TaxiVaxi': {
                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth_taxivaxi = '2' , taxivaxi_reject_time = now(), taxivaxi_reject_reason = '$reason',status='Rejected By TaxiVaxi' where id = '$booking_id'");
                            break;
                        }
                }
            }

            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email` 
					from hotel_bookings `b` 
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
                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by TaxiVaxi.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: $checkin_date\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . TAXIVAXI_HOTEL_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $sms_spoc);
                    //SMS to Employee
                    /* $m = "Dear ".$booking_details['user_name'].",\n\nYour Hotel Booking is rejected by TaxiVaxi.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: $checkin_date\nRoom Type: ".$booking_details['room_type_name']."\nRoom Occupancy: ".$booking_details['room_occupancy']."\n\nPlease call at ".TAXIVAXI_HOTEL_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
                      //sendESMS($booking_details['people_contact'],$m); */
                }
                /* else
                  { */
                if ($admin_id == 1) {  //If Client is TCS
                    if ($is_invoice == 1) {
                        if ($sub_total)
                            mysqli_query($this->db, "UPDATE hotel_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='8' where id = '$invoice_id' ");
                    }
                }
                //}
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully', 'SMS SPOC' => $sms_spoc);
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

    private function assignHotelBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $hotel_id = $this->_request['hotel_id'];
        
        $assigned_room_type = $this->_request['assigned_room_type'];
        $voucher_number = mysqli_escape_string($this->db, $this->_request['voucher_number']);
        $daily_breakfast = $this->_request['daily_breakfast'];
        //$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $seller_voucher = $this->_request['seller_voucher'];
        $portal_used = mysqli_escape_string($this->db, $this->_request['portal_used']);
        $is_prepaid_booking = $this->_request['is_prepaid_booking'];
        $agent_id = $voucher_number;
        
        $taxivaxi_comment = "Assigned By Mobile App";
        if($this->_request['taxivaxi_comment'])
            $taxivaxi_comment = $this->_request['taxivaxi_comment'];
        
        $is_ac_room = 1;
        if($this->_request['is_ac_room'])
            $is_ac_room = $this->_request['is_ac_room'];
            
        $room_price = $this->_request['room_price'];
       
        if($this->_request['vendor_tax_amount'])
            $vendor_tax_amount = $this->_request['vendor_tax_amount'];
        else
            $vendor_tax_amount = 0;
        if ($this->_request['vendor_tax_category'])
            $vendor_tax_category = $this->_request['vendor_tax_category'];
        else
            $vendor_tax_category = 'NA';
        
        if($this->_request['vendor_taxable_amount'])
            $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];
        else
            $vendor_taxable_amount = 0;
        
        if($this->_request['vendor_non_taxable_amount'])
            $vendor_non_taxable_amount = $this->_request['vendor_non_taxable_amount'];
        else
            $vendor_non_taxable_amount = 0;
        
        
        $vendor_room_nights = $this->_request['vendor_room_nights'];
        $commission_earned = $this->_request['commission_earned'];
        $vendor_invoice_comment = $this->_request['vendor_invoice_comment'];
        $is_vendor_gst_applicable = $this->_request['is_vendor_gst_applicable'];

        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        
        $assigned_hotel = '';
        $assigned_hotel_address = '';
        $hotel_contact = '';
        $hotel_email = '';
        
        $sql = mysqli_query($this->db, "SELECT * from hotels where id = '$hotel_id'");
        if (mysqli_num_rows($sql) > 0)
        {
            $hotel = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            //$response = array('success' => "0", 'error' => $hotel);
            //$this->response($this->json($response), 200);
            $assigned_hotel = $hotel['hotel_name'];
            $assigned_hotel_address = $hotel['hotel_address'];
            $hotel_contact = $hotel['hotel_contact'];
            $hotel_email = $hotel['hotel_email'];
        }
        

        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;
        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];

        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try {
            $status = 'Assigned';
            $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
            if (mysqli_num_rows($sql) == 0)
                $status = "TBA Assigned";
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id' where id = '$booking_id'");

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,a.hotel_mgmt_fee_8_14,a.hotel_mgmt_fee_15,a.has_billing_spoc_auth_level,a.has_billing_admin_auth_level,a.service_tax_on_room,a.sbc_on_room,a.kkc_on_room, a.billing_state_id,
					u.user_name, u.email `user_email`, u.user_contact,u.user_cid, rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights
					from hotel_bookings `b`
					left join hotel_invoice `i` on b.invoice_id = i.id
					left join users `u` on b.user_id = u.id
					left join people_hotel_bookings `pb` on pb.booking_id = b.id
					left join people `p` on pb.people_id = p.id
					left join room_types `rt` on b.assigned_room_type = rt.name
					left join admins `a` on b.admin_id = a.id
					where  b.id = '$booking_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $booking_details = $resultb;
                $admin_id = $booking_details['admin_id'];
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

                if ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '1')
                    $invoice_status = 1;
                elseif ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '0')
                    $invoice_status = 2;
                elseif ($has_billing_admin_auth_level == '0' && $has_billing_spoc_auth_level == '0')
                    $invoice_status = 6;
                /* End - To put in right Invoice bucket */

                $arrival_date = $resultb['arrival_datetime'];
                $departure_date = $resultb['dep_datetime'];
                $auth_accept_time = $resultb['auth_accept_time'];
                $days_gap = (strtotime($arrival_date) - strtotime($auth_accept_time)) / (24 * 60 * 60);

                $current_time_diff = 0; // Difference in hours
                //if($admin_id == '46')  //In case of Huawei
                //{
                //	$send_email = 0;
                //	$send_sms = 1;
                //}
                if (time() > (strtotime($arrival_date) + 86400)) {
                    $current_time_diff = 1;
                    $send_email = 0;
                    $send_sms = 0;
                }


                /* $response = array('success' => "0", 'error' => 'Time: '.$current_time_diff);
                  $this->response($this->json($response),200); */

                $hotel_mgmt_fee = 0;
                if ($days > 14)
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];
                elseif ($days > 7)
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];
                else
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];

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

                $per_day_price = $room_price / $days;

                $room_igst = 0;
                $room_cgst = 0;
                $room_sgst = 0;
                $room_igst_rate = 0;
                $room_cgst_rate = 0;
                $room_sgst_rate = 0;

                if ($per_day_price >= 1000 && $per_day_price < 7500) {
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
                }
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

                if ($admin_id == '46' || $admin_id == '56') { //Huawei or Kama
                    $room_cgst_rate = 9;
                    $room_sgst_rate = 9;
                    $room_igst_rate = 0;
                }


                $total_ex_tax = $room_price;

                $room_igst = ($room_igst_rate * $total_ex_tax) / 100;
                $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;
                $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;

                $tax_on_room = $room_cgst + $room_igst + $room_sgst;

                $total = $total_ex_tax + $tax_on_room;
                $management_fee = $hotel_mgmt_fee * $days;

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

                if ($status == 'Assigned') {  //If not TBA Booking, Generate Voucher
                    $voucher_html = $this->createVoucherHTML($booking_details);
                    $file_path = $this->createPDF($booking_details, $voucher_html);
                    $voucher = BASE_URL_IMG . "hotel_vouchers/" . $reference_no . '.pdf';
                }

                if (!$invoice_id) {

                    mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, vendor_tax_category, commission_earned, is_vendor_gst_applicable) VALUES ('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax','$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, $mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, $mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, $room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total','$auth_id','$paid_by_taxivaxi','$tax_on_room',$invoice_status,'1', 'NA', 'NA', now(), 'NA', '0', '0', '0', '$vendor_room_nights','IGST','$commission_earned','$is_vendor_gst_applicable')");

                    $invoice_id = mysqli_insert_id($this->db);

                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                } else {
                    if (!$is_billed)
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '1', vendor_gst_id ='NA' , vendor_bill_no = 'NA', vendor_bill_date = now(), sac_code = 'NA' , vendor_tax_amount = '0', vendor_taxable_amount = '0' , vendor_non_taxable_amount = '0', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = 'IGST', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable'
							WHERE  id = '$invoice_id'");

                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }


                mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$booking_id'");

                //Insert Assign Log
                mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,comment,total) VALUES ('$booking_id','$auth_id','$assigned_hotel','$assigned_room_type','$voucher_number','$taxivaxi_comment','$total')");

                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','NA',now(),'$vendor_room_nights','0','$vendor_taxable_amount','0','NA','$commission_earned','$vendor_invoice_comment')");

                if ($current_time_diff == 0) { // If fresh booking, send email
                    //Email to spoc
                    $mail_body = hotelBookingAssigned($booking_details, $oes, 'spoc');

                    if ($send_email == 1) {
                        if ($status == 'Assigned') {
                            $this->sendAsyncEmail("sendEmail",$booking_details['user_email'], "Hotel Booking Confirmation - " . $booking_details['reference_no'], $mail_body,"", "hotel@cotrav.co","","",$file_path);
                            if ($admin_id == '56') // Kama Ayurveda
                                $this->sendAsyncEmail("sendEmail",'sunita.kapoor@kamaayurveda.com', "Hotel Booking Confirmation - " . $booking_details['reference_no'], $mail_body,"", "hotel@cotrav.co","","",$file_path);
                        } else
                            $this->sendAsyncEmail("sendEmail",$booking_details['user_email'], "Hotel Booking Confirmation - " . $booking_details['reference_no'], $mail_body,"", "hotel@cotrav.co","","","");
                    }


                    //Email to employee
                    foreach ($oes as $oe) {
                        if ($send_email == 1) {
                            if ($oe['people_email'] != '') {
                                $people_name = $oe["people_name"];
                                $mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                                 $this->sendAsyncEmail("sendEmail",$oe['people_email'], "Hotel Booking Confirmation - " . $booking_details['reference_no'], $mail_body,"", "hotel@cotrav.co","","",$file_path);
                            }
                        }

                        if ($send_sms == 1) {
                            $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nHotel: " . substr($assigned_hotel, 0, 29) . "\nHotel Address: " . substr($assigned_hotel_address, 0, 29) . "\nHotel Contact: $hotel_contact\nVoucher No.: $voucher_number\nRoom Type: $assigned_room_type\nCheck-In Date: $checkin_date\n\nIn case of any query, please call at " . TAXIVAXI_HOTEL_NUMBER . ".\n\nRegards,\nTaxiVaxi";
                            sendSMS($oe['people_contact'], $msg);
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

    private function getAllHotelInvoices() {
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
                $auth_id = $this->checkSpoc($token_id);
                break;
        }
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            if ($type != '3') { //This can be 3 or 7
                $query = "SELECT 
						b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
						u.user_cid, u.user_name, u.user_contact,
						a.corporate_code, a.corporate_name
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						INNER join users `u` on b.user_id = u.id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on g.authenticater_id = ga.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills `bl` on i.bill_id = bl.id
						INNER join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1 and i.status = '$type'";
            } else {
                $query = "SELECT 
						b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
						u.user_cid, u.user_name, u.user_contact,
						a.corporate_code, a.corporate_name
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						INNER join users `u` on b.user_id = u.id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on g.authenticater_id = ga.id
						left join hotel_invoice `i` on b.invoice_id = i.id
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

    private function viewHotelBooking() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = preg_replace('/\D/', '', $this->_request['booking_id']);
        
        $user_type = $this->_request['user_type'];
        $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'hotel');
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, ta.username `created_by`, a.send_checkout_mail,
					rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2, rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,
					u.user_name, u.email `user_email`, u.user_contact,
					i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.paid_by_taxivaxi,i.sub_total,i.voucher,i.seller_voucher,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.tax_on_room,i.total_ex_tax,i.service_tax,i.sbc,i.kkc,i.room_igst_rate, i.room_cgst_rate, i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst, i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, i.vendor_non_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.vendor_tax_category, i.cancellation_charge, i.is_cancelled,
					i.created `invoice_created`,i.is_billed, i.bill_id, bills.bill_reference_no,bills.created_at `bill_created`,i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,i.commission_earned, h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,ssi.sender_id `sms_sender_id`,
					sga.contact_no `approver1_contact`,sga.name `approver1_name`,  
                    sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`
					from hotel_bookings `b`
					left join hotels `h` on b.hotel_id = h.id
					INNER join users `u` on b.user_id = u.id
					left join hotel_invoice `i` on b.invoice_id = i.id
					left join room_types `rt` on b.room_type = rt.id
					left join room_types `rt2` on b.room_type_2 = rt2.id
					left join room_types `rt3` on b.assigned_room_type = rt3.name
					left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
					INNER join admins `a` on b.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					INNER join `groups` `g` on b.group_id = g.id

    				INNER join group_authenticater `ga` on ga.id = g.authenticater_id

    				INNER join subgroups `sg` on b.subgroup_id = sg.id

    				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join bills on i.bill_id = bills.id
					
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

                //$result['arrival_datetime'] = date('d M Y - H:i', strtotime($result['arrival_datetime']));
                //$result['dep_datetime'] = date('d M Y - H:i', strtotime($result['dep_datetime']));
                //$result['booking_date'] = date('d M Y - H:i', strtotime($result['booking_date']));
                $result['taxivaxi_contact'] = TAXIVAXI_HOTEL_NUMBER;
                $sms_sender_id = $result['sms_sender_id'];

                if ($result['status_spoc'] == '2')
                    $result['status'] = "Cancelled By SPOC";
                elseif ($result['status_employee'] == '2')
                    $result['status'] = "Cancelled By Employee";
                elseif ($result['status_spoc'] == '1' && $result['status_employee'] == '1') {
                    if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                        if (time() > strtotime($result['arrival_datetime']))
                            $result['status'] = "Pending for Approval";
                        else
                            $result['status'] = "Initiated";
                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                        $result['status'] = "Rejected By Approver";
                        $result['rejected_by'] = "Approver";
                    } elseif ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                        if ($result['status_auth_taxivaxi'] == '0')
                            $result['status'] = "Approved";
                        elseif ($result['status_auth_taxivaxi'] == '1'){
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Accepted By Taxivaxi";
                            if($sms_sender_id == "COTRAV")
                                $result['status'] = "Accepted By Cotrav";
                        }
                        else if ($result['status_auth_taxivaxi'] == '2') {
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Rejected By Taxivaxi";
                                $result['rejected_by'] = "TaxiVaxi";
                            if($sms_sender_id == "COTRAV") 
                                $result['status'] = "Rejected By Cotrav";
                                $result['rejected_by'] = "Cotrav";
                        } elseif ($result['status_auth_taxivaxi'] == '3')
                            $result['status'] = "Assigned";
                    }
                }

                $no_of_seats = $result['no_of_seats'];

                if ($no_of_seats == '1')
                    $result['bucket_price'] = $result['price_1'];
                if ($no_of_seats == '2')
                    $result['bucket_price'] = $result['price_2'];
                    
                    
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

                //var_dump($result); die;

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT p.id,
							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no,pb.comment, pb.comment_date,d.name as designation
							from people `p`
							left join people_hotel_bookings `pb` on pb.people_id = p.id 
							left join designations d on d.id = p.designation
							where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $rlt2['comment_date'] = date('d M Y | H:i', strtotime($rlt2['comment_date']));
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

                $result['is_cancel_allowed'] = is_cancellation_allowed($result['arrival_datetime'], $result['status_auth_taxivaxi']);

                $taxivaxi_comment = '';

                /* $sql2 = mysqli_query($this->db, "SELECT hal.comment, ta.username `comment_by` from 
                  hotel_assign_log `hal`
                  left join taxivaxi_admins `ta` on hal.taxivaxi_user_id = ta.id
                  where hal.booking_id = '$booking_id' and hal.comment != ''");
                  while ($rlt2 = mysqli_fetch_array($sql2))
                  {
                  $taxivaxi_comment .= $rlt2['comment_by'].": ".$rlt2['comment']."<br>";
                  }

                  $result['taxivaxi_comment'] = $taxivaxi_comment;
                 */
                 
                 
                $payment_request_log = array();

                $sqlhpr = mysqli_query($this->db, "SELECT hpr.voucher,hpr.amount_paid from

							hotel_payment_requests `hpr`

							where hpr.booking_id = '$booking_id'");

                while ($rlthpr = mysqli_fetch_assoc($sqlhpr)) {

                    array_push($payment_request_log,$rlthpr);

                }

                $result['Payments'] = $payment_request_log;
                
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

    private function addHotelVoucher() {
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
            $success = array('success' => "1", 'message' => "Hotel Voucher Added Successfully!!!", 'error' => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function spocCommentHotelInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin_id = $this->checkSpoc($token_id);
        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status, status=3, 
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', spoc_reject_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }

    private function spocClearHotelInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $admin_id = $this->checkSpoc($token_id);
        $accepted_by = $this->_request['accepted_by'];

        $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from hotel_invoice `i` left join hotel_bookings `b` on i.booking_id = b.id left join admins `a` on b.admin_id = a.id where i.id = '$invoice_id'");
        $has_billing_spoc_auth_level;
        $has_billing_admin_auth_level;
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

    private function addHotel() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $hotel_details = $this->_request['hotel_details'];

        $contacts = $hotel_details['contacts'];

        $single_room_price = $hotel_details['single_room_price'];
        $double_room_price = $hotel_details['double_room_price'];

        $hotel_details['hotel_name'] = mysqli_escape_string($this->db, $hotel_details['hotel_name']);
        $hotel_details['hotel_contact'] = mysqli_escape_string($this->db, $hotel_details['hotel_contact']);
        $hotel_details['hotel_address'] = mysqli_escape_string($this->db, $hotel_details['hotel_address']);
        $hotel_details['contact_name'] = mysqli_escape_string($this->db, $hotel_details['contact_name']);
        $hotel_details['contact_no'] = mysqli_escape_string($this->db, $hotel_details['contact_no']);

        try {
            $query = "INSERT INTO hotels (taxivaxi_user_id, hotel_name, hotel_email, hotel_contact, hotel_address,website,contact_name,contact_email,contact_no,beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,city_id,gst_id) VALUES ($auth_id, '" . $hotel_details['hotel_name'] . "','" . $hotel_details['hotel_email'] . "','" . $hotel_details['hotel_contact'] . "','" . $hotel_details['hotel_address'] . "','" . $hotel_details['website'] . "','" . $hotel_details['contact_name'] . "','" . $hotel_details['contact_email'] . "','" . $hotel_details['contact_no'] . "','" . $hotel_details['beneficiary_name'] . "','" . $hotel_details['beneficiary_account_no'] . "','" . $hotel_details['bank_name'] . "','" . $hotel_details['ifsc_code'] . "','" . $hotel_details['city_id'] . "','" . $hotel_details['gst_id'] . "')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $hotel_id = mysqli_insert_id($this->db);

                $query = "INSERT INTO hotel_edit_log (taxivaxi_user_id, hotel_id, hotel_name, hotel_email, hotel_contact, hotel_address,website,contact_name,contact_email,contact_no,beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,city_id,gst_id) VALUES ($auth_id, $hotel_id, '" . $hotel_details['hotel_name'] . "','" . $hotel_details['hotel_email'] . "','" . $hotel_details['hotel_contact'] . "','" . $hotel_details['hotel_address'] . "','" . $hotel_details['website'] . "','" . $hotel_details['contact_name'] . "','" . $hotel_details['contact_email'] . "','" . $hotel_details['contact_no'] . "','" . $hotel_details['beneficiary_name'] . "','" . $hotel_details['beneficiary_account_no'] . "','" . $hotel_details['bank_name'] . "','" . $hotel_details['ifsc_code'] . "','" . $hotel_details['city_id'] . "','" . $hotel_details['gst_id'] . "')";
                mysqli_query($this->db, $query);

                for ($i = 0; $i < count($contacts); $i++) {
                    if ($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone']) {
                        $contacts[$i]['name'] = mysqli_escape_string($this->db, $contacts[$i]['name']);
                        $query = "INSERT INTO hotel_contacts (hotel_id, name, email, phone) VALUES ('$hotel_id','" . $contacts[$i]['name'] . "','" . $contacts[$i]['email'] . "','" . $contacts[$i]['phone'] . "')";
                        mysqli_query($this->db, $query);
                    }
                }

                mysqli_query($this->db, "INSERT INTO hotel_rates (hotel_id, room_occupancy, per_night_price) VALUES ('$hotel_id', 'Single', '$single_room_price')");
                mysqli_query($this->db, "INSERT INTO hotel_rates (hotel_id, room_occupancy, per_night_price) VALUES ('$hotel_id', 'Double', '$double_room_price')");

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

    private function getAdminHotelBookingReport() {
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

        try {
            $query = "SELECT 
					b.reference_no as booking_id,b.city,b.created `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
					b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
					rt.name `room_type_name`, rt2.name `room_type_name2`,
					b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
					from hotel_bookings `b` 
					left join room_types `rt` on b.room_type = rt.id
					left join room_types `rt2` on b.room_type_2 = rt2.id
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join hotel_invoice i on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.admin_id = '$admin_id'";
            if ($from_date) {
                $query .= " and b.created between '$from_date' and now()";
            }
            if ($from_date && $to_date) {
                $query .= " and b.created between '$from_date' and '$to_date'";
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
                    $rlt2['City/Area'] = $rlt['city'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                    $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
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

                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Room Requested (By SPOC)'] = $rlt['room_type_name'] . "/" . $rlt['room_type_name2'];
                    $rlt2['Higher Bucket Requested (By TaxiVaxi)'] = $rlt['new_bucket_requested'];
                    $rlt2['Reason for Higher Bucket'] = $rlt['reason_bucket_approval'];
                    $rlt2['Bucket Request Time'] = $rlt['request_bucket_time'];
                    $rlt2['Bucket Approved Time'] = $rlt['bucket_approved_time'];
                    $rlt2['Room Type Allocated'] = $rlt['assigned_room_type'];
                    $rlt2['Room Occupancy'] = $rlt['room_occupancy'];
                    $rlt2['Preferred Hotel'] = $rlt['preferred_hotel'];
                    $rlt2['Assigned Hotel'] = mysqli_escape_string($this->db, $rlt['assigned_hotel']);
                    $rlt2['Assigned Hotel Address'] = mysqli_escape_string($this->db, $rlt['assigned_hotel_address']);
                    $rlt2['Room Price'] = $rlt['total'];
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

    private function adminClearHotelInvoice() {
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

    private function adminCommentHotelInvoice() {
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

    public function createBillHotelInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $invoice_count = count(explode(',', $invoice_ids));
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM hotel_invoice WHERE id IN(" . $invoice_ids . ")";
        $sql = mysqli_query($this->db, $sql_query2);
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $sum_amount = round($result['sub_total'], 2);

        $bk_id = explode(",", $booking_ids)[0];
        $sql_query3 = "SELECT b.admin_id, a.corporate_code FROM hotel_bookings `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bk_id'";
        $sql3 = mysqli_query($this->db, $sql_query3);
        $result = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $admin_id = $result['admin_id'];
        $corporate_code = $result['corporate_code'];

        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id, invoice_count) VALUES ('$invoice_ids', '$booking_ids', '$sum_amount', 5, '$admin_id','$invoice_count')");
        $bill_id = (string) mysqli_insert_id($this->db);

        $sql_query = "UPDATE hotel_invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $success = array('success' => "1", "error" => "", "response" => $result['sub_total'], "bill_id" => $bill_ref_no);
        $this->response($this->json($success), 200);
    }

    private function searchHotelBookings() {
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
        
        $page_no = $this->_request['page_no'];
        $booking_id = $this->_request['booking_id'];
        $hotel_name = $this->_request['hotel_name'];
        $city_id = $this->_request['city_id'];
        $checkin_date = $this->_request['checkin_date'];
        $checkout_date = $this->_request['checkout_date'];
        $spoc_id = $this->_request['spoc_id'];
        
        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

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
            left join taxivaxi_admins `tc` ON b.assigned_to = tc.id";

        $query .= " WHERE b.reference_no like '%$booking_id%'";

        if ($hotel_name) {
            if ($booking_id)
                $query .= " OR b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
            else
                $query .= " AND b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
        }

        if ($city_id) {
            if ($booking_id)
                $query .= " OR b.city_id = '$city_id'";
            else
                $query .= " AND (b.city_id = '$city_id')";
        }

        if ($checkin_date) {
            if ($booking_id)
                $query .= " OR b.arrival_datetime like '%$checkin_date%'";
            else
                $query .= " AND b.arrival_datetime like '%$checkin_date%'";
        }
        
        if ($checkout_date) {
            if ($booking_id)
                $query .= " OR b.dep_datetime like '%$checkout_date%'";
            else
                $query .= " AND b.dep_datetime like '%$checkout_date%'";
        }

        if ($spoc_id) {
            if ($booking_id)
                $query .= " OR b.user_id = '$spoc_id'";
            else
                $query .= " AND b.user_id = '$spoc_id'";
        }

        if ($user_type == 'cadmin')
            $query .= " AND b.admin_id = '$auth_id'";
        
        $query2 = $query . " ORDER BY b.arrival_datetime asc LIMIT $next_limit_from,10";
        $query .= " ORDER BY b.arrival_datetime asc LIMIT $limit_from,10";

        try 
        {
            $result = array();
            
            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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
                    $status_employee = $rlt['status_employee'];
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
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

    // private function initiatePaymentRequest() {
    //     $token_id = $this->_request['access_token'];
    //     $auth_id = $this->checkTaxivaxiAdmin($token_id);

    //     $request_type = $this->_request['request_type'];
    //     $booking_id = $this->_request['booking_id'];
    //     $hotel_id = $this->_request['hotel_id'];
    //     $booking_refno = $this->_request['booking_refno'];
    //     $taxivaxi_user_id = $this->_request['taxivaxi_user_id'];
    //     $taxivaxi_username = $this->_request['taxivaxi_username'];
    //     if (!$this->_request['requested_date_of_payment']) {
    //         $requested_date_of_payment = date('Y-m-d', time());
    //     } else
    //         $requested_date_of_payment = $this->_request['requested_date_of_payment'];
    //     $requested_amount = $this->_request['requested_amount'];
    //     $requested_account_no = mysqli_escape_string($this->db, $this->_request['requested_account_no']);
    //     $request_comment = mysqli_escape_string($this->db, $this->_request['request_comment']);
    //     $upi_qr_code = mysqli_escape_string($this->db, $this->_request['upi_qr_code']);

    //     if (!$booking_id) {
    //         $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
    //         $this->response($this->json($response), 200);
    //     }
    //     try {
    //         //Insert
    //         $sql = mysqli_query($this->db, "SELECT b.*, hi.vendor_taxable_amount, hi.vendor_tax_amount, hi.vendor_gst_id, hi.vendor_amount_paid_to, hi.vendor_tax_paid_to, hi.seller_voucher, hi.hotel_voucher, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1, hi.vendor_room_nights, hi.is_vendor_gst_applicable from hotel_bookings `b` left join hotel_invoice `hi` on hi.booking_id=b.id left join room_types `rt3` on b.assigned_room_type = rt3.name where b.id='$booking_id' ");
    //         $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //         $reference_no = $booking_details['reference_no'];
    //         $hotel_name = $booking_details['assigned_hotel'];
    //         $city = $booking_details['city'];
    //         $is_vendor_gst_applicable = $booking_details['is_vendor_gst_applicable'];
    //         $paid_by_taxivaxi = $booking_details['paid_by_taxivaxi'];
    //         $vendor_nights = $booking_details['vendor_room_nights'];
    //         $per_night_price = $paid_by_taxivaxi / $vendor_nights;
    //         if ($per_night_price <= 1100 || ($per_night_price <= 1200 && $is_vendor_gst_applicable == '1'))
    //             $payment_status = 4;
    //         else
    //             $payment_status = 2;
    //         mysqli_query($this->db, "INSERT INTO hotel_payment_requests(request_taxivaxi_user_id, booking_id, requested_date_of_payment, requested_amount, requested_account_no, request_comment, hotel_id, upi_qr_code, payment_status, request_type)
    //     VALUES ('$auth_id', '$booking_id',now(),'$requested_amount','$requested_account_no','$request_comment','$hotel_id','$upi_qr_code', $payment_status, '$request_type')");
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

    //         //$mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);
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
        $upi_qr_code = $this->_request['upi_qr_code'];
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try 
        {
            //Check if the payments already raised and the requested amount going past total vendor amount
            $sql_r = mysqli_query($this->db, "SELECT SUM(requested_amount) `raised_amount` FROM hotel_payment_requests WHERE booking_id = '$booking_id'");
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
                                    $per_night_price_ex_tax = $per_night_price/1.05;
                                    $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.05;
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

    private function processPaymentRequest() {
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
                if ($comment_count == '1')
                    $query = "UPDATE hotel_payment_requests set response_comment = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";
                else if ($comment_count == '2')
                    $query = "UPDATE hotel_payment_requests set response_comment_2 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";
                else if ($comment_count == '3')
                    $query = "UPDATE hotel_payment_requests set response_comment_3 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";
                else if ($comment_count == '4')
                    $query = "UPDATE hotel_payment_requests set response_comment_4 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";
                else if ($comment_count == '5')
                    $query = "UPDATE hotel_payment_requests set response_comment_5 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";
            } else
                $query = "UPDATE hotel_payment_requests set response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";
            mysqli_query($this->db, $query);

            $sql = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid` FROM hotel_payment_requests WHERE booking_id='$booking_id'");
            $payment_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_req_id','Payment Paid',NOW(),'$response_comment','$auth_id')");

            if (floatval($payment_details['amount_paid']) >= floatval($paid_by_taxivaxi)) {
                $query1 = "UPDATE hotel_bookings set is_payment_complete = 1 WHERE id='$booking_id'";
                mysqli_query($this->db, $query1);
            }

            $result = array('booking_id' => $booking_id, 'message' => 'Payment request updated Successfully');
            $success = array('success' => "1", "error" => '', "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function deletePaymentRequest() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $payment_req_id = $this->_request['payment_req_id'];

        if (!$payment_req_id) {
            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try {
            mysqli_query($this->db, "DELETE from hotel_payment_requests where id = '$payment_req_id'");

            $result = array('message' => 'Request Deleted Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function addResponseCommentPaymentRequest() {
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
            if ($comment_count == '1')
                $query = "UPDATE hotel_payment_requests set response_comment = '$response_comment' where id = '$payment_req_id'";
            else if ($comment_count == '2')
                $query = "UPDATE hotel_payment_requests set response_comment_2 = '$response_comment' where id = '$payment_req_id'";
            else if ($comment_count == '3')
                $query = "UPDATE hotel_payment_requests set response_comment_3 = '$response_comment' where id = '$payment_req_id'";
            else if ($comment_count == '4')
                $query = "UPDATE hotel_payment_requests set response_comment_4 = '$response_comment' where id = '$payment_req_id'";
            else if ($comment_count == '5')
                $query = "UPDATE hotel_payment_requests set response_comment_5 = '$response_comment' where id = '$payment_req_id'";
            mysqli_query($this->db, $query);

            $result = array('response_comment' => $response_comment, 'message' => 'Payment request updated Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function reminderPaymentRequest() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $payment_req_id = $this->_request['payment_req_id'];
        $booking_id = $this->_request['booking_id'];

        if (!$payment_req_id) {
            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1 from hotel_bookings `b` left join hotel_invoice `hi` on hi.booking_id=b.id left join room_types `rt3` on b.assigned_room_type = rt3.name where b.id='$booking_id' ");
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $reference_no = $booking_details['reference_no'];
            $hotel_name = $booking_details['assigned_hotel'];
            $city = $booking_details['city'];

            $sql = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");
            $payment_records = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $payment_records[] = $rlt;
                }
            }

            $sql = mysqli_query($this->db, "SELECT h.*, t.username from hotel_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$payment_req_id' ");
            $current_payment_record = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);

            $this->sendAsyncEmail("sendEmail","neeraj.tayal@taxivaxi.com", "Payment Request Reminder | $hotel_name | $city | $reference_no", $mail_body,"", "hotel@cotrav.co",array('vinod@taxivaxi.com', 'pramod.yadav@taxivaxi.com'),"","");
            $result = array('booking_id' => $booking_id, 'message' => 'Payment request initiated Successfully', 'booking_details' => $booking_details, 'payment_records' => $payment_records);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function bookingPaymentRequests() {
        $token_id = $this->_request['access_token'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $query = "SELECT h.*, u.username, ht.hotel_name FROM hotel_payment_requests `h` left join taxivaxi_admins `u` on h.request_taxivaxi_user_id=u.id LEFT JOIN hotels `ht` on ht.id=h.hotel_id WHERE h.booking_id='$booking_id'";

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

    private function getAllPendingPaymentBookings() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            if ($type == '1') { // Next 2 Days
                $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid
                    FROM hotel_bookings `hb`
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    WHERE hb.is_payment_complete=0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and
                    hb.dep_datetime between (CURDATE() + INTERVAL 1 DAY) AND (CURDATE() + INTERVAL 3 DAY)
                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime";
            } else if ($type == '2') { //More than 2 Days
                $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid
                    FROM hotel_bookings `hb`
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    WHERE hb.is_payment_complete=0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and
                    hb.dep_datetime > (CURDATE() + INTERVAL 2 DAY)
                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime LIMIT 200";
            }
            /* else if ($type == '3'){ 
              $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code
              FROM hotel_bookings `hb`
              left join hotel_invoice `hi` on hb.id=hi.booking_id
              left join hotels `h` on hb.hotel_id = h.id
              WHERE hb.request_payment_status=0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0'
              and
              hb.dep_datetime > (CURDATE() - INTERVAL 1 DAY) and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime asc LIMIT 1000";
              } */ else if ($type == '4') {//Pending Payment Verification
                $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,
                    r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, 
                    r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date,
                    r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    WHERE r.payment_status IN (1,2) AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime";
            } else if ($type == '5') { //Pending Account Verification
                $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,
                    r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, 
                    r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date,
                    r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    WHERE r.payment_status = 3 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0'
                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime";
            } else if ($type == '6') { //Verification Done/Pending Paymnet
                $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,
                    r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, 
                    r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date,
                    r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    WHERE r.payment_status IN (3,4) AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0'
                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime";
            } else if ($type == '7') {//Payment Completed
                $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,
                    r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, 
                    r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date,
                    r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    WHERE r.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.dep_datetime between CURDATE() AND (CURDATE() + INTERVAL 7 DAY)
                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime";
            } else if ($type == '8') {
                $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid
                    FROM hotel_bookings `hb`
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                    and hb.status_auth_taxivaxi = 3 and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH) order by hb.dep_datetime limit 1000";
            } else if ($type == '9') {
                $query = "SELECT hb.*, hi.paid_by_taxivaxi,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid
                    FROM hotel_bookings `hb`
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1
                    and hb.status_auth_taxivaxi = 3 and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH) order by hb.dep_datetime limit 1000";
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
                        $sql2 = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid`, SUM(requested_amount) `total_amount_raised` FROM hotel_payment_requests WHERE booking_id='$booking_id'");
                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        if ($payment_details['amount_paid'])
                            $rlt['amount_paid'] = $payment_details['amount_paid'];
                        else
                            $rlt['amount_paid'] = 0;

                        if ($payment_details['total_amount_raised'])
                            $rlt['total_amount_raised'] = $payment_details['total_amount_raised'];
                        else
                            $rlt['total_amount_raised'] = 0;

                        if (!$rlt['request_type'])
                            $rlt['request_type'] = 'Not Urgent';

                        $sql2 = mysqli_query($this->db, "SELECT ta.username `requested_by`, pr.requested_date_of_payment,pr.requested_account_no, pr.payment_status FROM hotel_payment_requests `pr` inner join taxivaxi_admins `ta` on pr.request_taxivaxi_user_id = ta.id WHERE booking_id='$booking_id' order by pr.requested_at desc LIMIT 1");
                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $payment_status = $payment_details['payment_status'];
                        if ($payment_status == 1 OR $payment_status == 2)
                            $payment_status = 'Pending Approval';
                        elseif ($payment_status == 3 OR $payment_status == 4)
                            $payment_status = 'Approved Pending Payment';
                        elseif ($payment_status == 5)
                            $payment_status = 'Completed';
                        else
                            $payment_status = 'NA';

                        $rlt['last_payment_status'] = $payment_status;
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

    private function verifyPaymentRequests() {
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
                $query_paid2 = "UPDATE hotel_payment_requests SET payment_status = $status WHERE id=" . $id;
                mysqli_query($this->db, $query_paid2);

                mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','$action',NOW(),'','$auth_id')");
            }

            $success = array(
                'success' => "1",
                'message' => "Multiple Invoice Verified Successully",
                'error' => ''
            );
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
                $user = mysqli_fetch_array($sql);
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
        //$employee_id = $this->checkSpoc($token_id);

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
    


   
private function searchHotelBooking() {

    $token_id = $this->_request['access_token'];
    $spoc_id = $this->checkSpoc($token_id);

    $booking_id     = isset($this->_request['booking_id']) ? $this->_request['booking_id'] : '';
    $ass_code       = isset($this->_request['ass_code']) ? $this->_request['ass_code'] : '';
    $city           = isset($this->_request['city']) ? $this->_request['city'] : '';
    $assigned_hotel = isset($this->_request['assigned_hotel']) ? $this->_request['assigned_hotel'] : '';
    $date_type      = isset($this->_request['date_type']) ? $this->_request['date_type'] : '';
    $from_date      = isset($this->_request['from_date']) ? $this->_request['from_date'] : '';
    $to_date        = isset($this->_request['to_date']) ? $this->_request['to_date'] : '';
    $passenger_name = isset($this->_request['passenger_name']) ? $this->_request['passenger_name'] : '';

    $extra_where = "";

    if(!empty($booking_id)){
        $extra_where .= " AND (b.id = '$booking_id' OR b.reference_no = '$booking_id') ";
    }

    if(!empty($ass_code)){
        $extra_where .= " AND b.ass_code = '$ass_code' ";
    }

    if(!empty($city)){
        $extra_where .= " AND b.city LIKE '%$city%' ";
    }

    if(!empty($passenger_name)){
        $extra_where .= " AND b.passenger_details LIKE '%$passenger_name%' ";
    }

    if(!empty($assigned_hotel)){
        $extra_where .= " AND b.assigned_hotel LIKE '%$assigned_hotel%' ";
    }


        $date_type = strtolower(trim((string)$date_type));


        if ($date_type == 'booking_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.booking_date) BETWEEN '$from_date' AND '$to_date' ";
        }

        if ($date_type == 'assign_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' ";
        }

      
        if ($date_type == 'checkin_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.arrival_datetime) BETWEEN '$from_date' AND '$to_date' ";
        }

       
        if ($date_type == 'checkout_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.dep_datetime) BETWEEN '$from_date' AND '$to_date' ";
        }



    try {

        $sql = mysqli_query($this->db, "SELECT b.*, ta.username `created_by`, a.send_checkout_mail,
                rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2,
                rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,
                u.user_name, u.email `user_email`, u.user_contact,
                i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,
                i.paid_by_taxivaxi,i.sub_total,i.voucher,i.seller_voucher,
                i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.tax_on_room,i.total_ex_tax,
                i.service_tax,i.sbc,i.kkc,i.room_igst_rate, i.room_cgst_rate,
                i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst,
                i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher,
                i.vendor_bill_no, i.vendor_bill_date, i.sac_code,
                i.vendor_tax_amount, i.vendor_taxable_amount,
                i.vendor_non_taxable_amount, i.vendor_amount_paid_to,
                i.vendor_tax_paid_to, i.vendor_room_nights, i.vendor_tax_category,
                i.cancellation_charge, i.is_cancelled,
                i.created `invoice_created`,i.is_billed, i.bill_id,
                bills.bill_reference_no,bills.created_at `bill_created`,
                i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,
                i.commission_earned, h.beneficiary_name, h.beneficiary_account_no,
                h.bank_name, h.ifsc_code,ssi.sender_id `sms_sender_id`
                from hotel_bookings `b`
                left join hotels `h` on b.hotel_id = h.id
                left join users `u` on b.user_id = u.id
                left join hotel_invoice `i` on b.invoice_id = i.id
                left join room_types `rt` on b.room_type = rt.id
                left join room_types `rt2` on b.room_type_2 = rt2.id
                left join room_types `rt3` on b.assigned_room_type = rt3.name
                left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
                left join admins `a` on b.admin_id = a.id
                left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                left join bills on i.bill_id = bills.id
                where b.user_id = '$spoc_id'
                $extra_where");

        if (mysqli_num_rows($sql) > 0) {

            $final_result = array();

            while ($result = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $result['taxivaxi_contact'] = TAXIVAXI_HOTEL_NUMBER;
                $sms_sender_id = $result['sms_sender_id'];
                $hotel_id = $result['id'];

                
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

                /* ===== STATUS LOGIC ===== */

                $status_company = '';

                if ($result['status_spoc'] == '2') {
                    $status_company = 'Cancelled | SPOC';
                } elseif ($result['status_employee'] == '2') {
                    $status_company = 'Cancelled | Employee';
                } elseif ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                    $status_company = 'Pending | Approver';
                } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                    $status_company = 'Rejected | Approver';
                } else {
                    $status_company = 'Approved';
                }

                if ($result['status_spoc'] == '2')
                    $result['status'] = "Cancelled By SPOC";
                elseif ($result['status_employee'] == '2')
                    $result['status'] = "Cancelled By Employee";
                elseif ($result['status_spoc'] == '1' && $result['status_employee'] == '1') {

                    if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {

                        if (time() > strtotime($result['arrival_datetime']))
                            $result['status'] = "Pending";
                        else
                            $result['status'] = "Initiated";

                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {

                        $result['status'] = "Rejected By Approver";
                        $result['rejected_by'] = "Approver";

                    } elseif ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {

                        if ($result['status_auth_taxivaxi'] == '0')
                            $result['status'] = "Approved";

                        elseif ($result['status_auth_taxivaxi'] == '1') {

                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Accepted By Taxivaxi";

                            if($sms_sender_id == "COTRAV")
                                $result['status'] = "Accepted By Cotrav";
                        }

                        elseif ($result['status_auth_taxivaxi'] == '2') {

                            if($sms_sender_id == "TXIVXI"){
                                $result['status'] = "Rejected By Taxivaxi";
                                $result['rejected_by'] = "TaxiVaxi";
                            }

                            if($sms_sender_id == "COTRAV"){
                                $result['status'] = "Rejected By Cotrav";
                                $result['rejected_by'] = "Cotrav";
                            }
                        }

                        elseif ($result['status_auth_taxivaxi'] == '3')
                            $result['status'] = "Assigned";
                    }
                }

                $result['status_company'] = $status_company;

                /* ===== Bucket Price ===== */

                if ($result['no_of_seats'] == '1')
                    $result['bucket_price'] = $result['price_1'];

                if ($result['no_of_seats'] == '2')
                    $result['bucket_price'] = $result['price_2'];

                /* ===== PEOPLE ===== */

                $people = array();

                $sql2 = mysqli_query($this->db, "
                    SELECT p.people_name, p.people_email, p.people_cid,
                           p.people_contact, p.age, p.gender,
                           p.id_proof_type, p.id_proof_no,
                           pb.comment, pb.comment_date
                    FROM people p
                    LEFT JOIN people_hotel_bookings pb ON pb.people_id = p.id
                    WHERE pb.booking_id = '$hotel_id'
                ");

                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $rlt2['comment_date'] = date('d M Y | H:i', strtotime($rlt2['comment_date']));
                    $people[] = $rlt2;
                }

                $result['People'] = $people;

                $result['is_cancel_allowed'] = is_cancellation_allowed(
                    $result['arrival_datetime'],
                    $result['status_auth_taxivaxi']
                );

                $final_result[] = $result;
            }

            $response_result = array(
                'access_token' => $token_id,
                'Bookings' => $final_result
            );

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $response_result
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
    
    private function getauthorize($type,$token,$booking_id,$service){
        if($type == 'spoc'){
            $id = $this->checkSpoc($token);
            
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
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from hotel_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] == 1 || (int)$sql_rlt['status_auth2'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
            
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
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $raised_by = $booking_details['created_type'];
                    $raised_id = $booking_details['created_by'];
                    if($raised_by === 'Employee' || $raised_by === 'Employee (online)'){
                        $sql2 = mysqli_query($this->db, "select p.*,sga.id as auth_id from people `p` 
                        INNER join subgroups `sg` on p.subgroup_id = sg.id
                        INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                        where p.id = '$raised_id'");
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $auth_id = $rlt2['auth_id'];
                    }else{
                        $sql2 = mysqli_query($this->db, "select u.*,sga.id as auth_id from users `u`
                        INNER join subgroups `sg` on u.subgroup_id = sg.id
                        INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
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
               if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,'1','hotel@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver1_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }else{
                    //Email to Employee
                    foreach ($oes as $oe) 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = cthotelBookingApproved($booking_details, $booking_details['approver1_name'],$oes, 'oe', $oe["people_name"],$email_content_details);
                                $cc_addresses .= ",parmod.yadav@cotrav.co";
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                                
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
                        
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'8800471679','accepted_msg_to_taxivaxi_agents',$dynamicData);
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7979033267','accepted_msg_to_taxivaxi_agents',$dynamicData);
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",'7223003615','accepted_msg_to_taxivaxi_agents',$dynamicData);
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
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        
                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver1_name'],  'spoc',$booking_details['user_name'],$email_content_details);
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                //Email to Employees
                foreach ($oes as $oe) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver1_name'],  'oe', $oe["people_name"],$email_content_details);
                            
                            
                
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                }
                
                
                
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                
                
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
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
                        $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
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
                            $this->sendAsyncWhatsapp("sendCheerioWhatsTXIVXIappMessageWithoutHeader",$oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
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
    
    
    private function getTaxivaxiSupportNumbers($admin_id)
    {
        if($admin_id == '1')
            return TAXIVAXI_TCS_HOTEL_NUMBER;
        else
            return TAXIVAXI_HOTEL_NUMBER;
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

                    WHERE r.payment_status IN (3,4) and r.accept_request = 0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' AND r.is_request_bounce = 0
 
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

                    WHERE r.payment_status = 5 AND hb.is_prepaid_booking = '0' AND (hb.is_payment_complete = '1' OR hb.is_payment_complete = '0') AND r.is_request_bounce = 1

                    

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

                    WHERE r.payment_status IN (3,4) and r.accept_request = 1 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' AND r.is_request_bounce = 0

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

                    WHERE r.payment_status = 5 AND hb.is_prepaid_booking = '0' AND hb.is_payment_complete = '0' AND r.is_request_bounce = 0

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

                    WHERE hb.is_payment_complete = '1' AND hb.is_prepaid_booking = '0' AND r.is_request_bounce = 0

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
    
    private function getSpocHotelBookingReport()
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
            $query = "SELECT b.id,
					b.reference_no as booking_id,b.reason_booking,b.from_city,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,b.assessment_city,
					b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
					rt.name `room_type_name`, rt2.name `room_type_name2`,
					b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,g.zone_name,ga.name `approver2_name`,
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					left join room_types `rt2` on b.room_type_2 = rt2.id
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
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

    private function getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type, $sms_sender_id, $has_auth_level,$cotrav_service_email,$event)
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

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $emailSendDetails['is_email_send_to_spoc'] = $rlt['is_email_send_to_spoc'];
        $spoc_email = ($emailSendDetails['is_email_send_to_spoc'] == 1) ? $booking_details['email'] : '';
        if($booking_details['approver1_email']!=$booking_details['approver2_email'])
        $approver_emails = $booking_details['approver1_email']."," . $booking_details['approver2_email'];
        else
        $approver_emails = $booking_details['approver1_email'];
        
        $email_content_details = [];
        if ($sms_sender_id == 'COTRAV') {
            $email_content_details = $this->getEmailContentData($admin_id, $service_type);
        }
            // Get TO and CC
            if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;

                    }elseif($event=='Approved'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                        $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                        $emailSendDetails['cc_email'] = $cc;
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
                        $emailSendDetails['to'] = $booking_details['email'];
                        $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                        $emailSendDetails['cc_email'] = $cc;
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
    
    private function validateHotelAccountDetails()
    {

    $account_no = $this->_request['beneficiary_account_no'];
    $ifsc_code = $this->_request['ifsc_code'];

    if (empty($account_no)) {
        $success = array("success" => "0", "error" => "Account number should not empty.", "response" => null);
        $this->response($this->json($success), 200);
    }

    if (empty($ifsc_code)) {
        $success = array("success" => "0", "error" => "IFSC Code should not empty.", "response" => null);
        $this->response($this->json($success), 200);
    }

    $api_url = "https://api.attestr.com/api/v1/public/finanx/acc";
    $basic_token = "T1gwWGY2c3lJQTB2ekFrVmlELmE2ZTUwMjQ3ZmMwZWM1OWFjMmFkNDE1MDFjMWI4Y2FhOjU3NzMyN2VkOTAyYTE0MTcyMWZiMDQyZjVjYzQyNjFkOTU1NzA2N2RlZmQzZWMwMQ";

    $post_data = json_encode([
        "acc" => $account_no,
        "ifsc" => $ifsc_code,
        "fetchIfsc" => true
    ]);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Accept: application/json",
        "Authorization: Basic $basic_token"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);

    $api_response = curl_exec($ch);
    $curl_error   = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        $response = array(
            "success" => "0",
            "error"   => "API request failed: $curl_error",
            "validate_account_data" => null
        );
        $this->response($this->json($response), 200);
        return;
    }

    $validate_account_data = mysqli_real_escape_string($this->db, $api_response);

        $result = array(
            "access_token" => $token_id,
            "message"      => "Account details validated successfully",
            "validate_account_data" => json_decode($api_response, true)
        );
        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    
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

}

// Initiiate Library
$api = new API;
$api->processApi();
?>