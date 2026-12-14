<?php

ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "mail_templates.php";
// include "ct_mail_templates.php";
include "updated_ct_mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");
require_once('../phpMailer/PHPMailer.php');
require_once('../phpMailer/SMTP.php');
require_once('../phpMailer/Exception.php');

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/");
define("BASE_URL", "https://corporate.taxivaxi.com/");
define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 9649874123");  //Jana, Rekha

define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
define("TAXIVAXI_BUS_TRAIN_EMAILS", "jana.shinde@taxivaxi.in");
define("TV_SMS_API", "http://corporate.taxivaxi.com/api/sendSMS");

require '../../../vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;
use Aws\Exception\AwsException;
use Aws\S3\ObjectUploader;

define('AMAZON_BUCKET', 'aws-pdf-bucket');
define('AMAZON_REGION', 'us-east-2');
define('AMAZON_VERSION', '2006-03-01');
define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
define('AMAZON_SECRET', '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');

define("CROMA_API_BASE_URL", "https://demo");
if (!defined("TCS_CROMA_BASE_URL")) {
    define("TCS_CROMA_BASE_URL", "https://uat.chroma.tcsapps.com/t/tcsion.in/HCMUAT4/1");
}
if (!defined("TCS_CROMA_OAUTH2_URL")) {
    define("TCS_CROMA_OAUTH2_URL", "https://uat.chroma.tcsapps.com/oauth2/token");
}
if (!defined("TCS_CROMA_APITOKEN_URL")) {
    define("TCS_CROMA_APITOKEN_URL", rtrim(TCS_CROMA_BASE_URL, '/') . "/apitoken");
}
if (!defined("TCS_CROMA_BASIC_TOKEN")) {
    define("TCS_CROMA_BASIC_TOKEN", "UE5pcWhvVDRlbnRCYnY4Mm5Na3dMQlhpY1ZRYTpPc2xRZ2dCMXpUTW9fUFpvSFg5UnVOek9mQ2dh");
}
if (!defined("TCS_CROMA_USERNAME")) {
    define("TCS_CROMA_USERNAME", "tcsion@tcsion.in");
}
if (!defined("TCS_CROMA_PASSWORD")) {
    define("TCS_CROMA_PASSWORD", "Tcsion@2025");
}
if (!defined("TCS_CROMA_APITOKEN_USERNAME")) {
    define("TCS_CROMA_APITOKEN_USERNAME", "ION_000000");
}
if (!defined("TCS_CROMA_APITOKEN_PASSWORD")) {
    define("TCS_CROMA_APITOKEN_PASSWORD", "password");
}

class BUS extends REST {

    public $data = "";
    private $db = NULL;

    public function __construct() {
        parent::__construct();    // Init parent contructor
        $this->dbConnect();     // Initiate Database connection
    }

    public function __destruct() {
        $this->dbClose();     // Initiate Database connection
    }

    /*
     *  Database connection
     */

