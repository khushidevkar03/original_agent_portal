<?php
	ini_set('memory_limit', '-1');
    error_reporting(E_ERROR | E_PARSE);
    require_once('../../../api/tcpdf/tcpdf.php');
    include "../common.php";
    include "../Googl.php";
    include "../FCM.php";
    require_once("../db.php");
	require_once("../Rest.inc.php");
	require_once('../phpMailer/class.phpmailer.php');
	require_once('../email_address_validator.php');
	
	define("TV_SMS_API","https://corporate.taxivaxi.com/api/taxis/sendSMS");
	define("TAXIVAXI_TAXI_EMAILS","ajaychauhan@taxivaxi.com,vikash@taxivaxi.in,ankitg@taxivaxi.com");
	define("TAXIVAXI_LOC_OT_NUMBER", "7291995230, 9990045853, 9990045953");
	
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
		
		private function login()
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);
			}

			$username = $this->_request['username'];
			$password = $this->_request['password'];

			$enc_pwd = md5($password);

			$token = uniqid(mt_rand(), true);
			$token = md5(uniqid(mt_rand(), true));

			try
			{
				// Input validations
				if(!empty($username) and !empty($password))
				{
					if(filter_var($username, FILTER_VALIDATE_EMAIL))
					{

						$sql = mysqli_query($this->db, "SELECT * from taxivaxi_admins where email = '$username' AND password = '$enc_pwd' LIMIT 1");

						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$user_id = $result['id'];

							// If success everythig is good send header as "OK" and user details
							mysqli_query($this->db,"INSERT into taxivaxi_admins_access_tokens (taxivaxi_admin_id, access_token, http_user_agent, ip) VALUES ('$user_id', '$token','$http_user_agent','$ip')");
							$result = array('access_token' => $token,'user'=>$result);
							$success = array('success' => "1", "error" => "","response"=>$result);
							$this->response($this->json($success), 200);
						}
						else
						{
							$response = array('success' => "0", 'error' => "Invalid Username or Password");
							$this->response($this->json($response),200);
						}

					}
					else
					{
						$response = array('success' => "0", "error" => "Invalid Username");
						$this->response($this->json($response),200);
					}
				}
				else
				{
					$response = array('success' => "0", "error" => "Please Enter Username and Password");
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),406);
			}

			// If invalid inputs "Bad Request" status message and reason
			$response = array('success' => "0", "error" => "Please Enter Username and Password");
			$this->response($this->json($response),200);
		}
		
		private function logout()
		{
			$token_id = $this->_request['access_token'];
			$user_id = $this->checkTaxivaxiAdmin($token_id);

			try
			{
				mysqli_query($this->db, "DELETE from taxivaxi_admins_access_tokens  where access_token = '$token_id'");
				$sql = mysqli_query($this->db, "select * from taxivaxi_admins where id = '$user_id' LIMIT 1");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				}
				$response = array('success' => "1", 'error' => "", "response" => $result);
				$this->response($this->json($response),200);
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}

		}
		
		public function updateFCMRegID()
		{
			if($this->get_request_method() != "POST"){
				$response = array('success'=> "0",'error'  => "Method Not Acceptable");
				$this->response($this->json($response),406);
			}

			$token_id  = $this->_request['access_token'];
			$driver_id = $this->checkTaxivaxiAdmin($token_id);

			$fcm_regid     = $this->_request['fcm_regid'];

			$update_query = "UPDATE taxivaxi_admins set fcm_regid = '$fcm_regid' WHERE id = '$driver_id'";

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
		
		public function addTaxiBooking()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			
			
			$admin_id            = $this->_request['admin_id'];
			$group_id            = $this->_request['group_id'];
			$subgroup_id         = $this->_request['subgroup_id'];
			$billing_entity      = $this->_request['billing_entity'];
			$tour_type           = intval($this->_request['tour_type']);
			$ass_code            = $this->_request['ass_code'];
			$booking_datetime    = $this->_request['booking_datetime'];
			$reason_booking      = mysqli_escape_string($this->db,$this->_request['reason_booking']);
			$send_sms            = $this->_request['send_sms'];
			$send_email          = $this->_request['send_email'];

			$pickup_datetime     = $this->_request['pickup_datetime'];
			$assessment_city     = $this->_request['assessment_city'];

			$city_id             = $this->_request['city_id'];
			$pickup_location     = mysqli_escape_string($this->db,$this->_request['pickup_location']);
			$rate_id             = $this->_request['rate_id'];
			$taxi_type_id        = $this->_request['taxi_type_id'];
			$days                = $this->_request['days'];
			$drop_city_name      = mysqli_escape_string($this->db,$this->_request['drop_location']);
			$drop_location       = mysqli_escape_string($this->db,$this->_request['drop_location']);
			$no_of_seats         = intval($this->_request['no_of_seats']);
			$suggested_package   = $this->_request['suggested_package'];
			$expected_hrs        = $this->_request['expected_hrs'];
			$expected_kms        = $this->_request['expected_kms'];
			
			$booking_email = $this->_request['booking_email'];
			$assistant_id = $this->_request['assistant_id'];
			
			
			$timestamp         = strtotime($pickup_datetime);
			$current_timestamp = time();
			$nice_pdate        = date('D, d M Y h:i A',$timestamp);
			
			if($tour_type != '0' && ($rate_id == '0' || $rate_id == ''))
			{
				$response = array('success'=> "0",'error'  => 'No Package for the Selected City and Taxi Type found. Please select another Taxi Type or City.');
				$this->response($this->json($response),200);
			}
			
			//Get Zone
			$sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");
			$rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
			$zone_name = $rlt_zone['zone_name'];
				
			//Assessment Date Validation for TCS for local and outstation
			if($tour_type != '0' && $admin_id == '1' && $user_type != 'Taxivaxi') 
			{
				$sql_ass = mysqli_query($this->db, "SELECT id from assessment_codes where assessment_code = '$ass_code' and '$pickup_datetime' between service_from_date and service_to_date");
				if(!mysqli_num_rows($sql_ass))
				{
					$response = array('success'=> "0",'error'  => "Booking Not Allowed for $ass_code on $nice_pdate. Please contact your Central Admin");
					$this->response($this->json($response),200);
				}
			}

			$a_id = array();
			$a_contact = array();
			$a_id_new = array();
			$a_id_old =  array();
			$a_name = array();
			$a_email = array();
			$i = 1;

			
			for($i; $i <= (int)$no_of_seats; $i++)
			{
				array_push($a_id,$this->_request['employee_id_'.$i]);
				array_push($a_id_new,$this->_request['new_employee_id_'.$i]);
				array_push($a_id_old,$this->_request['old_employee_id_'.$i]);
				array_push($a_name,$this->_request['employee_name_'.$i]);
				array_push($a_contact,$this->_request['employee_contact_'.$i]);
				array_push($a_email,$this->_request['employee_email_'.$i]);
			}
			
		
			if(!$admin_id || !$subgroup_id || !$group_id || !$spoc_id)
			{
				$response = array('success'=> "0",'error'  => 'Unexpected Error Occured!!! If problem persists, please contact TaxiVaxi Admin.');
				$this->response($this->json($response),200);
			}

			if(!$reason_booking)
			{
				$response = array('success'=> "0",'error'  => 'Please enter reason of booking');
				$this->response($this->json($response),200);
			}

			
			if(!$booking_datetime)
				$booking_datetime = date('Y-m-d H:i');
			if(!$pickup_location){
				$response = array('success'=> "0",'error'  => 'Please enter pickup location');
				$this->response($this->json($response),200);
			}

			$booking_id;
			$sms_nodes         = array();

			try
			{
				$sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level FROM admins WHERE id='$admin_id'");
				$rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
				$has_auth_level = $rlt_auth_check['has_auth_level'];
				$booking_details['has_auth_level'] = $has_auth_level;
				
				if($has_auth_level == '1')
				{
					$auth_1_status      = '0';
					$auth_2_status      = '0';
					$auth_accept_timing = '0000-00-00 00:00:00';
				}
				else
				{
					$auth_1_status      = '1';
					$auth_2_status      = '0';
					$auth_accept_timing = date('Y-m-d H:i',time());
				}
				
				//Add Booking
				$query = "INSERT into bookings (tour_type,city_id,pickup_location, drop_location,
				booking_date,pickup_datetime,rate_id,taxi_type_id, days,drop_city_name,created, modified,
				admin_id,group_id, subgroup_id,ass_code, reason_booking, no_of_seats,
				status_auth1, status_auth2, approved_date,assessment_city, billing_entity, taxivaxi_user_id, booking_email, zone_name) values
				('$tour_type','$city_id','$pickup_location','$drop_location',
				'$booking_datetime','$pickup_datetime','$rate_id','$taxi_type_id','$days','$drop_city_name',now(),now(),
				'$admin_id','$group_id', '$subgroup_id','$ass_code', '$reason_booking', '$no_of_seats',
				'$auth_1_status', '$auth_2_status', '$booking_datetime','$assessment_city','$billing_entity','$taxivaxi_admin_id','$booking_email','$zone_name')";

				if(!mysqli_query($this->db,$query)){
					$response = array('success'=> "0",'error'  => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}

				
				$booking_id = mysqli_insert_id($this->db);
				
				$query      = "INSERT into user_bookings (admin_id,group_id,subgroup_id,booking_id,user_id) values ('$admin_id','$group_id','$subgroup_id','$booking_id','$spoc_id')";
				mysqli_query($this->db, $query);

				if($booking_id){
					$cq = mysqli_query($this->db, "SELECT corporate_code,notification_to_passengers FROM admins WHERE id='$admin_id'");
					$cqr= mysqli_fetch_array($cq, MYSQLI_ASSOC);
					$corporate_code             = $cqr['corporate_code'];
					$reference_no               = "TV".$corporate_code.$booking_id;
					$notification_to_passengers = $cqr['notification_to_passengers'];
					//Add Reference No
					try
					{
						$query = "UPDATE bookings set reference_no = '$reference_no' where id = '$booking_id'";
						mysqli_query($this->db, $query);

						for($i = 0;$i < $no_of_seats;$i++)
						{
							$eid             = $a_id[$i];
							$econtact        = $a_contact[$i];
							$ename           = $a_name[$i];
							$eemail          = $a_email[$i];
							$has_dummy_email = 0;
							
							if($a_id_new[$i] != '')
								$ecid = $a_id_new[$i];
							elseif($a_id_old[$i] != '')
								$ecid = $a_id_old[$i];
							else	
								$ecid  = time() + $i;

							if(!$eemail)
							{
								$eemail = "a".time().$i ."@taxivaxi.com"; //dummy email id
								$has_dummy_email = 1;
							}

							if($a_id[$i])
							{
								$q = "UPDATE people set people_contact = '$econtact', people_email = '$eemail', people_cid = '$ecid', people_name = '$ename' where id = '$eid'";
								mysqli_query($this->db, $q);
						
								$emp_id = $a_id[$i];
								$q      = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
							}

							else
							{
								$emp_id = 0;
								$sqlp   = mysqli_query($this->db,"select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");
								if(mysqli_num_rows($sqlp) > 0)
								{
									$rltp   = mysqli_fetch_array($sqlp,MYSQLI_ASSOC);
									$emp_id = $rltp['id'];
								}
								else
								{
									mysqli_query($this->db,"INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");
									$emp_id = mysqli_insert_id($this->db);
								}
								$q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
							}
							mysqli_query($this->db, $q);
							$eid = NULL;
						}

						if($assistant_id != '')
						{
							$no_of_seats = $no_of_seats + 1;
							mysqli_query($this->db, "INSERT INTO people_bookings (people_id, booking_id) VALUES ('$assistant_id', '$booking_id')");
							mysqli_query($this->db, "UPDATE bookings set no_of_seats = '$no_of_seats' where id = '$booking_id'");
						}

					}
					catch(Exception $e){
						$response = array('success'=> "0",'error'  => $e->getMessage());
						$this->response($this->json($response),200);
					}
					// }

					/////////////////////////////communication
					//Get package name
					$sqll    = mysqli_query($this->db, "SELECT
						r.package_name,
						tt.name `taxi_type_name`
						from bookings `b`
						left join rates `r` on b.rate_id = r.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						where b.id = '$booking_id'");
					$resultl = mysqli_fetch_array($sqll,MYSQLI_ASSOC);

					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['reference_no'] = $reference_no;
					$booking_details['pickup_location'] = $pickup_location;
					$booking_details['pickup_datetime'] = $pickup_datetime;
					$booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
					if($tour_type == '0'){
						$booking_details['trip'] = 'Radio Taxi';
						$booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
					}
					elseif($tour_type == '1'){
						$booking_details['trip'] = 'Local';
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}
					if($tour_type == '0'){
						$booking_details['package'] = 'Radio';
						$booking_details['drop_location'] = $drop_location;
					}
					elseif($tour_type == '1'){
						$booking_details['package'] = $resultl['package_name'];
						$booking_details['drop_location'] = $drop_location;
					}
					else
					{
						$booking_details['package'] = $days . " Days";
						$booking_details['drop_location'] = $drop_city_name;
					}

					if($tour_type == '0'){
						$booking_details['taxi_type_name'] = 'Sedan';
					}
					else
					{
						$booking_details['taxi_type_name'] = $resultl['taxi_type_name'];
					}

					//Get taxi details from taxi_model_id
					$sqll    = mysqli_query($this->db, "SELECT tt.name  from bookings `b` left join taxi_types `tt`
						on b.taxi_type_id = tt.id where b.id = '$booking_id'");
					$resultl = mysqli_fetch_array($sqll,MYSQLI_ASSOC);

					if($tour_type == '0'){
						$booking_details['car_type'] = 'Radio Taxi';
					}
					else
					{
						$booking_details['car_type'] = $resultl['name'];
					}

					//Generate spoc details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name
						from user_bookings `b`
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c    = 1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC)){
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					$company_name = '';
					for($i = 1;$i <= 1;$i++){
						$e_id         = $booking_details['user_cid'];
						$n            = $booking_details['name'];
						$c            = $booking_details['corporate_name'];
						$company_name = $c;
						$e            = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}
					//Generate employee details for email
					$sqlt             = mysqli_query($this->db, "SELECT
						p.people_cid, p.people_name, p.people_email, p.people_contact, p.is_cxo, p.assistant_id, p.home_city
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					$oes              = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n    = $resultt['people_name'];
						$c    = $resultt['people_contact'];
						$e    = $resultt['people_email'];
						$oes[] = $resultt;
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}
					//Approver Details
					$sqla    = mysqli_query($this->db, "SELECT
						sa.name `approver_1`, sa.email `email_approver_1`, sa.contact_no `contact_approver_1`, sa.fcm_regid `approver1_regid`,
						ga.name `approver_2`, ga.email `email_approver_2`, ga.contact_no `contact_approver_2`, ga.fcm_regid `approver2_regid`,
						b.id `bk_id`
						from bookings `b`
						left join subgroups `s` on b.subgroup_id = s.id
						left join subgroup_authenticater `sa` on s.authenticater_id = sa.id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on g.authenticater_id = ga.id
						where b.id = '$booking_id' ");
					$resulta = mysqli_fetch_array($sqla,MYSQLI_ASSOC);
					$booking_details['approver_1'] = $resulta['approver_1'];
					$booking_details['approver_2'] = $resulta['approver_2'];

					$i    = 1;
					//Communicate to all passengers
					$sqlt = mysqli_query($this->db, "SELECT
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC)){
						if($send_email == '1' && $notification_to_passengers == '1'){
							$mail_body = bookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $resultt['people_name']);
							sendEmail($resultt['people_email'],"$reference_no - New Booking ".$company_name,$mail_body);
						}

						if($has_auth_level == '0') //Send SMS to employees if booking is not to be approved by approver
						{
							if($send_sms == '1' && $notification_to_passengers == '1'){
								$m = "Dear ".$resultt['people_name'].",\n\nBooking successfully registered with id ".$reference_no.".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nDrop: ".$booking_details['drop_location']."\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi.";
								//sendESMS($resultt['people_contact'], $m);
								$data['msg'] = $m;
								$data['contact_no'] = $resultt['people_contact'];
								$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
							}

						}
					}

					$booking_details['booking_id'] = $reference_no;
					//Communication to Spoc
					if($send_email == '1'){
						$mail_body = bookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes);
						sendEmail($booking_details['email'],"$reference_no - New Booking ".$company_name,$mail_body);
					}


					if($has_auth_level == '1'){
						if($send_email == '1'){
							//Communication to Approver 1
							$mail_body         = bookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes);
							sendEmail($resulta['email_approver_1'],"$reference_no - New Booking ".$company_name,$mail_body);
							//Communication to Approver 2

							$mail_body         = bookingDetailsToAuthtwo_New($booking_details, $i, $user_details, $employee_details, $oes);
							sendEmail($resulta['email_approver_2'],"$reference_no - New Booking ".$company_name,$mail_body);

							//Send Notification
							$notification_data = array("booking_id"  => $booking_id ,"reference_no"=> $booking_details['reference_no'],"spoc_name"   => $booking_details['name'],"pickup_time" => date('d M Y H:i', strtotime($pickup_datetime)),"pickup_from" => $pickup_location,"drop_to"     => $drop_location,"type"        => "taxi");
							$fcm = new FCM();
							$fcm->send_notification($resulta['approver1_regid'], $notification_data);
							$fcm->send_notification($resulta['approver2_regid'], $notification_data);
						}

						//sms to approver 2
						if($send_sms == '1'){
							$m = "Dear ".$booking_details['approver_2'].",\n\nWe have got a booking with id ".$booking_details['booking_id']." from ".$booking_details['name'].".\nWe request you to take appropriate action on the same.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi.";
							//sendESMS($resulta['contact_approver_2'], $m);
							$data['msg'] = $m;
							$data['contact_no'] = $resulta['contact_approver_2'];
							$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

							$m = "Dear ".$booking_details['approver_1'].",\n\nWe have got a booking with id ".$booking_details['booking_id']." from ".$booking_details['name'].".\nWe request you to take appropriate action on the same.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi.";
							$data['msg'] = $m;
							$data['contact_no'] = $resulta['contact_approver_1'];
							$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
						}
					}

					//sms to spoc
					if($send_sms == '1'){
						$m = "Dear ".$booking_details['name'].",\n\nBooking successfully registered with id ".$booking_details['booking_id'].".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nDrop: ".$booking_details['drop_location']."\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi.";
						//Commented - SMS to SPOC
						/*$data['msg'] = $m;
						$data['contact_no'] = $booking_details['user_contact'];
						$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));*/
					}


					//sms / email to taxivaxi in case there is no approver
					if($has_auth_level == '0'){
						if($send_sms == '1'){
							//$m = "New Booking - ".$booking_details['booking_id'].".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\nTaxiVaxi";

							$m = "New Taxi Booking - ".$booking_details['booking_id'].".<br><br>Pickup from: ".$booking_details['pickup_location']."<br>Pickup Time: ".date('d M Y H:i',strtotime($booking_details['pickup_datetime'])).".<br>Trip Type: ".$booking_details['package'].".<br>Taxi Type: ".$booking_details['taxi_type_name'].".<br><br>Regards,<br>TaxiVaxi";
							sendEmail(TAXIVAXI_TAXI_EMAILS,"New ".$booking_details['trip']." Booking - ".$booking_details['booking_id'],$m);

						}
					}
					//Send SMS
					$this->sendMultipleRequestCurl($sms_nodes);

					//Send Response
					$result = array('access_token'     => $token_id,'Message'          =>"Booking $reference_no Added Successfully",'BookingDetails'   => $result,'BookingId'        => $reference_no,'notification_data'=> $data);
					$success = array('success' => "1","error"   => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'Booking Not Added Successfully');
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		//Get All Bookings with Details
		private function getAllTaxiBookings()
		{
			$token_id = $this->_request['access_token'];
			$type     = $this->_request['type'];
			$auth_id  = $this->checkTaxivaxiAdmin($token_id);
			
			$page_no = $this->_request['page_no'];

			$today    = date('Y-m-d',time());
			
			if(empty($page_no))
					$page_no = 1;
					
			$limit_from = ($page_no - 1) * 10;
			
			$next_limit_from = $page_no * 10;
			
			$has_more_bookings = '0';


			try
			{
				$query = "SELECT b.*, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`
						from bookings `b`
						left join cities `c` on b.city_id = c.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on b.admin_id = a.id";
						
				switch($type)
				{
					case 'active_unassigned':  //Active (Unassigned)
					{
						$query .= " WHERE b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime order by pickup_datetime asc";
						
						if($auth_id == '5') //If Ajay Chouhan, do not show Delhi NCR Bookings
						{
							$query .= " where b.rate_id NOT IN (SELECT id from rates where city_id in (3,7,28,29,30,274,276,285)) and b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime order by pickup_datetime asc";
						}
						break;
					}
					case 'active_assigned': //Active (Assigned)
					{
						$query .= " where b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime order by pickup_datetime asc";
						
						if($auth_id == '5')  //If Ajay Chouhan, do not show Delhi NCR Bookings
						{
							$query .= " where b.rate_id NOT IN (SELECT id from rates where city_id in (3,7,28,29,30,274,276,285)) and b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime order by pickup_datetime asc";
						}
						break;
					}
					case 'archived_assigned':  //Archived Assigned
					{
						$query .= " where b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime order by pickup_datetime desc";
						break;
					}
					case 'archived_unassigned':  //Archived Unassigned
					{
						$query .= " where b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime  order by pickup_datetime desc";
						break;
					}
					case 'cancelled': //Cancelled / Rejected
					{
						$query .= " where b.status_user = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2 order by pickup_datetime desc";
						break;
					}
					case 'operator_issue':
					{
						$query .= " where b.has_operator_issue = 1 ";
						break;
					}
					case 'today':
					{
						$query .= " where b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.pickup_datetime like '%$today%' order by pickup_datetime asc";
						break;
					}
					case 'upcoming':
					{
						$query .= " where DATE_SUB(NOW(), INTERVAL 2 HOUR) < b.pickup_datetime order by pickup_datetime asc";
						break;
					}
				}
				
				$query2 = $query." LIMIT $next_limit_from,10";
				$query .= " LIMIT $limit_from,10";
				//echo $query; die;
				
				$sql2 =  mysqli_query($this->db,$query2);
				if(mysqli_num_rows($sql2) > 0)
				{
					$has_more_bookings = '1';
				}


				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						
						$booking_id = $rlt['id'];
						
						$sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from 
						taxi_booking_accept_log `tbal`
						left join taxivaxi_admins `ta` on tbal.taxivaxi_user_id = ta.id
						WHERE tbal.booking_id = '$booking_id' ORDER BY tbal.accept_time desc LIMIT 1");
						
						if(mysqli_num_rows($sqla) > 0)
						{
							$rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
							$rlt['accepted_by_name'] = $rlta['accepted_by_name'];
						}
						else
						{
							$rlt['accepted_by_name'] = '';
						}

						$sql2       = mysqli_query($this->db,"select u.user_name `spoc_name`,u.user_contact `spoc_contact` from users `u` inner join user_bookings `ub` on ub.user_id = u.id where ub.booking_id = '$booking_id' LIMIT 1");

						if(mysqli_num_rows($sql2) > 0){
							$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$rlt['spoc_name'] = $rlt2['spoc_name'];
							$rlt['spoc_contact'] = $rlt2['spoc_contact'];
						}

						$sql2 = mysqli_query($this->db,"select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

						if(mysqli_num_rows($sql2) > 0){
							$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$rlt['employee_name'] = $rlt2['employee_name'];
							$rlt['employee_contact'] = $rlt2['employee_contact'];
							$rlt['employee_email'] = $rlt2['employee_email'];
							$rlt['employee_cid'] = $rlt2['employee_cid'];
						}
						$result[] = $rlt;
					}
					$result = array('access_token'=> $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' =>$result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}


		public function checkTaxivaxiAdmin($token_id)
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST"){
				$response = array('success'=> "0",'error'  => "Method Not Acceptable");
				$this->response($this->json($response),406);
			}
			if(empty($token_id)){
				$response = array('success'=> "0",'error'  => "Access Token Empty");
				$this->response($this->json($response),200);
			}
			else
			{
				$sql = mysqli_query($this->db, "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0){
					$user = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$user_id = $user['taxivaxi_admin_id'];
					return $user_id;
				}
				else
				{
					$response = array('success'=> "0",'error'  => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}
		
		
		private function searchTaxiBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			
			$booking_id      = $this->_request['booking_id'];
			$pickup_date     = $this->_request['pickup_date'];
			$pickup_location = $this->_request['pickup_location'];
			$city_name         = $this->_request['city_name'];
			$spoc_name         = $this->_request['spoc_name'];
			$people_id       = $this->_request['people_id'];
			$operator_name   = $this->_request['operator_name'];
			
			$page_no = $this->_request['page_no'];
			
			if(empty($page_no))
					$page_no = 1;
					
			$limit_from = ($page_no - 1) * 10;
			
			$next_limit_from = $page_no * 10;
			
			$has_more_bookings = '0';

			try
			{
				$query = "SELECT b.*, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`, u.user_contact `spoc_contact`
				from bookings `b`
				left join cities `c` on b.city_id = c.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join `groups` `g` on b.group_id = g.id
				left join user_bookings `ub` on b.id = ub.booking_id
				left join users `u` on ub.user_id = u.id
				left join admins `a` on b.admin_id = a.id";

				$query .= " WHERE b.reference_no like '%$booking_id%'";

				if($pickup_date){
					if($booking_id)
					$query .= " OR b.pickup_datetime like '$pickup_date%'";
					else
					$query .= " AND b.pickup_datetime like '$pickup_date%'";
				}

				if($pickup_location){
					if($booking_id)
					$query .= " OR b.pickup_location like '%$pickup_location%'";
					else
					$query .= " AND b.pickup_location like '%$pickup_location%'";
				}

				if($city_name){
					if($booking_id)
					$query .= " OR c.name like '%$city_name%'";
					else
					$query .= " AND c.name like '%$city_name%'";
				}
				if($spoc_name){
					if($booking_id)
					$query .= " OR u.user_name like '%$spoc_name%'";
					else
					$query .= " AND u.user_name like '%$spoc_name%'";
				}

				if($operator_name){
					if($booking_id)
					$query .= " OR b.operator_name like '%$operator_name%'";
					else
					$query .= " AND b.operator_name like '%$operator_name%'";
				}

				//$query .= " ORDER BY b.pickup_datetime desc";
				
				$query2 = $query." ORDER BY b.pickup_datetime desc LIMIT $next_limit_from,10";
				$query .= " ORDER BY b.pickup_datetime desc LIMIT $limit_from,10";
				//echo $query; die;
				
				$sql2 =  mysqli_query($this->db,$query2);
				if(mysqli_num_rows($sql2) > 0)
				{
					$has_more_bookings = '1';
				}

				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){

						$booking_id = $rlt['id'];

						$sql2       = mysqli_query($this->db,"select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

						if(mysqli_num_rows($sql2) > 0){
							$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$rlt['employee_name'] = $rlt2['employee_name'];
							$rlt['employee_contact'] = $rlt2['employee_contact'];
							$rlt['employee_email'] = $rlt2['employee_email'];
							$rlt['employee_cid'] = $rlt2['employee_cid'];
						}
						$result[] = $rlt;
					}
					
					$result = array('access_token'=> $token_id,'has_more_bookings' => $has_more_bookings, 'Bookings'    =>$result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found','id'     => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function viewTaxiBooking()
		{
			$token_id   = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.*, c.name `city`, ta.username `created_by`,
					r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
					tm.name `taxi_model_name_o`, tt.name `taxi_type_name`,
					u.user_name, u.email `user_email`, u.user_contact,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.base_rate `booking_base_rate`,i.kms_done,i.extra_hours_charge,i.extra_kms_charge,i.driver,i.extras,i.tax,i.total,i.sub_total,i.is_billed,i.bill_id,i.status `invoice_status`,i.created `invoice_created`,i.start_km,i.end_km,i.extra_kms,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.hours_done,i.extra_hours,
					bill.is_paid,bill.bill_reference_no,bill.created_at `bill_created`,a.corporate_name,a.taxi_mgmt_fee,a.radio_mgmt_fee,a.is_radio_service_tax_applicable,a.is_radio_mgmt_fee_fixed,i.comment_client,i.comment_taxivaxi
					from bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join cities `c` on b.city_id = c.id
					left join rates `r` on b.rate_id = r.id
					left join taxi_models `tm` on b.taxi_model_id = tm.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					left join user_bookings `ub` on ub.booking_id = b.id
					left join users `u` on ub.user_id = u.id
					left join invoice `i` on b.invoice_id = i.id
					left join bills `bill` on i.bill_id = bill.id
					left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
					where  b.id = '$booking_id'");
				$result['invoice_status_str'] = '';
				if(mysqli_num_rows($sql) > 0){
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					switch($result['tour_type']){
						case '0':
						{
							$result['tour_type_name'] = 'Radio';
							break;
						}
						case '1':
						{
							$result['tour_type_name'] = 'Local';
							break;
						}
						case '2':
						{
							$result['tour_type_name'] = 'Outstation';
							break;
						}
					}

					$result2 = array();

					switch($result['invoice_status']){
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
						$result['invoice_status'] = '3';
						break;
						case '8':
						$result['invoice_status_str'] = 'Cancelled';
						break;
					}

					$result['booking_status'] = '';
					if($result['status_user'] == '1'){
						if($result['status_auth1'] == '1' || $result['status_auth2'] == '1'){
							if($result['status_auth_taxivaxi'] == '1')
							$result['booking_status'] = 'Accepted By TaxiVaxi';
							elseif($result['status_auth_taxivaxi'] == '2')
							$result['booking_status'] = 'Rejected By TaxiVaxi';
							elseif($result['status_auth_taxivaxi'] == '3')
							$result['booking_status'] = 'Assigned';
							else
							$result['booking_status'] = 'Approved';
						}
						elseif($result['status_auth1'] == '2' || $result['status_auth2'] == '2')
						$result['booking_status'] = 'Rejected By Approver';
						else
						$result['booking_status'] = 'Pending Approval';
					}
					else
					{
						$result['booking_status'] = 'Cancelled By SPOC';
					}
					$sql2 = mysqli_query($this->db, "SELECT *
						from people `p`
						left join people_bookings `pb` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)){
						array_push($result2, $rlt2);
					}
					$result['People'] = $result2;

					$taxivaxi_comment = '';

					$sql2             = mysqli_query($this->db, "SELECT tc.comment, tc.comment_date, ta.username `comment_by` from
						taxivaxi_taxi_booking_comments `tc`
						left join taxivaxi_admins `ta` on tc.taxivaxi_user_id = ta.id
						where tc.booking_id = '$booking_id' and tc.comment != ''");

					while($rlt2 = mysqli_fetch_array($sql2)){
						$taxivaxi_comment .= "<strong>".$rlt2['comment_by']."</strong>"." [".date('d M Y',strtotime($rlt2['comment_date']))."] : ".$rlt2['comment']."<br>";
					}

					$result['taxivaxi_user_comments'] = $taxivaxi_comment;

					$result = array('access_token' => $token_id,'BookingDetail'=>$result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found','id'     => $admin_id);
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function acceptTaxiBooking()
		{
			$token_id   = $this->_request['access_token'];
			$auth_id    = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT id from bookings WHERE id = '$booking_id' and status_auth_taxivaxi in (1,3)");
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => "Taxi Booking # $booking_id is already accepted.");
					$this->response($this->json($response),200);
				}
				
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth_taxivaxi = '1', tv_accept_reject_date=now() where id = '$booking_id'");

				if($query)
				{
					mysqli_query($this->db,"INSERT INTO taxi_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");
					
					$sqlb    = mysqli_query($this->db, "SELECT
						b.*,
						r.package_name,
						tt.name `taxi_type_name`,
						a.has_auth_level,ssi.sender_id `sms_sender_id`, a.send_accept_sms,a.corporate_name,a.taxivaxi_loc_ot_number,
						u.user_name, u.user_contact, u.email
						from bookings `b`
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join rates `r` on b.rate_id = r.id
						left join admins `a` on b.admin_id = a.id
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id
						inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");

					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					if($resultb['tour_type'] == '1')
					{
						$resultb['trip'] = 'Local';
					}
					else
						$resultb['trip'] = 'Outstation';
					
					$sms_sender_id = $resultb['sms_sender_id'];
					
					//Shall be replaced with proper Sender Name from the Database Later
					if($sms_sender_id == 'TLPARO')
						$sms_sender_name = 'TravelParo'; 
					elseif($sms_sender_id == 'LALVIS')
					{
						$sms_sender_name = 'Fujirebio India Private Limited'; 
						$sms_sender_id = 'TXIVXI';
					}
					else 
						$sms_sender_name = 'TaxiVaxi Corporate';
						
					$send_accept_sms = $resultb['send_accept_sms'];
					$pickup_datetime = date('d M Y h:i A',strtotime($resultb['pickup_datetime']));
					
					if(time() > strtotime($resultb['pickup_datetime']))
					{
						$send_accept_sms = 0;
					}

					//SMS to SPOC in case of Approver not there
					if($resultb['tour_type'] != '0' && $resultb['has_auth_level'] == '0')
					{
						//Get Employees to send SMS
						$sqlt = mysqli_query($this->db, "SELECT
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id' ORDER BY pb.id");

						$oes  = array();
						$i        = 0;
						$oe_names = "";
						while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
						{
							$oes[] = $resultt;
							if($i == 0)
							$oe_names .= $resultt['people_name'];
							else
							$oe_names .= ', '.$resultt['people_name'];
							$i++;
						}

						
						//SMS to SPOC
						if($send_accept_sms == '1')
						{
							$m = "Dear ".$resultb['user_name']."\n\nWe have received the booking from you and the booking is confirmed. The details of your booking are:\n\nBooking Id: ".$resultb['reference_no']."\nPickup From: ".$resultb['pickup_location']."\nPick on: ".$pickup_datetime."\nCar: ".$resultb['taxi_type_name']."\nPassenger: ".$oe_names."\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at ".TAXIVAXI_NUMBER."\n\nRegards\n$sms_sender_name";
							sendESMS($resultb['user_contact'],$m, $sms_sender_id);
							
							if($resultb['admin_id'] == '35') //DLIGHT
							{
								$m = "Dear Akhileshwar Jha\n\nWe have received the booking from you and the booking is confirmed. The details of your booking are:\n\nBooking Id: ".$resultb['reference_no']."\nPickup From: ".$resultb['pickup_location']."\nPick on: ".$pickup_datetime."\nCar: ".$resultb['taxi_type_name']."\nPassenger: ".$oe_names."\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at ".TAXIVAXI_NUMBER."\n\nRegards\n$sms_sender_name";
								sendESMS('8178859659',$m, $sms_sender_id);
							}

							//SMS to all OEs
							foreach($oes as $oe)
							{
								$m = "Dear ".$oe['people_name']."\n\nWe have received the booking for you and the booking is confirmed. The details of your booking are:\n\nBooking Id: ".$resultb['reference_no']."\nPickup From: ".$resultb['pickup_location']."\nPick on: ".$pickup_datetime."\nCar: ".$resultb['taxi_type_name']."\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at ".TAXIVAXI_NUMBER."\n\nRegards\n$sms_sender_name";
								sendESMS($oe['people_contact'],$m, $sms_sender_id);
							}
							if($sms_sender_id == 'TXIVXI')
							{
								$mail_body = taxiBookingAccepted($resultb,$user_details,$employee_details,$oes,'spoc');
								$email_ids = $resultb['email'];
								if($resultb['admin_id'] == '35')
									$email_ids .= ", akhileshwar.jha@dlight.com";
								sendEmail($email_ids,$resultb['reference_no']." - Booking Confirmed",$mail_body,'TaxiVaxi Corporate<corporate@taxivaxi.com>',$cc);
							}
							
						}
						
					}

					$result = array('booking_id'=> $booking_id,'message'   => 'Booking Accepted Successfully');
					$success = array('success' => "1","error"   => "","response"=>$result);

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'Could not Accept!!');
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
	
		private function assignTaxiOperator()
		{
			$token_id     = $this->_request['access_token'];
			$auth_id      = $this->checkTaxivaxiAdmin($token_id);

			$booking_id   = $this->_request['booking_id'];
			$operator_id  = $this->_request['operator_id'];
			$package_name = $this->_request['package_name'];
			$instruction_to_operator = $this->_request['instruction_to_operator'];

			$sqlo         = mysqli_query($this->db, "SELECT * from operators where id = '$operator_id'");
			$resulto      = mysqli_fetch_array($sqlo,MYSQLI_ASSOC);
			$name       = $resulto['operator_name'];
			$email      = $resulto['operator_email'];
			$contact_no = $resulto['operator_contact'];

			$sqlo       = mysqli_query($this->db,"SELECT * from operator_contacts	where operator_id = '$operator_id'");
			if(mysqli_num_rows($sqlo) > 0){
				$resulto = mysqli_fetch_array($sqlo,MYSQLI_ASSOC);
				if($resulto['email'])
				$email .= ",".$resulto['email'];
			}


			//Delete from Operator portal if assigned previously
			mysqli_query($this->db,"DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

			mysqli_query($this->db,"UPDATE bookings SET operator_id='$operator_id', operator_name = '$name',operator_email = '$email',operator_contact = '$contact_no', operator_package = '$package_name', instruction_to_operator = '$instruction_to_operator' where id = '$booking_id'");

			$sqll    = mysqli_query($this->db, "SELECT
				b.*,
				r.package_name,c.name `city`,
				tt.name `taxi_type_namee`,
				g.group_name
				from bookings `b`
				left join `groups` `g` on b.group_id = g.id
				left join rates `r` on b.rate_id = r.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join cities `c` on b.city_id = c.id
				where b.id = '$booking_id'");
			$resultl = mysqli_fetch_array($sqll,MYSQLI_ASSOC);
			$r_no           = $resultl['reference_no'];

			//Generete common varialble for email
			// $pickup_datetime = date();
			$city_id        = $resultl['city_id'];
			$taxi_type_name = $resultl['taxi_type_name'];
			$booking_ref_no = $resultl['reference_no'];
			$booking_details['booking_id'] = $resultl['reference_no'];
			$booking_details['city'] = $resultl['city'];
			$booking_details['pickup_datetime'] = date("d M Y - h:i a", strtotime($resultl['pickup_datetime']));
			$booking_details['pickup_location'] = $resultl['pickup_location'];
			$booking_details['drop_location'] = $resultl['drop_location'];
			$booking_details['instruction_to_operator'] = $resultl['instruction_to_operator'];
			$tour_type = $resultl['tour_type'];

			//Assign Booking to reflect on Operator Portal (Will be replaced with external API)
			if($tour_type == '1' || $tour_type == '2'){
				$sql = mysqli_query($this->db,"SELECT id from operator_bookings where booking_id = '$booking_id'");
				if(mysqli_num_rows($sql) > 0)
				mysqli_query($this->db,"UPDATE operator_bookings set operator_id = '$operator_id', taxi_id = NULL, taxi_reg_no = '', driver_id = NULL, driver_name = '', driver_contact = '', package_name = '$package_name', is_accepted = 0, accept_time = '0000-00-00', is_rejected = 0, reject_time = '0000-00-00', is_assigned = 0, assign_time = '0000-00-00', status = 'Pending' WHERE booking_id = '$booking_id'");
				else
				mysqli_query($this->db,"INSERT INTO operator_bookings (booking_id,booking_ref_no, operator_id, city_id, taxi_type,package_name) VALUES ('$booking_id','$booking_ref_no', '$operator_id', '$city_id', '$taxi_type_name','$package_name')");
			}

			if($tour_type == '0'){
				$booking_details['tour_type'] = 'Radio Taxi';
			}
			elseif($tour_type == '1'){
				$booking_details['tour_type'] = 'Local Package';
			}
			else
			{
				$booking_details['tour_type'] = 'Outstation';
			}

			/*if($tour_type == '0')
			{
			$booking_details['package'] = 'Radio';
			}*/
			if($tour_type == '1'){
				$booking_details['package'] = $package_name;
			}
			else
			{
				$booking_details['package'] = $resultl['days'] . " Days";
			}

			//$booking_details['package'] = $package_name;

			if($tour_type == '0'){
				$booking_details['taxi_type_name'] = 'Sedan';
			}
			else
			{
				$booking_details['taxi_type_name'] = $resultl['taxi_type_namee'];
			}

			//Generate employee details for email
			$sqlt             = mysqli_query($this->db, "SELECT
				p.people_cid, p.people_name, p.people_email, p.people_contact
				from people_bookings `pb`
				left join people `p` on pb.people_id = p.id
				where pb.booking_id = '$booking_id'");
			$employee_details = '';
			while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC)){
				$e_id             = $resultt['people_cid'];
				$n                = $resultt['people_name'];
				$c                = $resultt['people_contact'];
				$e                = $resultt['people_email'];
				$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
			}


			//Communication to Operator
			//$mail_body = bookingDetailsToOperator($booking_details, $employee_details);
			//sendEmail($email,"TaxiVaxi Booking | [".$booking_details['booking_id']."] | [".$booking_details['pickup_datetime']."]",$mail_body);

			//sms to operator
			$sqlt      = mysqli_query($this->db, "SELECT
				p.people_cid, p.people_name, p.people_email, p.people_contact
				from people_bookings `pb`
				left join people `p` on pb.people_id = p.id
				where pb.booking_id = '$booking_id' LIMIT 1");
			$resulttmp = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
			$m = "Dear ".$name.",\nBooking from TaxiVaxi.\nBooking Id: ".$booking_details['booking_id']."\nCar Type: ".$booking_details['taxi_type_name']."\nPackage: ".$booking_details['tour_type']."\nUse: ".$booking_details['package']."\nFrom: ".$booking_details['pickup_location'];
			if($tour_type == '2'){
				$m .= "\nTo: ".$booking_details['drop_location'];
			}
			$m .= "\nTime: ".date('d M Y - H:i', strtotime($resultl['pickup_datetime']))."\nGuest: ".$resulttmp['people_name']."-".$resulttmp['people_contact']."\n\nEmail also Sent. Please allocate Car and Driver to this booking at the earliest.\nRegards\nTaxiVaxi";
			sendESMS($contact_no, $m);


			//Send Response
			$result = array('access_token'=> $token_id,'Message'     => 'Details Sent Successfully',"sms"         => $m,"sql_result"  => $resulttmp);
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}

		private function assignTaxiBooking()
		{
			$token_id       = $this->_request['access_token'];
			$auth_id        = $this->checkTaxivaxiAdmin($token_id);
			$booking_id     = $this->_request['booking_id'];
			$reference_no   = $this->_request['reference_no'];
			$driver_name    = $this->_request['driver_name'];
			$driver_contact = $this->_request['driver_contact'];
			$garage_location= $this->_request['garage_location'];
			$garage_distance= $this->_request['garage_distance'];
			$operator_id    = $this->_request['operator_id'];
			$sqlo           = mysqli_query($this->db, "SELECT *
				from operators
				where id = '$operator_id'");
			$resulto        = mysqli_fetch_array($sqlo,MYSQLI_ASSOC);
			$operator_name    = $resulto['operator_name'];
			$operator_contact = $resulto['operator_contact'];
			$operator_email   = $resulto['operator_email'];
			$taxi_model_id    = $this->_request['taxi_model_id'];
			$taxi_reg_no      = $this->_request['taxi_reg_no'];
			$send_sms         = $this->_request['send_sms'];
			$send_email       = $this->_request['send_email'];
			$send_driver_sms       = $this->_request['send_driver_sms'];

			$sms_nodes        = array();
			try
			{
				//Delete from operator portal if assigned previously
				mysqli_query($this->db,"DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

				$query = mysqli_query($this->db,"UPDATE bookings set external_reference_no = '$reference_no', driver_name = '$driver_name',
					driver_contact='$driver_contact', operator_id = '$operator_id', operator_name = '$operator_name',
					operator_contact = '$operator_contact', operator_email = '$operator_email',
					taxi_model_id = '$taxi_model_id', taxi_reg_no = '$taxi_reg_no', is_assign = 1,
					status_auth_taxivaxi = 3, status = 'Assigned' , assign_date=now(), garage_location = '$garage_location',
					garage_distance = '$garage_distance'
					where id = '$booking_id'");
					
				//Get RM1 and RM2
				$query = mysqli_query($this->db, "SELECT rm1.email `rm1_email`, rm2.email `rm2_email` from bookings `b` left join admin_rms `rm` on b.admin_id = rm.admin_id left join taxivaxi_admins `rm1` on rm.rm1_id = rm1.id left join taxivaxi_admins `rm2` on rm.rm2_id = rm2.id where b.id = '$booking_id' LIMIT 1");
				
				$rm1_email = '';
				$rm2_email = '';
				$cc = array();
				if(mysqli_num_rows($query) > 0)
				{
					$rlt = mysqli_fetch_array($query,MYSQLI_ASSOC);
					$rm1_email = $rlt['rm1_email'];
					$rm2_email = $rlt['rm2_email'];
				}
				
				if($rm1_email && $rm2_email)
					$cc[] = $rm1_email; $cc[] = $rm2_email;
					
				if($query)
				{
					$sqlb    = mysqli_query($this->db, "SELECT b.*,
						r.package_name,
						tm.name `taxi_model_namee`,
						tt.name `tt_name`	,
						a.contact_name `tcs_name`, a.contact_no `tcs_no` ,a.notification_to_passengers, a.taxivaxi_loc_ot_number, ssi.sender_id `sms_sender_id`
						from bookings `b`
						left join rates `r` on b.rate_id = r.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join taxi_models `tm`on b.taxi_model_id = tm.id
						left join admins `a` on b.admin_id = a.id
						left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					$booking_ref_no = $resultb['reference_no'];
					
					$sms_sender_id = $resultb['sms_sender_id'];
					//Shall be replaced with proper Sender Name from the Database Later
					if($sms_sender_id == 'TLPARO')
					{
						$sms_sender_name = 'TravelParo'; 
						$mail_from = "TravelParo<info@travelparo.com>";
						//$send_email = 0;
					}
					elseif($sms_sender_id == 'LALVIS')
					{
						$sms_sender_id = 'ASSIGN';
						$sms_sender_name = 'Fujirebio India Private Limited'; 
						$mail_from = "TaxiVaxi Corporate<corporate@taxivaxi.com>";
						$send_email = 0;
					}
					else 
					{
						$sms_sender_name = 'TaxiVaxi';
						$mail_from = "TaxiVaxi Corporate<corporate@taxivaxi.com>";
					}
						
					//For sms to tcs
					$booking_details['admin_id'] = $resultb['admin_id'];
					$booking_details['tcs_name'] = $resultb['tcs_name'];
					$booking_details['tcs_no'] = $resultb['tcs_no'];
					$booking_details['booking_date'] = $resultb['booking_date'];
					$notification_to_passengers = $resultb['notification_to_passengers'];
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['tour_type'] = $resultb['tour_type'];
					$booking_details['taxi_type_name'] = $resultb['tt_name'];
					$booking_details['id'] = $resultb['id'];
					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['drop_location'] = $resultb['drop_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
					$pickup_datetime = date('d M Y h:i A',strtotime($booking_details['pickup_datetime']));
					$booking_details['taxivaxi_number'] = $resultb['taxivaxi_loc_ot_number'];
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
						$booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
					}
					elseif($resultb['tour_type'] == '1'){
						$booking_details['trip'] = 'Local';
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}
					if($resultb['tour_type'] == '0'){
						$booking_details['package'] = 'Radio';
					}
					elseif($resultb['tour_type'] == '1'){
						$booking_details['package'] = $resultb['package_name'];
					}
					else
					{
						$booking_details['package'] = $resultb['days'] . " Days";
					}
					if($resultb['tour_type'] == '0'){
						$booking_details['taxi_model_name'] = 'Sedan';
					}
					else
					{
						$booking_details['taxi_model_name'] = $resultb['taxi_model_namee'];
					}
					
					$booking_details['taxi_reg_no'] = $resultb['taxi_reg_no'];
					$booking_details['driver_name'] = $resultb['driver_name'];
					$booking_details['driver_contact'] = $resultb['driver_contact'];
					
					//$driver_id = $this->_addDriver($operator_id,$booking_details['driver_name'],$booking_details['driver_contact']);	
					
					//Generate spoc details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name
						from user_bookings `b`
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c    = 1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC)){
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					$company_name = '';
					for($i = 1;$i <= 1;$i++){
						$e_id         = $booking_details['user_cid'];
						$n            = $booking_details['name'];
						$c            = $booking_details['corporate_name'];
						$company_name = $c;
						$e            = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt             = mysqli_query($this->db, "SELECT
						p.*
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					$oes              = array();
					$i        = 0;
					$oe_names = "";
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC)){
						$e_id = $resultt['people_cid'];
						$n    = $resultt['people_name'];
						$c    = $resultt['people_contact'];
						$e    = $resultt['people_email'];
						$oes[] = $resultt;
						if($i == 0)
						$oe_names .= $resultt['people_name'];
						else
						$oe_names .= ', '.$resultt['people_name'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
						$i++;
					}

					$booking_details['booking_id'] = $booking_details['reference_no'];
					if($send_email == '1')
					{
						//Communicate to all spocs
						//$mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);
						$spoc_email = $booking_details['email'];
						if($booking_details['admin_id'] == '35')
							$spoc_email .= ", akhileshwar.jha@dlight.com";
						if($sms_sender_id != 'TLPARO')
							$mail_body = taxiBookingAssigned($booking_details,$user_details,$employee_details,$oes,'spoc');
						else
							$mail_body = tp_taxiBookingAssigned($booking_details,$user_details,$employee_details,$oes,'spoc');
						sendEmail($spoc_email,$booking_details['reference_no']." - Booking Assigned",$mail_body,$mail_from,$cc);
						//Communicate to all employees
						if($notification_to_passengers == '1'){
							foreach($oes as $oe){
								//$mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);
								if($sms_sender_id != 'TLPARO')
									$mail_body = taxiBookingAssigned($booking_details,$user_details,$employee_details,$oes,'oe',$oe['people_name']);
								else
									$mail_body = tp_taxiBookingAssigned($booking_details,$user_details,$employee_details,$oes,'oe',$oe['people_name']);
								sendEmail($oe['people_email'],$booking_details['reference_no']." - Booking Assigned",$mail_body,$mail_from);
							}
						}

					}
					if($send_sms == '1')
					{
						//SMS to SPOC
						$m = "Dear ".$booking_details["name"]."\n\nYour Booking ID ".$booking_details["booking_id"]." is confirmed.\n\nPickup From: ".$booking_details["pickup_location"]."\nPickup on: ".$pickup_datetime."\nCar: ".$booking_details["taxi_model_name"]." (".$booking_details["taxi_reg_no"].")\nDriver: ".$booking_details["driver_name"]." (".$booking_details["driver_contact"].")\nPassenger: ".$oe_names."\n\nFor any assistance, please call us at ".$booking_details['taxivaxi_number']."\n\n$sms_sender_name";

						$data['msg'] = $m;
						$data['contact_no'] = $booking_details['user_contact'];
						$data['sms_sender_id'] = $sms_sender_id;
						$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
						
						if($booking_details['admin_id'] == '35')
						{
							$m = "Dear Akhileshwar Jha\n\nYour Booking ID ".$booking_details["booking_id"]." is confirmed.\n\nPickup From: ".$booking_details["pickup_location"]."\nPickup on: ".$pickup_datetime."\nCar: ".$booking_details["taxi_model_name"]." (".$booking_details["taxi_reg_no"].")\nDriver: ".$booking_details["driver_name"]." (".$booking_details["driver_contact"].")\nPassenger: ".$oe_names."\n\nFor any assistance, please call us at ".$booking_details['taxivaxi_number']."\n\n$sms_sender_name";

							$data['msg'] = $m;
							$data['contact_no'] = '8178859659';
							$data['sms_sender_id'] = $sms_sender_id;
							$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
						}


						//SMS to all Employees
						if($notification_to_passengers == '1')
						{
							foreach($oes as $oe)
							{

								$m = "Dear ".$oe["people_name"]."\n\nYour Booking ID ".$booking_details["booking_id"]." is confirmed.\n\nPickup From: ".$booking_details["pickup_location"]."\nPickup on: ".$pickup_datetime."\nCar: ".$booking_details["taxi_model_name"]." (".$booking_details["taxi_reg_no"].")\nDriver: ".$booking_details["driver_name"]." (".$booking_details["driver_contact"].")\n\nFor any assistance, please call us at ".$booking_details['taxivaxi_number']."\n\nRegards\n$sms_sender_name";

								$data['msg'] = $m;
								$data['contact_no'] = $oe['people_contact'];
								$data['sms_sender_id'] = $sms_sender_id;
								$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
							}
						}

						//sendESMS($driver_contact, $m);
					}
					
					//SMS to driver
					if($send_driver_sms)
					{
						$guest = "";
						$i= 0;
						foreach($oes as $oe)
						{
							$guest .= $oe["people_name"];
							if($i == 0)
							{
								$guest .= " (".$oe['people_contact'].")";
							}
							$guest .= ",";
							$i++;
						}
						$guest = rtrim($guest, ',');
						
						$m = "Booking from TaxiVaxi.\nBooking Id: ".$booking_details['reference_no']."\nCar Type: ".$booking_details['taxi_model_name']."\nFrom: ".$booking_details['pickup_location']."\nTime: ".date('d M Y - h:i a', strtotime($resultb['pickup_datetime']))."\nGuest: ".$guest."\n\nCarry Duty Slip and put the booking Id. Report 15 mins before time.\n\nRegards\nTaxiVaxi";

						$data['msg'] = $m;
						$data['contact_no'] = $booking_details["driver_contact"];
						$data['sms_sender_id'] = 'TXIVXI';
						$sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
					}
					
					//Send SMS
					$this->sendMultipleRequestCurl($sms_nodes);

					$taxi_id   = $this->_addTaxi($operator_id,$taxi_reg_no,$taxi_model_id,$resultb['taxi_type_id']);
					$driver_id = $this->_addDriver($operator_id,$driver_name,$driver_contact);
					
					mysqli_query($this->db, "INSERT INTO operator_bookings (booking_id, booking_ref_no, driver_id, driver_name, driver_contact, taxi_id, taxi_reg_no, is_assigned, status, assign_time) VALUES ('$booking_id', '$booking_ref_no', '$driver_id', '$driver_name', '$driver_contact', '$taxi_id', '$taxi_reg_no', 1, 'Assigned', now())");

					mysqli_query($this->db, "INSERT INTO trip_details (booking_id, driver_id, taxi_id, trip_status) VALUES ('$booking_id','$driver_id','$taxi_id','Driver Assigned')");
					
					//Insert Assign Log
					mysqli_query($this->db, "INSERT INTO taxi_assign_log(booking_id,user_id,driver_id,taxi_id,driver_name, driver_contact, taxi_reg_no, operator_id, external_ref_no) VALUES ('$booking_id','$auth_id','$driver_id','$taxi_id','$driver_name','$driver_contact','$taxi_reg_no','$operator_id','$reference_no')");

					$result    = array('booking_id'=> $booking_id,'message'   => 'Booking Assigned Successfully');
					$success = array('success' => "1","error"   => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'Could not Assign!!');
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function _addTaxi($operator_id,$taxi_reg_no,$taxi_model_id,$taxi_type_id)
		{
			$sql     = mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id') ON DUPLICATE KEY UPDATE taxi_model_id='$taxi_model_id'");
			$taxi_id = mysqli_insert_id($this->db);
			if(!$taxi_id)
			return 0;
			else
			return $taxi_id;
		}

		private function _addDriver($operator_id,$driver_name,$driver_contact)
		{
			$sql = mysqli_query($this->db, "INSERT INTO operator_drivers (operator_id, driver_name, driver_contact) VALUES ('$operator_id','$driver_name','$driver_contact') ON DUPLICATE KEY UPDATE driver_name='$driver_name'");
			$driver_id = mysqli_insert_id($this->db);
			if(!$driver_id)
				return 0;
			else
				return $driver_id;
		}
	
		private function getAllOperators()
		{
			$token_id = $this->_request['access_token'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);

			try
			{
				$sql = mysqli_query($this->db, "SELECT * FROM operators");

				if(mysqli_num_rows($sql) > 0){
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
						array_push($result, $rlt);
					}
					$result = array('access_token'=> $token_id,'Operators'   =>$result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
	
		private function getDistinctOperatorPackages()
		{
			$operator_id = $this->_request['operator_id'];
			$taxi_type_id= $this->_request['taxi_type_id'];
			$city_id     = $this->_request['city_id'];
			$tour_type   = $this->_request['tour_type'];

			try
			{
				$sql = mysqli_query($this->db, "SELECT DISTINCT package_name
					FROM operator_rates
					WHERE operator_id='$operator_id' and taxi_type_id='$taxi_type_id' and city_id='$city_id'");

				if(mysqli_num_rows($sql) > 0){
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
						array_push($result, $rlt);
					}
					$result = array('access_token'=> $token_id,'Packages'    =>$result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
	
		private function getAllTaxiModels()
		{
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from taxi_models");
				if(mysqli_num_rows($sql) > 0){
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
						array_push($result, $rlt);
					}
					$result = array('access_token'=> $token_id,'TaxiModels'       =>$result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function sendMultipleRequestCurl($nodes)
		{
			$curl_arr = array();
			$master     = curl_multi_init();
			$node_count = count($nodes);

			for($i = 0; $i < $node_count; $i++){
				$url = $nodes[$i];
				$curl_arr[$i] = curl_init($url);
				curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
				//curl_setopt($curl_arr[$i], CURLOPT_POST,1);
				curl_multi_add_handle($master, $curl_arr[$i]);
			}

			do
			{
				curl_multi_exec($master,$running);
			} while($running > 0);
		}

		private function isDataUpdated()
		{
			$token_id = $this->_request['access_token'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);
			
			$current_datetime = date('Y-m-d H:i:s', time());
			$last_updated_date = date_add($current_datetime,date_interval_create_from_date_string("-24 hours"));
			
			echo $last_updated_date; die;

			try
			{
				$sql = mysqli_query($this->db, "SELECT id FROM operators where added > '$last_updated_date'");

				if(mysqli_num_rows($sql) > 0){
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
						array_push($result, $rlt);
					}
					$result = array('access_token'=> $token_id,'Operators'   =>$result);
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'No Result Found');
					$this->response($this->json($response),200);
				}
			}
			catch(Exception $e){
				$response = array('success'=> "0",'error'  => $e->getMessage());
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
	}
	
	// Initiiate Library
	$api = new API;
	$api->processApi();
	
?>