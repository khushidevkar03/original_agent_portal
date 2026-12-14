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

define("BASE_URL_IMG","https://corporate.taxivaxi.com/images/");
define("BASE_URL","https://corporate.taxivaxi.com/");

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

		try
		{
			$query = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
			dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,
			bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, cat.category
			from water_bottle_bookings `b`
			INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
			INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
			INNER JOIN cities `c` on dc.city_id = c.id
			INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
			INNER JOIN admins `a` on b.company_id = a.id
			where b.company_id = '$admin_id' and b.assessment_date > DATE_SUB(NOW(), INTERVAL 1 DAY)";


			$sql   = mysqli_query($this->db,$query);

			if(mysqli_num_rows($sql) > 0)
			{
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
				{
					$booking_id = $rlt['id'];
					$status     = $rlt['status'];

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

					if($status == 'Vendor Assigned'){
						$status = 'In Process';
						$rlt['status'] = $status;
					}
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
				default: //UnDelivered
				{
					$query .= " and b.status NOT IN ('Delivered','Verified')";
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
				bc.contact_person_name,bc.contact_person_contact, bc.contact_person_email, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, bc.vendor_contact_person_email, cat.category, i.taxable_amount, i.tax, i.delivery_fee, i.sub_total, i.voucher, vi.id `vendor_invoice_id`, vi.taxable_amount `vendor_taxable_amount`, vi.tax `vendor_tax`, vi.delivery_fee `vendor_delivery_fee`, vi.sub_total `vendor_sub_total`, vi.voucher `vendor_voucher`
				from water_bottle_bookings `b`
				INNER JOIN water_bottle_brands `wbb` on b.brand_id = wbb.id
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

		$from_date = $this->_request['from_date'];
		$to_date   = $this->_request['to_date'];
		$company_id= $this->_request['company_id'];
		$city_id   = $this->_request['city_id'];
		$vendor_id = $this->_request['vendor_id'];
		$status    = $this->_request['status'];

		$query     = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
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
		INNER JOIN admins `a` on b.company_id = a.id WHERE 1";


		if($from_date && $to_date){
			$query .= " AND b.assessment_date between '$from_date' and '$to_date'";
		}
		switch($status){
			case 'delivered':
			{
				$query .= " AND b.status in ('Delivered','Verified')";
				break;
			}
			case 'undelivered':
			{
				$query .= " AND b.status NOT IN ('Delivered','Verified')";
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
		$query .= " AND b.company_id = '$company_id'";

		if($vendor_id != 'all')
		$query .= " AND b.vendor_id = '$vendor_id'";

		$query .= " ORDER BY b.id";

		/*$response = array('success' => "0", 'error' => $query);
		$this->response($this->json($response),200);*/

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
			}
			$rlt2['Scheduled Delivery Date'] = taxivaxi_date($rlt1['due_delivery_date'],FALSE);
			$rlt2['Delivery Date'] = taxivaxi_date($rlt1['delivery_date'],FALSE);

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
			$sql = mysqli_query($this->db, "SELECT * FROM water_bottle_vendors WHERE is_deleted = 0");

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
		
		try
		{
			$query = "INSERT INTO water_bottle_vendors (name, email, contact, address,website,beneficiary_name,beneficiary_account_no,
			bank_name,ifsc_code,gst_id,added_by) 
			VALUES ('".$operator_details['name']."','".$operator_details['email']."','".$operator_details['contact']."',
			'".$operator_details['address']."','".$operator_details['website']."','".$operator_details['beneficiary_name']."',
			'".$operator_details['beneficiary_account_no']."','".$operator_details['bank_name']."','".$operator_details['ifsc_code']."',
			'".$operator_details['gst_id']."','$auth_id')";
			
				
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
			$sql = mysqli_query($this->db, "SELECT r.per_unit_price FROM water_bottle_vendor_rates `r` inner join water_bottle_vendors `v` on r.vendor_id = v.id where r.vendor_id = '$vendor_id' and r.city_id = '$city_id' and r.category_id = '$category_id' and r.brand_id = '$brand_id' LIMIT 1");

			if(mysqli_num_rows($sql) > 0){
				$rlt    = mysqli_fetch_array($sql, MYSQLI_ASSOC);

				$result = array('access_token'=> $token_id,'VendorRate'  =>$rlt);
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
		
		try
		{
			
			$query = "UPDATE water_bottle_vendors set name = '".$vendor_details['vendor_name']."', 
			email = '".$vendor_details['vendor_email']."', contact = '".$vendor_details['vendor_contact']."',
			address = '".$vendor_details['vendor_address']."',website = '".$vendor_details['website']."',
			beneficiary_name = '".$vendor_details['beneficiary_name']."', 
			beneficiary_account_no = '".$vendor_details['beneficiary_account_no']."',
			bank_name = '".$vendor_details['bank_name']."',ifsc_code = '".$vendor_details['ifsc_code']."',
			gst_id = '".$vendor_details['gst_id']."', last_modified_by = '$auth_id' where id = '$vendor_id'";
			
			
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
						
						$query = "INSERT INTO water_bottle_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id', '$name', '$email', '$phone') ON DUPLICATE KEY UPDATE name='$name';";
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

	private function getVendorDetails()
	{
		$token_id = $this->_request['access_token'];
		$admin_id = $this->checkTaxivaxiAdmin($token_id);
		
		$vendor_id = $this->_request['vendor_id'];
		
		try
		{
			$sql = mysqli_query($this->db, "SELECT * FROM water_bottle_vendors where id = '$vendor_id'");
			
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

		try
		{

			$sql = mysqli_query($this->db, "SELECT * FROM water_bottle_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and category_id = '$category_id' and brand_id = '$brand_id'");

			if(mysqli_num_rows($sql) > 0){
				$response = array('success'=> "0",'error'  => 'Price already exist for the selected vendor,city and category');
				$this->response($this->json($response),200);

			}
			else
			{
				mysqli_query($this->db,"INSERT INTO water_bottle_vendor_rates (vendor_id,city_id,category_id,per_unit_price, brand_id) VALUES ('$vendor_id','$city_id','$category_id','$price','$brand_id')");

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

		try
		{

			$sql = mysqli_query($this->db, "SELECT * FROM water_bottle_vendor_rates WHERE vendor_id = '$vendor_id' and city_id = '$city_id' and category_id = '$category_id' and brand_id = '$brand_id' and id != '$rate_id'");

			if(mysqli_num_rows($sql) > 0){
				$response = array('success'=> "0",'error'  => 'Rate already exist for the selected vendor,city and category');
				$this->response($this->json($response),200);

			}
			else
			{
				mysqli_query($this->db,"UPDATE water_bottle_vendor_rates set vendor_id = '$vendor_id', city_id = '$city_id' ,per_unit_price = '$price',category_id = '$category_id', brand_id = '$brand_id'  WHERE id = '$rate_id'");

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
		$units_to_be_delivered = $this->_request['units_to_be_delivered'];
		
		$brand_id = $this->_request['brand_id'];
		
		if(!$brand_id)
			$brand_id = 1;


		try
		{
			if($status == 'Delivery Scheduled')
			mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status', due_delivery_date = '$due_delivery_date', remarks = '$comment'  WHERE id = '$booking_id'");
			elseif($status == 'Delivered')
			mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status', delivery_date = '$delivery_date', remarks = '$comment'  WHERE id = '$booking_id'");
			elseif($status == 'Vendor Assigned')
			{
				mysqli_query($this->db,"UPDATE water_bottle_bookings set status = '$status', vendor_id = '$vendor_id', vendor_per_unit_price = '$vendor_per_unit_price', brand_id = '$brand_id'  WHERE id = '$booking_id'");

				$taxable_amount = $vendor_per_unit_price * $units_to_be_delivered;
				$tax            = 0.18 * $taxable_amount;
				$sub_total      = $taxable_amount + $tax;

				$q              = "INSERT INTO water_bottle_vendor_invoices (booking_id, taxable_amount, tax, sub_total) VALUES ('$booking_id', '$taxable_amount', '$tax', '$sub_total') ON DUPLICATE KEY UPDATE taxable_amount='$taxable_amount', tax = '$tax', sub_total = '$sub_total';";

				mysqli_query($this->db, $q);
			}
			else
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

				if($status != 'Vendor Assigned') //Do not send message on Assigning Vendor
				{
					$mail_body      = "Dear ".$rlt['admin_name'].",<br><br>The status of Booking #".$rlt['reference_no']." is changed to $status_company. Details of Booking are as follow:<br><br><table><tr><td>Booking ID: </td><td>".$rlt['reference_no']."</td></tr><tr><td>City: </td><td>".$rlt['city']."</td></tr><tr><td>Center: </td><td>".$rlt['center_name']."</td><tr><td>No. Of Units: </td><td>".$rlt['units_to_be_delivered']."</td></tr><tr><td>Category: </td><td>".$rlt['category']."</td></tr><tr><td>Contact Person: </td><td>".$rlt['contact_person_name']." (".$rlt['contact_person_contact'].")</td></tr><tr><td>Status: </td><strong>".$status_company."</strong></td></tr></table><br><br>Regards,<br>TaxiVaxi Corporate";
					sendEmail('sonali.magar@taxivaxi.com',$rlt['reference_no']. " - ".$status_company,$mail_body);
					
					if($status == 'Delivery Scheduled')
					{
						//Send SMS to SPOC
					}
					
					if($status == 'Delivered')
					{
						//Send SMS to SPOC
						$msg = "Dear ".$rlt['contact_person_name']."\n\nWater Bottles have been delivered to ".$rlt['center_address']." on $delivery_date.\n\nRequest ID: ".$rlt['reference_no']."\nCenter Name: ".$rlt['center_name']."\nCenter Code: ".$rlt['center_code']."\nNo. Of Bottles: ".$rlt['units_to_be_delivered']."\nNo. Of Cartons: ".$rlt['no_of_cartons']."\n\nPlease call us at 8860375872, 9990045853 for any issue.";
						sendESMS('8999463315', $msg);
						
						//Send SMS to Admin
						$msg = "Dear ".$rlt['admin_name']."\n\nWater Bottles have been delivered to ".$rlt['center_address']." on $delivery_date.\n\nRequest ID: ".$rlt['reference_no']."\nCenter Name: ".$rlt['center_name']."\nCenter Code: ".$rlt['center_code']."\nNo. Of Bottles: ".$rlt['units_to_be_delivered']."\nNo. Of Cartons: ".$rlt['no_of_cartons']."\n\nPlease call us at 8860375872, 9990045853 for any issue.";
						sendESMS('8999463315', $msg);
					}
				}
				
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

				$mail_body = "Dear TaxiVaxi Team,<br><br>The status of Booking #".$rlt['reference_no']." is changed to $status. Details of Booking are as follow:<br><br><table><tr><td>Booking ID: </td><td>".$rlt['reference_no']."</td></tr><tr><td>City: </td><td>".$rlt['city']."</td></tr><tr><td>Center: </td><td>".$rlt['center_name']."</td><tr><td>No. Of Units: </td><td>".$rlt['units_to_be_delivered']."</td></tr><tr><td>Category: </td><td>".$rlt['category']."</td></tr><tr><td>Contact Person: </td><td>".$rlt['contact_person_name']." (".$rlt['contact_person_contact'].")</td></tr><tr><td>Status: </td><strong>".$status."</strong></td></tr></table><br><br>Regards,<br>TaxiVaxi Corporate";
				sendEmail("vinod@taxivaxi.com,vinod@taxivaxi.in",$rlt['reference_no']. " - ".$status,$mail_body);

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
		$requested_date_of_payment = $this->_request['requested_date_of_payment'];
		$requested_amount          = $this->_request['requested_amount'];
		$requested_account_no      = $this->_request['requested_account_no'];
		$request_comment           = $this->_request['request_comment'];

		if(!$booking_id){
			$response = array('success'=> "0",'error'  => 'Booking ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			//Insert
			mysqli_query($this->db, "INSERT INTO water_bottle_payment_requests(request_taxivaxi_user_id,	booking_id, requested_date_of_payment, requested_amount, requested_account_no, 	request_comment)
				VALUES ('$auth_id', '$booking_id','$requested_date_of_payment','$requested_amount','$requested_account_no','$request_comment')");
			$p_r_id = (string)mysqli_insert_id($this->db);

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

			$sql             = mysqli_query($this->db,"SELECT SUM(amount_paid) `amount_paid` FROM water_bottle_payment_requests WHERE booking_id='$booking_id'");
			$payment_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);

			if(floatval($payment_details['amount_paid']) >= floatval($paid_by_taxivaxi))
			{
				$query = "UPDATE water_bottle_bookings set is_payment_complete = 1 WHERE id='$booking_id'";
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
				$status_color = "#000000";
				break;
			}
			case 'Pending':
			{
				$status_color = "#FF6A00";
				break;
			}
			case 'Vendor Assigned':
			{
				$status_color = "#00FF90";
				break;
			}
			case 'In Process':
			{
				$status_color = "#FF6A00";
				break;
			}
			case 'Not Available':
			{
				$status_color = "#000000";
				break;
			}
			case 'Delivery Scheduled':
			{
				$status_color = "#FFD800";
				break;
			}
			case 'Out for Delivery':
			{
				$status_color = "#0094FF";
				break;
			}
			case 'Delivered':
			{
				$status_color = "#00FF21";
				break;
			}
			case 'Verified':
			{
				$status_color = "#007F0E";
				break;
			}
			case 'Issue Raised':
			{
				$status_color = "#FF0000";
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
			
			$query     = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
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
			INNER JOIN admins `a` on b.company_id = a.id WHERE 1";
	
	
			if($from_date && $to_date){
				$query .= " AND b.assessment_date between '$from_date' and '$to_date'";
			}
			switch($booking_type){
				case 'delivered':
				{
					$query .= " AND b.status in ('Delivered','Verified')";
					break;
				}
				case 'undelivered':
				{
					$query .= " AND b.status NOT IN ('Delivered','Verified')";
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
	
			if($filter_by == '0'){
				if( $download_from_date == $download_to_date){}
				else
				$query .= " AND b.assessment_date between '$download_from_date' and '$download_to_date'";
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

			$query .= " ORDER BY b.id";
	
			// $response = array('success' => "0", 'error' => $query);
			// $this->response($this->json($response),200);
	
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
				}
				$rlt2['Scheduled Delivery Date'] = taxivaxi_date($rlt1['due_delivery_date'],FALSE);
				$rlt2['Delivery Date'] = taxivaxi_date($rlt1['delivery_date'],FALSE);
	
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
	
	private function getCityWiseCenter() {
        $cityId = $this->_request['city_id'];

        try {
            $query = '';

            $query = "select wc.* from water_bottle_delivery_centers `wc` WHERE wc.city_id='$cityId' ORDER BY wc.id desc";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result2 = array(
                    'access_token' => $token_id,
                    'centers' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result2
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


	
}

// Initiiate Library
$api = new API;
$api->processApi();

?>