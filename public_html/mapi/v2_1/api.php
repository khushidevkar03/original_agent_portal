<?php

error_reporting(E_ERROR | E_PARSE);
include "common.php";
include "mail_templates.php";
require_once("db.php");
include "FCM.php";
require_once("Rest.inc.php");
require_once('phpMailer/class.phpmailer.php');

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/");
define("BASE_URL", "https://corporate.taxivaxi.com/");

define("TAXIVAXI_NUMBER", "7678670063, 9990045953"); //Vinod Singh and Ankit
define("TAXIVAXI_RADIO_NUMBER", "9654649395, 8788490327"); //Nitin, Jana 
define("TAXIVAXI_LOC_OT_NUMBER", "8882888775, 9560073077"); //Vinod Singh and Ankit
define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 9649874123");  //Jana and Rekha

define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
define("TAXIVAXI_TAXI_EMAILS", "vinod.singh@taxivaxi.com, ankitg@taxivaxi.com");
define("TAXIVAXI_BUS_TRAIN_EMAILS", "jana.shinde@taxivaxi.in, rekha.tayal@taxivaxi.com");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");

define('BASE_IMG_PATH', "/home3/taxivaxi/public_html/corporate/public_html/images/");
define('BASE_IMG_URL', "https://corporate.taxivaxi.com/images/");

class API extends REST {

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

