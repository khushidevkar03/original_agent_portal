<?php

ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);

include "../common.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
// require_once '../phpMailer/class.phpmailer.php';
require '../../../vendor/autoload.php';

class ANALYTICS extends REST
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
     * Database connection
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

    private function totalBookingDetails()
    {
        $token_id = $this->_request['access_token'];
        $yearNo=date("Y");
        $monthNo= 0;
        
        $date= $this->getFromAndToDate($yearNo,$monthNo);
        $fromDate=$date['from_date'];
        $toDate=$date['to_date'];
        
        try {
            $query = "CALL `getAllBookingsDetails`('$fromDate','$toDate')";
            $sql = mysqli_query($this->db, $query);

            $results = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $results[] = $row;
            }

            $result = array(
                'access_token' => $accessToken, // Replace with appropriate access token variable or value
                'TotalBookings' => $results,
            );

            $success = array(
                'success' => "1",
                "error" => "0",
                "response" => $result,
            );
            $this->response($this->json($success), 200);

        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 500);
        }
    }

    private function getAssignedBookingDetailsByAssignDate()
    {
        $token_id = $this->_request['access_token'];
        $bookingType = $this->_request['bookingType'];
        $yearNo=$this->_request['year'];
        $monthNo= $this->_request['month'];
      
        $date= $this->getFromAndToDate($yearNo,$monthNo);
        $fromDate=$date['from_date'];
        $toDate=$date['to_date'];
        
        try {
            $query = "CALL `getBookingDetailsByAssignDate`('$fromDate','$toDate')";
            $sql = mysqli_query($this->db, $query);

            $results = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $results[] = $row;
            }

            $result = array(
                'access_token' => $accessToken, // Replace with appropriate access token variable or value
                'TotalBookings' => $results,
            );

            $success = array(
                'success' => "1",
                "error" => "0",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 500);
        }
    }

    private function getYearlyBookingDetails(){
        $token_id = $this->_request['access_token'];
        $yearNo = $this->_request['year'];
        $monthNo = $this->_request['month'];
        
        $date= $this->getFromAndToDate($yearNo,$monthNo);
        $fromDate=$date['from_date'];
        $toDate=$date['to_date'];


        try{
            $query = "CALL `getAllBookingsDetails`('$fromDate','$toDate')";
            $sql = mysqli_query($this->db, $query);

            $results = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $results[] = $row;
            }

            $result = array(
                'access_token' => $token_id, // Replace with appropriate access token variable or value
                'TotalBookings' => $results,
            );

            $success = array(
                'success' => "1",
                "error" => "0",
                "response" => $result,
            );
            $this->response($this->json($success), 200);

        }catch(Exception $e){
            $this->response($this->json(array( 'success' => "0", 'error' => $e->getMessage())),500);
        }
    }

    private function getAdminYearlyBookingDetails()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $yearNo = $this->_request['year'];
        $monthNo = $this->_request['month'];

        $date= $this->getFromAndToDate($yearNo,$monthNo);
        $fromDate=$date['from_date'];
        $toDate=$date['to_date'];

        try {
            $query = "CALL `getAdminYearlyBookingDetails`($auth_id,'$fromDate','$toDate')";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings,
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

    private function taxivaxiAdminBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $query = "CALL `taxivaxiAdminTotalBookings`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings,
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

// client booking Analytics
    private function getBussinessAdminBookingAnalyticsDetails()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $year = $this->_request['year'];
        $month = $this->_request['month'];

        $date = $this->getFromAndToDate($year, $month);
        $fromDate=$date['from_date'];
        $toDate=$date['to_date'];
     
        
        try {
            $query1 = "CALL `getClientMonthlyBookings`($admin_id,'$fromDate','$toDate')";

            if (mysqli_multi_query($this->db, $query1)) {
                $allResultSets = array();

                do {
                    if ($sql = mysqli_store_result($this->db)) {
                        $resultSet = mysqli_fetch_assoc($sql);
                        $allResultSets[] = $resultSet;
                        mysqli_free_result($sql);
                    }
                } while (mysqli_next_result($this->db));
            }

            // Now $allResultSets contains all the result sets from the procedure
            $monthlyBookingDetails = $allResultSets;

            $query = "CALL `clientRouteWiseBookings`($admin_id, '$fromDate','$toDate')";
            $multiResult = mysqli_query($this->db, $query);

            $rlt[] = mysqli_fetch_all($multiResult, MYSQLI_ASSOC);
            $flightRoutes = $rlt;

            // Retrieve the second result set (top bus routes)
            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $busRoutes = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $trainRoutes = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $stateRoutes = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $stateTaxiRoutes = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $deptAvgBookings = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $totalAssBookingAmount = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $taxiAssBookingAmount = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $busAssBookingAmount = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $trainAssBookingAmount = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $hotelAssBookingAmount = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $flightAssBookingAmount = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            if (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                $result = mysqli_store_result($this->db);
                $bookingAmount = $result->fetch_all(MYSQLI_ASSOC);
                mysqli_free_result($result);
            }

            $result = array(
                'access_token' => $token,
                'admin_id' => $admin_id,
                'MonthlyBookingDetails' => $monthlyBookingDetails,
                'flightRoutes' => $flightRoutes,
                'busRoutes' => $busRoutes,
                'trainRoutes' => $trainRoutes,
                'stateRoutes' => $stateRoutes,
                'stateTaxiRoutes' => $stateTaxiRoutes,
                'deptAvgBookings' => $deptAvgBookings,
                'totalAssBookingAmount' => $totalAssBookingAmount,
                'taxiAssBookingAmount' => $taxiAssBookingAmount,
                'busAssBookingAmount' => $busAssBookingAmount,
                'trainAssBookingAmount' => $trainAssBookingAmount,
                'hotelAssBookingAmount' => $hotelAssBookingAmount,
                'flightAssBookingAmount' => $flightAssBookingAmount,
                'bookingAmount' => $bookingAmount,
            );

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    
    public function getFromAndToDate($year, $month)
    {
        $curr_year = date("Y");
        $curr_d = date("Y/m/d");
        $current_year = $year;
        $monthNo = $month;
        $prev_year = $current_year - 1;

        if ($monthNo == 0) {
            if ($curr_year == $current_year && (date("m") >= 4 && date("m") <= 12)) {
                $from_date = $current_year . '-04-01';
                $to_date = $current_year . '-12-31 23:59:59';
            } elseif ($curr_year == $current_year && (date("m") >= 1 && date("m") <= 3)) {
                $from_date = $current_year . '-01-01';
                $to_date = $current_year . '-03-31 23:59:59';
            } else {
                // $from_date = $prev_year . '-04-01';
                // $to_date = $current_year . '-03-31 23:59:59';
                $from_date = $current_year . '-04-01';
                $to_date = ($current_year + 1) . '-03-31 23:59:59';
            }
        } else {
            if ($monthNo == 1) {
                $from_date = $current_year . '-01-01';
                $to_date = $current_year . '-01-31 23:59:59';
            }

            if ($monthNo == 2) {
                $from_date = $current_year . '-02-01';
                $to_date = $current_year . '-02-29 23:59:59';
            }

            if ($monthNo == 3) {
                $from_date = $current_year . '-03-01';
                $to_date = $current_year . '-03-31 23:59:59';
            }

            if ($monthNo == 4) {
                $from_date = $current_year . '-04-01';
                $to_date = $current_year . '-04-30 23:59:59';
            }

            if ($monthNo == 5) {
                $from_date = $current_year . '-05-01';
                $to_date = $current_year . '-05-31 23:59:59';
            }

            if ($monthNo == 6) {
                $from_date = $current_year . '-06-01';
                $to_date = $current_year . '-06-30 23:59:59';
            }

            if ($monthNo == 7) {
                $from_date = $current_year . '-07-01';
                $to_date = $current_year . '-07-31 23:59:59';
            }

            if ($monthNo == 8) {
                $from_date = $current_year . '-08-01';
                $to_date = $current_year . '-08-31 23:59:59';
            }

            if ($monthNo == 9) {
                $from_date = $current_year . '-09-01';
                $to_date = $current_year . '-09-30 23:59:59';
            }

            if ($monthNo == 10) {
                $from_date = $current_year . '-10-01';
                $to_date = $current_year . '-10-31 23:59:59';
            }

            if ($monthNo == 11) {
                $from_date = $current_year . '-11-01';
                $to_date = $current_year . '-11-30 23:59:59';
            }

            if ($monthNo == 12) {
                $from_date = $current_year . '-12-01';
                $to_date = $current_year . '-12-31 23:59:59';
            }
        }
        return array('from_date' => $from_date, 'to_date' => $to_date);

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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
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
    
    private function clean($string)
    {
        $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
        $string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

        return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
    }

    /*
     * Encode array into JSON
     */
    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
}

// Initiiate Library
$api = new ANALYTICS();
$api->processApi();