    private function dbConnect() {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db)
            mysqli_select_db($this->db, DB);
    }

    private function dbClose() {
        mysqli_close($this->db);
    }

    /*
     * Public method for access api.
     * This method dynamically call the method based on the query string
     *
     */

    public function processApi() {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".
    }

    public function get_base_url() {
        $base_url = "https://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on")
            $http = "https://";
        $base_url .= $_SERVER["SERVER_NAME"];
        return $base_url;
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
    
    public function checkAdmin($token_id) {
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

    public function checkEmployee($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['user_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkAuthone($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['subgroup_authenticater_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkAuthtwo($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['group_authenticater_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkTaxivaxiAdmin($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['taxivaxi_admin_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL) {
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name)
            $img_name = $image_name . "." . $image_ext;
        else
            $img_name = time() . "." . $image_ext;
        $output_path = "/home2/taxvaxin/public_html/business/images/" . $folder_name . "/" . $img_name;
        //$output_path .= "images/".$folder_name."/".$img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; //return image name to save in database
    }
    
    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

    //---------------------------------------------------------------------//
    
    private function adminDashboard() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = (int) $admin['admin_id'];

        try {
            $admin_sql = mysqli_query(
                $this->db,
                "SELECT client_rm_ids FROM admins WHERE id = $admin_id LIMIT 1"
            );

            if (!$admin_sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $admin_row = mysqli_fetch_assoc($admin_sql);
            $client_rm_ids = array();

            if (!empty($admin_row['client_rm_ids'])) {
                $client_rm_ids = array_values(array_unique(array_filter(
                    array_map('intval', preg_split('/\s*,\s*/', $admin_row['client_rm_ids'])),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            $total_bookings = array();

            foreach ($client_rm_ids as $client_rm_id) {
                $sql = mysqli_query($this->db, "CALL `adminHome`($client_rm_id)");

                if (!$sql) {
                    throw new Exception(mysqli_error($this->db));
                }

                while ($row = mysqli_fetch_assoc($sql)) {
                    $total_bookings[] = $row;
                }

                mysqli_free_result($sql);

                // Stored procedures may leave additional result sets pending.
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra_result = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra_result);
                    }
                }
            }

            $result = array(
                'access_token' => $token_id,
                'TotalBookings' => $total_bookings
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
    
    private function getAllAdmins() {
        $token_id = $this->_request['access_token'];
        $user_type = isset($this->_request['user']) ? $this->_request['user'] : '';
        $is_download = isset($this->_request['is_download']) ? $this->_request['is_download'] : '0';
        $only_active = isset($this->_request['only_active']) ? $this->_request['only_active'] : '0';

        if (!$user_type || $user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = (int) $admin['admin_id'];
        } else if ($user_type == 'cauthone') {
            $admin_id = (int) $this->checkAuthoneGetAdmin($token_id);
        } else {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = isset($this->_request['admin_id']) ? (int) $this->_request['admin_id'] : 0;
        }

        try {
            if ($admin_id <= 0) {
                throw new Exception('Invalid admin id');
            }

            $admin_sql = mysqli_query(
                $this->db,
                "SELECT client_rm_ids FROM admins WHERE id = $admin_id LIMIT 1"
            );

            if (!$admin_sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $admin_row = mysqli_fetch_assoc($admin_sql);
            $client_rm_ids = array();

            if (!empty($admin_row['client_rm_ids'])) {
                $client_rm_ids = array_values(array_unique(array_filter(
                    array_map('intval', preg_split('/\s*,\s*/', $admin_row['client_rm_ids'])),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            if (empty($client_rm_ids)) {
                $response = array(
                    'success' => "0",
                    'error' => 'No client RM assigned',
                    'id' => $admin_id
                );
                $this->response($this->json($response), 200);
                return;
            }

            $client_rm_id_list = implode(',', $client_rm_ids);
            $status_condition = ($only_active == '1') ? ' AND al.status = 1' : '';

            $query = "SELECT al.*,a.corporate_name from admin_logins al
                LEFT JOIN admins a ON a.id = al.admin_id
                WHERE al.admin_id IN ($client_rm_id_list)$status_condition
                ORDER BY al.id DESC";

            $sql = mysqli_query($this->db, $query);

            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['Name'] = $rlt['user_name'];
                    $rlt2['User Name'] = $rlt['group_name'];
                    $rlt2['Email'] = $rlt['subgroup_name'];
                    $rlt2['Company Name '] = $rlt['corporate_name'];
                    $rlt2['Contact'] = $rlt['contact'];
                    if ($rlt['status'] == '1')
                        $rlt2['Status'] = "Active";
                    else
                        $rlt2['Status'] = "Inactive";
                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Clients' => $result
                );
                $success = array('success' => "1","error" => "","response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0",'error' => 'No Result Found','id' => $admin_id);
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
    
    private function viewAdminProfile() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $auth_id = (int) $admin['admin_id'];
        $admin_login_id = (int) $admin['admin_login_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
                    a.id, a.corporate_name, a.client_rm_ids,
                    al.name AS contact_name, al.email, al.contact
                    FROM admins a
                    INNER JOIN admin_logins al ON a.id = al.admin_id
                    WHERE al.id = $admin_login_id AND a.id = $auth_id
                    LIMIT 1");

            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            if (mysqli_num_rows($sql) === 0) {
                throw new Exception('Admin profile not found');
            }

            $result = mysqli_fetch_assoc($sql);
            $client_rm_ids = array();

            if (!empty($result['client_rm_ids'])) {
                $client_rm_ids = array_values(array_unique(array_filter(
                    array_map('intval', preg_split('/\s*,\s*/', $result['client_rm_ids'])),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            $client_rms = array();

            if (!empty($client_rm_ids)) {
                $client_rm_id_list = implode(',', $client_rm_ids);
                $client_rm_sql = mysqli_query($this->db, "SELECT
                        a.id AS client_rm_id,
                        a.corporate_name,
                        al.name AS contact_name,
                        al.email,
                        al.contact,
                        al.status
                    FROM admins a
                    LEFT JOIN admin_logins al ON al.id = (
                        SELECT MIN(al2.id)
                        FROM admin_logins al2
                        WHERE al2.admin_id = a.id
                    )
                    WHERE a.id IN ($client_rm_id_list)
                    ORDER BY FIELD(a.id, $client_rm_id_list)");

                if (!$client_rm_sql) {
                    throw new Exception(mysqli_error($this->db));
                }

                while ($client_rm = mysqli_fetch_assoc($client_rm_sql)) {
                    $client_rms[] = $client_rm;
                }
            }

            // Replace the comma-separated database value with API-friendly data.
            $result['client_rm_ids'] = $client_rm_ids;
            $result['total_client_rms'] = count($client_rm_ids);
            $result['client_rms'] = $client_rms;

            $response = array(
                'success' => "1",
                'error' => "",
                "response" => $result
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAdminInvoiceBusBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = (int) $admin['admin_id'];
        $month = $this->_request['month'];
        $year = $this->_request['year'];
        $startDate = $year . '-' . $month . '-01';
        $endDate = date("Y-m-t", strtotime($startDate)); 
        $endDate = $endDate." 23:59:59";
        $status = $this->_request['status'];
        $billing_date_basis = $this->_request['billing_date_basis'];

        $pending_invoices = array();
        $is_filter = $this->_request['is_filter'];
        $invoice_status = $this->_request['invoice_status']; 

        if(!empty($invoice_status)){
            if (is_string($invoice_status)) {
                if($invoice_status != 'all'){
                    $invoice_status = explode(',', $invoice_status);
                }
            }
        }
        
        
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        
        $from_date_formatted = date("Y-m-d 00:00:00", strtotime($from_date));
        $to_date_formatted   = date("Y-m-d 00:00:00", strtotime($to_date));
        
        $people_id = $this->_request['people_id'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        
        $assessment_codes_with_comma = '';
        if ($ass_code) { // For invoice report
            $assessment_codes_with_comma = "'" . implode("', '", $ass_code) . "'";
        }
        
        
        $booking_id = $this->_request['booking_id'];
        
        try {
            $admin_sql = mysqli_query(
                $this->db,
                "SELECT client_rm_ids FROM admins WHERE id = $admin_id LIMIT 1"
            );

            if (!$admin_sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $admin_row = mysqli_fetch_assoc($admin_sql);
            $client_rm_ids = array();

            if (!empty($admin_row['client_rm_ids'])) {
                $client_rm_ids = array_values(array_unique(array_filter(
                    array_map('intval', preg_split('/\s*,\s*/', $admin_row['client_rm_ids'])),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            if (empty($client_rm_ids)) {
                throw new Exception('No client RM assigned');
            }

            $client_rm_id_list = implode(',', $client_rm_ids);

            $query = "SELECT 
            g.group_name,g.zone_name,ga.name `approver2_name`,  
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge,
					i.tax 'tax_on_cancellation',i.is_auto_cleared_by_spoc,bills.bill_reference_no,ob.tax_invoice_id,ob.reimbursement_invoice_id,
					client_admin.corporate_name AS client_name,
					
                b.*, 
                u.user_contact, 
                i.created AS `invoice_created`, 
                i.spoc_accept_time, 
                i.admin_accept_time, 
                i.is_billed, 
                i.status AS `invoice_status`, 
                i.previous_status, 
                i.comment_client, 
                i.rejected_by, 
                i.spoc_reject_time, 
                i.admin_reject_time, 
                bills.is_paid, 
                bills.created_at AS `bill_date`, 
                bills.payment_date,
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
        
            FROM 
                bus_bookings AS `b`
                LEFT JOIN admins AS client_admin ON client_admin.id = b.admin_id
                LEFT JOIN bus_invoice AS `i` ON b.invoice_id = i.id 
                LEFT JOIN bills ON i.bill_id = bills.id
                LEFT JOIN users AS `u` ON b.user_id = u.id
                LEFT JOIN subgroups AS `sg` ON b.subgroup_id = sg.id
                LEFT join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                LEFT JOIN `groups` AS `g` ON b.group_id = g.id  -- Escape 'groups' with backticks
                LEFT join group_authenticater `ga` on ga.id = g.authenticater_id
                LEFT JOIN people_bus_bookings AS pb ON b.id = pb.booking_id
                LEFT JOIN people AS p ON pb.people_id = p.id
                left join bus_services_feedback `tsf` on tsf.booking_id = b.id
                left join feedback_types `ft` on ft.id = tsf.issue_type
                left join feedback_details `fd` on fd.id = tsf.issue_detail
                left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
                left join bills_offline ob on ob.id = b.offline_bill_id 
            WHERE 
                b.admin_id IN ($client_rm_id_list)";
               
                
                    if($is_filter ==1){
                        if($billing_date_basis=='service_date'){
                            $query .= " AND b.date_of_journey BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }else{
                            $query .= " AND b.booking_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                $query .= " AND i.status IN ($status_list) ";
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)  ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND b.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_bus_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
					}elseif($is_filter == 2){
					    
					    if($booking_id){
                            $query .= " AND (b.id = '$booking_id' or b.reference_no = '$booking_id' ) ";
                        }
                        
                        if($from_date){
                        
                            if($billing_date_basis=='service_date'){
                                $query .= " AND b.date_of_journey BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }else{
                                $query .= " AND b.booking_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                if($status_list){
                                    $query .= " AND i.status IN ($status_list) ";
                                }
                                
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)  ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND b.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_bus_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
					}else{
					    if($billing_date_basis=='service_date'){
                            $query .= " AND b.date_of_journey BETWEEN '$startDate' AND '$endDate' ";
                        }else{
                            $query .= " AND b.booking_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }
            
					}
					
					
            
            
            // if(!empty($user_id)){
            //     $query .= " AND b.user_id='$user_id' ";
            // }
            
            // if(!empty($people_id)){
            //     $query .= " AND p.id='$people_id' ";
            // }
            
            // b.is_invoice = 0 AND b.status_auth_taxivaxi != 2 AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 and
            
            // if($status == '1'){
            //     $query .= " and i.status IN (4,5,9,10) ";
            // }else{
            //     $query .= " and i.status IN (1,2,3,6,7) ";
            // }
            
            $query .= " GROUP BY b.id ";
            if($billing_date_basis=='service_date'){
                $query .= "ORDER BY b.date_of_journey";
            }else{
                $query .= "ORDER BY b.booking_datetime";
            }
            // $response = array('success' => "0", 'error' => $query );
            //     $this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result1=array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }else if ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    }

                    switch ($status_taxivaxi) {
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                    }
                    $date_of_journey = $rlt['date_of_journey'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    }else if ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                $pending_invoices[] = $rlt['id'];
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
                    } elseif (time() < (strtotime($date_of_journey) + 43200)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }


                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);
                    
                        $booking_datetime = $rlt['booking_datetime'];
    
                        $booking_date = explode(' ', $booking_datetime)[0];
    
                        $booking_time = explode(' ', $booking_datetime)[1];
    
                        $pickup_datetime = $rlt['date_of_journey'];
    
                        $pickup_date = explode(' ', $pickup_datetime)[0];
    
                        $pickup_time = explode(' ', $pickup_datetime)[1];

                        
                        
                        $rlt2 = array();

                        if($admin_id == '1'){

                            $rlt2['Client Name'] = '';
                            $rlt2['Booking ID'] = '';
                            $rlt2['Assessment Code'] = '';
                            $rlt2['Assessment City'] = '';
                            $rlt2['Zone'] = '';
                            $rlt2['Group Name'] = '';
                            $rlt2['Subgroup Name'] = '';
                            $rlt2['SPOC Name'] = '';
                            $rlt2['Passengers'] = '';
                            $rlt2['Booking Date'] = '';
                            $rlt2['Booking Time'] = '';
                            $rlt2['SPOC Status'] = '';
                            $rlt2['Approver Name'] = '';
                            $rlt2['Approved Date'] = '';
                            $rlt2['Approved Time'] = '';
                            $rlt2['Approver Status'] = '';
                            $rlt2['Pickup City'] = '';
                            $rlt2['Drop City'] = '';
                            $rlt2['Preferred Boarding Point'] = '';
                            $rlt2['Preferred Bus'] = '';
                            $rlt2['SPOC Remark'] = '';
                            $rlt2['Journey Date'] = '';
                            $rlt2['Journey Time'] = '';
                            $rlt2['TaxiVaxi Status'] = '';
                            $rlt2['Assign Date'] = '';
                            $rlt2['Assign Time'] = '';
                            $rlt2['Rejected By'] = '';
                            $rlt2['Reject Reason'] = '';
                            $rlt2['Reject Date'] = '';
                            $rlt2['Reject Time'] = '';
                            $rlt2['Current Booking Status'] = '';
                            $rlt2['Bus Type Allocated'] = '';
                            $rlt2['PNR Number'] = '';
                            $rlt2['Ticket Price'] = '';
                            $rlt2['Cancellation Charge'] = 'NA';
                            $rlt2['Service Tax on Cancellation'] = 'NA';
                            $rlt2['Management Fee'] = '';
                            $rlt2['GST'] = '';
                            $rlt2['Sub Total'] = '';
                            $rlt2['Is Auto Approved'] = '';
                            $rlt2['Bill ID'] = '';
        
                            $rlt2['Client Name'] = $rlt['client_name'];
                            $rlt2['Booking ID'] = $rlt['reference_no'];
                            $rlt2['Assessment Code'] = $rlt['assessment_code'];
                            $rlt2['Assessment City'] = $rlt['assessment_city'];
                            $rlt2['Pickup City'] = $rlt['pickup_city'];
                            $rlt2['Drop City'] = $rlt['drop_city'];
                            $rlt2['Preferred Boarding Point'] = $rlt['boarding_point'];
                            $rlt2['Preferred Bus'] = $rlt['preferred_bus'];
                            $rlt2['SPOC Remark'] = $rlt['reason_of_booking'];
                            $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                            $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                            if ($rlt['pickup_datetime_taxivaxi']) {
                                $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                            } else {
                                $time_range = $rlt['time_range'];
                                $journey_datetime = explode("::", $time_range)[1];
                                $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                                $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                            }
    
                            switch ($rlt['status_spoc']) {
                                case '1': {
                                        $rlt2['SPOC Status'] = 'Active';
                                        break;
                                    }
                                case '2': {
                                        $rlt2['SPOC Status'] = 'Cancelled';
                                        break;
                                    }
                            }
                            
                            switch ($rlt['status_employee']) {
                                case '1': {
                                        $rlt2['Employee Status'] = 'Active';
                                        break;
                                    }
                                case '2': {
                                        $rlt2['Employee Status'] = 'Cancelled';
                                        break;
                                    }
                            }
        
                            /* $rlt2['SPOC Cancel Date'] = "";
                              $rlt2['SPOC Cancel Time'] = "";
        
                              if($rlt['spoc_cancel_date'])
                              {
                              $rlt2['SPOC Cancel Date'] = explode(' ',$rlt['spoc_cancel_date'])[0];
                              $rlt2['SPOC Cancel Time'] = explode(' ',$rlt['spoc_cancel_date'])[1];
                              } */
        
                            if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
                                $rlt2['Approver Status'] = 'No Action';
                            }
                            if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
                                $rlt2['Approver Status'] = 'Approved';
                                if ($rlt['status_auth1'] == '1')
                                    $rlt2['Approver Name'] = $rlt['approver1_name'];
                                else
                                    $rlt2['Approver Name'] = $rlt['approver2_name'];
                            }
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                                $rlt2['Approver Status'] = 'Cancelled';
                            }
        
                            $rlt2['Approved Date'] = "";
                            $rlt2['Approved Time'] = "";
                            $rlt2['Reject Date'] = "";
                            $rlt2['Reject Time'] = "";
        
                            if ($rlt['auth_accept_time']) {
                                $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                                $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                            }
        
                            if ($rlt2['Approved Date'] == '1970-01-01' || $rlt2['Approved Date'] == '0000-00-00') {
                                $rlt2['Approved Date'] = 'NA';
                                $rlt2['Approved Time'] = 'NA';
                            }
        
                            if ($rlt['auth_reject_time']) {
                                $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
                                $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];
                            }
        
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                                if ($rlt['status_auth1'] == '2')
                                    $rlt2['Rejected By'] = $rlt['approver1_name'];
                                else
                                    $rlt2['Rejected By'] = $rlt['approver2_name'];
        
                                $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
                            } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                                $rlt2['Rejected By'] = "TaxiVaxi";
                                $rlt2['Reject Date'] = explode(' ', $rlt['taxivaxi_reject_time'])[0];
                                $rlt2['Reject Time'] = explode(' ', $rlt['taxivaxi_reject_time'])[1];
                                $rlt2['Reject Reason'] = $rlt['taxivaxi_comment'];
                            }
        
                            switch ($rlt['status_auth_taxivaxi']) {
                                case '0': {
                                        $rlt2['TaxiVaxi Status'] = 'No Action';
                                        break;
                                    }
                                case '1': {
                                        $rlt2['TaxiVaxi Status'] = 'Accepted';
                                        break;
                                    }
                                case '2': {
                                        $rlt2['TaxiVaxi Status'] = 'Cancelled';
                                        break;
                                    }
                                case '3': {
                                        $rlt2['TaxiVaxi Status'] = 'Assigned';
                                        break;
                                    }
                            }
    
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_spoc'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
                                $rlt2['Current Booking Status'] = 'Cancelled';
                            elseif ($rlt['status_auth_taxivaxi'] == '1')
                                $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
                            elseif ($rlt['status_auth_taxivaxi'] == '3')
                                $rlt2['Current Booking Status'] = 'Assigned';
                            elseif ($rlt['status_auth_taxivaxi'] == '0') {
                                if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                                    $rlt2['Current Booking Status'] = 'Pending | Approver';
                                else
                                    $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
                            }
        
                            $rlt2['Assign Date'] = "";
                            $rlt2['Assign Time'] = "";
        
                            if ($rlt['taxivaxi_assign_time']) {
                                $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                                $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                            }
        
                            $rlt2['Zone'] = $rlt['zone_name'];
                            $rlt2['Group Name'] = $rlt['group_name'];
                            $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                            $rlt2['SPOC Name'] = $rlt['user_name'];
                            
                            $booking_id = $rlt['id'];
                            $passenger_names = '';
                            $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
        
                            while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
                            }
    
                            $passenger_names = rtrim($passenger_names, ", ");
                            $rlt2['Passengers'] = $passenger_names;
                            
                            $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                            $rlt2['PNR Number'] = $rlt['pnr_number'];
                            $rlt2['Ticket Price'] = $rlt['total'];
                            if (($rlt2['SPOC Status'] == 'Cancelled' || $rlt2['Approver1 Status'] == 'Cancelled' || $rlt2['Approver2 Status'] == 'Cancelled') && $rlt['is_invoice'] == '1') {
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Service Tax on Cancellation'] = $rlt['tax_on_cancellation'];
                            } else {
                                $rlt2['Cancellation Charge'] = 'NA';
                                $rlt2['Service Tax on Cancellation'] = 'NA';
                            }
                            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                            $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                            $rlt2['Sub Total'] = $rlt['sub_total'];
        
                            $rlt2['Is Auto Approved'] = 'NA';
                            if ($rlt['is_auto_cleared_by_spoc'] == '1')
                                $rlt2['Is Auto Approved'] = 'Yes';
                            elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
                                $rlt2['Is Auto Approved'] = 'No';
        
                            $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                            array_push($result1, $rlt2);
                        }else{
                            $rlt2['Client Name'] = '';
                            $rlt2['Booking ID'] = '';
        
                            $rlt2['Billing Entity'] = '';
        
                            $rlt2['Booking Status'] = '';
        
                            $rlt2['Booking Date'] = '';
        
                            $rlt2['Project Code'] = '';
                            
                            $rlt2['Pickup City'] = '';
                            
                            $rlt2['Drop City'] = '';
        
                            $rlt2['SPOC Name'] = '';
                            
                            $rlt2['Passenger Names'] = '';
                            
                            $rlt2['Passenger Contacts'] = '';
                            
                            $rlt2['Bus Type Allocated'] = '';
                            
                            $rlt2['Journey Date'] = '';
                            
                            $rlt2['Journey Time'] = '';
                            
                            $rlt2['Ticket Price'] = '';
                            
                            $rlt2['Cancellation Charge'] = '';
                            
                            $rlt2['Service Tax on Cancellation'] = '';
                            
                            $rlt2['Management Fee'] = '';
                            
                            $rlt2['GST'] = '';
                            
                            $rlt2['Sub Total'] = '';
                            
                            $rlt2['Remark'] = '';
                            
                            
                            
                            $rlt2['Client Name'] = mysqli_escape_string($this->db, $rlt['client_name']);
                            $rlt2['Booking ID'] = mysqli_escape_string($this->db, $rlt['reference_no']);
                            
                            $rlt2['Billing Entity'] = mysqli_escape_string($this->db, $rlt['billing_entity']);
                            
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_spoc'] == '2' || $rlt['status_employee'] == '2')
                                $rlt2['Booking Status'] = 'Cancelled By Client';
                            elseif($rlt['status_auth_taxivaxi'] == '2')
                                $rlt2['Booking Status'] = 'Cancelled By Vendor';
                            elseif ($rlt['status_auth_taxivaxi'] == '1')
                                $rlt2['Booking Status'] = 'Accepted By Vendor';
                            elseif ($rlt['status_auth_taxivaxi'] == '3')
                                $rlt2['Booking Status'] = 'Assigned';
                            elseif ($rlt['status_auth_taxivaxi'] == '0') {
                                if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                                    $rlt2['Booking Status'] = 'Pending from Client';
                                else
                                    $rlt2['Booking Status'] = 'Pending from Vendor';
                            }
    
                            
        
                            $rlt2['Booking Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[0]);
                            
                            $rlt2['Project Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);
                            
                            $rlt2['Pickup City'] = $rlt['pickup_city'];
                            
                            $rlt2['Drop City'] = $rlt['drop_city'];
        
                            $rlt2['SPOC Name'] = mysqli_escape_string($this->db, $rlt['user_name']);;
                            
                            $booking_id = $rlt['id'];
        
                            $passenger_names = '';
                            
                            $passenger_contact = '';
        
                            $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_contact from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
        
                            while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
        
                                $passenger_names .= $rlt3['people_name'] . ", ";
                                
                                $passenger_contact .= $rlt3['people_contact'] . ", ";
        
                            }
        
                            $passenger_names = rtrim($passenger_names, ", ");
                            
                            $passenger_contact = rtrim($passenger_contact, ", ");
        
                            $rlt2['Passenger Names'] = mysqli_escape_string($this->db, $passenger_names);
                            
                            $rlt2['Passenger Contacts'] = mysqli_escape_string($this->db, $passenger_contact);
                            
                            $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                            
                            if ($rlt['pickup_datetime_taxivaxi']) {
                                $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                            } else {
                                $time_range = $rlt['time_range'];
                                $journey_datetime = explode("::", $time_range)[1];
                                $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                                $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                            }
                            
                            
                            $rlt2['Ticket Price'] = $rlt['total'];
                            if (($rlt['status_spoc'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') && $rlt['is_invoice'] == '1') {
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Service Tax on Cancellation'] = $rlt['tax_on_cancellation'];
                            } else {
                                $rlt2['Cancellation Charge'] = 'NA';
                                $rlt2['Service Tax on Cancellation'] = 'NA';
                            }
                            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                            $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                            $rlt2['Sub Total'] = $rlt['sub_total'];
        
                            $rlt2['Remark'] = '';
                            $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_id'];
                            $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_id'];
                            array_push($result1, $rlt2);
                        }
                        // if(!empty($invoice_status)){
                        //     if(in_array('all', $invoice_status)){
                        //          array_push($result1, $rlt2);
                        //     }else{
                        //       if(in_array($rlt['invoice_status'], $invoice_status)) 
                        //         array_push($result1, $rlt2); 
                        //     }
                        
                        // }else{
                        //     array_push($result1, $rlt2);
                        // }
                        
                        // array_push($result1, $rlt2);
                }
                if($is_filter==1){
                    if(empty($result1)){
                       $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                        $this->response($this->json($response), 200); 
                    }
                    $filter_data_csv = generateCSVResponse($admin_id,$result1,$startDate,$endDate,'bus_invoice_data');
                    $result = array(
                        'access_token' => $token_id,
                        'client_rm_ids' => $client_rm_ids,
                        'total_client_rms' => count($client_rm_ids),
                        'InvoicesReport' => $filter_data_csv
                    );
                }else{
                  $result = array(
                      'access_token' => $token_id,
                      'client_rm_ids' => $client_rm_ids,
                      'total_client_rms' => count($client_rm_ids),
                      'Bookings' => $result,
                      'PendingInvoices' => $pending_invoices
                  );  
                }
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
    
    private function getAllAdminInvoiceHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = (int) $admin['admin_id'];
        $month = $this->_request['month'];
        $year = $this->_request['year'];
        $startDate = $year . '-' . $month . '-01';
        $endDate = date("Y-m-t", strtotime($startDate));
        $endDate = $endDate." 23:59:59";
        $status = $this->_request['status'];
        $hotel_service_date_basis = $this->_request['hotel_service_date_basis'];
        $billing_date_basis = $this->_request['billing_date_basis'];
        
        $pending_invoices = array();
        $is_filter = $this->_request['is_filter'];
        $invoice_status = $this->_request['invoice_status'];
        
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        
        $from_date_formatted = date("Y-m-d 00:00:00", strtotime($from_date));
        $to_date_formatted   = date("Y-m-d 00:00:00", strtotime($to_date));
        
        $people_id = $this->_request['people_id'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        
        $assessment_codes_with_comma = '';
        if ($ass_code) { // For invoice report
            $assessment_codes_with_comma = "'" . implode("', '", $ass_code) . "'";
        }

        if (is_string($invoice_status)) {
            $invoice_status = explode(',', $invoice_status);
        }

        try {
            $admin_sql = mysqli_query(
                $this->db,
                "SELECT client_rm_ids FROM admins WHERE id = $admin_id LIMIT 1"
            );

            if (!$admin_sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $admin_row = mysqli_fetch_assoc($admin_sql);
            $client_rm_ids = array();

            if (!empty($admin_row['client_rm_ids'])) {
                $client_rm_ids = array_values(array_unique(array_filter(
                    array_map('intval', preg_split('/\s*,\s*/', $admin_row['client_rm_ids'])),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            if (empty($client_rm_ids)) {
                throw new Exception('No client RM assigned');
            }

            $client_rm_id_list = implode(',', $client_rm_ids);

            $query = "SELECT b.*, client_admin.corporate_name AS client_name,
                        r.name `room_type_name`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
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
						from hotel_bookings `b`
						left join admins `client_admin` on client_admin.id = b.admin_id
						left join room_types `r` on b.room_type_2 = r.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.admin_id IN ($client_rm_id_list) ";
					if($is_filter ==1){
                        if($billing_date_basis=='service_date'){
                            $query .= " AND b.arrival_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }else{
                            $query .= " AND b.booking_date BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }
                        
                        if (!empty($invoice_status)) {
                            $status_list = implode(',', $invoice_status);
                            $query .= " AND i.status IN ($status_list) ";
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma) ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND b.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_hotel_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
					}else{
					    if($billing_date_basis=='service_date' && $hotel_service_date_basis=='checkin'){
                            $query .= " AND b.arrival_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }else if($billing_date_basis=='service_date' && $hotel_service_date_basis=='checkout'){
                            $query .= " AND b.dep_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }else{
                            $query .= " AND b.booking_date BETWEEN '$startDate' AND '$endDate' ";
                        }
            
					}
            
            
            
            $query .= "GROUP BY b.id ";
            if($billing_date_basis=='service_date'){
                $query .= " order by b.arrival_datetime desc ";
            }else{
                $query .= " order by b.booking_date desc ";
            }
            
            // $success = array('success' => "1", "error" => "", "response" => $query);
            // $this->response($this->json($success), 200);

            $sql = mysqli_query($this->db, $query);

            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result1 = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];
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
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }else if ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    }
                    switch ($status_taxivaxi) {
                        case '0':{
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1':{
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2':{
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3':{
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                        case '4':{
                            $status_taxivaxi = 'Higher Bucket Requested';
                            $status_taxivaxi_color = 'red';
                            break;
                        }
                    }
                    $checkin_datetime = $rlt['arrival_datetime'];
                    $checkout_datetime = $rlt['dep_datetime'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    } elseif ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                $pending_invoices[] = $rlt['id'];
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
                    } elseif (time() < strtotime($checkout_datetime)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }
                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    /*$passengers = array();
                    $query_p = "SELECT p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` 
                    INNER JOIN people_hotel_bookings `pb` on pb.people_id = p.id 
                    WHERE pb.booking_id = '$booking_id'";
                    $sql_p = mysqli_query($this->db, $query_p);
                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;*/
                    array_push($result, $rlt);
                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($checkout_datetime))) && $status_auth_taxivaxi == '3') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
                    
                    $rlt2 = array();
                    $rlt2['Client Name'] = $rlt['client_name'];
                    $rlt2['Booking ID'] = $rlt['reference_no'];
                        $rlt2['Raised By'] = $rlt['created_type'];
                        $rlt2['Spoc Name'] = $rlt['user_name'];
                        $rlt2['Guest(s)'] = $rlt['passenger_details'];
                        
                        $rlt2['Location'] = $rlt['city'];

                        $rlt2['Booking Date'] = $rlt['booking_date'];
                        $rlt2['Assessment Code'] = $rlt['ass_code'];
                        $rlt2['Check-In Date|Time'] = $rlt['arrival_datetime'];
                        $rlt2['Check-Out Date|Time'] = $rlt['dep_datetime'];
                        $rlt2['Room Nights'] = $rlt['days'];
                        $rlt2['Room Type'] = $rlt['room_type_name'];
                        $rlt2['Invoice Date'] = $rlt['invoice_created'];

                        $rlt2['Invoice Amount'] = $rlt['sub_total'];
                        if(!empty($invoice_status)){
                            if(in_array('all', $invoice_status)){
                                 array_push($result1, $rlt2);
                            }else{
                               if(in_array($rlt['invoice_status'], $invoice_status)) 
                                array_push($result1, $rlt2); 
                            }
                        
                        }else{
                            array_push($result1, $rlt2);
                        }
                }
                
                if($is_filter==1){
                    if(empty($result1)){
                       $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                        $this->response($this->json($response), 200); 
                    }
                    $filter_data_csv = generateCSVResponse($admin_id,$result1,$startDate,$endDate,'hotel_invoice_data');
                    $result = array(
                        'access_token' => $token_id,
                        'client_rm_ids' => $client_rm_ids,
                        'total_client_rms' => count($client_rm_ids),
                        'InvoicesReport' => $filter_data_csv
                    );
                }else{
                  $result = array(
                      'access_token' => $token_id,
                      'client_rm_ids' => $client_rm_ids,
                      'total_client_rms' => count($client_rm_ids),
                      'Bookings' => $result,
                      'PendingInvoices' => $pending_invoices
                  );  
                }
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
    
    private function getAllAdminInvoiceFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = (int) $admin['admin_id'];
        $month = $this->_request['month'];
        $year = $this->_request['year'];
        $startDate = $year . '-' . $month . '-01';
        $endDate = date("Y-m-t", strtotime($startDate));    
        $endDate = $endDate." 23:59:59";
        $status = $this->_request['status'];
        $billing_date_basis = $this->_request['billing_date_basis'];

        $pending_invoices = array();
        $is_filter = $this->_request['is_filter'];
        $invoice_status = $this->_request['invoice_status']; 

        if (is_string($invoice_status)) {
            if($invoice_status != 'all'){
                $invoice_status = explode(',', $invoice_status);
            }
        }

        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        
        $from_date_formatted = date("Y-m-d 00:00:00", strtotime($from_date));
        $to_date_formatted   = date("Y-m-d 00:00:00", strtotime($to_date));
        
        $people_id = $this->_request['people_id'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];

        $assessment_codes_with_comma = '';
        if ($ass_code) { // For invoice report
            $assessment_codes_with_comma = "'" . implode("', '", $ass_code) . "'";
        }


        try {
            $admin_sql = mysqli_query(
                $this->db,
                "SELECT client_rm_ids FROM admins WHERE id = $admin_id LIMIT 1"
            );

            if (!$admin_sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $admin_row = mysqli_fetch_assoc($admin_sql);
            $client_rm_ids = array();

            if (!empty($admin_row['client_rm_ids'])) {
                $client_rm_ids = array_values(array_unique(array_filter(
                    array_map('intval', preg_split('/\s*,\s*/', $admin_row['client_rm_ids'])),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            if (empty($client_rm_ids)) {
                throw new Exception('No client RM assigned');
            }

            $client_rm_id_list = implode(',', $client_rm_ids);

            $query = "SELECT b.*, client_admin.corporate_name AS client_name,
                        g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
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
						left join admins `client_admin` on client_admin.id = b.admin_id
						left join flight_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_flight_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join flight_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.admin_id IN ($client_rm_id_list) ";

                        if($is_filter ==1){
                        	if($billing_date_basis=='service_date'){
                                $query .= " AND b.departure_date BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }else{
                                $query .= " AND b.booking_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }
                        
                        
                            if (!empty($invoice_status)) {
                                if($invoice_status != 'all'){
                                    $status_list = implode(',', $invoice_status);
                                    $query .= " AND i.status IN ($status_list) ";
                                }else{
                                    $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                                }
                            }
                            
                            if($ass_code){
                                $query .= " AND b.assessment_code IN ($assessment_codes_with_comma)  ";
                            }
                            
                            if($spoc_id){
                                $query .= " AND b.user_id = $spoc_id ";
                            }
                            
                            if($people_id){
                                if($people_id){
                                    $query .= " AND EXISTS (
                                        SELECT 1 
                                        FROM people_flight_bookings pb2 
                                        WHERE pb2.booking_id = b.id 
                                        AND pb2.people_id = $people_id
                                    ) ";
                                }
                            }
                        }else{
                            if($billing_date_basis=='service_date'){
                                $query .= " AND b.departure_date BETWEEN '$startDate' AND '$endDate' ";
                            }else{
                                $query .= " AND b.booking_datetime BETWEEN '$startDate' AND '$endDate' ";
                            }
                            
                
                        }

                        
            
            // if($status == '1'){
            //     $query .= " and i.status NOT IN (1,2,3,6,8) ";
            // }else{
            //     $query .= " and i.status IN (1,2,3,6,7) ";
            // }
            
            $query .= " GROUP BY b.id ";

            if($billing_date_basis=='service_date'){
                $query .= "order by b.departure_date desc";
            }else{
                $query .= "ORDER BY b.booking_datetime";
            }

            //  $response = array(

            //         'success' => "1",

            //         'message' => $query

            //     );

            //     $this->response($this->json($response), 200);
            
            $sql = mysqli_query($this->db, $query);

            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            // echo $query;die;
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result1=array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = 'blue';
                    $status_approver = $rlt['status_approver'];
                    $status_company = '';
                    $status_company_color = 'blue';
                    $rlt['booking_type'] = '';
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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
                        case '0':{
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1':{
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2':{
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3':{
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                    }
                    $departure_date = $rlt['departure_date'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2' || $status_approver == '2') {
                        $rlt['booking_type'] = 'rejected';
                    } elseif ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                $pending_invoices[] = $rlt['id'];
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
                    } elseif (time() < (strtotime($departure_date) + 86400)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }
                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    /*$passengers = array();
                    $query_p = "SELECT p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` 
                    INNER JOIN people_flight_bookings `pb` on pb.people_id = p.id 
                    WHERE pb.booking_id = '$booking_id'";
                    $sql_p = mysqli_query($this->db, $query_p);
                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;*/
                    // array_push($result, $rlt);
                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($departure_date) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        // array_push($result, $rlt);
                    }
                    array_push($result, $rlt);

                        $rlt2 = array();
                        $rlt2['Client Name'] = $rlt['client_name'];
                        $rlt2['Booking ID'] = $rlt['reference_no'];
                        $rlt2['Raised By'] = $rlt['created_type'];
                        $rlt2['Spoc Name'] = $rlt['user_name'];
                        $rlt2['Passenger Names'] = $rlt['passenger_details'];
                        
                        $rlt2['From City'] = $rlt['from_city'];

                        $rlt2['To City'] = $rlt['to_city'];
                        $rlt2['Booking Date'] = $rlt['booking_datetime'];
    
                        $rlt2['Journey Date'] = $rlt['deoarture_date'];
                        $rlt2['Assessment Code'] = $rlt['assessment_code'];
                        $rlt2['Invoice Date'] = $rlt['invoice_created'];

                        $rlt2['Invoice Amount'] = $rlt['sub_total'];
                        // if(!empty($invoice_status)){
                        //     if(in_array('all', $invoice_status)){
                        //          array_push($result1, $rlt2);
                        //     }else{
                        //        if(in_array($rlt['invoice_status'], $invoice_status)) 
                        //         array_push($result1, $rlt2); 
                        //     }
                        
                        // }else{
                        //     array_push($result1, $rlt2);
                        // }

                        array_push($result1, $rlt2);
                }

                if($is_filter==1){
                    if(empty($result1)){
                       $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                        $this->response($this->json($response), 200); 
                    }
                    $filter_data_csv = generateCSVResponse($admin_id,$result1,$startDate,$endDate,'flight_invoice_data');
                    $result = array(
                        'access_token' => $token_id,
                        'client_rm_ids' => $client_rm_ids,
                        'total_client_rms' => count($client_rm_ids),
                        'InvoicesReport' => $filter_data_csv
                    );
                }else{
                  $result = array(
                      'access_token' => $token_id,
                      'client_rm_ids' => $client_rm_ids,
                      'total_client_rms' => count($client_rm_ids),
                      'Bookings' => $result,
                      'PendingInvoices' => $pending_invoices
                  );  
                }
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
    
    private function getAllAdminInvoiceTrainBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = (int) $admin['admin_id'];
        $month = $this->_request['month'];
        $year = $this->_request['year'];
        $startDate = $year . '-' . $month . '-01';
        $endDate = date("Y-m-t", strtotime($startDate));
        $endDate = $endDate." 23:59:59";
        $status = $this->_request['status'];
        $billing_date_basis = $this->_request['billing_date_basis'];
        $is_filter = $this->_request['is_filter'];
        $invoice_status = $this->_request['invoice_status'];

        try {
            $admin_sql = mysqli_query(
                $this->db,
                "SELECT client_rm_ids FROM admins WHERE id = $admin_id LIMIT 1"
            );

            if (!$admin_sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $admin_row = mysqli_fetch_assoc($admin_sql);
            $client_rm_ids = array();

            if (!empty($admin_row['client_rm_ids'])) {
                $client_rm_ids = array_values(array_unique(array_filter(
                    array_map('intval', preg_split('/\s*,\s*/', $admin_row['client_rm_ids'])),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            if (empty($client_rm_ids)) {
                throw new Exception('No client RM assigned');
            }

            $client_rm_id_list = implode(',', $client_rm_ids);

            /* $query = "SELECT b.*, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date
              from train_bookings `b`
              left join train_invoice `i` on b.invoice_id = i.id
              left join bills on i.bill_id = bills.id
              left join users `u` on b.user_id = u.id
              left join subgroups `sg` on b.subgroup_id = sg.id
              left join `groups` `g` on b.group_id = g.id
              where b.admin_id = '$admin_id' order by b.date_of_journey desc"; */

            $query = " SELECT 
                        b.*, 
                        client_admin.corporate_name AS client_name,
                        g.zone_name, 
                        u.user_name, 
                        u.user_contact, 
                        i.created AS `invoice_created`, 
                        i.sub_total, 
                        i.spoc_accept_time, 
                        i.admin_accept_time, 
                        i.is_billed, 
                        i.status AS `invoice_status`, 
                        i.previous_status, 
                        i.is_auto_cleared_by_spoc, 
                        i.comment_client, 
                        i.rejected_by, 
                        i.spoc_reject_time, 
                        i.admin_reject_time, 
                        bills.bill_reference_no, 
                        bills.is_paid, 
                        bills.created_at AS `bill_date`, 
                        bills.payment_date,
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
                    FROM 
                        `train_bookings` AS `b`
                        LEFT JOIN `admins` AS `client_admin` ON client_admin.id = b.admin_id
                        LEFT JOIN `train_invoice` AS `i` ON b.invoice_id = i.id 
                        LEFT JOIN `bills` ON i.bill_id = bills.id
                        LEFT JOIN `users` AS `u` ON b.user_id = u.id
                        LEFT JOIN `subgroups` AS `sg` ON b.subgroup_id = sg.id
                        LEFT JOIN `groups` AS `g` ON b.group_id = g.id
                        LEFT JOIN people_train_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join train_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
                    WHERE 
                        b.admin_id IN ($client_rm_id_list) ";
                   	
                   	if($billing_date_basis=='service_date'){
                        $query .= " AND b.date_of_journey BETWEEN '$startDate' AND '$endDate' ";
                    }else{
                        $query .= " AND b.booking_datetime BETWEEN '$startDate' AND '$endDate' ";
                    }
                        
                        // OR (b.is_invoice = 0 AND b.status_auth_taxivaxi != 2 AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2) 
                        
                // if($status == '1'){
                //     $query .= " and i.status NOT IN (1,2,3,6,8) ";
                // }else{
                //     $query .= " and i.status IN (1,2,3,6,7) ";
                // }
                
                
                $query .= "GROUP BY b.id ";
                if($billing_date_basis=='service_date'){
                    $query .= "ORDER BY b.date_of_journey";
                }else{
                    $query .= "ORDER BY b.booking_datetime";
                }

            $sql = mysqli_query($this->db, $query);

            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result1 = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    }

                    switch ($status_taxivaxi) {
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                    }
                    $date_of_journey = $rlt['date_of_journey'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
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
                    } elseif (time() < (strtotime($date_of_journey) + 86400)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);
                    
                        $booking_datetime = $rlt['booking_datetime'];
    
                        $booking_date = explode(' ', $booking_datetime)[0];
    
                        $booking_time = explode(' ', $booking_datetime)[1];
    
                        $pickup_datetime = $rlt['date_of_journey'];
    
                        $pickup_date = explode(' ', $pickup_datetime)[0];
    
                        $pickup_time = explode(' ', $pickup_datetime)[1];

                        $rlt2 = array();
                        $rlt2['Client Name'] = $rlt['client_name'];
                        $rlt2['Booking ID'] = $rlt['reference_no'];
                        $rlt2['Raised By'] = $rlt['created_type'];
                        $rlt2['Spoc Name'] = $rlt['user_name'];
                        $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                        $rlt2['Passenger Names'] = $rlt['passenger_details'];
                        
                        $rlt2['Pickup Location'] = $rlt['from_city'];

                        $rlt2['Drop Location'] = $rlt['to_city'];
                        $rlt2['Booking Date'] = $booking_date;
    
                        $rlt2['Booking Time'] = $booking_time;
    
                        $rlt2['Pickup Date'] = $pickup_date;
                        $rlt2['Pickup Time'] = $pickup_time;
                        $rlt2['Assessment Code'] = $rlt['ass_code'];
                        $rlt2['Assessment City'] = $rlt['assessment_city'];
                        
                        $rlt2['Invoice Date'] = $rlt['invoice_created'];

                        $rlt2['Invoice Amount'] = $rlt['sub_total'];
                        if($invoice_status == $rlt['invoice_status'])
                        array_push($result1, $rlt2);
                }
                
                if($is_filter==1){
                    if(empty($result1)){
                       $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                        $this->response($this->json($response), 200); 
                    }
                $filter_data_csv = generateCSVResponse($admin_id,$result1,$startDate,$endDate,'train_invoice_data');
                $result = array(
                    'access_token' => $token_id,
                    'client_rm_ids' => $client_rm_ids,
                    'total_client_rms' => count($client_rm_ids),
                    'InvoicesReport' => $filter_data_csv
                );
                }else{
                  $result = array(
                      'access_token' => $token_id,
                      'client_rm_ids' => $client_rm_ids,
                      'total_client_rms' => count($client_rm_ids),
                      'Bookings' => $result
                  );
                }
                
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
    
    private function getAllAdminInvoiceTaxiBookings()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $admin_id = (int) $admin['admin_id'];
        
        $month = $this->_request['month'];
        $year = $this->_request['year'];
        $startDate = $year . '-' . $month . '-01';
        $endDate = date("Y-m-t", strtotime($startDate)); 
        $endDate = $endDate." 23:59:59";
        $pending_invoices = array();
        
        $status = $this->_request['status'];
        $billing_date_basis = $this->_request['billing_date_basis'];
        
        $is_filter = $this->_request['is_filter'];
        $invoice_status = $this->_request['invoice_status']; 

        if (is_string($invoice_status)) {
            if($invoice_status != 'all'){
                $invoice_status = explode(',', $invoice_status);
            }
        }
        
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        
        $from_date_formatted = date("Y-m-d 00:00:00", strtotime($from_date));
        $to_date_formatted   = date("Y-m-d 00:00:00", strtotime($to_date));
        
        $people_id = $this->_request['people_id'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        
        $assessment_codes_with_comma = '';
        if ($ass_code) { // For invoice report
            $assessment_codes_with_comma = "'" . implode("', '", $ass_code) . "'";
        }

        try {

            $admin_sql = mysqli_query(
                $this->db,
                "SELECT client_rm_ids FROM admins WHERE id = $admin_id LIMIT 1"
            );

            if (!$admin_sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $admin_row = mysqli_fetch_assoc($admin_sql);
            $client_rm_ids = array();

            if (!empty($admin_row['client_rm_ids'])) {
                $client_rm_ids = array_values(array_unique(array_filter(
                    array_map('intval', preg_split('/\s*,\s*/', $admin_row['client_rm_ids'])),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            if (empty($client_rm_ids)) {
                throw new Exception('No client RM assigned');
            }

            $client_rm_id_list = implode(',', $client_rm_ids);

            $query = "SELECT 
                    b.*, 
                    client_admin.corporate_name AS client_name,
                    tt.name AS `taxi_type_name`, 
                    g.zone_name, 
                    u.user_name, 
                    u.user_contact, 
                    i.created AS `invoice_created`, 
                    i.sub_total, 
                    i.spoc_accept_time, 
                    i.admin_accept_time, 
                    i.is_billed, 
                    i.status AS `invoice_status`, 
                    i.previous_status, 
                    i.is_auto_cleared_by_spoc, 
                    i.comment_client, 
                    i.rejected_by, 
                    i.spoc_reject_time, 
                    i.admin_reject_time, 
                    bills.bill_reference_no, 
                    bills.is_paid, 
                    bills.created_at AS `bill_date`, 
                    bills.payment_date,
                    r.package_name `rate_name`,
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

                FROM 
                    `bookings` AS `b`
                    LEFT JOIN `invoice` AS `i` ON b.invoice_id = i.id 
                    LEFT JOIN `bills` ON i.bill_id = bills.id
                    LEFT JOIN `user_bookings` AS `ub` ON ub.booking_id = b.id 
                    LEFT JOIN `admins` AS `client_admin` ON client_admin.id = ub.admin_id
                    LEFT JOIN `users` AS `u` ON ub.user_id = u.id
                    LEFT JOIN `subgroups` AS `sg` ON b.subgroup_id = sg.id
                    LEFT JOIN `groups` AS `g` ON b.group_id = g.id
                    LEFT JOIN `taxi_types` AS `tt` ON b.taxi_type_id = tt.id
                    LEFT JOIN `rates` `r` ON b.rate_id = r.id
                    LEFT JOIN people_bookings AS pb ON b.id = pb.booking_id
                    LEFT JOIN people AS p ON pb.people_id = p.id
                    left join taxi_services_feedback `tsf` on tsf.booking_id = b.id
                    left join feedback_types `ft` on ft.id = tsf.issue_type
                    left join feedback_details `fd` on fd.id = tsf.issue_detail
                    left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                    left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
                WHERE 
                    ub.admin_id IN ($client_rm_id_list) ";
                    
                    if($is_filter ==1){
                        if($billing_date_basis=='service_date'){
                            $query .= " AND b.pickup_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }else{
                            $query .= " AND b.booking_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                $query .= " AND i.status IN ($status_list) ";
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)  ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND ub.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
					}else{
					    if($billing_date_basis=='service_date'){
                            $query .= " AND b.pickup_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }else{
                            $query .= " AND b.booking_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }
            
					}
            
            
            
            
            
            $query .= " GROUP BY b.id ";
                    
            if($billing_date_basis=='service_date'){
                $query .= "ORDER BY b.pickup_datetime";
            }else{
                $query .= "ORDER BY b.booking_datetime";
            }        

            $sql = mysqli_query($this->db, $query);

            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }
            
            // echo $query;die;

            if (mysqli_num_rows($sql) > 0) {

                $result = array();
                $result1 = array();
               

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    // $rlt_id = $rlt['id'];

                    // $queryrate = "Select r.package_name as rate_name from rates `r` left join bookings `b` on b.rate_id = r.id where b.id = '$rlt_id' ";

                    // $sqlrate = mysqli_query($this->db, $queryrate);

                    // $rltrate = mysqli_fetch_array($sqlrate, MYSQLI_ASSOC);

                    // $rlt['rate_name'] = $rltrate['rate_name'];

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

                    if ($status_spoc == '2') {

                        $status_company = 'Cancelled | SPOC';

                        $status_company_color = 'red';

                    }elseif ($status_employee == '2') {

                        $status_company = 'Cancelled | Employee';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                        $status_company = 'Pending | Approver';

                        $status_company_color = 'orange';

                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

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

                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                        $rlt['booking_type'] = 'rejected';

                    } elseif ($rlt['is_invoice'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                $pending_invoices[] = $rlt['id'];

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

                    } elseif (time() < (strtotime($pickup_datetime) + 43200)) {

                        if ($status_taxivaxi == 'Assigned') {

                            $rlt['booking_type'] = 'assigned';

                        } else {

                            $rlt['booking_type'] = 'unassigned';

                        }

                    } else {

                        $rlt['booking_type'] = 'archived';

                    }

                    if ($rlt['tour_type'] == '0')

                        $rlt['tour_type'] = 'Radio';

                    elseif ($rlt['tour_type'] == '1')

                        $rlt['tour_type'] = 'Local';

                    else

                        $rlt['tour_type'] = 'Outstation';

                    $rlt['status_company'] = $status_company;

                    $rlt['status_company_color'] = $status_company_color;

                    $rlt['status_taxivaxi'] = $status_taxivaxi;

                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    array_push($result, $rlt);
                    
                    $booking_datetime = $rlt['booking_date'];
    
                        $booking_date = explode(' ', $booking_datetime)[0];
    
                        $booking_time = explode(' ', $booking_datetime)[1];
    
                        $pickup_datetime = $rlt['pickup_datetime'];
    
                        $pickup_date = explode(' ', $pickup_datetime)[0];
    
                        $pickup_time = explode(' ', $pickup_datetime)[1];

    
                        $rlt2 = array();
                        $rlt2['Client Name'] = $rlt['client_name'];
                        $rlt2['Booking ID'] = $rlt['reference_no'];
                        $rlt2['Tour Type'] = $rlt['tour_type'];
                        $rlt2['Raised By'] = $rlt['created_type'];
                        $rlt2['Spoc Name'] = $rlt['user_name'];
                        $rlt2['Passenger Names'] = $rlt['passenger_details'];
                        
                        $rlt2['Pickup Location'] = $rlt['pickup_location'];

                        $rlt2['Drop Location'] = $rlt['drop_location'];
                        $rlt2['Booking Date'] = $booking_date;
    
                        $rlt2['Booking Time'] = $booking_time;
    
                        $rlt2['Pickup Date'] = $pickup_date;
                        $rlt2['Pickup Time'] = $pickup_time;
                        $rlt2['Assessment Code'] = $rlt['ass_code'];
                        $rlt2['Assessment City'] = $rlt['assessment_city'];
                        
                        $rlt2['Invoice Date'] = $rlt['invoice_created'];
                        
                        $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                        
                        $rlt2['Invoice Amount'] = $rlt['sub_total'];
                        // if(!empty($invoice_status)){
                        //     if(in_array('all', $invoice_status)){
                        //          array_push($result1, $rlt2);
                        //     }else{
                        //       if(in_array($rlt['invoice_status'], $invoice_status)) 
                        //         array_push($result1, $rlt2); 
                        //     }
                        
                        // }else{
                        //     array_push($result1, $rlt2);
                        // }
                        
                        array_push($result1, $rlt2);
                      
                }
                if($is_filter==1){
                    if(empty($result1)){
                       $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                        $this->response($this->json($response), 200); 
                    }
                    $filter_data_csv = generateCSVResponse($admin_id,$result1,$startDate,$endDate,'taxi_invoice_data');
        
                    $result = array(
                        'access_token' => $token_id,
                        'client_rm_ids' => $client_rm_ids,
                        'total_client_rms' => count($client_rm_ids),
                        'InvoicesReport' => $filter_data_csv,
                    );
                }else{
                      $result = array(
                        'access_token' => $token_id,
                        'client_rm_ids' => $client_rm_ids,
                        'total_client_rms' => count($client_rm_ids),
                        'Bookings' => $result,
                        'PendingInvoices' => $pending_invoices
    
                    );
                    
                }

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
    
    
    
}

// Initiiate Library
$api = new BUS;
$api->processApi();
?>
