<?php

ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "../mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");
// require_once('../phpMailer/class.phpmailer.php');

//define('BASE_PATH','http://business.tv/images/');
define('BASE_PATH', 'https://corporate.taxivaxi.com/images/');
require_once __DIR__ . "/../flights/ct_mail_templates.php";

define('BASE_FILE_PATH', 'C:/wamp64/www/corp.tv/public_html/images/');



//define("TAXIVAXI_VOUCHER_EMAILS","balwant@taxivaxi.in");
define("TAXIVAXI_VOUCHER_EMAILS", "balwant@taxivaxi.in,balwant@taxivaxi.in,balwant@taxivaxi.in");

class API extends REST {

    public $data = "";
    private $db = NULL;

    // Helper Functions
    public function __construct() {
        parent::__construct();    // Init parent contructor
        $this->dbConnect();     // Initiate Database connection
    }

    public function __destruct() {
        $this->dbClose();     // Initiate Database connection
    }

    private function dbConnect() {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db)
            mysqli_select_db($this->db, DB);
    }

    private function dbClose() {
        mysqli_close($this->db);
    }

    public function processApi() {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".
    }

    function getData($query) {
        $result = mysqli_query($this->db, $query);
        $data = array();
        foreach ($result as $row) {
            $data[] = $row;
        }

        return $data;
    }

