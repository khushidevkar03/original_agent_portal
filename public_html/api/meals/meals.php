<?php
    ini_set('memory_limit', '-1');
    error_reporting(E_ERROR | E_PARSE);
    require_once('../tcpdf/tcpdf.php');
    include "../common.php";
    include "mail_templates.php";
    require_once("../db.php");
    include "../GCM.php";
	require_once("../Rest.inc.php");
// 	require_once('../phpMailer/class.phpmailer.php');
	
	define("BASE_URL_IMG","http://taxivaxi.in/business/images/");
	define("BASE_URL","http://corporate.taxivaxi.com/");
	
	
	define("TAXIVAXI_NUMBER", "9990045953");
	define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
	
	define("TV_SMS_API","http://corporate.taxivaxi.com/api/sendSMS");
	
	class API extends REST 
	{
	
		public $data = "";
				
		private $db = NULL;
	
		public function __construct(){
			parent::__construct();				// Init parent contructor
			$this->dbConnect();					// Initiate Database connection
		}
		
		public function __destruct() 
		{
			$this->dbClose();					// Initiate Database connection
   		}
		/*
		 *  Database connection 
		*/
		private function dbConnect(){
			$this->db = mysqli_connect(DB_SERVER,DB_USER,DB_PASSWORD);
			if($this->db)
				mysqli_select_db($this->db,DB);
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
		public function processApi(){
			$func = strtolower(trim(str_replace("/","",$_REQUEST['request'])));
			if((int)method_exists($this,$func) > 0)
				$this->$func();
			else
				$this->response('',404); // If the method not exist with in this class, response would be "Page not found".
		}


		function createVoucherHTML($rlt)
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
			$checkin_date = date('d-m-Y',strtotime($rlt['arrival_datetime']));
			$checkout_date = date('d-m-Y',strtotime($rlt['dep_datetime']));
			$assign_time = date('d-m-Y',strtotime($rlt['taxivaxi_assign_time']));
			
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
					<span style="font-size:10px">'.$assign_time.'</span>
				</td>
				<td colspan="2">
					<strong style="font-size: 16px">Hotel Confirmation Voucher</strong><br>
				</td>
			</tr>	
			<tr>
				<td>
					<span style="font-size: 10px">Taxivaxi Booking Id: '.$booking_ref_no.'</span><br>
				</td>
				<td>&nbsp;</td>
				<td style="width: 37%; text-align: right;">
					<img src="http://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>
					<span style="font-size: 12px">BAI INFOSOLUTIONS PVT LTD</span>
				</td><!-- LOGO -->
			</tr>
		</table><!-- End of TABLE 1 -->

		<table cellpadding="0" cellspacing="5" style="width: 620px">
			<tbody>
				<tr>
					<td colspan="3"><strong style="font-size: 13px">Dear '.$person_name.'</strong></td>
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
						<span>Your TaxiVaxi Booking ID is <b>'.$booking_ref_no.'</b></span><br>
						<span>Your Agent ID is <b>AGN5689</b></span><br>
						<span>Your Voucher ID(To be Used at the Hotel) is <b>'.$voucher_no.'</b></span><br><br>
					</td>
					<td width="10px">&nbsp;</td>
					<td width="180px" style="font-size: 10px;">
						<span>User Details</span><br>
						<span><b>Primary Guest :</b> '.$person_name.'</span><br>
						<!--<span><b>ID Proof :</b> XXXXX51654</span><br>-->
						<span><b>Email :</b> '.$person_email.'</span>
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
						<span>'.$hotel_name.'</span><br>
						<span style="margin: 0">'.$hotel_address.'</span><br>
						<!--<span style="margin: 0">Mall Road, Shimla</span><br>-->
						<br>
						<span style="margin: 0">Contact: '.$hotel_contact.'</span><br>
						<span style="margin: 0">E-Mail: '.$hotel_email.'</span>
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
									<td>'.$checkin_date.' <br>(12:00 PM)</td>
									<td>'.$checkout_date.' <br>(12:00 PM)</td>
									<td>'.$days.'</td>
									<td>'.$no_of_seats.'</td>
									
								</tr>
							</tbody>
							
						</table>
						<br>
						<span style="font-size: 12px;"><b>Room Category:</b> '.$room_type.'</span>							
					</td>
				</tr>		
				
			</tbody>
		</table><!-- End of TABLE 3 -->

		<table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
			<tbody>
				<tr>
					<td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Cancellation Policy</strong></td>
				</tr>
				<tr>
					<td>
						<hr style="border: 2px solid #3498DB;">
					</td>
				</tr>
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
					<td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">General Hotel Policy</strong></td>
				</tr>
				<tr>
					<td>
						<hr style="border: 2px solid #3498DB;">
					</td>
				</tr>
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
					<td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Terms & Conditions</strong></td>
				</tr>
				<tr>
					<td>
						<hr style="border: 2px solid #3498DB;">
					</td>
				</tr>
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
					<td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">TaxiVaxi Contact Information</strong></td>
				</tr>
				<tr>
					<td>
						<hr style="border: 2px solid #3498DB;">
					</td>
				</tr>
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
		
		public function createPDF($rlt,$html)
		{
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
			if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
				require_once(dirname(__FILE__).'/lang/eng.php');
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
			$output_path = substr($output_path,0,$pos+1);
			if($image_name)
				$img_name = $image_name . "." . $image_ext;
			else
				$img_name = time() . "." . $image_ext;
			$output_path = "/home2/taxvaxin/public_html/business/images/hotel_vouchers/";
			//$output_path = "C:\\xampp\\htdocs\\business.tv\\public_html\\sxlsx\\vouchers\\";
			$pdf->Output($output_path.$reference_no.'.pdf', 'F');

			//============================================================+
			// END OF FILE
			//============================================================+
			$pdf_url = BASE_URL_IMG."hotel_vouchers/".$reference_no.'.pdf';
			return $pdf_url;
		}
			//-------------------------------PROFILES------------------------------//

		public function createTestVoucher()
		{
			$html = $this->createVoucherHTML($rlt,$total);		
			$ticket_url = $this->createPDF($rlt,$html);	
			
			echo $ticket_url;
			
			/*echo $_SERVER['HTTP_USER_AGENT'];
			echo $_SERVER['REMOTE_ADDR'];*/
		}
		
		

	//----------------------------------Bookings-Company Admin------------------------------//

		private function getAllAdminMealBookings()
		{
			$token_id = $this->_request['access_token'];	
			$admin = $this->checkAdmin($token_id);
        	$admin_id = $admin['admin_id'];
			$type = $this->_request['type'];
			
			try
			{
				switch($type)
				{
					case '1':  //Active
					{
						$query = "SELECT b.*,c.name `city`,
						sg.subgroup_name
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.admin_id = '$admin_id' 
						AND b.delivery_date > DATE_SUB(NOW(), INTERVAL 1 DAY)
						AND b.status_spoc != 2 AND b.status_approver != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
						break;
					}
					case '2':  //Archived
					{
						$query = "SELECT b.*,c.name `city`,
						sg.subgroup_name
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.admin_id = '$admin_id' and b.is_invoice = 0
						AND b.delivery_date <= DATE_SUB(NOW(), INTERVAL 1 DAY)
						AND b.status_spoc != 2 AND b.status_approver != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
						break;
					}
					case '3':  //Cancelled
					{
						$query = "SELECT b.*,c.name `city`,
						sg.subgroup_name
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.admin_id = '$admin_id' and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2) 
						order by b.id desc";
						break;
					}
				}
				$current_time = time();
				$sql = mysqli_query($this->db,$query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$booking_id = $rlt['id'];
						$sql2 = mysqli_query($this->db, "SELECT * from meal_booking_contacts where booking_id = '$booking_id'");
						$contacts = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$contacts[] = $rlt2;
							}
						}
						$rlt['Contacts'] = $contacts;
						
						$sql2 = mysqli_query($this->db, "SELECT * from meal_booking_quant_time where booking_id = '$booking_id'");
						$meals = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$meals[] = $rlt2;
							}
						}
						$rlt['Meals'] = $meals;
						array_push($result, $rlt);
					}
					
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
	

