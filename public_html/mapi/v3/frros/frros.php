<?php
    ini_set('memory_limit', '-1');
    header("Access-Control-Allow-Origin: *");
    error_reporting(E_ERROR | E_PARSE);
    //require_once('../tcpdf/tcpdf.php');
    include "../common.php";
    include "mail_templates.php";
    require_once("../db.php");
    include "../GCM.php";
    include "../FCM.php";
    include "../../../api/frros/mail_templates.php";
	require_once("../Rest.inc.php");
	require_once('../phpMailer/class.phpmailer.php');
	
	define("BASE_URL_IMG","https://corporate.taxivaxi.com/images/");
	define("BASE_URL","https://corporate.taxivaxi.com/");
	
	define("TAXIVAXI_FRRO_NUMBER", "7290030233, 8860375872");
	define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
	define("TAXIVAXI_FRRO_EMAILS", "vinod@taxivaxi.com");
	define("TAXIVAXI_FRRO_CC_EMAILS", array("vinod@taxivaxi.com"));
	define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");
	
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

                private function getAllSpocFrroBookings()
		{
			$token_id = $this->_request['access_token'];
                        
			$user_id = $this->checkSpoc($token_id);
                        
                        $type = $this->_request['type'];	
			
			
			try
			{
				$query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, p.people_name `employee_name`, 
						p.people_contact `employee_contact`, p.people_email `employee_email`, c.name `city`
						from frro_bookings `b`
						left join cities `c` ON b.city_id = c.id
						left join frro_request_types `rt` ON rt.id = b.request_type
						left join people_frro_bookings `pb` ON pb.booking_id = b.id
						left join people `p` ON pb.people_id = p.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join groups `g` on b.group_id = g.id
                                                
						where b.user_id = $user_id";
                                
                		
				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						//$response = array('success' => "0", 'error' => $rlt);
						//$this->response($this->json($response),200);
					
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_spoc = $rlt['status_spoc'];
						$status_frro = $rlt['frro_status'];
						$status_taxivaxi_color = 'blue';
						$status_frro_color = 'blue';
						
					    $status_approver = $rlt['status_approver'];
					    
					    $status_company = '';
					    $status_company_color = 'blue';
					    
					    $rlt['booking_type'] = '';
					    
					    if($status_spoc == '2')
					    {
							$status_company = 'Cancelled | SPOC';
					    	$status_company_color = 'red';
						}
					    elseif($status_approver == '0')
					    {
							$status_company = 'Pending | Approver';
							$status_company_color = 'orange';
						}
						elseif($status_approver == '2')
						{
							$status_company = 'Rejected | Approver';
							$status_company_color = 'red';
						}
						else
						{
							$status_company = 'Approved';
							$status_company_color = 'green';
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
								$status_taxivaxi = 'Acknowledged';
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
						
						switch($status_frro)
						{
							case '1':
							{
								$status_frro = 'NA';
								$status_frro_color = 'orange';
								break;
							}
							case '2':
							{
								$status_frro = 'Application Submitted';
								$status_frro_color = 'blue';
								break;
							}
							case '4':
							{
								$status_frro = 'Application Rejected';
								$status_frro_color = 'red';
								break;
							}
							case '3':
							{
								$status_frro = 'Completed';
								$status_frro_color = 'green';
								break;
							}
							default:
							{
								$status_frro = 'Under Process';
								$status_frro_color = 'blue';
								break;
							}
						}
						
						
						if($status_approver == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2')
						{
							$rlt['booking_type'] = 'cancelled';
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
						else
						{
							$rlt['booking_type'] = $rlt['tab_status'];	
						}
													
						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						$rlt['status_frro'] = $status_frro;
						$rlt['status_frro_color'] = $status_frro_color;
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
                
                
                private function getAllEmployeeFrroBookings()
		{
			$token_id = $this->_request['access_token'];
                        
			$user_id = $this->checkEmployee($token_id);
                        
                        $type = $this->_request['type'];	
			
			
			try
			{
				$query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, p.people_name `employee_name`, 
						p.people_contact `employee_contact`, p.people_email `employee_email`, c.name `city`
						from frro_bookings `b`
						left join cities `c` ON b.city_id = c.id
						left join frro_request_types `rt` ON rt.id = b.request_type
						left join people_frro_bookings `pb` ON pb.booking_id = b.id
						left join people `p` ON pb.people_id = p.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join groups `g` on b.group_id = g.id
                                                
						where pb.people_id = $user_id";
                                
                		
				$sql = mysqli_query($this->db,$query);

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						//$response = array('success' => "0", 'error' => $rlt);
						//$this->response($this->json($response),200);
					
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_taxivaxi = $rlt['status_auth_taxivaxi'];
						$status_spoc = $rlt['status_spoc'];
						$status_frro = $rlt['frro_status'];
						$status_taxivaxi_color = 'blue';
						$status_frro_color = 'blue';
						
					    $status_approver = $rlt['status_approver'];
					    
					    $status_company = '';
					    $status_company_color = 'blue';
					    
					    $rlt['booking_type'] = '';
					    
					    if($status_spoc == '2')
					    {
							$status_company = 'Cancelled | SPOC';
					    	$status_company_color = 'red';
						}
					    elseif($status_approver == '0')
					    {
							$status_company = 'Pending | Approver';
							$status_company_color = 'orange';
						}
						elseif($status_approver == '2')
						{
							$status_company = 'Rejected | Approver';
							$status_company_color = 'red';
						}
						else
						{
							$status_company = 'Approved';
							$status_company_color = 'green';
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
								$status_taxivaxi = 'Acknowledged';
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
						
						switch($status_frro)
						{
							case '1':
							{
								$status_frro = 'NA';
								$status_frro_color = 'orange';
								break;
							}
							case '2':
							{
								$status_frro = 'Application Submitted';
								$status_frro_color = 'blue';
								break;
							}
							case '4':
							{
								$status_frro = 'Application Rejected';
								$status_frro_color = 'red';
								break;
							}
							case '3':
							{
								$status_frro = 'Completed';
								$status_frro_color = 'green';
								break;
							}
							default:
							{
								$status_frro = 'Under Process';
								$status_frro_color = 'blue';
								break;
							}
						}
						
						
						if($status_approver == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2')
						{
							$rlt['booking_type'] = 'cancelled';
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
						else
						{
							$rlt['booking_type'] = $rlt['tab_status'];	
						}
													
						$rlt['status_company'] = $status_company;
						$rlt['status_company_color'] = $status_company_color;
						$rlt['status_taxivaxi'] = $status_taxivaxi;
						$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
						$rlt['status_frro'] = $status_frro;
						$rlt['status_frro_color'] = $status_frro_color;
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
                
                 private function viewFrroBooking()
                {
		$token_id = $this->_request['access_token'];
		$booking_id = $this->_request['booking_id'];
		
		try
		{
                    $query = "SELECT b.*, rt.name `request_type_name`, s.status `status_frro`, g.zone_name, u.user_cid, u.user_name, u.user_contact, u.email `user_email`, c.name `city`
                    from frro_bookings `b`
                    left join cities `c` ON c.id = b.city_id
                    left join frro_request_types `rt` ON rt.id = b.request_type
                    left join frro_status `s` ON s.id = b.frro_status
                    left join users `u` on b.user_id = u.id
                    left join subgroups `sg` on b.subgroup_id = sg.id
                    left join groups `g` on b.group_id = g.id
                    where b.id = '$booking_id' ";
                    
			$sql = mysqli_query($this->db,$query);

			if(mysqli_num_rows($sql) > 0)
			{
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
				{
					$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
					$status_taxivaxi = $rlt['status_auth_taxivaxi'];
					$status_spoc = $rlt['status_spoc'];
					$status_frro = $rlt['frro_status'];
					$status_taxivaxi_color = 'blue';
					$status_frro_color = 'blue';
					
				    $status_approver = $rlt['status_approver'];
				    
				    $status_company = '';
				    $status_company_color = 'blue';
				    
				    $rlt['booking_type'] = '';
				    
				    if($status_spoc == '2')
				    {
						$status_company = 'Cancelled | SPOC';
				    	$status_company_color = 'red';
					}
				    elseif($status_approver == '0')
				    {
						$status_company = 'Pending | Approver';
						$status_company_color = 'orange';
					}
					elseif($status_approver == '2')
					{
						$status_company = 'Rejected | Approver';
						$status_company_color = 'red';
					}
					else
					{
						$status_company = 'Approved';
						$status_company_color = 'green';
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
							$status_taxivaxi = 'Acknowledged';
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
						
					switch($status_frro)
					{
						case '1':
						{
							$status_frro = 'NA';
							$status_frro_color = 'orange';
							break;
						}
						case '2':
						{
							$status_frro = 'Application Submitted';
							$status_frro_color = 'blue';
							break;
						}
						case '4':
						{
							$status_frro = 'Application Rejected';
							$status_frro_color = 'red';
							break;
						}
						case '3':
						{
							$status_frro = 'Completed';
							$status_frro_color = 'green';
							break;
						}
						default:
						{
							$status_frro = 'Under Process';
							$status_frro_color = 'blue';
							break;
						}
					}
						
						
				if($status_approver == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2')
				{
					$rlt['booking_type'] = 'cancelled';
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
				else
				{
					$rlt['booking_type'] = $rlt['tab_status'];	
				}
											
				$rlt['status_company'] = $status_company;
				$rlt['status_company_color'] = $status_company_color;
				$rlt['status_taxivaxi'] = $status_taxivaxi;
				$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
				$rlt['status_frro'] = $status_frro;
				$rlt['status_frro_color'] = $status_frro_color;
				//array_push($result, $rlt);
						
				$booking_id = $rlt['id'];
				
				$sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from 
				frro_booking_accept_log `hbal`
				left join taxivaxi_admins `ta` on hbal.taxivaxi_user_id = ta.id
				WHERE hbal.booking_id = '$booking_id' ORDER BY hbal.accept_time desc LIMIT 1");
				
				if(mysqli_num_rows($sqla) > 0)
				{
					$rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
					$rlt['accepted_by_name'] = $rlta['accepted_by_name'];
				}
				else
				{
					$rlt['accepted_by_name'] = 'NA';
				}
				
				$rlt['employee_name'] = 'NA';
				$rlt['employee_contact'] = 'NA';
				$rlt['employee_email'] = 'NA';
				$rlt['employee_cid'] = 'NA';

				$sql2 = mysqli_query($this->db,"select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_frro_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

				if(mysqli_num_rows($sql2) > 0)
				{
					$rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
					$rlt['employee_name'] = $rlt2['employee_name'];
					$rlt['employee_contact'] = $rlt2['employee_contact'];
					$rlt['employee_email'] = $rlt2['employee_email'];
					$rlt['employee_cid'] = $rlt2['employee_cid'];
				}


				$sqlslslsl = "SELECT tbts.*,ta.username from frro_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.created desc LIMIT 1";
                $sql3 = mysqli_query($this->db, $sqlslslsl);

				if ($rlt3 = mysqli_fetch_array($sql3)) {
						$taxivaxi_comment1 = "<strong>" . $rlt3['username'] . "</strong>" . " [" . date('d M Y', strtotime($rlt3['status_date'])) . "] : " . $rlt3['tracking_status'] . "<br>";

						$taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to ". $rlt3['assign_to_name'] ." </strong>" ;
				} 
				else {
						$taxivaxi_comment1 = "";
						$taxivaxi_comment2 = "";
				}
									


				$rlt['taxi_booking_status'] = $taxivaxi_comment1;
                $rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;
                                        
				
				$result[] = $rlt;
			}
				$result = array('access_token' => $token_id,'BookingDetail'=>$result);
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
		
        
                private function getAllFrroRequestType()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }

                    //$admin_id = $this->_request['admin_id'];

                    try {
                        $sql = mysqli_query($this->db, "select * from frro_request_types");
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql)) {

                                array_push($result, $rlt);
                                // $result[] = $rlt;
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Types' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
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

                private function getFRRORulesToDisplay()
                {
                    $request_type = $this->_request['request_type'];
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    try {
                        $sql = mysqli_query($this->db, "SELECT rules_to_display from frro_rules_to_display
                                                                                                    WHERE registration_type = '$request_type'");

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                array_push($result, $rlt['rules_to_display']);
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'rules_to_display' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'No Result Found',
                                'id' => $admin_id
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

                

                private function getFrroBookingActionLogs()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    
                        
                    $type = $this->_request['booking_id'];

                    
                    if (empty($type))
                        $type = 0;

                    $query = "SELECT bbal.*,bbal.user_type,DATE_FORMAT(bbal.created, '%d-%m-%Y %H:%i') as action_date, ( CASE bbal.user_type
            WHEN 10 THEN (SELECT ca.username FROM taxivaxi_admins ca WHERE ca.id = bbal.user_id)
            WHEN 1 THEN (SELECT cl.name FROM group_authenticater cl WHERE cl.id = bbal.user_id)
            WHEN 2 THEN (SELECT sb.name FROM subgroup_authenticater sb WHERE sb.id = bbal.user_id)
            WHEN 3 THEN (SELECT g.email FROM admin_logins g WHERE g.id = bbal.user_id)
            WHEN 4 THEN (SELECT s.user_name FROM users s WHERE s.id = bbal.user_id)
            ELSE 1
            END ) AS employee_name FROM frro_bookings_action_logs bbal WHERE bbal.booking_id = '$type'";

                    try {
                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                                array_push($result, $rlt);
                                // $result[] = $rlt;
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Logs' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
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

                
                private function saveFrroDocumentGetPath(){
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    $booking_id = $this->_request['booking_id'];
                    $duty_slip_img_string = $this->_request['document_img_string'];
                    $duty_slip_img_ext    = $this->_request['document_img_ext'];
                    $duty_slip_img_ext    = trim($duty_slip_img_ext,'"');
                    try
                    {
                        $duty_slip_img_name = $this->save_image($duty_slip_img_string,$duty_slip_img_ext,'frro_doc',$booking_id);
			$duty_slip_image_url= BASE_URL_IMG."frro_doc/".$duty_slip_img_name;
                       
                        $result = array('booking_id' => $booking_id,'document_path'  => $duty_slip_image_url,);
                        $result = array('access_token'=> $token_id,'booking'     =>$result);
				$success = array('success' => "1",'message' => "Document added successfully",'error'   => "","response"=>$result);
				$this->response($this->json($success), 200);
                    }
                    catch (Exception $e)
                    {
                            $response = array('success' => "0", 'error' => $e->getMessage());
                            $this->response($this->json($response),200);
                    }
                
                }
                
                
                private function changeDocumentFRROBooking()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    $booking_id = $this->_request['document_id'];
                    $duty_slip_img_string = $this->_request['document_img_string'];
                    $duty_slip_img_ext    = $this->_request['document_img_ext'];
                    $duty_slip_img_ext    = trim($duty_slip_img_ext,'"');
                    $duty_slip_img_name = $this->save_image($duty_slip_img_string,$duty_slip_img_ext,'frro_doc',$booking_id);
                                        
                    $booking_email = BASE_URL_IMG."frro_doc/".$duty_slip_img_name;

                    try {
                        $query = mysqli_query($this->db, "UPDATE frro_employee_document_details set doc_file = '$booking_email' where id = '$booking_id'");
                        if ($query) {

                            $result = array(
                                'booking_id' => $booking_id,
                                'message' => 'Document Updated Successfully'
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );

                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'Oops!!! Something Went Wrong while accepting the booking!!!'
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

                
                public function addFrroBooking()
                {
        $token_id = $this->_request['access_token'];
        // Spoc Id
        $spoc_id = $this->_request['spoc_id'];
        $user_type = $this->_request['user'];

        $auth_id = 0;
        $user_type_add = 0;

        $user_type = $this->_request['user_type'];
        if($user_type == '4' || $user_type == 4){
            $user_id = $this->checkspoc($token_id);
        }
        else{
            $user_id = $this->checkEmployee($token_id);
        }
        $user_type_add = 4;
        
        $request_type = intval($this->_request['request_type']);

        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $city_id = intval($this->_request['city_id']);
        $spoc_comment = mysqli_escape_string($this->db, $this->_request['spoc_comment']);
        $ass_code = $this->_request['ass_code'];
        $registered_email = $this->_request['registered_email'];
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];
        $registered_username = $this->_request['registered_username'];
        $registered_password = $this->_request['registered_password'];
        $personal_hotel_details_doc = $this->_request['personal_hotel_details_doc'];
        
        $father_name = $this->_request['father_name'];
        $mother_name = $this->_request['mother_name'];
        $spouse_name = $this->_request['spouse_name'];
        $height = $this->_request['height'];
        $relegion = $this->_request['relegion'];
        $outind_address = $this->_request['outind_address'];
        $outind_city = $this->_request['outind_city'];
        $outind_country = $this->_request['outind_country'];
        $ind_address = $this->_request['ind_address'];
        $ind_city = $this->_request['ind_city'];
        $ind_country = $this->_request['ind_country'];
        $embarkation_place = $this->_request['embarkation_place'];
        $embarkation_city = $this->_request['embarkation_city'];
        $embarkation_country = $this->_request['embarkation_country'];
        $date_of_arrival = $this->_request['date_of_arrival'];
        $disembarkation_place = $this->_request['disembarkation_place'];
        $mode_of_journey = $this->_request['mode_of_journey'];
        $trip_number = $this->_request['trip_number'];
        $purpose_of_visit = $this->_request['purpose_of_visit'];
        $is_military = $this->_request['is_military'];

        $passport_no = $this->_request['passport_no'];
        $passport_issue_date = $this->_request['passport_issue_date'];
        $passport_expiry_date = $this->_request['passport_expiry_date'];
        $visa_number = $this->_request['visa_number'];
        $visa_expiry_date = $this->_request['visa_expiry_date'];
        $current_location = $this->_request['current_location'];
        $current_stay_address = $this->_request['current_stay_address'];
        $company_contract_expiry_date = $this->_request['company_contract_expiry_date'];
        $formc_expiry_date = $this->_request['formc_expiry_date'];
        $lease_status = $this->_request['lease_status'];
        
        $documents = $this->_request['documents'];
        if (empty($documents)) {
            $response = array(
                'success' => "0",
                'message' => "Please Send Documnet"
            );
            $this->response($this->json($response), 200);
        }
        
        
        $assessment_city = $this->_request['assessment_city'];
        $billing_entity = $this->_request['billing_entity'];
        $no_of_seats = 1;
        $employee_id = $this->_request['employee_id_1'];

        if ($user_type == 'Taxivaxi') {
            $booking_datetime = $this->_request['booking_datetime'];
        } else {
            $booking_datetime = date('Y-m-d H:i:s', time());
            $send_email = '1';
            $send_sms = '1';
        }

        $a_id = array();
        $a_id_new = array();
        $a_id_old = array();
        $a_contact = array();
        $a_email = array();
        $a_name = array();
        $a_age = array();
        $a_gender = array();
        $a_id_proof_type = array();
        $a_id_proof_no = array();

        $i = 1;
        $employee_id = $this->_request['employee_id_1'];
        for ($i; $i <= (int) $no_of_seats; $i ++) {
            array_push($a_id, $this->_request['employee_id_' . $i]);
            array_push($a_id_new, $this->_request['new_employee_id_' . $i]);
            array_push($a_id_old, $this->_request['old_employee_id_' . $i]);
            array_push($a_contact, $this->_request['employee_contact_' . $i]);
            array_push($a_name, $this->_request['employee_name_' . $i]);
            array_push($a_age, $this->_request['age_' . $i]);
            array_push($a_gender, $this->_request['gender_' . $i]);
            array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);
            array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);
            array_push($a_email, $this->_request['employee_email_' . $i]);
        }

        // Get Zone
        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from groups where id = '$group_id'");
        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_zone['zone_name'];

        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];
        $corporate_code = $rlt_auth_check['corporate_code'];
        $auth_accept_time = 'NULL';
        $status = 1; // Pending for Approval
        $tab_status = "unapproved";
        if ($has_auth_level == '1') {
            $status_approver = '0'; // Need to be changed
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $tab_status = "unapproved";
        } elseif ($user_type == 'Taxivaxi') {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; // Approved
            $tab_status = "approved";
        } else {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; // Approved
            $tab_status = "approved";
        }

        $approver_id = 0;

        $query = "INSERT into frro_bookings (request_type, admin_id, group_id, subgroup_id,approver_id, city_id,
            user_id, no_of_seats, assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, 
            status, booking_datetime, assessment_city, taxivaxi_user_id, billing_entity, booking_email, zone_name, 
            tab_status, registered_email,registered_username, registered_password, frro_questionnaire) 
	    VALUES 
            ('$request_type', '$admin_id', '$group_id', '$subgroup_id','$approver_id', '$city_id', '$spoc_id', '1','$ass_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time', $status, '$booking_datetime', '$assessment_city','$auth_id', '$billing_entity', '$booking_email', '$zone_name', '$tab_status', '$registered_email','$registered_username','$registered_password','$personal_hotel_details_doc')";

        // $response = array('success' => "0", 'message' => $query , 'error' => 'Error');
        // $this->response($this->json($response),200);

        if (! mysqli_query($this->db, $query)) {
            $response = array(
                'success' => "0",
                'message' => $query,
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        $reference_no = "TV" . "FRRO" . str_pad($booking_id, 4, "0", STR_PAD_LEFT);
        try 
        {
            $query = "UPDATE frro_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
            mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Raised Request', now(),'$reason_booking','$auth_id', '$user_type_add')");
            
            $check1="SELECT * FROM frro_questionnaire_employee_details WHERE employee_id = '$employee_id'";
            $sqlp1 = mysqli_query($this->db, $check1);
            if(mysqli_num_rows($sqlp1) > 0) {
                $update = "UPDATE frro_questionnaire_employee_details set father_name='$father_name',mother_name='$mother_name', spouse_name='$spouse_name' ,height='$height' ,relegion='$relegion'"
                        . ",outind_address='$outind_address' ,outind_city='$outind_city' ,outind_country='$outind_country' ,ind_address='$ind_address' ,ind_city='$ind_city'"
                        . ",ind_country='$ind_country' ,embarkation_place='$embarkation_place' ,embarkation_city='$embarkation_city' ,embarkation_country='$embarkation_country' ,date_of_arrival='$date_of_arrival'"
                        . ",disembarkation_place='$disembarkation_place' ,mode_of_journey='$mode_of_journey' ,trip_number='$trip_number' ,purpose_of_visit='$purpose_of_visit' ,is_military='$is_military',passport_no='$passport_no',passport_issue_date='$passport_issue_date',"
                        . "passport_expiry_date='$passport_expiry_date',visa_expiry_date='$visa_expiry_date',current_location='$current_location',current_stay_address='$current_stay_address',company_contract_expiry_date='$company_contract_expiry_date',formc_expiry_date='$formc_expiry_date',lease_status='$lease_status' where employee_id = '$employee_id'";
                mysqli_query($this->db, $update);
            }
            else
            {
               mysqli_query($this->db, "INSERT INTO frro_questionnaire_employee_details(employee_id,father_name,mother_name,spouse_name,height,relegion,outind_address,outind_city,"
                       . "outind_country,ind_address,ind_city,ind_country,embarkation_place,embarkation_city,embarkation_country,date_of_arrival,disembarkation_place,mode_of_journey,trip_number,purpose_of_visit,is_military,passport_no,passport_issue_date,passport_expiry_date,visa_number,visa_expiry_date,current_location,current_stay_address,company_contract_expiry_date,formc_expiry_date,lease_status)"
                       . " VALUES ('$employee_id','$father_name','$mother_name','$spouse_name','$height','$relegion','$outind_address','$outind_city','$outind_country','$ind_address','$ind_city','$ind_country','$embarkation_place','$embarkation_city','$embarkation_country','$date_of_arrival',"
                       . "'$disembarkation_place','$mode_of_journey','$trip_number','$purpose_of_visit','$is_military','$passport_no','$passport_issue_date','$passport_expiry_date','$visa_number','$visa_expiry_date','$current_location','$current_stay_address','$company_contract_expiry_date','$formc_expiry_date','$lease_status')");
            }
            
            foreach ($documents as $key => $value) {
                
                $query = "insert into frro_employee_document_details(request_id,employee_id,doc_name,doc_file)VALUES('$booking_id', '$employee_id', '$key', '$value')";
               
                if (! mysqli_query($this->db, $query)) {
                    $response = array(
                        'success' => "0",
                        'message' => $query,
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }
                $check="SELECT * FROM people_docments WHERE employee_id = '$employee_id' and doc_name='$key'";
                $sqlp = mysqli_query($this->db, $check);
                if(mysqli_num_rows($sqlp) > 0) {
                    $update = "UPDATE people_docments set doc_file = '$value' where employee_id = '$employee_id' and doc_name='$key'";
                    mysqli_query($this->db, $update);
                }
                else
                {
                   mysqli_query($this->db, "INSERT INTO people_docments (employee_id,doc_name,doc_file) VALUES ('$employee_id', '$key', '$value')");
                }
                
            }
        } 
        catch (Exception $e) 
        {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

        if ($user_type != 'Taxivaxi') {

            for ($i = 0; $i < $no_of_seats; $i ++) {
                $eid = $a_id[$i];
                $q = "INSERT into people_frro_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q);
            }

            // Update contact numbers
            for ($i = 0; $i < $no_of_seats; $i ++) {
                $eid = $a_id[$i];
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $q = "UPDATE people set people_contact = '$econtact' where id = '$eid'";
                mysqli_query($this->db, $q);
            }
        } else {
            for ($i = 0; $i < $no_of_seats; $i ++) {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];

                $has_dummy_email = 0;

                if ($a_id_new[$i] != '')
                    $ecid = $a_id_new[$i];
                elseif ($a_id_old[$i] != '')
                    $ecid = $a_id_old[$i];
                else
                    $ecid = time() + $i;
                if (! $eemail) {
                    $eemail = "a" . $ecid . "@taxivaxi.com";
                    $has_dummy_email = 1;
                }

                if ($a_id[$i]) {
                    $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename' where id = '$eid'";
                    mysqli_query($this->db, $q);

                    $emp_id = $a_id[$i];
                    $q = "INSERT into people_frro_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                } 
                else {
                    $emp_id = 0;
                    $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");
                    if (mysqli_num_rows($sqlp) > 0) {
                        $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                        $emp_id = $rltp['id'];
                    } else {
                        mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");
                        $emp_id = mysqli_insert_id($this->db);
                    }
                    $q = "INSERT into people_frro_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                }
                mysqli_query($this->db, $q);
                $eid = NULL;
            }
        }

        $query_b = "select b.*, u.user_cid,u.user_name,u.user_contact,u.email,
                sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`,
                sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,
                ga.email `approver2_email`, ga.cid `approver2_cid`, c.name `city`, rt.name `request_type_name`
                FROM frro_bookings `b` 
                left join cities `c` ON c.id = b.city_id
                left join frro_request_types `rt` ON rt.id = b.request_type
				left join users `u` on b.user_id = u.id
				left join groups `g` on b.group_id = g.id
				left join group_authenticater `ga` on ga.id = g.authenticater_id
				left join subgroups `sg` on b.subgroup_id = sg.id
				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				where b.id = '$booking_id'";

        $sql = mysqli_query($this->db, $query_b);

        $oes = array();
        $booking_details = array();
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_frro_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $oes[] = $rlt2;
            }
        } else {
            $response = array(
                'success' => "0",
                'error' => "FRRO Not Added"
            );
            $this->response($this->json($response), 200);
        }

        $booking_details['booking_id'] = $booking_details['reference_no'];
        $ref_no = $booking_details['reference_no'];

        if($tab_status == 'approved' && $send_email == '1')
        {
        	$mail_cc = TAXIVAXI_FRRO_CC_EMAILS;
        	array_push($mail_cc,$booking_details['approver_email'], $booking_details['registered_email']);
			
            $mail_body = welcomeEmailFRRO($booking_details);
            sendEmail($booking_details['email'], "$ref_no | FRRO Request Approved | TaxiVaxi Introduction", $mail_body, "TaxiVaxi Corporate<corporate@taxivaxi.com>", $mail_cc);
		}
		else
		{
			// Communication to Spoc
	        if ($send_email == '1') {
	            $mail_body = frroBookingCreatedToSPOC($booking_details, $oes);
	            sendEmail($booking_details['email'], "New FRRO Request | $ref_no", $mail_body);
	        }
	        if ($send_email == '1') {
	            
	            $mail_body = frroBookingCreatedToApprover($booking_details, $oes);
	            sendEmail($booking_details['approver1_email'], "New FRRO Request | $ref_no", $mail_body);
	        }
		}

        

        $result = array(
            'access_token' => $token_id,
            'Message' => "Request ID $ref_no Added Successfully",
            'booking_id'=>$booking_id
        );
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result
        );
        $this->response($this->json($success), 200);
    }
    
    
                private function spocDashboardFrroBookingsCount()
                {
                    $token_id = $this->_request['access_token'];
                    $user_id = $this->checkSpoc($token_id);
                    
                    try {
                        $query = "CALL `spocFrroBookingsCount`($user_id)";
			$sql   = mysqli_query($this->db, $query);
			$query1= mysqli_fetch_array($sql,MYSQLI_ASSOC);
                        if ($query1) {

                            $result = array(
                                'Data' => $query1,
                                'message' => 'Data Found Successfully'
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );

                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'Oops!!! Something Went Wrong while accepting the booking!!!'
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
    
                
                private function getAllAuthoneFrroBookings()
                {
                    $token_id = $this->_request['access_token'];
                    $auth_id = $this->checkAuthone($token_id);

                    try {
                        $query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, p.people_name `employee_name`, 
                                                            p.people_contact `employee_contact`, p.people_email `employee_email`, c.name `city`
                                                            from frro_bookings `b`
                                                            left join cities `c` ON b.city_id = c.id
                                                            left join frro_request_types `rt` ON rt.id = b.request_type
                                                            left join people_frro_bookings `pb` ON pb.booking_id = b.id
                                                            left join people `p` ON pb.people_id = p.id
                                                            left join users `u` on b.user_id = u.id
                                                            left join subgroups `sg` on b.subgroup_id = sg.id
                                                            left join groups `g` on b.group_id = g.id
                                                            where b.subgroup_id in (select subgroup_id from subgroup_authenticater where id = '$auth_id') order by b.booking_datetime desc";

                        $sql = mysqli_query($this->db, $query);
                        
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                // $response = array('success' => "0", 'error' => $rlt);
                                // $this->response($this->json($response),200);

                                $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                                $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                                $status_spoc = $rlt['status_spoc'];
                                $status_frro = $rlt['frro_status'];
                                $status_taxivaxi_color = 'blue';
                                $status_frro_color = 'blue';

                                $status_approver = $rlt['status_approver'];

                                $status_company = '';
                                $status_company_color = 'blue';

                                $rlt['booking_type'] = '';

                                if ($status_spoc == '2') {
                                    $status_company = 'Cancelled | SPOC';
                                    $status_company_color = 'red';
                                } elseif ($status_approver == '0') {
                                    $status_company = 'Pending | Approver';
                                    $status_company_color = 'orange';
                                } elseif ($status_approver == '2') {
                                    $status_company = 'Rejected | Approver';
                                    $status_company_color = 'red';
                                } else {
                                    $status_company = 'Approved';
                                    $status_company_color = 'green';
                                }

                                switch ($status_taxivaxi) {
                                    case '0':
                                        {
                                            $status_taxivaxi = 'Pending';
                                            $status_taxivaxi_color = 'orange';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $status_taxivaxi = 'Acknowledged';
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

                                switch ($status_frro) {
                                    case '1':
                                        {
                                            $status_frro = 'NA';
                                            $status_frro_color = 'orange';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $status_frro = 'Application Submitted';
                                            $status_frro_color = 'blue';
                                            break;
                                        }
                                    case '4':
                                        {
                                            $status_frro = 'Application Rejected';
                                            $status_frro_color = 'red';
                                            break;
                                        }
                                    case '3':
                                        {
                                            $status_frro = 'Completed';
                                            $status_frro_color = 'green';
                                            break;
                                        }
                                    default:
                                        {
                                            $status_frro = 'Under Process';
                                            $status_frro_color = 'blue';
                                            break;
                                        }
                                }

                                if ($status_approver == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
                                    $rlt['booking_type'] = 'cancelled';
                                } elseif ($rlt['is_invoice'] == '1') {
                                    switch ($rlt['invoice_status']) {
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
                                } else {
                                    $rlt['booking_type'] = $rlt['tab_status'];
                                }

                                $rlt['status_company'] = $status_company;
                                $rlt['status_company_color'] = $status_company_color;
                                $rlt['status_taxivaxi'] = $status_taxivaxi;
                                $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                                $rlt['status_frro'] = $status_frro;
                                $rlt['status_frro_color'] = $status_frro_color;
                                array_push($result, $rlt);
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Bookings' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'No Result Found',
                                'id' => $query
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

                private function acceptAuthoneFrroBooking()
                {
                    $token_id = $this->_request['access_token'];
                    $auth_id = $this->checkAuthone($token_id);
                    $booking_id = $this->_request['booking_id'];
                    $comment = $this->_request['comment'];

                    $sql = mysqli_query($this->db, "SELECT id from frro_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");
                    if (mysqli_num_rows($sql) <= 0) {
                        $response = array(
                            'success' => "0",
                            'error' => 'You are not allowed to approve this booking!'
                        );
                        $this->response($this->json($response), 200);
                    }

                    $status = 'Approved';

                    try {
                        $q = "UPDATE frro_bookings set status_approver = '1', approver_id = '$auth_id', status_auth_taxivaxi=0, auth_accept_time=now(),status='$status', tab_status = 'approved' where id = '$booking_id'";

                        $query = mysqli_query($this->db, $q);
                        if ($query) {
                            mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Approved', now(),'$comment','$auth_id', '2')");
                            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, 
                                        u.email, u.user_cid, rt.name `request_type_name`, c.name `city`
                                                            from frro_bookings `b`
                                                            left join frro_request_types `rt` ON rt.id = b.request_type
                                                            left join cities `c` ON c.id = b.city_id
                                                            left join users `u` on b.user_id = u.id
                                                            left join subgroups `sg` on b.subgroup_id = sg.id
                                                            left join groups `g` on b.group_id = g.id
                                                            where b.id = '$booking_id'");

                            if (mysqli_num_rows($sql) > 0) {
                                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                            } else {
                                $response = array(
                                    'success' => "0",
                                    'error' => "Request Not Found"
                                );
                                $this->response($this->json($response), 200);
                            }

                            $booking_details['booking_id'] = $booking_details['reference_no'];
                            $ref_no = $booking_details['reference_no'];

                            // Generate employee details for email
                            $sqlt = mysqli_query($this->db, "SELECT
                                                p.*
                                                from people_frro_bookings `pb`
                                                left join people `p` on pb.people_id = p.id
                                                where pb.booking_id = '$booking_id'");

                            $oes = array();
                            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                                $oes[] = $resultt;
                            }

                            // Email to spoc

                           $mail_cc = array($booking_details['approver_email'], $booking_details['registered_email'], "vinod@taxivaxi.com");
			                $mail_body = welcomeEmailFRRO($booking_details);
			                sendEmail($booking_details['email'], "$ref_no | FRRO Request Approved | TaxiVaxi Introduction", $mail_body, "TaxiVaxi Corporate<corporate@taxivaxi.com>", $mail_cc);

                            $result = array(
                                'booking_id' => $booking_id,
                                'message' => 'FRRO Request Accepted Successfully'
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'Could not Accept!!'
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

                private function rejectAuthoneFrroBooking()
                {
                    $token_id = $this->_request['access_token'];
                    $auth_id = $this->checkAuthone($token_id);
                    $booking_id = $this->_request['booking_id'];
                    $comment = $this->_request['comment'];
                    $reason = '';
                    if ($this->_request['reason_cancel'])
                        $reason = $this->_request['reason_cancel'];

                    try {
                        $sql = mysqli_query($this->db, "SELECT id from frro_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");
                        if (mysqli_num_rows($sql) <= 0) {
                            $response = array(
                                'success' => "0",
                                'error' => 'You are not allowed to cancel this booking!'
                            );
                            $this->response($this->json($response), 200);
                        }

                        $query = mysqli_query($this->db, "UPDATE frro_bookings set status_approver = '2', auth_reject_reason = '$comment', auth_reject_time=now(),status='Rejected By Approver', approver_id = '$auth_id', tab_status = 'cancelled' where id = '$booking_id'");
                        if ($query) {
                            mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Rejected', now(),'$comment','$auth_id', '2')");

                            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, 
                                    u.email, u.user_cid, rt.name `request_type_name`, c.name `city`
                                                            from frro_bookings `b`
                                                            left join frro_request_types `rt` ON rt.id = b.request_type
                                                            left join cities `c` ON c.id = b.city_id
                                                            left join users `u` on b.user_id = u.id
                                                            left join subgroups `sg` on b.subgroup_id = sg.id
                                                            left join groups `g` on b.group_id = g.id
                                                            where b.id = '$booking_id'");

                            if (mysqli_num_rows($sql) > 0) {
                                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                            } else {
                                $response = array(
                                    'success' => "0",
                                    'error' => "FRRO Request Not Added"
                                );
                                $this->response($this->json($response), 200);
                            }

                            $booking_details['booking_id'] = $booking_details['reference_no'];
                            $ref_no = $booking_details['reference_no'];

                            // Generate employee details for email
                            $sqlt = mysqli_query($this->db, "SELECT
                                                    p.*
                                                    from people_frro_bookings `pb`
                                                    left join people `p` on pb.people_id = p.id
                                                    where pb.booking_id = '$booking_id'");

                            $oes = array();
                            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                                $oes[] = $resultt;
                            }

                            // Email to spoc

                            $mail_body = frroBookingRejected($booking_details, $oes, 'Approver 1', 'spoc');
                            sendEmail($booking_details['email'], "$ref_no | FRRO Request Rejected By Approver", $mail_body);

                            // Email to Employees
                            foreach ($oes as $oe) {
                                $mail_body = frroBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                                sendEmail($oe['people_email'], "$ref_no | FRRO Request Rejected By Approver", $mail_body);
                            }

                            $result = array(
                                'booking_id' => $booking_id,
                                'message' => 'FRRO Request Rejected Successfully'
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'Could not Reject!!'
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

                private function cancelSpocFrroBooking()
                {
                    $token_id = $this->_request['access_token'];
                    
                    $user_type = $this->_request['user_type'];
                     
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    
                    $booking_id = $this->_request['booking_id'];
                    $booking_status = $this->_request['booking_status'];
                    $comment = $this->_request['comment'];
                    $reason = '';
                    if ($this->_request['reason_cancel'])
                        $reason = $this->_request['reason_cancel'];

                    try {
                        $sql = mysqli_query($this->db, "SELECT id from frro_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");
                        if (mysqli_num_rows($sql) <= 0) {
                            $response = array(
                                'success' => "0",
                                'error' => 'You are not allowed to cancel this booking!'
                            );
                            $this->response($this->json($response), 200);
                        }

                        $query = mysqli_query($this->db, "UPDATE frro_bookings set status_spoc = '2', spoc_cancel_reason = '$comment', spoc_comment='$reason', spoc_cancel_date=now(),status='Cancelled By Spoc', cancelled_by = 'Spoc', tab_status = 'cancelled' where id = '$booking_id'");
                        if ($query) {
                            mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Cancelled', now(),'$comment','$auth_id', '4')");

                            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, 
                                        u.email, u.user_cid, rt.name `request_type_name`, c.name `city`
                                        from frro_bookings `b`
                                        left join frro_request_types `rt` ON rt.id = b.request_type
                                        left join cities `c` ON c.id = b.city_id
                                        left join users `u` on b.user_id = u.id
                                        left join subgroups `sg` on b.subgroup_id = sg.id
                                        left join groups `g` on b.group_id = g.id
                                        where b.id = '$booking_id'");

                            if (mysqli_num_rows($sql) > 0) {
                                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                            } else {
                                $response = array(
                                    'success' => "0",
                                    'error' => "FRRO Request Not Added"
                                );
                                $this->response($this->json($response), 200);
                            }

                            $booking_details['booking_id'] = $booking_details['reference_no'];
                            $ref_no = $booking_details['reference_no'];

                            // Generate employee details for email
                            $sqlt = mysqli_query($this->db, "SELECT
                                                    p.*
                                                    from people_frro_bookings `pb`
                                                    left join people `p` on pb.people_id = p.id
                                                    where pb.booking_id = '$booking_id'");

                            $oes = array();
                            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                                $oes[] = $resultt;
                            }

                            // Email to spoc

                            $mail_body = frroBookingRejected($booking_details, $oes, 'Spoc', 'spoc');
                            sendEmail($booking_details['email'], "$ref_no | FRRO Request Cancelled By Spoc", $mail_body);

                            // Email to Employees
                            foreach ($oes as $oe) {
                                $mail_body = frroBookingRejected($booking_details, $oes, 'Spoc', 'oe', $oe["people_name"]);
                                sendEmail($oe['people_email'], "$ref_no | FRRO Request Cancelled By Spoc", $mail_body);
                            }

                            $result = array(
                                'booking_id' => $booking_id,
                                'message' => 'FRRO Request Cancelled Successfully'
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'Could not Reject!!'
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

                
                 private function getFRRODocumentListByRequestType()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    
                    $request_type = $this->_request['request_type'];

                    try {
                        $sql = mysqli_query($this->db, "SELECT * from frro_documents_by_request_type WHERE request_type = '$request_type'");

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                array_push($result, $rlt);
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'document' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'No Result Found',
                                'id' => $admin_id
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

                 private function getFrroBookingEmployeeDocument()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    
                    $type = $this->_request['booking_id'];

                    if (empty($type))
                        $type = 0;

                    $query = "select * from frro_employee_document_details where request_id = '$type'";

                    try {
                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                                array_push($result, $rlt);
                                // $result[] = $rlt;
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Documents' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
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
                
                
                 private function getEmployeeDocument()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    
                    $type = $this->_request['employee_id'];

                    if (empty($type))
                        $type = 0;

                    $query = "select * from people_docments where employee_id = '$type'";

                    try {
                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                                array_push($result, $rlt);
                                // $result[] = $rlt;
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Documents' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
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
                
                
                private function getFrroBookingRequestLatters()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    
                    $type = $this->_request['booking_id'];

                    if (empty($type))
                        $type = 0;

                    $query = "select * from frro_booking_request_letter_details where booking_id = '$type'";

                    try {
                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                                array_push($result, $rlt);
                                // $result[] = $rlt;
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Documents' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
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

    
                 private function getFrroBookingPendingDocumentActionLogs()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }
                    
                    $type = $this->_request['booking_id'];

                    if (empty($type))
                        $type = 0;

                    $query = "SELECT * FROM frro_bookings_document_pending_request_logs WHERE request_id = '$type'";

                    try {
                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                                array_push($result, $rlt);
                                // $result[] = $rlt;
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Logs' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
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
    
                 
                
                
                 private function changeDocumentLetterFRROBooking()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }

                    $booking_id = $this->_request['letter_id'];
                    $booking_id_main = $this->_request['booking_id_main'];
                    $booking_email = $this->_request['upload_document'];
                    $voucher_file_path = $this->_request['upload_document'];
                    try {
                        $query = mysqli_query($this->db, "UPDATE frro_booking_request_letter_details set upload_document = '$booking_email' where id = '$booking_id'");
                        $query = mysqli_query($this->db, "UPDATE frro_bookings set letters_received_on = NOW() where id = '$booking_id_main'");
                        if ($query) {

                            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
                                                    u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`
                                                    from frro_bookings `b`
                                                    left join frro_request_types `rt` ON rt.id = b.request_type
                                                    left join cities `c` ON c.id = b.city_id
                                                    left join frro_status `fs` ON fs.id = b.frro_status
                                                    left join users `u` on b.user_id = u.id
                                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                                    left join groups `g` on b.group_id = g.id
                                                    where b.id = '$booking_id_main'");

                            if (mysqli_num_rows($sql) > 0) {
                                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                            } else {
                                $response = array(
                                    'success' => "0",
                                    'error' => "Request Not Found"
                                );
                                $this->response($this->json($response), 200);
                            }

                            $booking_details['booking_id'] = $booking_details['reference_no'];
                            $ref_no = $booking_details['reference_no'];
                            $booking_details['status_comment'] = $status_comment;

                            // Generate employee details for email
                            $sqlt = mysqli_query($this->db, "SELECT
                                p.*
                                from people_frro_bookings `pb`
                                left join people `p` on pb.people_id = p.id
                                where pb.booking_id = '$booking_id'");

                            $oes = array();
                            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                                $oes[] = $resultt;
                            }

                            // Email to TaxiVaxi

                            $mail_body = frroRequestLatter($booking_details, "na", $oes, 'spoc');

                            sendSwiftMail(TAXIVAXI_FRRO_EMAILS, "$ref_no | FRRO Request Letters", $mail_body, '', '', $voucher_file_path);
                            // Email to Employee

                            $result = array(
                                'booking_id' => $booking_id,
                                'message' => 'Document Updated Successfully'
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );

                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'Oops!!! Something Went Wrong while accepting the booking!!!'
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
                
                 private function changeRequestLetterSpocFRROBooking()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }

                    $booking_id = $this->_request['booking_id'];
                    $office_status = $this->_request['office_status'];
                    $office_status_type = $this->_request['office_status_type'];
                    $spoc_comment = $this->_request['spoc_comment'];
                    $booking_email = $this->_request['upload_document'];
                    $voucher_file_path = $this->_request['upload_document'];
                    try {

                        mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Office Status Change', now(),'$spoc_comment','$auth_id', '$user_type')");
                        $booking_status_id = mysqli_insert_id($this->db);

                        $query = mysqli_query($this->db, "insert into frro_booking_office_status_details(booking_id,office_status,office_status_type,spoc_comment,spoc_doc)VALUES('$booking_id','$office_status','$office_status_type','$spoc_comment','$booking_email')");
                        if ($query) {

                            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
                                                    u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`
                                                    from frro_bookings `b`
                                                    left join frro_request_types `rt` ON rt.id = b.request_type
                                                    left join cities `c` ON c.id = b.city_id
                                                    left join frro_status `fs` ON fs.id = b.frro_status
                                                    left join users `u` on b.user_id = u.id
                                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                                    left join groups `g` on b.group_id = g.id
                                                    where b.id = '$booking_id'");

                            if (mysqli_num_rows($sql) > 0) {
                                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                            } else {
                                $response = array(
                                    'success' => "0",
                                    'error' => "Request Not Found"
                                );
                                $this->response($this->json($response), 200);
                            }

                            $booking_details['booking_id'] = $booking_details['reference_no'];
                            $ref_no = $booking_details['reference_no'];
                            $booking_details['status_comment'] = $status_comment;

                            // Generate employee details for email
                            $sqlt = mysqli_query($this->db, "SELECT
                                p.*
                                from people_frro_bookings `pb`
                                left join people `p` on pb.people_id = p.id
                                where pb.booking_id = '$booking_id'");

                            $oes = array();
                            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                                $oes[] = $resultt;
                            }

                            // Email to TaxiVaxi

                            $mail_body = frroOfficeStatusChange($booking_details, $spoc_comment, $oes, 'spoc');
                            sendSwiftMail(TAXIVAXI_FRRO_EMAILS, "$ref_no | FRRO Office Status Change", $mail_body, '', '', $voucher_file_path);

                            $result = array(
                                'booking_id' => $booking_id,
                                'message' => 'Document Updated Successfully'
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );

                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'Oops!!! Something Went Wrong while accepting the booking!!!'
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

                private function getFrroBookingOfficeStatus()
                {
                    $token_id = $this->_request['access_token'];
                    $type = $this->_request['booking_id'];

                    if (empty($type))
                        $type = 0;

                    $query = "select * from frro_booking_office_status_details where booking_id = '$type'";

                    try {
                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                                array_push($result, $rlt);
                                // $result[] = $rlt;
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Documents' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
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
                
                
                    
                private function getEmployeeQuestionnaireDetails()
                {
                    $token_id = $this->_request['access_token'];
                    $user_type = $this->_request['user_type'];
                    if($user_type == '4' || $user_type == 4){
                        $user_id = $this->checkspoc($token_id);
                    }elseif($user_type == '2' || $user_type == 2){
                        $user_id = $this->checkAuthone($token_id);
                    }
                    elseif($user_type == '3' || $user_type == 3){
                        $user_id = $this->checkAuthtwo($token_id);
                    }
                    else{
                        $user_id = $this->checkEmployee($token_id);
                    }

                    $employee_id = $this->_request['employee_id'];

                    try {
                        $query = "SELECT * FROM frro_questionnaire_employee_details WHERE employee_id = '$employee_id' ";

                        $sql = mysqli_query($this->db, $query);
                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                array_push($result, $rlt);
                            }
                            $result = array(
                                'access_token' => $token_id,
                                'Employee' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                            $this->response($this->json($success), 200);
                        } else {
                            $response = array(
                                'success' => "0",
                                'error' => 'No Result Found',
                                'id' => $admin_id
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
					$response = array('success' => "0", 'error' => "Access Token Invalid"."select user_id from users_access_tokens where access_token = '$token_id'");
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
			$output_path = "/home2/taxivaxi/public_html/corporate/public_html/images/".$folder_name."/".$img_name;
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
                
                private function sendMultipleRequestCurl($nodes)
                {
                    $curl_arr = array();
                    $master = curl_multi_init();
                    $node_count = count($nodes);

                    for ($i = 0; $i < $node_count; $i ++) {
                        $url = $nodes[$i];
                        $curl_arr[$i] = curl_init($url);
                        curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
                        // curl_setopt($curl_arr[$i], CURLOPT_POST,1);
                        curl_multi_add_handle($master, $curl_arr[$i]);
                    }

                    do {
                        curl_multi_exec($master, $running);
                    } while ($running > 0);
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