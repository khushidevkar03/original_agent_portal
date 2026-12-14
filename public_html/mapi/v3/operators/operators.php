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
						$sql = mysqli_query($this->db, "SELECT * from operators where operator_contact = '$username' AND password = '$enc_pwd'");
						
						if(mysqli_num_rows($sql) > 0)
						{
							$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
							$operator_id = $result['id'];
							mysqli_query($this->db,"INSERT into operator_access_tokens (operator_id, access_token) VALUES ('$operator_id', '$token')");
							if(mysqli_error($this->db))
							{
								$response = array('success' => "0", 'error' => mysqli_error($this->db));
								$this->response($this->json($response),200);
							}
							$result = array('access_token' => $token,'data'=>$result);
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

		private function getProfileDetails()
		{
			$token_id = $this->_request['access_token'];    
			$operator = $this->getOperator($token_id);
			$operator_id = $operator['id'];

			try
			{
				$sql = mysqli_query($this->db, "
					SELECT * 
					FROM operators 
					WHERE id = '$operator_id'
				");

				if($sql && mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

					$result_data = array(
						'access_token' => $token_id,
						'operator_details' => $result
					);

					$success = array(
						'success' => "1",
						"error" => "",
						"response" => $result_data
					);

					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array(
						'success' => "0",
						'error' => "Operator not found"
					);

					$this->response($this->json($response), 200);
				}
			}
			catch(Exception $e)
			{
				$response = array(
					'success' => "0",
					'error' => $e->getMessage()
				);

				$this->response($this->json($response), 200);
			}
		}


		private function sendEmailOTP()
{
    $token_id = $this->_request['access_token'];    
    $operator = $this->getOperator($token_id);
    $operator_id = $operator['id'];

    $operator_email = mysqli_real_escape_string($this->db, $this->_request['operator_email']);

    try
    {
       
        if(empty($operator_email))
        {
            $response = array(
                'success' => "0",
                'error' => "Please enter operator email"
            );

            $this->response($this->json($response),200);
            return;
        }

        $check = mysqli_query($this->db,"
            SELECT id, operator_name, operator_email
            FROM operators
            WHERE id = '$operator_id'
            AND operator_email = '$operator_email'
            LIMIT 1
        ");

        if(mysqli_num_rows($check) == 0)
        {
            $response = array(
                'success' => "0",
                'error' => "Entered email does not match this operator"
            );

            $this->response($this->json($response),200);
            return;
        }

       
        $row = mysqli_fetch_assoc($check);
        $operator_name = $row['operator_name'];

     
        $otp = rand(1000,9999);

       
        $update = mysqli_query($this->db,"
            UPDATE operators SET
            email_otp = '$otp'
            WHERE id = '$operator_id'
        ");

        if($update)
        {
        
            $details = array(
                'name' => $operator_name,
                'otp' => $otp
            );

            $mail_body = sendOtpMail($details);

		

            
           $mailresult = sendEmail(
                $operator_email,
                "TaxiVaxi Email Verification OTP",
                $mail_body
            );

		
          
            $result = array(
                'operator_id' => $operator_id,
                'operator_email' => $operator_email,
                'message' => "Email verification OTP sent successfully"
            );

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => $result
            );

            $this->response($this->json($success),200);
        }
        else
        {
            $response = array(
                'success' => "0",
                'error' => "Failed to generate OTP"
            );

            $this->response($this->json($response),200);
        }

    }
    catch(Exception $e)
    {
        $response = array(
            'success' => "0",
            'error' => $e->getMessage()
        );

        $this->response($this->json($response),200);
    }
}

private function verifyEmailOTP()
{
    $token_id = $this->_request['access_token'];
    $entered_otp = $this->_request['otp'];

    $operator = $this->getOperator($token_id);
    $operator_id = $operator['id'];

    try
    {
        $sql = mysqli_query($this->db,"
            SELECT email_otp FROM operators 
            WHERE id='$operator_id'
        ");

        $row = mysqli_fetch_assoc($sql);

        if($row['email_otp'] == $entered_otp)
        {
            mysqli_query($this->db,"
                UPDATE operators SET
                    is_email_verified='1',
                    email_otp=NULL
                WHERE id='$operator_id'
            ");

            $result=array(
                'message'=>"Email verified successfully"
            );

            $success=array(
                'success'=>"1",
                'error'=>"",
                'response'=>$result
            );

            $this->response($this->json($success),200);
        }
        else
        {
            $response=array(
                'success'=>"0",
                'error'=>"Invalid OTP"
            );

            $this->response($this->json($response),200);
        }

    }
    catch(Exception $e)
    {
        $response=array('success'=>"0",'error'=>$e->getMessage());
        $this->response($this->json($response),200);
    }
}

private function sendPhoneOTP()
{
    $token_id = $this->_request['access_token'];
    $operator = $this->getOperator($token_id);
    $operator_id = $operator['id'];

    $operator_contact = mysqli_real_escape_string($this->db, $this->_request['operator_contact']);

    try
    {
       
        if(empty($operator_contact))
        {
            $response = array(
                'success' => "0",
                'error' => "Please enter operator contact number"
            );

            $this->response($this->json($response),200);
            return;
        }

      
        $check = mysqli_query($this->db,"
            SELECT id, operator_name, operator_contact
            FROM operators
            WHERE id = '$operator_id'
            AND operator_contact = '$operator_contact'
            LIMIT 1
        ");

        if(mysqli_num_rows($check) == 0)
        {
            $response = array(
                'success' => "0",
                'error' => "Entered contact number does not match this operator"
            );

            $this->response($this->json($response),200);
            return;
        }

    
        $row = mysqli_fetch_assoc($check);
        $operator_name = $row['operator_name'];
        $phone = $row['operator_contact'];

        
        $otp = rand(1000,9999);

       
        $update = mysqli_query($this->db,"
            UPDATE operators SET
            contact_otp = '$otp'
            WHERE id = '$operator_id'
        ");

        if($update)
        {

            $message = "Dear" . $operator_name . ",\n\nYour TaxiVaxi phone no verification OTP is " . $otp . ".\n\nRegards,\nCotrav";

			$sender_id = "COTRAV";

			$sms_response = sendCotravSMS($phone, $message, $sender_id);

			// print_r($sms_response);
			// exit();



            $result = array(
                'operator_id' => $operator_id,
                'operator_contact' => $phone,
                'message' => "Contact NO verification OTP sent successfully"
            );

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => $result
            );

            $this->response($this->json($success),200);
        }
        else
        {
            $response = array(
                'success' => "0",
                'error' => "Failed to generate OTP"
            );

            $this->response($this->json($response),200);
        }

    }
    catch(Exception $e)
    {
        $response = array(
            'success' => "0",
            'error' => $e->getMessage()
        );

        $this->response($this->json($response),200);
    }
}

private function verifyPhoneOTP()
{
    $token_id = $this->_request['access_token'];
    $entered_otp = $this->_request['otp'];

    $operator = $this->getOperator($token_id);
    $operator_id = $operator['id'];

    try
    {
        $sql=mysqli_query($this->db,"
            SELECT contact_otp FROM operators
            WHERE id='$operator_id'
        ");

        $row=mysqli_fetch_assoc($sql);

        if($row['contact_otp']==$entered_otp)
        {
            mysqli_query($this->db,"
                UPDATE operators SET
                    is_contact_no_verified='1',
                    contact_otp=NULL
                WHERE id='$operator_id'
            ");

            $result=array(
                'message'=>"Phone verified successfully"
            );

            $success=array(
                'success'=>"1",
                'error'=>"",
                'response'=>$result
            );

            $this->response($this->json($success),200);
        }
        else
        {
            $response=array(
                'success'=>"0",
                'error'=>"Invalid OTP"
            );

            $this->response($this->json($response),200);
        }

    }
    catch(Exception $e)
    {
        $response=array('success'=>"0",'error'=>$e->getMessage());
        $this->response($this->json($response),200);
    }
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
		
		
		// private function dashboard()
		// {
		// 	$token_id = $this->_request['access_token'];	
		// 	$operator = $this->getOperator($token_id);
		// 	$operator_id = $operator['id'];
			
			
		// 	$from_date = $this->_request['from_date'];
		// 	$to_date = $this->_request['to_date'];
			
			
		// 	$current_date = date('Y-m-d');
        //     $current_month_start = date('Y-m-01');  
        //     $current_month_end = date('Y-m-t');    
            
        //     if (empty($from_date) || empty($to_date)) {
        //         $from_date = $current_month_start;
        //         $to_date = $current_month_end;
        //     }
			
		// 	try
		// 	{
		// 		$result = array();
				
		// 		$sql = mysqli_query($this->db, "SELECT 
        //             COUNT(*) as `total_bookings`,
        //             COUNT(CASE WHEN status = 'Pending' THEN 1 END) as `pending_count`,
        //             COUNT(CASE WHEN status = 'Accepted' THEN 1 END) as `accepted_count`,
        //             COUNT(CASE WHEN status = 'Rejected' THEN 1 END) as `rejected_count`,
        //             COUNT(CASE WHEN status = 'Assigned' THEN 1 END) as `assigned_count`,
        //             COUNT(CASE WHEN status = 'Billed' THEN 1 END) as `billed_count`
        //         FROM operator_bookings `ob`
        //         WHERE operator_id = '$operator_id' AND ob.created BETWEEN '$from_date' AND '$to_date'");
					
		// 		if(mysqli_num_rows($sql) > 0)
		// 		{
		// 			$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
		// 		}
				
				
		// 		$sql2 = mysqli_query($this->db, "
        //             SELECT 
        //                 b.taxi_type_id, 
        //                 tt.name AS taxi_type_name, 
        //                 COUNT(*) AS taxi_type_count
        //             FROM operator_bookings ob
        //             LEFT JOIN bookings b ON b.id = ob.booking_id
        //             LEFT JOIN taxi_types tt ON b.taxi_type_id = tt.id
        //             WHERE ob.operator_id = '$operator_id' AND ob.created BETWEEN '$from_date' AND '$to_date'
        //             GROUP BY b.taxi_type_id, tt.name
        //         ");
                
        //         if(mysqli_num_rows($sql2) > 0)
        //         {
        //             $result2 = [];
        //             while ($row = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
        //                 // Skip results where taxi_type_id or taxi_type_name is NULL
        //                 if ($row['taxi_type_id'] !== NULL && $row['taxi_type_name'] !== NULL) {
        //                     $result2[] = [
        //                         'taxi_type_id' => $row['taxi_type_id'],
        //                         'taxi_type_name' => $row['taxi_type_name'],
        //                         'taxi_type_count' => $row['taxi_type_count']
        //                     ];
        //                 }
        //             }
        //         }
                
        //         $sql3 = mysqli_query($this->db, "
        //             SELECT 
        //                 b.tour_type, 
        //                 CASE
        //                     WHEN b.tour_type = '0' THEN 'Radio'
        //                     WHEN b.tour_type = '1' THEN 'Local'
        //                     WHEN b.tour_type = '2' THEN 'Outstation' 
        //                 END AS `trip_type`,
        //                 COUNT(*) AS trip_count
        //             FROM operator_bookings ob
        //             LEFT JOIN bookings b ON b.id = ob.booking_id
        //             WHERE ob.operator_id = '$operator_id' AND ob.created BETWEEN '$from_date' AND '$to_date'
        //             GROUP BY b.tour_type
        //         ");
                
        //         if(mysqli_num_rows($sql3) > 0)
        //         {
        //             $result3 = [];
        //             while ($row = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
        //                 // Store each result with tour_type and the human-readable trip_type
        //                 if ($row['tour_type'] !== NULL && $row['trip_type'] !== NULL) {
        //                     $result3[] = [
        //                         'tour_type' => $row['tour_type'],
        //                         'trip_type' => $row['trip_type'],
        //                         'trip_count' => $row['trip_count']
        //                     ];
        //                 }
        //             }
        //         }

        //     $result = array('access_token' => $token_id,'Bookings'=>$result, 'TaxiType' => $result2, 'TripType'=>$result3);
		// 		$success = array('success' => "1", "error" => "","response"=>$result);
		// 		$this->response($this->json($success), 200);
		// 	}
		// 	catch(Exception $e)
		// 	{
		// 		$response = array('success' => "0", 'error' => $e->getMessage());
		// 		$this->response($this->json($response),200);
		// 	}
		// }


	private function dashboard()
{
    $token_id = $this->_request['access_token'];    
    $operator = $this->getOperator($token_id);
    $operator_id = $operator['id'];

    try {
        $result = array();

        
       $sql = mysqli_query($this->db, "SELECT 
					COUNT(*) as `total_bookings`,

					COUNT(CASE WHEN ob.status = 'Pending' THEN 1 END) as `pending_count`,
					COUNT(CASE WHEN ob.status = 'Accepted' THEN 1 END) as `accepted_count`,
					COUNT(CASE WHEN ob.status = 'Rejected' THEN 1 END) as `rejected_count`,
					COUNT(CASE WHEN ob.status = 'Assigned' THEN 1 END) as `assigned_count`,
					COUNT(CASE WHEN ob.status = 'Billed' THEN 1 END) as `billed_count`,

				
					COUNT(
						CASE 
							WHEN DATE(b.pickup_datetime) = CURDATE()
							AND DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime
							AND ob.is_assigned = 1
							THEN 1
						END
					) as `today_assigned_count`,

				
					COUNT(
						CASE 
							WHEN DATE(b.pickup_datetime) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
							AND DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime
							AND ob.is_assigned = 1
							THEN 1
						END
					) as `tomorrow_assigned_count`,

				
					COUNT(
						CASE 
							WHEN DATE(b.pickup_datetime) = CURDATE()
							AND DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime
							AND ob.is_assigned = 0
							AND ob.is_rejected = 0
							THEN 1
						END
					) as `today_unassigned_count`,

					
					COUNT(
						CASE 
							WHEN DATE(b.pickup_datetime) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
							AND DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime
							AND ob.is_assigned = 0
							AND ob.is_rejected = 0
							THEN 1
						END
					) as `tomorrow_unassigned_count`

				FROM operator_bookings ob
				LEFT JOIN bookings b ON b.id = ob.booking_id
				WHERE ob.operator_id = '$operator_id'
				AND DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime
			");
                
        if(mysqli_num_rows($sql) > 0) {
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
            WHERE ob.operator_id = '$operator_id' 
              AND NOW() < b.pickup_datetime
            GROUP BY b.taxi_type_id, tt.name
        ");
        
        if(mysqli_num_rows($sql2) > 0) {
            $result2 = [];
            while ($row = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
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
            WHERE ob.operator_id = '$operator_id' 
              AND NOW() < b.pickup_datetime
            GROUP BY b.tour_type
        ");
        
        if(mysqli_num_rows($sql3) > 0) {
            $result3 = [];
            while ($row = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                if ($row['tour_type'] !== NULL && $row['trip_type'] !== NULL) {
                    $result3[] = [
                        'tour_type' => $row['tour_type'],
                        'trip_type' => $row['trip_type'],
                        'trip_count' => $row['trip_count']
                    ];
                }
            }
        }

        $result = array(
            'access_token' => $token_id,
            'Bookings' => $result,
            'TaxiType'  => $result2,
            'TripType'  => $result3
        );

        $success = array('success' => "1", "error" => "","response"=>$result);
        $this->response($this->json($success), 200);

    } catch(Exception $e) {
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


		 private function getAllBookings()
		{
			$token_id = $this->_request['access_token'];	
			$operator = $this->getOperator($token_id);
			
			$operator_id = $operator['id'];
			$type = $this->_request['type'];
			
			$page_no = $this->_request['page_no'];
    
            if (empty($page_no))
                $page_no = 1;
    
            $limit_from = ($page_no - 1) * 10;
    
            $next_limit_from = $page_no * 10;
    
            $has_more_bookings = 0;
			
			try
			{
				if($type=="payment_paid" OR $type=="payment_partial"){

				$query = "SELECT b.id,b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`,osi.usage_reject_reason `usage_cancel_reason`,ob.reject_reson `vendor_cancel_reason`,osi.start_km,osi.end_km,osi.start_km,osi.end_km,osi.bill_amount,osi.bill_number,osi.taxivaxi_comment_by,osi.adjustment_amount,osi.basic_service_tax,osi.kkc,osi.sbc,osi.igst,osi.cgst,osi.sgst,osi.tds,osi.amount_payable,osi.is_paid,osi.operator_bill_date,osi.recorded_base_package,osi.recorded_extra_kms_charge,osi.recorded_extra_hours_charge,osi.recorded_driver_allowance,osi.recorded_fuel_charge,
					osi.comment_level_1,
					osi.adjustment_level_1,
					osi.comment_level_2,
					osi.adjustment_level_2,
					osi.amount_payable_level_2,
					osi.system_operator_amount_base,
					osi.system_operator_amount_extra_kms,
					osi.system_operator_amount_extra_hours,
					osi.system_operator_amount_driver_allowance,
					osi.system_operator_amount_fuel_allowance,
					osi.system_operator_amount_ex_tax,
					osi.system_operator_amount_extras,
					osi.system_operator_amount_tax,
					osi.system_operator_amount_tds,
					osi.system_operator_amount,
					osi.advance_paid,
					osi.status,
					osi.level_2_by,
					osi.level_1_by,
					osi.final_payment_amount,
					osi.operator_comment,
					osi.total_ex_tax,
					osi.modified_by,
					osi.is_bill_id_available,oap.payment_date,oap.payment_amount,oap.payment_slip,
				CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`,
                r.package_name `rate_name`,r.hours
				from bookings `b`
				left join rates `r` on b.rate_id = r.id
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				left join operator_self_invoices `osi` on b.id = osi.booking_id
				INNER join operator_advance_payments `oap` on b.id = oap.booking_id
				where ob.operator_id = '$operator_id'";

				}else{

				
				$query = "SELECT b.id,b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`,osi.usage_reject_reason `usage_cancel_reason`,ob.reject_reson `vendor_cancel_reason`,osi.start_km,osi.end_km,osi.start_km,osi.end_km,osi.bill_amount,osi.bill_number,osi.taxivaxi_comment,osi.taxivaxi_comment_by,osi.adjustment_amount,osi.basic_service_tax,osi.kkc,osi.sbc,osi.igst,osi.cgst,osi.sgst,osi.tds,osi.amount_payable,osi.is_paid,osi.operator_bill_date,osi.recorded_base_package,osi.recorded_extra_kms_charge,osi.recorded_extra_hours_charge,osi.recorded_driver_allowance,osi.recorded_fuel_charge,
					osi.comment_level_1,
					osi.adjustment_level_1,
					osi.comment_level_2,
					osi.adjustment_level_2,
					osi.amount_payable_level_2,
					osi.system_operator_amount_base,
					osi.system_operator_amount_extra_kms,
					osi.system_operator_amount_extra_hours,
					osi.system_operator_amount_driver_allowance,
					osi.system_operator_amount_fuel_allowance,
					osi.system_operator_amount_ex_tax,
					osi.system_operator_amount_extras,
					osi.system_operator_amount_tax,
					osi.system_operator_amount_tds,
					osi.system_operator_amount,
					osi.advance_paid,
					osi.status,
					osi.level_2_by,
					osi.level_1_by,
					osi.final_payment_amount,
					osi.operator_comment,
					osi.total_ex_tax,
					osi.modified_by,
					osi.is_bill_id_available,oap.payment_date,oap.payment_amount,oap.payment_slip,
				CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS `trip`,
                r.package_name `rate_name`,r.hours
				from bookings `b`
				left join rates `r` on b.rate_id = r.id
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				left join operator_self_invoices `osi` on b.id = osi.booking_id
				left join operator_advance_payments `oap` on b.id = oap.booking_id
				where ob.operator_id = '$operator_id'";

				}

			 

				switch($type)
				{
					case 'pending_upcomming':  
					{
						$query .= " and NOW() < b.pickup_datetime and b.is_assign = 0 AND ob.is_assigned = 0 AND ob.is_rejected = 0 AND b.status_auth_taxivaxi!=2 AND b.status_user!=2 AND b.status_auth1!=2 AND b.status_auth2!=2";
						break;
					}
					case 'assign_upcomming': 
					{
						$query .= " and NOW() < b.pickup_datetime and b.is_assign = 1 AND ob.is_assigned = 1 and ob.is_rejected = 0 AND b.status_auth_taxivaxi!=2 AND b.status_user!=2 AND b.status_auth1!=2 AND b.status_auth2!=2";
						break;
					}
				    case 'current':
                    {
                        $query .= " AND NOW() > b.pickup_datetime
                            AND NOW() < (
                                CASE
                                    WHEN b.tour_type = '2' THEN 
                                        DATE_ADD(b.pickup_datetime, INTERVAL (b.days * 24) HOUR)
                                    ELSE
                                        DATE_ADD(b.pickup_datetime, INTERVAL IFNULL(r.hours, 0) HOUR)
                                END
                            )
                            AND ob.is_assigned = 1 AND ob.is_rejected = 0 AND b.is_assign = 1 AND b.status_auth_taxivaxi!=2 AND b.status_user!=2 AND b.status_auth1!=2 AND b.status_auth2!=2
                        ";
                        break;
                    }

					case 'completed': 
					{
						$query .= " AND NOW() > (
                                CASE
                                    WHEN b.tour_type = '2' THEN 
                                        DATE_ADD(b.pickup_datetime, INTERVAL (b.days * 24) HOUR)
                                    ELSE
                                        DATE_ADD(b.pickup_datetime, INTERVAL IFNULL(r.hours, 0) HOUR)
                                END
                            )
				        and ob.is_assigned = 1 and ob.is_rejected = 0 AND (osi.id IS NULL OR osi.id = 0)";
						break;
					}
					case 'unassign_cancelled': 
					{
						$query .= " AND b.is_assign=0 AND (b.status_user=2 OR b.status_auth1=2 OR b.status_auth2=2 OR b.status_auth_taxivaxi=2 OR ob.is_rejected = 1) ";
						break;
					}
					case 'assigned_cancelled': 
					{
						$query .= " AND b.is_assign=1 AND (b.status_user=2 OR b.status_auth1=2 OR b.status_auth2=2 OR b.status_auth_taxivaxi=2 OR ob.is_rejected = 1) ";
						break;
					}
					case 'usage_unapproved': 
					{
						$query .= " and osi.invoice_approval_status=0 ";
						break;
					}
					case 'usage_approved': 
					{
						$query .= " and osi.invoice_approval_status=1 ";
						break;
					}
					case 'usage_rejected': 
					{
						$query .= " and osi.invoice_approval_status=2 ";
						break;
					}
					case 'usage_paid': 
					{
						$query .= " and osi.invoice_approval_status=3 ";
						break;
					}
					case 'payment_paid': 
						{
							$query .= " AND osi.amount_payable_level_2 IS NOT NULL
										AND IFNULL(oap.payment_amount,0) >= osi.amount_payable_level_2 ";
							break;
						}

						case 'payment_pending': 
						{
							$query .= " AND osi.amount_payable_level_2 IS NOT NULL
										AND (
												oap.payment_amount IS NULL 
												OR oap.payment_amount = 0
											) ";
							break;
						}

						case 'payment_partial': 
						{
							$query .= " AND osi.amount_payable_level_2 IS NOT NULL
										AND oap.payment_amount > 0
										AND oap.payment_amount < osi.amount_payable_level_2 ";
							break;
						}

				}
				
				if($type=='completed'){
				    $query2 = $query . " order by b.pickup_datetime desc LIMIT $next_limit_from,10";
				    $query .= " order by b.pickup_datetime desc LIMIT $limit_from,10";
				}else{
				   $query2 = $query . " order by b.pickup_datetime asc LIMIT $next_limit_from,10";
				$query .= " order by b.pickup_datetime ASC LIMIT $limit_from,10"; 
				}
				
				
				$sql2 = mysqli_query($this->db, $query2);
                if (mysqli_num_rows($sql2) > 0) {
                    $has_more_bookings = '1';
                }
              
				$sql = mysqli_query($this->db, $query);
				
				$result = array();
				
				if(mysqli_num_rows($sql) > 0)
				{
					while($res = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
					    if($res['tour_type'] == '0')
    					{
    						$res['trip_type'] = 'Radio Taxi';
    					}
    					elseif($res['tour_type'] == '1')
    					{
    						$res['trip_type'] = 'Local Package';	
    					}
    					else
    					{
    						$res['trip_type'] = 'Outstation';
    					}

						$result[] = $res;
					}
				}
				else
				{
					$response = array('success' => "1", 'error' => 'No Result Found');
					$this->response($this->json($response),200);
				}
				  $result = array('access_token' => $token_id,'has_more_bookings' => strval($has_more_bookings),'Bookings'=>$result);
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
		
		// private function uploadDutySlip()
		// {
		// 	 $token_id = $this->_request['access_token'];	
		// 	$operator = $this->getOperator($token_id);
		// 	$operator_id = $operator['id'];
		// 	$booking_id = $this->_request['booking_id'];
			
		// 	$img_string = $this->_request['img_string'];
		// 	$img_ext = $this->_request['img_ext'];




			
			
		// 	try
		// 	{
		// 		$img_name = $this->save_image($img_string,$img_ext,'duty_slips/operators',$booking_id);
		// 		$img_url = BASE_IMG_URL."duty_slips/operators/".$img_name;

				
		// 		$query = "UPDATE bookings set duty_slip_operator = '$img_url' where id = '$booking_id'";
		// 		mysqli_query($this->db, $query);
				
				
				
		// 		$result = array('booking_id' => $booking_id, 'duty_slip' => $img_url);
		// 		$result = array('access_token' => $token_id,'booking'=>$result);
		// 		$success = array('success' => "1", 'message' => "Duty Slip uploaded successfully", 'error' => "","response"=>$result);
		// 		$this->response($this->json($success), 200);
		// 	} 
		// 	catch (Exception $e) 
		// 	{
		// 		$response = array('success' => "0", 'error' => $e->getMessage());
		// 		$this->response($this->json($response),200);
		// 	}
		// }



		private function uploadDutySlip()
{
    // $token_id = $this->_request['access_token'];	
    // $operator = $this->getOperator($token_id);
    $operator_id ="15";

    $booking_id = $this->_request['booking_id'];
    $img_string = $this->_request['img_string'];
    $img_ext = $this->_request['img_ext'];

    $tour_type = $this->_request['tour_type'];
    $rate_id = $this->_request['rate_id'];
    $package_name = $this->_request['package_name'];
    $taxi_type = $this->_request['taxi_type'];
    $pickup_date = $this->_request['pickup_date'];
    $pickup_time = $this->_request['pickup_time'];
    $drop_date = $this->_request['drop_date'];
    $drop_time = $this->_request['drop_time'];
    $hours_done = floatval($this->_request['hours_done']);
    $days_done = floatval($this->_request['days_done']);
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
    $extras = $this->_request['extras'];
    $driver = floatval($this->_request['driver']);
    $base_rate = floatval($this->_request['base_rate']);
    $total_ex_tax = floatval($this->_request['total_ex_tax']);
    $tax_rate = floatval($this->_request['tax_rate']);
    $tax = floatval($this->_request['tax']);
    $sub_total = floatval($this->_request['sub_total']);

    try {
        $sql = mysqli_query($this->db, "SELECT id FROM operator_invoices WHERE booking_id = '$booking_id'");

        if (mysqli_num_rows($sql) > 0) {
            $this->sendErrorResponse('Operator Invoice already exist for this booking');
            return;
        }

        mysqli_query($this->db, "INSERT INTO operator_invoices 
            (booking_id,tour_type,rate_id,pickup_date,pickup_time,drop_date,drop_time,
            hours_done,days_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,
            start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,
            extras,driver,base_rate,total_ex_tax,tax_rate,tax,sub_total,
            package_name,status,previous_status)
            VALUES 
            ('$booking_id','$tour_type','$rate_id','$pickup_date','$pickup_time',
            '$drop_date','$drop_time','$hours_done','$days_done','$allowed_hrs',
            '$extra_hours','$hour_rate','$extra_hours_charge','$start_km','$end_km',
            '$kms_done','$allowed_kms','$extra_kms','$km_rate','$extra_kms_charge',
            '$extras','$driver','$base_rate','$total_ex_tax','$tax_rate','$tax',
            '$sub_total','$package_name',1,0)");

        $invoice_id = mysqli_insert_id($this->db);

        if ($invoice_id) {
            mysqli_query($this->db, "UPDATE bookings 
                SET is_op_invoice=1, op_invoice_id='$invoice_id', op_invoice_amount = '$sub_total' 
                WHERE id = '$booking_id'");

            $success_msg = "Invoice Generated Successfully for Booking ID #$booking_id";

            try {
                $img_name = $this->save_image($img_string, $img_ext, 'duty_slips/operators', $booking_id);
                $img_url = BASE_IMG_URL . "duty_slips/operators/" . $img_name;

                $query = "UPDATE bookings SET duty_slip_operator = '$img_url' WHERE id = '$booking_id'";
                mysqli_query($this->db, $query);

                $result = array('booking_id' => $booking_id, 'duty_slip' => $img_url);
                $result = array('access_token' => $token_id, 'booking' => $result);
                $success = array('success' => "1", 'message' => "Duty Slip uploaded successfully", 'error' => "", "response" => $result);

                $this->response($this->json($success), 200);
            } catch (Exception $e) {
                $response = array('success' => "0", 'error' => $e->getMessage());
                $this->response($this->json($response), 200);
            }
        }

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}



		public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL)
{
    $image_ext = ltrim($image_ext, '.');
    $imageData = base64_decode($base64_string);
    if ($imageData === false) {
        throw new Exception("Invalid base64 image string");
    }

    if ($image_name) {
        $img_name = $image_name . "." . $image_ext;
    } else {
        $img_name = time() . "." . $image_ext;
    }

    $folderPath = BASE_IMG_PATH . $folder_name;
    $filePath   = $folderPath . "/" . $img_name;

    if (!is_dir($folderPath)) {
        if (!mkdir($folderPath, 0777, true)) {
            throw new Exception("Failed to create directory: " . $folderPath);
        }
    }

    $fp = fopen($filePath, 'wb');
    if (!$fp) {
        throw new Exception("Unable to open file for writing: " . $filePath);
    }
    fwrite($fp, $imageData);
    fclose($fp);

    return $img_name;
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
                    END AS `trip`,osi.recorded_base_package,osi.recorded_extra_kms_charge,osi.recorded_extra_hours_charge,osi.recorded_driver_allowance,osi.recorded_fuel_charge,osi.bill_number,osi.bill_amount,
                    osi.start_km,osi.end_km,osi.sgst,osi.cgst,osi.igst,osi.operator_bill_date,oi.extras,osi.amount_payable_level_2,oap.payment_date,oap.payment_amount,oap.payment_slip,oap.voucher_id
					from bookings `b` 
					left join operator_bookings `ob` on b.id = ob.booking_id
					left join operator_invoices `oi` on ob.id = oi.booking_id
					left join rates `r` on b.rate_id = r.id  
					left join cities `c` on b.city_id = c.id
					left join operator_taxis `t` on ob.taxi_id = t.id
					left join taxi_models `tm` on t.taxi_model_id = tm.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					left join operator_self_invoices `osi` on b.id = osi.booking_id
					left join operator_advance_payments `oap` on b.id = oap.booking_id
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


private function cancelBooking()
{
    $token_id     = $this->_request['access_token'];    
    $operator     = $this->getOperator($token_id);
    $booking_id   = $this->_request['booking_id'];
    $reject_reson = mysqli_real_escape_string($this->db, $this->_request['vendor_cancel_reason']);

    try
    {

       
        $query = mysqli_query($this->db, "
            UPDATE operator_bookings SET
                is_rejected = '1',
                reject_time = NOW(),
                status = 'Rejected',
                reject_reson = '$reject_reson'
            WHERE booking_id = '$booking_id'
        ");

        
        mysqli_query($this->db, "
            UPDATE bookings SET
                operator_id = NULL,
                operator_name = '',
                operator_email = '',
                operator_contact = '',
                operator_package = '',
                operator_rate_id = NULL,
                instruction_to_operator = ''
            WHERE id = '$booking_id'
        ");

        if($query)
        {
            $result = array(
                'booking_id' => $booking_id,
                'message' => 'Booking Rejected Successfully'
            );                    

            $success = array(
                'success' => "1",
                "error"   => "",
                "response"=> $result
            );

            $this->response($this->json($success), 200);
        }
        else
        {
            $response = array(
                'success' => "0",
                'error'   => 'Could not Reject!!'
            );

            $this->response($this->json($response),200);
        }

    } 
    catch (Exception $e) 
    {
        $response = array(
            'success' => "0",
            'error'   => $e->getMessage()
        );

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
					$response = sendESMS($driver_contact, $m);

				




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

    // Analytics Report

	private function getMonthandYearwiseAnalyticsBookingsDone()
{
    try {
        $token_id = $this->_request['access_token'];    
        $operator = $this->getOperator($token_id);
        $operator_id = $operator['id'];

        $month = $this->_request['month']; 
        $year  = $this->_request['year'];  

      
        $query = "
            SELECT
                ob.*,                
                oi.*,                      
                c.name AS city_name,
                tt.name AS taxi_type_name,
                tm.name AS taxi_model_name,
                i.sub_total AS bill_amount,
                i.status AS invoice_status,
                i.previous_status AS invoice_previous_status,
                i.comment_taxivaxi AS invoice_comment_taxivaxi,
                i.comment_client AS invoice_comment_client,
                i.bill_id,
                i.accepted_by,
                i.rejected_by,
                i.created AS invoice_created,
                bill.bill_reference_no,
                i.spoc_reject_time,
                i.admin_reject_time,
                i.approval_comment,
                i.proof_of_approval,
                u.user_cid,
                u.user_name,
                a.corporate_code,
                a.corporate_name,
                ta.username AS invoice_approved_by
            FROM operator_bookings ob
            LEFT JOIN bookings b ON b.id = ob.booking_id
            LEFT JOIN operator_invoices oi ON b.id = oi.booking_id
            LEFT JOIN user_bookings ub ON ub.booking_id = b.id
            LEFT JOIN invoice i ON b.invoice_id = i.id
            LEFT JOIN users u ON ub.user_id = u.id
            LEFT JOIN admins a ON b.admin_id = a.id
            LEFT JOIN cities c ON b.city_id = c.id
            LEFT JOIN taxi_types tt ON b.taxi_type_id = tt.id
            LEFT JOIN taxi_models tm ON b.taxi_model_id = tm.id
            LEFT JOIN bills bill ON i.bill_id = bill.id
            LEFT JOIN taxivaxi_admins ta ON ta.id = i.invoice_approved_by
            WHERE MONTH(ob.created) = '$month'
              AND YEAR(ob.created) = '$year'
              AND ob.is_assigned = 1 
              AND ob.is_rejected = 0
              AND ob.operator_id = '$operator_id'
        ";

        $sql = mysqli_query($this->db, $query);

        $result = [];
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $rlt;
            }
        }

       
        $countQuery = "
            SELECT COUNT(*) AS total_bookings
            FROM operator_bookings ob
            WHERE MONTH(ob.created) = '$month'
              AND YEAR(ob.created) = '$year'
              AND ob.is_assigned = 1 
              AND ob.is_rejected = 0
              AND ob.operator_id = '$operator_id'
        ";

        $countResult = mysqli_query($this->db, $countQuery);
        $countRow = mysqli_fetch_assoc($countResult);
        $totalBookings = $countRow['total_bookings'] ?? 0;

        $response = [
            'success' => "1",
            "error"   => ($totalBookings == 0 ? "No Result Found" : ""),
            "response" => [
                'access_token' => $token_id,
                'BookingCount' => (double) $totalBookings,
                'Bookings'     => $result
            ]
        ];
        $this->response($this->json($response), 200);

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}






private function getOperatorWiseDutySlipBookingsstatus()
{
    $token_id   = $this->_request['access_token'];	
    $operator   = $this->getOperator($token_id);
    $operator_id = $operator['id'];

    try {
       $sql = mysqli_query(
    $this->db,
    "SELECT 
        ob.*,
        b.id,
        b.reference_no,
        c.name AS city_name,
        r.package_name,
        b.duty_slip_status,
        b.tour_type,
        oi.*,  
        CASE
            WHEN b.tour_type = '0' THEN 'Radio'
            WHEN b.tour_type = '1' THEN 'Local'
            WHEN b.tour_type = '2' THEN 'Outstation'
            ELSE 'Unknown'
        END AS trip
    FROM bookings b
    LEFT JOIN rates r ON b.rate_id = r.id
    LEFT JOIN cities c ON b.city_id = c.id
    LEFT JOIN operator_bookings ob ON ob.booking_id = b.id
    LEFT JOIN operator_invoices oi ON oi.Booking_id = b.id
    WHERE ob.operator_id = $operator_id
    ORDER BY b.pickup_datetime DESC"
);

        if (mysqli_num_rows($sql) > 0) {
            $result = [];
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

            
                switch ($rlt['duty_slip_status']) {
                    case 1: $rlt['duty_slip_status'] = "Duty slip not uploaded"; break;
                    case 2: $rlt['duty_slip_status'] = "Duty Slips received and accepted"; break;
                    case 3: $rlt['duty_slip_status'] = "Duty Slips Sent for Upload"; break;
                    case 4: $rlt['duty_slip_status'] = "Uploaded pending client approval and Vendor Payment"; break;
                    case 5: $rlt['duty_slip_status'] = "Approved by client and Vendor Payment"; break;
                    case 6: $rlt['duty_slip_status'] = "Uploaded and Vendor Payment Done"; break;
                    default: $rlt['duty_slip_status'] = "Unknown"; break;
                }

                // Tour type mapping
                switch ($rlt['tour_type']) {
                    case 1: $rlt['tour_type'] = "Local"; break;
                    case 2: $rlt['tour_type'] = "Outstation"; break;
                    default: $rlt['tour_type'] = "Radio"; break;
                }

                $result[] = $rlt;
            }	

            $responseData = [
                'access_token' => $token_id ?? null, 
                'Bookings'     => $result
            ];

            $success = [
                'success'  => "1",
                "error"    => "",
                "response" => $responseData
            ];
            $this->response($this->json($success), 200);

        } else {
            $response = [
                'success'      => "0",
                'error'        => 'No Result Found',
                'PendingCount' => 0
            ];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}


private function getUploadedDutySlipDetail()
{
    $token_id   = $this->_request['access_token'];	
    $operator   = $this->getOperator($token_id);
    $operator_id = $operator['id'];

    try {
       $sql = mysqli_query(
    $this->db,
    "SELECT 
        ob.*,
        b.id,
        b.reference_no,
        c.name AS city_name,
        r.package_name,
        b.duty_slip_status,
        b.tour_type,
        oi.*,  
        CASE
            WHEN b.tour_type = '0' THEN 'Radio'
            WHEN b.tour_type = '1' THEN 'Local'
            WHEN b.tour_type = '2' THEN 'Outstation'
            ELSE 'Unknown'
        END AS trip
    FROM bookings b
    LEFT JOIN rates r ON b.rate_id = r.id
    LEFT JOIN cities c ON b.city_id = c.id
    LEFT JOIN operator_bookings ob ON ob.booking_id = b.id
    LEFT JOIN operator_invoices oi ON oi.Booking_id = b.id
    WHERE ob.operator_id = $operator_id
    ORDER BY b.pickup_datetime DESC"
);

        if (mysqli_num_rows($sql) > 0) {
            $result = [];
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

            
                switch ($rlt['duty_slip_status']) {
                    case 1: $rlt['duty_slip_status'] = "Duty slip not uploaded"; break;
                    case 2: $rlt['duty_slip_status'] = "Duty Slips received and accepted"; break;
                    case 3: $rlt['duty_slip_status'] = "Duty Slips Sent for Upload"; break;
                    case 4: $rlt['duty_slip_status'] = "Uploaded pending client approval and Vendor Payment"; break;
                    case 5: $rlt['duty_slip_status'] = "Approved by client and Vendor Payment"; break;
                    case 6: $rlt['duty_slip_status'] = "Uploaded and Vendor Payment Done"; break;
                    default: $rlt['duty_slip_status'] = "Unknown"; break;
                }

                // Tour type mapping
                switch ($rlt['tour_type']) {
                    case 1: $rlt['tour_type'] = "Local"; break;
                    case 2: $rlt['tour_type'] = "Outstation"; break;
                    default: $rlt['tour_type'] = "Radio"; break;
                }

                $result[] = $rlt;
            }	

            $responseData = [
                'access_token' => $token_id ?? null, 
                'Bookings'     => $result
            ];

            $success = [
                'success'  => "1",
                "error"    => "",
                "response" => $responseData
            ];
            $this->response($this->json($success), 200);

        } else {
            $response = [
                'success'      => "0",
                'error'        => 'No Result Found',
                'PendingCount' => 0
            ];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}



private function getOperatorWisePendingDutySlipBookingscount()
{
    $token_id = $this->_request['access_token'];    
    $operator = $this->getOperator($token_id);
    $operator_id = $operator['id'];

    try {
        $sql = mysqli_query(
            $this->db,
            "SELECT 
                b.id AS booking_id,
                b.reference_no,
                b.pickup_datetime,
                b.pickup_location,
                b.drop_location,
                b.trip_status,
                b.tour_type,
                b.duty_slip_operator,
                b.duty_slip_status,
                c.name AS city_name,
                r.package_name,
                CASE
                    WHEN b.tour_type = '0' THEN 'Radio'
                    WHEN b.tour_type = '1' THEN 'Local'
                    WHEN b.tour_type = '2' THEN 'Outstation' 
                END AS trip
            FROM bookings b
            INNER JOIN rates r ON b.rate_id = r.id 
            INNER JOIN cities c ON b.city_id = c.id 
            WHERE b.operator_id = '$operator_id' 
              AND b.duty_slip_operator = ''
            ORDER BY b.pickup_datetime DESC"
        );
        
        if (mysqli_num_rows($sql) > 0) {
            $result = [];
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                switch ($rlt['duty_slip_status']) {
                    case 1: $rlt['duty_slip_status'] = "Duty slip not uploaded"; break;
                    case 2: $rlt['duty_slip_status'] = "Duty Slips received and accepted"; break;
                    case 3: $rlt['duty_slip_status'] = "Duty Slips Sent for Upload"; break;
                    case 4: $rlt['duty_slip_status'] = "Uploaded pending client approval and Vendor Payment"; break;
                    case 5: $rlt['duty_slip_status'] = "Approved by client and Vendor Payment"; break;
                    case 6: $rlt['duty_slip_status'] = "Uploaded and Vendor Payment Done"; break;
                    default: $rlt['duty_slip_status'] = "Unknown"; break;
                }

                switch ($rlt['tour_type']) {
                    case 1: $rlt['tour_type'] = "Local"; break;
                    case 2: $rlt['tour_type'] = "Outstation"; break;
                }

                $result[] = $rlt;
            }    

            $countQuery = "
                SELECT COUNT(*) AS pending_count
                FROM bookings b
                WHERE b.operator_id = '$operator_id'
                  AND b.duty_slip_operator = ''
            ";
            $countResult = mysqli_query($this->db, $countQuery);
            $countRow = mysqli_fetch_assoc($countResult);
            $pendingCount = $countRow['pending_count'];

            $responseData = [
                'access_token' => $token_id, 
                'PendingCount' => (double)$pendingCount,
                'Bookings'     => $result
            ];

            $success = [
                'success'  => "1",
                "error"    => "",
                "response" => $responseData
            ];
            $this->response($this->json($success), 200);

        } else {
          
            $responseData = [
                'access_token' => $token_id,
                'PendingCount' => (double)0,
                'Bookings'     => []
            ];

            $response = [
                'success'  => "1",
                'error'    => 'No Result Found',
                'response' => $responseData
            ];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}



private function getCompletedBookingsDetails()
{
    $token_id = $this->_request['access_token'];    
    $operator = $this->getOperator($token_id);
    $operator_id = $operator['id'];
    
    try {
        $query = "SELECT 
            b.id, 
            b.reference_no, 
            b.pickup_location, 
            b.pickup_datetime,
            b.tour_type, 
            tt.name AS `taxi_type`, 
            tm.name AS `taxi_model`,
            t.reg_no, 
            ob.driver_name,
            ob.driver_contact, 
            ob.created AS `operator_assign_time`,
            ob.is_accepted AS `accepted_by_operator`, 
            ob.is_rejected AS `rejected_by_operator`,
            ob.is_assigned AS `assigned_by_operator`,
            ob.status AS `operator_status`,
            CASE
                WHEN b.tour_type = '0' THEN 'Radio'
                WHEN b.tour_type = '1' THEN 'Local'
                WHEN b.tour_type = '2' THEN 'Outstation' 
            END AS `trip`,
            r.package_name AS `rate_name`,
            oi.sub_total
        FROM bookings b
        LEFT JOIN rates r ON b.rate_id = r.id
        LEFT JOIN operator_bookings ob ON b.id = ob.booking_id
        LEFT JOIN operator_taxis t ON ob.taxi_id = t.id
        LEFT JOIN taxi_types tt ON b.taxi_type_id = tt.id
        LEFT JOIN taxi_models tm ON t.taxi_model_id = tm.id
        LEFT JOIN operator_invoices oi ON b.id = oi.booking_id
        WHERE ob.operator_id = '$operator_id'
          AND NOW() > (
                CASE
                    WHEN b.tour_type = '0' THEN DATE_ADD(b.pickup_datetime, INTERVAL 8 HOUR)
                    WHEN b.tour_type = '1' THEN DATE_ADD(b.pickup_datetime, INTERVAL 20 HOUR)
                    WHEN b.tour_type = '2' THEN DATE_ADD(b.pickup_datetime, INTERVAL (b.days * 24) HOUR)
                END
            )
          AND ob.is_assigned = 1 
          AND ob.is_rejected = 0
        ORDER BY b.pickup_datetime ASC";
        
        $sql = mysqli_query($this->db, $query);
        
        $result = array();
        $total_earn_money = 0; 
        
        if (mysqli_num_rows($sql) > 0) {
            while ($res = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $res;
                if (isset($res['sub_total']) && is_numeric($res['sub_total'])) {
                    $total_earn_money += $res['sub_total'];
                }
            }
        }
        
        
        $result_data = array(
            'access_token'      => $token_id,
            'total_earn_amount' => (double) $total_earn_money,  
            'bookings_count'    => (double) count($result)        
        );
        
        $success = array(
            'success'  => "1", 
            'error'    => (count($result) === 0 ? "No Record Found" : ""), 
            'response' => $result_data
        );
        $this->response($this->json($success),200);
        
    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response),200);
    }
}




private function getCompletedBookingsDetailsAll()
{
    $token_id = $this->_request['access_token'];    
    $operator = $this->getOperator($token_id);
    
    $operator_id = $operator['id'];
    
    try {
        $query = "SELECT 
            b.id, 
            b.reference_no, 
            b.pickup_location, 
            b.pickup_datetime,
            b.tour_type, 
            tt.name AS `taxi_type`, 
            tm.name AS `taxi_model`,
            t.reg_no, 
            ob.driver_name,
            ob.driver_contact, 
            ob.created AS `operator_assign_time`,
            ob.is_accepted AS `accepted_by_operator`, 
            ob.is_rejected AS `rejected_by_operator`,
            ob.is_assigned AS `assigned_by_operator`,
            ob.status AS `operator_status`,
            CASE
                WHEN b.tour_type = '0' THEN 'Radio'
                WHEN b.tour_type = '1' THEN 'Local'
                WHEN b.tour_type = '2' THEN 'Outstation' 
            END AS `trip`,
            r.package_name AS `rate_name`,
            oi.sub_total
        FROM bookings b
        LEFT JOIN rates r 
            ON b.rate_id = r.id
        LEFT JOIN operator_bookings ob 
            ON b.id = ob.booking_id
        LEFT JOIN operator_taxis t 
            ON ob.taxi_id = t.id
        LEFT JOIN taxi_types tt 
            ON b.taxi_type_id = tt.id
        LEFT JOIN taxi_models tm 
            ON t.taxi_model_id = tm.id
        LEFT JOIN operator_invoices oi
            ON b.id = oi.booking_id
        WHERE ob.operator_id = '$operator_id'
          AND NOW() > (
                CASE
                    WHEN b.tour_type = '0' THEN DATE_ADD(b.pickup_datetime, INTERVAL 8 HOUR)
                    WHEN b.tour_type = '1' THEN DATE_ADD(b.pickup_datetime, INTERVAL 20 HOUR)
                    WHEN b.tour_type = '2' THEN DATE_ADD(b.pickup_datetime, INTERVAL (b.days * 24) HOUR)
                END
            )
          AND ob.is_assigned = 1 
          AND ob.is_rejected = 0
        ORDER BY b.pickup_datetime ASC";
        
        $sql = mysqli_query($this->db, $query);
        
        $result = array();
        $total_earn_money = 0; 
        
        if(mysqli_num_rows($sql) > 0) {
            while($res = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $res;
                
               
                if (isset($res['sub_total']) && is_numeric($res['sub_total'])) {
                    $total_earn_money += $res['sub_total'];
                }
            }
        } else {
            $response = array('success' => "0", 'error' => 'No Result Found');
            $this->response($this->json($response),200);
        }
        
    
        $result_data = array(
            'access_token' => $token_id,
            'Bookings' => $result
           
        );
        
        $success = array('success' => "1", "error" => "","response"=> $result_data);
        $this->response($this->json($success),200);
        
    } catch (Exception $e) {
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
	}
	
	// Initiiate Library
	$api = new API;
	$api->processApi();
	
?>