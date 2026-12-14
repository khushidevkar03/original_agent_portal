<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once('../../../api/tcpdf/tcpdf.php');
include "../common.php";
include "../Googl.php";
include "../FCM.php";
//include "../../../api/taxis/mail_templates.php";
include "mail_templates.php";
require_once("../db.php");
require_once("../Rest.inc.php");
require_once('../phpMailer/class.phpmailer.php');
require_once('../email_address_validator.php');



define('BASE_IMG_PATH', "/home2/taxivaxi/public_html/corporate/public_html/images/");
define('BASE_IMG_URL', "https://corporate.taxivaxi.com/images/");



//define('BASE_IMG_PATH',"C:/xampp/htdocs/public_html/business/images/");
//define('BASE_IMG_URL',"http://business.tv/images/");

class AGENTS extends REST {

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

    private function _getShortURL() {
        $url = "https://taxivaxi-tracking-project.firebaseapp.com/?p=corporate&st=driver&ri=1951434fd86f7c1af10d4b8dc1624460&si=2&k=-L45Fm3c7FYdXE2PKbFl";
        $g = new Googl();
        echo $g->shorten($url);
    }

    private function getAgentAppVersion() {
        $result = array('Version' => '3');
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

//    private function login() {

//         // Cross validation if the request method is POST else it will return "Not Acceptable" status
//         if ($this->get_request_method() != "POST") {
//             $response = array('success' => "0", 'error' => "Method Not Acceptable");
//             $this->response($this->json($response), 406);
//         }

//         $email = $this->_request['email'];
//         $password = $this->_request['password'];
//         $http_user_agent = $this->_request['device_info'];
//         $ip = $this->_request['ip'];

//         $token = uniqid(mt_rand(), true);
//         $token = md5(uniqid(mt_rand(), true));


//         try {
//             // Input validations
//             if (!empty($email) && !empty($password)) {

//                 $sql = mysqli_query($this->db, "SELECT * from taxivaxi_admins WHERE email = '$email' AND password = md5('$password')");

//                 if (mysqli_num_rows($sql) > 0) {
//                     $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
//                     $agent_id = $rlt['id'];

//                     //Insert Access Token
//                     mysqli_query($this->db, "INSERT INTO taxivaxi_admins_access_tokens (taxivaxi_admin_id,access_token,http_user_agent, ip) VALUES ('$agent_id','$token', '$http_user_agent', '$ip')");

//                     $result = array('access_token' => $token, 'Agent' => $rlt);
//                     $success = array('success' => "1", "error" => "", "response" => $result);
//                     $this->response($this->json($success), 200);
//                 } else {
//                     $response = array('success' => "0", 'error' => "Incorrect Email ID or Password!!!");
//                     $this->response($this->json($response), 200);
//                 }
//             } else {
//                 $response = array('success' => "0", "error" => "Please Enter Your Email ID and Password");
//                 $this->response($this->json($response), 200);
//             }
//         } catch (Exception $e) {
//             $response = array('success' => "0", 'error' => $e->getMessage());
//             $this->response($this->json($response), 406);
//         }

//         // If invalid inputs "Bad Request" status message and reason
//         $response = array('success' => "0", "error" => "Please Enter Email ID");
//         $this->response($this->json($response), 200);
//     }




private function login() {

    // Cross validation if the request method is POST else it will return "Not Acceptable" status
    if ($this->get_request_method() != "POST") {
        $response = array('success' => "0", 'error' => "Method Not Acceptable");
        $this->response($this->json($response), 406);
    }

    $login_input = $this->_request['email']; // can be email OR mobile
    $password = $this->_request['password'];
    $http_user_agent = $this->_request['device_info'];
    $ip = $this->_request['ip'];

    $token = md5(uniqid(mt_rand(), true));

    try {
        // Input validations
        if (!empty($login_input) && !empty($password)) {

            // Determine if input is email or mobile
            if (filter_var($login_input, FILTER_VALIDATE_EMAIL)) {
                $sql = mysqli_query($this->db, "SELECT * FROM taxivaxi_admins WHERE email='$login_input' AND password=md5('$password')");
            } else {
                $sql = mysqli_query($this->db, "SELECT * FROM taxivaxi_admins WHERE contact_no='$login_input' AND password=md5('$password')");
            }

            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $agent_id = $rlt['id'];

                // Insert Access Token
                mysqli_query($this->db, "INSERT INTO taxivaxi_admins_access_tokens (taxivaxi_admin_id,access_token,http_user_agent,ip) VALUES ('$agent_id','$token','$http_user_agent','$ip')");

                $result = array('access_token' => $token, 'Agent' => $rlt);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => "Incorrect Email ID / Mobile Number or Password!!!");
                $this->response($this->json($response), 200);
            }

        } else {
            $response = array('success' => "0", "error" => "Please Enter Your Email / Mobile Number and Password");
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 406);
    }

    // If invalid inputs "Bad Request" status message and reason
    $response = array('success' => "0", "error" => "Please Enter Email / Mobile Number");
    $this->response($this->json($response), 200);
}



//  private function sendLoginOtp()
// {
//     if ($this->get_request_method() != "POST") {
//         $this->response($this->json(['success' => "0", 'error' => "Method Not Acceptable"]), 406);
//         return;
//     }

//     $email = $this->_request['email'];

//     if (empty($email)) {
//         $this->response($this->json(['success' => "0", 'error' => "Please Enter Email"]), 200);
//         return;
//     }

//     try {

//         $sql = mysqli_query($this->db, "SELECT * FROM taxivaxi_admins WHERE email='$email'");

//         if (mysqli_num_rows($sql) == 0) {
//             $this->response($this->json(['success' => "0", 'error' => "Email not registered"]), 200);
//             return;
//         }

//         $user = mysqli_fetch_assoc($sql);

       
//         $otp = rand(1000, 9999);

   
//         mysqli_query($this->db, "
//             UPDATE taxivaxi_admins 
//             SET login_otp='$otp'
//             WHERE email='$email'
//         ");

     
//         $details = [
//             'name' => $user['username'],
//             'otp' => $otp
//         ];

    
//         $mail_body = sendOtpMail($details);
//         sendEmail($email, "Your Login OTP | TaxiVaxi", $mail_body);

//         $this->response($this->json([
//             'success' => "1",
//             'error' => "",
//             'message' => "OTP sent successfully"
//         ]), 200);

//     } catch (Exception $e) {

//         $this->response($this->json([
//             'success' => "0",
//             'error' => $e->getMessage()
//         ]), 406);
//     }
// }



private function sendLoginOtp()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json(['success' => "0", 'error' => "Method Not Acceptable"]), 406);
        return;
    }

    $login_input = $this->_request['login_id']; 

    if (empty($login_input)) {
        $this->response($this->json(['success' => "0", 'error' => "Please Enter Email or Mobile Number"]), 200);
        return;
    }

    try {

      

        if (filter_var($login_input, FILTER_VALIDATE_EMAIL)) {
         
            $sql = mysqli_query($this->db, "SELECT * FROM taxivaxi_admins WHERE email='$login_input'");
        } else {
         
            $sql = mysqli_query($this->db, "SELECT * FROM taxivaxi_admins WHERE contact_no='$login_input'");
        }

        if (mysqli_num_rows($sql) == 0) {
            $this->response($this->json(['success' => "0", 'error' => "User not registered"]), 200);
            return;
        }

        $user = mysqli_fetch_assoc($sql);

        $email = $user['email'];
        $contact_no = $user['contact_no'];
        $user_name = $user['username'];

      
        $otp = rand(1000, 9999);

        mysqli_query($this->db, "
            UPDATE taxivaxi_admins 
            SET login_otp='$otp'
            WHERE id='".$user['id']."'
        ");

      
        if (!empty($email)) {

            $details = [
                'name' => $user_name,
                'otp' => $otp
            ];

            $mail_body = sendOtpMail($details);
            sendEmail($email, "Your Login OTP | TaxiVaxi", $mail_body);
            
        }


        if (!empty($contact_no)) {

            $sms_spoc = "Dear " . $user_name . ",\n\nOTP for login to your Cotrav Hotel Agent App Is " . $otp . ".\n\nRegards,\nCotrav";

              $sms_response = sendSMS1($contact_no, $sms_spoc);
        }

        // print_r($sms_response);
        // exit();

        $this->response($this->json([
            'success' => "1",
            'error' => "",
            'message' => "OTP sent successfully"
        ]), 200);

    } catch (Exception $e) {

        $this->response($this->json([
            'success' => "0",
            'error' => $e->getMessage()
        ]), 406);
    }
}



