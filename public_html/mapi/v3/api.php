<?php
ini_set('display_errors', '1');
error_reporting(E_ERROR | E_PARSE);
include "common.php";
include "mail_templates.php";
// include "ct_mail_templates.php";
include "updated_ct_mail_templates.php";
require_once("db.php");
include "FCM.php";
require_once("Rest.inc.php");
//require_once('phpMailer/class.phpmailer.php');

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
            $sql = array();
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
            $sql = array();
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
                    $query = "";
                    if ($auth_type == '1' || $auth_type == 'Approver 1')
                        $query = "UPDATE subgroup_authenticater set password = md5('$new_password') WHERE id = $auth_id";
                    elseif ($auth_type == '2' || $auth_type == 'Approver 2')
                        $query = "UPDATE group_authenticater set password = md5('$new_password') WHERE id = $auth_id";
                    mysqli_query($this->db, $query);
                    $result = array('user_id' => $auth_id, 'message' => 'Password Changed Successfully');
                    $result = array('access_token' => $token_id, 'user' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } catch (Exception $e) {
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
                } catch (Exception $e) {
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
            $sql = array();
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.departure_date >= NOW())
                        AND b.status_spoc = 1 AND b.status_employee = 1 AND b.status_approver IN (0,4) AND b.status_auth_taxivaxi != 2 order by b.booking_datetime desc";
            } else if($user == "approver2") {
                $query = "SELECT b.reference_no,b.booking_datetime from flight_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') AND b.departure_date >= NOW())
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_assign = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_user = 1 AND b.status_employee = 1 AND b.pickup_datetime >= NOW())
						order by b.booking_date desc";
            } else if($user == "approver2") {
                $query1 = "SELECT b.reference_no,b.booking_date from bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_assign = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_user = 1 AND b.status_employee = 1 AND b.pickup_datetime >= NOW())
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey >= NOW())
						order by b.booking_datetime desc"; 
            } else if($user == "approver2") {
                $query2 = "SELECT b.reference_no,b.booking_datetime from bus_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey >= NOW())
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.arrival_datetime >= NOW())
						order by b.booking_date desc";
            } else if($user == "approver2") {
                $query3 = "SELECT b.reference_no,b.booking_date from hotel_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.arrival_datetime >= NOW())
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey >= NOW())
						order by b.booking_datetime desc";
            } else if($user == "approver2") {
                $query4 = "SELECT b.reference_no,b.booking_datetime from train_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey >= NOW())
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
                $rlt2['booking_date'] = $booking_date;

                $pickup_datetime = $rlt['date_of_journey'];
                $timestamp = strtotime($pickup_datetime);
                $nice_pdate = date('d M Y - h:i A', $timestamp);
                $rlt2['pickup_datetime'] = $pickup_datetime;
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
            $query = "SELECT b.id,b.created_type, b.reference_no, b.tour_type, b.pickup_location, b.pickup_datetime, b.booking_date, tt.name `taxi_type_name`, b.driver_name, b.driver_contact, b.taxi_reg_no, b.taxi_model_name, tm.name `taxi_model_local`, b.reason_booking, b.approved_date, u.user_name, u.user_contact, u.email `user_email`, b.status_user, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, i.created `invoice_created`, b.drop_location, b.drop_city_name, b.ass_code `assessment_code`
            from bookings `b`
            left join taxi_types `tt` on tt.id = b.taxi_type_id
            left join taxi_models `tm` on tm.id = b.taxi_model_id
            left join user_bookings `ub` on ub.booking_id = b.id
            left join users `u` on ub.user_id = u.id
            left join invoice `i` on b.invoice_id = i.id
            where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.pickup_datetime < NOW() AND (b.status_user != 2 and b.status_employee != 2  AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_user = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
                case 'new': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                default:
                {
                    $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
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
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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
    
    
    private function getAllAdminTaxiBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id,b.created_type, b.reference_no, b.tour_type, b.pickup_location, b.pickup_datetime, b.booking_date, tt.name `taxi_type_name`, b.driver_name, b.driver_contact, b.taxi_reg_no, b.taxi_model_name, tm.name `taxi_model_local`, b.reason_booking, b.approved_date, u.user_name, u.user_contact, u.email `user_email`, b.status_user, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, i.created `invoice_created`, b.drop_location, b.drop_city_name, b.ass_code `assessment_code`
            from bookings `b`
            left join taxi_types `tt` on tt.id = b.taxi_type_id
            left join taxi_models `tm` on tm.id = b.taxi_model_id
            left join user_bookings `ub` on ub.booking_id = b.id
            left join users `u` on ub.user_id = u.id
            left join invoice `i` on b.invoice_id = i.id
            where b.admin_id = '$admin_id'";
            
            

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.pickup_datetime < NOW() AND (b.status_user != 2 and b.status_employee != 2  AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_user = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
                case 'new': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                default:
                {
                    $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                    break;
                }
            }

            $query2 = $query . " ORDER BY b.id desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.id desc LIMIT $limit_from,10";

            // echo $query;die;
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
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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
                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`, c.name `pickup_city`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,b.ass_code
                FROM bookings `b` 
                LEFT JOIN cities `c` ON c.id = b.city_id
                LEFT JOIN rates `r` ON b.rate_id = r.id 
                LEFT JOIN taxi_types `tt` ON b.taxi_type_id = tt.id 
                LEFT JOIN admins `a` on b.admin_id = a.id
				LEFT JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id 
                WHERE b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                //Generete common varialble for email
                $is_whatsapp_sent = $resulta['is_whatsapp_sent'];

                $is_sms_sent = $resulta['is_sms_sent'];

                $booking_details['ass_code'] = $resulta['ass_code'];

                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                $booking_details['pickup_city'] = $resultb['pickup_city'];
                $sms_sender_id = $resultb['sms_sender_id'];
                $admin_id = $resultb['admin_id'];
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
                $booking_details['email_approve_1'] = $resulta['email_approve_1'];
                $booking_details['email_approver_2'] = $resulta['email_approver_2'];
                $booking_details['booking_id'] = $booking_details['reference_no'];

                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>TaxiVaxi";
                   $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS, "New Taxi Booking - " . $booking_details['reference_no'], $mail_body,"", "cab@cotrav.co","","","");
                }

                // Communicate to Taxivaxi

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);

                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS,$booking_details['reference_no'] . " | New Taxi Booking ", $mail_body,"", "cab@cotrav.co","","","");

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $email_content_details = $this->getEmailContentData($admin_id);

                //     $mail_body = ctbookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details,$email_content_details);

                //     sendCotravEmail("cab@cotrav.co", $booking_details['reference_no'] . " | New Taxi Booking ", $mail_body);

                // }

                foreach($oes as $oe){

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes,'oe', $oe['people_name']);

                        //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);

                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,"", "cab@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingApproved($booking_details,$booking_details['approver_1'], $user_details, $employee_details, $oes,'oe', $oe['people_name'],$email_content_details);

                        //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
                        
                        $cc = "cab@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['email_approve_1'];

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");

                        }else{

                            $cc .= ','.$email_content_details['cc_emails'];

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");

                        }

                    }

                }

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to Taxivaxi

                    $m = "Dear Admin,\n\nWe have got a booking with id " . $booking_details['reference_no'] . " from " . $company_name . " Portal.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['trip'] . ".\n\nRgrds,\nTaxiVaxi.";

                    sendESMS('9625504125', $m);

                }else if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $ref_no = $booking_details['reference_no'];

                        $dynamicData = ['cab',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('9625504125','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                }

                // Email to spoc

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');

                    //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);

                    $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,"", "cab@cotrav.co","","","");

                }else if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body = cttaxiBookingApprovedSpoc($booking_details,$booking_details['approver_1'], $user_details, $employee_details, $oes, 'spoc',$email_content_details);

                    //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);

                    if(empty($email_content_details['cc_emails']))

                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                }

                // SMS to Spoc

                if ($sms_sender_id == 'TXIVXI') {

                    $template_name = "Taxi Booking Approved Long"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['booking_id'],

                        'pickup_location' => substr($booking_details["pickup_location"],0,29),

                        'time' => $booking_details['pickup_datetime'],

                        'trip_type' => $booking_details['package'],

                        'taxi_type' => $booking_details['car_type'],

                        'number' => $booking_details['taxivaxi_number']

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                }

                // else if($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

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

                // foreach($oes as $oe){

                //     if ($sms_sender_id == 'COTRAV'){

                //         $template_name = "booking_approved"; 

                //         $placeholders = [

                //             'name' => $oe['people_name'],

                //             'reference_no' => $booking_details['booking_id'],

                //         ];

                //         $sms_nodes[] = [

                //             'template_name' => $template_name,

                //             'contact_no' => $oe['people_contact'],

                //             'placeholders' => $placeholders

                //         ];

                //     }

                // }

                if ($sms_sender_id == 'TXIVXI'){

                    // $m = "Dear ".$booking_details['name'].",\n\nTaxi Booking ID ".$booking_details['booking_id']." has been approved.\n\nPickup from ".substr($booking_details["pickup_location"],0,29)." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi";

                    // sendSMS($booking_details['user_contact'], $m);

                    // SMS to Approver 1

                    $m = "Dear " . $booking_details['approver_1'] . ",\n\nBooking with id " . $booking_details['booking_id'] . " has been accepted.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    // sendESMS($resulta['contact_approver_1'], $m);

                }

                //  else if ($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

                //     $placeholders = [

                //         'name' => $booking_details['approver_1'],

                //         'reference_no' => $booking_details['booking_id'],

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $resulta['contact_approver_1'],

                //         'placeholders' => $placeholders

                //     ];

                // }

                // Communicate to all employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                if ($resultb['tour_type'] == '0') {

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        if ($sms_sender_id == 'TXIVXI'){

                            $template_name = "Taxi Booking From SPOC"; 

                            $placeholders = [

                                'name' => $resultt['people_name'],

                                'reference_no' => $booking_details['booking_id'],

                                'from' => $booking_details['name'],

                                'pickup_location' => substr($booking_details["pickup_location"],0,29),

                                'time' => $booking_details['pickup_datetime'],

                                'trip_type' => $booking_details['package'],

                                'taxi_type' => $booking_details['car_type'],

                                'number' => 'SPOC number'

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $resultt['people_contact'],

                                'placeholders' => $placeholders

                            ];

                        }

                        // $m = "Dear " . $resultt['people_name'] . ",\n\nWe have got a booking with id " . $booking_details['booking_id'] . " from " . $booking_details['name'] . " for your travel.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at your SPOC number for any query.\n\nRgrds,\nTaxiVaxi.";

                        // sendESMS($resultt['people_contact'], $m);

                    }

                }

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);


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
                $admin_id = $resultb['admin_id'];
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
					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from user_bookings `b`
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id 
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

                // Communicate to spocs
                  
                if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){

                    if ($sms_sender_id == 'TXIVXI'){
    
                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'spoc');
    
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,"", "cab@cotrav.co","","","");
    
                    }else if ($sms_sender_id == 'COTRAV'){
    
                        $email_content_details = $this->getEmailContentData($admin_id);
    
                        $mail_body = cttaxiBookingRejectedSpoc($booking_details,$booking_details['disapprover_1'] ,$user_details, $employee_details, $oes, 'spoc',$resultt['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))
    
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . "  | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
    
                    }
                }

                // Email to Employees

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);

                         $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,"", "cab@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingRejected($booking_details,$booking_details['disapprover_1'], $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }else{

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to SPOC

                    $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                    // SMS to approver 1

                    $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";

                    // sendESMS($resulta['contact_disapprover_1'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                    $dynamicData = [$user_name,$refno,'Cab',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                // Communicate to all employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);

                 * }

                 */

                // SMS to all Employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $m = "Dear ".$resultt['people_name'].",\n\nYour Booking Id ".$booking_details['reference_no']." has been rejected by ".$booking_details['disapprover_1'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi";

                 * sendESMS('+91'.$resultt['people_contact'], $m);

                 * }

                 */
                 
                

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe["people_name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];
                        
                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                            
                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                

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
            $query = "SELECT b.id,b.created_type, b.reference_no, b.tour_type, b.pickup_location, b.pickup_datetime, b.booking_date, tt.name `taxi_type_name`, b.driver_name, b.driver_contact, b.taxi_reg_no, b.taxi_model_name, tm.name `taxi_model_local`, b.reason_booking, b.approved_date, u.user_name, u.user_contact, u.email `user_email`, b.status_user, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, i.created `invoice_created`, b.drop_location, b.drop_city_name, b.ass_code `assessment_code`
            from bookings `b`
            left join taxi_types `tt` on tt.id = b.taxi_type_id
            left join taxi_models `tm` on tm.id = b.taxi_model_id
            left join user_bookings `ub` on ub.booking_id = b.id
            left join users `u` on ub.user_id = u.id
            left join invoice `i` on b.invoice_id = i.id
            where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2  AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.pickup_datetime < NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_user = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
                        break;
                    }
                case 'new': {
                        $query .= " AND b.pickup_datetime > NOW() AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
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
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth2 = '1', approved_date=now() where id = '$booking_id'");
            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`, c.name `pickup_city`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,b.ass_code
                FROM bookings `b` 
                LEFT JOIN cities `c` ON c.id = b.city_id
                LEFT JOIN rates `r` ON b.rate_id = r.id 
                LEFT JOIN taxi_types `tt` ON b.taxi_type_id = tt.id 
                LEFT JOIN admins `a` on b.admin_id = a.id
				LEFT JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id 
                WHERE b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                //Generete common varialble for email
                $sms_sender_id = $resultb['sms_sender_id'];
                $booking_details['ass_code'] = $resultb['ass_code'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                $booking_details['pickup_city'] = $resultb['pickup_city'];
                $admin_id = $resultb['admin_id'];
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
                $booking_details['email_approve_1'] = $resulta['email_approve_1'];
                $booking_details['email_approver_2'] = $resulta['email_approver_2'];
                $booking_details['booking_id'] = $booking_details['reference_no'];

                 if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);

                    $this->sendAsyncEmail("sendEmail",'corporate.oe@taxivaxi.com',$booking_details['booking_id'] . " | New Taxi Booking ", $mail_body,"", "cab@cotrav.co","","","");

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $email_content_details = $this->getEmailContentData($admin_id);

                //     $mail_body = ctbookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details,$email_content_details);

                //     sendCotravEmail('cab@cotrav.co',$booking_details['booking_id'] . " | New Taxi Booking ", $mail_body);

                // }

                if ($sms_sender_id == 'TXIVXI'){

                    /*

                    * $m = "Dear ".$booking_details['name_'.$i].", we have got the booking from your company for you with id ".$reference_no.", pickup from ".$pickup_location." on ".$nice_pdate." for ".$taxi_model_name.". Driver details shall be shared 4 hrs prior to pickup. Rgrds, TaxiVaxi.";

                    * sendESMS($booking_details['contact_no_'.$i], $m);

                    */

                    /* } */

                    // SMS to Taxivaxi

                    $m = "Dear Admin,\n\nWe have got a booking with id " . $booking_details['reference_no'] . " from " . $company_name . " Portal.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['trip'] . ".\n\nRgrds,\nTaxiVaxi.";

                    sendESMS('9625504125', $m);

                }else if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $ref_no = $booking_details['reference_no'];

                        $dynamicData = ['cab',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('9625504125','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                }

                // Email to spoc

                // $mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);
                
                if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){

                    if ($sms_sender_id == 'TXIVXI'){
    
                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');
    
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,"", "cab@cotrav.co","","","");
    
                    }else if ($sms_sender_id == 'COTRAV'){
    
                        $email_content_details = $this->getEmailContentData($admin_id);
    
                        $mail_body = cttaxiBookingApprovedSpoc($booking_details, $booking_details['approver_2'], $user_details, $employee_details, $oes, 'spoc',$email_content_details);
    
                        if(empty($email_content_details['cc_emails']))
    
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
    
                    }
                }

                // Email to employees

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);

                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,"", "cab@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingApproved($booking_details,$booking_details['approver_2'],  $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);
                        
                        $cc = "cab@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['email_approver_2'];

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }else{

                            $cc .= ','.$email_content_details['cc_emails'];

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");

                        }

                    }

                }

                // SMS to Spoc

                if ($sms_sender_id == 'TXIVXI'){

                    $template_name = "Taxi Booking Approved Long"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['booking_id'],

                        'pickup_location' => $booking_details["pickup_location"],

                        'time' => $booking_details['pickup_datetime'],

                        'trip_type' => $booking_details['package'],

                        'taxi_type' => $booking_details['car_type'],

                        'number' => $booking_details['taxivaxi_number']

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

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

                // foreach($oes as $oe){

                //     if ($sms_sender_id == 'COTRAV'){

                //         $template_name = "booking_approved"; 

                //         $placeholders = [

                //             'name' => $oe['people_name'],

                //             'reference_no' => $booking_details['booking_id'],

                //         ];

                //         $sms_nodes[] = [

                //             'template_name' => $template_name,

                //             'contact_no' => $oe['people_contact'],

                //             'placeholders' => $placeholders

                //         ];

                //     }

                // }

                // $m = "Dear ".$booking_details['name'].",\n\nTaxi Booking ID ".$booking_details['booking_id']." has been approved.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi";

                // sendSMS($booking_details['user_contact'], $m);

                // SMS to Approver 1

                /*

                 * $m = "Dear ".$booking_details['approver_1'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi.";

                 * sendESMS($resulta['contact_approver_1'], $m);

                 */

                // newsmstemplatefunction($sms_nodes,$sms_sender_id);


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
                $admin_id = $resultb['admin_id'];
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
					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from user_bookings `b`
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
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
                
               // Communicate to spoc

                // $mail_body = rejectionByAuthTwoToSpoc($booking_details, $i, $user_details, $employee_details);
                
                if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){

                    if ($sms_sender_id == 'TXIVXI'){
    
                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'spoc');
    
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,"", "cab@cotrav.co","","","");
    
                    }else if ($sms_sender_id == 'COTRAV'){
    
                        $email_content_details = $this->getEmailContentData($admin_id);
    
                        $mail_body = cttaxiBookingRejectedSpoc($booking_details,$booking_details['disapprover_2'], $user_details, $employee_details, $oes, 'spoc',$resultt['user_name'],$email_content_details);
    
                        if(empty($email_content_details['cc_emails']))
    
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
    
                    }
                    
                }

                // Email to Employees

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);

                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,"", "cab@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingRejected($booking_details,$booking_details['disapprover_2'] , $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }else{

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to SPOC

                    $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_2'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                    // SMS to approver 1

                    $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($resulta['contact_disapprover_1'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                    $dynamicData = [$user_name,$refno,'Cab',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                // Communicate to all employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $mail_body = rejectionByAuthTwoToEmployee($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);

                 * }

                 */

                // SMS to all Employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $m = "Dear ".$resultt['people_name'].",\n\nYour Booking Id ".$booking_details['reference_no']." has been rejected by ".$booking_details['disapprover_2'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi";

                 * sendESMS('+91'.$resultt['people_contact'], $m);

                 * }

                 */

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe["people_name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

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
                    $result = array('user_id' => $auth_id, 'message' => 'Password Changed Successfully');
                    $result = array('access_token' => $token_id, 'user' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } catch (Exception $e) {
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
                    $result = array('user_id' => $auth_id, 'message' => 'Password Changed Successfully');
                    $result = array('access_token' => $token_id, 'user' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } catch (Exception $e) {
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

    private function acceptAuthBusBooking($booking_id) 
    {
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

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = (select authenticater_id from subgroups where id = " . $booking_details['subgroup_id'] . ")");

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
                $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no - Booking Accepted By Approver", $mail_body,"", "cab@cotrav.co","","","");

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
            $query = "";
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
                $sqla = array();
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
                $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body,"", "bus-train@cotrav.co","","","");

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
        // $validation_code = '1234';

        if ($people_email == 'vinod@novuslogic.co.in')
            $validation_code = 1496;

        try {
            // Input validations
            if (!empty($people_email)) {
                if (filter_var($people_email, FILTER_VALIDATE_EMAIL)) {
                    $sql = mysqli_query($this->db, "SELECT p.*,u.id spoc_id,sg.id subgroup_id,g.id group_id,a.id admin_id,u.user_cid `spoc_empid`,u.user_name `spoc_name`,u.user_contact `spoc_contact`,u.email `spoc_email`,sg.subgroup_name `subgroup_name`, g.group_name `group_name`, a.corporate_name `company_name`, a.corporate_code,ssi.sender_id `sms_sender_id` from people `p` left join users `u` on p.user_id = u.id left join subgroups `sg` on p.subgroup_id = sg.id left join `groups` `g` on p.group_id = g.id left join admins `a` on p.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where p.people_email = '$people_email' LIMIT 1");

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
                        if($sms_sender_id== 'TXIVXI'){
                            $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to Taxivaxi!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on Taxivaxi Portal.<br><br>Regards,<br>Taxivaxi Team";
                            $this->sendAsyncEmail("sendEmail",$people_email, "Cotrav | Verify Your Email", $body,"", "bookings@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to Cotrav!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on Cotrav Portal.<br><br>Regards,<br>Cotrav Team";
                           $this->sendAsyncEmail("sendCotravEmail",$people_email, "Cotrav | Verify Your Email", $body,"", "bookings@cotrav.co","","","");
                        }
                        // $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to TaxiVaxi Corporate!!!<br><br>To access your profile and bookings on TaxiVaxi Corporate app, you need to verify your email first.<br>Your Email Verification Code is: <strong>$validation_code</strong><br><br>Regards,<br>TaxiVaxi Team";
                        // sendEmail($people_email, "TaxiVaxi Corporate - Verify Your Email", $body);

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

    private function employeeLogin_New() {

        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $people_email = $this->_request['email'];
        $version = $this->_request['os_browser_version'];

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $validation_code = strval(mt_rand(1000, 9999));
        
        if($people_email === 'demospoc@innovatiview.com')
            $validation_code = '1234';

        //Temporary
        $validation_code = "1234";

        $result = array();

        try {
            // Input validations
            if (!empty($people_email)) {
                if (filter_var($people_email, FILTER_VALIDATE_EMAIL)) {
                    $sql = mysqli_query($this->db, "SELECT p.*,u.id spoc_id,a.website_logo, a.has_assessment_codes,sg.id subgroup_id,g.id group_id,a.id admin_id,a.has_auth_level_after_options,ssi.sender_id `sms_sender_id`,u.user_cid `spoc_empid`,u.user_name `spoc_name`,u.user_contact `spoc_contact`,u.email `spoc_email`,sg.subgroup_name `subgroup_name`, g.group_name `group_name`, a.corporate_name `company_name`, a.corporate_code,
                    sa.name `approver_1`, sa.email `email_approver_1`, sa.contact_no `contact_approver_1`,
					ga.name `approver_2`, ga.email `email_approver_2`, ga.contact_no `contact_approver_2`
                    from people `p` 
                    left join users `u` on p.user_id = u.id 
                    left join subgroups `sg` on p.subgroup_id = sg.id
                    left join subgroup_authenticater `sa` on sg.authenticater_id = sa.id
                    left join `groups` `g` on p.group_id = g.id
                    left join group_authenticater `ga` on g.authenticater_id = ga.id
                    left join admins `a` on p.admin_id = a.id 
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id 
                    where p.people_email = '$people_email' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) 
                    {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $sms_sender_id = $rlt['sms_sender_id'];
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
                        $rlt2['has_assessment_codes'] = $rlt['has_assessment_codes'];
                        $rlt2['has_auth_level_after_options'] = $rlt['has_auth_level_after_options'];
                        
                        $rlt2['website_logo'] = $rlt['website_logo'];
                        

                        $rlt2['admin_id'] = $rlt['admin_id'];
                        $rlt2['spoc_id'] = $rlt['spoc_id'];
                        $rlt2['group_id'] = $rlt['group_id'];
                        $rlt2['subgroup_id'] = $rlt['subgroup_id'];

                        $spoc_details['spoc_empid'] = $rlt['spoc_empid'];
                        $spoc_details['spoc_name'] = $rlt['spoc_name'];
                        $spoc_details['spoc_contact'] = $rlt['spoc_contact'];
                        $spoc_details['spoc_email'] = $rlt['spoc_email'];
                        
                        
                        $rlt2['approver_1'] = $rlt['approver_1'];
                        $rlt2['email_approver_1'] = $rlt['email_approver_1'];
                        $rlt2['contact_approver_1'] = $rlt[contact_approver_1];
                        $rlt2['approver_2'] = $rlt['approver_2'];
                        $rlt2['email_approver_2'] = $rlt['email_approver_2'];
                        $rlt2['contact_approver_2'] = $rlt['contact_approver_2'];

                        $rlt2['spoc_details'] = $spoc_details;

                        /* $taxivaxi_numbers['04:00:00-11:59:59'] =  array("9881102875","9004850047");
                          $taxivaxi_numbers['12:00:00-19:59:59'] =  array("8860375872","9004850047");
                          $taxivaxi_numbers['20:00:00-03:59:59'] =  array("8860375872","9004850047");

                          $rlt2['taxivaxi_numbers'] = $taxivaxi_numbers; */

                        $rlt2['taxivaxi_numbers'] = TAXIVAXI_NUMBER;
                        $rlt2['access_token'] = $token;
                        
                        //Insert Access Token
                        mysqli_query($this->db, "INSERT INTO people_access_tokens (people_id,access_token,os_browser_version) VALUES ('$people_id','$token','$version')");

                        $spoc_details = $this->getSPOCDetailsByEmailID($people_email);
                        $approver1_details = $this->getApprover1DetailsByEmailID($people_email);
                        $approver2_details = $this->getApprover2DetailsByEmailID($people_email);
                        $admin_details = $this->getAdminDetailsByEmailID($people_email);

                        if(empty($spoc_details))
                            $spoc_details = (object)[];
                        if(empty($approver1_details))
                            $approver1_details = (object)[];
                        if(empty($approver2_details))
                            $approver2_details = (object)[];
                        if(empty($admin_details))
                            $admin_details = (object)[];

                        
                        $result = array('access_token' => $token, 'validation_code' => $validation_code, 'Employee' => $rlt2, 'SPOC' => $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => $approver2_details, 'Admin' => $admin_details);
                        
                    } 
                    else 
                    {
                        $spoc_details = $this->getSPOCDetailsByEmailID($people_email);
                        $approver1_details = $this->getApprover1DetailsByEmailID($people_email);
                        $approver2_details = $this->getApprover2DetailsByEmailID($people_email);
                        $admin_details = $this->getAdminDetailsByEmailID($people_email);

                        if(count($spoc_details) == 0 && count($approver1_details) == 0 && count($approver2_details) == 0 && count($admin_details) == 0)
                        {
                            $response = array('success' => "0", "error" => "Email Not Found");
                            $this->response($this->json($response), 200);
                        }


                        if(empty($spoc_details))
                            $spoc_details = (object)[];
                        if(empty($approver1_details))
                            $approver1_details = (object)[];
                        if(empty($approver2_details))
                            $approver2_details = (object)[];
                        if(empty($admin_details))
                            $admin_details = (object)[];

                        $result = array('access_token' => null, 'validation_code' => $validation_code, 'Employee' => (object)[], 'SPOC' => $spoc_details, 'Approver1' => $approver1_details, 'Approver2' => $approver2_details, 'Admin' => $admin_details);

                    }

                    //Mail to Employee
                    
                   
                    
                    if(count($spoc_details) > 1){
                        $email_content_details = $this->getEmailContentData($spoc_details['admin_id']);
                        $short_name = $email_content_details['short_name'];
                        $regards = $email_content_details['regards'];
                        
                        $body = "Dear " . $spoc_details['employee_name'] . ",<br><br>Welcome to $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on $short_name Portal.<br><br>Regards,<br>$regards Team";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$spoc_details['employee_email'], $short_name. " | Verify Your Email", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                    }else if(count($approver1_details) > 1){
                        $email_content_details = $this->getEmailContentData($approver1_details['admin_id']);
                        $short_name = $email_content_details['short_name'];
                        $regards = $email_content_details['regards'];
                        
                        $body = "Dear " . $approver1_details['employee_name'] . ",<br><br>Welcome to $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on $short_name Portal.<br><br>Regards,<br>$regards Team";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$approver1_details['employee_email'], $short_name . " | Verify Your Email", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                    }else if(count($approver2_details) > 1){
                        $email_content_details = $this->getEmailContentData($approver2_details['admin_id']);
                        $short_name = $email_content_details['short_name'];
                        $regards = $email_content_details['regards'];
                        
                        $body = "Dear " . $approver2_details['employee_name'] . ",<br><br>Welcome to $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on $short_name Portal.<br><br>Regards,<br>$regards Team";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$approver2_details['employee_email'] ,$short_name . " | Verify Your Email", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                    }else if(count($admin_details) > 1){
                        $email_content_details = $this->getEmailContentData($admin_details['admin_id']);
                        $short_name = $email_content_details['short_name'];
                        $regards = $email_content_details['regards'];
                        
                        $body = "Dear " . $admin_details['employee_name'] . ",<br><br>Welcome to $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on $short_name Portal.<br><br>Regards,<br>$regards Team";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$admin_details['employee_email'], $short_name . " | Verify Your Email", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                    }else{
                        $email_content_details = $this->getEmailContentData($rlt2['admin_id']);
                        $short_name = $email_content_details['short_name'];
                        $regards = $email_content_details['regards'];
                        
                        $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to $short_name!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on $short_name Portal.<br><br>Regards,<br>$regards Team";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$people_email, $short_name . " | Verify Your Email", $body,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");
                    }
                    
                    // if($sms_sender_id== 'TXIVXI'){
                    //     $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to Taxivaxi!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on Taxivaxi Portal.<br><br>Regards,<br>Taxivaxi Team";
                    //     sendEmail($people_email, "Cotrav | Verify Your Email", $body, "bookings@cotrav.co");
                    // }else if ($sms_sender_id == 'COTRAV'){
                    //     $body = "Dear " . $rlt2['employee_name'] . ",<br><br>Welcome to Cotrav!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on Cotrav Portal.<br><br>Regards,<br>Cotrav Team";
                    //     sendCotravEmail($people_email, "Cotrav | Verify Your Email", $body, "bookings@cotrav.co");
                    // }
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


    private function getSPOCDetailsByEmailID($email_id) 
    {
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $spoc_details = array();

        try 
        {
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
                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,a.has_project_code,
                a.corporate_name,a.website_logo, a.has_auth_level, a.has_assessment_codes, a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level,a.has_reporting_manager,a.has_trip_booking_access,
                sga.name as approver1_name,ga.name as approver2_name,sga.email as approver1_email,ga.email as approver2_email,sga.contact_no as approver1_contact,ga.contact_no as approver2_contact
                from users `u` 
                left join admins `a` on u.admin_id=a.id 
                left join subgroups `sg` on u.subgroup_id = sg.id
                left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                left join `groups` `g` on u.group_id = g.id
                left join group_authenticater `ga` on ga.id = g.authenticater_id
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
                        $result['access_token'] = $token;
                        $result['employee_contact'] = $result['user_contact'];
                        $result['employee_email'] = $result['username'];
                        $result['user_type'] = 'spoc';
                        
                        $result['colors'] = array(
                            'header' => array(
                                'Background-color' => $result['header_bg_color'],
                                'hover-color' => $result['header_hover_color'],
                                'textColor' => $result['header_text_color']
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

    private function getApprover1DetailsByEmailID($email_id) 
    {
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $user_details = array();

        try 
        {
                $sql = mysqli_query($this->db, "SELECT
					sga.name as employee_name,sga.*,a.has_project_code,
					a.corporate_name,a.website_logo, a.has_assessment_codes,a.has_auth_level_after_options,
					g.group_name,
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
                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,a.has_reporting_manager,a.has_trip_booking_access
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
                        $result['access_token'] = $token;
                        $result['employee_contact'] = $result['contact_no'];
                        $result['employee_email'] = $result['email'];
                        $result['user_type'] = 'approver1';
                        
                        $result['colors'] = array(
                            'header' => array(
                                'Background-color' => $result['header_bg_color'],
                                'hover-color' => $result['header_hover_color'],
                                'textColor' => $result['header_text_color']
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

    private function getApprover2DetailsByEmailID($email_id) 
    {
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $user_details = array();

        try 
        {
                $sql = mysqli_query($this->db, "SELECT
					ga.name as employee_name,ga.*,a.has_project_code,
					a.corporate_name,a.website_logo, a.has_assessment_codes,a.has_auth_level_after_options, 
					g.group_name,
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
                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,a.has_reporting_manager,a.has_trip_booking_access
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
                        $result['access_token'] = $token;
                        $result['employee_contact'] = $result['contact_no'];
                        $result['employee_email'] = $result['email'];
                        $result['user_type'] = 'approver2';
                        
                        $result['colors'] = array(
                            'header' => array(
                                'Background-color' => $result['header_bg_color'],
                                'hover-color' => $result['header_hover_color'],
                                'textColor' => $result['header_text_color']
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

    private function getAdminDetailsByEmailID($email_id) 
    {
        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        $user_details = array();

        try 
        {
                $sql = mysqli_query($this->db, "SELECT al.id `admin_login_id`,a.website_logo,al.name as employee_name,a.has_project_code,
					a.id `admin_id`, a.corporate_name,al.name `contact_name`,al.email,al.contact, al.status, a.has_assessment_codes, a.has_auth_level,a.has_auth_level,a.has_admin_approve,a.has_assessment_code_validity,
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
                    COALESCE(aec.customer_care, default_aec.customer_care) AS customer_care,
                    COALESCE(aec.user_manual, default_aec.user_manual) AS user_manual,
                    COALESCE(aec.disclaimer, default_aec.disclaimer) AS disclaimer,
                    COALESCE(aec.terms_conditions, default_aec.terms_conditions) AS terms_conditions,
                    COALESCE(aec.relationalship_manager, default_aec.relationalship_manager) AS relationalship_manager,
                    COALESCE(aec.faq, default_aec.faq) AS faq,
                    COALESCE(aec.privacy_policy, default_aec.privacy_policy) AS privacy_policy,a.has_reporting_manager,a.has_trip_booking_access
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
                        $result['access_token'] = $token;
                        $result['employee_contact'] = $result['contact'];
                        $result['employee_email'] = $result['email'];
                        $result['user_type'] = 'admin';
                        
                        $result['colors'] = array(
                            'header' => array(
                                'Background-color' => $result['header_bg_color'],
                                'hover-color' => $result['header_hover_color'],
                                'textColor' => $result['header_text_color']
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
            $query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`
		from bookings `b`
		left join people_bookings `pb` on b.id = pb.booking_id
		left join user_bookings `ub` on b.id = ub.booking_id
		left join users `u` on ub.user_id = u.id
		where pb.people_id = '$people_id' order by b.id desc";
        else
            $query = '';


        if ($type == 'bus')
            $bus_query = "SELECT b.*, u.user_cid `user_cid`, u.user_name `spoc_name`, u.email `spoc_email`, u.user_contact `spoc_contact`,i.ticket
		from bus_bookings `b`
                left join people_bus_bookings `pb` on b.id = pb.booking_id
		left join users `u` on b.user_id = u.id
		left join bus_invoice `i` on b.invoice_id = i.id
		where pb.people_id = '$people_id' order by b.id desc";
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
                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && strtotime($current_time) > strtotime($rlt['pickup_datetime']) && strtotime($current_time) < strtotime($bk_time)) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Assigned';
                                $rlt2['is_cancel_allowed'] = 0;
                                array_push($result, $rlt2);
                            }
                        } elseif ($status == 'upcoming') { //Upcoming Bookings
                            $f2 = 0;

                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approval Pending';
                                $rlt2['status_tv'] = 'NA';
                                $f2 = 1;
                            }

                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Pending';
                                $f2 = 1;
                            }

                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Accepted';
                                $f2 = 1;
                            }

                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time < $rlt['pickup_datetime']) {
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

                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approval Pending';
                                $rlt2['status_tv'] = 'NA';
                                $f3 = 1;
                            }

                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Pending';
                                $f3 = 1;
                            }

                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Accepted';
                                $f3 = 1;
                            }

                            if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $bk_time) {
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
                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $rlt['date_of_journey'] && $current_time < $bk_time) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Assigned';
                                $rlt2['is_cancel_allowed'] = 0;
                                array_push($result, $rlt2);
                            }
                        } elseif ($status == 'upcoming') { //Upcoming Bookings
                            $f2 = 0;

                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approval Pending';
                                $rlt2['status_tv'] = 'NA';
                                $f2 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Pending';
                                $f2 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Accepted';
                                $f2 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time < $rlt['date_of_journey']) {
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

                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approval Pending';
                                $rlt2['status_tv'] = 'NA';
                                $f3 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Pending';
                                $f3 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24) {
                                $rlt2['status_company'] = 'Approved';
                                $rlt2['status_tv'] = 'Accepted';
                                $f3 = 1;
                            }

                            if ($status_spoc == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $bk_time) {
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
        
            if (sizeof($result) > 0) {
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
                    $status_employee = $rlt['status_employee'];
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
                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $rlt['pickup_datetime'] && $current_time < $bk_time) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Assigned';
                            $rlt['is_cancel_allowed'] = 0;
                            array_push($result, $rlt);
                        }
                    } elseif ($type == '2') { //Upcoming Bookings
                        $f2 = 0;

                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time < $pk_plus_24) {
                            $rlt['status_company'] = 'Approval Pending';
                            $rlt['status_tv'] = 'NA';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time < $pk_plus_24) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Pending';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time < $pk_plus_24) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Accepted';
                            $f2 = 1;
                        }

                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time < $rlt['pickup_datetime']) {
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

                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '0' && $status_auth2 == '0') && $current_time >= $pk_plus_24) {
                            $rlt['status_company'] = 'Approval Pending';
                            $rlt['status_tv'] = 'NA';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '0' && $current_time >= $pk_plus_24) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Pending';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '1' && $current_time >= $pk_plus_24) {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Accepted';
                            $f3 = 1;
                        }

                        if ($status_user == '1' && $status_employee == '1' && ($status_auth1 == '1' || $status_auth2 == '1') && $status_auth_taxivaxi == '3' && $current_time > $bk_time) {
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
                        
                        if ($status_employee == '2') {
                            $rlt['status_company'] = 'Cancelled | Employee';
                            $rlt['status_tv'] = 'NA';
                            $f4 = 1;
                        }

                        if ($status_auth1 == '2' || $status_auth2 == '2') {
                            $rlt['status_company'] = 'Rejected | Approver';
                            $rlt['status_tv'] = 'NA';
                            $f4 = 1;
                        }

                        if ($status_auth_taxivaxi == '2') {
                            $rlt['status_company'] = 'Approved';
                            $rlt['status_tv'] = 'Rejected';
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
                $response = array('success' => "0", 'error' => 'No Result Found');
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
            $query = "SELECT b.id,b.created_type, b.reference_no, b.tour_type, b.pickup_location, b.drop_location, 
                b.pickup_datetime, b.driver_name, b.driver_contact, b.taxi_reg_no, b.status_user,b.status_employee,  
                b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.taxi_model_name, b.booking_date,
                b.days,b.is_invoice, tt.name `taxi_type_name`, g.zone_name, u.user_name, u.user_contact, 
                i.created `invoice_created`, b.ass_code `assessment_code`
                        from bookings `b`
                        left join invoice `i` on b.invoice_id = i.id
                        left join user_bookings `ub` on ub.booking_id = b.id
                        left join users `u` on ub.user_id = u.id
                        left join subgroups `sg` on b.subgroup_id = sg.id
                        left join `groups` `g` on b.group_id = g.id
                        left join taxi_types `tt` on b.taxi_type_id = tt.id
                        where ub.user_id = '$spoc_id' AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND "
                    . "b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) order by b.id desc LIMIT "
                    . "$limit_from,50";

            /* To get next bookings */
            $query2 = "SELECT b.id,b.created_type, b.tour_type, b.pickup_datetime, b.status_user,b.status_employee, b.status_auth1, 
                b.status_auth2, b.status_auth_taxivaxi, b.days, b.ass_code `assessment_code`
                        from bookings `b`
                        left join user_bookings `ub` on ub.booking_id = b.id
                        left join users `u` on ub.user_id = u.id
                        where ub.user_id = '$spoc_id' AND (b.status_user != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) order by b.id desc LIMIT $next_limit_from,50";

            $query4 = "SELECT b.id
                        from bookings `b`
                        left join user_bookings `ub` on ub.booking_id = b.id
                        left join users `u` on ub.user_id = u.id
                        where ub.user_id = '$spoc_id' AND (b.status_user = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) order by b.id desc LIMIT $cancel_next_limit_from,10";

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
                    $status_employee = $rlt['status_employee'];

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    if ($active_time > time() && time() > strtotime($rlt['pickup_datetime'])) {
                        if ($status_auth_taxivaxi == '3') {
                            $has_current_bookings = '1';
                        } else {
                            $has_upcoming_bookings = '1';
                        }
                    } elseif (strtotime($rlt['pickup_datetime']) > time()) {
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

            $query3 = "SELECT b.id, b.created_type,b.reference_no, b.tour_type, b.pickup_location, b.drop_location, 
                b.pickup_datetime, b.driver_name, b.driver_contact, b.taxi_reg_no, b.status_user,b.status_employee, 
                b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.taxi_model_name, b.booking_date,
                b.days,b.is_invoice, tt.name `taxi_type_name`, g.zone_name, u.user_name, u.user_contact, 
                i.created `invoice_created`, b.ass_code `assessment_code`
                            from bookings `b`
                            left join invoice `i` on b.invoice_id = i.id
                            left join user_bookings `ub` on ub.booking_id = b.id
                            left join users `u` on ub.user_id = u.id
                            left join subgroups `sg` on b.subgroup_id = sg.id
                            left join `groups` `g` on b.group_id = g.id
                            left join taxi_types `tt` on b.taxi_type_id = tt.id
                            where ub.user_id = '$spoc_id' and (b.status_user = 2 OR b.status_employee = 2 OR "
                    . "b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) order by "
                    . "b.id desc LIMIT $cancel_limit_from,10";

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
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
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
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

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
            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");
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

        $booking_id = 0;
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
			'$auth_1_status', '$auth_2_status', '$auth_accept_timing','$assessment_city','$billing_entity', '$booking_type')";

            if (!mysqli_query($this->db, $query)) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }

            /* mysqli_query($this->db, $query); */
            $booking_id = mysqli_insert_id($this->db);
            
            $query = "UPDATE bookings set
	           created_by = '$spoc_id',created_type ='spoc',is_app_web ='2',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
            mysqli_query($this->db, $query);
        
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
					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from user_bookings `b`
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id 
					where b.booking_id = '$booking_id'");
                $c = 1;
                $spoc_fcm_regid = "";
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $sms_sender_id = $resultt['sms_sender_id'];
                    $is_whatsapp_sent = $resulta['is_whatsapp_sent'];

                    $is_sms_sent = $resulta['is_sms_sent'];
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
                

                    if ($has_auth_level == '1') {
                        
                        $cc_emails = [];
                        foreach ($oes as $oe) {
                            if (!empty($oe['people_email'])) {
                                $cc_emails[] = $oe['people_email'];
                            }
                        }
                        $cc_emails = implode(',', $cc_emails);

                        if ($send_email == '1') {

                            if ($sms_sender_id == 'TXIVXI'){

                                 // Communication to Approver 1

                                $mail_body = bookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes);
                                $this->sendAsyncEmail("sendEmail",$resulta['email_approver_1'], "$reference_no | Taxi Booking Need Approval ", $mail_body,"", "cab@cotrav.co","","","");

                                // Communication to Approver 2

                                $mail_body = bookingDetailsToAuthtwo_New($booking_details, $i, $user_details, $employee_details, $oes);

                                $this->sendAsyncEmail("sendEmail",$resulta['email_approver_2'], "$reference_no | Taxi Booking Need Approval ", $mail_body,"", "cab@cotrav.co","","","");

                            }else if ($sms_sender_id == 'COTRAV'){

                                 // Communication to Approver 1

                                $email_content_details = $this->getEmailContentData($admin_id);
                                
                                if(!empty($email_content_details['cc_emails']))
                                    $cc_emails .= ',' . $email_content_details['cc_emails'];
                                else
                                    $cc_emails .= ',' . $booking_details['email'];
                            

                                $mail_body = ctbookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$resulta['email_approver_1'], "$reference_no | Taxi Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails,"","");

                                // Communication to Approver 2

                                $mail_body = ctbookingDetailsToAuthtwo_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);

                                if($booking_details['email_approver_2'] != $booking_details['email_approver_1'])

                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$resulta['email_approver_2'], "$reference_no | Taxi Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails,"","");

                            }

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

                        // sms to approver 2

                        if ($send_sms == '1') 

                        {

                            if ($sms_sender_id == 'TXIVXI'){

                                $template_name = "Taxi Booking to Approve"; 

                                $placeholders = [

                                    'name' => $booking_details['approver_2'],

                                    'reference_no' => $booking_details['booking_id'],

                                    'from' => $booking_details['name'],

                                    'pickup_location' => $booking_details['pickup_location'],

                                    'time' => $booking_details['pickup_datetime'],

                                    'trip_type' => $booking_details['package'],

                                    'taxi_type' => $booking_details['taxi_type_name'],

                                    'number' => $booking_details['taxivaxi_number']

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $resulta['contact_approver_2'],

                                    'placeholders' => $placeholders

                                ];

                                $placeholders = [

                                    'name' => $booking_details['approver_1'],

                                    'reference_no' => $booking_details['booking_id'],

                                    'from' => $booking_details['name'],

                                    'pickup_location' => $booking_details['pickup_location'],

                                    'time' => $booking_details['pickup_datetime'],

                                    'trip_type' => $booking_details['package'],

                                    'taxi_type' => $booking_details['taxi_type_name'],

                                    'number' => $booking_details['taxivaxi_number']

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $resulta['contact_approver_1'],

                                    'placeholders' => $placeholders

                                ];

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

                            }

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $regards = $email_content_details['regards'];

                            //Send WhatsApp Message

                            $approver1 = $booking_details['approver_1'];

                            $spoc_name = $booking_details['name'];

                            $pickup_time = date('d M Y H:i', strtotime($pickup_datetime));

                            $package = $booking_details['package'];

                            $taxi_type = $booking_details['taxi_type_name'];

                            $taxivaxi_support_no = $booking_details['support_no'];

                            $dynamicData = [$approver1, $reference_no, $spoc_name, $pickup_location, $pickup_time, $package,$taxi_type , $taxivaxi_support_no];

                            if ($sms_sender_id == 'TXIVXI'){

                                //sendWhatsappMessage('taxi_booking_to_approve', $dynamicData, '', '91'.$resulta['contact_approver_1']);

                            }else if ($sms_sender_id == 'COTRAV'){

                                // $dynamicData = [$approver1,$reference_no,'Cab'];

                                $dynamicData = [$approver1,$reference_no,'Cab',$regards];

                                if($is_whatsapp_sent){

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($resulta['contact_approver_1'],'pending_booking_to_approver', $dynamicData);

                                }

                            }

                            $approver2 = $booking_details['approver_2'];

                            $dynamicData = [$approver2, $reference_no, $spoc_name, $pickup_location, $pickup_time, $package,$taxi_type , $taxivaxi_support_no];

                            if ($sms_sender_id == 'TXIVXI'){

                                //sendWhatsappMessage('taxi_booking_to_approve', $dynamicData, '', '91'.$resulta['contact_approver_2']);

                            }else if($sms_sender_id == 'COTRAV'){
                                
                                if($resulta['contact_approver_1'] != $resulta['contact_approver_2']){
                                    
                                    // $dynamicData = [$approver2,$reference_no,'Cab'];

                                    $dynamicData = [$approver2,$reference_no,'Cab',$regards];
    
                                    if($is_whatsapp_sent){
    
                                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($resulta['contact_approver_2'],'pending_booking_to_approver', $dynamicData);
    
                                    }
                                    
                                }

                                

                            }

                        }

                    }else{
                        
                         // Communication to Spoc

                        if ($send_email == '1') {
    
                            if ($sms_sender_id == 'TXIVXI'){
    
                                $mail_body = bookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes);
    
                                $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$reference_no | New Taxi Booking ", $mail_body,"", "cab@cotrav.co","","","");
    
                            }else if ($sms_sender_id == 'COTRAV'){
    
                                $email_content_details = $this->getEmailContentData($admin_id);
    
                                $mail_body = ctbookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);
    
                                if(empty($email_content_details['cc_emails']))
    
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$reference_no | New Taxi Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
    
                            }
    
                        }
                    
                        while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                            if ($send_email == '1' && $notification_to_passengers == '1') {
    
                                if ($sms_sender_id == 'TXIVXI'){
    
                                    $mail_body = bookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $resultt['people_name']);
    
                                    $this->sendAsyncEmail("sendEmail",$resultt['people_email'], "$reference_no | New Taxi Booking ", $mail_body,"", "cab@cotrav.co","","","");
    
                                }else if ($sms_sender_id == 'COTRAV'){
    
                                    $email_content_details = $this->getEmailContentData($admin_id);
    
                                    $mail_body = ctbookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $resultt['people_name'],$email_content_details);
    
                                    if(empty($email_content_details['cc_emails'])){
    
                                        if($resultt['people_email'] != $booking_details['email'])
    
                                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$resultt['people_email'], "$reference_no | New Taxi Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
    
                                    }else{
    
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$resultt['people_email'], "$reference_no | New Taxi Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
    
                                    }
    
                                }
    
                            }
    
                            if ($has_auth_level == '0') // Send SMS to employees if booking is not to be approved by approver
    
                            {
    
                                if ($send_sms == '1' && $notification_to_passengers == '1') {
    
                                    if ($sms_sender_id == 'TXIVXI'){
    
                                        $m = "Dear " . $resultt['people_name'] . ",\n\nBooking successfully registered with id " . $reference_no . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";
    
                                        // sendESMS($resultt['people_contact'], $m);
    
                                        $data['msg'] = $m;
    
                                        $data['contact_no'] = $resultt['people_contact'];
    
                                        $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
    
                                    }
    
                                }
    
                            }
    
                        }
                    }

                    // sms to spoc

                    if ($send_sms == '1') {

                        if($sms_sender_id == 'TXIVXI'){

                                $m = "Dear " . $booking_details['name'] . ",\n\nBooking successfully registered with id " . $booking_details['booking_id'] . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                        }

                    }

                    // sms / email to taxivaxi in case there is no approver

                    if ($has_auth_level == '0') {

                        if ($send_sms == '1') {

                            if ($sms_sender_id == 'TXIVXI'){

                                $m = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>TaxiVaxi";

                                $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS, $booking_details['booking_id'] . " | New " . $booking_details['trip'] . " Booking", $m,"", "cab@cotrav.co","","","");

                            }else if ($sms_sender_id == 'COTRAV'){

                                $m = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>Cotrav";
                                $this->sendAsyncEmail("sendCotravEmail",TAXIVAXI_TAXI_EMAILS, $booking_details['booking_id'] . " | New " . $booking_details['trip'] . " Booking " , $m,"", "cab@cotrav.co","","","");

                            }

                        }

                    }

                    // Send SMS

                    sendMultipleRequestCurl($ssms_nodes);

                    if($is_sms_sent){

                        newsmstemplatefunction($sms_nodes,$sms_sender_id);

                    }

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

    // private function sendMultipleRequestCurl($nodes) {
    //     $curl_arr = array();
    //     $master = curl_multi_init();
    //     $node_count = count($nodes);

    //     for ($i = 0; $i < $node_count; $i++) {
    //         $url = $nodes[$i];
    //         $curl_arr[$i] = curl_init($url);
    //         curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
    //         //curl_setopt($curl_arr[$i], CURLOPT_POST,1);
    //         curl_multi_add_handle($master, $curl_arr[$i]);
    //     }

    //     do {
    //         curl_multi_exec($master, $running);
    //     } while ($running > 0);
    // }

    private function sendSMS() {
        $msg = $this->_request['msg'];
        $contact_no = $this->_request['contact_no'];
        sendESMS($contact_no, $msg);
    }

    private function viewBookingTaxivaxi() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        
        $user_type = $this->_request['user_type'];
        $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'taxi');
        
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, c.name `city`,
				r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
				tm.name `taxi_model_name_o`, tt.name `taxi_type_name`,
				u.user_name, u.email `user_email`, u.user_contact,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.kms_done,i.extra_hours_charge,i.extra_kms_charge,i.driver,i.extras,i.tax,i.total,i.sub_total `total`,ssi.sender_id `sms_sender_id`,
				sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`
				from bookings `b`
				left join cities `c` on b.city_id = c.id
				left join rates `r` on b.rate_id = r.id
				left join taxi_models `tm` on b.taxi_model_id = tm.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join user_bookings `ub` on ub.booking_id = b.id
				left join users `u` on ub.user_id = u.id
				left join invoice `i` on b.invoice_id = i.id
				left join admins `a` on b.admin_id = a.id
				left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
				left join `groups` `g` on b.group_id = g.id

    			left join group_authenticater `ga` on ga.id = g.authenticater_id

    			left join subgroups `sg` on b.subgroup_id = sg.id

    			left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				where  b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $sms_sender_id = $result['sms_sender_id'];

                if ($result['status_user'] == '2')
                    $result['status'] = "Cancelled By SPOC";
                elseif ($result['status_employee'] == '2')
                    $result['status'] = "Cancelled By Employee";
                elseif ($result['status_user'] == '1' && $result['status_employee'] == '1') {
                    if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                        if (time() > strtotime($result['pickup_datetime']))
                            $result['status'] = "Pending for Approval";
                        else
                            $result['status'] = "Initiated";
                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                        $result['status'] = "Rejected By Approver";
                        $result['rejected_by'] = "Approver";
                    } elseif ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                        if ($result['status_auth_taxivaxi'] == '0')
                            $result['status'] = "Approved";
                        elseif ($result['status_auth_taxivaxi'] == '1'){
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Accepted By Taxivaxi";
                            if($sms_sender_id == "COTRAV")
                                $result['status'] = "Accepted By Cotrav";
                        }
                        elseif ($result['status_auth_taxivaxi'] == '2') {
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Rejected By Taxivaxi";
                                $result['rejected_by'] = "TaxiVaxi";
                            if($sms_sender_id == "COTRAV") 
                                $result['status'] = "Rejected By Cotrav";
                                $result['rejected_by'] = "Cotrav";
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

                //$result['booking_date'] = date('d M Y | H:i', strtotime($result['booking_date']));
                //$result['pickup_datetime'] = date('d M Y | H:i', strtotime($result['pickup_datetime']));
                
                $sqlfeedback = mysqli_query($this->db, "SELECT *

					from feedback_types

					where service_id = 0 OR service_id = 16");

				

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
                        (SELECT AVG(rating) FROM taxi_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                    from taxi_services_feedback `tsf`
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

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT p.id,d.name as designation,
					p.people_name, p.people_email, p.people_cid, p.people_contact, pb.comment, pb.comment_date
					from people `p`
					left join people_bookings `pb` on pb.people_id = p.id
					left join designations d on d.id = p.designation
					where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

                $result = array('access_token' => $token_id, 'BookingDetail' => $result);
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

    private function rejectSpocBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkSpoc($token_id);
        // $auth_id = 127;
        $booking_id = $this->_request['booking_id'];
        
        if($this->_request['reason_cancel']){
            $reason = $this->_request['reason_cancel'];
        }else{
            $reason = 'NA';
        }
        
        
        
        try {
            $query = mysqli_query($this->db, "UPDATE bookings set status_user = '2', user_cancel_date=now(),spoc_cancel_reason='$reason' where id = '$booking_id'");
            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r`
					on b.rate_id = r.id left join taxi_types `tt`
					on b.taxi_type_id = tt.id where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['spoc_cancel_reason'] = $resultb['spoc_cancel_reason'];
                $admin_id = $resultb['admin_id'];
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
					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from user_bookings `b`
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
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
                for ($i = 1; $i <= 1; $i++) {
                    $e_id = $booking_details['user_cid'];
                    $n = $booking_details['name'];
                    $c = $booking_details['corporate_name'];
                    $e = $booking_details['email'];
                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                $oes = array();
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
					p.people_cid, p.people_name, p.people_email, p.people_contact
					from people_bookings `pb`
					left join people `p` on pb.people_id = p.id
					where pb.booking_id = '$booking_id'");
                $employee_details = '';
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                    $e_id = $resultt['people_cid'];
                    $n = $resultt['people_name'];
                    $c = $resultt['people_contact'];
                    $e = $resultt['people_email'];
                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                }
                
                

                $booking_details['booking_id'] = $booking_details['reference_no'];
                    if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingRejected($booking_details,'spoc' , $user_details, $employee_details, $oes, 'oe', $booking_details['name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingRejected($booking_details,'spoc' , $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$resultt['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                }

                // SMS to employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                    $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                    if ($sms_sender_id == 'TXIVXI'){

                        $m = "Dear " . $resultt['people_name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['name'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";

                        sendESMS($resultt['people_contact'], $m);

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_spoc"; 

                        $placeholders = [

                            'name' => $booking_details["name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $booking_details['user_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $booking_details["name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);

                        }

                    }

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_spoc"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe["people_name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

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
        
        if($this->_request['reason_cancel']){
            $reason = $this->_request['reason_cancel'];
        }else{
            $reason = 'NA';
        }
        
        try {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_spoc = '2', spoc_cancel_date=now(),spoc_cancel_reason='$reason' where id = '$booking_id'");
            if ($query) {
                
                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, p.fcm_regid `employee_regid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id LEFT JOIN admins `a` on b.admin_id = a.id LEFT JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['booking_id'] = $booking_details['reference_no'];
                    $ref_no = $booking_details['reference_no'];
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $admin_id = $booking_details['admin_id'];
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
                    
                    foreach ($oes as $oe) {
                            if ($sms_sender_id == 'COTRAV'){
                                $template_name = "booking_rejected_by_spoc"; 
                                $placeholders = [
                                    'name' => $oe["people_name"],
                                    'reference_no' => $booking_details['reference_no'],
                                ];
                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $oe['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                                
                                $user_name = $oe["people_name"];
                                $refno = $booking_details['reference_no'];
                                
                                // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                                
                                $dynamicData = [$user_name,$refno,'Bus',$support_number,$regards];
                                
                                if($is_whatsapp_sent){
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);
                                }
                            }
                            
                        }
                        $ref_no = $booking_details['reference_no'];
                        
                            if ($sms_sender_id == 'COTRAV'){
                                $template_name = "booking_rejected_by_spoc"; 
                                $placeholders = [
                                    'name' => $booking_details["user_name"],
                                    'reference_no' => $booking_details['reference_no'],
                                ];
                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $booking_details['user_contact'],
                                    'placeholders' => $placeholders
                                ];
                                
                                $dynamicData = [$booking_details["user_name"],$refno,'Bus',$support_number,$regards];
                                
                                if($is_whatsapp_sent){
                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);
                                }
                            }
                            
                            if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id);
                                $mail_body = ctbusBookingRejected($booking_details, $oes, $booking_details["user_name"],'spoc',$email_content_details);
                                
                                if(empty($email_content_details['cc_emails']))
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }

                        foreach ($oes as $oe) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,"", "cab@cotrav.co","","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id);
                                $mail_body = ctbusBookingRejected($booking_details, $oes, $oe["people_name"],'spoc',$email_content_details);
                                
                                if(empty($email_content_details['cc_emails'])){
                                    if($oe['people_email'] != $booking_details['email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }else{
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }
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
        $user_id = $this->checkSpoc($token_id);
        $admin_id = $this->_request['admin_id'];
        try {
            $sql = mysqli_query($this->db, "select * from assessment_codes where admin_id='$admin_id' and is_active = 1  and to_date >= DATE(now())");
            if($user_id == '832')  //Ritesh Chauhan
            {
                $query = "select * from assessment_codes where admin_id='$admin_id' AND assessment_code = 'Manufacturing Team Activity (1019503)'";
            }

            if($user_id == '306') //Ramya Shruthi
            {
                $query = "select * from assessment_codes WHERE admin_id = '$admin_id' AND assessment_code = 'Manufacturing Team Activity (1074691)'";
            }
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
            $query = "SELECT b.id,b.created_type, b.reference_no, b.pickup_city, b.drop_city, b.date_of_journey, 
                b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi, 
                b.status_spoc `status_user`,b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, 
                b.is_invoice, u.user_name, u.user_contact, i.created `invoice_created`, b.assessment_code
                        from bus_bookings `b`
                        left join bus_invoice `i` on b.invoice_id = i.id
                        left join users `u` on b.user_id = u.id
                        left join subgroups `sg` on b.subgroup_id = sg.id
                        left join `groups` `g` on b.group_id = g.id
                        where b.user_id = '$spoc_id'";

            switch ($booking_type) {
                case 'current': {
                        $query .= " AND (b.date_of_journey BETWEEN NOW() AND DATE_ADD(b.date_of_journey, INTERVAL 24 HOUR)) AND (b.status_spoc != 2 and b.status_employee != 2  AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi = 3)";
                        break;
                    }
                case 'upcoming': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.date_of_journey < DATE_ADD(NOW(), INTERVAL 24 HOUR) AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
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

                    
                    $sql2 = mysqli_query($this->db, "SELECT p.id, p.people_cid, p.people_name, p.people_email, p.people_contact, "
                            . "pb.seat_no from people `p` inner join people_bus_bookings `pb` ON p.id = pb.people_id where pb.booking_id = '$booking_id'");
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
                    $status_employee = $rlt['status_employee'];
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
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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
        
        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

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
            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");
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
		status_auth1, status_auth2,assessment_city,auth_accept_time) values ('$admin_id', '$group_id', '$subgroup_id',
		'$people_id', '$spoc_id', '$pickup_city', '$drop_city', 'Male', '$preferred_bus',
		'$time_range','$date_of_journey','25', 'Aadhaar Card','NA', '$bus_type_priority_1', '$bus_type_priority_2', '$bus_type_priority_3','$boarding_point', $no_of_seats,'$ass_code', '$reason_booking',now(), now(), now(),
		'$auth_1_status', '$auth_2_status','$assessment_city','$auth_accept_timing')";

        if (!mysqli_query($this->db, $query)) {
            // echo("Error description: " . mysqli_error($con));
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        
        
        $query = "UPDATE bus_bookings set
	           created_by = '$spoc_id',created_type ='spoc',is_app_web ='2',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        mysqli_query($this->db, $query);
        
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

        $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $booking_details['sms_sender_id'];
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
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
       
        //Communication to Spoc
        
            
            
            //sms / email to approvers
            if ($has_auth_level == '1') {
                
                $cc_emails = [];
                foreach ($oes as $oe) {
                    if (!empty($oe['people_email'])) {
                        $cc_emails[] = $oe['people_email'];
                    }
                }
                $cc_emails = implode(',', $cc_emails);
                
                if ($sms_sender_id == 'TXIVXI'){
                    //Communication to Approver 1
                    $mail_body = busBookingCreatedToApprover($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$booking_details['approver1_email'], " $ref_no | Bus Booking Need Approval ", $mail_body,"", "bus-train@cotrav.co","","","");
                    //Communication to Approver 2

                    $mail_body = busBookingCreatedToApprover($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$booking_details['approver2_email'], " $ref_no | Bus Booking Need Approval ", $mail_body,"", "bus-train@cotrav.co","","","");
                }else if ($sms_sender_id == 'COTRAV'){
                    //Communication to Approver 1
                    $email_content_details = $this->getEmailContentData($admin_id);
                    
                    if(!empty($email_content_details['cc_emails']))
                        $cc_emails .= ',' . $email_content_details['cc_emails'];
                    else
                        $cc_emails .= ',' . $booking_details['email'];
                        
                    $mail_body = ctbusBookingCreatedToApprover($booking_details,'Approver 1', $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver1_email'], " $ref_no | Bus Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails,"","");
                    //Communication to Approver 2

                    $mail_body = ctbusBookingCreatedToApprover($booking_details, 'Approver 2',$oes,$email_content_details);
                    if($booking_details['approver2_email'] != $booking_details['approver1_email'])
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver2_email'], " $ref_no | Bus Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails,"","");
                }
                if ($send_sms && $is_sms_sent) {

                    if ($sms_sender_id == 'TXIVXI'){
                        $template_name = "Bus Booking to Approve"; 
                        $placeholders = [
                            'name' => $booking_details['approver2_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'from_city' => $booking_details['pickup_city'],
                            'to_city' => $booking_details['drop_city'],
                            'journey_date' => $booking_details['date_of_journey'],
                            'bus_type' => $booking_details['bus_type_priority_1'],
                            'number' => TAXIVAXI_BUS_TRN_NUMBER
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['approver2_contact'],
                            'placeholders' => $placeholders
                        ];

                        $placeholders = [
                            'name' => $booking_details['approver1_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'from_city' => $booking_details['pickup_city'],
                            'to_city' => $booking_details['drop_city'],
                            'journey_date' => $booking_details['date_of_journey'],
                            'bus_type' => $booking_details['bus_type_priority_1'],
                            'number' => TAXIVAXI_BUS_TRN_NUMBER
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['approver1_contact'],
                            'placeholders' => $placeholders
                        ];
                    }else if ($sms_sender_id == 'COTRAV'){
                        
                        $email_content_details = $this->getEmailContentData($admin_id);
                        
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
                        
                        if($is_whatsapp_sent){
                            $regards = $email_content_details['regards'];
                            
                            $approver1 = $booking_details['approver1_name'];
                            $approver2 = $booking_details['approver2_name'];
                            $approver1contact = $booking_details['approver1_contact'];
                            $approver2contact = $booking_details['approver2_contact'];
                            
                            $refno = $booking_details['reference_no'];
                            
                            // $dynamicData2 = [$approver2,$refno,'Bus'];
                            $dynamicData2 = [$approver2,$refno,'Bus',$regards];
                            
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                            
                            if($approver2contact != $approver1contact)
                                // $dynamicData1 = [$approver1,$refno,'Bus'];
                                $dynamicData1 = [$approver1,$refno,'Bus',$regards];
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                        }
                        
                        
                    }
                
                    // $m = "Dear " . $booking_details['approver2_name'] . ",\n\nWe have received a bus booking with id " . $booking_details['reference_no'] . ".\nWe request you to take appropriate action on the same.\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    // sendSMS($booking_details['approver2_contact'], $m);

                    // $m = "Dear " . $booking_details['approver1_name'] . ",\n\nWe have received a bus booking with id " . $booking_details['reference_no'] . ".\nWe request you to take appropriate action on the same.\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    // sendSMS($booking_details['approver1_contact'], $m);
                }
            }
            else {
                
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = busBookingCreatedToSPOC($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$booking_details['email'], " $ref_no | New Bus Booking ", $mail_body,"", "bus-train@cotrav.co","","","");
                    
                }else if ($sms_sender_id == 'COTRAV'){
                    $email_content_details = $this->getEmailContentData($admin_id);
                    
                    $mail_body = ctbusBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                    
                    if(empty($email_content_details['cc_emails']))
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], " $ref_no | New Bus Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                }
                
                //Send Email to Employees
                foreach ($oes as $oe) {
                    if ($send_email == 1) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], " $ref_no | New Bus Booking ", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id);
                            $mail_body = ctbusBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], " $ref_no | New Bus Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], " $ref_no | New Bus Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                               
                        }
                        
                    }
                }
            
                // if ($send_sms) {
                //     foreach ($oes as $oe) {
                //         if ($sms_sender_id == 'TXIVXI'){
                //             $m = "Dear " . $oe['people_name'] . ",\n\nYour Bus Booking is created.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . date('d M Y H:i', strtotime($booking_details['date_of_journey'])) . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                //             sendESMS($oe['people_contact'], $m);
                //         }else if ($sms_sender_id == 'COTRAV'){
                //             $template_name = "booking_received"; 
                //             $placeholders = [
                //                 'name' => $oe['people_name'],
                //                 'reference_no' => $booking_details['reference_no'],
                //             ];
            
                //             $sms_nodes[] = [
                //                 'template_name' => $template_name,
                //                 'contact_no' => $oe['people_contact'],
                //                 'placeholders' => $placeholders
                //             ];
                //         }
                //     }
                // }
            }
            if ($has_auth_level == '1') {
                if ($send_sms && $is_sms_sent) {
                    if ($sms_sender_id == 'TXIVXI'){
                        //sms to spoc
                        $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is created and sent for approval.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        //sendESMS($booking_details['user_contact'], $m);
                        //sms to taxivaxi
                        $m = "New Bus Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi";
                        //sendESMS('9004850047', $m);
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_pending_for_approval"; 
                    //     $placeholders = [
                    //         'name' => $booking_details['user_name'],
                    //         'reference_no' => $booking_details['reference_no'],
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $booking_details['user_contact'],
                    //         'placeholders' => $placeholders
                    //     ];

                    //     foreach ($oes as $oe) {
                            
                    //             $template_name = "booking_pending_for_approval"; 
                    //             $placeholders = [
                    //                 'name' => $oe['people_name'],
                    //                 'reference_no' => $booking_details['reference_no'],
                    //             ];
                    //             $sms_nodes[] = [
                    //                 'template_name' => $template_name,
                    //                 'contact_no' => $oe['people_contact'],
                    //                 'placeholders' => $placeholders
                    //             ];
                            
                    //     }
                    // }
                }
                
            }

            if ($has_auth_level != '1') {
                // if ($send_sms) {
                //     if ($sms_sender_id == 'COTRAV'){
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
                
                if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $ref_no = $booking_details['reference_no'];
                        $dynamicData = ['bus',$ref_no];
                        
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        
                    }
                    
                }
                //sms / email to TaxiVaxi
                //$m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                if ($sms_sender_id == 'TXIVXI'){
                    $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, "New Bus Booking - " . $booking_details['reference_no'], $m,"", "bus-train@cotrav.co","","","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                     $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, "New Bus Booking - " . $booking_details['reference_no'], $m,"", "bus-train@cotrav.co","","","");
                }
                
            }
        
        if($is_sms_sent){
            newsmstemplatefunction($sms_nodes,$sms_sender_id);
        }
        $result = array('access_token' => $token_id, 'BookingId' => $reference_no, 'Message' => "Booking Id $reference_no Added Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    private function getAllSpocBusInvoices() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $employee_id = $this->checkSpoc($token_id);
        try {
            $sql = array();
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
                $response = array('success' => "0", 'error' => 'No Result Found');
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
        
        // $user_type = $this->_request['user_type'];
        // $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'bus');
        
        try {
            $sql = mysqli_query($this->db, "SELECT b.*,i.ticket,
				u.user_name, u.email `user_email`, u.user_contact,ssi.sender_id `sms_sender_id`,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
					sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`
				from bus_bookings `b`
				left join users `u` on b.user_id = u.id
				left join bus_invoice `i` on b.invoice_id = i.id
				left join admins `a` on b.admin_id = a.id
				left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
				left join `groups` `g` on b.group_id = g.id
    			left join group_authenticater `ga` on ga.id = g.authenticater_id
    			left join subgroups `sg` on b.subgroup_id = sg.id
    			left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				where  b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $sms_sender_id = $result['sms_sender_id'];

                //$result['date_of_journey'] = date('d M Y - H:i', strtotime($result['date_of_journey']));
                //$result['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($result['pickup_datetime_taxivaxi']));
                //$result['booking_datetime'] = date('d M Y - H:i', strtotime($result['booking_datetime']));
                //$result['auth_accept_time'] = date('d M Y - H:i', strtotime($result['auth_accept_time']));
                
                $inputString = $result['time_range'];

                // Replace "::" with "to"
                $result['time_range1'] = str_replace("::", " to ", $inputString);

                $result['taxivaxi_contact'] = TAXIVAXI_BUS_TRN_NUMBER;
                $invoice_id = $result['invoice_id'];

                if ($result['status_spoc'] == '2')
                    $result['status'] = "Cancelled By SPOC";
                elseif ($result['status_employee'] == '2')
                    $result['status'] = "Cancelled By Employee";
                elseif ($result['status_spoc'] == '1' && $result['status_employee'] == '1') {
                    if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                        if (time() > strtotime($result['date_of_journey']))
                            $result['status'] = "Pending for Approval";
                        else
                            $result['status'] = "Initiated";
                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                        $result['status'] = "Rejected By Approver";
                        $result['rejected_by'] = "Approver";
                    } elseif ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                        if ($result['status_auth_taxivaxi'] == '0')
                            $result['status'] = "Approved";
                        elseif ($result['status_auth_taxivaxi'] == '1'){
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Accepted By Taxivaxi";
                            if($sms_sender_id == "COTRAV")
                                $result['status'] = "Accepted By Cotrav";
                        }
                        elseif ($result['status_auth_taxivaxi'] == '2') {
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Rejected By Taxivaxi";
                                $result['rejected_by'] = "TaxiVaxi";
                            if($sms_sender_id == "COTRAV") 
                                $result['status'] = "Rejected By Cotrav";
                                $result['rejected_by'] = "Cotrav";
                        } elseif ($result['status_auth_taxivaxi'] == '3')
                            $result['status'] = "Assigned";
                    }
                }
                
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

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT p.id,d.name as designation,
					p.people_name, p.people_email, p.people_cid, p.people_contact, pb.seat_no
					from people `p`
					left join people_bus_bookings `pb` on pb.people_id = p.id
					left join designations d on d.id = p.designation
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
				td.*, ub.user_id `spoc_id`, b.tour_type, b.rate_id, b.days, b.pickup_datetime, b.status_user,b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, r.hours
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

    private function authoneHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        try {
            $query = "CALL `authoneHome`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array('access_token' => $token_id, 'TotalBookings' => $total_bookings);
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

            $result = array('access_token' => $token_id, 'TotalBookings' => $total_bookings);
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
            $query = "SELECT b.id,b.created_type, b.reference_no, b.pickup_city, b.drop_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi,u.email `user_email`, u.user_name, u.user_contact, b.status_spoc `status_user`, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, b.assessment_code, b.reason_of_booking, i.created `invoice_created`, b.booking_datetime, b.auth_accept_time
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id
						left join bus_invoice `i` on b.invoice_id = i.id
						where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.date_of_journey < NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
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

                    //$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
                    //$rlt['auth_accept_time'] = date('d M Y - H:i', strtotime($rlt['auth_accept_time']));
                    //$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
                    //$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));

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
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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
    
    private function getAllAdminBusBookings() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];

        if (empty($page_no))
            $page_no = 1;

        $limit_from = ($page_no - 1) * 10;

        $next_limit_from = $page_no * 10;

        $has_more_bookings = '0';

        try {
            $query = "SELECT b.id,b.created_type, b.reference_no, b.pickup_city, b.drop_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi,u.email `user_email`, u.user_name, u.user_contact, b.status_spoc `status_user`, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, b.assessment_code, b.reason_of_booking, i.created `invoice_created`, b.booking_datetime, b.auth_accept_time
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id
						left join bus_invoice `i` on b.invoice_id = i.id
						where b.admin_id = '$admin_id'";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.date_of_journey < NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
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

                    //$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
                    //$rlt['auth_accept_time'] = date('d M Y - H:i', strtotime($rlt['auth_accept_time']));
                    //$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
                    //$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));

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
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, u.has_single_employee,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` left join users `u` on b.user_id = u.id LEFT JOIN admins `a` on b.admin_id = a.id LEFT JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $admin_id = $booking_details['admin_id'];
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
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                //$response = array('success' => "0", 'error' => $oes);
                //$this->response($this->json($response), 200);

                //Initiate FCM for Notification
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['user_name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['date_of_journey'])), "pickup_from" => $booking_details['pickup_city'], "drop_to" => $booking_details['drop_city'], "type" => "bus", "ContentHead" => 'Bus Booking Approved', "ContentTitle" => 'Bus Booking ' . $booking_details['reference_no'] . ' Approved', 'ContentText' => 'Your Bus Booking ' . $booking_details['reference_no'] . ' is Approved');
                $fcm = new FCM();
                
                
                
                $raised_by = $booking_details['created_type'];
                
                if($raised_by != "Employee" || $raised_by != "employee"){
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $oes, $to, $oe_name = '');
                        $this->sendAsyncEmail("sendEmail",booking_details['email'], "$ref_no | Bus Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingApprovedSpoc($booking_details,$booking_details['approver1_name'], $oes, $to, $booking_details['user_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }

                foreach($oes as $oe){
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $oes, $to, $oe['people_name']);
                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingApproved($booking_details,$booking_details['approver1_name'], $oes, $to,  $oe['people_name'],$email_content_details);
                        
                        $cc = "bus-train@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver1_email'];
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }else{
                            $cc .= ',' . $email_content_details['cc_emails'];
                            
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }
                        
                    }
                }
                
                
                // $sms_sender_id = 'COTRAV';
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour  Booking  ID  " . $booking_details['reference_no'] . "  has  been  approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendSMS($booking_details['user_contact'], $m);
                
                    //SMS to passenger
                    $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['people_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver1_contact'], $m);
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_approved"; 
                //     //SMS to Spoc
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                //     //SMS to passenger
                //     $placeholders = [
                //         'name' => $booking_details['people_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['people_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }

                //SMS/Email to TaxiVaxi
                /* $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                  sendESMS('9004850047', $m); */
                if ($sms_sender_id == 'TXIVXI'){
                    $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking " , $m,"", "bus-train@cotrav.co","","","");
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                //     sendCotravEmail(TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking " , $m);
                // }
                
                if ($sms_sender_id == 'TXIVXI'){
                    // SMS to Taxivaxi
                    $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                    sendESMS('9004850047', $m);
                }else if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['bus',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('9004850047','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        
                    }
                    
                }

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
    
    private function acceptAuthAdminBusBooking() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_id'];
        $booking_id = $this->_request['booking_id'];
        
        $admin_approver_reason = $this->_request['admin_approver_reason'];
        
        $has_single_employee = 0;
        try {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '1',admin_approve_by='$main_admin_id',admin_approver_reason='$admin_approver_reason', auth_accept_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, u.has_single_employee,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` left join users `u` on b.user_id = u.id LEFT JOIN admins `a` on b.admin_id = a.id LEFT JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $admin_id = $booking_details['admin_id'];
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
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                //$response = array('success' => "0", 'error' => $oes);
                //$this->response($this->json($response), 200);

                //Initiate FCM for Notification
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['user_name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['date_of_journey'])), "pickup_from" => $booking_details['pickup_city'], "drop_to" => $booking_details['drop_city'], "type" => "bus", "ContentHead" => 'Bus Booking Approved', "ContentTitle" => 'Bus Booking ' . $booking_details['reference_no'] . ' Approved', 'ContentText' => 'Your Bus Booking ' . $booking_details['reference_no'] . ' is Approved');
                $fcm = new FCM();
                
                
                
                $raised_by = $booking_details['created_type'];
                
                if($raised_by != "Employee" || $raised_by != "employee"){
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $oes, $to, $oe_name = '');
                       $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Bus Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingApprovedSpoc($booking_details,$booking_details['approver1_name'], $oes, $to, $booking_details['user_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }

                foreach($oes as $oe){
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $oes, $to, $oe['people_name']);
                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingApproved($booking_details,$booking_details['approver1_name'], $oes, $to,  $oe['people_name'],$email_content_details);
                        
                        $cc = "bus-train@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver1_email'];
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }else{
                            $cc .= ',' . $email_content_details['cc_emails'];
                            
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }
                        
                    }
                }
                
                
                // $sms_sender_id = 'COTRAV';
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour  Booking  ID  " . $booking_details['reference_no'] . "  has  been  approved.\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendSMS($booking_details['user_contact'], $m);
                
                    //SMS to passenger
                    $m = "Dear " . $booking_details['people_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['people_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver1_contact'], $m);
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_approved"; 
                //     //SMS to Spoc
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                //     //SMS to passenger
                //     $placeholders = [
                //         'name' => $booking_details['people_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['people_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }

                //SMS/Email to TaxiVaxi
                /* $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                  sendESMS('9004850047', $m); */
                if ($sms_sender_id == 'TXIVXI'){
                    $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>TaxiVaxi";
                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking " , $m,"", "bus-train@cotrav.co","","","");
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $m = "New Bus Booking Requested.<br><br>ID: " . $booking_details['reference_no'] . "<br><br>From: " . $booking_details['pickup_city'] . "<br>To: " . $booking_details['drop_city'] . "<br>Journey Date: " . $booking_details['date_of_journey'] . "<br>Bus Type: " . $booking_details['bus_type_priority_1'] . "<br><br>Cotrav";
                //     sendCotravEmail(TAXIVAXI_BUS_TRAIN_EMAILS, $booking_details['reference_no'] . " | New Bus Booking " , $m);
                // }
                
                if ($sms_sender_id == 'TXIVXI'){
                    // SMS to Taxivaxi
                    $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                    sendESMS('9004850047', $m);
                }else if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['bus',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('9004850047','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        
                    }
                    
                }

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
    
    private function rejectAuthAdminBusBooking() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_id'];
        $booking_id = $this->_request['booking_id'];
        $reason = $this->_request['reason_cancel'];
        $sms_nodes = array();
        $oes = array();
        try {
            
            
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),admin_reject_by='$main_admin_id',admin_reject_reason='$reason' where id = '$booking_id'");
            
            if ($query) {
                
                $sql = mysqli_query($this->db, "SELECT b.*,a.corporate_name,u.user_cid,u.user_name,u.user_contact,u.email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` inner join users `u` on b.user_id = u.id inner join admins `a` on b.admin_id = a.id inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id' and b.status_auth_taxivaxi = 0 ");
            
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $raised_by = $booking_details['created_type'];
                    $raised_id = $booking_details['created_by'];
                    
                    if($raised_by === 'Employee' || $raised_by === 'employee'){
                        $sql2 = mysqli_query($this->db, "select p.*,sga.id as auth_id from people `p` 
                        left join subgroups `sg` on p.subgroup_id = sg.id
                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                        where p.id = '$raised_id'");
                        
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $auth_id = $rlt2['auth_id'];
                    }else{
                        $sql2 = mysqli_query($this->db, "select u.*,sga.id as auth_id from users `u`
                        left join subgroups `sg` on u.subgroup_id = sg.id
                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                        where u.id = '$raised_id'");
                        
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $auth_id = $rlt2['auth_id'];
                    }
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
                } else {
                    $response = array('success' => "0", 'error' => "You are not allowed to cancel this booking!");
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
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
                // $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                // $employee_details =array();
                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     $employee_details =$em;
                // }
                
                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){
                
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingRejected($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingRejectedSpoc($booking_details, $oes,$booking_details['user_name'],$booking_details['approver1_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                

                //Email to Employees
                foreach ($oes as $oe) {
                    
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id);
                            $mail_body = ctbusBookingRejected($booking_details, $oes,$oe["people_name"],$booking_details['approver1_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    
                }
                // //Email to spoc
                // if ($sms_sender_id == 'TXIVXI'){
                //     $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                //     sendEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                // }else if ($sms_sender_id == 'COTRAV'){
                //     $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                //     sendCotravEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                // }

                // //Email to spoc
                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     if ($sms_sender_id == 'TXIVXI'){
                //         $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }else if ($sms_sender_id == 'COTRAV'){
                //         $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendCotravEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }
                // }
                
                $email_content_details = $this->getEmailContentData($admin_id);
                
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver1_contact'], $m);
                }
                else if ($sms_sender_id == 'COTRAV'){
                    $template_name = "booking_rejected_by_approver"; 
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                    
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    
                    // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Bus',$support_number,$regards];
                    
                    if($is_whatsapp_sent){
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                }

                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_approver"; 
                        $placeholders = [
                            'name' => $oe["people_name"],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        
                        // $dynamicData = [$people_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Bus',$support_number,$regards];
                        
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                        }
                        
                    }
                    
                }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                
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

    private function acceptAuthtwoBusBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        
        $has_single_employee = 0;
        try {
            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth2 = '1', auth_accept_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, u.has_single_employee,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` left join users `u` on b.user_id = u.id LEFT JOIN admins `a` on b.admin_id = a.id LEFT JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $admin_id = $booking_details['admin_id'];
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
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                //Initiate FCM for Notification
                $notification_data = array("booking_id" => $booking_id, "reference_no" => $booking_details['reference_no'], "spoc_name" => $booking_details['user_name'], "pickup_time" => date('d M Y H:i', strtotime($booking_details['date_of_journey'])), "pickup_from" => $booking_details['pickup_city'], "drop_to" => $booking_details['drop_city'], "type" => "bus", "ContentHead" => 'Bus Booking Approved', "ContentTitle" => 'Bus Booking ' . $booking_details['reference_no'] . ' Approved', 'ContentText' => 'Your Bus Booking ' . $booking_details['reference_no'] . ' is Approved');
                $fcm = new FCM();
                
                $raised_by = $booking_details['created_type'];
                
                if($raised_by != "Employee" || $raised_by != "employee"){
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $user_details, $employee_details, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no  | Bus Booking Approved", $mail_body,"","bus-train@cotrav.co","","","");
                        //Email to Employee
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingApprovedSpoc($booking_details,$booking_details['approver2_name'], $oes, $employee_details, $booking_details['user_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no  | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        //Email to Employee
                    }
                }

                foreach($oes as $oe){
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingApproved($booking_details, $user_details, $employee_details,  $oe['people_name']);
                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no  | Bus Booking Approved", $mail_body,"", "bus-train@cotrav.co","","","");
                    }
                    else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingApproved($booking_details,$booking_details['approver2_name'], $oes, $employee_details,  $oe['people_name'],$email_content_details);
                        
                        $cc = "bus-train@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver2_email'];
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no  | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }else{
                            $cc .=' ,' . $email_content_details['cc_emails'];
                            
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no  | Bus Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                        }
                    }
                }
                
                // $sms_sender_id = 'COTRAV';
                //SMS to Spoc
                if ($sms_sender_id == 'TXIVXI'){
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);
                    //SMS to Approver 2
                    $m = "Dear " . $booking_details['approver2_name'] . ",\n\nBus Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver2_contact'], $m);

                    //sms to taxivaxi
                    $m = "Bus Booking Approved.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi.";

                    //sms to neeraj
                    $m = "New Bus Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nTaxiVaxi";
                    //sendESMS('8860375872', $m);
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_approved"; 
                //     //SMS to Spoc
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];

                //     $placeholders = [
                //         'name' => $booking_details['people_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['people_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
                
                if ($sms_sender_id == 'TXIVXI'){
                    // SMS to Taxivaxi
                    $m = "New Bus Booking Requested.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nTaxiVaxi";
                    sendESMS('9004850047', $m);
                }else if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['bus',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('9004850047','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                    }
                    
                }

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
        $oes = array();
        try {
            $sql = mysqli_query($this->db, "SELECT id from bus_bookings where id = '$booking_id' and status_auth_taxivaxi = 0");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE bus_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now() where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, p.fcm_regid `employee_regid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id LEFT JOIN admins `a` on b.admin_id = a.id LEFT JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $admin_id = $booking_details['admin_id'];
                    $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                    $is_sms_sent = $booking_details['is_sms_sent'];
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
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

                // $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                // $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';

                 $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){
                
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingRejected($booking_details, $oes);
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingRejectedSpoc($booking_details, $oes,$booking_details['user_name'],$booking_details['approver1_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                

                //Email to Employees
                foreach ($oes as $oe) {
                    
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingRejected($booking_details, $oes, $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id);
                            $mail_body = ctbusBookingRejected($booking_details, $oes,$oe["people_name"],$booking_details['approver1_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    
                }
                // //Email to spoc
                // if ($sms_sender_id == 'TXIVXI'){
                //     $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                //     sendEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                // }else if ($sms_sender_id == 'COTRAV'){
                //     $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, 'rejected');
                //     sendCotravEmail($booking_details['email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                // }

                // //Email to spoc
                // foreach ($oes as $oe) {
                //     $em =  'Employee Id          : ' . $oe['people_cid'] . '<br>Name          : ' . $oe['people_name'] . '<br>Contact No          : ' . $oe['people_contact'] . '<br>Email          : ' . $oe['people_email'] . '<br><br>';
                //     if ($sms_sender_id == 'TXIVXI'){
                //         $mail_body = BusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }else if ($sms_sender_id == 'COTRAV'){
                //         $mail_body = ctBusBookingAcceptRejectToSpoc($booking_details, $user_details, $em, 'rejected');
                //         sendCotravEmail($oe['people_email'], "$ref_no - Booking Rejected By Approver", $mail_body);
                //     }
                // }
                
                $email_content_details = $this->getEmailContentData($admin_id);
                
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver1_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver1_contact'], $m);
                }
                else if ($sms_sender_id == 'COTRAV'){
                    $template_name = "booking_rejected_by_approver"; 
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                    
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    
                    // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Bus',$support_number,$regards];
                    
                    if($is_whatsapp_sent){
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                }

                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_approver"; 
                        $placeholders = [
                            'name' => $oe["people_name"],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        
                        // $dynamicData = [$people_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Bus',$support_number,$regards];
                        
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                        }
                        
                    }
                    
                }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                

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
            $query = "SELECT b.id,b.created_type, b.reference_no, b.pickup_city, b.drop_city, b.date_of_journey, b.boarding_point, b.boarding_point_taxivaxi, b.pickup_datetime_taxivaxi,u.email `user_email`, u.user_name, u.user_contact, b.status_spoc `status_user`, b.status_employee, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.is_invoice, b.assessment_code, b.reason_of_booking, i.created `invoice_created`, b.booking_datetime, b.auth_accept_time
						from bus_bookings `b`
						left join users `u` on b.user_id = u.id
						left join bus_invoice `i` on b.invoice_id = i.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')";

            switch ($booking_type) {
                case 'approved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 1 OR b.status_auth2 = 1)";
                        break;
                    }
                case 'unapproved': {
                        $query .= " AND b.date_of_journey > NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth_taxivaxi != 2) AND (b.status_auth1 = 0 AND b.status_auth2 = 0)";
                        break;
                    }
                case 'archived': {
                        $query .= " AND b.date_of_journey < NOW() AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2)";
                        break;
                    }
                case 'rejected': {
                        $query .= " AND (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)";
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

                    //$rlt['date_of_journey'] = date('d M Y - H:i', strtotime($rlt['date_of_journey']));
                    //$rlt['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
                    //$rlt['booking_datetime'] = date('d M Y - H:i', strtotime($rlt['booking_datetime']));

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
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = '#022579';

                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';
                    $status_company_color = '#022579';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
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

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,u.fcm_regid `spoc_regid`, p.fcm_regid `employee_regid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bus_bookings `b` left join users `u` on b.user_id = u.id left join people `p` on b.people_id = p.id  LEFT JOIN admins `a` on b.admin_id = a.id LEFT JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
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
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];

                // $user_details = 'Spoc Employee Id          : ' . $booking_details['user_cid'] . '<br>Name          : ' . $booking_details['user_name'] . '<br>Company Name          : ' . $booking_details['corporate_name'] . '<br>Email          : ' . $booking_details['email'] . '<br><br>';

                // $employee_details = 'Employee Id          : ' . $booking_details['people_cid'] . '<br>Name          : ' . $booking_details['people_name'] . '<br>Contact No          : ' . $booking_details['people_contact'] . '<br>Email          : ' . $booking_details['people_email'] . '<br><br>';


                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){
                
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = busBookingRejected($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id);
                        $mail_body = ctbusBookingRejectedSpoc($booking_details, $oes, $booking_details['user_name'],$booking_details['approver2_name'],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                

                //Email to Employees
                foreach ($oes as $oe) {
                    
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = busBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,"", "bus-train@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id);
                            $mail_body = ctbusBookingRejected($booking_details, $oes, $oe["people_name"],$booking_details['approver2_name'],$email_content_details);
                            
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Bus Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                        
                    
                }
                $email_content_details = $this->getEmailContentData($admin_id);
                
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['bus_support_number'];
                
                
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Bus Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);

                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver2_name'] . ",\n\nBus Booking is rejected.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['pickup_city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . TAXIVAXI_BUS_TRN_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver2_contact'], $m);
                }
                else if ($sms_sender_id == 'COTRAV'){
                    $template_name = "booking_rejected_by_approver"; 
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                    
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    
                    // $dynamicData = [$user_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                    
                    $dynamicData = [$user_name,$refno,'Bus',$support_number,$regards];
                    
                    if($is_whatsapp_sent){
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                }

                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_approver"; 
                        $placeholders = [
                            'name' => $oe["people_name"],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        
                        // $dynamicData = [$people_name,$refno,'Bus',TAXIVAXI_BUS_TRN_NUMBER];
                        
                        $dynamicData = [$people_name,$refno,'Bus',$support_number,$regards];
                        
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                        }
                    }
                    
                }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }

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
                        $this->sendAsyncEmail("sendEmail",$result['email'], "Password Reset!!", $mail_body,"", "bookings@cotrav.co","","","");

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
                        $this->sendAsyncEmail("sendEmail",$result['email'], "Password Reset!!", $mail_body,"", "bookings@cotrav.co","","","");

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
                        $this->sendAsyncEmail("sendEmail",result['email'], "Password Reset!!", $mail_body,"", "bookings@cotrav.co","","","");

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
                $result = array('access_token' => "", 'booking' => $result);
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
    
    // Get All People with Details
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
    
    public function checkAdmin($token_id) {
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
    
    private function getEmailContentData($admin_id){
        
        $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
        where admin_email_customize.admin_id = '$admin_id'");
        
        if (mysqli_num_rows($email_content) > 0) {
            $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
        }else{
            $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
        where admin_email_customize.admin_id = 0");
            $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
        }
            
        return $email_content_details;
    }
    
   private function searchTaxiBooking() {

    $token_id = $this->_request['access_token'];
    $spoc_id = $this->checkSpoc($token_id);

    $booking_id      = isset($this->_request['booking_id']) ? $this->_request['booking_id'] : '';
    $ass_code        = isset($this->_request['assessment_code']) ? $this->_request['assessment_code'] : '';
    $date_type       = isset($this->_request['date_type']) ? $this->_request['date_type'] : '';
    $from_date       = isset($this->_request['from_date']) ? $this->_request['from_date'] : '';
    $to_date         = isset($this->_request['to_date']) ? $this->_request['to_date'] : '';
    $passenger_name  = isset($this->_request['passenger_name']) ? $this->_request['passenger_name'] : '';

    $extra_where = "";

    if (!empty($booking_id)) {
        $extra_where .= " AND (b.id = '$booking_id' OR b.reference_no = '$booking_id') ";
    }

    if (!empty($ass_code)) {
        $extra_where .= " AND b.ass_code = '$ass_code' ";
    }

    if(!empty($passenger_name)){
        $extra_where .= " AND b.passenger_details LIKE '%$passenger_name%' ";
    }

     $date_type = strtolower(trim($date_type));

        if ($date_type == 'booking_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.booking_date) BETWEEN '$from_date' AND '$to_date' ";
        }

        if ($date_type == 'assign_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.assign_date) BETWEEN '$from_date' AND '$to_date' ";
        }


        if ($date_type == 'pickup_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.pickup_datetime) BETWEEN '$from_date' AND '$to_date' ";
        }


    try {

        $sql = mysqli_query($this->db, "SELECT b.*, c.name `city`,
            r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
            tm.name `taxi_model_name_o`, tt.name `taxi_type_name`,
            u.user_name, u.email `user_email`, u.user_contact,
            i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.kms_done,
            i.extra_hours_charge,i.extra_kms_charge,i.driver,i.extras,i.tax,
            i.total,i.sub_total `total`,
            ssi.sender_id `sms_sender_id`
            FROM bookings `b`
            LEFT JOIN cities `c` ON b.city_id = c.id
            LEFT JOIN rates `r` ON b.rate_id = r.id
            LEFT JOIN taxi_models `tm` ON b.taxi_model_id = tm.id
            LEFT JOIN taxi_types `tt` ON b.taxi_type_id = tt.id
            LEFT JOIN user_bookings `ub` ON ub.booking_id = b.id
            LEFT JOIN users `u` ON ub.user_id = u.id
            LEFT JOIN invoice `i` ON b.invoice_id = i.id
            LEFT JOIN admins `a` ON b.admin_id = a.id
            LEFT JOIN sms_sender_ids `ssi` ON a.sms_sender_id = ssi.id
            WHERE ub.user_id = '$spoc_id' $extra_where
        ");

        if (mysqli_num_rows($sql) > 0) {

            $all_bookings = array();   

            while ($result = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $sms_sender_id = $result['sms_sender_id'];
                $taxi_id = $result['id'];

                $status_taxivaxi = $result['status_auth_taxivaxi'];

                    switch ($status_taxivaxi) {
                        case '0':
                            $status_tv = 'Pending';
                            break;

                        case '1':
                            $status_tv = 'Accepted';
                            break;

                        case '2':
                            $status_tv = 'Rejected';
                            break;

                        case '3':
                            $status_tv = 'Assigned';
                            break;

                        default:
                            $status_tv = '';
                    }

                    $result['status_tv'] = $status_tv;


                if ($result['status_user'] == '2')
                    $result['status'] = "Cancelled By SPOC";
                elseif ($result['status_employee'] == '2')
                    $result['status'] = "Cancelled By SPOC";
                elseif ($result['status_user'] == '1' && $result['status_employee'] == '1') {

                    if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                        if (time() > strtotime($result['pickup_datetime']))
                            $result['status'] = "Pending";
                        else
                            $result['status'] = "Initiated";
                    }
                    elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                        $result['status'] = "Rejected By Approver";
                        $result['rejected_by'] = "Approver";
                    }
                    elseif ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {

                        if ($result['status_auth_taxivaxi'] == '0')
                            $result['status'] = "Approved";

                        elseif ($result['status_auth_taxivaxi'] == '1') {
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Accepted By Taxivaxi";
                            if($sms_sender_id == "COTRAV")
                                $result['status'] = "Accepted By Cotrav";
                        }

                        elseif ($result['status_auth_taxivaxi'] == '2') {
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Rejected By Taxivaxi";
                            $result['rejected_by'] = "TaxiVaxi";

                            if($sms_sender_id == "COTRAV")
                                $result['status'] = "Rejected By Cotrav";
                            $result['rejected_by'] = "Cotrav";
                        }
                        elseif ($result['status_auth_taxivaxi'] == '3')
                            $result['status'] = "Assigned";
                    }
                }

                
                if ($result['status_user'] == '2') {
                    $status_company = 'Cancelled | SPOC';
                    $status_company_color = '#DC040E';
                } elseif ($result['status_employee'] == '2') {
                    $status_company = 'Cancelled | Employee';
                    $status_company_color = '#DC040E';
                } elseif ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                    $status_company = 'Pending | Approver';
                    $status_company_color = '#F95705';
                } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                    $status_company = 'Rejected | Approver';
                    $status_company_color = '#DC040E';
                } else {
                    $status_company = 'Approved';
                    $status_company_color = '#089845';
                }

                $result['status_company'] = $status_company;

                
                switch ($result['tour_type']) {

                    case '0':
                        $result['taxivaxi_contact'] = TAXIVAXI_RADIO_NUMBER;
                        $result['tour_type'] = 'Radio';
                        break;

                    case '1':
                        $result['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                        $result['taxi_model_name'] = $result['taxi_model_name_o'];
                        $result['tour_type'] = 'Local';
                        break;

                    case '2':
                        $result['taxivaxi_contact'] = TAXIVAXI_LOC_OT_NUMBER;
                        $result['taxi_model_name'] = $result['taxi_model_name_o'];
                        $result['tour_type'] = 'Outstation';
                        break;
                }

                
                $result2 = array();

                $sql2 = mysqli_query($this->db, "SELECT
                    p.people_name, p.people_email, p.people_cid,
                    p.people_contact, pb.comment, pb.comment_date
                    FROM people `p`
                    LEFT JOIN people_bookings `pb` ON pb.people_id = p.id
                    WHERE pb.booking_id = '$taxi_id'");

                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }

                $result['People'] = $result2;

                
                array_push($all_bookings, $result);
            }

           
            $final = array(
                'access_token' => $token_id,
                'Bookings' => $all_bookings
            );

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $final
            );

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

    
    
    // private function searchBusBooking() {

       
    //     $token_id = $this->_request['access_token'];
    //     $spoc_id = $this->checkSpoc($token_id);
    //     $booking_id = $this->_request['booking_id'];


        
    //     try {
    //         $sql = mysqli_query($this->db, "SELECT b.*,i.ticket,
	// 			u.user_name, u.email `user_email`, u.user_contact,ssi.sender_id `sms_sender_id`
	// 			from bus_bookings `b`
	// 			left join users `u` on b.user_id = u.id
	// 			left join bus_invoice `i` on b.invoice_id = i.id
	// 			left join admins `a` on b.admin_id = a.id
	// 			left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
	// 			where  (b.id = '$booking_id' || b.reference_no = '$booking_id') AND b.user_id = '$spoc_id'");

    //         if (mysqli_num_rows($sql) > 0) {
    //             $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //             $sms_sender_id = $result['sms_sender_id'];
                
    //             $bus_id = $result['id'];

    //             //$result['date_of_journey'] = date('d M Y - H:i', strtotime($result['date_of_journey']));
    //             //$result['pickup_datetime_taxivaxi'] = date('d M Y - H:i', strtotime($result['pickup_datetime_taxivaxi']));
    //             //$result['booking_datetime'] = date('d M Y - H:i', strtotime($result['booking_datetime']));
    //             //$result['auth_accept_time'] = date('d M Y - H:i', strtotime($result['auth_accept_time']));

    //             $result['taxivaxi_contact'] = TAXIVAXI_BUS_TRN_NUMBER;
    //             $invoice_id = $result['invoice_id'];

    //             if ($result['status_spoc'] == '2')
    //                 $result['status'] = "Cancelled By SPOC";
    //             elseif ($result['status_employee'] == '2')
    //                 $result['status'] = "Cancelled By Employee";
    //             elseif ($result['status_spoc'] == '1' && $result['status_employee'] == '1') {
    //                 if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
    //                     if (time() > strtotime($result['date_of_journey']))
    //                         $result['status'] = "Pending";
    //                     else
    //                         $result['status'] = "Initiated";
    //                 } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
    //                     $result['status'] = "Rejected By Approver";
    //                     $result['rejected_by'] = "Approver";
    //                 } elseif ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
    //                     if ($result['status_auth_taxivaxi'] == '0')
    //                         $result['status'] = "Approved";
    //                     elseif ($result['status_auth_taxivaxi'] == '1'){
    //                         if($sms_sender_id == "TXIVXI")
    //                             $result['status'] = "Accepted By Taxivaxi";
    //                         if($sms_sender_id == "COTRAV")
    //                             $result['status'] = "Accepted By Cotrav";
    //                     }
    //                     elseif ($result['status_auth_taxivaxi'] == '2') {
    //                         if($sms_sender_id == "TXIVXI")
    //                             $result['status'] = "Rejected By Taxivaxi";
    //                             $result['rejected_by'] = "TaxiVaxi";
    //                         if($sms_sender_id == "COTRAV") 
    //                             $result['status'] = "Rejected By Cotrav";
    //                             $result['rejected_by'] = "Cotrav";
    //                     } elseif ($result['status_auth_taxivaxi'] == '3')
    //                         $result['status'] = "Assigned";
    //                 }
    //             }
                
    //                 $status_company = '';
                    

    //                 if ($result['status_spoc'] == '2') {
    //                     $status_company = 'Cancelled | SPOC';
    //                     $status_company_color = '#DC040E';
    //                 }elseif ($result['status_employee'] == '2') {
    //                     $status_company = 'Cancelled | Employee';
    //                     $status_company_color = '#DC040E';
    //                 } elseif ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
    //                     $status_company = 'Pending | Approver';
    //                     $status_company_color = '#F95705';
    //                 } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
    //                     $status_company = 'Rejected | Approver';
    //                     $status_company_color = '#DC040E';
    //                 } else {
    //                     $status_company = 'Approved';
    //                     $status_company_color = '#089845';
    //                 }
                    
    //                 $result['status_company'] = $status_company;

    //             $result2 = array();
    //             $sql2 = mysqli_query($this->db, "SELECT
	// 				p.people_name, p.people_email, p.people_cid, p.people_contact, pb.seat_no
	// 				from people `p`
	// 				left join people_bus_bookings `pb` on pb.people_id = p.id
	// 				where pb.booking_id = '$bus_id'");
    //             while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
    //                 array_push($result2, $rlt2);
    //             }
    //             $result['People'] = $result2;

    //             $result2 = array();
    //             if ($invoice_id) {
    //                 $sql2 = mysqli_query($this->db, "SELECT *
	// 					from bus_invoice
	// 					where id = '$invoice_id'");
    //                 while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
    //                     array_push($result2, $rlt2);
    //                 }
    //                 $result['InvoiceDetail'] = $result2;
    //             }
    //             $result = array('access_token' => $token_id, 'BookingDetail' => $result);
    //             $success = array('success' => "1", "error" => "", "response" => $result);
    //             $this->response($this->json($success), 200);
    //         } else {
    //             $response = array('success' => "0", 'error' => 'No Result Found');
    //             $this->response($this->json($response), 200);
    //         }
    //     } catch (Exception $e) {
    //         $response = array('success' => "0", 'error' => $e->getMessage());
    //         $this->response($this->json($response), 200);
    //     }
    // }


    private function searchBusBooking() {

    $token_id = $this->_request['access_token'];
    $spoc_id = $this->checkSpoc($token_id);



    $booking_id      = isset($this->_request['booking_id']) ? $this->_request['booking_id'] : '';
    $ass_code        = isset($this->_request['assessment_code']) ? $this->_request['assessment_code'] : '';
    $date_type       = isset($this->_request['date_type']) ? $this->_request['date_type'] : '';
    $from_date       = isset($this->_request['from_date']) ? $this->_request['from_date'] : '';
    $to_date         = isset($this->_request['to_date']) ? $this->_request['to_date'] : '';
    $passenger_name  = isset($this->_request['passenger_name']) ? $this->_request['passenger_name'] : '';

    $extra_where = "";

    if (!empty($booking_id)) {
        $extra_where .= " AND (b.id = '$booking_id' OR b.reference_no = '$booking_id') ";
    }

    if (!empty($ass_code)) {
        $extra_where .= " AND b.assessment_code = '$ass_code' ";
    }

    if (!empty($passenger_name)) {
        $extra_where .= " AND b.id IN (
            SELECT pb.booking_id
            FROM people_bus_bookings pb
            INNER JOIN people p ON p.id = pb.people_id
            WHERE p.people_name LIKE '%$passenger_name%'
        ) ";
    }


        $date_type = strtolower(trim($date_type));

        if ($date_type == 'booking_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.booking_datetime) BETWEEN '$from_date' AND '$to_date' ";
        }

        if ($date_type == 'assign_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' ";
        }

        if ($date_type == 'pickup_date' && !empty($from_date) && !empty($to_date)) {
            $extra_where .= " AND DATE(b.date_of_journey) BETWEEN '$from_date' AND '$to_date' ";
        }


    try {
        $sql = mysqli_query($this->db, "SELECT b.*, i.ticket,
            u.user_name, u.email `user_email`, u.user_contact, ssi.sender_id `sms_sender_id`
            FROM bus_bookings `b`
            LEFT JOIN users `u` ON b.user_id = u.id
            LEFT JOIN bus_invoice `i` ON b.invoice_id = i.id
            LEFT JOIN admins `a` ON b.admin_id = a.id
            LEFT JOIN sms_sender_ids `ssi` ON a.sms_sender_id = ssi.id
            WHERE b.user_id = '$spoc_id' $extra_where
        ");

        if (mysqli_num_rows($sql) > 0) {
            $bookings = array(); // Array to store multiple bookings

            while ($result = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $sms_sender_id = $result['sms_sender_id'];
                $bus_id = $result['id'];
                $invoice_id = $result['invoice_id'];

                  $status_taxivaxi = $result['status_auth_taxivaxi'];

                    switch ($status_taxivaxi) {
                        case '0':
                            $status_tv = 'Pending';
                            break;

                        case '1':
                            $status_tv = 'Accepted';
                            break;

                        case '2':
                            $status_tv = 'Rejected';
                            break;

                        case '3':
                            $status_tv = 'Assigned';
                            break;

                        default:
                            $status_tv = '';
                    }

                    $result['status_tv'] = $status_tv;

               
                $result['taxivaxi_contact'] = TAXIVAXI_BUS_TRN_NUMBER;

                if ($result['status_spoc'] == '2')
                    $result['status'] = "Cancelled By SPOC";
                elseif ($result['status_employee'] == '2')
                    $result['status'] = "Cancelled By Employee";
                elseif ($result['status_spoc'] == '1' && $result['status_employee'] == '1') {
                    if ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                        if (time() > strtotime($result['date_of_journey']))
                            $result['status'] = "Pending";
                        else
                            $result['status'] = "Initiated";
                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                        $result['status'] = "Rejected By Approver";
                        $result['rejected_by'] = "Approver";
                    } elseif ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                        if ($result['status_auth_taxivaxi'] == '0')
                            $result['status'] = "Approved";
                        elseif ($result['status_auth_taxivaxi'] == '1'){
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Accepted By Taxivaxi";
                            if($sms_sender_id == "COTRAV")
                                $result['status'] = "Accepted By Cotrav";
                        } elseif ($result['status_auth_taxivaxi'] == '2') {
                            if($sms_sender_id == "TXIVXI")
                                $result['status'] = "Rejected By Taxivaxi";
                                $result['rejected_by'] = "TaxiVaxi";
                            if($sms_sender_id == "COTRAV") 
                                $result['status'] = "Rejected By Cotrav";
                                $result['rejected_by'] = "Cotrav";
                        } elseif ($result['status_auth_taxivaxi'] == '3')
                            $result['status'] = "Assigned";
                    }
                }

                
                if ($result['status_spoc'] == '2') {
                    $status_company = 'Cancelled | SPOC';
                    $status_company_color = '#DC040E';
                } elseif ($result['status_employee'] == '2') {
                    $status_company = 'Cancelled | Employee';
                    $status_company_color = '#DC040E';
                } elseif ($result['status_auth1'] == '0' && $result['status_auth2'] == '0') {
                    $status_company = 'Pending | Approver';
                    $status_company_color = '#F95705';
                } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2') {
                    $status_company = 'Rejected | Approver';
                    $status_company_color = '#DC040E';
                } else {
                    $status_company = 'Approved';
                    $status_company_color = '#089845';
                }
                $result['status_company'] = $status_company;

              
                $people_list = array();
                $sql2 = mysqli_query($this->db, "SELECT
                    p.people_name, p.people_email, p.people_cid, p.people_contact, pb.seat_no
                    FROM people `p`
                    LEFT JOIN people_bus_bookings `pb` ON pb.people_id = p.id
                    WHERE pb.booking_id = '$bus_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($people_list, $rlt2);
                }
                $result['People'] = $people_list;

               
                $invoice_list = array();
                if ($invoice_id) {
                    $sql2 = mysqli_query($this->db, "SELECT * FROM bus_invoice WHERE id = '$invoice_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        array_push($invoice_list, $rlt2);
                    }
                    $result['InvoiceDetail'] = $invoice_list;
                }

                
                array_push($bookings, $result);
            }

            $final_result = array('access_token' => $token_id, 'Bookings' => $bookings);
            $success = array('success' => "1", "error" => "", "response" => $final_result);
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


    
    private function getFeedbackDetails()
    {
        $type_id = $this->_request['type_id'];
        
        $query = "SELECT id,feedback_detail FROM feedback_details WHERE type_id = '$type_id'";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                array_push($logs,$rlt);
            }
            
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
    
    private function getauthorize($type,$token,$booking_id,$service){
        if($type == 'spoc'){
            $id = $this->checkSpoc($token);
            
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
            $id = $this->checkAdmin($token);
            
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
            $id = $this->checkEmployee($token);
            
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
    
    
    private function allTravelPolicy(){
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkEmployee($token_id);
        
        $admin_id = $this->_request['admin_id'];
        
        $query = "SELECT 
            d.name AS designation_name,
            bbp.max_budget AS bus_budget,bbp.class as bus_class,
            fbp.max_budget AS flight_budget,fbp.cabin_class_allowed as flight_cabin_class_allowed,
            trbp.max_budget AS train_budget,trbp.quota as train_quota,
            tbp.max_budget AS taxi_budget,tbp.tour_type as taxi_tour_type,
            hbp.max_budget AS hotel_budget,hbp.tier as hotel_tier,hbp.meal_plan as hotel_meal_plan, GROUP_CONCAT(DISTINCT c.name ORDER BY c.name ASC) AS hotel_city_names,
            GROUP_CONCAT(DISTINCT hc.hotel_category ORDER BY hc.hotel_category ASC) AS hotel_categories,
            GROUP_CONCAT(DISTINCT tc.name ORDER BY tc.name ASC) AS taxi_city_names
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        LEFT JOIN bus_budget_policies bbp ON bbp.designation_id = d.id
        LEFT JOIN flight_budget_policies fbp ON fbp.designation_id = d.id
        LEFT JOIN train_budget_policies trbp ON trbp.designation_id = d.id
        LEFT JOIN taxi_budget_policies tbp ON tbp.designation_id = d.id
        LEFT JOIN hotel_budget_policies hbp ON hbp.designation_id = d.id
        LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)
        LEFT JOIN hotel_categories hc ON FIND_IN_SET(hc.id, hbp.hotel_category_id)
        LEFT JOIN cities tc ON FIND_IN_SET(tc.id, tbp.city_ids)
        WHERE p.id = '$people_id' 
        group by p.id";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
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
                        
                        $taxi = $rlt['taxi_tour_type'];
        
                        $taxi_values = explode(',', $taxi);
                        
                        $taxi_names = array();
                        
                        foreach ($taxi_values as $taxi_value) {
                            switch (trim($taxi_value)) {
                                case '1':
                                    $taxi_names[] = "Local";
                                    break;
                                case '2':
                                    $taxi_names[] = "Outstation";
                                    break;
                                case '3':
                                    $taxi_names[] = "Radio";
                                    break;
                                default:
                                    $taxi_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['taxi_eligibility'] = implode(', ', $taxi_names);
                        
                        
                        $flight = $rlt['flight_cabin_class_allowed'];
        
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
                        
                        $rlt['flight_eligibility'] = implode(', ', $flight_names);
                        
                        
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
                array_push($logs,$rlt);
            }
            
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
    
    
    public function getNotificationApproverBookings()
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.departure_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
                        AND b.status_spoc = 1 AND b.status_employee = 1 AND b.status_approver IN (0,4) AND b.status_auth_taxivaxi != 2 order by b.booking_datetime desc";
            } else if($user == "approver2") {
                $query = "SELECT b.reference_no,b.booking_datetime from flight_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') AND b.departure_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_assign = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_user = 1 and b.status_employee = 1 AND b.pickup_datetime BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
						order by b.booking_date desc";
            } else if($user == "approver2") {
                $query1 = "SELECT b.reference_no,b.booking_date from bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_assign = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_user = 1 and b.status_employee = 1 AND b.pickup_datetime BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
						order by b.booking_datetime desc"; 
            } else if($user == "approver2") {
                $query2 = "SELECT b.reference_no,b.booking_datetime from bus_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.arrival_datetime BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
						order by b.booking_date desc";
            } else if($user == "approver2") {
                $query3 = "SELECT b.reference_no,b.booking_date from hotel_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.arrival_datetime BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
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
						where b.subgroup_id in (select id from `subgroups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1  and b.date_of_journey BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
						order by b.booking_datetime desc";
            } else if($user == "approver2") {
                $query4 = "SELECT b.reference_no,b.booking_datetime from train_bookings `b`
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id') and b.is_invoice = 0 and b.status_auth1 = 0 and b.status_auth2 = 0  and b.status_spoc = 1 AND b.status_employee = 1 and b.date_of_journey BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR)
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
    
    
    private function excaltionmatrixbyadmin() {

        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];
        
        
        
        if($user == 'admin'){
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else if($user == 'approver2'){
            $admin = $this->checkAuthtwoadmin($token_id);
            $admin_id = $admin['admin_id'];
        }else if($user == 'approver1'){
            $admin = $this->checkAuthoneadmin($token_id);
            $admin_id = $admin['admin_id'];
        }else if($user == 'spoc'){
            $admin = $this->checkSpocAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else{
            $admin = $this->checkPeopleadmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        
        
        try {
            $query = "SELECT ta.email, ta.contact_no, ta.username, st.service_name, st.id as service_type_id, el.level_name, el.description
                      FROM escalation_contacts ec
                      LEFT JOIN taxivaxi_admins ta ON ta.id = ec.taxivaxi_user_id
                      LEFT JOIN service_types st ON st.id = ec.service_type_id
                      LEFT JOIN escalation_levels el ON el.id = ec.escalation_level_id
                      WHERE ec.admin_id = '$admin_id'";
            
            $sql = mysqli_query($this->db, $query);
    
            if (mysqli_num_rows($sql) > 0) {
                $groupedResults = array();
    
                // Fetch each row and group by service_type_id, including service_name
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $service_type_id = $rlt['service_type_id'];
                    $service_name = $rlt['service_name'];
    
                    // If the service_type_id doesn't exist in the groupedResults array, create an empty array
                    if (!isset($groupedResults[$service_name])) {
                        $groupedResults[$service_name] = array();
                    }
    
                    // Push the contact details to the relevant service_name group
                    array_push($groupedResults[$service_name], $rlt);
                }
    
                // Prepare the response
                $response = array(
                    'success' => "1",
                    'error' => "0",
                    'result' => $groupedResults
                );
                $this->response($this->json($response), 200);
    
            } else {
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => "No Result Found"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    public function checkPeopleadmin($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT people_access_tokens.people_id,people.admin_id from people_access_tokens 
            left join people on people.id = people_access_tokens.people_id
            where people_access_tokens.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $employee = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                // $employee_id = $employee['people_id'];
                return $employee;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    
    public function checkAuthoneadmin($token_id) {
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
					subgroup_authenticater_acess_tokens.subgroup_authenticater_id,subgroup_authenticater.admin_id from subgroup_authenticater_acess_tokens
					left join subgroup_authenticater on subgroup_authenticater.id = subgroup_authenticater_acess_tokens.subgroup_authenticater_id
 					where subgroup_authenticater_acess_tokens.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                // $user_id = $user['subgroup_authenticater_id'];
                return $user;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkAuthtwoadmin($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select group_authenticater_access_tokens.group_authenticater_id,group_authenticater.admin_id from group_authenticater_access_tokens
            left join group_authenticater on group_authenticater.id = group_authenticater_access_tokens.group_authenticater_id
            where group_authenticater_access_tokens.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                // $user_id = $user['group_authenticater_id'];
                return $user;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    
    public function checkSpocAdmin($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select users_access_tokens.user_id,users.admin_id from users_access_tokens 
            left join users on users.id = users_access_tokens.user_id
            where users_access_tokens.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                // $user_id = $user['user_id'];
                return $user;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    
    private function getBusTravelPolicyByPeople(){
        $token_id = $this->_request['access_token'];
        // $people_id = $this->checkPeople($token_id);
        
        $people_id = $this->_request['people_id'];
        
        $query = "SELECT 
            d.name AS designation_name,
            bbp.max_budget AS bus_budget,bbp.class as bus_class
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        INNER JOIN bus_budget_policies bbp ON bbp.designation_id = d.id
        WHERE p.id = '$people_id' 
        group by p.id";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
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
                        
                        
                        
                array_push($logs,$rlt);
            }
            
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
    
    private function getCabTravelPolicyByPeople(){
        $token_id = $this->_request['access_token'];
        // $people_id = $this->checkPeople($token_id);
        
        $people_id = $this->_request['people_id'];
        
        $query = "SELECT

            d.name AS designation_name,
            
            hbp.max_budget AS taxi_budget,hbp.tier as taxi_tier, GROUP_CONCAT(DISTINCT c.name
            ORDER BY c.name ASC) AS taxi_city_names
            
            FROM people p
            
            LEFT JOIN designations d ON d.id = p.designation
            
            INNER JOIN taxi_budget_policies hbp ON hbp.designation_id = d.id
            
            LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.city_ids)
            
            WHERE p.id = '$people_id'
            
            group by p.id,hbp.tier;";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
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
                        
                        
                        
                array_push($logs,$rlt);
            }
            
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
    
    
    private function acceptAuthAdminBooking()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $main_admin_id = $admin['admin_login_id'];

        $booking_id = $this->_request['booking_id'];

        $admin_approver_reason = $this->_request['admin_approver_reason'];

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT id, pickup_datetime from bookings where id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $pickup_datetime = $rlt['pickup_datetime'];

                if (strtotime($pickup_datetime) <= time()) {

                    $response = array(

                        'success' => "0",

                        'error' => 'Cannot Accept the Booking'

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                $response = array(

                    'success' => "0",

                    'error' => 'Not authorized to accept the booking'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '1', approved_date=now(),admin_approve_by='$main_admin_id',admin_approver_reason='$admin_approver_reason' where id = '$booking_id'");

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` 

                    left join rates `r` on b.rate_id = r.id 

                    left join taxi_types `tt`on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                    $raised_by = $resultb['created_type'];

                    $raised_id = $resultb['created_by'];

                    if($raised_by === 'Employee' || $raised_by === 'employee'){

                        $sql2 = mysqli_query($this->db, "select p.*,sga.id as auth_id from people `p` 

                        left join subgroups `sg` on p.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where p.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }else{

                        $sql2 = mysqli_query($this->db, "select u.*,sga.id as auth_id from users `u`

                        left join subgroups `sg` on u.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where u.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }

                // Generete common varialble for email

                $booking_details['created_type'] = $resultb['created_type'];

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['billing_entity'] = $resultb['billing_entity'];

                $booking_details['reason_booking'] = $resultb['reason_booking'];

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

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

                for ($i = 1; $i <= 1; $i ++) {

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

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Approver Details

                $sqla = mysqli_query($this->db, "SELECT

					sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`,

					ga.name `approver_2`, ga.email `email_approver_2`,

					b.id `bk_id`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,b.ass_code

					from bookings `b`

					left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id

					left join group_authenticater `ga` on b.group_id = ga.group_id

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id' group by  b.id");

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['approver_1'] = $resulta['approver_1'];

                $booking_details['email_approve_1'] = $resulta['email_approve_1'];

                $booking_details['approver_2'] = $resulta['approver_2'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $sms_sender_id = $resulta['sms_sender_id'];

                $is_whatsapp_sent = $resulta['is_whatsapp_sent'];

                $is_sms_sent = $resulta['is_sms_sent'];

                $booking_details['ass_code'] = $resulta['ass_code'];

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $booking_details['approver1_contact'] = $approver1['contact_no'];

                    $booking_details['approver_1'] = $approver1['name'];

                    $booking_details['email_approve_1'] = $approver1['email'];

                    $booking_details['approver1_cid'] = $approver1['cid'];

                }

                // Communicate to all Authtwo

                /*

                 * $mail_body = bookingDetailsToAuthtwo($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resulta['email_approve_2'],"New Booking TCS",$mail_body);

                 */

                // Communicate to Taxivaxi

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);

                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS,$booking_details['reference_no'] . " | New Taxi Booking ", $mail_body,"", "cab@cotrav.co","","","");

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $email_content_details = $this->getEmailContentData($admin_id);

                //     $mail_body = ctbookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details,$email_content_details);

                //     sendCotravEmail(cab@cotrav.co, $booking_details['reference_no'] . " | New Taxi Booking ", $mail_body);

                // }

                foreach($oes as $oe){

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes,'oe', $oe['people_name']);

                        //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);

                        $this->sendAsyncEmail("sendEmail",oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,"", "cab@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingApproved($booking_details,$booking_details['approver_1'], $user_details, $employee_details, $oes,'oe', $oe['people_name'],$email_content_details);

                        //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);

                        $cc = " cab@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['email_approve_1'];

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");

                        }else{

                            $cc .= ','.$email_content_details['cc_emails'];

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");

                        }

                    }

                }

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to Taxivaxi

                    //$m = "Dear Admin,\n\nWe have got a booking with id " . $booking_details['reference_no'] . " from " . $company_name . " Portal.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['trip'] . ".\n\nRgrds,\nTaxiVaxi.";

                    //sendESMS('9881102875', $m);

                }else if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $ref_no = $booking_details['reference_no'];

                        $dynamicData = ['cab',$ref_no];

                        

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                }

                // Email to spoc

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');

                    //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);

                    $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,"", "cab@cotrav.co","","","");

                }else if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body = cttaxiBookingApprovedSpoc($booking_details,$booking_details['approver_1'], $user_details, $employee_details, $oes, 'spoc',$email_content_details);

                    //$mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);

                    if(empty($email_content_details['cc_emails']))

                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                }

                // SMS to Spoc

                if ($sms_sender_id == 'TXIVXI') {

                    $template_name = "Taxi Booking Approved Long"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['booking_id'],

                        'pickup_location' => substr($booking_details["pickup_location"],0,29),

                        'time' => $booking_details['pickup_datetime'],

                        'trip_type' => $booking_details['package'],

                        'taxi_type' => $booking_details['car_type'],

                        'number' => $booking_details['taxivaxi_number']

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                }

                

                if ($sms_sender_id == 'TXIVXI'){

                    

                    // SMS to Approver 1

                    $m = "Dear " . $booking_details['approver_1'] . ",\n\nBooking with id " . $booking_details['booking_id'] . " has been accepted.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    // sendESMS($resulta['contact_approver_1'], $m);

                }

                

                // Communicate to all employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                if ($resultb['tour_type'] == '0') {

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        if ($sms_sender_id == 'TXIVXI'){

                            $template_name = "Taxi Booking From SPOC"; 

                            $placeholders = [

                                'name' => $resultt['people_name'],

                                'reference_no' => $booking_details['booking_id'],

                                'from' => $booking_details['name'],

                                'pickup_location' => substr($booking_details["pickup_location"],0,29),

                                'time' => $booking_details['pickup_datetime'],

                                'trip_type' => $booking_details['package'],

                                'taxi_type' => $booking_details['car_type'],

                                'number' => 'SPOC number'

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $resultt['people_contact'],

                                'placeholders' => $placeholders

                            ];

                        }

                        

                    }

                }

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);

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
    
    private function rejectAuthAdminBooking()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $main_admin_id = $admin['admin_id'];

        $booking_id = $this->_request['booking_id'];

        $reason = $this->_request['reason_cancel'];

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT id from bookings where id = '$booking_id' and status_auth_taxivaxi = 0");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'You are not allowed to cancel this booking!'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason', rejected_date=now(),admin_reject_by='$main_admin_id',admin_reject_reason='$reason' where id = '$booking_id'");

            if ($query) {

                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` left join rates `r`

					on b.rate_id = r.id left join taxi_types `tt`

					on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                    $raised_by = $resultb['created_type'];

                    $raised_id = $resultb['created_by'];

                    if($raised_by === 'Employee' || $raised_by === 'employee'){

                        $sql2 = mysqli_query($this->db, "select p.*,sga.id as auth_id from people `p` 

                        left join subgroups `sg` on p.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where p.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }else{

                        $sql2 = mysqli_query($this->db, "select u.*,sga.id as auth_id from users `u`

                        left join subgroups `sg` on u.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where u.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }

                // Generete common varialble for email

                // $pickup_datetime = date();

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $booking_details = $resultb;

                $booking_details['created_type'] = $resultb['created_type'];

                $booking_details['cancel_reason'] = $resultb['cancel_reason'];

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

                // Generate spoc details for email

                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,

					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from user_bookings `b`

					left join users `u` on b.user_id = u.id

					left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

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

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Dis - approver Details

                $sqla = mysqli_query($this->db, "SELECT

					name `disapprover_1`, contact_no `contact_disapprover_1`

					from subgroup_authenticater

					where id = '$auth_id' ");

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['disapprover_1'] = $resulta['disapprover_1'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                // $response = array(

                //     'success' => "0",

                //     'error' => $sms_sender_id

                // );

                // $this->response($this->json($response), 200);

                // Communicate to spocs

                if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'spoc');

                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,"", "cab@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingRejectedSpoc($booking_details,$booking_details['disapprover_1'] ,$user_details, $employee_details, $oes, 'spoc',$resultt['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . "  | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                }

                // Email to Employees

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);

                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,"", "cab@cotrav.co","","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cttaxiBookingRejected($booking_details,$booking_details['disapprover_1'], $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }else{

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to SPOC

                    $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                    // SMS to approver 1

                    $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";

                    // sendESMS($resulta['contact_disapprover_1'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                    $dynamicData = [$user_name,$refno,'Cab',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                // Communicate to all employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);

                 * }

                 */

                // SMS to all Employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $m = "Dear ".$resultt['people_name'].",\n\nYour Booking Id ".$booking_details['reference_no']." has been rejected by ".$booking_details['disapprover_1'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi";

                 * sendESMS('+91'.$resultt['people_contact'], $m);

                 * }

                 */

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe["people_name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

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
    
    
    private function adminDashboard() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        try {
            $query = "CALL `adminHome`($admin_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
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
        $link = "https://demo.cotrav.co/ResetPassword";
        
        
        $encryptedEmail = urlencode(base64_encode($email));
        
        $link = $link . '/' .$encryptedEmail;
        
        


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
                        
                        $email_content_details = $this->getEmailContentData($spoc_details['admin_id']);
                        $short_name = $email_content_details['short_name'];
                        $regards = $email_content_details['regards'];
                            
                        $body = "Dear " . $name . ",<br><br>Welcome to $short_name!!!<br><br>Please click the link below to reset your password:<br><br> $link <br><br>Regards,<br>$regards Team";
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
    
    private function changePassword() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $email = $this->_request['email'];
        $email = base64_decode(urldecode($email));
        
        $password = $this->_request['password'];
        $confirm_password = $this->_request['confirm_password'];
        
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
         $cmd = "php /home/taxivaxi/public_html/demo/public_html/mapi/v3/background_email.php "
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
}

// Initiiate Library
$api = new API;
$api->processApi();
?>