    private function authlogin() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];
        $password = $this->_request['password'];
        $auth_type = $this->_request['auth_type'];
        $device_id = $this->_request['device_id'];
        $fcm_regid = $this->_request['fcm_regid'];

        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username) and !empty($password)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
                    if ($auth_type == '1' || $auth_type == 'Approver 1')
                        $sql = mysqli_query($this->db, "SELECT sa.*, sg.budget, sg.is_frro from subgroup_authenticater `sa` left join subgroups `sg` on sa.subgroup_id = sg.id where sa.email = '$username' AND sa.password = '$enc_pwd' LIMIT 1");
                    elseif ($auth_type == '2' || $auth_type == 'Approver 2')
                        $sql = mysqli_query($this->db, "SELECT ga.*, g.budget, g.is_frro from group_authenticater `ga` left join `groups` `g` on ga.group_id = g.id where ga.email = '$username' AND ga.password = '$enc_pwd' LIMIT 1");
                    else {
                        $response = array('success' => "0", 'error' => "Invalid Auth Type");
                        $this->response($this->json($response), 200);
                    }

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];

                        // If success everythig is good send header as "OK" and user details
                        if ($auth_type == '1' || $auth_type == 'Approver 1') {
                            mysqli_query($this->db, "INSERT into subgroup_authenticater_acess_tokens (subgroup_authenticater_id, access_token) VALUES ('$user_id', '$token')");
                        } elseif ($auth_type == '2' || $auth_type == 'Approver 2') {
                            mysqli_query($this->db, "INSERT into group_authenticater_access_tokens (group_authenticater_id, access_token) VALUES ('$user_id', '$token')");
                        }


                        $result = array('access_token' => $token, 'user' => $result);
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    } else {
                        $response = array('success' => "0", 'error' => "Invalid Username or Password");
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array('success' => "0", "error" => "Invalid Username");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", "error" => "Please Enter Username and Password");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }

        // If invalid inputs "Bad Request" status message and reason
        $response = array('success' => "0", "error" => "Please Enter Username and Password");
        $this->response($this->json($response), 200);
    }

    private function authlogout() {
        $token_id = $this->_request['access_token'];
        $auth_type = $this->_request['auth_type'];

        $user_id = $this->checkAuth($token_id, $auth_type);

        try {
            $sql;
            if ($auth_type == '1' || $auth_type == 'Approver 1') {
                mysqli_query($this->db, "DELETE from subgroup_authenticater_acess_tokens  where access_token = '$token_id'");
                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$user_id' LIMIT 1");
            } elseif ($auth_type == '2' || $auth_type == 'Approver 2') {
                mysqli_query($this->db, "DELETE from group_authenticater_access_tokens where access_token = '$token_id'");
                $sql = mysqli_query($this->db, "select * from group_authenticater where id = '$user_id' LIMIT 1");
            } else {
                $response = array('success' => "0", "error" => "Invalid Auth Type");
                $this->response($this->json($response), 200);
            }

            if (mysqli_num_rows($sql) > 0) {
                $response = array('success' => "1", 'error' => "", "response" => "Logout Successful");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function authChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_type = $this->_request['auth_type'];
        $auth_id = $this->checkAuth($token_id, $auth_type);

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql;
            if ($auth_type == '1' || $auth_type == 'Approver 1')
                $sql = mysqli_query($this->db, "select id from subgroup_authenticater where id = $auth_id and password = md5('$current_password')");
            elseif ($auth_type == '2' || $auth_type == 'Approver 2')
                $sql = mysqli_query($this->db, "select id from group_authenticater where id = $auth_id and password = md5('$current_password')");
            else {
                $response = array('success' => "0", "error" => "Invalid Auth Type");
                $this->response($this->json($response), 200);
            }

            //If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array('success' => "0", 'error' => 'New Password and Re-Password Does Not Match!!');
                    $this->response($this->json($response), 200);
                }
                try {
                    $query;
                    if ($auth_type == '1' || $auth_type == 'Approver 1')
                        $query = "UPDATE subgroup_authenticater set password = md5('$new_password') WHERE id = $auth_id";
                    elseif ($auth_type == '2' || $auth_type == 'Approver 2')
                        $query = "UPDATE group_authenticater set password = md5('$new_password') WHERE id = $auth_id";
                    mysqli_query($this->db, $query);
                    $result = array('user_id' => $auth_id, 'message' => 'Password Changed Successfully');
                    $result = array('access_token' => $token_id, 'user' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array('success' => "0", 'error' => $e->getMessage());
                    $this->response($this->json($response), 200);
                }
            } else {  //else insert new value
                $response = array('success' => "0", 'error' => 'Please enter correct old password');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function spocChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $user_id = $this->checkSpoc($token_id);

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql = mysqli_query($this->db, "select id from users where id = $user_id and password = md5('$current_password')");

            // If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array(
                        'success' => "0",
                        'error' => 'New Password and Re-Password Doed Not Match!!'
                    );
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE users set password = md5('$new_password') WHERE id = $user_id";
                    mysqli_query($this->db, $query);
                    $result = array(
                        'user_id' => $user_id,
                        'message' => 'Password Changed Successfully'
                    );
                    $result = array(
                        'access_token' => $token_id,
                        'user' => $result
                    );
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array(
                        'success' => "0",
                        'error' => $e->getMessage()
                    );
                    $this->response($this->json($response), 200);
                }
            } else { // else insert new value
                $response = array(
                    'success' => "0",
                    'error' => 'Please enter correct old password'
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

    private function viewAuthProfile() {
        $token_id = $this->_request['access_token'];
        $auth_type = $this->_request['auth_type'];
        $auth_id = $this->checkAuth($token_id, $auth_type);

        try {
            $sql;
            if ($auth_type == '1' || $auth_type == 'Approver 1') {
                $sql = mysqli_query($this->db, "SELECT
					sga.*,
					a.corporate_name,
					g.group_name,
					sg.subgroup_name
					from subgroup_authenticater `sga`
					left join subgroups `sg` on sga.subgroup_id = sg.id
					left join `groups` `g` on sg.group_id = g.id
					left join admins `a` on sg.admin_id = a.id
					where sga.id = '$auth_id'");
            } elseif ($auth_type == '2' || $auth_type == 'Approver 2') {
                $sql = mysqli_query($this->db, "SELECT
					ga.*,
					a.corporate_name,
					g.group_name
					from group_authenticater `ga`
					left join `groups` `g` on ga.group_id = g.id
					left join admins `a` on g.admin_id = a.id
					where ga.id = '$auth_id'");
            } else {
                $response = array('success' => "0", "error" => "Invalid Auth Type");
                $this->response($this->json($response), 200);
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            }
            $result = array('access_token' => $token_id, 'user' => $result);
            $response = array('success' => "1", 'error' => "", "response" => $result);
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Get All Approvers Bookings with Details
    private function getAllApproverBookings() {
        $token_id = $this->_request['access_token'];
        $auth_type = $this->_request['auth_type'];
        $auth_id = $this->checkAuth($token_id, $auth_type);

        $status = $this->_request['status']; //new, approved, rejected

        switch ($status) {
            case 'new': {
                    if ($auth_type == "1" || $auth_type == 'Approver 1') {
                        $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bookings `b`
					left join user_bookings `ub` on b.id = ub.booking_id
					left join users `u` on ub.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.pickup_datetime asc";

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.date_of_journey asc";
                    } else {
                        $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bookings `b`
					left join user_bookings `ub` on b.id = ub.booking_id
					left join users `u` on ub.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.pickup_datetime asc";

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.date_of_journey asc";
                    }


                    break;
                }
            case 'approved': {
                    if ($auth_type == "1" || $auth_type == 'Approver 1') {
                        $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bookings `b`
					left join user_bookings `ub` on b.id = ub.booking_id
					left join users `u` on ub.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.pickup_datetime desc";

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.date_of_journey desc";
                    } else {
                        $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bookings `b`
					left join user_bookings `ub` on b.id = ub.booking_id
					left join users `u` on ub.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.pickup_datetime desc";

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.date_of_journey desc";
                    }
                    break;
                }
            case 'rejected': {
                    if ($auth_type == "1" || $auth_type == 'Approver 1') {
                        $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bookings `b`
					left join user_bookings `ub` on b.id = ub.booking_id
					left join users `u` on ub.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.pickup_datetime desc";

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.date_of_journey desc";
                    } else {
                        $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bookings `b`
					left join user_bookings `ub` on b.id = ub.booking_id
					left join users `u` on ub.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.pickup_datetime desc";

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.date_of_journey desc";
                    }


                    break;
                }
            default: {
                    $response = array('success' => "0", 'error' => 'Invalid Status Parameter');
                    $this->response($this->json($response), 200);
                }
        }
        try {
            //echo $query; die;
            $sql = mysqli_query($this->db, $query);
            $result = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['booking_id'] = $rlt['id'];
                    $rlt2['reference_no'] = $rlt['reference_no'];
                    switch ($rlt['tour_type']) {
                        case '0': {
                                $rlt2['tour_type'] = 'Radio';
                                $taxi_model_name = $rlt['taxi_model_name'];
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
                                break;
                            }
                        default: {
                                $rlt2['tour_type'] = 'Bus';
                            }
                    }
                    $rlt2['pickup_location'] = $rlt['pickup_location'];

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

                    elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2')
                        $rlt2['status'] = "Rejected";

                    if ($rlt2['status'] == "Rejected")
                        $rlt2['cancel_reason'] = $rlt['cancel_reason'];
                    else
                        $rlt2['booking_reason'] = $rlt['reason_booking'];

                    $rlt2['assessment_code'] = $rlt['ass_code'];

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

                    if ($rlt['is_assign'] == "1") {
                        $rlt2['is_assign'] = "1";
                        $rlt2['driver_details'] = $driver_details;
                        $rlt2['taxi_details'] = $taxi_details;
                    }
                    $result[] = $rlt2;
                }
            }

            $sql = mysqli_query($this->db, $bus_query);
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['booking_id'] = $rlt['id'];
                    $rlt2['reference_no'] = $rlt['reference_no'];
                    $rlt2['tour_type'] = 'Bus';
                    $rlt2['pickup_location'] = $rlt['pickup_city'];

                    $booking_date = $rlt['booking_datetime'];
                    $timestamp = strtotime($booking_date);
                    $nice_bdate = date('d M Y - h:i A', $timestamp);
                    $rlt2['booking_date'] = $nice_bdate;

                    $pickup_datetime = $rlt['date_of_journey'];
                    $timestamp = strtotime($pickup_datetime);
                    $nice_pdate = date('d M Y - h:i A', $timestamp);
                    $rlt2['pickup_datetime'] = $nice_pdate;
                    $rlt2['p_date_for_sort'] = $pickup_datetime;

                    if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                        $rlt2['status'] = "Pending";
                    elseif ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
                        $rlt2['status'] = "Approved";

                    elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2')
                        $rlt2['status'] = "Rejected";

                    if ($rlt2['status'] == "Rejected")
                        $rlt2['cancel_reason'] = $rlt['cancel_reason'];
                    else
                        $rlt2['booking_reason'] = $rlt['reason_of_booking'];

                    $rlt2['assessment_code'] = $rlt['assessment_code'];

                    $spoc_details = array();
                    $spoc_details['spoc_name'] = $rlt['spoc_name'];
                    $spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
                    $spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
                    $rlt2['spoc_details'] = $spoc_details;

                    if ($rlt['is_assign'] == "1") {
                        $rlt2['is_assign'] = "1";
                        /* $rlt2['driver_details'] = $driver_details;
                          $rlt2['taxi_details'] = $taxi_details; */
                    }
                    $result[] = $rlt2;
                }
            }

            if (count($result) > 0) {
                /* $result1 = array();

                  foreach ($result as $key => $row)
                  {
                  $result1[$key] = $row['booking_id'];
                  }
                  array_multisort($result, SORT_DESC, $result1); */
                usort($result, 'date_compare');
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

    private function getAllApproverBusBookings() {
        $token_id = $this->_request['access_token'];
        $auth_type = $this->_request['auth_type'];
        $auth_id = $this->checkAuth($token_id, $auth_type);

        $status = $this->_request['status']; //new, approved, rejected

        switch ($status) {
            case 'new': {
                    if ($auth_type == "1" || $auth_type == 'Approver 1') {

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.date_of_journey asc";
                    } else {

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey and (b.status_auth1 = 0 AND b.status_auth2 = 0) order by b.date_of_journey asc";
                    }


                    break;
                }
            case 'approved': {
                    if ($auth_type == "1" || $auth_type == 'Approver 1') {

                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.date_of_journey desc";
                    } else {
                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 1 OR status_auth2 = 1) order by b.date_of_journey desc";
                    }
                    break;
                }
            case 'rejected': {
                    if ($auth_type == "1" || $auth_type == 'Approver 1') {
                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.subgroup_id = (SELECT subgroup_id from subgroup_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.date_of_journey desc";
                    } else {
                        $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
					from bus_bookings `b`
					left join users `u` on b.user_id = u.id
					where b.group_id = (SELECT group_id from group_authenticater where id ='$auth_id') and (status_auth1 = 2 OR status_auth2 = 2) order by b.date_of_journey desc";
                    }


                    break;
                }
            default: {
                    $response = array('success' => "0", 'error' => 'Invalid Status Parameter');
                    $this->response($this->json($response), 200);
                }
        }

        $sql = mysqli_query($this->db, $bus_query);
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt2 = array();
                $rlt2['booking_id'] = $rlt['id'];
                $rlt2['reference_no'] = $rlt['reference_no'];
                $rlt2['tour_type'] = 'Bus';
                $rlt2['pickup_location'] = $rlt['pickup_city'];
                $rlt2['pickup_city'] = $rlt['pickup_city'];
                $rlt2['drop_city'] = $rlt['drop_city'];

                $booking_date = $rlt['booking_datetime'];
                $timestamp = strtotime($booking_date);
                $nice_bdate = date('d M Y - h:i A', $timestamp);
                $rlt2['booking_date'] = $nice_bdate;

                $pickup_datetime = $rlt['date_of_journey'];
                $timestamp = strtotime($pickup_datetime);
                $nice_pdate = date('d M Y - h:i A', $timestamp);
                $rlt2['pickup_datetime'] = $nice_pdate;
                $rlt2['p_date_for_sort'] = $pickup_datetime;

                if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                    $rlt2['status'] = "Pending";
                elseif ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
                    $rlt2['status'] = "Approved";

                elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2')
                    $rlt2['status'] = "Rejected";

                if ($rlt2['status'] == "Rejected")
                    $rlt2['cancel_reason'] = $rlt['cancel_reason'];
                else
                    $rlt2['booking_reason'] = $rlt['reason_of_booking'];

                $rlt2['assessment_code'] = $rlt['assessment_code'];

                $spoc_details = array();
                $spoc_details['spoc_name'] = $rlt['spoc_name'];
                $spoc_details['spoc_contact_email'] = $rlt['spoc_email'];
                $spoc_details['spoc_contact_no'] = $rlt['spoc_contact'];
                $rlt2['spoc_details'] = $spoc_details;

                if ($rlt['is_assign'] == "1") {
                    $rlt2['is_assign'] = "1";
                    /* $rlt2['driver_details'] = $driver_details;
                      $rlt2['taxi_details'] = $taxi_details; */
                }
                $result[] = $rlt2;
            }
        }

        if (count($result) > 0) {
            //usort($result, 'date_compare');
            $result = array('access_token' => $token_id, 'Bookings' => $result);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => 'No Result Found', 'access_token' => $token_id);
            $this->response($this->json($response), 200);
        }
    }

    //Get All Authone's Bookings with Details
    private function getAllAuthoneTaxiBookings_Old() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        try {
            $query = "CALL `AllAuthoneTaxiBookings`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    $rlt['booking_type'] = '';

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
                    $pickup_datetime = $rlt['pickup_datetime'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    } elseif (time() < (strtotime($pickup_datetime) + 43200)) {
                        if ($status_company == 'Approved') {
                            $rlt['booking_type'] = 'approved';
                        } else {
                            $rlt['booking_type'] = 'unapproved';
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
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'spoc_id' => $spoc_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllAuthoneTaxiBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id, b.reference_no, b.tour_type, b.pickup_location, b.pickup_datetime, b.booking_date, tt.name `taxi_type_name`, b.driver_name, b.driver_contact, b.taxi_reg_no, b.taxi_model_name, tm.name `taxi_model_local`, b.reason_booking, b.approved_date, u.user_name, u.user_contact, u.email `user_email`, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, i.created `invoice_created`, b.drop_location, b.drop_city_name, b.ass_code
            from bookings `b`
            left join taxi_types `tt` on tt.id = b.taxi_type_id
            left join taxi_models `tm` on tm.id = b.taxi_model_id
            left join user_bookings `ub` on ub.booking_id = b.id
            left join users `u` on ub.user_id = u.id
            left join invoice `i` on b.invoice_id = i.id
            where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.pickup_datetime < NOW() AND (b.status_user != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_user = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
                case 'new': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
            }

            $query2 = $query . " ORDER BY b.id desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.id desc LIMIT $limit_from,10";

            //echo $query;
            $result = array();

            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $sql2 = mysqli_query($this->db, "SELECT * from people where id in (SELECT people_id from people_bookings where booking_id = '$booking_id')");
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

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    if ($rlt['tour_type'] == '0') {
                        $rlt['taxi_type'] = 'Sedan';
                        $rlt['tour_type'] = 'Radio';
                        $rlt['taxivaxi_contact'] = TAXIVAXI_RADIO_NUMBER;
                    } elseif ($rlt['tour_type'] == '1') {
                        $rlt['taxi_model_name'] = $rlt['taxi_model_local'];
                        $rlt['tour_type'] = 'Local';
                        $rlt['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                    } else {
                        $rlt['taxi_model_name'] = $rlt['taxi_model_local'];
                        $rlt['tour_type'] = 'Outstation';
                        $rlt['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                    }
                    $rlt['booking_type'] = $booking_type;
                    array_push($result, $rlt);
                }
            }


            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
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

    private function acceptAuthoneTaxiBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        
        $has_single_employee = 0;
        try {
            $sql = mysqli_query($this->db, "SELECT id, pickup_datetime from bookings where id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $pickup_datetime = $rlt['pickup_datetime'];
                if (strtotime($pickup_datetime) <= time()) {
                    $response = array('success' => "0", 'error' => 'Cannot Accept the Booking');
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", 'error' => 'Not authorized to accept the booking');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '1', approved_date=now() where id = '$booking_id'");
            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r`
					on b.rate_id = r.id left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                //Generete common varialble for email
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
                if ($resultb['tour_type'] == '0') {
                    $booking_details['trip'] = 'Radio Taxi';
                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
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
                //Generate spoc details for email
                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact, u.fcm_regid `spoc_regid`, u.has_single_employee,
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
                    $booking_details['spoc_regid'] = $resultt['spoc_regid'];
                    $has_single_employee = $resultt['has_single_employee'];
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
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
					p.people_cid, p.people_name, p.people_email, p.people_contact, p.fcm_regid `employee_regid`
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                $employee_details = '';
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $e_id = $resultt['people_cid'];
                    $n = $resultt['people_name'];
                    $c = $resultt['people_contact'];
                    $e = $resultt['people_email'];
                    $oes[] = $resultt;
                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                //Approver Details
                $sqla = mysqli_query($this->db, "SELECT
					sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`,
					ga.name `approver_2`, ga.email `email_approver_2`,
					b.id `bk_id`
					from bookings `b`
					left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
					left join group_authenticater `ga` on b.group_id = ga.group_id
					where b.id = '$booking_id' ");
                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                $booking_details['approver_1'] = $resulta['approver_1'];
                $booking_details['approver_2'] = $resulta['approver_2'];
                $booking_details['booking_id'] = $booking_details['reference_no'];

                $mail_body = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>TaxiVaxi";
                sendEmail(TAXIVAXI_TAXI_EMAILS, "New Taxi Booking - " . $booking_details['reference_no'], $mail_body,'cab@cotrav.co');

                //Email to spoc
                $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');
                sendEmail($booking_details['email'], $booking_details['reference_no'] . " - Booking Accepted By Approver", $mail_body,'cab@cotrav.co');
                //SMS to Spoc
                $m = "Dear " . $booking_details['name'] . ",\n\nTaxi Booking ID " . $booking_details['booking_id'] . " has been approved.\n\nPickup from " . substr($booking_details["pickup_location"], 0, 29) . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi";
                sendSMS($booking_details['user_contact'], $m);

                //Send Notification to SPOC
                //Notification Data
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['pickup_datetime'])), "pickup_from" => $booking_details['pickup_location'], "drop_to" => $booking_details['drop_location'], "type" => "taxi", "ContentHead" => 'Taxi Booking Approved', "ContentTitle" => 'Taxi Booking ' . $booking_details['reference_no'] . ' Approved', 'ContentText' => 'Your Taxi Booking ' . $booking_details['reference_no'] . ' is Approved');
                $fcm = new FCM();
                $fcm->send_notification($booking_details['spoc_regid'], $notification_data, 'spoc');

                //SMS to Approver 1
                $m = "Dear " . $booking_details['approver_1'] . ",\n\nBooking with id " . $booking_details['booking_id'] . " has been accepted.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";
                //sendESMS($resulta['contact_approver_1'], $m);
                //Communicate to all employees
                foreach ($oes as $oe) {
                    $m = "Dear " . $oe['people_name'] . ",\n\nWe have got a booking with id " . $booking_details['booking_id'] . " from " . $booking_details['name'] . " for your travel.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    //sendESMS($resultt['people_contact'], $m);
                    //Send Notification
                    $fcm->send_notification($oe['employee_regid'], $notification_data, 'employee');
                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectAuthoneBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = $this->_request['reason_cancel'];
        try {
            $sql = mysqli_query($this->db, "SELECT id from bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason', rejected_date=now() where id = '$booking_id'");
            if ($query) {
                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r`
					on b.rate_id = r.id left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['cancel_reason'] = $resultb['cancel_reason'];
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['drop_location'] = $resultb['drop_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
                if ($resultb['tour_type'] == '0') {
                    $booking_details['trip'] = 'Radio Taxi';
                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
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
                //Generate spoc details for email
                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact, u.fcm_regid `spoc_regid`,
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
                for ($i = 1; $i <= 1; $i++) {
                    $e_id = $booking_details['user_cid'];
                    $n = $booking_details['name'];
                    $c = $booking_details['corporate_name'];
                    $e = $booking_details['email'];
                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
					p.*
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                $employee_details = '';
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $e_id = $resultt['people_cid'];
                    $n = $resultt['people_name'];
                    $c = $resultt['people_contact'];
                    $e = $resultt['people_email'];
                    $oes[] = $resultt;
                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                //Dis - approver Details
                $sqla = mysqli_query($this->db, "SELECT
					name `disapprover_1`, contact_no `contact_disapprover_1`
					from subgroup_authenticater
					where id = '$auth_id' ");
                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                $booking_details['disapprover_1'] = $resulta['disapprover_1'];
                $booking_details['booking_id'] = $booking_details['reference_no'];

                //Notification Data
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['pickup_datetime'])), "pickup_from" => $booking_details['pickup_location'], "drop_to" => $booking_details['drop_location'], "type" => "taxi", "ContentHead" => 'Taxi Booking Rejected', "ContentTitle" => 'Taxi Booking ' . $booking_details['reference_no'] . ' Rejected', 'ContentText' => 'Your Taxi Booking ' . $booking_details['reference_no'] . ' is Rejected By Approver');
                $fcm = new FCM();

                foreach ($oes as $oe) {
                    $fcm->send_notification($oe['fcm_regid'], $notification_data, 'employee');
                }

                //Communicate to spocs
                $mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);
                sendEmail($booking_details['email'], $booking_details['reference_no'] . " - Booking Rejected!!", $mail_body,'cab@cotrav.co');
                //SMS to SPOC
                $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['user_contact'], $m);
                //SMS to approver 1
                $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";
                //sendESMS($resulta['contact_disapprover_1'], $m);
                //Send Notification to SPOC
                $fcm->send_notification($booking_details['spoc_regid'], $notification_data, 'spoc');

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Get All Authtwo's Bookings with Details   (Only Those Accepted by Level 1)
    private function getAllAuthtwoTaxiBookings_Old() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkApprover($token_id);

        try {
            $query = "CALL `AllAuthtwoTaxiBookings`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    $rlt['booking_type'] = '';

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
                    $pickup_datetime = $rlt['pickup_datetime'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    }
                    /* elseif($rlt['is_invoice'] == '1')
                      {
                      switch($rlt['invoice_status'])
                      {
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
                      } */ elseif (time() < (strtotime($pickup_datetime) + 43200)) {
                        if ($status_company == 'Approved') {
                            $rlt['booking_type'] = 'approved';
                        } else {
                            $rlt['booking_type'] = 'unapproved';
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
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'spoc_id' => $spoc_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllAuthtwoTaxiBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id, b.reference_no, b.tour_type, b.pickup_location, b.pickup_datetime, b.booking_date, tt.name `taxi_type_name`, b.driver_name, b.driver_contact, b.taxi_reg_no, b.taxi_model_name, tm.name `taxi_model_local`, b.reason_booking, b.approved_date, u.user_name, u.user_contact, u.email `user_email`, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, i.created `invoice_created`, b.drop_location, b.drop_city_name, b.ass_code
						from bookings `b`
						left join taxi_types `tt` on tt.id = b.taxi_type_id
						left join taxi_models `tm` on tm.id = b.taxi_model_id
						left join user_bookings `ub` on ub.booking_id = b.id
						left join users `u` on ub.user_id = u.id
						left join invoice `i` on b.invoice_id = i.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.pickup_datetime < NOW() AND (b.status_user != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_user = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
                case 'new': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
            }

            $query2 = $query . " ORDER BY b.id desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.id desc LIMIT $limit_from,10";

            //echo $query;
            $result = array();

            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $sql2 = mysqli_query($this->db, "SELECT * from people where id in (SELECT people_id from people_bookings where booking_id = '$booking_id')");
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

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    if ($rlt['tour_type'] == '0') {
                        $rlt['taxi_type'] = 'Sedan';
                        $rlt['tour_type'] = 'Radio';
                        $rlt['taxivaxi_contact'] = TAXIVAXI_RADIO_NUMBER;
                    } elseif ($rlt['tour_type'] == '1') {
                        $rlt['taxi_model_name'] = $rlt['taxi_model_local'];
                        $rlt['tour_type'] = 'Local';
                        $rlt['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                    } else {
                        $rlt['taxi_model_name'] = $rlt['taxi_model_local'];
                        $rlt['tour_type'] = 'Outstation';
                        $rlt['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                    }
                    $rlt['booking_type'] = $booking_type;
                    array_push($result, $rlt);
                }
            }


            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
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

    private function acceptAuthtwoTaxiBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT id, pickup_datetime from bookings where id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $pickup_datetime = $rlt['pickup_datetime'];
                if (strtotime($pickup_datetime) <= time()) {
                    $response = array('success' => "0", 'error' => 'Cannot Accept the Booking');
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", 'error' => 'Not authorized to accept the booking');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth2 = '1', approved_date=now() where id = '$booking_id'");
            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r`
					on b.rate_id = r.id left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
                if ($resultb['tour_type'] == '0') {
                    $booking_details['trip'] = 'Radio Taxi';
                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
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
                //Generate spoc details for email
                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact, u.fcm_regid `spoc_regid`,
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
                    $booking_details['spoc_regid'] = $resultt['spoc_regid'];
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
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
					p.people_cid, p.people_name, p.people_email, p.people_contact, p.fcm_regid `employee_regid`
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                $employee_details = '';
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $e_id = $resultt['people_cid'];
                    $n = $resultt['people_name'];
                    $c = $resultt['people_contact'];
                    $e = $resultt['people_email'];
                    $oes[] = $resultt;
                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                //Approver Details
                $sqla = mysqli_query($this->db, "SELECT
					sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`,
					ga.name `approver_2`, ga.email `email_approver_2`,
					b.id `bk_id`
					from bookings `b`
					left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
					left join group_authenticater `ga` on b.group_id = ga.group_id
					where b.id = '$booking_id' ");
                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                $booking_details['approver_1'] = $resulta['approver_1'];
                $booking_details['approver_2'] = $resulta['approver_2'];
                $booking_details['booking_id'] = $booking_details['reference_no'];

                //Communicate to Taxivaxi
                /* for($i=1; $i<=1; $i++)
                  { */
                //$mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);
                $mail_body = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>TaxiVaxi";
                sendEmail(TAXIVAXI_TAXI_EMAILS, "New Booking " . $company_name, $mail_body,'cab@cotrav.co');
                /* $m = "Dear ".$booking_details['name_'.$i].", we have got the booking from your company for you with id ".$reference_no.", pickup from ".$pickup_location." on ".$nice_pdate." for ".$taxi_model_name.". Driver details shall be shared 4 hrs prior to pickup. Rgrds, TaxiVaxi.";
                  sendESMS($booking_details['contact_no_'.$i], $m); */
                /* } */
                //SMS to Taxivaxi
                $m = "Dear Admin,\n\nWe have got a booking with id " . $booking_details['reference_no'] . " from " . $company_name . " Portal.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['trip'] . ".\n\nRgrds,\nTaxiVaxi.";

                sendESMS('9990045953', $m);
                //Email to spoc
                //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
                $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');
                sendEmail($booking_details['email'], $booking_details['reference_no'] . " - Booking Accepted By Approver", $mail_body,'cab@cotrav.co');

                //Send Notification to SPOC
                //Notification Data
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['pickup_datetime'])), "pickup_from" => $booking_details['pickup_location'], "drop_to" => $booking_details['drop_location'], "type" => "taxi", "ContentHead" => 'Taxi Booking Approved', "ContentTitle" => 'Taxi Booking ' . $booking_details['reference_no'] . ' Approved', 'ContentText' => 'Your Taxi Booking ' . $booking_details['reference_no'] . ' is Approved');
                $fcm = new FCM();

                $fcm->send_notification($booking_details['spoc_regid'], $notification_data, 'spoc');

                //Email to employees
                foreach ($oes as $oe) {
                    $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);
                    sendEmail($oe['people_email'], $booking_details['reference_no'] . " - Booking Accepted By Approver", $mail_body,'cab@cotrav.co');

                    //Send Notification
                    $fcm->send_notification($oe['employee_regid'], $notification_data, 'employee');
                }
                //SMS to Spoc
                $m = "Dear " . $booking_details['name'] . ",\n\nTaxi Booking ID " . $booking_details['booking_id'] . " has been approved.\n\nPickup from " . substr($booking_details["pickup_location"], 0, 29) . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi";
                sendSMS($booking_details['user_contact'], $m);

                //SMS to Approver 1
                /* $m = "Dear ".$booking_details['approver_1'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi.";
                  sendESMS($resulta['contact_approver_1'], $m); */
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Accept!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectAuthtwoBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        } else {
            $reason = '';
        }

        try {
            $sql = mysqli_query($this->db, "SELECT id from bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth2 = '2', cancel_reason = '$reason', rejected_date=now() where id = '$booking_id'");
            if ($query) {
                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r`
					on b.rate_id = r.id left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['cancel_reason'] = $resultb['cancel_reason'];
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['drop_location'] = $resultb['drop_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
                if ($resultb['tour_type'] == '0') {
                    $booking_details['trip'] = 'Radio Taxi';
                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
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
                //Generate spoc details for email
                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact, u.fcm_regid `spoc_regid`,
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
                for ($i = 1; $i <= 1; $i++) {
                    $e_id = $booking_details['user_cid'];
                    $n = $booking_details['name'];
                    $c = $booking_details['corporate_name'];
                    $e = $booking_details['email'];
                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
					p.people_cid, p.people_name, p.people_email, p.people_contact
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                $employee_details = '';
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $e_id = $resultt['people_cid'];
                    $n = $resultt['people_name'];
                    $c = $resultt['people_contact'];
                    $e = $resultt['people_email'];
                    $oes[] = $resultt;
                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                //Dis - approver Details
                $sqla = mysqli_query($this->db, "SELECT name `disapprover_2` from group_authenticater
					where id = '$auth_id' ");
                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                $booking_details['disapprover_2'] = $resulta['disapprover_2'];
                $booking_details['booking_id'] = $booking_details['reference_no'];

                //Notification Data
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['pickup_datetime'])), "pickup_from" => $booking_details['pickup_location'], "drop_to" => $booking_details['drop_location'], "type" => "taxi", "ContentHead" => 'Taxi Booking Rejected', "ContentTitle" => 'Taxi Booking ' . $booking_details['reference_no'] . ' Rejected', 'ContentText' => 'Your Taxi Booking ' . $booking_details['reference_no'] . ' is Rejected By Approver');
                $fcm = new FCM();

                //Communicate to spoc
                $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'spoc');
                sendEmail($booking_details['email'], $booking_details['reference_no'] . " - Booking Rejected!!", $mail_body,'cab@cotrav.co');
                //Email to Employees
                foreach ($oes as $oe) {
                    $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);
                    sendEmail($oe['people_email'], $booking_details['reference_no'] . " - Booking Rejected!!", $mail_body,'cab@cotrav.co');

                    $fcm->send_notification($oe['fcm_regid'], $notification_data, 'employee');
                }

                //SMS to SPOC
                $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_2'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['user_contact'], $m);

                $fcm->send_notification($booking_details['spoc_regid'], $notification_data, 'spoc');

                //SMS to approver 1
                $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";
                sendESMS($resulta['contact_disapprover_1'], $m);

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function viewAuthoneProfile() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT
				sga.*,
				a.corporate_name,
				g.group_name,
				sg.subgroup_name
				from subgroup_authenticater `sga`
				left join subgroups `sg` on sga.subgroup_id = sg.id
				left join `groups` `g` on sg.group_id = g.id
				left join admins `a` on sg.admin_id = a.id
				where sga.id = '$auth_id'");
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

    private function viewAuthtwoProfile() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT
				ga.*,
				a.corporate_name,
				g.group_name
				from group_authenticater `ga`
				left join `groups` `g` on ga.group_id = g.id
				left join admins `a` on g.admin_id = a.id
				where ga.id = '$auth_id'");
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

    private function authoneChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql = mysqli_query($this->db, "select id from subgroup_authenticater where id = $auth_id and password = md5('$current_password')");

            //If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array('success' => "0", 'error' => 'New Password and Re-Password Doed Not Match!!');
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE subgroup_authenticater set password = md5('$new_password') WHERE id = $auth_id";
                    mysqli_query($this->db, $query);
                    $result = array('user_id' => $user_id, 'message' => 'Password Changed Successfully');
                    $result = array('access_token' => $token_id, 'user' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array('success' => "0", 'error' => $e->getMessage());
                    $this->response($this->json($response), 200);
                }
            } else {  //else insert new value
                $response = array('success' => "0", 'error' => 'Please enter correct old password');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function authtwoChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql = mysqli_query($this->db, "select id from group_authenticater where id = $auth_id and password = md5('$current_password')");

            //If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array('success' => "0", 'error' => 'New Password and Re-Password Doed Not Match!!');
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE group_authenticater set password = md5('$new_password') WHERE id = $auth_id";
                    mysqli_query($this->db, $query);
                    $result = array('user_id' => $user_id, 'message' => 'Password Changed Successfully');
                    $result = array('access_token' => $token_id, 'user' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array('success' => "0", 'error' => $e->getMessage());
                    $this->response($this->json($response), 200);
                }
            } else {  //else insert new value
                $response = array('success' => "0", 'error' => 'Please enter correct old password');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //------------------------------AUTHORIZATION--------------------------//

    public function checkAuth($token_id, $auth_type) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $user_id;
            if ($auth_type == '1' || $auth_type == 'Approver 1') {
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
            } elseif ($auth_type == '2' || $auth_type == 'Approver 2') {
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
            } else {
                $response = array('success' => "0", "error" => "Invalid Auth Type");
                $this->response($this->json($response), 200);
            }
        }
    }

    //-------------------------BOOKINGS_ACCEPT_REJECT----------------------//

    private function acceptAuthBooking() {
        $token_id = $this->_request['access_token'];
        $auth_type = $this->_request['auth_type'];
        $auth_id = $this->checkAuth($token_id, $auth_type);

        $booking_id = $this->_request['booking_id'];
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID not passed');
            $this->response($this->json($response), 200);
        }

        //Check Authorty of booking Id
        if ($auth_type == '1' || $auth_type == 'Approver 1')
            $sql = mysqli_query($this->db, "SELECT id from bookings where subgroup_id in (SELECT id from subgroups where authenticater_id = '$auth_id') and (status_auth1 = 0 AND status_auth2 = 0)");

        if ($auth_type == '2' || $auth_type == 'Approver 2')
            $sql = mysqli_query($this->db, "SELECT id from bookings where group_id in (SELECT id from `groups` where authenticater_id = '$auth_id') and (status_auth1 = 0 AND status_auth2 = 0)");

        if (!(mysqli_num_rows($sql) > 0)) {
            $this->acceptAuthBusBooking($booking_id);
        }
        try {
            $sql = mysqli_query($this->db, "SELECT id, pickup_datetime from bookings where id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $pickup_datetime = $rlt['pickup_datetime'];
                if (strtotime($pickup_datetime) <= time()) {
                    $response = array('success' => "0", 'error' => 'Cannot Accept the Booking');
                    $this->response($this->json($response), 200);
                }

                if ($auth_type == '1' || $auth_type == 'Approver 1')
                    $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '1', approved_date = now() where id = '$booking_id'");
                elseif ($auth_type == '2' || $auth_type == 'Approver 2')
                    $query = mysqli_query($this->db, "UPDATE bookings set status_auth2 = '1', approved_date = now() where id = '$booking_id'");
                if ($query) {

                    $sqlb = mysqli_query($this->db, "SELECT
						b.*,
						r.package_name, tt.name `taxi_type_name`
						from bookings `b` left join rates `r` on b.rate_id = r.id
						left join taxi_types `tt`on b.taxi_type_id = tt.id
						where b.id = '$booking_id' ");
                    $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                    //Generete common varialble for email
                    $booking_details['reference_no'] = $resultb['reference_no'];
                    $booking_details['pickup_location'] = $resultb['pickup_location'];
                    $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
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

                    //Generate spoc details for email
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
                    for ($i = 1; $i <= 1; $i++) {
                        $e_id = $booking_details['user_cid'];
                        $n = $booking_details['name'];
                        $c = $booking_details['corporate_name'];
                        $e = $booking_details['email'];
                        $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                    }

                    //Generate employee details for email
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
                        $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                    }

                    //Approver Details
                    $sqla = mysqli_query($this->db, "SELECT
						sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`,
						ga.name `approver_2`, ga.email `email_approver_2`,
						b.id `bk_id`
						from bookings `b`
						left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
						left join group_authenticater `ga` on b.group_id = ga.group_id
						where b.id = '$booking_id' ");
                    $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                    $booking_details['approver_1'] = $resulta['approver_1'];
                    $booking_details['approver_2'] = $resulta['approver_2'];

                    $booking_details['booking_id'] = "TVTCS" . $resulta['bk_id'];

                    //Email to spoc
                    // $mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
                    // sendEmail( $booking_details['email'],"[TCS] Booking Accepted By Approver",$mail_body);
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['name'] . ",\n\nTaxi Booking ID " . $booking_details['booking_id'] . " has been approved.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    sendSMS($booking_details['user_contact'], $m);

                    $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                    $success = array('success' => "1", "error" => "", "response" => $result);

                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'Could not Accept!!');
                    $this->response($this->json($response), 200);
                }
            } else {
                $this->acceptAuthBusBooking($booking_id);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function acceptAuthBusBooking($booking_id) {
        try {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '1', auth_accept_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];

                $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';

                //Email to spoc
                $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'accepted');
                sendEmail($booking_details['email'], "$ref_no - Booking Accepted By Approver", $mail_body,'cab@cotrav.co');

                //SMS to Spoc
                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['user_contact'], $m);

                //SMS to passenger
                $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['people_contact'], $m);

                //SMS to Approver 1
                $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['approver1_contact'], $m);

                //sms to taxivaxi
                $m = "Bus Booking Approved.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi";
                sendESMS('9990045853', $m);

                //sms to neeraj
                $m = "New Bus Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi";
                sendESMS('8860375872', $m);
                sendESMS('9881102875', $m);

                //sms to Ankit
                //sendESMS('9990045953', $m);

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Accept!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectAuthBooking() {
        $token_id = $this->_request['access_token'];
        $auth_type = $this->_request['auth_type'];
        $auth_id = $this->checkAuth($token_id, $auth_type);

        $booking_id = $this->_request['booking_id'];
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID not passed');
            $this->response($this->json($response), 200);
        }
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        } else {
            $reason = '';
        }

        //Check Authorty of booking Id
        if ($auth_type == '1' || $auth_type == 'Approver 1')
            $sql = mysqli_query($this->db, "SELECT id from bookings where subgroup_id in (SELECT id from subgroups where authenticater_id = '$auth_id') and (status_auth1 = 0 AND status_auth2 = 0)");

        if ($auth_type == '2' || $auth_type == 'Approver 2')
            $sql = mysqli_query($this->db, "SELECT id from bookings where group_id in (SELECT id from `groups` where authenticater_id = '$auth_id') and (status_auth1 = 0 AND status_auth2 = 0)");

        if (!(mysqli_num_rows($sql) > 0)) {
            $this->rejectAuthBusBooking($booking_id);
        }

        try {
            $query;
            if ($auth_type == '1' || $auth_type == 'Approver 1')
                $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason' where id = '$booking_id'");
            else
                $query = mysqli_query($this->db, "UPDATE bookings set status_auth2 = '2', cancel_reason = '$reason' where id = '$booking_id'");
            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r`
					on b.rate_id = r.id left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                //Generete common varialble for email
                $booking_details['cancel_reason'] = $resultb['cancel_reason'];

                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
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

                //Generate spoc details for email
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
                for ($i = 1; $i <= 1; $i++) {
                    $e_id = $booking_details['user_cid'];
                    $n = $booking_details['name'];
                    $c = $booking_details['corporate_name'];
                    $e = $booking_details['email'];
                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }

                //Generate employee details for email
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

                //Dis - approver Details
                $sqla;
                if ($auth_type == '1' || $auth_type == 'Approver 1') {
                    $sqla = mysqli_query($this->db, "SELECT
						name `disapprover_1`, contact_no `contact_disapprover_1`
						from subgroup_authenticater
						where id = '$auth_id' ");
                } elseif ($auth_type == '2' || $auth_type == 'Approver 2') {
                    $sqla = mysqli_query($this->db, "SELECT
						name `disapprover_2`
						from group_authenticater
						where id = '$auth_id' ");
                }

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['disapprover_1'] = $resulta['disapprover_1'];
                $booking_details['disapprover_2'] = $resulta['disapprover_2'];

                $booking_details['booking_id'] = "TVTCS" . $booking_id;

                //Communicate to spocs
                // $mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);
                // sendEmail($booking_details['email'],"[TCS] Booking Rejected!!",$mail_body);
                //SMS to SPOC
                $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['user_contact'], $m);

                //SMS to approver 1
                $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";
                sendESMS($resulta['contact_disapprover_1'], $m);

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectAuthBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = $this->_request['reason_cancel'];
        try {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];

                $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';

                //Email to spoc
                $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                sendEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body,'cab@cotrav.co');

                //SMS to Spoc
                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['user_contact'], $m);

                //SMS to Approver 1
                $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['approver1_contact'], $m);

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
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

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $validation_code = mt_rand(1000, 9999);

        //Temporary
        $validation_code = '1234';

        if ($people_email == 'vinod@novuslogic.co.in')
            $validation_code = 1496;

        try {
            // Input validations
            if (!empty($people_email)) {
                if (filter_var($people_email, FILTER_VALIDATE_EMAIL)) {
                    $sql = mysqli_query($this->db, "SELECT p.*,u.id spoc_id,sg.id subgroup_id,g.id group_id,a.id admin_id,u.user_cid `spoc_empid`,u.user_name `spoc_name`,u.user_contact `spoc_contact`,u.email `spoc_email`,sg.subgroup_name `subgroup_name`, g.group_name `group_name`, a.corporate_name `company_name`, a.corporate_code from people `p` left join users `u` on p.user_id = u.id left join subgroups `sg` on p.subgroup_id = sg.id left join `groups` `g` on p.group_id = g.id left join admins `a` on p.admin_id = a.id where p.people_email = '$people_email' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $people_id = $rlt['id'];
                        $rlt2['emp_id'] = $rlt['id'];
                        $rlt2['employee_id'] = $rlt['people_cid'];
                        $rlt2['employee_name'] = $rlt['people_name'];
                        $rlt2['employee_contact'] = $rlt['people_contact'];
                        $rlt2['employee_email'] = $rlt['people_email'];
                        $rlt2['subgroup_name'] = $rlt['subgroup_name'];
                        $rlt2['group_name'] = $rlt['group_name'];
                        $rlt2['company_name'] = $rlt['company_name'];
                        $rlt2['corporate_code'] = $rlt['corporate_code'];
                        $rlt2['validation_code'] = $validation_code;
                        $rlt2['is_frro'] = $rlt['is_frro'];
                        ;

                        $rlt2['admin_id'] = $rlt['admin_id'];
                        $rlt2['spoc_id'] = $rlt['spoc_id'];
                        $rlt2['group_id'] = $rlt['group_id'];
                        $rlt2['subgroup_id'] = $rlt['subgroup_id'];

                        $spoc_details['spoc_empid'] = $rlt['spoc_empid'];
                        $spoc_details['spoc_name'] = $rlt['spoc_name'];
                        $spoc_details['spoc_contact'] = $rlt['spoc_contact'];
                        $spoc_details['spoc_email'] = $rlt['spoc_email'];

                        $rlt2['spoc_details'] = $spoc_details;

                        /* $taxivaxi_numbers['04:00:00-11:59:59'] =  array("9881102875","9004850047");
                          $taxivaxi_numbers['12:00:00-19:59:59'] =  array("8860375872","9004850047");
                          $taxivaxi_numbers['20:00:00-03:59:59'] =  array("8860375872","9004850047");

                          $rlt2['taxivaxi_numbers'] = $taxivaxi_numbers; */

                        $rlt2['taxivaxi_numbers'] = TAXIVAXI_NUMBER;
                        //Mail to Employee
                        $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to TaxiVaxi Corporate!!!<br><br>To access your profile and bookings on TaxiVaxi Corporate app, you need to verify your email first.<br>Your Email Verification Code is: <strong>$validation_code</strong><br><br>Regards,<br>TaxiVaxi Team";
                        sendEmail($people_email, "TaxiVaxi Corporate - Verify Your Email", $body,'cab@cotrav.co');

                        //Insert Access Token
                        mysqli_query($this->db, "INSERT INTO people_access_tokens (people_id,access_token) VALUES ('$people_id','$token')");

                        $result = array('access_token' => $token, 'Employee' => $rlt2);
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    } else {
                        $response = array('success' => "0", 'error' => "Email Not Found");
                        $this->response($this->json($response), 200);
                    }
                } else {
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

    public function getAllEmployeeBookings() {
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token_id);
        // $people_id = '3654';

        $status = $this->_request['status']; //current, upcoming, completed
        $type = $this->_request['type']; //cab, bus

        if ($type == 'cab')
            $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
		from bookings `b`
		left join people_bookings `pb` on b.id = pb.booking_id
		left join user_bookings `ub` on b.id = ub.booking_id
		left join users `u` on ub.user_id = u.id
		where pb.people_id = '$people_id' order by b.pickup_datetime asc";
        else
            $query = '';


        if ($type == 'bus')
            $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`,i.ticket
		from bus_bookings `b`
                left join people_bus_bookings `pb` on b.id = pb.booking_id
		left join users `u` on b.user_id = u.id
		left join bus_invoice `i` on b.invoice_id = i.id
		where pb.people_id = '$people_id' order by b.date_of_journey asc";
        else
            $bus_query = '';

        $current_time = date("Y-m-d H:i:s");

        try {
            $sql = mysqli_query($this->db, $query);
            $result = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $booking_id = $rlt['id'];
                    $rlt2['booking_id'] = $rlt['id'];
                    $rlt2['reference_no'] = $rlt['reference_no'];

                    $status_user = $rlt['status_user'];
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
                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && strtotime($current_time) > strtotime($rlt['pickup_datetime']) && strtotime($current_time) < strtotime($bk_time)) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Assigned';
                            $rlt2['is_cancel_allowed'] = 0;
                            array_push($result, $rlt2);
                        }
                    } elseif ($status == 'upcoming') { //Upcoming Bookings
                        $f2 = 0;

                        if ($status_user == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time < $pk_plus_24) {
                            $rlt2['status_company'] = 'Approval Pending';
                            $rlt2['status_tv'] = 'NA';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Pending';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Accepted';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time < $rlt['pickup_datetime']) {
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

                        if ($status_user == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time >= $pk_plus_24) {
                            $rlt2['status_company'] = 'Approval Pending';
                            $rlt2['status_tv'] = 'NA';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Pending';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Accepted';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $bk_time) {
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

                        if ($status_auth1 == '2' || $status_auth2 == '2') {
                            $rlt2['status_company'] = 'Cancelled | Approver';
                            $rlt2['status_tv'] = 'NA';
                            $f4 = 1;
                        }

                        if ($status_auth_taxivaxi == '2') {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Cancelled | TaxiVaxi';
                            $f4 = 1;
                        }

                        if ($f4 == 1) {
                            $rlt2['is_cancel_allowed'] = 0;
                            array_push($result, $rlt2);
                        }
                    }
                }
            }

            $sql = mysqli_query($this->db, $bus_query);
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $bk_time = date("Y-m-d H:i:s", strtotime($rlt['date_of_journey']) + (12 * 60 * 60));

                    $status_spoc = $rlt['status_spoc'];
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $pk_plus_24 = date("Y-m-d H:i:s", strtotime($rlt['date_of_journey']) + (24 * 60 * 60));

                    $rlt2 = array();
                    $booking_id = $rlt['id'];
                    $rlt2['booking_id'] = $rlt['id'];
                    $rlt2['reference_no'] = $rlt['reference_no'];
                    $rlt2['tour_type'] = 'Bus';
                    $rlt2['pickup_location'] = $rlt['pickup_city'];
                    $rlt2['drop_location'] = $rlt['drop_city'];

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

                    if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                        $rlt2['status'] = "Pending";
                    elseif ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1')
                        $rlt2['status'] = "Approved";

                    elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                        $rlt2['status'] = "Rejected";
                        $rlt2['rejected_by'] = "Approver";
                    }

                    if ($rlt['status_spoc'] == '2') {
                        $rlt2['status'] = "Rejected";
                        $rlt2['rejected_by'] = "SPOC";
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
                        if ($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $rlt['date_of_journey'] && $current_time < $bk_time) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Assigned';
                            $rlt2['is_cancel_allowed'] = 0;
                            array_push($result, $rlt2);
                        }
                    } elseif ($status == 'upcoming') { //Upcoming Bookings
                        $f2 = 0;

                        if ($status_spoc == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time < $pk_plus_24) {
                            $rlt2['status_company'] = 'Approval Pending';
                            $rlt2['status_tv'] = 'NA';
                            $f2 = 1;
                        }

                        if ($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Pending';
                            $f2 = 1;
                        }

                        if ($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Accepted';
                            $f2 = 1;
                        }

                        if ($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time < $rlt['date_of_journey']) {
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

                        if ($status_spoc == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time >= $pk_plus_24) {
                            $rlt2['status_company'] = 'Approval Pending';
                            $rlt2['status_tv'] = 'NA';
                            $f3 = 1;
                        }

                        if ($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Pending';
                            $f3 = 1;
                        }

                        if ($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24) {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Accepted';
                            $f3 = 1;
                        }

                        if ($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $bk_time) {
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

                        if ($status_auth1 == '2' || $status_auth2 == '2') {
                            $rlt2['status_company'] = 'Cancelled | Approver';
                            $rlt2['status_tv'] = 'NA';
                            $f4 = 1;
                        }

                        if ($status_auth_taxivaxi == '2') {
                            $rlt2['status_company'] = 'Approved';
                            $rlt2['status_tv'] = 'Cancelled | TaxiVaxi';
                            $f4 = 1;
                        }

                        if ($f4 == 1) {
                            $rlt2['is_cancel_allowed'] = 0;
                            array_push($result, $rlt2);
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

    //*********************************************************************************************************************//
    //SPOCS
    //**************************************************************************************************//
    //----------------------------------Spoc - Profile------------------------------//

    // private function spoclogin() {
    //     // Cross validation if the request method is POST else it will return "Not Acceptable" status
    //     if ($this->get_request_method() != "POST") {
    //         $response = array('success' => "0", 'error' => "Method Not Acceptable");
    //         $this->response($this->json($response), 406);
    //     }

    //     $username = $this->_request['username'];
    //     $password = $this->_request['password'];

    //     $enc_pwd = md5($password);

    //     $token = uniqid(mt_rand(), true);
    //     $token = md5(uniqid(mt_rand(), true));

    //     try {
    //         // Input validations
    //         if (!empty($username) and !empty($password)) {
    //             /* if(filter_var($username, FILTER_VALIDATE_EMAIL))
    //               { */

    //             $sql = mysqli_query($this->db, "SELECT u.*, a.corporate_name `company_name`, a.has_auth_level, a.has_assessment_codes, a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, sa.name `approver1_name`, sa.contact_no `approver1_contact`, ga.name `approver2_name`, ga.contact_no `approver2_contact`, a.corporate_name, a.corporate_code
				// 		from users `u` 
				// 		left join admins `a` on u.admin_id=a.id
				// 		left join subgroups `sg` on u.subgroup_id = sg.id
				// 		left join subgroup_authenticater `sa` on sg.authenticater_id = sa.id
				// 		left join `groups` `g` on u.group_id = g.id
				// 		left join group_authenticater `ga` on g.authenticater_id = ga.id
				// 		where u.username = '$username' AND u.password = '$enc_pwd'");

    //             if (mysqli_num_rows($sql) > 0) {
    //                 $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //                 $user_id = $result['id'];

    //                 if ($result['logo'] != NULL && $result['logo'] != "") {
    //                     $base_url = BASE_URL . "images/users/";
    //                     $img_url = $base_url . $result['logo'];
    //                     $result['logo'] = $img_url;
    //                 } else
    //                     $result['logo'] = "";
    //                 // If success everythig is good send header as "OK" and user details
    //                 if ($result['status'] == '1') {
    //                     mysqli_query($this->db, "INSERT into users_access_tokens (user_id, access_token) VALUES ('$user_id', '$token')");
    //                     $result = array('access_token' => $token, 'user' => $result);
    //                     $success = array('success' => "1", "error" => "", "response" => $result);
    //                     $this->response($this->json($success), 200);
    //                 } else {
    //                     $response = array('success' => "0", 'error' => "Your Account has been Deactivated!!");
    //                     $this->response($this->json($response), 200);
    //                 }
    //             } else {
    //                 $response = array('success' => "0", 'error' => "Invalid Username or Password");
    //                 $this->response($this->json($response), 200);
    //             }

    //             /* }
    //               else
    //               {
    //               $response = array('success'=> "0","error"  => "Invalid Username");
    //               $this->response($this->json($response),200);
    //               } */
    //         } else {
    //             $response = array('success' => "0", "error" => "Please Enter Username and Password");
    //             $this->response($this->json($response), 200);
    //         }
    //     } catch (Exception $e) {
    //         $response = array('success' => "0", 'error' => $e->getMessage());
    //         $this->response($this->json($response), 406);
    //     }

    //     // If invalid inputs "Bad Request" status message and reason
    //     $response = array('success' => "0", "error" => "Please Enter Username and Password");
    //     $this->response($this->json($response), 200);
    // }
    
    private function spoclogin() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];
        $password = $this->_request['password'];

        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username) and !empty($password)) {
                /* if(filter_var($username, FILTER_VALIDATE_EMAIL))
                  { */

                $sql = mysqli_query($this->db, "SELECT u.id, u.admin_id, u.group_id, u.subgroup_id, "
                        . "u.user_cid, u.user_name, u.user_contact, u.email `user_email`, u.username, "
                        . "u.is_radio, u.is_local, u.is_outstation, u.is_bus, u.is_train, u.is_hotel, "
                        . "u.is_flight, u.is_meal, u.is_frro, u.status, u.has_single_employee, u.fcm_regid, "
                        . "u.created, a.corporate_name, a.has_auth_level, "
                        . "a.has_assessment_codes, a.corporate_code, "
                        . "a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, sg.subgroup_name, g.group_name, "
                        . "sga.name `rom_name`, sga.email `rom_email`, sga.contact_no `rom_contact_no`, "
                        . "ga.name `zom_name`, ga.email `zom_email`, ga.contact_no `zom_contact_no` "
                        . "FROM users `u` "
                        . "INNER JOIN admins `a` ON u.admin_id=a.id "
                        . "INNER JOIN `groups` `g` ON u.group_id = g.id "
                        . "INNER JOIN subgroups `sg` ON u.subgroup_id = sg.id "
                        . "INNER JOIN group_authenticater `ga` ON g.authenticater_id = ga.id "
                        . "INNER JOIN subgroup_authenticater `sga` ON sg.authenticater_id = sga.id "
                        . "WHERE u.username = '$username' AND u.password = '$enc_pwd'");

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
                    if ($result['status'] == '1') {
                        mysqli_query($this->db, "INSERT into users_access_tokens (user_id, access_token) VALUES ('$user_id', '$token')");
                        $result = array('access_token' => $token, 'user' => $result);
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    } else {
                        $response = array('success' => "0", 'error' => "Your Account has been Deactivated!!");
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array('success' => "0", 'error' => "Invalid Username or Password");
                    $this->response($this->json($response), 200);
                }

                /* }
                  else
                  {
                  $response = array('success'=> "0","error"  => "Invalid Username");
                  $this->response($this->json($response),200);
                  } */
            } else {
                $response = array('success' => "0", "error" => "Please Enter Username and Password");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }

        // If invalid inputs "Bad Request" status message and reason
        $response = array('success' => "0", "error" => "Please Enter Username and Password");
        $this->response($this->json($response), 200);
    }

    private function spoclogout() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkSpoc($token_id);

        try {
            mysqli_query($this->db, "DELETE from users_access_tokens where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from users where id = '$user_id' LIMIT 1");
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

    //Get All Employees's Bookings with Details

    private function getAllSpocBookings() {
        $token_id = $this->_request['access_token'];
        $employee_id = $this->checkSpoc($token_id);
        //$employee_id = 81;
        $type = $this->_request['type'];

        $page_no = $this->_request['page_no'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = (($page_no - 1) * 50) + 1;

        try {
            $sql = mysqli_query($this->db, "SELECT
				b.*,
				sg.subgroup_name
				from user_bookings `ub`
				left join bookings `b` on ub.booking_id = b.id
				left join subgroups `sg` on b.subgroup_id = sg.id
				where ub.user_id = '$employee_id'
				order by b.id desc LIMIT $limit_from,50");
            $current_time = date("Y-m-d H:i:s");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $status_user = $rlt['status_user'];
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    if ($rlt['tour_type'] == '0') {
                        $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + (8 * 60 * 60));
                    } elseif ($rlt['tour_type'] == '1') {
                        $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + ((intval($rlt['hours']) + 4) * 60 * 60));
                    } elseif ($rlt['tour_type'] == '2') {
                        $bk_time = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + ((intval($rlt['days']) * 24) * 60 * 60));
                    }

                    $pk_plus_24 = date("Y-m-d H:i:s", strtotime($rlt['pickup_datetime']) + (24 * 60 * 60));

                    $sql2 = mysqli_query($this->db, "SELECT * from people where id in (SELECT people_id from people_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    $rlt['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;

                    if ($type == '1') { //Active / Current Bookings
                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $rlt['pickup_datetime'] && $current_time < $bk_time) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Assigned';
                            $rlt['is_cancel_allowed'] = 0;
                            array_push($result, $rlt);
                        }
                    } elseif ($type == '2') { //Upcoming Bookings
                        $f2 = 0;

                        if ($status_user == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time < $pk_plus_24) {
                            $rlt['status_company'] = 'Approval Pending';
                            $rlt['status_tv'] = 'NA';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Pending';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Accepted';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time < $rlt['pickup_datetime']) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Assigned';
                            $f2 = 1;
                        }

                        if ($f2 == 1) {
                            if ($status_auth_taxivaxi == '0')
                                $rlt['is_cancel_allowed'] = 1;
                            else
                                $rlt['is_cancel_allowed'] = 0;

                            array_push($result, $rlt);
                        }
                    } elseif ($type == '3') { //Old Bookings
                        $f3 = 0;

                        if ($status_user == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time >= $pk_plus_24) {
                            $rlt['status_company'] = 'Approval Pending';
                            $rlt['status_tv'] = 'NA';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Pending';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Accepted';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $bk_time) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Assigned';
                            $f3 = 1;
                        }

                        if ($f3 == 1) {
                            $rlt['is_cancel_allowed'] = 0;
                            array_push($result, $rlt);
                        }
                    } elseif ($type == '4') { //Rejected Bookings
                        $f4 = 0;

                        if ($status_user == '2') {
                            $rlt['status_company'] = 'Cancelled | SPOC';
                            $rlt['status_tv'] = 'NA';
                            $f4 = 1;
                        }

                        if ($status_auth1 == '2' || $status_auth2 == '2') {
                            $rlt['status_company'] = 'Cancelled | Approver';
                            $rlt['status_tv'] = 'NA';
                            $f4 = 1;
                        }

                        if ($status_auth_taxivaxi == '2') {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Cancelled | TaxiVaxi';
                            $f4 = 1;
                        }

                        if ($f4 == 1) {
                            $rlt['is_cancel_allowed'] = 0;
                            array_push($result, $rlt);
                        }
                    }
                }

                if (count($result) > 0) {
                    $result = array('access_token' => $token_id, 'Bookings' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'No Result Found');
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Get All SPOC's Bookings with Details
    private function getAllSPOCTaxiBookings() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token_id);

        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 50;

        $next_limit_from = $page_no * 50;

        $cancel_limit_from = ($page_no - 1) * 10;
        $cancel_next_limit_from = $page_no * 10;

        try {
            $query = "SELECT b.id, b.reference_no, b.tour_type, b.pickup_location, b.drop_location, b.pickup_datetime, b.driver_name, b.driver_contact, b.taxi_reg_no, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.taxi_model_name, b.booking_date,b.days,b.is_invoice, tt.name `taxi_type_name`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`
						from bookings `b`
						left join invoice `i` on b.invoice_id = i.id
						left join user_bookings `ub` on ub.booking_id = b.id
						left join users `u` on ub.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						where ub.user_id = '$spoc_id' AND (b.status_user != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) order by b.id desc LIMIT $limit_from,50";

            /* To get next bookings */
            $query2 = "SELECT b.id, b.tour_type, b.pickup_datetime, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.days
						from bookings `b`
						left join user_bookings `ub` on ub.booking_id = b.id
						left join users `u` on ub.user_id = u.id
						where ub.user_id = '$spoc_id' AND (b.status_user != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) order by b.id desc LIMIT $next_limit_from,50";

            $query4 = "SELECT b.id
						from bookings `b`
						left join user_bookings `ub` on ub.booking_id = b.id
						left join users `u` on ub.user_id = u.id
						where ub.user_id = '$spoc_id' AND (b.status_user = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) order by b.id desc LIMIT $cancel_next_limit_from,10";

            $sql2 = mysqli_query($this->db, $query2);

            $has_upcoming_bookings = '0';
            $has_current_bookings = '0';
            $has_archived_bookings = '0';
            $has_cancelled_bookings = '0';

            $result = array();

            if (mysqli_num_rows($sql2) > 0) {
                while ($rlt = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    if ($rlt['tour_type'] == '0') {
                        $active_time = strtotime($rlt['pickup_datetime']) + (8 * 60 * 60);
                    } elseif ($rlt['tour_type'] == '1') {
                        $active_time = strtotime($rlt['pickup_datetime']) + (12 * 60 * 60);
                    } elseif ($rlt['tour_type'] == '2') {
                        $active_time = strtotime($rlt['pickup_datetime']) + ((intval($rlt['days']) * 24) * 60 * 60);
                    }

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    if ($active_time > time() && time() > strtotime($pickup_datetime)) {
                        if ($status_auth_taxivaxi == '3') {
                            $has_current_bookings = '1';
                        } else {
                            $has_upcoming_bookings = '1';
                        }
                    } elseif (strtotime($pickup_datetime) > time()) {
                        $has_upcoming_bookings = '1';
                    } else {
                        $has_archived_bookings = '1';
                    }
                }
            }

            $sql4 = mysqli_query($this->db, $query4);

            if (mysqli_num_rows($sql4) > 0) {
                $has_cancelled_bookings = '1';
            }

            /* For only cancelled Bookings */

            $query3 = "SELECT b.id, b.reference_no, b.tour_type, b.pickup_location, b.drop_location, b.pickup_datetime, b.driver_name, b.driver_contact, b.taxi_reg_no, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.taxi_model_name, b.booking_date,b.days,b.is_invoice, tt.name `taxi_type_name`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`
						from bookings `b`
						left join invoice `i` on b.invoice_id = i.id
						left join user_bookings `ub` on ub.booking_id = b.id
						left join users `u` on ub.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						where ub.user_id = '$spoc_id' and (b.status_user = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) order by b.id desc LIMIT $cancel_limit_from,10";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['is_cancel_allowed'] = '0';
                    $booking_id = $rlt['id'];

                    if ($rlt['tour_type'] == '0') {
                        $active_time = strtotime($rlt['pickup_datetime']) + (8 * 60 * 60);
                    } elseif ($rlt['tour_type'] == '1') {
                        $active_time = strtotime($rlt['pickup_datetime']) + (12 * 60 * 60);
                    } elseif ($rlt['tour_type'] == '2') {
                        $active_time = strtotime($rlt['pickup_datetime']) + ((intval($rlt['days']) * 24) * 60 * 60);
                    }



                    $sql2 = mysqli_query($this->db, "SELECT id, people_name, people_contact from people where id in (SELECT people_id from people_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    $rlt['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    $rlt['booking_type'] = '';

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
                    $pickup_datetime = $rlt['pickup_datetime'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    } elseif ($active_time > time() && time() > strtotime($pickup_datetime)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'current';
                        } else {
                            if ($status_auth_taxivaxi == '0')
                                $rlt['is_cancel_allowed'] = '1';
                            $rlt['booking_type'] = 'upcoming';
                        }
                    } elseif (strtotime($pickup_datetime) > time()) {
                        if ($status_auth_taxivaxi == '0')
                            $rlt['is_cancel_allowed'] = '1';
                        $rlt['booking_type'] = 'upcoming';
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
                    $rlt['status_tv'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);
                }
            }

            $sql3 = mysqli_query($this->db, $query3);

            if (mysqli_num_rows($sql3) > 0) {
                while ($rlt = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                    $rlt['is_cancel_allowed'] = '0';
                    $rlt['booking_type'] = 'rejected';
                    $booking_id = $rlt['id'];

                    $sql2 = mysqli_query($this->db, "SELECT id, people_name, people_contact from people where id in (SELECT people_id from people_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    $rlt['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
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

                    if ($rlt['tour_type'] == '0')
                        $rlt['tour_type'] = 'Radio';
                    elseif ($rlt['tour_type'] == '1')
                        $rlt['tour_type'] = 'Local';
                    else
                        $rlt['tour_type'] = 'Outstation';

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_tv'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);
                }
            }


            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'has_current_bookings' => $has_current_bookings, 'has_upcoming_bookings' => $has_upcoming_bookings, 'has_archived_bookings' => $has_archived_bookings, 'has_cancelled_bookings' => $has_cancelled_bookings, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'spoc_id' => $spoc_id);
                $this->response($this->json($response), 200);
            }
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

    public function addBooking() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        //Spoc Id
        $spoc_id = '';
        if ($user_type == 'Taxivaxi') {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $spoc_id = $this->_request['spoc_id'];
        } else
            $spoc_id = $this->checkSpoc($token_id);
        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $billing_entity = $this->_request['billing_entity'];
        $tour_type = intval($this->_request['tour_type']);
        $ass_code = $this->_request['ass_code'];
        $booking_datetime = $this->_request['booking_datetime'];
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $send_sms = '1';
        $send_email = '1';

        $pickup_datetime = $this->_request['pickup_datetime'];
        $assessment_city = $this->_request['assessment_city'];
        $has_single_employee = $this->_request['has_single_employee'];

        /* if(strtotime($pickup_datetime) < time())
          {
          $response = array('success' => "0", 'error' => 'Please select future pickup date and time!!!');
          $this->response($this->json($response),200);
          } */

        $city_id = $this->_request['city_id'];
        $pickup_location = mysqli_escape_string($this->db, $this->_request['pickup_location']);
        $rate_id = $this->_request['rate_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];
        if ($this->_request['days'])
            $days = $this->_request['days'];
        else
            $days = 1;
        $drop_city_name = mysqli_escape_string($this->db, $this->_request['drop_location']);
        $drop_location = mysqli_escape_string($this->db, $this->_request['drop_location']);
        $no_of_seats = intval($this->_request['no_of_seats']);
        $suggested_package = $this->_request['suggested_package'];
        $expected_hrs = $this->_request['expected_hrs'];
        $expected_kms = $this->_request['expected_kms'];
        if ($this->_request['booking_type'])
            $booking_type = $this->_request['booking_type'];
        else
            $booking_type = '';
        $a_id = array();
        $a_contact = array();
        //$a_cid = array();
        $a_name = array();
        $a_email = array();
        $i = 1;

        if ($has_single_employee == '1') {
            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' LIMIT 1");
            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
            array_push($a_id, $rltp['id']);
            array_push($a_name, $rltp['people_name']);
            array_push($a_contact, $rltp['people_contact']);
            array_push($a_email, $rltp['people_email']);
            $no_of_seats = 1;
        } else {
            for ($i; $i <= (int) $no_of_seats; $i++) {
                array_push($a_id, $this->_request['employee_id_' . $i]);
                array_push($a_name, $this->_request['employee_name_' . $i]);
                array_push($a_contact, $this->_request['employee_contact_' . $i]);
                array_push($a_email, $this->_request['employee_email_' . $i]);
            }
        }


        /* $response = array('success' => "0", 'a_id' => $a_id,'a_name' => $a_name, 'a_contact' => $a_contact);
          $this->response($this->json($response),200); */

        if (!$reason_booking) {
            $response = array('success' => "0", 'error' => 'Please enter reason of booking');
            $this->response($this->json($response), 200);
        }

        /* $no_of_seats = 1; */
        if (!$booking_datetime)
            $booking_datetime = date('Y-m-d H:i');
        if (!$pickup_location) {
            $response = array('success' => "0", 'error' => 'Please enter pickup location');
            $this->response($this->json($response), 200);
        }

        $timestamp = strtotime($pickup_datetime);
        $current_timestamp = time();
        $nice_pdate = date('D, d M Y h:i A', $timestamp);

        
        $sms_nodes = array();

        if ($user_type != 'Taxivaxi') {
            if ($current_timestamp > $timestamp) {
                $response = array('success' => "0", 'error' => 'Please check pickup date');
                $this->response($this->json($response), 200);
            }
        }

        //Assessment Date Validation for TCS for local and outstation
        if ($tour_type != '0' && $admin_id == '1' && $user_type != 'Taxivaxi') {
            $sql_ass = mysqli_query($this->db, "SELECT id from assessment_code_service_dates where is_deleted=0 AND assessment_id IN (SELECT id from assessment_codes WHERE assessment_code = '$ass_code') and DATE('$pickup_datetime') between valid_from and valid_till");
            if (!mysqli_num_rows($sql_ass)) {
                $response = array(
                    'success' => "0",
                    'error' => "Booking Not Allowed for $ass_code on $nice_pdate. Please contact your Central Admin"
                );
                $this->response($this->json($response), 200);
            }
        }

        try {
            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level FROM admins WHERE id='$admin_id'");
            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
            $has_auth_level = $rlt_auth_check['has_auth_level'];

            $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");
            $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
            $is_self_approver = $rlt_approval_check['is_self_approver'];

            if($is_self_approver == '1') //If Approver for himself, then no approval required
                $has_auth_level = '0';

            $booking_details['has_auth_level'] = $has_auth_level;
            
            if ($has_auth_level == '1') {
                $auth_1_status = '0';
                $auth_2_status = '0';
                $auth_accept_timing = '0000-00-00 00:00:00';
            } else {
                $auth_1_status = '1';
                $auth_2_status = '0';
                $auth_accept_timing = date('Y-m-d H:i', time());
            }
            //Add Booking
            $query = "INSERT into bookings (tour_type,city_id,pickup_location, drop_location,
			booking_date,pickup_datetime,rate_id,taxi_type_id, days,drop_city_name,created, modified,
			admin_id,group_id, subgroup_id,ass_code, reason_booking, no_of_seats,
			status_auth1, status_auth2, approved_date,assessment_city, billing_entity, booking_type) values
			('$tour_type','$city_id','$pickup_location','$drop_location',
			'$booking_datetime','$pickup_datetime','$rate_id','$taxi_type_id','$days','$drop_city_name',now(),now(),
			'$admin_id','$group_id', '$subgroup_id','$ass_code', '$reason_booking', '$no_of_seats',
			'$auth_1_status', '$auth_2_status', '$booking_datetime','$assessment_city','$billing_entity', '$booking_type')";

            if (!mysqli_query($this->db, $query)) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }

            /* mysqli_query($this->db, $query); */
            $booking_id = mysqli_insert_id($this->db);
            //Add Spocs Booking Table
            /* for($i=0; $i<(int)$no_of_seats; $i++)
              { */
            $query = "INSERT into user_bookings (admin_id,group_id,subgroup_id,booking_id,user_id) values ('$admin_id','$group_id','$subgroup_id','$booking_id','$spoc_id')";
            mysqli_query($this->db, $query);
            /* } */

            if ($booking_id) {
                $cq = mysqli_query($this->db, "SELECT corporate_code,notification_to_passengers FROM admins WHERE id='$admin_id'");
                $cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);
                $corporate_code = $cqr['corporate_code'];
                $reference_no = "TV" . $corporate_code . $booking_id;
                $notification_to_passengers = $cqr['notification_to_passengers'];
                //Add Reference No
                try {
                    $query = "UPDATE bookings set
					reference_no = '$reference_no'
					where id = '$booking_id'";
                    mysqli_query($this->db, $query);

                    if ($user_type != 'Taxivaxi') {

                        for ($i = 0; $i < $no_of_seats; $i++) {
                            $eid = $a_id[$i];
                            $q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                            mysqli_query($this->db, $q);
                        }

                        //Update contact numbers
                        for ($i = 0; $i < $no_of_seats; $i++) {
                            $eid = $a_id[$i];
                            $eid = $a_id[$i];
                            $econtact = $a_contact[$i];
                            $q = "UPDATE people set people_contact = '$econtact' where id = '$eid'";
                            mysqli_query($this->db, $q);
                        }
                    } else {
                        for ($i = 0; $i < $no_of_seats; $i++) {
                            $eid = $a_id[$i];
                            $econtact = $a_contact[$i];
                            $ename = $a_name[$i];
                            $eemail = $a_email[$i];
                            $has_dummy_email = 0;

                            $ecid = time() + $i;

                            if (!$eemail) {
                                $eemail = $eemail = "a" . $ecid . "@taxivaxi.com"; //dummy email id
                                $has_dummy_email = 1;
                            }

                            if ($a_id[$i]) {
                                $emp_id = $a_id[$i];
                                $q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                            } else {
                                mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");
                                $emp_id = mysqli_insert_id($this->db);
                                if ($emp_id == '0') {
                                    $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail'");
                                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                                    $emp_id = $rltp['id'];
                                }
                                $q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                            }
                            mysqli_query($this->db, $q);
                            $eid = NULL;
                        }
                    }
                } catch (Exception $e) {
                    $response = array('success' => "0", 'error' => $e->getMessage());
                    $this->response($this->json($response), 200);
                }
                // }
                /////////////////////////////communication
                //Get package name
                $sqll = mysqli_query($this->db, "SELECT
					r.package_name,
					tt.name `taxi_type_name`
					from bookings `b`
					left join rates `r` on b.rate_id = r.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					where b.id = '$booking_id'");
                $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['reference_no'] = $reference_no;
                $booking_details['pickup_location'] = $pickup_location;
                $booking_details['pickup_datetime'] = $pickup_datetime;
                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;
                if ($tour_type == '0') {
                    $booking_details['trip'] = 'Radio Taxi';
                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;
                } elseif ($tour_type == '1') {
                    $booking_details['trip'] = 'Local Package';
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

                //Get taxi details from taxi_model_id
                $sqll = mysqli_query($this->db, "SELECT tt.name  from bookings `b` left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id'");
                $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

                if ($tour_type == '0') {
                    $booking_details['car_type'] = 'Radio Taxi';
                } else {
                    $booking_details['car_type'] = $resultl['name'];
                }

                //Generate spoc details for email
                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact, u.fcm_regid, 
					a.corporate_name
					from user_bookings `b`
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id = a.id
					where b.booking_id = '$booking_id'");
                $c = 1;
                $spoc_fcm_regid = "";
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $booking_details['name'] = $resultt['user_name'];
                    $booking_details['email'] = $resultt['email'];
                    $booking_details['user_cid'] = $resultt['user_cid'];
                    $booking_details['user_contact'] = $resultt['user_contact'];
                    $booking_details['corporate_name'] = $resultt['corporate_name'];
                    $spoc_fcm_regid = $resultt['fcm_regid'];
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
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
					p.people_cid, p.people_name, p.people_email, p.people_contact
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                $employee_details = '';
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $e_id = $resultt['people_cid'];
                    $n = $resultt['people_name'];
                    $c = $resultt['people_contact'];
                    $e = $resultt['people_email'];
                    $oes[] = $resultt;
                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                //Approver Details
                $sqla = mysqli_query($this->db, "SELECT
					sa.name `approver_1`, sa.email `email_approver_1`, sa.contact_no `contact_approver_1`, sa.fcm_regid `approver1_regid`,
					ga.name `approver_2`, ga.email `email_approver_2`, ga.contact_no `contact_approver_2`, ga.fcm_regid `approver2_regid`,
					b.id `bk_id`
					from bookings `b`
					left join subgroups `s` on b.subgroup_id = s.id
					left join subgroup_authenticater `sa` on s.authenticater_id = sa.id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on g.authenticater_id = ga.id
					where b.id = '$booking_id' ");
                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                $booking_details['approver_1'] = $resulta['approver_1'];
                $booking_details['approver_2'] = $resulta['approver_2'];

                $i = 1;
                //Communicate to all passengers
                $sqlt = mysqli_query($this->db, "SELECT
					p.people_cid, p.people_name, p.people_email, p.people_contact
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    if ($send_email == '1' && $notification_to_passengers == '1') {
                        $mail_body = bookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $resultt['people_name']);
                        sendEmail($resultt['people_email'], "$reference_no - New Booking " . $company_name, $mail_body,'cab@cotrav.co');
                    }

                    if ($has_auth_level == '0') { //Send SMS to employees if booking is not to be approved by approver
                        if ($send_sms == '1' && $notification_to_passengers == '1') {
                            $m = "Dear " . $resultt['people_name'] . ",\n\nBooking successfully registered with id " . $reference_no . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";
                            //sendESMS($resultt['people_contact'], $m);
                            $data['msg'] = $m;
                            $data['contact_no'] = $resultt['people_contact'];
                            $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
                        }
                    }
                }

                $booking_details['booking_id'] = $reference_no;
                //Communication to Spoc
                if ($send_email == '1') {
                    $mail_body = bookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes);
                    sendEmail($booking_details['email'], "$reference_no - New Booking " . $company_name, $mail_body,'cab@cotrav.co');
                }


                if ($has_auth_level == '1') {
                    if ($send_email == '1') {
                        //Communication to Approver 1
                        $mail_body = bookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes);
                        sendEmail($resulta['email_approver_1'], "$reference_no - New Booking " . $company_name, $mail_body,'cab@cotrav.co');
                        //Communication to Approver 2

                        $mail_body = bookingDetailsToAuthtwo_New($booking_details, $i, $user_details, $employee_details, $oes);
                        sendEmail($resulta['email_approver_2'], "$reference_no - New Booking " . $company_name, $mail_body,'cab@cotrav.co');

                        //Send Notification
                        $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['name'], "pickup_time" => date('d M Y H:i', strtotime($pickup_datetime)), "pickup_from" => $pickup_location, "drop_to" => $booking_details['drop_location'], "type" => "taxi");
                        $fcm = new FCM();
                        $fcm->send_notification($resulta['approver1_regid'], $notification_data);
                        $fcm->send_notification($resulta['approver2_regid'], $notification_data);
                        $fcm->send_notification($spoc_fcm_regid, $notification_data);
                    }

                    //sms to approver 2
                    if ($send_sms == '1') {
                        $m = "Dear " . $booking_details['approver_2'] . ",\n\nWe have got a booking with id " . $booking_details['booking_id'] . " from " . $booking_details['name'] . ".\nWe request you to take appropriate action on the same.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        //sendESMS($resulta['contact_approver_2'], $m);
                        $data['msg'] = $m;
                        $data['contact_no'] = $resulta['contact_approver_2'];
                        $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                        $m = "Dear " . $booking_details['approver_1'] . ",\n\nWe have got a booking with id " . $booking_details['booking_id'] . " from " . $booking_details['name'] . ".\nWe request you to take appropriate action on the same.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        $data['msg'] = $m;
                        $data['contact_no'] = $resulta['contact_approver_1'];
                        $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
                    }
                }

                //sms to spoc
                if ($send_sms == '1') {
                    $m = "Dear " . $booking_details['name'] . ",\n\nBooking successfully registered with id " . $booking_details['booking_id'] . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    //Commented - SMS to SPOC
                    /* $data['msg'] = $m;
                      $data['contact_no'] = $booking_details['user_contact'];
                      $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data)); */
                }


                //sms / email to taxivaxi in case there is no approver
                if ($has_auth_level == '0') {
                    if ($send_sms == '1') {
                        //$m = "New Booking - ".$booking_details['booking_id'].".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\nTaxiVaxi";

                        $m = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>TaxiVaxi";
                        sendEmail(TAXIVAXI_TAXI_EMAILS, "New Booking - " . $booking_details['booking_id'], $m,'cab@cotrav.co');
                    }
                }
                //Send SMS
                $this->sendMultipleRequestCurl($sms_nodes);

                //Send Response
                $result = array('access_token' => $token_id, 'Message' => "Booking $reference_no Added Successfully", 'BookingDetails' => $result, 'BookingId' => $reference_no, 'notification_data' => $data);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Booking Not Added Successfully');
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

                if ($result['status_user'] == '2')
                    $result['status'] = "Cancelled";
                elseif ($result['status_user'] == '1') {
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

                // $result['booking_date'] = date('d M Y | H:i', strtotime($result['booking_date']));
                // $result['pickup_datetime'] = date('d M Y | H:i', strtotime($result['pickup_datetime']));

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

    private function rejectSpocBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkSpoc($token_id);
        // $auth_id = 127;
        $booking_id = $this->_request['booking_id'];
        try {
            $query = mysqli_query($this->db, "UPDATE bookings set status_user = '2', user_cancel_date=now() where id = '$booking_id'");
            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r`
					on b.rate_id = r.id left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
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

                //Generate spoc details for email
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
                for ($i = 1; $i <= 1; $i++) {
                    $e_id = $booking_details['user_cid'];
                    $n = $booking_details['name'];
                    $c = $booking_details['corporate_name'];
                    $e = $booking_details['email'];
                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }

                //Generate employee details for email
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

                //Communicate to spocs
                $mail_body = rejectionBySpocToSpoc($booking_details, $i, $user_details, $employee_details);
                sendEmail($booking_details['email'], $booking_details['reference_no'] . " - Booking Rejected!!", $mail_body,'cab@cotrav.co');

                //SMS to SPOC
                $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['user_contact'], $m);

                //Communicate to all employees
                $sqlt = mysqli_query($this->db, "SELECT
					p.people_cid, p.people_name, p.people_email, p.people_contact
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $mail_body = rejectionBySpocToEmployee($booking_details, $i, $user_details, $employee_details);
                    sendEmail($resultt['people_email'], $booking_details['reference_no'] . " - Booking Rejected!!", $mail_body,'cab@cotrav.co');
                }

                //SMS to employees
                $sqlt = mysqli_query($this->db, "SELECT
					p.people_cid, p.people_name, p.people_email, p.people_contact
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $m = "Dear " . $resultt['people_name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['name'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($resultt['people_contact'], $m);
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

    private function rejectSpocBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkSpoc($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_spoc = '2', spoc_cancel_date=now() where id = '$booking_id'");
            if ($query) {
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
            $employee_id = $this->checkSpoc($token_id);
        $city_id = $this->_request['city_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];
        $admin_id = $this->_request['admin_id'];
        $tour_type = $this->_request['tour_type'];
        try {

            //$sql = mysqli_query($this->db, "select admin_id from users where id='$employee_id'");
            //$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            //$admin_id = $rlt['admin_id'];

            $sql = mysqli_query($this->db, "select * from rates where city_id='$city_id' and taxi_type_id='$taxi_type_id' and admin_id='$admin_id' and tour_type = '$tour_type' and is_active = 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Pkages' => "select * from rates where city_id='$city_id' and taxi_type_id='$taxi_type_id' and admin_id='$admin_id' and tour_type = '$tour_type' and is_active = 1");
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

    /* private function getAllSpocBusBookings()
      {
      $token_id    = $this->_request['access_token'];
      $employee_id = $this->checkSpoc($token_id);
      // $employee_id = 127;
      $type        = $this->_request['type'];

      try
      {
      $sql          = mysqli_query($this->db, "SELECT
      bb.*,
      sg.subgroup_name
      from bus_bookings `bb`
      left join subgroups `sg` on bb.subgroup_id = sg.id
      where bb.user_id = '$employee_id'
      order by bb.id desc");

      $current_time = date("Y-m-d H:i:s");

      if(mysqli_num_rows($sql) > 0){
      $result = array();
      while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
      $bk_time              = date("Y-m-d H:i:s", strtotime($rlt['date_of_journey']) + (12 * 60 * 60));

      $booking_id           = $rlt['id'];
      $status_spoc          = $rlt['status_spoc'];
      $status_auth1         = $rlt['status_auth1'];
      $status_auth2         = $rlt['status_auth2'];
      $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

      $pk_plus_24           = date("Y-m-d H:i:s", strtotime($rlt['date_of_journey']) + (24 * 60 * 60));

      $sql2                 = mysqli_query($this->db, "SELECT * from people where id in (SELECT people_id from bus_bookings where id = '$booking_id')");
      $employee_details     = array();
      if(mysqli_num_rows($sql2) > 0){
      while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)){
      $employee_details[] = $rlt2;
      }
      }
      $rlt['People'] = $employee_details;
      $rlt['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;

      if($type == '1') //Active / Current Bookings
      {
      if($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $rlt['date_of_journey'] && $current_time < $bk_time )
      {
      $rlt['status_company'] = 'Approved';
      $rlt['status_tv'] = 'Assigned';
      $rlt['is_cancel_allowed'] = 0;
      array_push($result, $rlt);
      }
      }
      elseif($type == '2') //Upcoming Bookings
      {
      $f2 = 0;

      if($status_spoc == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time < $pk_plus_24)
      {
      $rlt['status_company'] = 'Approval Pending';
      $rlt['status_tv'] = 'NA';
      $f2 = 1;
      }

      if($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24)
      {
      $rlt['status_company'] = 'Approved';
      $rlt['status_tv'] = 'Pending';
      $f2 = 1;
      }

      if($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24)
      {
      $rlt['status_company'] = 'Approved';
      $rlt['status_tv'] = 'Accepted';
      $f2 = 1;
      }

      if($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time < $rlt['date_of_journey'] )
      {
      $rlt['status_company'] = 'Approved';
      $rlt['status_tv'] = 'Assigned';
      $f2 = 1;
      }

      if($f2 == 1)
      {
      if($status_auth_taxivaxi == '0')
      $rlt['is_cancel_allowed'] = 1;
      else
      $rlt['is_cancel_allowed'] = 0;

      array_push($result, $rlt);
      }
      }
      elseif($type == '3') //Old Bookings
      {
      $f3 = 0;

      if($status_spoc == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time >= $pk_plus_24)
      {
      $rlt['status_company'] = 'Approval Pending';
      $rlt['status_tv'] = 'NA';
      $f3 = 1;
      }

      if($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24)
      {
      $rlt['status_company'] = 'Approved';
      $rlt['status_tv'] = 'Pending';
      $f3 = 1;
      }

      if($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24)
      {
      $rlt['status_company'] = 'Approved';
      $rlt['status_tv'] = 'Accepted';
      $f3 = 1;
      }

      if($status_spoc == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $bk_time )
      {
      $rlt['status_company'] = 'Approved';
      $rlt['status_tv'] = 'Assigned';
      $f3 = 1;
      }

      if($f3 == 1)
      {
      $rlt['is_cancel_allowed'] = 0;
      array_push($result, $rlt);
      }
      }
      elseif($type == '4') //Rejected Bookings
      {
      $f4 = 0;

      if($status_spoc == '2')
      {
      $rlt['status_company'] = 'Cancelled | SPOC';
      $rlt['status_tv'] = 'NA';
      $f4 = 1;
      }

      if($status_auth1 == '2' || $status_auth2 == '2')
      {
      $rlt['status_company'] = 'Cancelled | Approver';
      $rlt['status_tv'] = 'NA';
      $f4 = 1;
      }

      if($status_auth_taxivaxi == '2')
      {
      $rlt['status_company'] = 'Approved';
      $rlt['status_tv'] = 'Cancelled | TaxiVaxi';
      $f4 = 1;
      }

      if($f4 == 1)
      {
      $rlt['is_cancel_allowed'] = 0;
      array_push($result, $rlt);
      }
      }
      }

      if(count($result) > 0)
      {
      $result = array('access_token'=> $token_id,'Bookings'    =>$result);
      $success = array('success' => "1","error"   => "","response"=> $result);
      $this->response($this->json($success), 200);
      }
      else
      {
      $response = array('success'=> "0",'error'  => 'No Result Found');
      $this->response($this->json($response),200);
      }
      }
      else
      {
      $response = array('success'=> "0",'error'  => 'No Result Found','id'     => $employee_id);
      $this->response($this->json($response),200);
      }
      }
      catch(Exception $e){
      $response = array('success'=> "0",'error'  => $e->getMessage());
      $this->response($this->json($response),200);
      }
      } */

    private function getAllSpocBusBookings() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token_id);

        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id, b.reference_no, b.pickup_city, b.drop_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi, b.status_spoc `status_user`, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, u.user_name, u.user_contact, i.created `invoice_created`
						from bus_bookings `b`
						left join bus_invoice `i` on b.invoice_id = i.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.user_id = '$spoc_id'";

            switch ($booking_type) {
                case 'current': {
                        $query .= " AND (b.date_of_journey BETWEEN NOW() AND DATE_ADD(b.date_of_journey, INTERVAL 24 HOUR)) AND (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3)";
                        break;
                    }
                case 'upcoming': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.date_of_journey < DATE_ADD(NOW(), INTERVAL 24 HOUR) AND (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }

            $query2 = $query . " ORDER BY b.id desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.id desc LIMIT $limit_from,10";

            $result = array();

            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['is_cancel_allowed'] = '0';
                    $booking_id = $rlt['id'];

                    // $rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
                    // $rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
                    // $rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));

                    $sql2 = mysqli_query($this->db, "SELECT p.*, pb.seat_no from people `p` inner join people_bus_bookings `pb` ON p.id = pb.people_id where pb.booking_id = '$booking_id'");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;

                    $rlt['taxivaxi_contact'] = TAXIVAXI_BUS_TRN_NUMBER;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    if ($booking_type == 'upcoming' && $status_auth_taxivaxi == '0')
                        $rlt['is_cancel_allowed'] = 1;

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
                $response = array('success' => "0", 'error' => 'No Result Found', 'spoc_id' => $spoc_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function addBusBooking() {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $spoc_id = $this->checkSpoc($token_id);
        $admin_id = intval($this->_request['admin_id']);
        $group_id = intval($this->_request['group_id']);
        $subgroup_id = intval($this->_request['subgroup_id']);
        $has_single_employee = intval($this->_request['has_single_employee']);
        $no_of_seats = 1;
        if ($this->_request['no_of_seats']) {
            $no_of_seats = intval($this->_request['no_of_seats']);
        }
        $ass_code = $this->_request['ass_code'];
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
        $preferred_bus = '';
        if($this->_request['preferred_bus'])
            $preferred_bus = $this->_request['preferred_bus'];
        

        $i = 1;
        $a_id = array();
        $a_contact = array();
        $a_age = array();
        $a_gender = array();
        $a_id_proof_type = array();
        $a_id_proof_no = array();
        
        $oes = array();

        if ($has_single_employee == '1') {
            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' LIMIT 1");
            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
            array_push($a_id, $rltp['id']);
            array_push($a_contact, $rltp['people_contact']);
            array_push($a_age, $rltp['age']);
            array_push($a_gender, $rltp['gender']);
            array_push($a_id_proof_type, $rltp['id_proof_type']);
            array_push($a_id_proof_no, $rltp['id_proof_no']);
            $oes[] = $rltp;
        } else {
            for ($i; $i <= (int) $no_of_seats; $i++) {
                $eid = $this->_request['employee_id_' . $i];
                array_push($a_id, $this->_request['employee_id_' . $i]);
                array_push($a_contact, $this->_request['employee_contact_' . $i]);
                array_push($a_age, $this->_request['age_' . $i]);
                array_push($a_gender, $this->_request['gender_' . $i]);
                array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);
                array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);
                $sqlp = mysqli_query($this->db, "SELECT * from people where id = '$eid' LIMIT 1");
                $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                $oes[] = $rltp;
            }
        }
        
        $people_id = $oes['id'];

        if (strtotime($pickup_datetime_to) < strtotime($pickup_datetime_from)) {
            $response = array('success' => "0", 'error' => 'Please select proper date range. To Datetime cannot be less than From Datetime');
            $this->response($this->json($response), 200);
        }

        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];

        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';
            
        if ($has_auth_level == '1') {
            $auth_1_status = '0';
            $auth_2_status = '0';
            $auth_accept_timing = '0000-00-00 00:00:00';
        } else {
            $auth_1_status = '1';
            $auth_2_status = '0';
            $auth_accept_timing = date();
        }

        $query = "INSERT into bus_bookings (admin_id, group_id, subgroup_id,
		people_id, user_id, pickup_city, drop_city, gender, preferred_bus,
		time_range,date_of_journey,age, id_proof_type, id_proof_no, bus_type_priority_1, bus_type_priority_2, bus_type_priority_3,
		boarding_point, no_of_seats,
		assessment_code, reason_of_booking,
		booking_datetime, created, modified,
		status_auth1, status_auth2,assessment_city) values ('$admin_id', '$group_id', '$subgroup_id',
		'$people_id', '$spoc_id', '$pickup_city', '$drop_city', 'Male', '$preferred_bus',
		'$time_range','$date_of_journey','25', 'Aadhaar Card','NA', '$bus_type_priority_1', '$bus_type_priority_2', '$bus_type_priority_3','$boarding_point', $no_of_seats,'$ass_code', '$reason_booking',now(), now(), now(),
		'$auth_1_status', '$auth_2_status','$assessment_city')";

        if (!mysqli_query($this->db, $query)) {
            // echo("Error description: " . mysqli_error($con));
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        $cq = mysqli_query($this->db, "SELECT corporate_code FROM admins where id='$admin_id'");
        $cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);
        $corporate_code = $cqr['corporate_code'];
        $reference_no = "TV" . $corporate_code . "BUS" . $booking_id;
        try 
        {
            foreach($oes as $oe) {
                $eid = $oe['id'];
                $q = "INSERT into people_bus_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q);
            }
            
            $query = "UPDATE bus_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

        $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email from bus_bookings `b` inner join users `u` on b.user_id = u.id where b.id = '$booking_id'");
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        } else {
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }
        $sql = mysqli_query($this->db, "SELECT * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = " . $booking_details['subgroup_id'] . ")");
        if (mysqli_num_rows($sql) > 0) {
            $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $booking_details['approver1_contact'] = $approver1['contact_no'];
            $booking_details['approver1_name'] = $approver1['name'];
            $booking_details['approver1_email'] = $approver1['email'];
            $booking_details['approver1_cid'] = $approver1['cid'];
            $booking_details['approver1_regid'] = $approver1['fcm_regid'];
        }
        $sql = mysqli_query($this->db, "SELECT * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");
        if (mysqli_num_rows($sql) > 0) {
            $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $booking_details['approver2_contact'] = $approver2['contact_no'];
            $booking_details['approver2_name'] = $approver2['name'];
            $booking_details['approver2_email'] = $approver2['email'];
            $booking_details['approver2_cid'] = $approver2['cid'];
            $booking_details['approver2_regid'] = $approver2['fcm_regid'];
        }
        $booking_details['booking_id'] = $booking_details['reference_no'];
        $ref_no = $booking_details['reference_no'];

       
        //Communication to Spoc
        if($has_single_employee == '0')
        {
            $mail_body = busBookingCreatedToSPOC($booking_details, $oes);
            sendEmail($booking_details['email'], "New Bus Booking | $ref_no", $mail_body,'bus-train@cotrav.co');
        }
        //Email to Employee
        //Send Email to Employees
        foreach ($oes as $oe) {
            $mail_body = busBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
            sendEmail($oe['people_email'], "New Bus Booking | $ref_no", $mail_body,'bus-train@cotrav.co');
        }

        //sms / email to approvers
        if ($has_auth_level == '1') {
            //Communication to Approver 1
            $mail_body = busBookingCreatedToApprover($booking_details, $oes);
            sendEmail($booking_details['approver1_email'], "New Bus Booking | $ref_no | Need Approval", $mail_body,'bus-train@cotrav.co');
            //Communication to Approver 2

            $mail_body = busBookingCreatedToApprover($booking_details, $oes);
            sendEmail($booking_details['approver2_email'], "New Bus Booking | $ref_no | Pending for Approval", $mail_body,'bus-train@cotrav.co');

            $m = "Dear " . $booking_details['approver2_name'] . ",\n\nWe have received a bus booking with id " . $booking_details['reference_no'] . ".\nWe request you to take appropriate action on the same.\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
            sendSMS($booking_details['approver2_contact'], $m);

            $m = "Dear " . $booking_details['approver1_name'] . ",\n\nWe have received a bus booking with id " . $booking_details['reference_no'] . ".\nWe request you to take appropriate action on the same.\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

            sendSMS($booking_details['approver1_contact'], $m);

            //Send Notification
            $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['user_name'], "pickup_time" => date('d M Y H:i', strtotime($date_of_journey)), "pickup_from" => $pickup_city, "drop_to" => $drop_city, "type" => "bus");
            $fcm = new FCM();
            $fcm->send_notification($booking_details['approver1_regid'], $notification_data);
            $fcm->send_notification($booking_details['approver2_regid'], $notification_data);
        } else {
            //sms to employee
            foreach ($oes as $oe) 
            {
                $m = "Dear " . $oe['people_name'] . ",\n\nYour Bus Booking is created.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . date('d M Y H:i', strtotime($booking_details['date_of_journey'])) . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($oe['people_contact'], $m);
            }
        }

        //sms to spoc
        $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is created and sent for approval.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
        //sendESMS($booking_details['user_contact'], $m);
        //sms to taxivaxi
        $m = "New Bus Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi";
        //sendESMS('9990045853', $m);

        if ($has_auth_level != '1') {
            //sms / email to TaxiVaxi
            //$m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
            $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
            sendEmail(TAXIVAXI_BUS_TRAIN_EMAILS, "New Bus Booking - " . $booking_details['reference_no'], $m,'bus-train@cotrav.co');
        }

        //sms to Vinod
        //sendESMS('9990045953', $m);
        $result = array('access_token' => $token_id, 'BookingId' => $reference_no, 'Message' => 'Booking Added Successfully');
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    private function getAllSpocBusInvoices() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $employee_id = $this->checkSpoc($token_id);
        try {
            $sql;
            if ($type != 3) {
                $sql = mysqli_query($this->db, "SELECT
					b.*,
					i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled,
					p.people_cid `user_cid`, p.people_name `user_name`,
					a.corporate_code
					from bus_bookings `b`
					left join bus_invoice `i` on b.invoice_id = i.id
					left join people `p` on b.people_id = p.id
					left join admins `a` on b.admin_id=a.id
					where b.is_invoice = 1  and b.user_id = '$employee_id' and i.status = '$type'
					order by b.id desc");
            } else {
                $sql = mysqli_query($this->db, "SELECT
					b.*,
					i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,
					u.user_cid, u.user_name,
					a.corporate_code
					from bus_bookings `b`
					left join bus_invoice `i` on b.invoice_id = i.id
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id=a.id
					where b.is_invoice = 1  and b.user_id = '$employee_id' and ((i.status = '3') or (i.status = '1' and i.previous_status = '3') or (i.status = '1' and i.previous_status = '7') or (i.status=7))
					order by b.id desc");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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

    private function viewBusBookingTaxivaxi() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT b.*,i.ticket,
				u.user_name, u.email `user_email`, u.user_contact
				from bus_bookings `b`
				left join users `u` on b.user_id = u.id
				left join bus_invoice `i` on b.invoice_id = i.id
				where  b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                // $result['date_of_journey'] = date('d M Y - H:i', strtotime($result['date_of_journey']));
                // $result['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($result['pickup_datetime_taxivaxi']));
                // $result['booking_datetime'] = date('d M Y - H:i', strtotime($result['booking_datetime']));
                // $result['auth_accept_time'] = date('d M Y - H:i', strtotime($result['auth_accept_time']));

                $result['taxivaxi_contact'] = TAXIVAXI_BUS_TRN_NUMBER;
                $invoice_id = $result['invoice_id'];

                if ($result['status_spoc'] == '2')
                    $result['status'] = "Cancelled";
                elseif ($result['status_spoc'] == '1') {
                    if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                        if (time() > strtotime($result['date_of_journey']))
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

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT
					p.people_name, p.people_email, p.people_cid, p.people_contact, pb.seat_no
					from people `p`
					left join people_bus_bookings `pb` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

                $result2 = array();
                if ($invoice_id) {
                    $sql2 = mysqli_query($this->db, "SELECT *
						from bus_invoice
						where id = '$invoice_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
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
				td.*, ub.user_id `spoc_id`, b.tour_type, b.rate_id, b.days, b.pickup_datetime, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, r.hours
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

                    if ($current_time > $rlt['pickup_datetime'] && $current_time < $bk_time && $rlt['status_user'] == '1' && $rlt['status_auth1'] != 2 && $rlt['status_auth2'] != 2 && $rlt['status_auth_taxivaxi'] != 2)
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

    private function authoneHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        try {
            $query = "CALL `authoneHome`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array('access_token' => $token, 'TotalBookings' => $total_bookings);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function authtwoHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);

        try {
            $query = "CALL `authtwoHome`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array('access_token' => $token, 'TotalBookings' => $total_bookings);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllAuthoneBusBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id, b.reference_no, b.pickup_city, b.drop_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi,u.email `user_email`, u.user_name, u.user_contact, b.status_spoc `status_user`, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, b.assessment_code, b.reason_of_booking, i.created `invoice_created`, b.booking_datetime, b.auth_accept_time
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id
						left join bus_invoice `i` on b.invoice_id = i.id
						where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.date_of_journey < NOW() AND (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }

            $query2 = $query . " ORDER BY b.id desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.id desc LIMIT $limit_from,10";

            //echo $query;
            $result = array();

            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
                    $rlt['auth_accept_time'] = date('d M Y - H:i', strtotime($rlt['auth_accept_time']));
                    $rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
                    $rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));

                    $sql2 = mysqli_query($this->db, "SELECT * from people where id in (SELECT people_id from people_bus_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    $rlt['taxivaxi_contact'] = TAXIVAXI_BUS_TRN_NUMBER;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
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

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    $rlt['booking_type'] = $booking_type;
                    array_push($result, $rlt);
                }
            }


            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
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

    private function acceptAuthoneBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        
        $has_single_employee = 0;
        try {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '1', auth_accept_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, u.has_single_employee from bus_bookings `b` inner join users `u` on b.user_id = u.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $has_single_employee = $booking_details['has_single_employee'];
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }
                
                $oes = array();
                $sql = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` ON p.id = pb.people_id where pb.booking_id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) 
                {
                    while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
                       $oes[] = $rlt;
                }
                
                
                $booking_details['People'] = $oes;

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                
                //$response = array('success' => "0", 'error' => $oes);
                //$this->response($this->json($response), 200);

                //Initiate FCM for Notification
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['user_name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['date_of_journey'])), "pickup_from" => $booking_details['pickup_city'], "drop_to" => $booking_details['drop_city'], "type" => "bus", "ContentHead" => 'Bus Booking Approved', "ContentTitle" => 'Bus Booking ' . $booking_details['reference_no'] . ' Approved', 'ContentText' => 'Your Bus Booking ' . $booking_details['reference_no'] . ' is Approved');
                $fcm = new FCM();
                
                if($has_single_employee == 0) //If Employee is SPOC, do not send this communication to SPOC, else send communication to SPOC
                {
                    //Email to spoc
                    $mail_body = busBookingApproved($booking_details, $oes, 'spoc', $oe_name = '');
                    sendEmail($booking_details['email'], "$ref_no | Bus Booking Approved", $mail_body,'bus-train@cotrav.co');
                    
                    $fcm->send_notification($booking_details['spoc_regid'], $notification_data, 'spoc');
                    
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . "\n\nYour Booking ID " . $booking_details['reference_no'] . " has been approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    sendSMS($booking_details['user_contact'], $m);
                }
                
                //Send Email and SMS to every passenger
                foreach($oes as $oe)
                {
                    $mail_body = busBookingApproved($booking_details, $oes, 'employee', $oe['people_name']);
                    sendEmail($oe['people_email'], "$ref_no | Bus Booking Approved", $mail_body,'bus-train@cotrav.co');
                    
                    $fcm->send_notification($oe['fcm_regid'], $notification_data, 'employee');
                    
                    //SMS to passenger
                    $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['people_contact'], $m);
                }

             
               
                $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                sendEmail(TAXIVAXI_BUS_TRAIN_EMAILS, "New Bus Booking | " . $booking_details['reference_no'], $m,'bus-train@cotrav.co');

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Approved Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Booking Could Not be Approved');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function acceptAuthtwoBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        
        $has_single_employee = 0;
        try {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth2 = '1', auth_accept_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, u.has_single_employee from bus_bookings `b` inner join users `u` on b.user_id = u.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $has_single_employee = $booking_details['has_single_employee'];
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }
                
                $oes = array();
                $sql = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` ON p.id = pb.people_id where pb.booking_id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) 
                {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $oes[] = $rlt;
                }
                
                $booking_details['People'] = $oes;

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];

                //Initiate FCM for Notification
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['user_name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['date_of_journey'])), "pickup_from" => $booking_details['pickup_city'], "drop_to" => $booking_details['drop_city'], "type" => "bus", "ContentHead" => 'Bus Booking Approved', "ContentTitle" => 'Bus Booking ' . $booking_details['reference_no'] . ' Approved', 'ContentText' => 'Your Bus Booking ' . $booking_details['reference_no'] . ' is Approved');
                $fcm = new FCM();
                
                if($has_single_employee == 0) //If Employee is SPOC, do not send this communication to SPOC, else send communication to SPOC
                {
                    //Email to spoc
                    $mail_body = busBookingApproved($booking_details, $oes, 'spoc', $oe_name = '');
                    sendEmail($booking_details['email'], "$ref_no | Bus Booking Approved", $mail_body,'bus-train@cotrav.co');
                    
                    $fcm->send_notification($booking_details['spoc_regid'], $notification_data, 'spoc');
                    
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . "\n\nYour Booking ID " . $booking_details['reference_no'] . " has been approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    sendSMS($booking_details['user_contact'], $m);
                }
                
                //Send Email and SMS to every passenger
                foreach($oes as $oe)
                {
                    $mail_body = busBookingApproved($booking_details, $oes, 'employee', $oe['people_name']);
                    sendEmail($oe['people_email'], "$ref_no | Bus Booking Approved", $mail_body,'bus-train@cotrav.co');
                    
                    $fcm->send_notification($oe['fcm_regid'], $notification_data, 'employee');
                    
                    //SMS to passenger
                    $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['people_contact'], $m);
                }

             
               
                $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                sendEmail(TAXIVAXI_BUS_TRAIN_EMAILS, "New Bus Booking | " . $booking_details['reference_no'], $m,'bus-train@cotrav.co');

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Approved Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Booking Could Not be Approved');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectAuthoneBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = $this->_request['reason_cancel'];
        try {
            $sql = mysqli_query($this->db, "SELECT id from bus_bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, p.people_cid,p.people_name,p.people_email,p.people_contact, p.fcm_regid `employee_regid` from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = (select authenticater_id from `groups` where id = " . $booking_details['group_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];

                $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';

                //Email to spoc
                $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                sendEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body,'bus-train@cotrav.co');

                //SMS to Spoc
                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['user_contact'], $m);

                //SMS to Approver 1
                $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                //sendESMS($booking_details['approver1_contact'], $m);
                //Send Notification
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['user_name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['date_of_journey'])), "pickup_from" => $booking_details['pickup_city'], "drop_to" => $booking_details['drop_city'], "type" => "bus", "ContentHead" => 'Bus Booking Rejected', "ContentTitle" => 'Bus Booking ' . $booking_details['reference_no'] . ' Rejected', 'ContentText' => 'Your Bus Booking ' . $booking_details['reference_no'] . ' is Rejected By Approver');
                $fcm = new FCM();
                $fcm->send_notification($booking_details['employee_regid'], $notification_data, 'employee');
                $fcm->send_notification($booking_details['spoc_regid'], $notification_data, 'spoc');

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllAuthtwoBusBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id, b.reference_no, b.pickup_city, b.drop_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi,u.email `user_email`, u.user_name, u.user_contact, b.status_spoc `status_user`, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, b.assessment_code, b.reason_of_booking, i.created `invoice_created`, b.booking_datetime, b.auth_accept_time
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id
						left join bus_invoice `i` on b.invoice_id = i.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.date_of_journey < NOW() AND (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
            }

            $query2 = $query . " ORDER BY b.id desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.id desc LIMIT $limit_from,10";

            //echo $query;
            $result = array();

            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
                    $rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
                    $rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));

                    $sql2 = mysqli_query($this->db, "SELECT * from people where id in (SELECT people_id from people_bus_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    }
                    $rlt['People'] = $employee_details;
                    $rlt['taxivaxi_contact'] = TAXIVAXI_BUS_TRN_NUMBER;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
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

                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    $rlt['booking_type'] = $booking_type;
                    array_push($result, $rlt);
                }
            }


            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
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

    private function rejectAuthtwoBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        } else {
            $reason = '';
        }

        try {
            $sql = mysqli_query($this->db, "SELECT id from bus_bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_reg_id `spoc_regid`, p.people_cid,p.people_name,p.people_email,p.people_contact, p.fcm_regid `employee_regid` from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join people `p` on b.people_id = p.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }

                $sql = mysqli_query($this->db, "select * from group_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $approver2 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver2_contact'] = $approver2['contact_no'];
                    $booking_details['approver2_name'] = $approver2['name'];
                    $booking_details['approver2_email'] = $approver2['email'];
                    $booking_details['approver2_cid'] = $approver2['cid'];
                }

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = " . $booking_details['subgroup_id'] . ")");

                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];

                $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';

                //Email to spoc
                $mail_body = busBookingRejected($booking_details, $user_details, $employee_details, 'spoc');
                sendEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body,'bus-train@cotrav.co');
                //Email to Employee
                $mail_body = busBookingRejected($booking_details, $user_details, $employee_details, 'oe');
                sendEmail($booking_details['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body,'bus-train@cotrav.co');

                //SMS to Spoc
                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['user_contact'], $m);

                //SMS to Approver 1
                $m = "Dear " . $booking_details['approver2_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                sendESMS($booking_details['approver2_contact'], $m);

                //Send Notification
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['user_name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['date_of_journey'])), "pickup_from" => $booking_details['pickup_city'], "drop_to" => $booking_details['drop_city'], "type" => "bus", "ContentHead" => 'Bus Booking Rejected', "ContentTitle" => 'Bus Booking ' . $booking_details['reference_no'] . ' Rejected', 'ContentText' => 'Your Bus Booking ' . $booking_details['reference_no'] . ' is Rejected By Approver');
                $fcm = new FCM();
                $fcm->send_notification($booking_details['employee_regid'], $notification_data, 'employee');
                $fcm->send_notification($booking_details['spoc_regid'], $notification_data, 'spoc');

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function taxiTcsEmployeeBySpoc() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkSpoc($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT * from users where id = '$spoc_id' LIMIT 1");
            $rlt1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $admin_id = $rlt1['admin_id'];
            $has_single_employee = $rlt1['has_single_employee'];

            $query = "SELECT p.id, tte.people_cid, tte.people_name, tte.people_email, tte.people_contact, tte.home_city, tte.admin_id, tte.group_id, tte.subgroup_id, tte.user_id, tte.age, tte.gender, tte.fcm_regid, tte.date_of_birth  from tcs_taxi_employees `tte` inner join people `p` on p.people_email = tte.people_email and p.admin_id = tte.admin_id where tte.user_id = '$spoc_id' and tte.is_active = 1 order by people_name";
            //$query = "SELECT * from tcs_taxi_employees where admin_id = '$admin_id' and is_active = 1 order by people_name";



            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Spoc' => $rlt1, 'People' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id, 'Spoc' => $rlt1);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function authoneForgot() {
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

                    $sql = mysqli_query($this->db, "SELECT * from subgroup_authenticater where email = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];
                        $user_password = $result['password'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "UPDATE subgroup_authenticater set old_password = '$user_password' where email = '$username'");
                        mysqli_query($this->db, "UPDATE subgroup_authenticater set password = '$enc_pwd' where email = '$username'");

                        $details['name'] = $result['name'];
                        $details['password'] = $password;

                        $mail_body = forgotPasswordMail($details);
                        sendEmail($result['email'], "Password Reset!!", $mail_body,'bookings@cotrav.co');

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
                            'error' => "Not such Email exisis with us!!"
                        );
                        $this->response($this->json($response), 200);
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

    private function authtwoForgot() {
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

                    $sql = mysqli_query($this->db, "SELECT * from group_authenticater where email = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];
                        $user_password = $result['password'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "UPDATE group_authenticater set old_password = '$user_password' where email = '$username'");
                        mysqli_query($this->db, "UPDATE group_authenticater set password = '$enc_pwd' where email = '$username'");

                        $details['name'] = $result['name'];
                        $details['password'] = $password;

                        $mail_body = forgotPasswordMail($details);
                        sendEmail($result['email'], "Password Reset!!", $mail_body,'bookings@cotrav.co');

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
                            'error' => "Not such Email exisis with us!!"
                        );
                        $this->response($this->json($response), 200);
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

    private function spocForgot() {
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

                    $sql = mysqli_query($this->db, "SELECT * from users where username = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];
                        $user_password = $result['password'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "UPDATE users set old_password = '$user_password' where username = '$username'");
                        mysqli_query($this->db, "UPDATE users set password = '$enc_pwd' where username = '$username'");

                        $details['name'] = $result['user_name'];
                        $details['password'] = $password;

                        $mail_body = forgotPasswordMail($details);
                        sendEmail($result['email'], "Password Reset!!", $mail_body,'bookings@cotrav.co');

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
                            'error' => "Not such Email exisis with us!!"
                        );
                        $this->response($this->json($response), 200);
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

    public function checkSpoc($token_id) {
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

    //Get SPOC Bookings Broad View
    private function spocHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkSpoc($token_id);

        try {
            $query = "CALL `spocBookingsCount`($auth_id)";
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

            //$result = array('access_token' => $token_id,'Bookings'=>$result, 'Amount' => $result2, 'BusBookings' => $result3, 'BusAmount' => $result4, 'TrainBookings' => $train_bookings, 'TrainAmount' => $train_invoices,  'HotelBookings' => $hotel_bookings, 'HotelAmount' => $hotel_invoices);

            $result = array('access_token' => $token_id, 'TotalBookings' => $total_bookings, 'UpcomingBookings' => $upcoming_bookings, 'TomorrowBookings' => $tomorrow_bookings, 'PendingApprovalBookings' => $pending_bookings, "PendingInvoice" => $invoice_pending);

            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Get Employee Bookings Broad View
    private function employeeHome() {
        $token_id = $this->_request['access_token'];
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

            //$result = array('access_token' => $token_id,'Bookings'=>$result, 'Amount' => $result2, 'BusBookings' => $result3, 'BusAmount' => $result4, 'TrainBookings' => $train_bookings, 'TrainAmount' => $train_invoices,  'HotelBookings' => $hotel_bookings, 'HotelAmount' => $hotel_invoices);

            $result = array('access_token' => $token_id, 'TotalBookings' => $total_bookings, 'UpcomingBookings' => $upcoming_bookings, 'TomorrowBookings' => $tomorrow_bookings, 'PendingApprovalBookings' => $pending_bookings, "PendingInvoice" => $invoice_pending);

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
    
    private function getAllPeople() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];

        $auth_id = 0;

        if ($user_type == 'spoc') 
        {
            $auth_id = $this->checkSpoc($token_id);
        } 
        elseif ($user_type == 'approver1') 
        {
            $auth_id = $this->checkAuthone($token_id);
        }
        elseif ($user_type == 'approver2') 
        {
            $auth_id = $this->checkAuthtwo($token_id);
        }
        else 
        {
            $admin = $this->checkAdmin($token_id);
            $auth_id = $admin['admin_id'];
        }
        $is_download = 0;
        
        try {
            $query = "SELECT p.*,g.group_name,sg.subgroup_name,s.user_name `spoc_name` 
					from people `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id";
            if ($user_type == 'spoc')
                $query .= " where p.user_id = '$auth_id' and p.people_name != '' and p.is_active = '1' ORDER BY p.people_name";
            else
                $query .= " where p.admin_id ='$auth_id' and p.people_name != '' ORDER BY p.people_name";

            
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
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
                    $rlt2['Band'] = $rlt['band'];
                    $rlt2['Reporting Manager'] = $rlt['reporting_manager_name'];
                    $rlt2['Home Location'] = $rlt['home_city'];

                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }

               

                $result = array('access_token' => $token_id,'People' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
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

}

// Initiiate Library
$api = new API;
$api->processApi();
?>
