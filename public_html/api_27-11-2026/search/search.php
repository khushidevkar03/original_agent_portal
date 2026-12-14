<?php 

ini_set('disply_error',0);
error_reporting(E_ERROR | E_PARSE);

include "../common.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
// require_once '../phpMailer/class.phpmailer.php';
require '../../../vendor/autoload.php';


class Search extends REST {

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

    public function processApi()
    {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0) {
            $this->$func();
        } else {
            $this->response('', 404);
        }
    }

    // private function searchTaxiBookings()
    // {
    //     $token_id = $this->_request['access_token'];
    //     $user_type = $this->_request['user'];

    //     switch ($user_type) {
    //         case 'Taxivaxi':
    //             {
    //                 $auth_id = $this->checkTaxivaxiAdmin($token_id);
    //                 break;
    //             }
    //         case 'cadmin':
    //             {
    //                 $admin = $this->checkAdmin($token_id);
    //                 $auth_id = $admin['admin_id'];
    //                 break;
    //             }
    //     }
    //     $booking_id = $this->_request['booking_id'];
    //     $pickup_date = $this->_request['pickup_date'];
    //     $pickup_location = $this->_request['pickup_location'];
    //     $city_id = $this->_request['city_id'];
    //     $spoc_id = $this->_request['spoc_id'];
    //     $people_id = $this->_request['people_id'];
    //     $operator_name = $this->_request['operator_name'];
    //     $external_reference_no = $this->_request['crn_no'];
    //     $spoc_name = $this->_request['spoc_name'];
    //     $status = $this->_request['status'];
    //     if (is_string($status)) {
    //         $status = explode(',', $status);
    //     }

    //     try {
    //         $query = "SELECT b.*, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`, u.user_contact `spoc_contact`,i.status AS `invoice_status`
    //         from bookings `b`
    //         LEFT JOIN `invoice` AS `i` ON b.invoice_id = i.id 
    //         left join cities `c` on b.city_id = c.id
    //         left join taxi_types `tt` on b.taxi_type_id = tt.id
    //         left join `groups` `g` on b.group_id = g.id
    //         left join user_bookings `ub` on b.id = ub.booking_id
    //         left join users `u` on ub.user_id = u.id
    //         left join admins `a` on b.admin_id = a.id";

    //         if ($user_type == 'cadmin')
    //             $query .= " WHERE ( b.reference_no like '%$booking_id%'";
    //         else
    //             $query .= " WHERE b.reference_no like '%$booking_id%'";

    //         if ($pickup_date) {
    //             if ($booking_id)
    //                 $query .= " OR b.pickup_datetime like '$pickup_date%'";
    //             else
    //                 $query .= " AND b.pickup_datetime like '$pickup_date%'";
    //         }

    //         if ($pickup_location) {
    //             if ($booking_id)
    //                 $query .= " OR b.pickup_location like '%$pickup_location%'";
    //             else
    //                 $query .= " AND b.pickup_location like '%$pickup_location%'";
    //         }

    //         if ($city_id) {
    //             if ($booking_id)
    //                 $query .= " OR b.city_id = '$city_id'";
    //             else
    //                 $query .= " AND b.city_id = '$city_id'";
    //         }
    //         if ($spoc_id) {
    //             if ($booking_id)
    //                 $query .= " OR ub.user_id = '$spoc_id'";
    //             else
    //                 $query .= " AND ub.user_id = '$spoc_id'";
    //         }

    //         if ($spoc_name) {
    //             if ($booking_id)
    //                 $query .= " OR u.user_name LIKE '%$spoc_name%'";
    //             else
    //                 $query .= " AND u.user_name LIKE '%$spoc_name%'";
    //         }

    //         if ($operator_name) {
    //             if ($booking_id)
    //                 $query .= " OR b.operator_name like '%$operator_name%'";
    //             else
    //                 $query .= " AND b.operator_name like '%$operator_name%' AND DATEDIFF( NOW( ) , b.pickup_datetime) < 366";
    //         }
    //         if ($external_reference_no) {
    //             if ($booking_id)
    //                 $query .= " OR b.external_reference_no like '%$external_reference_no%'";
    //             else
    //                 $query .= " AND b.external_reference_no like '%$external_reference_no%'";
    //         }

    //         if ($user_type == 'cadmin')
    //             $query .= ") AND b.admin_id = '$auth_id'";
    //         else
    //             $query .= "";

    //         $query .= " ORDER BY b.pickup_datetime desc LIMIT 0,1000";
    //         // echo $query; die;

    //         $sql = mysqli_query($this->db, $query);

    //         if (mysqli_num_rows($sql) > 0) {
    //             $result = array();
    //             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

    //                 $booking_id = $rlt['id'];

    //                 $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

    //                 if (mysqli_num_rows($sql2) > 0) {
    //                     $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
    //                     $rlt['employee_name'] = $rlt2['employee_name'];
    //                     $rlt['employee_contact'] = $rlt2['employee_contact'];
    //                     $rlt['employee_email'] = $rlt2['employee_email'];
    //                     $rlt['employee_cid'] = $rlt2['employee_cid'];
    //                 }
    //                 if(!empty($status)){
    //                     if(in_array($rlt['invoice_status'], $status)) {
    //                     $result[] = $rlt;
    //                 } 
    //                 }else{
    //                     $result[] = $rlt;
    //                 }
                   
    //             }
    //             $result = array(
    //                 'access_token' => $token_id,
    //                 'Bookings' => $result
    //             );
    //             $success = array(
    //                 'success' => "1",
    //                 "error" => "",
    //                 "response" => $result
    //             );
    //             $this->response($this->json($success), 200);
    //         } else {
    //             $response = array(
    //                 'success' => "0",
    //                 'error' => 'No Result Found'
    //             );
    //             $this->response($this->json($response), 200);
    //         }
    //     } catch (Exception $e) {
    //         $response = array(
    //             'success' => "0",
    //             'error' => $e->getMessage()
    //         );
    //         $this->response($this->json($response), 200);
    //     }
    // }


     private function searchTaxiBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'Taxivaxi':
                {
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
            case 'cadmin':
                {
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $pickup_date = $this->_request['pickup_date'];
        $pickup_location = $this->_request['pickup_location'];
        $city_id = $this->_request['city_id'];
        $spoc_id = $this->_request['spoc_id'];
        $people_id = $this->_request['people_id'];
        $operator_name = $this->_request['operator_name'];
        $external_reference_no = $this->_request['crn_no'];
        $spoc_name = $this->_request['spoc_name'];
        $status = $this->_request['status'];
        if (is_string($status)) {
            $status = explode(',', $status);
        }

        try {
            $query = "SELECT b.*, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`, u.user_contact `spoc_contact`,i.status AS `invoice_status`
            from bookings `b`
            LEFT JOIN `invoice` AS `i` ON b.invoice_id = i.id 
            left join cities `c` on b.city_id = c.id
            left join taxi_types `tt` on b.taxi_type_id = tt.id
            left join `groups` `g` on b.group_id = g.id
            left join user_bookings `ub` on b.id = ub.booking_id
            left join users `u` on ub.user_id = u.id
            left join admins `a` on b.admin_id = a.id";

            if ($user_type == 'cadmin')
                $query .= " WHERE ( b.reference_no like '%$booking_id%'";
            else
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

            if ($spoc_name) {
                if ($booking_id)
                    $query .= " OR u.user_name LIKE '%$spoc_name%'";
                else
                    $query .= " AND u.user_name LIKE '%$spoc_name%'";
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

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

                    if (mysqli_num_rows($sql2) > 0) {
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $rlt['employee_name'] = $rlt2['employee_name'];
                        $rlt['employee_contact'] = $rlt2['employee_contact'];
                        $rlt['employee_email'] = $rlt2['employee_email'];
                        $rlt['employee_cid'] = $rlt2['employee_cid'];
                    }
        
                     $rlt['current_tab'] = [];

                            /* ---------- ALWAYS CHECK INVOICE FIRST ---------- */

                            if ($rlt['invoice_status'] == 1) {
                                $rlt['current_tab'][] = 'New Invoice Unbilled';
                            }

                            if ($rlt['invoice_status'] == 2) {
                                $rlt['current_tab'][] = 'Invoice Cleared By Spoc';
                            }

                            if ($rlt['invoice_status'] == 3 || $rlt['invoice_status'] == 7) {
                                $rlt['current_tab'][] = 'Invoice Correction / Comment from Client';
                            }

                            if ($rlt['invoice_status'] == 6) {
                                $rlt['current_tab'][] = 'Invoice Cleared For Billing';
                            }

                            if ($rlt['invoice_status'] == 9) {
                                $rlt['current_tab'][] = 'Invoice Tentative Bill Generated';
                            }

                            if ($rlt['invoice_status'] == 10) {
                                $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated';
                            }

                            if ($rlt['invoice_status'] == 4) {
                                $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid';
                            }

                            if ($rlt['invoice_status'] == 5) {
                                $rlt['current_tab'][] = 'Paid Invoice';
                            }

                            if ($rlt['invoice_status'] == 8) {
                                $rlt['current_tab'][] = 'Cancel Booking Invoice';
                            }



                            /* ---------- 1. Active Unassigned Bookings ---------- */
                    if (
                    $rlt['tour_type'] != 0
                    && $rlt['status_user'] == 1
                    && $rlt['status_employee'] == 1
                    && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
                    && $rlt['status_auth_taxivaxi'] < 2
                    && $rlt['pickup_datetime'] > date('Y-m-d H:i:s', strtotime('-12 hour'))
                ) {
                    $rlt['current_tab'][] = 'Active Unassigned Bookings';
                }


                            /* ---------- 2. Active Assigned Bookings ---------- */
                       if (
                        $rlt['status_user'] == 1
                        && $rlt['status_employee'] == 1
                        && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
                        && $rlt['status_auth_taxivaxi'] == 3
                        && $rlt['is_invoice'] == 0
                        && $rlt['pickup_datetime'] > date('Y-m-d H:i:s', strtotime('-12 hour'))
                    ) {
                        $rlt['current_tab'][] = 'Active Assigned Bookings';
                    }




                            /* ---------- 3. Archived Assigned Bookings ---------- */
                            if (
                                $rlt['booking_date'] > '2024-04-01'
                                && $rlt['status_user'] == 1
                                && $rlt['status_employee'] == 1
                                && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
                                && $rlt['status_auth_taxivaxi'] == 3
                                && $rlt['is_invoice'] == 0
                                && $rlt['pickup_datetime'] < date('Y-m-d H:i:s', strtotime('-12 hour')) // DATE_SUB(NOW(), INTERVAL 12 HOUR) > pickup_datetime
                            ) {
                                $rlt['current_tab'][] = 'Archived Assigned Bookings';
                            }




                            /* ---------- 4. Archived Unassigned Bookings ---------- */
                            if (
                                $rlt['booking_date'] > '2024-04-01'
                                && $rlt['status_user'] == 1
                                && $rlt['status_employee'] == 1
                                && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
                                && $rlt['status_auth_taxivaxi'] < 2
                                && $rlt['is_invoice'] == 0
                                && $rlt['pickup_datetime'] < date('Y-m-d H:i:s', strtotime('-12 hour')) // DATE_SUB(NOW(), INTERVAL 12 HOUR) > pickup_datetime
                            ) {
                                $rlt['current_tab'][] = 'Archived Unassigned Bookings';
                            }


                            /* ---------- 5. Cancelled / Rejected ---------- */
                            if (
                                $rlt['status_user'] == 2
                                || $rlt['status_employee'] == 2
                                || $rlt['status_auth1'] == 2
                                || $rlt['status_auth2'] == 2
                                || $rlt['status_auth_taxivaxi'] == 2
                            ) {
                                $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';
                            }





                            /* ---------- 6. Active (Unassigned Radio Bookings) ---------- */
                            if (
                                $rlt['tour_type'] == 0
                                && $rlt['status_user'] == 1
                                && $rlt['status_employee'] == 1
                                && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
                                && $rlt['status_auth_taxivaxi'] < 2
                                && $rlt['pickup_datetime'] > date('Y-m-d H:i:s', strtotime('-12 hour'))
                            ) {
                                $rlt['current_tab'][] = 'Active Radio Bookings (Unassigned)';
                            }


                            /* ---------- 7. Operator Issue ---------- */
                            if ($rlt['has_operator_issue'] == 1) {
                                $rlt['current_tab'][] = 'Operator Issue';
                            }


                            /* ---------- Default ---------- */
                            if (empty($rlt['current_tab'])) {
                                $rlt['current_tab'][] = 'Unknown';
                            }


                    if(!empty($status)){
                        if(in_array($rlt['invoice_status'], $status)) {
                        $result[] = $rlt;
                    } 
                    }else{
                        $result[] = $rlt;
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


//     private function searchTaxiBookings()
// {
//     $token_id = $this->_request['access_token'];
//     $user_type = $this->_request['user'];

//     switch ($user_type) {
//         case 'Taxivaxi':
//             $auth_id = $this->checkTaxivaxiAdmin($token_id);
//             break;

//         case 'cadmin':
//             $admin = $this->checkAdmin($token_id);
//             $auth_id = $admin['admin_id'];
//             break;
//     }

//     $booking_id = $this->_request['booking_id'];
//     $pickup_date = $this->_request['pickup_date'];
//     $pickup_location = $this->_request['pickup_location'];
//     $city_id = $this->_request['city_id'];
//     $spoc_id = $this->_request['spoc_id'];
//     $people_id = $this->_request['people_id'];
//     $operator_name = $this->_request['operator_name'];
//     $external_reference_no = $this->_request['crn_no'];
//     $spoc_name = $this->_request['spoc_name'];
//     $status = $this->_request['status'];

//     if (is_string($status)) {
//         $status = explode(',', $status);
//     }

//     try {
//         $query = "SELECT 
//                     b.*, 
//                     g.group_name,
//                     a.corporate_name,
//                     tt.name AS taxi_type_name,
//                     c.name AS city_name,
//                     u.user_name AS spoc_name,
//                     u.user_contact AS spoc_contact,
//                     i.status AS invoice_status
//                   FROM bookings b
//                   LEFT JOIN invoice i ON b.invoice_id = i.id
//                   LEFT JOIN cities c ON b.city_id = c.id
//                   LEFT JOIN taxi_types tt ON b.taxi_type_id = tt.id
//                   LEFT JOIN `groups` g ON b.group_id = g.id
//                   LEFT JOIN user_bookings ub ON b.id = ub.booking_id
//                   LEFT JOIN users u ON ub.user_id = u.id
//                   LEFT JOIN admins a ON b.admin_id = a.id";

//         if ($user_type == 'cadmin')
//             $query .= " WHERE (b.reference_no LIKE '%$booking_id%'";
//         else
//             $query .= " WHERE b.reference_no LIKE '%$booking_id%'";

//         if ($pickup_date) {
//             if ($booking_id)
//                 $query .= " OR b.pickup_datetime LIKE '$pickup_date%'";
//             else
//                 $query .= " AND b.pickup_datetime LIKE '$pickup_date%'";
//         }

//         if ($pickup_location) {
//             if ($booking_id)
//                 $query .= " OR b.pickup_location LIKE '%$pickup_location%'";
//             else
//                 $query .= " AND b.pickup_location LIKE '%$pickup_location%'";
//         }

//         if ($city_id) {
//             if ($booking_id)
//                 $query .= " OR b.city_id = '$city_id'";
//             else
//                 $query .= " AND b.city_id = '$city_id'";
//         }

//         if ($spoc_id) {
//             if ($booking_id)
//                 $query .= " OR ub.user_id = '$spoc_id'";
//             else
//                 $query .= " AND ub.user_id = '$spoc_id'";
//         }

//         if ($spoc_name) {
//             if ($booking_id)
//                 $query .= " OR u.user_name LIKE '%$spoc_name%'";
//             else
//                 $query .= " AND u.user_name LIKE '%$spoc_name%'";
//         }

//         if ($operator_name) {
//             if ($booking_id)
//                 $query .= " OR b.operator_name LIKE '%$operator_name%'";
//             else
//                 $query .= " AND b.operator_name LIKE '%$operator_name%' AND DATEDIFF(NOW(), b.pickup_datetime) < 366";
//         }

//         if ($external_reference_no) {
//             if ($booking_id)
//                 $query .= " OR b.external_reference_no LIKE '%$external_reference_no%'";
//             else
//                 $query .= " AND b.external_reference_no LIKE '%$external_reference_no%'";
//         }

//         if ($user_type == 'cadmin')
//             $query .= ") AND b.admin_id = '$auth_id'";

//         $query .= " ORDER BY b.pickup_datetime DESC LIMIT 0,1000";

//         $sql = mysqli_query($this->db, $query);

//         if (mysqli_num_rows($sql) > 0) {

//             $result = [];

//             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

//                 $booking_id = $rlt['id'];

//                 // EMPLOYEE DETAILS
//                 $sql2 = mysqli_query($this->db, 
//                     "SELECT 
//                         p.people_name AS employee_name,
//                         p.people_contact AS employee_contact,
//                         p.people_email AS employee_email,
//                         p.people_cid AS employee_cid 
//                      FROM people p
//                      INNER JOIN people_bookings pb ON pb.people_id = p.id 
//                      WHERE pb.booking_id = '$booking_id'
//                      LIMIT 1");

//                 if (mysqli_num_rows($sql2) > 0) {
//                     $r2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
//                     $rlt = array_merge($rlt, $r2);
//                 }

      

//                           $rlt['current_tab'] = [];

//                             /* ---------- ALWAYS CHECK INVOICE FIRST ---------- */

//                             if ($rlt['invoice_status'] == 1) {
//                                 $rlt['current_tab'][] = 'New Invoice Unbilled';
//                             }

//                             if ($rlt['invoice_status'] == 2) {
//                                 $rlt['current_tab'][] = 'Invoice Cleared By Spoc';
//                             }

//                             if ($rlt['invoice_status'] == 3 || $rlt['invoice_status'] == 7) {
//                                 $rlt['current_tab'][] = 'Invoice Correction / Comment from Client';
//                             }

//                             if ($rlt['invoice_status'] == 6) {
//                                 $rlt['current_tab'][] = 'Invoice Cleared For Billing';
//                             }

//                             if ($rlt['invoice_status'] == 9) {
//                                 $rlt['current_tab'][] = 'Invoice Tentative Bill Generated';
//                             }

//                             if ($rlt['invoice_status'] == 10) {
//                                 $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated';
//                             }

//                             if ($rlt['invoice_status'] == 4) {
//                                 $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid';
//                             }

//                             if ($rlt['invoice_status'] == 5) {
//                                 $rlt['current_tab'][] = 'Paid Invoice';
//                             }

//                             if ($rlt['invoice_status'] == 8) {
//                                 $rlt['current_tab'][] = 'Cancel Booking Invoice';
//                             }



//                             /* ---------- 1. Active Unassigned Bookings ---------- */
//                             if (
//                                 $rlt['tour_type'] != 0
//                                 && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
//                                 && $rlt['status_spoc'] == 1
//                                 && $rlt['status_employee'] == 1
//                                 && ($rlt['status_auth_taxivaxi'] < 2 || $rlt['status_auth_taxivaxi'] == 5)
//                                 && $rlt['is_assign'] == 0
//                                 && $rlt['pickup_datetime'] > date('Y-m-d H:i:s', strtotime('-12 hour'))   // DATE_SUB(NOW(), INTERVAL 12 HOUR) < pickup_datetime
//                                 && $rlt['is_cancelled'] == 0
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Unassigned Bookings';
//                             }



//                             /* ---------- 2. Active Assigned Bookings ---------- */
//                             if (
//                                 $rlt['tour_type'] == 0
//                                 && $rlt['status_user'] == 1
//                                 && $rlt['status_employee'] == 1
//                                 && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
//                                 && $rlt['status_auth_taxivaxi'] < 2
//                                 && $rlt['pickup_datetime'] > date('Y-m-d H:i:s', strtotime('-12 hour'))   // DATE_SUB(NOW(), INTERVAL 12 HOUR) < pickup_datetime
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Assigned Bookings';
//                             }



//                             /* ---------- 3. Archived Assigned Bookings ---------- */
//                             if (
//                                 $rlt['booking_date'] > '2024-04-01'
//                                 && $rlt['status_user'] == 1
//                                 && $rlt['status_employee'] == 1
//                                 && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
//                                 && $rlt['status_auth_taxivaxi'] == 3
//                                 && $rlt['is_invoice'] == 0
//                                 && $rlt['pickup_datetime'] < date('Y-m-d H:i:s', strtotime('-12 hour')) // DATE_SUB(NOW(), INTERVAL 12 HOUR) > pickup_datetime
//                             ) {
//                                 $rlt['current_tab'][] = 'Archived Assigned Bookings';
//                             }




//                             /* ---------- 4. Archived Unassigned Bookings ---------- */
//                             if (
//                                 $rlt['booking_date'] > '2024-04-01'
//                                 && $rlt['status_user'] == 1
//                                 && $rlt['status_employee'] == 1
//                                 && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
//                                 && $rlt['status_auth_taxivaxi'] < 2
//                                 && $rlt['is_invoice'] == 0
//                                 && $rlt['pickup_datetime'] < date('Y-m-d H:i:s', strtotime('-12 hour')) // DATE_SUB(NOW(), INTERVAL 12 HOUR) > pickup_datetime
//                             ) {
//                                 $rlt['current_tab'][] = 'Archived Unassigned Bookings';
//                             }


//                             /* ---------- 5. Cancelled / Rejected ---------- */
//                             if (
//                                 $rlt['status_user'] == 2
//                                 || $rlt['status_employee'] == 2
//                                 || $rlt['status_auth1'] == 2
//                                 || $rlt['status_auth2'] == 2
//                                 || $rlt['status_auth_taxivaxi'] == 2
//                             ) {
//                                 $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';
//                             }





//                             /* ---------- 6. Active (Unassigned Radio Bookings) ---------- */
//                             if (
//                                 $rlt['tour_type'] == 0
//                                 && $rlt['status_user'] == 1
//                                 && $rlt['status_employee'] == 1
//                                 && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
//                                 && $rlt['status_auth_taxivaxi'] < 2
//                                 && $rlt['pickup_datetime'] > date('Y-m-d H:i:s', strtotime('-12 hour'))
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Radio Bookings (Unassigned)';
//                             }


//                             /* ---------- 7. Operator Issue ---------- */
//                             if ($rlt['has_operator_issue'] == 1) {
//                                 $rlt['current_tab'][] = 'Operator Issue';
//                             }


//                             /* ---------- Default ---------- */
//                             if (empty($rlt['current_tab'])) {
//                                 $rlt['current_tab'][] = 'Unknown';
//                             }



//                 /* =========================================================== */

//                 if (!empty($status)) {
//                     if (in_array($rlt['invoice_status'], $status)) {
//                         $result[] = $rlt;
//                     }
//                 } else {
//                     $result[] = $rlt;
//                 }
//             }

//             $response = [
//                 "success" => "1",
//                 "error" => "",
//                 "response" => [
//                     "access_token" => $token_id,
//                     "Bookings" => $result
//                 ]
//             ];

//             $this->response($this->json($response), 200);

//         } else {
//             $this->response($this->json([
//                 "success" => "0",
//                 "error" => "No Result Found"
//             ]), 200);
//         }

//     } catch (Exception $e) {
//         $this->response($this->json([
//             "success" => "0",
//             "error" => $e->getMessage()
//         ]), 200);
//     }
// }


    //  private function searchTrainBookings() {
    //     $token_id = $this->_request['access_token'];
    //     $user_type = $this->_request['user'];

    //     switch ($user_type) {
    //         case 'Taxivaxi': {
    //                 $auth_id = $this->checkTaxivaxiAdmin($token_id);
    //                 break;
    //             }
    //         case 'cadmin': {
    //                 $admin = $this->checkAdmin($token_id);
    //                 $auth_id = $admin['admin_id'];
    //                 break;
    //             }
    //     }
    //     $booking_id = $this->_request['booking_id'];
    //     $pnr_no = $this->_request['pnr_no'];
    //     $city = $this->_request['city'];
    //     $pickup_date = $this->_request['pickup_date'];
    //     $spoc_id = $this->_request['spoc_id'];
    //     $ass_code = $this->_request['ass_code'];
    //     $spoc_name = $this->_request['spoc_name'];
    //     $status = $this->_request['status'];
    //     if (is_string($status)) {
    //         $status = explode(',', $status);
    //     }

    //     $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email, a.corporate_name,i.status AS `invoice_status` from train_bookings `b` 
    //     left join users `u` on b.user_id = u.id 
    //     LEFT JOIN `train_invoice` AS `i` ON b.invoice_id = i.id 
    //     left join admins `a` on b.admin_id=a.id";

    //     $query .= " WHERE b.reference_no like '%$booking_id%'";

    //     if ($ass_code) {
    //         if ($booking_id)
    //             $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
    //         else
    //             $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
    //     }

    //     if ($pnr_no) {
    //         if ($booking_id)
    //             $query .= " OR b.pnr_number like '%$pnr_no%'";
    //         else
    //             $query .= " AND b.pnr_number like '%$pnr_no%'";
    //     }

    //     if ($city) {
    //         if ($booking_id)
    //             $query .= " OR b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%'";
    //         else
    //             $query .= " AND (b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%')";
    //     }

    //     if ($pickup_date) {
    //         if ($booking_id)
    //             $query .= " OR b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%'";
    //         else
    //             $query .= " AND (b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%')";
    //     }

    //     if ($spoc_id) {
    //         if ($booking_id)
    //             $query .= " OR b.user_id = '$spoc_id'";
    //         else
    //             $query .= " AND b.user_id = '$spoc_id'";
    //     }

    //     if ($spoc_name) {
    //         if ($booking_id)
    //             $query .= " OR u.user_name LIKE '%$spoc_name%'";
    //         else
    //             $query .= " AND u.user_name LIKE '%$spoc_name%'";
    //     }

    //     if ($user_type == 'cadmin')
    //         $query .= " AND b.admin_id = '$auth_id'";

    //     $query .= " ORDER BY b.date_of_journey desc";

    //     try {

    //         $sql = mysqli_query($this->db, $query);

    //         if (mysqli_num_rows($sql) > 0) {
    //             $result = array();
    //             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                 if ($rlt['status_spoc'] == '1') {
    //                     if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
    //                         $rlt['status'] = "Pending for Approval";
    //                         $rlt['status_color'] = 'orange';
    //                     } elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth1'] == '2') {
    //                         $rlt['status'] = "Cancelled By Approver";
    //                         $rlt['status_color'] = 'red';
    //                     } else {
    //                         if ($rlt['status_auth_taxivaxi'] == '0') {
    //                             $rlt['status'] = "Approved";
    //                             $rlt['status_color'] = 'blue';
    //                         } elseif ($rlt['status_auth_taxivaxi'] == '1') {
    //                             $rlt['status'] = "Confirmed By TaxiVaxi";
    //                             $rlt['status_color'] = 'blue';
    //                         } elseif ($rlt['status_auth_taxivaxi'] == '2') {
    //                             $rlt['status'] = "Cancelled By TaxiVaxi";
    //                             $rlt['status_color'] = 'red';
    //                         } elseif ($rlt['status_auth_taxivaxi'] == '3') {
    //                             $rlt['status'] = "Assigned";
    //                             $rlt['status_color'] = 'green';
    //                         }
    //                     }
    //                 } else {
    //                     $rlt['status'] = "Cancelled By Spoc";
    //                     $rlt['status_color'] = 'red';
    //                 }

    //                 $passengers = array();
    //                 $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_train_bookings `pb` on pb.people_id = p.id where pb.booking_id = '" . $rlt['id'] . "'";

    //                 $sql_p = mysqli_query($this->db, $query_p);

    //                 if (mysqli_num_rows($sql_p) > 0) {
    //                     while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
    //                         $passengers[] = $rlt_p;
    //                     }
    //                 }
    //                 $rlt['Passengers'] = $passengers;

    //                 if(!empty($status)){
    //                     if(in_array($rlt['invoice_status'], $status)) {
    //                     $result[] = $rlt;
    //                 } 
    //                 }else{
    //                     $result[] = $rlt;
    //                 }
    //             }
    //             $result = array('access_token' => $token_id, 'Bookings' => $result);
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

//     private function searchTrainBookings() {
//     $token_id = $this->_request['access_token'];
//     $user_type = $this->_request['user'];

//     switch ($user_type) {
//         case 'Taxivaxi': {
//                 $auth_id = $this->checkTaxivaxiAdmin($token_id);
//                 break;
//             }
//         case 'cadmin': {
//                 $admin = $this->checkAdmin($token_id);
//                 $auth_id = $admin['admin_id'];
//                 break;
//             }
//     }

//     $booking_id = $this->_request['booking_id'];
//     $pnr_no = $this->_request['pnr_no'];
//     $city = $this->_request['city'];
//     $pickup_date = $this->_request['pickup_date'];
//     $spoc_id = $this->_request['spoc_id'];
//     $ass_code = $this->_request['ass_code'];
//     $spoc_name = $this->_request['spoc_name'];
//     $status = $this->_request['status'];

//     if (is_string($status)) {
//         $status = explode(',', $status);
//     }

//     $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email, 
//     a.corporate_name,i.status AS `invoice_status` 
//     FROM train_bookings `b` 
//     LEFT JOIN users `u` ON b.user_id = u.id 
//     LEFT JOIN `train_invoice` AS `i` ON b.invoice_id = i.id 
//     LEFT JOIN admins `a` ON b.admin_id = a.id";

//     $query .= " WHERE b.reference_no like '%$booking_id%'";

//     if ($ass_code) {
//         if ($booking_id)
//             $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
//         else
//             $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
//     }

//     if ($pnr_no) {
//         if ($booking_id)
//             $query .= " OR b.pnr_number like '%$pnr_no%'";
//         else
//             $query .= " AND b.pnr_number like '%$pnr_no%'";
//     }

//     if ($city) {
//         if ($booking_id)
//             $query .= " OR b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%$city%'";
//         else
//             $query .= " AND (b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%$city%')";
//     }

//     if ($pickup_date) {
//         if ($booking_id)
//             $query .= " OR b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%'";
//         else
//             $query .= " AND (b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%')";
//     }

//     if ($spoc_id) {
//         if ($booking_id)
//             $query .= " OR b.user_id = '$spoc_id'";
//         else
//             $query .= " AND b.user_id = '$spoc_id'";
//     }

//     if ($spoc_name) {
//         if ($booking_id)
//             $query .= " OR u.user_name LIKE '%$spoc_name%'";
//         else
//             $query .= " AND u.user_name LIKE '%$spoc_name%'";
//     }

//     if ($user_type == 'cadmin')
//         $query .= " AND b.admin_id = '$auth_id'";

//     $query .= " ORDER BY b.date_of_journey DESC";

//     try {

//         $sql = mysqli_query($this->db, $query);

//         if (mysqli_num_rows($sql) > 0) {
//             $result = array();

//             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

//                 /* ------------------------------
//                    BOOKING STATUS (YOUR ORIGINAL)
//                 ------------------------------ */
//                 if ($rlt['status_spoc'] == '1') {

//                     if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
//                         $rlt['status'] = "Pending for Approval";
//                         $rlt['status_color'] = 'orange';
//                     } elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
//                         $rlt['status'] = "Cancelled By Approver";
//                         $rlt['status_color'] = 'red';
//                     } else {
//                         if ($rlt['status_auth_taxivaxi'] == '0') {
//                             $rlt['status'] = "Approved";
//                             $rlt['status_color'] = 'blue';
//                         } elseif ($rlt['status_auth_taxivaxi'] == '1') {
//                             $rlt['status'] = "Confirmed By TaxiVaxi";
//                             $rlt['status_color'] = 'blue';
//                         } elseif ($rlt['status_auth_taxivaxi'] == '2') {
//                             $rlt['status'] = "Cancelled By TaxiVaxi";
//                             $rlt['status_color'] = 'red';
//                         } elseif ($rlt['status_auth_taxivaxi'] == '3') {
//                             $rlt['status'] = "Assigned";
//                             $rlt['status_color'] = 'green';
//                         }
//                     }

//                 } else {
//                     $rlt['status'] = "Cancelled By Spoc";
//                     $rlt['status_color'] = 'red';
//                 }


//                 /* =============================
//                    CURRENT TAB (BOOKING)
//                 ============================= */
//                  $rlt['current_tab'] = [];


//                             if ($rlt['invoice_status'] == 1) {
//                                 $rlt['current_tab'][] = 'New Invoice Unbilled';
//                             }

//                             if ($rlt['invoice_status'] == 2) {
//                                 $rlt['current_tab'][] = 'Invoice Cleared By Spoc';
//                             }

//                             if ($rlt['invoice_status'] == 3 || $rlt['invoice_status'] == 7) {
//                                 $rlt['current_tab'][] = 'Invoice Correction / Comment from Client';
//                             }

//                             if ($rlt['invoice_status'] == 6) {
//                                 $rlt['current_tab'][] = 'Invoice Cleared For Billing';
//                             }

//                             if ($rlt['invoice_status'] == 9) {
//                                 $rlt['current_tab'][] = 'Invoice Tentative Bill Generated';
//                             }

//                             if ($rlt['invoice_status'] == 10) {
//                                 $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated';
//                             }

//                             if ($rlt['invoice_status'] == 4) {
//                                 $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid';
//                             }

//                             if ($rlt['invoice_status'] == 5) {
//                                 $rlt['current_tab'][] = 'Paid Invoice';
//                             }

//                             if ($rlt['invoice_status'] == 8) {
//                                 $rlt['current_tab'][] = 'Cancel Booking Invoice';
//                             }



//                             $journeyTime = strtotime($rlt['date_of_journey'] . ' ' . ($rlt['time_of_journey'] ?? '00:00:00'));

//                             // ================================
//                             // Active Bookings (Unassigned) - General (CASE '1')
//                             // ================================
//                             if (
//                                 $rlt['status_spoc'] == 1
//                                 && $rlt['status_employee'] == 1
//                                 && ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1)
//                                 && ($rlt['status_auth1'] != 2 || $rlt['status_auth2'] != 2)
//                                 && in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 5])
//                                 && $rlt['booking_status'] == 1
//                                 && $rlt['date_of_journey'] > date('Y-m-d H:i:s', strtotime('-24 hour')) // DATE_SUB(NOW(), INTERVAL 24 HOUR) < date_of_journey
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Bookings(Unassigned) - General';
//                             }


//                             // ================================
//                             // Active Bookings (Unassigned) - Tatkal (CASE '12')
//                             // ================================
//                             if (
//                                 $rlt['status_spoc'] == 1 &&
//                                 $rlt['status_employee'] == 1 &&
//                                 ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1) &&
//                                 ($rlt['status_auth1'] != 2 || $rlt['status_auth2'] != 2) &&
//                                 in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 5]) &&
//                                 $rlt['booking_status'] == 2 &&
//                                 strtotime($rlt['date_of_journey']) > strtotime('-24 hours') // DATE_SUB(NOW(), INTERVAL 24 HOUR) < b.date_of_journey
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Bookings(Unassigned) - Tatkal';
//                             }



//                             // ================================
//                             // Active Bookings (Unassigned) - Not Booked In Tatkal (CASE '13')
//                             // ================================
//                             if (
//                                 $rlt['status_spoc'] == 1 &&
//                                 $rlt['status_employee'] == 1 &&
//                                 ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1) &&
//                                 ($rlt['status_auth1'] != 2 || $rlt['status_auth2'] != 2) &&
//                                 in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 5]) &&
//                                 $rlt['booking_status'] == 3 &&
//                                 strtotime($rlt['date_of_journey']) > strtotime('-24 hours') // DATE_SUB(NOW(), INTERVAL 24 HOUR) < b.date_of_journey
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Bookings(Unassigned) - Not Booked In Tatkal';
//                             }

//                             // ================================
//                             // Archived Bookings (Assigned) (CASE '4')
//                             // ================================
//                             if (
//                                 $rlt['status_spoc'] == 1 &&
//                                 $rlt['status_employee'] == 1 &&
//                                 ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1) &&
//                                 (int)$rlt['status_auth_taxivaxi'] === 3 &&
//                                 $rlt['is_invoice'] == 0
//                             ) {
//                                 $rlt['current_tab'][] = 'Archived Bookings(Assigned)';
//                             }


//                             // ================================
//                             // Archived Bookings (Unassigned) (CASE '3')
//                             // ================================
//                             if (
//                                 $rlt['status_spoc'] == 1 &&
//                                 $rlt['status_employee'] == 1 &&
//                                 ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1) &&
//                                 ($rlt['status_auth1'] != 2 || $rlt['status_auth2'] != 2) &&
//                                 (int)$rlt['status_auth_taxivaxi'] < 2 &&
//                                 $rlt['is_invoice'] == 0 &&
//                                 strtotime($rlt['date_of_journey']) <= strtotime('-24 hours') // DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.date_of_journey
//                             ) {
//                                 $rlt['current_tab'][] = 'Archived Bookings(Unassigned)';
//                             }


//                             // ================================
//                             // Cancelled / Rejected (CASE '5')
//                             // ================================
//                             if (
//                                 $rlt['status_spoc'] == 2 ||
//                                 $rlt['status_employee'] == 2 ||
//                                 $rlt['status_auth1'] == 2 ||
//                                 $rlt['status_auth2'] == 2 ||
//                                 (int)$rlt['status_auth_taxivaxi'] === 2
//                             ) {
//                                 $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';
//                             }

//                             // ================================
//                             // Active Bookings (Assigned) (CASE '2')
//                             // ================================
//                             if (
//                                 $rlt['status_spoc'] == 1 &&
//                                 $rlt['status_employee'] == 1 &&
//                                 ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1) &&
//                                 ($rlt['status_auth1'] != 2 || $rlt['status_auth2'] != 2) &&
//                                 (int)$rlt['status_auth_taxivaxi'] === 3 &&
//                                 strtotime($rlt['date_of_journey']) > strtotime('-12 hours') // DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.date_of_journey
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Bookings(Assigned)';
//                             }


//                 $passengers = array();
//                 $query_p = "SELECT p.people_name,p.people_contact,p.people_email,p.people_cid 
//                             FROM people p 
//                             INNER JOIN people_train_bookings pb 
//                             ON pb.people_id = p.id 
//                             WHERE pb.booking_id = '" . $rlt['id'] . "'";

//                 $sql_p = mysqli_query($this->db, $query_p);

//                 if (mysqli_num_rows($sql_p) > 0) {
//                     while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
//                         $passengers[] = $rlt_p;
//                     }
//                 }

//                 $rlt['Passengers'] = $passengers;


//                 /* ------------------------------
//                    FILTER BY INVOICE STATUS
//                 ------------------------------ */
//                 if (!empty($status)) {
//                     if (in_array($rlt['invoice_status'], $status)) {
//                         $result[] = $rlt;
//                     }
//                 } else {
//                     $result[] = $rlt;
//                 }
//             }

//             $response_data = array('access_token' => $token_id, 'Bookings' => $result);
//             $success = array('success' => "1", "error" => "", "response" => $response_data);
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

  private function searchTrainBookings() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'Taxivaxi': {
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
            case 'cadmin': {
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $pnr_no = $this->_request['pnr_no'];
        $city = $this->_request['city'];
        $pickup_date = $this->_request['pickup_date'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        $spoc_name = $this->_request['spoc_name'];
        $status = $this->_request['status'];
        if (is_string($status)) {
            $status = explode(',', $status);
        }

        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email, a.corporate_name,i.status AS `invoice_status` from train_bookings `b` 
        left join users `u` on b.user_id = u.id 
        LEFT JOIN `train_invoice` AS `i` ON b.invoice_id = i.id 
        left join admins `a` on b.admin_id=a.id";

        $query .= " WHERE b.reference_no like '%$booking_id%'";

        if ($ass_code) {
            if ($booking_id)
                $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            else
                $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
        }

        if ($pnr_no) {
            if ($booking_id)
                $query .= " OR b.pnr_number like '%$pnr_no%'";
            else
                $query .= " AND b.pnr_number like '%$pnr_no%'";
        }

        if ($city) {
            if ($booking_id)
                $query .= " OR b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%'";
            else
                $query .= " AND (b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%')";
        }

        if ($pickup_date) {
            if ($booking_id)
                $query .= " OR b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%'";
            else
                $query .= " AND (b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%')";
        }

        if ($spoc_id) {
            if ($booking_id)
                $query .= " OR b.user_id = '$spoc_id'";
            else
                $query .= " AND b.user_id = '$spoc_id'";
        }

        if ($spoc_name) {
            if ($booking_id)
                $query .= " OR u.user_name LIKE '%$spoc_name%'";
            else
                $query .= " AND u.user_name LIKE '%$spoc_name%'";
        }

        if ($user_type == 'cadmin')
            $query .= " AND b.admin_id = '$auth_id'";

        $query .= " ORDER BY b.date_of_journey desc";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    if ($rlt['status_spoc'] == '1') {
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
                            $rlt['status'] = "Pending for Approval";
                            $rlt['status_color'] = 'orange';
                        } elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth1'] == '2') {
                            $rlt['status'] = "Cancelled By Approver";
                            $rlt['status_color'] = 'red';
                        } else {
                            if ($rlt['status_auth_taxivaxi'] == '0') {
                                $rlt['status'] = "Approved";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '1') {
                                $rlt['status'] = "Confirmed By TaxiVaxi";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                                $rlt['status'] = "Cancelled By TaxiVaxi";
                                $rlt['status_color'] = 'red';
                            } elseif ($rlt['status_auth_taxivaxi'] == '3') {
                                $rlt['status'] = "Assigned";
                                $rlt['status_color'] = 'green';
                            }
                        }
                    } else {
                        $rlt['status'] = "Cancelled By Spoc";
                        $rlt['status_color'] = 'red';
                    }


                     $rlt['current_tab'] = [];


                            if ($rlt['invoice_status'] == 1) {
                                $rlt['current_tab'][] = 'New Invoice Unbilled';
                            }

                            if ($rlt['invoice_status'] == 2) {
                                $rlt['current_tab'][] = 'Invoice Cleared By Spoc';
                            }

                            if ($rlt['invoice_status'] == 3 || $rlt['invoice_status'] == 7) {
                                $rlt['current_tab'][] = 'Invoice Correction / Comment from Client';
                            }

                            if ($rlt['invoice_status'] == 6) {
                                $rlt['current_tab'][] = 'Invoice Cleared For Billing';
                            }

                            if ($rlt['invoice_status'] == 9) {
                                $rlt['current_tab'][] = 'Invoice Tentative Bill Generated';
                            }

                            if ($rlt['invoice_status'] == 10) {
                                $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated';
                            }

                            if ($rlt['invoice_status'] == 4) {
                                $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid';
                            }

                            if ($rlt['invoice_status'] == 5) {
                                $rlt['current_tab'][] = 'Paid Invoice';
                            }

                            if ($rlt['invoice_status'] == 8) {
                                $rlt['current_tab'][] = 'Cancel Booking Invoice';
                            }



if (
    (int)$rlt['status_spoc'] === 1 &&
    (int)$rlt['status_employee'] === 1 &&
    ((int)$rlt['status_auth1'] === 1 || (int)$rlt['status_auth2'] === 1) &&
    ((int)$rlt['status_auth1'] !== 2 || (int)$rlt['status_auth2'] !== 2) &&
    in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 5]) &&
    $rlt['booking_status'] === 'General Booking' && // <--- match string
    strtotime($rlt['date_of_journey']) > strtotime('-24 hours')
) {
    $rlt['current_tab'][] = 'Active Bookings(Unassigned) - General';
}

// ================================
// Active Bookings (Unassigned) - Tatkal (CASE '12')
// ================================
if (
    (int)$rlt['status_spoc'] === 1 &&
    (int)$rlt['status_employee'] === 1 &&
    ((int)$rlt['status_auth1'] === 1 || (int)$rlt['status_auth2'] === 1) &&
    ((int)$rlt['status_auth1'] !== 2 || (int)$rlt['status_auth2'] !== 2) &&
    in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 5]) &&
    (int)$rlt['booking_status'] === 2 &&
    strtotime($rlt['date_of_journey']) > strtotime('-24 hours')
) {
    $rlt['current_tab'][] = 'Active Bookings(Unassigned) - Tatkal';
}

// ================================
// Active Bookings (Unassigned) - Not Booked In Tatkal (CASE '13')
// ================================
if (
    (int)$rlt['status_spoc'] === 1 &&
    (int)$rlt['status_employee'] === 1 &&
    ((int)$rlt['status_auth1'] === 1 || (int)$rlt['status_auth2'] === 1) &&
    ((int)$rlt['status_auth1'] !== 2 || (int)$rlt['status_auth2'] !== 2) &&
    in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 5]) &&
    (int)$rlt['booking_status'] === 3 &&
    strtotime($rlt['date_of_journey']) > strtotime('-24 hours')
) {
    $rlt['current_tab'][] = 'Active Bookings(Unassigned) - Not Booked In Tatkal';
}

