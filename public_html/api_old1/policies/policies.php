<?php
use Zend\Db\Sql\Where;

ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);
// error_reporting(E_ALL);
require '../pdfcrowd.php';
require_once '../tcpdf/tcpdf.php';
include "../common.php";
include "../chat-api.php";
include "mail_templates.php";
include "ct_mail_templates.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
// require_once '../phpMailer/class.phpmailer.php';

//define("BASE_URL_IMG", "http://taxivaxi.localhost/images/");
//define("BASE_URL_IMG","http://business.tv/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");

define("TAXIVAXI_FLIGHT_NUMBER", "8010412355, 9654491644");
define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
define("TAXIVAXI_FLIGHT_EMAILS", "corporate@taxivaxi.com");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");

define("TAXIVAXI_VISA_NUMBER", "7290030233, 8860375872");
define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
define("TAXIVAXI_VISA_EMAILS", "vinod@taxivaxi.com");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");
require '../../../vendor/autoload.php';

use Aws\S3\ObjectUploader;
use Aws\S3\S3Client;

define('AMAZON_BUCKET', 'aws-pdf-bucket');
define('AMAZON_REGION', 'us-east-2');
define('AMAZON_VERSION', '2006-03-01');
define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
define('AMAZON_SECRET', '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');

class POLICIES extends REST
{

    public $data = "";
    private $db = null;

    public function __construct()
    {
        parent::__construct(); // Init parent contructor
        $this->dbConnect(); // Initiate Database connection
    }

    public function __destruct()
    {
        $this->dbClose(); // Initiate Database connection
    }

    /*
     *  Database connection
     */

