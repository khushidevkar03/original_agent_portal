<?php
ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);
require '../pdfcrowd.php';
require_once ('../tcpdf/tcpdf.php');
include "../common.php";
include "../chat-api.php";
include "mail_templates.php";
require_once ("../db.php");
include "../GCM.php";
require_once ("../Rest.inc.php");
// require_once ('../phpMailer/class.phpmailer.php');

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");

define("TAXIVAXI_FRRO_NUMBER", "7290030233, 8010412355, 9811111358");
define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
define("TAXIVAXI_FRRO_EMAILS", "pramod.yadav@taxivaxi.com, naved.ahmad@taxivaxi.com", "vipin@taxivaxi.com");
define("TAXIVAXI_FRRO_CC_EMAILS", array("vinod@taxivaxi.com"));
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");

class FRRO extends REST
{

    public $data = "";

    private $db = NULL;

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
     * Database connection
     */
    private function dbConnect()
    {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db)
            mysqli_select_db($this->db, DB);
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
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".
    }

    function toLocalNumberFormat($value)
    {
        return number_format(round($value, 2), 2, '.', ',');
    }

    // ----------------------------------Bookings-Company Admin------------------------------//
    public function addFrroBooking()
    {
        $token_id = $this->_request['access_token'];
        // Spoc Id
        $spoc_id = $this->_request['spoc_id'];
        $user_type = $this->_request['user'];

        $auth_id = 0;
        $user_type_add = 0;

        if ($this->_request['user'] == 'Taxivaxi') {
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
            $user_type_add = 10;
        } else {
            $auth_id = $this->checkEmployee($token_id);
            $user_type_add = 4;
        }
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
        $frro_questionnaire = $this->_request['personal_hotel_details_doc'];
        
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
            // list is empty.
            $documents = [];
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
        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");
        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_zone['zone_name'];

        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];
        $corporate_code = $rlt_auth_check['corporate_code'];
        $auth_accept_time = 'NULL';
        $status = 1; // Pending for Approval
        $tab_status = "unapproved";
        if ($user_type == 'Taxivaxi') {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; // Approved
            $tab_status = "approved";
        } elseif ($has_auth_level == '1') {
            $status_approver = '0'; // Need to be changed
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $tab_status = "unapproved";
        } else {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; // Approved
            $tab_status = "approved";
        }

        $approver_id = 0;

        $query = "INSERT into frro_bookings (request_type, admin_id, group_id, subgroup_id,approver_id, city_id,
				user_id, no_of_seats, 
				assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, assessment_city, taxivaxi_user_id, billing_entity, booking_email, zone_name, tab_status, registered_email,registered_username,registered_password,frro_questionnaire) 
				VALUES 
				('$request_type', '$admin_id', '$group_id', '$subgroup_id','$approver_id', '$city_id', '$spoc_id', '1','$ass_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time', $status, '$booking_datetime', '$assessment_city','$auth_id', '$billing_entity', '$booking_email', '$zone_name', '$tab_status', '$registered_email','$registered_username','$registered_password','$frro_questionnaire')";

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
            if(mysqli_num_rows($sqlp1) > 0) 
            {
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
            
            $q = "UPDATE people set passport_issue_date = '$passport_issue_date', passport_expiry_date = '$passport_expiry_date', visa_expiry_date = '$visa_expiry_date', passport_no = '$passport_no', visa_number = '$visa_number', current_location = '$current_location', current_stay_address = '$current_stay_address', company_contract_expiry_date = '$company_contract_expiry_date', formc_expiry_date = '$formc_expiry_date', lease_status = '$lease_status' where id = '$employee_id'";
            mysqli_query($this->db, $q);
            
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
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

        if ($user_type != 'Taxivaxi') 
        {

            for ($i = 0; $i < $no_of_seats; $i ++) {
                $eid = $a_id[$i];
                $q = "INSERT into people_frro_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q);
            }

            $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename', passport_issue_date = '$passport_issue_date' passport_expiry_date = '$passport_expiry_date', visa_expiry_date = '$visa_expiry_date', passport_no = '$passport_no', visa_number = '$visa_number', current_location = '$current_location', current_stay_address = '$current_stay_address', company_contract_expiry_date = '$company_contract_expiry_date', formc_expiry_date = '$formc_expiry_date', lease_status = '$lease_status' where id = '$employee_id'";
                //mysqli_query($this->db, $q);
        } 
        else 
        {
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
                    $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename', passport_issue_date = '$passport_issue_date' passport_expiry_date = '$passport_expiry_date', visa_expiry_date = '$visa_expiry_date', passport_no = '$passport_no', visa_number = '$visa_number', current_location = '$current_location', current_stay_address = '$current_stay_address', company_contract_expiry_date = '$company_contract_expiry_date', formc_expiry_date = '$formc_expiry_date', lease_status = '$lease_status' where id = '$eid'";
                    //mysqli_query($this->db, $q);

                    $emp_id = $a_id[$i];
                    $q = "INSERT into people_frro_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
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
				left join `groups` `g` on b.group_id = g.id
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
                'error' => "FRRO Request Not Added"
            );
            $this->response($this->json($response), 200);
        }

        $booking_details['booking_id'] = $booking_details['reference_no'];
        $ref_no = $booking_details['reference_no'];

    
        if($tab_status == 'approved' && $send_email == '1')
        {
        	$mail_cc = TAXIVAXI_FRRO_CC_EMAILS;
        	array_push($mail_cc,$booking_details['approver1_email'], $booking_details['registered_email']);
			
            $mail_body = welcomeEmailFRRO($booking_details);
            $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | FRRO Service Request Approved | TaxiVaxi Introduction", $mail_body,"", "bookings@cotrav.co",$mail_cc,"","");
            //sendEmail($booking_details['approver1_email'], "$ref_no | FRRO Service Request Approved | TaxiVaxi Introduction", $mail_body, "TaxiVaxi Corporate<corporate@taxivaxi.com>", $mail_cc);
		}
		else
		{
			// Communication to Spoc
	        if ($send_email == '1') {
	            $mail_body = frroBookingCreatedToSPOC($booking_details, $oes);
	            //sendEmail($booking_details['email'], "New FRRO Service Request | $ref_no", $mail_body);
	        }
	        if ($send_email == '1') {
	            
	            $mail_body = frroBookingCreatedToApprover($booking_details, $oes);
	            $this->sendAsyncEmail("sendEmail",$booking_details['approver1_email'], "New FRRO Service Request | $ref_no", $mail_body,"", "bookings@cotrav.co","","","");
	        }
		}


        $result = array(
            'access_token' => $token_id,
            'Message' => "Request ID $ref_no Added Successfully"
        );
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result
        );
        $this->response($this->json($success), 200);
    }

    private function getAllSpocFrroBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);
        $type = $this->_request['type'];

        try {
            $query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, p.people_name `employee_name`, fs.status `frro_status_string`,
					p.people_contact `employee_contact`, p.people_email `employee_email`, c.name `city`
					from frro_bookings `b`
					left join cities `c` ON b.city_id = c.id
					left join frro_request_types `rt` ON rt.id = b.request_type
					left join frro_status `fs` ON fs.id = b.frro_status
					left join people_frro_bookings `pb` ON pb.booking_id = b.id
					left join people `p` ON pb.people_id = p.id
					left join users `u` on b.user_id = u.id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join `groups` `g` on b.group_id = g.id
					where b.user_id = '$user_id'";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    // $response = array('success' => "0", 'error' => $rlt);
                    // $this->response($this->json($response),200);

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_frro = $rlt['frro_status_string'];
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
                                $status_frro = 'Unacknowledged';
                                $status_frro_color = 'orange';
                                break;
                            }
                        case '2':
                            {
                                $status_frro = 'Acknowledged';
                                $status_frro_color = 'blue';
                                break;
                            }
                        case '4':
                            {
                                $status_frro = 'Documents Pending';
                                $status_frro_color = 'red';
                                break;
                            }
                        case '3':
                            {
                                $status_frro = 'Documents Pending';
                                $status_frro_color = 'red';
                                break;
                            }
                            case '5':
                            {
                                $status_frro = 'Application Submitted';
                                $status_frro_color = 'red';
                                break;
                            }
                            case '15':
                            {
                                $status_frro = 'Certificate Received. Case Completed.';
                                $status_frro_color = 'red';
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

    private function getAllFrroRequestType()
    {
        $token_id = $this->_request['access_token'];
        // $employee_id = $this->checkEmployee($token_id);

        $admin_id = $this->_request['admin_id'];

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

    private function getAllFrroRequestStatus()
    {
        $token_id = $this->_request['access_token'];
        // $employee_id = $this->checkEmployee($token_id);

        try {
            $sql = mysqli_query($this->db, "select * from frro_status");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql)) {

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
    
    
    private function getFRRORulesToDisplay()
    {
        $request_type = $this->_request['request_type'];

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

    
    private function getFRRODocumentListByRequestType()
    {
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

    
    private function getAllAdminFrroBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkAdmin($token_id);
        $admin_id = $user_id['admin_id'];
        $type = $this->_request['type'];

        try {
            $query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, p.people_name `employee_name`, fs.status `frro_status_string`,
						p.people_contact `employee_contact`, p.people_email `employee_email`, c.name `city`
						from frro_bookings `b`
						left join cities `c` ON b.city_id = c.id
						left join frro_request_types `rt` ON rt.id = b.request_type
						left join frro_status `fs` ON fs.id = b.frro_status
						left join people_frro_bookings `pb` ON pb.booking_id = b.id
						left join people `p` ON pb.people_id = p.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.admin_id = '$admin_id'";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    // $response = array('success' => "0", 'error' => $rlt);
                    // $this->response($this->json($response),200);

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_frro = $rlt['frro_status_string'];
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
                                $status_frro = 'Unacknowledged';
                                $status_frro_color = 'orange';
                                break;
                            }
                        case '2':
                            {
                                $status_frro = 'Acknowledged';
                                $status_frro_color = 'blue';
                                break;
                            }
                        case '4':
                            {
                                $status_frro = 'Documents Pending';
                                $status_frro_color = 'red';
                                break;
                            }
                        case '3':
                            {
                                $status_frro = 'Documents Pending';
                                $status_frro_color = 'red';
                                break;
                            }
                            case '5':
                            {
                                $status_frro = 'Application Submitted';
                                $status_frro_color = 'red';
                                break;
                            }
                            case '18':
                            {
                                $status_frro = 'Certificate Received. Case Completed.';
                                $status_frro_color = 'red';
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

    private function getAllAuthFrroBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        try {
            $query = "SELECT b.*, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date
						from frro_bookings `b`
						left join flight_invoice `i` on b.invoice_id = i.id 
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.subgroup_id in (select subgroup_id from subgroup_authenticater where id = '$auth_id') order by b.booking_datetime desc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_taxivaxi_color = 'blue';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '1' || $status_auth2 == '1') {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                        $status_company_color = 'red';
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
                        case '4':
                            {
                                $status_taxivaxi = 'Higher Bucket Requested';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                    }
                    $checkin_datetime = $rlt['arrival_datetime'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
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
                    } elseif (time() < (strtotime($checkin_datetime) + 86400)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }

                    if ($rlt['no_of_seats'] == '0') {
                        $status_company = "TBA | " . $status_company;
                        $status_taxivaxi = "TBA | " . $status_taxivaxi;
                    }

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);

                    // If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($checkin_datetime) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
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
                    'id' => $auth_id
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
            $query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, p.people_name `employee_name`,  fs.status `frro_status_string`,
						p.people_contact `employee_contact`, p.people_email `employee_email`, c.name `city`
						from frro_bookings `b`
						left join cities `c` ON b.city_id = c.id
						left join frro_request_types `rt` ON rt.id = b.request_type
						left join frro_status `fs` ON fs.id = b.frro_status
						left join people_frro_bookings `pb` ON pb.booking_id = b.id
						left join people `p` ON pb.people_id = p.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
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
                    $status_frro = $rlt['frro_status_string'];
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
                    
                    $status_frro_color = 'orange';

                    /*switch ($status_frro) {
                        case '1':
                            {
                                $status_frro = 'NA';
                                $status_frro_color = 'orange';
                                break;
                            }
                        case '2':
                            {
                                $status_frro = 'Acknowledged';
                                $status_frro_color = 'blue';
                                break;
                            }
                        case '4':
                            {
                                $status_frro = 'Documents Pending';
                                $status_frro_color = 'red';
                                break;
                            }
                        case '3':
                            {
                                $status_frro = 'Documents Pending';
                                $status_frro_color = 'red';
                                break;
                            }
                            case '5':
                            {
                                $status_frro = 'Application Submitted';
                                $status_frro_color = 'red';
                                break;
                            }
                            case '18':
                            {
                                $status_frro = 'Certificate Received. Case Completed.';
                                $status_frro_color = 'red';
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
        $booking_status = $this->_request['booking_status'];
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
            $q = "UPDATE frro_bookings set status_approver = '1', approver_id = '$auth_id', status_auth_taxivaxi=0, auth_accept_time=now(),status='$status', frro_status='2', tab_status = 'approved' where id = '$booking_id'";

            $query = mysqli_query($this->db, $q);
            if ($query) 
            {
                mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Approved', now(),'$comment','$auth_id', '2')");
                
                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, 
                            u.email, u.user_cid, rt.name `request_type_name`, c.name `city`, sa.email `approver_email`
						from frro_bookings `b`
						left join frro_request_types `rt` ON rt.id = b.request_type
						left join cities `c` ON c.id = b.city_id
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

                //$mail_body = frroBookingApproved($booking_details, $oes, 'Approver 1', 'spoc');
                //sendEmail($booking_details['email'], "$ref_no | FRRO Request Approved", $mail_body);
                // Email to Employee
                /*foreach ($oes as $oe) {
                    $mail_body = frroBookingApproved($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                    sendEmail($oe['people_email'], "$ref_no | FRRO Request Approved", $mail_body);
                }*/
                
                $mail_cc = array($booking_details['approver_email'], "vinod@taxivaxi.com", $booking_details['registered_email']);
                $mail_body = welcomeEmailFRRO($booking_details);
                $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | FRRO Service Request Approved | TaxiVaxi Introduction", $mail_body,"", "bookings@cotrav.co",$mail_cc,"","");
                
                
                
                $result = array('booking_id' => $booking_id, 'message' => 'FRRO Request Approved Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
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
						left join `groups` `g` on b.group_id = g.id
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
                $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | FRRO Request Rejected By Approver", $mail_body,"", "bookings@cotrav.co","","","");

                // Email to Employees
                foreach ($oes as $oe) {
                    $mail_body = frroBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                    $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | FRRO Request Rejected By Approver", $mail_body,"", "bookings@cotrav.co","","","");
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
        $auth_id = $this->checkEmployee($token_id);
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
                    'error' => 'You are not allowed to cancel this booking!' . $booking_id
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
                            left join `groups` `g` on b.group_id = g.id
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
                $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | FRRO Request Cancelled By Spoc", $mail_body,"", "bookings@cotrav.co","","","");

                // Email to Employees
                foreach ($oes as $oe) {
                    $mail_body = frroBookingRejected($booking_details, $oes, 'Spoc', 'oe', $oe["people_name"]);
                    //sendEmail($oe['people_email'], "$ref_no | FRRO Request Cancelled By Spoc", $mail_body);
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

    private function getAllTaxivaxiFrroBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $type = $this->_request['type'];

        try {
            $query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, p.people_name `employee_name`, fs.status `frro_status_string`,
					p.people_contact `employee_contact`, p.people_email `employee_email`, c.name `city`
					from frro_bookings `b`
					left join cities `c` ON b.city_id = c.id
					left join frro_request_types `rt` ON rt.id = b.request_type
					left join frro_status `fs` ON fs.id = b.frro_status
					left join people_frro_bookings `pb` ON pb.booking_id = b.id
					left join people `p` ON pb.people_id = p.id
					left join users `u` on b.user_id = u.id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join `groups` `g` on b.group_id = g.id
					where b.status_spoc = 1 and b.status_approver = 1 and b.tab_status = '$type'";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    // $response = array('success' => "0", 'error' => $rlt);
                    // $this->response($this->json($response),200);

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_frro = $rlt['frro_status_string'];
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

                    switch ($status_auth_taxivaxi) {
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
                    
                    $status_frro_color = 'orange';

                    /*switch ($status_frro) {
                        case '1':
                            {
                                $status_frro = 'NA';
                                $status_frro_color = 'orange';
                                break;
                            }
                        case '2':
                            {
                                $status_frro = 'NA';
                                $status_frro_color = 'orange';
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

    private function viewFrroBooking()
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
            $query = "SELECT b.*, rt.name `request_type_name`, s.status `status_frro_string`, g.zone_name, u.user_cid, u.user_name, u.user_contact, u.email `user_email`, c.name `city`
            from frro_bookings `b`
            left join cities `c` ON c.id = b.city_id
            left join frro_request_types `rt` ON rt.id = b.request_type
            left join frro_status `s` ON s.id = b.frro_status
            left join users `u` on b.user_id = u.id
            left join subgroups `sg` on b.subgroup_id = sg.id
            left join `groups` `g` on b.group_id = g.id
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

                    $sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from 
				frro_booking_accept_log `hbal`
				left join taxivaxi_admins `ta` on hbal.taxivaxi_user_id = ta.id
				WHERE hbal.booking_id = '$booking_id' ORDER BY hbal.accept_time desc LIMIT 1");

                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $rlt['accepted_by_name'] = $rlta['accepted_by_name'];
                    } else {
                        $rlt['accepted_by_name'] = 'NA';
                    }

                    $rlt['employee_name'] = 'NA';
                    $rlt['employee_contact'] = 'NA';
                    $rlt['employee_email'] = 'NA';
                    $rlt['employee_cid'] = 'NA';

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_frro_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

                    if (mysqli_num_rows($sql2) > 0) {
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

                        $taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to " . $rlt3['assign_to_name'] . " </strong>";
                    } else {
                        $taxivaxi_comment1 = "";
                        $taxivaxi_comment2 = "";
                    }

                    $rlt['taxi_booking_status'] = $taxivaxi_comment1;
                    $rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;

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

    private function getFrroBookingEmployeeDocument()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['booking_id'];

        if (empty($type))
            $type = 0;

        $query = "select distinct ed.*,d.allowed_files_type from frro_employee_document_details `ed` LEFT join frro_documents_by_request_type `d` ON ed.doc_name = d.document_name where ed.request_id = '$type'";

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

    private function getFrroBookingActionLogs()
    {
        $token_id = $this->_request['access_token'];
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

    private function getFrroBookingPendingDocumentActionLogs()
    {
        $token_id = $this->_request['access_token'];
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

    private function acceptTaxivaxiFrroBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $comment = $this->_request['comment '];
        try {
            $query = mysqli_query($this->db, "UPDATE frro_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='Accepted By TaxiVaxi', tab_status = 'acknowledged' where id = '$booking_id'");
            if ($query) {
                mysqli_query($this->db, "INSERT INTO frro_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");
                mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Acknowledged', now(),'$comment','$auth_id', '10')");

                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
				u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`, sa.email `approver_email`
				from frro_bookings `b`
				left join frro_request_types `rt` ON rt.id = b.request_type
				left join cities `c` ON c.id = b.city_id
				left join frro_status `fs` ON fs.id = b.frro_status
				left join users `u` on b.user_id = u.id
				left join subgroups `sg` on b.subgroup_id = sg.id
				left join subgroup_authenticater `sa` ON sa.id = sg.authenticater_id
				left join `groups` `g` on b.group_id = g.id
				where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => "FRRO Request Not Found"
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

                $mail_body = frroBookingAccepted($booking_details, $oes, 'spoc');
                //sendEmail($booking_details['approver_email'], "$ref_no | Request Acknowledged", $mail_body);
                // Email to Employee
                foreach ($oes as $oe) {
                    $mail_body = frroBookingAccepted($booking_details, $oes, 'oe', $oe["people_name"]);
                    //sendEmail($oe['people_email'], "$ref_no | Request Acknowledged", $mail_body);
                }

                $result = array(
                    'booking_id' => $booking_id,
                    'message' => 'Request Accepted Successfully'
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

    private function rejectTaxivaxiFrroBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $comment = $this->_request['comment'];
        try {
            $query = mysqli_query($this->db, "UPDATE frro_bookings set status_auth_taxivaxi = '2', taxivaxi_reject_time=now(),status='Rejected By TaxiVaxi', tab_status = 'cancelled' where id = '$booking_id'");
            if ($query) {
                mysqli_query($this->db, "INSERT INTO frro_booking_reject_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");
                mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Rejected', now(),'$comment','$auth_id', '10')");
                $result = array(
                    'booking_id' => $booking_id,
                    'message' => 'Request Rejected Successfully'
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

    private function changeDocumentFRROBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $booking_email = $this->_request['booking_email'];

        try {
            $query = mysqli_query($this->db, "UPDATE frro_employee_document_details set doc_file = '$booking_email' where id = '$booking_id'");
            if ($query) {
                
                $getdata="SELECT * FROM frro_employee_document_details WHERE id = '$booking_id'";
                $sqlp = mysqli_query($this->db, $getdata);
                $rlt_auth_check = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                
                $emp_id = $rlt_auth_check['employee_id'];
                $doc_name = $rlt_auth_check['doc_name'];
                
                $check="SELECT * FROM people_docments WHERE employee_id = '$emp_id' and doc_name='$doc_name'";
                $sqlp = mysqli_query($this->db, $check);
                if(mysqli_num_rows($sqlp) > 0) {
                    $update = "UPDATE people_docments set doc_file = '$booking_email' where employee_id = '$emp_id' and doc_name='$doc_name'";
                    mysqli_query($this->db, $update);
                }
                else
                {
                   mysqli_query($this->db, "INSERT INTO people_docments (employee_id,doc_name,doc_file) VALUES ('$emp_id', '$doc_name', '$booking_email')");
                }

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

    private function changeDocumentLetterFRROBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $booking_email = $this->_request['booking_email'];
        $voucher_file_path = $this->_request['booking_email'];

        try {
            $query = mysqli_query($this->db, "UPDATE frro_booking_request_letter_details set upload_document = '$booking_email' where id = '$booking_id'");
            $query = mysqli_query($this->db, "UPDATE frro_bookings set drafs_shared_on = NOW() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
					u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`
					from frro_bookings `b`
					left join frro_request_types `rt` ON rt.id = b.request_type
					left join cities `c` ON c.id = b.city_id
					left join frro_status `fs` ON fs.id = b.frro_status
					left join users `u` on b.user_id = u.id
					left join subgroups `sg` on b.subgroup_id = sg.id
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

                // Email to TaxiVaxi

                $mail_body = frroRequestLatter($booking_details, "na", $oes, 'spoc');

                $this->sendAsyncEmail("sendEmail",TAXIVAXI_FRRO_EMAILS, "$ref_no | FRRO Request Letters", $mail_body,"", "bookings@cotrav.co","","",$voucher_file_path);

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

    private function changeDocumentSpocFRROBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);
        $booking_id = $this->_request['booking_id'];
        $booking_email = $this->_request['booking_email'];

        try {
            $query = mysqli_query($this->db, "UPDATE frro_employee_document_details set doc_file = '$booking_email' where id = '$booking_id'");
            if ($query) {
                
                
                $getdata="SELECT * FROM frro_employee_document_details WHERE id = '$booking_id'";
                $sqlp = mysqli_query($this->db, $getdata);
                $rlt_auth_check = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                
                $emp_id = $rlt_auth_check['employee_id'];
                $doc_name = $rlt_auth_check['doc_name'];
                
                $check="SELECT * FROM people_docments WHERE employee_id = '$emp_id' and doc_name='$doc_name'";
                $sqlp = mysqli_query($this->db, $check);
                if(mysqli_num_rows($sqlp) > 0) {
                    $update = "UPDATE people_docments set doc_file = '$booking_email' where employee_id = '$emp_id' and doc_name='$doc_name'";
                    mysqli_query($this->db, $update);
                }
                else
                {
                   mysqli_query($this->db, "INSERT INTO people_docments (employee_id,doc_name,doc_file) VALUES ('$emp_id', '$doc_name', '$booking_email')");
                }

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

    private function changeDocumentAuthoneFRROBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        $booking_email = $this->_request['booking_email'];

        try {
            $query = mysqli_query($this->db, "UPDATE frro_employee_document_details set doc_file = '$booking_email' where id = '$booking_id'");
            if ($query) {
                
                $getdata="SELECT * FROM frro_employee_document_details WHERE id = '$booking_id'";
                $sqlp = mysqli_query($this->db, $getdata);
                $rlt_auth_check = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                
                $emp_id = $rlt_auth_check['employee_id'];
                $doc_name = $rlt_auth_check['doc_name'];
                
                $check="SELECT * FROM people_docments WHERE employee_id = '$emp_id' and doc_name='$doc_name'";
                $sqlp = mysqli_query($this->db, $check);
                if(mysqli_num_rows($sqlp) > 0) {
                    $update = "UPDATE people_docments set doc_file = '$booking_email' where employee_id = '$emp_id' and doc_name='$doc_name'";
                    mysqli_query($this->db, $update);
                }
                else
                {
                   mysqli_query($this->db, "INSERT INTO people_docments (employee_id,doc_name,doc_file) VALUES ('$emp_id', '$doc_name', '$booking_email')");
                }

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
    
    
    private function changeDocumentLetterSpocFRROBooking()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if($user_type == 2){
            $auth_id = $this->checkAuthone($token_id);
            $user_type = 2;
        }else{
            $auth_id = $this->checkEmployee($token_id);
            $user_type = 4;
        }
        
        $booking_id = $this->_request['booking_id'];
        $booking_id_main = $this->_request['booking_id_main'];
        $booking_email = $this->_request['booking_email'];
        $voucher_file_path = $this->_request['booking_email'];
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
					left join `groups` `g` on b.group_id = g.id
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

                $this->sendAsyncEmail("sendEmail",TAXIVAXI_FRRO_EMAILS, "$ref_no | FRRO Request Letters", $mail_body,"", "bookings@cotrav.co","","",$voucher_file_path);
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

    private function addFrroBookingTrackingStatus()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $current_status_id = $this->_request['current_status_id'];
        $status_comment = $this->_request['booking_status'];
        $booking_status_taxivaxi = $this->_request['booking_status_taxivaxi'];
        $booking_email = $this->_request['booking_email'];
        $frro_application_id = $this->_request['frro_application_id'];
        
    
        $tab_status = "acknowledged";
        if ($current_status_id == 1 )
            $tab_status = "unacknowledged";
        if ($current_status_id == 2 )
            $tab_status = "acknowledged";
        if ($current_status_id >= 3 && $current_status_id <= 4)
            $tab_status = "documents-pending";
        if ($current_status_id == 5)
            $tab_status = "submitted";
        if ($current_status_id >= 6 && $current_status_id <= 14)
            $tab_status = "under-process";
        if ($current_status_id == 15)
            $tab_status = "completed";
        if ($current_status_id >= 16 && $current_status_id <= 19)
            $tab_status = "cancelled";
        
        if ($current_status_id == 5)
            $query = mysqli_query($this->db, "UPDATE frro_bookings set submission_date = NOW() where id = '$booking_id'");
        
        if ($current_status_id == 7)
            $query = mysqli_query($this->db, "UPDATE frro_bookings set additional_document_req = NOW() where id = '$booking_id'");
        
        if ($current_status_id == 12)
            $query = mysqli_query($this->db, "UPDATE frro_bookings set payment_request = NOW() where id = '$booking_id'");

        mysqli_query($this->db, "INSERT INTO frro_request_change_status (booking_id,booking_status,status_comment,status_doc,booking_status_taxivaxi) VALUES ('$booking_id','$current_status_id','$status_comment','$booking_email','$booking_status_taxivaxi')");
        $booking_status_id = mysqli_insert_id($this->db);
        
        if ($current_status_id == 5){
            $query = mysqli_query($this->db, "UPDATE frro_bookings set status_auth_taxivaxi = '3', frro_status='$current_status_id', taxivaxi_assign_time=now(),status='Assigned', tab_status = '$tab_status' , frro_application_id = '$frro_application_id' where id = '$booking_id'");
        }elseif ($current_status_id == 15){
            $query = mysqli_query($this->db, "UPDATE frro_bookings set status_auth_taxivaxi = '3', frro_status='$current_status_id', taxivaxi_assign_time=now(),status='Assigned', tab_status = '$tab_status' , frro_certificate = '$booking_email' where id = '$booking_id'");
        }else{
            $query = mysqli_query($this->db, "UPDATE frro_bookings set status_auth_taxivaxi = '3', frro_status='$current_status_id', taxivaxi_assign_time=now(),status='Assigned', tab_status = '$tab_status' where id = '$booking_id'");
        }
        
        
        $query = mysqli_query($this->db, "UPDATE frro_bookings set status_auth_taxivaxi = '3', frro_status='$current_status_id', taxivaxi_assign_time=now(),status='Assigned', tab_status = '$tab_status' where id = '$booking_id'");
        mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type,booking_status_taxivaxi) VALUES ('$booking_id', 'Changed Status', now(),'$status_comment','$admin_id', '10', '$booking_status_taxivaxi')");
        if (! $booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
					u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`,
					sa.email `approver_email`
					from frro_bookings `b`
					left join frro_request_types `rt` ON rt.id = b.request_type
					left join cities `c` ON c.id = b.city_id
					left join frro_status `fs` ON fs.id = b.frro_status
					left join users `u` on b.user_id = u.id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sa` ON sa.id = sg.authenticater_id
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
            $status_on_comment = '';
            if ($current_status_id == 3 || $current_status_id == 4 || $current_status_id == 7 || $current_status_id == 14){
                $status_on_comment = $status_comment;
            }
            
            $endline = '';
            if ($current_status_id == 3 || $current_status_id == 4 ){
                $endline = 'We request you to please provide the requested documents/details at the earliest.';
            }
            // Email to spoc
            
            $stage_string = "Acknowledged"; //Acknowledged
            
            if($tab_status == "documents-pending")
            	$stage_string = "Documents Pending";
            if($tab_status == "submitted")
            	$stage_string = "Application Submitted";
            if($tab_status == "under-process")
            	$stage_string = "Under Process";
            if($tab_status == "completed")
            	$stage_string = "Completed";
            //print($stage_string);
            if(!$booking_details['frro_application_id'])
            	$booking_details['frro_application_id'] = "NA";
            
            $mail_cc = array($booking_details['approver_email'], "vinod@taxivaxi.com", $booking_details['registered_email']);
            //$mail_cc = TAXIVAXI_FRRO_CC_EMAILS;
        	//array_push($mail_cc,$booking_details['approver_email']);
            
            $mail_body = frroStatusChanged($booking_details, $oes, $oes[0]['people_name'], 'spoc', $status_on_comment, $endline, $stage_string);
            //sendEmail($booking_details['email'], "FRRO Service Status Update | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$booking_details['request_type_name']." | Application ID:".$booking_details['frro_application_id']."", $mail_body, "TaxiVaxi Corporate<corporate@taxivaxi.com>", $mail_cc);
            //sendEmail($booking_details['approver_email'], "FRRO Service Status Update | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$booking_details['request_type_name']." | Application ID:".$booking_details['frro_application_id']."", $mail_body, "TaxiVaxi Corporate<corporate@taxivaxi.com>", $mail_cc);
            

            $response = array(
                'success' => "1",
                'error' => 'Status Added Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function sendEmailForPendingDocument()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $booking_comments = $this->_request['booking_comments'];

        mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Request Pending Documents', now(),'$booking_comments','$admin_id', '10')");
        $booking_status_id = mysqli_insert_id($this->db);

        if (! $booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
					u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`,
					sa.email `approver_email`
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

            $pending_docs = $this->_request['list_documents'];
            $tags = implode(', ', $pending_docs);

            mysqli_query($this->db, "INSERT INTO frro_bookings_document_pending_request_logs (request_id,request_document) VALUES ('$booking_id', '$tags')");

           
            // Email to spoc
	    	$mail_cc = array($booking_details['approver_email'], "vinod@taxivaxi.com", $booking_details['registered_email']);
            $upload_document_link = '<a href="'.BASE_URL.'businessspoc/view-frro-booking/'.$booking_details['id'].'">Portal Weblink for uploading the documents</a>';
            $mail_body = frroPendingDocumentsRequest($booking_details, $pending_docs, $upload_document_link);
            $this->sendAsyncEmail("sendEmail",$booking_details['email'], "FRRO ".$booking_details['request_type_name']." Request: Document Request | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$booking_details['city']." | ".$ref_no, $mail_body,"", "bookings@cotrav.co","","","");
            //sendEmail($booking_details['approver_email'], "FRRO ".$booking_details['request_type_name']." Request: Document Request | ".$booking_details['user_name']." | ".$booking_details['user_cid']." | ".$booking_details['city']." | ".$ref_no, $mail_body, "TaxiVaxi Corporate<corporate@taxivaxi.com>", $mail_cc);
            
            $response = array(
                'success' => "1",
                'message' => 'Mail Sent Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function sendEmailForIssueDocument()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $booking_comments = $this->_request['booking_comments'];
        $issue_comments = $this->_request['issue_comments'];

        mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Request Issue Documents', now(),'$issue_comments','$admin_id', '10')");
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

            $mail_body = frroStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'spoc');
            $this->sendAsyncEmail("sendEmail",$booking_details['approver_email'], "$ref_no | FRRO Request for Issue in Documents", $mail_body,"", "bookings@cotrav.co","","","");
            // Email to Employee
            foreach ($oes as $oe) {
                $mail_body = frroStatusChangedIssueDocuments($booking_details, $issue_comments, $oes, 'oe', $oe["people_name"]);
                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | FRRO Request for Issue in Documents", $mail_body,"", "bookings@cotrav.co","","","");
            }

            $response = array(
                'success' => "1",
                'error' => 'Mail Sent Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function sendEmailForRequestLetter()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $booking_comments = $this->_request['document_name'];

        $voucher_file_path = $this->_request['booking_email'];
        
        $voucher_file_path = str_replace(" ","%20",$voucher_file_path);

        mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Request Letter', now(),'$booking_comments','$admin_id', '10')");
        $booking_status_id = mysqli_insert_id($this->db);

        mysqli_query($this->db, "INSERT INTO frro_booking_request_letter_details (booking_id,action_date,document_name,document_path) VALUES ('$booking_id', now(),'$booking_comments','$voucher_file_path')");
        $query = mysqli_query($this->db, "UPDATE frro_bookings set drafs_shared_on = NOW() where id = '$booking_id'");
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

            
            // Email to spoc

            $mail_body = frroRequestLetterRequest($booking_details, $booking_comments);

            $this->sendAsyncEmail("sendEmail",$booking_details['approver_email'], "Request Letter | ".$booking_details['user_name']." | ".$ref_no, $mail_body,"", "bookings@cotrav.co",array('vinod@taxivaxi.com'),"",$voucher_file_path);

            $response = array(
                'success' => "1",
                'message' => 'Mail for Request Letter Sent Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getFrroStatusByRequestType()
    {
        $token_id = $this->_request['access_token'];
        $request_type = $this->_request['request_type'];

        try {
            $query = "SELECT f.* FROM frro_status_by_request_type f WHERE f.request_type = '$request_type' ";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['status'] = $rlt['status'];
                    $rlt2['id'] = $rlt['id'];

                    array_push($result, $rlt);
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

    private function getSpocFRROBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkEmployee($token_id);
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $request_type = $this->_request['request_type'];
        $request_status = $this->_request['request_status'];

        try {
            $query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, 
			p.people_name `employee_name`, p.people_cid employee_cid, p.people_contact `employee_contact`, p.people_email `employee_email`, p.visa_expiry_date emp_visa_expiry_date, 
			c.name `city`, fs.status `frro_status_string`
                        from frro_bookings `b`
                        left join cities `c` ON b.city_id = c.id
                        left join frro_request_types `rt` ON rt.id = b.request_type
                        left join frro_status `fs` ON fs.id = b.frro_status
                        left join people_frro_bookings `pb` ON pb.booking_id = b.id
                        left join people `p` ON pb.people_id = p.id
                        left join users `u` on b.user_id = u.id
                        left join subgroups `sg` on b.subgroup_id = sg.id
                        left join `groups` `g` on b.group_id = g.id
                        where b.user_id = '$spoc_id'";

            
            if ($request_type) {
                $query .= " and b.request_type = '$request_type'";
            }
            if ($request_status) {
                $query .= " and b.frro_status = '$request_status'";
            }
            if ($is_invoice) {
                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";
            }
            $query .= " order by b.id asc";
            $sql = mysqli_query($this->db, $query);
            $i = 1;
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['Sr. No'] = $i;
                    $rlt2['Request ID'] = $rlt['reference_no'];
                    $rlt2['Initiation Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Location'] = $rlt['city'];
                    $rlt2['Emp ID'] = $rlt['employee_cid'];
                    $rlt2['Employee Name'] = $rlt['employee_name'];
                    $rlt2['Employee Email'] = $rlt['employee_email'];
                    $rlt2['Service Name'] = $rlt['request_type_name'];
                    
                    $check_date = date('Y-m-d', strtotime('1970-01-01'));
                    $send_date = date("Y-m-d", strtotime($rlt['emp_visa_expiry_date']));
                    
                    if($check_date == $send_date)
                        $rlt2['VISA Exp Date'] = 'NA';
                    else
                        $rlt2['VISA Exp Date'] = explode(' ', $rlt['emp_visa_expiry_date'])[0];
                    
                    $booking_id = $rlt['id'];
                    $complited = 'NA';
                    $request_latter = 'NA';
                    $recived_latter = 'NA';
                    $submittion_date = 'NA';
                    $add_doc_date = 'NA';
                    $payment_date = 'NA';
                    $sql_p = mysqli_query($this->db,"SELECT * from frro_request_change_status WHERE booking_id = '$booking_id' ");
                    while($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC))
                    {
                        if($rlt_p['booking_status'] == '2'){
                            $complited = explode(' ', $rlt_p['created'])[0];
                        }else{
                            $complited = 'NA';
                        }
                        
                        if($rlt_p['booking_status'] == '3'){
                            $request_latter = explode(' ', $rlt_p['created'])[0];
                        }else{
                            $request_latter = 'NA';
                        }
                        
                        if($rlt_p['booking_status'] == '4'){
                            $recived_latter = explode(' ', $rlt_p['created'])[0];
                        }else{
                            $recived_latter = 'NA';
                        }
                        
                        if($rlt_p['booking_status'] == '5'){
                            $submittion_date = explode(' ', $rlt_p['created'])[0];
                        }else{
                            $submittion_date = 'NA';
                        }
                        
                        if($rlt_p['booking_status'] == '8'){
                            $add_doc_date = explode(' ', $rlt_p['created'])[0];
                        }else{
                            $add_doc_date = 'NA';
                        }
                        
                        if($rlt_p['booking_status'] == '13'){
                            $payment_date = explode(' ', $rlt_p['created'])[0];
                        }else{
                            $payment_date = 'NA';
                        }
                        
                    }
                    
                    
                    
                    $rlt2['Complete Documents Received on'] = $complited;
                    $rlt2['Drafs Shared on'] = $request_latter;
                    $rlt2['Letters Received on'] = $recived_latter;
                    $rlt2['Submission Date'] = $submittion_date;
                    $rlt2['Expected date of completion'] = "NA";
                    $rlt2['Additional Document Request'] = $add_doc_date;
                    $rlt2['Payment Request'] = $payment_date;
                    
                    
                    $rlt2['FRRO Status'] = $rlt['frro_status_string'];
                    $rlt2['Priority Level(Normal/High'] = "High";
                    $rlt2['Remarks'] = "NA";
                    $rlt2['Remarks in Details'] = "NA";

                    array_push($result, $rlt2);
                    $i++;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result,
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

    private function changeOfficeStatusSpocFRROBooking()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if($user_type == 2){
            $auth_id = $this->checkAuthone($token_id);
            $user_type = 2;
        }else{
            $auth_id = $this->checkEmployee($token_id);
            $user_type = 4;
        }
        
        $booking_id = $this->_request['booking_id'];
        $booking_id_main = $this->_request['booking_id_main'];
        $office_status = $this->_request['office_status'];
        $office_status_type = $this->_request['office_status_type'];
        $spoc_comment = $this->_request['spoc_comment'];
        $booking_email = $this->_request['booking_email'];
        $voucher_file_path = $this->_request['booking_email'];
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
					left join `groups` `g` on b.group_id = g.id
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

                $mail_body = frroOfficeStatusChange($booking_details, $spoc_comment, $oes, 'spoc');
                $this->sendAsyncEmail("sendEmail",TAXIVAXI_FRRO_EMAILS, "$ref_no | FRRO Office Status Change", $mail_body,"", "bookings@cotrav.co","","",$voucher_file_path);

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

    private function changeOfficeStatusTaxivaxiFRROBooking()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $office_status_id = $this->_request['office_status_id'];
        $booking_comments = $this->_request['taxivaxi_comment'];

        $voucher_file_path = $this->_request['booking_email'];

        mysqli_query($this->db, "INSERT INTO frro_bookings_action_logs (booking_id,action,action_date,action_comment,user_id,user_type) VALUES ('$booking_id', 'Reply On Office Status', now(),'$booking_comments','$admin_id', '10')");
        $booking_status_id = mysqli_insert_id($this->db);

        $query = mysqli_query($this->db, "UPDATE frro_booking_office_status_details set taxivaxi_doc = '$voucher_file_path', taxivaxi_comment = '$booking_comments' where id = '$office_status_id'");

        if (! $booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, 
					u.user_cid, rt.name `request_type_name`, c.name `city`, fs.status `frro_status_string`
					from frro_bookings `b`
					left join frro_request_types `rt` ON rt.id = b.request_type
					left join cities `c` ON c.id = b.city_id
					left join frro_status `fs` ON fs.id = b.frro_status
					left join users `u` on b.user_id = u.id
					left join subgroups `sg` on b.subgroup_id = sg.id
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

            $mail_body = $mail_body = frroOfficeStatusChange($booking_details, $booking_comments, $oes, 'spoc');

            $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | FRRO Office Status Reply", $mail_body,"", "bookings@cotrav.co","","",$voucher_file_path);
            // Email to Employee
            foreach ($oes as $oe) {
                $mail_body = frroOfficeStatusChange($booking_details, $booking_comments, $oes, 'oe', $oe["people_name"]);
                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | FRRO Office Status Reply", $mail_body,"", "bookings@cotrav.co","","",$voucher_file_path);
            }

            $response = array(
                'success' => "1",
                'error' => 'Mail Sent Successfully'
            );
            $this->response($this->json($response), 200);
        }
    }

    public function checkAdmin($token_id)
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
            $sql = mysqli_query($this->db, "select al.admin_id,al.id `admin_login_id` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $admin = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $admin['admin_id'];
                // return $admin_id;
                return $admin;
            } else {
                $response = array(
                    'success' => "0",
                    'error' => "Access Token Invalid"
                );
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkEmployee($token_id)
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
            $sql = mysqli_query($this->db, "select user_id from users_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['user_id'];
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

    public function checkApprover($token_id)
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
            $sql = mysqli_query($this->db, "SELECT 
                            approver_id from flight_approver_access_tokens
                            where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['approver_id'];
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
                $user = mysqli_fetch_array($sql);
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

    public function checkAuthone($token_id)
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
            $sql = mysqli_query($this->db, "SELECT
				subgroup_authenticater_id from subgroup_authenticater_acess_tokens
			where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['subgroup_authenticater_id'];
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
    
    
    private function getAuthFRROBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $request_type = $this->_request['request_type'];
        $request_status = $this->_request['request_status'];

        try {
            $query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, 
			p.people_name `employee_name`, p.people_cid employee_cid, p.people_contact `employee_contact`, p.people_email `employee_email`, p.visa_expiry_date emp_visa_expiry_date, 
			c.name `city`, fs.status `frro_status_string`
                        from frro_bookings `b`
                        left join cities `c` ON b.city_id = c.id
                        left join frro_request_types `rt` ON rt.id = b.request_type
                        left join frro_status `fs` ON fs.id = b.frro_status
                        left join people_frro_bookings `pb` ON pb.booking_id = b.id
                        left join people `p` ON pb.people_id = p.id
                        left join users `u` on b.user_id = u.id
                        left join subgroups `sg` on b.subgroup_id = sg.id
                        left join `groups` `g` on b.group_id = g.id
                        where b.subgroup_id in (select subgroup_id from subgroup_authenticater where id = '$auth_id')";

            
            if ($request_type) {
                $query .= " and b.request_type = '$request_type'";
            }
            if ($request_status) {
                $query .= " and b.frro_status = '$request_status'";
            }
            if ($is_invoice) {
                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";
            }
            $query .= " order by b.id asc";
            $sql = mysqli_query($this->db, $query);
            $i = 1;
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['Sr. No'] = $i;
                    $rlt2['Request ID'] = $rlt['reference_no'];
                    $rlt2['Initiation Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Location'] = $rlt['city'];
                    $rlt2['Emp ID'] = $rlt['employee_cid'];
                    $rlt2['Employee Name'] = $rlt['employee_name'];
                    $rlt2['Employee Contact'] = $rlt['employee_contact'];
                    $rlt2['Employee Email'] = $rlt['employee_email'];
                    $rlt2['Service Name'] = $rlt['request_type_name'];
                    
                    $check_date = date('Y-m-d', strtotime('1970-01-01'));
                    $send_date = date("Y-m-d", strtotime($rlt['emp_visa_expiry_date']));
                    if($check_date == $send_date)
                        $rlt2['VISA Exp Date'] = 'NA';
                    else
                        $rlt2['VISA Exp Date'] = explode(' ', $rlt['emp_visa_expiry_date'])[0];
                    
                    $send_date1 = date("Y-m-d", strtotime($rlt['complete_documents_received_on']));
                    if($check_date == $send_date1)
                        $rlt2['Complete Documents Received on'] = 'NA';
                    else
                        $rlt2['Complete Documents Received on'] = explode(' ', $rlt['complete_documents_received_on'])[0];
                    
                    $send_date2 = date("Y-m-d", strtotime($rlt['drafs_shared_on']));
                    if($check_date == $send_date2)
                        $rlt2['Drafs Shared on'] = 'NA';
                    else
                        $rlt2['Drafs Shared on'] = explode(' ', $rlt['drafs_shared_on'])[0];
                    
                    $send_date3 = date("Y-m-d", strtotime($rlt['letters_received_on']));
                    if($check_date == $send_date3)
                        $rlt2['Letters Received on'] = 'NA';
                    else
                        $rlt2['Letters Received on'] = explode(' ', $rlt['letters_received_on'])[0];

                    $send_date4 = date("Y-m-d", strtotime($rlt['submission_date']));
                    if($check_date == $send_date4)
                        $rlt2['Submission Date'] = 'NA';
                    else
                        $rlt2['Submission Date'] = explode(' ', $rlt['submission_date'])[0];
                    
                    $send_date5 = date("Y-m-d", strtotime($rlt['expected_date_of_completion']));
                    if($check_date == $send_date5)
                        $rlt2['Expected Date of Completion'] = 'NA';
                    else
                        $rlt2['Expected Date of Completion'] = explode(' ', $rlt['expected_date_of_completion'])[0];
                    
                    $send_date6 = date("Y-m-d", strtotime($rlt['additional_document_req']));
                    if($check_date == $send_date6)
                        $rlt2['Additional Document Request'] = 'NA';
                    else
                        $rlt2['Additional Document Request'] = explode(' ', $rlt['additional_document_req'])[0];
                    
                    $send_date7 = date("Y-m-d", strtotime($rlt['payment_request']));
                    if($check_date == $send_date7)
                        $rlt2['Payment Request'] = 'NA';
                    else
                        $rlt2['Payment Request'] = explode(' ', $rlt['payment_request'])[0];
                    
                    
                    
                    
                    $rlt2['FRRO Status'] = $rlt['frro_status_string'];
                    $rlt2['Priority Level(Normal/High'] = "High";
                    $rlt2['Remarks'] = "NA";
                    $rlt2['Remarks in Details'] = "NA";

                    array_push($result, $rlt2);
                    $i++;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result,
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

    
    private function getAdminFRROBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkAdmin($token_id);
        $admin_id = $user_id['admin_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $request_type = $this->_request['request_type'];
        $request_status = $this->_request['request_status'];

        try {
            $query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, 
			p.people_name `employee_name`, p.people_cid employee_cid, p.people_contact `employee_contact`, p.people_email `employee_email`, p.visa_expiry_date emp_visa_expiry_date, 
			c.name `city`, fs.status `frro_status_string`
                        from frro_bookings `b`
                        left join cities `c` ON b.city_id = c.id
                        left join frro_request_types `rt` ON rt.id = b.request_type
                        left join frro_status `fs` ON fs.id = b.frro_status
                        left join people_frro_bookings `pb` ON pb.booking_id = b.id
                        left join people `p` ON pb.people_id = p.id
                        left join users `u` on b.user_id = u.id
                        left join subgroups `sg` on b.subgroup_id = sg.id
                        left join `groups` `g` on b.group_id = g.id
                        where b.admin_id = '$admin_id'";

            
            if ($request_type) {
                $query .= " and b.request_type = '$request_type'";
            }
            if ($request_status) {
                $query .= " and b.frro_status = '$request_status'";
            }
            if ($is_invoice) {
                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";
            }
            $query .= " order by b.id asc";
            $sql = mysqli_query($this->db, $query);
            $i = 1;
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['Sr. No'] = $i;
                    $rlt2['Request ID'] = $rlt['reference_no'];
                    $rlt2['Initiation Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Location'] = $rlt['city'];
                    $rlt2['Emp ID'] = $rlt['employee_cid'];
                    $rlt2['Employee Name'] = $rlt['employee_name'];
                    $rlt2['Employee Contact'] = $rlt['employee_contact'];
                    $rlt2['Employee Email'] = $rlt['employee_email'];
                    $rlt2['Service Name'] = $rlt['request_type_name'];
                    
                    $check_date1 = date('Y-m-d', strtotime('1970-01-01'));
                    $check_date2 = date('Y-m-d', strtotime('0000-00-00'));
                    
                    $send_date = date("Y-m-d", strtotime($rlt['emp_visa_expiry_date']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['VISA Exp Date'] = 'NA';
                    else
                        $rlt2['VISA Exp Date'] = explode(' ', $rlt['emp_visa_expiry_date'])[0];
                    
                    $send_date = date("Y-m-d", strtotime($rlt['complete_documents_received_on']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['Complete Documents Received on'] = 'NA';
                    else
                        $rlt2['Complete Documents Received on'] = explode(' ', $rlt['complete_documents_received_on'])[0];
                    
                    $send_date = date("Y-m-d", strtotime($rlt['drafs_shared_on']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['Drafts Shared on'] = 'NA';
                    else
                        $rlt2['Drafts Shared on'] = explode(' ', $rlt['drafs_shared_on'])[0];
                    
                    $send_date = date("Y-m-d", strtotime($rlt['letters_received_on']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['Letters Received on'] = 'NA';
                    else
                        $rlt2['Letters Received on'] = explode(' ', $rlt['letters_received_on'])[0];

                    $send_date = date("Y-m-d", strtotime($rlt['submission_date']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['Submission Date'] = 'NA';
                    else
                        $rlt2['Submission Date'] = explode(' ', $rlt['submission_date'])[0];
                    
                    $send_date = date("Y-m-d", strtotime($rlt['expected_date_of_completion']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['Expected Date of Completion'] = 'NA';
                    else
                        $rlt2['Expected Date of Completion'] = explode(' ', $rlt['expected_date_of_completion'])[0];
                    
                    $send_date = date("Y-m-d", strtotime($rlt['additional_document_req']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['Additional Document Request'] = 'NA';
                    else
                        $rlt2['Additional Document Request'] = explode(' ', $rlt['additional_document_req'])[0];
                    
                    $send_date = date("Y-m-d", strtotime($rlt['payment_request']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['Payment Request'] = 'NA';
                    else
                        $rlt2['Payment Request'] = explode(' ', $rlt['payment_request'])[0];
                    
                    $send_date = date("Y-m-d", strtotime($rlt['completion_date']));
                    if($check_date1 == $send_date || $check_date2 == $send_date)
                        $rlt2['Completion Date'] = 'NA';
                    else
                        $rlt2['Completion Date'] = explode(' ', $rlt['completion_date'])[0];
                    
                    $rlt2['FRRO Status'] = $rlt['frro_status_string'];
                    $rlt2['Priority Level(Normal/High'] = "High";
                    $rlt2['Remarks'] = "NA";
                    $rlt2['Remarks in Details'] = "NA";

                    array_push($result, $rlt2);
                    $i++;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result,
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

    
    private function editFrroBooking()
    {
        $token_id = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];
        $frro_application_id = $this->_request['frro_application_id'];
        
        $drafs_shared_on = handleEmptyOrNULL($this->_request['drafs_shared_on'], 'date');
        $letters_received_on = handleEmptyOrNULL($this->_request['letters_received_on'], 'date');
        $submission_date = handleEmptyOrNULL($this->_request['submission_date'], 'date');
    	$complete_documents_received_on = handleEmptyOrNULL($this->_request['complete_documents_received_on'], 'date');    
        $expected_date_of_completion = handleEmptyOrNULL($this->_request['expected_date_of_completion'], 'date');
        $completion_date = handleEmptyOrNULL($this->_request['completion_date'], 'date');
        $additional_document_req = handleEmptyOrNULL($this->_request['additional_document_req'], 'date');
        $payment_request = handleEmptyOrNULL($this->_request['payment_request'],'date');
        
        $frro_status = $this->_request['frro_status'];
        $frro_application_id = $this->_request['frro_application_id'];
        $frro_certificate_no = $this->_request['frro_certificate_no'];
        $frro_certificate = $this->_request['frro_certificate'];
        $booking_email = $this->_request['booking_email'];
        
    
        if ($frro_status >= 3 && $frro_status <= 4)
            $tab_status = "documents-pending";
        if ($frro_status == 5)
            $tab_status = "submitted";
        if ($frro_status >= 6 && $frro_status <= 14)
            $tab_status = "under-process";
        if ($frro_status == 15)
            $tab_status = "completed";
    	if ($frro_status >= 16 && $frro_status <= 19)
            $tab_status = "cancelled";

        try {
            
            $query = mysqli_query($this->db, "UPDATE frro_bookings set frro_application_id = '$frro_application_id', booking_email = '$booking_email', frro_certificate = '$frro_certificate', expected_date_of_completion = '$expected_date_of_completion', complete_documents_received_on='$complete_documents_received_on', drafs_shared_on = '$drafs_shared_on', letters_received_on = '$letters_received_on', submission_date = '$submission_date', additional_document_req = '$additional_document_req', payment_request = '$payment_request', completion_date = '$completion_date', frro_status = '$frro_status', tab_status = '$tab_status', frro_certificate_no = '$frro_certificate_no' where id = '$booking_id'");
            
            if(mysqli_error($this->db))
            {
            	$response = array('success' => "0", 'error' => mysqli_error($this->db));
            	$this->response($this->json($response), 200);
            }
            $result = array(
                    'access_token' => $token_id,
                    'message' => "Frro Booking Updated Successfully",
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "message" => "Frro Booking Updated Successfully",
                    "response" => $result
                );
                $this->response($this->json($success), 200);
            
            
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function getEmployeeQuestionnaireDetails()
    {
        $token_id = $this->_request['access_token'];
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


    private function getFrroFeesByCorporateIdDetails()
    {
        $token_id = $this->_request['access_token'];
        $request_type = $this->_request['request_type'];
        $corporate_id = $this->_request['corporate_id'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        try {
            $query = "SELECT * FROM frro_fees_by_corporate_request_type WHERE request_type = '$request_type' and corporate_id = '$corporate_id'";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Fees' => $result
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
    
    private function viewSpocForFrro()
		{
			$token_id = $this->_request['access_token'];
			$user_type = $this->_request['user_type'];
			
			$employee_id = $this->_request['spoc_id'];

			try
			{
				$sql = mysqli_query($this->db, "SELECT p.* from people `p` left join users `u` on p.user_id = u.id where u.id = '$employee_id'");
				if(mysqli_num_rows($sql) > 0)
				{
					$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);

					$result = array('access_token' => $token_id,'Spoc'=>$result);
					$success = array('success' => "1", "error" => "","response"=>$result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No such Employee Found');
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}
                
                
    private function updateSpocDetailsFrro()
    {
        $token_id = $this->_request['access_token'];
        $request_type = $this->_request['request_type'];
        $corporate_id = $this->_request['corporate_id'];

        //$admin_id = $this->checkTaxivaxiAdmin($token_id);
        $employee_id = $this->_request['employee_id'];
        $core_employee_id = $this->_request['core_employee_id'];
        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        $people_contact = $this->_request['people_contact'];
        $designation = $this->_request['designation'];
        $home_city = mysqli_escape_string($this->db,$this->_request['home_city']);
        $home_address = mysqli_escape_string($this->db,$this->_request['home_address']);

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

        $father_name = $this->_request['father_name'];
        $mother_name = $this->_request['mother_name'];
        $spouse_name = $this->_request['spouse_name'];
        $height = $this->_request['height'];
        $relegion= $this->_request['relegion'];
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
        
        try {
            $check1="SELECT * FROM frro_questionnaire_employee_details WHERE employee_id = '$employee_id'";
            $sqlp1 = mysqli_query($this->db, $check1);
            if(mysqli_num_rows($sqlp1) > 0) {
                $update1 = "UPDATE frro_questionnaire_employee_details set father_name='$father_name',mother_name='$mother_name', spouse_name='$spouse_name' ,height='$height',relegion='$relegion'"
                        . ",outind_address='$outind_address' ,outind_city='$outind_city' ,outind_country='$outind_country' ,ind_address='$ind_address' ,ind_city='$ind_city'"
                        . ",ind_country='$ind_country' ,embarkation_place='$embarkation_place' ,embarkation_city='$embarkation_city' ,embarkation_country='$embarkation_country' ,date_of_arrival='$date_of_arrival'"
                        . ",disembarkation_place='$disembarkation_place' ,mode_of_journey='$mode_of_journey' ,trip_number='$trip_number' ,purpose_of_visit='$purpose_of_visit' ,is_military='$is_military',passport_no='$passport_no',passport_issue_date='$passport_issue_date',"
                        . "passport_expiry_date='$passport_expiry_date',visa_expiry_date='$visa_expiry_date',current_location='$current_location',current_stay_address='$current_stay_address',company_contract_expiry_date='$company_contract_expiry_date',formc_expiry_date='$formc_expiry_date',lease_status='$lease_status' where employee_id = '$employee_id'";
                mysqli_query($this->db, $update1);
            }
            else
            {
               mysqli_query($this->db, "INSERT INTO frro_questionnaire_employee_details(employee_id,father_name,mother_name,spouse_name,height,relegion,outind_address,outind_city,"
                       . "outind_country,ind_address,ind_city,ind_country,embarkation_place,embarkation_city,embarkation_country,date_of_arrival,disembarkation_place,mode_of_journey,trip_number,purpose_of_visit,is_military,passport_no,passport_issue_date,passport_expiry_date,visa_number,visa_expiry_date,current_location,current_stay_address,company_contract_expiry_date,formc_expiry_date,lease_status)"
                       . " VALUES ('$employee_id','$father_name','$mother_name','$spouse_name','$height','$relegion','$outind_address','$outind_city','$outind_country','$ind_address','$ind_city','$ind_country','$embarkation_place','$embarkation_city','$embarkation_country','$date_of_arrival',"
                       . "'$disembarkation_place','$mode_of_journey','$trip_number','$purpose_of_visit','$is_military','$passport_no','$passport_issue_date','$passport_expiry_date','$visa_number','$visa_expiry_date','$current_location','$current_stay_address','$company_contract_expiry_date','$formc_expiry_date','$lease_status')");
            }
            
            $check2="SELECT * FROM people WHERE id = '$employee_id'";
            $sqlp2 = mysqli_query($this->db, $check2);
            if(mysqli_num_rows($sqlp2) > 0) {
                $update = "UPDATE people set core_employee_id='$core_employee_id',people_cid='$people_cid',people_name='$people_name',people_email='$people_email',people_contact='$people_contact',designation='$designation',home_city='$home_city',home_address='$home_address', passport_no='$passport_no',passport_issue_date='$passport_issue_date',"
                        . "passport_expiry_date='$passport_expiry_date',visa_expiry_date='$visa_expiry_date',current_location='$current_location',current_stay_address='$current_stay_address',company_contract_expiry_date='$company_contract_expiry_date',formc_expiry_date='$formc_expiry_date',lease_status='$lease_status' where id = '$employee_id'";
                mysqli_query($this->db, $update);
            }
            

            $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $update1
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
    
    public function sendAsyncEmail($function_name,$to_email,$subject,$mail_body,$short_name,$from_email_id,$cc,$bcc,$file_path){
         $cmd = "php /home/taxivaxi/public_html/corporate/public_html/api/background_email.php "
                                    . escapeshellarg($function_name) . " "
                                    . escapeshellarg($to_email) . " "
                                    . escapeshellarg($subject) . " "
                                    . escapeshellarg(base64_encode($mail_body)) . " "
                                    . escapeshellarg($short_name) . " "
                                    . escapeshellarg(base64_encode($from_email_id)) . " "
                                    . escapeshellarg($cc) . " "
                                    . escapeshellarg($bcc) . " "
                                    . escapeshellarg($file_path);
                                
        shell_exec($cmd . " > /dev/null 2>/dev/null &");
    }

    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
}

// Initiiate Library
$api = new FRRO();
$api->processApi();

?>