<?php

error_reporting(E_ERROR | E_PARSE);


include "../common.php";
include "mail_templates.php";
include "updated_ct_mail_templates.php";
require_once("../db.php");
include "../FCM.php";
require_once("../Rest.inc.php");
// require_once('../phpMailer/class.phpmailer.php');

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/");
define("BASE_URL", "https://corporate.taxivaxi.com/");

define("TAXIVAXI_NUMBER", "7678670063, 9990045953"); //Vinod Singh and Ankit
define("TAXIVAXI_RADIO_NUMBER", "9654649395, 8788490327"); //Nitin, Jana 
define("TAXIVAXI_LOC_OT_NUMBER", "8882888775, 9560073077"); //Vinod Singh and Ankit
define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 9649874123");  //Jana and Rekha
define("TAXIVAXI_FLIGHT_NUMBER", "9654649395, 8750940991");
define("TAXIVAXI_HOTEL_NUMBER", "8800471679");  //Siddharth and Shubham for Non-TCS
define("TAXIVAXI_TCS_HOTEL_NUMBER", "8826241886, 8392889299"); //Anjasha and Deepak for TCS

define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
define("TAXIVAXI_TAXI_EMAILS", "vinod.singh@taxivaxi.com, ankitg@taxivaxi.com");
define("TAXIVAXI_BUS_TRAIN_EMAILS", "jana.shinde@taxivaxi.in, rekha.tayal@taxivaxi.com");
define("TAXIVAXI_FLIGHT_EMAILS", "flight@taxivaxi.com");
define("TAXIVAXI_HOTEL_EMAIL", "hotel@taxivaxi.com");

define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");

define('BASE_IMG_PATH', "/home3/taxivaxi/public_html/corporate/public_html/images/");
define('BASE_IMG_URL', "https://corporate.taxivaxi.com/images/");

class EMPLOYEE extends REST {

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

    //-------------------------------PROFILING------------------------------//

    public function get_co_passengers($booking_id, $people_id, $service_type) { //Get Co Passengers of the service_type Cab, Bus, Train, Hotel and Flight
        $co_passengers = array();
        $booking_table = "";
        $people_bookings_table = "";
        switch ($service_type) {
            case 'cab': {
                    $booking_table = "bookings";
                    $people_bookings_table = "people_bookings";
                    break;
                }
            case 'bus': {
                    $booking_table = 'bus_bookings';
                    $people_bookings_table = "people_bus_bookings";
                    break;
                }
            case 'train': {
                    $booking_table = 'train_bookings';
                    $people_bookings_table = "people_train_bookings";
                    break;
                }
            case 'flight': {
                    $booking_table = 'flight_bookings';
                    $people_bookings_table = "people_flight_bookings";
                    break;
                }
            case 'hotel': {
                    $booking_table = 'hotel_bookings';
                    $people_bookings_table = "people_hotel_bookings";
                    break;
                }
        }
        $query_p = "SELECT p.people_name, p.people_contact, p.people_cid, p.people_email, p.has_dummy_email FROM "
                . "people `p` INNER JOIN `$people_bookings_table` `pb` ON pb.people_id = p.id "
                . "WHERE pb.booking_id = '$booking_id' AND pb.people_id != '$people_id'";

        $sql_p = mysqli_query($this->db, $query_p);
        if (mysqli_num_rows($sql_p) > 0) {
            while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                $co_passengers[] = $rlt_p;
            }
        }