    private function dbConnect()
    {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db) {
            mysqli_select_db($this->db, DB);
        }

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
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0) {
            $this->$func();
        } else {
            $this->response('', 404);
        }
        // If the method not exist with in this class, response would be "Page not found".
    }

    public function get_base_url()
    {
        $base_url = "https://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $http = "https://";
        }

        $base_url .= $_SERVER["SERVER_NAME"];
        return $base_url;
    }

    public function get_image_url()
    {
        $base_url = "http://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $http = "https://";
        }

        $base_url .= $_SERVER["SERVER_NAME"] . "/images/";
        return $base_url;
    }

    
    private function checkAdmin($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select al.admin_id,al.id `admin_login_id` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $admin = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $admin['admin_id'];
                //return $admin_id;
                return $admin;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    private function checkEmployee($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select user_id from users_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['user_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    private function checkApprover($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT
					approver_id from flight_approver_access_tokens
 					where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['approver_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    private function checkAuthone($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT
					subgroup_authenticater_id from subgroup_authenticater_acess_tokens
 					where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['subgroup_authenticater_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    private function checkAuthtwo($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select group_authenticater_id from group_authenticater_access_tokens
 where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['group_authenticater_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    private function checkTaxivaxiAdmin($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['taxivaxi_admin_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    

    
    private function sendErrorResponse($error_msg)
    {
        $response = array('success' => "0", 'error' => $error_msg);
        $this->response($this->json($response), 200);
    }

    private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token)
    {
        if ($resultArrLabel != '') {
            $result = array('access_token' => $access_token, "$resultArrLabel" => $resultArr, 'message' => $success_msg);
        } else {
            $result = array('access_token' => $access_token, 'message' => $success_msg);
        }

        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    private function sendMultipleRequestCurl($nodes)
    {
        $curl_arr = array();
        $master = curl_multi_init();
        $node_count = count($nodes);

        for ($i = 0; $i < $node_count; $i++) {
            $url = $nodes[$i];
            $curl_arr[$i] = curl_init($url);
            curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
            //curl_setopt($curl_arr[$i], CURLOPT_POST,1);
            curl_multi_add_handle($master, $curl_arr[$i]);
        }

        do {
            curl_multi_exec($master, $running);
        } while ($running > 0);
    }

    /*
     *     Encode array into JSON
     */

    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
    
    private function sendWhatsappMessage($templateName, $dynamicData, $headerLink, $to, $document_name = '')
    {
        $data = ['templateName' => $templateName, 'dynamicBodyData' => $dynamicData, 'headerLink' => $headerLink, 'to' => $to, 'document_name' => $document_name];
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, 'http://wapi.taxivaxi.com/send-whatsapp-notification');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

        $headers = array();
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $result = curl_exec($ch);
        if (curl_errno($ch)) {
            echo 'Error:' . curl_error($ch);
        }

        //print_r($result);
        curl_close($ch);
    }


    

    public function addBudgetPolicy(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        

        $company_id = $this->_request['admin_id'];
        $service_id = $this->_request['service_id'];
        $city_tier = $this->_request['city_tier'];
        $city_id = $this->_request['city_id'];
        $designation_id = $this->_request['designation_id'];
        $max_budget = $this->_request['max_budget'];

        $hotel_category = $this->_request['hotel_category'];
        
        $flight_type = $this->_request['flight_type'];
        
        $bus_class = $this->_request['bus_class'];
        $train_class = $this->_request['train_class'];
        $flight_class = $this->_request['flight_class'];
        $taxi_class = $this->_request['taxi_class'];
        $meal_plan = $this->_request['meal_plan'];

        if($city_id){
            $city_id_string = implode(',', $city_id);
        }else{
            $city_id_string = '';
        }
        
        if($flight_class){
            $flight_class_string = implode(',', $flight_class);
        }else{
            $flight_class_string = '';
        }
        
        if($bus_class){
            $bus_class_string = implode(',', $bus_class);
        }else{
            $bus_class_string = '';
        }
        
        if($train_class){
            $train_class_string = implode(',', $train_class);
        }else{
            $train_class_string = '';
        }
        
        if($taxi_class){
            $taxi_class_string = implode(',', $taxi_class);
        }else{
            $taxi_class_string = '';
        }
        
        if($meal_plan){
            $meal_plan_string = implode(',', $meal_plan);
        }else{
            $meal_plan_string = '';
        }
        
        if($hotel_category){
            $hotel_category_string = implode(',', $hotel_category);
        }else{
            $hotel_category_string = '';
        }
        

        try{
            
            if($service_id === "Hotel"){
                $hotelsql = mysqli_query($this->db, "Select * from hotel_budget_policies where admin_id = '$company_id' and designation_id = '$designation_id' and tier = '$city_tier' ");
                
                if (mysqli_num_rows($hotelsql) > 0) {
                    $response = array('success' => "0", 'error' => "Policy already exists for this designation with the same tier.");
                    $this->response($this->json($response), 200);
                }
                
            }

            if($service_id === "Hotel"){
                $query = "INSERT into hotel_budget_policies (admin_id,tier,cities,designation_id,
                        max_budget,hotel_category_id,created_by,meal_plan) VALUES ('$company_id','$city_tier','$city_id_string',
                        '$designation_id','$max_budget','$hotel_category_string','$admin_id','$meal_plan_string')";
            }else if($service_id === "Bus"){
                $query = "INSERT into bus_budget_policies (admin_id,designation_id,class,
                        max_budget,created_by) VALUES ('$company_id','$designation_id','$bus_class_string','$max_budget','$admin_id')";
            }else if($service_id === "Flight"){
                $query = "INSERT into flight_budget_policies (admin_id,designation_id,cabin_class_allowed,
                        max_budget,created_by,trip_type) VALUES ('$company_id','$designation_id','$flight_class_string', '$max_budget','$admin_id','$flight_type')";
            }else if($service_id === "Train"){
                $query = "INSERT into train_budget_policies (admin_id,designation_id,quota,
                        max_budget,created_by) VALUES ('$company_id','$designation_id','$train_class_string','$max_budget','$admin_id')";
            }else if($service_id === "Taxi"){
                $query = "INSERT into taxi_budget_policies (admin_id,designation_id,tour_type,city_ids,
                        max_budget,created_by) VALUES ('$company_id','$designation_id','$taxi_class_string','$city_id_string','$max_budget','$admin_id')";
            }
            if($query){
                mysqli_query($this->db, $query);
                $new_id = mysqli_insert_id($this->db);
                
                if ($new_id) {
                    $result=[];
                    $result['policy_id'] = $new_id;
                    $response = array('status' => 'success', 'message' => "Policy Added Successfully." ,'result' =>$result);
                    $this->response($this->json($response), 200);
                } else {
                    $response = array('success' => $query, 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function getHotelAllBudgetPolicy(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        
        $company_id = $this->_request['company_id'];
        try {
            $hotelsql = mysqli_query($this->db, "SELECT hc.hotel_category,hbp.*, GROUP_CONCAT(DISTINCT c.name ORDER BY c.name ASC) AS city_names,'Hotel' AS service,
            a.corporate_name,d.name as designation, GROUP_CONCAT(DISTINCT hc.hotel_category ORDER BY hc.hotel_category ASC) AS categories
            FROM hotel_budget_policies hbp
            left join admins a on a.id = hbp.admin_id
            left join designations d on d.id = hbp.designation_id
            LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)
            LEFT JOIN hotel_categories hc ON FIND_IN_SET(hc.id, hbp.hotel_category_id)
            GROUP BY hbp.id");

            
            
                $result = array();

                if (mysqli_num_rows($hotelsql) > 0) {
                    while ($rlt = mysqli_fetch_array($hotelsql, MYSQLI_ASSOC)) {
                        $quota = $rlt['meal_plan'];
        
                        $quota_values = explode(',', $quota);
                        
                        $quota_names = array();
                        
                        foreach ($quota_values as $quota_value) {
                            switch (trim($quota_value)) {
                                case '1':
                                    $quota_names[] = "Breakfast";
                                    break;
                                case '2':
                                    $quota_names[] = "Lunch";
                                    break;
                                case '3':
                                    $quota_names[] = "Dinner";
                                    break;
                                case '4':
                                    $quota_names[] = "Snacks";
                                    break;
                                default:
                                    $quota_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['quota_name'] = implode(', ', $quota_names);
                        
                        $tier = $rlt['tier'];
                        
                            switch ($tier) {
                                case '1':
                                    $tier_name = "Tier 1";
                                    break;
                                case '2':
                                    $tier_name = "Tier 2";
                                    break;
                                case '3':
                                    $tier_name = "Tier 3";
                                    break;
                            }
                        $rlt['tier_name'] = $tier_name;
                   
                        $result[] = $rlt;
                    }
                }

                                
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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

    public function getBusAllBudgetPolicy(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        
        $company_id = $this->_request['company_id'];
        try {
           
            
            $bussql = mysqli_query($this->db, "SELECT bbp.*,'Bus' AS service,a.corporate_name,d.name as designation
            FROM bus_budget_policies bbp
            left join admins a on a.id = bbp.admin_id
            left join designations d on d.id = bbp.designation_id");

            
            
            
                $result = array();

               
                
                
                if (mysqli_num_rows($bussql) > 0) {
                    while ($rlt = mysqli_fetch_array($bussql, MYSQLI_ASSOC)) {
                        $quota = $rlt['class'];
        
                        $quota_values = explode(',', $quota);
                        
                        $quota_names = array();
                        
                        foreach ($quota_values as $quota_value) {
                            switch (trim($quota_value)) {
                                case '1':
                                    $quota_names[] = "AC Sleeper";
                                    break;
                                case '2':
                                    $quota_names[] = "AC Seater";
                                    break;
                                case '3':
                                    $quota_names[] = "NON AC Sleeper";
                                    break;
                                case '4':
                                    $quota_names[] = "NON AC Seater";
                                    break;
                                default:
                                    $quota_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['quota_name'] = implode(', ', $quota_names);
                        $result[] = $rlt;
                    }
                }
                
                
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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

    public function getTrainAllBudgetPolicy(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        
        $company_id = $this->_request['company_id'];
        try {
           

            $trainsql = mysqli_query($this->db, "SELECT trbp.*,'Train' AS service,a.corporate_name,d.name as designation
            FROM train_budget_policies trbp
            left join admins a on a.id = trbp.admin_id
            left join designations d on d.id = trbp.designation_id");
            
            
                $result = array();

               
                
                if (mysqli_num_rows($trainsql) > 0) {
                    while ($rlt = mysqli_fetch_array($trainsql, MYSQLI_ASSOC)) {
                        $quota = $rlt['quota'];
        
                        $quota_values = explode(',', $quota);
                        
                        $quota_names = array();
                        
                        foreach ($quota_values as $quota_value) {
                            switch (trim($quota_value)) {
                                case '1':
                                    $quota_names[] = "Tatkal";
                                    break;
                                case '2':
                                    $quota_names[] = "Premium Tatkal";
                                    break;
                                case '3':
                                    $quota_names[] = "General";
                                    break;
                                default:
                                    $quota_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['quota_name'] = implode(', ', $quota_names);
                        
                        $result[] = $rlt;
                    }
                }
                
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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

    public function getTaxiAllBudgetPolicy(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        
        $company_id = $this->_request['company_id'];
        try {
            $taxisql = mysqli_query($this->db, "SELECT tbp.*,'Taxi' AS service,a.corporate_name,d.name as designation, GROUP_CONCAT(c.name) AS city_names
            FROM taxi_budget_policies tbp
            left join admins a on a.id = tbp.admin_id
            left join designations d on d.id = tbp.designation_id
            LEFT JOIN cities c ON FIND_IN_SET(c.id, tbp.city_ids)
            GROUP BY tbp.id");

            $result = array();

                if (mysqli_num_rows($taxisql) > 0) {
                    while ($rlt = mysqli_fetch_array($taxisql, MYSQLI_ASSOC)) {
                        
                        $quota = $rlt['tour_type'];
        
                        $quota_values = explode(',', $quota);
                        
                        $quota_names = array();
                        
                        foreach ($quota_values as $quota_value) {
                            switch (trim($quota_value)) {
                                case '1':
                                    $quota_names[] = "Local";
                                    break;
                                case '2':
                                    $quota_names[] = "Outstation";
                                    break;
                                case '3':
                                    $quota_names[] = "Radio";
                                    break;
                                default:
                                    $quota_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['quota_name'] = implode(', ', $quota_names);
                   
                        $result[] = $rlt;
                    }
                }

                
                
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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

    public function getFlightAllBudgetPolicy(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        
        $company_id = $this->_request['company_id'];
        try {
           

            $flightsql = mysqli_query($this->db, "SELECT fbp.*,'Flight' AS service,a.corporate_name,d.name as designation
            FROM flight_budget_policies fbp
            left join admins a on a.id = fbp.admin_id
            left join designations d on d.id = fbp.designation_id");

                $result = array();

                
                if (mysqli_num_rows($flightsql) > 0) {
                    while ($rlt = mysqli_fetch_array($flightsql, MYSQLI_ASSOC)) {
                        
                        $quota = $rlt['cabin_class_allowed'];
        
                        $quota_values = explode(',', $quota);
                        
                        $quota_names = array();
                        
                        foreach ($quota_values as $quota_value) {
                            switch (trim($quota_value)) {
                                case '1':
                                    $quota_names[] = "First Class";
                                    break;
                                case '2':
                                    $quota_names[] = "Business";
                                    break;
                                case '3':
                                    $quota_names[] = "Premium Economy";
                                    break;
                                case '4':
                                    $quota_names[] = "Economy";
                                    break;
                                default:
                                    $quota_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['quota_name'] = implode(', ', $quota_names);
                        
                        $flight_type = $rlt['trip_type'];
                        
                        $type ='';
                        
                        if($flight_type === "1"){
                            
                            $type = "Domestic";
                            
                        }else if($flight_type === "2"){
                            
                            $type = "International";
                            
                        }else{
                            $type = "NA";
                        }
                        
                        $rlt['flight_trip_type'] = $type;
                        
                        $result[] = $rlt;
                    }
                }
           
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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

    public function getAllHotelCategories(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        
        try {
            $sql = mysqli_query($this->db, "SELECT * from hotel_categories");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $access_token,
                    'Catogories' => $result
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


    public function getBudgetDetails(){
        $access_token = $this->_request['at'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        
        $budget_id = $this->_request['budget_id'];
        $service = $this->_request['service'];
        $company_id = $this->_request['admin_id'];
        try {
            if($service === "Hotel"){
                $sql = mysqli_query($this->db, "SELECT hc.hotel_category,hbp.*, GROUP_CONCAT(c.name) AS city_names,'Hotel' AS service
                FROM hotel_budget_policies hbp
                LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)
                LEFT JOIN hotel_categories hc ON hc.id = hbp.hotel_category_id
                WHERE hbp.admin_id = '$company_id' AND hbp.id = '$budget_id'
                GROUP BY hbp.id");
            }else if($service === "Bus"){
                $sql =  mysqli_query($this->db, "SELECT bbp.*,'Bus' AS service
                FROM bus_budget_policies bbp
                WHERE admin_id = '$company_id' AND id = '$budget_id'");
            }else if($service === "Train"){
                $sql = mysqli_query($this->db, "SELECT trbp.*,'Train' AS service
                FROM train_budget_policies trbp
                WHERE admin_id = '$company_id' AND id = '$budget_id'");
            }else if($service === "Flight"){
                $sql = mysqli_query($this->db, "SELECT fbp.*,'Flight' AS service
                FROM flight_budget_policies fbp
                WHERE admin_id = '$company_id' AND id = '$budget_id'");
            } else {
                $sql = mysqli_query($this->db, "SELECT hc.hotel_category,hbp.*, GROUP_CONCAT(c.name) AS city_names,'Hotel' AS service
                FROM hotel_budget_policies hbp
                LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)
                LEFT JOIN hotel_categories hc ON hc.id = hbp.hotel_category_id
                WHERE hbp.admin_id = '$company_id' AND hbp.id = '$budget_id'
                GROUP BY hbp.id");
            }

            
            
                $result = array();

                if (mysqli_num_rows($sql) > 0) {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                   
                    $result[] = $rlt;
                    }
                }

                                
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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

    public function editBudgetPolicy(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        

        $company_id = $this->_request['admin_id'];
        $comment = $this->_request['comment'];
        $budget_id = $this->_request['budget_id'];
        $service_id = $this->_request['service_id'];
        $city_tier = $this->_request['city_tier'];
        $city_id = $this->_request['city_id'];
        $band_id = $this->_request['band_id'];
        $max_budget = $this->_request['max_budget'];

        $hotel_category = $this->_request['hotel_category'];

        if($city_id){
            $city_id_string = implode(',', $city_id);
        }else{
            $city_id_string = '';
        }
        

        try{

            if($service_id === "Hotel"){
                $query = "UPDATE hotel_budget_policies SET admin_id = '$company_id', tier = '$city_tier' ,
                cities = '$city_id_string',band_id ='$band_id', max_budget = '$max_budget',
                hotel_category_id = '$hotel_category',last_modify_reason = '$comment',last_modified_by = '$admin_id'
                WHERE id = '$budget_id'";
            }else if($service_id === "Bus"){
                $query = "UPDATE bus_budget_policies SET admin_id = '$company_id',band_id ='$band_id', 
                max_budget = '$max_budget',
                last_modify_reason = '$comment',last_modified_by = '$admin_id'
                WHERE id = '$budget_id'";
            }else if($service_id === "Flight"){
                $query = "UPDATE flight_budget_policies SET admin_id = '$company_id',band_id ='$band_id', 
                max_budget = '$max_budget',
                last_modify_reason = '$comment',last_modified_by = '$admin_id'
                WHERE id = '$budget_id'";
            }else if($service_id === "Train"){
                $query = "UPDATE train_budget_policies SET admin_id = '$company_id',band_id ='$band_id', 
                max_budget = '$max_budget',
                last_modify_reason = '$comment',last_modified_by = '$admin_id'
                WHERE id = '$budget_id'";
            }

            // $response = array('success' => $query);
            // $this->response($this->json($response), 200);

            if($query){
                mysqli_query($this->db, $query);
                
                if ($budget_id) {
                    $result=[];
                    $result['policy_id'] = $budget_id;
                    $response = array('status' => 'success', 'message' => "Policy Updated Successfully." ,'result' =>$result);
                    $this->response($this->json($response), 200);
                } else {
                    $response = array('success' => $query, 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function getAllDesignations(){
        $access_token = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($access_token);
        
        $company_id = $this->_request['admin_id'];
        
        try {
            
            $query = "SELECT * from designations";
            
            if($company_id){
                $query .= " where admin_id ='$company_id'";
            }
            
            $sql = mysqli_query($this->db,$query );
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $access_token,
                    'Designations' => $result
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
    
    
    private function allTravelPolicy(){
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];
        
        $people_id = 0;
        
        if($user == 'Taxivaxi'){
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        }else{
            $people_id = $this->checkPeople($token_id);
        }
        
        
        $query = "SELECT 
            d.name AS designation_name,b.band_name,b.remark as band_remark,
            bbp.max_budget AS bus_budget,bbp.class as bus_class,
            COALESCE(aec.train_support_email, default_aec.train_support_email) AS train_support_email,
            COALESCE(aec.bus_support_email, default_aec.bus_support_email) AS bus_support_email,
            COALESCE(aec.cab_support_email, default_aec.cab_support_email) AS cab_support_email,
            COALESCE(aec.hotel_support_email, default_aec.hotel_support_email) AS hotel_support_email,
            COALESCE(aec.flight_support_email, default_aec.flight_support_email) AS flight_support_email
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        LEFT JOIN bands b ON b.id = d.band_id
        LEFT JOIN admins a ON a.id = p.admin_id
        LEFT JOIN bus_budget_policies bbp ON bbp.designation_id = d.id
        left join admin_email_customize `aec` on aec.admin_id = a.id
        LEFT JOIN admin_email_customize default_aec ON default_aec.admin_id = 0 ";
        
        if($people_id){
            $query .= " WHERE p.id = '$people_id  group by p.id";
        }
        
        $sql = mysqli_query($this->db, $query);
        
        $logs = array();

        if (mysqli_num_rows($sql) > 0) 
        {
            
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        $bus = $rlt['bus_class'];
                        
        
                        $bus_values = explode(',', $bus);
                        
                        $bus_names = array();
                        
                        foreach ($bus_values as $bus_value) {
                            switch (trim($bus_value)) {
                                case '1':
                                    $bus_names[] = "AC Sleeper";
                                    break;
                                case '2':
                                    $bus_names[] = "AC Seater";
                                    break;
                                case '3':
                                    $bus_names[] = "NON AC Sleeper";
                                    break;
                                case '4':
                                    $bus_names[] = "NON AC Seater";
                                    break;
                                default:
                                    $bus_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['bus_eligibilty'] = implode(', ', $bus_names);
                        
                $logs['train_support_email'] = $rlt['train_support_email']; 
                $logs['bus_support_email'] = $rlt['bus_support_email']; 
                $logs['cab_support_email'] = $rlt['cab_support_email']; 
                $logs['hotel_support_email'] = $rlt['hotel_support_email']; 
                $logs['flight_support_email'] = $rlt['flight_support_email']; 
                        
                $logs['designation_name'] = $rlt['designation_name'];  
                $logs['bus_budget'] = $rlt['bus_budget'];
                $logs['bus_eligibilty'] = $rlt['bus_eligibilty'];
                
                $logs['band_remark'] = $rlt['band_remark'];
                        
            }
            
        }
        
        
        
        $flightquery = "SELECT 
            fbp.max_budget AS flight_budget,fbp.cabin_class_allowed as flight_cabin_class_allowed,fbp.trip_type as flight_type
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        LEFT JOIN flight_budget_policies fbp ON fbp.designation_id = d.id
        ";
        
         
        if($people_id){
            $query .= " WHERE p.id = '$people_id' group by p.id,fbp.trip_type";
        }
        
        $flightsql = mysqli_query($this->db, $flightquery);

        if (mysqli_num_rows($flightsql) > 0) 
        {
            while ($flightrlt = mysqli_fetch_array($flightsql, MYSQLI_ASSOC)) 
            {
                        
                        
                        
                        $flight = $flightrlt['flight_cabin_class_allowed'];
        
                        $flight_values = explode(',', $flight);
                        
                        $flight_names = array();
                        
                        foreach ($flight_values as $flight_value) {
                            switch (trim($flight_value)) {
                                case '1':
                                    $flight_names[] = "First Class";
                                    break;
                                case '2':
                                    $flight_names[] = "Business";
                                    break;
                                case '3':
                                    $flight_names[] = "Premium Economy";
                                    break;
                                case '4':
                                    $flight_names[] = "Economy";
                                    break;
                                default:
                                    $flight_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $flightrlt['flight_eligibility'] = implode(', ', $flight_names);
                        
                        
                        $flight_type = $flightrlt['flight_type'];
                        
                        $type ='';
                        
                        if($flight_type === "1"){
                            
                            $type = "Domestic";
                            
                        }else if($flight_type === "2"){
                            
                            $type = "International";
                            
                        }else{
                            $type = "NA";
                        }
                        
                        $flightrlt['flight_trip_type'] = $type;
                        
                    $logs['flight_budget'] = $flightrlt['flight_budget'];
                    $logs['flight_eligibility'] = $flightrlt['flight_eligibility']; 
                    $logs['flight_trip_type'] = $flightrlt['flight_trip_type']; 
                
            }
            
        }
        
        
        $query = "SELECT 
            hbp.max_budget AS hotel_budget,hbp.tier as hotel_tier,hbp.meal_plan as hotel_meal_plan, GROUP_CONCAT(DISTINCT c.name ORDER BY c.name ASC) AS hotel_city_names,
            GROUP_CONCAT(DISTINCT hc.hotel_category ORDER BY hc.hotel_category ASC) AS hotel_categories
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        LEFT JOIN hotel_budget_policies hbp ON hbp.designation_id = d.id
        LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)
        LEFT JOIN hotel_categories hc ON FIND_IN_SET(hc.id, hbp.hotel_category_id) ";
        
        if($people_id){
            $query .= " WHERE p.id = '$people_id' group by p.id,hbp.tier";
        }
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        $meal = $rlt['hotel_meal_plan'];
        
                        $meal_values = explode(',', $meal);
                        
                        $meal_names = array();
                        
                        foreach ($meal_values as $meal_value) {
                            switch (trim($meal_value)) {
                                case '1':
                                    $meal_names[] = "Breakfast";
                                    break;
                                case '2':
                                    $meal_names[] = "Lunch";
                                    break;
                                case '3':
                                    $meal_names[] = "Dinner";
                                    break;
                                case '4':
                                    $meal_names[] = "Snacks";
                                    break;
                                default:
                                    $meal_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['hotel_eligibility_meal'] = implode(', ', $meal_names);
                        
                        $tier = $rlt['hotel_tier'];
                        
                            switch ($tier) {
                                case '1':
                                    $tier_name = "Tier 1";
                                    break;
                                case '2':
                                    $tier_name = "Tier 2";
                                    break;
                                case '3':
                                    $tier_name = "Tier 3";
                                    break;
                            }
                        $rlt['hotel_eligibility_tier'] = $tier_name;
                        
                $logs['hotel_budget'] = $rlt['hotel_budget'];
                $logs['hotel_eligibility_tier'] = $rlt['hotel_eligibility_tier'];
                $logs['hotel_eligibility_meal'] = $rlt['hotel_eligibility_meal'];
                $logs['hotel_city_names'] = $rlt['hotel_city_names'];
                $logs['hotel_categories'] = $rlt['hotel_categories'];
                
            }
            
        }
        
        
        $query = "SELECT 
           trbp.max_budget AS train_budget,trbp.quota as train_quota,trbp.class
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        LEFT JOIN train_budget_policies trbp ON trbp.designation_id = d.id";
        
        if($people_id){
            $query .= " WHERE p.id = '$people_id' group by p.id";
        }
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        
                        
                        
                        $train = $rlt['train_quota'];
        
                        $train_values = explode(',', $train);
                        
                        $train_names = array();
                        
                        foreach ($train_values as $train_value) {
                            switch (trim($train_value)) {
                                case '1':
                                    $train_names[] = "Tatkal";
                                    break;
                                case '2':
                                    $train_names[] = "Premium Tatkal";
                                    break;
                                case '3':
                                    $train_names[] = "General";
                                    break;
                                default:
                                    $train_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['train_eligibility'] = implode(', ', $train_names);
                        
                        $trainc = $rlt['class'];
        
                        $train_class = explode(',', $trainc);
                        
                        $train_classes = array();
                        
                        foreach ($train_class as $train_class_value) {
                            switch (trim($train_class_value)) {
                                case '1':
                                    $train_classes[] = "3AC";
                                    break;
                                case '2':
                                    $train_classes[] = "2AC";
                                    break;
                                case '3':
                                    $train_classes[] = "Sleeper";
                                    break;
                                default:
                                    $train_classes[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['train_class'] = implode(', ', $train_classes);
                        
                        
                $logs['train_eligibility'] = $rlt['train_eligibility'];
                $logs['train_budget'] = $rlt['train_budget'];
                $logs['train_class'] = $rlt['train_class'];
            }
            
           
        }
        
        
         $query = "SELECT 
            tbp.max_budget AS taxi_budget,tbp.tour_type as taxi_tour_type,
            GROUP_CONCAT(DISTINCT tc.name ORDER BY tc.name ASC) AS taxi_city_names
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        LEFT JOIN taxi_budget_policies tbp ON tbp.designation_id = d.id
        LEFT JOIN cities tc ON FIND_IN_SET(tc.id, tbp.city_ids)";
        
        if($people_id){
            $query .= " WHERE p.id = '$people_id' group by p.id";
        }
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        
                        
                        
                        $train = $rlt['taxi_tour_type'];
        
                        $train_values = explode(',', $train);
                        
                        $train_names = array();
                        
                        
                        
                        foreach ($train_values as $train_value) {
                            switch (trim($train_value)) {
                                case '1':
                                    $train_names[] = "Local";
                                    break;
                                case '2':
                                    $train_names[] = "Outstation";
                                    break;
                                case '3':
                                    $train_names[] = "Radio";
                                    break;
                                default:
                                    $train_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['taxi_eligibility'] = implode(', ', $train_names);
                        
                        
                $logs['taxi_eligibility'] = $rlt['taxi_eligibility'];
                $logs['taxi_budget'] = $rlt['taxi_budget'];
                $logs['taxi_city_names'] = $rlt['taxi_city_names'];
            }
            
           
        }
        
        if (!empty($logs)) 
        {
            $response = array(
                'success' => "1",
                'error' => "0",
                'result' => $logs
            );
            $this->response($this->json($response), 200);
            
        }else{
            $response = array(
                'success' => "0",
                'error' => "1",
                'message' => "No Result Found"
            );
            $this->response($this->json($response), 200);
        }
    }
    
    
    
    public function checkPeople($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT people_id from people_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $employee = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $employee_id = $employee['people_id'];
                return $employee_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    
    public function getFlightAllBudgetPolicyByBooking(){
        
        $booking_id = $this->_request['booking_id'];
        try {
           
           
            $result = array();
            $sql = mysqli_query($this->db, "SELECT pfb.people_id
            FROM people_flight_bookings pfb
            left join flight_bookings fb on fb.id = pfb.booking_id
            where fb.id = '$booking_id'");
            
            if (mysqli_num_rows($sql) > 0) {
                while ($mainrlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
                    $people_id = $mainrlt['people_id'];
                    
                    $flightsql = mysqli_query($this->db, "SELECT p.people_name,
                        d.name AS designation_name,
                        fbp.max_budget AS flight_budget,fbp.cabin_class_allowed as flight_cabin_class_allowed,fbp.trip_type as flight_type
                    FROM people p
                    LEFT JOIN designations d ON d.id = p.designation
                    LEFT JOIN flight_budget_policies fbp ON fbp.designation_id = d.id
                    WHERE p.id = '$people_id' 
                    group by p.id,fbp.trip_type");

                    
    
                    
                    if (mysqli_num_rows($flightsql) > 0) {
                        while ($rlt = mysqli_fetch_array($flightsql, MYSQLI_ASSOC)) {
                            
                            $quota = $rlt['flight_cabin_class_allowed'];
            
                            $quota_values = explode(',', $quota);
                            
                            $quota_names = array();
                            
                            foreach ($quota_values as $quota_value) {
                                switch (trim($quota_value)) {
                                    case '1':
                                        $quota_names[] = "First Class";
                                        break;
                                    case '2':
                                        $quota_names[] = "Business";
                                        break;
                                    case '3':
                                        $quota_names[] = "Premium Economy";
                                        break;
                                    case '4':
                                        $quota_names[] = "Economy";
                                        break;
                                    default:
                                        $quota_names[] = "No Limit"; 
                                        break;
                                }
                            }
                            
                            $rlt['class_name'] = implode(', ', $quota_names);
                            
                            $flight_type = $rlt['flight_type'];
                            
                            $type ='';
                            
                            if($flight_type === "1"){
                                
                                $type = "Domestic";
                                
                            }else if($flight_type === "2"){
                                
                                $type = "International";
                                
                            }else{
                                $type = "NA";
                            }
                            
                            $rlt['flight_trip_type'] = $type;
                            
                            $result[] = $rlt;
                        }
                    }
                    
                }
            }


            
            
           
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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
    
    public function getHotelAllBudgetPolicyByBooking(){
        
        $booking_id = $this->_request['booking_id'];
        try {
           
           
            $result = array();
            $sql = mysqli_query($this->db, "SELECT pfb.people_id
            FROM people_hotel_bookings pfb
            left join hotel_bookings fb on fb.id = pfb.booking_id
            where fb.id = '$booking_id'");
            
            
            if (mysqli_num_rows($sql) > 0) {
                while ($mainrlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
                    $people_id = $mainrlt['people_id'];
                    
                    
                    
                    $flightsql = mysqli_query($this->db,  "SELECT p.people_name,

                        d.name AS designation_name,
            
                        hbp.max_budget AS hotel_budget,hbp.tier as hotel_tier,hbp.meal_plan as hotel_meal_plan, GROUP_CONCAT(DISTINCT c.name ORDER BY c.name ASC) AS hotel_city_names,
            
                        GROUP_CONCAT(DISTINCT hc.hotel_category ORDER BY hc.hotel_category ASC) AS hotel_categories
            
                    FROM people p
            
                    LEFT JOIN designations d ON d.id = p.designation
            
                    LEFT JOIN hotel_budget_policies hbp ON hbp.designation_id = d.id
            
                    LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)
            
                    LEFT JOIN hotel_categories hc ON FIND_IN_SET(hc.id, hbp.hotel_category_id)
            
                    WHERE p.id = '$people_id' 
            
                    group by p.id,hbp.tier");


                    
    
                    
                    if (mysqli_num_rows($flightsql) > 0) {
                        while ($rlt = mysqli_fetch_array($flightsql, MYSQLI_ASSOC)) {
                            
                            $meal = $rlt['hotel_meal_plan'];

        

                        $meal_values = explode(',', $meal);

                        

                        $meal_names = array();

                        

                        foreach ($meal_values as $meal_value) {

                            switch (trim($meal_value)) {

                                case '1':

                                    $meal_names[] = "Breakfast";

                                    break;

                                case '2':

                                    $meal_names[] = "Lunch";

                                    break;

                                case '3':

                                    $meal_names[] = "Dinner";

                                    break;

                                case '4':

                                    $meal_names[] = "Snacks";

                                    break;

                                default:

                                    $meal_names[] = "No Limit"; 

                                    break;

                            }

                        }

                        

                        $rlt['hotel_eligibility_meal'] = implode(', ', $meal_names);

                        

                        $tier = $rlt['hotel_tier'];

                        

                            switch ($tier) {

                                case '1':

                                    $tier_name = "Tier 1";

                                    break;

                                case '2':

                                    $tier_name = "Tier 2";

                                    break;

                                case '3':

                                    $tier_name = "Tier 3";

                                    break;

                            }

                            $rlt['hotel_eligibility_tier'] = $tier_name;
                            
                            $result[] = $rlt;
                        }
                    }
                    
                }
            }


            
            
           
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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
    
    public function getTrainAllBudgetPolicyByBooking(){
        
        $booking_id = $this->_request['booking_id'];
        try {
           
           
            $result = array();
            $sql = mysqli_query($this->db, "SELECT pfb.people_id
            FROM people_train_bookings pfb
            left join train_bookings fb on fb.id = pfb.booking_id
            where fb.id = '$booking_id'");
            
            
            if (mysqli_num_rows($sql) > 0) {
                while ($mainrlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
                    $people_id = $mainrlt['people_id'];
                    
                    
                    
                    $flightsql =  mysqli_query($this->db, "SELECT p.people_name,
                        d.name AS designation_name,
                        trbp.max_budget AS train_budget,trbp.quota as train_quota,trbp.class
                    FROM people p
                    LEFT JOIN designations d ON d.id = p.designation
                    LEFT JOIN train_budget_policies trbp ON trbp.designation_id = d.id
                    WHERE p.id = '$people_id' 
                    group by p.id");


                    
    
                    
                    if (mysqli_num_rows($flightsql) > 0) {
                        while ($rlt = mysqli_fetch_array($flightsql, MYSQLI_ASSOC)) {
                            
                            $train = $rlt['train_quota'];
        
                            $train_values = explode(',', $train);
                            
                            $train_names = array();
                            
                            foreach ($train_values as $train_value) {
                                switch (trim($train_value)) {
                                    case '1':
                                        $train_names[] = "Tatkal";
                                        break;
                                    case '2':
                                        $train_names[] = "Premium Tatkal";
                                        break;
                                    case '3':
                                        $train_names[] = "General";
                                        break;
                                    default:
                                        $train_names[] = "No Limit"; 
                                        break;
                                }
                            }
                        
                        
                            $trainc = $rlt['class'];
            
                            $train_class = explode(',', $trainc);
                            
                            $train_classes = array();
                            
                            foreach ($train_class as $train_class_value) {
                                switch (trim($train_class_value)) {
                                    case '1':
                                        $train_classes[] = "3AC";
                                        break;
                                    case '2':
                                        $train_classes[] = "2AC";
                                        break;
                                    case '3':
                                        $train_classes[] = "Sleeper";
                                        break;
                                    default:
                                        $train_classes[] = "No Limit"; 
                                        break;
                                }
                            }
                            
                            $rlt['train_class'] = implode(', ', $train_classes);
                            
                            $rlt['train_eligibility'] = implode(', ', $train_names);
                        
                            
                            $result[] = $rlt;
                        }
                    }
                    
                }
            }


            
            
           
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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
    
    public function getBusAllBudgetPolicyByBooking(){
        
        $booking_id = $this->_request['booking_id'];
        try {
           
           
            $result = array();
            $sql = mysqli_query($this->db, "SELECT pfb.people_id
            FROM people_bus_bookings pfb
            left join bus_bookings fb on fb.id = pfb.booking_id
            where fb.id = '$booking_id'");
            
            
            if (mysqli_num_rows($sql) > 0) {
                while ($mainrlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
                    $people_id = $mainrlt['people_id'];
                    
                    
                    
                    $flightsql = mysqli_query($this->db, "SELECT p.people_name,
                            d.name AS designation_name,
                            bbp.max_budget AS bus_budget,bbp.class as bus_class
                        FROM people p
                        LEFT JOIN designations d ON d.id = p.designation
                        LEFT JOIN bus_budget_policies bbp ON bbp.designation_id = d.id
                        WHERE p.id = '$people_id' 
                        group by p.id");


                    if (mysqli_num_rows($flightsql) > 0) {
                        while ($rlt = mysqli_fetch_array($flightsql, MYSQLI_ASSOC)) {
                            
                            
                            
                            $bus = $rlt['bus_class'];
                        
        
                            $bus_values = explode(',', $bus);
                            
                            $bus_names = array();
                            
                            foreach ($bus_values as $bus_value) {
                                switch (trim($bus_value)) {
                                    case '1':
                                        $bus_names[] = "AC Sleeper";
                                        break;
                                    case '2':
                                        $bus_names[] = "AC Seater";
                                        break;
                                    case '3':
                                        $bus_names[] = "NON AC Sleeper";
                                        break;
                                    case '4':
                                        $bus_names[] = "NON AC Seater";
                                        break;
                                    default:
                                        $bus_names[] = "No Limit"; 
                                        break;
                                }
                            }
                            
                            $rlt['bus_eligibilty'] = implode(', ', $bus_names);
                        
                            
                            $result[] = $rlt;
                        }
                    }
                    
                }
            }


            
            
           
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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
    
     public function getCabAllBudgetPolicyByBooking(){
        
        $booking_id = $this->_request['booking_id'];
        try {
           
           
            $result = array();
            $sql = mysqli_query($this->db, "SELECT pfb.people_id
            FROM people_bookings pfb
            left join bookings fb on fb.id = pfb.booking_id
            where fb.id = '$booking_id'");
            
            
            if (mysqli_num_rows($sql) > 0) {
                while ($mainrlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
                    $people_id = $mainrlt['people_id'];
                    
                    
                    
                    $flightsql = mysqli_query($this->db, "SELECT p.people_name,

                        d.name AS designation_name,
                        
                        hbp.max_budget AS taxi_budget,hbp.tier as taxi_tier, GROUP_CONCAT(DISTINCT c.name
                        ORDER BY c.name ASC) AS taxi_city_names
                        
                        FROM people p
                        
                        LEFT JOIN designations d ON d.id = p.designation
                        
                        INNER JOIN taxi_budget_policies hbp ON hbp.designation_id = d.id
                        
                        LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.city_ids)
                        
                        WHERE p.id = '$people_id'
                        
                        group by p.id,hbp.tier;");


                    if (mysqli_num_rows($flightsql) > 0) {
                        while ($rlt = mysqli_fetch_array($flightsql, MYSQLI_ASSOC)) {
                            
                            
                            
                            $tier = $rlt['taxi_tier'];
                        
                        

                            switch ($tier) {

                                case '1':

                                    $tier_name = "Tier 1";

                                    break;

                                case '2':

                                    $tier_name = "Tier 2";

                                    break;

                                case '3':

                                    $tier_name = "Tier 3";

                                    break;

                            }

                            $rlt['taxi_eligibility_tier'] = $tier_name;
                        
                            
                            $result[] = $rlt;
                        }
                    }
                    
                }
            }


            
            
           
                $result = array(
                    'access_token' => $access_token,
                    'Policies' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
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
    
public function submitExpense()
    {
        $access_token = $this->_request['access_token'] ?? '';
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($access_token); // should return admin_id

        $expense_date = mysqli_real_escape_string($this->db, $this->_request['expense_date'] ?? '');
        $city_display = mysqli_real_escape_string($this->db, $this->_request['city_name'] ?? ''); // expects "Ahmedabad, Gujarat"

        $expenses = json_decode($this->_request['expenses'] ?? '[]', true);

        if (empty($taxivaxi_admin_id) || empty($expense_date) || empty($expenses) || empty($city_display)) {
            $response = ['status' => 'error', 'message' => 'Missing required fields'];
            $this->response($this->json($response), 400);
            return;
        }

        // Extract city and state from city_display
        $parts = explode(',', $city_display);
        if (count($parts) !== 2) {
            $response = ['status' => 'error', 'message' => 'Invalid city format'];
            $this->response($this->json($response), 400);
            return;
        }
        $city_name = trim($parts[0]);
        $state_name = trim($parts[1]);

        // Get city_id from cities table by city_name and state_name
        $stmt = $this->db->prepare("
        SELECT c.id 
        FROM cities c 
        JOIN states s ON c.state_id = s.id 
        WHERE c.name = ? AND s.name = ?
    ");
        $stmt->bind_param("ss", $city_name, $state_name);
        $stmt->execute();
        $stmt->bind_result($city_id);
        $stmt->fetch();
        $stmt->close();

        if (empty($city_id)) {
            $response = ['status' => 'error', 'message' => 'City not found'];
            $this->response($this->json($response), 404);
            return;
        }

        $executedQueries = [];

        foreach ($expenses as $expense) {
            $service_name = mysqli_real_escape_string($this->db, $expense['category'] ?? '');
            $amount = floatval($expense['amount'] ?? 0);
            $description = mysqli_real_escape_string($this->db, $expense['description'] ?? '');
            $mode_of_payment = mysqli_real_escape_string($this->db, $expense['mode_of_payment'] ?? '');
            $gstin = mysqli_real_escape_string($this->db, $expense['GSTIN'] ?? '');

            // Validate mode_of_payment
            $valid_modes = ['UPI', 'Cash', 'Card'];
            if (!in_array($mode_of_payment, $valid_modes)) {
                $executedQueries[] = "Invalid mode of payment for $service_name";
                continue;
            }

            // Validate GSTIN
            if (!empty($gstin)) {
                if (!preg_match('/^[0-9A-Za-z]{15}$/', $gstin)) {
                    $executedQueries[] = "Invalid GSTIN format for $service_name";
                    continue;
                }
            }

            // Get service_id from service_types
            $result = mysqli_query($this->db, "SELECT id FROM service_types WHERE service_name = '$service_name'");
            $service_id = null;
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                $service_id = $row['id'];
            }

            if (!$service_id) {
                $executedQueries[] = "Service not found: $service_name";
                continue;
            }

            // Insert expense with city_id instead of location string
            $query = "INSERT INTO expenses (taxivaxi_admin_id, expense_date, amount, description, city_id, status, created_at, service_id, mode_of_payment, GSTIN)
              VALUES ('$taxivaxi_admin_id', '$expense_date', '$amount', '$description', '$city_id', 'Pending', NOW(), '$service_id', '$mode_of_payment','$gstin')";

            $result = mysqli_query($this->db, $query);

            if ($result) {
                $expense_id = mysqli_insert_id($this->db);
                $executedQueries[] = "Inserted expense ID: $expense_id";

                // Handle file upload if any
                $fileKey = 'file_' . preg_replace('/[^a-zA-Z0-9]/', '_', $service_name);
                if (!empty($_FILES[$fileKey]['name'])) {
                    $filename = basename($_FILES[$fileKey]['name']);
                    $target_dir = "../uploads/";
                    $target_path = $target_dir . uniqid() . "_" . $filename;

                    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $target_path)) {
                        $att_stmt = $this->db->prepare("INSERT INTO expense_attachments (expense_id, file_path) VALUES (?, ?)");
                        $att_stmt->bind_param("is", $expense_id, $target_path);
                        $att_stmt->execute();
                        $executedQueries[] = "File uploaded and linked to expense: $filename";
                    } else {
                        $executedQueries[] = "File upload failed for: $filename";
                    }
                }
            } else {
                $executedQueries[] = "Error: " . mysqli_error($this->db);
            }
        }

        $response = [
            'status' => 'success',
            'message' => 'Expenses processed',
            'queries' => $executedQueries
        ];
        $this->response($this->json($response), 200);
    }

    public function getCities()
    {
    $city_name = mysqli_real_escape_string($this->db, $this->_request['city_name'] ?? '');

    // If city_name is empty, fetch all cities, else filter by city_name
    if (empty($city_name)) {
        $sql = "SELECT c.city_code, c.name AS city_name, s.name AS state_name 
                FROM cities c
                JOIN states s ON c.state_id = s.id
                ORDER BY c.city_code ASC";
    } else {
        $sql = "SELECT c.city_code, c.name AS city_name, s.name AS state_name 
                FROM cities c
                JOIN states s ON c.state_id = s.id
                WHERE c.name LIKE '%$city_name%'
                ORDER BY c.city_code ASC";
    }

    $result = mysqli_query($this->db, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $dropdown = [];
        while ($row = mysqli_fetch_assoc($result)) {
            // Format: city_name, state_name (Ahmedabad, Gujarat)
            $dropdown[] = $row['city_name'] . ', ' . $row['state_name'];
        }

        $response = [
            'status' => 'success',
            'data' => $dropdown
        ];
        $this->response($this->json($response), 200);
    } else {
        $response = [
            'status' => 'error',
            'message' => 'No matching cities found'
        ];
        $this->response($this->json($response), 404);
    }
}

public function displayExpenses()
{
    $access_token = $this->_request['access_token'] ?? '';
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($access_token);

    if (empty($taxivaxi_admin_id)) {
        $response = ['status' => 'error', 'message' => 'Invalid access token'];
        $this->response($this->json($response), 401);
        return;
    }
    $sql = "SELECT 
                e.id, 
                e.expense_date, 
                e.amount, 
                e.description, 
                c.name AS city_name, 
                s.name AS state_name, 
                st.service_name, 
                e.status, 
                e.created_at,
                e.mode_of_payment,
                e.GSTIN
            FROM expenses e
            LEFT JOIN cities c ON e.city_id = c.id
            LEFT JOIN states s ON c.state_id = s.id
            LEFT JOIN service_types st ON e.service_id = st.id
            WHERE e.taxivaxi_admin_id = '$taxivaxi_admin_id'
            ORDER BY e.expense_date DESC";

    $result = mysqli_query($this->db, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $expenses = [];
        $serial = 1;

        while ($row = mysqli_fetch_assoc($result)) {
            // Fetch file_path from attachments table
            $expense_id = $row['id'];
            $file_query = "SELECT file_path FROM expense_attachments WHERE expense_id = '$expense_id' LIMIT 1";
            $file_result = mysqli_query($this->db, $file_query);
            $file_path = '';

            if ($file_result && mysqli_num_rows($file_result) > 0) {
                $file_row = mysqli_fetch_assoc($file_result);
                $file_path = $file_row['file_path'];
            }

            $expenses[] = [
                'expense_id' => $expense_id,
                's_no' => $serial++,
                'date' => $row['expense_date'],
                'amount' => $row['amount'],
                'description' => $row['description'],
                'location' => $row['city_name'] . ', ' . $row['state_name'],
                'service' => $row['service_name'],
                'status' => $row['status'],
                'mode_of_payment' => $row['mode_of_payment'],
                'GSTIN' => $row['GSTIN'] ?? '',
                'file_path' => $file_path,
            ];
        }

        $response = ['status' => 'success', 'data' => $expenses];
        $this->response($this->json($response), 200);
    } else {
        $response = ['status' => 'error', 'message' => 'No expenses found'];
        $this->response($this->json($response), 404);
    }
}


public function getExpense()
{
    $expense_id = mysqli_real_escape_string($this->db, $this->_request['id'] ?? '');

    if (empty($expense_id)) {
        $this->response($this->json(['status' => 'error', 'message' => 'Expense ID is required']), 400);
        return;
    }

    $query = "
        SELECT e.id, e.expense_date, e.amount, e.description, c.name AS city_name, 
               s.name AS state_name, e.mode_of_payment, e.GSTIN, st.service_name
        FROM expenses e
        JOIN cities c ON e.city_id = c.id
        JOIN states s ON c.state_id = s.id
        JOIN service_types st ON e.service_id = st.id
        WHERE e.id = '$expense_id'
    ";

    $result = mysqli_query($this->db, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);

        // Fetch file path
        $file_query = "SELECT file_path FROM expense_attachments WHERE expense_id = '$expense_id' LIMIT 1";
        $file_result = mysqli_query($this->db, $file_query);
        $file_path = '';
        if ($file_result && mysqli_num_rows($file_result) > 0) {
            $file_row = mysqli_fetch_assoc($file_result);
            $file_path = $file_row['file_path'];
        }

        $response = [
            'status' => 'success',
            'data' => [
                'id' => $row['id'],
                'expense_date' => $row['expense_date'],
                'amount' => $row['amount'],
                'description' => $row['description'],
                'city_name' => $row['city_name'] . ', ' . $row['state_name'],
                'category' => $row['service_name'],
                'mode_of_payment' => $row['mode_of_payment'],
                'GSTIN' => $row['GSTIN'] ?? '',
                'file_path' => $file_path // ✅ send file path if exists
            ]
        ];
        $this->response($this->json($response), 200);
    } else {
        $this->response($this->json(['status' => 'error', 'message' => 'Expense not found']), 404);
    }
}

public function updateExpense()
{
    $access_token = $this->_request['access_token'] ?? '';
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($access_token);

    $expense_date = mysqli_real_escape_string($this->db, $this->_request['expense_date'] ?? '');
    $city_display = mysqli_real_escape_string($this->db, $this->_request['city_name'] ?? '');
    $expenses = json_decode($this->_request['expenses'] ?? '[]', true);

    if (empty($taxivaxi_admin_id) || empty($expense_date) || empty($city_display) || empty($expenses)) {
        $this->response($this->json(['status' => 'error', 'message' => 'Missing required fields']), 400);
        return;
    }

    $parts = explode(',', $city_display);
    if (count($parts) !== 2) {
        $this->response($this->json(['status' => 'error', 'message' => 'Invalid city format']), 400);
        return;
    }

    $city_name = trim($parts[0]);
    $state_name = trim($parts[1]);

    $stmt = $this->db->prepare("SELECT c.id FROM cities c JOIN states s ON c.state_id = s.id WHERE c.name = ? AND s.name = ?");
    $stmt->bind_param("ss", $city_name, $state_name);
    $stmt->execute();
    $stmt->bind_result($city_id);
    $stmt->fetch();
    $stmt->close();

    if (empty($city_id)) {
        $this->response($this->json(['status' => 'error', 'message' => 'City not found']), 404);
        return;
    }

    $executed = [];

    foreach ($expenses as $expense) {
        $expense_id = intval($expense['id'] ?? 0);
        $service_name = mysqli_real_escape_string($this->db, $expense['category'] ?? '');
        $amount = floatval($expense['amount'] ?? 0);
        $description = mysqli_real_escape_string($this->db, $expense['description'] ?? '');
        $mode_of_payment = mysqli_real_escape_string($this->db, $expense['mode_of_payment'] ?? '');
        $gstin = mysqli_real_escape_string($this->db, $expense['GSTIN'] ?? '');

        // Validate mode_of_payment
        $valid_modes = ['UPI', 'Cash', 'Card'];
        if (!in_array($mode_of_payment, $valid_modes)) {
            $executed[] = "Invalid mode of payment for $service_name";
            continue;
        }

        // Validate GSTIN
        if (!empty($gstin) && !preg_match('/^[0-9A-Za-z]{15}$/', $gstin)) {
            $executed[] = "Invalid GSTIN format for $service_name";
            continue;
        }

        // Get service_id
        $result = mysqli_query($this->db, "SELECT id FROM service_types WHERE service_name = '$service_name'");
        $row = $result ? mysqli_fetch_assoc($result) : null;
        $service_id = $row['id'] ?? null;

        if (!$service_id) {
            $executed[] = "Service not found: $service_name";
            continue;
        }

        // Update expense
        $query = "UPDATE expenses SET expense_date = ?, amount = ?, description = ?, city_id = ?, service_id = ?, mode_of_payment = ?, GSTIN = ? WHERE id = ? AND taxivaxi_admin_id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param("sdsiissii", $expense_date, $amount, $description, $city_id, $service_id, $mode_of_payment, $gstin, $expense_id, $taxivaxi_admin_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $executed[] = "Expense $expense_id updated.";

            // Handle file upload
            $fileKey = 'file_' . preg_replace('/[^a-zA-Z0-9]/', '_', $service_name);
            if (!empty($_FILES[$fileKey]['name'])) {
                $filename = basename($_FILES[$fileKey]['name']);
                $target_dir = "../uploads/";
                $target_path = $target_dir . uniqid() . "_" . $filename;

                if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $target_path)) {
                    // Delete old file
                    mysqli_query($this->db, "DELETE FROM expense_attachments WHERE expense_id = $expense_id");

                    $stmt2 = $this->db->prepare("INSERT INTO expense_attachments (expense_id, file_path) VALUES (?, ?)");
                    $stmt2->bind_param("is", $expense_id, $target_path);
                    $stmt2->execute();
                    $executed[] = "New file uploaded for $service_name.";
                } else {
                    $executed[] = "File upload failed for $service_name.";
                }
            }
        } else {
            $executed[] = "No changes made to Expense ID $expense_id.";
        }
    }

    $this->response($this->json([
        'status' => 'success',
        'message' => 'Update operation finished.',
        'details' => $executed
    ]), 200);
}


}

// Initiiate Library
$api = new POLICIES;
$api->processApi();
