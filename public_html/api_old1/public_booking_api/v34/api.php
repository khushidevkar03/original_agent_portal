<?php

        header("Content-Type: application/json");
        header("Access-Control-Allow-Origin: *");
        header("Access-Control-Allow-Methods: POST, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type");

ini_set('memory_limit', '-1');

error_reporting(E_ERROR | E_PARSE);

error_reporting(E_ALL);

// require '../../pdfcrowd.php';

// require_once '../tcpdf/tcpdf.php';

include "../common.php";

include "../chat-api.php";

include "mail_templates.php";

include "ct_mail_templates.php";

require_once "../../db.php";

include "../GCM.php";

require_once "../../Rest.inc.php";

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");

define("BASE_URL", "https://corporate.taxivaxi.com/");

define("TAXIVAXI_FLIGHT_NUMBER", "8010412355, 8178001970");

define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");

define("TAXIVAXI_FLIGHT_EMAILS", "flight@taxivaxi.com");

define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");

define("TCS_ION_BASE_URL",       "https://uat.chroma.tcsapps.com/t/tcsion.in/HCMUAT4/1/");
define("TCS_CROMA_OAUTH2_URL",  "https://uat.chroma.tcsapps.com/oauth2/token");
define("TCS_CROMA_APITOKEN_URL", TCS_ION_BASE_URL . "apitoken");
define("TCS_CROMA_BASIC_TOKEN", "UE5pcWhvVDRlbnRCYnY4Mm5Na3dMQlhpY1ZRYTpPc2xRZ2dCMXpUTW9fUFpvSFg5UnVOek9mQ2dh");
define("TCS_CROMA_USERNAME",    "tcsion@tcsion.in");
define("TCS_CROMA_PASSWORD",    "Tcsion@2025");
define("TCS_CROMA_APITOKEN_USERNAME", "ION_000000");
define("TCS_CROMA_APITOKEN_PASSWORD", "password");

require '../../../../vendor/autoload.php';

use Aws\S3\ObjectUploader;

use Aws\S3\S3Client;

define('AMAZON_BUCKET', 'aws-pdf-bucket');

define('AMAZON_REGION', 'us-east-2');

define('AMAZON_VERSION', '2006-03-01');

define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');

define('AMAZON_SECRET', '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');

