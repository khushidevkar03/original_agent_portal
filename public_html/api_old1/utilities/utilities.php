<?php
    ini_set('memory_limit', '-1');
    header("Access-Control-Allow-Origin: *");
    error_reporting(E_ERROR | E_PARSE);
    require_once('../tcpdf/tcpdf.php');
    require "../api2pdf.php";
    include "../common.php";
    include "mail_templates.php";
    require_once("../db.php");
    include "../GCM.php";
	require_once("../Rest.inc.php");
// 	require_once('../phpMailer/class.phpmailer.php');

	define("BASE_URL_IMG","https://corporate.taxivaxi.com/images/");
	define("BASE_URL","https://corporate.taxivaxi.com/");


	class UTILITIES extends REST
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

		public function getGSTDetails()
		{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			$gst_id = $this->_request['gst_id'];
			
			$curl = curl_init();

			curl_setopt_array($curl, [
				CURLOPT_URL => "https://gst-verification.p.rapidapi.com/v3/tasks/sync/verify_with_source/ind_gst_certificate",
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => "{\r
			    \"task_id\": \"74f4c926-250c-43ca-9c53-453e87ceacd1\",\r
			    \"group_id\": \"8e16424a-58fc-4ba4-ab20-5bc8e7c3c41e\",\r
			    \"data\": {\r
			        \"gstin\": \"$gst_id\"\r
			    }\r
			}",
				CURLOPT_HTTPHEADER => [
					"X-RapidAPI-Host: gst-verification.p.rapidapi.com",
					"X-RapidAPI-Key: ab032c3b27msh501fdc95dae11b7p17e087jsn99c3d8a5b8af",
					"content-type: application/json"
				],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);

			curl_close($curl);

			if ($err) 
			{
				echo "cURL Error #:" . $err;
			} 
			else 
			{
				echo $response;
			}
		}
		
		public function checkTaxivaxiAdmin($token_id)
	    {
	        // Cross validation if the request method is POST else it will return "Not Acceptable" status
	        if ($this->get_request_method() != "POST") {
	            $response = array(
	                'success' => "0",
	                'error' => "Method Not Acceptable"
	            );
	            $this->response($this->json($response), 406);
	        }
	        if (empty($token_id)) {
	            $response = array(
	                'success' => "0",
	                'error' => "Access Token Empty"
	            );
	            $this->response($this->json($response), 200);
	        } else {
	            $sql = mysqli_query($this->db, "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id'");
	            if (mysqli_num_rows($sql) > 0) {
	                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
	                $user_id = $user['taxivaxi_admin_id'];
	                return $user_id;
	            } else {
	                $response = array(
	                    'success' => "0",
	                    'error' => "Access Token Invalid"
	                );
	                $this->response($this->json($response), 200);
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

		private function getSMSTemplate(){

			$access_token = $_SESSION['access_token_business_taxivaxi'];
			$template_name_escaped = $this->_request['template_name_escaped'];
			$sms_sender_id_escaped = $this->_request['sms_sender_id_escaped'];
			try{
				$query_p = "SELECT * FROM sms_templates 
				WHERE sender_id = '$sms_sender_id_escaped' 
				AND template_name = '$template_name_escaped'";
				
				$sql_p = mysqli_query($this->db, $query_p);
		
				if (mysqli_num_rows($sql_p) > 0) {
					$sms_sql = mysqli_fetch_array($sql_p, MYSQLI_ASSOC);
					$sms_content = $sms_sql['message_content'];
					
				}
		
				$success = array('success' => "1", "error" => "", "content" => $sms_content);
				$this->response($this->json($success), 200);
			}catch(Exception $e){
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response), 200);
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
	$api = new UTILITIES;
	$api->processApi();

?>
