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

class VISA extends REST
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
            $base_url = "https://";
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
        $invoice_status = isset($this->_request['invoice_status']) && $this->_request['invoice_status'] !== '' ? $this->_request['invoice_status'] : 'Not Generated';

        $document_emps = $this->_request['document_emps'];
        $document_fams = $this->_request['document_fams'];
        $fam_details = $this->_request['fam_details'];
        $additional_documents = isset($this->_request['additional_documents']) ? $this->_request['additional_documents'] : array();

        $doc_emps = $document_emps['doc'];
        $sub_doc_emps = $document_emps['subdoc'];
        $option_emps = $document_emps['option'];

        $doc_fams = $document_fams['doc'];
        $sub_doc_fams = $document_fams['subdoc'];
        $option_fams = $document_fams['option'];
        
        $embassy_charges = $this->_request['embassy_charges'];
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
        
        $vendor_gst = $this->_request['vendor_gst'];
        $total_vendor_charges = $this->_request['total_vendor_charges'];
        $management_charges = $this->_request['management_charges'];
        $management_gst = $this->_request['management_gst'];
        $travel_vouchers = $this->_request['travel_vouchers'];
        $client_courier_charges = $this->_request['client_courier_charges'];
        $net_margin = $this->_request['net_margin'];
        
        $vendor_bill_no = $this->_request['vendor_bill_no'];
        $vendor_bill_date = $this->_request['vendor_bill_date'];
        $vendor_embassy_charges = $this->_request['vendor_embassy_charges'];
        $vendor_appointment_charges = $this->_request['vendor_appointment_charges'];
        $vendor_courier_charges = $this->_request['vendor_courier_charges'];
        $vendor_vfs_bls_charges = $this->_request['vendor_vfs_bls_charges'];
        $vendor_visa_charges = $this->_request['vendor_visa_charges'];
        $vendor_miscellaneous_charges = $this->_request['vendor_miscellaneous_charges'];
        $vendor_service_charges = $this->_request['vendor_service_charges'];
        $vendor_service_tax_charges = $this->_request['vendor_service_tax_charges'];
        $vendoe_travel_insuarance = $this->_request['vendoe_travel_insuarance'];
        $vendor_total_vendor_charges = $this->_request['vendor_total_vendor_charges'];
        $billing_status = $this->_request['billing_status'];
        $net_profit_wtt_gst = $this->_request['net_profit_wtt_gst'];
        $vendor_photo_development_charges = $this->_request['vendor_photo_development_charges'];
        $vfs_bls_charges = $this->_request['vfs_bls_charges'];
       

        $no_of_employees = $this->_request['no_of_employees'];
        $no_of_family = $this->_request['no_of_family'];
        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];



        $case_handled_by = $this->_request['true_agent_name'];
        $case_team = $this->_request['agent_team'];
        $internal_payee_name = $this->_request['internal_payee_name'];
        $case_team_option = $this->_request['vendor_name'];
        $case_team_option_comments = $this->_request['comments'];

        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);
        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);

        $total_people = (int)$no_of_employees + (int)$no_of_family;
        $booking_email = $this->_request['booking_email'];

        $booking_datetime = $this->_request['booking_datetime'];
        
        $vendor_id =0;
        
                $sqlp = mysqli_query($this->db, "select id from visa_vendor_details where vendor_name = '$case_team_option' ");
                if (mysqli_num_rows($sqlp) > 0) {
                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $vendor_id = $rltp['id'];
                }

        $a_id = array();
        $a_id_new = array();
        $a_id_old = array();
        $a_contact = array();
        $a_email = array();
        $a_name = array();
        $a_passport_name = array();
        $a_passport_no = array();
        $a_passport_issue = array();
        $a_passport_expiry_date = array();
        $a_age = array();
        $a_gender = array();
        $a_id_proof_type = array();
        $a_id_proof_no = array();

        $i = 1;
         
        for ($i; $i <= (int)$no_of_employees; $i++) {

            $a_id[]        = $this->_request['employee_id_' . $i];
            $a_id_new[]    = $this->_request['new_employee_id_' . $i];
            $a_id_old[]    = $this->_request['old_employee_id_' . $i];
            $a_contact[]   = $this->_request['employee_contact_' . $i];
            $a_name[]      = $this->_request['employee_name_' . $i];
            $a_email[]     = $this->_request['employee_email_' . $i];
        
            $a_passport_name[] = mysqli_real_escape_string($this->db,
                $this->_request['employee_passport_name_' . $i] ?? ''
            );
        
            $a_passport_no[] = mysqli_real_escape_string($this->db,
                $this->_request['employee_passport_no_' . $i] ?? ''
            );
        
            $a_passport_issue[] = $this->_request['employee_passport_issue_' . $i] ?? '';
        
            $a_passport_expiry_date[] = $this->normalizeRequestDate(
                $this->_request['employee_passport_expiry_date_' . $i] ?? ''
            );
        }
        
        // // ✅ loop ke baad response
        // $success = [
        //     'success' => "1",
        //     'error'   => "",
        //     'response'=> $a_passport_name
        // ];
        
        // $this->response($this->json($success), 200);
            
        $visa_details_id = mysqli_query($this->db, "SELECT *
                        from visa_details
                        WHERE visa_details.to_country_id = '$visa_country' AND
                        visa_details.visa_type_id = '$purpose_of_travel' AND
                        visa_details.entry = '$type_of_entry' AND
                        visa_details.stay_validity = '$duration_of_stay'");
        if (mysqli_num_rows($visa_details_id) > 0){
            $visa_details_ids = mysqli_fetch_array($visa_details_id,MYSQLI_ASSOC);
        }
        $embassy_charge = $total_people * $visa_details_ids['embassy_charges'];
        $service_charge = $total_people * $visa_details_ids['service_charges'];
        $total_payable = $total_people * $visa_details_ids['total'];
        $query = "INSERT into visa_bookings (vendor_id,payment_status,admin_id, group_id, subgroup_id,registered_email,case_handled_by,case_team,case_team_option,case_team_option_comments,
				user_id, resident_country,resident_country_id, visa_country,visa_country_id, purpose_of_travel,type_of_entry,duration_of_stay, no_of_employees,no_of_fam_members,
				assessment_code, remarks, status, booking_datetime, usage_type, created_by, billing_entity, booking_email, tr_no,service_fees,GST,total_payable,internal_payee_name,
				payment_date,visa_charges,vendor_charges,appointment_charges,courier_charges,photo_development_charges,visa_expedite_charges,miscellaneous_charges,tax_and_fee,client_charges,paid_by_taxivaxi,charges_comment,
				vendor_gst,total_vendor_charges,management_charges,management_gst,travel_vouchers,client_courier_charges,net_margin,net_profit_wtt_gst,billing_status,expense_type,vfs_bls_charges,invoice_status)
				VALUES
				('$vendor_id','0','$admin_id', '$group_id', '$subgroup_id','$registered_email','$case_handled_by','$case_team','$case_team_option','$case_team_option_comments','$spoc_id', '$resident_country', '$resident_country', '$visa_country', '$visa_country', '$purpose_of_travel', '$type_of_entry','$duration_of_stay',$no_of_employees,'$no_of_family','$assessment_code', '$remarks',1, '$booking_datetime', '$usage_type','$auth_id', '$billing_entity', '$booking_email', '$tr_no','$service_charge',0,'$total_payable','$internal_payee_name',
				'$payment_datetime','$embassy_charges','$vendor_charges','$appointment_charges','$courier_charges','$photo_development_charges','$visa_expedite_charges','$miscellaneous_charges','$tax_and_fee','$client_charges','$paid_by_taxivaxi','$charges_comment',
				'$vendor_gst','$total_vendor_charges','$management_charges','$management_gst','$travel_vouchers','$client_courier_charges','$net_margin','$net_profit_wtt_gst','$billing_status','$charges_comment','$vfs_bls_charges','$invoice_status')";
        
        
        
        if (!mysqli_query($this->db, $query)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        $reference_no = "TV" . "VISA" . str_pad($booking_id, 8, "0", STR_PAD_LEFT);
        try {
            $query = "UPDATE visa_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
         
            
             $query = "INSERT into visa_bookings_vendor_billing (visa_booking_id,vendor_bill_no, vendor_bill_date, vendor_embassy_charges,vendor_appointment_charges,
             vendor_courier_charges, vendor_vfs_bls_charges, vendor_visa_charges, vendor_miscellaneous_charges,vendor_service_charges,vendor_service_tax_charges,
             vendoe_travel_insuarance,vendor_total_vendor_charges,vendor_photo_development_charges)
				VALUES
				('$booking_id','$vendor_bill_no', '$vendor_bill_date', '$vendor_embassy_charges','$vendor_appointment_charges','$vendor_courier_charges','$vendor_vfs_bls_charges',
				'$vendor_visa_charges','$vendor_miscellaneous_charges','$vendor_service_charges','$vendor_service_tax_charges','$vendoe_travel_insuarance','$vendor_total_vendor_charges',
				'$vendor_photo_development_charges')";
            
            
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
        $employee_people_ids = array();
        for ($i = 0; $i < $no_of_employees; $i++) 
        {
            $eid = $a_id[$i];
            $econtact = mysqli_escape_string($this->db, $a_contact[$i]);
            $ename = mysqli_escape_string($this->db, $a_name[$i]);
            $eemail = mysqli_escape_string($this->db, $a_email[$i]);
            $epassport_name = $a_passport_name[$i];
            $epassport_no = $a_passport_no[$i];
            $epassport_issue = $a_passport_issue[$i];
            $epassport_expiry_date = $a_passport_expiry_date[$i];
            $resolved_name = $epassport_name ? $epassport_name : $ename;
            $passport_issue_sql = $epassport_issue ? "'$epassport_issue'" : "NULL";
            $passport_expiry_sql = $epassport_expiry_date ? "'$epassport_expiry_date'" : "NULL";

            $has_dummy_email = 0;

            if ($a_id_new[$i] != '') {
                $ecid = $a_id_new[$i];
            } elseif ($a_id_old[$i] != '') {
                $ecid = $a_id_old[$i];
            } else {
                $ecid = time() + $i;
            }
            $ecid = mysqli_escape_string($this->db, $ecid);

            if (!$eemail) {
                $eemail = "a" . $ecid . "@taxivaxi.com";
                $has_dummy_email = 1;
            }

            if ($eid) {
                $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', passport_name = '$resolved_name',
                    passport_no = '$epassport_no', passport_place = $passport_issue_sql, passport_expiry_date = $passport_expiry_sql where id = '$eid'";
                mysqli_query($this->db, $q);

                $emp_id = $eid;
            } else {
                $emp_id = 0;
                $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");
                if (mysqli_num_rows($sqlp) > 0) {
                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $emp_id = $rltp['id'];
                    mysqli_query($this->db, "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', passport_name = '$resolved_name',
                        passport_no = '$epassport_no', passport_place = $passport_issue_sql, passport_expiry_date = $passport_expiry_sql where id = '$emp_id'");
                } else {
                    mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email, passport_no, passport_name,passport_place, passport_expiry_date)
                        VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$resolved_name','$econtact','$eemail',$has_dummy_email,'$epassport_no','$resolved_name',$passport_issue_sql,$passport_expiry_sql)");
                    $emp_id = mysqli_insert_id($this->db);
                }
            }

            mysqli_query($this->db, "INSERT into people_visa_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')");
            $employee_people_ids[$i + 1] = $emp_id;
        }

        $inserted_ids = array();
        $employee_id_for_family = isset($employee_people_ids[1]) ? $employee_people_ids[1] : 0;
        // foreach($fam_details as $fam_detail){
        //     $member_name = mysqli_escape_string($this->db, $fam_detail['member_name']);
        //     $member_dob = mysqli_escape_string($this->db, $fam_detail['member_dob']);
        //     $member_passport_no = mysqli_escape_string($this->db, $fam_detail['member_passport_no']);
        //     $member_passport_issue_country = mysqli_escape_string($this->db, $fam_detail['member_passport_issue_country']);
        //     $member_passport_issue_place = mysqli_escape_string($this->db, isset($fam_detail['member_passport_issue_place']) ? $fam_detail['member_passport_issue_place'] : '');
        //     $member_passport_expiry_date = mysqli_escape_string($this->db, $fam_detail['member_passport_expiry_date']);
        //     $member_passport_upload = mysqli_escape_string($this->db, isset($fam_detail['member_passport_upload']) ? $fam_detail['member_passport_upload'] : '');

        //     $fam_documents = "INSERT INTO visa_booking_family_details (booking_id,member_name, member_dob,member_passport_no,member_passport_issue_country,member_passport_issue_place,member_passport_expiry_date,member_passport_upload,employee_id) 
        //     VALUES ('$booking_id','$member_name', '$member_dob','$member_passport_no','$member_passport_issue_country','$member_passport_issue_place','$member_passport_expiry_date','$member_passport_upload',$employee_id_for_family)";
        //     if(mysqli_query($this->db, $fam_documents)) {
        //         $inserted_ids[] = mysqli_insert_id($this->db);
        //     }
        // }

        if(!empty($doc_emps)){
            foreach ($doc_emps as $emp => $doc_emp) {
                $people_id = isset($employee_people_ids[$emp]) ? $employee_people_ids[$emp] : 0;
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
                $people_id = isset($employee_people_ids[$emp]) ? $employee_people_ids[$emp] : 0;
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

        // if(!empty($doc_fams)){
        //     foreach ($doc_fams as $emp => $doc_fam) {
        //         $emp_id = isset($inserted_ids[$emp - 1]) ? $inserted_ids[$emp - 1] : 0;
        //         foreach($doc_fam as $doc_id => $documents){
        //             if($documents){
        //                 $visa_documents = "INSERT INTO visa_booking_documents (booking_id, people_id,document_id,document_upload,is_people,status) 
        //                     VALUES ('$booking_id', '$emp_id','$doc_id','$documents',2,1)";
        //             }else{
        //                 $visa_documents = "INSERT into visa_booking_documents (booking_id, people_id,document_id,document_upload,is_people,status) 
        //                 VALUES ('$booking_id', '$emp_id','$doc_id','',2,0)";
        //             }
        //             mysqli_query($this->db, $visa_documents);
        //         }
        //     }
        // }
        
        // if(!empty($sub_doc_fams)){
        //     foreach ($sub_doc_fams as $emp => $sub_doc_fam) {
        //         $emp_id = isset($inserted_ids[$emp - 1]) ? $inserted_ids[$emp - 1] : 0;
        //         foreach($sub_doc_fam as $option_id => $option_documents){
        //             foreach($option_documents as $doc_id => $sub_document){
        //                 if($sub_document){
        //                     $visa_sub_documents = "INSERT into visa_booking_sub_documents (booking_id, people_id,option_id,sub_document_id,document_upload,is_people,status) 
        //                     VALUES ('$booking_id', '$emp_id','$option_id','$doc_id','$sub_document',2,1)";
        //                 }else{
        //                     $visa_sub_documents = "INSERT into visa_booking_sub_documents (booking_id, people_id,option_id,sub_document_id,document_upload,is_people,status) 
        //                     VALUES ('$booking_id', '$emp_id','$option_id','$doc_id','',2,0)";
        //                 }
        //                 mysqli_query($this->db, $visa_sub_documents);
        //             }
        //         }
        //     }
        // }
        
       
        if (!empty($additional_documents) && is_array($additional_documents)) {

            foreach ($additional_documents as $emp => $employee_documents) {
        
                $people_id = isset($employee_people_ids[$emp]) ? $employee_people_ids[$emp] : 0;
        
                if (!$people_id || empty($employee_documents)) {
                    continue;
                }
        
                foreach ($employee_documents as $additional_document) {
        
                    $document_name = mysqli_escape_string(
                        $this->db,
                        isset($additional_document['document_name']) ? $additional_document['document_name'] : ''
                    );
        
                    $document_url = mysqli_escape_string(
                        $this->db,
                        isset($additional_document['document_url']) ? $additional_document['document_url'] : ''
                    );
        
                    if ($document_name == '') {
                        continue;
                    }
        
                    mysqli_query($this->db, "INSERT INTO visa_required_document (document_name)
                        VALUES ('$document_name')");
        
                    $doc_id = mysqli_insert_id($this->db);
        
                    $status = $document_url ? 1 : 0;
        
                    $visa_documents = "INSERT INTO visa_booking_documents 
                        (booking_id, people_id, document_id, document_upload, is_people, status) 
                        VALUES 
                        ('$booking_id', '$people_id', '$doc_id', '$document_url', 1, '$status')";
        
                    mysqli_query($this->db, $visa_documents);
                }
            }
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
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_visa_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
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
    
    private function normalizeRequestDate($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00') {
            return '';
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return '';
        }

        return date('Y-m-d', $timestamp);
    }


    public function addVendorVisaBooking(){
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        
        //Spoc Id
        $admin_id = intval($this->_request['admin_id']);
        $vendor_name = $this->_request['vendor_name'];
        $vendor_email = $this->_request['vendor_email']; 
        $vendor_phone_no = $this->_request['vendor_phone_no'];
        $vendor_address = $this->_request['vendor_address'];
        $webiste = $this->_request['webiste'];
        
        $bank_beneficiary_name = $this->_request['bank_beneficiary_name'];
        $bank_account_no = $this->_request['bank_account_no'];
        $bank_name = $this->_request['bank_name'];
        $bank_ifsc = $this->_request['bank_ifsc'];
        $bank_upi_id = $this->_request['bank_upi_id'];
        $bank_pan = $this->_request['bank_pan'];
        $bank_gst_tds = $this->_request['bank_gst_tds'];
        $bank_gst_id = $this->_request['bank_gst_id'];
        $bank_gst_entity = $this->_request['bank_gst_entity'];
        $bank_gst_billing_address = $this->_request['bank_gst_billing_address'];
        $bank_email = $this->_request['bank_email'];
        
        
        $contact_name = $this->_request['contact_name'];
        $contact_email = $this->_request['contact_email'];
        $contact_phone_no = $this->_request['contact_phone_no'];
        $contact_whatsapp_no = $this->_request['contact_whatsapp_no'];
        
        $bank_qr_code = $this->_request['bank_qr_code'];
        $bank_pan_copy = $this->_request['bank_pan_copy'];
        $bank_gst_copy = $this->_request['bank_gst_copy'];
        $bank_cancelled_cheque = $this->_request['bank_cancelled_cheque'];
        $vendor_aggrement = $this->_request['vendor_aggrement'];

        $aggrement_status = $this->_request['aggrement_status'];
        
        
        $vendor_visa_charges = array();

        if (!empty($this->_request['vendor_visa_charges'])) {
            $vendor_visa_charges = json_decode($this->_request['vendor_visa_charges'], true);
        }
        
        
        
        $query = "INSERT into visa_vendor_details (company_id,vendor_name,phone_no,email,address, status,aggrement,
        website,banking_status,bank_beneficiary_name,bank_account_no,bank_name,bank_ifsc,bank_upi_id,bank_pan,bank_gst_tds,bank_gst_id,bank_gst_entity,bank_gst_billing_address,
        bank_email,contact_name,contact_email,contact_phone_no,contact_whatsapp_no,bank_qr_code,bank_pan_copy,bank_gst_copy,bank_cancelled_cheque)
				VALUES
				('$admin_id','$vendor_name', '$vendor_phone_no', '$vendor_email','$vendor_address', '$aggrement_status', '$vendor_aggrement',
				'$webiste','1','$bank_beneficiary_name','$bank_account_no','$bank_name','$bank_ifsc','$bank_upi_id','$bank_pan','$bank_gst_tds','$bank_gst_id','$bank_gst_entity','$bank_gst_billing_address',
				'$bank_email','$contact_name','$contact_email','$contact_phone_no','$contact_whatsapp_no','$bank_qr_code','$bank_pan_copy','$bank_gst_copy','$bank_cancelled_cheque')";
         
         
        

        if (mysqli_query($this->db, $query)) {
            
            $new_id = mysqli_insert_id($this->db);
            
            if (!empty($vendor_visa_charges)) {
                foreach ($vendor_visa_charges as $charge) {
                    $country_id = isset($charge['country_id']) ? $charge['country_id'] : '';
                    $country = isset($charge['country']) ? $charge['country'] : '';
                    $charges = isset($charge['charges']) ? $charge['charges'] : '';
                    $remark = isset($charge['remark']) ? $charge['remark'] : '';
                    
                    mysqli_query($this->db,  "INSERT into visa_vendor_country_charges (vendor_id,country_id,service_charges,remark,added_by)
    				VALUES
    				('$new_id','$country', '$charges', '$remark','$auth_id')");
            
                }
            }
            
            
				
				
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
        $completion_date = isset($this->_request['completion_date']) ? $this->_request['completion_date'] : '';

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
                if ($completion_date !== '') {
                    $safe_completion_date = mysqli_real_escape_string($this->db, $completion_date);
                    mysqli_query($this->db, "UPDATE visa_bookings SET completion_date='$safe_completion_date' WHERE id='$booking_id'");
                }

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
        
        $vendor_gst = $this->_request['vendor_gst'];
        $total_vendor_charges = $this->_request['total_vendor_charges'];
        $management_charges = $this->_request['management_charges'];
        $management_gst = $this->_request['management_gst'];
        $travel_vouchers = $this->_request['travel_vouchers'];
        $client_courier_charges = $this->_request['client_courier_charges'];
        $net_margin = $this->_request['net_margin'];
        
        $vendor_bill_no = $this->_request['vendor_bill_no'];
        $vendor_bill_date = $this->_request['vendor_bill_date'];
        $vendor_embassy_charges = $this->_request['vendor_embassy_charges'];
        $vendor_appointment_charges = $this->_request['vendor_appointment_charges'];
        $vendoe_travel_insuarance = $this->_request['vendoe_travel_insuarance'];
        $vendor_photo_development_charges = $this->_request['vendor_photo_development_charges'];
        $vendor_courier_charges = $this->_request['vendor_courier_charges'];
        $vendor_vfs_bls_charges = $this->_request['vendor_vfs_bls_charges'];
        $vendor_visa_charges = $this->_request['vendor_visa_charges'];
        $vendor_miscellaneous_charges = $this->_request['vendor_miscellaneous_charges'];
        $vendor_service_charges = $this->_request['vendor_service_charges'];
        $vendor_service_tax_charges = $this->_request['vendor_service_tax_charges'];
        $vendor_total_vendor_charges = $this->_request['vendor_total_vendor_charges'];
        
        $visa_charges = $this->_request['visa_charges'];
        $vfs_bls_charges = $this->_request['vfs_bls_charges'];
        $billing_status = $this->_request['billing_status'];
        $expense_type = $this->_request['expense_type'];
        $net_profit_wtt_gst = $this->_request['net_profit_wtt_gst'];
        
        
            $old_booking = mysqli_fetch_assoc(
                mysqli_query(
                    $this->db,
                    "SELECT * FROM visa_bookings WHERE id='$booking_id'"
                )
            );
            
            $old_booking_data = mysqli_real_escape_string(
                $this->db,
                json_encode($old_booking)
            );

            // The current billing modal does not contain these legacy fields.
            // Preserve their stored values instead of clearing them on update.
            if (trim((string)$payment_datetime) === '') $payment_datetime = $old_booking['payment_date'];
            if ($tax_and_fee === null || $tax_and_fee === '') $tax_and_fee = $old_booking['tax_and_fee'];
            if ($paid_by_taxivaxi === null || $paid_by_taxivaxi === '') $paid_by_taxivaxi = $old_booking['paid_by_taxivaxi'];
            if ($charges_comment === null || $charges_comment === '') $charges_comment = $old_booking['charges_comment'];
            if ($vendor_gst === null || $vendor_gst === '') $vendor_gst = $old_booking['vendor_gst'];
            if ($billing_status === null || $billing_status === '') $billing_status = $old_booking['billing_status'];
            if ($expense_type === null || $expense_type === '') $expense_type = $old_booking['expense_type'];
        
        
        $query = "UPDATE visa_bookings SET payment_date = '$payment_datetime',visa_charges = '$embassy_charges',
        vendor_charges = '$total_vendor_charges',
        appointment_charges = '$appointment_charges',courier_charges = '$courier_charges',photo_development_charges = '$photo_development_charges',
        visa_expedite_charges = '$visa_expedite_charges',miscellaneous_charges = '$miscellaneous_charges',tax_and_fee = '$tax_and_fee',
        client_charges = '$client_charges',paid_by_taxivaxi = '$paid_by_taxivaxi',charges_comment = '$charges_comment',
        vendor_gst= '$vendor_gst',total_vendor_charges= '$total_vendor_charges',management_charges= '$management_charges',management_gst= '$management_gst',
        travel_vouchers= '$travel_vouchers',client_courier_charges= '$client_courier_charges',net_margin= '$net_margin',vfs_bls_charges='$vfs_bls_charges',
        expense_type= '$expense_type',billing_status= '$billing_status',net_profit_wtt_gst= '$net_profit_wtt_gst'
        WHERE id = '$booking_id'";
        
        
        if (mysqli_query($this->db, $query)) {
            
            $check = mysqli_query(
                $this->db,
                "SELECT id
                 FROM visa_bookings_vendor_billing
                 WHERE visa_booking_id = '$booking_id'"
            );
            
            if(mysqli_num_rows($check) > 0){
                
                $old_vendor = mysqli_fetch_assoc(
                    mysqli_query(
                        $this->db,
                        "SELECT * FROM visa_bookings_vendor_billing
                         WHERE visa_booking_id='$booking_id'"
                    )
                );
                
                $old_vendor_data = mysqli_real_escape_string(
                    $this->db,
                    json_encode($old_vendor)
                );


            
                $query_vendor = "UPDATE visa_bookings_vendor_billing SET
                    vendor_bill_no='$vendor_bill_no',
                    vendor_bill_date='$vendor_bill_date',
                    vendor_embassy_charges='$vendor_embassy_charges',
                    vendor_appointment_charges='$vendor_appointment_charges',
                    vendor_courier_charges='$vendor_courier_charges',
                    vendor_vfs_bls_charges='$vendor_vfs_bls_charges',
                    vendor_visa_charges='$vendor_visa_charges',
                    vendor_miscellaneous_charges='$vendor_miscellaneous_charges',
                    vendor_service_charges='$vendor_service_charges',
                    vendor_service_tax_charges='$vendor_service_tax_charges',
                    vendoe_travel_insuarance='$vendoe_travel_insuarance',
                    vendor_total_vendor_charges='$vendor_total_vendor_charges',
                    vendor_photo_development_charges='$vendor_photo_development_charges'
                WHERE visa_booking_id='$booking_id'";
            
            } else {
            
                $query_vendor = "INSERT INTO visa_bookings_vendor_billing
                (
                    visa_booking_id,
                    vendor_bill_no,
                    vendor_bill_date,
                    vendor_embassy_charges,
                    vendor_appointment_charges,
                    vendor_courier_charges,
                    vendor_vfs_bls_charges,
                    vendor_visa_charges,
                    vendor_miscellaneous_charges,
                    vendor_service_charges,
                    vendor_service_tax_charges,
                    vendoe_travel_insuarance,
                    vendor_total_vendor_charges,
                    vendor_photo_development_charges
                )
                VALUES
                (
                    '$booking_id',
                    '$vendor_bill_no',
                    '$vendor_bill_date',
                    '$vendor_embassy_charges',
                    '$vendor_appointment_charges',
                    '$vendor_courier_charges',
                    '$vendor_vfs_bls_charges',
                    '$vendor_visa_charges',
                    '$vendor_miscellaneous_charges',
                    '$vendor_service_charges',
                    '$vendor_service_tax_charges',
                    '$vendoe_travel_insuarance',
                    '$vendor_total_vendor_charges',
                    '$vendor_photo_development_charges'
                )";
            }
            
            if (!mysqli_query($this->db, $query_vendor)) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Unable to update vendor billing: ' . mysqli_error($this->db)
                )), 200);
            }
            
            
            $new_booking = mysqli_fetch_assoc(
                mysqli_query(
                    $this->db,
                    "SELECT * FROM visa_bookings WHERE id='$booking_id'"
                )
            );
            
            
            $new_booking_data = mysqli_real_escape_string(
                $this->db,
                json_encode($new_booking)
            );
            
                
           
            
            mysqli_query(
                $this->db,
                "INSERT INTO visa_edit_bookings_logs
                (
                    visa_booking_id,
                    old_data,
                    new_data,
                    edited_by,
                    edited_date
                )
                VALUES
                (
                    '$booking_id',
                    '$old_booking_data',
                    '$new_booking_data',
                    '$admin_id',
                    NOW()
                )"
            );
            
            
            $new_vendor = mysqli_fetch_assoc(
                    mysqli_query(
                        $this->db,
                        "SELECT * FROM visa_bookings_vendor_billing
                         WHERE visa_booking_id='$booking_id'"
                    )
                );
                
            $new_vendor_data = mysqli_real_escape_string(
                $this->db,
                json_encode($new_vendor)
            );
            
           
            
            mysqli_query(
                $this->db,
                "INSERT INTO visa_edit_vendor_billing_logs
                (
                    visa_booking_id,
                    old_data,
                    new_data,
                    edited_by,
                    edited_date
                )
                VALUES
                (
                    '$booking_id',
                    '$old_vendor_data',
                    '$new_vendor_data',
                    '$admin_id',
                    NOW()
                )"
            );


            $response = array(
                'success' => "1",
                'error' => 'Payment Updated Successfully'
            );
            $this->response($this->json($response), 200);
        } else {
            // Error handling if the query fails
            $response = array(
                'success' => "0",
                'error' => 'Error updating status'
            );
            $this->response($this->json($response), 200);
        }
    }
    
    public function visaType() {
        $token_id = $this->_request['access_token'];
        $visa_country = $this->_request['visa_country'];

        $query = "SELECT visa_type_details.* FROM visa_details 
        left join visa_type_details on visa_details.visa_type_id = visa_type_details.id
        WHERE visa_details.to_country_id = '$visa_country'";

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
            WHERE visa_details.to_country_id = '$visa_country' 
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
            WHERE visa_details.to_country_id = '$visa_country' 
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
            WHERE visa_details.to_country_id = '$visa_country' 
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
            WHERE visa_details.to_country_id = '$visa_country' 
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
            WHERE visa_details.to_country_id = '$visa_country' 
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
            WHERE visa_details.to_country_id = '$visa_country' 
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
            WHERE visa_details.to_country_id = '$visa_country' 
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
            WHERE visa_details.to_country_id = '$visa_country' 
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
                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                
                    $vendor_id = $rlt['id'];
                
                    $charges_query = "SELECT vc.*, ad.username AS added_by_name
                      FROM visa_vendor_country_charges vc
                      LEFT JOIN taxivaxi_admins ad ON vc.added_by = ad.id
                      WHERE vc.vendor_id = '$vendor_id'
                      ORDER BY vc.id ASC";
                
                    $charges_sql = mysqli_query($this->db, $charges_query);
                
                    $rlt['visa_charges'] = array();
                
                    if ($charges_sql && mysqli_num_rows($charges_sql) > 0) {
                        while ($charge = mysqli_fetch_array($charges_sql, MYSQLI_ASSOC)) {
                            $rlt['visa_charges'][] = $charge;
                        }
                    }
                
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
    
    private function getVisaPaymentLogs()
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
            $query = "SELECT b.*,ta.username
            from visa_payment_request `b`
            left join taxivaxi_admins ta on ta.id = b.raised_by
            where b.booking_id = '$booking_id' ";
            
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
                    

                    $result[] = $rlt;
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
            $query = "SELECT b.*,g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,fct.country_name as from_country_name,tct.country_name as to_country_name,
                u.user_name `spoc_name`, u.email `spoc_email`,u.user_contact `spoc_contact`,tb.username `created_by_name`,vs.status `current_visa_status`,vbvb.visa_booking_id,vbvb.vendor_bill_no, vbvb.vendor_bill_date, vbvb.vendor_embassy_charges,vbvb.vendor_appointment_charges,
             vbvb.vendor_courier_charges, vbvb.vendor_vfs_bls_charges, vbvb.vendor_visa_charges, vbvb.vendor_miscellaneous_charges,vbvb.vendor_service_charges,vbvb.vendor_service_tax_charges,
             vbvb.vendoe_travel_insuarance,vbvb.vendor_total_vendor_charges,vbvb.vendor_photo_development_charges,vvd.bank_beneficiary_name,vvd.bank_account_no,vvd.bank_ifsc,vvd.bank_qr_code,
             vpr.ifsc,vpr.beneficiary_name,vpr.account_no,vpr.qr_code,vpr.id as visa_request_id,vpr.payee_name,vpr.raised_amount,vpr.amount_paid,rb.username `raised_by_name`
            from visa_bookings `b`
            left join users `u` on b.user_id = u.id
            left join `groups` `g` on b.group_id = g.id
            left join admins `a` on g.admin_id = a.id
            left join countries `fct` on fct.id = b.resident_country_id
            left join countries `tct` on tct.id = b.visa_country_id
            left join taxivaxi_admins `tb` ON b.created_by = tb.id
            left join visa_type_details on b.purpose_of_travel = visa_type_details.id
            left join visa_status `vs` on vs.id = b.status
            left join visa_bookings_vendor_billing vbvb on vbvb.visa_booking_id = b.id
            left join visa_payment_request vpr on vpr.booking_id = b.id
            left join taxivaxi_admins `rb` ON vpr.raised_by = rb.id
            left join visa_vendor_details vvd on vvd.id = b.vendor_id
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
            
            if($type != '0'){
                $query = "SELECT b.*,g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,fct.country_name as from_country_name,tct.country_name as to_country_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`,vvd.bank_beneficiary_name,vvd.bank_account_no,vvd.bank_ifsc,vvd.bank_qr_code,vbvb.visa_booking_id,vbvb.vendor_bill_no, vbvb.vendor_bill_date, vbvb.vendor_embassy_charges,vbvb.vendor_appointment_charges,
             vbvb.vendor_courier_charges, vbvb.vendor_vfs_bls_charges, vbvb.vendor_visa_charges, vbvb.vendor_miscellaneous_charges,vbvb.vendor_service_charges,vbvb.vendor_service_tax_charges,
             vbvb.vendoe_travel_insuarance,vbvb.vendor_total_vendor_charges,vbvb.vendor_photo_development_charges
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join countries `fct` on fct.id = b.resident_country_id
                                left join countries `tct` on tct.id = b.visa_country_id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id
                                left join visa_vendor_details vvd on vvd.id = b.vendor_id
                                left join visa_bookings_vendor_billing vbvb on vbvb.visa_booking_id = b.id
                                WHERE b.is_delete=0 and b.status ='$type'";
            }else{
                $query = "SELECT b.*,g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,fct.country_name as from_country_name,tct.country_name as to_country_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`,vvd.bank_beneficiary_name,vvd.bank_account_no,vvd.bank_ifsc,vvd.bank_qr_code,vbvb.visa_booking_id,vbvb.vendor_bill_no, vbvb.vendor_bill_date, vbvb.vendor_embassy_charges,vbvb.vendor_appointment_charges,
             vbvb.vendor_courier_charges, vbvb.vendor_vfs_bls_charges, vbvb.vendor_visa_charges, vbvb.vendor_miscellaneous_charges,vbvb.vendor_service_charges,vbvb.vendor_service_tax_charges,
             vbvb.vendoe_travel_insuarance,vbvb.vendor_total_vendor_charges,vbvb.vendor_photo_development_charges
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join countries `fct` on fct.id = b.resident_country_id
                                left join countries `tct` on tct.id = b.visa_country_id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id
                                left join visa_vendor_details vvd on vvd.id = b.vendor_id
                                left join visa_bookings_vendor_billing vbvb on vbvb.visa_booking_id = b.id
                                WHERE b.is_delete=0 ";
            }

                // if($type != "1" && $type != "3"){
                //     $query .= " AND payment_status NOT IN ('1','2','3','4','5','6')";
                // }
                
            $query .= " group by b.id";
                
            $sql = mysqli_query($this->db, $query);
            // $success = array('success' => "1", "error" => "", "response" => $query);
            //     $this->response($this->json($success), 200);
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
    
     private function getAllPaymentRequestVisaBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->_request['admin_id'];
        try {
            
            if($type){
                $query = "SELECT b.*,g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,fct.country_name as from_country_name,tct.country_name as to_country_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`,vpr.id as payment_request_id,vpr.payee_name as payee_name_vendor,vpr.raised_amount,
                                vpr.payment_for,vpr.bill_summary,vpr.invoice_file,vpr.miscellaneous_file,vpr.request_comments,vpr.raised_by,vbvb.visa_booking_id,vbvb.vendor_bill_no, vbvb.vendor_bill_date, vbvb.vendor_embassy_charges,vbvb.vendor_appointment_charges,
             vbvb.vendor_courier_charges, vbvb.vendor_vfs_bls_charges, vbvb.vendor_visa_charges, vbvb.vendor_miscellaneous_charges,vbvb.vendor_service_charges,vbvb.vendor_service_tax_charges,
             vbvb.vendoe_travel_insuarance,vbvb.vendor_total_vendor_charges,vbvb.vendor_photo_development_charges,vvd.bank_beneficiary_name,vvd.bank_account_no,vvd.bank_ifsc,vvd.bank_qr_code,
             vpr.ifsc,vpr.beneficiary_name,vpr.account_no,vpr.qr_code
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join countries `fct` on fct.id = b.resident_country_id
                                left join countries `tct` on tct.id = b.visa_country_id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id
                                inner join visa_payment_request vpr on vpr.booking_id = b.id
                                left join visa_bookings_vendor_billing vbvb on vbvb.visa_booking_id = b.id
                                left join visa_vendor_details vvd on vvd.id = b.vendor_id
                                WHERE  1 ";
                                
                                // b.status NOT IN ('1','3')
                                
                                if($type == "3"){
                                    $query .= " and payment_status = '$type' and payment_for ='Vendor'";
                                }elseif($type == "6"){
                                    $query .= " and payment_status = '3' and payment_for !='Vendor' ";
                                }else{
                                    $query .= " and payment_status = '$type'";
                                }
            }else{
                $query = "SELECT b.*,g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,fct.country_name as from_country_name,tct.country_name as to_country_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`,vbvb.visa_booking_id,vbvb.vendor_bill_no, vbvb.vendor_bill_date, vbvb.vendor_embassy_charges,vbvb.vendor_appointment_charges,
             vbvb.vendor_courier_charges, vbvb.vendor_vfs_bls_charges, vbvb.vendor_visa_charges, vbvb.vendor_miscellaneous_charges,vbvb.vendor_service_charges,vbvb.vendor_service_tax_charges,
             vbvb.vendoe_travel_insuarance,vbvb.vendor_total_vendor_charges,vbvb.vendor_photo_development_charges,vvd.bank_beneficiary_name,vvd.bank_account_no,vvd.bank_ifsc,vvd.bank_qr_code,
             vpr.ifsc,vpr.beneficiary_name,vpr.account_no,vpr.qr_code
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join countries `fct` on fct.id = b.resident_country_id
                                left join countries `tct` on tct.id = b.visa_country_id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id
                                left join visa_bookings_vendor_billing vbvb on vbvb.visa_booking_id = b.id
                                left join visa_vendor_details vvd on vvd.id = b.vendor_id
                                WHERE b.status = 4  AND payment_status NOT IN ('1','2','3','4','5','6') ";
                                
                                
            }
            
            $query .= " group by b.id";
                
            $sql = mysqli_query($this->db, $query);
            // $success = array('success' => "1", "error" => "", "response" => $query);
            //     $this->response($this->json($success), 200);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
                    $rlt['vendor_charges'] = number_format(
                        $rlt['vendor_embassy_charges']
                        + $rlt['vendor_appointment_charges']
                        + $rlt['vendor_courier_charges']
                        + $rlt['vendor_vfs_bls_charges']
                        + $rlt['vendor_visa_charges']
                        + $rlt['vendor_miscellaneous_charges']
                        + $rlt['vendoe_travel_insuarance']
                        + $rlt['vendor_photo_development_charges'],
                        2,
                        '.',
                        ''
                    );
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
        $query = "SELECT DISTINCT to_country AS country_name,to_country_id  from visa_details";
     
        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $index = 1; // Initialize index
                
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = array(
                        'id' => $index++,
                        'to_country_id'=>$rlt['to_country_id'],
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
        $payment_request_id = $this->_request['payment_request_id'];
        $payment_status = $this->_request['payment_status'];
        $payment_comments = $this->_request['payment_comments'];

        if ($payment_status) {
            $query = "UPDATE visa_bookings SET payment_status = '$payment_status',payment_status_comment='$payment_comments' WHERE id = '$booking_id'";
        }
        
        if (mysqli_query($this->db, $query)) {
           mysqli_query($this->db, "UPDATE visa_payment_request SET status = '$payment_status' WHERE id = '$payment_request_id'");
           
           mysqli_query($this->db, "INSERT into visa_payment_request_log (booking_id, added_by,payment_status,payment_request_id,comment)
				VALUES
				('$booking_id', '$admin_id','$payment_status','$payment_request_id','$payment_comments')");
				
				if($payment_status == '4'){
				    
				    $sqlp = mysqli_query($this->db, "select * from visa_bookings where id = '$booking_id' ");
            
                    $booking_details = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $ref_no = $booking_details['reference_no'];
                    
                    $mail_body = ctVisaRejectedPayment($ref_no, $payment_comments);
                    
                    
                    
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",'pratiksha.choudhary@cotrav.co', "$ref_no | Visa Payment Request - Rejected", $mail_body,"Cotrav",'bookings@cotrav.co',"","","");
                    // sendCotravEmail($oe['people_email'], "$ref_no | Visa Payment Request - Rejected", $mail_body);
                    
                    
				    // var_dump($mail_body);die;
				    $response = array(
                        'success' => "1",
                        'error' => "Rejected Successfully"
                    );
                     $this->response($this->json($response), 200);
				}
            
                $response = array(
                        'success' => "1",
                        'error' => "Added Successfully"
                    );
                     $this->response($this->json($response), 200);
                
        } else {
            // Error handling if the query fails
            $response = array(
                'success' => "0",
                'error' => 'Error updating status'
            );
            http_response_code(500); // Internal Server Error
            $this->response($this->json($response), 200);
        }
        
       
    }
    
    private function raisedVisaPaymentRequest()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $payee_name = $this->_request['payee_name'];
        $payment_for = $this->_request['payment_for'];
        $total_payable = $this->_request['total_payable'];
        $bill_summary = $this->_request['bill_summary'];
        $invoice_file = $this->_request['invoice_file'];
        $miscellaneous_file = $this->_request['miscellaneous_file'];
        $request_comments = $this->_request['request_comments'];
        
        $payment_type = $this->_request['payment_type'];
        $payee_type = $this->_request['payee_type'];
        $client_payment = $this->_request['client_payment'];
        
        $ifsc = $this->_request['ifsc'];
        $account_no = $this->_request['account_no'];
        $beneficiary_name = $this->_request['beneficiary_name'];
        $qr_code = $this->_request['qr_code'];

        
        $query = "UPDATE visa_bookings SET payment_status = '1',payment_status_comment='$request_comments' WHERE id = '$booking_id'";
        
        
            
        
        
        if (mysqli_query($this->db, $query)) {
            
            $vendor_name = $payee_name;
            $vendor_id =0;
            
                $sqlp = mysqli_query($this->db, "select id from visa_vendor_details where vendor_name = '$payee_name' ");
                if (mysqli_num_rows($sqlp) > 0) {
                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $vendor_id = $rltp['id'];
                }
        
            if($payment_for == 'Vendor'){
                mysqli_query($this->db, "UPDATE visa_bookings SET vendor_id ='$vendor_id' ,case_team='$payee_name' WHERE id = '$booking_id'");
                
                
            }
            
            $query = "INSERT into visa_payment_request (booking_id, payee_name,raised_amount, payment_for,
				bill_summary, invoice_file, miscellaneous_file, request_comments,raised_by,payment_type,payee_type,client_payment,
				ifsc,account_no,beneficiary_name,qr_code)
				VALUES
				('$booking_id', '$vendor_name','$total_payable', '$payment_for','$bill_summary', '$invoice_file', '$miscellaneous_file', '$request_comments', $admin_id,
				'$payment_type','$payee_type','$client_payment','$ifsc','$account_no','$beneficiary_name','$qr_code')";
         

            if (mysqli_query($this->db, $query)) {
                $new_id = mysqli_insert_id($this->db);
                
                if($payment_for == 'Vendor'){
                    mysqli_query($this->db, "UPDATE visa_payment_request SET vendor_id='$vendor_id' WHERE id = '$new_id'");
                }
                
                
                
                
                mysqli_query($this->db, "INSERT into visa_payment_request_log (booking_id, added_by,payment_status,payment_request_id)
				VALUES
				('$booking_id', '$admin_id','$payment_status','$new_id')");
            
                $response = array(
                        'success' => "1",
                        'error' => 'Visa Payment Request Raised Successfully'
                    );
                $this->response($this->json($response), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
                
        } else {
            // Error handling if the query fails
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
        
       
    }
    
    private function PayVisaPaymentRequest()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $payment_request_id = $this->_request['payment_request_id'];
        $amount = $this->_request['amount'];
        $voucher = $this->_request['voucher'];
        $date = $this->_request['date'];
        $comment = $this->_request['comment'];
        
        $formattedDate = $date . ' 00:00:00';
        
        $query = "UPDATE visa_bookings SET payment_status = '5',payment_status_comment='$comment' WHERE id = '$booking_id'";
        
        
        if (mysqli_query($this->db, $query)) {
            
             mysqli_query($this->db, "UPDATE visa_payment_request SET amount_paid='$amount',payment_voucher='$voucher',payment_date='$formattedDate',payment_comment='$comment',
             status = '5' WHERE id = '$payment_request_id'");
         

            if (mysqli_query($this->db, $query)) {
                
                mysqli_query($this->db, "INSERT into visa_payment_request_log (booking_id, added_by,payment_status,payment_request_id)
				VALUES
				('$booking_id', '$admin_id','$payment_status','$payment_request_id')");
            
                $response = array(
                        'success' => "1",
                        'error' => 'Visa Payment Paid Successfully'
                    );
                $this->response($this->json($response), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
                
        } else {
            // Error handling if the query fails
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
        
       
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
    
    public function ocrApi()
    {
//         print_r($_FILES['file']['error'] ?? 'no file');
//         print_r($_POST);
//       echo "<pre>";
// print_r($_FILES);
// print_r($_SERVER['CONTENT_LENGTH']);
// exit;
//          var_dump($_FILES);
//             die;
        $file = $_FILES['file']['tmp_name'];
        
       
    
        if(!$file || !file_exists($file)){
            $this->response($this->json([
                "success" => "0",
                "error" => "File not received properly"
            ]), 200);
            return;
        }
    
        $url = "https://api.ocr.space/parse/image";
    
        $ch = curl_init();
    
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
    
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            "apikey" => "K86050841388957",
            "file" => curl_file_create($file),
            "language" => "eng"
        ]);
    
        $response = curl_exec($ch);
    
        if(curl_errno($ch)){
            $this->response($this->json([
                "success" => "0",
                "error" => curl_error($ch)
            ]), 200);
            return;
        }
    
        curl_close($ch);
    
        $result = json_decode($response, true);
    
        if (!isset($result['ParsedResults'][0]['ParsedText'])) {
            $this->response($this->json([
                "success" => "0",
                "result" => $result
            ]), 200);
            return;
        }
    
        $this->response($this->json([
            "success" => "1",
            "result" => $result['ParsedResults'][0]['ParsedText']
        ]), 200);
    }
    
    private function getAge($birthDate)
    {
        $currentDate = date("d-m-Y");
        $age = date_diff(date_create($birthDate), date_create($currentDate));
        return $age->format("%y"); 
    }
    
    private function addNewEmployee() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        
        

        $company_id = $this->_request['company_id'];
        $subgroup_id = $this->_request['subgroup_id'];
        $group_id = $this->_request['group_id'];
        $spoc_id = $this->_request['spoc_id'];

        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        if(empty($people_cid)){
            $people_cid = time();
        }
        if(empty($people_email)){
            $people_email = time() . '@cotrav.co';
        }
        $people_contact = $this->_request['people_contact'];
        
        $gender = $this->_request['gender'];
        $date_of_birth = $this->_request['date_of_birth'];
        
        $age = $this->getAge($date_of_birth);

        $id_proof_type = $this->_request['id_proof_type'];
        $id_proof_no = $this->_request['id_proof_no'];
        $is_active = 1;
        
       
        $designation = $this->_request['designation'];
        $department = $this->_request['department'];
        $is_cxo = $this->_request['is_cxo'];
        $home_city = $this->_request['home_city'];
        $home_address = $this->_request['home_address'];
        $assistant_id = $this->_request['assistant_id'];
        
        $passport_name = $this->_request['passport_name'];
        $passport_no = $this->_request['passport_no'];
        $passport_issue = $this->_request['passport_issue'];
        $passport_expiry_date = $this->_request['passport_expiry_date'];
        
        
            if (empty($assistant_id))
                $assistant_id = 0;
        try {
            $passport_file = '';
            $image_url ='';

            if (isset($_FILES['passport_file']) && $_FILES['passport_file']['error'] == 0) {
            
                $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/images/employee_doc/passports/';
            
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
            
                $original_name = $_FILES['passport_file']['name'];
                $tmp_name = $_FILES['passport_file']['tmp_name'];
            
                $ext = pathinfo($original_name, PATHINFO_EXTENSION);
                $new_file_name = 'passport_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            
                $target_path = $upload_dir . $new_file_name;
            
                if (move_uploaded_file($tmp_name, $target_path)) {
                    $passport_file = 'images/employee_doc/passports/' . $new_file_name;
                    $image_url = $this->get_image_url() . 'employee_doc/passports/' . $new_file_name;
                }
            }
            
            
            $sqlp = mysqli_query($this->db, "select id from people where people_email = '$people_email' OR (people_cid = '$people_cid' AND admin_id = '$company_id')");
            if (mysqli_num_rows($sqlp) > 0) {
                $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                $success = array('success' => "1", "error" => "", "alreadyexist" => "Employee with same ID or Email already exist");
                $this->response($this->json($success), 200);
            }else{
               
                $query = "INSERT into people (admin_id,subgroup_id,group_id,user_id,people_cid,
                        people_name,people_email,people_contact,age,gender,id_proof_type,id_proof_no,
                        is_active,is_cxo,assistant_id,designation, department, home_city,home_address,
                        date_of_birth,passport_name,passport_no,passport_place,passport_expiry_date,passport_doc) 
                        VALUES ('$company_id','$subgroup_id','$group_id',
                        '$spoc_id', '$people_cid','$people_name','$people_email',
                        '$people_contact','$age','$gender','$id_proof_type','$id_proof_no','$is_active',
                        '$is_cxo','$assistant_id','$designation', '$department', '$home_city','$home_address',
                        '$date_of_birth','$passport_name','$passport_no','$passport_issue','$passport_expiry_date','$image_url')";
                
                mysqli_query($this->db, $query);
                $new_id = mysqli_insert_id($this->db);
                
                if ($new_id) {
                    $result=[];
                    $result['employee_id'] = $new_id;
                    $result['name'] = $people_name;
                    $result['number'] = $people_contact;
                    $response = array('status' => 'success', 'message' => "Employee Added Successfully." ,'result' =>$result);
                    $this->response($this->json($response), 200);
                } else {
                    $response = array('success' => $query, 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage() . " " . $e->getLine());
            $this->response($this->json($response), 200);
        }
    }
    
    private function editNewEmployee() {

        if ($this->get_request_method() != "POST") {
            $this->response($this->json(['success' => "0", 'error' => "Method Not Acceptable"]), 406);
        }
    
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
    
        $emp_id = $this->_request['people_id'];
    
        try {
            
            
            // get old data
            $sql = mysqli_query($this->db, "SELECT * FROM people WHERE id='$emp_id'");
            if (mysqli_num_rows($sql) == 0) {
                $this->response($this->json(['success'=>"0",'error'=>"Employee not found"]),200);
                return;
            }
    
            $old = mysqli_fetch_assoc($sql);
            
            $image_url = $old['passport_doc'];
    
            $update_fields = [];
    
            // ✅ text fields (update only if not empty)
            if (!empty($this->_request['passport_name'])) {
                $update_fields[] = "passport_name = '".$this->_request['passport_name']."'";
            }
    
            if (!empty($this->_request['passport_no'])) {
                $update_fields[] = "passport_no = '".$this->_request['passport_no']."'";
            }
    
            if (!empty($this->_request['passport_issue'])) {
                $update_fields[] = "passport_place = '".$this->_request['passport_issue']."'";
            }
    
            if (!empty($this->_request['passport_expiry_date'])) {
                $update_fields[] = "passport_expiry_date = '".$this->_request['passport_expiry_date']."'";
            }
    
            // ✅ FILE upload (optional)
            if (isset($_FILES['passport_file']) && $_FILES['passport_file']['error'] == 0) {
    
                $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/images/employee_doc/passports/';
    
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
    
                $ext = strtolower(pathinfo($_FILES['passport_file']['name'], PATHINFO_EXTENSION));
                $new_file = 'passport_' . time() . '_' . rand(1000,9999) . '.' . $ext;
    
                $target = $upload_dir . $new_file;
    
                if (move_uploaded_file($_FILES['passport_file']['tmp_name'], $target)) {
    
                    $image_url = $this->get_image_url() . 'employee_doc/passports/' . $new_file;
    
                    $update_fields[] = "passport_doc = '".$image_url."'";
                }
            }
            
            // ❗ If nothing to update
            if (empty($update_fields)) {
                $this->response($this->json([
                    'success' => "1",
                    'message' => "No changes provided"
                ]), 200);
                return;
            }
    
            // 🔥 FINAL UPDATE
            $query = "UPDATE people SET ".implode(", ", $update_fields)." WHERE id='$emp_id'";
    
            if (mysqli_query($this->db, $query)) {
    
               $final_passport_name = !empty($this->_request['passport_name']) ? $this->_request['passport_name'] : $old['passport_name'];
                $final_passport_no = !empty($this->_request['passport_no']) ? $this->_request['passport_no'] : $old['passport_no'];
                $final_passport_issue = !empty($this->_request['passport_issue']) ? $this->_request['passport_issue'] : $old['passport_place'];
                $final_passport_expiry = !empty($this->_request['passport_expiry_date']) ? $this->_request['passport_expiry_date'] : $old['passport_expiry_date'];
                $final_passport_doc = !empty($image_url) ? $image_url : $old['passport_doc'];
                
                $this->response($this->json([
                    'success' => "1",
                    'message' => "Passport Updated Successfully",
                    'passport_name' => $final_passport_name,
                    'passport_no' => $final_passport_no,
                    'passport_issue' => $final_passport_issue,
                    'passport_expiry_date' => $final_passport_expiry,
                    'passport_doc' => $final_passport_doc
                ]), 200);
            } else {
                $this->response($this->json([
                    'success' => "0",
                    'error' => mysqli_error($this->db)
                ]), 200);
            }
    
        } catch (Exception $e) {
            $this->response($this->json([
                'success'=>"0",
                'error'=>$e->getMessage()
            ]),200);
        }
    }
    
    private function updateVisaPaymentRejectedFile()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $payment_request_id = $this->_request['payment_request_id'];
        $booking_id = $this->_request['booking_id'];
        $file_type = $this->_request['file_type'];
        
        $update_file = $this->_request['update_file'];

        
        
        
        
            
            if($file_type == "bill_summary"){
                $query = "UPDATE visa_payment_request SET bill_summary='$update_file' WHERE id = '$payment_request_id'";
            }elseif($file_type == "invoice_file"){
                $query = "UPDATE visa_payment_request SET invoice_file='$update_file' WHERE id = '$payment_request_id'";
            }else{
                $query = "UPDATE visa_payment_request SET miscellaneous_file='$update_file' WHERE id = '$payment_request_id'";
            }
         

            if (mysqli_query($this->db, $query)) {
                
                $response = array(
                        'success' => "1",
                        'error' => 'Visa Payment Updated Successfully'
                    );
                $this->response($this->json($response), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
                
        
        
       
    }
    
    private function changeVendorBankingStatus()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
        $vendor_id = isset($this->_request['vendor_id']) ? intval($this->_request['vendor_id']) : 0;
        $banking_status = isset($this->_request['banking_status']) ? intval($this->_request['banking_status']) : 0;
    
        if (!$auth_id || $vendor_id <= 0) {
            $response = array('success' => "0", 'error' => 'Invalid request');
            $this->response($this->json($response), 200);
            return;
        }
    
        $query = "UPDATE visa_vendor_details 
                  SET banking_status = '$banking_status'
                  WHERE id = '$vendor_id'";
    
        if (mysqli_query($this->db, $query)) {
            $response = array('success' => "1", 'error' => '', 'message' => 'Banking status updated successfully');
            $this->response($this->json($response), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllEmployees()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        
        $admin_id = isset($this->_request['company_id']) && !empty($this->_request['company_id'])
        ? $this->_request['company_id']
        : 1;
        $country_id = isset($this->_request['country_id']) ? (int)$this->_request['country_id'] : 0;
        $people_id = isset($this->_request['people_id']) ? (int)$this->_request['people_id'] : 0;
        $booking_id = isset($this->_request['booking_id']) ? trim($this->_request['booking_id']) : '';
        
        try {

            $query = "SELECT DISTINCT p.*,a.corporate_name from people `p`
                    left join admins `a` on p.admin_id = a.id
                    left join people_visa_bookings `pvb` on pvb.people_id = p.id
                    left join visa_bookings `vb` on vb.id = pvb.booking_id
                    WHERE p.is_active =1 and p.is_deleted = 0 and p.admin_id = '$admin_id'";
            if ($country_id > 0) $query .= " AND vb.visa_country_id = '$country_id'";
            if ($people_id > 0) $query .= " AND p.id = '$people_id'";
            if ($booking_id !== '') {
                $booking_id_safe = mysqli_real_escape_string($this->db, $booking_id);
                $query .= " AND (vb.id = '$booking_id_safe' OR vb.reference_no = '$booking_id_safe')";
            }
            $query .= " ORDER BY p.id";

                
            $sql = mysqli_query($this->db, $query);
            
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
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
    
    private function getVisaEmployeeDetail()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        
        $admin_id = isset($this->_request['company_id']) && !empty($this->_request['company_id'])
        ? $this->_request['company_id']
        : 1;
        
        $employee_id = $this->_request['employee_id'];
        
        try {

            $query = "SELECT p.*,a.corporate_name from people `p`
                    left join admins `a` on p.admin_id = a.id
                    WHERE p.is_active =1 and p.is_deleted = 0 and p.id = '$employee_id' ORDER BY p.id ";

                
            $sql = mysqli_query($this->db, $query);
            
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }
                
                $dquery = "
                    SELECT 
                    
                        p.id as people_id,
                        p.people_name,
                        p.people_email,
                        p.people_contact,
                        p.people_cid,
                        p.passport_no,
                        p.passport_name,
                        p.passport_place,
                        p.passport_issue_date,
                        p.passport_expiry_date,
                        p.passport_doc,
                        p.visa_number,
                        p.visa_expiry_date,
                        p.visa_copy,
                    
                        vb.id as visa_booking_id,
                        vb.reference_no,
                        vb.created as booking_created_date,
                        vb.visa_country,
                    
                        vbd.id as visa_document_row_id,
                        vbd.document_id,
                        vbd.document_upload,
                        vbd.status as document_status,
                        vbd.is_people,
                    
                        vrd.document_name
                    
                    FROM people p
                    
                    LEFT JOIN visa_booking_documents vbd 
                        ON vbd.people_id = p.id
                    
                    LEFT JOIN visa_bookings vb 
                        ON vb.id = vbd.booking_id
                    
                    LEFT JOIN visa_required_document vrd
                        ON vrd.id = vbd.document_id
                    
                    WHERE 
                        p.is_active = 1
                        AND p.is_deleted = 0
                        AND p.id = '$employee_id'
                    
                    ORDER BY vb.id DESC, vbd.id ASC
                    ";
                    
                
                    $dsql = mysqli_query($this->db, $dquery);
                    
                    $employee = array();
                    $visa_bookings = array();
                    
                    while($drlt = mysqli_fetch_array($dsql, MYSQLI_ASSOC)){
                    
                        // employee data once
                        if(empty($employee)){
                    
                            $employee = array(
                                'people_id' => $drlt['people_id'],
                                'people_name' => $drlt['people_name'],
                                'people_email' => $drlt['people_email'],
                                'people_contact' => $drlt['people_contact'],
                                'people_cid' => $drlt['people_cid'],
                                'passport_no' => $drlt['passport_no'],
                                'passport_name' => $drlt['passport_name'],
                                'passport_issue_date' => $drlt['passport_issue_date'],
                                'passport_place' => $drlt['passport_place'],
                                'passport_expiry_date' => $drlt['passport_expiry_date'],
                                'passport_doc' => $drlt['passport_doc'],
                                'visa_number' => $drlt['visa_number'],
                                'visa_expiry_date' => $drlt['visa_expiry_date'],
                                'visa_copy' => $drlt['visa_copy']
                            );
                        }
                    
                        $booking_id = $drlt['visa_booking_id'];
                    
                        // booking create
                        if(!isset($visa_bookings[$booking_id])){
                    
                            $visa_bookings[$booking_id] = array(
                                'visa_booking_id' => $drlt['visa_booking_id'],
                                'booking_reference_no' => $drlt['booking_reference_no'],
                                'booking_created_date' => $drlt['booking_created_date'],
                                'documents' => array()
                            );
                        }
                    
                        // documents
                        if(!empty($drlt['visa_document_row_id'])){
                    
                            $visa_bookings[$booking_id]['documents'][] = array(
                                'visa_document_row_id' => $drlt['visa_document_row_id'],
                                'document_id' => $drlt['document_id'],
                                'document_name' => $drlt['document_name'],
                                'document_upload' => $drlt['document_upload'],
                                'document_status' => $drlt['document_status'],
                                'is_people' => $drlt['is_people']
                            );
                        }
                    }
                    
                    $visa_bookings = array_values($visa_bookings);
                    
                    $success = array(
                        'success' => "1",
                        'error' => "",
                        'respoinse' =>$result,
                        'employee' => $employee,
                        'visa_bookings' => $visa_bookings
                    );
                    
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
    
    private function editVisaEmployeeDocumentBooking()
    {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
    
        $people_id = intval($this->_request['people_id']);
    
        if ($people_id <= 0) {
            $response = array(
                'success' => "0",
                'error' => "Invalid employee id"
            );
            $this->response($this->json($response), 200);
            return;
        }
    
        $passport_no = mysqli_real_escape_string($this->db, $this->_request['passport_no']);
        $passport_name = mysqli_real_escape_string($this->db, $this->_request['passport_name']);
        $passport_place = mysqli_real_escape_string($this->db, $this->_request['passport_place']);
        $passport_issue_date = mysqli_real_escape_string($this->db, $this->_request['passport_issue_date']);
        $passport_expiry_date = mysqli_real_escape_string($this->db, $this->_request['passport_expiry_date']);
    
        $visa_number = mysqli_real_escape_string($this->db, $this->_request['visa_number']);
        $visa_expiry_date = mysqli_real_escape_string($this->db, $this->_request['visa_expiry_date']);
    
        $passport_doc = mysqli_real_escape_string($this->db, $this->_request['passport_doc']);
        $visa_copy = mysqli_real_escape_string($this->db, $this->_request['visa_copy']);
    
        $updatePeople = "
            UPDATE people SET
                passport_no = '$passport_no',
                passport_name = '$passport_name',
                passport_place = '$passport_place',
                passport_issue_date = '$passport_issue_date',
                passport_expiry_date = '$passport_expiry_date',
                passport_doc = '$passport_doc',
                visa_number = '$visa_number',
                visa_expiry_date = '$visa_expiry_date',
                visa_copy = '$visa_copy',
                modified = NOW()
            WHERE id = '$people_id'
        ";
    
        $peopleUpdated = mysqli_query($this->db, $updatePeople);
    
        if (!$peopleUpdated) {
            $response = array(
                'success' => "0",
                'error' => "Employee passport/visa details not updated"
            );
            $this->response($this->json($response), 200);
            return;
        }
    
        if (!empty($this->_request['document_uploads'])) {
    
            $document_uploads = json_decode($this->_request['document_uploads'], true);
    
            if (!empty($document_uploads) && is_array($document_uploads)) {
    
                foreach ($document_uploads as $doc_row_id => $document_upload) {
    
                    $doc_row_id = intval($doc_row_id);
    
                    if ($doc_row_id <= 0 || empty($document_upload)) {
                        continue;
                    }
    
                    $document_upload = mysqli_real_escape_string($this->db, $document_upload);
    
                    mysqli_query($this->db, "
                        UPDATE visa_booking_documents
                        SET document_upload = '$document_upload',
                            status = '1'
                        WHERE id = '$doc_row_id'
                        AND people_id = '$people_id'
                    ");
                }
            }
        }
    
        $response = array(
            'success' => "1",
            'error' => "",
            'message' => "Employee visa/passport documents updated successfully"
        );
    
        $this->response($this->json($response), 200);
    }
    
    public function sendAsyncEmail($function_name,$to_email,$subject,$mail_body,$short_name,$from_email_id,$cc,$bcc,$file_path){
         $cmd = "php /home/taxivaxi/public_html/demo/public_html/api/background_email.php "
                                    . escapeshellarg($function_name) . " "
                                    . escapeshellarg($to_email) . " "
                                    . escapeshellarg($subject) . " "
                                    . escapeshellarg(base64_encode($mail_body)) . " "
                                    . escapeshellarg($short_name) . " "
                                    . escapeshellarg(base64_encode($from_email_id)) . " "
                                    . escapeshellarg($cc) . " "
                                    . escapeshellarg($bcc) . " "
                                    . escapeshellarg($file_path);
                                
        // shell_exec($cmd . " > /dev/null 2>/dev/null &");
    }
    
    private function getAllVendorPriceVisaBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->_request['admin_id'];
        try {

            $query = "SELECT 
                b.vendor_name,
                a.corporate_name,
                c.country_name,c.currency,vvcc.*,ta.username as added_by_name,vt.visa_type as visa_type_name
            FROM visa_vendor_country_charges AS vvcc
            LEFT JOIN visa_vendor_details AS b  ON vvcc.vendor_id = b.id
            LEFT JOIN countries AS c ON c.id = vvcc.country_id
            LEFT JOIN admins AS a ON b.company_id = a.id
            LEFT JOIN taxivaxi_admins ta  ON ta.id = vvcc.added_by
            left join visa_type_details vt on vt.id = vvcc.visa_type
            GROUP BY vvcc.id
            ORDER BY vvcc.id;";

                
            $sql = mysqli_query($this->db, $query);
            
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                
                    $vendor_id = $rlt['id'];
                
                    $charges_query = "SELECT vc.*, ad.username AS added_by_name
                      FROM visa_vendor_country_charges vc
                      LEFT JOIN taxivaxi_admins ad ON vc.added_by = ad.id
                      WHERE vc.vendor_id = '$vendor_id'
                      ORDER BY vc.id ASC";
                
                    $charges_sql = mysqli_query($this->db, $charges_query);
                
                    $rlt['visa_charges'] = array();
                
                    if ($charges_sql && mysqli_num_rows($charges_sql) > 0) {
                        while ($charge = mysqli_fetch_array($charges_sql, MYSQLI_ASSOC)) {
                            $rlt['visa_charges'][] = $charge;
                        }
                    }
                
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
    
    public function addVendorPrice()
    {
        $token_id = $this->_request['access_token'];
    
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
        if (empty($token_id)) {
            $success = array('success' => "0", "error" => "Access token is required");
            $this->response($this->json($success), 200);
        }
    
        $vendor_id = isset($this->_request['vendor_id'])
            ? trim($this->_request['vendor_id'])
            : '';
    
        $visa_country = isset($this->_request['visa_country'])
            ? trim($this->_request['visa_country'])
            : '';
    
        $visa_type = isset($this->_request['visa_type'])
            ? trim($this->_request['visa_type'])
            : '';
    
        $entry_type = isset($this->_request['entry_type'])
            ? trim($this->_request['entry_type'])
            : '';
    
        $vendor_status = isset($this->_request['vendor_status'])
            ? trim($this->_request['vendor_status'])
            : '';
    
        $nationality = isset($this->_request['nationality'])
            ? trim($this->_request['nationality'])
            : '';
    
        $application_processing_centre =
            isset($this->_request['application_processing_centre'])
            ? trim($this->_request['application_processing_centre'])
            : '';
    
        $submission_channel =
            isset($this->_request['submission_channel'])
            ? trim($this->_request['submission_channel'])
            : '';
    
        $processing_type =
            isset($this->_request['processing_type'])
            ? trim($this->_request['processing_type'])
            : '';
    
        $currency =
            isset($this->_request['currency'])
            ? trim($this->_request['currency'])
            : '';
    
        $service_charges =
            isset($this->_request['service_charges'])
            ? trim($this->_request['service_charges'])
            : '';
    
        $embassy_visa_fee =
            isset($this->_request['embassy_visa_fee'])
            ? trim($this->_request['embassy_visa_fee'])
            : '';
    
        $appointment_charges =
            isset($this->_request['appointment_charges'])
            ? trim($this->_request['appointment_charges'])
            : '';
    
        $express_charge =
            isset($this->_request['express_charge'])
            ? trim($this->_request['express_charge'])
            : '';
    
        $vendor_courier_charge =
            isset($this->_request['vendor_courier_charge'])
            ? trim($this->_request['vendor_courier_charge'])
            : '';
    
        $gst_applicable =
            isset($this->_request['gst_applicable'])
            ? trim($this->_request['gst_applicable'])
            : '';
    
        $gst_percentage =
            isset($this->_request['gst_percentage'])
            ? trim($this->_request['gst_percentage'])
            : '';
    
        $supporting_documents_required =
            isset($this->_request['supporting_documents_required'])
            ? trim($this->_request['supporting_documents_required'])
            : '';
    
        $invoice_required =
            isset($this->_request['invoice_required'])
            ? trim($this->_request['invoice_required'])
            : '';
    
        $receipt_required =
            isset($this->_request['receipt_required'])
            ? trim($this->_request['receipt_required'])
            : '';
    
        $approval_status =
            isset($this->_request['approval_status'])
            ? trim($this->_request['approval_status'])
            : '';
    
        $remark =
            isset($this->_request['remark'])
            ? trim($this->_request['remark'])
            : '';
    
    
        /*
         * VALIDATION
         */
    
        if (
            empty($vendor_id) ||
            empty($visa_country) ||
            empty($visa_type) ||
            empty($entry_type) ||
            empty($vendor_status) ||
            empty($nationality) ||
            empty($application_processing_centre) ||
            empty($submission_channel) ||
            empty($processing_type) ||
            $service_charges === '' ||
            $embassy_visa_fee === '' ||
            $appointment_charges === '' ||
            $express_charge === '' ||
            $vendor_courier_charge === '' ||
            $gst_applicable === '' ||
            empty($supporting_documents_required) ||
            $invoice_required === '' ||
            $receipt_required === '' ||
            empty($approval_status)
        ) {
            $success = array('success' => "0", "error" => "Please fill all required fields");
            $this->response($this->json($success), 200);
            
           
        }
    
    
        /*
         * DUPLICATE CHECK
         */
    
        $duplicate_query = "
            SELECT id
            FROM visa_vendor_pricing
            WHERE vendor_id = '" . $vendor_id . "'
            AND visa_country = '" . $visa_country . "'
            AND visa_type = '" . $visa_type . "'
            AND entry_type = '" . $entry_type . "'
            AND status = '1'
            LIMIT 1
        ";
    
        $duplicate = $this->db->query($duplicate_query);
    
        if ($duplicate && $duplicate->num_rows > 0) {
            
            $success = array('success' => "0", "error" => "Vendor price already exists for selected Visa Country, Visa Type and Entry Type");
            $this->response($this->json($success), 200);
    
            
        }
    
    
        /*
         * INSERT DATA
         */
         
         
         $insert_query = "
            INSERT INTO visa_vendor_country_charges
            (
                vendor_id,
                country_id,
                visa_type,
                entry_type,
                vendor_status,
                nationality,
                application_processing_centre,
                submission_channel,
                processing_type,
                service_charges,
                embassy_visa_fee,
                appointment_charges,
                express_charge,
                vendor_courier_charge,
                gst_applicable,
                gst_percentage,
                supporting_documents_required,
                invoice_required,
                receipt_required,
                approval_status,
                remark,
                added_by,
                status
            )
            VALUES
            (
                '" . $vendor_id . "',
                '" . $visa_country . "',
                '" . $visa_type . "',
                '" . $entry_type . "',
                '" . $vendor_status . "',
                '" . $nationality . "',
                '" . $application_processing_centre . "',
                '" . $submission_channel . "',
                '" . $processing_type . "',
                '" . $service_charges . "',
                '" . $embassy_visa_fee . "',
                '" . $appointment_charges . "',
                '" . $express_charge . "',
                '" . $vendor_courier_charge . "',
                '" . $gst_applicable . "',
                '" . $gst_percentage . "',
                '" . $supporting_documents_required . "',
                '" . $invoice_required . "',
                '" . $receipt_required . "',
                '" . $approval_status . "',
                '" . $remark . "',
                '" . $auth_id . "',
                '1'
            )
        ";
        
        $insert = $this->db->query($insert_query);
    
       
       if ($insert) {

            $success = array(
                'success' => "1",
                'id' => $insert_id,
                'message' => 'Vendor price added successfully'
            );
        
            $this->response($this->json($success), 200);
            
        }
        
        $success = array(
            'success' => "0",
            'error' => 'Vendor price not added'
        );
        
        $this->response($this->json($success), 200);
        
            
       
    }
    
    private function getVendorPrice()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $vendor_price_id = $this->_request['id'];
        try {

            $query = "SELECT 
                b.vendor_name,
                a.corporate_name,
                c.country_name,c.currency,vvcc.*,ta.username as added_by_name,vt.visa_type as visa_type_name
            FROM visa_vendor_country_charges AS vvcc
            LEFT JOIN visa_vendor_details AS b  ON vvcc.vendor_id = b.id
            LEFT JOIN countries AS c ON c.id = vvcc.country_id
            LEFT JOIN admins AS a ON b.company_id = a.id
            LEFT JOIN taxivaxi_admins ta  ON ta.id = vvcc.added_by
            left join visa_type_details vt on vt.id = vvcc.visa_type
            where vvcc.id='$vendor_price_id'
            GROUP BY vvcc.id
            ORDER BY vvcc.id;";

                
            $sql = mysqli_query($this->db, $query);
            
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                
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
    
    public function updateVendorPrice()
    {
        $token_id = $this->_request['access_token'];
    
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
        if (empty($token_id)) {
            $this->response($this->json(array(
                'success' => "0",
                'error' => "Access token is required"
            )), 200);
        }
    
        $id = isset($this->_request['id']) ? trim($this->_request['id']) : '';
    
        $vendor_id = isset($this->_request['vendor_id']) ? trim($this->_request['vendor_id']) : '';
        $visa_country = isset($this->_request['visa_country']) ? trim($this->_request['visa_country']) : '';
        $visa_type = isset($this->_request['visa_type']) ? trim($this->_request['visa_type']) : '';
        $entry_type = isset($this->_request['entry_type']) ? trim($this->_request['entry_type']) : '';
        $vendor_status = isset($this->_request['vendor_status']) ? trim($this->_request['vendor_status']) : '';
        $nationality = isset($this->_request['nationality']) ? trim($this->_request['nationality']) : '';
        $application_processing_centre = isset($this->_request['application_processing_centre']) ? trim($this->_request['application_processing_centre']) : '';
        $submission_channel = isset($this->_request['submission_channel']) ? trim($this->_request['submission_channel']) : '';
        $processing_type = isset($this->_request['processing_type']) ? trim($this->_request['processing_type']) : '';
        $service_charges = isset($this->_request['service_charges']) ? trim($this->_request['service_charges']) : '';
        $embassy_visa_fee = isset($this->_request['embassy_visa_fee']) ? trim($this->_request['embassy_visa_fee']) : '';
        $appointment_charges = isset($this->_request['appointment_charges']) ? trim($this->_request['appointment_charges']) : '';
        $express_charge = isset($this->_request['express_charge']) ? trim($this->_request['express_charge']) : '';
        $vendor_courier_charge = isset($this->_request['vendor_courier_charge']) ? trim($this->_request['vendor_courier_charge']) : '';
        $gst_applicable = isset($this->_request['gst_applicable']) ? trim($this->_request['gst_applicable']) : '';
        $gst_percentage = isset($this->_request['gst_percentage']) ? trim($this->_request['gst_percentage']) : '';
        $supporting_documents_required = isset($this->_request['supporting_documents_required']) ? trim($this->_request['supporting_documents_required']) : '';
        $invoice_required = isset($this->_request['invoice_required']) ? trim($this->_request['invoice_required']) : '';
        $receipt_required = isset($this->_request['receipt_required']) ? trim($this->_request['receipt_required']) : '';
        $approval_status = isset($this->_request['approval_status']) ? trim($this->_request['approval_status']) : '';
        $remark = isset($this->_request['remark']) ? trim($this->_request['remark']) : '';
    
        /*
         * VALIDATION
         */
        if (
            empty($id) ||
            empty($vendor_id) ||
            empty($visa_country) ||
            empty($visa_type) ||
            empty($entry_type) ||
            empty($vendor_status) ||
            empty($nationality) ||
            empty($application_processing_centre) ||
            empty($submission_channel) ||
            empty($processing_type) ||
            $service_charges === '' ||
            $embassy_visa_fee === '' ||
            $appointment_charges === '' ||
            $express_charge === '' ||
            $vendor_courier_charge === '' ||
            $gst_applicable === '' ||
            empty($supporting_documents_required) ||
            $invoice_required === '' ||
            $receipt_required === '' ||
            empty($approval_status)
        ) {
    
            $this->response($this->json(array(
                'success' => "0",
                'error' => "Please fill all required fields"
            )), 200);
        }
    
        /*
         * CHECK RECORD EXISTS
         */
        $check = $this->db->query("
            SELECT id
            FROM visa_vendor_country_charges
            WHERE id='$id'
            LIMIT 1
        ");
    
        if ($check->num_rows == 0) {
            $this->response($this->json(array(
                'success' => "0",
                'error' => "Vendor price not found"
            )), 200);
        }
    
        /*
         * DUPLICATE CHECK
         */
        $duplicate = $this->db->query("
            SELECT id
            FROM visa_vendor_country_charges
            WHERE vendor_id='$vendor_id'
            AND country_id='$visa_country'
            AND visa_type='$visa_type'
            AND entry_type='$entry_type'
            AND status='1'
            AND id!='$id'
            LIMIT 1
        ");
    
        if ($duplicate->num_rows > 0) {
    
            $this->response($this->json(array(
                'success' => "0",
                'error' => "Vendor price already exists for selected Country, Visa Type and Entry Type"
            )), 200);
        }
    
        /*
         * UPDATE
         */
        $update = $this->db->query("
            UPDATE visa_vendor_country_charges
            SET
                vendor_id='$vendor_id',
                country_id='$visa_country',
                visa_type='$visa_type',
                entry_type='$entry_type',
                vendor_status='$vendor_status',
                nationality='$nationality',
                application_processing_centre='$application_processing_centre',
                submission_channel='$submission_channel',
                processing_type='$processing_type',
                service_charges='$service_charges',
                embassy_visa_fee='$embassy_visa_fee',
                appointment_charges='$appointment_charges',
                express_charge='$express_charge',
                vendor_courier_charge='$vendor_courier_charge',
                gst_applicable='$gst_applicable',
                gst_percentage='$gst_percentage',
                supporting_documents_required='$supporting_documents_required',
                invoice_required='$invoice_required',
                receipt_required='$receipt_required',
                approval_status='$approval_status',
                remark='$remark',
                added_by='$auth_id'
            WHERE id='$id'
        ");
    
        if ($update) {
    
            $this->response($this->json(array(
                'success' => "1",
                'message' => "Vendor price updated successfully"
            )), 200);
        }
    
        $this->response($this->json(array(
            'success' => "0",
            'error' => "Vendor price not updated"
        )), 200);
    }
    
    
}

// Initiiate Library
$api = new VISA;
$api->processApi();