        return $co_passengers;
    }

    public function date_compare($a, $b) {
        $t1 = strtotime($a['p_date_for_sort']);
        $t2 = strtotime($b['p_date_for_sort']);
        return $t1 - $t2;
    }

    private function getBusCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required = '0') {
        if ($status_spoc == '2') {
            return 'Cancelled | SPOC';
        }
        if ($status_employee == '2') {
            return 'Cancelled | Employee';
        }
        if ($status_auth1 == '2' || $status_auth2 == '2') {
            return 'Rejected | Approver';
        }
        if ($has_multilevel_approval_required == '1' && $status_auth1 == '1' && $status_auth2 == '0') {
            return 'Pending | Approver 2';
        }
        if (($has_multilevel_approval_required == '1' && $status_auth2 == '1') || ($has_multilevel_approval_required != '1' && ($status_auth1 == '1' || $status_auth2 == '1'))) {
            return 'Approved';
        }
        return 'Approval Pending';
    }

    private function isBusFinalApproved($status_auth1, $status_auth2, $has_multilevel_approval_required = '0') {
        if ($status_auth1 == '2' || $status_auth2 == '2') {
            return false;
        }
        if ($has_multilevel_approval_required == '1') {
            return $status_auth2 == '1';
        }
        return ($status_auth1 == '1' || $status_auth2 == '1');
    }

    private function getEmployeeAppVersion() {
        $result = array('Version' => '25');
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    private function getSpocAppVersion() {
        $result = array('Version' => '44');
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    private function getApproverAppVersion() {
        $result = array('Version' => '15');
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    

    private function updateFCMRegID() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_type = $this->_request['auth_type'];

        $fcm_regid = $this->_request['fcm_regid'];

        $update_query = "";

        switch ($auth_type) {
            case 'Approver 1': {
                    $auth_id = $this->checkAuthone($token_id);
                    $update_query = "UPDATE subgroup_authenticater set fcm_regid = '$fcm_regid' WHERE id = '$auth_id'";
                    break;
                }
            case 'Approver 2': {
                    $auth_id = $this->checkAuthtwo($token_id);
                    $update_query = "UPDATE group_authenticater set fcm_regid = '$fcm_regid' WHERE id = '$auth_id'";
                    break;
                }
            case 'spoc': {
                    $auth_id = $this->checkSpoc($token_id);
                    $update_query = "UPDATE users set fcm_regid = '$fcm_regid' WHERE id = '$auth_id'";
                    break;
                }
            case 'employee': {
                    $auth_id = $this->checkEmployee($token_id);
                    $update_query = "UPDATE people set fcm_regid = '$fcm_regid' WHERE id = '$auth_id'";
                    break;
                }
            case 'agent': {
                    $auth_id = $this->checkEmployee($token_id);
                    $update_query = "UPDATE taxivaxi_admins set fcm_regid = '$fcm_regid' WHERE id = '$auth_id'";
                    break;
                }
        }

        try {
            mysqli_query($this->db, $update_query);
            $result = array('user_id' => $auth_id, 'message' => 'FCM RegID Updated Successfully');
            $result = array('access_token' => $token_id, 'user' => $result);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }



    //Employee App
    private function employeeLogin() {
    
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }
        
        $people_email = $this->_request['email'];
        
        $password = $this->_request['password'];
        
        if(!empty($password)){
            $enc_pwd = md5($password);
        }else{
            $enc_pwd = '';
        }
        
        
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));
        
        $validation_code = mt_rand(1000, 9999);
        
        //Temporary
        // $validation_code = 1234;
        if($people_email == 'priya@themancompany.com')
            $validation_code = 1234;
        
        $result = array();

        $encrypted_validation_code = $this->encryptValidationCode($validation_code);
    
        try {
        // Input validations
        
            if (!empty($people_email) and !empty($password)) {
                $query = "SELECT * from people where people_email = '$people_email' AND employee_password = '$enc_pwd' AND is_active = 1
                LIMIT 1";
                
                // echo $query;die;
                $sql = mysqli_query($this->db, $query);
                
                if (mysqli_num_rows($sql) == 0) {
                    $querys = "SELECT * from users where username = '$people_email' AND password = '$enc_pwd' AND status = 1 LIMIT 1";
                    $sqls = mysqli_query($this->db, $querys);
                    if (mysqli_num_rows($sqls) == 0) {
                        $query1 = "SELECT * from subgroup_authenticater where email = '$people_email' AND password = '$enc_pwd'  LIMIT 1";
                        $sql1 = mysqli_query($this->db, $query1);
                        if (mysqli_num_rows($sql1) == 0) {
                            $query2 = "SELECT * from group_authenticater where email = '$people_email' AND password = '$enc_pwd'  LIMIT 1";
                            $sql2 = mysqli_query($this->db, $query2);
                            if (mysqli_num_rows($sql2) == 0) {
                                $querya = "SELECT * from admin_logins where email = '$people_email' AND password = '$enc_pwd'  LIMIT 1";
                                $sqla = mysqli_query($this->db, $querya);
                                if (mysqli_num_rows($sqla) == 0) {
                                    $response = array('success' => "0", "error" => "Invalid Email or Password");
                                    $this->response($this->json($response), 200);
                                }
                            }
                        }
                    }
                }
                
            }
        
            if (!empty($people_email)) {
                if (filter_var($people_email, FILTER_VALIDATE_EMAIL)) {
                    $sql = mysqli_query($this->db, "SELECT p.*,
                    COALESCE(atc.header_bg_color, default_atc.header_bg_color) AS header_bg_color,
                    COALESCE(atc.header_hover_color, default_atc.header_hover_color) AS header_hover_color,
                    COALESCE(atc.header_text_color, default_atc.header_text_color) AS header_text_color,
                    COALESCE(atc.body_main_color, default_atc.body_main_color) AS body_main_color,
                    COALESCE(atc.body_hover_color, default_atc.body_hover_color) AS body_hover_color,
                    COALESCE(atc.body_text_color, default_atc.body_text_color) AS body_text_color,
                    COALESCE(atc.body_text_color_2, default_atc.body_text_color_2) AS body_text_color_2,
                    COALESCE(atc.footer_main_color, default_atc.footer_main_color) AS footer_main_color,
                    COALESCE(atc.footer_text_color, default_atc.footer_text_color) AS footer_text_color,
                    COALESCE(atc.footer_text_color_2, default_atc.footer_text_color_2) AS footer_text_color_2,
                    COALESCE(atc.pie_shade_1, default_atc.pie_shade_1) AS pie_shade_1,
                    COALESCE(atc.pie_shade_2, default_atc.pie_shade_2) AS pie_shade_2,
                    COALESCE(atc.pie_shade_3, default_atc.pie_shade_3) AS pie_shade_3,
                    COALESCE(atc.pie_shade_4, default_atc.pie_shade_4) AS pie_shade_4,
                    COALESCE(atc.pie_shade_5, default_atc.pie_shade_5) AS pie_shade_5,
                    
                    COALESCE(atc.font_family, default_atc.font_family) AS font_family,
                    COALESCE(atc.custom_font_path, default_atc.custom_font_path) AS custom_font_path,
                    COALESCE(atc.client_name, default_atc.client_name) AS client_name,
                    COALESCE(atc.card_bg_color, default_atc.card_bg_color) AS card_bg_color,
                    COALESCE(atc.fav_icon, default_atc.fav_icon) AS fav_icon,
                    
                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,
                    d.name as designation_name,b.band_name,u.id spoc_id,sg.id subgroup_id,g.id group_id,a.id
                    admin_id,a.has_assessment_codes, u.user_cid `spoc_empid`,a.has_project_code,
                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,u.email `spoc_email`,sg.subgroup_name `subgroup_name`,
                    g.group_name `group_name`, a.corporate_name,a.has_auth_level,a.has_multilevel_approval_required,
                    a.corporate_code,a.website_logo,a.has_reporting_manager,a.has_trip_booking_access,
                    sga.name as approver1_name,ga.name as approver2_name,sga.email as approver1_email,ga.email as
                    approver2_email,sga.contact_no as approver1_contact,ga.contact_no as approver2_contact,a.show_ticket_price,a.billing_date_basis,a.hotel_service_date_basis,a.has_contractual_hotels,
                    a.has_earned_details,a.policy_note,a.is_payment_required
                    from people `p`
                    INNER join users `u` on p.user_id = u.id
                    INNER join subgroups `sg` on p.subgroup_id = sg.id
                    INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join `groups` `g` on p.group_id = g.id
                    INNER join group_authenticater `ga` on ga.id = g.authenticater_id
                    INNER join admins `a` on p.admin_id = a.id
                    left join admin_theme_customize `atc` on atc.admin_id = a.id
                    LEFT JOIN admin_theme_customize default_atc ON default_atc.admin_id = 0
                    left join admin_email_customize `aec` on aec.admin_id = a.id
                    LEFT JOIN admin_email_customize default_aec ON default_aec.admin_id = 0
                    left join designations `d` on p.designation = d.id
                    left join bands `b` on d.band_id = b.id
                    where p.people_email = '$people_email' and p.is_active = 1 and p.is_deleted = 0 LIMIT 1");
        
                    if (mysqli_num_rows($sql) > 0)
                    {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $people_id = $rlt['id'];
                        $rlt2['emp_id'] = $rlt['id'];
                        $rlt2['employee_id'] = $rlt['people_cid'];
                        $rlt2['employee_name'] = $rlt['people_name'];
                        $rlt2['employee_contact'] = $rlt['people_contact'];
                        $rlt2['employee_email'] = $rlt['people_email'];
                        $rlt2['subgroup_name'] = $rlt['subgroup_name'];
                        $rlt2['group_name'] = $rlt['group_name'];
                        $rlt2['corporate_name'] = $rlt['corporate_name'];
                        $rlt2['corporate_code'] = $rlt['corporate_code'];
                        //$rlt2['validation_code'] = $validation_code;
                        $rlt2['is_frro'] = $rlt['is_frro'];
                        $rlt2['admin_id'] = $rlt['admin_id'];
                        $rlt2['has_assessment_codes'] = $rlt['has_assessment_codes'];
                        $rlt2['has_project_code'] = $rlt['has_project_code'];
                        $rlt2['has_auth_level'] = $rlt['has_auth_level'];
                        $rlt2['has_multilevel_approval_required'] = isset($rlt['has_multilevel_approval_required']) ? $rlt['has_multilevel_approval_required'] : '0';
                        $rlt2['spoc_id'] = $rlt['spoc_id'];
                        $rlt2['group_id'] = $rlt['group_id'];
                        $rlt2['subgroup_id'] = $rlt['subgroup_id'];
                        $rlt2['user_type'] = 'employee';
                        $rlt2['designation'] = $rlt['designation_name'];
                        $rlt2['band_name'] = $rlt['band_name'];
                        $rlt2['has_reporting_manager'] = $rlt['has_reporting_manager'];
                        $rlt2['gender'] = $rlt['gender'];
                        $rlt2['department'] = $rlt['department'];
                        $rlt2['has_trip_booking_access'] = $rlt['has_trip_booking_access'];
                        $rlt2['customer_care'] = $rlt['customer_care'];
                        $rlt2['user_manual'] = $rlt['user_manual'];
                        $rlt2['disclaimer'] = $rlt['disclaimer'];
                        $rlt2['terms_conditions'] = $rlt['terms_conditions'];
                        $rlt2['relationalship_manager'] = $rlt['relationalship_manager'];
                        $rlt2['faq'] = $rlt['faq'];
                        $rlt2['privacy_policy'] = $rlt['privacy_policy'];
                        $rlt2['policy_note'] = $rlt['policy_note'];
                        $rlt2['is_payment_required'] = $rlt['is_payment_required'];
                        
                        $rlt2['approver1_name'] = $rlt['approver1_name'];
                        $rlt2['approver1_email'] = $rlt['approver1_email'];
                        $rlt2['approver1_contact'] = $rlt['approver1_contact'];
                        $rlt2['approver2_name'] = $rlt['approver2_name'];
                        $rlt2['approver2_email'] = $rlt['approver2_email'];
                        $rlt2['approver2_contact'] = $rlt['approver2_contact'];
                        $rlt2['has_sbt_access'] = $rlt['has_sbt_access'];
                        $rlt2['has_sbt_approval_needed'] = $rlt['has_sbt_approval_needed'];
                        $rlt2['has_contractual_hotels'] = $rlt['has_contractual_hotels'];
                        $rlt2['has_earned_details'] = $rlt['has_earned_details'];
                        $rlt2['has_flight_option_approval_access'] = $rlt['has_flight_option_approval_access'];
        
                        $rlt2['colors'] = array(
                            'header' => array(
                            'Background-color' => $rlt['header_bg_color'],
                            'hover-color' => $rlt['header_hover_color'],
                            'textColor' => $rlt['header_text_color'],
                            'table_header_color' => $rlt['table_header_color'],
                            'fav_icon' => $rlt['fav_icon']
                            ),
                            'Body' => array(
                            'main color' => $rlt['body_main_color'],
                            'Hover-color' => $rlt['body_hover_color'],
                            'textColor' => $rlt['body_text_color'],
                            'textColor2' => $rlt['body_text_color_2']
                            ),
                            'footerContent' => array(
                            'mainColor' => $rlt['footer_main_color'],
                            'textColor' => $rlt['footer_text_color'],
                            'textColor2' => $rlt['footer_text_color_2']
                            ),
                            'Pie_chart_color' => array(
                            'shadeColor1' => $rlt['pie_shade_1'],
                            'shadeColor2' => $rlt['pie_shade_2'],
                            'shadeColor3' => $rlt['pie_shade_3'],
                            'shadeColor4' => $rlt['pie_shade_4'],
                            'shadeColor5' => $rlt['pie_shade_5']
                            )
                        );
                        
                        
                        
                        
                        $rlt2['font_family'] = $rlt['font_family'];
                        $rlt2['custom_font_path'] = $rlt['custom_font_path'];
                        $rlt2['client_name'] = $rlt['client_name'];
                        
                        $rlt2['card_bg_color'] = $rlt['card_bg_color'];
                        $rlt2['website_logo'] = $rlt['website_logo'];
                        $rlt2['show_ticket_price'] = $rlt['show_ticket_price'];
                        
                        $is_bus = 0;
                        $is_local = 0;
                        $is_hotel = 0;
                        $is_flight = 0;
                        $is_outstation = 0;
                        $is_train = 0;
                        $is_radio = 0;
                        
                        $booking_access = $rlt['has_booking_access'];
                        if($booking_access){
                            $booking_access_arrays = explode(',', $booking_access);
        
        
                            if (in_array('4', $booking_access_arrays)) {
                                $is_bus = 1;
                            }
                            
                            if (in_array('2', $booking_access_arrays)) {
                                $is_local = 1;
                            }
                            
                            if (in_array('6', $booking_access_arrays)) {
                                $is_hotel = 1;
                            }
                            
                            if (in_array('7', $booking_access_arrays)) {
                                $is_flight = 1;
                            }
                            
                            if (in_array('3', $booking_access_arrays)) {
                                $is_outstation = 1;
                            }
                            
                            if (in_array('5', $booking_access_arrays)) {
                                $is_train = 1;
                            }
                            
                            if (in_array('1', $booking_access_arrays)) {
                                $is_radio = 1;
                            }
        
        
                        }
                        $rlt2['is_bus'] = $is_bus;
                        $rlt2['is_local'] = $is_local;
                        $rlt2['is_hotel'] = $is_hotel;
                        $rlt2['is_flight'] = $is_flight;
                        $rlt2['is_outstation'] = $is_outstation;
                        $rlt2['is_train'] = $is_train;
                        $rlt2['is_radio'] = $is_radio;
                        
                        
                        $querybudget = "SELECT
                        d.name AS designation_name,
                        b.band_name,
                        bbp.max_budget AS bus_budget,
                        fbp.max_budget AS flight_budget,
                        trbp.max_budget AS train_budget,
                        tbp.max_budget AS taxi_budget,
                        hbp.max_budget AS hotel_budget
                        FROM people p
                        LEFT JOIN designations d ON d.id = p.designation
                        LEFT JOIN bands b ON b.id = d.band_id
                        LEFT JOIN bus_budget_policies bbp ON bbp.band_id = d.band_id
                        LEFT JOIN flight_budget_policies fbp ON fbp.band_id = d.band_id
                        LEFT JOIN train_budget_policies trbp ON trbp.band_id = d.band_id
                        LEFT JOIN taxi_budget_policies tbp ON tbp.band_id = d.band_id
                        LEFT JOIN hotel_budget_policies hbp ON hbp.band_id = d.band_id
                        WHERE p.id = '$people_id'
                        AND bbp.admin_id = p.admin_id
                        AND fbp.admin_id = p.admin_id
                        AND hbp.admin_id = p.admin_id
                        AND trbp.admin_id = p.admin_id
                        AND tbp.admin_id = p.admin_id
                        ";
                        
                        $sqlbudget = mysqli_query($this->db, $querybudget);
                        $rltbudget = mysqli_fetch_array($sqlbudget, MYSQLI_ASSOC);
                        
                        $rlt2['bus_budget'] = $rltbudget['bus_budget'];
                        $rlt2['flight_budget'] = $rltbudget['flight_budget'];
                        $rlt2['train_budget'] = $rltbudget['train_budget'];
                        $rlt2['taxi_budget'] = $rltbudget['taxi_budget'];
                        $rlt2['hotel_budget'] = $rltbudget['hotel_budget'];
                        
                        $spoc_details['spoc_empid'] = $rlt['spoc_empid'];
                        $spoc_details['spoc_name'] = $rlt['spoc_name'];
                        $spoc_details['spoc_contact'] = $rlt['spoc_contact'];
                        $spoc_details['spoc_email'] = $rlt['spoc_email'];
                        
                        $rlt2['spoc_details'] = $spoc_details;
        
        
        
                        /* $taxivaxi_numbers['04:00:00-11:59:59'] = array("9881102875","9004850047");
                        $taxivaxi_numbers['12:00:00-19:59:59'] = array("8860375872","9004850047");
                        $taxivaxi_numbers['20:00:00-03:59:59'] = array("8860375872","9004850047");
                        
                        $rlt2['taxivaxi_numbers'] = $taxivaxi_numbers; */
                        
                        $rlt2['taxivaxi_numbers'] = TAXIVAXI_NUMBER;
                        $rlt2['access_token'] = $token;
                        
                        //Insert Access Token
                        mysqli_query($this->db, "INSERT INTO people_access_tokens (people_id,access_token) VALUES ('$people_id','$token')");
                        
                        
                        
                        $spoc_details = $this->getSPOCDetailsByEmailID($people_email,$enc_pwd,1);
                        $approver1_details = $this->getApprover1DetailsByEmailID($people_email,$enc_pwd,1);
                        $approver2_details = $this->getApprover2DetailsByEmailID($people_email,$enc_pwd,1);
                        $admin_details = $this->getAdminDetailsByEmailID($people_email,$enc_pwd,1);
                        
                        if($approver2_details['employee_email'] != $approver1_details['employee_email']){
                            $result = array('access_token' => $token, 'validation_code' => $encrypted_validation_code, 'Employee' => $rlt2, 'SPOC' =>
                            $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => $approver2_details, 'Admin' => $admin_details);
                        }else{
                            $result = array('access_token' => $token, 'validation_code' => $encrypted_validation_code, 'Employee' => $rlt2, 'SPOC' =>
                            $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => array(), 'Admin' => $admin_details);
                        }
        
        
        
                    }
                    else
                    {
                        $spoc_details = $this->getSPOCDetailsByEmailID($people_email,$enc_pwd,1);
                        $approver1_details = $this->getApprover1DetailsByEmailID($people_email,$enc_pwd,1);
                        $approver2_details = $this->getApprover2DetailsByEmailID($people_email,$enc_pwd,1);
                        $admin_details = $this->getAdminDetailsByEmailID($people_email,$enc_pwd,1);
        
                        if(count($spoc_details) == 0 && count($approver1_details) == 0 && count($approver2_details) == 0 &&
                        count($admin_details) == 0)
                        {
                            $response = array('success' => "0", "error" => "Email Not Found. Please contact your Admin/SPOC.");
                            $this->response($this->json($response), 200);
                        }
                        
                        
                        if($approver2_details['employee_email'] != $approver1_details['employee_email']){
                            $result = array('access_token' => null, 'validation_code' => $encrypted_validation_code, 'Employee' => array(), 'SPOC' =>
                            $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => $approver2_details, 'Admin' => $admin_details);
                        }else{
                            $result = array('access_token' => null, 'validation_code' => $encrypted_validation_code, 'Employee' => array(), 'SPOC' =>
                            $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => array(), 'Admin' => $admin_details);
                        }
                        
        
        
                    }
        
                    //Mail to Employee
                    
                    if (!empty($people_email) and empty($password)) {
        
                        if(count($spoc_details) > 0){
                            $email_content_details = $this->getEmailContentData($spoc_details['admin_id'],'');

                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $spoc_details['employee_name'] . ",<br><br>Welcome to
                            $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on
                            $short_name Portal.<br><br>Regards,<br>$regards Team";
                           $t= $this->sendAsyncEmail("sendCotravCustomizeEmail",$spoc_details['employee_email'], $short_name. " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                            
                        }else if(count($approver1_details) > 0){
                            $email_content_details = $this->getEmailContentData($approver1_details['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $approver1_details['employee_name'] . ",<br><br>Welcome to
                            $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on
                            $short_name Portal.<br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$approver1_details['employee_email'], $short_name . " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                        }else if(count($approver2_details) > 0){
                            $email_content_details = $this->getEmailContentData($approver2_details['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $approver2_details['employee_name'] . ",<br><br>Welcome to
                            $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on
                            $short_name Portal.<br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$approver2_details['employee_email'] ,$short_name . " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                        }else if(count($admin_details) > 0){
                            $email_content_details = $this->getEmailContentData($admin_details['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $admin_details['employee_name'] . ",<br><br>Welcome to
                            $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on
                            $short_name Portal.<br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$admin_details['employee_email'], $short_name . " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                        }else{
                            $email_content_details = $this->getEmailContentData($rlt2['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to $short_name!!!<br><br><strong>$validation_code</strong>
                            is One Time Password to access your profile and bookings on $short_name Portal.<br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$people_email, $short_name . " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                            
                        }
        
                    }
  
                    $result['has_multilevel_approval_required'] = $this->getHasMultilevelApprovalRequiredForLoginResult($result);
                    $result['portal_menu_labels'] = $this->getPortalMenuLabelsForLoginResult($result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
        
                }
                else {
                    $response = array('success' => "0", "error" => "Invalid Email");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", "error" => "Please Enter Email ID");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }
        
        // If invalid inputs "Bad Request" status message and reason
        $response = array('success' => "0", "error" => "Please Enter Email ID");
        $this->response($this->json($response), 200);
    }
    
    private function encryptValidationCode($code){
        $key = "cotrav_secret_key"; 
        $iv = substr(hash('sha256', $key), 0, 16);
        return base64_encode(openssl_encrypt($code, 'AES-256-CBC', $key, 0, $iv));
    }


    private function getSPOCDetailsByEmailID($email_id,$password,$is_people) 
    {
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $spoc_details = array();

        try 
        {
            if(!$is_people){
                if (!empty($email_id)) {
                    $query = "SELECT * from users where username = '$email_id' and status = 1 LIMIT 1";
                    $sql = mysqli_query($this->db, $query);
                        
                    if (mysqli_num_rows($sql) > 0) {
                        
                        if (!empty($email_id) and !empty($password)) {
                            $query = "SELECT * from users where username = '$email_id' AND password = '$password' AND status = 1 LIMIT 1";
                            $sql = mysqli_query($this->db, $query);
                            
                            if (mysqli_num_rows($sql) == 0) {
                                $response = array('success' => "0", "error" => "Invalid Email or Password");
                                $this->response($this->json($response), 200);
                            }
                            
                        }
                    }
                }
            }
            
                
                $sql = mysqli_query($this->db, "SELECT u.user_name as employee_name,u.*,
                    COALESCE(atc.header_bg_color, default_atc.header_bg_color) AS header_bg_color,
                    COALESCE(atc.header_hover_color, default_atc.header_hover_color) AS header_hover_color,
                    COALESCE(atc.header_text_color, default_atc.header_text_color) AS header_text_color,
                    COALESCE(atc.body_main_color, default_atc.body_main_color) AS body_main_color,
                    COALESCE(atc.body_hover_color, default_atc.body_hover_color) AS body_hover_color,
                    COALESCE(atc.body_text_color, default_atc.body_text_color) AS body_text_color,
                    COALESCE(atc.body_text_color_2, default_atc.body_text_color_2) AS body_text_color_2,
                    COALESCE(atc.footer_main_color, default_atc.footer_main_color) AS footer_main_color,
                    COALESCE(atc.footer_text_color, default_atc.footer_text_color) AS footer_text_color,
                    COALESCE(atc.footer_text_color_2, default_atc.footer_text_color_2) AS footer_text_color_2,
                    COALESCE(atc.pie_shade_1, default_atc.pie_shade_1) AS pie_shade_1,
                    COALESCE(atc.pie_shade_2, default_atc.pie_shade_2) AS pie_shade_2,
                    COALESCE(atc.pie_shade_3, default_atc.pie_shade_3) AS pie_shade_3,
                    COALESCE(atc.pie_shade_4, default_atc.pie_shade_4) AS pie_shade_4,
                    COALESCE(atc.pie_shade_5, default_atc.pie_shade_5) AS pie_shade_5,

                           COALESCE(atc.font_family, default_atc.font_family) AS font_family,
                    COALESCE(atc.custom_font_path, default_atc.custom_font_path) AS custom_font_path,
                    COALESCE(atc.client_name, default_atc.client_name) AS client_name,
                    COALESCE(atc.card_bg_color, default_atc.card_bg_color) AS card_bg_color,
                    COALESCE(atc.fav_icon, default_atc.fav_icon) AS fav_icon,

                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,a.has_project_code,
                a.corporate_name,a.website_logo, a.has_auth_level, a.has_multilevel_approval_required, a.has_assessment_codes, a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level,a.has_reporting_manager,a.has_trip_booking_access,
                sga.name as approver1_name,ga.name as approver2_name,sga.email as approver1_email,ga.email as approver2_email,sga.contact_no as approver1_contact,ga.contact_no as approver2_contact,a.show_ticket_price,a.billing_date_basis,a.hotel_service_date_basis,
                a.has_earned_details,a.has_booking_restrict_asper_policies,a.is_payment_required
                from users `u` 
                INNER join admins `a` on u.admin_id=a.id 
                INNER join subgroups `sg` on u.subgroup_id = sg.id
                INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                INNER join `groups` `g` on u.group_id = g.id
                INNER join group_authenticater `ga` on ga.id = g.authenticater_id
                left join admin_theme_customize `atc` on atc.admin_id=a.id 
                LEFT JOIN admin_theme_customize default_atc ON default_atc.admin_id = 0
                left join admin_email_customize `aec` on aec.admin_id = a.id
                LEFT JOIN admin_email_customize default_aec ON default_aec.admin_id = 0
                where u.username = '$email_id'");

                if (mysqli_num_rows($sql) > 0) 
                {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $user_id = $result['id'];

                    if ($result['status'] == '1') {
                        mysqli_query($this->db, "INSERT into users_access_tokens (user_id, access_token) VALUES ('$user_id', '$token')");
                        $result['has_multilevel_approval_required'] = isset($result['has_multilevel_approval_required']) ? $result['has_multilevel_approval_required'] : '0';
                        unset($result['has_both_approval']);
                        $result['access_token'] = $token;
                        $result['employee_contact'] = $result['user_contact'];
                        $result['employee_email'] = $result['username'];
                        $result['user_type'] = 'spoc';
                        
                        $result['colors'] = array(
                            'header' => array(
                                'Background-color' => $result['header_bg_color'],
                                'hover-color' => $result['header_hover_color'],
                                'textColor' => $result['header_text_color'],
                                'table_header_color' => $result['table_header_color'],
                                'fav_icon' => $result['fav_icon']
                            ),
                            'Body' => array(
                                'main color' => $result['body_main_color'],
                                'Hover-color' => $result['body_hover_color'],
                                'textColor' => $result['body_text_color'],
                                'textColor2' => $result['body_text_color_2']
                            ),
                            'footerContent' => array(
                                'mainColor' => $result['footer_main_color'],
                                'textColor' => $result['footer_text_color'],
                                'textColor2' => $result['footer_text_color_2']
                            ),
                            'Pie_chart_color' => array(
                                'shadeColor1' => $result['pie_shade_1'],
                                'shadeColor2' => $result['pie_shade_2'],
                                'shadeColor3' => $result['pie_shade_3'],
                                'shadeColor4' => $result['pie_shade_4'],
                                'shadeColor5' => $result['pie_shade_5']
                            )
                        );


                          $result['font_family'] = $result['font_family'];
                              $result['custom_font_path'] = $result['custom_font_path'];
                        
                    
                        $result['flight_type'] = 0;
                    

                        $queryp = "SELECT 
                            fbp.max_budget AS flight_budget,fbp.cabin_class_allowed as flight_cabin_class_allowed,fbp.trip_type as flight_type
                        FROM people p
                        INNER JOIN designations d ON d.id = p.designation
                        INNER JOIN flight_budget_policies fbp ON fbp.designation_id = d.id 
                        INNER JOIN users u ON u.id = p.user_id 
                        where u.id = '$user_id'
                        LIMIT 1";
                        $sqlp = mysqli_query($this->db, $queryp);
                            
                        if (mysqli_num_rows($sqlp) > 0) {
                            $resultp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                            $result['flight_type'] = $resultp['flight_type'];
                        }



                        $spoc_details = $result;
                    } 
                }
                return $spoc_details;
        } 
        catch (Exception $e) 
        {
            return $spoc_details;
        }
    }

private function getApprover1DetailsByEmailID($email_id,$password,$is_people) 
    {
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $user_details = array();

        try 
        {
            if(!$is_people){
                if (!empty($email_id)) {
                    $query = "SELECT * from subgroup_authenticater where email = '$email_id' LIMIT 1";
                    $sql = mysqli_query($this->db, $query);
                        
                    if (mysqli_num_rows($sql) > 0) {
                        
                        if (!empty($email_id) and !empty($password)) {
                            $query = "SELECT * from subgroup_authenticater where email = '$email_id' AND password = '$password'  LIMIT 1";
                            $sql = mysqli_query($this->db, $query);
            
                            if (mysqli_num_rows($sql) == 0) {
                                $response = array('success' => "0", "error" => "Invalid Email or Password");
                                $this->response($this->json($response), 200);
                            }
                            
                        }
                    
                    }
                }
            }
            
                
                $sql = mysqli_query($this->db, "SELECT
					sga.name as employee_name,sga.*,a.has_project_code,
					a.corporate_name,a.website_logo, a.has_assessment_codes,a.has_auth_level_after_options,a.has_multilevel_approval_required,
					g.group_name,sg.has_sbt_access,
					sg.subgroup_name,
					COALESCE(atc.header_bg_color, default_atc.header_bg_color) AS header_bg_color,
                    COALESCE(atc.header_hover_color, default_atc.header_hover_color) AS header_hover_color,
                    COALESCE(atc.header_text_color, default_atc.header_text_color) AS header_text_color,
                    COALESCE(atc.body_main_color, default_atc.body_main_color) AS body_main_color,
                    COALESCE(atc.body_hover_color, default_atc.body_hover_color) AS body_hover_color,
                    COALESCE(atc.body_text_color, default_atc.body_text_color) AS body_text_color,
                    COALESCE(atc.body_text_color_2, default_atc.body_text_color_2) AS body_text_color_2,
                    COALESCE(atc.footer_main_color, default_atc.footer_main_color) AS footer_main_color,
                    COALESCE(atc.footer_text_color, default_atc.footer_text_color) AS footer_text_color,
                    COALESCE(atc.footer_text_color_2, default_atc.footer_text_color_2) AS footer_text_color_2,
                    COALESCE(atc.pie_shade_1, default_atc.pie_shade_1) AS pie_shade_1,
                    COALESCE(atc.pie_shade_2, default_atc.pie_shade_2) AS pie_shade_2,
                    COALESCE(atc.pie_shade_3, default_atc.pie_shade_3) AS pie_shade_3,
                    COALESCE(atc.pie_shade_4, default_atc.pie_shade_4) AS pie_shade_4,
                    COALESCE(atc.pie_shade_5, default_atc.pie_shade_5) AS pie_shade_5,

                             COALESCE(atc.font_family, default_atc.font_family) AS font_family,
                    COALESCE(atc.custom_font_path, default_atc.custom_font_path) AS custom_font_path,
                    COALESCE(atc.client_name, default_atc.client_name) AS client_name,
                    COALESCE(atc.card_bg_color, default_atc.card_bg_color) AS card_bg_color,
                    COALESCE(atc.fav_icon, default_atc.fav_icon) AS fav_icon,

                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,a.has_reporting_manager,a.has_trip_booking_access,a.show_ticket_price,a.billing_date_basis,a.hotel_service_date_basis,
                    a.has_earned_details,a.is_payment_required
					from subgroup_authenticater `sga`
					left join subgroups `sg` on sga.subgroup_id = sg.id
					left join `groups` `g` on sg.group_id = g.id
					left join admins `a` on sg.admin_id = a.id
					left join admin_theme_customize `atc` on atc.admin_id = a.id 
					LEFT JOIN admin_theme_customize default_atc ON default_atc.admin_id = 0
					left join admin_email_customize `aec` on aec.admin_id = a.id
                    LEFT JOIN admin_email_customize default_aec ON default_aec.admin_id = 0
					where sga.email = '$email_id'");

                if (mysqli_num_rows($sql) > 0) 
                {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $user_id = $result['id'];

                    if ($result['status'] == '1') {
                        mysqli_query($this->db, "INSERT into subgroup_authenticater_acess_tokens (subgroup_authenticater_id, access_token) VALUES ('$user_id', '$token')");
                        $result['has_multilevel_approval_required'] = isset($result['has_multilevel_approval_required']) ? $result['has_multilevel_approval_required'] : '0';
                        unset($result['has_both_approval']);
                        $result['access_token'] = $token;
                        $result['employee_contact'] = $result['contact_no'];
                        $result['employee_email'] = $result['email'];
                        $result['user_type'] = 'approver1';
                        
                        $result['colors'] = array(
                            'header' => array(
                                'Background-color' => $result['header_bg_color'],
                                'hover-color' => $result['header_hover_color'],
                                'textColor' => $result['header_text_color'],
                                'table_header_color' => $result['table_header_color'],
                                'fav_icon' => $result['fav_icon']
                            ),
                            'Body' => array(
                                'main color' => $result['body_main_color'],
                                'Hover-color' => $result['body_hover_color'],
                                'textColor' => $result['body_text_color'],
                                'textColor2' => $result['body_text_color_2']
                            ),
                            'footerContent' => array(
                                'mainColor' => $result['footer_main_color'],
                                'textColor' => $result['footer_text_color'],
                                'textColor2' => $result['footer_text_color_2']
                            ),
                            'Pie_chart_color' => array(
                                'shadeColor1' => $result['pie_shade_1'],
                                'shadeColor2' => $result['pie_shade_2'],
                                'shadeColor3' => $result['pie_shade_3'],
                                'shadeColor4' => $result['pie_shade_4'],
                                'shadeColor5' => $result['pie_shade_5']
                            )
                        );

                                               // Font Sizes (grouped like 'colors')
                                       $result['font_family'] = $result['font_family'];
                              $result['custom_font_path'] = $result['custom_font_path'];

                        
                        $user_details = $result;
                    } 
                }
                return $user_details;
        } 
        catch (Exception $e) 
        {
            return $user_details;
        }
    }

    private function getApprover2DetailsByEmailID($email_id,$password,$is_people) 
    {
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $user_details = array();

        try 
        {
            if(!$is_people){
                if (!empty($email_id)) {
                    $query = "SELECT * from group_authenticater where email = '$email_id' LIMIT 1";
                    $sql = mysqli_query($this->db, $query);
                        
                    if (mysqli_num_rows($sql) > 0) {
                        
                        if (!empty($email_id) and !empty($password)) {
                            $query = "SELECT * from group_authenticater where email = '$email_id' AND password = '$password'  LIMIT 1";
                            $sql = mysqli_query($this->db, $query);
            
                            if (mysqli_num_rows($sql) == 0) {
                                $response = array('success' => "0", "error" => "Invalid Email or Password");
                                $this->response($this->json($response), 200);
                            }
                            
                        }
                    
                    }
                }
            }
            
            
                
                
                $sql = mysqli_query($this->db, "SELECT
					ga.name as employee_name,ga.*,a.has_project_code,
					a.corporate_name,a.website_logo, a.has_assessment_codes,a.has_auth_level_after_options,a.has_multilevel_approval_required, 
					g.group_name,g.has_sbt_access,
					COALESCE(atc.header_bg_color, default_atc.header_bg_color) AS header_bg_color,
                    COALESCE(atc.header_hover_color, default_atc.header_hover_color) AS header_hover_color,
                    COALESCE(atc.header_text_color, default_atc.header_text_color) AS header_text_color,
                    COALESCE(atc.body_main_color, default_atc.body_main_color) AS body_main_color,
                    COALESCE(atc.body_hover_color, default_atc.body_hover_color) AS body_hover_color,
                    COALESCE(atc.body_text_color, default_atc.body_text_color) AS body_text_color,
                    COALESCE(atc.body_text_color_2, default_atc.body_text_color_2) AS body_text_color_2,
                    COALESCE(atc.footer_main_color, default_atc.footer_main_color) AS footer_main_color,
                    COALESCE(atc.footer_text_color, default_atc.footer_text_color) AS footer_text_color,
                    COALESCE(atc.footer_text_color_2, default_atc.footer_text_color_2) AS footer_text_color_2,
                    COALESCE(atc.pie_shade_1, default_atc.pie_shade_1) AS pie_shade_1,
                    COALESCE(atc.pie_shade_2, default_atc.pie_shade_2) AS pie_shade_2,
                    COALESCE(atc.pie_shade_3, default_atc.pie_shade_3) AS pie_shade_3,
                    COALESCE(atc.pie_shade_4, default_atc.pie_shade_4) AS pie_shade_4,
                    COALESCE(atc.pie_shade_5, default_atc.pie_shade_5) AS pie_shade_5,

                        COALESCE(atc.font_family, default_atc.font_family) AS font_family,
                    COALESCE(atc.custom_font_path, default_atc.custom_font_path) AS custom_font_path,
                    COALESCE(atc.client_name, default_atc.client_name) AS client_name,
                    COALESCE(atc.card_bg_color, default_atc.card_bg_color) AS card_bg_color,
                    COALESCE(atc.fav_icon, default_atc.fav_icon) AS fav_icon,

                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,a.has_reporting_manager,a.has_trip_booking_access,a.show_ticket_price,a.billing_date_basis,a.hotel_service_date_basis,
                    a.has_earned_details,a.is_payment_required
					from group_authenticater `ga`
					left join `groups` `g` on ga.group_id = g.id
					left join admins `a` on g.admin_id = a.id
					left join admin_theme_customize `atc` on atc.admin_id = a.id
					LEFT JOIN admin_theme_customize default_atc ON default_atc.admin_id = 0
					left join admin_email_customize `aec` on aec.admin_id = a.id
                    LEFT JOIN admin_email_customize default_aec ON default_aec.admin_id = 0
					where ga.email = '$email_id'");

                if (mysqli_num_rows($sql) > 0) 
                {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $user_id = $result['id'];

                    if ($result['status'] == '1') {
                        mysqli_query($this->db, "INSERT into group_authenticater_access_tokens (group_authenticater_id, access_token) VALUES ('$user_id', '$token')");
                        $result['has_multilevel_approval_required'] = isset($result['has_multilevel_approval_required']) ? $result['has_multilevel_approval_required'] : '0';
                        unset($result['has_both_approval']);
                        $result['access_token'] = $token;
                        $result['employee_contact'] = $result['contact_no'];
                        $result['employee_email'] = $result['email'];
                        $result['user_type'] = 'approver2';
                        
                        $result['colors'] = array(
                            'header' => array(
                                'Background-color' => $result['header_bg_color'],
                                'hover-color' => $result['header_hover_color'],
                                'textColor' => $result['header_text_color'],
                                'table_header_color' => $result['table_header_color'],
                                'fav_icon' => $result['fav_icon']
                            ),
                            'Body' => array(
                                'main color' => $result['body_main_color'],
                                'Hover-color' => $result['body_hover_color'],
                                'textColor' => $result['body_text_color'],
                                'textColor2' => $result['body_text_color_2']
                            ),
                            'footerContent' => array(
                                'mainColor' => $result['footer_main_color'],
                                'textColor' => $result['footer_text_color'],
                                'textColor2' => $result['footer_text_color_2']
                            ),
                            'Pie_chart_color' => array(
                                'shadeColor1' => $result['pie_shade_1'],
                                'shadeColor2' => $result['pie_shade_2'],
                                'shadeColor3' => $result['pie_shade_3'],
                                'shadeColor4' => $result['pie_shade_4'],
                                'shadeColor5' => $result['pie_shade_5']
                            )
                        );

                                                // Font Sizes (grouped like 'colors')
                             $result['font_family'] = $result['font_family'];
                              $result['custom_font_path'] = $result['custom_font_path'];


                        
                        $user_details = $result;
                    } 
                }
                return $user_details;
        } 
        catch (Exception $e) 
        {
            return $user_details;
        }
    }

    private function getAdminDetailsByEmailID($email_id,$password,$is_people) 
    {
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $user_details = array();

        try 
        {
            if(!$is_people){
                if (!empty($email_id)) {
                    $query = "SELECT * from admin_logins where email = '$email_id' LIMIT 1";
                    $sql = mysqli_query($this->db, $query);
                        
                    if (mysqli_num_rows($sql) > 0) {
                        
                        if (!empty($email_id) and !empty($password)) {
                            $query = "SELECT * from admin_logins where email = '$email_id' AND password = '$password'  LIMIT 1";
                            $sql = mysqli_query($this->db, $query);
            
                            if (mysqli_num_rows($sql) == 0) {
                                $response = array('success' => "0", "error" => "Invalid Email or Password");
                                $this->response($this->json($response), 200);
                            }
                            
                        }
                    
                    }
                }
            }
            
            
                
                
                $sql = mysqli_query($this->db, "SELECT al.id `admin_login_id`,a.website_logo,al.name as employee_name,a.has_project_code,
					a.id `admin_id`, a.corporate_name,al.name `contact_name`,al.email,al.contact, al.status, a.has_assessment_codes, a.has_auth_level,a.has_multilevel_approval_required,a.has_auth_level,a.has_admin_approve,a.has_assessment_code_validity,
					COALESCE(atc.header_bg_color, default_atc.header_bg_color) AS header_bg_color,
                    COALESCE(atc.header_hover_color, default_atc.header_hover_color) AS header_hover_color,
                    COALESCE(atc.header_text_color, default_atc.header_text_color) AS header_text_color,
                    COALESCE(atc.body_main_color, default_atc.body_main_color) AS body_main_color,
                    COALESCE(atc.body_hover_color, default_atc.body_hover_color) AS body_hover_color,
                    COALESCE(atc.body_text_color, default_atc.body_text_color) AS body_text_color,
                    COALESCE(atc.body_text_color_2, default_atc.body_text_color_2) AS body_text_color_2,
                    COALESCE(atc.footer_main_color, default_atc.footer_main_color) AS footer_main_color,
                    COALESCE(atc.footer_text_color, default_atc.footer_text_color) AS footer_text_color,
                    COALESCE(atc.footer_text_color_2, default_atc.footer_text_color_2) AS footer_text_color_2,
                    COALESCE(atc.pie_shade_1, default_atc.pie_shade_1) AS pie_shade_1,
                    COALESCE(atc.pie_shade_2, default_atc.pie_shade_2) AS pie_shade_2,
                    COALESCE(atc.pie_shade_3, default_atc.pie_shade_3) AS pie_shade_3,
                    COALESCE(atc.pie_shade_4, default_atc.pie_shade_4) AS pie_shade_4,
                    COALESCE(atc.pie_shade_5, default_atc.pie_shade_5) AS pie_shade_5,


                        COALESCE(atc.font_family, default_atc.font_family) AS font_family,
                    COALESCE(atc.custom_font_path, default_atc.custom_font_path) AS custom_font_path,
                    COALESCE(atc.client_name, default_atc.client_name) AS client_name,
                    COALESCE(atc.card_bg_color, default_atc.card_bg_color) AS card_bg_color,
                    COALESCE(atc.fav_icon, default_atc.fav_icon) AS fav_icon,

                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,a.has_reporting_manager,a.has_trip_booking_access,a.has_billing_admin_auth_level,a.show_ticket_price,a.billing_date_basis,a.hotel_service_date_basis,
                    a.has_earned_details,al.has_booking_access,a.has_add_employee_access,a.is_payment_required,a.is_flight,a.is_bus,a.is_train,a.is_local,a.is_hotel,a.is_radio,a.is_outstation
					from admins `a` inner join admin_logins `al` on a.id = al.admin_id left join admin_theme_customize `atc` on atc.admin_id = a.id 
					LEFT JOIN admin_theme_customize default_atc ON default_atc.admin_id = 0
					left join admin_email_customize `aec` on aec.admin_id = a.id
                    LEFT JOIN admin_email_customize default_aec ON default_aec.admin_id = 0
					where al.email = '$email_id'");

                if (mysqli_num_rows($sql) > 0) 
                {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $user_id = $result['admin_login_id'];

                    if ($result['status'] == '1') {
                        mysqli_query($this->db, "INSERT into admins_access_tokens (admin_id, access_token) VALUES ('$user_id', '$token')");
                        $result['has_multilevel_approval_required'] = isset($result['has_multilevel_approval_required']) ? $result['has_multilevel_approval_required'] : '0';
                        unset($result['has_both_approval']);
                        $result['access_token'] = $token;
                        $result['employee_contact'] = $result['contact'];
                        $result['employee_email'] = $result['email'];
                        $result['user_type'] = 'admin';
                        
                        $result['colors'] = array(
                            'header' => array(
                                'Background-color' => $result['header_bg_color'],
                                'hover-color' => $result['header_hover_color'],
                                'textColor' => $result['header_text_color'],
                                'table_header_color' => $result['table_header_color'],
                                'fav_icon' => $result['fav_icon']
                            ),
                            'Body' => array(
                                'main color' => $result['body_main_color'],
                                'Hover-color' => $result['body_hover_color'],
                                'textColor' => $result['body_text_color'],
                                'textColor2' => $result['body_text_color_2']
                            ),
                            'footerContent' => array(
                                'mainColor' => $result['footer_main_color'],
                                'textColor' => $result['footer_text_color'],
                                'textColor2' => $result['footer_text_color_2']
                            ),
                            'Pie_chart_color' => array(
                                'shadeColor1' => $result['pie_shade_1'],
                                'shadeColor2' => $result['pie_shade_2'],
                                'shadeColor3' => $result['pie_shade_3'],
                                'shadeColor4' => $result['pie_shade_4'],
                                'shadeColor5' => $result['pie_shade_5']
                            )
                        );
                                                            // Font Sizes (grouped like 'colors')
                        $result['font_family'] = $result['font_family'];
                        $result['custom_font_path'] = $result['custom_font_path'];


                        
                        $user_details = $result;
                    } 
                }
                return $user_details;
        } 
        catch (Exception $e) 
        {
            return $user_details;
        }
    }


    public function getAllEmployeeBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token_id);
        // $people_id = '3654';

        $status = $this->_request['status']; //current, upcoming, completed
        $type = $this->_request['type']; //cab, bus

        if ($type == 'cab')
            $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`,r.package_name as rate_name,a.has_multilevel_approval_required
		from bookings `b`
		left join people_bookings `pb` on b.id = pb.booking_id
		left join user_bookings `ub` on b.id = ub.booking_id
		left join users `u` on ub.user_id = u.id
		left join rates `r` on b.rate_id = r.id
		left join admins `a` on b.admin_id = a.id
		where pb.people_id = '$people_id' order by b.pickup_datetime asc";
        else
            $query = '';


        if ($type == 'bus')
            $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`,i.ticket,a.has_multilevel_approval_required
		from bus_bookings `b`
                left join people_bus_bookings `pb` on b.id = pb.booking_id
		left join users `u` on b.user_id = u.id
		left join bus_invoice `i` on b.invoice_id = i.id
        left join admins `a` on b.admin_id = a.id
		where pb.people_id = '$people_id' order by b.date_of_journey asc";
        else
            $bus_query = '';

        $current_time = date("Y-m-d H:i:s");

        try 
        {
            $result = array();
            if($type == 'cab')
            {
                $sql = mysqli_query($this->db, $query);
                if (mysqli_num_rows($sql) > 0) {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $rlt2 = array();
                        $booking_id = $rlt['id'];
                        $rlt2['booking_id'] = $rlt['id'];
                        $rlt2['reference_no'] = $rlt['reference_no'];
                        $rlt2['created_by'] = $rlt['created_by'];
                        $rlt2['created_type'] = $rlt['created_type'];
                        $rlt2['has_multilevel_approval_required'] = isset($rlt['has_multilevel_approval_required']) ? $rlt['has_multilevel_approval_required'] : '0';
                        $rlt2['status_auth1'] = $rlt['status_auth1'];
                        $rlt2['status_auth2'] = $rlt['status_auth2'];
                        $rlt2['auth1_accept_time'] = isset($rlt['auth1_accept_time']) ? $rlt['auth1_accept_time'] : '';
                        $rlt2['auth2_accept_time'] = isset($rlt['auth2_accept_time']) ? $rlt['auth2_accept_time'] : '';
                        $rlt2['is_cancel_request_raised'] = '0';
                        $rlt2['cancel_request_raised_by_name'] = '';
                        $rlt2['cancel_request_raised_at'] = '';
                        $rlt2['cancel_request_reason'] = '';
                        $sql_cancel_request = mysqli_query($this->db, "SELECT fcr.id, fcr.reason, fcr.created_at,
                                CASE
                                    WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                    ELSE ''
                                END `requested_by_name`
                            from taxi_cancel_requests `fcr`
                            where fcr.booking_id = '$booking_id' AND fcr.request_status IN ('REQUESTED','PROCESSING')
                            ORDER BY fcr.created_at DESC LIMIT 1");
                        if ($sql_cancel_request && mysqli_num_rows($sql_cancel_request) > 0) {
                            $cancel_request = mysqli_fetch_array($sql_cancel_request, MYSQLI_ASSOC);
                            $rlt2['is_cancel_request_raised'] = '1';
                            $rlt2['cancel_request_raised_by_name'] = isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '';
                            $rlt2['cancel_request_raised_at'] = isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '';
                            $rlt2['cancel_request_reason'] = isset($cancel_request['reason']) ? $cancel_request['reason'] : '';
                        }
                        
                        $rlt2['rate_name'] = $rlt['rate_name'];
                        $rlt2['auth_accept_time'] = $rlt['approved_date'];
                        $rlt2['auth_reject_time'] = $rlt['rejected_date'];
                        $rlt2['taxivaxi_assign_time'] = $rlt['assign_date'];
                        $rlt2['taxivaxi_reject_time'] = $rlt['tv_accept_reject_date'];
                        $rlt2['taxivaxi_accept_time'] = $rlt['tv_accept_reject_date'];
                        $rlt2['spoc_cancel_time'] = $rlt['user_cancel_date'];
                        $rlt2['employee_cancel_date'] = $rlt['employee_cancel_date'];
                        
                        $status_user = $rlt['status_user'];
                        $status_employee = $rlt['status_employee'];
                        $status_auth1 = $rlt['status_auth1'];
                        $status_auth2 = $rlt['status_auth2'];
                        $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                        switch ($rlt['tour_type']) {
                            case '0': {
                                    $rlt2['tour_type'] = 'Radio';
                                    $taxi_model_name = $rlt['taxi_model_name'];
                                    $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + (8 * 60 * 60));
                                    break;
                                }
                            case '1': {
                                    $rlt2['tour_type'] = 'Local';
                                    $taxi_model_id = $rlt['taxi_model_id'];
                                    $sql2 = mysqli_query($this->db, "select name from taxi_models where id = '$taxi_model_id'");
                                    if (mysqli_num_rows($sql2) > 0) {
                                        $taxi_model = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                                        $taxi_model_name = $taxi_model['name'];
                                    }
                                    //$bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + ((intval($rlt['hours']) + 4) * 60 * 60));
                                    $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + (20 * 60 * 60));
                                    break;
                                }
                            case '2': {
                                    $rlt2['tour_type'] = 'Outstation';
                                    $taxi_model_id = $rlt['taxi_model_id'];
                                    $sql2 = mysqli_query($this->db, "select name from taxi_models where id = '$taxi_model_id'");
                                    if (mysqli_num_rows($sql2) > 0) {
                                        $taxi_model = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                                        $taxi_model_name = $taxi_model['name'];
                                    }
                                    $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + ((intval($rlt['days']) * 24) * 60 * 60));
                                    break;
                                }
                        }

                        $pk_plus_24 = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + (24 * 60 * 60));

                        $rlt2['pickup_location'] = $rlt['pickup_location'];
                        $rlt2['drop_location'] = $rlt['drop_location'];

                        $booking_date = $rlt['booking_date'];
                        $timestamp = strtotime($booking_date);
                        $nice_bdate = date('d M Y - h:i A', $timestamp);
                        $rlt2['booking_date'] = $nice_bdate;

                        $pickup_datetime = $rlt['pickup_datetime'];
                        $timestamp = strtotime($pickup_datetime);
                        $nice_pdate = date('d M Y - h:i A', $timestamp);
                        $rlt2['pickup_datetime'] = $nice_pdate;
                        $rlt2['p_date_for_sort'] = $pickup_datetime;

                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                            $rlt2['status'] = "Pending";
                        elseif ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
                            $rlt2['status'] = "Approved";
                        elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                            $rlt2['status'] = "Rejected";
                            $rlt2['rejected_by'] = "Approver";
                        }

                        if ($rlt['status_user'] == '2') {
                            $rlt2['status'] = "Rejected";
                            $rlt2['rejected_by'] = "SPOC";
                        }
                        if ($rlt['status_employee'] == '2') {
                            $rlt2['status'] = "Rejected";
                            $rlt2['rejected_by'] = "Employee";
                        }
                        if ($rlt['status_auth_taxivaxi'] == '2') {
                            $rlt2['status'] = "Rejected";
                            $rlt2['rejected_by'] = "TaxiVaxi";
                        }

                        if ($rlt2['status'] == "Rejected")
                            $rlt2['cancel_reason'] = $rlt['cancel_reason'];

                        $rlt2['booking_reason'] = $rlt['reason_booking'];

                        $rlt2['assessment_code'] = $rlt['ass_code'];

                        $co_passengers = $this->get_co_passengers($booking_id, $people_id, 'cab');
                        $rlt2['co_passengers'] = $co_passengers;

                        $spoc_details = array();
                        $spoc_details['spoc_name'] = $rlt['spoc_name'];
                        $spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
                        $spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
                        $rlt2['spoc_details'] = $spoc_details;

                        $driver_details = array();
                        $driver_details['driver_name'] = $rlt['driver_name'];
                        $driver_details['driver_contact'] = $rlt['driver_contact'];
                        $taxi_details = array();
                        $taxi_details['taxi_model_name'] = $taxi_model_name;
                        $taxi_details['taxi_reg_no'] = $rlt['taxi_reg_no'];

                        if ($rlt['is_assign'] == '1') {
                            $rlt2['is_assign'] = "1";
                        } else {
                            $rlt2['is_assign'] = "0";
                        }

                        $rlt2['driver_details'] = $driver_details;
                        $rlt2['taxi_details'] = $taxi_details;

                        if ($status == 'current') { //Active / Current Bookings
                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && strtotime($current_time) > strtotime($rlt['pickup_datetime']) && strtotime($current_time) < strtotime($bk_time)) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Assigned';
                                $rlt2['is_cancel_allowed'] = 0;
                                array_push($result, $rlt2);
                            }
                        } elseif ($status == 'upcoming') { //Upcoming Bookings
                            $f2 = 0;

                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approval Pending';
                                $rlt2['status_tv'] = 'NA';
                                $f2 = 1;
                            }

                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Pending';
                                $f2 = 1;
                            }

                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Accepted';
                                $f2 = 1;
                            }

                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time < $rlt['pickup_datetime']) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Assigned';
                                $f2 = 1;
                            }

                            if ($f2 == 1) {
                                if ($status_auth_taxivaxi == '0')
                                    $rlt2['is_cancel_allowed'] = 1;
                                else
                                    $rlt2['is_cancel_allowed'] = 0;

                                array_push($result, $rlt2);
                            }
                        } elseif ($status == 'completed') { //Old Bookings
                            $f3 = 0;

                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approval Pending';
                                $rlt2['status_tv'] = 'NA';
                                $f3 = 1;
                            }

                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Pending';
                                $f3 = 1;
                            }

                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Accepted';
                                $f3 = 1;
                            }

                            if ($status_user == '1' && $status_employee=='1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $bk_time) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Assigned';
                                $f3 = 1;
                            }

                            if ($f3 == 1) {
                                $rlt2['is_cancel_allowed'] = 0;
                                array_push($result, $rlt2);
                            }
                        } elseif ($status == 'cancelled') { //Rejected Bookings
                            $f4 = 0;

                            if ($status_user == '2') {
                                $rlt2['status_company'] = 'Cancelled | SPOC';
                                $rlt2['status_tv'] = 'NA';
                                $f4 = 1;
                            }
                            
                            if ($status_employee == '2') {
                                $rlt2['status_company'] = 'Cancelled | Employee';
                                $rlt2['status_tv'] = 'NA';
                                $f4 = 1;
                            }

                            if ($status_auth1 == '2' || $status_auth2 == '2') {
                                $rlt2['status_company'] = 'Rejected | Approver';
                                $rlt2['status_tv'] = 'NA';
                                $f4 = 1;
                            }

                            if ($status_auth_taxivaxi == '2') {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Rejected';
                                $f4 = 1;
                            }

                            if ($f4 == 1) {
                                $rlt2['is_cancel_allowed'] = 0;
                                array_push($result, $rlt2);
                            }
                        }
                    }
                }
            }

            if($type == 'bus')
            {
                $sql = mysqli_query($this->db, $bus_query);
                if (mysqli_num_rows($sql) > 0) {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $bk_time = date("Y-m-d H:i:s", strtotime($rlt['date_of_journey']) + (12 * 60 * 60));

                        $status_spoc = $rlt['status_spoc'];
                        $status_employee = $rlt['status_employee'];
                        $status_auth1 = $rlt['status_auth1'];
                        $status_auth2 = $rlt['status_auth2'];
                        $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                        $has_multilevel_approval_required = isset($rlt['has_multilevel_approval_required']) ? $rlt['has_multilevel_approval_required'] : '0';
                        $is_final_approved = $this->isBusFinalApproved($status_auth1, $status_auth2, $has_multilevel_approval_required);

                        $pk_plus_24 = date("Y-m-d H:i:s", strtotime($rlt['date_of_journey']) + (24 * 60 * 60));

                        $rlt2 = array();
                        $booking_id = $rlt['id'];
                        $rlt2['booking_id'] = $rlt['id'];
                        $rlt2['reference_no'] = $rlt['reference_no'];
                        $rlt2['tour_type'] = 'Bus';
                        $rlt2['pickup_location'] = $rlt['pickup_city'];
                        $rlt2['drop_location'] = $rlt['drop_city'];
                        $rlt2['created_by'] = $rlt['created_by'];
                        $rlt2['created_type'] = $rlt['created_type'];
                        $rlt2['is_cancel_request_raised'] = '0';
                        $rlt2['cancel_request_raised_by_name'] = '';
                        $rlt2['cancel_request_raised_at'] = '';
                        $rlt2['cancel_request_reason'] = '';
                        $sql_cancel_request = mysqli_query($this->db, "SELECT fcr.id, fcr.reason, fcr.created_at,
                                CASE
                                    WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                    ELSE ''
                                END `requested_by_name`
                            from bus_cancel_requests `fcr`
                            where fcr.booking_id = '$booking_id' AND fcr.request_status IN ('REQUESTED','PROCESSING')
                            ORDER BY fcr.created_at DESC LIMIT 1");
                        if ($sql_cancel_request && mysqli_num_rows($sql_cancel_request) > 0) {
                            $cancel_request = mysqli_fetch_array($sql_cancel_request, MYSQLI_ASSOC);
                            $rlt2['is_cancel_request_raised'] = '1';
                            $rlt2['cancel_request_raised_by_name'] = isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '';
                            $rlt2['cancel_request_raised_at'] = isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '';
                            $rlt2['cancel_request_reason'] = isset($cancel_request['reason']) ? $cancel_request['reason'] : '';
                        }
                        
                        $rlt2['pickup_datetime_taxivaxi'] = $rlt['pickup_datetime_taxivaxi'];
                        $rlt2['auth_accept_time'] = $rlt['auth_accept_time'];
                        $rlt2['auth_reject_time'] = $rlt['auth_reject_time'];
                        $rlt2['taxivaxi_assign_time'] = $rlt['taxivaxi_assign_time'];
                        $rlt2['taxivaxi_reject_time'] = $rlt['taxivaxi_reject_time'];
                        $rlt2['taxivaxi_accept_time'] = $rlt['taxivaxi_accept_time'];
                        $rlt2['spoc_cancel_time'] = $rlt['spoc_cancel_date'];
                        $rlt2['employee_cancel_date'] = $rlt['employee_cancel_date'];

                        $booking_date = $rlt['booking_datetime'];
                        $timestamp = strtotime($booking_date);
                        $nice_bdate = date('d M Y - h:i A', $timestamp);
                        $rlt2['booking_date'] = $nice_bdate;

                        $pickup_datetime = $rlt['date_of_journey'];
                        $timestamp = strtotime($pickup_datetime);
                        $nice_pdate = date('d M Y - h:i A', $timestamp);
                        $rlt2['pickup_datetime'] = $nice_pdate;
                        $rlt2['p_date_for_sort'] = $pickup_datetime;
                        $rlt2['ticket'] = $rlt['ticket'];

                        $rlt2['has_multilevel_approval_required'] = $has_multilevel_approval_required;
                        $rlt2['status_auth1'] = $status_auth1;
                        $rlt2['status_auth2'] = $status_auth2;
                        $rlt2['auth1_accept_time'] = isset($rlt['auth1_accept_time']) ? $rlt['auth1_accept_time'] : '';
                        $rlt2['auth2_accept_time'] = isset($rlt['auth2_accept_time']) ? $rlt['auth2_accept_time'] : '';
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                            $rlt2['status'] = "Pending";
                        elseif ($has_multilevel_approval_required == '1' && $rlt['status_auth1'] == '1' && $rlt['status_auth2'] == '0')
                            $rlt2['status'] = "Pending";
                        elseif ($is_final_approved)
                            $rlt2['status'] = "Approved";

                        elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                            $rlt2['status'] = "Rejected";
                            $rlt2['rejected_by'] = "Approver";
                        }

                        if ($rlt['status_spoc'] == '2') {
                            $rlt2['status'] = "Rejected";
                            $rlt2['rejected_by'] = "SPOC";
                        }
                        if ($rlt['status_employee'] == '2') {
                            $rlt2['status'] = "Rejected";
                            $rlt2['rejected_by'] = "Employee";
                        }
                        if ($rlt['status_auth_taxivaxi'] == '2') {
                            $rlt2['status'] = "Rejected";
                            $rlt2['rejected_by'] = "TaxiVaxi";
                        }

                        if ($rlt2['status'] == "Rejected")
                            $rlt2['cancel_reason'] = $rlt['cancel_reason'];

                        $rlt2['booking_reason'] = $rlt['reason_of_booking'];

                        $rlt2['assessment_code'] = $rlt['assessment_code'];

                        $co_passengers = $this->get_co_passengers($booking_id, $people_id, 'bus');
                        $rlt2['co_passengers'] = $co_passengers;

                        $spoc_details = array();
                        $spoc_details['spoc_name'] = $rlt['spoc_name'];
                        $spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
                        $spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
                        $rlt2['spoc_details'] = $spoc_details;

                        $bus_details = array();
                        $bus_details['operator_name'] = $rlt['operator_name'];
                        $bus_details['operator_contact'] = $rlt['operator_contact'];
                        $bus_details['ticket_number'] = $rlt['ticket_number'];
                        $bus_details['pnr_number'] = $rlt['pnr_number'];
                        $bus_details['seat_number'] = $rlt['seat_number'];
                        $bus_details['bus_type_allocated'] = $rlt['bus_type_allocated'];
                        $rlt2['bus_details'] = $bus_details;

                        if ($rlt['is_assign'] == "1") {
                            $rlt2['is_assign'] = "1";
                        }

                        if ($status == 'current') { //Active / Current Bookings
                            if ($status_spoc == '1' && $status_employee == '1' && $is_final_approved && $status_auth_taxivaxi == '3' && $current_time > $rlt['date_of_journey'] && $current_time < $bk_time) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Assigned';
                                $rlt2['is_cancel_allowed'] = 0;
                                array_push($result, $rlt2);
                            }
                        } elseif ($status == 'upcoming') { //Upcoming Bookings
                            $f2 = 0;

                            if ($status_spoc == '1' && $status_employee == '1' && !$is_final_approved && $status_auth1 != '2' && $status_auth2 != '2' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = $this->getBusCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);
                                $rlt2['status_tv'] = 'NA';
                                $f2 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && $is_final_approved && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Pending';
                                $f2 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && $is_final_approved && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Accepted';
                                $f2 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && $is_final_approved && $status_auth_taxivaxi == '3' && $current_time < $rlt['date_of_journey']) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Assigned';
                                $f2 = 1;
                            }

                            if ($f2 == 1) {
                                if ($status_auth_taxivaxi == '0')
                                    $rlt2['is_cancel_allowed'] = 1;
                                else
                                    $rlt2['is_cancel_allowed'] = 0;

                                array_push($result, $rlt2);
                            }
                        } elseif ($status == 'completed') { //Old Bookings
                            $f3 = 0;

                            if ($status_spoc == '1' && $status_employee == '1' && !$is_final_approved && $status_auth1 != '2' && $status_auth2 != '2' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = $this->getBusCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);
                                $rlt2['status_tv'] = 'NA';
                                $f3 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && $is_final_approved && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Pending';
                                $f3 = 1;
                            }

                            if ($status_spoc == '1'&& $status_employee == '1' && $is_final_approved && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Accepted';
                                $f3 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && $is_final_approved && $status_auth_taxivaxi == '3'  && $current_time > $bk_time) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Assigned';
                                $f3 = 1;
                            }

                            if ($f3 == 1) {
                                $rlt2['is_cancel_allowed'] = 0;
                                array_push($result, $rlt2);
                            }
                        } elseif ($status == 'cancelled') { //Rejected Bookings
                            $f4 = 0;

                            if ($status_spoc == '2') {
                                $rlt2['status_company'] = 'Cancelled | SPOC';
                                $rlt2['status_tv'] = 'NA';
                                $f4 = 1;
                            }
                            
                            if ($status_employee == '2') {
                                $rlt2['status_company'] = 'Cancelled | Employee';
                                $rlt2['status_tv'] = 'NA';
                                $f4 = 1;
                            }

                            if ($status_auth1 == '2' || $status_auth2 == '2') {
                                $rlt2['status_company'] = 'Rejected | Approver';
                                $rlt2['status_tv'] = 'NA';
                                $f4 = 1;
                            }

                            if ($status_auth_taxivaxi == '2') {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Rejected';
                                $f4 = 1;
                            }

                            if ($f4 == 1) {
                                $rlt2['is_cancel_allowed'] = 0;
                                array_push($result, $rlt2);
                            }
                        }
                    }
                }
            }
            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'access_token' => $token_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    private function addTaxiEmployeeFeedback() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];
        $comment = $this->_request['comment'];
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID not passed');
            $this->response($this->json($response), 200);
        }


        try {
            $query = mysqli_query($this->db, "UPDATE people_bookings set comment = '$comment', comment_date = now() where booking_id = '$booking_id'");

            $result = array('booking_id' => $booking_id, 'message' => 'Feedback Added Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function addTaxiBooking()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        
        $emp_id = $this->checkEmployee($token_id);
       
        
        $tour_type = intval($this->_request['tour_type']);
        $ass_code = $this->_request['ass_code'];
        $booking_datetime = $this->_request['booking_datetime'];
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $pickup_datetime = $this->_request['pickup_datetime'];
        $assessment_city = $this->_request['assessment_city'];

		if($this->_request['city_id'])
        	$city_id = $this->_request['city_id'];
		else
			$city_id = 0;
        $pickup_location = mysqli_escape_string($this->db, $this->_request['pickup_location']);
        if($this->_request['rate_id'])
        	$rate_id = $this->_request['rate_id'];
        else
        	$rate_id = 0;
        if($this->_request['taxi_type_id'])
        	$taxi_type_id = $this->_request['taxi_type_id'];
        else
        	$taxi_type_id = 1;
        $days = $this->_request['days'];
        $drop_city_name = mysqli_escape_string($this->db, $this->_request['drop_location']);
        $drop_location = mysqli_escape_string($this->db, $this->_request['drop_location']);
        $no_of_seats = intval($this->_request['no_of_seats']);
        if($this->_request['suggested_package'])
        	$suggested_package = $this->_request['suggested_package'];
        else
        	$suggested_package = '';
        $expected_hrs = 0;
        $expected_kms = 0;
        
        if($this->_request['expected_hrs'])
        	$expected_hrs = $this->_request['expected_hrs'];
        if($this->_request['expected_kms'])
        	$expected_kms = $this->_request['expected_kms'];
        if($this->_request['booking_type'])
        	$booking_type = $this->_request['booking_type'];
        else
        	$booking_type = '';

        $booking_email = $this->_request['booking_email'];
        $assistant_id = $this->_request['assistant_id'];

        $timestamp = strtotime($pickup_datetime);
        $current_timestamp = time();
        $nice_pdate = date('D, d M Y h:i A', $timestamp);

        // Get Zone
        $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name,p.cc_emails
        FROM people `p`
        INNER JOIN users `u` ON p.user_id = u.id 
        INNER JOIN admins `a` ON p.admin_id = a.id 
        left JOIN billing_entities `be` ON be.id = p.billing_entity_id  
        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$emp_id'");
        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_p['zone_name'];
        $admin_id = $rlt_p['admin_id'];
        $group_id = $rlt_p['group_id'];
        $subgroup_id = $rlt_p['subgroup_id'];
        $spoc_id = $rlt_p['user_id'];
        $has_auth_level = $rlt_p['has_auth_level'];
        $corporate_code = $rlt_p['corporate_code'];
        $notification_to_passengers = $rlt_p['notification_to_passengers'];
        $user_name = $rlt_p['user_name'];
        $user_email = $rlt_p['user_email'];
        $user_cid = $rlt_p['user_cid'];
        $user_contact = $rlt_p['user_contact'];
        $corporate_name = $rlt_p['corporate_name'];
        $people_cid = $rlt_p['people_cid'];
        $people_name = $rlt_p['people_name'];
        $people_email = $rlt_p['people_email'];
        $people_contact = $rlt_p['people_contact'];
        $sms_sender_id = $rlt_p['sms_sender_id'];
        $is_whatsapp_sent = $rlt_p['is_whatsapp_sent'];
        $is_sms_sent = $rlt_p['is_sms_sent'];
        $people_cc_emails = $rlt_p['cc_emails'];
            
        $billing_entity = $rlt_p['entity_name'];
        if($sms_sender_id=='1')
        $sms_sender_id='TXIVXI';
        else
        $sms_sender_id='COTRAV';
        
        // Assessment Date Validation for TCS for local and outstation
        if ($tour_type != '0' && $admin_id == '1') {
            $sql_ass = mysqli_query($this->db, "SELECT id from assessment_code_service_dates where is_deleted=0 AND assessment_id IN (SELECT id from assessment_codes WHERE assessment_code = '$ass_code') and DATE('$pickup_datetime') between valid_from and valid_till");
            if (! mysqli_num_rows($sql_ass)) {
                $response = array(
                    'success' => "0",
                    'error' => "Booking Not Allowed for $ass_code on $nice_pdate. Please contact your Central Admin"
                );
                $this->response($this->json($response), 200);
            }
        }
        
        

        $a_id = array();
        $a_contact = array();
        $a_name = array();
        $a_email = array();
        
        $emp_name_contact_no = ''; //Enter Employee details to show in list view

        array_push($a_id, $rlt_p['id']);
        array_push($a_name, $rlt_p['people_name']);
        array_push($a_contact, $rlt_p['people_contact']);
        array_push($a_email, $rlt_p['people_email']);
        $no_of_seats = 1;
        
       

        //$emp_name_contact_no = rtrim($emp_name_contact_no,"<br>");

        if (!$admin_id || !$subgroup_id || !$group_id || !$spoc_id) {
            $response = array(
                'success' => "0",
                'error' => 'Unexpected Error Occured!!! If problem persists, please contact TaxiVaxi Admin.'
            );
            $this->response($this->json($response), 200);
        }
        
        // Employee Validation for TCS for local and outstation
        if ($tour_type != '0' && $admin_id == '1') 
        {
        	$employee_id = $a_id[0];
        	$employee_name = $a_name[0];
        	
        	$query = "SELECT tset.* from tcs_spoc_employee_tagging `tset` INNER JOIN tcs_taxi_employees `tte` ON tset.employee_id = tte.id INNER JOIN people `p` ON p.people_cid = tte.people_cid where tset.is_expired=0 AND p.id = '$employee_id' and DATE('$pickup_datetime') between tset.tagging_start_date and tset.tagging_end_date";
        	
            $sql_ass = mysqli_query($this->db, $query);
            if (!mysqli_num_rows($sql_ass)) {
                $response = array(
                    'success' => "0",
                    'error' => "Booking Not Allowed for selected employee on $nice_pdate. Please contact your Central Admin"
                );
                $this->response($this->json($response), 200);
            }
        }

        /* $no_of_seats = 1; */
        if (! $booking_datetime)
            $booking_datetime = date('Y-m-d H:i');
        
        $booking_id = 0;
        $sms_nodes = array();

        try 
        {
            $booking_details['has_auth_level'] = $has_auth_level;
            
            $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM people WHERE id = '$emp_id'");
            $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
            $is_self_approver = $rlt_approval_check['is_self_approver'];
    
            if($is_self_approver == '1') //If Approver for himself, then no approval required
                $has_auth_level = '0';
            
            

            if ($has_auth_level == '1') 
            {
                    $auth_1_status = '0';
                    $auth_2_status = '0';
                    $auth_accept_timing = null;
            } 
            else {
                $auth_1_status = '1';
                $auth_2_status = '0';
                $auth_accept_timing = date('Y-m-d H:i', time());
            }
            
            // Add Booking
            $query = "INSERT into bookings (tour_type,city_id,pickup_location, drop_location,
			booking_date,pickup_datetime,rate_id,taxi_type_id, days,drop_city_name,created, modified,
			admin_id,group_id, subgroup_id,ass_code, reason_booking, no_of_seats,
			status_auth1, status_auth2, approved_date,assessment_city, billing_entity, taxivaxi_user_id, booking_email, 
            zone_name, booking_type, passenger_details) values
			('$tour_type','$city_id','$pickup_location','$drop_location',
			'$booking_datetime','$pickup_datetime','$rate_id','$taxi_type_id','$days','$drop_city_name',now(),now(),
			'$admin_id','$group_id', '$subgroup_id','$ass_code', '$reason_booking', '$no_of_seats',
			'$auth_1_status', '$auth_2_status', '$auth_accept_timing','$assessment_city','$billing_entity',
            '$taxivaxi_admin_id','$booking_email','$zone_name','$booking_type','$emp_name_contact_no')";

            if (! mysqli_query($this->db, $query)) {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db)
                );
                $this->response($this->json($response), 200);
            }

           
            $booking_id = mysqli_insert_id($this->db);
            
            $query = "UPDATE bookings set
	           created_by = '$emp_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
            mysqli_query($this->db, $query);
           
            $query = "INSERT into user_bookings (admin_id,group_id,subgroup_id,booking_id,user_id) values ('$admin_id','$group_id','$subgroup_id','$booking_id','$spoc_id')";
            mysqli_query($this->db, $query);

            if ($booking_id) 
            {
                $reference_no = "TV" . $corporate_code . $booking_id;

                // Add Reference No
                try 
                {
                    $query = "UPDATE bookings set
					reference_no = '$reference_no'
					where id = '$booking_id'";
                    mysqli_query($this->db, $query);

                    for ($i = 0; $i < $no_of_seats; $i ++) {
                        $eid = $a_id[$i];
                        $q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                        mysqli_query($this->db, $q);
                    }

                    if ($assistant_id != '') {
                        $no_of_seats = $no_of_seats + 1;
                        mysqli_query($this->db, "INSERT INTO people_bookings (people_id, booking_id) VALUES ('$assistant_id', '$booking_id')");
                        mysqli_query($this->db, "UPDATE bookings set no_of_seats = '$no_of_seats' where id = '$booking_id'");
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
                
                // Get package name
                $sqll = mysqli_query($this->db, "SELECT	b.*,r.package_name, tt.name `taxi_type_name` 
                from bookings `b`
                left join rates `r` on b.rate_id = r.id
                left join taxi_types `tt` on b.taxi_type_id = tt.id
                where b.id = '$booking_id'");
                $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);
                
                $booking_details = $resultl;

                // Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['reference_no'] = $reference_no;
                $booking_details['pickup_location'] = $pickup_location;
                $booking_details['pickup_datetime'] = $pickup_datetime;
                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
                if ($tour_type == '0') {
                    $booking_details['trip'] = 'Radio Taxi';
                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
                } elseif ($tour_type == '1') {
                    $booking_details['trip'] = 'Local';
                } else {
                    $booking_details['trip'] = 'Outstation';
                }
                if ($tour_type == '0') {
                    $booking_details['package'] = 'Radio';
                    $booking_details['drop_location'] = $drop_location;
                } elseif ($tour_type == '1') {
                    $booking_details['package'] = $resultl['package_name'];
                    $booking_details['drop_location'] = $drop_location;
                } else {
                    $booking_details['package'] = $days . " Days";
                    $booking_details['drop_location'] = $drop_city_name;
                }

                if ($tour_type == '0') {
                    $booking_details['taxi_type_name'] = 'Sedan';
                } else {
                    $booking_details['taxi_type_name'] = $resultl['taxi_type_name'];
                }

                // Get taxi details from taxi_model_id
                $sqll = mysqli_query($this->db, "SELECT tt.name  from bookings `b` left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id'");
                $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

                if ($tour_type == '0') {
                    $booking_details['car_type'] = 'Radio Taxi';
                } else {
                    $booking_details['car_type'] = $resultl['name'];
                }

                
                $booking_details['name'] = $user_name;
                $booking_details['email'] = $user_email;
                $booking_details['user_cid'] = $user_cid;
                $booking_details['user_contact'] = $user_contact;
                $booking_details['corporate_name'] = $corporate_name;

                $user_details .= $user_details . 'Spoc Employee Id          : ' . $user_cid . '<br>Name          : ' . $user_name . '<br>Company Name          : ' . $corporate_name . '<br>Email          : ' . $user_email . '<br><br>';
                
                $employee_details = $employee_details . 'Employee Id          : ' . $people_cid . '<br>Name          : ' . $people_name . '<br>Contact No          : ' . $people_contact . '<br>Email          : ' . $people_email . '<br><br>';
                  
                $emp_name_contact_no .= $people_name." (".$people_contact.")";
                    
                mysqli_query($this->db, "UPDATE bookings set passenger_details = '$emp_name_contact_no' where id = '$booking_id'");

                // Approver Details
			    $sqla = mysqli_query($this->db, "SELECT sa.name `approver_1`, sa.email `email_approver_1`, sa.contact_no `contact_approver_1`, sa.fcm_regid `approver1_regid`,
				ga.name `approver_2`, ga.email `email_approver_2`, b.id `bk_id`,ssi.sender_id `sms_sender_id`, a.is_sms_sent, a.is_whatsapp_sent, b.ass_code , ga.contact_no `contact_approver_2`, ga.fcm_regid `approver2_regid`
				from bookings `b` INNER JOIN subgroups `s` ON b.subgroup_id = s.id INNER JOIN subgroup_authenticater `sa` ON s.authenticater_id = sa.id 
				INNER JOIN `groups` `g` ON b.group_id = g.id INNER JOIN group_authenticater `ga` ON g.authenticater_id = ga.id INNER JOIN admins `a` on b.admin_id = a.id INNER JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id' group by b.id;");


                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                $booking_details['approver_1'] = $resulta['approver_1'];
                $booking_details['approver_2'] = $resulta['approver_2'];
                $booking_details['approver1_email'] = $resulta['email_approver_1'];
                $booking_details['approver2_email'] = $resulta['email_approver_2'];

                $oes = array();

                for($i = 0; $i < 1; $i++)
                {
                    $oes[$i]['people_name'] = $people_name;
                    $oes[$i]['people_email'] = $people_email;
                    $oes[$i]['people_contact'] = $people_contact;
                    $oes[$i]['people_cid'] = $people_cid;
                    $oes[$i]['people_cc_emails'] = $people_cc_emails;
                }
                
 
                if ($has_auth_level == '0') // Send SMS to employees if booking is not to be approved by approver
                    {
                        
                        if ($send_sms == '1' && $notification_to_passengers == '1') {
                            if ($sms_sender_id == 'TXIVXI')  //TaxiVaxi
                            {
                                $m = "Dear " . $people_name . ",\n\nBooking successfully registered with id " . $reference_no . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";
                                // sendESMS($resultt['people_contact'], $m);
                                $data['msg'] = $m;
                                $data['contact_no'] = $people_contact;
                                $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
                            }
                            // else if($sms_sender_id == '5') //Cotrav
                            // {
                            //     $template_name = "booking_received"; 
                            //     $placeholders = [
                            //         'name' => $people_name,
                            //         'reference_no' => $reference_no,
                            //     ];
                
                            //     $sms_nodes[] = [
                            //         'template_name' => $template_name,
                            //         'contact_no' => $people_contact,
                            //         'placeholders' => $placeholders
                            //     ];
                            // }

                        }
                    }
                    // else{
                    //     if ($send_sms == '1' && $notification_to_passengers == '1') {
                    //         if($sms_sender_id == '5'){
                    //             $template_name = "booking_pending_for_approval"; 
                    //             $placeholders = [
                    //                 'name' => $people_name,
                    //                 'reference_no' => $reference_no,
                    //             ];
                
                    //             $sms_nodes[] = [
                    //                 'template_name' => $template_name,
                    //                 'contact_no' => $people_contact,
                    //                 'placeholders' => $placeholders
                    //             ];
                    //         }
                    //     }
                    // }
                

                $booking_details['booking_id'] = $reference_no;

                if($sms_sender_id == 'COTRAV')
                    $email_content_details = $this->getEmailContentData($admin_id,'Taxi');
                    
                    $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Taxi',$sms_sender_id,$has_auth_level,'cab@cotrav.co','Add-Booking');
                    $to=$emailSendDetails['to'];
                    $cc_addresses = $emailSendDetails['cc_email'];

      
                if ($has_auth_level == '1') {
                    
                    if ($send_email == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                             // Communication to Approver
                            $mail_body = bookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$to, "$reference_no - New Booking " . $company_name, $mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            
                             // Communication to Approver 
                            $mail_body = ctbookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$reference_no | Taxi Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                       
                        if ($sms_sender_id == 'TXIVXI'){
                            // Send Notification
                            $notification_data = array(
                                "booking_id" => $booking_id,
                                "reference_no" => $booking_details['reference_no'],
                                "spoc_name" => $booking_details['name'],
                                "pickup_time" => date('d M Y H:i', strtotime($pickup_datetime)),
                                "pickup_from" => $pickup_location,
                                "drop_to" => $drop_location,
                                "type" => "taxi"
                            );
                            $fcm = new FCM();
                            $fcm->send_notification($resulta['approver1_regid'], $notification_data);
                            $fcm->send_notification($resulta['approver2_regid'], $notification_data);
                        }
                    }
                    
                    
                    // sms to approver 2
                    if ($send_sms == '1') 
                    {
                        if ($sms_sender_id == 'TXIVXI'){
                            // $template_name = "Taxi Booking to Approve"; 
                            // $placeholders = [
                            //     'name' => $booking_details['approver_2'],
                            //     'reference_no' => $booking_details['booking_id'],
                            //     'from' => $booking_details['name'],
                            //     'pickup_location' => $booking_details['pickup_location'],
                            //     'time' => $booking_details['pickup_datetime'],
                            //     'trip_type' => $booking_details['package'],
                            //     'taxi_type' => $booking_details['taxi_type_name'],
                            //     'number' => $booking_details['taxivaxi_number']
                            // ];
            
                            // $sms_nodes[] = [
                            //     'template_name' => $template_name,
                            //     'contact_no' => $resulta['contact_approver_2'],
                            //     'placeholders' => $placeholders
                            // ];
                            
                           

                            // $placeholders = [
                            //     'name' => $booking_details['approver_1'],
                            //     'reference_no' => $booking_details['booking_id'],
                            //     'from' => $booking_details['name'],
                            //     'pickup_location' => $booking_details['pickup_location'],
                            //     'time' => $booking_details['pickup_datetime'],
                            //     'trip_type' => $booking_details['package'],
                            //     'taxi_type' => $booking_details['taxi_type_name'],
                            //     'number' => $booking_details['taxivaxi_number']
                            // ];
            
                            // $sms_nodes[] = [
                            //     'template_name' => $template_name,
                            //     'contact_no' => $resulta['contact_approver_1'],
                            //     'placeholders' => $placeholders
                            // ];
                            
                            // //Send WhatsApp Message
                            // $approver1 = $booking_details['approver_1'];
                            
                            // $reference_no = $booking_details['booking_id'];
                            // $spoc_name = $booking_details['name'];
                            // $pickup_time = date('d M Y H:i', strtotime($pickup_datetime));
                            // $package = $booking_details['package'];
                            // $taxi_type = $booking_details['taxi_type_name'];
                            // $taxivaxi_support_no = $booking_details['support_no'];
                            
                            // $dynamicData = [$approver1, $reference_no, $spoc_name, $pickup_location, $pickup_time, $package,$taxi_type , $taxivaxi_support_no];
                            // if ($sms_sender_id == '1'){
                            //     sendWhatsappMessage('taxi_booking_to_approve', $dynamicData, '', '91'.$resulta['contact_approver_1']);
                            // }
                            
                            // $approver2 = $booking_details['approver_2'];
                            // $dynamicData = [$approver2, $reference_no, $spoc_name, $pickup_location, $pickup_time, $package,$taxi_type , $taxivaxi_support_no];
                            // if ($sms_sender_id == '1'){
                            //     sendWhatsappMessage('taxi_booking_to_approve', $dynamicData, '', '91'.$resulta['contact_approver_2']);
                            // }
                            
                            // newsmstemplatefunction($sms_nodes,'TXIVXI');
                            
                        }elseif ($sms_sender_id == 'COTRAV'){
                            $template_name = "booking_to_be_approved"; 
                            $placeholders = [
                                'name' => $booking_details['approver_1'],
                                'reference_no' => $booking_details['booking_id'],
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $resulta['contact_approver_1'],
                                'placeholders' => $placeholders
                            ];
                            $placeholders = [
                                'name' => $booking_details['approver_2'],
                                'reference_no' => $booking_details['booking_id'],
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $resulta['contact_approver_2'],
                                'placeholders' => $placeholders
                            ];
                            
                            $approver1 = $booking_details['approver_1'];
                            $approver2 = $booking_details['approver_2'];
                            $reference_no = $booking_details['booking_id'];
                            
                            $email_content_details = $this->getEmailContentData($admin_id,'Taxi');
                    
                            $regards = $email_content_details['regards'];
                            
                            if($is_whatsapp_sent){
                            
                                // $dynamicData1 = [$approver1,$reference_no,'Cab'];
                                $dynamicData1 = [$approver1,$reference_no,'Cab',$regards];
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($resulta['contact_approver_1'],'pending_booking_to_approver', $dynamicData1);
                                
                                if($resulta['contact_approver_1'] != $resulta['contact_approver_2'])
                                    // $dynamicData2 = [$approver2,$reference_no,'Cab'];
                                    $dynamicData2 = [$approver2,$reference_no,'Cab',$regards];
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($resulta['contact_approver_2'],'pending_booking_to_approver', $dynamicData2);
                                
                            }
                            
                            if($is_sms_sent){
                                newsmstemplatefunction($sms_nodes,'COTRAV');
                            }
                            
                        }
                        
                        
                        
                    }


                    // if ($sms_sender_id == '5'){
                    //     $template_name = "booking_pending_for_approval"; 
                    //     $placeholders = [
                    //         'name' => $booking_details['name'],
                    //         'reference_no' => $booking_details['booking_id'],
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['user_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    // }
                }else{
                    if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                        if ($send_email == '1' && $notification_to_passengers == '1') 
                        {
                        if ($sms_sender_id == 'TXIVXI')
                        {
                            $mail_body = bookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $people_name);
                            $this->sendAsyncEmail("sendEmail",$to, "$reference_no | New Taxi Booking | " . $corporate_name, $mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                        }
                        else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctbookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $people_name,$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$reference_no | New Taxi Booking " , $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                    }
                    }else{
                        if ($send_email == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = bookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$to, "$reference_no | New Taxi Booking | " . $corporate_name, $mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctbookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$reference_no | New Taxi Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                        
                    }
                    }
                   
                    if ($sms_sender_id == 'COTRAV'){
                        if($admin_id != '1' && $admin_id != '76')
    
                        {
    
                            $ref_no = $reference_no;
                            $dynamicData = ['cab',$ref_no];
    
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
    
                        }
                    }
                }

                
                // Send SMS
                //$this->sendMultipleRequestCurl($sms_nodes);
                
                // Send Response
                $result = array(
                    'access_token' => $token_id,
                    'Message' => "Booking $reference_no Added Successfully",
                    'BookingDetails' => $result,
                    'BookingId' => $reference_no,
                    'notification_data' => $data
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
                    'error' => 'Booking Not Added Successfully'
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
   
    public function addBusBooking() {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $sms_nodes = array();
        $user_type = $this->_request['user'];

        $auth_id = 0;
       
        $emp_id = $this->checkEmployee($token_id);

        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $pickup_city = mysqli_escape_string($this->db, $this->_request['pickup_city']);
        $drop_city = mysqli_escape_string($this->db, $this->_request['drop_city']);
        $time_range = $this->_request['time_range'];
        $age = $this->_request['age'];
        $gender = $this->_request['gender'];
        $id_proof_type = $this->_request['id_proof_type'];
        $id_proof_no = mysqli_escape_string($this->db, $this->_request['id_proof_no']);
        $pickup_datetime_from = explode("::", $time_range)[1];
        $pickup_datetime_to = explode("::", $time_range)[0];
        //$date_of_journey = explode(" ",$pickup_datetime_from)[0];
        $date_of_journey = $pickup_datetime_from;
        $bus_type_priority_1 = $this->_request['bus_type_priority_1'];
        $bus_type_priority_2 = $this->_request['bus_type_priority_2'];
        $bus_type_priority_3 = $this->_request['bus_type_priority_3'];
        $boarding_point = mysqli_escape_string($this->db, $this->_request['boarding_point']);
        $people_id = $this->_request['people_id'];
        $assessment_city = $this->_request['assessment_city'];
        
        $no_of_seats = $this->_request['no_of_seats'];
        $booking_email = $this->_request['booking_email'];
        $tr_no = $this->_request['tr_no'];
        $preferred_bus = $this->_request['preferred_bus'];
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];

        $oes = array();

        

        
        $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.has_multilevel_approval_required, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
        FROM people `p`
        INNER JOIN users `u` ON p.user_id = u.id 
        INNER JOIN admins `a` ON p.admin_id = a.id 
        left JOIN billing_entities `be` ON be.id = p.billing_entity_id 
        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$emp_id'");
        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_p['zone_name'];
        $admin_id = $rlt_p['admin_id'];
        $group_id = $rlt_p['group_id'];
        $subgroup_id = $rlt_p['subgroup_id'];
        $spoc_id = $rlt_p['user_id'];
        $has_auth_level = $rlt_p['has_auth_level'];
        $has_multilevel_approval_required = isset($rlt_p['has_multilevel_approval_required']) ? $rlt_p['has_multilevel_approval_required'] : '0';
        $corporate_code = $rlt_p['corporate_code'];
        $notification_to_passengers = $rlt_p['notification_to_passengers'];
        $user_name = $rlt_p['user_name'];
        $user_email = $rlt_p['user_email'];
        $user_cid = $rlt_p['user_cid'];
        $user_contact = $rlt_p['user_contact'];
        $corporate_name = $rlt_p['corporate_name'];
        $people_cid = $rlt_p['people_cid'];
        $people_name = $rlt_p['people_name'];
        $people_email = $rlt_p['people_email'];
        $people_contact = $rlt_p['people_contact'];
        $sms_sender_id = $rlt_p['sms_sender_id'];
        $is_whatsapp_sent = $rlt_p['is_whatsapp_sent'];
        $is_sms_sent = $rlt_p['is_sms_sent'];
        
        $billing_entity = $rlt_p['entity_name'];
        
        $a_id = array();
        $a_contact = array();
        $a_name = array();
        $a_email = array();
        
        $emp_name_contact_no = ''; //Enter Employee details to show in list view

        array_push($a_id, $rlt_p['id']);
        array_push($a_name, $rlt_p['people_name']);
        array_push($a_contact, $rlt_p['people_contact']);
        array_push($a_email, $rlt_p['people_email']);
        $no_of_seats = 1;

       
        if (strtotime($pickup_datetime_to) < strtotime($pickup_datetime_from)) {
            $response = array('success' => "0", 'error' => 'Please select proper date range. To Datetime cannot be less than From Datetime');
            $this->response($this->json($response), 200);
        }

        

        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM people WHERE id = '$emp_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';

        if ($has_auth_level == '1') {
            $auth_1_status = '0';
            $auth_2_status = '0';
            $auth_accept_time = date('Y-m-d H:i', strtotime('0000-00-00 00:00:00'));
        } else {
            $auth_1_status = '1';
            $auth_2_status = '0';
            $auth_accept_time = date('Y-m-d H:i', time());
        }

       $booking_datetime = date('Y-m-d H:i', time());

        $query11 = "INSERT into bus_bookings (admin_id, group_id, subgroup_id,
				people_id, user_id, pickup_city, drop_city, gender,
				time_range,date_of_journey,age, id_proof_type, id_proof_no, bus_type_priority_1, bus_type_priority_2, bus_type_priority_3,
				boarding_point, no_of_seats,
				assessment_code, reason_of_booking,
				booking_datetime, created, modified,
				status_auth1, status_auth2,assessment_city, billing_entity, auth_accept_time, booking_email, tr_no, preferred_bus) values ('$admin_id', '$group_id', '$subgroup_id',
				'$people_id', '$spoc_id', '$pickup_city', '$drop_city', '$gender',
				'$time_range','$date_of_journey','$age', '$id_proof_type','$id_proof_no', '$bus_type_priority_1', '$bus_type_priority_2', '$bus_type_priority_3','$boarding_point', '$no_of_seats','$ass_code', '$reason_booking','$booking_datetime', now(), now(),
				'$auth_1_status', '$auth_2_status','$assessment_city','$billing_entity', '$auth_accept_time','$booking_email','$tr_no', '$preferred_bus')";


        mysqli_query($this->db, $query11);

        $booking_id = mysqli_insert_id($this->db);
        
        $query = "UPDATE bus_bookings set
	           created_by = '$emp_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        mysqli_query($this->db, $query);

        $reference_no = "TV" . $corporate_code . "BUS" . $booking_id;
        
        try {

            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $q = "INSERT into people_bus_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q);
            }

            $query = "UPDATE bus_bookings set
	                	reference_no = '$reference_no'
	                	where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
        //$booking_details['booking_id'] = "TVTCS".$resulta['bk_id'];
        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,a.has_multilevel_approval_required from bus_bookings `b` inner join users `u` on b.user_id = u.id left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'";
        $sql = mysqli_query($this->db, $query);
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $oes[] = $rlt2;
            }
        } else {
            $response = array('success' => "0", 'error' => 'Booking Not Added');
            $this->response($this->json($response), 200);
        }
        $sql = mysqli_query($this->db, "SELECT * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = " . $booking_details['subgroup_id'] . ")");
        if (mysqli_num_rows($sql) > 0) {
            $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $booking_details['approver1_contact'] = $approver1['contact_no'];
            $booking_details['approver1_name'] = $approver1['name'];
            $booking_details['approver1_email'] = $approver1['email'];
            $booking_details['approver1_cid'] = $approver1['cid'];
        }
        $sql = mysqli_query($this->db, "SELECT * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");
        if (mysqli_num_rows($sql) > 0) {
            $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $booking_details['approver2_contact'] = $approver2['contact_no'];
            $booking_details['approver2_name'] = $approver2['name'];
            $booking_details['approver2_email'] = $approver2['email'];
            $booking_details['approver2_cid'] = $approver2['cid'];
        }
        $booking_details['booking_id'] = $booking_details['reference_no'];
        $booking_details['has_multilevel_approval_required'] = isset($booking_details['has_multilevel_approval_required']) ? $booking_details['has_multilevel_approval_required'] : $has_multilevel_approval_required;
        $ref_no = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        
        $user_details = $user_details . 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

        $employee_details = $employee_details . 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';
        // $sms_sender_id = 'COTRAV';
        //Communication to Spoc
        //$mail_body = busBookingCreated($booking_details, $user_details, $employee_details,'spoc');
        
        if ($send_email) {
            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
            
            $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,$has_auth_level,'bus-train@cotrav.co','Add-Booking');
            $to=$emailSendDetails['to'];
            $cc_addresses = $emailSendDetails['cc_email'];
            
            //sms / email to approvers
            if ($has_auth_level == '1') {      
                
                         
                if ($sms_sender_id == 'TXIVXI'){
                    // //Communication to Approver
                    $mail_body = busBookingCreatedToApprover($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$to, "New Bus Booking - $ref_no", $mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                }else if ($sms_sender_id == 'COTRAV'){
                    
                    //Communication to Approver
                    $mail_body = ctbusBookingCreatedToApprover($booking_details,'Approver 1', $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver1_email'], "$ref_no | Bus Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    if ($booking_details['approver2_email'] != $booking_details['approver1_email']) {
                        $mail_body = ctbusBookingCreatedToApprover($booking_details,'Approver 2', $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver2_email'], "$ref_no | Bus Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }
                
                if ($sms_sender_id == 'TXIVXI'){
                    // $template_name = "Bus Booking to Approve"; 
                    // $placeholders = [
                    //     'name' => $booking_details['approver2_name'],
                    //     'reference_no' => $booking_details['reference_no'],
                    //     'from_city' => $booking_details['pickup_city'],
                    //     'to_city' => $booking_details['drop_city'],
                    //     'journey_date' => $booking_details['date_of_journey'],
                    //     'bus_type' => $booking_details['bus_type_priority_1'],
                    //     'number' => TAXIVAXI_BUS_TRN_NUMBER
                    // ];
                    // $sms_nodes[] = [
                    //     'template_name' => $template_name,
                    //     'contact_no' => $booking_details['approver2_contact'],
                    //     'placeholders' => $placeholders
                    // ];

                    // $placeholders = [
                    //     'name' => $booking_details['approver1_name'],
                    //     'reference_no' => $booking_details['reference_no'],
                    //     'from_city' => $booking_details['pickup_city'],
                    //     'to_city' => $booking_details['drop_city'],
                    //     'journey_date' => $booking_details['date_of_journey'],
                    //     'bus_type' => $booking_details['bus_type_priority_1'],
                    //     'number' => TAXIVAXI_BUS_TRN_NUMBER
                    // ];
                    // $sms_nodes[] = [
                    //     'template_name' => $template_name,
                    //     'contact_no' => $booking_details['approver1_contact'],
                    //     'placeholders' => $placeholders
                    // ];
                }else if ($sms_sender_id == 'COTRAV'){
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
                    $placeholders = [
                        'name' => $booking_details['approver2_name'],
                        'reference_no' => $booking_details['reference_no'],
                    ];
    
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['approver2_contact'],
                        'placeholders' => $placeholders
                    ];
                    
                    $approver1 = $booking_details['approver1_name'];
                    $approver2 = $booking_details['approver2_name'];
                    $approver1contact = $booking_details['approver1_contact'];
                    $approver2contact = $booking_details['approver2_contact'];
                        
                    $refno = $booking_details['reference_no'];
                    
                    $regards = $email_content_details['regards'];
                    
                    if($is_whatsapp_sent){
                        
                        // $dynamicData2 = [$approver2,$refno,'Bus'];
                        $dynamicData2 = [$approver2,$refno,'Bus',$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                            
                        // $dynamicData1 = [$approver1,$refno,'Bus'];
                        if($approver2contact != $approver1contact)
                            $dynamicData1 = [$approver1,$refno,'Bus',$regards];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                        
                    }
                }
                
            } else {

                if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                   //Send Email to Employees
                    foreach ($oes as $oe) {
                        if ($send_email == 1) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = busBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "New Bus Booking - $ref_no", $mail_body,"",'bus-train@cotrav.co',"","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctbusBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Bus Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            }
                            
                        }
                    }
                }else{
                    if ($sms_sender_id == 'TXIVXI'){
                        // $mail_body = busBookingCreatedToSPOC($booking_details, $oes);
                        // $this->sendAsyncEmail("sendEmail",$booking_details['email'], "New Bus Booking - $ref_no", $mail_body,"",'bus-train@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctbusBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Bus Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }
                
                
                
            }
            if ($has_auth_level == '1') {

                if ($sms_sender_id == 'TXIVXI'){
                    //sms to spoc
                    // $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is created and sent for approval.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    // //sendESMS($booking_details['user_contact'], $m);
                    // //sms to taxivaxi
                    // $m = "New Bus Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi";
                    //sendESMS('9004850047', $m);
                }

            }

            if ($has_auth_level != '1') {

                // if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_received"; 
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
                //sms / email to TaxiVaxi
                
                if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $ref_no = $booking_details['reference_no'];
                        $dynamicData = ['bus',$ref_no];
                        
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        
                    }
                    
                }
                //$m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                if ($sms_sender_id == 'TXIVXI'){
                    // $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                    // $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, "New Bus Booking - " . $booking_details['reference_no'], $m,"",'bus-train@cotrav.co',"","","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                    $this->sendAsyncEmail("sendCotravEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking", $m,"",'bus-train@cotrav.co',"","","");
                }
                
            }
        }
        
        if($is_sms_sent){
            newsmstemplatefunction($sms_nodes,$sms_sender_id);
        }
        
        $result = array('access_token' => $token_id, 'Message' => "Booking #$ref_no Added Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    public function addTrainBooking() 
    {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $user_type = $this->_request['user'];

        $auth_id = 0;

        $emp_id = $this->checkEmployee($token_id);

        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $ass_code = $this->_request['ass_code'];
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);
        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);
        $time_range = $this->_request['time_range'];
        $pickup_datetime_from = explode("::", $time_range)[1];
        $pickup_datetime_to = explode("::", $time_range)[0];
        //$date_of_journey = explode(" ",$pickup_datetime_from)[0];
        $date_of_journey = $pickup_datetime_from;
        $sms_nodes = array();
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $coach_type_priority_1 = $this->_request['coach_type_priority_1'];
        if ($this->_request['coach_type_priority_2'])
            $coach_type_priority_2 = $this->_request['coach_type_priority_2'];
        else
            $coach_type_priority_2 = 'NA';
        if ($this->_request['coach_type_priority_3'])
            $coach_type_priority_3 = $this->_request['coach_type_priority_3'];
        else
            $coach_type_priority_3 = 'NA';

        $boarding_point = mysqli_escape_string($this->db, $this->_request['boarding_point']);
        $no_of_seats = $this->_request['no_of_seats'];
        $preferred_trains = $this->_request['preferred_trains'];
        $assessment_city = $this->_request['assessment_city'];
        $booking_email = $this->_request['booking_email'];
        
        $tr_no = $this->_request['tr_no'];
        $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
        FROM people `p`
        INNER JOIN users `u` ON p.user_id = u.id 
        INNER JOIN admins `a` ON p.admin_id = a.id 
        left JOIN billing_entities `be` ON be.id = p.billing_entity_id  
        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$emp_id'");
        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_p['zone_name'];
        $admin_id = $rlt_p['admin_id'];
        $group_id = $rlt_p['group_id'];
        $subgroup_id = $rlt_p['subgroup_id'];
        $spoc_id = $rlt_p['user_id'];
        $has_auth_level = $rlt_p['has_auth_level'];
        $corporate_code = $rlt_p['corporate_code'];
        $notification_to_passengers = $rlt_p['notification_to_passengers'];
        $user_name = $rlt_p['user_name'];
        $user_email = $rlt_p['user_email'];
        $user_cid = $rlt_p['user_cid'];
        $user_contact = $rlt_p['user_contact'];
        $corporate_name = $rlt_p['corporate_name'];
        $people_cid = $rlt_p['people_cid'];
        $people_name = $rlt_p['people_name'];
        $people_email = $rlt_p['people_email'];
        $people_contact = $rlt_p['people_contact'];
        $sms_sender_id = $rlt_p['sms_sender_id'];
        $is_whatsapp_sent = $rlt_p['is_whatsapp_sent'];
        $is_sms_sent = $rlt_p['is_sms_sent'];
        
        $billing_entity = $rlt_p['entity_name'];
        
        $a_id = array();
        $a_contact = array();
        $a_name = array();
        $a_email = array();
        
        $emp_name_contact_no = ''; //Enter Employee details to show in list view

        array_push($a_id, $rlt_p['id']);
        array_push($a_name, $rlt_p['people_name']);
        array_push($a_contact, $rlt_p['people_contact']);
        array_push($a_email, $rlt_p['people_email']);
        $no_of_seats = 1;


        if (strtotime($pickup_datetime_to) < strtotime($pickup_datetime_from)) {
            $response = array('success' => "0", 'error' => 'Please select proper date range. To Datetime cannot be less than From Datetime');
            $this->response($this->json($response), 200);
        }

        

        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM people WHERE id = '$emp_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';

        $auth_accept_timing = '0000-00-00 00:00:00';
        $booking_datetime = date('Y-m-d H:i', time());

        
        if ($has_auth_level == '1') {
            $auth_1_status = '0';
            $auth_2_status = '0';
            $auth_accept_timing = '0000-00-00 00:00:00';
        } else {
            $auth_1_status = '1';
            $auth_2_status = '0';
            if ($auth_accept_timing == '0000-00-00 00:00:00')
                $auth_accept_timing = date('Y-m-d H:i:s', time());
        }

        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];

        if (strtotime($date_of_journey) < time()) {
            $send_email = 0;
            $send_sms = 0;
        }

        $query = "INSERT into train_bookings (admin_id, group_id, subgroup_id,
				user_id, from_city, to_city, time_range,date_of_journey, coach_type_priority_1, coach_type_priority_2, coach_type_priority_3, preferred_trains, boarding_point, no_of_seats,
				assessment_code, reason_of_booking, booking_datetime, auth_accept_time, created, modified,	status_auth1, status_auth2,assessment_city, billing_entity, tr_no, taxivaxi_user_id, booking_email)
				VALUES
				('$admin_id', '$group_id', '$subgroup_id','$spoc_id', '$from_city', '$to_city', '$time_range','$date_of_journey','$coach_type_priority_1', '$coach_type_priority_2', '$coach_type_priority_3', '$preferred_trains', '$boarding_point', $no_of_seats,'$ass_code', '$reason_booking',now(), '$auth_accept_timing', now(), now(),'$auth_1_status', '$auth_2_status','$assessment_city', '$billing_entity', '$tr_no', '$auth_id', '$booking_email')";

        if (!mysqli_query($this->db, $query)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        
        $query = "UPDATE train_bookings set
	           created_by = '$emp_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        mysqli_query($this->db, $query);
            
        $reference_no = "TV" . $corporate_code . "TRN" . $booking_id;
        try {
            $query = "UPDATE train_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

        for ($i = 0; $i < $no_of_seats; $i++) 
        {
            $eid = $a_id[$i];
            $econtact = $a_contact[$i];
            $ename = $a_name[$i];
            $eemail = $a_email[$i];

            $q = "INSERT into people_train_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";

            mysqli_query($this->db, $q);
        }

        $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,a.is_email_notification_enabled
                from train_bookings `b`
				INNER join users `u` on b.user_id = u.id
				INNER join `groups` `g` on b.group_id = g.id
				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				INNER join subgroups `sg` on b.subgroup_id = sg.id
				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                INNER join admins `a` on a.id = b.admin_id
                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
				where b.id = '$booking_id'");
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_train_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $oes[] = $rlt2;
            }
        } else {
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }

        $booking_details['booking_id'] = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        $is_email_notification_enabled = $booking_details['is_email_notification_enabled'];
        $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
        $ref_no = $booking_details['reference_no'];

        
        // $sms_sender_id ='COTRAV';
        // $has_auth_level = '1';
        // $send_sms = '1';
        //Email to Employee
        if ($sms_sender_id == 'COTRAV')
        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
         
        $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Bus-Train',$sms_sender_id,$has_auth_level,'bus-train@cotrav.co','Add-Booking');
        $to=$emailSendDetails['to'];
        $cc_addresses = $emailSendDetails['cc_email'];
   
        if ($has_auth_level == '1') {

            //Communication to Approver 1 and Approver 2
            if ($send_email == 1 && (string)$is_email_notification_enabled === '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = trainBookingCreatedToApprover($booking_details, $oes);
                     $this->sendAsyncEmail("sendEmail",$to, "New Train Booking - $ref_no", $mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");

                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = cttrainBookingCreatedToApprover($booking_details, $oes,'Approver 1',$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | Train Booking Need Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                }
                
            }

            if ($send_sms == 1) {
                //sms to approver 2
                if ($sms_sender_id == 'TXIVXI'){
                    // $template_name = "Train Booking To Approve"; 
                
                   
                    // $placeholders = [
                    //     'name' => $booking_details['approver2_name'],
                    //     'reference_no' => $booking_details['reference_no'],
                    //     'from_city' => $booking_details['from_city'],
                    //     'to_city' => $booking_details['to_city'],
                    //     'date_of_journey' => $booking_details['date_of_journey'],
                    //     'taxivaxi_number' => TAXIVAXI_BUS_TRN_NUMBER
                    // ];
                    // $sms_nodes[] = [
                    //     'template_name' => $template_name,
                    //     'contact_no' => $booking_details['approver2_name'],
                    //     'placeholders' => $placeholders
                    // ];
                    
                    // //approver 1
                    // $placeholders = [
                    //     'name' => $booking_details['approver1_name'],
                    //     'reference_no' => $booking_details['reference_no'],
                    //     'from_city' => $booking_details['from_city'],
                    //     'to_city' => $booking_details['to_city'],
                    //     'date_of_journey' => $booking_details['date_of_journey'],
                    //     'taxivaxi_number' => TAXIVAXI_BUS_TRN_NUMBER
                    // ];
                    // $sms_nodes[] = [
                    //     'template_name' => $template_name,
                    //     'contact_no' => $booking_details['approver1_name'],
                    //     'placeholders' => $placeholders
                    // ];
                    
                }else if ($sms_sender_id == 'COTRAV'){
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
                    
                    //approver 1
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
                    
                    $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                    
                    $regards = $email_content_details['regards'];
                    
                    if($is_whatsapp_sent){
                    
                        // $dynamicData2 = [$approver2,$refno,'Train'];
                        $dynamicData2 = [$approver2,$refno,'Train',$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                        
                        if($approver2contact != $approver1contact)
                            // $dynamicData1 = [$approver1,$refno,'Train'];
                            $dynamicData1 = [$approver1,$refno,'Train',$regards];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                        
                    }
                    
                }                     
                
            }
        }
        else{
                if (in_array($user_type, ['Employee','employee', 'Employee (online)'])) {
                   //Send Email to Employees
                    foreach ($oes as $oe) {
                        if ($send_email == 1 && (string)$is_email_notification_enabled === '1') {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = trainBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "New Booking - $ref_no", $mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = cttrainBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Railway Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            }
                        }
                    }
                }else{
                    if ($send_email == '1' && (string)$is_email_notification_enabled === '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            // $mail_body = trainBookingCreatedToSPOC($booking_details, $oes);
                            // $this->sendAsyncEmail("sendEmail",$to, "New Booking - $ref_no", $mail_body,"",'bus-train@cotrav.co',$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = cttrainBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Railway Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                    }
                }
              
              if ($send_sms == 1) {
                    if($has_auth_level == '0'){
                        if ($sms_sender_id == 'COTRAV'){
                            $template_name = "booking_received"; 
                            $placeholders = [
                                'name' => $oe['people_name'],
                                'reference_no' => $booking_details['reference_no'],
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $oe['people_contact'],
                                'placeholders' => $placeholders
                            ];
                            
                        }
                    }
                }  
        }

        //sms to spoc
        // if ($send_sms == 1) {
        //     if($has_auth_level == '0'){
        //         if ($sms_sender_id == 'COTRAV'){
        //             $template_name = "booking_received"; 
        //             $placeholders = [
        //                 'name' => $booking_details['user_name'],
        //                 'reference_no' => $booking_details['reference_no'],
        //             ];
        //             $sms_nodes[] = [
        //                 'template_name' => $template_name,
        //                 'contact_no' => $booking_details['user_contact'],
        //                 'placeholders' => $placeholders
        //             ];
                    
        //         }
        //     }else{
        //         if ($sms_sender_id == 'COTRAV'){
        //             $template_name = "booking_pending_for_approval"; 
        //             $placeholders = [
        //                 'name' => $booking_details['user_name'],
        //                 'reference_no' => $booking_details['reference_no'],
        //             ];
        //             $sms_nodes[] = [
        //                 'template_name' => $template_name,
        //                 'contact_no' => $booking_details['user_contact'],
        //                 'placeholders' => $placeholders
        //             ];
                    
        //         }
        //     }
        // }
        /* $m = "Dear ".$booking_details['user_name'].",\n\nYour Train Booking is created and sent for approval.\n\nID: ".$booking_details['reference_no']."\nFrom: ".$booking_details['from_city']."\nTo: ".$booking_details['to_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nCoach Type: ".$booking_details['coach_type_priority_1']."\n\nPlease call at ".TAXIVAXI_BUS_TRN_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi";
          sendESMS($booking_details['user_contact'], $m); */


        if ($has_auth_level == '0') {
            
                    if ($sms_sender_id == 'COTRAV'){
                        if($admin_id != '1' && $admin_id != '76')
    
                        {
    
                            $ref_no = $booking_details['reference_no'];
                            $dynamicData = ['train',$ref_no];
    
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
    
                        }
                    }
            if ($send_email == 1 && (string)$is_email_notification_enabled === '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    // $m = "New Train Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Coach Type: " . $booking_details['coach_type_priority_1'] . "<br><br>TaxiVaxi";

                    // $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, "New Train Booking - " . $booking_details['reference_no'], $m,"",'bus-train@cotrav.co',"","","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $m = "New Train Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Coach Type: " . $booking_details['coach_type_priority_1'] . "<br><br>Cotrav";

                    $this->sendAsyncEmail("sendCotravEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Train Booking " , $m,"",'bus-train@cotrav.co',"","","");
                }
                
            }
        }
        
        if($is_sms_sent){
            newsmstemplatefunction($sms_nodes,$sms_sender_id);
        }
        
        $result = array('access_token' => $token_id, 'Message' => "Booking $ref_no Added Successfully", 'booking_id' => $ref_no);
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }


    public function addHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        
        $user_type = $this->_request['user'];
        $sms_nodes = array();
        $auth_id = 0;

        $emp_id = $this->checkEmployee($token_id);

        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        //$room_type = $this->_request['room_type'];
        //$room_type_2 = $this->_request['room_type_2'];

        $room_type = '1';
        $room_type_2 = '2';

        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);
        //$from_city_code = $this->_request['from_city_code'];
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $no_of_seats = intval($this->_request['no_of_seats']);

        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);
        $city_id = $this->_request['city_id'];
        $arrival_datetime = $this->_request['arrival_datetime'];
        $dep_datetime = $this->_request['dep_datetime'];
        $arrival_details = mysqli_escape_string($this->db, $this->_request['arrival_details']);
        $preferred_hotel = mysqli_escape_string($this->db, $this->_request['preferred_hotel']);
        $preferred_hotel_address = mysqli_escape_string($this->db, $this->_request['preferred_hotel_address']);
        $nearby_location = mysqli_escape_string($this->db, $this->_request['nearby_location']);
        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);
        $contact_1 = $this->_request['contact_1'];
        $daily_breakfast = "No";
        $room_occupancy = $this->_request['room_occupancy'];
        $extra_bed = "No";
        $days = $this->_request['days'];
        $people_id = $this->_request['people_id'];
        $booking_date = $this->_request['booking_date'];
        $assessment_city = mysqli_escape_string($this->db, $this->_request['assessment_city']);
        $has_single_employee = $this->_request['has_single_employee'];
        $meal_plan = $this->_request['meal_plan'];
        $country_id = intval($this->_request['country_id']);
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $booking_email = $this->_request['booking_email'];
        $is_extra_bed = isset($this->_request['is_extra_bed']) && $this->_request['is_extra_bed'] !== '' ? intval($this->_request['is_extra_bed']) : '0';
        $is_self_parking = isset($this->_request['is_self_parking']) && $this->_request['is_self_parking'] !== '' ? intval($this->_request['is_self_parking']) : '0';

        
        $is_offline = 0;
        if ($this->_request['is_offline']) {
            $is_offline = $this->_request['is_offline'];
        }

        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];

         $hotel_id = $this->_request['hotel_id'];
        $contractual_price = $this->_request['contractual_price'];

       
        //$taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

        //Check Check-In Date with Current date. Difference shall be more than 96 hours (Only For TCS)
        $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);

        if ($this->_request['user'] != 'Taxivaxi') {
            if ($hourdiff < 96 && $admin_id == '1') {
                $is_offline = 1;
                //$response = array('success' => "0", 'error' => 'Check-In Date Shall be 96 Hours from now');
                //$this->response($this->json($response),200);
            }
        }

        $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);

        if ($days < 1) {
            $response = array('success' => "0", 'error' => 'Please correct Check-out date');
            $this->response($this->json($response), 200);
        }

        if ($days > 10 && $admin_id == '1') {
            $response = array('success' => "0", 'error' => 'You cannot raise request for more than 10 Nights.');
            $this->response($this->json($response), 200);
        }

        $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
        FROM people `p`
        INNER JOIN users `u` ON p.user_id = u.id 
        INNER JOIN admins `a` ON p.admin_id = a.id 
        left JOIN billing_entities `be` ON be.id = p.billing_entity_id  
        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$emp_id'");
        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_p['zone_name'];
        $admin_id = $rlt_p['admin_id'];
        $group_id = $rlt_p['group_id'];
        $subgroup_id = $rlt_p['subgroup_id'];
        $spoc_id = $rlt_p['user_id'];
        $has_auth_level = $rlt_p['has_auth_level'];
        $corporate_code = $rlt_p['corporate_code'];
        $notification_to_passengers = $rlt_p['notification_to_passengers'];
        $user_name = $rlt_p['user_name'];
        $user_email = $rlt_p['user_email'];
        $user_cid = $rlt_p['user_cid'];
        $user_contact = $rlt_p['user_contact'];
        $corporate_name = $rlt_p['corporate_name'];
        $people_cid = $rlt_p['people_cid'];
        $people_name = $rlt_p['people_name'];
        $people_email = $rlt_p['people_email'];
        $people_contact = $rlt_p['people_contact'];
        $sms_sender_id = $rlt_p['sms_sender_id'];
        $is_whatsapp_sent = $rlt_p['is_whatsapp_sent'];
        $is_sms_sent = $rlt_p['is_sms_sent'];
        $zone_name = $rlt_p['zone_name'];
        
        $billing_entity = $rlt_p['entity_name'];
        
        $a_id = array();
        $a_contact = array();
        $a_name = array();
        $a_email = array();
        
        $emp_name_contact_no = ''; //Enter Employee details to show in list view

        array_push($a_id, $rlt_p['id']);
        array_push($a_name, $rlt_p['people_name']);
        array_push($a_contact, $rlt_p['people_contact']);
        array_push($a_email, $rlt_p['people_email']);
        $no_of_seats = 1;

        for ($i = 0; $i < $no_of_seats; $i++) {
            $eid = $a_id[$i];
            //Check for any Active bookings of the passenger between check-in and check-out date
            $q = "SELECT b.id, reference_no from hotel_bookings `b` "
                    . "INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id "
                    . "WHERE b.admin_id = 1 AND (b.is_early_checkout = 1 AND b.early_checkout_datetime < '$arrival_datetime') "
                    . "AND (b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND "
                    . "b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) "
                    . "AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) "
                    . "OR ('$dep_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime)) AND "
                    . "pb.people_id = '$eid'";

            $sql = mysqli_query($this->db, $q);
            if (mysqli_num_rows($sql) > 0) {
                if ($user_type != 'Taxivaxi') {
                    $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');
                    $this->response($this->json($response), 200);
                }
            }
        }


        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver,has_sbt_access FROM people WHERE id = '$emp_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];
        $has_sbt_access = $rlt_approval_check['has_sbt_access'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';

        $booking_date = date('Y-m-d H:i', time());
        
        if ($has_auth_level == '1') 
            {
                    $auth_1_status = '0';
                    $auth_2_status = '0';
                    $auth_accept_timing = '0000-00-00 00:00:00';
            } 
        else {
                $auth_1_status = '1';
                $auth_2_status = '0';
                $auth_accept_timing = date('Y-m-d H:i', time());
            }

        $query = '';
        if ($has_auth_level == '1') 
        {
            $status = 'Pending for Approval';
            $is_tba_booking = 0;
            if (count($a_id) <= 0) {
                $status = 'TBA Unassigned | Pending for Approval';
                $is_tba_booking = 1;
            }

            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,assessment_city, billing_entity, is_tba_booking, is_offline, taxivaxi_user_id, booking_email, zone_name,meal_plan,country_id,is_extra_bed,is_self_parking)
					values ('$room_type','$room_type_2','$from_city', '$to_city','$city_id',
					now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$tr_no', '$contact_1', '$daily_breakfast', '$booking_date','$auth_accept_timing', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','$status','0','0','$assessment_city', '$billing_entity','$is_tba_booking', '$is_offline','$auth_id','$booking_email','$zone_name','$meal_plan','$country_id','$is_extra_bed','$is_self_parking')";
        } 
        else 
        {
            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,
					created, modified,user_id,
					admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, billing_entity, is_offline, taxivaxi_user_id, booking_email, zone_name,meal_plan,country_id,is_extra_bed,is_self_parking)
					values ('$room_type','$room_type_2','$from_city', '$to_city', '$city_id',
					now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$tr_no', '$contact_1', '$daily_breakfast', '$booking_date','$auth_accept_timing', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','Booking Requested','1','0','$booking_date','$assessment_city', '$billing_entity','$is_offline', '$auth_id','$booking_email','$zone_name','$meal_plan','$country_id','$is_extra_bed','$is_self_parking')";
        }

        mysqli_query($this->db, $query);

        if (mysqli_error($this->db)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);

         
            if($hotel_id > 0){

            $insertQuery = "
                INSERT INTO booking_wise_contractual_hotel 
                (booking_id, hotel_id, contractual_price)
                VALUES 
                ($booking_id, $hotel_id, $contractual_price)
            ";

                $insert = mysqli_query($this->db, $insertQuery);

            if(!$insert){
                //echo "Insert Error: " . mysqli_error($this->db);
                //exit;
            }

        }
        
        $query = "UPDATE hotel_bookings set
	           created_by = '$emp_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        mysqli_query($this->db, $query);
        
        $reference_no = "TV" . $corporate_code . "HTL" . $booking_id;
        try {
            $query = "UPDATE hotel_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

     
        for ($i = 0; $i < $no_of_seats; $i++) {
            $eid = $a_id[$i];
            //Insert into people_bookings
            $q = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
            mysqli_query($this->db, $q);
        }
        

        $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,u.id `user_id`
				from hotel_bookings `b`
				left join room_types `rt` on b.room_type = rt.id
				INNER join users `u` on b.user_id = u.id
				INNER join `groups` `g` on b.group_id = g.id
				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				INNER join subgroups `sg` on b.subgroup_id = sg.id
				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                INNER join admins `a` on a.id = b.admin_id
                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                where b.id = '$booking_id'");

        $booking_details = array();
        $passenger_name_contact_no = '';
        $passenger_ids = '';
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $passenger_name_contact_no .= $rlt2['people_name'] . " (".$rlt2['people_contact'].")<br>";
                $passenger_ids .= $rlt2['id'] . ",";
                $oes[] = $rlt2;
            }
        } else {
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }

        $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
        $passenger_ids = rtrim($passenger_ids, ",");

        mysqli_query($this->db, "UPDATE hotel_bookings SET passenger_details = '$passenger_name_contact_no',passenger_ids='$passenger_ids' where id = '$booking_id'");


        $booking_details['booking_id'] = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
        $ref_no = $booking_details['reference_no'];
        $checkin_date = date('d M Y H:i', strtotime($booking_details['arrival_datetime']));
        $checkout_date = date('d M Y H:i', strtotime($booking_details['dep_datetime']));

        $booking_details['has_single_employee'] = $has_single_employee;
         $user_id=$booking_details['user_id'];
        
        $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
        $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;
        
        
        //Email to Employee
        if($has_sbt_access == '0'){
        
            $sms_oe = '';
            if($has_single_employee == '1')
            {
                foreach ($oes as $oe) 
                {
                    //sms to employee
                    if ($send_sms == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            // $template_name = "Hotel Booking Created"; 
                            // $placeholders = [
                            //     'name' => $oe['people_name'],
                            //     'reference_no' => $booking_details['reference_no'],
                            //     'area' => $booking_details['city'],
                            //     'checkedin_date' => $checkin_date,
                            //     'room_type' => $booking_details['room_type_name'],
                            //     'room_occupancy' => $booking_details['room_occupancy'],
                            //     'number' => $taxivaxi_support_numbers
                            // ];
                            // $sms_nodes[] = [
                            //     'template_name' => $template_name,
                            //     'contact_no' => $oe['people_contact'],
                            //     'placeholders' => $placeholders
                            // ];
                        }
                        // else if ($sms_sender_id == 'COTRAV'){
                        //     $template_name = "booking_received"; 
                        //     $placeholders = [
                        //         'name' => $oe['people_name'],
                        //         'reference_no' => $booking_details['reference_no']
                        //     ];
                        //     $sms_nodes[] = [
                        //         'template_name' => $template_name,
                        //         'contact_no' => $oe['people_contact'],
                        //         'placeholders' => $placeholders
                        //     ];
                        // }
                    }
                }
            }
    
            //Communication to Approvers
            $sms_approver = '';
            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
            
            $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,$has_auth_level,'hotel@cotrav.co','Add-Booking');
            $to=$emailSendDetails['to'];
            $cc_addresses = $emailSendDetails['cc_email'];
            $cc_emails = [];
            foreach ($oes as $oe) {
                if (!empty($oe['cc_emails'])) {
                    if ($sms_sender_id == 'COTRAV'){
                        if(!empty( $oe['cc_emails']))
                            $cc_emails[] = $oe['cc_emails']; 
                        }
                    }
                }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
            if ($has_auth_level == '1') 
            {
                    if ($send_email == '1') {
                        
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,"",'hotel@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        
                        $mail_body = cthotelBookingCreatedToApprover($booking_details,'Approver 1', $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }
    
                if ($send_sms == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                    //     $template_name = "Hotel Booking For Approval"; 
                    //     $placeholders = [
                    //         'name' => $booking_details['approver2_name'],
                    //         'user_name' => $booking_details['user_name'],
                    //         'reference_no' => $ref_no,
                    //         'area_type' => $booking_details['city'],
                    //         'area_name' => '',
                    //         'checkedin_date' => $checkin_date,
                    //         'room_type' => $booking_details['room_type_name'],
                    //         'room_occupancy' => $booking_details['room_occupancy'],
                    //         'number' => $taxivaxi_support_numbers
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['approver2_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    // }else if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_to_be_approved"; 
                    //     $placeholders = [
                    //         'name' => $booking_details['approver2_name'],
                    //         'reference_no' => $ref_no
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['approver2_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    //     $placeholders = [
                    //         'name' => $booking_details['approver1_name'],
                    //         'reference_no' => $ref_no
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['approver1_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                        
                    //     $approver1 = $booking_details['approver1_name'];
                    //     $approver2 = $booking_details['approver2_name'];
                    //     $approver1contact = $booking_details['approver1_contact'];
                    //     $approver2contact = $booking_details['approver2_contact'];
                        
                    //     $refno = $booking_details['reference_no'];
                        
                    //     $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        
                    //     $regards = $email_content_details['regards'];
                        
                    //     if($is_whatsapp_sent){
                        
                    //         // $dynamicData2 = [$approver2,$refno,'Hotel'];
                    //         $dynamicData2 = [$approver2,$refno,'Hotel',$regards];
                    //         sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                            
                    //         if($approver2contact != $approver1contact)
                    //             // $dynamicData1 = [$approver1,$refno,'Hotel'];
                    //             $dynamicData1 = [$approver1,$refno,'Hotel',$regards];
                    //             sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                            
                    //     }
                    }
                    
                }
                // foreach ($oes as $oe) 
                // {
                //     if ($sms_sender_id == 'COTRAV'){
                //         $template_name = "booking_pending_for_approval"; 
                //         $placeholders = [
                //             'name' => $oe['people_name'],
                //             'reference_no' => $booking_details['reference_no']
                //         ];
                //         $sms_nodes[] = [
                //             'template_name' => $template_name,
                //             'contact_no' => $oe['people_contact'],
                //             'placeholders' => $placeholders
                //         ];
                //     }
                // }
    
                //sms to spoc
                if ($send_sms == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        // $template_name = "Hotel Booking Created"; 
                        // $placeholders = [
                        //     'name' => $booking_details['user_name'],
                        //     'reference_no' => $booking_details['reference_no'],
                        //     'area' => $booking_details['city'],
                        //     'checkedin_date' => $checkin_date,
                        //     'room_type' => $booking_details['room_type_name'],
                        //     'room_occupancy' => $booking_details['room_occupancy'],
                        //     'number' => $taxivaxi_support_numbers
                        // ];
                        // $sms_nodes[] = [
                        //     'template_name' => $template_name,
                        //     'contact_no' => $booking_details['user_contact'],
                        //     'placeholders' => $placeholders
                        // ];
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_pending_for_approval"; 
                    //     $placeholders = [
                    //         'name' => $booking_details['user_name'],
                    //         'reference_no' => $booking_details['reference_no']
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['user_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    // }
                    
                }
            }
            else
            {
    
                // if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_received"; 
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no']
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
                
                    if ($sms_sender_id == 'COTRAV'){
    
                        if($admin_id != '1' && $admin_id != '76')
    
                        {
    
                            $dynamicData = ['hotel',$ref_no];
                            $numbersArray = array_map('trim', explode(',', $taxivaxi_rm_numbers));
                                foreach($numbersArray as $to_number){
                                     sendCheerioWhatsTXIVXIappMessageWithoutHeader($to_number,'accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }
                        }
    
                        
    
                    }
                // if ($sms_sender_id == 'TXIVXI'){
                //     if ($user_type != 'Taxivaxi')
                //     {
                //         //Send Communication to TaxiVaxi | WhatsApp
                //         $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
                //         $spoc_name =  $booking_details['user_name'];
                //         $spoc_contact = $booking_details['user_contact'];  
                        
                //         $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$to_city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];
                        
                //         if($admin_id != '1')
                //         {
                //             $to_numbers = ["918800471679"];
                //             //sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                //         }
                //     }
                // }
                
                if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                   if ($send_email == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingCreatedToSPOC($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$to, "New Hotel Booking | $ref_no", $mail_body,"",'hotel@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Hotel Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                } 
                }else{
                   if($has_single_employee == '1')
                    {
                        foreach ($oes as $oe) 
                        {
                            if ($send_email == '1') 
                            {
                                    if ($sms_sender_id == 'TXIVXI'){
                                        $mail_body = hotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                        $this->sendAsyncEmail("sendEmail",$to, "New Hotel Booking | $ref_no", $mail_body,"",'hotel@cotrav.co',$cc_addresses,"","");
                                    }else if ($sms_sender_id == 'COTRAV'){
                                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                        $mail_body = cthotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Hotel Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                                        
                                    }
            
                            }
            
                        }
                    } 
                }
                
                
                
            }
            
            if($is_sms_sent){
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
            }
        }
        
        $success_msg = "Booking $ref_no Added Successfully";

        if ($user_type != 'Taxivaxi' && $is_offline == '1') {
            $success_msg = "The booking is with the check-in of less than 96 hours from booking date, it shall be offline booking. NOM Approval shall be required for the same";
        }

        $result = array('access_token' => $token_id, 'Message' => $success_msg, 'booking_id' => $ref_no,'bookingId'=>$booking_id);

        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    public function addFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        
        $user_type = $this->_request['user'];

        $auth_id = 0;

        $emp_id = $this->checkEmployee($token_id);

        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);
        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);
        $spoc_comment = mysqli_escape_string($this->db, $this->_request['spoc_comment']);
        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $has_single_employee = $this->_request['has_single_employee'];
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $departure_date = $this->_request['departure_date'];
        $return_date = $this->_request['return_date'];
        if ($this->_request['usage_type']) {
            $usage_type = $this->_request['usage_type'];
        } else {
            $usage_type = 'Flight';
        }
        
        if($this->_request['flight_type']){
            $flight_type = $this->_request['flight_type'];
        }else{
            $flight_type = 'Domestic';
        }

        $seat_type = $this->_request['seat_type'];
        $trip_type = $this->_request['trip_type'];
        $no_of_seats = $this->_request['no_of_seats'];
        $preferred_flight = mysqli_escape_string($this->db, $this->_request['preferred_flight']);
        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];

        $assessment_city = mysqli_escape_string($this->db, $this->_request['assessment_city']);
        
        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);

        $booking_email = $this->_request['booking_email'];

        if ($user_type == 'Taxivaxi') {
            $booking_datetime = $this->_request['booking_datetime'];
        } else {
            $booking_datetime = date('Y-m-d H:i:s', time());
            $send_email = '1';
            $send_sms = '1';
        }

        $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
        FROM people `p`
        INNER JOIN users `u` ON p.user_id = u.id 
        INNER JOIN admins `a` ON p.admin_id = a.id 
        left JOIN billing_entities `be` ON be.id = p.billing_entity_id  
        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$emp_id'");

        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_p['zone_name'];
        $admin_id = $rlt_p['admin_id'];
        $group_id = $rlt_p['group_id'];
        $subgroup_id = $rlt_p['subgroup_id'];
        $spoc_id = $rlt_p['user_id'];
        $has_auth_level = $rlt_p['has_auth_level'];
        $corporate_code = $rlt_p['corporate_code'];
        $notification_to_passengers = $rlt_p['notification_to_passengers'];
        $user_name = $rlt_p['user_name'];
        $user_email = $rlt_p['user_email'];
        $user_cid = $rlt_p['user_cid'];
        $user_contact = $rlt_p['user_contact'];
        $corporate_name = $rlt_p['corporate_name'];
        $people_cid = $rlt_p['people_cid'];
        $people_name = $rlt_p['people_name'];
        $people_email = $rlt_p['people_email'];
        $people_contact = $rlt_p['people_contact'];
        $sms_sender_id = $rlt_p['sms_sender_id'];
        $is_whatsapp_sent = $rlt_p['is_whatsapp_sent'];
        $is_sms_sent = $rlt_p['is_sms_sent'];
        $zone_name = $rlt_p['zone_name'];
        
        $billing_entity = $rlt_p['entity_name'];
        
        $a_id = array();
        $a_contact = array();
        $a_name = array();
        $a_email = array();
        
        $emp_name_contact_no = ''; //Enter Employee details to show in list view

        array_push($a_id, $rlt_p['id']);
        array_push($a_name, $rlt_p['people_name']);
        array_push($a_contact, $rlt_p['people_contact']);
        array_push($a_email, $rlt_p['people_email']);
        $no_of_seats = 1;


        $sql_approval_check = mysqli_query($this->db, "SELECT has_sbt_access,is_self_approver FROM people WHERE id = '$emp_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];
        $has_sbt_access = $rlt_approval_check['has_sbt_access'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';
            
        $auth_accept_time = 'NULL';
        $status = 1; //Pending for Approval
        if ($has_auth_level == '1' && $admin_id != '1') {
            $status_approver = '0'; // Need to be changed
            $auth_accept_time = '0000-00-00 00:00:00';
        } 
        else {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; //Approved
        }
        
        
        

        $approver_id = 0;

        $query = "INSERT into flight_bookings (admin_id, group_id, subgroup_id,approver_id,
				user_id, from_city, to_city, seat_type, departure_date, return_date, preferred_flight, no_of_seats,
				assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,assessment_city, taxivaxi_user_id, billing_entity, booking_email, tr_no, zone_name, trip_type,flight_type)
				VALUES
				('$admin_id', '$group_id', '$subgroup_id','$approver_id','$spoc_id', '$from_city', '$to_city', '$seat_type','$departure_date', '$return_date', '$preferred_flight', $no_of_seats,'$ass_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time', $status, '$booking_datetime', '$usage_type','$assessment_city','$auth_id', '$billing_entity', '$booking_email', '$tr_no', '$zone_name','$trip_type','$flight_type')";

        if (!mysqli_query($this->db, $query)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        
        $query = "UPDATE flight_bookings set
	           created_by = '$emp_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        mysqli_query($this->db, $query);
        
        $reference_no = "TV" . "FLY" . str_pad($booking_id, 4, "0", STR_PAD_LEFT);
        try {
            $query = "UPDATE flight_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

        for ($i = 0; $i < $no_of_seats; $i++) {
            $eid = $a_id[$i];
            $q = "INSERT into people_flight_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
            mysqli_query($this->db, $q);
        }

        $sql = mysqli_query($this->db, "select b.*, u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,a.is_email_notification_enabled from flight_bookings `b`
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
        $is_email_notification_enabled = $booking_details['is_email_notification_enabled'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        
  
        $ssms_nodes = array();
        $sms_nodes = array();
        //Email to Employee
            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Flight');
            
            $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Flight',$sms_sender_id,$has_auth_level,'flight@cotrav.co','Add-Booking');
            $to=$emailSendDetails['to'];
            $cc_addresses = $emailSendDetails['cc_email'];

        if($has_sbt_access == '0'){
            if ($has_auth_level == '1') {
    
                if ($send_email == '1' && (string)$is_email_notification_enabled === '1') {
                          
                    if ($sms_sender_id == 'TXIVXI'){
                        //Communication to Approver
                         
                        $mail_body = flightBookingCreatedToApprover($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Flight Booking Need Approval ", $mail_body,"",'flight@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        //Communication to Approver 
                        $mail_body = ctflightBookingCreatedToApprover($booking_details,'Approver 1', $oes,$email_content_details);
                       $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Need Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                    
                }
          
                    // if ($sms_sender_id == 'TXIVXI'){
                    //     //sms to employee
                    //     if ($has_auth_level == '1') {
                    //         $m = "Dear " . $oe['people_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    //     } else {
                    //         $m = "Dear " . $oe['people_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    //     }
        
                    //     //sendESMS($oe['people_contact'], $m);
                    //     //$msg = "Hi Vinod, your number 9881102875 is now turned Active.";
                    //     $data['msg'] = $m;
                    //     $data['contact_no'] = $oe['people_contact'];
                    //     $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
                        
                    // }
            }else{
                if (!in_array($user_type, ['Employee', 'Employee (online)'])) {
                    if ($send_email == '1' && (string)$is_email_notification_enabled === '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = flightBookingCreatedToSPOC($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | New Flight Booking ", $mail_body,"",'flight@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Flight Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }
                }else{
                     foreach ($oes as $oe) {
                    if ($send_email == '1' && (string)$is_email_notification_enabled === '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$to, "$ref_no | New Flight Booking ", $mail_body,"",'flight@cotrav.co',$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                           $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Flight Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                       
                    }
                    
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     if ($has_auth_level == '1') {
                    //         $template_name = "booking_pending_for_approval"; 
                    //         $placeholders = [
                    //             'name' => $oe['people_name'],
                    //             'reference_no' => $booking_details['reference_no'],
                    //         ];
        
                    //         $sms_nodes[] = [
                    //             'template_name' => $template_name,
                    //             'contact_no' => $oe['people_contact'],
                    //             'placeholders' => $placeholders
                    //         ];
                    //     }else{
                    //         $template_name = "booking_received"; 
                    //         $placeholders = [
                    //             'name' => $oe['people_name'],
                    //             'reference_no' => $booking_details['reference_no'],
                    //         ];
        
                    //         $sms_nodes[] = [
                    //             'template_name' => $template_name,
                    //             'contact_no' => $oe['people_contact'],
                    //             'placeholders' => $placeholders
                    //         ];
                    //     }
                    // }
                }
                }
              
            }
            
            // if ($sms_sender_id == 'TXIVXI'){
            //     //sms to spoc
            //     if ($has_auth_level == '1') {
            //         $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
            //     } else {
            //         $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
            //     }
    
            //     $data['contact_no'] = $booking_details['user_contact'];
            //     $data['msg'] = $m;
            //     $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
            //     sendESMS($booking_details['user_contact'], $m);
            // }
            // else if ($sms_sender_id == 'COTRAV'){
            //     if ($has_auth_level == '1') {
            //         $template_name = "booking_pending_for_approval"; 
            //         $placeholders = [
            //             'name' => $booking_details['user_name'],
            //             'reference_no' => $booking_details['reference_no'],
            //         ];
    
            //         $sms_nodes[] = [
            //             'template_name' => $template_name,
            //             'contact_no' => $booking_details['user_contact'],
            //             'placeholders' => $placeholders
            //         ];
    
                    
            //     }else{
            //         $template_name = "booking_received"; 
            //         $placeholders = [
            //             'name' => $booking_details['user_name'],
            //             'reference_no' => $booking_details['reference_no'],
            //         ];
    
            //         $sms_nodes[] = [
            //             'template_name' => $template_name,
            //             'contact_no' => $booking_details['user_contact'],
            //             'placeholders' => $placeholders
            //         ];
            //     }
            // }
            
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
                                
                            if($approver1contact != $approver2contact)
                                // $dynamicData1 = [$approver2,$refno,'Flight'];
                                $dynamicData1 = [$approver2,$refno,'Flight',$regards];
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData1);
                            
                        }
                    }
                }
            }else{
                    if($sms_sender_id == 'COTRAV'){
    
                        if($admin_id != '1' && $admin_id != '76')
    
                        {
    
                            $dynamicData = ['flight',$ref_no];
    
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
    
                           
    
                        }
    
                        
    
                    }
            }
    
            if ($send_sms == '1') 
            {
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>TaxiVaxi";
                    // sendEmail(TAXIVAXI_FLIGHT_EMAILS, "New Flight Booking - $ref_no", $mail_body, "flight@cotrav.co");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>Cotrav";
                    // sendCotravEmail('flight@cotrav.co', "$ref_no | New Flight Booking", $mail_body,'flight@cotrav.co');
                }
                
            }
    
            //Send SMS
            if ($send_sms == '1' && $is_sms_sent) {
                //sendMultipleRequestCurl($ssms_nodes);
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
            }
        }

        $result = array('access_token' => $token_id, 'Message' => "Booking ID $ref_no Added Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    public function calculateRoomDays($from_date, $to_date)
    {
        /* $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date']; */

        $ts_from = strtotime($from_date);
        $ts_to = strtotime($to_date);

        $from_dt = date('Y-m-d', $ts_from);
        $to_dt = date('Y-m-d', $ts_to);

        $from_hr = date('H', $ts_from);
        $to_hr = date('H', $ts_to);

        $from_min = date('i', $ts_from);
        $to_min = date('i', $ts_to);

        if ((int) $from_hr >= 12) {
            $from_date = date('Y-m-d 00:00', strtotime($from_dt));
        } else {
            $from_date = date('Y-m-d 00:00', strtotime($from_dt) - (24 * 3600));
        }

        if ((int) $to_hr == 12 && (int) $to_min == 0) {
            $to_date = date('Y-m-d 00:00', strtotime($to_dt));
        } elseif ((int) $to_hr == 12 && (int) $to_min > 0) {
            $to_date = date('Y-m-d 00:00', strtotime($to_dt) + (24 * 3600));
        } elseif ((int) $to_hr > 12) {
            $to_date = date('Y-m-d 00:00', strtotime($to_dt) + (24 * 3600));
        } elseif ((int) $to_hr < 12) {
            $to_date = date('Y-m-d 00:00', strtotime($to_dt));
        }

        $days = (strtotime($to_date) - strtotime($from_date)) / (24 * 3600);

        return $days;
    }

    private function employeeLogout() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);

        try {
            mysqli_query($this->db, "DELETE from people_access_tokens where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from people where id = '$user_id' LIMIT 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            }
            $response = array('success' => "1", 'error' => "", "response" => $result);
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

   
    //Employee By Spoc Id
    public function employeeBySpoc() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token_id);
        // $spoc_id = 127;
        try {
            $sql = mysqli_query($this->db, "SELECT * from users where id = '$spoc_id' LIMIT 1");
            $rlt1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $admin_id = $rlt1['admin_id'];

            $query = "SELECT * from people where user_id = '$spoc_id' and is_active = 1 order by people_name";
            // $query = "SELECT * from people where admin_id = '$admin_id' and is_active = 1 order by people_name";
            //$sql = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' and is_active = 1 order by people_name");
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'People' => $result);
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



    private function sendMultipleRequestCurl($nodes) {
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

    private function sendSMS() {
        $msg = $this->_request['msg'];
        $contact_no = $this->_request['contact_no'];
        sendESMS($contact_no, $msg);
    }

    private function viewBookingTaxivaxi() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, c.name `city`,
				r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
				tm.name `taxi_model_name_o`, tt.name `taxi_type_name`,
				u.user_name, u.email `user_email`, u.user_contact,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.kms_done,i.extra_hours_charge,i.extra_kms_charge,i.driver,i.extras,i.tax,i.total,i.sub_total `total`
				from bookings `b`
				left join cities `c` on b.city_id = c.id
				left join rates `r` on b.rate_id = r.id
				left join taxi_models `tm` on b.taxi_model_id = tm.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join user_bookings `ub` on ub.booking_id = b.id
				left join users `u` on ub.user_id = u.id
				left join invoice `i` on b.invoice_id = i.id
				where  b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                if ($result['status_user'] == '2' || $result['status_employee'] == '2' )
                    $result['status'] = "Cancelled";
                elseif ($result['status_user'] == '1' && $result['status_employee'] == '1') {
                    if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                        if (time() > strtotime($result['pickup_datetime']))
                            $result['status'] = "Pending";
                        else
                            $result['status'] = "Initiated";
                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                        $result['status'] = "Rejected";
                        $result['rejected_by'] = "Approver";
                    } elseif ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                        if ($result['status_auth_taxivaxi'] == '0')
                            $result['status'] = "Approved";
                        elseif ($result['status_auth_taxivaxi'] == '1')
                            $result['status'] = "Accepted";
                        elseif ($result['status_auth_taxivaxi'] == '2') {
                            $result['status'] = "Rejected";
                            $result['rejected_by'] = "TaxiVaxi";
                        } elseif ($result['status_auth_taxivaxi'] == '3')
                            $result['status'] = "Assigned";
                    }
                }

                switch ($result['tour_type']) {
                    case '0': {
                            $result['taxivaxi_contact'] = TAXIVAXI_RADIO_NUMBER;
                            $result['tour_type'] = 'Radio';
                            break;
                        }
                    case '1': {
                            $result['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                            $result['taxi_model_name'] = $result['taxi_model_name_o'];
                            $result['tour_type'] = 'Local';
                            break;
                        }
                    case '2': {
                            $result['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                            $result['taxi_model_name'] = $result['taxi_model_name_o'];
                            $result['tour_type'] = 'Outstation';
                            break;
                        }
                }

                $result['booking_date'] = date('d M Y | H:i', strtotime($result['booking_date']));
                $result['pickup_datetime'] = date('d M Y | H:i', strtotime($result['pickup_datetime']));

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT
					p.people_name, p.people_email, p.people_cid, p.people_contact, pb.comment, pb.comment_date
					from people `p`
					left join people_bookings `pb` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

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

    private function getAllEmployeeFlightBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token_id);
        $type = $this->_request['type'];

        try {
            switch ($type) {
                case '1':  //Active Assigned  current
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from flight_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_flight_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join flight_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND (NOW() BETWEEN tb.departure_date AND tb.return_date)
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_approver != 2 AND tb.status_auth_taxivaxi = 3
						order by tb.id desc";
                        break;
                    }
                case '2':  //Active Upcoming
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from flight_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_flight_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join flight_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND tb.departure_date >= CURDATE()
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_approver != 2 AND tb.status_auth_taxivaxi != 2
						order by tb.id desc";
                        break;
                    }
                    
                    //AND tb.departure_date > now()
                case '3':  //Archived
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from flight_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_flight_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join flight_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND tb.departure_date < CURDATE()
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_approver != 2 AND tb.status_auth_taxivaxi != 2
						order by tb.id desc";
                        break;
                    }
                case '4':  //Cancelled
                    {
                        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from flight_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_flight_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join flight_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						and tb.is_invoice = 0
						and (tb.status_spoc = 2 OR tb.status_employee = 2 OR tb.status_approver = 2 OR tb.status_auth_taxivaxi = 2)
						order by tb.id desc";
                        break;
                    }
            }
            $current_time = time();
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['departure_date'] = date('d M Y', strtotime($rlt['departure_date']));
                    $rlt['return_date'] = date('d M Y', strtotime($rlt['return_date']));

                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_approver = $rlt['status_approver'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    if ($status_auth_taxivaxi == '0')
                        $rlt['is_cancel_allowed'] = 1;
                    else
                        $rlt['is_cancel_allowed'] = 0;

                    $status_company = 'NA';
                    $status_taxivaxi = 'NA';

                    if ($status_spoc == '2')
                        $status_company = "Cancelled | SPOC";
                    elseif ($status_employee == '2')
                        $status_company = "Cancelled | Employee";
                    elseif ($status_approver == '0')
                        $status_company = 'Pending for Approval';
                    elseif ($status_approver == '1')
                        $status_company = 'Approved';
                    elseif ($status_approver == '2')
                        $status_company = 'Rejected | Approver';

                    if ($status_auth_taxivaxi == '0')
                        $status_taxivaxi = 'Pending';
                    if ($status_auth_taxivaxi == '1')
                        $status_taxivaxi = 'Accepted';
                    if ($status_auth_taxivaxi == '2')
                        $status_taxivaxi = 'Rejected';
                    if ($status_auth_taxivaxi == '3')
                        $status_taxivaxi = 'Assigned';

                    $rlt['status_company'] = $status_company;
                    $rlt['status_tv'] = $status_taxivaxi;

                    $booking_id = $rlt['id'];
                    $rlt['is_cancel_request_raised'] = '0';
                    $rlt['cancel_request_raised_by_name'] = '';
                    $rlt['cancel_request_raised_at'] = '';
                    $rlt['cancel_request_reason'] = '';
                    $sql_cancel_request = mysqli_query($this->db, "SELECT fcr.id, fcr.reason, fcr.created_at,
                            CASE
                                WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                ELSE ''
                            END `requested_by_name`
                        from flight_cancel_requests `fcr`
                        where fcr.booking_id = '$booking_id' AND fcr.request_status IN ('REQUESTED','PROCESSING') LIMIT 1");
                    if ($sql_cancel_request && mysqli_num_rows($sql_cancel_request) > 0) {
                        $cancel_request = mysqli_fetch_array($sql_cancel_request, MYSQLI_ASSOC);
                        $rlt['is_cancel_request_raised'] = '1';
                        $rlt['cancel_request_raised_by_name'] = isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '';
                        $rlt['cancel_request_raised_at'] = isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '';
                        $rlt['cancel_request_reason'] = isset($cancel_request['reason']) ? $cancel_request['reason'] : '';
                    }
                    $sql2 = mysqli_query($this->db, "SELECT p.*, pb.comment from people `p` inner join people_flight_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    array_push($result, $rlt);
                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllEmployeeHotelBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token_id);
        $type = $this->_request['type'];

        try {
            switch ($type) {
                case '1':  //Current
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3
						AND (now() between b.arrival_datetime and b.dep_datetime)
						order by b.id desc";
                        break;
                    }
                case '2':  //Upcoming
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						AND b.arrival_datetime > now()
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '3':  //Archived
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						AND b.arrival_datetime < now()
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '4':  //Cancelled
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`, u.user_name, u.user_contact, u.email `user_email`, u.user_cid,
						i.voucher
						from hotel_bookings `b`
						left join users `u` on u.id = b.user_id
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						left join people_hotel_bookings `pb` on pb.booking_id = b.id
						left join people `p` on pb.people_id = p.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						where pb.people_id = $people_id 
						and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) 
						order by b.id desc";
                        break;
                    }
            }
            
            //AND b.dep_datetime < now()

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    if ($status_auth_taxivaxi == '0' || $status_auth_taxivaxi == '4')
                        $rlt['is_cancel_allowed'] = 1;
                    else
                        $rlt['is_cancel_allowed'] = 0;

                    $status_company = 'NA';
                    $status_taxivaxi = 'NA';

                    if ($status_spoc == '2')
                        $status_company = "Cancelled | SPOC";
                    elseif ($status_employee == '2')
                        $status_company = "Cancelled | Employee";
                    elseif ($status_auth1 == '0' && $status_auth2 == '0')
                        $status_company = 'Pending for Approval';
                    elseif ($status_auth1 == '1' || $status_auth2 == '1')
                        $status_company = 'Approved';
                    elseif ($status_auth1 == '2' || $status_auth2 == '2')
                        $status_company = 'Rejected | Approver';

                    if ($status_auth_taxivaxi == '0')
                        $status_taxivaxi = 'Pending';
                    if ($status_auth_taxivaxi == '1')
                        $status_taxivaxi = 'Accepted';
                    if ($status_auth_taxivaxi == '2')
                        $status_taxivaxi = 'Rejected';
                    if ($status_auth_taxivaxi == '3')
                        $status_taxivaxi = 'Assigned';
                    if ($status_auth_taxivaxi == '4') {
                        $status_company = 'Bucket Approval Pending';
                        $status_taxivaxi = 'Higher Bucket Requested';
                    }

                    $rlt['status_company'] = $status_company;
                    $rlt['status_tv'] = $status_taxivaxi;

                    $booking_id = $rlt['id'];
                    $rlt['is_cancel_request_raised'] = '0';
                    $rlt['cancel_request_raised_by_name'] = '';
                    $rlt['cancel_request_raised_at'] = '';
                    $rlt['cancel_request_reason'] = '';
                    $sql_cancel_request = mysqli_query($this->db, "SELECT fcr.id, fcr.reason, fcr.created_at,
                            CASE
                                WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                ELSE ''
                            END `requested_by_name`
                        from hotel_cancel_requests `fcr`
                        where fcr.booking_id = '$booking_id' AND fcr.request_status IN ('REQUESTED','PROCESSING') LIMIT 1");
                    if ($sql_cancel_request && mysqli_num_rows($sql_cancel_request) > 0) {
                        $cancel_request = mysqli_fetch_array($sql_cancel_request, MYSQLI_ASSOC);
                        $rlt['is_cancel_request_raised'] = '1';
                        $rlt['cancel_request_raised_by_name'] = isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '';
                        $rlt['cancel_request_raised_at'] = isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '';
                        $rlt['cancel_request_reason'] = isset($cancel_request['reason']) ? $cancel_request['reason'] : '';
                    }
                    $sql2 = mysqli_query($this->db, "SELECT 
							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no,pb.comment, pb.comment_date
							from people `p`
							left join people_hotel_bookings `pb` on pb.people_id = p.id 
							where pb.booking_id = '$booking_id'");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $rlt2['comment_date'] = date('d M Y H:i', strtotime($rlt2['comment_date']));
                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    array_push($result, $rlt);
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

    private function getAllEmployeeTrainBookings()
		{
			$token_id = $this->_request['access_token'];
			$people_id = $this->checkEmployee($token_id);
			$type = $this->_request['type'];

			try
			{
				switch($type)
				{
					case '1':  //Active Assigned
					{
						$query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from train_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_train_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join train_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND (NOW() > tb.date_of_journey AND NOW() < DATE_ADD(tb.date_of_journey, INTERVAL 24 HOUR))
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_auth1 != 2 AND tb.status_auth2 != 2 AND tb.status_auth_taxivaxi = 3
						order by tb.id desc";
						break;
					}
					case '2':  //Active 
					{
						$query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from train_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_train_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join train_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND tb.date_of_journey > NOW()
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_auth1 != 2 AND tb.status_auth2 != 2 AND tb.status_auth_taxivaxi != 2
						order by tb.id desc";
						break;
					}
					case '3':  //Archived
					{
				    // 	 tb.is_invoice = 0
			        
			        $query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from train_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_train_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join train_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						AND tb.date_of_journey <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND tb.status_spoc != 2 AND tb.status_employee != 2 AND tb.status_auth1 != 2 AND tb.status_auth2 != 2 AND tb.status_auth_taxivaxi != 2
						order by tb.id desc";
						break;
					}
					case '4':  //Cancelled
					{
						$query = "SELECT tb.*,sg.subgroup_name, i.ticket,
						u.user_name, u.user_contact, u.email `user_email`, u.user_cid
						from train_bookings `tb`
						left join users `u` on u.id = tb.user_id
						left join subgroups `sg` on sg.id = tb.subgroup_id
						left join people_train_bookings `pb` on pb.booking_id = tb.id
						left join people `p` on pb.people_id = p.id
						left join train_invoice `i` on tb.invoice_id = i.id
						where pb.people_id = $people_id
						and tb.is_invoice = 0
						and (tb.status_spoc = 2 OR tb.status_employee = 2 OR tb.status_auth1 = 2 OR tb.status_auth2 = 2 OR tb.status_auth_taxivaxi = 2)
						order by tb.id desc";
						break;
					}
				}
				$current_time = time();
				$sql = mysqli_query($this->db,$query);
				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
					{
						$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
						$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
						$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));
						
						$status_spoc = $rlt['status_spoc'];
						$status_employee = $rlt['status_employee'];
						$status_auth1 = $rlt['status_auth1'];
						$status_auth2 = $rlt['status_auth2'];
						$status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

						if($status_auth_taxivaxi == '0')
							$rlt['is_cancel_allowed']  = 1;
						else
							$rlt['is_cancel_allowed']  = 0;

						$status_company = 'NA';
						$status_taxivaxi = 'NA';

						if($status_spoc == '2')
							$status_company = "Cancelled | SPOC";
						elseif($status_employee == '2')
							$status_company = "Cancelled | Employee";
						elseif($status_auth1 == '0' && $status_auth2 == '0')
							$status_company = 'Pending for Approval';
						elseif($status_auth1 == '2' || $status_auth2 == '2')
							$status_company = 'Rejected | Approver';
						elseif($status_auth1 == '1' || $status_auth2 == '1')
							$status_company = 'Approved';

						if($status_auth_taxivaxi == '0')
							$status_taxivaxi = 'Pending';
						if($status_auth_taxivaxi == '1')
							$status_taxivaxi = 'Accepted';
						if($status_auth_taxivaxi == '2')
							$status_taxivaxi = 'Rejected';
						if($status_auth_taxivaxi == '3')
							$status_taxivaxi = 'Assigned';

						$rlt['status_company'] = $status_company;
                        $rlt['status_tv'] = $status_taxivaxi;
                        
                        $booking_id = $rlt['id'];
                        
                        $rlt['is_cancel_request_raised'] = '0';
                        $rlt['cancel_request_raised_by_name'] = '';
                        $rlt['cancel_request_raised_at'] = '';
                        $rlt['cancel_request_reason'] = '';
                        $sql_cancel_request = mysqli_query($this->db, "SELECT fcr.id, fcr.reason, fcr.created_at,
                                CASE
                                    WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                    WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                    ELSE ''
                                END `requested_by_name`
                            from train_cancel_requests `fcr`
                            where fcr.booking_id = '$booking_id' AND fcr.request_status IN ('REQUESTED','PROCESSING')
                            ORDER BY fcr.created_at DESC LIMIT 1");
                        if ($sql_cancel_request && mysqli_num_rows($sql_cancel_request) > 0) {
                            $cancel_request = mysqli_fetch_array($sql_cancel_request, MYSQLI_ASSOC);
                            $rlt['is_cancel_request_raised'] = '1';
                            $rlt['cancel_request_raised_by_name'] = isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '';
                            $rlt['cancel_request_raised_at'] = isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '';
                            $rlt['cancel_request_reason'] = isset($cancel_request['reason']) ? $cancel_request['reason'] : '';
                        }
                        
                        $sql2 = mysqli_query($this->db, "SELECT p.*, pb.coach_no, pb.seat_no from people `p` inner join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                        $employee_details = array();
						if(mysqli_num_rows($sql2) > 0)
						{
							while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
							{
								$emp_id = $rlt2['id'];
								if($emp_id == $people_id)
								{
									$rlt['seat_number'] = $rlt2['seat_no'];
									$rlt['coach_number'] = $rlt2['coach_no'];
								}
								$employee_details[] = $rlt2;
							}
						}
						$rlt['People'] = $employee_details;
						array_push($result, $rlt);
					}

					$result = array('access_token' => $token_id,'Bookings'=>$result);
					$success = array('success' => "1", "error" => "","response"=> $result);
					$this->response($this->json($success), 200);
				}
				else
				{
					$response = array('success' => "0", 'error' => 'No Result Found', 'id' => $spoc_id);
					$this->response($this->json($response),200);
				}
			}
			catch (Exception $e)
			{
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
		}

    private function getAllCities() {
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];

        if ($user == "Taxivaxi") {
            $query = "select * from cities order by name";
        } else {
            $employee_id = $this->checkSpoc($token_id);
            $sql3 = mysqli_query($this->db, "SELECT admin_id FROM users where id='$employee_id'");
            $result3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
            $admin_id = $result3['admin_id'];
            $query = "select * from cities where id in (select city_id from rates where admin_id = '$admin_id') ORDER BY name";
        }


        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Cities' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllAssessmentCities() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = $this->_request['admin_id'];

        //Authenticate User with user_type
        switch ($user_type) {
            case 'spoc': {
                    $auth_id = $this->checkSpoc($token_id);
                    break;
                }
            case 'taxivaxi': {
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
        }

        $query = "SELECT * from assessment_cities where admin_id = '$admin_id'";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Cities' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxiTypes() {
        $token_id = $this->_request['access_token'];
        //$employee_id = $this->checkEmployee($token_id);

        $admin_id = $this->_request['admin_id'];

        try {
            $sql = mysqli_query($this->db, "select * from taxi_types");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'TaxiTypes' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getRateByCityAndTaxi() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        if ($user_type != 'Taxivaxi')
            $employee_id = $this->checkEmployee($token_id);
        $city_id = $this->_request['city_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];
        $admin_id = $this->_request['admin_id'];
        $tour_type = $this->_request['tour_type'];
        try {

            //$sql = mysqli_query($this->db, "select admin_id from users where id='$employee_id'");
            //$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            //$admin_id = $rlt['admin_id'];

            $sql = mysqli_query($this->db, "select * from rates  where city_id='$city_id' and taxi_type_id='$taxi_type_id' and admin_id='$admin_id' and tour_type = '$tour_type' and is_active = 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Pkages' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllCodes() {
        $token_id = $this->_request['access_token'];
        //$employee_id = $this->checkEmployee($token_id);
        $admin_id = $this->_request['admin_id'];
        try {
            $sql = mysqli_query($this->db, "select * from assessment_codes where admin_id='$admin_id' and is_active = 1  and to_date >= DATE(now())");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['code_desc'] = $this->clean($rlt['code_desc']);
                    array_push($result, $rlt);
                }
                $result2 = array('access_token' => $token_id, 'AssCodes' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result2);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    

    //--------------------------------TRACKING-----------------------------//

    private function getPendingPermissions() {
        $token = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token);

        try {
            $sql = mysqli_query($this->db, "SELECT
				td.*, ub.user_id `spoc_id`, b.tour_type, b.rate_id, b.days, b.pickup_datetime, b.status_user, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, r.hours
				FROM tracking_data `td`
				left join bookings `b` on td.booking_id = b.id
				left join user_bookings `ub` on td.booking_id = ub.booking_id
				left join rates `r` on b.rate_id = r.id
				WHERE td.people_id='$people_id' and td.status=1 ");

            $current_time = date("Y-m-d H:i:s");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $tmp_result = array();
                    $tmp_result['tracing_data_id'] = $rlt['id'];
                    $tmp_result['spoc_id'] = $rlt['spoc_id'];
                    $tmp_result['booking_id'] = $rlt['booking_id'];
                    $tmp_result['people_id'] = $rlt['people_id'];
                    $tmp_result['tracking_status'] = $rlt['status'];
                    $tmp_result['pickup_datetime'] = $rlt['pickup_datetime'];

                    if ($rlt['tour_type'] == '0') {
                        $tmp_result['hours'] = 8;
                        $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + (8 * 60 * 60));
                    } elseif ($rlt['tour_type'] == '1') {
                        $tmp_result['hours'] = intval($rlt['hours']) + 4;
                        $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + ((intval($rlt['hours']) + 4) * 60 * 60));
                    } elseif ($rlt['tour_type'] == '2') {
                        $tmp_result['hours'] = intval($rlt['days']) * 24;
                        $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + ((intval($rlt['days']) * 24) * 60 * 60));
                    }

                    if ($current_time > $rlt['pickup_datetime'] && $current_time < $bk_time && $rlt['status_user'] == '1' && $rlt['status_employee'] == '1' && $rlt['status_auth1'] != 2 && $rlt['status_auth2'] != 2 && $rlt['status_auth_taxivaxi'] != 2)
                        array_push($result, $tmp_result);
                }

                if (count($result) > 0) {
                    $result = array("PendingRequests" => $result);
                    $response = array("success" => "1", "error" => "", "response" => $result);
                    $this->response($this->json($response), 200);
                } else {
                    $response = array("success" => "0", "error" => "No Pending Requests");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array("success" => "0", "error" => "No Pending Requests");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array("success" => "0", "error" => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function grantTrackRequest() {
        $token = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token);

        $tracking_data_id = $this->_request['tracking_data_id'];

        mysqli_query($this->db, "UPDATE tracking_data SET status=2 WHERE id='$tracking_data_id'");
        $success = array('success' => "1", "error" => "", "response" => "Permission Granted Successfully");
        $this->response($this->json($success), 200);
    }

    private function denyTrackRequest() {
        $token = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token);

        $tracking_data_id = $this->_request['tracking_data_id'];

        mysqli_query($this->db, "UPDATE tracking_data SET status=3 WHERE id='$tracking_data_id'");
        $success = array('success' => "1", "error" => "", "response" => "Permission Denied Successfully");
        $this->response($this->json($success), 200);
    }

    private function sendTrackingLink() {
        $contactNo = $this->_request['contactNo'];
        $projectType = $this->_request['projectType'];
        $senderType = $this->_request['senderType'];
        $senderId = $this->_request['senderId'];
        $bookingId = $this->_request['bookingId'];
        $fbKey = $this->_request['fbKey'];

        // $sql2 = mysqli_query($this->db, "SELECT p.people_name, u.id
        // 	from bookings `b`
        // 	left join user_bookings `ub` on ub.booking_id = b.id
        // 	left join users `u` on u.id = ub.user_id
        // 	left join people_bookings `pb` on pb.booking_id = b.id
        // 	left join people `p` on p.id = pb.people_id
        // 	WHERE b.id = '$booking_id' and pb.people_id = '$people_id' ");
        // $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
        // $people_name = $rlt2['people_name'];
        // $spoc_id = $rlt2['id'];

        $sql = mysqli_query($this->db, "SELECT
			b.tour_type , b.days, b.pickup_datetime, r.hours
			FROM bookings `b`
			left join rates `r` on b.rate_id = r.id
			WHERE b.id='$bookingId'");

        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $tmp_result = array();
                $tmp_result['pickup_datetime'] = $rlt['pickup_datetime'];

                if ($rlt['tour_type'] == '0') {
                    $tmp_result['hours'] = 8;
                } elseif ($rlt['tour_type'] == '1') {
                    $tmp_result['hours'] = intval($rlt['hours']) + 4;
                } elseif ($rlt['tour_type'] == '2') {
                    $tmp_result['hours'] = intval($rlt['days']) * 24;
                }
            }
        }

        $sql = mysqli_query($this->db, "SELECT count(*) `count` from tracking where projectType='$projectType' and senderType='$senderType' and senderId='$senderId' and bookingId='$bookingId' ");
        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        if ($rlt['count'] == 0) {
            $query = mysqli_query($this->db, "INSERT INTO tracking(projectType,senderType,senderId,fbKey,bookingId) VALUES('$projectType','$senderType','$senderId','$fbKey','$bookingId') ");
        } else {
            $query = mysqli_query($this->db, "UPDATE tracking SET fbKey='$fbKey', updatedAt=now() WHERE projectType='$projectType' and senderType='$senderType' and senderId='$senderId' and bookingId='$bookingId' ");
        }

        //SMS to Contact
        // $m = "Hi\n".$people_name.", wants you to track his / her ride.\nClick on https://web - view - tracking - taxivaxi.herokuapp.com / web / track?bid = ".$booking_id." & sid = ".$spoc_id." & eid = ".$people_id." & type = 3"." .\nRgrds,\nTaxiVaxi";
        $m = "Hi\n\nClick on https://taxivaxi-tracking-project.firebaseapp.com/?p=" . $projectType . "&st=" . $senderType . "&ri=" . $bookingId . "&si=" . $senderId . "&k=" . $fbKey . " to start tracking.\n\nRgrds";
        sendESMS($contactNo, $m);

        $success = array('success' => "1", "error" => "", "response" => "Message Sent successfully", "data" => $tmp_result);
        $this->response($this->json($success), 200);
    }

    private function getCurrentUsers() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT b.*, p.people_name, p.id `people_id`, p.people_contact, ub.user_id `spoc_id`,
				r.hours `package_hours`
				from bookings `b`
				left join user_bookings `ub` on ub.booking_id = b.id
				left join people_bookings `pb` on pb.booking_id = b.id
				left join people `p` on p.id = pb.people_id
				left join rates `r` on b.rate_id = r.id
				WHERE ub.user_id='$spoc_id' and now()>b.pickup_datetime and b.status_auth_taxivaxi = '3'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $expiry_hours;
                    if ($rlt['tour_type'] == '0') {
                        $expiry_hours = 8;
                    } elseif ($rlt['tour_type'] == '1') {
                        $expiry_hours = intval($rlt['package_hours']) + 4;
                    } elseif ($rlt['tour_type'] == '2') {
                        $expiry_hours = intval($rlt['days']) * 24;
                    }

                    $current_date = date("Y-m-d H:i:s");
                    $minus_date = date("Y-m-d H:i:s", strtotime($current_date) - $expiry_hours * 60 * 60);
                    $pick_date_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']));

                    if ($minus_date < $pick_date_time) {
                        $tmp_result = array();
                        $tmp_result['booking_id'] = $rlt['id'];
                        $tmp_result['spoc_id'] = $rlt['spoc_id'];
                        $tmp_result['booking_ref_no'] = $rlt['reference_no'];
                        $tmp_result['people_id'] = $rlt['people_id'];
                        $tmp_result['people_name'] = $rlt['people_name'];
                        $tmp_result['people_contact'] = $rlt['people_contact'];

                        $people_id = $rlt['people_id'];
                        $booking_id = $rlt['id'];

                        $sql2 = mysqli_query($this->db, "SELECT * from tracking_data where people_id='$people_id' and booking_id='$booking_id' ");
                        if (mysqli_num_rows($sql2) > 0) {
                            $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                            $tmp_result['tracking_status'] = $rlt2['status'];
                        } else {
                            $tmp_result['tracking_status'] = 0;
                        }

                        array_push($result, $tmp_result);
                    }
                }
                $result2 = array('Employees' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result2);
                $this->response($this->json($success), 200);
            } else {
                $response = array("success" => 0, "error" => "There are no current rides");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array("success" => 0, "error" => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function initiateTracking() {
        $token = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token);

        $booking_id = $this->_request['booking_id'];
        $booking_ref_no = $this->_request['booking_ref_no'];
        $people_id = $this->_request['people_id'];
        $people_name = $this->_request['people_name'];
        $people_contact = $this->_request['people_contact'];

        $sql2 = mysqli_query($this->db, "SELECT u.user_name
			from bookings `b`
			left join user_bookings `ub` on ub.booking_id = b.id
			left join users `u` on u.id = ub.user_id
			WHERE b.id = '$booking_id'");
        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
        $spoc_name = $rlt2['user_name'];

        mysqli_query($this->db, "INSERT into tracking_data (people_id, booking_id, status) VALUES ('$people_id','$booking_id', 1)");
        $id = mysqli_insert_id($this->db);

        //SMS to Employee
        $m = "Hi " . $people_name . "\n" . $spoc_name . ", wants to track your current ride.\nClick on http://testbiz.taxivaxi.in/track/" . $booking_id . " or go to your app to do the needful.\nRgrds,\nTaxiVaxi";
        sendESMS($people_contact, $m);

        $success = array('success' => "1", "error" => "", "response" => "Request Initiated successfully");
        $this->response($this->json($success), 200);
    }

    private function viewTrackingData() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token);

        $booking_id = $this->_request['booking_id'];
        $people_id = $this->_request['people_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from tracking_data where people_id='$people_id' and booking_id='$booking_id' ");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                if ($rlt['status'] == '2') {
                    if ($rlt['lat'] == NULL || $rlt['lng'] == NULL) { //First data not recieved yet from employee
                        $response = array("success" => "0", "error" => "Permission granted, but tracking not started yet!!");
                        $this->response($this->json($response), 200);
                    } else {
                        $date = date("Y-m-d H:i:s");
                        $current_date = new DateTime($date);

                        $date2 = $rlt['updated_at'];
                        $updated_date = new DateTime($date2);

                        $interval = $current_date->diff($updated_date);
                        $min_diff = intval($interval->format("%I"));
                        $sec_diff = intval($interval->format("%S"));

                        if ($min_diff < 1 && $sec_diff < 15) {
                            $result['lat'] = $rlt['lat'];
                            $result['lng'] = $rlt['lng'];

                            $result = array("Location" => $result);
                            $success = array('success' => "1", "error" => "", "response" => $result);
                            $this->response($this->json($success), 200);
                        } else {
                            $response = array("success" => "0", "error" => "Having problem tracking right now!! Check internet connectivity on Employee side!!");
                            $this->response($this->json($response), 200);
                        }
                    }
                } else {
                    $response = array("success" => "0", "error" => "Permission not granted yet!!");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array("success" => "0", "error" => "Request Not Initiated Yet!!");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }

        // If invalid inputs "Bad Request" status message and reason
        $response = array('success' => "0", "error" => "No Result found against the user");
        $this->response($this->json($response), 200);
    }

    // End Spoc
    //--------------------------------------END TRACKING-----------------------------//

  


    private function uploadDutyandExtraSlips() {
        // Request Parameters
        $booking_id = $this->_request['booking_id'];
        $duty_slip_img_string = $this->_request['duty_slip_img_string'];
        $duty_slip_img_ext = $this->_request['duty_slip_img_ext'];
        $other1_img_string = $this->_request['other1_img_string'];
        $other1_img_ext = $this->_request['other1_img_ext'];
        $other2_img_string = $this->_request['other2_img_string'];
        $other2_img_ext = $this->_request['other2_img_ext'];
        $other3_img_string = $this->_request['other3_img_string'];
        $other3_img_ext = $this->_request['other3_img_ext'];
        $other4_img_string = $this->_request['other4_img_string'];
        $other4_img_ext = $this->_request['other4_img_ext'];

        $query = "select * from bookings where reference_no = '$booking_id'";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            try {
                $duty_slip_img_name = $this->save_image($duty_slip_img_string, $duty_slip_img_ext, 'duty_slips', $booking_id);
                $duty_slip_image_url = BASE_URL_IMG . "images/duty_slips/" . $duty_slip_img_name;
                $other1_img_name = $this->save_image($other1_img_string, $other1_img_ext, 'others', 'other1-' . $booking_id);
                $other1_image_url = BASE_URL_IMG . "images/others/" . $other1_img_name;
                $other2_img_name = $this->save_image($other2_img_string, $other2_img_ext, 'others', 'other2-' . $booking_id);
                $other2_image_url = BASE_URL_IMG . "images/others/" . $other2_img_name;
                $other3_img_name = $this->save_image($other3_img_string, $other3_img_ext, 'others', 'other3-' . $booking_id);
                $other3_image_url = BASE_URL_IMG . "images/others/" . $other1_img_name;
                $other4_img_name = $this->save_image($other4_img_string, $other4_img_ext, 'others', 'other4-' . $booking_id);
                $other4_image_url = BASE_URL_IMG . "images/others/" . $other2_img_name;
                $query = "update bookings set duty_slip = '$duty_slip_image_url',other1_slip = '$other1_image_url',other2_slip='$other2_image_url', other3_slip = '$other3_image_url',other4_slip='$other4_image_url' where reference_no = '$booking_id'";
                mysqli_query($this->db, $query);

                $result = array('booking_id' => $booking_id, 'duty_slip' => $duty_slip_image_url, 'other1_slip' => $other1_image_url, 'other2_slip' => $other2_image_url, 'other3_slip' => $other3_image_url, 'other4_slip' => $other4_image_url);
                $result = array('access_token' => $token_id, 'booking' => $result);
                $success = array('success' => "1", 'message' => "Slips added successfully", 'error' => "", "response" => $result);
                $this->response($this->json($success), 200);
            } catch (Exception $e) {
                $response = array('success' => "0", 'error' => $e->getMessage());
                $this->response($this->json($response), 200);
            }
        } else {
            $response = array('success' => "0", 'error' => 'Booking ID does not exist');
            $this->response($this->json($response), 200);
        }
    }

    

    //Get Employee Bookings Broad View
    private function employeeHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->_request['people_id'];
        if(empty($auth_id))
        $auth_id = $this->checkEmployee($token_id);

        try {
            $query = "CALL `employeeBookingsCount`($auth_id)";
            $sql = mysqli_query($this->db, $query);
            $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $total_bookings = array('total_bookings_count' => $result['total_bookings_count'], 'taxi_bookings_count' => $result['taxi_bookings_count'], 'bus_bookings_count' => $result['bus_bookings_count'], 'train_bookings_count' => $result['train_bookings_count'], 'hotel_bookings_count' => $result['hotel_bookings_count'], 'flight_bookings_count' => $result['flight_bookings_count']);

            /* $this->db->next_result();

              $query = "CALL `spocUpcomingBookingsCount`($auth_id)"; */
            /* $sql = mysqli_query($this->db, $query);
              $result = mysqli_fetch_array($sql,MYSQLI_ASSOC); */
            $upcoming_bookings = array('total_bookings_count' => $result['uc_total_bookings_count'], 'taxi_bookings_count' => $result['uc_taxi_bookings_count'], 'bus_bookings_count' => $result['uc_bus_bookings_count'], 'train_bookings_count' => $result['uc_train_bookings_count'], 'hotel_bookings_count' => $result['uc_hotel_bookings_count'], 'flight_bookings_count' => $result['uc_flight_bookings_count']);

            $tomorrow_bookings = array('total_bookings_count' => $result['tom_total_bookings_count'], 'taxi_bookings_count' => $result['tom_taxi_bookings_count'], 'bus_bookings_count' => $result['tom_bus_bookings_count'], 'train_bookings_count' => $result['tom_train_bookings_count'], 'hotel_bookings_count' => $result['tom_hotel_bookings_count'], 'flight_bookings_count' => $result['tom_flight_bookings_count']);

            $pending_bookings = array('total_bookings_count' => $result['pa_total_bookings_count'], 'taxi_bookings_count' => $result['pa_taxi_bookings_count'], 'bus_bookings_count' => $result['pa_bus_bookings_count'], 'train_bookings_count' => $result['pa_train_bookings_count'], 'hotel_bookings_count' => $result['pa_hotel_bookings_count'], 'flight_bookings_count' => $result['pa_flight_bookings_count']);

            $invoice_pending = array('total_bookings_count' => $result['pi_total_bookings_count'], 'taxi_bookings_count' => $result['pi_taxi_bookings_count'], 'bus_bookings_count' => $result['pi_bus_bookings_count'], 'train_bookings_count' => $result['pi_train_bookings_count'], 'hotel_bookings_count' => $result['pi_hotel_bookings_count'], 'flight_bookings_count' => $result['pi_flight_bookings_count']);
            
            $completed_booking = array('total_bookings_count' => $result['td_total_bookings_count'], 'taxi_bookings_count' => $result['td_taxi_bookings_count'], 'bus_bookings_count' => $result['td_bus_bookings_count'], 'train_bookings_count' => $result['td_train_bookings_count'], 'hotel_bookings_count' => $result['td_hotel_bookings_count'], 'flight_bookings_count' => $result['td_flight_bookings_count']);

            //$result = array('access_token' => $token_id,'Bookings'=>$result, 'Amount' => $result2, 'BusBookings' => $result3, 'BusAmount' => $result4, 'TrainBookings' => $train_bookings, 'TrainAmount' => $train_invoices,  'HotelBookings' => $hotel_bookings, 'HotelAmount' => $hotel_invoices);

            $result = array('access_token' => $token_id, 'TotalBookings' => $total_bookings, 'UpcomingBookings' => $upcoming_bookings, 'TomorrowBookings' => $tomorrow_bookings, 'PendingApprovalBookings' => $pending_bookings, "PendingInvoice" => $invoice_pending,"CompletedBookings" => $completed_booking);

            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function uploadDutySlipByEmployee() {
        $token_id = $this->_request['access_token'];
        $employee_id = $this->checkEmployee($token_id);
        $booking_id = $this->_request['booking_id'];

        // Request Parameters 
        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];

        try {
            $img_name = $this->save_image($img_string, $img_ext, 'duty_slips/employee', $booking_id);
            $img_url = BASE_IMG_URL . "duty_slips/employee/" . $img_name;
            $query = "UPDATE bookings set duty_slip_employee = '$img_url', duty_slip_upload_employee_id = '$employee_id' where id = '$booking_id'";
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

    //--------------------------------UTILITY------------------------------//

    function getData($query) {
        $result = mysqli_query($this->db, $query);
        $data = array();
        foreach ($result as $row) {
            $data[] = $row;
        }
        return $data;
    }

    public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL) {
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name)
            $img_name = $image_name . "." . $image_ext;
        else
            $img_name = time() . "." . $image_ext;
        $output_path = BASE_IMG_PATH . $folder_name . "/" . $img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; //return image name to save in database
    }

    private function clean($string) {
        $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
        $string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

        return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
    }

    /*
     * 	Encode array into JSON
     */

    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
    
    private function getEmailContentData($admin_id,$service_type){
        if (empty($service_type)) 
        $service_type='';
        $email_content_record = mysqli_query($this->db, "SELECT id FROM admin_email_customize where admin_email_customize.admin_id = '$admin_id'");
        if (mysqli_num_rows($email_content_record) > 0) {
            $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
            where admin_email_customize.admin_id = '$admin_id' AND service_type='$service_type'");
        
            if (mysqli_num_rows($email_content) > 0) {
                $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
            }else{
               $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
                where admin_email_customize.admin_id = '$admin_id' AND service_type=''");
             $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
            }
        }else{
             
           $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
            where admin_email_customize.admin_id = 0 AND service_type='$service_type'");
          
            if (mysqli_num_rows($email_content) == 0) {
                $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
                where admin_email_customize.admin_id = 0 AND service_type=''");
            }
            $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);  
        }
            
        return $email_content_details;
    }
    
    private function addBusFeedbackBooking()
    {
        $booking_id = $this->_request['booking_id'];
        $rating = $this->_request['rating'];
        $issue_type = $this->_request['issue_type'];
        $issue_detail = $this->_request['issue_detail'];
        $comment = $this->_request['comment'];
        $user_id = $this->_request['user_id'];
        $user_type = $this->_request['user_type'];
        
        try{
            mysqli_query($this->db, "INSERT INTO bus_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");
            
            if (!mysqli_error($this->db)) {
                $success = array('success' => "1", "error" => "", "message" => "Feedback Added Successfully");
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function addFlightFeedbackBooking()
    {
        $booking_id = $this->_request['booking_id'];
        $rating = $this->_request['rating'];
        $issue_type = $this->_request['issue_type'];
         $issue_detail = $this->_request['issue_detail'];
        $comment = $this->_request['comment'];
        $user_id = $this->_request['user_id'];
        $user_type = $this->_request['user_type'];
        
        try{
            mysqli_query($this->db, "INSERT INTO flight_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");
            if (!mysqli_error($this->db)) {
                $success = array('success' => "1", "error" => "", "message" => "Feedback Added Successfully");
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function addHotelFeedbackBooking()

    {

        $booking_id = $this->_request['booking_id'];

        $rating = $this->_request['rating'];

        $issue_type = $this->_request['issue_type'];

        $issue_detail = $this->_request['issue_detail'];

        $comment = $this->_request['comment'];

        $user_id = $this->_request['user_id'];

        $user_type = $this->_request['user_type'];

    

        try{

            mysqli_query($this->db, "INSERT INTO hotel_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");

            if (!mysqli_error($this->db)) {

                $success = array('success' => "1", "error" => "", "message" => "Feedback Added Successfully");

                $this->response($this->json($success), 200);

            }else{

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    private function addTaxiFeedbackBooking()

    {

        $booking_id = $this->_request['booking_id'];

        $rating = $this->_request['rating'];

        $issue_type = $this->_request['issue_type'];

        $issue_detail = $this->_request['issue_detail'];

        $comment = $this->_request['comment'];

        $user_id = $this->_request['user_id'];

        $user_type = $this->_request['user_type'];



        try{

            mysqli_query($this->db, "INSERT INTO taxi_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");

            if (!mysqli_error($this->db)) {

                $success = array('success' => "1", "error" => "", "message" => "Feedback Added Successfully");

                $this->response($this->json($success), 200);

            }else{

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    private function addTrainFeedbackBooking()
    {
        $booking_id = $this->_request['booking_id'];
        $rating = $this->_request['rating'];
        $issue_type = $this->_request['issue_type'];
        $issue_detail = $this->_request['issue_detail'];
        $comment = $this->_request['comment'];
        $user_id = $this->_request['user_id'];
        $user_type = $this->_request['user_type'];
        
        try{
            mysqli_query($this->db, "INSERT INTO train_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");
            if (!mysqli_error($this->db)) {
                $success = array('success' => "1", "error" => "", "message" => "Feedback Added Successfully");
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function rejectEmployeeFlightBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];

        
        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        } else {

            $reason = 'NA';

        }



        $sms_nodes= array();

        try {

            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_employee = '2', employee_cancel_date=now(),status=16,employee_cancel_reason ='$reason' where id = '$booking_id'");

            if ($query) {



                $sqlb = mysqli_query($this->db, "SELECT b.*,u.user_cid, u.user_name, u.email, u.user_contact,ssi.sender_id `sms_sender_id`,

						a.corporate_name,a.is_sms_sent,a.is_whatsapp_sent from flight_bookings `b`

						left join users `u` on b.user_id = u.id

						left join admins `a` on b.admin_id = a.id

                        left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

						where b.id = '$booking_id' ");

                // $resultb = mysqli_fetch_array($sqlb);



                //Generete common varialble for email

                // $pickup_datetime = date();

                if (mysqli_num_rows($sqlb) > 0) {

                    $booking_details = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                    $booking_details['booking_id'] = $booking_details['reference_no'];

                    $ref_no = $booking_details['reference_no'];

                    $admin_id = $booking_details['admin_id'];

                    $sms_sender_id = $booking_details['sms_sender_id'];
                    
                    $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                    $is_sms_sent = $booking_details['is_sms_sent'];



                    $sqlt = mysqli_query($this->db, "SELECT

                    p.*

                    from people_flight_bookings `pb`

                    left join people `p` on pb.people_id = p.id

                    where pb.booking_id = '$booking_id'");



                    $oes = array();

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        $oes[] = $resultt;

                    }

                        
                            if ($sms_sender_id == 'COTRAV'){

                                $email_content_details = $this->getEmailContentData($admin_id,'Flight');

                                $mail_body = ctflightBookingRejected($booking_details, $oes, 'spoc', 'oe', $booking_details["user_name"],$email_content_details);
                                
                                if(empty($email_content_details['cc_emails']))
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Flight Booking Rejected",$mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                
                            }
                    

                    

                    foreach ($oes as $oe) 

                    {

                       

                            if ($sms_sender_id == 'TXIVXI'){

                                // $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);

                                // $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body,"",'flight@cotrav.co',"","","");

                            }else if ($sms_sender_id == 'COTRAV'){

                                $email_content_details = $this->getEmailContentData($admin_id,'Flight');

                                $mail_body = ctflightBookingRejected($booking_details, $oes, 'employee', 'oe', $oe["people_name"],$email_content_details);

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Flight Booking Rejected",$mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                
                            }

                           

                        

                    }

                    

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }

                

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);



                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Cancel!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    
    private function rejectEmployeeHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];

        

        

        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        } else {

            $reason = 'NA';

        }

        

        $sms_nodes = array();

        try {

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_employee = '2', employee_cancel_date=now(),status='Cancelled By Employee',employee_cancel_reason = '$reason'  where id = '$booking_id'");

            if ($query) {



                $sqlb = mysqli_query($this->db, "SELECT b.*,u.user_cid, u.user_name, u.email, u.user_contact,

						a.corporate_name from hotel_bookings `b`

						left join users `u` on b.user_id = u.id

						left join admins `a` on b.admin_id = a.id

						where b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb);



                //Generete common varialble for email

                // $pickup_datetime = date();

                $booking_details['reference_no'] = $resultb['reference_no'];



                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					INNER join users `u` on b.user_id = u.id

					INNER join `groups` `g` on b.group_id = g.id

					INNER join group_authenticater `ga` on ga.id = g.authenticater_id

					INNER join subgroups `sg` on b.subgroup_id = sg.id

					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    INNER join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");



                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }



                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];
                
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");



                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                        if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                            $mail_body = cthotelBookingRejected($booking_details, $oes,'spoc',  'oe', $booking_details["user_name"],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }


                foreach ($oes as $oe) {

                    

                        if ($sms_sender_id == 'TXIVXI'){

                            // $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);

                            // $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"",'hotel@cotrav.co',"","","");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                            $mail_body = cthotelBookingRejected($booking_details, $oes,'employee',  'oe', $oe["people_name"],$email_content_details);

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }

                        

                   

                }



    

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);



                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Cancel!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    
    private function rejectEmployeeTaxiBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];

        

        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        } else {

            $reason = 'NA';

        }

        

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT id from bookings where id = '$booking_id' and status_auth_taxivaxi = 0 and pickup_datetime > now()");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'You are not allowed to cancel this booking!'

                );

                $this->response($this->json($response), 200);

            }



            $query = mysqli_query($this->db, "UPDATE bookings set status_employee = '2', employee_cancel_reason = '$reason', employee_cancel_date=now() where id = '$booking_id'");

            if ($query) {



                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");



                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` left join rates `r`

					on b.rate_id = r.id left join taxi_types `tt`

					on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $sms_sender_id = $resultb['sms_sender_id'];
                
                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];
                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                // Generete common varialble for email

                // $pickup_datetime = date();
                
                $booking_details = $resultb;

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                
                $booking_details['employee_cancel_reason'] = $resultb['employee_cancel_reason'];

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local Package';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }



                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }



                if ($resultb['tour_type'] == '0') {

                    $booking_details['car_type'] = 'Sedan';

                } else {

                    $booking_details['car_type'] = $resultb['taxi_type_name'];

                }



                // Generate spoc details for email

                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,

					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from user_bookings `b`

					left join users `u` on b.user_id = u.id

					left join admins `a` on b.admin_id = a.id

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.booking_id = '$booking_id'");

                $c = 1;

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $sms_sender_id = $resultt['sms_sender_id'];
                    
                    $is_whatsapp_sent = $resultt['is_whatsapp_sent'];
                    $is_sms_sent = $resultt['is_sms_sent'];

                    $booking_details['name'] = $resultt['user_name'];

                    $booking_details['email'] = $resultt['email'];

                    $booking_details['user_cid'] = $resultt['user_cid'];

                    $booking_details['user_contact'] = $resultt['user_contact'];

                    $booking_details['corporate_name'] = $resultt['corporate_name'];

                }

                $user_details = '';

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

                    $e = $booking_details['email'];

                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }



                // Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                $employee_details = '';

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                

                $booking_details['booking_id'] = $booking_details['reference_no'];

                
                // Communicate to all employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

					$oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id,'Taxi');
    
                    $mail_body = cttaxiBookingRejected($booking_details,'spoc' , $user_details, $employee_details, $oes, 'spoc', '',$email_content_details);
    
                    if(empty($email_content_details['cc_emails']))
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    
                }


                foreach ($oes as $oe) {

                   

                    if ($sms_sender_id == 'COTRAV'){

                         

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi');

                        $mail_body = cttaxiBookingRejected($booking_details,'employee' , $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                    

                }



                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Cancelled Successfully'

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

                    'error' => 'Could not Cancel!!'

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
    
    
    private function rejectEmployeeTrainBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);
        $booking_id = $this->_request['booking_id'];
        
        
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        } else {
            $reason = 'NA';
        }
        
        $cancellation_charge = 0;
        $total = 0;  //Ticket Price (Will be 0 as the ticket is not assigned)
        $taxivaxi_charge = 0; //Management Fee
        $has_billing_spoc_auth_level = 0;
        $has_billing_admin_auth_level = 0;
        $taxivaxi_charge = 0;
        $taxivaxi_tax_rate = 15;
        $sms_nodes = array();

        $sql = mysqli_query($this->db, "SELECT b.id, b.status_auth_taxivaxi,a.id `admin_id`,a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from train_bookings `b` left join admins `a` on b.admin_id = a.id where b.id = '$booking_id'");
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

            if ($status_auth_taxivaxi > 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }
            $admin_id = $rlt['admin_id'];
            $has_billing_spoc_auth_level = $rlt['has_billing_spoc_auth_level']; //Will be used later
            $has_billing_admin_auth_level = $rlt['has_billing_admin_auth_level']; //Will be used later
            if ($status_auth_taxivaxi == '1')
                $taxivaxi_charge = 100;
            else
                $taxivaxi_charge = 0;
            $taxivaxi_tax_charge = ($taxivaxi_charge * $taxivaxi_tax_rate) / 100;
            $sub_total = $total + $taxivaxi_charge + $taxivaxi_tax_charge;
        } else {
            $response = array('success' => "0", 'error' => 'Invalid Booking ID');
            $this->response($this->json($response), 200);
        }
        try {
            
                if ($sub_total > 0) {
                    mysqli_query($this->db, "INSERT into train_invoice (booking_id,
						total,taxivaxi_charge, taxivaxi_tax_rate, taxivaxi_tax_charge, sub_total,
						is_paid, created, modified, is_cancelled, cancelled_by, cancellation_charge,status)
						VALUES ('$booking_id','$total', '$taxivaxi_charge', '$taxivaxi_tax_rate', '$taxivaxi_tax_charge', '$sub_total',
							0, now(), now(), 1, 'Employee', '$cancellation_charge',8)");
                    $invoice_id = mysqli_insert_id($this->db);
                    $query = mysqli_query($this->db, "UPDATE train_bookings set status_employee = 2, employee_cancel_date=now(),is_invoice = 1, invoice_id = '$invoice_id',employee_cancel_reason = '$reason'  where id = '$booking_id'");
                } else
                    mysqli_query($this->db, "UPDATE train_bookings set status_employee = 2, employee_cancel_date=now(),employee_cancel_reason = '$reason' where id = '$booking_id'");

                if (mysqli_error($this->db)) {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            
                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from train_bookings `b`
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_train_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                // $sms_sender_id = 'COTRAV';
                
                if ($sms_sender_id == 'COTRAV'){
                    $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                    $mail_body = cttrainBookingRejected($booking_details, $oes, 'spoc', $oe["people_name"],$booking_details['user_name'],$email_content_details);
                    
                    if(empty($email_content_details['cc_emails']))
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                }

                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                        $mail_body = cttrainBookingRejected($booking_details, $oes, 'employee', $oe["people_name"],'employee',$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Train Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                    
                }
                
            

            $result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
            //}
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function rejectEmployeeBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);
        $booking_id = $this->_request['booking_id'];
        
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        } else {
            $reason = 'NA';
        }
        
        $cancellation_charge = 0;
        $total = 0;  //Ticket Price (Will be 0 as the ticket is not assigned)
        $taxivaxi_charge = 0; //Management Fee
        $has_billing_spoc_auth_level;
        $has_billing_admin_auth_level;
        $taxivaxi_charge = 0;
        $taxivaxi_tax_rate = 15;
        $sms_nodes = array();
        $sql = mysqli_query($this->db, "SELECT b.id, b.status_auth_taxivaxi,a.id `admin_id`,a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from bus_bookings `b` left join admins `a` on b.admin_id = a.id where b.id = '$booking_id'");
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
            if ($status_auth_taxivaxi > 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }
            $admin_id = $rlt['admin_id'];
            $has_billing_spoc_auth_level = $rlt['has_billing_spoc_auth_level']; //Will be used later
            $has_billing_admin_auth_level = $rlt['has_billing_admin_auth_level']; //Will be used later
            if ($status_auth_taxivaxi == '1')
                $taxivaxi_charge = 100;
            else
                $taxivaxi_charge = 0;
            $taxivaxi_tax_charge = ($taxivaxi_charge * $taxivaxi_tax_rate) / 100;
            $sub_total = $total + $taxivaxi_charge + $taxivaxi_tax_charge;
        } else {
            $response = array('success' => "0", 'error' => 'Invalid Booking ID');
            $this->response($this->json($response), 200);
        }
        try {
            if ($admin_id == '1') {
                mysqli_query($this->db, "INSERT into bus_invoice (booking_id,
					total,taxivaxi_charge, taxivaxi_tax_rate, taxivaxi_tax_charge, sub_total,
					is_paid, created, modified, is_cancelled, cancelled_by, cancellation_charge,status)
					VALUES ('$booking_id','$total', '$taxivaxi_charge', '$taxivaxi_tax_rate', '$taxivaxi_tax_charge', '$sub_total',
						0, now(), now(), 1, ','Employee'', '$cancellation_charge',8)");

                $invoice_id = mysqli_insert_id($this->db);
                $query = mysqli_query($this->db, "UPDATE bus_bookings set status_employee = 2, employee_cancel_reason = '$reason', employee_cancel_date=now(),is_invoice = 1, invoice_id = '$invoice_id' where id = '$booking_id'");
                if (mysqli_error($this->db)) {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }else{
                    $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                    if (mysqli_num_rows($sql) > 0) {
                        $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $booking_details['booking_id'] = $booking_details['reference_no'];
                        $sms_sender_id = $booking_details['sms_sender_id'];
                        
                        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                        $is_sms_sent = $booking_details['is_sms_sent'];

                        $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_bus_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                        $oes = array();
                        while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                            $oes[] = $resultt;
                        }

                        $ref_no = $booking_details['reference_no'];
                        
                        if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = ctbusBookingRejected($booking_details, $oes, $booking_details["user_name"],'spoc',$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }

                        foreach ($oes as $oe) {
                            if ($sms_sender_id == 'TXIVXI'){
                                // $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                                // $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,"",'bus-train@cotrav.co',"","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                                $mail_body = ctbusBookingRejected($booking_details, $oes, $oe["people_name"],'employee',$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                    }
                }
            }else{
                $query = mysqli_query($this->db, "UPDATE bus_bookings set status_employee = '2' , employee_cancel_date = now(), employee_cancel_reason = '$reason' where id = '$booking_id'");

                if ($query) {
                   
                    mysqli_query($this->db, "INSERT INTO bus_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");
                    
                    mysqli_query($this->db, "UPDATE bus_bookings set last_rejected_by = '$auth_id',last_reject_reason = '$reason',last_reject_date = now() where id = '$booking_id'");
    
                    $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");
                    
                    if (mysqli_num_rows($sql) > 0) {
                        
                        $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $sms_sender_id = $booking_details['sms_sender_id'];
                        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                        $is_sms_sent = $booking_details['is_sms_sent'];
                
                        $booking_details['booking_id'] = $booking_details['reference_no'];
                        
                        $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_bus_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                        $oes = array();
                        while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                            $oes[] = $resultt;
                        }

                        
                        $ref_no = $booking_details['reference_no'];
                        
                        if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                            $mail_body = ctbusBookingRejected($booking_details, $oes, $booking_details["user_name"],'spoc',$email_content_details);
                            
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }

                        foreach ($oes as $oe) {
                            if ($sms_sender_id == 'TXIVXI'){
                                // $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                                // $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,"",'hotel@cotrav.co',"","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Bus-Train');
                                $mail_body = ctbusBookingRejected($booking_details, $oes, $oe["people_name"],'employee',$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                    }
                }
    
            }
            $result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
            //}
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    
    private function forgotPasswordLink() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $email = $this->_request['email'];
        $link = $this->_request['link'];
        
        $token = md5(uniqid(mt_rand(), true));
        $expiry_time = date("Y-m-d H:i:s", strtotime('+10 minutes'));
        
        mysqli_query($this->db, "INSERT INTO password_reset_tokens (email, token, expires_at) VALUES ('$email', '$token', '$expiry_time')");
        
        // Send this in link
        $link = $link . '/' . urlencode($token) . '&email=' . urlencode(base64_encode($email));
        
        
        // $encryptedEmail = urlencode(base64_encode($email));
        
        // $link = $link . '/' .$encryptedEmail;
        
        


        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($email)) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    
                    $sql = mysqli_query($this->db, "SELECT * from people where people_email = '$email' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        
                        $name = $result['people_name'];
                        $admin_id = $result['admin_id'];
                        
                        $email_content_details = $this->getEmailContentData($spoc_details['admin_id'],'');
                        $short_name = $email_content_details['short_name'];
                        $regards = $email_content_details['regards'];
                            
                        $body = "Dear " . $name . ",<br><br>Welcome to $short_name!!!<br><br>Please click the link below to reset your password:<br><br> $link <br><br><span style='color:red'><b>Note:</b> This link will expire in <b>10 minutes</b>. If it expires, please request a new one.</span><br><br>Regards,<br>$regards Team";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$email, $short_name. " | Reset Your Password", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");

                        $result = array(
                            'access_token' => $token,
                            'user' => $result
                        );
                        $success = array(
                            'success' => "1",
                            "error" => "",
                            "response" => $result
                        );
                        $this->response($this->json($success), 200);
                    } else {
                        $sqls = mysqli_query($this->db, "SELECT * from users where username = '$email' AND status = 1 LIMIT 1");
                        
                        if (mysqli_num_rows($sqls) > 0) {
                            $result = mysqli_fetch_array($sqls, MYSQLI_ASSOC);
                        
                            $name = $result['user_name'];
                            $admin_id = $result['admin_id'];
                            
                            $email_content_details = $this->getEmailContentData($spoc_details['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                                
                            $body = "Dear " . $name . ",<br><br>Welcome to $short_name!!!<br><br>Please click the link below to reset your password:<br><br> $link <br><br><span style='color:red'><b>Note:</b> This link will expire in <b>10 minutes</b>. If it expires, please request a new one.</span><br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$email, $short_name. " | Reset Your Password", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
    
                            $result = array(
                                'access_token' => $token,
                                'user' => $result
                            );
                            $success = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                            $this->response($this->json($success), 200);
                            
                        }else{
                            $sql1 = mysqli_query($this->db, "SELECT * from subgroup_authenticater where email = '$email' LIMIT 1");
                        
                            if (mysqli_num_rows($sql1) > 0) {
                                $result = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                            
                                $name = $result['name'];
                                $admin_id = $result['admin_id'];
                                
                                $email_content_details = $this->getEmailContentData($spoc_details['admin_id'],'');
                                $short_name = $email_content_details['short_name'];
                                $regards = $email_content_details['regards'];
                                    
                                $body = "Dear " . $name . ",<br><br>Welcome to $short_name!!!<br><br>Please click the link below to reset your password:<br><br> $link <br><br><span style='color:red'><b>Note:</b> This link will expire in <b>10 minutes</b>. If it expires, please request a new one.</span><br><br>Regards,<br>$regards Team";
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$email, $short_name. " | Reset Your Password", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
        
                                $result = array(
                                    'access_token' => $token,
                                    'user' => $result
                                );
                                $success = array(
                                    'success' => "1",
                                    "error" => "",
                                    "response" => $result
                                );
                                $this->response($this->json($success), 200);
                                
                            }else{
                                $sql2 = mysqli_query($this->db, "SELECT * from group_authenticater where email = '$email'  LIMIT 1");
                        
                                if (mysqli_num_rows($sql2) > 0) {
                                    $result = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                                
                                    $name = $result['name'];
                                    $admin_id = $result['admin_id'];
                                    
                                    $email_content_details = $this->getEmailContentData($spoc_details['admin_id'],'');
                                    $short_name = $email_content_details['short_name'];
                                    $regards = $email_content_details['regards'];
                                        
                                    $body = "Dear " . $name . ",<br><br>Welcome to $short_name!!!<br><br>Please click the link below to reset your password:<br><br> $link <br><br><span style='color:red'><b>Note:</b> This link will expire in <b>10 minutes</b>. If it expires, please request a new one.</span><br><br>Regards,<br>$regards Team";
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$email, $short_name. " | Reset Your Password", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
            
                                    $result = array(
                                        'access_token' => $token,
                                        'user' => $result
                                    );
                                    $success = array(
                                        'success' => "1",
                                        "error" => "",
                                        "response" => $result
                                    );
                                    $this->response($this->json($success), 200);
                                    
                                }else{
                                    $sqla = mysqli_query($this->db, "SELECT * from admin_logins where email = '$email' LIMIT 1");
                        
                                    if (mysqli_num_rows($sqla) > 0) {
                                        $result = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                                    
                                        $name = $result['name'];
                                        $admin_id = $result['admin_id'];
                                        
                                        $email_content_details = $this->getEmailContentData($spoc_details['admin_id'],'');
                                        $short_name = $email_content_details['short_name'];
                                        $regards = $email_content_details['regards'];
                                            
                                        $body = "Dear " . $name . ",<br><br>Welcome to $short_name!!!<br><br>Please click the link below to reset your password:<br><br> $link <br><br><span style='color:red'><b>Note:</b> This link will expire in <b>10 minutes</b>. If it expires, please request a new one.</span><br><br>Regards,<br>$regards Team";
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$email, $short_name. " | Reset Your Password", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                
                                        $result = array(
                                            'access_token' => $token,
                                            'user' => $result
                                        );
                                        $success = array(
                                            'success' => "1",
                                            "error" => "",
                                            "response" => $result
                                        );
                                        $this->response($this->json($success), 200);
                                        
                                    }else{
                                        $response = array(
                                            'success' => "0",
                                            'error' => "Eamil Not Found. Please contact your Admin"
                                        );
                                        $this->response($this->json($response), 200);
                                    }
                                }
                            }
                        }
                        
                    }
                    
                        
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Username"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username/Email"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 406);
        }

        // If invalid inputs "Bad Request" status message and reason
        $response = array(
            'success' => "0",
            "error" => "Please Enter Username and Password"
        );
        $this->response($this->json($response), 200);
    }
    
    
    private function changePassword() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }
        
        $link =$this->_request['link'];
        
        $parts = explode('&email=', $link);

        if (count($parts) !== 2) {
            $this->response($this->json([
                'success' => "0",
                'error' => "Invalid link format"
            ]), 200);
        }
        
        
        
        $token = urldecode($parts[0]);
        $email = base64_decode(urldecode($parts[1])); 

        // echo $token;die;
        $password = $this->_request['password'];
        $confirm_password = $this->_request['confirm_password'];
        
        // Lookup token
        $sql = mysqli_query($this->db, "SELECT * FROM password_reset_tokens WHERE email = '$email' AND token = '$token' LIMIT 1");
        if (mysqli_num_rows($sql) == 0) {
            $this->response($this->json([
                'success' => "0",
                'error' => "Invalid or expired token"
            ]), 200);
        }
        
        $row = mysqli_fetch_assoc($sql);
        if (strtotime($row['expires_at']) < time()) {
            $this->response($this->json([
                'success' => "0",
                'error' => "Token expired. Please request a new reset link."
            ]), 200);
        }
        
        if($password != $confirm_password){
            $response = array(
                'success' => "0",
                "error" => "Entered Password and Confirm Password fields are identical."
            );
            $this->response($this->json($response), 200);
        }
        
        
        $enc_pwd = md5($password);


        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($email)) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    
                    $query = "SELECT * from people where people_email = '$email' LIMIT 1";
                    $sql = mysqli_query($this->db, $query);
                        
                    if (mysqli_num_rows($sql) > 0) {
                        mysqli_query($this->db, "UPDATE people SET employee_password = '$enc_pwd' WHERE people_email = '$email'");
                    }
                    
                    
                    $sql = mysqli_query($this->db, "select * from users where username = '$email'");
                    if (mysqli_num_rows($sql) > 0) {
                       mysqli_query($this->db, "UPDATE users SET password = '$enc_pwd' WHERE username = '$email'");
                    }
                    
                    
                    $query = "SELECT * from subgroup_authenticater where email = '$email' LIMIT 1";
                    $sql = mysqli_query($this->db, $query);
                        
                    if (mysqli_num_rows($sql) > 0) {
                        mysqli_query($this->db, "UPDATE subgroup_authenticater SET password = '$enc_pwd' WHERE email = '$email'");
                    }
                    
                    
                    $query = "SELECT * from group_authenticater where email = '$email' LIMIT 1";
                    $sql = mysqli_query($this->db, $query);
                        
                    if (mysqli_num_rows($sql) > 0) {
                        mysqli_query($this->db, "UPDATE group_authenticater SET password = '$enc_pwd' WHERE email = '$email'");
                    }
                    
                    
                    $query = "SELECT * from admin_logins where email = '$email' LIMIT 1";
                    $sql = mysqli_query($this->db, $query);
                        
                    if (mysqli_num_rows($sql) > 0) {
                        mysqli_query($this->db, "UPDATE admin_logins SET password = '$enc_pwd' WHERE email = '$email'");
                    }
                    
                    
                    
                    
                    $response = array(
                        'success' => "1",
                        'error' => "Password Updated Successfully"
                    );
                    
                    $this->response($this->json($response), 200);
                        
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Username"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username/Email"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 406);
        }

        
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

    private function getPeopleEmailsCsv($oes,$cotrav_service_email) {
        $emails = [];
        foreach ($oes as $oe) {
            if (!empty($oe['people_email'])) {
                $emails[] = $oe['people_email'];
            }
        }
        return implode(',', $emails);
    }

    private function buildCcList($oes, $spoc_email, $cc_emails, $cotrav_service_email, $approver_emails) {
    $emails = [];

    if (!empty($oes)) {
        $oe_emails = $this->getPeopleEmailsCsv($oes,$cotrav_service_email); 
        if (!empty($oe_emails)) {
            $emails = array_merge($emails, explode(',', $oe_emails));
        }
    }

    if (!empty($spoc_email)) {
        $emails[] = $spoc_email;
    }

    if (!empty($cc_emails)) {
        $emails = array_merge($emails, explode(',', $cc_emails));
    }

    if (!empty($cotrav_service_email)) {
        $emails[] = $cotrav_service_email;
    }

    if (!empty($approver_emails)) {
        $emails = array_merge($emails, explode(',', $approver_emails));
    }

    $emails = array_filter(array_unique(array_map('trim', $emails)));

    return implode(',', $emails);
    }

    private function getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type, $sms_sender_id, $has_auth_level,$cotrav_service_email,$event)
    {
         
        $emailSendDetails = array();
        // Get is_email_send_to_spoc
        if ($booking_details['no_of_seats'] == 1) {
            $people_cid = $oes[0]['people_cid'];
            if(empty($people_cid)){
               $this->response($this->json(array('success' => "0", 'error' => 'People CID is empty')), 200);
            }
            $sql = mysqli_query($this->db, "select is_email_send_to_spoc from people where people_cid = '$people_cid' LIMIT 1");
        } else {
            $sql = mysqli_query($this->db, "select is_email_send_to_spoc from admins where id = '$admin_id' LIMIT 1");
        }

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $emailSendDetails['is_email_send_to_spoc'] = $rlt['is_email_send_to_spoc'];
        $spoc_email = ($emailSendDetails['is_email_send_to_spoc'] == 1) ? $booking_details['email'] : '';
        if($booking_details['approver1_email']!=$booking_details['approver2_email'])
        $approver_emails = $booking_details['approver1_email']."," . $booking_details['approver2_email'];
        else
        $approver_emails = $booking_details['approver1_email'];
        
        $email_content_details = [];
        if ($sms_sender_id == 'COTRAV') {
            $email_content_details = $this->getEmailContentData($admin_id, $service_type);
        }
            // Get TO and CC
            if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;

                    }elseif($event=='Approved'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                        $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                         $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
                         $emailSendDetails['cc_email'] = $cc;
                    }
                }else {

                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                        $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,'');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                         $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }
            } else {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Approved'){
                        $emailSendDetails['to'] = $booking_details['email'];
                        $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $booking_details['email'];
                         $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }else {

                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $booking_details['email'];
                        $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $booking_details['email'];
                         $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }
            }
        return $emailSendDetails;
    }
    
    private function employeeDashboardUpcomingBookings(){
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkPeople($token_id);
        
        try {
            
                $query = "SELECT bb.*,i.ticket
					from bus_bookings `bb`
					left join people_bus_bookings psb on psb.booking_id = bb.id
    				left join bus_invoice `i` on i.booking_id = bb.id
    				where psb.people_id = $people_id
                    AND bb.date_of_journey >= CURDATE() and bb.status_auth_taxivaxi = 3
                    AND bb.status_spoc != 2 AND bb.status_employee != 2 AND bb.status_auth1 != 2 AND bb.status_auth2 != 2 AND i.status != 8
                    ORDER BY bb.date_of_journey ASC
    				limit 1";
    				
    				// echo $query;die;
            
                $sql = mysqli_query($this->db,$query );
					
				$booking =[];	

                if (mysqli_num_rows($sql) > 0) {
                    $bus = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                     $status_spoc = $bus['status_spoc'];
						$status_employee = $bus['status_employee'];
						$status_auth1 = $bus['status_auth1'];
						$status_auth2 = $bus['status_auth2'];
						$status_auth_taxivaxi = $bus['status_auth_taxivaxi'];

						
						$status_company = 'NA';

						if($status_spoc == '2')
							$status_company = "Cancelled | SPOC";
						elseif($status_employee == '2')
							$status_company = "Cancelled | Employee";
						elseif($status_auth1 == '0' && $status_auth2 == '0')
							$status_company = 'Pending for Approval';
						elseif($status_auth1 == '2' || $status_auth2 == '2')
							$status_company = 'Rejected | Approver';
						elseif($status_auth1 == '1' || $status_auth2 == '1')
							$status_company = 'Approved';


						$bus['status_company'] = $status_company;
						
                    $bookings['bus'] =$bus;
                    
                }
                
                
                $query1 = "SELECT bb.*,i.ticket,i.voucher
					from flight_bookings `bb`
					left join people_flight_bookings psb on psb.booking_id = bb.id
    				left join flight_invoice `i` on i.booking_id = bb.id
    				where psb.people_id = $people_id
                    AND bb.departure_date >= CURDATE() and bb.status_auth_taxivaxi = 3
                    AND bb.status_spoc != 2 AND bb.status_employee != 2 AND bb.status_approver != 2 AND i.status != 8
                    ORDER BY bb.departure_date ASC
    				limit 1";
    				
    				// echo $query;die;
            
                $sql1 = mysqli_query($this->db,$query1);
					
				if (mysqli_num_rows($sql1) > 0) {
                    $flight = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                    
                    $status_spoc = $flight['status_spoc'];
                    $status_employee = $flight['status_employee'];
                    $status_approver = $flight['status_approver'];
                    $status_auth_taxivaxi = $flight['status_auth_taxivaxi'];

                    

                    $status_company = 'NA';
                    if ($status_spoc == '2')
                        $status_company = "Cancelled | SPOC";
                    elseif ($status_employee == '2')
                        $status_company = "Cancelled | Employee";
                    elseif ($status_approver == '0')
                        $status_company = 'Pending for Approval';
                    elseif ($status_approver == '1')
                        $status_company = 'Approved';
                    elseif ($status_approver == '2')
                        $status_company = 'Rejected | Approver';

                    

                    $flight['status_company'] = $status_company;
                    $bookings['flight'] =$flight;
                    
                }
                
                $query2 = "SELECT bb.*,i.hotel_voucher,i.voucher
					from hotel_bookings `bb`
					left join people_hotel_bookings psb on psb.booking_id = bb.id
    				left join hotel_invoice `i` on i.booking_id = bb.id
    				where psb.people_id = $people_id
                    AND bb.arrival_datetime >= CURDATE() and bb.status_auth_taxivaxi = 3
                    AND bb.status_spoc != 2 AND bb.status_employee != 2 AND bb.status_auth1 != 2 AND bb.status_auth2 != 2 AND i.status != 8
                    ORDER BY bb.arrival_datetime ASC
    				limit 1";
    				
    				// echo $query;die;
            
                $sql2 = mysqli_query($this->db,$query2);
					
				if (mysqli_num_rows($sql2) > 0) {
                    $hotel = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                    
                    $status_spoc = $hotel['status_spoc'];
                    $status_employee = $hotel['status_employee'];
                    $status_auth1 = $hotel['status_auth1'];
                    $status_auth2 = $hotel['status_auth2'];
                    $status_auth_taxivaxi = $hotel['status_auth_taxivaxi'];

                   $status_company = 'NA';
                    

                    if ($status_spoc == '2')
                        $status_company = "Cancelled | SPOC";
                    elseif ($status_employee == '2')
                        $status_company = "Cancelled | Employee";
                    elseif ($status_auth1 == '0' && $status_auth2 == '0')
                        $status_company = 'Pending for Approval';
                    elseif ($status_auth1 == '1' || $status_auth2 == '1')
                        $status_company = 'Approved';
                    elseif ($status_auth1 == '2' || $status_auth2 == '2')
                        $status_company = 'Rejected | Approver';

                    $hotel['status_company'] = $status_company;
                    
                    $bookings['hotel'] =$hotel;
                    
                }
                
                
                $query3 = "SELECT bb.*,tm.name `taxi_model_name_o`
					from bookings `bb`
					left join taxi_models `tm` on bb.taxi_model_id = tm.id
					left join people_bookings psb on psb.booking_id = bb.id
    				left join invoice `i` on i.booking_id = bb.id
    				where psb.people_id = $people_id
                    AND bb.pickup_datetime >= CURDATE() and bb.status_auth_taxivaxi = 3
                    AND bb.status_user != 2 AND bb.status_employee != 2 AND bb.status_auth1 != 2 AND bb.status_auth2 != 2 
                    ORDER BY bb.pickup_datetime ASC
    				limit 1";
    				
    				// echo $query;die;
            
                $sql3= mysqli_query($this->db,$query3);
					
				if (mysqli_num_rows($sql3) > 0) {
                    $taxi = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
                    
                    $status_spoc = $taxi['status_user'];
						$status_employee = $taxi['status_employee'];
						$status_auth1 = $taxi['status_auth1'];
						$status_auth2 = $taxi['status_auth2'];
						$status_auth_taxivaxi = $taxi['status_auth_taxivaxi'];

						
						$status_company = 'NA';

						if($status_spoc == '2')
							$status_company = "Cancelled | SPOC";
						elseif($status_employee == '2')
							$status_company = "Cancelled | Employee";
						elseif($status_auth1 == '0' && $status_auth2 == '0')
							$status_company = 'Pending for Approval';
						elseif($status_auth1 == '2' || $status_auth2 == '2')
							$status_company = 'Rejected | Approver';
						elseif($status_auth1 == '1' || $status_auth2 == '1')
							$status_company = 'Approved';


						$taxi['status_company'] = $status_company;
						
                    $bookings['taxi'] =$taxi;
                    
                }
                
                
                $query4 = "SELECT bb.*,i.ticket
					from train_bookings `bb`
					left join people_train_bookings psb on psb.booking_id = bb.id
    				left join train_invoice `i` on i.booking_id = bb.id
    				where psb.people_id = $people_id
                    AND bb.date_of_journey >= CURDATE() and bb.status_auth_taxivaxi = 3
                    AND bb.status_spoc != 2 AND bb.status_employee != 2 AND bb.status_auth1 != 2 AND bb.status_auth2 != 2 AND i.status != 8
                    ORDER BY bb.date_of_journey ASC
    				limit 1";
    				
    				// echo $query;die;
            
                $sql4 = mysqli_query($this->db,$query4);
					
				if (mysqli_num_rows($sql4) > 0) {
                    $train = mysqli_fetch_array($sql4, MYSQLI_ASSOC);
                    
                        $status_spoc = $train['status_spoc'];
						$status_employee = $train['status_employee'];
						$status_auth1 = $train['status_auth1'];
						$status_auth2 = $train['status_auth2'];
						$status_auth_taxivaxi = $train['status_auth_taxivaxi'];

						
						$status_company = 'NA';

						if($status_spoc == '2')
							$status_company = "Cancelled | SPOC";
						elseif($status_employee == '2')
							$status_company = "Cancelled | Employee";
						elseif($status_auth1 == '0' && $status_auth2 == '0')
							$status_company = 'Pending for Approval';
						elseif($status_auth1 == '2' || $status_auth2 == '2')
							$status_company = 'Rejected | Approver';
						elseif($status_auth1 == '1' || $status_auth2 == '1')
							$status_company = 'Approved';


						$train['status_company'] = $status_company;
						
                    $bookings['train'] =$train;
                    
                }
                
                
                $result = array('access_token' => $token_id, 'Bookings' => $bookings);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            
            
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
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
    
        
    private function getAllAuthTwoDashboardUpcomingBookings(){
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
       
            
        try {

    		    $query=" SELECT b.*,g.zone_name, u.user_name, a.has_multilevel_approval_required,
                u.user_contact, u.email AS `user_email`,  i.spoc_accept_time, 
                i.admin_accept_time, i.is_billed,  i.status AS `invoice_status`, 
                GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
            FROM bus_bookings AS `b`
                LEFT JOIN bus_invoice AS `i` ON b.invoice_id = i.id 
                LEFT JOIN users AS `u` ON b.user_id = u.id
                LEFT JOIN admins AS `a` ON b.admin_id = a.id
                LEFT JOIN subgroups AS `sg` ON b.subgroup_id = sg.id
                LEFT JOIN `groups` AS `g` ON b.group_id = g.id
                LEFT JOIN people_bus_bookings AS pb ON b.id = pb.booking_id
                LEFT JOIN people AS p ON pb.people_id = p.id
            WHERE 
                b.date_of_journey >= CURDATE() and b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 = 0
                AND ((IFNULL(a.has_multilevel_approval_required, '0') = '1' AND b.status_auth1 IN (0,1)) OR (IFNULL(a.has_multilevel_approval_required, '0') != '1' AND b.status_auth1 = 0))
                AND b.group_id in (select id from `groups` where authenticater_id = '$auth_id') 
                AND (b.is_invoice = 0 
                    OR i.status IN (1, 2, 3, 6, 7)
                ) 
            GROUP BY b.id
            ORDER BY b.date_of_journey ASC LIMIT 1";
    				
    				// echo $query;die;
            
                $sql = mysqli_query($this->db,$query );
					
				$booking =[];	

                if (mysqli_num_rows($sql) > 0) {
                    $bus = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                     $status_spoc = $bus['status_spoc'];
						$status_employee = $bus['status_employee'];
						$status_auth1 = $bus['status_auth1'];
						$status_auth2 = $bus['status_auth2'];
						$status_auth_taxivaxi = $bus['status_auth_taxivaxi'];
                        $has_multilevel_approval_required = isset($bus['has_multilevel_approval_required']) ? $bus['has_multilevel_approval_required'] : '0';
						
						$status_company = $this->getBusCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);

						$bus['status_company'] = $status_company;
						
                    $bookings['bus'] =$bus;
                    
                }

    			$query1="SELECT b.*,
						sg.subgroup_name, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time,
						GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
						from flight_bookings `b`
						left join flight_invoice `i` on b.invoice_id = i.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_flight_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
						where b.departure_date >= CURDATE() and b.status_spoc != 2 AND b.status_employee != 2 AND b.status_approver = 0 AND b.group_id in (select id from `groups` where authenticater_id = '$auth_id')
						GROUP BY b.id order by b.departure_date ASC LIMIT 1";
    				
    				// echo $query1;die;
            
                $sql1 = mysqli_query($this->db,$query1);
					
				if (mysqli_num_rows($sql1) > 0) {
                    $flight = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                    
                    $status_spoc = $flight['status_spoc'];
                    $status_employee = $flight['status_employee'];
                    $status_approver = $flight['status_approver'];
                    $status_auth_taxivaxi = $flight['status_auth_taxivaxi'];

                    
                    $status_company = 'NA';
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                    } elseif ($status_approver == '0') {
                        $status_company = 'Pending | Approver';
                    } elseif ($status_approver == '2') {
                        $status_company = 'Rejected | Approver';
                    } elseif ($status_approver == '1') {
                        $status_company = 'Approved';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                    }

                    $flight['status_company'] = $status_company;
                    $bookings['flight'] =$flight;
                    
                }

    			$query2="SELECT b.*, r.name `room_type_name`, r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`,
                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
						from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join room_types `r2` on b.room_type_2 = r2.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
						where b.arrival_datetime >= CURDATE() and b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 = 0 AND b.status_auth2 = 0 and b.group_id in (select id from `groups` where authenticater_id = '$auth_id')  
						group by b.id order by b.arrival_datetime ASC limit 1";
    				// echo $query;die;
            
                $sql2 = mysqli_query($this->db,$query2);
					
				if (mysqli_num_rows($sql2) > 0) {
                    $hotel = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                    
                    $status_spoc = $hotel['status_spoc'];
                    $status_employee = $hotel['status_employee'];
                    $status_auth1 = $hotel['status_auth1'];
                    $status_auth2 = $hotel['status_auth2'];
                    $status_auth_taxivaxi = $hotel['status_auth_taxivaxi'];

                   $status_company = 'NA';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                    } elseif ($status_auth1 == '1' || $status_auth2 == '1') {
                        $status_company = 'Approved';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                    }

                    $hotel['status_company'] = $status_company;
                    
                    $bookings['hotel'] =$hotel;
                    
                }
                

    			$query3=" SELECT b.*, tt.name AS `taxi_type_name`,  g.zone_name, u.user_name,  u.user_contact,  u.email AS `user_email`,  i.created AS `invoice_created`, i.spoc_accept_time,  i.admin_accept_time, 
                    i.is_billed, i.status AS `invoice_status`, r.package_name `rate_name`,
                    GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details FROM `bookings` AS `b`
                    LEFT JOIN `invoice` AS `i` ON b.invoice_id = i.id 
                    LEFT JOIN `user_bookings` AS `ub` ON ub.booking_id = b.id 
                    LEFT JOIN `users` AS `u` ON ub.user_id = u.id
                    LEFT JOIN `subgroups` AS `sg` ON b.subgroup_id = sg.id
                    LEFT JOIN `groups` AS `g` ON b.group_id = g.id
                    LEFT JOIN `taxi_types` AS `tt` ON b.taxi_type_id = tt.id
                    LEFT JOIN `rates` `r` ON b.rate_id = r.id
                    LEFT JOIN people_bookings AS pb ON b.id = pb.booking_id
                    LEFT JOIN people AS p ON pb.people_id = p.id
                    WHERE b.pickup_datetime >= CURDATE() AND b.status_user != 2 AND b.status_employee != 2 AND b.status_auth1 = 0 AND b.status_auth2 = 0 AND
                        b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id = $auth_id) 
                        AND (b.is_invoice = 0 OR i.status IN (1, 2, 3, 6, 7) ) 
                    GROUP BY b.id
                    ORDER BY b.pickup_datetime ASC LIMIT 1";
    				
    				// echo $query;die;
            
                $sql3= mysqli_query($this->db,$query3);
					
				if (mysqli_num_rows($sql3) > 0) {
                    $taxi = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
                    
                    $status_spoc = $taxi['status_user'];
						$status_employee = $taxi['status_employee'];
						$status_auth1 = $taxi['status_auth1'];
						$status_auth2 = $taxi['status_auth2'];
						$status_auth_taxivaxi = $taxi['status_auth_taxivaxi'];

						
						$status_company = 'NA';

						if ($status_spoc == '2') {
                            $status_company = 'Cancelled | SPOC';
                        } elseif ($status_employee == '2') {
                            $status_company = 'Cancelled | Employee';
                        } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                            $status_company = 'Pending | Approver';
                        } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                            $status_company = 'Rejected | Approver';
                        } else {
                            $status_company = 'Approved';
                        }

						$taxi['status_company'] = $status_company;
						
                    $bookings['taxi'] =$taxi;
                    
                }
                
    			$query4 = "SELECT b.*, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`,i.spoc_accept_time, i.admin_accept_time, i.status `invoice_status`,
                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
						from train_bookings `b`
						left join train_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_train_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
						where b.date_of_journey >= CURDATE() AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2  AND b.status_auth1 = 0 AND b.status_auth2 = 0 AND b.group_id in (select id from `groups` where authenticater_id = '$auth_id') GROUP BY b.id order by b.date_of_journey asc LIMIT 1";
    				
    				// echo $query;die;
            
                $sql4 = mysqli_query($this->db,$query4);
					
				if (mysqli_num_rows($sql4) > 0) {
                    $train = mysqli_fetch_array($sql4, MYSQLI_ASSOC);
                    
                        $status_spoc = $train['status_spoc'];
						$status_employee = $train['status_employee'];
						$status_auth1 = $train['status_auth1'];
						$status_auth2 = $train['status_auth2'];
						$status_auth_taxivaxi = $train['status_auth_taxivaxi'];

						$status_company = 'NA';
						if ($status_spoc == '2') {
                            $status_company = 'Cancelled | SPOC';
                        } elseif ($status_employee == '2') {
                            $status_company = 'Cancelled | Employee';
                        } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                            $status_company = 'Pending | Approver';
                        } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                            $status_company = 'Rejected | Approver';
                        } else {
                            $status_company = 'Approved';
                        }


						$train['status_company'] = $status_company;
						
                    $bookings['train'] =$train;
                    
                }
                
                
                $result = array('access_token' => $token_id, 'Bookings' => $bookings);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            
            
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getPeopleFrequentFlyerDetails() {
        $token_id = $this->_request['access_token'];
        $people_id=$this->_request['people_id'];
        if(empty($people_id))
        $people_id = $this->checkEmployee($token_id);
      
        try {
            $sql = mysqli_query($this->db, "SELECT a.airline_short_name `airline_name`,ff.loyalty_number,ff.frequent_flyer_no from people_frequent_flyer_details `ff` INNER JOIN airlines `a` ON ff.airline_id=a.id where ff.people_id='$people_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'frequent_flyer_details' => $result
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
    
    private function getTaxivaxiRMNumbers($user_id)
    {
            $sql = mysqli_query($this->db,  "SELECT ta.contact_no FROM taxivaxi_admins `ta` INNER JOIN users `a` ON FIND_IN_SET(ta.id, a.hotel_rm_ids) WHERE a.id = '$user_id'");

            $contacts = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $contacts[] = $row['contact_no'];
            }

            $contact_numbers = implode(',', $contacts);

            return $contact_numbers;
    }
    
    private function getPeopleDetails() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->_request['people_id'];
        if(empty($auth_id))
        $auth_id = $this->checkEmployee($token_id);
        try {
                $query = "SELECT p.*,g.group_name,sg.subgroup_name,s.user_name `spoc_name`,d.name as designation_name,b.band_name,rm.people_name as reporting_manager_name,c.name as city_name,rm.people_cid as rm_people_cid,rmd.name as rm_designation
					from people `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join designations `d` on d.id = p.designation
					left join bands `b` on b.id = d.band_id
					left join people `rm` on rm.id = p.reporting_manager_id
					left join designations `rmd` on rmd.id = rm.designation
					left join cities `c` on c.id = p.home_city
					left join users `s` on p.user_id = s.id WHERE p.id = '$auth_id'";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Employee Name'] = $rlt['people_name'];
                    $rlt2['SPOC'] = $rlt['spoc_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['EMP ID'] = $rlt['people_cid'];
                    $rlt2['Email'] = $rlt['people_email'];
                    $rlt2['Contact'] = $rlt['people_contact'];
                    $rlt2['Age'] = $rlt['age'];
                    $rlt2['Gender'] = $rlt['gender'];
                    $rlt2['ID Proof Type'] = $rlt['id_proof_type'];
                    $rlt2['ID Proof No'] = $rlt['id_proof_no'];
                    $rlt2['Department'] = $rlt['department'];
                    $rlt2['Designation'] = $rlt['designation'];
                    $rlt2['band_name'] = $rlt['band_name'];
                    $rlt2['Band'] = $rlt['band'];
                    $rlt2['Reporting Manager'] = $rlt['reporting_manager_name'];
                    $rlt2['Home Location'] = $rlt['home_city'];
                    if( $rlt['is_active'] =='1')
                    $rlt2['Status'] = 'Active';
                    else
                    $rlt2['Status'] = 'Deactive';
                    
                    $booking_access = $rlt['has_booking_access']; 
                    
                    $rlt2['booking_access'] =$booking_access;
                    $rlt['booking_access'] = explode(',', $booking_access);
                    
                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }

                //var_dump($result); die;

                if ($is_client == '1') {
                    if (!empty($_POST)) {
                        /* Useful $_POST Variables coming from the plugin */
                        $draw = $_POST["draw"]; // counter used by DataTables to ensure that the Ajax returns from server-side processing requests are drawn in sequence by DataTables
                        $orderByColumnIndex = $_POST['order'][0]['column']; // index of the sorting column (0 index based - i.e. 0 is the first record)
                        $orderBy = $_POST['columns'][$orderByColumnIndex]['data']; // Get name of the sorting column from its index
                        $orderType = $_POST['order'][0]['dir']; // ASC or DESC
                        $start = $_POST["start"]; // Paging first record indicator.
                        $length = $_POST['length']; // Number of records that the table can display in the current draw
                        /* END of POST variables */

                        $data = $result;

                        $recordsTotal = count($result);
                        /* SEARCH CASE : Filtered data */
                        if (!empty($_POST['search']['value'])) {

                            /* WHERE Clause for searching */
                            for ($i = 0; $i < count($_POST['columns']); $i++) {
                                $column = $_POST['columns'][$i]['data']; // we get the name of each column using its index from POST request
                                $where[] = "$column like '%" . $_POST['search']['value'] . "%'";
                            }
                            $where = "AND " . implode(" OR ", $where); // id like '%searchValue%' or name like '%searchValue%' ....
                            /* End WHERE */

                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from people `p`
										left join `groups` `g` on p.group_id = g.id
										left join subgroups `sg` on p.subgroup_id = sg.id
										left join users `s` on p.user_id = s.id
										where p.admin_id =%s %s", $admin_id, $where); // Search query without limit clause (No pagination)

                            $recordsFiltered = count($this->getData($query)); // Count of search result

                            /* SQL Query for search with limit and orderBy clauses */
                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from people `p`
										left join `groups` `g` on p.group_id = g.id
										left join subgroups `sg` on p.subgroup_id = sg.id
										left join users `s` on p.user_id = s.id
										where p.admin_id =%s %s ORDER BY %s %s LIMIT %d, %d", $admin_id, $where, $orderBy, $orderType, $start, $length);
                            $data = $this->getData($query);
                            // $recordsFiltered = count($data);//Count of search result
                        } /* END SEARCH */ else {
                            /* SQL Query for search with limit and orderBy clauses */
                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from people `p`
										left join `groups` `g` on p.group_id = g.id
										left join subgroups `sg` on p.subgroup_id = sg.id
										left join users `s` on p.user_id = s.id
										where p.admin_id =%s ORDER BY %s %s LIMIT %d, %d", $admin_id, $orderBy, $orderType, $start, $length);
                            $data = $this->getData($query);
                            $recordsFiltered = count($data); // Count of search result
                        }

                        /* Response to client before JSON encoding */
                        $response = array(
                            "draw" => intval($draw),
                            "recordsTotal" => $recordsTotal,
                            "recordsFiltered" => $recordsFiltered,
                            "data" => $data
                        );

                        //echo json_encode($response);
                        //die();
                    }
                }

                $result = array(
                    'access_token' => $token_id,
                    'People' => $result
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
    
    private function getClientAccess() {
    
        $people_email = $this->_request['email'];
        
        $password = $this->_request['password'];
        
        if(!empty($password)){
            $enc_pwd = md5($password);
        }else{
            $enc_pwd = '';
        }
        
        
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $validation_code = 1234;
        if($people_email == 'priya@themancompany.com')
            $validation_code = 1234;
        
        $result = array();
    
        try {

            if (!empty($people_email) and !empty($password)) {
                $query = "SELECT * from people where people_email = '$people_email' AND employee_password = '$enc_pwd' AND is_active = 1
                LIMIT 1";
                
                // echo $query;die;
                $sql = mysqli_query($this->db, $query);
                
                if (mysqli_num_rows($sql) == 0) {
                    $querys = "SELECT * from users where username = '$people_email' AND password = '$enc_pwd' AND status = 1 LIMIT 1";
                    $sqls = mysqli_query($this->db, $querys);
                    if (mysqli_num_rows($sqls) == 0) {
                        $query1 = "SELECT * from subgroup_authenticater where email = '$people_email' AND password = '$enc_pwd'  LIMIT 1";
                        $sql1 = mysqli_query($this->db, $query1);
                        if (mysqli_num_rows($sql1) == 0) {
                            $query2 = "SELECT * from group_authenticater where email = '$people_email' AND password = '$enc_pwd'  LIMIT 1";
                            $sql2 = mysqli_query($this->db, $query2);
                            if (mysqli_num_rows($sql2) == 0) {
                                $querya = "SELECT * from admin_logins where email = '$people_email' AND password = '$enc_pwd'  LIMIT 1";
                                $sqla = mysqli_query($this->db, $querya);
                                if (mysqli_num_rows($sqla) == 0) {
                                    $response = array('success' => "0", "error" => "Invalid Email or Password");
                                    $this->response($this->json($response), 200);
                                }
                            }
                        }
                    }
                }
                
            }
        
            if (!empty($people_email)) {
                if (filter_var($people_email, FILTER_VALIDATE_EMAIL)) {
                    $sql = mysqli_query($this->db, "SELECT p.*,
                    d.name as designation_name,b.band_name,u.id spoc_id,sg.id subgroup_id,g.id group_id,a.id
                    admin_id,a.has_assessment_codes, u.user_cid `spoc_empid`,a.has_project_code,
                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,u.email `spoc_email`,sg.subgroup_name `subgroup_name`,
                    g.group_name `group_name`, a.corporate_name,a.has_auth_level,a.has_multilevel_approval_required,
                    a.corporate_code,a.website_logo,a.has_reporting_manager,a.has_trip_booking_access,
                    sga.name as approver1_name,ga.name as approver2_name,sga.email as approver1_email,ga.email as
                    approver2_email,sga.contact_no as approver1_contact,ga.contact_no as approver2_contact,a.show_ticket_price,a.billing_date_basis,a.hotel_service_date_basis,
                    a.has_earned_details
                    from people `p`
                    INNER join users `u` on p.user_id = u.id
                    INNER join subgroups `sg` on p.subgroup_id = sg.id
                    INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join `groups` `g` on p.group_id = g.id
                    INNER join group_authenticater `ga` on ga.id = g.authenticater_id
                    INNER join admins `a` on p.admin_id = a.id
                    left join admin_theme_customize `atc` on atc.admin_id = a.id
                    LEFT JOIN admin_theme_customize default_atc ON default_atc.admin_id = 0
                    LEFT JOIN admin_email_customize default_aec ON default_aec.admin_id = 0
                    left join designations `d` on p.designation = d.id
                    left join bands `b` on d.band_id = b.id
                    where p.people_email = '$people_email' and p.is_active = 1 and p.is_deleted = 0 LIMIT 1");
        
                    if (mysqli_num_rows($sql) > 0)
                    {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $people_id = $rlt['id'];
                        $rlt2['emp_id'] = $rlt['id'];
                        $rlt2['employee_id'] = $rlt['people_cid'];
                        $rlt2['employee_name'] = $rlt['people_name'];
                        $rlt2['employee_contact'] = $rlt['people_contact'];
                        $rlt2['employee_email'] = $rlt['people_email'];
                        $rlt2['has_assessment_codes'] = $rlt['has_assessment_codes'];
                        $rlt2['has_project_code'] = $rlt['has_project_code'];
                        $rlt2['has_auth_level'] = $rlt['has_auth_level'];
                        $rlt2['has_multilevel_approval_required'] = isset($rlt['has_multilevel_approval_required']) ? $rlt['has_multilevel_approval_required'] : '0';
                        $rlt2['has_reporting_manager'] = $rlt['has_reporting_manager'];
                        $rlt2['has_trip_booking_access'] = $rlt['has_trip_booking_access'];
                        $rlt2['has_sbt_access'] = $rlt['has_sbt_access'];
                        $rlt2['has_sbt_approval_needed'] = $rlt['has_sbt_approval_needed'];
                        $is_bus = 0;
                        $is_local = 0;
                        $is_hotel = 0;
                        $is_flight = 0;
                        $is_outstation = 0;
                        $is_train = 0;
                        $is_radio = 0;
                        
                        $booking_access = $rlt['has_booking_access'];
                        if($booking_access){
                            $booking_access_arrays = explode(',', $booking_access);
        
        
                            if (in_array('4', $booking_access_arrays)) {
                                $is_bus = 1;
                            }
                            
                            if (in_array('2', $booking_access_arrays)) {
                                $is_local = 1;
                            }
                            
                            if (in_array('6', $booking_access_arrays)) {
                                $is_hotel = 1;
                            }
                            
                            if (in_array('7', $booking_access_arrays)) {
                                $is_flight = 1;
                            }
                            
                            if (in_array('3', $booking_access_arrays)) {
                                $is_outstation = 1;
                            }
                            
                            if (in_array('5', $booking_access_arrays)) {
                                $is_train = 1;
                            }
                            
                            if (in_array('1', $booking_access_arrays)) {
                                $is_radio = 1;
                            }
        
        
                        }
                        $rlt2['is_bus'] = $is_bus;
                        $rlt2['is_local'] = $is_local;
                        $rlt2['is_hotel'] = $is_hotel;
                        $rlt2['is_flight'] = $is_flight;
                        $rlt2['is_outstation'] = $is_outstation;
                        $rlt2['is_train'] = $is_train;
                        $rlt2['is_radio'] = $is_radio;
                        
                        
                        $querybudget = "SELECT
                        d.name AS designation_name,
                        b.band_name,
                        bbp.max_budget AS bus_budget,
                        fbp.max_budget AS flight_budget,
                        trbp.max_budget AS train_budget,
                        tbp.max_budget AS taxi_budget,
                        hbp.max_budget AS hotel_budget
                        FROM people p
                        LEFT JOIN designations d ON d.id = p.designation
                        LEFT JOIN bands b ON b.id = d.band_id
                        LEFT JOIN bus_budget_policies bbp ON bbp.band_id = d.band_id
                        LEFT JOIN flight_budget_policies fbp ON fbp.band_id = d.band_id
                        LEFT JOIN train_budget_policies trbp ON trbp.band_id = d.band_id
                        LEFT JOIN taxi_budget_policies tbp ON tbp.band_id = d.band_id
                        LEFT JOIN hotel_budget_policies hbp ON hbp.band_id = d.band_id
                        WHERE p.id = '$people_id'
                        AND bbp.admin_id = p.admin_id
                        AND fbp.admin_id = p.admin_id
                        AND hbp.admin_id = p.admin_id
                        AND trbp.admin_id = p.admin_id
                        AND tbp.admin_id = p.admin_id
                        ";
                        
                        $sqlbudget = mysqli_query($this->db, $querybudget);
                        $rltbudget = mysqli_fetch_array($sqlbudget, MYSQLI_ASSOC);
                        
                        $rlt2['bus_budget'] = $rltbudget['bus_budget'];
                        $rlt2['flight_budget'] = $rltbudget['flight_budget'];
                        $rlt2['train_budget'] = $rltbudget['train_budget'];
                        $rlt2['taxi_budget'] = $rltbudget['taxi_budget'];
                        $rlt2['hotel_budget'] = $rltbudget['hotel_budget'];
                        
                        $spoc_details['spoc_empid'] = $rlt['spoc_empid'];
                        $spoc_details['spoc_name'] = $rlt['spoc_name'];
                        $spoc_details['spoc_contact'] = $rlt['spoc_contact'];
                        $spoc_details['spoc_email'] = $rlt['spoc_email'];
                        
                        $rlt2['spoc_details'] = $spoc_details;
        
        
        
                        /* $taxivaxi_numbers['04:00:00-11:59:59'] = array("9881102875","9004850047");
                        $taxivaxi_numbers['12:00:00-19:59:59'] = array("8860375872","9004850047");
                        $taxivaxi_numbers['20:00:00-03:59:59'] = array("8860375872","9004850047");
                        
                        $rlt2['taxivaxi_numbers'] = $taxivaxi_numbers; */
                        
                        $rlt2['taxivaxi_numbers'] = TAXIVAXI_NUMBER;
                        $rlt2['access_token'] = $token;
                        
                        //Insert Access Token
                        mysqli_query($this->db, "INSERT INTO people_access_tokens (people_id,access_token) VALUES ('$people_id','$token')");
                        
                        
                        
                        $spoc_details = $this->getSPOCDetailsByEmailID($people_email,$enc_pwd,1);
                        $approver1_details = $this->getApprover1DetailsByEmailID($people_email,$enc_pwd,1);
                        $approver2_details = $this->getApprover2DetailsByEmailID($people_email,$enc_pwd,1);
                        $admin_details = $this->getAdminDetailsByEmailID($people_email,$enc_pwd,1);
                        $admin_details['colors'] ='';
                        $spoc_details['colors'] ='';
                        $approver2_details['colors'] ='';
                        
                        if($approver2_details['employee_email'] != $approver1_details['employee_email']){
                            $result = array('access_token' => $token, 'validation_code' => $validation_code, 'Employee' => $rlt2, 'SPOC' =>
                            $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => $approver2_details, 'Admin' => $admin_details);
                        }else{
                            $result = array('access_token' => $token, 'validation_code' => $validation_code, 'Employee' => $rlt2, 'SPOC' =>
                            $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => '', 'Admin' => $admin_details);
                        }
        
        
        
                    }
                    else
                    {
                        $spoc_details = $this->getSPOCDetailsByEmailID($people_email,$enc_pwd,1);
                        $approver1_details = $this->getApprover1DetailsByEmailID($people_email,$enc_pwd,1);
                        $approver2_details = $this->getApprover2DetailsByEmailID($people_email,$enc_pwd,1);
                        $admin_details = $this->getAdminDetailsByEmailID($people_email,$enc_pwd,1);
        
                        if(count($spoc_details) == 0 && count($approver1_details) == 0 && count($approver2_details) == 0 &&
                        count($admin_details) == 0)
                        {
                            $response = array('success' => "0", "error" => "Email Not Found. Please contact your Admin/SPOC.");
                            $this->response($this->json($response), 200);
                        }
                        
                        
                        if($approver2_details['employee_email'] != $approver1_details['employee_email']){
                            $result = array('access_token' => null, 'validation_code' => $validation_code, 'Employee' => array(), 'SPOC' =>
                            $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => $approver2_details, 'Admin' => $admin_details);
                        }else{
                            $result = array('access_token' => null, 'validation_code' => $validation_code, 'Employee' => array(), 'SPOC' =>
                            $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => array(), 'Admin' => $admin_details);
                        }
                        
        
        
                    }
        
                    //Mail to Employee
                    
                    if (!empty($people_email) and empty($password)) {
        
                        if(count($spoc_details) > 0){
                            $email_content_details = $this->getEmailContentData($spoc_details['admin_id'],'');

                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $spoc_details['employee_name'] . ",<br><br>Welcome to
                            $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on
                            $short_name Portal.<br><br>Regards,<br>$regards Team";
                           $t= $this->sendAsyncEmail("sendCotravCustomizeEmail",$spoc_details['employee_email'], $short_name. " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                            
                        }else if(count($approver1_details) > 0){
                            $email_content_details = $this->getEmailContentData($approver1_details['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $approver1_details['employee_name'] . ",<br><br>Welcome to
                            $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on
                            $short_name Portal.<br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$approver1_details['employee_email'], $short_name . " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                        }else if(count($approver2_details) > 0){
                            $email_content_details = $this->getEmailContentData($approver2_details['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $approver2_details['employee_name'] . ",<br><br>Welcome to
                            $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on
                            $short_name Portal.<br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$approver2_details['employee_email'] ,$short_name . " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                        }else if(count($admin_details) > 0){
                            $email_content_details = $this->getEmailContentData($admin_details['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $admin_details['employee_name'] . ",<br><br>Welcome to
                            $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on
                            $short_name Portal.<br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$admin_details['employee_email'], $short_name . " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                        }else{
                            $email_content_details = $this->getEmailContentData($rlt2['admin_id'],'');
                            $short_name = $email_content_details['short_name'];
                            $regards = $email_content_details['regards'];
                            
                            $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to $short_name!!!<br><br><strong>$validation_code</strong>
                            is One Time Password to access your profile and bookings on $short_name Portal.<br><br>Regards,<br>$regards Team";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$people_email, $short_name . " | Your One Time Password (OTP) for Verification",
                            $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                            
                        }
        
                    }
  
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
        
                }
                else {
                    $response = array('success' => "0", "error" => "Invalid Email");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", "error" => "Please Enter Email ID");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }
        
        // If invalid inputs "Bad Request" status message and reason
        $response = array('success' => "0", "error" => "Please Enter Email ID");
        $this->response($this->json($response), 200);
    }
    
    public function checkAuthtwo($token_id) {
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
            $sql = mysqli_query($this->db, "select group_authenticater_id from group_authenticater_access_tokens
 where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['group_authenticater_id'];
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
    
    private function getAllAuthOneDashboardUpcomingBookings(){
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
      
        try {

    		    $query=" SELECT 
        b.*,g.zone_name, u.user_name, a.has_multilevel_approval_required,
        u.user_contact, 
        u.email AS `user_email`, 
        i.spoc_accept_time, 
        i.admin_accept_time, 
        i.is_billed, 
        i.status AS `invoice_status`, 
        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
    FROM 
        bus_bookings AS `b`
        LEFT JOIN bus_invoice AS `i` ON b.invoice_id = i.id 
        LEFT JOIN users AS `u` ON b.user_id = u.id
        LEFT JOIN admins AS `a` ON b.admin_id = a.id
        LEFT JOIN subgroups AS `sg` ON b.subgroup_id = sg.id
        LEFT JOIN `groups` AS `g` ON b.group_id = g.id
        LEFT JOIN people_bus_bookings AS pb ON b.id = pb.booking_id
        LEFT JOIN people AS p ON pb.people_id = p.id
    WHERE 
        b.date_of_journey >= CURDATE() and b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 = 0 AND b.status_auth2 = 0 AND b.subgroup_id IN (SELECT id FROM subgroups WHERE authenticater_id = $auth_id) 
        AND (b.is_invoice = 0 
            OR i.status IN (1, 2, 3, 6, 7)
        ) 
    GROUP BY b.id
    ORDER BY b.date_of_journey ASC LIMIT 1";
    				
    				// echo $query;die;
            
                $sql = mysqli_query($this->db,$query );
					
				$booking =[];	

                if (mysqli_num_rows($sql) > 0) {
                    $bus = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                     $status_spoc = $bus['status_spoc'];
						$status_employee = $bus['status_employee'];
						$status_auth1 = $bus['status_auth1'];
						$status_auth2 = $bus['status_auth2'];
						$status_auth_taxivaxi = $bus['status_auth_taxivaxi'];
                        $has_multilevel_approval_required = isset($bus['has_multilevel_approval_required']) ? $bus['has_multilevel_approval_required'] : '0';
						
						$status_company = $this->getBusCompanyStatus($status_spoc, $status_employee, $status_auth1, $status_auth2, $has_multilevel_approval_required);

						$bus['status_company'] = $status_company;
						
                    $bookings['bus'] =$bus;
                    
                }

    			$query1="SELECT b.*,
						sg.subgroup_name, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time,
						GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
						from flight_bookings `b`
						left join flight_invoice `i` on b.invoice_id = i.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_flight_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
						where b.departure_date >= CURDATE() and b.status_spoc != 2 AND b.status_employee != 2 AND b.status_approver = 0 AND b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')
						GROUP BY b.id order by b.departure_date ASC LIMIT 1";
    				
    				// echo $query;die;
            
                $sql1 = mysqli_query($this->db,$query1);
					
				if (mysqli_num_rows($sql1) > 0) {
                    $flight = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                    
                    $status_spoc = $flight['status_spoc'];
                    $status_employee = $flight['status_employee'];
                    $status_approver = $flight['status_approver'];
                    $status_auth_taxivaxi = $flight['status_auth_taxivaxi'];

                    
                    $status_company = 'NA';
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                    } elseif ($status_approver == '0') {
                        $status_company = 'Pending | Approver';
                    } elseif ($status_approver == '2') {
                        $status_company = 'Rejected | Approver';
                    } elseif ($status_approver == '1') {
                        $status_company = 'Approved';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                    }
                    
                    $flight['status_company'] = $status_company;
                    $bookings['flight'] =$flight;
                    
                }

    			$query2="SELECT b.*, r.name `room_type_name`, r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`,
                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
						from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join room_types `r2` on b.room_type_2 = r2.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
						where b.arrival_datetime >= CURDATE() and b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 = 0 AND b.status_auth2 = 0 and b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')  
						group by b.id order by b.arrival_datetime ASC limit 1";
    				// echo $query;die;
            
                $sql2 = mysqli_query($this->db,$query2);
					
				if (mysqli_num_rows($sql2) > 0) {
                    $hotel = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                    
                    $status_spoc = $hotel['status_spoc'];
                    $status_employee = $hotel['status_employee'];
                    $status_auth1 = $hotel['status_auth1'];
                    $status_auth2 = $hotel['status_auth2'];
                    $status_auth_taxivaxi = $hotel['status_auth_taxivaxi'];

                   $status_company = 'NA';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                    } elseif ($status_auth1 == '1' || $status_auth2 == '1') {
                        $status_company = 'Approved';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                    }

                    $hotel['status_company'] = $status_company;
                    
                    $bookings['hotel'] =$hotel;
                    
                }
                

    			$query3=" SELECT b.*, tt.name AS `taxi_type_name`,  g.zone_name, u.user_name,  u.user_contact,  u.email AS `user_email`,  i.created AS `invoice_created`, i.spoc_accept_time,  i.admin_accept_time, 
                    i.is_billed, i.status AS `invoice_status`, r.package_name `rate_name`,
                    GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details FROM `bookings` AS `b`
                    LEFT JOIN `invoice` AS `i` ON b.invoice_id = i.id 
                    LEFT JOIN `user_bookings` AS `ub` ON ub.booking_id = b.id 
                    LEFT JOIN `users` AS `u` ON ub.user_id = u.id
                    LEFT JOIN `subgroups` AS `sg` ON b.subgroup_id = sg.id
                    LEFT JOIN `groups` AS `g` ON b.group_id = g.id
                    LEFT JOIN `taxi_types` AS `tt` ON b.taxi_type_id = tt.id
                    LEFT JOIN `rates` `r` ON b.rate_id = r.id
                    LEFT JOIN people_bookings AS pb ON b.id = pb.booking_id
                    LEFT JOIN people AS p ON pb.people_id = p.id
                    WHERE b.pickup_datetime >= CURDATE() AND b.status_user != 2 AND b.status_employee != 2 AND b.status_auth1 = 0 AND b.status_auth2 = 0 AND
                        b.subgroup_id IN (SELECT id FROM subgroups WHERE authenticater_id = $auth_id) 
                        AND (b.is_invoice = 0 OR i.status IN (1, 2, 3, 6, 7) ) 
                    GROUP BY b.id
                    ORDER BY b.pickup_datetime ASC LIMIT 1";
    				
    				// echo $query;die;
            
                $sql3= mysqli_query($this->db,$query3);
					
				if (mysqli_num_rows($sql3) > 0) {
                    $taxi = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
                    
                    $status_spoc = $taxi['status_user'];
						$status_employee = $taxi['status_employee'];
						$status_auth1 = $taxi['status_auth1'];
						$status_auth2 = $taxi['status_auth2'];
						$status_auth_taxivaxi = $taxi['status_auth_taxivaxi'];

						
						$status_company = 'NA';

						if ($status_spoc == '2') {
                            $status_company = 'Cancelled | SPOC';
                        } elseif ($status_employee == '2') {
                            $status_company = 'Cancelled | Employee';
                        } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                            $status_company = 'Pending | Approver';
                        } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                            $status_company = 'Rejected | Approver';
                        } else {
                            $status_company = 'Approved';
                        }

						$taxi['status_company'] = $status_company;
						
                    $bookings['taxi'] =$taxi;
                    
                }
                
    			$query4 = "SELECT b.*, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`,i.spoc_accept_time, i.admin_accept_time, i.status `invoice_status`,
                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
						from train_bookings `b`
						left join train_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_train_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
						where b.date_of_journey >= CURDATE() AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2  AND b.status_auth1 = 0 AND b.status_auth2 = 0 AND b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id') GROUP BY b.id order by b.date_of_journey asc LIMIT 1";
    				
    				// echo $query;die;
            
                $sql4 = mysqli_query($this->db,$query4);
					
				if (mysqli_num_rows($sql4) > 0) {
                    $train = mysqli_fetch_array($sql4, MYSQLI_ASSOC);
                    
                        $status_spoc = $train['status_spoc'];
						$status_employee = $train['status_employee'];
						$status_auth1 = $train['status_auth1'];
						$status_auth2 = $train['status_auth2'];
						$status_auth_taxivaxi = $train['status_auth_taxivaxi'];

						$status_company = 'NA';
						if ($status_spoc == '2') {
                            $status_company = 'Cancelled | SPOC';
                        } elseif ($status_employee == '2') {
                            $status_company = 'Cancelled | Employee';
                        } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                            $status_company = 'Pending | Approver';
                        } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                            $status_company = 'Rejected | Approver';
                        } else {
                            $status_company = 'Approved';
                        }


						$train['status_company'] = $status_company;
						
                    $bookings['train'] =$train;
                    
                }
                
                
                $result = array('access_token' => $token_id, 'Bookings' => $bookings);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            
            
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
        public function checkAuthone($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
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
    
    private function stayheresbtbooking(){
        $token_id = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];
        
        
        
        $send_email ='1';
        $send_sms='1';
        $emp_id = $this->checkEmployee($token_id);
        
        $sql_zone = mysqli_query($this->db, "SELECT p.has_sbt_access,p.is_self_approver,p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
        FROM people `p`
        INNER JOIN users `u` ON p.user_id = u.id 
        INNER JOIN admins `a` ON p.admin_id = a.id 
        left JOIN billing_entities `be` ON be.id = p.billing_entity_id  
        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$emp_id'");

        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_p['zone_name'];
        $admin_id = $rlt_p['admin_id'];
        $group_id = $rlt_p['group_id'];
        $subgroup_id = $rlt_p['subgroup_id'];
        $spoc_id = $rlt_p['user_id'];
        $has_auth_level = $rlt_p['has_auth_level'];
        $corporate_code = $rlt_p['corporate_code'];
        $notification_to_passengers = $rlt_p['notification_to_passengers'];
        $user_name = $rlt_p['user_name'];
        $user_email = $rlt_p['user_email'];
        $user_cid = $rlt_p['user_cid'];
        $user_contact = $rlt_p['user_contact'];
        $corporate_name = $rlt_p['corporate_name'];
        $people_cid = $rlt_p['people_cid'];
        $people_name = $rlt_p['people_name'];
        $people_email = $rlt_p['people_email'];
        $people_contact = $rlt_p['people_contact'];
        $sms_sender_id = $rlt_p['sms_sender_id'];
        $is_whatsapp_sent = $rlt_p['is_whatsapp_sent'];
        $is_sms_sent = $rlt_p['is_sms_sent'];
        $zone_name = $rlt_p['zone_name'];
        
        $billing_entity = $rlt_p['entity_name'];
        
        $is_self_approver = $rlt_p['is_self_approver'];
        $has_sbt_access = $rlt_p['has_sbt_access'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';
            
        $auth_accept_time = 'NULL';
        $status = 1; //Pending for Approval
        if ($has_auth_level == '1' && $admin_id != '1') {
            $status_approver = '0'; // Need to be changed
            $auth_accept_time = '0000-00-00 00:00:00';
        } 
        else {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; //Approved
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

        
        $booking_details['booking_id'] = $booking_details['reference_no'];
        $ref_no = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        $admin_id =$booking_details['admin_id'];
        
        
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
                    }else if ($sms_sender_id == 'COTRAV'){
                        //Communication to Approver 
                        $mail_body = ctflightBookingCreatedToApprover($booking_details,'Approver 1', $oes,$email_content_details);
                       $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Flight Booking Need Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                    
                }
          
              
            }else{
                if (!in_array($user_type, ['Employee', 'Employee (online)'])) {
                    if ($send_email == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = flightBookingCreatedToSPOC($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | New Flight Booking ", $mail_body,"",'flight@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Flight Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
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
                           $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Flight Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                       
                    }
                    
                    
                }
                }
              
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
                                
                            if($approver1contact != $approver2contact)
                                // $dynamicData1 = [$approver2,$refno,'Flight'];
                                $dynamicData1 = [$approver2,$refno,'Flight',$regards];
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData1);
                            
                        }
                    }
                }
            }else{
                    if($sms_sender_id == 'COTRAV'){
    
                        if($admin_id != '1' && $admin_id != '76')
    
                        {
    
                            $dynamicData = ['flight',$ref_no];
    
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
    
                           
    
                        }
    
                        
    
                    }
            }
    
            if ($send_sms == '1') 
            {
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>TaxiVaxi";
                    // sendEmail(TAXIVAXI_FLIGHT_EMAILS, "New Flight Booking - $ref_no", $mail_body, "flight@cotrav.co");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>Cotrav";
                    // sendCotravEmail('flight@cotrav.co', "$ref_no | New Flight Booking", $mail_body,'flight@cotrav.co');
                }
                
            }
    
            //Send SMS
            if ($send_sms == '1' && $is_sms_sent) {
                //sendMultipleRequestCurl($ssms_nodes);
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
            }
        
                $response = array(
                    'success' => "0",
                    'message' => "Send Successfully"
                );
                $this->response($this->json($response), 200);
        
    }
    
    private function stayherehotelsbtbooking(){
        $access_token = $this->_request['access_token'];
        $emp_id = $this->checkEmployee($access_token);
        
        $booking_id = $this->_request['booking_id'];
        
        $send_sms='1';
        $send_email ='1';
        
         $sql_zone = mysqli_query($this->db, "SELECT p.id, p.admin_id, p.group_id, p.subgroup_id, p.user_id, g.zone_name, p.people_name, p.people_contact, p.people_email, p.people_cid, a.corporate_name, a.has_auth_level, a.corporate_code, a.notification_to_passengers, u.user_name, u.email `user_email`, u.user_cid, u.user_contact, a.sms_sender_id,a.is_sms_sent,a.is_whatsapp_sent,be.entity_name
        FROM people `p`
        INNER JOIN users `u` ON p.user_id = u.id 
        INNER JOIN admins `a` ON p.admin_id = a.id 
        left JOIN billing_entities `be` ON be.id = p.billing_entity_id  
        LEFT JOIN `groups` `g` ON g.id = p.group_id where p.id = '$emp_id'");
        $rlt_p = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_p['zone_name'];
        $admin_id = $rlt_p['admin_id'];
        $group_id = $rlt_p['group_id'];
        $subgroup_id = $rlt_p['subgroup_id'];
        $spoc_id = $rlt_p['user_id'];
        $has_auth_level = $rlt_p['has_auth_level'];
        $corporate_code = $rlt_p['corporate_code'];
        $notification_to_passengers = $rlt_p['notification_to_passengers'];
        $user_name = $rlt_p['user_name'];
        $user_email = $rlt_p['user_email'];
        $user_cid = $rlt_p['user_cid'];
        $user_contact = $rlt_p['user_contact'];
        $corporate_name = $rlt_p['corporate_name'];
        $people_cid = $rlt_p['people_cid'];
        $people_name = $rlt_p['people_name'];
        $people_email = $rlt_p['people_email'];
        $people_contact = $rlt_p['people_contact'];
        $sms_sender_id = $rlt_p['sms_sender_id'];
        $is_whatsapp_sent = $rlt_p['is_whatsapp_sent'];
        $is_sms_sent = $rlt_p['is_sms_sent'];
        $zone_name = $rlt_p['zone_name'];
        
        $billing_entity = $rlt_p['entity_name'];
        
        $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,u.id `user_id`
				from hotel_bookings `b`
				left join room_types `rt` on b.room_type = rt.id
				INNER join users `u` on b.user_id = u.id
				INNER join `groups` `g` on b.group_id = g.id
				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				INNER join subgroups `sg` on b.subgroup_id = sg.id
				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                INNER join admins `a` on a.id = b.admin_id
                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                where b.id = '$booking_id'");

        $booking_details = array();
        $passenger_name_contact_no = '';
        $passenger_ids = '';
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $passenger_name_contact_no .= $rlt2['people_name'] . " (".$rlt2['people_contact'].")<br>";
                $passenger_ids .= $rlt2['id'] . ",";
                $oes[] = $rlt2;
            }
        } else {
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }

        $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
        $passenger_ids = rtrim($passenger_ids, ",");

        
        $booking_details['booking_id'] = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
        $ref_no = $booking_details['reference_no'];
        $checkin_date = date('d M Y H:i', strtotime($booking_details['arrival_datetime']));
        $checkout_date = date('d M Y H:i', strtotime($booking_details['dep_datetime']));

        $booking_details['has_single_employee'] = $has_single_employee;
        $user_id=$booking_details['user_id'];
         
        $admin_id = $booking_details['admin_id'];
        
        $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
        $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;
        
        
        //Email to Employee
        
        
            $sms_oe = '';
            if($has_single_employee == '1')
            {
                foreach ($oes as $oe) 
                {
                    //sms to employee
                    if ($send_sms == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            // $template_name = "Hotel Booking Created"; 
                            // $placeholders = [
                            //     'name' => $oe['people_name'],
                            //     'reference_no' => $booking_details['reference_no'],
                            //     'area' => $booking_details['city'],
                            //     'checkedin_date' => $checkin_date,
                            //     'room_type' => $booking_details['room_type_name'],
                            //     'room_occupancy' => $booking_details['room_occupancy'],
                            //     'number' => $taxivaxi_support_numbers
                            // ];
                            // $sms_nodes[] = [
                            //     'template_name' => $template_name,
                            //     'contact_no' => $oe['people_contact'],
                            //     'placeholders' => $placeholders
                            // ];
                        }
                        // else if ($sms_sender_id == 'COTRAV'){
                        //     $template_name = "booking_received"; 
                        //     $placeholders = [
                        //         'name' => $oe['people_name'],
                        //         'reference_no' => $booking_details['reference_no']
                        //     ];
                        //     $sms_nodes[] = [
                        //         'template_name' => $template_name,
                        //         'contact_no' => $oe['people_contact'],
                        //         'placeholders' => $placeholders
                        //     ];
                        // }
                    }
                }
            }
    
            //Communication to Approvers
            $sms_approver = '';
            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
            
            $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,$has_auth_level,'hotel@cotrav.co','Add-Booking');
            $to=$emailSendDetails['to'];
            $cc_addresses = $emailSendDetails['cc_email'];
            $cc_emails = [];
            foreach ($oes as $oe) {
                if (!empty($oe['cc_emails'])) {
                    if ($sms_sender_id == 'COTRAV'){
                        if(!empty( $oe['cc_emails']))
                            $cc_emails[] = $oe['cc_emails']; 
                        }
                    }
                }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
            if ($has_auth_level == '1') 
            {
                    if ($send_email == '1') {
                        
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,"",'hotel@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        
                        $mail_body = cthotelBookingCreatedToApprover($booking_details,'Approver 1', $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }
    
                if ($send_sms == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                    //     $template_name = "Hotel Booking For Approval"; 
                    //     $placeholders = [
                    //         'name' => $booking_details['approver2_name'],
                    //         'user_name' => $booking_details['user_name'],
                    //         'reference_no' => $ref_no,
                    //         'area_type' => $booking_details['city'],
                    //         'area_name' => '',
                    //         'checkedin_date' => $checkin_date,
                    //         'room_type' => $booking_details['room_type_name'],
                    //         'room_occupancy' => $booking_details['room_occupancy'],
                    //         'number' => $taxivaxi_support_numbers
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['approver2_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    // }else if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_to_be_approved"; 
                    //     $placeholders = [
                    //         'name' => $booking_details['approver2_name'],
                    //         'reference_no' => $ref_no
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['approver2_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    //     $placeholders = [
                    //         'name' => $booking_details['approver1_name'],
                    //         'reference_no' => $ref_no
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['approver1_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                        
                    //     $approver1 = $booking_details['approver1_name'];
                    //     $approver2 = $booking_details['approver2_name'];
                    //     $approver1contact = $booking_details['approver1_contact'];
                    //     $approver2contact = $booking_details['approver2_contact'];
                        
                    //     $refno = $booking_details['reference_no'];
                        
                    //     $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        
                    //     $regards = $email_content_details['regards'];
                        
                    //     if($is_whatsapp_sent){
                        
                    //         // $dynamicData2 = [$approver2,$refno,'Hotel'];
                    //         $dynamicData2 = [$approver2,$refno,'Hotel',$regards];
                    //         sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                            
                    //         if($approver2contact != $approver1contact)
                    //             // $dynamicData1 = [$approver1,$refno,'Hotel'];
                    //             $dynamicData1 = [$approver1,$refno,'Hotel',$regards];
                    //             sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                            
                    //     }
                    }
                    
                }
                // foreach ($oes as $oe) 
                // {
                //     if ($sms_sender_id == 'COTRAV'){
                //         $template_name = "booking_pending_for_approval"; 
                //         $placeholders = [
                //             'name' => $oe['people_name'],
                //             'reference_no' => $booking_details['reference_no']
                //         ];
                //         $sms_nodes[] = [
                //             'template_name' => $template_name,
                //             'contact_no' => $oe['people_contact'],
                //             'placeholders' => $placeholders
                //         ];
                //     }
                // }
    
                //sms to spoc
                if ($send_sms == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        // $template_name = "Hotel Booking Created"; 
                        // $placeholders = [
                        //     'name' => $booking_details['user_name'],
                        //     'reference_no' => $booking_details['reference_no'],
                        //     'area' => $booking_details['city'],
                        //     'checkedin_date' => $checkin_date,
                        //     'room_type' => $booking_details['room_type_name'],
                        //     'room_occupancy' => $booking_details['room_occupancy'],
                        //     'number' => $taxivaxi_support_numbers
                        // ];
                        // $sms_nodes[] = [
                        //     'template_name' => $template_name,
                        //     'contact_no' => $booking_details['user_contact'],
                        //     'placeholders' => $placeholders
                        // ];
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_pending_for_approval"; 
                    //     $placeholders = [
                    //         'name' => $booking_details['user_name'],
                    //         'reference_no' => $booking_details['reference_no']
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['user_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    // }
                    
                }
            }
            else
            {
    
                // if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_received"; 
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no']
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
                
                    if ($sms_sender_id == 'COTRAV'){
    
                        if($admin_id != '1' && $admin_id != '76')
    
                        {
    
                            $dynamicData = ['hotel',$ref_no];
                            $numbersArray = array_map('trim', explode(',', $taxivaxi_rm_numbers));
                                foreach($numbersArray as $to_number){
                                     sendCheerioWhatsTXIVXIappMessageWithoutHeader($to_number,'accepted_msg_to_taxivaxi_agents', $dynamicData);
                                }
                        }
    
                        
    
                    }
                // if ($sms_sender_id == 'TXIVXI'){
                //     if ($user_type != 'Taxivaxi')
                //     {
                //         //Send Communication to TaxiVaxi | WhatsApp
                //         $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
                //         $spoc_name =  $booking_details['user_name'];
                //         $spoc_contact = $booking_details['user_contact'];  
                        
                //         $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$to_city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];
                        
                //         if($admin_id != '1')
                //         {
                //             $to_numbers = ["918800471679"];
                //             //sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                //         }
                //     }
                // }
                
                if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                   if ($send_email == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingCreatedToSPOC($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$to, "New Hotel Booking | $ref_no", $mail_body,"",'hotel@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Hotel Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                } 
                }else{
                   if($has_single_employee == '1')
                    {
                        foreach ($oes as $oe) 
                        {
                            if ($send_email == '1') 
                            {
                                    if ($sms_sender_id == 'TXIVXI'){
                                        $mail_body = hotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                        $this->sendAsyncEmail("sendEmail",$to, "New Hotel Booking | $ref_no", $mail_body,"",'hotel@cotrav.co',$cc_addresses,"","");
                                    }else if ($sms_sender_id == 'COTRAV'){
                                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                        $mail_body = cthotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | New Hotel Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                                        
                                    }
            
                            }
            
                        }
                    } 
                }
                
                
                
            }
            
            if($is_sms_sent){
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
            }
        
        
                $response = array(
                    'success' => "0",
                    'message' => "Send Successfully"
                );
                $this->response($this->json($response), 200);
    }
    
        private function getPortalMenuLabels($admin_id) {
        $admin_id = (int) $admin_id;
        $labels = array();

        if ($admin_id > 0) {
            $sql = mysqli_query($this->db, "SELECT labels_json FROM client_portal_menu_label_settings WHERE admin_id = '$admin_id' AND is_active = 1 LIMIT 1");
            $labels = $this->decodePortalMenuLabels($sql);
        }

        if (empty($labels)) {
            $sql = mysqli_query($this->db, "SELECT labels_json FROM client_portal_menu_label_settings WHERE admin_id = '0' AND is_active = 1 LIMIT 1");
            $labels = $this->decodePortalMenuLabels($sql);
        }

        return $labels;
    }

    private function decodePortalMenuLabels($sql) {
        if (!$sql || mysqli_num_rows($sql) == 0) {
            return array();
        }

        $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $labels_json = trim($row['labels_json']);
        $decoded_labels = json_decode($labels_json, true);

        if (is_string($decoded_labels)) {
            $decoded_labels = json_decode($decoded_labels, true);
        }

        if (!is_array($decoded_labels)) {
            $decoded_labels = json_decode(stripslashes($labels_json), true);
        }

        if (!is_array($decoded_labels)) {
            $decoded_labels = json_decode(preg_replace('/,\s*([}\]])/', '$1', stripslashes($labels_json)), true);
        }

        return is_array($decoded_labels) ? $decoded_labels : array();
    }

    private function getPortalMenuLabelsForLoginResult($login_result) {
        $admin_id = 0;
        $role_keys = array('Employee', 'SPOC', 'Approver1', 'Approver2', 'Admin');

        foreach ($role_keys as $role_key) {
            if (!empty($login_result[$role_key]) && is_array($login_result[$role_key]) && !empty($login_result[$role_key]['admin_id'])) {
                $admin_id = $login_result[$role_key]['admin_id'];
                break;
            }
        }

        return $this->getPortalMenuLabels($admin_id);
    }

    private function getHasMultilevelApprovalRequiredForLoginResult($login_result) {
        $admin_id = 0;
        $role_keys = array('Employee', 'SPOC', 'Approver1', 'Approver2', 'Admin');

        foreach ($role_keys as $role_key) {
            if (!empty($login_result[$role_key]) && is_array($login_result[$role_key])) {
                if (isset($login_result[$role_key]['has_multilevel_approval_required'])) {
                    return $login_result[$role_key]['has_multilevel_approval_required'];
                }
                if (!empty($login_result[$role_key]['admin_id'])) {
                    $admin_id = intval($login_result[$role_key]['admin_id']);
                }
            }
        }

        if ($admin_id > 0) {
            $sql = mysqli_query($this->db, "SELECT has_multilevel_approval_required FROM admins WHERE id = '$admin_id' LIMIT 1");
            if ($sql && mysqli_num_rows($sql) > 0) {
                $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                return isset($row['has_multilevel_approval_required']) ? $row['has_multilevel_approval_required'] : '0';
            }
        }

        return '0';
    }
    
    private function employeeDetails() {
        $token_id = $this->_request['access_token'];
        
        $people_id = $this->checkEmployee($token_id);
      
        try {
            $sql = mysqli_query($this->db, "SELECT * from people where id='$people_id'");

            if (mysqli_num_rows($sql) > 0) {
                
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $rlt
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

}

// Initiiate Library
$api = new EMPLOYEE;
$api->processApi();
?>
