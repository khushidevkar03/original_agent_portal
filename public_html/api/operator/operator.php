<?php

ini_set('memory_limit', '-1');
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
include "../common.php";
include "../mail_templates.php";
include "../updated_ct_mail_templates.php";
include "updated_ct_mail_templates.php";
include "mail_templates.php";
require_once("../db.php");
include "GCM.php";
require_once("Rest.inc.php");
//require_once('phpMailer/class.phpmailer.php');

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/");
define("BASE_URL", "https://corporate.taxivaxi.com/");


define("TAXIVAXI_NUMBER", "9560073077, 8130374111, 9990045953");  //Vinod Singh, Ankit
define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
define("TAXIVAXI_TAXI_EMAIL", "balwant@taxivaxi.com");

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

    //-------------------------------PROFILES------------------------------//


    private function profile() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);

        $response = array('success' => "1", 'error' => "", "response" => $operator);
        $this->response($this->json($response), 200);
    }

    private function changePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);
        $operator_id = $operator['id'];

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];


        try {
            $sql = mysqli_query($this->db, "select id from operators where id = '$operator_id' and password = md5('$current_password')");

            //If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array('success' => "0", 'error' => 'New Password and Re-Password Does Not Match!!');
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE operators set password = md5('$new_password') WHERE id = $operator_id";
                    mysqli_query($this->db, $query);
                    if (!mysqli_error($this->db)) {
                        $result = array('message' => 'Password Changed Successfully');
                        $result = array('access_token' => $token_id, 'user' => $result);
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    } else {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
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

    //----------------------------------HOME------------------------------//
    //--------------------------------------------------------------------------------//

    private function login() {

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
            if (!empty($username) and!empty($password)) {
                /* if(filter_var($username, FILTER_VALIDATE_EMAIL))
                  { */

                $sql = mysqli_query($this->db, "SELECT * from operators where username = '$username' AND password = '$enc_pwd'");

                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $operator_id = $result['id'];


                    // If success everythig is good send header as "OK" and user details
                    /* mysqli_query($this->db,"UPDATE admins set access_token = '$token' where id = '$admin_id'"); */
                    mysqli_query($this->db, "INSERT into operator_access_tokens (operator_id, access_token) VALUES ('$operator_id', '$token')");
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                    $result = array('access_token' => $token, 'operator' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    } else
                        $response = array('success' => "0", 'error' => "Invalid Username or Password");
                    $this->response($this->json($response), 200);
                }

                /* }
                  else
                  {
                  $response = array('success' => "0", "error" => "Invalid Username");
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

    private function logout() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);

        try {
            mysqli_query($this->db, "DELETE from operator_access_tokens  where access_token = '$token_id'");

            $response = array('success' => "1", 'error' => "", "response" => $operator);
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function home() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);
        $operator_id = $operator['id'];

        try {
            $result = array();
            $result['bk_count'] = 0;

            $sql = mysqli_query($this->db, "SELECT count(*) as `bk_count` from operator_bookings 
					where operator_id = '$operator_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            }


            $result2['invoice_amount'] = 0;
            $result2['invoice_count'] = 0;

            $result3 = array();
            $result3['un_ass_bk_count'] = 0;

            $sql3 = mysqli_query($this->db, "SELECT count(*) as `un_ass_bk_count` 
					from operator_bookings 
					where is_assigned=0
					and is_invoiced=0 and operator_id='$operator_id'");
            if (mysqli_num_rows($sql3) > 0) {
                $result3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
            }

            $result = array('access_token' => $token_id, 'Bookings' => $result, 'Amount' => $result2, 'Unassigned' => $result3,
            );
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function forgotPassword() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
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
                /* if(filter_var($username, FILTER_VALIDATE_EMAIL))
                  { */

                $sql = mysqli_query($this->db, "SELECT * from operators where username = '$username' LIMIT 1");

                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $operator_id = $result['id'];

                    // If success everythig is good send header as "OK" and operator details
                    $tpassword = $result['password'];
                    mysqli_query($this->db, "UPDATE operators set old_password = '$tpassword' where username = '$username'");
                    mysqli_query($this->db, "UPDATE operators set password = '$enc_pwd' where username = '$username'");

                    $details['name'] = $result['operator_name'];
                    $details['password'] = $password;

                    $mail_body = forgotPasswordMail($details);
                    $this->sendAsyncEmail("sendEmail",$result['username'], "Password Reset!!", $mail_body,"", "bookings@cotrav.co","","","");

                    $result = array('access_token' => $token, 'operator' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => "Wrong username!!");
                    $this->response($this->json($response), 200);
                }

                /* }
                  else
                  {
                  $response = array('success' => "0", "error" => "Invalid Username");
                  $this->response($this->json($response),200);
                  } */
            } else {
                $response = array('success' => "0", "error" => "Please Enter Username/Email");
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

    private function getAllCities() {
        $token_id = $this->_request['access_token'];
        $employee_id = $this->checkEmployee($token_id);

        $sql3 = mysqli_query($this->db, "SELECT admin_id FROM users where id='$employee_id'");
        $result3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $admin_id = $result3['admin_id'];

        try {
            $sql = mysqli_query($this->db, "select * from cities where id in (select city_id from rates where admin_id = '$admin_id')");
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

    private function getAllTaxiTypes() {
        $token_id = $this->_request['access_token'];
        $employee_id = $this->checkEmployee($token_id);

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
        $employee_id = $this->checkEmployee($token_id);

        $city_id = $this->_request['city_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];
        $operator_id = $this->_request['operator_id'];
        $tour_type = $this->_request['tour_type'];

        try {
            $sql = mysqli_query($this->db, "select * from operator_rates  where city_id='$city_id' and taxi_type_id='$taxi_type_id' and operator_id='$operator_id' and tour_type = '$tour_type'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Packages' => $result);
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

    private function getCityId($city_name) {
        $sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1");
        if (mysqli_num_rows($sql) > 0) {
            $res = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $city_id = $res['id'];
            return $city_id;
        }
        return 0;
    }

    private function getBookings() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);
        $type = $this->_request['type'];

        $operator_id = $operator['id'];

        //echo $operator_id; 

        try {
            $query = "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`
				from bookings `b`
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where ob.operator_id = '$operator_id'";

            switch ($type) {
                case '1':  //Active (Unassigned)
                    {
                        $query .= " and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and ob.is_assigned = 0 and ob.is_rejected = 0 order by pickup_datetime asc";
                        break;
                    }
                case '2': //Active (Assigned)
                    {
                        $query .= " and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime and ob.is_assigned = 1 order by pickup_datetime asc";
                        break;
                    }
                case '3': //Archived (Unassigned)
                    {
                        $query .= " and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime and ob.is_assigned = 0 and ob.is_rejected = 0 order by pickup_datetime asc";
                        break;
                    }
                case '4': //Archived (Assigned)
                    {
                        $query .= " and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime and ob.is_assigned = 1 order by pickup_datetime asc";
                        break;
                    }
                case '5': {
                        $query .= " and ob.is_rejected = 1 order by pickup_datetime asc";
                        break;
                    }
            }
            //This query to be used
            $sql = mysqli_query($this->db, $query);

            $result = array();

            /* $api_url = "http://taxivaxi.in/business/api/viewBookingTaxivaxi";

              //$data['server_token'] = "X_LO36fxO79F3U7qfRVKn2FM-A_VJxz3Mqz_edr7";
              $data['booking_id'] = $booking_id;

              $api_url = sprintf("%s?%s", $api_url, http_build_query($data));
              $curl = curl_init();
              curl_setopt($curl, CURLOPT_URL, $api_url);
              curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);

              $res = curl_exec($curl);
              curl_close($curl); */


            if (mysqli_num_rows($sql) > 0) {
                while ($res = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $res;
                }
            } else {
                $response = array('success' => "0", 'error' => "No Result Found");
                $this->response($this->json($response), 200);
            }
            $result = array('access_token' => $token_id, 'Bookings' => $result);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getBookingDetail() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);
        $booking_id = $this->_request['booking_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT b.*,  c.name `pickup_city`,
					r.package_name `package_name`, r.kms, r.hours,
					tm.name `taxi_model_name`, t.reg_no, tt.name `taxi_type_name`,ob.status `status_operator`,ob.driver_id,ob.driver_name,ob.driver_contact,ob.driver_id,ob.taxi_id,ob.created `operator_assign_time`,ob.assign_time `assigned_by_operator_time`
					from bookings `b` 
					left join operator_bookings `ob` on b.id = ob.booking_id
					left join rates `r` on b.rate_id = r.id  
					left join cities `c` on b.city_id = c.id
					left join operator_taxis `t` on ob.taxi_id = t.id
					left join taxi_models `tm` on t.taxi_model_id = tm.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					where  b.id = '$booking_id'");


            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT 
							p.people_name, p.people_email, p.people_cid, p.people_contact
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
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function acceptBooking() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $query = mysqli_query($this->db, "UPDATE operator_bookings set is_accepted = '1', accept_time = now(), status = 'Accepted' where booking_id = '$booking_id'");
            if ($query) {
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

    private function rejectBooking() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $query = mysqli_query($this->db, "UPDATE operator_bookings set is_rejected = '1', reject_time = now(), status = 'Rejected' where booking_id = '$booking_id'");
            if ($query) {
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

    private function assignBooking() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);
        //$operator_branch_id = $operator['id'];
        $operator_id = $operator['id'];
        $operator_contact = $operator['operator_contact'];
        $operator_name = $operator['operator_name'];
        $operator_email = $operator['operator_email'];

        $booking_id = $this->_request['booking_id'];
        $driver_id = $this->_request['driver_id'];
        $driver_name = $this->_request['driver_name'];
        $driver_contact = $this->_request['driver_contact'];

        $taxi_id = $this->_request['taxi_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];
        $taxi_model_id = $this->_request['taxi_model_id'];
        $taxi_reg_no = $this->_request['taxi_reg_no'];
        //$taxi_model = $this->_request['taxi_model'];



        try {
            if (!$taxi_id) {
                $taxi_id = $this->_addTaxi($operator_id, $taxi_reg_no, $taxi_model_id, $taxi_type_id);
            }
            if (!$driver_id) {
                $driver_id = $this->_addDriver($operator_id, $driver_name, $driver_contact);
            }

            /* if(!$taxi_id || !$driver_id)
              {
              $response = array('success' => "0", 'error' => 'Could not Assign!!');
              $this->response($this->json($response),200);
              } */

            mysqli_query($this->db, "UPDATE operator_bookings set driver_id = '$driver_id', driver_name = '$driver_name', driver_contact = '$driver_contact', taxi_id = '$taxi_id', taxi_reg_no = '$taxi_reg_no', is_assigned = 1, status = 'Assigned', assign_time = now() WHERE booking_id = '$booking_id'");

            mysqli_query($this->db, "UPDATE bookings set driver_name = '$driver_name',
				driver_contact='$driver_contact', operator_id = '$operator_id', operator_name = '$operator_name',
				operator_contact = '$operator_contact', operator_email = '$operator_email',
				taxi_model_id = '$taxi_model_id', taxi_reg_no = '$taxi_reg_no', is_assign = 1,
				status_auth_taxivaxi = 3, status = 'Assigned' , assign_date=now()
				where id = '$booking_id'");

            if (!mysqli_error($this->db)) {
                //Insert Assign Log
                mysqli_query($this->db, "INSERT INTO taxi_assign_log(booking_id,user_id,driver_id,taxi_id,assigned_by) VALUES ('$booking_id','$operator_id','$driver_id','$taxi_id','operator')");

                $sqlb = mysqli_query($this->db, "SELECT 
						b.*, 
						r.package_name, 
						tm.name `taxi_model_namee`,
						a.contact_name `tcs_name`, a.contact_no `tcs_no` , a.notification_to_passengers, a.taxivaxi_loc_ot_number, ssi.sender_id `sms_sender_id`
						from bookings `b` 
						left join rates `r` on b.rate_id = r.id 
						left join taxi_models `tm`on b.taxi_model_id = tm.id 
						left join admins `a` on b.admin_id = a.id
						left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $sms_sender_id = $resultb['sms_sender_id'];
                $sms_sender_name = 'TaxiVaxi';
                //Shall be replaced with proper Sender Name from the Database Later
                if ($sms_sender_id == 'TLPARO') {
                    $sms_sender_name = 'TravelParo';
                    $send_email = 0;
                }

                //For sms to tcs
                $booking_details['tcs_name'] = $resultb['tcs_name'];
                $booking_details['tcs_no'] = $resultb['tcs_no'];
                $notification_to_passengers = $resultb['notification_to_passengers'];

                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['id'] = $resultb['id'];
                $booking_details['reference_no'] = $resultb['reference_no'];
                $booking_details['pickup_location'] = $resultb['pickup_location'];
                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                $pickup_datetime = date('d M Y h:i A', strtotime($booking_details['pickup_datetime']));
                $booking_details['taxivaxi_number'] = $resultb['taxivaxi_loc_ot_number'];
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
                    $booking_details['taxi_model_name'] = 'Sedan';
                } else {
                    $booking_details['taxi_model_name'] = $resultb['taxi_model_namee'];
                }


                $booking_details['taxi_reg_no'] = $resultb['taxi_reg_no'];
                $booking_details['driver_name'] = $resultb['driver_name'];
                $booking_details['driver_contact'] = $resultb['driver_contact'];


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
						where pb.booking_id = '$booking_id' ORDER BY pb.id");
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

                //Communicate to spoc
                /* $mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);
                  sendEmail($booking_details['email'],$booking_details['reference_no']." - ".$company_name." Booking Assigned Successfully!!",$mail_body); */

                $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'spoc');
                $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " - Booking Assigned Successfully!!", $mail_body,"", "bookings@cotrav.co","","","");


                //Communicate to all employees

                if ($notification_to_passengers == '1') {
                    foreach ($oes as $oe) {

                        $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);
                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " - Booking Assigned Successfully!!", $mail_body,"", "bookings@cotrav.co","","","");
                    }
                }

                //SMS to SPOC

                $m = "Dear " . $booking_details["name"] . "\n\nYour Booking ID " . $booking_details["booking_id"] . " is confirmed.\n\nPickup From: " . substr($booking_details["pickup_location"], 0, 29) . "\nPickup on: " . $pickup_datetime . "\nCar: " . $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")\nDriver: " . $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")\nPassenger: " . substr($oe_names, 0, 29) . "\n\nFor any assistance, please call us at " . substr($booking_details['taxivaxi_number'], 0, 22) . "\n\n$sms_sender_name";

                /* $m = "Dear ".$booking_details["name"]."\n\nYour Booking ID ".$booking_details["booking_id"]." is confirmed.\n\nPickup From: ".$booking_details["pickup_location"]."\nPickup on: ".$pickup_datetime."\nCar: ".$booking_details["taxi_model_name"]." (".$booking_details["taxi_reg_no"].")\nDriver: ".$booking_details["driver_name"]." (".$booking_details["driver_contact"].")\nPassenger: ".$oe_names."\n\nFor any assistance, please call us at ".$booking_details['taxivaxi_number']."\n\n$sms_sender_name"; */

                //sendESMS($booking_details['user_contact'], $m, $sms_sender_id);
                //sendESMS('9881102875', $m, $sms_sender_id);


                if ($notification_to_passengers == '1') {
                    foreach ($oes as $oe) {
                        $m = "Dear " . $oe["people_name"] . "\n\nYour Booking ID " . $booking_details["booking_id"] . " is confirmed.\n\nPickup From: " . substr($booking_details["pickup_location"], 0, 29) . "\nPickup on: " . $pickup_datetime . "\nCar: " . $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")\nDriver: " . $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")\n\nFor any assistance, please call us at " . substr($booking_details['taxivaxi_number'], 0, 22) . "\n\nRegards\n$sms_sender_name";
                        /* $m = "Dear ".$oe["people_name"]."\n\nYour Booking ID ".$booking_details["booking_id"]." is confirmed.\n\nPickup From: ".$booking_details["pickup_location"]."\nPickup on: ".$pickup_datetime."\nCar: ".$booking_details["taxi_model_name"]." (".$booking_details["taxi_reg_no"].")\nDriver: ".$booking_details["driver_name"]." (".$booking_details["driver_contact"].")\n\nFor any assistance, please call us at ".$booking_details['taxivaxi_number']."\n\nRegards\n$sms_sender_name"; */
                        sendSMS($oe['people_contact'], $m, $sms_sender_id);
                    }
                }

                //SMS to driver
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

                //$m = "Booking from TaxiVaxi.\nBooking Id: ".$booking_details['reference_no']."\nCar Type: ".$booking_details['taxi_model_name']."\nFrom: ".$booking_details['pickup_location']."\nTime: ".date('d M Y - h:i a', strtotime($resultb['pickup_datetime']))."\nGuest: ".$guest."\n\nCarry Duty Slip and put the booking Id. Report 15 mins before time.\n\nRegards\nTaxiVaxi";

                $m = "Booking from TaxiVaxi.\nBooking Id: " . $booking_details['reference_no'] . "\nCar Type: " . $booking_details['taxi_model_name'] . "\nFrom: " . $booking_details['pickup_location'] . "\nTime: " . date('d M Y - h:i a', strtotime($resultb['pickup_datetime'])) . "\nGuest: " . $guest . "\n\nCarry Duty Slip and put the booking Id. Report 15 mins before time.\n\nRegards\nTaxiVaxi";

                sendSMS($driver_contact, $m);

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Assign!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxis() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);

        $operator_id = $operator['id'];

        //echo $operator_id; 

        try {
            $query = "SELECT t.*,tt.name `taxi_type`,tm.name `taxi_model`
				from operator_taxis `t`
				left join taxi_types `tt` on t.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where t.operator_id = '$operator_id'";

            //This query to be used
            $sql = mysqli_query($this->db, $query);

            $result = array();


            if (mysqli_num_rows($sql) > 0) {
                while ($res = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $res;
                }
            } else {
                $response = array('success' => "0", 'error' => "No Result Found");
                $this->response($this->json($response), 200);
            }
            $result = array('access_token' => $token_id, 'Taxis' => $result);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function _addTaxi($operator_id, $taxi_reg_no, $taxi_model_id, $taxi_type_id) {
        $taxi_id = 0;
        /* $sql = mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id') ON DUPLICATE KEY UPDATE taxi_model_id='$taxi_model_id'"); */
        $sql = mysqli_query($this->db, "SELECT id from operator_taxis where operator_id = '$operator_id' and reg_no = '$taxi_reg_no'and taxi_model_id = '$taxi_model_id'");
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $taxi_id = $rlt['id'];
            mysqli_query($this->db, "UPDATE operator_taxis set taxi_model_id = '$taxi_model_id' WHERE id = '$taxi_id'");
        } else {
            mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id')");
            $taxi_id = mysqli_insert_id($this->db);
        }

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

    public function getOperator($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT o.* from operators `o` inner join operator_access_tokens `oat` on oat.operator_id = o.id where oat.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $operator = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                return $operator;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    private function getTaxiModelsByBookingId() {
        $token_id = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];

        try {
            $sqlt = mysqli_query($this->db, "select b.taxi_type_id,tt.name `taxi_type` from bookings `b` left join taxi_types `tt` on b.taxi_type_id = tt.id where b.id='$booking_id'");
            $rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
            $taxi_type_id = $rltt['taxi_type_id'];
            $taxi_type = $rltt['taxi_type'];

            if ($taxi_type_id) {
                $sql = mysqli_query($this->db, "SELECT * from taxi_models where taxi_type_id = '$taxi_type_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $result = array();
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                        array_push($result, $rlt);
                        // $result[] = $rlt;
                    }
                    $result = array('access_token' => $token_id, 'taxi_type' => $taxi_type, 'taxi_type_id' => $taxi_type_id, 'TaxiModels' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'No Taxi Model Found');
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
                    $result = array('access_token' => $token_id, 'Taxis' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'No Result Found2');
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getTaxis() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);
        $booking_id = $this->_request['booking_id'];

        $operator_id = $operator['id'];

        try {
            $sqlt = mysqli_query($this->db, "select b.taxi_type_id,tt.name `taxi_type` from bookings `b` left join taxi_types `tt` on b.taxi_type_id = tt.id where b.id='$booking_id'");
            $rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
            $taxi_type_id = $rltt['taxi_type_id'];
            $taxi_type = $rltt['taxi_type'];

            if ($taxi_type_id) {
                $sql = mysqli_query($this->db, "SELECT * from operator_taxis where taxi_type_id = '$taxi_type_id' and operator_id = '$operator_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $result = array();
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                        array_push($result, $rlt);
                        // $result[] = $rlt;
                    }
                    $result = array('access_token' => $token_id, 'Taxis' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'No Result Found');
                    $this->response($this->json($response), 200);
                }
            } else {
                $sql = mysqli_query($this->db, "select * from operator_taxis WHERE operator_id = '$operator_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $result = array();
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                        array_push($result, $rlt);
                        // $result[] = $rlt;
                    }
                    $result = array('access_token' => $token_id, 'Taxis' => $result);
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => 'No Result Found');
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxiModels() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);

        $operator_id = $operator['id'];

        try {
            $sql = mysqli_query($this->db, "select tm.*,tt.name `taxi_type` from taxi_models `tm` left join taxi_types `tt` on tm.taxi_type_id = tt.id");



            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'TaxiModels' => $result);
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

    private function getTaxiDetail() {
        //$token_id = $this->_request['access_token'];
        //$operator = $this->getOperator($token_id);
        $taxi_id = $this->_request['taxi_id'];

        //$operator_id = $operator['id'];

        try {
            $sql = mysqli_query($this->db, "SELECT t.*,tm.name `taxi_model_name` from operator_taxis `t` left join taxi_models `tm` on tm.id = t.taxi_model_id where t.id = '$taxi_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result = array('Taxi' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Taxi Not Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getDrivers() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);

        $operator_id = $operator['id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from operator_drivers where operator_id = '$operator_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Drivers' => $result);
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

    private function getDriverBookings() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);

        $operator_id = $operator['id'];
        $driver_id = $this->_request['driver_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`
				from bookings `b`
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where md5(ob.driver_id) = '$driver_id' order by b.pickup_datetime desc");

            $driver_name = "";
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    if (!$driver_name) {
                        $driver_name = $rlt['driver_name'];
                        $driver_contact = $rlt['driver_contact'];
                    }
                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result, 'driver_name' => $driver_name, 'driver_contact' => $driver_contact);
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

    private function getTaxiBookings() {
        $token_id = $this->_request['access_token'];
        $operator = $this->getOperator($token_id);

        $operator_id = $operator['id'];
        $taxi_id = $this->_request['taxi_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT b.id, b.reference_no, b.pickup_location, b.pickup_datetime,b.tour_type, tt.name `taxi_type`, tm.name `taxi_model`,t.reg_no, ob.driver_name,ob.driver_contact, ob.created `operator_assign_time`,ob.is_accepted `accepted_by_operator`, ob.is_rejected `rejected_by_operator`,ob.is_assigned `assigned_by_operator`,ob.status `operator_status`
				from bookings `b`
				left join operator_bookings `ob` on b.id = ob.booking_id
				left join operator_taxis `t` on ob.taxi_id = t.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join taxi_models `tm` on t.taxi_model_id = tm.id
				where md5(ob.taxi_id) = '$taxi_id' order by b.pickup_datetime desc");

            $taxi_reg_no = "";

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    if (!$taxi_reg_no) {
                        $taxi_reg_no = $rlt['reg_no'];
                        $taxi_model = $rlt['taxi_model'];
                        $taxi_type = $rlt['taxi_type'];
                    }
                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result, 'taxi_reg_no' => $taxi_reg_no, 'taxi_model' => $taxi_model, 'taxi_type' => $taxi_type);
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

    private function getDriverDetail() {
        //$token_id = $this->_request['access_token'];
        //$operator = $this->getOperator($token_id);
        $driver_id = $this->_request['driver_id'];

        //$operator_id = $operator['id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from operator_drivers where id = '$driver_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result = array('Driver' => $result);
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

    private function getAllOperatorRates() {
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];

        try {
            if ($user == 'Operator') {
                $operator = $this->getOperator($token_id);
                $operator_id = $operator['id'];

                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type` FROM operator_rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id WHERE r.operator_id='$operator_id' ");
            } elseif ($user == 'Taxivaxi') {
                $admin_id = '';
                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, o.operator_name FROM operator_rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id left join operators `o` on r.operator_id = o.id");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Rates' => $result);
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

    private function getOperatorBookingReport() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];

        $operator_id = '';
        if ($user_type == 'taxivaxi') {
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
            $operator_id = $this->_request['operator_id'];
        } else {
            $operator = $this->getOperator($token_id);
            $operator_id = $operator['id'];
        }


        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";


        try {
            $query = "SELECT b.operator_name,
					b.reference_no,b.driver_name,b.driver_contact,b.taxi_reg_no,b.operator_package,b.pickup_location,b.drop_city_name,b.booking_date,b.pickup_datetime,b.is_assign,b.assign_date,tt.name `taxi_type`,c.name `city`,b.tour_type
					from bookings `b` 
					left join operator_bookings `ob` on ob.booking_id = b.id 
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					left join cities `c` on ob.city_id = c.id
					where b.operator_id = '$operator_id'";

            if ($from_date) {
                $query .= " and b.pickup_datetime between '$from_date' and now()";
            }
            if ($from_date && $to_date) {
                $query .= " and b.pickup_datetime between '$from_date' and '$to_date'";
            }

            if ($is_invoice) {  //For invoice report
                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";
            }
            $query .= " order by b.id asc";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_datetime = $rlt['created'];
                    $booking_date = explode(' ', $booking_datetime)[0];
                    $booking_time = explode(' ', $booking_datetime)[1];
                    $pickup_datetime = $rlt['pickup_datetime'];
                    $pickup_date = explode(' ', $pickup_datetime)[0];
                    $pickup_time = explode(' ', $pickup_datetime)[1];
                    $assign_datetime = $rlt['assign_date'];

                    $rlt2 = array();
                    $rlt2['Operator Name'] = $rlt['operator_name'];
                    $rlt2['Booking ID'] = $rlt['reference_no'];
                    switch ($rlt['tour_type']) {
                        case '0': {
                                $rlt2['Tour Type'] = 'Radio';
                                break;
                            }
                        case '1': {
                                $rlt2['Tour Type'] = 'Local';
                                break;
                            }
                        case '2': {
                                $rlt2['Tour Type'] = 'Outstation';
                                break;
                            }
                    }
                    $rlt2['Vehicle Type'] = $rlt['taxi_type'];
                    $rlt2['Package Name'] = $rlt['operator_package'];
                    $rlt2['Pickup Location'] = $rlt['pickup_location'];
                    $rlt2['Drop Location'] = $rlt['drop_location'];
                    $rlt2['Booking Date'] = $booking_date;
                    $rlt2['Booking Time'] = $booking_time;
                    $rlt2['Pickup Date'] = $pickup_date;
                    $rlt2['Pickup Time'] = $pickup_time;

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";
                    if ($assign_datetime) {
                        $rlt2['Assign Date'] = explode(' ', $assign_datetime)[0];
                        $rlt2['Assign Time'] = explode(' ', $assign_datetime)[1];
                    }
                    array_push($result, $rlt2);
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

    private function getAllOperatorInvoices() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        else {
            $operator_id = $this->getOperator($token_id);
            $operator_id = $operator['id'];
        }

        try {
            $query = "SELECT 
						b.*, 
						c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_operator `invoice_comment_operator`, i.bill_id, i.approved_by, i.rejected_by,i.taxivaxi_approved_time,i.created `invoice_created`,bill.bill_reference_no,
						u.user_cid, u.user_name,
						a.corporate_code, a.corporate_name
						from bookings `b`
						left join user_bookings `ub` on ub.booking_id = b.id
						left join operator_invoices `i` on b.op_invoice_id = i.id
						left join users `u` on ub.user_id = u.id
						left join admins `a` on b.admin_id=a.id
						left join cities `c` on b.city_id = c.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join taxi_models `tm` on b.taxi_model_id = tm.id
						left join operator_bills `bill` on i.bill_id = bill.id
						where b.is_op_invoice = 1 and i.status = '$type'";

            if ($operator_id)
                $query .= " and b.operator_id = '$operator_id'";

            $query .= " order by b.id";
            $sql = mysqli_query($this->db, $query);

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

    private function clearOperatorInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_id = $this->_request['invoice_id'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        //$approved_by = $this->_request['approved_by'];

        $query = mysqli_query($this->db, "UPDATE operator_invoices SET previous_status=status, 
				status=6, approved_by='$auth_id', taxivaxi_approved_time=now() WHERE id = '$invoice_id'");
        if (!mysqli_error($this->db)) {
            $success = array('success' => "1", "error" => "", "response" => "Success");
            $this->response($this->json($success), 200);
        } else {
            $this->sendErrorResponse("Invoice Not Approved");
        }
    }

    public function createOperatorBill() {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $bill_amount = $this->_request['bill_amount'];
        $service_tax = $this->_request['service_tax'];
        $tds = $this->_request['tds'];
        $bill_ref_no = mysqli_escape_string($this->db, $this->_request['bill_ref_no']);
        $bill_receipt = $this->_request['bill_receipt'];

        $invoice_count = count(explode(',', $invoice_ids));

        //$tour_type = $this->_request['tour_type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);


        $bk_id = explode(",", $booking_ids)[0];
        $sql_query3 = "SELECT b.operator_id FROM bookings `b` WHERE b.id='$bk_id'";
        $sql3 = mysqli_query($this->db, $sql_query3);
        $result = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $operator_id = $result['operator_id'];

        /* $sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM operator_invoices WHERE id IN(".$invoice_ids.")";
          $sql = mysqli_query($this->db, $sql_query2);
          $result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
          $sum_amount = round($result['sub_total'],2); */

        mysqli_query($this->db, "INSERT INTO operator_bills(invoice_ids, booking_ids, bill_amount, operator_id, bill_receipt, service_tax_paid, tds, invoice_count) VALUES ('$invoice_ids', '$booking_ids', '$bill_amount', '$operator_id','$bill_receipt','$service_tax','$tds',$invoice_count)");
        $bill_id = (string) mysqli_insert_id($this->db);
        $b_id = intval($bill_id);
        if (!$bill_ref_no)
            $bill_ref_no = "OPBILL" . str_pad($b_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE operator_bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $sql_query = "UPDATE operator_invoices SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);


        $success = array('success' => "1", "error" => "", "bill_id" => $bill_ref_no,);
        $this->response($this->json($success), 200);
    }

    public function editOperatorBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $bill_amount = $this->_request['bill_amount'];
        $service_tax = $this->_request['service_tax'];
        $tds = $this->_request['tds'];
        $bill_ref_no = mysqli_escape_string($this->db, $this->_request['bill_ref_no']);
        $bill_receipt = $this->_request['bill_receipt'];

        //$tour_type = $this->_request['tour_type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        mysqli_query($this->db, "UPDATE operator_bills set bill_reference_no = '$bill_ref_no', bill_amount = '$bill_amount', bill_receipt =  '$bill_receipt', service_tax_paid = '$service_tax', tds = '$tds' WHERE id = '$bill_id'");

        $success = array('success' => "1", "error" => "", "bill_id" => $bill_ref_no,);
        $this->response($this->json($success), 200);
    }

    public function invoiceStatusPaid() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query = "UPDATE operator_invoices SET previous_status=status, status=5, is_paid=1 WHERE bill_id = '$bill_id'";
        $query = mysqli_query($this->db, $sql_query);


        $success = array('success' => "1", "error" => "", "response" => $result['sub_total']);
        $this->response($this->json($success), 200);
    }

    public function billStatusPaid() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $payment_date = $this->_request['payment_date'];
        $payment_amount = $this->_request['payment_amount'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_account_no = $this->_request['payment_account_no'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query = "UPDATE operator_bills SET 
				is_paid=1, payment_date='$payment_date', payment_amount='$payment_amount',
				payment_mode='$payment_mode', payment_account_no='$payment_account_no'
				WHERE id='$bill_id'";
        $query = mysqli_query($this->db, $sql_query);

        $sql_query2 = "UPDATE operator_invoices SET previous_status=status, status=5, is_paid=1 WHERE bill_id = '$bill_id'";

        $query2 = mysqli_query($this->db, $sql_query2);

        if (!mysqli_error($this->db)) {
            $success = array('success' => "1", "error" => "", "response" => "Success");
            $this->response($this->json($success), 200);
        } else {
            $this->sendErrorResponse(mysqli_error($this->db));
        }
    }

    private function getAllOperatorBills() {
        $token_id = $this->_request['access_token'];
        $paid_status = intval($this->_request['type']);
        $user_type = $this->_request['user_type'];

        if ($user_type == 'taxivaxi')
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        else {
            $operator = $this->getOperator($token_id);
            $operator_id = $operator['id'];
        }


        try {
            $query = '';
            if ($user_type == 'operator') {
                $query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.is_paid='$paid_status' and b.operator_id='$operator_id'";
            } elseif ($user_type == 'taxivaxi') {
                $query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.is_paid = '$paid_status'";
            }
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Bills' => $result);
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

    public function viewOperatorBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        // $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $result2 = array();

        $sql = mysqli_query($this->db, "SELECT b.*,o.operator_name,o.beneficiary_name,o.beneficiary_account_no,o.service_tax_number,o.operator_address FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.id='$bill_id'");
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        //$invoice_ids = $result['invoice_ids'];

        $sql2 = mysqli_query($this->db, "SELECT i.*,b.reference_no FROM operator_invoices `i` left join bookings `b` on b.op_invoice_id = i.id WHERE i.bill_id = '$bill_id'");

        while ($rlt = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
            array_push($result2, $rlt);
        }

        $result_s = array('access_token' => $token_id, 'Bill' => $result, 'Invoices' => $result2);
        $success = array('success' => "1", "error" => "", "response" => $result_s);
        $this->response($this->json($success), 200);
    }

    private function addOperator() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_details = $this->_request['operator_details'];
        $operator_details['operator_name'] = mysqli_escape_string($this->db, $operator_details['operator_name']);

        $contacts = $operator_details['contacts'];

        $password = md5('taxi123');

        try {
            $query = "INSERT INTO operators (tds_rate, night_start_time,night_end_time,operator_name, operator_email, operator_contact, username, password, operator_address,website,contact_name,contact_email,contact_no,beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,is_service_tax_applicable,service_tax_number,added,modified,gst_id,pan_no, added_by) VALUES ('" . $operator_details['tds_rate'] . "','" . $operator_details['night_start_time'] . "','" . $operator_details['night_end_time'] . "','" . $operator_details['operator_name'] . "','" . $operator_details['operator_email'] . "','" . $operator_details['operator_contact'] . "','" . $operator_details['operator_contact'] . "','$password','" . $operator_details['operator_address'] . "','" . $operator_details['website'] . "','" . $operator_details['contact_name'] . "','" . $operator_details['contact_email'] . "','" . $operator_details['contact_no'] . "','" . $operator_details['beneficiary_name'] . "','" . $operator_details['beneficiary_account_no'] . "','" . $operator_details['bank_name'] . "','" . $operator_details['ifsc_code'] . "','" . $operator_details['is_service_tax_applicable'] . "','" . $operator_details['service_tax_number'] . "',now(),now(),'" . $operator_details['gst_id'] . "','" . $operator_details['pan_no']. "','" . $auth_id . "')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);


                $query1 = "INSERT INTO operator_accounts (beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,is_verified,is_active,added_by,operator_id) VALUES ('" . $operator_details['beneficiary_name'] . "','" . $operator_details['beneficiary_account_no'] . "','" . $operator_details['bank_name'] . "','" . $operator_details['ifsc_code'] . "',1,1,'$auth_id','$operator_id')";
                mysqli_query($this->db, $query1);

                for ($i = 0; $i < count($contacts); $i++) {
                    if ($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone']) {
                        $query = "INSERT INTO operator_contacts (operator_id, name, email, phone) VALUES ('$operator_id','" . $contacts[$i]['name'] . "','" . $contacts[$i]['email'] . "','" . $contacts[$i]['phone'] . "')";
                        mysqli_query($this->db, $query);
                    }
                }

                $sql = mysqli_query($this->db, "SELECT * FROM operators WHERE id='$operator_id' ");
                $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $vendor_name = $op_details['operator_name'];
                $vendor_email = $op_details['operator_email'];

                $mail_body = addOperatorSendEmail($op_details, $vendor_name);
                $this->sendAsyncEmail("sendEmail","" . $vendor_email, "TaxiVaxi Greetings | Vendor Registration Successful | $vendor_name", $mail_body,"", "bookings@cotrav.co","","","");

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Added Successfully!',
                    'Operator' => $operator_details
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
                    'error' => mysqli_error($this->db)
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

    private function editOperator() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $operator_details = $this->_request['operator_details'];

        $contacts = $operator_details['contacts'];

        try {

            $query = "UPDATE operators set tds_rate = '" . $operator_details['tds_rate'] . "', night_start_time = '" . $operator_details['night_start_time'] . "', night_end_time = '" . $operator_details['night_end_time'] . "', operator_name = '" . $operator_details['operator_name'] . "', operator_email = '" . $operator_details['operator_email'] . "', operator_contact = '" . $operator_details['operator_contact'] . "',operator_address = '" . $operator_details['operator_address'] . "',website = '" . $operator_details['website'] . "',contact_name = '" . $operator_details['contact_name'] . "',contact_email = '" . $operator_details['contact_email'] . "',contact_no = '" . $operator_details['contact_no'] . "',beneficiary_name = '" . $operator_details['beneficiary_name'] . "',beneficiary_account_no = '" . $operator_details['beneficiary_account_no'] . "',bank_name = '" . $operator_details['bank_name'] . "',ifsc_code = '" . $operator_details['ifsc_code'] . "',is_service_tax_applicable = '" . $operator_details['is_service_tax_applicable'] . "',service_tax_number = '" . $operator_details['service_tax_number'] . "',modified = now(),gst_id = '" . $operator_details['gst_id'] . "',pan_no = '" . $operator_details['pan_no'] . "',no_of_cabs_ownership = '" . $operator_details['no_of_cabs_ownership'] . "',payment_days = '" . $operator_details['payment_days'] . "',operator_rating = '" . $operator_details['operator_rating'] . "',last_modified_by = '" . $auth_id . "' where id = '$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                for ($i = 0; $i < count($contacts); $i++) {
                    if ($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone']) {
                        $name = $contacts[$i]['name'];
                        $email = $contacts[$i]['email'];
                        $phone = $contacts[$i]['phone'];

                        $query = "INSERT INTO operator_contacts (operator_id, name, email, phone) VALUES ('$operator_id', '$name', '$email', '$phone') ON DUPLICATE KEY UPDATE name='$name';";
                        mysqli_query($this->db, $query);
                    }
                }

                $sql = mysqli_query($this->db, "SELECT * FROM operators WHERE id='$operator_id' ");
                $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $vendor_name = $op_details['operator_name'];
                $vendor_email = $op_details['operator_email'];

                $mail_body = updateOperatorSendEmail($op_details, $vendor_name);
                $this->sendAsyncEmail("sendEmail","" . $vendor_email, " $vendor_name | Vendor Updated Successful | TaxiVaxi Corporate ", $mail_body,"", "bookings@cotrav.co","","","");

                $result = array('access_token' => $token_id, 'message' => 'Operator Edited Successfully!!!', 'Operator' => $operator_details);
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

    private function getAllEscalationMatrixOfOperator() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT * FROM escalation_matrix_of_operator WHERE operator_id='$operator_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Matrix' => $result);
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

    private function addEscalationMatrixOfOperator() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $level = $this->_request['level'];
        $name = $this->_request['name'];
        $email = $this->_request['email'];
        $number = $this->_request['number'];

        try {
            $query = "INSERT INTO escalation_matrix_of_operator (operator_id,level,contact_name,contact_email,contact_no) VALUES ('$operator_id','$level','$name','$email','$number')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $matrix_id = mysqli_insert_id($this->db);

                $sql = mysqli_query($this->db, "SELECT a.*,o.operator_name,o.operator_email FROM escalation_matrix_of_operator a LEFT JOIN operators o ON o.id=a.operator_id WHERE a.id='$matrix_id' ");
                $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $vendor_name = $op_details['operator_name'];
                $vendor_email = $op_details['operator_email'];

                $mail_body = addEscalationMatrixSendEmail($op_details, $vendor_name);
              
                $this->sendAsyncEmail("sendEmail","" . $vendor_email, "$vendor_name | Escalation Matrix Added Successful | TaxiVaxi Corporate ", $mail_body,"", "bookings@cotrav.co","","","");

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Matrix Added Successfully!',
                    'Matrix_id' => $matrix_id,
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
                    'error' => mysqli_error($this->db)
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

    private function editEscalationMatrixOfOperator() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $id = $this->_request['id'];
        $operator_id = $this->_request['operator_id'];
        $level = $this->_request['level'];
        $name = $this->_request['name'];
        $email = $this->_request['email'];
        $number = $this->_request['number'];

        try {
            $query = "UPDATE escalation_matrix_of_operator SET level='$level', contact_name='$name', contact_email='$email', contact_no='$number' WHERE id='$id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $sql = mysqli_query($this->db, "SELECT a.*,o.operator_name,o.operator_email FROM escalation_matrix_of_operator a LEFT JOIN operators o ON o.id=a.operator_id WHERE a.id='$id' ");
                $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $vendor_name = $op_details['operator_name'];
                $vendor_email = $op_details['operator_email'];

                $mail_body = updateEscalationMatrixSendEmail($op_details, $vendor_name);
                $this->sendAsyncEmail("sendEmail","" . $vendor_email, "$vendor_name | Escalation Matrix Updated Successful | TaxiVaxi Corporate ", $mail_body,"", "bookings@cotrav.co","","","");

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Updated Successfully!',
                    'Matrix_id' => $id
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
                    'error' => mysqli_error($this->db)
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

    private function updateOperatorCancelChecque() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $document = $this->_request['document'];

        try {
            $query = "UPDATE operators SET cancelled_cheque='$document' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function updateOperatorPan() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $document = $this->_request['document'];

        try {
            $query = "UPDATE operators SET pan_card_document='$document' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function updateOperatorAgreement() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $document = $this->_request['document'];

        try {
            $query = "UPDATE operators SET agreement_document='$document' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function updateOperatorMsme() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $document = $this->_request['document'];

        try {
            $query = "UPDATE operators SET msme_declaration='$document' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function updateOperatorTds() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $document = $this->_request['document'];

        try {
            $query = "UPDATE operators SET tds_declaration='$document' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function updateOperatorGst() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $document = $this->_request['document'];

        try {
            $query = "UPDATE operator_billing_entities_gst SET gst_certificate_document='$document' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function addOperatorAccount() {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

        $operator_id = mysqli_escape_string($this->db, $this->_request['operator_id']);
        $beneficiary_name = mysqli_escape_string($this->db, $this->_request['beneficiary_name']);
        $beneficiary_account_no = mysqli_escape_string($this->db, $this->_request['beneficiary_account_no']);
        $bank_name = mysqli_escape_string($this->db, $this->_request['bank_name']);
        $ifsc_code = mysqli_escape_string($this->db, $this->_request['ifsc_code']);
        $is_verified = mysqli_escape_string($this->db, $this->_request['is_verified']);
        
        $cancelled_cheque = isset($this->_request['cancelled_cheque']) ? $this->_request['cancelled_cheque'] : '';
        $qr_code = isset($this->_request['qr_code']) ? $this->_request['qr_code'] : '';
 
        try {
           
            $query=mysqli_query($this->db,"SELECT is_super_admin from taxivaxi_admins WHERE id='$taxivaxi_user_id' limit 1");
            $res = mysqli_fetch_array($query, MYSQLI_ASSOC);
            $is_super_admin=$res['is_super_admin'];
            $is_approved = ($is_super_admin == '1') ? '1' : '0';

            $query = "INSERT INTO operator_accounts (operator_id, beneficiary_name, beneficiary_account_no, bank_name, ifsc_code, is_verified, added_by,cancelled_cheque,qr_code,is_approved) VALUES ('$operator_id','$beneficiary_name', '$beneficiary_account_no','$bank_name', '$ifsc_code','$is_verified', '$taxivaxi_user_id','$cancelled_cheque','$qr_code','$is_approved')";

            mysqli_query($this->db, $query);

            $account_id = mysqli_insert_id($this->db);
            if (!$account_id) {
                $this->sendErrorResponse(mysqli_error($this->db));
            } else {
                $sql = mysqli_query($this->db, "SELECT a.*,o.operator_name,o.operator_email FROM operator_accounts a LEFT JOIN operators o ON o.id=a.operator_id  WHERE a.id='$account_id' ");
                $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $vendor_name = $op_details['operator_name'];
                $vendor_email = $op_details['operator_email'];
                $email_content_details = $this->getEmailContentData(76);
                if($is_approved=='0'){
                    $query1 = "INSERT INTO unapprove_operator_accounts (beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,is_verified,is_active,edited_by,operator_id,cancelled_cheque,qr_code,action,account_id) VALUES ('$beneficiary_name','$beneficiary_account_no','$bank_name','$ifsc_code','$is_verified','1','$taxivaxi_user_id','$operator_id','$cancelled_cheque','$qr_code','Add','$account_id')";
                    mysqli_query($this->db, $query1);
                  
                    $mail_body = addOperatorAccountDetailsApprovalEmailBody($op_details, $email_content_details);
                    $this->sendAsyncEmail("sendEmail",'ankitg@taxivaxi.com',"Added Account Details Pending Approval - " . $vendor_name, $mail_body,"", "bookings@cotrav.co","","","");
                }else{
                    $mail_body = addOperatorBankAccountSendEmail($op_details, $vendor_name);
                    $this->sendAsyncEmail("sendEmail","" . $vendor_email, "$vendor_name | Bank Account Added Successful | TaxiVaxi Corporate ", $mail_body,"", "bookings@cotrav.co","","","");
                }

                $this->sendSuccessResponse('response', array(), "Operator Account Added Successfully", $access_token);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function editOperatorAccount() {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
                
        try {
            $id = $this->_request['account_id'];
            $operator_id = mysqli_escape_string($this->db, $this->_request['operator_id']);
            $beneficiary_name = mysqli_escape_string($this->db, $this->_request['beneficiary_name']);
            $beneficiary_account_no = mysqli_escape_string($this->db, $this->_request['beneficiary_account_no']);
            $bank_name = mysqli_escape_string($this->db, $this->_request['bank_name']);
            $ifsc_code = mysqli_escape_string($this->db, $this->_request['ifsc_code']);
            $is_verified = mysqli_escape_string($this->db, $this->_request['is_verified']);
            $is_active = mysqli_escape_string($this->db, $this->_request['is_active']);
            
            $cancelled_cheque = $this->_request['cancelled_cheque'];
            $qr_code = $this->_request['qr_code'];
                
            $query=mysqli_query($this->db,"SELECT is_super_admin from taxivaxi_admins WHERE id='$taxivaxi_user_id' limit 1");
            $res = mysqli_fetch_array($query, MYSQLI_ASSOC);
            $is_super_admin=$res['is_super_admin'];
             
            if($is_super_admin == '1'){
                $query = "UPDATE operator_accounts SET beneficiary_name='$beneficiary_name', beneficiary_account_no='$beneficiary_account_no',bank_name='$bank_name', ifsc_code='$ifsc_code',is_verified='$is_verified',is_active='$is_active',cancelled_cheque ='$cancelled_cheque',qr_code='$qr_code',is_approved='1' WHERE id='$id'";
                mysqli_query($this->db, $query);
    
                $sql = mysqli_query($this->db, "SELECT a.*,o.operator_name,o.operator_email FROM operator_accounts a LEFT JOIN operators o ON o.id=a.operator_id WHERE a.id='$id' ");
                $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $vendor_name = $op_details['operator_name'];
                $vendor_email = $op_details['operator_email'];
    
                $mail_body = editOperatorBankAccountSendEmail($op_details, $vendor_name);
                $this->sendAsyncEmail("sendEmail","" . $vendor_email, "$vendor_name | Bank Account Updated Successfully | TaxiVaxi Corporate ", $mail_body,"", "bookings@cotrav.co","","","");

                // sendEmail("sonali.magar@taxivaxi.com", "$vendor_name | Bank Account Updated Successful | TaxiVaxi Corporate ", $mail_body, 'TaxiVaxi Corporate<corporate@taxivaxi.com>', []);
    
                $response = array(
                    'success' => "0",
                    'error' => '',
                    'message' => 'Operator Updated Successfully!',
                );
                $this->response($this->json($response), 200);
            }else{
                 $query1 = "INSERT INTO unapprove_operator_accounts (beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,is_verified,is_active,edited_by,operator_id,account_id,cancelled_cheque,qr_code) VALUES ('$beneficiary_name','$beneficiary_account_no','$bank_name','$ifsc_code','$is_verified','$is_active','$taxivaxi_user_id','$operator_id','$id','$cancelled_cheque','$qr_code')";
                 mysqli_query($this->db, $query1);
                 
                $sq = mysqli_query($this->db, "SELECT operator_name FROM operators WHERE id = '$operator_id' limit 1");
				$rlt = mysqli_fetch_array($sq);
				$operator_name=	$rlt['operator_name'];
          
                $dynamicData = ['Sir',$beneficiary_name,$beneficiary_account_no,$bank_name,$ifsc_code];
				sendCheerioWhatsTXIVXIappMessageWithoutHeader('8130374111','op_account_edit', $dynamicData);
          
                $email_content_details = $this->getEmailContentData(76);
           
                $mail_body = editedOperatorAccountDetailsApprovalEmailBody($beneficiary_name,$beneficiary_account_no,$bank_name,$ifsc_code,$is_varified,$operator_name,$cancelled_cheque,$email_content_details);
                $this->sendAsyncEmail("sendEmail",'ankitg@taxivaxi.com',"Edited Account Details Pending Approval - " . $operator_name, $mail_body,"", "bookings@cotrav.co","","","");
 
                $response = array( 'success' => "1", 'error' => '', 'message' => 'Operator Account Details Updated Successfully, Pending approval!');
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
    
    private function getAllEntitiesOfOperator() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT o.*, s.name state_name, a.username added_by_name FROM operator_billing_entities_gst o LEFT JOIN states s ON s.id=o.state_id LEFT JOIN taxivaxi_admins a ON a.id=o.added_by WHERE o.operator_id='$operator_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Entities' => $result);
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

    private function getAllGarageLocationOfOperator() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT o.*, c.name city_name, a.username added_by_name FROM operator_garage_locations o LEFT JOIN cities c ON c.id=o.city_id LEFT JOIN taxivaxi_admins a ON a.id=o.added_by WHERE o.operator_id='$operator_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Garage' => $result);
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

    private function getAllStates() {
        $token_id = $this->_request['access_token'];
        // $employee_id = $this->checkEmployee($token_id);

        try {
            $sql = mysqli_query($this->db, "select * from states");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'States' => $result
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

    private function addOperatorBillingEntities() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $gst_id = $this->_request['gst_id'];
        $state_id = $this->_request['state_id'];
        $is_active = $this->_request['is_active'];
        $billing_address = $this->_request['billing_address'];

        try {
            $query = "INSERT INTO operator_billing_entities_gst (operator_id, gst_number, state_id, is_active, added_by, billing_address) VALUES ('$operator_id','$gst_id','$state_id','$is_active', '$auth_id', '$billing_address')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Billing Entities Added Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function editOperatorBillingEntities() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $gst_id = $this->_request['gst_id'];
        $state_id = $this->_request['state_id'];
        $is_verified = $this->_request['is_active'];
        $billing_address = $this->_request['billing_address'];

        try {
            $query = "UPDATE operator_billing_entities_gst SET gst_number='$gst_id', state_id='$state_id', is_active='$is_verified', billing_address='$billing_address' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Entity Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function addOperatorGarageLocation() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $city_id = $this->_request['city_id'];
        $google_location = $this->_request['google_location'];
        $is_active = $this->_request['is_active'];
        $garage_address = $this->_request['garage_address'];
        $no_of_cabs = $this->_request['no_of_cabs'];

        try {
            $query = "INSERT INTO operator_garage_locations (operator_id, city_id, google_location, is_active, added_by, garage_address, no_of_cabs) VALUES ('$operator_id','$city_id','$google_location','$is_active', '$auth_id', '$garage_address', '$no_of_cabs')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Garage Location Added Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function editOperatorGarageLocation() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $city_id = $this->_request['city_id'];
        $google_location = $this->_request['google_location'];
        $is_active = $this->_request['is_active'];
        $garage_address = $this->_request['garage_address'];
        $no_of_cabs = $this->_request['no_of_cabs'];

        try {
            $query = "UPDATE operator_garage_locations SET city_id='$city_id', google_location='$google_location', is_active='$is_active', garage_address='$garage_address', no_of_cabs='$no_of_cabs' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Garage Location Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function getAllServiceCityOfOperator() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT o.*, c.name city_name, a.username added_by_name FROM operator_service_cities o LEFT JOIN cities c ON c.id=o.city_id LEFT JOIN taxivaxi_admins a ON a.id=o.added_by WHERE o.operator_id='$operator_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'City' => $result);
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

    private function addOperatorServiceCity() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $city_id = $this->_request['city_id'];
        $night_start_time = $this->_request['night_start_time'];
        $night_end_time = $this->_request['night_end_time'];
        $is_active = $this->_request['is_active'];

        try {
            $query = "INSERT INTO operator_service_cities (operator_id, city_id, night_start_time, night_end_time, is_active, added_by) VALUES ('$operator_id','$city_id','$night_start_time', '$night_end_time', '$is_active', '$auth_id')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator City Added Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function editOperatorServiceCity() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $city_id = $this->_request['city_id'];
        $night_start_time = $this->_request['night_start_time'];
        $night_end_time = $this->_request['night_end_time'];
        $is_active = $this->_request['is_active'];

        try {
            $query = "UPDATE operator_service_cities SET city_id='$city_id', night_start_time='$night_start_time', is_active='$is_active', night_end_time='$night_end_time' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator City Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function getAllIssuesTypeOfOperator() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT o.* FROM operator_issues_table o WHERE 1");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Type' => $result);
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

    private function getAllIssuesPenaltyClausesOfOperator() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT o.*,i.issue_title, i.issue_description FROM operator_issues_penalty_clauses o LEFT JOIN operator_issues_table i ON o.issue_id=i.id WHERE o.operator_id='$operator_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Issue' => $result);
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

    private function addOperatorIssuesPenaltyClauses() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $issue_id = $this->_request['issue_id'];
        $deduction_amount = $this->_request['deduction_amount'];
        $issue_comment = $this->_request['issue_comment'];

        try {
            $query = "INSERT INTO operator_issues_penalty_clauses (operator_id, issue_id, deduction_amount, issue_comment) VALUES ('$operator_id','$issue_id','$deduction_amount', '$issue_comment')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Issue Added Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function editOperatorIssuesPenaltyClauses() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $issue_id = $this->_request['issue_id'];
        $deduction_amount = $this->_request['deduction_amount'];
        $issue_comment = $this->_request['issue_comment'];

        try {
            $query = "UPDATE operator_issues_penalty_clauses SET issue_id='$issue_id', deduction_amount='$deduction_amount', issue_comment='$issue_comment' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Operator Issue Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function addOperatorIssueType() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['id'];
        $name = $this->_request['name'];
        $desc = $this->_request['desc'];

        try {
            if ($id) {
                $query = "UPDATE operator_issues_table SET issue_title='$name',issue_description='$desc' where id='$id'";
            } else {
                $query = "INSERT into operator_issues_table (issue_title,issue_description) VALUES ('$name','$desc')";
            }
            $sql = mysqli_query($this->db, $query);
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Action Successfully..!"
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

    private function sendTestMail() {
        try {
            $sql = mysqli_query($this->db, "SELECT a.*,o.operator_name,o.operator_email FROM escalation_matrix_of_operator a LEFT JOIN operators o ON o.id=a.operator_id WHERE a.id=6");
            $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $vendor_name = $op_details['operator_name'];
            $vendor_email = $op_details['operator_email'];

            $mail_body = updateEscalationMatrixSendEmail($op_details, $vendor_name);

            $this->sendAsyncEmail("sendEmail",$vendor_email, "$vendor_name | Escalation Matrix Added Successful | TaxiVaxi Corporate ", $mail_body,"", "bookings@cotrav.co","","","");

            //var_dump($output); 
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAllOperatorLeads() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT l.*,a.username agent_name FROM vendor_leads l LEFT JOIN taxivaxi_admins a ON a.id=l.user_id WHERE 1");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Operator' => $result);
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

    private function addEditOperatorLeads() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['id'];
        $company_name = $this->_request['company_name'];
        $location = $this->_request['location'];
        $name = $this->_request['name'];
        $email = $this->_request['email'];
        $contact = $this->_request['contact'];
        $remark = $this->_request['remark'];
        $lead_status = $this->_request['status'];
        $lead_source = $this->_request['source'];
        $user_id = $this->_request['user_id'];

        if ($lead_status == '3')
            $lead_closed = 'NOW()';


        try {
            if ($id) {
                $query = "UPDATE vendor_leads SET company_name='$company_name',location='$location',name='$name',email='$email',contact='$contact',remark='$remark',lead_status='$lead_status',lead_source='$lead_source' where id='$id'";
            } else {
                $query = "INSERT into vendor_leads (company_name,location,name,email,contact,remark,lead_status,lead_source,user_id) VALUES ('$company_name','$location','$name','$email','$contact','$remark','$lead_status','$lead_source','$user_id')";
            }
            $sql = mysqli_query($this->db, $query);

            $sql = mysqli_query($this->db, "SELECT l.*,a.username agent_name,a.email agent_email FROM vendor_leads l LEFT JOIN taxivaxi_admins a ON a.id=l.user_id WHERE l.id='$id'");
            $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            if (!empty($op_details['agent_name'])) {
                $agent_name = $op_details['agent_name'];
                $agent_email = $op_details['agent_email'];
                $lead_status = $op_details['lead_status'];

                if ($lead_status == '1')
                    $status = "Lead Created";
                else if ($lead_status == '2')
                    $status = "Assigned";
                else if ($lead_status == '3')
                    $status = "In-Process";
                else if ($lead_status == '4')
                    $status = "Closed-Win";
                else
                    $status = "Closed-Lost";

                $mail_body = updateLeadDetailsSendEmail($op_details, $agent_name);
                $this->sendAsyncEmail("sendEmail",$agent_email, "$agent_name | Lead Detail Updated Successful | " . $status, $mail_body,"", "bookings@cotrav.co","","","");

            }

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Action Successfully..!"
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

    private function updateOperatorLeadsAssignAgent() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['id'];
        $user_id = $this->_request['user_id'];


        try {

            $query = "UPDATE vendor_leads SET user_id='$user_id' where id='$id'";

            $sql = mysqli_query($this->db, $query);


            if (!empty($user_id)) {
                $sql = mysqli_query($this->db, "SELECT l.*,a.username agent_name,a.email agent_email FROM vendor_leads l LEFT JOIN taxivaxi_admins a ON a.id=l.user_id WHERE l.id='$id'");
                $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $agent_name = $op_details['agent_name'];
                $agent_email = $op_details['agent_email'];

                if ($lead_status == '1')
                    $status = "Lead Created";
                else if ($lead_status == '2')
                    $status = "Assigned";
                else if ($lead_status == '3')
                    $status = "In-Process";
                else if ($lead_status == '4')
                    $status = "Closed-Win";
                else
                    $status = "Closed-Lost";

                $mail_body = updateLeadDetailsSendEmail($op_details, $agent_name);
                $this->sendAsyncEmail("sendEmail",$agent_email, "$agent_name | Lead Detail Updated Successful | " . $status, $mail_body,"", "bookings@cotrav.co","","","");

            }

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Action Successfully..!"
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

    private function viewLeadDetails() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $id = $this->_request['lead_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT l.*,a.username agent_name FROM vendor_leads l LEFT JOIN taxivaxi_admins a ON a.id=l.user_id WHERE l.id=" . $id);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Operator' => $result);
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

    private function addEditOperatorLeadCommets() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['lead_id'];
        $comments = $this->_request['comments'];

        try {

            $query = "INSERT into vendor_lead_comments (lead_id, comments, user_id) VALUES ('$id','$comments', '$admin_id')";

            $sql = mysqli_query($this->db, $query);


            $sql = mysqli_query($this->db, "SELECT l.*,a.username agent_name,a.email agent_email FROM vendor_leads l LEFT JOIN taxivaxi_admins a ON a.id=l.user_id WHERE l.id='$id'");
            $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            if (!empty($op_details['agent_name'])) {
                $agent_name = $op_details['agent_name'];
                $agent_email = $op_details['agent_email'];
                $lead_status = $op_details['lead_status'];

                if ($lead_status == '1')
                    $status = "Lead Created";
                else if ($lead_status == '2')
                    $status = "Assigned";
                else if ($lead_status == '3')
                    $status = "In-Process";
                else if ($lead_status == '4')
                    $status = "Closed-Win";
                else
                    $status = "Closed-Lost";

                $mail_body = updateLeadDetailsSendEmail($op_details, $agent_name);
                $this->sendAsyncEmail("sendEmail",$agent_email, "$agent_name | Lead Detail Updated Successful | " . $status, $mail_body,"", "bookings@cotrav.co","","","");

            }





            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Action Successfully..!"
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

    private function addOperatorLeadDocuments() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['lead_id'];
        $document = $this->_request['document'];
        $document_name = $this->_request['document_name'];

        try {

            $query = "INSERT into vendor_lead_documents (lead_id, name, document, user_id) VALUES ('$id','$document_name','$document','$admin_id')";

            $sql = mysqli_query($this->db, $query);
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Action Successfully..!"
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

    private function getAllOperatorLeadDocuments() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $id = $this->_request['lead_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT l.*,a.username agent_name FROM vendor_lead_documents l LEFT JOIN taxivaxi_admins a ON a.id=l.user_id WHERE l.lead_id=" . $id);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Lead' => $result);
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

    private function getAllOperatorLeadComments() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $id = $this->_request['lead_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT l.*,a.username agent_name FROM vendor_lead_comments l LEFT JOIN taxivaxi_admins a ON a.id=l.user_id WHERE l.lead_id=" . $id);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Lead' => $result);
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

    private function updateLeadDocument() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];
        $document = $this->_request['document'];

        try {
            $query = "UPDATE vendor_lead_documents SET document='$document' WHERE id='$operator_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Lead Document Updated Successfully!',
                    'Matrix_id' => $operator_id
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
                    'error' => mysqli_error($this->db)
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

    private function updateOperatorLeadDetails() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['lead_id'];
        $company_name = $this->_request['company_name'];
        $location = $this->_request['location'];
        $name = $this->_request['name'];
        $email = $this->_request['email'];
        $contact = $this->_request['contact'];
        $remark = $this->_request['remark'];
        $lead_source = $this->_request['lead_source'];
        $website = $this->_request['website'];
        $referenced_from = $this->_request['referenced_from'];
        $user_id = $this->_request['user_id'];
        $lead_status = $this->_request['lead_status'];
        $further_communication = $this->_request['further_communication'];
        $is_email = $this->_request['is_email'];
        $is_sms = $this->_request['is_sms'];

        if ($lead_status == '4')
            $lead_closed = date('Y-m-d H:i:s');
        else
            $lead_closed = '';
        try {

            $query = "UPDATE vendor_leads SET company_name='$company_name',location='$location',name='$name',email='$email',contact='$contact',remark='$remark',lead_status='$lead_status',lead_source='$lead_source',website='$website',referenced_from='$referenced_from',user_id='$user_id',further_communication='$further_communication',lead_closed='$lead_closed' where id='$id'";

            $sql = mysqli_query($this->db, $query);

            if (!empty($user_id)) {
                $sql = mysqli_query($this->db, "SELECT l.*,a.username agent_name,a.email agent_email FROM vendor_leads l LEFT JOIN taxivaxi_admins a ON a.id=l.user_id WHERE l.id='$id'");
                $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $agent_name = $op_details['agent_name'];
                $agent_email = $op_details['agent_email'];

                if ($lead_status == '1')
                    $status = "Lead Created";
                else if ($lead_status == '2')
                    $status = "Assigned";
                else if ($lead_status == '3')
                    $status = "In-Process";
                else if ($lead_status == '4')
                    $status = "Closed-Win";
                else
                    $status = "Closed-Lost";

                $mail_body = updateLeadDetailsSendEmail($op_details, $agent_name);
                $this->sendAsyncEmail("sendEmail",$agent_email, "$agent_name | Lead Detail Updated Successful | " . $status, $mail_body,"", "bookings@cotrav.co","","","");

            }


            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Action Successfully..!" . $query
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

    private function updateVendorBillAdjustmentAmount() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $data_array = $this->_request['data_array'];

        //ALTER TABLE `operator_self_invoices` ADD `final_payment_amount` DOUBLE(10,2) NOT NULL DEFAULT '0.00' AFTER `level_1_by`;
        try {

            foreach ($data_array as $data) {

                $query = "UPDATE operator_self_invoices SET comment_level_1='$data[1]',adjustment_level_1='$data[2]',final_payment_amount='$data[3]', modified_by = '$admin_id' WHERE booking_id='$data[0]'";
                $sql = mysqli_query($this->db, $query);
            }


            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Action Successfully..!" . $query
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

    private function globalSearchOperatorInvoiceBookings() {
        try {
            $token_id = $this->_request['access_token'];
            $this->checkTaxivaxiAdmin($token_id);

            $booking_ids = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : array();
            $operator_name = isset($this->_request['operator_name'])
                ? trim((string)$this->_request['operator_name'])
                : '';
            $current_type = isset($this->_request['current_type']) ? (string)$this->_request['current_type'] : '';

            if (!is_array($booking_ids)) {
                $booking_ids = preg_split('/[\s,]+/', (string)$booking_ids);
            }

            $normalized_booking_ids = array();
            foreach ($booking_ids as $booking_id) {
                $booking_id = intval($booking_id);
                if ($booking_id > 0 && !isset($normalized_booking_ids[$booking_id])) {
                    $normalized_booking_ids[$booking_id] = $booking_id;
                }
            }

            if (empty($normalized_booking_ids) && $operator_name === '') {
                $response = array('success' => "0", 'error' => "Please enter booking ID(s) or an operator name.");
                $this->response($this->json($response), 200);
            }

            if ($operator_name !== '') {
                $operator_name_sql = mysqli_real_escape_string($this->db, $operator_name);
                $operator_booking_sql = mysqli_query($this->db, "SELECT id
                    FROM bookings b
                    WHERE b.operator_name LIKE '%$operator_name_sql%'
                        AND EXISTS (
                            SELECT 1 FROM operator_self_invoices osi_search
                            WHERE osi_search.booking_id=b.id
                        )
                    ORDER BY b.id DESC
                    LIMIT 501");
                if (!$operator_booking_sql) {
                    throw new Exception(mysqli_error($this->db));
                }
                while ($operator_booking = mysqli_fetch_array($operator_booking_sql, MYSQLI_ASSOC)) {
                    $operator_booking_id = intval($operator_booking['id']);
                    if ($operator_booking_id > 0) {
                        $normalized_booking_ids[$operator_booking_id] = $operator_booking_id;
                    }
                }
                if (count($normalized_booking_ids) > 500) {
                    $response = array(
                        'success' => "0",
                        'error' => "More than 500 bookings match this operator name. Please enter a more specific name."
                    );
                    $this->response($this->json($response), 200);
                }
            }

            if (empty($normalized_booking_ids)) {
                $success = array(
                    'success' => "1",
                    'error' => "",
                    'response' => array('results' => array())
                );
                $this->response($this->json($success), 200);
            }

            if ($operator_name === '' && count($normalized_booking_ids) > 100) {
                $response = array('success' => "0", 'error' => "A maximum of 100 booking IDs can be searched at once.");
                $this->response($this->json($response), 200);
            }

            $booking_ids_sql = implode(',', array_values($normalized_booking_ids));
            $query = "SELECT
                    b.id,
                    b.operator_name,
                    b.invoice_check_status,
                    b.is_voucher_created,
                    COALESCE(oi.has_status_1, 0) AS has_status_1,
                    COALESCE(oi.has_status_2, 0) AS has_status_2,
                    COALESCE(oi.has_status_3, 0) AS has_status_3,
                    COALESCE(osi.matches_type_0, 0) AS matches_type_0,
                    COALESCE(osi.matches_type_10, 0) AS matches_type_10,
                    COALESCE(osi.matches_type_1, 0) AS matches_type_1,
                    COALESCE(osi.matches_type_5, 0) AS matches_type_5,
                    COALESCE(osi.matches_type_6, 0) AS matches_type_6,
                    COALESCE(osi.matches_approved_non_extra, 0) AS matches_approved_non_extra,
                    COALESCE(osi.matches_unapproved_non_extra, 0) AS matches_unapproved_non_extra,
                    COALESCE(osi.matches_any_non_extra, 0) AS matches_any_non_extra,
                    COALESCE(uoi.has_change_0, 0) AS has_change_0,
                    COALESCE(uoi.has_change_1, 0) AS has_change_1,
                    COALESCE(aoi.has_approval, 0) AS has_approval
                FROM bookings b
                LEFT JOIN (
                    SELECT booking_id,
                        MAX(CASE WHEN op_level_status=1 THEN 1 ELSE 0 END) AS has_status_1,
                        MAX(CASE WHEN op_level_status=2 THEN 1 ELSE 0 END) AS has_status_2,
                        MAX(CASE WHEN op_level_status=3 THEN 1 ELSE 0 END) AS has_status_3
                    FROM operator_invoices
                    WHERE booking_id IN ($booking_ids_sql)
                    GROUP BY booking_id
                ) oi ON oi.booking_id=b.id
                LEFT JOIN (
                    SELECT booking_id,
                        MAX(CASE WHEN pickup_date >= '2025-02-01' AND is_extra_id=0 AND is_bill_id_available=0 AND is_approved_by_cotrav_admin=1 THEN 1 ELSE 0 END) AS matches_type_0,
                        MAX(CASE WHEN pickup_date >= '2025-02-01' AND is_extra_id=0 AND is_bill_id_available=0 AND is_approved_by_cotrav_admin=0 THEN 1 ELSE 0 END) AS matches_type_10,
                        MAX(CASE WHEN pickup_date >= '2025-02-01' AND is_extra_id=0 AND is_bill_id_available=1 AND is_approved_by_cotrav_admin=1 AND DATE(created) < '2026-04-21' THEN 1 ELSE 0 END) AS matches_type_1,
                        MAX(CASE WHEN pickup_date >= '2025-02-01' AND is_extra_id=0 AND is_bill_id_available=1 AND is_approved_by_cotrav_admin=1 AND DATE(created) >= '2026-04-21' THEN 1 ELSE 0 END) AS matches_type_5,
                        MAX(CASE WHEN pickup_date >= '2025-02-01' AND is_extra_id=1 THEN 1 ELSE 0 END) AS matches_type_6,
                        MAX(CASE WHEN pickup_date >= '2025-02-01' AND is_extra_id=0 AND is_approved_by_cotrav_admin=1 THEN 1 ELSE 0 END) AS matches_approved_non_extra,
                        MAX(CASE WHEN pickup_date >= '2025-02-01' AND is_extra_id=0 AND is_approved_by_cotrav_admin=0 THEN 1 ELSE 0 END) AS matches_unapproved_non_extra,
                        MAX(CASE WHEN pickup_date >= '2025-02-01' AND is_extra_id=0 THEN 1 ELSE 0 END) AS matches_any_non_extra
                    FROM operator_self_invoices
                    WHERE booking_id IN ($booking_ids_sql)
                    GROUP BY booking_id
                ) osi ON osi.booking_id=b.id
                LEFT JOIN (
                    SELECT booking_id,
                        MAX(CASE WHEN is_op_invoice_change=0 THEN 1 ELSE 0 END) AS has_change_0,
                        MAX(CASE WHEN is_op_invoice_change=1 THEN 1 ELSE 0 END) AS has_change_1
                    FROM unapproved_operator_invoices
                    WHERE booking_id IN ($booking_ids_sql)
                    GROUP BY booking_id
                ) uoi ON uoi.booking_id=b.id
                LEFT JOIN (
                    SELECT booking_id, 1 AS has_approval
                    FROM approve_operator_invoice_details
                    WHERE booking_id IN ($booking_ids_sql)
                    GROUP BY booking_id
                ) aoi ON aoi.booking_id=b.id
                WHERE b.id IN ($booking_ids_sql)";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $booking_rows = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $booking_rows[(string)$row['id']] = $row;
            }

            $operator_section_urls = array(
                '0' => '/taxivaxi/operator-self-invoices/0',
                '1' => '/taxivaxi/operator-self-invoices/1',
                '2' => '/taxivaxi/operator-self-invoices/2',
                '3' => '/taxivaxi/operator-self-invoices/3',
                '5' => '/taxivaxi/operator-self-invoices/5',
                '6' => '/taxivaxi/operator-self-invoices/6',
                '10' => '/taxivaxi/operator-self-invoices/10'
            );
            $operator_priority = array($current_type, '0', '1', '5', '2', '3', '6', '10');
            $operator_priority = array_values(array_unique(array_filter($operator_priority, function($type) use ($operator_section_urls) {
                return isset($operator_section_urls[$type]);
            })));

            $results = array();
            foreach ($normalized_booking_ids as $booking_id) {
                $booking_id_key = (string)$booking_id;
                $found_section = null;

                if (isset($booking_rows[$booking_id_key])) {
                    $row = $booking_rows[$booking_id_key];
                    $operator_candidates = array();
                    $is_base_operator_record = intval($row['is_voucher_created']) === 0;
                    $is_excluded_booking = in_array($booking_id, array(126686, 128802, 129623), true);
                    $invoice_checked = intval($row['invoice_check_status']) === 1;

                    if ($is_base_operator_record && intval($row['matches_type_6']) === 1) {
                        $operator_candidates['6'] = true;
                    }
                    if ($is_base_operator_record && !$is_excluded_booking && intval($row['matches_type_0']) === 1) {
                        $operator_candidates['0'] = true;
                    }
                    if ($is_base_operator_record && !$is_excluded_booking && intval($row['matches_type_10']) === 1) {
                        $operator_candidates['10'] = true;
                    }
                    if ($is_base_operator_record && !$invoice_checked && intval($row['has_status_1']) === 1 && intval($row['matches_type_1']) === 1) {
                        $operator_candidates['1'] = true;
                    }
                    if ($is_base_operator_record && !$invoice_checked && intval($row['has_status_1']) === 1 && intval($row['matches_type_5']) === 1) {
                        $operator_candidates['5'] = true;
                    }
                    if ($is_base_operator_record && !$is_excluded_booking && intval($row['matches_any_non_extra']) === 1 && intval($row['has_approval']) === 1 && intval($row['has_status_2']) === 1) {
                        $operator_candidates['2'] = true;
                    }
                    if ($is_base_operator_record && !$is_excluded_booking && intval($row['matches_any_non_extra']) === 1 && intval($row['has_approval']) === 1 && intval($row['has_status_3']) === 1) {
                        $operator_candidates['3'] = true;
                    }

                    foreach ($operator_priority as $section_type) {
                        if (isset($operator_candidates[$section_type])) {
                            $found_section = array(
                                'section_type' => $section_type,
                                'section_url' => $operator_section_urls[$section_type]
                            );
                            break;
                        }
                    }

                    if ($found_section === null && $is_base_operator_record && $invoice_checked && intval($row['has_status_1']) === 1) {
                        $vendor_section_type = null;
                        if (intval($row['matches_approved_non_extra']) === 1) {
                            $vendor_section_type = '1';
                        } elseif (intval($row['matches_unapproved_non_extra']) === 1 && intval($row['has_change_1']) === 1) {
                            $vendor_section_type = '0';
                        } elseif (intval($row['matches_unapproved_non_extra']) === 1 && intval($row['has_change_0']) === 1) {
                            $vendor_section_type = '2';
                        }

                        if ($vendor_section_type !== null) {
                            $found_section = array(
                                'section_type' => $vendor_section_type,
                                'section_url' => '/taxivaxi/getVendorBillDetails/' . $vendor_section_type
                            );
                        }
                    }
                }

                $results[] = array(
                    'booking_id' => $booking_id_key,
                    'operator_name' => isset($booking_rows[$booking_id_key]['operator_name'])
                        ? $booking_rows[$booking_id_key]['operator_name']
                        : '',
                    'found_section' => $found_section
                );
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array('results' => $results)
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllOperatorSelfInvoices() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        else {
            $operator_id = $this->getOperator($token_id);
            $operator_id = $operator['id'];
        }

        try {
          
            if($type == 2 || $type == 3){
                $query = "SELECT b.*,osi.is_created_by_vendor,osi.bill_copy,
                c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,i.base_rate,i.adjustment,ti.extras `client_extras`,ti.base_rate `client_base_rate`,ti.extra_kms_charge `client_extra_kms_charge`,ti.extra_hours_charge `client_extra_hours_charge`,
                ti.driver `client_driver`,ti.igst `client_igst`,ti.cgst `client_cgst`,ti.sgst `client_sgst`,oi.total_ex_tax `sys_total_ex_tax`,
                i.extra_hour_charge,i.extra_kms_charge,i.driver,i.tax,i.advance_payment,i.final_bill_amount,i.tds,i.fuel_charges,i.extras,i.total_ex_tax `approve_op_total_ex_tax`,
                u.user_cid, u.user_name,a.corporate_code, a.corporate_name,ti.total_ex_tax,ti.taxivaxi_charge,i.final_bill_amount `approve_op_final_bill_amount`,i.tax `approve_tax`,osi.pickup_date `op_pickup_date`,
                oi.base_rate `sys_base_rate`,oi.extra_kms_charge `sys_extra_kms_charge`,oi.extra_hours_charge `sys_extra_hours_charge`,oi.driver `sys_driver`,oi.tax `sys_tax`,oi.extras `sys_extras`,oi.sub_total `sys_sub_total`,oi.fuel_allowance `sys_fuel_allowance`,oi.sub_total,
                oi.adjustment_level_2 `sys_adjustment_level_2`,COALESCE(odp.advance_payment_amount, 0) `advance_payment_amount`,i.gross_advance_amount,oi.is_cancelled,
                osi.created AS duty_slip_created,osi.operator_bill_date,osi.recorded_base_package,
                osi.recorded_extra_kms_charge,osi.recorded_extra_hours_charge,osi.recorded_driver_allowance,
                osi.recorded_fuel_charge,osi.tds AS op_self_tds,osi.adjustment_level_2 AS op_self_adjustment_amount,
                (COALESCE(osi.igst,0) + COALESCE(osi.cgst,0) + COALESCE(osi.sgst,0)) AS op_self_basic_service_tax,
                osi.bill_amount AS op_self_bill_amount,osi.amount_payable_level_2,osi.bill_number AS bill_id,
                COALESCE(v.voucher_status, 'No Status') AS voucher_status
                from bookings `b`
                inner join (SELECT booking_id, MAX(id) `id` FROM approve_operator_invoice_details GROUP BY booking_id) `i_latest` on b.id = i_latest.booking_id
                inner join approve_operator_invoice_details `i` on i.id = i_latest.id
                inner join user_bookings `ub` on ub.booking_id = b.id
                inner join users `u` on ub.user_id = u.id
                inner join admins `a` on b.admin_id=a.id
                inner join cities `c` on b.city_id = c.id
                inner join taxi_types `tt` on b.taxi_type_id = tt.id
                left join taxi_models `tm` on b.taxi_model_id = tm.id
                inner join (SELECT booking_id, MAX(id) `id` FROM invoice GROUP BY booking_id) `ti_latest` on b.id = ti_latest.booking_id
                inner join invoice `ti` on ti.id = ti_latest.id
                inner join operator_invoices `oi` on b.id = oi.booking_id
                left join (
                    SELECT booking_id,
                        SUM(CASE WHEN is_deleted = 0 THEN payment_amount ELSE 0 END) `advance_payment_amount`
                    FROM operator_advance_payments
                    GROUP BY booking_id
                ) `odp` ON b.id=odp.booking_id
                inner join (
                    SELECT booking_id, MAX(id) `id`
                    FROM operator_self_invoices
                    WHERE is_extra_id = 0
                    GROUP BY booking_id
                ) `osi_latest` on b.id = osi_latest.booking_id
                inner join operator_self_invoices `osi` on osi.id = osi_latest.id
                left join vendor_payment_voucher `v` on v.id = b.voucher_id
                where oi.op_level_status = '$type' AND b.is_voucher_created = 0 AND osi.pickup_date >= '2025-02-01' AND b.id NOT IN ('126686','128802','129623')";
                            
                if ($operator_id)
                    $query .= " and b.operator_id = '$operator_id'";
                    $query .= " order by DATEDIFF(NOW(), osi.created) DESC";
                    
                    $sql = mysqli_query($this->db, $query);
                    if ($sql === false) {
                        error_log('Operator invoice query failed: ' . mysqli_error($this->db));
                        throw new Exception('Unable to load operator invoices.');
                    }
                    if (mysqli_num_rows($sql) > 0) {
                        $result = array();
                        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                            $rlt['op_total_ex_tax']=$rlt['recorded_base_package']+$rlt['recorded_driver_allowance']+$rlt['recorded_extra_kms_charge']+$rlt['recorded_extra_hours_charge']+$rlt['recorded_fuel_charge'];
                            $rlt['duty_slip_uploaded_days'] = !empty($rlt['duty_slip_created'])
                                ? (int)floor((time() - strtotime($rlt['duty_slip_created'])) / 86400)
                                : 0;
                            array_push($result, $rlt);
                            
                        }
                        $result = array('access_token' => $token_id, 'Bookings' => $result);
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    } else {
                        $result = array('access_token' => $token_id, 'Bookings' => array());
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    }
            }else{
                $query = "SELECT b.*,osi.bill_copy,osi.is_created_by_vendor,i.id `op_invoice_id`, osi.bill_number `bill_id`,osi.operator_bill_date,
                c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,osi.pickup_date `op_pickup_date`,
                ti.base_rate `client_base_rate`,ti.extra_kms_charge `client_extra_kms_charge`,ti.extra_hours_charge `client_extra_hours_charge`,
                ti.driver `client_driver`,ti.extras `client_extras`,ti.igst `client_igst`,ti.cgst `client_cgst`,ti.sgst `client_sgst`,ti.total_ex_tax `client_total_ex_tax`,
                i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.base_rate,i.extra_kms,i.extra_kms_charge,i.extra_hours,i.extra_hours_charge,i.tds,i.driver,i.parking,i.tax,i.extras,i.tax_rate,i.sub_total,i.fuel_allowance,i.total_ex_tax,
                i.comment_level_1,i.adjustment_level_1,i.amount_payable_level_1,i.comment_level_2,i.adjustment_level_2,i.amount_payable_level_2,i.advance_paid,u.user_cid, u.user_name,a.corporate_code, a.corporate_name,COALESCE(odp.advance_payment_amount, 0) `advance_payment_amount`,COALESCE(odp.gross_advance_amount, 0) `gross_advance_amount`,i.is_cancelled,
                osi.created AS duty_slip_created,osi.recorded_base_package,osi.recorded_extra_kms_charge,
                osi.recorded_extra_hours_charge,osi.recorded_driver_allowance,osi.recorded_fuel_charge,
                osi.tds AS op_self_tds,osi.adjustment_level_2 AS op_self_adjustment_amount,
                (COALESCE(osi.igst,0) + COALESCE(osi.cgst,0) + COALESCE(osi.sgst,0)) AS op_self_basic_service_tax,
                osi.advance_paid AS op_self_advance_paid,osi.bill_amount AS op_self_bill_amount,
                osi.pickup_date AS self_pickup_date,osi.pickup_time AS self_pickup_time,
                osi.drop_date AS self_drop_date,osi.drop_time AS self_drop_time,
                osi.start_km AS self_start_km,osi.end_km AS self_end_km,
                COALESCE(v.voucher_status, 'No Status') AS voucher_status,ta.username AS modified_by_name
                from bookings `b`
                inner join user_bookings `ub` on ub.booking_id = b.id
                inner join operator_invoices `i` on b.id = i.booking_id
                inner join (
                    SELECT booking_id, is_extra_id, MAX(id) `id`
                    FROM operator_self_invoices
                    GROUP BY booking_id, is_extra_id
                ) `osi_latest` on b.id = osi_latest.booking_id
                inner join operator_self_invoices `osi` on osi.id = osi_latest.id
                left join vendor_payment_voucher `v` on v.id = b.voucher_id
                left join taxivaxi_admins `ta` on osi.modified_by = ta.id
                inner join users `u` on ub.user_id = u.id
                inner join admins `a` on b.admin_id=a.id
                inner join cities `c` on b.city_id = c.id
                inner join taxi_types `tt` on b.taxi_type_id = tt.id
                left join taxi_models `tm` on b.taxi_model_id = tm.id
                left join (
                    SELECT booking_id,
                        SUM(CASE WHEN is_deleted = 0 THEN payment_amount ELSE 0 END) `advance_payment_amount`,
                        SUM(CASE WHEN is_deleted = 0 THEN gross_advance_amount ELSE 0 END) `gross_advance_amount`
                    FROM operator_advance_payments
                    GROUP BY booking_id
                ) `odp` ON b.id=odp.booking_id
                inner join (SELECT booking_id, MAX(id) `id` FROM invoice GROUP BY booking_id) `ti_latest` on b.id = ti_latest.booking_id
                inner join invoice `ti` on ti.id = ti_latest.id
                where b.is_voucher_created = 0 AND osi.pickup_date >= '2025-02-01' ";
                if($type == '1'){
                    $query .= "AND i.op_level_status = '$type' AND osi.is_bill_id_available=1 AND b.invoice_check_status =0 AND osi.is_approved_by_cotrav_admin='1' AND DATE(osi.created)<'2026-04-21' AND osi.is_extra_id=0";
                }elseif($type == '0'){
                    $query .= "AND osi.is_bill_id_available='0' AND b.id NOT IN ('126686','128802','129623') AND osi.is_approved_by_cotrav_admin='1' AND osi.is_extra_id=0";
                }elseif($type == '10'){
                    $query .= "AND osi.is_bill_id_available='0' AND b.id NOT IN ('126686','128802','129623') AND osi.is_approved_by_cotrav_admin='0' AND osi.is_extra_id=0";
                }elseif($type == '5'){
                    $query .= "AND i.op_level_status = '1' AND osi.is_bill_id_available=1 AND b.invoice_check_status =0 AND osi.is_approved_by_cotrav_admin='1' AND DATE(osi.created)>='2026-04-21' AND osi.is_extra_id=0";
                }elseif($type == '6'){
                    $query .= "AND osi.is_extra_id=1";
                }else{
                    $query .= "AND i.op_level_status = '$type' AND osi.is_bill_id_available=1 AND b.invoice_check_status =1 AND osi.is_approved_by_cotrav_admin='1' AND osi.is_extra_id=0";
                }
                
            if ($operator_id)
                $query .= " AND ti.status !=8 and b.operator_id = '$operator_id'";
                $query .= " AND ti.status !=8 order by DATEDIFF(NOW(), osi.created) DESC";

            $sql = mysqli_query($this->db, $query);
            if ($sql === false) {
                error_log('Operator invoice query failed: ' . mysqli_error($this->db));
                throw new Exception('Unable to load operator invoices.');
            }
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id=$rlt['id'];
                    $rlt['pickup_date']=$rlt['self_pickup_date'];
                    $rlt['pickup_time']=$rlt['self_pickup_time'];
                    $rlt['drop_date']=$rlt['self_drop_date'];
                    $rlt['drop_time']=$rlt['self_drop_time'];
                    $rlt['start_km']=$rlt['self_start_km'];
                    $rlt['end_km']=$rlt['self_end_km'];
                    unset($rlt['self_pickup_date'], $rlt['self_pickup_time'], $rlt['self_drop_date'], $rlt['self_drop_time'], $rlt['self_start_km'], $rlt['self_end_km']);
                    
              
                    $rlt['total_days']=$this->calculateTotalDays($rlt['pickup_date'],$rlt['drop_date']);
                 
                    $rlt['total_kms']=$rlt['end_km']-$rlt['start_km'];
                
                    $rlt['total_hours']=$this->calculateTotalHours($rlt['pickup_date'],$rlt['drop_date'],$rlt['pickup_time'],$rlt['drop_time']);
                    
                    $rlt['op_total_ex_tax']=$rlt['recorded_base_package']+$rlt['recorded_driver_allowance']+$rlt['recorded_extra_kms_charge']+$rlt['recorded_extra_hours_charge']+$rlt['recorded_fuel_charge'];
                    $rlt['duty_slip_uploaded_days'] = !empty($rlt['duty_slip_created'])
                        ? (int)floor((time() - strtotime($rlt['duty_slip_created'])) / 86400)
                        : 0;

                    if($type == '10'){
                        $query2=mysqli_query($this->db,"SELECT * from unapproved_operator_invoices WHERE booking_id='$booking_id'");
                        if (mysqli_num_rows($query2) > 0) {
                            $rlt2=mysqli_fetch_array($query2,MYSQLI_ASSOC);
                            $rlt['unapprove_invoice']=$rlt2;
                        }
                    }
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $result = array('access_token' => $token_id, 'Bookings' => array());
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            }
        }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    public function calculateTotalDays($pickup_date,$drop_date){
        $pickupDate = new DateTime($pickup_date);
        $dropDate = new DateTime($drop_date);
        
        $interval = $pickupDate->diff($dropDate);
        
      $daysDifference =$interval->days+1;
        return $daysDifference;
    }
    
    public function calculateTotalHours($pickup_date,$drop_date,$pickup_time,$drop_time){
        if (empty($pickup_date) || empty($drop_date) || empty($pickup_time) || empty($drop_time)) {
            return 0;
        }
    
       $pickupDateTime = new DateTime($pickup_date . ' ' . $pickup_time);
        $dropDateTime = new DateTime($drop_date . ' ' . $drop_time);
        
        $interval = $pickupDateTime->diff($dropDateTime);
        
        $totalHours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
        return number_format($totalHours, 2, '.', '');
    }

    private function operatorReconciliationNightCharge($pickup_time, $drop_time, $night_start_time, $night_end_time, $night_rate) {
        if (empty($pickup_time) || empty($drop_time) || empty($night_start_time) || empty($night_end_time)) {
            return 0;
        }

        $to_minutes = function($time) {
            $parts = explode(':', substr((string)$time, 0, 5));
            if (count($parts) !== 2) {
                return null;
            }
            $hours = intval($parts[0]);
            $minutes = intval($parts[1]);
            if ($hours < 0 || $hours > 23 || $minutes < 0 || $minutes > 59) {
                return null;
            }
            return ($hours * 60) + $minutes;
        };

        $pickup = $to_minutes($pickup_time);
        $drop = $to_minutes($drop_time);
        $night_start = $to_minutes($night_start_time);
        $night_end = $to_minutes($night_end_time);
        if ($pickup === null || $drop === null || $night_start === null || $night_end === null) {
            return 0;
        }

        $is_night_time = function($value) use ($night_start, $night_end) {
            if ($night_start <= $night_end) {
                return $value >= $night_start && $value <= $night_end;
            }
            return $value >= $night_start || $value <= $night_end;
        };

        return ($is_night_time($pickup) || $is_night_time($drop)) ? floatval($night_rate) : 0;
    }

    private function requireOperatorCalculationReconciliationAccess($admin_id) {
        $admin_id = intval($admin_id);
        $access_sql = mysqli_query($this->db, "SELECT has_development_team_acces
            FROM taxivaxi_admins WHERE id='$admin_id' LIMIT 1");
        if (!$access_sql || mysqli_num_rows($access_sql) === 0) {
            throw new Exception('Unable to verify development-team access.');
        }
        $access_row = mysqli_fetch_array($access_sql, MYSQLI_ASSOC);
        if (intval($access_row['has_development_team_acces']) !== 1) {
            throw new Exception('You are not authorized to reconcile operator calculations.');
        }
    }

    private function getOperatorCalculationReconciliationType() {
        $invoice_type = isset($this->_request['invoice_type'])
            ? (string)$this->_request['invoice_type']
            : '0';
        if (!in_array($invoice_type, array(
            '0','1','2','3','5','6','10',
            'validation_0','validation_1','validation_2'
        ), true)) {
            throw new Exception('The operator invoice tab is invalid.');
        }
        return $invoice_type;
    }

    private function getOperatorCalculationReconciliationEligibility($invoice_type, $booking_alias, $invoice_alias, $self_invoice_alias) {
        $is_validation_type = strpos($invoice_type, 'validation_') === 0;
        $conditions = array("$self_invoice_alias.pickup_date>='2025-02-01'");
        if (!$is_validation_type) {
            $conditions[] = "$booking_alias.is_voucher_created=0";
        }

        if ($invoice_type === '0') {
            $conditions[] = "$self_invoice_alias.is_bill_id_available=0";
            $conditions[] = "$self_invoice_alias.is_approved_by_cotrav_admin=1";
            $conditions[] = "$self_invoice_alias.is_extra_id=0";
            $conditions[] = "$booking_alias.id NOT IN ('126686','128802','129623')";
        } elseif ($invoice_type === '1') {
            $conditions[] = "$invoice_alias.op_level_status=1";
            $conditions[] = "$self_invoice_alias.is_bill_id_available=1";
            $conditions[] = "$booking_alias.invoice_check_status=0";
            $conditions[] = "$self_invoice_alias.is_approved_by_cotrav_admin=1";
            $conditions[] = "DATE($self_invoice_alias.created)<'2026-04-21'";
            $conditions[] = "$self_invoice_alias.is_extra_id=0";
        } elseif ($invoice_type === '5') {
            $conditions[] = "$invoice_alias.op_level_status=1";
            $conditions[] = "$self_invoice_alias.is_bill_id_available=1";
            $conditions[] = "$booking_alias.invoice_check_status=0";
            $conditions[] = "$self_invoice_alias.is_approved_by_cotrav_admin=1";
            $conditions[] = "DATE($self_invoice_alias.created)>='2026-04-21'";
            $conditions[] = "$self_invoice_alias.is_extra_id=0";
        } elseif ($invoice_type === '2' || $invoice_type === '3') {
            $conditions[] = "$invoice_alias.op_level_status=" . intval($invoice_type);
            $conditions[] = "$self_invoice_alias.is_extra_id=0";
            $conditions[] = "EXISTS (
                SELECT 1 FROM approve_operator_invoice_details reconciliation_approval
                WHERE reconciliation_approval.booking_id=$booking_alias.id
            )";
        } elseif ($invoice_type === '6') {
            $conditions[] = "$self_invoice_alias.is_extra_id=1";
        } elseif ($invoice_type === '10') {
            $conditions[] = "$self_invoice_alias.is_bill_id_available=0";
            $conditions[] = "$self_invoice_alias.is_approved_by_cotrav_admin=0";
            $conditions[] = "$self_invoice_alias.is_extra_id=0";
            $conditions[] = "$booking_alias.id NOT IN ('126686','128802','129623')";
        } elseif ($is_validation_type) {
            $conditions[] = "$booking_alias.invoice_check_status=1";
            $conditions[] = "$invoice_alias.op_level_status=1";
            $conditions[] = "$self_invoice_alias.is_extra_id=0";

            if ($invoice_type === 'validation_0') {
                $conditions[] = "$self_invoice_alias.is_approved_by_cotrav_admin=0";
                $conditions[] = "EXISTS (
                    SELECT 1 FROM unapproved_operator_invoices reconciliation_unapproved
                    WHERE reconciliation_unapproved.booking_id=$booking_alias.id
                        AND reconciliation_unapproved.is_op_invoice_change=1
                )";
            } elseif ($invoice_type === 'validation_2') {
                $conditions[] = "$self_invoice_alias.is_approved_by_cotrav_admin=0";
                $conditions[] = "NOT EXISTS (
                    SELECT 1 FROM unapproved_operator_invoices reconciliation_unapproved
                    WHERE reconciliation_unapproved.booking_id=$booking_alias.id
                        AND reconciliation_unapproved.is_op_invoice_change=1
                )";
            } else {
                $conditions[] = "$self_invoice_alias.is_approved_by_cotrav_admin=1";
            }
        }

        return implode(' AND ', $conditions);
    }

    private function ensureOperatorCalculationValidationTable() {
        $query = "CREATE TABLE IF NOT EXISTS operator_invoice_calculation_validations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_id INT NOT NULL,
            operator_invoice_id INT NOT NULL,
            calculation_hash CHAR(64) NOT NULL,
            validated_by INT NOT NULL,
            validated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY unique_invoice_calculation (operator_invoice_id,calculation_hash),
            KEY booking_id (booking_id),
            KEY validated_by (validated_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
        if (!mysqli_query($this->db, $query)) {
            throw new Exception('Unable to initialize operator calculation validation storage: ' . mysqli_error($this->db));
        }
    }

    private function getOperatorCalculationSnapshotHash($row) {
        $fields = array(
            'booking_id','tour_type','booking_operator_rate_id',
            'operator_invoice_rate_id','operator_invoice_package_name','resolved_operator_rate_id',
            'operator_self_invoice_id','operator_self_invoice_extra_id','status_auth_taxivaxi',
            'pickup_date','pickup_time','drop_date','drop_time',
            'start_km','end_km','days_done','hours_done','kms_done','allowed_hrs','allowed_kms',
            'extra_hours','extra_kms','stored_hour_rate','stored_km_rate','stored_base_rate',
            'stored_extra_hours_charge','stored_extra_kms_charge','stored_fuel_allowance','stored_driver',
            'stored_total_ex_tax','stored_extras','rate_tour_type','rate_kms','rate_hours','rate_km_rate',
            'rate_hour_rate','rate_base_rate','rate_night_rate','rate_fuel_rate','night_start_time','night_end_time'
        );
        $snapshot = array();
        foreach ($fields as $field) {
            $snapshot[$field] = isset($row[$field]) ? (string)$row[$field] : '';
        }
        return hash('sha256', json_encode($snapshot));
    }

    private function calculateOperatorOutstationDays($pickup_date, $drop_date, $drop_time) {
        $days = $this->calculateTotalDays($pickup_date, $drop_date);
        $pickup_timestamp = strtotime($pickup_date . ' 00:00:00');
        $drop_date_timestamp = strtotime($drop_date . ' 00:00:00');
        $drop_time_parts = explode(':', (string)$drop_time);

        if ($pickup_timestamp !== false
            && $drop_date_timestamp !== false
            && $drop_date_timestamp > $pickup_timestamp
            && count($drop_time_parts) >= 2) {
            $drop_seconds = (intval($drop_time_parts[0]) * 3600)
                + (intval($drop_time_parts[1]) * 60)
                + (isset($drop_time_parts[2]) ? intval($drop_time_parts[2]) : 0);
            if ($drop_seconds <= 7200) {
                $days--;
            }
        }

        return max(1, $days);
    }

    private function calculateExpectedOperatorSystemInvoice($booking, $self_invoice, $rate, $operator) {
        $pickup_date = trim((string)$self_invoice['pickup_date']);
        $pickup_time = trim((string)$self_invoice['pickup_time']);
        $drop_date = trim((string)$self_invoice['drop_date']);
        $drop_time = trim((string)$self_invoice['drop_time']);

        $pickup_date_object = DateTime::createFromFormat('!Y-m-d', $pickup_date);
        $pickup_date_errors = DateTime::getLastErrors();
        $drop_date_object = DateTime::createFromFormat('!Y-m-d', $drop_date);
        $drop_date_errors = DateTime::getLastErrors();
        $pickup_date_valid = $pickup_date_object !== false
            && ($pickup_date_errors === false || ($pickup_date_errors['warning_count'] === 0 && $pickup_date_errors['error_count'] === 0))
            && $pickup_date_object->format('Y-m-d') === $pickup_date;
        $drop_date_valid = $drop_date_object !== false
            && ($drop_date_errors === false || ($drop_date_errors['warning_count'] === 0 && $drop_date_errors['error_count'] === 0))
            && $drop_date_object->format('Y-m-d') === $drop_date;
        $pickup_time_valid = preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/', $pickup_time);
        $drop_time_valid = preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/', $drop_time);
        $pickup_timestamp = strtotime($pickup_date . ' ' . $pickup_time);
        $drop_timestamp = strtotime($drop_date . ' ' . $drop_time);
        if (empty($pickup_date) || $pickup_date === '0000-00-00' || empty($pickup_time)
            || empty($drop_date) || $drop_date === '0000-00-00' || empty($drop_time)
            || !$pickup_date_valid || !$drop_date_valid || !$pickup_time_valid || !$drop_time_valid
            || $pickup_timestamp === false || $drop_timestamp === false) {
            throw new Exception('Pickup or drop date/time is missing or invalid.');
        }
        if ($drop_timestamp < $pickup_timestamp) {
            throw new Exception('Drop date/time is earlier than pickup date/time.');
        }
        if (!is_numeric($self_invoice['start_km']) || !is_numeric($self_invoice['end_km'])) {
            throw new Exception('Start KM or End KM is missing/non-numeric.');
        }

        $start_km = floatval($self_invoice['start_km']);
        $end_km = floatval($self_invoice['end_km']);
        if ($end_km < $start_km) {
            throw new Exception('End KM is lower than Start KM.');
        }
        if (empty($rate) || !isset($rate['base_rate'])) {
            throw new Exception('The assigned operator rate is missing.');
        }

        $same_datetime = $drop_timestamp === $pickup_timestamp;
        $hours_done = ($drop_timestamp - $pickup_timestamp) / 3600;
        $total_kms = $same_datetime ? 0 : ($end_km - $start_km);
        $tour_type = intval($booking['tour_type']);
        $rate_kms = floatval($rate['kms']);
        $rate_hours = floatval($rate['hours']);
        $rate_per_km = floatval($rate['km_rate']);
        $rate_per_hour = floatval($rate['hour_rate']);
        $rate_base = floatval($rate['base_rate']);
        $fuel_rate = floatval($rate['fuel_rate']);
        $night_rate = floatval($rate['night_rate']);

        if ($tour_type === 1) {
            $days_done = 0;
            $days_or_hours_done = $hours_done;
            $allowed_kms = $rate_kms;
            $allowed_hours = $rate_hours;
            $base_rate = $rate_base;
            $extra_hours = max(0, $hours_done - $allowed_hours);
            $driver = $this->operatorReconciliationNightCharge(
                $pickup_time,
                $drop_time,
                isset($operator['night_start_time']) ? $operator['night_start_time'] : '',
                isset($operator['night_end_time']) ? $operator['night_end_time'] : '',
                $night_rate
            );
        } elseif ($tour_type === 2) {
            $hours_done = 0;
            $rate_per_hour = 0;
            $days_done = $this->calculateOperatorOutstationDays($pickup_date, $drop_date, $drop_time);
            $days_or_hours_done = $days_done;
            $allowed_kms = $rate_kms * $days_done;
            $allowed_hours = 0;
            $base_rate = $rate_base * $days_done;
            $extra_hours = 0;
            $driver = $night_rate * $days_done;
        } else {
            throw new Exception('Unsupported tour type for operator-rate reconciliation.');
        }

        $extra_kms = max(0, $total_kms - $allowed_kms);
        $extra_hours_charge = $extra_hours * $rate_per_hour;
        $extra_kms_charge = $extra_kms * $rate_per_km;
        $fuel_allowance = $extra_kms * $fuel_rate;
        $total_ex_tax = $base_rate + $extra_hours_charge + $extra_kms_charge + $fuel_allowance + $driver;

        return array(
            'pickup_date' => $pickup_date,
            'pickup_time' => $pickup_time,
            'drop_date' => $drop_date,
            'drop_time' => $drop_time,
            'days_or_hours_done' => $days_or_hours_done,
            'days_done' => $days_done,
            'hours_done' => $hours_done,
            'allowed_hrs' => $allowed_hours,
            'extra_hours' => $extra_hours,
            'hour_rate' => $rate_per_hour,
            'extra_hours_charge' => $extra_hours_charge,
            'start_km' => $start_km,
            'end_km' => $end_km,
            'kms_done' => $total_kms,
            'allowed_kms' => $allowed_kms,
            'extra_kms' => $extra_kms,
            'km_rate' => $rate_per_km,
            'extra_kms_charge' => $extra_kms_charge,
            'driver' => $driver,
            'base_rate' => $base_rate,
            'total_ex_tax' => $total_ex_tax,
            'fuel_allowance' => $fuel_allowance
        );
    }

    private function reconcileOperatorSystemCalculations() {
        try {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $admin_id = intval($this->checkTaxivaxiAdmin($token_id));
            $this->requireOperatorCalculationReconciliationAccess($admin_id);
            $this->ensureOperatorCalculationValidationTable();
            $invoice_type = $this->getOperatorCalculationReconciliationType();
            $self_invoice_extra_id = $invoice_type === '6' ? 1 : 0;
            $eligibility_conditions = $this->getOperatorCalculationReconciliationEligibility(
                $invoice_type,
                'b',
                'oi',
                'osi'
            );
            $search_booking = isset($this->_request['search_booking'])
                ? trim((string)$this->_request['search_booking'])
                : '';
            if (strlen($search_booking) > 100) {
                throw new Exception('The booking search value is too long.');
            }
            $search_condition = '';
            if ($search_booking !== '') {
                $search_booking_sql = mysqli_real_escape_string($this->db, $search_booking);
                $search_condition = " AND (CAST(b.id AS CHAR)='$search_booking_sql'
                    OR b.reference_no='$search_booking_sql')";
            }

            $query = "SELECT SQL_NO_CACHE
                    b.id AS booking_id,
                    b.reference_no,
                    b.tour_type,
                    b.operator_package,
                    b.operator_rate_id AS booking_operator_rate_id,
                    b.status_auth_taxivaxi,
                    oi.id AS op_id,
                    oi.rate_id AS operator_invoice_rate_id,
                    oi.package_name AS operator_invoice_package_name,
                    osi.id AS operator_self_invoice_id,
                    osi.is_extra_id AS operator_self_invoice_extra_id,
                    o.operator_name,
                    osi.pickup_date,
                    osi.pickup_time,
                    osi.drop_date,
                    osi.drop_time,
                    osi.start_km,
                    osi.end_km,
                    oi.days_done,
                    oi.hours_done,
                    oi.kms_done,
                    oi.allowed_hrs,
                    oi.allowed_kms,
                    oi.extra_hours,
                    oi.extra_kms,
                    oi.hour_rate AS stored_hour_rate,
                    oi.km_rate AS stored_km_rate,
                    oi.base_rate AS stored_base_rate,
                    oi.extra_hours_charge AS stored_extra_hours_charge,
                    oi.extra_kms_charge AS stored_extra_kms_charge,
                    oi.fuel_allowance AS stored_fuel_allowance,
                    oi.driver AS stored_driver,
                    oi.total_ex_tax AS stored_total_ex_tax,
                    oi.extras AS stored_extras,
                    opr.id AS resolved_operator_rate_id,
                    opr.package_name AS rate_package_name,
                    opr.tour_type AS rate_tour_type,
                    opr.kms AS rate_kms,
                    opr.hours AS rate_hours,
                    opr.km_rate AS rate_km_rate,
                    opr.hour_rate AS rate_hour_rate,
                    opr.base_rate AS rate_base_rate,
                    opr.night_rate AS rate_night_rate,
                    opr.fuel_rate AS rate_fuel_rate,
                    o.night_start_time,
                    o.night_end_time
                FROM bookings b
                INNER JOIN (
                    SELECT booking_id,MAX(id) AS id
                    FROM operator_self_invoices
                    WHERE is_extra_id='$self_invoice_extra_id'
                    GROUP BY booking_id
                ) osi_latest ON osi_latest.booking_id=b.id
                INNER JOIN operator_self_invoices osi ON osi.id=osi_latest.id
                INNER JOIN (
                    SELECT booking_id,MAX(id) AS id
                    FROM operator_invoices
                    GROUP BY booking_id
                ) oi_latest ON oi_latest.booking_id=b.id
                INNER JOIN operator_invoices oi ON oi.id=oi_latest.id
                LEFT JOIN operator_rates opr ON opr.id=COALESCE(
                    NULLIF(oi.rate_id,0),
                    (
                        SELECT opr_match.id
                        FROM operator_rates opr_match
                        WHERE opr_match.operator_id=b.operator_id
                            AND opr_match.city_id=b.city_id
                            AND opr_match.taxi_type_id=b.taxi_type_id
                            AND opr_match.tour_type=b.tour_type
                            AND TRIM(opr_match.package_name)=TRIM(
                                COALESCE(NULLIF(oi.package_name,''),b.operator_package)
                            )
                        ORDER BY CASE WHEN opr_match.id=b.operator_rate_id THEN 0 ELSE 1 END,
                            opr_match.id DESC
                        LIMIT 1
                    )
                )
                LEFT JOIN operators o ON o.id=b.operator_id
                WHERE $eligibility_conditions $search_condition
                ORDER BY osi.created DESC";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception('Unable to load operator calculations: ' . mysqli_error($this->db));
            }

            $mismatches = array();
            $search_results = array();
            $checked_count = 0;
            $validated_count = 0;
            $tolerance = 0.01;
            $validated_snapshots = array();
            $validated_sql = mysqli_query($this->db, "SELECT operator_invoice_id,calculation_hash
                FROM operator_invoice_calculation_validations");
            if (!$validated_sql) {
                throw new Exception('Unable to load validated operator calculations.');
            }
            while ($validated_row = mysqli_fetch_array($validated_sql, MYSQLI_ASSOC)) {
                $validated_snapshots[intval($validated_row['operator_invoice_id'])][$validated_row['calculation_hash']] = true;
            }
            $is_valid_date = function($date) {
                if (empty($date) || $date === '0000-00-00') {
                    return false;
                }
                $parsed = DateTime::createFromFormat('!Y-m-d', $date);
                $errors = DateTime::getLastErrors();
                return $parsed !== false
                    && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
                    && $parsed->format('Y-m-d') === $date;
            };
            $is_valid_time = function($time) {
                if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/', (string)$time)) {
                    return false;
                }
                return true;
            };

            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $calculation_hash = $this->getOperatorCalculationSnapshotHash($row);
                $operator_invoice_id = intval($row['op_id']);
                $is_previously_validated = isset(
                    $validated_snapshots[$operator_invoice_id][$calculation_hash]
                );
                if ($is_previously_validated) {
                    $validated_count++;
                    if ($search_booking === '') {
                        continue;
                    }
                }
                $checked_count++;
                $reasons = array();
                $mismatch_fields = array();
                $expected = array();
                $stored = array(
                    'days' => floatval($row['days_done']),
                    'hours' => floatval($row['hours_done']),
                    'kms' => floatval($row['kms_done']),
                    'allowed_hours' => floatval($row['allowed_hrs']),
                    'allowed_kms' => floatval($row['allowed_kms']),
                    'extra_hours' => floatval($row['extra_hours']),
                    'extra_kms' => floatval($row['extra_kms']),
                    'base_rate' => floatval($row['stored_base_rate']),
                    'extra_hours_charge' => floatval($row['stored_extra_hours_charge']),
                    'extra_kms_charge' => floatval($row['stored_extra_kms_charge']),
                    'fuel_allowance' => floatval($row['stored_fuel_allowance']),
                    'driver' => floatval($row['stored_driver']),
                    'total_ex_tax' => floatval($row['stored_total_ex_tax']),
                    'hour_rate' => floatval($row['stored_hour_rate']),
                    'km_rate' => floatval($row['stored_km_rate'])
                );

                $resolved_rate_id = intval($row['resolved_operator_rate_id']);
                if ($resolved_rate_id <= 0 || $row['rate_base_rate'] === null) {
                    $reasons[] = 'Operator rate is missing or no longer exists.';
                } elseif (intval($row['operator_invoice_rate_id']) === 0) {
                    $mismatch_fields['rate_id'] = 'rate_id';
                    $reasons[] = 'Operator invoice Rate ID is 0; package "'
                        . $row['operator_invoice_package_name']
                        . '" matches Rate ID ' . $resolved_rate_id . '.';
                }

                $pickup_timestamp = false;
                $drop_timestamp = false;
                if (empty($row['pickup_date']) || empty($row['pickup_time'])) {
                    $reasons[] = 'Pickup date or time is missing.';
                } elseif (!$is_valid_date($row['pickup_date']) || !$is_valid_time($row['pickup_time'])) {
                    $reasons[] = 'Pickup date/time is invalid.';
                } else {
                    $pickup_timestamp = strtotime($row['pickup_date'] . ' ' . $row['pickup_time']);
                    if ($pickup_timestamp === false) {
                        $reasons[] = 'Pickup date/time is invalid.';
                    }
                }
                if (empty($row['drop_date']) || empty($row['drop_time'])) {
                    $reasons[] = 'Drop date or time is missing.';
                } elseif (!$is_valid_date($row['drop_date']) || !$is_valid_time($row['drop_time'])) {
                    $reasons[] = 'Drop date/time is invalid.';
                } else {
                    $drop_timestamp = strtotime($row['drop_date'] . ' ' . $row['drop_time']);
                    if ($drop_timestamp === false) {
                        $reasons[] = 'Drop date/time is invalid.';
                    }
                }

                $start_km = is_numeric($row['start_km']) ? floatval($row['start_km']) : null;
                $end_km = is_numeric($row['end_km']) ? floatval($row['end_km']) : null;
                if ($start_km === null || $end_km === null) {
                    $reasons[] = 'Start KM or End KM is missing/non-numeric.';
                } elseif ($end_km < $start_km) {
                    $reasons[] = 'End KM is lower than Start KM.';
                }

                if ($pickup_timestamp !== false && $drop_timestamp !== false && $drop_timestamp < $pickup_timestamp) {
                    $reasons[] = 'Drop date/time is earlier than pickup date/time.';
                }

                $can_calculate = $resolved_rate_id > 0
                    && $row['rate_base_rate'] !== null
                    && $pickup_timestamp !== false
                    && $drop_timestamp !== false
                    && $drop_timestamp >= $pickup_timestamp
                    && $start_km !== null
                    && $end_km !== null
                    && $end_km >= $start_km;
                if ($can_calculate) {
                    $same_datetime = $drop_timestamp === $pickup_timestamp;
                    $hours_exact = ($drop_timestamp - $pickup_timestamp) / 3600;
                    $total_kms = $same_datetime ? 0 : ($end_km - $start_km);
                    $tour_type = intval($row['tour_type']);
                    $rate_kms = floatval($row['rate_kms']);
                    $rate_hours = floatval($row['rate_hours']);
                    $rate_per_km = floatval($row['rate_km_rate']);
                    $rate_per_hour = floatval($row['rate_hour_rate']);
                    $rate_base = floatval($row['rate_base_rate']);
                    $fuel_rate = floatval($row['rate_fuel_rate']);
                    $night_rate = floatval($row['rate_night_rate']);

                    if ($tour_type === 1) {
                        $days = 0;
                        $calculated_hours = round($hours_exact, 2);
                        $allowed_kms = $rate_kms;
                        $allowed_hours = $rate_hours;
                        $base_rate = $rate_base;
                        $extra_hours = max(0, $hours_exact - $allowed_hours);
                        $driver = $this->operatorReconciliationNightCharge(
                            $row['pickup_time'],
                            $row['drop_time'],
                            $row['night_start_time'],
                            $row['night_end_time'],
                            $night_rate
                        );
                    } elseif ($tour_type === 2) {
                        $days = $this->calculateOperatorOutstationDays(
                            $row['pickup_date'],
                            $row['drop_date'],
                            $row['drop_time']
                        );
                        $calculated_hours = 0;
                        $rate_per_hour = 0;
                        $allowed_kms = $rate_kms * $days;
                        $allowed_hours = 0;
                        $base_rate = $rate_base * $days;
                        $extra_hours = 0;
                        $driver = $night_rate * $days;
                    } else {
                        $reasons[] = 'Unsupported tour type for operator-rate reconciliation.';
                        $can_calculate = false;
                    }

                    if ($can_calculate) {
                        $extra_kms = max(0, $total_kms - $allowed_kms);
                        $extra_hours_charge = $extra_hours * $rate_per_hour;
                        $extra_kms_charge = $extra_kms * $rate_per_km;
                        $fuel_allowance = $extra_kms * $fuel_rate;
                        $total_ex_tax = $base_rate + $extra_hours_charge + $extra_kms_charge
                            + $fuel_allowance + $driver;

                        $expected = array(
                            'days' => $days,
                            'hours' => $calculated_hours,
                            'days_applicable' => $tour_type === 2,
                            'hours_applicable' => $tour_type === 1,
                            'kms' => $total_kms,
                            'allowed_hours' => $allowed_hours,
                            'allowed_kms' => $allowed_kms,
                            'extra_hours' => $extra_hours,
                            'extra_kms' => $extra_kms,
                            'base_rate' => $base_rate,
                            'extra_hours_charge' => $extra_hours_charge,
                            'extra_kms_charge' => $extra_kms_charge,
                            'fuel_allowance' => $fuel_allowance,
                            'driver' => $driver,
                            'total_ex_tax' => $total_ex_tax,
                            'hour_rate' => $rate_per_hour,
                            'km_rate' => $rate_per_km
                        );

                        $comparisons = array(
                            'days' => 'Days calculation',
                            'hours' => 'Hours calculation',
                            'kms' => 'KM calculation',
                            'allowed_hours' => 'Allowed hours',
                            'allowed_kms' => 'Allowed KM',
                            'extra_hours' => 'Extra hours',
                            'extra_kms' => 'Extra KM',
                            'base_rate' => 'Base rate',
                            'extra_hours_charge' => 'Extra-hours charge',
                            'extra_kms_charge' => 'Extra-KM charge',
                            'fuel_allowance' => 'Fuel allowance',
                            'driver' => 'Driver/night allowance',
                            'total_ex_tax' => 'Total excluding tax'
                        );
                        if ($tour_type === 1) {
                            unset($comparisons['days']);
                        } else {
                            unset(
                                $comparisons['hours'],
                                $comparisons['allowed_hours'],
                                $comparisons['extra_hours'],
                                $comparisons['extra_hours_charge']
                            );
                        }

                        $has_zero_km_input = $same_datetime
                            || (abs($start_km) <= $tolerance && abs($end_km) <= $tolerance);
                        if ($has_zero_km_input) {
                            $expected['kms'] = 0;
                            unset(
                                $comparisons['allowed_kms'],
                                $comparisons['extra_kms'],
                                $comparisons['extra_kms_charge'],
                                $comparisons['fuel_allowance']
                            );
                        }

                        foreach ($comparisons as $field => $label) {
                            if (abs(floatval($expected[$field]) - floatval($stored[$field])) > $tolerance) {
                                $mismatch_fields[$field] = $field;
                                $reasons[] = $label . ' mismatch: expected '
                                    . number_format(floatval($expected[$field]), 2, '.', '')
                                    . ', stored ' . number_format(floatval($stored[$field]), 2, '.', '') . '.';
                            }
                        }

                        if ($tour_type === 1
                            && abs(floatval($row['stored_hour_rate']) - $rate_per_hour) > $tolerance) {
                            $mismatch_fields['hour_rate'] = 'hour_rate';
                            $reasons[] = 'Hourly rate mismatch: current rate '
                                . number_format($rate_per_hour, 2, '.', '') . ', stored '
                                . number_format(floatval($row['stored_hour_rate']), 2, '.', '') . '.';
                        }
                        if (!$has_zero_km_input
                            && abs(floatval($row['stored_km_rate']) - $rate_per_km) > $tolerance) {
                            $mismatch_fields['km_rate'] = 'km_rate';
                            $reasons[] = 'KM rate mismatch: current rate '
                                . number_format($rate_per_km, 2, '.', '') . ', stored '
                                . number_format(floatval($row['stored_km_rate']), 2, '.', '') . '.';
                        }
                    }
                }

                $calculation_result = array(
                        'booking_id' => intval($row['booking_id']),
                        'reference_no' => $row['reference_no'],
                        'operator_invoice_id' => $operator_invoice_id,
                        'operator_rate_id' => intval($row['operator_invoice_rate_id']),
                        'booking_operator_rate_id' => intval($row['booking_operator_rate_id']),
                        'resolved_operator_rate_id' => $resolved_rate_id,
                        'status_auth_taxivaxi' => intval($row['status_auth_taxivaxi']),
                        'calculation_hash' => $calculation_hash,
                        'operator_name' => $row['operator_name'],
                        'tour_type' => intval($row['tour_type']),
                        'operator_package' => !empty($row['rate_package_name'])
                            ? $row['rate_package_name']
                            : $row['operator_package'],
                        'pickup' => trim($row['pickup_date'] . ' ' . $row['pickup_time']),
                        'drop' => trim($row['drop_date'] . ' ' . $row['drop_time']),
                        'start_km' => $row['start_km'],
                        'end_km' => $row['end_km'],
                        'expected' => $expected,
                        'stored' => $stored,
                        'mismatch_fields' => array_values($mismatch_fields),
                        'reasons' => $reasons,
                        'is_correct' => empty($reasons),
                        'is_validated' => $is_previously_validated
                    );
                if (!empty($reasons)) {
                    $mismatches[] = $calculation_result;
                }
                if ($search_booking !== '') {
                    $search_results[] = $calculation_result;
                }
            }

            $response = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'checked_count' => $checked_count,
                    'mismatch_count' => count($mismatches),
                    'matched_count' => $checked_count - count($mismatches),
                    'validated_count' => $validated_count,
                    'invoice_type' => $invoice_type,
                    'search_query' => $search_booking,
                    'search_results' => $search_results,
                    'generated_at' => date('c'),
                    'mismatches' => $mismatches
                )
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function acceptCurrentOperatorSystemCalculation() {
        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $admin_id = intval($this->checkTaxivaxiAdmin($token_id));
            $this->requireOperatorCalculationReconciliationAccess($admin_id);
            $this->ensureOperatorCalculationValidationTable();
            $invoice_type = $this->getOperatorCalculationReconciliationType();
            $self_invoice_extra_id = $invoice_type === '6' ? 1 : 0;
            $eligibility_conditions = $this->getOperatorCalculationReconciliationEligibility(
                $invoice_type,
                'b',
                'oi',
                'osi'
            );

            $booking_id = isset($this->_request['booking_id']) ? intval($this->_request['booking_id']) : 0;
            $operator_invoice_id = isset($this->_request['operator_invoice_id'])
                ? intval($this->_request['operator_invoice_id'])
                : 0;
            $calculation_hash = isset($this->_request['calculation_hash'])
                ? strtolower(trim($this->_request['calculation_hash']))
                : '';
            if ($booking_id <= 0 || $operator_invoice_id <= 0 || !preg_match('/^[a-f0-9]{64}$/', $calculation_hash)) {
                throw new Exception('The calculation validation request is invalid.');
            }

            $eligibility_sql = mysqli_query($this->db, "SELECT b.id
                FROM bookings b
                INNER JOIN operator_invoices oi ON oi.id=(
                    SELECT MAX(oi2.id) FROM operator_invoices oi2 WHERE oi2.booking_id=b.id
                )
                INNER JOIN operator_self_invoices osi ON osi.id=(
                    SELECT MAX(osi2.id) FROM operator_self_invoices osi2
                    WHERE osi2.booking_id=b.id AND osi2.is_extra_id='$self_invoice_extra_id'
                )
                WHERE b.id='$booking_id'
                    AND oi.id='$operator_invoice_id'
                    AND $eligibility_conditions
                LIMIT 1");
            if (!$eligibility_sql || mysqli_num_rows($eligibility_sql) === 0) {
                throw new Exception('This booking or calculation is no longer eligible. Run reconciliation again.');
            }

            $hash_sql = mysqli_real_escape_string($this->db, $calculation_hash);
            $save_sql = "INSERT INTO operator_invoice_calculation_validations
                    (booking_id,operator_invoice_id,calculation_hash,validated_by,validated_at)
                VALUES ('$booking_id','$operator_invoice_id','$hash_sql','$admin_id',NOW())
                ON DUPLICATE KEY UPDATE validated_by=VALUES(validated_by),validated_at=VALUES(validated_at)";
            if (!mysqli_query($this->db, $save_sql)) {
                throw new Exception('Unable to validate the current calculation: ' . mysqli_error($this->db));
            }

            $this->writeReconciliationInvoiceActionLog(array(
                'event_id' => uniqid('operator_calculation_validation_', true),
                'status' => 'validated',
                'action' => 'accept_current_operator_calculation',
                'admin_id' => $admin_id,
                'booking_ids' => array($booking_id),
                'operator_invoice_id' => $operator_invoice_id,
                'calculation_hash' => $calculation_hash
            ));

            $response = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'message' => "Current calculation accepted for booking ID $booking_id.",
                    'booking_id' => $booking_id
                )
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function correctOperatorSystemCalculation() {
        $transaction_started = false;
        $event_id = uniqid('operator_calculation_correction_', true);
        $admin_id = 0;
        $booking_id = 0;

        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $admin_id = intval($this->checkTaxivaxiAdmin($token_id));
            $this->requireOperatorCalculationReconciliationAccess($admin_id);
            $invoice_type = $this->getOperatorCalculationReconciliationType();
            $self_invoice_extra_id = $invoice_type === '6' ? 1 : 0;
            $eligibility_conditions = $this->getOperatorCalculationReconciliationEligibility(
                $invoice_type,
                'b',
                'oi',
                'osi'
            );

            $booking_id = isset($this->_request['booking_id']) ? intval($this->_request['booking_id']) : 0;
            if ($booking_id <= 0) {
                throw new Exception('A valid booking ID is required.');
            }

            mysqli_begin_transaction($this->db);
            $transaction_started = true;

            $booking_sql = mysqli_query($this->db, "SELECT
                    b.id,b.tour_type,b.operator_rate_id,b.operator_id,b.city_id,b.taxi_type_id,
                    b.operator_package,b.is_voucher_created,
                    o.gst_id,o.tds_rate,o.night_start_time,o.night_end_time
                FROM bookings b
                LEFT JOIN operators o ON o.id=b.operator_id
                WHERE b.id='$booking_id' LIMIT 1 FOR UPDATE");
            if (!$booking_sql || mysqli_num_rows($booking_sql) === 0) {
                throw new Exception("Booking ID $booking_id was not found.");
            }
            $booking = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);

            $self_invoice_sql = mysqli_query($this->db, "SELECT *
                FROM operator_self_invoices
                WHERE booking_id='$booking_id' AND is_extra_id='$self_invoice_extra_id'
                ORDER BY id DESC LIMIT 1 FOR UPDATE");
            if (!$self_invoice_sql || mysqli_num_rows($self_invoice_sql) === 0) {
                throw new Exception("Operator self-invoice duty data was not found for booking ID $booking_id.");
            }
            $self_invoice = mysqli_fetch_array($self_invoice_sql, MYSQLI_ASSOC);

            $operator_invoice_sql = mysqli_query($this->db, "SELECT *
                FROM operator_invoices
                WHERE booking_id='$booking_id'
                ORDER BY id DESC LIMIT 1 FOR UPDATE");
            if (!$operator_invoice_sql || mysqli_num_rows($operator_invoice_sql) === 0) {
                throw new Exception("Operator system invoice was not found for booking ID $booking_id.");
            }
            $operator_invoice = mysqli_fetch_array($operator_invoice_sql, MYSQLI_ASSOC);

            $operator_invoice_id = intval($operator_invoice['id']);
            $self_invoice_id = intval($self_invoice['id']);
            $eligibility_sql = mysqli_query($this->db, "SELECT b.id
                FROM bookings b
                INNER JOIN operator_invoices oi ON oi.id='$operator_invoice_id'
                    AND oi.booking_id=b.id
                INNER JOIN operator_self_invoices osi ON osi.id='$self_invoice_id'
                    AND osi.booking_id=b.id
                WHERE b.id='$booking_id' AND $eligibility_conditions
                LIMIT 1");
            if (!$eligibility_sql || mysqli_num_rows($eligibility_sql) === 0) {
                throw new Exception("Booking ID $booking_id is no longer available in the selected operator invoice tab.");
            }

            $rate_id = intval($operator_invoice['rate_id']);
            $rate_was_resolved = false;
            if ($rate_id > 0) {
                $rate_sql = mysqli_query($this->db, "SELECT * FROM operator_rates
                    WHERE id='$rate_id' LIMIT 1");
            } else {
                $package_name = trim((string)$operator_invoice['package_name']);
                if ($package_name === '') {
                    $package_name = trim((string)$booking['operator_package']);
                }
                if ($package_name === '') {
                    throw new Exception("A package name is required to find the operator rate for booking ID $booking_id.");
                }

                $package_name_sql = mysqli_real_escape_string($this->db, $package_name);
                $operator_id = intval($booking['operator_id']);
                $city_id = intval($booking['city_id']);
                $taxi_type_id = intval($booking['taxi_type_id']);
                $tour_type = intval($booking['tour_type']);
                $booking_rate_id = intval($booking['operator_rate_id']);
                $rate_sql = mysqli_query($this->db, "SELECT *
                    FROM operator_rates
                    WHERE operator_id='$operator_id'
                        AND city_id='$city_id'
                        AND taxi_type_id='$taxi_type_id'
                        AND tour_type='$tour_type'
                        AND TRIM(package_name)=TRIM('$package_name_sql')
                    ORDER BY CASE WHEN id='$booking_rate_id' THEN 0 ELSE 1 END,id DESC
                    LIMIT 1");
                $rate_was_resolved = true;
            }
            if (!$rate_sql || mysqli_num_rows($rate_sql) === 0) {
                throw new Exception("No matching operator rate was found for booking ID $booking_id using its operator, city, taxi type, tour type and package.");
            }
            $rate = mysqli_fetch_array($rate_sql, MYSQLI_ASSOC);
            $rate_id = intval($rate['id']);
            $resolved_package_name = (string)$rate['package_name'];

            $expected = $this->calculateExpectedOperatorSystemInvoice(
                $booking,
                $self_invoice,
                $rate,
                $booking
            );

            $extras = floatval($operator_invoice['extras']);
            $tax_rate = !empty($booking['gst_id'])
                ? (floatval($operator_invoice['tax_rate']) > 0 ? floatval($operator_invoice['tax_rate']) : 5)
                : 0;
            $tax = round(($expected['total_ex_tax'] * $tax_rate) / 100, 2);
            $tds_rate = !empty($booking['tds_rate']) ? floatval($booking['tds_rate']) : 0;
            $tds = (($expected['total_ex_tax'] + $extras) * $tds_rate) / 100;
            $sub_total = $expected['total_ex_tax'] + $extras + $tax;
            $payable_amount = $sub_total - $tds;

            $previous = array(
                'rate_id' => intval($operator_invoice['rate_id']),
                'days_done' => floatval($operator_invoice['days_done']),
                'hours_done' => floatval($operator_invoice['hours_done']),
                'kms_done' => floatval($operator_invoice['kms_done']),
                'base_rate' => floatval($operator_invoice['base_rate']),
                'extra_hours_charge' => floatval($operator_invoice['extra_hours_charge']),
                'extra_kms_charge' => floatval($operator_invoice['extra_kms_charge']),
                'fuel_allowance' => floatval($operator_invoice['fuel_allowance']),
                'driver' => floatval($operator_invoice['driver']),
                'total_ex_tax' => floatval($operator_invoice['total_ex_tax']),
                'tax' => floatval($operator_invoice['tax']),
                'tds' => floatval($operator_invoice['tds']),
                'sub_total' => floatval($operator_invoice['sub_total']),
                'payable_amount' => floatval($operator_invoice['payable_amount'])
            );
            $corrected = array_merge($expected, array(
                'rate_id' => $rate_id,
                'package_name' => $resolved_package_name,
                'tax_rate' => $tax_rate,
                'tax' => $tax,
                'tds' => $tds,
                'sub_total' => $sub_total,
                'payable_amount' => $payable_amount
            ));

            $this->writeReconciliationInvoiceActionLog(array(
                'event_id' => $event_id,
                'status' => 'attempted',
                'action' => 'correct_operator_system_calculation',
                'admin_id' => $admin_id,
                'booking_ids' => array($booking_id),
                'previous_calculation' => $previous,
                'corrected_calculation' => $corrected
            ), true);

            $pickup_date = mysqli_real_escape_string($this->db, $expected['pickup_date']);
            $pickup_time = mysqli_real_escape_string($this->db, $expected['pickup_time']);
            $drop_date = mysqli_real_escape_string($this->db, $expected['drop_date']);
            $drop_time = mysqli_real_escape_string($this->db, $expected['drop_time']);
            $resolved_package_name_sql = mysqli_real_escape_string($this->db, $resolved_package_name);

            $update_query = "UPDATE operator_invoices SET
                    rate_id='$rate_id',
                    package_name='$resolved_package_name_sql',
                    pickup_date='$pickup_date',
                    pickup_time='$pickup_time',
                    drop_date='$drop_date',
                    drop_time='$drop_time',
                    days_or_hours_done='".floatval($expected['days_or_hours_done'])."',
                    days_done='".floatval($expected['days_done'])."',
                    hours_done='".floatval($expected['hours_done'])."',
                    allowed_hrs='".floatval($expected['allowed_hrs'])."',
                    extra_hours='".floatval($expected['extra_hours'])."',
                    hour_rate='".floatval($expected['hour_rate'])."',
                    extra_hours_charge='".floatval($expected['extra_hours_charge'])."',
                    start_km='".floatval($expected['start_km'])."',
                    end_km='".floatval($expected['end_km'])."',
                    kms_done='".floatval($expected['kms_done'])."',
                    allowed_kms='".floatval($expected['allowed_kms'])."',
                    extra_kms='".floatval($expected['extra_kms'])."',
                    km_rate='".floatval($expected['km_rate'])."',
                    extra_kms_charge='".floatval($expected['extra_kms_charge'])."',
                    driver='".floatval($expected['driver'])."',
                    base_rate='".floatval($expected['base_rate'])."',
                    total_ex_tax='".floatval($expected['total_ex_tax'])."',
                    tax_rate='$tax_rate',
                    tax='$tax',
                    fuel_allowance='".floatval($expected['fuel_allowance'])."',
                    tds='$tds',
                    payable_amount='$payable_amount',
                    sub_total='$sub_total',
                    modified=NOW(),
                    modified_by='$admin_id'
                WHERE id='$operator_invoice_id' AND booking_id='$booking_id'";
            if (!mysqli_query($this->db, $update_query)) {
                throw new Exception('Unable to save the corrected operator calculation: ' . mysqli_error($this->db));
            }
            if (mysqli_affected_rows($this->db) < 1) {
                throw new Exception("The operator invoice calculation did not change for booking ID $booking_id.");
            }

            $verify_sql = mysqli_query($this->db, "SELECT rate_id,hours_done,kms_done,base_rate,
                    extra_hours_charge,extra_kms_charge,fuel_allowance,driver,total_ex_tax,tax,tds,sub_total,payable_amount
                FROM operator_invoices
                WHERE id='$operator_invoice_id' AND booking_id='$booking_id'
                LIMIT 1");
            if (!$verify_sql || mysqli_num_rows($verify_sql) === 0) {
                throw new Exception("Unable to verify the corrected calculation for booking ID $booking_id.");
            }
            $verified = mysqli_fetch_array($verify_sql, MYSQLI_ASSOC);
            $verification_values = array(
                'rate_id' => $rate_id,
                'hours_done' => $expected['hours_done'],
                'kms_done' => $expected['kms_done'],
                'base_rate' => $expected['base_rate'],
                'extra_hours_charge' => $expected['extra_hours_charge'],
                'extra_kms_charge' => $expected['extra_kms_charge'],
                'fuel_allowance' => $expected['fuel_allowance'],
                'driver' => $expected['driver'],
                'total_ex_tax' => $expected['total_ex_tax'],
                'tax' => $tax,
                'tds' => $tds,
                'sub_total' => $sub_total,
                'payable_amount' => $payable_amount
            );
            foreach ($verification_values as $field => $expected_value) {
                if (abs(floatval($verified[$field]) - floatval($expected_value)) > 0.01) {
                    throw new Exception("Verification failed for $field on booking ID $booking_id.");
                }
            }

            $this->writeReconciliationInvoiceActionLog(array(
                'event_id' => $event_id,
                'status' => 'ready_to_commit',
                'action' => 'correct_operator_system_calculation',
                'admin_id' => $admin_id,
                'booking_ids' => array($booking_id),
                'corrected_calculation' => $corrected
            ), true);

            mysqli_commit($this->db);
            $transaction_started = false;
            $this->writeReconciliationInvoiceActionLog(array(
                'event_id' => $event_id,
                'status' => 'committed',
                'action' => 'correct_operator_system_calculation',
                'admin_id' => $admin_id,
                'booking_ids' => array($booking_id)
            ));

            $response = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'message' => "Operator calculation corrected for booking ID $booking_id."
                        . ($rate_was_resolved ? " Rate ID $rate_id was identified and saved." : ''),
                    'booking_id' => $booking_id,
                    'rate_id' => $rate_id,
                    'event_id' => $event_id,
                    'calculation' => $corrected
                )
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            if ($transaction_started) {
                mysqli_rollback($this->db);
            }
            if (method_exists($this, 'writeReconciliationInvoiceActionLog')) {
                $this->writeReconciliationInvoiceActionLog(array(
                    'event_id' => $event_id,
                    'status' => 'failed',
                    'action' => 'correct_operator_system_calculation',
                    'admin_id' => $admin_id,
                    'booking_ids' => $booking_id > 0 ? array($booking_id) : array(),
                    'error' => $e->getMessage()
                ));
            }
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function viewOperatorInvoice() {
        $token_id = $this->_request['access_token'];
        // $admin_id = $this->checkAdmin($token_id);
        $booking_id = $this->_request['booking_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
	                            i.*,b.operator_package,b.operator_id,b.tour_type,b.city_id,c.name city_name, b.taxi_type_id, tt.name taxi_type,b.operator_name,ti.extras `taxivaxi_extras`,
	                            b.reference_no, b.duty_slip , b.booking_date, r.night_rate, tm.name taxi_model_name,SUM(CASE WHEN oap.is_deleted = 0 THEN oap.payment_amount ELSE 0 END) `advance_payment_amount`,SUM(CASE WHEN oap.is_deleted = 0 THEN oap.gross_advance_amount ELSE 0 END) `gross_advance_amount`
	                            from operator_invoices i
	                            left join bookings b on b.id = i.booking_id
	                            left join invoice `ti` ON ti.booking_id=b.id
	                            left join taxi_models tm on b.taxi_model_id = tm.id
	                            left join cities c on b.city_id = c.id
	                            left join taxi_types tt on b.taxi_type_id = tt.id
                                LEFT JOIN operator_advance_payments `oap` ON oap.booking_id=b.id
	                            LEFT JOIN (
                                    SELECT package_name, city_id, taxi_type_id, tour_type, operator_id, night_rate
                                    FROM operator_rates
                                    GROUP BY package_name, city_id, taxi_type_id, tour_type, operator_id
                                ) r ON r.package_name = b.operator_package 
                                    AND r.city_id = b.city_id 
                                    AND r.taxi_type_id = b.taxi_type_id 
                                    AND r.tour_type = b.tour_type 
                                    AND r.operator_id = b.operator_id
	                            where i.booking_id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                if ($result['tour_type'] == '0') {
                    $result['tour_type'] = 'Radio Taxi';
                } elseif ($result['tour_type'] == '1') {
                    $result['tour_type'] = 'Local';
                } else {
                    $result['tour_type'] = 'Outstation';
                }

                $this->sendSuccessResponse('Invoice', $result, '', $token_id);
            } else {
                $this->sendErrorResponse("Operator Invoice Doesn't Exist for Booking ID #$booking_id");
            }
        } catch (Exception $e) {
            $this->sendErrorResponse($e->getMessage());
        }
    }
    
    private function viewOperatorSelfInvoice() {
        $token_id = $this->_request['access_token'];
        // $admin_id = $this->checkAdmin($token_id);
        $booking_id = $this->_request['booking_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
	                            i.*,ti.taxivaxi_charge,ti.taxivaxi_tax_charge,b.operator_package,b.operator_id,b.tour_type,b.city_id,c.name city_name, b.taxi_type_id, tt.name taxi_type,b.operator_name,
	                            b.reference_no, b.duty_slip , b.booking_date, r.night_rate, tm.name taxi_model_name,oi.extras `op_extras`,o.is_service_tax_applicable
	                            from operator_self_invoices i
                                INNER join invoice `ti` ON ti.booking_id=i.booking_id
	                            INNER join bookings b on b.id = i.booking_id
	                            LEFT join taxi_models tm on b.taxi_model_id = tm.id
	                            INNER join cities c on b.city_id = c.id
	                            INNER join taxi_types tt on b.taxi_type_id = tt.id
	                            INNER join operator_invoices oi on b.id = oi.booking_id
	                            INNER join operators o on b.operator_id = o.id
	                            LEFT join operator_rates r on r.package_name = b.operator_package AND r.city_id = b.city_id AND r.taxi_type_id = b.taxi_type_id AND r.tour_type = b.tour_type AND r.operator_id = b.operator_id
	                            where i.booking_id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result['kms_done']=$result['end_km']-$result['start_km'];
                 $result['days_done']=$this->calculateTotalDays($result['pickup_date'],$result['drop_date']);
                 $result['hours_done']=$this->calculateTotalHours($result['pickup_date'],$result['drop_date'],$result['pickup_time'],$result['drop_time']);
                // if($result['total_ex_tax'] == '0.00'){
                    $result['total_ex_tax']=$result['recorded_base_package']+$result['recorded_driver_allowance']+$result['recorded_extra_kms_charge']+$result['recorded_extra_hours_charge']+$result['recorded_fuel_charge'];
                // }
                // else{
                //     $result['total_ex_tax']=$result['total_ex_tax'];
                // }
                
                 $result['op_total_gst']=$result['igst']+$result['cgst']+$result['sgst'];
                
                $this->sendSuccessResponse('Invoice', $result, '', $token_id);
            } else {
                $this->sendErrorResponse("Operator Invoice Doesn't Exist for Booking ID #$booking_id");
            }
        } catch (Exception $e) {
            $this->sendErrorResponse($e->getMessage());
        }
    }

    private function downloadOperatorSelfInvoiceReport() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_status = $this->_request['bill_type'];
        $operator_id = isset($this->_request['operator_id']) ? intval($this->_request['operator_id']) : 0;

        // $response = array('success' => "0", 'error' => $invoice_status);
        // $this->response($this->json($response),200);
        // if (empty($invoice_status))
        //     $invoice_status = "1";


        $query = "SELECT b.id,b.reference_no,b.operator_name,b.tour_type,tt.name `taxi_type`,
	                c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,
	                osi.pickup_date,osi.pickup_time,osi.drop_date,osi.drop_time,i.base_rate,i.driver,i.tax,
	                i.extra_kms_charge,i.extra_hours_charge,osi.start_km,osi.end_km,si.extras `sys_extras`,
	                osi.recorded_base_package,osi.recorded_driver_allowance,osi.recorded_extra_kms_charge,osi.recorded_extra_hours_charge,
	                osi.recorded_fuel_charge,i.extras,i.fuel_allowance,i.sub_total,osi.igst,osi.cgst,osi.sgst,osi.comment_level_2,
	                osi.adjustment_level_2,osi.amount_payable_level_2,osi.bill_number,osi.operator_bill_date,osi.is_approved_by_cotrav_admin,uoi.is_op_invoice_change,
                    COALESCE(oap.advance_payment,0) `advance_payment`,b.pickup_datetime `system_pickup_datetime`,or.package_name";

        if ($invoice_status == '3') {
            $query .= ",approved_invoice.adjustment AS approved_adjustment";
        }

        if ($invoice_status == '99') {
            // Keep the combined validation download aligned with getAllBookingInvoiceDetails().
            $query .= " FROM operator_invoices `i`
                LEFT JOIN bookings `b` ON b.id=i.booking_id
                INNER JOIN (
                    SELECT booking_id,MAX(id) `id`
                    FROM invoice
                    GROUP BY booking_id
                ) `si_latest` ON si_latest.booking_id=b.id
                INNER JOIN invoice `si` ON si.id=si_latest.id
                INNER JOIN (
                    SELECT booking_id,MAX(id) `id`
                    FROM operator_self_invoices
                    WHERE is_extra_id=0
                    GROUP BY booking_id
                ) `osi_latest` ON osi_latest.booking_id=b.id
                INNER JOIN operator_self_invoices `osi` ON osi.id=osi_latest.id
                INNER JOIN cities `c` ON b.city_id=c.id
                INNER JOIN taxi_types `tt` ON b.taxi_type_id=tt.id
                LEFT JOIN taxi_models `tm` ON b.taxi_model_id=tm.id
                LEFT JOIN operators `o` ON b.operator_id=o.id
                LEFT JOIN operator_rates `or` ON b.operator_rate_id=or.id
                LEFT JOIN (
                    SELECT booking_id,MAX(is_op_invoice_change) `is_op_invoice_change`
                    FROM unapproved_operator_invoices
                    GROUP BY booking_id
                ) `uoi` ON uoi.booking_id=b.id
                LEFT JOIN (
                    SELECT booking_id,
                        SUM(CASE WHEN is_deleted=0 THEN payment_amount ELSE 0 END) `advance_payment`
                    FROM operator_advance_payments
                    GROUP BY booking_id
                ) `oap` ON oap.booking_id=b.id
                WHERE b.invoice_check_status='1'
                    AND i.op_level_status='1'
                    AND osi.pickup_date>='2025-02-01'
                    AND osi.is_extra_id=0";
        } else {
            // Regular tabs use the same latest invoice/self-invoice selection as getAllOperatorSelfInvoices().
            $query .= " FROM bookings `b`
                INNER JOIN user_bookings `ub` ON ub.booking_id=b.id
                INNER JOIN users `u` ON ub.user_id=u.id
                INNER JOIN admins `a` ON b.admin_id=a.id
                INNER JOIN cities `c` ON b.city_id=c.id
                INNER JOIN taxi_types `tt` ON b.taxi_type_id=tt.id
                LEFT JOIN taxi_models `tm` ON b.taxi_model_id=tm.id
                INNER JOIN operator_invoices `i` ON b.id=i.booking_id
                INNER JOIN (
                    SELECT booking_id,MAX(id) `id`
                    FROM invoice
                    GROUP BY booking_id
                ) `si_latest` ON si_latest.booking_id=b.id
                INNER JOIN invoice `si` ON si.id=si_latest.id
                INNER JOIN (
                    SELECT booking_id,is_extra_id,MAX(id) `id`
                    FROM operator_self_invoices
                    GROUP BY booking_id,is_extra_id
                ) `osi_latest` ON osi_latest.booking_id=b.id
                INNER JOIN operator_self_invoices `osi` ON osi.id=osi_latest.id
                LEFT JOIN (
                    SELECT booking_id,MAX(id) `id`
                    FROM approve_operator_invoice_details
                    GROUP BY booking_id
                ) `approved_latest` ON approved_latest.booking_id=b.id
                LEFT JOIN approve_operator_invoice_details `approved_invoice` ON approved_invoice.id=approved_latest.id
                LEFT JOIN operators `o` ON b.operator_id=o.id
                LEFT JOIN operator_rates `or` ON b.operator_rate_id=or.id
                LEFT JOIN (
                    SELECT booking_id,MAX(is_op_invoice_change) `is_op_invoice_change`
                    FROM unapproved_operator_invoices
                    GROUP BY booking_id
                ) `uoi` ON uoi.booking_id=b.id
                LEFT JOIN (
                    SELECT booking_id,
                        SUM(CASE WHEN is_deleted=0 THEN payment_amount ELSE 0 END) `advance_payment`
                    FROM operator_advance_payments
                    GROUP BY booking_id
                ) `oap` ON oap.booking_id=b.id
                WHERE b.is_voucher_created=0
                    AND osi.pickup_date>='2025-02-01'";
        }

        if ($invoice_status == '1') {
            $query .= " AND i.op_level_status = '1' AND osi.is_bill_id_available='1' AND b.invoice_check_status = 0 AND osi.is_approved_by_cotrav_admin='1' AND DATE(osi.created)<'2026-04-21' AND osi.is_extra_id=0";
        } elseif ($invoice_status == '5') {
            $query .= " AND i.op_level_status = '1' AND osi.is_bill_id_available='1' AND b.invoice_check_status = 0 AND osi.is_approved_by_cotrav_admin='1' AND DATE(osi.created)>='2026-04-21' AND osi.is_extra_id=0";
        } elseif ($invoice_status == '0') {
            $query .= " AND osi.is_bill_id_available='0' AND b.id NOT IN ('126686','128802','129623') AND osi.is_approved_by_cotrav_admin='1' AND osi.is_extra_id=0";
        } elseif ($invoice_status == '10') {
            $query .= " AND osi.is_bill_id_available='0' AND b.id NOT IN ('126686','128802','129623') AND osi.is_approved_by_cotrav_admin='0' AND osi.is_extra_id=0";
        } elseif ($invoice_status == '2' || $invoice_status == '3') {
            $query .= " AND i.op_level_status ='$invoice_status' AND approved_latest.id IS NOT NULL AND b.id NOT IN ('126686','128802','129623') AND osi.is_extra_id=0";
        } elseif ($invoice_status == '6') {
            $query .= " AND osi.is_extra_id=1";
        } elseif ($invoice_status == '99') {
            // The base query already contains the shared filters for all three validation buckets.
        } else {
            $query .= " AND i.op_level_status = '$invoice_status' AND osi.is_bill_id_available='1' AND b.invoice_check_status = 1 AND osi.is_approved_by_cotrav_admin='1' AND osi.is_extra_id=0";
        }

        if ($operator_id > 0) {
            $query .= " AND b.operator_id='$operator_id'";
        }

        $sql = mysqli_query($this->db, $query);
        if ($sql === false) {
            $database_error = mysqli_error($this->db);
            error_log('Operator invoice download query failed: ' . $database_error);
            $response = array('success' => "0", 'error' => 'Unable to generate the operator invoice report.');
            $this->response($this->json($response), 200);
        }

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $booking_id = $rlt['id'];
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $rlt2['City'] = $rlt['city_name'];
            
            $rlt2['Pickup Date'] = date("d M Y", strtotime($rlt['pickup_date']));
            $rlt2['System Pickup Time'] = date("H:i", strtotime($rlt['system_pickup_datetime']));
            $rlt2['Duty Slip Pickup Time'] = date("H:i", strtotime($rlt['pickup_time']));
            
            $rlt2['Drop Date'] = date("d M Y", strtotime($rlt['drop_date']));
            $rlt2['Drop Time'] = date("H:i", strtotime($rlt['drop_time']));
            
            $rlt2['Start Km'] = $rlt['start_km'];
            $rlt2['End Km'] = $rlt['end_km'];
            $rlt2['Others'] = $rlt['sys_extras'];
            
            // if($rlt['tour_type'] == '2'){
            //     $rlt2['Total Days']=$this->calculateTotalDays($rlt['pickup_date'],$rlt['drop_date']);
            // }else{
            //     $rlt2['Total Days']='NA';
            // }
            
            // $rlt2['Total kms']=$rlt['end_km']-$rlt['start_km'];
            
            // if($rlt['tour_type'] == '2'){
            //     $rlt2['Total Hrs'] = 0;
            // }else{
            //     $rlt2['Total Hrs']=$this->calculateTotalHours($rlt['pickup_date'],$rlt['drop_date'],$rlt['pickup_time'],$rlt['drop_time']);
            // }
            
            // if ($rlt['tour_type'] == '0') {
            //     $rlt2['Tour Type'] = "Radio (".$rlt['taxi_type'].")";
            // } elseif ($rlt['tour_type'] == '1') {
            //     $rlt2['Tour Type'] = "Local (".$rlt['taxi_type'].")";
            // } elseif ($rlt['tour_type'] == '2') {
            //     $rlt2['Tour Type'] = "Outstation (".$rlt['taxi_type'].")";
            // }
            
            $rlt2['System Base Package Charge'] = $rlt['base_rate'];
            $rlt2['System Extra Kms Charge'] = $rlt['extra_kms_charge'];
            $rlt2['System Extra Hour Charge'] = $rlt['extra_hours_charge']; 
            $rlt2['System Driver Allowance'] = $rlt['driver'];
            $rlt2['System Fuel Allowance'] = $rlt['fuel_allowance'];
            $rlt2['System Others'] = $rlt['sys_extras'];
            $rlt2['System Operator Amount'] = $rlt['base_rate']+$rlt['extra_kms_charge']+ $rlt['extra_hours_charge']+$rlt['driver']+$rlt['fuel_allowance']+$rlt['sys_extras'];
            $rlt2['System GST'] = $rlt['tax'];
            $system_total=$rlt['base_rate']+$rlt['extra_kms_charge']+ $rlt['extra_hours_charge']+$rlt['driver']+$rlt['fuel_allowance']+$rlt['sys_extras']+$rlt['tax'];
            // $rlt2['System Total']=$system_total;
            $rlt2['System Operator Final Amount'] =$system_total-$rlt['adjustment_level_2']-$rlt['advance_payment'];
            
            $rlt2['Operator Name'] = $rlt['operator_name'];
            $rlt2['Vehicle Type'] = $rlt['taxi_type_name'];
            $rlt2['Operator Bill Number'] = $rlt['bill_number'];
            $rlt2['Operator Bill Date'] = $rlt['operator_bill_date'];
            $rlt2['Operator Package'] = $rlt['package_name'];

            if ($invoice_status == '99') {
                if ($rlt['is_approved_by_cotrav_admin'] == '1') {
                    $rlt2['Validation Bucket'] = 'Approved Invoices';
                } elseif ($rlt['is_op_invoice_change'] == '1') {
                    $rlt2['Validation Bucket'] = 'Unapproved Operator Invoices';
                } else {
                    $rlt2['Validation Bucket'] = 'Unapproved System Invoices';
                }
            }
                    
            $rlt2['Operator Base Package Charge'] = $rlt['recorded_base_package'];  
            $rlt2['Operator Extra Kms Charge'] = $rlt['recorded_extra_kms_charge']; 
            $rlt2['Operator Extra Hour Charge'] = $rlt['recorded_extra_hours_charge']; 
            $rlt2['Operator Driver Allowance'] = $rlt['recorded_driver_allowance'];   
            $rlt2['Operator Fuel Allowance'] = $rlt['recorded_fuel_charge'];
            $rlt2['Operagtor Others'] = $rlt['extras'];
            $rlt2['Operator Total Amount'] = $rlt['recorded_base_package']+$rlt['recorded_driver_allowance']+ $rlt['recorded_extra_kms_charge']+$rlt['recorded_extra_hours_charge']+$rlt['recorded_fuel_charge']+$rlt['extras'];
            
            // $rlt2['Operator GST'] = $rlt['igst']+$rlt['sgst']+$rlt['cgst'];
            $rlt2['Operator IGST'] = $rlt['igst'];
            $rlt2['Operator SGST'] = $rlt['sgst'];
            $rlt2['Operator CGST'] = $rlt['cgst'];
            
            $operator_total=$rlt['recorded_base_package']+$rlt['recorded_driver_allowance']+ $rlt['recorded_extra_kms_charge']+$rlt['recorded_extra_hours_charge']+$rlt['recorded_fuel_charge']+$rlt['extras']+$rlt['igst']+$rlt['sgst']+$rlt['cgst'];
            // $rlt2['Operator Total']=$operator_total;
            $rlt2['Operator Final Amount']=$operator_total;
            $rlt2['Advance Amount (As per portal)'] = $rlt['advance_payment'];
            if ($invoice_status == '3') {
                $rlt2['Approved Adjustment Amount'] = floatval($rlt['approved_adjustment']);
            }
            $rlt2['Adjustment amount']=$rlt['adjustment_level_2'];
            $rlt2['Remarks']=$rlt['comment_level_2'];
            $rlt2['Adjustment amount 2']="";
            $rlt2['Remarks 2']="";
            // $rlt2['Operator Net Payable Amount'] =$operator_total-$rlt['adjustment_level_2']-$rlt['advance_payment'];
            array_push($result, $rlt2);
        }

        try {
            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'ReportData' => $result);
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

    private function updateOperatorSelfInvoicesAmount() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $data_array = $this->_request['data_array'];
        $bill_type = $this->_request['bill_type'];

        $ids = '';
        $empty_bill_id = '';
        try {

            foreach ($data_array as $data) {

                if ($bill_type == '1') {
                    $query = "UPDATE operator_invoices SET comment_level_1='$data[1]',adjustment_level_1=" . sprintf("%.2f", $data[2]) . ",amount_payable_level_1=" . sprintf("%.2f", $data[3]) . ",op_level_status=2 WHERE booking_id='$data[0]'";
                    $sql = mysqli_query($this->db, $query);

                    $query22 = "INSERT INTO operator_invoices_action_logs(booking_id,level_type,comment,adjustment,amount_payable,action,user_id)"
                            . " VALUES ('" . $data[0] . "', 'Level 1', '" . $data[1] . "', " . sprintf("%.2f", $data[2]) . ", " . sprintf("%.2f", $data[3]) . ", 'Update Invoice Data', '" . $admin_id . "')";
                    $sql = mysqli_query($this->db, $query22);
                } elseif ($bill_type == '2') {
                    $query = "UPDATE operator_invoices SET comment_level_2='$data[1]',adjustment_level_2=" . sprintf("%.2f", $data[2]) . ",amount_payable_level_2=" . sprintf("%.2f", $data[3]) . ",op_level_status=3 WHERE booking_id='$data[0]'";
                    $sql = mysqli_query($this->db, $query);

                    $query22 = "INSERT INTO operator_invoices_action_logs(booking_id,level_type,comment,adjustment,amount_payable,action,user_id)"
                            . " VALUES ('" . $data[0] . "', 'Level 2', '" . $data[1] . "', " . sprintf("%.2f", $data[2]) . ", " . sprintf("%.2f", $data[3]) . ", 'Update Invoice Data', '" . $admin_id . "')";
                    $sql = mysqli_query($this->db, $query22);

                    if (empty($data[5]) || $data[5] == 'NA') {
                        $empty_bill_id .= $data[0] . ', ';
                    } else {

                        $sql11 = mysqli_query($this->db, "SELECT id FROM operator_bills WHERE bill_reference_no = '" . $data[5] . "' AND operator_id= '" . $data[4] . "' ");
                        if (mysqli_num_rows($sql11) > 0) {
                            // record found
                            $query11 = "UPDATE operator_bills SET invoice_count=invoice_count+1, booking_count=booking_count+1, bill_amount=bill_amount+'" . $data[3] . "', balance_amount=balance_amount+'" . $data[3] . "', invoice_ids = CONCAT(invoice_ids, ',', '" . $data[0] . "'), booking_ids = CONCAT(booking_ids, ',', '" . $data[0] . "') WHERE bill_reference_no='" . $data[5] . "' AND operator_id='" . $data[4] . "'";
                            $sql = mysqli_query($this->db, $query11);

                            $query22 = "INSERT INTO operator_bills_action_logs(bill_id,action,user_id)"
                                    . " VALUES ('" . $data[5] . "','Bill Update Invoice Data', '" . $admin_id . "')";
                            $sql = mysqli_query($this->db, $query22);
                        } else {
                            //record not found
                            $query22 = "INSERT INTO operator_bills(bill_reference_no,invoice_count,booking_count,operator_id,invoice_ids,booking_ids,bill_amount,balance_amount)"
                                    . " VALUES ('" . $data[5] . "', 1, 1, '" . $data[4] . "', '" . $data[0] . "', '" . $data[0] . "', '" . $data[3] . "', '" . $data[3] . "')";
                            $sql = mysqli_query($this->db, $query22);

                            $id = mysqli_insert_id($this->db);

                            $queryy = "UPDATE operator_bills SET system_bill_id='" . $id . "' WHERE id=" . $id;
                            $sql = mysqli_query($this->db, $queryy);

                            $query22 = "INSERT INTO operator_bills_action_logs(bill_id,action,user_id)"
                                    . " VALUES ('" . $id . "','Add New Bill', '" . $admin_id . "')";
                            $sql = mysqli_query($this->db, $query22);
                        }
                    }
                } else {
                    
                }
                $ids .= $data[0] . ', ';
            }



            if ($bill_type == '1') {
                $mail_body = PendingOperatorInvoiceSendEmail($ids);
                $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAIL, "Invoice Pending OP Level 2", $mail_body,"", "bookings@cotrav.co","","","");

            } elseif ($bill_type == '2') {
                $mail_body = PendingOperatorInvoiceSendEmail($ids);
                $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAIL, "Invoice Pending OP Level 2", $mail_body,"", "bookings@cotrav.co","","","");

            } else {
                
            }

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Action Successfully..!",
                "Empty Bill ID" => $empty_bill_id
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

    private function getAllOperatorSelfInvoicesBills() {
        $token_id = $this->_request['access_token'];
        $paid_status = intval($this->_request['type']);
        $user_type = $this->_request['user_type'];

        if ($user_type == 'taxivaxi')
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        else {
            $operator = $this->getOperator($token_id);
            $operator_id = $operator['id'];
        }

        try {
            $query = '';
            if ($user_type == 'operator') { 
                $query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.bill_status='$paid_status' and b.operator_id='$operator_id'";
            } elseif ($user_type == 'taxivaxi') {
                $query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.bill_status = '$paid_status'";
            }


            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_ids=$rlt['booking_ids'];
                    $booking_ids_array=explode(',',$booking_ids);
                    $total_adv_payment = 0;

                    foreach($booking_ids_array as $booking_id_array){
                        $sqlt=mysqli_query($this->db,"SELECT SUM(CASE WHEN is_deleted = 0 THEN payment_amount ELSE 0 END) `op_adv_payment` from operator_advance_payments where booking_id='$booking_id_array'");
                        while($rltt=mysqli_fetch_array($sqlt,MYSQLI_ASSOC)){
                            $total_adv_payment += $rltt['op_adv_payment'];
                        }
                    }
                        $rlt['op_adv_payment'] = $total_adv_payment;
                        array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Bills' => $result);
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

    public function viewOperatorSelfInvoicesBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $result2 = array();

        $sql = mysqli_query($this->db, "SELECT b.*,o.operator_name,o.beneficiary_name,o.beneficiary_account_no,o.service_tax_number,o.operator_address FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.bill_reference_no='$bill_id'");
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        //$invoice_ids = $result['invoice_ids'];

        $sql2 = mysqli_query($this->db, "SELECT i.*,b.reference_no FROM operator_invoices `i` left join bookings `b` on b.id = i.booking_id WHERE i.bill_id = '$bill_id'");

        while ($rlt = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
            array_push($result2, $rlt);
        }

        if (!mysqli_error($this->db)) {
            $result_s = array('access_token' => $token_id, 'Bill' => $result, 'Invoices' => $result2);
            $success = array('success' => "1", "error" => "", "response" => $result_s);
            $this->response($this->json($success), 200);
        } else {
            $this->sendErrorResponse(mysqli_error($this->db));
        }
    }

    public function billApprovedByTaxivaxiAgent() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $status = $this->_request['status'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query = "UPDATE operator_bills SET bill_status='" . $status . "' WHERE id='$bill_id'";
        $query = mysqli_query($this->db, $sql_query);

        $query22 = "INSERT INTO operator_bills_action_logs(bill_id,action,user_id) VALUES ('" . $bill_id . "','Bill Approved', '" . $admin_id . "')";
        $sql = mysqli_query($this->db, $query22);

        $sql_query2 = "UPDATE operator_invoices SET previous_status=status, op_level_status=3 WHERE bill_id = '$bill_id'";
        $query2 = mysqli_query($this->db, $sql_query2);

        $invoice_id = "";
        $query22 = "INSERT INTO operator_invoices_action_logs(booking_id,level_type,comment,adjustment,amount_payable,action,user_id)"
                . " VALUES ('" . mysqli_insert_id($this->db) . "', 'Level 2', 0, 0, 0, 'Invoice Approved', '" . $admin_id . "')";
        $sql = mysqli_query($this->db, $query22);

        if (!mysqli_error($this->db)) {
            $success = array('success' => "1", "error" => "", "response" => "Success");
            $this->response($this->json($success), 200);
        } else {
            $this->sendErrorResponse(mysqli_error($this->db));
        }
    }

    public function viewOperatorSelfBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $status = $this->_request['status'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $result2 = array();
        
        $sql = mysqli_query($this->db, "SELECT b.*,o.operator_name,o.beneficiary_name,o.beneficiary_account_no,o.service_tax_number,o.operator_address FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.id='$bill_id'");
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $sql2 = mysqli_query($this->db, "SELECT i.*,b.reference_no FROM operator_invoices `i` left join bookings `b` on b.id = i.booking_id WHERE i.system_bill_id = '$bill_id'");

        while ($rlt = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
            array_push($result2, $rlt);
        }

        if (!mysqli_error($this->db)) {
            $result_s = array('access_token' => $token_id, 'Bill' => $result, 'Invoices' => $result2);
            $success = array('success' => "1", "error" => "", "response" => $result_s);
            $this->response($this->json($success), 200);
        } else {
            $this->sendErrorResponse(mysqli_error($this->db));
        }
    }

    public function operatorSelfBillPaymentPay() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $bill_id = $this->_request['bill_id'];
        $voucher_id = $this->_request['voucher_id'];
        $date_of_payment = $this->_request['date_of_payment'];
        $remarks = $this->_request['remarks'];
        $payment_voucher = $this->_request['payment_voucher'];
        $other_documents_1 = $this->_request['other_documents_1'];
        $other_documents_2 = $this->_request['other_documents_2'];
        $bill_amount = $this->_request['bill_amount'];
        $final_amount_pay_paid = $this->_request['final_amount_pay_paid'];
        $balance_amount = $this->_request['balance_amount'];

        if (empty($balance_amount) || $balance_amount == 0.00) {
            $remaining_amount = $bill_amount - $final_amount_pay_paid;
        } else {
            $remaining_amount = $balance_amount - $final_amount_pay_paid;
        }

        try {
            $query = "INSERT INTO operator_bill_payments (bill_id, date_of_payment, remarks, payment_voucher, other_documents_1, other_documents_2, bill_paid_by, paid_amount)"
                    . " VALUES ('$bill_id', '$date_of_payment','$remarks','$payment_voucher','$other_documents_1','$other_documents_2','$admin_id', '$final_amount_pay_paid');";


            $mesg = mysqli_query($this->db, $query);
            $last_insert_id = mysqli_insert_id($this->db);

            if (floor($remaining_amount) <= 0) {
                // value in betwwen 0 and 1  THEN UPDATE TO PAID 
                $query21 = "UPDATE operator_bills SET bill_status = '5',paid_amount = paid_amount + $final_amount_pay_paid,balance_amount= bill_amount - paid_amount,bill_paid_by='$admin_id' WHERE id = '$bill_id';";
                $mesg = mysqli_query($this->db, $query21);

                $last_insert_id = $bill_id;
            } else {
                // value NOT in betwwen 0 and 1  THEN UPDATE TO PARTIAL PAYMENT 
                $query2 = "UPDATE operator_bills SET bill_status = '4',paid_amount = paid_amount +'$final_amount_pay_paid',balance_amount= bill_amount - paid_amount, bill_paid_by='$admin_id' WHERE id = '$bill_id';";
                $mesg = mysqli_query($this->db, $query2);

                $last_insert_id = $bill_id;
            } // else value between 0 and 1 

            $success = array('success' => "1", 'message' => "Bill Payment Added Successfully!!!" . $query21);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllOperatorSelfBillPayments() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        else {
            $operator_id = $this->getOperator($token_id);
            $operator_id = $operator['id'];
        }

        try {
            $query = "SELECT p.*, a.username FROM operator_bill_payments p LEFT JOIN taxivaxi_admins a ON a.id=p.bill_paid_by WHERE p.bill_id = '$bill_id'";
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Payments' => $result);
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

    private function getAllOperatorBillsByOperatorID() {
        $token_id = $this->_request['access_token'];
        $paid_status = intval($this->_request['type']);
        $user_type = $this->_request['user_type'];
        $operator_id = $this->_request['operator_id'];

        try {
            $query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.operator_id='$operator_id'";


            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Bills' => $result);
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

    private function getAllTotalBillPaymentAmountByVendorid() {
        $token_id = $this->_request['access_token'];
        $operator_id = $this->_request['operator_id'];
        $type = $this->_request['type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "select SUM(b.bill_amount) as total_bill_amount, SUM(b.paid_amount) as total_paid_amount, SUM(b.balance_amount) as total_balance_amount from operator_bills `b` where 1 ";
        if (empty($operator_id))
            $query .= "";
        else
            $query = "AND b.operator_id ='$operator_id' ";

        if (!empty($type))
            $query .= " AND b.bill_status=" . $type;

        $query .= " order by b.id desc";
        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'bill_amount' => $result);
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

    private function getAllTotalInvoicePaymentAmountByVendorid() {
        $token_id = $this->_request['access_token'];
        $operator_id = $this->_request['operator_id'];
        $type = $this->_request['type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);


        if (empty($type))
            $query = "select SUM(i.sub_total) as total_amount, SUM(i.tds) as total_tds, SUM(i.tax) as total_tax, SUM(i.base_rate) as total_base_rate operator_invoices `i` where 1 order by i.id desc";
        else
            $query = "select SUM(i.sub_total) as total_amount, SUM(i.tds) as total_tds, SUM(i.tax) as total_tax, SUM(i.base_rate) as total_base_rate from operator_invoices `i` where i.op_level_status ='$type' order by i.id desc";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'bill_amount' => $result);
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

    private function getTaxiBookingAdvancePayment() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $booking_id = $this->_request['booking_id'];
        
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "select ap.*,tb.username,vpv.voucher_reference_no from operator_advance_payments ap 
        left join taxivaxi_admins `tb` ON ap.user_id = tb.id
        INNER JOIN vendor_payment_voucher `vpv` ON vpv.id=ap.voucher_id
        where ap.is_deleted=0 AND ap.booking_id = '$booking_id'";
 
        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Payments' => $result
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
                    'error' => "No Result Found"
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

    private function addOperatorBookingAdvancePayment() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $payment_date = $this->_request['payment_date'];
        $payment_amount = $this->_request['payment_amount'];
        $payment_slip = $this->_request['payment_slip'];
        $comment = $this->_request['comment'];
        $booking_type = $this->_request['booking_type'];
        $type = $this->_request['type'];

        try {
            $query = "INSERT INTO operator_advance_payments (booking_id,booking_type,payment_date,payment_amount,payment_slip,user_id,comment) VALUES ('$booking_id','$booking_type','$payment_date','$payment_amount','$payment_slip', '$auth_id', '$comment')";

            mysqli_query($this->db, $query);

            if(!empty($type)){   
                mysqli_query($this->db,"UPDATE operator_invoices SET advance_paid= COALESCE(advance_paid,0) + $payment_amount where booking_id='$booking_id'");
                mysqli_query($this->db,"UPDATE operator_self_invoices SET advance_paid= COALESCE(advance_paid,0) + $payment_amount, modified_by = '$auth_id' where booking_id='$booking_id'");
            }

            if (!mysqli_error($this->db)) {
                $matrix_id = mysqli_insert_id($this->db);

                $result = array('access_token' => $token_id,'message' => 'Operator Advance Payment Added Successfully!','Pay_id' => $matrix_id);
                $success = array('success' => "1","error" => "","response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db)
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

    private function addOperatorDocument() 
    {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

        $operator_id = mysqli_escape_string($this->db, $this->_request['operator_id']);
        $document_name = mysqli_escape_string($this->db, $this->_request['document_name']);
        $document = $this->_request['document'];
        

        try {
            $query = "INSERT INTO operator_documents (operator_id, document_name, document, added_by) "
                    . "VALUES ('$operator_id','$document_name', '$document','$taxivaxi_user_id')";

            mysqli_query($this->db, $query);

            $doc_id = mysqli_insert_id($this->db);
            if (!$doc_id) {
                $this->sendErrorResponse(mysqli_error($this->db));
            } else {
                $this->sendSuccessResponse('response', array(), "Operator Document Added Successfully", $access_token);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    public function getAllBookingInvoiceDetails(){
        try{
            $access_token = $this->_request['access_token'];
            // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

            $booking_ids = $this->_request['booking_ids'];
            $operator_id = $this->_request['operator_id'];
            $bill_id = $this->_request['bill_id'];
            $event = $this->_request['event'];
            $type = $this->_request['type'];

            if($event=='check_invoice'){
            if(!empty($booking_ids)){
                if (!is_array($booking_ids)) {
                    $booking_ids = [$booking_ids]; 
                }
            $booking_ids_string=implode(' ',$booking_ids);
            $booking_ids_array=explode(',',$booking_ids_string);

            if(!empty($booking_ids_array)){
                foreach($booking_ids_array as $booking_id){
                    mysqli_query($this->db,"UPDATE bookings SET invoice_check_status=1,invoice_check_at=NOW(),modified_by='$taxivaxi_user_id' WHERE id=$booking_id");
                }
            }
            }
            }
    
            $query="SELECT b.reference_no,b.operator_name,b.op_invoice_amount,oi.* ,tt.name `taxi_type_name`,b.is_op_invoice,COALESCE(oap.advance_payment_amount,0) `advance_payment_amount`,c.name `city_name`,osi.pickup_date,ti.extras `client_extras`,osi.is_approved_by_cotrav_admin,uoi.is_op_invoice_change,
            ti.is_created_by_vendor `invoice_is_created_by_vendor`,ti.invoice_approved_by `invoice_approved_by_id`,invoice_approver.username `invoice_approved_by_name` FROM operator_invoices `oi` 
            LEFT JOIN bookings `b` ON b.id=oi.booking_id
            INNER JOIN (SELECT booking_id,MAX(id) `id` FROM invoice GROUP BY booking_id) `ti_latest` ON ti_latest.booking_id=b.id
            INNER JOIN invoice `ti` ON ti.id=ti_latest.id
            LEFT JOIN taxivaxi_admins `invoice_approver` ON invoice_approver.id=ti.invoice_approved_by
            LEFT JOIN (
                SELECT booking_id,SUM(CASE WHEN is_deleted=0 THEN payment_amount ELSE 0 END) `advance_payment_amount`
                FROM operator_advance_payments
                GROUP BY booking_id
            ) `oap` ON oap.booking_id=b.id 
            INNER join cities `c` on b.city_id = c.id 
            INNER join taxi_types tt on b.taxi_type_id = tt.id
            LEFT JOIN (
                SELECT booking_id,MAX(is_op_invoice_change) `is_op_invoice_change`
                FROM unapproved_operator_invoices
                GROUP BY booking_id
            ) `uoi` ON uoi.booking_id=b.id
            INNER JOIN (
                SELECT booking_id,MAX(id) `id`
                FROM operator_self_invoices
                WHERE is_extra_id=0
                GROUP BY booking_id
            ) `osi_latest` ON osi_latest.booking_id=b.id
            INNER JOIN operator_self_invoices `osi` ON osi.id=osi_latest.id
            WHERE b.invoice_check_status='1' AND oi.op_level_status='1' and osi.pickup_date >= '2025-02-01' ";
            if($type=='0'){
                $query.=" AND osi.is_approved_by_cotrav_admin=0 AND uoi.is_op_invoice_change='1' AND osi.is_extra_id=0 ORDER BY DATEDIFF(NOW(), osi.created) DESC";
            }else if($type=='2'){
                $query.=" AND osi.is_approved_by_cotrav_admin=0 AND COALESCE(uoi.is_op_invoice_change,0)='0' AND osi.is_extra_id=0 ORDER BY DATEDIFF(NOW(), osi.created) DESC";
            }else{
              $query.="  AND osi.is_approved_by_cotrav_admin=1 AND osi.is_extra_id=0 ORDER BY DATEDIFF(NOW(), osi.created) DESC";
            }
            
          
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                  
                $booking_id=$rlt['booking_id'];
                $query1="SELECT b.op_invoice_amount,b.invoice_validation_status,oi.* ,b.is_op_invoice,ta.username `modified_by_name` FROM operator_self_invoices `oi` LEFT JOIN bookings `b` ON b.id=oi.booking_id left JOIN taxivaxi_admins `ta` ON oi.modified_by=ta.id WHERE b.id='$booking_id' AND oi.is_extra_id=0 ORDER BY oi.id DESC LIMIT 1";
                $sql1=mysqli_query($this->db,$query1);
                $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC);
                    $rlt['status']=$rlt1['invoice_validation_status'];
                    if($rlt['invoice_validation_status'] == 0){
                        $rlt['status']='Validation Pending';
                    }else if($rlt['invoice_validation_status'] == 1){
                        $rlt['status']='Validation Pending';
                    }else{
                        $rlt['status']='Validate by Taxivaxi';
                    }
                $rlt['recorded_base_package']=$rlt1['recorded_base_package'];
                $rlt['recorded_extra_kms_charge']=$rlt1['recorded_extra_kms_charge'];
                $rlt['recorded_extra_hours_charge']=$rlt1['recorded_extra_hours_charge'];
                $rlt['recorded_driver_allowance']=$rlt1['recorded_driver_allowance'];
                $rlt['recorded_fuel_charge']=$rlt1['recorded_fuel_charge'];
                $rlt['recorded_service_tax']=$rlt1['igst']+$rlt1['cgst']+$rlt1['sgst'];
                $rlt['op_tds']=$rlt1['tds'];
                $rlt['op_adjustment_level_2']=$rlt1['adjustment_level_2'];
                $rlt['bill_amount']=$rlt1['bill_amount'];
                $rlt['operator_bill_date']=$rlt1['operator_bill_date'];
                $rlt['bill_number']=$rlt1['bill_number'];
                $rlt['op_pickup_date']=$rlt1['pickup_date'];
                $rlt['amount_payable_level_2']=$rlt1['amount_payable_level_2'];
                $rlt['modified_by_name']=$rlt1['modified_by_name'];
                $rlt['invoice_created_by'] = intval($rlt['invoice_is_created_by_vendor']) === 1 ? 'Vendor' : 'Cotrav';
                $rlt['invoice_approved_by_name'] = intval($rlt['invoice_approved_by_id']) === 0 || empty($rlt['invoice_approved_by_name'])
                    ? 'NA'
                    : $rlt['invoice_approved_by_name'];
                $rlt['duty_slip_uploaded_days'] = !empty($rlt1['created'])
                    ? (int)floor((time() - strtotime($rlt1['created'])) / 86400)
                    : 0;

                $query2=mysqli_query($this->db,"SELECT * from unapproved_operator_invoices WHERE booking_id='$booking_id'");
                if (mysqli_num_rows($query2) > 0) {
                    $rlt2=mysqli_fetch_array($query2,MYSQLI_ASSOC);
                    $rlt['unapprove_invoice']=$rlt2;
                }
                
                $result[]=$rlt;
            }
            
            $success = array('success' => "1", "error" => "", "operator_invoice_data" => $result);
            $this->response($this->json($success), 200);

        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function getVendorBillValidationDetails(){
        try{
            $access_token = $this->_request['access_token'];
            $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

            $booking_ids = $this->_request['booking_id'];


            foreach($booking_ids_array as $booking_id){
                $query="SELECT * FROM operator_invoices WHERE booking_id='$booking_id'";
                $sql=mysqli_query($this->db,$query);
                while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                    $result[]=$rlt;
                }
            }

            $success = array('success' => "1", "error" => "", "operator_invoice_data" => $result);
            $this->response($this->json($success), 200);

        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function vendorInvoiceCorrectionEmail(){
        try{
            $access_token = $this->_request['access_token'];
            $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

            $booking_id = $this->_request['booking_id'];
            $operator_bill_no = $this->_request['operator_bill_no'];
            $comment = $this->_request['comment'];
            $op_final_amount_payable = $this->_request['op_final_amount_payable'];
            $advance_payment = $this->_request['advance_payment'];
            
            $sql = mysqli_query($this->db, "SELECT oi.base_rate,oi.extra_kms_charge,oi.extra_hours_charge,oi.driver `driver_allowance`,
                                oi.fuel_allowance `f_allowance`,oi.total_ex_tax,oi.extras `op_extras`,oi.tax `op_tax`,oi.tds `op_tds`,
                                oi.adjustment_level_2,oi.advance_paid `op_advance_paid`,oi.sub_total `invoice_amount`,b.op_bill_number,
	                            i.*,ti.taxivaxi_charge,ti.taxivaxi_tax_charge,b.operator_package,b.operator_id,b.tour_type,b.city_id,c.name city_name, b.taxi_type_id, tt.name taxi_type,b.operator_name,
	                            b.reference_no, b.duty_slip , b.booking_date, r.night_rate, tm.name taxi_model_name
	                            from operator_self_invoices i
                                left join invoice `ti` ON ti.booking_id=i.booking_id
	                            left join bookings b on b.id = i.booking_id
	                            left join taxi_models tm on b.taxi_model_id = tm.id
	                            left join cities c on b.city_id = c.id
	                            left join taxi_types tt on b.taxi_type_id = tt.id
                                left join operator_invoices oi on i.id = oi.booking_id
	                            left join operator_rates r on r.package_name = b.operator_package AND r.city_id = b.city_id AND r.taxi_type_id = b.taxi_type_id AND r.tour_type = b.tour_type AND r.operator_id = b.operator_id
	                            where i.booking_id = '$booking_id'");
   
                    $result = array();  
                    if (mysqli_num_rows($sql) > 0) {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                        switch ($rlt['tour_type']) {
                            case '0': {
                                    $rlt['tour_type_name'] = 'Radio';
                                    break;
                                }
                            case '1': {
                                    $rlt['tour_type_name'] = 'Local';
                                    break;
                                }
                            case '2': {
                                    $rlt['tour_type_name'] = 'Outstation';
                                    break;
                                }
                        }

                        if(empty($this->_request['base_fare']))
                            $op_base_rate=$rlt['recorded_base_package'];
                        else
                            $op_base_rate=$this->_request['base_fare'];

                        if(empty($this->_request['tax']))
                            $op_tax=$rlt['basic_service_tax'];
                        else
                            $op_tax=$this->_request['tax'];

                        if(empty($this->_request['extra_kms_charge']))
                            $op_extra_kms_charge=$rlt['recorded_extra_kms_charge'];
                        else
                            $op_extra_kms_charge=$this->_request['extra_kms_charge'];

                        if(empty($this->_request['extra_hour_charge']))
                            $op_extra_hour_charge=$rlt['recorded_extra_hours_charge'];
                        else
                            $op_extra_hour_charge=$this->_request['extra_hour_charge'];

                        if(empty($this->_request['driver']))
                            $op_driver=$rlt['recorded_driver_allowance'];
                        else
                            $op_driver=$this->_request['driver'];

                        if(empty($this->_request['extras']))
                            $op_extras=$rlt['op_extras'];
                        else
                            $op_extras=$this->_request['extras'];
                        
                        if(empty($this->_request['tds']))
                            $op_tds=$rlt['tds'];
                        else
                            $op_tds=$this->_request['tds'];

                        if(empty($this->_request['recorded_fuel_charge']))
                            $op_fuel_charges=$rlt['recorded_fuel_charge'];
                        else
                            $op_fuel_charges=$this->_request['fuel_charges'];


                        $result[] = [
                            'Booking Id' => $rlt['reference_no'],
                            'Operator Name' => $rlt['operator_name'],
                            'City' => $rlt['city_name'],
                            'Operator Bill Id' => $rlt['op_bill_number'],
                            'Tour Type' => $rlt['tour_type_name'],
                            'Base Amount' => $rlt['base_rate'],
                            'Extra KMS Charge' => $rlt['extra_kms_charge'],
                            'Extra Hours Charge' => $rlt['extra_hours_charge'],
                            'Driver Allowance' => $rlt['driver_allowance'],
                            'Fuel Allowance' => $rlt['f_allowance'],
                            'Total Excluding Tax' => $rlt['total_ex_tax'],
                            'Extras' => $rlt['op_extras'],
                            'Tax' => $rlt['op_tax'],
                            'TDS' => $rlt['op_tds'],
                            'Adjustment' => $rlt['adjustment_level_2'],
                            'Advance Payment' => $rlt['op_advance_paid'],
                            'Invoice Amount' => $rlt['invoice_amount'],
                            ''=> '',
                            'Vendor Base Amount'=>$op_base_rate,
                            'Vendor Extra KMS Charge'=>$op_extra_kms_charge,
                            'Vendor Extra Hours Charge'=>$op_extra_hour_charge,
                            'Vendor Driver Allowance'=>$op_driver,
                            'Vendor Fuel Allowance'=>$op_fuel_charges,
                            'Vendor Total Excluding Tax'=>$op_base_rate + $op_driver + $op_extra_kms_charge + $op_extra_hour_charge + $op_fuel_charges,
                            'Vendor Extras'=>$op_extras,
                            'Vendor Tax'=>$op_tax,
                            'Vendor TDS'=>$rlt['tds'],
                            'Vendor Invoice Amt.'=>$op_final_amount_payable,
                            'Remarks'=>$comment
                        ];
                    }
                    
                    
                $rlt['booking_id']= $rlt['reference_no'];
                $rlt['op_bill_no']=$rlt['op_bill_number'];
                $rlt['base_amount']=$rlt['base_rate'];
                $rlt['op_base_rate']=$op_base_rate;
                $rlt['extra_hour_charge']=$rlt['extra_hours_charge'];
                $rlt['op_extra_hour_charge']=$op_extra_hour_charge;
                $rlt['driver']=$rlt['driver_allowance'];
                $rlt['op_driver']=$op_driver;
                $rlt['op_extra_kms_charge']=$op_extra_kms_charge;

            $res = generatexlsxResponseForOpCorrection($taxivaxi_user_id, $result);

            $mail_body = operatorInvoiceCorrectionSendEmail($rlt);
            $this->sendAsyncEmail("sendEmail","sonali.magar@taxivaxi.com", 'Invoice Discrepancy', $mail_body,"", "bookings@cotrav.co","","",$res);
           
            $query="update bookings SET op_invoice_comment_by_taxivaxi='$comment',invoice_validation_status='1',modified_by='$taxivaxi_user_id' where id='$booking_id'";
            mysqli_query($this->db,$query);

            mysqli_query($this->db,"INSERT INTO operator_invoice_correction_details(booking_id,extra_hour_charge,extra_kms_charge,driver,tax,advance_payment,final_amount_payable,tds,fuel_charges) VALUES('$booking_id','$op_extra_hour_charge','$op_extra_kms_charge','$op_driver','$op_tax','$advance_payment','$op_final_amount_payable','$op_tds','$op_fuel_charges')");
            
            $success = array('success' => "1", "error" => "", "response" => 'Email send successfully to operator.');
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        } 
    }

    private function approveOperatorSelfInvoiceDetails()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];
        $booking_id = $this->_request['booking_id'];
        $operator_bill_no = $this->_request['operator_bill_no'];
        $comment = $this->_request['comment'];
        // $op_final_bill_amount = $this->_request['op_final_bill_amount'];
        $tax = floatval($this->_request['tax']);
        $extras = floatval($this->_request['extras']);
        $driver = floatval($this->_request['driver']);
        $base_fare = floatval($this->_request['base_fare']);
        $extra_kms_charge = floatval($this->_request['extra_kms_charge']);
        $extra_hour_charge = floatval($this->_request['extra_hour_charge']);
        $fuel_charges = floatval($this->_request['fuel_charges']);
        $tds = $this->_request['tds'];
        $advance_payment = $this->_request['advance_payment'];
        $total_ex_tax = $base_fare + $extra_kms_charge + $extra_hour_charge + $fuel_charges + $driver + $extras;
        $sub_total = $this->_request['sub_total'];
        $op_final_bill_amount=$total_ex_tax+$tax;
        // $total_ex_tax = $this->_request['total_ex_tax'];
     
        
        $adjustment = $this->_request['adjustment'];
        $adjustment_comment_for_vendor = $this->_request['adjustment_comment_for_vendor'];
         $gross_advance_amount = $this->_request['gross_advance_amount'];
        
        try {
               
            $query1 = "SELECT id FROM approve_operator_invoice_details WHERE booking_id = '$booking_id'";
            $sql1=mysqli_query($this->db, $query1);
            if (mysqli_num_rows($sql1) > 0) {
                 $response = array('success' => "0", 'error' => "This booking is already approved. Contact the system admin for corrections.");
                    $this->response($this->json($response), 200);
            }else{
                 mysqli_begin_transaction($this->db);
                 $query = "UPDATE operator_invoices SET op_level_status=2 WHERE booking_id='$booking_id'";
                 mysqli_query($this->db, $query);
                 if (mysqli_error($this->db)) {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                 }

                mysqli_query($this->db,"INSERT INTO approve_operator_invoice_details(booking_id,extra_hour_charge,extra_kms_charge,driver,tax,advance_payment,final_bill_amount,tds,fuel_charges,base_rate,total_ex_tax,sub_total,extras,adjustment,modified_by,gross_advance_amount) VALUES('$booking_id','$extra_hour_charge','$extra_kms_charge','$driver','$tax','$advance_payment','$op_final_bill_amount','$tds','$fuel_charges','$base_fare','$total_ex_tax','$sub_total','$extras','$adjustment','$admin_id','$gross_advance_amount')");
                mysqli_commit($this->db);
                
                if(!empty($comment)){
                    mysqli_query($this->db,"UPDATE operator_self_invoices set comment_level_2='$comment', modified_by = '$admin_id' where booking_id='$booking_id'");
                }
                
                if(!empty($adjustment_comment_for_vendor)){
                    mysqli_query($this->db,"UPDATE operator_self_invoices set adjustment_comment_for_vendor='$adjustment_comment_for_vendor', modified_by = '$admin_id' where booking_id='$booking_id'");
                }
                
                if (! mysqli_error($this->db)) {
                    $response = array('message' => 'Operator Invoice updated successfully');

                    $success = array( 'success' => "1", "error" => "", "response" => $response);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
             mysqli_rollback($this->db);
            $response = array( 'success' => "0", 'error' => $e->getMessage() );
            $this->response($this->json($response), 200);
        }
    }
    
    private function approveOperatorInvoices()
    {
        try {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_ids = $this->_request['booking_ids'];
        $booking_ids_string = implode(',', $booking_ids);  
        $booking_ids_array = explode(',', $booking_ids_string);  

        $responses = [];

        foreach ($booking_ids_array as $booking_id) {
            $query1 = "UPDATE operator_invoices SET op_level_status=3 WHERE booking_id='$booking_id'";
        
            $sql1 = mysqli_query($this->db, $query1);
        
            if (!mysqli_error($this->db)) {
                // Add success message for each booking ID
                $responses[] = array('booking_id' => $booking_id, 'message' => 'Invoice approved successfully');
            } else {
                // Add error message for each booking ID if the query fails
                $responses[] = array('booking_id' => $booking_id, 'error' => mysqli_error($this->db));
            }
        }
        
        // After the loop, send the response with all results
        $success = array('success' => "1", 'error' => "", 'response' => $responses);
        $this->response($this->json($success), 200);
   
        } catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage() );
            $this->response($this->json($response), 200);
        }
    }

    private function rejectOperatorInvoices()
    {
        try {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_ids = $this->_request['booking_ids'];
        $booking_ids_string=implode(' ',$booking_ids);
        $booking_ids_array=explode(' ',$booking_ids_string);
        $level_2_reject_reason = $this->_request['level_2_reject_reason'];

        foreach($booking_ids_array as $booking_id){
            $query1 = "UPDATE operator_invoices SET op_level_status=1, level_2_reject_reason='$level_2_reject_reason' WHERE booking_id='$booking_id'";
            $sql1 = mysqli_query($this->db, $query1);
             mysqli_query($this->db, "DELETE from approve_operator_invoice_details where booking_id='$booking_id'");
        }
            $response = array('message' => 'Invoice reject successfully');
            $success = array( 'success' => "1", "error" => "", "response" => $response);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage() );
            $this->response($this->json($response), 200);
        }
    }


    private function getOperatorAllSelfInvoicesBills() {
        $token_id = $this->_request['access_token'];
        $paid_status = intval($this->_request['type']);
        $user_type = $this->_request['user_type'];

        if ($user_type == 'taxivaxi')
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        else {
            $operator = $this->getOperator($token_id);
            $operator_id = $operator['id'];
        }

        try {
            $query = '';
            if ($user_type == 'operator') { 
                $query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.bill_status='$paid_status' and b.operator_id='$operator_id'";
            } elseif ($user_type == 'taxivaxi') {
                $query = "SELECT b.*,o.operator_name FROM operator_bills `b` left join operators `o` on b.operator_id = o.id WHERE b.bill_status = '$paid_status'";
            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Bills' => $result);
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

    private function generateOperatorBill() {
        try{
        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $invoice_ids_array = $this->_request['invoice_ids'];
        $booking_ids_array = $this->_request['booking_ids'];
        // $bill_receipt = $this->_request['bill_receipt'];
        $invoice_count = count($this->_request['invoice_ids']);  
        $invoice_ids= implode(', ',$invoice_ids_array);
        $booking_ids= implode(', ',$booking_ids_array);

        $bk_id = $booking_ids_array[0];

        $sql_query3 = "SELECT b.operator_id FROM bookings `b` WHERE b.id='$bk_id' LIMIT 1";
        $sql3 = mysqli_query($this->db, $sql_query3);
        $result = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $operator_id = $result['operator_id'];

        $sql_query2 = "SELECT SUM(tds) AS `tds`,SUM(sub_total) `bill_amount`,SUM(tax) `service_tax_paid` FROM operator_invoices WHERE id IN(".$invoice_ids.")";
        $sql = mysqli_query($this->db, $sql_query2);
        $result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
        $tds = round($result['tds'],2); 
        $bill_amount = round($result['bill_amount'],2); 
        $service_tax_paid = round($result['service_tax_paid'],2); 

        mysqli_query($this->db, "INSERT INTO operator_bills(invoice_ids, booking_ids, bill_amount, operator_id, bill_receipt, service_tax_paid, tds, invoice_count,bill_status) VALUES ('$invoice_ids', '$booking_ids', '$bill_amount', '$operator_id','$bill_receipt','$service_tax','$tds',$invoice_count,'3')");
        $bill_id = (string) mysqli_insert_id($this->db);
        $b_id = intval($bill_id);
   
        if (!$bill_ref_no)
            $bill_ref_no = "OPBILL" . str_pad($b_id, 4, "0", STR_PAD_LEFT);

        $sql_query = "UPDATE operator_bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $sql_query1 = "UPDATE operator_invoices SET previous_status=status, status=4, is_billed=1,system_bill_id='" . $bill_id . "' WHERE id IN(" . $invoice_ids . ")";
        mysqli_query($this->db, $sql_query1);        

        $success = array('success' => "1", "error" => "", "bill_id" => $b_id);
        $this->response($this->json($success), 200);
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200); 
        }
    }

    private function downloadOperatorBillReport() {
        try {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $bill_type = $this->_request['bill_type'];

        if (empty($bill_type))
            $bill_type = "3";

        $query = "SELECT b.id `booking_id`,b.reference_no, bill.*,obp.date_of_payment
	                from bookings `b`
	                inner join user_bookings `ub` on ub.booking_id = b.id
	                inner join operator_invoices `i` on b.id = i.booking_id
	                inner join operator_bills `bill` on i.system_bill_id = bill.id
                    left join operator_bill_payments `obp` ON obp.bill_id=bill.id
	                where bill.bill_status ='$bill_type' group by bill.id";

        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rlt2['Bill ID'] = $rlt['id'];
            $rlt2['Operator ID'] = $rlt['operator_id'];
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $rlt2['Operator Name'] = $rlt['operator_name'];
            $rlt2['No. of Invoice'] = $rlt['invoice_count'];
            $rlt2['No. of Bookings'] = $rlt['booking_count'];
            $rlt2['Service tax Paid'] = $rlt['service_tax_paid'];
            $rlt2['Invoice Ids'] = $rlt['invoice_ids'];
            $rlt2['Bookings Ids'] = $rlt['booking_ids'];
            $rlt2['Bill Amount'] = $rlt['bill_amount'];
            $rlt2['Paid Amount'] = $rlt['paid_amount'];
            $rlt2['Balance Amount'] = $rlt['balance_amount'];
            $rlt2['is_paid'] = $rlt['is_paid'];
            $rlt2['Payment Amount'] = $rlt['payment_amount'];
            $rlt2['TDS'] = $rlt['tds'];
            $rlt2['Advance Paid'] = $rlt['advance_paid'];

            if($rlt['bill_status'] == '3')
            $rlt2['Bill Status'] = 'Pending for Payment';
            elseif($rlt['bill_status'] == '4')
            $rlt2['Bill Status'] = 'Partial Payment';
            elseif($rlt['bill_status'] == '5')
            $rlt2['Bill Status'] = 'Paid';
            if($rlt['date_of_payment'] != '')
            $rlt2['Payment Date'] = date("d M Y", strtotime($rlt['date_of_payment']));

            array_push($result, $rlt2);
        }        
            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'ReportData' => $result);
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

    private function getInvoiceCountByBillId(){
        try {
            $token_id = $this->_request['access_token'];
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
            $bill_id = $this->_request['bill_id'];
            $op_id = $this->_request['op_id'];
            $bill_date = $this->_request['bill_date'];
            
            $query = "SELECT 
                    GROUP_CONCAT(b.id) AS booking_ids, 
                    COUNT(b.id) AS booking_id_count
                    FROM bookings AS b LEFT JOIN user_bookings AS ub ON ub.booking_id = b.id 
                    LEFT JOIN operator_invoices AS i ON b.id = i.booking_id 
                    LEFT JOIN operator_self_invoices AS osi ON b.id = osi.booking_id 
                    LEFT JOIN users AS u ON ub.user_id = u.id 
                    LEFT JOIN admins AS a ON b.admin_id = a.id 
                    LEFT JOIN cities AS c ON b.city_id = c.id 
                    LEFT JOIN taxi_types AS tt ON b.taxi_type_id = tt.id 
                    LEFT JOIN taxi_models AS tm ON b.taxi_model_id = tm.id 
                    LEFT JOIN operator_bills AS bill ON i.bill_id = bill.id WHERE i.op_level_status = '1' AND i.bill_id != '' AND i.bill_id != 'NA' AND b.invoice_check_status = 0 
                    AND i.bill_id='$bill_id' AND b.operator_id='$op_id' AND osi.operator_bill_date='$bill_date' GROUP BY i.bill_id;";
    
                $sql = mysqli_query($this->db, $query);
        
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                $success = array('success' => "1", "error" => "", "response" => $rlt);
                $this->response($this->json($success), 200);
            } catch (Exception $e) {
                $response = array('success' => "0", 'error' => $e->getMessage());
                $this->response($this->json($response), 200);
            }
    }

    public function invoiceNotSelectReasonSave(){
        try {
            $token_id = $this->_request['access_token'];
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
            $booking_ids = $this->_request['booking_ids'];
            $reason = $this->_request['reason'];

            mysqli_query($this->db,"INSERT INTO booking_invoice_not_check_reason(bookings_ids,reason,modified_by) VALUES('$booking_ids','$reason','$auth_id')");

            $success = array('success' => "1", "error" => "", "response" => "Reason save successfully.");
            $this->response($this->json($success), 200);

        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function editOperatorInvoices()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        // Invoice audit triggers record the admin acting through this API.
        $audit_user = mysqli_real_escape_string($this->db, (string) $admin_id);
        if (!mysqli_query($this->db, "SET @app_user = '$audit_user'")) {
            $response = array('success' => "0", 'error' => "Unable to initialize invoice audit logging");
            $this->response($this->json($response), 500);
        }

        $invoice_id = $this->_request['invoice_id'];
        $tour_type = $this->_request['tour_type'];
        $package_name = $this->_request['package_name'];
        $rate_id = $this->_request['rate_id'];

        $pickup_date = $this->_request['pickup_date'];
        $pickup_time = $this->_request['pickup_time'];
        $drop_date = $this->_request['drop_date'];
        $drop_time = $this->_request['drop_time'];
        $days_done = floatval($this->_request['days_done']);
        $hours_done = floatval($this->_request['hours_done']);
        $allowed_hrs = floatval($this->_request['allowed_hrs']);
        $extra_hours = floatval($this->_request['extra_hours']);
        $hour_rate = floatval($this->_request['hour_rate']);
        $extra_hours_charge = floatval($this->_request['extra_hours_charge']);

        $start_km = floatval($this->_request['start_km']);
        $end_km = floatval($this->_request['end_km']);
        $kms_done = floatval($this->_request['kms_done']);
        $allowed_kms = floatval($this->_request['allowed_kms']);
        $extra_kms = floatval($this->_request['extra_kms']);
        $km_rate = floatval($this->_request['km_rate']);
        $extra_kms_charge = floatval($this->_request['extra_kms_charge']);

        $extras = floatval($this->_request['extras']);
        $driver = floatval($this->_request['driver']);
        $base_rate = floatval($this->_request['base_rate']);
        $total_ex_tax = floatval($this->_request['total_ex_tax']);
        $tax_rate = floatval($this->_request['tax_rate']);
        $tax = floatval($this->_request['tax']);
        $sub_total = floatval($this->_request['sub_total']);
        $comment = $this->_request['comment'];
        $fuel_charges = $this->_request['fuel_charges'];

        $op_invoice_id = $this->_request['op_invoice_id'];
        $op_base_rate = floatval($this->_request['op_base_rate']);
        $op_total_ex_tax = floatval($this->_request['op_total_ex_tax']);
        
        $op_sub_total = floatval($this->_request['op_sub_total']);
        $op_driver = floatval($this->_request['op_driver']);
        $op_extra_kms_charge = floatval($this->_request['op_extra_kms_charge']);
        $op_extra_hours_charge = floatval($this->_request['op_extra_hours_charge']);

        $op_comment= $this->_request['op_comment'];
        $op_fuel_charges= $this->_request['op_fuel_charges'];
        $op_extras= $this->_request['op_extras'];
        $booking_id= $this->_request['booking_id'];
        $bill_id= $this->_request['bill_id'];
        $op_bill_id= $this->_request['op_bill_id'];
        
        $op_tax_igst = floatval($this->_request['op_tax_igst']);
        $op_tax_cgst = floatval($this->_request['op_tax_cgst']);
        $op_tax_sgst = floatval($this->_request['op_tax_sgst']);
        $op_bill_amount = floatval($this->_request['op_bill_amount']);
        $op_adjustment = floatval($this->_request['op_adjustment']);
        $op_comment_level_2 = $this->_request['op_comment_level_2'];
        $op_bill_date = $this->_request['op_bill_date'];
        $is_op_invoice_change = $this->_request['is_op_invoice_change'];

            try {
                $query = '';
                if($admin_id == 7 ){
                if ($tour_type == '1')
                $query = "UPDATE operator_invoices SET rate_id='$rate_id',package_name='$package_name',
				pickup_date='$pickup_date',pickup_time='$pickup_time',
				drop_date='$drop_date',drop_time='$drop_time',days_done='$days_done',hours_done='$hours_done',allowed_hrs='$allowed_hrs',
				extra_hours='$extra_hours',hour_rate='$hour_rate',extra_hours_charge='$extra_hours_charge',
				start_km='$start_km',end_km='$end_km',kms_done='$kms_done',allowed_kms='$allowed_kms',
				extra_kms='$extra_kms',km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',
				extras='$op_extras',driver='$driver',base_rate='$base_rate',total_ex_tax='$total_ex_tax',
				tax_rate='$tax_rate',tax='$tax',fuel_allowance='$fuel_charges',
				sub_total='$sub_total',payable_amount='$sub_total',comment='$comment',bill_id='$bill_id',modified_by='$admin_id' where id='$invoice_id'";
                else
                $query = "UPDATE operator_invoices SET rate_id='$rate_id',package_name='$package_name',
				pickup_date='$pickup_date',pickup_time='$pickup_time',
				drop_date='$drop_date',drop_time='$drop_time',days_done='$days_done',hours_done='$hours_done',
				start_km='$start_km',end_km='$end_km',kms_done='$kms_done',allowed_kms='$allowed_kms',
				extra_kms='$extra_kms',km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',fuel_allowance='$fuel_charges',
				extras='$op_extras',driver='$driver',base_rate='$base_rate',total_ex_tax='$total_ex_tax',
				tax_rate='$tax_rate',tax='$tax',
				sub_total='$sub_total',payable_amount='$sub_total',comment='$comment',bill_id='$bill_id',modified_by='$admin_id' where id='$invoice_id'";

                mysqli_query($this->db, $query);

                mysqli_query($this->db, "UPDATE invoice set extras = '$extras' where booking_id = '$booking_id'");
  
                if (!mysqli_error($this->db)) {

                    mysqli_query($this->db, "UPDATE operator_self_invoices SET pickup_date='$pickup_date',drop_date='$drop_date',pickup_time='$pickup_time',drop_time='$drop_time',recorded_extra_hours_charge='$op_extra_hours_charge',recorded_extra_kms_charge='$op_extra_kms_charge', recorded_driver_allowance='$op_driver',recorded_base_package='$op_base_rate',igst='$op_tax_igst',is_bill_id_available='1',
                    amount_payable_level_2='$op_sub_total', final_payment_amount='$op_sub_total',operator_comment='$op_comment',recorded_fuel_charge='$op_fuel_charges', modified_by='$admin_id',total_ex_tax='$op_total_ex_tax',bill_number='$op_bill_id',cgst='$op_tax_cgst',sgst='$op_tax_sgst',adjustment_level_2='$op_adjustment',comment_level_2='$op_comment_level_2',operator_bill_date='$op_bill_date',bill_amount='$op_bill_amount' where id='$op_invoice_id'");
     
                    mysqli_query($this->db, "UPDATE bookings set op_invoice_amount = '$sub_total', operator_package = '$package_name',modified_by='$admin_id' where op_invoice_id = '$invoice_id'");

                    $response = array( 'message' => 'Operator Invoice updated successfully' );
                    $success = array( 'success' => "1", "error" => "", "response" => $response );
                    $this->response($this->json($success), 200);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }
                }else{
                    $sqll=mysqli_query($this->db,"SELECT osi.is_bill_id_available,b.invoice_check_status from operator_self_invoices `osi` INNER JOIN bookings `b` ON osi.booking_id=b.id where osi.id='$op_invoice_id'");
                    $rltl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);
                    $is_bill_id_available=$rltl['is_bill_id_available'];
                    $invoice_check_status=$rltl['invoice_check_status'];
                       
                    if($is_bill_id_available == 1 && $invoice_check_status == 1){
                        // Both invoice cant be edit becuase if change both then comes conflict.As per ankit sir we can update only one invoice at once not both
                        $sqlu=mysqli_query($this->db,"SELECT is_op_invoice_change from unapproved_operator_invoices where booking_id='$booking_id'");
                        if (mysqli_num_rows($sqlu) > 0) {
                        $rltu = mysqli_fetch_array($sqlu, MYSQLI_ASSOC);
                            $is_op_invoice_change=$rltu['is_op_invoice_change'];
                            if($is_op_invoice_change==1){
                                $response = array('success' => "0",'error' => "Operator Invoice update against this booking. Please approve or reject this first & then edit.");
                                $this->response($this->json($response), 200);
                            }else{
                                $response = array('success' => "0",'error' => "System Invoice update against this booking. Please approve or reject this first & then edit.");
                                $this->response($this->json($response), 200);
                            }
                        }
                    
                        mysqli_query($this->db,"INSERT INTO unapproved_operator_invoices(booking_id,base_rate,extra_hours_charge,extra_kms_charge,driver,fuel_allowance,extras,total_ex_tax,tax,sub_total,
                        recorded_base_package,recorded_extra_hours_charge,recorded_extra_kms_charge,recorded_driver_allowance,igst,cgst,sgst,amount_payable_level_2,recorded_fuel_charge,op_total_ex_tax,adjustment_level_2,operator_bill_date,bill_amount,op_extras,bill_number,is_op_invoice_change,op_comment_level_2,comment,op_comment) values(
                       '$booking_id','$base_rate','$extra_hours_charge','$extra_kms_charge','$driver','$fuel_charges','$extras','$total_ex_tax','$tax','$sub_total','$op_base_rate',
                       '$op_extra_hours_charge','$op_extra_kms_charge','$op_driver','$op_tax_igst','$op_tax_cgst','$op_tax_sgst','$op_sub_total','$op_fuel_charges','$op_total_ex_tax','$op_adjustment','$op_bill_date','$op_bill_amount','$op_extras','$op_bill_id','$is_op_invoice_change','$op_comment_level_2','$comment','$op_comment')");
                       
                        mysqli_query($this->db, "UPDATE operator_self_invoices SET is_approved_by_cotrav_admin='0',modified_by='$admin_id' where id='$op_invoice_id'");
                        $response = array( 'message' => 'Operator Invoice updated successfully' );
                        $success = array( 'success' => "1", "error" => "", "response" => $response );
                        $this->response($this->json($success), 200);
                    }else{
                        // If edit from operator invoices not received section then auto approve no need to show in unapprove section
                          if ($tour_type == '1')
                            $query = "UPDATE operator_invoices SET rate_id='$rate_id',package_name='$package_name',
            				pickup_date='$pickup_date',pickup_time='$pickup_time',
            				drop_date='$drop_date',drop_time='$drop_time',days_done='$days_done',hours_done='$hours_done',allowed_hrs='$allowed_hrs',
            				extra_hours='$extra_hours',hour_rate='$hour_rate',extra_hours_charge='$extra_hours_charge',
            				start_km='$start_km',end_km='$end_km',kms_done='$kms_done',allowed_kms='$allowed_kms',
            				extra_kms='$extra_kms',km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',
            				extras='$op_extras',driver='$driver',base_rate='$base_rate',total_ex_tax='$total_ex_tax',
            				tax_rate='$tax_rate',tax='$tax',fuel_allowance='$fuel_charges',
            				sub_total='$sub_total',payable_amount='$sub_total',comment='$comment',bill_id='$bill_id',modified_by='$admin_id' where id='$invoice_id'";
                            else
                            $query = "UPDATE operator_invoices SET rate_id='$rate_id',package_name='$package_name',
            				pickup_date='$pickup_date',pickup_time='$pickup_time',
            				drop_date='$drop_date',drop_time='$drop_time',days_done='$days_done',hours_done='$hours_done',
            				start_km='$start_km',end_km='$end_km',kms_done='$kms_done',allowed_kms='$allowed_kms',
            				extra_kms='$extra_kms',km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',fuel_allowance='$fuel_charges',
            				extras='$op_extras',driver='$driver',base_rate='$base_rate',total_ex_tax='$total_ex_tax',
            				tax_rate='$tax_rate',tax='$tax',
            				sub_total='$sub_total',payable_amount='$sub_total',comment='$comment',bill_id='$bill_id',modified_by='$admin_id' where id='$invoice_id'";
            
                            mysqli_query($this->db, $query);
            
                            mysqli_query($this->db, "UPDATE invoice set extras = '$extras' where booking_id = '$booking_id'");
              
                            if (!mysqli_error($this->db)) {
            
                                mysqli_query($this->db, "UPDATE operator_self_invoices SET pickup_date='$pickup_date',drop_date='$drop_date',pickup_time='$pickup_time',drop_time='$drop_time',recorded_extra_hours_charge='$op_extra_hours_charge',recorded_extra_kms_charge='$op_extra_kms_charge', recorded_driver_allowance='$op_driver',recorded_base_package='$op_base_rate',igst='$op_tax_igst',is_bill_id_available='1',
                                amount_payable_level_2='$op_sub_total', final_payment_amount='$op_sub_total',operator_comment='$op_comment',recorded_fuel_charge='$op_fuel_charges', modified_by='$admin_id',total_ex_tax='$op_total_ex_tax',bill_number='$op_bill_id',cgst='$op_tax_cgst',sgst='$op_tax_sgst',adjustment_level_2='$op_adjustment',comment_level_2='$op_comment_level_2',operator_bill_date='$op_bill_date',bill_amount='$op_bill_amount' where id='$op_invoice_id'");
                 
                                mysqli_query($this->db, "UPDATE bookings set op_invoice_amount = '$sub_total', operator_package = '$package_name',modified_by='$admin_id' where op_invoice_id = '$invoice_id'");
            
                                $response = array( 'message' => 'Operator Invoice updated successfully' );
                                $success = array( 'success' => "1", "error" => "", "response" => $response );
                                $this->response($this->json($success), 200);
                            } else {
                                $response = array(
                                    'success' => "0",
                                    'error' => mysqli_error($this->db)
                                );
                                $this->response($this->json($response), 200);
                                }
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
    
    private function getAllBookingAdvancePayments() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "SELECT tb.username,b.reference_no,vpv.id `voucher_id`,oap.* FROM operator_advance_payments `oap` INNER JOIN bookings `b` ON b.id=oap.booking_id left join taxivaxi_admins `tb` ON oap.user_id = tb.id INNER JOIN vendor_payment_voucher `vpv` ON b.voucher_id= vpv.id WHERE b.is_advance_voucher_created AND oap.is_paid=1 AND vpv.payment_type=1 AND vpv.service_type='Taxi' AND oap.booking_type=1 AND vpv.voucher_status !='2'";

        try {
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Payments' => $result);
                $success = array('success' => "1","error" => "","response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0",'error' => $query);
                $this->response($this->json($response), 200);
            }

        } catch (Exception $e) {
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function uploadBookingAdvancePayments(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $data_array = $this->_request['data_array'];
            $failed_bookings = [];
            
            foreach($data_array as $data){
                $sql=mysqli_query($this->db,"SELECT id,operator_id from bookings where reference_no='" . $data[0] . "'");
                
                if(mysqli_num_rows($sql)>0){
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    if($rlt['operator_id']>0){
                    $booking_id=$rlt['id'];
                    $date = $data[2];

                    $dateObject = DateTime::createFromFormat('d/m/Y', $date);  
                    if ($dateObject !== false) {
                        $payment_date = $dateObject->format('Y-m-d');
                    } else {
                        $payment_date = '0000-00-00';
                    }

                    mysqli_query($this->db,"INSERT INTO operator_advance_payments(booking_id,booking_type,payment_amount,payment_date,user_id,comment) VALUES($booking_id,'1','" . $data[1] . "','$payment_date',$admin_id,'" . $data[3] . "')");
                    }else{
                        $failed_bookings[] = $data[0];
                    }
                }else{
                      $failed_bookings[] = $data[0];
                }
            }
            
            if (count($failed_bookings) > 0) {
                $response = array('success' => "0", 'error' => "Operator not assigned for the following booking(s): " . implode(", ", $failed_bookings));
            } else {
                $response = array('success' => "1",'error' => "",'response' => "Advance payment data recorded successfully for all bookings.");
            }
    
            $this->response($this->json($response), 200);
        
            
        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getInvoiceDetailsByBookingId(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $booking_ids=$this->_request['booking_ids'];
            $operator_id=intval($this->_request['operator_id']);
            $rlt = array(
                'operator_id' => $operator_id,
                'total_ex_tax' => 0,
                'total_tax' => 0,
                'advance_payment' => 0,
                'gross_advance_amount' => 0,
                'final_bill_amount' => 0,
                'extras' => 0,
                'adjustment' => 0,
                'qr_code' => ''
            );

            foreach($booking_ids as $booking_id){
                $booking_id = intval($booking_id);
                if ($booking_id <= 0) {
                    continue;
                }

                $query = "SELECT
                        b.operator_id,
                        COALESCE(aoi.total_ex_tax, 0) AS total_ex_tax,
                        COALESCE(aoi.tax, 0) AS tax,
                        COALESCE(oap.total_advance_payment, 0) AS total_advance_payment,
                        COALESCE(oap.total_gross_advance_amount, 0) AS total_gross_advance_amount,
                        COALESCE(aoi.final_bill_amount, 0) AS final_bill_amount,
                        COALESCE(aoi.extras, 0) AS extras,
                        COALESCE(aoi.adjustment, 0) AS adjustment
                    FROM bookings b
                    INNER JOIN (SELECT DISTINCT booking_id FROM operator_invoices) oi ON oi.booking_id = b.id
                    INNER JOIN (SELECT DISTINCT booking_id FROM operator_self_invoices) osi ON osi.booking_id = b.id
                    INNER JOIN approve_operator_invoice_details aoi ON aoi.booking_id = b.id
                    LEFT JOIN (
                        SELECT
                            booking_id,
                            SUM(payment_amount) AS total_advance_payment,
                            SUM(CASE WHEN gross_advance_amount > 0 THEN gross_advance_amount ELSE payment_amount END) AS total_gross_advance_amount
                        FROM operator_advance_payments
                        WHERE is_deleted = 0
                        GROUP BY booking_id
                    ) oap ON oap.booking_id = b.id
                    WHERE b.id = '$booking_id'
                    LIMIT 1";
                
                $sql = mysqli_query($this->db, $query);
                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $rlt['operator_id'] = $result['operator_id'];
                    $rlt['total_ex_tax'] += floatval($result['total_ex_tax']);
                    $rlt['total_tax'] += floatval($result['tax']);
                    $rlt['advance_payment'] += floatval($result['total_advance_payment']);
                    $rlt['gross_advance_amount'] += floatval($result['total_gross_advance_amount']);
                    $rlt['final_bill_amount'] += floatval($result['final_bill_amount']);
                    $rlt['extras'] += floatval($result['extras']);
                    $rlt['adjustment'] += floatval($result['adjustment']);
                     
                    $sql_a = mysqli_query($this->db, "SELECT * FROM operator_accounts where operator_id = '$operator_id' ORDER BY created desc LIMIT 1");
                    $rlt_a = mysqli_fetch_array($sql_a, MYSQLI_ASSOC);
                    $rlt['qr_code'] = isset($rlt_a['qr_code']) ? $rlt_a['qr_code'] : '';

                }else{
                    $response = array('success' => "0",'error' => "data not fetch");
                    $this->response($this->json($response), 200);
                }
                }

            $success = array('success' => "1","error" => "","response" => $rlt);
            $this->response($this->json($success), 200);

        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function approveMultipleInvoicesFromLevelOne(){
        $transaction_started = false;
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $booking_ids = $this->_request['booking_ids'];

            if (!is_array($booking_ids)) {
                $booking_ids = explode(',', (string)$booking_ids);
            }

            $booking_ids_array = array();
            foreach ($booking_ids as $booking_id) {
                $booking_id = intval($booking_id);
                if ($booking_id > 0) {
                    $booking_ids_array[$booking_id] = $booking_id;
                }
            }

            if (empty($booking_ids_array)) {
                $response = array('success' => "0", 'error' => "Please select at least one booking.");
                $this->response($this->json($response), 200);
            }

            mysqli_begin_transaction($this->db);
            $transaction_started = true;
            $approved_count = 0;

            foreach($booking_ids_array as $booking_id){
                $sql = mysqli_query($this->db, "SELECT
                        oi.base_rate, oi.total_ex_tax, oi.extra_kms_charge, oi.extra_hours_charge,
                        oi.driver, oi.fuel_allowance, oi.sub_total, oi.tax, oi.tds,
                        COALESCE(odp.advance_payment_amount, 0) AS advance_payment_amount,
                        COALESCE(odp.gross_advance_amount, 0) AS gross_advance_amount,
                        COALESCE(ti.extras, 0) AS extras
                    FROM operator_invoices oi
                    INNER JOIN bookings b ON b.id=oi.booking_id
                    LEFT JOIN (
                        SELECT booking_id,
                            SUM(CASE WHEN is_deleted = 0 THEN payment_amount ELSE 0 END) AS advance_payment_amount,
                            SUM(CASE WHEN is_deleted = 0 THEN gross_advance_amount ELSE 0 END) AS gross_advance_amount
                        FROM operator_advance_payments
                        GROUP BY booking_id
                    ) odp ON odp.booking_id=oi.booking_id
                    LEFT JOIN (
                        SELECT inv.*
                        FROM invoice inv
                        INNER JOIN (
                            SELECT booking_id, MAX(id) AS id
                            FROM invoice
                            GROUP BY booking_id
                        ) latest_invoice ON latest_invoice.id=inv.id
                    ) ti ON ti.booking_id=oi.booking_id
                    WHERE oi.booking_id='$booking_id'
                    LIMIT 1");

                if (!$sql || mysqli_num_rows($sql) === 0) {
                    throw new Exception("Invoice data was not found for booking ID $booking_id.");
                }

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $final_amount_payable = floatval($rlt['sub_total']);
                $total_ex_tax = floatval($rlt['total_ex_tax']) + floatval($rlt['extras']);

                $approval_values = "extra_hour_charge='".floatval($rlt['extra_hours_charge'])."',
                    extra_kms_charge='".floatval($rlt['extra_kms_charge'])."',
                    driver='".floatval($rlt['driver'])."',
                    tax='".floatval($rlt['tax'])."',
                    advance_payment='".floatval($rlt['advance_payment_amount'])."',
                    final_bill_amount='$final_amount_payable',
                    tds='".floatval($rlt['tds'])."',
                    fuel_charges='".floatval($rlt['fuel_allowance'])."',
                    base_rate='".floatval($rlt['base_rate'])."',
                    total_ex_tax='$total_ex_tax',
                    sub_total='".floatval($rlt['sub_total'])."',
                    extras='".floatval($rlt['extras'])."',
                    gross_advance_amount='".floatval($rlt['gross_advance_amount'])."',
                    modified_by='".intval($admin_id)."'";

                $existing_approval = mysqli_query($this->db, "SELECT id FROM approve_operator_invoice_details WHERE booking_id='$booking_id' LIMIT 1");
                if (!$existing_approval) {
                    throw new Exception(mysqli_error($this->db));
                }

                if (mysqli_num_rows($existing_approval) > 0) {
                    $approval_saved = mysqli_query($this->db, "UPDATE approve_operator_invoice_details SET $approval_values WHERE booking_id='$booking_id'");
                } else {
                    $approval_saved = mysqli_query($this->db, "INSERT INTO approve_operator_invoice_details SET booking_id='$booking_id', $approval_values");
                }

                if (!$approval_saved) {
                    throw new Exception(mysqli_error($this->db));
                }

                if (!mysqli_query($this->db, "UPDATE bookings SET invoice_check_status=1,invoice_check_at=NOW(),modified_by='".intval($admin_id)."' WHERE id='$booking_id'")) {
                    throw new Exception(mysqli_error($this->db));
                }

                if (!mysqli_query($this->db, "UPDATE operator_invoices SET op_level_status=2 WHERE booking_id='$booking_id'")) {
                    throw new Exception(mysqli_error($this->db));
                }

                $verification = mysqli_query($this->db, "SELECT b.id
                    FROM bookings b
                    INNER JOIN operator_invoices oi ON oi.booking_id=b.id
                    WHERE b.id='$booking_id' AND b.invoice_check_status=1 AND oi.op_level_status=2
                    LIMIT 1");
                if (!$verification || mysqli_num_rows($verification) === 0) {
                    throw new Exception("Approval status was not updated for booking ID $booking_id.");
                }

                $approved_count++;
            }

            mysqli_commit($this->db);
            $transaction_started = false;
            $response = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'message' => "Invoices approved successfully.",
                    'approved_count' => $approved_count,
                    'booking_ids' => array_values($booking_ids_array)
                )
            );
            $this->response($this->json($response), 200);
        }catch(Exception $e){
            if ($transaction_started) {
                mysqli_rollback($this->db);
            }
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        } 
    }
    
    private function checkInvoicesAnginstBillIds(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);

            $operator_bill_ids = $this->_request['operator_bill_ids'];
            $booking_ids = $this->_request['booking_ids'];
            $operator_bill_dates = $this->_request['operator_bill_dates'];

            if($booking_ids !=''){
                if (!is_array($booking_ids)) {
                    $booking_ids = [$booking_ids]; 
                }
                $booking_ids_string=implode(', ',$booking_ids);
                $booking_ids_array=explode(', ',$booking_ids_string);
                $booking_count=count($booking_ids_array);
            }

            if($operator_bill_ids !=''){
               
                if (!is_array($operator_bill_ids)) {
                    $operator_bill_ids = [$operator_bill_ids]; 
                }

            $operator_bill_ids_string=implode(', ',$operator_bill_ids);
            $operator_bill_ids_array=explode(', ',$operator_bill_ids_string);
        
            if($operator_bill_ids_array != ''){
             
                foreach(array_unique($operator_bill_ids_array) as $key =>$operator_bill_id){
                      $operator_bill_date = $operator_bill_dates[$key] ?? '';
                    
                    if($operator_bill_id !=0){
                        $sql=mysqli_query($this->db,"SELECT count(i.id) `id_count` from operator_self_invoices `i` INNER JOIN bookings `b` ON b.id=i.booking_id where i.bill_number=$operator_bill_id AND operator_bill_date='$operator_bill_date' AND i.op_level_status = '1' AND i.op_level_status != '2' AND b.is_voucher_created = 0 ");
                        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);  

                        $sql1=mysqli_query($this->db,"SELECT count(i.id) `id_count` from operator_self_invoices `i` INNER JOIN bookings `b` ON b.id=i.booking_id where i.bill_number=$operator_bill_id AND operator_bill_date='$operator_bill_date' AND i.op_level_status = '2' AND b.is_voucher_created = 0 ");
                        $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC); 
                       
                        if($rlt['id_count'] > $rlt1['id_count'] ){
                            $response = array('success' => "0",'error' => "1",'response' => "Please validate all invoices against this bill.");
                            $this->response($this->json($response), 200);
                        }else{
                            $response = array('success' => "1",'error' => "",'response' => "All Invoices validated.");
                            $this->response($this->json($response), 200);
                        }
                    }else{
                        $response = array('success' => "1",'error' => "",'response' => "All Invoices validated.");
                        $this->response($this->json($response), 200);
                    }
                }
            }
            }else{
                $response = array('success' => "0",'error' => "1",'response' => "Bill Ids not available.");
                $this->response($this->json($response), 200);
            }
           
        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        } 
    }
    
    private function generateOperatorBillId(){
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_ids = $this->_request['selected_booking_ids'];
        $created_bill_id = $this->_request['created_bill_id'];
        $bill_create_date = $this->_request['bill_create_date'];
        $booking_id_array = explode(',', $booking_ids); 
       
        foreach($booking_id_array as $booking_id){
    
            mysqli_query($this->db,"UPDATE operator_invoices SET bill_id='$created_bill_id' WHERE booking_id='$booking_id'");
            mysqli_query($this->db,"UPDATE operator_self_invoices SET bill_number='$created_bill_id', operator_bill_date='$bill_create_date',is_bill_id_available=1, modified_by = '$admin_id' WHERE booking_id='$booking_id'");

        }

        $response = array('success' => "1",'error' => "",'response' => 'Bill Id Created Successfully.');
        $this->response($this->json($response), 200);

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
            $query = "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id'";
            $sql = mysqli_query($this->db, $query);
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
        $output_path = "/home/taxivaxiin/public_html/business/images/" . $folder_name . "/" . $img_name;
        //$output_path .= "images/".$folder_name."/".$img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; //return image name to save in database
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
    
    private function fetchOperatorDocument(){
        $operator_id = $this->_request['id'];
        try{
        
            $sql=mysqli_query($this->db,"SELECT od.document_name,od.document from operator_documents `od`  where od.operator_id = $operator_id ");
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
    
    private function approveEditedOperatorAccount()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $account_details_id = $this->_request['account_details_id'];
        
        $sql=mysqli_query($this->db,"select ua.*,ta.email,ta.username from unapprove_operator_accounts `ua` INNER JOIN taxivaxi_admins `ta` ON ua.edited_by=ta.id where ua.id='$account_details_id'");
        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        
        $operator_id=$rlt['operator_id'];
        $beneficiary_name=$rlt['beneficiary_name'];
        $beneficiary_account_no=$rlt['beneficiary_account_no'];
        $bank_name=$rlt['bank_name'];
        $ifsc_code=$rlt['ifsc_code'];
        $cancelled_cheque=$rlt['cancelled_cheque'];
        $account_id=$rlt['account_id'];
        $is_verified=$rlt['is_verified'];
        $is_active=$rlt['is_active'];
        $edited_by=$rlt['edited_by'];
        $edited_by_email=$rlt['email'];
        $edited_by_name=$rlt['username'];
        $action =$rlt['action'];
        $qr_code=$rlt['qr_code'];
        if($action=='Add')
        $action='Added';
        else
         $action='Updated';
            
        if(!empty($qr_code)){
             mysqli_query($this->db, "UPDATE operator_accounts set operator_id = '$operator_id', beneficiary_name = '$beneficiary_name' ,beneficiary_account_no = '$beneficiary_account_no',bank_name = '$bank_name',ifsc_code = '$ifsc_code',is_verified='1',is_active='$is_active',
            cancelled_cheque = '$cancelled_cheque',is_approved='1',last_edited_by='$taxivaxi_admin_id',qr_code='$qr_code' WHERE id = '$account_id'");
        }else{
            mysqli_query($this->db, "UPDATE operator_accounts set operator_id = '$operator_id', beneficiary_name = '$beneficiary_name' ,beneficiary_account_no = '$beneficiary_account_no',bank_name = '$bank_name',ifsc_code = '$ifsc_code',is_verified='1',is_active='$is_active',
            cancelled_cheque = '$cancelled_cheque',is_approved='1',last_edited_by='$taxivaxi_admin_id' WHERE id = '$account_id'");
        }
        
        $sql = mysqli_query($this->db, "SELECT a.*,o.operator_name,o.operator_email FROM operator_accounts a LEFT JOIN operators o ON o.id=a.operator_id WHERE a.id='$account_id' ");
        $op_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $vendor_name = $op_details['operator_name'];
        $vendor_email = $op_details['operator_email'];
        
         $email_content_details = $this->getEmailContentData(76);

        $mail_body = editOperatorBankAccountSendEmail($op_details, $vendor_name);
        $this->sendAsyncEmail("sendEmail","" . $vendor_email, "$vendor_name | Bank Account $action Successfully | TaxiVaxi Corporate ", $mail_body,"", "bookings@cotrav.co","","","");
    
        $mail_body = approvalSuccessOperatorBankAccountSendEmail($op_details,$edited_by_name,$email_content_details);
        $this->sendAsyncEmail("sendEmail",$edited_by_email, "$vendor_name | $action Bank Account Approved successfully", $mail_body,"", "bookings@cotrav.co","","","");

		mysqli_query($this->db,"DELETE FROM unapprove_operator_accounts where id='$account_details_id'");			
            
        if (!mysqli_error($this->db)) {
            $result = array( 'access_token' => $token_id, 'message' => 'Account details Approve Successfully' );
            $success = array('success' => "1","error" => "","response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array( 'success' => "0", 'error' => mysqli_error($this->db)  );
            $this->response($this->json($response), 200);
        }
    }

    private function getEmailContentData($admin_id){

        $email_content = mysqli_query($this->db, "SELECT * FROM admin_email_customize where admin_id=76");

        $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);

        return $email_content_details;
    }
    
    private function writeOperatorDeleteTransferLog($operator_id, $operator_name, $entry, $required = false)
    {
        $safe_operator_name = preg_replace('/[^a-zA-Z0-9_-]+/', '_', trim((string)$operator_name));
        $safe_operator_name = trim($safe_operator_name, '_-');
        if ($safe_operator_name === '') {
            $safe_operator_name = 'unknown_operator';
        }
        $safe_operator_name = substr($safe_operator_name, 0, 80);

        $log_file = __DIR__ . '/' . intval($operator_id) . '_' . $safe_operator_name . '_operator_delete_transfer.jsonl';
        $entry['logged_at'] = date('c');
        $encoded_entry = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $written = $encoded_entry !== false
            ? @file_put_contents($log_file, $encoded_entry . PHP_EOL, FILE_APPEND | LOCK_EX)
            : false;

        if ($written === false) {
            error_log('Unable to write operator delete/transfer audit log: ' . $log_file);
            if ($required) {
                throw new Exception('The operator transfer log is not writable. No data was moved and the operator was not deleted.');
            }
            return false;
        }

        return true;
    }

    private function deleteOperator()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $operator_id = isset($this->_request['operator_id']) ? intval($this->_request['operator_id']) : 0;
        $replacement_operator_id = isset($this->_request['replacement_operator_id'])
            ? intval($this->_request['replacement_operator_id'])
            : 0;

        $admin_sql = mysqli_query($this->db, "SELECT is_super_admin,username FROM taxivaxi_admins WHERE id='$taxivaxi_admin_id' LIMIT 1");
        $admin = $admin_sql ? mysqli_fetch_array($admin_sql, MYSQLI_ASSOC) : array();
        if (empty($admin) || intval($admin['is_super_admin']) !== 1) {
            $this->response($this->json(array('success' => "0", 'error' => 'Only a super admin can delete an operator.')), 200);
            return;
        }

        if ($operator_id <= 0 || $replacement_operator_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Please select a valid operator and replacement operator.')), 200);
            return;
        }

        if ($operator_id === $replacement_operator_id) {
            $this->response($this->json(array('success' => "0", 'error' => 'The replacement operator must be different from the operator being deleted.')), 200);
            return;
        }

        mysqli_begin_transaction($this->db);
        $current_table = 'operators';
        $event_id = uniqid('operator_delete_transfer_', true);
        $source_operator_name = 'unknown_operator';
        $replacement_operator_name_for_log = '';
        $performed_by_admin_name = isset($admin['username']) ? $admin['username'] : '';
        $migration_counts = array();
        $total_moved_records = 0;

        try {
            $operators_sql = mysqli_query(
                $this->db,
                "SELECT id,operator_name,is_deleted FROM operators WHERE id IN ('$operator_id','$replacement_operator_id') FOR UPDATE"
            );
            if ($operators_sql === false) {
                throw new Exception(mysqli_error($this->db));
            }

            $source_operator = null;
            $replacement_operator = null;
            while ($operator = mysqli_fetch_array($operators_sql, MYSQLI_ASSOC)) {
                if (intval($operator['id']) === $operator_id) {
                    $source_operator = $operator;
                } elseif (intval($operator['id']) === $replacement_operator_id) {
                    $replacement_operator = $operator;
                }
            }

            if (!$source_operator || intval($source_operator['is_deleted']) === 1) {
                throw new Exception('The operator being deleted does not exist or is already deleted.');
            }
            if (!$replacement_operator || intval($replacement_operator['is_deleted']) === 1) {
                throw new Exception('The selected replacement operator is not active.');
            }

            $source_operator_name = $source_operator['operator_name'];
            $replacement_operator_name_for_log = $replacement_operator['operator_name'];
            $this->writeOperatorDeleteTransferLog(
                $operator_id,
                $source_operator_name,
                array(
                    'event_id' => $event_id,
                    'status' => 'started',
                    'deleted_operator_id' => $operator_id,
                    'deleted_operator_name' => $source_operator_name,
                    'replacement_operator_id' => $replacement_operator_id,
                    'replacement_operator_name' => $replacement_operator_name_for_log,
                    'performed_by_admin_id' => intval($taxivaxi_admin_id),
                    'performed_by_admin_name' => $performed_by_admin_name
                ),
                true
            );

            $replacement_operator_name = mysqli_real_escape_string($this->db, $replacement_operator['operator_name']);

            $current_table = 'bookings';
            $booking_update = mysqli_query(
                $this->db,
                "UPDATE bookings SET operator_id='$replacement_operator_id',operator_name='$replacement_operator_name' WHERE operator_id='$operator_id'"
            );
            if ($booking_update === false) {
                throw new Exception(mysqli_error($this->db));
            }
            $migration_counts['bookings'] = mysqli_affected_rows($this->db);
            $total_moved_records += $migration_counts['bookings'];

            $current_table = 'operator-related tables';
            $tables_sql = mysqli_query(
                $this->db,
                "SELECT DISTINCT c.TABLE_NAME,
                    EXISTS(
                        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS `name_column`
                        WHERE name_column.TABLE_SCHEMA=c.TABLE_SCHEMA
                        AND name_column.TABLE_NAME=c.TABLE_NAME
                        AND name_column.COLUMN_NAME='operator_name'
                    ) `has_operator_name`
                 FROM INFORMATION_SCHEMA.COLUMNS `c`
                 INNER JOIN INFORMATION_SCHEMA.TABLES `t`
                    ON t.TABLE_SCHEMA=c.TABLE_SCHEMA AND t.TABLE_NAME=c.TABLE_NAME
                 WHERE c.TABLE_SCHEMA=DATABASE() AND c.COLUMN_NAME='operator_id'
                 AND t.TABLE_TYPE='BASE TABLE'
                 AND c.TABLE_NAME NOT IN ('operators','bookings','operator_access_tokens')"
            );
            if ($tables_sql === false) {
                throw new Exception(mysqli_error($this->db));
            }

            while ($table_row = mysqli_fetch_array($tables_sql, MYSQLI_ASSOC)) {
                $table_name = $table_row['TABLE_NAME'];
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $table_name)) {
                    throw new Exception('An invalid related table name was found.');
                }

                $current_table = $table_name;
                $update_values = "operator_id='$replacement_operator_id'";
                if (intval($table_row['has_operator_name']) === 1) {
                    $update_values .= ",operator_name='$replacement_operator_name'";
                }
                $update_sql = mysqli_query(
                    $this->db,
                    "UPDATE `{$table_name}` SET {$update_values} WHERE operator_id='$operator_id'"
                );
                if ($update_sql === false) {
                    throw new Exception(mysqli_error($this->db));
                }

                $affected_rows = mysqli_affected_rows($this->db);
                if ($affected_rows > 0) {
                    $migration_counts[$table_name] = $affected_rows;
                    $total_moved_records += $affected_rows;
                }
            }

            $current_table = 'vendor_payment_voucher';
            $voucher_update = mysqli_query(
                $this->db,
                "UPDATE vendor_payment_voucher
                 SET vendor_id='$replacement_operator_id',vendor_name='$replacement_operator_name'
                 WHERE vendor_id='$operator_id' AND LOWER(service_type)='taxi'"
            );
            if ($voucher_update === false) {
                throw new Exception(mysqli_error($this->db));
            }
            $migration_counts['vendor_payment_voucher'] = mysqli_affected_rows($this->db);
            $total_moved_records += $migration_counts['vendor_payment_voucher'];

            $current_table = 'operator_access_tokens';
            $token_delete = mysqli_query($this->db, "DELETE FROM operator_access_tokens WHERE operator_id='$operator_id'");
            if ($token_delete === false) {
                throw new Exception(mysqli_error($this->db));
            }
            $migration_counts['revoked_access_tokens'] = mysqli_affected_rows($this->db);

            $current_table = 'operators';
            $delete_sql = mysqli_query(
                $this->db,
                "UPDATE operators SET is_deleted='1',deleted_by='$taxivaxi_admin_id',deleted_at=NOW() WHERE id='$operator_id' AND is_deleted='0'"
            );
            if ($delete_sql === false || mysqli_affected_rows($this->db) !== 1) {
                throw new Exception($delete_sql === false ? mysqli_error($this->db) : 'The operator could not be marked as deleted.');
            }

            mysqli_commit($this->db);
            $this->writeOperatorDeleteTransferLog(
                $operator_id,
                $source_operator_name,
                array(
                    'event_id' => $event_id,
                    'status' => 'success',
                    'deleted_operator_id' => $operator_id,
                    'deleted_operator_name' => $source_operator_name,
                    'replacement_operator_id' => $replacement_operator_id,
                    'replacement_operator_name' => $replacement_operator_name_for_log,
                    'performed_by_admin_id' => intval($taxivaxi_admin_id),
                    'performed_by_admin_name' => $performed_by_admin_name,
                    'total_moved_records' => $total_moved_records,
                    'migration_counts' => $migration_counts
                )
            );

            $result = array(
                'access_token' => $token_id,
                'message' => 'Operator data moved and operator deleted successfully.',
                'total_moved_records' => $total_moved_records,
                'migration_counts' => $migration_counts
            );
            $this->response($this->json(array('success' => "1", 'error' => "", 'response' => $result)), 200);
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $this->writeOperatorDeleteTransferLog(
                $operator_id,
                $source_operator_name,
                array(
                    'event_id' => $event_id,
                    'status' => 'failed',
                    'deleted_operator_id' => $operator_id,
                    'deleted_operator_name' => $source_operator_name,
                    'replacement_operator_id' => $replacement_operator_id,
                    'replacement_operator_name' => $replacement_operator_name_for_log,
                    'performed_by_admin_id' => intval($taxivaxi_admin_id),
                    'performed_by_admin_name' => $performed_by_admin_name,
                    'failed_table' => $current_table,
                    'error' => $e->getMessage(),
                    'rolled_back' => true,
                    'attempted_migration_counts' => $migration_counts
                )
            );
            $error_message = strpos($e->getMessage(), 'does not exist') !== false ||
                strpos($e->getMessage(), 'already deleted') !== false ||
                strpos($e->getMessage(), 'not active') !== false ||
                strpos($e->getMessage(), 'not writable') !== false
                ? $e->getMessage()
                : "Unable to move operator data in {$current_table}. No deletion was performed.";
            $this->response($this->json(array('success' => "0", 'error' => $error_message)), 200);
        }
    }
    
    private function updateOperatorBillId(){
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_ids = $this->_request['selected_booking_ids'];
        $bill_id = $this->_request['new_bill_id'];
        $bill_date = $this->_request['bill_date'];
        $booking_id_array = explode(',', $booking_ids); 
       
        foreach($booking_id_array as $booking_id){
    
            mysqli_query($this->db,"UPDATE operator_invoices SET bill_id='$bill_id' WHERE booking_id='$booking_id'");
            mysqli_query($this->db,"UPDATE operator_self_invoices SET bill_number='$bill_id', operator_bill_date='$bill_date', modified_by = '$admin_id' WHERE booking_id='$booking_id'");

        }

        $response = array('success' => "1",'error' => "",'response' => 'Bill Id Updated Successfully.');
        $this->response($this->json($response), 200);

    }
    
    private function moveBookingsToOperatorInvoiceSection(){
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_ids = $this->_request['booking_ids'];
        $booking_id_array = explode(',', $booking_ids); 
       
        foreach($booking_id_array as $booking_id){
            $sql=mysqli_query($this->db,"SELECT oi.op_level_status,osi.is_bill_id_available from operator_invoices `oi` INNER JOIN operator_self_invoices `osi` ON osi.booking_id=oi.booking_id WHERE oi.booking_id='$booking_id'");
            $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $op_level_status = $result['op_level_status'];
            $is_bill_id_available = $result['is_bill_id_available'];
            if($is_bill_id_available==0)
            $op_level_status='0';
            else
            $op_level_status='1';
           
            mysqli_query($this->db,"UPDATE operator_invoices SET op_level_status='$op_level_status',modified_by='$admin_id' WHERE booking_id='$booking_id'");
         
            mysqli_query($this->db,"UPDATE operator_self_invoices SET is_extra_id='0' WHERE booking_id='$booking_id'");
            mysqli_query($this->db,"UPDATE bookings SET invoice_check_status='0',modified_by='$admin_id' WHERE id='$booking_id'");

            if($op_level_status>1){
                  mysqli_query($this->db, "DELETE from approve_operator_invoice_details where booking_id='$booking_id'");
            }
   
        }

        $response = array('success' => "1",'error' => "",'response' => "Booking Moved");
        $this->response($this->json($response), 200);

    }
    
    private function moveBookingsToInvoiceValidationSection(){
        $transaction_started = false;
        try {
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $booking_ids = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : array();
            if (!is_array($booking_ids)) {
                $booking_ids = explode(',', (string)$booking_ids);
            }

            $booking_id_array = array();
            foreach ($booking_ids as $booking_id) {
                $booking_id = intval($booking_id);
                if ($booking_id > 0) {
                    $booking_id_array[$booking_id] = $booking_id;
                }
            }
            if (empty($booking_id_array)) {
                throw new Exception('Please select at least one booking.');
            }

            mysqli_begin_transaction($this->db);
            $transaction_started = true;
            foreach ($booking_id_array as $booking_id) {
                $exists = mysqli_query($this->db, "SELECT id FROM operator_invoices WHERE booking_id='$booking_id' LIMIT 1");
                if (!$exists || mysqli_num_rows($exists) === 0) {
                    throw new Exception("Operator invoice was not found for booking ID $booking_id.");
                }
                if (!mysqli_query($this->db, "UPDATE operator_invoices SET op_level_status='1',modified_by='".intval($admin_id)."' WHERE booking_id='$booking_id'")) {
                    throw new Exception(mysqli_error($this->db));
                }
                if (!mysqli_query($this->db, "DELETE FROM approve_operator_invoice_details WHERE booking_id='$booking_id'")) {
                    throw new Exception(mysqli_error($this->db));
                }
            }

            mysqli_commit($this->db);
            $transaction_started = false;
            $response = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'message' => 'Invoices moved successfully.',
                    'moved_count' => count($booking_id_array),
                    'booking_ids' => array_values($booking_id_array)
                )
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            if ($transaction_started) {
                mysqli_rollback($this->db);
            }
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

    }

    private function getOperatorSystemSelfInvoiceReconciliation() {
        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $admin_id = intval($this->checkTaxivaxiAdmin($token_id));
            $this->requireOperatorSystemSelfInvoiceReconciliationAccess($admin_id);

            $eligibility = $this->getOperatorCalculationReconciliationEligibility(
                '5',
                'b',
                'oi',
                'osi'
            );
            $query = "SELECT
                    b.id AS booking_id,
                    b.reference_no,
                    oi.id AS operator_invoice_id,
                    oi.base_rate AS system_base_rate,
                    oi.extra_kms_charge AS system_extra_kms_charge,
                    oi.extra_hours_charge AS system_extra_hours_charge,
                    oi.driver AS system_driver_allowance,
                    oi.fuel_allowance AS system_fuel_allowance,
                    oi.extras AS system_extras,
                    osi.*
                FROM bookings b
                INNER JOIN (
                    SELECT booking_id, MAX(id) AS id
                    FROM operator_invoices
                    GROUP BY booking_id
                ) oi_latest ON oi_latest.booking_id=b.id
                INNER JOIN operator_invoices oi ON oi.id=oi_latest.id
                INNER JOIN (
                    SELECT booking_id, MAX(id) AS id
                    FROM operator_self_invoices
                    WHERE is_extra_id=0
                    GROUP BY booking_id
                ) osi_latest ON osi_latest.booking_id=b.id
                INNER JOIN operator_self_invoices osi ON osi.id=osi_latest.id
                WHERE $eligibility
                ORDER BY b.id";
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception('Unable to reconcile operator system and self-invoice calculations: ' . mysqli_error($this->db));
            }

            $bookings = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $system_amount = floatval($row['system_base_rate'])
                    + floatval($row['system_extra_kms_charge'])
                    + floatval($row['system_extra_hours_charge'])
                    + floatval($row['system_driver_allowance'])
                    + floatval($row['system_fuel_allowance'])
                    + floatval($row['system_extras']);
                $self_amount = floatval($row['recorded_base_package'])
                    + floatval($row['recorded_extra_kms_charge'])
                    + floatval($row['recorded_extra_hours_charge'])
                    + floatval($row['recorded_driver_allowance'])
                    + floatval($row['recorded_fuel_charge'])
                    + (isset($row['op_extras']) ? floatval($row['op_extras']) : 0);
                $difference = $self_amount - $system_amount;

                if (abs($difference) < 0.005) {
                    $category = 'system_self_equal';
                } elseif (abs($difference) <= 5) {
                    $category = 'system_self_within_5';
                } elseif ($difference < 0) {
                    $category = 'self_less_than_system';
                } else {
                    $category = 'self_more_than_system';
                }

                $bookings[] = array(
                    'booking_id' => intval($row['booking_id']),
                    'reference_no' => isset($row['reference_no']) ? $row['reference_no'] : '',
                    'operator_system_amount' => round($system_amount, 2),
                    'operator_self_amount' => round($self_amount, 2),
                    'difference' => round($difference, 2),
                    'category' => $category
                );
            }

            $response = array(
                'success' => '1',
                'error' => '',
                'response' => array('Bookings' => $bookings)
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => '0', 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function writeReconciliationInvoiceActionLog($entry, $required = false) {
        $entry['logged_at'] = date('c');
        $encoded_entry = json_encode($entry, JSON_UNESCAPED_SLASHES);
        $log_file = __DIR__ . '/operator_reconciliation_actions.jsonl';
        $written = $encoded_entry !== false
            ? @file_put_contents($log_file, $encoded_entry . PHP_EOL, FILE_APPEND | LOCK_EX)
            : false;

        if ($written === false) {
            error_log('Unable to write operator reconciliation audit log: ' . $log_file);
            if ($required) {
                throw new Exception('The reconciliation audit log is not writable. No booking was moved.');
            }
            return false;
        }

        return true;
    }

    private function processReconciliationInvoiceAction(){
        $transaction_started = false;
        $event_id = uniqid('operator_reconciliation_', true);
        $booking_ids_array = array();
        $booking_audit = array();
        $admin_id = 0;
        $action = '';
        $source_category = '';

        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $admin_id = intval($this->checkTaxivaxiAdmin($token_id));
            $action = isset($this->_request['reconciliation_action'])
                ? strtolower(trim($this->_request['reconciliation_action']))
                : '';
            $source_category = isset($this->_request['source_category'])
                ? trim($this->_request['source_category'])
                : '';
            $booking_ids = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : array();

            if (!in_array($action, array('approve', 'validation', 'extra_ids'), true)) {
                throw new Exception('The selected reconciliation action is invalid.');
            }

            if (!is_array($booking_ids)) {
                $booking_ids = preg_split('/[\s,]+/', (string)$booking_ids);
            }
            foreach ($booking_ids as $booking_id) {
                $booking_id = intval($booking_id);
                if ($booking_id > 0) {
                    $booking_ids_array[$booking_id] = $booking_id;
                }
            }
            if (empty($booking_ids_array)) {
                throw new Exception('Please select at least one booking.');
            }

            $this->writeReconciliationInvoiceActionLog(array(
                'event_id' => $event_id,
                'status' => 'attempted',
                'action' => $action,
                'source_section' => 'operator_invoice_data_21_april_2026',
                'source_category' => $source_category,
                'destination_section' => $action === 'approve'
                    ? 'pending_approval'
                    : ($action === 'validation' ? 'invoice_validation' : 'extra_ids'),
                'admin_id' => $admin_id,
                'remote_ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
                'booking_ids' => array_values($booking_ids_array)
            ), true);

            mysqli_begin_transaction($this->db);
            $transaction_started = true;

            foreach ($booking_ids_array as $booking_id) {
                $booking_sql = mysqli_query($this->db, "SELECT id,invoice_check_status,is_voucher_created
                    FROM bookings WHERE id='$booking_id' LIMIT 1 FOR UPDATE");
                if (!$booking_sql || mysqli_num_rows($booking_sql) === 0) {
                    throw new Exception("Booking ID $booking_id was not found.");
                }
                $booking_row = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);

                $self_invoice_sql = mysqli_query($this->db, "SELECT * FROM operator_self_invoices
                    WHERE booking_id='$booking_id' ORDER BY id DESC LIMIT 1 FOR UPDATE");
                if (!$self_invoice_sql || mysqli_num_rows($self_invoice_sql) === 0) {
                    throw new Exception("Operator self-invoice was not found for booking ID $booking_id.");
                }
                $self_invoice_row = mysqli_fetch_array($self_invoice_sql, MYSQLI_ASSOC);

                $operator_invoice_sql = mysqli_query($this->db, "SELECT * FROM operator_invoices
                    WHERE booking_id='$booking_id' ORDER BY id DESC LIMIT 1 FOR UPDATE");
                if (!$operator_invoice_sql || mysqli_num_rows($operator_invoice_sql) === 0) {
                    throw new Exception("Operator invoice was not found for booking ID $booking_id.");
                }
                $operator_invoice_row = mysqli_fetch_array($operator_invoice_sql, MYSQLI_ASSOC);

                $is_source_eligible = intval($booking_row['is_voucher_created']) === 0
                    && intval($booking_row['invoice_check_status']) === 0
                    && intval($operator_invoice_row['op_level_status']) === 1
                    && intval($self_invoice_row['is_bill_id_available']) === 1
                    && intval($self_invoice_row['is_approved_by_cotrav_admin']) === 1
                    && intval($self_invoice_row['is_extra_id']) === 0
                    && $self_invoice_row['pickup_date'] >= '2025-02-01'
                    && substr($self_invoice_row['created'], 0, 10) >= '2026-04-21';

                if (!$is_source_eligible) {
                    throw new Exception("Booking ID $booking_id is no longer eligible in Operator Invoice Data (21 April 2026). Refresh the page and reconcile again.");
                }

                if ($action === 'approve') {
                    $client_invoice_sql = mysqli_query($this->db, "SELECT COALESCE(extras,0) AS extras
                        FROM invoice WHERE booking_id='$booking_id' ORDER BY id DESC LIMIT 1");
                    if (!$client_invoice_sql || mysqli_num_rows($client_invoice_sql) === 0) {
                        throw new Exception("Client invoice was not found for booking ID $booking_id.");
                    }
                    $client_invoice_row = mysqli_fetch_array($client_invoice_sql, MYSQLI_ASSOC);
                    $final_amount_payable = floatval($operator_invoice_row['sub_total']);
                    $total_ex_tax = floatval($operator_invoice_row['total_ex_tax']) + floatval($client_invoice_row['extras']);

                    $advance_sql = mysqli_query($this->db, "SELECT
                            COALESCE(SUM(CASE WHEN is_deleted=0 THEN payment_amount ELSE 0 END),0) AS advance_payment_amount,
                            COALESCE(SUM(CASE WHEN is_deleted=0 THEN gross_advance_amount ELSE 0 END),0) AS gross_advance_amount
                        FROM operator_advance_payments WHERE booking_id='$booking_id'");
                    if (!$advance_sql) {
                        throw new Exception(mysqli_error($this->db));
                    }
                    $advance_row = mysqli_fetch_array($advance_sql, MYSQLI_ASSOC);

                    $approval_values = "extra_hour_charge='".floatval($operator_invoice_row['extra_hours_charge'])."',
                        extra_kms_charge='".floatval($operator_invoice_row['extra_kms_charge'])."',
                        driver='".floatval($operator_invoice_row['driver'])."',
                        tax='".floatval($operator_invoice_row['tax'])."',
                        advance_payment='".floatval($advance_row['advance_payment_amount'])."',
                        final_bill_amount='$final_amount_payable',
                        tds='".floatval($operator_invoice_row['tds'])."',
                        fuel_charges='".floatval($operator_invoice_row['fuel_allowance'])."',
                        base_rate='".floatval($operator_invoice_row['base_rate'])."',
                        total_ex_tax='$total_ex_tax',
                        sub_total='".floatval($operator_invoice_row['sub_total'])."',
                        extras='".floatval($client_invoice_row['extras'])."',
                        gross_advance_amount='".floatval($advance_row['gross_advance_amount'])."',
                        modified_by='$admin_id'";

                    $approval_sql = mysqli_query($this->db, "SELECT id FROM approve_operator_invoice_details
                        WHERE booking_id='$booking_id' LIMIT 1 FOR UPDATE");
                    if (!$approval_sql) {
                        throw new Exception(mysqli_error($this->db));
                    }
                    $approval_saved = mysqli_num_rows($approval_sql) > 0
                        ? mysqli_query($this->db, "UPDATE approve_operator_invoice_details SET $approval_values WHERE booking_id='$booking_id'")
                        : mysqli_query($this->db, "INSERT INTO approve_operator_invoice_details SET booking_id='$booking_id',$approval_values");
                    if (!$approval_saved
                        || !mysqli_query($this->db, "UPDATE bookings SET invoice_check_status=1,invoice_check_at=NOW(),modified_by='$admin_id' WHERE id='$booking_id'")
                        || !mysqli_query($this->db, "UPDATE operator_invoices SET op_level_status=2,modified_by='$admin_id' WHERE booking_id='$booking_id'")) {
                        throw new Exception(mysqli_error($this->db));
                    }
                } elseif ($action === 'validation') {
                    if (!mysqli_query($this->db, "UPDATE bookings SET invoice_check_status=1,invoice_check_at=NOW(),modified_by='$admin_id' WHERE id='$booking_id'")
                        || !mysqli_query($this->db, "UPDATE operator_invoices SET op_level_status=1,modified_by='$admin_id' WHERE booking_id='$booking_id'")
                        || !mysqli_query($this->db, "UPDATE operator_self_invoices SET is_extra_id=0,modified_by='$admin_id' WHERE booking_id='$booking_id'")
                        || !mysqli_query($this->db, "DELETE FROM approve_operator_invoice_details WHERE booking_id='$booking_id'")) {
                        throw new Exception(mysqli_error($this->db));
                    }
                } else {
                    if (!mysqli_query($this->db, "UPDATE operator_self_invoices SET is_extra_id=1,modified_by='$admin_id' WHERE booking_id='$booking_id'")
                        || !mysqli_query($this->db, "UPDATE bookings SET invoice_check_status=0,modified_by='$admin_id' WHERE id='$booking_id'")
                        || !mysqli_query($this->db, "UPDATE operator_invoices SET op_level_status=1,modified_by='$admin_id' WHERE booking_id='$booking_id'")
                        || !mysqli_query($this->db, "DELETE FROM approve_operator_invoice_details WHERE booking_id='$booking_id'")) {
                        throw new Exception(mysqli_error($this->db));
                    }
                }

                if ($action === 'approve') {
                    $verification_query = "SELECT b.id FROM bookings b
                        INNER JOIN operator_invoices oi ON oi.booking_id=b.id AND oi.op_level_status=2
                        INNER JOIN approve_operator_invoice_details aoi ON aoi.booking_id=b.id
                        WHERE b.id='$booking_id' AND b.invoice_check_status=1 LIMIT 1";
                } elseif ($action === 'validation') {
                    $verification_query = "SELECT b.id FROM bookings b
                        INNER JOIN operator_invoices oi ON oi.booking_id=b.id AND oi.op_level_status=1
                        INNER JOIN operator_self_invoices osi ON osi.booking_id=b.id AND osi.is_extra_id=0
                        WHERE b.id='$booking_id' AND b.invoice_check_status=1 LIMIT 1";
                } else {
                    $verification_query = "SELECT b.id FROM bookings b
                        INNER JOIN operator_self_invoices osi ON osi.booking_id=b.id AND osi.is_extra_id=1
                        WHERE b.id='$booking_id' LIMIT 1";
                }
                $verification_sql = mysqli_query($this->db, $verification_query);
                if (!$verification_sql || mysqli_num_rows($verification_sql) === 0) {
                    throw new Exception("The destination status could not be verified for booking ID $booking_id.");
                }

                $booking_audit[] = array(
                    'booking_id' => $booking_id,
                    'previous_invoice_check_status' => intval($booking_row['invoice_check_status']),
                    'previous_operator_level_status' => intval($operator_invoice_row['op_level_status']),
                    'previous_is_extra_id' => intval($self_invoice_row['is_extra_id']),
                    'new_invoice_check_status' => $action === 'extra_ids' ? 0 : 1,
                    'new_operator_level_status' => $action === 'approve' ? 2 : 1,
                    'new_is_extra_id' => $action === 'extra_ids' ? 1 : 0
                );
            }

            $this->writeReconciliationInvoiceActionLog(array(
                'event_id' => $event_id,
                'status' => 'ready_to_commit',
                'action' => $action,
                'admin_id' => $admin_id,
                'booking_ids' => array_values($booking_ids_array),
                'booking_changes' => $booking_audit
            ), true);

            mysqli_commit($this->db);
            $transaction_started = false;
            $this->writeReconciliationInvoiceActionLog(array(
                'event_id' => $event_id,
                'status' => 'committed',
                'action' => $action,
                'admin_id' => $admin_id,
                'booking_ids' => array_values($booking_ids_array)
            ));

            $response = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'message' => 'Reconciliation action completed successfully.',
                    'event_id' => $event_id,
                    'processed_count' => count($booking_ids_array),
                    'booking_ids' => array_values($booking_ids_array)
                )
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            if ($transaction_started) {
                mysqli_rollback($this->db);
            }
            $this->writeReconciliationInvoiceActionLog(array(
                'event_id' => $event_id,
                'status' => 'failed',
                'action' => $action,
                'source_category' => $source_category,
                'admin_id' => $admin_id,
                'booking_ids' => array_values($booking_ids_array),
                'error' => $e->getMessage()
            ));
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllNonVoucherBookingByOperator() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        $operator_id = $this->_request['operator_id'];

        try {
            $sql = mysqli_query($this->db, "select id,reference_no from bookings where operator_id='$operator_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                
                $result = array('access_token' => $token_id, 'bookings' => $result);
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
    
    private function fetchOperatorInvoiceLogs(){
        try{
            $access_token=$this->_request['access_token'];
            $booking_id=$this->_request['booking_id'];
            
            $sql=mysqli_query($this->db,"SELECT osil.new_row_data, ta.username AS action_by, osil.dml_type, osil.dml_timestamp, oil.new_row_data AS op_new_row_data FROM operator_self_invoice_log osil
            INNER JOIN operator_self_invoices osi ON osil.invoice_id = osi.id
            INNER JOIN operator_invoices oi ON osi.booking_id = oi.booking_id
            INNER JOIN operator_invoice_log oil ON oi.id = oil.invoice_id AND DATE_FORMAT(oil.dml_timestamp, '%Y-%m-%d %H:%i:%s') = DATE_FORMAT(osil.dml_timestamp, '%Y-%m-%d %H:%i:%s')
            INNER JOIN taxivaxi_admins ta ON ta.id = osil.dml_created_by
            WHERE osi.booking_id = '$booking_id' ORDER BY osil.dml_timestamp DESC ");
            
            $result=array();
            if (mysqli_num_rows($sql) > 0) {
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $rlt['new_row_data']=json_decode($rlt['new_row_data'],true);
                $rlt['op_new_row_data']=json_decode($rlt['op_new_row_data'],true);
              array_push($result,$rlt) ; 
            }
            
             $success = array('success' => "1", "error" => "", "response" => $result);
             $this->response($this->json($success), 200);
            }else{
                 $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
            
            
        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }   
    
    private function getVendorQr(){
        try{
            $operator_id=$this->_request['operator_id'];

            $sql_a = mysqli_query($this->db, "SELECT * FROM operator_accounts where operator_id = '$operator_id' ORDER BY created desc LIMIT 1");
            $rlt_a = mysqli_fetch_array($sql_a, MYSQLI_ASSOC);
            $rlt['qr_code'] = $rlt_a['qr_code'];
            $success = array('success' => "1","error" => "","response" => $rlt);
            $this->response($this->json($success), 200);

        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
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
    
    
    private function addInvoice(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            // Invoice audit triggers record the admin acting through this API.
            $audit_user = mysqli_real_escape_string($this->db, (string) $admin_id);
            if (!mysqli_query($this->db, "SET @app_user = '$audit_user'")) {
                $response = array('success' => "0", 'error' => "Unable to initialize invoice audit logging");
                $this->response($this->json($response), 500);
            }
        
            $booking_id = preg_replace('/\D+/', '', $this->_request['booking_id']);
            $request=$this->_request;
 
            $sql_a = mysqli_query($this->db, "SELECT tour_type,city_id,taxi_type_id,operator_id,operator_package FROM bookings where id = '$booking_id' LIMIT 1");
            $rlt_a = mysqli_fetch_array($sql_a, MYSQLI_ASSOC);
            $tour_type = $rlt_a['tour_type'];
            $city_id = $rlt_a['city_id'];
            $taxi_type_id = $rlt_a['taxi_type_id'];
            $operator_id = $rlt_a['operator_id'];
            $operator_package = $rlt_a['operator_package'];
            
            $sqltt = mysqli_query($this->db, "select id,tour_type from operator_rates where city_id='$city_id' and taxi_type_id='$taxi_type_id' and operator_id='$operator_id' and tour_type = '$tour_type' and package_name='$operator_package'");

            $rlttt = mysqli_fetch_array($sqltt, MYSQLI_ASSOC);
            $op_rate_tour_type=$rlttt['tour_type'];
            $operatorRateId = mysqli_escape_string($this->db, $rlttt['id']);

            $sql_1 = mysqli_query($this->db, "SELECT count(id) `cnt` FROM operator_self_invoices where booking_id = '$booking_id' LIMIT 1");
            $rlt_1 = mysqli_fetch_array($sql_1, MYSQLI_ASSOC);
            $update_op_invoice = ($rlt_1['cnt'] > 0) ? 1 : 0;
            
            if($tour_type == '0'){
                $response = array('success' => "0",'error' => "Not allowed for Radio trip.");
                $this->response($this->json($response), 200);
            }
            
            if($tour_type== 1)
            $this->createInvoiceLocal($request,$admin_id,$update_op_invoice,$operatorRateId);
            else
            $this->createInvoiceOutstation($request,$admin_id,$update_op_invoice,$operatorRateId);
            

        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function createInvoiceLocal($request,$auth_id,$update_op_invoice,$operatorRateId){
        try{
            
        	$booking_id = preg_replace('/\D+/', '',$request['booking_id']);
        	$city = $request['city_name'];
        	$pickup_date = $request['pickup_date'];
        	$pickup_time = $request['pickup_time'];
        	$drop_date = $request['drop_date'];
        	$drop_time = $request['drop_time'];
        	$start_km = $request['start_km'];
        	$end_km = $request['end_km'];
        	$extras = $request['extras'];
        	$billed_by_operator = $request['billed_by_operator'];
        	$bill_number = mysqli_escape_string($this->db,$request['bill_number']);
        	$operator_package = $request['operator_package'];
        	$comment_level_1 = mysqli_escape_string($this->db,$request['comment_level_1']);
        	$adjustment_level_1 = $request['adjustment_level_1'];
        	$level_1_by = "Vinod Singh";
        	$comment_level_2 = trim(mysqli_escape_string($this->db,$request['comment_level_2']));
        	$adjustment_level_2 = $request['adjustment_level_2'];
        	$level_2_by = "Ankit Gupta";
        
        	$operator_tds = $request['operator_tds'];
        	$amount_payable_level_2 = $request['amount_payable_level_2'];
        
        	$operator_bill_date = $request['operator_bill_date'];
        	$is_operator_slip_provided = $request['is_operator_slip_provided'];
        	$is_operator_bill_provided = $request['is_operator_bill_provided'];
        	$recorded_base_package = $request['recorded_base_package'];
        	$recorded_extra_kms_charge = $request['recorded_extra_kms_charge'];
        	$recorded_extra_hours_charge = $request['recorded_extra_hours_charge'];
        	$recorded_driver_allowance = $request['recorded_driver_allowance'];
        	$recorded_fuel_charge = $request['recorded_fuel_charge'];
        	$op_extras = $request['op_extras'];
        	$op_pickup_date = $request['op_pickup_date'];
        	$op_pickup_time = $request['op_pickup_time'];
        	$op_drop_date = $request['op_drop_date'];
        	$op_drop_time = $request['op_drop_time'];
        	$op_start_km = $request['op_start_km'];
        	$op_end_km = $request['op_end_km'];
        	$duty_slip = $request['duty_slip'];
        	$operator_gst = $request['operator_gst'];
        	$admin_billing_state_id = $request['billing_state_id'];
        	$operator_gst_state_id = $request['operator_gst_state_id'];
        	if($admin_billing_state_id==$operator_gst_state_id){
            	$operator_igst = $request['operator_gst'];
            	$operator_cgst = 0;
            	$operator_sgst = 0;
        	}else{
        	 	$operator_igst = 0;
            	$operator_cgst = $request['operator_gst']/2;
            	$operator_sgst = $request['operator_gst']/2;   
        	}
        	
        	$is_bill_id_available = 0;
        	if($billed_by_operator > 0)
        	{
        		$is_bill_id_available = 1;
        	}
        
        	$advance_paid = 0;
        
        	$op_pickup_datetime = $op_pickup_date." ".$op_pickup_time;
        	$op_drop_datetime = $op_drop_date." ".$op_drop_time;
        
        	$is_op_payment_advance = 0;
        	if($advance_paid != 0)
        	{
        		$is_op_payment_advance = 1;
        	}
        	
        	$is_night_rate = 0;
        	$admin_id = 1;
        	$is_extra_driver_charge_applied = 0;
        	$extra_driver_allowance = 0;
        	mysqli_begin_transaction($this->db);
        	
        	$query = "SELECT admin_id, is_extra_driver_charge_applied, extra_driver_allowance from bookings where id = '$booking_id'";
        	$sql = mysqli_query($this->db,$query);
        	if(mysqli_num_rows($sql) > 0)
        	{
        		$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
        		$admin_id = $rlt['admin_id'];
        		$is_extra_driver_charge_applied = $rlt['is_extra_driver_charge_applied'];
        		$extra_driver_allowance = $rlt['extra_driver_allowance'];
        	}
        	else
        	{
        		$response = array('success' => "0", 'error' =>"Invalid Booking");
                $this->response($this->json($response), 200);
        	}
    
        	
                if (!is_numeric($drop_time) && strpos($drop_time, ':') !== false) {
                    list($hh, $mm) = explode(':', $drop_time);
                    $drop_time = ($hh + ($mm / 60)) / 24; // convert to Excel decimal
                }
                
                $h = floor($drop_time * 24);
                $m = round((($drop_time * 24) - $h) * 60);
                
                if ($m == 60) {
                    $h++;
                    $m = 0;
                }
                
                $h = str_pad($h, 2, '0', STR_PAD_LEFT);
                $m = str_pad($m, 2, '0', STR_PAD_LEFT);
                
                
                if ($admin_id != '18') {
                    if ((int)$h < 7 || ((int)$h == 7 && (int)$m == 0) || (int)$h >= 22) {
                        $is_night_rate = 1;
                    }
                } else {
                    if ($drop_time <= 0.27083333333333 || $drop_time >= 0.9375) {
                        $is_night_rate = 1;
                    }
                }
        	
        	
        	$drop_time = $h.':'.$m;
        	if (strlen($drop_time) > 8 || strlen($h) > 2 || strlen($m) > 2 || $h > 24 || $m > 60)  //Wrong Time
        	{
        		$response = array('success' => "0", 'error' => "Please check drop time - $drop_time");
                $this->response($this->json($response), 200);
        	}

            
            if (!is_numeric($pickup_time) && strpos($pickup_time, ':') !== false) {
                list($hh, $mm) = explode(':', $pickup_time);
                $pickup_time = ($hh + ($mm / 60)) / 24; // convert to Excel decimal
            }
            
            $h = floor($pickup_time * 24);
            $m = round((($pickup_time * 24) - $h) * 60);
            
            if ($m >= 59) {
                $h++;
                $m = 0;
            }
            
            // Normalize
            $h = (int)$h;
            $m = (int)$m;
            
            $h = str_pad($h, 2, '0', STR_PAD_LEFT);
            $m = str_pad($m, 2, '0', STR_PAD_LEFT);
            
            if ($admin_id != '18') {
                if ((int)$h < 7 || ((int)$h == 7 && (int)$m == 0) || (int)$h >= 22) {
                    $is_night_rate += 1;
                }
            } else {
                if ($pickup_time <= 0.27083333333333 || $pickup_time >= 0.9375) {
                    $is_night_rate += 1;
                }
            }
            $pickup_time = $h . ':' . $m;
            
            if ( strlen($pickup_time) !== 5 || (int)$h > 23 || (int)$m > 59 ) {
                $response = array('success' => "0",'error'   => "Please check pickup time - $pickup_time");
                $this->response($this->json($response), 200);
            }

        	
        	$pickup_datetime = $pickup_date . " " . $pickup_time;
        	$drop_datetime = $drop_date." ".$drop_time;

        	$hourdiff = ceil((strtotime($drop_datetime) - strtotime($pickup_datetime))/3600);
        	
        // 	if($update_op_invoice != '1')
        // 	{
        		if($hourdiff < 0)
        		{
        			$response = array('success' => "0", 'error' => "Please check pickup datetime and drop datetime");
                    $this->response($this->json($response), 200);
        		}
        		
        		if($hourdiff <= 8 && $is_night_rate == 2)
        		{
        			$is_night_rate = 1;
        		}
        		$total_km = $end_km - $start_km;
        		if($total_km < 0)
        		{
        			$response = array('success' => "0", 'error' => "Please check start km and end km");
                    $this->response($this->json($response), 200);
        		}
        		
        		$op_total_km = $op_end_km - $op_start_km;
        		
        		if($op_total_km < 0)
        		{
        			$response = array('success' => "0", 'error' => "Please check operator start km and end km");
                    $this->response($this->json($response), 200);
        		}
        // 	}
    		//Create new invoice
        	$query = "SELECT b.operator_id, b.taxi_type_id, b.tour_type `tour_type_operator`, b.city_id, b.is_assign, b.admin_id,
        						r.id, r.tour_type, r.package_name, r.kms,r.hours,r.km_rate,r.hour_rate,r.base_rate,r.night_rate, a.billing_state_id, b.billing_entity, a.gst_id, be.gst_id `entity_gst_id`, b.operator_package, b.operator_rate_id
        						from bookings `b`
        						left join rates `r` on r.id = b.rate_id
        						left join admins `a` on b.admin_id = a.id
        						left join billing_entities `be` on be.admin_id = b.admin_id and be.entity_name = b.billing_entity
        						where b.id = '$booking_id'";
        	$sql = mysqli_query($this->db,$query);
        	if(mysqli_num_rows($sql) > 0)
        	{
            		$rlt = mysqli_fetch_array($sql);
            		if($rlt['tour_type'] == '2')
            		{
            			$response = array('success' => "0", 'error' => "Outstation Tour");
                        $this->response($this->json($response), 200);
            		}
            		if($rlt['is_assign'] == '0')
            		{
            			$response = array('success' => "0", 'error' => "Not Yet Assigned");
                        $this->response($this->json($response), 200);
            		}
            		$operator_id = $rlt['operator_id'];
            		$op_rate_id = $rlt['operator_rate_id'];
            		if($op_rate_id =='' || $op_rate_id==0){
            		    $op_rate_id=$operatorRateId;
            		    mysqli_query($this->db,"UPDATE bookings set operator_rate_id='$op_rate_id' where id='$booking_id'");
            		}
            		
            		if($op_rate_id =='' || $op_rate_id==0){
            		     $response = array('success' => "0", 'error' => "Something went wrong please contact with system admin");
                        $this->response($this->json($response), 200);
            		}
            
            		$taxi_type_id = $rlt['taxi_type_id'];
            		if($taxi_type_id == '3') 
            			$is_night_rate = 1;
            		$tour_type = $rlt['tour_type_operator'];
            		$city_id = $rlt['city_id'];
            		$allowed_km = $rlt['kms'];
            		$allowed_hrs = $rlt['hours'];
            		$rate_per_km = $rlt['km_rate'];
            		$rate_per_hr = $rlt['hour_rate'];
            		$base_rate = $rlt['base_rate'];
            		$rate_id = $rlt['id'];
            		$admin_id = $rlt['admin_id'];
            		$package_name = $rlt['package_name'];
            		$billing_state_id = $rlt['billing_state_id'];
            	
            		$operator_package_assigned = $rlt['operator_package'];
            		$extra_kms = $total_km - $allowed_km;
            		if((int)$extra_kms < 0)
            			$extra_kms = 0;
            		$extra_hours = $hourdiff - $allowed_hrs;
            		if((int)$extra_hours < 0)
            			$extra_hours = 0;
            		$extra_kms_charge = $extra_kms * $rate_per_km;
            		$extra_hours_charge = $extra_hours * $rate_per_hr;
            		if($is_night_rate > 0)
            		{
            			$driver = $rlt['night_rate'] * $is_night_rate;
            			if($is_extra_driver_charge_applied)
            				$driver = $extra_driver_allowance * $is_night_rate;
            		}	
            		else
            		{
            			$driver = 0;
            			if($is_extra_driver_charge_applied)
            				$driver = $rlt['night_rate'];
            		}
            			
            		
            		$total_ex_tax = $base_rate + $extra_kms_charge + $extra_hours_charge + $driver;
            		$tax_rate = 18;
            		
            		
            		$igst_rate = 18;
            		$cgst_rate = 9;
            		$sgst_rate = 9;
                            
            		if($admin_id == '1')
            		{
            			$igst_rate = 0;
            			$cgst_rate = 0;
            			$sgst_rate = 0;
            		}
            		if($admin_id == '12')
            		{
            			$igst_rate = 12;
            			$cgst_rate = 0;
            			$sgst_rate = 0;
            		}
            		
            		$igst = 0;
            		$cgst = 0;
            		$sgst = 0;
            		$mgmt_fee_igst_rate = 0;
            		$mgmt_fee_cgst_rate = 0;
            		$mgmt_fee_sgst_rate = 0;
            		$mgmt_fee_igst = 0;
            		$mgmt_fee_cgst = 0;
            		$mgmt_fee_sgst = 0;
            		$taxivaxi_tax_rate = 0;
            		$taxivaxi_tax_charge = 0;
            		$taxivaxi_rate = 0; //Management Fee Rate
            		$taxivaxi_charge = 0; //Management Fee
            		
            		$gst_id = '';
            		$gst_code = '';
            			
            		if(!$rlt['entity_gst_id'])
            			$gst_id = $rlt['gst_id'];
            		else
            			$gst_id = $rlt['entity_gst_id'];
            		
            		if($gst_id != '')	
            			$gst_code = substr($gst_id,0,2);
            		
            		if($gst_code != '07')
            		{
            			$cgst_rate = 0;
            			$sgst_rate = 0;
            			$tax_rate = $igst_rate;
            			$igst = ($total_ex_tax * $igst_rate)/100;
            			$tax = $igst;
            		}
            		else
            		{
            			$igst_rate = 0;
            			$tax_rate = $cgst_rate + $sgst_rate;
            			$cgst = ($total_ex_tax * $cgst_rate)/100;
            			$sgst = ($total_ex_tax * $sgst_rate)/100;
            			$tax = $cgst + $sgst;
            		}
            		
            		$total = $total_ex_tax + $tax + $extras;
            		if($admin_id == '1')
            		{
            			$taxivaxi_rate = 100; //Management Fee Rate
            			$taxivaxi_charge = 100; //Management Fee
            			
            			$mgmt_fee_igst_rate = 18;
            			$taxivaxi_tax_rate = $mgmt_fee_igst_rate;
            			$mgmt_fee_igst = (($taxivaxi_charge + $total) * $mgmt_fee_igst_rate)/100;
            			$taxivaxi_tax_charge = $mgmt_fee_igst;
            		}
            			 
            		$sub_total = $total + $taxivaxi_charge + $taxivaxi_tax_charge;
            		//Check if invoice already exist
            		$sql = mysqli_query($this->db,"select id,is_billed,status from invoice where booking_id = '$booking_id'");
            		if(mysqli_num_rows($sql) > 0)
            		{
            		     
            			$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
            			$invoice_id = $rlt['id'];
            			$is_billed = $rlt['is_billed'];
            			
            			if($is_billed == '1')
            			{
            				$response = array('success' => "0", 'error' => "Already Billed");
                            $this->response($this->json($response), 200);
            			}
            			$invoice_status = $rlt['status'];

            			if($invoice_status<=3){
            			 $sqltt=mysqli_query($this->db,"select pickup_date,pickup_time,drop_date,drop_time,start_km,end_km,extras,base_rate,allowed_hrs,allowed_kms,km_rate,hour_rate,driver from invoice where booking_id='$booking_id' LIMIT 1");
            			 if(mysqli_num_rows($sqltt) > 0)
                		{
                			$rltt = mysqli_fetch_array($sqltt,MYSQLI_ASSOC);
                			if($pickup_date!=$rltt['pickup_date'] || $pickup_time!=$rltt['pickup_time'] || $drop_date!=$rltt['drop_date'] || $drop_time!=$rltt['drop_time'] || $start_km!=$rltt['start_km'] || $end_km!=$rltt['end_km'] || $extras!=$rltt['extras'] || $base_rate!=$rltt['base_rate'] || $allowed_hrs!=$rltt['allowed_hrs'] || $allowed_km!=$rltt['allowed_kms'] || $rate_per_hr!=$rltt['hour_rate'] || $rate_per_km!=$rltt['km_rate'] || $driver!=$rltt['driver']){

                			$que=mysqli_query($this->db,"UPDATE invoice set pickup_date='$pickup_date',pickup_time='$pickup_time',drop_date='$drop_date',drop_time='$drop_time',hours_done='$hourdiff',
                			extra_hours='$extra_hours',extra_hours_charge='$extra_hours_charge',start_km='$start_km',end_km='$end_km',kms_done='$total_km',extra_kms='$extra_kms',
                			extra_kms_charge='$extra_kms_charge',driver='$driver',extras='$extras',base_rate='$base_rate',total_ex_tax='$total_ex_tax',tax_rate='$tax_rate',tax='$tax',total='$total',taxivaxi_rate='$taxivaxi_rate',taxivaxi_charge='$taxivaxi_charge',
                			taxivaxi_tax_charge='$taxivaxi_tax_charge',sub_total='$sub_total',igst='$igst',cgst='$cgst',sgst='$sgst',mgmt_fee_igst='$mgmt_fee_igst',mgmt_fee_cgst='$mgmt_fee_cgst',mgmt_fee_sgst='$mgmt_fee_sgst',allowed_hrs='$allowed_hrs',allowed_kms='$allowed_km',km_rate='$rate_per_km',hour_rate='$rate_per_hr',driver='$driver' where booking_id='$booking_id'");
                           
                            if(mysqli_error($this->db)){
                				mysqli_rollback($this->db); 
                    			$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
                			}
                			
                			if($duty_slip==''){
                                  mysqli_query($this->db,"UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id',billed_by_operator = '$billed_by_operator',is_op_slip_provided = '$is_operator_slip_provided', is_op_bill_provided = '$is_operator_bill_provided', op_bill_number = '$bill_number', duty_slip_status = 4 WHERE id = '$booking_id'");
                              }else{
                                mysqli_query($this->db,"UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id',billed_by_operator = '$billed_by_operator',is_op_slip_provided = '$is_operator_slip_provided', is_op_bill_provided = '$is_operator_bill_provided', op_bill_number = '$bill_number', duty_slip_status = 4,duty_slip='$duty_slip' WHERE id = '$booking_id'");
                            }
                			
                			if(mysqli_error($this->db)){
                				mysqli_rollback($this->db); 
                    			$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
                			}
                			
                			mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id,action) VALUES ('$invoice_id','$auth_id','edited')");
            			
                			}
                		}
                        }
            		}
            		else
            		{
            			if($admin_id == '1')
            			{
            				$status = 1;
            				$previous_status = 0;
            			}
            			else
            			{
            				$status = 1;
            				$previous_status = 0;
            			}	
            				
            			mysqli_query($this->db,"INSERT INTO invoice (booking_id,tour_type,rate_id,rate_name,pickup_date,pickup_time,drop_date,drop_time,hours_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,driver,extras,base_rate,total_ex_tax,tax_rate,tax,total,taxivaxi_rate,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_tax_charge,sub_total, igst_rate, cgst_rate, sgst_rate, igst, cgst, sgst, mgmt_fee_igst_rate, mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, mgmt_fee_sgst, status, remarks) VALUES ('$booking_id','Local','$rate_id','$package_name','$pickup_date','$pickup_time','$drop_date','$drop_time','$hourdiff','$allowed_hrs','$extra_hours','$rate_per_hr','$extra_hours_charge','$start_km','$end_km','$total_km','$allowed_km','$extra_kms','$rate_per_km','$extra_kms_charge','$driver','$extras','$base_rate','$total_ex_tax','$tax_rate','$tax','$total','$taxivaxi_rate','$taxivaxi_charge','$taxivaxi_tax_rate','$taxivaxi_tax_charge','$sub_total', '$igst_rate', '$cgst_rate', '$sgst_rate', '$igst', '$cgst', '$sgst', '$mgmt_fee_igst_rate', '$mgmt_fee_cgst_rate', '$mgmt_fee_sgst_rate', '$mgmt_fee_igst', '$mgmt_fee_cgst', '$mgmt_fee_sgst', '$status','$remarks')");
            			$invoice_id = mysqli_insert_id($this->db);
            			if($invoice_id)
            			{
            			    if($duty_slip == ''){
            			        mysqli_query($this->db,"UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id',billed_by_operator = '$billed_by_operator',is_op_slip_provided = '$is_operator_slip_provided', is_op_bill_provided = '$is_operator_bill_provided', op_bill_number = '$bill_number', duty_slip_status = 4 WHERE id = '$booking_id'");
            			    }else{
            			        mysqli_query($this->db,"UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id',billed_by_operator = '$billed_by_operator',is_op_slip_provided = '$is_operator_slip_provided', is_op_bill_provided = '$is_operator_bill_provided', op_bill_number = '$bill_number', duty_slip_status = 4,duty_slip='$duty_slip' WHERE id = '$booking_id'");
            			    }
            				
            				if(mysqli_error($this->db)){
                				mysqli_rollback($this->db); 
                    			$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
                			}
                			
            				mysqli_query($this->db,"INSERT INTO duty_slip_log (booking_id, uploaded_by, uploaded_date) VALUES ('$booking_id', '$auth_id', now()) ON DUPLICATE KEY UPDATE uploaded_by = '$auth_id', uploaded_date = now()");
            				mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id) VALUES ('$invoice_id','$auth_id')");
            			}
            			else
            			{
            			    mysqli_rollback($this->db); 
            			    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                            $this->response($this->json($response), 200);
            			}
            		}
        
        			$sql_tds = mysqli_query($this->db, "SELECT tds_rate, night_start_time, night_end_time, gst_id from operators where id='$operator_id'");
        			$rlt_tds = mysqli_fetch_array($sql_tds, MYSQLI_ASSOC);
        			$op_tds_rate = floatval($rlt_tds['tds_rate']);
        			$op_gst_id = $rlt_tds['gst_id'];
        			$op_night_start_time = $rlt_tds['night_start_time'];
        			$op_night_end_time = $rlt_tds['night_end_time'];
        			
        			if(is_null($op_tds_rate))
        				$op_tds_rate = floatval(0);
        
        			$sql_o = mysqli_query($this->db, "SELECT * from operator_rates where id = '$op_rate_id'");
        			
        			$op_base_rate = 0;
        			$op_extra_kms_charge = 0;
        			$op_extra_fuel_charge = 0;
        			$op_extra_hours_charge = 0;
        			$op_driver = 0;
        			$op_total_ex_tax = 0;
        			$op_tax = 0;
        			$op_tds = 0;
        			$op_total = 0;
        			$op_net_payable = 0;
        			if(mysqli_num_rows($sql_o) > 0)
        			{
        				$result_o = mysqli_fetch_array($sql_o,MYSQLI_ASSOC);
        				
        				$op_allowed_km = $result_o['kms'];
        				$op_allowed_hrs = $result_o['hours'];
        				$op_rate_per_km = $result_o['km_rate'];
        				$op_rate_per_hr = $result_o['hour_rate'];
        				$op_base_rate = $result_o['base_rate'];
        				$op_night_rate = $result_o['night_rate'];
        				$op_fuel_rate = $result_o['fuel_rate'];
        				if(!$op_fuel_rate)
        					$op_fuel_rate = 0;
        				
                            
        				$op_extra_kms = $op_total_km - $op_allowed_km;
        	
        				if((int)$op_extra_kms < 0)
        					$op_extra_kms = 0;
        				
                            
        				$op_hours_done = (strtotime($op_drop_datetime) - strtotime($op_pickup_datetime))/3600;
        				$op_extra_hours = $op_hours_done - $op_allowed_hrs;
        				if($op_extra_hours < 0)
        					$op_extra_hours = 0;
        				$op_extra_kms_charge = $op_extra_kms * $op_rate_per_km;
        				$op_extra_fuel_charge = $op_extra_kms * $op_fuel_rate;
        				$op_extra_hours_charge = $op_extra_hours * $op_rate_per_hr;
        				$op_driver = $this->getOperatorNightCharge($op_pickup_time, $op_drop_time, $op_night_start_time, $op_night_end_time, $op_night_rate);
     
        				$op_total_ex_tax = $op_base_rate + $op_extra_kms_charge + $op_extra_hours_charge + $op_extra_fuel_charge + $op_driver;
        
        				$op_tax_rate = 5;
         
        				if($op_gst_id)
        				{
        					$op_tax = round(($op_total_ex_tax * $op_tax_rate)/100,2);
        				}
        				else 
        				{
        					$op_tax = floatval(0);
        				}
        				$op_tds = ( ($op_total_ex_tax + $op_extras) * $op_tds_rate ) / 100 ;
					$op_total = ($op_total_ex_tax + $op_extras + $op_tax);
        				$op_net_payable = $op_total - $op_tds;
        			}
   
        			if($update_op_invoice == '1')
        			{
						mysqli_query($this->db, "UPDATE operator_self_invoices SET bill_amount = '$billed_by_operator', bill_number = '$bill_number', comment_level_1 = '$comment_level_1', adjustment_level_1 = '$adjustment_level_1', level_1_by = '$level_1_by', comment_level_2 = '$comment_level_2', adjustment_level_2 = '$adjustment_level_2', level_2_by = '$level_2_by',igst = '$operator_igst', cgst = '$operator_cgst', sgst = '$operator_sgst', tds = '$operator_tds', amount_payable_level_2 = '$amount_payable_level_2', operator_bill_date = '$operator_bill_date',recorded_base_package = '$recorded_base_package', recorded_extra_kms_charge = '$recorded_extra_kms_charge', recorded_extra_hours_charge = '$recorded_extra_hours_charge', recorded_driver_allowance = '$recorded_driver_allowance', recorded_fuel_charge = '$recorded_fuel_charge', system_operator_amount_extras = '$op_extras', is_bill_id_available = '$is_bill_id_available',invoice_approval_status=1, modified_by = '$auth_id',pickup_date='$op_pickup_date',pickup_time='$op_pickup_time',drop_date='$op_drop_date',drop_time='$op_drop_time' WHERE booking_id = '$booking_id'");
        				if(mysqli_error($this->db)){
            				mysqli_rollback($this->db); 
                			$response = array('success' => "0", 'error' => mysqli_error($this->db));
                            $this->response($this->json($response), 200);
            			}

        				mysqli_query($this->db, "UPDATE operator_invoices SET bill_id = '$bill_number', extras = '$op_extras',pickup_date='$op_pickup_date',pickup_time='$op_pickup_time',drop_date='$op_drop_date',drop_time='$op_drop_time',days_or_hours_done='$op_hours_done',hours_done='$op_hours_done',
        				extra_hours='$op_extra_hours',extra_hours_charge='$op_extra_hours_charge',start_km='$op_start_km',end_km='$op_end_km',kms_done='$op_total_km',extra_kms='$op_extra_kms',extra_kms_charge='$op_extra_kms_charge',driver='$op_driver',allowed_hrs='$op_allowed_hrs',allowed_kms='$op_allowed_km',
        				base_rate='$op_base_rate',total_ex_tax='$op_total_ex_tax',tax='$op_tax',fuel_allowance='$op_extra_fuel_charge',tds='$op_tds',payable_amount='$op_net_payable',sub_total='$op_total',modified_by='$auth_id'
        				WHERE booking_id = '$booking_id' AND COALESCE(is_cancelled, 0) <> 1");


        				if(mysqli_error($this->db)){
            				mysqli_rollback($this->db); 
                			$response = array('success' => "0", 'error' => mysqli_error($this->db));
                            $this->response($this->json($response), 200);
            			}

						mysqli_query($this->db, "UPDATE `invoice` i
							INNER JOIN bookings b ON b.invoice_id = i.id
							SET i.extras = '$extras'
							WHERE b.id = '$booking_id'");

						if(mysqli_error($this->db)){
							mysqli_rollback($this->db);
							$response = array('success' => "0", 'error' => "invoice - ".mysqli_error($this->db));
							$this->response($this->json($response), 200);
						}
            				
        			    if(mysqli_error($this->db))
        				{
        				    mysqli_rollback($this->db); 
        				    $response = array('success' => "0", 'error' => " operator_invoices - ". mysqli_error($this->db) );
                            $this->response($this->json($response), 200);
        				}else{
        				    mysqli_commit($this->db);
        				    $response = array('success' => "1", 'error' => "",'response'=>"Invoice updated successfully." );
                            $this->response($this->json($response), 200);
        				}
        			}
        			else
        			{
        				mysqli_query($this->db,"INSERT INTO operator_self_invoices
        					(booking_id, city, pickup_date, pickup_time, drop_date, drop_time, start_km, end_km, bill_amount, bill_number, package_name,
        						comment_level_1, adjustment_level_1, level_1_by, comment_level_2, adjustment_level_2, level_2_by,
        						igst, cgst, sgst, tds, amount_payable_level_2, operator_bill_date,
        						recorded_base_package, recorded_extra_kms_charge, recorded_extra_hours_charge, recorded_driver_allowance, recorded_fuel_charge,
        						system_operator_amount_base, system_operator_amount_extra_kms, system_operator_amount_extra_hours,
        						system_operator_amount_driver_allowance, system_operator_amount_fuel_allowance, system_operator_amount_extras,
        						system_operator_amount_ex_tax, system_operator_amount_tax, system_operator_amount_tds, system_operator_amount, is_bill_id_available,invoice_approval_status)
        					VALUES ('$booking_id','$city', '$op_pickup_date', '$op_pickup_time', '$op_drop_date', '$op_drop_time', '$op_start_km', '$op_end_km', '$billed_by_operator','$bill_number','$operator_package',
        						'$comment_level_1','$adjustment_level_1','$level_1_by','$comment_level_2','$adjustment_level_2','$level_2_by',
        						'$operator_igst','$operator_cgst','$operator_sgst','$operator_tds','$amount_payable_level_2','$operator_bill_date',
        						'$recorded_base_package','$recorded_extra_kms_charge','$recorded_extra_hours_charge','$recorded_driver_allowance','$recorded_fuel_charge',
        						'$op_base_rate', '$op_extra_kms_charge', '$op_extra_hours_charge',
        						'$op_driver', '$op_extra_fuel_charge', '$op_extras',
        						'$op_total_ex_tax', '$op_tax', '$op_tds', '$op_total', '$is_bill_id_available',1)"); 
        						
        				if(mysqli_error($this->db))
        				{
        				    mysqli_rollback($this->db); 
        					$response = array('success' => "0", 'error' => "operator_self_invoices - ". mysqli_error($this->db));
                            $this->response($this->json($response), 200);
        				}	
        			    $sql_op_inv = mysqli_query($this->db, "SELECT id FROM operator_invoices WHERE booking_id = '$booking_id' LIMIT 1");
            				if(mysqli_num_rows($sql_op_inv) > 0){
                				mysqli_query($this->db,"UPDATE `operator_invoices` SET `tour_type` = 1,`rate_id` = '$op_rate_id',`package_name` = '$operator_package',`pickup_date` = '$op_pickup_date',
                                `pickup_time` = '$op_pickup_time',`drop_date` = '$op_drop_date',`drop_time` = '$op_drop_time',`days_or_hours_done` = '$op_hours_done',`days_done` = 0,`hours_done` = '$op_hours_done',`allowed_hrs` = '$op_allowed_hrs',`extra_hours` = '$op_extra_hours',
                                `hour_rate` = '$op_rate_per_hr',`extra_hours_charge` = '$op_extra_hours_charge',`start_km` = '$op_start_km',`end_km` = '$op_end_km',`kms_done` = '$op_total_km',`allowed_kms` = '$op_allowed_km',`extra_kms` = '$op_extra_kms',`km_rate` = '$op_rate_per_km',
                                `extra_kms_charge` = '$op_extra_kms_charge',`parking` = 0,`driver` = '$op_driver',`extras` = '$op_extras',`base_rate` = '$op_base_rate',`total_ex_tax` = '$op_total_ex_tax',
                                `tax_rate` = '$op_tax_rate',`tax` = '$op_tax',`fuel_allowance` = '$op_extra_fuel_charge',`tds` = '$op_tds',`payable_amount` = '$op_net_payable',
                                `sub_total` = '$op_total',`status` = 1,`bill_id` = '$bill_number',`modified` = NOW(),`modified_by` = '$auth_id' WHERE `booking_id` = '$booking_id' AND COALESCE(is_cancelled, 0) <> 1");

            				}else{
            				  	mysqli_query($this->db,"INSERT INTO `operator_invoices`(`booking_id`, `tour_type`, `rate_id`, `package_name`, `pickup_date`, `pickup_time`, `drop_date`, `drop_time`, `days_or_hours_done`, `days_done`, `hours_done`, `allowed_hrs`, `extra_hours`, `hour_rate`, `extra_hours_charge`, `start_km`, `end_km`, `kms_done`, `allowed_kms`, `extra_kms`, `km_rate`, `extra_kms_charge`, `parking`, `driver`, `extras`, `base_rate`, `total_ex_tax`, `tax_rate`, `tax`, `fuel_allowance`, `tds`, `payable_amount`, `sub_total`, `status`, `previous_status`, `comment_operator`, `comment_taxivaxi`, `approved_by`, `rejected_by`, `taxivaxi_approved_time`, `taxivaxi_reject_time`, `is_billed`, `bill_id`, `is_paid`, `created`, `modified`,modified_by) VALUES ('$booking_id',1,'$op_rate_id','$operator_package','$op_pickup_date','$op_pickup_time','$op_drop_date','$op_drop_time','$op_hours_done',0,'$op_hours_done','$op_allowed_hrs','$op_extra_hours','$op_rate_per_hr','$op_extra_hours_charge','$op_start_km','$op_end_km','$op_total_km','$op_allowed_km','$op_extra_kms','$op_rate_per_km','$op_extra_kms_charge',0,'$op_driver','$op_extras','$op_base_rate','$op_total_ex_tax','$op_tax_rate','$op_tax','$op_extra_fuel_charge','$op_tds', '$op_net_payable','$op_total',1,1,'','','','',NULL,NULL,1,'$bill_number',0,NOW(),NOW(),'$auth_id')");
                				
            				}
            			
            		        if(mysqli_error($this->db)){
                    				    mysqli_rollback($this->db); 
                        				$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                        $this->response($this->json($response), 200);
                    			}  
                    			
            			
        				if(mysqli_error($this->db))
        				{
        				    mysqli_rollback($this->db); 
        				    $response = array('success' => "0", 'error' => " operator_invoices - ". mysqli_error($this->db) );
                            $this->response($this->json($response), 200);
        				}else{
        				     mysqli_commit($this->db);
        				    $response = array('success' => "1", 'error' => "",'response'=>"Invoice Created." );
                            $this->response($this->json($response), 200);
        				}
        			}
        	}
	
        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function createInvoiceOutstation($request,$auth_id,$update_op_invoice,$operatorRateId){
        try{
          
        	$booking_id = $request['booking_id'];
        	$city = $request['city_name'];
        	$pickup_date = $request['pickup_date'];
        	$pickup_time = $request['pickup_time'];
        	$drop_date = $request['drop_date'];
        	$drop_time = $request['drop_time'];
        	$start_km = $request['start_km'];
        	$end_km = $request['end_km'];
        	$extras = $request['extras'];
        	$billed_by_operator = $request['billed_by_operator'];
        	$bill_number = mysqli_escape_string($this->db,$request['bill_number']);
        	$operator_package = $request['operator_package'];
        	$comment_level_1 = mysqli_escape_string($this->db,$request['comment_level_1']);
        	$adjustment_level_1 = $request['adjustment_level_1'];
        	if(!$adjustment_level_1)
		    $adjustment_level_1 = 0;
        	$level_1_by = "Vinod Singh";
        	$comment_level_2 = trim(mysqli_escape_string($this->db,$request['comment_level_2']));
        	$adjustment_level_2 = $request['adjustment_level_2'];
        	$level_2_by = "Ankit Gupta";
        	$operator_tds = $request['operator_tds'];
        	$amount_payable_level_2 = $request['amount_payable_level_2'];
        	$operator_bill_date = $request['operator_bill_date'];
        	$is_operator_slip_provided = $request['is_operator_slip_provided'];
        	$is_operator_bill_provided = $request['is_operator_bill_provided'];
        	$recorded_base_package = $request['recorded_base_package'];
        	$recorded_extra_kms_charge = $request['recorded_extra_kms_charge'];
        	$recorded_extra_hours_charge = $request['recorded_extra_hours_charge'];
        	$recorded_driver_allowance = $request['recorded_driver_allowance'];
        	$recorded_fuel_charge = $request['recorded_fuel_charge'];
        	$op_extras = $request['op_extras'];
        	$op_pickup_date = $request['op_pickup_date'];
        	$op_pickup_time = $request['op_pickup_time'];
        	$op_drop_date = $request['op_drop_date'];
        	$op_drop_time = $request['op_drop_time'];
        	$op_start_km = $request['op_start_km'];
        	$op_end_km = $request['op_end_km'];
        	$duty_slip = $request['duty_slip'];
        	$admin_billing_state_id = $request['billing_state_id'];
        	$operator_gst_state_id = $request['operator_gst_state_id'];
        	if($admin_billing_state_id==$operator_gst_state_id){
            	$operator_igst = $request['operator_gst'];
            	$operator_cgst = 0;
            	$operator_sgst = 0;
        	}else{
        	 	$operator_igst = 0;
            	$operator_cgst = $request['operator_gst']/2;
            	$operator_sgst = $request['operator_gst']/2;   
        	}
        	$is_bill_id_available = 0;
        	if($billed_by_operator > 0)
        	{
        		$is_bill_id_available = 1;
        	}
        
        	$advance_paid = 0;
        
        	$op_pickup_datetime = $op_pickup_date." ".$op_pickup_time;
        	$op_drop_datetime = $op_drop_date." ".$op_drop_time;
        
        	$is_op_payment_advance = 0;
        	if($advance_paid != 0)
        	{
        		$is_op_payment_advance = 1;
        	}
        	
        	$is_night_rate = 0;
        	$admin_id = 1;
        	$is_extra_driver_charge_applied = 0;
        	$deduct_one_day = 0;
        	$op_deduct_one_day = 0;


            // validate HH:MM format
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $drop_time)) {
                $this->response($this->json([
                    'success' => "0",
                    'error'   => 'Invalid drop time'
                ]), 200);
            }
            
            // split HH:MM
            list($h, $m) = explode(':', $drop_time);
            $h = (int)$h;
            $m = (int)$m;
            
            // deduct day if between 00:00–00:30
            if ($h === 0 && $m <= 30) {
                $deduct_one_day = 1;
            }
            
            // night rate
            if ($h < 7 || $h >= 22) {
                $is_night_rate = 1;
            }
            
            $drop_time = sprintf('%02d:%02d', $h, $m);
        
        	if (strlen($drop_time) > 8 || strlen($h) > 2 || strlen($m) > 2 || $h > 23 || $m > 59)  //Wrong Time
        	{
        		$response = array('success' => "0", 'error' => "Please check drop time - $drop_time");
                $this->response($this->json($response), 200);
        	}
        	
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $pickup_time)) {
                $this->response($this->json([
                    'success' => "0",
                    'error'   => "Please check pickup time - $pickup_time"
                ]), 200);
            }
            
            list($h, $m) = explode(':', $pickup_time);
            $h = (int)$h;
            $m = (int)$m;
            
            if ($h < 7 || $h >= 22) {
                $is_night_rate = 1;
            }
            
            $pickup_time = sprintf('%02d:%02d', $h, $m);

        	if (strlen($pickup_time) > 8 || strlen($h) > 2 || strlen($m) > 2)  //Wrong Time
        	{
        		$response = array('success' => "0", 'error' => "Please check pickup time - $pickup_time");
                $this->response($this->json($response), 200);
        	}
        
        	$pickup_datetime = $pickup_date . " " . $pickup_time;
        	$drop_datetime = $drop_date." ".$drop_time;
        	
        	$is_op_payment_advance = 0;
        
        	if($advance_paid != 0)
        	{
        		$is_op_payment_advance = 1;
        	}
        
        	$h = floor($operator_pickup_time * 24);
        	$m = round(((($operator_pickup_time * 24) - $h) * 60),0);
        	if($m >= 59)
        	{
        		$h = $h+1;
        		$m = 0;
        	}
        
        	if (!$m)
        		$m = "00";
        	else
        		$m = (string)$m;
        	if(strlen($h) == 1)
        		$h = "0".$h;
        	if(strlen($m) == 1)
        		$m = "0".$m;
        	$operator_pickup_time = $h.':'.$m;
        
        	$h = floor($operator_drop_time * 24);
        	$m = round(((($operator_drop_time * 24) - $h) * 60),0);
        	if($m >= 59)
        	{
        		$h = $h+1;
        		$m = 0;
        	}
        
        	if (!$m)
        		$m = "00";
        	else
        		$m = (string)$m;
        	if(strlen($h) == 1)
        		$h = "0".$h;
        	if(strlen($m) == 1)
        		$m = "0".$m;
        	$operator_drop_time = $h.':'.$m;
        	//End - Operator Drop Time
        	
        	$operator_pickup_datetime = $pickup_date . " " . $operator_pickup_time;
        	$operator_drop_datetime = $drop_date." ".$operator_drop_time;
        
        	$hourdiff = ceil((strtotime($drop_datetime) - strtotime($pickup_datetime))/3600);
        
        // 	if($update_op_invoice != '1')
        // 	{
        		if($hourdiff < 0)
        		{
        			$response = array('success' => "0", 'error' => "Please check pickup datetime and drop datetime");
                    $this->response($this->json($response), 200);
        		}
        
        		$total_km = $end_km - $start_km;
        		if($total_km < 0)
        		{
        			$response = array('success' => "0", 'error' => "Please check start km and end km");
                    $this->response($this->json($response), 200);
        		}
        		
        		$op_total_km = $op_end_km - $op_start_km;

        		if($op_total_km < 0)
        		{
        			$response = array('success' => "0", 'error' => "Please check operator start km and end km");
                    $this->response($this->json($response), 200);
        		}
        // 	}
        	
        	$driver_days = $this->getWeekDays($pickup_date,$drop_date);
        	$op_driver_days = $this->getWeekDays($op_pickup_date,$op_drop_date);
        	
        	$days = $driver_days;
        	$op_days = $op_driver_days;
        
        	if($deduct_one_day)
        		$days = $days - 1;
        		
        	if($op_deduct_one_day)
        		$op_days = $op_days - 1;
        	
        	$is_extra_driver_charge_applied = 0;
        	mysqli_begin_transaction($this->db);
        	$query = "SELECT b.operator_id, b.operator_rate_id, b.taxi_type_id, b.tour_type `tour_type_operator`, b.city_id, b.days,b.is_assign,b.admin_id, b.is_extra_driver_charge_applied,b.extra_driver_allowance,
						r.id, r.tour_type, r.package_name, r.kms,r.hours,r.km_rate,r.hour_rate,r.base_rate,r.night_rate, a.billing_state_id, b.billing_entity, a.gst_id, be.gst_id `entity_gst_id` from bookings `b`
						left join rates `r` on r.id = b.rate_id
						left join admins `a` on b.admin_id = a.id
						left join billing_entities `be` on be.admin_id = b.admin_id and be.entity_name = b.billing_entity where b.id = '$booking_id'";
						
        	$sql = mysqli_query($this->db,$query);
        
        	if(mysqli_num_rows($sql) > 0)
        	{
    		$rlt = mysqli_fetch_array($sql);
    		if($rlt['tour_type'] == '1')
    		{
    			$response = array('success' => "0", 'error' => "Local Tour");
                $this->response($this->json($response), 200);
    		}
    
    		if($rlt['is_assign'] == '0')
    		{
    			$response = array('success' => "0", 'error' => "Not Yet Assigned");
                $this->response($this->json($response), 200);
    		}
    
    		$operator_id = $rlt['operator_id'];
    		$op_rate_id = $rlt['operator_rate_id'];
    		if($op_rate_id =='' || $op_rate_id==0){
                $op_rate_id=$operatorRateId;
                mysqli_query($this->db,"UPDATE bookings set operator_rate_id='$op_rate_id' where id='$booking_id'");
            }
            
    	    if($op_rate_id =='' || $op_rate_id==0){
            	$response = array('success' => "0", 'error' => "Operator package not assigned correctly. please check.");
                $this->response($this->json($response), 200);
            }
            
    		$taxi_type_id = $rlt['taxi_type_id'];
    		$tour_type = $rlt['tour_type_operator'];
    		$city_id = $rlt['city_id'];
    		$is_extra_driver_charge_applied = $rlt['is_extra_driver_charge_applied'];
    		$extra_driver_allowance = $rlt['extra_driver_allowance'];
    
    		$allowed_km = $rlt['kms'] * $days;
    
    		$rate_per_km = $rlt['km_rate'];
                    $base_rate = $rlt['base_rate'];
                    $driver = 0;
                    
                    if($rate_per_km == 0) //Is Fixed rate
                    {
                        $base_rate = $rlt['base_rate'] * 1;
                        $driver = $rlt['night_rate'];
                    }
                    else
                    {
                        $base_rate = $rlt['base_rate'] * $days;
                        $driver = $rlt['night_rate'] * $driver_days;
                        if($admin_id != '1')
                                $driver = $rlt['night_rate'] * $days;
    
                        if($is_extra_driver_charge_applied)
                                $driver = $extra_driver_allowance * $driver_days;
                    }
            		$rate_id = $rlt['id'];
            		$admin_id = $rlt['admin_id'];
            		$package_name = $rlt['package_name'];

            		$extra_kms = $total_km - $allowed_km;
            		if((int)$extra_kms < 0)
            			$extra_kms = 0;
            			
            		$extra_kms_charge = $extra_kms * $rate_per_km;
            
            		$total_ex_tax = $base_rate + $extra_kms_charge + $driver;
            		$tax_rate = 18;
            		$igst_rate = 18;
            		$cgst_rate = 9;
            		$sgst_rate = 9;
                            
            		if($admin_id == '1')
            		{
            			$igst_rate = 0;
            			$cgst_rate = 0;
            			$sgst_rate = 0;
            		}
            
            		if($admin_id == '12')
            		{
            			$igst_rate = 12;
            			$cgst_rate = 0;
            			$sgst_rate = 0;
            		}
            		
            		$igst = 0;
            		$cgst = 0;
            		$sgst = 0;
            		$mgmt_fee_igst_rate = 0;
            		$mgmt_fee_cgst_rate = 0;
            		$mgmt_fee_sgst_rate = 0;
            		$mgmt_fee_igst = 0;
            		$mgmt_fee_cgst = 0;
            		$mgmt_fee_sgst = 0;
            		$taxivaxi_tax_rate = 0;
            		$taxivaxi_tax_charge = 0;
            		
            		$gst_id = '';
            		$gst_code = '';
            			
            		if(!$rlt['entity_gst_id'])
            			$gst_id = $rlt['gst_id'];
            		else
            			$gst_id = $rlt['entity_gst_id'];
            			
            		if($gst_id != '')	
            			$gst_code = substr($gst_id,0,2);
            		
            		if($gst_code != '07')
            		{
            			$cgst_rate = 0;
            			$sgst_rate = 0;
            			$tax_rate = $igst_rate;
            			$igst = ($total_ex_tax * $igst_rate)/100;
            			$tax = $igst;
            		}
            		else
            		{
            			$igst_rate = 0;
            			$tax_rate = $cgst_rate + $sgst_rate;
            			$cgst = ($total_ex_tax * $cgst_rate)/100;
            			$sgst = ($total_ex_tax * $sgst_rate)/100;
            			$tax = $cgst + $sgst;
            		}
            
            		$total = $total_ex_tax + $tax + $extras;
    
            		if($admin_id == '1')
            		{
            			$taxivaxi_rate = 100; //Management Fee Rate
            			$taxivaxi_charge = 100; //Management Fee
            			
            			$mgmt_fee_igst_rate = 18;
            			$taxivaxi_tax_rate = $mgmt_fee_igst_rate;
            			$mgmt_fee_igst = (($taxivaxi_charge + $total) * $mgmt_fee_igst_rate)/100;
            			$taxivaxi_tax_charge = $mgmt_fee_igst;
            		}
            		else
            		{
            			$taxivaxi_rate = 0; //Management Fee Rate
            			$taxivaxi_charge = 0; //Management Fee
            		}
            
            		$sub_total = $total + $taxivaxi_charge + $taxivaxi_tax_charge;
            
            		if($admin_id == '1')
            			$status = 1;
            		else
            			$status = 1;
            		//Check if invoice already exist
            		$sql = mysqli_query($this->db,"select id,is_billed,status from invoice where booking_id = '$booking_id'");
            		if(mysqli_num_rows($sql) > 0)
            		{
            			$rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
            			$invoice_id = $rlt['id'];
            			$is_billed = $rlt['is_billed'];
            			$invoice_status = $rlt['status'];
            			if($invoice_status<=3){
                        $sqltt=mysqli_query($this->db,"select pickup_date,pickup_time,drop_date,drop_time,start_km,end_km,extras,base_rate,allowed_hrs,allowed_kms,km_rate,hour_rate,driver from invoice where booking_id='$booking_id' LIMIT 1");
                			 if(mysqli_num_rows($sqltt) > 0)
                    		{
                        		$rltt = mysqli_fetch_array($sqltt,MYSQLI_ASSOC);
                        	
                        		if($pickup_date!=$rltt['pickup_date'] || $pickup_time!=$rltt['pickup_time'] || $drop_date!=$rltt['drop_date'] || $drop_time!=$rltt['drop_time'] || $start_km!=$rltt['start_km'] || $end_km!=$rltt['end_km'] || $extras!=$rltt['extras'] || $base_rate!=$rltt['base_rate'] || $allowed_hrs!=$rltt['allowed_hrs'] || $allowed_km!=$rltt['allowed_kms'] || $rate_per_hr!=$rltt['hour_rate'] || $rate_per_km!=$rltt['km_rate'] || $driver!=$rltt['driver']){
                    		    mysqli_query($this->db,"UPDATE invoice set pickup_date='$pickup_date',pickup_time='$pickup_time',drop_date='$drop_date',drop_time='$drop_time',hours_done='$days',
                    			start_km='$start_km',end_km='$end_km',kms_done='$total_km',extra_kms='$extra_kms',allowed_kms='$allowed_km',
                    			extra_kms_charge='$extra_kms_charge',driver='$driver',extras='$extras',base_rate='$base_rate',total_ex_tax='$total_ex_tax',tax_rate='$tax_rate',tax='$tax',total='$total',taxivaxi_rate='$taxivaxi_rate',taxivaxi_charge='$taxivaxi_charge',
                    			taxivaxi_tax_charge='$taxivaxi_tax_charge',sub_total='$sub_total',igst='$igst', cgst='$cgst', sgst='$sgst', mgmt_fee_igst='$mgmt_fee_igst', mgmt_fee_cgst='$mgmt_fee_cgst', mgmt_fee_sgst='$mgmt_fee_sgst',km_rate='$rate_per_km' where booking_id='$booking_id'");
        
                                if(mysqli_error($this->db)){
                    				mysqli_rollback($this->db); 
                        			$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                    $this->response($this->json($response), 200);
                    			}
                    			
                    			if($duty_slip==''){
                            	    mysqli_query($this->db,"UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id',billed_by_operator = '$billed_by_operator',is_op_slip_provided = '$is_operator_slip_provided', is_op_bill_provided = '$is_operator_bill_provided', op_bill_number = '$bill_number', duty_slip_status = 4 WHERE id = '$booking_id'");
                                }else{
                                    	mysqli_query($this->db,"UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id',billed_by_operator = '$billed_by_operator',is_op_slip_provided = '$is_operator_slip_provided', is_op_bill_provided = '$is_operator_bill_provided', op_bill_number = '$bill_number', duty_slip_status = 4,duty_slip='$duty_slip' WHERE id = '$booking_id'");
                                }
                    		
                    			if(mysqli_error($this->db)){
                    				    mysqli_rollback($this->db); 
                        				$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                        $this->response($this->json($response), 200);
                    			}
                    			mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id,action) VALUES ('$invoice_id','$auth_id','edited')");
            			
                    		}
                		}
                        }
            		}
            
            		else
            		{
            		
            			mysqli_query($this->db,"INSERT INTO invoice(booking_id,tour_type,rate_id,rate_name,pickup_date,pickup_time,drop_date,drop_time,
            					hours_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,driver,extras,base_rate,total_ex_tax,tax_rate,tax,
            					total,taxivaxi_rate,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_tax_charge,sub_total,igst_rate, cgst_rate, sgst_rate, igst, cgst, sgst, mgmt_fee_igst_rate, mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, mgmt_fee_sgst, status, remarks)
            				    VALUES ('$booking_id','Outstation','$rate_id','$package_name','$pickup_date','$pickup_time','$drop_date',
            					'$drop_time','$days','0','0','0','0','$start_km','$end_km','$total_km','$allowed_km','$extra_kms','$rate_per_km','$extra_kms_charge','$driver','$extras','$base_rate','$total_ex_tax','$tax_rate','$tax',
            					'$total','$taxivaxi_rate','$taxivaxi_charge','$taxivaxi_tax_rate','$taxivaxi_tax_charge','$sub_total','$igst_rate', '$cgst_rate', '$sgst_rate', '$igst', '$cgst', '$sgst', '$mgmt_fee_igst_rate', '$mgmt_fee_cgst_rate', '$mgmt_fee_sgst_rate', '$mgmt_fee_igst', '$mgmt_fee_cgst', '$mgmt_fee_sgst','$status','$remarks')");
            					
            			$invoice_id = mysqli_insert_id($this->db);
            			if($invoice_id) 
            			{
            			    if($duty_slip==''){
            			        mysqli_query($this->db,"UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id',billed_by_operator = '$billed_by_operator',is_op_slip_provided = '$is_operator_slip_provided', is_op_bill_provided = '$is_operator_bill_provided', op_bill_number = '$bill_number', duty_slip_status = 4 WHERE id = '$booking_id'");
            			    }else{
            			        mysqli_query($this->db,"UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id',billed_by_operator = '$billed_by_operator',is_op_slip_provided = '$is_operator_slip_provided', is_op_bill_provided = '$is_operator_bill_provided', op_bill_number = '$bill_number', duty_slip_status = 4,duty_slip='$duty_slip' WHERE id = '$booking_id'");
            			    }
            				
                            if(mysqli_error($this->db)){
            				    mysqli_rollback($this->db); 
                				$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
            				}
            				mysqli_query($this->db,"INSERT INTO duty_slip_log (booking_id, uploaded_by, uploaded_date) VALUES ('$booking_id', '$auth_id', now()) ON DUPLICATE KEY UPDATE uploaded_by = '$auth_id', uploaded_date = now()");
            
            				mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id) VALUES ('$invoice_id','$auth_id')");
            			}
            			else
            			{
            			    mysqli_rollback($this->db); 
            				$response = array('success' => "0", 'error' => mysqli_error($this->db));
                            $this->response($this->json($response), 200);
            			}
            
            		}
    
            			$sql_tds = mysqli_query($this->db, "SELECT tds_rate, night_start_time, night_end_time, gst_id from operators where id='$operator_id'");
            			$rlt_tds = mysqli_fetch_array($sql_tds, MYSQLI_ASSOC);
            			$op_tds_rate = floatval($rlt_tds['tds_rate']);
            			$op_gst_id = $rlt_tds['gst_id'];
            			
            			if(is_null($op_tds_rate))
            				$op_tds_rate = floatval(0);
    
            			$sql_o = mysqli_query($this->db, "SELECT * from operator_rates where id = '$op_rate_id'");
            
            			$op_base_rate = 0;
            			$op_extra_kms_charge = 0;
            			$op_extra_fuel_charge = 0;
            			$op_extra_hours_charge = 0;
            			$op_driver = 0;
            			$op_total_ex_tax = 0;
            			$op_tax = 0;
            			$op_tds = 0;
            			$op_total = 0;
            			$op_net_payable = 0;
            			if(mysqli_num_rows($sql_o) > 0)
            			{
            				$result_o = mysqli_fetch_array($sql_o,MYSQLI_ASSOC);
            				
            				$op_allowed_km = $result_o['kms'] * $op_days;
            				$op_rate_per_km = $result_o['km_rate'];
            				$op_base_rate = $result_o['base_rate'] * $op_days;
            				$op_night_rate = $result_o['night_rate'];
            				$op_fuel_rate = $result_o['fuel_rate'];
            				if(!$op_fuel_rate)
            					$op_fuel_rate = 0;
            
            				$op_extra_kms = $op_total_km - $op_allowed_km;
            					
            				if((int)$op_extra_kms < 0)
            					$op_extra_kms = 0;
            
            				$op_extra_kms_charge = $op_extra_kms * $op_rate_per_km;
            				
            				$op_extra_fuel_charge = $op_extra_kms * $op_fuel_rate;
            				if($op_night_rate)
            					$op_driver = $op_night_rate * $op_days;
            				else
            					$op_driver = 0;
            
            				$op_total_ex_tax = $op_base_rate + $op_extra_kms_charge + $op_extra_fuel_charge + $op_driver;
    
            				$op_tax_rate = 5;
            				
            				if($op_gst_id)
            				{
            					$op_tax = round(($op_total_ex_tax * $op_tax_rate)/100,2);
            				}
            				else 
            				{
            					$op_tax = floatval(0);
            				}
            				
            				$op_tds = ( ($op_total_ex_tax + $op_extras) * $op_tds_rate ) / 100 ;
						$op_total = ($op_total_ex_tax + $op_extras + $op_tax);
            				$op_net_payable = $op_total - $op_tds;
            			}
            			
            			if($update_op_invoice == '1')
            			{
            				mysqli_query($this->db, "UPDATE operator_self_invoices SET bill_amount = '$billed_by_operator', bill_number = '$bill_number', comment_level_1 = '$comment_level_1', adjustment_level_1 = '$adjustment_level_1', level_1_by = '$level_1_by', comment_level_2 = '$comment_level_2', adjustment_level_2 = '$adjustment_level_2', level_2_by = '$level_2_by',
            						igst = '$operator_igst', cgst = '$operator_cgst', sgst = '$operator_sgst', tds = '$operator_tds', amount_payable_level_2 = '$amount_payable_level_2', operator_bill_date = '$operator_bill_date',
								recorded_base_package = '$recorded_base_package', recorded_extra_kms_charge = '$recorded_extra_kms_charge', recorded_extra_hours_charge = '$recorded_extra_hours_charge', recorded_driver_allowance = '$recorded_driver_allowance', recorded_fuel_charge = '$recorded_fuel_charge', system_operator_amount_extras = '$op_extras', is_bill_id_available = '$is_bill_id_available',invoice_approval_status=1, 
            						pickup_date='$op_pickup_date',pickup_time='$op_pickup_time',drop_date='$op_drop_date',drop_time='$op_drop_time',start_km='$op_start_km',
            						end_km='$op_end_km',modified_by = '$auth_id' WHERE booking_id = '$booking_id'");
                            
                            if(mysqli_error($this->db)){
            				    mysqli_rollback($this->db); 
                				$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
            				}
            				
            				mysqli_query($this->db, "UPDATE operator_invoices SET bill_id = '$bill_number', extras = '$op_extras',pickup_date='$op_pickup_date',pickup_time='$op_pickup_time',drop_date='$op_drop_date',drop_time='$op_drop_time',days_done='$op_days',
            				extra_hours='$op_extra_hours',extra_hours_charge='$op_extra_hours_charge',start_km='$op_start_km',end_km='$op_end_km',kms_done='$op_total_km',extra_kms='$op_extra_kms',extra_kms_charge='$op_extra_kms_charge',driver='$op_driver',
            				base_rate='$op_base_rate',total_ex_tax='$op_total_ex_tax',tax='$op_tax',fuel_allowance='$op_extra_fuel_charge',tds='$op_tds',payable_amount='$op_net_payable',sub_total='$op_total',allowed_kms='$op_allowed_km',modified_by='$auth_id'
            				WHERE booking_id = '$booking_id' AND COALESCE(is_cancelled, 0) <> 1");
        				
            			if(mysqli_error($this->db)){
            			    mysqli_rollback($this->db); 
                			$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
						}

						mysqli_query($this->db, "UPDATE `invoice` i
							INNER JOIN bookings b ON b.invoice_id = i.id
							SET i.extras = '$extras'
							WHERE b.id = '$booking_id'");

						if(mysqli_error($this->db)){
							mysqli_rollback($this->db);
							$response = array('success' => "0", 'error' => "invoice - ".mysqli_error($this->db));
							$this->response($this->json($response), 200);
						}else{
            			     mysqli_commit($this->db);
            			    	$response = array('success' => "1", 'error' => "","response"=>"Invoice Updated Successfully.");
                                $this->response($this->json($response), 200);
            				}
            			}
            			else
            			{
            				mysqli_query($this->db,"INSERT INTO operator_self_invoices(booking_id, city, pickup_date, pickup_time, drop_date, drop_time, start_km, end_km, bill_amount, bill_number, package_name,comment_level_1, adjustment_level_1, level_1_by, comment_level_2, adjustment_level_2, level_2_by,
            					igst,cgst,sgst,tds,amount_payable_level_2,operator_bill_date,recorded_base_package, recorded_extra_kms_charge, recorded_extra_hours_charge, recorded_driver_allowance, recorded_fuel_charge,
            					system_operator_amount_base, system_operator_amount_extra_kms, system_operator_amount_extra_hours,system_operator_amount_driver_allowance, system_operator_amount_fuel_allowance, system_operator_amount_extras,
            					system_operator_amount_ex_tax, system_operator_amount_tax, system_operator_amount_tds, system_operator_amount, is_bill_id_available,invoice_approval_status)
            					VALUES ('$booking_id','$city', '$op_pickup_date', '$op_pickup_time', '$op_drop_date', '$op_drop_time', '$op_start_km', '$op_end_km', '$billed_by_operator','$bill_number','$operator_package',
            						'$comment_level_1','$adjustment_level_1','$level_1_by','$comment_level_2','$adjustment_level_2','$level_2_by',
            						'$operator_igst','$operator_cgst','$operator_sgst','$operator_tds','$amount_payable_level_2','$operator_bill_date',
            						'$recorded_base_package','$recorded_extra_kms_charge','$recorded_extra_hours_charge','$recorded_driver_allowance','$recorded_fuel_charge',
            						'$op_base_rate', '$op_extra_kms_charge', '$op_extra_hours_charge','$op_driver', '$op_extra_fuel_charge', '$op_extras',
            						'$op_total_ex_tax', '$op_tax', '$op_tds', '$op_total', '$is_bill_id_available',1)");
            						
            				if(mysqli_error($this->db)){
            				    mysqli_rollback($this->db); 
                				$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
            				}
            
            				mysqli_query($this->db,"INSERT INTO `operator_invoices`(`booking_id`, `tour_type`, `rate_id`, `package_name`, `pickup_date`, `pickup_time`, `drop_date`, `drop_time`, `days_or_hours_done`, `days_done`, `hours_done`, `allowed_hrs`, `extra_hours`, `hour_rate`, `extra_hours_charge`, `start_km`, `end_km`, `kms_done`, `allowed_kms`, `extra_kms`, `km_rate`, `extra_kms_charge`,
            				`parking`, `driver`, `extras`, `base_rate`, `total_ex_tax`, `tax_rate`, `tax`, `fuel_allowance`, `tds`, `payable_amount`, `sub_total`, `status`, `previous_status`, `comment_operator`, `comment_taxivaxi`, `taxivaxi_approved_time`, `taxivaxi_reject_time`, `is_billed`, `bill_id`, `is_paid`, `created`, `modified`,modified_by) VALUES ('$booking_id',2,'$op_rate_id','$operator_package','$op_pickup_date','$op_pickup_time','$op_drop_date','$op_drop_time','0','$op_days',0,'0','0','0','$op_extra_hours_charge','$op_start_km','$op_end_km','$op_total_km','$op_allowed_km','$op_extra_kms','$op_rate_per_km','$op_extra_kms_charge',0,'$op_driver','$op_extras','$op_base_rate','$op_total_ex_tax','$op_tax_rate','$op_tax','$op_extra_fuel_charge','$op_tds', '$op_net_payable', '$op_total',1,1,'','',NULL,NULL,1,'$bill_number',0,NOW(),NOW(),'$auth_id')");
            			    
            			    $sql_op_inv = mysqli_query($this->db, "SELECT id FROM operator_invoices WHERE booking_id = '$booking_id' LIMIT 1");
            				if(mysqli_num_rows($sql_op_inv) > 0){
                                mysqli_query($this->db,"UPDATE `operator_invoices` SET `tour_type` = 2,`rate_id` = '$op_rate_id', `package_name` = '$operator_package',`pickup_date` = '$op_pickup_date',`pickup_time` = '$op_pickup_time',`drop_date` = '$op_drop_date',`drop_time` = '$op_drop_time',`days_or_hours_done` = '0',`days_done` = '$op_days',`hours_done` = 0,`allowed_hrs` = '0', `extra_hours` = '0',`hour_rate` = '0',`extra_hours_charge` = '$op_extra_hours_charge',`start_km` = '$op_start_km',`end_km` = '$op_end_km',`kms_done` = '$op_total_km',`allowed_kms` = '$op_allowed_km',`extra_kms` = '$op_extra_kms',
                                `km_rate` = '$op_rate_per_km',`extra_kms_charge` = '$op_extra_kms_charge', `parking` = 0,`driver` = '$op_driver',`extras` = '$op_extras', `base_rate` = '$op_base_rate',`total_ex_tax` = '$op_total_ex_tax',`tax_rate` = '$op_tax_rate',`tax` = '$op_tax',`fuel_allowance` = '$op_extra_fuel_charge',`tds` = '$op_tds',`payable_amount` = '$op_net_payable', `sub_total` = '$op_total',`status` = 1,`bill_id` = '$bill_number',`modified` = NOW(),`modified_by` = '$auth_id' WHERE `booking_id` = '$booking_id' AND COALESCE(is_cancelled, 0) <> 1");

            				}else{
            				  	mysqli_query($this->db,"INSERT INTO `operator_invoices`(`booking_id`, `tour_type`, `rate_id`, `package_name`, `pickup_date`, `pickup_time`, `drop_date`, `drop_time`, `days_or_hours_done`, `days_done`, `hours_done`, `allowed_hrs`, `extra_hours`, `hour_rate`, `extra_hours_charge`, `start_km`, `end_km`, `kms_done`, `allowed_kms`, `extra_kms`, `km_rate`, `extra_kms_charge`,`parking`, `driver`, `extras`, `base_rate`, `total_ex_tax`, `tax_rate`, `tax`, `fuel_allowance`, `tds`, `payable_amount`, `sub_total`, `status`, `previous_status`, `comment_operator`, `comment_taxivaxi`, `taxivaxi_approved_time`, `taxivaxi_reject_time`, `is_billed`, `bill_id`, `is_paid`, `created`, `modified`,modified_by) VALUES ('$booking_id',2,'$op_rate_id','$operator_package','$op_pickup_date','$op_pickup_time','$op_drop_date','$op_drop_time','0','$op_days',0,'0','0','0','$op_extra_hours_charge','$op_start_km','$op_end_km','$op_total_km','$op_allowed_km','$op_extra_kms','$op_rate_per_km','$op_extra_kms_charge',0,'$op_driver','$op_extras','$op_base_rate','$op_total_ex_tax','$op_tax_rate','$op_tax','$op_extra_fuel_charge','$op_tds', '$op_net_payable', '$op_total',1,1,'','',NULL,NULL,1,'$bill_number',0,NOW(),NOW(),'$auth_id')");
            				}
            				
            				if(mysqli_error($this->db)){
            				    mysqli_rollback($this->db); 
                				$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
            				}else{
            				     mysqli_commit($this->db);
            				    $response = array('success' => "1", 'error' => "","response"=>"Invoice Created.");
                                $this->response($this->json($response), 200);
            				}
            			}
            	}
            else
        	{
        		$response = array('success' => "0", 'error' => "Booking/Rate does not exist");
                $this->response($this->json($response), 200);
        	}

        	
	
        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    function getOperatorNightCharge($op_pickup_time, $op_drop_time, $op_night_start_time, $op_night_end_time, $op_night_rate)
    {
    	if((strtotime($op_pickup_time) >= strtotime($op_night_start_time) && strtotime($op_pickup_time) <= strtotime($op_night_end_time)) || (strtotime($op_drop_time) >= strtotime($op_night_start_time) && strtotime($op_drop_time) <= strtotime($op_night_end_time)))
    	{
    		if($op_night_rate)
    			return floatval($op_night_rate);
    		else
    			return floatval(0);
    	}	
    	else
    		return floatval(0);
    }
    
    function getWeekDays($date1,$date2)
    {
    	$start = new DateTime($date1);
    	$end = new DateTime($date2);
    	$oneday = new DateInterval("P1D");
    
    	$days = array();
    	foreach(new DatePeriod($start, $oneday, $end->add($oneday)) as $day) {
    	    $day_num = $day->format("N"); /* 'N' number days 1 (mon) to 7 (sun) */
    	    $days[] = getWeekDay($day->format("Y-m-d"),'w');
    	}
    	return count($days);
    }
        
    private function approveInvoice(){
        try{
           
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            // Invoice audit triggers record the admin acting through this API.
            $audit_user = mysqli_real_escape_string($this->db, (string) $admin_id);
            if (!mysqli_query($this->db, "SET @app_user = '$audit_user'")) {
                $response = array('success' => "0", 'error' => "Unable to initialize invoice audit logging");
                $this->response($this->json($response), 500);
            }
            $booking_ids = $this->_request['bookingId'];
            $booking_id_array = explode(',', $booking_ids); 
           
            foreach($booking_id_array as $booking_id){
            
            $sql_b = mysqli_query($this->db, "SELECT * FROM unapproved_operator_invoices where booking_id='$booking_id' LIMIT 1");
            if (mysqli_num_rows($sql_b) == 0) {
                continue; 
            }
            if (mysqli_num_rows($sql_b) > 0) {
                $rlt = mysqli_fetch_array($sql_b, MYSQLI_ASSOC);
                
                $sql_a = mysqli_query($this->db, "UPDATE operator_self_invoices SET is_approved_by_cotrav_admin=1,recorded_base_package='".$rlt['recorded_base_package']."',recorded_extra_hours_charge='".$rlt['recorded_extra_hours_charge']."',
                recorded_extra_kms_charge='".$rlt['recorded_extra_kms_charge']."',recorded_driver_allowance='".$rlt['recorded_driver_allowance']."',igst='".$rlt['igst']."',cgst='".$rlt['cgst']."',sgst='".$rlt['sgst']."',
                amount_payable_level_2='".$rlt['amount_payable_level_2']."',recorded_fuel_charge='".$rlt['recorded_fuel_charge']."',adjustment_level_2='".$rlt['adjustment_level_2']."',operator_bill_date='".$rlt['operator_bill_date']."',bill_amount='".$rlt['bill_amount']."',
                total_ex_tax='".$rlt['op_total_ex_tax']."',bill_number='".$rlt['bill_number']."',operator_comment='".$rlt['op_comment']."', modified_by='$admin_id' where booking_id='$booking_id'");
                
                $sql_b = mysqli_query($this->db, "UPDATE operator_invoices SET base_rate='".$rlt['base_rate']."',total_ex_tax='".$rlt['total_ex_tax']."',tax='".$rlt['tax']."',
                extra_hours_charge='".$rlt['extra_hours_charge']."',extra_kms_charge='".$rlt['extra_kms_charge']."',driver='".$rlt['driver']."',fuel_allowance='".$rlt['fuel_allowance']."',extras='".$rlt['op_extras']."',total_ex_tax='".$rlt['total_ex_tax']."',sub_total='".$rlt['sub_total']."'
                where booking_id='$booking_id'");
                
                if($rlt['bill_amount'] > 0){
                    mysqli_query($this->db, "UPDATE operator_self_invoices SET is_bill_id_available=1, modified_by = '$admin_id' where booking_id='$booking_id'");
                }
                
                mysqli_query($this->db,"update invoice set extras='".$rlt['extras']."' where booking_id='$booking_id'");
                
                mysqli_query($this->db,"DELETE FROM unapproved_operator_invoices where booking_id='$booking_id'");

            }
            }
                 $success = array('success' => "1", "error" => "", "response" => "Invoice Approved Successfully");
                $this->response($this->json($success), 200);

        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function normalizeUsageReconciliationValue($field, $value) {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }

        $value = trim((string)$value);
        if ($field === 'pickup_date' || $field === 'drop_date') {
            $timestamp = strtotime($value);
            return $timestamp === false ? strtolower($value) : date('Y-m-d', $timestamp);
        }

        if ($field === 'pickup_time' || $field === 'drop_time') {
            $timestamp = strtotime($value);
            return $timestamp === false ? strtolower($value) : date('H:i:s', $timestamp);
        }

        return is_numeric($value) ? round(floatval($value), 2) : strtolower($value);
    }

    private function usageReconciliationValuesMatch($field, $vendor_value, $client_value) {
        $vendor_value = $this->normalizeUsageReconciliationValue($field, $vendor_value);
        $client_value = $this->normalizeUsageReconciliationValue($field, $client_value);

        if ($vendor_value === null || $client_value === null) {
            return $vendor_value === $client_value;
        }

        if (in_array($field, array('start_km', 'end_km', 'extras'), true)) {
            return abs(floatval($vendor_value) - floatval($client_value)) < 0.01;
        }

        return $vendor_value === $client_value;
    }

    private function reconcileOperatorClientUsage() {
        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $admin_id = intval($this->checkTaxivaxiAdmin($token_id));
            $this->requireOperatorCalculationReconciliationAccess($admin_id);

            $booking_id = isset($this->_request['booking_id']) ? intval($this->_request['booking_id']) : 0;
            if ($booking_id <= 0) {
                throw new Exception('A valid booking ID is required.');
            }

            $booking_sql = mysqli_query($this->db, "SELECT reference_no FROM bookings WHERE id='$booking_id' LIMIT 1");
            $operator_invoice_sql = mysqli_query($this->db, "SELECT pickup_date,pickup_time,drop_date,drop_time,start_km,end_km,extras
                FROM operator_invoices
                WHERE booking_id='$booking_id' AND COALESCE(is_cancelled,0)<>1
                ORDER BY id DESC LIMIT 1");
            $self_invoice_sql = mysqli_query($this->db, "SELECT pickup_date,pickup_time,drop_date,drop_time,start_km,end_km
                FROM operator_self_invoices
                WHERE booking_id='$booking_id' AND COALESCE(is_extra_id,0)=0
                ORDER BY id DESC LIMIT 1");
            $client_invoice_sql = mysqli_query($this->db, "SELECT pickup_date,pickup_time,drop_date,drop_time,start_km,end_km,extras
                FROM invoice
                WHERE booking_id='$booking_id' AND COALESCE(is_cancelled,0)<>1
                ORDER BY id DESC LIMIT 1");

            if (!$booking_sql || !$operator_invoice_sql || !$self_invoice_sql || !$client_invoice_sql) {
                throw new Exception('Unable to read usage details: ' . mysqli_error($this->db));
            }
            if (mysqli_num_rows($booking_sql) === 0) {
                throw new Exception('Booking not found.');
            }
            if (mysqli_num_rows($operator_invoice_sql) === 0) {
                throw new Exception('Operator invoice usage not found.');
            }
            if (mysqli_num_rows($self_invoice_sql) === 0) {
                throw new Exception('Operator self-invoice usage not found.');
            }
            if (mysqli_num_rows($client_invoice_sql) === 0) {
                throw new Exception('Client invoice usage not found.');
            }

            $booking = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);
            $operator_invoice = mysqli_fetch_array($operator_invoice_sql, MYSQLI_ASSOC);
            $self_invoice = mysqli_fetch_array($self_invoice_sql, MYSQLI_ASSOC);
            $client_invoice = mysqli_fetch_array($client_invoice_sql, MYSQLI_ASSOC);
            $labels = array(
                'pickup_date' => 'Pickup Date',
                'pickup_time' => 'Pickup Time',
                'drop_date' => 'Drop Date',
                'drop_time' => 'Drop Time',
                'start_km' => 'Start KM',
                'end_km' => 'End KM',
                'extras' => 'Extras'
            );

            $comparisons = array();
            $all_match = true;
            foreach ($labels as $field => $label) {
                $operator_match = $this->usageReconciliationValuesMatch(
                    $field,
                    $operator_invoice[$field],
                    $client_invoice[$field]
                );
                // Extras are held in operator_invoices; the self-invoice table has no extras column.
                $self_match = $field === 'extras' ? true : $this->usageReconciliationValuesMatch(
                    $field,
                    $self_invoice[$field],
                    $client_invoice[$field]
                );
                $matches = $operator_match && $self_match;
                $all_match = $all_match && $matches;
                $comparisons[] = array(
                    'field' => $field,
                    'label' => $label,
                    'operator_invoice' => $operator_invoice[$field],
                    'operator_self_invoice' => $field === 'extras' ? null : $self_invoice[$field],
                    'client_invoice' => $client_invoice[$field],
                    'operator_matches' => $operator_match,
                    'self_matches' => $field === 'extras' ? null : $self_match,
                    'matches' => $matches
                );
            }

            $success = array(
                'success' => "1",
                'error' => '',
                'response' => array(
                    'booking_id' => $booking_id,
                    'reference_no' => $booking['reference_no'],
                    'all_match' => $all_match,
                    'comparisons' => $comparisons
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function requireOperatorSystemSelfInvoiceReconciliationAccess($admin_id) {
        $admin_id = intval($admin_id);
        $access_sql = mysqli_query($this->db, "SELECT is_super_admin,has_development_team_acces
            FROM taxivaxi_admins WHERE id='$admin_id' LIMIT 1");
        if (!$access_sql || mysqli_num_rows($access_sql) === 0) {
            throw new Exception('Unable to verify reconciliation access.');
        }
        $access_row = mysqli_fetch_array($access_sql, MYSQLI_ASSOC);
        if (intval($access_row['is_super_admin']) !== 1
            && intval($access_row['has_development_team_acces']) !== 1) {
            throw new Exception('You are not authorized to compare operator system and self-invoice calculations.');
        }
    }

    private function reconcileAllOperatorClientUsage() {
        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $admin_id = intval($this->checkTaxivaxiAdmin($token_id));
            $this->requireOperatorCalculationReconciliationAccess($admin_id);

            $requested_ids = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : array();
            if (!is_array($requested_ids)) {
                $decoded_ids = json_decode($requested_ids, true);
                $requested_ids = is_array($decoded_ids) ? $decoded_ids : array($requested_ids);
            }

            $booking_ids = array();
            foreach ($requested_ids as $requested_id) {
                $booking_id = intval($requested_id);
                if ($booking_id > 0) {
                    $booking_ids[$booking_id] = $booking_id;
                }
            }
            $booking_ids = array_values($booking_ids);
            if (empty($booking_ids)) {
                throw new Exception('No invoice entries are available to reconcile.');
            }
            if (count($booking_ids) > 2000) {
                throw new Exception('A maximum of 2000 invoice entries can be reconciled at once.');
            }

            $booking_id_list = implode(',', $booking_ids);
            $query = "SELECT
                    b.id AS booking_id,
                    b.reference_no,
                    b.tour_type,
                    oi.id AS operator_invoice_id,
                    oi.pickup_date AS oi_pickup_date,
                    oi.pickup_time AS oi_pickup_time,
                    oi.drop_date AS oi_drop_date,
                    oi.drop_time AS oi_drop_time,
                    oi.start_km AS oi_start_km,
                    oi.end_km AS oi_end_km,
                    oi.extras AS oi_extras,
                    osi.id AS operator_self_invoice_id,
                    osi.pickup_date AS osi_pickup_date,
                    osi.pickup_time AS osi_pickup_time,
                    osi.drop_date AS osi_drop_date,
                    osi.drop_time AS osi_drop_time,
                    osi.start_km AS osi_start_km,
                    osi.end_km AS osi_end_km,
                    ci.id AS client_invoice_id,
                    ci.is_billed AS client_is_billed,
                    ci.status AS client_invoice_status,
                    ci.pickup_date AS ci_pickup_date,
                    ci.pickup_time AS ci_pickup_time,
                    ci.drop_date AS ci_drop_date,
                    ci.drop_time AS ci_drop_time,
                    ci.start_km AS ci_start_km,
                    ci.end_km AS ci_end_km,
                    ci.extras AS ci_extras
                FROM bookings b
                LEFT JOIN operator_invoices oi ON oi.id=(
                    SELECT MAX(oi_latest.id) FROM operator_invoices oi_latest
                    WHERE oi_latest.booking_id=b.id AND COALESCE(oi_latest.is_cancelled,0)<>1
                )
                LEFT JOIN operator_self_invoices osi ON osi.id=(
                    SELECT MAX(osi_latest.id) FROM operator_self_invoices osi_latest
                    WHERE osi_latest.booking_id=b.id AND COALESCE(osi_latest.is_extra_id,0)=0
                )
                LEFT JOIN invoice ci ON ci.id=(
                    SELECT MAX(ci_latest.id) FROM invoice ci_latest
                    WHERE ci_latest.booking_id=b.id AND COALESCE(ci_latest.is_cancelled,0)<>1
                )
                WHERE b.id IN ($booking_id_list)
                ORDER BY b.id DESC";
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception('Unable to read usage details: ' . mysqli_error($this->db));
            }

            $labels = array(
                'pickup_date' => 'Pickup Date',
                'pickup_time' => 'Pickup Time',
                'drop_date' => 'Drop Date',
                'drop_time' => 'Drop Time',
                'start_km' => 'Start KM',
                'end_km' => 'End KM',
                'extras' => 'Extras'
            );
            $results = array();
            $matched_count = 0;
            $mismatched_count = 0;
            $error_count = 0;

            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $missing = array();
                if (empty($row['operator_invoice_id'])) {
                    $missing[] = 'operator invoice usage';
                }
                if (empty($row['operator_self_invoice_id'])) {
                    $missing[] = 'operator self-invoice usage';
                }
                if (empty($row['client_invoice_id'])) {
                    $missing[] = 'client invoice usage';
                }
                if (!empty($missing)) {
                    $error_count++;
                    $results[] = array(
                        'booking_id' => intval($row['booking_id']),
                        'reference_no' => $row['reference_no'],
                        'all_match' => false,
                        'error' => 'Missing ' . implode(', ', $missing) . '.',
                        'can_correct' => false,
                        'correction_error' => 'Missing usage data.',
                        'comparisons' => array()
                    );
                    continue;
                }

                $comparisons = array();
                $all_match = true;
                $vendor_sources_match = true;
                foreach ($labels as $field => $label) {
                    $operator_value = $row['oi_' . $field];
                    $client_value = $row['ci_' . $field];
                    $self_value = $field === 'extras' ? null : $row['osi_' . $field];
                    $operator_match = $this->usageReconciliationValuesMatch($field, $operator_value, $client_value);
                    $self_match = $field === 'extras'
                        ? true
                        : $this->usageReconciliationValuesMatch($field, $self_value, $client_value);
                    $matches = $operator_match && $self_match;
                    $all_match = $all_match && $matches;
                    if ($field !== 'extras'
                        && !$this->usageReconciliationValuesMatch($field, $operator_value, $self_value)) {
                        $vendor_sources_match = false;
                    }
                    if (!$matches) {
                        $comparisons[] = array(
                            'field' => $field,
                            'label' => $label,
                            'operator_invoice' => $operator_value,
                            'operator_self_invoice' => $self_value,
                            'client_invoice' => $client_value,
                            'matches' => false
                        );
                    }
                }

                if ($all_match) {
                    $matched_count++;
                } else {
                    $mismatched_count++;
                }
                $correction_error = '';
                if (!$vendor_sources_match) {
                    $correction_error = 'Vendor tables differ.';
                } elseif (!in_array(intval($row['tour_type']), array(1, 2), true)) {
                    $correction_error = 'Only Local/Outstation trips are supported.';
                } elseif (intval($row['client_is_billed']) === 1) {
                    $correction_error = 'Client invoice is already billed.';
                } elseif (intval($row['client_invoice_status']) > 3) {
                    $correction_error = 'Client invoice status prevents correction.';
                }
                $results[] = array(
                    'booking_id' => intval($row['booking_id']),
                    'reference_no' => $row['reference_no'],
                    'all_match' => $all_match,
                    'error' => '',
                    'can_correct' => $correction_error === '',
                    'correction_error' => $correction_error,
                    'comparisons' => $comparisons
                );
            }

            // Include requested booking IDs that no longer exist.
            $returned_ids = array();
            foreach ($results as $result) {
                $returned_ids[intval($result['booking_id'])] = true;
            }
            foreach ($booking_ids as $booking_id) {
                if (!isset($returned_ids[$booking_id])) {
                    $error_count++;
                    $results[] = array(
                        'booking_id' => $booking_id,
                        'reference_no' => '',
                        'all_match' => false,
                        'error' => 'Booking not found.',
                        'can_correct' => false,
                        'correction_error' => 'Booking not found.',
                        'comparisons' => array()
                    );
                }
            }

            $success = array(
                'success' => "1",
                'error' => '',
                'response' => array(
                    'total_count' => count($booking_ids),
                    'matched_count' => $matched_count,
                    'mismatched_count' => $mismatched_count,
                    'error_count' => $error_count,
                    'all_match' => $mismatched_count === 0 && $error_count === 0,
                    'results' => $results
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function isClientUsageNightTime($time, $admin_id) {
        $parts = explode(':', substr((string)$time, 0, 5));
        if (count($parts) !== 2) {
            return false;
        }
        $minutes = (intval($parts[0]) * 60) + intval($parts[1]);
        if (intval($admin_id) === 18) {
            return $minutes <= 390 || $minutes >= 1350;
        }
        return $minutes <= 420 || $minutes >= 1320;
    }

    private function correctOperatorClientUsageMismatch() {
        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $admin_user_id = intval($this->checkTaxivaxiAdmin($token_id));
            $this->requireOperatorCalculationReconciliationAccess($admin_user_id);
            // Invoice audit triggers record the admin acting through this API.
            $audit_user = mysqli_real_escape_string($this->db, (string) $admin_user_id);
            if (!mysqli_query($this->db, "SET @app_user = '$audit_user'")) {
                $response = array('success' => "0", 'error' => "Unable to initialize invoice audit logging");
                $this->response($this->json($response), 500);
            }

            $booking_id = isset($this->_request['booking_id']) ? intval($this->_request['booking_id']) : 0;
            if ($booking_id <= 0) {
                throw new Exception('A valid booking ID is required.');
            }

            $query = "SELECT
                    b.id AS booking_id,
                    b.tour_type,
                    b.admin_id,
                    b.is_extra_driver_charge_applied,
                    b.extra_driver_allowance,
                    ci.id AS client_invoice_id,
                    ci.is_billed,
                    ci.status AS invoice_status,
                    ci.taxivaxi_rate,
                    ci.taxivaxi_charge,
                    ci.mgmt_fee_igst_rate,
                    ci.mgmt_fee_cgst_rate,
                    ci.mgmt_fee_sgst_rate,
                    r.id AS client_rate_id,
                    r.package_name,
                    r.kms AS rate_kms,
                    r.hours AS rate_hours,
                    r.km_rate,
                    r.hour_rate,
                    r.base_rate,
                    r.night_rate,
                    oi.pickup_date AS oi_pickup_date,
                    oi.pickup_time AS oi_pickup_time,
                    oi.drop_date AS oi_drop_date,
                    oi.drop_time AS oi_drop_time,
                    oi.start_km AS oi_start_km,
                    oi.end_km AS oi_end_km,
                    oi.extras AS oi_extras,
                    osi.pickup_date AS osi_pickup_date,
                    osi.pickup_time AS osi_pickup_time,
                    osi.drop_date AS osi_drop_date,
                    osi.drop_time AS osi_drop_time,
                    osi.start_km AS osi_start_km,
                    osi.end_km AS osi_end_km
                FROM bookings b
                LEFT JOIN operator_invoices oi ON oi.id=(
                    SELECT MAX(oi_latest.id) FROM operator_invoices oi_latest
                    WHERE oi_latest.booking_id=b.id AND COALESCE(oi_latest.is_cancelled,0)<>1
                )
                LEFT JOIN operator_self_invoices osi ON osi.id=(
                    SELECT MAX(osi_latest.id) FROM operator_self_invoices osi_latest
                    WHERE osi_latest.booking_id=b.id AND COALESCE(osi_latest.is_extra_id,0)=0
                )
                LEFT JOIN invoice ci ON ci.id=(
                    SELECT MAX(ci_latest.id) FROM invoice ci_latest
                    WHERE ci_latest.booking_id=b.id AND COALESCE(ci_latest.is_cancelled,0)<>1
                )
                LEFT JOIN rates r ON r.id=COALESCE(NULLIF(ci.rate_id,0),b.rate_id)
                WHERE b.id='$booking_id'
                LIMIT 1";
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception('Unable to read invoice calculation details: ' . mysqli_error($this->db));
            }
            if (mysqli_num_rows($sql) === 0) {
                throw new Exception('Booking not found.');
            }
            $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            if (empty($row['client_invoice_id'])) {
                throw new Exception('Client invoice usage not found.');
            }
            if (empty($row['client_rate_id'])) {
                throw new Exception('The assigned client rate is missing.');
            }
            if (intval($row['is_billed']) === 1) {
                throw new Exception('The client invoice is already billed and cannot be corrected here.');
            }
            if (intval($row['invoice_status']) > 3) {
                throw new Exception('The client invoice status no longer permits usage correction.');
            }
            $tour_type = intval($row['tour_type']);
            if (!in_array($tour_type, array(1, 2), true)) {
                throw new Exception('Automatic client recalculation is supported only for Local and Outstation trips.');
            }

            $vendor_fields = array('pickup_date','pickup_time','drop_date','drop_time','start_km','end_km');
            foreach ($vendor_fields as $field) {
                if (!$this->usageReconciliationValuesMatch($field, $row['oi_' . $field], $row['osi_' . $field])) {
                    throw new Exception('Operator invoice and operator self-invoice differ for ' . str_replace('_', ' ', $field) . '. Correct the vendor usage first.');
                }
            }

            $pickup_date = trim((string)$row['osi_pickup_date']);
            $pickup_time = substr(trim((string)$row['osi_pickup_time']), 0, 5);
            $drop_date = trim((string)$row['osi_drop_date']);
            $drop_time = substr(trim((string)$row['osi_drop_time']), 0, 5);
            $start_km = $row['osi_start_km'];
            $end_km = $row['osi_end_km'];
            $extras = is_numeric($row['oi_extras']) ? floatval($row['oi_extras']) : 0;

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pickup_date)
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $drop_date)
                || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $pickup_time)
                || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $drop_time)) {
                throw new Exception('Vendor pickup or drop date/time is invalid.');
            }
            $pickup_timestamp = strtotime($pickup_date . ' ' . $pickup_time);
            $drop_timestamp = strtotime($drop_date . ' ' . $drop_time);
            if ($pickup_timestamp === false || $drop_timestamp === false || $drop_timestamp < $pickup_timestamp) {
                throw new Exception('Vendor pickup/drop sequence is invalid.');
            }
            if (!is_numeric($start_km) || !is_numeric($end_km) || floatval($end_km) < floatval($start_km)) {
                throw new Exception('Vendor start/end KM is invalid.');
            }

            $start_km = floatval($start_km);
            $end_km = floatval($end_km);
            $kms_done = $end_km - $start_km;
            $hours_done = ceil(($drop_timestamp - $pickup_timestamp) / 3600);
            $allowed_hrs = 0;
            $extra_hours = 0;
            $hour_rate = 0;
            $extra_hours_charge = 0;
            $allowed_kms = 0;
            $extra_kms = 0;
            $km_rate = floatval($row['km_rate']);
            $base_rate = 0;
            $driver = 0;
            $admin_id = intval($row['admin_id']);

            if ($tour_type === 1) {
                $allowed_hrs = floatval($row['rate_hours']);
                $allowed_kms = floatval($row['rate_kms']);
                $hour_rate = floatval($row['hour_rate']);
                $base_rate = floatval($row['base_rate']);
                $extra_hours = max(0, $hours_done - $allowed_hrs);
                $night_count = ($this->isClientUsageNightTime($pickup_time, $admin_id) ? 1 : 0)
                    + ($this->isClientUsageNightTime($drop_time, $admin_id) ? 1 : 0);
                if ($hours_done <= 8 && $night_count === 2) {
                    $night_count = 1;
                }
                $driver_rate = !empty($row['is_extra_driver_charge_applied'])
                    ? floatval($row['extra_driver_allowance'])
                    : floatval($row['night_rate']);
                $driver = $driver_rate * $night_count;
                if (!empty($row['is_extra_driver_charge_applied']) && $night_count === 0) {
                    $driver = floatval($row['night_rate']);
                }
            } else {
                $driver_days = $this->getWeekDays($pickup_date, $drop_date);
                $days = $driver_days;
                $drop_parts = explode(':', $drop_time);
                if (intval($drop_parts[0]) === 0 && intval($drop_parts[1]) <= 30) {
                    $days--;
                }
                $days = max(1, $days);
                $hours_done = $days;
                $allowed_kms = floatval($row['rate_kms']) * $days;
                if ($km_rate == 0) {
                    $base_rate = floatval($row['base_rate']);
                    $driver = floatval($row['night_rate']);
                } else {
                    $base_rate = floatval($row['base_rate']) * $days;
                    $driver_days_for_charge = $admin_id === 1 ? $driver_days : $days;
                    $driver_rate = !empty($row['is_extra_driver_charge_applied'])
                        ? floatval($row['extra_driver_allowance'])
                        : floatval($row['night_rate']);
                    $driver = $driver_rate * $driver_days_for_charge;
                }
            }

            $extra_kms = max(0, $kms_done - $allowed_kms);
            $extra_kms_charge = $extra_kms * $km_rate;
            $extra_hours_charge = $extra_hours * $hour_rate;
            $total_ex_tax = $base_rate + $extra_kms_charge + $extra_hours_charge + $driver;

            $current_invoice_sql = mysqli_query($this->db, "SELECT igst_rate,cgst_rate,sgst_rate
                FROM invoice WHERE id='" . intval($row['client_invoice_id']) . "' LIMIT 1");
            if (!$current_invoice_sql || mysqli_num_rows($current_invoice_sql) === 0) {
                throw new Exception('Unable to read client tax rates.');
            }
            $tax_rates = mysqli_fetch_array($current_invoice_sql, MYSQLI_ASSOC);
            $igst_rate = floatval($tax_rates['igst_rate']);
            $cgst_rate = floatval($tax_rates['cgst_rate']);
            $sgst_rate = floatval($tax_rates['sgst_rate']);
            $igst = ($total_ex_tax * $igst_rate) / 100;
            $cgst = ($total_ex_tax * $cgst_rate) / 100;
            $sgst = ($total_ex_tax * $sgst_rate) / 100;
            $tax_rate = $igst_rate + $cgst_rate + $sgst_rate;
            $tax = $igst + $cgst + $sgst;
            $total = $total_ex_tax + $tax + $extras;

            $taxivaxi_charge = floatval($row['taxivaxi_charge']);
            $mgmt_fee_taxable_value = $taxivaxi_charge + $total;
            $mgmt_fee_igst_rate = floatval($row['mgmt_fee_igst_rate']);
            $mgmt_fee_cgst_rate = floatval($row['mgmt_fee_cgst_rate']);
            $mgmt_fee_sgst_rate = floatval($row['mgmt_fee_sgst_rate']);
            $mgmt_fee_igst = ($mgmt_fee_taxable_value * $mgmt_fee_igst_rate) / 100;
            $mgmt_fee_cgst = ($mgmt_fee_taxable_value * $mgmt_fee_cgst_rate) / 100;
            $mgmt_fee_sgst = ($mgmt_fee_taxable_value * $mgmt_fee_sgst_rate) / 100;
            $taxivaxi_tax_rate = $mgmt_fee_igst_rate + $mgmt_fee_cgst_rate + $mgmt_fee_sgst_rate;
            $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;
            $sub_total = $total + $taxivaxi_charge + $taxivaxi_tax_charge;

            $pickup_date_sql = mysqli_real_escape_string($this->db, $pickup_date);
            $pickup_time_sql = mysqli_real_escape_string($this->db, $pickup_time);
            $drop_date_sql = mysqli_real_escape_string($this->db, $drop_date);
            $drop_time_sql = mysqli_real_escape_string($this->db, $drop_time);
            $client_invoice_id = intval($row['client_invoice_id']);
            mysqli_begin_transaction($this->db);
            $update = "UPDATE invoice SET
                    pickup_date='$pickup_date_sql', pickup_time='$pickup_time_sql',
                    drop_date='$drop_date_sql', drop_time='$drop_time_sql',
                    hours_done='$hours_done', allowed_hrs='$allowed_hrs', extra_hours='$extra_hours',
                    hour_rate='$hour_rate', extra_hours_charge='$extra_hours_charge',
                    start_km='$start_km', end_km='$end_km', kms_done='$kms_done',
                    allowed_kms='$allowed_kms', extra_kms='$extra_kms', km_rate='$km_rate',
                    extra_kms_charge='$extra_kms_charge', driver='$driver', extras='$extras',
                    base_rate='$base_rate', total_ex_tax='$total_ex_tax', tax_rate='$tax_rate',
                    tax='$tax', total='$total', taxivaxi_tax_rate='$taxivaxi_tax_rate',
                    taxivaxi_tax_charge='$taxivaxi_tax_charge', sub_total='$sub_total',
                    igst='$igst', cgst='$cgst', sgst='$sgst',
                    mgmt_fee_igst='$mgmt_fee_igst', mgmt_fee_cgst='$mgmt_fee_cgst',
                    mgmt_fee_sgst='$mgmt_fee_sgst'
                WHERE id='$client_invoice_id' AND COALESCE(is_billed,0)=0";
            if (!mysqli_query($this->db, $update) || mysqli_affected_rows($this->db) !== 1) {
                throw new Exception('Client invoice could not be corrected: ' . mysqli_error($this->db));
            }
            $log_action = mysqli_real_escape_string($this->db, 'edited');
            if (!mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id,action)
                VALUES('$client_invoice_id','$admin_user_id','$log_action')")) {
                throw new Exception('Unable to record the correction audit log: ' . mysqli_error($this->db));
            }
            mysqli_commit($this->db);

            $success = array(
                'success' => "1",
                'error' => '',
                'response' => array(
                    'booking_id' => $booking_id,
                    'message' => 'Client invoice usage and calculations corrected successfully.'
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            if ($this->db) {
                mysqli_rollback($this->db);
            }
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllUnapprovedOperatorInvoices() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $user_type = $this->_request['user_type'];

        $can_reconcile_usage = false;
        if ($user_type == 'taxivaxi') {
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
            $access_sql = mysqli_query($this->db, "SELECT has_development_team_acces
                FROM taxivaxi_admins WHERE id='" . intval($auth_id) . "' LIMIT 1");
            if ($access_sql && mysqli_num_rows($access_sql) > 0) {
                $access_row = mysqli_fetch_array($access_sql, MYSQLI_ASSOC);
                $can_reconcile_usage = intval($access_row['has_development_team_acces']) === 1;
            }
        } else {
            $operator_id = $this->getOperator($token_id);
            $operator_id = $operator['id'];
        }

        try {
         
                 $query = "SELECT b.*,i.id `op_invoice_id`, osi.bill_number `bill_id`,osi.operator_bill_date,osi.bill_amount,
                c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,osi.pickup_date `op_pickup_date`,ti.extras `client_extras`,
                osi.pickup_date,osi.pickup_time,osi.drop_date,osi.drop_time,i.extras,u.user_cid, u.user_name,a.corporate_code, a.corporate_name,
                osi.recorded_base_package,osi.recorded_extra_kms_charge,osi.recorded_extra_hours_charge,osi.recorded_driver_allowance,osi.recorded_fuel_charge,osi.igst,osi.cgst,osi.sgst,
                osi.usage_rejected_at,ta.username `usage_rejected_by_name`,osi.amount_payable_level_2,osi.start_km,osi.end_km,osi.bill_copy,osi.second_driver_charges,osi.pickup_time, osi.drop_date, osi.drop_time
                from bookings `b`
                inner join user_bookings `ub` on ub.booking_id = b.id
                inner join operator_invoices `i` on b.id = i.booking_id
                left join operator_self_invoices `osi` on b.id = osi.booking_id
                inner join users `u` on ub.user_id = u.id
                inner join admins `a` on b.admin_id=a.id
                inner join cities `c` on b.city_id = c.id
                inner join taxi_types `tt` on b.taxi_type_id = tt.id
                inner join taxi_models `tm` on b.taxi_model_id = tm.id
                inner join invoice `ti` on b.id = ti.booking_id
                left join taxivaxi_admins `ta` ON ta.id=osi.usage_rejected_by
                where b.is_voucher_created = 0 AND osi.invoice_approval_status=$type AND (i.op_level_status=0 OR i.op_level_status=1) ";
              
            if ($operator_id)
                $query .= " and b.operator_id = '$operator_id'";
                $query .= " GROUP BY b.id order by i.id DESC LIMIT 2000";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result,
                    'can_reconcile_usage' => $can_reconcile_usage
                );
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
    
    private function rejectMultipleOperatorBookingUsage(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $data_array = $this->_request['data_array'];

            $booking_ids = $this->_request['booking_ids'];
            $reject_reasson = $this->_request['reject_reasson'];

            if(!empty($booking_ids)){
                if (!is_array($booking_ids)) {
                    $booking_ids = [$booking_ids]; 
                }
            $booking_ids_string=implode(', ',$booking_ids);
            $booking_ids_array=explode(', ',$booking_ids_string);
            
            if(!empty($booking_ids_array)){
                foreach($booking_ids_array as $booking_id){
                    mysqli_query($this->db,"UPDATE operator_self_invoices SET invoice_approval_status=2,usage_rejected_by='$admin_id',usage_rejected_at=now(),usage_reject_reason='$reject_reasson', modified_by = '$admin_id' WHERE booking_id='$booking_id'");
                    
                }
            }
            }
            
            $response = array('success' => "1",'error' => "",'response' => "Invoice approve successfully.");
            $this->response($this->json($response), 200);
        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        } 
    }
    
    private function rejectInvoice(){
        try{
           
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $booking_ids = $this->_request['bookingId'];
            $booking_id_array = explode(',', $booking_ids); 
           
            foreach($booking_id_array as $booking_id){
                $reject_invoice_reason = $this->_request['reject_invoice_reason'];
                
                $sql_a = mysqli_query($this->db, "UPDATE operator_self_invoices SET is_approved_by_cotrav_admin=1,reject_unapprove_invoice_reason='$reject_invoice_reason', modified_by = '$admin_id' where booking_id='$booking_id'");
                mysqli_query($this->db, "delete from unapproved_operator_invoices where booking_id='$booking_id'");
            }
            $success = array('success' => "1","error" => "","response" => "Invoice Rejected Successfully.");
            $this->response($this->json($success), 200);

        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getOperatorLinkShare() {
        $access_token = $this->_request['access_token'];
        // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
                
        try {
            $operator_id = $this->_request['operator_id'];
            
                
                $sq = mysqli_query($this->db, "SELECT * FROM operators WHERE id = '$operator_id' limit 1");
				$rlt = mysqli_fetch_array($sq);
				$operator_name =	$rlt['operator_name'];
				$operator_email =	$rlt['operator_email'];
			    $operator_contact =	$rlt['operator_contact'];
			    
			    $encrypted_id = base64_encode($operator_id);
			    
			    $link = BASE_URL . "vendor/vendorApplication/".$encrypted_id;
			    
				// $link = BASE_URL . "vendor-verification.php?operator_id=".$operator_id."&name=".urlencode($operator_name);
          
                $dynamicData = [$operator_name];
				sendCheerioWhatsTXIVXIappMessageWithFooterwihtoutHeader($operator_contact,'live_vendor_op_alert_link', $dynamicData,$encrypted_id);
				
				$email_content_details = $this->getEmailContentData(76);
           
                $mail_body = operatorVerifyLinkShare($operator_name,$link,$email_content_details);
                $this->sendAsyncEmail("sendCotravEmail",$operator_email,"Vendor Account Verification Required - " . $operator_name, $mail_body,"", "bookings@cotrav.co","","","");
                
                $m = "Dear $operator_name,\nTo complete your vendor registration, please verify your email address and mobile number by clicking the link below:\n$link\nThis verification step is required to activate your vendor account and proceed further.\nThank you for your cooperation.\n\nBest regards,\nCotrav Team";
                sendSMS1($operator_contact, $m);
 
                $response = array( 'success' => "1", 'error' => '', 'message' => 'Verify Link Shared Successfully');
                $this->response($this->json($response), 200);
            
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function mobileVerifyOtp(){
        $mobile = $this->_request['mobile'];
        $access_token = $this->_request['access_token'];
        // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
                
        try {
            $operator_id = $this->_request['operator_id'];
            
                
                $sq = mysqli_query($this->db, "SELECT * FROM operators WHERE id = '$operator_id' limit 1");
				$rlt = mysqli_fetch_array($sq);
				$operator_name =	$rlt['operator_name'];
			    
				$otp = rand(1000, 9999);
				// $otp =1234;
				
				mysqli_query($this->db, "UPDATE operators SET contact_otp='$otp' WHERE id='$operator_id'");
          
                $m = "Dear $operator_name,\n\nYour OTP for Cotrav Vendor Portal verification is $otp. It is valid for 30sec. Do not share it with anyone.\n\nRegards,\nCotrav";
                sendSMS1($mobile, $m);
 
                $response = array( 'success' => "1", 'error' => '', 'message' => "OTP Send Successfully");
                $this->response($this->json($response), 200);
            
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function emailVerifyOtp(){
        $email = $this->_request['email'];
        $access_token = $this->_request['access_token'];
        // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
                
        try {
            $operator_id = $this->_request['operator_id'];
            
                
                $sq = mysqli_query($this->db, "SELECT * FROM operators WHERE id = '$operator_id' limit 1");
				$rlt = mysqli_fetch_array($sq);
				$operator_name =	$rlt['operator_name'];
			    
				$otp = rand(1000, 9999);
				// $otp =1234;
				
				mysqli_query($this->db, "UPDATE operators SET email_otp='$otp' WHERE id='$operator_id'");
          
                $m = "Dear $operator_name,<br><br>Your OTP for Cotrav Vendor Portal verification is $otp. It is valid for 30sec. Do not share it with anyone.<br><br>Regards,<br>Cotrav";
                $this->sendAsyncEmail("sendCotravEmail",$email,"Cotrav Vendor Portal OTP Verification - " . $operator_name, $m,"", "bookings@cotrav.co","","","");
 
                $response = array( 'success' => "1", 'error' => '', 'message' => "OTP Send Successfully");
                $this->response($this->json($response), 200);
            
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function mobileVerified(){
        $mobile = $this->_request['mobile'];
        $access_token = $this->_request['access_token'];
        // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
                
        try {
                $operator_id = $this->_request['operator_id'];
                $request_otp = $this->_request['request_otp'];
            
                
                $sq = mysqli_query($this->db, "SELECT * FROM operators WHERE id = '$operator_id' limit 1");
				$rlt = mysqli_fetch_array($sq);
				$operator_name =	$rlt['operator_name'];
			    
				$otp = $rlt['contact_otp'];
				
				if($request_otp === $otp){
				    mysqli_query($this->db, "UPDATE operators SET operator_contact='$mobile',is_contact_no_verified=1 WHERE id='$operator_id'");
          
				}else{
				    $response = array( 'success' => "0", 'error' => 'Please Enter Valid OTP', 'message' => "Please Enter Valid OTP",'otp' =>$otp);
                    $this->response($this->json($response), 200);
				}
				
				$response = array( 'success' => "1", 'error' => '', 'message' => "Mobile Verified Successfully",'otp' =>$otp);
                $this->response($this->json($response), 200);
            
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function emailVerified(){
        $email = $this->_request['email'];
        $access_token = $this->_request['access_token'];
        // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
                
        try {
                $operator_id = $this->_request['operator_id'];
                $request_otp = $this->_request['request_otp'];
            
                
                $sq = mysqli_query($this->db, "SELECT * FROM operators WHERE id = '$operator_id' limit 1");
				$rlt = mysqli_fetch_array($sq);
				$operator_name =	$rlt['operator_name'];
			    
				$otp = $rlt['email_otp'];
				
				if($request_otp === $otp){
				    mysqli_query($this->db, "UPDATE operators SET operator_email='$email',is_email_verified=1 WHERE id='$operator_id'");
          
				}else{
				    $response = array( 'success' => "0", 'error' => 'Please Enter Valid OTP', 'message' => "Please Enter Valid OTP",'otp' =>$otp);
                    $this->response($this->json($response), 200);
				}
				
				$response = array( 'success' => "1", 'error' => '', 'message' => "Email Verified Successfully",'otp' =>$otp);
                $this->response($this->json($response), 200);
            
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function getOperatorName(){
        $email = $this->_request['email'];
        $access_token = $this->_request['access_token'];
        // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
                
        try {
                $operator_id = $this->_request['operator_id'];
                $request_otp = $this->_request['request_otp'];
            
                
                $sq = mysqli_query($this->db, "SELECT * FROM operators WHERE id = '$operator_id' limit 1");
				$rlt = mysqli_fetch_assoc($sq);
				
				// $reult[] = $rlt;
				
				
				$response = array( 'success' => "1", 'error' => '','result' =>$rlt);
                $this->response($this->json($response), 200);
            
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function approveMultipleOperatorBookingUsage(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $data_array = $this->_request['data_array'];

            $booking_ids = $this->_request['booking_ids'];

            if(!empty($booking_ids)){
                if (!is_array($booking_ids)) {
                    $booking_ids = [$booking_ids]; 
                }
            $booking_ids_string=implode(', ',$booking_ids);
            $booking_ids_array=explode(', ',$booking_ids_string);
            
            if(!empty($booking_ids_array)){
                foreach($booking_ids_array as $booking_id){
                    mysqli_query($this->db,"UPDATE operator_self_invoices SET invoice_approval_status=1,usage_approved_by='$admin_id',usage_approved_at=now() WHERE booking_id='$booking_id'");
                }
            }
            }
            
            $response = array('success' => "1",'error' => "",'response' => "Invoice approve successfully.");
            $this->response($this->json($response), 200);
        }catch(Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        } 
    }
    
    private function moveBookingsToExtraIdsSection(){
        $transaction_started = false;
        try {
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $booking_ids = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : array();
            if (!is_array($booking_ids)) {
                $booking_ids = explode(',', (string)$booking_ids);
            }

            $booking_id_array = array();
            foreach ($booking_ids as $booking_id) {
                $booking_id = intval($booking_id);
                if ($booking_id > 0) {
                    $booking_id_array[$booking_id] = $booking_id;
                }
            }
            if (empty($booking_id_array)) {
                throw new Exception('Please select at least one booking.');
            }

            mysqli_begin_transaction($this->db);
            $transaction_started = true;
            foreach ($booking_id_array as $booking_id) {
                $exists = mysqli_query($this->db, "SELECT id FROM operator_self_invoices WHERE booking_id='$booking_id' LIMIT 1");
                if (!$exists || mysqli_num_rows($exists) === 0) {
                    throw new Exception("Operator self-invoice was not found for booking ID $booking_id.");
                }
                if (!mysqli_query($this->db, "UPDATE operator_self_invoices SET is_extra_id='1',modified_by='".intval($admin_id)."' WHERE booking_id='$booking_id'")) {
                    throw new Exception(mysqli_error($this->db));
                }
                if (!mysqli_query($this->db, "DELETE FROM approve_operator_invoice_details WHERE booking_id='$booking_id'")) {
                    throw new Exception(mysqli_error($this->db));
                }
            }

            mysqli_commit($this->db);
            $transaction_started = false;
            $response = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'message' => 'Invoices moved to Extra IDs successfully.',
                    'moved_count' => count($booking_id_array),
                    'booking_ids' => array_values($booking_id_array)
                )
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            if ($transaction_started) {
                mysqli_rollback($this->db);
            }
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

    }
    
    private function editHotelUsage()
    {
        try {
            $token_id = $this->_request['access_token'];
            $auth_id  = $this->checkTaxivaxiAdmin($token_id);
    
            $booking_id = preg_replace('/\D+/', '', $this->_request['booking_id']);
    
            if (!$booking_id) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "Booking id required"
                )), 200);
            }
    
            $bill_number = mysqli_real_escape_string($this->db, $this->_request['bill_id']);
            $operator_bill_date = mysqli_real_escape_string($this->db, $this->_request['operator_bill_date']);
    
            $pickup_date = mysqli_real_escape_string($this->db, $this->_request['pickup_date']);
            $pickup_time = mysqli_real_escape_string($this->db, $this->_request['pickup_time']);
            $drop_date   = mysqli_real_escape_string($this->db, $this->_request['drop_date']);
            $drop_time   = mysqli_real_escape_string($this->db, $this->_request['drop_time']);
    
            $start_km = floatval($this->_request['start_km']);
            $end_km   = floatval($this->_request['end_km']);
    
            if ($end_km < $start_km) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "End KM should be greater than Start KM"
                )), 200);
            }
    
            $billed_by_operator = floatval($this->_request['bill_amount']);
    
            $recorded_base_package        = floatval($this->_request['recorded_base_package']);
            $recorded_extra_kms_charge    = floatval($this->_request['recorded_extra_kms_charge']);
            $recorded_extra_hours_charge  = floatval($this->_request['recorded_extra_hours_charge']);
            $recorded_driver_allowance    = floatval($this->_request['recorded_driver_allowance']);
            $recorded_fuel_charge         = floatval($this->_request['recorded_fuel_charge']);
            $second_driver_charges        = floatval($this->_request['second_driver_charges']);
    
            $op_extras = isset($this->_request['op_extras'])
                ? floatval($this->_request['op_extras'])
                : floatval($this->_request['extras']);
    
            $operator_gst = floatval($this->_request['operator_gst']);
    
            $operator_tds = floatval($this->_request['tds']);
    
            $comment_level_1 = isset($this->_request['comment_level_1'])
                ? mysqli_real_escape_string($this->db, $this->_request['comment_level_1'])
                : '';
    
            $adjustment_level_1 = isset($this->_request['adjustment_level_1'])
                ? floatval($this->_request['adjustment_level_1'])
                : 0;
    
            $comment_level_2 = isset($this->_request['comment_level_2'])
                ? mysqli_real_escape_string($this->db, $this->_request['comment_level_2'])
                : '';
    
            $adjustment_level_2 = isset($this->_request['adjustment_level_2'])
                ? floatval($this->_request['adjustment_level_2'])
                : 0;
    
            $level_1_by = "Vinod Singh";
            $level_2_by = "Ankit Gupta";
    
            $duty_slip = '';
            if (!empty($this->_request['duty_slip'])) {
                $duty_slip = mysqli_real_escape_string($this->db, $this->_request['duty_slip']);
            } elseif (!empty($this->_request['duty_slip_url'])) {
                $duty_slip = mysqli_real_escape_string($this->db, $this->_request['duty_slip_url']);
            }
    
            $bill_copy = '';
            if (!empty($this->_request['bill_copy'])) {
                $bill_copy = mysqli_real_escape_string($this->db, $this->_request['bill_copy']);
            } elseif (!empty($this->_request['bill_copy_url'])) {
                $bill_copy = mysqli_real_escape_string($this->db, $this->_request['bill_copy_url']);
            }
    
            mysqli_begin_transaction($this->db);
    
            $booking_sql = mysqli_query($this->db, "
                SELECT 
                    b.id,
                    b.operator_id,
                    b.operator_rate_id,
                    b.tour_type,
                    b.city_id,
                    b.is_assign,
                    b.admin_id,
                    b.operator_package,
                    c.name AS city_name,
                    be.billing_state_id,
                    o.gst_id AS operator_gst_id,
                    o.tds_rate,
                    o.night_start_time,
                    o.night_end_time
                FROM bookings b
                INNER JOIN cities c ON c.id = b.city_id
                LEFT JOIN billing_entities be ON be.admin_id = b.admin_id AND be.entity_name = b.billing_entity
                LEFT JOIN operators o ON o.id = b.operator_id
                WHERE b.id = '$booking_id'
                LIMIT 1
            ");
    
            if (mysqli_num_rows($booking_sql) == 0) {
                mysqli_rollback($this->db);
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "Invalid booking"
                )), 200);
            }
    
            $booking = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);
    
            if ($booking['is_assign'] == '0') {
                mysqli_rollback($this->db);
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "Not Yet Assigned"
                )), 200);
            }
    
            if ($booking['tour_type'] == '0') {
                mysqli_rollback($this->db);
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "Not allowed for Radio trip."
                )), 200);
            }
    
            $operator_id = $booking['operator_id'];
            $op_rate_id  = $booking['operator_rate_id'];
            $city        = mysqli_real_escape_string($this->db, $booking['city_name']);
    
            $operator_gst_state_id = !empty($booking['operator_gst_id']) ? substr($booking['operator_gst_id'], 0, 2) : null;
            $admin_billing_state_id = $booking['billing_state_id'];
    
            if ($admin_billing_state_id == $operator_gst_state_id) {
                $operator_igst = $operator_gst;
                $operator_cgst = 0;
                $operator_sgst = 0;
            } else {
                $operator_igst = 0;
                $operator_cgst = $operator_gst / 2;
                $operator_sgst = $operator_gst / 2;
            }
    
            $is_bill_id_available = ($billed_by_operator > 0) ? 1 : 0;
    
            $total_km = $end_km - $start_km;
    
            $pickup_datetime = $pickup_date . " " . $pickup_time;
            $drop_datetime   = $drop_date . " " . $drop_time;
    
            $hours_done = (strtotime($drop_datetime) - strtotime($pickup_datetime)) / 3600;
    
            if ($hours_done < 0) {
                mysqli_rollback($this->db);
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "Please check pickup datetime and drop datetime"
                )), 200);
            }
    
            $hourdiff = ceil($hours_done);
    
            $rate_sql = mysqli_query($this->db, "
                SELECT *
                FROM operator_rates
                WHERE id = '$op_rate_id'
                LIMIT 1
            ");
    
            if (mysqli_num_rows($rate_sql) == 0) {
                mysqli_rollback($this->db);
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "Operator rate not found"
                )), 200);
            }
    
            $rate = mysqli_fetch_array($rate_sql, MYSQLI_ASSOC);
    
            if ($booking['tour_type'] == '1') {
                $op_allowed_km  = floatval($rate['kms']);
                $op_allowed_hrs = floatval($rate['hours']);
    
                $op_rate_per_km  = floatval($rate['km_rate']);
                $op_rate_per_hr  = floatval($rate['hour_rate']);
                $op_base_rate    = floatval($rate['base_rate']);
                $op_night_rate   = floatval($rate['night_rate']);
                $op_fuel_rate    = !empty($rate['fuel_rate']) ? floatval($rate['fuel_rate']) : 0;
    
                $op_extra_kms = $total_km - $op_allowed_km;
                if ($op_extra_kms < 0) {
                    $op_extra_kms = 0;
                }
    
                $op_extra_hours = $hourdiff - $op_allowed_hrs;
                if ($op_extra_hours < 0) {
                    $op_extra_hours = 0;
                }
    
                $op_extra_kms_charge   = $op_extra_kms * $op_rate_per_km;
                $op_extra_hours_charge = $op_extra_hours * $op_rate_per_hr;
                $op_extra_fuel_charge  = $op_extra_kms * $op_fuel_rate;
    
                $op_driver = $this->getOperatorNightCharge(
                    $pickup_time,
                    $drop_time,
                    $booking['night_start_time'],
                    $booking['night_end_time'],
                    $op_night_rate
                );
    
                $days_or_hours_done = $hours_done;
                $days_done = 0;
                $operator_invoice_tour_type = 1;
    
            } else {
                $op_days = $this->getWeekDays($pickup_date, $drop_date);
    
                $op_allowed_km = floatval($rate['kms']) * $op_days;
                $op_allowed_hrs = 0;
    
                $op_rate_per_km = floatval($rate['km_rate']);
                $op_rate_per_hr = 0;
    
                $op_base_rate = floatval($rate['base_rate']) * $op_days;
                $op_night_rate = floatval($rate['night_rate']);
                $op_fuel_rate = !empty($rate['fuel_rate']) ? floatval($rate['fuel_rate']) : 0;
    
                $op_extra_kms = $total_km - $op_allowed_km;
                if ($op_extra_kms < 0) {
                    $op_extra_kms = 0;
                }
    
                $op_extra_hours = 0;
                $op_extra_hours_charge = 0;
    
                $op_extra_kms_charge = $op_extra_kms * $op_rate_per_km;
                $op_extra_fuel_charge = $op_extra_kms * $op_fuel_rate;
                $op_driver = $op_night_rate * $op_days;
    
                $days_or_hours_done = $op_days;
                $days_done = $op_days;
                $operator_invoice_tour_type = 2;
            }
    
            $op_total_ex_tax = $op_base_rate + $op_extra_kms_charge + $op_extra_hours_charge + $op_extra_fuel_charge + $op_driver;
    
            $op_tax_rate = 5;
            $op_tax = !empty($booking['operator_gst_id'])
                ? round(($op_total_ex_tax * $op_tax_rate) / 100, 2)
                : 0;
    
            $op_tds_rate = !empty($booking['tds_rate']) ? floatval($booking['tds_rate']) : 0;
            $op_tds = (($op_total_ex_tax + $op_extras) * $op_tds_rate) / 100;
    
            $op_total = $op_total_ex_tax + $op_extras + $op_tax;
            $op_net_payable = $op_total - $op_tds;
    
            $amount_payable_level_2 =
                floatval($recorded_base_package)
                + floatval($recorded_extra_kms_charge)
                + floatval($recorded_extra_hours_charge)
                + floatval($recorded_driver_allowance)
                + floatval($recorded_fuel_charge)
                + floatval($op_extras)
                + floatval($operator_gst);
    
            $duplicate_sql = mysqli_query($this->db, "
                SELECT osi.id
                FROM operator_self_invoices osi
                LEFT JOIN bookings b ON b.id = osi.booking_id
                WHERE osi.bill_number = '$bill_number'
                AND osi.operator_bill_date = '$operator_bill_date'
                AND b.operator_id = '$operator_id'
                LIMIT 1
            ");
    
            $duplicate_exists = (mysqli_num_rows($duplicate_sql) > 0);
    
            $self_extra_update = "";
    
            if (!empty($bill_copy)) {
                $self_extra_update .= ", bill_copy = '$bill_copy'";
            }
    
            mysqli_query($this->db, "
                UPDATE operator_self_invoices SET
                    pickup_date = '$pickup_date',
                    pickup_time = '$pickup_time',
                    drop_date = '$drop_date',
                    drop_time = '$drop_time',
                    start_km = '$start_km',
                    end_km = '$end_km',
                    bill_amount = '$billed_by_operator',
                    bill_number = '$bill_number',
                    igst = '$operator_igst',
                    cgst = '$operator_cgst',
                    sgst = '$operator_sgst',
                    amount_payable_level_2 = '$amount_payable_level_2',
                    operator_bill_date = '$operator_bill_date',
                    recorded_base_package = '$recorded_base_package',
                    recorded_extra_kms_charge = '$recorded_extra_kms_charge',
                    recorded_extra_hours_charge = '$recorded_extra_hours_charge',
                    recorded_driver_allowance = '$recorded_driver_allowance',
                    recorded_fuel_charge = '$recorded_fuel_charge',
                    is_bill_id_available = '$is_bill_id_available',
                    second_driver_charges = '$second_driver_charges'
                    $self_extra_update
                WHERE booking_id = '$booking_id'
            ");
    
            if (mysqli_error($this->db)) {
                mysqli_rollback($this->db);
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "operator_self_invoices - " . mysqli_error($this->db)
                )), 200);
            }
    
            mysqli_query($this->db, "
                UPDATE operator_invoices SET
                    pickup_date = '$pickup_date',
                    pickup_time = '$pickup_time',
                    drop_date = '$drop_date',
                    drop_time = '$drop_time',
                    days_or_hours_done = '$days_or_hours_done',
                    days_done = '$days_done',
                    hours_done = '$hours_done',
                    allowed_hrs = '$op_allowed_hrs',
                    extra_hours = '$op_extra_hours',
                    hour_rate = '$op_rate_per_hr',
                    extra_hours_charge = '$op_extra_hours_charge',
                    start_km = '$start_km',
                    end_km = '$end_km',
                    kms_done = '$total_km',
                    allowed_kms = '$op_allowed_km',
                    extra_kms = '$op_extra_kms',
                    km_rate = '$op_rate_per_km',
                    extra_kms_charge = '$op_extra_kms_charge',
                    driver = '$op_driver',
                    extras = '$op_extras',
                    base_rate = '$op_base_rate',
                    total_ex_tax = '$op_total_ex_tax',
                    tax_rate = '$op_tax_rate',
                    tax = '$op_tax',
                    fuel_allowance = '$op_extra_fuel_charge',
                    tds = '$op_tds',
                    payable_amount = '$op_net_payable',
                    sub_total = '$op_total',
                    bill_id = '$bill_number',
                    modified = NOW()
                WHERE booking_id = '$booking_id'
                AND COALESCE(is_cancelled, 0) <> 1
            ");
    
            if (mysqli_error($this->db)) {
                mysqli_rollback($this->db);
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "operator_invoices - " . mysqli_error($this->db)
                )), 200);
            }
    
            $booking_extra_update = "";
    
            if (!empty($duty_slip)) {
                $booking_extra_update .= " duty_slip = '$duty_slip'";
            }
    
            mysqli_query($this->db, "
                UPDATE bookings SET
                    $booking_extra_update
                WHERE id = '$booking_id'
            ");
    
            if (mysqli_error($this->db)) {
                mysqli_rollback($this->db);
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => "bookings - " . mysqli_error($this->db)
                )), 200);
            }
    
            mysqli_commit($this->db);
    
            $msg = "Usage updated successfully.";
            if ($duplicate_exists) {
                $msg = "Usage updated successfully. Duplicate bill found, bill copy not updated.";
            }
    
            $this->response($this->json(array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'message' => $msg
                )
            )), 200);
    
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $this->response($this->json(array(
                'success' => "0",
                'error' => $e->getMessage()
            )), 200);
        }
    }
    
    private function bulkValidateVendorBillDetails(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $bulk_rows = json_decode($this->_request['bulk_rows'], true);
            $uploaded_file_url = isset($this->_request['uploaded_file_url']) ? $this->_request['uploaded_file_url'] : '';

            if (!is_array($bulk_rows) || count($bulk_rows) == 0) {
                $response = array('success' => "0", 'error' => "No booking rows found in uploaded file.");
                $this->response($this->json($response), 200);
            }

            $updated_count = 0;
            $approved_count = 0;
            $invalid_booking_ids = array();
            $processed_booking_ids = array();

            foreach ($bulk_rows as $row) {
                $input_booking_id = trim($row['booking_id']);
                if ($input_booking_id == '' || isset($processed_booking_ids[$input_booking_id])) {
                    continue;
                }

                $processed_booking_ids[$input_booking_id] = true;
                $booking_id_safe = mysqli_real_escape_string($this->db, $input_booking_id);
                $comment = mysqli_real_escape_string($this->db, isset($row['comment']) ? $row['comment'] : '');
                $adjustment = isset($row['adjustment']) && is_numeric($row['adjustment']) ? floatval($row['adjustment']) : 0;
                $vendor_comment_raw = isset($row['vendor_comment']) ? trim($row['vendor_comment']) : '';
                $vendor_adjustment_raw = isset($row['vendor_adjustment']) ? trim($row['vendor_adjustment']) : '';
                $approval_adjustment = ($vendor_adjustment_raw !== '' && is_numeric($vendor_adjustment_raw)) ? floatval($vendor_adjustment_raw) : 0;

                $booking_sql = mysqli_query($this->db, "SELECT 
                        b.id,
                        b.reference_no,
                        osi.adjustment_level_2,
                        osi.comment_level_2,
                        osi.adjustment_comment_for_vendor,
                        osi.recorded_base_package,
                        osi.recorded_extra_kms_charge,
                        osi.recorded_extra_hours_charge,
                        osi.recorded_driver_allowance,
                        osi.recorded_fuel_charge,
                        osi.igst,
                        osi.cgst,
                        osi.sgst,
                        osi.amount_payable_level_2,
                        COALESCE(oi.extras, 0) AS extras,
                        SUM(CASE WHEN oap.is_deleted = 0 THEN oap.payment_amount ELSE 0 END) AS advance_payment_amount,
                        SUM(CASE WHEN oap.is_deleted = 0 THEN oap.gross_advance_amount ELSE 0 END) AS gross_advance_amount
                    FROM bookings b
                    INNER JOIN operator_self_invoices osi ON osi.booking_id=b.id
                    LEFT JOIN operator_invoices oi ON oi.booking_id=b.id
                    LEFT JOIN operator_advance_payments oap ON oap.booking_id=b.id
                    WHERE b.reference_no='$booking_id_safe' OR b.id='$booking_id_safe'
                    GROUP BY b.id
                    LIMIT 1");
                if (mysqli_num_rows($booking_sql) == 0) {
                    $invalid_booking_ids[] = $input_booking_id;
                    continue;
                }

                $booking_row = mysqli_fetch_array($booking_sql, MYSQLI_ASSOC);
                $booking_id = $booking_row['id'];
                $existing_adjustment = floatval($booking_row['adjustment_level_2']);
                $existing_comment = (string)$booking_row['comment_level_2'];
                $existing_vendor_comment = (string)$booking_row['adjustment_comment_for_vendor'];

                $already_approved_sql = mysqli_query($this->db, "SELECT id FROM approve_operator_invoice_details WHERE booking_id='$booking_id' LIMIT 1");
                if (mysqli_num_rows($already_approved_sql) > 0) {
                    $invalid_booking_ids[] = $input_booking_id . " (already validated)";
                    continue;
                }

                $base_fare = floatval($booking_row['recorded_base_package']);
                $extra_kms_charge = floatval($booking_row['recorded_extra_kms_charge']);
                $extra_hour_charge = floatval($booking_row['recorded_extra_hours_charge']);
                $driver = floatval($booking_row['recorded_driver_allowance']);
                $fuel_charges = floatval($booking_row['recorded_fuel_charge']);
                $tax = floatval($booking_row['igst']) + floatval($booking_row['cgst']) + floatval($booking_row['sgst']);
                $extras = floatval($booking_row['extras']);
                $advance_payment = floatval($booking_row['advance_payment_amount']);
                $gross_advance_amount = floatval($booking_row['gross_advance_amount']);
                $total_ex_tax = $base_fare + $extra_kms_charge + $extra_hour_charge + $fuel_charges + $driver + $extras;
                $sub_total = floatval($booking_row['amount_payable_level_2']);
                $op_final_bill_amount = $total_ex_tax + $tax;

                mysqli_begin_transaction($this->db);

                mysqli_query($this->db, "UPDATE operator_invoices SET op_level_status=2 WHERE booking_id='$booking_id'");
                if (mysqli_error($this->db)) {
                    mysqli_rollback($this->db);
                    $invalid_booking_ids[] = $input_booking_id;
                    continue;
                }

                mysqli_query($this->db, "INSERT INTO approve_operator_invoice_details(booking_id,extra_hour_charge,extra_kms_charge,driver,tax,advance_payment,final_bill_amount,fuel_charges,base_rate,total_ex_tax,sub_total,extras,adjustment,modified_by,gross_advance_amount,uploaded_file_url) VALUES('$booking_id','$extra_hour_charge','$extra_kms_charge','$driver','$tax','$advance_payment','$op_final_bill_amount','$fuel_charges','$base_fare','$total_ex_tax','$sub_total','$extras','$approval_adjustment','$admin_id','$gross_advance_amount','$uploaded_file_url')");
                if (mysqli_error($this->db)) {
                    mysqli_rollback($this->db);
                    $invalid_booking_ids[] = $input_booking_id;
                    continue;
                }

                $vendor_comment = mysqli_real_escape_string($this->db, $vendor_comment_raw);

                $update_parts = array();
                // if (abs($existing_adjustment - $adjustment) > 0.0001) {
                //     $update_parts[] = "adjustment_level_2='$adjustment'";
                // }
                // if ($existing_comment !== $comment) {
                //     $update_parts[] = "comment_level_2='$comment'";
                // }
                if ($vendor_comment !== '' && $existing_vendor_comment !== $vendor_comment) {
                    $update_parts[] = "adjustment_comment_for_vendor='$vendor_comment'";
                }

                if (!empty($update_parts)) {
                    $update_parts[] = "modified_by='$admin_id'";
                    mysqli_query($this->db, "UPDATE operator_self_invoices SET " . implode(',', $update_parts) . " WHERE booking_id='$booking_id'");
                    if (mysqli_error($this->db)) {
                        mysqli_rollback($this->db);
                        $invalid_booking_ids[] = $input_booking_id;
                        continue;
                    }
                }

                mysqli_commit($this->db);
                $updated_count++;
                $approved_count++;
            }

            $response = array(
                'updated_count' => $updated_count,
                'approved_count' => $approved_count,
                'invalid_booking_ids' => $invalid_booking_ids,
                'uploaded_file_url' => $uploaded_file_url
            );
            $success = array('success' => "1", "error" => "", "response" => $response);
            $this->response($this->json($success), 200);
        }catch(\Exception $e){
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
}

// Initiiate Library
$api = new API;
$api->processApi();
?>
