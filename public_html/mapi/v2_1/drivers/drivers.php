<?php
    error_reporting(E_ERROR | E_PARSE);
    require_once('../../../api/tcpdf/tcpdf.php');
    include "../common.php";
    include "../Googl.php";
    include "../FCM.php";
    require_once("../db.php");
	require_once("../Rest.inc.php");
	require_once('../phpMailer/class.phpmailer.php');
	require_once('../email_address_validator.php');
	
	define('BASE_IMG_PATH',"/home2/taxivaxi/public_html/corporate/public_html/images/");
	define('BASE_IMG_URL',"https://corporate.taxivaxi.com/images/");
	
	//define('BASE_IMG_PATH',"C:/xampp/htdocs/public_html/business/images/");
	//define('BASE_IMG_URL',"http://business.tv/images/");
	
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
		
		private function _getShortURL()
		{
			$url = "https://taxivaxi-tracking-project.firebaseapp.com/?p=corporate&st=driver&ri=1951434fd86f7c1af10d4b8dc1624460&si=2&k=-L45Fm3c7FYdXE2PKbFl";
			$g = new Googl();
			echo $g->shorten($url);
		}
		
		private function _createTrackUrl($booking_type,$sender,$booking_id,$sender_id,$firebase_key)
		{
			$url = "https://taxivaxi-tracking-project.firebaseapp.com/?p=$booking_type&st=$sender&ri=$booking_id&si=$driver_id&k=$firebase_key";
			$g = new Googl();
			$short_url = $g->shorten($url);
			return $short_url;
			
		}
		
		public function createTestVoucher()
		{
			$html = $this->createDutySlipHTML($rlt);
			$ticket_url = $this->createPDF($rlt,$html);

			echo $ticket_url;

			/*echo $_SERVER['HTTP_USER_AGENT'];
			echo $_SERVER['REMOTE_ADDR'];*/
		}
		
		function createDutySlipHTML($rlt)
		{
			
			$booking_ref_no = $rlt['reference_no'];
			$start_km = $rlt['start_km_from_garage'];
			$company_name = $rlt['corporate_name'];
			$passenger_name = $rlt['Passengers'][0]['people_name'];
			$passenger_contact = $rlt['Passengers'][0]['people_contact'];
			$driver_name = $rlt['driver_name'];
			$driver_contact = $rlt['driver_contact'];
			$taxi_type =  $rlt['taxi_type_name'];
			$taxi_reg_no = $rlt['taxi_reg_no'];
			$start_date = date('d-m-Y', strtotime($rlt['driver_start_time']));
			$start_time = date('H:i',strtotime($rlt['driver_start_time']));
			$end_date = date('d-m-Y', strtotime($rlt['driver_garage_reach_time']));
			$end_time = date('H:i', strtotime($rlt['driver_garage_reach_time']));
			$end_km = $rlt['end_km'] + $rlt['estimated_garage_distance'];
			$pickup_location = $rlt['start_location'];
			$drop_location = $rlt['end_location'];
			$toll_tax = $rlt['toll_tax'];
			$state_tax = $rlt['state_tax'];
			$parking = $rlt['parking'];
			
			$html = '
			<!DOCTYPE html>
		<html>
		<head>
			<title>Duty Slip</title>
			</head>
		<body>
			<div style="font-size:9px;">
				<div class="head-img">
					<img src="../taxi-head-format.png">
				</div>

				
					<table border="1" width="100%" cellspacing="0" cellpadding="3">
						<tbody>

							<tr align="center">
								<td colspan="4">
									<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;">Duty Voucher</p>
								</td>
							</tr>

							<tr>
								<th style="width:50%;" align="left">Booking Id : </th>
								<td width="50%;">'.$booking_ref_no.'</td>
							</tr>

							<tr>
								<th style="width:50%;" align="left">Name of the Company: </th>
								<td width="50%;">'.$company_name.'</td>
							</tr>

							<tr>
								<th style="width:50%;" align="left">Name of the User | Contact number : </th>
								<td width="50%;">'.$passenger_name.' | '.$passenger_contact.'</td>
							</tr>

							<tr>
								<th style="width:50%;" align="left">Name of the Driver | Contact number : </th>
								<td width="50%;">'.$driver_name.' | '.$driver_contact.'</td>
							</tr>

							<tr>
								<th style="width:50%;" align="left">Car Type | Car Registration number : </th>
								<td width="50%;">'.$taxi_type.' | '.$taxi_reg_no.'</td>
							</tr>
						</tbody>
					</table>

					<table border="1" width="100%" cellspacing="0" cellpadding="3" style="margin-top: 15px;">
						<tbody>

							<tr>
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">Start Date</th>
												<td width="50%" style="padding-left: 5px;">'.$start_date.'</td>
											</tr>
										</tbody>
									</table>
								</th>
								
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">End Date</th>
												<td width="50%" style="padding-left: 5px;">'.$end_date.'</td>
											</tr>
										</tbody>
									</table>
								</th>
							</tr>

							<tr>
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">Start Time</th>
												<td width="50%" style="padding-left: 5px;">'.$start_time.'</td>
											</tr>
										</tbody>
									</table>
								</th>
								
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">End Time</th>
												<td width="50%" style="padding-left: 5px;">'.$end_time.'</td>
											</tr>
										</tbody>
									</table>
								</th>
							</tr>

							<tr>
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">Start KM</th>
												<td width="50%" style="padding-left: 5px;">'.$start_km.'</td>
											</tr>
										</tbody>
									</table>
								</th>
								
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">End KM</th>
												<td width="50%" style="padding-left: 5px;">'.$end_km.'</td>
											</tr>
										</tbody>
									</table>
								</th>
							</tr>

							<tr>
								<th style="width:50%;" align="left">Pickup Location : </th>
								<td width="50%;">'.$pickup_location.'</td>
							</tr>

							<tr>
								<th style="width:50%;" align="left">Drop Location : </th>
								<td width="50%;">'.$drop_location.'</td>
							</tr>

							<tr>
								<th style="width:50%;" align="left">Usage : </th>
								<td width="50%;"></td>
							</tr>
							
						</tbody>
					</table>
				
					<table border="1" width="100%" cellspacing="0" cellpadding="3" style="margin-top: 15px;">
						<tbody>

							<tr>
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">Toll Tax</th>
												<td width="50%" style="padding-left: 5px;">'.$toll_tax.'</td>
											</tr>
										</tbody>
									</table>
								</th>
								
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">Parking</th>
												<td width="50%" style="padding-left: 5px;">'.$parking.'</td>
											</tr>
										</tbody>
									</table>
								</th>
							</tr>

							<tr>
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">Interstate Tax</th>
												<td width="50%" style="padding-left: 5px;">'.$state_tax.'</td>
											</tr>
										</tbody>
									</table>
								</th>
								
								<th style="width:50%;" align="left">
									<table border="0" width="100%" cellspacing="0" cellpadding="1">
										<tbody>
											<tr>
												<th style="width: 50%;border-right: 1px solid #444;" align="left">Others</th>
												<td width="50%" style="padding-left: 5px;">0.00</td>
											</tr>
										</tbody>
									</table>
								</th>
							</tr>

						</tbody>
					</table>

					<table border="1" width="100%" cellspacing="0" cellpadding="8" style="margin-top: 15px;">
						<tbody>

							<tr>
								<th style="width:20%;" align="left">Comments : </th>
								<td width="80%;"></td>
							</tr>

						</tbody>
					</table>


			</div>
		</body>
		</html>';
			return $html;
		}
		
		public function createPDF($rlt,$html)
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
			
			//$output_path = "/home2/taxvaxin/public_html/business/images/hotel_vouchers/";
			$output_path = BASE_IMG_PATH."/duty_slips/drivers/";
			$pdf->Output($output_path.$reference_no.'.pdf', 'F');

			//============================================================+
			// END OF FILE
			//============================================================+
			$pdf_url = BASE_IMG_URL."duty_slips/drivers/".$reference_no.'.pdf';
			return $pdf_url;
		}

		private function login()
		{

			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST"){
				$response = array('success'=> "0",'error'  => "Method Not Acceptable");
				$this->response($this->json($response),406);
			}

			$driver_contact = $this->_request['contact_no'];

			$token = uniqid(mt_rand(), true);
			$token = md5(uniqid(mt_rand(), true));

			$validation_code = mt_rand(1000,9999);
			//$validation_code = 1234;

			try
			{
				// Input validations
				if(!empty($driver_contact))
				{
					
					$sql = mysqli_query($this->db, "SELECT d.*, o.operator_name, o.operator_email, o.operator_contact from operator_drivers `d` left join operators `o` on d.operator_id = o.id where d.driver_contact = '$driver_contact'");

					if(mysqli_num_rows($sql) > 0)
					{
							$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$driver_id = $rlt['id'];
							$driver_contact = $rlt['driver_contact'];
							$rlt['validation_code'] = $validation_code;

							//SMS to Driver
							$m   = "Your TaxiVaxi verification code is $validation_code";
							sendESMS($driver_contact, $m);

							//Insert Access Token
							mysqli_query($this->db,"INSERT INTO drivers_access_tokens (driver_id,access_token) VALUES ('$driver_id','$token')");

							$result = array('access_token'=> $token,'Driver'    =>$rlt);
							$success = array('success' => "1","error"   => "","response"=>$result);
							$this->response($this->json($success), 200);
						}
					else
					{
						$response = array('success'=> "0",'error'  => "Number Not Found");
						$this->response($this->json($response),200);
					}
				}
				else
				{
					$response = array('success'=> "0","error"  => "Please Enter Your Mobile No.");
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),406);
			}

			// If invalid inputs "Bad Request" status message and reason
			$response = array('success'=> "0","error"  => "Please Enter Email ID");
			$this->response($this->json($response),200);

		}
		
		private function updateFCMRegID()
		{
			if($this->get_request_method() != "POST"){
				$response = array('success'=> "0",'error'  => "Method Not Acceptable");
				$this->response($this->json($response),406);
			}

			$token_id             = $this->_request['access_token'];
			$driver_id = $this->checkDriverAuth($token_id);

			$fcm_regid     = $this->_request['fcm_regid'];

			$update_query = "UPDATE operator_drivers set fcm_regid = '$fcm_regid' WHERE id = '$driver_id'";

			try
			{
				mysqli_query($this->db, $update_query);
				$result= array('user_id'=> $auth_id,'message'=> 'FCM RegID Updated Successfully');
				$result = array('access_token'=> $token_id,'user' =>$result);
				$success = array('success' => "1","error"   => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function acceptBooking()
		{
			if($this->get_request_method() != "POST"){
				$response = array('success'=> "0",'error'  => "Method Not Acceptable");
				$this->response($this->json($response),406);
			}

			$token_id             = $this->_request['access_token'];
			$driver_id = $this->checkDriverAuth($token_id);

			$booking_id    = $this->_request['booking_id'];

			$update_query = "UPDATE trip_details set trip_status = 'Accepted By Driver', accepted_at = now() WHERE md5(booking_id) = '$booking_id'";

			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, td.trip_status, b.tour_type, c.name `city_name`, r.package_name from bookings `b` inner join trip_details `td` on b.id = td.booking_id inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact where md5(b.id) = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					//$result = array();
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					//{
						$booking_id = $rlt['booking_id'];
						
						switch($rlt['tour_type'])
						{
							case 1:
							{
								$rlt['tour_type'] = "Local";
								break;
							}
							case 2:
							{
								$rlt['tour_type'] = "Outstation";
								break;
							}
						}
						
						$passengers = array();
						
						$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
						
						while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
						{
							$passengers[] = $rltp;
						}
						
						$rlt['Passengers'] = $passengers;
						
						//$result[] = $rlt;
					//}	
					$result = array('access_token' => $token_id, 'message' => 'Booking Accepted Successfully', 'BookingDetails'=>$rlt);
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		private function rejectBooking()
		{
			if($this->get_request_method() != "POST"){
				$response = array('success'=> "0",'error'  => "Method Not Acceptable");
				$this->response($this->json($response),406);
			}

			$token_id             = $this->_request['access_token'];
			$driver_id = $this->checkDriverAuth($token_id);

			$booking_id    = $this->_request['booking_id'];

			$update_query = "UPDATE trip_details set trip_status = 'Rejected By Driver', is_cancelled = 1, cancelled_by = 'Driver', rejected_at = now() WHERE md5(booking_id) = '$booking_id'";

			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, td.trip_status, b.tour_type, c.name `city_name`, r.package_name from bookings `b` inner join trip_details `td` on b.id = td.booking_id inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact where md5(b.id) = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					//$result = array();
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					//{
						$booking_id = $rlt['booking_id'];
						
						switch($rlt['tour_type'])
						{
							case 1:
							{
								$rlt['tour_type'] = "Local";
								break;
							}
							case 2:
							{
								$rlt['tour_type'] = "Outstation";
								break;
							}
						}
						
						$passengers = array();
						
						$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
						
						while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
						{
							$passengers[] = $rltp;
						}
						
						$rlt['Passengers'] = $passengers;
						
						//$result[] = $rlt;
					//}	
					$result = array('access_token' => $token_id, 'message' => 'Booking Rejected Successfully', 'BookingDetails'=>$rlt);
					$success = array('success' => "1", "error" => "","response"=>$result);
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
		
		private function getUpComingBookings()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			
			//echo $driver_id; die;
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, b.trip_status, b.tour_type, c.name `city_name`, r.package_name from bookings `b` inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact where d.id = '$driver_id' and b.trip_status in ('Driver Assigned','Idle') and DATE_ADD(b.pickup_datetime, INTERVAL 6 HOUR) > now() order by b.pickup_datetime asc");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$booking_id = $rlt['booking_id'];
						
						switch($rlt['tour_type'])
						{
							case 1:
							{
								$rlt['tour_type'] = "Local";
								break;
							}
							case 2:
							{
								$rlt['tour_type'] = "Outstation";
								break;
							}
						}
						
						$passengers = array();
						
						$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
						
						while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
						{
							$passengers[] = $rltp;
						}
						
						$rlt['Passengers'] = $passengers;
						
						$result[] = $rlt;
					}	
					$result = array('access_token' => $token_id,'UpcomingBookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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
		
		private function getRejectedBookings()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			
			//echo $driver_id; die;
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, td.trip_status, td.cancelled_by, td.rejected_at, b.tour_type, c.name `city_name`, r.package_name from bookings `b` inner join trip_details `td` on b.id = td.booking_id inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact where d.id = '$driver_id' and td.trip_status in ('Trip Cancelled','Rejected By Driver') order by b.id desc");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$booking_id = $rlt['booking_id'];
						
						switch($rlt['tour_type'])
						{
							case 1:
							{
								$rlt['tour_type'] = "Local";
								break;
							}
							case 2:
							{
								$rlt['tour_type'] = "Outstation";
								break;
							}
						}
						
						$passengers = array();
						
						$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
						
						while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
						{
							$passengers[] = $rltp;
						}
						
						$rlt['Passengers'] = $passengers;
						
						$result[] = $rlt;
					}	
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		private function getPastBookings()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			
			//echo $driver_id; die;
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, b.trip_status, b.tour_type, b.duty_slip, c.name `city_name`, r.package_name 
				from bookings `b` 
				inner join trip_details `td` on td.booking_id = b.id
				inner join rates `r` on b.rate_id = r.id 
				inner join cities `c` on b.city_id = c.id 
				inner join operator_drivers `d` on d.driver_contact = b.driver_contact 
				where d.id = '$driver_id' and td.trip_status = 'Trip Completed' and b.pickup_datetime < now() order by b.pickup_datetime desc");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$booking_id = $rlt['booking_id'];
						
						switch($rlt['tour_type'])
						{
							case 1:
							{
								$rlt['tour_type'] = "Local";
								break;
							}
							case 2:
							{
								$rlt['tour_type'] = "Outstation";
								break;
							}
						}
						
						$passengers = array();
						
						$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
						
						while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
						{
							$passengers[] = $rltp;
						}
						
						$rlt['Passengers'] = $passengers;
						
						$result[] = $rlt;
					}	
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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
		
		private function getPendingDutySlipBookings()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			
			//echo $driver_id; die;
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, b.trip_status, b.tour_type, b.duty_slip, c.name `city_name`, r.package_name 
				from bookings `b` 
				inner join trip_details `td` on td.booking_id = b.id
				inner join rates `r` on b.rate_id = r.id 
				inner join cities `c` on b.city_id = c.id 
				inner join operator_drivers `d` on d.driver_contact = b.driver_contact 
				where d.id = '$driver_id' and b.duty_slip = '' order by b.pickup_datetime desc");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$booking_id = $rlt['booking_id'];
						
						switch($rlt['tour_type'])
						{
							case 1:
							{
								$rlt['tour_type'] = "Local";
								break;
							}
							case 2:
							{
								$rlt['tour_type'] = "Outstation";
								break;
							}
						}
						
						$passengers = array();
						
						$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
						
						while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
						{
							$passengers[] = $rltp;
						}
						
						$rlt['Passengers'] = $passengers;
						
						$result[] = $rlt;
					}	
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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
		
		private function driver_started()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			
			$garage_location = $this->_request['garage_location'];
			$start_km_from_garage = $this->_request['start_km'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, b.trip_status, b.tour_type, c.name `city_name`, r.package_name, d.fcm_regid from bookings `b` inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact where d.id = '$driver_id'and md5(b.id) = '$booking_id' LIMIT 1");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$passengers = array();
						
					$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
					
					while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
					{
						/*$fcm_regid = $rltp['fcm_regid'];
						
						$notification_data = array("booking_id"  => $booking_id ,"reference_no"=> $rlt['reference_no'],"user_name"   => $rlt['people_name'],"pickup_time" => date('d M Y H:i', strtotime($rlt['pickup_datetime'])),"pickup_from" => $rlt['pickup_location'],"drop_to" => $rlt['drop_location'], "msg" => 'Driver Started', "type" => "eta");
						$fcm = new FCM();
						$fcm->send_notification($fcm_regid, $notification_data, 'employee');*/
						
						
						$passengers[] = $rltp;
					}
					
					$rlt['Passengers'] = $passengers;
					
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				
				//Add driver shift in record
				mysqli_query($this->db, "update bookings set trip_status = 'Driver Started', garage_location = '$garage_location' where md5(id) = '$booking_id'");
				
				mysqli_query($this->db, "update trip_details set trip_status = 'Driver Started', driver_start_time = now(), garage_location = '$garage_location', start_km_from_garage = '$start_km_from_garage' where md5(booking_id) = '$booking_id'");
				
				//Make Driver unavailable
				mysqli_query($this->db, "update operator_drivers set is_available = 0 where id = $driver_id");
				
					
				$result = array('access_token' => $token_id, 'Message'=>'Driver Started', 'notification_for' => 'Driver Started', 'driver_location' => $garage_location, 'status' => 'Driver Started', 'status_color' => '#FE7F50', 'TripDetails' => $rlt);
				
				$success = array('success' => "1", "error" => "","response"=>$result);
				
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function add_firebase_key()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			
			$firebase_key = $this->_request['firebase_key'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, b.trip_status, b.tour_type, c.name `city_name`, r.package_name, d.fcm_regid from bookings `b` inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact where d.id = '$driver_id'and md5(b.id) = '$booking_id' LIMIT 1");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$booking_ref_no = $rlt['reference_no'];
					$passengers = array();
						
					$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
					$track_url = $this->_createTrackUrl('corporate','driver',$booking_id,$driver_id,$firebase_key);
					
					while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
					{
						$fcm_regid = $rltp['fcm_regid'];
						$people_name = $rltp['people_name'];
						
						$notification_data = array("booking_id"  => $booking_id ,"reference_no"=> $rlt['reference_no'],"user_name"   => $rlt['people_name'],"pickup_time" => date('d M Y H:i', strtotime($rlt['pickup_datetime'])),"pickup_from" => $rlt['pickup_location'],"drop_to" => $rlt['drop_location'], "msg" => 'Driver Tracking Enabled', "status" => 'driver_started', 'firebase_key' => $firebase_key, "type" => "eta");
						$fcm = new FCM();
						$fcm->send_notification($fcm_regid, $notification_data, 'employee');
						
						$m = "Dear $people_name,\n\nDriver for Booking ID $booking_ref_no has started to pickup.\n\nYou can track your driver at $track_url.\n\nRegards,\nTaxiVaxi";
						sendESMS($rltp['people_contact'], $m, 'TXIVXI');
						
						$passengers[] = $rltp;
					}
					
					$rlt['Passengers'] = $passengers;
					
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				
				mysqli_query($this->db, "update trip_details set trip_status = 'Driver Started', firebase_key = '$firebase_key', track_url = '$track_url' where md5(booking_id) = '$booking_id'");
				
					
				$result = array('access_token' => $token_id, 'Message'=>'Driver Tracking Enabled', 'notification_for' => 'Driver Tracking Enabled', 'status' => 'Driver Started', 'status_color' => '#FE7F50', 'TripDetails' => $rlt);
				
				$success = array('success' => "1", "error" => "","response"=>$result);
				
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function arrived()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			$garage_distance = $this->_request['garage_distance_from_pickup'];
			$measured_garage_distance_from_pickup = $this->_request['measured_garage_distance_from_pickup'];
			
			$garage_distance = ceil($garage_distance);
			
			$start_otp = mt_rand(1000,9999);
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.trip_status, b.tour_type, c.name `city_name`, r.package_name, d.fcm_regid, td.firebase_key from bookings `b` inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact inner join trip_details `td` on b.id = td.booking_id where d.id = '$driver_id'and md5(b.id) = '$booking_id' LIMIT 1");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					
					$rlt['start_otp'] = $start_otp;
					
					$passengers = array();
						
					$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
					
					while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
					{
						$fcm_regid = $rltp['fcm_regid'];
						
						$notification_data = array("booking_id"  => $booking_id ,"reference_no"=> $rlt['reference_no'],"spoc_name"   => $rlt['people_name'],"pickup_time" => date('d M Y H:i', strtotime($rlt['pickup_datetime'])),"pickup_from" => $rlt['pickup_location'],"drop_to" => $rlt['drop_location'], 'msg' => 'Your Driver has reached at your Location', 'start_otp' => $start_otp, "status" => 'driver_at_pickup', 'firebase_key' => $rlt['firebase_key'], "type" => "eta");
						$fcm = new FCM();
						$fcm->send_notification($fcm_regid, $notification_data, 'employee');
						$passengers[] = $rltp;
					}
					
					$rlt['Passengers'] = $passengers;
					
					$m = "$start_otp is the OTP for odometer start reading verification. Give this OTP to driver only after verifying the odometer reading.";
					sendESMS($passengers[0]['people_contact'], $m, 'TXIVXI');
					
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				//Add driver shift in record
				mysqli_query($this->db, "update bookings set trip_status = 'Reached to Pickup' where md5(id) = '$booking_id'");
				
				mysqli_query($this->db, "update trip_details set garage_distance_from_pickup = '$garage_distance', measured_garage_distance_from_pickup = '$measured_garage_distance_from_pickup', trip_status = 'Reached to Pickup', driver_pickup_reach_time = now(), start_otp = '$start_otp' where md5(booking_id) = '$booking_id'");
				
					
				$result = array('access_token' => $token_id, 'Message'=>'Driver Reached to Pickup', 'notification_for' => 'Driver Reached to Pickup', 'status' => 'Reached to Pickup', 'status_color' => '#FE7F50', 'TripDetails' => $rlt);
				
				$success = array('success' => "1", "error" => "","response"=>$result);
				
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function start_ride()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			$start_location = $this->_request['start_location'];
			$start_km = $this->_request['start_km'];
			
			$end_otp = mt_rand(1000,9999);
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT md5(b.id) `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.trip_status, b.tour_type, c.name `city_name`, r.package_name, d.fcm_regid, td.firebase_key from bookings `b` inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact inner join trip_details `td` on b.id = td.booking_id where d.id = '$driver_id'and md5(b.id) = '$booking_id' LIMIT 1");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					
					$rlt['end_otp'] = $end_otp;
					
					
					$passengers = array();
						
					$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
					
					while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
					{
						$fcm_regid = $rltp['fcm_regid'];
						
						$notification_data = array("booking_id"  => $booking_id ,"reference_no"=> $rlt['reference_no'],"spoc_name"   => $rlt['people_name'],"pickup_time" => date('d M Y H:i', strtotime($rlt['pickup_datetime'])),"pickup_from" => $rlt['pickup_location'],"drop_to" => $rlt['drop_location'], 'msg' => 'Ride Started', 'end_otp' => $end_otp, "status" => 'trip_started', 'firebase_key' => $rlt['firebase_key'], "type" => "eta");
						$fcm = new FCM();
						$fcm->send_notification($fcm_regid, $notification_data, 'employee');
						$passengers[] = $rltp;
					}
					
					$rlt['Passengers'] = $passengers;
					
					$m = "$end_otp is the OTP for odometer end reading verification. Give this OTP to driver only after verifying the odometer reading.";
					sendESMS($passengers[0]['people_contact'], $m, 'TXIVXI');
					
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				//Add driver shift in record
				mysqli_query($this->db, "update bookings set trip_status = 'Trip Started' where md5(id) = '$booking_id'");
				
				mysqli_query($this->db, "update trip_details set start_location = '$start_location', start_km = '$start_km', trip_status = 'Trip Started', ride_start_time = now(), end_otp = '$end_otp' where md5(booking_id) = '$booking_id'");
				
					
				$result = array('access_token' => $token_id, 'Message'=>'Trip Started', 'notification_for' => 'Driver Reached to Pickup', 'status' => 'Reached to Pickup', 'status_color' => '#FE7F50', 'TripDetails' => $rlt);
				
				$success = array('success' => "1", "error" => "","response"=>$result);
				
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function resendSMOTP()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			$otp_for = $this->_request['otp_for'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT tb.id `booking_id`, tb.reference_no, ud.user_id, ud.contact_no `user_contact`, ud.gcm_regId, ud.name `user_name`, d.contact_no `driver_contact`, d.name `driver_name` from user_details `ud` inner join tour_bookings `tb` on ud.user_id = tb.user_id inner join drivers `d` on d.id = tb.driver_id where md5(tb.id) = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$req_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$gcm_regId = $req_details['gcm_regId'];
					$user_contact = $req_details['user_contact'];
					$db_request_id = $req_details['booking_id'];
					$reference_no = $req_details['reference_no'];
					$user_name = $req_details['user_name'];
					$driver_name = $req_details['driver_name'];
					$driver_contact = $req_details['driver_contact'];
					
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				$otp = mt_rand(1000,9999);
				
				if($otp_for == 'start')
				{
					$sql2 = mysqli_query($this->db, "INSERT INTO tour_booking_sm_start_authenticate (`booking_id`, `start_otp`) values ($db_request_id,'$otp')");
					//SMS For OTP
					//$message = urlencode("Hi ".$user_name." for speedometer start reading verification is ".$start_otp.". Give this OTP to driver only after verifying the speedometer reading.");
					$message = "$otp is the OTP for odometer start reading verification. Give this OTP to driver only after verifying the odometer reading.";
					
				}
				else
				{
					$sql2 = mysqli_query($this->db, "INSERT INTO tour_booking_sm_end_authenticate (`booking_id`, `start_otp`) values ($db_request_id,'$otp')");
					//SMS For OTP
					//$message = urlencode("Hi ".$user_name." for speedometer end reading verification is ".$start_otp.". Give this OTP to driver only after verifying the speedometer reading.");
					$message = "$otp is the OTP for odometer end reading verification. Give this OTP to driver only after verifying the odometer reading.";
				}	
					
				sendESMS($user_contact,$message);
				
			
				$result = array('access_token' => $token_id, 'Message'=>'OTP Sent', 'sms_text' => $message);
				
				$success = array('success' => "1", "error" => "","response"=>$result);
					
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
        private function resetRide()
        {
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT tb.id `booking_id`, tb.reference_no, ud.user_id, ud.contact_no `user_contact`, ud.gcm_regId, ud.name `user_name`, d.contact_no `driver_contact`, d.name `driver_name` from user_details `ud` inner join tour_bookings `tb` on ud.user_id = tb.user_id inner join drivers `d` on d.id = tb.driver_id where md5(tb.id) = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$req_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$db_request_id = $req_details['booking_id'];
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				//Add driver shift in record
				mysqli_query($this->db, "update tour_bookings set status_id = 8, ride_start_time = '', modified = now() where id = $db_request_id");
				
							
				$result = array('access_token' => $token_id, 'Message'=>'Ride Resetted Successfully');
				
				$success = array('success' => "1", "error" => "","response"=>$result);
				
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function end_ride()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			$end_location = $this->_request['drop_location'];
			$garage_distance_from_drop = $this->_request['garage_distance_from_drop'];
			$end_km = $this->_request['end_km'];
			$state_tax = $this->_request['state_tax'];
			$parking = $this->_request['parking'];
			$toll_tax = $this->_request['toll_tax'];
			
			$estimated_distance = $this->_request['estimated_distance'];
			$estimated_garage_distance = $this->_request['estimated_garage_distance'];
			$estimated_garage_time = $this->_request['estimated_garage_time'];
			$calculated_trip_distance = $this->_request['calculated_trip_distance'];
			$calculated_garage_distance = $this->_request['calculated_garage_distance'];
			$calculated_garage_time = $this->_request['calculated_garage_time'];
			$measured_garage_distance_from_pickup = $this->_request['measured_garage_distance_from_pickup'];
			
			
			//$path_string = $this->_request['path_string'];
			
			$extras = $state_tax + $parking + $toll_tax;
			
			$driver_garage_reach_time = date('Y-m-d H:i', time() + ($estimated_garage_time * 60));
			
			//$extras_img_string = $this->_request['extras_img_string'];
			
			//echo $driver_garage_reach_time; die;
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.id `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.trip_status, b.tour_type, c.name `city_name`, r.package_name, d.fcm_regid, td.firebase_key, td.start_km, td.garage_distance_from_pickup, td.garage_distance_from_drop, td.driver_start_time, td.driver_pickup_reach_time, td.ride_start_time, td.ride_end_time, td.start_km, td.end_km from bookings `b` inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact inner join trip_details `td` on b.id = td.booking_id where d.id = '$driver_id'and md5(b.id) = '$booking_id' LIMIT 1");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					
					$booking_iid = $rlt['booking_id'];
					$reference_no = $rlt['reference_no'];
					
					//$img_name = $this->save_image($img_string,$img_ext,'duty_slips',"Others_$reference_no");
					//$image_url = BASE_URL_IMG."images/duty_slips/".$img_name;
					
					mysqli_query($this->db, "UPDATE trip_details set trip_status = 'Trip Completed', end_location = '$end_location', ride_end_time = now(), end_km = '$end_km', estimated_distance = '$estimated_distance', garage_distance_from_drop = '$garage_distance_from_drop', estimated_garage_distance = '$estimated_garage_distance', estimated_garage_time = '$estimated_garage_time', driver_garage_reach_time = '$driver_garage_reach_time', calculated_trip_distance = '$calculated_trip_distance', calculated_garage_distance = '$garage_distance_from_drop', calculated_garage_time = '$calculated_garage_time', toll_tax = '$toll_tax', state_tax = '$state_tax', parking = '$parking', measured_garage_distance_from_pickup = '$measured_garage_distance_from_pickup' where md5(booking_id) = '$booking_id'");
					
					//result array
					$sql_r = mysqli_query($this->db, "SELECT b.id `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.trip_status, b.tour_type, b.driver_name, b.driver_contact, b.taxi_reg_no, tt.name `taxi_type_name`, a.corporate_name, c.name `city_name`, r.package_name, d.fcm_regid, td.firebase_key, td.start_km, td.garage_distance_from_pickup, td.garage_distance_from_drop, td.driver_start_time, td.driver_pickup_reach_time, td.ride_start_time, td.ride_end_time, td.start_km, td.end_km, td.estimated_garage_distance, td.start_km_from_garage, td.driver_garage_reach_time, td.start_location, td.end_location, td.toll_tax, td.state_tax, td.parking
					 from bookings `b` 
					 INNER JOIN admins `a` on b.admin_id = a.id
					 INNER JOIN taxi_types `tt` on b.taxi_type_id = tt.id
					 INNER JOIN rates `r` on b.rate_id = r.id 
					 INNER JOIN cities `c` on b.city_id = c.id 
					 INNER JOIN operator_drivers `d` on d.driver_contact = b.driver_contact 
					 INNER JOIN trip_details `td` on b.id = td.booking_id 
					 WHERE d.id = '$driver_id'and md5(b.id) = '$booking_id' LIMIT 1");
					
					$rlt_r = mysqli_fetch_array($sql_r,MYSQLI_ASSOC);
					
					$passengers = array();
						
					$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where md5(pb.booking_id) = '$booking_id'");
					
					while($rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC))
					{
						$fcm_regid = $rltp['fcm_regid'];
						
						$notification_data = array("booking_id"  => $booking_id ,"reference_no"=> $rlt['reference_no'],"spoc_name"   => $rlt['people_name'],"pickup_time" => date('d M Y H:i', strtotime($rlt['pickup_datetime'])),"pickup_from" => $rlt['pickup_location'],"drop_to" => $rlt['drop_location'], "status" => 'trip_completed', 'firebase_key' => $rlt['firebase_key'], "type" => "eta");
						$fcm = new FCM();
						$fcm->send_notification($fcm_regid, $notification_data, 'employee');
						$passengers[] = $rltp;
					}
					
					$rlt_r['Passengers'] = $passengers;
					
					$duty_slip_html  = $this->createDutySlipHTML($rlt_r);
					$duty_slip_url = $this->createPDF($rlt_r, $duty_slip_html);
					
					mysqli_query($this->db, "UPDATE bookings set trip_status = 'Trip Completed', duty_slip = '$duty_slip_url' where md5(id) = '$booking_id'");
					
						
					$result = array('access_token' => $token_id, 'Message'=>'Trip Completed', 'notification_for' => 'Trip Completed', 'status' => 'Trip Completed', 'status_color' => '#FE7F50', 'TripDetails' => $rlt);
					
					$success = array('success' => "1", "error" => "","response"=>$result);
					
					$this->response($this->json($success), 200);
					
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				//Add Invoice
				/*$start_km = $rlt['start_km'] - $rlt['garage_distance_from_pickup'];
				$end_km = $rlt['end_km'] + $rlt['garage_distance_from_drop'];
				
				mysqli_query($this->db,"INSERT into invoice (booking_id,tour_type,rate_id,taxi_model_id,pickup_date,pickup_time,
					drop_date,drop_time,hours_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,
					start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,
					extras,driver,base_rate,total_ex_tax,tax_rate,tax,total,taxivaxi_rate,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_tax_charge,
					rate_name,taxi_model_name,
					sub_total)
					VALUES ('$booking_id','$tour_type','$rate_id','$taxi_model_id','$pickup_date','$pickup_time',
					'$drop_date','$drop_time','$hours_done','$allowed_hrs','$extra_hours','$hour_rate','$extra_hours_charge',
					'$start_km','$end_km','$kms_done','$allowed_kms','$extra_kms','$km_rate','$extra_kms_charge',
					'$parking','$driver','$base_rate','$total_ex_tax','$tax_rate','$tax','$total','$taxivaxi_rate','$taxivaxi_charge','$taxivaxi_tax_rate','$taxivaxi_tax_charge',
					'$rate_name', '$taxi_model_name',
					'$sub_total')");*/
					
				
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function reviewUser()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			$rating = $this->_request['rating'];
			$comment = $this->_request['comment'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT id `booking_id` from bookings where md5(id) = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$db_request_id = $rlt['booking_id'];
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				mysqli_query($this->db, "INSERT INTO user_reviews (`booking_id`, `user_id`, `rating`, `comment`, `created`, `driver_id`) values ($db_request_id, (select people_id from people_bookings where id=$db_request_id),$rating,'$comment',now(),$driver_id)");
				
								
				$result = array('access_token' => $token_id, 'Message'=>'User Rated Successfully');
				
				$success = array('success' => "1", "error" => "","response"=>$result);
					
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function reviewDriver()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			$rating = $this->_request['rating'];
			$comment = $this->_request['comment'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT id `booking_id` from bookings where md5(id) = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$db_request_id = $rlt['booking_id'];
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				mysqli_query($this->db, "INSERT INTO user_reviews (`booking_id`, `user_id`, `rating`, `comment`, `created`, `driver_id`) values ($db_request_id, (select people_id from people_bookings where id=$db_request_id),$rating,'$comment',now(),$driver_id)");
				
								
				$result = array('access_token' => $token_id, 'Message'=>'User Rated Successfully');
				
				$success = array('success' => "1", "error" => "","response"=>$result);
					
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function confirmPayment()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			$ride_cost = $this->_request['ride_cost'];
			$is_paid_cash = $this->_request['is_paid_cash'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT tb.id `booking_id`, tb.reference_no, tb.prepaid_amount, ud.user_id, ud.contact_no `user_contact`, ud.gcm_regId, ud.name `user_name`, d.contact_no `driver_contact`, d.name `driver_name` from user_details `ud` inner join tour_bookings `tb` on ud.user_id = tb.user_id inner join drivers `d` on d.id = tb.driver_id where md5(tb.id) = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$req_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$db_request_id = $req_details['booking_id'];
					$prepaid_amount = $req_details['prepaid_amount'];
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				$due_payment = $ride_cost - $prepaid_amount;
				//Update tour_bookings
				
				if($is_paid_cash)
					mysqli_query($this->db, "update tour_bookings set status_id = 3, paid_by_cash = '$due_payment', modified = now() where id = $db_request_id");
				
				else
					mysqli_query($this->db, "update tour_bookings set status_id = 3, paid_online = '$due_payment', modified = now() where id = $db_request_id");
							
				$result = array('access_token' => $token_id, 'booking_id' => $booking_id, 'Message'=>'Payment Status Updated Successfully');
				
				$success = array('success' => "1", "error" => "","response"=>$result);
				
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function updateDriverLocation()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			$latitude = $this->_request['latitude'];	
			$longitude = $this->_request['longitude'];	
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT id `booking_id` from tour_bookings where md5(id) = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$db_request_id = $rlt['booking_id'];
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Invalid Request');
					$this->response($this->json($response),200);
				}
				
				if(!empty($db_request_id))
					mysqli_query($this->db, "INSERT INTO driver_location (`booking_id`, `latitude`, `longitude`) values ($db_request_id, '$latitude', '$longitude')");
				
								
				$result = array('access_token' => $token_id, 'Message'=>'Location Updated', 'request_id' => $request_id, 'latitude' => $latitude, 'longitude' => $longitude);
				
				$success = array('success' => "1", "error" => "","response"=>$result);
					
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		//Add Driver
		public function add()
		{
			$token_id = $this->_request['access_token'];	
			$operator_id = $this->checkOperator($token_id);
			$name = $this->_request['name'];
			$gender = $this->_request['gender'];
			$device_id = $this->_request['device_id'];
			$img_string = $this->_request['img_string'];
			$img_ext = $this->_request['img_ext'];
			$contact_no = $this->_request['contact_no'];
			$license_no = $this->_request['license_no'];
			$license_img_string = $this->_request['license_img_string'];
			$license_img_ext = $this->_request['license_img_ext'];
			$license_issuing_authority = $this->_request['license_issuing_authority'];
			$address_proof_img_string = $this->_request['address_proof_img_string'];
			$address_proof_img_ext = $this->_request['address_proof_img_ext'];
			$address = $this->_request['address'];
			$is_verified = $this->_request['is_verified'];
			$city_id = $this->_request['city_id'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "select id from drivers where license_no = '$license_no'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'This driver already exist');
					$this->response($this->json($response),200);
				}
				else  //else update with new values
				{
					$query = "INSERT into drivers (operator_id,name,gender,image,contact_no,device_id,license_no,license_issuing_authority,address, is_verified, city_id,created) values ('$operator_id','$name','$gender','$image','$contact_no','$device_id','$license_no','$license_issuing_authority','$address','$is_verified','$city_id',now())";
					//echo $query;
					mysqli_query($this->db, $query);
					$driver_id = mysqli_insert_id($this->db);
				}
				
				/*$email_body = "Dear $name,<br><br>Welcome to TaxiVaxi!<br><br>Your TaxiVaxi login details are as follows:<br><br>Username: $email<br>Password: $password<br><br>Best Regards,<br>TaxiVaxi Team";
				sendEmail($email,'Welcome to TaxiVaxi',$email_body);*/
				if($driver_id)
				{
					if($img_string && $img_ext)
						$img_name = $this->save_image($img_string,$img_ext,'drivers',$driver_id);
					if($license_img_string && $license_img_ext)
						$license_img = $this->save_image($license_img_string,$license_img_ext,'licenses',$driver_id);					if($address_proof_img_string && $address_proof_img_ext)
						$address_proof_img = $this->save_image($address_proof_img_string,$address_proof_img_ext,'address_proofs',$driver_id);
					mysqli_query($this->db, "UPDATE drivers set image = '$img_name', license_copy = '$license_img', address_proof = '$address_proof_img' where id = '$driver_id'");
					
					$result = array('access_token' => $token_id,'Message'=>'Driver Added Successfully');
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Driver Not Added Successfully');
					$this->response($this->json($response),200);
				}
				
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
			
		}
		
		public function edit()
		{
			$token_id = $this->_request['access_token'];	
			$operator_id = $this->checkOperator($token_id);
			$id = $this->_request['id'];
			$name = $this->_request['name'];
			$gender = $this->_request['gender'];
			$device_id = $this->_request['device_id'];
			$img_string = $this->_request['img_string'];
			$img_ext = $this->_request['img_ext'];
			$contact_no = $this->_request['contact_no'];
			$license_no = $this->_request['license_no'];
			$license_img_string = $this->_request['license_img_string'];
			$license_img_ext = $this->_request['license_img_ext'];
			$license_issuing_authority = $this->_request['license_issuing_authority'];
			$address_proof_img_string = $this->_request['address_proof_img_string'];
			$address_proof_img_ext = $this->_request['address_proof_img_ext'];
			$address = $this->_request['address'];
			$is_verified = $this->_request['is_verified'];
			$city_id = $this->_request['city_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "select id from drivers where license_no = '$license_no' and id != $id");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'The Driver With the Same License No. Already Exist');
					$this->response($this->json($response),200);
				}
				else  //else update with new values
				{
					if($img_string && $img_ext)
						$img_name = $this->save_image($img_string,$img_ext,'drivers',$id);
					if($license_img_string && $license_img_ext)
						$license_img = $this->save_image($license_img_string,$license_img_ext,'licenses',$id);
					if($address_proof_img_string && $address_proof_img_ext)
						$address_proof_img = $this->save_image($address_proof_img_string,$address_proof_img_ext,'address_proofs',$driver_id);
						
					$query = "UPDATE drivers set name = '$name', gender = '$gender',contact_no = '$contact_no',device_id='$device_id',license_no='$license_no',license_issuing_authority = '$license_issuing_authority', address = '$address',city_id='$city_id'";
					if($img_name)
						$query .= ",image = '$img_name'";
					if($license_img)
						$query .= ",license_copy = '$license_img'"; 
					if($address_proof_img)
						$query .= ",address_proof = '$address_proof_img'"; 
					$query .= " where id = $id";
					mysqli_query($this->db, $query);
				}
				
				$result = array('access_token' => $token_id,'Message'=>'Driver Edited Successfully');
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
			
		}

		public function delete()
		{
			$token_id = $this->_request['access_token'];	
			$operator_id = $this->checkOperator($token_id);
			$id = $this->_request['id'];
			
			try
			{
				$query = "DELETE from drivers where id = $id";
				mysqli_query($this->db, $query);
				
				$result = array('access_token' => $token_id,'Message'=>'Driver Deleted Successfully');
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
			
		}
		
		public function view()
		{
			$token_id = $this->_request['access_token'];	
			$operator_id = $this->checkOperator($token_id);
			$id = $this->_request['id'];
			
			try
			{
				$query = "SELECT d.id, d.name, d.gender, d.image, d.contact_no, d.license_no, d.license_copy,d.license_issuing_authority, d.address, d.address_proof, d.device_id, c.name `city`, d.is_verified from drivers `d` inner join cities `c` on d.city_id = c.id where d.id = $id";
				$sql = mysqli_query($this->db, $query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$result['image'] = BASE_URL."/drivers/".$result['image'];
					$result['license_copy'] = BASE_URL."/licenses/".$result['license_copy'];
					$result['address_proof'] = BASE_URL."/address_proofs/".$result['address_proof'];
					
					$driver_id = $result['id'];
					$sql2 = mysqli_query($this->db,"SELECT avg(cab_on_time+cab_condition+driver_behavior)/3 `rating` FROM `operator_reviews` WHERE booking_id in (select booking_id FROM tour_bookings WHERE driver_id = '$driver_id')");
					if(mysqli_num_rows($sql2) > 0)
					{
						$rt = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
						$result['rating'] = $rt['rating'];
					}
						
					$result = array('access_token' => $token_id,'Driver'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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
		
		public function getAll()
		{
			$token_id = $this->_request['access_token'];	
			$operator_id = $this->checkOperator($token_id);
			
			try
			{
				$query = "SELECT d.id, d.name, d.gender, d.image, d.contact_no, d.license_no, d.license_copy,d.license_issuing_authority, d.address, d.address_proof, d.device_id, c.name `city`, d.is_verified from drivers `d` inner join cities `c` on d.city_id = c.id where d.operator_id = $operator_id";
				$sql = mysqli_query($this->db, $query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$rlt['image'] = "http://taxivaxi.com/images/drivers/".$rlt['image'];
						$rlt['license_copy'] = "http://taxivaxi.com/images/licenses/".$rlt['license_copy'];
						$result['address_proof'] = BASE_URL."/address_proofs/".$result['address_proof'];
						
						$driver_id = $rlt['id'];
						$sql2 = mysqli_query($this->db,"SELECT avg(cab_on_time+cab_condition+driver_behavior)/3 `rating` FROM `operator_reviews` WHERE booking_id in (select booking_id FROM tour_bookings WHERE driver_id = '$driver_id')");
						if(mysqli_num_rows($sql2) > 0)
						{
							$rt = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
							$rlt['rating'] = $rt['rating'];
						}
						$result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'Drivers'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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
		
		public function getAllByCity()
		{
			$token_id = $this->_request['access_token'];	
			$operator_id = $this->checkOperator($token_id);
			$city_id = $this->_request['city_id'];	
			
			try
			{
				$query = "SELECT d.id, d.name, d.gender, d.image, d.contact_no, d.license_no, d.license_copy,d.license_issuing_authority, d.address, d.address_proof, d.device_id, c.name `city`, d.is_verified from drivers `d` inner join cities `c` on d.city_id = c.id where d.operator_id = '$operator_id' and d.city_id = '$city_id'";
				$sql = mysqli_query($this->db, $query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$rlt['image'] = "http://taxivaxi.com/images/drivers/".$rlt['image'];
						$rlt['license_copy'] = "http://taxivaxi.com/images/licenses/".$rlt['license_copy'];
						$rlt['address_proof'] = BASE_URL."/address_proofs/".$rlt['address_proof'];
						
						$driver_id = $rlt['id'];
						$sql2 = mysqli_query($this->db,"SELECT avg(cab_on_time+cab_condition+driver_behavior)/3 `rating` FROM `operator_reviews` WHERE booking_id in (select booking_id FROM tour_bookings WHERE driver_id = '$driver_id')");
						if(mysqli_num_rows($sql2) > 0)
						{
							$rt = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
							$rlt['rating'] = $rt['rating'];
						}
						$result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'Drivers'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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
		
		public function getDriverRatings()
		{
			$token_id = $this->_request['access_token'];	
			$operator_id = $this->checkOperator($token_id);
			$driver_id = $this->_request['driver_id'];	
			
			try
			{
				$query = "SELECT tb.id `booking_id`, tb.reference_no, or.cab_on_time, or.cab_condition, or.driver_behavior, or.feedback from tour_bookings `tb` inner join operator_reviews `or` on tb.id = or.booking_id where tb.driver_id = '$driver_id'";
				
				$sql = mysqli_query($this->db, $query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
				
						$result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'DriverRatings'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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
		
		public function getDriverBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator_id = $this->checkOperator($token_id);
			$driver_id = $this->_request['driver_id'];	
			
			try
			{
				$query = "SELECT tb.id `booking_id`, tb.reference_no, tb.days, tb.hours, ud.user_id, ud.contact_no `user_contact`, ud.gcm_regId, ud.name `user_name`, tb.pickup_datetime, tb.pickup_location, tb.status_id, tb.tour_type, tb.cities from user_details `ud` inner join tour_bookings `tb` on ud.user_id = tb.user_id inner join drivers `d` on d.id = tb.driver_id where tb.driver_id = '$driver_id' order by tb.pickup_datetime desc";
				
				$sql = mysqli_query($this->db, $query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$status_id = $rlt['status_id'];
						
						switch($rlt['tour_type'])
						{
							case 0:
							{
								$rlt['tour_type'] = "Local";
								break;
							}
							case 1:
							{
								$rlt['tour_type'] = "One Way";
								break;
							}
							case 2:
							{
								$rlt['tour_type'] = "Round Trip";
								break;
							}
							case 3:
							{
								$rlt['tour_type'] = "Multi City";
								break;
							}
						}
						
						switch($status_id)
						{
							case 1:
							{
								$rlt['status'] = "Booked";
								$rlt['status_color'] = "#FE4202";
								break;
							}
							case 2:
							{
								$rlt['status'] = "Confirmed";
								$rlt['status_color'] = "#6301D4";
								break;
							}
							case 3:
							{
								$rlt['status'] = "Paid";
								$rlt['status_color'] = "#008000";
								break;
							}
							case 4:
							{
								$rlt['status'] = "On Ride";
								$rlt['status_color'] = "#FE7F50";
								break;
							}
							case 5:
							{
								$rlt['status'] = "Completed";
								$rlt['status_color'] = "#99CC31";
								break;
							}
							case 6:
							{
								$rlt['status'] = "Cancelled";
								$rlt['status_color'] = "#FE0000";
								break;
							}
							case 7:
							{
								$rlt['status'] = "Rejected";
								$rlt['status_color'] = "#C23621";
								break;
							}	
							case 8:
							{
								$rlt['status'] = "Driver Assigned";
								$rlt['status_color'] = "#6301D4";
								break;
							}
						}
						$result[] = $rlt;
					}	
					$result = array('access_token' => $token_id,'DriverBookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		private function uploadDutySlip()
		{
			$token_id = $this->_request['access_token'];	
			$driver_id = $this->checkDriverAuth($token_id);
			$booking_id = $this->_request['booking_id'];
			
			// Request Parameters 
			$img_string = $this->_request['img_string'];
			$img_ext = $this->_request['img_ext'];
			
			try
			{
				$img_name = $this->save_image($img_string,$img_ext,'duty_slips/drivers',$booking_id);
				$img_url = BASE_IMG_URL."duty_slips/drivers/".$img_name;
				$query = "UPDATE bookings set duty_slip = '$img_url' where reference_no = '$booking_id'";
				mysqli_query($this->db, $query);
				
				
				$result = array('booking_id' => $booking_id, 'duty_slip' => $img_url);
				$result = array('access_token' => $token_id,'booking'=>$result);
				$success = array('success' => "1", 'message' => "Duty Slip uploaded successfully", 'error' => "","response"=>$result);
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		public function checkDriverAuth($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			if(empty($token_id))
			{
				$response = array('success' => "0", 'error' => "Access Token Invalid");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "select driver_id from drivers_access_tokens where access_token = '$token_id' LIMIT 1");
				if(mysqli_num_rows($sql) > 0)
				{
					$driver = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$driver_id = $driver['driver_id'];
					return $driver_id;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}
		
		public function checkAuth($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			if(empty($token_id))
			{
				$response = array('success' => "0", 'error' => "Access Token Invalid");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "select id from admins where token_id = '$token_id' LIMIT 1");
				if(mysqli_num_rows($sql) > 0)
				{
					$user = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$user_id = $user['id'];
					return $user_id;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}
		
		public function checkOperator($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			if(empty($token_id))
			{
				$response = array('success' => "0", 'error' => "Access Token Invalid");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "select id from taxi_operators where token_id = '$token_id' or web_token_id = '$token_id' LIMIT 1");
				if(mysqli_num_rows($sql) > 0)
				{
					$operator = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$operator_id = $operator['id'];
					return $operator_id;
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
			$output_path = BASE_IMG_PATH.$folder_name."/".$img_name;
			$output = base64_to_image($base64_string,$output_path);
			return $img_name; //return image name to save in database
		}
		
		private function test_save_image()
		{
			$img_string = $this->_request['img_string'];
			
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