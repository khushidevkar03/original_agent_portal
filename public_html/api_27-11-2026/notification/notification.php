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

class NOTIFICATION extends REST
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

    
    
    public function addVisaMiscBooking()
    {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $spoc_id = $this->_request['spoc_id'];
        $user_type = $this->_request['user'];

        $auth_id = 0;

        if ($this->_request['user'] == 'Taxivaxi') {
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        } else {
            $spoc_id = $this->checkEmployee($token_id);
        }

        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $resident_country = mysqli_escape_string($this->db, $this->_request['resident_country']);
        $visa_country = mysqli_escape_string($this->db, $this->_request['visa_country']);
        $assessment_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $remarks = mysqli_escape_string($this->db, $this->_request['remarks']);

        if ($this->_request['usage_type']) {
            $usage_type = $this->_request['usage_type'];
        } else {
            $usage_type = 'Visa Services';
        }
        
        $purpose_of_travel = $this->_request['purpose_of_travel'];

        $no_of_employees = $this->_request['no_of_employees'];
        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];

        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);
        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);

        $booking_email = $this->_request['booking_email'];

        $booking_datetime = $this->_request['booking_datetime'];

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
        for ($i; $i <= (int) $no_of_employees; $i++) {
            array_push($a_id, $this->_request['employee_id_' . $i]);
            array_push($a_id_new, $this->_request['new_employee_id_' . $i]);
            array_push($a_id_old, $this->_request['old_employee_id_' . $i]);
            array_push($a_contact, $this->_request['employee_contact_' . $i]);
            array_push($a_name, $this->_request['employee_name_' . $i]);
            //array_push($a_age, $this->_request['age_' . $i]);
            //array_push($a_gender, $this->_request['gender_' . $i]);
            //array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);
            //array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);
            array_push($a_email, $this->_request['employee_email_' . $i]);
        }

        
        $query = "INSERT into visa_misc_bookings (admin_id, group_id, subgroup_id,
				user_id, resident_country, visa_country, purpose_of_travel, no_of_employees,
				assessment_code, remarks, status, booking_datetime, usage_type, created_by, billing_entity, booking_email, tr_no)
				VALUES
				('$admin_id', '$group_id', '$subgroup_id','$spoc_id', '$resident_country', '$visa_country', '$purpose_of_travel', $no_of_employees,'$assessment_code', '$remarks', 'Booking Created', '$booking_datetime', '$usage_type','$auth_id', '$billing_entity', '$booking_email', '$tr_no')";
         

        if (!mysqli_query($this->db, $query)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        $reference_no = "TV" . "MISC" . str_pad($booking_id, 8, "0", STR_PAD_LEFT);
        try {
            $query = "UPDATE visa_misc_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

        //Insert Employee Details
        for ($i = 0; $i < $no_of_employees; $i++) 
        {
            $eid = $a_id[$i];
            $econtact = $a_contact[$i];
            $ename = $a_name[$i];
            $eemail = $a_email[$i];

            $has_dummy_email = 0;

            if ($a_id_new[$i] != '') {
                $ecid = $a_id_new[$i];
            } elseif ($a_id_old[$i] != '') {
                $ecid = $a_id_old[$i];
            } else {
                $ecid = time() + $i;
            }

            if (!$eemail) {
                $eemail = "a" . $ecid . "@taxivaxi.com";
                $has_dummy_email = 1;
            }

            if ($a_id[$i]) {
                $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename' where id = '$eid'";
                mysqli_query($this->db, $q);

                $emp_id = $a_id[$i];
                $q = "INSERT into people_visa_misc_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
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
                $q = "INSERT into people_visa_misc_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
            }
            mysqli_query($this->db, $q);
            $eid = null;
        }

        $sql = mysqli_query($this->db, "SELECT b.*, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`
                                from visa_misc_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                WHERE b.id = '$booking_id'");

        $oes = array();
        $booking_details = array();
        if (mysqli_num_rows($sql) > 0) 
        {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_visa_misc_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $oes[] = $rlt2;
            }
        } 
        else 
        {
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }

        

        $result = array('access_token' => $token_id, 'Message' => "Booking ID $reference_no Added Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    public function addVisaBooking()
    {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $spoc_id = $this->_request['spoc_id'];
        $user_type = $this->_request['user'];

        $vendor_invoice_array = $this->_request['vendor_invoices'];

        if (!empty($vendor_invoice_array)) {
            $vendor_invoices = json_decode($vendor_invoice_array, true);
        } else {
            $vendor_invoices = [];
        }

        

        $auth_id = 0;

        if ($this->_request['user'] == 'Taxivaxi') {
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        } else {
            $spoc_id = $this->checkEmployee($token_id);
        }

        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $resident_country = mysqli_escape_string($this->db, $this->_request['resident_country']);
        $visa_country = mysqli_escape_string($this->db, $this->_request['visa_country']);
        $assessment_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $remarks = mysqli_escape_string($this->db, $this->_request['remarks']);

        if ($this->_request['usage_type']) {
            $usage_type = $this->_request['usage_type'];
        } else {
            $usage_type = 'Visa Services';
        }
        
        $purpose_of_travel = $this->_request['purpose_of_travel'];
        $registered_email = $this->_request['registered_email'];
        $type_of_entry = $this->_request['type_of_entry'];
        $duration_of_stay = $this->_request['duration_of_stay'];

        $document_emps = $this->_request['document_emps'];
        $document_fams = $this->_request['document_fams'];
        $fam_details = $this->_request['fam_details'];

        $doc_emps = $document_emps['doc'];
        $sub_doc_emps = $document_emps['subdoc'];
        $option_emps = $document_emps['option'];

        $doc_fams = $document_fams['doc'];
        $sub_doc_fams = $document_fams['subdoc'];
        $option_fams = $document_fams['option'];
       

        $no_of_employees = $this->_request['no_of_employees'];
        $no_of_family = $this->_request['no_of_family'];
        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];


        $case_handled_by = $this->_request['true_agent_name'];
        $case_team = $this->_request['agent_team'];
        $case_team_option = $this->_request['vendor_name'];
        $case_team_option_comments = $this->_request['comments'];

        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);
        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);

        $total_people = (int)$no_of_employees + (int)$no_of_family;
        $booking_email = $this->_request['booking_email'];

        $booking_datetime = $this->_request['booking_datetime'];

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
        for ($i; $i <= (int) $no_of_employees; $i++) {
            array_push($a_id, $this->_request['employee_id_' . $i]);
            array_push($a_id_new, $this->_request['new_employee_id_' . $i]);
            array_push($a_id_old, $this->_request['old_employee_id_' . $i]);
            array_push($a_contact, $this->_request['employee_contact_' . $i]);
            array_push($a_name, $this->_request['employee_name_' . $i]);
            array_push($a_email, $this->_request['employee_email_' . $i]);
        }
        $visa_details_id = mysqli_query($this->db, "SELECT *
                        from visa_details
                        WHERE visa_details.to_country = '$visa_country' AND
                        visa_details.visa_type_id = '$purpose_of_travel' AND
                        visa_details.entry = '$type_of_entry' AND
                        visa_details.stay_validity = '$duration_of_stay'");
        if (mysqli_num_rows($visa_details_id) > 0){
            $visa_details_ids = mysqli_fetch_array($visa_details_id,MYSQLI_ASSOC);
        }
        $embassy_charge = $total_people * $visa_details_ids['embassy_charges'];
        $service_charge = $total_people * $visa_details_ids['service_charges'];
        $total_payable = $total_people * $visa_details_ids['total'];
        $query = "INSERT into visa_bookings (admin_id, group_id, subgroup_id,registered_email,case_handled_by,case_team,case_team_option,case_team_option_comments,
				user_id, resident_country, visa_country, purpose_of_travel,type_of_entry,duration_of_stay, no_of_employees,no_of_fam_members,
				assessment_code, remarks, status, booking_datetime, usage_type, created_by, billing_entity, booking_email, tr_no,visa_charges,service_fees,GST,vendor_charges,total_payable)
				VALUES
				('$admin_id', '$group_id', '$subgroup_id','$registered_email','$case_handled_by','$case_team','$case_team_option','$case_team_option_comments','$spoc_id', '$resident_country', '$visa_country', '$purpose_of_travel', '$type_of_entry','$duration_of_stay',$no_of_employees,'$no_of_family','$assessment_code', '$remarks',3, '$booking_datetime', '$usage_type','$auth_id', '$billing_entity', '$booking_email', '$tr_no','$embassy_charge','$service_charge',0,0,'$total_payable')";
         

        if (!mysqli_query($this->db, $query)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        $reference_no = "TV" . "VISA" . str_pad($booking_id, 8, "0", STR_PAD_LEFT);
        try {
            $query = "UPDATE visa_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);


            $query1 = "UPDATE visa_bookings SET vendor_invoices = ? WHERE id = ?";
            $stmt = $this->db->prepare($query1);
            $stmt->bind_param('si', $vendor_invoice_array, $booking_id);
            $stmt->execute();

            
            // $success = array('success' => "1", "error" => "", "response" => $stmt);
            // $this->response($this->json($success), 200);

        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
        $inserted_ids = array();
        foreach($fam_details as $fam_detail){
            $fam_documents = "INSERT INTO visa_booking_family_details (booking_id,member_name, member_dob,member_passport_no,member_passport_issue_country,member_passport_expiry_date,employee_id) 
            VALUES ('$booking_id','{$fam_detail['member_name']}', '{$fam_detail['member_dob']}','{$fam_detail['member_passport_no']}','{$fam_detail['member_passport_issue_country']}','{$fam_detail['member_passport_expiry_date']}',$a_id[0])";
            if(mysqli_query($this->db, $fam_documents)) {
                $inserted_ids[] = mysqli_insert_id($this->db);
            }
        }
        if(!empty($doc_emps)){
            foreach ($doc_emps as $emp => $doc_emp) {
                $iteration = $emp-1;
                $people_id=0;
                foreach($a_id as $emp_id => $id){
                    if($emp_id === $iteration){
                        $people_id = $id;
                    }
                }
                foreach($doc_emp as $doc_id => $documents){
                    if($documents){
                        $visa_documents = "INSERT INTO visa_booking_documents (booking_id, people_id,document_id,document_upload,is_people,status) 
                            VALUES ('$booking_id', '$people_id','$doc_id','$documents',1,1)";
                    }else{
                        $visa_documents = "INSERT into visa_booking_documents (booking_id, people_id,document_id,document_upload,is_people,status) 
                        VALUES ('$booking_id', '$people_id','$doc_id','',1,0)";
                    }
                    
                    mysqli_query($this->db, $visa_documents);
                }
            }
        }
        
        if(!empty($sub_doc_emps)){
            foreach ($sub_doc_emps as $emp => $sub_doc_emp) {
                $iteration = $emp-1;
                $people_id=0;
                foreach($a_id as $emp_id => $id){
                    if($emp_id === $iteration){
                        $people_id = $id;
                    }
                }
                foreach($sub_doc_emp as $option_id => $option_documents){
                    foreach($option_documents as $doc_id => $sub_document){
                        if($sub_document){
                            $visa_sub_documents = "INSERT into visa_booking_sub_documents (booking_id, people_id,option_id,sub_document_id,document_upload,is_people,status) 
                            VALUES ('$booking_id', '$people_id','$option_id','$doc_id','$sub_document',1,1)";
                        }else{
                            $visa_sub_documents = "INSERT into visa_booking_sub_documents (booking_id, people_id,option_id,sub_document_id,document_upload,is_people,status) 
                            VALUES ('$booking_id', '$people_id','$option_id','$doc_id','',1,0)";
                        }
                        mysqli_query($this->db, $visa_sub_documents);
                    }
                }
            }
        }

        if(!empty($doc_fams)){
            foreach ($doc_fams as $emp => $doc_fam) {
                $emp_id =0;
                foreach($inserted_ids as $insert_id => $inserted_id){
                    $insert_ids = $insert_id+1;
                    
                    if($emp === $insert_ids){
                        $emp_id = $inserted_id;
                    }
                }
                foreach($doc_fam as $doc_id => $documents){
                    if($documents){
                        $visa_documents = "INSERT INTO visa_booking_documents (booking_id, people_id,document_id,document_upload,is_people,status) 
                            VALUES ('$booking_id', '$emp_id','$doc_id','$documents',2,1)";
                    }else{
                        $visa_documents = "INSERT into visa_booking_documents (booking_id, people_id,document_id,document_upload,is_people,status) 
                        VALUES ('$booking_id', '$emp_id','$doc_id','',2,0)";
                    }
                    
                    mysqli_query($this->db, $visa_documents);
                }
            }
        }
        
        if(!empty($sub_doc_fams)){
            foreach ($sub_doc_fams as $emp => $sub_doc_fam) {
                $emp_id =0;
                foreach($inserted_ids as $insert_id => $inserted_id){
                    $insert_ids = $insert_id+1;
                    if($emp === $insert_ids){
                        $emp_id = $inserted_id;
                    }
                }
                foreach($sub_doc_emp as $option_id => $option_documents){
                    foreach($option_documents as $doc_id => $sub_document){
                        if($sub_document){
                            $visa_sub_documents = "INSERT into visa_booking_sub_documents (booking_id, people_id,option_id,sub_document_id,document_upload,is_people,status) 
                            VALUES ('$booking_id', '$emp_id','$option_id','$doc_id','$sub_document',2,1)";
                        }else{
                            $visa_sub_documents = "INSERT into visa_booking_sub_documents (booking_id, people_id,option_id,sub_document_id,document_upload,is_people,status) 
                            VALUES ('$booking_id', '$emp_id','$option_id','$doc_id','',2,0)";
                        }
                        mysqli_query($this->db, $visa_sub_documents);
                    }
                }
            }
        }
        
        for ($i = 0; $i < $no_of_employees; $i++) 
        {
            $eid = $a_id[$i];
            $econtact = $a_contact[$i];
            $ename = $a_name[$i];
            $eemail = $a_email[$i];

            $has_dummy_email = 0;

            if ($a_id_new[$i] != '') {
                $ecid = $a_id_new[$i];
            } elseif ($a_id_old[$i] != '') {
                $ecid = $a_id_old[$i];
            } else {
                $ecid = time() + $i;
            }

            if (!$eemail) {
                $eemail = "a" . $ecid . "@taxivaxi.com";
                $has_dummy_email = 1;
            }

            if ($a_id[$i]) {
                $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename' where id = '$eid'";
                mysqli_query($this->db, $q);

                $emp_id = $a_id[$i];
                $q = "INSERT into people_visa_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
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
                $q = "INSERT into people_visa_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
            }
            mysqli_query($this->db, $q);

            

            $eid = null;
        }

        $sql = mysqli_query($this->db, "SELECT b.*, g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id
                                WHERE b.id = '$booking_id'");

        $oes = array();
        $booking_details = array();
        if (mysqli_num_rows($sql) > 0) 
        {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_visa_misc_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $oes[] = $rlt2;
            }
        } 
        else 
        {
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }

        

        $result = array('access_token' => $token_id, 'Message' => "Booking ID $reference_no Added Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }


    public function addVendorVisaBooking(){
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $admin_id = intval($this->_request['admin_id']);
        $vendor_name = $this->_request['vendor_name'];
        $vendor_email = $this->_request['vendor_email']; 
        $vendor_phone_no = $this->_request['vendor_phone_no'];
        $vendor_address = $this->_request['vendor_address'];
        $vendor_price = $this->_request['vendor_price'];

        $vendor_visa_country = $this->_request['vendor_visa_country'];
        $vendor_service_charges = $this->_request['vendor_service_charges'];
        $vendor_case_count = $this->_request['vendor_case_count'];

        $aggrement_status = $this->_request['aggrement_status'];
        $vendor_aggrement = $this->_request['vendor_aggrement'];
        
        $query = "INSERT into visa_vendor_details (company_id,vendor_name,phone_no,email,address,price_details,visa_country,service_charges,no_of_case_count, status,aggrement)
				VALUES
				('$admin_id','$vendor_name', '$vendor_phone_no', '$vendor_email','$vendor_address','$vendor_price','$vendor_visa_country','$vendor_service_charges','$vendor_case_count', '$aggrement_status', '$vendor_aggrement')";
         

        if (mysqli_query($this->db, $query)) {
            $result = array('access_token' => $token_id, 'Message' => "Vendor Added Successfully");
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }
        else{
            $response = array('success' => "0", 'error' => 'Vendor Not Added. Please contact Site Administrator.');
            $this->response($this->json($response), 200);
        }
    }
    private function changeDocumentVisaBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $booking_email = $this->_request['booking_email'];

        try {
            
            $query = mysqli_query($this->db, "UPDATE visa_booking_documents 
            set document_upload = '$booking_email',status = 1
            where id = '$booking_id'");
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
    private function getVisaBookingDocumentDownload(){
        $token_id = $this->_request['access_token'];
        $doc_arrays = $this->_request['doc_array'];
        $subdoc_arrays = $this->_request['subdoc_array'];
        

        $country = $this->_request['country'];
        $visatype = $this->_request['visatype'];
        $processingtime = $this->_request['processingtime'];
        $entrytype = $this->_request['entrytype'];
        $stayduration = $this->_request['stayduration'];

        $embassy_charges = $this->_request['embassy_charges'];
        $service_charges = $this->_request['service_charges'];
        $total_amount = $this->_request['total_amount'];
        
        try {

            $visaprocessquery = "SELECT DISTINCT visa_processing_steps FROM visa_details 
            WHERE to_country='$country' AND
            visa_type_id='$visatype' AND
            entry='$entrytype' AND
            stay_validity='$stayduration' AND
            total='$total_amount'";

            $resultprecess = mysqli_query($this->db, $visaprocessquery);

            if ($resultprecess && mysqli_num_rows($resultprecess) > 0) {
                $visa_process_data = mysqli_fetch_assoc($resultprecess);
                $visa_processing_details = $visa_process_data['visa_processing_steps'];
            } else {
                $visa_processing_details = 'Unknown'; 
            }
            
            $visa_type_query = "SELECT DISTINCT visa_type FROM visa_type_details WHERE id='$visatype'";

            $resultv = mysqli_query($this->db, $visa_type_query);

            if ($resultv && mysqli_num_rows($resultv) > 0) {
                $visa_type_data = mysqli_fetch_assoc($resultv);
                $visa_type_name = $visa_type_data['visa_type'];
            } else {
                $visa_type_name = 'Unknown'; 
            }
            $results = array();
            foreach ($doc_arrays as $doc_array) {
                $query = "SELECT DISTINCT visa_required_document.document_name FROM visa_required_document WHERE id='$doc_array'";
                $sql = mysqli_query($this->db, $query);
                if (mysqli_num_rows($sql) > 0) {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $results[] = $rlt;
                    }
                }
            }

            foreach ($subdoc_arrays as $subdoc_array) {
                $query1 = "SELECT DISTINCT visa_sub_documents.document_name FROM visa_sub_documents WHERE id='$subdoc_array'";
                $sql1 = mysqli_query($this->db, $query1);
                
                if (mysqli_num_rows($sql1) > 0) {
                    while ($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)) {
                        $results[] = $rlt1;
                    }
                }
            }
                $baseFileName = "doc";
                $alldata = [];
                $alldata['visatype']= $visa_type_name;
                $alldata['embassy_charges']= $embassy_charges;
                $alldata['service_charges']= $service_charges;
                $alldata['processingtime']= $processingtime;
                $alldata['total_amount']= $total_amount;
                $alldata['entrytype']= $entrytype;
                $alldata['stayduration']= $stayduration;
                $alldata['visa_processing_details']= $visa_processing_details;
                
                $pdfFilePath = $this->generateVisaDocumentPDF($results,$baseFileName,$country,$alldata);
            $response = array(
                'success' => "1",
                'pdf' => $pdfFilePath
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

    public function generateVisaDocumentPDF($results, $baseFileName, $country, $alldata)
    {
        $html = '<h3 style="text-align:center;">Visa Details </h3>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse: collapse; width: 100%;">';
        $html .= '<tr><td>Visa Country:</td><td>' .$country . '</td></tr>';
        $html .= '<tr><td>Visa Type:</td><td>' . $alldata['visatype'] . '</td></tr>';
        $html .= '<tr><td>Type of Entry:</td><td>' . $alldata['entrytype'] . '</td></tr>';
        $html .= '<tr><td>Duration of Stay:</td><td>' . $alldata['stayduration'] . '</td></tr>';
        $html .= '<tr><td>Processing Time:</td><td>' . $alldata['processingtime'] . '</td></tr>';
        $html .= '<tr><td>Embassy Charges:</td><td>' . $alldata['embassy_charges'] . '</td></tr>';
        $html .= '<tr><td>Service Charges:</td><td>' . $alldata['service_charges'] . '</td></tr>';
        $html .= '<tr><td>Total:</td><td>' . $alldata['total_amount'] . '</td></tr>';
        $html .= '</table>';

        $html .= '<h4>Required Document Details</h4>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse: collapse; width: 100%;">';
        foreach ($results as $index => $item) {
            $i = $index + 1;
            $html .= '<tr><td style="width: 10%;">' . $i . '.</td><td style="width:90%;">' . $item['document_name'] . '</td></tr>';
        }
        $html .= '</table>';

        $html .= '<h4>Visa Processing Steps</h4>';
        $visa_processing_steps = explode(",", $alldata['visa_processing_details']);

        $html .= '<ul>';
        foreach ($visa_processing_steps as $step) {
            $html .= '<li>' . trim($step) . '</li>';
        }
        $html .= '</ul>';

        $html .= '<h4>Terms and Conditions</h4>';
        $html .= '<ul>';
        $html .= '<li style="padding-left: 0px; font-size: 11px;font-weight:normal;"> BAI Infosolutions Pvt Ltd shall not be liable for any losses or damages that the applicant could experience as a result of a delay in the visa application or approval procedure.</li>';
        $html .= '<li style="padding-left: 0px; font-size: 11px;font-weight:normal;">The decision to grant or refuse a visa is the sole prerogative of respective immigration and embassy.</li>';
        $html .= '<li style="padding-left: 0px; font-size: 11px;font-weight:normal;">Visa fees are non-refundable once applied, irrespective of approval and rejection.</li>';
        $html .= '<li style="padding-left: 0px; font-size: 11px;font-weight:normal;">Once approval is received to process the application, service charges will be applicable, even in case of withdrawal of application before submission to the respective embassy/immigration.</li>';
        $html .= '<li style="padding-left: 0px; font-size: 11px;font-weight:normal;">Visa fees are subject to change as per embassy and immigration information. The Embassy/Immigration has the right to ask for additional documents at the time of submission or later.</li>';
        $html .= '<li style="padding-left: 0px; font-size: 11px;font-weight:normal;">GST will be extra.</li>';
        $html .= '<li style="padding-left: 0px; font-size: 11px;font-weight:normal;">Visa fees will be paid at the time of biometric in Schengen countries.</li>';
        $html .= '<li style="padding-left: 0px; font-size: 11px;font-weight:normal;">Visa fees are subject to change without any prior notice.</li>';
        $html .= '</ul>';

        

        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');

        $uniqueFileName = 'pdf_' . uniqid() . '.pdf';
        // $pdfFilePath = $_SERVER['DOCUMENT_ROOT'] . "images/visa_doc/" . $uniqueFileName;
        // $pdf->Output($pdfFilePath, 'F');

        $pdfTempFilePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $uniqueFileName;
        $pdf->Output($pdfTempFilePath, 'F');

        $bucket = 'aws-taxivaxi-bucket';
        $directoryName = 'visa_doc/' . date('Y') . '/' . date('m') . '/' . date('d') . '/';
        $s3FilePath = $directoryName . $uniqueFileName;
        
        try {

            $s3Client = new S3Client([
                'version' => AMAZON_VERSION,
                'region' => AMAZON_REGION, 
                'credentials' => [
                    'key'    => AMAZON_KEY,
                    'secret' => AMAZON_SECRET,
                ],
            ]);
    
            $result = $s3Client->putObject([
                'Bucket' => $bucket,
                'Key'    => $s3FilePath,
                'Body'   => fopen($pdfTempFilePath, 'rb'),
                'ACL'    => 'public-read', 
            ]);
    
            unlink($pdfTempFilePath);
    
            return $result['ObjectURL'];

         
        } catch (Exception $e) {
            print_r($e->getMessage());
        }
        return $pdfTempFilePath;
    }


    
    private function changeSubDocumentVisaBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $booking_email = $this->_request['booking_email'];

        try {
            
            $query = mysqli_query($this->db, "UPDATE visa_booking_sub_documents 
            set document_upload = '$booking_email',status = 1
            where id = '$booking_id'");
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

    private function sendEmailForVisaIssueDocument()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $booking_comments = $this->_request['booking_comments'];
        $issue_comments = $this->_request['issue_comments'];

        mysqli_query($this->db, "INSERT INTO visa_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type,document_type) VALUES ('$booking_id', 'Request Issue Documents', now(),'$issue_comments','$admin_id', '10',''Document)");
        $booking_status_id = mysqli_insert_id($this->db);

        if (! $booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
					u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`, sa.email `approver_email`,ssi.sender_id `sms_sender_id`
					from frro_bookings `b`
					left join frro_request_types `rt` ON rt.id = b.request_type
					left join cities `c` ON c.id = b.city_id
					left join frro_status `fs` ON fs.id = b.frro_status
					left join users `u` on b.user_id = u.id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sa` on sg.authenticater_id = sa.id
					left join `groups` `g` on b.group_id = g.id
                    left join admins `a` on a.id = b.admin_id
                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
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
            $sms_sender_id = $booking_details['sms_sender_id'];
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
            if($sms_sender_id == 'TXIVXI'){
                $mail_body = visaStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'spoc');
                sendEmail($booking_details['approver_email'], "$ref_no | Visa Request for Issue in Documents", $mail_body);
            }else if($sms_sender_id == 'COTRAV'){
                $mail_body = ctvisaStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'spoc');
                sendCotravEmail($booking_details['approver_email'], "$ref_no | Visa Request for Issue in Documents", $mail_body);
            }
            
            // Email to Employee
            foreach ($oes as $oe) {
                if($sms_sender_id == 'TXIVXI'){
                    $mail_body = visaStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'oe', $oe["people_name"]);
                    sendEmail($oe['people_email'], "$ref_no | Visa Request for Issue in Documents", $mail_body);
                }else if($sms_sender_id == 'COTRAV'){
                    $mail_body = ctvisaStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'oe', $oe["people_name"]);
                    sendCotravEmail($oe['people_email'], "$ref_no | Visa Request for Issue in Documents", $mail_body);
                }
                
                
            }

            $response = array(
                'success' => "1",
                'error' => 'Mail Sent Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }
    private function sendEmailForVisaIssueSubDocument()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $booking_comments = $this->_request['booking_comments'];
        $issue_comments = $this->_request['issue_comments'];

        mysqli_query($this->db, "INSERT INTO visa_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type,document_type) VALUES ('$booking_id', 'Request Issue Documents', now(),'$issue_comments','$admin_id', '10','Sub Document')");
        $booking_status_id = mysqli_insert_id($this->db);

        if (! $booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
					u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`, sa.email `approver_email`
					from frro_bookings `b`
					left join frro_request_types `rt` ON rt.id = b.request_type
					left join cities `c` ON c.id = b.city_id
					left join frro_status `fs` ON fs.id = b.frro_status
					left join users `u` on b.user_id = u.id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sa` on sg.authenticater_id = sa.id
					left join `groups` `g` on b.group_id = g.id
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

            // Email to spoc

            if($sms_sender_id == 'TXIVXI'){
                $mail_body = visaStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'spoc');
                sendEmail($booking_details['approver_email'], "$ref_no | Visa Request for Issue in Documents", $mail_body);
            }else if($sms_sender_id == 'COTRAV'){
                $mail_body = ctvisaStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'spoc');
                sendCotravEmail($booking_details['approver_email'], "$ref_no | Visa Request for Issue in Documents", $mail_body);
            }
            
            // Email to Employee
            foreach ($oes as $oe) {
                if($sms_sender_id == 'TXIVXI'){
                    $mail_body = visaStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'oe', $oe["people_name"]);
                    sendEmail($oe['people_email'], "$ref_no | Visa Request for Issue in Documents", $mail_body);
                }else if($sms_sender_id == 'COTRAV'){
                    $mail_body = visaStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'oe', $oe["people_name"]);
                    sendCotravEmail($oe['people_email'], "$ref_no | Visa Request for Issue in Documents", $mail_body);
                }
                
            }

            $response = array(
                'success' => "1",
                'error' => 'Mail Sent Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }
    private function getAllVisaStatus()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['booking_id'];

        if (empty($type))
            $type = 0;


        $query = "SELECT DISTINCT * FROM visa_status";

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
                    'Status' => $result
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

    private function getVisaBookingStatus()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $current_status_id = $this->_request['current_status_id'];
        $visa_valid_date = $this->_request['visa_valid_date'];

        $upload_visa = $this->_request['upload_visa'];
        $rejection_letter = $this->_request['rejection_letter'];
        
        $nowdatetime = date('Y-m-d H:i:s');
        if (!empty($upload_visa)) {
            $attachment_type = 'Visa';
            $file_path = $upload_visa;
        } elseif (!empty($rejection_letter)) {
            $attachment_type = 'Rejection Letter';
            $file_path = $rejection_letter;
        } else {
            $attachment_type = 'Visa';
            $file_path = '';
        }

        switch ($current_status_id) {
            case 2:
                $query = "UPDATE visa_bookings SET visa_valid_upto = '$visa_valid_date',visa_upload = '$upload_visa', status = '$current_status_id',rejection_letter = '$rejection_letter',under_process_datetime = '$nowdatetime' WHERE id = '$booking_id'";
                break;
            case 3:
                $query = "UPDATE visa_bookings SET visa_valid_upto = '$visa_valid_date',visa_upload = '$upload_visa', status = '$current_status_id',rejection_letter = '$rejection_letter',pending_application_datetime = '$nowdatetime' WHERE id = '$booking_id'";
                break;
            case 5:
                $query = "UPDATE visa_bookings SET visa_valid_upto = '$visa_valid_date',visa_upload = '$upload_visa', status = '$current_status_id',rejection_letter = '$rejection_letter',approved_datetime = '$nowdatetime' WHERE id = '$booking_id'";
                break;
            case 6:
                $query = "UPDATE visa_bookings SET visa_valid_upto = '$visa_valid_date',visa_upload = '$upload_visa', status = '$current_status_id',rejection_letter = '$rejection_letter',rejected_datetime = '$nowdatetime' WHERE id = '$booking_id'";
                break;
            case 7:
                $query = "UPDATE visa_bookings SET visa_valid_upto = '$visa_valid_date',visa_upload = '$upload_visa', status = '$current_status_id',rejection_letter = '$rejection_letter',doument_required_datetime = '$nowdatetime' WHERE id = '$booking_id'";
                break;
            case 9:
                $query = "UPDATE visa_bookings SET visa_valid_upto = '$visa_valid_date',visa_upload = '$upload_visa', status = '$current_status_id',rejection_letter = '$rejection_letter',application_withdrawal_datetime = '$nowdatetime' WHERE id = '$booking_id'";
                break;
            case 10:
                $query = "UPDATE visa_bookings SET visa_valid_upto = '$visa_valid_date',visa_upload = '$upload_visa', status = '$current_status_id',rejection_letter = '$rejection_letter',interview_required_datetime = '$nowdatetime' WHERE id = '$booking_id'";
                break;
            default:
                $query = "UPDATE visa_bookings SET visa_valid_upto = '$visa_valid_date',visa_upload = '$upload_visa', status = '$current_status_id',rejection_letter = '$rejection_letter' WHERE id = '$booking_id'";
                break;
        }
    
        
        
        if (mysqli_query($this->db, $query)) {

                $sql1 = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, 
                u.email, u.user_cid, rt.visa_type `request_type_name`, fs.status `frro_status_string`, 
                sa.email `approver_email`,ssi.sender_id `sms_sender_id`
                from visa_bookings `b` 
                left join visa_type_details `rt` ON rt.id = b.purpose_of_travel 
                left join visa_status `fs` ON fs.id = b.status 
                left join users `u` on b.user_id = u.id 
                left join subgroups `sg` on b.subgroup_id = sg.id 
                left join subgroup_authenticater `sa` ON sa.id = sg.authenticater_id 
                left join `groups` `g` on b.group_id = g.id 
                left join admins `a` on a.id = b.admin_id
                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                where b.id = '$booking_id'");

                if (mysqli_num_rows($sql1) > 0) {

                    $booking_details = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                    $booking_details['booking_id'] = $booking_details['reference_no'];
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $mail_cc = array($booking_details['approver_email'], "vinod@taxivaxi.com");
                    
                    if($file_path){
                        if($sms_sender_id == 'TXIVXI'){
                            $mail_body = visaStatusChanged($booking_details,$attachment_type);
                            sendSwiftMail2($booking_details['email'], "VISA Service Status Update | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$booking_details['request_type_name']." | Booking ID:".$booking_details['booking_id']."", $mail_body,$mail_cc, array(),$file_path);
                        }else if($sms_sender_id == 'COTRAV'){
                            $mail_body = ctvisaStatusChanged($booking_details,$attachment_type);
                            sendCotravSwiftMail2($booking_details['email'], "VISA Service Status Update | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$booking_details['request_type_name']." | Booking ID:".$booking_details['booking_id']."", $mail_body,$mail_cc, array(),$file_path);
                        }
                    }else{
                        if($sms_sender_id == 'TXIVXI'){
                            $mail_body = visaStatusChanged($booking_details,$attachment_type);
                            sendEmail($booking_details['email'], "VISA Service Status Update | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$booking_details['request_type_name']." | Booking ID:".$booking_details['booking_id']."", $mail_body,"Taxivaxi Corporate<corporate@taxivaxi.com>");
                        }else if($sms_sender_id == 'COTRAV'){
                            
                            $mail_body = ctvisaStatusChanged($booking_details,$attachment_type);
                            sendCotravEmail($booking_details['email'], "VISA Service Status Update | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$booking_details['request_type_name']." | Booking ID:".$booking_details['booking_id']."", $mail_body);
                        }
                    }
                    
                    
                    $response = array(
                        'success' => "1",
                        'error' => 'Status Added Successfully'
                    );
                    http_response_code(200);
                    echo json_encode($response);
                }
        } else {
            // Error handling if the query fails
            $response = array(
                'success' => "0",
                'error' => 'Error updating status'
            );
            http_response_code(500); // Internal Server Error
            echo json_encode($response);
        }
        
            
            
            
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            
            $this->response($this->json($response), 200);
    }

    private function getVisaBookingPaymentDate()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        // $payment_amount = $this->_request['payment_amount'];
        $embassy_charges = $this->_request['embassy_charges'];
        // $service_fees = $this->_request['service_fees'];
        // $gst = $this->_request['gst'];
        // $payable_amount = $this->_request['payable_amount'];
        $vendor_charges = $this->_request['vendor_charges'];
        $payment_datetime = $this->_request['payment_datetime'];

        $appointment_charges = $this->_request['appointment_charges'];
        $courier_charges = $this->_request['courier_charges'];
        $photo_development_charges = $this->_request['photo_development_charges'];
        $visa_expedite_charges = $this->_request['visa_expedite_charges'];
        $miscellaneous_charges = $this->_request['miscellaneous_charges'];
        $tax_and_fee = $this->_request['tax_and_fee'];
        $client_charges = $this->_request['client_charges'];
        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $charges_comment = $this->_request['charges_comment'];
        
        $query = "UPDATE visa_bookings SET payment_date = '$payment_datetime',visa_charges = '$embassy_charges',
        vendor_charges = '$vendor_charges',
        appointment_charges = '$appointment_charges',courier_charges = '$courier_charges',photo_development_charges = '$photo_development_charges',
        visa_expedite_charges = '$visa_expedite_charges',miscellaneous_charges = '$miscellaneous_charges',tax_and_fee = '$tax_and_fee',
        client_charges = '$client_charges',paid_by_taxivaxi = '$paid_by_taxivaxi',charges_comment = '$charges_comment'

        WHERE id = '$booking_id'";
        if (mysqli_query($this->db, $query)) {
            $response = array(
                'success' => "1",
                'error' => 'Payment Updated Successfully'
            );
            // Sending response
            http_response_code(200);
            echo json_encode($response);
        } else {
            // Error handling if the query fails
            $response = array(
                'success' => "0",
                'error' => 'Error updating status'
            );
            http_response_code(500); // Internal Server Error
            echo json_encode($response);
        }
        
      
            
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            
            $this->response($this->json($response), 200);
    }
    
    public function visaType() {
        $token_id = $this->_request['access_token'];
        $visa_country = $this->_request['visa_country'];

        $query = "SELECT visa_type_details.* FROM visa_details 
        left join visa_type_details on visa_details.visa_type_id = visa_type_details.id
        WHERE visa_details.to_country = '$visa_country'";

        $sql = mysqli_query($this->db, $query);
    
        if (!$sql) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
    
        $visa_types = array();
        while ($row = mysqli_fetch_assoc($sql)) {
            $visa_types[] = $row;
        }
    
        $result = array('access_token' => $token_id, 'visa_types' => $visa_types);
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }
    
    public function getAllRequiredDocument(){
        $token_id = $this->_request['access_token'];
        $visa_country = $this->_request['visa_country'];
        $visa_type = $this->_request['visa_type'];
    
        $required_documents = array();
    
        $query = "SELECT visa_required_document.id, visa_required_document.document_name 
            FROM visa_details 
            LEFT JOIN visa_required_document 
            ON FIND_IN_SET(visa_required_document.id, visa_details.required_document) > 0
            WHERE visa_details.to_country = '$visa_country' 
            AND visa_details.visa_type_id = '$visa_type' 
            AND visa_required_document.sub_document = 0";
    
        $sql = mysqli_query($this->db, $query);
    
        if (!$sql) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
    
        while ($row = mysqli_fetch_assoc($sql)) {
            $required_documents[] = $row;
        }
        $sub_required_documents = array();
        $querysub = "
            SELECT visa_required_document.id, visa_required_document.document_name
            FROM visa_details 
            LEFT JOIN visa_required_document 
            ON FIND_IN_SET(visa_required_document.id, visa_details.required_document) > 0
            LEFT JOIN visa_sub_documents 
            ON visa_required_document.id = visa_sub_documents.visa_document_id
            WHERE visa_details.to_country = '$visa_country' 
            AND visa_details.visa_type_id = '$visa_type' 
            AND visa_required_document.sub_document = 1
        ";
    
        $sqlsub = mysqli_query($this->db, $querysub);
    
        if (!$sqlsub) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
    
        while ($rowsub = mysqli_fetch_assoc($sqlsub)) {
            $sub_required_documents[] = $rowsub;
        }

        $sub_required_documents_details = array();
        $querysubd = "
            SELECT visa_sub_documents.visa_document_id,visa_sub_documents.id, visa_sub_documents.document_name
            FROM visa_details 
            LEFT JOIN visa_sub_documents 
            ON FIND_IN_SET(visa_sub_documents.id, visa_details.sub_documents) > 0
            WHERE visa_details.to_country = '$visa_country' 
            AND visa_details.visa_type_id = '$visa_type' 
        ";
    
        $sqlsubd = mysqli_query($this->db, $querysubd);
    
        if (!$sqlsubd) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
    
        while ($rowsubd = mysqli_fetch_assoc($sqlsubd)) {
            $sub_required_documents_details[] = $rowsubd;
        }
        $type_of_entry = array();
        $entryquery = "
            SELECT visa_details.entry
            FROM visa_details 
            WHERE visa_details.to_country = '$visa_country' 
            AND visa_details.visa_type_id = '$visa_type' 
        ";
    
        $sqlentry = mysqli_query($this->db, $entryquery);
    
        if (!$sqlentry) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
        while ($rowentry = mysqli_fetch_assoc($sqlentry)) {
            $type_of_entry[] = $rowentry;
        }

        $stay_validity = array();
        $stayquery = "
            SELECT visa_details.stay_validity
            FROM visa_details 
            WHERE visa_details.to_country = '$visa_country' 
            AND visa_details.visa_type_id = '$visa_type' 
        ";
    
        $sqlstay = mysqli_query($this->db, $stayquery);
    
        if (!$sqlstay) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
        while ($rowstay = mysqli_fetch_assoc($sqlstay)) {
            $stay_validity[] = $rowstay;
        }

        $visa_processing_steps = array();
        $visa_steps = "
            SELECT visa_details.visa_processing_steps
            FROM visa_details 
            WHERE visa_details.to_country = '$visa_country' 
            AND visa_details.visa_type_id = '$visa_type' 
        ";
    
        $sqlvisa_steps = mysqli_query($this->db, $visa_steps);
    
        if (!$sqlvisa_steps) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
        while ($rowvisa_steps = mysqli_fetch_assoc($sqlvisa_steps)) {
            $visa_processing_steps[] = $rowvisa_steps;
        }

        $payment_details = array();
        $visa_steps = "
            SELECT embassy_charges,service_charges,total
            FROM visa_details 
            WHERE visa_details.to_country = '$visa_country' 
            AND visa_details.visa_type_id = '$visa_type' 
        ";
    
        $sqlvisa_steps = mysqli_query($this->db, $visa_steps);
    
        if (!$sqlvisa_steps) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
        while ($rowvisa_steps = mysqli_fetch_assoc($sqlvisa_steps)) {
            $payment_details[] = $rowvisa_steps;
        }

        $processing_time = array();
        $timequery = "
            SELECT Processing_time
            FROM visa_details 
            WHERE visa_details.to_country = '$visa_country' 
            AND visa_details.visa_type_id = '$visa_type' 
        ";
    
        $sqltime = mysqli_query($this->db, $timequery);
    
        if (!$sqltime) {
            $error = array('success' => "0", "error" => "Query execution error: " . mysqli_error($this->db), "response" => array());
            $this->response($this->json($error), 500);
            return;
        }
        while ($rowtime = mysqli_fetch_assoc($sqltime)) {
            $processing_time[] = $rowtime;
        }
        
        $result = array('access_token' => $token_id,'stay_validity'=>$stay_validity,'type_of_entry'=>$type_of_entry, 'required_documents' => $required_documents,'sub_required_documents'=>$sub_required_documents,'sub_required_documents_details'=>$sub_required_documents_details,'visa_processing_steps'=>$visa_processing_steps,'price_details'=>$payment_details,'processing_time'=>$processing_time);
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }
    
    private function editVisaMiscEmployees()
    {

        $booking_id = $this->_request['booking_id'];
        $no_of_employees = $this->_request['no_of_employees'];
        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $spoc_id = intval($this->_request['spoc_id']);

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
        for ($i; $i <= (int) $no_of_seats; $i++) {
            array_push($a_id, $this->_request['employee_id_' . $i]);
            array_push($a_id_new, $this->_request['new_employee_id_' . $i]);
            array_push($a_id_old, $this->_request['old_employee_id_' . $i]);
            array_push($a_contact, $this->_request['employee_contact_' . $i]);
            array_push($a_name, $this->_request['employee_name_' . $i]);

            array_push($a_email, $this->_request['employee_email_' . $i]);
        }

        mysqli_query($this->db, "DELETE from people_visa_misc_bookings where booking_id='$booking_id'");
        mysqli_query($this->db, "UPDATE visa_misc_bookings set no_of_employees = '$no_of_employees' where id = '$booking_id'");

        for ($i = 0; $i < (int) $no_of_employees; $i++) {
            if ($a_id[$i]) {
                //$response = array('success'=> "0",'error'  => $a_id);
                //$this->response($this->json($response),200);

                $eid = $a_id[$i];
                $ecid = $a_id_old[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];

                $q = "UPDATE people set people_cid ='$ecid', people_contact = '$econtact',people_name = '$ename',people_email = '$eemail' where id = '$eid'";
                mysqli_query($this->db, $q);

                $eid = $a_id[$i];
                $q1 = "INSERT into people_visa_misc_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q1);
            } else {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];
                $has_dummy_email = 0;
                if ($a_id_new[$i] != '') {
                    $ecid = $a_id_new[$i];
                } elseif ($a_id_old[$i] != '') {
                    $ecid = $a_id_old[$i];
                } else {
                    $ecid = time() + $i;
                }

                if (!$eemail) {
                    $eemail = 'a' . time() . $i . "@taxivaxi.com";
                    $has_dummy_email = 1;
                }

                $emp_id = 0;
                $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                if (mysqli_num_rows($sqlp) > 0) {
                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $emp_id = $rltp['id'];
                } else {
                    mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail','$has_dummy_email')");
                    $emp_id = mysqli_insert_id($this->db);
                }

                $q = "INSERT into people_visa_misc_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                mysqli_query($this->db, $q);
            }
        }
    }

    private function getVisaEmployeebooking()
    {

        $booking_id = $this->_request['booking_id'];
        $no_of_seats = $this->_request['no_of_seats'];
        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $spoc_id = intval($this->_request['spoc_id']);
        $user_type = $this->_request['user'];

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
        for ($i; $i <= (int) $no_of_seats; $i++) {
            array_push($a_id, $this->_request['employee_id_' . $i]);
            array_push($a_id_new, $this->_request['new_employee_id_' . $i]);
            array_push($a_id_old, $this->_request['old_employee_id_' . $i]);
            array_push($a_contact, $this->_request['employee_contact_' . $i]);
            array_push($a_name, $this->_request['employee_name_' . $i]);

            array_push($a_email, $this->_request['employee_email_' . $i]);
        }

        mysqli_query($this->db, "DELETE from people_visa_bookings where booking_id='$booking_id'");
        mysqli_query($this->db, "UPDATE visa_bookings set no_of_employees = '$no_of_seats' where id = '$booking_id'");

        for ($i = 0; $i < (int) $no_of_seats; $i++) {
            if ($a_id[$i]) {
                //$response = array('success'=> "0",'error'  => $a_id);
                //$this->response($this->json($response),200);

                $eid = $a_id[$i];
                $ecid = $a_id_old[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];

                $q = "UPDATE people set people_cid ='$ecid', people_contact = '$econtact',people_name = '$ename',people_email = '$eemail' where id = '$eid'";
                mysqli_query($this->db, $q);

                $eid = $a_id[$i];
                $q1 = "INSERT into people_visa_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q1);
            } else {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];
                $has_dummy_email = 0;
                if ($a_id_new[$i] != '') {
                    $ecid = $a_id_new[$i];
                } elseif ($a_id_old[$i] != '') {
                    $ecid = $a_id_old[$i];
                } else {
                    $ecid = time() + $i;
                }

                if (!$eemail) {
                    $eemail = 'a' . time() . $i . "@taxivaxi.com";
                    $has_dummy_email = 1;
                }

                $emp_id = 0;
                $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                if (mysqli_num_rows($sqlp) > 0) {
                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $emp_id = $rltp['id'];
                } else {
                    mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail','$has_dummy_email')");
                    $emp_id = mysqli_insert_id($this->db);
                }

                $q = "INSERT into people_visa_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                mysqli_query($this->db, $q);
            }
        }
    }
    //Get All Bookings with Details

    private function getAllTaxivaxiVisaMiscBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {

            $query = "SELECT b.*, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`
                                from visa_misc_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                WHERE 1 ORDER BY b.id";

            
            

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid`, pb.id from people `p` inner join people_visa_misc_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    $people = array();
                    while ($rlt2 = mysqli_fetch_array($sql2)) {
                        array_push($people, $rlt2);
                    }
                    $rlt['People'] = $people;
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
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

   
    private function viewVisaMiscBooking()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, fc.date_change_charges, fc.seat_charges, fc.meal_charges, fc.extra_baggage_charges, fc.fast_forward_charges, fc.vip_service_charges,
            fcp.date_change_charges AS cancel_date_change_charges, fcp.seat_charges AS cancel_seat_charges, fcp.meal_charges AS cancel_meal_charges, fcp.extra_baggage_charges AS cancel_extra_baggage_charges, fcp.fast_forward_charges AS cancel_fast_forward_charges, fcp.vip_service_charges AS cancel_vip_service_charges, ta.username AS created_by,
            u.user_name, u.email AS user_email, u.user_contact,
            i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.ticket, i.voucher, i.vendor_ticket, i.paid_by_taxivaxi, i.total_ex_tax_fees, i.tax_and_fees, i.gst_k3, i.is_cancelled, i.cancellation_charge,
            i.created AS invoice_created, i.is_billed, bills.bill_reference_no, bills.created_at AS bill_created, i.comment_client, i.comment_taxivaxi, i.status AS invoice_status, al.cabin_baggage_policy
            FROM flight_bookings `b`
            LEFT JOIN users `u` ON b.user_id = u.id
            LEFT JOIN flight_invoice `i` ON b.invoice_id = i.id
            LEFT JOIN airlines `al` ON b.flight_name = al.airline_short_name
            LEFT JOIN bills ON i.bill_id = bills.id
            LEFT JOIN flight_charges_paid_by_taxivaxi `fc` ON fc.booking_id = b.id
            LEFT JOIN flight_cancellation_paid_by_taxivaxi `fcp` ON fcp.booking_id = b.id
            LEFT JOIN taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
            WHERE b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql);
                $no_of_seats = $result['no_of_seats'];

                $result['invoice_status_str'] = '';
                $invoice_status = $result['invoice_status'];
                switch ($invoice_status) {
                    case '1':
                        $result['invoice_status_str'] = 'Unbilled';
                        break;
                    case '2':
                        $result['invoice_status_str'] = 'Cleared by SPOC';
                        break;
                    case '3':
                        $result['invoice_status_str'] = 'Corection Needed';
                        break;
                    case '4':
                        $result['invoice_status_str'] = 'Billed';
                        break;
                    case '5':
                        $result['invoice_status_str'] = 'Paid';
                        break;
                    case '6':
                        $result['invoice_status_str'] = 'Cleared for Billing';
                        break;
                    case '7':
                        $result['invoice_status_str'] = 'Correction Needed';
                        break;
                    case '8':
                        $result['invoice_status_str'] = 'Cancelled';
                        break;
                }

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT
							p.*
							from people `p`
							INNER join people_flight_bookings `pb` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id' and is_return = 0");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $sql1 = mysqli_query($this->db, "SELECT * from flight_passenger_details where flight_booking_flight_id = {$rlt2['id']} order by id ASC");
                    while ($rlt3 = mysqli_fetch_array($sql1)) {
                        $rlt2['passenger_data'][] = $rlt3;
                    }
                    array_push($result2, $rlt2);
                }
                $result['Flights'] = $result2;

                //Return Flight Details
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id' and is_return = 1 order by id ASC");
                // $response = array('success' => "0", 'error' => "SELECT * from flight_booking_flights where booking_id = '$booking_id' and is_return = 1 ");
                // $this->response($this->json($response), 200);
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $sql1 = mysqli_query($this->db, "SELECT * from flight_passenger_details where flight_booking_flight_id = {$rlt2['id']} and is_return = 1 order by id ASC");
                    //         $response = array('success' => "0", 'error' => "SELECT * from flight_passenger_details where flight_booking_flight_id = {$rlt2['id']} and is_return = 1 order by id ASC");
                    // $this->response($this->json($response), 200);
                    while ($rlt3 = mysqli_fetch_array($sql1)) {
                        $rlt2['passenger_data'][] = $rlt3;
                    }
                    array_push($result2, $rlt2);
                }
                $result['ReturnFlights'] = $result2;

                /* $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_tracking_status where booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2))
                {
                array_push($result2, $rlt2);
                }
                $result['Tracking_Status'] = $result2; */

                $result['assigned_by'] = '';
                $result['assign_date'] = '';

                $sql2 = mysqli_query($this->db, "SELECT l.id, l.created_by, ta.username `assigned_by`, l.created `assigned_at` from flight_invoice_log `l` LEFT JOIN taxivaxi_admins `ta` ON l.created_by = ta.id where booking_id = '$booking_id' ORDER BY l.created DESC LIMIT 1");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $result['assigned_by'] = $rlt2['assigned_by'];
                    $result['assign_date'] = $rlt2['assigned_at'];
                }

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

    private function getTaxiVaxiVisaMiscBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $usage_type = $this->_request['usage_type'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $date_type = $this->_request['date_type'];
        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }

        try {
            $query = "SELECT b.*, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`
                                from visa_misc_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                WHERE 1";

            if ($date_type == "booking_date") {
                $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
            } 

           
            if ($admin_id != 'all') {
                $query .= " and b.admin_id = '$admin_id'";
            }

            if ($usage_type != 'all') 
            {
                if($usage_type == 'Others')
                    $query.= " and b.usage_type NOT IN ('Visa Services','Travel Insurance')";
                $query .= " and b.usage_type = '$usage_type'";
            }

            $query .= " order by b.id asc";

            //$response = array('success' => "0", 'error' => $query);
            //$this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['reference_no'];
                    $rlt2['Company Name'] = $rlt['corporate_name'];
                    $booking_id = $rlt['id'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Travel Request Code'] = $rlt['tr_no'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Usage Type'] = $rlt['usage_type'];
                    $rlt2['Resident Country'] = $rlt['resident_country'];
                    $rlt2['Visa Country'] = $rlt['visa_country'];
                    $rlt2['Purpose of Travel'] = $rlt['purpose_of_travel'];
                    $rlt2['SPOC Name'] = $rlt['spoc_name'];
                    $rlt2['No. Of Employees'] = $rlt['no_of_employees'];
                    $rlt2['Employees'] = '';
                    $rlt2['Created By'] = $rlt['created_by_name'];
                    $rlt2['Status'] = $rlt['status'];
                    $rlt2['Remarks'] = $rlt['remarks'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];

                    $passenger_names = '';
                    $passenger_ids = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people_visa_misc_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . ", ";
                        $passenger_ids .= $rlt3['people_cid'] . ", ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Employees'] = $passenger_names;
                    //$rlt2['Passenger IDs'] = rtrim($passenger_ids, ", ");

                    array_push($result, $rlt2);
                }
                $result = array('access_token' => $token_id, 'ReportData' => $result);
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

    

    private function getAllVendorVisaBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->_request['admin_id'];
        try {

            $query = "SELECT b.*,a.corporate_name from visa_vendor_details `b`
                    left join admins `a` on b.company_id = a.id
                    WHERE 1 ORDER BY b.id";

                
            $sql = mysqli_query($this->db, $query);
            
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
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
    
    private function viewVisaBooking()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        
        $auth_id = 0;
        if($user_type == 'SPOC')
        {
			$auth_id = $this->checkEmployee($token_id);
		}
		elseif($user_type == "Approver")
		{
			$auth_id = $this->checkAuthone($token_id);
		}
		elseif($user_type == 'Admin')
		{
			$admin = $this->checkAdmin($token_id);
			$auth_id = $admin['admin_id'];
		}
		else
		{
			$auth_id = $this->checkTaxivaxiAdmin($token_id);
		}
		
        $booking_id = $this->_request['booking_id'];

        try {
            $query = "SELECT b.*,g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,
                u.user_name `spoc_name`, u.email `spoc_email`,u.user_contact `spoc_contact`,tb.username `created_by_name`
            from visa_bookings `b`
            left join users `u` on b.user_id = u.id
            left join `groups` `g` on b.group_id = g.id
            left join admins `a` on g.admin_id = a.id
            left join taxivaxi_admins `tb` ON b.created_by = tb.id
            left join visa_type_details on b.purpose_of_travel = visa_type_details.id
            where b.id = '$booking_id' ";
            
            switch($user_type)
            {
				case 'SPOC':
				{
					$query .= "AND b.user_id = '$auth_id'";
					break;
				}
				case 'Approver':
				{
					$query .= "AND b.subgroup_id in (select subgroup_id from subgroup_authenticater where id = '$auth_id')";
					break;
				}
				case 'Admin':
				{
					$query .= "AND b.admin_id = '$auth_id'";
					break;
				}
			}

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_frro = $rlt['status_frro_string'];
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

                    /*switch ($status_frro) {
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
                    }*/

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
                    // array_push($result, $rlt);

                    $booking_id = $rlt['id'];

                    
                    
                    $rlt['employee_name'] = 'NA';
                    $rlt['employee_contact'] = 'NA';
                    $rlt['employee_email'] = 'NA';
                    $rlt['employee_cid'] = 'NA';

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_visa_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

                    if (mysqli_num_rows($sql2) > 0) {
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $rlt['employee_name'] = $rlt2['employee_name'];
                        $rlt['employee_contact'] = $rlt2['employee_contact'];
                        $rlt['employee_email'] = $rlt2['employee_email'];
                        $rlt['employee_cid'] = $rlt2['employee_cid'];
                    }

                    /*$sqlslslsl = "SELECT tbts.*,ta.username from frro_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.created desc LIMIT 1";
                    $sql3 = mysqli_query($this->db, $sqlslslsl);

                    if ($rlt3 = mysqli_fetch_array($sql3)) {
                        $taxivaxi_comment1 = "<strong>" . $rlt3['username'] . "</strong>" . " [" . date('d M Y', strtotime($rlt3['status_date'])) . "] : " . $rlt3['tracking_status'] . "<br>";

                        $taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to " . $rlt3['assign_to_name'] . " </strong>";
                    } else {
                        $taxivaxi_comment1 = "";
                        $taxivaxi_comment2 = "";
                    }

                    $rlt['taxi_booking_status'] = $taxivaxi_comment1;
                    $rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;*/

                    $result[] = $rlt;
                }
                $result = array(
                    'access_token' => $token_id,
                    'BookingDetail' => $result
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

    private function getVisaBookingEmployee()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['booking_id'];

        if (empty($type))
            $type = 0;

        $query = "select distinct ed.*,d.*
        from people_visa_bookings `ed` 
        LEFT join people `d` ON ed.people_id = d.id 
        where ed.booking_id = '$type'";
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
                    'Employees' => $result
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

    private function getVisaBookingFamily()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['booking_id'];

        if (empty($type))
            $type = 0;

        $query = "select distinct ed.*
        from visa_booking_family_details `ed` 
        where ed.booking_id = '$type'";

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
                    'Family_Members' => $result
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

    private function getVisaBookingDocument()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['booking_id'];

        if (empty($type))
            $type = 0;


        $query = "SELECT DISTINCT ed.*, visa_required_document.document_name, visa_required_document.add_info,
            CASE
                WHEN ed.is_people = 1 THEN people.people_name
                WHEN ed.is_people = 2 THEN family_details.member_name
            END AS person_name
        FROM visa_booking_documents AS ed
        LEFT JOIN visa_required_document ON visa_required_document.id = ed.document_id
        LEFT JOIN people ON ed.people_id = people.id AND ed.is_people = 1
        LEFT JOIN visa_booking_family_details AS family_details ON ed.people_id = family_details.id AND ed.is_people = 2
        WHERE ed.booking_id = '$type'";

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
    private function getVisaBookingSubDocument()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['booking_id'];

        if (empty($type))
            $type = 0;

            $query = "SELECT DISTINCT ed.*, visa_sub_documents.document_name as sub_document_name, visa_sub_documents.visa_document_id,
            visa_required_document.document_name as option_name,
            CASE
                WHEN ed.is_people = 1 THEN people.people_name
                WHEN ed.is_people = 2 THEN family_details.member_name
            END AS person_name
        FROM visa_booking_sub_documents AS ed
        LEFT JOIN visa_sub_documents ON visa_sub_documents.id = ed.sub_document_id
        LEFT JOIN visa_required_document ON visa_required_document.id = ed.option_id
        LEFT JOIN people ON ed.people_id = people.id AND ed.is_people = 1
        LEFT JOIN visa_booking_family_details AS family_details ON ed.people_id = family_details.id AND ed.is_people = 2
        WHERE ed.booking_id = '$type'";

        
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
                    'uploadSubDocuments' => $result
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

    private function getVisaBookingEmployeePendingDocument()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['booking_id'];

        if (empty($type))
            $type = 0;

            $query = "SELECT DISTINCT ed.*, visa_required_document.document_name, visa_required_document.add_info,
            CASE
                WHEN ed.is_people = 1 THEN people.people_name
                WHEN ed.is_people = 2 THEN family_details.member_name
            END AS person_name
        FROM visa_booking_documents AS ed
        LEFT JOIN visa_required_document ON visa_required_document.id = ed.document_id
        LEFT JOIN people ON ed.people_id = people.id AND ed.is_people = 1
        LEFT JOIN visa_booking_family_details AS family_details ON ed.people_id = family_details.id AND ed.is_people = 2
        WHERE ed.booking_id = '$type' 
        AND ed.status = 0";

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
                    'pendingDocuments' => $result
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
    
    private function getVisaBookingEmployeePendingSubDocument()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['booking_id'];

        if (empty($type))
            $type = 0;

            $query = "SELECT DISTINCT ed.*, visa_sub_documents.document_name as sub_document_name, visa_sub_documents.visa_document_id,
                visa_required_document.document_name as option_name,
                CASE
                    WHEN ed.is_people = 1 THEN people.people_name
                    WHEN ed.is_people = 2 THEN family_details.member_name
                END AS person_name
            FROM visa_booking_sub_documents AS ed
            LEFT JOIN visa_sub_documents ON visa_sub_documents.id = ed.sub_document_id
            LEFT JOIN visa_required_document ON visa_required_document.id = ed.option_id
            LEFT JOIN people ON ed.people_id = people.id AND ed.is_people = 1
            LEFT JOIN visa_booking_family_details AS family_details ON ed.people_id = family_details.id AND ed.is_people = 2
            WHERE ed.booking_id = '$type' 
            AND ed.status = 0";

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
                    'pendingSubDocuments' => $result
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

    private function sendVisaBookingEmailForPendingDocument()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $new_email = $this->_request['new_email'];
        $booking_comments = $this->_request['booking_comments'];

        mysqli_query($this->db, "INSERT INTO visa_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type,document_type) VALUES ('$booking_id', 'Request Pending Documents', now(),'$booking_comments','$admin_id', '10','Document')");
        $booking_status_id = mysqli_insert_id($this->db);
        
        if (! $booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
					u.user_cid, rt.visa_type `request_type_name`, fs.status `visa_status_string`,
					sa.email `approver_email`,ssi.sender_id `sms_sender_id`
					from visa_bookings `b`
					left join visa_type_details `rt` ON rt.id = b.purpose_of_travel
					left join visa_status `fs` ON fs.id = b.status
					left join users `u` on b.user_id = u.id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sa` on sg.authenticater_id = sa.id
					left join `groups` `g` on b.group_id = g.id
                    left join admins `a` on a.id = b.admin_id
                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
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
            $sms_sender_id = $booking_details['sms_sender_id'];
            

            $pending_docs = $this->_request['list_documents'];
            $tags = implode(', ', $pending_docs);

            

            
            if($new_email){
                mysqli_query($this->db, "INSERT INTO visa_bookings_document_pending_request_logs (request_id,from_email_id,request_document) VALUES ('$booking_id', '$new_email','$tags')");
                $mail_cc = array($booking_details['approver_email'], "vinod@taxivaxi.com", $booking_details['registered_email']);
                $upload_document_link = '<a href="'.BASE_URL.'businessspoc/view-visa-booking/'.$booking_details['id'].'">Portal Weblink for uploading the documents</a>';
                if($sms_sender_id == 'TXIVXI'){
                    $mail_body = visaPendingDocumentsRequest($booking_comments,$booking_details, $pending_docs, $upload_document_link);
                    sendEmail($new_email, "VISA ".$booking_details['request_type_name']." Request: Document Request | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$ref_no, $mail_body, "TaxiVaxi Corporate<corporate@taxivaxi.com>", $mail_cc);
                }else if($sms_sender_id == 'COTRAV'){
                    $mail_body = ctvisaPendingDocumentsRequest($booking_comments,$booking_details, $pending_docs, $upload_document_link);
                    sendCotravEmail($new_email, "VISA ".$booking_details['request_type_name']." Request: Document Request | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$ref_no, $mail_body, "Cotrav<bookings@cotrav.co>", $mail_cc);
                }
                
            }else{
                mysqli_query($this->db, "INSERT INTO visa_bookings_document_pending_request_logs (request_id,from_email_id,request_document) VALUES ('$booking_id', '{$booking_details['email']}','$tags')");
                $mail_cc = array($booking_details['approver_email'], "vinod@taxivaxi.com", $booking_details['registered_email']);
                $upload_document_link = '<a href="'.BASE_URL.'businessspoc/view-visa-booking/'.$booking_details['id'].'">Portal Weblink for uploading the documents</a>';
                if($sms_sender_id == 'TXIVXI'){
                    $mail_body = visaPendingDocumentsRequest($booking_comments,$booking_details, $pending_docs, $upload_document_link);
                    sendEmail($booking_details['email'], "VISA ".$booking_details['request_type_name']." Request: Document Request | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$ref_no, $mail_body, "TaxiVaxi Corporate<corporate@taxivaxi.com>", $mail_cc);
                }else if($sms_sender_id == 'COTRAV'){
                    $mail_body = ctvisaPendingDocumentsRequest($booking_comments,$booking_details, $pending_docs, $upload_document_link);
                    sendCotravEmail($booking_details['email'], "VISA ".$booking_details['request_type_name']." Request: Document Request | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$ref_no, $mail_body, "Cotrav<bookings@cotrav.co>", $mail_cc);
                }
               
            }
	    	
            $response = array(
                'success' => "1",
                'message' => 'Mail Sent Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }
    private function getTaxiVaxiVisaBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $usage_type = $this->_request['usage_type'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $date_type = $this->_request['date_type'];
        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }

        try {
            $query = "SELECT b.*, g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id
                                WHERE 1";

            if ($date_type == "booking_date") {
                $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
            } 

           
            if ($admin_id != 'all') {
                $query .= " and b.admin_id = '$admin_id'";
            }

            if ($usage_type != 'all') 
            {
                if($usage_type == 'Others')
                    $query.= " and b.usage_type NOT IN ('Visa Services','Travel Insurance')";
                $query .= " and b.usage_type = '$usage_type'";
            }

            $query .= " order by b.id asc";

            //$response = array('success' => "0", 'error' => $query);
            //$this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['reference_no'];
                    $rlt2['Company Name'] = $rlt['corporate_name'];
                    $booking_id = $rlt['id'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Travel Request Code'] = $rlt['tr_no'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Usage Type'] = $rlt['usage_type'];
                    $rlt2['Resident Country'] = $rlt['resident_country'];
                    $rlt2['Visa Country'] = $rlt['visa_country'];
                    $rlt2['Type Of Entry'] = $rlt['type_of_entry'];
                    $rlt2['Duration Of Stay'] = $rlt['duration_of_stay'];
                    $rlt2['Visa/Embassy Charges'] = $rlt['visa_charges'];
                    $rlt2['Service Charges'] = $rlt['service_fees'];
                    $rlt2['GST'] = $rlt['GST'];
                    $rlt2['Vendor Charges'] = $rlt['vendor_charges'];
                    $rlt2['Total'] = $rlt['total_payable'];
                    $rlt2['Purpose of Travel'] = $rlt['purposeoftravel'];
                    $rlt2['SPOC Name'] = $rlt['spoc_name'];
                    $rlt2['No. Of Employees'] = $rlt['no_of_employees'];
                    $rlt2['Employees'] = '';
                    $rlt2['No. Of Family Members'] = $rlt['no_of_fam_members'];
                    $rlt2['Family Memebers'] = '';
                    $rlt2['Created By'] = $rlt['created_by_name'];
                    $rlt2['Status'] = $rlt['status'];
                    $rlt2['Remarks'] = $rlt['remarks'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];

                    $passenger_names = '';
                    $passenger_ids = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people_visa_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . ", ";
                        $passenger_ids .= $rlt3['people_cid'] . ", ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Employees'] = $passenger_names;
                    //$rlt2['Passenger IDs'] = rtrim($passenger_ids, ", ");


                    $fam_member_names = '';
                    $fam_member_ids = '';
                    $sql4 = mysqli_query($this->db, "SELECT vbfm.member_name, vbfm.id from visa_booking_family_details `vbfm` where vbfm.booking_id = '$booking_id'");

                    while ($rlt4 = mysqli_fetch_array($sql4, MYSQLI_ASSOC)) {
                        $fam_member_names .= $rlt4['member_name'] . ", ";
                        $fam_member_ids .= $rlt4['id'] . ", ";
                    }

                    $fam_member_names = rtrim($fam_member_names, ", ");
                    $rlt2['Family Memebers'] = $fam_member_names;

                    array_push($result, $rlt2);
                }
                $result = array('access_token' => $token_id, 'ReportData' => $result);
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


    private function getAllTaxivaxiVisaBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->_request['admin_id'];
        try {
            if ($type == '1') {
                $query = "SELECT b.*,g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id";
            }else{
                $query = "SELECT b.*,g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id
                                WHERE b.status ='$type'";
            }

                
            $sql = mysqli_query($this->db, $query);
            
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $people_query = "SELECT p.people_name AS employee_name, p.people_contact AS employee_contact,
                                            p.people_email AS employee_email, p.people_cid AS employee_cid, pb.id
                                            FROM people AS p
                                            INNER JOIN people_visa_bookings AS pb ON pb.people_id = p.id
                                            WHERE pb.booking_id = '$booking_id'";
                    $sql2 = mysqli_query($this->db, $people_query);
                    $people = array();
                    while ($rlt2 = mysqli_fetch_array($sql2)) {
                        $people[] = $rlt2;
                    }
                    $family_query = "SELECT member_name FROM visa_booking_family_details WHERE booking_id = '$booking_id'";
                    $sql3 = mysqli_query($this->db, $family_query);
                    $family = array();
                    while ($rlt3 = mysqli_fetch_array($sql3)) {
                        $family[] = $rlt3['member_name'];
                    }

                    $rlt['family'] = $family;
                    $rlt['people'] = $people;
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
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

    private function allVisaCountries() {
        $token_id = $this->_request['access_token'];
    
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $query = "SELECT DISTINCT to_country AS country_name from visa_details";
    
        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $index = 1; // Initialize index
                
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = array(
                        'id' => $index++,
                        'country_name' => $rlt['country_name']
                    );
                }
    
                $response = array(
                    'success' => "1",
                    'error' => "",
                    'access_token' => $token_id,
                    'Countries' => $result
                );
    
                $this->response($this->json($response), 200);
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
    
    private function getVendorVisaUploadExtraDocument(){
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $upload_document = $this->_request['upload_document'];
        $vendor_id = $this->_request['vendor_id'];
        
        $query = "UPDATE visa_vendor_details set upload_extra_document = '$upload_document' where id = '$vendor_id'";
        
        if (mysqli_query($this->db, $query)) {
            $result = array('access_token' => $token_id, 'Message' => "Vendor Updated Successfully");
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }else{
            $response = array('success' => "0", 'error' => "Vendor Not Added");
            $this->response($this->json($response), 200);
        }
    }

    private function changeVisaAgent()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $agent_name = $this->_request['agent_name'];

        if ($agent_name) {
            $query = "UPDATE visa_bookings SET case_handled_by = '$agent_name' WHERE id = '$booking_id'";
        }
        
        if (mysqli_query($this->db, $query)) {

                $sql1 = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, 
                u.email, u.user_cid, rt.visa_type `request_type_name`, fs.status `frro_status_string`, 
                sa.email `approver_email` 
                from visa_bookings `b` 
                left join visa_type_details `rt` ON rt.id = b.purpose_of_travel 
                left join visa_status `fs` ON fs.id = b.status 
                left join users `u` on b.user_id = u.id 
                left join subgroups `sg` on b.subgroup_id = sg.id 
                left join subgroup_authenticater `sa` ON sa.id = sg.authenticater_id 
                left join `groups` `g` on b.group_id = g.id 
                where b.id = '$booking_id'");

                
                    $response = array(
                        'success' => "1",
                        'error' => 'Agent Change Successfully'
                    );
                    http_response_code(200);
                    echo json_encode($response);
                
        } else {
            // Error handling if the query fails
            $response = array(
                'success' => "0",
                'error' => 'Error updating status'
            );
            http_response_code(500); // Internal Server Error
            echo json_encode($response);
        }
        
            
            
            
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            
            $this->response($this->json($response), 200);
    }

    private function changeVisaInvoiceStatus()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $invoice_status = $this->_request['invoice_status'];
        $invoice_comments = $this->_request['invoice_comments'];

        if ($invoice_status) {
            $query = "UPDATE visa_bookings SET invoice_status = '$invoice_status',invoice_status_comment='$invoice_comments' WHERE id = '$booking_id'";
        }
        
        if (mysqli_query($this->db, $query)) {
                $response = array(
                        'success' => "1",
                        'error' => 'Status Change Successfully'
                    );
                    http_response_code(200);
                    echo json_encode($response);
                
        } else {
            // Error handling if the query fails
            $response = array(
                'success' => "0",
                'error' => 'Error updating status'
            );
            http_response_code(500); // Internal Server Error
            echo json_encode($response);
        }
        
            
            
            
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            
            $this->response($this->json($response), 200);
    }

    private function changeVisaPaymentStatus()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $payment_status = $this->_request['payment_status'];
        $payment_comments = $this->_request['payment_comments'];

        if ($payment_status) {
            $query = "UPDATE visa_bookings SET payment_status = '$payment_status',payment_status_comment='$payment_comments' WHERE id = '$booking_id'";
        }
        
        if (mysqli_query($this->db, $query)) {
                $response = array(
                        'success' => "1",
                        'error' => 'Status Change Successfully'
                    );
                    http_response_code(200);
                    echo json_encode($response);
                
        } else {
            // Error handling if the query fails
            $response = array(
                'success' => "0",
                'error' => 'Error updating status'
            );
            http_response_code(500); // Internal Server Error
            echo json_encode($response);
        }
        
            
            
            
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            
            $this->response($this->json($response), 200);
    }
    public function addVisaDocumentReceived(){
        $token_id = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];
        $doc_received = $this->_request['doc_received'];
        try{
            $query = mysqli_query($this->db, "UPDATE visa_bookings SET document_received='$doc_received' WHERE id = $booking_id");

               
            $response = array('success' => "1", 'response' => "Document Upload Successfully");
            $this->response($this->json($response), 200);
                

        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function addVisaDocumentReleased(){
        $token_id = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];
        $doc_released = $this->_request['doc_released'];
        try{
            $query = mysqli_query($this->db, "UPDATE visa_bookings SET document_released='$doc_released' WHERE id = $booking_id");

               
            $response = array('success' => "1", 'response' => "Document Upload Successfully");
            $this->response($this->json($response), 200);
                

        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function editVisaBooking(){
        $token_id = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];
        $booking_email = $this->_request['booking_email'];
        $cancelled_email = $this->_request['cancelled_email'];

        // $vendor_invoice_array = $this->_request['vendor_invoices'];

        $new_invoices = json_decode($this->_request['vendor_invoices'], true) ?? [];

        try{
            $query = mysqli_query($this->db, "UPDATE visa_bookings SET booking_email = '$booking_email',cancelled_email='$cancelled_email' WHERE id = $booking_id");

            $query = "SELECT vendor_invoices FROM visa_bookings WHERE id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->bind_param('i', $booking_id);
            $stmt->execute();
            $stmt->bind_result($existing_invoices_json);
            $stmt->fetch();
            $stmt->close();

            $existing_invoices = json_decode($existing_invoices_json, true) ?? [];

            $combined_invoices = array_merge($existing_invoices, $new_invoices);
            $combined_invoices = array_values(array_unique($combined_invoices));

            $combined_invoices_json = json_encode($combined_invoices);
            
            $query1 = "UPDATE visa_bookings SET vendor_invoices = ? WHERE id = ?";
            $stmt = $this->db->prepare($query1);
            $stmt->bind_param('si', $combined_invoices_json, $booking_id);
            $stmt->execute();

            
            $response = array('success' => "1", 'response' => "Document Upload Successfully");
            $this->response($this->json($response), 200);
                

        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function delete_invoice() {
        // Ensure the request method is DELETE
        if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            $data = json_decode(file_get_contents("php://input"), true);
            $invoice_url = $data['invoice_url'] ?? '';
            $booking_id = $data['booking_id'] ?? '';
    
            if (empty($invoice_url) || empty($booking_id)) {
                $error = array('success' => "0", "error" => "Invoice URL or booking ID not provided.");
                $this->response($this->json($error), 400);
                return;
            }
    
            // Fetch current invoices
            $query = "SELECT vendor_invoices FROM visa_bookings WHERE id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->bind_param('i', $booking_id);
            $stmt->execute();
            $stmt->bind_result($vendor_invoices);
            $stmt->fetch();
            $stmt->close();
    
            // Decode the JSON to an array and remove the invoice
            $invoices = json_decode($vendor_invoices, true);
            if (($key = array_search($invoice_url, $invoices)) !== false) {
                unset($invoices[$key]); // Remove the invoice
            }
    
            // Update the database with the new list of invoices
            $new_vendor_invoices = json_encode(array_values($invoices)); // Reindex the array
            $query = "UPDATE visa_bookings SET vendor_invoices = ? WHERE id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->bind_param('si', $new_vendor_invoices, $booking_id);
    
            if ($stmt->execute()) {
                $success = array('success' => "1");
                $this->response($this->json($success), 200);
            } else {
                $error = array('success' => "0", "error" => "Database error: " . $stmt->error);
                $this->response($this->json($error), 500);
            }
    
            $stmt->close();
        } else {
            $error = array('success' => "0", "error" => 'Invalid request method.');
            $this->response($this->json($error), 405);
        }
    }
    
    
    public function getAllApproverBookings()
    {
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user_type'];
        
        if($user == "approver1") {
            $auth_id = $this->checkAuthone($token_id);
        } else {
            $auth_id = $this->checkAuthtwo($token_id);
        }
            
        try {
            $result = array();
            
            if($user == "approver1") {
                $query = "SELECT b.reference_no,b.booking_datetime from flight_bookings `b`
						left join subgroups `sg` on b.subgroup_id = sg.id
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.departure_date >= NOW()
                        AND b.status_spoc = 1 AND b.status_employee = 1 AND b.status_approver IN (0,4) AND b.status_auth_taxivaxi != 2 order by b.booking_datetime desc";
            } else if($user == "approver2") {
                $query = "SELECT b.reference_no,b.booking_datetime from flight_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') AND b.departure_date >= NOW()
                        AND b.status_spoc = 1 AND b.status_employee = 1 AND b.status_approver IN (0,4) AND b.status_auth_taxivaxi != 2 order by b.booking_datetime desc";
            }
            
            
            $sql = mysqli_query($this->db, $query);
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt['type'] = 'Flight';
                $result[] = $rlt;
            }
            
            if($user == "approver1") {
                $query1 = "SELECT b.reference_no,b.booking_date as booking_datetime from bookings `b`
						left join subgroups `sg` on b.subgroup_id = sg.id
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_assign = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_user = 1 AND b.status_employee = 1 AND b.pickup_datetime >= NOW()
						order by b.booking_date desc";
            } else if($user == "approver2") {
                $query1 = "SELECT b.reference_no,b.booking_date from bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_assign = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_user = 1 AND b.status_employee = 1 AND b.pickup_datetime >= NOW()
						order by b.booking_date desc";
            }
            $sql1 = mysqli_query($this->db, $query1);
            while ($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)) {
                $rlt1['type'] = 'Taxi';
                $result[] = $rlt1;
            }
            
            if($user == "approver1") {
                $query2 = "SELECT b.reference_no,b.booking_datetime from bus_bookings `b`
						left join subgroups `sg` on b.subgroup_id = sg.id
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey >= NOW()
						order by b.booking_datetime desc"; 
            } else if($user == "approver2") {
                $query2 = "SELECT b.reference_no,b.booking_datetime from bus_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey >= NOW()
						order by b.booking_datetime desc";
            }
            $sql2 = mysqli_query($this->db, $query2);
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $rlt2['type'] = 'Bus';
                $result[] = $rlt2;
            }
            
            if($user == "approver1") {
                $query3 = "SELECT b.reference_no,b.booking_date as booking_datetime from hotel_bookings `b`
						left join subgroups `sg` on b.subgroup_id = sg.id
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.arrival_datetime >= NOW()
						order by b.booking_date desc";
            } else if($user == "approver2") {
                $query3 = "SELECT b.reference_no,b.booking_date from hotel_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.arrival_datetime >= NOW()
						order by b.booking_date desc";
            }
            $sql3 = mysqli_query($this->db, $query3);
            while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                $rlt3['type'] = 'Hotel';
                $result[] = $rlt3;
            }
            
            if($user == "approver1") {
                $query4 = "SELECT b.reference_no,b.booking_datetime from train_bookings `b`
						left join subgroups `sg` on b.subgroup_id = sg.id
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey >= NOW()
						order by b.booking_datetime desc";
            } else if($user == "approver2") {
                $query4 = "SELECT b.reference_no,b.booking_datetime from train_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey >= NOW()
						order by b.booking_datetime desc";
            }
            $sql4 = mysqli_query($this->db, $query4);
            while ($rlt4 = mysqli_fetch_array($sql4, MYSQLI_ASSOC)) {
                $rlt4['type'] = 'Train';
                $result[] = $rlt4;
            }
            
            usort($result, function ($a, $b) {
                return strtotime($b['booking_datetime']) - strtotime($a['booking_datetime']);
            });
           
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
            );
            $this->response($this->json($success), 200);
        }
        catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
}

// Initiiate Library
$api = new NOTIFICATION;
$api->processApi();
