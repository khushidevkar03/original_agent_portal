<?php
    ini_set('memory_limit', '-1');
    header("Access-Control-Allow-Origin: *");
    error_reporting(E_ERROR | E_PARSE);
    //require_once('../tcpdf/tcpdf.php');
    include "../common.php";
    include "../mail_templates.php";
    include "../hotels/mail_templates.php";
    require_once("../db.php");
    include "../GCM.php";
	require_once("../Rest.inc.php");
// 	require_once('../phpMailer/class.phpmailer.php');

	require_once '../../../config/application.config.php';
	
	define("TAXIVAXI_NUMBER", "9560073077, 8130374111, 9990045953");  //Vinod Singh, Ankit
	define("TAXIVAXI_RADIO_NUMBER", "9654649395, 8788490327");  //Nikhil, Jana
	define("TAXIVAXI_LOC_OT_NUMBER", "9560073077, 8130374111, 9990045953");  //Vinod Singh, Ankit
	define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 9649874123");  //Jana, Rekha
	define("TAXIVAXI_HOTEL_NUMBER", "8826241886, 7290030233");  //Anjasha, Pramod
	define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
	define("TAXIVAXI_TAXI_EMAILS", "vinod.singh@taxivaxi.in,ankitg@taxivaxi.com");
	define("TAXIVAXI_BUS_TRAIN_EMAILS","jana.shinde@taxivaxi.in");
	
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
				if(!empty($username) and !empty($password))
				{
					/*if(filter_var($username, FILTER_VALIDATE_EMAIL))
					{*/
					
						$sql = mysqli_query($this->db, "SELECT ga.*, g.budget, g.is_radio, g.is_local, g.is_outstation, g.is_bus, g.is_train, a.has_auth_level, a.has_multilevel_approval_required, a.has_assessment_codes, a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from group_authenticater `ga` left join `groups` `g` on ga.group_id = g.id left join admins `a` on g.admin_id=a.id where ga.email = '$username' AND ga.password = '$enc_pwd' LIMIT 1");
														
						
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
						
					/*}
					else
					{
						$response = array('success' => "0", "error" => "Invalid Username");
						$this->response($this->json($response),200);	
					}*/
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

		private function Home()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);

			try
			{
				$query = "CALL `authtwoHome`($auth_id)";
				
				$sql = mysqli_query($this->db,$query);
				
				$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				
				$total_bookings = $rlt;

				$result = array('access_token' => $token_id,'TotalBookings'=>$total_bookings);
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function getBusCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required = '0')
		{
			if($status_spoc == '2')
				return array('status' => 'Cancelled | SPOC', 'color' => 'red');
			if($status_employee == '2')
				return array('status' => 'Cancelled | Employee', 'color' => 'red');
			if($status_auth1 == '2' || $status_auth2 == '2')
				return array('status' => 'Rejected | Approver', 'color' => 'red');
			if($has_multilevel_approval_required == '1' && $status_auth1 == '1' && $status_auth2 == '0')
				return array('status' => 'Pending | Approver 2', 'color' => 'orange');
			if(($has_multilevel_approval_required == '1' && $status_auth2 == '1') || ($has_multilevel_approval_required != '1' && ($status_auth1 == '1' || $status_auth2 == '1')))
				return array('status' => 'Approved', 'color' => 'green');
			return array('status' => 'Pending | Approver', 'color' => 'orange');
		}

		private function getTrainCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required = '0')
		{
			if($status_spoc == '2')
				return array('status' => 'Cancelled | SPOC', 'color' => 'red');
			if($status_employee == '2')
				return array('status' => 'Cancelled | Employee', 'color' => 'red');
			if($status_auth1 == '2' || $status_auth2 == '2')
				return array('status' => 'Rejected | Approver', 'color' => 'red');
			if($has_multilevel_approval_required == '1' && $status_auth1 == '1' && $status_auth2 != '1')
				return array('status' => 'Pending | Approver 2', 'color' => 'orange');
			if(($has_multilevel_approval_required == '1' && $status_auth2 == '1') || ($has_multilevel_approval_required != '1' && ($status_auth1 == '1' || $status_auth2 == '1')))
				return array('status' => 'Approved', 'color' => 'green');
			return array('status' => 'Pending | Approver', 'color' => 'orange');
		}

		private function getTaxiCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required = '0')
		{
			if($status_spoc == '2')
				return array('status' => 'Cancelled | SPOC', 'color' => 'red');
			if($status_employee == '2')
				return array('status' => 'Cancelled | Employee', 'color' => 'red');
			if($status_auth1 == '2' || $status_auth2 == '2')
				return array('status' => 'Rejected | Approver', 'color' => 'red');
			if($has_multilevel_approval_required == '1' && $status_auth1 == '1' && $status_auth2 != '1')
				return array('status' => 'Pending | Approver 2', 'color' => 'orange');
			if(($has_multilevel_approval_required == '1' && $status_auth2 == '1') || ($has_multilevel_approval_required != '1' && ($status_auth1 == '1' || $status_auth2 == '1')))
				return array('status' => 'Approved', 'color' => 'green');
			return array('status' => 'Pending | Approver', 'color' => 'orange');
		}

		private function getAdminHasMultilevelApprovalRequired($admin_id)
		{
			$admin_id = intval($admin_id);
			if($admin_id <= 0)
				return '0';
			$sql = mysqli_query($this->db, "SELECT has_multilevel_approval_required FROM admins WHERE id = '$admin_id' LIMIT 1");
			if($sql && mysqli_num_rows($sql) > 0)
			{
				$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
				return isset($rlt['has_multilevel_approval_required']) ? $rlt['has_multilevel_approval_required'] : '0';
			}
			return '0';
		}

		private function getTaxiBookingHasMultilevelApprovalRequired($booking_id, $admin_id = 0, $reference_no = '', $subgroup_id = 0, $group_id = 0)
		{
			$admin_id = intval($admin_id);
			$booking_id = intval($booking_id);
			$subgroup_id = intval($subgroup_id);
			$group_id = intval($group_id);
			$reference_no = mysqli_real_escape_string($this->db, $reference_no);

			if($booking_id > 0 || $reference_no != '')
			{
				$booking_where = array();
				if($booking_id > 0)
					$booking_where[] = "b.id = '$booking_id'";
				if($reference_no != '')
					$booking_where[] = "b.reference_no = '$reference_no'";

				$sql = mysqli_query($this->db, "SELECT a.has_multilevel_approval_required
					FROM bookings `b`
					LEFT JOIN admins `a` ON b.admin_id = a.id
					WHERE " . implode(' OR ', $booking_where) . "
					LIMIT 1");
				if($sql && mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					if(isset($rlt['has_multilevel_approval_required']) && $rlt['has_multilevel_approval_required'] !== '')
						return $rlt['has_multilevel_approval_required'];
				}
			}

			if($subgroup_id > 0)
			{
				$sql = mysqli_query($this->db, "SELECT a.has_multilevel_approval_required
					FROM subgroups `sg`
					LEFT JOIN admins `a` ON sg.admin_id = a.id
					WHERE sg.id = '$subgroup_id'
					LIMIT 1");
				if($sql && mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					if(isset($rlt['has_multilevel_approval_required']) && $rlt['has_multilevel_approval_required'] !== '')
						return $rlt['has_multilevel_approval_required'];
				}
			}

			if($group_id > 0)
			{
				$sql = mysqli_query($this->db, "SELECT a.has_multilevel_approval_required
					FROM `groups` `g`
					LEFT JOIN admins `a` ON g.admin_id = a.id
					WHERE g.id = '$group_id'
					LIMIT 1");
				if($sql && mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					if(isset($rlt['has_multilevel_approval_required']) && $rlt['has_multilevel_approval_required'] !== '')
						return $rlt['has_multilevel_approval_required'];
				}
			}

			return $this->getAdminHasMultilevelApprovalRequired($admin_id);
		}

		private function getHotelCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required = '0')
		{
			if($status_spoc == '2')
				return array('status' => 'Cancelled | SPOC', 'color' => 'red');
			if($status_employee == '2')
				return array('status' => 'Cancelled | Employee', 'color' => 'red');
			if($status_auth1 == '2' || $status_auth2 == '2')
				return array('status' => 'Rejected | Approver', 'color' => 'red');
			$is_auth1_approved = in_array((string)$status_auth1, array('1', '4'));
			$is_auth2_approved = in_array((string)$status_auth2, array('1', '4'));
			if($has_multilevel_approval_required == '1' && $is_auth1_approved && !$is_auth2_approved)
				return array('status' => 'Pending | Approver 2', 'color' => 'orange');
			if(($has_multilevel_approval_required == '1' && $is_auth2_approved) || ($has_multilevel_approval_required != '1' && ($is_auth1_approved || $is_auth2_approved)))
				return array('status' => 'Approved', 'color' => 'green');
			return array('status' => 'Pending | Approver', 'color' => 'orange');
		}

		private function getFlightCompanyStatus($status_spoc, $status_employee, $status_approver, $status_auth2 = '0', $has_multilevel_approval_required = '0')
		{
			if($status_spoc == '2')
				return array('status' => 'Cancelled | SPOC', 'color' => 'red');
			if($status_employee == '2')
				return array('status' => 'Cancelled | Employee', 'color' => 'red');
			if($status_approver == '2' || $status_auth2 == '2')
				return array('status' => 'Rejected | Approver', 'color' => 'red');
			$is_auth1_approved = in_array((string)$status_approver, array('1', '4'));
			$is_auth2_approved = in_array((string)$status_auth2, array('1', '4'));
			if($has_multilevel_approval_required == '1' && $is_auth1_approved && !$is_auth2_approved)
				return array('status' => 'Pending | Approver 2', 'color' => 'orange');
			if(($has_multilevel_approval_required == '1' && $is_auth2_approved) || ($has_multilevel_approval_required != '1' && ($is_auth1_approved || $is_auth2_approved)))
				return array('status' => 'Approved', 'color' => 'green');
			return array('status' => 'Pending | Approver', 'color' => 'orange');
		}
		
		private function logout()
		{
			$token_id = $this->_request['access_token'];	
			$user_id = $this->checkApprover($token_id);
			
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
	
		private function viewProfile()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);

			try
			{
				$sql = mysqli_query($this->db, "SELECT 
					ga.*,
					a.corporate_name,
					g.group_name
					from group_authenticater `ga`
					left join `groups` `g` on ga.group_id = g.id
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
		
		private function ChangePassword()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			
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
		
		private function forgot()
		{
			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			$username = $this->_request['username'];
			
			$password = randomPassword();
			$enc_pwd = md5($password);
			
			$token = uniqid(mt_rand(), true);
			$token = md5(uniqid(mt_rand(), true));
		
			try
			{
				// Input validations
				if(!empty($username))
				{
					if(filter_var($username, FILTER_VALIDATE_EMAIL))
					{
					
						$sql = mysqli_query($this->db, "SELECT * from group_authenticater where email = '$username' LIMIT 1");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$user_id = $result['id'];
							$user_password = $result['password'];
							
							if($result['logo']!=NULL && $result['logo'] != "")
							{
								$base_url = BASE_URL."images/users/";
								$img_url = $base_url.$result['logo'];
								$result['logo'] = $img_url;
							}
							else
								$result['logo'] = "";
							// If success everythig is good send header as "OK" and user details
							mysqli_query($this->db, "UPDATE group_authenticater set old_password = '$user_password' where email = '$username'");
							mysqli_query($this->db, "UPDATE group_authenticater set password = '$enc_pwd' where email = '$username'");

							$details['name'] = $result['name'];
							$details['password'] = $password;
							$details['login_type'] = 'Approver2';
							$details['url'] = "https://".$_SERVER['SERVER_NAME']."/login";
	
							$mail_body = forgotPasswordMail($details);
				            $this->sendAsyncEmail("sendEmail",$result['email'], "Password Reset | ".$details['name']." | ".$details['login_type'], $mail_body,"", "bookings@cotrav.co","","","");

							$result = array('access_token' => $token,'user'=>$result);
							$success = array('success' => "1", "error" => "","response"=>$result);
							$this->response($this->json($success), 200);
						}
						else
						{
							$response = array('success' => "0", 'error' => "Not such Email exisis with us!!");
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
					$response = array('success' => "0", "error" => "Please Enter Username/Email");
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
		
		private function getAllTaxiBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkApprover($token_id);

			try
			{
                    $sq = mysqli_query(
                        $this->db,
                        "SELECT g.admin_id
                         FROM `groups` g
                         WHERE g.authenticater_id = $auth_id
                         LIMIT 1"
                    );
                
                    if (!$sq) {
                        throw new Exception(mysqli_error($this->db));
                    }
                
                    $rl = mysqli_fetch_array($sq, MYSQLI_ASSOC);
                
                    $admin_id = $rl['admin_id'] ?? 0;
    
			       $has_multilevel_approval_required = $this->getAdminHasMultilevelApprovalRequired($admin_id);
					    
				
				$query = "CALL `AllAuthtwoTaxiBookings`($auth_id)";

				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_spoc = $rlt['status_user'];
						$status_employee = $rlt['status_employee'];
						$status_taxivaxi_color = 'blue';

					    $status_auth1 = $rlt['status_auth1'];
					    $status_auth2 = $rlt['status_auth2'];

					    $status_company = '';
					    $status_company_color = 'blue';

					    $rlt['booking_type'] = '';

					 
						$rlt['has_multilevel_approval_required'] = $has_multilevel_approval_required;
					    $company_status = $this->getTaxiCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);
					    $status_company = $company_status['status'];
					    $status_company_color = $company_status['color'];

						switch($status_taxivaxi)
						{
							case '0':
							{
								$status_taxivaxi = 'Pending';
								$status_taxivaxi_color = 'orange';
								break;
							}
							case '1':
							{
								$status_taxivaxi = 'Accepted';
								$status_taxivaxi_color = 'blue';
								break;
							}
							case '2':
							{
								$status_taxivaxi = 'Rejected';
								$status_taxivaxi_color = 'red';
								break;
							}
							case '3':
							{
								$status_taxivaxi = 'Assigned';
								$status_taxivaxi_color = 'green';
								break;
							}
						}
						$pickup_datetime = $rlt['pickup_datetime'];
						if($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')
						{
							$rlt['booking_type'] = 'rejected';
						}
						elseif($rlt['is_invoice'] == '1')
						{
							switch($rlt['invoice_status'])
							{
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
						}
						elseif(time() < (strtotime($pickup_datetime)+43200))
						{
							if($status_taxivaxi == 'Assigned')
							{
								$rlt['booking_type'] = 'assigned';
							}
							else
							{
								$rlt['booking_type'] = 'unassigned';
							}
						}
						else
						{
							$rlt['booking_type'] = 'archived';
						}
						if($rlt['tour_type'] == '0')
							$rlt['tour_type'] = 'Radio';
						elseif($rlt['tour_type'] == '1')
							$rlt['tour_type'] = 'Local';
						else
							$rlt['tour_type'] = 'Outstation';

						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status'] = $status_company;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'spoc_id' => $spoc_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

		private function getAllBusBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkApprover($token_id);

			try
			{
				$query = "CALL `AllAuthtwoBusBookings`($auth_id)";

				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_spoc = $rlt['status_spoc'];
						$status_employee = $rlt['status_employee'];
						$status_taxivaxi_color = 'blue';

					    $status_auth1 = $rlt['status_auth1'];
					    $status_auth2 = $rlt['status_auth2'];

					    $status_company = '';
					    $status_company_color = 'blue';

					    $rlt['booking_type'] = '';

					    $has_multilevel_approval_required = (isset($rlt['has_multilevel_approval_required']) && $rlt['has_multilevel_approval_required'] !== '') ? $rlt['has_multilevel_approval_required'] : $this->getAdminHasMultilevelApprovalRequired($rlt['admin_id']);
					    $rlt['has_multilevel_approval_required'] = $has_multilevel_approval_required;
					    $company_status = $this->getBusCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);
					    $status_company = $company_status['status'];
					    $status_company_color = $company_status['color'];

						switch($status_taxivaxi)
						{
							case '0':
							{
								$status_taxivaxi = 'Pending';
								$status_taxivaxi_color = 'orange';
								break;
							}
							case '1':
							{
								$status_taxivaxi = 'Accepted';
								$status_taxivaxi_color = 'blue';
								break;
							}
							case '2':
							{
								$status_taxivaxi = 'Rejected';
								$status_taxivaxi_color = 'red';
								break;
							}
							case '3':
							{
								$status_taxivaxi = 'Assigned';
								$status_taxivaxi_color = 'green';
								break;
							}
						}
						$date_of_journey = $rlt['date_of_journey'];
						if($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2'  || $status_employee == '2' || $status_auth_taxivaxi == '2')
						{
							$rlt['booking_type'] = 'rejected';
						}
						elseif($rlt['is_invoice'] == '1')
						{
							switch($rlt['invoice_status'])
							{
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
						}
						elseif(time() < (strtotime($date_of_journey)+86400))
						{
							if($status_taxivaxi == 'Assigned')
							{
								$rlt['booking_type'] = 'assigned';
							}
							else
							{
								$rlt['booking_type'] = 'unassigned';
							}
						}
						else
						{
							$rlt['booking_type'] = 'archived';
						}


						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status'] = $status_company;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						array_push($result, $rlt);

						//If Active Assigned, then also show in Active Assigned Category
						if((time() < (strtotime($date_of_journey)+86400)) && $status_taxivaxi == 'Assigned')
						{
							$rlt['booking_type'] = 'assigned';
							array_push($result, $rlt);
						}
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

		private function getAllTrainBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkApprover($token_id);

			try
			{
				$query = "SELECT b.*, g.zone_name, a.has_multilevel_approval_required, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
				        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,
				        AVG(tsf.rating) AS average_rating, 
                        GROUP_CONCAT(
                            CONCAT(
                                CASE 
                                    WHEN tsf.user_type = 'employee' THEN pf.people_name
                                    ELSE uf.user_name
                                END,
                                ' (', 
                                tsf.rating, ')'
                            ) ORDER BY tsf.rating DESC SEPARATOR ','
                        ) AS userf_name_with_ratings

						from train_bookings `b`
						left join train_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on b.admin_id = a.id
						LEFT JOIN people_train_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join train_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')  GROUP BY b.id order by b.date_of_journey desc";

				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_spoc = $rlt['status_spoc'];
						$status_employee = $rlt['status_employee'];
						$status_taxivaxi_color = 'blue';

					    $status_auth1 = $rlt['status_auth1'];
					    $status_auth2 = $rlt['status_auth2'];

					    $status_company = '';
					    $status_company_color = 'blue';

					    $rlt['booking_type'] = '';

					    $has_multilevel_approval_required = (isset($rlt['has_multilevel_approval_required']) && $rlt['has_multilevel_approval_required'] !== '') ? $rlt['has_multilevel_approval_required'] : $this->getAdminHasMultilevelApprovalRequired($rlt['admin_id']);
					    $rlt['has_multilevel_approval_required'] = $has_multilevel_approval_required;
					    $company_status = $this->getTrainCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);
					    $status_company = $company_status['status'];
					    $status_company_color = $company_status['color'];

						switch($status_taxivaxi)
						{
							case '0':
							{
								$status_taxivaxi = 'Pending';
								$status_taxivaxi_color = 'orange';
								break;
							}
							case '1':
							{
								$status_taxivaxi = 'Accepted';
								$status_taxivaxi_color = 'blue';
								break;
							}
							case '2':
							{
								$status_taxivaxi = 'Rejected';
								$status_taxivaxi_color = 'red';
								break;
							}
							case '3':
							{
								$status_taxivaxi = 'Assigned';
								$status_taxivaxi_color = 'green';
								break;
							}
						}
						$date_of_journey = $rlt['date_of_journey'];
						if($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')
						{
							$rlt['booking_type'] = 'rejected';
						}
						elseif($rlt['is_invoice'] == '1')
						{
							switch($rlt['invoice_status'])
							{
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
						}
						elseif(time() < (strtotime($date_of_journey)+86400))
						{
							if($status_taxivaxi == 'Assigned')
							{
								$rlt['booking_type'] = 'assigned';
							}
							else
							{
								$rlt['booking_type'] = 'unassigned';
							}
						}
						else
						{
							$rlt['booking_type'] = 'archived';
						}

						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						array_push($result, $rlt);

						//If Active Assigned, then also show in Active Assigned Category
						if((time() < (strtotime($date_of_journey)+86400)) && $status_taxivaxi == 'Assigned')
						{
							$rlt['booking_type'] = 'assigned';
							array_push($result, $rlt);
						}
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
		
		//Get All Authtwo's Bookings with Details   (Only Those Accepted by Level 1)
		private function getAllHotelBookings()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkApprover($token_id);

			try
			{
				$query = "SELECT b.*, a.has_multilevel_approval_required, r.name `room_type_name`, r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
				        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,
				        GROUP_CONCAT(DISTINCT p.id SEPARATOR ', ') AS passenger_ids,
				        AVG(tsf.rating) AS average_rating, 
                        GROUP_CONCAT(
                            CONCAT(
                                CASE 
                                    WHEN tsf.user_type = 'employee' THEN pf.people_name
                                    ELSE uf.user_name
                                END,
                                ' (', 
                                tsf.rating, ')'
                            ) ORDER BY tsf.rating DESC SEPARATOR ','
                        ) AS userf_name_with_ratings

						from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join room_types `r2` on b.room_type_2 = r2.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on b.admin_id = a.id
						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') GROUP BY b.id order by b.arrival_datetime desc";

				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_spoc = $rlt['status_spoc'];
						$status_employee = $rlt['status_employee'];
						$status_taxivaxi_color = 'blue';

					    $status_auth1 = $rlt['status_auth1'];
					    $status_auth2 = $rlt['status_auth2'];

					    $status_company = '';
					    $status_company_color = 'blue';

					    $rlt['booking_type'] = '';

						$has_multilevel_approval_required = (isset($rlt['has_multilevel_approval_required']) && $rlt['has_multilevel_approval_required'] !== '') ? $rlt['has_multilevel_approval_required'] : $this->getAdminHasMultilevelApprovalRequired($rlt['admin_id']);
						$rlt['has_multilevel_approval_required'] = $has_multilevel_approval_required;
						$company_status = $this->getHotelCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);
						$status_company = $company_status['status'];
						$status_company_color = $company_status['color'];
						if($status_auth_taxivaxi == '4' && $status_company == 'Approved')
						{
							$status_company = 'Pending for Bucket Approval';
							$status_company_color = 'red';
						}

						switch($status_taxivaxi)
						{
							case '0':
							{
								$status_taxivaxi = 'Pending';
								$status_taxivaxi_color = 'orange';
								break;
							}
							case '1':
							{
								$status_taxivaxi = 'Accepted';
								$status_taxivaxi_color = 'blue';
								break;
							}
							case '2':
							{
								$status_taxivaxi = 'Rejected';
								$status_taxivaxi_color = 'red';
								break;
							}
							case '3':
							{
								$status_taxivaxi = 'Assigned';
								$status_taxivaxi_color = 'green';
								break;
							}
							case '4':
							{
								$status_taxivaxi = 'Higher Bucket Requested';
								$status_taxivaxi_color = 'red';
								break;
							}
						}
						$checkin_datetime = $rlt['arrival_datetime'];
						if($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')
						{
							$rlt['booking_type'] = 'rejected';
						}
						elseif($rlt['is_invoice'] == '1')
						{
							switch($rlt['invoice_status'])
							{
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
						}
						elseif(time() < (strtotime($checkin_datetime)+86400))
						{
							if($status_taxivaxi == 'Assigned')
							{
								$rlt['booking_type'] = 'assigned';
							}
							else
							{
								$rlt['booking_type'] = 'unassigned';
							}
						}
						else
						{
							$rlt['booking_type'] = 'archived';
						}

						if($rlt['no_of_seats'] == '0')
						{
							$status_company = "TBA | ".$status_company;
							$status_taxivaxi = "TBA | ".$status_taxivaxi;
						}
						
						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status'] = $status_company;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						array_push($result, $rlt);

						//If Active Assigned, then also show in Active Assigned Category
						if((time() < (strtotime($checkin_datetime)+86400)) && $status_taxivaxi == 'Assigned')
						{
							$rlt['booking_type'] = 'assigned';
							array_push($result, $rlt);
						}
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

		private function getAllFlightBookings()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			
			try
			{
				$query = "SELECT b.*, g.zone_name, a.has_multilevel_approval_required, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
				        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,
				        AVG(tsf.rating) AS average_rating, 
                        GROUP_CONCAT(
                            CONCAT(
                                CASE 
                                    WHEN tsf.user_type = 'employee' THEN pf.people_name
                                    ELSE uf.user_name
                                END,
                                ' (', 
                                tsf.rating, ')'
                            ) ORDER BY tsf.rating DESC SEPARATOR ','
                        ) AS userf_name_with_ratings

						from flight_bookings `b`
						left join flight_invoice `i` on b.invoice_id = i.id 
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on b.admin_id = a.id
						LEFT JOIN people_flight_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join flight_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') GROUP BY b.id order by b.departure_date asc";
						
				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_spoc = $rlt['status_spoc'];
						$status_employee = $rlt['status_employee'];
						$status_taxivaxi_color = 'blue';
						
					    $status_approver = $rlt['status_approver'];
					    $status_auth1 = isset($rlt['status_auth1']) ? $rlt['status_auth1'] : $status_approver;
					    $status_auth2 = isset($rlt['status_auth2']) ? $rlt['status_auth2'] : '0';
					    $has_multilevel_approval_required = isset($rlt['has_multilevel_approval_required']) ? $rlt['has_multilevel_approval_required'] : '0';
					    $company_status = $this->getFlightCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);
					    
					    $status_company = $company_status['status'];
					    $status_company_color = $company_status['color'];
					    
					    $rlt['booking_type'] = '';
					    
						switch($status_taxivaxi)
						{
							case '0':
							{
								$status_taxivaxi = 'Pending';
								$status_taxivaxi_color = 'orange';
								break;
							}
							case '1':
							{
								$status_taxivaxi = 'Accepted';
								$status_taxivaxi_color = 'blue';
								break;
							}
							case '2':
							{
								$status_taxivaxi = 'Rejected';
								$status_taxivaxi_color = 'red';
								break;
							}
							case '3':
							{
								$status_taxivaxi = 'Assigned';
								$status_taxivaxi_color = 'green';
								break;
							}
						}
						$departure_date = $rlt['departure_date'];
						if($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2' || $status_approver == '2')
						{
							$rlt['booking_type'] = 'rejected';
						}
						elseif($rlt['is_invoice'] == '1')
						{
							switch($rlt['invoice_status'])
							{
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
						}
						elseif(time() < (strtotime($departure_date)+86400))
						{
							if($status_taxivaxi == 'Assigned')
							{
								$rlt['booking_type'] = 'assigned';
							}
							else
							{
								$rlt['booking_type'] = 'unassigned';
							}
						}
						else
						{
							$rlt['booking_type'] = 'archived';	
						}
													
						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status'] = $status_company;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
				// 		array_push($result, $rlt);
						
						//If Active Assigned, then also show in Active Assigned Category 
						if((time() < (strtotime($departure_date)+86400)) && $status_taxivaxi == 'Assigned')
						{
							$rlt['booking_type'] = 'assigned';
				// 			array_push($result, $rlt);
						}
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


				//Get All Authone's Bookings with Details   (Only Those Accepted by Level 1)
				private function getAllAuthtwoMealBookings()
				{
					$token_id = $this->_request['access_token'];	
					$auth_id = $this->checkApprover($token_id);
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
								where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id')  
								AND b.delivery_date > DATE_SUB(NOW(), INTERVAL 1 DAY)
								AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_approver != 2 AND b.status_auth_taxivaxi != 2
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
								where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0
								AND b.delivery_date <= DATE_SUB(NOW(), INTERVAL 1 DAY)
								AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_approver != 2 AND b.status_auth_taxivaxi != 2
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
								where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0
								and (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2) 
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
							$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $query);
							$this->response($this->json($response),200);
						}
					}
					catch (Exception $e) 
					{
						$response = array('success' => "0", 'error' => $e->getMessage());
						$this->response($this->json($response),200);
					}
				}

				
		
		private function acceptFlightBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			$booking_id = $this->_request['booking_id'];
			$booking_status = $this->_request['booking_status'];
			
			try
			{
				$q = "UPDATE flight_bookings set status_approver = '1', status_auth2 = '1', status_auth_taxivaxi=0, auth2_accept_time=now(),status='Approved' where id = '$booking_id'";
				if($booking_status == '4')
				{
					$q = "UPDATE flight_bookings set status_approver = '1',  status_auth_taxivaxi=0, high_price_approval_time = now(), status='Price Request Approved' where id = '$booking_id'";
				}
				
				$query = mysqli_query($this->db,$q);
				if($query)
				{
					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,fa.name `approver_name`, fa.email `approver_email`, fa.contact_no `approver_contact` 
					from flight_bookings `b` 
					left join users `u` on b.user_id = u.id
					left join flight_approvers `fa` on b.approver_id = fa.id
					where b.id = '$booking_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					}
					else
					{
						$response = array('success' => "0", 'error' => "Unable to fetch Booking Details");
						$this->response($this->json($response),200);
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
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}
					
					//Email to spoc
					
					$mail_body = flightBookingApproved($booking_details,$oes,'spoc');
					//sendEmail( $booking_details['email'],"$ref_no - Booking Accepted By Approver",$mail_body);
					//Email to Employee
					foreach($oes as $oe)
					{
						$mail_body = flightBookingApproved($booking_details,$oes,'oe',$oe["people_name"]);
						//sendEmail( $oe['people_email'],"$ref_no - Booking Accepted By Approver",$mail_body);
					}
					
					//SMS to Spoc
					$sms_spoc = "Dear ".$booking_details['user_name'].",\n\nYour Flight Booking is accepted by your approver.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".date('d M Y',strtotime($booking_details['departure_date']))."\nTrip Type: ".$booking_details['trip_type']."\nSeat Type: ".$booking_details['seat_type']."\n\nPlease call at ".TAXIVAXI_FLIGHT_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $sms_spoc);					
					
					//sms to taxivaxi
				
					$m = "New Flight Request Generated.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".date('d M Y',strtotime($booking_details['departure_date']))."\nSeat Type: ".$booking_details['seat_type']."\n\nTaxiVaxi";
					sendESMS('9881102875', $m);
					
							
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
		
		private function acceptHotelBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			$booking_id = $this->_request['booking_id'];
			$booking_status = $this->_request['booking_status'];
			
			
			//Check Check-In Date with Current date. Difference shall be more than 72 hours (Only For TCS)
        	$sql = mysqli_query($this->db, "SELECT id, admin_id, arrival_datetime FROM hotel_bookings where id = '$booking_id' and group_id IN (SELECT id from `groups` where authenticater_id = '$auth_id')");
        	if(mysqli_num_rows($sql) > 0)
        	{
        		$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
        		$arrival_datetime = $rlt['arrival_datetime'];
        		$admin_id = $rlt['admin_id'];
        		
				$hourdiff = floor((strtotime($arrival_datetime) - time())/3600);

				if($admin_id == '1' && $hourdiff < 72)
				{
					$response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');
					$this->response($this->json($response),200);
				}
			}
			else
			{
				$this->sendErrorResponse("You are not authorized to Approve this Booking");
			}
			
			$status = 'Approved';
			$sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
			if(mysqli_num_rows($sql) == 0)
				$status = 'TBA | Approved';
				
			try
			{
				$q = "UPDATE hotel_bookings set status_auth2 = '1', status_auth_taxivaxi=0, auth2_accept_time=now(),status='$status' where id = '$booking_id'";
				if($booking_status == '4')
				{
					$q = "UPDATE hotel_bookings set status_auth2 = '1',  status_auth_taxivaxi=0, auth2_accept_time=now(), bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";
				}
				
				$query = mysqli_query($this->db,$q);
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
					if($booking_details['new_bucket_requested'] != 'NA')
						$booking_details['room_type_name'] = $booking_details['new_bucket_requested'];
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
					
					//Email to spoc
					
					$mail_body = hotelBookingApproved($booking_details,$oes,'spoc');
					$this->sendAsyncEmail("sendEmail",$booking_details['email'],"$ref_no - Booking Accepted By Approver", $mail_body,"", "bookings@cotrav.co","","","");
					//Email to Employee
					foreach($oes as $oe)
					{
						$mail_body = hotelBookingApproved($booking_details,$oes,'oe',$oe["people_name"]);
						$this->sendAsyncEmail("sendEmail",$oe['people_email'],"$ref_no - Booking Accepted By Approver", $mail_body,"", "bookings@cotrav.co","","","");
					}
					
					//SMS to Spoc
					$sms_spoc = "Dear ".$booking_details['user_name'].",\n\nYour Hotel Booking is accepted by your approver.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: ".date('d M Y',strtotime($booking_details['arrival_datetime']))."\nRoom Type: ".$booking_details['room_type_name']."\nRoom Occupancy: ".$booking_details['room_occupancy']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $sms_spoc);					
					//SMS to Approver 1
					$m = "Dear ".$booking_details['approver2_name'].",\n\nHotel Booking is accepted.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					//sendESMS($booking_details['approver2_contact'], $m);	
					
					//sms to taxivaxi
					if($booking_status == '4')
					{
						$m = "Higher Bucket Approved.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nRoom Type: ".$booking_details['room_type_name']."\nOccupancy: ".$booking_details['room_occupancy']."\nCheck-in Date: ".date('d M Y',strtotime($booking_details['arrival_datetime']))."\nDays: ".$booking_details['days']."\n\nTaxiVaxi";
						//sms to Bindu
						//sendESMS('8860375872', $m);	
					}
					else
					{
						$m = "New Hotel Booking Requested.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nRoom Type: ".$booking_details['room_type_name']."\nOccupancy: ".$booking_details['room_occupancy']."\nCheck-in Date: ".date('d M Y',strtotime($booking_details['arrival_datetime']))."\nDays: ".$booking_details['days']."\n\nTaxiVaxi";
						//sendESMS('9881102875', $m);
						//sms to Bindu
						//sendESMS('8860375872', $m);	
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

		private function rejectHotelBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = '';
			if($this->_request['reason_cancel'])
				$reason = $this->_request['reason_cancel'];	
			
			try
			{
				$sql = mysqli_query($this->db,"SELECT id from hotel_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");
				if(mysqli_num_rows($sql) <= 0)
				{
					$response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
					$this->response($this->json($response),200);
				}
				
				$query = mysqli_query($this->db,"UPDATE hotel_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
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
						
					//Email to spoc
					
					$mail_body = hotelBookingRejected($booking_details,$oes,'spoc');
					$this->sendAsyncEmail("sendEmail",$booking_details['email'],"$ref_no - Booking Rejected By Approver", $mail_body,"", "hotel@cotrav.co","","","");
					
					//Email to Employees
					foreach($oes as $oe)
					{
						$mail_body = hotelBookingRejected($booking_details,$oes,'oe',$oe["people_name"]);
						$this->sendAsyncEmail("sendEmail",$booking_details['email'],"$ref_no - Booking Rejected By Approver", $mail_body,"", "bookings@cotrav.co","","","");
					}
					
					//SMS to Spoc
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Hotel Booking is rejected by your approver.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: ".$booking_details['arrival_datetime']."\nRoom Type: ".$booking_details['room_type_name']."\nRoom Occupancy: ".$booking_details['room_occupancy']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);					

					//SMS to Approver 1
					/*$m = "Dear ".$booking_details['approver2_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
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

		private function rejectFlightBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkAuthtwo($token_id);
			$booking_id = $this->_request['booking_id'];
			$reason = '';
			if($this->_request['reason_cancel'])
				$reason = $this->_request['reason_cancel'];	
				
			try
			{
				$query = mysqli_query($this->db,"UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
				if($query)
				{

					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` 
					from flight_bookings `b` 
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
						$response = array('success' => "0", 'error' => "Booking Not Available");
						$this->response($this->json($response),200);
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
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}
						
					//Email to spoc
					
					$mail_body = flightBookingRejected($booking_details,$oes,'spoc');
					//sendEmail( $booking_details['email'],"$ref_no - Booking Rejected By Approver",$mail_body);
					
					//Email to Employees
					foreach($oes as $oe)
					{
						$mail_body = flightBookingRejected($booking_details,$oes,'oe',$oe["people_name"]);
						//sendEmail( $oe['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body);
					}
					
					//SMS to Spoc
					$sms_spoc = "Dear ".$booking_details['user_name'].",\n\nYour Flight Booking is rejected by your approver.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".date('d M Y',strtotime($booking_details['departure_date']))."\nTrip Type: ".$booking_details['trip_type']."\nSeat Type: ".$booking_details['seat_type']."\n\nPlease call at ".TAXIVAXI_FLIGHT_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $sms_spoc);					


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
		
		private function acceptTaxiBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$sql = mysqli_query($this->db,"SELECT id, pickup_datetime from bookings where id = '$booking_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$pickup_datetime = $rlt['pickup_datetime'];
					if(strtotime($pickup_datetime) >= time())
					{
						$response = array('success'=> "0",'error'  => 'Cannot Accept the Booking');
						$this->response($this->json($response),200);
					}
				}
				else
				{
					$response = array('success'=> "0",'error'  => 'Not authorized to accept the booking');
					$this->response($this->json($response),200);
				}
			
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth2 = '1', approved_date=now() where id = '$booking_id'");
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
					$booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
						$booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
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
					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$oes[] = $resultt;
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
					$booking_details['booking_id'] = $booking_details['reference_no'];
					
					//Communicate to Taxivaxi
					/*for($i=1; $i<=1; $i++)
		            {*/	
						$mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);
						$this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS,"New Taxi Booking - ".$booking_details['reference_no'], $mail_body,"", "cab@cotrav.co","","","");
						/*$m = "Dear ".$booking_details['name_'.$i].", we have got the booking from your company for you with id ".$reference_no.", pickup from ".$pickup_location." on ".$nice_pdate." for ".$taxi_model_name.". Driver details shall be shared 4 hrs prior to pickup. Rgrds, TaxiVaxi.";
						sendESMS($booking_details['contact_no_'.$i], $m);*/
		            /*}*/
		            //SMS to Taxivaxi
		            $m = "Dear Admin,\n\nWe have got a booking with id ".$booking_details['reference_no']." from ".$company_name." Portal.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['trip'].".\n\nRgrds,\nTaxiVaxi.";
					
					sendESMS('9990045953', $m);
					//Email to spoc
					//$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
					$mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');
					$this->sendAsyncEmail("sendEmail",$booking_details['email'],$booking_details['reference_no']." - Booking Accepted By Approver", $mail_body,"", "cab@cotrav.co","","","");
					//Email to employees
					foreach($oes as $oe)
					{
						$mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'oe',$oe['people_name']);
						$this->sendAsyncEmail("sendEmail",$oe['people_email'],$booking_details['reference_no']." - Booking Accepted By Approver", $mail_body,"", "cab@cotrav.co","","","");
						
						if($resultb['tour_type'] == '0')
						{
							//$m = "Dear ".$oe['people_name'].",\n\nWe have got a booking with id ".$booking_details['booking_id']." from ".$booking_details['name']." for your travel.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi.";
							$m = "Dear ".$oe['people_name'].",\n\nWe have got a booking with id ".$booking_details['booking_id']." from ".$booking_details['name']." for your travel.\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at your SPOC number for any query.\n\nRgrds,\nTaxiVaxi.";
							sendESMS($oe['people_contact'], $m);
						}
					}
					//SMS to Spoc
					$m = "Dear ".$booking_details['name'].",\n\nTaxi Booking ID ".$booking_details['booking_id']." has been approved.\n\nPickup from ".substr($booking_details["pickup_location"],0,29)." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi";
					sendSMS($booking_details['user_contact'], $m);					
					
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

		private function rejectTaxiBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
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
				$sql = mysqli_query($this->db,"SELECT id from bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
				if(mysqli_num_rows($sql) <= 0)
				{
					$response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
					$this->response($this->json($response),200);
				}
				
				$query = mysqli_query($this->db,"UPDATE bookings set status_auth2 = '2', cancel_reason = '$reason', rejected_date=now() where id = '$booking_id'");
				if($query)
				{
					mysqli_query($this->db,"DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");
					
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
					$booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
					if($resultb['tour_type'] == '0')
					{
						$booking_details['trip'] = 'Radio Taxi';
						$booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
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
					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$oes[] = $resultt;
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
					}
					//Dis-approver Details
					$sqla = mysqli_query($this->db, "SELECT name `disapprover_2` from group_authenticater 
						where id = '$auth_id' ");
					$resulta = mysqli_fetch_array($sqla,MYSQLI_ASSOC);
					$booking_details['disapprover_2'] = $resulta['disapprover_2'];
					$booking_details['booking_id'] = $booking_details['reference_no'];
		            //Communicate to spoc
					//$mail_body = rejectionByAuthTwoToSpoc($booking_details, $i, $user_details, $employee_details);
					$mail_body = taxiBookingRejected($booking_details,$user_details,$employee_details,$oes,'spoc');
						$this->sendAsyncEmail("sendEmail",$booking_details['email'],$booking_details['reference_no']." - Booking Rejected!!", $mail_body,"", "cab@cotrav.co","","","");
		            //Email to Employees
		            foreach($oes as $oe)
		            {
						$mail_body = taxiBookingRejected($booking_details,$user_details,$employee_details,$oes,'oe',$oe['people_name']);
						$this->sendAsyncEmail("sendEmail",$oe['people_email'],$booking_details['reference_no']." - Booking Rejected!!", $mail_body,"", "cab@cotrav.co","","","");
					}
		            
					//SMS to SPOC
		            $m = "Dear ".$booking_details['name'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by ".$booking_details['disapprover_2'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);
					//SMS to approver 1
		            $m = "Dear ".$booking_details['disapprover_1'].",\n\nBooking Id ".$booking_details['booking_id']." has been rejected by ".$booking_details['disapprover_1'].".\n\nRgrds,\nTaxiVaxi.";
					sendESMS($resulta['contact_disapprover_1'], $m);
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
		
		private function acceptBusBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$sql_check = mysqli_query($this->db, "SELECT b.id, b.status_auth1, b.status_auth2, b.status_spoc, b.status_employee, b.status_auth_taxivaxi
					from bus_bookings `b`
					where b.id = '$booking_id'
					and b.is_deleted = 0
					and b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id = '$auth_id')
					limit 1");
				if(mysqli_num_rows($sql_check) <= 0)
				{
					$response = array('success' => "0", 'error' => 'You are not authorized to approve this booking');
					$this->response($this->json($response),200);
				}
				$rlt_check = mysqli_fetch_array($sql_check, MYSQLI_ASSOC);
				if($rlt_check['status_spoc'] == '2' || $rlt_check['status_employee'] == '2' || $rlt_check['status_auth1'] == '2' || $rlt_check['status_auth2'] == '2' || $rlt_check['status_auth_taxivaxi'] == '2')
				{
					$response = array('success' => "0", 'error' => 'Cannot approve rejected/cancelled booking');
					$this->response($this->json($response),200);
				}
				if($rlt_check['status_auth2'] == '1')
				{
					$response = array('success' => "0", 'error' => 'Booking Already Approved');
					$this->response($this->json($response),200);
				}

				$query = mysqli_query($this->db,"UPDATE bus_bookings set status_auth2 = '1', auth2_accept_time=now() where id = '$booking_id'");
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
					
					$sql = mysqli_query($this->db,"select * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = ".$booking_details['subgroup_id'].")");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
						$booking_details['approver1_contact'] = $approver1['contact_no'];
						$booking_details['approver1_name'] = $approver1['name'];
						$booking_details['approver1_email'] = $approver1['email'];
						$booking_details['approver1_cid'] = $approver1['cid'];
					}
					
					$sql = mysqli_query($this->db,"select * from group_authenticater where id = (select authenticater_id from `groups` where id = ".$booking_details['group_id'].")");
					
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
					
					$mail_body = busBookingApproved($booking_details,$user_details,$employee_details,'spoc');
					$this->sendAsyncEmail("sendEmail",$booking_details['email'],"$ref_no - Booking Accepted By Approver", $mail_body,"", "bus-train@cotrav.co","","","");
					//Email to Employee
					$mail_body = busBookingApproved($booking_details,$user_details,$employee_details,'oe');
					$this->sendAsyncEmail("sendEmail",$booking_details['people_email'],"$ref_no - Booking Accepted By Approver", $mail_body,"", "bus-train@cotrav.co","","","");
					//SMS to Spoc
					//$m = "Dear ".$booking_details['user_name'].",\n\nYour Bus Booking is accepted by your approver.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					$m = "Dear ".$booking_details['user_name']."\n\nYour Booking ID ".$booking_details['reference_no']." has been approved.\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
					
					sendSMS($booking_details['user_contact'], $m);					
					//SMS to Approver 2
					$m = "Dear ".$booking_details['approver2_name'].",\n\nBus Booking is accepted.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['approver2_contact'], $m);	
					
					//SMS/Email to taxivaxi
					$m = "New Bus Booking Requested.<br><br>ID: ".$booking_details['reference_no']."<br><br>From: ".$booking_details['pickup_city']."<br>To: ".$booking_details['drop_city']."<br>Journey Date: ".$booking_details['date_of_journey']."<br>Bus Type: ".$booking_details['bus_type_priority_1']."<br><br>TaxiVaxi";
					$this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS,"New Bus Booking - ".$booking_details['reference_no'],$m,"", "bus-train@cotrav.co","","","");
					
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
		
		private function rejectBusBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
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
				$sql = mysqli_query($this->db,"SELECT id from bus_bookings where id = '$booking_id' and status_auth_taxivaxi = 0 and is_deleted = 0 and group_id IN (SELECT id FROM `groups` WHERE authenticater_id = '$auth_id')");
				if(mysqli_num_rows($sql) <= 0)
				{
					$response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
					$this->response($this->json($response),200);
				}
				
				$query = mysqli_query($this->db,"UPDATE bus_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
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
					
					$sql = mysqli_query($this->db,"select * from group_authenticater where id = '$auth_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
						$booking_details['approver2_contact'] = $approver2['contact_no'];
						$booking_details['approver2_name'] = $approver2['name'];
						$booking_details['approver2_email'] = $approver2['email'];
						$booking_details['approver2_cid'] = $approver2['cid'];
					}
					
					$sql = mysqli_query($this->db,"select * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = ".$booking_details['subgroup_id'].")");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
						$booking_details['approver1_contact'] = $approver1['contact_no'];
						$booking_details['approver1_name'] = $approver1['name'];
						$booking_details['approver1_email'] = $approver1['email'];
						$booking_details['approver1_cid'] = $approver1['cid'];
					}
					
					$booking_details['booking_id'] = $booking_details['reference_no'];
					$ref_no = $booking_details['reference_no'];

					$user_details = 'Spoc Employee Id          : '.$booking_details['user_cid'].'<br>Name          : '.$booking_details['user_name'].'<br>Company Name          : '.$booking_details['corporate_name'].'<br>Email          : '.$booking_details['email'].'<br><br>';
					
					$employee_details = 'Employee Id          : '.$booking_details['people_cid'].'<br>Name          : '.$booking_details['people_name'].'<br>Contact No          : '.$booking_details['people_contact'].'<br>Email          : '.$booking_details['people_email'].'<br><br>';
					
					//Email to spoc
					//$mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details,'rejected');
					$mail_body = busBookingRejected($booking_details,$user_details,$employee_details,'spoc');
					$this->sendAsyncEmail("sendEmail",$booking_details['email'],"$ref_no - Booking Rejected By Approver",$mail_body,"", "bus-train@cotrav.co","","","");
					//Email to Employee
					$mail_body = busBookingRejected($booking_details,$user_details,$employee_details,'oe');
					$this->sendAsyncEmail("sendEmail",$booking_details['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body,"", "bus-train@cotrav.co","","","");
					//Email to spoc
					//$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
					//sendEmail( $booking_details['email'],"[TCS] Booking Accepted By Approver",$mail_body);

					//SMS to Spoc
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Bus Booking is rejected by your approver.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $m);					

					//SMS to Approver 1
					$m = "Dear ".$booking_details['approver2_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['approver2_contact'], $m);	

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
		
		private function acceptTrainBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE train_bookings set status_auth2 = '1', auth2_accept_time=now() where id = '$booking_id'");
				if($query)
				{
					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` from train_bookings `b` 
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
						from people_train_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					
					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}
					
					//Email to spoc
					
					$mail_body = trainBookingApproved($booking_details,$oes,'spoc');
					$this->sendAsyncEmail("sendEmail",$booking_details['email'],"$ref_no - Booking Accepted By Approver",$mail_body,"", "bus-train@cotrav.co","","","");
					//Email to Employee
					foreach($oes as $oe)
					{
						$mail_body = trainBookingApproved($booking_details,$oes,'oe',$oe["people_name"]);
						$this->sendAsyncEmail("sendEmail",$oe['people_email'],"$ref_no - Booking Accepted By Approver",$mail_body,"", "bus-train@cotrav.co","","","");
					}
					
					//SMS to Spoc
					$m = "Dear ".$booking_details['user_name']."\n\nYour Booking ID ".$booking_details['reference_no']." has been approved.\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
					sendSMS($booking_details['user_contact'], $m);					
					//SMS to Approver 1
					$m = "Dear ".$booking_details['approver2_name'].",\n\nTrain Booking is accepted.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['coach_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					//sendESMS($booking_details['approver2_contact'], $m);	
					
					//sms/email to taxivaxi
					$m = "New Train Booking Requested.<br><br>ID: ".$booking_details['reference_no']."<br><br>From: ".$booking_details['from_city']."<br>To: ".$booking_details['to_city']."<br>Journey Date: ".$booking_details['date_of_journey']."<br>Coach Type: ".$booking_details['coach_type_priority_1']."<br><br>TaxiVaxi";
					$this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS,"New Train Booking - ".$booking_details['reference_no'],$m,"", "bus-train@cotrav.co","","","");
								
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
		
		private function rejectTrainBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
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

					$sql = mysqli_query($this->db,"select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` from train_bookings `b` 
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
						from people_train_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
					
					$oes = array();
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$oes[] = $resultt;
					}
						
					//Email to spoc
					
					$mail_body = trainBookingRejected($booking_details,$oes,'spoc');
					$this->sendAsyncEmail("sendEmail",$booking_details['email'],"$ref_no - Booking Rejected By Approver",$mail_body,"", "bus-train@cotrav.co","","","");
					
					//Email to Employees
					foreach($oes as $oe)
					{
						$mail_body = trainBookingRejected($booking_details,$oes,'oe',$oe["people_name"]);
						$this->sendAsyncEmail("sendEmail", $oe['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body,"", "bus-train@cotrav.co","","","");
					}
					
					//SMS to Spoc
					$m = "Dear ".$booking_details['user_name'].",\n\nYour Train Booking is rejected by your approver.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
					sendESMS($booking_details['user_contact'], $m);					

					//SMS to Approver 1
					/*$m = "Dear ".$booking_details['approver2_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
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
		
		public function checkApprover($token_id)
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


		private function acceptAuthtwoMealBooking()
		{
			$token_id = $this->_request['access_token'];	
			$auth_id = $this->checkApprover($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$quey = "UPDATE meal_bookings set status_approver = '1', auth_accept_time=now(),status='Approved' where id = '$booking_id'";
				$query = mysqli_query($this->db,$quey);
				if($query)
				{
					$sql = mysqli_query($this->db,"select b.*,c.name `city`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` 
					from meal_bookings `b` 
					left join cities `c` on b.city_id = c.id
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

					$sql2 = mysqli_query($this->db, "SELECT * from meal_booking_quant_time where booking_id = '$booking_id'");
						$meals = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$meals[] = $rlt2;
							}
						}
						$meal_booking_quant_time ="";

						foreach($meals as $meal)
						{
							$meal_booking_quant_time = "\n".$meal['meal_type']." - ".$meal['quantity'];
						}
					//Email to spoc
					
					$mail_body = hotelBookingApproved($booking_details,$oes,'spoc');
						$this->sendAsyncEmail("sendEmail", $booking_details['email'],"$ref_no - Booking Accepted By Approver",$mail_body,"", "hotel@cotrav.co","","","");
					//Email to Employee
					foreach($oes as $oe)
					{
						$mail_body = hotelBookingApproved($booking_details,$oes,'oe',$oe["people_name"]);
						$this->sendAsyncEmail("sendEmail", $booking_details['email'],"$ref_no - Booking Accepted By Approver",$mail_body,"", "hotel@cotrav.co","","","");
					}
					
					//SMS to Spoc
					$sms_spoc = "Dear ".$booking_details['user_name'].",\n\nYour Meal Booking is accepted by your approver.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: ".date('d M Y',strtotime($booking_details['arrival_datetime'])).$meal_booking_quant_time."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $sms_spoc);					
					
						
					
					//sms to taxivaxi
					$m = "New Meal Booking Requested.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city'].$meal_booking_quant_time."\n\nTaxiVaxi";
					sendESMS('9881102875', $m);
						
							
					$result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');					
					$success = array('success' => "1", "error" => $quey,"response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Accept!!'.$quey);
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
			$auth_id = $this->checkApprover($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$quey = "UPDATE meal_bookings set status_approver = '2', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'";
				$query = mysqli_query($this->db,$quey);
				if($query)
				{
					$sql = mysqli_query($this->db,"select b.*,c.name `city`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid` 
					from meal_bookings `b` 
					left join cities `c` on b.city_id = c.id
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

					$sql2 = mysqli_query($this->db, "SELECT * from meal_booking_quant_time where booking_id = '$booking_id'");
						$meals = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$meals[] = $rlt2;
							}
						}
						$meal_booking_quant_time ="";

						foreach($meals as $meal)
						{
							$meal_booking_quant_time = "\n".$meal['meal_type']." - ".$meal['quantity'];
						}
					//Email to spoc
					
					$mail_body = hotelBookingApproved($booking_details,$oes,'spoc');
					$this->sendAsyncEmail("sendEmail", $booking_details['email'],"$ref_no - Booking Rejected By Approver",$mail_body,"", "hotel@cotrav.co","","","");
					//Email to Employee
					foreach($oes as $oe)
					{
						$mail_body = hotelBookingApproved($booking_details,$oes,'oe',$oe["people_name"]);
						$this->sendAsyncEmail("sendEmail", $oe['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body,"", "hotel@cotrav.co","","","");
					}
					
					//SMS to Spoc
					$sms_spoc = "Dear ".$booking_details['user_name'].",\n\nYour Meal Booking is Rejected by your approver.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city']."\nCheck-In Date: ".date('d M Y',strtotime($booking_details['arrival_datetime'])).$meal_booking_quant_time."\n\nPlease call at ".TAXIVAXI_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
					sendESMS($booking_details['user_contact'], $sms_spoc);					
					
						
					
					//sms to taxivaxi
					$m = "New Meal Booking Requested.\n\nID: ".$booking_details['reference_no']."\nArea: ".$booking_details['city'].$meal_booking_quant_time."\n\nTaxiVaxi";
					sendESMS('9881102875', $m);
					
							
					$result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');					
					$success = array('success' => "1", "error" => $quey,"response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'Could not Accept!!'.$quey);
					$this->response($this->json($response),200);
				}
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
	public function sendAsyncEmail($function_name,$to_email,$subject,$mail_body,$short_name,$from_email_id,$cc,$bcc,$file_path){
         $cmd = "php /home/taxivaxi/public_html/corporate/public_html/api/background_email.php "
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
	$api = new API;
	$api->processApi();
	
?>