// ================================
// Archived Bookings (Assigned) (CASE '4')
// ================================
if (
    (int)$rlt['status_spoc'] === 1 &&
    (int)$rlt['status_employee'] === 1 &&
    ((int)$rlt['status_auth1'] === 1 || (int)$rlt['status_auth2'] === 1) &&
    (int)$rlt['status_auth_taxivaxi'] === 3 &&
    (int)$rlt['is_invoice'] === 0
) {
    $rlt['current_tab'][] = 'Archived Bookings(Assigned)';
}

// ================================
// Archived Bookings (Unassigned) (CASE '3')
// ================================
if (
    (int)$rlt['status_spoc'] === 1 &&
    (int)$rlt['status_employee'] === 1 &&
    ((int)$rlt['status_auth1'] === 1 || (int)$rlt['status_auth2'] === 1) &&
    ((int)$rlt['status_auth1'] !== 2 || (int)$rlt['status_auth2'] !== 2) &&
    (int)$rlt['status_auth_taxivaxi'] < 2 &&
    (int)$rlt['is_invoice'] === 0 &&
    strtotime($rlt['date_of_journey']) <= strtotime('-24 hours')
) {
    $rlt['current_tab'][] = 'Archived Bookings(Unassigned)';
}

// ================================
// Cancelled / Rejected (CASE '5')
// ================================
if (
    (int)$rlt['status_spoc'] === 2 ||
    (int)$rlt['status_employee'] === 2 ||
    (int)$rlt['status_auth1'] === 2 ||
    (int)$rlt['status_auth2'] === 2 ||
    (int)$rlt['status_auth_taxivaxi'] === 2
) {
    $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';
}