//----------------------------------GROUPS------------------------------//
    //Get All Groups with Details
    private function getAllGroups() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT
					g.*,
					a.corporate_name, a.budget `admin_budget`, a.expense `admin_expense`,
					a.allocated `admin_allocated`, a.unallocated `admin_unallocated`,
					ga.name `group_auth_name`, ga.email `group_auth_email`, ga.cid `group_auth_cid` ,
					ga.contact_no `group_auth_contact`
					from `groups` `g`
					left join admins `a` on g.admin_id = a.id
					inner join group_authenticater `ga` on ga.id = g.authenticater_id");

            $sql2 = mysqli_query($this->db, "select budget, unallocated from admins where id='$admin_id'");
            $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $temp = array('group_id' => $rlt['id'], 'admin_id' => $rlt['admin_id'],
                        'group_name' => $rlt['group_name'], 'zone_name' => $rlt['zone_name'], 'admin_name' => $rlt['corporate_name'],
                        'budget' => $rlt['budget'], 'admin_budget' => $rlt['admin_budget'],
                        'expense' => $rlt['expense'], 'admin_expense' => $rlt['admin_expense'],
                        'allocated' => $rlt['allocated'], 'admin_allocated' => $rlt['admin_allocated'],
                        'unallocated' => $rlt['unallocated'], 'admin_unallocated' => $rlt['admin_unallocated'],
                        'is_radio' => $rlt['is_radio'], 'is_outstation' => $rlt['is_outstation'],
                        'group_auth_name' => $rlt['group_auth_name'], 'group_auth_email' => $rlt['group_auth_email'],
                        'group_auth_cid' => $rlt['group_auth_cid'], 'group_auth_contact' => $rlt['group_auth_contact']);

                    array_push($result, $temp);
                }
                $result = array('access_token' => $token_id, 'Groups' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result, 'admin_unallocated' => $rlt2['unallocated']);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => $sql, 'error' => 'No Result Found', 'id' => $admin_id,
                    'admin_budget' => $rlt2['budget'], 'admin_unallocated' => $rlt2['unallocated']);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => $sql, 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Add group
    private function addGroup() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $company_id = $this->_request['company_id'];
        $group_name = $this->_request['group_name'];

        $group_details['zone_name'] = $this->_request['zone_name'];
        $budget = $this->_request['budget'];
        $auth_cid = $this->_request['auth_cid'];
        $auth_name = $this->_request['auth_name'];
        $auth_contact = $this->_request['auth_contact'];
        $auth_email = $this->_request['auth_email'];
        $auth_password = $this->_request['auth_password'];
        $enc_pwd = md5($auth_password);
        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];
        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $is_meal = $this->_request['is_meal'];

        if (empty($budget)) {
            $budget = 0;
        }



        try {
            //Add new group
            mysqli_query($this->db, "INSERT into `groups` (admin_id,group_name,zone_name,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$company_id','$group_name','$zone_name', '$is_radio', '$is_local', '$is_outstation', '$is_bus', '$is_train', '$is_hotel', '$is_flight', '$is_meal')");

            $new_id = mysqli_insert_id($this->db);



            if ($new_id) {

                $result = array('group_id' => $new_id, 'message' => 'Group Added Successfully');

                //Update admins allocated and unallocated field
                $sql = mysqli_query($this->db, "SELECT contact_no, email, allocated, unallocated, corporate_name from admins where id = '$admin_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                $admin_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                $company_name = $rlt['corporate_name'];
                mysqli_query($this->db, "UPDATE admins SET allocated = '$admin_new_allocated', unallocated = '$admin_new_unallocated' where id = '$admin_id'");

                //Add new group Authenticator

                $sql = mysqli_query($this->db, "SELECT id from group_authenticater where email = '$auth_email' ");

                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_id = $rlt['id'];
                } else {

                    mysqli_query($this->db, "INSERT into group_authenticater (group_id, cid, name, contact_no, email, password, admin_id, access_token) VALUES ('$new_id','$auth_cid','$auth_name','$auth_contact','$auth_email', '$enc_pwd', '$company_id','$enc_pwd')");
                    $group_id = mysqli_insert_id($this->db);
                }

                //Update Groups auath_id
                $query = mysqli_query($this->db, "UPDATE `groups` SET authenticater_id='$group_id' WHERE id = $new_id");

                //Send Email
                $mail_body = sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email,
                        $auth_password, $rlt['contact_no'], $rlt['email']);
                $this->sendAsyncEmail("sendEmail",$auth_email, "[" . $company_name . "] Registered as Approver Level 2", $mail_body,"", "bookings@cotrav.co","","","");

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

    //View Group
    private function viewGroup() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $group_id = $this->_request['group_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					g.*,
					ga.name `auth_name`, ga.email `auth_email`, ga.cid `auth_cid`, ga.contact_no `auth_contact_no`
					from `groups` `g`
					left join group_authenticater `ga` on g.authenticater_id  = ga.id
					where g.id = '$group_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array('access_token' => $token_id, 'Group' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Group Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Edit Group
    private function editGroup() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $company_id = $this->_request['company_id'];
        $group_id = $this->_request['group_id'];
        $group_name = $this->_request['group_name'];
        $zone_name = $this->_request['zone_name'];
        $auth_cid = $this->_request['auth_cid'];
        $auth_name = $this->_request['auth_name'];
        $auth_email = $this->_request['auth_email'];
        $auth_contact_no = $this->_request['auth_contact_no'];
        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];
        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $is_meal = $this->_request['is_meal'];

        try {
            //Get old value of `groups` budget
            $sql2 = mysqli_query($this->db, "SELECT budget from `groups` where id = '$group_id' ");
            $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
            $old_budget = floatval($rlt2['budget']);
            $diff = floatval($budget) - floatval($old_budget);

            $queryUpdate = "UPDATE `groups` SET admin_id ='$company_id', group_name='$group_name', zone_name='$zone_name', is_radio = '$is_radio', is_local = '$is_local', is_outstation = '$is_outstation', is_bus='$is_bus', is_train = '$is_train', is_hotel = '$is_hotel', is_flight = '$is_flight', is_meal = '$is_meal' WHERE id = $group_id";
            $query = mysqli_query($this->db, $queryUpdate);


            $query2 = mysqli_query($this->db, "UPDATE group_authenticater SET name='$auth_name', cid='$auth_cid',email='$auth_email',contact_no='$auth_contact_no' WHERE id = (SELECT authenticater_id from `groups` where id = '$group_id')");

            if ($query) {
                $result = array('user_id' => $user_id, 'message' => 'Group Updated Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                //Update admins allocated and unallocated field
                $sql = mysqli_query($this->db, "SELECT allocated, unallocated from admins where id = '$admin_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                if ($dff >= 0) {
                    $admin_new_allocated = floatval($rlt['allocated']) + floatval($diff);
                    $admin_new_unallocated = floatval($rlt['unallocated']) - floatval($diff);
                } else {
                    $admin_new_allocated = floatval($rlt['allocated']) - floatval($diff);
                    $admin_new_unallocated = floatval($rlt['unallocated']) + floatval($budget);
                }

                mysqli_query($this->db, "UPDATE admins SET allocated = '$admin_new_allocated', unallocated = '$admin_new_unallocated' where id = '$admin_id'");

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not edit!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Delete Group
    private function deleteGroup() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $group_id = $this->_request['group_id'];

        try {
            //Get `groups` budget
            $sql = mysqli_query($this->db, "SELECT budget,authenticater_id from `groups` where id = '$group_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $group_budget = floatval($rlt['budget']);
            $authenticater_id = floatval($rlt['authenticater_id']);

            $query1 = mysqli_query($this->db, "DELETE FROM group_authenticater WHERE id = $authenticater_id");

            $query = mysqli_query($this->db, "DELETE FROM `groups` WHERE id = $group_id");

            //get admins current allocated and inallocated
            $sql = mysqli_query($this->db, "SELECT allocated, unallocated from admins where id = '$admin_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $admin_allocated = floatval($rlt['allocated']) - $group_budget;
            $admin_unallocated = floatval($rlt['unallocated']) + $group_budget;

            //update admins allocated and unallocated
            $query111 = mysqli_query($this->db, "UPDATE admins SET allocated = '$admin_allocated', unallocated = '$admin_unallocated' where id = '$admin_id'");
            if ($query) {
                $result = array('group_id' => $group_id, 'message' => 'Group Deleted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => $qq);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //----------------------------------SUB-GROUPS------------------------------//
    //Get All Subgroups with Details
    private function getAllSubgroups() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT
					sg.*,
					a.corporate_name, a.budget `admin_budget`, a.expense `admin_expense`,
					a.allocated `admin_allocated`, a.unallocated `admin_unallocated`,
					g.group_name, g.budget `group_budget`, g.expense `group_expense`,
					g.allocated `group_allocated`, g.unallocated `group_unallocated`,
					g.is_radio `group_is_radio`, g.is_outstation `group_is_outstation`, g.is_bus `group_is_bus`,
					sga.name `subgroup_auth_name`, sga.email `subgroup_auth_email`, sga.cid `subgroup_auth_cid`,
					sga.contact_no `subgroup_auth_contact`
					from subgroups `sg`
					left join `groups` `g` on sg.group_id = g.id
					left join admins `a` on sg.admin_id = a.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $temp = array('subgroup_id' => $rlt['id'], 'group_id' => $rlt['group_id'], 'admin_id' => $rlt['admin_id'],
                        'subgroup_name' => $rlt['subgroup_name'], 'group_name' => $rlt['group_name'], 'admin_name' => $rlt['corporate_name'],
                        'budget' => $rlt['budget'], 'group_budget' => $rlt['group_budget'], 'admin_budget' => $rlt['admin_budget'],
                        'expense' => $rlt['expense'], 'group_expense' => $rlt['group_expense'], 'admin_expense' => $rlt['admin_expense'],
                        'allocated' => $rlt['allocated'], 'group_allocated' => $rlt['group_allocated'], 'admin_allocated' => $rlt['admin_allocated'],
                        'unallocated' => $rlt['unallocated'], 'group_unallocated' => $rlt['group_unallocated'], 'admin_unallocated' => $rlt['admin_unallocated'],
                        'is_radio' => $rlt['is_radio'], 'group_is_radio' => $rlt['group_is_radio'],
                        'is_outstation' => $rlt['is_outstation'], 'group_is_outstation' => $rlt['group_is_outstation'],
                        'subgroup_auth_name' => $rlt['subgroup_auth_name'], 'subgroup_auth_email' => $rlt['subgroup_auth_email'],
                        'subgroup_auth_cid' => $rlt['subgroup_auth_cid'], 'subgroup_auth_contact' => $rlt['subgroup_auth_contact']);

                    array_push($result, $temp);
                }
                $result = array('access_token' => $token_id, 'Subgroups' => $result);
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

    //Add subgroup
    private function addSubgroup() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $company_id = $this->_request['company_id'];
        $group_id = $this->_request['group_id'];
        $subgroup_name = $this->_request['subgroup_name'];
        $budget = $this->_request['budget'];

        if (empty($budget)) {
            $budget = 0;
        }

        $auth_cid = $this->_request['auth_cid'];
        $auth_name = $this->_request['auth_name'];
        $auth_contact = $this->_request['auth_contact'];
        $auth_email = $this->_request['auth_email'];
        $auth_password = $this->_request['auth_password'];
        $enc_pwd = md5($auth_password);
        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];
        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $is_meal = $this->_request['is_meal'];

        try {
            //Add new group
            mysqli_query($this->db, "INSERT into subgroups (admin_id,group_id,subgroup_name,budget,unallocated,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$company_id','$group_id','$subgroup_name','$budget', '$budget', '$is_radio', '$is_local','$is_outstation', '$is_bus', '$is_train', '$is_hotel', '$is_flight', '$is_meal')");

            $new_id = mysqli_insert_id($this->db);
            if ($new_id) {

                $result = array('subgroup_id' => $new_id, 'message' => 'Sub-group Added Successfully');

                //Update `groups` allocated and unallocated field
                $sql = mysqli_query($this->db, "SELECT g.allocated, g.unallocated, a.corporate_name from `groups` `g` left join admins `a` on g.admin_id=a.id where g.id = '$group_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $group_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                $group_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                $company_name = $rlt['corporate_name'];
                mysqli_query($this->db, "UPDATE `groups` SET allocated = '$group_new_allocated', unallocated = '$group_new_unallocated' where id = '$group_id'");

                //Add new group Authenticator
                $sql = mysqli_query($this->db, "SELECT id from subgroup_authenticater where email = '$auth_email' ");

                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $subgroup_id = $rlt['id'];
                } else {


                    mysqli_query($this->db, "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, password, admin_id, access_token) VALUES ('$new_id','$auth_cid','$auth_name','$auth_contact','$auth_email', '$enc_pwd', '$company_id','$enc_pwd')");
                    $subgroup_id = mysqli_insert_id($this->db);
                }
                //Update Groups auath_id
                $query = mysqli_query($this->db, "UPDATE subgroups SET authenticater_id='$subgroup_id' WHERE id = $new_id");

                //Send Email to Auth 1
                $sql = mysqli_query($this->db, "SELECT * from admins where id = '$admin_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $mail_body = sendRegistrationEmailToAuthenticator1($auth_name, $subgroup_name, $auth_email,
                        $auth_password, $rlt['contact_no'], $rlt['email']);
                 $this->sendAsyncEmail("sendEmail",$auth_email, "[" . $company_name . "] Registered as Approver Level 1", $mail_body,"", "bookings@cotrav.co","","","");

                $success = array('success' => "1", "error" => $qq, "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage() . " " . $e->getLine());
            $this->response($this->json($response), 200);
        }
    }

    //View Subgroup
    private function viewSubgroup() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $subgroup_id = $this->_request['subgroup_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					sg.*,
					g.is_radio `group_is_radio`, g.is_local `group_is_local`, g.is_outstation `group_is_outstation`, g.is_bus `group_is_bus`, g.is_train `group_is_train`, g.is_hotel `group_is_hotel`, g.is_flight `group_is_flight`, g.is_meal `group_is_meal`, g.unallocated `group_unallocated`,
					sga.name `auth_name`, sga.email `auth_email`, sga.cid `auth_cid`, sga.contact_no `auth_contact_no`
					from subgroups `sg`
					left join `groups` `g` on sg.group_id = g.id
					left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
					where sg.id = '$subgroup_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array('access_token' => $token_id, 'Subgroup' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Subgroup Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Edit Subgroup
    private function editSubgroup() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $subgroup_id = $this->_request['subgroup_id'];
        $company_id = $this->_request['company_id'];
        $group_id = $this->_request['group_id'];
        $subgroup_name = $this->_request['subgroup_name'];
        $budget = $this->_request['budget'];

        if (empty($budget))
            $budget = 0;

        $auth_cid = $this->_request['auth_cid'];
        $auth_name = $this->_request['auth_name'];
        $auth_email = $this->_request['auth_email'];
        $auth_contact_no = $this->_request['auth_contact_no'];
        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];
        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $is_meal = $this->_request['is_meal'];

        try {
            //Get old value of subgroup budget and old value of subgroup groupid
            $sql2 = mysqli_query($this->db, "SELECT budget, group_id from subgroups where id = '$subgroup_id' ");
            $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
            $old_budget = floatval($rlt2['budget']);
            $old_group_id = $rlt2['group_id'];
            $diff = floatval($budget) - floatval($old_budget);



            $query = mysqli_query($this->db, "UPDATE subgroups SET admin_id='$company_id', group_id = '$group_id',  subgroup_name='$subgroup_name', budget='$budget', is_radio = '$is_radio', is_local = '$is_local', is_outstation = '$is_outstation', is_bus = '$is_bus', is_train = '$is_train', is_hotel = '$is_hotel', is_flight = '$is_flight', is_meal = '$is_meal' WHERE id = '$subgroup_id'");

            $query2 = mysqli_query($this->db, "UPDATE subgroup_authenticater SET name='$auth_name', cid='$auth_cid',email='$auth_email',contact_no='$auth_contact_no' where subgroup_id = '$subgroup_id'");


            if ($query) {
                $result = array('subgroup_id' => $subgroup_id, 'message' => 'Subgroup Updated Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                //Update `groups` allocated and unallocated field
                $sql = mysqli_query($this->db, "SELECT allocated, unallocated from `groups` where id = '$group_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                if ($old_group_id == $group_id) {
                    if ($dff >= 0) {
                        $group_new_allocated = floatval($rlt['allocated']) + floatval($diff);
                        $group_new_unallocated = floatval($rlt['unallocated']) - floatval($diff);
                    } else {
                        $group_new_allocated = floatval($rlt['allocated']) - floatval($diff);
                        $group_new_unallocated = floatval($rlt['unallocated']) + floatval($budget);
                    }
                    mysqli_query($this->db, "UPDATE `groups` SET allocated = '$group_new_allocated', unallocated = '$group_new_unallocated' where id = '$group_id'");
                } else {
                    $sql3 = mysqli_query($this->db, "SELECT allocated, unallocated from `groups` where id = '$old_group_id' ");
                    $rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);

                    $new_group_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                    $new_group_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                    mysqli_query($this->db, "UPDATE `groups` SET allocated = '$new_group_new_allocated', unallocated = '$new_group_new_unallocated' where id = '$group_id'");

                    $old_group_new_allocated = floatval($rlt3['allocated']) - floatval($old_budget);
                    $old_group_new_unallocated = floatval($rlt3['unallocated']) + floatval($old_budget);
                    mysqli_query($this->db, "UPDATE `groups` SET allocated = '$old_group_new_allocated', unallocated = '$old_group_new_unallocated' where id = '$old_group_id'");
                }

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not edit!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Delete Subgroup
    private function deleteSubgroup() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $subgroup_id = $this->_request['subgroup_id'];

        try {
            //Get subgroups budget
            $sql = mysqli_query($this->db, "SELECT budget, group_id from subgroups where id = '$subgroup_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $subgroup_budget = floatval($rlt['budget']);
            $group_id = $rlt['group_id'];

            $query = mysqli_query($this->db, "DELETE FROM subgroups WHERE id = $subgroup_id");

            //get `groups` current allocated and inallocated
            $sql = mysqli_query($this->db, "SELECT allocated, unallocated from `groups` where id = '$group_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $group_allocated = floatval($rlt['allocated']) - $subgroup_budget;
            $group_unallocated = floatval($rlt['unallocated']) + $subgroup_budget;

            //update `groups` allocated and unallocated
            $query = mysqli_query($this->db, "UPDATE `groups` SET allocated = '$group_allocated', unallocated = '$group_unallocated' where id = '$group_id'");
            if ($query) {
                $result = array('group_id' => $group_id, 'message' => 'Sub-group Deleted Successfully');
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

    //----------------------------------Spocs -Dashboard------------------------------//
    //Get All Spocs with Details
    private function getAllSpocs() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $is_download = $this->_request['is_download'];
        $only_active = $this->_request['only_active'];

        if (!$user_type || $user_type == 'cadmin') {
            $admin = $this->checkTaxivaxiAdmin($token_id);
            // $admin_id = $admin['admin_id'];
             $admin_id = $admin;
        } else {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $this->_request['admin_id'];
        }

        try {


            if ($admin_id)
                $query .= " AND u.admin_id = '$admin_id'";
            if ($only_active == 'yes')
                $query .= " AND u.status = 1";

            $sql = mysqli_query($this->db, "SELECT u.*,a.corporate_name, sg.subgroup_name, sg.budget `subgroup_budget`, sg.expense `subgroup_expense`, sg.allocated `subgroup_allocated`, sg.unallocated `subgroup_unallocated`, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, g.group_name
				from users `u` left join subgroups `sg` on u.subgroup_id = sg.id left join `groups` `g` on sg.group_id = g.id left join admins `a` on u.admin_id = a.id WHERE 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['corporate_name'] = $rlt['corporate_name'];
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
                $result = array('access_token' => $token_id, 'Employees' => $result);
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

    //Add Spoc
    private function addSpoc() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];



        $company_id = $this->_request['company_id'];
        $subgroup_id = $this->_request['subgroup_id'];
        $group_id = $this->_request['group_id'];
        $user_cid = $this->_request['user_cid'];
        $user_name = $this->_request['user_name'];
        $user_contact = $this->_request['user_contact'];
        $email = $this->_request['email'];
        $username = $this->_request['username'];



        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];
        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $is_meal = $this->_request['is_meal'];
        $is_frro = $this->_request['is_frro'];


        $password = $this->randomPassword();
        $enc_pwd = md5($password);



        try {


            //Add Spoc

            mysqli_query($this->db, "INSERT into users (admin_id,subgroup_id,group_id,user_cid,user_name,user_contact,email,username,password,budget,is_radio,is_local,is_outstation, is_bus,is_train,is_hotel,is_flight,is_meal, is_frro) VALUES ('$company_id','$subgroup_id','$group_id','$user_cid','$user_name', '$user_contact','$email', '$email', '$enc_pwd',0, '$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal','$is_frro')");


            $new_id = mysqli_insert_id($this->db);
            if ($new_id) {


                //Update subgroups allocated and unallocated field
                $sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $subgroup_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                $subgroup_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                mysqli_query($this->db, "UPDATE subgroups SET allocated = '$subgroup_new_allocated', unallocated = '$subgroup_new_unallocated' where id = '$subgroup_id'");

                //Send Email to Auth 1
                $sql = mysqli_query($this->db, "SELECT * from admins where id = '$admin_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                if ($is_frro == '0') {
                    $mail_body = sendRegistrationEmailToAuthenticatorSpoc($user_name, $email,$password, $rlt['contact_no'], $rlt['email']);
                     $this->sendAsyncEmail("sendEmail",$email, $company_name . " | Registered as Spoc", $mail_body,"", "bookings@cotrav.co","","","");
                } else {
                    $mail_body = 'Dear ' . $user_name . ',<br><br>You have been added as an User on TaxiVaxi Portal.<br><br>
			<u><b>Login Details:</b></u><br>URL: https://corporate.taxivaxi.com/frro-emp-login<br>Email: ' . $username . '<br>Password: ' . $password . '<br><br>For any query you can reach your Administrator at +91 ' . $admin['contact_no'] . ' or mail at ' . $admin['email'] . '<br><br>Best Regards,<br>TaxiVaxi Corporate Team<br>corporate@taxivaxi.com';
                     $this->sendAsyncEmail("sendEmail",$email, $company_name . " | Registered as User", $mail_body,"", "bookings@cotrav.co","","","");
                }


                //Send SMS to spoc
                $m = "Dear " . $user_name . ",\n\nYou have been registered as Spoc.\nUsername: " . $email . ".\nPassword: " . $password . ".\nUrl: https://corporate.taxivaxi.com/login\n\n" .
                        "Please call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                //sendESMS($user_contact, $m);

                $success = array('success' => "1", "error" => "", "response" => "Spoc Added Successfully");
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage() . " " . $e->getLine());
            $this->response($this->json($response), 200);
        }
    }

    //View Spoc
    private function viewSpoc() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = $this->_request['admin_id'];
        if (strtolower($user_type) != "taxivaxi") {
            $admin = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $employee_id = $this->_request['spoc_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT e.*, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, sg.is_bus `subgroup_is_bus`, sg.is_train `subgroup_is_train`, sg.is_hotel `subgroup_is_hotel`, sg.is_flight `subgroup_is_flight`, sg.is_meal `subgroup_is_meal`, sg.unallocated `subgroup_unallocated` from users `e` left join subgroups `sg` on e.subgroup_id = sg.id where e.id = '$employee_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                $taxi_rm_string=$result['taxi_rm_ids'];
                $taxi_rm_array=explode(',',$taxi_rm_string);
                
                $bus_rm_string=$result['bus_rm_ids'];
                $bus_rm_array=explode(',',$bus_rm_string);
                
                $train_rm_string=$result['train_rm_ids'];
                $train_rm_array=explode(',',$train_rm_string);
                
                $hotel_rm_string=$result['hotel_rm_ids'];
                $hotel_rm_array=explode(',',$hotel_rm_string);
                
                $flight_rm_string=$result['flight_rm_ids'];
                $flight_rm_array=explode(',',$flight_rm_string);
                
                $taxi_rms = [];
                $bus_rms = [];
                $train_rms = [];
                $hotel_rms = [];
                $flight_rms = [];
                 
                foreach($taxi_rm_array as $taxi_rm){
                  $sql=mysqli_query($this->db,"SELECT username,email,contact_no from taxivaxi_admins where id='$taxi_rm'");   
                  $taxi_rms[] =mysqli_fetch_array($sql,MYSQLI_ASSOC);
                }
                 $result['taxi_rm'] = $taxi_rms;
                 
                foreach($bus_rm_array as $bus_rm){
                  $sql=mysqli_query($this->db,"SELECT username,email,contact_no from taxivaxi_admins where id='$bus_rm'");   
                  $bus_rms[] =mysqli_fetch_array($sql,MYSQLI_ASSOC);
                }
                 $result['bus_rm'] = $bus_rms;
                 
                foreach($train_rm_array as $train_rm){
                  $sql=mysqli_query($this->db,"SELECT username,email,contact_no from taxivaxi_admins where id='$train_rm'");   
                  $train_rms[] =mysqli_fetch_array($sql,MYSQLI_ASSOC);
                }
                 $result['train_rm'] = $train_rms;
                 
                foreach($hotel_rm_array as $hotel_rm){
                  $sql=mysqli_query($this->db,"SELECT username,email,contact_no from taxivaxi_admins where id='$hotel_rm'");   
                  $hotel_rms[] =mysqli_fetch_array($sql,MYSQLI_ASSOC);
                }
                 $result['hotel_rm'] = $hotel_rms;
                 
                foreach($flight_rm_array as $flight_rm){
                  $sql=mysqli_query($this->db,"SELECT username,email,contact_no from taxivaxi_admins where id='$flight_rm'");   
                  $flight_rms[] =mysqli_fetch_array($sql,MYSQLI_ASSOC);
                }
                 $result['flight_rm'] = $flight_rms;


                $result = array('access_token' => $token_id, 'Employee' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Edit Spoc
    private function editSpoc() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $user_id = $this->_request['spoc_id'];

        $company_id = $this->_request['company_id'];
        $subgroup_id = $this->_request['subgroup_id'];
        $group_id = $this->_request['group_id'];


        $user_cid = $this->_request['user_cid'];
        $user_name = $this->_request['user_name'];
        $user_contact = $this->_request['user_contact'];
        $email = $this->_request['email'];
        $username = $this->_request['username'];

        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];
        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $is_meal = $this->_request['is_meal'];
        $status = $this->_request['status'];

        if (empty($status))
            $status = 0;

        try {
            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level from admins where id = '$admin_id' ");
            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
            $has_auth_level = intval($rlt_auth_check['has_auth_level']);
            if ($has_auth_level == 1) {


                $query = mysqli_query($this->db, "UPDATE users SET user_cid = '$user_cid', user_name='$user_name', user_contact = '$user_contact', email = '$email', is_radio = '$is_radio', is_local = '$is_local',is_outstation = '$is_outstation', is_bus='$is_bus', is_train='$is_train', is_hotel='$is_hotel', is_flight='$is_flight', is_meal='$is_meal', status = $status WHERE id = '$user_id'");
                if ($query) {
                    $result = array('employee_id' => $user_id, 'message' => 'SPOC Updated Successfully');
                    $success = array('success' => "1", "error" => "", "response" => $result);

                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => $e->getMessage());
                    $this->response($this->json($response), 200);
                }
            } else {

                $query = mysqli_query($this->db, "UPDATE users SET admin_id= '$company_id',group_id='$group_id',subgroup_id='$subgroup_id', user_cid = '$user_cid', user_name='$user_name', email = '$email',username='$username', user_contact = '$user_contact', status = $status WHERE id = '$user_id'");
                if ($query) {
                    $result = array('employee_id' => $user_id, 'message' => 'SPOC Updated Successfully');
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => $e->getMessage());
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Delete Spoc
    private function deleteSpoc() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $employee_id = $this->_request['employee_id'];

        try {
            //Get employee budget
            $sql = mysqli_query($this->db, "SELECT budget, subgroup_id from users where id = '$employee_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $employee_budget = floatval($rlt['budget']);
            $subgroup_id = $rlt['subgroup_id'];

            $query = mysqli_query($this->db, "DELETE FROM users WHERE id = $employee_id");

            //get subgroups current allocated and unallocated
            $sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $subgroup_allocated = floatval($rlt['allocated']) - $employee_budget;
            $subgroup_unallocated = floatval($rlt['unallocated']) + $employee_budget;

            //update subgroups allocated and unallocated
            $query = mysqli_query($this->db, "UPDATE subgroups SET allocated = '$subgroup_allocated', unallocated = '$subgroup_unallocated' where id = '$subgroup_id'");
            if ($query) {
                $result = array('group_id' => $group_id, 'message' => 'Employee Deleted Successfully');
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

    //----------------------------------Employee -Dashboard------------------------------//
    //Get All Employee with Details
    private function getAllEmployee() {
        $token_id = $this->_request['access_token'] ?? '';
        $user_type = $this->_request['user'] ?? '';
        $is_download = $this->_request['is_download'] ?? '';
        $only_active = $this->_request['only_active'] ?? '';
    
        $limit = (int)($this->_request['length'] ?? 10);
        $start = (int)($this->_request['start'] ?? 0);
        $draw  = (int)($this->_request['draw'] ?? 1);
    
        $search = isset($this->_request['search']['value'])
            ? mysqli_real_escape_string($this->db, $this->_request['search']['value'])
            : '';
    
        
        if (!$user_type || $user_type == 'cadmin') {
            $admin = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $admin['admin_id'] ?? 0;
        } else {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $this->_request['admin_id'] ?? 0;
        }
    
        try {
            $where = "p.is_deleted = 0";
    
            if ($only_active === 'yes') {
                $where .= " AND p.status = 1";
            }
    
            if (!empty($search)) {
                $where .= " AND (p.people_name LIKE '%$search%' 
                            OR p.people_email LIKE '%$search%' 
                            OR p.people_contact LIKE '%$search%' 
                            OR p.people_cid LIKE '%$search%')";
            }
    
            if ($admin_id) {
                $where .= " AND p.admin_id = '$admin_id'";
            }
    
            
            $totalRecords = (int)mysqli_fetch_assoc(mysqli_query($this->db, "SELECT COUNT(*) AS total FROM people WHERE is_deleted = 0"))['total'];
    
           
            $recordsFilteredQuery = "SELECT COUNT(*) AS total FROM people p WHERE $where";
            $recordsFiltered = (int)mysqli_fetch_assoc(mysqli_query($this->db, $recordsFilteredQuery))['total'];
    
           
            $query = "SELECT p.*, a.corporate_name, sg.subgroup_name, g.group_name, u.user_name
                      FROM people p
                      LEFT JOIN subgroups sg ON p.subgroup_id = sg.id
                      LEFT JOIN `groups` g ON sg.group_id = g.id
                      LEFT JOIN admins a ON p.admin_id = a.id
                      LEFT JOIN users u ON p.user_id = u.id
                      WHERE $where
                      LIMIT $start, $limit";
    
            $sql = mysqli_query($this->db, $query);
            $data = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $row['status_text'] = ($row['status'] == 1) ? 'Active' : 'Inactive';
                $data[] = $row;
            }
    
            echo json_encode([
                "draw" => $draw,
                "recordsTotal" => $totalRecords,
                "recordsFiltered" => $recordsFiltered,
                "data" => $data
            ]);
            exit;
    
        } catch (Exception $e) {
            echo json_encode([
                "draw" => $draw,
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => [],
                "error" => $e->getMessage()
            ]);
            exit;
        }
    }


    //Add Employee
    private function addEmployee() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $company_id = $this->_request['company_id'];
        $subgroup_id = $this->_request['subgroup_id'];
        $group_id = $this->_request['group_id'];
        $spoc_id = $this->_request['spoc_id'];

        $core_employee_id = $this->_request['core_employee_id'];
        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        $people_contact = $this->_request['people_contact'];
        
        $gender = $this->_request['gender'];
        $date_of_birth = $this->_request['date_of_birth'];
        
        $age = $this->getAge($date_of_birth);

        $id_proof_type = $this->_request['id_proof_type'];
        $id_proof_no = $this->_request['id_proof_no'];
        $is_active = 1;
        $has_dummy_email = $this->_request['has_dummy_email'];
        $designation = $this->_request['designation'];
        $department = $this->_request['department'];
        $is_cxo = $this->_request['is_cxo'];
        $home_city = $this->_request['home_city'];
        $home_address = $this->_request['home_address'];
        $assistant_id = $this->_request['assistant_id'];
        $meal_preference = $this->_request['meal_preference'];
        $seat_preference = $this->_request['seat_preference'];
        $passport_no = $this->_request['passport_no'];
        $passport_issue_date = $this->_request['passport_issue_date'];
        $passport_expiry_date = $this->_request['passport_expiry_date'];
        $extra_baggage = $this->_request['extra_baggage'];
        $visa_copy = $this->_request['visa_copy'];
        $passport_copy = $this->_request['passport_copy'];
        $frequent_flyer_details = $this->_request['frequent_flyer_details'];
        
        if (empty($assistant_id))
            $assistant_id = 0;

        try {
            $query = "INSERT into people (admin_id,subgroup_id,group_id,user_id,core_employee_id,people_cid,"
                    . "people_name,people_email,people_contact,age,gender,id_proof_type,id_proof_no,"
                    . "is_active,has_dummy_email,fcm_regid,is_cxo,designation, department, home_city,home_address,"
                    . "assistant_id,date_of_birth,meal_preference,seat_preference,passport_no,passport_issue_date,passport_expiry_date,extra_baggage,visa_copy,passport_doc,created_by) VALUES ('$company_id','$subgroup_id','$group_id',"
                    . "'$spoc_id','$core_employee_id', '$people_cid','$people_name','$people_email',"
                    . "'$people_contact','$age','$gender','$id_proof_type','$id_proof_no','$is_active',"
                    . "'$has_dummy_email','$fcm_regid','$is_cxo','$designation', '$department', '$home_city','$home_address',"
                    . "$assistant_id,'$date_of_birth','$meal_preference','$seat_preference','$passport_no','$passport_issue_date','$passport_expiry_date','$extra_baggage','$visa_copy','$passport_copy','$admin')";

            mysqli_query($this->db, $query);

            $new_id = mysqli_insert_id($this->db);
            if ($new_id) {
                foreach($frequent_flyer_details as $frequent_flyer_details) {
                    $airline_id=$frequent_flyer_details['airline_id'];
                    $frequent_flyer_number=$frequent_flyer_details['frequent_flyer_number'];
                    mysqli_query($this->db, "insert into people_frequent_flyer_details(people_id,airline_id,frequent_flyer_no,created_by) values('$new_id','$airline_id','$frequent_flyer_number','$admin_id')");
                }
                
                mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,subgroup_id,group_id,user_id,core_employee_id,people_cid,people_name,people_email,people_contact,age,gender,is_active,fcm_regid,is_cxo,designation,home_city,home_address,assistant_id,date_of_birth) VALUES ('$company_id','$subgroup_id','$group_id','$spoc_id','$core_employee_id', '$people_cid','$people_name','$people_email','$people_contact','$age','$gender','$is_active','$fcm_regid','$is_cxo','$designation','$home_city','$home_address',$assistant_id,'$date_of_birth')");

                $success = array('success' => "1", "error" => "", "response" => "Employee Id $new_id Added Successfully");
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => $query, 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage() . " " . $e->getLine());
            $this->response($this->json($response), 200);
        }
    }

    //View Employee
    private function viewEmployee() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];

        $employee_id = (int)$this->_request['employee_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT p.*, d.name `designation_name`, a.corporate_name, u.user_name `spoc_name`, "
                    . "sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, "
                    . "sg.is_outstation `subgroup_is_outstation`, sg.is_bus `subgroup_is_bus`, sg.is_train "
                    . "`subgroup_is_train`, sg.is_hotel `subgroup_is_hotel`, sg.is_flight `subgroup_is_flight`, "
                    . "sg.is_meal `subgroup_is_meal`, sg.unallocated `subgroup_unallocated` "
                    . "FROM people `p` "
                    . "LEFT JOIN designations `d` ON p.designation = d.id AND p.admin_id = d.admin_id "
                    . "INNER JOIN users `u` ON p.user_id = u.id "
                    . "INNER JOIN admins `a` ON p.admin_id = a.id "
                    . "INNER JOIN subgroups `sg` on p.subgroup_id = sg.id "
                    . "WHERE p.id = '$employee_id'");
            
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $company_id = (int)$result['admin_id'];
                $departments = array();
                $designations = array();

                $department_sql = mysqli_query(
                    $this->db,
                    "SELECT DISTINCT TRIM(department) `name`
                     FROM people
                     WHERE admin_id = '$company_id'
                       AND is_deleted = 0
                       AND department IS NOT NULL
                       AND TRIM(department) <> ''
                     ORDER BY `name`"
                );
                if ($department_sql) {
                    while ($department = mysqli_fetch_array($department_sql, MYSQLI_ASSOC)) {
                        $departments[] = $department['name'];
                    }
                }

                $designation_sql = mysqli_query(
                    $this->db,
                    "SELECT MIN(id) `id`, TRIM(name) `name`
                     FROM designations
                     WHERE admin_id = '$company_id'
                       AND name IS NOT NULL
                       AND TRIM(name) <> ''
                     GROUP BY TRIM(name)
                     ORDER BY name"
                );
                if ($designation_sql) {
                    while ($designation = mysqli_fetch_array($designation_sql, MYSQLI_ASSOC)) {
                        $designations[] = $designation;
                    }
                }
                
                 $people_id=$result['id'];
                    $rlt = array();
                    $sq=mysqli_query($this->db,"select ff.airline_id,ff.frequent_flyer_no,a.airline_full_name from people_frequent_flyer_details `ff` INNER JOIN airlines `a` ON ff.airline_id=a.id where ff.people_id='$people_id'");
                    if (mysqli_num_rows($sq) > 0) {
                        while($rest = mysqli_fetch_array($sq, MYSQLI_ASSOC)){
                            $rlt['frequent_flyer_details'][]=$rest;
                        }
                    }
                    $result['frequent_flyer_details']=$rlt;
            

                $result = array(
                    'access_token' => $token_id,
                    'Employee' => $result,
                    'Departments' => $departments,
                    'Designations' => $designations
                );
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Edit Employee
    private function editEmployee() 
    {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }



        $token_id = $this->_request['access_token'];
        $admin = (int)$this->checkTaxivaxiAdmin($token_id);

        $employee_id = (int)$this->_request['employee_id'];

        $core_employee_id = $this->_request['core_employee_id'];
        $people_cid = $this->_request['people_cid'];
        $people_name = mysqli_escape_string($this->db, $this->_request['people_name']);
        $people_email = $this->_request['people_email'];
        $people_contact = $this->_request['people_contact'];
        
        $gender = $this->_request['gender'];
        $date_of_birth = $this->_request['date_of_birth'];
        $age = $this->getAge($date_of_birth);

        $id_proof_type = $this->_request['id_proof_type'];
        $id_proof_no = $this->_request['id_proof_no'];
        $is_active = $this->_request['is_active'];
        $has_dummy_email = $this->_request['has_dummy_email'];
        $designation = (int)($this->_request['designation'] ?? 0);
        $designation_name = trim($this->_request['designation_name'] ?? '');
        $department = mysqli_real_escape_string($this->db, trim($this->_request['department'] ?? ''));
        $is_cxo = $this->_request['is_cxo'];
        $home_city = $this->_request['home_city'];
        $home_address = $this->_request['home_address'];
        $assistant_id = $this->_request['assistant_id'];

        $meal_preference = $this->_request['meal_preference'];
        $seat_preference = $this->_request['seat_preference'];
        $passport_no = $this->_request['passport_no'];
        $passport_issue_date = $this->_request['passport_issue_date'];
        $passport_expiry_date = $this->_request['passport_expiry_date'];
        $extra_baggage = $this->_request['extra_baggage'];
        if(!empty($this->_request['visa_copy']))
        $visa_copy = $this->_request['visa_copy'];
        else
        $visa_copy = $this->_request['existing_visa_copy'];
        
        if(!empty($this->_request['passport_copy']))
        $passport_copy = $this->_request['passport_copy'];
        else
        $passport_copy = $this->_request['existing_passport_copy'];
        
        $frequent_flyer_details = $this->_request['frequent_flyer_details'] ?? array();

        if (empty($assistant_id))
            $assistant_id = 0;

        if (empty($status))
            $status = 0;

        try {
            mysqli_begin_transaction($this->db);
            $designation_created = false;

            $employee_sql = mysqli_query(
                $this->db,
                "SELECT admin_id FROM people WHERE id = '$employee_id' LIMIT 1"
            );
            if (!$employee_sql || mysqli_num_rows($employee_sql) === 0) {
                mysqli_rollback($this->db);
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }

            $employee = mysqli_fetch_array($employee_sql, MYSQLI_ASSOC);
            $company_id = (int)$employee['admin_id'];

            if ($designation_name !== '') {
                $escaped_designation_name = mysqli_real_escape_string($this->db, $designation_name);
                $designation_sql = mysqli_query(
                    $this->db,
                    "SELECT id
                     FROM designations
                     WHERE admin_id = '$company_id'
                       AND LOWER(TRIM(name)) = LOWER('$escaped_designation_name')
                     LIMIT 1"
                );

                if ($designation_sql && mysqli_num_rows($designation_sql) > 0) {
                    $designation_row = mysqli_fetch_array($designation_sql, MYSQLI_ASSOC);
                    $designation = (int)$designation_row['id'];
                } else {
                    $insert_designation = mysqli_query(
                        $this->db,
                        "INSERT INTO designations (admin_id, name)
                         VALUES ('$company_id', '$escaped_designation_name')"
                    );
                    if (!$insert_designation) {
                        mysqli_rollback($this->db);
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                    $designation = (int)mysqli_insert_id($this->db);
                    if ($designation <= 0) {
                        mysqli_rollback($this->db);
                        $response = array('success' => "0", 'error' => 'Designation was not created');
                        $this->response($this->json($response), 200);
                    }
                    $designation_created = true;
                }
            } elseif ($designation > 0) {
                $designation_sql = mysqli_query(
                    $this->db,
                    "SELECT id
                     FROM designations
                     WHERE id = '$designation' AND admin_id = '$company_id'
                     LIMIT 1"
                );
                if (!$designation_sql || mysqli_num_rows($designation_sql) === 0) {
                    $designation = 0;
                }
            }

            $query = "UPDATE people SET people_cid = '$people_cid',people_name = '$people_name',"
                    . "people_email='$people_email', people_contact='$people_contact', age='$age', "
                    . "gender='$gender', date_of_birth='$date_of_birth', id_proof_type = '$id_proof_type', "
                    . "id_proof_no='$id_proof_no', is_active='$is_active', has_dummy_email='$has_dummy_email',"
                    . "designation='$designation', is_cxo='$is_cxo', home_city='$home_city',"
                    . "home_address='$home_address', assistant_id='$assistant_id', department='$department' ,
                    meal_preference='$meal_preference',seat_preference='$seat_preference',passport_no='$passport_no',passport_issue_date='$passport_issue_date',
                    passport_expiry_date='$passport_expiry_date',extra_baggage='$extra_baggage',visa_copy='$visa_copy',passport_doc='$passport_copy',modified_by='$admin' WHERE id = '$employee_id'";

            $sql = mysqli_query($this->db, $query);
            if ($sql) {
                $delete_frequent_flyers = mysqli_query(
                    $this->db,
                    "DELETE FROM people_frequent_flyer_details WHERE people_id = '$employee_id'"
                );
                if (!$delete_frequent_flyers) {
                    mysqli_rollback($this->db);
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }

                foreach ($frequent_flyer_details as $ff) {

                    $airline_id = mysqli_escape_string($this->db, $ff['airline_id']);
                    $ff_number  = mysqli_escape_string($this->db, $ff['frequent_flyer_number']);
                
                    if (!empty($airline_id) && !empty($ff_number)) {
                        $insert_query = "INSERT INTO people_frequent_flyer_details (people_id, airline_id, frequent_flyer_no,created_by) VALUES ('$employee_id', '$airline_id', '$ff_number','$admin')";
                        if (!mysqli_query($this->db, $insert_query)) {
                            mysqli_rollback($this->db);
                            $response = array('success' => "0", 'error' => mysqli_error($this->db));
                            $this->response($this->json($response), 200);
                        }
                    }
                }

                $verify_designation = mysqli_query(
                    $this->db,
                    "SELECT designation FROM people WHERE id = '$employee_id' LIMIT 1"
                );
                $verified_employee = $verify_designation
                    ? mysqli_fetch_array($verify_designation, MYSQLI_ASSOC)
                    : false;
                if (!$verified_employee || (int)$verified_employee['designation'] !== (int)$designation) {
                    mysqli_rollback($this->db);
                    $response = array('success' => "0", 'error' => 'Designation ID was not saved against the employee');
                    $this->response($this->json($response), 200);
                }

                if (!mysqli_commit($this->db)) {
                    mysqli_rollback($this->db);
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }

                $result = array(
                    'employee_id' => $employee_id,
                    'designation_id' => $designation,
                    'designation_created' => $designation_created,
                    'message' => 'Employee Updated Successfully'
                );
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } else {
                mysqli_rollback($this->db);
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    // OperationManagementAccess

    private function getAllOperationManagementAccess() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];


        try {
            $sql = mysqli_query($this->db, "SELECT a_oms.*,st.service_name,a.corporate_name,tva.username
				from admin_oms `a_oms`
				left join service_types `st` on a_oms.service_type_id = st.id
				left join admins `a` on a_oms.admin_id = a.id
				left join taxivaxi_admins `tva` on a_oms.om_id = tva.id where 1");
            $result = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }


                $result = array('access_token' => $token_id, 'AccessDetails' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getEmployeeByCompanyid() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $company_id = $this->_request['admin_id'];


        try {
            $sql = mysqli_query($this->db, "SELECT a_oms.*,st.service_name,a.corporate_name,tva.username
				from admin_oms `a_oms`
				left join service_types `st` on a_oms.service_type_id = st.id
				left join admins `a` on a_oms.admin_id = a.id
				left join taxivaxi_admins `tva` on a_oms.om_id = tva.id where admin_id='$company_id'");
            $result = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }


                $result = array('access_token' => $token_id, 'AccessDetails' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllServiceType() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];


        try {
            $sql = mysqli_query($this->db, "SELECT id,service_name
				from service_types where 1");
            $result = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }


                $result = array('access_token' => $token_id, 'ServiceType' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxivaxiOperationTeam() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];


        try {
            $sql = mysqli_query($this->db, "SELECT id,username from taxivaxi_admins where 1");
            $result = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }


                $result = array('access_token' => $token_id, 'Admins' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function addEditOperationManagementAccess() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $access_id = $this->_request['access_id'];
        $company_id = $this->_request['company_id'];
        $service_type = $this->_request['service_type'];
        $taxivaxi_user_id = $admin_id;
        $is_active = $this->_request['is_active'];
        $delete_id = $this->_request['delete_id'];

        if (empty($access_id)) {
            $query = "INSERT INTO `admin_oms` (`admin_id`, `service_type_id`, `om_id`, `is_active`, `active_from`, `deactivated_at`) VALUES ('$company_id', '$service_type', '$taxivaxi_user_id', '$is_active', NOW(), NOW());";
        } else {
            if ($delete_id == '1') {
                $query = "DELETE FROM `admin_oms` WHERE `admin_oms`.`id` = '$access_id'";
            } else {
                $query = "UPDATE `admin_oms` SET `admin_id` = '$company_id', `service_type_id` = '$service_type', `om_id` = '$taxivaxi_user_id', `is_active` = '$is_active', `deactivated_at` = NOW() WHERE `admin_oms`.`id` = '$access_id'; ";

                if ($is_active == '1')
                    $is_active_str = "Active";
                else
                    $is_active_str = "DeActive";

                $edit_log_query = "INSERT INTO `admin_oms_active_deactive_log` (`oms_id`, `action`, `action_date`) VALUES ('$taxivaxi_user_id','$is_active_str', NOW());";
                mysqli_query($this->db, $edit_log_query);
            }
        }


        try {
            mysqli_query($this->db, $query);
            $new_id = mysqli_insert_id($this->db);
            if (empty($new_id))
                $new_id = $access_id;

            if ($new_id) {
                $success = array('success' => "1", "error" => "Successfully Added Operation Management Access");
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => $query);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //----------------------------------Taxivaxi_agents -Dashboard------------------------------//
    //Get All Taxivaxi_agents with Details
    private function getAllTaxivaxi_agents() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $is_download = $this->_request['is_download'];
        $only_active = $this->_request['only_active'];

        if (!$user_type || $user_type == 'cadmin') {
            $admin = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $admin['admin_id'];
        } else {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $this->_request['admin_id'];
        }

        try {


            if ($admin_id)
                $query .= " AND p.admin_id = '$admin_id'";
            if ($only_active == 'yes')
                $query .= " AND p.status = 1";

            $sql = mysqli_query($this->db, "SELECT ta.*,
                   GROUP_CONCAT(DISTINCT flight.corporate_name ORDER BY flight.corporate_name ASC) AS flight_client_names,
                   GROUP_CONCAT(DISTINCT taxi.corporate_name ORDER BY taxi.corporate_name ASC) AS taxi_client_names,
                   GROUP_CONCAT(DISTINCT bus.corporate_name ORDER BY bus.corporate_name ASC) AS bus_client_names,
                   GROUP_CONCAT(DISTINCT hotel.corporate_name ORDER BY hotel.corporate_name ASC) AS hotel_client_names,
                   GROUP_CONCAT(DISTINCT train.corporate_name ORDER BY train.corporate_name ASC) AS train_client_names,
                   GROUP_CONCAT(DISTINCT billing.corporate_name ORDER BY billing.corporate_name ASC) AS billing_client_names,
                   GROUP_CONCAT(DISTINCT meal.corporate_name ORDER BY meal.corporate_name ASC) AS meal_client_names
                FROM taxivaxi_admins ta
                LEFT JOIN admins flight
                  ON FIND_IN_SET(flight.id, ta.flight_clients) > 0
                LEFT JOIN admins taxi
                  ON FIND_IN_SET(taxi.id, ta.taxi_clients) > 0
                LEFT JOIN admins bus
                  ON FIND_IN_SET(bus.id, ta.bus_clients) > 0
                LEFT JOIN admins hotel
                  ON FIND_IN_SET(hotel.id, ta.hotel_clients) > 0
                LEFT JOIN admins train
                  ON FIND_IN_SET(train.id, ta.train_clients) > 0
                LEFT JOIN admins billing
                  ON FIND_IN_SET(billing.id, ta.billing_clients) > 0
                LEFT JOIN admins meal
                  ON FIND_IN_SET(meal.id, ta.meal_clients) > 0
                GROUP BY ta.id;");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Agents' => $result);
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

    //Add Taxivaxi_agents
    private function addTaxivaxi_agents() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }
        

        $token_id = $this->_request['access_token'];
        
        $admin = $this->checkTaxivaxiAdmin($token_id);

        $emp_id = $this->_request['emp_id'];
        $email = $this->_request['email'];
        $contact_no = $this->_request['contact_no'];
        $username = $this->_request['username'];
        $roles_array = $this->_request['roles'];
        $roles = $this->taxivaxiroles($roles_array);

        $has_taxi_booking_access = $this->_request['has_taxi_booking_access'];
        $has_bus_booking_access = $this->_request['has_bus_booking_access'];
        $has_train_booking_access = $this->_request['has_train_booking_access'];
        $has_hotel_booking_access = $this->_request['has_hotel_booking_access'];
        $has_flight_booking_access = $this->_request['has_flight_booking_access'];
        $has_meal_booking_access = $this->_request['has_meal_booking_access'];
        $has_billing_access = $this->_request['has_billing_access'];

        if($has_taxi_booking_access == '1'){
            $taxi_clients_array = $this->_request['taxi_clients'];
            $taxi_clients = $this->taxivaxiroles($taxi_clients_array);
        }else{
            $taxi_clients ='';
        }
        if($has_bus_booking_access == '1'){
            $bus_clients_array = $this->_request['bus_clients'];
            $bus_clients = $this->taxivaxiroles($bus_clients_array);
        }else{
            $bus_clients='';
        }
        if($has_train_booking_access == '1'){
            $train_clients_array = $this->_request['train_clients'];
            $train_clients = $this->taxivaxiroles($train_clients_array);
        }else{
            $train_clients='';
        }
        if($has_hotel_booking_access == '1'){
            $hotel_clients_array = $this->_request['hotel_clients'];
            $hotel_clients = $this->taxivaxiroles($hotel_clients_array);
        }else{
            $hotel_clients='';
        }
        if($has_flight_booking_access == '1'){
            $flight_clients_array = $this->_request['flight_clients'];
            $flight_clients = $this->taxivaxiroles($flight_clients_array);
        }else{
            $flight_clients='';
        }
        if($has_meal_booking_access == '1'){
            $meal_clients_array = $this->_request['meal_clients'];
            $meal_clients = $this->taxivaxiroles($meal_clients_array);
        }else{
            $meal_clients='';
        }
        if($has_billing_access == '1'){
            $billing_clients_array = $this->_request['billing_clients'];
            $billing_clients = $this->taxivaxiroles($billing_clients_array);
        }else{
            $billing_clients='';
        }
        

        $has_voucher_payment_access = $this->_request['has_voucher_payment_access'];
        $has_voucher_approval_access = $this->_request['has_voucher_approval_access'];
        $is_super_admin = $this->_request['is_super_admin'];
        $status = $this->_request['status'];

        

        $password = $this->randomPassword();


        try {
            $query = "INSERT into taxivaxi_admins (emp_id,email,contact_no,username,password,has_taxi_booking_access,has_bus_booking_access,has_train_booking_access,has_hotel_booking_access,has_flight_booking_access,has_meal_booking_access,has_billing_access,has_voucher_payment_access,has_voucher_approval_access,is_super_admin,status,role,taxi_clients,hotel_clients,flight_clients,bus_clients,train_clients,meal_clients,billing_clients) VALUES ('$emp_id','$email','$contact_no','$username',md5('$password'),'$has_taxi_booking_access','$has_bus_booking_access','$has_train_booking_access','$has_hotel_booking_access','$has_flight_booking_access','$has_meal_booking_access','$has_billing_access','$has_voucher_payment_access','$has_voucher_approval_access','$is_super_admin','$status','$roles','$taxi_clients','$hotel_clients','$flight_clients','$bus_clients','$train_clients','$meal_clients','$billing_clients')";

            mysqli_query($this->db, $query);


            $new_id = mysqli_insert_id($this->db);
            if ($new_id) {
                

                $mail_body = "Dear $username,<br><br>Please find your Taxivaxi Corporate Login Credentials. <br><br>URL: https://corporate.taxivaxi.com/taxivaxi/login<br>User Name : $email <br>Password : $password<br><br>Regards,<br>TaxiVaxi";

                 $this->sendAsyncEmail("sendEmail",$email, "TaxiVaxi Corporate | Login Credentials | $username", $mail_body,"", "bookings@cotrav.co","","","");
                $success = array('success' => "1", "error" => "", "response" => "Employee Added Successfully", "Password" => $password);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => $query, 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function taxivaxiroles($roles_array) {
        $roles = '';
        foreach($roles_array as $role)
        {
            $roles .= $role.",";
        }
        $roles = rtrim($roles,",");
        return $roles;
    }

    //View Taxivaxi_agents
    private function viewTaxivaxi_agents() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = $this->_request['admin_id'];
        if (strtolower($user_type) != "taxivaxi") {
            $admin = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $agent_id = $this->_request['agent_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from taxivaxi_admins where id = '$agent_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array('access_token' => $token_id, 'Agents' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Edit Taxivaxi_agents
    private function editTaxivaxi_agents() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }


        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);
        // $admin_id = $admin['admin_id'];

        $agent_id = $this->_request['agent_id'];

        $emp_id = $this->_request['emp_id'];
        $email = $this->_request['email'];
        $contact_no = $this->_request['contact_no'];
        $username = $this->_request['username'];
        $roles_array = $this->_request['roles'];
        $roles = $this->taxivaxiroles($roles_array);

        $has_taxi_booking_access = $this->_request['has_taxi_booking_access'];
        $has_bus_booking_access = $this->_request['has_bus_booking_access'];
        $has_train_booking_access = $this->_request['has_train_booking_access'];
        $has_hotel_booking_access = $this->_request['has_hotel_booking_access'];
        $has_flight_booking_access = $this->_request['has_flight_booking_access'];
        $has_meal_booking_access = $this->_request['has_meal_booking_access'];
        $has_billing_access = $this->_request['has_billing_access'];

        if($has_taxi_booking_access == '1'){
            $taxi_clients_array = $this->_request['taxi_clients'];
            $taxi_clients = $this->taxivaxiroles($taxi_clients_array);
        }else{
            $taxi_clients ='';
        }
        if($has_bus_booking_access == '1'){
            $bus_clients_array = $this->_request['bus_clients'];
            $bus_clients = $this->taxivaxiroles($bus_clients_array);
        }else{
            $bus_clients='';
        }
        if($has_train_booking_access == '1'){
            $train_clients_array = $this->_request['train_clients'];
            $train_clients = $this->taxivaxiroles($train_clients_array);
        }else{
            $train_clients='';
        }
        if($has_hotel_booking_access == '1'){
            $hotel_clients_array = $this->_request['hotel_clients'];
            $hotel_clients = $this->taxivaxiroles($hotel_clients_array);
        }else{
            $hotel_clients='';
        }
        if($has_flight_booking_access == '1'){
            $flight_clients_array = $this->_request['flight_clients'];
            $flight_clients = $this->taxivaxiroles($flight_clients_array);
        }else{
            $flight_clients='';
        }
        if($has_meal_booking_access == '1'){
            $meal_clients_array = $this->_request['meal_clients'];
            $meal_clients = $this->taxivaxiroles($meal_clients_array);
        }else{
            $meal_clients='';
        }
        if($has_billing_access == '1'){
            $billing_clients_array = $this->_request['billing_clients'];
            $billing_clients = $this->taxivaxiroles($billing_clients_array);
        }else{
            $billing_clients='';
        }


        $has_voucher_payment_access = $this->_request['has_voucher_payment_access'];
        $has_voucher_approval_access = $this->_request['has_voucher_approval_access'];
        $is_super_admin = $this->_request['is_super_admin'];
        $status = $this->_request['status'];

        try {
            $qqqqq = "UPDATE taxivaxi_admins SET emp_id = '$emp_id', email='$email',contact_no = '$contact_no', username = '$username', has_taxi_booking_access = '$has_taxi_booking_access', has_bus_booking_access = '$has_bus_booking_access',has_train_booking_access = '$has_train_booking_access', has_hotel_booking_access='$has_hotel_booking_access', has_flight_booking_access='$has_flight_booking_access', has_meal_booking_access='$has_meal_booking_access', has_billing_access='$has_billing_access', has_voucher_payment_access='$has_voucher_payment_access', has_voucher_approval_access = '$has_voucher_approval_access', is_super_admin='$is_super_admin',status='$status',role='$roles',taxi_clients='$taxi_clients',hotel_clients='$hotel_clients',flight_clients='$flight_clients',bus_clients='$bus_clients',train_clients='$train_clients',meal_clients='$meal_clients',billing_clients='$billing_clients' WHERE id = '$agent_id'";



            $query = mysqli_query($this->db, $qqqqq);
            if ($query) {
                $result = array('Taxivaxi_agents 1' => $qqqqq, 'message' => 'Agents Updated Successfully');
                $success = array('success' => "1", "error" => "", "response 1" => $result);

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => $query, 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function viewEmployeeForFrro() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];

        $employee_id = $this->_request['employee_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT p.*, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, sg.is_bus `subgroup_is_bus`, sg.is_train `subgroup_is_train`, sg.is_hotel `subgroup_is_hotel`, sg.is_flight `subgroup_is_flight`, sg.is_meal `subgroup_is_meal`, sg.unallocated `subgroup_unallocated` from people `p` left join subgroups `sg` on p.subgroup_id = sg.id where p.id = '$employee_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array('access_token' => $token_id, 'Employee' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No such Employee Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function addCompanyDocument() 
    {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

        $company_id = mysqli_escape_string($this->db, $this->_request['company_id']);
        $document_name = mysqli_escape_string($this->db, $this->_request['document_name']);
        $document = $this->_request['document'];
        

        try {
            $query = "INSERT INTO company_documents (company_id, document_name, document, added_by) "
                    . "VALUES ('$company_id','$document_name', '$document','$taxivaxi_user_id')";

            //$this->sendErrorResponse($query);

            mysqli_query($this->db, $query);

            $doc_id = mysqli_insert_id($this->db);
            if (!$doc_id) {
                $this->sendErrorResponse(mysqli_error($this->db));
            } else {
                $this->sendSuccessResponse('response', array(), "Company Document Added Successfully", $access_token);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAllCompanyDocuments() {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $company_id = $this->_request['admin_id'];

        try 
        {
            $sql = mysqli_query($this->db, "SELECT * from company_documents WHERE company_id = '$company_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Documents' => $result);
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
        
    private function viewAllMarkups(){
        $token_id=$this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            $sql = mysqli_query($this->db, "SELECT cm.*,a.corporate_name,ar.airline_full_name,ar.airline_short_name,ff.fare_name from client_flight_markup_details `cm` LEFT JOIN admins `a` on a.id=cm.admin_id LEFT JOIN airlines `ar` ON ar.id=cm.airline_id LEFT JOIN flight_fare_types `ff` ON ff.id=cm.fare_type_id");
           
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'markups' => $result);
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

    private function getAllFareType(){
        $token_id=$this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            $sql = mysqli_query($this->db, "SELECT * from flight_fare_types where fare_name != ''");
           
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'fares' => $result);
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

    private function getAllAirlines(){
        $token_id=$this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            $sql = mysqli_query($this->db, "SELECT id,airline_full_name, airline_short_name from airlines");
           
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'airlines' => $result);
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

    private function addClientMarkup(){
        $token_id=$this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $admin_id=$this->_request['admin_id'];
        $flight_type=$this->_request['flight_type'];
        $airline_id=$this->_request['airline_id'];
        $seat_type=$this->_request['seat_type'];
        $fare_type_id=$this->_request['fare_type_id'];
        $markup_type=$this->_request['markup_type'];
        $markup_value=$this->_request['markup_value'];
        
        try 
        {
            $sql = mysqli_query($this->db, "INSERT INTO client_flight_markup_details(admin_id,airline_id,flight_type,seat_type,fare_type_id,markup_value,markup_type) VALUES('$admin_id','$airline_id','$flight_type','$seat_type','$fare_type_id','$markup_value','$markup_type')");
           
            if (mysqli_error($this->db)) {
                $response = array('success' => "0", 'error' => 'Markup data not inserted.', 'id' => $admin_id);
                $this->response($this->json($response), 200);
               
            } else {
                $markup_id=mysqli_insert_id($this->db);
                $success = array('success' => "1", "error" => "", "response" => 'Markup id ' .$markup_id. ' is Inserted Successfully.');
                $this->response($this->json($success), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    
    private function editClientMarkup(){
        $token_id=$this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $markup_id=$this->_request['markup_id'];
        $admin_id=$this->_request['admin_id'];
        $flight_type=$this->_request['flight_type'];
        $airline_id=$this->_request['airline_id'];
        $seat_type=$this->_request['seat_type'];
        $fare_type_id=$this->_request['fare_type_id'];
        $markup_type=$this->_request['markup_type'];
        $markup_value=$this->_request['markup_value'];
        
        try 
        {
            $sql = mysqli_query($this->db, "UPDATE client_flight_markup_details SET admin_id='$admin_id',airline_id='$airline_id',flight_type='$flight_type',seat_type='$seat_type',fare_type_id='$fare_type_id',markup_value='$markup_value',markup_type='$markup_type' WHERE id='$markup_id'");
           
            if (mysqli_error($this->db)) {
                $response = array('success' => "0", 'error' => 'Markup data not inserted.', 'id' => $admin_id);
                $this->response($this->json($response), 200);
               
            } else {
                $markup_id=mysqli_insert_id($this->db);
                $success = array('success' => "1", "error" => "", "response" => 'Markup updated Successfully.');
                $this->response($this->json($success), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
//*********************************************************************************************************************//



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
            // $response = array('success'=> "0",'error'  => "".$sql);
            // $this->response($this->json($response),200);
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

    private function sendErrorResponse($error_msg) {
        $response = array('success' => "0", 'error' => $error_msg);
        $this->response($this->json($response), 200);
    }

    private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token) {
        if ($resultArrLabel != '')
            $result = array('access_token' => $access_token, "$resultArrLabel" => $resultArr, 'message' => $success_msg);
        else
            $result = array('access_token' => $access_token, 'message' => $success_msg);
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    private function randomPassword() {
        $alphabet = "abcdefghijklmnopqrstuwxyzABCDEFGHIJKLMNOPQRSTUWXYZ0123456789";
        $pass = array(); //remember to declare $pass as an array
        $alphaLength = strlen($alphabet) - 1; //put the length - 1 in cache
        for ($i = 0; $i < 8; $i++) {
            $n = rand(0, $alphaLength);
            $pass[] = $alphabet[$n];
        }
        return implode($pass); //turn the array into a string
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
    
    private function getAge($birthDate)
    {
        $currentDate = date("d-m-Y");
        $age = date_diff(date_create($birthDate), date_create($currentDate));
        return $age->format("%y"); 
    }

    private function clean($string) {
        $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
        $string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

        return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
    }

    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
    
    private function getAllTaxivaxiRoles() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT tar.*
            FROM taxivaxi_admins_roles `tar`");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                // var_dump($result);
                $result = array(
                    'access_token' => $token_id,
                    'Roles' => $result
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
    
    
    private function fetchCompanyDocument(){
        $operator_id = $this->_request['id'];
        try{
        
            $sql=mysqli_query($this->db,"SELECT od.document_name,od.document from company_documents `od`  where od.company_id = $operator_id ");
            $result =array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                array_push($result,$rlt);
            }
            
            if(empty($result)){
                $response = array('success' => "0",'error' => "No Document Found",);
                $this->response($this->json($response), 200);
            }
            $response = array('success' => "1",'error' => "",'response' => $result);
            $this->response($this->json($response), 200);
        
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function getCompanyColorSettings() {

        $admin_id = $this->_request['admin_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from  admin_theme_customize where admin_id = '$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Company' => $result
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


    
    private function getCompanyMailSettings() {

        $admin_id = $this->_request['admin_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from  admin_email_customize where admin_id = '$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Company' => $result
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


   private function addCompanyTheme()
    {
    if ($this->get_request_method() != "POST") {
        $response = array('success' => "0", 'error' => "Method Not Acceptable");
        $this->response($this->json($response), 406);
    }

    $request = $this->_request;

    $admin_id            = $request['admin_id'];
    $header_bg_color     = $request['header_bg_color'];
    $header_hover_color  = $request['header_hover_color'];
    $header_text_color   = $request['header_text_color'];
    $body_main_color     = $request['body_main_color'];
    $body_hover_color    = $request['body_hover_color'];
    $body_text_color     = $request['body_text_color'];
    $body_text_color_2   = $request['body_text_color_2'];
    $footer_main_color   = $request['footer_main_color'];
    $footer_text_color   = $request['footer_text_color'];
    $footer_text_color_2 = $request['footer_text_color_2'];
    $pie_shade_1         = $request['pie_shade_1'];
    $pie_shade_2         = $request['pie_shade_2'];
    $pie_shade_3         = $request['pie_shade_3'];
    $pie_shade_4         = $request['pie_shade_4'];
    $pie_shade_5         = $request['pie_shade_5'];

    try {
        // Check if record exists
        $checkQuery = mysqli_query($this->db, "SELECT id FROM admin_theme_customize WHERE admin_id = '$admin_id'");

        if (mysqli_num_rows($checkQuery) > 0) {
            // UPDATE if exists
            $updateQuery = "UPDATE admin_theme_customize SET
                header_bg_color = '$header_bg_color',
                header_hover_color = '$header_hover_color',
                header_text_color = '$header_text_color',
                body_main_color = '$body_main_color',
                body_hover_color = '$body_hover_color',
                body_text_color = '$body_text_color',
                body_text_color_2 = '$body_text_color_2',
                footer_main_color = '$footer_main_color',
                footer_text_color = '$footer_text_color',
                footer_text_color_2 = '$footer_text_color_2',
                pie_shade_1 = '$pie_shade_1',
                pie_shade_2 = '$pie_shade_2',
                pie_shade_3 = '$pie_shade_3',
                pie_shade_4 = '$pie_shade_4',
                pie_shade_5 = '$pie_shade_5'
                WHERE admin_id = '$admin_id'";

            if (!mysqli_query($this->db, $updateQuery)) {
                throw new Exception("Update Error: " . mysqli_error($this->db));
            }

            $success = array('success' => "1", "error" => "", "response" => "Theme Updated Successfully");

        } else {
            // INSERT if not exists
            $insertQuery = "INSERT INTO admin_theme_customize (
                admin_id, header_bg_color, header_hover_color, header_text_color, body_main_color, body_hover_color,
                body_text_color, body_text_color_2, footer_main_color, footer_text_color, footer_text_color_2,
                pie_shade_1, pie_shade_2, pie_shade_3, pie_shade_4, pie_shade_5
            ) VALUES (
                '$admin_id', '$header_bg_color', '$header_hover_color', '$header_text_color', '$body_main_color', '$body_hover_color',
                '$body_text_color', '$body_text_color_2', '$footer_main_color', '$footer_text_color', '$footer_text_color_2',
                '$pie_shade_1', '$pie_shade_2', '$pie_shade_3', '$pie_shade_4', '$pie_shade_5'
            )";

            if (!mysqli_query($this->db, $insertQuery)) {
                throw new Exception("Insert Error: " . mysqli_error($this->db));
            }

            $success = array('success' => "1", "error" => "", "response" => "Theme Added Successfully");
        }

        $this->response($this->json($success), 200);

    } catch (Exception $e) {
        $response = array(
            'success' => "0",
            'error' => $e->getMessage() . " on line " . $e->getLine()
        );
        $this->response($this->json($response), 200);
    }
}

private function addCompanyFontSettings()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json(['success' => "0", 'error' => "Method Not Acceptable"]), 406);
    }

    $request = $this->_request;
    $db = $this->db;

    foreach ($request as $key => $value) {
        $$key = mysqli_real_escape_string($db, $value);
    }

    try {
        $check = mysqli_query($db, "SELECT id FROM admin_theme_customize WHERE admin_id = '$admin_id'");
        if (!$check) throw new Exception("Check Query Error: " . mysqli_error($db));

        if (mysqli_num_rows($check) > 0) {
            $query = "
                UPDATE admin_theme_customize SET
                    font_family = '$font_family',
                    custom_font_path = '$custom_font_path',
                    updated_at = NOW()
                WHERE admin_id = '$admin_id'
            ";
            $message = "Font Settings Updated Successfully";
        } else {
            $query = "
                INSERT INTO admin_theme_customize (
                    admin_id, 
                    font_family,
                    custom_font_path,
                    created_at
                ) VALUES (
                    '$admin_id',
                    '$font_family',
                    '$custom_font_path',
                    NOW()
                )
            ";
            $message = "Font Settings Inserted Successfully";
        }

        if (!mysqli_query($db, $query)) {
            throw new Exception("DB Query Error: " . mysqli_error($db));
        }

        $this->response($this->json([
            'success' => "1",
            'error'   => "",
            'response'=> $message
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage() . " on line " . $e->getLine()
        ]), 200);
    }
}

  private function getCompanyFontSettings() {

        $admin_id = $this->_request['admin_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from  admin_theme_customize  where admin_id = '$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Company' => $result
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


private function addCompanyEmailsSettings()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json(['success' => "0", 'error' => "Method Not Acceptable"]), 406);
    }

    $request = $this->_request;
    $db = $this->db;

    
    foreach ($request as $key => $value) {
        $$key = mysqli_real_escape_string($db, $value);
    }

    try {
        $check = mysqli_query($db, "SELECT id FROM admin_email_customize WHERE admin_id = '$admin_id'");
        if (!$check) throw new Exception("Check Query Error: " . mysqli_error($db));

        if (mysqli_num_rows($check) > 0) {
           
           $query = "UPDATE admin_email_customize SET
    from_email_id = '$from_email_id',
    cc_emails = '$cc_emails',
    from_email_name = '$from_email_name',
    company_name = '$company_name',
    action_by = '$action_by',
    address1 = '$address1',
    address2 = '$address2',
    address3 = '$address3',
    regards = '$regards',
    header_color_code = '$header_color_code',
    footer_color_code = '$footer_color_code',
    support_contact_no = '$support_contact_no',
    support_email = '$support_email',
    site_link = '$site_link',
    instagram_link = '$instagram_link',
    twitter_link = '$twitter_link',
    facebook_link = '$facebook_link',
    youtube_link = '$youtube_link',
    pinterest_link = '$pinterest_link',
    app_link = '$app_link',
    apple_app_link = '$apple_app_link',
    privacy_policy = '$privacy_policy',
    about_us = '$about_us',
    press = '$press',
    contact_us = '$contact_us',
    customer_care = '$customer_care',
    user_manual = '$user_manual',
    disclaimer = '$disclaimer',
    terms_conditions = '$terms_conditions',
    relationalship_manager = '$relationalship_manager',
    faq = '$faq',
    site_login_link = '$site_login_link',
    train_support_email = '$train_support_email',
    train_support_number = '$train_support_number',
    bus_support_email = '$bus_support_email',
    bus_support_number = '$bus_support_number',
    cab_support_email = '$cab_support_email',
    cab_support_number = '$cab_support_number',
    hotel_support_email = '$hotel_support_email',
    hotel_support_number = '$hotel_support_number',
    flight_support_email = '$flight_support_email',
    flight_support_number = '$flight_support_number',
    name = '$name',

    icon = '$icon',
    other_icons = '$other_icons',
    flight_icon = '$flight_icon',
    bus_icon = '$bus_icon',
    hotel_icon = '$hotel_icon',
    taxi_icon = '$taxi_icon',
    train_icon = '$train_icon',

    facebook_icon = '$facebook_icon',
    twitter_icon = '$twitter_icon',
    instagram_icon = '$instagram_icon',
    pinterest_icon = '$pinterest_icon',
    youtube_icon = '$youtube_icon',
    mail_icon = '$mail_icon',
    master_booking_icon = '$master_booking_icon'

    WHERE admin_id = '$admin_id'";


            $message = "Settings Updated Successfully";
        } else {
            // === INSERT ===
            $query = "INSERT INTO admin_email_customize (
                admin_id, from_email_id, cc_emails, from_email_name, company_name, action_by, address1, address2, address3,
                regards, header_color_code, footer_color_code, support_contact_no, support_email, site_link,
                instagram_link, twitter_link, facebook_link, youtube_link, pinterest_link, app_link, apple_app_link,
                privacy_policy, about_us, press, contact_us, customer_care, user_manual, disclaimer,
                terms_conditions, relationalship_manager, faq, site_login_link, train_support_email, train_support_number,
                bus_support_email, bus_support_number, cab_support_email, cab_support_number,
                hotel_support_email, hotel_support_number, flight_support_email, flight_support_number, name,
                icon, other_icons, flight_icon, bus_icon, hotel_icon, taxi_icon, train_icon,
                facebook_icon, twitter_icon, instagram_icon, pinterest_icon, youtube_icon, mail_icon, master_booking_icon
            ) VALUES (
                '$admin_id', '$from_email_id', '$cc_emails', '$from_email_name', '$company_name', '$action_by', '$address1', '$address2', '$address3',
                '$regards', '$header_color_code', '$footer_color_code', '$support_contact_no', '$support_email', '$site_link',
                '$instagram_link', '$twitter_link', '$facebook_link', '$youtube_link', '$pinterest_link', '$app_link', '$apple_app_link',
                '$privacy_policy', '$about_us', '$press', '$contact_us', '$customer_care', '$user_manual', '$disclaimer',
                '$terms_conditions', '$relationalship_manager', '$faq', '$site_login_link', '$train_support_email', '$train_support_number',
                '$bus_support_email', '$bus_support_number', '$cab_support_email', '$cab_support_number',
                '$hotel_support_email', '$hotel_support_number', '$flight_support_email', '$flight_support_number', '$name',
                '$icon', '$other_icons', '$flight_icon', '$bus_icon', '$hotel_icon', '$taxi_icon', '$train_icon',
                '$facebook_icon', '$twitter_icon', '$instagram_icon', '$pinterest_icon', '$youtube_icon', '$mail_icon', '$master_booking_icon'
            )";
            $message = "Settings Inserted Successfully";
        }

        // Execute Query
        if (!mysqli_query($db, $query)) {
            throw new Exception("DB Query Error: " . mysqli_error($db));
        }

        $this->response($this->json([
            'success' => "1",
            'error'   => "",
            'response'=> $message
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage() . " on line " . $e->getLine()
        ]), 200);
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
    
    private function validateAccount()
{
    $token_id  = $this->_request['access_token'];
    $this->checkTaxivaxiAdmin($token_id); 


    $account_no = isset($this->_request['account_no']) ? trim($this->_request['account_no']) : '';
    $ifsc_code  = isset($this->_request['ifsc_code']) ? trim($this->_request['ifsc_code']) : '';

   
    if (empty($account_no) || empty($ifsc_code)) {
        $result = array(
            "access_token" => $token_id,
            "message"      => "Account number or IFSC code missing",
            "validate_account_data" => null
        );
        $success = array("success" => "0", "error" => "Missing inputs", "response" => $result);
        $this->response($this->json($success), 200);
        return;
    }

 
    $api_url = "https://api.attestr.com/api/v1/public/finanx/acc";
    $basic_token = "T1gwWGY2c3lJQTB2ekFrVmlELmE2ZTUwMjQ3ZmMwZWM1OWFjMmFkNDE1MDFjMWI4Y2FhOjU3NzMyN2VkOTAyYTE0MTcyMWZiMDQyZjVjYzQyNjFkOTU1NzA2N2RlZmQzZWMwMQ";

    $post_data = json_encode([
        "acc" => $account_no,
        "ifsc" => $ifsc_code,
        "fetchIfsc" => true
    ]);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Accept: application/json",
        "Authorization: Basic $basic_token"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);

    $api_response = curl_exec($ch);
    $curl_error   = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        $response = array(
            "success" => "0",
            "error"   => "API request failed: $curl_error",
            "validate_account_data" => null
        );
        $this->response($this->json($response), 200);
        return;
    }


    $result = array(
        "access_token" => $token_id,
        "message"      => "Account validation completed",
        "validate_account_data" => json_decode($api_response, true)
    );

    $success = array("success" => "1", "error" => "", "response" => $result);
    $this->response($this->json($success), 200);
}

private function addadmins()
{
    if ($this->get_request_method() != "POST") {
        $response = ['success' => "0", 'error' => "Method Not Acceptable"];
        $this->response($this->json($response), 406);
    }

    $request   = $this->_request;
    $token_id  = $request['access_token'];
    $admin_id  = $this->checkTaxivaxiAdmin($token_id);

    try {
        $company_id = $request['company_id'];  
        $name       = $request['name'] ?? '';
        $email      = $request['email'];
        $contact    = $request['contact_no'] ?? '';
        $username   = $request['username'];
        $password   = isset($request['password']) ? md5($request['password']) : '';
        $created    = date('Y-m-d H:i:s');

    
        $adminQuery = "SELECT id FROM admin_logins 
                       WHERE (admin_id = '$company_id' AND email = '$email') 
                       LIMIT 1";
        $adminResult = mysqli_query($this->db, $adminQuery);

        if (mysqli_num_rows($adminResult) > 0) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Admin for this company  already exists"
            ]), 200);
        }

       
        $insertQuery = "INSERT INTO admin_logins 
            (admin_id, name, email, contact, username, password, old_password, created) 
            VALUES 
            ('$company_id', '$name', '$email', '$contact', '$username', '$password', NULL, '$created')";

        if (!mysqli_query($this->db, $insertQuery)) {
            throw new Exception("Insert Error: " . mysqli_error($this->db));
        }

        $success = ['success' => "1", 'error' => "", 'response' => "Admin Added Successfully"];
        $this->response($this->json($success), 200);

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage() . " on line " . $e->getLine()
        ];
        $this->response($this->json($response), 200);
    }
}

 private function getadmins() {

      $request = $this->_request;

           $token_id   = $request['access_token'];
        $admin_id   = $this->checkTaxivaxiAdmin($token_id);

    try {
        $sql = "SELECT al.*, a.corporate_name 
        FROM admin_logins al
        LEFT JOIN admins a ON al.admin_id = a.id
       
        ORDER BY al.id DESC";
        $query = mysqli_query($this->db, $sql);

        if (!$query) {
            throw new Exception("DB Error: " . mysqli_error($this->db));
        }

        $result = [];
        while ($row = mysqli_fetch_assoc($query)) {
            $result[] = $row;
        }

        if (!empty($result)) {
            $success = [
                'success' => "1",
                'error'   => "",
                'response'=> [
                    'access_token' => $token_id,
                    'admins'       => $result
                ]
            ];
            $this->response($this->json($success), 200);
        } else {
            $response = [
                'success' => "0",
                'error'   => "No Result Found"
            ];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 500);
    }
}

private function editadmins() {
    $request   = $this->_request;


    $token_id  = isset($request['access_token']) ? $request['access_token'] : null;
    $admin_id  = isset($request['admin_id']) ? intval($request['admin_id']) : 0;

    try {
        if (!$token_id) {
            throw new Exception("Access Token missing");
        }

       
        $admin_id1 = $this->checkTaxivaxiAdmin($token_id);
        if (!$admin_id1) {
            throw new Exception("Invalid access token");
        }

        if ($admin_id <= 0) {
            throw new Exception("Invalid admin_id provided");
        }

      $sql = "SELECT al.*, a.corporate_name 
        FROM admin_logins al
        LEFT JOIN admins a ON al.admin_id = a.id
        WHERE al.id = $admin_id 
        LIMIT 1";
        $query = mysqli_query($this->db, $sql);

        if (!$query) {
            throw new Exception("DB Error: " . mysqli_error($this->db));
        }

        $result = mysqli_fetch_assoc($query);

        if (!empty($result)) {
            $success = [
                'success' => "1",
                'error'   => "",
                'response'=> [
                    'access_token' => $token_id, // return the same token
                    'admin'        => $result
                ]
            ];
            $this->response($this->json($success), 200);
        } else {
            $response = [
                'success' => "0",
                'error'   => "Admin not found"
            ];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 500);
    }
}

private function updateadmins()
{
    if ($this->get_request_method() != "POST") {
        $response = ['success' => "0", 'error' => "Method Not Acceptable"];
        $this->response($this->json($response), 406);
    }

    $request = $this->_request;

    try {
        $company_id = $request['company_id'];  
        $admin_id   = $request['admin_id'];  
        $name       = $request['name'] ?? '';
        $email      = $request['email'] ?? '';
        $contact    = $request['contact_no'] ?? '';
        $username   = $request['username'] ?? '';
         $status   = $request['status'] ?? '';
        

        $modified = date('Y-m-d H:i:s');

        $updateQuery = "UPDATE admin_logins SET
            admin_id = '$company_id',
            name = '$name',
            email = '$email',
            contact = '$contact',
            username = '$username',
             status = '$status',
            modified = '$modified'";


        $updateQuery .= " WHERE id = '$admin_id'";

        if (!mysqli_query($this->db, $updateQuery)) {
            throw new Exception("Update Error: " . mysqli_error($this->db));
        }

        $success = ['success' => "1", 'error' => "", 'response' => "Admin Updated Successfully"];
        $this->response($this->json($success), 200);

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error' => $e->getMessage() . " on line " . $e->getLine()
        ];
        $this->response($this->json($response), 200);
    }
}

private function getsubservicetype() {
    $service_type = $this->_request['service_type'];
    $token_id     = $this->_request['access_token'];
    $admin_id     = $this->checkTaxivaxiAdmin($token_id);


    try {
        
        $sql = mysqli_query(
            $this->db,
         "SELECT * FROM `sub_service_master` WHERE  `service_name`= '$service_type'"
        );

        if (mysqli_num_rows($sql) > 0) {
         
            $result = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $result[] = $row;
            }

            $success = [
                'success'  => "1",
                'error'    => "",
                'response' => [
                    'access_token' => $token_id,
                    'Company'      => $result
                ]
            ];
            $this->response($this->json($success), 200);

        } else {
      
            $sql2 = mysqli_query(
                $this->db,
                "SELECT id,
                        default_label,
                        default_visible,
                        default_sort
                 FROM mis_field_master
                 WHERE service_type = '$service_type'"
            );

            if (mysqli_num_rows($sql2) > 0) {
                $result = [];
                while ($row = mysqli_fetch_assoc($sql2)) {
                    $result[] = $row;
                }

                $success = [
                    'success'  => "1",
                    'error'    => "",
                    'response' => [
                        'access_token' => $token_id,
                        'Company'      => $result
                    ]
                ];
                $this->response($this->json($success), 200);

            } else {
                $response = [
                    'success' => "0",
                    'error'   => 'No Result Found'
                ];
                $this->response($this->json($response), 200);
            }
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}


private function addManagmentFee()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
    }

    try {
        $request  = $this->_request;
        $token_id = $request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $client_id = isset($request['client_id']) ? (int)$request['client_id'] : 0;
        $fees      = isset($request['fees']) ? $request['fees'] : [];

        if (empty($fees)) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "No fees to add"
            ]), 200);
        }

        $inserted   = [];
        $duplicates = [];

        foreach ($fees as $fee) {
            $sub_service = $fee['sub_service_type']; // this is ID
            $per_booking = (int)$fee['is_mgmt_fee_per_booking'];
            $mgmt_fee    = (float)$fee['mgmt_fee'];
            $valid_from  = $fee['valid_from'];
            $valid_to    = $fee['valid_to'];
            $created_by  = $admin_id;

            if ($mgmt_fee < 0) {
                continue; // skip invalid fee
            }

            // Check overlapping dates
           $checkSql = "SELECT id, valid_from, valid_to 
             FROM client_management_fees
             WHERE client_id = $client_id
             AND sub_service_type_id = '$sub_service'
             AND (
                 ('$valid_from' <= valid_to) 
                 AND ('$valid_to' >= valid_from)
             )";
$check = $this->db->query($checkSql);
if ($check && $check->num_rows > 0) {
    $duplicates[] = $this->getSubServiceName($sub_service);
    continue;
}


            // Insert fee
            $sql = "INSERT INTO client_management_fees 
                        (client_id, sub_service_type_id, is_mgmt_fee_per_booking, mgmt_fee, valid_from, valid_to, created_by, created_at, updated_at)
                    VALUES 
                        ($client_id, '$sub_service', $per_booking, $mgmt_fee, '$valid_from', '$valid_to', $created_by, NOW(), NOW())";
            $this->db->query($sql);

            $inserted[] = $this->getSubServiceName($sub_service);
        }

        // Build response message
        $messages = [];
        if (!empty($inserted)) {
            $messages[] = "Inserted fees for: " . implode(", ", $inserted);
        }
        if (!empty($duplicates)) {
            $messages[] = "Duplicate found (not inserted), please edit: " . implode(", ", $duplicates);
        }
        if (empty($messages)) {
            $messages[] = "No fees processed.";
        }

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => implode(" | ", $messages)
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 200);
    }
}


private function getSubServiceName($id)
{
    $sql = "SELECT sub_service_name FROM sub_service_master WHERE id = '".(int)$id."' LIMIT 1";
    $result = $this->db->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        return $row['sub_service_name'];
    }
    return "Unknown ($id)";
}




 private function getmanagementfee() {
    $service_type = isset($this->_request['service_type']) ? $this->_request['service_type'] : '';
    $token_id     = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
    $admin_id     = $this->checkTaxivaxiAdmin($token_id);
    $client_id    = isset($this->_request['client_id']) ? (int)$this->_request['client_id'] : 0;

    try {
        $sql = "
         SELECT cmf.* ,ssm.service_name,ssm.sub_service_name,ta.username
            FROM client_management_fees AS cmf 
            JOIN sub_service_master AS ssm 
                ON cmf.sub_service_type_id = ssm.id  JOIN taxivaxi_admins as ta ON ta.id=cmf.created_by
            WHERE cmf.client_id = $client_id 
              AND ssm.service_name = '$service_type'
        ";

        $query = mysqli_query($this->db, $sql);

        if (!$query) {
            throw new Exception("DB Error: " . mysqli_error($this->db));
        }

        $result = [];
        if (mysqli_num_rows($query) > 0) {
            while ($row = mysqli_fetch_assoc($query)) {
                $result[] = $row;
            }

            $success = [
                'success'  => "1",
                'error'    => "",
                'response' => [
                    'access_token' => $token_id,
                    'Company'      => $result
                ]
            ];
            $this->response($this->json($success), 200);

        } else {
            $response = [
                'success' => "0",
                'error'   => 'No Result Found'
            ];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}


private function updateManagmentFee()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
    }

    try {
        $request    = $this->_request;
        $token_id   = $request['access_token'];
        $admin_id   = $this->checkTaxivaxiAdmin($token_id);

        $fee_id     = isset($request['fee_id']) ? (int)$request['fee_id'] : 0;
        $mgmt_fee   = isset($request['mgmt_fee']) ? (float)$request['mgmt_fee'] : 0;
        $valid_from = isset($request['valid_from']) ? $request['valid_from'] : null;
        $valid_to   = isset($request['valid_to']) ? $request['valid_to'] : null;

        if ($fee_id <= 0) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Invalid Fee ID"
            ]), 200);
        }

        if ($mgmt_fee < 0) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Management Fee cannot be negative"
            ]), 200);
        }

        
        $sql = "UPDATE client_management_fees 
                SET mgmt_fee   = $mgmt_fee,
                    valid_from = '$valid_from',
                    valid_to   = '$valid_to',
                     modify_by   = '$admin_id',
                    updated_at = NOW()
                WHERE id = $fee_id";

        $this->db->query($sql);

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => "Management Fee Updated Successfully"
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 200);
    }
}


private function getCheckCompanyManagmentFee() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT 
    a.id AS company_id,
    a.corporate_name AS company_name,
    CASE WHEN COUNT(cmf.client_id) > 0 THEN 1 ELSE 0 END AS has_fee
FROM 
    admins a
LEFT JOIN 
    client_management_fees cmf ON cmf.client_id = a.id
GROUP BY 
    a.id, a.corporate_name");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                // var_dump($result);
                $result = array(
                    'access_token' => $token_id,
                    'Companies' => $result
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
	
private function updatePromoCode()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
    }

    $request   = $this->_request;
    $token_id  = isset($request['access_token']) ? $request['access_token'] : '';
    $admin_id  = $this->checkTaxivaxiAdmin($token_id);

    $promo_id   = isset($request['promo_id']) ? intval($request['promo_id']) : 0;
    $airline_id = isset($request['airline_id']) ? intval($request['airline_id']) : 0;
    $promo_code = isset($request['promo_code']) ? trim($request['promo_code']) : '';

    if (empty($promo_id) || empty($airline_id) || empty($promo_code)) {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Missing required parameters"
        ]), 200);
    }

    try {
        $updateQuery = "
            UPDATE client_airline_promo_code_mapping
            SET airline_id  = '$airline_id',
                promo_code  = '$promo_code'
            WHERE id = '$promo_id'
        ";

        if (!mysqli_query($this->db, $updateQuery)) {
            throw new Exception("Update Error: " . mysqli_error($this->db));
        }

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => "Promo Code Updated Successfully"
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 200);
    }
}

private function getPromoCode()
    {
    if ($this->get_request_method() != "POST") {
        $this->response(
            $this->json(['success' => "0", 'error' => "Method Not Acceptable"]),
            406
        );
    }

    $request   = $this->_request;
    $token_id  = isset($request['access_token']) ? $request['access_token'] : '';
    $admin_id  = $this->checkTaxivaxiAdmin($token_id);

    if (!$admin_id) {
        $this->response(
            $this->json(['success' => "0", 'error' => "Invalid access token"]),
            200
        );
    }

    $client_id = isset($request['admin_id']) ? (int)$request['admin_id'] : 0;

    if ($client_id <= 0) {
        $this->response(
            $this->json(['success' => "0", 'error' => "Client ID is missing or invalid"]),
            200
        );
    }

    try {
        $sql = "
        SELECT 
               capm.id,
    capm.client_id,
    capm.airline_id,
    a.airline_short_name AS airline_name,
    capm.promo_code,
    capm.created_by,
    ta.username AS created_by_name,
    capm.created_at,
    capm.modified_at
FROM client_airline_promo_code_mapping capm
LEFT JOIN airlines a 
       ON capm.airline_id = a.id
LEFT JOIN taxivaxi_admins ta
       ON capm.created_by = ta.id
WHERE capm.client_id = '$client_id'
        ";

        $query = mysqli_query($this->db, $sql);
        if (!$query) {
            throw new Exception("DB Error: " . mysqli_error($this->db));
        }

        $result = [];
        while ($row = mysqli_fetch_assoc($query)) {
            $result[] = $row;
        }

        if (!empty($result)) {
            $this->response(
                $this->json([
                    'success'  => "1",
                    'error'    => "",
                    'response' => [
                        'access_token' => $token_id,
                        'promocode'    => $result
                    ]
                ]),
                200
            );
        } else {
            $this->response(
                $this->json(['success' => "0", 'error' => "No promo codes found"]),
                200
            );
        }

    } catch (Exception $e) {
        $this->response(
            $this->json(['success' => "0", 'error' => $e->getMessage()]),
            500
        );
    }
}

private function addPromoCode()
    {
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
    }

    $request   = $this->_request;
    $token_id  = isset($request['access_token']) ? $request['access_token'] : '';
    $admin_id  = $this->checkTaxivaxiAdmin($token_id);

    $client_id   = isset($request['company_id']) ? intval($request['company_id']) : 0;
    $airline_id  = isset($request['airline_id']) ? intval($request['airline_id']) : 0;
    $promo_code  = isset($request['promo_code']) ? trim($request['promo_code']) : '';

    if (empty($client_id) || empty($airline_id) || empty($promo_code)) {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Missing required parameters"
        ]), 200);
    }

    try {
      
        $checkQuery = "
            SELECT id FROM client_airline_promo_code_mapping
            WHERE client_id = '$client_id' AND airline_id = '$airline_id'
            LIMIT 1
        ";
        $checkResult = mysqli_query($this->db, $checkQuery);

        if (!$checkResult) {
            throw new Exception("Check Query Error: " . mysqli_error($this->db));
        }

        if (mysqli_num_rows($checkResult) > 0) {
       
            $this->response($this->json([
                'success' => "0",
                'error'   => "Promo code already exists for this client and airline"
            ]), 200);
        }

       
        $insertQuery = "
            INSERT INTO client_airline_promo_code_mapping
            (client_id, airline_id, promo_code, created_by, created_at, modified_at)
            VALUES ('$client_id', '$airline_id', '$promo_code', '$admin_id', NOW(), NOW())
        ";
        if (!mysqli_query($this->db, $insertQuery)) {
            throw new Exception("Insert Error: " . mysqli_error($this->db));
        }

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => "Promo Code Added Successfully"
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 200);
    }
}

private function getmisfield() {
    $service_type = $this->_request['service_type'];
    $token_id     = $this->_request['access_token'];
    $admin_id     = $this->checkTaxivaxiAdmin($token_id);
    $client_id    = $this->_request['client_id']; // make sure you pass client_id from JS

    try {
        
        $sql = mysqli_query(
            $this->db,
         "SELECT 
                cmfc.field_id AS id,
                cmfc.custom_label AS default_label,
                cmfc.is_visible AS default_visible,
                cmfc.sort_order AS default_sort
             FROM client_mis_field_config cmfc
             JOIN mis_field_master cfm ON cmfc.field_id = cfm.id
             WHERE cmfc.client_id   = '$client_id'
               AND cfm.service_type = '$service_type'"
        );

        if (mysqli_num_rows($sql) > 0) {
         
            $result = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $result[] = $row;
            }

            $success = [
                'success'  => "1",
                'error'    => "",
                'response' => [
                    'access_token' => $token_id,
                    'Company'      => $result
                ]
            ];
            $this->response($this->json($success), 200);

        } else {
      
            $sql2 = mysqli_query(
                $this->db,
                "SELECT id,
                        default_label,
                        default_visible,
                        default_sort
                 FROM mis_field_master
                 WHERE service_type = '$service_type'"
            );

            if (mysqli_num_rows($sql2) > 0) {
                $result = [];
                while ($row = mysqli_fetch_assoc($sql2)) {
                    $result[] = $row;
                }

                $success = [
                    'success'  => "1",
                    'error'    => "",
                    'response' => [
                        'access_token' => $token_id,
                        'Company'      => $result
                    ]
                ];
                $this->response($this->json($success), 200);

            } else {
                $response = [
                    'success' => "0",
                    'error'   => 'No Result Found'
                ];
                $this->response($this->json($response), 200);
            }
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}

    private function getmisfieldlist() {

    $service_type = $this->_request['service_type'];
    $token_id     = $this->_request['access_token'];
    $admin_id     = $this->checkTaxivaxiAdmin($token_id);
    $client_id    = $this->_request['client_id']; 

    try {
        $sql = mysqli_query(
            $this->db,
            "SELECT 
                cmfc.field_id AS id,
                cmfc.custom_label AS default_label,
                cmfc.is_visible AS default_visible,
                cmfc.sort_order AS default_sort
             FROM client_mis_field_config cmfc
             JOIN mis_field_master cfm ON cmfc.field_id = cfm.id
             WHERE cmfc.client_id   = '$client_id'
               AND cfm.service_type = '$service_type'"
        );

        $result = [];
        if ($sql && mysqli_num_rows($sql) > 0) {
            while ($row = mysqli_fetch_assoc($sql)) {
                $result[] = $row;
            }
        }

        // Always return something
        $success = [
            'success'  => "1",
            'error'    => "",
            'response' => [
                'access_token' => $token_id,
                'Company'      => $result
            ]
        ];
        $this->response($this->json($success), 200);

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}

    private function addReportSetting()
    {
    if ($this->get_request_method() != "POST") {
        $this->response($this->json(['success'=>"0",'error'=>"Method Not Acceptable"]), 406);
    }

    $token_id   = $this->_request['access_token'];
    $admin_id   = $this->checkTaxivaxiAdmin($token_id);

    $request       = $this->_request;
    $client_id     = $request['client_id'];
    $service_type  = isset($request['service_type']) ? $request['service_type'] : '';

    $visible       = isset($request['visible']) ? $request['visible'] : [];
    $sort          = isset($request['sort']) ? $request['sort'] : [];
    $custom_label  = isset($request['custom_label']) ? $request['custom_label'] : [];

    try {
        $didUpdate = false;
        $didInsert = false;

        foreach ($sort as $field_id => $sort_order) {
            $is_visible = isset($visible[$field_id]) ? 1 : 0;
            $label      = isset($custom_label[$field_id]) 
                            ? mysqli_real_escape_string($this->db, $custom_label[$field_id]) 
                            : '';

            // Save 0 for invisible fields, keep the actual number for visible fields
            $sort_order_save = $is_visible ? $sort_order : 0;

            $checkQuery = mysqli_query(
                $this->db,
                "SELECT id FROM client_mis_field_config 
                 WHERE client_id = '$client_id' AND field_id = '$field_id'"
            );

            if (mysqli_num_rows($checkQuery) > 0) {
                $updateQuery = "
                    UPDATE client_mis_field_config 
                    SET custom_label = '$label',
                        is_visible   = '$is_visible',
                        sort_order   = '$sort_order_save',
                        modified_by  = '$admin_id',
                        modified_at  = NOW()
                    WHERE client_id = '$client_id' 
                      AND field_id  = '$field_id'";
                if (!mysqli_query($this->db, $updateQuery)) {
                    throw new Exception("Update Error: " . mysqli_error($this->db));
                }
                $didUpdate = true;
            } else {
                $insertQuery = "
                    INSERT INTO client_mis_field_config 
                    (client_id, field_id, custom_label, is_visible, sort_order, modified_by, created_at) 
                    VALUES 
                    ('$client_id', '$field_id', '$label', '$is_visible', '$sort_order_save', '$admin_id', NOW())";
                if (!mysqli_query($this->db, $insertQuery)) {
                    throw new Exception("Insert Error: " . mysqli_error($this->db));
                }
                $didInsert = true;
            }
        }

        $action = $didUpdate ? "Updated" : "Saved";
        $msg = !empty($service_type) 
            ? ucfirst($service_type)." MIS Report Settings $action Successfully"
            : "Report Settings $action Successfully";

        $this->response($this->json(['success'=>"1","error"=>"","response"=>$msg]), 200);

    } catch (Exception $e) {
        $this->response($this->json(['success'=>"0",'error'=>$e->getMessage()]), 200);
    }
}

    private function getAllCompaniesMISSettingChek() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT a.id AS company_id, a.corporate_name AS company_name, ta.username AS rm_name, ta.contact_no AS rm_contact_no, CASE WHEN COUNT(c.client_id) > 0 THEN 1 ELSE 0 END AS stay FROM admins a LEFT JOIN taxivaxi_admins ta ON ta.id = a.default_rm_id LEFT JOIN client_mis_field_config c ON c.client_id = a.id GROUP BY a.id, a.corporate_name, ta.username, ta.contact_no;");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                // var_dump($result);
                $result = array(
                    'access_token' => $token_id,
                    'Companies' => $result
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
    
    private function gettaxivaxiuser()
{
    if ($this->get_request_method() != "POST") {
        $this->response(
            $this->json(['success' => "0", 'error' => "Method Not Acceptable"]),
            406
        );
    }

    $request  = $this->_request;
    $token_id = isset($request['access_token']) ? $request['access_token'] : '';
    $admin_id = $this->checkTaxivaxiAdmin($token_id);

    if (!$admin_id) {
        $this->response(
            $this->json(['success' => "0", 'error' => "Invalid access token"]),
            200
        );
    }

    try {
        $sql = "SELECT id, username FROM taxivaxi_admins WHERE status='1'";
        $query = mysqli_query($this->db, $sql);

        if (!$query) {
            throw new Exception("DB Error: " . mysqli_error($this->db));
        }

        $result = [];
        while ($row = mysqli_fetch_assoc($query)) {
            $result[] = $row;
        }

        if (!empty($result)) {
            $this->response(
                $this->json([
                    'success'  => "1",
                    'error'    => "",
                    'response' => [
                        'access_token'   => $token_id,
                        'taxivaxi_users' => $result
                    ]
                ]),
                200
            );
        } else {
            $this->response(
                $this->json(['success' => "0", 'error' => "No users found"]),
                200
            );
        }

    } catch (Exception $e) {
        $this->response(
            $this->json(['success' => "0", 'error' => $e->getMessage()]),
            500
        );
    }
}

private function scheduleCall()
{
    if ($this->get_request_method() != "POST") {
        $this->response(
            $this->json(array('success' => "0", 'error' => "Method Not Acceptable")),
            406
        );
    }

    $request = $this->_request;
    $rawInput = file_get_contents("php://input");
    $jsonInput = json_decode($rawInput, true);

    if (is_array($jsonInput)) {
        $request = array_merge($request, $jsonInput);
    }

    $date = isset($request['date']) ? trim(strip_tags($request['date'])) : '';
    $time = isset($request['time']) ? trim(strip_tags($request['time'])) : '';
    $all_in_one = isset($request['allInOne']) ? trim(strip_tags($request['allInOne'])) : '';
    $others_text = isset($request['othersText']) ? trim(strip_tags($request['othersText'])) : '';
    $name = isset($request['name']) ? trim(strip_tags($request['name'])) : '';
    $email = isset($request['email']) ? trim(strip_tags($request['email'])) : '';
    $mobile = isset($request['mobile']) ? trim(strip_tags($request['mobile'])) : '';
    $company_name = isset($request['companyName']) ? trim(strip_tags($request['companyName'])) : '';
    $remark = isset($request['remark']) ? trim(strip_tags($request['remark'])) : '';
    $captcha_checked = isset($request['captchaChecked']) ? $request['captchaChecked'] : false;
    $services = isset($request['services']) ? $request['services'] : array();

    if (!is_array($services)) {
        $decoded_services = json_decode($services, true);
        if (is_array($decoded_services)) {
            $services = $decoded_services;
        } else {
            $services = explode(',', $services);
        }
    }

    $selected_services = array();
    foreach ($services as $service) {
        $service = trim(strip_tags($service));
        if ($service !== '') {
            $selected_services[] = $service;
        }
    }

    $is_captcha_checked = ($captcha_checked === true || $captcha_checked === 1 || $captcha_checked === '1' || strtolower($captcha_checked) === 'true');

    if (empty($date) || empty($time) || empty($name) || empty($email) || empty($mobile) || empty($company_name)) {
        $this->response($this->json(array(
            'success' => "0",
            'error' => "Missing required parameters"
        )), 200);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->response($this->json(array(
            'success' => "0",
            'error' => "Invalid email address"
        )), 200);
    }

    if (!$is_captcha_checked) {
        $this->response($this->json(array(
            'success' => "0",
            'error' => "Captcha verification is required"
        )), 200);
    }

    if (empty($selected_services) && strtolower($all_in_one) !== 'yes' && empty($others_text)) {
        $this->response($this->json(array(
            'success' => "0",
            'error' => "Please select at least one service"
        )), 200);
    }

    $services_text = !empty($selected_services) ? implode(', ', $selected_services) : '-';
    $safe_date = htmlspecialchars($date, ENT_QUOTES, 'UTF-8');
    $safe_time = htmlspecialchars($time, ENT_QUOTES, 'UTF-8');
    $safe_all_in_one = htmlspecialchars($all_in_one, ENT_QUOTES, 'UTF-8');
    $safe_services = htmlspecialchars($services_text, ENT_QUOTES, 'UTF-8');
    $safe_others_text = htmlspecialchars($others_text, ENT_QUOTES, 'UTF-8');
    $safe_name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safe_email = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safe_mobile = htmlspecialchars($mobile, ENT_QUOTES, 'UTF-8');
    $safe_company_name = htmlspecialchars($company_name, ENT_QUOTES, 'UTF-8');
    $safe_remark = htmlspecialchars($remark, ENT_QUOTES, 'UTF-8');

    try {
        $db_date = mysqli_real_escape_string($this->db, $date);
        $db_time = mysqli_real_escape_string($this->db, $time);
        $db_all_in_one = mysqli_real_escape_string($this->db, $all_in_one);
        $db_services = mysqli_real_escape_string($this->db, json_encode(array_values($selected_services)));
        $db_others_text = mysqli_real_escape_string($this->db, $others_text);
        $db_name = mysqli_real_escape_string($this->db, $name);
        $db_email = mysqli_real_escape_string($this->db, $email);
        $db_mobile = mysqli_real_escape_string($this->db, $mobile);
        $db_company_name = mysqli_real_escape_string($this->db, $company_name);
        $db_remark = mysqli_real_escape_string($this->db, $remark);
        $db_captcha_checked = $is_captcha_checked ? '1' : '0';

        $insertQuery = "
            INSERT INTO schedule_call_details
            (schedule_date, schedule_time, all_in_one, services, others_text, name, email, mobile, company_name, remark, captcha_checked, created_at)
            VALUES
            ('$db_date', '$db_time', '$db_all_in_one', '$db_services', '$db_others_text', '$db_name', '$db_email', '$db_mobile', '$db_company_name', '$db_remark', '$db_captcha_checked', NOW())
        ";

        if (!mysqli_query($this->db, $insertQuery)) {
            throw new Exception("Insert Error: " . mysqli_error($this->db));
        }

        $schedule_call_id = mysqli_insert_id($this->db);

        $mail_body = CT_MAIL_HEADER;
        $mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#785eff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">New Schedule Call Request</td>
                            </tr>
                            <tr>
                                <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Request ID: '.$schedule_call_id.' | '.$safe_date.' at '.$safe_time.'</td>
                            </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#785eff;font-weight:bold;">Team</span></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
                            <tr>
                                <td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">A new schedule call request has been received.<br/>The details are mentioned below:</td>
                            </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%">
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
                            <tr>
                                <td width="35%"><hr></td>
                                <td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#785eff;font-weight:bold;font-size:16px;text-transform:uppercase;">Schedule Details</td>
                                <td width="35%"><hr></td>
                            </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%">
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                        </table>';

        $rows = array(
            'Date' => $safe_date,
            'Time' => $safe_time,
            'All In One' => $safe_all_in_one,
            'Services' => $safe_services,
            'Other Service Details' => $safe_others_text,
            'Name' => $safe_name,
            'Email' => '<a href="mailto:'.$safe_email.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$safe_email.'</a>',
            'Mobile' => $safe_mobile,
            'Company Name' => $safe_company_name,
            'Remark' => $safe_remark
        );

        foreach ($rows as $label => $value) {
            if ($value === '') {
                $value = '-';
            }
            $mail_body .= '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
                                <tr>
                                    <td width="10%">&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$label.':</td>
                                    <td width="10%">&nbsp;</td>
                                    <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$value.'</td>
                                </tr>
                            </table>';
        }

        $mail_body .= '<table border="0" cellspacing="0" width="100%">
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                        </table>';
        $mail_body .= CT_MAIL_FOOTER;

        $this->sendAsyncEmail("sendCotravEmail", "sonali.magar@cotrav.co", "New Schedule Call Request | $safe_company_name", $mail_body, "", "info@cotrav.co", "", "", "");

        $customer_mail_body = '<table border="0" cellspacing="0" cellpadding="0" width="620" align="left" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:13px;color:#222;max-width:620px;">
                                    <tr>
                                        <td>&nbsp;</td>
                                    </tr>
                                    <tr>
                                        <td style="font-family:Trebuchet MS, Helvetica, sans-serif;line-height:22px;padding-left:20px;padding-right:20px;">Dear '.$safe_name.',</td>
                                    </tr>
                                    <tr>
                                        <td>&nbsp;</td>
                                    </tr>
                                    <tr>
                                        <td style="font-family:Trebuchet MS, Helvetica, sans-serif;line-height:22px;padding-left:20px;padding-right:20px;">Thank you for scheduling a call with CoTrav.</td>
                                    </tr>
                                    <tr>
                                        <td>&nbsp;</td>
                                    </tr>
                                    <tr>
                                        <td style="font-family:Trebuchet MS, Helvetica, sans-serif;line-height:22px;padding-left:20px;padding-right:20px;">We have received your call request regarding your corporate travel requirements. Our team will connect with you at the scheduled date and time.</td>
                                    </tr>
                                    <tr>
                                        <td>&nbsp;</td>
                                    </tr>
                                    <tr>
                                        <td style="font-family:Trebuchet MS, Helvetica, sans-serif;line-height:22px;font-weight:bold;padding-left:20px;padding-right:20px;">Call Request Details:</td>
                                    </tr>
                                    <tr>
                                        <td>&nbsp;</td>
                                    </tr>';

        $customer_rows = array(
            'Date' => $safe_date,
            'Time' => $safe_time,
            'Company Name' => $safe_company_name,
            'Selected Services' => $safe_services,
            'All-in-One Requirement' => $safe_all_in_one,
            'Remarks' => $safe_remark
        );

        foreach ($customer_rows as $label => $value) {
            if ($value === '') {
                $value = '-';
            }
            $customer_mail_body .= '<tr>
                                        <td style="padding-left:20px;padding-right:20px;padding-bottom:5px;">
                                            <table border="0" cellspacing="0" cellpadding="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
                                                <tr>
                                                    <td width="200" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$label.':</td>
                                                    <td valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$value.'</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>';
        }

        $customer_mail_body .= '<tr>
                                        <td>&nbsp;</td>
                                    </tr>
                                    <tr>
                                        <td style="font-family:Trebuchet MS, Helvetica, sans-serif;line-height:22px;padding-left:20px;padding-right:20px;">We look forward to speaking with you.</td>
                                    </tr>
                                    <tr>
                                        <td>&nbsp;</td>
                                    </tr>
                                    <tr>
                                        <td style="font-family:Trebuchet MS, Helvetica, sans-serif;line-height:22px;padding-left:20px;padding-right:20px;">Best regards,<br>CoTrav</td>
                                    </tr>
                                    <tr>
                                        <td>&nbsp;</td>
                                    </tr>
                                </table>';

        $this->sendAsyncEmail("sendCotravEmail", $email, "Your CoTrav Call Request Has Been Received", $customer_mail_body, "", "info@cotrav.co", "", "", "");

        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array(
                'schedule_call_id' => $schedule_call_id,
                'message' => "Schedule call request sent successfully"
            )
        )), 200);
    } catch (Exception $e) {
        $this->response($this->json(array(
            'success' => "0",
            'error' => $e->getMessage()
        )), 200);
    }
}


}

// Initiiate Library
$api = new API;
$api->processApi();
?>
