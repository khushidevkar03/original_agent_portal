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
                
                $totalAssBookingAmount = array_values(array_filter($totalAssBookingAmount, function ($item) {
                    return floatval($item['total_ass_bookings_amount']) != 0;
                }));
                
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
    
    private function getAllBookingsDepartmentWise() 
    {
        $token_id = $this->_request['access_token'];
    
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
    
        /*
         * financial_year expected:
         * 2025-2026
         *
         * Agar nahi aaya to current financial year.
         */
        $financial_year = isset($this->_request['financial_year'])
            ? trim($this->_request['financial_year'])
            : '';
    
        if ($financial_year != '') {
    
            $fy_parts = explode('-', $financial_year);
    
            if (
                count($fy_parts) != 2 ||
                !is_numeric($fy_parts[0]) ||
                !is_numeric($fy_parts[1])
            ) {
                $response = array(
                    'success' => "0",
                    'error' => 'Invalid financial year. Expected format: 2025-2026'
                );
    
                $this->response($this->json($response), 200);
                return;
            }
    
            $start_year = (int)$fy_parts[0];
            $end_year   = (int)$fy_parts[1];
    
        } else {
    
            /*
             * Current Indian financial year
             */
            $current_year  = (int)date('Y');
            $current_month = (int)date('n');
    
            if ($current_month >= 4) {
                $start_year = $current_year;
                $end_year   = $current_year + 1;
            } else {
                $start_year = $current_year - 1;
                $end_year   = $current_year;
            }
    
            $financial_year = $start_year . '-' . $end_year;
        }
    
        $from_date = $start_year . '-04-01 00:00:00';
        $to_date   = $end_year . '-04-01 00:00:00';
    
        try {
    
            $query = "
                SELECT
                    z.department,
            
                    SUM(CASE WHEN z.service = 'Cab'    THEN 1 ELSE 0 END) AS bookings,
                    SUM(CASE WHEN z.service = 'Bus'    THEN 1 ELSE 0 END) AS bus_bookings,
                    SUM(CASE WHEN z.service = 'Train'  THEN 1 ELSE 0 END) AS train_bookings,
                    SUM(CASE WHEN z.service = 'Hotel'  THEN 1 ELSE 0 END) AS hotel_bookings,
                    SUM(CASE WHEN z.service = 'Flight' THEN 1 ELSE 0 END) AS flight_bookings,
            
                    ROUND(SUM(CASE
                        WHEN z.service = 'Cab'
                        THEN z.sub_total
                        ELSE 0
                    END), 2) AS cab_sub_total,
            
                    ROUND(SUM(CASE
                        WHEN z.service = 'Bus'
                        THEN z.sub_total
                        ELSE 0
                    END), 2) AS bus_sub_total,
            
                    ROUND(SUM(CASE
                        WHEN z.service = 'Train'
                        THEN z.sub_total
                        ELSE 0
                    END), 2) AS train_sub_total,
            
                    ROUND(SUM(CASE
                        WHEN z.service = 'Hotel'
                        THEN z.sub_total
                        ELSE 0
                    END), 2) AS hotel_sub_total,
            
                    ROUND(SUM(CASE
                        WHEN z.service = 'Flight'
                        THEN z.sub_total
                        ELSE 0
                    END), 2) AS flight_sub_total,
            
                    COUNT(*) AS total_bookings,
            
                    ROUND(SUM(z.sub_total), 2) AS total_sub_total
            
                FROM
                (
                    /*
                     * One row per:
                     * department + service + booking
                     *
                     * This avoids subtotal duplication when one booking
                     * contains multiple people from the same department.
                     */
                    SELECT
                        COALESCE(NULLIF(p.department, ''), 'Not Assigned') AS department,
                        x.service,
                        x.booking_id,
                        MAX(x.sub_total) AS sub_total
            
                    FROM people p
            
                    INNER JOIN
                    (
                        /* ==================== CAB ==================== */
                        SELECT
                            pb.people_id,
                            b.id AS booking_id,
                            'Cab' AS service,
            
                            COALESCE(inv.sub_total, 0) AS sub_total
            
                        FROM people_bookings pb
            
                        INNER JOIN bookings b
                            ON b.id = pb.booking_id
            
                        LEFT JOIN invoice inv
                            ON inv.booking_id = b.id
            
                        WHERE b.admin_id = '$admin_id'
                          AND b.booking_date >= '$from_date'
                          AND b.booking_date < '$to_date'
            
            
                        UNION ALL
            
            
                        /* ==================== BUS ==================== */
                        SELECT
                            pbb.people_id,
                            bb.id AS booking_id,
                            'Bus' AS service,
            
                            COALESCE(inv.sub_total, 0) AS sub_total
            
                        FROM people_bus_bookings pbb
            
                        INNER JOIN bus_bookings bb
                            ON bb.id = pbb.booking_id
            
                        LEFT JOIN bus_invoice inv
                            ON inv.booking_id = bb.id
            
                        WHERE bb.admin_id = '$admin_id'
                          AND bb.booking_datetime >= '$from_date'
                          AND bb.booking_datetime < '$to_date'
            
            
                        UNION ALL
            
            
                        /* ==================== TRAIN ==================== */
                        SELECT
                            ptb.people_id,
                            tb.id AS booking_id,
                            'Train' AS service,
            
                            COALESCE(inv.sub_total, 0) AS sub_total
            
                        FROM people_train_bookings ptb
            
                        INNER JOIN train_bookings tb
                            ON tb.id = ptb.booking_id
            
                        LEFT JOIN train_invoice inv
                            ON inv.booking_id = tb.id
            
                        WHERE tb.admin_id = '$admin_id'
                          AND tb.booking_datetime >= '$from_date'
                          AND tb.booking_datetime < '$to_date'
            
            
                        UNION ALL
            
            
                        /* ==================== HOTEL ==================== */
                        SELECT
                            phb.people_id,
                            hb.id AS booking_id,
                            'Hotel' AS service,
            
                            COALESCE(inv.sub_total, 0) AS sub_total
            
                        FROM people_hotel_bookings phb
            
                        INNER JOIN hotel_bookings hb
                            ON hb.id = phb.booking_id
            
                        LEFT JOIN hotel_invoice inv
                            ON inv.booking_id = hb.id
            
                        WHERE hb.admin_id = '$admin_id'
                          AND hb.booking_date >= '$from_date'
                          AND hb.booking_date < '$to_date'
            
            
                        UNION ALL
            
            
                        /* ==================== FLIGHT ==================== */
                        SELECT
                            pfb.people_id,
                            fb.id AS booking_id,
                            'Flight' AS service,
            
                            COALESCE(inv.sub_total, 0) AS sub_total
            
                        FROM people_flight_bookings pfb
            
                        INNER JOIN flight_bookings fb
                            ON fb.id = pfb.booking_id
            
                        LEFT JOIN flight_invoice inv
                            ON inv.booking_id = fb.id
            
                        WHERE fb.admin_id = '$admin_id'
                          AND fb.booking_datetime >= '$from_date'
                          AND fb.booking_datetime < '$to_date'
            
                    ) x
                        ON x.people_id = p.id
            
                    GROUP BY
                        COALESCE(NULLIF(p.department, ''), 'Not Assigned'),
                        x.service,
                        x.booking_id
            
                ) z
            
                GROUP BY z.department
            
                ORDER BY total_bookings DESC
            ";

            
            
            // var_dump($query);die;
    
            $sql = mysqli_query($this->db, $query);
    
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }
    
            $result = array();
    
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    
                $rlt2 = array();
    
                $rlt2['department']       = $rlt['department'];
                $rlt2['bookings']         = (int)$rlt['bookings'];
                $rlt2['bus_bookings']     = (int)$rlt['bus_bookings'];
                $rlt2['train_bookings']   = (int)$rlt['train_bookings'];
                $rlt2['hotel_bookings']   = (int)$rlt['hotel_bookings'];
                $rlt2['flight_bookings']  = (int)$rlt['flight_bookings'];
                $rlt2['total_bookings']   = (int)$rlt['total_bookings'];
                
                // Sub totals
                $rlt2['cab_sub_total']    = (float)$rlt['cab_sub_total'];
                $rlt2['bus_sub_total']    = (float)$rlt['bus_sub_total'];
                $rlt2['train_sub_total']  = (float)$rlt['train_sub_total'];
                $rlt2['hotel_sub_total']  = (float)$rlt['hotel_sub_total'];
                $rlt2['flight_sub_total'] = (float)$rlt['flight_sub_total'];
            
                // All services amount
                $rlt2['total_sub_total'] = (float)$rlt['total_sub_total'];
    
                array_push($result, $rlt2);
            }
    
            /*
             * No data ho tab bhi success = 1 rakhna dashboard API ke liye better hai.
             */
            $response_data = array(
                'access_token'   => $token_id,
                'admin_id'       => $admin_id,
                'financial_year' => $financial_year,
                'from_date'      => $from_date,
                'to_date'        => date(
                    'Y-m-d H:i:s',
                    strtotime($to_date . ' -1 second')
                ),
                'Departments'    => $result
            );
    
            $success = array(
                'success' => "1",
                'error' => "",
                'response' => $response_data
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
}

// Initiiate Library
$api = new ANALYTICS();
$api->processApi();
