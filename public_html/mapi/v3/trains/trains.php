<?php
    ini_set('memory_limit', '-1');
    header("Access-Control-Allow-Origin: *");
    error_reporting(E_ERROR | E_PARSE);
    //require_once('../tcpdf/tcpdf.php');
    include "../common.php";
    include "mail_templates.php";
    // include "ct_mail_templates.php";
    include "updated_ct_mail_templates.php";
    require_once("../db.php");
    include "../GCM.php";
    include "../FCM.php";
	require_once("../Rest.inc.php");
	require_once('../phpMailer/class.phpmailer.php');

	define("BASE_URL_IMG","https://corporate.taxivaxi.com/images/");
	define("BASE_URL","https://corporate.taxivaxi.com/");
    define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 8788490327");
	define("TAXIVAXI_TRAIN_NUMBER", "8788490327, 9971994364");
	define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
	define("TAXIVAXI_BUS_TRAIN_EMAILS", "jana.shinde@taxivaxi.in");

	class TRAINS extends REST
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
			$output_path = "/home3/taxvaxin/public_html/business/images/hotel_vouchers/";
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

		private function getAllStations()
		{
			$token_id = $this->_request['access_token'];
			//$admin_id = $this->checkTaxivaxiAdmin($token_id);

			try
			{
				$query = "SELECT id, station_name, station_code from railway_stations";
				$sql = mysqli_query($this->db,$query);
				if(mysqli_num_rows($sql) > 0)
				{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'Stations'=>$result);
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

	//----------------------------------Bookings-Company Admin------------------------------//

		


//*********************************************************************************************************************//
													//SPOCS
		//**************************************************************************************************//


		//----------------------------------Spoc - Profile------------------------------//


    //Get All SPOC's Bookings with Details
    private function getAllSpocTrainBookings()
    {
            $token_id = $this->_request['access_token'];
            $spoc_id = $this->checkSpoc($token_id);
            $page_no = $this->_request['page_no'];
            $booking_type = $this->_request['booking_type'];

            if(empty($page_no))
                            $page_no = 1;

            $limit_from = ($page_no - 1) * 10;

            $next_limit_from = $page_no * 10;

            $has_more_bookings = '0';

            try
            {
                    $query = "SELECT b.id,b.created_type,u.user_name as spoc_name, u.user_contact, b.reference_no, b.from_city, b.to_city, b.date_of_journey, 
                        b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi, 
                        b.status_spoc `status_user`,b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, 
                        b.is_invoice, i.created `invoice_created`, b.assessment_code
                        from train_bookings `b`
                        left join users `u` on b.user_id = u.id
                        left join train_invoice `i` on b.invoice_id = i.id
                        where b.user_id = '$spoc_id'";

                    switch($booking_type)
                    {
                            case 'current':
                            {
                                    $query .= " AND (b.date_of_journey BETWEEN NOW() AND DATE_ADD(b.date_of_journey, INTERVAL 1 DAY)) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3)";
                                    break;
                            }
                            case 'upcoming':
                            {
                                    $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                                    break;
                            }
                            case 'archived':
                            {
                                    $query .= " AND b.date_of_journey < DATE_ADD(NOW(), INTERVAL 1 DAY) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                                    break;
                            }
                            case 'rejected':
                            {
                                    $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                                    break;
                            }
                    }

                    $query2 = $query." ORDER BY b.id desc LIMIT $next_limit_from,10";
                    $query .= " ORDER BY b.id desc LIMIT $limit_from,10";


                    $result = array();

                    $sql2 =  mysqli_query($this->db,$query2);
                    if(mysqli_num_rows($sql2) > 0)
                    {
                            $has_more_bookings = '1';
                    }

                    $sql   = mysqli_query($this->db,$query);

                    if(mysqli_num_rows($sql) > 0)
                    {
                            while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
                            {
                                    $rlt['is_cancel_allowed'] = '0';
                                    $booking_id = $rlt['id'];

                                    //$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
                                    //$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
                                    //$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));

                                    $sql2 = mysqli_query($this->db, "SELECT p.id, p.people_cid, p.people_name, p.people_contact, p.people_email, ptb.seat_no, ptb.coach_no
                                            from people `p`
                                            left join people_train_bookings `ptb` on ptb.people_id = p.id
                                            where ptb.booking_id = '$booking_id'");
                                    $employee_details = array();
                                    if(mysqli_num_rows($sql2) > 0)
                                    {
                                            while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
                                            {
                                                    $employee_details[] = $rlt2;
                                            }
                                    }
                                    $rlt['People'] = $employee_details;
                                    $rlt['taxivaxi_contact'] = TAXIVAXI_TRAIN_NUMBER;
                                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                                    $status_taxivaxi      = $rlt['status_auth_taxivaxi'];
                                    $status_spoc          = $rlt['status_user'];
                                    $status_employee      = $rlt['status_employee'];
                                    $status_taxivaxi_color= '#022579';

                                    $status_auth1         = $rlt['status_auth1'];
                                    $status_auth2         = $rlt['status_auth2'];

                                    $status_company       = '';
                                    $status_company_color = '#022579';

                                    if($booking_type == 'upcoming' && $status_auth_taxivaxi == '0')
                                            $rlt['is_cancel_allowed'] = 1;

                                    if($status_spoc == '2'){
                                            $status_company       = 'Cancelled | SPOC';
                                            $status_company_color = '#DC040E';
                                    }elseif($status_employee == '2'){
                                            $status_company       = 'Cancelled | Employee';
                                            $status_company_color = '#DC040E';
                                    }
                                    elseif($status_auth1 == '0' && $status_auth2 == '0'){
                                            $status_company       = 'Pending | Approver';
                                            $status_company_color = '#F95705';
                                    }
                                    elseif($status_auth1 == '2' || $status_auth2 == '2'){
                                            $status_company       = 'Rejected | Approver';
                                            $status_company_color = '#DC040E';
                                    }
                                    else
                                    {
                                            $status_company       = 'Approved';
                                            $status_company_color = '#089845';
                                    }

                                    switch($status_taxivaxi){
                                            case '0':
                                            {
                                                    $status_taxivaxi       = 'Pending';
                                                    $status_taxivaxi_color = '#F95705';
                                                    break;
                                            }
                                            case '1':
                                            {
                                                    $status_taxivaxi       = 'Accepted';
                                                    $status_taxivaxi_color = '#022579';
                                                    break;
                                            }
                                            case '2':
                                            {
                                                    $status_taxivaxi       = 'Rejected';
                                                    $status_taxivaxi_color = '#DC040E';
                                                    break;
                                            }
                                            case '3':
                                            {
                                                    $status_taxivaxi       = 'Assigned';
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


                    if(count($result) > 0)
                    {
                            $result = array('access_token'=> $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
                            $success = array('success' => "1","error"   => "","response"=> $result);
                            $this->response($this->json($success), 200);
                    }
                    else
                    {
                            $response = array('success'=> "0",'error'  => 'No Result Found','spoc_id'=> $spoc_id);
                            $this->response($this->json($response),200);
                    }
            }
            catch (Exception $e)
            {
                    $response = array('success' => "0", 'error' => $e->getMessage());
                    $this->response($this->json($response),200);
            }
    }

		//Get All Employee's Bookings with Detaiils
		private function getAllEmployeeTrainBookings()
		{
			$token_id = $this->_request['access_token'];
			$people_id = $this->checkEmployee($token_id);
			$type = $this->_request['type'];

			try
			{
				switch($type)
				{
					case '1':  //Active Assigned
					{
						$query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from train_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_train_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join train_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND (NOW() > tb.date_of_journey AND NOW() < DATE_ADD(tb.date_of_journey, INTERVAL 24 HOUR))
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_auth1 != 2 AND tb.status_auth2 != 2 AND tb.status_auth_taxivaxi = 3
						order by tb.id desc";
						break;
					}
					case '2':  //Active 
					{
						$query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from train_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_train_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join train_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND tb.date_of_journey > NOW()
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_auth1 != 2 AND tb.status_auth2 != 2 AND tb.status_auth_taxivaxi != 2
						order by tb.id desc";
						break;
					}
					case '3':  //Archived
					{
						$query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from train_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_train_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join train_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						and tb.is_invoice = 0
						AND tb.date_of_journey <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_auth1 != 2 AND tb.status_auth2 != 2 AND tb.status_auth_taxivaxi != 2
						order by tb.id desc";
						break;
					}
					case '4':  //Cancelled
					{
						$query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from train_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_train_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join train_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						and tb.is_invoice = 0
						and (tb.status_spoc = 2 OR tb.status_employee = 2 OR tb.status_auth1 = 2 OR tb.status_auth2 = 2 OR tb.status_auth_taxivaxi = 2)
						order by tb.id desc";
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
				// 		$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
				// 		$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
				// 		$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));
						
						$status_spoc = $rlt['status_spoc'];
						$status_employee = $rlt['status_employee'];
						$status_auth1 = $rlt['status_auth1'];
						$status_auth2 = $rlt['status_auth2'];
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

						if($status_auth_taxivaxi == '0')
							$rlt['is_cancel_allowed']  = 1;
						else
							$rlt['is_cancel_allowed']  = 0;

						$status_company = 'NA';
						$status_taxivaxi = 'NA';

						if($status_spoc == '2')
							$status_company = "Cancelled | SPOC";
						if($status_employee == '2')
							$status_company = "Cancelled | Employee";
						elseif($status_auth1 == '0' && $status_auth2 == '0')
							$status_company = 'Pending for Approval';
						elseif($status_auth1 == '1' || $status_auth2 == '1')
							$status_company = 'Approved';
						elseif($status_auth1 == '2' || $status_auth2 == '2')
							$status_company = 'Rejected | Approver';

						if($status_auth_taxivaxi == '0')
							$status_taxivaxi = 'Pending';
						if($status_auth_taxivaxi == '1')
							$status_taxivaxi = 'Accepted';
						if($status_auth_taxivaxi == '2')
							$status_taxivaxi = 'Rejected';
						if($status_auth_taxivaxi == '3')
							$status_taxivaxi = 'Assigned';

						$rlt['status_company'] = $status_company;
						$rlt['status_tv'] = $status_taxivaxi;

						$booking_id = $rlt['id'];
						$sql2 = mysqli_query($this->db, "SELECT p.*, pb.coach_no, pb.seat_no from people `p` inner join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
						$employee_details = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$emp_id = $rlt2['id'];
								if($emp_id == $people_id)
								{
									$rlt['seat_number'] = $rlt2['seat_no'];
									$rlt['coach_number'] = $rlt2['coach_no'];
								}
								$employee_details[] = $rlt2;
							}
						}
						$rlt['People'] = $employee_details;
						array_push($result, $rlt);
					}

					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $spoc_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}


		//Add Train Booking
		public function addTrainBooking()
		{
			$token_id = $this->_request['access_token'];
			//Spoc Id
			$spoc_id = $this->checkSpoc($token_id);
			$admin_id = intval($this->_request['admin_id']);
			$group_id = intval($this->_request['group_id']);
			$subgroup_id = intval($this->_request['subgroup_id']);
			$has_single_employee = $this->_request['has_single_employee'];
			$ass_code = $this->_request['ass_code'];
			$reason_booking = mysqli_escape_string($this->db,$this->_request['reason_booking']);
			$from_city = mysqli_escape_string($this->db,$this->_request['from_city']);
        	$to_city = mysqli_escape_string($this->db,$this->_request['to_city']);
        	$time_range = $this->_request['time_range'];
        	$pickup_datetime_from = explode("::", $time_range)[1];
        	$pickup_datetime_to = explode("::", $time_range)[0];
        	//$date_of_journey = explode(" ",$pickup_datetime_from)[0];
        	$date_of_journey = $pickup_datetime_from;
        	$coach_type_priority_1 = $this->_request['coach_type_priority_1'];
        	$coach_type_priority_2 = $this->_request['coach_type_priority_2'];
        	$coach_type_priority_3 = $this->_request['coach_type_priority_3'];
        	$boarding_point = mysqli_escape_string($this->db,$this->_request['boarding_point']);
        	$no_of_seats = $this->_request['no_of_seats'];
        	$preferred_trains = $this->_request['preferred_trains'];
        	$assessment_city = $this->_request['assessment_city'];
        	
        	$is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        	$i = 1;
			$a_id = array();
			$a_contact = array();
			$a_age = array();
			$a_gender = array();
			$a_id_proof_type = array();
			$a_id_proof_no = array();

			if($has_single_employee == '1')
			{
				$sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");
				$rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC);
				array_push($a_id,$rltp['id']);
				array_push($a_contact,$rltp['people_contact']);
				array_push($a_age,$rltp['age']);
                array_push($a_gender,$rltp['gender']);
                array_push($a_id_proof_type,$rltp['id_proof_type']);
                array_push($a_id_proof_no,$rltp['id_proof_no']);
			}
			else
			{
				for($i; $i<=(int)$no_of_seats; $i++)
	            {
	            	array_push($a_id,$this->_request['employee_id_'.$i]);
	                array_push($a_contact,$this->_request['employee_contact_'.$i]);
	                array_push($a_age,$this->_request['age_'.$i]);
	                array_push($a_gender,$this->_request['gender_'.$i]);
	                array_push($a_id_proof_type,$this->_request['id_proof_type_'.$i]);
	                array_push($a_id_proof_no,$this->_request['id_proof_no_'.$i]);
	            }
			}
			

        	if(strtotime($pickup_datetime_to) < strtotime($pickup_datetime_from))
        	{
				$response = array('success' => "0", 'error' => 'Please select proper date range. To Datetime cannot be less than From Datetime');
				$this->response($this->json($response),200);
			}

			$sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
			$rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
			$has_auth_level = $rlt_auth_check['has_auth_level'];
			$corporate_code = $rlt_auth_check['corporate_code'];
			if($has_auth_level == '1')
			{
				$auth_1_status = '0';
				$auth_2_status = '0';
				$auth_accept_timing = '0000-00-00 00:00:00';
			}
			else
			{
				$auth_1_status = '1';
				$auth_2_status = '0';
				$auth_accept_timing = date('Y-m-d H:i:s',time());
			}

        	$query = "INSERT into train_bookings (admin_id, group_id, subgroup_id,
				user_id, from_city, to_city, time_range,date_of_journey, coach_type_priority_1, coach_type_priority_2, coach_type_priority_3, preferred_trains, boarding_point, no_of_seats,
				assessment_code, reason_of_booking,booking_datetime, created, modified,	status_auth1, status_auth2,assessment_city)
				VALUES
				('$admin_id', '$group_id', '$subgroup_id','$spoc_id', '$from_city', '$to_city', '$time_range','$date_of_journey','$coach_type_priority_1', '$coach_type_priority_2', '$coach_type_priority_3', '$preferred_trains', '$boarding_point', $no_of_seats,'$ass_code', '$reason_booking',now(), now(), now(),'$auth_1_status', '$auth_2_status','$assessment_city')";

			  if (!mysqli_query($this->db,$query))
			  {
				  $response = array('success' => "0", 'error' => mysqli_error($this->db));
				  $this->response($this->json($response),200);
			  }

			  $booking_id = mysqli_insert_id($this->db);
			  
			  $query = "UPDATE train_bookings set
	           created_by = '$spoc_id',created_type ='spoc',is_app_web ='2',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
              mysqli_query($this->db, $query);
            
			  $reference_no = "TV".$corporate_code."TRN".$booking_id;
	          try
	          {
	                $query = "UPDATE train_bookings set reference_no = '$reference_no' where id = '$booking_id'";
					mysqli_query($this->db, $query);
			  }
			  catch(Exception $e)
			  {
					$response = array('success' => "0", 'error' => $e->getMessage());
					$this->response($this->json($response),200);
			  }


			  for($i=0;$i<$no_of_seats;$i++)
			  {
					$eid = $a_id[$i];
					$econtact = $a_contact[$i];
					$e_age = $a_age[$i];
					$e_gender = $a_gender[$i];
					$e_id_proof_type = $a_id_proof_type[$i];
					$e_id_proof_no = $a_id_proof_no[$i];
					//Update Contact No of OEs
					$q = "UPDATE people set people_contact = '$econtact',age = '$e_age',gender = '$e_gender',id_proof_type = '$e_id_proof_type',id_proof_no = '$e_id_proof_no' where id = '$eid'";
					mysqli_query($this->db, $q);

					//Insert into people_bookings
					$q = "INSERT into people_train_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
					mysqli_query($this->db, $q);
			  }

				$sql = mysqli_query($this->db,"select b.*,ssi.sender_id `sms_sender_id`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`, sga.fcm_regid `approver1_regid`, ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`, ga.fcm_regid `approver2_regid` ,a.is_sms_sent,a.is_whatsapp_sent
				from train_bookings `b`
				left join users `u` on b.user_id = u.id
				left join `groups` `g` on b.group_id = g.id
				left join group_authenticater `ga` on ga.id = g.authenticater_id
				left join subgroups `sg` on b.subgroup_id = sg.id
				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				left join admins `a` on b.admin_id = a.id
				left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id 
				where b.id = '$booking_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$oes = array();
					$sql2 = mysqli_query($this->db,"select p.* from people `p` inner join people_train_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
					while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
					{
						$oes[] = $rlt2;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => "Booking Not Added");
					$this->response($this->json($response),200);
				}

				$booking_details['booking_id'] = $booking_details['reference_no'];
				$ref_no = $booking_details['reference_no'];
				$sms_sender_id = $booking_details['sms_sender_id'];
				
				$is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
		        
		        if ($has_auth_level == '1') {
            
                    $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['people_email'])) {
                            $cc_emails[] = $oe['people_email'];
                        }
                    }
                    $cc_emails = implode(',', $cc_emails);
            
                    //Communication to Approver 1 and Approver 2
                    if ($send_email == 1) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = trainBookingCreatedToApprover($booking_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$booking_details['approver2_email'], "$ref_no | Train Booking Need Approval ", $mail_body,"", "bus-train@cotrav.co","","","");
        
                            $mail_body = trainBookingCreatedToApprover($booking_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$booking_details['approver1_email'], "$ref_no | Train Booking Need Approval ", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            
                            if(!empty($email_content_details['cc_emails']))
                                $cc_emails .= ',' . $email_content_details['cc_emails'];
                            else
                                $cc_emails .= ',' . $booking_details['email'];
                                
                            $mail_body = cttrainBookingCreatedToApprover($booking_details, $oes,'Approver 2',$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver2_email'], "$ref_no | Train Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails,"","");
        
                            $mail_body = cttrainBookingCreatedToApprover($booking_details, $oes,'Approver 1',$email_content_details);
                            if($booking_details['approver2_email'] != $booking_details['approver1_email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver1_email'], "$ref_no | Train Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails,"","");
                        }
                        
                    }

                    if ($send_sms == 1) {
                        //sms to approver 2
                        if ($sms_sender_id == 'TXIVXI'){
                            $template_name = "Train Booking To Approve"; 
                        
                           
                            $placeholders = [
                                'name' => $booking_details['approver2_name'],
                                'reference_no' => $booking_details['reference_no'],
                                'from_city' => $booking_details['from_city'],
                                'to_city' => $booking_details['to_city'],
                                'date_of_journey' => $booking_details['date_of_journey'],
                                'taxivaxi_number' => TAXIVAXI_BUS_TRN_NUMBER
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $booking_details['approver2_name'],
                                'placeholders' => $placeholders
                            ];
                            
                            //approver 1
                            $placeholders = [
                                'name' => $booking_details['approver1_name'],
                                'reference_no' => $booking_details['reference_no'],
                                'from_city' => $booking_details['from_city'],
                                'to_city' => $booking_details['to_city'],
                                'date_of_journey' => $booking_details['date_of_journey'],
                                'taxivaxi_number' => TAXIVAXI_BUS_TRN_NUMBER
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $booking_details['approver1_name'],
                                'placeholders' => $placeholders
                            ];
                            
                        }else if ($sms_sender_id == 'COTRAV'){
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
                            
                            //approver 1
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
                            
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            
                            $regards = $email_content_details['regards'];
                            
                            
                            if($is_whatsapp_sent){
                            
                                // $dynamicData2 = [$approver2,$refno,'Train'];
                                $dynamicData2 = [$approver2,$refno,'Train',$regards];
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                                
                                if($approver2contact != $approver1contact)
                                    // $dynamicData1 = [$approver1,$refno,'Train'];
                                    $dynamicData1 = [$approver1,$refno,'Train',$regards];
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                                
                            }
                            
                            
                        }                     
                        
                        // $m = "Dear " . $booking_details['approver2_name'] . ",\n\nWe have received a train booking with id " . $booking_details['reference_no'] . ".\nWe request you to take appropriate action on the same.\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                        // sendSMS($booking_details['approver2_contact'], $m);
        
                        // $m = "Dear " . $booking_details['approver1_name'] . ",\n\nWe have received a train booking with id " . $booking_details['reference_no'] . ".\nWe request you to take appropriate action on the same.\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                        // sendSMS($booking_details['approver1_contact'], $m);
                    }
                }else{
        				     //Communication to Spoc
                            if ($send_email == '1') {
                                if ($sms_sender_id == 'TXIVXI'){
                                    $mail_body = trainBookingCreatedToSPOC($booking_details, $oes);
                                    $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | New Train Booking ", $mail_body,"", "bus-train@cotrav.co","","","");
                                }else if ($sms_sender_id == 'COTRAV'){
                                    $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                                    $mail_body = cttrainBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                                    
                                    if(empty($email_content_details['cc_emails']))
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | New Train Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }
                            }
                        
                            foreach ($oes as $oe) {
                                if ($send_email == 1) {
                                    if ($sms_sender_id == 'TXIVXI'){
                                        $mail_body = trainBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                         $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | New Train Booking ", $mail_body,"", "bus-train@cotrav.co","","","");
                                    }else if ($sms_sender_id == 'COTRAV'){
                                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                                        $mail_body = cttrainBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                        
                                        if(empty($email_content_details['cc_emails'])){
                                            if($oe['people_email'] != $booking_details['email'])
                                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | New Train Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                        }else{
                                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | New Train Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                        }
                                    }
                                    
                                }
                                // if ($send_sms == 1) {
                                //     // if($has_auth_level == '0'){
                                //     //     if ($sms_sender_id == 'COTRAV'){
                                //     //         $template_name = "booking_received"; 
                                //     //         $placeholders = [
                                //     //             'name' => $oe['people_name'],
                                //     //             'reference_no' => $booking_details['reference_no'],
                                //     //         ];
                                //     //         $sms_nodes[] = [
                                //     //             'template_name' => $template_name,
                                //     //             'contact_no' => $oe['people_contact'],
                                //     //             'placeholders' => $placeholders
                                //     //         ];
                                            
                                //     //     }
                                //     // }
                                //     // else{
                                //     //     if ($sms_sender_id == 'COTRAV'){
                                //     //         $template_name = "booking_pending_for_approval"; 
                                //     //         $placeholders = [
                                //     //             'name' => $oe['people_name'],
                                //     //             'reference_no' => $booking_details['reference_no'],
                                //     //         ];
                                //     //         $sms_nodes[] = [
                                //     //             'template_name' => $template_name,
                                //     //             'contact_no' => $oe['people_contact'],
                                //     //             'placeholders' => $placeholders
                                //     //         ];
                                            
                                //     //     }
                                //     // }
                                // }
                                //sms to employee
                                /* if($has_auth_level == '0')
                                  {
                                  if($send_sms == 1)
                                  {
                                  $m = "Dear ".$oe['people_name'].",\n\nYour Train Booking is created.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
                                  sendESMS($oe['people_contact'], $m);
                                  }
                                  } */
                            }
        				}
				
				
                if ($has_auth_level == '0') {
            
                    if ($sms_sender_id == 'COTRAV'){
                        if($admin_id != '1' && $admin_id != '76')
    
                        {
    
                            $ref_no = $booking_details['reference_no'];
                            $dynamicData = ['train',$ref_no];
    
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
    
                        }
                    }
                    
                    if ($send_email == 1) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $m = "New Train Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Coach Type: " . $booking_details['coach_type_priority_1'] . "<br><br>TaxiVaxi";
        
                            $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Train Booking " , $m,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $m = "New Train Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Coach Type: " . $booking_details['coach_type_priority_1'] . "<br><br>Cotrav";

                             $this->sendAsyncEmail("sendCotravEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Train Booking " , $m,"", "bus-train@cotrav.co","","","");
                        }
                        
                    }
                }
				
				newsmstemplatefunction($sms_nodes,$sms_sender_id);
				$result = array('access_token' => $token_id,'Message'=>"Booking $ref_no Added Successfully",'booking_id'=>$ref_no,'BookingDetails' => $booking_details,'NotificationData' => $notification_data);
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
		}


		//----------------------------------People -Dashboard------------------------------//





		//*********************************************************************************************************************//
													//Group Auth (Level 2)
		//**************************************************************************************************//

		//Get All Authone's Bookings with Details   (Only Those Accepted by Level 1)
		private function getAllAuthtwoTrainBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkAuthtwo($token_id);
			$page_no = $this->_request['page_no'];
			$booking_type = $this->_request['booking_type'];
			
			if(empty($page_no))
					$page_no = 1;
					
			$limit_from = ($page_no - 1) * 10;
			
			$next_limit_from = $page_no * 10;
			
			$has_more_bookings = '0';

			try
			{
				$query = "SELECT b.id,b.created_type, b.reference_no, b.from_city, b.to_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi, u.user_name, u.user_contact, b.status_spoc `status_user`, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, i.created `invoice_created`, b.booking_datetime, b.auth_accept_time
							from train_bookings `b`
							left join users `u` on b.user_id = u.id
							left join train_invoice `i` on b.invoice_id = i.id
							where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')";
							
				switch($booking_type)
				{
					case 'approved':
					{
						$query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
						break;
					}
					case 'unapproved':
					{
						$query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
						break;
					}
					case 'archived':
					{
						$query .= " AND b.date_of_journey < NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
						break;
					}
					case 'rejected':
					{
						$query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
						break;
					}
				}
				
				$query2 = $query." ORDER BY b.id desc LIMIT $next_limit_from,10";
				$query .= " ORDER BY b.id desc LIMIT $limit_from,10";
				
							
				$result = array();
				
				$sql2 =  mysqli_query($this->db,$query2);
				if(mysqli_num_rows($sql2) > 0)
				{
					$has_more_bookings = '1';
				}
				
				$sql   = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$booking_id = $rlt['id'];
						
				// 		$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
				// 		$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
				// 		$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));
						
						$sql2 = mysqli_query($this->db, "SELECT id, people_name, people_contact from people where id in (SELECT people_id from people_train_bookings where booking_id = '$booking_id')");
						$employee_details = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$employee_details[] = $rlt2;
							}
						}
						$rlt['People'] = $employee_details;
						$rlt['taxivaxi_contact'] = TAXIVAXI_TRAIN_NUMBER;
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi      = $rlt['status_auth_taxivaxi'];
						$status_spoc          = $rlt['status_user'];
						$status_employee      = $rlt['status_employee'];
						$status_taxivaxi_color= '#022579';

						$status_auth1         = $rlt['status_auth1'];
						$status_auth2         = $rlt['status_auth2'];

						$status_company       = '';
						$status_company_color = '#022579';
						
						if($status_spoc == '2'){
							$status_company       = 'Cancelled | SPOC';
							$status_company_color = '#DC040E';
						}
						elseif($status_employee == '2'){
							$status_company       = 'Cancelled | Employee';
							$status_company_color = '#DC040E';
						}
						elseif($status_auth1 == '0' && $status_auth2 == '0'){
							$status_company       = 'Pending | Approver';
							$status_company_color = '#F95705';
						}
						elseif($status_auth1 == '2' || $status_auth2 == '2'){
							$status_company       = 'Rejected | Approver';
							$status_company_color = '#DC040E';
						}
						else
						{
							$status_company       = 'Approved';
							$status_company_color = '#089845';
						}

						switch($status_taxivaxi){
							case '0':
							{
								$status_taxivaxi       = 'Pending';
								$status_taxivaxi_color = '#F95705';
								break;
							}
							case '1':
							{
								$status_taxivaxi       = 'Accepted';
								$status_taxivaxi_color = '#022579';
								break;
							}
							case '2':
							{
								$status_taxivaxi       = 'Rejected';
								$status_taxivaxi_color = '#DC040E';
								break;
							}
							case '3':
							{
								$status_taxivaxi       = 'Assigned';
								$status_taxivaxi_color = '#089845';
								break;
							}
						}
						
						
						$people = array();
						$sql2 = mysqli_query($this->db, "SELECT * from people `p` left join people_train_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
						while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
						{
							array_push($people,$rlt2);
						}
						$rlt['People'] = $people;
						
						
						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						$rlt['booking_type'] = $booking_type;
						array_push($result, $rlt);
					}
				}

				
				if(count($result) > 0)
				{
					$result = array('access_token'=> $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		


		private function getAllAuthoneTrainBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkAuthone($token_id);
			$page_no = $this->_request['page_no'];
			$booking_type = $this->_request['booking_type'];
			
			if(empty($page_no))
					$page_no = 1;
					
			$limit_from = ($page_no - 1) * 10;
			
			$next_limit_from = $page_no * 10;
			
			$has_more_bookings = '0';

			try
			{
				$query = "SELECT b.id,b.created_type, b.reference_no, b.from_city, b.to_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi, u.user_name, u.user_contact, b.status_spoc `status_user`, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, i.created `invoice_created`, b.booking_datetime, b.auth_accept_time
							from train_bookings `b`
							left join users `u` on b.user_id = u.id
							left join train_invoice `i` on b.invoice_id = i.id
							where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')";
							
				switch($booking_type)
				{
					case 'approved':
					{
						$query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
						break;
					}
					case 'unapproved':
					{
						$query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
						break;
					}
					case 'archived':
					{
						$query .= " AND b.date_of_journey < NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
						break;
					}
					case 'rejected':
					{
						$query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
						break;
					}
				}
				
				$query2 = $query." ORDER BY b.id desc LIMIT $next_limit_from,10";
				$query .= " ORDER BY b.id desc LIMIT $limit_from,10";
				
				$result = array();
				
				$sql2 =  mysqli_query($this->db,$query2);
				if(mysqli_num_rows($sql2) > 0)
				{
					$has_more_bookings = '1';
				}
				
				$sql   = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$booking_id = $rlt['id'];
						
				// 		$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
				// 		$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
				// 		$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));
						
						$sql2 = mysqli_query($this->db, "SELECT id, people_name, people_contact from people where id in (SELECT people_id from people_train_bookings where booking_id = '$booking_id')");
						$employee_details = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$employee_details[] = $rlt2;
							}
						}
						$rlt['People'] = $employee_details;
						$rlt['taxivaxi_contact'] = TAXIVAXI_TRAIN_NUMBER;
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi      = $rlt['status_auth_taxivaxi'];
						$status_spoc          = $rlt['status_user'];
						$status_employee      = $rlt['status_employee'];
						$status_taxivaxi_color= '#022579';

						$status_auth1         = $rlt['status_auth1'];
						$status_auth2         = $rlt['status_auth2'];

						$status_company       = '';
						$status_company_color = '#022579';
						
						if($status_spoc == '2'){
							$status_company       = 'Cancelled | SPOC';
							$status_company_color = '#DC040E';
						}elseif($status_employee == '2'){
							$status_company       = 'Cancelled | Employee';
							$status_company_color = '#DC040E';
						}
						elseif($status_auth1 == '0' && $status_auth2 == '0'){
							$status_company       = 'Pending | Approver';
							$status_company_color = '#F95705';
						}
						elseif($status_auth1 == '2' || $status_auth2 == '2'){
							$status_company       = 'Rejected | Approver';
							$status_company_color = '#DC040E';
						}
						else
						{
							$status_company       = 'Approved';
							$status_company_color = '#089845';
						}

						switch($status_taxivaxi){
							case '0':
							{
								$status_taxivaxi       = 'Pending';
								$status_taxivaxi_color = '#F95705';
								break;
							}
							case '1':
							{
								$status_taxivaxi       = 'Accepted';
								$status_taxivaxi_color = '#022579';
								break;
							}
							case '2':
							{
								$status_taxivaxi       = 'Rejected';
								$status_taxivaxi_color = '#DC040E';
								break;
							}
							case '3':
							{
								$status_taxivaxi       = 'Assigned';
								$status_taxivaxi_color = '#089845';
								break;
							}
						}
						
						$people = array();
						$sql2 = mysqli_query($this->db, "SELECT * from people `p` left join people_train_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
						while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
						{
							array_push($people,$rlt2);
						}
						$rlt['People'] = $people;
						
						
						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						$rlt['booking_type'] = $booking_type;
						array_push($result, $rlt);
					}
				}

				
				if(count($result) > 0)
				{
					$result = array('access_token'=> $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getAllAdminTrainBookings()
		{
			$token_id = $this->_request['access_token'];
			$admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
			$page_no = $this->_request['page_no'];
			$booking_type = $this->_request['booking_type'];
			
			if(empty($page_no))
					$page_no = 1;
					
			$limit_from = ($page_no - 1) * 10;
			
			$next_limit_from = $page_no * 10;
			
			$has_more_bookings = '0';

			try
			{
				$query = "SELECT b.id,b.created_type, b.reference_no, b.from_city, b.to_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi, u.user_name, u.user_contact, b.status_spoc `status_user`, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, i.created `invoice_created`, b.booking_datetime, b.auth_accept_time
							from train_bookings `b`
							left join users `u` on b.user_id = u.id
							left join train_invoice `i` on b.invoice_id = i.id
							where b.admin_id = '$admin_id'";
							
				switch($booking_type)
				{
					case 'approved':
					{
						$query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
						break;
					}
					case 'unapproved':
					{
						$query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
						break;
					}
					case 'archived':
					{
						$query .= " AND b.date_of_journey < NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
						break;
					}
					case 'rejected':
					{
						$query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
						break;
					}
				}
				
				$query2 = $query." ORDER BY b.id desc LIMIT $next_limit_from,10";
				$query .= " ORDER BY b.id desc LIMIT $limit_from,10";
				
				$result = array();
				
				$sql2 =  mysqli_query($this->db,$query2);
				if(mysqli_num_rows($sql2) > 0)
				{
					$has_more_bookings = '1';
				}
				
				$sql   = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$booking_id = $rlt['id'];
						
				// 		$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
				// 		$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
				// 		$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));
						
						$sql2 = mysqli_query($this->db, "SELECT id, people_name, people_contact from people where id in (SELECT people_id from people_train_bookings where booking_id = '$booking_id')");
						$employee_details = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$employee_details[] = $rlt2;
							}
						}
						$rlt['People'] = $employee_details;
						$rlt['taxivaxi_contact'] = TAXIVAXI_TRAIN_NUMBER;
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi      = $rlt['status_auth_taxivaxi'];
						$status_spoc          = $rlt['status_user'];
						$status_employee      = $rlt['status_employee'];
						$status_taxivaxi_color= '#022579';

						$status_auth1         = $rlt['status_auth1'];
						$status_auth2         = $rlt['status_auth2'];

						$status_company       = '';
						$status_company_color = '#022579';
						
						if($status_spoc == '2'){
							$status_company       = 'Cancelled | SPOC';
							$status_company_color = '#DC040E';
						}elseif($status_employee == '2'){
							$status_company       = 'Cancelled | Employee';
							$status_company_color = '#DC040E';
						}
						elseif($status_auth1 == '0' && $status_auth2 == '0'){
							$status_company       = 'Pending | Approver';
							$status_company_color = '#F95705';
						}
						elseif($status_auth1 == '2' || $status_auth2 == '2'){
							$status_company       = 'Rejected | Approver';
							$status_company_color = '#DC040E';
						}
						else
						{
							$status_company       = 'Approved';
							$status_company_color = '#089845';
						}

						switch($status_taxivaxi){
							case '0':
							{
								$status_taxivaxi       = 'Pending';
								$status_taxivaxi_color = '#F95705';
								break;
							}
							case '1':
							{
								$status_taxivaxi       = 'Accepted';
								$status_taxivaxi_color = '#022579';
								break;
							}
							case '2':
							{
								$status_taxivaxi       = 'Rejected';
								$status_taxivaxi_color = '#DC040E';
								break;
							}
							case '3':
							{
								$status_taxivaxi       = 'Assigned';
								$status_taxivaxi_color = '#089845';
								break;
							}
						}
						
						$people = array();
						$sql2 = mysqli_query($this->db, "SELECT * from people `p` left join people_train_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
						while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
						{
							array_push($people,$rlt2);
						}
						$rlt['People'] = $people;
						
						
						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						$rlt['booking_type'] = $booking_type;
						array_push($result, $rlt);
					}
				}

				
				if(count($result) > 0)
				{
					$result = array('access_token'=> $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function acceptAuthtwoTrainBooking()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkAuthtwo($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE train_bookings set status_auth2 = '1', auth_accept_time=now() where id = '$booking_id'");
				if($query)
				{
					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email `user_email`,u.fcm_regid `spoc_regid`, sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from train_bookings `b`
				left join users `u` on b.user_id = u.id
				left join `groups` `g` on b.group_id = g.id
				left join group_authenticater `ga` on ga.id = g.authenticater_id
				left join subgroups `sg` on b.subgroup_id = sg.id
				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				left join admins `a` on b.admin_id = a.id 
                left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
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
					$sms_sender_id = $booking_details['sms_sender_id'];
					$is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                    $is_sms_sent = $booking_details['is_sms_sent'];
                
					$admin_id = $booking_details['admin_id'];
					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_train_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}

					$raised_by = $booking_details['created_type'];

                    if($raised_by != "Employee" || $raised_by != "employee"){
    
                        //Email to spoc
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = trainBookingApproved($booking_details, $oes, 'spoc');
                            $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Train Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = cttrainBookingApprovedSpoc($booking_details,$booking_details['approver2_name'] ,$oes, 'spoc',$booking_details['user_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Train Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }
                    }
                
                        //Email to Employee
                        foreach ($oes as $oe) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = trainBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Train Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                                $mail_body = cttrainBookingApproved($booking_details, $booking_details['approver2_name'] ,$oes, 'oe', $oe["people_name"],$email_content_details);
                                
                                $cc = "bus-train@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver2_email'];
                                
                                if(empty($email_content_details['cc_emails'])){
                                    if($oe['people_email'] != $booking_details['email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                                }else{
                                    $cc .= ',' . $email_content_details['cc_emails'];
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                                }
                            }
                            
                        }
                
                        if ($sms_sender_id == 'TXIVXI'){
                            //SMS to Spoc
                            $m = "Dear " . $booking_details['user_name'] . "\n\nYour Booking ID " . $booking_details['reference_no'] . " has been approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                            sendSMS($booking_details['user_contact'], $m);
                            //SMS to Approver 1
                            $m = "Dear " . $booking_details['approver2_name'] . ",\n\nTrain Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                            //sendESMS($booking_details['approver2_contact'], $m);
                            //sms to taxivaxi
                            //SMS/Email to TaxiVaxi
                            /* $m = "New Train Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nTaxiVaxi"; */
                            //sendESMS('9881102875', $m);
        
                        }
                        // elseif ($sms_sender_id == 'COTRAV'){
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
        
                        // foreach ($oes as $oe) {
                        //     if ($sms_sender_id == 'COTRAV'){
                        //         $template_name = "booking_approved"; 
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
                
                    if ($sms_sender_id == 'TXIVXI'){
                        // SMS to Taxivaxi
                        $m = "New Train Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nTaxiVaxi"; 
                        sendESMS('9881102875', $m);
                    }else if ($sms_sender_id == 'COTRAV'){
                        if($admin_id != '1' && $admin_id != '76')
                        {
                            $dynamicData = ['train',$ref_no];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('9881102875','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        }
                        
                    }
                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                    if ($sms_sender_id == 'TXIVXI'){
                        $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                 
                        $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS,  $booking_details['reference_no'] . " | New Bus Booking ", $m,"", "bus-train@cotrav.co","","","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                        $this->sendAsyncEmail("sendCotravEmail",TAXIVAXI_BUS_TRAIN_EMAILS,  $booking_details['reference_no'] . " | New Bus Booking ", $m,"", "bus-train@cotrav.co","","","");
                    }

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

		private function acceptAuthoneTrainBooking()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkAuthone($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE train_bookings set status_auth1 = '1', auth_accept_time=now() where id = '$booking_id'");
				if($query)
				{
					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from train_bookings `b`
				left join users `u` on b.user_id = u.id
				left join `groups` `g` on b.group_id = g.id
				left join group_authenticater `ga` on ga.id = g.authenticater_id
				left join subgroups `sg` on b.subgroup_id = sg.id
				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				left join admins `a` on b.admin_id = a.id
                left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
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
					$sms_sender_id = $booking_details['sms_sender_id'];
					$admin_id = $booking_details['admin_id'];
					$is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                    $is_sms_sent = $booking_details['is_sms_sent'];
					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_train_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}

					$raised_by = $booking_details['created_type'];

                    if($raised_by != "Employee" || $raised_by != "employee"){
                        //Email to spoc
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = trainBookingApproved($booking_details, $oes, 'spoc');
                            $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Train Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = cttrainBookingApprovedSpoc($booking_details,$booking_details['approver1_name'] , $oes, 'spoc',$booking_details['user_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Train Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }
                    }
                
                    //Email to Employee
                    foreach ($oes as $oe) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = trainBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Train Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = cttrainBookingApproved($booking_details,$booking_details['approver1_name'], $oes, 'oe', $oe["people_name"],$email_content_details);
                            
                            $cc = "bus-train@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver1_email'];
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                            }else{
                                $cc .=','. $email_content_details['cc_emails'];
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                            }
                        }
                        
                    }
                    if ($sms_sender_id == 'TXIVXI'){
                        //SMS to Spoc
                        $m = "Dear " . $booking_details['user_name'] . "\n\nYour Booking ID " . $booking_details['reference_no'] . " has been approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                        sendSMS($booking_details['user_contact'], $m);
                        //SMS to Approver 1
                        $m = "Dear " . $booking_details['approver1_name'] . ",\n\nTrain Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        //sendESMS($booking_details['approver2_contact'], $m);
                    }
                    // elseif ($sms_sender_id == 'COTRAV'){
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
    
                    // foreach ($oes as $oe) {
                    //     if ($sms_sender_id == 'COTRAV'){
                    //         $template_name = "booking_approved"; 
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

                    //sms to taxivaxi
                    //SMS/Email to TaxiVaxi
                    if ($sms_sender_id == 'TXIVXI'){
                        //$m = "New Train Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nTaxiVaxi";
                        $m = "New Train Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Coach Type: " . $booking_details['coach_type_priority_1'] . "<br><br>TaxiVaxi";
                  
                        $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Train Booking ", $m,"", "bus-train@cotrav.co","","","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                      //$m = "New Train Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nTaxiVaxi";
                        $m = "New Train Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Coach Type: " . $booking_details['coach_type_priority_1'] . "<br><br>Cotrav";
                        $this->sendAsyncEmail("sendCotravEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Train Booking ", $m, $mail_body,"", "bus-train@cotrav.co","","","");
                    }
                    
                    if ($sms_sender_id == 'TXIVXI'){
                        // SMS to Taxivaxi
                        $m = "New Train Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nTaxiVaxi"; 
                        sendESMS('9881102875', $m);
                    }else if ($sms_sender_id == 'COTRAV'){
                        if($admin_id != '1' && $admin_id != '76')
                        {
                            $dynamicData = ['train',$ref_no];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('9881102875','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        }
                        
                    }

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

		private function rejectAuthtwoTrainBooking()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkAuthtwo($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = '';
			if($this->_request['reason_cancel'])
				$reason = $this->_request['reason_cancel'];

			try
			{
				$sql = mysqli_query($this->db,"SELECT id from train_bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
				if(mysqli_num_rows($sql) <= 0)
				{
					$response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
					$this->response($this->json($response),200);
				}

				$query = mysqli_query($this->db,"UPDATE train_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
				if($query)
				{

					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from train_bookings `b`
					left join users `u` on b.user_id = u.id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on ga.id = g.authenticater_id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    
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
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                    $is_sms_sent = $booking_details['is_sms_sent'];
                    $admin_id = $booking_details['admin_id'];
					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_train_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}

					$raised_by = $booking_details['created_type'];

                    if($raised_by != "Employee" || $raised_by != "employee"){
    
                        //Email to spoc
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = trainBookingRejected($booking_details, $oes, 'spoc');
                            $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Train Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = cttrainBookingRejectedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$booking_details['approver2_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }
                    }
                   
    
                    //Email to Employees
                    foreach ($oes as $oe) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = trainBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = cttrainBookingRejected($booking_details, $oes, 'oe', $oe["people_name"],$booking_details['approver2_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    }
                
                
                    $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                    
                    $regards = $email_content_details['regards'];
                    
                    $support_number = $email_content_details['train_support_number'];
    
    
    
                    
                    // $sms_sender_id = 'COTRAV';
                    if ($sms_sender_id == 'TXIVXI'){
                        $template_name = "Train Bkg Rejected By TaxiVaxi"; 
                        
                            
                        $placeholders = [
                            'name' => $booking_details['user_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'from_city' => $booking_details['from_city'],
                            'to_city' => $booking_details['to_city'],
                            'journey_date' => $booking_details['date_of_journey'],
                            'coach_type' => $booking_details['coach_type_priority_1'],
                            'number' => TAXIVAXI_BUS_TRN_NUMBER
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['user_contact'],
                            'placeholders' => $placeholders
                        ];
                        // $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Train Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nCoach Type: " . $booking_details['coach_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                        // sendESMS($booking_details['user_contact'], $m);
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
                            
                        
                        // $dynamicData = [$user_name,$refno,'Train',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$user_name,$refno,'Train',$support_number,$regards];
                        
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
                            
                            // $dynamicData = [$people_name,$refno,'Train',TAXIVAXI_BUS_TRN_NUMBER];
                            
                            $dynamicData = [$people_name,$refno,'Train',$support_number,$regards];
                            
                            if($is_whatsapp_sent){
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                            }
                        }
                        
                    }
                    if($is_sms_sent){
                    
                        newsmstemplatefunction($sms_nodes,$sms_sender_id);
                    }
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

		private function rejectAuthoneTrainBooking()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkAuthone($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = '';
			if($this->_request['reason_cancel'])
				$reason = $this->_request['reason_cancel'];

			try
			{
				$sql = mysqli_query($this->db,"SELECT id from train_bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
				if(mysqli_num_rows($sql) <= 0)
				{
					$response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
					$this->response($this->json($response),200);
				}

				$query = mysqli_query($this->db,"UPDATE train_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
				if($query)
				{

					$sql = mysqli_query($this->db,"select b.*,ssi.sender_id `sms_sender_id`,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,a.is_sms_sent,a.is_whatsapp_sent from train_bookings `b`
					left join users `u` on b.user_id = u.id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on ga.id = g.authenticater_id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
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
					$sms_sender_id = $booking_details['sms_sender_id'];
                    $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                    
                    $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                    $is_sms_sent = $booking_details['is_sms_sent'];
                    $reject_reason = $booking_details['auth_reject_reason'];
					$ref_no = $booking_details['reference_no'];
                    $admin_id = $booking_details['admin_id'];
					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_train_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}

					$raised_by = $booking_details['created_type'];

                    if($raised_by != "Employee" || $raised_by != "employee"){
                        //Email to spoc
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = trainBookingRejected($booking_details, $oes, 'spoc');
                            $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Train Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = cttrainBookingRejectedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$booking_details['approver1_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }
                    }
                

                    //Email to Employees
                    foreach ($oes as $oe) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = trainBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = cttrainBookingRejected($booking_details, $oes, 'oe', $oe["people_name"],$booking_details['approver1_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    }
                
                    $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                    
                    $regards = $email_content_details['regards'];
                    
                    $support_number = $email_content_details['train_support_number'];

                
                    // $sms_sender_id = 'COTRAV';
                    if ($sms_sender_id == 'TXIVXI'){
    
                        $template_name = "Train Bkg Rejected By TaxiVaxi"; 
                        
                            
                        $placeholders = [
                            'name' => $booking_details['user_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'from_city' => $booking_details['from_city'],
                            'to_city' => $booking_details['to_city'],
                            'journey_date' => $booking_details['date_of_journey'],
                            'coach_type' => $booking_details['coach_type_priority_1'],
                            'number' => TAXIVAXI_BUS_TRN_NUMBER
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['user_contact'],
                            'placeholders' => $placeholders
                        ];
                        // $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Train Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nCoach Type: " . $booking_details['coach_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                        
                        // sendESMS($booking_details['user_contact'], $m);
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
                        
                        // $dynamicData = [$user_name,$refno,'Train',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$user_name,$refno,'Train',$support_number,$regards];
                        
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
                            
                            // $dynamicData = [$people_name,$refno,'Train',TAXIVAXI_BUS_TRN_NUMBER];
                            
                            $dynamicData = [$people_name,$refno,'Train',$support_number,$regards];
                            
                            if($is_whatsapp_sent){
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                                
                            }
                        }
                        
                    }
                    
                    if($is_sms_sent){
                    
                        newsmstemplatefunction($sms_nodes,$sms_sender_id);
                        
                    }
					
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

		private function rejectSpocTrainBooking()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkSpoc($token_id);
			$booking_id = $this->_request['booking_id'];
			$cancellation_charge = 0;
			$total = 0;  //Ticket Price (Will be 0 as the ticket is not assigned)
			$taxivaxi_charge = 0; //Management Fee
			$has_billing_spoc_auth_level;
			$has_billing_admin_auth_level;
			$taxivaxi_charge = 0;
			$taxivaxi_tax_rate = 15;
			
			if($this->_request['reason_cancel']){
                $reason = $this->_request['reason_cancel'];
            }else{
                $reason = 'NA';
            }

			$sql = mysqli_query($this->db, "SELECT b.id, b.status_auth_taxivaxi,a.id `admin_id`,a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from train_bookings `b` left join admins `a` on b.admin_id = a.id where b.id = '$booking_id'");
			if(mysqli_num_rows($sql) > 0)
			{
				$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
				$admin_id = $rlt['admin_id'];
				$has_billing_spoc_auth_level = $rlt['has_billing_spoc_auth_level']; //Will be used later
				$has_billing_admin_auth_level = $rlt['has_billing_admin_auth_level']; //Will be used later
				if($status_auth_taxivaxi == '1')
					$taxivaxi_charge = 100;
				else
					$taxivaxi_charge = 0;
				$taxivaxi_tax_charge = ($taxivaxi_charge * $taxivaxi_tax_rate)/100;
				$sub_total = $total + $taxivaxi_charge + $taxivaxi_tax_charge;
			}
			else
			{
				$response = array('success' => "0", 'error' => 'Invalid Booking ID');
				$this->response($this->json($response),200);
			}
			try
			{
				
					if($sub_total > 0)
					{
						mysqli_query($this->db,"INSERT into train_invoice (booking_id,
						total,taxivaxi_charge, taxivaxi_tax_rate, taxivaxi_tax_charge, sub_total,
						is_paid, created, modified, is_cancelled, cancelled_by, cancellation_charge,status)
						VALUES ('$booking_id','$total', '$taxivaxi_charge', '$taxivaxi_tax_rate', '$taxivaxi_tax_charge', '$sub_total',
							0, now(), now(), 1, 'Spoc', '$cancellation_charge',8)");
						$invoice_id = mysqli_insert_id($this->db);
						$query = mysqli_query($this->db,"UPDATE train_bookings set status_spoc = 2, spoc_cancel_date=now(),is_invoice = 1, invoice_id = '$invoice_id',spoc_cancel_reason='$reason' where id = '$booking_id'");
					}
					else
						mysqli_query($this->db,"UPDATE train_bookings set status_spoc = 2, spoc_cancel_date=now(),spoc_cancel_reason='$reason' where id = '$booking_id'");

					if(mysqli_error($this->db))
					{
						$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					}
				
				
			
				
				$sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id` from train_bookings `b`
					left join users `u` on b.user_id = u.id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on ga.id = g.authenticater_id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    left join admins `a` on b.admin_id = a.id
                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $ref_no = $booking_details['reference_no'];

                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_train_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                 // $sms_sender_id = 'COTRAV';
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
                            
                        
                        $dynamicData = [$user_name,$refno,'Train',TAXIVAXI_BUS_TRN_NUMBER];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);
                    }
                    
                }
	
                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                        $mail_body = cttrainBookingRejected($booking_details, $oes, 'oe', $oe["people_name"],'spoc',$email_content_details);
                        $this->sendAsyncEmail("sendCotravEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                    }
                    
                }
                
                newsmstemplatefunction($sms_nodes,$sms_sender_id);

				$result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
				//}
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


		//Request for Higher Bucket Approval By TaxiVaxi
		private function requestBucketApproval()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			$bucket = $this->_request['bucket'];
			$reason = '';
			if($this->_request['reason_bucket_approval'])
				$reason = $this->_request['reason_bucket_approval'];

			try
			{
				$query = mysqli_query($this->db,"UPDATE hotel_bookings set status_auth2 = 4, reason_bucket_approval = '$reason', new_bucket_requested = '$bucket', request_bucket_time = now(), status_auth_taxivaxi = 4,status='Pending for Bucket Approval' where id = '$booking_id'");
				if($query)
				{

					$sql = mysqli_query($this->db,"select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`
					from hotel_bookings `b`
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
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}



					//Email to Employees
					/*foreach($oes as $oe)
					{
						$mail_body = hotelBookingRejected($booking_details,$oes,'oe',$oe["people_name"]);
						sendEmail( $oe['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body);
					}*/

					//Email to approvers
					$mail_body = "Dear Sir/Ma'am,<br><br>TaxiVaxi has requested higher bucket approval. Request you to do the needful.<br><br>ID: ".$booking_details['reference_no']."<br>Area: ".$booking_details['city']."<br>Check-In Date: ".date('d M Y',strtotime($booking_details['arrival_datetime']))."<br>Room Type: ".$booking_details['room_type_name']."<br>Room Occupancy: ".$booking_details['room_occupancy']."<br>New Bucket Requested: ".$bucket."<br>Reason for Request: ".$reason."<br><br>Please call at ".TAXIVAXI_TRAIN_NUMBER." for any query.<br><br>Regards,<br>TaxiVaxi Corporate";
					$this->sendAsyncEmail("sendEmail",$booking_details['approver1_email'].",".$booking_details['approver2_email'],"$ref_no - Request for Higher Bucket Approval", $mail_body,"", "bus-train@cotrav.co","","","");


					$result = array('booking_id' => $booking_id, 'message' => 'Requested New Bucket Successfully');
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Process Your Request!!');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		//Get All Bookings with Details
		private function getAllHotelBookings()
		{
			$token_id = $this->_request['access_token'];
			$type = $this->_request['type'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.*,rt.name `room_name`,u.user_name,u.user_contact from bookings `b` left join user_bookings `ub` on ub.booking_id = b.id left join users `u` on u.id = ub.user_id left join cities `c` on b.to_city = c.id left join room_types `rt` on b.room_type = rt.id order by arrival_datetime desc");
				$current_time = time();
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql))
					{
						//$bk_time = strtotime($rlt['pickup_datetime']) + (12*60*60);
						/*if($type == '1') //Active Bookings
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
						}*/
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

		private function getAllTaxivaxiTrainBookings()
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
						$query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from train_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and DATE_SUB(NOW(), INTERVAL 24 HOUR) < b.date_of_journey order by b.date_of_journey asc";
						break;
					}
					case '4':  //Archived Assigned
					{
						$query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from train_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 order by b.date_of_journey desc";
						break;
					}
					case '3':  //Archived Unassigned
					{
						$query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from train_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.date_of_journey  order by b.date_of_journey desc";
						break;
					}
					case '5': //Cancelled /Rejected
					{
						$query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from train_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2 order by b.date_of_journey desc";
						break;
					}
					case '2': //Active (Assigned)
					{
						$query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from train_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey order by b.date_of_journey asc";
						break;
					}
				}

				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$booking_id = $rlt['id'];

						$sql2 = mysqli_query($this->db,"select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_train_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

						if(mysqli_num_rows($sql2) > 0)
						{
							$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$rlt['employee_name'] = $rlt2['employee_name'];
							$rlt['employee_contact'] = $rlt2['employee_contact'];
							$rlt['employee_email'] = $rlt2['employee_email'];
							$rlt['employee_cid'] = $rlt2['employee_cid'];
						}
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


		private function acceptTaxivaxiHotelBooking()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE hotel_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='Accepted By TaxiVaxi' where id = '$booking_id'");
				if($query)
				{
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


		private function viewTrainBooking()
		{
			$token_id = $this->_request['access_token'];
			// $auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			
			$user_type = $this->_request['user_type'];
			$authorize = $this->getauthorize($user_type,$token_id,$booking_id,'train');
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT tb.*, i.ticket,
					u.user_name, u.email `user_email`, u.user_contact,ssi.sender_id `sms_sender_id`,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
					sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`
					from train_bookings `tb`
					left join users `u` on tb.user_id = u.id
					left join train_invoice `i` on tb.invoice_id = i.id
					left join admins `a` on a.id = tb.admin_id
				    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
				    left join `groups` `g` on tb.group_id = g.id
    				left join group_authenticater `ga` on ga.id = g.authenticater_id
    				left join subgroups `sg` on tb.subgroup_id = sg.id
    				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					where  tb.id = '$booking_id'");

				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$sms_sender_id = $result['sms_sender_id'];
					
					
				// 	$result['date_of_journey'] = date('d M Y - H:i', strtotime($result['date_of_journey']));
				// 	$result['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($result['pickup_datetime_taxivaxi']));
				// 	$result['booking_datetime'] = date('d M Y - H:i', strtotime($result['booking_datetime']));

					$result['taxivaxi_contact'] = TAXIVAXI_TRAIN_NUMBER;
					
					$invoice_id = $result['invoice_id'];
					
					if($result['status_spoc'] == '2')
						$result['status'] = "Cancelled By SPOC";
					elseif($result['status_employee'] == '2')
						$result['status'] = "Cancelled By Employee";
					elseif($result['status_spoc'] == '1' && $result['status_employee'] == '1')
					{
						if($result['status_auth1'] == '0' && $result['status_auth2'] == '0')
						{
							if(time() > strtotime($result['date_of_journey']))
								$result['status'] = "Pending for Approval";
							else
								$result['status'] = "Initiated";
						}
						elseif($result['status_auth1'] == '2' || $result['status_auth2'] == '2')
						{
							$result['status'] = "Rejected By Approver";
							$result['rejected_by'] = "Approver";
						}
						elseif($result['status_auth1'] == '1' || $result['status_auth2'] == '1')
						{
							if($result['status_auth_taxivaxi'] == '0')
								$result['status'] = "Approved";
							elseif($result['status_auth_taxivaxi'] == '1'){
							    if($sms_sender_id == "TXIVXI")
                                    $result['status'] = "Accepted By Taxivaxi";
                                if($sms_sender_id == "COTRAV")
                                    $result['status'] = "Accepted By Cotrav";
							}
							elseif($result['status_auth_taxivaxi'] == '2')
							{
								if($sms_sender_id == "TXIVXI")
                                    $result['status'] = "Rejected By Taxivaxi";
                                    $result['rejected_by'] = "TaxiVaxi";
                                if($sms_sender_id == "COTRAV") 
                                    $result['status'] = "Rejected By Cotrav";
                                    $result['rejected_by'] = "Cotrav";
							}
							elseif($result['status_auth_taxivaxi'] == '3')
								$result['status'] = "Assigned";
						}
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
                            (SELECT AVG(rating) FROM train_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                        from train_services_feedback `tsf`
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
    				
					$sql2 = mysqli_query($this->db, "SELECT p.*,ptb.seat_no,ptb.coach_no,d.name as designation
							from people `p`
							left join people_train_bookings `ptb` on ptb.people_id = p.id
							left join designations d on d.id = p.designation
							where ptb.booking_id = '$booking_id'");
					while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
					{
						array_push($result2, $rlt2);
					}
					$result['People'] = $result2;

					$result2 = array();
					if($invoice_id)
					{
						$sql2 = mysqli_query($this->db, "SELECT *
							from train_invoice
							where id = '$invoice_id' LIMIT 1");
						while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
						{
							array_push($result2, $rlt2);
						}
						$result['InvoiceDetail'] = $result2;

					}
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
		private function addHotelVoucher()
		{
			$token_id = $this->_request['access_token'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);

			// Request Parameters
			$invoice_id = $this->_request['invoice_id'];
			$seller_voucher = $this->_request['seller_voucher'];

			try
			{
				$query = "update hotel_invoice set seller_voucher = '$seller_voucher' where id = '$invoice_id'";
				mysqli_query($this->db, $query);

				$result = array('invoice_id' => $invoice_id, 'image' => $seller_voucher);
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

		private function spocCommentHotelInvoice()
		{
			$token_id = $this->_request['access_token'];
			$invoice_id = intval($this->_request['invoice_id']);
			$comment = $this->_request['comment'];
			$admin_id = $this->checkSpoc($token_id);
			$rejected_by = $this->_request['rejected_by'];

			$query = mysqli_query($this->db,"UPDATE hotel_invoice SET previous_status=status, status=3,
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', spoc_reject_time=now() WHERE id = $invoice_id");

			$success = array('success' => "1", "error" => "","response"=> "Success");
			$this->response($this->json($success), 200);
		}

		private function spocClearHotelInvoice()
		{
			$token_id = $this->_request['access_token'];
			$invoice_id = intval($this->_request['invoice_id']);
			$admin_id = $this->checkSpoc($token_id);
			$accepted_by = $this->_request['accepted_by'];

			$sql = mysqli_query($this->db,"SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from hotel_invoice `i` left join hotel_bookings `b` on i.booking_id = b.id left join admins `a` on b.admin_id = a.id where i.id = '$invoice_id'");
			$has_billing_spoc_auth_level;
			$has_billing_admin_auth_level;
			if(mysqli_num_rows($sql) > 0)
			{
				$result_a = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];
				$has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];
			}

			if($has_billing_spoc_auth_level == '1' && $has_billing_admin_auth_level == '0') {
				$query = mysqli_query($this->db,"UPDATE hotel_invoice SET previous_status=2,
				status=6, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
			}
			else {
				$query = mysqli_query($this->db,"UPDATE hotel_invoice SET previous_status=status,
				status=2, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
			}

			$success = array('success' => "1", "error" => "","response"=> "Success");
			$this->response($this->json($success), 200) ;
		}

		//-----------------------------------------Utility-----------------------------------//



		private function getAllCities()
		{
			$token_id = $this->_request['access_token'];
			$employee_id = $this->checkSpoc($token_id);

			$admin_id = $this->_request['admin_id'];

			try
			{
				$sql = mysqli_query($this->db, "select * from cities");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql))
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


		private function getAllRoomTypes()
		{
			$token_id = $this->_request['access_token'];
			//$employee_id = $this->checkSpoc($token_id);

			try
			{
				$sql = mysqli_query($this->db, "select * from room_types");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql))
					{

						array_push($result, $rlt);
						// $result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'RoomTypes'=>$result);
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
			if($to_date)
				$to_date = $to_date . " 23:59:59";

			try
			{
				$query = "SELECT
					b.reference_no as booking_id,b.city,b.created `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
					b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
					rt.name `room_type_name`, rt2.name `room_type_name2`,
					b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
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
					where b.admin_id = '$admin_id'";
				if($from_date)
				{
					$query .= " and b.created between '$from_date' and now()";
				}
				if($from_date && $to_date)
				{
					$query .= " and b.created between '$from_date' and '$to_date'";
				}
				if($is_invoice)
				{
					$query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";
				}
				$query .= " order by b.id asc";
				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt2 = array();
						$rlt2['Booking ID'] = $rlt['booking_id'];
						$rlt2['Assessment Code'] = $rlt['assessment_code'];
						$rlt2['City/Area'] = $rlt['city'];
						$rlt2['Booking Date'] = explode(' ',$rlt['booking_datetime'])[0];
						$rlt2['Booking Time'] = explode(' ',$rlt['booking_datetime'])[1];
						$rlt2['Check IN Date'] = explode(' ',$rlt['arrival_datetime'])[0];
						$rlt2['Check OUT Date'] = explode(' ',$rlt['dep_datetime'])[0];
						$rlt2['No. of Nights'] = $rlt['days'];

						$rlt2['Booking Status'] = $rlt['booking_status'];
						/*switch($rlt['status_spoc'])
						{
							case '1':
							{
								$rlt2['SPOC Status'] = 'Active';
								break;
							}
							case '2':
							{
								$rlt2['SPOC Status'] = 'Cancelled';
								break;
							}
						}*/

						$rlt2['SPOC Cancel Date'] = "";
						$rlt2['SPOC Cancel Time'] = "";

						if($rlt['spoc_cancel_date'])
						{
							$rlt2['SPOC Cancel Date'] = explode(' ',$rlt['spoc_cancel_date'])[0];
							$rlt2['SPOC Cancel Time'] = explode(' ',$rlt['spoc_cancel_date'])[1];
						}
						
						$rlt2['Employee Cancel Date'] = "";
						$rlt2['Employee Cancel Time'] = "";

						if($rlt['employee_cancel_date'])
						{
							$rlt2['Employee Cancel Date'] = explode(' ',$rlt['employee_cancel_date'])[0];
							$rlt2['Employee Cancel Time'] = explode(' ',$rlt['employee_cancel_date'])[1];
						}

						/*switch($rlt['status_auth1'])
						{
							case '0':
							{
								$rlt2['Approver1 Status'] = 'No Action';
								break;
							}
							case '1':
							{
								$rlt2['Approver1 Status'] = 'Approved';
								break;
							}
							case '2':
							{
								$rlt2['Approver1 Status'] = 'Cancelled';
								break;
							}
						}*/

						$rlt2['Approver1 Name'] = $rlt['approver1_name'];

						/*switch($rlt['status_auth2'])
						{
							case '0':
							{
								$rlt2['Approver2 Status'] = 'No Action';
								break;
							}
							case '1':
							{
								$rlt2['Approver2 Status'] = 'Approved';
								break;
							}
							case '2':
							{
								$rlt2['Approver2 Status'] = 'Cancelled';
								break;
							}
						}*/

						$rlt2['Approver2 Name'] = $rlt['approver2_name'];

						$rlt2['Approved Date'] = "";
						$rlt2['Approved Time'] = "";
						$rlt2['Reject Date'] = "";
						$rlt2['Reject Time'] = "";

						if($rlt['auth_accept_time'])
						{
							$rlt2['Approved Date'] = explode(' ',$rlt['auth_accept_time'])[0];
							$rlt2['Approved Time'] = explode(' ',$rlt['auth_accept_time'])[1];
						}

						if($rlt['auth_reject_time'])
						{
							$rlt2['Reject Date'] = explode(' ',$rlt['auth_reject_time'])[0];
							$rlt2['Reject Time'] = explode(' ',$rlt['auth_reject_time'])[1];
						}

						/*switch($rlt['status_auth_taxivaxi'])
						{
							case '0':
							{
								$rlt2['TaxiVaxi Status'] = 'No Action';
								break;
							}
							case '1':
							{
								$rlt2['TaxiVaxi Status'] = 'Accepted';
								break;
							}
							case '2':
							{
								$rlt2['TaxiVaxi Status'] = 'Cancelled';
								break;
							}
							case '3':
							{
								$rlt2['TaxiVaxi Status'] = 'Assigned';
								break;
							}
						}*/


						$rlt2['Assign Date'] = "";
						$rlt2['Assign Time'] = "";

						if($rlt['taxivaxi_assign_time'])
						{
							$rlt2['Assign Date'] = explode(' ',$rlt['taxivaxi_assign_time'])[0];
							$rlt2['Assign Time'] = explode(' ',$rlt['taxivaxi_assign_time'])[1];
						}

						$rlt2['Group Name'] = $rlt['group_name'];
						$rlt2['Subgroup Name'] = $rlt['subgroup_name'];
						$rlt2['SPOC Name'] = $rlt['user_name'];
						$rlt2['Room Requested (By SPOC)'] = $rlt['room_type_name']."/".$rlt['room_type_name2'];
						$rlt2['Higher Bucket Requested (By TaxiVaxi)'] = $rlt['new_bucket_requested'];
						$rlt2['Reason for Higher Bucket'] = $rlt['reason_bucket_approval'];
						$rlt2['Bucket Request Time'] = $rlt['request_bucket_time'];
						$rlt2['Bucket Approved Time'] = $rlt['bucket_approved_time'];
						$rlt2['Room Type Allocated'] = $rlt['assigned_room_type'];
						$rlt2['Room Occupancy'] = $rlt['room_occupancy'];
						$rlt2['Preferred Hotel'] = $rlt['preferred_hotel'];
						$rlt2['Assigned Hotel'] = $rlt['assigned_hotel'];
						$rlt2['Assigned Hotel Address'] = $rlt['assigned_hotel_address'];
						$rlt2['Room Price'] = $rlt['total'];
						$rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
						$rlt2['Service Tax (@15%)'] = $rlt['taxivaxi_tax_charge'];
						$rlt2['Sub Total'] = $rlt['sub_total'];

						if($rlt['is_auto_cleared_by_spoc'] == '1')
							$rlt2['Is Auto Approved'] = 'Yes';
						else
							$rlt2['Is Auto Approved'] = 'No';

						$rlt2['Bill ID'] = $rlt['bill_reference_no'];

						array_push($result, $rlt2);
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

		private function adminClearHotelInvoice()
		{
			$token_id = $this->_request['access_token'];
			$invoice_id = intval($this->_request['invoice_id']);
			$admin = $this->checkAdmin($token_id);
			$admin_id = $admin['admin_id'];
			$accepted_by = $this->_request['accepted_by'];

			$query = mysqli_query($this->db,"UPDATE hotel_invoice SET previous_status=status,
				status=6, accepted_by='$accepted_by', admin_accept_time=now() WHERE id = $invoice_id");

			$success = array('success' => "1", "error" => "","response"=> "Success");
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

			$query = mysqli_query($this->db,"UPDATE hotel_invoice SET previous_status=status, status=7,
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', admin_reject_time=now() WHERE id = $invoice_id");

			$success = array('success' => "1", "error" => "","response"=> "Success");
			$this->response($this->json($success), 200);
		}

		public function createBillHotelInvoice()
		{
			$token_id = $this->_request['access_token'];
			$invoice_ids = rtrim($this->_request['invoice_ids'], ",");
			$invoice_count = count(explode(',',$invoice_ids));
			$booking_ids = rtrim($this->_request['booking_ids'], ",");
			$admin_id = $this->checkTaxivaxiAdmin($token_id);

			$sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM hotel_invoice WHERE id IN(".$invoice_ids.")";
			$sql = mysqli_query($this->db, $sql_query2);
			$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			$sum_amount = round($result['sub_total'],2);

			$bk_id = explode(",", $booking_ids)[0];
			$sql_query3 = "SELECT b.admin_id, a.corporate_code FROM hotel_bookings `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bk_id'";
			$sql3 = mysqli_query($this->db, $sql_query3);
			$result = mysqli_fetch_array($sql3,MYSQLI_ASSOC);
			$admin_id = $result['admin_id'];
			$corporate_code = $result['corporate_code'];

			mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id, invoice_count) VALUES ('$invoice_ids', '$booking_ids', '$sum_amount', 5, '$admin_id','$invoice_count')");
			$bill_id = (string)mysqli_insert_id($this->db);

			$sql_query = "UPDATE hotel_invoice SET previous_status=status, status=4, bill_id=".$bill_id.", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
			$query = mysqli_query($this->db, $sql_query);

			$bill_ref_no = $corporate_code."BILL".str_pad($bill_id, 4, "0", STR_PAD_LEFT);
			$sql_query = "UPDATE bills SET bill_reference_no='".$bill_ref_no."' WHERE id=".$bill_id;
			$query = mysqli_query($this->db, $sql_query);

			$success = array('success' => "1", "error" => "","response"=> $result['sub_total'], "bill_id"=>$bill_ref_no);
			$this->response($this->json($success), 200);
		}

		private function searchHotelBookings()
		{
			$token_id = $this->_request['access_token'];
			$user_type = $this->_request['user'];

			switch($user_type)
			{
				case 'Taxivaxi':
				{
					$auth_id = $this->checkTaxivaxiAdmin($token_id);
					break;
				}
				case 'cadmin':
				{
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

			$query  = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id";

			$query .= " WHERE b.reference_no like '%$booking_id%'";

			if($hotel_name)
			{
				if($booking_id)
					$query .= " OR b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
				else
					$query .= " AND b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
			}

			if($city)
			{
				if($booking_id)
					$query .= " OR b.city like '%$city%'";
				else
					$query .= " AND (b.city like '%$city%')";
			}

			if($checkin_date)
			{
				if($booking_id)
					$query .= " OR b.arrival_datetime like '%$checkin_date%'";
				else
					$query .= " AND b.arrival_datetime like '%$checkin_date%'";
			}

			if($spoc_id)
			{
				if($booking_id)
					$query .= " OR b.user_id = '$spoc_id'";
				else
					$query .= " AND b.user_id = '$spoc_id'";
			}

			if($user_type == 'cadmin')
					$query .= " AND b.admin_id = '$auth_id'";

			$query .= " ORDER BY b.arrival_datetime desc";

			try
			{

				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$booking_id = $rlt['id'];

						$sql2 = mysqli_query($this->db,"select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

						if(mysqli_num_rows($sql2) > 0)
						{
							$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$rlt['employee_name'] = $rlt2['employee_name'];
							$rlt['employee_contact'] = $rlt2['employee_contact'];
							$rlt['employee_email'] = $rlt2['employee_email'];
							$rlt['employee_cid'] = $rlt2['employee_cid'];
						}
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

		private function getCityId($city_name)
		{
			$sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1");
			if(mysqli_num_rows($sql) > 0)
			{
				$res = mysqli_fetch_array($sql);
				$city_id = $res['id'];
				return $city_id;
			}
			return 0;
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
				$sql = mysqli_query($this->db, "SELECT people_id from people_access_tokens where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$employee = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$employee_id = $employee['people_id'];
					return $employee_id;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}

		public function checkSpoc($token_id)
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
					$user = mysqli_fetch_array($sql,MYSQLI_ASSOC);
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

		private function getAllCodes()
		{
			$token_id = $this->_request['access_token'];
			//$employee_id = $this->checkSpoc($token_id);

			$admin_id = $this->_request['admin_id'];

			try
			{
				$sql = mysqli_query($this->db, "select id,code,name from assessment_codes where admin_id='$admin_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt['name'] = clean($rlt['name']);
						array_push($result, $rlt);
					}
					$result2 = array('access_token' => $token_id,'AssCodes'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result2);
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

		/*
		 *	Encode array into JSON
		*/
		private function json($data)
		{
			if(is_array($data)){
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
        
         private function searchTrainBooking()
			{

				$token_id = $this->_request['access_token'];
				$spoc_id = $this->checkSpoc($token_id);

			

				$booking_id      = isset($this->_request['booking_id']) ? $this->_request['booking_id'] : '';
				$ass_code        = isset($this->_request['assessment_code']) ? $this->_request['assessment_code'] : '';
				$date_type       = isset($this->_request['date_type']) ? $this->_request['date_type'] : '';
				$from_date       = isset($this->_request['from_date']) ? $this->_request['from_date'] : '';
				$to_date         = isset($this->_request['to_date']) ? $this->_request['to_date'] : '';
				$passenger_name  = isset($this->_request['passenger_name']) ? $this->_request['passenger_name'] : '';
				$pnr_number  = isset($this->_request['pnr_number']) ? $this->_request['pnr_number'] : '';
				$train_number  = isset($this->_request['train_number']) ? $this->_request['train_number'] : '';
				$from_city  = isset($this->_request['from_city']) ? $this->_request['from_city'] : '';
				$to_city    = isset($this->_request['to_city']) ? $this->_request['to_city'] : '';

				$extra_where = "";

				if (!empty($booking_id)) {
					$extra_where .= " AND (tb.id = '$booking_id' OR tb.reference_no = '$booking_id') ";
				}

				if (!empty($ass_code)) {
					$extra_where .= " AND tb.assessment_code = '$ass_code' ";
				}

				if (!empty($pnr_number)) {
					$extra_where .= " AND tb.pnr_number = '$pnr_number' ";
				}

				if (!empty($train_number)) {
					$extra_where .= " AND tb.train_number = '$train_number' ";
				}

				if (!empty($from_city)) {
					$extra_where .= " AND tb.from_city LIKE '%$from_city%' ";
				}

				if (!empty($to_city)) {
					$extra_where .= " AND tb.to_city LIKE '%$to_city%' ";
				}



			if (!empty($passenger_name)) {
					$extra_where .= " AND EXISTS (
						SELECT 1 FROM people_train_bookings ptb
						INNER JOIN people p ON p.id = ptb.people_id
						WHERE ptb.booking_id = tb.id
						AND p.people_name LIKE '%$passenger_name%'
					) ";
				}

	

				  $date_type = strtolower(trim($date_type));

				if ($date_type == 'booking_date' && !empty($from_date) && !empty($to_date)) {
					$extra_where .= " AND DATE(tb.booking_datetime) BETWEEN '$from_date' AND '$to_date' ";
				}

				if ($date_type == 'assign_date' && !empty($from_date) && !empty($to_date)) {
					$extra_where .= " AND DATE(tb.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' ";
				}

			
				if ($date_type == 'journey_date' && !empty($from_date) && !empty($to_date)) {
					$extra_where .= " AND DATE(tb.date_of_journey) BETWEEN '$from_date' AND '$to_date' ";
				}


				try
				{
					$sql = mysqli_query($this->db, "SELECT tb.*, i.ticket,
						u.user_name, u.email `user_email`, u.user_contact, ssi.sender_id `sms_sender_id`
						FROM train_bookings `tb`
						LEFT JOIN users `u` ON tb.user_id = u.id
						LEFT JOIN train_invoice `i` ON tb.invoice_id = i.id
						LEFT JOIN admins `a` ON a.id = tb.admin_id
						LEFT JOIN sms_sender_ids `ssi` ON a.sms_sender_id = ssi.id
						WHERE tb.user_id = '$spoc_id' $extra_where");

					if(mysqli_num_rows($sql) > 0)
					{
						$all_bookings = array(); 

						while ($result = mysqli_fetch_array($sql,MYSQLI_ASSOC))
						{
							$sms_sender_id = $result['sms_sender_id'];
							$train_id = $result['id'];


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

							// $result['date_of_journey'] = date('d M Y - H:i', strtotime($result['date_of_journey']));
							$result['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($result['pickup_datetime_taxivaxi']));
							$result['booking_datetime'] = date('d M Y - H:i', strtotime($result['booking_datetime']));

							$result['taxivaxi_contact'] = TAXIVAXI_TRAIN_NUMBER;

							$invoice_id = $result['invoice_id'];

							
							if($result['status_spoc'] == '2')
								$result['status'] = "Cancelled By SPOC";
							elseif($result['status_employee'] == '2')
								$result['status'] = "Cancelled By Employee";
							elseif($result['status_spoc'] == '1' && $result['status_employee'] == '1')
							{
								if($result['status_auth1'] == '0' && $result['status_auth2'] == '0')
								{
									if(time() > strtotime($result['date_of_journey']))
										$result['status'] = "Pending";
									else
										$result['status'] = "Initiated";
								}
								elseif($result['status_auth1'] == '2' || $result['status_auth2'] == '2')
								{
									$result['status'] = "Rejected By Approver";
									$result['rejected_by'] = "Approver";
								}
								elseif($result['status_auth1'] == '1' || $result['status_auth2'] == '1')
								{
									if($result['status_auth_taxivaxi'] == '0')
										$result['status'] = "Approved";
									elseif($result['status_auth_taxivaxi'] == '1'){
										if($sms_sender_id == "TXIVXI")
											$result['status'] = "Accepted By Taxivaxi";
										if($sms_sender_id == "COTRAV")
											$result['status'] = "Accepted By Cotrav";
									}
									elseif($result['status_auth_taxivaxi'] == '2')
									{
										if($sms_sender_id == "TXIVXI")
											$result['status'] = "Rejected By Taxivaxi";
										$result['rejected_by'] = "TaxiVaxi";

										if($sms_sender_id == "COTRAV")
											$result['status'] = "Rejected By Cotrav";
										$result['rejected_by'] = "Cotrav";
									}
									elseif($result['status_auth_taxivaxi'] == '3')
										$result['status'] = "Assigned";
								}
							}

							
							if($result['status_user'] == '2'){
								$status_company = 'Cancelled | SPOC';
								$status_company_color = '#DC040E';
							}
							if($result['status_employee'] == '2'){
								$status_company = 'Cancelled | Employee';
								$status_company_color = '#DC040E';
							}
							elseif($result['status_auth1'] == '0' && $result['status_auth2']  == '0'){
								$status_company = 'Pending | Approver';
								$status_company_color = '#F95705';
							}
							elseif($result['status_auth1'] == '2' || $result['status_auth2'] == '2'){
								$status_company = 'Rejected | Approver';
								$status_company_color = '#DC040E';
							}
							else{
								$status_company = 'Approved';
								$status_company_color = '#089845';
							}

							$result['status_company'] = $status_company;

							
							$result2 = array();
							$sql2 = mysqli_query($this->db, "SELECT p.*,ptb.seat_no,ptb.coach_no
									FROM people `p`
									LEFT JOIN people_train_bookings `ptb` ON ptb.people_id = p.id
									WHERE ptb.booking_id = '$train_id'");

							while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								array_push($result2, $rlt2);
							}

							$result['People'] = $result2;

							
							$result2 = array();
							if($invoice_id)
							{
								$sql2 = mysqli_query($this->db, "SELECT *
									FROM train_invoice
									WHERE id = '$invoice_id' LIMIT 1");

								while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
								{
									array_push($result2, $rlt2);
								}

								$result['InvoiceDetail'] = $result2;
							}

							
							array_push($all_bookings, $result);
						}

						
						$result = array(
							'access_token' => $token_id,
							'Bookings' => $all_bookings
						);

						$success = array('success' => "1", "error" => "", "response" => $result);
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

		
		private function addTrainFeedbackBooking()
        {
            $booking_id = $this->_request['booking_id'];
            $rating = $this->_request['rating'];
            $issue_type = $this->_request['issue_type'];
            $issue_detail = $this->_request['issue_detail'];
            $comment = $this->_request['comment'];
            $user_id = $this->_request['user_id'];
            $user_type = $this->_request['user_type'];
            
            try{
                mysqli_query($this->db, "INSERT INTO train_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");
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
    
    
    private function getTrainTravelPolicyByPeople(){
        $token_id = $this->_request['access_token'];
        // $people_id = $this->checkPeople($token_id);
        
        $people_id = $this->_request['people_id'];
        
        $query = "SELECT 
            d.name AS designation_name,
            trbp.max_budget AS train_budget,trbp.quota as train_quota,trbp.class
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        INNER JOIN train_budget_policies trbp ON trbp.designation_id = d.id
        WHERE p.id = '$people_id' 
        group by p.id";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        
                        
                        
                        $train = $rlt['train_quota'];
        
                        $train_values = explode(',', $train);
                        
                        $train_names = array();
                        
                        foreach ($train_values as $train_value) {
                            switch (trim($train_value)) {
                                case '1':
                                    $train_names[] = "Tatkal";
                                    break;
                                case '2':
                                    $train_names[] = "Premium Tatkal";
                                    break;
                                case '3':
                                    $train_names[] = "General";
                                    break;
                                default:
                                    $train_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        
                        $trainc = $rlt['class'];
        
                        $train_class = explode(',', $trainc);
                        
                        $train_classes = array();
                        
                        foreach ($train_class as $train_class_value) {
                            switch (trim($train_class_value)) {
                                case '1':
                                    $train_classes[] = "3AC";
                                    break;
                                case '2':
                                    $train_classes[] = "2AC";
                                    break;
                                case '3':
                                    $train_classes[] = "Sleeper";
                                    break;
                                default:
                                    $train_classes[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['train_class'] = implode(', ', $train_classes);
                        
                        $rlt['train_eligibility'] = implode(', ', $train_names);
                        
                        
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
    
    
    
    private function acceptAuthAdminTrainBooking() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_id'];
        $booking_id = $this->_request['booking_id'];
        
        $admin_approver_reason = $this->_request['admin_approver_reason'];
        $sms_nodes = array();
        try {
            $query = mysqli_query($this->db, "UPDATE train_bookings set status_auth1 = '1', auth_accept_time=now(),admin_approve_by='$main_admin_id',admin_approver_reason='$admin_approver_reason' where id = '$booking_id'");
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from train_bookings `b`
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
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
                
                $project_code = $booking_details['assessment_code'];
                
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
						from people_train_bookings `pb`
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
                        $mail_body = trainBookingApproved($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Train Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                        $mail_body = cttrainBookingApprovedSpoc($booking_details,$booking_details['approver1_name'] , $oes, 'spoc',$booking_details['user_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Train Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                
                //Email to Employee
                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = trainBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Train Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                        $mail_body = cttrainBookingApproved($booking_details,$booking_details['approver1_name'], $oes, 'oe', $oe["people_name"],$email_content_details);
                        
                        $cc = "bus-train@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver1_email'];
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }else{
                            $cc .= ','.$email_content_details['cc_emails'];
                            
                                
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }
                    }
                    
                }
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . "\n\nYour Booking ID " . $booking_details['reference_no'] . " has been approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    sendSMS($booking_details['user_contact'], $m);
                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver1_name'] . ",\n\nTrain Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    //sendESMS($booking_details['approver2_contact'], $m);
                }
                // elseif ($sms_sender_id == 'COTRAV'){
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

                // foreach ($oes as $oe) {
                //     if ($sms_sender_id == 'COTRAV'){
                //         $template_name = "booking_approved"; 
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

                //sms to taxivaxi
                //SMS/Email to TaxiVaxi
                if ($sms_sender_id == 'TXIVXI'){
                    //$m = "New Train Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nTaxiVaxi";
                    $m = "New Train Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Coach Type: " . $booking_details['coach_type_priority_1'] . "<br><br>TaxiVaxi";
                
                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Train Booking ", $mail_body,"", "bus-train@cotrav.co","","","");
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //   //$m = "New Train Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nTaxiVaxi";
                //     $m = "New Train Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Coach Type: " . $booking_details['coach_type_priority_1'] . "<br><br>Cotrav";
                //     sendCotravEmail(TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Train Booking ", $m);
                // }
                
                if ($sms_sender_id == 'TXIVXI'){
                    // SMS to Taxivaxi
                    $m = "New Train Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nTaxiVaxi"; 
                    sendESMS('9881102875', $m);
                }else if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['train',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('9881102875','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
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
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function rejectAuthAdminTrainBooking() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_id'];
        $booking_id = $this->_request['booking_id'];
        $reason = '';
        $sms_nodes = array();
        if ($this->_request['reason_cancel'])
            $reason = $this->_request['reason_cancel'];

        try {
            $sql = mysqli_query($this->db, "SELECT id from train_bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE train_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),admin_reject_by='$main_admin_id',admin_reject_reason='$reason' where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from train_bookings `b`
					left join users `u` on b.user_id = u.id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on ga.id = g.authenticater_id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    left join admins `a` on b.admin_id = a.id
                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $reject_reason = $booking_details['auth_reject_reason'];
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_train_bookings `pb`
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
                        $mail_body = trainBookingRejected($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Train Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                        $mail_body = cttrainBookingRejectedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$booking_details['approver1_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                

                //Email to Employees
                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = trainBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                        $mail_body = cttrainBookingRejected($booking_details, $oes, 'oe', $oe["people_name"],$booking_details['approver1_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }else{
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }
                    }
                    
                }
                
                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                
                $regards = $email_content_details['regards'];
                
                $support_number = $email_content_details['train_support_number'];

                
                // $sms_sender_id = 'COTRAV';
                if ($sms_sender_id == 'TXIVXI'){

                    $template_name = "Train Bkg Rejected By TaxiVaxi"; 
                    
                        
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                        'from_city' => $booking_details['from_city'],
                        'to_city' => $booking_details['to_city'],
                        'journey_date' => $booking_details['date_of_journey'],
                        'coach_type' => $booking_details['coach_type_priority_1'],
                        'number' => TAXIVAXI_BUS_TRN_NUMBER
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                    // $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Train Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nCoach Type: " . $booking_details['coach_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    
                    // sendESMS($booking_details['user_contact'], $m);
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
                    
                    // $dynamicData = [$user_name,$refno,'Train',TAXIVAXI_BUS_TRN_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Train',$support_number,$regards];
                    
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
                        
                        // $dynamicData = [$people_name,$refno,'Train',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Train',$support_number,$regards];
                        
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
    
	}

	// Initiiate Library
	$api = new TRAINS;
	$api->processApi();

?>
