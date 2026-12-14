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
	include "updated_ct_mail_templates.php";
	
	define('BASE_IMG_PATH',"/home3/taxivaxi/public_html/corporate/public_html/images/");
	define('BASE_IMG_URL',"https://corporate.taxivaxi.com/images/");
	

	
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

		
		private function profile()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$response = array('success' => "1", 'error' => "", "response" => $operator);
			$this->response($this->json($response),200);		
		}

		private function changePassword()
		{
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}

			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			$operator_id = $operator['id'];
			
			$current_password = $this->_request['current_password'];
			$new_password = $this->_request['new_password'];
			$confirm_new_password = $this->_request['confirm_new_password'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "select id from operators where id = '$operator_id' and password = md5('$current_password')");
				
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
						$query = "UPDATE operators set password = md5('$new_password') WHERE id = $operator_id";
						mysqli_query($this->db, $query);
						if(!mysqli_error($this->db))
						{
							$result = array('message' => 'Password Changed Successfully');
							$result = array('access_token' => $token_id,'user'=>$result);
							$success = array('success' => "1", "error" => "","response"=>$result);
							$this->response($this->json($success), 200);
						}
						else
						{
							$response = array('success' => "0", 'error' => mysqli_error($this->db));
							$this->response($this->json($response),200);
						}
						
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
					/*if(filter_var($username, FILTER_VALIDATE_EMAIL))
					{*/
					
						$sql = mysqli_query($this->db, "SELECT * from operators where operator_email = '$username' AND password = '$enc_pwd'");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$operator_id = $result['id'];
							
							
							// If success everythig is good send header as "OK" and user details
							/*mysqli_query($this->db,"UPDATE admins set access_token = '$token' where id = '$admin_id'");*/
							mysqli_query($this->db,"INSERT into operator_access_tokens (operator_id, access_token) VALUES ('$operator_id', '$token')");
							if(mysqli_error($this->db))
							{
								$response = array('success' => "0", 'error' => mysqli_error($this->db));
								$this->response($this->json($response),200);
							}
							$result = array('access_token' => $token,'operator'=>$result);
							$success = array('success' => "1", "error" => "","response"=>$result);
							$this->response($this->json($success), 200);
						}
						else
						{
							if(mysqli_error($this->db))
							{
								$response = array('success' => "0", 'error' => mysqli_error($this->db));
							}
							else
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
		
		
		private function loginwithotp()
		{

			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			$username = $this->_request['username'];		
			
			
			$enc_pwd = md5($password);
			
			if($username == "vinod@taxivaxi.com"){
			    
			    $validation_code = "1234";	
			    
			}else{
			    
			    $validation_code = mt_rand(1000, 9999);	
			}
			
			
			
		
			try
			{
				// Input validations
				if(!empty($username))
				{
					/*if(filter_var($username, FILTER_VALIDATE_EMAIL))
					{*/
					
						$sql = mysqli_query($this->db, "SELECT * from operators where operator_email = '$username'");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$operator_id = $result['id'];
							
							$contact_no = $result['operator_contact'];
							
							mysqli_query($this->db, "UPDATE operators set code = '$validation_code' where operator_email = '$username'");
							
			                $template_name = "send_otp_driver_vendor"; 
                            $placeholders = [
                                'var' => $validation_code,
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => '91'.$contact_no,
                                'placeholders' => $placeholders
                            ];
                            
                            $sms_sender_id = 'COTRAV';
                            
                            
                            newsmstemplatefunction($sms_nodes,$sms_sender_id);
							
			                $result = array('validation_code' => $validation_code,'operator'=>$result);
							$success = array('success' => "1", "error" => "","response"=>$result);
							$this->response($this->json($success), 200);
						}
						else
						{
							if(mysqli_error($this->db))
							{
								$response = array('success' => "0", 'error' => mysqli_error($this->db));
							}
							else
								$response = array('success' => "0", 'error' => "Please Enter valid Username");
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
		
		private function verifyotp()
		{

			// Cross validation if the request method is POST else it will return "Not Acceptable" status
			if($this->get_request_method() != "POST")
			{
				$response = array('success' => "0", 'error' => "Method Not Acceptable");
				$this->response($this->json($response),406);	
			}
			
			$otp = $this->_request['otp'];		
			
			$username = $this->_request['username'];
			
			$token = uniqid(mt_rand(), true);
			$token = md5(uniqid(mt_rand(), true));
			
		
			try
			{
				// Input validations
				if(!empty($username))
				{
					/*if(filter_var($username, FILTER_VALIDATE_EMAIL))
					{*/
					
						$sql = mysqli_query($this->db, "SELECT * from operators where operator_email = '$username'");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$operator_id = $result['id'];
							
							$code = $result['code'];
							
							if($otp == $code){
							    mysqli_query($this->db,"INSERT into operator_access_tokens (operator_id, access_token) VALUES ('$operator_id', '$token')");
    							if(mysqli_error($this->db))
    							{
    								$response = array('success' => "0", 'error' => mysqli_error($this->db));
    								$this->response($this->json($response),200);
    							}
    							
    							
    							$result = array('access_token'=> $token,'operator'=>$result);
    							$success = array('success' => "1", "error" => "","response"=>$result);
    							$this->response($this->json($success), 200);
							}else{
							    $result = array('message'=> 'Please Enter Valid OTP');
    							$success = array('success' => "0", "error" => "","response"=>$result);
    							$this->response($this->json($success), 200);
							}
							
							
						}
						else
						{
							if(mysqli_error($this->db))
							{
								$response = array('success' => "0", 'error' => mysqli_error($this->db));
							}
							else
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
		
		private function logout()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			try
			{
				mysqli_query($this->db, "DELETE from operator_access_tokens  where access_token = '$token_id'");
				
				$response = array('success' => "1", 'error' => "", "response" => $operator);
				$this->response($this->json($response),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
			
		}

		private function home()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			$operator_id = $operator['id'];

			try
			{
				$result = array();
				$result['bk_count'] = 0;
				
				$sql = mysqli_query($this->db, "SELECT count(*) as `bk_count` from operator_bookings 
					where operator_id = '$operator_id'");
					
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				}
				
				
				$result2['invoice_amount'] = 0;
				$result2['invoice_count'] = 0;

				$result3 = array();
				$result3['un_ass_bk_count'] = 0;
				
				$sql3 = mysqli_query($this->db, "SELECT count(*) as `un_ass_bk_count` 
					from operator_bookings 
					where is_assigned=0
					and is_invoiced=0 and operator_id='$operator_id'");
				if(mysqli_num_rows($sql3) > 0)
				{
					$result3 = mysqli_fetch_array($sql3,MYSQLI_ASSOC);
				}
				
				$result = array('access_token' => $token_id,'Bookings'=>$result, 'Amount' => $result2, 'Unassigned'=>$result3,
					);
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		
		private function dashboard()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			$operator_id = $operator['id'];
			
			
			$from_date = $this->_request['from_date'];
			$to_date = $this->_request['to_date'];
			
			
			$current_date = date('Y-m-d');
            $current_month_start = date('Y-m-01');  
            $current_month_end = date('Y-m-t');    
            
            if (empty($from_date) || empty($to_date)) {
                $from_date = $current_month_start;
                $to_date = $current_month_end;
            }
			
			try
			{
				$result = array();
				
				$sql = mysqli_query($this->db, "SELECT 
                    COUNT(*) as `total_bookings`,
                    COUNT(CASE WHEN status = 'Pending' THEN 1 END) as `pending_count`,
                    COUNT(CASE WHEN status = 'Accepted' THEN 1 END) as `accepted_count`,
                    COUNT(CASE WHEN status = 'Rejected' THEN 1 END) as `rejected_count`,
                    COUNT(CASE WHEN status = 'Assigned' THEN 1 END) as `assigned_count`,
                    COUNT(CASE WHEN status = 'Billed' THEN 1 END) as `billed_count`
                FROM operator_bookings `ob`
                WHERE operator_id = '$operator_id' AND ob.created BETWEEN '$from_date' AND '$to_date'");
					
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				}
				
				
				$sql2 = mysqli_query($this->db, "
                    SELECT 
                        b.taxi_type_id, 
                        tt.name AS taxi_type_name, 
                        COUNT(*) AS taxi_type_count
                    FROM operator_bookings ob
                    LEFT JOIN bookings b ON b.id = ob.booking_id
                    LEFT JOIN taxi_types tt ON b.taxi_type_id = tt.id
                    WHERE ob.operator_id = '$operator_id' AND ob.created BETWEEN '$from_date' AND '$to_date'
                    GROUP BY b.taxi_type_id, tt.name
                ");
                
                if(mysqli_num_rows($sql2) > 0)
                {
                    $result2 = [];
                    while ($row = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        // Skip results where taxi_type_id or taxi_type_name is NULL
                        if ($row['taxi_type_id'] !== NULL && $row['taxi_type_name'] !== NULL) {
                            $result2[] = [
                                'taxi_type_id' => $row['taxi_type_id'],
                                'taxi_type_name' => $row['taxi_type_name'],
                                'taxi_type_count' => $row['taxi_type_count']
                            ];
                        }
                    }
                }
                
                $sql3 = mysqli_query($this->db, "
                    SELECT 
                        b.tour_type, 
                        CASE
                            WHEN b.tour_type = '0' THEN 'Radio'
                            WHEN b.tour_type = '1' THEN 'Local'
                            WHEN b.tour_type = '2' THEN 'Outstation' 
                        END AS `trip_type`,
                        COUNT(*) AS trip_count
                    FROM operator_bookings ob
                    LEFT JOIN bookings b ON b.id = ob.booking_id
                    WHERE ob.operator_id = '$operator_id' AND ob.created BETWEEN '$from_date' AND '$to_date'
                    GROUP BY b.tour_type
                ");
                
                if(mysqli_num_rows($sql3) > 0)
                {
                    $result3 = [];
                    while ($row = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        // Store each result with tour_type and the human-readable trip_type
                        if ($row['tour_type'] !== NULL && $row['trip_type'] !== NULL) {
                            $result3[] = [
                                'tour_type' => $row['tour_type'],
                                'trip_type' => $row['trip_type'],
                                'trip_count' => $row['trip_count']
                            ];
                        }
                    }
                }

            $result = array('access_token' => $token_id,'Bookings'=>$result, 'TaxiType' => $result2, 'TripType'=>$result3);
				$success = array('success' => "1", "error" => "","response"=>$result);
				$this->response($this->json($success), 200);
			}
			catch(Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function forgotPassword()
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
					/*if(filter_var($username, FILTER_VALIDATE_EMAIL))
					{*/
					
						$sql = mysqli_query($this->db, "SELECT * from operators where username = '$username' LIMIT 1");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$operator_id = $result['id'];
							
							// If success everythig is good send header as "OK" and operator details
							$tpassword = $result['password'];
							mysqli_query($this->db, "UPDATE operators set old_password = '$tpassword' where username = '$username'");
							mysqli_query($this->db, "UPDATE operators set password = '$enc_pwd' where username = '$username'");

							$details['name'] = $result['operator_name'];
							$details['password'] = $password;

							$mail_body = forgotPasswordMail($details);
							sendEmail($result['username'],"Password Reset!!",$mail_body);				

							$result = array('access_token' => $token,'operator'=>$result);
							$success = array('success' => "1", "error" => "","response"=>$result);
							$this->response($this->json($success), 200);
						}
						else
						{
							$response = array('success' => "0", 'error' => "Wrong username!!");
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


		private function getRateByCityAndTaxi()
		{
			$token_id = $this->_request['access_token'];	
			$employee_id = $this->checkEmployee($token_id);

			$city_id = $this->_request['city_id'];
			$taxi_type_id = $this->_request['taxi_type_id'];
			$operator_id = $this->_request['operator_id'];
			$tour_type = $this->_request['tour_type'];
			
			try
			{
				$sql = mysqli_query($this->db, "select * from operator_rates  where city_id='$city_id' and taxi_type_id='$taxi_type_id' and operator_id='$operator_id' and tour_type = '$tour_type'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Packages'=>$result);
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

		private function getBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			$type = $this->_request['type'];
			
			$operator_id = $operator['id'];
			
			//echo $operator_id; 
			
			try
			{
				$query = "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`
				from bookings `b`
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where ob.operator_id = '$operator_id'";
				
				switch($type)
				{
					case '1':  //Active (Unassigned)
					{
						$query .= " and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and ob.is_assigned = 0 and ob.is_rejected = 0 order by pickup_datetime asc";
						break;
					}
					case '2': //Active (Assigned)
					{
						$query .= " and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and ob.is_assigned = 1 order by pickup_datetime asc";
						break;
					}
					case '3': //Archived (Unassigned)
					{
						$query .= " and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime and ob.is_assigned = 0 and ob.is_rejected = 0 order by pickup_datetime asc";
						break;
					}
					case '4': //Archived (Assigned)
					{
						$query .= " and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime and ob.is_assigned = 1 order by pickup_datetime asc";
						break;
					}
					case '5':
					{
						$query .= " and ob.is_rejected = 1 order by pickup_datetime asc";
						break;
					}
				}
				//This query to be used
				$sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				/*$api_url = "http://taxivaxi.in/business/api/viewBookingTaxivaxi";
				
				//$data['server_token'] = "X_LO36fxO79F3U7qfRVKn2FM-A_VJxz3Mqz_edr7";
				$data['booking_id'] = $booking_id;
				
				$api_url = sprintf("%s?%s", $api_url, http_build_query($data));
				$curl = curl_init();
				curl_setopt($curl, CURLOPT_URL, $api_url);
    			curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);

    			$res = curl_exec($curl);
    			curl_close($curl);*/
    			
    			
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => "No Result Found");
					$this->response($this->json($response),200);
				}
				$result = array('access_token' => $token_id,'Bookings'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getNewBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			
			//echo $operator_id; 
			
			try
			{
				$query = "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`,
				CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`,
                r.package_name `rate_name`
				from bookings `b`
				left join rates `r` on b.rate_id = r.id
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where ob.operator_id = '$operator_id' and NOW() < b.pickup_datetime and ob.is_assigned = 0 and ob.is_rejected = 0 order by pickup_datetime asc";
				
				$sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
				$result = array('access_token' => $token_id,'Bookings'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getUpcomingBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			
			//echo $operator_id; 
			
			try
			{
				$query = "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`,
				CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`,
                r.package_name `rate_name`
				from bookings `b`
				left join rates `r` on b.rate_id = r.id
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where ob.operator_id = '$operator_id' and NOW() < b.pickup_datetime and (ob.is_assigned = 1 OR ob.is_assigned = 0) and ob.is_rejected = 0 order by pickup_datetime asc";
				
				$sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
				$result = array('access_token' => $token_id,'Bookings'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		
		private function getCurrentBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			
			//echo $operator_id; 
			
			try
			{
			    
			    $query = "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`,
			    CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`,
                r.package_name `rate_name`
			    from bookings `b`
			    left join rates `r` on b.rate_id = r.id
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where ob.operator_id = '$operator_id' and NOW() > b.pickup_datetime 
				AND NOW() < (CASE
                    WHEN b.tour_type = '0' THEN DATE_ADD(b.pickup_datetime, INTERVAL 8 HOUR)
                    WHEN b.tour_type = '1' THEN DATE_ADD(b.pickup_datetime, INTERVAL 20 HOUR)
                    WHEN b.tour_type = '2' THEN DATE_ADD(b.pickup_datetime, INTERVAL (b.days * 24) HOUR)
                END)
				and ob.is_assigned = 1 and ob.is_rejected = 0 order by pickup_datetime asc";
				
				
			
				
				$sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
				$result = array('access_token' => $token_id,'Bookings'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getCompletedBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			
			//echo $operator_id; 
			
			try
			{
			    
			    $query = "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`,
			    CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`,
                r.package_name `rate_name`
			    from bookings `b`
			    left join rates `r` on b.rate_id = r.id
			    left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where ob.operator_id = '$operator_id'
				AND NOW() > (CASE
                    WHEN b.tour_type = '0' THEN DATE_ADD(b.pickup_datetime, INTERVAL 8 HOUR)
                    WHEN b.tour_type = '1' THEN DATE_ADD(b.pickup_datetime, INTERVAL 20 HOUR)
                    WHEN b.tour_type = '2' THEN DATE_ADD(b.pickup_datetime, INTERVAL (b.days * 24) HOUR)
                END)
				and ob.is_assigned = 1 and ob.is_rejected = 0 order by pickup_datetime asc";
				
				
			
				
				$sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
				$result = array('access_token' => $token_id,'Bookings'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getCancelledBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			
			//echo $operator_id; 
			
			try
			{
			    
			    $query = "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`,
			    CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`,
                r.package_name `rate_name`
			    from bookings `b`
			    left join rates `r` on b.rate_id = r.id
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where ob.operator_id = '$operator_id' and ob.is_rejected = 1 order by pickup_datetime asc";
				
				
			    $sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
				$result = array('access_token' => $token_id,'Bookings'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getArchievedBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			
			//echo $operator_id; 
			
			try
			{
			    
			    $query = "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`,
			    CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`,
                 r.package_name `rate_name`
			    from bookings `b`
			    left join rates `r` on b.rate_id = r.id
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where ob.operator_id = '$operator_id' and NOW() > b.pickup_datetime and ob.is_assigned = 0 and ob.is_rejected = 0 order by pickup_datetime asc";
				
				
			
				
				$sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
				$result = array('access_token' => $token_id,'Bookings'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success),200);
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
			$operator = $this->getOperator($token_id);
			$operator_id = $operator['id'];
			
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.id `booking_id`, b.reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, b.trip_status, b.tour_type, b.duty_slip, c.name `city_name`, r.package_name,
				CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`
				from bookings `b` 
				inner join rates `r` on b.rate_id = r.id 
				inner join cities `c` on b.city_id = c.id 
				where b.operator_id = '$operator_id' and b.is_assign = 1 and b.is_invoice = 0 and b.duty_slip = '' order by b.pickup_datetime desc LIMIT 100");
				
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
						
						$sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
						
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
		
		private function uploadDutySlip()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			$operator_id = $operator['id'];
			$booking_id = $this->_request['booking_id'];
			
			// Request Parameters 
			$img_string = $this->_request['img_string'];
			$img_ext = $this->_request['img_ext'];
			
			try
			{
				$img_name = $this->save_image($img_string,$img_ext,'duty_slips/operators',$booking_id);
				$img_url = BASE_IMG_URL."duty_slips/operators/".$img_name;
				$query = "UPDATE bookings set duty_slip_operator = '$img_url' where id = '$booking_id'";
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
		
		private function getBookingDetail()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			$booking_id = $this->_request['booking_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.*,  c.name `pickup_city`,
					r.package_name `package_name`, r.kms, r.hours,oi.created `invoice_date`,
					tm.name `taxi_model_name`, t.reg_no, tt.name `taxi_type_name`,ob.status `status_operator`,ob.driver_id,ob.driver_name,ob.driver_contact,ob.driver_id,ob.taxi_id,ob.created `operator_assign_time`,ob.assign_time `driver_assigned_by_operator_time`,
					CASE
                        WHEN b.tour_type = '0' THEN 'Radio'
                        WHEN b.tour_type = '1' THEN 'Local'
                        WHEN b.tour_type = '2' THEN 'Outstation' 
                    END AS `trip`
					from bookings `b` 
					left join operator_bookings `ob` on b.id = ob.booking_id
					left join operator_invoices `oi` on ob.id = oi.booking_id
					left join rates `r` on b.rate_id = r.id  
					left join cities `c` on b.city_id = c.id
					left join operator_taxis `t` on ob.taxi_id = t.id
					left join taxi_models `tm` on t.taxi_model_id = tm.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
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
		
		private function acceptBooking()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE operator_bookings set is_accepted = '1', accept_time = now(), status = 'Accepted' where booking_id = '$booking_id'");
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

		private function rejectBooking()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			$booking_id = $this->_request['booking_id'];
			try
			{
				$query = mysqli_query($this->db,"UPDATE operator_bookings set is_rejected = '1', reject_time = now(), status = 'Rejected' where booking_id = '$booking_id'");
				if($query)
				{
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
		
		private function assignBooking()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			//$operator_branch_id = $operator['id'];
			$operator_id = $operator['id'];
			$operator_contact = $operator['operator_contact'];
			$operator_name = $operator['operator_name'];
			$operator_email = $operator['operator_email'];

			$booking_id = $this->_request['booking_id'];  
			$driver_id = $this->_request['driver_id'];
			$driver_name = $this->_request['driver_name'];
			$driver_contact = $this->_request['driver_contact'];

			$taxi_id = $this->_request['taxi_id'];
			$taxi_type_id = $this->_request['taxi_type_id'];
			$taxi_model_id = $this->_request['taxi_model_id'];
			$taxi_reg_no = $this->_request['taxi_reg_no'];
			//$taxi_model = $this->_request['taxi_model'];
			
			
				

			try
			{
				if(!$taxi_id)
				{
					$taxi_id = $this->_addTaxi($operator_id,$taxi_reg_no,$taxi_model_id,$taxi_type_id);
				}
				if(!$driver_id)
				{
					$driver_id = $this->_addDriver($operator_id,$driver_name,$driver_contact);	
				}
				
					
				
				/*if(!$taxi_id || !$driver_id)
				{
					$response = array('success' => "0", 'error' => 'Could not Assign!!');
					$this->response($this->json($response),200);
				}*/
				
				mysqli_query($this->db, "UPDATE operator_bookings set driver_id = '$driver_id', driver_name = '$driver_name', driver_contact = '$driver_contact', taxi_id = '$taxi_id', taxi_reg_no = '$taxi_reg_no', is_assigned = 1, status = 'Assigned', assign_time = now() WHERE booking_id = '$booking_id'");
				
				
					
				mysqli_query($this->db,"UPDATE bookings set driver_name = '$driver_name',
				driver_contact='$driver_contact', operator_id = '$operator_id', operator_name = '$operator_name',
				operator_contact = '$operator_contact', operator_email = '$operator_email',
				taxi_model_id = '$taxi_model_id', taxi_reg_no = '$taxi_reg_no', is_assign = 1,
				status_auth_taxivaxi = 3, status = 'Assigned' , assign_date=now()
				where id = '$booking_id'");
				
				

				if(!mysqli_error($this->db))
				{
					//Insert Assign Log
					mysqli_query($this->db, "INSERT INTO taxi_assign_log(booking_id,user_id,driver_id,taxi_id,assigned_by) VALUES ('$booking_id','$operator_id','$driver_id','$taxi_id','operator')");
					
					$sqlb = mysqli_query($this->db, "SELECT 
						b.*, 
						r.package_name, 
						tm.name `taxi_model_namee`,
						a.contact_name `tcs_name`, a.contact_no `tcs_no` , a.notification_to_passengers, a.taxivaxi_loc_ot_number, ssi.sender_id `sms_sender_id`
						from bookings `b` 
						left join rates `r` on b.rate_id = r.id 
						left join taxi_models `tm`on b.taxi_model_id = tm.id 
						left join admins `a` on b.admin_id = a.id
						left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");
					$resultb = mysqli_fetch_array($sqlb,MYSQLI_ASSOC);
					
					
					$admin_id = $resultb['admin_id'];
					$sms_sender_id = $resultb['sms_sender_id'];
					$sms_sender_name = 'TaxiVaxi';
					//Shall be replaced with proper Sender Name from the Database Later
					if($sms_sender_id == 'TLPARO')
					{
						$sms_sender_name = 'TravelParo'; 
						$send_email = 0;
					}
					
					//For sms to tcs
					$booking_details['tcs_name'] = $resultb['tcs_name'];
					$booking_details['tcs_no'] = $resultb['tcs_no'];
					$notification_to_passengers = $resultb['notification_to_passengers'];
					
					//Generete common varialble for email
					// $pickup_datetime = date();
					$booking_details['id'] = $resultb['id'];
					$booking_details['reference_no'] = $resultb['reference_no'];
					$booking_details['pickup_location'] = $resultb['pickup_location'];
					$booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
					$pickup_datetime = date('d M Y h:i A',strtotime($booking_details['pickup_datetime']));
					$booking_details['taxivaxi_number'] = $resultb['taxivaxi_loc_ot_number'];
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
						$booking_details['taxi_model_name'] = 'Sedan';
					}
					else
					{
						$booking_details['taxi_model_name'] = $resultb['taxi_model_namee'];	
					}
					
					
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
						where pb.booking_id = '$booking_id' ORDER BY pb.id");
					$employee_details = '';
					$oes = array();
					$i=0;
					$oe_names = "";
					while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))
					{
						$e_id = $resultt['people_cid'];
						$n = $resultt['people_name'];
						$c = $resultt['people_contact'];
						$e = $resultt['people_email'];
						$oes[] = $resultt;
						if($i == 0)
							$oe_names .= $resultt['people_name'];
						else
							$oe_names .= ', '.$resultt['people_name'];
						$employee_details = $employee_details.'Employee Id          : '.$e_id.'<br>Name          : '.$n.'<br>Contact No          : '.$c.'<br>Email          : '.$e.'<br><br>';
						$i++;
					}
                    
					$booking_details['booking_id'] = $booking_details['reference_no'];

		            //Communicate to spoc
					/*$mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);
					sendEmail($booking_details['email'],$booking_details['reference_no']." - ".$company_name." Booking Assigned Successfully!!",$mail_body);*/
					
    				// 	$response = array('success' => "0", 'error' =>$oes);
    				// 	$this->response($this->json($response),200);
					
					$email_content_details = $this->getEmailContentData($admin_id);
					
					$mail_body = cttaxiBookingAssigned($booking_details,$user_details,$employee_details,$oes,'spoc','',$email_content_details);
					
					sendCotravEmail($booking_details['email'],$booking_details['reference_no']." - Booking Assigned Successfully!!",$mail_body);
					
		            


		            //Communicate to all employees
		            
		           
					if($notification_to_passengers == '1')
					{
						foreach($oes as $oe)
						{	
							
							$mail_body = cttaxiBookingAssigned($booking_details,$user_details,$employee_details,$oes,'oe',$oe['people_name'],$email_content_details);
								sendCotravEmail($booking_details['email'],$booking_details['reference_no']." - Booking Assigned Successfully!!",$mail_body);
			            }
					}
					 
					//SMS to SPOC
		           
		            /*$m = "Dear ".$booking_details["name"]."\n\nThe car and driver has been allocated to your booking with Id ".$booking_details["booking_id"].". The details are:\n\nBooking Id:".$booking_details["booking_id"]."\nPickup From:".$booking_details["pickup_location"]."\nPickup on:".$pickup_datetime."\nCar:".$booking_details["taxi_model_name"]."\nCar No.:".$booking_details["taxi_reg_no"]."\nDriver:".$booking_details["driver_name"]."\nDriver Mob:".$booking_details["driver_contact"]."\nPassenger:".$oe_names."\n\nFor any assistance, please call us at ".TAXIVAXI_NUMBER."\n\nRegards\nTaxiVaxi Corporate";*/
		            
		            $m = "Dear ".$booking_details["name"]."\n\nYour Booking ID ".$booking_details["booking_id"]." is confirmed.\n\nPickup From: ".$booking_details["pickup_location"]."\nPickup on: ".$pickup_datetime."\nCar: ".$booking_details["taxi_model_name"]." (".$booking_details["taxi_reg_no"].")\nDriver: ".$booking_details["driver_name"]." (".$booking_details["driver_contact"].")\nPassenger: ".$oe_names."\n\nFor any assistance, please call us at ".$booking_details['taxivaxi_number']."\n\n$sms_sender_name";
		            
					sendESMS($booking_details['user_contact'], $m, $sms_sender_id);
					//sendESMS('9881102875', $m, $sms_sender_id);

					
					if($notification_to_passengers == '1')
					{
						foreach($oes as $oe)
						{	
							/*$m = "Dear ".$oe["people_name"]."\n\nThe car and driver has been allocated to your booking with Id ".$booking_details["booking_id"].". The details are:\n\nBooking Id:".$booking_details["booking_id"]."\nPickup From:".$booking_details["pickup_location"]."\nPickup on:".$pickup_datetime."\nCar:".$booking_details["taxi_model_name"]."\nCar No.:".$booking_details["taxi_reg_no"]."\nDriver:".$booking_details["driver_name"]."\nDriver Mob:".$booking_details["driver_contact"]."\n\nFor any assistance, please call us at ".TAXIVAXI_NUMBER."\n\nRegards\nTaxiVaxi Corporate";*/
							$m = "Dear ".$oe["people_name"]."\n\nYour Booking ID ".$booking_details["booking_id"]." is confirmed.\n\nPickup From: ".$booking_details["pickup_location"]."\nPickup on: ".$pickup_datetime."\nCar: ".$booking_details["taxi_model_name"]." (".$booking_details["taxi_reg_no"].")\nDriver: ".$booking_details["driver_name"]." (".$booking_details["driver_contact"].")\n\nFor any assistance, please call us at ".$booking_details['taxivaxi_number']."\n\nRegards\n$sms_sender_name";
							sendESMS($oe['people_contact'], $m, $sms_sender_id);
			            }
					}
					
					//SMS to driver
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

					/*$m = "Booking from TaxiVaxi.\nBooking Id: ".$booking_details['reference_no']."\nCar Type: ".$booking_details['taxi_model_name']."\nFrom: ".$booking_details['pickup_location']."\nTime: ".date('d M Y - h:i a', strtotime($resultb['pickup_datetime']))."\nGuest: ".$oes[0]['people_name']."-".$oes[0]['people_contact']."\n\nCarry Duty Slip and put the booking Id. Report 15 mins before time.\n\nRegards\nTaxiVaxi";*/
					sendESMS($driver_contact, $m);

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
		
		private function getAllTaxis()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			
			//echo $operator_id; 
			
			try
			{
				$query = "SELECT t.*,tt.name `taxi_type`,tm.name `taxi_model`
				from operator_taxis `t`
				left join taxi_types `tt` on t.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where t.operator_id = '$operator_id'";
				
				//This query to be used
				$sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "0", 'error' => "No Result Found");
					$this->response($this->json($response),200);
				}
				$result = array('access_token' => $token_id,'Taxis'=>$result);
				$success = array('success' => "1", "error" => "","response"=> $result);
				$this->response($this->json($success),200);
			} 
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function _addTaxi($operator_id,$taxi_reg_no,$taxi_model_id,$taxi_type_id)
		{
			$taxi_id = 0;
			/*$sql = mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id') ON DUPLICATE KEY UPDATE taxi_model_id='$taxi_model_id'");*/
			$sql = mysqli_query($this->db, "SELECT id from operator_taxis where operator_id = '$operator_id' and reg_no = '$taxi_reg_no'and taxi_model_id = '$taxi_model_id'");
			if(mysqli_num_rows($sql) > 0)
			{
				$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$taxi_id = $rlt['id'];
				mysqli_query($this->db, "UPDATE operator_taxis set taxi_model_id = '$taxi_model_id' WHERE id = '$taxi_id'");
			}
			else
			{
				mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id')");
				$taxi_id = mysqli_insert_id($this->db);
			}
			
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
		
		public function getOperator($token_id)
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
				$sql = mysqli_query($this->db, "SELECT o.* from operators `o` inner join operator_access_tokens `oat` on oat.operator_id = o.id where oat.access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$operator = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					return $operator;
				}
				else
				{
					$response = array('success' => "0", 'error' => "Access Token Invalid");
					$this->response($this->json($response),200);
				}
			}
		}
		
		private function getTaxiModelsByBookingId()
		{
			$token_id = $this->_request['access_token'];
			$booking_id = $this->_request['booking_id'];
			
			try
			{
				$sqlt = mysqli_query($this->db, "select b.taxi_type_id,tt.name `taxi_type` from bookings `b` left join taxi_types `tt` on b.taxi_type_id = tt.id where b.id='$booking_id'");
				$rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
				$taxi_type_id = $rltt['taxi_type_id'];
				$taxi_type = $rltt['taxi_type'];

				if($taxi_type_id)
				{
					$sql = mysqli_query($this->db, "SELECT * from taxi_models where taxi_type_id = '$taxi_type_id'");
					if(mysqli_num_rows($sql) > 0)
					{
						$result = array();
						while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
						{
							
							array_push($result, $rlt);
							// $result[] = $rlt;
						}
						$result = array('access_token' => $token_id, 'taxi_type' =>$taxi_type, 'taxi_type_id' => $taxi_type_id, 'TaxiModels'=>$result);
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					} 
					else
					{
						$response = array('success' => "0", 'error' => 'No Taxi Model Found');
						$this->response($this->json($response),200);
					}
				}
				else
				{
					$sql = mysqli_query($this->db, "select * from taxi_models");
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
		
		private function getTaxis()
		{
			$token_id = $this->_request['access_token'];
			$operator = $this->getOperator($token_id);
			$booking_id = $this->_request['booking_id'];
			
			$operator_id = $operator['id'];
			
			try
			{
				$sqlt = mysqli_query($this->db, "select b.taxi_type_id,tt.name `taxi_type` from bookings `b` left join taxi_types `tt` on b.taxi_type_id = tt.id where b.id='$booking_id'");
				$rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
				$taxi_type_id = $rltt['taxi_type_id'];
				$taxi_type = $rltt['taxi_type'];

				if($taxi_type_id)
				{
					$sql = mysqli_query($this->db, "SELECT * from operator_taxis where taxi_type_id = '$taxi_type_id' and operator_id = '$operator_id'");
					
					if(mysqli_num_rows($sql) > 0)
					{
						$result = array();
						while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
						{
							
							array_push($result, $rlt);
							// $result[] = $rlt;
						}
						$result = array('access_token' => $token_id, 'Taxis'=>$result);
						$success = array('success' => "1", "error" => "","response"=> $result);
						$this->response($this->json($success), 200);
					} 
					else
					{
						$response = array('success' => "0", 'error' => 'No Result Found');
						$this->response($this->json($response),200);
					}
				}
				else
				{
					$sql = mysqli_query($this->db, "select * from operator_taxis WHERE operator_id = '$operator_id'");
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
						$response = array('success' => "0", 'error' => 'No Result Found');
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

		private function getAllTaxiModels()
		{
			$token_id = $this->_request['access_token'];
			$operator = $this->getOperator($token_id);
		
			$operator_id = $operator['id'];
			
			try
			{
				$sql = mysqli_query($this->db, "select tm.*,tt.name `taxi_type` from taxi_models `tm` left join taxi_types `tt` on tm.taxi_type_id = tt.id");
				
				
					
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						
						array_push($result, $rlt);
						// $result[] = $rlt;
					}
					$result = array('access_token' => $token_id, 'TaxiModels'=>$result);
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
		
		private function getTaxiDetail()
		{
			//$token_id = $this->_request['access_token'];
			//$operator = $this->getOperator($token_id);
			$taxi_id = $this->_request['taxi_id'];
			
			//$operator_id = $operator['id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT t.*,tm.name `taxi_model_name` from operator_taxis `t` inner join taxi_models `tm` on tm.id = t.taxi_model_id where t.id = '$taxi_id'");
					
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$result = array('Taxi'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				} 
				else
				{
					$response = array('success' => "0", 'error' => 'Taxi Not Found');
					$this->response($this->json($response),200);
				}
				
			}
			catch (Exception $e) 
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
		
		private function getDrivers()
		{
			$token_id = $this->_request['access_token'];
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from operator_drivers where operator_id = '$operator_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						
						array_push($result, $rlt);
						// $result[] = $rlt;
					}
					$result = array('access_token' => $token_id, 'Drivers'=>$result);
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

		private function getDriverBookings()
		{
			$token_id = $this->_request['access_token'];
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			$driver_id = $this->_request['driver_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`
				from bookings `b`
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where md5(ob.driver_id) = '$driver_id' order by b.pickup_datetime desc");
				
				$driver_name = "";
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						if(!$driver_name)
						{
							$driver_name = $rlt['driver_name'];
							$driver_contact = $rlt['driver_contact'];
						}
						array_push($result, $rlt);
						// $result[] = $rlt;
					}
					$result = array('access_token' => $token_id, 'Bookings'=>$result, 'driver_name' => $driver_name, 'driver_contact' => $driver_contact);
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
		
		private function getTaxiBookings()
		{
			$token_id = $this->_request['access_token'];
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			$taxi_id = $this->_request['taxi_id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`
				from bookings `b`
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where md5(ob.taxi_id) = '$taxi_id' order by b.pickup_datetime desc");
				
				$taxi_reg_no = "";
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						if(!$taxi_reg_no)
						{
							$taxi_reg_no = $rlt['reg_no'];
							$taxi_model = $rlt['taxi_model'];
							$taxi_type = $rlt['taxi_type'];
						}
						array_push($result, $rlt);
						// $result[] = $rlt;
					}
					$result = array('access_token' => $token_id, 'Bookings'=>$result, 'taxi_reg_no' => $taxi_reg_no, 'taxi_model' => $taxi_model, 'taxi_type' => $taxi_type);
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
		
		private function getDriverDetail()
		{
			//$token_id = $this->_request['access_token'];
			//$operator = $this->getOperator($token_id);
			$driver_id = $this->_request['driver_id'];
			
			//$operator_id = $operator['id'];
			
			try
			{
				$sql = mysqli_query($this->db, "SELECT * from operator_drivers where id = '$driver_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
					$result = array('Driver'=>$result);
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
		
		private function getAllOperatorRates()
		{
			$token_id = $this->_request['access_token'];
			$user = $this->_request['user'];
			
			try
			{
				if($user == 'Operator')
				{
					$operator = $this->getOperator($token_id);
					$operator_id = $operator['id'];
					
					$sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type` FROM operator_rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id WHERE r.operator_id='$operator_id' ");
				}
				elseif($user == 'Taxivaxi')
				{
					$admin_id = '';
					$sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, o.operator_name FROM operator_rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id left join operators `o` on r.operator_id = o.id");
				}

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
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
		
		private function getOperatorBookingReport()
		{
			$token_id = $this->_request['access_token'];
			$user_type = $this->_request['user_type'];
			
			$operator_id = '';
			if($user_type == 'taxivaxi')
			{
				$auth_id = $this->checkTaxivaxiAdmin($token_id);
				$operator_id = $this->_request['operator_id'];
			}
			else
			{
				$operator = $this->getOperator($token_id);
				$operator_id = $operator['id'];
			}	
			
			
			$from_date = $this->_request['from_date'];
			$to_date = $this->_request['to_date'];
			if($to_date)
				$to_date = $to_date . " 23:59:59";
				
			
			try
			{
				$query = "SELECT b.operator_name,
					b.reference_no,b.driver_name,b.driver_contact,b.taxi_reg_no,b.operator_package,b.pickup_location,b.drop_city_name,b.booking_date,b.pickup_datetime,b.is_assign,b.assign_date,tt.name `taxi_type`,c.name `city`,b.tour_type
					from bookings `b` 
					left join operator_bookings `ob` on ob.booking_id = b.id 
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					left join cities `c` on ob.city_id = c.id
					where b.operator_id = '$operator_id'";
					
				if($from_date)
				{
					$query .= " and b.pickup_datetime between '$from_date' and now()";
				}
				if($from_date && $to_date)
				{
					$query .= " and b.pickup_datetime between '$from_date' and '$to_date'";
				}
				
				if($is_invoice)  //For invoice report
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
						$booking_datetime = $rlt['created'];
						$booking_date = explode(' ',$booking_datetime)[0];
						$booking_time = explode(' ',$booking_datetime)[1];
						$pickup_datetime = $rlt['pickup_datetime'];
						$pickup_date = explode(' ',$pickup_datetime)[0];
						$pickup_time = explode(' ',$pickup_datetime)[1];
						$assign_datetime = $rlt['assign_date'];
						
						$rlt2 = array();
						$rlt2['Operator Name'] = $rlt['operator_name'];
						$rlt2['Booking ID'] = $rlt['reference_no'];
						switch($rlt['tour_type'])
						{
							case '0':
							{
								$rlt2['Tour Type'] = 'Radio';
								break;
							}
							case '1':
							{
								$rlt2['Tour Type'] = 'Local';
								break;
							}
							case '2':
							{
								$rlt2['Tour Type'] = 'Outstation';
								break;
							}
						}
						$rlt2['Vehicle Type'] = $rlt['taxi_type'];
						$rlt2['Package Name'] = $rlt['operator_package'];
						$rlt2['Pickup Location'] = $rlt['pickup_location'];
						$rlt2['Drop Location'] = $rlt['drop_location'];
						$rlt2['Booking Date'] = $booking_date;
						$rlt2['Booking Time'] = $booking_time;
						$rlt2['Pickup Date'] = $pickup_date;
						$rlt2['Pickup Time'] = $pickup_time;
						
						$rlt2['Assign Date'] = "";
						$rlt2['Assign Time'] = "";
						if($assign_datetime)
						{
							$rlt2['Assign Date'] = explode(' ',$assign_datetime)[0];
							$rlt2['Assign Time'] = explode(' ',$assign_datetime)[1];
						}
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
		
		private function getAllOperatorInvoices()
		{
			$token_id = $this->_request['access_token'];
			$type = $this->_request['type'];
			$user_type = $this->_request['user_type']; 
			if($user_type == 'taxivaxi')
				$auth_id = $this->checkTaxivaxiAdmin($token_id);
			else
			{
				$operator_id = $this->getOperator($token_id);
				$operator_id = $operator['id'];
			}
				
			try
			{	
				$query = "SELECT 
						b.*, 
						c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_operator `invoice_comment_operator`, i.bill_id, i.approved_by, i.rejected_by,i.taxivaxi_approved_time,i.created `invoice_created`,bill.bill_reference_no,
						u.user_cid, u.user_name,
						a.corporate_code, a.corporate_name
						from bookings `b`
						left join user_bookings `ub` on ub.booking_id = b.id
						left join operator_invoices `i` on b.op_invoice_id = i.id
						left join users `u` on ub.user_id = u.id
						left join admins `a` on b.admin_id=a.id
						left join cities `c` on b.city_id = c.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join taxi_models `tm` on b.taxi_model_id = tm.id
						left join operator_bills `bill` on i.bill_id = bill.id
						where b.is_op_invoice = 1 and i.status = '$type'";
				
				if($operator_id)
					$query .= " and b.operator_id = '$operator_id'";
					
				$query .= " order by b.id";
				$sql = mysqli_query($this->db,$query);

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
		
		private function clearOperatorInvoice()
		{
			$token_id = $this->_request['access_token'];
			$invoice_id = $this->_request['invoice_id'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			//$approved_by = $this->_request['approved_by'];

			$query = mysqli_query($this->db,"UPDATE operator_invoices SET previous_status=status, 
				status=6, approved_by='$auth_id', taxivaxi_approved_time=now() WHERE id = '$invoice_id'");
			if(!mysqli_error($this->db))
			{
				$success = array('success' => "1", "error" => "","response"=> "Success");
				$this->response($this->json($success), 200);
			}
			else
			{
				$this->sendErrorResponse("Invoice Not Approved");
			}
			
		}
		
		public function createOperatorBill()
		{
			$token_id = $this->_request['access_token'];
			$invoice_ids = rtrim($this->_request['invoice_ids'], ",");
			$booking_ids = rtrim($this->_request['booking_ids'], ",");
			$bill_amount = $this->_request['bill_amount'];
			$service_tax = $this->_request['service_tax'];
			$tds = $this->_request['tds'];
			$bill_ref_no = mysqli_escape_string($this->db,$this->_request['bill_ref_no']);
			$bill_receipt = $this->_request['bill_receipt'];
			
			$invoice_count = count(explode(',',$invoice_ids));
			
			//$tour_type = $this->_request['tour_type'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			
			
			$bk_id = explode(",", $booking_ids)[0];
			$sql_query3 = "SELECT b.operator_id FROM bookings `b` WHERE b.id='$bk_id'";
			$sql3 = mysqli_query($this->db, $sql_query3);
			$result = mysqli_fetch_array($sql3,MYSQLI_ASSOC);
			$operator_id = $result['operator_id'];

			/*$sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM operator_invoices WHERE id IN(".$invoice_ids.")";
			$sql = mysqli_query($this->db, $sql_query2);
			$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			$sum_amount = round($result['sub_total'],2);*/

			mysqli_query($this->db, "INSERT INTO operator_bills(invoice_ids, booking_ids, bill_amount, operator_id, bill_receipt, service_tax_paid, tds, invoice_count) VALUES ('$invoice_ids', '$booking_ids', '$bill_amount', '$operator_id','$bill_receipt','$service_tax','$tds',$invoice_count)");
			$bill_id = (string)mysqli_insert_id($this->db);
			$b_id = intval($bill_id);
			if(!$bill_ref_no)
				$bill_ref_no = "OPBILL".str_pad($b_id, 4, "0", STR_PAD_LEFT);
			$sql_query = "UPDATE operator_bills SET bill_reference_no='".$bill_ref_no."' WHERE id=".$bill_id;
			$query = mysqli_query($this->db, $sql_query);

			$sql_query = "UPDATE operator_invoices SET previous_status=status, status=4, bill_id=".$bill_id.", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
			$query = mysqli_query($this->db, $sql_query);
			

			$success = array('success' => "1", "error" => "","bill_id"=>$bill_ref_no,);
			$this->response($this->json($success), 200);
		}

		public function editOperatorBill()
		{
			$token_id = $this->_request['access_token'];
			$bill_id = $this->_request['bill_id'];
			$bill_amount = $this->_request['bill_amount'];
			$service_tax = $this->_request['service_tax'];
			$tds = $this->_request['tds'];
			$bill_ref_no = mysqli_escape_string($this->db,$this->_request['bill_ref_no']);
			$bill_receipt = $this->_request['bill_receipt'];
		
			//$tour_type = $this->_request['tour_type'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			
			mysqli_query($this->db, "UPDATE operator_bills set bill_reference_no = '$bill_ref_no', bill_amount = '$bill_amount', bill_receipt =  '$bill_receipt', service_tax_paid = '$service_tax', tds = '$tds' WHERE id = '$bill_id'");
			
			$success = array('success' => "1", "error" => "","bill_id"=>$bill_ref_no,);
			$this->response($this->json($success), 200);
		}
		
		public function invoiceStatusPaid()
		{
			$token_id = $this->_request['access_token'];
			$bill_id = $this->_request['bill_id'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);

			$sql_query = "UPDATE operator_invoices SET previous_status=status, status=5, is_paid=1 WHERE bill_id = '$bill_id'";
			$query = mysqli_query($this->db, $sql_query);
			

			$success = array('success' => "1", "error" => "","response"=> $result['sub_total']);
			$this->response($this->json($success), 200);
		}
		
		public function billStatusPaid()
		{
			$token_id = $this->_request['access_token'];
			$bill_id = $this->_request['bill_id'];
			$payment_date = $this->_request['payment_date'];
			$payment_amount = $this->_request['payment_amount'];
			$payment_mode = $this->_request['payment_mode'];
			$payment_account_no = $this->_request['payment_account_no'];
			$admin_id = $this->checkTaxivaxiAdmin($token_id);

			$sql_query = "UPDATE operator_bills SET 
				is_paid=1, payment_date='$payment_date', payment_amount='$payment_amount',
				payment_mode='$payment_mode', payment_account_no='$payment_account_no'
				WHERE id='$bill_id'";
			$query = mysqli_query($this->db, $sql_query);

			$sql_query2 = "UPDATE operator_invoices SET previous_status=status, status=5, is_paid=1 WHERE bill_id = '$bill_id'";	
			
			$query2 = mysqli_query($this->db, $sql_query2);
			
			if(!mysqli_error($this->db))
			{
				$success = array('success' => "1", "error" => "","response"=> "Success");
				$this->response($this->json($success), 200);
			}
			else
			{
				$this->sendErrorResponse(mysqli_error($this->db));
			}
		}
		
		private function getAllOperatorBills()
		{
			$token_id = $this->_request['access_token'];
			$paid_status = intval($this->_request['type']);
			$user_type = $this->_request['user_type'];
			
			if($user_type == 'taxivaxi')
				$auth_id = $this->checkTaxivaxiAdmin($token_id);
			else
			{
				$operator = $this->getOperator($token_id);
				$operator_id = $operator['id'];
			}
			
	
			try
			{
				$query = '';
				if($user_type == 'operator')
				{
					$query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.is_paid='$paid_status' and b.operator_id='$operator_id'";
				}
				elseif($user_type == 'taxivaxi')
				{
					$query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.is_paid = '$paid_status'";
				}
				$sql = mysqli_query($this->db,$query);
				
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						array_push($result, $rlt);
					}
					$result = array('access_token' => $token_id,'Bills'=>$result);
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
		
		public function viewOperatorBill()
		{
			$token_id = $this->_request['access_token'];
			$bill_id = $this->_request['bill_id'];
			// $admin_id = $this->checkTaxivaxiAdmin($token_id);
			$result2= array();

			$sql = mysqli_query($this->db, "SELECT b.*,o.operator_name,o.beneficiary_name,o.beneficiary_account_no,o.service_tax_number,o.operator_address FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.id='$bill_id'");
			$result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

			//$invoice_ids = $result['invoice_ids'];
			
			$sql2 = mysqli_query($this->db, "SELECT i.*,b.reference_no FROM operator_invoices `i` left join bookings `b` on b.op_invoice_id = i.id WHERE i.bill_id = '$bill_id'");
			
			while($rlt = mysqli_fetch_array($sql2, MYSQLI_ASSOC))	
			{
				array_push($result2, $rlt);		
			}

			$result_s = array('access_token' => $token_id,'Bill'=>$result, 'Invoices' => $result2);
			$success = array('success' => "1", "error" => "","response"=> $result_s);
			$this->response($this->json($success), 200);
		}
		
		private function addOperatorAccount()
	    {
	        $access_token = $this->_request['access_token'];
	        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
	        
	        $operator_id = mysqli_escape_string($this->db, $this->_request['operator_id']);
	        $beneficiary_name = mysqli_escape_string($this->db, $this->_request['beneficiary_name']);
	        $beneficiary_account_no = mysqli_escape_string($this->db, $this->_request['beneficiary_account_no']);
	        $bank_name = mysqli_escape_string($this->db, $this->_request['bank_name']);
	        $ifsc_code = mysqli_escape_string($this->db, $this->_request['ifsc_code']);
	        $is_verified = mysqli_escape_string($this->db, $this->_request['is_verified']);
	        

	        $query = "INSERT INTO operator_accounts (operator_id, beneficiary_name, beneficiary_account_no, bank_name, ifsc_code, is_verified, added_by) VALUES ('$operator_id','$beneficiary_name', '$beneficiary_account_no','$bank_name', '$ifsc_code','$is_verified', '$taxivaxi_user_id')";
			
			//$this->sendErrorResponse($query);
			
	        mysqli_query($this->db, $query);

	        
	        $account_id = mysqli_insert_id($this->db);
	        if (!$account_id) 
	        {
	            $this->sendErrorResponse(mysqli_error($this->db));
	        } 
	        else 
	        {
	        	$sql = mysqli_query($this->db, "UPDATE operators SET beneficiary_name = '$beneficiary_name', beneficiary_account_no = '$beneficiary_account_no', bank_name = '$bank_name', ifsc_code = '$ifsc_code' WHERE id = '$operator_id' ");
	            $this->sendSuccessResponse('response', array(), "Operator Account Added Successfully", $access_token);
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
		
		
		public function checkHotelAdmin($token_id)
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
				$sql = mysqli_query($this->db, "select hotel_id from hotel_access_tokens where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$user = mysqli_fetch_array($sql,MYSQLI_ASSOC);
					$user_id = $user['hotel_id'];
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
			$output_path = BASE_IMG_PATH.$folder_name."/".$img_name;
			$output = base64_to_image($base64_string,$output_path);
			return $img_name; //return image name to save in database
		}
		
		private function sendErrorResponse($error_msg)
		{
			$response = array('success' => "0", 'error' => $error_msg);
			$this->response($this->json($response),200);
		}
		
		private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token)
		{
			if($resultArrLabel != '')
				$result = array('access_token' => $access_token,"$resultArrLabel" => $resultArr,'message' => $success_msg);
			else
				$result = array('access_token' => $access_token,'message' => $success_msg);
			$success = array('success' => "1", "error" => "","response"=> $result);
			$this->response($this->json($success), 200);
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
		
		
		private function getEmailContentData($admin_id){
            $email_content = mysqli_query($this->db, "SELECT * FROM admin_email_customize where admin_id=76");
            $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
        
            return $email_content_details;
        }
        
        
        private function viewHotelBooking() {
            $token_id = $this->_request['access_token'];
            // $auth_id = $this->checkTaxivaxiAdmin($token_id);
            $booking_id = $this->_request['booking_id'];
            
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
    					left join users `u` on b.user_id = u.id
    					left join hotel_invoice `i` on b.invoice_id = i.id
    					left join room_types `rt` on b.room_type = rt.id
    					left join room_types `rt2` on b.room_type_2 = rt2.id
    					left join room_types `rt3` on b.assigned_room_type = rt3.name
    					left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
    					left join admins `a` on b.admin_id = a.id
    					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
    					left join `groups` `g` on b.group_id = g.id
    
        				left join group_authenticater `ga` on ga.id = g.authenticater_id
    
        				left join subgroups `sg` on b.subgroup_id = sg.id
    
        				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
    					left join bills on i.bill_id = bills.id
    					
    					where  b.id = '$booking_id'");
    
                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    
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
        
        
        // private function hotellogin() {
        //     // Cross validation if the request method is POST else it will return "Not Acceptable" status
    
        //     if ($this->get_request_method() != "POST") {
        //         $response = array(
        //             'success' => "0",
        //             'error' => "Method Not Acceptable"
        //         );
        //         $this->response($this->json($response), 406);
        //     }
    
        //     $contact_no = $this->_request['contact_no'];
            
        //     $http_user_agent = $this->_request['http_user_agent'];
        //     $ip = $this->_request['ip'];
            
        //     $validation_code = mt_rand(1000, 9999);
    
        //     //Temporary
        //     $validation_code = 1234;
    
    
            
    
        //     $token = uniqid(mt_rand(), true);
        //     $token = md5(uniqid(mt_rand(), true));
    
        //     try {
        //         // Input validations
        //         if (!empty($contact_no)) {
                    
    
        //                 $query = "SELECT * from hotels where hotel_contact = '$contact_no' LIMIT 1";
        //                 $sql = mysqli_query($this->db, $query);
    
        //                 //$response = array('success' => "0", 'error' => mysqli_error($this->db));
        //                 //$this->response($this->json($response), 200);
    
        //                 if (mysqli_num_rows($sql) > 0) {
        //                     $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        //                     $hotel_id = $result['id'];
    
        //                   // If success everythig is good send header as "OK" and user details
        //                     mysqli_query($this->db, "INSERT into hotel_access_tokens (hotel_id, access_token, contact_no) VALUES ('$hotel_id', '$token','$contact_no')");
        //                     //mysqli_query($this->db, "SET SESSION `@user_type` = 'taxivaxi', `@user_id`='$user_id'");
                            
                            
                            
        //                     $result['validation_code'] = $validation_code;
                        
        //                     $result = array('access_token' => $token, 'user' => $result);
        //                     $success = array('success' => "1", "error" => "", "response" => $result);
        //                     $this->response($this->json($success), 200);
        //                 } else {
        //                     $response = array('success' => "0", 'error' => "Invalid Contact No");
        //                     $this->response($this->json($response), 200);
        //                 }
                    
        //         } else {
        //             $response = array('success' => "0", "error" => "Please Enter Contact No");
        //             $this->response($this->json($response), 200);
        //         }
        //     } catch (Exception $e) {
        //         $response = array('success' => "0", 'error' => $e->getMessage());
        //         $this->response($this->json($response), 406);
        //     }
    
        //     // If invalid inputs "Bad Request" status message and reason
        //     $response = array('success' => "0", "error" => "Please Enter Contact No");
        //     $this->response($this->json($response), 200);
        // }
        
        
        private function hotellogin() {

    		if ($this->get_request_method() != "POST") {
    			$response = array(
    				'success' => "0",
    				'error' => "Method Not Acceptable"
    			);
    			$this->response($this->json($response), 406);
    		}
    
    		$contact_no = $this->_request['contact_no'];
    		$http_user_agent = $this->_request['http_user_agent'];
    		$ip = $this->_request['ip'];
    
    		$validation_code = 1234;
    		$token = md5(uniqid(mt_rand(), true)); 
    
    		try {
    
            if (!empty($contact_no)) {
    
                $query = "SELECT * FROM hotels WHERE hotel_contact = '$contact_no' LIMIT 1";
                $sql = mysqli_query($this->db, $query);
    
                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $hotel_id = $result['id'];
    
                    mysqli_query($this->db, "INSERT INTO hotel_access_tokens (hotel_id, access_token, contact_no) VALUES ('$hotel_id', '$token', '$contact_no')");
    
                    $bookingQuery = "SELECT COUNT(*) AS total_bookings FROM hotel_bookings WHERE hotel_id = '$hotel_id'";
                    $bookingResult = mysqli_query($this->db, $bookingQuery);
                    $bookingData = mysqli_fetch_assoc($bookingResult);
                    $totalBookings = $bookingData['total_bookings'];
    
                    $bookingQuery1 = "SELECT COUNT(*) AS approve_bookings FROM hotel_bookings WHERE hotel_id = '$hotel_id' AND (status = 'Assigned' OR status = 'TBA Assigned')";
                    $bookingResult1 = mysqli_query($this->db, $bookingQuery1);
                    $bookingData1 = mysqli_fetch_assoc($bookingResult1);
                    $approvedBookings = $bookingData1['approve_bookings'];
    
                 
                    $result['validation_code'] = $validation_code;
                    $result1 = array(
                        'total_bookings' => (int)$totalBookings,
                        'approved_bookings' => (int)$approvedBookings,
    					'rejected_bookings' => '0',
    					'pending_bookings' => '0'
                    );
                 
                    $response_data = array(
                        'access_token' => $token,
                        'user' => $result,
                        'Booking_Statistics' => $result1
                    );
    
                    $success = array('success' => "1", "error" => "", "response" => $response_data);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => "Invalid Contact No");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", "error" => "Please Enter Contact No");
                $this->response($this->json($response), 200);
            }
            } catch (Exception $e) {
                $response = array('success' => "0", 'error' => $e->getMessage());
                $this->response($this->json($response), 406);
            }
        }
        
        private function addGstDetailsInvoicePayment()

        {

            $token_id = $this->_request['access_token'];
    
            //$auth_id = $this->checkTaxivaxiAdmin($token_id);
    
            $invoice_id = $this->_request['invoice_id'];
    
            $comment = $this->_request['comment'];
    
            $vendor_gst_bill_voucher = $this->_request['vendor_gst_bill_voucher'];
    
            
    
            $updateFields = "is_vender_gst_verified=0, comment='$comment', is_vendor_gst_paid=1,vendor_gst_paid_date=now()";
    
            
    
            if (!empty($vendor_gst_bill_voucher)) {
    
                $updateFields .= ", vendor_gst_bill_voucher='$vendor_gst_bill_voucher'";
    
            }
    
            
    
            try {
    
                $query = "UPDATE hotel_invoice SET $updateFields WHERE id= '$invoice_id'";
    
                
    
                $sql = mysqli_query($this->db, $query);
    
               
    
                $result = array('access_token' => $token_id, 'message' => "Update Invoice Successfully");
    
                $success = array('success' => "1", "error" => $query, "response" => $result);
    
                $this->response($this->json($success), 200);
    
            } catch (Exception $e) {
    
                $response = array('success' => "0", 'error' => $e->getMessage());
    
                $this->response($this->json($response), 200);
    
            }
    
        }
        
        
        private function bookingPaymentRequests()

        {

            $token_id = $this->_request['access_token'];
    
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
            $booking_id = $this->_request['booking_id'];
    
            try {
    
                $query = "SELECT h.*, u.username, ht.hotel_name, hte.upi_qr_code `hotel_qr_code` 
    
                FROM hotel_payment_requests `h` 
    
                left join taxivaxi_admins `u` on h.request_taxivaxi_user_id=u.id LEFT JOIN 
    
                hotels `ht` on ht.id=h.hotel_id LEFT JOIN 
    
                hotel_billing_entities `hte` on ht.id=hte.hotel_id WHERE h.booking_id='$booking_id'";
    
                $sql = mysqli_query($this->db, $query);
    
                $result = array();
    
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
    
                {
    
                    if($rlt['upi_qr_code'] == '')
    
                        $rlt['upi_qr_code'] = $rlt['hotel_qr_code'];
    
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
        
        
        private function pendingHotelGst()

        {

            $token_id = $this->_request['access_token'];
    
            $type = $this->_request['type'];
    
            $hotel_id = $this->checkHotelAdmin($token_id);
    
            
    
            $search_gst_date = $this->_request['search_gst_date'];
    
            
    
           
    
            
    
            // $filter_by = $this->_request['filter_by'];
    
            
    
            // list($from_date, $to_date) = explode(' - ', $search_gst_date);
            
            // $selected_year = $this->_request['selected_year']; // e.g., "2024-2025"
    
            // list($start_year, $end_year) = explode('-', $selected_year);
            
            // $start_date = $start_year . '-04-01';
            // $end_date = $end_year . '-03-31';
    
            try {
    
                
    
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
    
        
    
                            IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
    
        
    
                            CASE 
    
        
    
                                WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
    
        
    
                                ELSE 'Less than 80%'
    
        
    
                            END AS payment_statuss,hpr.payment_status,
    
        
    
                            MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
    
        
    
                            FROM hotel_bookings `hb`
    
        
    
                            inner join users `u` ON hb.user_id = u.id
    
        
    
                            left join hotel_invoice `hi` on hb.id=hi.booking_id
    
        
    
                            left join hotels `h` on hb.hotel_id = h.id
    
        
    
                            left join admins `a` on hb.admin_id = a.id
    
        
    
                            LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
    
                            
    
                            left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
    
        
    
                            WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
    
        
    
                            and hb.status_auth_taxivaxi = 3 
    
                            
    
                            AND hb.dep_datetime < CURRENT_TIMESTAMP  
    
                            
    
                             AND hb.hotel_id = '$hotel_id'
                             
                             GROUP BY hb.id 
    
        
    
                            HAVING 
    
        
    
                                SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
    
        
    
                                OR hb.is_prepaid_booking = 1
    
        
    
                            ORDER BY hb.dep_datetime DESC ";
    
                
    
                    
    
                
    
                
    
                $sql = mysqli_query($this->db, $query);
    
                if (mysqli_num_rows($sql) > 0) {
    
                    $result = array();
    
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    
                        $is_prepaid_booking = $rlt['is_prepaid_booking'];
    
                        $booking_id = $rlt['id'];
    
                        
    
        
    
                            if ($rlt['comment'] == '') {
    
        
    
                                $rlt['comment'] = 'NA';
    
        
    
                            }
    
        
    
        
    
        
    
                            $taxivaxi_comment .= $rlt['assigned_by'] . ": " . $rlt['comment'] . "<br>";
    
        
    
        
    
                        
    
                        if ($is_prepaid_booking) {
    
                            $rlt['amount_paid'] = 'NA';
    
                        } else {
    
                            if ($rlt['amount_paid']) {
    
                                $rlt['amount_paid'] = $rlt['amount_paid'];
    
                            } else {
    
                                $rlt['amount_paid'] = 0;
    
                            }
    
                            if ($rlt['total_amount_raised']) {
    
                                $rlt['total_amount_raised'] = $rlt['total_amount_raised'];
    
                            } else {
    
                                $rlt['total_amount_raised'] = 0;
    
                            }
    
                            if (!$rlt['request_type']) {
    
                                $rlt['request_type'] = 'Not Urgent';
    
                            }
    
                            $payment_status = $rlt['payment_status'];
    
                            if ($payment_status == 1 or $payment_status == 2) {
    
                                $payment_status = 'Payments Raised | Pending Budget Approval';
    
                            } elseif ($payment_status == 3 or $payment_status == 4) {
    
                                $payment_status = 'Budget Approved | Pending Payment';
    
                            } elseif ($payment_status == 5) {
    
                                $payment_status = 'Completed';
    
                            } else {
    
                                $payment_status = 'Payment Not Raised';
    
                            }
    
                            $rlt['last_payment_status'] = $payment_status;
    
                            // $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];
    
                            // $rlt['requested_by'] = $payment_details['requested_by'];
    
                            // $rlt['requested_account_no'] = $payment_details['requested_account_no'];
    
                            
    
                            
    
                            $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];
    
    			
    
    			
    
                			$rlt['Is Vendor GST Applicable'] = 'No';
    
                			if ($rlt['is_vendor_gst_applicable'] == '1') {
    
                				$rlt['Is Vendor GST Applicable'] = 'Yes';
    
                			}
    
                      
    
                			$rlt['Taxable Amount'] = '0.00';
    
                			$rlt['GST Amount'] = '0.00';
    
                			
    
                			if ($rlt['is_vendor_gst_applicable'] == '1') 
    
                			{
    
                				if($per_night_price >= 8850) 
    
                					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
    
                				else
    
                					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);
    
                				$rlt['Taxable Amount'] = $taxable_amount;  
    
                				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  
    
                			}
    
                			else
    
                			{
    
                				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];
    
                				$rlt['GST Amount'] = '0.00';
    
                			}
    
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
        
        private function viewHotel()

        {
    
            $token_id = $this->_request['access_token'];
    
            $hotel_id = $this->checkHotelAdmin($token_id);
    
            
    
            try {
    
                $sql = mysqli_query($this->db, "SELECT h.*,hbe.gst_id,hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.pan_no,hbe.pan_copy,hbe.upi_qr_code,hbe.upi_id,hbe.cancelled_cheque,hbe.is_service_tax_applicable,hbe.service_tax_number,hbe.gst_billing_address,hbe.gst_entity_name,hbe.gst_certificate_copy,hbe.is_gst_tds,hbe.bank_email from hotels `h` LEFT JOIN hotel_billing_entities `hbe` ON h.id=hbe.hotel_id where h.id = '$hotel_id'");
    
                if (mysqli_num_rows($sql) > 0) {
    
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    
               
    
                    $result2 = array();
    
                    $sql2 = mysqli_query($this->db, "SELECT name,email,phone from hotel_contacts where hotel_id = '$hotel_id'");
    
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
    
                        array_push($result2, $rlt2);
    
                    }
    
                    $result['Contacts'] = $result2;
    
                    // need to comment
    
                    $sql2 = mysqli_query($this->db, "SELECT room_occupancy, per_night_price from hotel_rates where hotel_id = '$hotel_id'");
    
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
    
                        $room_occupancy = $rlt2['room_occupancy'];
    
                        if ($room_occupancy == 'Single') {
    
                            $result['single_room_price'] = $rlt2['per_night_price'];
    
                        } else {
    
                            $result['double_room_price'] = $rlt2['per_night_price'];
    
                        }
    
                    }
    
                    $result3 = array();
    
                    $sql3 = mysqli_query($this->db, "SELECT h.*,hc.category `category_name` from hotel_room_pricing_details `h` INNER JOIN hotel_room_category `hc` ON hc.id=h.category_id where h.hotel_id = '$hotel_id'");
    
                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
    
                        array_push($result3, $rlt3);
    
                    }
    
                    $result['hotel_room_pricing_details'] = $result3;
    
                    $result = array('access_token' => $token_id, 'Hotel' => $result);
    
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
        
        private function getHotelRates()

        {
    
            $token_id = $this->_request['access_token'];
    
            $hotel_id = $this->checkHotelAdmin($token_id);
    
            
    
            try {
    
                $result = array();

                $sql = mysqli_query($this->db, "SELECT hrd.*, hrc.category 
                    FROM hotel_room_pricing_details AS hrd 
                    LEFT JOIN hotel_room_category AS hrc ON hrc.id = hrd.category_id 
                    WHERE hrd.hotel_id = '$hotel_id'");
                
                if (mysqli_num_rows($sql) > 0) {
                    while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                
                        // Prepare pricing sub-array
                        $pricing = array(
                            'single_room_price' => null,
                            'double_room_price' => null
                        );
                
                        $sql2 = mysqli_query($this->db, "SELECT room_occupancy, per_night_price 
                            FROM hotel_rates 
                            WHERE hotel_id = '$hotel_id'");
                
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            if ($rlt2['room_occupancy'] == 'Single') {
                                $pricing['single_room_price'] = $rlt2['per_night_price'];
                            } else {
                                $pricing['double_room_price'] = $rlt2['per_night_price'];
                            }
                        }
                
                        // Merge pricing info into the room row
                        $row = array_merge($row, $pricing);
                
                        // Add the room with pricing to result
                        $result[] = $row;
                    }
                
                    // Now $result is an array of room records, each with its pricing
                    $response = array(
                        'success' => "1",
                        'error' => "",
                        'response' => array('Rooms' => $result)
                    );
                
                    $this->response($this->json($response), 200);
                }

    
            } catch (Exception $e) {
    
                $response = array('success' => "0", 'error' => $e->getMessage());
    
                $this->response($this->json($response), 200);
    
            }
    
        }
        
        private function getHotelCancellationPolicies()

        {
    
            $token_id = $this->_request['access_token'];
    
            $hotel_id = $this->checkHotelAdmin($token_id);
    
            
    
            try {
    
                $sql = mysqli_query($this->db, "SELECT * from hotel_cancellation_policies where hotel_id = '$hotel_id'");
    
                if (mysqli_num_rows($sql) > 0) {
    
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    
               
                    $result = array('access_token' => $token_id, 'Policies' => $result);
    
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
        
        private function getHotelPaymentTransaction()

        {
    
            $token_id = $this->_request['access_token'];
    
            $hotel_id = $this->checkHotelAdmin($token_id);
    
            
    
            try {
    
                $sql = mysqli_query($this->db, "SELECT b.id,b.reference_no,hi.vendor_non_taxable_amount from hotel_bookings b 
                inner join hotel_invoice hi on hi.booking_id = b.id
                where b.hotel_id = '$hotel_id'");
                
                if (mysqli_num_rows($sql) > 0) {
                    
                    $result =[];
    
                    while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
                        array_push($result,$rlt);
                    }
    
               
                    $result = array('access_token' => $token_id, 'Transaction' => $result);
    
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
        
        
        private function gethotelallbooking()
        {
        	$token_id = $this->_request['access_token'];    
        	$hotel_vendor_id = $this->checkHotelAdmin($token_id);
        
        	try {
        		
        		$query = "SELECT *, id AS booking_id FROM `hotel_bookings` WHERE hotel_id = '$hotel_vendor_id'";
        		$sql = mysqli_query($this->db, $query);
        		$result = array();
        
        		if (mysqli_num_rows($sql) > 0) {
        			while ($res = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
        				$result[] = $res;
        			}
        		} else {
        			$response = array('success' => "0", 'error' => 'No Result Found');
        			$this->response($this->json($response), 200);
        			return;
        		}
        
        		$result = array('access_token' => $token_id, 'Bookings' => $result);
        		$success = array('success' => "1", "error" => "", "response" => $result);
        		$this->response($this->json($success), 200);
        
        	} catch (Exception $e) {
        		$response = array('success' => "0", 'error' => $e->getMessage());
        		$this->response($this->json($response), 200);
        	}
        }



        private function bookingacceptrejectforvendor()
        {
            $token_id = $this->_request['access_token'];    
            $hotel_vendor_id = $this->checkHotelAdmin($token_id);
        
        	
        
            $booking_id = $this->_request['booking_id'];
            $status = $this->_request['status']; 
        	$assigned_room_type = $this->_request['assigned_room_type']; 
        	$hotel_comment = $this->_request['hotel_comment'];
          
            if (empty($booking_id) || empty($status)) {
                $response = array('success' => "0", 'error' => "Booking ID or Status is missing");
                $this->response($this->json($response), 200);
                return;
            }
        
            $booking_id = mysqli_real_escape_string($this->db, $booking_id);
            $status = mysqli_real_escape_string($this->db, $status);
        
            try {
                if ($status == 1) {
                    
                  
                        $this->assignHotelBooking($booking_id,$hotel_vendor_id,$assigned_room_type,$hotel_comment); 
                        $message = "Booking accepted successfully";
        			
                } else {
                    
                    $query = "UPDATE `hotel_bookings` SET hotel_assign_status = '0', hotel_id = '', hotel_comment = '' WHERE id = '$booking_id' AND hotel_id = '$hotel_vendor_id'";
                    $sql = mysqli_query($this->db, $query);
        
                    if ($sql) {
                        $message = "Booking rejected successfully";
                    } else {
                        $response = array('success' => "0", 'error' => "Failed to reject booking");
                        $this->response($this->json($response), 200);
                        return;
                    }
                }
        
                $success = array('success' => "1", "error" => "", "message" => $message);
                $this->response($this->json($success), 200);
        
            } catch (Exception $e) {
                $response = array('success' => "0", 'error' => $e->getMessage());
                $this->response($this->json($response), 200);
            }
        }



        private function assignHotelBooking($booking_id, $hotel_vendor_id, $assigned_room_type,$hotel_comment)
        {

	
    $sql = mysqli_query($this->db, "SELECT * FROM `hotels` WHERE id = '$hotel_vendor_id'");
    if (mysqli_num_rows($sql) > 0) {
        $hotels = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $hotel_id = $hotel_vendor_id;
        $hotel_contact = $hotels['hotel_contact'];
        $hotel_email = $hotels['hotel_email'];
        $assigned_hotel_address = $hotels['hotel_address'];
        $assigned_hotel = $hotels['hotel_name'];
    } else {
        $response = array('success' => "0", 'error' => "hotel id not found");
        $this->response($this->json($response), 200);
    }

    $sql2 = mysqli_query($this->db, "SELECT * FROM `hotel_bookings` WHERE id = '$booking_id'");
    if (mysqli_num_rows($sql2) > 0) {
        $bookings = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
        $no_of_night = $bookings['days'];
    } else {
        $response = array('success' => "0", 'error' => "booking id not found");
        $this->response($this->json($response), 200);
    }


    $sql3 = mysqli_query($this->db, "SELECT `price` FROM `hotel_room_pricing_details` WHERE `hotel_id` = '$hotel_id'");
    if (mysqli_num_rows($sql3) > 0) {
        $room_data = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $price = $room_data['price'];
    } else {
        $response = array('success' => "0", 'error' => "room pricing not found");
        $this->response($this->json($response), 200);
    }

	$sql4 = mysqli_query($this->db, "SELECT * FROM `hotel_room_facility` WHERE `category` = '$assigned_room_type' AND `hotel_id`='$hotel_id'");
if (mysqli_num_rows($sql4) > 0) {
    $category = mysqli_fetch_array($sql4, MYSQLI_ASSOC); 
    $is_ac_room = $category['is_ac_room'];
    $daily_breakfast = $category['daily_breakfast'];
    $meal_plan = $category['meal_plan'];
} else {
    $daily_breakfast = "";
    $meal_plan = "";
    $is_ac_room = "";
}

$sql5 = mysqli_query($this->db, "SELECT hi.total_ex_tax 
FROM hotel_bookings AS hb 
JOIN hotel_invoice AS hi ON hb.id = hi.booking_id  
WHERE hotel_id = '$hotel_id' 
ORDER BY hi.created DESC 
LIMIT 1");
    if (mysqli_num_rows($sql5) > 0) {
        $room_data = mysqli_fetch_array($sql5, MYSQLI_ASSOC);
        $room_price = $room_data['total_ex_tax'];
    } else {
        $response = array('success' => "0", 'error' => "room pricing not found");
        $this->response($this->json($response), 200);
    }
   

    $vendor_non_taxable_amount = $no_of_night * $price;

    // Optional inputs
    $voucher_number = "";
    
    $seller_voucher = "";
    $portal_used = "";
    $is_prepaid_booking = "";
    $agent_id = $voucher_number;
    $service_tax_paid = "";
    $taxivaxi_comment = "";
    
    $is_vendor_registered = "";
    $vendor_gst_id = "NA";
    $vendor_bill_no = "";
    $vendor_bill_date = date('Y-m-d');

    $sac_code = "";
    $vendor_tax_amount = "";
    $vendor_tax_category = "";
    $vendor_taxable_amount = "";
  
    $vendor_amount_paid_to = "";
    $vendor_tax_paid_to = "";
    $vendor_room_nights = $no_of_night;
    $commission_earned = "";
    $vendor_invoice_comment = "";
    $is_vendor_gst_applicable = "";
    $send_sms = "";
    $send_email = "";
    $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;

    if (!$booking_id) {
        $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
        $this->response($this->json($response), 200);
    }

    

    try {
        $status = 'Assigned';
        $sql4 = mysqli_query($this->db, "SELECT * FROM people_hotel_bookings WHERE booking_id = '$booking_id'");
        if (mysqli_num_rows($sql4) == 0) {
            $status = "TBA Assigned";
        }

        $sql5 = mysqli_query($this->db, "SELECT hotel_invoice.status as invoice_status FROM hotel_invoice WHERE booking_id = '$booking_id' LIMIT 1");
        if (mysqli_num_rows($sql5) > 0) {
            $result = mysqli_fetch_array($sql5, MYSQLI_ASSOC);
            $invoice_status = $result['invoice_status'];
            if ($invoice_status !== null && !in_array($invoice_status, [1, 2, 3, 6, 7])) {
                $response = array(
                    'success' => "0",
                    'message' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.',
                    'error' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.'
                );
                $this->response($this->json($response), 200);
            }
        }

        $query = mysqli_query($this->db, "UPDATE hotel_bookings SET
            voucher_number = '$voucher_number',
            assigned_hotel = '$assigned_hotel',
            assigned_room_type = '$assigned_room_type',
            hotel_contact = '$hotel_contact',
            assigned_hotel_address = '$assigned_hotel_address',
            is_assign = 1,
            daily_breakfast = '$daily_breakfast',
            meal_plan = '$meal_plan',
            status_auth_taxivaxi = 3,
            status = '$status',
            taxivaxi_assign_time = NOW(),
            portal_used = '$portal_used',
            hotel_email = '$hotel_email',
            agent_id = '$agent_id',
            taxivaxi_comment = '$taxivaxi_comment',
            is_ac_room = '$is_ac_room',
            is_prepaid_booking = '$is_prepaid_booking',
            hotel_id = '$hotel_id',
            hotel_comment = '$hotel_comment'
            WHERE id = '$booking_id'
        ");

        if ($query) {
            $sqlb = mysqli_query($this->db, "SELECT b.*, a.*, h.*, hbe.*, u.user_name, u.email AS user_email, rt.name AS room_type_name,
                    p.people_name, p.people_contact, p.people_email, i.*,
                    ssi.sender_id AS sms_sender_id
                FROM hotel_bookings b
                LEFT JOIN hotel_invoice i ON b.invoice_id = i.id
                LEFT JOIN users u ON b.user_id = u.id
                LEFT JOIN people_hotel_bookings pb ON pb.booking_id = b.id
                LEFT JOIN people p ON pb.people_id = p.id
                LEFT JOIN room_types rt ON b.assigned_room_type = rt.name
                LEFT JOIN admins a ON b.admin_id = a.id
                LEFT JOIN hotels h ON b.hotel_id = h.id
                LEFT JOIN hotel_billing_entities hbe ON h.id = hbe.hotel_id
                INNER JOIN sms_sender_ids ssi ON a.sms_sender_id = ssi.id
                WHERE b.id = '$booking_id' LIMIT 1");

            $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
            $booking_details = $resultb;
            $booking_details['hotel_comment'] = $hotel_comment;
			if(empty($resultb['beneficiary_name'])){ 
				$resultb['beneficiary_name'] = 'NA';
			} else { 
				$resultb['beneficiary_name'] = $resultb['beneficiary_name'];
			}
			if(empty($resultb['beneficiary_account_no'])){ 
				$resultb['beneficiary_account_no'] = 'NA';
			} else { 
				$resultb['beneficiary_account_no'] = $resultb['beneficiary_account_no'];
			}
			if(empty($resultb['bank_name'])){ 
				$resultb['bank_name'] = 'NA';
			} else { 
				$resultb['bank_name'] = $resultb['bank_name'];
			}
			if(empty($resultb['ifsc_code'])){ 
				$resultb['ifsc_code'] = 'NA';
			} else { 
				$resultb['ifsc_code'] = $resultb['ifsc_code'];
			}
			if(empty($resultb['upi_id'])){ 
				$resultb['upi_id'] = 'NA';
			} else { 
				$resultb['upi_id'] = $resultb['upi_id'];
			}
			$booking_details = $resultb;
			$admin_id = $booking_details['admin_id'];
			$sms_sender_id = $booking_details['sms_sender_id'];
			$is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
			$is_sms_sent = $booking_details['is_sms_sent'];
			$sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
			//$taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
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
			if ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '1') {
				$invoice_status = 1;
			} elseif ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '0') {
				$invoice_status = 2;
			} elseif ($has_billing_admin_auth_level == '0' && $has_billing_spoc_auth_level == '0') {
				$invoice_status = 6;
			}
			/* End - To put in right Invoice bucket */
			$arrival_date = $resultb['arrival_datetime'];
			$departure_date = $resultb['dep_datetime'];
			$auth_accept_time = $resultb['auth_accept_time'];
			$days_gap = (strtotime($arrival_date) - strtotime($auth_accept_time)) / (24 * 60 * 60);
			$current_time_diff = 0; // Difference in hours
			//if($admin_id == '46')  //In case of Huawei
			//{
			//    $send_email = 0;
			//    $send_sms = 1;
			//}
			if (time() > (strtotime($arrival_date) + 86400)) {
				$current_time_diff = 1;
				$send_email = 0;
				$send_sms = 0;
			}
			/* $response = array('success' => "0", 'error' => 'Time: '.$current_time_diff);
			$this->response($this->json($response),200); */
			$hotel_mgmt_fee = 0;
			if ($days > 14) {
				$hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];
			} elseif ($days > 7) {
				$hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];
			} else {
				$hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];
			}
			$is_hotel_mgmt_fee_per_booking = $resultb['is_hotel_mgmt_fee_per_booking'];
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
			if($admin_id == '1' && $assigned_room_type != 'Bucket 5')
				$room_price = $bucket_price * $days;
			$per_day_price = $room_price / $days;
			$room_igst = 0;
			$room_cgst = 0;
			$room_sgst = 0;
			$room_igst_rate = 0;
			$room_cgst_rate = 0;
			$room_sgst_rate = 0;
			
			if($admin_id != '1')
				$room_igst_rate = 18;
			$total_ex_tax = $room_price;
			$room_igst = ($room_igst_rate * $total_ex_tax) / 100;
			$room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;
			$room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;
			$tax_on_room = $room_cgst + $room_igst + $room_sgst;
			$total = $total_ex_tax + $tax_on_room;
			$management_fee = $hotel_mgmt_fee * $days;
			if($is_hotel_mgmt_fee_per_booking)
				$management_fee = $hotel_mgmt_fee;
			if($admin_id == '56') //If Kama, apply 2% management fee
			{
				$management_fee = 0.02 * $total;
			}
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
			$voucher = '';
			if ($status == 'Assigned') { //If not TBA Booking, Generate Voucher
				if ($sms_sender_id == 'TXIVXI'){
					$voucher_html = $this->createVoucherHTML($booking_details);
					$file_path = $this->createPDF($booking_details, $voucher_html);
				}else if ($sms_sender_id == 'COTRAV'){
					$voucher_html = $this->createCotravVoucherHTML($booking_details);
					$file_path = $this->createCotravPDF($booking_details, $voucher_html);
				}
				$voucher = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '.pdf';
			}
			// $response = array('success' => "0", 'error' => $voucher);
			// $this->response($this->json($response),200);
			$booking_details['costing_including_gst']=$total;
			if (!$invoice_id) {
				mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,"
						. "total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, "
						. "mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, "
						. "mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, "
						. "room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,"
						. "paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, "
						. "vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, "
						. "vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, "
						. "vendor_tax_category, commission_earned, is_vendor_gst_applicable) VALUES "
						. "('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax',"
						. "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "
						. "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "
						. "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "
						. "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"
						. "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"
						. "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "
						. "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "
						. "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"
						. "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable')");
				$invoice_id = mysqli_insert_id($this->db);
				if (mysqli_error($this->db)) {
					$response = array('success' => "0", 'error' => mysqli_error($this->db));
					$this->response($this->json($response), 200);
				}
			} else {
				if (!$is_billed) {
					mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable'
						WHERE  id = '$invoice_id'");
				}
				if (mysqli_error($this->db)) {
					$response = array('success' => "0", 'error' => mysqli_error($this->db));
					$this->response($this->json($response), 200);
				}
			}
			mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$booking_id'");
			mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,
			comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$auth_id','$assigned_hotel',
			'$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$daily_breakfast', '$meal_plan','$hotel_comment')");
			mysqli_query($this->db, "UPDATE hotel_bookings set last_assigned_by = '$auth_id' where id = '$booking_id'");
			mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");
			if ($current_time_diff == 0) { // If fresh booking, send email
				//Email to spoc
				// if ($sms_sender_id == 'TXIVXI'){
				// 	$mail_body = hotelBookingAssigned($booking_details, $oes, 'spoc');
				// }else if ($sms_sender_id == 'COTRAV'){
				// 	$email_content_details = $this->getEmailContentData($admin_id);
				// 	$mail_body = cthotelBookingAssignedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$email_content_details);
				// }
				// if ($send_email == 1) {
				// 	if ($status == 'Assigned') 
				// 	{
				// 		if ($sms_sender_id == 'TXIVXI'){
				// 			sendSwiftMail_New($booking_details['user_email'],  $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);
				// 			if ($admin_id == '56') // Kama Ayurveda
				// 			{
				// 				sendSwiftMail_New('sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);
				// 			}
				// 			if ($admin_id == '138') // Pragati
				// 			{
				// 				sendSwiftMail_New('sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);
				// 			}
				// 		}else if ($sms_sender_id == 'COTRAV'){
				// 			$email_content_details = $this->getEmailContentData($admin_id);
				// 			if(empty($email_content_details['cc_emails']))
				// 				sendCustomizeCotravSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);
				// 			if ($admin_id == '56') // Kama Ayurveda
				// 			{
				// 				sendCustomizeCotravSwiftMail_New('sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);
				// 			}
				// 			if ($admin_id == '138') // Pragati
				// 			{
				// 				sendCustomizeCotravSwiftMail_New('sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);
				// 			}
				// 		}
				// 	} 
				// 	else {
				// 		if ($sms_sender_id == 'TXIVXI'){
				// 			sendSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);
				// 		}else if ($sms_sender_id == 'COTRAV'){
				// 			if(empty($email_content_details['cc_emails']))
				// 				sendCustomizeCotravSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);
				// 		}
				// 	}
				// }
				//Email to employee
				foreach ($oes as $oe) {
					if ($send_email == 1) {
							$people_name = $oe["people_name"];
							if ($sms_sender_id == 'TXIVXI'){
								$mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
								if($oe['people_email'] != $booking_details['user_email'])
									sendSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);
							}else if ($sms_sender_id == 'COTRAV'){
								$email_content_details = $this->getEmailContentData($admin_id);
								$mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);
								if(empty($email_content_details['cc_emails'])){
									if($oe['people_email'] != $booking_details['user_email'])
										sendCustomizeCotravSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);
								}else{
									sendCustomizeCotravSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);
								}
							}
					}
					$email_content_details = $this->getEmailContentData($admin_id);
					$regards = $email_content_details['regards'];
					$support_number = $email_content_details['hotel_support_number'];
					if ($send_sms == 1) {
						if ($sms_sender_id == 'TXIVXI'){
							$template_name = "Hotel Booking Assigned"; 
							$placeholders = [
								'name' => $people_name,
								'reference_no' => $reference_no,
								'hotel' => substr($assigned_hotel, 0, 29),
								'hotel_address' => substr($assigned_hotel_address, 0, 29),
								'hotel_contact' => $hotel_contact,
								'voucher_no' => $voucher_number,
								'room_type' => $assigned_room_type,
								'checkedin_date' => $checkin_date,
								'number' => $taxivaxi_support_numbers
							];
							$sms_nodes[] = [
								'template_name' => $template_name,
								'contact_no' => $oe['people_contact'],
								'placeholders' => $placeholders
							];
						}else if ($sms_sender_id == 'COTRAV'){
							$template_name = "booking_assigned"; 
							$placeholders = [
								'name' => $people_name,
								'reference_no' => $reference_no,
							];
							$sms_nodes[] = [
								'template_name' => $template_name,
								'contact_no' => $oe['people_contact'],
								'placeholders' => $placeholders
							];
						}
						// $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nHotel: " . substr($assigned_hotel, 0, 29) . "\nHotel Address: " . substr($assigned_hotel_address, 0, 29) . "\nHotel Contact: $hotel_contact\nVoucher No.: $voucher_number\nRoom Type: $assigned_room_type\nCheck-In Date: $checkin_date\n\nIn case of any query, please call at " . $taxivaxi_support_numbers . ".\n\nRegards,\nTaxiVaxi";
						// sendSMS($oe['people_contact'], $msg);
						//Send WhatsApp Message
						$dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$taxivaxi_support_numbers"];
						if ($sms_sender_id == 'TXIVXI'){
							sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);
						}else if($sms_sender_id == 'COTRAV'){
							if($is_whatsapp_sent){
								if($email_content_details['admin_id'] == "76" || $email_content_details['admin_id'] == "0"){
									$dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number"];
									sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned5', $dynamicData,$voucher,$reference_no);
								}else{
									$dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number","$regards"];
									sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned6', $dynamicData,$voucher,$reference_no);
								}
							}
						}
						// sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);
						//$res = sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '919881102875',$reference_no);
					}
				}
			}
			$currentDateTime = new DateTime(); 
			$arrivalDateTime = new DateTime($booking_details['arrival_datetime']); 
			if ($sms_sender_id == 'TXIVXI'){
				$mail_body1 = bookingAssignedToHotel($booking_details, $oes);
				if ($arrivalDateTime > $currentDateTime) {
				//sendEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1, "Taxivaxi Corporate<hotel@taxivaxi.com>");
				}
			}else if ($sms_sender_id == 'COTRAV'){
				$email_content_details = $this->getEmailContentData($admin_id);
			//	$mail_body1 = cbookingAssignedToHotel($booking_details, $oes,$email_content_details);
				if ($arrivalDateTime > $currentDateTime) {
				//sendCotravEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1);
				}
				if ($sms_sender_id == 'COTRAV'){
					$refno = $booking_details['reference_no'];
					$number =TAXIVAXI_HOTEL_NUMBER;
					$dynamicData = [$refno,$number];
					//sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['hotel_contact'],'hotel_assign_to_hotel', $dynamicData);
				}
			}
			if($is_sms_sent){
				// newsmstemplatefunction($sms_nodes,$sms_sender_id);
			}
			$result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully', 'invoice_id' => $invoice_id);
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


        private function addhotelroomfacility()
        {
            $token_id = $this->_request['access_token'];    
            $hotel_vendor_id = $this->checkHotelAdmin($token_id);
        
            $category = $this->_request['category'];
            $hotel_id = $this->_request['hotel_id']; 
            $is_ac_room = $this->_request['is_ac_room']; 
            $daily_breakfast = $this->_request['daily_breakfast'];
            $meal_plan = $this->_request['meal_plan'];
        
            try {
               
                $query = "INSERT INTO hotel_room_facility (category, hotel_id, is_ac_room, daily_breakfast, meal_plan) 
                          VALUES ('$category', '$hotel_id', '$is_ac_room', '$daily_breakfast', '$meal_plan')";
        
                mysqli_query($this->db, $query);
        
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "message" => "Room Facility Added Successfully"
                );
                $this->response($this->json($success), 200);
        
            } catch (Exception $e) {
                $response = array(
                    'success' => "0",
                    'error' => $e->getMessage()
                );
                $this->response($this->json($response), 200);
            }
        }



        public function createCotravVoucherHTML($rlt)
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
        
        	$checkin_date = date('d-m-Y', strtotime($rlt['arrival_datetime']));
        
        	$checkin_time = date('h:i A', strtotime($rlt['arrival_datetime']));
        
        	$checkout_date = date('d-m-Y', strtotime($rlt['dep_datetime']));
        
        	$checkout_time = date('h:i A', strtotime($rlt['dep_datetime']));
        
        	$assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));
        
        	$person_name = $rlt['people_name'];
        
        	$person_contact = $rlt['people_contact'];
        
        	$person_email = $rlt['people_email'];
        
        	$no_of_seats = $rlt['no_of_seats'];
        
        	$days = $rlt['days'];
        
        	$agent_booking_id = $rlt['agent_id'];
        
        	$is_ac_room = $rlt['is_ac_room'];
        
        	$daily_breakfast = $rlt['daily_breakfast'];
        
        	$meal_plan = $rlt['meal_plan'];
        
        	
        
        	$admin_id = $rlt['admin_id'];
        
        	
        
        	
        
        	$email_content_details = $this->getEmailContentData($admin_id);
        
        	$html = '<!DOCTYPE html>
        
        	<html>
        
        	<head>
        
        		<title>Confirmation Voucher</title>
        
        		<!-- <link href="https://fonts.googleapis.com/css?family=Open+Sans|PT+Sans" rel="stylesheet"> -->
        
        	</head>
        
        	<body style="font-family: PT Sans;">
        
        				<tr>
        
        					<td colspan="3" style="text-align:right">
        
        						<img src="'.$email_content_details['icon'].'" width="200">
        
        					</td>
        
        					
        
        				</tr>
        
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
        
        						<span style="font-size: 10px">'.$email_content_details['from_email_name'].' Booking Id: ' . $booking_ref_no . '</span><br>
        
        					</td>
        
        					<td>&nbsp;</td>
        
        					<td style="width: 37%; text-align: right;">&nbsp;
        
        						<!--<img src="https://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>
        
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
        
        					<tr bgcolor="'.$email_content_details['header_color_code'].'">
        
        						<td colspan="3" style="text-align: center; vertical-align: middle; height: 30px; font-weight: bold; font-size: 13px; color: #fff">
        
        							Your Booking is Confirmed
        
        						</td>
        
        					</tr>
        
        					<tr>
        
        						<td colspan="3">&nbsp;</td>
        
        					</tr>
        
        					<tr>
        
        						<td style="font-size: 10px;border-right: 2px solid #ccc; width: 300px">
        
        							<span>Thank You For using '.$email_content_details['site_link'].' to book your hotels.</span><br>
        
        							<span>For Your Reference,</span><br>
        
        							<span>Your '.$email_content_details['from_email_name'].' Booking ID is <b>' . $booking_ref_no . '</b></span><br>
        
        							<span>Agent Booking ID is <b>' . $agent_booking_id . '</b></span><br>
        
        							<span>Your Voucher ID(To be Used at the Hotel) is <b>' . $voucher_no . '</b></span><br><br>
        
        						</td>
        
        						<td width="10px">&nbsp;</td>
        
        						<td width="300px" style="font-size: 10px;">
        
        							<span>User Details</span><br>';
        
        			$i = 1;
        
        			foreach ($rlt['People'] as $people) {
        
        				$html .= '<span><b>Name: </b> ' . $people['people_name'] . '</span><br>';
        
        				$html .= '<span><b>Email :</b> ' . $people['people_email'] . '</span>';
        
        				if ($i == $rlt['no_of_seats'] - 1) {
        
        					$html .= "<br><br>";
        
        				}
        
        			}
        
        			$html .= '</td>
        
        					</tr>
        
        					<tr>
        
        						<td colspan="3">&nbsp;</td>
        
        					</tr>
        
        					<tr>
        
        						<td colspan="3" bgcolor="'.$email_content_details['footer_color_code'].'" style="padding: 8px;padding-bottom: 4px; text-align: center; width: 600px">
        
        							<span style="font-size: 10px;float: none;">This is your hotel confirmation voucher.</span><br>
        
        							<span style="font-size: 10px;float: none;">Please make sure to bring a printed copy when you check in at the hotel.</span>
        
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
        
        									<th>Is Room AC</th>
        
        									<th>Meal Plan</th>
        
        								</tr>
        
        								</thead>
        
        								<tbody>
        
        									<tr style="font-size: 10px;">
        
        										<td>' . $checkin_date . ' <br>(' . $checkin_time . ')</td>
        
        										<td>' . $checkout_date . ' <br>(' . $checkout_time . ')</td>
        
        										<td>' . $days . '</td>
        
        										<td>' . $no_of_seats . '</td>
        
        										<td>' . $is_ac_room . '</td>
        
        										<td>' . $meal_plan . '</td>
        
        									</tr>
        
        								</tbody>
        
        							</table>
        
        							<br>
        
        							<span style="font-size: 12px;"><b>Room Type:</b> ' . $room_type . '</span>
        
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
        
        							<span style="font-size: 10px;margin: 0;">The Standard cancellation charges will apply as per the contract or as communicated at the time of booking.</span>
        
        							<!--<ul style="margin: 0;font-size: 10px;">
        
        								<li>The standard cancellation charges shall be applicable as per the contract or as conveyed by our team at the time of booking.</li>
        
        								<ul>
        
        									<li>If the booking is cancelled 7 days before the check-in, no charges shall apply.</li>
        
        									<li>  If the booking is cancelled within 7 days of the check-in but before 3 days from check-in 50% of the total charge shall be applicable.</li>
        
        									<li>If the booking is cancelled within 3 days of check-in 100% of the total charge shall be applicable.</li>
        
        								</ul>
        
        								<li> Please note that some of the hotels have different cancellation policy and it may vary from the above. In case of variable cancellation charges, the same shall be applicable on actual</li>
        
        							</ul>-->
        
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
        
        								<li>The Standard check-in time: 12:00 PM</li>
        
        								<li>The Standard check-out time: 12:00 PM</li>
        
        								<li>Early check-in or late check-out is subject to availability and may incur additional charges.</li>
        
        								<li>Any request for early check-in or late check-out must be confirmed directly with the hotel.</li>
        
        								<li>All guests are required to present valid ID proof at check-in.</li>
        
        								<li>Locals (within a 30 km radius) and unmarried couples are not allowed.</li>
        
        								<li>Most hotels do not permit check-in for unmarried or unrelated couples. This decision is at the discretion of hotel management, and no refund will be issued if check-in is denied under such circumstances. </li>
        
        								<li>'.$email_content_details['from_email_name'].' is not responsible for any changes in the hotel’s check-in, check-out, or other policies.</li>
        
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
        
        							<span style="font-size: 10px; margin: 0;">'.$email_content_details['from_email_name'].' provides a platform to facilitate transactions between agents, clients, users, and customers.</span>
        
        							<span style="font-size: 12px;margin: 0;">'.$email_content_details['from_email_name'].' is responsible for:</span>
        
        								<ul style="margin: 0;font-size: 10px;">
        
        									<li>Issuing a valid hotel voucher (accepted by the hotel).</li>
        
        									<li>Offering support in case of cancellations.</li>
        
        									<li>Providing customer support and assistance if needed.</li>
        
        								</ul>
        
        							<span style="font-size: 12px;margin: 0;">'.$email_content_details['from_email_name'].' is not responsible for:</span>
        
        								<ul style="margin: 0;font-size: 10px;">
        
        									<li>Rude behaviour from hotel staff.</li>
        
        									<li>Service issues from the agent or hotel.</li>
        
        									<li>Hotel cancellations due to unavoidable reasons.</li>
        
        								</ul>
        
        						</td>
        
        					</tr>
        
        				</tbody>
        
        			</table>
        
        			<table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
        
        				<tbody>
        
        					<tr>
        
        						<td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">'.$email_content_details['from_email_name'].' Contact Information</strong>
        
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
        
        							<span style="font-size: 10px;margin: 0;"><b>Email: </b>'.$email_content_details['support_email'].'</span><br>
        
        							<!--<span style="font-size: 10px;margin: 0;"><b>Contact: </b>011 3959 5267</span>-->
        
        						</td>
        
        					</tr>
        
        				</tbody>
        
        			</table>
        
        		</table><!-- End of MAIN TABLE -->
        
        	</body>
        
        	</html>';
        
        	return $html;
        
        }


        public function createCotravPDF($rlt, $html)
        
        {

        	$reference_no = $rlt['reference_no'];
        
        	//$reference_no = time();
        
        	$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        	// set document information
        
        	$pdf->SetCreator(PDF_CREATOR);
        
        	$pdf->SetAuthor('Cotrav');
        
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
        
        	$pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);
        
        	// set image scale factor
        
        	$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        
        	// set some language-dependent strings (optional)
        
        	if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
        
        		require_once dirname(__FILE__) . '/lang/eng.php';
        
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
        
        	if ($image_name) {
        
        		$img_name = $image_name . "." . $image_ext;
        
        	} else {
        
        		$img_name = time() . "." . $image_ext;
        
        	}
        
        	$output_path = $_SERVER['DOCUMENT_ROOT'] . "images/hotel_vouchers/";
        
        	$pdf->Output($output_path . $reference_no . '.pdf', 'F');
        
        	//============================================================+
        
        	// END OF FILE
        
        	//============================================================+
        
        	$pdf_url = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '.pdf';
        
        	return $output_path . $reference_no . '.pdf';
        
        }

        private function gethotelroomtypes()
        {
        	$token_id = $this->_request['access_token'];    
        	$hotel_vendor_id = $this->checkHotelAdmin($token_id);
        
        	try {
        		
        		$query = "SELECT `id` AS category_id, `category` FROM `hotel_room_category`";
        		$sql = mysqli_query($this->db, $query);
        		$result = array();
        
        		if (mysqli_num_rows($sql) > 0) {
        			while ($res = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
        				$result[] = $res;
        			}
        		} else {
        			$response = array('success' => "0", 'error' => 'No Result Found');
        			$this->response($this->json($response), 200);
        			return;
        		}
        
        		$result = array('access_token' => $token_id, 'roomtypes' => $result);
        		$success = array('success' => "1", "error" => "", "response" => $result);
        		$this->response($this->json($success), 200);
        
        	} catch (Exception $e) {
        		$response = array('success' => "0", 'error' => $e->getMessage());
        		$this->response($this->json($response), 200);
        	}
        }
        
        
        public function get_image_url()

        {
        
        	$base_url = "http://";
        
        	if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
        
        		$base_url = "https://";
        
        	}
        
        	$base_url .= $_SERVER["SERVER_NAME"] . "/images/";
        
        	return $base_url;
        
        }
        
        
        private function gethotelassignbooking()
        {
    $token_id = $this->_request['access_token'];    
    $hotel_vendor_id = $this->checkHotelAdmin($token_id);

    try {
        $query = "SELECT hb.arrival_datetime, hb.dep_datetime, hb.days, hb.reference_no, 
                         hb.room_occupancy, hb.room_type, hb.id AS booking_id 
                  FROM hotel_bookings AS hb 
                  JOIN hotel_invoice AS hi ON hb.id = hi.booking_id  
                  WHERE hb.hotel_id = '$hotel_vendor_id' AND hotel_assign_status = '1'";

        $sql = mysqli_query($this->db, $query);
        $result = array();

        if (mysqli_num_rows($sql) > 0) {
            while ($res = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $room_occupancy = $res['room_occupancy'];
                $room_type_id = $res['room_type'];
                $days = $res['days'];

              
                $price_query = "SELECT per_night_price FROM hotel_rates 
                                WHERE hotel_id = '$hotel_vendor_id' 
                                AND room_occupancy = '$room_occupancy' 
                                LIMIT 1";

                $price_result = mysqli_query($this->db, $price_query);
                $per_night_price = 0;

                if ($price_result && mysqli_num_rows($price_result) > 0) {
                    $price_row = mysqli_fetch_assoc($price_result);
                    $per_night_price = $price_row['per_night_price'];
                }

              
                $room_type_name = '';
                $room_type_query = "SELECT category FROM hotel_room_category 
                                    WHERE id = '$room_type_id' LIMIT 1";
                $room_type_result = mysqli_query($this->db, $room_type_query);
                if ($room_type_result && mysqli_num_rows($room_type_result) > 0) {
                    $room_type_row = mysqli_fetch_assoc($room_type_result);
                    $room_type_name = $room_type_row['category'];
                }

               
                $res['per_night_price'] = $per_night_price;
                $res['room_type_name'] = $room_type_name;
                $res['total_price'] = $per_night_price * $days;

                $result[] = $res;
            }

            $response = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'access_token' => $token_id,
                    'Bookings' => $result
                )
            );
        } else {
            $response = array('success' => "0", 'error' => 'No Result Found');
        }

        $this->response($this->json($response), 200);

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}
        
        
        public function createVoucherHTML($rlt)
    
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
    
            $checkin_date = date('d-m-Y', strtotime($rlt['arrival_datetime']));
    
            $checkin_time = date('h:i A', strtotime($rlt['arrival_datetime']));
    
            $checkout_date = date('d-m-Y', strtotime($rlt['dep_datetime']));
    
            $checkout_time = date('h:i A', strtotime($rlt['dep_datetime']));
    
            $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));
    
            $person_name = $rlt['people_name'];
    
            $person_contact = $rlt['people_contact'];
    
            $person_email = $rlt['people_email'];
    
            $no_of_seats = $rlt['no_of_seats'];
    
            $days = $rlt['days'];
    
            $agent_booking_id = $rlt['agent_id'];
    
            $is_ac_room = $rlt['is_ac_room'];
    
            $daily_breakfast = $rlt['daily_breakfast'];
    
            $meal_plan = $rlt['meal_plan'];
    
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
    
                                <!--<img src="https://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>
    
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
    
                            <tr bgcolor="#bd8100">
    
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
    
                                    <span>Agent Booking ID is <b>' . $agent_booking_id . '</b></span><br>
    
                                    <span>Your Voucher ID(To be Used at the Hotel) is <b>' . $voucher_no . '</b></span><br><br>
    
                                </td>
    
                                <td width="10px">&nbsp;</td>
    
                                <td width="180px" style="font-size: 10px;">
    
                                    <span>User Details</span><br>';
    
                    $i = 1;
    
                    foreach ($rlt['People'] as $people) {
    
                        $html .= '<span><b>Name: </b> ' . $people['people_name'] . '</span><br>';
    
                        $html .= '<span><b>Email :</b> ' . $people['people_email'] . '</span>';
    
                        if ($i == $rlt['no_of_seats'] - 1) {
    
                            $html .= "<br><br>";
    
                        }
    
                    }
    
                    $html .= '</td>
    
                            </tr>
    
                            <tr>
    
                                <td colspan="3">&nbsp;</td>
    
                            </tr>
    
                            <tr>
    
                                <td colspan="3" bgcolor="#fff9e8" style="padding: 8px;padding-bottom: 4px; text-align: center; width: 600px">
    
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
    
                                            <th>Is Room AC</th>
    
                                            <th>Meal Plan</th>
    
                                        </tr>
    
                                        </thead>
    
                                        <tbody>
    
                                            <tr style="font-size: 10px;">
    
                                                <td>' . $checkin_date . ' <br>(' . $checkin_time . ')</td>
    
                                                <td>' . $checkout_date . ' <br>(' . $checkout_time . ')</td>
    
                                                <td>' . $days . '</td>
    
                                                <td>' . $no_of_seats . '</td>
    
                                                <td>' . $is_ac_room . '</td>
    
                                                <td>' . $meal_plan . '</td>
    
                                            </tr>
    
                                        </tbody>
    
                                    </table>
    
                                    <br>
    
                                    <span style="font-size: 12px;"><b>Room Type:</b> ' . $room_type . '</span>
    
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
    
                                    <span style="font-size: 10px;margin: 0;">The standard cancellation charges shall be applicable as per the contract or as conveyed at the time of booking.</span>
    
                                    <!--<ul style="margin: 0;font-size: 10px;">
    
                                        <li>The standard cancellation charges shall be applicable as per the contract or as conveyed by our team at the time of booking.</li>
    
                                        <ul>
    
                                            <li>If the booking is cancelled 7 days before the check-in, no charges shall apply.</li>
    
                                            <li>  If the booking is cancelled within 7 days of the check-in but before 3 days from check-in 50% of the total charge shall be applicable.</li>
    
                                            <li>If the booking is cancelled within 3 days of check-in 100% of the total charge shall be applicable.</li>
    
                                        </ul>
    
                                        <li> Please note that some of the hotels have different cancellation policy and it may vary from the above. In case of variable cancellation charges, the same shall be applicable on actual</li>
    
                                    </ul>-->
    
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
    
                                    <span style="font-size: 10px; margin: 0;">TaxiVaxi only provides a platform to enable transaction between agent, clients, users & agent\'s customers.</span>
    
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
    
                                    <span style="font-size: 10px;margin: 0;"><b>Email: </b>hotel@taxivaxi.com</span><br>
    
                                    <!--<span style="font-size: 10px;margin: 0;"><b>Contact: </b>011 3959 5267</span>-->
    
                                </td>
    
                            </tr>
    
                        </tbody>
    
                    </table>
    
                </table><!-- End of MAIN TABLE -->
    
            </body>
    
            </html>';
    
            return $html;
    
        }
    



        public function createPDF($rlt, $html)
    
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
    
            $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);
    
            // set image scale factor
    
            $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
    
            // set some language-dependent strings (optional)
    
            if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
    
                require_once dirname(__FILE__) . '/lang/eng.php';
    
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
    
            if ($image_name) {
    
                $img_name = $image_name . "." . $image_ext;
    
            } else {
    
                $img_name = time() . "." . $image_ext;
    
            }
    
            //$output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/hotel_vouchers/";
    
            $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/hotel_vouchers/";
    
            $pdf->Output($output_path . $reference_no . '.pdf', 'F');
    
            //============================================================+
    
            // END OF FILE
    
            //============================================================+
    
            $pdf_url = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '.pdf';
    
            return $output_path . $reference_no . '.pdf';
    
        }
    	}
	
	// Initiiate Library
	$api = new API;
	$api->processApi();
	
?>