//*********************************************************************************************************************//
													//SPOCS
		//**************************************************************************************************//


		//----------------------------------Spoc - Profile------------------------------//
	

		//Get All SPOC's Bookings with Details 
		private function getAllSpocMealBookings()
		{
			$token_id = $this->_request['access_token'];	
			$spoc_id = $this->checkEmployee($token_id);
			$type = $this->_request['type'];
			
			try
			{
				switch($type)
				{
					case '1':  //Active
					{
						$query = "SELECT b.*,c.name `city`,
						sg.subgroup_name
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.user_id = $spoc_id 
						AND b.delivery_date > DATE_SUB(NOW(), INTERVAL 1 DAY)
						AND b.status_spoc != 2 AND b.status_approver != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
						break;
					}
					case '2':  //Archived
					{
						$query = "SELECT b.*,c.name `city`,
						sg.subgroup_name
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.user_id = $spoc_id and b.is_invoice = 0
						AND b.delivery_date <= DATE_SUB(NOW(), INTERVAL 1 DAY)
						AND b.status_spoc != 2 AND b.status_approver != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
						break;
					}
					case '3':  //Cancelled
					{
						$query = "SELECT b.*,c.name `city`,
						sg.subgroup_name
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.user_id = $spoc_id and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2) 
						order by b.id desc";
						break;
					}
				}
				$current_time = time();
				$sql = mysqli_query($this->db,$query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$booking_id = $rlt['id'];
						$sql2 = mysqli_query($this->db, "SELECT * from meal_booking_contacts where booking_id = '$booking_id'");
						$contacts = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$contacts[] = $rlt2;
							}
						}
						$rlt['Contacts'] = $contacts;
						
						$sql2 = mysqli_query($this->db, "SELECT * from meal_booking_quant_time where booking_id = '$booking_id'");
						$meals = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$meals[] = $rlt2;
							}
						}
						$rlt['Meals'] = $meals;
						array_push($result, $rlt);
					}
					
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		
		//Add Meal Booking

		public function addMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$user_type = $this->_request['user_type'];
			//Spoc Id
			$spoc_id = 0;
			if($user_type == 'TaxiVaxi')
			{
				$spoc_id = $this->_request['spoc_id'];
			}
			else
				$spoc_id = $this->checkEmployee($token_id);
				
			$admin_id = intval($this->_request['admin_id']);
			$group_id = intval($this->_request['group_id']);
			$subgroup_id = intval($this->_request['subgroup_id']);
			$city_id = intval($this->_request['city_id']);
			$ass_code = $this->_request['ass_code'];
			$reason_booking = mysqli_escape_string($this->db,$this->_request['reason_booking']);
			$location_id = mysqli_escape_string($this->db,$this->_request['location_id']);
			$location_name = mysqli_escape_string($this->db,$this->_request['location_name']);
        	$location_address = mysqli_escape_string($this->db,$this->_request['location_address']);
        	$delivery_date =  date('Y-m-d',$this->_request['delivery_date']);;
        	
        	$contacts = $this->_request['contacts'];
        	$meals = $this->_request['meals'];
        	
        	
			$sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
			$rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
			$has_auth_level = $rlt_auth_check['has_auth_level'];
			$corporate_code = $rlt_auth_check['corporate_code'];
			$auth_accept_time = date('Y-m-d H:i:s',time());
			$status = 1;
			//$has_auth_level = '0';
			if($has_auth_level == '1'  && $user_type != 'TaxiVaxi')
			{
				$status_approver = '0';
				$auth_accept_time = date('Y-m-d H:i:s',"0000-00-00 00:00:00");
			}
			else
			{
				$status_approver = '1';
				$auth_accept_time = date('Y-m-d H:i:s',time());
				$status = 2;	
			}

        	$query = "INSERT into meal_bookings (admin_id, group_id, subgroup_id,
				user_id, city_id, delivery_date, location_id, location_name, location_address, assessment_code, reason_of_booking, status_approver, auth_accept_time, status) 
				VALUES 
				('$admin_id', '$group_id', '$subgroup_id','$spoc_id', '$city_id','$delivery_date', '$location_id', '$location_name', '$location_address', '$ass_code', '$reason_booking','$status_approver', '$auth_accept_time', $status)";
				
			  if (!mysqli_query($this->db,$query))
			  {
				  $response = array('success' => "0", 'error' => mysqli_error($this->db));
				  $this->response($this->json($response),200);
			  }

			  $booking_id = mysqli_insert_id($this->db);
			  $reference_no = "TV"."TADKA".$booking_id;
	          try
	          {
	                $query = "UPDATE meal_bookings set reference_no = '$reference_no' where id = '$booking_id'";
					mysqli_query($this->db, $query);
			  }
			  catch(Exception $e)
			  {
					$response = array('success' => "0", 'error' => $e->getMessage());
					$this->response($this->json($response),200);			
			  }
			  
			  //Insert Contact Details
			  foreach($contacts as $contact)
			  {
			  		$contact_name = $contact['contact_name'];
			  		$contact_no = $contact['contact_no'];
			  		$contact_email = $contact['contact_email'];
					//Insert into meal_booking_contacts
					$q = "INSERT into meal_booking_contacts (booking_id, contact_name, contact_no, contact_email) VALUES ('$booking_id', '$contact_name', '$contact_no', '$contact_email')";
					mysqli_query($this->db, $q);							
			  }
			  
			  //Insert Location
			  $q = "INSERT into meal_delivery_centres (admin_id, location_name, location_address) VALUES ('$admin_id', '$location_name', '$location_address')";
			  mysqli_query($this->db, $q);	
			  
			  $meal_details = "";
			  //Insert Meal Quantities and Delivery Time
			  foreach($meals as $meal)
			  {
			  	  $meal_type = $meal['meal_type'];
			  	  $quantity = $meal['quantity'];
			  	  $delivery_time = $meal['delivery_time'];
			  	  //Insert into meal_booking_quant_time
				  $q = "INSERT into meal_booking_quant_time (booking_id, meal_type, quantity, delivery_time) VALUES ('$booking_id', '$meal_type', '$quantity', '$delivery_time')";
				  mysqli_query($this->db, $q);
				  
				  $qt_id = mysqli_insert_id($this->db);
				  
				  mysqli_query($this->db, "UPDATE meal_booking_quant_time set vendor_booking_reference_no = concat('TVMV',$qt_id) WHERE id = $qt_id");
				  
				  $meal_details .= "$meal_type($quantity) - $delivery_time.\n";	
			  }
			  
				
				$sql = mysqli_query($this->db,"select b.*,c.name `city`, u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` from meal_bookings `b` 
				left join cities `c` on b.city_id = c.id
				left join users `u` on b.user_id = u.id
				left join `groups` `g` on b.group_id = g.id
				left join group_authenticater `ga` on ga.id = g.authenticater_id
				left join subgroups `sg` on b.subgroup_id = sg.id
				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				where b.id = '$booking_id'");
				
				$booking_details = array();
				if(mysqli_num_rows($sql) > 0)
				{
					$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				}
				else
				{
					$response = array('success' => "0", 'error' => "Booking Not Added");
					$this->response($this->json($response),200);
				}
				
				$booking_details['booking_id'] = $booking_details['reference_no'];
				$ref_no = $booking_details['reference_no'];
				
		        //Communication to Spoc
	            $mail_body = mealBookingCreatedToSPOC($booking_details,$oes);
				//sendEmail($booking_details['email'],"New Booking - $ref_no",$mail_body);
				
				$sms_nodes = array();
				//Email to Employee
				foreach($contacts as $contact)
				{
					$mail_body = mealBookingCreatedToEmployee($booking_details,$contact,$contact["contact_name"]);
					//sendEmail($oe['contact_email'],"New Booking - $ref_no",$mail_body);
					
					//sms to contacts
					$m= '';
					if($has_auth_level == '1')
						$m = "Dear ".$contact['contact_name'].",\n\nYour Meal Request is created and sent for approval.\n\nID: ".$booking_details['reference_no']."\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$location_address."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
					else
						$m = "Dear ".$contact['contact_name'].",\n\nYour Meal Request is created.\n\nID: ".$booking_details['reference_no']."\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$location_address."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
					
					$data['msg'] = $m;
					$data['contact_no'] = $contact['contact_no'];
					$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
				}
			
			
				//Communication to Approver 1 and Approver 2
				$mail_body = mealBookingCreatedToApprover($booking_details,$oes);
				sendEmail($booking_details['approver2_email'],"New Booking - $ref_no",$mail_body);
				
				$mail_body = mealBookingCreatedToApprover($booking_details,$oes);
				//sendEmail($booking_details['approver1_email'],"New Booking - $ref_no",$mail_body);

				//sms to approver 2
				$m = "Dear ".$booking_details['approver2_name'].",\n\nWe have got a meal request with id ".$booking_details['reference_no']." from ".$booking_details['user_name'].".\nWe request you to take appropriate action on the same.\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$addr."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
				$data['contact_no'] = $booking_details['approver2_contact'];
				$data['msg'] = $m;
				$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
				//sendESMS($booking_details['approver2_contact'], $m);
				
				
				//sms to spoc
				if($has_auth_level == '1')
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Meal Request is created and sent for approval.\n\nID: ".$booking_details['reference_no']."\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$location_address."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
				else
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Meal Request is created.\n\nID: ".$booking_details['reference_no']."\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$location_address."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
				
				$data['contact_no'] = $booking_details['user_contact'];
				$data['msg'] = $m;
				$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
				//*sendESMS($booking_details['user_contact'], $m);

				//var_dump($sms_nodes); die;
	            //Send SMS
	            //$this->sendMultipleRequestCurl($sms_nodes);
				
				if($has_auth_level != '1')
				{
					//sms to neeraj
					$m = "New Meal Request Generated.\n\nID: ".$booking_details['reference_no']."\n\nMeal Type: ".$booking_details['meal_type']."\nDelivery Time: ".$booking_details['time_of_delivery']."\nAddr: ".$addr."\nUnits: ".$booking_details['no_of_units']."\n\nTaxiVaxi";
					sendESMS('9881102875', $m);
				}
				$result = array('access_token' => $token_id,'Message'=>'Booking Added Successfully');
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
		}

		public function editMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];	
			$city_id = $this->_request['city_id'];
			$ass_code = $this->_request['ass_code'];	
			$location_name = mysqli_escape_string($this->db,$this->_request['location_name']);
        	$location_address = mysqli_escape_string($this->db,$this->_request['location_address']);
        	$reason_booking = mysqli_escape_string($this->db,$this->_request['reason_booking']);
        	$delivery_date = $this->_request['delivery_date'];
        	
        	$contacts = $this->_request['contacts'];
        	$meals = $this->_request['meals'];
        	
        	
        	$query = "UPDATE meal_bookings set city_id = '$city_id', delivery_date = '$delivery_date', location_name = '$location_name', location_address = '$location_address', assessment_code = '$ass_code', reason_of_booking = '$reason_booking' WHERE id = '$booking_id'";
			

        	
				
			  if (!mysqli_query($this->db,$query))
			  {
				  $response = array('success' => "0", 'error' => mysqli_error($this->db));
				  $this->response($this->json($response),200);
			  }

			  
			  //Insert Contact Details
			  foreach($contacts as $contact)
			  {
			  		$contact_name = $contact['contact_name'];
			  		$contact_no = $contact['contact_no'];
			  		$contact_email = $contact['contact_email'];
					//Insert into meal_booking_contacts
					$q = "UPDATE meal_booking_contacts set contact_name = '$contact_name', contact_no = '$contact_no', contact_email = '$contact_email' WHERE booking_id = '$booking_id'";
					mysqli_query($this->db, $q);							
			  }
			  
			  //Update Location
			  //$q = "UPDATE meal_delivery_centres SET city_id = '$city_id', location_name = '$location_name', location_address = '$location_address'";
			  //mysqli_query($this->db, $q);	
			  
			  $meal_details = "";
			  //Insert Meal Quantities and Delivery Time
			  foreach($meals as $meal)
			  {
			  	  $meal_type = $meal['meal_type'];
			  	  $quantity = $meal['quantity'];
			  	  $delivery_time = $meal['delivery_time'];
			  	  
			  	  if($quantity == 0)
			  	  {
				  		mysqli_query($this->db, "DELETE FROM meal_booking_quant_time where booking_id= '$booking_id' and meal_type= '$meal_type'");
				  		continue;
				  }
			  	  $company_price = 0;
			  	  $vendor_price = 0;
			  	  
			  	  //Get Company Meal Price and Vendor Meal Price
			  	  
			  	  $sql_cp = mysqli_query($this->db, "SELECT * from meal_rates where admin_id = (SELECT admin_id from meal_bookings where id= '$booking_id') and meal_type = '$meal_type' and category = 'Category 1' and city_id = '$city_id'");
			  	  
			  	  $sql_vp = mysqli_query($this->db, "SELECT * from meal_vendor_rates where admin_id = (SELECT vendor_id from meal_booking_quant_time where booking_id= '$booking_id' and meal_type= '$meal_type') and meal_type = '$meal_type' and category = 'Category 1' and city_id = '$city_id'");
			  	  
			  	  if(mysqli_num_rows($sql_cp) > 0)
			  	  {
				  		$rlt_cp = mysqli_fetch_array($sql_cp, MYSQLI_ASSOC);
				  		$company_price = $rlt_cp['price'] * $quantity;
				  }
				  
				  if(mysqli_num_rows($sql_vp) > 0)
			  	  {
				  		$rlt_vp = mysqli_fetch_array($sql_vp, MYSQLI_ASSOC);
				  		$vendor_price = $rlt_vp['price'] * $quantity;
				  }
				  			  	  
			  	  //Insert into meal_booking_quant_time
				  //$q = "UPDATE meal_booking_quant_time SET quantity = '$quantity' delivery_time = '$delivery_time' WHERE booking_id = '$booking_id' and meal_type = '$meal_type'";
				  $q = "INSERT INTO meal_booking_quant_time (booking_id, meal_type, quantity, delivery_time, company_price, vendor_price) VALUES ('$booking_id', '$meal_type', '$quantity', '$delivery_time', '$company_price', '$vendor_price') ON DUPLICATE KEY UPDATE quantity='$quantity', delivery_time = '$delivery_time', company_price = '$company_price', vendor_price = '$vendor_price';";
				  mysqli_query($this->db, $q);
				  
				  $qt_id = mysqli_insert_id($this->db);
				  
				  if($qt_id > 0)
				  	mysqli_query($this->db, "UPDATE meal_booking_quant_time set vendor_booking_reference_no = concat('TVMV'.$qt_id) where id = '$qt_id'");
				  
				  $meal_details .= "$meal_type($quantity) - $delivery_time.\n";	
			  }
			  
				
				$sql = mysqli_query($this->db,"select b.*,c.name `city`, u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` from meal_bookings `b` 
				left join cities `c` on b.city_id = c.id
				left join users `u` on b.user_id = u.id
				left join `groups` `g` on b.group_id = g.id
				left join group_authenticater `ga` on ga.id = g.authenticater_id
				left join subgroups `sg` on b.subgroup_id = sg.id
				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				where b.id = '$booking_id'");
				
				$booking_details = array();
				if(mysqli_num_rows($sql) > 0)
				{
					$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				}
				else
				{
					$response = array('success' => "0", 'error' => "Booking Not Added");
					$this->response($this->json($response),200);
				}
				
				$booking_details['booking_id'] = $booking_details['reference_no'];
				$ref_no = $booking_details['reference_no'];
				
		        //Communication to Spoc
	            $mail_body = mealBookingCreatedToSPOC($booking_details,$oes);
				//sendEmail($booking_details['email'],"New Booking - $ref_no",$mail_body);
				
				$sms_nodes = array();
				//Email to Employee
				foreach($contacts as $contact)
				{
					$mail_body = mealBookingCreatedToEmployee($booking_details,$contact,$contact["contact_name"]);
					//sendEmail($oe['contact_email'],"New Booking - $ref_no",$mail_body);
					
					//sms to contacts
					$m= '';
					if($has_auth_level == '1')
						$m = "Dear ".$contact['contact_name'].",\n\nYour Meal Request is created and sent for approval.\n\nID: ".$booking_details['reference_no']."\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$location_address."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
					else
						$m = "Dear ".$contact['contact_name'].",\n\nYour Meal Request is created.\n\nID: ".$booking_details['reference_no']."\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$location_address."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
					
					$data['msg'] = $m;
					$data['contact_no'] = $contact['contact_no'];
					$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
				}
			
			
				//Communication to Approver 1 and Approver 2
				$mail_body = mealBookingCreatedToApprover($booking_details,$oes);
				//sendEmail($booking_details['approver2_email'],"New Booking - $ref_no",$mail_body);
				
				$mail_body = mealBookingCreatedToApprover($booking_details,$oes);
				//sendEmail($booking_details['approver1_email'],"New Booking - $ref_no",$mail_body);

				//sms to approver 2
				$m = "Dear ".$booking_details['approver2_name'].",\n\nWe have got a meal request with id ".$booking_details['reference_no']." from ".$booking_details['user_name'].".\nWe request you to take appropriate action on the same.\nMeal Type: ".$booking_details['meal_type']."\nAddr: ".$addr."\nUnits: ".$booking_details['no_of_units']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
				$data['contact_no'] = $booking_details['approver2_contact'];
				$data['msg'] = $m;
				//$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
				//sendESMS($booking_details['approver2_contact'], $m);
				
				
				//sms to spoc
				if($has_auth_level == '1')
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Meal Request is created and sent for approval.\n\nID: ".$booking_details['reference_no']."\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$location_address."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
				else
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Meal Request is created.\n\nID: ".$booking_details['reference_no']."\nMeal Details: \n".$meal_details."\nDelivery Date: ".date('d M Y',strtotime($booking_details['delivery_date']))."\nAddr: ".$location_address."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
				
				$data['contact_no'] = $booking_details['user_contact'];
				$data['msg'] = $m;
				$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
				//*sendESMS($booking_details['user_contact'], $m);

				//var_dump($sms_nodes); die;
	            //Send SMS
	            //$this->sendMultipleRequestCurl($sms_nodes);
				
				if($has_auth_level != '1')
				{
					//sms to neeraj
					$m = "New Meal Request Generated.\n\nID: ".$booking_details['reference_no']."\n\nMeal Type: ".$booking_details['meal_type']."\nDelivery Time: ".$booking_details['time_of_delivery']."\nAddr: ".$addr."\nUnits: ".$booking_details['no_of_units']."\n\nTaxiVaxi";
					sendESMS('9881102875', $m);
				}
				$result = array('access_token' => $token_id,'Message'=>'Booking '.$booking_details['reference_no'].' Edited Successfully');
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
		}
		//----------------------------------People -Dashboard------------------------------//



		
		
		//*********************************************************************************************************************//
													//Group Auth (Level 2)
		//**************************************************************************************************//

		//Get All Authone's Bookings with Details   (Only Those Accepted by Level 1)
		private function getAllAuthtwoMealBookings()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);
			$type = $this->_request['type'];	
			try
			{
				switch($type)
				{
					case '1':  //Active
					{
						$query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from meal_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id')  
						AND b.arrival_datetime > DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
						break;
					}
					case '2':  //Archived
					{
						$query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from meal_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0
						AND b.arrival_datetime <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
						break;
					}
					case '3':  //Cancelled
					{
						$query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from meal_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) 
						order by b.id desc";
						break;
					}
				}
				
				$sql = mysqli_query($this->db, $query);
				$current_time = time();
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function getAllAuthoneMealBookings()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);
			$type = $this->_request['type'];	
			try
			{
				switch($type)
				{
					case '1':  //Active
					{
						$query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from meal_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.subgroup_id IN (SELECT id FROM subgroups WHERE authenticater_id =  '$auth_id')  
						AND b.arrival_datetime > DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
						break;
					}
					case '2':  //Archived
					{
						$query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from meal_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.subgroup_id IN (SELECT id FROM subgroups WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0
						AND b.arrival_datetime <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
						break;
					}
					case '3':  //Cancelled
					{
						$query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from meal_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.subgroup_id IN (SELECT id FROM subgroups WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) 
						order by b.id desc";
						break;
					}
				}
				
				$sql = mysqli_query($this->db, $query);
				$current_time = time();
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		
		private function rejectAuthtwoMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = '';
			if($this->_request['reason_cancel'])
				$reason = $this->_request['reason_cancel'];	
			
			try
			{
				$query = mysqli_query($this->db,"UPDATE meal_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
				if($query)
				{

					$sql = mysqli_query($this->db,"select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` 
					from meal_bookings `b` 
					left join room_types `rt` on b.room_type = rt.id
					left join users `u` on b.user_id = u.id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on ga.id = g.authenticater_id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					where b.id = '$booking_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					}
					else
					{
						$response = array('success' => "0", 'error' => "Booking Not Added");
						$this->response($this->json($response),200);
					}
							
					$booking_details['booking_id'] = $booking_details['reference_no'];
					$ref_no = $booking_details['reference_no'];

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.*
						from people_meal_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					
					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}
						
					//Email to spoc
					
					$mail_body = hotelBookingRejected($booking_details,$oes,'spoc');
					sendEmail( $booking_details['email'],"$ref_no - Booking Rejected By Approver",$mail_body);
					
					//Email to Employees
					foreach($oes as $oe)
					{
						$mail_body = hotelBookingRejected($booking_details,$oes,'oe',$oe["people_name"]);
						sendEmail( $oe['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body);
					}
					
					//SMS to Spoc
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Hotel Booking is rejected by your approver.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: ".$booking_details['arrival_datetime']."\nRoom Type: ".$booking_details['room_type_name']."\nRoom Occupancy: ".$booking_details['room_occupancy']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);					

					//SMS to Approver 1
					/*$m = "Dear ".$booking_details['approver2_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['approver2_contact'], $m);	*/

					$result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');					
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Reject!!');
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function rejectAuthoneMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = '';
			if($this->_request['reason_cancel'])
				$reason = $this->_request['reason_cancel'];	
			
			try
			{
				$query = mysqli_query($this->db,"UPDATE meal_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
				if($query)
				{

					$sql = mysqli_query($this->db,"select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` 
					from meal_bookings `b` 
					left join room_types `rt` on b.room_type = rt.id
					left join users `u` on b.user_id = u.id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on ga.id = g.authenticater_id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					where b.id = '$booking_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					}
					else
					{
						$response = array('success' => "0", 'error' => "Booking Not Added");
						$this->response($this->json($response),200);
					}
							
					$booking_details['booking_id'] = $booking_details['reference_no'];
					$ref_no = $booking_details['reference_no'];

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.*
						from people_meal_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					
					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}
						
					//Email to spoc
					
					$mail_body = hotelBookingRejected($booking_details,$oes,'spoc');
					sendEmail( $booking_details['email'],"$ref_no - Booking Rejected By Approver",$mail_body);
					
					//Email to Employees
					foreach($oes as $oe)
					{
						$mail_body = hotelBookingRejected($booking_details,$oes,'oe',$oe["people_name"]);
						sendEmail( $oe['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body);
					}
					
					//SMS to Spoc
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Hotel Booking is rejected by your approver.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: ".$booking_details['arrival_datetime']."\nRoom Type: ".$booking_details['room_type_name']."\nRoom Occupancy: ".$booking_details['room_occupancy']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);					

					//SMS to Approver 1
					/*$m = "Dear ".$booking_details['approver1_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['approver2_contact'], $m);	*/

					$result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');					
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Reject!!');
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function rejectSpocMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkEmployee($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE meal_bookings set status_spoc = '2', spoc_cancel_date=now(),status=3 where id = '$booking_id'");
				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT b.*,u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name from meal_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb);
					
					
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['reference_no'] = $resultb['reference_no'];

					$result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');					
					$success = array('success' => "1", "error" => "","response"=>$result);

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Cancel!!');
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		
		//*********************************************************************************************************************//
													//Taxivaxi Portal
		//**************************************************************************************************//

		

		//Get All Bookings with Details 
		

		private function getAllTaxivaxiMealBookings()
		{
			$token_id = $this->_request['access_token'];
			$type = $this->_request['type'];		
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			try
			{
				
				switch($type)
				{
					case '1':  //Active (Unassigned)
					{
						$query = "SELECT b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id
						where b.delivery_date > DATE_SUB(NOW(), INTERVAL 1 DAY) AND is_deleted = 0 
						AND b.status_spoc != 2 AND b.status_approver = 1 AND b.status_auth_taxivaxi NOT IN (2,3) ";
						break;
					}
					case '2': //Active (Assigned)
					{
						$query = "SELECT b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id 
						where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 1 DAY) < b.delivery_date 
						AND is_deleted = 0 ";
						break;
					}
					case '4':  //Archived Assigned
					{
						$query = "SELECT b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id 
						left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id
						where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 1 DAY) > b.delivery_date 
						AND is_deleted = 0 ";
						break;
					}
					case '3':  //Archived Unassigned
					{
						$query = "SELECT b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id 
						where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 1 DAY) > b.delivery_date 
						AND is_deleted = 0  ";
						break;
					}
					case '5': //Cancelled /Rejected
					{
						$query = "SELECT b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id 
						left join taxivaxi_admins `tb` ON b.assigned_by_agent_id = tb.id 
						left join taxivaxi_admins `tc` ON b.assigned_to_agent_id = tc.id
						where b.status_spoc = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2 ";
						break;
					}
					
				}

				// Get Operation Management Access Details
				$user_id = $this->_request['user_id'];
				$sql_get_access = mysqli_query($this->db, "SELECT admin_id from admin_oms where om_id = '$user_id' and service_type_id = 8");
				$rslt_access = "";
				while ($rlt = mysqli_fetch_array($sql_get_access, MYSQLI_ASSOC)) {
						//array_push($rslt_access, $rlt);
						$rslt_access = $rlt['admin_id'].",";
						
				}

				if(mysqli_num_rows($sql_get_access) > 0){
					$query.= " AND b.admin_id IN ('$rslt_access')";
				}

				if($type == '3' || $type == '4' || $type == '5'){
					$query.= " order by b.delivery_date desc";
				}
				elseif($type == '1'){
					$query.= "order by b.delivery_date asc";
				}
				else{
					$query.= " order by b.delivery_date asc";
				}
				// END Get Operation Management Access Details
				
				$sql = mysqli_query($this->db,$query);
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$booking_id = $rlt['id'];
						
						$sql2 = mysqli_query($this->db,"select * from meal_booking_contacts where booking_id = '$booking_id'");
						
						$contacts = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
							{
								$contacts[] = $rlt2;
							}
						}
						$rlt['Contacts'] = $contacts;
						
						$sql2 = mysqli_query($this->db,"select qt.*, v.name `vendor_name`,v.contact `vendor_contact` from meal_booking_quant_time `qt` left join meal_vendors `v` on qt.vendor_id = v.id where booking_id = '$booking_id'");
						
						$meals = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
							{
								$meals[] = $rlt2;
							}
						}
						$rlt['Meals'] = $meals;

						$sqlslslsl = "SELECT tbts.*,ta.username from meal_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.created desc LIMIT 1";
                    $sql3 = mysqli_query($this->db, $sqlslslsl);

                    if ($rlt3 = mysqli_fetch_array($sql3)) {
                        $taxivaxi_comment1 = "<strong>" . $rlt3['username'] . "</strong>" . " [" . date('d M Y', strtotime($rlt3['status_date'])) . "] : " . $rlt3['tracking_status'] . "<br>";

                        $taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to ". $rlt3['assign_to_name'] ." </strong>" ;
                    } else {
                        $taxivaxi_comment1 = "";
                        $taxivaxi_comment2 = "";
					}
					
					$rlt['taxi_booking_status'] = $taxivaxi_comment1;
					$rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;


						
						$result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function acceptTaxivaxiMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE meal_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='Accepted By TaxiVaxi' where id = '$booking_id'");
				if($query)
				{
					mysqli_query($this->db,"INSERT INTO meal_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");
					
					$result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');					
					$success = array('success' => "1", "error" => "","response"=>$result);

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Accept!!');
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function rejectTaxivaxiMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = $this->_request['reason_cancel'];
			$cancelled_by = $this->_request['cancelled_by'];
			$cancellation_rate = $this->_request['cancellation_rate'];
			$cancellation_charge = $this->_request['cancellation_charge'];
			$tax_rate =  $this->_request['tax_rate'];
			$tax =  $this->_request['tax'];
			$taxivaxi_charge =  $this->_request['taxivaxi_charge'];
			$taxivaxi_tax_rate =  $this->_request['taxivaxi_tax_rate'];
			$taxivaxi_tax_charge =  $this->_request['taxivaxi_tax_charge'];
			$sub_total = $this->_request['sub_total'];
			
			$img_string = $this->_request['img_string'];
			$img_ext = $this->_request['img_ext'];
			$img_name = $this->save_image($img_string,$img_ext,'cancel_request_proofs',$booking_id);
			$image_url = BASE_URL_IMG."cancel_request_proofs/".$img_name;
			if(!$cancelled_by)
				$cancelled_by = 'TaxiVaxi';
					
			try
			{
				if($cancelled_by)
				{
					switch($cancelled_by)
					{
						case 'Spoc':
						{
							$query = mysqli_query($this->db,"UPDATE meal_bookings set 
							status_spoc = '2' , spoc_cancel_date = now(), spoc_cancel_reason = '$reason',status='Cancelled By SPOC'
							where id = '$booking_id'");
							break;
						}
						case 'Approver 1':
						{
							$query = mysqli_query($this->db,"UPDATE meal_bookings set 
							status_auth1 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 1'
							where id = '$booking_id'");
							break;
						}
						case 'Approver 2':
						{
							$query = mysqli_query($this->db,"UPDATE meal_bookings set 
							status_auth2 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 2'
							where id = '$booking_id'");
							break;
						}
						case 'TaxiVaxi':
						{
							$query = mysqli_query($this->db,"UPDATE meal_bookings set status_auth_taxivaxi = '2' , taxivaxi_reject_time = now(), taxivaxi_comment = '$reason',status='Rejected By TaxiVaxi' where id = '$booking_id'");
							break;
						}
					}
				}
				
				if($query)
				{
					mysqli_query($this->db,"INSERT INTO meal_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");
					
					$sql = mysqli_query($this->db,"select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email` 
					from meal_bookings `b` 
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
					if(mysqli_num_rows($sql) > 0)
					{
						$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
						$is_assign = $booking_details['is_assign'];
						$admin_id = $booking_details['admin_id'];
						$is_invoice = $booking_details['is_invoice'];
						$invoice_id = $booking_details['invoice_id'];
						$checkin_date = date('d M Y',strtotime($booking_details['arrival_datetime']));
					}
					else
					{
						$response = array('success' => "0", 'error' => "Booking Not Rejected");
						$this->response($this->json($response),200);
					}
					if($is_assign == 0)
					{
						//SMS to SPOC
						$sms_spoc = "Dear ".$booking_details['user_name'].",\n\nYour Hotel Booking is rejected by TaxiVaxi.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: $checkin_date\nRoom Type: ".$booking_details['room_type_name']."\nRoom Occupancy: ".$booking_details['room_occupancy']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
						sendESMS($booking_details['user_contact'],$sms_spoc);
						//SMS to Employee
						/*$m = "Dear ".$booking_details['user_name'].",\n\nYour Hotel Booking is rejected by TaxiVaxi.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: $checkin_date\nRoom Type: ".$booking_details['room_type_name']."\nRoom Occupancy: ".$booking_details['room_occupancy']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
						//sendESMS($booking_details['people_contact'],$m);*/
					}
					/*else
					{*/
						if($admin_id == 1)  //If Client is TCS
						{
							if($is_invoice == 1)
							{
								if($sub_total)
									mysqli_query($this->db,"UPDATE meal_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='8' where id = '$invoice_id' ");
							}
						}
					//}
					$result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully','SMS SPOC' => $sms_spoc);					
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Reject!!');
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function assignMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);

			$booking_id = $this->_request['booking_id'];
			$taxivaxi_comment = $this->_request['taxivaxi_comment'];
			$meals = $this->_request['meals'];
			
			if(!$booking_id)
			{
				$response = array('success' => "0", 'error' => 'Booking ID Not Passed');
				$this->response($this->json($response),200);
			}
			try
			{
				$total = 0;
				$total_delivery_fee = 0;
				$total_vendor_price= 0;
				$total_quantity = 0;
				foreach($meals as $meal)
				{
					$meal_booking_price_id = $meal['id'];
					$category = $meal['category'];
					$company_price = $meal['company_price'];
					$vendor_price = $meal['vendor_price'];
					$delivery_fee = $meal['delivery_fee'];
					$quantity = $meal['quantity'];
					$vendor_id = $meal['vendor_id'];
					
					$total_quantity += $quantity;
					$total += $company_price;
					$total_vendor_price += $vendor_price;
					$total_delivery_fee += $delivery_fee;
					
					$query = "UPDATE meal_booking_quant_time set category = '$category', company_price = '$company_price', vendor_price = '$vendor_price', delivery_fee = '$delivery_fee', vendor_id = '$vendor_id' WHERE id = '$meal_booking_price_id'";
					
					mysqli_query($this->db,$query);
				}
				
				//Calculate Management Fee
				$taxivaxi_charge = $total_quantity * 10;
				
				$total_ex_tax = $total + $total_delivery_fee + $taxivaxi_charge;
				
				/*$taxivaxi_tax_rate = 14;
				$taxivaxi_sbc_rate = 0.5;
				$taxivaxi_kkc_rate = 0.5;*/
				$mgmt_fee_igst_rate = 18;
				$mgmt_fee_cgst_rate = 0;
				$mgmt_fee_sgst_rate = 0;
				$mgmt_fee_igst = 0;
				$mgmt_fee_cgst = 0;
				$mgmt_fee_sgst = 0;
				$taxivaxi_tax_rate = $mgmt_fee_igst_rate;
				$mgmt_fee_igst = ($taxivaxi_tax_rate * $total_ex_tax)/100;
				$taxivaxi_tax_charge = $mgmt_fee_igst;
				
				/*$taxivaxi_service_tax = ($taxivaxi_tax_rate * $total_ex_tax)/100;
				$taxivaxi_sbc = ($taxivaxi_sbc_rate * $total_ex_tax)/100;
				$taxivaxi_kkc = ($taxivaxi_kkc_rate * $total_ex_tax)/100;
				$taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_kkc + $taxivaxi_sbc;*/
				
				$sub_total = $total_ex_tax + $taxivaxi_charge + $taxivaxi_tax_charge;
				
				$invoice_id = 0;
				
				$sql = mysqli_query($this->db,"SELECT * from meal_invoice where booking_id = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$invoice_id = $rlt['id'];
					
					//Update invoice
					
					$query = "UPDATE meal_invoice set vendor_price = '$vendor_price', total = '$total', delivery_fee = '$total_delivery_fee', taxivaxi_charge = '$taxivaxi_charge', total_ex_tax = '$total_ex_tax', taxivaxi_tax_charge = '$taxivaxi_tax_charge', sub_total = '$sub_total' created_by = '$auth_id', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst' WHERE id = '$invoice_id'";
				}
				else
				{
					//Create Invoice
					$query = "INSERT INTO meal_invoice (booking_id, vendor_price, total, delivery_fee, taxivaxi_charge, total_ex_tax, taxivaxi_tax_rate, taxivaxi_tax_charge, sub_total, mgmt_fee_igst_rate, mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, mgmt_fee_sgst) VALUES ('$booking_id','$total_vendor_price','$total','$total_delivery_fee','$taxivaxi_charge','$total_ex_tax','$taxivaxi_tax_rate','$taxivaxi_tax_charge','$sub_total', '$mgmt_fee_igst_rate', '$mgmt_fee_cgst_rate', '$mgmt_fee_sgst_rate', '$mgmt_fee_igst', '$mgmt_fee_cgst', '$mgmt_fee_sgst')";
						
					mysqli_query($this->db,$query);
					
					$invoice_id = mysqli_insert_id($this->db);
				}
				
				
				if($invoice_id)
				{

					mysqli_query($this->db,"UPDATE meal_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Invoice Created', status_auth_taxivaxi = 3, taxivaxi_assign_time = now() where id = '$booking_id'");
					
					$sqlp = mysqli_query($this->db,"select * from meal_contacts where booking_id = '$booking_id'");
					
					/*if(mysqli_num_rows($sqlp) > 0)
					{
						$i=1;
						while($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC))
						{
							$people_id = $rltp['id'];
							$people_name = $rltp['people_name'];
							
							$msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nHotel: $assigned_hotel\nHotel Address: $assigned_hotel_address\nHotel Contact: $hotel_contact\nVoucher No.: $voucher_number\nRoom Type: $assigned_room_type\nCheck-In Date: $checkin_date\n\nIn case of any query, please call at ".TAXIVAXI_NUMBER.".\n\nRegards,\nTaxiVaxi";
							sendESMS($rltp['people_contact'],$msg);
						
							$oes[] = $rltp;
							$i++;
						}
					}
					else
					{
						$response = array('success' => "0", 'error' => "Passengers Not Found");
						$this->response($this->json($response),200);
					}
					//Email to spoc
					
					$mail_body = hotelBookingAssigned($booking_details,$oes,'spoc');
					sendEmail( $booking_details['user_email'],"Hotel Booking Confirmation - ".$booking_details['reference_no'],$mail_body);
					
					//Email to employee
					foreach($oes as $oe)
					{
						$mail_body = hotelBookingAssigned($booking_details, $oes, 'employee',$oe["people_name"]);
						sendEmail( $oe['people_email'],"Hotel Booking Confirmation - ".$booking_details['reference_no'],$mail_body);
					}*/
						
					$result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully','invoice_id' => $invoice_id);					
					$success = array('success' => "1", "error" => "","response"=>$result);

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Assign!!');
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function getAllMealInvoices()
		{
			$token_id = $this->_request['access_token'];
			$type = $this->_request['type'];
			$user_type = $this->_request['user_type'];
			switch($user_type)
			{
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
			try
			{
				if($type != '3') //This can be 3 or 7
				{
					$query  = "SELECT 
						b.*,bl.bill_reference_no,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
						u.user_cid, u.user_name, u.user_contact,
						a.corporate_code, a.corporate_name
						from meal_bookings `b`
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on g.authenticater_id = ga.id
						left join meal_invoice `i` on b.invoice_id = i.id
						left join bills `bl` on i.bill_id = bl.id
						left join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1 and i.status = '$type'";
				}
				else
				{
					$query = "SELECT 
						b.*,bl.bill_reference_no,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
						u.user_cid, u.user_name, u.user_contact,
						a.corporate_code, a.corporate_name
						from meal_bookings `b`
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on g.authenticater_id = ga.id
						left join meal_invoice `i` on b.invoice_id = i.id
						left join admins `a` on b.admin_id=a.id
						left join bills `bl` on i.bill_id = bl.id
						where b.is_invoice = 1 and (i.status =3 or i.status=7)";	
				}

				switch($user_type)
				{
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
				
				/*$response = array('success' => "0", 'error' => $query);
				$this->response($this->json($response),200);*/
				
				$sql = mysqli_query($this->db,$query);
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function viewMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			// $auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.*, c.name `city`,
					u.user_name, u.email `user_email`, u.user_contact,
					i.total, i.delivery_fee,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.vendor_price,i.sub_total,i.voucher
					from meal_bookings `b` 
					left join cities `c` on b.city_id = c.id
					left join users `u` on b.user_id = u.id
					left join meal_invoice `i` on b.invoice_id = i.id
					where  b.id = '$booking_id'");		
				
				//$sql = mysqli_query("CALL insert('$booking_id')");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					
					$meals = array();
					$sql2 = mysqli_query($this->db, "select qt.*, v.name `vendor_name`,v.contact `vendor_contact`, qt.vendor_price,
					mr.price `vendor_per_unit_price` 
					FROM meal_booking_quant_time `qt` 
					LEFT JOIN meal_vendors `v` on qt.vendor_id = v.id
					LEFT JOIN meal_vendor_rates `mr` on qt.meal_type = mr.meal_type and qt.vendor_id = mr.vendor_id
					 where booking_id = '$booking_id'");
					while ($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC)) 
					{
						$per_unit_price = $rlt2['vendor_per_unit_price'];
						$vendor_price = $rlt2['vendor_price'];
						$quantity = $rlt2['quantity'];
						$delivery_time = $rlt2['delivery_time'];
						$meal_type = $rlt2['meal_type'];
						$meal_type = str_ireplace(' ','_', $meal_type);
						$result["quantity_$meal_type"] = $quantity;
						$result["time_$meal_type"] = $delivery_time;
						
						if(!$vendor_price)
						{
							if($per_unit_price)
								$rlt2['vendor_price'] = $quantity * $per_unit_price;
							else
								$rlt2['vendor_price'] = "NA";
						}
						
						array_push($meals, $rlt2);
					}
					$result['Meals'] = $meals;
					
					$contacts = array();
					$sql2 = mysqli_query($this->db, "SELECT * from meal_booking_contacts where booking_id = '$booking_id'");
					while ($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC)) 
					{
						array_push($contacts, $rlt2);
					}
					$result['Contacts'] = $contacts;

					$result = array('access_token' => $token_id,'BookingDetail'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		/* Add Hotel Voucher */
		private function addMealVoucher()  
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkTaxivaxiAdmin($token_id);
			
			// Request Parameters 
			$invoice_id = $this->_request['invoice_id'];
			$voucher = $this->_request['voucher'];
			
			try
			{
				$query = "update meal_invoice set voucher = '$voucher' where id = '$invoice_id'";
				mysqli_query($this->db, $query);
				
				$result = array('invoice_id' => $invoice_id, 'image' => $voucher);
				$result = array('access_token' => $token_id,'invoice'=>$result);
				$success = array('success' => "1", 'message' => "Hotel Voucher Added Successfully!!!", 'error' => "","response"=>$result);
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function spocCommentMealInvoice()
		{
			$token_id = $this->_request['access_token'];
			$invoice_id = intval($this->_request['invoice_id']);
			$comment = $this->_request['comment'];
			$admin_id = $this->checkEmployee($token_id);
			$rejected_by = $this->_request['rejected_by'];

			$query = mysqli_query($this->db,"UPDATE meal_invoice SET previous_status=status, status=3, 
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', spoc_reject_time=now() WHERE id = $invoice_id");

			$success = array('success' => "1", "error" => "","response"=> "Success");
			$this->response($this->json($success), 200);
		}
		
		private function spocClearMealInvoice()
		{
			$token_id = $this->_request['access_token'];
			$invoice_id = intval($this->_request['invoice_id']);
			$admin_id = $this->checkEmployee($token_id);
			$accepted_by = $this->_request['accepted_by'];

			$sql = mysqli_query($this->db,"SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from meal_invoice `i` left join meal_bookings `b` on i.booking_id = b.id left join admins `a` on b.admin_id = a.id where i.id = '$invoice_id'");
			$has_billing_spoc_auth_level;
			$has_billing_admin_auth_level;
			if(mysqli_num_rows($sql) > 0)
			{
				$result_a = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];
				$has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];
			}

			if($has_billing_spoc_auth_level == '1' && $has_billing_admin_auth_level == '0') {
				$query = mysqli_query($this->db,"UPDATE meal_invoice SET previous_status=2, 
				status=6, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
			}
			else {
				$query = mysqli_query($this->db,"UPDATE meal_invoice SET previous_status=status, 
				status=2, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
			}

			$success = array('success' => "1", "error" => "","response"=> "Success");
			$this->response($this->json($success), 200) ;
		}
		
		private function getAllVendors()
		{
			$token_id = $this->_request['access_token'];
			//$admin_id = $this->checkTaxivaxiAdmin($token_id);
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT * FROM meal_vendors");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$vendor_id = $rlt['id'];
						$sql2 = mysqli_query($this->db,"SELECT * from meal_vendor_contacts where vendor_id = '$vendor_id'");
						$contacts = array();
						while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
						{
							$contacts[] = $rlt2;
						}
						$rlt['Contacts'] = $contacts;
						
						$sql2 = mysqli_query($this->db,"SELECT sum(vendor_price + delivery_fee) `total_vendor_amount` from meal_booking_quant_time where vendor_id = '$vendor_id' and created > '2018-01-23'");
						$rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
						
						$rlt['total_vendor_amount'] = $rlt2['total_vendor_amount'];
						
						$sql2 = mysqli_query($this->db,"SELECT sum(payment_amount) `amount_paid` from meal_vendor_payments where vendor_id = '$vendor_id' and payment_date > '2018-03-01'");
						$rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
						
						$rlt['amount_paid'] = $rlt2['amount_paid'];
						
						$rlt['amount_due'] = (float)$rlt['total_vendor_amount'] - (float)$rlt2['amount_paid'];
						
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Vendors'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function getVendorDetails()
		{
			$token_id = $this->_request['access_token'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);
			
			$vendor_id = $this->_request['vendor_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT * FROM meal_vendors where id = '$vendor_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$vendor_id = $rlt['id'];
					$sql2 = mysqli_query($this->db,"SELECT * from meal_vendor_contacts where vendor_id = '$vendor_id'");
					$contacts = array();
					while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
					{
						$contacts[] = $rlt2;
					}
					$rlt['Contacts'] = $contacts;
					
					$sql2 = mysqli_query($this->db,"SELECT * from meal_vendor_payments where vendor_id = '$vendor_id'");
					$payments = array();
					while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
					{
						$payments[] = $rlt2;
					}
					$rlt['Payments'] = $payments;
						
					$result = array('access_token' => $token_id,'Vendor'=>$rlt);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function addVendor()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			
			$operator_details = $this->_request['operator_details'];
			
			$contacts = $operator_details['contacts'];
			
			try
			{
				$query = "INSERT INTO meal_vendors (name, email, contact, address,website,beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,is_service_tax_applicable,gst_id) VALUES ('".$operator_details['name']."','".$operator_details['email']."','".$operator_details['contact']."','".$operator_details['address']."','".$operator_details['website']."','".$operator_details['beneficiary_name']."','".$operator_details['beneficiary_account_no']."','".$operator_details['bank_name']."','".$operator_details['ifsc_code']."','".$operator_details['is_service_tax_applicable']."','".$operator_details['gst_id']."')";
				
					
				mysqli_query($this->db, $query);
				
			
				if(!mysqli_error($this->db))
				{
					$vendor_id = mysqli_insert_id($this->db);
					
					for($i=0; $i < count($contacts); $i++)
					{
						if($contacts[$i]['name'] && $contacts[$i]['phone'])
						{
							$query = "INSERT INTO meal_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id','".$contacts[$i]['name']."','".$contacts[$i]['email']."','".$contacts[$i]['phone']."')";
							mysqli_query($this->db, $query);
						}
						
					}	
						
					$result = array('access_token' => $token_id,'message' => 'Vendor Added Successfully!','Vendor'=>$operator_details);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function editVendor()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			
			$vendor_id = $this->_request['vendor_id'];
			$vendor_details = $this->_request['vendor_details'];
			
			$contacts = $vendor_details['contacts'];
			
			try
			{
				
				$query = "UPDATE meal_vendors set name = '".$vendor_details['vendor_name']."', email = '".$vendor_details['vendor_email']."', contact = '".$vendor_details['vendor_contact']."',address = '".$vendor_details['vendor_address']."',website = '".$vendor_details['website']."',beneficiary_name = '".$vendor_details['beneficiary_name']."',beneficiary_account_no = '".$vendor_details['beneficiary_account_no']."',bank_name = '".$vendor_details['bank_name']."',ifsc_code = '".$vendor_details['ifsc_code']."',is_service_tax_applicable = '".$vendor_details['is_service_tax_applicable']."',gst_id = '".$vendor_details['gst_id']."',modified = now() where id = '$vendor_id'";
				
					
				mysqli_query($this->db, $query);
				
				
				
				if(!mysqli_error($this->db))
				{
					
					foreach($contacts as $contact)
					{
						if($contact['name'] && $contact['phone'])
						{
							$name = $contact['name'];
							$email = $contact['email'];
							$phone = $contact['phone'];
							
							$query = "INSERT INTO meal_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id', '$name', '$email', '$phone') ON DUPLICATE KEY UPDATE name='$name';";
							mysqli_query($this->db, $query);
						}
						
					}	
						
					$result = array('access_token' => $token_id,'message' => 'Vendor Edited Successfully!!!','Vendor'=>$vendor_details);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getAllVendorRates()
		{
			$token_id = $this->_request['access_token'];
			$user = $this->_request['user'];
			$is_download = $this->_request['is_download'];
			
			try
			{
				if($user == 'Vendor')
				{
					
				}
				elseif($user == 'Taxivaxi')
				{
					$admin_id = '';
					$sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, mv.name `vendor_name` FROM meal_vendor_rates `r` left join cities `c` on r.city_id=c.id left join meal_vendors `mv` on r.vendor_id = mv.id order by mv.id");
				}

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt2['Vendor Id'] = $rlt['vendor_id'];
						$rlt2['Vendor Name'] = $rlt['vendor_name'];
						$rlt2['City Id'] = $rlt['city_id'];
						$rlt2['City Name'] = $rlt['city_name'];
						$rlt2['Meal Type'] = $rlt['meal_type'];
						$rlt2['Price'] = $rlt['price'];
						
						if($is_download == '1')
							array_push($result, $rlt2);
						else
							array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Rates'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getVendorRateDetails()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$rate_id = $this->_request['rate_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from meal_vendor_rates where id = '$rate_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'Rate'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getVendorCompanyRate()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$admin_id = $this->_request['admin_id'];
			$vendor_id = $this->_request['vendor_id'];
			$city_id = $this->_request['city_id'];
			$meal_type = $this->_request['meal_type'];
			$category = $this->_request['category'];
			$quantity = $this->_request['quantity'];
			
			
			try
			{
				$vendor_price = 0;
				$company_price = 0;
				
				$sql = mysqli_query($this->db, "SELECT * FROM meal_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and meal_type = '$meal_type' and category = '$category' LIMIT 1");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$vendor_price = $rlt['price'];
					$vendor_price *= $quantity;
				} 
				$sql = mysqli_query($this->db, "SELECT * FROM meal_rates WHERE admin_id = '$admin_id' and city_id = '$city_id' and meal_type = '$meal_type' and category = '$category' LIMIT 1");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$company_price = $rlt['price'];
					$company_price *= $quantity;
				} 
				
				$result = array('access_token' => $token_id,'VendorPrice' => $vendor_price, 'CompanyPrice' => $company_price);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function addVendorRate()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$vendor_id = $this->_request['vendor_id'];
			$city_id = $this->_request['city_id'];
			$meal_type = $this->_request['meal_type'];
			$category = $this->_request['category'];
			$price = $this->_request['price'];
			
			try
			{
				
				$sql = mysqli_query($this->db, "SELECT * FROM meal_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and meal_type = '$meal_type' and category = '$category'");
	
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'Price already exist for the selected vendor,city and meal type');
					$this->response($this->json($response),200);
					
				} 
				else
				{
					mysqli_query($this->db,"INSERT INTO meal_vendor_rates (vendor_id,city_id,meal_type,category,price) VALUES ('$vendor_id','$city_id','$meal_type','$category','$price')");
					
					/*if($meal_type == 'Morning Tea')
					{
						mysqli_query($this->db,"INSERT INTO meal_vendor_rates (vendor_id,city_id,meal_type,category,price) VALUES ('$vendor_id','$city_id','Evening Tea','$category','$price')");
					}
					elseif($meal_type == 'Evening Tea')
					{
						mysqli_query($this->db,"INSERT INTO meal_vendor_rates (vendor_id,city_id,meal_type,category,price) VALUES ('$vendor_id','$city_id','Morning Tea','$category','$price')");
					}*/
					if(!mysqli_error($this->db))
					{
						$result = array('access_token' => $token_id,'message' => "Price Added for $meal_type Successfully!!!");
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					}
					else
					{
						$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					}
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function editVendorRate()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$rate_id = $this->_request['rate_id'];
			$vendor_id = $this->_request['vendor_id'];
			$city_id = $this->_request['city_id'];
			$meal_type = $this->_request['meal_type'];
			$category = $this->_request['category'];
			$price = $this->_request['price'];
			
			try
			{
				
				$sql = mysqli_query($this->db, "SELECT * FROM meal_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and meal_type = '$meal_type' and category = '$category' and id != '$rate_id'");
	
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'Rate already exist for the selected vendor,city,category and meal type');
					$this->response($this->json($response),200);
					
				} 
				else
				{
					mysqli_query($this->db,"UPDATE meal_vendor_rates set vendor_id = '$vendor_id', city_id = '$city_id' ,meal_type = '$meal_type',price = '$price',category = '$category' WHERE id = '$rate_id'");
					
					if(!mysqli_error($this->db))
					{
						$result = array('access_token' => $token_id,'message' => "Rate Edited for $meal_type ($category) Successfully!!!");
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					}
					else
					{
						$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					}
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getCompanyRateDetails()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$rate_id = $this->_request['rate_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from meal_rates where id = '$rate_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'Rate'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function addCompanyRate()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$admin_id = $this->_request['admin_id'];
			$city_id = $this->_request['city_id'];
			$meal_type = $this->_request['meal_type'];
			$category = $this->_request['category'];
			$price = $this->_request['price'];
			
			try
			{
				
				$sql = mysqli_query($this->db, "SELECT * FROM meal_rates WHERE admin_id = '$admin_id' and city_id = '$city_id' and meal _type = '$meal_type' and category = '$category'");
	
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'Rate already exist for the selected company,city, category and meal type');
					$this->response($this->json($response),200);
					
				} 
				else
				{
					mysqli_query($this->db,"INSERT INTO meal_rates (admin_id,city_id,meal_type,category,price) VALUES ('$admin_id','$city_id','$meal_type','$category','$price')");
					
					if(!mysqli_error($this->db))
					{
						$result = array('access_token' => $token_id,'message' => "Rate Added for $meal_type ($category) Successfully!!!");
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					}
					else
					{
						$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					}
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function editCompanyRate()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$rate_id = $this->_request['rate_id'];
			$admin_id = $this->_request['admin_id'];
			$city_id = $this->_request['city_id'];
			$meal_type = $this->_request['meal_type'];
			$category = $this->_request['category'];
			$price = $this->_request['price'];
			
			try
			{
				
				$sql = mysqli_query($this->db, "SELECT * FROM meal_rates WHERE admin_id = '$admin_id' and city_id = '$city_id' and meal_type = '$meal_type' and category = '$category' and id != '$rate_id'");
	
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'Rate already exist for the selected company, city, category and meal type', 'id' => $admin_id);
					$this->response($this->json($response),200);
					
				} 
				else
				{
					mysqli_query($this->db,"UPDATE meal_rates set admin_id = '$admin_id', city_id = '$city_id' ,meal_type = '$meal_type',category = '$category',price = '$price' WHERE id = '$rate_id'");
					
					if(!mysqli_error($this->db))
					{
						$result = array('access_token' => $token_id,'message' => "Rate Edited for $meal_type ($category) Successfully!!!");
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					}
					else
					{
						$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					}
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function deleteVendorRate()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$rate_id = $this->_request['rate_id'];
			
			try
			{
				
				$sql = mysqli_query($this->db, "SELECT * FROM meal_bookings WHERE vendor_rate_id = '$rate_id'");
	
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'Rate cannot be deleted as there is some booking associated with it. Please ask administrator for help!');
					$this->response($this->json($response),200);
					
				} 
				else
				{
					mysqli_query($this->db,"DELETE from meal_vendor_rates where id = '$rate_id'");
					
					if(!mysqli_error($this->db))
					{
						$result = array('access_token' => $token_id,'message' => "Rate Deleted Successfully!!!");
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					}
					else
					{
						$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					}
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function deleteCompanyRate()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$rate_id = $this->_request['rate_id'];
			
			try
			{
				
				$sql = mysqli_query($this->db, "SELECT * FROM meal_bookings WHERE company_rate_id = '$rate_id'");
	
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'Rate cannot be deleted as there is some booking associated with it. Please ask administrator for help!');
					$this->response($this->json($response),200);
					
				} 
				else
				{
					mysqli_query($this->db,"DELETE from meal_rates where id = '$rate_id'");
					
					if(!mysqli_error($this->db))
					{
						$result = array('access_token' => $token_id,'message' => "Rate Deleted Successfully!!!");
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					}
					else
					{
						$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					}
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function deleteBooking()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			
			try
			{
				
				$sql = mysqli_query($this->db, "UPDATE meal_bookings set is_deleted = 1 WHERE id = '$booking_id'");
	
				if(!mysqli_error($this->db))
				{
					$result = array('access_token' => $token_id,'message' => "Booking Deleted Successfully: $booking_id");
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
				
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getAllRates()
		{
			$token_id = $this->_request['access_token'];
			$user = $this->_request['user'];
			$is_download = $this->_request['is_download'];
			 
			try
			{
				if($user == 'Admin') // If User is Company Admin
				{
					$admin = $this->checkAdmin($token_id);
					$admin_id = $admin['admin_id'];
					$sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, a.corporate_name FROM meal_rates `r` left join cities `c` on r.city_id=c.id left join admins `a` on r.admin_id = a.id WHERE r.admin_id='$admin_id' ");
				}
				elseif($user == 'Taxivaxi') //If User is TaxiVaxi Admin
				{
					$admin_id = '';
					$sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, a.corporate_name FROM meal_rates `r` left join cities `c` on r.city_id=c.id left join admins `a` on r.admin_id = a.id");
				}

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt2['Company Name'] = $rlt['corporate_name'];
						$rlt2['City Id'] = $rlt['city_id'];
						$rlt2['City Name'] = $rlt['city_name'];
						$rlt2['Meal Type'] = $rlt['meal_type'];
						$rlt2['Category'] = $rlt['category'];
						$rlt2['Price'] = $rlt['night_rate'];
						
						if($is_download == '1')
							array_push($result, $rlt2);
						else
							array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Rates'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		
		private function initiatePaymentRequest()
		{
			$token_id                  = $this->_request['access_token'];
			$auth_id                   = $this->checkTaxivaxiAdmin($token_id);

			$vendor_booking_id         = $this->_request['vendor_booking_id'];
			$booking_refno             = $this->_request['booking_refno'];
			$taxivaxi_user_id          = $this->_request['taxivaxi_user_id'];
			$taxivaxi_username         = $this->_request['taxivaxi_username'];
			$requested_date_of_payment = $this->_request['requested_date_of_payment'];
			$requested_amount          = $this->_request['requested_amount'];
			$requested_account_no      = mysqli_escape_string($this->db,$this->_request['requested_account_no']);
			$request_comment           = mysqli_escape_string($this->db,$this->_request['request_comment']);

			if(!$vendor_booking_id){
				$response = array('success'=> "0",'error'  => 'Booking ID Not Passed');
				$this->response($this->json($response),200);
			}
			try
			{
				//Insert
				mysqli_query($this->db, "INSERT INTO meal_payment_requests(request_taxivaxi_user_id, vendor_booking_id, requested_date_of_payment, requested_amount, requested_account_no, 	request_comment)
					VALUES ('$auth_id', '$vendor_booking_id','$requested_date_of_payment','$requested_amount','$requested_account_no','$request_comment')");
				$p_r_id = (string)mysqli_insert_id($this->db);

				$sql             = mysqli_query($this->db,"SELECT b.*, hi.taxable_amount `vendor_taxbale_amount`, hi.tax `vendor_tax_amount`, hi.sub_total `client_total`, hi.paid_by_taxivaxi from meal_bookings `b` left join meal_invoice `hi` on hi.booking_id=b.id where b.id='$vendor_booking_id' ");
				$booking_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$reference_no    = $booking_details['reference_no'];
				$city            = $booking_details['city'];

				$sql             = mysqli_query($this->db,"SELECT * from meal_payment_requests where vendor_booking_id = '$vendor_booking_id' and responded_at IS NOT NULL ");
				$payment_records = array();
				if(mysqli_num_rows($sql) > 0){
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
						$payment_records[] = $rlt;
					}
				}

				$sql = mysqli_query($this->db,"SELECT h.*, t.username from meal_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$p_r_id' ");
				$current_payment_record = mysqli_fetch_array($sql,MYSQLI_ASSOC);

				//$mail_body  = paymentRequest($booking_details, $payment_records, $current_payment_record);
				//sendEmail("neeraj.tayal@taxivaxi.com","Payment Request | $hotel_name | $city | $reference_no",$mail_body, ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);

				$result                 = array('booking_id'     => $booking_id,'message'        => 'Payment request initiated Successfully','booking_details'=> $booking_details,'payment_records'=> $payment_records);
				$success = array('success' => "1","error"   => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function processPaymentRequest()
		{
			$token_id         = $this->_request['access_token'];
			$auth_id          = $this->checkTaxivaxiAdmin($token_id);

			$vendor_booking_id       = $this->_request['vendor_booking_id'];
			$payment_req_id   = $this->_request['payment_req_id'];
			$amount_paid      = $this->_request['amount_paid'];
			$payment_date     = $this->_request['payment_date'];
			$response_comment = $this->_request['response_comment'];
			$comment_count    = $this->_request['comment_count'];
			$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];

			if(!$payment_req_id){
				$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
				$this->response($this->json($response),200);
			}
			try
			{
				// Update
				if($response_comment)
				{
					if($comment_count == '1')
					$query = "UPDATE meal_payment_requests set response_comment = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
					else
					if($comment_count == '2')
					$query = "UPDATE meal_payment_requests set response_comment_2 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
					else
					if($comment_count == '3')
					$query = "UPDATE meal_payment_requests set response_comment_3 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
					else
					if($comment_count == '4')
					$query = "UPDATE meal_payment_requests set response_comment_4 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
					else
					if($comment_count == '5')
					$query = "UPDATE meal_payment_requests set response_comment_5 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				}
				else
				$query           = "UPDATE meal_payment_requests set response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				mysqli_query($this->db, $query);

				$sql             = mysqli_query($this->db,"SELECT SUM(amount_paid) `amount_paid` FROM meal_payment_requests WHERE booking_id='$booking_id'");
				$payment_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);

				if(floatval($payment_details['amount_paid']) >= floatval($paid_by_taxivaxi))
				{
					$query = "UPDATE meal_booking_quant_time set is_payment_complete = 1 WHERE id='$vendor_booking_id'";
					mysqli_query($this->db, $query);
				}

				$result = array('booking_id'=> $booking_id,'message'   => 'Payment request updated Successfully');
				$success = array('success' => "1","error"   => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function deletePaymentRequest()
		{
			$token_id       = $this->_request['access_token'];
			$auth_id        = $this->checkTaxivaxiAdmin($token_id);

			$payment_req_id = $this->_request['payment_req_id'];

			if(!$payment_req_id){
				$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
				$this->response($this->json($response),200);
			}
			try
			{
				mysqli_query($this->db,"DELETE from meal_payment_requests where id = '$payment_req_id'");

				$result = array('message'=> 'Request Deleted Successfully');
				$success = array('success' => "1","error"   => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function addResponseCommentPaymentRequest()
		{
			$token_id         = $this->_request['access_token'];
			$auth_id          = $this->checkTaxivaxiAdmin($token_id);

			$payment_req_id   = $this->_request['payment_req_id'];
			$response_comment = $this->_request['response_comment'];
			$comment_count    = $this->_request['comment_count'];

			if(!$payment_req_id){
				$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
				$this->response($this->json($response),200);
			}
			try
			{
				// Update
				if($comment_count == '1')
				$query = "UPDATE meal_payment_requests set response_comment = '$response_comment' where id = '$payment_req_id'";
				else
				if($comment_count == '2')
				$query = "UPDATE meal_payment_requests set response_comment_2 = '$response_comment' where id = '$payment_req_id'";
				else
				if($comment_count == '3')
				$query = "UPDATE meal_payment_requests set response_comment_3 = '$response_comment' where id = '$payment_req_id'";
				else
				if($comment_count == '4')
				$query = "UPDATE meal_payment_requests set response_comment_4 = '$response_comment' where id = '$payment_req_id'";
				else
				if($comment_count == '5')
				$query = "UPDATE meal_payment_requests set response_comment_5 = '$response_comment' where id = '$payment_req_id'";
				mysqli_query($this->db, $query);

				$result= array('response_comment'=> $response_comment,'message'         => 'Payment request updated Successfully');
				$success = array('success' => "1","error"   => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function reminderPaymentRequest()
		{
			$token_id       = $this->_request['access_token'];
			// $auth_id = $this->checkTaxivaxiAdmin($token_id);

			$payment_req_id = $this->_request['payment_req_id'];
			$booking_id     = $this->_request['booking_id'];

			if(!$payment_req_id){
				$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
				$this->response($this->json($response),200);
			}
			try
			{
				$sql             = mysqli_query($this->db,"SELECT b.*, i.total_ex_tax `client_total`, i.paid_by_taxivaxi, rt3.price_1 from meal_bookings `b` left join meal_invoice `i` on i.booking_id=b.id where b.id='$booking_id' ");
				$booking_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$reference_no    = $booking_details['reference_no'];
				$hotel_name      = $booking_details['assigned_hotel'];
				$city            = $booking_details['city'];

				$sql             = mysqli_query($this->db,"SELECT * from meal_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");
				$payment_records = array();
				if(mysqli_num_rows($sql) > 0){
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
						$payment_records[] = $rlt;
					}
				}

				$sql                    = mysqli_query($this->db,"SELECT h.*, t.username from meal_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$payment_req_id' ");
				$current_payment_record = mysqli_fetch_array($sql,MYSQLI_ASSOC);

				$mail_body              = paymentRequest($booking_details, $payment_records, $current_payment_record);
				sendEmail("neeraj.tayal@taxivaxi.com","Payment Request Reminder | $hotel_name | $city | $reference_no",$mail_body,'TaxiVaxi Corporate<corporate@taxivaxi.com>', ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);

				$result                 = array('booking_id'     => $booking_id,'message'        => 'Payment request initiated Successfully','booking_details'=> $booking_details,'payment_records'=> $payment_records);
				$success = array('success' => "1","error"   => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function bookingPaymentRequests()
		{
			$token_id   = $this->_request['access_token'];
			$auth_id    = $this->checkTaxivaxiAdmin($token_id);
			$vendor_booking_id = $this->_request['vendor_booking_id'];
			
			try
			{
				$sql =  mysqli_query($this->db, "SELECT qt.id `vendor_booking_id`, qt.vendor_price, qt.quantity, qt.meal_type, qt.vendor_id, qt.delivery_fee, v.name `vendor_name`, v.contact `vendor_contact`, v.beneficiary_name, v.beneficiary_account_no, v.bank_name, v.ifsc_code from meal_booking_quant_time `qt` left join meal_vendors `v` on v.id = qt.vendor_id where qt.id = '$vendor_booking_id'");
				$vendor_details =  mysqli_fetch_array($sql,MYSQLI_ASSOC);
				
				$query = "SELECT pr.*, ta.username FROM meal_payment_requests `pr` left join taxivaxi_admins `ta` on pr.request_taxivaxi_user_id=ta.id WHERE pr.vendor_booking_id='$vendor_booking_id'";

				$sql   = mysqli_query($this->db,$query);

				$result= array();

				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$result[] = $rlt;
				}
				$result = array('access_token'=> $token_id,'Payments'  => $result,'VendorDetails' => $vendor_details);
				$success = array('success' => "1","error"   => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		
		private function addVendorPayment()
		{
			$token_id         = $this->_request['access_token'];
			$auth_id          = $this->checkTaxivaxiAdmin($token_id);

			$vendor_id = $this->_request['vendor_id'];
			$reference_no = $this->_request['reference_no'];
			$payment_amount   = $this->_request['payment_amount'];
			$payment_mode      = $this->_request['payment_mode'];
			$payment_date     = $this->_request['payment_date'];
			$payment_reference_no = $this->_request['payment_reference_no'];
			$comment    = $this->_request['comment'];
			$payment_receipt    = $this->_request['payment_receipt'];

			
			try
			{
				$query           = "INSERT INTO meal_vendor_payments (reference_no, vendor_id, payment_amount, payment_date, payment_mode, payment_reference_no, payment_receipt, comment) VALUES ('$reference_no','$vendor_id','$payment_amount', '$payment_date', '$payment_mode', '$payment_reference_no', '$payment_receipt', '$comment')";
				mysqli_query($this->db, $query);

				$result = array('message'   => 'Payment request updated Successfully');
				$success = array('success' => "1","error"   => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		
		//-----------------------------------------Utility-----------------------------------//

		
		
		private function getAllCities()
		{
			$token_id = $this->_request['access_token'];	
			//$employee_id = $this->checkEmployee($token_id);

			//$admin_id = $this->_request['admin_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "select * from cities");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{

						array_push($result, $rlt);
						// $result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'Cities'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function getAllDeliveryCenters()
		{
			$token_id = $this->_request['access_token'];	
			
			
			try
			{
				$sql = mysqli_query($this->db, "select id, location_code, location_name, location_address from meal_delivery_centres where location_code != ''");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{

						array_push($result, $rlt);
						// $result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'DeliveryCenters'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getCenterDetails()
		{
			$token_id = $this->_request['access_token'];	
			//$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$location_id = $this->_request['location_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from meal_delivery_centres where id = '$location_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'Center'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		public function checkAdmin($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			if(empty($token_id))
			{
				$response = array('success' => "0", 'error' => "Access Token Empty");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "select al.admin_id,al.id `admin_login_id` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$admin = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$admin_id = $admin['admin_id'];
					//return $admin_id;
					return $admin;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}

		public function checkEmployee($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			if(empty($token_id))
			{
				$response = array('success' => "0", 'error' => "Access Token Empty");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "select user_id from users_access_tokens where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$user = mysqli_fetch_array($sql);
					$user_id = $user['user_id'];
					return $user_id;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}

		public function checkAuthone($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			if(empty($token_id))
			{
				$response = array('success' => "0", 'error' => "Access Token Empty");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "SELECT 
					subgroup_authenticater_id from subgroup_authenticater_acess_tokens
 					where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$user = mysqli_fetch_array($sql);
					$user_id = $user['subgroup_authenticater_id'];
					return $user_id;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}

		public function checkAuthtwo($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			if(empty($token_id))
			{
				$response = array('success' => "0", 'error' => "Access Token Empty");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "select group_authenticater_id from group_authenticater_access_tokens
 where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$user = mysqli_fetch_array($sql);
					$user_id = $user['group_authenticater_id'];
					return $user_id;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}

		public function checkTaxivaxiAdmin($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			if(empty($token_id))
			{
				$response = array('success' => "0", 'error' => "Access Token Empty");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$user = mysqli_fetch_array($sql);
					$user_id = $user['taxivaxi_admin_id'];
					return $user_id;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}
		
		public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL)
		{
			$output_path = getcwd();
			$pos = strrpos($output_path, "/api");
			$output_path = substr($output_path,0,$pos+1);
			if($image_name)
				$img_name = $image_name . "." . $image_ext;
			else
				$img_name = time() . "." . $image_ext;
			$output_path = "/home/taxivaxiin/public_html/business/images/".$folder_name."/".$img_name;
			//$output_path .= "images/".$folder_name."/".$img_name;
			$output = base64_to_image($base64_string,$output_path);
			return $img_name; //return image name to save in database
		}
		
		private function getBookingReport()
		{
			$token_id = $this->_request['access_token'];
			$user_type = $this->_request['user_type'];
			if($user_type == 'taxivaxi')
				$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

			elseif($user_type == 'admin')
			{
				$admin = $this->checkAdmin($token_id);
				$admin_id = $admin['admin_id'];
			}

			$from_date = $this->_request['from_date'];
			$to_date = $this->_request['to_date'];
			$company_id = $this->_request['company_id'];
			$city_id = $this->_request['city_id'];
			$vendor_id = $this->_request['vendor_id'];
			$status = $this->_request['status'];
			$is_vendor_detail_required = $this->_request['is_vendor_detail_required'];
			
			
			$query_vr = "SELECT distinct b.id,b.reference_no,b.location_name,b.location_address, c.name `city`,s.name `state_name`, b.delivery_date, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no, b.assessment_code, mdc.location_code
			FROM `meal_bookings` `b`
			INNER JOIN cities `c` on b.city_id = c.id
			INNER JOIN states `s` on c.state_id = s.id
			LEFT JOIN meal_delivery_centres `mdc` ON mdc.id = b.location_id
			INNER JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
			INNER JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
			LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
			LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
			LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id
			WHERE b.is_deleted = 0";
			
			
			$query_cr = "SELECT distinct b.id,b.reference_no,b.location_name,b.location_address, c.name `city`,s.name `state_name`, b.delivery_date, bc.contact_name, bc.contact_no, bc.contact_email, b.assessment_code, mdc.location_code
			FROM `meal_bookings` `b`
			INNER JOIN cities `c` on b.city_id = c.id
			INNER JOIN states `s` on c.state_id = s.id
			LEFT JOIN meal_delivery_centres `mdc` ON mdc.id = b.location_id
			INNER JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
			WHERE b.is_deleted = 0";
			
			$query_mt = "SELECT distinct qt.meal_type
			FROM `meal_bookings` `b`
			INNER JOIN meal_booking_quant_time `qt` ON qt.booking_id = b.id
			WHERE b.is_deleted = 0";
			
			if($from_date != '')
			{
				$query_vr .= " AND (b.delivery_date BETWEEN '$from_date' AND '$to_date')";
				$query_cr .= " AND (b.delivery_date BETWEEN '$from_date' AND '$to_date')";
				$query_mt .= " AND (b.delivery_date BETWEEN '$from_date' AND '$to_date')";
			}
		
			switch($status)
			{
				case 'delivered':
				{
					$query_vr .= " AND b.status in ('Delivered','Verified')";
					$query_cr .= " AND b.status in ('Delivered','Verified')";
					$query_mt .= " AND b.status in ('Delivered','Verified')";
					break;
				}
				case 'undelivered':
				{
					$query_vr .= " AND b.status NOT IN ('Delivered','Verified')";
					$query_cr .= " AND b.status NOT IN ('Delivered','Verified')";
					$query_mt .= " AND b.status NOT IN ('Delivered','Verified')";
					break;
				}
				case 'all':
				{
					break;
				}
				default:
				{
					break;
				}
			}
			
			if($company_id != 'all' && $company_id != '')
			{
				$query_vr .= " AND b.admin_id = '$company_id'";
				$query_cr .= " AND b.admin_id = '$company_id'";
				$query_mt .= " AND b.admin_id = '$company_id'";
			}
				
				
			if($vendor_id != 'all')
			{
				$query_vr .= " AND qt.vendor_id = '$vendor_id'";
			}
				
			
			$query_vr .= " ORDER BY b.id";
			$query_cr .= " ORDER BY b.id";
			
			//$response = array('success' => "0", 'error' => $query_mt);
			//$this->response($this->json($response),200);
			if($is_vendor_detail_required == '1')
			{
				$sql1 = mysqli_query($this->db, $query_vr);
				
				$i = 0;
				$result = array();
				while($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC))
				{
					$i++;
					$booking_id = $rlt1['id'];
					$rlt2['S.No'] = $i;
					$rlt2['Booking ID'] = $rlt1['reference_no'];
					$rlt2['City'] = $rlt1['city'];
					$rlt2['State'] = $rlt1['state_name'];
					$rlt2['Center Code'] = $rlt1['location_code'];
					$rlt2['Center Name'] = $rlt1['location_name'];
					$rlt2['Center Address'] = $rlt1['location_address'];
					$rlt2['Assessment Code'] = $rlt1['assessment_code'];
					$rlt2['Contact Name'] = $rlt1['contact_name'];
					$rlt2['Contact Number'] = $rlt1['contact_no'];
					$rlt2['Email ID'] = $rlt1['contact_email'];
					$rlt2['Delivery Date'] = taxivaxi_date($rlt1['delivery_date'],FALSE);
					$rlt2['Meal Type'] = $rlt1['meal_type'];
					$rlt2['Quantity'] = $rlt1['quantity'];
					$rlt2['Company Per Unit Price'] = $rlt1['company_per_unit_price'];
					$rlt2['Company Price'] = $rlt1['company_per_unit_price'] * $rlt1['quantity'];
		
					$rlt2['Vendor Name'] = $rlt1['vendor_name'];
					$rlt2['Vendor Contact'] = $rlt1['vendor_contact'];
					$rlt2['Vendor Per Unit Price'] = $rlt1['vendor_per_unit_price'];
					$rlt2['Vendor_Price'] = $rlt1['vendor_per_unit_price'] * $rlt1['quantity'];
					$rlt2['Delivery Charges'] = $rlt1['delivery_fee'];
					if($rlt1['vendor_gst_id'])
						$rlt2['GST'] = $rlt1['vendor_per_unit_price'] * $rlt1['quantity'] * 0.05;
					else
						$rlt2['GST'] = '0';
					$rlt2['Vendor Booking ID'] = $rlt1['vendor_booking_reference_no'];
					
					array_push($result, $rlt2);	
				}
			}
			else
			{
				$sql1 = mysqli_query($this->db, $query_cr);
				
				$i = 0;
				$result = array();
				while($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC))
				{
					$i++;
					$booking_id = $rlt1['id'];
					$rlt2['S.No'] = $i;
					$rlt2['Booking ID'] = $rlt1['reference_no'];
					$rlt2['City'] = $rlt1['city'];
					$rlt2['State'] = $rlt1['state_name'];
					$rlt2['Center Code'] = $rlt1['location_code'];
					$rlt2['Center Name'] = $rlt1['location_name'];
					$rlt2['Center Address'] = $rlt1['location_address'];
					$rlt2['Assessment Code'] = $rlt1['assessment_code'];
					$rlt2['Contact Name'] = $rlt1['contact_name'];
					$rlt2['Contact Number'] = $rlt1['contact_no'];
					$rlt2['Email ID'] = $rlt1['contact_email'];
					$rlt2['Delivery Date'] = taxivaxi_date($rlt1['delivery_date'],FALSE);
					
					//$query_mt = "SELECT distinct meal_type";
					
					$sql_mt = mysqli_query($this->db, $query_mt);
					while($rlt_mt = mysqli_fetch_array($sql_mt, MYSQLI_ASSOC))
					{
						$meal_type = $rlt_mt['meal_type'];
						
						$rlt2[$meal_type.' Quantity'] = "0";
						$rlt2[$meal_type.' (Per Unit Price)'] = "0";
						$rlt2[$meal_type.' Price'] = "0";
						$rlt2[$meal_type.' Delivery Charges'] = "0";
						$sql_qt = mysqli_query($this->db,"SELECT qt.delivery_fee, qt.meal_type, qt.quantity, r.price `company_per_unit_price` FROM meal_booking_quant_time `qt` INNER JOIN meal_bookings `b` ON qt.booking_id = b.id LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id WHERE qt.booking_id = '$booking_id' AND qt.meal_type = '$meal_type'");
						
						if (mysqli_num_rows($sql_qt) > 0)
						{
							$rlt_qt = mysqli_fetch_array($sql_qt, MYSQLI_ASSOC);
							$rlt2[$meal_type.' Quantity'] = $rlt_qt['quantity'];
							$rlt2[$meal_type.' (Per Unit Price)'] = $rlt_qt['company_per_unit_price'];
							$rlt2[$meal_type.' Price'] = $rlt_qt['company_per_unit_price'] * $rlt_qt['quantity'];
							$rlt2[$meal_type.' Delivery Charges'] = $rlt_qt['delivery_fee'];
						}
						
					}
				
					array_push($result, $rlt2);	
				}
			}

			try
			{
				if(count($result) > 0)
				{
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function sendMultipleRequestCurl($nodes)
		{
            $curl_arr = array();
			$master = curl_multi_init();
			$node_count = count($nodes);

			for($i = 0; $i < $node_count; $i++)
			{
			    $url =$nodes[$i];
			    $curl_arr[$i] = curl_init($url);
			    curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
			    //curl_setopt($curl_arr[$i], CURLOPT_POST,1);
			    curl_multi_add_handle($master, $curl_arr[$i]);
			}

			do {
			    curl_multi_exec($master,$running);
			} while($running > 0);
		}
		
		private function downloadMealBookingReport()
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
			
			if(empty($booking_type))
				$booking_type ="1";

				switch($booking_type)
				{
					case '1':  //Active (Unassigned)
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no, mdc.location_code,
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left join meal_delivery_centres `mdc` on mdc.id = b.location_id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id
						where b.delivery_date > DATE_SUB(NOW(), INTERVAL 1 DAY) AND is_deleted = 0 
						AND b.status_spoc != 2 AND b.status_approver = 1 AND b.status_auth_taxivaxi NOT IN (2,3)
						order by b.id desc";
						break;
					}

					
					case '2': //Active (Assigned)
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id 
						where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 1 DAY) < b.delivery_date 
						AND is_deleted = 0 ";
						break;
					}
					case '4':  //Archived Assigned
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id 
						where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 1 DAY) > b.delivery_date 
						AND is_deleted = 0";
						break;
					}
					case '3':  //Archived Unassigned
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 1 DAY) > b.delivery_date 
						AND is_deleted = 0";
						break;
					}

					case '5': //Cancelled /Rejected
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id 
						where b.status_spoc = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2";
						break;
					}
					
				}

				// if service type = 0 means Booking Date else Service date
				if($filter_by == '0'){
					if( $download_from_date == $download_to_date){}
					else
					$query .= " AND b.created between '$download_from_date' and '$download_to_date'";
				}	
				elseif($filter_by == '0' && $booking_type == '2' || $booking_type == '3' || $booking_type == '4'){
					if( $download_from_date == $download_to_date){}
						else
						$query .= " AND b.delivery_date between '$download_from_date' and '$download_to_date'";
				}else{
					if( $download_from_date == $download_to_date){}
						else
						$query .= " AND b.created between '$download_from_date' and '$download_to_date'";
				}

				if(!empty($booking_company_id)){
					$query .= " AND b.admin_id = '$booking_company_id'";
				}

			$query .= " order by b.delivery_date desc";
					
			$sql1 = mysqli_query($this->db, $query);
		
			
			$result = array();
			while($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC))
			{
				$i++;
				$booking_id = $rlt1['id'];
				$rlt2['S.No'] = $i;
				$rlt2['Booking ID'] = $rlt1['reference_no'];
				$rlt2['City'] = $rlt1['city'];
				$rlt2['State'] = $rlt1['state_name'];
				$rlt2['Center Name'] = $rlt1['location_name'];
				$rlt2['Center Address'] = $rlt1['location_address'];
				$rlt2['Assessment Code'] = $rlt1['assessment_code'];
				$rlt2['Contact Name'] = $rlt1['contact_name'];
				$rlt2['Contact Number'] = $rlt1['contact_no'];
				$rlt2['Email ID'] = $rlt1['contact_email'];
				$rlt2['Delivery Date'] = taxivaxi_date($rlt1['delivery_date'],FALSE);
				$rlt2['Meal Type'] = $rlt1['meal_type'];
				$rlt2['Quantity'] = $rlt1['quantity'];
				$rlt2['Company Per Unit Price'] = $rlt1['company_per_unit_price'];
				$rlt2['Company Price'] = $rlt1['company_per_unit_price'] * $rlt1['quantity'];
				
				if($user_type == 'taxivaxi')
				{
					$rlt2['Vendor Name'] = $rlt1['vendor_name'];
					$rlt2['Vendor Contact'] = $rlt1['vendor_contact'];
					$rlt2['Vendor Per Unit Price'] = $rlt1['vendor_per_unit_price'];
					$rlt2['Vendor_Price'] = $rlt1['vendor_per_unit_price'] * $rlt1['quantity'];
					$rlt2['Delivery Charges'] = $rlt1['delivery_fee'];
					if($rlt1['vendor_gst_id'])
						$rlt2['GST'] = $rlt1['vendor_per_unit_price'] * $rlt1['quantity'] * 0.05;
					else
						$rlt2['GST'] = '0';
					$rlt2['Vendor Booking ID'] = $rlt1['vendor_booking_reference_no'];
				}
				
				array_push($result, $rlt2);	
			}

			try
			{
				if(count($result) > 0)
				{
					$result = array('access_token' => $token_id,'ReportData'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function addMealBookingTrackingStatus()
		{
			$token_id = $this->_request['access_token'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);
	
			$status_booking_id = $this->_request['status_booking_id'];
			$booking_status = $this->_request['booking_status'];
	
			mysqli_query($this->db, "INSERT INTO meal_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$booking_status','$status_booking_id','$admin_id',NOW())");
	
			$booking_status_id = mysqli_insert_id($this->db);
	
			if (! $booking_status_id) {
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
	
		private function addMealBookingAssignTo()
		{
			$token_id = $this->_request['access_token'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);
	
			$booking_id = $this->_request['booking_id'];
			$booking_status = $this->_request['booking_status'];
			$agent_id = $this->_request['agent_id'];
			
	
			mysqli_query($this->db, "INSERT INTO meal_booking_tracking_status (tracking_status,booking_id,user_id,assigned_by_agent_id,assigned_to_agent_id,status_date) VALUES ('$booking_status','$booking_id','$admin_id','$admin_id','$agent_id',NOW())");
	
			$booking_status_id = mysqli_insert_id($this->db);
	
			if($agent_id)
			mysqli_query($this->db, "UPDATE meal_bookings set assigned_by_agent_id = '$admin_id', assigned_to_agent_id = '$agent_id'where id = '$booking_id'");
	
			if (! $booking_status_id) {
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
	
		private function getMealBookingTrackingStatus()
		{
			$token_id = $this->_request['access_token'];
			$type = $this->_request['type'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);
	
			if (empty($type))
				$type = 0;
	
			$query = "select tbts.*,ta.username from meal_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id order by tbts.created desc";
	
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
		
	
		private function getMealBookingTrackingStatusByID()
		{
			$token_id = $this->_request['access_token'];
			$type = $this->_request['type'];
			$booking_id = $this->_request['booking_id'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);
	
			if (empty($type))
				$type = 0;
	
			$query = "select tbts.*,ta.username,tb.username `assign_by_name`,tc.username `assign_to_name` from meal_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id 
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


		private function mealbookingupdatequantity(){

			$token_id = $this->_request['access_token'];
			$booking_id = $this->_request['booking_id'];
			$meal_type = $this->_request['meal_type'];
			$meal_quantity = $this->_request['meal_quantity'];

			try {
				
				foreach( $meal_type as $type => $n) {
					$query = "UPDATE meal_booking_quant_time set quantity = '$meal_quantity[$type]' where booking_id = '$booking_id' and meal_type='$meal_type[$type]'";
					mysqli_query($this->db, $query );
				}

				mysqli_query($this->db, "UPDATE meal_bookings set status_approver = 0 where id = '$booking_id' ");

				$response = array(
					'success' => "1",
					'error' => 'Status Added Successfully'
				);
				$this->response($this->json($response), 200);
	
			} catch (Exception $e) {
				$response = array(
					'success' => "0",
					'error' => $e->getMessage()
				);
				$this->response($this->json($response), 200);
			}
		}



		/*
		 *	Encode array into JSON
		*/
		private function json($data)
		{
			if(is_array($data)){
				return json_encode($data);
			}
		}
	}
	
	// Initiiate Library
	$api = new API;
	$api->processApi();
	
?>