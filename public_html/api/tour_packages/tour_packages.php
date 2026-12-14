<?php
    header("Access-Control-Allow-Origin: *");
    //header('Content-Type: text/html; charset=utf-8');
    error_reporting(E_ERROR | E_PARSE);
    require_once('../tcpdf/tcpdf.php');
    require "../api2pdf.php";
    include "../common.php";
    include "mail_templates_tours.php";
    require_once("../db.php");
	require_once("../Rest.inc.php");
// 	require_once('../phpMailer/class.phpmailer.php');

	define("BASE_URL_IMG","https://corporate.taxivaxi.com/images/");
	define("BASE_URL","https://corporate.taxivaxi.com/");


	class TOUR_PACKAGES extends REST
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


		function downloadFile($url,$toDir,$withName) 
		{
		    
		    // open file in rb mode
		    if ($fp_remote = fopen($url, 'rb')) {
		     
		        // local filename
		        $local_file = $toDir ."/" . $withName;
		     
		         // read buffer, open in wb mode for writing
		        if ($fp_local = fopen($local_file, 'wb')) {
		            
		            // read the file, buffer size 8k
		            while ($buffer = fread($fp_remote, 8192)) {
		     
		                // write buffer in  local file
		                fwrite($fp_local, $buffer);
		            }
		     
		            // close local
		            fclose($fp_local);
		           
		        }
		        else
		        {
		            // could not open the local URL
		            fclose($fp_remote);
		            return false;    
		        }
		        
		        // close remote
		        fclose($fp_remote);
		        
		        return true;
		    }
		    else
		    {
		        // could not open the remote URL
		        return false;
		    }
		    
		}
		
		public function createPDF($rlt,$html)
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
			//$output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/hotel_vouchers/";
			$output_path = $_SERVER['DOCUMENT_ROOT']."images/hotel_vouchers/";
			$pdf->Output($output_path.$reference_no.'.pdf', 'F');

			//============================================================+
			// END OF FILE
			//============================================================+
			$pdf_url = BASE_URL_IMG."hotel_vouchers/".$reference_no.'.pdf';
			return $output_path.$reference_no.'.pdf';
		}
			

		private function getAllCities()
		{
			$token_id = $this->_request['access_token'];
			$employee_id = $this->checkEmployee($token_id);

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

		private function getAllTourVendors()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			
			try
			{
				$query = "SELECT tv.*, c.name `city_name` from tour_vendors `tv` INNER JOIN cities `c` on tv.city_id = c.id WHERE tv.is_deleted = 0";
				

				$sql = mysqli_query($this->db, $query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
					{
						$result[] = $rlt;
					}
					$result = array('access_token' => $token_id,'Vendors'=>$result);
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
		
		private function addTourVendor()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);

			$vendor_details = $this->_request['vendor_details'];

			$contacts = $vendor_details['contacts'];
			
			$vendor_details['name'] = mysqli_escape_string($this->db, $vendor_details['name']);
			$vendor_details['contact_person_name'] = mysqli_escape_string($this->db, $vendor_details['contact_person_name']);
			$vendor_details['contact_person_email'] = mysqli_escape_string($this->db, $vendor_details['contact_person_email']);
			$vendor_details['contact_person_phone'] = mysqli_escape_string($this->db, $vendor_details['contact_person_phone']);
			$vendor_details['remarks'] = mysqli_escape_string($this->db, $vendor_details['remarks']);
			

			try
			{
				$query = "INSERT INTO tour_vendors (added_by, name, contact_person_name, contact_person_email, contact_person_phone, remarks, city_id, attachment) VALUES ($auth_id, '".$vendor_details['name']."','".$vendor_details['contact_person_name']."','".$vendor_details['contact_person_email']."','".$vendor_details['contact_person_phone']."','".$vendor_details['remarks']."','".$vendor_details['city_id']."','".$vendor_details['attachment']."')";


				mysqli_query($this->db, $query);



				if(!mysqli_error($this->db))
				{
					$vendor_id = mysqli_insert_id($this->db);
					
					for($i=0; $i < count($contacts); $i++)
					{
						if($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone'])
						{
							$contacts[$i]['name'] = mysqli_escape_string($this->db, $contacts[$i]['name']);
							$query = "INSERT INTO tour_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id','".$contacts[$i]['name']."','".$contacts[$i]['email']."','".$contacts[$i]['phone']."')";
							mysqli_query($this->db, $query);
						}

					}
					
					$result = array('access_token' => $token_id,'message' => 'Vendor Added Successfully!','Vendor'=>$vendor_details);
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


		private function editTourVendor()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);

			$vendor_id = $this->_request['vendor_id'];
			$vendor_details = $this->_request['vendor_details'];

			$contacts = $vendor_details['contacts'];
			
			$vendor_details['name'] = mysqli_escape_string($this->db, $vendor_details['name']);
			$vendor_details['contact_person_name'] = mysqli_escape_string($this->db, $vendor_details['contact_person_name']);
			$vendor_details['contact_person_email'] = mysqli_escape_string($this->db, $vendor_details['contact_person_email']);
			$vendor_details['contact_person_phone'] = mysqli_escape_string($this->db, $vendor_details['contact_person_phone']);

			try
			{

				$query = "UPDATE tour_vendors set name = '".$vendor_details['name']."', contact_person_name = '".$vendor_details['contact_person_name']."', contact_person_email = '".$vendor_details['contact_person_email']."',contact_person_phone = '".$vendor_details['contact_person_phone']."', city_id = '".$vendor_details['city_id']."',remarks = '".$vendor_details['remarks']."' where id = '$vendor_id'";


				mysqli_query($this->db, $query);



				if(!mysqli_error($this->db))
				{
					//$query = "INSERT INTO hotel_edit_log (taxivaxi_user_id, hotel_id, hotel_name, hotel_email, hotel_contact, hotel_address,website,contact_name,contact_email,contact_no,beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,city_id,gst_id) VALUES ($auth_id, $hotel_id, '".$hotel_details['hotel_name']."','".$hotel_details['hotel_email']."','".$hotel_details['hotel_contact']."','".$hotel_details['hotel_address']."','".$hotel_details['website']."','".$hotel_details['contact_name']."','".$hotel_details['contact_email']."','".$hotel_details['contact_no']."','".$hotel_details['beneficiary_name']."','".$hotel_details['beneficiary_account_no']."','".$hotel_details['bank_name']."','".$hotel_details['ifsc_code']."','".$hotel_details['city_id']."','".$hotel_details['gst_id']."')";				
					//mysqli_query($this->db, $query);


					for($i=0; $i < count($contacts); $i++)
					{
						if($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone'])
						{
							$name = $contacts[$i]['name'];
							$email = $contacts[$i]['email'];
							$phone = $contacts[$i]['phone'];

							$query = "INSERT INTO tour_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id', '$name', '$email', '$phone') ON DUPLICATE KEY UPDATE name='$name';";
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

		private function deleteTourVendor()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);

			$vendor_id = $this->_request['vendor_id'];
			
			try
			{

				$query = "UPDATE tour_vendors set is_deleted = 1 where id = '$vendor_id'";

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

		private function viewTourVendor()
		{
			$token_id = $this->_request['access_token'];
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
			$tour_vendor_id = $this->_request['vendor_id'];

			try
			{
				$sql = mysqli_query($this->db, "SELECT * from tour_vendors where id = '$tour_vendor_id'");

				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result2 = array();
					$sql2 = mysqli_query($this->db, "SELECT name,email,phone from tour_vendor_contacts where vendor_id = '$tour_vendor_id'");
					while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
					{
						array_push($result2, $rlt2);
					}
					$result['Contacts'] = $result2;

					
					$result = array('access_token' => $token_id,'Vendor'=>$result);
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
				$sql = mysqli_query($this->db, "select user_id from users_access_tokens where access_token = '$token_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$user = mysqli_fetch_array($sql);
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

		private function sendMultipleRequestCurl($nodes)
		{
            $curl_arr = array();
			$master = curl_multi_init();
			$node_count = count($nodes);

			for($i = 0; $i < $node_count; $i++)
			{
			    $url =$nodes[$i];
			    $curl_arr[$i] = curl_init($url);
			    curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
			    //curl_setopt($curl_arr[$i], CURLOPT_POST,1);
			    curl_multi_add_handle($master, $curl_arr[$i]);
			}

			do {
			    curl_multi_exec($master,$running);
			} while($running > 0);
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
	$api = new TOUR_PACKAGES;
	$api->processApi();

?>