class API extends REST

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
        $func = "";
        if (isset($_REQUEST['request']) && $_REQUEST['request'] !== '') {
            $request_path = trim((string)$_REQUEST['request'], "/");
            $parts = explode("/", $request_path);
            $func = strtolower(trim(end($parts)));
        }

        // Fallback for pretty URLs like /api/public_booking_api/processApprovalStatus
        if ($func === "") {
            $uri_path = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
            $uri_path = trim((string)$uri_path, "/");
            if ($uri_path !== "") {
                $parts = explode("/", $uri_path);
                $candidate = strtolower(trim(end($parts)));
                if ($candidate !== "" && $candidate !== "api.php" && method_exists($this, $candidate)) {
                    $func = $candidate;
                }
            }
        }

        if ($func !== "" && (int) method_exists($this, $func) > 0) {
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







    //----------------------------------Bookings-Company Admin------------------------------//



    private function json($data)

    {

        if (is_array($data)) {

            return json_encode($data);

        }

    }


    //Flight Booking
    
    
    public function addFlightBooking()
    {
        
        $headers = apache_request_headers();

        $access_token = isset($headers['Authentication-Token']) ? str_replace('Bearer ', '', $headers['Authentication-Token']) : null;

        $valid_access_token = '262ed951d856b4baa3698807aca0674f';


        if ($access_token !== $valid_access_token) {

            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');

            $this->response($this->json($response), 401);

            return;

        }

        try{

            $input = json_decode(file_get_contents('php://input'), true);



            if (json_last_error() !== JSON_ERROR_NONE) {

                $response = array('success' => "0", 'error' => 'Invalid JSON format.');

                $this->response($this->json($response), 400); 

                return;

            }

        $spoc_id = $this->_request['spoc_id'];

        $user_type = $this->_request['user'];
        $userType = $this->_request['user_type'];

        $sms_nodes = array();

        $auth_id = 0;



        if ($this->_request['user'] == 'Taxivaxi') {

            $auth_id = $this->checkTaxivaxiAdmin($token_id);

        } else {

            $spoc_id = $this->checkEmployee($token_id);

        }

        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $admin_id = intval($this->_request['admin_id']);

        $group_id = intval($this->_request['group_id']);

        $subgroup_id = intval($this->_request['subgroup_id']);

        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);

        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);

        $spoc_comment = mysqli_escape_string($this->db, $this->_request['spoc_comment']);

        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);

        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);

        $has_single_employee = $this->_request['has_single_employee'];

        

        if($this->_request['flight_type']){

            $flight_type = $this->_request['flight_type'];

        }else{

            $flight_type = 'Domestic';

        }

        



        $departure_date = $this->_request['departure_date'];

        $return_date = $this->_request['return_date'];

        if ($this->_request['usage_type']) {

            $usage_type = $this->_request['usage_type'];

        } else {

            $usage_type = 'Flight';

        }



        $seat_type = $this->_request['seat_type'];

        $trip_type = $this->_request['trip_type'];

        $no_of_seats = $this->_request['no_of_seats'];

        $preferred_flight = mysqli_escape_string($this->db, $this->_request['preferred_flight']);

        $send_email = $this->_request['send_email'];

        $send_sms = $this->_request['send_sms'];
        $is_personal_booking = $this->_request['is_personal_booking'];
        

        $event_id = isset($this->_request['event_id']) && $this->_request['event_id'] !== '' 
    ? intval($this->_request['event_id']) 
    : 'NULL';



        $assessment_city = mysqli_escape_string($this->db, $this->_request['assessment_city']);

        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);

        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);



        $booking_email = $this->_request['booking_email'];

        $assessment_center_id = $this->_request['assessment_center_id'];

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

        $assessment_center_ids=array();

        $i = 1;

        if ($has_single_employee == '1') {

            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");

            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

            array_push($a_id, $rltp['id']);

            array_push($a_name, $rltp['people_name']);

            array_push($a_contact, $rltp['people_contact']);

            array_push($a_email, $rltp['people_email']);

            $no_of_seats = 1;

        } 

        else {

            for ($i; $i <= (int) $no_of_seats; $i++) {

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

                array_push($assessment_center_ids, $this->_request['assessment_center_id_' . $i]);
                
            }

        }


        foreach($a_id as $emp_id){
            $sql_emp = mysqli_query($this->db, "SELECT b.is_invoice,b.id,b.reference_no,u.user_name,b.status_spoc,b.status_employee,b.status_approver,b.status_auth_taxivaxi
            from flight_bookings `b`
            left join users `u` on b.user_id = u.id
            left join people_flight_bookings `pfb` on b.id = pfb.booking_id
            where from_city = '$from_city' and departure_date = '$departure_date' and pfb.people_id = '$emp_id' 
            and b.status_spoc != 2 and b.status_employee != 2 and b.status_approver != 2 and b.status_auth_taxivaxi != 2");
            
            if(mysqli_num_rows($sql_emp) > 0) {
                $rlt_emp = mysqli_fetch_array($sql_emp, MYSQLI_ASSOC);
                $refno = $rlt_emp['reference_no'];
                $spoc = $rlt_emp['user_name'];
                $is_invoice = $rlt_emp['is_invoice'];
                $booking_id = $rlt_emp['id'];
                
                if($is_invoice == 1){
                    $sql_emp1 = mysqli_query($this->db, "SELECT b.is_cancelled
                    from flight_invoice `b`
                    where b.booking_id = '$booking_id' and b.is_cancelled = 0 ");
                    
                    if(mysqli_num_rows($sql_emp1) > 0) {
                        $response = array('success' => "0", 'error' => "As per the given details, Booking ID $refno has already been created by $spoc.");
                        $this->response($this->json($response), 200);
                    }
                }else{
                    $response = array('success' => "0", 'error' => "As per the given details, Booking ID $refno has already been created by $spoc.");
                    $this->response($this->json($response), 200);
                }
                
               
            }
            
        }


        //Get Zone

        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");

        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);

        $zone_name = $rlt_zone['zone_name'];



        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");

        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);

        $has_auth_level = $rlt_auth_check['has_auth_level'];

        $corporate_code = $rlt_auth_check['corporate_code'];



        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");

        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);

        $is_self_approver = $rlt_approval_check['is_self_approver'];



        if($is_self_approver == '1') //If Approver for himself, then no approval required

            $has_auth_level = '0';

            

        $auth_accept_time = 'NULL';

        $status = 1; //Pending for Approval

        if ($has_auth_level == '1' && $admin_id != '1') {

            $status_approver = '0'; // Need to be changed

            $auth_accept_time = NULL;

        } 

        else {

            $status_approver = '1';

            $auth_accept_time = date('Y-m-d H:i:s', time());

            $status = 2; //Approved

        }

        if ($user_type == 'Taxivaxi') {

            $status_approver = '1';

            $auth_accept_time = date('Y-m-d H:i:s', time());

            $status = 2; //Approved

        }



        $sql_approver = mysqli_query($this->db, "SELECT * from flight_approvers WHERE admin_id='$admin_id' LIMIT 1");

        $rlt_approver = mysqli_fetch_array($sql_approver, MYSQLI_ASSOC);

        if ($rlt_approver['id']) {

            $approver_id = $rlt_approver['id'];

        } else {

            $approver_id = 0;

        }



        $query = "INSERT into flight_bookings (admin_id, group_id, subgroup_id,approver_id,

				user_id, from_city, to_city, seat_type, departure_date, return_date, preferred_flight, no_of_seats,

				assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,assessment_city, taxivaxi_user_id, billing_entity, booking_email, tr_no, zone_name, trip_type,flight_type,event_id,is_personal_booking)

				VALUES

				('$admin_id', '$group_id', '$subgroup_id','$approver_id','$spoc_id', '$from_city', '$to_city', '$seat_type','$departure_date', '$return_date', '$preferred_flight', $no_of_seats,'$ass_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time', $status, '$booking_datetime', '$usage_type','$assessment_city','$auth_id', '$billing_entity', '$booking_email', '$tr_no', '$zone_name','$trip_type','$flight_type','$event_id','$is_personal_booking')";



        if (!mysqli_query($this->db, $query)) {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

        }



        $booking_id = mysqli_insert_id($this->db);
        
        if($user_type == 'Taxivaxi'){
            $query = "UPDATE flight_bookings set
	           created_by = '$auth_id',created_type ='Cotrav',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        }else{
            $query = "UPDATE flight_bookings set
	           created_by = '$spoc_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        }
        mysqli_query($this->db, $query);
        

        $reference_no = "TV" . "FLY" . str_pad($booking_id, 4, "0", STR_PAD_LEFT);

        try {

            $query = "UPDATE flight_bookings set reference_no = '$reference_no' where id = '$booking_id'";

            mysqli_query($this->db, $query);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }



        if ($user_type != 'Taxivaxi') {



            for ($i = 0; $i < $no_of_seats; $i++) {

                $eid = $a_id[$i];
                $assessment_center_id = $assessment_center_ids[$i];
                $q = "INSERT into people_flight_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$eid','$assessment_center_id')";

                mysqli_query($this->db, $q);

            }



            //Update contact numbers

            for ($i = 0; $i < $no_of_seats; $i++) {

                $eid = $a_id[$i];

                $eid = $a_id[$i];

                $econtact = $a_contact[$i];

                $q = "UPDATE people set people_contact = '$econtact' where id = '$eid'";
                if($userType != 'spoc') {
                mysqli_query($this->db, $q);
                }
            }

        } else {

            for ($i = 0; $i < $no_of_seats; $i++) {

                $eid = $a_id[$i];

                $econtact = $a_contact[$i];

                $ename = $a_name[$i];

                $eemail = $a_email[$i];

                $assessment_center_id = $assessment_center_ids[$i];

                $has_dummy_email = 0;



                if ($a_id_new[$i] != '') {

                    $ecid = $a_id_new[$i];

                } elseif ($a_id_old[$i] != '') {

                    $ecid = $a_id_old[$i];

                } else {

                    $ecid = time() + $i;

                }



                if (!$eemail) {

                    $eemail = "a" . $ecid . "@cotrav.co";

                    $has_dummy_email = 1;

                }



                if ($a_id[$i]) {

                    $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename' where id = '$eid'";
                    if($userType != 'spoc') {
                    mysqli_query($this->db, $q);
                    }

                    $emp_id = $a_id[$i];

                    $q = "INSERT into people_flight_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id','$assessment_center_id')";

                } else {

                    $emp_id = 0;

                    $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                    if (mysqli_num_rows($sqlp) > 0) {

                        $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

                        $emp_id = $rltp['id'];

                    } else {

                        mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");

                        $emp_id = mysqli_insert_id($this->db);

                    }

                    $q = "INSERT into people_flight_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id','$assessment_center_id')";

                }

                mysqli_query($this->db, $q);

                $eid = null;

            }

        }



        $sql = mysqli_query($this->db, "select b.*, u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from flight_bookings `b`

				INNER join users `u` on b.user_id = u.id

				INNER join `groups` `g` on b.group_id = g.id

				INNER join group_authenticater `ga` on ga.id = g.authenticater_id

				INNER join subgroups `sg` on b.subgroup_id = sg.id

				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                INNER join admins `a` on b.admin_id = a.id

                INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				where b.id = '$booking_id'");



        $oes = array();

        $booking_details = array();

        $passenger_name_contact_no = '';

    

        if (mysqli_num_rows($sql) > 0) 

        {

            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $oes = array();

            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) 

            {

                $passenger_name_contact_no .= $rlt2['people_name'] . " (".$rlt2['people_contact'].")<br>";

                $oes[] = $rlt2;

            }

        } 

        else {

            $response = array('success' => "0", 'error' => "Booking Not Added");

            $this->response($this->json($response), 200);

        }



        $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");



        mysqli_query($this->db, "UPDATE flight_bookings SET passenger_details = '$passenger_name_contact_no' where id = '$booking_id'");



        $booking_details['booking_id'] = $booking_details['reference_no'];

        $ref_no = $booking_details['reference_no'];

        $sms_sender_id = $booking_details['sms_sender_id'];
        
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        
        $is_sms_sent = $booking_details['is_sms_sent'];

        if($booking_details['assessment_code'] =='' || $booking_details['assessment_code'] ==NULL)
            $assessment_code='NA';
        else
            $assessment_code=$booking_details['assessment_code'];
                
        if($booking_details['billing_entity'])
			$billing_entity= $booking_details['billing_entity'];
		else
			$billing_entity= 'NA';
					
		if($booking_details['reason_of_booking'])
			$reason_of_booking= $booking_details['reason_of_booking'];
		else
			$reason_of_booking= 'NA';
			
	    if($booking_details['preferred_flight'])
			$preferred_flight= $booking_details['preferred_flight'];
		else
			$preferred_flight= 'NA';

		$service_refno='Flight|'.$reference_no."|".$subgroup_id."|".$group_id;

        
        $ssms_nodes = array();

        $sms_nodes = array();

            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Flight');
            $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Flight',$sms_sender_id,$has_auth_level,'flight@cotrav.co','Add-Booking');
            $to=$emailSendDetails['to'];
            $cc_addresses = $emailSendDetails['cc_email'];

        if ($has_auth_level == '1') {
            if ($send_email == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    //Communication to Approver
                    $mail_body = flightBookingCreatedToApprover($booking_details, $oes);
                     $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Need Approval ", $mail_body,"",'flight@cotrav.co',$cc_addresses,"","");
                      if($is_whatsapp_sent){
                            $dynamicInteractiveData2 = [$booking_details['approver2_name'],$reference_no,$assessment_code,$billing_entity,$reason_of_booking,$booking_details['from_city'],$booking_details['to_city'],$booking_details['departure_date'],$booking_details['flight_type'],$booking_details['seat_type'],$preferred_flight,$booking_details['no_of_seats']];
                           sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader($booking_details['approver2_contact'],'flight_approval_request_new', $dynamicInteractiveData2,$service_refno);
                          
                                if($booking_details['approver2_contact'] != $booking_details['approver1_contact']){
                                    $dynamicInteractiveData1 = [$booking_details['approver1_name'],$reference_no,$assessment_code,$billing_entity,$reason_of_booking,$booking_details['from_city'],$booking_details['to_city'],$booking_details['departure_date'],$booking_details['flight_type'],$booking_details['seat_type'],$preferred_flight,$booking_details['no_of_seats']];
                                    sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader($booking_details['approver1_contact'],'flight_approval_request_new', $dynamicInteractiveData1,$service_refno);
                                }
                        }
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingCreatedToApprover($booking_details,'Approver 2', $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                }
            }
        }else{
    
                if (!in_array($user_type, ['Employee','employee', 'Employee (online)'])) {
                    if ($send_email == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingCreatedToSPOC($booking_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$to, "$ref_no | New Flight Booking ", $mail_body,"",'flight@cotrav.co',$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Flight Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                    }
                }else{
                    foreach ($oes as $oe) {
                        if ($send_email == '1') {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = flightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | New Flight Booking ", $mail_body,"",'flight@cotrav.co',$cc_addresses,"","");

                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctflightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Flight Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                            }
                        }
                    }
                }

                foreach ($oes as $oe) {
                        if ($sms_sender_id == 'TXIVXI'){
                            if ($has_auth_level == '1') {

                                $m = "Dear " . $oe['people_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

                            } else {

                                $m = "Dear " . $oe['people_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

                            }

                            $data['msg'] = $m;

                            $data['contact_no'] = $oe['people_contact'];

                            $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                            

                        }

                    }
        }

        if ($sms_sender_id == 'TXIVXI'){

            //sms to spoc

            if ($has_auth_level == '1') {

                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

            } else {

                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

            }



            $data['contact_no'] = $booking_details['user_contact'];

            $data['msg'] = $m;

            $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

        }

        if ($has_auth_level == '1') {

            if ($send_sms == '1') {

                if ($sms_sender_id == 'COTRAV'){



                    $template_name = "booking_to_be_approved"; 

                    $placeholders = [

                        'name' => $booking_details['approver2_name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];



                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['approver2_contact'],

                        'placeholders' => $placeholders

                    ];

                    $template_name = "booking_to_be_approved"; 

                    $placeholders = [

                        'name' => $booking_details['approver1_name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];



                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['approver1_contact'],

                        'placeholders' => $placeholders

                    ];

                    

                    $approver1 = $booking_details['approver1_name'];

                    $approver2 = $booking_details['approver2_name'];

                    $approver1contact = $booking_details['approver1_contact'];

                    $approver2contact = $booking_details['approver2_contact'];

                    

                    $refno = $booking_details['reference_no'];

                    $email_content_details = $this->getEmailContentData($admin_id,'Flight');
                    
                    $regards = $email_content_details['regards'];

                    
                    
                    if($is_whatsapp_sent){
                        
                        // $dynamicData2 = [$approver1,$refno,'Flight'];
                        
                        $dynamicData2 = [$approver1,$refno,'Flight',$regards];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData2);
    
                            
                        if($approver1contact != $approver2contact){
                            // $dynamicData1 = [$approver2,$refno,'Flight'];
                                                    
                            $dynamicData1 = [$approver2,$refno,'Flight',$regards];
                                
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData1);
                        }
                        
                        
                    }
                    
                    

                }

            }

        }

        if ($has_auth_level != '1') {

            if ($send_sms == '1') {
    
                if ($sms_sender_id == 'TXIVXI'){
    
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $from_city . "<br>To: " . $to_city . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>TaxiVaxi";
    
                    // sendEmail(TAXIVAXI_FLIGHT_EMAILS, "$ref_no | New Flight Booking ", $mail_body, "flight@cotrav.co");
    
                }else if ($sms_sender_id == 'COTRAV'){
    
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $from_city . "<br>To: " . $to_city . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>Cotrav";
    
                    // sendCotravEmail(TAXIVAXI_FLIGHT_EMAILS, "$ref_no | New Flight Booking ", $mail_body,'flight@cotrav.co');
    
                }
    
                if($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $dynamicData = ['flight',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                       

                    }

                    

                }
    
            }
        }

        //Send SMS
        if ($send_sms == '1' && $is_sms_sent) {

            sendMultipleRequestCurl($ssms_nodes);

            newsmstemplatefunction($sms_nodes,$sms_sender_id);

        }

        $result = array('access_token' => $token_id, 'Message' => "Booking ID $ref_no Added Successfully");

        $success = array('success' => "1", "error" => "", "response" => $result);

        $this->response($this->json($success), 200);
        }catch(Exception $e){

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    public function createFlightBookingInvoice() {

        $headers = apache_request_headers();

        $access_token = isset($headers['Authentication-Token']) ? str_replace('Bearer ', '', $headers['Authentication-Token']) : null;

        $valid_access_token = '262ed951d856b4baa3698807aca0674f';


        if ($access_token !== $valid_access_token) {

            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');

            $this->response($this->json($response), 401);

            return;

        }

        try{

            $input = json_decode(file_get_contents('php://input'), true);



            if (json_last_error() !== JSON_ERROR_NONE) {

                $response = array('success' => "0", 'error' => 'Invalid JSON format.');

                $this->response($this->json($response), 400); 

                return;

            }

        

            $required_fields = ['client_id','booking_details','price_details','flight_details'];

            foreach ($required_fields as $field) {

                if (!isset($input[$field])) {

                    $response = array('success' => "0", 'error' => "Missing field: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $booking_fields = ['booking_id','flight_type', 'origin', 'destination', 'class', 'departure_date','return_date','no_of_passengers','project_code','booking_datetime','trip_type','vendor_ticket','cost_center_code','billing_entity','pnr_number','approval_time','supplier_code'];

            foreach ($booking_fields as $field) {

                if (!isset($input['booking_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $group_id = 245;

            $subgroup_id = 302;

            $approver_id = 0;

            $spoc_id = 534;

            $booking_id = isset($input['booking_details']['booking_id']) ? $input['booking_details']['booking_id'] : '';

            $flight_type = isset($input['booking_details']['flight_type']) ? $input['booking_details']['flight_type'] : '';

            $from_city = isset($input['booking_details']['origin']) ? $input['booking_details']['origin'] : '';

            $to_city = isset($input['booking_details']['destination']) ? $input['booking_details']['destination'] : '';

            $seat_type = isset($input['booking_details']['class']) ? $input['booking_details']['class'] : '';

            $departure_date = isset($input['booking_details']['departure_date']) ? $input['booking_details']['departure_date'] : '';

            $return_date = isset($input['booking_details']['return_date']) ? $input['booking_details']['return_date'] : '';

            $no_of_seats = count($input['flight_details']['details'][0]['passenger_details']);

            $project_code = isset($input['booking_details']['project_code']) ? $input['booking_details']['project_code'] : '';

            $reason_booking = isset($input['booking_details']['reason_booking']) ? $input['booking_details']['reason_booking'] : '';

            $spoc_comment = isset($input['booking_details']['comment']) ? $input['booking_details']['comment'] : '';

            $status_approver = 1;

            $status_auth_taxivaxi=3;

            $auth_accept_time = isset($input['booking_details']['approval_time']) ? $input['booking_details']['approval_time'] : '';

            $status = 'Assigned';

            $booking_datetime = isset($input['booking_details']['booking_datetime']) ? $input['booking_details']['booking_datetime'] : '';

            $usage_type = 'Flight';

            $auth_id = 8;

            $booking_email = isset($input['booking_details']['booking_email']) ? $input['booking_details']['booking_email'] : '';

            $zone_name =isset($input['booking_details']['zone_name']) ? $input['booking_details']['zone_name'] : '';

            

            $trip_type = isset($input['booking_details']['trip_type']) ? $input['booking_details']['trip_type'] : '';

            if($trip_type == 'ROUNDTRIP')

            $trip_type='Round Trip';

            if($trip_type == 'ONEWAY')

            $trip_type='One Way';

            

            $vendor_ticket = isset($input['booking_details']['vendor_ticket']) ? $input['booking_details']['vendor_ticket'] : '';

            $cost_center_code = isset($input['booking_details']['cost_center_code']) ? $input['booking_details']['cost_center_code'] : '';

            $billing_entity = isset($input['booking_details']['billing_entity']) ? $input['booking_details']['billing_entity'] : '';

            $portal_used = isset($input['booking_details']['supplier_code']) ? $input['booking_details']['supplier_code'] : '';

            $pnr_number = isset($input['booking_details']['pnr_number']) ? $input['booking_details']['pnr_number'] : '';

            $vendor_bill_no = isset($input['booking_details']['vendor_bill_no']) ? $input['booking_details']['vendor_bill_no'] : '';

            

            // Validate 'price_details' section

            $price_fields = ['seat_charges', 'meal_charges', 'extra_baggage_charges', 'fast_forward_charges', 'vip_service_charges', 'gst', 'tax_and_fees', 'mark_up_price','service_fees','tax_on_service_fees','airfare_charge','baggage_charges'];

            foreach ($price_fields as $field) {

                if (!isset($input['price_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in price_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            //Price Details

            $client_ticket_price = isset($input['price_details']['client_ticket_price']) ? $input['price_details']['client_ticket_price'] : 0;

            $mmt_fare = 0;

            $seat_charges = isset($input['price_details']['seat_charges']) ? $input['price_details']['seat_charges'] : '';

            $meal_charges = isset($input['price_details']['meal_charges']) ? $input['price_details']['meal_charges'] : '';

            $extra_baggage_charges = isset($input['price_details']['extra_baggage_charges']) ? $input['price_details']['extra_baggage_charges'] : '';

            $fast_forward_charges = isset($input['price_details']['fast_forward_charges']) ? $input['price_details']['fast_forward_charges'] : '';

            $vip_service_charges = isset($input['price_details']['vip_service_charges']) ? $input['price_details']['vip_service_charges'] : '';

            $gst = isset($input['price_details']['gst']) ? $input['price_details']['gst'] : '';

            $tax_and_fees = isset($input['price_details']['tax_and_fees']) ? $input['price_details']['tax_and_fees'] : '';

            $mark_up_price = isset($input['price_details']['mark_up_price']) ? $input['price_details']['mark_up_price'] : '';

            $service_fees = isset($input['price_details']['service_fees']) ? $input['price_details']['service_fees'] : '';

            $tax_percentage_on_service_fees = isset($input['price_details']['tax_percentage_on_service_fees']) ? $input['price_details']['tax_percentage_on_service_fees'] : 0;

            $tax_on_service_fees = isset($input['price_details']['tax_on_service_fees']) ? $input['price_details']['tax_on_service_fees'] : '';

            $date_change_charges = isset($input['price_details']['date_change_charges']) ? $input['price_details']['date_change_charges'] : 0;

            $total_ex_tax_fees = isset($input['price_details']['airfare_charge']) ? $input['price_details']['airfare_charge'] : '';

            $baggage_policy = isset($input['price_details']['baggage_charges']) ? $input['price_details']['baggage_charges'] : '';

            



            if (!isset($input['flight_details']['no_of_stops'])) {

                $response = array('success' => "0", 'error' => "Missing field in flight_details: no_of_stops.");

                $this->response($this->json($response), 400);

                return;

            }



            if (!isset($input['flight_details']['no_of_stops_return'])) {

                $response = array('success' => "0", 'error' => "Missing field in flight_details: no_of_stops_return.");

                $this->response($this->json($response), 400);

                return;

            }



            $no_of_stops = count($input['flight_details']['details'])-1;

            $no_of_stops_return = isset($input['flight_details']['no_of_stops_return']) ? $input['flight_details']['no_of_stops_return'] : 0;

            $total_passengers = isset($input['booking_details']['no_of_passengers']) ? $input['booking_details']['no_of_passengers'] : 0;



            $external_corporate_id=$input['client_id'];

            $query_p = "SELECT id FROM admins WHERE external_corporate_id = '$external_corporate_id'";

            $sql = mysqli_query($this->db,$query_p);

            $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $admin_id = $details['id'];



            $departure_datetime_taxivaxi =  $input['flight_details']['details'][0]['departure_datetime'];

            $departure_point_taxivaxi = $input['flight_details']['details'][0]['origin_code'];

            $flight_number = $input['flight_details']['details'][0]['flight_no'];

            $flight_name = $input['flight_details']['details'][0]['airline'];

            

            //Add Flight booking

            $insert_query = "INSERT into flight_bookings(external_booking_id,admin_id, group_id, subgroup_id,approver_id,user_id, from_city, to_city, seat_type, departure_date, return_date,no_of_seats,assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,taxivaxi_user_id, billing_entity, booking_email, tr_no, zone_name, trip_type,flight_type,pnr_number,portal_used,no_of_stops,is_assign,no_of_stops_return,client_fare,mmt_fare,status_auth_taxivaxi,departure_datetime_taxivaxi,departure_point_taxivaxi,flight_number,flight_name) VALUES ('$booking_id','$admin_id', '$group_id', '$subgroup_id','$approver_id','$spoc_id', '$from_city', '$to_city', '$seat_type','$departure_date','$return_date', $no_of_seats,'$project_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time','$status', '$booking_datetime', '$usage_type','$auth_id', '$billing_entity', '$booking_email', '$project_code','$zone_name','$trip_type','$flight_type','$pnr_number','$portal_used','$no_of_stops',1,'$no_of_stops_return','$client_ticket_price','$mmt_fare','$status_auth_taxivaxi','$departure_datetime_taxivaxi','$departure_point_taxivaxi','$flight_number','$flight_name')";



            mysqli_query($this->db, $insert_query);

            if(mysqli_error($this->db)){

                $this->handleErrorResponse("Invoice details not added");

            }

                    

            $insert_id = mysqli_insert_id($this->db);

            $reference_no = "TV" . "FLY" . str_pad($insert_id, 4, "0", STR_PAD_LEFT);



            $query = "UPDATE flight_bookings set reference_no = '$reference_no' where id = '$insert_id'";

            mysqli_query($this->db, $query);



            $flights = array();

            $return_flights = array();



            //Onward and return flight and also passengers

            foreach ($input['flight_details']['details'] as $i => $flight) {

                $this->validateSection($flight, '', ['flight_no', 'airline', 'cabin_baggage', 'checkin_baggage', 'origin_code', 'destination_code', 'departure_datetime', 'arrival_datetime', 'pnr', 'is_return']);

                $flight_no = isset($flight['flight_no']) ? $flight['flight_no'] : '';

                $airline = isset($flight['airline']) ? $flight['airline'] : '';

                $cabin_baggage = isset($flight['cabin_baggage']) ? $flight['cabin_baggage'] : '';

                $checkin_baggage = isset($flight['checkin_baggage']) ? $flight['checkin_baggage'] : '';

                $origin_code = isset($flight['origin_code']) ? $flight['origin_code'] : '';

                $destination_code = isset($flight['destination_code']) ? $flight['destination_code'] : '';

                $departure_time = isset($flight['departure_datetime']) ? $flight['departure_datetime'] : '';

                $arrival_time = isset($flight['arrival_datetime']) ? $flight['arrival_datetime'] : '';

                $pnr = isset($flight['pnr']) ? $flight['pnr'] : '';

                $is_return = isset($flight['is_return']) ? $flight['is_return'] : '';

                

                if($is_return == '1'){

                    $return_flights[$i]['from_city'] = $origin_code;

                    $return_flights[$i]['to_city'] = $destination_code;

                    $return_flights[$i]['departure_datetime'] = $departure_time;

                    $return_flights[$i]['arrival_datetime'] = $arrival_time;

                    $return_flights[$i]['flight_name'] = $airline;

                    $return_flights[$i]['checked_bg'] = $checkin_baggage;

                    $return_flights[$i]['cabin_bg'] = $cabin_baggage;

                    $return_flights[$i]['flight_no'] = $flight_no;

                    $return_flights[$i]['pnr_no'] = $pnr;

                    $return_flights[$i]['gst_k3'] = $this->_request['gst_k3'];

                    $return_flights[$i]['total'] = $this->_request['total'];

                    $return_flights[$i]['seat_type'] = $seat_type;

                }else{

                    $flights[$i]['from_city'] = $origin_code;

                    $flights[$i]['to_city'] = $destination_code;

                    $flights[$i]['departure_datetime'] = $departure_time;

                    $flights[$i]['arrival_datetime'] = $arrival_time;

                    $flights[$i]['flight_name'] = $airline;

                    $flights[$i]['checked_bg'] = $checkin_baggage;

                    $flights[$i]['cabin_bg'] = $cabin_baggage;

                    $flights[$i]['flight_no'] = $flight_no;

                    $flights[$i]['pnr_no'] = $pnr;

                    $flights[$i]['gst_k3'] = $this->_request['gst_k3'];

                    $flights[$i]['total'] = $this->_request['total'];

                    $flights[$i]['seat_type'] = $seat_type;

                }

                



                $flights_query = "INSERT into flight_booking_flights(booking_id,flight_name,flight_no, pnr_no, from_city,to_city,departure_datetime, arrival_datetime, is_return, seat_type, cabin_luggage, checked_in_luggage) VALUES ('$insert_id','$airline','$flight_no', '$pnr', '$origin_code','$destination_code','$departure_time', '$arrival_time', '$is_return', '$seat_type','$cabin_baggage','$checkin_baggage')";



                mysqli_query($this->db, $flights_query);

                $flights_id = mysqli_insert_id($this->db);



                foreach ($flight['passenger_details'] as $j => $passenger) {

                    $this->validateSection($passenger, '', ['emp_id','seat_no','ticket_no','addons']);

                   

                    $query_p = "SELECT people_cid FROM people WHERE external_people_id = '".TV.$passenger['emp_id']."'";

                    $sql = mysqli_query($this->db,$query_p);

                    $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $emp_id = $details['people_cid'];



                    $seat_no = isset($passenger['seat_no']) ? $passenger['seat_no'] : '';

                    $ticket_no = isset($passenger['ticket_no']) ? $passenger['ticket_no'] : '';

                    $addons = isset($passenger['addons']) ? $passenger['addons'] : '';

                   

                    $query_p = "SELECT id FROM people WHERE people_cid = '$emp_id'";

                    $sql = mysqli_query($this->db,$query_p);

                    

                    $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $people_id = $details['id'];



                    if($is_return == '1'){

                        $return_flights[$i]['people'][$j]['people_id'] = $people_id;

                        $return_flights[$i]['people'][$j]['ticket_no'] = $ticket_no;

                        $return_flights[$i]['people'][$j]['meal_include'] = $addons;

                    }else{

                        $flights[$i]['people'][$j]['people_id'] = $people_id;

                        $flights[$i]['people'][$j]['ticket_no'] = $ticket_no;

                        $flights[$i]['people'][$j]['meal_include'] = $addons;

                    }

                    

                    $checke_id = "SELECT id FROM people_flight_bookings WHERE booking_id = '$insert_id' AND people_id = '$people_id'";

                    $sql_id = mysqli_query($this->db,$checke_id);



                    if (!mysqli_num_rows($sql_id) > 0) {

                        $q = "INSERT into people_flight_bookings (booking_id, people_id) VALUES ('$insert_id', '$people_id')";

                        mysqli_query($this->db, $q);

                    }

                    

                    $flights_query = "INSERT into flight_passenger_details (flight_booking_flight_id,seat_no,ticket_no, people_id, meal_include) VALUES ('$flights_id','$seat_no','$ticket_no', '$people_id', '$addons')";

                    mysqli_query($this->db, $flights_query);

                }

            }

          

            $passenger_name_contact_no_new = '';

            $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_flight_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$insert_id'");

         

            if(mysqli_num_rows($sql) > 0)

            {

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

                {

                    $passenger_name_contact_no_new .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";

                }

                $passenger_name_contact_no_new = rtrim($passenger_name_contact_no_new,"<br>");



                mysqli_query($this->db, "UPDATE flight_bookings set passenger_details = '$passenger_name_contact_no_new' where id = '$insert_id'");



            }



          

            mysqli_query($this->db, "INSERT INTO flight_charges_paid_by_taxivaxi (booking_id, date_change_charges, meal_charges, seat_charges, extra_baggage_charges, fast_forward_charges, vip_service_charges) VALUES ('$insert_id', '$date_change_charges', '$meal_charges', '$seat_charges', '$extra_baggage_charges', '$fast_forward_charges', '$vip_service_charges')");



            $sql = mysqli_query($this->db, "SELECT * from flight_charges_paid_by_taxivaxi where flight_charges_paid_by_taxivaxi.booking_id = '$insert_id' ORDER BY booking_id DESC LIMIT 1");

                while ($rltt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $paid_by_taxivaxi_charges[] = $rltt;

                }



            // get all booking data 

            $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.flight_mgmt_fee,a.flight_mgmt_fee_international,

            a.flight_mgmt_fee_business, a.flight_mgmt_fee_web_checkin, a.billing_state_id, a.notification_to_passengers,

            u.user_name, u.email `user_email`, u.user_contact,u.user_cid,

            p.people_name,p.people_contact,p.people_email,p.has_dummy_email, ssi.sender_id `sms_sender_id`

            from flight_bookings `b`

            left join users `u` on b.user_id = u.id

            left join people_flight_bookings `pb` on pb.booking_id = b.id

            left join people `p` on pb.people_id = p.id

            left join admins `a` on b.admin_id = a.id

            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

            where  b.id = '$insert_id' LIMIT 1");

            $resultb = $resultb;

            $booking_details = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

            $sms_sender_id = $booking_details['sms_sender_id'];

            $flight_mgmt_fee = $booking_details['flight_mgmt_fee'];



            $sqlp = mysqli_query($this->db, "SELECT p.* FROM people p INNER JOIN people_flight_bookings pb ON p.id = pb.people_id WHERE pb.booking_id = '$insert_id'");

            while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {

                $people[] = $rltp;

            }



            $booking_details['People'] = $people;

            $booking_details['total_ex_tax_fees'] = $total_ex_tax_fees;

            $booking_details['tax_and_fees'] = $tax_and_fees;

            $booking_details['gst_k3'] = $gst;

            $booking_details['pnr_number'] = $pnr_number;



            $total = $total_ex_tax_fees + $tax_and_fees + $gst + $date_change_charges + $seat_charges + $meal_charges + $extra_baggage_charges + $fast_forward_charges + $vip_service_charges;



            $flight_mgmt_fee = $resultb['flight_mgmt_fee'];

            if ($flight_type == 'Domestic') {

                $flight_mgmt_fee = $resultb['flight_mgmt_fee'];

            } else {

                $flight_mgmt_fee = $resultb['flight_mgmt_fee_international']; //Percentage

                if ($admin_id == 1) {

                    $flight_mgmt_fee = (($total / $no_of_seats) * $flight_mgmt_fee) / 100;

                }



            }



            if ($flight_mgmt_fee < $resultb['flight_mgmt_fee']) {

                $flight_mgmt_fee = $resultb['flight_mgmt_fee'];

            }



            if ($seat_type == 'Business') {

                $flight_mgmt_fee = $resultb['flight_mgmt_fee_business'];

            }



            if ($resultb['usage_type'] == 'Web Checkin') {

                $flight_mgmt_fee = $resultb['flight_mgmt_fee_web_checkin'];

            }



            if ($trip_type == 'Round Trip')

            //If Round Trip

            {

                $flight_mgmt_fee = $flight_mgmt_fee * 2;

            }



            $flight_mgmt_fee = round($flight_mgmt_fee * $no_of_seats, 2);



            $taxivaxi_tax_rate = 18;



            $mgmt_fee_igst_rate = 18; //floatval($this->_request['mgmt_fee_igst_rate']);

            $mgmt_fee_cgst_rate = 9; //floatval($this->_request['mgmt_fee_cgst_rate']);

            $mgmt_fee_sgst_rate = 9; //floatval($this->_request['mgmt_fee_sgst_rate']);

            $mgmt_fee_igst = ($taxivaxi_charge * $mgmt_fee_igst_rate) / 100; //floatval($this->_request['mgmt_fee_igst']);

            $mgmt_fee_cgst = ($taxivaxi_charge * $mgmt_fee_cgst_rate) / 100; //floatval($this->_request['mgmt_fee_cgst']);

            $mgmt_fee_sgst = ($taxivaxi_charge * $mgmt_fee_sgst_rate) / 100; //floatval($this->_request['mgmt_fee_sgst']);



            $billing_state_id = $booking_details['billing_state_id'];

            if ($billing_state_id != 35) {

                // If not Delhi

                $mgmt_fee_cgst_rate = 0;

                $mgmt_fee_sgst_rate = 0;

                $mgmt_fee_igst = ($flight_mgmt_fee * $mgmt_fee_igst_rate) / 100;

                $taxivaxi_tax_charge = $mgmt_fee_igst;

            } else {

                $mgmt_fee_igst_rate = 0;

                $mgmt_fee_cgst = ($flight_mgmt_fee * $mgmt_fee_cgst_rate) / 100;

                $mgmt_fee_sgst = ($flight_mgmt_fee * $mgmt_fee_sgst_rate) / 100;

                $taxivaxi_tax_charge = $mgmt_fee_cgst + $mgmt_fee_sgst;

            }



            

            $sub_total = $total + $flight_mgmt_fee + $taxivaxi_tax_charge;

            $booking_details['total'] = $total;

            $booking_details['mgmt_fee_cgst_rate'] = $mgmt_fee_cgst_rate;

            $booking_details['mgmt_fee_sgst_rate'] = $mgmt_fee_sgst_rate;

            $booking_details['mgmt_fee_igst_rate'] = $mgmt_fee_igst_rate;

            $booking_details['mgmt_fee_cgst'] = $mgmt_fee_cgst;

            $booking_details['mgmt_fee_sgst'] = $mgmt_fee_sgst;

            $booking_details['mgmt_fee_igst'] = $mgmt_fee_igst;

            $booking_details['taxivaxi_charge'] = $flight_mgmt_fee;

            $booking_details['sub_total'] = $sub_total;

            $booking_details['baggage_policy'] = $baggage_policy;

            $booking_details['is_pricing_display'] = 0;



            // tikcet and voucher

            $ticket_html = '';

            $voucher_html = '';



            $rlta = mysqli_query($this->db, "SELECT * from airlines where airline_short_name = '$airline' and flightType='$flight_type' LIMIT 1");

            while ($rlta = mysqli_fetch_array($rlta, MYSQLI_ASSOC)) {

                $airlineDetails[] = $rlta;

            }

            

            $booking_details['paid_by_taxivaxi_charges'] = $paid_by_taxivaxi_charges;

            if ($sms_sender_id == 'TLPARO') {

                $ticket_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);

            } else if ($sms_sender_id == 'TXIVXI'){

                $ticket_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);

               

            } else if ($sms_sender_id == 'COTRAV'){

                $ticket_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);

            }



            if ($sms_sender_id == 'TLPARO') {

                $voucher_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);

            } else if ($sms_sender_id == 'TXIVXI'){

                $voucher_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);

            } else if ($sms_sender_id == 'COTRAV'){

                $voucher_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);

            }



            

            $file_path = $this->createPDF($booking_details, $ticket_html, 0, 0);

            



            $file_name = basename($file_path);

            $ticket = $this->get_image_url() . "flight_tickets/" . $file_name;



            $voucher_file_path = $this->createPDF($booking_details, $voucher_html, 0, 1);

            $voucher_file_name = basename($voucher_file_path);

            $voucher = $this->get_image_url() . "flight_tickets/" . $voucher_file_name;



            // $paid_by_taxivaxi = $client_ticket_price - $mark_up_price;

            $paid_by_taxivaxi = $mark_up_price;

            //Invoice created

            mysqli_query($this->db, "INSERT INTO flight_invoice (booking_id,ticket,voucher,vendor_ticket,total,taxivaxi_charge,taxivaxi_tax_rate,mgmt_fee_igst_rate,mgmt_fee_cgst_rate,mgmt_fee_sgst_rate,mgmt_fee_igst,mgmt_fee_cgst,mgmt_fee_sgst,taxivaxi_tax_charge,sub_total,created_by,paid_by_taxivaxi, tax_and_fees, total_ex_tax_fees, gst_k3) VALUES 

            ('$insert_id','$ticket', '$voucher', '$vendor_ticket','$total','$flight_mgmt_fee','$taxivaxi_tax_rate','$mgmt_fee_igst_rate','$mgmt_fee_cgst_rate','$mgmt_fee_sgst_rate','$mgmt_fee_igst','$mgmt_fee_cgst','$mgmt_fee_sgst','$taxivaxi_tax_charge','$sub_total','$auth_id','$paid_by_taxivaxi','$tax_and_fees','$total_ex_tax_fees','$gst')");



            $invoice_id = mysqli_insert_id($this->db);



            mysqli_query($this->db, "UPDATE flight_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Invoice Created' where id = '$insert_id'");



            mysqli_query($this->db, "INSERT INTO flight_invoice_log (booking_id,ticket_price,paid_by_taxivaxi,created_by) VALUES ('$insert_id','$total','$paid_by_taxivaxi','$auth_id')");



            $success = ['success' => "1", "error" => "","response" => "Booking ID '$booking_id' Generated Successfully"];

            $this->response($this->json($success), 200);



        }catch(Exception $e){

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    public function createHotelBookingInvoice() {

        $headers = apache_request_headers();

        $access_token = isset($headers['Authentication-Token']) ? str_replace('Bearer ', '', $headers['Authentication-Token']) : null;



        $valid_access_token = '262ed951d856b4baa3698807aca0674f';



        if ($access_token !== $valid_access_token) {

            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');

            $this->response($this->json($response), 401);

            return;

        }

        try{

            $input = json_decode(file_get_contents('php://input'), true);



            if (json_last_error() !== JSON_ERROR_NONE) {

                $response = array('success' => "0", 'error' => 'Invalid JSON format.');

                $this->response($this->json($response), 400); 

                return;

            }

        

            $required_fields = ['company','booking_details','price_details'];

            foreach ($required_fields as $field) {

                if (!isset($input[$field])) {

                    $response = array('success' => "0", 'error' => "Missing field: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $company_fields = ['company_name', 'company_code', 'contact_person_email', 'contact_person_contact_no', 'contact_person_name'];

            foreach ($company_fields as $field) {

                if (!isset($input['company'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in company: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }

            $booking_fields = ['booking_id','from_city','project_code','cost_center_code','check_in_date', 'check_out_date', 'billing_entity', 'room_occupancy', 'seller_voucher','voucher_number'];

            foreach ($booking_fields as $field) {

                if (!isset($input['booking_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }

            $booking_fields1 = ['assigned_hotel', 'assigned_room_type','assigned_hotel_address','hotel_contact','hotel_email','is_ac_room', 'is_prepaid_booking','assigned_hotel_city'];

            foreach ($booking_fields1 as $field) {

                if (!isset($input['booking_details']['hotel_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $booking_fields2 = ['is_vendor_registered','vendor_gst_id', 'vendor_bill_no','vendor_bill_date','sac_code'];

            foreach ($booking_fields2 as $field) {

                if (!isset($input['booking_details']['vendor_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $price_fields = [ 'room_price', 'vendor_room_nights', 'mark_up_price'];

            foreach ($price_fields as $field) {

                if (!isset($input['price_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in price_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }





            $com_name = isset($input['company']['company_name']) ? $input['company']['company_name'] : '';

            $com_code = isset($input['company']['company_code']) ? $input['company']['company_code'] : '';

            $com_person_code = isset($input['company']['contact_person_code']) ? $input['company']['contact_person_code'] : '';

            $com_person_email = isset($input['company']['contact_person_email']) ? $input['company']['contact_person_email'] : ''; 

            $com_person_contact = isset($input['company']['contact_person_contact_no']) ? $input['company']['contact_person_contact_no'] : '';

            $com_person_name = isset($input['company']['contact_person_name']) ? $input['company']['contact_person_name'] : '';



            $group_id = 245;

            $subgroup_id = 302;

            $approver_id = 0;

            $spoc_id = 534;

            $auth_id = 8;

            $vendor_invoice_comment =  isset($input['booking_details']['vendor_invoice_comment']) ? $input['booking_details']['vendor_invoice_comment'] : '';

            $taxivaxi_comment = isset($input['booking_details']['taxivaxi_comment']) ? $input['booking_details']['taxivaxi_comment'] : '';

            $is_offline = isset($input['booking_details']['is_offline']) ? $input['booking_details']['is_offline'] : '';

            $booking_email = isset($input['booking_details']['booking_email']) ? $input['booking_details']['booking_email'] : '';

            $zone_name = isset($input['booking_details']['zone_name']) ? $input['booking_details']['zone_name'] : '';

            $booking_id = isset($input['booking_details']['booking_id']) ? $input['booking_details']['booking_id'] : '';

            $from_city = isset($input['booking_details']['from_city']) ? $input['booking_details']['from_city'] : '';

            $city = isset($input['booking_details']['assigned_hotel_city']) ? $input['booking_details']['assigned_hotel_city'] : '';

            $no_of_seats = isset($input['booking_details']['no_of_seats']) ? $input['booking_details']['no_of_seats'] : '';

            $booking_datetime = isset($input['booking_details']['booking_datetime']) ? $input['booking_details']['booking_datetime'] : '';

            $project_code = isset($input['booking_details']['project_code']) ? $input['booking_details']['project_code'] : '';

            $cost_center_code = isset($input['booking_details']['cost_center_code']) ? $input['booking_details']['cost_center_code'] : '';

            $check_in_date = isset($input['booking_details']['check_in_date']) ? $input['booking_details']['check_in_date'] : '';

            $check_out_date = isset($input['booking_details']['check_out_date']) ? $input['booking_details']['check_out_date'] : '';

            $billing_entity = isset($input['booking_details']['billing_entity']) ? $input['booking_details']['billing_entity'] : '';

            $room_occupancy = isset($input['booking_details']['room_occupancy']) ? $input['booking_details']['room_occupancy'] : '';

            $portal_used = 'Traversia';

            $seller_voucher = isset($input['booking_details']['seller_voucher']) ? $input['booking_details']['seller_voucher'] : '';

            $voucher_number = isset($input['booking_details']['voucher_number']) ? $input['booking_details']['voucher_number'] : '';

            $assigned_hotel = isset($input['booking_details']['hotel_details']['assigned_hotel']) ? $input['booking_details']['hotel_details']['assigned_hotel'] : '';

            $assigned_room_type = isset($input['booking_details']['hotel_details']['assigned_room_type']) ? $input['booking_details']['hotel_details']['assigned_room_type'] : '';

            $assigned_hotel_address = isset($input['booking_details']['hotel_details']['assigned_hotel_address']) ? $input['booking_details']['hotel_details']['assigned_hotel_address'] : '';

            $hotel_contact = isset($input['booking_details']['hotel_details']['hotel_contact']) ? $input['booking_details']['hotel_details']['hotel_contact'] : '';

            $nearby_location = isset($input['booking_details']['hotel_details']['hotel_contact']) ? $input['booking_details']['hotel_details']['hotel_contact'] : '';

            $hotel_email = isset($input['booking_details']['hotel_details']['hotel_email']) ? $input['booking_details']['hotel_details']['hotel_email'] : '';

            $breakfast = isset($input['booking_details']['hotel_details']['breakfast']) ? $input['booking_details']['hotel_details']['breakfast'] : '';

            $meal_plan = isset($input['booking_details']['hotel_details']['meal_plan']) ? $input['booking_details']['hotel_details']['meal_plan'] : '';

            $is_ac_room = isset($input['booking_details']['hotel_details']['is_ac_room']) ? $input['booking_details']['hotel_details']['is_ac_room'] : '';

            $extra_bed = isset($input['booking_details']['hotel_details']['extra_bed']) ? $input['booking_details']['hotel_details']['extra_bed'] : '';

            $is_prepaid_booking = isset($input['booking_details']['hotel_details']['is_prepaid_booking']) ? $input['booking_details']['hotel_details']['is_prepaid_booking'] : '';

            $is_vendor_registered = isset($input['booking_details']['vendor_details']['is_vendor_registered']) ? $input['booking_details']['vendor_details']['is_vendor_registered'] : '';

            $vendor_gst_id = isset($input['booking_details']['vendor_details']['vendor_gst_id']) ? $input['booking_details']['vendor_details']['vendor_gst_id'] : '';

            $vendor_bill_no = isset($input['booking_details']['vendor_details']['vendor_bill_no']) ? $input['booking_details']['vendor_details']['vendor_bill_no'] : '';

            $vendor_bill_date = isset($input['booking_details']['vendor_details']['assigned_hotel_address']) ? $input['booking_details']['vendor_details']['vendor_bill_date'] : '';

            $sac_code = isset($input['booking_details']['vendor_details']['sac_code']) ? $input['booking_details']['vendor_details']['sac_code'] : '';

            $agent_id = $voucher_number;

            $status = 'Assigned';

            $is_vendor_gst_applicable = isset($input['booking_details']['vendor_details']['is_vendor_gst_applicable']) ? $input['booking_details']['vendor_details']['is_vendor_gst_applicable'] : 0;



            //Price 

            $room_price = isset($input['price_details']['room_price']) ? $input['price_details']['room_price'] : 0;

            $vendor_room_nights = isset($input['price_details']['vendor_room_nights']) ? $input['price_details']['vendor_room_nights'] : 0;

            $mark_up_price = isset($input['price_details']['vendor_tax_paid_to']) ? $input['price_details']['vendor_tax_paid_to'] : 0;

            $vendor_taxable_amount = isset($input['price_details']['vendor_taxable_amount']) ? $input['price_details']['vendor_taxable_amount'] : 0;

            $vendor_non_taxable_amount = isset($input['price_details']['vendor_non_taxable_amount']) ? $input['price_details']['vendor_non_taxable_amount'] : 0;

            $vendor_tax_amount = isset($input['price_details']['vendor_tax_amount']) ? $input['price_details']['vendor_tax_amount'] : 0;

            $vendor_tax_category = isset($input['price_details']['vendor_tax_category']) ? $input['price_details']['vendor_tax_category'] : 0;

            $commission_earned = isset($input['price_details']['commission_earned']) ? $input['price_details']['commission_earned'] : 0;

            



            

            $query_p = "SELECT id FROM admins WHERE corporate_name = '$com_name' AND corporate_code = '$com_code' AND email = '$com_person_email' AND contact_no = '$com_person_contact' AND contact_name = '$com_person_name'";

            $sql = mysqli_query($this->db,$query_p);



            $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $admin_id = $details['id'];



            

            $city_p = "SELECT id FROM cities WHERE name = '$city'";

            $city_sql = mysqli_query($this->db,$city_p);



            $city_details = mysqli_fetch_array($city_sql, MYSQLI_ASSOC);

            $city_id = $city_details['id'];

            

            $hotel_p = "SELECT id FROM hotels WHERE city_id = '$city_id' AND hotel_name = '$assigned_hotel' AND hotel_email = '$hotel_email' AND hotel_contact = '$hotel_contact'";

            $hotel_sql = mysqli_query($this->db,$hotel_p);



            $hotel_details = mysqli_fetch_array($hotel_sql, MYSQLI_ASSOC);

            $hotel_id = $hotel_details['id'];



            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code, corporate_name FROM admins WHERE id='$admin_id'");

            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);

            $has_auth_level = $rlt_auth_check['has_auth_level'];

            $corporate_code = $rlt_auth_check['corporate_code'];

            $corporate_name = $rlt_auth_check['corporate_name'];

            



            $query = "INSERT into hotel_bookings (external_booking_id,room_type, room_type_2,from_city,city,city_id,booking_date,arrival_datetime, dep_datetime, arrival_details, days, tr_no, contact_1, daily_breakfast,user_id,admin_id,group_id, subgroup_id,  no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time, billing_entity, is_offline, taxivaxi_user_id, booking_email, zone_name) values ('$booking_id','$assigned_room_type','$room_type_2','$from_city', '$city', '$city_id','$check_in_date', '$check_out_date', '$arrival_details','$days', '$project_code', '$hotel_contact', '$breakfast', '$booking_datetime', '$spoc_id','$admin_id','$group_id', '$subgroup_id', '$no_of_seats','$nearby_location','$project_code','$room_occupancy','$extra_bed','Booking Requested','1','0','$booking_datetime', '$billing_entity','$is_offline', '$auth_id','$booking_email','$zone_name')";

            

            mysqli_query($this->db, $query);

            $insert_id = mysqli_insert_id($this->db);

            $reference_no = "TV" . $corporate_code . "HTL" . $insert_id;



            $query = mysqli_query($this->db, "UPDATE hotel_bookings set reference_no = '$reference_no',voucher_number = '$voucher_number',assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact',assigned_hotel_address = '$assigned_hotel_address', is_assign = 1,meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id' WHERE id = '$insert_id'");



            foreach ($input['passenger_details'] as $passenger) {

                $this->validateSection($passenger, '', ['name','emp_id','phone','traveler_type','gender','dob','email']);



                $name = isset($passenger['name']) ? $passenger['name'] : '';

                $emp_id = isset($passenger['emp_id']) ? $passenger['emp_id'] : '';

                $phone = isset($passenger['phone']) ? $passenger['phone'] : '';

                $traveler_type = isset($passenger['traveler_type']) ? $passenger['traveler_type'] : '';

                $gender = isset($passenger['gender']) ? $passenger['gender'] : '';

                $dob = isset($passenger['dob']) ? $passenger['dob'] : '';

                $email = isset($passenger['email']) ? $passenger['email'] : '';

                $addressdetails = isset($passenger['address']['addressdetails']) ? $passenger['address']['addressdetails'] : '';

                $street = isset($passenger['address']['street']) ? $passenger['address']['street'] : '';

                $person_city = isset($passenger['address']['city']) ? $passenger['address']['city'] : '';

                $state = isset($passenger['address']['state']) ? $passenger['address']['state'] : '';

                $postalcode = isset($passenger['address']['postalcode']) ? $passenger['address']['postalcode'] : '';

                $countrycode = isset($passenger['address']['countrycode']) ? $passenger['address']['countrycode'] : '';



                $query_p = "SELECT id FROM people WHERE people_cid = '$emp_id' AND people_email = '$email'";

                $sql = mysqli_query($this->db,$query_p);

                    

                $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $people_id = $details['id'];

                

                $q = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$insert_id', '$people_id')";

                mysqli_query($this->db, $q);



            }



            $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,

                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 

                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 

                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 

                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,

                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, 

                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 

                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 

                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`

                    from hotel_bookings `b`

                    left join hotel_invoice `i` on b.invoice_id = i.id

                    left join users `u` on b.user_id = u.id

                    left join people_hotel_bookings `pb` on pb.booking_id = b.id

                    left join people `p` on pb.people_id = p.id

                    left join room_types `rt` on b.assigned_room_type = rt.name

                    left join admins `a` on b.admin_id = a.id

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.id = '$insert_id' LIMIT 1");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);



                

                $booking_details = $resultb;

                $is_vendor_registered = $booking_details['is_vendor_registered'];

                $vendor_gst_id = $booking_details['vendor_gst_id'];

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];



                if ($admin_id != '1') {

                    $booking_details['room_type_name'] = $assigned_room_type;

                }

                if ($booking_details['is_ac_room'] == '0') {

                    $booking_details['is_ac_room'] = "No";

                } else {

                    $booking_details['is_ac_room'] = "Yes";

                }



            $booking_details['voucher_number'] = $voucher_number;



            $oes = array();

            $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$insert_id' ORDER BY pb.id");



            if (mysqli_num_rows($sqlp) > 0) {

                while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {

                    $oes[] = $rltp;

                }

            }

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

                    

                $voucher = BASE_URL_IMG . "hotel_vouchers/" . $reference_no . '.pdf';

            }

           

            $taxivaxi_tax_rate = 18;

            $is_hotel_mgmt_fee_per_booking = $resultb['is_hotel_mgmt_fee_per_booking'];

            $days = $booking_details['days'];

            $hotel_mgmt_fee = 0;



            $bucket_price = 0;

            if ($no_of_seats == '1') {

                $bucket_price = $resultb['price_1'];

            } elseif ($no_of_seats == '2') {

                $bucket_price = $resultb['price_2'];

            }



            if($admin_id == '1')

                $room_price = $bucket_price * $days;



            $per_day_price = $room_price / $days;



            $total_ex_tax = $room_price;



            $room_igst = 0;

            $room_cgst = 0;

            $room_sgst = 0;

            $room_igst_rate = 0;

            $room_cgst_rate = 0;

            $room_sgst_rate = 0;



            if($admin_id != '1')

                $room_igst_rate = 18;



            $room_igst = ($room_igst_rate * $total_ex_tax) / 100;

            $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;

            $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;



            $tax_on_room = $room_cgst + $room_igst + $room_sgst;



            $total = $total_ex_tax + $tax_on_room;



            if ($days > 14) {

                $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];

            } elseif ($days > 7) {

                $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];

            } else {

                $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];

            }



            $billing_state_id = $booking_details['billing_state_id'];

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



            $management_fee = $hotel_mgmt_fee * $days;

                

            if($is_hotel_mgmt_fee_per_booking)

                $management_fee = $hotel_mgmt_fee;

                

            if($admin_id == '56') //If Kama, apply 2% management fee

            {

                $management_fee = 0.02 * $total;

            }



            $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;

            $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;

            $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;



            //$taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_sbc + $taxivaxi_kkc;

            $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;

            $sub_total = $total + $management_fee + $taxivaxi_tax_charge;

            $invoice_status = 5;

            



            $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;



            mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,"

                . "total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, "

                . "mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, "

                . "mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, "

                . "room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,"

                . "paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, "

                . "vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, "

                . "vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, "

                . "vendor_tax_category, commission_earned, is_vendor_gst_applicable) VALUES "

                . "('$insert_id','$voucher','$seller_voucher','$total','$total_ex_tax',"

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



            mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$insert_id'");



            //Insert Assign Log

            mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,comment,total, daily_breakfast, meal_plan) VALUES ('$insert_id','$auth_id','$assigned_hotel','$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$breakfast', '$meal_plan')");



            mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$insert_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");

            

            // $success = ['success' => "1", "error" => "","response" => $passenger_data];



            $success = ['success' => "1", "error" => "","response" => "Booking ID '$reference_no' Generated Successfully."];

            $this->response($this->json($success), 200);



        }catch(Exception $e){

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    public function addBusBookings() {

        $headers = apache_request_headers();

        $access_token = isset($headers['Authentication-Token']) ? str_replace('Bearer ', '', $headers['Authentication-Token']) : null;



        $valid_access_token = '262ed951d856b4baa3698807aca0674f';



        if ($access_token !== $valid_access_token) {

            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');

            $this->response($this->json($response), 401);

            return;

        }

        try{

            $input = json_decode(file_get_contents('php://input'), true);



            if (json_last_error() !== JSON_ERROR_NONE) {

                $response = array('success' => "0", 'error' => 'Invalid JSON format.');

                $this->response($this->json($response), 400); 

                return;

            }

        

            $required_fields = ['company','booking_details','price_details'];

            foreach ($required_fields as $field) {

                if (!isset($input[$field])) {

                    $response = array('success' => "0", 'error' => "Missing field: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $company_fields = ['company_name', 'code', 'contact_person_email', 'contact_person_contact_no', 'contact_person_name'];

            foreach ($company_fields as $field) {

                if (!isset($input['company'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in company: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            



            $booking_fields = ['booking_id','reference_no','project_code','cost_center_code','boarding_point', 'pickup_datetime', 'dropping_point', 'drop_datetime', 'ticket_number','pnr_number','portal_used','bus_type_allocated','ticket_url','generate_ticket','no_of_seats'];

            foreach ($booking_fields as $field) {

                if (!isset($input['booking_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $booking_fields1 = ['name','contact'];

            foreach ($booking_fields1 as $field) {

                if (!isset($input['booking_details']['operator_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $booking_fields2 = ['is_vendor_registered','vendor_gst_id', 'vendor_bill_no','vendor_bill_date','sac_code'];

            foreach ($booking_fields2 as $field) {

                if (!isset($input['booking_details']['vendor_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $price_fields = ['total_price', 'mark_up_price', 'client_price'];

            foreach ($price_fields as $field) {

                if (!isset($input['price_details'][$field])) {

                    $response = array('success' => "0", 'error' => "Missing field in price_details: $field.");

                    $this->response($this->json($response), 400);

                    return;

                }

            }



            $company = [

                "company_name" => isset($input['company']['company_name']) ? $input['company']['company_name'] : '',

                "code" => isset($input['company']['code']) ? $input['company']['code'] : '',

                "contact_person_email" => isset($input['company']['contact_person_email']) ? $input['company']['contact_person_email'] : '',

                "contact_person_contact_no" => isset($input['company']['contact_person_contact_no']) ? $input['company']['contact_person_contact_no'] : '',

                "contact_person_name" => isset($input['company']['contact_person_name']) ? $input['company']['contact_person_name'] : ''

            ];

        

            $booking_details = [

                "booking_id" => isset($input['booking_details']['booking_id']) ? $input['booking_details']['booking_id'] : '',

                "reference_no" => isset($input['booking_details']['reference_no']) ? $input['booking_details']['reference_no'] : '',

                "project_code" => isset($input['booking_details']['project_code']) ? $input['booking_details']['project_code'] : '',

                "cost_center_code" => isset($input['booking_details']['cost_center_code']) ? $input['booking_details']['cost_center_code'] : '',

                "boarding_point" => isset($input['booking_details']['boarding_point']) ? $input['booking_details']['boarding_point'] : '',

                "pickup_datetime" => isset($input['booking_details']['pickup_datetime']) ? $input['booking_details']['pickup_datetime'] : '',

                "dropping_point" => isset($input['booking_details']['dropping_point']) ? $input['booking_details']['dropping_point'] : '',

                "drop_datetime" => isset($input['booking_details']['drop_datetime']) ? $input['booking_details']['drop_datetime'] : '',

                "ticket_number" => isset($input['booking_details']['ticket_number']) ? $input['booking_details']['ticket_number'] : '',

                "pnr_number" => isset($input['booking_details']['pnr_number']) ? $input['booking_details']['pnr_number'] : '',

                "portal_used" => isset($input['booking_details']['portal_used']) ? $input['booking_details']['portal_used'] : '',

                "bus_type_allocated" => isset($input['booking_details']['bus_type_allocated']) ? $input['booking_details']['bus_type_allocated'] : '',

                "ticket_url" => isset($input['booking_details']['ticket_url']) ? $input['booking_details']['ticket_url'] : '',

                "generate_ticket" => isset($input['booking_details']['generate_ticket']) ? $input['booking_details']['generate_ticket'] : '',

                "no_of_seats" => isset($input['booking_details']['no_of_seats']) ? $input['booking_details']['no_of_seats'] : '',

                "operator_details" => [

                    "name" => isset($input['booking_details']['operator_details']['name']) ? $input['booking_details']['operator_details']['name'] : '',

                    "contact" => isset($input['booking_details']['operator_details']['assigned_hotel']) ? $input['booking_details']['operator_details']['assigned_hotel'] : ''

                ],

                "vendor_details" => [

                    "is_vendor_registered" => isset($input['booking_details']['vendor_details']['is_vendor_registered']) ? $input['booking_details']['vendor_details']['is_vendor_registered'] : '',

                    "vendor_gst_id" => isset($input['booking_details']['vendor_details']['vendor_gst_id']) ? $input['booking_details']['vendor_details']['vendor_gst_id'] : '',

                    "vendor_bill_no" => isset($input['booking_details']['vendor_details']['vendor_bill_no']) ? $input['booking_details']['vendor_details']['vendor_bill_no'] : '',

                    "vendor_bill_date" => isset($input['booking_details']['vendor_details']['assigned_hotel_address']) ? $input['booking_details']['vendor_details']['vendor_bill_date'] : '',

                    "sac_code" => isset($input['booking_details']['vendor_details']['sac_code']) ? $input['booking_details']['vendor_details']['sac_code'] : ''

                ]

            ];



            $price_details = [

                "total_price" => isset($input['price_details']['service_tax_paid']) ? $input['price_details']['service_tax_paid'] : '',

                "mark_up_price" => isset($input['price_details']['vendor_tax_amount']) ? $input['price_details']['vendor_tax_amount'] : '',

                "client_price" => isset($input['price_details']['vendor_taxable_amount']) ? $input['price_details']['vendor_taxable_amount'] : '',

            ];

            $passenger_details_data =[];

            foreach ($input['passenger_details'] as $passenger) {

                $this->validateSection($passenger, '', ['name','seat_no','phone','traveler_type','gender','dob','email']);

                $passenger_data = [

                    "name" => isset($passenger['name']) ? $passenger['name'] : '',

                    "seat_no" => isset($passenger['seat_no']) ? $passenger['seat_no'] : '',

                    "phone" => isset($passenger['phone']) ? $passenger['phone'] : '',

                    "traveler_type" => isset($passenger['traveler_type']) ? $passenger['traveler_type'] : '',

                    "gender" => isset($passenger['gender']) ? $passenger['gender'] : '',

                    "dob" => isset($passenger['dob']) ? $passenger['dob'] : '',

                    "email" => isset($passenger['email']) ? $passenger['email'] : '',

                    "address" => [

                        "addressdetails" => isset($passenger['address']['addressdetails']) ? $passenger['address']['addressdetails'] : '',

                        "street" => isset($passenger['address']['street']) ? $passenger['address']['street'] : '',

                        "city" => isset($passenger['address']['city']) ? $passenger['address']['city'] : '',

                        "state" => isset($passenger['address']['state']) ? $passenger['address']['state'] : '',

                        "postalcode" => isset($passenger['address']['postalcode']) ? $passenger['address']['postalcode'] : '',

                        "countrycode" => isset($passenger['address']['countrycode']) ? $passenger['address']['countrycode'] : ''

                    ]

                ];



                $passenger_details_data[] = $passenger_data;

            }

            

            // $success = ['success' => "1", "error" => "","response" => $passenger_details_data];



            $success = ['success' => "1", "error" => "","response" => "Booking Generated Successfully."];

            $this->response($this->json($success), 200);



        }catch(Exception $e){

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }



    public function addCorporate() {

        try{

        $headers = apache_request_headers();

        $access_token = isset($headers['Authentication-Token']) ? str_replace('Bearer ', '', $headers['Authentication-Token']) : null;



        $valid_access_token = '262ed951d856b4baa3698807aca0674f';



        if ($access_token !== $valid_access_token) {

            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');

            $this->response($this->json($response), 401);

        }



        $input = json_decode(file_get_contents('php://input'), true);



        if (json_last_error() !== JSON_ERROR_NONE) {

            $response = array('success' => "0", 'error' => 'Invalid JSON format.');

            $this->response($this->json($response), 400); 

        }



        $required_fields = ['company_id','client_Name','address1','address2','address3',

        'pin','email1','mobileNo','nationality','GST_No','contact_Person', 'pan_No', 'username','password', 'billing_entity'];

        

        foreach ($required_fields as $field) {

            if (!isset($input[$field])) {

                $response = array('success' => "0", 'error' => "Missing field: $field.");

                $this->response($this->json($response), 400);

                return;

            }

        }        



        $external_corporate_id=$input['company_id'];

        $corporate_name=$input['client_Name'];

        // $corporate_code=$input['corporate_code'];

        $email=$input['email1'];

        $contact_email=$input['email1'];

        $gst_id = $input['GST_No'];

        $username = $input['username'];

        $password = md5($input['password']);

        $contact_no = $input['mobileNo'];

        $billing_address_line1 = $input['address1'];

        $billing_address_line2 = $input['address2'];

        $billing_address_line3 = $input['address3'];

        $billing_name = $input['billing_entity'];

        $contact_name = $input['contact_Person'];

        $pan_No=$input['pan_No'];

        

        $has_auth_level = 0;

        $has_billing_spoc_auth_level =0;

        $has_billing_admin_auth_level = 0;

        $has_assessment_codes = 0;

        $is_radio = 0;

        $is_local = 0;

        $is_outstation = 0;

        $is_bus = 0;

        $is_train = 0;

        $is_hotel = 1;

        $is_flight = 1;



        $sql = mysqli_query($this->db, "SELECT id, external_corporate_id FROM admins WHERE corporate_name='$corporate_name' LIMIT 1");

  

        if(mysqli_num_rows($sql) > 0){

            $row1=mysqli_fetch_array($sql,MYSQLI_ASSOC);

         

            if ($row1['external_corporate_id'] == '') {

                $query = "UPDATE admins SET external_corporate_id = '$external_corporate_id' WHERE corporate_name = '$corporate_name'";

                $updateResult = mysqli_query($this->db, $query);

                

                if ($updateResult) {

                    $result = $this->getCorporateDetails($corporate_name);

                    $this->handleSuccessResponse("Corporate $corporate_name mapped successfully.",$result);

                } else {

                    $this->handleErrorResponse("Corporate not mapped");

                }

            } else {

                 

                $result = $this->getCorporateDetails($corporate_name);

                $this->handleSuccessResponse("Corporate $corporate_name is already mapped.",$result);

            }

        } else {



                mysqli_query($this->db, "INSERT into admins (external_corporate_id,corporate_name,corporate_code,contact_name,contact_no,

                username, email,password,billing_name, billing_address_line1,

                billing_address_line2, billing_address_line3, has_auth_level, has_billing_spoc_auth_level,

                has_billing_admin_auth_level, has_assessment_codes, is_radio, is_local,

                is_outstation, is_bus, is_train, is_hotel, is_flight,pan_no, gst_id,sms_sender_id)

                VALUES ('$external_corporate_id','$corporate_name','','$contact_name', '$contact_no',

                '$username','$email','$password','$billing_name', '$billing_address_line1',

                '$billing_address_line2','$billing_address_line3','$has_auth_level', '$has_billing_spoc_auth_level',

                '$has_billing_admin_auth_level','$has_assessment_codes','$is_radio', '$is_local',

                '$is_outstation', '$is_bus', '$is_train', '$is_hotel','$is_flight','$pan_No','$gst_id','5')");



                $admin_id = mysqli_insert_id($this->db);

                

                if ($admin_id) {

                    mysqli_query($this->db, "INSERT INTO `admin_logins`(`admin_id`, `email`, `username`, `password`, `name`, `contact`) VALUES ($admin_id,'$email','$username','$password','$contact_name','$contact_no')");

                    $admin_login_id = mysqli_insert_id($this->db);

                   

                    mysqli_query($this->db, "INSERT INTO billing_entities (admin_id,entity_name,address_1,address_2,address_3,contact_name,contact_no, contact_email, gst_id) VALUES ('$admin_id','$billing_name','$billing_address_line1','$billing_address_line2','$billing_address_line3','$contact_name','$contact_no','$contact_email','$gst_id')");

                   

                    //Add Group and Group Authenticater

                    mysqli_query($this->db, "INSERT into `groups` (admin_id,group_name,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id','$contact_name', '$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal')");

                    $group_id = mysqli_insert_id($this->db);

                   

                    mysqli_query($this->db, "INSERT into group_authenticater (group_id, cid, name, contact_no, email, password, admin_id) VALUES ('$group_id','$contact_no','$contact_name','$contact_name','$email', '$password', '$admin_id')");

                    if(mysqli_error($this->db)){

                        $result = $this->getCorporateDetails($corporate_name);

                        $this->handleSuccessResponse("Corporate $corporate_name is already mapped.",$result);

                    }

                    $auth2_id = mysqli_insert_id($this->db);

                

                    //Add Subgroup and Subgroup Authenticater

                    mysqli_query($this->db, "INSERT into subgroups (admin_id, group_id, subgroup_name, is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id', '$group_id', '$contact_name','$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal')");

                    if(mysqli_error($this->db)){

                        $this->handleErrorResponse("Corporate not mapped");

                    }

                    $subgroup_id = mysqli_insert_id($this->db);



                    mysqli_query($this->db, "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, password, admin_id) VALUES ('$subgroup_id','$contact_no','$contact_name','$contact_name','$email', '$password', '$admin_id')");

                    if(mysqli_error($this->db)){

                        $this->handleErrorResponse("Corporate not mapped");

                    }

                    $auth1_id = mysqli_insert_id($this->db);

                    

                    //Add SPOC

                    mysqli_query($this->db, "INSERT into users (admin_id, group_id, subgroup_id,user_cid,user_name,user_contact,email,"

                            . "username,password, status,is_radio,is_local,is_outstation, is_bus, is_train, "

                            . "is_hotel, is_flight) VALUES ('$admin_id', '$group_id', '$subgroup_id','$contact_no',"

                            . "'$contact_name', '$contact_no','$email', '$email', '$password', '1', "

                            . "'$is_radio', '$is_local','$is_outstation', '$is_bus', '$is_train', '$is_hotel', "

                            . "'$is_flight')");

                    $spoc_id = mysqli_insert_id($this->db);

                    if(mysqli_error($this->db)){

                        $this->handleErrorResponse("Corporate not mapped");

                    }

                    //Add Employee

                    mysqli_query($this->db, "INSERT INTO people (people_cid, people_name, people_contact, "

                    . "people_email, user_id, subgroup_id, group_id, admin_id, is_frro, gender) "

                    . "VALUES ('$contact_no','$contact_name','$contact_no', '$email','$spoc_id', "

                    . "'$subgroup_id', '$group_id', '$admin_id','', 'Male') ");



                    if(mysqli_error($this->db)){

                        $this->handleErrorResponse("Corporate not mapped");

                    }

                    

                    if ($admin_login_id) 

                    {

                        $result=$this->getCorporateDetails($corporate_name);

                        $this->handleSuccessResponse("Corporate $corporate_name mapped successfully.",$result);

                    } else {

                        $this->handleErrorResponse("Corporate not mapped");

                    }

                } else {

                    $this->handleErrorResponse(mysqli_error($this->db));

                }        

        }

        }catch(Exception $e){

            $this->handleErrorResponse($e->getMessage());

        }

    }



    private function getCorporateDetails($corporate_name){

       $query= "select external_corporate_id `client_id`,corporate_name,corporate_code,contact_name,contact_no, username, email,password,billing_name, billing_address_line1 `address1`, billing_address_line2 `address2`, billing_address_line3 `address3`,gst_id from admins where corporate_name='$corporate_name' limit 1";

        $sql=mysqli_query($this->db, $query);

        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

        return $rlt;



    }



    private function getEmployeeDetails($email){

        $query= "select admin_id `clientId`,REPLACE(external_people_id, 'TV', '') AS UserID, people_name `name`,people_email `email_Id`,people_contact,age,gender,is_cxo,designation, department, home_city `city`,home_address `address`,date_of_birth `dob`,traveler_type,band `band_name` from people where people_email='$email'";

 

         $sql=mysqli_query($this->db, $query);

         $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

         

         return $rlt;

     }


    private function handleSuccessResponse($response,$result){

        $success = [ 'success' => "1", "error" => "", "response" => $response,"data" => $result];

        $this->response($this->json($success), 200);

    }



    private function handleErrorResponse($response){

        $response = array('success' => "0", 'error' => $response);

        $this->response($this->json($response), 200);

    }



    private function getAge($birthDate)

    {

        $currentDate = date("d-m-Y");

        $age = date_diff(date_create($birthDate), date_create($currentDate));

        return $age->format("%y"); 

    }



    private function validateSection($input, $section, $fields, $allow_missing_address = false) {

        if ($section !== '' && !isset($input[$section])) {

            throw new Exception("Missing section: $section");

        }

    

        foreach ($fields as $field) {

            if ($section === 'address' && !$allow_missing_address) {

                if (!isset($input[$field])) {

                    throw new Exception("Missing field in address: $field");

                }

            } elseif (!isset($input[$field])) {

                throw new Exception("Missing field in $section: $field");

            }

        }

    }



    public function createTravelParoTicketHTML($rlt, $flights)

    {

        $booking_ref_no = $rlt['reference_no'];

        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));



        $no_of_stops = $rlt['no_of_stops'];

        $str_stops = "Non Stop";



        switch ($no_of_stops) {

            case 0:{

                    $str_stops = "Non Stop";

                    break;

                }

            case 1:{

                    $str_stops = "1 Stop";

                    break;

                }

            default:{

                    $str_stops = "$no_of_stops Stops";

                    break;

                }

        }



        $html = '

				<!DOCTYPE html>

			<html>

			<head>

				<title>Airline Ticket</title>

				</head>

			<body style="padding: 10px; padding-bottom: 10px">

				<div style="font-size:9px; min-height: 100%; position: relative;">

					<div class="head-img">

						<img src="tp-head-format.png">

					</div>





						<table border="1" width="100%" cellspacing="0" cellpadding="3">

							<tbody>



								<tr align="center">

									<td colspan="4">

										<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;">Airline Ticket</p>

									</td>

								</tr>



								<tr>

									<td style="width:35%;">

										<p style="margin:0;padding-left:5px;">PAROTRAVEL Infosolutions Private Limited<br>

											New Delhi<br>

											India

										</p>

									</td>

									<td align="center" style="width:30%;">

										<p style="font-size: 34px;padding-left: 0 !important;margin:15px;">E-Ticket</p>

									</td>

									<td width="35%;">

										<table width="100%" style="font-size:8px;">

											<tbody>

												<tr>

													<th align="left" width="40%;">GSTIN : </th>

													<td width="60%;">07AAJCP3829J1Z2</td>

												</tr>

												<tr>

													<th align="left">Pan Number : </th>

													<td>AAJCP3829J</td>

												</tr>

												<tr>

													<th align="left">CIN Number : </th>

													<td>U63030DL2017PTC322477</td>

												</tr>

											</tbody>

										</table>

									</td>

								</tr>



								<tr align="center">

									<td colspan="3">

										<p>Issue Date: ' . $assign_time . '</p>

									</td>

								</tr>



								<tr align="center">

									<td colspan="3">

										<p>[ ' . $str_stops . ' ] | <b>' . $rlt['seat_type'] . '</b></p>

									</td>

								</tr>

							</tbody>

						</table>';



        foreach ($flights as $flight) {

            $html .= '<table border="0" width="100%" cellpadding="0" cellspacing="0">

						<tbody>

							<tr style="height:20px;">

								<td colspan="5" style=""></td>

							</tr>

							<tr>

								<th align="left" style="font-weight: bold">Airline Name</th>

								<th align="left" style="font-weight: bold">Flight Number</th>

								<th align="left" style="font-weight: bold">Ticket Number</th>

								<th align="left" style="font-weight: bold">From</th>

								<th align="left" style="font-weight: bold">To</th>

							</tr>



							<tr>

								<td style="padding: 4px;padding-left: 0;">' . $flight['flight_name'] . '</td>

								<td style="padding: 4px;padding-left: 0;">' . $flight['flight_no'] . '</td>

								<td style="padding: 4px;padding-left: 0;">' . $rlt['ticket_number'] . '</td>

								<td style="padding: 4px;padding-left: 0;">' . $flight['from_city'] . '</td>

								<td style="padding: 4px;padding-left: 0;">' . $flight['to_city'] . '</td>

							</tr>

							<tr style="height:10px;">

								<td colspan="5" style="border-top: 1px dotted #444;padding-right: 0 !important;"></td>

							</tr>

							<tr>

								<th align="left" style="font-weight: bold">Passenger Name</th>

								<th align="left" style="font-weight: bold">PNR Number</th>

								<th align="left" style="font-weight: bold">Travel Date</th>

								<th align="left" style="font-weight: bold">Departure Time</th>

								<th align="left" style="font-weight: bold">Arrival Time</th>

							</tr>';

            foreach ($rlt['People'] as $people) {

                $html .= '<tr>

									<td style="padding: 4px;padding-left: 0;">' . $people['people_name'] . '</td>

									<td style="padding: 4px;padding-left: 0;">' . $flight['pnr_no'] . '</td>

									<td style="padding: 4px;padding-left: 0;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>

									<td style="padding: 4px;padding-left: 0;">' . date('H:i | (M d, Y)', strtotime($flight['departure_datetime'])) . '</td>

									<td style="padding: 4px;padding-left: 0;">' . date('H:i | (M d, Y)', strtotime($flight['arrival_datetime'])) . '</td>

								</tr>';

            }



            $html .= '<tr style="height:20px;">

								<td colspan="5" style=""></td>

							</tr>';

        }



        if ($rlt['admin_id'] != '20') {

            $html .= '<tr>

						<td colspan="5" align="right" style="font-weight:600;">Total Fare Including Surcharge:	<b>INR ' . $rlt['total'] . '</b></td>

					</tr>';

        } else {

            '<tr>

						<td colspan="5">&nbsp;</td>

					</tr>';

        }



        $html .= '</tbody>

			</table>';



        $html .= '<div class="foot">

						<label><b>Baggage Policy:</b></label>

						<p>The Baggage Policy is applicable as per the terms of the Airline. Please check with the Airline for the same.</p>

						<br>

						<p>

							<strong>*Please reach the airport 2 hrs prior to the flight time to avoid last minute issues if any.</p>

						</p>

					</div>





				</div>

				<!--<div id="footer" style="position: absolute; bottom: 0; background-color: #efefef; text-align: center; width: 100%;">PAROTRAVEL INFOSOLUTIONS PRIVATE LIMITED</div>-->

			</body>

			</html>';

        return $html;

    }



    public function createTicketHTML($rlt, $airlineDetails, $flights, $return_flights, $is_voucher = 1)

    {

        $booking_ref_no = $rlt['reference_no'];

        $taxivaxi_assign_time = $rlt['taxivaxi_assign_time'];

        $booking_datetime = $rlt['booking_datetime'];

        $departure_date = $rlt['departure_date'];



        $issue_date = $booking_datetime;

        if (strtotime($booking_datetime) > strtotime($departure_date)) {

            $issue_date = $departure_date;

        }



        $issue_date = date('d-m-Y', strtotime($issue_date));



        $no_of_stops = $rlt['no_of_stops'];

        $str_stops = "Non Stop";

        $People = $rlt['People'];

        $paid_by_taxivaxi_charges = $rlt['paid_by_taxivaxi_charges'][0];

        $pnr_no = $flights['pnr_no'];



        switch ($no_of_stops) {

            case 0:{

                    $str_stops = "Non Stop";

                    break;

                }

            case 1:{

                    $str_stops = "1 Stop";

                    break;

                }

            default:{

                    $str_stops = "$no_of_stops Stops";

                    break;

                }

        }



        $html = '<!doctype html>

        <html lang="en">

        <head>

            <meta charset="utf-8">

            <title>Taxivaxi Flight Ticket</title>

        </head>

        <body style="font-family: Arial, Helvetica, sans-serif;">

            <table style="width: 100%;">

                <tbody>

                    <tr>

                        <td>

                            <table style="background-color: #ffffff;

                            width: 100%;font-family: Arial, Helvetica, sans-serif;

                            margin-left: auto; margin-right: auto;">

                                <tbody>



                                    <tr>

                                        <td>

                                            <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                                                <tbody>

                                                    <tr>

                                                        <td style=" width: 60%;background-color:#ffffff;

        font-size: 10px;

        border: 11px solid #ffffff;">TaxiVaxi<br>BAI Infosolutions Private Limited<br>6th floor, Unit no. 603 Global Business Park,<br>Tower B, Gurugram Haryana 122002<br><a href="mailto:info@taxivaxi.com">info@taxivaxi.com</a><br>+911244234958<br></td>

                                                        <td style="width: 40%;background-color:#ffffff;

        border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>

                                                        </tr>

                                                        <tr><td style="background-color:#ffffff;"></td></tr>

                                                        <tr>

                                                        <td style="width: 100%; background-color:#ffffff; font-size: 13px; text-align:center; padding-bottom: 5px;"><strong>Flight Ticket Voucher</strong></td>

                                                    </tr>



                                                </tbody>

                                            </table>

                                        </td>

                                    </tr><hr>

                                    <tr>

                                        <td style=" background-color: #ffffff; height: 2px;" class="blueline">

                                            </td>

                                    </tr>



                                    <tr style="width: 100%;">

                                                    <td style="width: 100%;">

                                                            <table style="width: 100%;">

                                                            <tbody>

                                                                    <tr style="width: 100%;">

                                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;padding: 8px;"><strong>TaxiVaxi Booking ID</strong></th>

                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;">' . $rlt['reference_no'] . '</td>

                                                                    </tr>

                                                                    <tr style="width: 100%;">

                                                                    <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                    font-weight: 600;line-height:20px;padding: 8px;"><strong>Journey Type</strong></th>

                                                    <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif; font-weight: 600;line-height:20px;padding: 8px;">' . $rlt['trip_type'] . '  ';

                if ($no_of_stops > 1) {

                    $html = $html . '[' . $no_of_stops . ' Stops]';

                } else if ($no_of_stops >= 1) {

                    $html = $html . '[' . $no_of_stops . ' Stop]';

                } else {

                    $html = $html . '[Non-Stop]';

                }$html = $html . '</td>

                                                                </tr>

                                                                </tbody>

                                                </table></td></tr>';



                foreach ($People as $people) {

                    $total_records = count($People);

                    $record_index = array_search($people, $People) + 1;



                    if ($record_index > 1) {

                        $html .= '<tr style="page-break-after: always;">

                                            <td style=" background-color: #ffffff;

                                                height: 4px;" class="blueline"></td>

                                            </tr> <tr>

                                            <td>

                                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                                                    <tbody>

                                                        <tr>

                                                        <td style="width: 100%;background-color:#ffffff;

                                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>

                                                            </tr>

                                                    </tbody>

                                                </table>

                                            </td>

                                        </tr>

                                            <tr>

                                            <td style=" background-color: #ffffff;

                                                height: 4px;" class="blueline"></td>

                                            </tr>';

                    } else {

                        $html .= '<tr style="">

                                            <td style=" background-color: #ffffff;

                                                height: 4px;" class="blueline"></td>

                                            </tr>';

                    }

                    $html = $html . '<tr style="width: 100%; ">

                                                            <td style="width: 100%;border-left:12px solid #ffffff" >

                                                                <table style="width: 100%;">

                                                                <thead>

                                                                    <tr>

                                                                        <th colspan="2" style="font-size: 10px;width: 100%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                        background-color: #ffa900;line-height:19px;height:22px;

                                                                        border: 1px solid #000000;border-top: 1px solid #000000;display: block; vertical-align: top;

                                                                        padding: 8px;"><strong>Passenger Details ' . $record_index . '/' . $total_records . '</strong></th>

                                                                    </tr>

                                                                </thead>



                                                            <tbody>

                                                            <tr>

                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                            font-weight: 600;line-height:20px;

                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Name</strong></th>

                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                            font-weight: 600;line-height:20px;

                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $people['people_name'] . '</td>

                                                        </tr>

                                                        <tr>

                                                        <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Mobile</strong></th>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"> ' . $people['people_contact'] . '</td>

                                                    </tr>

                                                            </tbody>

                                                        </table>

                                                    </td>

                                                    </tr>

                                                    <tr>

                                                    <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Onward Flight Details</td></tr>';



                    foreach ($flights as $i => $flight) {

                        $html = $html . '<tr style="width: 100%;">

                                                            <td style="width: 100%;">

                                                                <table style="width: 100%;">

                                                                        <thead>

                                                                            <tr>

                                                                                <td style=" background-color: #ffffff;

                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">

                                                                                </td>

                                                                            </tr >

                                                                                <tr>

                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;

                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                                    background-color: #ffa900;line-height:19px;height:22px;

                                                                                    border: 1px solid #000000;display: block; vertical-align: top;

                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($i + 1) . ' </strong></th>

                                                                                </tr>

                                                                        </thead>

                                                                    <tbody>



                                                                        <tr>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>

                                                                            </td>

                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>

                                                                            </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>

                                                                        </tr>



                                                                        <tr >

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>

                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>



                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>

                                                                        </tr>



                                                                        <tr>

                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |

                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a> | <a href="tel:' . $airlineDetails[0]['customer_support_no'] . '" target="_blank" >' . $airlineDetails[0]['customer_support_no'] . '</a>

                                                                            </i>

                                                                        </td>



                                                                    </tr>



                                                                                                                                            <tr>

                                                                                <th colspan="6" style="font-size: 10px;width: 100%;

                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                                background-color: #ffa900;line-height:19px;height:22px;

                                                                                border: 1px solid #000000;display: block; vertical-align: top;

                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>

                                                                            </tr>

                                                            </thead>

                                            <tbody>

                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>

                                                    </tr>



                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>



                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>

                                                    </tr>

                                                    </tbody>

                                            </table>

                                                </td>

                                                </tr>';

                    }

                    if ($rlt['trip_type'] == 'Round Trip') {

                        $html = $html . '<tr> <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Return Flight Details</td></tr>';



                        foreach ($return_flights as $j => $flight) {

                            $html = $html . '<tr style="width: 100%;" nobr="true">

                                                            <td style="width: 100%;">

                                                                <table style="width: 100%;">

                                                                        <thead>

                                                                            <tr>

                                                                                <td style=" background-color: #ffffff;

                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">

                                                                                </td>

                                                                            </tr >

                                                                                <tr>

                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;

                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                                    background-color: #ffa900;line-height:19px;height:22px;

                                                                                    border: 1px solid #000000;display: block; vertical-align: top;

                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($j + 1) . ' </strong></th>

                                                                                </tr>

                                                                        </thead>

                                                                    <tbody>



                                                                        <tr>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>

                                                                            </td>

                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>

                                                                            </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>

                                                                        </tr>



                                                                        <tr >

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>

                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>



                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>

                                                                        </tr>



                                                                        <tr>

                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |

                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a>

                                                                            </i>

                                                                        </td>

                                                                    </tr>



                                                                                                                                            <tr>

                                                                                <th colspan="6" style="font-size: 10px;width: 100%;

                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                                background-color: #ffa900;line-height:19px;height:22px;

                                                                                border: 1px solid #000000;display: block; vertical-align: top;

                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>

                                                                            </tr>

                                                            </thead>

                                                        <tbody>

                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>

                                                    </tr>



                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>



                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>

                                                    </tr>

                                                    </tbody>

                                            </table>

                                                </td>

                                                </tr>';

                        }

                    }

                }



                $html = $html . '<tr style="page-break-after:always">

                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>

            </tr><tr>

            <td>

                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                    <tbody>

                        <tr>

                        <td style="width: 100%;background-color:#ffffff;

                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>

                            </tr>

                    </tbody>

                </table>

            </td>

        </tr>

            <tr>

            <td style=" background-color: #ffffff;

                height: 4px;" class="blueline"></td>

            </tr>

                                <tr>

                                    <td style="width: 100%;">

                                        <table style="width: 100%;">

                                        <thead>

                                        <tr>

                                            <th colspan="1" style="font-size: 11px;width: 100%;

                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                            background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Terms & Conditions</strong></th>

                                        </tr>

                                    </thead>

                                            <tbody>

                                                <tr>

                                                    <td style=" background-color: #ffffff;

                                                    height: 4px;" class="blueline"></td>

                                                </tr>

                                                <tr style="background-color:#f7f7cb">

                                                    <td style="width:100%">

                                                    1. When booking a flight, customers must provide accurate and complete information. A reservation is considered confirmed only after receiving a booking reference number. At the time of check-in, the booking reference number must be provided.<br>

                                                    2. All fares are contingent on availability and are subject to change without notice. At the time of booking, the applicable fare will be charged. Unless expressly stated in the fare rules, fares are non-refundable.<br>

                                                    3. At the time of booking, full payment must be made using an acceptable payment method. Inability to pay may result in the cancellation of the reservation.<br>

                                                    4. Domestic flights require check-in at least 120 minutes prior to departure, while international flights require check-in 180 minutes prior to departure. Inability to check in on time may result in cancellation of the reservation with no refund.<br>

                                                    5. According to the airlines baggage policy, each passenger is permitted a certain number of checked and carry-on bags. There may be additional charges for excess baggage. The airline is not liable for any loss or damage to baggag<br>

                                                    6.	Depending on the fare rules, cancellations or changes to a reservation might incur a fee. If applicable, refunds will be processed using the original payment method.<br>

                                                    7.	Due to operational or safety considerations, the airline reserves the right to cancel, reschedule, or delay flights. In such situations, the airline will make reasonable efforts to notify passengers and offer alternative travel options or refunds in accordance with applicable regulations.<br>

                                                    8.	The airline reserves the right to refuse boarding to any passenger deemed unfit for travel, lacking valid travel documents, or posing a security risk.<br>

                                                    9.	At the time of booking, passengers requiring special assistance must notify the airline. However, the airline cannot guarantee the availability of particular services.<br>

                                                    10.	The applicable laws and international conventions limit the airlines liability for any loss, damage, or injury resulting from the carriage of passengers and their baggage.<br>

                                                    11.	The laws of India shall govern these terms and conditions and their interpretation. Any disputes arising out of these terms and conditions are subject to the exclusive jurisdiction of the Indian courts.<br>';

                $html .= htmlspecialchars_decode($rlt['terms_and_conditions']);

                $html .= '</td>

                                                </tr>

                                            </tbody>

                                        </table>

                                    </td>

                                </tr>

                                <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                </tr >

                <tr style="page-break-after:always">

                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>

            </tr><tr>

            <td>

                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                    <tbody>

                        <tr>

                        <td style="width: 100%;background-color:#ffffff;

                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>

                            </tr>

                    </tbody>

                </table>

            </td>

        </tr>

            <tr>

            <td style=" background-color: #ffffff;

                height: 4px;" class="blueline"></td>

            </tr>

                                <tr>

                                    <td style="width: 100%;">

                                        <table style="width: 100%;">

                                        <thead>

                                        <tr>

                                            <th colspan="1" style="font-size: 11px;width: 100%;

                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                            background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Important Notice</strong></th>

                                        </tr>

                                    </thead>

                                            <tbody>

                                                <tr>

                                                    <td style=" background-color: #ffffff;

                                                    height: 4px;" class="blueline"></td>

                                                </tr>

                                                <tr>

                                                    <td style="width:100%"></td>

                                                </tr>

                                            </tbody>

                                        </table>

                                    </td>

                                </tr>

                                <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                </tr >

                                <tr nobr="true">

                                        <td style="width: 100%;">

                                            <table style="width: 100%;">

                                                <thead>

                                                    <tr>

                                                        <th colspan="4" style="font-size: 11px;width: 100%;

                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                        background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;

                                                        padding: 8px;"><strong>Tips for a hassle-free travel experience</strong></th>

                                                    </tr>

                                                </thead>

                                                <tbody>

                                                <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                                </tr>

                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;width: 25%;

                                                        padding: 8px;text-align: center;"></td>

                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;text-align: center;"></td>

                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;text-align: center;"></td>

                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;text-align: center;"></td>

                                                    </tr>

                                                    <tr>

                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">Free mandatory web Check-in</td>

                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">180 min before departure</td>

                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">90 min before departure</td>

                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">60 min before departure</td>

                                                    </tr>

                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: normal;line-height:18px;padding: 8px;text-align: center;">

                                                            Check-in online for free 48 hr to 60 min before flight.

                                                        </td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">

                                                            Reach the airport to allow yourself sufficient time for necessary procedures.

                                                        </td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">

                                                            Drop your bags and proceed for boarding.

                                                        </td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">Boarding gate closes.</td>

                                                    </tr>

                                                </tbody>

                                            </table>

                                        </td>

                                    </tr>



                                    <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                </tr >



                                <tr nobr="true">

                                        <td style="width: 100%;">

                                            <table style="width: 100%;">

                                                <thead>

                                                    <tr>

                                                        <th style="font-size: 15px;width: 100%;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;height:20px;line-height:30px;color: #013871;font-weight:bold;

                                                        padding: 8px;text-align: center;"><strong>For Your Benefits</strong></th>

                                                    </tr>

                                                    <tr>

                                                    <td style=" background-color: #ffffff;

                                                    height: 4px;" class="blueline"></td>

                                                </tr >

                                                </thead>

                                                <tbody>

                                                <tr>

                                                <td style="font-size: 10px;font-weight: 900;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;text-align: center;">

                                                    <a href="' . $airlineDetails[0]['state_regulation_policy'] . ' " target="_blank">

                                                        

                                                    </a>

                                                </td>

                                            </tr>

                                                </tbody>

                                            </table>

                                        </td>

                                    </tr>



                                    <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                </tr >



                                <tr style="page-break-after:always">

                                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>

                            </tr><tr>

                            <td>

                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                                    <tbody>

                                        <tr>

                                        <td style="width: 100%;background-color:#ffffff;

                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>

                                            </tr>





                                    </tbody>

                                </table>

                            </td>

                        </tr>

                            <tr>

                            <td style=" background-color: #ffffff;

                                height: 4px;" class="blueline"></td>

                            </tr>



                                <tr nobr="true">

                                        <td style="width: 100%;">

                                            <table style="width: 100%;">

                                                <thead>

                                                    <tr>

                                                        <th style="font-size: 10px;width: 100%;

                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                        background-color: #ffa900;height:22px;line-height:19px;vertical-align:top;"><strong>For your information</strong></th>



                                                        </tr>

                                                    <tr>

                                                        <th colspan="2" style="font-size: 10px;width: 100%;

                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;border-bottom:10px solid #ffffff;

                                                        background-color: #ffffff;color:#ffffff;height:20px;line-height:20px;display:block;vertical-align:top;

                                                        padding: 8px;"></th>

                                                    </tr>

                                                </thead>

                                                <tbody>

                                                    <tr>

                                                    <td style="text-align: center; padding: 68px;">

                                                    

                                                </td>

                                                        <td style="padding: 90px;">

                                                            

                                                        </td>

                                                    </tr>

                                                </tbody>

                                            </table>

                                        </td>

                                    </tr>



                                    <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                    </tr >





                                    <tr nobr="true">

                                    <td style="width: 100%; padding-left: 0;">

                                    <table style="width: 100%;">

                                        <tbody>';

                if ($is_voucher == '0') {

                    $html = $html . '<tr>

                                                        <td style="width:50%;font-size: 10px;font-weight: 600;line-height:15px;margin-left:0;">

                                                        <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                                                            <thead>

                                                                <tr>

                                                                    <th colspan="3" style="font-size: 10px;

                                                                    font-weight: 600;line-height:20px;padding: 20px;border: 1px solid #dadada;padding: 8px;">

                                                                        &nbsp;<strong>Fare Summary</strong>

                                                                    </th>

                                                                </tr>

                                                            </thead>

                                                            <tbody>

                                                                    <tr>

                                                                        <td style="font-size: 10px;width:50%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Airfare Charges

                                                                        </td>

                                                                        <td style="font-size: 10px;width:25%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td style="font-size: 10px;width:25%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                        ' . $this->toLocalNumberFormat($rlt['total_ex_tax_fees']) . '

                                                                        </td>

                                                                    </tr>



                                                                    <tr>

                                                                        <td style="font-size: 10px;width:50%;padding-left:8px;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            &nbsp;&nbsp;GST/K3

                                                                        </td>

                                                                        <td style="font-size: 10px;width:25%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td style="font-size: 10px;width:25%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                        ' . $this->toLocalNumberFormat($rlt['gst_k3']) . '

                                                                        </td>

                                                                    </tr>';



                    if (!empty($paid_by_taxivaxi_charges['seat_charges']) && $paid_by_taxivaxi_charges['seat_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;width:50%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Seat Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;width:25%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;width:25%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['seat_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }

                    if (!empty($paid_by_taxivaxi_charges['meal_charges']) && $paid_by_taxivaxi_charges['meal_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;width:50%;padding-left:8px;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Meal Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;width:25%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;width:25%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['meal_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($paid_by_taxivaxi_charges['date_change_charges']) && $paid_by_taxivaxi_charges['date_change_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                        Date Change Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                        INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['date_change_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($paid_by_taxivaxi_charges['extra_baggage_charges']) && $paid_by_taxivaxi_charges['extra_baggage_charges'] !=

                        0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Extra Baggage Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['extra_baggage_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($paid_by_taxivaxi_charges['fast_forward_charges']) && $paid_by_taxivaxi_charges['fast_forward_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Fast Forward Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['fast_forward_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($paid_by_taxivaxi_charges['vip_service_charges']) && $paid_by_taxivaxi_charges['vip_service_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            VIP Service Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['vip_service_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($rlt['total_cancellation_paid_by_taxivaxi']) && $rlt['total_cancellation_paid_by_taxivaxi'] != 0) {

                        $html = $html . '<tr>

                                                                            <td

                                                                                style="font-size: 10px;width:50%;

                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                        Client Cancellation Paid

                                                                            </td>

                                                                            <td

                                                                                style="font-size: 10px;width:25%;

                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                                INR

                                                                            </td>

                                                                            <td

                                                                                style="font-size: 10px;width:25%;

                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                                ' . $this->toLocalNumberFormat($rlt['total_cancellation_paid_by_taxivaxi']) . '

                                                                            </td>

                                                                        </tr>';

                    }



                    $html = $html . '



                <tr>

                    <td style="font-size: 10px;

                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                    Others

                    </td>

                    <td style="font-size: 10px;

                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                    INR

                    </td>

                    <td style="font-size: 10px;

                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                    ' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '

                    </td>

            </tr><tr>

                                                                        <td style="font-size: 10px;

                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">

                                                                            Total Fare

                                                                        </td>

                                                                        <td style="font-size: 10px;

                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td style="font-size: 10px;

                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;text-align: right;">

                                                                        ' . $this->toLocalNumberFormat($rlt['total']) . '

                                                                        </td>

                                                                    </tr>

                                                                </tbody>

                                                            </table>

                                                        </td>



                                                    </tr>';

                }

                $html = $html . '</tbody>

                                            </table>

                                        </td>

                                    </tr>



                                    <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                    </tr >



                                    <tr>

                                        <td style="width: 100%;">

                                            <table style="width: 100%;">

                                                <thead>

                                                    <tr>

                                                        <th colspan="2" style="font-size: 10px;width: 100%; font-weight: 600;font-family: Arial, Helvetica, sans-serif; background-color: #ffa900;line-height:19px;height:22px;display:block;vertical-align:top; padding: 8px;text-align:center"> BAI INFOSOLUTIONS PRIVATE LIMITED<br>Tower B, 6th floor, Unit no. 603, GLOBAL BUSINESS PARK, Sikanderpur, Sector 26, Gurugram, Haryana 122002.<br>+911244234958<br>info@taxivaxi.com</th>

                                                    </tr>

                                                </thead>

                                                <tbody>



                                                <tr>

                                                    <td style="font-size: 10px; width: 100%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>

                                                </tr>



                                                <tr style="padding-top: 90px;">

                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>

                                                    <td style="font-size: 10px; width: 30%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px; text-align: center;">

                                                    <img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" style="width: 190px;text-aligh:center;"> </td>

                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>

                                                </tr>



                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;background-color: #f1f1f1;color:#666;width: 100%;

                                                            font-weight: normal;line-height:15px;text-align: center;">

                                                            Copyright ' . date("Y") . ' TaxiVaxi All rights reserved.

                                                        </td>

                                                    </tr>

                                                    <tr>

                                                        <td style=" background-color: #f1f1f1;

                                                        height: 4px;" class="blueline"></td>

                                                    </tr >

                                                </tbody>

                                            </table>

                                        </td>

                                    </tr>



                                </tbody>

                            </table>

                        </td>

                    </tr>

                </tbody>

            </table>

        </body>

        </html>';

        return $html;

    }



    public function createCotravTicketHTML($rlt, $airlineDetails, $flights, $return_flights, $is_voucher = 1)

    {

        $booking_ref_no = $rlt['reference_no'];

        $taxivaxi_assign_time = $rlt['taxivaxi_assign_time'];

        $booking_datetime = $rlt['booking_datetime'];

        $departure_date = $rlt['departure_date'];



        $issue_date = $booking_datetime;

        if (strtotime($booking_datetime) > strtotime($departure_date)) {

            $issue_date = $departure_date;

        }



        $issue_date = date('d-m-Y', strtotime($issue_date));



        $no_of_stops = $rlt['no_of_stops'];

        $str_stops = "Non Stop";

        $People = $rlt['People'];

        $paid_by_taxivaxi_charges = $rlt['paid_by_taxivaxi_charges'][0];

        $pnr_no = $flights['pnr_no'];



        switch ($no_of_stops) {

            case 0:{

                    $str_stops = "Non Stop";

                    break;

                }

            case 1:{

                    $str_stops = "1 Stop";

                    break;

                }

            default:{

                    $str_stops = "$no_of_stops Stops";

                    break;

                }

        }



        $html = '<!doctype html>

        <html lang="en">

        <head>

            <meta charset="utf-8">

            <title>Cotrav Flight Ticket</title>

        </head>

        <body style="font-family: Arial, Helvetica, sans-serif;">

            <table style="width: 100%;">

                <tbody>

                    <tr>

                        <td>

                            <table style="background-color: #ffffff;

                            width: 100%;font-family: Arial, Helvetica, sans-serif;

                            margin-left: auto; margin-right: auto;">

                                <tbody>



                                    <tr>

                                        <td>

                                            <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                                                <tbody>

                                                    <tr>

                                                        <td style=" width: 60%;background-color:#ffffff;

        font-size: 10px;

        border: 11px solid #ffffff;">Cotrav<br>BAI Infosolutions Private Limited<br>6th floor, Unit no. 603 Global Business Park,<br>Tower B, Gurugram Haryana 122002<br><a href="mailto:info@cotrav.co">info@cotrav.co</a><br>+911244234958<br></td>

                                                        <td style="width: 40%;background-color:#ffffff;

        border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>

                                                        </tr>

                                                        <tr><td style="background-color:#ffffff;"></td></tr>

                                                        <tr>

                                                        <td style="width: 100%; background-color:#ffffff; font-size: 13px; text-align:center; padding-bottom: 5px;"><strong>Flight Ticket Voucher</strong></td>

                                                    </tr>



                                                </tbody>

                                            </table>

                                        </td>

                                    </tr><hr>

                                    <tr>

                                        <td style=" background-color: #ffffff; height: 2px;" class="blueline">

                                            </td>

                                    </tr>



                                    <tr style="width: 100%;">

                                                    <td style="width: 100%;">

                                                            <table style="width: 100%;">

                                                            <tbody>

                                                                    <tr style="width: 100%;">

                                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;padding: 8px;"><strong>Cotrav Booking ID</strong></th>

                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;">' . $rlt['reference_no'] . '</td>

                                                                    </tr>

                                                                    <tr style="width: 100%;">

                                                                    <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                    font-weight: 600;line-height:20px;padding: 8px;"><strong>Journey Type</strong></th>

                                                    <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif; font-weight: 600;line-height:20px;padding: 8px;">' . $rlt['trip_type'] . '  ';

                if ($no_of_stops > 1) {

                    $html = $html . '[' . $no_of_stops . ' Stops]';

                } else if ($no_of_stops >= 1) {

                    $html = $html . '[' . $no_of_stops . ' Stop]';

                } else {

                    $html = $html . '[Non-Stop]';

                }$html = $html . '</td>

                                                                </tr>

                                                                </tbody>

                                                </table></td></tr>';



                foreach ($People as $people) {

                    $total_records = count($People);

                    $record_index = array_search($people, $People) + 1;



                    if ($record_index > 1) {

                        $html .= '<tr style="page-break-after: always;">

                                            <td style=" background-color: #ffffff;

                                                height: 4px;" class="blueline"></td>

                                            </tr> <tr>

                                            <td>

                                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                                                    <tbody>

                                                        <tr>

                                                        <td style="width: 100%;background-color:#ffffff;

                                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>

                                                            </tr>

                                                    </tbody>

                                                </table>

                                            </td>

                                        </tr>

                                            <tr>

                                            <td style=" background-color: #ffffff;

                                                height: 4px;" class="blueline"></td>

                                            </tr>';

                    } else {

                        $html .= '<tr style="">

                                            <td style=" background-color: #ffffff;

                                                height: 4px;" class="blueline"></td>

                                            </tr>';

                    }

                    $html = $html . '<tr style="width: 100%; ">

                                                            <td style="width: 100%;border-left:12px solid #ffffff" >

                                                                <table style="width: 100%;">

                                                                <thead>

                                                                    <tr>

                                                                        <th colspan="2" style="font-size: 10px;width: 100%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                        background-color: #785eff;line-height:19px;height:22px;

                                                                        border: 1px solid #000000;border-top: 1px solid #000000;display: block; vertical-align: top;

                                                                        padding: 8px;"><strong>Passenger Details ' . $record_index . '/' . $total_records . '</strong></th>

                                                                    </tr>

                                                                </thead>



                                                            <tbody>

                                                            <tr>

                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                            font-weight: 600;line-height:20px;

                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Name</strong></th>

                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                            font-weight: 600;line-height:20px;

                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $people['people_name'] . '</td>

                                                        </tr>

                                                        <tr>

                                                        <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Mobile</strong></th>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"> ' . $people['people_contact'] . '</td>

                                                    </tr>

                                                            </tbody>

                                                        </table>

                                                    </td>

                                                    </tr>

                                                    <tr>

                                                    <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Onward Flight Details</td></tr>';



                    foreach ($flights as $i => $flight) {

                        $html = $html . '<tr style="width: 100%;">

                                                            <td style="width: 100%;">

                                                                <table style="width: 100%;">

                                                                        <thead>

                                                                            <tr>

                                                                                <td style=" background-color: #ffffff;

                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">

                                                                                </td>

                                                                            </tr >

                                                                                <tr>

                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;

                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                                    background-color: #785eff;line-height:19px;height:22px;

                                                                                    border: 1px solid #000000;display: block; vertical-align: top;

                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($i + 1) . ' </strong></th>

                                                                                </tr>

                                                                        </thead>

                                                                    <tbody>



                                                                        <tr>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>

                                                                            </td>

                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>

                                                                            </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>

                                                                        </tr>



                                                                        <tr >

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>

                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>



                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>

                                                                        </tr>



                                                                        <tr>

                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |

                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a> | <a href="tel:' . $airlineDetails[0]['customer_support_no'] . '" target="_blank" >' . $airlineDetails[0]['customer_support_no'] . '</a>

                                                                            </i>

                                                                        </td>



                                                                    </tr>



                                                                                                                                            <tr>

                                                                                <th colspan="6" style="font-size: 10px;width: 100%;

                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                                background-color: #785eff;line-height:19px;height:22px;

                                                                                border: 1px solid #000000;display: block; vertical-align: top;

                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>

                                                                            </tr>

                                                            </thead>

                                            <tbody>

                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>

                                                    </tr>



                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>



                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>

                                                    </tr>

                                                    </tbody>

                                            </table>

                                                </td>

                                                </tr>';

                    }

                    if ($rlt['trip_type'] == 'Round Trip') {

                        $html = $html . '<tr> <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Return Flight Details</td></tr>';



                        foreach ($return_flights as $j => $flight) {

                            $html = $html . '<tr style="width: 100%;" nobr="true">

                                                            <td style="width: 100%;">

                                                                <table style="width: 100%;">

                                                                        <thead>

                                                                            <tr>

                                                                                <td style=" background-color: #ffffff;

                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">

                                                                                </td>

                                                                            </tr >

                                                                                <tr>

                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;

                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                                    background-color: #785eff;line-height:19px;height:22px;

                                                                                    border: 1px solid #000000;display: block; vertical-align: top;

                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($j + 1) . ' </strong></th>

                                                                                </tr>

                                                                        </thead>

                                                                    <tbody>



                                                                        <tr>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>

                                                                            </td>

                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>

                                                                            </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>

                                                                        </tr>



                                                                        <tr >

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>

                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>



                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>

                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                                            font-weight: 600;line-height:20px;

                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>

                                                                        </tr>



                                                                        <tr>

                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |

                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a>

                                                                            </i>

                                                                        </td>

                                                                    </tr>



                                                                                                                                            <tr>

                                                                                <th colspan="6" style="font-size: 10px;width: 100%;

                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                                                background-color: #785eff;line-height:19px;height:22px;

                                                                                border: 1px solid #000000;display: block; vertical-align: top;

                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>

                                                                            </tr>

                                                            </thead>

                                                        <tbody>

                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>

                                                    </tr>



                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>



                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>

                                                    </tr>

                                                    </tbody>

                                            </table>

                                                </td>

                                                </tr>';

                        }

                    }

                }



                $html = $html . '<tr style="page-break-after:always">

                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>

            </tr><tr>

            <td>

                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                    <tbody>

                        <tr>

                        <td style="width: 100%;background-color:#ffffff;

                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>

                            </tr>

                    </tbody>

                </table>

            </td>

        </tr>

            <tr>

            <td style=" background-color: #ffffff;

                height: 4px;" class="blueline"></td>

            </tr>

                                <tr>

                                    <td style="width: 100%;">

                                        <table style="width: 100%;">

                                        <thead>

                                        <tr>

                                            <th colspan="1" style="font-size: 11px;width: 100%;

                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                            background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Terms & Conditions</strong></th>

                                        </tr>

                                    </thead>

                                            <tbody>

                                                <tr>

                                                    <td style=" background-color: #ffffff;

                                                    height: 4px;" class="blueline"></td>

                                                </tr>

                                                <tr style="background-color:#f7f7cb">

                                                    <td style="width:100%">

                                                    1. When booking a flight, customers must provide accurate and complete information. A reservation is considered confirmed only after receiving a booking reference number. At the time of check-in, the booking reference number must be provided.<br>

                                                    2. All fares are contingent on availability and are subject to change without notice. At the time of booking, the applicable fare will be charged. Unless expressly stated in the fare rules, fares are non-refundable.<br>

                                                    3. At the time of booking, full payment must be made using an acceptable payment method. Inability to pay may result in the cancellation of the reservation.<br>

                                                    4. Domestic flights require check-in at least 120 minutes prior to departure, while international flights require check-in 180 minutes prior to departure. Inability to check in on time may result in cancellation of the reservation with no refund.<br>

                                                    5. According to the airlines baggage policy, each passenger is permitted a certain number of checked and carry-on bags. There may be additional charges for excess baggage. The airline is not liable for any loss or damage to baggag<br>

                                                    6.	Depending on the fare rules, cancellations or changes to a reservation might incur a fee. If applicable, refunds will be processed using the original payment method.<br>

                                                    7.	Due to operational or safety considerations, the airline reserves the right to cancel, reschedule, or delay flights. In such situations, the airline will make reasonable efforts to notify passengers and offer alternative travel options or refunds in accordance with applicable regulations.<br>

                                                    8.	The airline reserves the right to refuse boarding to any passenger deemed unfit for travel, lacking valid travel documents, or posing a security risk.<br>

                                                    9.	At the time of booking, passengers requiring special assistance must notify the airline. However, the airline cannot guarantee the availability of particular services.<br>

                                                    10.	The applicable laws and international conventions limit the airlines liability for any loss, damage, or injury resulting from the carriage of passengers and their baggage.<br>

                                                    11.	The laws of India shall govern these terms and conditions and their interpretation. Any disputes arising out of these terms and conditions are subject to the exclusive jurisdiction of the Indian courts.<br>';

                $html .= htmlspecialchars_decode($rlt['terms_and_conditions']);

                $html .= '</td>

                                                </tr>

                                            </tbody>

                                        </table>

                                    </td>

                                </tr>

                                <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                </tr >

                <tr style="page-break-after:always">

                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>

            </tr><tr>

            <td>

                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                    <tbody>

                        <tr>

                        <td style="width: 100%;background-color:#ffffff;

                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>

                            </tr>

                    </tbody>

                </table>

            </td>

        </tr>

            <tr>

            <td style=" background-color: #ffffff;

                height: 4px;" class="blueline"></td>

            </tr>

                                <tr>

                                    <td style="width: 100%;">

                                        <table style="width: 100%;">

                                        <thead>

                                        <tr>

                                            <th colspan="1" style="font-size: 11px;width: 100%;

                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                            background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Important Notice</strong></th>

                                        </tr>

                                    </thead>

                                            <tbody>

                                                <tr>

                                                    <td style=" background-color: #ffffff;

                                                    height: 4px;" class="blueline"></td>

                                                </tr>

                                                <tr>

                                                    <td style="width:100%"></td>

                                                </tr>

                                            </tbody>

                                        </table>

                                    </td>

                                </tr>

                                <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                </tr >

                                <tr nobr="true">

                                        <td style="width: 100%;">

                                            <table style="width: 100%;">

                                                <thead>

                                                    <tr>

                                                        <th colspan="4" style="font-size: 11px;width: 100%;

                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                        background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;

                                                        padding: 8px;"><strong>Tips for a hassle-free travel experience</strong></th>

                                                    </tr>

                                                </thead>

                                                <tbody>

                                                <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                                </tr>

                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;width: 25%;

                                                        padding: 8px;text-align: center;"></td>

                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;text-align: center;"></td>

                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;text-align: center;"></td>

                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;

                                                        padding: 8px;text-align: center;"></td>

                                                    </tr>

                                                    <tr>

                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">Free mandatory web Check-in</td>

                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">180 min before departure</td>

                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">90 min before departure</td>

                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">60 min before departure</td>

                                                    </tr>

                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: normal;line-height:18px;padding: 8px;text-align: center;">

                                                            Check-in online for free 48 hr to 60 min before flight.

                                                        </td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">

                                                            Reach the airport to allow yourself sufficient time for necessary procedures.

                                                        </td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">

                                                            Drop your bags and proceed for boarding.

                                                        </td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">Boarding gate closes.</td>

                                                    </tr>

                                                </tbody>

                                            </table>

                                        </td>

                                    </tr>



                                    <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                </tr >



                                <tr nobr="true">

                                        <td style="width: 100%;">

                                            <table style="width: 100%;">

                                                <thead>

                                                    <tr>

                                                        <th style="font-size: 15px;width: 100%;font-family: Arial, Helvetica, sans-serif;

                                                        font-weight: 600;height:20px;line-height:30px;color: #013871;font-weight:bold;

                                                        padding: 8px;text-align: center;"><strong>For Your Benefits</strong></th>

                                                    </tr>

                                                    <tr>

                                                    <td style=" background-color: #ffffff;

                                                    height: 4px;" class="blueline"></td>

                                                </tr >

                                                </thead>

                                                <tbody>

                                                <tr>

                                                <td style="font-size: 10px;font-weight: 900;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;text-align: center;">

                                                    <a href="' . $airlineDetails[0]['state_regulation_policy'] . ' " target="_blank">

                                                        <img alt="state_itinerary.png" src="state_wise_regulation.png" width="auto">

                                                    </a>

                                                </td>

                                            </tr>

                                                </tbody>

                                            </table>

                                        </td>

                                    </tr>



                                    <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                </tr >



                                <tr style="page-break-after:always">

                                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>

                            </tr><tr>

                            <td>

                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                                    <tbody>

                                        <tr>

                                        <td style="width: 100%;background-color:#ffffff;

                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>

                                            </tr>





                                    </tbody>

                                </table>

                            </td>

                        </tr>

                            <tr>

                            <td style=" background-color: #ffffff;

                                height: 4px;" class="blueline"></td>

                            </tr>



                                <tr nobr="true">

                                        <td style="width: 100%;">

                                            <table style="width: 100%;">

                                                <thead>

                                                    <tr>

                                                        <th style="font-size: 10px;width: 100%;

                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;

                                                        background-color: #785eff;height:22px;line-height:19px;vertical-align:top;"><strong>For your information</strong></th>



                                                        </tr>

                                                    <tr>

                                                        <th colspan="2" style="font-size: 10px;width: 100%;

                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;border-bottom:10px solid #ffffff;

                                                        background-color: #ffffff;color:#ffffff;height:20px;line-height:20px;display:block;vertical-align:top;

                                                        padding: 8px;"></th>

                                                    </tr>

                                                </thead>

                                                <tbody>

                                                    <tr>

                                                    <td style="text-align: center; padding: 68px;">

                                                    

                                                </td>

                                                        <td style="padding: 90px;">

                                                            

                                                        </td>

                                                    </tr>

                                                </tbody>

                                            </table>

                                        </td>

                                    </tr>



                                    <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                    </tr >





                                    <tr nobr="true">

                                    <td style="width: 100%; padding-left: 0;">

                                    <table style="width: 100%;">

                                        <tbody>';

                if ($is_voucher == '0') {

                    $html = $html . '<tr>

                                                        <td style="width:50%;font-size: 10px;font-weight: 600;line-height:15px;margin-left:0;">

                                                        <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">

                                                            <thead>

                                                                <tr>

                                                                    <th colspan="3" style="font-size: 10px;

                                                                    font-weight: 600;line-height:20px;padding: 20px;border: 1px solid #dadada;padding: 8px;">

                                                                        &nbsp;<strong>Fare Summary</strong>

                                                                    </th>

                                                                </tr>

                                                            </thead>

                                                            <tbody>

                                                                    <tr>

                                                                        <td style="font-size: 10px;width:50%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Airfare Charges

                                                                        </td>

                                                                        <td style="font-size: 10px;width:25%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td style="font-size: 10px;width:25%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                        ' . $this->toLocalNumberFormat($rlt['total_ex_tax_fees']) . '

                                                                        </td>

                                                                    </tr>



                                                                    <tr>

                                                                        <td style="font-size: 10px;width:50%;padding-left:8px;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            &nbsp;&nbsp;GST/K3

                                                                        </td>

                                                                        <td style="font-size: 10px;width:25%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td style="font-size: 10px;width:25%;

                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                        ' . $this->toLocalNumberFormat($rlt['gst_k3']) . '

                                                                        </td>

                                                                    </tr>';



                    if (!empty($paid_by_taxivaxi_charges['seat_charges']) && $paid_by_taxivaxi_charges['seat_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;width:50%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Seat Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;width:25%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;width:25%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['seat_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }

                    if (!empty($paid_by_taxivaxi_charges['meal_charges']) && $paid_by_taxivaxi_charges['meal_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;width:50%;padding-left:8px;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Meal Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;width:25%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;width:25%;

                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['meal_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($paid_by_taxivaxi_charges['date_change_charges']) && $paid_by_taxivaxi_charges['date_change_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                        Date Change Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                        INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['date_change_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($paid_by_taxivaxi_charges['extra_baggage_charges']) && $paid_by_taxivaxi_charges['extra_baggage_charges'] !=

                        0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Extra Baggage Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['extra_baggage_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($paid_by_taxivaxi_charges['fast_forward_charges']) && $paid_by_taxivaxi_charges['fast_forward_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            Fast Forward Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['fast_forward_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($paid_by_taxivaxi_charges['vip_service_charges']) && $paid_by_taxivaxi_charges['vip_service_charges'] != 0) {

                        $html = $html . '<tr>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            VIP Service Charges

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td

                                                                            style="font-size: 10px;

                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['vip_service_charges']) . '

                                                                        </td>

                                                                    </tr>';

                    }



                    if (!empty($rlt['total_cancellation_paid_by_taxivaxi']) && $rlt['total_cancellation_paid_by_taxivaxi'] != 0) {

                        $html = $html . '<tr>

                                                                            <td

                                                                                style="font-size: 10px;width:50%;

                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                        Client Cancellation Paid

                                                                            </td>

                                                                            <td

                                                                                style="font-size: 10px;width:25%;

                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                                                                                INR

                                                                            </td>

                                                                            <td

                                                                                style="font-size: 10px;width:25%;

                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                                                                                ' . $this->toLocalNumberFormat($rlt['total_cancellation_paid_by_taxivaxi']) . '

                                                                            </td>

                                                                        </tr>';

                    }



                    $html = $html . '



                <tr>

                    <td style="font-size: 10px;

                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                    Others

                    </td>

                    <td style="font-size: 10px;

                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">

                    INR

                    </td>

                    <td style="font-size: 10px;

                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">

                    ' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '

                    </td>

            </tr><tr>

                                                                        <td style="font-size: 10px;

                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">

                                                                            Total Fare

                                                                        </td>

                                                                        <td style="font-size: 10px;

                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">

                                                                            INR

                                                                        </td>

                                                                        <td style="font-size: 10px;

                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;text-align: right;">

                                                                        ' . $this->toLocalNumberFormat($rlt['total']) . '

                                                                        </td>

                                                                    </tr>

                                                                </tbody>

                                                            </table>

                                                        </td>



                                                    </tr>';

                }

                $html = $html . '</tbody>

                                            </table>

                                        </td>

                                    </tr>



                                    <tr>

                                    <td style=" background-color: #ffffff;

                                    height: 4px;" class="blueline"></td>

                                    </tr >



                                    <tr>

                                        <td style="width: 100%;">

                                            <table style="width: 100%;">

                                                <thead>

                                                    <tr>

                                                        <th colspan="2" style="font-size: 10px;width: 100%; font-weight: 600;font-family: Arial, Helvetica, sans-serif; background-color: #785eff;line-height:19px;height:22px;display:block;vertical-align:top; padding: 8px;text-align:center"> BAI INFOSOLUTIONS PRIVATE LIMITED<br>Tower B, 6th floor, Unit no. 603, GLOBAL BUSINESS PARK, Sikanderpur, Sector 26, Gurugram, Haryana 122002.<br>+911244234958<br>info@cotrav.co</th>

                                                    </tr>

                                                </thead>

                                                <tbody>



                                                <tr>

                                                    <td style="font-size: 10px; width: 100%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>

                                                </tr>



                                                <tr style="padding-top: 90px;">

                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>

                                                    <td style="font-size: 10px; width: 30%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px; text-align: center;">

                                                    <img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" style="width: 190px;text-aligh:center;"> </td>

                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>

                                                </tr>



                                                    <tr>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;background-color: #f1f1f1;color:#666;width: 100%;

                                                            font-weight: normal;line-height:15px;text-align: center;">

                                                            Copyright ' . date("Y") . ' Cotrav All rights reserved.

                                                        </td>

                                                    </tr>

                                                    <tr>

                                                        <td style=" background-color: #f1f1f1;

                                                        height: 4px;" class="blueline"></td>

                                                    </tr >

                                                </tbody>

                                            </table>

                                        </td>

                                    </tr>



                                </tbody>

                            </table>

                        </td>

                    </tr>

                </tbody>

            </table>

        </body>

        </html>';

        return $html;

    }



    public function createPDF($rlt, $html, $is_bill = 0, $is_voucher = 0)

    {

        $reference_no = $rlt['reference_no'];

        if ($is_bill) {

            $reference_no = $rlt['bill_reference_no'];

        }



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

        $pdf->setPrintFooter(true);



        // $pdf->setHtmlHeader(false);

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



        // $pdf->setHeaderCallback(function($pdf) {

        //     if ($pdf->getPage() > 1) {

        //         $image_file = 'https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png';

        //         $pdf->Image($image_file, 10, 10, 30, '', 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);

        //     }

        // });

        // if ($pdf->getPage() > 1) {

        // $pdf->SetHeaderData('https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png', 30, 'Document Title', 'Document Subject', array(0,0,0), array(0,0,0));

        // }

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



        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/flight_tickets/";

        //$output_path = $_SERVER['DOCUMENT_ROOT'];

        //$output_path = "C:\\xampp\\htdocs\\corp.tv\\public_html\\images\\flight_tickets\\";

        if (!$is_bill) {

            $people = $rlt['People'][0];

            $people_name = str_ireplace(' ', '_', $people['people_name']);

            $from_city = $rlt['from_city'];

            $to_city = $rlt['to_city'];

            //$pdf->Output($output_path.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf', 'F');

            //$pdf_url = FLIGHT_TICKET_BASE.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf';

            //return $output_path.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf';

            if ($is_voucher == '1') {

                $pdf->Output($output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf', 'F');

                $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf';

                return $output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf';

            } else {

                $pdf->Output($output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf', 'F');

                $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf';

                return $output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf';

            }

        } else {

            $pdf->Output($output_path . $reference_no . '.pdf', 'F');

            $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '.pdf';

            return $output_path . $reference_no . '.pdf';

        }



        //============================================================+

        // END OF FILE

        //============================================================+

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

                            <span style="font-size: 10px">Cotrav Booking Id: ' . $booking_ref_no . '</span><br>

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

                                <span>Thank You For using cotrav.co to book your hotels.</span><br>

                                <span>For Your Reference,</span><br>

                                <span>Your Cotrav Booking ID is <b>' . $booking_ref_no . '</b></span><br>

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

                                    <li>In case the hotel policy changes for check-in or check-out or any other services, Cotrav takes no responsibility of the same.</li>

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

                                <span style="font-size: 10px; margin: 0;">Cotrav only provides a platform to enable transaction between agent, clients, users & agent\'s customers.</span>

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

                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Cotrav Contact Information</strong>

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

                                <span style="font-size: 10px;margin: 0;"><b>Email: </b>hotel@cotrav.co</span><br>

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



    public function toLocalNumberFormat($value)

    {

        return number_format(round($value, 2), 2, '.', ',');

    }

    // =========================================================
    // iON Booking Endpoint - receive and persist postBookingDetails
    // =========================================================
    private function postbookingdetails()
    {
        header("Content-Type: application/json");
        header("Access-Control-Allow-Origin: *");
        header("Access-Control-Allow-Methods: POST, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type");

        $input = json_decode(file_get_contents("php://input"), true);
        if (empty($input)) { $input = $this->_request; }

        $tenant_token = isset($input["tenantToken"]) ? trim($input["tenantToken"]) : "";
        $role = isset($input["role"]) ? trim($input["role"]) : "";
        $action = isset($input["action"]) ? trim($input["action"]) : "Submitted";
        $request_id = isset($input["requestId"]) ? trim($input["requestId"]) : "";

        if ($tenant_token === "" || $role === "" || $request_id === "") {
            $this->response($this->json([
                "success" => false,
                "status" => "BAD_REQUEST",
                "message" => "tenantToken, role and requestId are required",
                "statuscode" => "400"
            ]), 200);
            return;
        }

        $air_options = isset($input["airOptions"]) && is_array($input["airOptions"]) ? $input["airOptions"] : [];
        $train_options = isset($input["trainOptions"]) && is_array($input["trainOptions"]) ? $input["trainOptions"] : [];
        $bus_options = isset($input["busOptions"]) && is_array($input["busOptions"]) ? $input["busOptions"] : [];
        $cab_options = isset($input["cabOptions"]) && is_array($input["cabOptions"]) ? $input["cabOptions"] : [];
        $accm_options = isset($input["accmOptions"]) && is_array($input["accmOptions"]) ? $input["accmOptions"] : [];

        $mode_count = count($air_options) + count($train_options) + count($bus_options) + count($cab_options) + count($accm_options);
        if ($mode_count === 0) {
            $this->response($this->json([
                "success" => false,
                "status" => "BAD_REQUEST",
                "message" => "At least one mode options array is required",
                "statuscode" => "400"
            ]), 200);
            return;
        }

        $payload_json = mysqli_real_escape_string($this->db, json_encode($input));
        $tenant_token_esc = mysqli_real_escape_string($this->db, $tenant_token);
        $role_esc = mysqli_real_escape_string($this->db, $role);
        $action_esc = mysqli_real_escape_string($this->db, $action);
        $request_id_esc = mysqli_real_escape_string($this->db, $request_id);

        mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS vendor_booking_details (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            request_id VARCHAR(100) NOT NULL,
            tenant_token VARCHAR(50) NOT NULL,
            role_name VARCHAR(50) NOT NULL,
            action_name VARCHAR(50) NOT NULL,
            payload_json LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_request_id (request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $exists_sql = mysqli_query($this->db, "SELECT id FROM vendor_booking_details WHERE request_id = '$request_id_esc' LIMIT 1");
        $is_update = mysqli_num_rows($exists_sql) > 0;

        if ($is_update) {
            $ok = mysqli_query($this->db, "UPDATE vendor_booking_details
                SET tenant_token = '$tenant_token_esc',
                    role_name = '$role_esc',
                    action_name = '$action_esc',
                    payload_json = '$payload_json'
                WHERE request_id = '$request_id_esc'");
        } else {
            $ok = mysqli_query($this->db, "INSERT INTO vendor_booking_details
                (request_id, tenant_token, role_name, action_name, payload_json)
                VALUES
                ('$request_id_esc', '$tenant_token_esc', '$role_esc', '$action_esc', '$payload_json')");
        }

        if (!$ok) {
            $this->response($this->json([
                "success" => false,
                "status" => "ERROR",
                "message" => mysqli_error($this->db),
                "statuscode" => "500"
            ]), 200);
            return;
        }

        $response_message = ($action === "Issued")
            ? "Request Id is Issued"
            : ("Request Id " . $request_id . " has been offered");

        $this->response($this->json([
            "success" => true,
            "status" => "OK",
            "message" => "SUCCESS",
            "statuscode" => "200",
            "apiResponseMap" => [
                "responseMessage" => $response_message,
                "savedModeCounts" => [
                    "airOptions" => count($air_options),
                    "trainOptions" => count($train_options),
                    "busOptions" => count($bus_options),
                    "cabOptions" => count($cab_options),
                    "accmOptions" => count($accm_options)
                ],
                "operation" => $is_update ? "updated" : "inserted",
                "requestId" => $request_id
            ]
        ]), 200);
    }

    // TCS Croma Finalize/Reject webhook endpoint (no token auth)
    // request: /public_booking_api/api.php?request=processApprovalStatus
    public function processApprovalStatus()
    {
        $headers = apache_request_headers();

        $access_token = isset($headers['Authentication']) ? str_replace('Bearer ', '', $headers['Authentication']) : null;

        $valid_access_token = '262ed951d856b4baa3698807aca0675f';


        if ($access_token !== $valid_access_token) {

            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');

            $this->response($this->json($response), 401);

            return;

        }

        $input = json_decode(file_get_contents("php://input"), true);
        if (empty($input)) { $input = $this->_request; }

        $request_id = isset($input["requestId"]) ? trim($input["requestId"]) : "";
        $status = isset($input["status"]) ? strtoupper(trim($input["status"])) : "";
        $service_type = isset($input["service_type"]) ? strtoupper(trim($input["service_type"])) : "";
        $user_vendor_assigned = isset($input["userVendorAssigned"]) ? trim($input["userVendorAssigned"]) : "";
        $reject_reason = isset($input["reject_reason"]) ? trim($input["reject_reason"]) : (isset($input["reason"]) ? trim($input["reason"]) : "Rejected from Croma");

        if ($request_id === "" || $status === "" || $service_type === "") {
            $this->response($this->json(["success" => false, "message" => "requestId, status and service_type are required"]), 200);
            return;
        }
        if (!in_array($status, ["FINALIZED", "REJECTED"])) {
            $this->response($this->json([
                "success" => false,
                "message" => "Currently only FINALIZED and REJECTED are supported in this endpoint"
            ]), 200);
            return;
        }

        $service_map = ["TA" => "flight", "TT" => "train", "TB" => "bus", "TC" => "cab", "ACC" => "hotel"];
        if (!isset($service_map[$service_type])) {
            $this->response($this->json(["success" => false, "message" => "service_type must be one of: TA, TT, TB, TC, ACC"]), 200);
            return;
        }

        $service_name = $service_map[$service_type];
        if (!$this->db) {
            $this->response($this->json(["success" => false, "message" => "Database connection failed"]), 200);
            return;
        }
        $request_id_esc = mysqli_real_escape_string($this->db, $request_id);
        $vendor_assigned_esc = mysqli_real_escape_string($this->db, $user_vendor_assigned);
        $this->ensureCromaStatusLogTable();

        mysqli_autocommit($this->db, false);
        try {
            $booking_rows = $this->getCromaTargetBookings($service_name, $request_id_esc);
            if (empty($booking_rows)) {
                throw new Exception("No booking found for requestId " . $request_id . " and service " . $service_type);
            }

            $updated_rows = 0;
            $flow_results = [];

            foreach ($booking_rows as $b) {
                $booking_id = (int)$b["booking_id"];
                $reject_reason_esc = "Reject By TCS CHROMA";
                if ($status === "FINALIZED") {
                    if ($service_name === "flight") {
                        $q = "UPDATE flight_bookings SET status_approver='1', approved_by='Approver 1', auth_accept_time=NOW(), status='Approved' WHERE id='$booking_id' AND status_approver!='1'";
                    } elseif ($service_name === "train") {
                        $q = "UPDATE train_bookings SET status_auth1='1', auth_accept_time=NOW() WHERE id='$booking_id' AND status_auth1!='1' AND status_auth2!='1'";
                    } elseif ($service_name === "bus") {
                        $q = "UPDATE bus_bookings SET status_auth1='1', auth_accept_time=NOW() WHERE id='$booking_id' AND status_auth1!='1' AND status_auth2!='1'";
                    } elseif ($service_name === "hotel") {
                        $hotel_status = "Approved";
                        $people_sql = mysqli_query($this->db, "SELECT id FROM people_hotel_bookings WHERE booking_id='$booking_id' LIMIT 1");
                        if ($people_sql && mysqli_num_rows($people_sql) === 0) {
                            $hotel_status = "TBA | Approved";
                        }
                        $status_sql = mysqli_query($this->db, "SELECT booking_status FROM hotel_bookings WHERE id='$booking_id' LIMIT 1");
                        $status_row = $status_sql ? mysqli_fetch_array($status_sql, MYSQLI_ASSOC) : null;
                        if ($status_row && isset($status_row["booking_status"]) && (string)$status_row["booking_status"] === "4") {
                            $q = "UPDATE hotel_bookings SET status_auth1='1', status_auth2='0', bucket_approved_time=NOW(), status='Requested Bucket Approved' WHERE id='$booking_id' AND status_auth1!='1' AND status_auth2!='1'";
                        } else {
                            $hotel_status_esc = mysqli_real_escape_string($this->db, $hotel_status);
                            $q = "UPDATE hotel_bookings SET status_auth1='1', auth_accept_time=NOW(), status='$hotel_status_esc' WHERE id='$booking_id' AND status_auth1!='1' AND status_auth2!='1'";
                        }
                    } else {
                        $q = "UPDATE bookings SET status_auth1='1', approved_date=NOW() WHERE id='$booking_id' AND status_auth1!='1' AND status_auth2!='1'";
                    }
                } else {
                    if ($service_name === "flight") {
                        $q = "UPDATE flight_bookings SET status_approver='2', auth_reject_reason='$reject_reason_esc', auth_reject_time=NOW(), status='Rejected By Approver', rejected_by='Approver 1' WHERE id='$booking_id' AND status_approver!='2'";
                    } elseif ($service_name === "train") {
                        $q = "UPDATE train_bookings SET status_auth1='2', auth_reject_reason='$reject_reason_esc', auth_reject_time=NOW() WHERE id='$booking_id' AND status_auth1!='2'";
                    } elseif ($service_name === "bus") {
                        $q = "UPDATE bus_bookings SET status_auth1='2', auth_reject_reason='$reject_reason_esc', auth_reject_time=NOW() WHERE id='$booking_id' AND status_auth1!='2'";
                    } elseif ($service_name === "hotel") {
                        $q = "UPDATE hotel_bookings SET status_auth1='2', auth_reject_reason='$reject_reason_esc', auth_reject_time=NOW(), status='Rejected By Approver' WHERE id='$booking_id' AND status_auth1!='2'";
                    } else {
                        $q = "UPDATE bookings SET status_auth1='2', cancel_reason='$reject_reason_esc', rejected_date=NOW() WHERE id='$booking_id' AND status_auth1!='2'";
                    }
                }
                mysqli_query($this->db, $q);
                $affected = mysqli_affected_rows($this->db);
                if ($affected > 0) {
                    $updated_rows += $affected;
                    $flow_results[] = ["booking_id" => $booking_id, "status" => "success", "mode" => ($status === "REJECTED" ? "db_reject_only" : "db_update_only")];
                } else {
                    $flow_results[] = ["booking_id" => $booking_id, "status" => "skipped_or_already_approved", "mode" => "db_update_only"];
                }
            }

            $log_sql = "INSERT INTO croma_status_webhook_logs
                (request_id, service_type, service_name, croma_status, user_vendor_assigned, updated_rows, payload_json)
                VALUES
                ('$request_id_esc', '" . mysqli_real_escape_string($this->db, $service_type) . "', '" . mysqli_real_escape_string($this->db, $service_name) . "', '" . mysqli_real_escape_string($this->db, $status) . "', '$vendor_assigned_esc', '$updated_rows', '" . mysqli_real_escape_string($this->db, json_encode(["request" => $input, "flow_results" => $flow_results])) . "')";
            mysqli_query($this->db, $log_sql);
            if (mysqli_error($this->db)) {
                throw new Exception(mysqli_error($this->db));
            }
            $log_id = mysqli_insert_id($this->db);

            mysqli_commit($this->db);
            mysqli_autocommit($this->db, true);
            $this->response($this->json([
                "success" => true,
                "status" => "OK",
                "message" => "SUCCESS",
                "statuscode" => "200",
                "apiResponseMap" => [
                    "responseMessage" => "Request Id " . $request_id . " status updated successfully"
                ]
            ]), 200);
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            mysqli_autocommit($this->db, true);
            $this->response($this->json(["success" => false, "message" => $e->getMessage()]), 200);
        }
    }

    private function ensureCromaStatusLogTable()
    {
        mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS croma_status_webhook_logs (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            request_id VARCHAR(100) NOT NULL,
            service_type VARCHAR(10) NOT NULL,
            service_name VARCHAR(20) NOT NULL,
            croma_status VARCHAR(20) NOT NULL,
            user_vendor_assigned VARCHAR(255) NULL,
            updated_rows INT NOT NULL DEFAULT 0,
            payload_json LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_request_service (request_id, service_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function getCromaTargetBookings($service_name, $request_id_esc)
    {
        $rows = [];
        if ($service_name === "flight") {
            $sql = mysqli_query($this->db, "SELECT id AS booking_id, subgroup_id FROM flight_bookings
                WHERE (tr_no = '$request_id_esc' OR external_booking_id = '$request_id_esc')");
        } elseif ($service_name === "train") {
            $sql = mysqli_query($this->db, "SELECT id AS booking_id, subgroup_id FROM train_bookings
                WHERE (tr_no = '$request_id_esc' OR external_booking_id = '$request_id_esc')");
        } elseif ($service_name === "bus") {
            $sql = mysqli_query($this->db, "SELECT id AS booking_id, subgroup_id FROM bus_bookings
                WHERE (tr_no = '$request_id_esc' OR external_booking_id = '$request_id_esc')");
        } elseif ($service_name === "hotel") {
            $sql = mysqli_query($this->db, "SELECT id AS booking_id, subgroup_id FROM hotel_bookings
                WHERE (tr_no = '$request_id_esc' OR external_booking_id = '$request_id_esc')");
        } else {
            $sql = mysqli_query($this->db, "SELECT id AS booking_id, subgroup_id FROM bookings
                WHERE external_reference_no = '$request_id_esc'");
        }

        if ($sql) {
            while ($r = mysqli_fetch_assoc($sql)) {
                $rows[] = [
                    "booking_id" => (int)$r["booking_id"],
                    "subgroup_id" => (int)$r["subgroup_id"]
                ];
            }
        }
        return $rows;
    }

    public function syncBookingRequest()
    {
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);

        $headers = apache_request_headers();

        $access_token = isset($headers['Authentication']) ? str_replace('Bearer ', '', $headers['Authentication']) : null;

        $valid_access_token = '262ed951d856b4baa3698807aca0675f';

        if ($access_token !== $valid_access_token) {
            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');
            $this->response($this->json($response), 401);
            return;
        }

        $input = json_decode(file_get_contents("php://input"), true);
        if (empty($input)) { $input = $this->_request; }

        $request_id = isset($input["requestId"]) ? trim($input["requestId"]) : "";
        if ($request_id === "") {
            $this->response($this->json([
                "success" => false,
                "status" => "ERROR",
                "message" => "FAILED",
                "statuscode" => "400",
                "apiResponseMap" => [
                    "responseMessage" => "requestId is required"
                ]
            ]), 200);
            return;
        }

        // Optional mode filter: TB(bus), ACC(hotel), TT(train), TA(flight), TC(cab)
        // Accepts single value or comma-separated values, e.g. "TB,TT".
        $service_type_raw = isset($input["service_type"]) ? trim((string)$input["service_type"]) : "";
        $allowed_service_types = ["TA", "TT", "TB", "TC", "ACC"];
        $requested_service_types = [];
        if ($service_type_raw !== "") {
            $parts = explode(",", strtoupper($service_type_raw));
            foreach ($parts as $part) {
                $code = trim($part);
                if ($code === "") {
                    continue;
                }
                if (!in_array($code, $allowed_service_types, true)) {
                    $this->response($this->json([
                        "success" => false,
                        "status" => "ERROR",
                        "message" => "FAILED",
                        "statuscode" => "400",
                        "apiResponseMap" => [
                            "responseMessage" => "service_type must be TA,TT,TB,TC,ACC (single or comma-separated)"
                        ]
                    ]), 200);
                    return;
                }
                if (!in_array($code, $requested_service_types, true)) {
                    $requested_service_types[] = $code;
                }
            }
        }

        $fetch_api_url = isset($input["fetchApiUrl"]) ? trim($input["fetchApiUrl"]) : "";
        if ($fetch_api_url === "") {
            $fetch_api_url = TCS_ION_BASE_URL . "api/v1/fetchClaimsRequestListWrapper";
        }

        $tenant_token = isset($input["tenantToken"]) ? trim($input["tenantToken"]) : "ION";
        $role = isset($input["role"]) ? trim($input["role"]) : "";
        if ($role === "") {
            $role = (count($requested_service_types) === 1 && $requested_service_types[0] === "ACC") ? "ACCOM_VENDOR" : "TRAVEL_VENDOR";
        }
        $emp_num = "";
        if (isset($input["empNum"]) && trim($input["empNum"]) !== "") {
            $emp_num = trim($input["empNum"]);
        } elseif (isset($input["userVendorAssigned"]) && trim($input["userVendorAssigned"]) !== "") {
            $emp_num = trim($input["userVendorAssigned"]);
        }
        if (count($requested_service_types) === 1 && $requested_service_types[0] === "ACC") {
            $tenant_token = "ION";
            $role = "ACCOM_VENDOR";
            $emp_num = "";
        }
        if (count($requested_service_types) === 1 && $requested_service_types[0] === "TA") {
            $tenant_token = "ION";
            $role = "TRAVEL_VENDOR";
            $emp_num = "";
        }

        $fetch_payload = [
            "mark" => "displayEmpTvlReqDetailsData",
            "status" => "Submitted",
            "tenantToken" => $tenant_token,
            "requestId" => $request_id,
            "role" => $role
        ];
        if ($emp_num !== "") {
            $fetch_payload["empNum"] = $emp_num;
        }

        $tcs_tokens = $this->getTcsCromaTokens();
        
        if (!$tcs_tokens) {
            $this->response($this->json([
                "success" => false,
                "status" => "ERROR",
                "message" => "FAILED",
                "statuscode" => "502",
                "apiResponseMap" => [
                    "responseMessage" => "Unable to generate Croma access tokens",
                    "requestId" => $request_id
                ]
            ]), 200);
            return;
        }
            
        $claims_response = [];
        $fetch_response = $this->postJsonPayloadWithCromaTokens($fetch_api_url, $fetch_payload, $tcs_tokens);
        $this->saveCromaFetchClaimsExchangeLog(
            "fetchClaimsRequestListWrapper",
            $request_id,
            $fetch_api_url,
            true,
            $fetch_payload,
            $fetch_response
        );
       
        if ($this->isCromaInvalidTokenResponse($fetch_response)) {
            $token_data = $this->generateTcsCromaToken();
            if ($token_data["success"]) {
                $this->saveTcsCromaTokenData($token_data);
                $tcs_tokens = [
                    "oauth_access_token" => $token_data["oauth_access_token"],
                    "api_token" => $token_data["api_token"]
                ];
                $retry_fetch_response = $this->postJsonPayloadWithCromaTokens($fetch_api_url, $fetch_payload, $tcs_tokens);
                $this->saveCromaFetchClaimsExchangeLog(
                    "fetchClaimsRequestListWrapperRetry",
                    $request_id,
                    $fetch_api_url,
                    true,
                    $fetch_payload,
                    $retry_fetch_response
                );
                if (!$this->isCromaInvalidTokenResponse($retry_fetch_response)) {
                    $fetch_response = $retry_fetch_response;
                } else {
                    $this->response($this->json($this->buildCromaTokenDebugResponse($request_id, $fetch_api_url, $fetch_payload, $token_data, $fetch_response, $retry_fetch_response)), 200);
                    return;
                }
            } else {
                $this->response($this->json([
                    "success" => false,
                    "status" => "ERROR",
                    "message" => "TOKEN_GENERATION_FAILED_AFTER_401",
                    "statuscode" => "502",
                    "apiResponseMap" => [
                        "requestId" => $request_id,
                        "firstFetchResponse" => $fetch_response,
                        "tokenGenerationResponse" => $token_data
                    ]
                ]), 200);
                return;
            }
        }
        if (!$fetch_response["success"]) {
            $this->response($this->json([
                "success" => false,
                "status" => "ERROR",
                "message" => "FAILED",
                "statuscode" => "502",
                "apiResponseMap" => [
                    "responseMessage" => isset($fetch_response["error"]) ? $fetch_response["error"] : "Failed to fetch claim request details",
                    "requestId" => $request_id
                ]
            ]), 200);
            return;
        }
        if (isset($fetch_response["data"]) && is_array($fetch_response["data"])) {
            $claims_response = $fetch_response["data"];
        }
        $api_map = isset($claims_response["apiResponseMap"]) && is_array($claims_response["apiResponseMap"])
            ? $claims_response["apiResponseMap"] : [];

        $travel_by_mode = isset($api_map["travelDetailsByMode"]) && is_array($api_map["travelDetailsByMode"])
            ? $api_map["travelDetailsByMode"] : [];

        // Auto fallback for hotel requests:
        // If TRAVEL_VENDOR fetch has no mode data, retry once as ACCOM_VENDOR.
        $has_any_mode = false;
        foreach (["travelByAir", "travelByTrain", "travelByBus", "travelByCar", "travelByCab", "travelByTaxi", "travelByAccomodation", "accomodation"] as $modeKey) {
            if (isset($travel_by_mode[$modeKey]) && is_array($travel_by_mode[$modeKey]) && count($travel_by_mode[$modeKey]) > 0) {
                $has_any_mode = true;
                break;
            }
        }
        if (!$has_any_mode && strtoupper($role) === "TRAVEL_VENDOR") {
            $fallback_payload = $fetch_payload;
            $fallback_payload["role"] = "ACCOM_VENDOR";
            $fallback_response = $this->postJsonPayloadWithCromaTokens($fetch_api_url, $fallback_payload, $tcs_tokens);
            $this->saveCromaFetchClaimsExchangeLog(
                "fetchClaimsRequestListWrapperAccomFallback",
                $request_id,
                $fetch_api_url,
                true,
                $fallback_payload,
                $fallback_response
            );
            
            if ($this->isCromaInvalidTokenResponse($fallback_response)) {
                $token_data = $this->generateTcsCromaToken();
                if ($token_data["success"]) {
                    $this->saveTcsCromaTokenData($token_data);
                    $tcs_tokens = [
                        "oauth_access_token" => $token_data["oauth_access_token"],
                        "api_token" => $token_data["api_token"]
                    ];
                    $retry_fallback_response = $this->postJsonPayloadWithCromaTokens($fetch_api_url, $fallback_payload, $tcs_tokens);
                    $this->saveCromaFetchClaimsExchangeLog(
                        "fetchClaimsRequestListWrapperAccomFallbackRetry",
                        $request_id,
                        $fetch_api_url,
                        true,
                        $fallback_payload,
                        $retry_fallback_response
                    );
                    if (!$this->isCromaInvalidTokenResponse($retry_fallback_response)) {
                        $fallback_response = $retry_fallback_response;
                    } else {
                        $this->response($this->json($this->buildCromaTokenDebugResponse($request_id, $fetch_api_url, $fallback_payload, $token_data, $fallback_response, $retry_fallback_response)), 200);
                        return;
                    }
                }
            }
            if ($fallback_response["success"]) {
                $fallback_claims_response = $fallback_response["data"];
                $fallback_api_map = isset($fallback_claims_response["apiResponseMap"]) && is_array($fallback_claims_response["apiResponseMap"])
                    ? $fallback_claims_response["apiResponseMap"] : [];
                $fallback_travel_by_mode = isset($fallback_api_map["travelDetailsByMode"]) && is_array($fallback_api_map["travelDetailsByMode"])
                    ? $fallback_api_map["travelDetailsByMode"] : [];
                $fallback_has_any_mode = false;
                foreach (["travelByAir", "travelByTrain", "travelByBus", "travelByCar", "travelByCab", "travelByTaxi", "travelByAccomodation", "accomodation"] as $modeKey) {
                    if (isset($fallback_travel_by_mode[$modeKey]) && is_array($fallback_travel_by_mode[$modeKey]) && count($fallback_travel_by_mode[$modeKey]) > 0) {
                        $fallback_has_any_mode = true;
                        break;
                    }
                }
                if ($fallback_has_any_mode) {
                    $claims_response = $fallback_claims_response;
                    $api_map = $fallback_api_map;
                    $travel_by_mode = $fallback_travel_by_mode;
                }
            }
        }

        $normalized = [
            "requestId" => isset($api_map["requestId"]) ? $api_map["requestId"] : $request_id,
            "empPersonalDet" => isset($api_map["empPersonalDet"]) ? $api_map["empPersonalDet"] : [],
            "trvlReqBean" => isset($api_map["trvlReqBean"]) ? $api_map["trvlReqBean"] : [],
            "flightRequests" => isset($travel_by_mode["travelByAir"]) ? $travel_by_mode["travelByAir"] : [],
            "trainRequests" => isset($travel_by_mode["travelByTrain"]) ? $travel_by_mode["travelByTrain"] : [],
            "busRequests" => isset($travel_by_mode["travelByBus"]) ? $travel_by_mode["travelByBus"] : [],
            "cabRequests" => isset($travel_by_mode["travelByCar"]) ? $travel_by_mode["travelByCar"] : [],
            "hotelRequests" => isset($travel_by_mode["travelByAccomodation"]) ? $travel_by_mode["travelByAccomodation"] : []
        ];
        if (empty($normalized["empPersonalDet"])) {
            foreach (["empPersonalDetails", "employeePersonalDetails", "employeeDetails"] as $employee_detail_key) {
                if (isset($api_map[$employee_detail_key]) && is_array($api_map[$employee_detail_key])) {
                    $normalized["empPersonalDet"] = $api_map[$employee_detail_key];
                    break;
                }
            }
        }
        if (empty($normalized["hotelRequests"]) && isset($travel_by_mode["accomodation"])) {
            $normalized["hotelRequests"] = $travel_by_mode["accomodation"];
        }
        if (empty($normalized["cabRequests"]) && isset($travel_by_mode["travelByCab"]) && is_array($travel_by_mode["travelByCab"])) {
            $normalized["cabRequests"] = $travel_by_mode["travelByCab"];
        }
        if (empty($normalized["cabRequests"]) && isset($travel_by_mode["travelByTaxi"]) && is_array($travel_by_mode["travelByTaxi"])) {
            $normalized["cabRequests"] = $travel_by_mode["travelByTaxi"];
        }

        if (empty($normalized["flightRequests"]) && isset($api_map["travelRequestDet"]["trvlAirDet"])) {
            $normalized["flightRequests"] = $api_map["travelRequestDet"]["trvlAirDet"];
        }
        if (empty($normalized["trainRequests"]) && isset($api_map["travelRequestDet"]["trvlTrainDet"])) {
            $normalized["trainRequests"] = $api_map["travelRequestDet"]["trvlTrainDet"];
        }
        if (empty($normalized["busRequests"]) && isset($api_map["travelRequestDet"]["trvlBusDet"])) {
            $normalized["busRequests"] = $api_map["travelRequestDet"]["trvlBusDet"];
        }
        if (empty($normalized["cabRequests"]) && isset($api_map["travelRequestDet"]["trvlCabDet"])) {
            $normalized["cabRequests"] = $api_map["travelRequestDet"]["trvlCabDet"];
        }
        if (empty($normalized["cabRequests"]) && isset($api_map["travelRequestDet"]["trvlCarDet"])) {
            $normalized["cabRequests"] = $api_map["travelRequestDet"]["trvlCarDet"];
        }
        if (empty($normalized["cabRequests"]) && isset($api_map["travelRequestDet"]["trvlTaxiDet"])) {
            $normalized["cabRequests"] = $api_map["travelRequestDet"]["trvlTaxiDet"];
        }
        if (empty($normalized["hotelRequests"]) && isset($api_map["travelRequestDet"]["trvlAccomDet"])) {
            $normalized["hotelRequests"] = $api_map["travelRequestDet"]["trvlAccomDet"];
        }

        // Filter normalized request modes by service_type when provided.
        if (!empty($requested_service_types)) {
            $mode_map = [
                "TA" => "flightRequests",
                "TT" => "trainRequests",
                "TB" => "busRequests",
                "TC" => "cabRequests",
                "ACC" => "hotelRequests"
            ];
            $allowed_mode_keys = [];
            foreach ($requested_service_types as $stype) {
                if (isset($mode_map[$stype])) {
                    $allowed_mode_keys[$mode_map[$stype]] = true;
                }
            }
            foreach (["flightRequests", "trainRequests", "busRequests", "cabRequests", "hotelRequests"] as $mode_key) {
                if (!isset($allowed_mode_keys[$mode_key])) {
                    $normalized[$mode_key] = [];
                }
            }
        }

        $post_booking_payload = $this->buildPostBookingDetailsPayload($normalized, $input, $tenant_token, $role);
        $post_booking_call = ["called" => false];
        $post_booking_url = isset($input["postBookingApiUrl"]) ? trim($input["postBookingApiUrl"]) : "";
        if ($post_booking_url !== "") {
            $post_booking_call = [
                "called" => true,
                "url" => $post_booking_url,
                "response" => $this->postJsonPayloadWithToken($post_booking_url, $post_booking_payload, $tcs_api_token)
            ];
        }

        // Booking creation is default ON for this endpoint.
        // Pass autoCreate=false only when you explicitly want preview/no DB writes.
        $auto_create = !(
            isset($input["autoCreate"]) &&
            ($input["autoCreate"] === false || $input["autoCreate"] === "false" || $input["autoCreate"] === 0 || $input["autoCreate"] === "0")
        );
        $auto_create_result = ["enabled" => false, "message" => "autoCreate disabled by request"];
        $train_booking_preview = [];
        $bus_booking_preview = [];
        $cab_booking_preview = [];
        $hotel_booking_preview = [];

        foreach ($normalized["trainRequests"] as $idx => $train_req) {
            $train_booking_preview[] = [
                "index" => $idx,
                "from" => isset($train_req["trainTrvlFromValue"]) ? $train_req["trainTrvlFromValue"] : "",
                "to" => isset($train_req["trainTrvlToValue"]) ? $train_req["trainTrvlToValue"] : "",
                "departDate" => isset($train_req["trainTrvlDepart"]) ? $train_req["trainTrvlDepart"] : "",
                "returnDate" => isset($train_req["trainTrvlReturn"]) ? $train_req["trainTrvlReturn"] : "",
                "class" => isset($train_req["trainTrvlClassValue"]) ? $train_req["trainTrvlClassValue"] : "",
                "totalPersons" => isset($train_req["trainTrvlTotPerson"]) ? $train_req["trainTrvlTotPerson"] : "",
                "pickupPoint" => isset($train_req["trainDepLocalPickupLoc"]) ? $train_req["trainDepLocalPickupLoc"] : "",
                "dropPoint" => isset($train_req["trainDepLocalDropLoc"]) ? $train_req["trainDepLocalDropLoc"] : "",
                "passengers" => isset($train_req["persTravellingDet"]) && is_array($train_req["persTravellingDet"]) ? $train_req["persTravellingDet"] : []
            ];
        }

        foreach ($normalized["busRequests"] as $idx => $bus_req) {
            $bus_booking_preview[] = [
                "index" => $idx,
                "from" => isset($bus_req["busTrvlFromValue"]) ? $bus_req["busTrvlFromValue"] : "",
                "to" => isset($bus_req["busTrvlToValue"]) ? $bus_req["busTrvlToValue"] : "",
                "departDate" => isset($bus_req["busTrvlDepart"]) ? $bus_req["busTrvlDepart"] : "",
                "returnDate" => isset($bus_req["busTrvlReturn"]) ? $bus_req["busTrvlReturn"] : "",
                "totalPersons" => isset($bus_req["busTrvlTotPerson"]) ? $bus_req["busTrvlTotPerson"] : "",
                "depLocalPickup" => isset($bus_req["busDepLocalPickupLoc"]) ? $bus_req["busDepLocalPickupLoc"] : "",
                "depLocalDrop" => isset($bus_req["busDepLocalDropLoc"]) ? $bus_req["busDepLocalDropLoc"] : "",
                "arrLocalPickup" => isset($bus_req["busArrLocalPickupLoc"]) ? $bus_req["busArrLocalPickupLoc"] : "",
                "arrLocalDrop" => isset($bus_req["busArrLocalDropLoc"]) ? $bus_req["busArrLocalDropLoc"] : "",
                "passengers" => isset($bus_req["persTravellingDet"]) && is_array($bus_req["persTravellingDet"]) ? $bus_req["persTravellingDet"] : []
            ];
        }

        foreach ($normalized["cabRequests"] as $idx => $cab_req) {
            $cab_booking_preview[] = [
                "index" => $idx,
                "from" => isset($cab_req["carTrvlFromValue"]) ? $cab_req["carTrvlFromValue"] : "",
                "to" => isset($cab_req["carTrvlToValue"]) ? $cab_req["carTrvlToValue"] : "",
                "departDate" => isset($cab_req["carTrvlDepart"]) ? $cab_req["carTrvlDepart"] : "",
                "returnDate" => isset($cab_req["carTrvlReturn"]) ? $cab_req["carTrvlReturn"] : "",
                "totalPersons" => isset($cab_req["carTrvlTotPerson"]) ? $cab_req["carTrvlTotPerson"] : "",
                "passengers" => isset($cab_req["persTravellingDet"]) && is_array($cab_req["persTravellingDet"]) ? $cab_req["persTravellingDet"] : []
            ];
        }

        foreach ($normalized["hotelRequests"] as $idx => $hotel_req) {
            $hotel_booking_preview[] = [
                "index" => $idx,
                "city" => isset($hotel_req["accomTrvlCityValue"]) ? $hotel_req["accomTrvlCityValue"] : "",
                "checkIn" => isset($hotel_req["accomTrvlCheckIn"]) ? $hotel_req["accomTrvlCheckIn"] : "",
                "checkOut" => isset($hotel_req["accomTrvlCheckOut"]) ? $hotel_req["accomTrvlCheckOut"] : "",
                "roomsAndGuests" => isset($hotel_req["accomTrvlRoomGuest"]) ? $hotel_req["accomTrvlRoomGuest"] : "",
                "landmark" => isset($hotel_req["accomTrvlLandmark"]) ? $hotel_req["accomTrvlLandmark"] : "",
                "withinKm" => isset($hotel_req["accomTrvlWithinKmValue"]) ? $hotel_req["accomTrvlWithinKmValue"] : "",
                "moreOptions" => isset($hotel_req["accomTrvlMoreOptnValue"]) ? $hotel_req["accomTrvlMoreOptnValue"] : "",
                "comment" => isset($hotel_req["accomTrvlComm"]) ? $hotel_req["accomTrvlComm"] : ""
            ];
        }

        if ($auto_create) {
            $auto_create_result = $this->autoCreateAvailableModes($normalized);
            $request_id_for_dup = isset($normalized["requestId"]) ? trim((string)$normalized["requestId"]) : "";
            $should_create_service = function ($service_code) use ($requested_service_types) {
                return empty($requested_service_types) || in_array($service_code, $requested_service_types, true);
            };

            if (!$should_create_service("TA")) {
                $auto_create_result["flightDbCreate"] = ["attempted" => false, "inserted" => [], "skipped" => [["reason" => "Not requested"]], "errors" => []];
            } else {
                $auto_create_result["flightDbCreate"] = $this->createFlightBookingsFromNormalized($normalized);
            }

            if (!$should_create_service("ACC")) {
                $auto_create_result["hotelDbCreate"] = ["attempted" => false, "inserted" => [], "skipped" => [["reason" => "Not requested"]], "errors" => []];
            } else {
                $auto_create_result["hotelDbCreate"] = $this->createHotelBookingsFromNormalized($normalized, $input);
            }

            if (!$should_create_service("TB")) {
                $auto_create_result["busDbCreate"] = ["attempted" => false, "inserted" => [], "skipped" => [["reason" => "Not requested"]], "errors" => []];
            } else {
                $auto_create_result["busDbCreate"] = $this->createBusBookingsFromNormalized($normalized, $input);
            }

            if (!$should_create_service("TT")) {
                $auto_create_result["trainDbCreate"] = ["attempted" => false, "inserted" => [], "skipped" => [["reason" => "Not requested"]], "errors" => []];
            } else {
                $auto_create_result["trainDbCreate"] = $this->createTrainBookingsFromNormalized($normalized, $input);
            }

            if (!$should_create_service("TC")) {
                $auto_create_result["taxiDbCreate"] = ["attempted" => false, "inserted" => [], "skipped" => [["reason" => "Not requested"]], "errors" => []];
            } else {
                $auto_create_result["taxiDbCreate"] = $this->createTaxiBookingsFromNormalized($normalized, $input);
            }
        }

        $response_message = "Request Id " . $request_id . " data stored successfully";
        $response_success = true;
        $response_status = "OK";
        $response_message_code = "SUCCESS";

        $mode_counts = [
            "flightCount" => count($normalized["flightRequests"]),
            "trainCount" => count($normalized["trainRequests"]),
            "busCount" => count($normalized["busRequests"]),
            "cabCount" => count($normalized["cabRequests"]),
            "hotelCount" => count($normalized["hotelRequests"])
        ];

        if ($auto_create) {
            $service_to_key = [
                "TA" => "flightDbCreate",
                "TT" => "trainDbCreate",
                "TB" => "busDbCreate",
                "TC" => "taxiDbCreate",
                "ACC" => "hotelDbCreate"
            ];

            $services_to_evaluate = !empty($requested_service_types) ? $requested_service_types : array_keys($service_to_key);
            $all_already_present = true;
            $has_any_service_result = false;

            foreach ($services_to_evaluate as $svc) {
                if (!isset($service_to_key[$svc])) {
                    continue;
                }
                $res_key = $service_to_key[$svc];
                if (!isset($auto_create_result[$res_key]) || !is_array($auto_create_result[$res_key])) {
                    continue;
                }
                $has_any_service_result = true;
                $svc_result = $auto_create_result[$res_key];
                $inserted_count = (isset($svc_result["inserted"]) && is_array($svc_result["inserted"])) ? count($svc_result["inserted"]) : 0;
                $skipped_rows = (isset($svc_result["skipped"]) && is_array($svc_result["skipped"])) ? $svc_result["skipped"] : [];
                $has_already_exists_skip = false;
                foreach ($skipped_rows as $sk) {
                    if (isset($sk["reason"]) && trim((string)$sk["reason"]) === "Already exists for requestId") {
                        $has_already_exists_skip = true;
                        break;
                    }
                }

                if ($inserted_count > 0 || !$has_already_exists_skip) {
                    $all_already_present = false;
                    break;
                }
            }

            if ($has_any_service_result && $all_already_present) {
                $response_message = "Request Id " . $request_id . " already present";
            }

            $db_failed_services = [];
            $db_failure_reasons = [];
            $has_sql_creation_error = false;
            foreach ($services_to_evaluate as $svc) {
                if (!isset($service_to_key[$svc])) {
                    continue;
                }
                $res_key = $service_to_key[$svc];
                if (!isset($auto_create_result[$res_key]) || !is_array($auto_create_result[$res_key])) {
                    continue;
                }
                $svc_result = $auto_create_result[$res_key];
                $inserted_count = (isset($svc_result["inserted"]) && is_array($svc_result["inserted"])) ? count($svc_result["inserted"]) : 0;
                $error_count = (isset($svc_result["errors"]) && is_array($svc_result["errors"])) ? count($svc_result["errors"]) : 0;
                $skipped_rows = (isset($svc_result["skipped"]) && is_array($svc_result["skipped"])) ? $svc_result["skipped"] : [];
                $has_already_exists_skip = false;
                foreach ($skipped_rows as $sk) {
                    if (isset($sk["reason"]) && trim((string)$sk["reason"]) === "Already exists for requestId") {
                        $has_already_exists_skip = true;
                        break;
                    }
                }
                if ($error_count > 0 || ($inserted_count === 0 && !$has_already_exists_skip)) {
                    $db_failed_services[] = $svc;
                    $service_errors = isset($svc_result["errors"]) && is_array($svc_result["errors"]) ? $svc_result["errors"] : [];
                    foreach ($service_errors as $service_error) {
                        $failure_reason = isset($service_error["reason"]) ? trim((string)$service_error["reason"]) : "";
                        if ($failure_reason === "") {
                            continue;
                        }
                        if ($this->isLikelySyncBookingSqlError($failure_reason)) {
                            $has_sql_creation_error = true;
                        } else {
                            $db_failure_reasons[] = $failure_reason;
                        }
                    }
                    if ($error_count === 0 && $inserted_count === 0) {
                        $db_failure_reasons[] = "No booking record was inserted for service type " . $svc;
                    }
                }
            }
            if (!empty($db_failed_services)) {
                $response_success = false;
                $response_status = "ERROR";
                $response_message_code = "DB_CREATE_FAILED";
                if ($has_sql_creation_error) {
                    $response_message = "Something went wrong. Please contact system admin.";
                } elseif (!empty($db_failure_reasons)) {
                    $response_message = "Booking was not created for Request Id " . $request_id . ": " . implode(" | ", array_values(array_unique($db_failure_reasons)));
                } else {
                    $response_message = "Booking was not created for Request Id " . $request_id . " for service type(s): " . implode(",", $db_failed_services);
                }

                if (in_array("TC", $db_failed_services) && isset($auto_create_result["taxiDbCreate"]["errors"]) && is_array($auto_create_result["taxiDbCreate"]["errors"])) {
                    $traveller_emp_ids = [];
                    $only_traveller_missing = !empty($auto_create_result["taxiDbCreate"]["errors"]);
                    foreach ($auto_create_result["taxiDbCreate"]["errors"] as $taxi_error) {
                        $reason = isset($taxi_error["reason"]) ? (string)$taxi_error["reason"] : "";
                        if (strpos($reason, "Traveller not available") === false && strpos($reason, "Could not resolve cab traveller context") === false) {
                            $only_traveller_missing = false;
                            break;
                        }
                        if (isset($taxi_error["candidateEmpIds"]) && is_array($taxi_error["candidateEmpIds"])) {
                            foreach ($taxi_error["candidateEmpIds"] as $emp_id) {
                                if (trim((string)$emp_id) !== "") {
                                    $traveller_emp_ids[] = trim((string)$emp_id);
                                }
                            }
                        }
                    }
                    if ($only_traveller_missing) {
                        $response_message_code = "TRAVELLER_NOT_AVAILABLE";
                        $response_message = "Traveller not available for Request Id " . $request_id . ". Booking was not created for employee id(s): " . implode(",", array_values(array_unique($traveller_emp_ids)));
                    }
                }
            }
        }

        // If caller requested specific mode(s) but upstream returned zero records for them,
        // return a non-success response to avoid false-positive "stored successfully".
        if (!empty($requested_service_types)) {
            $service_to_count_key = [
                "TA" => "flightCount",
                "TT" => "trainCount",
                "TB" => "busCount",
                "TC" => "cabCount",
                "ACC" => "hotelCount"
            ];
            $missing_services = [];
            foreach ($requested_service_types as $svc) {
                if (!isset($service_to_count_key[$svc])) {
                    continue;
                }
                $count_key = $service_to_count_key[$svc];
                if (!isset($mode_counts[$count_key]) || (int)$mode_counts[$count_key] <= 0) {
                    $missing_services[] = $svc;
                }
            }
            if (!empty($missing_services)) {
                $response_success = false;
                $response_status = "ERROR";
                $response_message_code = "NO_DATA_FOR_REQUESTED_SERVICE";
                $response_message = "No travel details found for requested service type(s): " . implode(",", $missing_services) . " for Request Id " . $request_id;
            }
        }

        // Do not expose fetched or locally-created booking counts to Chroma callers.
        $display_mode_counts = [
            "flightCount" => 0,
            "trainCount" => 0,
            "busCount" => 0,
            "cabCount" => 0,
            "hotelCount" => 0
        ];

        $api_response_map = [
            "responseMessage" => $response_message,
            "requestId" => $request_id,
            "serviceTypeRequested" => empty($requested_service_types) ? "ALL" : implode(",", $requested_service_types),
            "storedModeCounts" => $display_mode_counts
        ];

        $this->response($this->json([
            "success" => $response_success,
            "status" => $response_status,
            "message" => $response_message_code,
            "statuscode" => "200",
            "apiResponseMap" => $api_response_map
        ]), 200);
    }

    // Backward-compatible alias for old endpoint name.
    public function v3syncbookingrequest()
    {
        $this->syncBookingRequest();
    }

    // Backward-compatible alias for old endpoint name.
    private function processcromawebhook()
    {
        $this->postBookingRequest();
    }

    private function buildPostBookingDetailsPayload($normalized, $input, $tenant_token, $role)
    {
        $request_id = isset($normalized["requestId"]) ? $normalized["requestId"] : "";
        $action = isset($input["action"]) ? $input["action"] : "Submitted";

        $air_options_to = [];
        $air_options_from = [];
        foreach ($normalized["flightRequests"] as $air) {
            $to_item = [
                "airlines" => "",
                "flightNo" => "",
                "airlineClass" => isset($air["airTrvlClassValue"]) ? $air["airTrvlClassValue"] : "",
                "price" => "0",
                "departureDateTime" => isset($air["airTrvlDepart"]) ? $air["airTrvlDepart"] . " 00:00" : "",
                "arrivalDateTime" => isset($air["airTrvlDepart"]) ? $air["airTrvlDepart"] . " 00:00" : "",
                "departureAirport" => isset($air["airTrvlFromValue"]) ? $air["airTrvlFromValue"] : "",
                "arrivalAirport" => isset($air["airTrvlToValue"]) ? $air["airTrvlToValue"] : "",
                "rowCountAir" => "0",
                "attachLink" => ""
            ];
            $air_options_to[] = $to_item;
            if (!empty($air["airTrvlReturn"])) {
                $from_item = $to_item;
                $from_item["departureDateTime"] = $air["airTrvlReturn"] . " 00:00";
                $from_item["arrivalDateTime"] = $air["airTrvlReturn"] . " 00:00";
                $from_item["departureAirport"] = isset($air["airTrvlToValue"]) ? $air["airTrvlToValue"] : "";
                $from_item["arrivalAirport"] = isset($air["airTrvlFromValue"]) ? $air["airTrvlFromValue"] : "";
                $air_options_from[] = $from_item;
            }
        }

        $train_options_to = [];
        $train_options_from = [];
        foreach ($normalized["trainRequests"] as $train) {
            $to_item = [
                "railwayZone" => "",
                "trainNo" => "",
                "trainClass" => isset($train["trainTrvlClassValue"]) ? $train["trainTrvlClassValue"] : "",
                "priceTrainTicket" => "0",
                "departureDateTimeTrain" => isset($train["trainTrvlDepart"]) ? $train["trainTrvlDepart"] . " 00:00" : "",
                "arrivalDateTimeTrain" => isset($train["trainTrvlDepart"]) ? $train["trainTrvlDepart"] . " 00:00" : "",
                "departureStation" => isset($train["trainTrvlFromValue"]) ? $train["trainTrvlFromValue"] : "",
                "arrivalStation" => isset($train["trainTrvlToValue"]) ? $train["trainTrvlToValue"] : "",
                "attachLink" => ""
            ];
            $train_options_to[] = $to_item;
            if (!empty($train["trainTrvlReturn"])) {
                $from_item = $to_item;
                $from_item["departureDateTimeTrain"] = $train["trainTrvlReturn"] . " 00:00";
                $from_item["arrivalDateTimeTrain"] = $train["trainTrvlReturn"] . " 00:00";
                $from_item["departureStation"] = isset($train["trainTrvlToValue"]) ? $train["trainTrvlToValue"] : "";
                $from_item["arrivalStation"] = isset($train["trainTrvlFromValue"]) ? $train["trainTrvlFromValue"] : "";
                $train_options_from[] = $from_item;
            }
        }

        $bus_options_to = [];
        $bus_options_from = [];
        foreach ($normalized["busRequests"] as $bus) {
            $to_item = [
                "busCompany" => "",
                "busNo" => "",
                "priceBusTicket" => "0",
                "departureDateTimeBus" => isset($bus["busTrvlDepart"]) ? $bus["busTrvlDepart"] . " 00:00" : "",
                "arrivalDateTimeBus" => isset($bus["busTrvlDepart"]) ? $bus["busTrvlDepart"] . " 00:00" : "",
                "departureStop" => isset($bus["busTrvlFromValue"]) ? $bus["busTrvlFromValue"] : "",
                "arrivalStop" => isset($bus["busTrvlToValue"]) ? $bus["busTrvlToValue"] : "",
                "attachLink" => ""
            ];
            $bus_options_to[] = $to_item;
            if (!empty($bus["busTrvlReturn"])) {
                $from_item = $to_item;
                $from_item["departureDateTimeBus"] = $bus["busTrvlReturn"] . " 00:00";
                $from_item["arrivalDateTimeBus"] = $bus["busTrvlReturn"] . " 00:00";
                $from_item["departureStop"] = isset($bus["busTrvlToValue"]) ? $bus["busTrvlToValue"] : "";
                $from_item["arrivalStop"] = isset($bus["busTrvlFromValue"]) ? $bus["busTrvlFromValue"] : "";
                $bus_options_from[] = $from_item;
            }
        }

        $cab_options_to = [];
        $car_options_from = [];
        foreach ($normalized["cabRequests"] as $cab) {
            $to_item = [
                "carCompany" => "",
                "carNo" => "",
                "priceCarBooking" => "0",
                "departureDateTimeCar" => isset($cab["carTrvlDepart"]) ? $cab["carTrvlDepart"] . " 00:00" : "",
                "arrivalDateTimeCar" => isset($cab["carTrvlDepart"]) ? $cab["carTrvlDepart"] . " 00:00" : "",
                "departureStopCar" => isset($cab["carTrvlFromValue"]) ? $cab["carTrvlFromValue"] : "",
                "arrivalStopCar" => isset($cab["carTrvlToValue"]) ? $cab["carTrvlToValue"] : "",
                "attachLink" => ""
            ];
            $cab_options_to[] = $to_item;
            if (!empty($cab["carTrvlReturn"])) {
                $from_item = $to_item;
                $from_item["departureDateTimeCar"] = $cab["carTrvlReturn"] . " 00:00";
                $from_item["arrivalDateTimeCar"] = $cab["carTrvlReturn"] . " 00:00";
                $from_item["departureStopCar"] = isset($cab["carTrvlToValue"]) ? $cab["carTrvlToValue"] : "";
                $from_item["arrivalStopCar"] = isset($cab["carTrvlFromValue"]) ? $cab["carTrvlFromValue"] : "";
                $car_options_from[] = $from_item;
            }
        }

        $acc_options_per_city = [];
        foreach ($normalized["hotelRequests"] as $hotel) {
            $acc_options_per_city[] = [
                "hotelName" => "",
                "roomType" => "",
                "roomsAndGuests" => isset($hotel["accomTrvlRoomGuest"]) ? $hotel["accomTrvlRoomGuest"] : "",
                "price" => "0",
                "checkInDateTime" => isset($hotel["accomTrvlCheckIn"]) ? $hotel["accomTrvlCheckIn"] . " 00:00" : "",
                "checkOutDateTime" => isset($hotel["accomTrvlCheckOut"]) ? $hotel["accomTrvlCheckOut"] . " 00:00" : "",
                "address" => isset($hotel["accomTrvlCityValue"]) ? $hotel["accomTrvlCityValue"] : "",
                "attachLink" => ""
            ];
        }

        return [
            "tenantToken" => $tenant_token,
            "role" => $role,
            "action" => $action,
            "requestId" => $request_id,
            "airOptions" => [["airOptionsTo" => $air_options_to, "airOptionsFrom" => $air_options_from]],
            "trainOptions" => [["trainOptionsTo" => $train_options_to, "trainOptionsFrom" => $train_options_from]],
            "busOptions" => [["busOptionsTo" => $bus_options_to, "busOptionsFrom" => $bus_options_from]],
            "cabOptions" => [["cabOptionsTo" => $cab_options_to, "carOptionsFrom" => $car_options_from]],
            "accmOptions" => [["accOptionsPerCity" => $acc_options_per_city]]
        ];
    }

    private function postJsonPayload($url, $payload)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 180);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ["success" => false, "error" => $err, "statusCode" => $status];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ["success" => false, "error" => "Invalid JSON received: " . json_last_error_msg(), "statusCode" => $status, "raw" => $raw];
        }

        return ["success" => true, "statusCode" => $status, "data" => $decoded];
    }

    private function postJsonPayloadWithToken($url, $payload, $token)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        $headers = ["Content-Type: application/json"];
        if ($token !== null && $token !== "") {
            $headers[] = "Authorization: Bearer " . $token;
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 180);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ["success" => false, "error" => $err, "statusCode" => $status];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ["success" => false, "error" => "Invalid JSON received: " . json_last_error_msg(), "statusCode" => $status, "raw" => $raw];
        }

        return ["success" => true, "statusCode" => $status, "data" => $decoded];
    }

    private function isCromaInvalidTokenResponse($response)
    {
        return isset($response["statusCode"]) && (int)$response["statusCode"] === 401
            && isset($response["data"]["error"]) && $response["data"]["error"] === "invalid_token";
    }

    private function buildCromaTokenDebugResponse($request_id, $fetch_api_url, $fetch_payload, $token_data, $first_fetch_response, $retry_fetch_response)
    {
        return [
            "success" => false,
            "status" => "ERROR",
            "message" => "INVALID_TOKEN_AFTER_RETRY",
            "statuscode" => "200",
            "apiResponseMap" => [
                "responseMessage" => "Croma rejected token even after fresh OAuth2 and apitoken calls",
                "requestId" => $request_id,
                "oauth2TokenApi" => [
                    "url" => TCS_CROMA_OAUTH2_URL,
                    "response" => isset($token_data["oauth_response"]) ? $token_data["oauth_response"] : null
                ],
                "apiTokenApi" => [
                    "url" => TCS_CROMA_APITOKEN_URL,
                    "response" => isset($token_data["api_token_response"]) ? $token_data["api_token_response"] : null
                ],
                "fetchClaimsRequestListWrapperPlacement" => [
                    "url" => $fetch_api_url,
                    "queryParam" => [
                        "access_token" => $token_data["api_token"],
                        "source" => "apitoken response tokens.access_token"
                    ],
                    "header" => [
                        "Authorization" => "Bearer " . $token_data["oauth_access_token"],
                        "source" => "oauth2/token response access_token"
                    ],
                    "payload" => $fetch_payload
                ],
                "firstFetchResponse" => $first_fetch_response,
                "retryFetchResponse" => $retry_fetch_response
            ]
        ];
    }

    private function saveCromaFetchClaimsExchangeLog($api_name, $request_id, $url, $called, $request_payload, $response_payload)
    {
        $log_dir = __DIR__ . '/logs';
        if (!is_dir($log_dir)) {
            @mkdir($log_dir, 0777, true);
        }

        $log_file = $log_dir . '/croma_fetch_claims_exchange.log';
        $log_row = [
            "logged_at" => date("Y-m-d H:i:s"),
            "api_name" => (string)$api_name,
            "request_id" => (string)$request_id,
            "url" => (string)$url,
            "called" => (bool)$called,
            "request" => $request_payload,
            "response" => $response_payload
        ];

        @file_put_contents($log_file, json_encode($log_row) . PHP_EOL, FILE_APPEND);
        return $log_file;
    }

    private function postJsonPayloadWithCromaTokens($url, $payload, $tokens)
    {
        $oauth_access_token = $this->extractCromaAccessTokenFromValue(isset($tokens["oauth_access_token"]) ? $tokens["oauth_access_token"] : "");
        $api_token = $this->extractCromaAccessTokenFromValue(isset($tokens["api_token"]) ? $tokens["api_token"] : "");

        $separator = (strpos($url, '?') === false) ? '?' : '&';
        $url_with_token = $url . $separator . http_build_query([
            "access_token" => $api_token
        ]);

        $ch = curl_init($url_with_token);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "Type: application/json",
            "Authorization: Bearer " . $oauth_access_token
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 180);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ["success" => false, "error" => $err, "statusCode" => $status];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ["success" => false, "error" => "Invalid JSON received: " . json_last_error_msg(), "statusCode" => $status, "raw" => $raw];
        }

        return ["success" => true, "statusCode" => $status, "data" => $decoded];
    }

    private function getTcsApiToken($force_refresh = false)
    {
        $this->ensureTcsTokenCacheTable();

        if (!$force_refresh) {
            $result = mysqli_query($this->db, "SELECT api_token, expires_at FROM tcs_chroma_token_cache ORDER BY id DESC LIMIT 1");
            $row = $result ? mysqli_fetch_assoc($result) : null;
            if ($row && strtotime($row['expires_at']) > time() + 60) {
                $cached_api_token = $this->extractCromaApiTokenFromResponse($row['api_token']);
                if ($this->isCromaApiTokenJwt($cached_api_token) && $this->isCromaTokenFresh($cached_api_token)) {
                    return $cached_api_token;
                }
            }
        }

        $token_data = $this->generateTcsCromaToken();
       
        if (!$token_data['success']) {
            return null;
        }

        $oauth_access_token_esc = mysqli_real_escape_string($this->db, $token_data['oauth_access_token']);
        $api_token_esc          = mysqli_real_escape_string($this->db, $token_data['api_token']);
        $oauth_response_esc     = mysqli_real_escape_string($this->db, isset($token_data['oauth_response']) ? json_encode($token_data['oauth_response']) : '');
        $api_token_response_esc = mysqli_real_escape_string($this->db, isset($token_data['api_token_response']) ? json_encode($token_data['api_token_response']) : $token_data['api_token_raw']);
        $expires_at             = $this->calculateCromaTokenExpiresAt($token_data);

        mysqli_query($this->db, "DELETE FROM tcs_chroma_token_cache");
        mysqli_query($this->db, "INSERT INTO tcs_chroma_token_cache (oauth_access_token, api_token, oauth_response, api_token_response, expires_at, updated_at) VALUES ('$oauth_access_token_esc', '$api_token_esc', '$oauth_response_esc', '$api_token_response_esc', '$expires_at', NOW())");

        return $token_data['api_token'];
    }

    private function getTcsCromaTokens($force_refresh = false)
    {
        $this->ensureTcsTokenCacheTable();

        if (!$force_refresh) {
            $result = mysqli_query($this->db, "SELECT oauth_access_token, api_token, oauth_response, api_token_response, expires_at FROM tcs_chroma_token_cache ORDER BY id DESC LIMIT 1");
            $row = $result ? mysqli_fetch_assoc($result) : null;
            if ($row && !empty($row['oauth_access_token']) && !empty($row['api_token']) && strtotime($row['expires_at']) > time() + 60) {
                $cached_oauth_access_token = $this->extractCromaOauthTokenFromCacheRow($row);
                $cached_api_token = $this->extractCromaApiTokenFromCacheRow($row);
                if (!$this->isCromaApiTokenJwt($cached_oauth_access_token) && $this->isCromaApiTokenJwt($cached_api_token) && $this->isCromaTokenFresh($cached_api_token)) {
                    return [
                        "oauth_access_token" => $cached_oauth_access_token,
                        "api_token" => $cached_api_token
                    ];
                }
            }
        }

        $token_data = $this->generateTcsCromaToken();
        if (!$token_data['success']) {
            return null;
        }

        $this->saveTcsCromaTokenData($token_data);

        return [
            "oauth_access_token" => $token_data['oauth_access_token'],
            "api_token" => $token_data['api_token']
        ];
    }

    private function saveTcsCromaTokenData($token_data)
    {
        $oauth_access_token_esc = mysqli_real_escape_string($this->db, $token_data['oauth_access_token']);
        $api_token_esc          = mysqli_real_escape_string($this->db, $token_data['api_token']);
        $oauth_response_esc     = mysqli_real_escape_string($this->db, isset($token_data['oauth_response']) ? json_encode($token_data['oauth_response']) : '');
        $api_token_response_esc = mysqli_real_escape_string($this->db, isset($token_data['api_token_response']) ? json_encode($token_data['api_token_response']) : $token_data['api_token_raw']);
        $expires_at             = $this->calculateCromaTokenExpiresAt($token_data);

        mysqli_query($this->db, "DELETE FROM tcs_chroma_token_cache");
        mysqli_query($this->db, "INSERT INTO tcs_chroma_token_cache (oauth_access_token, api_token, oauth_response, api_token_response, expires_at, updated_at) VALUES ('$oauth_access_token_esc', '$api_token_esc', '$oauth_response_esc', '$api_token_response_esc', '$expires_at', NOW())");

        return $expires_at;
    }

    private function extractCromaApiTokenFromResponse($raw_token)
    {
        return $this->extractCromaAccessTokenFromValue($raw_token);
    }

    private function extractCromaApiTokenFromCacheRow($row)
    {
        if (!empty($row['api_token_response'])) {
            $api_token = $this->extractCromaApiTokenFromResponse($row['api_token_response']);
            if ($this->isCromaApiTokenJwt($api_token)) {
                return $api_token;
            }
        }

        return $this->extractCromaApiTokenFromResponse(isset($row['api_token']) ? $row['api_token'] : '');
    }

    private function extractCromaAccessTokenFromValue($raw_token)
    {
        if (is_array($raw_token)) {
            if (isset($raw_token['tokens']['access_token'])) { return trim((string)$raw_token['tokens']['access_token']); }
            if (isset($raw_token['access_token'])) { return trim((string)$raw_token['access_token']); }
            if (isset($raw_token['api_token'])) { return trim((string)$raw_token['api_token']); }
            if (isset($raw_token['token'])) { return trim((string)$raw_token['token']); }
            return '';
        }

        $token = trim((string)$raw_token);
        $decoded = json_decode($token, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $this->extractCromaAccessTokenFromValue($decoded);
        }

        return $token;
    }

    private function extractCromaOauthTokenFromCacheRow($row)
    {
        if (!empty($row['oauth_response'])) {
            $oauth_access_token = $this->extractCromaAccessTokenFromValue($row['oauth_response']);
            if ($oauth_access_token !== '') {
                return $oauth_access_token;
            }
        }

        return $this->extractCromaAccessTokenFromValue($row['oauth_access_token']);
    }

    private function isCromaApiTokenJwt($token)
    {
        $parts = explode('.', trim((string)$token));
        if (count($parts) < 2) {
            return false;
        }

        $payload = strtr($parts[1], '-_', '+/');
        $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
        $decoded = json_decode(base64_decode($payload), true);

        return is_array($decoded)
            && (
                (isset($decoded['user_name']) && $decoded['user_name'] === TCS_CROMA_APITOKEN_USERNAME)
                || (isset($decoded['empNum']) && $decoded['empNum'] === TCS_CROMA_APITOKEN_USERNAME)
            );
    }

    private function getCromaJwtExp($token)
    {
        $parts = explode('.', trim((string)$token));
        if (count($parts) < 2) {
            return 0;
        }

        $payload = strtr($parts[1], '-_', '+/');
        $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
        $decoded = json_decode(base64_decode($payload), true);

        return (is_array($decoded) && isset($decoded['exp'])) ? (int)$decoded['exp'] : 0;
    }

    private function isCromaTokenFresh($token, $buffer_seconds = 60)
    {
        $exp = $this->getCromaJwtExp($token);
        if ($exp <= 0) {
            return true;
        }

        return $exp > (time() + (int)$buffer_seconds);
    }

    private function calculateCromaTokenExpiresAt($token_data)
    {
        $fallback_exp = time() + (isset($token_data['expires_in']) ? (int)$token_data['expires_in'] : 1800);
        $api_token_exp = $this->getCromaJwtExp(isset($token_data['api_token']) ? $token_data['api_token'] : '');
        $expires_ts = $api_token_exp > 0 ? min($fallback_exp, $api_token_exp) : $fallback_exp;

        return date('Y-m-d H:i:s', $expires_ts - 60);
    }

    private function generateTcsCromaToken()
    {
        // Step 1: OAuth2 password-grant → access_token
        $ch = curl_init(TCS_CROMA_OAUTH2_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Basic " . TCS_CROMA_BASIC_TOKEN,
            "Content-Type: application/x-www-form-urlencoded"
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            "username"   => TCS_CROMA_USERNAME,
            "password"   => TCS_CROMA_PASSWORD,
            "grant_type" => "password"
        ]));
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw1 = curl_exec($ch);
        $err1 = curl_error($ch);
        curl_close($ch);
        if ($raw1 === false) {
            return ["success" => false, "error" => "OAuth2 call failed: " . $err1];
        }

        $oauth = json_decode($raw1, true);
        if (!isset($oauth['access_token'])) {
            return ["success" => false, "error" => "No access_token in OAuth2 response", "raw" => $raw1];
        }

        $access_token = $oauth['access_token'];
        $expires_in   = isset($oauth['expires_in']) ? (int)$oauth['expires_in'] : 1800;

        // Step 2: Exchange access_token → final API token
        $api_token_url = TCS_CROMA_APITOKEN_URL . '?' . http_build_query([
            "userName" => TCS_CROMA_APITOKEN_USERNAME,
            "password" => TCS_CROMA_APITOKEN_PASSWORD
        ]);
        $ch2 = curl_init($api_token_url);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $access_token
        ]);
        curl_setopt($ch2, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);

        $raw2 = curl_exec($ch2);
        $err2 = curl_error($ch2);
        curl_close($ch2);

        if ($raw2 === false) {
            return ["success" => false, "error" => "API token call failed: " . $err2];
        }

        // Response may be a plain string or JSON — handle both
        $api_token = trim($raw2);
        $decoded2  = json_decode($raw2, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            if (isset($decoded2['token']))     { $api_token = $decoded2['token']; }
            elseif (isset($decoded2['api_token'])) { $api_token = $decoded2['api_token']; }
            elseif (isset($decoded2['access_token'])) { $api_token = $decoded2['access_token']; }
            elseif (isset($decoded2['tokens']['access_token'])) { $api_token = $decoded2['tokens']['access_token']; }
        }

        return [
            "success" => true,
            "oauth_access_token" => $access_token,
            "api_token" => $api_token,
            "expires_in" => $expires_in,
            "oauth_response" => $oauth,
            "api_token_response" => (json_last_error() === JSON_ERROR_NONE) ? $decoded2 : null,
            "api_token_raw" => $raw2
        ];
    }

    private function ensureTcsTokenCacheTable()
    {
        mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS tcs_chroma_token_cache (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            oauth_access_token TEXT NULL,
            api_token TEXT NOT NULL,
            oauth_response LONGTEXT NULL,
            api_token_response LONGTEXT NULL,
            expires_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureColumnExists('tcs_chroma_token_cache', 'oauth_access_token', 'TEXT NULL AFTER id');
        $this->ensureColumnExists('tcs_chroma_token_cache', 'oauth_response', 'LONGTEXT NULL AFTER api_token');
        $this->ensureColumnExists('tcs_chroma_token_cache', 'api_token_response', 'LONGTEXT NULL AFTER oauth_response');
    }

    private function ensureColumnExists($table, $column, $definition)
    {
        $table_esc = mysqli_real_escape_string($this->db, $table);
        $column_esc = mysqli_real_escape_string($this->db, $column);
        $sql = mysqli_query($this->db, "SHOW COLUMNS FROM `$table_esc` LIKE '$column_esc'");
        if ($sql && mysqli_num_rows($sql) == 0) {
            mysqli_query($this->db, "ALTER TABLE `$table_esc` ADD `$column_esc` $definition");
        }
    }

    private function isLikelySyncBookingSqlError($reason)
    {
        $reason = strtolower(trim((string)$reason));
        if ($reason === "") return false;

        $sql_error_patterns = [
            'sql syntax',
            'mysqli',
            'duplicate entry',
            'unknown column',
            'doesn\'t exist',
            'cannot be null',
            'foreign key constraint',
            'data too long',
            'incorrect integer value',
            'incorrect datetime value',
            'column count doesn\'t match',
            'table definition has changed',
            'deadlock found',
            'lock wait timeout'
        ];
        foreach ($sql_error_patterns as $pattern) {
            if (strpos($reason, $pattern) !== false) {
                return true;
            }
        }
        return false;
    }

    private function tableColumnExists($table, $column)
    {
        $table_esc = mysqli_real_escape_string($this->db, $table);
        $column_esc = mysqli_real_escape_string($this->db, $column);
        $sql = mysqli_query($this->db, "SHOW COLUMNS FROM `$table_esc` LIKE '$column_esc'");
        return ($sql && mysqli_num_rows($sql) > 0);
    }

    // Test endpoint: GET/POST ?request=refreshtcstoken
    // Returns current cached token info + optionally force-refreshes
    public function refreshtcstoken()
    {
        $force = isset($_REQUEST['force']) && $_REQUEST['force'] === '1';

        $raw_data = $this->generateTcsCromaToken();

        if (!$raw_data['success']) {
            $this->response($this->json([
                "success" => false,
                "step"    => "token_generation_failed",
                "error"   => $raw_data['error'],
                "raw"     => isset($raw_data['raw']) ? $raw_data['raw'] : null
            ]), 200);
            return;
        }

        // Store in DB
        $this->ensureTcsTokenCacheTable();
        $oauth_access_token_esc = mysqli_real_escape_string($this->db, $raw_data['oauth_access_token']);
        $api_token_esc          = mysqli_real_escape_string($this->db, $raw_data['api_token']);
        $oauth_response_esc     = mysqli_real_escape_string($this->db, isset($raw_data['oauth_response']) ? json_encode($raw_data['oauth_response']) : '');
        $api_token_response_esc = mysqli_real_escape_string($this->db, isset($raw_data['api_token_response']) ? json_encode($raw_data['api_token_response']) : $raw_data['api_token_raw']);
        $expires_at             = $this->calculateCromaTokenExpiresAt($raw_data);
        mysqli_query($this->db, "DELETE FROM tcs_chroma_token_cache");
        mysqli_query($this->db, "INSERT INTO tcs_chroma_token_cache (oauth_access_token, api_token, oauth_response, api_token_response, expires_at, updated_at) VALUES ('$oauth_access_token_esc', '$api_token_esc', '$oauth_response_esc', '$api_token_response_esc', '$expires_at', NOW())");

        $this->response($this->json([
            "success"         => true,
            "message"         => "Token generated and stored in DB",
            "oauth_access_token" => $raw_data['oauth_access_token'],
            "api_token"       => $raw_data['api_token'],
            "expires_in_sec"  => $raw_data['expires_in'],
            "expires_at"      => $expires_at,
            "db_saved"        => mysqli_affected_rows($this->db) >= 0
        ]), 200);
    }

    private function autoCreateAvailableModes($normalized)
    {
        $created = [];
        $skipped = [];

        if (!empty($normalized["flightRequests"])) {
            $created[] = [
                "mode" => "flight",
                "status" => "pending_integration",
                "note" => "Flight add-booking endpoint exists (addFlightBooking) but requires full booking payload and token."
            ];
        } else {
            $skipped[] = ["mode" => "flight", "reason" => "No flight request found"];
        }

        if (!empty($normalized["busRequests"])) {
            $created[] = [
                "mode" => "bus",
                "status" => "pending_integration",
                "note" => "Bus add-booking endpoint exists (addBusBookings) but requires full booking payload and token."
            ];
        } else {
            $skipped[] = ["mode" => "bus", "reason" => "No bus request found"];
        }

        if (!empty($normalized["trainRequests"])) {
            $skipped[] = ["mode" => "train", "reason" => "No add-train endpoint in this API file"];
        }
        if (!empty($normalized["cabRequests"])) {
            $skipped[] = ["mode" => "cab", "reason" => "No add-cab/taxi endpoint in this API file"];
        }
        return [
            "enabled" => true,
            "created" => $created,
            "skipped" => $skipped
        ];
    }

    private function normalizeDateToSql($dmy)
    {
        if (!$dmy) return null;
        $dmy = trim($dmy);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dmy)) return $dmy;
        $dt = DateTime::createFromFormat('d-m-Y', $dmy);
        if ($dt instanceof DateTime) return $dt->format('Y-m-d');
        return null;
    }

    private function normalizeDateTimeForTimeRange($value)
    {
        $value = trim((string)$value);
        if ($value === '') return '';

        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}$/', $value)) {
            return $value;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}\s+\d{2}:\d{2}$/', $value)) {
            $dt = DateTime::createFromFormat('d-m-Y H:i', $value);
            if ($dt instanceof DateTime) return $dt->format('Y-m-d H:i');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value . ' 11:55';
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $value)) {
            $d = $this->normalizeDateToSql($value);
            if ($d) return $d . ' 11:55';
        }

        return '';
    }

    private function normalizeHotelTimeToSql($time_value)
    {
        $time_value = trim((string)$time_value);
        if ($time_value === '') return '';

        $time_value = preg_replace('/\s+/', ' ', strtoupper($time_value));
        $time_value = str_replace('.', ':', $time_value);

        if (preg_match('/^(\d{1,2}):([0-5]\d)\s*(AM|PM)?$/', $time_value, $m)) {
            $hour = (int)$m[1];
            $minute = (int)$m[2];
            $ampm = isset($m[3]) ? $m[3] : '';

            if ($ampm !== '') {
                if ($hour < 1 || $hour > 12) return '';
                if ($ampm === 'PM' && $hour < 12) $hour += 12;
                if ($ampm === 'AM' && $hour === 12) $hour = 0;
            } elseif ($hour > 23) {
                return '';
            }

            return sprintf('%02d:%02d:00', $hour, $minute);
        }

        if (preg_match('/^(\d{1,2})\s*(AM|PM)$/', $time_value, $m)) {
            $hour = (int)$m[1];
            if ($hour < 1 || $hour > 12) return '';
            if ($m[2] === 'PM' && $hour < 12) $hour += 12;
            if ($m[2] === 'AM' && $hour === 12) $hour = 0;
            return sprintf('%02d:00:00', $hour);
        }

        return '';
    }

    private function extractHotelTimesFromAccomComment($comment)
    {
        $comment = trim((string)$comment);
        $times = array('checkIn' => '', 'checkOut' => '');
        if ($comment === '') return $times;

        preg_match_all('/\b(?:[01]?\d|2[0-3])[:.][0-5]\d\s*(?:AM|PM|am|pm)?\b|\b(?:1[0-2]|0?[1-9])\s*(?:AM|PM|am|pm)\b/', $comment, $matches);
        if (empty($matches[0])) return $times;

        $parsed = array();
        foreach ($matches[0] as $raw_time) {
            $normalized = $this->normalizeHotelTimeToSql($raw_time);
            if ($normalized !== '') {
                $parsed[] = $normalized;
            }
        }

        if (isset($parsed[0])) $times['checkIn'] = $parsed[0];
        if (isset($parsed[1])) $times['checkOut'] = $parsed[1];
        return $times;
    }

    private function extractFirstTimeFromText($text)
    {
        $text = trim((string)$text);
        if ($text === '') return '';

        if (!preg_match('/\b(?:[01]?\d|2[0-3])[:.][0-5]\d\s*(?:AM|PM|am|pm)?\b|\b(?:1[0-2]|0?[1-9])\s*(?:AM|PM|am|pm)\b/', $text, $match)) {
            return '';
        }

        return $this->normalizeHotelTimeToSql($match[0]);
    }

    private function extractFlightDepartureTimeFromComment($comment)
    {
        $comment = trim((string)$comment);
        if ($comment === '') return '';

        if (preg_match('/departure\s*time\s*[:\-]?\s*((?:[01]?\d|2[0-3])[:.][0-5]\d\s*(?:AM|PM|am|pm)?|(?:1[0-2]|0?[1-9])\s*(?:AM|PM|am|pm))/i', $comment, $match)) {
            return $this->normalizeHotelTimeToSql($match[1]);
        }

        preg_match_all('/\b(?:[01]?\d|2[0-3])[:.][0-5]\d\s*(?:AM|PM|am|pm)?\b|\b(?:1[0-2]|0?[1-9])\s*(?:AM|PM|am|pm)\b/', $comment, $matches);
        if (empty($matches[0])) return '';

        $time_index = isset($matches[0][1]) ? 1 : 0;
        return $this->normalizeHotelTimeToSql($matches[0][$time_index]);
    }

    private function hasExistingBookingForRequestIdByService($request_id, $service_type)
    {
        $rid = mysqli_real_escape_string($this->db, trim((string)$request_id));
        $svc = strtoupper(trim((string)$service_type));
        if ($rid === "" || $svc === "") return false;

        switch ($svc) {
            case "TA":
                $sql = mysqli_query($this->db, "SELECT id FROM flight_bookings WHERE external_booking_id = '$rid' LIMIT 1");
                return ($sql && mysqli_num_rows($sql) > 0);
            case "ACC":
                $sql = mysqli_query($this->db, "SELECT id FROM hotel_bookings WHERE external_booking_id = '$rid' LIMIT 1");
                return ($sql && mysqli_num_rows($sql) > 0);
            case "TB":
                $bus_request_filters = [];
                if ($this->tableColumnExists('bus_bookings', 'external_booking_id')) {
                    $bus_request_filters[] = "external_booking_id = '$rid'";
                }
                if ($this->tableColumnExists('bus_bookings', 'tr_no')) {
                    $bus_request_filters[] = "tr_no = '$rid'";
                }
                if (empty($bus_request_filters)) {
                    return false;
                }
                $sql = mysqli_query($this->db, "SELECT id FROM bus_bookings WHERE (" . implode(" OR ", $bus_request_filters) . ") LIMIT 1");
                return ($sql && mysqli_num_rows($sql) > 0);
            case "TT":
                $sql = mysqli_query($this->db, "SELECT id FROM train_bookings WHERE external_booking_id = '$rid' LIMIT 1");
                return ($sql && mysqli_num_rows($sql) > 0);
            case "TC":
                $sql = mysqli_query($this->db, "SELECT id FROM bookings WHERE external_reference_no = '$rid' LIMIT 1");
                return ($sql && mysqli_num_rows($sql) > 0);
            default:
                return false;
        }
    }

    private function createFlightBookingsFromNormalized($normalized)
    {
        $result = [
            "attempted" => false,
            "inserted" => [],
            "skipped" => [],
            "errors" => []
        ];

        $flight_reqs = isset($normalized["flightRequests"]) && is_array($normalized["flightRequests"]) ? $normalized["flightRequests"] : [];
        if (empty($flight_reqs)) {
            $result["skipped"][] = ["reason" => "No flight request found"];
            return $result;
        }

        $result["attempted"] = true;
        $tr_no = isset($normalized["requestId"]) ? $normalized["requestId"] : "";
        $purpose = isset($normalized["trvlReqBean"]["purposeSubValue"]) ? $normalized["trvlReqBean"]["purposeSubValue"] : "";
        $trip_type_request = isset($normalized["trvlReqBean"]["trvlType"]) ? $normalized["trvlReqBean"]["trvlType"] : "";
        $booking_datetime = date('Y-m-d H:i:s');

        mysqli_begin_transaction($this->db);
        try {
            foreach ($flight_reqs as $idx => $flight) {
                $from_city = isset($flight["airTrvlFromValue"]) ? mysqli_real_escape_string($this->db, $flight["airTrvlFromValue"]) : "";
                $to_city = isset($flight["airTrvlToValue"]) ? mysqli_real_escape_string($this->db, $flight["airTrvlToValue"]) : "";
                $departure_date = $this->normalizeDateToSql(isset($flight["airTrvlDepart"]) ? $flight["airTrvlDepart"] : "");
                $return_date = $this->normalizeDateToSql(isset($flight["airTrvlReturn"]) ? $flight["airTrvlReturn"] : "");
                $departure_time = $this->extractFlightDepartureTimeFromComment(isset($flight["airTrvlComm"]) ? $flight["airTrvlComm"] : "");
                if ($departure_time === "") {
                    $departure_time = "00:00:00";
                }
                $departure_datetime_taxivaxi = $departure_date ? ($departure_date . " " . $departure_time) : null;
                $seat_type = isset($flight["airTrvlClassValue"]) ? mysqli_real_escape_string($this->db, $flight["airTrvlClassValue"]) : "Economy";
                $no_of_seats = isset($flight["airTrvlTotPerson"]) ? (int)$flight["airTrvlTotPerson"] : 1;
                if ($no_of_seats <= 0) $no_of_seats = 1;

                $trip_type = "One Way";
                $trip_type_request_norm = strtoupper(trim((string)$trip_type_request));
                if (in_array($trip_type_request_norm, ["RT", "ROUNDTRIP", "ROUND TRIP"])) {
                    $trip_type = "Round Trip";
                } elseif (in_array($trip_type_request_norm, ["OW", "ONEWAY", "ONE WAY"])) {
                    $trip_type = "One Way";
                } elseif (in_array($trip_type_request_norm, ["MC", "MULTICITY", "MULTI CITY"])) {
                    $trip_type = "Multicity";
                } else {
                    // Fallback when trvlType is missing/unknown.
                    if (!empty($return_date) && !empty($departure_date) && $return_date !== $departure_date) {
                        $trip_type = "Round Trip";
                    }
                }

                $passengers = isset($flight["persTravellingDet"]) && is_array($flight["persTravellingDet"]) ? $flight["persTravellingDet"] : [];
                if (empty($passengers)) {
                    $result["skipped"][] = ["index" => $idx, "reason" => "No passengers in flight request"];
                    continue;
                }

                $first_emp_cid = isset($passengers[0]["empId"]) ? mysqli_real_escape_string($this->db, $passengers[0]["empId"]) : "";
                if ($first_emp_cid === "") {
                    $result["errors"][] = ["index" => $idx, "reason" => "Missing empId in first passenger"];
                    continue;
                }

                $ctx = $this->findEmployeeContextByEmpId($first_emp_cid);
                if (!$ctx) {
                    $result["errors"][] = ["index" => $idx, "reason" => "No employee mapping found for empId " . $first_emp_cid];
                    continue;
                }

                $admin_id = (int)$ctx["admin_id"];
                $group_id = (int)$ctx["group_id"];
                $subgroup_id = (int)$ctx["subgroup_id"];
                $user_id = (int)$ctx["user_id"];
                $booking_email = "";

                $zone_name = "";
                $z = mysqli_query($this->db, "SELECT zone_name FROM `groups` WHERE id = '$group_id' LIMIT 1");
                if ($z && mysqli_num_rows($z) > 0) {
                    $zr = mysqli_fetch_assoc($z);
                    $zone_name = mysqli_real_escape_string($this->db, $zr["zone_name"]);
                }

                $departure_date_sql = $departure_date ? "'" . mysqli_real_escape_string($this->db, $departure_date) . "'" : "NULL";
                $return_date_sql = $return_date ? "'" . mysqli_real_escape_string($this->db, $return_date) . "'" : "NULL";
                $departure_datetime_taxivaxi_sql = $departure_datetime_taxivaxi ? "'" . mysqli_real_escape_string($this->db, $departure_datetime_taxivaxi) . "'" : "NULL";

                $dup = mysqli_query($this->db, "SELECT id, reference_no FROM flight_bookings
                    WHERE external_booking_id = '$tr_no'
                    AND from_city = '$from_city'
                    AND to_city = '$to_city'
                    AND departure_date = $departure_date_sql
                    LIMIT 1");
                if ($dup && mysqli_num_rows($dup) > 0) {
                    $dupr = mysqli_fetch_assoc($dup);
                    $relation_result = $this->ensureTaxiBookingRelations((int)$dupr["id"], $ctx);
                    if (!$relation_result["success"]) {
                        $result["errors"][] = ["index" => $idx, "reason" => $relation_result["error"]];
                        continue;
                    }
                    $result["skipped"][] = [
                        "index" => $idx,
                        "reason" => "Already exists for requestId",
                        "booking_id" => $dupr["id"],
                        "reference_no" => $dupr["reference_no"],
                        "relations" => $relation_result
                    ];
                    continue;
                }

                $purpose_esc = mysqli_real_escape_string($this->db, $purpose);
                $trip_type_esc = mysqli_real_escape_string($this->db, $trip_type);
                
                $insert = mysqli_query($this->db, "INSERT INTO flight_bookings (
                    admin_id, group_id, subgroup_id, approver_id, user_id, from_city, to_city, seat_type,
                    departure_date, return_date, preferred_flight, no_of_seats, assessment_code, reason_of_booking,
                    spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,
                    assessment_city, taxivaxi_user_id, billing_entity, booking_email, tr_no, zone_name,
                    trip_type, flight_type, event_id, is_personal_booking, external_booking_id, status_spoc, departure_datetime_taxivaxi
                ) VALUES (
                    '$admin_id', '$group_id', '$subgroup_id', '0', '$user_id', '$from_city', '$to_city', '$seat_type',
                    $departure_date_sql, $return_date_sql, '', '$no_of_seats', '', '$purpose_esc',
                    '', '0', '', '1', '$booking_datetime', 'Flight',
                    '', '0', 'Tata Consultancy Services Limited', '', '', '$zone_name',
                    '$trip_type_esc', 'Domestic', 0, '0', '" . mysqli_real_escape_string($this->db, $tr_no) . "', 1, $departure_datetime_taxivaxi_sql
                )");
                if (!$insert) {
                    $result["errors"][] = ["index" => $idx, "reason" => mysqli_error($this->db)];
                    continue;
                }

                $booking_id = mysqli_insert_id($this->db);
                $reference_no = "TVFLY" . str_pad($booking_id, 4, "0", STR_PAD_LEFT);
                mysqli_query($this->db, "UPDATE flight_bookings
                    SET reference_no = '$reference_no', created_by = '$user_id', created_type = 'TCS CROMA', is_app_web = '1'
                    WHERE id = '$booking_id'");

                $passenger_text = [];
                foreach ($passengers as $pax) {
                    $emp_cid = isset($pax["empId"]) ? mysqli_real_escape_string($this->db, $pax["empId"]) : "";
                    if ($emp_cid === "") continue;
                    $pr = $this->findPeopleByEmpId($emp_cid);
                    if ($pr) {
                        $pid = (int)$pr["id"];
                        mysqli_query($this->db, "INSERT INTO people_flight_bookings (booking_id, people_id) VALUES ('$booking_id', '$pid')");
                        $passenger_text[] = $pr["people_name"] . " (" . $pr["people_contact"] . ")";
                    }
                }
                if (!empty($passenger_text)) {
                    $ptext = mysqli_real_escape_string($this->db, implode("<br>", $passenger_text));
                    mysqli_query($this->db, "UPDATE flight_bookings SET passenger_details = '$ptext' WHERE id = '$booking_id'");
                }

                $result["inserted"][] = [
                    "index" => $idx,
                    "booking_id" => $booking_id,
                    "reference_no" => $reference_no,
                    "from" => isset($flight["airTrvlFromValue"]) ? $flight["airTrvlFromValue"] : "",
                    "to" => isset($flight["airTrvlToValue"]) ? $flight["airTrvlToValue"] : "",
                    "airTrvlComm" => isset($flight["airTrvlComm"]) ? $flight["airTrvlComm"] : "",
                    "departure_datetime_taxivaxi" => $departure_datetime_taxivaxi
                ];
            }

            if (!empty($result["errors"])) {
                mysqli_rollback($this->db);
                $result["rolled_back"] = true;
            } else {
                mysqli_commit($this->db);
                $result["rolled_back"] = false;
            }
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $result["errors"][] = ["reason" => $e->getMessage()];
            $result["rolled_back"] = true;
        }

        return $result;
    }

    private function resolvePrimaryEmployeeContext($normalized, $input)
    {
        $emp_candidates = [];
        $sources = ["flightRequests", "trainRequests", "busRequests", "cabRequests", "hotelRequests"];
        foreach ($sources as $src) {
            if (empty($normalized[$src]) || !is_array($normalized[$src])) {
                continue;
            }
            foreach ($normalized[$src] as $req) {
                foreach (["empId", "empNum", "employeeId", "employeeCode", "personnelNumber"] as $request_emp_key) {
                    if (!empty($req[$request_emp_key])) {
                        $emp_candidates[] = trim((string)$req[$request_emp_key]);
                    }
                }
                if (!empty($req["persTravellingDet"]) && is_array($req["persTravellingDet"])) {
                    foreach ($req["persTravellingDet"] as $pax) {
                        foreach (["empId", "empNum", "employeeId", "employeeCode", "personnelNumber"] as $passenger_emp_key) {
                            if (!empty($pax[$passenger_emp_key])) {
                                $emp_candidates[] = trim((string)$pax[$passenger_emp_key]);
                            }
                        }
                    }
                }
            }
        }

        $emp_personal = isset($normalized["empPersonalDet"]) && is_array($normalized["empPersonalDet"]) ? $normalized["empPersonalDet"] : [];
        if (isset($emp_personal[0]) && is_array($emp_personal[0])) {
            $emp_personal = $emp_personal[0];
        }
        foreach (["empId", "empNum", "employeeId", "employeeCode", "employeeNumber", "personnelNumber", "personnelNo"] as $emp_id_key) {
            if (!empty($emp_personal[$emp_id_key])) {
                $emp_candidates[] = trim((string)$emp_personal[$emp_id_key]);
            }
        }

        $trvl_req_bean = isset($normalized["trvlReqBean"]) && is_array($normalized["trvlReqBean"]) ? $normalized["trvlReqBean"] : [];
        foreach (["empId", "empNum", "employeeId", "employeeCode", "employeeNumber", "personnelNumber", "personnelNo"] as $emp_id_key) {
            if (!empty($trvl_req_bean[$emp_id_key])) {
                $emp_candidates[] = trim((string)$trvl_req_bean[$emp_id_key]);
            }
        }

        if (isset($input["empNum"]) && trim($input["empNum"]) !== "") {
            $emp_candidates[] = trim($input["empNum"]);
        }
        if (isset($input["userVendorAssigned"]) && trim($input["userVendorAssigned"]) !== "") {
            $emp_candidates[] = trim($input["userVendorAssigned"]);
        }

        $emp_candidates = array_values(array_unique(array_filter($emp_candidates, function ($emp_id) {
            return trim((string)$emp_id) !== "";
        })));

        foreach ($emp_candidates as $emp_cid) {
            $ctx = $this->findEmployeeContextByEmpId($emp_cid);
            if ($ctx) {
                $ctx["emp_cid"] = $emp_cid;
                return $ctx;
            }
        }

        // Hotel-only payloads may not include empId in travel mode blocks.
        // Fallback to employee details from empPersonalDet using strict matching.
        $emp_name = "";
        foreach (["empName", "empNameValue", "employeeName", "employeeFullName", "name"] as $emp_name_key) {
            if (!empty($emp_personal[$emp_name_key])) {
                $emp_name = trim((string)$emp_personal[$emp_name_key]);
                break;
            }
        }
        $base_location = "";
        foreach (["baseLocation", "empBaseLocation", "location"] as $location_key) {
            if (!empty($emp_personal[$location_key])) {
                $base_location = trim((string)$emp_personal[$location_key]);
                break;
            }
        }

        if ($emp_name === "") {
            return null;
        }

        $emp_name_esc = mysqli_real_escape_string($this->db, $emp_name);
        $base_location_esc = mysqli_real_escape_string($this->db, $base_location);

        $by_name_sql = mysqli_query($this->db, "SELECT p.id, p.user_id, p.group_id, p.subgroup_id, p.admin_id, p.people_email, p.people_contact, p.people_name,
            p.people_cid, p.external_people_id, u.email AS user_email
            FROM people p
            LEFT JOIN users u ON p.user_id = u.id
            WHERE p.people_name = '$emp_name_esc'
            ORDER BY id DESC");
        if (!$by_name_sql || mysqli_num_rows($by_name_sql) === 0) {
            return null;
        }

        $rows = [];
        while ($r = mysqli_fetch_assoc($by_name_sql)) {
            $rows[] = $r;
        }

        if ($base_location_esc !== "") {
            $location_matched = [];
            foreach ($rows as $r) {
                $pid = (int)$r["id"];
                $lc = mysqli_query($this->db, "SELECT id FROM people WHERE id = '$pid' AND LOWER(TRIM(home_city)) = LOWER(TRIM('$base_location_esc')) LIMIT 1");
                if ($lc && mysqli_num_rows($lc) > 0) {
                    $location_matched[] = $r;
                }
            }
            if (!empty($location_matched)) {
                $rows = $location_matched;
            }
        }

        if (count($rows) !== 1) {
            return null;
        }

        $picked = $rows[0];
        if ((int)$picked["user_id"] <= 0 || (int)$picked["group_id"] <= 0 || (int)$picked["subgroup_id"] <= 0 || (int)$picked["admin_id"] <= 0) {
            return null;
        }

        return [
            "people_id" => (int)$picked["id"],
            "user_id" => (int)$picked["user_id"],
            "group_id" => (int)$picked["group_id"],
            "subgroup_id" => (int)$picked["subgroup_id"],
            "admin_id" => (int)$picked["admin_id"],
            "people_email" => $picked["people_email"],
            "people_contact" => $picked["people_contact"],
            "people_name" => $picked["people_name"],
            "user_email" => $picked["user_email"],
            "emp_cid" => isset($picked["people_cid"]) ? $picked["people_cid"] : (!empty($emp_candidates) ? $emp_candidates[0] : ""),
            "baseLocation" => $base_location
        ];
    }

    private function findPeopleByEmpId($emp_cid)
    {
        $emp_cid_esc = mysqli_real_escape_string($this->db, trim((string)$emp_cid));
        if ($emp_cid_esc === "") {
            return null;
        }
        $external_emp_id = mysqli_real_escape_string($this->db, "TV" . $emp_cid_esc);

        $sql = mysqli_query($this->db, "SELECT id, people_name, people_contact, people_email, people_cid, external_people_id, user_id, group_id, subgroup_id, admin_id
            FROM people
            WHERE people_cid = '$emp_cid_esc'
                OR external_people_id = '$external_emp_id'
                OR external_people_id = '$emp_cid_esc'
            ORDER BY (CASE
                WHEN people_cid = '$emp_cid_esc' THEN 0
                WHEN external_people_id = '$external_emp_id' THEN 1
                ELSE 2
            END), id DESC
            LIMIT 1");
        if (!$sql || mysqli_num_rows($sql) === 0) {
            return null;
        }
        return mysqli_fetch_assoc($sql);
    }

    private function findEmployeeContextByEmpId($emp_cid)
    {
        $person = $this->findPeopleByEmpId($emp_cid);
        if (!$person) {
            return null;
        }

        $people_id = (int)$person["id"];
        $user_id = (int)$person["user_id"];
        $group_id = (int)$person["group_id"];
        $subgroup_id = (int)$person["subgroup_id"];
        $admin_id = (int)$person["admin_id"];

        // Backfill organizational context when not present on people row.
        if ($user_id > 0 && ($group_id <= 0 || $subgroup_id <= 0 || $admin_id <= 0)) {
            $us = mysqli_query($this->db, "SELECT id, admin_id, group_id, subgroup_id, email FROM users WHERE id = '$user_id' LIMIT 1");
            if ($us && mysqli_num_rows($us) > 0) {
                $ur = mysqli_fetch_assoc($us);
                if ($group_id <= 0) $group_id = (int)$ur["group_id"];
                if ($subgroup_id <= 0) $subgroup_id = (int)$ur["subgroup_id"];
                if ($admin_id <= 0) $admin_id = (int)$ur["admin_id"];
                $user_email = $ur["email"];
            } else {
                $user_email = "";
            }
        } else {
            $user_email = "";
        }

        if ($user_id <= 0 || $group_id <= 0 || $subgroup_id <= 0 || $admin_id <= 0) {
            return null;
        }

        if ($user_email === "") {
            $uesc = mysqli_real_escape_string($this->db, (string)$user_id);
            $us2 = mysqli_query($this->db, "SELECT email FROM users WHERE id = '$uesc' LIMIT 1");
            if ($us2 && mysqli_num_rows($us2) > 0) {
                $ur2 = mysqli_fetch_assoc($us2);
                $user_email = $ur2["email"];
            }
        }

        return [
            "people_id" => $people_id,
            "user_id" => $user_id,
            "group_id" => $group_id,
            "subgroup_id" => $subgroup_id,
            "admin_id" => $admin_id,
            "people_email" => $person["people_email"],
            "people_contact" => $person["people_contact"],
            "people_name" => $person["people_name"],
            "user_email" => $user_email
        ];
    }

    private function dateDiffDaysInclusive($fromYmd, $toYmd)
    {
        if (!$fromYmd || !$toYmd) return 1;
        try {
            $a = new DateTime($fromYmd);
            $b = new DateTime($toYmd);
            $diff = (int)$a->diff($b)->format('%a');
            return max(1, $diff);
        } catch (Exception $e) {
            return 1;
        }
    }

    private function normalizeRoomOccupancy($roomGuestText)
    {
        $t = strtolower(trim((string)$roomGuestText));
        if ($t === "") return "Single";
        if (strpos($t, "3") !== false && strpos($t, "person") !== false) return "Triple";
        if (strpos($t, "2") !== false && strpos($t, "person") !== false) return "Double";
        return "Single";
    }

    private function createHotelBookingsFromNormalized($normalized, $input)
    {
        $result = [
            "attempted" => false,
            "inserted" => [],
            "skipped" => [],
            "errors" => []
        ];

        $hotel_reqs = isset($normalized["hotelRequests"]) && is_array($normalized["hotelRequests"]) ? $normalized["hotelRequests"] : [];
        if (empty($hotel_reqs)) {
            $result["skipped"][] = ["reason" => "No hotel request found"];
            return $result;
        }

        $ctx = $this->resolvePrimaryEmployeeContext($normalized, $input);
        if (!$ctx) {
            $candidate_emp_ids = [];
            foreach ($hotel_reqs as $hotel) {
                if (!empty($hotel["persTravellingDet"]) && is_array($hotel["persTravellingDet"])) {
                    foreach ($hotel["persTravellingDet"] as $pax) {
                        if (!empty($pax["empId"])) {
                            $candidate_emp_ids[] = trim((string)$pax["empId"]);
                        }
                    }
                }
            }
            $emp_personal = isset($normalized["empPersonalDet"]) && is_array($normalized["empPersonalDet"]) ? $normalized["empPersonalDet"] : [];
            if (isset($emp_personal[0]) && is_array($emp_personal[0])) {
                $emp_personal = $emp_personal[0];
            }
            foreach (["empId", "empNum", "employeeId", "employeeCode", "personnelNumber"] as $emp_id_key) {
                if (!empty($emp_personal[$emp_id_key])) {
                    $candidate_emp_ids[] = trim((string)$emp_personal[$emp_id_key]);
                }
            }
            $result["errors"][] = [
                "reason" => "Could not resolve employee context (empNum/empId mapping missing)",
                "candidateEmpIds" => array_values(array_unique($candidate_emp_ids))
            ];
            return $result;
        }

        $result["attempted"] = true;
        $tr_no = isset($normalized["requestId"]) ? $normalized["requestId"] : "";
        $purpose = isset($normalized["trvlReqBean"]["purposeSubValue"]) ? $normalized["trvlReqBean"]["purposeSubValue"] : "";
        $chroma_trip_type_raw = isset($normalized["trvlReqBean"]["trvlType"]) ? trim((string)$normalized["trvlReqBean"]["trvlType"]) : "";
        $chroma_trip_type_key = strtoupper(preg_replace('/[^A-Z0-9]+/', '', $chroma_trip_type_raw));
        $chroma_trip_type = "UNKNOWN";
        if (in_array($chroma_trip_type_key, ["MC", "MULTICITY"], true)) {
            $chroma_trip_type = "MULTICITY";
        } elseif (in_array($chroma_trip_type_key, ["RT", "ROUNDTRIP"], true)) {
            $chroma_trip_type = "ROUND_TRIP";
        } elseif (in_array($chroma_trip_type_key, ["OW", "ONEWAY"], true)) {
            $chroma_trip_type = "ONE_WAY";
        }
        $booking_datetime = date('Y-m-d H:i:s');

        $admin_id = (int)$ctx["admin_id"];
        $group_id = (int)$ctx["group_id"];
        $subgroup_id = (int)$ctx["subgroup_id"];
        $user_id = (int)$ctx["user_id"];
        $people_id = (int)$ctx["people_id"];
        $booking_email = "";
        $contact_1 = mysqli_real_escape_string($this->db, (string)$ctx["people_contact"]);
        $from_city = isset($ctx["baseLocation"]) ? mysqli_real_escape_string($this->db, $ctx["baseLocation"]) : "";

        $zone_name = "";
        $z = mysqli_query($this->db, "SELECT zone_name FROM `groups` WHERE id = '$group_id' LIMIT 1");
        if ($z && mysqli_num_rows($z) > 0) {
            $zr = mysqli_fetch_assoc($z);
            $zone_name = mysqli_real_escape_string($this->db, $zr["zone_name"]);
        }

        mysqli_begin_transaction($this->db);
        try {
            foreach ($hotel_reqs as $idx => $hotel) {
                $city = isset($hotel["accomTrvlCityValue"]) ? mysqli_real_escape_string($this->db, $hotel["accomTrvlCityValue"]) : "";
                $city_id = 0;
                if ($city !== "") {
                    $city_sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city' LIMIT 1");
                    if (!$city_sql || mysqli_num_rows($city_sql) === 0) {
                        $city_sql = mysqli_query($this->db, "SELECT id FROM cities WHERE LOWER(TRIM(name)) = LOWER(TRIM('$city')) LIMIT 1");
                    }
                    if ($city_sql && mysqli_num_rows($city_sql) > 0) {
                        $city_row = mysqli_fetch_assoc($city_sql);
                        $city_id = (int)$city_row["id"];
                    }
                }
                $check_in = $this->normalizeDateToSql(isset($hotel["accomTrvlCheckIn"]) ? $hotel["accomTrvlCheckIn"] : "");
                $check_out = $this->normalizeDateToSql(isset($hotel["accomTrvlCheckOut"]) ? $hotel["accomTrvlCheckOut"] : "");
                $hotel_times = $this->extractHotelTimesFromAccomComment(isset($hotel["accomTrvlComm"]) ? $hotel["accomTrvlComm"] : "");
                $check_in_time = $hotel_times["checkIn"] !== "" ? $hotel_times["checkIn"] : "12:00:00";
                $check_out_time = $hotel_times["checkOut"] !== "" ? $hotel_times["checkOut"] : "12:00:00";
                $arrival_datetime = $check_in ? ($check_in . " " . $check_in_time) : null;
                $dep_datetime = $check_out ? ($check_out . " " . $check_out_time) : null;
                $room_guest = isset($hotel["accomTrvlRoomGuest"]) ? $hotel["accomTrvlRoomGuest"] : "1 Person(s)/ 1 Room(s)";
                $room_occupancy = $this->normalizeRoomOccupancy($room_guest);
                $nearby_location = isset($hotel["accomTrvlWithinKmValue"]) ? mysqli_real_escape_string($this->db, (string)$hotel["accomTrvlWithinKmValue"]) : "";
                $arrival_details = isset($hotel["accomTrvlLandmark"]) ? mysqli_real_escape_string($this->db, (string)$hotel["accomTrvlLandmark"]) : "";
                $meal_plan = isset($hotel["accomTrvlMoreOptnValue"]) ? mysqli_real_escape_string($this->db, (string)$hotel["accomTrvlMoreOptnValue"]) : "";
                $no_of_seats = 1;
                $days = $this->dateDiffDaysInclusive($check_in, $check_out);

                if ($city === "" || !$arrival_datetime || !$dep_datetime) {
                    $result["errors"][] = ["index" => $idx, "reason" => "Missing city/checkin/checkout"];
                    continue;
                }

                $arr_esc = mysqli_real_escape_string($this->db, $arrival_datetime);
                $dep_esc = mysqli_real_escape_string($this->db, $dep_datetime);
                $dup = mysqli_query($this->db, "SELECT id, reference_no FROM hotel_bookings
                    WHERE external_booking_id = '" . mysqli_real_escape_string($this->db, $tr_no) . "'
                    AND city = '$city'
                    AND arrival_datetime = '$arr_esc'
                    AND dep_datetime = '$dep_esc'
                    LIMIT 1");
                if ($dup && mysqli_num_rows($dup) > 0) {
                    $dupr = mysqli_fetch_assoc($dup);
                    $result["skipped"][] = ["index" => $idx, "reason" => "Already exists for requestId", "booking_id" => $dupr["id"], "reference_no" => $dupr["reference_no"]];
                    continue;
                }

                $purpose_esc = mysqli_real_escape_string($this->db, $purpose);
                $default_room_type = '1';
                $insert = mysqli_query($this->db, "INSERT INTO hotel_bookings (
                    external_booking_id, room_type, room_type_2, from_city, city, city_id, booking_date, arrival_datetime, dep_datetime,
                    arrival_details, days, tr_no, contact_1, daily_breakfast, created, modified, user_id, admin_id, group_id, subgroup_id,
                    reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed, status, status_auth1, status_auth2,
                    auth_accept_time, assessment_city, billing_entity, is_offline, taxivaxi_user_id, booking_email, zone_name,
                    is_personal_booking, meal_plan, is_extra_bed, is_self_parking,created_type
                ) VALUES (
                    '" . mysqli_real_escape_string($this->db, $tr_no) . "', '$default_room_type', '$default_room_type', '$from_city', '$city', '$city_id', '$booking_datetime', '$arr_esc', '$dep_esc',
                    '$arrival_details', '$days', '', '$contact_1', '0', '$booking_datetime', '$booking_datetime',
                    '$user_id', '$admin_id', '$group_id', '$subgroup_id', '$purpose_esc', '$no_of_seats', '$nearby_location', '', '$room_occupancy', '0',
                    'Booking Requested', '0', '0', '', '', 'Tata Consultancy Services Limited', '0', '0', '$booking_email', '$zone_name', '0', '$meal_plan', '0', '0','spoc'
                )");

                if (!$insert) {
                    $result["errors"][] = ["index" => $idx, "reason" => mysqli_error($this->db)];
                    continue;
                }

                $booking_id = mysqli_insert_id($this->db);
                $reference_no = "TVTCSHTL" . $booking_id;
                mysqli_query($this->db, "UPDATE hotel_bookings
                    SET reference_no = '$reference_no', created_by = '$user_id', created_type = 'TCS CROMA', is_app_web = '1'
                    WHERE id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$people_id')");
                $pname = mysqli_real_escape_string($this->db, (string)$ctx["people_name"]);
                $pcontact = mysqli_real_escape_string($this->db, (string)$ctx["people_contact"]);
                mysqli_query($this->db, "UPDATE hotel_bookings SET passenger_details = '$pname ($pcontact)' WHERE id = '$booking_id'");

                $result["inserted"][] = [
                    "index" => $idx,
                    "booking_id" => $booking_id,
                    "reference_no" => $reference_no,
                    "chroma_trvlType" => $chroma_trip_type_raw,
                    "normalized_trip_type" => $chroma_trip_type,
                    "city" => isset($hotel["accomTrvlCityValue"]) ? $hotel["accomTrvlCityValue"] : "",
                    "checkIn" => isset($hotel["accomTrvlCheckIn"]) ? $hotel["accomTrvlCheckIn"] : "",
                    "checkOut" => isset($hotel["accomTrvlCheckOut"]) ? $hotel["accomTrvlCheckOut"] : "",
                    "accomTrvlComm" => isset($hotel["accomTrvlComm"]) ? $hotel["accomTrvlComm"] : "",
                    "arrival_datetime" => $arrival_datetime,
                    "dep_datetime" => $dep_datetime
                ];
            }

            if (!empty($result["errors"])) {
                mysqli_rollback($this->db);
                $result["rolled_back"] = true;
            } else {
                mysqli_commit($this->db);
                $result["rolled_back"] = false;
            }
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $result["errors"][] = ["reason" => $e->getMessage()];
            $result["rolled_back"] = true;
        }

        return $result;
    }

    private function createBusBookingsFromNormalized($normalized, $input)
    {
        $result = [
            "attempted" => false,
            "inserted" => [],
            "skipped" => [],
            "errors" => []
        ];

        $bus_reqs = isset($normalized["busRequests"]) && is_array($normalized["busRequests"]) ? $normalized["busRequests"] : [];
        if (empty($bus_reqs)) {
            $result["skipped"][] = ["reason" => "No bus request found"];
            return $result;
        }

        $ctx = $this->resolvePrimaryEmployeeContext($normalized, $input);
        if (!$ctx) {
            $result["errors"][] = ["reason" => "Could not resolve employee context (empNum/empId mapping missing)"];
            return $result;
        }

        $result["attempted"] = true;
        $tr_no = isset($normalized["requestId"]) ? $normalized["requestId"] : "";
        $purpose = isset($normalized["trvlReqBean"]["purposeSubValue"]) ? $normalized["trvlReqBean"]["purposeSubValue"] : "";
        $chroma_trip_type_raw = isset($normalized["trvlReqBean"]["trvlType"]) ? trim((string)$normalized["trvlReqBean"]["trvlType"]) : "";
        $chroma_trip_type_key = strtoupper(preg_replace('/[^A-Z0-9]+/', '', $chroma_trip_type_raw));
        $chroma_trip_type = "UNKNOWN";
        if (in_array($chroma_trip_type_key, ["MC", "MULTICITY"], true)) {
            $chroma_trip_type = "MULTICITY";
        } elseif (in_array($chroma_trip_type_key, ["RT", "ROUNDTRIP"], true)) {
            $chroma_trip_type = "ROUND_TRIP";
        } elseif (in_array($chroma_trip_type_key, ["OW", "ONEWAY"], true)) {
            $chroma_trip_type = "ONE_WAY";
        }
        $booking_datetime = date('Y-m-d H:i:s');

        $admin_id = (int)$ctx["admin_id"];
        $group_id = (int)$ctx["group_id"];
        $subgroup_id = (int)$ctx["subgroup_id"];
        $user_id = (int)$ctx["user_id"];
        $people_id = (int)$ctx["people_id"];
        $booking_email = "";

        mysqli_begin_transaction($this->db);
        try {
            foreach ($bus_reqs as $idx => $bus) {
                $from_city_raw = isset($bus["busTrvlFromValue"]) ? trim((string)$bus["busTrvlFromValue"]) : "";
                $to_city_raw = isset($bus["busTrvlToValue"]) ? trim((string)$bus["busTrvlToValue"]) : "";
                $journey_date = $this->normalizeDateToSql(isset($bus["busTrvlDepart"]) ? $bus["busTrvlDepart"] : "");
                $return_date = $this->normalizeDateToSql(isset($bus["busTrvlReturn"]) ? $bus["busTrvlReturn"] : "");
                $no_of_seats = isset($bus["busTrvlTotPerson"]) ? (int)$bus["busTrvlTotPerson"] : 1;
                if ($no_of_seats <= 0) $no_of_seats = 1;
                $boarding_point = isset($bus["busDepLocalPickupLoc"]) ? mysqli_real_escape_string($this->db, (string)$bus["busDepLocalPickupLoc"]) : "";

                $segments = [
                    [
                        "direction" => "onward",
                        "from" => $from_city_raw,
                        "to" => $to_city_raw,
                        "journey_date" => $journey_date,
                        "source_date" => isset($bus["busTrvlDepart"]) ? $bus["busTrvlDepart"] : ""
                    ]
                ];
                $should_create_return_segment = ($chroma_trip_type === "ROUND_TRIP") || ($chroma_trip_type === "UNKNOWN" && $return_date);
                if ($should_create_return_segment && $return_date) {
                    $segments[] = [
                        "direction" => "return",
                        "from" => $to_city_raw,
                        "to" => $from_city_raw,
                        "journey_date" => $return_date,
                        "source_date" => isset($bus["busTrvlReturn"]) ? $bus["busTrvlReturn"] : ""
                    ];
                }

                foreach ($segments as $segment) {
                    $from_city = mysqli_real_escape_string($this->db, $segment["from"]);
                    $to_city = mysqli_real_escape_string($this->db, $segment["to"]);
                    $segment_journey_date = $segment["journey_date"];
                    $raw_time_range = "";
                    if (isset($bus["busTrvlTimeRange"]) && trim((string)$bus["busTrvlTimeRange"]) !== "") {
                        $raw_time_range = trim((string)$bus["busTrvlTimeRange"]);
                    } elseif (isset($bus["timeRange"]) && trim((string)$bus["timeRange"]) !== "") {
                        $raw_time_range = trim((string)$bus["timeRange"]);
                    } elseif (isset($bus["busTimeRange"]) && trim((string)$bus["busTimeRange"]) !== "") {
                        $raw_time_range = trim((string)$bus["busTimeRange"]);
                    } elseif (isset($bus["busTrvlDepartTime"]) && trim((string)$bus["busTrvlDepartTime"]) !== "") {
                        $raw_time_range = trim((string)$bus["busTrvlDepartTime"]);
                    }
                    if ($raw_time_range === "") {
                        $from_date = $segment_journey_date ? $segment_journey_date : date('Y-m-d');
                        $departure_time = $this->extractFirstTimeFromText(isset($bus["busTrvlComm"]) ? $bus["busTrvlComm"] : "");
                        $departure_time_hm = $departure_time !== "" ? substr($departure_time, 0, 5) : "00:00";
                        $raw_time_range = $from_date . " " . $departure_time_hm . "::" . $from_date . " 00:00";
                    } elseif (strpos($raw_time_range, "::") !== false) {
                        $parts = explode("::", $raw_time_range, 2);
                        $p1 = trim((string)$parts[0]);
                        $p2 = trim((string)$parts[1]);

                        $n1 = $this->normalizeDateTimeForTimeRange($p1);
                        $n2 = $this->normalizeDateTimeForTimeRange($p2);
                        if ($n1 !== "" && $n2 !== "") {
                            $raw_time_range = $n1 . "::" . $n2;
                        }
                    }
                    $time_range = mysqli_real_escape_string($this->db, $raw_time_range);
                    $gender = "";
                    $age = "";
                    $id_proof_type = "";
                    $id_proof_no = "";

                    if ($from_city === "" || $to_city === "" || !$segment_journey_date) {
                        $result["errors"][] = ["index" => $idx, "direction" => $segment["direction"], "reason" => "Missing from/to/departure"];
                        continue;
                    }

                    $journey_esc = mysqli_real_escape_string($this->db, $segment_journey_date);
                    $bus_request_filter = $this->tableColumnExists('bus_bookings', 'external_booking_id')
                        ? "external_booking_id = '" . mysqli_real_escape_string($this->db, $tr_no) . "'"
                        : "tr_no = '" . mysqli_real_escape_string($this->db, $tr_no) . "'";
                    $dup = mysqli_query($this->db, "SELECT id, reference_no FROM bus_bookings
                        WHERE $bus_request_filter
                        AND pickup_city = '$from_city'
                        AND drop_city = '$to_city'
                        AND date_of_journey = '$journey_esc'
                        LIMIT 1");
                    if ($dup && mysqli_num_rows($dup) > 0) {
                        $dupr = mysqli_fetch_assoc($dup);
                        $result["skipped"][] = ["index" => $idx, "direction" => $segment["direction"], "reason" => "Already exists for requestId", "booking_id" => $dupr["id"], "reference_no" => $dupr["reference_no"]];
                        continue;
                    }

                    $purpose_esc = mysqli_real_escape_string($this->db, $purpose);
                    $default_bus_type = 'AC Seater';
                    $tr_no_esc = mysqli_real_escape_string($this->db, $tr_no);
                    $booking_datetime_esc = mysqli_real_escape_string($this->db, $booking_datetime);
                    $bus_insert_values = [
                        "admin_id" => "'$admin_id'",
                        "group_id" => "'$group_id'",
                        "subgroup_id" => "'$subgroup_id'",
                        "people_id" => "'$people_id'",
                        "user_id" => "'$user_id'",
                        "pickup_city" => "'$from_city'",
                        "drop_city" => "'$to_city'",
                        "gender" => "'$gender'",
                        "time_range" => "'$time_range'",
                        "date_of_journey" => "'$journey_esc'",
                        "age" => "'$age'",
                        "id_proof_type" => "'$id_proof_type'",
                        "id_proof_no" => "'$id_proof_no'",
                        "bus_type_priority_1" => "'$default_bus_type'",
                        "bus_type_priority_2" => "'$default_bus_type'",
                        "bus_type_priority_3" => "'$default_bus_type'",
                        "boarding_point" => "'$boarding_point'",
                        "no_of_seats" => "'$no_of_seats'",
                        "assessment_code" => "''",
                        "reason_of_booking" => "'$purpose_esc'",
                        "booking_datetime" => "'$booking_datetime_esc'",
                        "created" => "NOW()",
                        "modified" => "NOW()",
                        "status_auth1" => "'0'",
                        "status_auth2" => "'0'",
                        "assessment_city" => "''",
                        "billing_entity" => "'Tata Consultancy Services Limited'",
                        "auth_accept_time" => "NULL",
                        "booking_email" => "''"
                    ];
                    if ($this->tableColumnExists('bus_bookings', 'external_booking_id')) {
                        $bus_insert_values = array_merge(["external_booking_id" => "'$tr_no_esc'"], $bus_insert_values);
                    }
                    if ($this->tableColumnExists('bus_bookings', 'tr_no')) {
                        $bus_insert_values["tr_no"] = "''";
                    }
                    if ($this->tableColumnExists('bus_bookings', 'preferred_bus')) {
                        $bus_insert_values["preferred_bus"] = "''";
                    }
                    $bus_insert_columns = array_keys($bus_insert_values);
                    $insert = mysqli_query($this->db, "INSERT INTO bus_bookings (`" . implode("`, `", $bus_insert_columns) . "`) VALUES (" . implode(", ", array_values($bus_insert_values)) . ")");

                    if (!$insert) {
                        $result["errors"][] = [
                            "index" => $idx,
                            "direction" => $segment["direction"],
                            "reason" => mysqli_error($this->db),
                            "insertColumns" => $bus_insert_columns
                        ];
                        continue;
                    }

                    $booking_id = mysqli_insert_id($this->db);
                    $reference_no = "TVTCSBUS" . $booking_id;
                    mysqli_query($this->db, "UPDATE bus_bookings
                        SET reference_no = '$reference_no', created_by = '$user_id', created_type = 'TCS CROMA', is_app_web = '1'
                        WHERE id = '$booking_id'");

                    mysqli_query($this->db, "INSERT INTO people_bus_bookings (booking_id, people_id) VALUES ('$booking_id', '$people_id')");
                    $pname = mysqli_real_escape_string($this->db, (string)$ctx["people_name"]);
                    $pcontact = mysqli_real_escape_string($this->db, (string)$ctx["people_contact"]);
                    mysqli_query($this->db, "UPDATE bus_bookings SET passenger_details = '$pname ($pcontact)' WHERE id = '$booking_id'");

                    $result["inserted"][] = [
                        "index" => $idx,
                        "direction" => $segment["direction"],
                        "booking_id" => $booking_id,
                        "reference_no" => $reference_no,
                        "chroma_trvlType" => $chroma_trip_type_raw,
                        "normalized_trip_type" => $chroma_trip_type,
                        "from" => $segment["from"],
                        "to" => $segment["to"],
                        "departDate" => $segment["source_date"],
                        "busTrvlComm" => isset($bus["busTrvlComm"]) ? $bus["busTrvlComm"] : "",
                        "timeRange" => $raw_time_range,
                        "returnDate" => isset($bus["busTrvlReturn"]) ? $bus["busTrvlReturn"] : null
                    ];
                }
            }

            if (!empty($result["errors"])) {
                mysqli_rollback($this->db);
                $result["rolled_back"] = true;
            } else {
                mysqli_commit($this->db);
                $result["rolled_back"] = false;
            }
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $result["errors"][] = ["reason" => $e->getMessage()];
            $result["rolled_back"] = true;
        }

        return $result;
    }

    private function createTrainBookingsFromNormalized($normalized, $input)
    {
        $result = [
            "attempted" => false,
            "inserted" => [],
            "skipped" => [],
            "errors" => []
        ];

        $train_reqs = isset($normalized["trainRequests"]) && is_array($normalized["trainRequests"]) ? $normalized["trainRequests"] : [];
        if (empty($train_reqs)) {
            $result["skipped"][] = ["reason" => "No train request found"];
            return $result;
        }

        $ctx = $this->resolvePrimaryEmployeeContext($normalized, $input);
        if (!$ctx) {
            $result["errors"][] = ["reason" => "Could not resolve employee context (empNum/empId mapping missing)"];
            return $result;
        }

        $result["attempted"] = true;
        $tr_no = isset($normalized["requestId"]) ? $normalized["requestId"] : "";
        $purpose = isset($normalized["trvlReqBean"]["purposeSubValue"]) ? $normalized["trvlReqBean"]["purposeSubValue"] : "";
        $chroma_trip_type_raw = isset($normalized["trvlReqBean"]["trvlType"]) ? trim((string)$normalized["trvlReqBean"]["trvlType"]) : "";
        $chroma_trip_type_key = strtoupper(preg_replace('/[^A-Z0-9]+/', '', $chroma_trip_type_raw));
        $chroma_trip_type = "UNKNOWN";
        if (in_array($chroma_trip_type_key, ["MC", "MULTICITY"], true)) {
            $chroma_trip_type = "MULTICITY";
        } elseif (in_array($chroma_trip_type_key, ["RT", "ROUNDTRIP"], true)) {
            $chroma_trip_type = "ROUND_TRIP";
        } elseif (in_array($chroma_trip_type_key, ["OW", "ONEWAY"], true)) {
            $chroma_trip_type = "ONE_WAY";
        }
        $booking_datetime = date('Y-m-d H:i:s');

        $admin_id = (int)$ctx["admin_id"];
        $group_id = (int)$ctx["group_id"];
        $subgroup_id = (int)$ctx["subgroup_id"];
        $user_id = (int)$ctx["user_id"];
        $people_id = (int)$ctx["people_id"];
        $booking_email = "";

        $zone_name = "";
        $z = mysqli_query($this->db, "SELECT zone_name FROM `groups` WHERE id = '$group_id' LIMIT 1");
        if ($z && mysqli_num_rows($z) > 0) {
            $zr = mysqli_fetch_assoc($z);
            $zone_name = mysqli_real_escape_string($this->db, $zr["zone_name"]);
        }

        mysqli_begin_transaction($this->db);
        try {
            foreach ($train_reqs as $idx => $train) {
                $from_city_raw = isset($train["trainTrvlFromValue"]) ? trim((string)$train["trainTrvlFromValue"]) : "";
                $to_city_raw = isset($train["trainTrvlToValue"]) ? trim((string)$train["trainTrvlToValue"]) : "";
                $journey_date = $this->normalizeDateToSql(isset($train["trainTrvlDepart"]) ? $train["trainTrvlDepart"] : "");
                $return_date = $this->normalizeDateToSql(isset($train["trainTrvlReturn"]) ? $train["trainTrvlReturn"] : "");
                $no_of_seats = isset($train["trainTrvlTotPerson"]) ? (int)$train["trainTrvlTotPerson"] : 1;
                if ($no_of_seats <= 0) $no_of_seats = 1;
                $coach_type = isset($train["trainTrvlClassValue"]) ? trim((string)$train["trainTrvlClassValue"]) : "";
                if ($coach_type === "") {
                    $coach_type = "Third AC (3A)";
                }
                $coach_type = mysqli_real_escape_string($this->db, $coach_type);
                $boarding_point = isset($train["trainDepLocalPickupLoc"]) ? mysqli_real_escape_string($this->db, (string)$train["trainDepLocalPickupLoc"]) : "";

                $segments = [
                    [
                        "direction" => "onward",
                        "from" => $from_city_raw,
                        "to" => $to_city_raw,
                        "journey_date" => $journey_date,
                        "source_date" => isset($train["trainTrvlDepart"]) ? $train["trainTrvlDepart"] : ""
                    ]
                ];
                $should_create_return_segment = ($chroma_trip_type === "ROUND_TRIP") || ($chroma_trip_type === "UNKNOWN" && $return_date);
                if ($should_create_return_segment && $return_date) {
                    $segments[] = [
                        "direction" => "return",
                        "from" => $to_city_raw,
                        "to" => $from_city_raw,
                        "journey_date" => $return_date,
                        "source_date" => isset($train["trainTrvlReturn"]) ? $train["trainTrvlReturn"] : ""
                    ];
                }

                foreach ($segments as $segment) {
                    $from_city = mysqli_real_escape_string($this->db, $segment["from"]);
                    $to_city = mysqli_real_escape_string($this->db, $segment["to"]);
                    $segment_journey_date = $segment["journey_date"];
                    $raw_time_range = "";
                    if (isset($train["trainTrvlTimeRange"]) && trim((string)$train["trainTrvlTimeRange"]) !== "") {
                        $raw_time_range = trim((string)$train["trainTrvlTimeRange"]);
                    } elseif (isset($train["timeRange"]) && trim((string)$train["timeRange"]) !== "") {
                        $raw_time_range = trim((string)$train["timeRange"]);
                    } elseif (isset($train["trainTimeRange"]) && trim((string)$train["trainTimeRange"]) !== "") {
                        $raw_time_range = trim((string)$train["trainTimeRange"]);
                    } elseif (isset($train["trainTrvlDepartTime"]) && trim((string)$train["trainTrvlDepartTime"]) !== "") {
                        $raw_time_range = trim((string)$train["trainTrvlDepartTime"]);
                    }
                    if ($raw_time_range === "") {
                        $from_date = $segment_journey_date ? $segment_journey_date : date('Y-m-d');
                        $departure_time = $this->extractFirstTimeFromText(isset($train["trainTrvlComm"]) ? $train["trainTrvlComm"] : "");
                        $departure_time_hm = $departure_time !== "" ? substr($departure_time, 0, 5) : "00:00";
                        $raw_time_range = $from_date . " " . $departure_time_hm . "::" . $from_date . " 00:00";
                    } elseif (strpos($raw_time_range, "::") !== false) {
                        $parts = explode("::", $raw_time_range, 2);
                        $p1 = trim((string)$parts[0]);
                        $p2 = trim((string)$parts[1]);

                        $n1 = $this->normalizeDateTimeForTimeRange($p1);
                        $n2 = $this->normalizeDateTimeForTimeRange($p2);
                        if ($n1 !== "" && $n2 !== "") {
                            $raw_time_range = $n1 . "::" . $n2;
                        }
                    }
                    $time_range = mysqli_real_escape_string($this->db, $raw_time_range);

                    if ($from_city === "" || $to_city === "" || !$segment_journey_date) {
                        $result["errors"][] = ["index" => $idx, "direction" => $segment["direction"], "reason" => "Missing from/to/departure"];
                        continue;
                    }

                    $journey_esc = mysqli_real_escape_string($this->db, $segment_journey_date);
                    $dup = mysqli_query($this->db, "SELECT id, reference_no FROM train_bookings
                        WHERE external_booking_id = '" . mysqli_real_escape_string($this->db, $tr_no) . "'
                        AND from_city = '$from_city'
                        AND to_city = '$to_city'
                        AND date_of_journey = '$journey_esc'
                        LIMIT 1");
                    if ($dup && mysqli_num_rows($dup) > 0) {
                        $dupr = mysqli_fetch_assoc($dup);
                        $result["skipped"][] = ["index" => $idx, "direction" => $segment["direction"], "reason" => "Already exists for requestId", "booking_id" => $dupr["id"], "reference_no" => $dupr["reference_no"]];
                        continue;
                    }

                    $purpose_esc = mysqli_real_escape_string($this->db, $purpose);
                    $insert = mysqli_query($this->db, "INSERT INTO train_bookings (
                        external_booking_id, admin_id, group_id, subgroup_id, user_id, from_city, to_city,
                        time_range, date_of_journey, coach_type_priority_1, coach_type_priority_2, coach_type_priority_3, preferred_trains,
                        boarding_point, no_of_seats, assessment_code, reason_of_booking, booking_datetime, auth_accept_time, created, modified,
                        status_auth1, status_auth2, assessment_city, billing_entity, tr_no, taxivaxi_user_id, booking_email
                    ) VALUES (
                        '" . mysqli_real_escape_string($this->db, $tr_no) . "', '$admin_id', '$group_id', '$subgroup_id', '$user_id', '$from_city', '$to_city',
                        '$time_range', '$journey_esc', '$coach_type', '$coach_type', '$coach_type', '',
                        '$boarding_point', '$no_of_seats', '', '$purpose_esc', '$booking_datetime', '', NOW(), NOW(),
                        '0', '0', '', 'Tata Consultancy Services Limited', '', '0', ''
                    )");

                    if (!$insert) {
                        $result["errors"][] = ["index" => $idx, "direction" => $segment["direction"], "reason" => mysqli_error($this->db)];
                        continue;
                    }

                    $booking_id = mysqli_insert_id($this->db);
                    $reference_no = "TVTCSTRN" . $booking_id;
                    mysqli_query($this->db, "UPDATE train_bookings
                        SET reference_no = '$reference_no', created_by = '$user_id', created_type = 'TCS CROMA', is_app_web = '1'
                        WHERE id = '$booking_id'");

                    mysqli_query($this->db, "INSERT INTO people_train_bookings (booking_id, people_id) VALUES ('$booking_id', '$people_id')");
                    $pname = mysqli_real_escape_string($this->db, (string)$ctx["people_name"]);
                    $pcontact = mysqli_real_escape_string($this->db, (string)$ctx["people_contact"]);
                    mysqli_query($this->db, "UPDATE train_bookings SET passenger_details = '$pname ($pcontact)' WHERE id = '$booking_id'");

                    $result["inserted"][] = [
                        "index" => $idx,
                        "direction" => $segment["direction"],
                        "booking_id" => $booking_id,
                        "reference_no" => $reference_no,
                        "chroma_trvlType" => $chroma_trip_type_raw,
                        "normalized_trip_type" => $chroma_trip_type,
                        "from" => $segment["from"],
                        "to" => $segment["to"],
                        "departDate" => $segment["source_date"],
                        "trainTrvlComm" => isset($train["trainTrvlComm"]) ? $train["trainTrvlComm"] : "",
                        "timeRange" => $raw_time_range,
                        "returnDate" => isset($train["trainTrvlReturn"]) ? $train["trainTrvlReturn"] : null
                    ];
                }
            }

            if (!empty($result["errors"])) {
                mysqli_rollback($this->db);
                $result["rolled_back"] = true;
            } else {
                mysqli_commit($this->db);
                $result["rolled_back"] = false;
            }
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $result["errors"][] = ["reason" => $e->getMessage()];
            $result["rolled_back"] = true;
        }

        return $result;
    }

    private function createTaxiBookingsFromNormalized($normalized, $input)
    {
        $result = [
            "attempted" => false,
            "inserted" => [],
            "skipped" => [],
            "errors" => []
        ];

        $cab_reqs = isset($normalized["cabRequests"]) && is_array($normalized["cabRequests"]) ? $normalized["cabRequests"] : [];
        if (empty($cab_reqs)) {
            $result["skipped"][] = ["reason" => "No cab/taxi request found"];
            return $result;
        }

        $result["attempted"] = true;
        $tr_no = isset($normalized["requestId"]) ? $normalized["requestId"] : "";
        $purpose = isset($normalized["trvlReqBean"]["purposeSubValue"]) ? $normalized["trvlReqBean"]["purposeSubValue"] : "";
        $chroma_trip_type_raw = isset($normalized["trvlReqBean"]["trvlType"]) ? trim((string)$normalized["trvlReqBean"]["trvlType"]) : "";
        $chroma_trip_type_key = strtoupper(preg_replace('/[^A-Z0-9]+/', '', $chroma_trip_type_raw));
        $chroma_trip_type = "UNKNOWN";
        if (in_array($chroma_trip_type_key, ["MC", "MULTICITY"], true)) {
            $chroma_trip_type = "MULTICITY";
        } elseif (in_array($chroma_trip_type_key, ["RT", "ROUNDTRIP"], true)) {
            $chroma_trip_type = "ROUND_TRIP";
        } elseif (in_array($chroma_trip_type_key, ["OW", "ONEWAY"], true)) {
            $chroma_trip_type = "ONE_WAY";
        }
        $booking_datetime = date('Y-m-d H:i:s');
        $corporate_code = "TCS";
        mysqli_begin_transaction($this->db);
        try {
            foreach ($cab_reqs as $idx => $cab) {
                $ctx = $this->resolveCabTravellerContext($cab, $normalized, $input);
                if (!$ctx) {
                    $candidate_emp_ids = [];
                    if (!empty($cab["persTravellingDet"]) && is_array($cab["persTravellingDet"])) {
                        foreach ($cab["persTravellingDet"] as $pax) {
                            if (!empty($pax["empId"])) {
                                $candidate_emp_ids[] = trim((string)$pax["empId"]);
                            }
                        }
                    }
                    $result["errors"][] = [
                        "index" => $idx,
                        "reason" => "Traveller not available in people master for persTravellingDet",
                        "candidateEmpIds" => array_values(array_unique($candidate_emp_ids))
                    ];
                    continue;
                }

                $admin_id = (int)$ctx["admin_id"];
                $group_id = (int)$ctx["group_id"];
                $subgroup_id = (int)$ctx["subgroup_id"];
                $user_id = (int)$ctx["user_id"];
                $passenger_details = mysqli_real_escape_string($this->db, (string)$ctx["people_name"] . " (" . (string)$ctx["people_contact"] . ")");

                $zone_name = "";
                $g = mysqli_query($this->db, "SELECT zone_name FROM `groups` WHERE id = '$group_id' LIMIT 1");
                if ($g && mysqli_num_rows($g) > 0) {
                    $gr = mysqli_fetch_assoc($g);
                    $zone_name = mysqli_real_escape_string($this->db, $gr["zone_name"]);
                }

                $pickup_location = isset($cab["carTrvlFromValue"]) ? mysqli_real_escape_string($this->db, $cab["carTrvlFromValue"]) : "";
                $drop_location = isset($cab["carTrvlToValue"]) ? mysqli_real_escape_string($this->db, $cab["carTrvlToValue"]) : "";
                $pickup_date = $this->normalizeDateToSql(isset($cab["carTrvlDepart"]) ? $cab["carTrvlDepart"] : "");
                $return_date = $this->normalizeDateToSql(isset($cab["carTrvlReturn"]) ? $cab["carTrvlReturn"] : "");
                if ($chroma_trip_type === "MULTICITY" || $chroma_trip_type === "ONE_WAY") {
                    $return_date = "";
                }
                $pickup_time = $this->extractFirstTimeFromText(isset($cab["carTrvlComm"]) ? $cab["carTrvlComm"] : "");
                if ($pickup_time === "") {
                    $pickup_time = "12:00:00";
                }
                $pickup_datetime = $pickup_date ? ($pickup_date . " " . $pickup_time) : null;
                $no_of_seats = isset($cab["carTrvlTotPerson"]) ? (int)$cab["carTrvlTotPerson"] : 1;
                if ($no_of_seats <= 0) $no_of_seats = 1;

                if ($pickup_location === "" || $drop_location === "" || !$pickup_datetime) {
                    $result["errors"][] = ["index" => $idx, "reason" => "Missing pickup/drop/departure"];
                    continue;
                }

                $pickup_dt_esc = mysqli_real_escape_string($this->db, $pickup_datetime);
                $dup = mysqli_query($this->db, "SELECT id, reference_no FROM bookings
                    WHERE external_reference_no = '" . mysqli_real_escape_string($this->db, $tr_no) . "'
                    AND pickup_location = '$pickup_location'
                    AND drop_location = '$drop_location'
                    AND pickup_datetime = '$pickup_dt_esc'
                    LIMIT 1");
                if ($dup && mysqli_num_rows($dup) > 0) {
                    $dupr = mysqli_fetch_assoc($dup);
                    $result["skipped"][] = ["index" => $idx, "reason" => "Already exists", "booking_id" => $dupr["id"], "reference_no" => $dupr["reference_no"]];
                    continue;
                }

                $city_id = 0;
                $normalized_pickup_city = $this->normalizeLocationForCityMatch($pickup_location);
                if ($normalized_pickup_city !== "") {
                    $city_id = $this->resolveCityIdByNameOrAlias($normalized_pickup_city);
                }

                // Forward-compatible radio flag support:
                // cab-level flags: is_radio / isRadio
                // request-level fallback: is_radio / isRadio
                $is_radio = false;
                if (isset($cab["is_radio"])) {
                    $is_radio = ($cab["is_radio"] === true || $cab["is_radio"] === 1 || $cab["is_radio"] === "1" || strtolower((string)$cab["is_radio"]) === "true");
                } elseif (isset($cab["isRadio"])) {
                    $is_radio = ($cab["isRadio"] === true || $cab["isRadio"] === 1 || $cab["isRadio"] === "1" || strtolower((string)$cab["isRadio"]) === "true");
                } elseif (isset($input["is_radio"])) {
                    $is_radio = ($input["is_radio"] === true || $input["is_radio"] === 1 || $input["is_radio"] === "1" || strtolower((string)$input["is_radio"]) === "true");
                } elseif (isset($input["isRadio"])) {
                    $is_radio = ($input["isRadio"] === true || $input["isRadio"] === 1 || $input["isRadio"] === "1" || strtolower((string)$input["isRadio"]) === "true");
                }

                $tour_type = $this->deriveTaxiTourTypeFromRoute($pickup_location, $drop_location, $is_radio);
                $taxi_type_name_from_chroma = isset($cab["carTrvlClassValue"]) ? trim((string)$cab["carTrvlClassValue"]) : "";
                $taxi_type_id = $this->resolveTaxiTypeIdByName($taxi_type_name_from_chroma);
                // if ($taxi_type_id <= 0) {
                //     $taxi_type_id = 1;
                // }
                $rate_id = 0;
                if ((int)$tour_type === 1) {
                    $rate_id = $this->resolveDefaultLocalTaxiRateId($city_id, $taxi_type_id);
                    if ($rate_id <= 0) {
                        $result["errors"][] = [
                            "index" => $idx,
                            "reason" => "Local 8 Hrs/80 Km rate not found for city and taxi type",
                            "city_id" => $city_id,
                            "carTrvlClassValue" => $taxi_type_name_from_chroma,
                            "taxi_type_id" => $taxi_type_id,
                            "hours" => 8,
                            "kms" => 80
                        ];
                        continue;
                    }
                } elseif ((int)$tour_type === 2) {
                    $rate_id = $this->resolveDefaultOutstationTaxiRateId($city_id, $taxi_type_id);
                    if ($rate_id <= 0) {
                        $result["errors"][] = [
                            "index" => $idx,
                            "reason" => "Outstation rate not found for city and taxi type",
                            "city_id" => $city_id,
                            "carTrvlClassValue" => $taxi_type_name_from_chroma,
                            "taxi_type_id" => $taxi_type_id
                        ];
                        continue;
                    }
                }
                $reason_esc = mysqli_real_escape_string($this->db, $purpose);
                $drop_city_name = $drop_location;
                $trip_days = 1;
                if ($pickup_date && $return_date) {
                    $pickup_ts = strtotime($pickup_date);
                    $return_ts = strtotime($return_date);
                    if ($pickup_ts !== false && $return_ts !== false && $return_ts >= $pickup_ts) {
                        $trip_days = (int) floor(($return_ts - $pickup_ts) / 86400) + 1;
                    }
                }
                if ($trip_days <= 0) {
                    $trip_days = 1;
                }

                $insert = mysqli_query($this->db, "INSERT INTO bookings (
                    tour_type, city_id, pickup_location, drop_location, booking_date, pickup_datetime, rate_id, taxi_type_id, days, drop_city_name,
                    created, modified, admin_id, group_id, subgroup_id, ass_code, reason_booking, no_of_seats, status_auth1, status_auth2,
                    assessment_city, billing_entity, taxivaxi_user_id, booking_email, zone_name, booking_type, passenger_details, approved_date,
                    route, is_extra_driver_charge_applied, event_id, is_personal_booking, external_reference_no
                ) VALUES (
                    '$tour_type', '$city_id', '$pickup_location', '$drop_location', '$booking_datetime', '$pickup_dt_esc', '$rate_id', '$taxi_type_id', '$trip_days', '$drop_city_name',
                    NOW(), NOW(), '$admin_id', '$group_id', '$subgroup_id', '', '$reason_esc', '$no_of_seats', '0', '0',
                    '', 'Tata Consultancy Services Limited', '0', '', '$zone_name', '0', '$passenger_details', '',
                    '', '0', '0', '0', '" . mysqli_real_escape_string($this->db, $tr_no) . "'
                )");

                if (!$insert) {
                    $result["errors"][] = ["index" => $idx, "reason" => mysqli_error($this->db)];
                    continue;
                }

                $booking_id = mysqli_insert_id($this->db);
                $reference_no = "TV" . $corporate_code . $booking_id;
                mysqli_query($this->db, "UPDATE bookings
                    SET reference_no = '$reference_no', created_by = '$user_id', created_type = 'TCS CROMA', is_app_web = '1'
                    WHERE id = '$booking_id'");

                $relation_result = $this->ensureTaxiBookingRelations($booking_id, $ctx);
                if (!$relation_result["success"]) {
                    $result["errors"][] = ["index" => $idx, "reason" => $relation_result["error"]];
                    continue;
                }

                $result["inserted"][] = [
                    "index" => $idx,
                    "booking_id" => $booking_id,
                    "reference_no" => $reference_no,
                    "relations" => $relation_result,
                    "pickup" => isset($cab["carTrvlFromValue"]) ? $cab["carTrvlFromValue"] : "",
                    "drop" => isset($cab["carTrvlToValue"]) ? $cab["carTrvlToValue"] : "",
                    "is_radio" => $is_radio,
                    "chroma_trvlType" => $chroma_trip_type_raw,
                    "normalized_trip_type" => $chroma_trip_type,
                    "tour_type" => $tour_type,
                    "carTrvlClassValue" => $taxi_type_name_from_chroma,
                    "taxi_type_id" => $taxi_type_id,
                    "rate_id" => $rate_id,
                    "departDate" => isset($cab["carTrvlDepart"]) ? $cab["carTrvlDepart"] : "",
                    "carTrvlComm" => isset($cab["carTrvlComm"]) ? $cab["carTrvlComm"] : "",
                    "pickup_datetime" => $pickup_datetime,
                    "returnDate" => isset($cab["carTrvlReturn"]) ? $cab["carTrvlReturn"] : null
                ];
            }

            if (!empty($result["errors"])) {
                mysqli_rollback($this->db);
                $result["rolled_back"] = true;
            } else {
                mysqli_commit($this->db);
                $result["rolled_back"] = false;
            }
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $result["errors"][] = ["reason" => $e->getMessage()];
            $result["rolled_back"] = true;
        }

        return $result;
    }

    private function resolveTaxiTypeIdByName($taxi_type_name)
    {
        $taxi_type_name = trim((string)$taxi_type_name);
        if ($taxi_type_name === "") {
            return 0;
        }

        $name_esc = mysqli_real_escape_string($this->db, $taxi_type_name);
        $sql = mysqli_query($this->db, "SELECT id FROM taxi_types WHERE name = '$name_esc' LIMIT 1");
        if ($sql && mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_assoc($sql);
            return (int)$row["id"];
        }

        $sql = mysqli_query($this->db, "SELECT id FROM taxi_types WHERE LOWER(TRIM(name)) = LOWER(TRIM('$name_esc')) LIMIT 1");
        if ($sql && mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_assoc($sql);
            return (int)$row["id"];
        }

        $normalized_name = strtolower(preg_replace('/[^a-z0-9]+/i', '', $taxi_type_name));
        if ($normalized_name === "") {
            return 0;
        }

        $sql = mysqli_query($this->db, "SELECT id, name FROM taxi_types");
        if ($sql) {
            while ($row = mysqli_fetch_assoc($sql)) {
                $candidate = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string)$row["name"]));
                if ($candidate === $normalized_name) {
                    return (int)$row["id"];
                }
            }
        }

        return 0;
    }

    private function resolveDefaultLocalTaxiRateId($city_id, $taxi_type_id)
    {
        $city_id = (int)$city_id;
        $taxi_type_id = (int)$taxi_type_id;
        $admin_id = 1;
        if ($city_id <= 0 || $taxi_type_id <= 0) {
            return 0;
        }

        $query = "SELECT id
                  FROM rates
                  WHERE city_id = '$city_id'
                    AND taxi_type_id = '$taxi_type_id'
                    AND tour_type = '1'
                    AND kms = '80'
                    AND hours = '8'
                    AND is_active = '1'
                    AND admin_id = '$admin_id'
                  ORDER BY id DESC
                  LIMIT 1";
        $sql = mysqli_query($this->db, $query);
        if ($sql && mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_assoc($sql);
            return (int)$row["id"];
        }

        $package_query = "SELECT id
                          FROM rates
                          WHERE city_id = '$city_id'
                            AND taxi_type_id = '$taxi_type_id'
                            AND tour_type = '1'
                            AND package_name LIKE '%8%'
                            AND package_name LIKE '%80%'
                            AND is_active = '1'
                            AND admin_id = '$admin_id'
                          ORDER BY id DESC
                          LIMIT 1";
        $package_sql = mysqli_query($this->db, $package_query);
        if ($package_sql && mysqli_num_rows($package_sql) > 0) {
            $row = mysqli_fetch_assoc($package_sql);
            return (int)$row["id"];
        }

        return 0;
    }

    private function resolveDefaultOutstationTaxiRateId($city_id, $taxi_type_id)
    {
        $city_id = (int)$city_id;
        $taxi_type_id = (int)$taxi_type_id;
        $admin_id = 1;
        if ($city_id <= 0 || $taxi_type_id <= 0) {
            return 0;
        }

        $query = "SELECT id
                  FROM rates
                  WHERE city_id = '$city_id'
                    AND taxi_type_id = '$taxi_type_id'
                    AND tour_type = '2'
                    AND is_active = '1'
                    AND admin_id = '$admin_id'
                  ORDER BY id DESC
                  LIMIT 1";
        $sql = mysqli_query($this->db, $query);
        if ($sql && mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_assoc($sql);
            return (int)$row["id"];
        }

        $package_query = "SELECT id
                          FROM rates
                          WHERE city_id = '$city_id'
                            AND taxi_type_id = '$taxi_type_id'
                            AND tour_type = '2'
                            AND package_name LIKE '%outstation%'
                            AND is_active = '1'
                            AND admin_id = '$admin_id'
                          ORDER BY id DESC
                          LIMIT 1";
        $package_sql = mysqli_query($this->db, $package_query);
        if ($package_sql && mysqli_num_rows($package_sql) > 0) {
            $row = mysqli_fetch_assoc($package_sql);
            return (int)$row["id"];
        }

        return 0;
    }

    private function ensureTaxiBookingRelations($booking_id, $ctx)
    {
        $booking_id = (int)$booking_id;
        $admin_id = isset($ctx["admin_id"]) ? (int)$ctx["admin_id"] : 0;
        $group_id = isset($ctx["group_id"]) ? (int)$ctx["group_id"] : 0;
        $subgroup_id = isset($ctx["subgroup_id"]) ? (int)$ctx["subgroup_id"] : 0;
        $user_id = isset($ctx["user_id"]) ? (int)$ctx["user_id"] : 0;
        $people_id = isset($ctx["people_id"]) ? (int)$ctx["people_id"] : 0;
        $result = [
            "success" => true,
            "error" => "",
            "userBookingInserted" => false,
            "peopleBookingInserted" => false
        ];

        if ($booking_id <= 0 || $admin_id <= 0 || $group_id <= 0 || $subgroup_id <= 0 || $user_id <= 0 || $people_id <= 0) {
            $result["success"] = false;
            $result["error"] = "Missing booking/user/people context for taxi relations";
            return $result;
        }

        $ub = mysqli_query($this->db, "SELECT id FROM user_bookings WHERE booking_id = '$booking_id' AND user_id = '$user_id' LIMIT 1");
        if (!$ub || mysqli_num_rows($ub) === 0) {
            $ok = mysqli_query($this->db, "INSERT INTO user_bookings (admin_id, group_id, subgroup_id, booking_id, user_id)
                VALUES ('$admin_id', '$group_id', '$subgroup_id', '$booking_id', '$user_id')");
            if (!$ok) {
                $result["success"] = false;
                $result["error"] = "user_bookings insert failed: " . mysqli_error($this->db);
                return $result;
            }
            $result["userBookingInserted"] = true;
        }

        $pb = mysqli_query($this->db, "SELECT id FROM people_bookings WHERE booking_id = '$booking_id' AND people_id = '$people_id' LIMIT 1");
        if (!$pb || mysqli_num_rows($pb) === 0) {
            $ok = mysqli_query($this->db, "INSERT INTO people_bookings (booking_id, people_id) VALUES ('$booking_id', '$people_id')");
            if (!$ok) {
                $result["success"] = false;
                $result["error"] = "people_bookings insert failed: " . mysqli_error($this->db);
                return $result;
            }
            $result["peopleBookingInserted"] = true;
        }

        return $result;
    }

    private function resolveCabTravellerContext($cab, $normalized, $input)
    {
        if (!empty($cab["persTravellingDet"]) && is_array($cab["persTravellingDet"])) {
            $has_cab_traveller_emp_id = false;
            foreach ($cab["persTravellingDet"] as $pax) {
                if (!empty($pax["empId"])) {
                    $has_cab_traveller_emp_id = true;
                    $emp_cid = trim((string)$pax["empId"]);
                    $ctx = $this->findEmployeeContextByEmpId($emp_cid);
                    if ($ctx) {
                        $ctx["emp_cid"] = $emp_cid;
                        return $ctx;
                    }
                }
            }

            if ($has_cab_traveller_emp_id) {
                return null;
            }
        }

        return $this->resolvePrimaryEmployeeContext($normalized, $input);
    }

    private function normalizeLocationForCityMatch($location)
    {
        $value = strtolower(trim((string)$location));
        $value = preg_split('/[,\/\-]/', $value)[0];
        $value = trim(preg_replace('/\s+/', ' ', $value));
        return $value;
    }

    private function resolveCityIdByNameOrAlias($normalizedLocation)
    {
        if ($normalizedLocation === '') {
            return 0;
        }

        $locEsc = mysqli_real_escape_string($this->db, $normalizedLocation);
        $query = "SELECT id
                  FROM cities
                  WHERE LOWER(TRIM(name)) = '$locEsc'
                     OR FIND_IN_SET(
                            '$locEsc',
                            REPLACE(REPLACE(LOWER(TRIM(city_alias)), ', ', ','), ' ,', ',')
                        ) > 0
                  LIMIT 1";
        $sql = mysqli_query($this->db, $query);
        if ($sql && mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_assoc($sql);
            return (int)$row['id'];
        }

        return 0;
    }

    private function deriveTaxiTourTypeFromRoute($pickup_location, $drop_location, $is_radio)
    {
        // Priority 1: explicit radio flag.
        if ($is_radio) {
            return 0; // Radio
        }

        $pickup_city = $this->normalizeLocationForCityMatch($pickup_location);
        $drop_city = $this->normalizeLocationForCityMatch($drop_location);

        // Prefer cities table mapping via name/city_alias.
        $pickup_city_id = $this->resolveCityIdByNameOrAlias($pickup_city);
        $drop_city_id = $this->resolveCityIdByNameOrAlias($drop_city);
        if ($pickup_city_id > 0 && $drop_city_id > 0) {
            return ($pickup_city_id === $drop_city_id) ? 1 : 2;
        }

        // Fallback: direct normalized token comparison.
        if ($pickup_city !== '' && $pickup_city === $drop_city) {
            return 1; // Local
        }

        return 2; // Outstation
    }
}



// Initiiate Library

$api = new API;

$api->processApi();