// ================================
// Active Bookings (Assigned) (CASE '2')
// ================================
if (
    (int)$rlt['status_spoc'] === 1 &&
    (int)$rlt['status_employee'] === 1 &&
    ((int)$rlt['status_auth1'] === 1 || (int)$rlt['status_auth2'] === 1) &&
    ((int)$rlt['status_auth1'] !== 2 || (int)$rlt['status_auth2'] !== 2) &&
    (int)$rlt['status_auth_taxivaxi'] === 3 &&
    strtotime($rlt['date_of_journey']) > strtotime('-12 hours')
) {
    $rlt['current_tab'][] = 'Active Bookings(Assigned)';
}




                    $passengers = array();
                    $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_train_bookings `pb` on pb.people_id = p.id where pb.booking_id = '" . $rlt['id'] . "'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;

                    if(!empty($status)){
                        if(in_array($rlt['invoice_status'], $status)) {
                        $result[] = $rlt;
                    } 
                    }else{
                        $result[] = $rlt;
                    }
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


    // private function searchBusBookings() {
    //     $token_id = $this->_request['access_token'];
    //     $user_type = $this->_request['user'];
    //     $status = $this->_request['status'];
    //     if (is_string($status)) {
    //         $status = explode(',', $status);
    //     }

    //     switch ($user_type) {
    //         case 'Taxivaxi': {
    //                 $auth_id = $this->checkTaxivaxiAdmin($token_id);
    //                 break;
    //             }
    //         case 'cadmin': {
    //                 $admin = $this->checkAdmin($token_id);
    //                 $auth_id = $admin['admin_id'];
    //                 break;
    //             }
    //     }
    //     //$auth_id = $this->checkTaxivaxiAdmin($token_id);
    //     $booking_id = $this->_request['booking_id'];
    //     $ticket_no = $this->_request['ticket_no'];
    //     $pnr_no = $this->_request['pnr_no'];
    //     $city = $this->_request['city'];
    //     $pickup_date = $this->_request['pickup_date'];
    //     $spoc_id = $this->_request['spoc_id'];
    //     $ass_code = $this->_request['ass_code'];
    //     $spoc_name = $this->_request['spoc_name'];

    //     $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email, a.corporate_name,i.status AS `invoice_status` from bus_bookings `b` 
    //     left join users `u` on b.user_id = u.id
    //     LEFT JOIN `bus_invoice` AS `i` ON b.invoice_id = i.id 
    //     left join admins `a` on b.admin_id=a.id";

    //     if ($user_type == 'cadmin')
    //         $query .= " WHERE ( b.reference_no like '%$booking_id%'";
    //     else
    //         $query .= " WHERE b.reference_no like '%$booking_id%'";

    //     if ($ass_code) {
    //         if ($booking_id)
    //             $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
    //         else
    //             $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
    //     }

    //     if ($pnr_no) {
    //         if ($booking_id)
    //             $query .= " OR b.pnr_number like '%$pnr_no%'";
    //         else
    //             $query .= " AND b.pnr_number like '%$pnr_no%'";
    //     }
        
    //     if ($ticket_no) {
    //         if ($booking_id)
    //             $query .= " OR b.ticket_number like '%$ticket_no%'";
    //         else
    //             $query .= " AND b.ticket_number like '%$ticket_no%'";
    //     }

    //     if ($city) {
    //         if ($booking_id)
    //             $query .= " OR b.pickup_city like '%$city%' OR b.drop_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%'";
    //         else
    //             $query .= " AND (b.pickup_city like '%$city%' OR b.drop_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%')";
    //     }

    //     if ($pickup_date) {
    //         if ($booking_id)
    //             $query .= " OR b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%'";
    //         else
    //             $query .= " AND (b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%')";
    //     }

    //     if ($spoc_id) {
    //         if ($booking_id)
    //             $query .= " OR b.user_id = '$spoc_id'";
    //         else
    //             $query .= " AND b.user_id = '$spoc_id'";
    //     }

    //     if ($spoc_name) {
    //         if ($booking_id)
    //             $query .= " OR u.user_name LIKE '%$spoc_name%'";
    //         else
    //             $query .= " AND u.user_name LIKE '%$spoc_name%'";
    //     }

    //     if ($user_type == 'cadmin')
    //         $query .= ") AND b.admin_id = '$auth_id'";


    //     $query .= " ORDER BY b.date_of_journey desc";

        

    //     try {

    //         $sql = mysqli_query($this->db, $query);

    //         if (mysqli_num_rows($sql) > 0) {
    //             $result = array();
    //             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
    //                 $passengers = array();
    //                 $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '" . $rlt['id'] . "'";

    //                 $sql_p = mysqli_query($this->db, $query_p);

    //                 if (mysqli_num_rows($sql_p) > 0) {
    //                     while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
    //                         $passengers[] = $rlt_p;
    //                     }
    //                 }
    //                 $rlt['Passengers'] = $passengers;
    //                 if(!empty($status)){
    //                     if(in_array($rlt['invoice_status'], $status)) {
    //                     $result[] = $rlt;
    //                 } 
    //                 }else{
    //                     $result[] = $rlt;
    //                 }
    //             }
    //             $result = array('access_token' => $token_id, 'Bookings' => $result);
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



     private function searchBusBookings() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $status = $this->_request['status'];
        if (is_string($status)) {
            $status = explode(',', $status);
        }

        switch ($user_type) {
            case 'Taxivaxi': {
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
            case 'cadmin': {
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $ticket_no = $this->_request['ticket_no'];
        $pnr_no = $this->_request['pnr_no'];
        $city = $this->_request['city'];
        $pickup_date = $this->_request['pickup_date'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        $spoc_name = $this->_request['spoc_name'];

        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email, a.corporate_name,i.status AS `invoice_status` from bus_bookings `b` 
        left join users `u` on b.user_id = u.id
        LEFT JOIN `bus_invoice` AS `i` ON b.invoice_id = i.id 
        left join admins `a` on b.admin_id=a.id";

        if ($user_type == 'cadmin')
            $query .= " WHERE ( b.reference_no like '%$booking_id%'";
        else
            $query .= " WHERE b.reference_no like '%$booking_id%'";

        if ($ass_code) {
            if ($booking_id)
                $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            else
                $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
        }

        if ($pnr_no) {
            if ($booking_id)
                $query .= " OR b.pnr_number like '%$pnr_no%'";
            else
                $query .= " AND b.pnr_number like '%$pnr_no%'";
        }
        
        if ($ticket_no) {
            if ($booking_id)
                $query .= " OR b.ticket_number like '%$ticket_no%'";
            else
                $query .= " AND b.ticket_number like '%$ticket_no%'";
        }

        if ($city) {
            if ($booking_id)
                $query .= " OR b.pickup_city like '%$city%' OR b.drop_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%'";
            else
                $query .= " AND (b.pickup_city like '%$city%' OR b.drop_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%')";
        }

        if ($pickup_date) {
            if ($booking_id)
                $query .= " OR b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%'";
            else
                $query .= " AND (b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%')";
        }

        if ($spoc_id) {
            if ($booking_id)
                $query .= " OR b.user_id = '$spoc_id'";
            else
                $query .= " AND b.user_id = '$spoc_id'";
        }

        if ($spoc_name) {
            if ($booking_id)
                $query .= " OR u.user_name LIKE '%$spoc_name%'";
            else
                $query .= " AND u.user_name LIKE '%$spoc_name%'";
        }

        if ($user_type == 'cadmin')
            $query .= ") AND b.admin_id = '$auth_id'";


        $query .= " ORDER BY b.date_of_journey desc";

        

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
                    $passengers = array();
                    $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_bus_bookings `pb` on pb.people_id = p.id where pb.booking_id = '" . $rlt['id'] . "'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;


                     $rlt['current_tab'] = [];

                            /* ---------- ALWAYS CHECK INVOICE FIRST (BUT DO NOT USE else) ---------- */

                            if ($rlt['invoice_status'] == 1) {
                                $rlt['current_tab'][] = 'New Invoice Unbilled';
                            }

                            if ($rlt['invoice_status'] == 2) {
                                $rlt['current_tab'][] = 'Invoice Cleared By Spoc';
                            }

                            if ($rlt['invoice_status'] == 3 || $rlt['invoice_status'] == 7) {
                                $rlt['current_tab'][] = 'Invoice Correction / Comment for Client';
                            }

                            if ($rlt['invoice_status'] == 6) {
                                $rlt['current_tab'][] = 'Invoice Cleared For Billing';
                            }

                            if ($rlt['invoice_status'] == 9) {
                                $rlt['current_tab'][] = 'Invoice Tentative Bill Generated';
                            }

                            if ($rlt['invoice_status'] == 10) {
                                $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated';
                            }

                            if ($rlt['invoice_status'] == 4) {
                                $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid';
                            }

                            if ($rlt['invoice_status'] == 5) {
                                $rlt['current_tab'][] = 'Paid Invoice';
                            }

                            if ($rlt['invoice_status'] == 8) {
                                $rlt['current_tab'][] = 'Cancel Booking Invoice';
                            }


                            /* ---------- BOOKING STATUS SHOULD ALWAYS RUN ---------- */

                            if (
                                ($rlt['status_auth1'] == 1 OR $rlt['status_auth2'] == 1)
                                AND $rlt['status_spoc'] == 1
                                AND $rlt['status_employee'] == 1
                                AND ($rlt['status_auth_taxivaxi'] < 2 OR $rlt['status_auth_taxivaxi'] == 5)
                                AND $rlt['is_assign'] == 0
                                AND $rlt['date_of_journey'] > date('Y-m-d H:i:s', strtotime('-24 hour'))
                                AND $rlt['is_cancelled'] == 0
                            ) {
                                $rlt['current_tab'][] = 'Active Unassigned Bookings';
                            }

                            if (
                                ($rlt['status_auth1'] == 1 OR $rlt['status_auth2'] == 1)
                                AND $rlt['status_spoc'] == 1
                                AND $rlt['status_employee'] == 1
                                AND $rlt['status_auth_taxivaxi'] == 3
                                AND $rlt['date_of_journey'] > date('Y-m-d H:i:s', strtotime('-24 hour'))
                            ) {
                                $rlt['current_tab'][] = 'Active Assigned Bookings';
                            }

                            if (
                                $rlt['status_spoc'] == 1
                                AND $rlt['status_employee'] == 1
                                AND ($rlt['status_auth1'] == 1 OR $rlt['status_auth2'] == 1)
                                AND $rlt['status_auth_taxivaxi'] == 3
                                AND $rlt['is_invoice'] == 0
                            ) {
                                $rlt['current_tab'][] = 'Archived Assigned Bookings';
                            }

                            if (
                                $rlt['status_spoc'] == 1
                                AND $rlt['status_employee'] == 1
                                AND ($rlt['status_auth1'] == 1 OR $rlt['status_auth2'] == 1)
                                AND $rlt['status_auth_taxivaxi'] < 2
                                AND $rlt['is_invoice'] == 0
                                AND $rlt['date_of_journey'] < date('Y-m-d H:i:s', strtotime('-24 hour'))
                            ) {
                                $rlt['current_tab'][] = 'Archived Unassigned Bookings';
                            }

                            if (
                                $rlt['status_spoc'] == 2
                                OR $rlt['status_employee'] == 2
                                OR $rlt['status_auth1'] == 2
                                OR $rlt['status_auth2'] == 2
                                OR $rlt['status_auth_taxivaxi'] == 2
                            ) {
                                $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';
                            }

                            if (empty($rlt['current_tab'])) {
                                $rlt['current_tab'][] = 'Unknown';
                            }


                    if(!empty($status)){
                        if(in_array($rlt['invoice_status'], $status)) {
                        $result[] = $rlt;
                    } 
                    }else{
                        $result[] = $rlt;
                    }

                    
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


//         private function searchBusBookings() {

//     $token_id = $this->_request['access_token'];
//     $user_type = $this->_request['user'];
//     $status = $this->_request['status'];

//     if (is_string($status)) {
//         $status = explode(',', $status);
//     }

//     switch ($user_type) {
//         case 'Taxivaxi':
//             $auth_id = $this->checkTaxivaxiAdmin($token_id);
//             break;
//         case 'cadmin':
//             $admin = $this->checkAdmin($token_id);
//             $auth_id = $admin['admin_id'];
//             break;
//     }

//     $booking_id  = $this->_request['booking_id'];
//     $ticket_no   = $this->_request['ticket_no'];
//     $pnr_no      = $this->_request['pnr_no'];
//     $city        = $this->_request['city'];
//     $pickup_date = $this->_request['pickup_date'];
//     $spoc_id     = $this->_request['spoc_id'];
//     $ass_code    = $this->_request['ass_code'];
//     $spoc_name   = $this->_request['spoc_name'];

//     $query = "SELECT 
//                 b.*,
//                 u.user_cid,
//                 u.user_name,
//                 u.user_contact,
//                 u.email,
//                 a.corporate_name,
//                 i.status AS invoice_status
//             FROM bus_bookings b
//             LEFT JOIN users u ON b.user_id = u.id
//             LEFT JOIN bus_invoice i ON b.invoice_id = i.id
//             LEFT JOIN admins a ON b.admin_id = a.id";

//     if ($user_type == 'cadmin')
//         $query .= " WHERE ( b.reference_no LIKE '%$booking_id%'";
//     else
//         $query .= " WHERE b.reference_no LIKE '%$booking_id%'";

//     if ($ass_code) {
//         if ($booking_id)
//             $query .= " OR (b.assessment_code LIKE '%$ass_code%' OR b.tr_no LIKE '%$ass_code%')";
//         else
//             $query .= " AND (b.assessment_code LIKE '%$ass_code%' OR b.tr_no LIKE '%$ass_code%')";
//     }

//     if ($pnr_no) {
//         if ($booking_id)
//             $query .= " OR b.pnr_number LIKE '%$pnr_no%'";
//         else
//             $query .= " AND b.pnr_number LIKE '%$pnr_no%'";
//     }

//     if ($ticket_no) {
//         if ($booking_id)
//             $query .= " OR b.ticket_number LIKE '%$ticket_no%'";
//         else
//             $query .= " AND b.ticket_number LIKE '%$ticket_no%'";
//     }

//     if ($city) {
//         if ($booking_id)
//             $query .= " OR (b.pickup_city LIKE '%$city%' OR b.drop_city LIKE '%$city%' 
//                          OR b.boarding_point LIKE '%$city%' OR b.boarding_point_taxivaxi LIKE '%$city%')";
//         else
//             $query .= " AND (b.pickup_city LIKE '%$city%' OR b.drop_city LIKE '%$city%' 
//                          OR b.boarding_point LIKE '%$city%' OR b.boarding_point_taxivaxi LIKE '%$city%')";
//     }

//     if ($pickup_date) {
//         if ($booking_id)
//             $query .= " OR (b.date_of_journey LIKE '%$pickup_date%' 
//                          OR b.pickup_datetime_taxivaxi LIKE '%$pickup_date%' 
//                          OR b.time_range LIKE '%$pickup_date%')";
//         else
//             $query .= " AND (b.date_of_journey LIKE '%$pickup_date%' 
//                          OR b.pickup_datetime_taxivaxi LIKE '%$pickup_date%' 
//                          OR b.time_range LIKE '%$pickup_date%')";
//     }

//     if ($spoc_id) {
//         if ($booking_id)
//             $query .= " OR b.user_id = '$spoc_id'";
//         else
//             $query .= " AND b.user_id = '$spoc_id'";
//     }

//     if ($spoc_name) {
//         if ($booking_id)
//             $query .= " OR u.user_name LIKE '%$spoc_name%'";
//         else
//             $query .= " AND u.user_name LIKE '%$spoc_name%'";
//     }

//     if ($user_type == 'cadmin')
//         $query .= ") AND b.admin_id = '$auth_id'";

//     $query .= " ORDER BY b.date_of_journey DESC";

//     try {

//         $sql = mysqli_query($this->db, $query);

//         if (mysqli_num_rows($sql) > 0) {

//             $result = array();

//             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

//                 /* fetch passengers */
//                 $passengers = array();
//                 $query_p = "SELECT p.people_name, p.people_contact, p.people_email, p.people_cid
//                             FROM people p
//                             INNER JOIN people_bus_bookings pb ON pb.people_id = p.id
//                             WHERE pb.booking_id = '".$rlt['id']."'";
//                 $sql_p = mysqli_query($this->db, $query_p);

//                 while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
//                     $passengers[] = $rlt_p;
//                 }

//                 $rlt['Passengers'] = $passengers;

//                 /* ================= ADDING MULTIPLE current_tab ================= */
//                                         $rlt['current_tab'] = [];

//                             /* ---------- ALWAYS CHECK INVOICE FIRST (BUT DO NOT USE else) ---------- */

//                             if ($rlt['invoice_status'] == 1) {
//                                 $rlt['current_tab'][] = 'New Invoice Unbilled';
//                             }

//                             if ($rlt['invoice_status'] == 2) {
//                                 $rlt['current_tab'][] = 'Invoice Cleared By Spoc';
//                             }

//                             if ($rlt['invoice_status'] == 3 || $rlt['invoice_status'] == 7) {
//                                 $rlt['current_tab'][] = 'Invoice Correction / Comment for Client';
//                             }

//                             if ($rlt['invoice_status'] == 6) {
//                                 $rlt['current_tab'][] = 'Invoice Cleared For Billing';
//                             }

//                             if ($rlt['invoice_status'] == 9) {
//                                 $rlt['current_tab'][] = 'Invoice Tentative Bill Generated';
//                             }

//                             if ($rlt['invoice_status'] == 10) {
//                                 $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated';
//                             }

//                             if ($rlt['invoice_status'] == 4) {
//                                 $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid';
//                             }

//                             if ($rlt['invoice_status'] == 5) {
//                                 $rlt['current_tab'][] = 'Paid Invoice';
//                             }

//                             if ($rlt['invoice_status'] == 8) {
//                                 $rlt['current_tab'][] = 'Cancel Booking Invoice';
//                             }


//                             /* ---------- BOOKING STATUS SHOULD ALWAYS RUN ---------- */

//                             if (
//                                 ($rlt['status_auth1'] == 1 OR $rlt['status_auth2'] == 1)
//                                 AND $rlt['status_spoc'] == 1
//                                 AND $rlt['status_employee'] == 1
//                                 AND ($rlt['status_auth_taxivaxi'] < 2 OR $rlt['status_auth_taxivaxi'] == 5)
//                                 AND $rlt['is_assign'] == 0
//                                 AND $rlt['date_of_journey'] > date('Y-m-d H:i:s', strtotime('-24 hour'))
//                                 AND $rlt['is_cancelled'] == 0
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Unassigned Bookings';
//                             }

//                             if (
//                                 ($rlt['status_auth1'] == 1 OR $rlt['status_auth2'] == 1)
//                                 AND $rlt['status_spoc'] == 1
//                                 AND $rlt['status_employee'] == 1
//                                 AND $rlt['status_auth_taxivaxi'] == 3
//                                 AND $rlt['date_of_journey'] > date('Y-m-d H:i:s', strtotime('-24 hour'))
//                             ) {
//                                 $rlt['current_tab'][] = 'Active Assigned Bookings';
//                             }

//                             if (
//                                 $rlt['status_spoc'] == 1
//                                 AND $rlt['status_employee'] == 1
//                                 AND ($rlt['status_auth1'] == 1 OR $rlt['status_auth2'] == 1)
//                                 AND $rlt['status_auth_taxivaxi'] == 3
//                                 AND $rlt['is_invoice'] == 0
//                             ) {
//                                 $rlt['current_tab'][] = 'Archived Assigned Bookings';
//                             }

//                             if (
//                                 $rlt['status_spoc'] == 1
//                                 AND $rlt['status_employee'] == 1
//                                 AND ($rlt['status_auth1'] == 1 OR $rlt['status_auth2'] == 1)
//                                 AND $rlt['status_auth_taxivaxi'] < 2
//                                 AND $rlt['is_invoice'] == 0
//                                 AND $rlt['date_of_journey'] < date('Y-m-d H:i:s', strtotime('-24 hour'))
//                             ) {
//                                 $rlt['current_tab'][] = 'Archived Unassigned Bookings';
//                             }

//                             if (
//                                 $rlt['status_spoc'] == 2
//                                 OR $rlt['status_employee'] == 2
//                                 OR $rlt['status_auth1'] == 2
//                                 OR $rlt['status_auth2'] == 2
//                                 OR $rlt['status_auth_taxivaxi'] == 2
//                             ) {
//                                 $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';
//                             }

//                             if (empty($rlt['current_tab'])) {
//                                 $rlt['current_tab'][] = 'Unknown';
//                             }


//                 if (!empty($status)) {
//                     if (in_array($rlt['invoice_status'], $status)) {
//                         $result[] = $rlt;
//                     }
//                 } else {
//                     $result[] = $rlt;
//                 }
//             }

//             $result = array(
//                 'access_token' => $token_id,
//                 'Bookings' => $result
//             );

//             $success = array(
//                 'success' => "1",
//                 "error"   => "",
//                 "response" => $result
//             );

//             $this->response($this->json($success), 200);

//         } else {
//             $response = array(
//                 'success' => "0",
//                 'error'   => 'No Result Found'
//             );
//             $this->response($this->json($response), 200);
//         }

//     } catch (Exception $e) {
//         $response = array(
//             'success' => "0",
//             'error'   => $e->getMessage()
//         );
//         $this->response($this->json($response), 200);
//     }
// }



   private function searchFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $status = $this->_request['status'];
        if (is_string($status)) {
            $status = explode(',', $status);
        }

        switch ($user_type) {
            case 'Taxivaxi':{
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
            case 'cadmin':{
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $pnr_no = $this->_request['pnr_no'];
        $city = $this->_request['city'];
        $pickup_date = $this->_request['pickup_date'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        $passenger_name = $this->_request['passenger_name'];
        $spoc_name = $this->_request['spoc_name'];

        $query = "SELECT DISTINCT b.id, b.passenger_details,b.reference_no, b.from_city, b.to_city, b.booking_datetime, b.auth_accept_time, b.departure_date, "
            . "b.departure_datetime_taxivaxi, b.pnr_number, b.flight_name, b.flight_number, b.ticket_number, b.status, "
            . "b.status_auth_taxivaxi, b.status_approver, b.status_spoc, b.admin_id, b.is_assign, i.status AS `invoice_status`, "
            . "u.user_cid,u.user_name,u.user_contact,u.email, a.corporate_name,i.is_cancelled "
            . "FROM flight_bookings `b` "
            . "LEFT join users `u` on b.user_id = u.id "
            . "LEFT join flight_invoice `i` on i.id = b.invoice_id "
            . "LEFT join admins `a` on b.admin_id=a.id";

        if ($user_type == 'cadmin') {
            $query .= " WHERE ( b.reference_no like '%$booking_id%'";
        } else {
            $query .= " WHERE b.reference_no like '%$booking_id%'";
        }

        if ($ass_code) {
            if ($booking_id) {
                $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            } else {
                $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            }

        }

        if ($pnr_no) {
            if ($booking_id) {
                $query .= " OR (b.pnr_number like '%$pnr_no%' OR b.ticket_number like '%$pnr_no')";
            } else {
                $query .= " AND (b.pnr_number like '%$pnr_no%' OR b.ticket_number like '%$pnr_no')";
            }

        }

        if ($city) {
            if ($booking_id) {
                $query .= " OR b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.departure_point_taxivaxi like '%$city%'";
            } else {
                $query .= " AND (b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.departure_point_taxivaxi like '%$city%')";
            }

        }

        if ($pickup_date) {
            if ($booking_id) {
                $query .= " OR b.departure_date like '%$pickup_date%' OR b.departure_datetime_taxivaxi like '%$pickup_date%'";
            } else {
                $query .= " AND (b.departure_date like '%$pickup_date%' OR b.departure_datetime_taxivaxi like '%$pickup_date%')";
            }

        }

        if ($spoc_id) {
            if ($booking_id) {
                $query .= " OR b.user_id = '$spoc_id'";
            } else {
                $query .= " AND b.user_id = '$spoc_id'";
            }
        }

        if ($spoc_name) {
            if ($booking_id)
                $query .= " OR u.user_name LIKE '%$spoc_name%'";
            else
                $query .= " AND u.user_name LIKE '%$spoc_name%'";
        }

        if ($passenger_name) {
            if ($booking_id) {
                $query .= " OR b.passenger_details LIKE '%$passenger_name%'";
            } else {
                $query .= " AND b.passenger_details LIKE '%$passenger_name%'";
            }

        }

        if ($user_type == 'cadmin') {
            $query .= ") AND b.admin_id = '$auth_id'";
        } else {
            $query .= "";
        }

        $query .= " ORDER BY b.departure_date desc";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    if ($rlt['status_spoc'] == '1') {
                        if ($rlt['status_approver'] == '0') {
                            $rlt['status'] = "Pending for Approval";
                            $rlt['status_color'] = 'orange';
                        } elseif ($rlt['status_approver'] == '2') {
                            $rlt['status'] = "Cancelled By Approver";
                            $rlt['status_color'] = 'red';
                        } else {
                            if ($rlt['status_auth_taxivaxi'] == '0') {
                                $rlt['status'] = "Approved";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '1') {
                                $rlt['status'] = "Confirmed By TaxiVaxi";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                                $rlt['status'] = "Cancelled By TaxiVaxi";
                                $rlt['status_color'] = 'red';
                            } elseif ($rlt['status_auth_taxivaxi'] == '3') {
                                $rlt['status'] = "Assigned";
                                $rlt['status_color'] = 'green';
                            } elseif ($rlt['status_auth_taxivaxi'] == '4') {
                                $rlt['status'] = "Requested Price Approval";
                                $rlt['status_color'] = 'orange';
                            }
                        }
                    } else {
                        $rlt['status'] = "Cancelled By Spoc";
                        $rlt['status_color'] = 'red';
                    }
                    
                    if($rlt['is_cancelled']) {
                        $rlt['status'] = "Invoice Cancelled";
                        $rlt['status_color'] = 'red';
                    }

                    $rlt['People'] = $rlt['passenger_details'];

                     $rlt['current_tab'] = [];

                                // Updated Flight Fare
                                    if (
                        
                            $rlt['departure_datetime_taxivaxi'] > date('Y-m-d H:i:s') &&
                            $rlt['status_spoc'] == 1 &&
                            $rlt['status_employee'] == 1 &&
                            $rlt['status_approver'] == 1 &&
                            $rlt['status_auth_taxivaxi'] == 3 &&
                            $rlt['is_cancelled'] == 0 &&
                            $rlt['updated_fare'] > 0 &&
                            ($rlt['paid_by_taxivaxi'] - $rlt['updated_fare']) > 0
                        ) {
                            $rlt['current_tab'][] = 'Updated Flight Fare';
                        }

                // Next 2-3 days booking | Boarding Pass Pending
         
                 
                        $departure_date = date('Y-m-d', strtotime($rlt['fbf.departure_datetime']));

                        if (

                            $departure_date >= date('Y-m-d') &&
                            $departure_date <= date('Y-m-d', strtotime('+2 days')) &&
                            
                            
                            $rlt['b.status_auth_taxivaxi'] == 3 &&
                            $rlt['b.is_cancelled'] == 0 &&
                            
                        
                            (empty($rlt['fpd.boarding_pass']) || $rlt['fpd.boarding_pass'] == '')
                        ) {
                            $rlt['current_tab'][] = 'Next 2-3 days booking | Boarding Pass Pending';
                        }



                // Upcoming booking | Boarding Pass Uploaded
                if (
                    $rlt['departure_datetime'] >= date('Y-m-d H:i:s') &&
                    $rlt['status_auth_taxivaxi'] == 3 &&
                    $rlt['is_cancelled'] == 0 &&
                    !empty($rlt['boarding_pass'])
                ) {
                    $rlt['current_tab'][] = 'Upcoming booking | Boarding Pass Uploaded';
                }

                /* ------------------- INVOICE TAB ------------------- */
                if ($rlt['invoice_status']) {
                    switch ($rlt['invoice_status']) {
                        case 1: $rlt['current_tab'][] = 'New Invoice Unbilled'; break;
                        case 2: $rlt['current_tab'][] = 'Invoice Cleared By Spoc'; break;
                        case 6: $rlt['current_tab'][] = 'Invoice Cleared For Billing'; break;
                        case 3:
                        case 7: $rlt['current_tab'][] = 'Invoice Correction / Comment for Client'; break;
                        case 9: $rlt['current_tab'][] = 'Invoice Tentative Bill Generated'; break;
                        case 10: $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated'; break;
                        case 4: $rlt['current_tab'][] = 'Billed Invoice Unpaid'; break;
                        case 5: $rlt['current_tab'][] = 'Paid Invoice'; break;
                         case 8: $rlt['current_tab'][] = 'Cancel Booking Invoice'; break;
                        
                    }
                }


                            /* ------------------- EXISTING BOOKING TAB LOGIC ------------------- */
                                    if (
                        $rlt['departure_date'] > date('Y-m-d H:i:s', strtotime('-1 day'))
                        && !in_array((int)$rlt['status_auth_taxivaxi'], [2, 3])
                        && (
                            $rlt['has_auth_level_after_options'] == 1
                            || (
                                $rlt['status_spoc'] != 2
                                && $rlt['status_employee'] != 2
                                && $rlt['status_approver'] == 1
                            )
                        )
                    ) {
                        $rlt['current_tab'][] = 'Active Unassigned Bookings';
                    }


                                if (
                                strtotime($rlt['departure_datetime_taxivaxi']) > (time() - 86400)
                                && (int)$rlt['status_spoc'] === 1
                                && (int)$rlt['status_employee'] === 1
                                && (int)$rlt['status_approver'] === 1
                                && (int)$rlt['status_auth_taxivaxi'] === 3
                                && (int)$rlt['is_cancelled'] === 0
                            ) {
                                $rlt['current_tab'][] = 'Active Assigned Bookings';
                            }


                                if (
                            $rlt['departure_datetime_taxivaxi'] < date('Y-m-d H:i:s', strtotime('-1 day')) 
                            && $rlt['status_spoc'] == 1
                            && $rlt['status_employee'] == 1
                            && $rlt['status_approver'] == 1
                            && $rlt['status_auth_taxivaxi'] == 3
                            && $rlt['is_cancelled'] == 0
                        ) {
                            $rlt['current_tab'][] = 'Archived Assigned Bookings';
                        }



                              if (
                                strtotime($rlt['departure_date']) < (time() - 86400)
                                && (int)$rlt['status_spoc'] === 1
                                && (int)$rlt['status_employee'] === 1
                                && (int)$rlt['status_approver'] === 1
                                && in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 4], true)
                                && (int)$rlt['is_invoice'] === 0
                            ) {
                                $rlt['current_tab'][] = 'Archived Unassigned Bookings';
                            }





                if (
                    $rlt['status_spoc'] == 2 ||
                    $rlt['status_approver'] == 2 ||
                    $rlt['status_auth_taxivaxi'] == 2 ||
                    $rlt['is_cancelled'] == 1
                ) $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';


                if (
                    $rlt['departure_datetime_taxivaxi'] > date('Y-m-d H:i:s', strtotime('-60 days')) // b.departure_datetime_taxivaxi > DATE_SUB(NOW(), INTERVAL 60 DAY)
                    && $rlt['status_spoc'] == 1
                    && $rlt['status_employee'] == 1
                    && $rlt['status_approver'] == 1
                    && $rlt['status_auth_taxivaxi'] == 3
                    && $rlt['is_cancelled'] == 0
                    && str_contains($rlt['reason_of_booking'], 'Splitted') // b.reason_of_booking LIKE '%Splitted%'
                ) {
                    $rlt['current_tab'][] = 'Active Splitted Bookings';
                }


         
            if (empty($rlt['current_tab'])) $rlt['current_tab'][] = 'Unknown';




                    if(!empty($status)){
                        if(in_array($rlt['invoice_status'], $status)) {
                        $result[] = $rlt;
                        } 
                    }else{
                        $result[] = $rlt;
                    }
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


/* ---------------------- UPDATED FUNCTION WITH UPDATED FARE CONDITION ---------------------- */


 

// private function searchFlightBookings()
// {
//     $token_id = $this->_request['access_token'];
//     $user_type = $this->_request['user'];
//     $status = $this->_request['status'];
//     if (is_string($status)) {
//         $status = explode(',', $status);
//     }

//     switch ($user_type) {
//         case 'Taxivaxi':
//             $auth_id = $this->checkTaxivaxiAdmin($token_id);
//             break;
//         case 'cadmin':
//             $admin = $this->checkAdmin($token_id);
//             $auth_id = $admin['admin_id'];
//             break;
//     }

//     $booking_id = $this->_request['booking_id'];
//     $pnr_no = $this->_request['pnr_no'];
//     $city = $this->_request['city'];
//     $pickup_date = $this->_request['pickup_date'];
//     $spoc_id = $this->_request['spoc_id'];
//     $ass_code = $this->_request['ass_code'];
//     $passenger_name = $this->_request['passenger_name'];
//     $spoc_name = $this->_request['spoc_name'];

//     $query = "SELECT DISTINCT 
//                 b.id, b.passenger_details,b.reference_no,b.from_city,b.to_city,b.booking_datetime,
//                 b.auth_accept_time,b.departure_date,b.departure_datetime_taxivaxi,
//                 b.pnr_number,b.flight_name,b.flight_number,b.ticket_number,
//                 b.status,b.status_auth_taxivaxi,b.status_approver,b.status_spoc,
//                 b.admin_id,b.is_assign,
//                 i.status AS `invoice_status`, i.is_cancelled, i.paid_by_taxivaxi,
//                 u.user_cid,u.user_name,u.user_contact,u.email,
//                 a.corporate_name,
//                 a.has_auth_level_after_options,
//                 b.updated_fare,
//                 fpd.boarding_pass
//             FROM flight_bookings b
//             LEFT JOIN users u ON b.user_id = u.id
//             LEFT JOIN flight_invoice i ON i.id = b.invoice_id
//             LEFT JOIN admins a ON b.admin_id = a.id
//             LEFT JOIN (
//                 SELECT fpd1.flight_booking_flight_id, fpd1.boarding_pass
//                 FROM flight_passenger_details fpd1
//                 GROUP BY fpd1.flight_booking_flight_id
//             ) fpd ON fpd.flight_booking_flight_id = b.id";

//     if ($user_type == 'cadmin') {
//         $query .= " WHERE ( b.reference_no like '%$booking_id%' ";
//     } else {
//         $query .= " WHERE b.reference_no like '%$booking_id%' ";
//     }

//     if ($ass_code) {
//         if ($booking_id) {
//             $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%' ";
//         } else {
//             $query .= " AND (b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%') ";
//         }
//     }

//     if ($pnr_no) {
//         if ($booking_id) {
//             $query .= " OR (b.pnr_number like '%$pnr_no%' OR b.ticket_number like '%$pnr_no%') ";
//         } else {
//             $query .= " AND (b.pnr_number like '%$pnr_no%' OR b.ticket_number like '%$pnr_no%') ";
//         }
//     }

//     if ($city) {
//         if ($booking_id) {
//             $query .= " OR b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.departure_point_taxivaxi like '%$city%' ";
//         } else {
//             $query .= " AND (b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.departure_point_taxivaxi like '%$city%') ";
//         }
//     }

//     if ($pickup_date) {
//         if ($booking_id) {
//             $query .= " OR b.departure_date like '%$pickup_date%' OR b.departure_datetime_taxivaxi like '%$pickup_date%' ";
//         } else {
//             $query .= " AND (b.departure_date like '%$pickup_date%' OR b.departure_datetime_taxivaxi like '%$pickup_date%') ";
//         }
//     }

//     if ($spoc_id) {
//         if ($booking_id) {
//             $query .= " OR b.user_id = '$spoc_id' ";
//         } else {
//             $query .= " AND b.user_id = '$spoc_id' ";
//         }
//     }

//     if ($spoc_name) {
//         if ($booking_id) {
//             $query .= " OR u.user_name LIKE '%$spoc_name%' ";
//         } else {
//             $query .= " AND u.user_name LIKE '%$spoc_name%' ";
//         }
//     }

//     if ($passenger_name) {
//         if ($booking_id) {
//             $query .= " OR b.passenger_details LIKE '%$passenger_name%' ";
//         } else {
//             $query .= " AND b.passenger_details LIKE '%$passenger_name%' ";
//         }
//     }

//     if ($user_type == 'cadmin') {
//         $query .= ") AND b.admin_id = '$auth_id' ";
//     }

//     $query .= " ORDER BY b.departure_date desc";

//     try {
//         $sql = mysqli_query($this->db, $query);

//         if (mysqli_num_rows($sql) > 0) {
//             $result = array();

//             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
//                 /* ---------------- EXISTING STATUS LOGIC ---------------- */
//                 if ($rlt['status_spoc'] == '1') {
//                     if ($rlt['status_approver'] == '0') {
//                         $rlt['status'] = "Pending for Approval";
//                         $rlt['status_color'] = 'orange';
//                     } elseif ($rlt['status_approver'] == '2') {
//                         $rlt['status'] = "Cancelled By Approver";
//                         $rlt['status_color'] = 'red';
//                     } else {
//                         if ($rlt['status_auth_taxivaxi'] == '0') {
//                             $rlt['status'] = "Approved";
//                             $rlt['status_color'] = 'blue';
//                         } elseif ($rlt['status_auth_taxivaxi'] == '1') {
//                             $rlt['status'] = "Confirmed By TaxiVaxi";
//                             $rlt['status_color'] = 'blue';
//                         } elseif ($rlt['status_auth_taxivaxi'] == '2') {
//                             $rlt['status'] = "Cancelled By TaxiVaxi";
//                             $rlt['status_color'] = 'red';
//                         } elseif ($rlt['status_auth_taxivaxi'] == '3') {
//                             $rlt['status'] = "Assigned";
//                             $rlt['status_color'] = 'green';
//                         } elseif ($rlt['status_auth_taxivaxi'] == '4') {
//                             $rlt['status'] = "Requested Price Approval";
//                             $rlt['status_color'] = 'orange';
//                         }
//                     }
//                 } else {
//                     $rlt['status'] = "Cancelled By Spoc";
//                     $rlt['status_color'] = 'red';
//                 }

//                 if ($rlt['is_cancelled']) {
//                     $rlt['status'] = "Invoice Cancelled";
//                     $rlt['status_color'] = 'red';
//                 }

//                 $rlt['People'] = $rlt['passenger_details'];

//                 /* ------------------- CURRENT TAB LOGIC ------------------- */
//                $rlt['current_tab'] = [];

//                                 // Updated Flight Fare
//                                 if (
//                     $rlt['departure_datetime_taxivaxi'] > date('Y-m-d H:i:s') &&
//                     $rlt['status_spoc'] == 1 &&
//                     $rlt['status_employee'] == 1 &&
//                     $rlt['status_approver'] == 1 &&
//                     $rlt['status_auth_taxivaxi'] == 3 &&
//                     $rlt['is_cancelled'] == 0 &&
//                     $rlt['updated_fare'] > 0 &&
//                     ($rlt['paid_by_taxivaxi'] - $rlt['updated_fare']) > 0
//                 ) {
//                     $rlt['current_tab'][] = 'Updated Flight Fare';
//                 }

//                 // Next 2-3 days booking | Boarding Pass Pending
//                 if (
//                     $rlt['departure_datetime_taxivaxi'] >= date('Y-m-d H:i:s') &&
//                     $rlt['departure_datetime_taxivaxi'] <= date('Y-m-d H:i:s', strtotime('+3 days')) &&
//                     $rlt['status_auth_taxivaxi'] == 3 &&
//                     $rlt['is_cancelled'] == 0 &&
//                     (empty($rlt['boarding_pass']) || $rlt['boarding_pass'] == '')
//                 ) {
//                     $rlt['current_tab'][] = 'Next 2-3 days booking | Boarding Pass Pending';
//                 }

//                 // Upcoming booking | Boarding Pass Uploaded
//                 if (
//                     $rlt['departure_datetime_taxivaxi'] >= date('Y-m-d H:i:s') &&
//                     $rlt['status_auth_taxivaxi'] == 3 &&
//                     $rlt['is_cancelled'] == 0 &&
//                     !empty($rlt['boarding_pass'])
//                 ) {
//                     $rlt['current_tab'][] = 'Upcoming booking | Boarding Pass Uploaded';
//                 }

//                 /* ------------------- INVOICE TAB ------------------- */
//                 if ($rlt['invoice_status']) {
//                     switch ($rlt['invoice_status']) {
//                         case 1: $rlt['current_tab'][] = 'New Invoice Unbilled'; break;
//                         case 2: $rlt['current_tab'][] = 'Invoice Cleared By Spoc'; break;
//                         case 6: $rlt['current_tab'][] = 'Invoice Cleared For Billing'; break;
//                         case 3:
//                         case 7: $rlt['current_tab'][] = 'Invoice Correction / Comment for Client'; break;
//                         case 9: $rlt['current_tab'][] = 'Invoice Tentative Bill Generated'; break;
//                         case 10: $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated'; break;
//                         case 4: $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid'; break;
//                         case 5: $rlt['current_tab'][] = 'Paid Invoice'; break;
//                         case 8: 
//                         default:
//                             if ($rlt['is_cancelled'] == 1) $rlt['current_tab'][] = 'Cancel Booking Invoice';
//                             break;
//                     }
//                 }


//                             /* ------------------- EXISTING BOOKING TAB LOGIC ------------------- */
//                 if (
//                     $rlt['departure_datetime_taxivaxi'] > date('Y-m-d H:i:s') 
//                     && !in_array((int)$rlt['status_auth_taxivaxi'], [2, 3]) 
//                     && (
//                         $rlt['has_auth_level_after_options'] == 1 
//                         || (
//                             $rlt['status_spoc'] != 2 
//                             && $rlt['status_employee'] != 2 
//                             && $rlt['status_approver'] == 1
//                         )
//                     )
//                 ) {
//                     $rlt['current_tab'][] = 'Active Unassigned Bookings';
                
//                 }



//                 if (
//                     $rlt['departure_datetime_taxivaxi'] > date('Y-m-d H:i:s') 
//                     && $rlt['status_spoc'] == 1
//                     && $rlt['status_employee'] == 1
//                     && $rlt['status_approver'] == 1
//                     && $rlt['status_auth_taxivaxi'] == 3
//                     && $rlt['is_cancelled'] == 0
//                 ) {
//                     $rlt['current_tab'][] = 'Active Assigned Bookings';
//                 }

//                 if (
//                     $rlt['departure_datetime_taxivaxi'] < date('Y-m-d H:i:s') // b.departure_datetime_taxivaxi < DATE_SUB(NOW(), INTERVAL 1 DAY)
//                     && $rlt['status_spoc'] == 1
//                     && $rlt['status_employee'] == 1
//                     && $rlt['status_approver'] == 1
//                     && $rlt['status_auth_taxivaxi'] == 3
//                     && $rlt['is_cancelled'] == 0
//                 ) {
//                     $rlt['current_tab'][] = 'Archived Assigned Bookings';
//                 }


//                 if (
//                     $rlt['departure_date'] < date('Y-m-d', strtotime('-1 day')) // b.departure_date < DATE_SUB(NOW(), INTERVAL 1 DAY)
//                     && $rlt['status_spoc'] == 1
//                     && $rlt['status_employee'] == 1
//                     && $rlt['status_approver'] == 1
//                     && in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 4]) // b.status_auth_taxivaxi IN (0,1,4)
//                     && $rlt['is_invoice'] == 0
//                 ) {
//                     $rlt['current_tab'][] = 'Archived Unassigned Bookings';
//                 }


//                 if (
//                     $rlt['status_spoc'] == 2 ||
//                     $rlt['status_approver'] == 2 ||
//                     $rlt['status_auth_taxivaxi'] == 2 ||
//                     $rlt['is_cancelled'] == 1
//                 ) $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';


//                 if (
//                     $rlt['departure_datetime_taxivaxi'] > date('Y-m-d H:i:s', strtotime('-60 days')) // b.departure_datetime_taxivaxi > DATE_SUB(NOW(), INTERVAL 60 DAY)
//                     && $rlt['status_spoc'] == 1
//                     && $rlt['status_employee'] == 1
//                     && $rlt['status_approver'] == 1
//                     && $rlt['status_auth_taxivaxi'] == 3
//                     && $rlt['is_cancelled'] == 0
//                     && str_contains($rlt['reason_of_booking'], 'Splitted') // b.reason_of_booking LIKE '%Splitted%'
//                 ) {
//                     $rlt['current_tab'][] = 'Active Splitted Bookings';
//                 }


// // Fallback only if array is empty
//             if (empty($rlt['current_tab'])) $rlt['current_tab'][] = 'Unknown';


//                 if (!empty($status)) {
//                     if (in_array($rlt['invoice_status'], $status)) {
//                         $result[] = $rlt;
//                     }
//                 } else {
//                     $result[] = $rlt;
//                 }
//             }

//             $result = array('access_token' => $token_id, 'Bookings' => $result);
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



 private function searchHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $status = $this->_request['status'];

        if (is_string($status)) {
            $status = explode(',', $status);
        }

        switch ($user_type) {
            case 'Taxivaxi':{
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
            case 'cadmin':{
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $hotel_name = $this->_request['hotel_name'];
        $city = $this->_request['city'];
        $checkin_date = $this->_request['checkin_date'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        $voucher_no = $this->_request['voucher_no'];
        $spoc_name = $this->_request['spoc_name'];

        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,a.has_auth_level_after_options,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,i.status AS `invoice_status`
						from hotel_bookings `b`
						LEFT JOIN `hotel_invoice` AS `i` ON b.invoice_id = i.id 
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id";

        if ($user_type == 'cadmin') {
            $query .= " WHERE ( b.reference_no like '%$booking_id%'";
        } else {
            $query .= " WHERE b.reference_no like '%$booking_id%'";
        }

        if ($ass_code) {
            if ($booking_id) {
                $query .= " OR b.ass_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            } else {
                $query .= " AND b.ass_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            }

        }

        if ($hotel_name) {
            if ($booking_id) {
                $query .= " OR b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
            } else {
                $query .= " AND b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
            }

        }

        if ($voucher_no) {
            if ($booking_id) {
                $query .= " OR b.voucher_number like '%$voucher_no%' OR b.agent_id like '%$voucher_no%'";
            } else {
                $query .= " AND b.voucher_number like '%$voucher_no%' OR b.agent_id like '%$voucher_no%'";
            }

        }

        if ($city) {
            if ($booking_id) {
                $query .= " OR b.city like '%$city%'";
            } else {
                $query .= " AND (b.city like '%$city%')";
            }

        }

        if ($checkin_date) {
            if ($booking_id) {
                $query .= " OR b.arrival_datetime like '%$checkin_date%'";
            } else {
                $query .= " AND b.arrival_datetime like '%$checkin_date%'";
            }

        }

        if ($spoc_id) {
            if ($booking_id) {
                $query .= " OR b.user_id = '$spoc_id'";
            } else {
                $query .= " AND b.user_id = '$spoc_id'";
            }
        }

        if ($spoc_name) {
            if ($booking_id)
                $query .= " OR u.user_name LIKE '%$spoc_name%'";
            else
                $query .= " AND u.user_name LIKE '%$spoc_name%'";
        }

        if ($user_type == 'cadmin') {
            $query .= ") AND b.admin_id = '$auth_id'";
        }

        $query .= " ORDER BY b.arrival_datetime desc LIMIT 1000";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];


                       $rlt['current_tab'] = [];

                                /* ===== INVOICE STATUS FIRST (HIGH PRIORITY) ===== */
                                if ($rlt['invoice_status'] == 1) {
                                    $rlt['current_tab'][] = 'New Invoice Unbilled';
                                }
                                elseif ($rlt['invoice_status'] == 2) {
                                    $rlt['current_tab'][] = 'Invoice Cleared By Spoc';
                                }
                                elseif ($rlt['invoice_status'] == 3 || $rlt['invoice_status'] == 7) {
                                    $rlt['current_tab'][] = 'Invoice Correction / Comment for Client';
                                }
                                elseif ($rlt['invoice_status'] == 6) {
                                    $rlt['current_tab'][] = 'Invoice Cleared For Billing';
                                }
                                elseif ($rlt['invoice_status'] == 9) {
                                    $rlt['current_tab'][] = 'Invoice Tentative Bill Generated';
                                }
                                elseif ($rlt['invoice_status'] == 10) {
                                    $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated';
                                }
                                elseif ($rlt['invoice_status'] == 4) {
                                    $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid';
                                }
                                elseif ($rlt['invoice_status'] == 5) {
                                    $rlt['current_tab'][] = 'Paid Invoice';
                                }
                                elseif ($rlt['invoice_status'] == 8) {
                                    $rlt['current_tab'][] = 'Cancel Booking Invoice';
                                }

                                /* ===== BOOKING TABS (APPEND WITHOUT ELSE) ===== */

                                // Active Unassigned Bookings
                             if (
                                in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 4], true)
                                && (
                                    (int)$rlt['has_auth_level_after_options'] === 1
                                    || (
                                        (int)$rlt['status_spoc'] === 1
                                        && (int)$rlt['status_employee'] === 1
                                        && (
                                            in_array((int)$rlt['status_auth1'], [1, 4], true)
                                            || in_array((int)$rlt['status_auth2'], [1, 4], true)
                                        )
                                    )
                                )
                            ) {
                                $rlt['current_tab'][] = 'Active Unassigned Bookings';
                            }



                              
                              if (
    $rlt['status_spoc'] == 1 &&
    $rlt['status_employee'] == 1 &&
    ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1) &&
    $rlt['status_auth_taxivaxi'] == 3 &&
    $rlt['dep_datetime'] > date('Y-m-d H:i:s')
) {
    $rlt['current_tab'][] = 'Active Assigned Bookings';
}


                                // Archived Assigned Bookings
                                if ($rlt['status_spoc'] == 1 && $rlt['status_auth_taxivaxi'] == 3 && $rlt['is_invoice'] == 0 && $rlt['arrival_datetime'] <= date('Y-m-d H:i:s', strtotime('-24 hour'))) {
                                    $rlt['current_tab'][] = 'Archived Assigned Bookings';
                                }

                                // Archived Unassigned Bookings
                                if ($rlt['status_spoc'] == 1 && $rlt['is_assign'] == 0 && $rlt['is_invoice'] == 0 && $rlt['arrival_datetime'] <= date('Y-m-d H:i:s', strtotime('-24 hour'))) {
                                    $rlt['current_tab'][] = 'Archived Unassigned Bookings';
                                }

                                // Cancelled / Rejected Bookings
                                if ($rlt['status_spoc'] == 2 || $rlt['status_employee'] == 2 || $rlt['status_auth1'] == 2 || $rlt['status_auth2'] == 2 || $rlt['status_auth_taxivaxi'] == 2) {
                                    $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';
                                }

                                //  NON-TCS BOOKINGS (case 3-2)
                                if ($rlt['admin_id'] != 1 && $rlt['status_spoc'] == 1 && $rlt['status_employee'] == 1 && in_array($rlt['status_auth1'], [1,4]) && in_array($rlt['status_auth2'], [1,4]) && in_array($rlt['status_auth_taxivaxi'], [0,1,4]) && $rlt['is_invoice'] == 0 && $rlt['arrival_datetime'] <= date('Y-m-d H:i:s', strtotime('-24 hour'))) {
                                    $rlt['current_tab'][] = 'Non-TCS Bookings';
                                }

                            

                                // TBA Unassigned
                                if (
                                    $rlt['no_of_seats'] == 0 &&                     
                                    $rlt['status_spoc'] == 1 &&                 
                                    $rlt['status_employee'] == 1 &&               
                                    (
                                        in_array((int)$rlt['status_auth1'], [1, 4]) ||
                                        in_array((int)$rlt['status_auth2'], [1, 4])
                                    ) &&                                           
                                    in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 4]) 
                                ) {
                                    $rlt['current_tab'][] = 'TBA Unassigned Bookings';
                                }


                                // TBA Assigned
                                if (
                                    $rlt['status_spoc'] == 1 &&                          
                                    $rlt['status_employee'] == 1 &&                      
                                    ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1) && 
                                    (int)$rlt['status_auth_taxivaxi'] === 3 &&           
                                    $rlt['no_of_seats'] == 0 &&                           
                                    $rlt['is_billed'] == 0                               
                                ) {
                                    $rlt['current_tab'][] = 'TBA Assigned Bookings';
                                }


                                // Fallback Unknown
                                if (empty($rlt['current_tab'])) {
                                    $rlt['current_tab'][] = 'Unknown';
                                }


                    $oes = array();

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $oes[] = $rlt2;
                        }

                        
                        $rlt['Employees'] = $oes;
                    }
                    if(!empty($status)){
                        if(in_array($rlt['invoice_status'], $status)) {
                        $result[] = $rlt;
                    } 
                    }else{
                        $result[] = $rlt;
                    }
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



//  private function searchHotelBookings()
// {
//     $token_id   = $this->_request['access_token'];
//     $user_type  = $this->_request['user'];
//     $status     = $this->_request['status'];

//     if (is_string($status)) {
//         $status = explode(',', $status);
//     }

//     switch ($user_type) {
//         case 'Taxivaxi':
//             $auth_id = $this->checkTaxivaxiAdmin($token_id);
//             break;

//         case 'cadmin':
//             $admin   = $this->checkAdmin($token_id);
//             $auth_id = $admin['admin_id'];
//             break;
//     }

//     $booking_id    = $this->_request['booking_id'];
//     $hotel_name    = $this->_request['hotel_name'];
//     $city          = $this->_request['city'];
//     $checkin_date  = $this->_request['checkin_date'];
//     $spoc_id       = $this->_request['spoc_id'];
//     $ass_code      = $this->_request['ass_code'];
//     $voucher_no    = $this->_request['voucher_no'];
//     $spoc_name     = $this->_request['spoc_name'];

//     $query = "SELECT b.*, rt.name AS room_type_name,hpr.payment_status, rt2.name AS room_type_name2, 
//                     g.group_name, a.corporate_name,a.has_auth_level_after_options,
//                     u.user_name AS spoc_name, u.user_contact AS spoc_contact,
//                     i.status AS invoice_status
//               FROM hotel_bookings b
//               LEFT JOIN hotel_invoice i ON b.invoice_id = i.id
//               LEFT JOIN room_types rt ON b.room_type = rt.id
//               LEFT JOIN room_types rt2 ON b.room_type_2 = rt2.id
//               LEFT JOIN users u ON b.user_id = u.id
//               LEFT JOIN groups g ON b.group_id = g.id
//               LEFT JOIN admins a ON g.admin_id = a.id
//               LEFT JOIN hotel_payment_requests hpr ON hpr.booking_id=b.id";

//     if ($user_type == 'cadmin')
//         $query .= " WHERE (b.reference_no LIKE '%$booking_id%'";
//     else
//         $query .= " WHERE b.reference_no LIKE '%$booking_id%'";

//     if ($ass_code) {
//         if ($booking_id)
//             $query .= " OR b.ass_code LIKE '%$ass_code%' OR b.tr_no LIKE '%$ass_code%'";
//         else
//             $query .= " AND b.ass_code LIKE '%$ass_code%' OR b.tr_no LIKE '%$ass_code%'";
//     }

//     if ($hotel_name) {
//         if ($booking_id)
//             $query .= " OR b.assigned_hotel LIKE '%$hotel_name%' OR b.preferred_hotel LIKE '%$hotel_name%'";
//         else
//             $query .= " AND b.assigned_hotel LIKE '%$hotel_name%' OR b.preferred_hotel LIKE '%$hotel_name%'";
//     }

//     if ($voucher_no) {
//         if ($booking_id)
//             $query .= " OR b.voucher_number LIKE '%$voucher_no%' OR b.agent_id LIKE '%$voucher_no%'";
//         else
//             $query .= " AND b.voucher_number LIKE '%$voucher_no%' OR b.agent_id LIKE '%$voucher_no%'";
//     }

//     if ($city) {
//         if ($booking_id)
//             $query .= " OR b.city LIKE '%$city%'";
//         else
//             $query .= " AND b.city LIKE '%$city%'";
//     }

//     if ($checkin_date) {
//         if ($booking_id)
//             $query .= " OR b.arrival_datetime LIKE '%$checkin_date%'";
//         else
//             $query .= " AND b.arrival_datetime LIKE '%$checkin_date%'";
//     }

//     if ($spoc_id) {
//         if ($booking_id)
//             $query .= " OR b.user_id = '$spoc_id'";
//         else
//             $query .= " AND b.user_id = '$spoc_id'";
//     }

//     if ($spoc_name) {
//         if ($booking_id)
//             $query .= " OR u.user_name LIKE '%$spoc_name%'";
//         else
//             $query .= " AND u.user_name LIKE '%$spoc_name%'";
//     }

//     if ($user_type == 'cadmin')
//         $query .= ") AND b.admin_id = '$auth_id'";

//     $query .= " ORDER BY b.arrival_datetime DESC LIMIT 1000";

//     try {
//         $sql = mysqli_query($this->db, $query);

//         if (mysqli_num_rows($sql) > 0) {
//             $result = array();

//             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

             
//             // Initialize as array
//                                 $rlt['current_tab'] = [];

//                                 /* ===== INVOICE STATUS FIRST (HIGH PRIORITY) ===== */
//                                 if ($rlt['invoice_status'] == 1) {
//                                     $rlt['current_tab'][] = 'New Invoice Unbilled';
//                                 }
//                                 elseif ($rlt['invoice_status'] == 2) {
//                                     $rlt['current_tab'][] = 'Invoice Cleared By Spoc';
//                                 }
//                                 elseif ($rlt['invoice_status'] == 3 || $rlt['invoice_status'] == 7) {
//                                     $rlt['current_tab'][] = 'Invoice Correction / Comment for Client';
//                                 }
//                                 elseif ($rlt['invoice_status'] == 6) {
//                                     $rlt['current_tab'][] = 'Invoice Cleared For Billing';
//                                 }
//                                 elseif ($rlt['invoice_status'] == 9) {
//                                     $rlt['current_tab'][] = 'Invoice Tentative Bill Generated';
//                                 }
//                                 elseif ($rlt['invoice_status'] == 10) {
//                                     $rlt['current_tab'][] = 'Invoice Proforma Invoice Generated';
//                                 }
//                                 elseif ($rlt['invoice_status'] == 4) {
//                                     $rlt['current_tab'][] = 'Return Bill / Invoice Unpaid';
//                                 }
//                                 elseif ($rlt['invoice_status'] == 5) {
//                                     $rlt['current_tab'][] = 'Paid Invoice';
//                                 }
//                                 elseif ($rlt['invoice_status'] == 8) {
//                                     $rlt['current_tab'][] = 'Cancel Booking Invoice';
//                                 }

//                                 /* ===== BOOKING TABS (APPEND WITHOUT ELSE) ===== */

//                                 // Active Unassigned Bookings
//                                 if (
//                                     in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 4]) // b.status_auth_taxivaxi IN (0,1,4)
//                                     && (
//                                         $rlt['has_auth_level_after_options'] == 1 // a.has_auth_level_after_options = 1
//                                         || (
//                                             $rlt['status_spoc'] == 1
//                                             && $rlt['status_employee'] == 1
//                                             && (
//                                                 in_array((int)$rlt['status_auth1'], [1, 4]) // b.status_auth1 IN (1,4)
//                                                 || in_array((int)$rlt['status_auth2'], [1, 4]) // b.status_auth2 IN (1,4)
//                                             )
//                                         )
//                                     )
//                                 ) {
//                                     $rlt['current_tab'][] = 'Active Unassigned Bookings';
//                                 }


//                                 // Active Assigned Bookings
//                                 if ($rlt['status_spoc'] == 1 && $rlt['status_auth_taxivaxi'] == 3 && $rlt['arrival_datetime'] > date('Y-m-d H:i:s', strtotime('-24 hour'))) {
//                                     $rlt['current_tab'][] = 'Active Assigned Bookings';
//                                 }

//                                 // Archived Assigned Bookings
//                                 if ($rlt['status_spoc'] == 1 && $rlt['status_auth_taxivaxi'] == 3 && $rlt['is_invoice'] == 0 && $rlt['arrival_datetime'] <= date('Y-m-d H:i:s', strtotime('-24 hour'))) {
//                                     $rlt['current_tab'][] = 'Archived Assigned Bookings';
//                                 }

//                                 // Archived Unassigned Bookings
//                                 if ($rlt['status_spoc'] == 1 && $rlt['is_assign'] == 0 && $rlt['is_invoice'] == 0 && $rlt['arrival_datetime'] <= date('Y-m-d H:i:s', strtotime('-24 hour'))) {
//                                     $rlt['current_tab'][] = 'Archived Unassigned Bookings';
//                                 }

//                                 // Cancelled / Rejected Bookings
//                                 if ($rlt['status_spoc'] == 2 || $rlt['status_employee'] == 2 || $rlt['status_auth1'] == 2 || $rlt['status_auth2'] == 2 || $rlt['status_auth_taxivaxi'] == 2) {
//                                     $rlt['current_tab'][] = 'Cancelled/Rejected Bookings';
//                                 }

//                                 //  NON-TCS BOOKINGS (case 3-2)
//                                 if ($rlt['admin_id'] != 1 && $rlt['status_spoc'] == 1 && $rlt['status_employee'] == 1 && in_array($rlt['status_auth1'], [1,4]) && in_array($rlt['status_auth2'], [1,4]) && in_array($rlt['status_auth_taxivaxi'], [0,1,4]) && $rlt['is_invoice'] == 0 && $rlt['arrival_datetime'] <= date('Y-m-d H:i:s', strtotime('-24 hour'))) {
//                                     $rlt['current_tab'][] = 'Non-TCS Bookings';
//                                 }

//                                 //  TCS NON-TBA BOOKINGS (case 1-3)
//                                 if ($rlt['admin_id'] == 1 && $rlt['status_spoc'] == 1 && $rlt['no_of_seats'] > 0 && $rlt['status_employee'] == 1 && in_array($rlt['status_auth1'], [1,4]) && in_array($rlt['status_auth2'], [1,4]) && in_array($rlt['status_auth_taxivaxi'], [0,1,4])) {
//                                     $rlt['current_tab'][] = 'TCS Non-TBA Bookings';
//                                 }

//                                 // TBA Unassigned
//                                 if (
//                                     $rlt['no_of_seats'] == 0 &&                     // b.no_of_seats = 0
//                                     $rlt['status_spoc'] == 1 &&                    // b.status_spoc = 1
//                                     $rlt['status_employee'] == 1 &&                // b.status_employee = 1
//                                     (
//                                         in_array((int)$rlt['status_auth1'], [1, 4]) ||
//                                         in_array((int)$rlt['status_auth2'], [1, 4])
//                                     ) &&                                           // (b.status_auth1 IN (1,4) OR b.status_auth2 IN (1,4))
//                                     in_array((int)$rlt['status_auth_taxivaxi'], [0, 1, 4]) // b.status_auth_taxivaxi IN (0,1,4)
//                                 ) {
//                                     $rlt['current_tab'][] = 'TBA Unassigned Bookings';
//                                 }


//                                 // TBA Assigned
//                                 if (
//                                     $rlt['status_spoc'] == 1 &&                           // b.status_spoc = 1
//                                     $rlt['status_employee'] == 1 &&                       // b.status_employee = 1
//                                     ($rlt['status_auth1'] == 1 || $rlt['status_auth2'] == 1) && // (auth1 = 1 OR auth2 = 1)
//                                     (int)$rlt['status_auth_taxivaxi'] === 3 &&            // b.status_auth_taxivaxi = 3
//                                     $rlt['no_of_seats'] == 0 &&                           // b.no_of_seats = 0
//                                     $rlt['is_billed'] == 0                                // i.is_billed = 0
//                                 ) {
//                                     $rlt['current_tab'][] = 'TBA Assigned Bookings';
//                                 }


//                                 // TBA Pending
//                                 if ($rlt['is_tba_booking'] == 1 && $rlt['no_of_seats'] == 0 && $rlt['arrival_datetime'] <= date('Y-m-d H:i:s', strtotime('-24 hour')) && $rlt['is_invoice'] == 0 && in_array($rlt['status_auth_taxivaxi'], [0,1,4])) {
//                                     $rlt['current_tab'][] = 'TBA Pending Bookings';
//                                 }


//                                 // Fallback Unknown
//                                 if (empty($rlt['current_tab'])) {
//                                     $rlt['current_tab'][] = 'Unknown';
//                                 }




//                 $employees = array();
//                 $sql2 = mysqli_query($this->db,
//                     "SELECT p.people_name AS employee_name, p.people_contact AS employee_contact, 
//                             p.people_email AS employee_email, p.people_cid AS employee_cid
//                      FROM people p
//                      INNER JOIN people_hotel_bookings pb ON pb.people_id = p.id
//                      WHERE pb.booking_id = '".$rlt['id']."'"
//                 );

//                 if (mysqli_num_rows($sql2) > 0) {
//                     while ($r2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
//                         $employees[] = $r2;
//                     }
//                 }

//                 $rlt['Employees'] = $employees;

//                 if (!empty($status)) {
//                     if (in_array($rlt['invoice_status'], $status))
//                         $result[] = $rlt;
//                 } else {
//                     $result[] = $rlt;
//                 }
//             }

//             $response = [
//                 'success' => "1",
//                 'error'   => "",
//                 'response' => [
//                     'access_token' => $token_id,
//                     'Bookings'     => $result
//                 ]
//             ];

//             $this->response($this->json($response), 200);

//         } else {
//             $this->response($this->json([
//                 'success' => "0",
//                 'error'   => 'No Result Found'
//             ]), 200);
//         }

//     } catch (Exception $e) {

//         $this->response($this->json([
//             'success' => "0",
//             'error'   => $e->getMessage()
//         ]), 200);
//     }
// }

    
    
    private function searchSpocTaxiBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'spoc':
                {
                    $auth_id = $this->checkEmployee($token_id);
                    break;
                }
            case 'cadmin':
                {
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $pickup_date = $this->_request['pickup_date'];
        $pickup_location = $this->_request['pickup_location'];
        $city_id = $this->_request['city_id'];
        $people_id = $this->_request['people_id'];
        $operator_name = $this->_request['operator_name'];
        $external_reference_no = $this->_request['crn_no'];
        
        try {
            $query = "SELECT b.*, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`, u.user_contact `spoc_contact`
            from bookings `b`
            left join cities `c` on b.city_id = c.id
            left join taxi_types `tt` on b.taxi_type_id = tt.id
            left join `groups` `g` on b.group_id = g.id
            left join user_bookings `ub` on b.id = ub.booking_id
            left join users `u` on ub.user_id = u.id
            left join admins `a` on b.admin_id = a.id";

            if ($user_type == 'cadmin')
                $query .= " WHERE ( b.reference_no like '%$booking_id%'";
            else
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

            if ($user_type == 'spoc')
                $query .= " AND ub.user_id = '$auth_id'";
            else
                $query .= "";

            $query .= " ORDER BY b.pickup_datetime desc LIMIT 0,1000";
            // echo $query; die;
            
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $booking_id = $rlt['id'];

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

                    if (mysqli_num_rows($sql2) > 0) {
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $rlt['employee_name'] = $rlt2['employee_name'];
                        $rlt['employee_contact'] = $rlt2['employee_contact'];
                        $rlt['employee_email'] = $rlt2['employee_email'];
                        $rlt['employee_cid'] = $rlt2['employee_cid'];
                    }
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

    private function searchSpocTrainBookings() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'spoc': {
                    $auth_id = $this->checkEmployee($token_id);
                    break;
                }
            case 'cadmin': {
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $pnr_no = $this->_request['pnr_no'];
        $city = $this->_request['city'];
        $pickup_date = $this->_request['pickup_date'];
        $ass_code = $this->_request['ass_code'];
        
        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email, a.corporate_name from train_bookings `b` 
        left join users `u` on b.user_id = u.id 
        left join admins `a` on b.admin_id=a.id";

        $query .= " WHERE b.reference_no like '%$booking_id%'";

        if ($ass_code) {
            if ($booking_id)
                $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            else
                $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
        }

        if ($pnr_no) {
            if ($booking_id)
                $query .= " OR b.pnr_number like '%$pnr_no%'";
            else
                $query .= " AND b.pnr_number like '%$pnr_no%'";
        }

        if ($city) {
            if ($booking_id)
                $query .= " OR b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%'";
            else
                $query .= " AND (b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%')";
        }

        if ($pickup_date) {
            if ($booking_id)
                $query .= " OR b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%'";
            else
                $query .= " AND (b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%')";
        }

        
        if ($user_type == 'spoc')
            $query .= " AND b.user_id = '$auth_id'";

        $query .= " ORDER BY b.date_of_journey desc";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    if ($rlt['status_spoc'] == '1') {
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
                            $rlt['status'] = "Pending for Approval";
                            $rlt['status_color'] = 'orange';
                        } elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth1'] == '2') {
                            $rlt['status'] = "Cancelled By Approver";
                            $rlt['status_color'] = 'red';
                        } else {
                            if ($rlt['status_auth_taxivaxi'] == '0') {
                                $rlt['status'] = "Approved";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '1') {
                                $rlt['status'] = "Confirmed By TaxiVaxi";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                                $rlt['status'] = "Cancelled By TaxiVaxi";
                                $rlt['status_color'] = 'red';
                            } elseif ($rlt['status_auth_taxivaxi'] == '3') {
                                $rlt['status'] = "Assigned";
                                $rlt['status_color'] = 'green';
                            }
                        }
                    } else {
                        $rlt['status'] = "Cancelled By Spoc";
                        $rlt['status_color'] = 'red';
                    }

                    $passengers = array();
                    $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_train_bookings `pb` on pb.people_id = p.id where pb.booking_id = '" . $rlt['id'] . "'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;

                    $result[] = $rlt;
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

    private function searchSpocBusBookings() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'spoc': {
                    $auth_id = $this->checkEmployee($token_id);
                    break;
                }
            case 'cadmin': {
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $pnr_no = $this->_request['pnr_no'];
        $city = $this->_request['city'];
        $pickup_date = $this->_request['pickup_date'];
        $ass_code = $this->_request['ass_code'];
       

        $query = "SELECT b.*,u.user_cid,u.user_name,u.user_contact,u.email,p.people_cid,p.people_name,p.people_email,p.people_contact, a.corporate_name from bus_bookings `b` 
        left join users `u` on b.user_id = u.id 
        left join people `p` on b.people_id = p.id 
        left join admins `a` on b.admin_id=a.id";

        if ($user_type == 'cadmin')
            $query .= " WHERE ( b.reference_no like '%$booking_id%'";
        else
            $query .= " WHERE b.reference_no like '%$booking_id%'";

        if ($ass_code) {
            if ($booking_id)
                $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            else
                $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
        }

        if ($pnr_no) {
            if ($booking_id)
                $query .= " OR b.pnr_number like '%$pnr_no%'";
            else
                $query .= " AND b.pnr_number like '%$pnr_no%'";
        }

        if ($city) {
            if ($booking_id)
                $query .= " OR b.pickup_city like '%$city%' OR b.drop_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%'";
            else
                $query .= " AND (b.pickup_city like '%$city%' OR b.drop_city like '%$city%' OR b.boarding_point like '%$city%' OR b.boarding_point_taxivaxi like '%city%')";
        }

        if ($pickup_date) {
            if ($booking_id)
                $query .= " OR b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%'";
            else
                $query .= " AND (b.date_of_journey like '%$pickup_date%' OR b.pickup_datetime_taxivaxi like '%$pickup_date%' OR b.time_range like '%$pickup_date%')";
        }

       
        if ($user_type == 'spoc')
            $query .= " AND b.user_id = '$auth_id'";


        $query .= " ORDER BY b.date_of_journey desc";

        //echo $query; die;

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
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

    private function searchSpocFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'spoc':{
                    $auth_id = $this->checkEmployee($token_id);
                    break;
                }
            case 'cadmin':{
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $pnr_no = $this->_request['pnr_no'];
        $city = $this->_request['city'];
        $pickup_date = $this->_request['pickup_date'];
        $ass_code = $this->_request['ass_code'];
        $passenger_name = $this->_request['passenger_name'];
       

        $query = "SELECT DISTINCT b.id, b.passenger_details,b.reference_no, b.from_city, b.to_city, b.booking_datetime, b.auth_accept_time, b.departure_date, "
            . "b.departure_datetime_taxivaxi, b.pnr_number, b.flight_name, b.flight_number, b.ticket_number, b.status, "
            . "b.status_auth_taxivaxi, b.status_approver, b.status_spoc, b.admin_id, b.is_assign, "
            . "u.user_cid,u.user_name,u.user_contact,u.email, a.corporate_name,i.is_cancelled "
            . "FROM flight_bookings `b` "
            . "LEFT join users `u` on b.user_id = u.id "
            . "LEFT join flight_invoice `i` on b.id = i.booking_id "
            . "LEFT join admins `a` on b.admin_id=a.id";

        if ($user_type == 'cadmin') {
            $query .= " WHERE ( b.reference_no like '%$booking_id%'";
        } else {
            $query .= " WHERE b.reference_no like '%$booking_id%'";
        }

        if ($ass_code) {
            if ($booking_id) {
                $query .= " OR b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            } else {
                $query .= " AND b.assessment_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            }

        }

        if ($pnr_no) {
            if ($booking_id) {
                $query .= " OR (b.pnr_number like '%$pnr_no%' OR b.ticket_number like '%$pnr_no')";
            } else {
                $query .= " AND (b.pnr_number like '%$pnr_no%' OR b.ticket_number like '%$pnr_no')";
            }

        }

        if ($city) {
            if ($booking_id) {
                $query .= " OR b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.departure_point_taxivaxi like '%$city%'";
            } else {
                $query .= " AND (b.from_city like '%$city%' OR b.to_city like '%$city%' OR b.departure_point_taxivaxi like '%$city%')";
            }

        }

        if ($pickup_date) {
            if ($booking_id) {
                $query .= " OR b.departure_date like '%$pickup_date%' OR b.departure_datetime_taxivaxi like '%$pickup_date%'";
            } else {
                $query .= " AND (b.departure_date like '%$pickup_date%' OR b.departure_datetime_taxivaxi like '%$pickup_date%')";
            }

        }

        if ($passenger_name) {
            if ($booking_id) {
                $query .= " OR b.passenger_details LIKE '%$passenger_name%'";
            } else {
                $query .= " AND b.passenger_details LIKE '%$passenger_name%'";
            }

        }

        if ($user_type == 'spoc') {
            $query .= " AND b.user_id = '$auth_id'";
        } else {
            $query .= "";
        }

        $query .= " ORDER BY b.departure_date desc";
        
        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    if ($rlt['status_spoc'] == '1') {
                        if ($rlt['status_approver'] == '0') {
                            $rlt['status'] = "Pending for Approval";
                            $rlt['status_color'] = 'orange';
                        } elseif ($rlt['status_approver'] == '2') {
                            $rlt['status'] = "Cancelled By Approver";
                            $rlt['status_color'] = 'red';
                        } elseif ($rlt['is_cancelled'] == '1') {
                            $rlt['status'] = "Invoice Cancelled";
                            $rlt['status_color'] = 'red';
                        } else {
                            if ($rlt['status_auth_taxivaxi'] == '0') {
                                $rlt['status'] = "Approved";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '1') {
                                $rlt['status'] = "Confirmed By TaxiVaxi";
                                $rlt['status_color'] = 'blue';
                            } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                                $rlt['status'] = "Cancelled By TaxiVaxi";
                                $rlt['status_color'] = 'red';
                            } elseif ($rlt['status_auth_taxivaxi'] == '3') {
                                $rlt['status'] = "Assigned";
                                $rlt['status_color'] = 'green';
                            } elseif ($rlt['status_auth_taxivaxi'] == '4') {
                                $rlt['status'] = "Requested Price Approval";
                                $rlt['status_color'] = 'orange';
                            }
                        }
                    } else {
                        $rlt['status'] = "Cancelled By Spoc";
                        $rlt['status_color'] = 'red';
                    }

                    $rlt['People'] = $rlt['passenger_details'];
                    $result[] = $rlt;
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

    private function searchSpocHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'spoc':{
                    $auth_id = $this->checkEmployee($token_id);
                    break;
                }
            case 'cadmin':{
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $hotel_name = $this->_request['hotel_name'];
        $city = $this->_request['city'];
        $checkin_date = $this->_request['checkin_date'];
        $ass_code = $this->_request['ass_code'];
        $voucher_no = $this->_request['voucher_no'];
       

        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id";

        if ($user_type == 'cadmin') {
            $query .= " WHERE ( b.reference_no like '%$booking_id%'";
        } else {
            $query .= " WHERE b.reference_no like '%$booking_id%'";
        }

        if ($ass_code) {
            if ($booking_id) {
                $query .= " OR b.ass_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            } else {
                $query .= " AND b.ass_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            }

        }

        if ($hotel_name) {
            if ($booking_id) {
                $query .= " OR b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
            } else {
                $query .= " AND b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
            }

        }

        if ($voucher_no) {
            if ($booking_id) {
                $query .= " OR b.voucher_number like '%$voucher_no%' OR b.agent_id like '%$voucher_no%'";
            } else {
                $query .= " AND b.voucher_number like '%$voucher_no%' OR b.agent_id like '%$voucher_no%'";
            }

        }

        if ($city) {
            if ($booking_id) {
                $query .= " OR b.city like '%$city%'";
            } else {
                $query .= " AND (b.city like '%$city%')";
            }

        }

        if ($checkin_date) {
            if ($booking_id) {
                $query .= " OR b.arrival_datetime like '%$checkin_date%'";
            } else {
                $query .= " AND b.arrival_datetime like '%$checkin_date%'";
            }

        }

        if ($user_type == 'spoc') {
            $query .= " AND b.user_id = '$auth_id'";
        }

        $query .= " ORDER BY b.arrival_datetime desc LIMIT 1000";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $oes = array();

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $oes[] = $rlt2;
                        }
                        $rlt['Employees'] = $oes;
                    }
                    $result[] = $rlt;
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

    public function checkEmployee($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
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

    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

}

$api=new SEARCH();
$api->processApi();
?>