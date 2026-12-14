<?php
ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);
require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");
// require_once('../phpMailer/class.phpmailer.php');

include '../simplexlsx.class.php';

define("BASE_URL_IMG","https://corporate.taxivaxi.com/images/");
define("BASE_URL","https://corporate.taxivaxi.com/");


define('BASE_IMG_PATH', "/home3/taxivaxi/public_html/corporate/public_html/images/");
define('BASE_IMG_URL', "https://corporate.taxivaxi.com/images/");

define("TAXIVAXI_NUMBER_WATER_BOTTLE", "9990045953, 8860375872");
define("TAXIVAXI_EMAIL_WATER_BOTTLE", "ankitg@taxivaxi.com, neeraj.tayal@taxivaxi.com");

define("TV_SMS_API","https://corporate.taxivaxi.com/api/sendSMS");

class API extends REST
{

	public $data = "";

	private $db = NULL;

	public function __construct()
	{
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
	private function dbConnect()
	{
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
	public function processApi()
	{
		$func = strtolower(trim(str_replace("/","",$_REQUEST['request'])));
		if((int)method_exists($this,$func) > 0)
		$this->$func();
		else
		$this->response('',404); // If the method not exist with in this class, response would be "Page not found".
	}


	//----------------------------------Bookings - Company Admin------------------------------//

	private function getAllAdminBookings()
	{
		$token_id = $this->_request['access_token'];
		$admin    = $this->checkAdmin($token_id);
		$admin_id = $admin['admin_id'];
		
		$code = $this->_request['assessment_code'];
		$status = $this->_request['status'];

		try
		{
		    
		        $assessmentCodes = array();
                $query1 = "SELECT DISTINCT(b.assessment_code) 
                           FROM water_bottle_bookings b 
                           WHERE company_id = '$admin_id' and b.assessment_date > DATE_SUB(NOW(), INTERVAL 7 DAY)";
                $sql1 = mysqli_query($this->db, $query1);
            
                while ($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)) {
                    $assessmentCodes[] = $rlt1['assessment_code'];
                }
                // echo $code;die;
			$query = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
			dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,
			bc.contact_person_name,bc.contact_person_contact,bc.contact_person_name2,bc.contact_person_contact2, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, cat.category,el.units_required as old_units_required
			from water_bottle_bookings `b`
			INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
			INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
			INNER JOIN cities `c` on dc.city_id = c.id
			INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
			INNER JOIN admins `a` on b.company_id = a.id
			left JOIN water_bottle_booking_edit_logs `el` on el.booking_id = b.id  
			where b.company_id = '$admin_id' and b.assessment_date > DATE_SUB(NOW(), INTERVAL 1 DAY)";
			
			
			
            if($code){
			    $query .= " and b.assessment_code = '$code'";
			}else{
			    $query .= " and b.assessment_code = '$assessmentCodes[0]'";
			}
			
			
			switch($status){
				case 'Delivered':  //Delivered
				{
					$query .= " and b.status IN ('Delivered','Verified')";
					break;
				}
				case 'Verified':  //Verified
				{
					$query .= " and b.status = 'Delivered'";
					break;
				}
				case 'all':  //All
				{
				    $query .= " and b.status IN ('Initiated','Vendor Assigned','In Process','Delivery Scheduled','Out for Delivery','Issue Raised','Pending','Not Available')";
					break;
				}
				case 'cancelled':  //All
				{
				    $query .= " and b.status IN ('Cancelled but Delivered','Cancelled')";
					break;
				}
				case 'Changed':  //All
				{
				    $query .= " and b.status = 'Changed'";
					break;
				}
				default: //UnDelivered
				{
					$query .= " and b.status NOT IN ('Delivered','Verified','Cancelled')";
					break;
				}
			}
			
			$query .= " group by b.id;";
			
// 			print_r($query);die;

			$sql   = mysqli_query($this->db,$query);

			if(mysqli_num_rows($sql) > 0 || mysqli_num_rows($sql1) > 0)
			{
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
				{
					$booking_id = $rlt['id'];
				// 	$status     = $rlt['status'];

					$rlt['booking_type'] = '';

					switch($status)
					{
						case 'Delivered':  //Delivered
						{
							$rlt['booking_type'] = 'delivered';
							break;
						}
						case 'Verified':
						{
							$rlt['booking_type'] = 'delivered';
							break;
						}
						case 'cancelled':
						{
							$rlt['booking_type'] = 'cancelled';
							break;
						}
						case 'Changed':
						{
							$rlt['booking_type'] = 'changed';
							break;
						}
						default: //UnDelivered
						{
							$rlt['booking_type'] = 'undelivered';
							break;
						}
					}
					
					$query_st = "SELECT * from water_bottle_booking_status WHERE booking_id = '$booking_id' ORDER BY id desc LIMIT 1";
					$sql_st   = mysqli_query($this->db,$query_st);
					
					$rlt['remarks'] = '';
					if(mysqli_num_rows($sql_st) > 0)
					{
						$rlt_st = mysqli_fetch_array($sql_st, MYSQLI_ASSOC);
						$rlt['remarks'] = $rlt_st['comment'];
					}
					
					$status     = $rlt['status'];
					
					if($status == 'Verified'){
					    $rlt['status'] = "Delivered";
					}

					if($status == 'Vendor Assigned'){
						$status = 'In Process';
						$rlt['status'] = $status;
					}
					$rlt['status_color'] = $this->getStatusColor($status);
					
					
					$comments = array();
                    $comment_sql = "SELECT * FROM water_bottle_booking_status WHERE booking_id = '$booking_id'";
                    $comment_res = mysqli_query($this->db, $comment_sql);
                    
                    if ($comment_res && mysqli_num_rows($comment_res) > 0) {
                        while ($cmt = mysqli_fetch_assoc($comment_res)) {
                            $comments[] = $cmt;
                            $rlt['last_status'] = $cmt['comment'];
                        }
                    }
                
                    
                    $rlt['booking_comments'] = $comments;

					$result[] = $rlt;
				}
				
				$result = array('access_token'=> $token_id,'Bookings'    =>$result,'assessment_codes' => $assessmentCodes);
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
	
	private function getAllAdminAssessmentCodes()
	{
		$token_id = $this->_request['access_token'];
		$admin    = $this->checkAdmin($token_id);
		$admin_id = $admin['admin_id'];
		
	

		try
		{
		    
		        $assessmentCodes = array();
                $query1 = "SELECT DISTINCT(b.assessment_code) 
                           FROM water_bottle_bookings b 
                           WHERE company_id = '$admin_id' and b.assessment_date > DATE_SUB(NOW(), INTERVAL 7 DAY)";
                $sql1 = mysqli_query($this->db, $query1);
            
                while ($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)) {
                    $assessmentCodes[] = $rlt1['assessment_code'];
                }
            
			

			if(mysqli_num_rows($sql1) > 0)
			{
				$success = array('success' => "1","error"   => "","response"=> $assessmentCodes);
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


	//*********************************************************************************************************************//
	//SPOCS
	//**************************************************************************************************//


	//----------------------------------Spoc - Profile------------------------------//


	//Get All SPOC's Bookings with Details
	private function getAllSpocBookings()
	{
		$token_id = $this->_request['access_token'];
		$spoc_id  = $this->checkEmployee($token_id);
		$type     = $this->_request['type'];

		try
		{
			switch($type){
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
					here b.user_id = $spoc_id and b.is_invoice = 0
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
			$sql          = mysqli_query($this->db,$query);
			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$booking_id = $rlt['id'];
					$sql2       = mysqli_query($this->db, "SELECT * from meal_booking_contacts where booking_id = '$booking_id'");
					$contacts   = array();
					if(mysqli_num_rows($sql2) > 0){
						while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)){
							$contacts[] = $rlt2;
						}
					}
					$rlt['Contacts'] = $contacts;

					$sql2 = mysqli_query($this->db, "SELECT * from meal_booking_quant_time where booking_id = '$booking_id'");
					$meals= array();
					if(mysqli_num_rows($sql2) > 0){
						while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)){
							$meals[] = $rlt2;
						}
					}
					$rlt['Meals'] = $meals;
					array_push($result, $rlt);
				}

				$result = array('access_token'=> $token_id,'Bookings'    =>$result);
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


	//Add Hotel Booking

	public function addBooking()
	{
		$token_id = $this->_request['access_token'];
		$user_type= $this->_request['user_type'];
		//Spoc Id
		$spoc_id  = 0;
		if($user_type == 'TaxiVaxi'){
			$spoc_id = $this->_request['spoc_id'];
		}
		else
		$spoc_id          = $this->checkEmployee($token_id);
		$admin_id         = intval($this->_request['admin_id']);
		$group_id         = intval($this->_request['group_id']);
		$subgroup_id      = intval($this->_request['subgroup_id']);
		$city_id          = intval($this->_request['city_id']);
		$ass_code         = $this->_request['ass_code'];
		$reason_booking   = mysqli_escape_string($this->db,$this->_request['reason_booking']);
		$location_name    = mysqli_escape_string($this->db,$this->_request['location_name']);
		$location_address = mysqli_escape_string($this->db,$this->_request['location_address']);
		$delivery_date    = $this->_request['delivery_date'];

		$contacts         = $this->_request['contacts'];
		$meals            = $this->_request['meals'];


		$sql_auth_check   = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
		$rlt_auth_check   = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
		$has_auth_level   = $rlt_auth_check['has_auth_level'];
		$corporate_code   = $rlt_auth_check['corporate_code'];
		$auth_accept_time = date('Y-m-d H:i:s',time());
		$status           = 1;
		$has_auth_level   = '0';
		if($has_auth_level == '1'){
			$status_approver = '0';
			$auth_accept_time= "0000-00-00 00:00:00";
		}
		else
		{
			$status_approver = '1';
			$auth_accept_time= date('Y-m-d H:i:s',time());
			$status          = 2;
		}

		$query = "INSERT into meal_bookings (admin_id, group_id, subgroup_id,
		user_id, city_id, delivery_date, location_name, location_address, assessment_code, reason_of_booking, status_approver, auth_accept_time, status)
		VALUES
		('$admin_id', '$group_id', '$subgroup_id','$spoc_id', '$city_id','$delivery_date','$location_name', '$location_address', '$ass_code', '$reason_booking','$status_approver', '$auth_accept_time', $status)";

		if(!mysqli_query($this->db,$query)){
			$response = array('success'=> "0",'error'  => mysqli_error($this->db));
			$this->response($this->json($response),200);
		}

		$booking_id   = mysqli_insert_id($this->db);
		$reference_no = "TV"."TADKA".$booking_id;
		try
		{
			$query = "UPDATE meal_bookings set reference_no = '$reference_no' where id = '$booking_id'";
			mysqli_query($this->db, $query);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}

		//Insert Contact Details
		foreach($contacts as $contact){
			$contact_name = $contact['contact_name'];
			$contact_no   = $contact['contact_no'];
			$contact_email= $contact['contact_email'];
			//Insert into meal_booking_contacts
			$q            = "INSERT into meal_booking_contacts (booking_id, contact_name, contact_no, contact_email) VALUES ('$booking_id', '$contact_name', '$contact_no', '$contact_email')";
			mysqli_query($this->db, $q);
		}

		//Insert Location
		$q            = "INSERT into meal_delivery_centres (admin_id, location_name, location_address) VALUES ('$admin_id', '$location_name', '$location_address')";
		mysqli_query($this->db, $q);

		$meal_details = "";
		//Insert Meal Quantities and Delivery Time
		foreach($meals as $meal){
			$meal_type     = $meal['meal_type'];
			$quantity      = $meal['quantity'];
			$delivery_time = $meal['delivery_time'];
			//Insert into meal_booking_quant_time
			$q             = "INSERT into meal_booking_quant_time (booking_id, meal_type, quantity, delivery_time) VALUES ('$booking_id', '$meal_type', '$quantity', '$delivery_time')";
			mysqli_query($this->db, $q);

			$meal_details .= "$meal_type($quantity) - $delivery_time.\n";
		}


		$sql             = mysqli_query($this->db,"select b.*,c.name `city`, u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` from meal_bookings `b`
			left join cities `c` on b.city_id = c.id
			left join users `u` on b.user_id = u.id
			left join `groups` `g` on b.group_id = g.id
			left join group_authenticater `ga` on ga.id = g.authenticater_id
			left join subgroups `sg` on b.subgroup_id = sg.id
			left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
			where b.id = '$booking_id'");

		$booking_details = array();
		if(mysqli_num_rows($sql) > 0){
			$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
		}
		else
		{
			$response = array('success'=> "0",'error'  => "Booking Not Added");
			$this->response($this->json($response),200);
		}

		$booking_details['booking_id'] = $booking_details['reference_no'];
		$ref_no    = $booking_details['reference_no'];

		//Communication to Spoc
		$mail_body = mealBookingCreatedToSPOC($booking_details,$oes);
		//sendEmail($booking_details['email'],"New Booking - $ref_no",$mail_body);

		$sms_nodes = array();
		//Email to Employee
		foreach($contacts as $contact){
			$mail_body = mealBookingCreatedToEmployee($booking_details,$contact,$contact["contact_name"]);
			//sendEmail($oe['contact_email'],"New Booking - $ref_no",$mail_body);

			//sms to contacts
			$m         = '';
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
		$m         = "Dear ".$booking_details['approver2_name'].",\n\nWe have got a meal request with id ".$booking_details['reference_no']." from ".$booking_details['user_name'].".\nWe request you to take appropriate action on the same.\nMeal Type: ".$booking_details['meal_type']."\nAddr: ".$addr."\nUnits: ".$booking_details['no_of_units']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
		$data['contact_no'] = $booking_details['approver2_contact'];
		$data['msg'] = $m;
		//$sms_nodes[] = sprintf(" % s? % s", TV_SMS_API, http_build_query($data));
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

		if($has_auth_level != '1'){
			//sms to neeraj
			$m = "New Meal Request Generated.\n\nID: ".$booking_details['reference_no']."\n\nMeal Type: ".$booking_details['meal_type']."\nDelivery Time: ".$booking_details['time_of_delivery']."\nAddr: ".$addr."\nUnits: ".$booking_details['no_of_units']."\n\nTaxiVaxi";
			sendESMS('9881102875', $m);
		}
		$result = array('access_token'=> $token_id,'Message'     =>'Booking Added Successfully');
		$success = array('success' => "1","error"   => "","response"=>$result);
		$this->response($this->json($success), 200);
	}



	//*********************************************************************************************************************//
	//Taxivaxi Portal
	//**************************************************************************************************//



	//Get All Bookings with Details


	private function getAllTaxivaxiBookings()
	{
		$token_id = $this->_request['access_token'];
		$code   = $this->_request['assessment_code'];
		$status   = $this->_request['status'];
		$auth_id  = $this->checkTaxivaxiAdmin($token_id);
		try
		{
		        $assessmentCodes = array();
                $query1 = "SELECT DISTINCT(b.assessment_code) 
                           FROM water_bottle_bookings b 
                           WHERE b.assessment_date > DATE_SUB(NOW(), INTERVAL 7 DAY)";
                $sql1 = mysqli_query($this->db, $query1);
            
                while ($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)) {
                    $assessmentCodes[] = $rlt1['assessment_code'];
                }
                
			$query = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
			dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,
			v.name `vendor_name`,
			bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name,bc.contact_person_name2,bc.contact_person_contact2, bc.vendor_contact_person_contact, cat.category, wbb.name `brand_name`,el.units_required as old_units_required
			from water_bottle_bookings `b`
			LEFT JOIN water_bottle_brands `wbb` on b.brand_id = wbb.id
			LEFT JOIN water_bottle_vendors `v` on b.vendor_id = v.id
			INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
			INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
			INNER JOIN cities `c` on dc.city_id = c.id
			INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
			INNER JOIN admins `a` on b.company_id = a.id    
			left JOIN water_bottle_booking_edit_logs `el` on el.booking_id = b.id    
			WHERE b.assessment_date > DATE_SUB(NOW(), INTERVAL 7 DAY)";
			
			if($code){
			    $query .= " and b.assessment_code = '$code'";
			}else{
			    $query .= " and b.assessment_code = '$assessmentCodes[0]'";
			}

			switch($status){
				case 'Delivered':  //Delivered
				{
					$query .= " and b.status = 'Delivered'";
					break;
				}
				case 'Verified':  //Verified
				{
					$query .= " and b.status = 'Verified'";
					break;
				}
				case 'all':  //All
				{
					break;
				}
				case 'cancelled':  //All
				{
				    $query .= " and b.status IN ('Cancelled but Delivered','Cancelled')";
					break;
				}
				case 'Changed':  //All
				{
				    $query .= " and b.status = 'Changed'";
					break;
				}
				default: //UnDelivered
				{
					$query .= " and b.status NOT IN ('Delivered','Verified','Cancelled')";
					break;
				}
			}


            // Get Operation Management Access Details
			$user_id = $this->_request['user_id'];
			$sql_get_access = mysqli_query($this->db, "SELECT admin_id from admin_oms where om_id = '$user_id' and service_type_id = 5");
			$rslt_access = "";
			while ($rlt = mysqli_fetch_array($sql_get_access, MYSQLI_ASSOC)) {
					//array_push($rslt_access, $rlt);
					$rslt_access = $rlt['admin_id'].",";
					
			}

			if(mysqli_num_rows($sql_get_access) > 0){
				$query.= " AND b.admin_id IN ('$rslt_access')";
			}
			
			// END Get Operation Management Access Details
			
			$query .= " group by b.id;";

			$sql = mysqli_query($this->db,$query);
			
			    
			
			if(mysqli_num_rows($sql) > 0 || mysqli_num_rows($sql1) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$booking_id = $rlt['id'];
					$status     = $rlt['status'];

					$rlt['status_color'] = $this->getStatusColor($status);
					
					$comments = array();
                    $comment_sql = "SELECT * FROM water_bottle_booking_status WHERE booking_id = '$booking_id'";
                    $comment_res = mysqli_query($this->db, $comment_sql);
                    
                    if ($comment_res && mysqli_num_rows($comment_res) > 0) {
                        while ($cmt = mysqli_fetch_assoc($comment_res)) {
                            $comments[] = $cmt;
                            $rlt['last_status'] = $cmt['comment'];
                        }
                    }
                
                    
                    $rlt['booking_comments'] = $comments;

					$result[] = $rlt;
				}
				
				// Final result structure
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result,
                    'assessment_codes' => $assessmentCodes
                );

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



	private function viewBooking()
	{
		$token_id   = $this->_request['access_token'];
		// $auth_id = $this->checkTaxivaxiAdmin($token_id);
		$booking_id = $this->_request['booking_id'];
		try
		{
			$sql = mysqli_query($this->db, "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
				dc.center_name, dc.center_code, dc.center_address, dc.center_pincode, dc.city_id,
				v.id `vendor_id`,v.name `vendor_name`, wbb.name `brand_name`,
				bc.contact_person_name,bc.contact_person_contact, bc.contact_person_email, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, bc.vendor_contact_person_email, cat.category, i.taxable_amount, i.tax, i.delivery_fee, i.sub_total, i.voucher, vi.id `vendor_invoice_id`, vi.taxable_amount `vendor_taxable_amount`, vi.tax `vendor_tax`, vi.delivery_fee `vendor_delivery_fee`,vi.delivery_gst `vendor_delivery_gst`, vi.sub_total `vendor_sub_total`, vi.voucher `vendor_voucher`
				from water_bottle_bookings `b`
				LEFT JOIN water_bottle_brands `wbb` on b.brand_id = wbb.id
				LEFT JOIN water_bottle_vendors `v` on b.vendor_id = v.id
				INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
				INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
				INNER JOIN cities `c` on dc.city_id = c.id
				INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
				INNER JOIN admins `a` on b.company_id = a.id
				LEFT JOIN water_bottle_invoices `i` on b.invoice_id = i.id
				LEFT JOIN water_bottle_vendor_invoices `vi` on vi.booking_id = b.id
				where  b.id = '$booking_id' LIMIT 1");

			//$sql = mysqli_query("CALL insert('$booking_id')");

			if(mysqli_num_rows($sql) > 0){
				$result      = mysqli_fetch_array($sql, MYSQLI_ASSOC);

				$status      = $result['status'];
				$city_id     = $result['city_id'];
				$category_id = $result['category_id'];
				
				$result['main_status'] = $status;
				
				if($status == 'Verified'){
				    $status = 'Delivered';
					$result['main_status'] =$status;
				}

				if($status == 'Vendor Assigned'){
					$status = 'In Process';
					$result['main_status'] = $status;
				}

                
				$result['status_color'] = $this->getStatusColor($status);

				$sql2    = mysqli_query($this->db, "SELECT v.id, v.name, v.contact, r.per_unit_price from water_bottle_vendors `v` inner join water_bottle_vendor_rates `r` on v.id = r.vendor_id WHERE r.city_id = '$city_id' and r.category_id = '$category_id'");

				$vendors = array();
				while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC)){
					$vendors[] = $rlt2;
				}
				
				$result['Vendors'] = $vendors;
				
				$sql2    = mysqli_query($this->db, "SELECT * from water_bottle_brands");

				$brands = array();
				while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC)){
					$brands[] = $rlt2;
				}

				$result['Brands'] = $brands;

				$result = array('access_token'=> $token_id,'Booking'     =>$result);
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

	private function getBookingReport()
	{
		$token_id = $this->_request['access_token'];
		$user_type= $this->_request['user_type'];
		if($user_type == 'taxivaxi')
		$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

		elseif($user_type == 'admin'){
			$admin    = $this->checkAdmin($token_id);
			$admin_id = $admin['admin_id'];
		}

		$assessment_code = $this->_request['from_date'];
// 		$to_date   = $this->_request['to_date'];
		$company_id= $this->_request['company_id'];
// 		$city_id   = $this->_request['city_id'];
// 		$vendor_id = $this->_request['vendor_id'];
// 		$status    = $this->_request['status'];

		$query     = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
		dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,
		v.name `vendor_name`,
		bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, cat.category, wbb.name `brand_name`,
		(
                SELECT wbs2.comment
                FROM water_bottle_booking_status wbs2
                WHERE wbs2.booking_id = b.id
                AND TRIM(wbs2.comment) != ''
                ORDER BY wbs2.status_date DESC
                LIMIT 1
            ) AS latest_comment
		from water_bottle_bookings `b`
		INNER JOIN water_bottle_brands `wbb` on b.brand_id = wbb.id
		LEFT JOIN water_bottle_vendors `v` on b.vendor_id = v.id
		INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
		INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
		INNER JOIN cities `c` on dc.city_id = c.id
		INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
		INNER JOIN admins `a` on b.company_id = a.id WHERE b.assessment_date > DATE_SUB(NOW(), INTERVAL 1 DAY)";
		
		if($assessment_code){
			$query .= " and b.assessment_code = '$assessment_code'";
		}
		
// 		$response = array('success'=> "0",'error'  => $query);
// 		$this->response($this->json($response),200);


// 		if($from_date && $to_date){
// 			$query .= " AND b.assessment_date between '$from_date' and '$to_date'";
// 		}
// 		switch($status){
// 			case 'delivered':
// 			{
// 				$query .= " AND b.status in ('Delivered','Verified')";
// 				break;
// 			}
// 			case 'undelivered':
// 			{
// 				$query .= " AND b.status NOT IN ('Delivered','Verified')";
// 				break;
// 			}
// 			case 'all':
// 			{
// 				break;
// 			}
// 			default:
// 			{
// 				break;
// 			}
// 		}

		if($company_id != 'all' && $company_id != '')
		    $query .= " AND b.company_id = '$company_id'";

// 		if($vendor_id != 'all')
// 		$query .= " AND b.vendor_id = '$vendor_id'";

		$query .= " ORDER BY b.id";

// 		$response = array('success' => "0", 'error' => $query);
// 		$this->response($this->json($response),200);

		$sql1   = mysqli_query($this->db, $query);

		$i      = 0;
		$result = array();
		while($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)){
			$i++;
			$rlt2['S.No'] = $i;
			$rlt2['Booking ID'] = $rlt1['reference_no'];
			$rlt2['City'] = $rlt1['city'];
			$rlt2['Center Code'] = $rlt1['center_code'];
			$rlt2['Center Name'] = $rlt1['center_name'];
			$rlt2['Center Address'] = $rlt1['center_address'];
			$rlt2['Center Pincode'] = $rlt1['center_pincode'];
			$rlt2['Assessment Code'] = $rlt1['assessment_code'];
			$rlt2['SPOC Name'] = $rlt1['contact_person_name'];
			$rlt2['Contact Number'] = $rlt1['contact_person_contact'];
			$rlt2['Email ID'] = $rlt1['contact_person_email'];
			$rlt2['Candidates Mapped'] = $rlt1['candidates_mapped'];
			$rlt2['Units Required'] = $rlt1['units_required'];
			$rlt2['Units Per Carton'] = $rlt1['units_per_carton'];
			$rlt2['No. Of Cartons'] = $rlt1['no_of_cartons'];
			$rlt2['Units to be Delivered'] = $rlt1['units_to_be_delivered'];
			$rlt2['Price Per Unit'] = $rlt1['per_unit_price'];
			$rlt2['Delivery Charges'] = $rlt1['delivery_fee'];

			if($user_type == 'taxivaxi'){
				$rlt2['Vendor Name'] = $rlt1['vendor_name'];
				$rlt2['Brand Name'] = $rlt1['brand_name'];
				$rlt2['Vendor Contact Person Name'] = $rlt1['vendor_contact_person_name'];
				$rlt2['Vendor Contact Person Contact'] = $rlt1['vendor_contact_person_contact'];
				$rlt2['Vendor Price Per Unit'] = $rlt1['vendor_per_unit_price'];
				$rlt2['Vendor Delivery Fee'] = $rlt1['vendor_delivery_fee'];
			}

			$rlt2['Status'] = $rlt1['status'];
			if($user_type != 'taxivaxi' && $rlt1['status'] == 'Vendor Assigned'){
				$rlt2['Status'] = 'In Process';
			}elseif($rlt1['status'] == 'Changed'){
			    $rlt2['Status'] = 'Center Bottle Count Change ';
			}
			
			$due_delivery_date = $rlt1['due_delivery_date'];
			
			if($due_delivery_date != '0000-00-00' && $due_delivery_date != '1899-12-30')
				$rlt2['Scheduled Delivery Date'] = date('d M Y', strtotime($due_delivery_date));
			else
				$rlt2['Scheduled Delivery Date'] = "NA";
				
			$delivery_date= $rlt1['delivery_date'];
				
			if($delivery_date != '0000-00-00' && $delivery_date != '1899-12-30')
				$rlt2['Delivery Date'] = date('d M Y', strtotime($delivery_date));
			else
				$rlt2['Delivery Date'] = "NA";
					
			
			
			$rlt2['Remark'] = $rlt1['latest_comment'];

			array_push($result, $rlt2);

		}

		try
		{
			if(count($result) > 0){
				$result = array('access_token'=> $token_id,'Bookings'    =>$result);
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

	/* Add Hotel Voucher */
	private function addVendorVoucher()
	{
		$token_id   = $this->_request['access_token'];
		$admin_id   = $this->checkTaxivaxiAdmin($token_id);

		// Request Parameters
		$invoice_id = $this->_request['invoice_id'];
		$voucher    = $this->_request['voucher'];

		try
		{
			$query = "update meal_invoice set voucher = '$voucher' where id = '$invoice_id'";
			mysqli_query($this->db, $query);

			$result= array('invoice_id'=> $invoice_id,'image'     => $voucher);
			$result = array('access_token'=> $token_id,'invoice'     =>$result);
			$success = array('success' => "1",'message' => "Hotel Voucher Added Successfully!!!",'error'   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function getAllVendors()
	{
		$token_id = $this->_request['access_token'];
		//$admin_id = $this->checkTaxivaxiAdmin($token_id);

		try
		{
			$sql = mysqli_query($this->db, "SELECT vb.*, GROUP_CONCAT(b.name) AS brand_names FROM water_bottle_vendors vb
			LEFT JOIN water_bottle_brands b ON FIND_IN_SET(b.id, vb.brand_ids)
			WHERE vb.is_deleted = 0 GROUP BY vb.id");

			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$vendor_id = $rlt['id'];
					$sql2      = mysqli_query($this->db,"SELECT * from water_bottle_vendor_contacts where vendor_id = '$vendor_id'");
					$contacts  = array();
					while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC)){
						$contacts[] = $rlt2;
					}
					$rlt['Contacts'] = $contacts;
					array_push($result, $rlt);
				}
				$result = array('access_token'=> $token_id,'Vendors'     =>$result);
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

	private function addVendor()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkTaxivaxiAdmin($token_id);
		
		$operator_details = $this->_request['operator_details'];
		
		$contacts = $operator_details['contacts'];
		$category = $operator_details['category'];
		$brand_array = $operator_details['brand'];
		$brand = '';
        foreach($brand_array as $brand_id)
        {
            $brand .= $brand_id.",";
        }
        $brand = rtrim($brand,",");
		
		try
		{
		    
		    $sql = mysqli_query($this->db, "SELECT id form water_bottle_vednors where name ='".$operator_details['name']."' and contact='".$operator_details['contact']."'");

			if(mysqli_num_rows($sql) > 0){
				$success = array('success' => "1","error"   => "This vendor has already been added with the same contact number.");
				$this->response($this->json($success), 200);
			}
		
			$query = "INSERT INTO water_bottle_vendors (name, email, contact, address,website,beneficiary_name,beneficiary_account_no,
			bank_name,ifsc_code,gst_id,added_by,category_of_vendor,brand_ids) 
			VALUES ('".$operator_details['name']."','".$operator_details['email']."','".$operator_details['contact']."',
			'".$operator_details['address']."','".$operator_details['website']."','".$operator_details['beneficiary_name']."',
			'".$operator_details['beneficiary_account_no']."','".$operator_details['bank_name']."','".$operator_details['ifsc_code']."',
			'".$operator_details['gst_id']."','$auth_id','$category','$brand')";
			
				
			mysqli_query($this->db, $query);
			
		
			if(!mysqli_error($this->db))
			{
				$vendor_id = mysqli_insert_id($this->db);
				
				for($i=0; $i < count($contacts); $i++)
				{
					if($contacts[$i]['name'] && $contacts[$i]['phone'])
					{
						$query = "INSERT INTO water_bottle_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id','".$contacts[$i]['name']."','".$contacts[$i]['email']."','".$contacts[$i]['phone']."')";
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

	private function getVendorRate()
	{
		$token_id    = $this->_request['access_token'];
		$admin_id    = $this->checkTaxivaxiAdmin($token_id);

		$vendor_id   = $this->_request['vendor_id'];
		$category_id = $this->_request['category_id'];
		$city_id     = $this->_request['city_id'];
		$brand_id = $this->_request['brand_id'];

		try
		{
		    $query = "SELECT r.per_unit_price,r.per_carton_cost FROM water_bottle_vendor_rates `r` inner join water_bottle_vendors `v` on r.vendor_id = v.id where r.vendor_id = '$vendor_id' and r.city_id = '$city_id' and r.category_id = '$category_id' ";
		    
		    if($brand_id){
		        $query .= " and brand_id ='$brand_id'";
		    }
			$sql = mysqli_query($this->db, $query);

			if(mysqli_num_rows($sql) > 0){
				$rlt    = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				
				$query = "SELECT r.* FROM water_bottle_brands `r` inner join water_bottle_vendor_rates `v` on r.id = v.brand_id where v.vendor_id = '$vendor_id' and v.city_id = '$city_id' and v.category_id = '$category_id' ";
		        $sql = mysqli_query($this->db, $query);
                
                $brands =[];
    			if(mysqli_num_rows($sql) > 0){
    				while($rlt1    = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
    				    $brands[] = $rlt1;
    				}
    				
    			}

				$result = array('access_token'=> $token_id,'VendorRate'  =>$rlt,'brands'=>$brands);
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
	
	private function getVendorRateDetails()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkTaxivaxiAdmin($token_id);
		$rate_id = $this->_request['rate_id'];
		
		try
		{
			$sql = mysqli_query($this->db, "SELECT * from water_bottle_vendor_rates where id = '$rate_id'");
			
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

	private function editVendor()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkTaxivaxiAdmin($token_id);
		
		$vendor_id = $this->_request['vendor_id'];
		$vendor_details = $this->_request['vendor_details'];
		
		$contacts = $vendor_details['contacts'];
		$category = $vendor_details['category'];
		$brand_array = $vendor_details['brand'];
		$brand = '';
        foreach($brand_array as $brand_id)
        {
            $brand .= $brand_id.",";
        }
        $brand = rtrim($brand,",");
		
		try
		{
			
			$query = "UPDATE water_bottle_vendors set name = '".$vendor_details['vendor_name']."', 
			email = '".$vendor_details['vendor_email']."', contact = '".$vendor_details['vendor_contact']."',
			address = '".$vendor_details['vendor_address']."',website = '".$vendor_details['website']."',
			beneficiary_name = '".$vendor_details['beneficiary_name']."', 
			beneficiary_account_no = '".$vendor_details['beneficiary_account_no']."',
			bank_name = '".$vendor_details['bank_name']."',ifsc_code = '".$vendor_details['ifsc_code']."',
			gst_id = '".$vendor_details['gst_id']."', last_modified_by = '$auth_id',category_of_vendor ='$category',brand_ids='$brand' where id = '$vendor_id'";
			
			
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
						
						$id = (int) $contact['id']; // casting to integer if it's numeric
                        
                        if ($id === 0) {
                            $query = "INSERT INTO water_bottle_vendor_contacts (vendor_id, name, email, phone) 
                                      VALUES ($vendor_id, '$name', '$email', '$phone')";
                        } else {
                            $query = "UPDATE water_bottle_vendor_contacts 
                                      SET vendor_id = $vendor_id, name = '$name', email = '$email', phone = '$phone' 
                                      WHERE id = $id";
                        }
                        
                        
                        
                        if (!mysqli_query($this->db, $query)) {
                            $success = array('success' => "0", "error" => mysqli_error($this->db));
				            $this->response($this->json($success), 200);
                        }
						
						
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

	private function getVendorDetails()
	{
		$token_id = $this->_request['access_token'];
		$admin_id = $this->checkTaxivaxiAdmin($token_id);
		
		$vendor_id = $this->_request['vendor_id'];
		
		try
		{
			$sql = mysqli_query($this->db, "SELECT wbv.*, GROUP_CONCAT(wb.name) AS brand_names
            FROM water_bottle_vendors wbv
            LEFT JOIN water_bottle_brands wb ON FIND_IN_SET(wb.id, wbv.brand_ids)
            WHERE wbv.id = '$vendor_id'
            GROUP BY wbv.id
            ");
			
			if(mysqli_num_rows($sql) > 0)
			{
				$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$vendor_id = $rlt['id'];
				$sql2 = mysqli_query($this->db,"SELECT * from water_bottle_vendor_contacts where vendor_id = '$vendor_id'");
				$contacts = array();
				while($rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC))
				{
					$contacts[] = $rlt2;
				}
				$rlt['Contacts'] = $contacts;
				
				$sql2 = mysqli_query($this->db,"SELECT * from water_bottle_payment_requests where vendor_id = '$vendor_id'");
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

	private function getAllVendorRates()
	{
		$token_id    = $this->_request['access_token'];
		$user        = $this->_request['user'];
		$is_download = $this->_request['is_download'];

		try
		{
			if($user == 'Vendor'){

			}
			elseif($user == 'Taxivaxi'){
				$admin_id = '';
				$sql      = mysqli_query($this->db, "SELECT r.*, brand.name `brand_name`, c.name `city_name`, v.name `vendor_name`, cat.category
					FROM water_bottle_vendor_rates `r`
					LEFT JOIN water_bottle_brands `brand` on r.brand_id = brand.id
					INNER JOIN water_bottle_categories `cat` on r.category_id = cat.id
					INNER JOIN cities `c` on r.city_id=c.id
					INNER JOIN water_bottle_vendors `v` on r.vendor_id = v.id
					WHERE v.is_deleted = 0 
					ORDER BY v.id");
			}

			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$rlt2['Vendor Id'] = $rlt['vendor_id'];
					$rlt2['Vendor Name'] = $rlt['vendor_name'];
					$rlt2['City Id'] = $rlt['city_id'];
					$rlt2['City Name'] = $rlt['city_name'];
					$rlt2['Category'] = $rlt['category'];
					$rlt2['Price'] = $rlt['per_unit_price'];

					if($is_download == '1')
					array_push($result, $rlt2);
					else
					array_push($result, $rlt);
				}
				$result = array('access_token'=> $token_id,'Rates'       =>$result);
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


	private function addVendorRate()
	{
		$token_id          = $this->_request['access_token'];
		$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
		$vendor_id         = $this->_request['vendor_id'];
		$city_id           = $this->_request['city_id'];
		$category_id       = $this->_request['category_id'];
		$brand_id 		   = $this->_request['brand_id'];
		$price             = $this->_request['price'];
		$per_carton_cost   = $this->_request['per_carton_cost'];

		try
		{
		    $sql = mysqli_query($this->db, "SELECT b.* FROM water_bottle_bookings b
		    left join cities c on c.name = b.assessment_city
		    WHERE b.assessment_date > DATE_SUB(NOW(), INTERVAL 7 DAY) 
		    and b.vendor_id = '$vendor_id' and c.id = '$city_id' and b.category_id = '$category_id' and b.brand_id = '$brand_id'");

			if(mysqli_num_rows($sql) > 0){
                while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
                    
                        $sql = mysqli_query($this->db, "SELECT * FROM water_bottle_vendor_invoices WHERE booking_id = '{$rlt['id']}'");
                        
    
            			$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
            			$delivery_fee = $result['delivery_fee'];
            			$delivery_gst = $result['delivery_gst'];
            			$gst_applicable = $result['gst_applicable'];
        			
						mysqli_query($this->db, "UPDATE water_bottle_bookings SET vendor_per_carton_cost='$per_carton_cost',vendor_per_unit_price = '$price' WHERE id = '{$rlt['id']}'");
						
						$units =$rlt['units_to_be_delivered'];
						$no_of_cartons =$rlt['no_of_cartons'];
						
						$vendor_taxable_amount = $per_carton_cost * $no_of_cartons;
						
						if($gst_applicable){
						    $vendor_tax            = 0.18 * $vendor_taxable_amount;
						}else{
						    $vendor_tax            = 0;
						}
						
				        $vendor_sub_total      = $vendor_taxable_amount + $vendor_tax + $delivery_fee + $delivery_gst;
						
						
						mysqli_query($this->db, "UPDATE water_bottle_vendor_invoices set taxable_amount = '$vendor_taxable_amount', igst = '$vendor_tax',tax = '$vendor_tax',sub_total = '$vendor_sub_total' where booking_id = '{$rlt['id']}'");
						
						mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('{$rlt['id']}','Add vendor Rate', '$vendor_sub_total','TaxiVaxi','$taxivaxi_admin_id')");
                }
			}

			$sql = mysqli_query($this->db, "SELECT * FROM water_bottle_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and category_id = '$category_id' and brand_id = '$brand_id'");

			if(mysqli_num_rows($sql) > 0){
				$response = array('success'=> "0",'error'  => 'Price already exist for the selected vendor,city and category');
				$this->response($this->json($response),200);

			}
			else
			{
				mysqli_query($this->db,"INSERT INTO water_bottle_vendor_rates (vendor_id,city_id,category_id,per_unit_price,per_carton_cost, brand_id) VALUES ('$vendor_id','$city_id','$category_id','$price','$per_carton_cost','$brand_id')");

				if(!mysqli_error($this->db)){
					$result = array('access_token'=> $token_id,'message'     => "Price Added Successfully!!!");
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function editVendorRate()
	{
		$token_id          = $this->_request['access_token'];
		$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
		$rate_id           = $this->_request['rate_id'];
		$vendor_id         = $this->_request['vendor_id'];
		$city_id           = $this->_request['city_id'];
		$category_id         = $this->_request['category_id'];
		$brand_id 		   = $this->_request['brand_id'];
		$price             = $this->_request['price'];
		$per_carton_cost   = $this->_request['per_carton_cost'];

		try
		{
		    
		    $sql = mysqli_query($this->db, "SELECT b.* FROM water_bottle_bookings b
		    left join cities c on c.name = b.assessment_city
		    WHERE b.assessment_date > DATE_SUB(NOW(), INTERVAL 7 DAY) 
		    and b.vendor_id = '$vendor_id' and c.id = '$city_id' and b.category_id = '$category_id' and b.brand_id = '$brand_id'");

			if(mysqli_num_rows($sql) > 0){
                while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
                    
                    $sql = mysqli_query($this->db, "SELECT * FROM water_bottle_vendor_invoices WHERE booking_id = '{$rlt['id']}'");
                    

        			$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
        			$delivery_fee = $result['delivery_fee'];
        			$delivery_gst = $result['delivery_gst'];
        			$gst_applicable = $result['gst_applicable'];
        			
						mysqli_query($this->db, "UPDATE water_bottle_bookings SET vendor_per_carton_cost='$per_carton_cost',vendor_per_unit_price = '$price' WHERE id = '{$rlt['id']}'");
						$units =$rlt['units_to_be_delivered'];
						$no_of_cartons =$rlt['no_of_cartons'];
						
						$vendor_taxable_amount = $per_carton_cost * $no_of_cartons;
						
						if($gst_applicable){
						    $vendor_tax            = 0.18 * $vendor_taxable_amount;
						}else{
						    $vendor_tax            = 0;
						}
						
				        $vendor_sub_total      = $vendor_taxable_amount + $vendor_tax + $delivery_fee + $delivery_gst;
						
						
						mysqli_query($this->db, "UPDATE water_bottle_vendor_invoices set taxable_amount = '$vendor_taxable_amount', igst = '$vendor_tax',tax = '$vendor_tax',sub_total = '$vendor_sub_total' where booking_id = '{$rlt['id']}'");
						
						mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('{$rlt['id']}','Edit vendor Rate', '$vendor_sub_total','TaxiVaxi','$taxivaxi_admin_id')");
                }
			}



			$sql = mysqli_query($this->db, "SELECT * FROM water_bottle_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and category_id = '$category_id' and brand_id = '$brand_id' and id != '$rate_id'");

			if(mysqli_num_rows($sql) > 0){
				$response = array('success'=> "0",'error'  => 'Rate already exist for the selected vendor,city and category');
				$this->response($this->json($response),200);

			}
			else
			{
				mysqli_query($this->db,"UPDATE water_bottle_vendor_rates set vendor_id = '$vendor_id', city_id = '$city_id' ,per_unit_price = '$price',per_carton_cost = '$per_carton_cost',category_id = '$category_id', brand_id = '$brand_id'  WHERE id = '$rate_id'");

				if(!mysqli_error($this->db)){
					$result = array('access_token'=> $token_id,'message'     => "Rate Edited Successfully!!!");
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function getCompanyRateDetails()
	{
		$token_id = $this->_request['access_token'];
		$auth_id  = $this->checkTaxivaxiAdmin($token_id);
		$rate_id  = $this->_request['rate_id'];

		try
		{
			$sql = mysqli_query($this->db, "SELECT * from water_bottle_rates where id = '$rate_id'");

			if(mysqli_num_rows($sql) > 0){
				$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

				$result = array('access_token'=> $token_id,'Rate'        =>$result);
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

	private function addCompanyRate()
	{
		$token_id          = $this->_request['access_token'];
		$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
		$admin_id          = $this->_request['admin_id'];
		$city_id           = $this->_request['city_id'];
		$meal_type         = $this->_request['meal_type'];
		$category          = $this->_request['category'];
		$price             = $this->_request['price'];

		try
		{

			$sql = mysqli_query($this->db, "SELECT * FROM water_bottle_rates WHERE admin_id = '$admin_id' and city_id = '$city_id' and category_id = '$category_id'");

			if(mysqli_num_rows($sql) > 0){
				$response = array('success'=> "0",'error'  => 'Rate already exist for the selected company,city and category');
				$this->response($this->json($response),200);

			}
			else
			{
				mysqli_query($this->db,"INSERT INTO water_bottle_rates (admin_id,city_id,category_id,per_unit_price) VALUES ('$admin_id','$city_id','$category_id','$price')");

				if(!mysqli_error($this->db)){
					$result = array('access_token'=> $token_id,'message'     => "Rate Added Successfully!!!");
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function editCompanyRate()
	{
		$token_id          = $this->_request['access_token'];
		$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
		$rate_id           = $this->_request['rate_id'];
		$admin_id          = $this->_request['admin_id'];
		$city_id           = $this->_request['city_id'];
		$meal_type         = $this->_request['meal_type'];
		$category          = $this->_request['category'];
		$price             = $this->_request['price'];

		try
		{

			$sql = mysqli_query($this->db, "SELECT * FROM meal_rates WHERE admin_id = '$admin_id' and city_id = '$city_id' and meal_type = '$meal_type' and category = '$category' and id != '$rate_id'");

			if(mysqli_num_rows($sql) > 0){
				$response = array('success'=> "0",'error'  => 'Rate already exist for the selected company, city, category and meal type','id'     => $admin_id);
				$this->response($this->json($response),200);

			}
			else
			{
				mysqli_query($this->db,"UPDATE meal_rates set admin_id = '$admin_id', city_id = '$city_id' ,meal_type = '$meal_type',category = '$category',price = '$price' WHERE id = '$rate_id'");

				if(!mysqli_error($this->db)){
					$result = array('access_token'=> $token_id,'message'     => "Rate Edited for $meal_type ($category) Successfully!!!");
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function deleteVendorRate()
	{
		$token_id          = $this->_request['access_token'];
		$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
		$rate_id           = $this->_request['rate_id'];

		try
		{

			$sql = mysqli_query($this->db, "SELECT * FROM meal_bookings WHERE vendor_rate_id = '$rate_id'");

			if(mysqli_num_rows($sql) > 0){
				$response = array('success'=> "0",'error'  => 'Rate cannot be deleted as there is some booking associated with it. Please ask administrator for help!');
				$this->response($this->json($response),200);

			}
			else
			{
				mysqli_query($this->db,"DELETE from meal_vendor_rates where id = '$rate_id'");

				if(!mysqli_error($this->db)){
					$result = array('access_token'=> $token_id,'message'     => "Rate Deleted Successfully!!!");
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function deleteCompanyRate()
	{
		$token_id          = $this->_request['access_token'];
		$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
		$rate_id           = $this->_request['rate_id'];

		try
		{

			$sql = mysqli_query($this->db, "SELECT * FROM meal_bookings WHERE company_rate_id = '$rate_id'");

			if(mysqli_num_rows($sql) > 0){
				$response = array('success'=> "0",'error'  => 'Rate cannot be deleted as there is some booking associated with it. Please ask administrator for help!');
				$this->response($this->json($response),200);

			}
			else
			{
				mysqli_query($this->db,"DELETE from meal_rates where id = '$rate_id'");

				if(!mysqli_error($this->db)){
					$result = array('access_token'=> $token_id,'message'     => "Rate Deleted Successfully!!!");
					$success = array('success' => "1","error"   => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success'=> "0",'error'  => mysqli_error($this->db));
					$this->response($this->json($response),200);
				}
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function getAllRates()
	{
		$token_id    = $this->_request['access_token'];
		$user        = $this->_request['user'];
		$is_download = $this->_request['is_download'];

		try
		{
			if($user == 'Admin') // If User is Company Admin
			{
				$admin    = $this->checkAdmin($token_id);
				$admin_id = $admin['admin_id'];
				$sql      = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, a.corporate_name FROM meal_rates `r` left join cities `c` on r.city_id=c.id left join admins `a` on r.admin_id = a.id WHERE r.admin_id='$admin_id' ");
			}
			elseif($user == 'Taxivaxi') //If User is TaxiVaxi Admin
			{
				$admin_id = '';
				$sql      = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, a.corporate_name FROM meal_rates `r` left join cities `c` on r.city_id=c.id left join admins `a` on r.admin_id = a.id");
			}

			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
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
				$result = array('access_token'=> $token_id,'Rates'       =>$result);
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

	private function editBookingStatus()
	{
		$token_id              = $this->_request['access_token'];
		$taxivaxi_admin_id     = $this->checkTaxivaxiAdmin($token_id);
		$booking_id            = $this->_request['booking_id'];
		$status                = $this->_request['status'];

		$due_delivery_date     = $this->_request['due_delivery_date'];
		$delivery_date         = $this->_request['delivery_date'];
		$comment               = $this->_request['comment'];

		$vendor_id             = $this->_request['vendor_id'];
		$vendor_per_unit_price = $this->_request['vendor_per_unit_price'];
		$vendor_per_carton_cost = $this->_request['vendor_per_carton_cost'];
		$units_to_be_delivered = $this->_request['units_to_be_delivered'];
		
		
		$brand_id = $this->_request['brand_id'];
		
		if(!$brand_id)
			$brand_id = 1;
			
        // $bottle_count = $this->_request['bottle_count'];
        $per_carton_cost = $this->_request['per_carton_cost'];
        $gst = $this->_request['gst'];
        $transport_cost = $this->_request['transport_cost'];
        $transport_gst = $this->_request['transport_gst'];
        
        if (!empty($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['file'];
            $img_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        
            // Check upload error
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $response = ['success' => "0", 'error' => "File upload error"];
                $this->response($this->json($response), 200);
                return;
            }
        
            // Define target folder and file name
            $upload_dir = BASE_IMG_PATH . "water_bottle/";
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
            $file_url = BASE_IMG_URL . "water_bottle/" . $img_name;
        }
        
        
        // if (!empty($_FILES['delivery_challan']) && $_FILES['delivery_challan']['error'] === UPLOAD_ERR_OK) {
        //     $file = $_FILES['delivery_challan'];
        //     $img_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        
        //     // Check upload error
        //     if ($file['error'] !== UPLOAD_ERR_OK) {
        //         $response = ['success' => "0", 'error' => "File upload error"];
        //         $this->response($this->json($response), 200);
        //         return;
        //     }
        
        //     // Define target folder and file name
        //     $upload_dir = BASE_IMG_PATH . "water_bottle/";
        //     if (!is_dir($upload_dir)) {
        //         mkdir($upload_dir, 0775, true);
        //     }
        
        //     // Set file name, e.g. 1234.png
        //     $img_name = $booking_id . "." . $img_ext;
        //     $target_path = $upload_dir . $img_name;
        
        //     // Move uploaded file
        //     if (!move_uploaded_file($file['tmp_name'], $target_path)) {
        //         $response = ['success' => "0", 'error' => "Failed to move uploaded file"];
        //         $this->response($this->json($response), 200);
        //         return;
        //     }
        
        //     // File URL for DB
        //     $delivery_challan_url = BASE_IMG_URL . "water_bottle/" . $img_name;
        // }

		try
		{
		    if($status == 'Delivery Scheduled')
			    mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status', due_delivery_date = '$due_delivery_date', remarks = '$comment'  WHERE id = '$booking_id'");
			elseif($status == 'Delivered')
			    mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status',delivery_date = '$delivery_date', remarks = '$comment'  WHERE id = '$booking_id'");
			elseif($status == 'Vendor Assigned')
			{
			    mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status', vendor_id = '$vendor_id', vendor_per_unit_price = '$vendor_per_unit_price', brand_id = '$brand_id' ,
				vendor_gst_applicable ='$gst',vendor_transport_gst_applicable	='$transport_gst',vendor_per_carton_cost='$vendor_per_carton_cost'
				WHERE id = '$booking_id'");
				
				$query_selectv = "SELECT * FROM water_bottle_vendors WHERE id = '$vendor_id'";
                $resultsv = mysqli_query($this->db, $query_selectv);
                $rltsv = mysqli_fetch_array($resultsv, MYSQLI_ASSOC); 
                $vendor_contact_person_name = $rltsv['name'];
                $vendor_contact_person_contact = $rltsv['contact'];
                $vendor_contact_person_email = $rltsv['email'];
				
				mysqli_query($this->db,"UPDATE water_bottle_booking_contacts set vendor_contact_person_name = '$vendor_contact_person_name', vendor_contact_person_contact = '$vendor_contact_person_contact',
				vendor_contact_person_email = '$vendor_contact_person_email'
				WHERE booking_id = '$booking_id'");
				
				
				
				$query_select = "SELECT * FROM water_bottle_bookings WHERE id = '$booking_id'";
                $result = mysqli_query($this->db, $query_select);
                $rlt1 = mysqli_fetch_array($result, MYSQLI_ASSOC); 
                $no_of_carton = $rlt1['no_of_cartons'];

				$taxable_amount = $no_of_carton * $vendor_per_carton_cost;
				
				if($gst){
				    $tax            = 0.18 * $taxable_amount;
				}else{
				    $tax            = 0;
				}
				
				if($transport_gst){
				    $transport_gst_amount            = 0.18 * $transport_cost;
				}else{
				    $transport_gst_amount            = 0;
				}
				
			
				
				$sub_total      = $taxable_amount + $tax + $transport_cost + $transport_gst_amount;
				
				$queryv= "SELECT * FROM water_bottle_vendor_invoices WHERE booking_id = '$booking_id'";
                $resultv = mysqli_query($this->db, $queryv);
                
                if(mysqli_num_rows($resultv) > 0) {
                    $q = "update water_bottle_vendor_invoices set taxable_amount='$taxable_amount',igst='$tax', tax='$tax', sub_total='$sub_total',delivery_fee='$transport_cost',gst_applicable='$gst',
                    delivery_gst_applicable='$transport_gst',delivery_gst='$transport_gst_amount' where booking_id ='$booking_id'";
                    
                    mysqli_query($this->db, $q);
                    
                    mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('$booking_id','$status', '$sub_total','TaxiVaxi','$taxivaxi_admin_id')");
                    
                }else{
                    $q = "INSERT INTO water_bottle_vendor_invoices (booking_id, taxable_amount,igst, tax, sub_total,delivery_fee,gst_applicable,delivery_gst_applicable,delivery_gst) VALUES ('$booking_id', '$taxable_amount', '$tax','$tax', '$sub_total','$transport_cost','$gst','$transport_gst','$transport_gst_amount')";
                    mysqli_query($this->db, $q);
                    
                    mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('$booking_id','$status', '$sub_total','TaxiVaxi','$taxivaxi_admin_id')");
                }
                

				
                
				
               
                
			}
			elseif($status == 'Verified'){
			    mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status',approval_copy = '$file_url' ,verified_date = now(),verified_by = '$taxivaxi_admin_id' WHERE id = '$booking_id'");
			}elseif($status == 'Cancelled'){
			    mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status' WHERE id = '$booking_id'");
			    
			    mysqli_query($this->db,"UPDATE water_bottle_vendor_invoices set sub_total = 0 WHERE id = '$booking_id'");
			    
			    mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('$booking_id','$status', 0,'TaxiVaxi','$taxivaxi_admin_id')");
			}else
				mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status' WHERE id = '$booking_id'");

			if(!mysqli_error($this->db)){
				$sql    = mysqli_query($this->db,"SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
					dc.center_name, dc.center_code, dc.center_address, dc.center_pincode, wbb.name `brand_name`,
					bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, cat.category,
					v.name `vendor_name`, v.contact `vendor_contact`
					from water_bottle_bookings `b`
					LEFT JOIN water_bottle_vendors `v` on b.vendor_id = v.id
					LEFT JOIN water_bottle_brands `wbb` on b.brand_id = wbb.id
					INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
					INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
					INNER JOIN cities `c` on dc.city_id = c.id
					INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
					INNER JOIN admins `a` on b.company_id = a.id
					where  b.id = '$booking_id'");

				$rlt    = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$status = $rlt['status'];

				$rlt['status_color'] = $this->getStatusColor($status);

				$delivery_date     = $rlt['delivery_date'];
				$due_delivery_date = $rlt['due_delivery_date'];

				if($delivery_date != '0000-00-00')
					$rlt['delivery_date'] = date('d M Y', strtotime($delivery_date));
				else
					$rlt['delivery_date'] = "NA";

				if($due_delivery_date != '0000-00-00')
				$rlt['due_delivery_date'] = date('d M Y', strtotime($due_delivery_date));
				else
				$rlt['due_delivery_date'] = "NA";

				mysqli_query($this->db,"INSERT INTO water_bottle_booking_status (booking_id, status, comment, comment_by, comment_user_id) VALUES ('$booking_id','$status', '$comment','TaxiVaxi','$taxivaxi_admin_id')");

				$status_company = $status;
				if($status_company == 'Vendor Assigned')
				$status_company = "In Process";

				// if($status != 'Vendor Assigned') //Do not send message on Assigning Vendor
				// {
				// 	$mail_body      = "Dear ".$rlt['admin_name'].",<br><br>The status of Booking #".$rlt['reference_no']." is changed to $status_company. Details of Booking are as follows:<br><br><table><tr><td>Booking ID: </td><td>".$rlt['reference_no']."</td></tr><tr><td>City: </td><td>".$rlt['city']."</td></tr><tr><td>Center: </td><td>".$rlt['center_name']."</td><tr><td>No. Of Units: </td><td>".$rlt['units_to_be_delivered']."</td></tr><tr><td>Category: </td><td>".$rlt['category']."</td></tr><tr><td>Contact Person: </td><td>".$rlt['contact_person_name']." (".$rlt['contact_person_contact'].")</td></tr><tr><td>Status: </td><strong>".$status_company."</strong></td></tr></table><br><br>Regards,<br>TaxiVaxi Corporate";
				// 	sendEmail($rlt['admin_email'],$rlt['reference_no']. " - ".$status_company,$mail_body);
					
				// // 	if($status == 'Delivery Scheduled')
				// // 	{
				// // 		//Send SMS to SPOC
				// // 	}
					
				// // 	if($status == 'Delivered')
				// // 	{
				// // 		//Send SMS to SPOC
				// // 		$msg = "Dear ".$rlt['contact_person_name']."\n\nWater Bottles have been delivered to ".$rlt['center_address']." on $delivery_date.\n\nRequest ID: ".$rlt['reference_no']."\nCenter Name: ".$rlt['center_name']."\nCenter Code: ".$rlt['center_code']."\nNo. Of Bottles: ".$rlt['units_to_be_delivered']."\nNo. Of Cartons: ".$rlt['no_of_cartons']."\n\nPlease call us at 8860375872, 9990045853 for any issue.";
				// // 		sendESMS($rlt['contact_person_contact'], $msg);
						
				// // 		//Send SMS to Admin
				// // 		$msg = "Dear ".$rlt['admin_name']."\n\nWater Bottles have been delivered to ".$rlt['center_address']." on $delivery_date.\n\nRequest ID: ".$rlt['reference_no']."\nCenter Name: ".$rlt['center_name']."\nCenter Code: ".$rlt['center_code']."\nNo. Of Bottles: ".$rlt['units_to_be_delivered']."\nNo. Of Cartons: ".$rlt['no_of_cartons']."\n\nPlease call us at 8860375872, 9990045853 for any issue.";
				// // 		sendESMS($rlt['admin_contact'], $msg);
				// // 	}
				// }
				
				$result         = array('access_token'=> $token_id,'message'     => "Status Changed Successfully!!!",'Booking'     => $rlt);
				$success = array('success' => "1","error"   => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success'=> "0",'error'  => mysqli_error($this->db));
				$this->response($this->json($response),200);
			}

		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function adminVerifyBooking()
	{
		$token_id   = $this->_request['access_token'];
		$booking_id = intval($this->_request['booking_id']);
		$admin      = $this->checkAdmin($token_id);
		$admin_id   = $admin['admin_id'];
		$comment_by = 'Client';
		$status     = 'Verified';

		try
		{
			mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status' WHERE id = '$booking_id'");

			if(!mysqli_error($this->db)){
				$sql    = mysqli_query($this->db,"SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
					dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,
					bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, cat.category
					from water_bottle_bookings `b`
					INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
					INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
					INNER JOIN cities `c` on dc.city_id = c.id
					INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
					INNER JOIN admins `a` on b.company_id = a.id
					where  b.id = '$booking_id'");

				$rlt    = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$status = $rlt['status'];

				$rlt['status_color'] = $this->getStatusColor($status);


				mysqli_query($this->db,"INSERT INTO water_bottle_booking_status (booking_id, status, comment_by, comment_user_id) VALUES ('$booking_id','$status','$comment_by','$admin_id')");

				/*$mail_body = "Dear ".$rlt['admin_name'].",<br><br>The status of Booking #".$rlt['reference_no']." is changed to $status. Details of Booking are as follow:<br><br><table><tr><td>Booking ID: </td><td>".$rlt['reference_no']."</td></tr><tr><td>City: </td><td>".$rlt['city']."</td></tr><tr><td>Center: </td><td>".$rlt['center_name']."</td><tr><td>No. Of Units: </td><td>".$rlt['units_to_be_delivered']."</td></tr><tr><td>Category: </td><td>".$rlt['category']."</td></tr><tr><td>Contact Person: </td><td>".$rlt['contact_person_name']." (".$rlt['contact_person_contact'].")</td></tr><tr><td>Status: </td><strong>".$status."</strong></td></tr></table><br><br>Regards,<br>TaxiVaxi Corporate";
				sendEmail($rlt['admin_email'],$rlt['reference_no']. " - ".$status,$mail_body);*/

				$result = array('access_token'=> $token_id,'message'     => "Status Changed Successfully!!!",'Booking'     => $rlt);
				$success = array('success' => "1","error"   => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success'=> "0",'error'  => mysqli_error($this->db));
				$this->response($this->json($response),200);
			}

		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function adminCommentBooking()
	{
		$token_id   = $this->_request['access_token'];
		$invoice_id = intval($this->_request['invoice_id']);
		$comment    = $this->_request['comment'];
		$admin      = $this->checkAdmin($token_id);
		$admin_id   = $admin['admin_id'];
		$comment_by = 'Client';
		$status     = 'Issue Raised';

		try
		{
			mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status' WHERE id = '$booking_id'");

			if(!mysqli_error($this->db)){
				$sql    = mysqli_query($this->db,"SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
					dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,
					bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, cat.category
					from water_bottle_bookings `b`
					INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
					INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
					INNER JOIN cities `c` on dc.city_id = c.id
					INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
					INNER JOIN admins `a` on b.company_id = a.id
					where  b.id = '$booking_id'");

				$rlt    = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$status = $rlt['status'];

				$rlt['status_color'] = $this->getStatusColor($status);


				mysqli_query($this->db,"INSERT INTO water_bottle_booking_status (booking_id, status, comment_by, comment_user_id) VALUES ('$booking_id','$status','$comment_by','$admin_id')");

				// $mail_body = "Dear TaxiVaxi Team,<br><br>The status of Booking #".$rlt['reference_no']." is changed to $status. Details of Booking are as follow:<br><br><table><tr><td>Booking ID: </td><td>".$rlt['reference_no']."</td></tr><tr><td>City: </td><td>".$rlt['city']."</td></tr><tr><td>Center: </td><td>".$rlt['center_name']."</td><tr><td>No. Of Units: </td><td>".$rlt['units_to_be_delivered']."</td></tr><tr><td>Category: </td><td>".$rlt['category']."</td></tr><tr><td>Contact Person: </td><td>".$rlt['contact_person_name']." (".$rlt['contact_person_contact'].")</td></tr><tr><td>Status: </td><strong>".$status."</strong></td></tr></table><br><br>Regards,<br>TaxiVaxi Corporate";
				// sendEmail("vinod@taxivaxi.com,vinod@taxivaxi.in",$rlt['reference_no']. " - ".$status,$mail_body);

				$result    = array('access_token'=> $token_id,'message'     => "Status Changed Successfully!!!",'Booking'     => $rlt);
				$success = array('success' => "1","error"   => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success'=> "0",'error'  => mysqli_error($this->db));
				$this->response($this->json($response),200);
			}

		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function initiatePaymentRequest()
	{
		$token_id                  = $this->_request['access_token'];
		$auth_id                   = $this->checkTaxivaxiAdmin($token_id);

		$booking_id                = $this->_request['booking_id'];
		$booking_refno             = $this->_request['booking_refno'];
		$taxivaxi_user_id          = $this->_request['taxivaxi_user_id'];
		$taxivaxi_username         = $this->_request['taxivaxi_username'];
		$requested_date_of_payment = date('Y-m-d');
		$requested_amount          = $this->_request['requested_amount'];
		$requested_account_no      = $this->_request['requested_account_no'];
		$beneficiary_name     = $this->_request['beneficiary_name'];
		$bank_name      = $this->_request['bank_name'];
		$ifsc_code     = $this->_request['ifsc_code'];
		$request_comment           = $this->_request['request_comment'];
		
		$total_amount           = $this->_request['total_amount'];
		$amount_paid           = $this->_request['amount_paid'];
		$balance_amount          = $this->_request['balance_amount'];
		
		$advance_amount           = $this->_request['advance_amount'];
		$qr_file           = $this->_request['qr_file'];
		$bill_voucher           = $this->_request['bill_voucher'];
		$advance_copy           = $this->_request['advance_copy'];
		
		$payment_type           = $this->_request['payment_type'];

		if(!$booking_id){
			$response = array('success'=> "0",'error'  => 'Booking ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
		    //Insert
		    
		    if($requested_amount > $balance_amount){
		        
		        $response = array('success'=> "0",'error'  => "Requested Amount is more than payable amount");
			    $this->response($this->json($response),200);
		    }
		    
		    mysqli_query($this->db, "INSERT INTO water_bottle_payment_requests(	raised_amount,total_amount,request_taxivaxi_user_id,booking_id, requested_date_of_payment, requested_amount, requested_account_no, 	request_comment,beneficiary_name,bank_name,ifsc_code,qr_file,bill_voucher,advance_copy,payment_status)
				VALUES ('$requested_amount','$total_amount','$auth_id', '$booking_id','$requested_date_of_payment','$requested_amount','$requested_account_no','$request_comment','$beneficiary_name','$bank_name','$ifsc_code','$qr_file','$bill_voucher','$advance_copy',1)");
			$p_r_id = (string)mysqli_insert_id($this->db);
			
			$reference_no = "TV" . "REQUEST" . str_pad($p_r_id, 4, "0", STR_PAD_LEFT);
			
			$query = "UPDATE water_bottle_payment_requests set unique_id = '$reference_no',sub_request_id ='$p_r_id' where id = '$p_r_id'";
    
            mysqli_query($this->db, $query);
			
			if($payment_type == '1'){
			    $query = "UPDATE water_bottle_payment_requests set is_advance=1 where id = '$p_r_id'";
                mysqli_query($this->db, $query);
                
			}
			
			$booking_ids_array = explode(',', $booking_id);
			
            
            foreach($booking_ids_array as $id){
                    $query = "UPDATE water_bottle_bookings set payment_request_id = '$p_r_id',is_payment_complete = 1,is_raised_acomplete = 1 where id = '$id'";
                    mysqli_query($this->db, $query);
                        
            }
            
                    if($requested_amount >= $total_amount){
                       
                        
                        $query = "UPDATE water_bottle_payment_requests set is_raised_complete=1 where id = '$p_r_id'";
                        mysqli_query($this->db, $query);
                    }
			

			$sql             = mysqli_query($this->db,"SELECT b.*, hi.taxable_amount `vendor_taxbale_amount`, hi.tax `vendor_tax_amount`, hi.sub_total `client_total`, hi.paid_by_taxivaxi, rt3.price_1 from hotel_bookings `b` left join hotel_invoice `hi` on hi.booking_id=b.id left join room_types `rt3` on b.assigned_room_type = rt3.name where b.id='$booking_id' ");
			$booking_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			$reference_no    = $booking_details['reference_no'];
			$hotel_name      = $booking_details['assigned_hotel'];
			$city            = $booking_details['city'];

			$sql             = mysqli_query($this->db,"SELECT * from water_bottle_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");
			$payment_records = array();
			if(mysqli_num_rows($sql) > 0){
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$payment_records[] = $rlt;
				}
			}
			
			if($payment_type == '1'){
			    mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action, action_date, user_id)
				VALUES ('$p_r_id', 'Payment Raised (Advance)',now(),'$auth_id')");
			}else{
			    mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action, action_date, user_id)
				VALUES ('$p_r_id', 'Payment Raised',now(),'$auth_id')");
			}
				
			

			$sql = mysqli_query($this->db,"SELECT h.*, t.username from water_bottle_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$p_r_id' ");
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

		$booking_id       = $this->_request['booking_id'];
		$payment_req_id   = $this->_request['payment_req_id'];
		$amount_paid      = $this->_request['amount_paid'];
		$payment_date     = $this->_request['payment_date'];
		$response_comment = $this->_request['response_comment'];
		$comment_count    = $this->_request['comment_count'];
		$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
		$voucher = $this->_request['voucher'];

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
				$query = "UPDATE water_bottle_payment_requests set response_comment = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '2')
				$query = "UPDATE water_bottle_payment_requests set response_comment_2 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '3')
				$query = "UPDATE water_bottle_payment_requests set response_comment_3 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '4')
				$query = "UPDATE water_bottle_payment_requests set response_comment_4 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '5')
				$query = "UPDATE water_bottle_payment_requests set response_comment_5 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
			}
			else
			$query           = "UPDATE water_bottle_payment_requests set response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
			mysqli_query($this->db, $query);
			
			
			mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_req_id','Process Payment',NOW(),'$response_comment','$auth_id')");
			
			$booking_ids_array = explode(',', $booking_id);
			$total_aamount_paid = 0;
			
			$sql = mysqli_query($this->db,"SELECT id,sub_request_id,requested_amount FROM water_bottle_payment_requests WHERE id='$payment_req_id'");
			
			$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sub_request_id = $rlt['sub_request_id'];
            $raised_amount = $rlt['requested_amount'];
             
                
                
                $sql = mysqli_query($this->db,"SELECT id,sum(amount_paid) as amount_paid FROM water_bottle_payment_requests WHERE sub_request_id='$sub_request_id'");
			
			    if (mysqli_num_rows($sql) > 0) {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $total_aamount_paid += $rlt['amount_paid'];
                    }
                }
			
// 			$payment_ids =[];
            
            foreach($booking_ids_array as $id){
		        
		        if(floatval($total_aamount_paid) >= floatval($paid_by_taxivaxi)){
                    $query = "UPDATE water_bottle_bookings set is_payment_complete = 5 WHERE id='$id'";
				    mysqli_query($this->db, $query);
                }else{
                    $query = "UPDATE water_bottle_bookings set is_payment_complete = 4 WHERE id='$id'";
			        mysqli_query($this->db, $query);
                }
		        
		        
		        
		    }
		    
		    if(floatval($amount_paid) >= floatval($raised_amount))
			{
				mysqli_query($this->db, "UPDATE water_bottle_payment_requests set payment_status = 4,voucher='$voucher' WHERE id='$payment_req_id'"); //completed
			}else{
			    mysqli_query($this->db, "UPDATE water_bottle_payment_requests set payment_status = 3,voucher='$voucher' WHERE id='$payment_req_id'");
			}

			$result = array('booking_id'=> $payment_req_id,'message'   => 'Payment Proceed Successfully');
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
			mysqli_query($this->db,"DELETE from water_bottle_payment_requests where id = '$payment_req_id'");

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
			$query = "UPDATE water_bottle_payment_requests set response_comment = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '2')
			$query = "UPDATE water_bottle_payment_requests set response_comment_2 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '3')
			$query = "UPDATE water_bottle_payment_requests set response_comment_3 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '4')
			$query = "UPDATE water_bottle_payment_requests set response_comment_4 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '5')
			$query = "UPDATE water_bottle_payment_requests set response_comment_5 = '$response_comment' where id = '$payment_req_id'";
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
			$sql             = mysqli_query($this->db,"SELECT b.*, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1 from hotel_bookings `b` left join hotel_invoice `hi` on hi.booking_id=b.id left join room_types `rt3` on b.assigned_room_type = rt3.name where b.id='$booking_id' ");
			$booking_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			$reference_no    = $booking_details['reference_no'];
			$hotel_name      = $booking_details['assigned_hotel'];
			$city            = $booking_details['city'];

			$sql             = mysqli_query($this->db,"SELECT * from water_bottle_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");
			$payment_records = array();
			if(mysqli_num_rows($sql) > 0){
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$payment_records[] = $rlt;
				}
			}

			$sql                    = mysqli_query($this->db,"SELECT h.*, t.username from water_bottle_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$payment_req_id' ");
			$current_payment_record = mysqli_fetch_array($sql,MYSQLI_ASSOC);

// 			$mail_body              = paymentRequest($booking_details, $payment_records, $current_payment_record);
// 			sendEmail("neeraj.tayal@taxivaxi.com","Payment Request Reminder | $hotel_name | $city | $reference_no",$mail_body,'TaxiVaxi Corporate<corporate@taxivaxi.com>', ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);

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
		$booking_id = $this->_request['booking_id'];
		try
		{
			$query = "SELECT pr.*, ta.username FROM water_bottle_payment_requests `pr` left join taxivaxi_admins `ta` on pr.request_taxivaxi_user_id=ta.id WHERE pr.booking_id='$booking_id'";

			$sql   = mysqli_query($this->db,$query);

			$result= array();

			while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
				$result[] = $rlt;
			}
			$result = array('access_token'=> $token_id,'Payments'    =>$result);
			$success = array('success' => "1","error"   => "","response"=> $result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function allPaymentBookings()
	{
		$token_id = $this->_request['access_token'];
		$type     = $this->_request['type'];
		$auth_id  = $this->checkTaxivaxiAdmin($token_id);

		try
		{
			if($type == '0') // Payments No Action
			{
				$query = "SELECT hb.*, hi.paid_by_taxivaxi
				FROM hotel_bookings `hb`
				left join hotel_invoice `hi` on hb.id=hi.booking_id
				WHERE ((hb.is_prepaid_booking = '1' and hb.is_prepaid_payment_verified = '0') OR
				(hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and
				( SELECT COUNT(*) FROM water_bottle_payment_requests where booking_id = hb.id ) = 0
				))
				and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";
			}
			else
			if($type == '1') // Payments Pending / Partial
			{
				$query = "SELECT hb.*, hi.paid_by_taxivaxi
				FROM hotel_bookings `hb`
				left join hotel_invoice `hi` on hb.id=hi.booking_id
				WHERE
				(hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and
				( SELECT COUNT(*) FROM water_bottle_payment_requests where booking_id = hb.id ) != 0
				)
				and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";
			}
			else          // Payments Done
			{
				$query = "SELECT hb.*, hi.paid_by_taxivaxi
				FROM hotel_bookings `hb`
				left join hotel_invoice `hi` on hb.id=hi.booking_id
				WHERE ((hb.is_prepaid_booking = '1' and hb.is_prepaid_payment_verified = '1') OR (hb.is_prepaid_booking = '0' and hb.is_payment_complete = '1'))
				and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";
			}
			$sql = mysqli_query($this->db,$query);

			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$is_prepaid_booking = $rlt['is_prepaid_booking'];
					$booking_id         = $rlt['id'];

					if($is_prepaid_booking)
					{
						$rlt['amount_paid'] = 'NA';
					}
					else
					{
						$sql2            = mysqli_query($this->db,"SELECT SUM(amount_paid) `amount_paid` FROM water_bottle_payment_requests WHERE booking_id='$booking_id'");
						$payment_details = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
						if($payment_details['amount_paid'])
						$rlt['amount_paid'] = $payment_details['amount_paid'];
						else
						$rlt['amount_paid'] = 0;
					}
					$result[] = $rlt;
				}
				$result = array('access_token'=> $token_id,'Bookings'    =>$result);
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

	private function markWaterBottlePrepaidPaymentComplete()
	{
		$token_id   = $this->_request['access_token'];
		$auth_id    = $this->checkTaxivaxiAdmin($token_id);

		$booking_id = $this->_request['booking_id'];

		if(!$booking_id){
			$response = array('success'=> "0",'error'  => 'Booking ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			// Update
			$query = "UPDATE hotel_bookings set is_prepaid_payment_verified='1' where id = '$booking_id'";
			mysqli_query($this->db, $query);

			$result= array('booking_id'=> $booking_id,'message'   => 'Payment request updated Successfully');
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function getStatusColor($status)
	{
		$status_color = "#000";
		switch($status){
			case 'Initiated':
			{
				$status_color = "#ffffcc"; //yellow
				break;
			}
			case 'Pending':
			{
				$status_color = "#fff2e6"; //orange
				break;
			}
			case 'Vendor Assigned':
			{
				$status_color = "#ccffff"; //sky blue
				break;
			}
			case 'In Process':
			{
				$status_color = "#e6fff9"; //green
				break;
			}
			case 'Not Available':
			{
				$status_color = "#ffd6cc"; //red
				break;
			}
			case 'Delivery Scheduled':
			{
				$status_color = "#b3ffcc";
				break;
			}
			case 'Out for Delivery':
			{
				$status_color = "#80ffaa";
				break;
			}
			case 'Delivered':
			{
				$status_color = "#33ff77";
				break;
			}
			case 'Verified':
			{
				$status_color = "#00ff55";
				break;
			}
			case 'Issue Raised':
			{
				$status_color = "#ff85660";
				break;
			}
			case 'Cancelled':
			{
				$status_color = "#ff1a1a";
				break;
			}
			case 'Cancelled but Delivered':
			{
				$status_color = "#ff1a1a";
				break;
			}case 'Changed':
			{
				$status_color = "#ff1a1a";
				break;
			}
		}
		return $status_color;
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
			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql)){

					array_push($result, $rlt);
					// $result[] = $rlt;
				}
				$result = array('access_token'=> $token_id,'Cities'      =>$result);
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

	private function getAllBrands()
	{
		try
		{
			$sql = mysqli_query($this->db, "select * from water_bottle_brands");
			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql))
				{
					array_push($result, $rlt);
				}
				$result = array('access_token'=> $token_id,'Brands' =>$result);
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
	
	
	private function getAllCatogories()
	{
		try
		{
			$sql = mysqli_query($this->db, "select * from water_bottle_categories");
			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql))
				{
					array_push($result, $rlt);
				}
				$result = array('access_token'=> $token_id,'Categories' =>$result);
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
	
	
	private function getAllCenters()
	{
	    $city_id = $this->_request['city_id'];
		try
		{
		    
		    $query = "select * from water_bottle_delivery_centers";
		    if($city_id){
		        $query .= " where city_id = '$city_id'";
		    }
		    
			$sql = mysqli_query($this->db, $query);
			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql))
				{
					array_push($result, $rlt);
				}
				$result = array('access_token'=> $token_id,'Centers' =>$result);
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

	private function downloadWaterBookingReport()

		{

			$token_id = $this->_request['access_token'];

			$auth_id = $this->checkTaxivaxiAdmin($token_id);

			$booking_type = $this->_request['booking_type'];

			$filter_by = $this->_request['filter_by'];

			$download_from_date = $this->_request['download_from_date'];

			$download_to_date = $this->_request['download_to_date'];

			$booking_company_id = $this->_request['booking_company_id'];

			$booking_status = $this->_request['booking_status'];

			$assessment_code = $this->_request['assessment_code'];

			$query     = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,

			dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,

			v.name `vendor_name`,v.beneficiary_name,v.beneficiary_account_no,v.ifsc_code,

			bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name, bc.vendor_contact_person_contact,bc.vendor_contact_person_email, cat.category, wbb.name `brand_name`,

			s.name as state_name,wbvi.taxable_amount,wbvi.tax,wbvi.delivery_fee,wbvi.sub_total,

			(

                SELECT wbs2.comment

                FROM water_bottle_booking_status wbs2

                WHERE wbs2.booking_id = b.id

                AND TRIM(wbs2.comment) != ''

                ORDER BY wbs2.status_date DESC

                LIMIT 1

            ) AS latest_comment

			from water_bottle_bookings `b`

			left JOIN water_bottle_brands `wbb` on b.brand_id = wbb.id

			LEFT JOIN water_bottle_vendors `v` on b.vendor_id = v.id

			INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id

			INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id

			INNER JOIN cities `c` on dc.city_id = c.id

            INNER JOIN states `s` on s.id = c.state_id

			INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id

            INNER JOIN water_bottle_vendor_invoices `wbvi` on wbvi.booking_id = b.id

			INNER JOIN admins `a` on b.company_id = a.id WHERE 1";

			if($assessment_code){

			    $query .= " and b.assessment_code = '$assessment_code'";

			}

			switch($booking_type){

				case 'Delivered':  //Delivered

				{

					$query .= " and b.status = 'Delivered'";

					break;

				}

				case 'Verified':  //Verified

				{

					$query .= " and b.status = 'Verified'";

					break;

				}

				case 'all':  //All

				{

					break;

				}

				case 'cancelled':  

				{

				    $query .= " and b.status = 'Cancelled'";

					break;

				}

				case 'Changed':  

				{

				    $query .= " and b.status = 'Changed'";

					break;

				}

				default: 

				{

					$query .= " and b.status NOT IN ('Delivered','Verified','Cancelled')";

					break;

				}

			}

			if($filter_by == '0'){

				if( $download_from_date == $download_to_date){}

				else

				$query .= " AND b.created BETWEEN '$download_from_date' AND '$download_to_date'";

			}elseif($filter_by == '2'){

				if( $download_from_date == $download_to_date){}

					else

					$query .= " AND b.delivery_date between '$download_from_date' and '$download_to_date'";

			}	

			elseif($filter_by == '0' && $booking_type == '2' || $booking_type == '3' || $booking_type == '4'){

				if( $download_from_date == $download_to_date){}

					else

					$query .= " AND b.delivery_date between '$download_from_date' and '$download_to_date'";

			}else{

				if( $download_from_date == $download_to_date){}

					else

					$query .= " AND b.assessment_date between '$download_from_date' and '$download_to_date'";

			}

			if(!empty($booking_company_id)){

				$query .= " AND b.company_id = '$booking_company_id'";

			}

			$query .= " group by b.id ORDER BY b.id";



			$sql1   = mysqli_query($this->db, $query);

			$i      = 0;

			$result = array();

			while($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)){

				$i++;

				$rlt2['Booking ID'] = $rlt1['reference_no'];

				$rlt2['Zone'] = $rlt1['zone'];

				$rlt2['State'] = $rlt1['state_name'];

				$rlt2['City'] = $rlt1['city'];

				$rlt2['Center Name'] = $rlt1['center_name'];

				$rlt2['Center Code'] = $rlt1['center_code'];

				$rlt2['Center Address'] = $rlt1['center_address'];

				$rlt2['Assessment Code'] = $rlt1['assessment_code'];

				$rlt2['Bottle Size'] = $rlt1['category'];

				$rlt2['Water Bottle Required'] = $rlt1['units_required'];

				$rlt2['Bottle Count'] = $rlt1['units_per_carton'];

				$rlt2['Carton Count'] = $rlt1['no_of_cartons'];

				$rlt2['contact_person_name_1'] = $rlt1['contact_person_name'];

				$rlt2['contact_person_contact_1'] = $rlt1['contact_person_contact'];

				$carton_count = (float)$rlt1['no_of_cartons'];
				if ($carton_count <= 0) {
					$carton_count = 1;
				}
				$rlt2['vendor_taxable_amount'] = $rlt1['taxable_amount'] / $carton_count;
				$rlt2['vendor_tax'] = $rlt1['tax'] / $carton_count;
				$rlt2['delivery_fee'] = $rlt1['delivery_fee'];

				$rlt2['vendor_price'] = $rlt1['sub_total'] / $carton_count;
				$rlt2['contact_person_email'] = $rlt1['contact_person_email'];

				$rlt2['Company_name'] = $rlt1['vendor_name'];

				$rlt2['vendor_contact_person_name'] = $rlt1['vendor_contact_person_name'];

				$rlt2['vendor_contact_person_phone'] = $rlt1['vendor_contact_person_contact'];

				$rlt2['vendor_contact_person_email'] = $rlt1['vendor_contact_person_email'];

				$rlt2['beneficiary_name'] = $rlt1['beneficiary_name'];

				$rlt2['beneficiary_account_no'] = $rlt1['beneficiary_account_no'];

				$rlt2['ifsc_code'] = $rlt1['ifsc_code'];

				$payment_status = $rlt1['is_payment_complete'];

				$main_status ='';

				 if($payment_status == '0'){

                    $main_status = "Payment Not Raised";

                }elseif($payment_status == '1' || $payment_status == '2'){

                    $main_status = "Payment Raised";

                }elseif($payment_status == '3'){

                    $main_status = "Accepted ";

                }elseif($payment_status == '4'){

                    $main_status = "Payment Done Partially";

                }elseif($payment_status == '5'){

                    $main_status = "Payment Done Completely";

                }elseif($payment_status == '6'){

                    $main_status = "Bounce Payment";

                }

				$rlt2['payment_status'] = $rlt1['$main_status'];

				$rlt2['delivery_status'] = $rlt1['status'];

				if($user_type != 'taxivaxi' && $rlt1['status'] == 'Vendor Assigned'){

					$rlt2['delivery_status'] = 'In Process';

				}

				$rlt2['brand_name'] = $rlt1['brand_name'];

				$rlt2['due_delivery_date'] = taxivaxi_date($rlt1['due_delivery_date'],FALSE);

	            $rlt2['remarks'] = $rlt1['latest_comment'];

	            $rlt2['assessment_date'] = taxivaxi_date($rlt1['assessment_date'],FALSE);

	            $rlt2['vendor_per_unit_price'] = $rlt1['vendor_per_unit_price'];

	            $gst_applicable = $rlt1['vendor_gst_applicable'];

	            if($gst_applicable){

	                $rlt2['GST_applicable'] = 'Yes';

	            }else{

	                $rlt2['GST_applicable'] = 'No';

	            }

	            $gst_tapplicable = $rlt1['vendor_transport_gst_applicable'];

	            if($gst_tapplicable){

	                $rlt2['GST_applicable_on_transport'] = 'Yes';

	            }else{

	                $rlt2['GST_applicable_on_transport'] = 'No';

	            }

	            $rlt2['delivered_date'] = $rlt1['delivery_date'];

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
		
	private function deleteWaterBottleVendor()
	{
		$token_id = $this->_request['access_token'];
		$auth_id = $this->checkTaxivaxiAdmin($token_id);

		$vendor_id = $this->_request['vendor_id'];
		
		try
		{

			$query = "UPDATE water_bottle_vendors set is_deleted = 1, deleted_by = '$auth_id', last_modified_by = '$auth_id' where id = '$vendor_id'";

			mysqli_query($this->db, $query);

			if(!mysqli_error($this->db))
			{

				$result = array('access_token' => $token_id,'message' => 'Vendor Deleted Successfully!!!');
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

	public function checkAdmin($token_id)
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
			$sql = mysqli_query($this->db, "select al.admin_id,al.id `admin_login_id` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");
			if(mysqli_num_rows($sql) > 0){
				$admin    = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$admin_id = $admin['admin_id'];
				//return $admin_id;
				return $admin;
			}
			else
			{
				$response = array('success'=> "0",'error'  => "Access Token Invalid");
				$this->response($this->json($response),200);
			}
		}
	}

	public function checkEmployee($token_id)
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
			$sql = mysqli_query($this->db, "select user_id from users_access_tokens where access_token = '$token_id'");
			if(mysqli_num_rows($sql) > 0){
				$user    = mysqli_fetch_array($sql);
				$user_id = $user['user_id'];
				return $user_id;
			}
			else
			{
				$response = array('success'=> "0",'error'  => "Access Token Invalid");
				$this->response($this->json($response),200);
			}
		}
	}

	public function checkAuthone($token_id)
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
			$sql = mysqli_query($this->db, "SELECT
				subgroup_authenticater_id from subgroup_authenticater_acess_tokens
				where access_token = '$token_id'");
			if(mysqli_num_rows($sql) > 0){
				$user    = mysqli_fetch_array($sql);
				$user_id = $user['subgroup_authenticater_id'];
				return $user_id;
			}
			else
			{
				$response = array('success'=> "0",'error'  => "Access Token Invalid");
				$this->response($this->json($response),200);
			}
		}
	}

	public function checkAuthtwo($token_id)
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
			$sql = mysqli_query($this->db, "select group_authenticater_id from group_authenticater_access_tokens
				where access_token = '$token_id'");
			if(mysqli_num_rows($sql) > 0){
				$user    = mysqli_fetch_array($sql);
				$user_id = $user['group_authenticater_id'];
				return $user_id;
			}
			else
			{
				$response = array('success'=> "0",'error'  => "Access Token Invalid");
				$this->response($this->json($response),200);
			}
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
				$user    = mysqli_fetch_array($sql);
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

	public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL)
	{
		$output_path = getcwd();
		$pos         = strrpos($output_path, "/api");
		$output_path = substr($output_path,0,$pos + 1);
		if($image_name)
		$img_name = $image_name . "." . $image_ext;
		else
		$img_name    = time() . "." . $image_ext;
		$output_path = "/home/taxivaxiin/public_html/business/images/".$folder_name."/".$img_name;
		//$output_path .= "images / ".$folder_name." / ".$img_name;
		$output      = base64_to_image($base64_string,$output_path);
		return $img_name; //return image name to save in database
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

	/*
	*	Encode array into JSON
	*/
	private function json($data)
	{
		if(is_array($data))
		{
			return json_encode($data);
		}
	}
	
	
	private function addwaterbottlebooking()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkTaxivaxiAdmin($token_id);
		
		$company_id = $this->_request['admin_id'];
		$city_id = $this->_request['city_id'];
		$center_id = $this->_request['center_id'];
		$brand_id = $this->_request['brand_id'];
		$ass_code = $this->_request['ass_code'];
		$candidate_mapped = $this->_request['candidate_mapped'];
		$unit = $this->_request['unit'];
		$unit_per_carton = $this->_request['unit_per_carton'];
		$contact_person_name = $this->_request['contact_person_name'];
		$contact_person_email = $this->_request['contact_person_email'];
		$contact_person_no = $this->_request['contact_person_no'];
		
		$center_name = $this->_request['center_name'];
		$center_code = $this->_request['center_code'];
		$center_address = $this->_request['center_address'];
		$center_pin_code = $this->_request['center_pin_code'];
		
		$vendor_id = $this->_request['vendor_id'];
		$no_of_carton = $this->_request['no_of_carton'];
		$delivery_date = $this->_request['delivery_date'];
		$ass_date = $this->_request['ass_date'];
		
		
		
		$category_id = $this->_request['category_id'];
		
		$delivery_fee = $this->_request['delivery_fee'];
		$gst_applicable = $this->_request['gst_applicable'];
		$delivery_gst_applicable = $this->_request['delivery_gst_applicable'];
		
		$vendor_carton_cost = $this->_request['vendor_carton_cost'];
		$vendor_price = $this->_request['total_amount'];
		$vendor_taxable_amount = $this->_request['taxable_amount'];
		$delivery_gst = $this->_request['delivery_gst'];
		$vendor_tax = $this->_request['vendor_tax'];
		
		try
		{
		    $querycity = "SELECT * from cities WHERE id = '$city_id'";
            $sqlcity = mysqli_query($this->db, $querycity);
            $rltcity    = mysqli_fetch_array($sqlcity);
            
            $city_name = $rltcity['name'];
            
            if(!empty($center_name)){
                $query = "SELECT id from water_bottle_delivery_centers WHERE center_code = '$center_code'";
                $sql = mysqli_query($this->db, $query);
            
                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql);
                    $center_id = $rlt['id'];
                }
            
                if (!$center_id) {
                    mysqli_query($this->db, "INSERT INTO water_bottle_delivery_centers (`company_id`,`city_id`,`center_name`,`center_code`,`center_address`,`center_pincode`) VALUES ('$company_id','$city_id','$center_name','$center_code','$center_address','$center_pincode')");
                    $center_id = mysqli_insert_id($this->db);
                }
            }
            
            
            if (!is_numeric($brand_id)) {
                $querybrand = "INSERT INTO water_bottle_brands (`name`) VALUES ('$brand_id')";
                mysqli_query($this->db, $query);
                $brand_id = mysqli_insert_id($this->db);
            }
            
            
            
            
            
            $queryadmin = "SELECT * from admins WHERE id = '$admin_id'";
            $sqladmin = mysqli_query($this->db, $queryadmin);
            $rltadmin    = mysqli_fetch_array($sqladmin);
            
            $admin_contact_name = $rltadmin['contact_name'];
            $admin_contact_no = $rltadmin['contact_no'];
            $admin_email = $rltadmin['email'];
            
            
            
            $queryvendorcontacts = "SELECT * from water_bottle_vendor_contacts WHERE vendor_id = '$vendor_id'";
            $sqlvendorcontacts = mysqli_query($this->db, $queryvendorcontacts);
            $rltvendorcontacts    = mysqli_fetch_array($sqlvendorcontacts);
            
            $vendor_contact_person_name = $rltvendorcontacts['name'];
            $vendor_contact_person_email = $rltvendorcontacts['email'];
            $vendor_contact_person_phone = $rltvendorcontacts['phone'];
            
            $queryrate = "SELECT * from water_bottle_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and category_id = '$category_id' and brand_id = '$brand_id' ";
            $sqlrate = mysqli_query($this->db, $queryrate);
            
            if(mysqli_num_rows($sqlrate) > 0){
                $rltrate = mysqli_fetch_array($sqlrate, MYSQLI_ASSOC);
                $rate_id = $rltrate['id'];
                $carton_cost = $rltrate['per_carton_cost'];
                
                if($carton_cost != $vendor_carton_cost){
                    $query = "update water_bottle_vendor_rates set per_carton_cost='$vendor_carton_cost' where id='$rate_id'";
    
                    mysqli_query($this->db, $query);
                }
                
                
            }else{
                $query = "INSERT INTO water_bottle_vendor_rates (`vendor_id`,`city_id`,`category_id`,`brand_id`,`per_carton_cost`) 
                VALUES ('$vendor_id','$city_id','$category_id','$brand_id','$vendor_carton_cost')";
    
                mysqli_query($this->db, $query);
            }
            
            if($vendor_id){
                $status = "Vendor Assigned";
            }else{
                $status ="Initiated";
            }
           
            
            
            $query = "INSERT INTO water_bottle_bookings (`assessment_code`,`assessment_date`,`assessment_city`,`company_id`,`center_id`,`category_id`,`candidates_mapped`,`units_required`,`units_per_carton`, `no_of_cartons`, `units_to_be_delivered`,`per_unit_price`, `vendor_id`,`status`,`brand_id`,`due_delivery_date`,`delivery_date`,`admin_name`,`admin_contact`,`admin_email`) VALUES ('$ass_code','$ass_date','$city_name','$company_id','$center_id','$category_id','$candidate_mapped','$unit','$unit_per_carton','$no_of_carton','$unit','8.97', '$vendor_id','$status','$brand_id','$delivery_date','$delivery_date','$admin_contact_name','$admin_contact_no','$admin_email')";
    
            mysqli_query($this->db, $query);
            
            
			
		
			if(!mysqli_error($this->db))
			{
				$booking_id = mysqli_insert_id($this->db);
				
				$reference_no = "TV" . "WB" . str_pad($booking_id, 10, "0", STR_PAD_LEFT);	
				
				$taxable_amount = $no_of_carton * 8.97;
				$tax = 0.18 * $taxable_amount;
				$sub_total = $taxable_amount + $tax + $delivery_fee;
				
				
				mysqli_query($this->db, "INSERT INTO water_bottle_invoices (booking_id, taxable_amount, delivery_fee, igst_rate, igst, tax, sub_total, created_by) VALUES ('$booking_id','$taxable_amount','$delivery_fee', '18','$tax','$tax','$sub_total','$auth_id')");

                $invoice_id = mysqli_insert_id($this->db);
                
                mysqli_query($this->db, "INSERT INTO water_bottle_vendor_invoices (delivery_gst_applicable,gst_applicable,delivery_gst,booking_id, taxable_amount, delivery_fee, igst_rate, igst, tax, sub_total, created_by) VALUES ('$delivery_gst_applicable','$gst_applicable','$delivery_gst','$booking_id','$vendor_taxable_amount','$delivery_fee', '18','$vendor_tax','$vendor_tax','$vendor_price','$auth_id')");
                
                mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('$booking_id','Add Water Bottle Booking', '$vendor_price','TaxiVaxi','$auth_id')");
				
				mysqli_query($this->db, "UPDATE water_bottle_bookings set reference_no = '$reference_no', is_invoice = 1, invoice_id = '$invoice_id',vendor_per_carton_cost='$vendor_carton_cost'  where id = '$booking_id'");
				
				mysqli_query($this->db, "INSERT INTO water_bottle_booking_contacts (`booking_id`,`contact_person_name`,`contact_person_contact`,`contact_person_email`,`vendor_contact_person_name`,`vendor_contact_person_contact`,`vendor_contact_person_email`) VALUES ('$booking_id','$contact_person_name','$contact_person_no','$contact_person_email','$vendor_contact_person_name','$vendor_contact_person_phone','$vendor_contact_person_email')");
					
				$result = array('access_token' => $token_id,'Message' => "Booking '$reference_no' Added Successfully!");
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


    private function allwaterbottlependingpaymentbookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        
        

        try {
            if ($type == '6') { 
                $query = "SELECT 
                    wb.vendor_id,
                    wb.assessment_code,
                    GROUP_CONCAT(Distinct wb.id) AS id,GROUP_CONCAT(Distinct wb.reference_no) AS reference_no,
                    GROUP_CONCAT(Distinct wb.assessment_city) AS assessment_city,
                    GROUP_CONCAT(DISTINCT CONCAT(wbdc.center_name, ' (', wbdc.center_code, ')') SEPARATOR ' || ') AS center_details,
                    ANY_VALUE(wb.is_payment_complete) AS is_payment_complete,
                    ANY_VALUE(wb.status) AS status,
                    ANY_VALUE(wb.advance_amount) AS advance_amount,
                    ANY_VALUE(wb.payment_raised_amount) AS requested_amount,
                    ANY_VALUE(a.corporate_name) AS corporate_name,
                    ANY_VALUE(bc.contact_person_contact) AS contact_person_contact,
                    ANY_VALUE(bc.contact_person_name) AS contact_person_name,
                    count(wbdc.center_code) AS center_code,
                    ANY_VALUE(wbb.name) AS brand_name,
                    ANY_VALUE(wbv.name) AS vendor_name,
                    ANY_VALUE(wbv.beneficiary_name) AS beneficiary_name,
                    ANY_VALUE(wbv.beneficiary_account_no) AS beneficiary_account_no,
                    ANY_VALUE(wbv.bank_name) AS bank_name,
                    ANY_VALUE(wbv.ifsc_code) AS ifsc_code,
                    sum(wb.units_required) AS units_required,
                    sum(wb.units_to_be_delivered) AS units_to_be_delivered,
                    sum(wb.no_of_cartons) AS no_of_cartons,
                    sum(wb.per_unit_price) AS per_unit_price,
                    sum(wbi.sub_total) AS sub_total,
                    sum(wbi.delivery_fee) AS vendor_transport_cost,
                    GROUP_CONCAT(wbi.sub_total) AS sub_totals
                    
                FROM 
                    water_bottle_bookings wb
                LEFT JOIN water_bottle_delivery_centers wbdc ON wb.center_id = wbdc.id
                LEFT JOIN water_bottle_booking_contacts bc ON bc.booking_id = wb.id
                LEFT JOIN water_bottle_brands wbb ON wb.brand_id = wbb.id
                LEFT JOIN water_bottle_vendors wbv ON wb.vendor_id = wbv.id
                LEFT JOIN water_bottle_vendor_invoices wbi ON wb.id = wbi.booking_id
                LEFT JOIN admins a ON wb.company_id = a.id
                WHERE 
                    wb.id >= 1945 AND wb.status != 'Cancelled' AND wb.vendor_id IS NOT NULL AND wb.vendor_id != 0 AND wb.vendor_id != '' and wb.is_raised_acomplete != 1 
                GROUP BY 
                    wb.vendor_id, wb.assessment_code";
            } else if ($type == '1') { 
                $query = "SELECT wb.assessment_code,wbpr.advance_amount,GROUP_CONCAT(DISTINCT CONCAT(wbdc.center_name, ' (', wbdc.center_code, ')') SEPARATOR ' || ') AS center_details,GROUP_CONCAT(Distinct wb.id) AS id,GROUP_CONCAT(Distinct wb.reference_no) AS reference_no,sum(wb.no_of_cartons) AS no_of_cartons,a.corporate_name,bc.contact_person_contact, bc.contact_person_name,count(wbdc.center_code) AS center_code,wbb.name as brand_name,wbv.name as vendor_name,
                wbv.beneficiary_name,wbv.beneficiary_account_no,wbv.bank_name,wbv.ifsc_code,sum(wbi.sub_total) as sub_total,wbpr.unique_id,wbpr.amount_paid,wbpr.payment_status,wbpr.id as payment_request_id,sum(wbi.transport_cost) AS vendor_transport_cost,wbpr.requested_amount,wbpr.is_advance,wbpr.sub_request_id
                    FROM water_bottle_payment_requests `wbpr`
                    LEFT JOIN water_bottle_bookings wb ON FIND_IN_SET(wb.id, wbpr.booking_id) > 0
                    left join water_bottle_delivery_centers `wbdc` on wb.center_id=wbdc.id
                    left JOIN water_bottle_booking_contacts `bc` on bc.booking_id = wb.id
                    left join water_bottle_brands `wbb` on wb.brand_id=wbb.id
                    left join water_bottle_vendors `wbv` on wb.vendor_id=wbv.id
                    left join water_bottle_vendor_invoices `wbi` on wb.id=wbi.booking_id
                    left join admins `a` on wb.company_id = a.id
                    WHERE wbpr.payment_status =1 and wbpr.is_approved = 1 group by wbpr.id";
            } 
            else if ($type == '2') { 
                $query = "SELECT  wb.assessment_code,wbpr.advance_amount,GROUP_CONCAT(DISTINCT CONCAT(wbdc.center_name, ' (', wbdc.center_code, ')') SEPARATOR ' || ') AS center_details,GROUP_CONCAT(Distinct wb.id) AS id,GROUP_CONCAT(Distinct wb.reference_no) AS reference_no,sum(wb.no_of_cartons) AS no_of_cartons,a.corporate_name,bc.contact_person_contact, bc.contact_person_name,count(wbdc.center_code) AS center_code,wbb.name as brand_name,wbv.name as vendor_name,
                wbv.beneficiary_name,wbv.beneficiary_account_no,wbv.bank_name,wbv.ifsc_code,sum(wbi.sub_total) as sub_total,wbpr.unique_id,sum(wbpr.amount_paid) as amount_paid,wbpr.payment_status,wbpr.id as payment_request_id,sum(wbi.transport_cost) AS vendor_transport_cost,wbpr.requested_amount,wbpr.is_advance,wbpr.sub_request_id
                    FROM water_bottle_payment_requests `wbpr`
                    LEFT JOIN water_bottle_bookings wb ON FIND_IN_SET(wb.id, wbpr.booking_id) > 0
                    left join water_bottle_delivery_centers `wbdc` on wb.center_id=wbdc.id
                    left JOIN water_bottle_booking_contacts `bc` on bc.booking_id = wb.id
                    left join water_bottle_brands `wbb` on wb.brand_id=wbb.id
                    left join water_bottle_vendors `wbv` on wb.vendor_id=wbv.id
                    left join water_bottle_vendor_invoices `wbi` on wb.id=wbi.booking_id
                    left join admins `a` on wb.company_id = a.id
                    WHERE wbpr.payment_status =2  group by wbpr.id";
            } else if ($type == '3') { 
                $query = "SELECT  wbpr.voucher,wbpr.advance_amount,GROUP_CONCAT(DISTINCT CONCAT(wbdc.center_name, ' (', wbdc.center_code, ')') SEPARATOR ' || ') AS center_details,wb.assessment_code,GROUP_CONCAT(Distinct wb.id) AS id,GROUP_CONCAT(Distinct wb.reference_no) AS reference_no,sum(wb.no_of_cartons) AS no_of_cartons,a.corporate_name,bc.contact_person_contact, bc.contact_person_name,count(wbdc.center_code) AS center_code,wbb.name as brand_name,wbv.name as vendor_name,
                wbv.beneficiary_name,wbv.beneficiary_account_no,wbv.bank_name,wbv.ifsc_code,sum(wbi.sub_total) as sub_total,wbpr.unique_id,wbpr.amount_paid,wbpr.payment_status,wbpr.id as payment_request_id,sum(wbi.transport_cost) AS vendor_transport_cost,wbpr.requested_amount,wbpr.is_advance,wbpr.sub_request_id
                    FROM water_bottle_payment_requests `wbpr`
                    LEFT JOIN water_bottle_bookings wb ON FIND_IN_SET(wb.id, wbpr.booking_id) > 0
                    left join water_bottle_delivery_centers `wbdc` on wb.center_id=wbdc.id
                    left JOIN water_bottle_booking_contacts `bc` on bc.booking_id = wb.id
                    left join water_bottle_brands `wbb` on wb.brand_id=wbb.id
                    left join water_bottle_vendors `wbv` on wb.vendor_id=wbv.id
                    left join water_bottle_vendor_invoices `wbi` on wb.id=wbi.booking_id
                    left join admins `a` on wb.company_id = a.id
                    WHERE wbpr.payment_status =3  group by wbpr.id";
            } else if ($type == '4') { 
                 $query = "SELECT  wbpr.voucher,wbpr.advance_amount,GROUP_CONCAT(DISTINCT CONCAT(wbdc.center_name, ' (', wbdc.center_code, ')') SEPARATOR ' || ') AS center_details,wb.assessment_code,GROUP_CONCAT(Distinct wb.id) AS id,GROUP_CONCAT(Distinct wb.reference_no) AS reference_no,sum(wb.no_of_cartons) AS no_of_cartons,a.corporate_name,bc.contact_person_contact, bc.contact_person_name,count(wbdc.center_code) AS center_code,wbb.name as brand_name,wbv.name as vendor_name,
                wbv.beneficiary_name,wbv.beneficiary_account_no,wbv.bank_name,wbv.ifsc_code,sum(wbi.sub_total) as sub_total,wbpr.unique_id,wbpr.amount_paid,wbpr.payment_status,wbpr.id as payment_request_id,sum(wbi.transport_cost) AS vendor_transport_cost,wbpr.requested_amount,wbpr.is_advance,wbpr.sub_request_id
                    FROM water_bottle_payment_requests `wbpr`
                    LEFT JOIN water_bottle_bookings wb ON FIND_IN_SET(wb.id, wbpr.booking_id) > 0
                    left join water_bottle_delivery_centers `wbdc` on wb.center_id=wbdc.id
                    left JOIN water_bottle_booking_contacts `bc` on bc.booking_id = wb.id
                    left join water_bottle_brands `wbb` on wb.brand_id=wbb.id
                    left join water_bottle_vendors `wbv` on wb.vendor_id=wbv.id
                    left join water_bottle_vendor_invoices `wbi` on wb.id=wbi.booking_id
                    left join admins `a` on wb.company_id = a.id
                    WHERE wbpr.payment_status =4  group by wbpr.id";
            } else if ($type == '5') { 
                 $query = "SELECT  wb.assessment_code,wbpr.advance_amount,GROUP_CONCAT(DISTINCT CONCAT(wbdc.center_name, ' (', wbdc.center_code, ')') SEPARATOR ' || ') AS center_details,GROUP_CONCAT(Distinct wb.id) AS id,GROUP_CONCAT(Distinct wb.reference_no) AS reference_no,sum(wb.no_of_cartons) AS no_of_cartons,a.corporate_name,bc.contact_person_contact, bc.contact_person_name,count(wbdc.center_code) AS center_code,wbb.name as brand_name,wbv.name as vendor_name,
                wbv.beneficiary_name,wbv.beneficiary_account_no,wbv.bank_name,wbv.ifsc_code,sum(wbi.sub_total) as sub_total,wbpr.unique_id,wbpr.amount_paid,wbpr.payment_status,wbpr.id as payment_request_id,sum(wbi.transport_cost) AS vendor_transport_cost,wbpr.requested_amount,wbpr.bounce_copy,wbpr.is_advance,wbpr.sub_request_id
                    FROM water_bottle_payment_requests `wbpr`
                    LEFT JOIN water_bottle_bookings wb ON FIND_IN_SET(wb.id, wbpr.booking_id) > 0
                    left join water_bottle_delivery_centers `wbdc` on wb.center_id=wbdc.id
                    left JOIN water_bottle_booking_contacts `bc` on bc.booking_id = wb.id
                    left join water_bottle_brands `wbb` on wb.brand_id=wbb.id
                    left join water_bottle_vendors `wbv` on wb.vendor_id=wbv.id
                    left join water_bottle_vendor_invoices `wbi` on wb.id=wbi.booking_id
                    left join admins `a` on wb.company_id = a.id
                    WHERE wbpr.payment_status =5  group by wbpr.id";
            } else if ($type == '7') { 
                $query = "SELECT wb.assessment_code,wbpr.advance_amount,GROUP_CONCAT(DISTINCT CONCAT(wbdc.center_name, ' (', wbdc.center_code, ')') SEPARATOR ' || ') AS center_details,GROUP_CONCAT(Distinct wb.id) AS id,GROUP_CONCAT(Distinct wb.reference_no) AS reference_no,sum(wb.no_of_cartons) AS no_of_cartons,a.corporate_name,bc.contact_person_contact, bc.contact_person_name,count(wbdc.center_code) AS center_code,wbb.name as brand_name,wbv.name as vendor_name,
                wbv.beneficiary_name,wbv.beneficiary_account_no,wbv.bank_name,wbv.ifsc_code,sum(wbi.sub_total) as sub_total,wbpr.unique_id,wbpr.amount_paid,wbpr.payment_status,wbpr.id as payment_request_id,sum(wbi.transport_cost) AS vendor_transport_cost,wbpr.requested_amount,wbpr.is_advance,wbpr.sub_request_id
                    FROM water_bottle_payment_requests `wbpr`
                    LEFT JOIN water_bottle_bookings wb ON FIND_IN_SET(wb.id, wbpr.booking_id) > 0
                    left join water_bottle_delivery_centers `wbdc` on wb.center_id=wbdc.id
                    left JOIN water_bottle_booking_contacts `bc` on bc.booking_id = wb.id
                    left join water_bottle_brands `wbb` on wb.brand_id=wbb.id
                    left join water_bottle_vendors `wbv` on wb.vendor_id=wbv.id
                    left join water_bottle_vendor_invoices `wbi` on wb.id=wbi.booking_id
                    left join admins `a` on wb.company_id = a.id
                    WHERE wbpr.payment_status =1 and wbpr.is_approved = 0 group by wbpr.id";
            } 
            else if ($type == '8') { 
                $query = "SELECT wb.assessment_code,wbpr.advance_amount,GROUP_CONCAT(DISTINCT CONCAT(wbdc.center_name, ' (', wbdc.center_code, ')') SEPARATOR ' || ') AS center_details,GROUP_CONCAT(Distinct wb.id) AS id,GROUP_CONCAT(Distinct wb.reference_no) AS reference_no,sum(wb.no_of_cartons) AS no_of_cartons,a.corporate_name,bc.contact_person_contact, bc.contact_person_name,count(wbdc.center_code) AS center_code,wbb.name as brand_name,wbv.name as vendor_name,
                wbv.beneficiary_name,wbv.beneficiary_account_no,wbv.bank_name,wbv.ifsc_code,sum(wbi.sub_total) as sub_total,wbpr.unique_id,wbpr.amount_paid,wbpr.payment_status,wbpr.id as payment_request_id,sum(wbi.transport_cost) AS vendor_transport_cost,wbpr.raised_amount as requested_amount,wbpr.is_advance,wbpr.sub_request_id
                    FROM water_bottle_payment_requests `wbpr`
                    LEFT JOIN water_bottle_bookings wb ON FIND_IN_SET(wb.id, wbpr.booking_id) > 0
                    left join water_bottle_delivery_centers `wbdc` on wb.center_id=wbdc.id
                    left JOIN water_bottle_booking_contacts `bc` on bc.booking_id = wb.id
                    left join water_bottle_brands `wbb` on wb.brand_id=wbb.id
                    left join water_bottle_vendors `wbv` on wb.vendor_id=wbv.id
                    left join water_bottle_vendor_invoices `wbi` on wb.id=wbi.booking_id
                    left join admins `a` on wb.company_id = a.id
                    WHERE wbpr.is_raised_complete =0 group by wbpr.id";
            } 
            
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $booking_array =[];
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $payment_request_id = $rlt['sub_request_id'];
                    $payment_status = $rlt['payment_status'];
                    $request_status = '';
                    
                    if($payment_status == '1'){
                        $request_status = "Payment Raised";
                    }elseif($payment_status == '2'){
                        $request_status = "Accepted ";
                    }elseif($payment_status == '3'){
                        $request_status = "Payment Done Partially";
                    }elseif($payment_status == '4'){
                        $request_status = "Payment Done Completely";
                    }elseif($payment_status == '5'){
                        $request_status = "Bounce Payment";
                    }
                    
                    $rlt['request_status'] =$request_status;
                    
                    $status = $rlt['is_payment_complete'];
                    $main_status = '';
                    
                    if($status == '0'){
                        $main_status = "Payment Not Raised";
                    }elseif($status == '1' || $status == '2'){
                        $main_status = "Payment Raised";
                    }elseif($status == '3'){
                        $main_status = "Accepted ";
                    }elseif($status == '4'){
                        $main_status = "Payment Done Partially";
                    }elseif($status == '5'){
                        $main_status = "Payment Done Completely";
                    }elseif($status == '6'){
                        $main_status = "Bounce Payment";
                    }
                    
                    $rlt['main_status'] =$main_status;
                    
                    $rlt['total_amount'] = $rlt['sub_total'] +  $rlt['vendor_transport_cost'];
                    
                    $booking_ids = $rlt['id'];
                    $total_amount_paid = 0;
                    
                    $paid_sql = mysqli_query($this->db, "SELECT amount_paid FROM water_bottle_payment_requests WHERE sub_request_id ='$payment_request_id'");
                    
                    if (mysqli_num_rows($paid_sql) > 0) {
                        while ($row = mysqli_fetch_array($paid_sql, MYSQLI_ASSOC)) {
                            $total_amount_paid += $row['amount_paid'];
                        }
                    }
                        
                    
            
                    
                    $rlt['total_paid_amount'] = $total_amount_paid;
                    
                    
                    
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
    
    
    private function acceptwaterbottlerequest(){
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $bookings = $this->_request['bookings'];
        
        try {
            $idsss = explode(",", $bookings);
            
            foreach ($idsss as $id) {
                $id = trim($id);
                $query_paid2 = "UPDATE water_bottle_payment_requests SET payment_status =2  WHERE id=" . $id;
                mysqli_query($this->db, $query_paid2);
                mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','Accept',NOW(),'','$auth_id')");
            }
            
            $response = array('success' => "1", 'message' => "Payment Request Accepted Successfully",'error' => '');
            $this->response($this->json($response), 200);
            
        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
        
    }
    
    private function addwaterbottlebounceentry(){
        
        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id= $this->_request['booking_id'];

        $bounce_request_id = $this->_request['payment_request_id'];

        $bounce_amount = $this->_request['amount'];

        $bounce_remark = $this->_request['remark'];
        
        $bounce_copy= $this->_request['bounce_copy'];
        
        try {

            $query="SELECT voucher from water_bottle_payment_requests where id='$bounce_request_id'";

            $sql=mysqli_query($this->db,$query);

            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

            $voucher = $rlt['voucher'];

            $query = "UPDATE water_bottle_payment_requests SET payment_status=5,bounce_copy='$bounce_copy' WHERE id='$bounce_request_id'";

            mysqli_query($this->db, $query);

            mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action,action_date,action_comment,user_id,voucher)VALUES('$bounce_request_id','Bounce',NOW(),'','$auth_id','$voucher')");

            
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
    
    
    private function editwaterbottlebounceentry(){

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

            

            

            $query = "UPDATE water_bottle_payment_requests SET amount_paid = 0,requested_account_no='$bounce_account_no',beneficiary_name='$bounce_beneficiary_name',

            ifsc_code='$bounce_ifsc',bank_name	='$bounce_bank_name',payment_status =1 

            WHERE id='$payment_request_id'";

            mysqli_query($this->db, $query);


            mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_request_id','Bounce - Payment Re-raised',NOW(),'','$auth_id')");


            

            // $query = "UPDATE water_bottle_bookings SET is_payment_complete=0 

            // WHERE id='$booking_id'"; 

            

            // mysqli_query($this->db, $query);

            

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
    
    
    private function uploadwaterbottleData(){
        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        

        $file= $this->_request['file'];
        
        $excel_file= $this->_request['excel_file'];

        $remark = $this->_request['remark'];

		$company_id = $this->_request['company_id'];
		
		try {
		   
                
		    mysqli_query($this->db, "INSERT INTO water_bottle_file_uploads (`file`,`uploaded_by`) VALUES ('$excel_file',$auth_id)");
			$excel_id = mysqli_insert_id($this->db);
			
			
		    
		    $xlsx = new SimpleXLSX($file['tmp_name']);

            // Download the Excel file from S3

            // $temp_file = tempnam(sys_get_temp_dir(), 'xlsx_');

            // file_put_contents($temp_file, file_get_contents($file)); // You may need to auth this download

            // $xlsx = new SimpleXLSX($temp_file);

            $rows = $xlsx->rows();
            
            unlink($temp_file); // Clean up temp file

            

            if (count($rows) < 2) {

                throw new Exception("Excel file is empty or has no data rows.");

            }

    

            array_shift($rows); // Skip header

            $inserted = 0;

    

           foreach ($rows as $r) {

                
				$zone = trim($r[1]);
				$state = trim($r[2]);
				$city = trim($r[3]);
				$center_code = trim($r[5]);
				$center_name = mysqli_escape_string($this->db, trim($r[4]));
				$center_address = mysqli_escape_string($this->db, trim($r[6]));
				// $center_pincode = trim($r[6]);
				$assessment_code = trim($r[7]);
				$contact_person_name = mysqli_escape_string($this->db, trim($r[13]));
				$contact_person_contact = mysqli_escape_string($this->db, trim($r[14]));
				$contact_person_name2 = mysqli_escape_string($this->db, trim($r[15]));
				$contact_person_contact2 = mysqli_escape_string($this->db, trim($r[16]));
				$contact_person_email = mysqli_escape_string($this->db, trim($r[17]));
				$catogory = trim($r[9]);
				$candidates_mapped = trim($r[10]);
				$units_required = trim($r[10]);
				$units_per_carton = trim($r[11]);
				$no_of_cartons = trim($r[12]);
				$units_to_be_delivered = trim($r[10]);
				// $vendor_per_unit_price = trim($r[17]);
				$carton_amount = trim($r[18]);
				$vendor_tax = trim($r[19]);
				$delivery_fee = trim($r[20]);
				$vendor_price = trim($r[21]);
				$vendor_name = trim($r[22]);
				$vendor_contact_person_name = trim($r[23]);
				$vendor_contact_person_phone = trim($r[24]);
				$vendor_contact_person_email = trim($r[25]);
				$beneficiary_name = trim($r[26]);
				$beneficiary_account_no = trim($r[27]);
				$ifsc_code = trim($r[28]);
				$payment_status = trim($r[29]);
				$delivery_status = trim($r[30]);
				$brand_name = trim($r[31]);
				$date = trim($r[32]);
				$remarks = mysqli_escape_string($this->db, trim($r[33]));
				
				$vendor_per_unit_price = trim($r[35]);
				$gst_applicable = trim($r[36]);
				$gst_applicable_transport = trim($r[37]);
				$delivered_date = trim($r[38]);
				
				// $copmany_name = trim($r[19]);

				$ts1 = ($date - 25569) * 86400;
				$date = date('Y-m-d', $ts1);

				$delivery_date = date('Y-m-d', time());
				$due_delivery_date = $date;

				if ($delivery_status == 'Delivered')
					$delivery_date = $date;
				else
					$delivery_date = $due_delivery_date;

				// $category_id = 2;
				$status = $delivery_status;
				$assessment_date = trim($r[8]);
				$ts1 = ($assessment_date - 25569) * 86400;
				$assessment_date = date('Y-m-d', $ts1);

				//Invoice creation 
				$taxable_amount = 8.97 * $units_to_be_delivered;
				$tax = 0.18 * $taxable_amount;
				$sub_total = $taxable_amount + $tax + $delivery_fee;
				
				
				$category_id = 0;
				$query = "SELECT id from water_bottle_categories WHERE category = '$catogory'";
				$sql = mysqli_query($this->db, $query);

				if (mysqli_num_rows($sql) > 0) {
					$rlt = mysqli_fetch_array($sql);
					$category_id = $rlt['id'];
				}

				if (!$category_id) {
					mysqli_query($this->db, "INSERT INTO water_bottle_categories (`category`) VALUES ('$catogory')");
					$category_id = mysqli_insert_id($this->db);
				}
				
				$state_id = 0;
                //Check City
                $query = "SELECT id from states WHERE name = '$state'";
                $sql = mysqli_query($this->db, $query);
            
                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql);
                    $state_id = $rlt['id'];
                }

				
                $city_id = 0;
                //Check City
                $query = "SELECT id from cities WHERE name = '$city'";
                $sql = mysqli_query($this->db, $query);
            
                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql);
                    $city_id = $rlt['id'];
                }
            
                if (!$city_id) {
                    mysqli_query($this->db, "INSERT INTO cities (`name`,`state_id`) VALUES ('$city','$state_id')");
					$city_id = mysqli_insert_id($this->db);
                }

                
				
				$brand_id = 0;
				$query = "SELECT id from water_bottle_brands WHERE name = '$brand_name'";
				$sql = mysqli_query($this->db, $query);

				if (mysqli_num_rows($sql) > 0) {
					$rlt = mysqli_fetch_array($sql);
					$brand_id = $rlt['id'];
				}

				if (!$brand_id) {
					mysqli_query($this->db, "INSERT INTO water_bottle_brands (`name`) VALUES ('$brand_name')");
					$brand_id = mysqli_insert_id($this->db);
				}

				$vendor_id = 0;
				//Check Vendor
				if ($vendor_name) {
					$query = "SELECT id from water_bottle_vendors WHERE contact = '$vendor_contact_person_phone'";
					$sql = mysqli_query($this->db, $query);

					if (mysqli_num_rows($sql) > 0) {
						$rlt = mysqli_fetch_array($sql);
						$vendor_id = $rlt['id'];
					}

					if (!$vendor_id) {
						mysqli_query($this->db, "INSERT INTO water_bottle_vendors (`name`,`contact`,`email`,`beneficiary_name`,`beneficiary_account_no`,`ifsc_code`) VALUES ('$vendor_name','$vendor_contact_person_phone','$vendor_contact_person_email','$beneficiary_name','$beneficiary_account_no','$ifsc_code')");
						$vendor_id = mysqli_insert_id($this->db);
					}

					//Insert Into Vendor Contacts
					mysqli_query($this->db, "INSERT INTO water_bottle_vendor_contacts (`vendor_id`,`name`,`email`,`phone`) VALUES ('$vendor_id','$vendor_contact_person_name','$vendor_contact_person_email','$vendor_contact_person_phone')");

					//Insert Into Vendor Rates //Default Category = 3 (1 L)
					mysqli_query($this->db, "INSERT INTO water_bottle_vendor_rates (`vendor_id`,`city_id`,`category_id`, `brand_id`, `per_unit_price`, `per_carton_cost`) VALUES ('$vendor_id','$city_id','$category_id', '$brand_id', '$vendor_per_unit_price','$carton_amount')");
				}
				
				if($vendor_id){
				    $status = "Vendor Assigned";
				}else{
				    $status = "Initiated";
				}

				$center_id = 0;
				//Check Centre
				$query = "SELECT id from water_bottle_delivery_centers WHERE center_code = '$center_code'";
				$sql = mysqli_query($this->db, $query);

				if (mysqli_num_rows($sql) > 0) {
					$rlt = mysqli_fetch_array($sql);
					$center_id = $rlt['id'];
				}

				if (!$center_id) {
					mysqli_query($this->db, "INSERT INTO water_bottle_delivery_centers (`company_id`,`city_id`,`center_name`,`center_code`,`center_address`,`center_pincode`) VALUES ('$company_id','$city_id','$center_name','$center_code','$center_address','$center_pincode')");
					$center_id = mysqli_insert_id($this->db);
				}
				
				
				$queryrate = "SELECT * from water_bottle_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and category_id = '$category_id' and brand_id = '$brand_id' ";
                $sqlrate = mysqli_query($this->db, $queryrate);
                $rltrate    = mysqli_fetch_array($sqlrate);
                
                $vendor_per_unit_price = $rltrate['per_unit_price'];
                $per_carton_cost = $rltrate['per_carton_cost'];
                
                $vendor_taxable_amount = $carton_amount * $no_of_cartons;
                $vendor_tax=0;
                
                if($gst_applicable){
                    $vendor_tax = 0.18 * $vendor_taxable_amount;
                }
                
                if($gst_applicable_transport){
                    $delivery_gst_amount = 0.18 * $delivery_fee;
                }else{
                    $delivery_gst_amount = 0;
                }
                
                $vendor_price=$vendor_taxable_amount + $vendor_tax + $delivery_fee + $delivery_gst_amount;
                
                
                $querymain = "SELECT * from water_bottle_bookings WHERE company_id='$company_id' and assessment_city = '$city' and center_id ='$center_id' and 
                assessment_code ='$assessment_code' and assessment_date ='$assessment_date'";
                
                $sqlmain = mysqli_query($this->db, $querymain);
                if (mysqli_num_rows($sqlmain) > 0) {
                    $rltmain    = mysqli_fetch_array($sqlmain);
                    $booking_id = $rltmain['id'];
                    mysqli_query($this->db, "UPDATE water_bottle_bookings set vendor_id='$vendor_id',vendor_per_carton_cost='$per_carton_cost',zone = '$zone', units_per_carton ='$units_per_carton', no_of_cartons = '$no_of_cartons',vendor_per_unit_price='$vendor_per_unit_price',status='$status',candidates_mapped='$candidates_mapped',units_required='$units_required',units_to_be_delivered='$units_to_be_delivered',category_id='$category_id',brand_id='$brand_id',due_delivery_date='$due_delivery_date',delivery_date='$delivery_date',vendor_gst_applicable='$gst_applicable',vendor_transport_gst_applicable='$gst_applicable_transport',excel_uploaded_id ='$excel_id' where id = '$booking_id'");
                    
                    if (!mysqli_error($this->db)) {
                        $reference_no = "TV" . "WB" . str_pad($booking_id, 10, "0", STR_PAD_LEFT);
                        
                        $query = "SELECT * from water_bottle_invoices WHERE booking_id = '$booking_id'";
                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $rlt    = mysqli_fetch_array($sql);
                            $invoice_id = $rlt['id'];
                            
                            mysqli_query($this->db, "UPDATE water_bottle_invoices set taxable_amount = '$taxable_amount', delivery_fee = '$delivery_fee', igst = '$tax',tax = '$tax',sub_total = '$sub_total' where id = '$invoice_id'");
                        }
                        
                        
                        $query = "SELECT * from water_bottle_vendor_invoices WHERE booking_id = '$booking_id'";
                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $rlt    = mysqli_fetch_array($sql);
                            $vinvoice_id = $rlt['id']; 
                            
                            mysqli_query($this->db, "UPDATE water_bottle_vendor_invoices set delivery_gst='$delivery_gst_amount',delivery_gst_applicable='$gst_applicable_transport',gst_applicable='$gst_applicable',taxable_amount = '$vendor_taxable_amount', delivery_fee = '$delivery_fee', igst = '$vendor_tax',tax = '$vendor_tax',sub_total = '$vendor_price' where id = '$vinvoice_id'");
                            
                            mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('$booking_id','Update Bulk Sheet Upload', '$vendor_price','TaxiVaxi','$auth_id')");
                        }
                        
                        mysqli_query($this->db, "UPDATE water_bottle_bookings set reference_no = '$reference_no', is_invoice = 1, invoice_id = '$invoice_id' where id = '$booking_id'");
                        
                        
                        mysqli_query($this->db, "UPDATE water_bottle_booking_contacts set contact_person_name = '$contact_person_name', contact_person_contact = '$contact_person_contact', contact_person_name2 = '$contact_person_name2',contact_person_contact2 = '$contact_person_contact2',contact_person_email = '$contact_person_email',vendor_contact_person_name='$vendor_contact_person_name',vendor_contact_person_contact='$vendor_contact_person_phone',vendor_contact_person_email='$vendor_contact_person_email' where booking_id = '$booking_id'");
                        
    
    				}
                }else{
                    
                    //Insert bookings
    				$query = "INSERT INTO water_bottle_bookings (`vendor_per_carton_cost`,`zone`,`assessment_code`,`assessment_date`,`assessment_city`,`company_id`,`center_id`,`category_id`,`candidates_mapped`,`units_required`,`units_per_carton`, `no_of_cartons`, `units_to_be_delivered`,`per_unit_price`, `vendor_per_unit_price`, `vendor_id`,`status`,`brand_id`,`due_delivery_date`,`delivery_date`,`admin_name`,`admin_contact`,`admin_email`,`vendor_gst_applicable`,`vendor_transport_gst_applicable`,`excel_uploaded_id`) VALUES ( '$per_carton_cost','$zone','$assessment_code','$assessment_date','$city','$company_id','$center_id','$category_id','$candidates_mapped','$units_required','$units_per_carton','$no_of_cartons','$units_to_be_delivered','8.97', '$vendor_per_unit_price', '$vendor_id','$status','$brand_id','$due_delivery_date','$delivery_date','Rajesh Kumar Omprakash Sharma','9167000406','rajesh.sharma1@tcs.com','$gst_applicable','$gst_applicable_transport','$excel_id')";
                    mysqli_query($this->db, $query);
                    $booking_id = mysqli_insert_id($this->db);
                    
                    if (!mysqli_error($this->db)) {
                        $reference_no = "TV" . "WB" . str_pad($booking_id, 10, "0", STR_PAD_LEFT);

    					mysqli_query($this->db, "INSERT INTO water_bottle_invoices (booking_id, taxable_amount, delivery_fee, igst_rate, igst, tax, sub_total, created_by) VALUES ('$booking_id','$taxable_amount','$delivery_fee', '18','$tax','$tax','$sub_total',8)");
    
    					$invoice_id = mysqli_insert_id($this->db);
    
    					mysqli_query($this->db, "INSERT INTO water_bottle_vendor_invoices (delivery_gst,delivery_gst_applicable,gst_applicable,booking_id, taxable_amount, delivery_fee, igst_rate, igst, tax, sub_total, created_by) VALUES ('$delivery_gst_amount','$gst_applicable_transport','$gst_applicable','$booking_id','$vendor_taxable_amount','$delivery_fee', '18','$vendor_tax','$vendor_tax','$vendor_price','$auth_id')");
    					
    					mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('$booking_id','Bulk Sheet', '$vendor_price','TaxiVaxi','$auth_id')");
    
    					mysqli_query($this->db, "UPDATE water_bottle_bookings set reference_no = '$reference_no', is_invoice = 1, invoice_id = '$invoice_id' where id = '$booking_id'");
    
    					//Insert Center Contacts
    					mysqli_query($this->db, "INSERT INTO water_bottle_booking_contacts (`booking_id`,`contact_person_name`,`contact_person_contact`,`contact_person_name2`,`contact_person_contact2`,`contact_person_email`,`vendor_contact_person_name`,`vendor_contact_person_contact`,`vendor_contact_person_email`) VALUES ('$booking_id','$contact_person_name','$contact_person_contact','$contact_person_name2','$contact_person_contact2','$contact_person_email','$vendor_contact_person_name','$vendor_contact_person_phone','$vendor_contact_person_email')");
                        
                    }
                }
                

				if (mysqli_error($this->db)) {
					$response = array(

						'success' => "0",

						'error' => mysqli_error($this->db),

					);

					$this->response($this->json($response), 200);

				} 
                    

                    

                $inserted++;

            }

    

            $response = array(

                'success' => "1",

                'message' => "$inserted records updated successfully.",

                'error' => ''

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
    
    private function getActiveAssessementCodes()
	{
		$token_id = $this->_request['access_token'];
		$status   = $this->_request['status'];
		$auth_id  = $this->checkTaxivaxiAdmin($token_id);
		try
		{
			$query = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
			dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,
			v.name `vendor_name`,
			bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, cat.category, wbb.name `brand_name`
			from water_bottle_bookings `b`
			INNER JOIN water_bottle_brands `wbb` on b.brand_id = wbb.id
			LEFT JOIN water_bottle_vendors `v` on b.vendor_id = v.id
			INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
			INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
			INNER JOIN cities `c` on dc.city_id = c.id
			INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
			INNER JOIN admins `a` on b.company_id = a.id           
			WHERE b.assessment_date > DATE_SUB(NOW(), INTERVAL 7 DAY)";

			switch($status){
				case 'Delivered':  //Delivered
				{
					$query .= " and b.status = 'Delivered'";
					break;
				}
				case 'Verified':  //Verified
				{
					$query .= " and b.status = 'Verified'";
					break;
				}
				case 'all':  //All
				{
					break;
				}
				case 'cancelled':  //All
				{
				    $query .= " and b.status = 'Cancelled'";
					break;
				}
				case 'Changed':  //All
				{
				    $query .= " and b.status = 'Changed'";
					break;
				}
				default: //UnDelivered
				{
					$query .= " and b.status NOT IN ('Delivered','Verified','Cancelled')";
					break;
				}
			}

			// Get Operation Management Access Details
			$user_id = $this->_request['user_id'];
			$sql_get_access = mysqli_query($this->db, "SELECT admin_id from admin_oms where om_id = '$user_id' and service_type_id = 5");
			$rslt_access = "";
			while ($rlt = mysqli_fetch_array($sql_get_access, MYSQLI_ASSOC)) {
					//array_push($rslt_access, $rlt);
					$rslt_access = $rlt['admin_id'].",";
					
			}

			if(mysqli_num_rows($sql_get_access) > 0){
				$query.= " AND b.admin_id IN ('$rslt_access')";
			}
			
			// END Get Operation Management Access Details

			$sql = mysqli_query($this->db,$query);
			
			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$booking_id = $rlt['id'];
					$status     = $rlt['status'];

					$rlt['status_color'] = $this->getStatusColor($status);

					$result[] = $rlt;
				}

				$result = array('access_token'=> $token_id,'Bookings'    =>$result);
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
	
	
	private function editwaterBottleBooking()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkTaxivaxiAdmin($token_id);
		
		$booking_id = $this->_request['booking_id'];
		
		$unit = $this->_request['unit'];
		$category_id = $this->_request['category_id'];
		$brand = $this->_request['brand'];
		$unit_per_carton = $this->_request['unit_per_carton'];
		$no_of_carton = $this->_request['no_of_carton'];
		$units_to_be_delivered = $this->_request['units_to_be_delivered'];
		
		
		try
		{
			    $sql = mysqli_query($this->db, "SELECT wb.*,c.id as city_id from water_bottle_bookings wb
			    INNER JOIN cities `c` on wb.assessment_city=c.name
			    where wb.id = '$booking_id' LIMIT 1");

                $rlt= mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                $vendor_id = $rlt['vendor_id'];
                $city_id = $rlt['city_id'];
                $old_units_to_be_delivered = $rlt['units_to_be_delivered'];
                $no_of_cartons = $rlt['no_of_cartons'];
			    
			    $sqlp = mysqli_query($this->db, "SELECT wbvr.* from water_bottle_vendor_rates wbvr
			    where vendor_id = '$vendor_id' AND city_id = '$city_id' AND category_id = '$category_id' AND brand_id = '$brand' LIMIT 1");
			    
			    if(mysqli_num_rows($sqlp) > 0) {
			        $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $per_unit_price = $rltp['per_unit_price'];
                    $per_carton_cost = $rltp['per_carton_cost'];
                    $gst_applicable = $rltp['gst_applicable'];
                    
                    $sqlv = mysqli_query($this->db, "SELECT wbi.* from water_bottle_vendor_invoices wbi
    			    where booking_id = '$booking_id' LIMIT 1");
    			    
    			    
			        $rltv = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
			        $delivery_fee = $rltv['delivery_fee'];
			        $delivery_gst = $rltv['delivery_gst'];
                    
                    $vendor_taxable_amount = $per_carton_cost * $no_of_cartons;
                    
                    if($gst_applicable){
                        $vendor_tax            = 0.18 * $vendor_taxable_amount;
                    }else{
                        $vendor_tax            =0;
                    }
                    
				    $vendor_sub_total      = $vendor_taxable_amount + $vendor_tax + $delivery_gst;
                    
                
    			    mysqli_query($this->db, "UPDATE water_bottle_vendor_invoices set taxable_amount='$vendor_taxable_amount',igst='$vendor_tax',tax='$vendor_tax',sub_total = '$vendor_sub_total' where booking_id = '$booking_id'");
    			    
    			    mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('$booking_id','Edit Booking', '$vendor_sub_total','TaxiVaxi','$auth_id')");
        			
        			$taxable_amount = 8.97 * $units_to_be_delivered;
    				$tax = 0.18 * $taxable_amount;
    				$sub_total = $taxable_amount + $tax + $delivery_fee + $delivery_fee;
				
        			mysqli_query($this->db, "UPDATE water_bottle_invoices set taxable_amount='$taxable_amount',igst='$tax',tax='$tax',sub_total = '$sub_total' where booking_id = '$booking_id'");
        			
        			$query = "UPDATE water_bottle_bookings set vendor_per_unit_price='$per_unit_price',category_id = '$category_id',brand_id = '$brand',units_required='$unit',units_per_carton='$unit_per_carton',
        			no_of_cartons='$no_of_carton',units_to_be_delivered='$units_to_be_delivered' where id = '$booking_id'";
        			
        			
        			mysqli_query($this->db, $query);
        			
        			
        			mysqli_query($this->db, "INSERT INTO water_bottle_booking_edit_logs (booking_id,status, vendor_per_unit_price, category_id, brand_id, units_required,units_per_carton,no_of_cartons,units_to_be_delivered,edit_by,edit_time,updated_units) 
        			VALUES ('$booking_id','Edit Booking', '$per_unit_price','$category_id','$brand','$unit','$unit_per_carton','$no_of_carton','$old_units_to_be_delivered','$auth_id',now(),'$units_to_be_delivered')");
        			
        			
        			
        			if($old_units_to_be_delivered != $units_to_be_delivered ){
        			    $query = "UPDATE water_bottle_bookings set status='Changed' where id = '$booking_id'";
            			mysqli_query($this->db, $query);
        			}
        			
        			    
    			
            		if(!mysqli_error($this->db))
        			{
        			    $result = array('access_token' => $token_id,'message' => 'Booking Edited Successfully!!!');
        				$success = array('success' => "1", "error" => "","response"=> $result);
        				$this->response($this->json($success), 200);
        			} 
        			else
        			{
        				$response = array('success' => "0", 'error' => mysqli_error($this->db));
        				$this->response($this->json($response),200);
        			}
			
			    }else{
			        $response = array('success' => "0", 'error' => "Please add vendor rates against vendor,city,category and brand");
				    $this->response($this->json($response),200);
			    }

           
		}
		catch (Exception $e) 
		{
			$response = array('success' => "0", 'error' => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}
	
	
	
	private function updateDeliverychallan()
	{
		$booking_id            = $this->_request['booking_id'];
		
		if (!empty($_FILES['challan_file']) && $_FILES['challan_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['challan_file'];
            $img_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        
            // Check upload error
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $response = ['success' => "0", 'error' => "File upload error"];
                $this->response($this->json($response), 200);
                return;
            }
        
            // Define target folder and file name
            $upload_dir = BASE_IMG_PATH . "water_bottle/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0775, true);
            }
        
            // Set file name, e.g. 1234.png
            $timestamp = time(); // Or: date('YmdHis')
            $img_name = $booking_id . "_" . $timestamp . "." . $img_ext;
            $target_path = $upload_dir . $img_name;
        
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $target_path)) {
                $response = ['success' => "0", 'error' => "Failed to move uploaded file"];
                $this->response($this->json($response), 200);
                return;
            }
        
            // File URL for DB
            $delivery_challan_url = BASE_IMG_URL . "water_bottle/" . $img_name;
        }

		try
		{
			mysqli_query($this->db,"UPDATE water_bottle_bookings set delivery_challan='$delivery_challan_url'  WHERE id = '$booking_id'");
			
			mysqli_query($this->db, "INSERT INTO water_bottle_booking_edit_logs (booking_id,status,challan,edit_by,edit_time) 
        			VALUES ('$booking_id','Update Challan','$delivery_challan_url','',now())");
			

			if(!mysqli_error($this->db)){
				
				
				$result         = array('access_token'=> $token_id,'message'     => "Delivery Challan Updated");
				$success = array('success' => "1","error"   => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success'=> "0",'error'  => mysqli_error($this->db));
				$this->response($this->json($response),200);
			}

		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}
	
	
	private function editWaterBottleVendorBilling()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkTaxivaxiAdmin($token_id);
		
		$booking_id = $this->_request['booking_id'];
		
		$invoice_id = $this->_request['invoice_id'];
		$per_unit_price = $this->_request['per_unit_price'];
		$per_carton_cost = $this->_request['per_carton_cost'];
		$vendor_gst_applicable = $this->_request['vendor_gst_applicable'];
		$delivery_fee = $this->_request['delivery_fee'];
		$vendor_transport_gst_applicable = $this->_request['vendor_transport_gst_applicable'];
		$vendor_voucher = $this->_request['vendor_voucher'];
		
		try
		{
			        mysqli_query($this->db, "UPDATE water_bottle_bookings set vendor_per_unit_price='$per_unit_price',vendor_per_carton_cost='$per_carton_cost' where id = '$booking_id'");
			        
			        $sql = mysqli_query($this->db, "SELECT wb.* from water_bottle_bookings wb
    			    where wb.id = '$booking_id' LIMIT 1");
    
                    $rlt= mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $no_of_cartons = $rlt['no_of_cartons'];
                    $vendor_id = $rlt['vendor_id'];
                    
                    //  mysqli_query($this->db, "UPDATE water_bottle_vendor_rates set per_unit_price='$per_unit_price',per_carton_cost='$per_carton_cost' 
                    //  where vendor_id = '$vendor_id' and city_id ='' and brand_id='' and catogory_id = ''");
			   
                    
                    $vendor_taxable_amount = $per_carton_cost * $no_of_cartons;
                    
                    if($vendor_gst_applicable){
                        $vendor_tax            = 0.18 * $vendor_taxable_amount;
                    }else{
                        $vendor_tax            =0;
                    }
                    
                    
                    
                    if($vendor_transport_gst_applicable){
                        $delivery_gst            = 0.18 * $delivery_fee;
                    }else{
                        $delivery_gst            =0;
                    }
                    
				    $vendor_sub_total = round($vendor_taxable_amount + $vendor_tax + $delivery_fee + $delivery_gst);
                    
            //         $response = array('success' => "0", 'error' =>  $no_of_cartons);
        				// $this->response($this->json($response),200);
                
    			    mysqli_query($this->db, "UPDATE water_bottle_vendor_invoices set taxable_amount='$vendor_taxable_amount',igst='$vendor_tax',tax='$vendor_tax',sub_total = '$vendor_sub_total',delivery_fee='$delivery_fee',delivery_gst='$delivery_gst',voucher='$vendor_voucher' where booking_id = '$booking_id'");
        			
        			mysqli_query($this->db,"INSERT INTO water_bottle_invoice_logs (booking_id, status, amount, comment_by, comment_user_id) VALUES ('$booking_id','Edit Vendor Billing', '$vendor_sub_total','TaxiVaxi','$auth_id')");
        			
        			    
    			
            		if(!mysqli_error($this->db))
        			{
        			    $result = array('access_token' => $token_id,'message' => 'Vendor Billing Edited Successfully!!!');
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
	
	private function approvewaterbottlerequest(){
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $bookings = $this->_request['bookings'];
        
        try {
            $idsss = explode(",", $bookings);
            
            foreach ($idsss as $id) {
                $id = trim($id);
                $query_paid2 = "UPDATE water_bottle_payment_requests SET is_approved =1  WHERE id=" . $id;
                mysqli_query($this->db, $query_paid2);
                mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','Approved',NOW(),'','$auth_id')");
            }
            
            $response = array('success' => "1", 'message' => "Payment Request Accepted Successfully",'error' => '');
            $this->response($this->json($response), 200);
            
        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
        
    }
    
    
    private function reinitiatePaymentRequest()
	{
		$token_id                  = $this->_request['access_token'];
		$auth_id                   = $this->checkTaxivaxiAdmin($token_id);

		$booking_id                = $this->_request['booking_id'];
		$payment_request_id                = $this->_request['payment_request_id'];
		$booking_refno             = $this->_request['booking_refno'];
		$taxivaxi_user_id          = $this->_request['taxivaxi_user_id'];
		$taxivaxi_username         = $this->_request['taxivaxi_username'];
		$requested_date_of_payment = date('Y-m-d');
		$requested_amount          = $this->_request['requested_amount'];
		$requested_account_no      = $this->_request['requested_account_no'];
		$beneficiary_name     = $this->_request['beneficiary_name'];
		$bank_name      = $this->_request['bank_name'];
		$ifsc_code     = $this->_request['ifsc_code'];
		$request_comment           = $this->_request['request_comment'];
		
		$total_amount           = $this->_request['total_amount'];
		$amount_paid           = $this->_request['amount_paid'];
		$balance_amount          = $this->_request['balance_amount'];
		
		$advance_amount           = $this->_request['advance_amount'];
		$qr_file           = $this->_request['qr_file'];
		$bill_voucher           = $this->_request['bill_voucher'];
		$advance_copy           = $this->_request['advance_copy'];
		
		$payment_type           = $this->_request['payment_type'];

		try
		{
		    //Insert
		    
		    
		    
		    $sql             = mysqli_query($this->db,"SELECT * from water_bottle_payment_requests where id = '$payment_request_id'  ");
			$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
		    
		    $booking_ids = $rlt['booking_id'];
		    $total_amounts = $rlt['total_amount'];
		    $total_requested_amount = $rlt['raised_amount'];
		    
		    $total_requested_amount = $total_requested_amount + $requested_amount;
		    
		    if($total_requested_amount > $total_amounts){
		        
		        $response = array('success'=> "0",'error'  => "Requested Amount is more than payable amount");
			    $this->response($this->json($response),200);
		    }
		    
		    mysqli_query($this->db, "INSERT INTO water_bottle_payment_requests(raised_amount,is_raised_complete,total_amount,request_taxivaxi_user_id,booking_id, requested_date_of_payment, requested_amount, requested_account_no, 	request_comment,beneficiary_name,bank_name,ifsc_code,qr_file,bill_voucher,advance_copy,payment_status)
				VALUES ('$total_requested_amount',1,'$total_amounts','$auth_id', '$booking_ids','$requested_date_of_payment','$requested_amount','$requested_account_no','$request_comment','$beneficiary_name','$bank_name','$ifsc_code','$qr_file','$bill_voucher','$advance_copy',1)");
			$p_r_id = (string)mysqli_insert_id($this->db);
			
			$reference_no = "TV" . "REQUEST" . str_pad($p_r_id, 4, "0", STR_PAD_LEFT);
			
			$query = "UPDATE water_bottle_payment_requests set unique_id = '$reference_no',sub_request_id ='$payment_request_id' where id = '$p_r_id'";
    
            mysqli_query($this->db, $query);
            
            
            $query = "UPDATE water_bottle_payment_requests set raised_amount='$total_requested_amount' where sub_request_id = '$payment_request_id'";
            mysqli_query($this->db, $query);
			
			if($payment_type == '1'){
			    $query = "UPDATE water_bottle_payment_requests set is_advance=1 where id = '$p_r_id'";
                mysqli_query($this->db, $query);
                
			}
			
			$booking_ids_array = explode(',', $booking_ids);
			
            
            foreach($booking_ids_array as $id){
                    $query = "UPDATE water_bottle_bookings set payment_request_id = '$p_r_id',is_payment_complete = 1,is_raised_acomplete = 1 where id = '$id'";
                    mysqli_query($this->db, $query);
                        
            }
            
                    if($total_requested_amount >= $total_amount){
                       
                        
                        $query = "UPDATE water_bottle_payment_requests set is_raised_complete=1 where id = '$payment_request_id'";
                        mysqli_query($this->db, $query);
                    }
			

			$sql             = mysqli_query($this->db,"SELECT b.*, hi.taxable_amount `vendor_taxbale_amount`, hi.tax `vendor_tax_amount`, hi.sub_total `client_total`, hi.paid_by_taxivaxi, rt3.price_1 from hotel_bookings `b` left join hotel_invoice `hi` on hi.booking_id=b.id left join room_types `rt3` on b.assigned_room_type = rt3.name where b.id='$booking_ids' ");
			$booking_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			$reference_no    = $booking_details['reference_no'];
			$hotel_name      = $booking_details['assigned_hotel'];
			$city            = $booking_details['city'];

			$sql             = mysqli_query($this->db,"SELECT * from water_bottle_payment_requests where booking_id = '$booking_ids' and responded_at IS NOT NULL ");
			$payment_records = array();
			if(mysqli_num_rows($sql) > 0){
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					$payment_records[] = $rlt;
				}
			}
			
			if($payment_type == '1'){
			    mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action, action_date, user_id)
				VALUES ('$p_r_id', 'Payment Raised (Advance)',now(),'$auth_id')");
			}else{
			    mysqli_query($this->db, "INSERT INTO water_bottle_request_action_logs(request_id,action, action_date, user_id)
				VALUES ('$p_r_id', 'Payment Raised',now(),'$auth_id')");
			}
				
			

			$sql = mysqli_query($this->db,"SELECT h.*, t.username from water_bottle_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$p_r_id' ");
			$current_payment_record = mysqli_fetch_array($sql,MYSQLI_ASSOC);

			//$mail_body  = paymentRequest($booking_details, $payment_records, $current_payment_record);
			//sendEmail("neeraj.tayal@taxivaxi.com","Payment Request | $hotel_name | $city | $reference_no",$mail_body, ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);

			$result                 = array('booking_id'     => $booking_ids,'message'        => 'Payment request initiated Successfully','booking_details'=> $booking_details,'payment_records'=> $payment_records);
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}
	
}

// Initiiate Library
$api = new API;
$api->processApi();

?>