private function verifyLoginOtp()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json(['success' => "0", 'error' => "Method Not Acceptable"]), 406);
    }

    $login_input = $this->_request['login_id']; // email OR mobile
    $otp = $this->_request['otp'];
    $http_user_agent = $this->_request['device_info'];
    $ip = $this->_request['ip'];

    if (empty($login_input) || empty($otp)) {
        $this->response($this->json(['success' => "0", 'error' => "Email and OTP required"]), 200);
    }

    try {

      
        if (filter_var($login_input, FILTER_VALIDATE_EMAIL)) {

            $sql = mysqli_query($this->db, "
                SELECT * FROM taxivaxi_admins 
                WHERE email='$login_input' AND login_otp='$otp'
            ");

        } else {

            $sql = mysqli_query($this->db, "
                SELECT * FROM taxivaxi_admins 
                WHERE contact_no='$login_input' AND login_otp='$otp'
            ");
        }

        if (mysqli_num_rows($sql) == 0) {
            $this->response($this->json(['success' => "0", 'error' => "Invalid OTP"]), 200);
        }

        $user = mysqli_fetch_assoc($sql);
        $agent_id = $user['id'];

       
        $token = md5(uniqid(mt_rand(), true));

        mysqli_query($this->db, "
            INSERT INTO taxivaxi_admins_access_tokens 
            (taxivaxi_admin_id,access_token,http_user_agent,ip)
            VALUES ('$agent_id','$token','$http_user_agent','$ip')
        ");

    
        mysqli_query($this->db, "
            UPDATE taxivaxi_admins 
            SET login_otp=NULL 
            WHERE id='$agent_id'
        ");

        $result = [
            'access_token' => $token,
            'Agent' => $user
        ];

        $this->response($this->json([
            'success' => "1",
            'error' => "",
            'response' => $result
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json(['success' => "0", 'error' => $e->getMessage()]), 406);
    }
}







// private function verifyLoginOtp()
// {
//     if ($this->get_request_method() != "POST") {
//         $this->response($this->json(['success' => "0", 'error' => "Method Not Acceptable"]), 406);
//     }

//     $email = $this->_request['email'];
//     $otp = $this->_request['otp'];
//     $http_user_agent = $this->_request['device_info'];
//     $ip = $this->_request['ip'];

//     if (empty($email) || empty($otp)) {
//         $this->response($this->json(['success' => "0", 'error' => "Email and OTP required"]), 200);
//     }

//     try {

//         $sql = mysqli_query($this->db, "
//             SELECT * FROM taxivaxi_admins 
//             WHERE email='$email' AND login_otp='$otp'
//         ");

//         if (mysqli_num_rows($sql) == 0) {
//             $this->response($this->json(['success' => "0", 'error' => "Invalid OTP"]), 200);
//         }

//         $user = mysqli_fetch_assoc($sql);
//         $agent_id = $user['id'];

        
//         $token = md5(uniqid(mt_rand(), true));

//         mysqli_query($this->db, "
//             INSERT INTO taxivaxi_admins_access_tokens 
//             (taxivaxi_admin_id,access_token,http_user_agent,ip)
//             VALUES ('$agent_id','$token','$http_user_agent','$ip')
//         ");

        
//         mysqli_query($this->db, "
//             UPDATE taxivaxi_admins 
//             SET login_otp=NULL 
//             WHERE id='$agent_id'
//         ");

//         $result = [
//             'access_token' => $token,
//             'Agent' => $user
//         ];

//         $this->response($this->json([
//             'success' => "1",
//             'error' => "",
//             'response' => $result
//         ]), 200);

//     } catch (Exception $e) {
//         $this->response($this->json(['success' => "0", 'error' => $e->getMessage()]), 406);
//     }
// }




    private function updateFCMRegID() {

       
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $agent_id = $this->checkTaxiVaxiAgent($token_id);


        $fcm_regid = $this->_request['fcm_reg_id'];

        $update_query = "UPDATE taxivaxi_admins set fcm_reg_id = '$fcm_regid' WHERE id = '$agent_id'";

        try {
            mysqli_query($this->db, $update_query);
            $result = array('user_id' => $agent_id, 'message' => 'FCM Token Updated Successfully');
            $result = array('access_token' => $token_id, 'user' => $result);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxiBookings() {
        $token_id = $this->_request['access_token'];
        $agent_id = $this->checkTaxiVaxiAgent($token_id);
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id, b.reference_no, b.ass_code `assessment_code`, c.name `city`, b.pickup_location, b.drop_location, b.pickup_datetime, b.booking_date, b.approved_date, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.operator_id, b.operator_name, b.operator_contact, b.driver_name, b.driver_contact, b.taxi_reg_no, tt.name `taxi_type_name`, b.tour_type, b.taxi_model_name `taxi_model_name_radio`, tm.name `taxi_model_name`, b.operator_package, r.package_name `client_package_name`, b.taxi_type_id, b.city_id, u.user_name `spoc_name`, u.user_contact `spoc_contact`
							FROM bookings `b`
							LEFT JOIN cities `c` ON c.id = b.city_id
							LEFT JOIN taxi_types `tt` ON tt.id = b.taxi_type_id
							LEFT JOIN taxi_models `tm` ON tm.id = b.taxi_model_id
							LEFT JOIN rates `r` ON r.id = b.rate_id
							INNER JOIN user_bookings `ub` ON ub.booking_id = b.id
							INNER JOIN users `u` ON u.id = ub.user_id
							WHERE b.tour_type != 0";

            switch ($booking_type) {
                case 'active_unassigned': {
                        $query .= " AND (DATE_ADD(b.pickup_datetime, INTERVAL 2 HOUR) > NOW() AND (b.status_user != 2 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi NOT IN (2,3)))";
                        break;
                    }
                case 'active_assigned': {
                        $query .= " AND DATE_ADD(b.pickup_datetime, INTERVAL 2 HOUR) > NOW() AND b.status_user = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3";
                        break;
                    }
                case 'archived_unassigned': {
                        $query .= " AND (DATE_ADD(b.pickup_datetime, INTERVAL 2 HOUR) < NOW() AND (b.status_user != 2 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi NOT IN (2,3)))";
                        break;
                    }
                case 'archived_assigned': {
                        $query .= " AND (DATE_ADD(b.pickup_datetime, INTERVAL 2 HOUR) < NOW() AND (b.status_user != 2 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3))";
                        break;
                    }
            }

            $query2 = $query . " ORDER BY b.pickup_datetime asc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.pickup_datetime asc LIMIT $limit_from,10";


            //echo $query; die;

            $result = array();

            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    if (is_null($rlt['taxi_model_name']))
                        $rlt['taxi_model_name'] = '';

                    if (is_null($rlt['operator_package']))
                        $rlt['operator_package'] = '';

                    if (is_null($rlt['operator_id']))
                        $rlt['operator_id'] = '';

                    if (is_null($rlt['operator_name']))
                        $rlt['operator_name'] = '';

                    //$rlt['pickup_datetime'] = date('d M Y | H:i', strtotime($rlt['pickup_datetime']));
                    //$rlt['booking_datetime'] = date('d M Y | H:i', strtotime($rlt['approved_date']));

                    $sql2 = mysqli_query($this->db, "SELECT id, people_name, people_contact from people where id in (SELECT people_id from people_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $tour_type = $rlt['tour_type'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';


                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = '#F95705';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = '#DC040E';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = '#089845';
                    }

                    switch ($status_taxivaxi) {
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = '#F95705';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = '#022579';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = '#DC040E';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = '#089845';
                                break;
                            }
                    }

                    switch ($tour_type) {
                        case '0': {
                                $rlt['tour_type'] = 'Radio';
                                break;
                            }
                        case '1': {
                                $rlt['tour_type'] = 'Local';
                                break;
                            }
                        case '2': {
                                $rlt['tour_type'] = 'Outstation';
                                break;
                            }
                    }

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_tv'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);
                }
            }


            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'agent_id' => $agent_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function acceptTaxiBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);
        $booking_id = $this->_request['booking_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT id from bookings WHERE id = '$booking_id' and status_auth_taxivaxi in (1,3)");
            if (mysqli_num_rows($sql) > 0) {
                $response = array(
                    'success' => "0",
                    'error' => "Taxi Booking # $booking_id is already accepted."
                );
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth_taxivaxi = '1',assigned_to='$auth_id', tv_accept_reject_date=now() where id = '$booking_id'");

            if ($query) {
                mysqli_query($this->db, "INSERT INTO taxi_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");

                $sqlb = mysqli_query($this->db, "SELECT
						b.*,
						r.package_name,
						tt.name `taxi_type_name`,
						a.has_auth_level,ssi.sender_id `sms_sender_id`, a.send_accept_sms,a.corporate_name,a.taxivaxi_loc_ot_number,
						u.user_name, u.user_contact, u.email
						from bookings `b`
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join rates `r` on b.rate_id = r.id
						left join admins `a` on b.admin_id = a.id
						left join user_bookings `ub` on b.id = ub.booking_id
						left join users `u` on ub.user_id = u.id
						inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                if ($resultb['tour_type'] == '1') {
                    $resultb['trip'] = 'Local';
                } else
                    $resultb['trip'] = 'Outstation';

                $sms_sender_id = $resultb['sms_sender_id'];

                // Shall be replaced with proper Sender Name from the Database Later
                if ($sms_sender_id == 'TLPARO')
                    $sms_sender_name = 'TravelParo';
                elseif ($sms_sender_id == 'LALVIS') {
                    $sms_sender_name = 'Fujirebio India Private Limited';
                    $sms_sender_id = 'TXIVXI';
                } else
                    $sms_sender_name = 'TaxiVaxi Corporate';

                $send_accept_sms = $resultb['send_accept_sms'];
                $pickup_datetime = date('d M Y h:i A', strtotime($resultb['pickup_datetime']));

                if (time() > strtotime($resultb['pickup_datetime'])) {
                    $send_accept_sms = 0;
                }

                // SMS to SPOC in case of Approver not there
                if ($resultb['tour_type'] != '0' && $resultb['has_auth_level'] == '0') {
                    // Get Employees to send SMS
                    $sqlt = mysqli_query($this->db, "SELECT
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id' ORDER BY pb.id");

                    $oes = array();
                    $i = 0;
                    $oe_names = "";
                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                        $oes[] = $resultt;
                        if ($i == 0)
                            $oe_names .= $resultt['people_name'];
                        else
                            $oe_names .= ', ' . $resultt['people_name'];
                        $i++;
                    }

                    // SMS to SPOC
                    if ($send_accept_sms == '1') {
                        $m = "Dear " . $resultb['user_name'] . "\n\nWe have received the booking from you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\nPassenger: " . $oe_names . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";
                        sendESMS($resultb['user_contact'], $m, $sms_sender_id);

                        if ($resultb['admin_id'] == '35') { // DLIGHT
                            $m = "Dear Akhileshwar Jha\n\nWe have received the booking from you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\nPassenger: " . $oe_names . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";
                            sendESMS('8178859659', $m, $sms_sender_id);
                        }

                        // SMS to all OEs
                        foreach ($oes as $oe) {
                            $m = "Dear " . $oe['people_name'] . "\n\nWe have received the booking for you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";
                            sendESMS($oe['people_contact'], $m, $sms_sender_id);
                        }
                        if ($sms_sender_id == 'TXIVXI') {
                            $mail_body = taxiBookingAccepted($resultb, $user_details, $employee_details, $oes, 'spoc');
                            $email_ids = $resultb['email'];
                            if ($resultb['admin_id'] == '35')
                                $email_ids .= ", akhileshwar.jha@dlight.com";
                            sendEmail($email_ids, $resultb['reference_no'] . " - Booking Confirmed", $mail_body, 'TaxiVaxi Corporate<corporate@taxivaxi.com>', $cc);
                        }
                    }
                }

                $result = array(
                    'booking_id' => $booking_id,
                    'message' => 'Booking Accepted Successfully'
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

    private function rejectTaxiBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = mysqli_escape_string($this->db, $this->_request['reason_cancel']);
        $cancelled_by = $this->_request['cancelled_by'];
        $cancellation_charge = $this->_request['cancellation_charge'];
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];

        try {
            $query = mysqli_query($this->db, "UPDATE bookings set
					status_auth_taxivaxi = '2' , cancel_reason = '$reason', rejected_date = now()
					where id = '$booking_id'");
            if ($query) {
                mysqli_query($this->db, "INSERT INTO taxi_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");

                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT
						b.*, a.billing_state_id, a.gst_id, be.gst_id `entity_gst_id`,
						r.package_name, r.base_rate, r.km_rate, r.hour_rate, tt.name `taxi_type_name`
						from bookings `b`
						inner join admins `a` on b.admin_id = a.id
						left join billing_entities `be` on b.billing_entity = be.entity_name
						left join rates `r` on b.rate_id = r.id
						left join taxi_types `tt`on b.taxi_type_id = tt.id
						where b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $resultb['cancel_reason'] = $reason;
                $resultb['cancelled_by'] = $cancelled_by;

                // Generete common varialble for email

                if ($resultb['tour_type'] == '0') {
                    $resultb['trip'] = 'Radio Taxi';
                } elseif ($resultb['tour_type'] == '1') {
                    $resultb['trip'] = 'Local Package';
                } else {
                    $resultb['trip'] = 'Outstation';
                }

                if ($resultb['tour_type'] == '0') {
                    $resultb['package'] = 'Radio';
                } elseif ($resultb['tour_type'] == '1') {
                    $resultb['package'] = $resultb['package_name'];
                } else {
                    $resultb['package'] = $resultb['days'] . " Days";
                }

                if ($resultb['tour_type'] == '0') {
                    $resultb['car_type'] = 'Sedan';
                } else {
                    $resultb['car_type'] = $resultb['taxi_type_name'];
                }

                // Generate user details for email
                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name
						from user_bookings `b`
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
                $c = 1;
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $resultb['name'] = $resultt['user_name'];
                    $resultb['email'] = $resultt['email'];
                    $resultb['user_cid'] = $resultt['user_cid'];
                    $resultb['user_contact'] = $resultt['user_contact'];
                    $resultb['corporate_name'] = $resultt['corporate_name'];
                }
                $user_details = '';
                $company_name = '';
                for ($i = 1; $i <= 1; $i++) {
                    $e_id = $resultb['user_cid'];
                    $n = $resultb['name'];
                    $c = $resultb['corporate_name'];
                    $company_name = $c;
                    $e = $resultb['email'];
                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }

                // Generate employee details for email
                $passengers = array();

                $sqlt = mysqli_query($this->db, "SELECT
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $employee_details = '';
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $passengers[] = $resultt;
                    $e_id = $resultt['people_cid'];
                    $n = $resultt['people_name'];
                    $c = $resultt['people_contact'];
                    $e = $resultt['people_email'];
                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }

                $resultb['People'] = $passengers;
                $resultb['booking_id'] = $booking_id;

                if ($send_email) {
                    // Communicate to spocs
                    $mail_body = rejectionByTaxivaxiToSpoc($resultb, $i, $user_details, $employee_details);
                    sendEmail($resultb['email'], $resultb['reference_no'] . " - Booking Rejected!!", $mail_body);

                    // Communicate to all employees
                    $sqlt = mysqli_query($this->db, "SELECT
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                        $mail_body = rejectionByTaxivaxiToEmployee($resultb, $i, $user_details, $employee_details);
                        sendEmail($resultt['people_email'], $resultb['reference_no'] . " - " . $company_name . " Booking Rejected!!", $mail_body);
                    }
                }

                if ($send_sms) {
                    // SMS to SPOC
                    $m = "Dear " . $resultb['name'] . ",\n\nBooking Id " . $resultb['reference_no'] . " has been rejected by TaxiVaxi due to unavailability of Cab.\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($resultb['user_contact'], $m);

                    // SMS to all Employees
                    $sqlt = mysqli_query($this->db, "SELECT
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                        $m = "Dear " . $resultt['people_name'] . ",\n\nBooking Id " . $resultb['reference_no'] . " has been rejected by TaxiVaxi due to unavailability of Cab.\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        sendESMS($resultt['people_contact'], $m);
                    }
                }

                // Email to Operator
                if ($resultb['operator_id'] && $send_email == '1') {
                    $mail_body = "Dear " . $resultb['operator_name'] . ",<br><br>Booking Id " . $resultb['reference_no'] . " has been cancelled by TaxiVaxi.<br><br>Please call at " . TAXIVAXI_NUMBER . " for any query.<br><br>Rgrds,<br>TaxiVaxi.";
                    sendEmail($resultb['operator_email'], $resultb['reference_no'] . " - Booking Cancelled By TaxiVaxi", $mail_body);
                }
                if ($resultb['driver_name'] && $send_sms == '1') {
                    $msg_body = "Dear " . $resultb['driver_name'] . ",\n\nBooking Id " . $resultb['reference_no'] . " has been cancelled by TaxiVaxi.\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    sendESMS($resultb['driver_contact'], $msg_body);
                }

                if ($cancellation_charge > 0) { // Create Invoice, duty slip and bill
                    $resultb['cancellation_charge'] = $cancellation_charge;

                    $pdf_url = $this->createCancellationInvoice($resultb);

                    $response = array(
                        'success' => "0",
                        'error' => $pdf_url
                    );
                    $this->response($this->json($response), 200);
                }

                $result = array(
                    'booking_id' => $booking_id,
                    'message' => 'Booking Rejected Successfully'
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

    private function getAllOperators() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT * FROM operators order by operator_name");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Operators' => $result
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

    private function getDistinctOperatorPackages() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxiVaxiAgent($token_id);

        $operator_id = $this->_request['operator_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];
        $city_id = $this->_request['city_id'];
        $tour_type = $this->_request['tour_type'];

        try {
            $sql = mysqli_query($this->db, "SELECT DISTINCT package_name
					FROM operator_rates
					WHERE operator_id='$operator_id' and taxi_type_id='$taxi_type_id' and city_id='$city_id' ");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Packages' => $result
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

    private function assignOperator() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);

        $booking_id = $this->_request['booking_id'];
        $operator_id = $this->_request['operator_id'];
        $package_name = $this->_request['package_name'];
        $instruction_to_operator = $this->_request['instruction_to_operator'];

        $sqlo = mysqli_query($this->db, "SELECT *
				from operators
				where id = '$operator_id'");
        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);
        $name = $resulto['operator_name'];
        $email = $resulto['operator_email'];
        $contact_no = $resulto['operator_contact'];

        $sqlo = mysqli_query($this->db, "SELECT * from operator_contacts where operator_id = '$operator_id'");
        if (mysqli_num_rows($sqlo) > 0) {
            $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);
            if ($resulto['email'])
                $email .= "," . $resulto['email'];
        }

        // Delete from Operator portal if assigned previously
        mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

        mysqli_query($this->db, "UPDATE bookings SET operator_id='$operator_id', operator_name = '$name',operator_email = '$email',operator_contact = '$contact_no', operator_package = '$package_name', instruction_to_operator = '$instruction_to_operator' where id = '$booking_id'");

        $sqll = mysqli_query($this->db, "SELECT
				b.*,
				r.package_name,c.name `city`,
				tt.name `taxi_type_namee`,
				g.group_name
				from bookings `b`
				left join `groups` `g` on b.group_id = g.id
				left join rates `r` on b.rate_id = r.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join cities `c` on b.city_id = c.id
				where b.id = '$booking_id'");
        $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);
        $r_no = $resultl['reference_no'];

        // Generete common varialble for email
        // $pickup_datetime = date();
        $city_id = $resultl['city_id'];
        $taxi_type_name = $resultl['taxi_type_name'];
        $booking_ref_no = $resultl['reference_no'];
        $booking_details['booking_id'] = $resultl['reference_no'];
        $booking_details['city'] = $resultl['city'];
        $booking_details['pickup_datetime'] = date("d M Y - h:i a", strtotime($resultl['pickup_datetime']));
        $booking_details['pickup_location'] = $resultl['pickup_location'];
        $booking_details['drop_location'] = $resultl['drop_location'];
        $booking_details['instruction_to_operator'] = $resultl['instruction_to_operator'];
        $tour_type = $resultl['tour_type'];

        // Assign Booking to reflect on Operator Portal (Will be replaced with external API)
        if ($tour_type == '1' || $tour_type == '2') {
            $sql = mysqli_query($this->db, "SELECT id from operator_bookings where booking_id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0)
                mysqli_query($this->db, "UPDATE operator_bookings set operator_id = '$operator_id', taxi_id = NULL, taxi_reg_no = '', driver_id = NULL, driver_name = '', driver_contact = '', package_name = '$package_name', is_accepted = 0, accept_time = '0000-00-00', is_rejected = 0, reject_time = '0000-00-00', is_assigned = 0, assign_time = '0000-00-00', status = 'Pending' WHERE booking_id = '$booking_id'");
            else
                mysqli_query($this->db, "INSERT INTO operator_bookings (booking_id,booking_ref_no, operator_id, city_id, taxi_type,package_name) VALUES ('$booking_id','$booking_ref_no', '$operator_id', '$city_id', '$taxi_type_name','$package_name')");
        }

        if ($tour_type == '0') {
            $booking_details['tour_type'] = 'Radio Taxi';
        } elseif ($tour_type == '1') {
            $booking_details['tour_type'] = 'Local Package';
        } else {
            $booking_details['tour_type'] = 'Outstation';
        }

        /*
         * if($tour_type == '0')
         * {
         * $booking_details['package'] = 'Radio';
         * }
         */
        if ($tour_type == '1') {
            $booking_details['package'] = $package_name;
        } else {
            $booking_details['package'] = $resultl['days'] . " Days";
        }

        // $booking_details['package'] = $package_name;

        if ($tour_type == '0') {
            $booking_details['taxi_type_name'] = 'Sedan';
        } else {
            $booking_details['taxi_type_name'] = $resultl['taxi_type_namee'];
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

        // Communication to Operator
        $mail_body = bookingDetailsToOperator($booking_details, $employee_details);
        sendEmail($email, "TaxiVaxi Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "]", $mail_body);

        // sms to operator
        $sqlt = mysqli_query($this->db, "SELECT
				p.people_cid, p.people_name, p.people_email, p.people_contact
				from people_bookings `pb`
				left join people `p` on pb.people_id = p.id
				where pb.booking_id = '$booking_id' LIMIT 1");
        $resulttmp = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
        $m = "Dear " . $name . ",\nBooking from TaxiVaxi.\nBooking Id: " . $booking_details['booking_id'] . "\nCar Type: " . $booking_details['taxi_type_name'] . "\nPackage: " . $booking_details['tour_type'] . "\nUse: " . $booking_details['package'] . "\nFrom: " . $booking_details['pickup_location'];
        if ($tour_type == '2') {
            $m .= "\nTo: " . $booking_details['drop_location'];
        }
        $m .= "\nTime: " . date('d M Y - H:i', strtotime($resultl['pickup_datetime'])) . "\nGuest: " . $resulttmp['people_name'] . "-" . $resulttmp['people_contact'] . "\n\nEmail also Sent. Please allocate Car and Driver to this booking at the earliest.\nRegards\nTaxiVaxi";
        sendESMS($contact_no, $m);

        // Send Response
        $result = array(
            'access_token' => $token_id,
            'Message' => 'Details Sent Successfully',
            "sms" => $m,
            "sql_result" => $resulttmp
        );
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result
        );
        $this->response($this->json($success), 200);
    }

    private function assignTaxiBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);
        $booking_id = $this->_request['booking_id'];
        $reference_no = $this->_request['crn_no'];
        $driver_name = $this->_request['driver_name'];
        $driver_contact = $this->_request['driver_contact'];
        $garage_location = $this->_request['garage_location'];
        $garage_distance = $this->_request['garage_distance'];
        $operator_id = $this->_request['operator_id'];
        $operator_package = $this->_request['operator_package'];
        $sqlo = mysqli_query($this->db, "SELECT *
				from operators
				where id = '$operator_id'");
        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);
        $operator_name = $resulto['operator_name'];
        $operator_contact = $resulto['operator_contact'];
        $operator_email = $resulto['operator_email'];
        $taxi_model_id = $this->_request['taxi_model_id'];
        $taxi_reg_no = $this->_request['taxi_reg_no'];
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        $send_driver_sms = $this->_request['send_driver_sms'];

        $sms_nodes = array();
        try {
            // Delete from operator portal if assigned previously
            mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

            $query = mysqli_query($this->db, "UPDATE bookings set external_reference_no = '$reference_no', driver_name = '$driver_name',
					driver_contact='$driver_contact', operator_id = '$operator_id', operator_name = '$operator_name',
					operator_contact = '$operator_contact', operator_email = '$operator_email', operator_package = '$operator_package',
					taxi_model_id = '$taxi_model_id', taxi_reg_no = '$taxi_reg_no', is_assign = 1,
					status_auth_taxivaxi = 3, status = 'Assigned' , assign_date=now(), garage_location = '$garage_location',
					garage_distance = '$garage_distance'
					where id = '$booking_id'");

            // Get RM1 and RM2
            $query = mysqli_query($this->db, "SELECT rm1.email `rm1_email`, rm2.email `rm2_email` from bookings `b` left join admin_rms `rm` on b.admin_id = rm.admin_id left join taxivaxi_admins `rm1` on rm.rm1_id = rm1.id left join taxivaxi_admins `rm2` on rm.rm2_id = rm2.id where b.id = '$booking_id' LIMIT 1");

            $rm1_email = '';
            $rm2_email = '';
            $cc = array();
            if (mysqli_num_rows($query) > 0) {
                $rlt = mysqli_fetch_array($query, MYSQLI_ASSOC);
                $rm1_email = $rlt['rm1_email'];
                $rm2_email = $rlt['rm2_email'];
            }

            if ($rm1_email && $rm2_email)
                $cc[] = $rm1_email;
            $cc[] = $rm2_email;

            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*,
						r.package_name,
						tm.name `taxi_model_namee`,
						tt.name `tt_name`	,
						a.contact_name `tcs_name`, a.contact_no `tcs_no` ,a.notification_to_passengers, a.taxivaxi_loc_ot_number, ssi.sender_id `sms_sender_id`
						from bookings `b`
						left join rates `r` on b.rate_id = r.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join taxi_models `tm`on b.taxi_model_id = tm.id
						left join admins `a` on b.admin_id = a.id
						left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $booking_ref_no = $resultb['reference_no'];

                $sms_sender_id = $resultb['sms_sender_id'];
                // Shall be replaced with proper Sender Name from the Database Later
                if ($sms_sender_id == 'TLPARO') {
                    $sms_sender_name = 'TravelParo';
                    $mail_from = "TravelParo<info@travelparo.com>";
                    // $send_email = 0;
                } elseif ($sms_sender_id == 'LALVIS') {
                    $sms_sender_id = 'ASSIGN';
                    $sms_sender_name = 'Fujirebio India Private Limited';
                    $mail_from = "TaxiVaxi Corporate<corporate@taxivaxi.com>";
                    $send_email = 0;
                } else {
                    $sms_sender_name = 'TaxiVaxi';
                    $mail_from = "TaxiVaxi Corporate<corporate@taxivaxi.com>";
                }

                // For sms to tcs
                $booking_details['admin_id'] = $resultb['admin_id'];
                $booking_details['tcs_name'] = $resultb['tcs_name'];
                $booking_details['tcs_no'] = $resultb['tcs_no'];
                $booking_details['booking_date'] = $resultb['booking_date'];
                $notification_to_passengers = $resultb['notification_to_passengers'];
                // Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['tour_type'] = $resultb['tour_type'];
                $booking_details['taxi_type_name'] = $resultb['tt_name'];
                $booking_details['id'] = $resultb['id'];
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['drop_location'] = $resultb['drop_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                $pickup_datetime = date('d M Y h:i A', strtotime($booking_details['pickup_datetime']));
                $booking_details['taxivaxi_number'] = $resultb['taxivaxi_loc_ot_number'];
                if ($resultb['tour_type'] == '0') {
                    $booking_details['trip'] = 'Radio Taxi';
                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
                } elseif ($resultb['tour_type'] == '1') {
                    $booking_details['trip'] = 'Local';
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
                    $booking_details['taxi_model_name'] = 'Sedan';
                } else {
                    $booking_details['taxi_model_name'] = $resultb['taxi_model_namee'];
                }

                $booking_details['taxi_reg_no'] = $resultb['taxi_reg_no'];
                $booking_details['driver_name'] = $resultb['driver_name'];
                $booking_details['driver_contact'] = $resultb['driver_contact'];

                // $driver_id = $this->_addDriver($operator_id,$booking_details['driver_name'],$booking_details['driver_contact']);
                // Generate spoc details for email
                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name
						from user_bookings `b`
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.booking_id = '$booking_id'");
                $c = 1;
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $booking_details['name'] = $resultt['user_name'];
                    $booking_details['email'] = $resultt['email'];
                    $booking_details['user_cid'] = $resultt['user_cid'];
                    $booking_details['user_contact'] = $resultt['user_contact'];
                    $booking_details['corporate_name'] = $resultt['corporate_name'];
                }
                $user_details = '';
                $company_name = '';
                for ($i = 1; $i <= 1; $i++) {
                    $e_id = $booking_details['user_cid'];
                    $n = $booking_details['name'];
                    $c = $booking_details['corporate_name'];
                    $company_name = $c;
                    $e = $booking_details['email'];
                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }

                // Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $employee_details = '';
                $oes = array();
                $i = 0;
                $oe_names = "";
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $e_id = $resultt['people_cid'];
                    $n = $resultt['people_name'];
                    $c = $resultt['people_contact'];
                    $e = $resultt['people_email'];
                    $oes[] = $resultt;
                    if ($i == 0)
                        $oe_names .= $resultt['people_name'];
                    else
                        $oe_names .= ', ' . $resultt['people_name'];
                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                    $i++;
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                if ($send_email == '1') {
                    // Communicate to all spocs
                    // $mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);
                    $spoc_email = $booking_details['email'];
                    if ($booking_details['admin_id'] == '35')
                        $spoc_email .= ", akhileshwar.jha@dlight.com";
                    if ($sms_sender_id != 'TLPARO')
                        $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'spoc');
                    else
                        $mail_body = tp_taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'spoc');
                    sendEmail($spoc_email, $booking_details['reference_no'] . " - Booking Assigned", $mail_body, $mail_from, $cc);
                    // Communicate to all employees
                    if ($notification_to_passengers == '1') {
                        foreach ($oes as $oe) {
                            // $mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);
                            if ($sms_sender_id != 'TLPARO')
                                $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);
                            else
                                $mail_body = tp_taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);
                            sendEmail($oe['people_email'], $booking_details['reference_no'] . " - Booking Assigned", $mail_body, $mail_from);
                        }
                    }
                }
                if ($send_sms == '1') {
                    // SMS to SPOC
                    $m = "Dear " . $booking_details["name"] . "\n\nYour Booking ID " . $booking_details["booking_id"] . " is confirmed.\n\nPickup From: " . $booking_details["pickup_location"] . "\nPickup on: " . $pickup_datetime . "\nCar: " . $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")\nDriver: " . $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")\nPassenger: " . $oe_names . "\n\nFor any assistance, please call us at " . $booking_details['taxivaxi_number'] . "\n\n$sms_sender_name";

                    $data['msg'] = $m;
                    $data['contact_no'] = $booking_details['user_contact'];
                    $data['sms_sender_id'] = $sms_sender_id;
                    $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                    if ($booking_details['admin_id'] == '35') {
                        $m = "Dear Akhileshwar Jha\n\nYour Booking ID " . $booking_details["booking_id"] . " is confirmed.\n\nPickup From: " . $booking_details["pickup_location"] . "\nPickup on: " . $pickup_datetime . "\nCar: " . $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")\nDriver: " . $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")\nPassenger: " . $oe_names . "\n\nFor any assistance, please call us at " . $booking_details['taxivaxi_number'] . "\n\n$sms_sender_name";

                        $data['msg'] = $m;
                        $data['contact_no'] = '8178859659';
                        $data['sms_sender_id'] = $sms_sender_id;
                        $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
                    }

                    // SMS to all Employees
                    if ($notification_to_passengers == '1') {
                        foreach ($oes as $oe) {

                            $m = "Dear " . $oe["people_name"] . "\n\nYour Booking ID " . $booking_details["booking_id"] . " is confirmed.\n\nPickup From: " . $booking_details["pickup_location"] . "\nPickup on: " . $pickup_datetime . "\nCar: " . $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")\nDriver: " . $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")\n\nFor any assistance, please call us at " . $booking_details['taxivaxi_number'] . "\n\nRegards\n$sms_sender_name";

                            $data['msg'] = $m;
                            $data['contact_no'] = $oe['people_contact'];
                            $data['sms_sender_id'] = $sms_sender_id;
                            $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
                        }
                    }

                    // sendESMS($driver_contact, $m);
                }

                // SMS to driver
                if ($send_driver_sms) {
                    $guest = "";
                    $i = 0;
                    foreach ($oes as $oe) {
                        $guest .= $oe["people_name"];
                        if ($i == 0) {
                            $guest .= " (" . $oe['people_contact'] . ")";
                        }
                        $guest .= ",";
                        $i++;
                    }
                    $guest = rtrim($guest, ',');

                    $m = "Booking from TaxiVaxi.\nBooking Id: " . $booking_details['reference_no'] . "\nCar Type: " . $booking_details['taxi_model_name'] . "\nFrom: " . $booking_details['pickup_location'] . "\nTime: " . date('d M Y - h:i a', strtotime($resultb['pickup_datetime'])) . "\nGuest: " . $guest . "\n\nCarry Duty Slip and put the booking Id. Report 15 mins before time.\n\nRegards\nTaxiVaxi";

                    $data['msg'] = $m;
                    $data['contact_no'] = $booking_details["driver_contact"];
                    $data['sms_sender_id'] = 'TXIVXI';
                    $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
                }

                // Send SMS
                $this->sendMultipleRequestCurl($sms_nodes);

                $taxi_id = $this->_addTaxi($operator_id, $taxi_reg_no, $taxi_model_id, $resultb['taxi_type_id']);
                $driver_id = $this->_addDriver($operator_id, $driver_name, $driver_contact);
                /*
                 * if(!$taxi_id || !$driver_id)
                 * {
                 * $response = array('success' => "0", 'error' => 'Could not Assign to Operator!!');
                 * $this->response($this->json($response),200);
                 * }
                 */

                // mysqli_query($this->db, "UPDATE operator_bookings set driver_id = '$driver_id', driver_name = '$driver_name', driver_contact = '$driver_contact', taxi_id = '$taxi_id', taxi_reg_no = '$taxi_reg_no', is_assigned = 1, status = 'Assigned', assign_time = now() WHERE booking_id = '$booking_id'");
                mysqli_query($this->db, "INSERT INTO operator_bookings (booking_id, booking_ref_no, driver_id, driver_name, driver_contact, taxi_id, taxi_reg_no, is_assigned, status, assign_time) VALUES ('$booking_id', '$booking_ref_no', '$driver_id', '$driver_name', '$driver_contact', '$taxi_id', '$taxi_reg_no', 1, 'Assigned', now())");

                mysqli_query($this->db, "INSERT INTO trip_details (booking_id, driver_id, taxi_id, trip_status) VALUES ('$booking_id','$driver_id','$taxi_id','Driver Assigned')");

                // Insert Assign Log
                mysqli_query($this->db, "INSERT INTO taxi_assign_log(booking_id,user_id,driver_id,taxi_id,driver_name, driver_contact, taxi_reg_no, operator_id, external_ref_no) VALUES ('$booking_id','$auth_id','$driver_id','$taxi_id','$driver_name','$driver_contact','$taxi_reg_no','$operator_id','$reference_no')");

                $result = array(
                    'booking_id' => $booking_id,
                    'message' => 'Booking Assigned Successfully'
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
                    'error' => 'Could not Assign!!'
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

    private function assignRadioBooking() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxiVaxiAgent($token_id);

        $booking_id = $this->_request['booking_id'];

        $reference_no = $this->_request['crn_no'];
        $operator_id = $this->_request['operator_id'];

        $sqlo = mysqli_query($this->db, "SELECT *
				from operators
				where id = '$operator_id'");
        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);
        $operator_name = $resulto['operator_name'];
        $operator_contact = $resulto['operator_contact'];
        $operator_email = $resulto['operator_email'];

        $driver_name = $this->_request['driver_name'];
        $driver_contact = $this->_request['driver_contact'];

        $taxi_type_name = $this->_request['taxi_type_name'];
        $taxi_reg_no = $this->_request['taxi_reg_no'];
        $taxi_model_name = $this->_request['taxi_model_name'];

        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];

        try {
            mysqli_query($this->db, "UPDATE bookings SET
					external_reference_no='$reference_no', operator_id='$operator_id',
					operator_name='$operator_name', operator_email='$operator_email', operator_contact='$operator_contact',
					driver_name='$driver_name',
					driver_contact='$driver_contact', taxi_type_name='$taxi_type_name',
					taxi_reg_no = '$taxi_reg_no', taxi_model_name='$taxi_model_name', is_assign = 1,
					status_auth_taxivaxi = 3,
					status = 'Assigned', assign_date=now() where id='$booking_id'");

            $sqlb = mysqli_query($this->db, "SELECT
					b.*,
					r.package_name,
					a.contact_name `tcs_name`, a.contact_no `tcs_no`
					from bookings `b`
					left join rates `r` on b.rate_id = r.id
					left join admins `a` on b.admin_id = a.id
					where b.id = '$booking_id' ");
            $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

            // For sms to tcs
            $booking_details['tcs_name'] = $resultb['tcs_name'];
            $booking_details['tcs_no'] = $resultb['tcs_no'];

            // Generete common varialble for email
            // $pickup_datetime = date();
            $booking_details['id'] = $resultb['id'];
            $booking_details['reference_no'] = $resultb['reference_no'];
            $booking_details['booking_id'] = $resultb['reference_no'];
            $booking_details['pickup_location'] = $resultb['pickup_location'];
            $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];

            $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

            $tour_type = $resultb['tour_type'];

            if ($tour_type == '0') {
                $booking_details['trip'] = 'Radio Taxi';
            } elseif ($tour_type == '1') {
                $booking_details['trip'] = 'Local Package';
            } else {
                $booking_details['trip'] = 'Outstation';
            }

            if ($tour_type == '0') {
                $booking_details['package'] = 'Pick-Drop';
            } elseif ($tour_type == '1') {
                $booking_details['package'] = $resultb['package_name'];
            } else {
                $booking_details['package'] = $resultb['days'] . " Days";
            }

            if ($tour_type == '0') {
                $booking_details['taxi_model_name'] = 'Sedan';
            } else {
                $booking_details['taxi_type_name'] = $resultl['taxi_type_namee'];
            }

            $booking_details['taxi_reg_no'] = $resultb['taxi_reg_no'];
            $booking_details['driver_name'] = $resultb['driver_name'];
            $booking_details['driver_contact'] = $resultb['driver_contact'];

            // Generate spoc details for email
            $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
					a.corporate_name
					from user_bookings `b`
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id = a.id
					where b.booking_id = '$booking_id'");
            $c = 1;
            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                $booking_details['name'] = $resultt['user_name'];
                $booking_details['email'] = $resultt['email'];
                $booking_details['user_cid'] = $resultt['user_cid'];
                $booking_details['user_contact'] = $resultt['user_contact'];
                $booking_details['corporate_name'] = $resultt['corporate_name'];
            }
            $user_details = '';
            $company_name = '';
            for ($i = 1; $i <= 1; $i++) {
                $e_id = $booking_details['user_cid'];
                $n = $booking_details['name'];
                $c = $booking_details['corporate_name'];
                $company_name = $c;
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
            $oes = array();
            $i = 0;
            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                $e_id = $resultt['people_cid'];
                $n = $resultt['people_name'];
                $c = $resultt['people_contact'];
                $e = $resultt['people_email'];
                $oes[] = $resultt;
                if ($i == 0)
                    $oe_names .= $resultt['people_name'];
                else
                    $oe_names .= ', ' . $resultt['people_name'];
                $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                $i++;
            }

            // Communicate to all spocs
            if ($send_email == '1') {
                for ($i = 1; $i <= 1; $i++) {
                    // $mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);
                    $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'spoc');
                    sendEmail($booking_details['email'], $booking_details['reference_no'] . " - " . $company_name . " Booking Assigned", $mail_body);
                }
            }

            // Communicate to all employees
            if ($send_email == '1') {
                $sqlt = mysqli_query($this->db, "SELECT
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    // $mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);
                    $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'oe', $resultt['people_name']);
                    sendEmail($resultt['people_email'], $booking_details['reference_no'] . " - " . $company_name . " Booking Assigned", $mail_body);
                }
            }

            if ($send_sms == '1') {
                // SMS to SPOC
                $m = "Dear " . $booking_details['name'] . ",\n\nFor your booking with id " . $booking_details['reference_no'] . ".\nDriver: " . $driver_name . " (" . $driver_contact . ")\nTaxi: " . $taxi_model_name . " (" . $taxi_reg_no . ")\n\nPlease call at " . TAXIVAXI_RADIO_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                sendESMS($booking_details['user_contact'], $m);
                // sendESMS("9881102875", $sms_text);
                // SMS to all Employees
                $sqlt = mysqli_query($this->db, "SELECT
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $n = $resultt['people_name'];

                    $m = "Dear " . $n . ",\n\nFor your booking with id " . $booking_details['reference_no'] . ".\nDriver: " . $driver_name . " (" . $driver_contact . ")\nTaxi: " . $taxi_model_name . " (" . $taxi_reg_no . ")\n\nPlease call at " . TAXIVAXI_RADIO_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    sendESMS($resultt['people_contact'], $m);
                    // sendESMS(' + 91'.$resultt['people_contact'], $m);
                }

                // SMS to driver
                $sqlt = mysqli_query($this->db, "SELECT
						p.people_cid, p.people_name, p.people_email, p.people_contact
						from people_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id' LIMIT 1");
                $resulttmp = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
                $m = "Booking from TaxiVaxi.\nBooking Id: " . $booking_details['reference_no'] . "\nCar Type: " . $booking_details['taxi_type_name'] . "\nPackage: " . $booking_details['trip'] . "\nUse: " . $booking_details['package'] . "\nFrom: " . $booking_details['pickup_location'] . "\nTime: " . date('d M Y - h:i a', strtotime($resultb['pickup_datetime'])) . "\nGuest: " . $resulttmp['people_name'] . "-" . $resulttmp['people_contact'] . "\n\nCarry Duty Slip and put the booking Id. Report 15 mins before time.\n\nRegards\nTaxiVaxi";
                // sendESMS($driver_contact, $m);
            }

            // Insert Assign Log
            mysqli_query($this->db, "INSERT INTO taxi_assign_log(booking_id,user_id,driver_name, driver_contact, taxi_reg_no, operator_id, external_ref_no) VALUES ('$booking_id','$admin_id','$driver_name','$driver_contact','$taxi_reg_no','$operator_id','$reference_no')");

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => 'Booked Successfully with Ref No:CRN' . $crn . '!!'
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

    private function viewTaxiBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, c.name `city`, ta.username `created_by`,
					r.package_name `client_package_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
					tm.name `taxi_model_name_o`, tt.name `taxi_type_name`,
					u.user_cid `spoc_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.base_rate `booking_base_rate`,i.kms_done,i.extra_hours_charge,i.extra_kms_charge,i.driver,i.extras,i.tax,i.total,i.sub_total,i.is_billed,i.bill_id,i.status `invoice_status`,i.created `invoice_created`,i.start_km,i.end_km,i.extra_kms,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.hours_done,i.extra_hours,
					bill.is_paid,bill.bill_reference_no,bill.created_at `bill_created`,a.corporate_name,a.taxi_mgmt_fee,a.radio_mgmt_fee,a.is_radio_service_tax_applicable,a.is_radio_mgmt_fee_fixed,i.comment_client,i.comment_taxivaxi,
					 f.rating, f.issue_type, f.comment `feedback_comment`
					from bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join cities `c` on b.city_id = c.id
					left join rates `r` on b.rate_id = r.id
					left join taxi_models `tm` on b.taxi_model_id = tm.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					left join user_bookings `ub` on ub.booking_id = b.id
					left join users `u` on ub.user_id = u.id
					left join invoice `i` on b.invoice_id = i.id
					left join bills `bill` on i.bill_id = bill.id
					left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
					left join taxi_services_feedback `f` on b.id = f.booking_id
					where  b.id = '$booking_id'");
            $result['invoice_status_str'] = '';
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                switch ($result['tour_type']) {
                    case '0': {
                            $result['tour_type_name'] = 'Radio';
                            break;
                        }
                    case '1': {
                            $result['tour_type_name'] = 'Local';
                            break;
                        }
                    case '2': {
                            $result['tour_type_name'] = 'Outstation';
                            break;
                        }
                }

                $result2 = array();

                switch ($result['invoice_status']) {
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
                        $result['invoice_status'] = '3';
                        break;
                    case '8':
                        $result['invoice_status_str'] = 'Cancelled';
                        break;
                }

                $result['booking_status'] = '';
                if ($result['status_user'] == '1') {
                    if ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                        if ($result['status_auth_taxivaxi'] == '1')
                            $result['booking_status'] = 'Accepted By TaxiVaxi';
                        elseif ($result['status_auth_taxivaxi'] == '2')
                            $result['booking_status'] = 'Rejected By TaxiVaxi';
                        elseif ($result['status_auth_taxivaxi'] == '3')
                            $result['booking_status'] = 'Assigned';
                        else
                            $result['booking_status'] = 'Approved';
                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2')
                        $result['booking_status'] = 'Rejected By Approver';
                    else
                        $result['booking_status'] = 'Pending Approval';
                } else {
                    $result['booking_status'] = 'Cancelled By SPOC';
                }
                $sql2 = mysqli_query($this->db, "SELECT *
						from people `p`
						left join people_bookings `pb` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

                $taxivaxi_comment = '';

                $sql2 = mysqli_query($this->db, "SELECT tc.comment, tc.comment_date, ta.username `comment_by` from
						taxivaxi_taxi_booking_comments `tc`
						left join taxivaxi_admins `ta` on tc.taxivaxi_user_id = ta.id
						where tc.booking_id = '$booking_id' and tc.comment != ''");

                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $taxivaxi_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }

                $result['taxivaxi_user_comments'] = $taxivaxi_comment;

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

    private function getTaxiModels() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);
        $booking_id = $this->_request['booking_id'];

        try {
            $sqlt = mysqli_query($this->db, "select taxi_type_id,admin_id from bookings where id='$booking_id'");
            $rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
            $taxi_type_id = $rltt['taxi_type_id'];
            $admin_id = $rltt['admin_id'];

            if ($taxi_type_id) {
                // $sql = mysqli_query($this->db, "SELECT * from taxi_models where taxi_type_id = '$taxi_type_id'");
                $sql = mysqli_query($this->db, "SELECT * from taxi_models");
                if (mysqli_num_rows($sql) > 0) {
                    $result = array();
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                        array_push($result, $rlt);
                        // $result[] = $rlt;
                    }
                    $result = array(
                        'access_token' => $token_id,
                        'TaxiModels' => $result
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
                        'error' => 'No Result Found1-' . $taxi_type_id
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $sql = mysqli_query($this->db, "select * from taxi_models");
                if (mysqli_num_rows($sql) > 0) {
                    $result = array();
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                        array_push($result, $rlt);
                        // $result[] = $rlt;
                    }
                    $result = array(
                        'access_token' => $token_id,
                        'TaxiModels' => $result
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
                        'error' => 'No Result Found2'
                    );
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function searchTaxiBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);

        $booking_id = $this->_request['booking_id'];
        $pickup_date = $this->_request['pickup_date'];
        $pickup_location = $this->_request['pickup_location'];
        $city_id = $this->_request['city_id'];
        $spoc_id = $this->_request['spoc_id'];
        $people_id = $this->_request['people_id'];
        $operator_name = $this->_request['operator_name'];
        $external_reference_no = $this->_request['crn_no'];

        try {
            $query = "SELECT b.id, b.reference_no, b.ass_code `assessment_code`, c.name `city`, b.pickup_location, b.drop_location, b.pickup_datetime, b.booking_date, b.approved_date, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.operator_id, b.operator_name, b.operator_contact, b.driver_name, b.driver_contact, b.taxi_reg_no, tt.name `taxi_type_name`, b.tour_type, b.taxi_model_name `taxi_model_name_radio`, tm.name `taxi_model_name`, b.operator_package, r.package_name `client_package_name`, b.taxi_type_id, b.city_id, u.user_name `spoc_name`, u.user_contact `spoc_contact`
				from bookings `b`
				left join cities `c` on b.city_id = c.id
				left join rates `r` on r.id = b.rate_id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on tm.id = b.taxi_model_id
				left join `groups` `g` on b.group_id = g.id
				left join user_bookings `ub` on b.id = ub.booking_id
				left join users `u` on ub.user_id = u.id
				left join admins `a` on b.admin_id = a.id";

            $query .= " WHERE b.reference_no like '%$booking_id%'";

            if ($pickup_date) {
                if ($booking_id)
                    $query .= " OR b.pickup_datetime like '$pickup_date%'";
                else
                    $query .= " AND b.pickup_datetime like '$pickup_date%'";
            }

            if ($pickup_location) {
                if ($booking_id)
                    $query .= " OR b.pickup_location like '%$pickup_location%'";
                else
                    $query .= " AND b.pickup_location like '%$pickup_location%'";
            }

            if ($city_id) {
                if ($booking_id)
                    $query .= " OR b.city_id = '$city_id'";
                else
                    $query .= " AND b.city_id = '$city_id'";
            }
            if ($spoc_id) {
                if ($booking_id)
                    $query .= " OR ub.user_id = '$spoc_id'";
                else
                    $query .= " AND ub.user_id = '$spoc_id'";
            }

            if ($operator_name) {
                if ($booking_id)
                    $query .= " OR b.operator_name like '%$operator_name%'";
                else
                    $query .= " AND b.operator_name like '%$operator_name%' AND DATEDIFF( NOW( ) , b.pickup_datetime) < 366";
            }
            if ($external_reference_no) {
                if ($booking_id)
                    $query .= " OR b.external_reference_no like '%$external_reference_no%'";
                else
                    $query .= " AND b.external_reference_no like '%$external_reference_no%'";
            }

            if ($user_type == 'cadmin')
                $query .= ") AND b.admin_id = '$auth_id'";
            else
                $query .= "";

            $query .= " ORDER BY b.pickup_datetime desc LIMIT 0,1000";
            // echo $query; die;

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $booking_id = $rlt['id'];

                    $rlt['pickup_datetime'] = date('d M Y | H:i', strtotime($rlt['pickup_datetime']));
                    $rlt['booking_datetime'] = date('d M Y | H:i', strtotime($rlt['approved_date']));

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

                    if (mysqli_num_rows($sql2) > 0) {
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $rlt['employee_name'] = $rlt2['employee_name'];
                        $rlt['employee_contact'] = $rlt2['employee_contact'];
                        $rlt['employee_email'] = $rlt2['employee_email'];
                        $rlt['employee_cid'] = $rlt2['employee_cid'];
                    }

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $tour_type = $rlt['tour_type'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';


                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = '#F95705';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = '#DC040E';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = '#089845';
                    }

                    switch ($status_taxivaxi) {
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = '#F95705';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = '#022579';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = '#DC040E';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = '#089845';
                                break;
                            }
                    }

                    switch ($tour_type) {
                        case '0': {
                                $rlt['tour_type'] = 'Radio';
                                break;
                            }
                        case '1': {
                                $rlt['tour_type'] = 'Local';
                                break;
                            }
                        case '2': {
                                $rlt['tour_type'] = 'Outstation';
                                break;
                            }
                    }

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_tv'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    $result[] = $rlt;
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

    private function getAllSpocs() {
        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxiVaxiAgent($token_id);

        try {
            $query = "SELECT u.*, sg.subgroup_name, sg.budget `subgroup_budget`, sg.expense `subgroup_expense`, sg.allocated `subgroup_allocated`, sg.unallocated `subgroup_unallocated`, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, g.group_name
					 from users `u` left join subgroups `sg` on u.subgroup_id = sg.id left join `groups` `g` on sg.group_id = g.id left join admins `a` on u.admin_id = a.id WHERE 1";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['SPOC'] = $rlt['user_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['EMP ID'] = $rlt['user_cid'];
                    $rlt2['Email'] = $rlt['email'];
                    $rlt2['Contact'] = $rlt['user_contact'];
                    if ($rlt['status'] == '1')
                        $rlt2['Status'] = "Active";
                    else
                        $rlt2['Status'] = "Inactive";
                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Spocs' => $result);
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

    private function getAllCities() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);

        $query = "select * from cities order by name";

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

    private function uploadDutySlip() {
        $token_id = $this->_request['access_token'];
        $driver_id = $this->checkDriverAuth($token_id);
        $booking_id = $this->_request['booking_id'];

        // Request Parameters 
        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];

        try {
            $img_name = $this->save_image($img_string, $img_ext, 'duty_slips/drivers', $booking_id);
            $img_url = BASE_IMG_URL . "duty_slips/drivers/" . $img_name;
            $query = "UPDATE bookings set duty_slip = '$img_url' where reference_no = '$booking_id'";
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
    
    private function getAllPendingBudgetApprovalHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        // $auth_id = $this->checkTaxiVaxiAgent($token_id);

        try {
            
            $query = "SELECT r.id as payment_request_id, hb.id `booking_id`, hb.reference_no, hb.city, hb.portal_used, 
                hb.assigned_hotel, hb.assigned_room_type, 
                hb.room_occupancy, hb.arrival_datetime, hb.dep_datetime,hb.days `client_room_nights`, 
                r.requested_beneficiary_name `hotel_beneficiary_name`, r.requested_account_no `hotel_account_no`, r.requested_bank_name `hotel_bank_name`, r.requested_ifsc_code `hotel_ifsc_code`, 
                hi.total_ex_tax, hi.paid_by_taxivaxi, h.contact_name `hotel_contact_person_name`, h.contact_no `hotel_contact_no`, 
                r.request_taxivaxi_user_id, pta.username `payment_requested_by`, 
                pta.contact_no `payment_requested_by_contact`, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, 
                r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id, 
                r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at, 
                hi.vendor_room_nights, hi.vendor_amount_paid, 
                hi.is_vendor_gst_applicable, u.user_name `spoc_name`, u.user_contact `spoc_contact`, a.corporate_name, 
                ata.username `assigned_by`, 
                ata.contact_no `assigned_by_contact`
                FROM hotel_payment_requests `r`
                inner join hotel_bookings `hb` on hb.id = r.booking_id
                inner join admins `a` ON hb.admin_id = a.id 
                inner join users `u` ON hb.user_id = u.id
                left join hotel_invoice `hi` on hb.id=hi.booking_id
                left join hotels `h` on hb.hotel_id = h.id
                INNER JOIN taxivaxi_admins `pta` ON pta.id = r.request_taxivaxi_user_id
                INNER JOIN taxivaxi_admins `ata` ON ata.id = hb.last_assigned_by
                WHERE r.payment_status IN (1,2) and r.is_budget_approved != 3 
                AND hb.is_prepaid_booking = '0' 
                AND hb.is_payment_complete = '0' 
                AND hb.status_auth_taxivaxi = 3 
                order by hb.dep_datetime";
            
            //  $success = array('success' => "1", "error" => "", "response" => $query);
            //                 $this->response($this->json($success), 200);
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $is_prepaid_booking = $rlt['is_prepaid_booking'];
                    $booking_id = $rlt['booking_id'];
                    $payment_request_id = $rlt['payment_request_id'];

                    if ($is_prepaid_booking) 
                    {
                        $rlt['amount_paid'] = 'NA';
                    } 
                    else 
                    {
                        $sql2 = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid`, SUM(requested_amount) `total_amount_raised` FROM hotel_payment_requests WHERE booking_id='$booking_id'");
                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        if ($payment_details['amount_paid']) {
                            $rlt['amount_paid'] = $payment_details['amount_paid'];
                        } else {
                            $rlt['amount_paid'] = 0;
                        }

                        if ($payment_details['total_amount_raised']) {
                            $rlt['total_amount_raised'] = $payment_details['total_amount_raised'];
                        } else {
                            $rlt['total_amount_raised'] = 0;
                        }
                        
                        $vendor_price = $rlt['paid_by_taxivaxi'];
                        $vendor_room_nights = $rlt['vendor_room_nights'];
                        $client_room_nights = $rlt['client_room_nights'];
                        $client_price = $rlt['total_ex_tax'];
                        $is_vendor_gst_applicable = $rlt['is_vendor_gst_applicable'];
                        $vendor_per_night_price = $vendor_price / $vendor_room_nights;
                        
            
                        $vendor_per_night_price_ex_tax = $vendor_per_night_price;
                        $vendor_price_ex_tax = $vendor_price;
                        
                        $client_per_night_price_ex_tax = $client_price / $client_room_nights;
            
                        if($is_vendor_gst_applicable == '1')
                        {
                            if($rlt['arrival_datetime'] >= '2025-09-22'){
                            $vendor_per_night_price_ex_tax = $vendor_per_night_price/1.05;
                            $vendor_price_ex_tax = $vendor_price/1.05;
                            }else{
                            $vendor_per_night_price_ex_tax = $vendor_per_night_price/1.12;
                            $vendor_price_ex_tax = $vendor_price/1.12;
                            }
                            
                            if($vendor_per_night_price >= 8850)
                            {
                                $vendor_per_night_price_ex_tax = $vendor_per_night_price/1.18;
                                $vendor_price_ex_tax = $vendor_price/1.18;
                            }
                        }
            
                        $margin = (($client_price - $vendor_price_ex_tax)/$client_price)*100;
            
                        $rlt['client_price_ex_tax'] = number_format($client_price,2);
                        $rlt['client_per_night_price_ex_tax'] = number_format($client_per_night_price_ex_tax,2);
                        $rlt['vendor_price_ex_tax'] = number_format($vendor_price_ex_tax,2);
                        $rlt['vendor_per_night_price_ex_tax'] = number_format($vendor_per_night_price_ex_tax,2);
                        $rlt['margin_percentage'] = number_format($margin,2);
                        
                        
                        if (!$rlt['request_type']) {
                            $rlt['request_type'] = 'Not Urgent';
                        }

                        $sql2 = mysqli_query($this->db, "SELECT ta.username `requested_by`, ta.contact_no `requested_by_contact`, pr.requested_date_of_payment,pr.requested_account_no, pr.payment_status, pr.is_budget_approved FROM hotel_payment_requests `pr` inner join taxivaxi_admins `ta` on pr.request_taxivaxi_user_id = ta.id WHERE booking_id='$booking_id' AND pr.id != '$payment_request_id' order by pr.requested_at desc LIMIT 1");
                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $payment_status = $payment_details['payment_status'];
                        $is_budget_approved = $payment_details['is_budget_approved'];
                        $is_previous_payment_rejected = '0';

                        if ($payment_status == 1 or $payment_status == 2) 
                        {
                            $payment_status = 'Payments Raised | Pending Budget Approval';
                            if($is_budget_approved == '3')
                            {
                                $payment_status = 'Payment Rejected';
                                $is_previous_payment_rejected = '1';
                            }
                        } 
                        elseif ($payment_status == 3 or $payment_status == 4) {
                            $payment_status = 'Budget Approved | Pending Payment';
                        } elseif ($payment_status == 5) {
                            $payment_status = 'Completed';
                        } else {
                            $payment_status = 'Payment Not Raised';
                        }

                        $rlt['last_payment_status'] = $payment_status;
                        $rlt['is_previous_payment_rejected'] = $is_previous_payment_rejected;
                        $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];
                        $rlt['requested_by'] = $payment_details['requested_by'];
                        $rlt['requested_account_no'] = $payment_details['requested_account_no'];
                    }
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'response' => array('access_token' => $token_id, 'Bookings' => []));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    private function verifyMultipleHotelPaymentRequests()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);

        $request_ids = $this->_request['request_ids'];

        $status = 4;
        $action = 'Approved Payment';

        try {

            $idsss = explode(",", $request_ids);
            foreach ($idsss as $id) {
                $id = trim($id);
                
                $query = "SELECT id FROM hotel_payment_requests where id = '$id' AND payment_status NOT IN (4, 5)";
                
                $sql = mysqli_query($this->db, $query);



                if (mysqli_num_rows($sql) > 0) {
                    $query_paid2 = "UPDATE hotel_payment_requests SET payment_status = $status WHERE id=" . $id;
                    mysqli_query($this->db, $query_paid2);
    
                    mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','$action',NOW(),'','$auth_id')");
                }
                
            }

            $success = array(
                'success' => "1",
                'message' => "Multiple Invoice Verified Successully",
                'error' => '',
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectMultipleHotelPaymentRequests()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxiVaxiAgent($token_id);

        $request_ids = $this->_request['request_ids'];

        $action = 'Payment Rejected';

        $reject_reason = $this->_request['reject_reason'];

        try {

            $idsss = explode(",", $request_ids);
            foreach ($idsss as $id) {
                $id = trim($id);
                
                $query = "SELECT id FROM hotel_payment_requests where id = '$id' AND payment_status NOT IN (4, 5)";
                
                $sql = mysqli_query($this->db, $query);



                if (mysqli_num_rows($sql) > 0) {
                    $query_paid2 = "UPDATE hotel_payment_requests SET is_budget_approved = 3, payment_reject_reason = '$reject_reason' WHERE id=" . $id;
                    mysqli_query($this->db, $query_paid2);
    
                    mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,`action`,action_date,action_comment,user_id)VALUES('$id','$action',NOW(),'$reject_reason','$auth_id')");
                }
                
            }

            $success = array(
                'success' => "1",
                'message' => "Multiple Invoice Rejected Successully",
                'error' => '',
            );
            $this->response($this->json($success), 200);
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
            // curl_setopt($curl_arr[$i], CURLOPT_POST,1);
            curl_multi_add_handle($master, $curl_arr[$i]);
        }

        do {
            curl_multi_exec($master, $running);
        } while ($running > 0);
    }

    private function _addTaxi($operator_id, $taxi_reg_no, $taxi_model_id, $taxi_type_id) {
        $sql = mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id') ON DUPLICATE KEY UPDATE taxi_model_id='$taxi_model_id'");
        $taxi_id = mysqli_insert_id($this->db);
        if (!$taxi_id)
            return 0;
        else
            return $taxi_id;
    }

    private function _addDriver($operator_id, $driver_name, $driver_contact) {
        $sql = mysqli_query($this->db, "INSERT INTO operator_drivers (operator_id, driver_name, driver_contact) VALUES ('$operator_id','$driver_name','$driver_contact') ON DUPLICATE KEY UPDATE driver_name='$driver_name'");
        $driver_id = mysqli_insert_id($this->db);
        if (!$driver_id)
            return 0;
        else
            return $driver_id;
    }

    public function checkTaxiVaxiAgent($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id' LIMIT 1");
            if (mysqli_num_rows($sql) > 0) {
                $agent = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $agent_id = $agent['taxivaxi_admin_id'];
                return $agent_id;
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
        $output_path = BASE_IMG_PATH . $folder_name . "/" . $img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; //return image name to save in database
    }

    private function test_save_image() {
        $img_string = $this->_request['img_string'];
    }

    /*
     * 	Encode array into JSON
     */

    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
    
    
    private function taxivaxiforgot() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];

        $password = randomPassword();
        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $sql = mysqli_query($this->db, "SELECT * from taxivaxi_admins where email = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        $tsql = mysqli_query($this->db,"SELECT * from taxivaxi_admins where email = '$username'");
                        $tresult = mysqli_fetch_array($tsql, MYSQLI_ASSOC);
                        $tpassword = $tresult['password'];
                        mysqli_query($this->db, "UPDATE taxivaxi_admins set old_password = '$tpassword' where email = '$username'");
                        mysqli_query($this->db, "UPDATE taxivaxi_admins set password = '$enc_pwd' where email = '$username'");

                        $details['name'] = $result['username'];
                        $admin_name = $details['name'];
                        $details['password'] = $password;
                        $details['login_type'] = 'TaxiVaxi Agent';
                        $details['url'] = "https://".$_SERVER['SERVER_NAME']."/taxivaxi/login";

                        $mail_body = forgotPasswordMail($details);
                        sendEmail($result['email'], "Password Reset Successfully | $admin_name", $mail_body);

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
                        $response = array(
                            'success' => "0",
                            'error' => "$username is not registered in our system. Please contact your System Administrator."
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Email"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Email ID"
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
    
    private function viewBusBookingTaxivaxi() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        
        $user_type = $this->_request['user_type'];
        $booking_id = $this->_request['booking_id'];
        
        $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'bus');
        
        try {
            
            if($authorize){
                $sql = mysqli_query($this->db, "SELECT bb.*,a.bus_mgmt_fee,a.corporate_name,
					u.user_name, u.email `user_email`, u.user_contact,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
					sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,ta.username AS booked_by_name,cta.username AS cancelled_name_taxivaxi,a.is_bus_mgmt_fee_per_booking
					from bus_bookings `bb`
					INNER join admins `a` on bb.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					INNER join users `u` on bb.user_id = u.id
					INNER join `groups` `g` on bb.group_id = g.id
    				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
    				INNER join subgroups `sg` on bb.subgroup_id = sg.id
    				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
    				LEFT JOIN taxivaxi_admins `ta` ON bb.booked_by = ta.id
    				LEFT JOIN taxivaxi_admins `cta` ON bb.last_rejected_by = cta.id
    			    where  bb.id = '$booking_id'");
					
					

                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $sms_sender_id = $result['sms_sender_id'];
                    $is_whatsapp_sent = $result['is_whatsapp_sent'];
                    $is_sms_sent = $result['is_sms_sent'];
    
                    $result['booking_status'] = '';
                    if ($result['status_spoc'] == '1' && $result['status_employee'] == '1') {
                        if ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                            if ($result['status_auth_taxivaxi'] == '1'){
                                if($sms_sender_id == 'TXIVXI')
                                    $result['booking_status'] = 'Accepted By TaxiVaxi';
                                else if($sms_sender_id == 'COTRAV')
                                    $result['booking_status'] = 'Accepted By Vendor';
                            }
                            elseif($result['status_auth_taxivaxi'] == '2'){
                                if($sms_sender_id == 'TXIVXI')
                                    $result['booking_status'] = 'Rejected By TaxiVaxi';
                                else if($sms_sender_id == 'COTRAV')
                                    $result['booking_status'] = 'Rejected By Vendor';
                            }
                            elseif ($result['status_auth_taxivaxi'] == '3')
                                $result['booking_status'] = 'Assigned';
                            else
                                $result['booking_status'] = 'Approved';
                        } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2')
                            $result['booking_status'] = 'Rejected By Approver';
                        else
                            $result['booking_status'] = 'Pending for Approval';
                    } else {
                        if($result['status_spoc'] == '2'){
                            $result['booking_status'] = 'Cancelled By SPOC';
                        }elseif($result['status_employee'] == '2'){
                            $result['booking_status'] = 'Cancelled By Employee';
                        }
                        
                    }
                    
                    // if ($result['status_spoc'] == '1'){
                    //     if ($result['status_auth1'] == '0' || $result['status_auth2'] == '0' || $result['status_auth_taxivaxi'] == '0') {
                    //         $result['booking_status'] = 'Pending for Approval';
                    //     }else if($result['status_auth1'] == '1' || $result['status_auth2'] == '1' || $result['status_auth_taxivaxi'] == '0'){
                    //         $result['booking_status'] = 'Approved';
                    //     }else if($result['status_auth1'] == '1' || $result['status_auth2'] == '1' || $result['status_auth_taxivaxi'] == '1'){
                    //         if($sms_sender_id == 'TXIVXI')
                    //             $result['booking_status'] = 'Accepted By TaxiVaxi';
                    //         else if($sms_sender_id == 'COTRAV')
                    //             $result['booking_status'] = 'Accepted By Cotrav';
                    //     }else if($result['status_auth1'] == '1' || $result['status_auth2'] == '1' || $result['status_auth_taxivaxi'] == '2'){
                    //         if($sms_sender_id == 'TXIVXI')
                    //             $result['booking_status'] = 'Rejected By TaxiVaxi';
                    //         else if($sms_sender_id == 'COTRAV')
                    //             $result['booking_status'] = 'Rejected By Cotrav';
                    //     }else if($result['status_auth1'] == '1' || $result['status_auth2'] == '1' || $result['status_auth_taxivaxi'] == '3'){
                    //         $result['booking_status'] = 'Assigned';
                    //     }
                    // }else{
                    //     $result['booking_status'] = 'Cancelled By SPOC';
                    // }
                    
                    
                      $result['taxivaxi_comment'] = $result['taxivaxi_comment'];
                      $result['is_cancelled'] = $result['is_cancelled'];
                      
                    $sqlfeedback = mysqli_query($this->db, "SELECT *
    					from feedback_types
    					where service_id = 0");
    				
    				$resultfeedback = array();
    				while ($rltfeedabck = mysqli_fetch_array($sqlfeedback, MYSQLI_ASSOC)) {
                        array_push($resultfeedback, $rltfeedabck);
                    }
    				$result['Feedback_type'] = $resultfeedback;
    				
    				$sqlfeedbackd = mysqli_query($this->db, "SELECT tsf.*,ft.type as issue_types,fd.feedback_detail,
                		CASE
                            WHEN tsf.user_type = 'employee' THEN p.people_name
                                ELSE u.user_name
                            END AS user_name,
                            (SELECT AVG(rating) FROM bus_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                        from bus_services_feedback `tsf`
    					left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users u on u.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people p on p.id = tsf.user_id AND tsf.user_type = 'employee'
                        where booking_id = '$booking_id'");
    
    				
    				$resultfeedbackd = array();
    
    				while ($rltfeedabckd = mysqli_fetch_array($sqlfeedbackd, MYSQLI_ASSOC)) {
    
                        array_push($resultfeedbackd, $rltfeedabckd);
    
                    }
    
    				$result['Feedback_details'] = $resultfeedbackd;
    				
    				$invoice_id = $result['invoice_id'];
                    $passengers = array();
                    $query_p = "select p.id,pb.id as people_booking_id, pb.seat_no,p.people_name,p.people_contact,p.people_email,p.people_cid,p.age,p.gender,p.id_proof_type,p.id_proof_no,
                    p.has_dummy_email,d.name AS designation_name,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`
                    from people `p` 
                    inner join people_bus_bookings `pb` on pb.people_id = p.id 
                    LEFT JOIN designations d ON d.id = p.designation
                    LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id
                    where pb.booking_id = '$booking_id'";
    
                    $sql_p = mysqli_query($this->db, $query_p);
    
                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $bus = $rlt_p['bus_class'];
                        
        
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
                            
                            $rlt_p['bus_eligibilty'] = implode(', ', $bus_names);
                            $passengers[] = $rlt_p;
                        }
                    }
                    //$rlt['Passengers'] = $passengers;
                    $result['People'] = $passengers;
    
                    $sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name`, bbal.accept_time from 
    						bus_booking_accept_log `bbal`
    						left join taxivaxi_admins `ta` on bbal.taxivaxi_user_id = ta.id
    						WHERE bbal.booking_id = '$booking_id' ORDER BY bbal.accept_time desc LIMIT 1");
    
                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $result['accepted_by_name'] = $rlta['accepted_by_name'];
                        $result['accept_time'] = date('d M Y H:i', strtotime($rlta['accept_time']));
                    } else {
                        $result['accepted_by_name'] = 'NA';
                        $result['accept_time'] = 'NA';
                    }
    
                    $sqla = mysqli_query($this->db, "SELECT ta.username `assigned_by_name`, bbal.assign_date from 
    						bus_assign_log `bbal`
    						left join taxivaxi_admins `ta` on bbal.taxivaxi_user_id = ta.id
    						WHERE bbal.booking_id = '$booking_id' ORDER BY bbal.assign_date desc LIMIT 1");
    
                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $result['assigned_by_name'] = $rlta['assigned_by_name'];
                        $result['assign_time'] = date('d M Y H:i', strtotime($rlta['assign_date']));
                    } else {
                        $result['assigned_by_name'] = 'NA';
                        $result['assign_time'] = 'NA';
                    }
    
                    $result2 = array();
                    if ($invoice_id) {
                        $sql2 = mysqli_query($this->db, "SELECT i.*, bills.bill_reference_no, bills.created_at `bill_created`
    							from bus_invoice `i`
    							left join bills on i.bill_id = bills.id
    							where i.id = '$invoice_id'");
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) 
                        {
                            $is_invoice_cancelled = $rlt2['is_cancelled'];
                            if($is_invoice_cancelled == '1')
                            {
                                $result['booking_status'] = 'Invoice Cancelled';
                            }
                            $invoice_status = $rlt2['status'];
                            switch ($invoice_status) {
                                case '1':
                                    $rlt2['invoice_status_str'] = 'Pending SPOC Approval';
                                    break;
                                case '2':
                                    $rlt2['invoice_status_str'] = 'Pending Admin Approval';
                                    break;
                                case '3':
                                    $rlt2['invoice_status_str'] = 'Comment By Client';
                                    break;
                                case '4':
                                    $rlt2['invoice_status_str'] = 'Billed';
                                    break;
                                case '5':
                                    $rlt2['invoice_status_str'] = 'Paid';
                                    break;
                                case '6':
                                    $rlt2['invoice_status_str'] = 'Cleared for Billing';
                                    break;
                                case '7':
                                    $rlt2['invoice_status_str'] = 'Invoice Rejected By Client';
                                    $rlt2['status'] = '3';
                                    break;
                                case '8':
                                    $rlt2['invoice_status_str'] = 'Not to be Billed';
                                    break;
                                case '9':
                                    $rlt2['invoice_status_str'] = 'Pending for Billing Approval';
                                    break;
                                case '10':
                                    $rlt2['invoice_status_str'] = 'Proforma Invoice Generated';
                                    break;
                            }
                            array_push($result2, $rlt2);
                        }
                    }
                    $result['InvoiceDetail'] = $result2;
    
                    $result = array('access_token' => $token_id, 'BookingDetail' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                    $this->response($this->json($response), 200);
                }
            }else{
                $response = array('success' => "0", 'error' => 'You are not authorized to view or manage this booking.', 'id' => $booking_id);
                $this->response($this->json($response), 200);
            }
            
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

private function getauthorize($type,$token,$booking_id,$service){
        if($type == 'spoc'){
            $id = $this->checkEmployee($token);
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bus_bookings `bb`
				where  bb.id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from flight_bookings `bb`
				where  bb.id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from hotel_bookings `bb`
				where  bb.id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from train_bookings `bb`
				where  bb.id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from user_bookings `bb`
				where  bb.booking_id = '$booking_id' and bb.user_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
            
            
        }else if($type == 'approver1'){
            $id = $this->checkAuthone($token);
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bus_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from flight_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from hotel_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from train_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from user_bookings `bb`
				left join subgroups `s` on s.id = bb.subgroup_id
				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.booking_id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
            
            
        }else if($type == 'approver2'){
            $id = $this->checkAuthtwo($token);
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bus_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from flight_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from hotel_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from train_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where  bb.id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from user_bookings `bb`
				left join `groups` `s` on s.id = bb.group_id
				left join group_authenticater `sa` on sa.id = s.authenticater_id
				where bb.booking_id = '$booking_id' and sa.id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
        }else if($type == 'admin'){
            $admin = $this->checkAdmin($token);
            $id = $admin['admin_id'];
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bus_bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from flight_bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from hotel_bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from train_bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT bb.*
				from bookings `bb`
				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
            
        }else if($type == 'employee'){
            $id = $this->checkPeople($token);
            
            if($service == 'bus'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_bus_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'flight'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_flight_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'hotel'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_hotel_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'train'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_train_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }else if($service == 'taxi'){
                $sql = mysqli_query($this->db, "SELECT p.*
				from people_bookings `p`
				where p.booking_id = '$booking_id' and p.people_id ='$id' ");
					
    			if (mysqli_num_rows($sql) > 0) {
                    return true;
                }else{
                    return false;
                }
            }
        }else{
            return true;
        }
    }

    
    
    private function viewTrainBookingTaxivaxi() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        
        $user_type = $this->_request['user_type'];
        $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'train');


        try {
        if($authorize){
                $sql = mysqli_query($this->db, "SELECT tb.*,
					u.user_name, u.email `user_email`, u.user_contact,a.corporate_name, a.train_mgmt_fee, a.train_mgmt_fee_tatkal,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
					sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,ta.username AS booked_by_name,cta.username AS cancelled_name_taxivaxi,a.is_train_mgmt_fee_per_booking
					from train_bookings `tb`
					INNER join admins `a` on tb.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					INNER join users `u` on tb.user_id = u.id
					INNER join `groups` `g` on tb.group_id = g.id
    				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
    				INNER join subgroups `sg` on tb.subgroup_id = sg.id
    				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
    				LEFT JOIN taxivaxi_admins `ta` ON tb.booked_by = ta.id
    				LEFT JOIN taxivaxi_admins `cta` ON tb.last_rejected_by = cta.id
    				where  tb.id = '$booking_id'");


            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $sms_sender_id = $result['sms_sender_id'];
                $is_whatsapp_sent = $result['is_whatsapp_sent'];
                $is_sms_sent = $result['is_sms_sent'];
                
                $result['booking_status'] = '';
                if ($result['status_spoc'] == '1' && $result['status_employee'] == '1') {
                    if ($result['status_auth1'] == '2' || $result['status_auth2'] == '2')
                        $result['booking_status'] = 'Rejected By Approver';
                    else if ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                        if ($result['status_auth_taxivaxi'] == '1'){
                            if ($sms_sender_id == 'TXIVXI') {
                                $result['booking_status'] = 'Accepted By TaxiVaxi';
                            } else if ($sms_sender_id == 'COTRAV') {
                                $result['booking_status'] = 'Accepted By Vendor';
                            }
                        }
                        elseif ($result['status_auth_taxivaxi'] == '2'){
                            if ($sms_sender_id == 'TXIVXI') {
                                $result['booking_status'] = 'Rejected By TaxiVaxi';
                            } else if ($sms_sender_id == 'COTRAV') {
                                $result['booking_status'] = 'Rejected By Vendor';
                            }
                        }
                        elseif ($result['status_auth_taxivaxi'] == '3')
                            $result['booking_status'] = 'Assigned';
                        else
                            $result['booking_status'] = 'Approved';
                    }
                    else
                        $result['booking_status'] = 'Pending for Approval';
                } else {
                    if($result['status_spoc'] == '2'){
                        $result['booking_status'] = 'Cancelled By SPOC';
                    }else if($result['status_employee'] == '2'){
                        $result['booking_status'] = 'Cancelled By Employee';
                    }
                    
                }

                $time_range = $result['time_range'];
                $trs = explode('::', $time_range);
                $result['requested_to_time'] = $trs[0];
                $result['requested_from_time'] = $trs[1];
                
                $sqlfeedback = mysqli_query($this->db, "SELECT *
					from feedback_types
					where service_id = 0");
				
				$resultfeedback = array();
				while ($rltfeedabck = mysqli_fetch_array($sqlfeedback, MYSQLI_ASSOC)) {
                    array_push($resultfeedback, $rltfeedabck);
                }
				$result['Feedback_type'] = $resultfeedback;
				
				$sqlfeedbackd = mysqli_query($this->db, "SELECT tsf.*,ft.type as issue_types,fd.feedback_detail,
            		CASE
                        WHEN tsf.user_type = 'employee' THEN p.people_name
                            ELSE u.user_name
                        END AS user_name,
                        (SELECT AVG(rating) FROM train_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                    from train_services_feedback `tsf`
					left join feedback_types `ft` on ft.id = tsf.issue_type
                    left join feedback_details `fd` on fd.id = tsf.issue_detail
                    left join users u on u.id = tsf.user_id AND tsf.user_type != 'employee'
                    left join people p on p.id = tsf.user_id AND tsf.user_type = 'employee'
                    where booking_id = '$booking_id'");

				
				$resultfeedbackd = array();

				while ($rltfeedabckd = mysqli_fetch_array($sqlfeedbackd, MYSQLI_ASSOC)) {

                    array_push($resultfeedbackd, $rltfeedabckd);

                }

				$result['Feedback_details'] = $resultfeedbackd;
				

                $invoice_id = $result['invoice_id'];
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT p.*,ptb.id as people_booking_id,ptb.seat_no,ptb.coach_no,d.name as desigantion,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`
							from people `p`
							left join people_train_bookings `ptb` on ptb.people_id = p.id
							LEFT JOIN designations d ON d.id = p.designation
							LEFT JOIN assessment_center `ac` ON ptb.assessment_center_id = ac.id
							where ptb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $train = $rlt2['train_quota'];
        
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
                        
                        $rlt2['train_eligibility'] = implode(', ', $train_names);
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

                if ($result['status_auth_taxivaxi'] == '0') {
                    $result['accepted_by_name'] = 'NA';
                    $result['accept_time'] = 'NA';
                } else {
                    $sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name`, bbal.accept_time from 
						train_booking_accept_log `bbal`
						left join taxivaxi_admins `ta` on bbal.taxivaxi_user_id = ta.id
						WHERE bbal.booking_id = '$booking_id' ORDER BY bbal.accept_time desc LIMIT 1");

                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $result['accepted_by_name'] = $rlta['accepted_by_name'];
                        $result['accept_time'] = date('d M Y H:i', strtotime($rlta['accept_time']));
                    } else {
                        $result['accepted_by_name'] = 'NA';
                        $result['accept_time'] = 'NA';
                    }
                }

                $sqla = mysqli_query($this->db, "SELECT ta.username `assigned_by_name`, bbal.assign_date from 
						train_assign_log `bbal`
						left join taxivaxi_admins `ta` on bbal.taxivaxi_user_id = ta.id
						WHERE bbal.booking_id = '$booking_id' ORDER BY bbal.assign_date desc LIMIT 1");

                if (mysqli_num_rows($sqla) > 0) {
                    $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                    $result['assigned_by_name'] = $rlta['assigned_by_name'];
                    $result['assign_time'] = date('d M Y H:i', strtotime($rlta['assign_date']));
                } else {
                    $result['assigned_by_name'] = 'NA';
                    $result['assign_time'] = 'NA';
                }

                $result2 = array();
                if ($invoice_id) {
                    $sql2 = mysqli_query($this->db, "SELECT i.*, bills.bill_reference_no, bills.created_at `bill_created`
							from train_invoice `i`
							left join bills on i.bill_id = bills.id
							where i.id = '$invoice_id' LIMIT 1");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $invoice_status = $rlt2['status'];
                        switch ($invoice_status) {
                            case '1':
                                $rlt2['invoice_status_str'] = 'Pending SPOC Approval';
                                break;
                            case '2':
                                $rlt2['invoice_status_str'] = 'Pending Admin Approval';
                                break;
                            case '3':
                                $rlt2['invoice_status_str'] = 'Comment By Client';
                                break;
                            case '4':
                                $rlt2['invoice_status_str'] = 'Billed';
                                break;
                            case '5':
                                $rlt2['invoice_status_str'] = 'Paid';
                                break;
                            case '6':
                                $rlt2['invoice_status_str'] = 'Cleared for Billing';
                                break;
                            case '7':
                                $rlt2['invoice_status_str'] = 'Invoice Rejected By Client';
                                $rlt2['status'] = '3';
                                break;
                            case '8':
                                $rlt2['invoice_status_str'] = 'Not to be Billed';
                                break;
                            case '9':
                                $result['invoice_status_str'] = 'Pending for Billing Approval';
                                break;
                            case '10':
                                $result['invoice_status_str'] = 'Proforma Invoice Generated';
                                break;
                        }
                        array_push($result2, $rlt2);
                    }
                    $result['InvoiceDetail'] = $result2;
                }
                $result = array('access_token' => $token_id, 'BookingDetail' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        }else{
                $response = array('success' => "0", 'error' => 'You are not authorized to view or manage this booking.', 'id' => $booking_id);
                $this->response($this->json($response), 200);
        }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function viewFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $user_type = $this->_request['user_type'];
        $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'flight');
        try {
        if($authorize){
            $sql = mysqli_query($this->db, "SELECT b.*,a.corporate_name,fc.date_change_charges, fc.seat_charges, fc.meal_charges, fc.extra_baggage_charges, fc.fast_forward_charges, fc.vip_service_charges,
            fcp.date_change_charges AS cancel_date_change_charges, fcp.seat_charges AS cancel_seat_charges, fcp.meal_charges AS cancel_meal_charges, fcp.extra_baggage_charges AS cancel_extra_baggage_charges, fcp.fast_forward_charges AS cancel_fast_forward_charges, fcp.vip_service_charges AS cancel_vip_service_charges, ta.username AS created_by,
            u.user_name, u.email AS user_email, u.user_contact, sga.name `Approver1_Name`, ga.name `Approver2_Name`,
            i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge,i.old_vendor_ticket, i.sub_total, i.ticket, i.voucher, i.vendor_ticket, i.paid_by_taxivaxi, i.total_ex_tax_fees, i.tax_and_fees, i.gst_k3, i.is_cancelled, i.cancellation_charge,i.cancellation_paid_by_taxivaxi,
            i.created AS invoice_created, i.is_billed, bills.bill_reference_no, bills.created_at AS bill_created, i.comment_client, i.comment_taxivaxi, i.status AS invoice_status, al.cabin_baggage_policy,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
			sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,i.discount,tad.username AS booked_by_name,cta.username AS cancelled_name_taxivaxi
            FROM flight_bookings `b`
            INNER JOIN users `u` ON b.user_id = u.id
            INNER JOIN admins `a` ON b.admin_id = a.id
            LEFT JOIN subgroups `sg` ON b.subgroup_id = sg.id
            LEFT JOIN subgroup_authenticater `sga` ON sga.id = sg.authenticater_id
            LEFT JOIN `groups` `g` ON b.group_id = g.id
            LEFT JOIN group_authenticater `ga` ON ga.id = g.authenticater_id
            LEFT JOIN flight_invoice `i` ON b.invoice_id = i.id
            LEFT JOIN airlines `al` ON b.flight_name = al.airline_short_name
            LEFT JOIN bills ON i.bill_id = bills.id
            LEFT JOIN flight_charges_paid_by_taxivaxi `fc` ON fc.booking_id = b.id
            LEFT JOIN flight_cancellation_paid_by_taxivaxi `fcp` ON fcp.booking_id = b.id
            LEFT JOIN taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
            LEFT JOIN taxivaxi_admins `tad` ON b.booked_by = tad.id
            LEFT JOIN taxivaxi_admins `cta` ON b.last_rejected_by = cta.id
            WHERE b.id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
                $no_of_seats = $result['no_of_seats'];
                $result['invoice_status_str'] = '';
                $invoice_status = $result['invoice_status'];
                switch ($invoice_status) {
                    case '1':
                        $result['invoice_status_str'] = 'Pending SPOC Approval';
                        break;
                    case '2':
                        $result['invoice_status_str'] = 'Pending Admin Approval';
                        break;
                    case '3':
                        $result['invoice_status_str'] = 'Comment By Client';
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
                        $result['invoice_status_str'] = 'Invoice Rejected By Client';
                        break;
                    case '8':
                        $result['invoice_status_str'] = 'Not to be Billed';
                        break;
                    case '9':
                        $result['invoice_status_str'] = 'Pending for Billing Approval';
                        break;
                    case '10':
                        $result['invoice_status_str'] = 'Proforma Invoice Generated';
                        break;
                }
                 $email_preview = $result['email_preview'];
                 $result['email_preview_array'] = !empty($email_preview) ? explode(',', $email_preview) : [];
                $result2 = array();
                $sqlfeedback = mysqli_query($this->db, "SELECT *
					from feedback_types
					where service_id = 0");
				$resultfeedback = array();
				while ($rltfeedabck = mysqli_fetch_array($sqlfeedback, MYSQLI_ASSOC)) {
                    array_push($resultfeedback, $rltfeedabck);
                }
				$result['Feedback_type'] = $resultfeedback;
				$sqlfeedbackd = mysqli_query($this->db, "SELECT tsf.*,ft.type as issue_types,fd.feedback_detail,
            		CASE
                        WHEN tsf.user_type = 'employee' THEN p.people_name
                            ELSE u.user_name
                        END AS user_name,
                        (SELECT AVG(rating) FROM flight_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                    from flight_services_feedback `tsf`
					left join feedback_types `ft` on ft.id = tsf.issue_type
                    left join feedback_details `fd` on fd.id = tsf.issue_detail
                    left join users u on u.id = tsf.user_id AND tsf.user_type != 'employee'
                    left join people p on p.id = tsf.user_id AND tsf.user_type = 'employee'
                    where booking_id = '$booking_id'");
				$resultfeedbackd = array();
				while ($rltfeedabckd = mysqli_fetch_array($sqlfeedbackd, MYSQLI_ASSOC)) {
                    array_push($resultfeedbackd, $rltfeedabckd);
                }
				$result['Feedback_details'] = $resultfeedbackd;
				$total_budget =0;
                $sql2 = mysqli_query($this->db, "SELECT
							p.*,pb.id as employee_booking_id, fbp.max_budget AS budget,fbp.cabin_class_allowed as flight_cabin_class_allowed,d.name as desigantion,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`
							from people `p`
							LEFT JOIN people_flight_bookings pb ON pb.people_id = p.id
                            LEFT JOIN designations d ON d.id = p.designation
                            LEFT JOIN flight_budget_policies fbp ON fbp.band_id = d.band_id
                            LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id
							where pb.booking_id = '$booking_id' group by p.id");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $total_budget += $rlt2['budget'];
                    $flight = $rlt2['flight_cabin_class_allowed'];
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
                        $rlt2['flight_eligibility'] = implode(', ', $flight_names);
                    array_push($result2, $rlt2);
                }
                $result['total_budget'] = $total_budget;
                $result['save_upto'] = $total_budget - $result['sub_total'] ;
                $result['People'] = $result2;
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id' and is_return = 0");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $sql1 = mysqli_query($this->db, "SELECT fpd.*,p.people_name from flight_passenger_details `fpd` INNER JOIN people `p` ON fpd.people_id=p.id where fpd.flight_booking_flight_id = {$rlt2['id']} order by id ASC");
                    while ($rlt3 = mysqli_fetch_array($sql1)) {
                        if(!empty($rlt3['boarding_pass'])){
                            $rlt3['boarding_pass'] = BOARDING_PASS_BASE_PATH.$rlt3['boarding_pass'];
                        } 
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
                    $sql1 = mysqli_query($this->db, "SELECT fpd.*,p.people_name from flight_passenger_details `fpd` INNER JOIN people `p` ON fpd.people_id=p.id where fpd.flight_booking_flight_id = {$rlt2['id']} and fpd.is_return = 1 order by id ASC");
                     while ($rlt3 = mysqli_fetch_array($sql1)) {
                        if(!empty($rlt3['boarding_pass'])){
                            $rlt3['boarding_pass'] = BOARDING_PASS_BASE_PATH.$rlt3['boarding_pass'];
                        } 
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
                //Add Approved By Name
                $result['approved_by_name'] = "NA";
                if($result['approved_by'] == 'Approver 1')
                    $result['approved_by_name'] = $result['Approver1_Name'];
                elseif($result['approved_by'] == 'Approver 2')
                    $result['approved_by_name'] = $result['Approver2_Name'];
                $result1 = array('access_token' => $token_id, 'BookingDetail' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result1);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        }else{
            $response = array('success' => "0", 'error' => 'You are not authorized to view or manage this booking.', 'id' => $booking_id);
            $this->response($this->json($response), 200);
        }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


   
    


}

// Initiiate Library
$api = new AGENTS;
$api->processApi();
?>