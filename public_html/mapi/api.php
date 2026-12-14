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

	define("TAXIVAXI_NUMBER", "9990045853");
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

			//-------------------------------PROFILING------------------------------//
			
		public function date_compare($a, $b)
		{
		    $t1 = strtotime($a['p_date_for_sort']);
		    $t2 = strtotime($b['p_date_for_sort']);
		    return $t1 - $t2;
		}    

		private function authlogin()
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			$username = $this->_request['username'];		
			$password = $this->_request['password'];
			$auth_type = $this->_request['auth_type'];
			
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
						if($auth_type == '1' || $auth_type == 'Approver 1')
							$sql = mysqli_query($this->db, "SELECT sa.*, sg.budget from subgroup_authenticater `sa` left join subgroups `sg` on sa.subgroup_id = sg.id where sa.email = '$username' AND sa.password = '$enc_pwd' LIMIT 1");
						elseif ($auth_type == '2' || $auth_type == 'Approver 2') 
							$sql = mysqli_query($this->db, "SELECT ga.*, g.budget from group_authenticater `ga` left join groups `g` on ga.group_id = g.id where ga.email = '$username' AND ga.password = '$enc_pwd' LIMIT 1");	
						else
						{
							$response = array('success' => "0", 'error' => "Invalid Auth Type");
							$this->response($this->json($response),200);
						}				
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$user_id = $result['id'];
							
							// If success everythig is good send header as "OK" and user details
							if($auth_type == '1' || $auth_type == 'Approver 1')
								mysqli_query($this->db,"INSERT into subgroup_authenticater_acess_tokens (subgroup_authenticater_id, access_token) VALUES ('$user_id', '$token')");
							elseif($auth_type == '2' || $auth_type == 'Approver 2')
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
		
		private function authlogout()
		{
			$token_id = $this->_request['access_token'];	
			$auth_type = $this->_request['auth_type'];

			$user_id = $this->checkAuth($token_id, $auth_type);
			
			try
			{
				$sql;
				if($auth_type == '1' || $auth_type == 'Approver 1')
				{
					mysqli_query($this->db, "DELETE from subgroup_authenticater_acess_tokens  where access_token = '$token_id'");
					$sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$user_id' LIMIT 1");
				}
				elseif($auth_type == '2' || $auth_type == 'Approver 2')
				{
					mysqli_query($this->db, "DELETE from group_authenticater_access_tokens where access_token = '$token_id'");
					$sql = mysqli_query($this->db, "select * from group_authenticater where id = '$user_id' LIMIT 1");
				}
				else
				{
					$response = array('success' => "0", "error" => "Invalid Auth Type");
					$this->response($this->json($response),200);	
				}

				if(mysqli_num_rows($sql) > 0)
				{
					$response = array('success' => "1", 'error' => "", "response" => "Logout Successful");
					$this->response($this->json($response),200);	
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}	
		}

		private function authChangePassword()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];
			$auth_type = $this->_request['auth_type'];
			$auth_id = $this->checkAuth($token_id, $auth_type);
			
			$current_password = $this->_request['current_password'];
			$new_password = $this->_request['new_password'];
			$confirm_new_password = $this->_request['confirm_new_password'];
			
			
			try
			{
				$sql;
				if($auth_type == '1' || $auth_type == 'Approver 1')
					$sql = mysqli_query($this->db, "select id from subgroup_authenticater where id = $auth_id and password = md5('$current_password')");
				elseif($auth_type == '2' || $auth_type == 'Approver 2')
					$sql = mysqli_query($this->db, "select id from group_authenticater where id = $auth_id and password = md5('$current_password')");
				else
				{
					$response = array('success' => "0", "error" => "Invalid Auth Type");
					$this->response($this->json($response),200);
				}
				
				//If password match
				if(mysqli_num_rows($sql) > 0)
				{
					if($new_password != $confirm_new_password)
					{
						$response = array('success' => "0", 'error' => 'New Password and Re-Password Does Not Match!!');
						$this->response($this->json($response),200);
					}
					try
					{
						$query;
						if($auth_type == '1' || $auth_type == 'Approver 1')
							$query = "UPDATE subgroup_authenticater set password = md5('$new_password') WHERE id = $auth_id";
						elseif($auth_type == '2' || $auth_type == 'Approver 2')
							$query = "UPDATE group_authenticater set password = md5('$new_password') WHERE id = $auth_id";
						mysqli_query($this->db, $query);
						$result = array('user_id' => $auth_id, 'message' => 'Password Changed Successfully');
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

		private function viewAuthProfile()
		{
			$token_id = $this->_request['access_token'];
			$auth_type = $this->_request['auth_type'];	
			$auth_id = $this->checkAuth($token_id, $auth_type);

			try
			{
				$sql;
				if($auth_type == '1' || $auth_type == 'Approver 1')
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
				}
				elseif($auth_type == '2' || $auth_type == 'Approver 2')
				{
					$sql = mysqli_query($this->db, "SELECT 
					ga.*,
					a.corporate_name,
					g.group_name
					from group_authenticater `ga`
					left join groups `g` on ga.group_id = g.id
					left join admins `a` on g.admin_id = a.id
					where ga.id = '$auth_id'");
				}
				else
				{
					$response = array('success' => "0", "error" => "Invalid Auth Type");
					$this->response($this->json($response),200);
				}

				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				}
				$result = array('access_token' => $token_id,'user'=>$result);
				$response = array('success' => "1", 'error' => "", "response" => $result);
				$this->response($this->json($response),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}			
		}

		//Get All Approvers Bookings with Details 
		private function getAllApproverBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_type = $this->_request['auth_type'];	
			$auth_id = $this->checkAuth($token_id, $auth_type);
			
			$status = $this->_request['status']; //new, approved, rejected
			
			switch($status)
			{
				case 'new':
				{
					if($auth_type == "1" || $auth_type == 'Approver 1')
					{
						$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.pickup_datetime asc";
						
						$bus_query  = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.date_of_journey asc";
					}
					else
					{
						$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.pickup_datetime asc";
						
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.date_of_journey asc";
					}
						
					
					break;
				}
				case 'approved':
				{
					if($auth_type == "1" || $auth_type == 'Approver 1')
					{
						$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.pickup_datetime desc";
						
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.date_of_journey desc";
					}
						
					else
					{
						$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.pickup_datetime desc";
						
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.date_of_journey desc";
					}
					break;
				}
				case 'rejected':
				{
					if($auth_type == "1" || $auth_type == 'Approver 1')
					{
						$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.pickup_datetime desc";
						
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.date_of_journey desc";
					}
						
					else
					{
						$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.pickup_datetime desc";
						
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.date_of_journey desc";
					}
						
					
					break;
				}
				default:
				{
					$response = array('success' => "0", 'error' => 'Invalid Status Parameter');
					$this->response($this->json($response),200);
				}
			}
			try
			{
				//echo $query; die;
				$sql = mysqli_query($this->db, $query);
				$result = array();
				if(mysqli_num_rows($sql) > 0)
				{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt2 = array();
						$rlt2['booking_id'] = $rlt['id'];
						$rlt2['reference_no'] = $rlt['reference_no'];
						switch($rlt['tour_type'])
						{
							case '0':
							{
								$rlt2['tour_type'] = 'Radio';
								$taxi_model_name = $rlt['taxi_model_name'];
								break;
							}
							case '1':
							{
								$rlt2['tour_type'] = 'Local';
								$taxi_model_id = $rlt['taxi_model_id'];
								$sql2 = mysqli_query($this->db, "select name from taxi_models where id = '$taxi_model_id'");
								if(mysqli_num_rows($sql2) > 0)
								{
									$taxi_model = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
									$taxi_model_name = $taxi_model['name'];
								}
								break;
							}
							case '2':
							{
								$rlt2['tour_type'] = 'Outstation';
								$taxi_model_id = $rlt['taxi_model_id'];
								$sql2 = mysqli_query($this->db, "select name from taxi_models where id = '$taxi_model_id'");
								if(mysqli_num_rows($sql2) > 0)
								{
									$taxi_model = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
									$taxi_model_name = $taxi_model['name'];
								}
								break;
							}
							default:
							{
								$rlt2['tour_type'] = 'Bus';
							}
						}
						$rlt2['pickup_location'] = $rlt['pickup_location'];
						
						$booking_date = $rlt['booking_date'];
						$timestamp = strtotime($booking_date);
						$nice_bdate = date('d M Y - h:i A',$timestamp);
						$rlt2['booking_date'] = $nice_bdate;
						
						$pickup_datetime = $rlt['pickup_datetime'];
						$timestamp = strtotime($pickup_datetime);
						$nice_pdate = date('d M Y - h:i A',$timestamp);
						$rlt2['pickup_datetime'] = $nice_pdate;
						$rlt2['p_date_for_sort'] = $pickup_datetime;
						
						if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
							$rlt2['status'] = "Pending";
						elseif($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
							$rlt2['status'] = "Approved";
							
						elseif($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2')
							$rlt2['status'] = "Rejected";
							
						if($rlt2['status'] == "Rejected")
							$rlt2['cancel_reason'] = $rlt['cancel_reason'];
						else
							$rlt2['booking_reason'] = $rlt['reason_booking'];
						
						$rlt2['assessment_code'] = $rlt['ass_code'];
						
						$spoc_details = array();
						$spoc_details['spoc_name'] = $rlt['spoc_name'];
						$spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
						$spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
						$rlt2['spoc_details'] = $spoc_details;
						
						$driver_details = array();
						$driver_details['driver_name'] = $rlt['driver_name'];
						$driver_details['driver_contact'] = $rlt['driver_contact'];
						$taxi_details = array();
						$taxi_details['taxi_model_name'] = $taxi_model_name;
						$taxi_details['taxi_reg_no'] = $rlt['taxi_reg_no'];
						
						if($rlt['is_assign'] == "1")
						{
							$rlt2['is_assign'] = "1";
							$rlt2['driver_details'] = $driver_details;
							$rlt2['taxi_details'] = $taxi_details;
						}	
						$result[] = $rlt2;
					}
					
				} 

				$sql = mysqli_query($this->db, $bus_query);
				if(mysqli_num_rows($sql) > 0)
				{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt2 = array();
						$rlt2['booking_id'] = $rlt['id'];
						$rlt2['reference_no'] = $rlt['reference_no'];
						$rlt2['tour_type'] = 'Bus';
						$rlt2['pickup_location'] = $rlt['pickup_city'];
						
						$booking_date = $rlt['booking_datetime'];
						$timestamp = strtotime($booking_date);
						$nice_bdate = date('d M Y - h:i A',$timestamp);
						$rlt2['booking_date'] = $nice_bdate;
						
						$pickup_datetime = $rlt['date_of_journey'];
						$timestamp = strtotime($pickup_datetime);
						$nice_pdate = date('d M Y - h:i A',$timestamp);
						$rlt2['pickup_datetime'] = $nice_pdate;
						$rlt2['p_date_for_sort'] = $pickup_datetime;
						
						if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
							$rlt2['status'] = "Pending";
						elseif($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
							$rlt2['status'] = "Approved";
							
						elseif($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2')
							$rlt2['status'] = "Rejected";
							
						if($rlt2['status'] == "Rejected")
							$rlt2['cancel_reason'] = $rlt['cancel_reason'];
						else
							$rlt2['booking_reason'] = $rlt['reason_of_booking'];
						
						$rlt2['assessment_code'] = $rlt['assessment_code'];
						
						$spoc_details = array();
						$spoc_details['spoc_name'] = $rlt['spoc_name'];
						$spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
						$spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
						$rlt2['spoc_details'] = $spoc_details;
						
						
						
						if($rlt['is_assign'] == "1")
						{
							$rlt2['is_assign'] = "1";
							/*$rlt2['driver_details'] = $driver_details;
							$rlt2['taxi_details'] = $taxi_details;*/
						}	
						$result[] = $rlt2;
					}
					
					
				} 
				
				if(count($result) > 0)
				{
					/*$result1 = array();
					
					foreach ($result as $key => $row)
					{
					    $result1[$key] = $row['booking_id'];
					}
					array_multisort($result, SORT_DESC, $result1);*/
					usort($result, 'date_compare');
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'access_token' => $token_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function getAllApproverBusBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_type = $this->_request['auth_type'];	
			$auth_id = $this->checkAuth($token_id, $auth_type);
			
			$status = $this->_request['status']; //new, approved, rejected
			
			switch($status)
			{
				case 'new':
				{
					if($auth_type == "1" || $auth_type == 'Approver 1')
					{
						
						$bus_query  = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.date_of_journey asc";
					}
					else
					{
											
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.date_of_journey asc";
					}
						
					
					break;
				}
				case 'approved':
				{
					if($auth_type == "1" || $auth_type == 'Approver 1')
					{
						
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.date_of_journey desc";
					}
						
					else
					{
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.date_of_journey desc";
					}
					break;
				}
				case 'rejected':
				{
					if($auth_type == "1" || $auth_type == 'Approver 1')
					{
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.date_of_journey desc";
					}
						
					else
					{
						$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id 
						where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.date_of_journey desc";
					}
						
					
					break;
				}
				default:
				{
					$response = array('success' => "0", 'error' => 'Invalid Status Parameter');
					$this->response($this->json($response),200);
				}
			}

			$sql = mysqli_query($this->db, $bus_query);
			if(mysqli_num_rows($sql) > 0)
			{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt2 = array();
						$rlt2['booking_id'] = $rlt['id'];
						$rlt2['reference_no'] = $rlt['reference_no'];
						$rlt2['tour_type'] = 'Bus';
						$rlt2['pickup_location'] = $rlt['pickup_city'];
						$rlt2['pickup_city'] = $rlt['pickup_city'];
						$rlt2['drop_city'] = $rlt['drop_city'];
						
						$booking_date = $rlt['booking_datetime'];
						$timestamp = strtotime($booking_date);
						$nice_bdate = date('d M Y - h:i A',$timestamp);
						$rlt2['booking_date'] = $nice_bdate;
						
						$pickup_datetime = $rlt['date_of_journey'];
						$timestamp = strtotime($pickup_datetime);
						$nice_pdate = date('d M Y - h:i A',$timestamp);
						$rlt2['pickup_datetime'] = $nice_pdate;
						$rlt2['p_date_for_sort'] = $pickup_datetime;
						
						if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
							$rlt2['status'] = "Pending";
						elseif($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
							$rlt2['status'] = "Approved";
							
						elseif($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2')
							$rlt2['status'] = "Rejected";
							
						if($rlt2['status'] == "Rejected")
							$rlt2['cancel_reason'] = $rlt['cancel_reason'];
						else
							$rlt2['booking_reason'] = $rlt['reason_of_booking'];
						
						$rlt2['assessment_code'] = $rlt['assessment_code'];
						
						$spoc_details = array();
						$spoc_details['spoc_name'] = $rlt['spoc_name'];
						$spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
						$spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
						$rlt2['spoc_details'] = $spoc_details;
						
						
						
						if($rlt['is_assign'] == "1")
						{
							$rlt2['is_assign'] = "1";
							/*$rlt2['driver_details'] = $driver_details;
							$rlt2['taxi_details'] = $taxi_details;*/
						}	
						$result[] = $rlt2;
					}
					
					
				} 
			
			if(count($result) > 0)
			{
				//usort($result, 'date_compare');
				$result = array('access_token' => $token_id,'Bookings'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success' => "0", 'error' => 'No Result Found', 'access_token' => $token_id);
				$this->response($this->json($response),200);
			}
		}
			//------------------------------AUTHORIZATION--------------------------//

		public function checkAuth($token_id, $auth_type)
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
				$user_id;
				if($auth_type == '1' || $auth_type == 'Approver 1')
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
				elseif($auth_type == '2' || $auth_type == 'Approver 2')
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
				else
				{
					$response = array('success' => "0", "error" => "Invalid Auth Type");
					$this->response($this->json($response),200);
				}
			}
		}

			//-------------------------BOOKINGS_ACCEPT_REJECT----------------------//

		private function acceptAuthBooking()
		{
			$token_id = $this->_request['access_token'];
			$auth_type = $this->_request['auth_type'];	
			$auth_id = $this->checkAuth($token_id, $auth_type);

			$booking_id = $this->_request['booking_id'];
			if(!$booking_id)
			{
				$response = array('success' => "0", 'error' => 'Booking ID not passed');
				$this->response($this->json($response),200);
			}
			
			//Check Authorty of booking Id
			if($auth_type == '1' || $auth_type == 'Approver 1')
				$sql = mysqli_query($this->db,"SELECT id from bookings where subgroup_id in (SELECT id from subgroups where authenticater_id = '$auth_id') and (status_auth1 = 0 AND status_auth2 = 0)");
				
			if($auth_type == '2' || $auth_type == 'Approver 2')
				$sql = mysqli_query($this->db,"SELECT id from bookings where group_id in (SELECT id from groups where authenticater_id = '$auth_id') and (status_auth1 = 0 AND status_auth2 = 0)");
				
			if(!(mysqli_num_rows($sql) > 0))
			{
				$this->acceptAuthBusBooking($booking_id);
			}
			try
			{
				$sql = mysqli_query($this->db,"SELECT * from bookings where id = '$booking_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					if($auth_type == '1' || $auth_type == 'Approver 1')
						$query = mysqli_query($this->db,"UPDATE bookings set status_auth1 = '1', approved_date = now() where id = '$booking_id'");
					elseif($auth_type == '2' || $auth_type == 'Approver 2')
						$query = mysqli_query($this->db,"UPDATE bookings set status_auth2 = '1', approved_date = now() where id = '$booking_id'");
					if($query)
					{

						$sqlb = mysqli_query($this->db, "SELECT 
							b.*, 
							r.package_name, tt.name `taxi_type_name` 
							from bookings `b` left join rates `r` on b.rate_id = r.id 
							left join taxi_types `tt`on b.taxi_type_id = tt.id 
							where b.id = '$booking_id' ");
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

						//Email to spoc
						// $mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
						// sendEmail( $booking_details['email'],"[TCS] Booking Accepted By Approver",$mail_body);

						//SMS to Spoc
						$m = "Dear ".$booking_details['name'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted by "."Approver".".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
						sendESMS($booking_details['user_contact'], $m);					

						//SMS to Approver 1
						$m = "Dear ".$booking_details['approver_1'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
						sendESMS($resulta['contact_approver_1'], $m);					
						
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
				else
				{
					$this->acceptAuthBusBooking($booking_id);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function acceptAuthBusBooking($booking_id)
		{
			try
			{
				$query = mysqli_query($this->db,"UPDATE bus_bookings set status_auth1 = '1', auth_accept_time=now() where id = '$booking_id'");
				if($query)
				{

					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id where b.id = '$booking_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					}
					else
					{
						$response = array('success' => "0", 'error' => "Booking Not Added");
						$this->response($this->json($response),200);
					}
					
					$sql = mysqli_query($this->db,"select * from subgroup_authenticater where id = '$auth_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
						$booking_details['approver1_contact'] = $approver1['contact_no'];
						$booking_details['approver1_name'] = $approver1['name'];
						$booking_details['approver1_email'] = $approver1['email'];
						$booking_details['approver1_cid'] = $approver1['cid'];
					}
					
					$sql = mysqli_query($this->db,"select * from group_authenticater where id = (select authenticater_id from groups where id = ".$booking_details['group_id'].")");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
						$booking_details['approver2_contact'] = $approver2['contact_no'];
						$booking_details['approver2_name'] = $approver2['name'];
						$booking_details['approver2_email'] = $approver2['email'];
						$booking_details['approver2_cid'] = $approver2['cid'];
					}
					
					$booking_details['booking_id'] = $booking_details['reference_no'];
					$ref_no = $booking_details['reference_no'];

					$user_details = 'Spoc Employee Id          : '.$booking_details['user_cid'].'<br>Name          : '.$booking_details['user_name'].'<br>Company Name          : '.$booking_details['corporate_name'].'<br>Email          : '.$booking_details['email'].'<br><br>';
					
					$employee_details = 'Employee Id          : '.$booking_details['people_cid'].'<br>Name          : '.$booking_details['people_name'].'<br>Contact No          : '.$booking_details['people_contact'].'<br>Email          : '.$booking_details['people_email'].'<br><br>';
					
					//Email to spoc
					$mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details,'accepted');
					sendEmail( $booking_details['email'],"$ref_no - Booking Accepted By Approver",$mail_body);

					//SMS to Spoc
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Bus Booking is accepted by your approver.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);	
					
					//SMS to passenger
					$m = "Dear ".$booking_details['people_name'].",\n\nYour Bus Booking is accepted by your approver.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['people_contact'], $m);					

					//SMS to Approver 1
					$m = "Dear ".$booking_details['approver1_name'].",\n\nBus Booking is accepted.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['approver1_contact'], $m);	
					
					//sms to taxivaxi
					$m = "Bus Booking Approved.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
					sendESMS('9990045853', $m);

					//sms to neeraj
					$m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
					sendESMS('8860375872', $m);
					sendESMS('9881102875', $m);
					
					//sms to Ankit
					//sendESMS('9990045953', $m);				
					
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

		private function rejectAuthBooking()
		{
			$token_id = $this->_request['access_token'];
			$auth_type = $this->_request['auth_type'];
			$auth_id = $this->checkAuth($token_id, $auth_type);

			$booking_id = $this->_request['booking_id'];
			if(!$booking_id)
			{
				$response = array('success' => "0", 'error' => 'Booking ID not passed');
				$this->response($this->json($response),200);
			}
			if($this->_request['reason_cancel']){
				$reason = $this->_request['reason_cancel'];	
			}
			else
			{
				$reason = '';
			}
			
			//Check Authorty of booking Id
			if($auth_type == '1' || $auth_type == 'Approver 1')
				$sql = mysqli_query($this->db,"SELECT id from bookings where subgroup_id in (SELECT id from subgroups where authenticater_id = '$auth_id') and (status_auth1 = 0 AND status_auth2 = 0)");
				
			if($auth_type == '2' || $auth_type == 'Approver 2')
				$sql = mysqli_query($this->db,"SELECT id from bookings where group_id in (SELECT id from groups where authenticater_id = '$auth_id') and (status_auth1 = 0 AND status_auth2 = 0)");
				
			if(!(mysqli_num_rows($sql) > 0))
			{
				$this->rejectAuthBusBooking($booking_id);
			}

			try
			{
				$query;
				if($auth_type == '1' || $auth_type == 'Approver 1')
					$query = mysqli_query($this->db,"UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason' where id = '$booking_id'");
				else
					$query = mysqli_query($this->db,"UPDATE bookings set status_auth2 = '2', cancel_reason = '$reason' where id = '$booking_id'");
				if($query)
				{

					$sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r` 
						on b.rate_id = r.id left join taxi_types `tt`
						on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					
					//Generete common varialble for email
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
					$sqla;
					if($auth_type == '1' || $auth_type == 'Approver 1')
					{
						$sqla = mysqli_query($this->db, "SELECT 
							name `disapprover_1`, contact_no `contact_disapprover_1` 
							from subgroup_authenticater 
							where id = '$auth_id' ");
					}
					elseif($auth_type == '2' || $auth_type == 'Approver 2')
					{
						$sqla = mysqli_query($this->db, "SELECT 
							name `disapprover_2` 
							from group_authenticater 
							where id = '$auth_id' ");
					}

					$resulta = mysqli_fetch_array($sqla,MYSQLI_ASSOC);

					$booking_details['disapprover_1'] = $resulta['disapprover_1'];
					$booking_details['disapprover_2'] = $resulta['disapprover_2'];

					$booking_details['booking_id'] = "TVTCS".$booking_id;

		            //Communicate to spocs
					// $mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);
					// sendEmail($booking_details['email'],"[TCS] Booking Rejected!!",$mail_body);

					//SMS to SPOC
		            $m = "Dear ".$booking_details['name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by ".$booking_details['disapprover_1'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);

					//SMS to approver 1
		            $m = "Dear ".$booking_details['disapprover_1'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by ".$booking_details['disapprover_1'].".\n\nRgrds,\nTaxiVaxi.";
					sendESMS($resulta['contact_disapprover_1'], $m);
		            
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

		private function rejectAuthBusBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthone($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = $this->_request['reason_cancel'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
				if($query)
				{

					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id where b.id = '$booking_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					}
					else
					{
						$response = array('success' => "0", 'error' => "Booking Not Added");
						$this->response($this->json($response),200);
					}
					
					$sql = mysqli_query($this->db,"select * from subgroup_authenticater where id = '$auth_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
						$booking_details['approver1_contact'] = $approver1['contact_no'];
						$booking_details['approver1_name'] = $approver1['name'];
						$booking_details['approver1_email'] = $approver1['email'];
						$booking_details['approver1_cid'] = $approver1['cid'];
					}
					
					$sql = mysqli_query($this->db,"select * from group_authenticater where id = (select authenticater_id from groups where id = ".$booking_details['group_id'].")");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
						$booking_details['approver2_contact'] = $approver2['contact_no'];
						$booking_details['approver2_name'] = $approver2['name'];
						$booking_details['approver2_email'] = $approver2['email'];
						$booking_details['approver2_cid'] = $approver2['cid'];
					}
					
					$booking_details['booking_id'] = $booking_details['reference_no'];
					$ref_no = $booking_details['reference_no'];

					$user_details = 'Spoc Employee Id          : '.$booking_details['user_cid'].'<br>Name          : '.$booking_details['user_name'].'<br>Company Name          : '.$booking_details['corporate_name'].'<br>Email          : '.$booking_details['email'].'<br><br>';
					
					$employee_details = 'Employee Id          : '.$booking_details['people_cid'].'<br>Name          : '.$booking_details['people_name'].'<br>Contact No          : '.$booking_details['people_contact'].'<br>Email          : '.$booking_details['people_email'].'<br><br>';
					
					//Email to spoc
					$mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details,'rejected');
					sendEmail( $booking_details['email'],"$ref_no - Booking Rejected By Approver",$mail_body);

					

					//SMS to Spoc
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Bus Booking is rejected by your approver.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);					

					//SMS to Approver 1
					$m = "Dear ".$booking_details['approver1_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['approver1_contact'], $m);	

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


		//Employee App
		
		private function employeeLogin()
		{
			
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			$people_email = $this->_request['email'];		
			
			$token = uniqid(mt_rand(), true);
			$token = md5(uniqid(mt_rand(), true));
			
			$validation_code = mt_rand(1000,9999);
		
			try
			{
				// Input validations
				if(!empty($people_email))
				{
					if(filter_var($people_email, FILTER_VALIDATE_EMAIL))
					{
						$sql = mysqli_query($this->db, "SELECT p.*,u.user_cid `spoc_empid`,u.user_name `spoc_name`,u.user_contact `spoc_contact`,u.email `spoc_email`,sg.subgroup_name `subgroup_name`, g.group_name `group_name`, a.corporate_name `company_name` from people `p` left join users `u` on p.user_id = u.id left join subgroups `sg` on p.subgroup_id = sg.id left join groups `g` on p.group_id = g.id left join admins `a` on p.admin_id = a.id where p.people_email = '$people_email' LIMIT 1");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$people_id = $rlt['id'];
							$rlt2['employee_id'] = $rlt['people_cid'];
							$rlt2['employee_name'] = $rlt['people_name'];
							$rlt2['employee_contact'] = $rlt['people_contact'];
							$rlt2['employee_email'] = $rlt['people_email'];
							$rlt2['subgroup_name'] = $rlt['subgroup_name'];
							$rlt2['group_name'] = $rlt['group_name'];
							$rlt2['company_name'] = $rlt['company_name'];
							$rlt2['validation_code'] = $validation_code;
							
							$spoc_details['spoc_empid'] = $rlt['spoc_empid'];
							$spoc_details['spoc_name'] = $rlt['spoc_name'];
							$spoc_details['spoc_contact'] = $rlt['spoc_contact'];
							$spoc_details['spoc_email'] = $rlt['spoc_email'];
							
							$rlt2['spoc_details'] = $spoc_details;
							
							/*$taxivaxi_numbers['04:00:00-11:59:59'] =  array("9881102875","9004850047");
							$taxivaxi_numbers['12:00:00-19:59:59'] =  array("8860375872","9004850047");
							$taxivaxi_numbers['20:00:00-03:59:59'] =  array("8860375872","9004850047");
							
							$rlt2['taxivaxi_numbers'] = $taxivaxi_numbers;*/
							
							//Insert Access Token
							mysqli_query($this->db,"INSERT INTO people_access_tokens (people_id,access_token) VALUES ('$people_id','$token')");
							
							if(mysqli_error($this->db))
							{
								$response = array('success' => "0", "error" => mysqli_error($this->db));
								$this->response($this->json($response),200);
							}
							
							$rlt2['taxivaxi_numbers'] = TAXIVAXI_NUMBER;
							//Mail to Employee
							$body = "Dear ".$rlt2['employee_name'].",<br><br>Welcome to TaxiVaxi Corporate!!!<br><br>To access your profile and bookings on TaxiVaxi Corporate app, you need to verify your email first.<br>Your Email Verification Code is: <strong>$validation_code</strong><br><br>Regards,<br>TaxiVaxi Team";
							sendEmail($people_email,"TaxiVaxi Corporate - Verify Your Email",$body);
							
							
							$result = array('access_token' => $token,'Employee'=>$rlt2);
							$success = array('success' => "1", "error" => "","response"=>$result);
							$this->response($this->json($success), 200);
						} 
						else
						{
							$response = array('success' => "0", 'error' => "Email Not Found");
							$this->response($this->json($response),200);
						}				
							
					}
					else
					{
						$response = array('success' => "0", "error" => "Invalid Email");
						$this->response($this->json($response),200);	
					}
				}
				else
				{
					$response = array('success' => "0", "error" => "Please Enter Email ID");
					$this->response($this->json($response),200);	
				}
			}
			catch(Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),406);
			}
			
			// If invalid inputs "Bad Request" status message and reason
			$response = array('success' => "0", "error" => "Please Enter Email ID");
			$this->response($this->json($response),200);	
		
		}
		
		public function getAllEmployeeBookings()
		{
			$token_id = $this->_request['access_token'];
			$people_id = $this->checkEmployee($token_id);
			
			$status = $this->_request['status']; //current, upcoming, completed
			
			switch($status)
			{
				case 'current':
				{
					$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join people_bookings `pb` on b.id = pb.booking_id
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where pb.people_id = '$people_id' and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and now() >= b.pickup_datetime and (b.is_assign = 1 AND b.status_auth_taxivaxi = 3) order by b.pickup_datetime asc";
						
					$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on ub.user_id = u.id 
					where b.people_id = '$people_id' and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime_taxivaxi and b.pickup_datetime_taxivaxi <= now() and (b.is_assign = 1 AND b.status_auth_taxivaxi = 3) order by b.pickup_datetime_taxivaxi asc";
					break;
				}
				case 'upcoming':
				{
					$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join people_bookings `pb` on b.id = pb.booking_id
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where pb.people_id = '$people_id' and now() < b.pickup_datetime and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_user = 1 order by b.pickup_datetime desc";
						
					$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on ub.user_id = u.id 
					where b.people_id = '$people_id' and now() < b.pickup_datetime_taxivaxi and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_spoc = 1 order by b.pickup_datetime_taxivaxi desc";
					break;
				}
				case 'completed':
				{
					$query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
						from bookings `b`
						left join people_bookings `pb` on b.id = pb.booking_id
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id 
						where pb.people_id = '$people_id' and (DATE_ADD(b.pickup_datetime, INTERVAL 12 HOUR) < now() OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_user = 2 OR b.status_auth_taxivaxi = 2) order by b.pickup_datetime desc";
						
					$bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on ub.user_id = u.id 
					where b.people_id = '$people_id' and (DATE_ADD(b.pickup_datetime_taxivaxi, INTERVAL 12 HOUR) < now() OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_spoc = 2 OR b.status_auth_taxivaxi = 2) order by b.pickup_datetime_taxivaxi desc";
					break;
				}
				default:
				{
					$response = array('success' => "0", 'error' => 'Invalid Status Parameter');
					$this->response($this->json($response),200);
				}
			}
			try
			{
				//echo $query; die;
				$sql = mysqli_query($this->db, $query);
				$result = array();
				if(mysqli_num_rows($sql) > 0)
				{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt2 = array();
						$rlt2['booking_id'] = $rlt['id'];
						$rlt2['reference_no'] = $rlt['reference_no'];
						switch($rlt['tour_type'])
						{
							case '0':
							{
								$rlt2['tour_type'] = 'Radio';
								$taxi_model_name = $rlt['taxi_model_name'];
								break;
							}
							case '1':
							{
								$rlt2['tour_type'] = 'Local';
								$taxi_model_id = $rlt['taxi_model_id'];
								$sql2 = mysqli_query($this->db, "select name from taxi_models where id = '$taxi_model_id'");
								if(mysqli_num_rows($sql2) > 0)
								{
									$taxi_model = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
									$taxi_model_name = $taxi_model['name'];
								}
								break;
							}
							case '2':
							{
								$rlt2['tour_type'] = 'Outstation';
								$taxi_model_id = $rlt['taxi_model_id'];
								$sql2 = mysqli_query($this->db, "select name from taxi_models where id = '$taxi_model_id'");
								if(mysqli_num_rows($sql2) > 0)
								{
									$taxi_model = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
									$taxi_model_name = $taxi_model['name'];
								}
								break;
							}
						}
						
						$rlt2['pickup_location'] = $rlt['pickup_location'];
						
						$booking_date = $rlt['booking_date'];
						$timestamp = strtotime($booking_date);
						$nice_bdate = date('d M Y - h:i A',$timestamp);
						$rlt2['booking_date'] = $nice_bdate;
						
						$pickup_datetime = $rlt['pickup_datetime'];
						$timestamp = strtotime($pickup_datetime);
						$nice_pdate = date('d M Y - h:i A',$timestamp);
						$rlt2['pickup_datetime'] = $nice_pdate;
						$rlt2['p_date_for_sort'] = $pickup_datetime;
						
						if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
							$rlt2['status'] = "Pending";
						elseif($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
							$rlt2['status'] = "Approved";	
						elseif($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2')
						{
							$rlt2['status'] = "Rejected";
							$rlt2['rejected_by'] = "Approver";
						}
						
						if($rlt['status_user'] == '2')
						{
							$rlt2['status'] = "Rejected";
							$rlt2['rejected_by'] = "SPOC";
						}
						if($rlt['status_auth_taxivaxi'] == '2')
						{
							$rlt2['status'] = "Rejected";
							$rlt2['rejected_by'] = "TaxiVaxi";
						}	
							
						if($rlt2['status'] == "Rejected")
							$rlt2['cancel_reason'] = $rlt['cancel_reason'];
							
						$rlt2['booking_reason'] = $rlt['reason_booking'];
						
						$rlt2['assessment_code'] = $rlt['ass_code'];
						
						$spoc_details = array();
						$spoc_details['spoc_name'] = $rlt['spoc_name'];
						$spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
						$spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
						$rlt2['spoc_details'] = $spoc_details;
						
						$driver_details = array();
						$driver_details['driver_name'] = $rlt['driver_name'];
						$driver_details['driver_contact'] = $rlt['driver_contact'];
						$taxi_details = array();
						$taxi_details['taxi_model_name'] = $taxi_model_name;
						$taxi_details['taxi_reg_no'] = $rlt['taxi_reg_no'];
						
						if($rlt['is_assign'] == "1")
						{
							$rlt2['is_assign'] = "1";
							$rlt2['driver_details'] = $driver_details;
							$rlt2['taxi_details'] = $taxi_details;
						}	
						$result[] = $rlt2;
					}
					
				} 

				$sql = mysqli_query($this->db, $bus_query);
				if(mysqli_num_rows($sql) > 0)
				{
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt2 = array();
						$rlt2['booking_id'] = $rlt['id'];
						$rlt2['reference_no'] = $rlt['reference_no'];
						$rlt2['tour_type'] = 'Bus';
						$rlt2['pickup_location'] = $rlt['pickup_city'];
						
						$booking_date = $rlt['booking_datetime'];
						$timestamp = strtotime($booking_date);
						$nice_bdate = date('d M Y - h:i A',$timestamp);
						$rlt2['booking_date'] = $nice_bdate;
						
						$pickup_datetime = $rlt['date_of_journey'];
						$timestamp = strtotime($pickup_datetime);
						$nice_pdate = date('d M Y - h:i A',$timestamp);
						$rlt2['pickup_datetime'] = $nice_pdate;
						$rlt2['p_date_for_sort'] = $pickup_datetime;
						
						if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
							$rlt2['status'] = "Pending";
						elseif($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
							$rlt2['status'] = "Approved";
							
						elseif($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2')
						{
							$rlt2['status'] = "Rejected";
							$rlt2['rejected_by'] = "Approver";
						}
						
						if($rlt['status_spoc'] == '2')
						{
							$rlt2['status'] = "Rejected";
							$rlt2['rejected_by'] = "SPOC";
						}
						if($rlt['status_auth_taxivaxi'] == '2')
						{
							$rlt2['status'] = "Rejected";
							$rlt2['rejected_by'] = "TaxiVaxi";
						}	
							
						if($rlt2['status'] == "Rejected")
							$rlt2['cancel_reason'] = $rlt['cancel_reason'];
						
						$rlt2['booking_reason'] = $rlt['reason_of_booking'];
						
						$rlt2['assessment_code'] = $rlt['assessment_code'];
						
						$spoc_details = array();
						$spoc_details['spoc_name'] = $rlt['spoc_name'];
						$spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
						$spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
						$rlt2['spoc_details'] = $spoc_details;
						
						
						
						if($rlt['is_assign'] == "1")
						{
							$rlt2['is_assign'] = "1";
							/*$rlt2['driver_details'] = $driver_details;
							$rlt2['taxi_details'] = $taxi_details;*/
						}	
						$result[] = $rlt2;
					}
					
					
				} 
				
				if(count($result) > 0)
				{
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'access_token' => $token_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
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
		
		private function uploadDutyandExtraSlips()
		{
			// Request Parameters 
			$booking_id = $this->_request['booking_id'];
			$duty_slip_img_string = $this->_request['duty_slip_img_string'];
			$duty_slip_img_ext = $this->_request['duty_slip_img_ext'];
			$other1_img_string = $this->_request['other1_img_string'];
			$other1_img_ext = $this->_request['other1_img_ext'];
			$other2_img_string = $this->_request['other2_img_string'];
			$other2_img_ext = $this->_request['other2_img_ext'];
			$other3_img_string = $this->_request['other3_img_string'];
			$other3_img_ext = $this->_request['other3_img_ext'];
			$other4_img_string = $this->_request['other4_img_string'];
			$other4_img_ext = $this->_request['other4_img_ext'];
			
			$query = "select * from bookings where reference_no = '$booking_id'";
			$sql =	mysqli_query($this->db, $query);
			
			if(mysqli_num_rows($sql) > 0)
			{
				try
				{
					$duty_slip_img_name = $this->save_image($duty_slip_img_string,$duty_slip_img_ext,'duty_slips',$booking_id);
					$duty_slip_image_url = BASE_URL_IMG."images/duty_slips/".$duty_slip_img_name;
					$other1_img_name = $this->save_image($other1_img_string,$other1_img_ext,'others','other1-'.$booking_id);
					$other1_image_url = BASE_URL_IMG."images/others/".$other1_img_name;
					$other2_img_name = $this->save_image($other2_img_string,$other2_img_ext,'others','other2-'.$booking_id);
					$other2_image_url = BASE_URL_IMG."images/others/".$other2_img_name;
					$other3_img_name = $this->save_image($other3_img_string,$other3_img_ext,'others','other3-'.$booking_id);
					$other3_image_url = BASE_URL_IMG."images/others/".$other1_img_name;
					$other4_img_name = $this->save_image($other4_img_string,$other4_img_ext,'others','other4-'.$booking_id);
					$other4_image_url = BASE_URL_IMG."images/others/".$other2_img_name;
					$query = "update bookings set duty_slip = '$duty_slip_image_url',other1_slip = '$other1_image_url',other2_slip='$other2_image_url', other3_slip = '$other3_image_url',other4_slip='$other4_image_url' where reference_no = '$booking_id'";
					mysqli_query($this->db, $query);
					
					$result = array('booking_id' => $booking_id, 'duty_slip' => $duty_slip_image_url,'other1_slip' => $other1_image_url,'other2_slip' => $other2_image_url,'other3_slip' => $other3_image_url,'other4_slip' => $other4_image_url);
					$result = array('access_token' => $token_id,'booking'=>$result);
					$success = array('success' => "1", 'message' => "Slips added successfully", 'error' => "","response"=>$result);
					$this->response($this->json($success), 200);
				} 
				catch (Exception $e) 
				{
					$response = array('success' => "0", 'error' => $e->getMessage());
					$this->response($this->json($response),200);
				}
			}
			else
			{
				$response = array('success' => "0", 'error' => 'Booking ID does not exist');
				$this->response($this->json($response),200);
			}
			
		}

			//--------------------------------SPOC APP------------------------------//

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

                        $sql = mysqli_query($this->db, "SELECT u.*, a.corporate_name, a.has_auth_level, a.has_assessment_codes, "
                                . "a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, sg.subgroup_name, g.group_name, "
                                . "sga.name `rom_name`, sga.email `rom_email`, sga.contact_no `rom_contact_no`, "
                                . "ga.name `zom_name`, ga.email `zom_email`, ga.contact_no `zom_contact_no` "
                                . "FROM users `u` "
                                . "INNER JOIN admins `a` ON u.admin_id=a.id "
                                . "INNER JOIN groups `g` ON u.group_id = g.id "
                                . "INNER JOIN subgroups `sg` ON u.subgroup_id = sg.id "
                                . "INNER JOIN group_authenticater `ga` ON g.authenticater_id = ga.id "
                                . "INNER JOIN subgroup_authenticater `sga` ON sg.authenticater_id = sga.id "
                                . "WHERE u.username = '$username' AND u.password = '$enc_pwd'");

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
            $user_id = $this->checkSpoc($token_id);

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

    private function getAllSpocBookings()
    {
            $token_id = $this->_request['access_token'];	
            $employee_id = $this->checkSpoc($token_id);
            $type = $this->_request['type'];

            try
            {
                    $sql = mysqli_query($this->db, "SELECT 
                            b.*,
                            sg.subgroup_name
                            from user_bookings `ub` 
                            left join bookings `b` on ub.booking_id = b.id 
                            left join subgroups `sg` on b.subgroup_id = sg.id
                            where ub.user_id = '$employee_id' and b.is_invoice = 0
                            order by b.id desc");
                    $current_time = time();

                    if(mysqli_num_rows($sql) > 0)
                    {
                            $result = array();
                            while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
                            {
                                    $bk_time = strtotime($rlt['pickup_datetime']) + (2*60*60);

                                    $booking_id = $rlt['id'];
                                    $sql2 = mysqli_query($this->db, "SELECT * from people where id in (SELECT people_id from people_bookings where booking_id = '$booking_id')");
                                    $employee_details = array();
                                    if(mysqli_num_rows($sql2) > 0)
                                    {
                                            while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
                                            {
                                                    $employee_details[] = $rlt2;
                                            }
                                    }
                                    $rlt['People'] = $employee_details;


                                    if($type == '1') //Active Bookings
                                    {
                                            if($bk_time > $current_time && $rlt['status_user'] == '1')
                                                    array_push($result, $rlt);
                                    }
                                    elseif($type == '2') //Old Bookings
                                    {
                                            if($bk_time < $current_time)
                                                    array_push($result, $rlt);
                                    }
                                    elseif($type == '3') //Rejected Bookings
                                    {
                                            if($rlt['status_user'] == '2')
                                                    array_push($result, $rlt);
                                    }
                            }
                            if(count($result) > 0){
                                    $result = array('access_token' => $token_id,'Bookings'=>$result);
                                    $success = array('success' => "1", "error" => "","response"=> $result);
                                    $this->response($this->json($success), 200);
                            }
                            else{
                                    $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                                    $this->response($this->json($response),200);		
                            }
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

		private function viewBookingTaxivaxi()
		{
			$token_id = $this->_request['access_token'];	
			// $auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.*, 
					r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
					tm.name `taxi_model_name_o`, tt.name `taxi_type_name`,
					u.user_name, u.email `user_email`, u.user_contact,
					i.sub_total `total` 
					from bookings `b` 
					left join rates `r` on b.rate_id = r.id  
					left join taxi_models `tm` on b.taxi_model_id = tm.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					left join user_bookings `ub` on ub.booking_id = b.id
					left join users `u` on ub.user_id = u.id
					left join invoice `i` on b.invoice_id = i.id
					where  b.id = '$booking_id'");
				

				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					if($result['status_user'] == '2')
						$result['status'] = "Cancelled";
					elseif($result['status_user'] == '1'){
						if($result['status_auth1']  == '0' && $result['status_auth2'] == '0')
							$result['status'] = "Initiated";
						elseif($result['status_auth1']  == '2' || $result['status_auth2'] == '2'){
							$result['status'] = "Rejected";
							$result['rejected_by'] = "Approver";
						}
						elseif($result['status_auth1']  == '1' || $result['status_auth2'] == '1'){
							if($result['status_auth_taxivaxi'] == '0')
								$result['status'] = "Approved";
							elseif($result['status_auth_taxivaxi'] == '1')
								$result['status'] = "Accepted";
							elseif($result['status_auth_taxivaxi']  == '2'){
								$result['status'] = "Rejected";
								$result['rejected_by'] = "TaxiVaxi";
							}
							elseif($result['status_auth_taxivaxi'] == '3')
								$result['status'] = "Assigned";
						}
					}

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

		public function employeeBySpoc()
		{
			$token_id = $this->_request['access_token'];
			$spoc_id = $this->checkSpoc($token_id);
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' and is_active = 1 order by people_name");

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

		public function addBooking()
		{
			$token_id = $this->_request['access_token'];	
			//Spoc Id
			$employee_id = $this->checkSpoc($token_id);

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
			$a_contact = array();
			/*$a_cid = array();
			$a_name = array();
			$a_contact = array();
			$a_email = array();*/
			$i = 1;
			for($i; $i<=(int)$no_of_seats; $i++)
            {
            	array_push($a_id,$this->_request['employee_id_'.$i]);
                // array_push($a_cid,$this->_request['employee_cid_'.$i]);
                // array_push($a_name,$this->_request['employee_name_'.$i]);
                array_push($a_contact,$this->_request['employee_contact_'.$i]);
                // array_push($a_email,$this->_request['employee_email_'.$i]);
            }

            /*while($i<5)
            {
            	array_push($a_cid,'');
                array_push($a_name,'');
                array_push($a_contact,'');
                array_push($a_email,'');

                $i++;
            }*/
            
           
			if(!$reason_booking)
			{
				$response = array('success' => "0", 'error' => 'Please enter reason of booking');
				$this->response($this->json($response),200);
			}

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
			
			if(!$pickup_location)
            {
				$response = array('success' => "0", 'error' => 'Please enter pickup location');
				$this->response($this->json($response),200);
			}

			$timestamp = strtotime($pickup_datetime);
			$nice_pdate = date('D, d M Y h:i A',$timestamp);

			$booking_id;
			try
			{
				$sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level FROM admins WHERE id='$admin_id'");
				$rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
				$has_auth_level = $rlt_auth_check['has_auth_level'];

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
					$auth_accept_timing = date();	
				}
				//Add Booking
				if($tour_type == '0')
				{
					$query = "INSERT into bookings (tour_type,pickup_location,drop_location,
						booking_date,pickup_datetime,
						created, modified,
						admin_id,group_id, subgroup_id,
						ass_code, reason_booking, no_of_seats,
						status_auth1, status_auth2, approved_date) values ('$tour_type','$pickup_location', '$drop_location',
						now(),'$pickup_datetime',
						now(),now(),
						'$admin_id','$group_id', '$subgroup_id',
						'$ass_code', '$reason_booking', '$no_of_seats',
						'$auth_1_status', '$auth_2_status', now())";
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
					ass_code, reason_booking, no_of_seats,
					status_auth1, status_auth2, approved_date) values ('$tour_type','$city_id','$pickup_location',
					now(),'$pickup_datetime','$rate_id', '$taxi_type_id',
					now(),now(),
					'$admin_id','$group_id', '$subgroup_id',
					'$ass_code', '$reason_booking', '$no_of_seats',
					'$auth_1_status', '$auth_2_status', now())";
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
						ass_code, reason_booking, no_of_seats,
						status_auth1, status_auth2, approved_date) values ('$tour_type','$city_id','$pickup_location',
						now(),'$pickup_datetime','$rate_id','$taxi_type_id','$days',
						'$drop_city_name',now(),now(),
						'$admin_id','$group_id', '$subgroup_id',
						'$ass_code', '$reason_booking', '$no_of_seats',
						'$auth_1_status', '$auth_2_status', now())";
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
					$cq = mysqli_query($this->db, "SELECT corporate_code FROM admins WHERE id='$admin_id'");
					$cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);
					$corporate_code = $cqr['corporate_code'];

					$reference_no = "TV".$corporate_code.$booking_id;
					//Add Reference No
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

						//Update contact numbers
						for($i=0;$i<$no_of_seats;$i++)
						{
							$eid = $a_id[$i];
							$eid = $a_id[$i];
							$econtact = $a_contact[$i];
							$q = "UPDATE people set people_contact = '$econtact' where id = '$eid'";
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
					$company_name = '';
					for($i=1;$i<=1;$i++)
					{
						$e_id = $booking_details['user_cid'];
						$n = $booking_details['name'];
						$c = $booking_details['corporate_name'];
						$company_name = $c;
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
					$employee_details_array = array();
					$co = 0;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';

						$employee_details_array[$co]["passenger_id"] = $e_id;
						$employee_details_array[$co]["passenger_name"] = $n;
						$employee_details_array[$co]["passenger_contact"] = $c;
						$employee_details_array[$co]["passenger_email"] = $e;
						$co = $co + 1;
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
					
					//-----------------------------------------------------------------------------------------------------------------//
					$sql_email = mysqli_query($this->db, "SELECT 
						name, content from email_templates where name in('head', 'footer', 'passenger_details', 'booking_recieved_to_spoc', 'booking_recieved_to_employee', 'booking_recieved_to_approver')");
					while($result_email = mysqli_fetch_array($sql_email,MYSQLI_ASSOC))
					{	
						if($result_email["name"] == "head")
							$head_template = $result_email["content"];
						if($result_email["name"] == "footer")
							$footer_template = $result_email["content"];
						if($result_email["name"] == "passenger_details")
							$passenger_template = $result_email["content"];
						if($result_email["name"] == "booking_recieved_to_spoc")
							$body_template_spoc = $result_email["content"];
						if($result_email["name"] == "booking_recieved_to_employee")
							$body_template_employee = $result_email["content"];
						if($result_email["name"] == "booking_recieved_to_approver")
							$body_template_approver = $result_email["content"];
		            }

		            $booking_details['booking_id'] = $reference_no;

		            //Communicate to all employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
		            $i = 1;
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$mail_body = bookingDetailsToUser($booking_details, $i, $user_details, $employee_details);
						sendEmail($resultt['people_email'],"$reference_no - New Booking ".$company_name,$mail_body);
		            }

		            //Communication to Spoc
		            $mail_body = bookingDetailsToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],"$reference_no - New Booking ".$company_name,$mail_body);

		            //Communication to Approver 1
		            $mail_body = bookingDetailsToAuthone($booking_details, $i, $user_details, $employee_details);
					sendEmail($resulta['email_approve_1'],"$reference_no - New Booking ".$company_name,$mail_body);

					//Communication to Approver 2
		            $mail_body = bookingDetailsToAuthtwo($booking_details, $i, $user_details, $employee_details);
					sendEmail($resulta['email_approver_2'],"$reference_no - New Booking ".$company_name,$mail_body);
					//---------------------------------------------------------------------------------------------------//

					//sms to approver 1
					$m = "Dear ".$booking_details['approver_1'].",\n\nWe have got a booking with id ".$booking_details['booking_id']." from ".$booking_details['name'].".\nWe request you to take appropriate action on the same.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($resulta['contact_approver_1'], $m);

					//sms to spoc
					$m = "Dear ".$booking_details['name'].",\n\nBooking successfully registered with id ".$booking_details['booking_id'].".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);

					//sms to taxivaxi in case there is no approver
					if($has_auth_level == '0')
					{
						$m = "New Booking - ".$booking_details['booking_id'].".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\nTaxiVaxi";
						sendESMS('9990045853', $m); //Praveen

						//sms to neeraj
						//$m = "New Booking - ".$booking_details['booking_id'].".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\nTaxiVaxi";
						//sendESMS('8860375872', $m);
						
						//sms to Ankit
						sendESMS('9990045953', $m);
						sendESMS('9881102875', $m); //Vinod
					}
					

					//Communicate to all employees
		            /*$sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$m = "Dear ".$resultt['people_name'].",\n\nWe have got a booking with id ".$booking_details['booking_id']." from ".$booking_details['name']." for your travel.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
						sendESMS($resultt['people_contact'], $m);
		            }*/

					//Send Response
					$result = array('access_token' => $token_id, 'BookingId' => $reference_no, 'Message'=>'Booking Added Successfully ','BookingDetails' => $result);
					$success = array('success' => "1", "error" => "","response"=>$result, 'test' => $test);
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

		private function rejectSpocBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkSpoc($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bookings set status_user = '2', user_cancel_date=now() where id = '$booking_id'");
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

					$booking_details['booking_id'] = $booking_details['reference_no'];

					//Communicate to spocs
					$mail_body = rejectionBySpocToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],$booking_details['reference_no']." - Booking Rejected!!",$mail_body);

					//SMS to SPOC
		            $m = "Dear ".$booking_details['name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);


		            //Communicate to all employees
		            $sqlt = mysqli_query($this->db, "SELECT 
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{	
						$mail_body = rejectionBySpocToEmployee($booking_details, $i, $user_details, $employee_details);
						sendEmail($resultt['people_email'],$booking_details['reference_no']." - Booking Rejected!!",$mail_body);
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
						sendESMS($resultt['people_contact'], $m);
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


		private function getAllCities()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkSpoc($token_id);

			$sql3 = mysqli_query($this->db, "SELECT admin_id FROM users where id='$employee_id'");
			$result3 = mysqli_fetch_array($sql3,MYSQLI_ASSOC);
			$admin_id = $result3['admin_id'] ;
			
			try
			{
				$sql = mysqli_query($this->db, "select * from cities where id in (select city_id from rates where admin_id = '$admin_id') order by name");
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
			$employee_id = $this->checkSpoc($token_id);

			$admin_id = $this->_request['admin_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "select * from taxi_types");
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
			$employee_id = $this->checkSpoc($token_id);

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

		private function getAllCodes()
		{
			$token_id = $this->_request['access_token'];	
			//$employee_id = $this->checkEmployee($token_id);

			$admin_id = $this->_request['admin_id'];

			try
			{
				$sql = mysqli_query($this->db, "select id, assessment_code,code_desc from assessment_codes where admin_id='$admin_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt['code_desc'] = $this->clean($rlt['code_desc']);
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

		public function addBusBooking()
		{
			$token_id = $this->_request['access_token'];	
			//Spoc Id
			$employee_id = $this->checkSpoc($token_id);

			$admin_id = intval($this->_request['admin_id']);
			$group_id = intval($this->_request['group_id']);
			$subgroup_id = intval($this->_request['subgroup_id']);
			$tour_type = intval($this->_request['tour_type']);

			$ass_code = $this->_request['ass_code'];
			$reason_booking = $this->_request['reason_booking'];	

			$pickup_city = $this->_request['pickup_city'];
        	$drop_city = $this->_request['drop_city'];
        	$time_range = $this->_request['time_range'];
        	$age = $this->_request['age'];
        	$gender = $this->_request['gender'];
        	
        	$id_proof_type = $this->_request['id_proof_type'];
        	$id_proof_no = $this->_request['id_proof_no'];
        	
        	$pickup_datetime_from = explode("::", $time_range)[1];
        	$pickup_datetime_to = explode("::", $time_range)[0];
        	
        	//$date_of_journey = explode(" ",$pickup_datetime_from)[0];
        	$date_of_journey = $pickup_datetime_from;
        	
        	
        	
        	$bus_type_priority_1 = $this->_request['bus_type_priority_1'];
        	$bus_type_priority_2 = $this->_request['bus_type_priority_2'];
        	$bus_type_priority_3 = $this->_request['bus_type_priority_3'];
        	$boarding_point = $this->_request['boarding_point'];
        	$people_id = $this->_request['people_id'];
        	
        	if(strtotime($pickup_datetime_to) < strtotime($pickup_datetime_from))
        	{
				$response = array('success' => "0", 'error' => 'Please select proper date range. To Datetime cannot be less than From Datetime');
				$this->response($this->json($response),200);
			}

			$sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level FROM admins WHERE id='$admin_id'");
			$rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
			$has_auth_level = $rlt_auth_check['has_auth_level'];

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
				$auth_accept_timing = date();	
			}

        	$query = "INSERT into bus_bookings (admin_id, group_id, subgroup_id,
				people_id, user_id, pickup_city, drop_city, gender,
				time_range,date_of_journey,age, id_proof_type, id_proof_no, bus_type_priority_1, bus_type_priority_2, bus_type_priority_3,
				 boarding_point, no_of_seats,
				assessment_code, reason_of_booking, 
				booking_datetime, created, modified,
				status_auth1, status_auth2) values ('$admin_id', '$group_id', '$subgroup_id',
				'$people_id', '$employee_id', '$pickup_city', '$drop_city', '$gender',
				'$time_range','$date_of_journey','$age', '$id_proof_type','$id_proof_no', '$bus_type_priority_1', '$bus_type_priority_2', '$bus_type_priority_3','$boarding_point', 1,'$ass_code', '$reason_booking',now(), now(), now(),
				'$auth_1_status', '$auth_2_status')";
				
			if (!mysqli_query($this->db,$query))
			  {
			  // echo("Error description: " . mysqli_error($con));
			  	$response = array('success' => "0", 'error' => mysqli_error($this->db));
				$this->response($this->json($response),200);
			  }

			  $booking_id = mysqli_insert_id($this->db);

			  $cq = mysqli_query($this->db, "SELECT corporate_code, corporate_name FROM admins where id='$admin_id'");
			  $cqr = mysqli_fetch_array($cq,MYSQLI_ASSOC);
			  $corporate_code = $cqr['corporate_code'] ;
			  $corporate_name = $cqr['corporate_name'] ;

			  $reference_no = "TV".$corporate_code."BUS".$booking_id;
	            try{
	                $query = "UPDATE bus_bookings set
	                	reference_no = '$reference_no'
	                	where id = '$booking_id'";
					mysqli_query($this->db, $query);
				}
				catch(Exception $e)
				{
					$response = array('success' => "0", 'error' => $e->getMessage());
					$this->response($this->json($response),200);			
				}
				//$booking_details['booking_id'] = "TVTCS".$resulta['bk_id'];
				
			
				$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id where b.id = '$booking_id'");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				}
				else
				{
					$response = array('success' => "0", 'error' => "Booking Not Added");
					$this->response($this->json($response),200);
				}
				
				$sql = mysqli_query($this->db,"SELECT * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = ".$booking_details['subgroup_id'].")");
					
				if(mysqli_num_rows($sql) > 0)
				{
					$approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$booking_details['approver1_contact'] = $approver1['contact_no'];
					$booking_details['approver1_name'] = $approver1['name'];
					$booking_details['approver1_email'] = $approver1['email'];
					$booking_details['approver1_cid'] = $approver1['cid'];
				}
				
				$sql = mysqli_query($this->db,"SELECT * from group_authenticater where id = (select authenticater_id from groups where id = ".$booking_details['group_id'].")");
				
				if(mysqli_num_rows($sql) > 0)
				{
					$approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$booking_details['approver2_contact'] = $approver2['contact_no'];
					$booking_details['approver2_name'] = $approver2['name'];
					$booking_details['approver2_email'] = $approver2['email'];
					$booking_details['approver2_cid'] = $approver2['cid'];
				}
				
				$booking_details["corporate_name"] = $corporate_name;
				$booking_details['boarding_point'] = $boarding_point;
				$booking_details['booking_id'] = $booking_details['reference_no'];
				$ref_no = $booking_details['reference_no'];
				
				$user_details = $user_details.'Spoc Employee Id          : '.$booking_details['user_cid'].'<br>Name          : '.$booking_details['user_name'].'<br>Company Name          : '.$booking_details['corporate_name'].'<br>Email          : '.$booking_details['email'].'<br><br>';
				
				$employee_details = $employee_details.'Employee Id          : '.$booking_details['people_cid'].'<br>Name          : '.$booking_details['people_name'].'<br>Contact No          : '.$booking_details['people_contact'].'<br>Email          : '.$booking_details['people_email'].'<br><br>';

				$sql_email = mysqli_query($this->db, "SELECT 
					name, content from email_templates where name in('head', 'footer', 'passenger_details', 'booking_recieved_to_spoc_bus', 'booking_recieved_to_employee_bus', 'booking_recieved_to_approver_bus')");
				while($result_email = mysqli_fetch_array($sql_email,MYSQLI_ASSOC))
				{	
					if($result_email["name"] == "head")
						$head_template = $result_email["content"];
					if($result_email["name"] == "footer")
						$footer_template = $result_email["content"];
					if($result_email["name"] == "passenger_details")
						$passenger_template = $result_email["content"];
					if($result_email["name"] == "booking_recieved_to_spoc_bus")
						$body_template_spoc = $result_email["content"];
					if($result_email["name"] == "booking_recieved_to_employee_bus")
						$body_template_employee = $result_email["content"];
					if($result_email["name"] == "booking_recieved_to_approver_bus")
						$body_template_approver = $result_email["content"];
	            }
			
	          	//Communication to Spoc
	            $mail_body = busBookingCreated($booking_details, $user_details, $employee_details,'spoc');
					sendEmail($booking_details['email'],"New Booking - $ref_no",$mail_body);

	            //Communication to Approver 1
	            $mail_body = busBookingCreated($booking_details, $user_details, $employee_details,'approver1');
					sendEmail($booking_details['approver1_email'],"New Booking - $ref_no",$mail_body);

				//Communication to Approver 2
	            $mail_body = busBookingCreated($booking_details, $user_details, $employee_details,'approver2');
					sendEmail($booking_details['approver2_email'],"New Booking - $ref_no",$mail_body);

				//Communication to Employee
	            /*$mail_body = busBookingCreated($booking_details, $user_details, $employee_details,'approver2');
				sendEmail($booking_details['approver2_email'],"New Booking - $ref_no",$mail_body);*/
				/*$mail_body = BusEmail($booking_details, $head_template, $body_template_employee, $passenger_template, $footer_template,$booking_details['people_name']);
				sendEmail($booking_details['people_email'],"New Booking - $ref_no",$mail_body);*/


				//sms to approver 1
				$m = "Dear ".$booking_details['approver1_name'].",\n\nWe have got a bus booking with id ".$booking_details['reference_no']." from ".$booking_details['user_name'].".\nWe request you to take appropriate action on the same.\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
				sendESMS($booking_details['approver1_contact'], $m);

				//sms to spoc
				$m = "Dear ".$booking_details['user_name'].",\n\nYour Bus Booking is created and sent for approval.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
				sendESMS($booking_details['user_contact'], $m);
				
				//sms to employee
				$m = "Dear ".$booking_details['people_name'].",\n\nYour Bus Booking is created and sent for approval.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
				sendESMS($booking_details['people_contact'], $m);

				//sms to taxivaxi
				$m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
				sendESMS('9990045853', $m);

				if($has_auth_level != '1')
				{
					//sms to neeraj
					$m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
					sendESMS('8860375872', $m);
				}
				
				//sms to Vinod
				//sendESMS('9990045953', $m);

				$result = array('access_token' => $token_id, 'BookingId' => $reference_no, 'Message'=>'Booking Added Successfully');
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);

		}

		private function rejectSpocBusBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkSpoc($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE bus_bookings set status_spoc = 2, spoc_cancel_date=now() where id = '$booking_id'");
				if($query)
				{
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

		private function getAllSpocBusBookings()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkSpoc($token_id);
			$type = $this->_request['type'];

			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					bb.*,
					sg.subgroup_name
					from bus_bookings `bb`
					left join subgroups `sg` on sg.id = bb.subgroup_id
					where bb.user_id = $employee_id and bb.is_invoice = 0
					order by bb.id desc");
				$current_time = time();

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$bk_time = strtotime(explode("::",$rlt['time_range'])[0]) + (2*60*60);
						$booking_id = $rlt['id'];
						$sql2 = mysqli_query($this->db, "SELECT * from people where id in (SELECT people_id from bus_bookings where id = '$booking_id')");
						$employee_details = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$employee_details[] = $rlt2;
							}
						}
						$rlt['People'] = $employee_details;
						
						if($type == '1') //Active Bookings
						{
							if($bk_time > $current_time && $rlt['status_spoc'] == '1')
								array_push($result, $rlt);
						}
						elseif($type == '2') //Old Bookings
						{
							if($bk_time < $current_time)
								array_push($result, $rlt);
						}
						elseif($type == '3') //Rejected Bookings
						{
							if($rlt['status_spoc'] == '2')
								array_push($result, $rlt);
						}
					}

					if(count($result) > 0){
						$result = array('access_token' => $token_id,'Bookings'=>$result);
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					}
					else{
						$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
						$this->response($this->json($response),200);		
					}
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

		private function viewBusBookingTaxivaxi()
		{
			$token_id = $this->_request['access_token'];	
			// $auth_id = $this->checkTaxivaxiAdmin($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$sql = mysqli_query($this->db, "SELECT bb.*,
					u.user_name, u.email `user_email`, u.user_contact
					from bus_bookings `bb` 
					left join users `u` on bb.user_id = u.id
					where  bb.id = '$booking_id'");
				

				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					if($result['status_spoc'] == '2')
						$result['status'] = "Cancelled";
					elseif($result['status_spoc'] == '1'){
						if($result['status_auth1']  == '0' && $result['status_auth2'] == '0')
							$result['status'] = "Initiated";
						elseif($result['status_auth1']  == '2' || $result['status_auth2'] == '2'){
							$result['status'] = "Rejected";
							$result['rejected_by'] = "Approver";
						}
						elseif($result['status_auth1']  == '1' || $result['status_auth2'] == '1'){
							if($result['status_auth_taxivaxi'] == '0')
								$result['status'] = "Approved";
							elseif($result['status_auth_taxivaxi'] == '1')
								$result['status'] = "Accepted";
							elseif($result['status_auth_taxivaxi']  == '2'){
								$result['status'] = "Rejected";
								$result['rejected_by'] = "TaxiVaxi";
							}
							elseif($result['status_auth_taxivaxi'] == '3')
								$result['status'] = "Assigned";
						}
					}

					$result2 = array();
					$sql2 = mysqli_query($this->db, "SELECT 
							p.people_name, p.people_email, p.people_cid, p.people_contact
							from people `p`
							left join bus_bookings `bb` on bb.people_id = p.id 
							where bb.id = '$booking_id'");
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

		public function sendTestSMS()
		{
			$m = "Dear Vinod Kumar,\n\nBooking successfully registered with id TVNIKON6593.\n\nPickup from New Delhi on 2016-7-22 , 16:50:00.\nTrip Type: 2 Days.\nTaxi Type: Sedan.\n\nPlease call at 7891022360 for any query.\n\nRgrds,\nTaxiVaxi.";
			$http_result = sendESMS("9881102875",$m);
			print "Response = ".print_r($http_result);
		}
			//--------------------------------UTILITY------------------------------//
		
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

		private function clean($string) 
		{
		   $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
		   $string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

		   return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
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