<?php
    error_reporting(E_ERROR | E_PARSE);
    include "common.php";
    require_once("db.php");
    include "GCM.php";
	require_once("Rest.inc.php");
	require_once('phpMailer/class.phpmailer.php');
	
	define("BASE_URL_IMG","http://taxivaxi.in/business/");
	define("BASE_URL","http://taxivaxi.in/business/");
	define("GOOGLE_TAXI_OPERATOR_API_KEY", "AIzaSyAdUx4u8uS65Q2aKDJsHcWs4jVmpYXv66U"); // Place your Google API Key
	define("GOOGLE_TAXI_OPERATOR_SENDER_ID", "499789922951");

	define("TAXIVAXI_NUMBER", "7891022360");
	define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
	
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

			//-------------------------------PROFILES------------------------------//

		/*private function getAllCodes()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkEmployee($token_id);

			$admin_id = $this->_request['admin_id'];

			try
			{
				$sql = mysqli_query($this->db, "select * from assessment_codes where admin_id='$admin_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						echo ":hhg";
						array_push($result, $rlt);
						// $result[] = $rlt;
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
		}*/

		private function viewSpocProfile()
		{
			$token_id = $this->_request['access_token'];	
			$user_id = $this->checkEmployee($token_id);

			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					u.*,
					a.corporate_name,
					g.group_name,
					sg.subgroup_name 
					from users `u`
					left join admins `a` on u.admin_id = a.id
					left join groups `g` on u.group_id = g.id
					left join subgroups `sg` on u.subgroup_id = sg.id
					where u.id = '$user_id'");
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

		private function spocChangePassword()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$user_id = $this->checkEmployee($token_id);
			
			$current_password = $this->_request['current_password'];
			$new_password = $this->_request['new_password'];
			$confirm_new_password = $this->_request['confirm_new_password'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "select id from users where id = $user_id and password = md5('$current_password')");
				
				//If password match
				if(mysqli_num_rows($sql) > 0)
				{
					if($new_password != $confirm_new_password)
					{
						$response = array('success' => "0", 'error' => 'New Password and Re-Password Doed Not Match!!');
						$this->response($this->json($response),200);
					}
					try
					{
						$query = "UPDATE users set password = md5('$new_password') WHERE id = $user_id";
						mysqli_query($this->db, $query);
						$result = array('user_id' => $user_id, 'message' => 'Password Changed Successfully');
						$result = array('access_token' => $token_id,'user'=>$result);
						$success = array('success' => "1", "error" => "","response"=>$result);
						$this->response($this->json($success), 200);
					} 
					catch(Exception $ex) 
					{
						$response = array('success' => "0", 'error' => $e->getMessage());
						$this->response($this->json($response),200);
					}
					
				}
				else  //else insert new value
				{
					$response = array('success' => "0", 'error' => 'Please enter correct old password');
					$this->response($this->json($response),200);
				}
				
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}			
		}

		private function viewAuthtwoProfile()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);

			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					ga.*,
					a.corporate_name,
					g.group_name
					from group_authenticater `ga`
					left join groups `g` on ga.group_id = g.id
					left join admins `a` on g.admin_id = a.id
					where ga.id = '$auth_id'");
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

		private function authtwoChangePassword()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);
			
			$current_password = $this->_request['current_password'];
			$new_password = $this->_request['new_password'];
			$confirm_new_password = $this->_request['confirm_new_password'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "select id from group_authenticater where id = $auth_id and password = md5('$current_password')");
				
				//If password match
				if(mysqli_num_rows($sql) > 0)
				{
					if($new_password != $confirm_new_password)
					{
						$response = array('success' => "0", 'error' => 'New Password and Re-Password Doed Not Match!!');
						$this->response($this->json($response),200);
					}
					try
					{
						$query = "UPDATE group_authenticater set password = md5('$new_password') WHERE id = $auth_id";
						mysqli_query($this->db, $query);
						$result = array('user_id' => $user_id, 'message' => 'Password Changed Successfully');
						$result = array('access_token' => $token_id,'user'=>$result);
						$success = array('success' => "1", "error" => "","response"=>$result);
						$this->response($this->json($success), 200);
					} 
					catch(Exception $ex) 
					{
						$response = array('success' => "0", 'error' => $e->getMessage());
						$this->response($this->json($response),200);
					}
					
				}
				else  //else insert new value
				{
					$response = array('success' => "0", 'error' => 'Please enter correct old password');
					$this->response($this->json($response),200);
				}
				
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}			
		}

		private function viewAuthoneProfile()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);

			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					sga.*,
					a.corporate_name,
					g.group_name,
					sg.subgroup_name
					from subgroup_authenticater `sga`
					left join subgroups `sg` on sga.subgroup_id = sg.id
					left join groups `g` on sg.group_id = g.id
					left join admins `a` on sg.admin_id = a.id
					where sga.id = '$auth_id'");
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

		private function authoneChangePassword()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);
			
			$current_password = $this->_request['current_password'];
			$new_password = $this->_request['new_password'];
			$confirm_new_password = $this->_request['confirm_new_password'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "select id from subgroup_authenticater where id = $auth_id and password = md5('$current_password')");
				
				//If password match
				if(mysqli_num_rows($sql) > 0)
				{
					if($new_password != $confirm_new_password)
					{
						$response = array('success' => "0", 'error' => 'New Password and Re-Password Doed Not Match!!');
						$this->response($this->json($response),200);
					}
					try
					{
						$query = "UPDATE subgroup_authenticater set password = md5('$new_password') WHERE id = $auth_id";
						mysqli_query($this->db, $query);
						$result = array('user_id' => $user_id, 'message' => 'Password Changed Successfully');
						$result = array('access_token' => $token_id,'user'=>$result);
						$success = array('success' => "1", "error" => "","response"=>$result);
						$this->response($this->json($success), 200);
					} 
					catch(Exception $ex) 
					{
						$response = array('success' => "0", 'error' => $e->getMessage());
						$this->response($this->json($response),200);
					}
					
				}
				else  //else insert new value
				{
					$response = array('success' => "0", 'error' => 'Please enter correct old password');
					$this->response($this->json($response),200);
				}
				
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}			
		}

		private function viewAdminProfile()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAdmin($token_id);

			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					a.*
					from admins `a`
					where a.id = '$auth_id'");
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

		private function adminChangePassword()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAdmin($token_id);
			
			$current_password = $this->_request['current_password'];
			$new_password = $this->_request['new_password'];
			$confirm_new_password = $this->_request['confirm_new_password'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "select id from admins where id = $auth_id and password = md5('$current_password')");
				
				//If password match
				if(mysqli_num_rows($sql) > 0)
				{
					if($new_password != $confirm_new_password)
					{
						$response = array('success' => "0", 'error' => 'New Password and Re-Password Doed Not Match!!');
						$this->response($this->json($response),200);
					}
					try
					{
						$query = "UPDATE admins set password = md5('$new_password') WHERE id = $auth_id";
						mysqli_query($this->db, $query);
						$result = array('user_id' => $user_id, 'message' => 'Password Changed Successfully');
						$result = array('access_token' => $token_id,'user'=>$result);
						$success = array('success' => "1", "error" => "","response"=>$result);
						$this->response($this->json($success), 200);
					} 
					catch(Exception $ex) 
					{
						$response = array('success' => "0", 'error' => $e->getMessage());
						$this->response($this->json($response),200);
					}
					
				}
				else  //else insert new value
				{
					$response = array('success' => "0", 'error' => 'Please enter correct old password');
					$this->response($this->json($response),200);
				}
				
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}			
		}

			//----------------------------------HOME------------------------------//

	private function adminHome()
	{
		$token_id = $this->_request['access_token'];	
		$admin_id = $this->checkAdmin($token_id);

		try
		{
			$sql = mysqli_query($this->db, "SELECT count(*) as `bk_count` from bookings where admin_id = '$admin_id'");
			if(mysqli_num_rows($sql) > 0)
			{
				$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			}
			else
			{
				$result['bk_count'] = 0;
			}	

			$sql2 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`, sum(i.total) as `invoice_amount` 
				from bookings `b` 
				left join invoice `i` on b.invoice_id = i.id 
				where b.admin_id = '$admin_id' and b.is_invoice = '1'");
			if(mysqli_num_rows($sql2) > 0)
			{
				$result2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
			}
			else
			{
				$result2['invoice_amount'] = 0;
			}

			$result = array('access_token' => $token,'Bookings'=>$result, 'Amount' => $result2,);
			$success = array('success' => "1", "error" => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e)
		{
			$response = array('success' => "0", 'error' => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}
	
	private function authoneHome()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkAuthone($token_id);

		try
		{
			$sql = mysqli_query($this->db, "SELECT count(*) as `bk_count` 
				from bookings `b`
				left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
				where sa.id = '$auth_id' and b.status_user = '1' and (b.status_auth_taxivaxi ='1' 
					or b.status_auth_taxivaxi ='0' or b.status_auth_taxivaxi = '3')");
			if(mysqli_num_rows($sql) > 0)
			{
				$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			}
			else
			{
				$result['bk_count'] = 0;
			}



			$sql2 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(i.total) as `invoice_amount` 
				from bookings `b` 
				left join invoice `i` on b.invoice_id = i.id 
				left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
				where sa.id = '$auth_id' and b.is_invoice = '1'");
			if(mysqli_num_rows($sql2) > 0)
			{
				$result2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
			}
			else
			{
				$result2['invoice_amount'] = 0;
			}

			$result = array('access_token' => $token,'Bookings'=>$result, 'Amount' => $result2,);
			$success = array('success' => "1", "error" => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e)
		{
			$response = array('success' => "0", 'error' => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function authtwoHome()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkAuthtwo($token_id);

		try
		{
			$sql = mysqli_query($this->db, "SELECT count(*) as `bk_count` 
				from bookings `b`
				left join group_authenticater `sa` on b.group_id = sa.group_id
				where sa.id = '$auth_id' and b.status_user = '1' and (b.status_auth_taxivaxi ='1' 
					or b.status_auth_taxivaxi ='0' or b.status_auth_taxivaxi = '3')");

			if(mysqli_num_rows($sql) > 0)
			{
				$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			}
			else
			{
				$result['bk_count'] = 0;
			}	

			$sql2 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(i.total) as `invoice_amount` 
				from bookings `b` 
				left join invoice `i` on b.invoice_id = i.id 
				left join group_authenticater `sa` on b.group_id = sa.group_id
				where sa.id = '$auth_id' and b.is_invoice = '1'");
			if(mysqli_num_rows($sql2) > 0)
			{
				$result2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
			}
			else
			{
				$result2['invoice_amount'] = 0;
			}

			$result = array('access_token' => $token,'Bookings'=>$result, 'Amount' => $result2,);
			$success = array('success' => "1", "error" => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e)
		{
			$response = array('success' => "0", 'error' => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function taxivaxiHome()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkTaxivaxiAdmin($token_id);

		try
		{
			$sql = mysqli_query($this->db, "SELECT count(*) as `bk_count` 
				from bookings 
				where (status_auth1 = 1 or status_auth2 = 1) and status_user = 1 ");
			if(mysqli_num_rows($sql) > 0)
			{
				$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			}
			else
			{
				$result['bk_count'] = 0;
			}	

			$sql2 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(i.total) as `invoice_amount` 
				from bookings `b` 
				left join invoice `i` on b.invoice_id = i.id
				where  b.is_invoice = '1'");
			if(mysqli_num_rows($sql2) > 0)
			{
				$result2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
			}
			else
			{
				$result2['invoice_amount'] = 0;
			}

			$result = array('access_token' => $token,'Bookings'=>$result, 'Amount' => $result2,);
			$success = array('success' => "1", "error" => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e)
		{
			$response = array('success' => "0", 'error' => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function spocHome()
	{
		$token_id = $this->_request['access_token'];	
		$auth_id = $this->checkEmployee($token_id);

		try
		{
			$sql = mysqli_query($this->db, "SELECT count(*) as `bk_count` 
				from bookings `b`
				left join user_bookings `ub` on b.id = ub.booking_id
				left join users `u` on ub.user_id = u.id
				where u.id = '$auth_id' ");
			$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

			$sql2 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(i.total) as `invoice_amount` 
				from bookings `b` 
				left join invoice `i` on b.invoice_id = i.id
				left join user_bookings `ub` on b.id = ub.booking_id
				left join users `u` on ub.user_id = u.id
				where u.id = '$auth_id' and b.is_invoice = '1'");
			$result2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);

			$result = array('access_token' => $token,'Bookings'=>$result, 'Amount' => $result2,);
			$success = array('success' => "1", "error" => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e)
		{
			$response = array('success' => "0", 'error' => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	//----------------------------------COMPANY - Profile------------------------------//

		private function addDutySlip()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkTaxivaxiAdmin($token_id);
			
			// Request Parameters 
			$booking_id = $this->_request['booking_id'];
			$img_string = $this->_request['img_string'];
			$img_ext = $this->_request['img_ext'];
			
			try
			{
				$img_name = $this->save_image($img_string,$img_ext,'duty_slips',$booking_id);
				$image_url = BASE_URL_IMG."images/duty_slips/".$img_name;
				$query = "update bookings set duty_slip = '$image_url' where id = '$booking_id'";
				mysqli_query($this->db, $query);
				
				$result = array('booking_id' => $booking_id, 'image' => $image_url);
				$result = array('access_token' => $token_id,'booking'=>$result);
				$success = array('success' => "1", 'message' => "Duty Slip added successfully", 'error' => "","response"=>$result);
				$this->response($this->json($success), 200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//--------------------------------------------OLA---------------------------------------------//
		private function olaBook()
		{
			$token_id = $this->_request['access_token'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);

			$booking_id = $this->_request['booking_id'];

			try
			{
				$sql = mysqli_query($this->db, "select * from bookings where id='$booking_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$address = $result['pickup_location'];
					$latlng = getLatLong($address);
					$pickup_lat = floatval($latlng['lat']);
					$pickup_lng = floatval($latlng['long']);
					$pickup_mode = 'NOW';
					$category = 'sedan';
					$r = olaMakeBooking($pickup_lat, $pickup_lng, $pickup_mode, $category);

					//Success
					if($r['status'] == '')
					{
						$crn 			= $r['crn'];
					    $driver_name 	= $r['driver_name'];
					    $driver_number 	= $r['driver_number'];
					    $cab_type 		= $r['cab_type'];
					    $cab_number 	= $r['cab_number'];
					    $car_model 		= $r['car_model'];
					    $eta 			= $r['eta'];

						mysqli_query($this->db, "UPDATE bookings SET 
							reference_no='$crn', operator_name='OLA', driver_name='$driver_name',
							driver_contact='$driver_number', taxi_type_name='$cab_type',
							taxi_reg_no = '$cab_number', taxi_model_name='$car_model', is_assign = 1, 
							status_auth_taxivaxi = 3,
							status = 'Assigned' where id='$booking_id'");

						$sqlb = mysqli_query($this->db, "SELECT 
							b.*, 
							r.package_name, 
							tm.name `taxi_model_namee`,
							a.contact_name `tcs_name`, a.contact_no `tcs_no` 
							from bookings `b` 
							left join rates `r` on b.rate_id = r.id 
							left join taxi_models `tm`on b.taxi_model_id = tm.id 
							left join admins `a` on b.admin_id = a.id
							where b.id = '$booking_id' ");
						$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
							
						//For sms to tcs
						$booking_details['tcs_name'] = $resultb['tcs_name'];
						$booking_details['tcs_no'] = $resultb['tcs_no'];
						
						//Generete common varialble for email
						// $pickup_datetime = date();
						$booking_details['id'] = $resultb['id'];
						$booking_details['reference_no'] = $resultb['reference_no'];
						$booking_details['pickup_location'] = $resultb['pickup_location'];
						$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];

						if($resultb['tour_type'] == '0')
						{
							$booking_details['trip'] = 'Radio Taxi';
						}
						elseif($resultb['tour_type'] == '1')
						{
							$booking_details['trip'] = 'Local Package';	
						}
						else
						{
							$booking_details['trip'] = 'Outstation';
						}


						if($resultb['tour_type'] == '0')
						{
							$booking_details['package'] = 'Pick-Drop';
						}
						elseif($resultb['tour_type'] == '1')
						{
							$booking_details['package'] = $resultb['package_name'];	
						}
						else
						{
							$booking_details['package'] = $resultb['days'] . " Days";
						}
						
						
						
							$booking_details['taxi_model_name'] = $resultb['taxi_model_name'];
							$booking_details['taxi_reg_no'] = $resultb['taxi_reg_no'];
							$booking_details['driver_name'] = $resultb['driver_name'];
							$booking_details['driver_contact'] = $resultb['driver_contact'];
						

						//Generate spoc details for email
						$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
							a.corporate_name 
							from user_bookings `b` 
							left join users `u` on b.user_id = u.id
							left join admins `a` on b.admin_id = a.id
							where b.booking_id = '$booking_id'");
						$c=1;
						while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
						{
							$booking_details['name'] = $resultt['user_name'];
							$booking_details['email'] = $resultt['email'];
							$booking_details['user_cid'] = $resultt['user_cid'];
							$booking_details['user_contact'] = $resultt['user_contact'];
							$booking_details['corporate_name'] = $resultt['corporate_name'];
						}
						$user_details = '';
						for($i=1;$i<=1;$i++)
						{
							$e_id = $booking_details['user_cid'];
							$n = $booking_details['name'];
							$c = $booking_details['corporate_name'];
							$e = $booking_details['email'];
							$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
						}

						//Generate employee details for email
						$sqlt = mysqli_query($this->db, "SELECT 
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
						$employee_details = '';
						while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
						{
							$e_id = $resultt['people_cid'];
							$n = $resultt['people_name'];
							$c = $resultt['people_contact'];
							$e = $resultt['people_email'];
							$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
						}

			            //Communicate to all spocs
						for($i=1; $i<=1; $i++)
			            {	
							$mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);
							sendEmail($booking_details['email'],"TCS Booking Assigned Successfully!!",$mail_body);
			            }

			            //Communicate to all employees
			            $sqlt = mysqli_query($this->db, "SELECT 
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
						while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
						{	
							$mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);
							sendEmail($resultt['people_email'],"TCS Booking Assigned Successfully!!",$mail_body);
			            }

			            //SMS to TCS Admin
			            /*$m = "Dear ".$booking_details['tcs_name'].",\n\nFor booking with id TVTCS".$booking_details['id']." from your employee.\nDriver: ".$booking_details['driver_name']." (".$booking_details['driver_contact'].")\nTaxi: ".$booking_details['taxi_model_name']." (".$booking_details['taxi_reg_no'].")\n\nPlease call at +919990045853 for any query.\n\nRgrds,\nTaxiVaxi";
						sendESMS('+91'.$booking_details['tcs_no'], $m);*/

						//SMS to SPOC
			            //$m = "Dear ".$booking_details['name'].",\n\nFor booking with id ".$booking_details['reference_no'].".\nDriver: ".$booking_details['driver_name']." (".$booking_details['driver_contact'].")\nTaxi: ".$booking_details['taxi_model_name']." (".$booking_details['taxi_reg_no'].")\n\nPlease call at +919990045853 for any query.\n\nRgrds,\nTaxiVaxi";
			            //echo $m;
			            $spoc_name = $booking_details['name'];
			            $sms_text = "Dear $spoc_name,\n\nCab and Driver assigned for your booking TVTCS$booking_id.\n\nCab: $car_model ($cab_number)\nDriver: $driver_name ($driver_number)\n\nIn case of any query, please call TaxiVaxi at +919990045853.\n\nRegards,\nTaxiVaxi";
						sendESMS($booking_details['user_contact'], $sms_text);
						sendESMS("9881102875", $sms_text);
						//SMS to all Employees
			            $sqlt = mysqli_query($this->db, "SELECT 
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
						while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
						{	
							$n = $resultt['people_name'];
							
							//$m = "Dear ".$resultt['people_name'].",\n\nFor booking with id ".$booking_details['reference_no'].".\nDriver: ".$booking_details['driver_name']." (".$booking_details['driver_contact'].")\nTaxi: ".$booking_details['taxi_model_name']." (".$booking_details['taxi_reg_no'].")\n\nPlease call at +919990045853 for any query.\n\nRgrds,\nTaxiVaxi";
							$sms_text = "Dear $n,\n\nCab and Driver assigned for your booking TVTCS$booking_id.\n\nCab: $car_model ($cab_number)\nDriver: $driver_name ($driver_number)\n\nIn case of any query, please call TaxiVaxi at +919990045853.\n\nRegards,\nTaxiVaxi";
							sendESMS($resultt['people_contact'],$sms_text);
							//sendESMS('+91'.$resultt['people_contact'], $m);
			            }

					
						$success = array('success' => "1", "error" => "","response"=>'Booked Successfully with Ref No:CRN'.$crn.'!!');
						$this->response($this->json($success), 200);
					}
					else
					{
						$success = array('success' => "0", "error" => $r['message']);
						$this->response($this->json($success), 200);
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => "No such Booking Found");
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function olaCancelbook()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];

			try
			{
				$sql = mysqli_query($this->db, "select * from bookings where id='$booking_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$crn = $result['reference_no'];
					$r = olaCancelBooking($crn);

					//Success
					if($r['status'] == '1')
					{
						mysqli_query($this->db, "UPDATE bookings SET 
							operator_name='', driver_name='Cancelled',
							driver_contact='Cancelled', taxi_type_name='Cancelled',
							taxi_reg_no = 'Cancelled', taxi_model_name='Cancelled', is_assign = 0,
							status_auth_taxivaxi = 1,
							status = '' where id='$booking_id'");

						$success = array('success' => "1", "error" => "","response"=>$r['message']);
						$this->response($this->json($success), 200);
					}
					else
					{
						$success = array('success' => "0", "error" => $r['message']);
						$this->response($this->json($success), 200);
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => "No such Booking Found");
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		public function getRadioEstimates()
		{
			$token_id = $this->_request['access_token'];	
			$user_id = $this->checkEmployee($token_id);

			$pickup_location = $this->_request['pickup_location'];
			$drop_location = $this->_request['drop_location'];

			$latlng = getLatLong($pickup_location);
			$pickup_lat = floatval($latlng['lat']);
			$pickup_lng = floatval($latlng['long']);

			$latlng = getLatLong($drop_location);
			$drop_lat = floatval($latlng['lat']);
			$drop_lng = floatval($latlng['long']);

			$r = olaRadioEstimates($pickup_lat, $pickup_lng, $drop_lat, $drop_lng);
			return $r;
		}

		//--------------------------------------------------------------------------------//
		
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
					
						$sql = mysqli_query($this->db, "SELECT * from admins where username = '$username' AND password = '$enc_pwd'");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$admin_id = $result['id'];
							
							if($result['logo']!=NULL && $result['logo'] != "")
							{
								$base_url = BASE_URL."images/users/";
								$img_url = $base_url.$result['logo'];
								$result['logo'] = $img_url;
							}
							else
								$result['logo'] = "";
							// If success everythig is good send header as "OK" and user details
							/*mysqli_query($this->db,"UPDATE admins set access_token = '$token' where id = '$admin_id'");*/
							mysqli_query($this->db,"INSERT into admins_access_tokens (admin_id, access_token) VALUES ('$admin_id', '$token')");
							$result = array('access_token' => $token,'admin'=>$result);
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
			$admin_id = $this->checkAdmin($token_id);
			
			try
			{
				mysqli_query($this->db, "DELETE from admins_access_tokens  where access_token = '$token_id'");
				$sql = mysqli_query($this->db, "select * from admins where id = '$admin_id' LIMIT 1");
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

		
	//----------------------------------Bookings-Company Admin------------------------------//

		private function getAllAdminBookings()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.* from user_bookings `ub` left join bookings `b` on ub.booking_id = b.id where ub.admin_id = '$admin_id'
					order by b.id desc");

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

		private function getAllAdminInvoices()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					b.*,
					i.total `bill_amount`,
					u.user_cid, u.user_name
					from bookings `b`
					left join user_bookings `ub` on ub.booking_id = b.id
					left join invoice `i` on b.invoice_id = i.id
					left join users `u` on ub.user_id = u.id
					where b.is_invoice = '1' and b.admin_id = '$admin_id'
					order by b.id desc");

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

		private function getAllAuthoneInvoices()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					b.*,
					i.total `bill_amount`,
					u.user_cid, u.user_name
					from bookings `b`
					left join user_bookings `ub` on ub.booking_id = b.id
					left join invoice `i` on b.invoice_id = i.id
					left join users `u` on ub.user_id = u.id
					left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
					where b.is_invoice = 1  and sa.id = '$auth_id'
					order by b.id desc");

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

		private function getAllAuthtwoInvoices()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					b.*,
					i.total `bill_amount`,
					u.user_cid, u.user_name
					from bookings `b`
					left join user_bookings `ub` on ub.booking_id = b.id
					left join invoice `i` on b.invoice_id = i.id
					left join users `u` on ub.user_id = u.id
					left join group_authenticater `ga` on b.group_id = ga.group_id
					where b.is_invoice = 1  and ga.id = '$auth_id'
					order by b.id desc");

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

		private function getAllSpocInvoices()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkEmployee($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					b.*,
					i.total `bill_amount`,
					u.user_cid, u.user_name
					from bookings `b`
					left join user_bookings `ub` on ub.booking_id = b.id
					left join invoice `i` on b.invoice_id = i.id
					left join users `u` on ub.user_id = u.id
					where b.is_invoice = 1  and ub.user_id = '$employee_id'
					order by b.id desc");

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

		private function getAllTaxivaxiadminInvoices()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					b.*,
					i.total `bill_amount`,
					u.user_cid, u.user_name
					from bookings `b`
					left join user_bookings `ub` on ub.booking_id = b.id
					left join invoice `i` on b.invoice_id = i.id
					left join users `u` on ub.user_id = u.id
					where b.is_invoice = 1
					order by b.id desc");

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

	//----------------------------------GROUPS------------------------------//

		//Get All Groups with Details 
		private function getAllGroups()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					g.*, 
					a.corporate_name, a.budget `admin_budget`, a.expense `admin_expense`, 
					a.allocated `admin_allocated`, a.unallocated `admin_unallocated`,
					ga.name `group_auth_name`, ga.email `group_auth_email`, ga.cid `group_auth_cid` 
					from groups `g` 
					left join admins `a` on g.admin_id = a.id 
					left join group_authenticater `ga` on ga.group_id = g.id
					where g.admin_id ='$admin_id'");

				$sql2 = mysqli_query($this->db, "select budget, unallocated from admins where id='$admin_id'");
				$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$temp = array('group_id' => $rlt['id'], 'admin_id' => $rlt['admin_id'], 
							'group_name' => $rlt['group_name'], 'admin_name' => $rlt['admin_name'], 
							'budget' => $rlt['budget'], 'admin_budget' => $rlt['admin_budget'],
							'expense' => $rlt['expense'], 'admin_expense' => $rlt['admin_expense'], 
							'allocated' => $rlt['allocated'],'admin_allocated' => $rlt['admin_allocated'],
							'unallocated' => $rlt['unallocated'], 'admin_unallocated' => $rlt['admin_unallocated'],
							'is_radio' => $rlt['is_radio'], 'is_outstation' => $rlt['is_outstation'],
							'group_auth_name' => $rlt['group_auth_name'], 'group_auth_email' => $rlt['group_auth_email'],
							'group_auth_cid' => $rlt['group_auth_cid']);

						array_push($result, $temp);
					}
					$result = array('access_token' => $token_id,'Groups'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result, 'admin_unallocated' => $rlt2['unallocated']);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id, 
						'admin_budget' => $rlt2['budget'], 'admin_unallocated' => $rlt2['unallocated']);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Add group
		private function addGroup()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);

			$group_name = $this->_request['group_name'];
			$budget = $this->_request['budget'];
			$auth_cid = $this->_request['auth_cid'];
			$auth_name = $this->_request['auth_name'];
			$auth_contact = $this->_request['auth_contact'];
			$auth_email = $this->_request['auth_email'];
			$auth_password = $this->_request['auth_password'];
			$enc_pwd = md5($auth_password);
			$is_radio = $this->_request['is_radio'];
			$is_local = $this->_request['is_local'];
			$is_outstation = $this->_request['is_outstation'];
			
			try
			{
				//Add new group
				mysqli_query($this->db,"INSERT into groups (admin_id,group_name,budget,unallocated,is_radio,is_local,is_outstation) VALUES ('$admin_id','$group_name','$budget', '$budget', '$is_radio', '$is_local', '$is_outstation')");

				$new_id = mysqli_insert_id($this->db);			
				if($new_id)
				{
					
					$result = array('group_id' => $new_id, 'message' => 'Group Added Successfully');

					//Update admins allocated and unallocated field
					$sql = mysqli_query($this->db, "SELECT contact_no, email, allocated, unallocated from admins where id = '$admin_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$admin_new_allocated = floatval($rlt['allocated']) + floatval($budget);
					$admin_new_unallocated = floatval($rlt['unallocated']) - floatval($budget); 
					mysqli_query($this->db,"UPDATE admins SET allocated = '$admin_new_allocated', unallocated = '$admin_new_unallocated' where id = '$admin_id'");

					//Add new group Authenticator
					mysqli_query($this->db,"INSERT into group_authenticater (group_id, cid, name, contact_no, email, password, admin_id) VALUES ('$new_id','$auth_cid','$auth_name','$auth_contact','$auth_email', '$enc_pwd', '$admin_id')");
					$new_id2 = mysqli_insert_id($this->db);

					//Update Groups auath_id
					$query = mysqli_query($this->db,"UPDATE groups SET authenticater_id='$new_id2' WHERE id = $new_id");

					//Send Email
					$mail_body = sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email, 
						$auth_password, $rlt['contact_no'], $rlt['email']);
					sendEmail($auth_email,"[TCS] Registered as Approver Level 2",$mail_body);
					
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		//View Group
		private function viewGroup()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$group_id = $this->_request['group_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT g.*, ga.name `auth_name`, ga.email `auth_email` from groups `g` left join group_authenticater `ga` on g.authenticater_id  = ga.id where g.id = '$group_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'Group'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No such Group Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Edit Group
		private function editGroup()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$group_id = $this->_request['group_id'];
			$group_name = $this->_request['group_name'];
			$budget = $this->_request['budget'];
			$auth_name = $this->_request['auth_name'];
			$is_radio = $this->_request['is_radio'];
			$is_local = $this->_request['is_local'];
			$is_outstation = $this->_request['is_outstation'];

			try
			{
				//Get old value of groups budget
				$sql2 = mysqli_query($this->db, "SELECT budget from groups where id = '$group_id' ");
				$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
				$old_budget = floatval($rlt2['budget']);
				$diff = floatval($budget) - floatval($old_budget);

				$query = mysqli_query($this->db,"UPDATE groups SET group_name='$group_name', budget='$budget', is_radio = '$is_radio', is_local = '$is_local', is_outstation = '$is_outstation' WHERE id = $group_id");
				$query2 = mysqli_query($this->db,"UPDATE group_authenticater SET name='$auth_name' WHERE id = (SELECT authenticater_id from groups where id = '$group_id')");
				if($query)
				{
					$result = array('user_id' => $user_id, 'message' => 'Group Updated Successfully');					
					$success = array('success' => "1", "error" => "","response"=>$result);

					//Update admins allocated and unallocated field
					$sql = mysqli_query($this->db, "SELECT allocated, unallocated from admins where id = '$admin_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					if($dff >= 0)
					{
						$admin_new_allocated = floatval($rlt['allocated']) + floatval($diff);
						$admin_new_unallocated = floatval($rlt['unallocated']) - floatval($diff); 	
					}
					else
					{
						$admin_new_allocated = floatval($rlt['allocated']) - floatval($diff);
						$admin_new_unallocated = floatval($rlt['unallocated']) + floatval($budget); 
					}
					
					mysqli_query($this->db,"UPDATE admins SET allocated = '$admin_new_allocated', unallocated = '$admin_new_unallocated' where id = '$admin_id'");

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not edit!!');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Delete Group
		private function deleteGroup()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$group_id = $this->_request['group_id'];
			
			try
			{
				//Get groups budget
				$sql = mysqli_query($this->db, "SELECT budget from groups where id = '$group_id' ");
				$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$group_budget = floatval($rlt['budget']);

				$query = mysqli_query($this->db,"DELETE FROM groups WHERE id = $group_id");

				//get admins current allocated and inallocated
				$sql = mysqli_query($this->db, "SELECT allocated, unallocated from admins where id = '$admin_id' ");
				$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$admin_allocated = floatval($rlt['allocated']) - $group_budget;
				$admin_unallocated = floatval($rlt['unallocated']) + $group_budget;

				//update admins allocated and unallocated
				$query = mysqli_query($this->db,"UPDATE admins SET allocated = '$admin_allocated', unallocated = '$admin_unallocated' where id = '$admin_id'");
				if($query)
				{
					$result = array('group_id' => $group_id, 'message' => 'Group Deleted Successfully');
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		//----------------------------------SUB-GROUPS------------------------------//

		//Get All Subgroups with Details 
		private function getAllSubgroups()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					sg.*, 
					a.corporate_name, a.budget `admin_budget`, a.expense `admin_expense`, 
					a.allocated `admin_allocated`, a.unallocated `admin_unallocated`, 
					g.group_name, g.budget `group_budget`, g.expense `group_expense`, 
					g.allocated `group_allocated`, g.unallocated `group_unallocated`, 
					g.is_radio `group_is_radio`, g.is_outstation `group_is_outstation`,
					sga.name `subgroup_auth_name`, sga.email `subgroup_auth_email`, sga.cid `subgroup_auth_cid`  
					from subgroups `sg` 
					left join groups `g` on sg.group_id = g.id 
					left join admins `a` on sg.admin_id = a.id 
					left join subgroup_authenticater `sga` on sga.subgroup_id = sg.id
					where g.admin_id ='$admin_id'");

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$temp = array('subgroup_id' => $rlt['id'], 'group_id' => $rlt['group_id'], 'admin_id' => $rlt['admin_id'], 
							'subgroup_name' => $rlt['subgroup_name'], 'group_name' => $rlt['group_name'], 'admin_name' => $rlt['corporate_name'], 
							'budget' => $rlt['budget'], 'group_budget' => $rlt['group_budget'], 'admin_budget' => $rlt['admin_budget'],
							'expense' => $rlt['expense'], 'group_expense' => $rlt['group_expense'], 'admin_expense' => $rlt['admin_expense'], 
							'allocated' => $rlt['allocated'], 'group_allocated' => $rlt['group_allocated'], 'admin_allocated' => $rlt['admin_allocated'],
							'unallocated' => $rlt['unallocated'], 'group_unallocated' => $rlt['group_unallocated'], 'admin_unallocated' => $rlt['admin_unallocated'],  
							'is_radio' => $rlt['is_radio'], 'group_is_radio' => $rlt['group_is_radio'], 
							'is_outstation' => $rlt['is_outstation'], 'group_is_outstation' => $rlt['group_is_outstation'],
							'subgroup_auth_name' => $rlt['subgroup_auth_name'], 'subgroup_auth_email' => $rlt['subgroup_auth_email'],
							'subgroup_auth_cid' => $rlt['subgroup_auth_cid']);

						array_push($result, $temp);
					}
					$result = array('access_token' => $token_id,'Subgroups'=>$result);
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

		//Add subgroup
		private function addSubgroup()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);

			$group_id = $this->_request['group_id'];
			$subgroup_name = $this->_request['subgroup_name'];
			$budget = $this->_request['budget'];

			$auth_cid = $this->_request['auth_cid'];
			$auth_name = $this->_request['auth_name'];
			$auth_contact = $this->_request['auth_contact'];
			$auth_email = $this->_request['auth_email'];
			$auth_password = $this->_request['auth_password'];
			$enc_pwd = md5($auth_password);
			$is_radio = $this->_request['is_radio'];
			$is_local = $this->_request['is_local'];
			$is_outstation = $this->_request['is_outstation'];
			
			try
			{
				//Add new group
				mysqli_query($this->db,"INSERT into subgroups (admin_id,group_id,subgroup_name,budget,unallocated,is_radio,is_local,is_outstation) VALUES ('$admin_id','$group_id','$subgroup_name','$budget', '$budget', '$is_radio', '$is_local','$is_outstation')");

				$new_id = mysqli_insert_id($this->db);			
				if($new_id)
				{
					
					$result = array('subgroup_id' => $new_id, 'message' => 'Sub-group Added Successfully');

					//Update groups allocated and unallocated field
					$sql = mysqli_query($this->db, "SELECT allocated, unallocated from groups where id = '$group_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$group_new_allocated = floatval($rlt['allocated']) + floatval($budget);
					$group_new_unallocated = floatval($rlt['unallocated']) - floatval($budget); 
					mysqli_query($this->db,"UPDATE groups SET allocated = '$group_new_allocated', unallocated = '$group_new_unallocated' where id = '$group_id'");

					//Add new group Authenticator
					mysqli_query($this->db,"INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, password, admin_id) VALUES ('$new_id','$auth_cid','$auth_name','$auth_contact','$auth_email', '$enc_pwd', '$admin_id')");
					$new_id2 = mysqli_insert_id($this->db);

					//Update Groups auath_id
					$query = mysqli_query($this->db,"UPDATE subgroups SET authenticater_id='$new_id2' WHERE id = $new_id");

					//Send Email to Auth 1
					$sql = mysqli_query($this->db, "SELECT * from admins where id = '$admin_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$mail_body = sendRegistrationEmailToAuthenticator1($auth_name, $subgroup_name, $auth_email, 
						$auth_password, $rlt['contact_no'], $rlt['email']);
					sendEmail($auth_email,"[TCS] Registered as Approver Level 1",$mail_body);
					
					$success = array('success' => "1", "error" => "","response"=>$result);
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
				$response = array('success' => "0", 'error' => $e->getMessage()." ".$e->getLine());
				$this->response($this->json($response),200);
			}
		}

		//View Subgroup
		private function viewSubgroup()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$subgroup_id = $this->_request['subgroup_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT sg.*, g.is_radio `group_is_radio`, g.is_local `group_is_local`, g.is_outstation `group_is_outstation`, g.unallocated `group_unallocated`, sga.name `auth_name`, sga.email `auth_email` from subgroups `sg` left join groups `g` on sg.group_id = g.id left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id where sg.id = '$subgroup_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'Subgroup'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No such Subgroup Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Edit Subgroup
		private function editSubgroup()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);

			$subgroup_id = $this->_request['subgroup_id'];
			$group_id = $this->_request['group_id'];
			$subgroup_name = $this->_request['subgroup_name'];
			$budget = $this->_request['budget'];
			$auth_name = $this->_request['auth_name'];
			$is_radio = $this->_request['is_radio'];
			$is_local = $this->_request['is_local'];
			$is_outstation = $this->_request['is_outstation'];

			try
			{
				//Get old value of subgroup budget and old value of subgroup groupid
				$sql2 = mysqli_query($this->db, "SELECT budget, group_id from subgroups where id = '$subgroup_id' ");
				$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
				$old_budget = floatval($rlt2['budget']);
				$old_group_id = $rlt2['group_id'];
				$diff = floatval($budget) - floatval($old_budget);

				$query = mysqli_query($this->db,"UPDATE subgroups SET group_id = '$group_id',  subgroup_name='$subgroup_name', budget='$budget', is_radio = '$is_radio', is_outstation = '$is_outstation' WHERE id = '$subgroup_id'");
				$query2 = mysqli_query($this->db,"UPDATE subgroup_authenticater SET name='$auth_name' WHERE id = (SELECT authenticater_id from subgroups where id = '$subgroup_id')");
				if($query)
				{
					$result = array('subgroup_id' => $subgroup_id, 'message' => 'Subgroup Updated Successfully');					
					$success = array('success' => "1", "error" => "","response"=>$result);

					//Update groups allocated and unallocated field
					$sql = mysqli_query($this->db, "SELECT allocated, unallocated from groups where id = '$group_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

					if($old_group_id == $group_id)
					{
						if($dff >= 0)
						{
							$group_new_allocated = floatval($rlt['allocated']) + floatval($diff);
							$group_new_unallocated = floatval($rlt['unallocated']) - floatval($diff); 	
						}
						else
						{
							$group_new_allocated = floatval($rlt['allocated']) - floatval($diff);
							$group_new_unallocated = floatval($rlt['unallocated']) + floatval($budget); 
						}
						mysqli_query($this->db,"UPDATE groups SET allocated = '$group_new_allocated', unallocated = '$group_new_unallocated' where id = '$group_id'");
					}
					else
					{
						$sql3 = mysqli_query($this->db, "SELECT allocated, unallocated from groups where id = '$old_group_id' ");
						$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);

						$new_group_new_allocated = floatval($rlt['allocated']) + floatval($budget);
						$new_group_new_unallocated = floatval($rlt['unallocated']) - floatval($budget); 
						mysqli_query($this->db,"UPDATE groups SET allocated = '$new_group_new_allocated', unallocated = '$new_group_new_unallocated' where id = '$group_id'");

						$old_group_new_allocated = floatval($rlt3['allocated']) - floatval($old_budget);
						$old_group_new_unallocated = floatval($rlt3['unallocated']) + floatval($old_budget);
						mysqli_query($this->db,"UPDATE groups SET allocated = '$old_group_new_allocated', unallocated = '$old_group_new_unallocated' where id = '$old_group_id'");
					}

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not edit!!');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Delete Subgroup
		private function deleteSubgroup()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$subgroup_id = $this->_request['subgroup_id'];
			
			try
			{
				//Get subgroups budget
				$sql = mysqli_query($this->db, "SELECT budget, group_id from subgroups where id = '$subgroup_id' ");
				$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$subgroup_budget = floatval($rlt['budget']);
				$group_id  = $rlt['group_id'];

				$query = mysqli_query($this->db,"DELETE FROM subgroups WHERE id = $subgroup_id");

				//get groups current allocated and inallocated
				$sql = mysqli_query($this->db, "SELECT allocated, unallocated from groups where id = '$group_id' ");
				$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$group_allocated = floatval($rlt['allocated']) - $subgroup_budget;
				$group_unallocated = floatval($rlt['unallocated']) + $subgroup_budget;

				//update groups allocated and unallocated
				$query = mysqli_query($this->db,"UPDATE groups SET allocated = '$group_allocated', unallocated = '$group_unallocated' where id = '$group_id'");
				if($query)
				{
					$result = array('group_id' => $group_id, 'message' => 'Sub-group Deleted Successfully');
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		//----------------------------------Spocs -Dashboard------------------------------//

		//Get All Spocs with Details 
		private function getAllSpocs()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			try
			{
				/*$sql = mysqli_query($this->db, "SELECT e.*, a.corporate_name, a.budget `admin_budget`, a.expense `admin_expense`, a.allocated `admin_allocated`, a.unallocated `admin_unallocated`, g.group_name, g.budget `group_budget`, g.expense `group_expense`, g.allocated `group_allocated`, g.unallocated `group_unallocated`, g.is_radio `group_is_radio`, g.is_outstation `group_is_outstation`,
				sg.subgroup_name, sg.budget `subgroup_budget`, sg.expense `subgroup_expense`, sg.allocated `subgroup_allocated`, sg.unallocated `subgroup_unallocated`, sg.is_radio `subgroup_is_radio`, sg.is_outstation `subgroup_is_outstation`
				 from employees `e` left join subgroups `sg` on e.subgroup_id = sg.id left join groups `g` on e.group_id = g.id left join admins `a` on e.admin_id = a.id where e.admin_id ='$admin_id'");*/
				
				$sql = mysqli_query($this->db, "SELECT e.*, 
				sg.subgroup_name, sg.budget `subgroup_budget`, sg.expense `subgroup_expense`, sg.allocated `subgroup_allocated`, sg.unallocated `subgroup_unallocated`, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`,
				g.group_name				
				 from users `e` left join subgroups `sg` on e.subgroup_id = sg.id left join groups `g` on sg.group_id = g.id left join admins `a` on e.admin_id = a.id where e.admin_id ='$admin_id'");

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						/*$temp = array('employee_id' => $rlt['id'] 'subgroup_id' => $rlt['subgroup_id'], 'group_id' => $rlt['group_id'], 'admin_id' => $rlt['admin_id'], 
							'subgroup_name' => $rlt['subgroup_name'], 'group_name' => $rlt['group_name'], 'admin_name' => $rlt['corporate_name'], 
							'budget' => $rlt['budget'], 'group_budget' => $rlt['group_budget'], 'admin_budget' => $rlt['admin_budget'],
							'expense' => $rlt['expense'], 'group_expense' => $rlt['group_expense'], 'admin_expense' => $rlt['admin_expense'], 
							'allocated' => $rlt['allocated'], 'group_allocated' => $rlt['group_allocated'], 'admin_allocated' => $rlt['admin_allocated'],
							'unallocated' => $rlt['unallocated'], 'group_unallocated' => $rlt['group_unallocated'], 'admin_unallocated' => $rlt['admin_unallocated'],  
							'is_radio' => $rlt['is_radio'], 'group_is_radio' => $rlt['group_is_radio'], 
							'is_outstation' => $rlt['is_outstation'], 'group_is_outstation' => $rlt['group_is_outstation']);*/

						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Employees'=>$result);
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

		//Add Spoc
		private function addSpoc()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);

			$user_cid = $this->_request['user_cid'];
			$user_name = $this->_request['user_name'];
			$user_contact = $this->_request['user_contact'];
			$email = $this->_request['email'];
			$subgroup_id = $this->_request['subgroup_id'];
			$budget = $this->_request['budget'];
			$status = $this->_request['status'];
			$is_radio = $this->_request['is_radio'];
			$is_local = $this->_request['is_local'];
			$is_outstation = $this->_request['is_outstation'];

			$password = 'taxi123';
			$enc_pwd = md5($password);
			
			try
			{
				//Add new group
				mysqli_query($this->db,"INSERT into users (admin_id,subgroup_id,user_cid,user_name,user_contact,email,username,password,budget,status,is_radio,is_local,is_outstation) VALUES ('$admin_id','$subgroup_id','$user_cid','$user_name', '$user_contact','$email', '$email', '$enc_pwd','$budget', '$status', '$is_radio', '$is_local','$is_outstation')");

				$new_id = mysqli_insert_id($this->db);			
				if($new_id)
				{
					//Get group_id from subgroup_id
					$sql = mysqli_query($this->db, "SELECT group_id from subgroups where id = '$subgroup_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$group_id = intval($rlt['group_id']);
					//Update group_id for new employee
					mysqli_query($this->db,"UPDATE users SET group_id = '$group_id' where id = '$new_id'");

					$result = array('employee_id' => $new_id, 'message' => 'Employee Added Successfully');

					//Update subgroups allocated and unallocated field
					$sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$subgroup_new_allocated = floatval($rlt['allocated']) + floatval($budget);
					$subgroup_new_unallocated = floatval($rlt['unallocated']) - floatval($budget); 
					mysqli_query($this->db,"UPDATE subgroups SET allocated = '$subgroup_new_allocated', unallocated = '$subgroup_new_unallocated' where id = '$subgroup_id'");

					//Send Email to Auth 1
					$sql = mysqli_query($this->db, "SELECT * from admins where id = '$admin_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$mail_body = sendRegistrationEmailToAuthenticatorSpoc($user_name, $email, 
						$password, $rlt['contact_no'], $rlt['email']);
					sendEmail($email,"[TCS] Registered as Spoc",$mail_body);

					//Send SMS to spoc
					$m = "Dear ".$user_name.",\n\nYou have been registered as Spoc.\nUsername: ".$email.".\nPassword: ".$password.".\nUrl: http://business.taxivaxi.in/\n\n".
					"Please call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$user_contact, $m);
					
					$success = array('success' => "1", "error" => "","response"=>$result);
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
				$response = array('success' => "0", 'error' => $e->getMessage()." ".$e->getLine());
				$this->response($this->json($response),200);
			}
		}

		//View Spoc
		private function viewSpoc()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$employee_id = $this->_request['spoc_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT e.*, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, sg.unallocated `subgroup_unallocated` from users `e` left join subgroups `sg` on e.subgroup_id = sg.id where e.id = '$employee_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'Employee'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No such Employee Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Edit Spoc
		private function editSpoc()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);

			$employee_id = $this->_request['employee_id'];
			$subgroup_id = $this->_request['subgroup_id'];
			$user_cid = $this->_request['user_cid'];
			$user_name = $this->_request['user_name'];
			$user_contact = $this->_request['user_contact'];
			$email = $this->_request['email'];
			$budget = $this->_request['budget'];
			$is_radio = $this->_request['is_radio'];
			$is_local = $this->_request['is_local'];
			$is_outstation = $this->_request['is_outstation'];
			$status = $this->_request['status'];

			try
			{
				//Get old value of employee budget and old value of employee subgroupid
				$sql2 = mysqli_query($this->db, "SELECT budget, subgroup_id from users where id = '$employee_id' ");
				$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
				$old_budget = floatval($rlt2['budget']);
				$old_subgroup_id = $rlt2['subgroup_id'];
				$diff = floatval($budget) - floatval($old_budget);

				$query = mysqli_query($this->db,"UPDATE users SET user_contact = '$user_contact',user_cid = '$user_cid', subgroup_id = '$subgroup_id',  user_name='$user_name', email = '$email', budget='$budget', is_radio = '$is_radio', is_local = '$is_local',is_outstation = '$is_outstation', status = '$status' WHERE id = '$employee_id'");
				if($query)
				{
					$result = array('employee_id' => $employee_id, 'message' => 'Employee Updated Successfully');					
					$success = array('success' => "1", "error" => "","response"=>$result);

					//Update subgroups allocated and unallocated field
					$sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

					if($old_subgroup_id == $subgroup_id)
					{
						if($dff >= 0)
						{
							$subgroup_new_allocated = floatval($rlt['allocated']) + floatval($diff);
							$subgroup_new_unallocated = floatval($rlt['unallocated']) - floatval($diff); 	
						}
						else
						{
							$subgroup_new_allocated = floatval($rlt['allocated']) - floatval($diff);
							$subgroup_new_unallocated = floatval($rlt['unallocated']) + floatval($budget); 
						}
						mysqli_query($this->db,"UPDATE subgroups SET allocated = '$subgroup_new_allocated', unallocated = '$subgroup_new_unallocated' where id = '$subgroup_id'");
					}
					else
					{
						$sql3 = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$old_subgroup_id' ");
						$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);

						$new_subgroup_new_allocated = floatval($rlt['allocated']) + floatval($budget);
						$new_subgroup_new_unallocated = floatval($rlt['unallocated']) - floatval($budget); 
						mysqli_query($this->db,"UPDATE subgroups SET allocated = '$new_subgroup_new_allocated', unallocated = '$new_subgroup_new_unallocated' where id = '$subgroup_id'");

						$old_subgroup_new_allocated = floatval($rlt3['allocated']) - floatval($old_budget);
						$old_subgroup_new_unallocated = floatval($rlt3['unallocated']) + floatval($old_budget);
						mysqli_query($this->db,"UPDATE subgroups SET allocated = '$old_subgroup_new_allocated', unallocated = '$old_subgroup_new_unallocated' where id = '$old_subgroup_id'");
					}

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not edit!!');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Delete Spoc
		private function deleteSpoc()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$employee_id = $this->_request['employee_id'];
			
			try
			{
				//Get employee budget
				$sql = mysqli_query($this->db, "SELECT budget, subgroup_id from users where id = '$employee_id' ");
				$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$employee_budget = floatval($rlt['budget']);
				$subgroup_id  = $rlt['subgroup_id'];

				$query = mysqli_query($this->db,"DELETE FROM users WHERE id = $employee_id");

				//get subgroups current allocated and unallocated
				$sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
				$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				$subgroup_allocated = floatval($rlt['allocated']) - $employee_budget;
				$subgroup_unallocated = floatval($rlt['unallocated']) + $employee_budget;

				//update subgroups allocated and unallocated
				$query = mysqli_query($this->db,"UPDATE subgroups SET allocated = '$subgroup_allocated', unallocated = '$subgroup_unallocated' where id = '$subgroup_id'");
				if($query)
				{
					$result = array('group_id' => $group_id, 'message' => 'Employee Deleted Successfully');
					$success = array('success' => "1", "error" => "","response"=>$result);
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

//*********************************************************************************************************************//
													//SPOCS
		//**************************************************************************************************//


		//----------------------------------Spoc - Profile------------------------------//
	
		private function spoclogin()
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
					
						$sql = mysqli_query($this->db, "SELECT * from users where username = '$username' AND password = '$enc_pwd'");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$user_id = $result['id'];
							
							if($result['logo']!=NULL && $result['logo'] != "")
							{
								$base_url = BASE_URL."images/users/";
								$img_url = $base_url.$result['logo'];
								$result['logo'] = $img_url;
							}
							else
								$result['logo'] = "";
							// If success everythig is good send header as "OK" and user details
							if($result['status'] == '1')
							{
								mysqli_query($this->db,"INSERT into users_access_tokens (user_id, access_token) VALUES ('$user_id', '$token')");
								$result = array('access_token' => $token,'user'=>$result);
								$success = array('success' => "1", "error" => "","response"=>$result);
								$this->response($this->json($success), 200);
							}
							else
							{
								$response = array('success' => "0", 'error' => "Your Account has been Deactivated!!");
								$this->response($this->json($response),200);
							}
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
		
		private function spoclogout()
		{
			$token_id = $this->_request['access_token'];	
			$user_id = $this->checkEmployee($token_id);
			
			try
			{
				mysqli_query($this->db, "DELETE from users_access_tokens  where access_token = '$token_id'");
				$sql = mysqli_query($this->db, "select * from users where id = '$user_id' LIMIT 1");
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

		//Get All Employees's Bookings with Details 
		private function getAllSpocBookings()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkEmployee($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					b.*
					from user_bookings `ub` 
					left join bookings `b` on ub.booking_id = b.id 
					where ub.user_id = '$employee_id'
					order by b.id desc");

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

		//Employee By Spoc Id
		public function employeeBySpoc()
		{
			$token_id = $this->_request['access_token'];
			$spoc_id = $this->checkEmployee($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' order by people_name");

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'People'=>$result);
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

		//Add Booking
		public function addBooking()
		{
			$token_id = $this->_request['access_token'];	
			//Spoc Id
			$employee_id = $this->checkEmployee($token_id);

			$admin_id = intval($this->_request['admin_id']);
			$group_id = intval($this->_request['group_id']);
			$subgroup_id = intval($this->_request['subgroup_id']);
			$tour_type = intval($this->_request['tour_type']);

			$ass_code = $this->_request['ass_code'];
			$reason_booking = $this->_request['reason_booking'];

			$city_id;
			$pickup_location;
			$pickup_datetime;
			$rate_id;
			$taxi_type_id;
			$days;
			$drop_city_name;

			$no_of_seats = intval($this->_request['no_of_seats']);
			$a_id = array();
			/*$a_cid = array();
			$a_name = array();
			$a_contact = array();
			$a_email = array();*/
			$i = 1;
			for($i; $i<=(int)$no_of_seats; $i++)
            {
            	array_push($a_id,$this->_request['employee_id_'.$i]);
                /*array_push($a_cid,$this->_request['employee_cid_'.$i]);
                array_push($a_name,$this->_request['employee_name_'.$i]);
                array_push($a_contact,$this->_request['employee_contact_'.$i]);
                array_push($a_email,$this->_request['employee_email_'.$i]);*/
            }

            /*while($i<5)
            {
            	array_push($a_cid,'');
                array_push($a_name,'');
                array_push($a_contact,'');
                array_push($a_email,'');

                $i++;
            }*/

			if($tour_type == '0')
			{
				$pickup_location = $this->_request['pickup_location'];
				$drop_location = $this->_request['drop_location'];
				$pickup_datetime = $this->_request['pickup_datetime'];	
			}
			elseif ($tour_type == '1') 
			{
				$city_id = $this->_request['city_id'];
				$pickup_location = $this->_request['pickup_location'];
				$pickup_datetime = $this->_request['pickup_datetime'];
				$rate_id = $this->_request['rate_id'];
				$taxi_type_id = $this->_request['taxi_type_id'];
			}
			else
			{
				$city_id = $this->_request['city_id'];
				$pickup_location = $this->_request['pickup_location'];
				$pickup_datetime = $this->_request['pickup_datetime'];
				$taxi_type_id = $this->_request['taxi_type_id'];
				$days = $this->_request['days'];
				$drop_city_name = $this->_request['drop_city_name'];

				$sqlt = mysqli_query($this->db, "SELECT id from rates where city_id = '$city_id' and 
					taxi_type_id = '$taxi_type_id' and admin_id = '$admin_id' and tour_type = '2' ");
				$rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
				$rate_id = $rltt['id'];

			}	
			/*$no_of_seats = 1;*/

			$timestamp = strtotime($pickup_datetime);
			$nice_pdate = date('D, d M Y h:i A',$timestamp);

			$booking_id;
			
			try
			{
				//Add Booking
				if($tour_type == '0')
				{
					$query = "INSERT into bookings (tour_type,pickup_location,drop_location,
						booking_date,pickup_datetime,
						created, modified,
						admin_id,group_id, subgroup_id,
						ass_code, reason_booking, no_of_seats) values ('$tour_type','$pickup_location', '$drop_location',
						now(),'$pickup_datetime',
						now(),now(),
						'$admin_id','$group_id', '$subgroup_id',
						'$ass_code', '$reason_booking', '$no_of_seats')";
					if (!mysqli_query($this->db,$query))
					  {
					  // echo("Error description: " . mysqli_error($con));
					  	$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					  }
				}
				elseif ($tour_type == '1') 
				{
					$query = "INSERT into bookings (tour_type,city_id,pickup_location,
					booking_date,pickup_datetime,rate_id,taxi_type_id,
					created, modified,
					admin_id,group_id, subgroup_id,
					ass_code, reason_booking, no_of_seats) values ('$tour_type','$city_id','$pickup_location',
					now(),'$pickup_datetime','$rate_id', '$taxi_type_id',
					now(),now(),
					'$admin_id','$group_id', '$subgroup_id',
					'$ass_code', '$reason_booking', '$no_of_seats')";
					if (!mysqli_query($this->db,$query))
					  {
					  // echo("Error description: " . mysqli_error($con));
					  	$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					  }
				}
				else
				{
					$query = "INSERT into bookings (tour_type,city_id,pickup_location,
						booking_date,pickup_datetime,rate_id,taxi_type_id, days, 
						drop_city_name,created, modified,
						admin_id,group_id, subgroup_id,
						ass_code, reason_booking, no_of_seats) values ('$tour_type','$city_id','$pickup_location',
						now(),'$pickup_datetime','$rate_id','$taxi_type_id','$days',
						'$drop_city_name',now(),now(),
						'$admin_id','$group_id', '$subgroup_id',
						'$ass_code', '$reason_booking', '$no_of_seats')";
					if (!mysqli_query($this->db,$query))
					  {
					  // echo("Error description: " . mysqli_error($con));
					  	$response = array('success' => "0", 'error' => mysqli_error($this->db));
						$this->response($this->json($response),200);
					  }
				}
				/*mysqli_query($this->db, $query);*/
				$booking_id = mysqli_insert_id($this->db);
				
				
				//Add Spocs Booking Table
				/*for($i=0; $i<(int)$no_of_seats; $i++)
	            {*/
	                $query = "INSERT into user_bookings (admin_id,group_id,subgroup_id,booking_id,user_id) values ('$admin_id','$group_id','$subgroup_id','$booking_id','$employee_id')";
					mysqli_query($this->db, $query);
	            /*}*/

				if($booking_id)
				{
					//Add Reference No
					$reference_no = "TVTCS".$booking_id;
		            try{
		                $query = "UPDATE bookings set
		                	reference_no = '$reference_no'
		                	where id = '$booking_id'";
						mysqli_query($this->db, $query);

						for($i=0;$i<$no_of_seats;$i++)
						{
							$eid = $a_id[$i];
							$q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
							mysqli_query($this->db, $q);							
						}


					}
					catch(Exception $e)
					{
						$response = array('success' => "0", 'error' => $e->getMessage());
						$this->response($this->json($response),200);			
					}
		            // }
					
					/////////////////////////////communication
					//Get package name
					$sqll = mysqli_query($this->db, "SELECT 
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
					if($tour_type == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
					}
					elseif($tour_type == '1')
					{
						$booking_details['trip'] = 'Local Package';	
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}

					if($tour_type == '0')
					{
						$booking_details['package'] = 'Radio';
					}
					elseif($tour_type == '1')
					{
						$booking_details['package'] = $resultl['package_name'];	
					}
					else
					{
						$booking_details['package'] = $days . " Days";
					}

					if($tour_type == '0')
					{
						$booking_details['taxi_type_name'] = 'Sedan';
					}
					else
					{
						$booking_details['taxi_type_name'] = $resultl['taxi_type_name'];	
					}
					
					//Get taxi details from taxi_model_id
					$sqll = mysqli_query($this->db, "SELECT tt.name  from bookings `b` left join taxi_types `tt`
						on b.taxi_type_id = tt.id where b.id = '$booking_id'");
					$resultl = mysqli_fetch_array($sqll,MYSQLI_ASSOC);
					
					if($tour_type == '0')
					{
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
					$c=1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$e = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Approver Details
					$sqla = mysqli_query($this->db, "SELECT 
						sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`,
						ga.name `approver_2`, ga.email `email_approver_2`,
						b.id `bk_id`
						from bookings `b`
						left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
						left join group_authenticater `ga` on b.group_id = ga.group_id
						where b.id = '$booking_id' ");
					$resulta = mysqli_fetch_array($sqla,MYSQLI_ASSOC);

					$booking_details['approver_1'] = $resulta['approver_1'];
					$booking_details['approver_2'] = $resulta['approver_2'];
					

		            $i = 1;
		            //Communicate to all employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$mail_body = bookingDetailsToUser($booking_details, $i, $user_details, $employee_details);
						sendEmail($resultt['people_email'],"New Booking TCS",$mail_body);
		            }

		            $booking_details['booking_id'] = "TVTCS".$resulta['bk_id'];

		            //Communication to Spoc
		            $mail_body = bookingDetailsToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],"New Booking TCS",$mail_body);

		            //Communication to Approver 1
		            $mail_body = bookingDetailsToAuthone($booking_details, $i, $user_details, $employee_details);
					sendEmail($resulta['email_approve_1'],"New Booking TCS",$mail_body);

					//Communication to Approver 2
		            $mail_body = bookingDetailsToAuthtwo($booking_details, $i, $user_details, $employee_details);
					sendEmail($resulta['email_approver_2'],"New Booking TCS",$mail_body);

					//sms to approver 1
					$m = "Dear ".$booking_details['approver_1'].",\n\nWe have got a booking with id ".$booking_details['booking_id']." from ".$booking_details['name'].".\nWe request you to take appropriate action on the same.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$resulta['contact_approver_1'], $m);

					//sms to spoc
					$m = "Dear ".$booking_details['name'].",\n\nBooking successfully registered with id ".$booking_details['booking_id'].".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$booking_details['user_contact'], $m);

					//sms to taxivaxi
					$m = "Dear Admin,\n\nWe have got a booking with id ".$booking_details['booking_id']." from TCS Portal.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+919990045853', $m);

					//sms to neeraj
					$m = "Dear Admin,\n\nWe have got a booking with id ".$booking_details['booking_id']." from TCS Portal.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+918860375872', $m);

					//Communicate to all employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$m = "Dear ".$resultt['people_name'].",\n\nWe have got a booking with id ".$booking_details['booking_id']." from ".$booking_details['name']." for your travel.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
						sendESMS('+91'.$resultt['people_contact'], $m);
		            }

					//Send Response
					$result = array('access_token' => $token_id,'Message'=>'Booking Added Successfully ','BookingDetails' => $result);
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Booking Not Added Successfully');
					$this->response($this->json($response),200);
				}	
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//----------------------------------People -Dashboard------------------------------//

		//Get All People with Details 
		private function getAllPeople()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			try
			{	
				$sql = mysqli_query($this->db, "SELECT 
					p.*,
					g.group_name,
					sg.subgroup_name,
					s.user_name `spoc_name`
					from people `p`
					left join groups `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id
					where p.admin_id ='$admin_id'"
					);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'People'=>$result);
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

		//Add People
		private function addPeople()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);

			$user_id = $this->_request['user_id'];     				//Spoc Id
			$people_cid = $this->_request['people_cid'];
			$people_name = $this->_request['people_name'];
			$people_email = $this->_request['people_email'];
			$people_contact = $this->_request['people_contact'];

			try
			{
					//Get details from spoc table (adminid, groupid, subgroupid)
					$sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$user_id' ");
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$group_id = intval($rlt['group_id']);
					$subgroup_id = intval($rlt['subgroup_id']);

					//Add new people
					mysqli_query($this->db,"INSERT into people (admin_id,group_id,subgroup_id,user_id,people_cid,people_name,people_contact,people_email) VALUES ('$admin_id','$group_id','$subgroup_id','$user_id','$people_cid','$people_name', '$people_contact','$people_email')");
					$new_id = mysqli_insert_id($this->db);

					$result = array('people_id' => $new_id, 'message' => 'Employee Added Successfully');
					
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage()." ".$e->getLine());
				$this->response($this->json($response),200);
			}
		}

		//View People
		private function viewPeople()
		{
			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$people_id = $this->_request['people_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					* 
					from people
					where id = '$people_id'");

				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'People'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No such Employee Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Edit People
		private function editPeople()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);

			$people_id = $this->_request['people_id'];
			$people_cid = $this->_request['people_cid'];
			$people_name = $this->_request['people_name'];
			$people_contact = $this->_request['people_contact'];
			$people_email = $this->_request['people_email'];

			try
			{
				$query = mysqli_query($this->db,"UPDATE people SET people_cid = '$people_cid', people_contact = '$people_contact', people_name='$people_name', people_email = '$people_email' WHERE id = '$people_id'");
				if($query)
				{
					$result = array('people_id' => $people_id, 'message' => 'Employee Updated Successfully');					
					$success = array('success' => "1", "error" => "","response"=>$result);

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not edit!!');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//Delete People
		private function deletePeople()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkAdmin($token_id);
			$people_id = $this->_request['people_id'];
			
			try
			{
				$query = mysqli_query($this->db,"DELETE FROM people WHERE id = $people_id");

				if($query)
				{
					$result = array('people_id' => $people_id, 'message' => 'Employee Deleted Successfully');
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		//*********************************************************************************************************************//
													//Sub-Group Auth (Level 1)
		//**************************************************************************************************//

		private function authonelogin()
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
					
						$sql = mysqli_query($this->db, "SELECT sa.*, sg.budget from subgroup_authenticater `sa` left join subgroups `sg` on sa.subgroup_id = sg.id where sa.email = '$username' AND sa.password = '$enc_pwd' LIMIT 1");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$user_id = $result['id'];
							
							if($result['logo']!=NULL && $result['logo'] != "")
							{
								$base_url = BASE_URL."images/users/";
								$img_url = $base_url.$result['logo'];
								$result['logo'] = $img_url;
							}
							else
								$result['logo'] = "";
							// If success everythig is good send header as "OK" and user details
							mysqli_query($this->db,"INSERT into subgroup_authenticater_acess_tokens (subgroup_authenticater_id, access_token) VALUES ('$user_id', '$token')");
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
		
		private function authonelogout()
		{
			$token_id = $this->_request['access_token'];	
			$user_id = $this->checkAuthone($token_id);
			
			try
			{
				mysqli_query($this->db, "DELETE from subgroup_authenticater_acess_tokens  where access_token = '$token_id'");
				$sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$user_id' LIMIT 1");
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

		//Get All Authone's Bookings with Details 
		private function getAllAuthoneBookings()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					b.*, 
					u.user_cid `user_cid`, u.user_name `user_name`, u.email `employee_email`
					from bookings `b`
					left join user_bookings `ub` on b.id = ub.booking_id
					left join users `u` on ub.user_id = u.id 
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id')
					order by b.id desc");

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

		private function acceptAuthoneBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth1 = '1' where id = '$booking_id'");
				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r` 
						on b.rate_id = r.id left join taxi_types `tt`
						on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					
					//Generete common varialble for email
					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['trip'] = 'Local Package';	
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}

					if($resultb['tour_type'] == '0')
					{
						$booking_details['package'] = 'Radio';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['package'] = $resultb['package_name'];	
					}
					else
					{
						$booking_details['package'] = $resultb['days'] . " Days";
					}
					
					
					if($resultb['tour_type'] == '0')
					{
						$booking_details['car_type'] = 'Sedan';
					}
					else
					{
						$booking_details['car_type'] = $resultb['taxi_type_name'];	
					}

					//Generate spoc details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name 
						from user_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c=1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$e = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Approver Details
					$sqla = mysqli_query($this->db, "SELECT 
						sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`,
						ga.name `approver_2`, ga.email `email_approver_2`,
						b.id `bk_id`
						from bookings `b`
						left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
						left join group_authenticater `ga` on b.group_id = ga.group_id
						where b.id = '$booking_id' ");
					$resulta = mysqli_fetch_array($sqla,MYSQLI_ASSOC);

					$booking_details['approver_1'] = $resulta['approver_1'];
					$booking_details['approver_2'] = $resulta['approver_2'];

					$booking_details['booking_id'] = "TVTCS".$resulta['bk_id'];
					
					//Communicate to all Authtwo
					/*$mail_body = bookingDetailsToAuthtwo($booking_details, $i, $user_details, $employee_details);
					sendEmail($resulta['email_approve_2'],"New Booking TCS",$mail_body);*/
					//Communicate to Taxivaxi
					/*$mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);
					sendEmail('corporate.tcs@taxivaxi.com',"New Booking TCS",$mail_body);*/

					//SMS to Taxivaxi
		            /*$m = "Dear Admin,\n\nWe have got a booking with id ".$booking_details['reference_no']." from TCS Portal.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['trip'].".\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.'9990045853', $m);*/


					//Email to spoc
					$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail( $booking_details['email'],"[TCS] Booking Accepted By Approver",$mail_body);

					//SMS to Spoc
					$m = "Dear ".$booking_details['name'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted by "."Approver".".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$booking_details['user_contact'], $m);					

					//SMS to Approver 1
					$m = "Dear ".$booking_details['approver_1'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$resulta['contact_approver_1'], $m);					
					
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

		private function rejectAuthoneBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = $this->_request['reason_cancel'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason' where id = '$booking_id'");
				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r` 
						on b.rate_id = r.id left join taxi_types `tt`
						on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['cancel_reason'] = $resultb['cancel_reason'];

					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['trip'] = 'Local Package';	
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}

					if($resultb['tour_type'] == '0')
					{
						$booking_details['package'] = 'Radio';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['package'] = $resultb['package_name'];	
					}
					else
					{
						$booking_details['package'] = $resultb['days'] . " Days";
					}
					
					
					if($resultb['tour_type'] == '0')
					{
						$booking_details['car_type'] = 'Sedan';
					}
					else
					{
						$booking_details['car_type'] = $resultb['taxi_type_name'];	
					}

					//Generate spoc details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name 
						from user_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c=1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$e = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Dis-approver Details
					$sqla = mysqli_query($this->db, "SELECT 
						name `disapprover_1`, contact_no `contact_disapprover_1` 
						from subgroup_authenticater 
						where id = '$auth_id' ");
					$resulta = mysqli_fetch_array($sqla,MYSQLI_ASSOC);

					$booking_details['disapprover_1'] = $resulta['disapprover_1'];

					$booking_details['booking_id'] = "TVTCS".$booking_id;

		            //Communicate to spocs
					$mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],"[TCS] Booking Rejected!!",$mail_body);

					//SMS to SPOC
		            $m = "Dear ".$booking_details['name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by ".$booking_details['disapprover_1'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$booking_details['user_contact'], $m);

					//SMS to approver 1
		            $m = "Dear ".$booking_details['disapprover_1'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by ".$booking_details['disapprover_1'].".\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$resulta['contact_disapprover_1'], $m);
		            

		            //Communicate to all employees
		            /*$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);
						sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);
		            }*/

		            

					//SMS to all Employees
					/*$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$m = "Dear ".$resultt['people_name'].",\n\nYour Booking Id ".$booking_details['reference_no']." has been rejected by ".$booking_details['disapprover_1'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi";
						sendESMS('+91'.$resultt['people_contact'], $m);
					}*/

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

		//*********************************************************************************************************************//
													//Group Auth (Level 2)
		//**************************************************************************************************//

		private function authtwologin()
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
					
						$sql = mysqli_query($this->db, "SELECT ga.*, g.budget from group_authenticater `ga` left join groups `g` on ga.group_id = g.id where ga.email = '$username' AND ga.password = '$enc_pwd' LIMIT 1");
														
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$user_id = $result['id'];
							
							if($result['logo']!=NULL && $result['logo'] != "")
							{
								$base_url = BASE_URL."images/users/";
								$img_url = $base_url.$result['logo'];
								$result['logo'] = $img_url;
							}
							else
								$result['logo'] = "";
							// If success everythig is good send header as "OK" and user details
							mysqli_query($this->db,"INSERT into group_authenticater_access_tokens (group_authenticater_id, access_token) VALUES ('$user_id', '$token')");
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
		
		private function authtwologout()
		{
			$token_id = $this->_request['access_token'];	
			$user_id = $this->checkAuthtwo($token_id);
			
			try
			{
				mysqli_query($this->db, "DELETE from group_authenticater_access_tokens where access_token = '$token_id'");
				$sql = mysqli_query($this->db, "select * from group_authenticater where id = '$user_id' LIMIT 1");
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

		//Get All Authone's Bookings with Details   (Only Those Accepted by Level 1)
		private function getAllAuthtwoBookings()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					b.*,
					u.user_cid `user_cid`, u.user_name `user_name`, u.email `employee_email`
					from bookings `b`
					left join user_bookings `ub` on b.id = ub.booking_id
					left join users `u` on ub.user_id = u.id 
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') 
					order by b.id desc");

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

		private function acceptAuthtwoBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth2 = '1' where id = '$booking_id'");
				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r` 
						on b.rate_id = r.id left join taxi_types `tt`
						on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['trip'] = 'Local Package';	
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}

					if($resultb['tour_type'] == '0')
					{
						$booking_details['package'] = 'Radio';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['package'] = $resultb['package_name'];	
					}
					else
					{
						$booking_details['package'] = $resultb['days'] . " Days";
					}
					
					
					if($resultb['tour_type'] == '0')
					{
						$booking_details['car_type'] = 'Sedan';
					}
					else
					{
						$booking_details['car_type'] = $resultb['taxi_type_name'];	
					}

					//Generate spoc details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name 
						from user_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c=1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$e = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Approver Details
					$sqla = mysqli_query($this->db, "SELECT 
						sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`,
						ga.name `approver_2`, ga.email `email_approver_2`,
						b.id `bk_id`
						from bookings `b`
						left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
						left join group_authenticater `ga` on b.group_id = ga.group_id
						where b.id = '$booking_id' ");
					$resulta = mysqli_fetch_array($sqla,MYSQLI_ASSOC);

					$booking_details['approver_1'] = $resulta['approver_1'];
					$booking_details['approver_2'] = $resulta['approver_2'];

					$booking_details['booking_id'] = "TVTCS".$resulta['bk_id'];
					
					//Communicate to Taxivaxi
					/*for($i=1; $i<=1; $i++)
		            {*/	
						/*$mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);
						sendEmail('corporate.tcs@taxivaxi.com',"New Booking TCS",$mail_body);*/
						/*$m = "Dear ".$booking_details['name_'.$i].", we have got the booking from your company for you with id ".$reference_no.", pickup from ".$pickup_location." on ".$nice_pdate." for ".$taxi_model_name.". Driver details shall be shared 4 hrs prior to pickup. Rgrds, TaxiVaxi.";
						sendESMS($booking_details['contact_no_'.$i], $m);*/
		            /*}*/

		            //SMS to Taxivaxi
		            /*$m = "Dear Admin,\n\nWe have got a booking with id ".$booking_details['reference_no']." from TCS Portal.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['trip'].".\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.'9990045853', $m);*/

					//Email to spoc
					$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail( $booking_details['email'],"[TCS] Booking Accepted By Approver",$mail_body);

					//SMS to Spoc
					$m = "Dear ".$booking_details['name'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted by "."Approver".".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$booking_details['user_contact'], $m);					

					//SMS to Approver 1
					$m = "Dear ".$booking_details['approver_1'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$resulta['contact_approver_1'], $m);	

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

		private function rejectAuthtwoBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);
			$booking_id = $this->_request['booking_id'];
			if($this->_request['reason_cancel']){
				$reason = $this->_request['reason_cancel'];	
			}
			else
			{
				$reason = '';
			}
			
			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth2 = '2', cancel_reason = '$reason' where id = '$booking_id'");
				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r` 
						on b.rate_id = r.id left join taxi_types `tt`
						on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['cancel_reason'] = $resultb['cancel_reason'];

					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['trip'] = 'Local Package';	
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}

					if($resultb['tour_type'] == '0')
					{
						$booking_details['package'] = 'Radio';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['package'] = $resultb['package_name'];	
					}
					else
					{
						$booking_details['package'] = $resultb['days'] . " Days";
					}
					
					
					if($resultb['tour_type'] == '0')
					{
						$booking_details['car_type'] = 'Sedan';
					}
					else
					{
						$booking_details['car_type'] = $resultb['taxi_type_name'];	
					}

					//Generate spoc details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name 
						from user_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c=1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$e = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Dis-approver Details
					$sqla = mysqli_query($this->db, "SELECT name `disapprover_2` from group_authenticater 
						where id = '$auth_id' ");
					$resulta = mysqli_fetch_array($sqla,MYSQLI_ASSOC);

					$booking_details['disapprover_2'] = $resulta['disapprover_2'];

					$booking_details['booking_id'] = "TVTCS".$booking_id;

		            //Communicate to all spocs
					$mail_body = rejectionByAuthTwoToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],"[TCS] Booking Rejected!!",$mail_body);
		            
					//SMS to SPOC
		            $m = "Dear ".$booking_details['name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by ".$booking_details['disapprover_2'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$booking_details['user_contact'], $m);

		            //Communicate to all employees
		            /*$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$mail_body = rejectionByAuthTwoToEmployee($booking_details, $i, $user_details, $employee_details);
						sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);
		            }*/

		            

					//SMS to all Employees
					/*$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$m = "Dear ".$resultt['people_name'].",\n\nYour Booking Id ".$booking_details['reference_no']." has been rejected by ".$booking_details['disapprover_2'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi";
						sendESMS('+91'.$resultt['people_contact'], $m);
		            }*/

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

		private function rejectSpocBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkEmployee($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set status_user = '2' where id = '$booking_id'");
				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r` 
						on b.rate_id = r.id left join taxi_types `tt`
						on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['trip'] = 'Local Package';	
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}

					if($resultb['tour_type'] == '0')
					{
						$booking_details['package'] = 'Radio';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['package'] = $resultb['package_name'];	
					}
					else
					{
						$booking_details['package'] = $resultb['days'] . " Days";
					}
					
					
					if($resultb['tour_type'] == '0')
					{
						$booking_details['car_type'] = 'Sedan';
					}
					else
					{
						$booking_details['car_type'] = $resultb['taxi_type_name'];	
					}

					//Generate spoc details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name 
						from user_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c=1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$e = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					$booking_details['booking_id'] = "TVTCS".$booking_id;

					//Communicate to spocs
					$mail_body = rejectionBySpocToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],"[TCS] Booking Rejected!!",$mail_body);

					//SMS to SPOC
		            $m = "Dear ".$booking_details['name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$booking_details['user_contact'], $m);


		            //Communicate to all employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$mail_body = rejectionBySpocToEmployee($booking_details, $i, $user_details, $employee_details);
						sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);
		            }

		            //SMS to employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$m = "Dear ".$resultt['people_name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by ".$booking_details['name'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
						sendESMS('+91'.$resultt['people_contact'], $m);
		            }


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

		private function taxivaxilogin()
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
					
						$sql = mysqli_query($this->db, "SELECT * from taxivaxi_admins where username = '$username' AND password = '$enc_pwd' LIMIT 1");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$user_id = $result['id'];
							
							if($result['logo']!=NULL && $result['logo'] != "")
							{
								$base_url = BASE_URL."images/users/";
								$img_url = $base_url.$result['logo'];
								$result['logo'] = $img_url;
							}
							else
								$result['logo'] = "";
							// If success everythig is good send header as "OK" and user details
							mysqli_query($this->db,"INSERT into taxivaxi_admins_access_tokens (taxivaxi_admin_id, access_token) VALUES ('$user_id', '$token')");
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
		
		private function taxivaxilogout()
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

		//Get All Bookings with Details 
		private function getAllTaxivaxiBookings()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from bookings order by status, pickup_datetime asc");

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

		private function acceptTaxivaxiBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth_taxivaxi = '1' where id = '$booking_id'");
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

		private function rejectTaxivaxiBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth_taxivaxi = '2' where id = '$booking_id'");
				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT 
						b.*, 
						r.package_name, tt.name `taxi_type_name`,
						a.contact_name `tcs_name`, a.contact_no `tcs_no`
						from bookings `b` 
						left join rates `r` on b.rate_id = r.id 
						left join taxi_types `tt`on b.taxi_type_id = tt.id 
						left join admins `a` on b.admin_id = a.id
						where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);

					//SMS to TCS
					$booking_details['tcs_name'] = $resultb['tcs_name'];
					$booking_details['tcs_no'] = $resultb['tcs_no'];
					
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['trip'] = 'Local Package';	
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}

					if($resultb['tour_type'] == '0')
					{
						$booking_details['package'] = 'Radio';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['package'] = $resultb['package_name'];	
					}
					else
					{
						$booking_details['package'] = $resultb['days'] . " Days";
					}
					
					
					if($resultb['tour_type'] == '0')
					{
						$booking_details['car_type'] = 'Sedan';
					}
					else
					{
						$booking_details['car_type'] = $resultb['taxi_type_name'];	
					}

					//Generate user details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name 
						from user_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c=1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$e = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					$booking_details['booking_id'] = "TVTCS".$booking_id;

		            //Communicate to spocs
					$mail_body = rejectionByTaxivaxiToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],"TCS Booking Rejected!!",$mail_body);
		            

		            //Communicate to all employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$mail_body = rejectionByTaxivaxiToEmployee($booking_details, $i, $user_details, $employee_details);
						sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);
		            }

		            //SMS to SPOC
		            $m = "Dear ".$booking_details['name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by TaxiVaxi due to unavailability of Cab.\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS('+91'.$booking_details['user_contact'], $m);

					//SMS to all Employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$m = "Dear ".$resultt['people_name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by TaxiVaxi due to unavailability of Cab.\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
						sendESMS('+91'.$resultt['people_contact'], $m);
		            }

		            //SMS to TCS
		            /*$m = "Dear ".$booking_details['tcs_name'].",\n\nBooking Id ".$booking_details['reference_no']." created by your employee has been rejected by TaxiVaxi due to unavailability of Cab.\n\nPlease call at 9990045853 for any query.\n\nRgrds,\nTaxiVaxi";
					sendESMS('+91'.$booking_details['tcs_no'], $m);*/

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

		private function taximodelsByBookingId()
		{
			$booking_id = $this->_request['booking_id'];
			
			try
			{
				$sqlt = mysqli_query($this->db, "select taxi_type_id,admin_id from bookings where id='$booking_id'");
				$rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
				$taxi_type_id = $rltt['taxi_type_id'];
				$admin_id = $rltt['admin_id'];

				if($taxi_type_id)
				{
					$sql = mysqli_query($this->db, "SELECT * from taxi_models where admin_id='$admin_id' and taxi_type_id = '$taxi_type_id'");
					if(mysqli_num_rows($sql) > 0)
					{
						$result = array();
						while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
						{

							array_push($result, $rlt);
							// $result[] = $rlt;
						}
						$result = array('access_token' => $token_id,'Taxis'=>$result);
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					} 
					else
					{
						$response = array('success' => "0", 'error' => 'No Result Found1-'.$taxi_type_id."--".$admin_id);
						$this->response($this->json($response),200);
					}
				}
				else
				{
					$sql = mysqli_query($this->db, "select * from taxi_models where admin_id='$admin_id'");
					if(mysqli_num_rows($sql) > 0)
					{
						$result = array();
						while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
						{

							array_push($result, $rlt);
							// $result[] = $rlt;
						}
						$result = array('access_token' => $token_id,'Taxis'=>$result);
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					} 
					else
					{
						$response = array('success' => "0", 'error' => 'No Result Found2');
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

		private function assignTaxivaxiBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkTaxivaxiAdmin($token_id);

			$booking_id = $this->_request['booking_id'];
			$driver_name = $this->_request['driver_name'];
			$driver_contact = $this->_request['driver_contact'];
			$operator_name = $this->_request['operator_name'];
			$taxi_model_id = $this->_request['taxi_model_id'];
			$taxi_reg_no = $this->_request['taxi_reg_no'];

			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set driver_name = '$driver_name',
				driver_contact='$driver_contact', operator_name = '$operator_name',
				taxi_model_id = '$taxi_model_id', taxi_reg_no = '$taxi_reg_no', is_assign = 1,
				status_auth_taxivaxi = 3, status = 'Assigned' 
				where id = '$booking_id'");

				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT 
						b.*, 
						r.package_name, 
						tm.name `taxi_model_name`,
						a.contact_name `tcs_name`, a.contact_no `tcs_no` 
						from bookings `b` 
						left join rates `r` on b.rate_id = r.id 
						left join taxi_models `tm`on b.taxi_model_id = tm.id 
						left join admins `a` on b.admin_id = a.id
						where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
						
					//For sms to tcs
					$booking_details['tcs_name'] = $resultb['tcs_name'];
					$booking_details['tcs_no'] = $resultb['tcs_no'];
					
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];

					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['trip'] = 'Local Package';	
					}
					else
					{
						$booking_details['trip'] = 'Outstation';
					}


					if($resultb['tour_type'] == '0')
					{
						$booking_details['package'] = 'Radio';
					}
					elseif($resultb['tour_type'] == '1')
					{
						$booking_details['package'] = $resultb['package_name'];	
					}
					else
					{
						$booking_details['package'] = $resultb['days'] . " Days";
					}
					

					if($resultb['tour_type'] == '0')
					{
						$booking_details['car_type'] = 'Sedan';
					}
					else
					{
						$booking_details['car_type'] = $resultb['taxi_type_name'];	
					}
					
					
						$booking_details['taxi_model_name'] = $resultb['taxi_model_name'];
						$booking_details['taxi_reg_no'] = $resultb['taxi_reg_no'];
						$booking_details['driver_name'] = $resultb['driver_name'];
						$booking_details['driver_contact'] = $resultb['driver_contact'];
					

					//Generate spoc details for email
					$sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name 
						from user_bookings `b` 
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
					$c=1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$booking_details['name'] = $resultt['user_name'];
						$booking_details['email'] = $resultt['email'];
						$booking_details['user_cid'] = $resultt['user_cid'];
						$booking_details['user_contact'] = $resultt['user_contact'];
						$booking_details['corporate_name'] = $resultt['corporate_name'];
					}
					$user_details = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$e = $booking_details['email'];
						$user_details .= $user_details.'Spoc Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Company Name          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					//Generate employee details for email
					$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					$employee_details = '';
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}

					$booking_details['booking_id'] = "TVTCS".$booking_id;

		            //Communicate to all spocs
					$mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],"TCS Booking Assigned Successfully!!",$mail_body);
		            

		            //Communicate to all employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);
						sendEmail($resultt['people_email'],"TCS Booking Assigned Successfully!!",$mail_body);
		            }

		            //SMS to TCS Admin
		            /*$m = "Dear ".$booking_details['tcs_name'].",\n\nFor booking with id ".$booking_details['reference_no']." from your employee.\nDriver: ".$booking_details['driver_name']." (".$booking_details['driver_contact'].")\nTaxi: ".$booking_details['taxi_model_name']." (".$booking_details['taxi_reg_no'].")\n\nPlease call at +919990045853 for any query.\n\nRgrds,\nTaxiVaxi";
					sendESMS('+91'.$booking_details['tcs_no'], $m);*/

					//SMS to SPOC
		            $m = "Dear ".$booking_details['name'].",\n\nFor your booking with id ".$booking_details['booking_id'].".\nDriver: ".$booking_details['driver_name']." (".$booking_details['driver_contact'].")\nTaxi: ".$booking_details['taxi_model_name']." (".$booking_details['taxi_reg_no'].")\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
					sendESMS('+91'.$booking_details['user_contact'], $m);

					//SMS to all Employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$m = "Dear ".$resultt['people_name'].",\n\nFor your booking with id ".$booking_details['booking_id'].".\nDriver: ".$booking_details['driver_name']." (".$booking_details['driver_contact'].")\nTaxi: ".$booking_details['taxi_model_name']." (".$booking_details['taxi_reg_no'].")\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
						sendESMS('+91'.$resultt['people_contact'], $m);
		            }

					$result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully');					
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

		
		private function viewBookingTaxivaxi()
		{
			$token_id = $this->_request['access_token'];	
			// $auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.*, 
					r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
					tm.name `taxi_model_name_o`,
					u.user_name, u.email `user_email`, u.user_contact,
					i.total 
					from bookings `b` 
					left join rates `r` on b.rate_id = r.id  
					left join taxi_models `tm` on b.taxi_model_id = tm.id
					left join user_bookings `ub` on ub.booking_id = b.id
					left join users `u` on ub.user_id = u.id
					left join invoice `i` on b.invoice_id = i.id
					where  b.id = '$booking_id'");
				

				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result2 = array();
					$sql2 = mysqli_query($this->db, "SELECT 
							p.people_name, p.people_email, p.people_cid, p.people_contact
							from people `p`
							left join people_bookings `pb` on pb.people_id = p.id 
							where pb.booking_id = '$booking_id'");
					while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) 
					{
						array_push($result2, $rlt2);
					}
					$result['People'] = $result2;
					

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

		private function addInvoiceRadio()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkTaxivaxiAdmin($token_id);

			$booking_id = $this->_request['booking_id'];
            $tour_type = $this->_request['tour_type'];
            $taxi_model_name = $this->_request['taxi_model_name'];

            $hours_done = floatval($this->_request['hours_done']);
            $allowed_hrs = floatval($this->_request['allowed_hrs']);
            $extra_hours = floatval($this->_request['extra_hours']);
            $hour_rate = floatval($this->_request['hour_rate']);

            $extra_hours_charge = floatval($this->_request['extra_hours_charge']);
            $kms_done = floatval($this->_request['kms_done']);
            $allowed_kms = floatval($this->_request['allowed_kms']);

            $extra_kms = floatval($this->_request['extra_kms']);
            $km_rate = floatval($this->_request['km_rate']);
            $extra_kms_charge = floatval($this->_request['extra_kms_charge']);

            $base_rate = floatval($this->_request['base_rate']);
            $total_ex_tax = floatval($this->_request['total_ex_tax']);
            $tax_rate = floatval($this->_request['tax_rate']);
            $tax = floatval($this->_request['tax']);
            $total = floatval($this->_request['total']);
			try
			{
				$sql = mysqli_query($this->db,"SELECT id from invoice where booking_id = '$booking_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'Invoice for this booking already exist');
					$this->response($this->json($response),200);
				}
				mysqli_query($this->db,"INSERT into invoice (booking_id,tour_type,taxi_model_name,
					hours_done,allowed_hrs,extra_hours,hour_rate,
					extra_hours_charge,kms_done,allowed_kms,
					extra_kms,km_rate,extra_kms_charge,
					base_rate,total_ex_tax,tax_rate,tax,total) 
					VALUES ('$booking_id','$tour_type','$taxi_model_name',
						'$hours_done','$allowed_hrs','$extra_hours','$hour_rate',
						'$extra_hours_charge','$kms_done','$allowed_kms',
						'$extra_kms','$km_rate','$extra_kms_charge',
						'$base_rate','$total_ex_tax','$tax_rate','$tax','$total')");
				$invoice_id = mysqli_insert_id($this->db);			

				if($invoice_id)
				{
					$query = mysqli_query($this->db,"UPDATE bookings SET is_invoice=true, invoice_id='$invoice_id' WHERE id = '$booking_id'");

					$result = array('rate_id' => $invoice_id, 'message' => 'Invoice Generated Successfully');
					
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		private function addInvoiceOutstation()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$admin_id = $this->checkTaxivaxiAdmin($token_id);

			$booking_id = $this->_request['booking_id'];
            $tour_type = $this->_request['tour_type'];
            $rate_id = $this->_request['rate_id'];
            $rate_name = $this->_request['rate_name'];
            $taxi_model_id = $this->_request['taxi_model_id'];
            $taxi_model_name = $this->_request['taxi_model_name'];
            $pickup_date = $this->_request['pickup_date'];
            $pickup_time = $this->_request['pickup_time'];
            $drop_date = $this->_request['drop_date'];
            $drop_time = $this->_request['drop_time'];

            $hours_done = floatval($this->_request['hours_done']);
            $allowed_hrs = floatval($this->_request['allowed_hrs']);
            $extra_hours = floatval($this->_request['extra_hours']);
            $hour_rate = floatval($this->_request['hour_rate']);

            $extra_hours_charge = floatval($this->_request['extra_hours_charge']);
            $start_km = floatval($this->_request['start_km']);
            $end_km = floatval($this->_request['end_km']);
            $kms_done = floatval($this->_request['kms_done']);
            $allowed_kms = floatval($this->_request['allowed_kms']);

            $extra_kms = floatval($this->_request['extra_kms']);
            $km_rate = floatval($this->_request['km_rate']);
            $extra_kms_charge = floatval($this->_request['extra_kms_charge']);

            $parking = floatval($this->_request['parking']);
            $driver = floatval($this->_request['driver']);
            $base_rate = floatval($this->_request['base_rate']);
            $total_ex_tax = floatval($this->_request['total_ex_tax']);
            $tax_rate = floatval($this->_request['tax_rate']);
            $tax = floatval($this->_request['tax']);
            $total = floatval($this->_request['total']);
			try
			{
				$sql = mysqli_query($this->db,"SELECT id from invoice where booking_id = '$booking_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "0", 'error' => 'Invoice for this booking already exist');
					$this->response($this->json($response),200);
				}
				mysqli_query($this->db,"INSERT into invoice (booking_id,tour_type,rate_id,taxi_model_id,pickup_date,pickup_time,
					drop_date,drop_time,hours_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,
					start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,
					parking,driver,base_rate,total_ex_tax,tax_rate,tax,total,
					rate_name,taxi_model_name) 
					VALUES ('$booking_id','$tour_type','$rate_id','$taxi_model_id','$pickup_date','$pickup_time',
						'$drop_date','$drop_time','$hours_done','$allowed_hrs','$extra_hours','$hour_rate','$extra_hours_charge',
						'$start_km','$end_km','$kms_done','$allowed_kms','$extra_kms','$km_rate','$extra_kms_charge',
						'$parking','$driver','$base_rate','$total_ex_tax','$tax_rate','$tax','$total',
						'$rate_name', '$taxi_model_name')");
				$invoice_id = mysqli_insert_id($this->db);			

				if($invoice_id)
				{
					$query = mysqli_query($this->db,"UPDATE bookings SET is_invoice=true, invoice_id='$invoice_id' WHERE id = '$booking_id'");

					$result = array('rate_id' => $invoice_id, 'message' => 'Invoice Generated Successfully');
					
					$success = array('success' => "1", "error" => "","response"=>$result);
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

		private function viewInvoice()
		{
			$token_id = $this->_request['access_token'];	
			// $admin_id = $this->checkAdmin($token_id);
			$invoice_id = $this->_request['booking_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT i.*, b.reference_no, b.duty_slip 
				 from invoice `i` left join bookings `b` on i.booking_id=b.id where i.id = '$invoice_id'");

				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'Invoice'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => $booking_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		//-----------------------------------------Utility-----------------------------------//

		//For further uses
		private function viewBooking()
		{
			$token_id = $this->_request['access_token'];	
			// $auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.*,
					u.user_name, u.email `employee_email` 
					from bookings `b` 
					left join user_bookings `ub` on ub.booking_id = b.id
					left join users `u` on ub.user_id = u.id
					where  b.id = '$booking_id'");


				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					if(is_null($result['rate_id']))
					{
						$result['rate_name'] = '';
						$result['kms'] = '';
						$result['hours'] = '';
						$result['km_rate'] = '';
						$result['hour_rate'] = '';
						$result['base_rate'] = '';
						$result['night_rate'] = '';
					}
					else
					{
						$sql2 = mysqli_query($this->db, "SELECT r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate
							from booking `b`
							left join rates `r` on b.rate_id = r.id 
							where  b.id = '$booking_id'");

						$result2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
						$result['rate_name'] = $result2['rate_name'] ;
						$result['kms'] = $result2['kms'] ;
						$result['hours'] = $result2['hours'] ;
						$result['km_rate'] = $result2['km_rate'] ;
						$result['hour_rate'] = $result2['hour_rate'] ;
						$result['base_rate'] = $result2['base_rate'] ;
						$result['night_rate'] = $result2['night_rate'] ;
					}

					if($result['taxi_model_id'] == 'NULL')
					{
						$result['taxi_model_name'] = '';
					}
					else
					{
						$sql3 = mysqli_query($this->db, "SELECT tm.name `taxi_model_name`
							from booking `b`
							left join taxi_models `tm` on b.taxi_model_id = tm.id 
							where  b.id = '$booking_id'");
						$result3 = mysqli_fetch_array($sql3,MYSQLI_ASSOC);
						$result['taxi_model_name'] = $result3['package_name'] ;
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

		private function getAllCities()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkEmployee($token_id);

			$admin_id = $this->_request['admin_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "select * from cities where admin_id='$admin_id'");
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

		private function getAllTaxiTypes()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkEmployee($token_id);

			$admin_id = $this->_request['admin_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "select * from taxi_types where admin_id='$admin_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{

						array_push($result, $rlt);
						// $result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'TaxiTypes'=>$result);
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

		private function getRateByCityAndTaxi()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkEmployee($token_id);

			$city_id = $this->_request['city_id'];
			$taxi_type_id = $this->_request['taxi_type_id'];
			$admin_id = $this->_request['admin_id'];
			$tour_type = $this->_request['tour_type'];
			
			try
			{
				$sql = mysqli_query($this->db, "select * from rates  where city_id='$city_id' and taxi_type_id='$taxi_type_id' and admin_id='$admin_id' and tour_type = '$tour_type'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Pkages'=>$result);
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
				$res = mysqli_fetch_array($sql,MYSQLI_ASSOC);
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
				$sql = mysqli_query($this->db, "select admin_id from admins_access_tokens where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$admin = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$admin_id = $admin['admin_id'];
					return $admin_id;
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
					$user = mysqli_fetch_array($sql,MYSQLI_ASSOC);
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
					$user = mysqli_fetch_array($sql,MYSQLI_ASSOC);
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
					$user = mysqli_fetch_array($sql,MYSQLI_ASSOC);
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