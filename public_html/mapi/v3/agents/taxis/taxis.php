<?php
ini_set('memory_limit', '-1');
//error_reporting(E_ALL);
//ini_set('display_errors', '1');
header("Access-Control-Allow-Origin: *");
require_once('../../tcpdf/tcpdf.php');
include "../../../../api/common.php";
include "../../../../api/hotels/updated_ct_mail_templates.php";
require_once("../../../../api/db.php");
require_once("../../../Rest.inc.php");
// require_once('../phpMailer/class.phpmailer.php');
define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");
define("TAXIVAXI_TAXI_NUMBER", "7979033267, 7223003615");  //Pawan, Virendra for Non-TCS
define("TAXIVAXI_TCS_TAXI_NUMBER", "8826241886, 8512840115"); //Anjasha, Kamal for TCS
define("TAXIVAXI_TAXI_EMAIL", "cab@taxivaxi.com");
class TAXIS extends REST {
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

    public function get_base_url()
    {
        $base_url = "http://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $base_url = "https://";
        }
        $base_url .= $_SERVER["SERVER_NAME"];
        return $base_url;
    }
    public function get_image_url()
    {
        $base_url = "http://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $base_url = "https://";
        }
        $base_url .= $_SERVER["SERVER_NAME"] . "/images/";
        return $base_url;
    }

    
    
    private function getAllTaxivaxiTaxiBookings()
    {
        $token_id = $this->_request['access_token'];
        
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];
        if (empty($page_no))
            $page_no = 1;
        $limit_from = ($page_no - 1) * 10;
        $next_limit_from = $page_no * 10;
        $has_more_bookings = '0';

        $query = "SELECT b.id,r.package_name `rate_name`, b.reference_no, b.external_reference_no, b.booking_date, b.approved_date, b.pickup_datetime, 
        b.pickup_location, b.drop_location, b.tour_type, b.status_user, b.status_employee, b.status_auth1, b.status_auth2, 
        b.status_auth_taxivaxi, b.operator_name, b.operator_contact, b.taxi_reg_no, b.driver_name, b.driver_contact, 
        b.is_assign, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`, 
        u.user_contact `spoc_contact`, b.is_invoice, b.is_op_invoice, tc.username `accepted_by_name`, tc.contact_no `accepted_by_contact`, b.route
                from bookings `b` 
					inner join user_bookings `ub` on ub.booking_id = b.id
					inner join users `u` on ub.user_id = u.id
					left join rates `r` on b.rate_id = r.id
					left join cities `c` on b.city_id = c.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					left join `groups` `g` on b.group_id = g.id
					left join admins `a` on b.admin_id = a.id 
                    left join taxivaxi_admins `tb` ON b.assigned_by = tb.id 
                    left join taxivaxi_admins `tc` ON tc.id = b.last_accepted_by
                    LEFT JOIN people_bookings AS pb ON b.id = pb.booking_id
                    LEFT JOIN people AS p ON pb.people_id = p.id
                    where 1 ";
        try {
            switch ($booking_type) {
                case 'active_unassigned': // Active (Unassigned)
                    {
                        $query .= "AND b.tour_type != 0 AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";
                        break;
                    }
                case 'active_assigned': // Active (Assigned)
                    {
                        $query .= "AND b.tour_type != 0 AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";
                        break;
                    }
            }
            $query2 = $query . " ORDER BY b.pickup_datetime asc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.pickup_datetime asc LIMIT $limit_from,10";

            

            $result = array();
            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];
                    $sql2 = mysqli_query($this->db, "SELECT id, people_cid, people_name, people_contact, people_email from people where id in (SELECT people_id from people_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    } else {
                        $rlt2['id'] = 'NA';
                        $rlt2['people_name'] = 'NA';
                        $rlt2['people_contact'] = 'NA';
                        $rlt2['people_cid'] = 'NA';
                        $rlt2['people_email'] = 'NA';
                        $employee_details[] = $rlt2;
                    }
                    $rlt['People'] = $employee_details;
                    $rlt['taxivaxi_contact'] = TAXIVAXI_TAXI_NUMBER;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_taxivaxi_color = '#022579';
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_company = '';
                    $status_company_color = '#022579';
                    if ($booking_type == 'upcoming' && $status_auth_taxivaxi == '0')
                        $rlt['is_cancel_allowed'] = 1;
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
                    //$rlt['has_more_bookings'] = $has_more_bookings;
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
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
   
    private function viewTaxiBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $user_type = $this->_request['user_type'];
        try {
        if($auth_id){
            $sql = mysqli_query($this->db, "SELECT b.*, c.name `city`, ta.username `created_by`,
				r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,
                or.package_name `op_rate_name`,or.kms `op_kms`,or.hours `op_hours`,or.km_rate `op_km_rate`, or.hour_rate `op_hour_rate`,or.base_rate `op_base_rate`,or.night_rate `op_night_rate`,o.night_start_time `op_night_start_time`,o.night_end_time `op_night_end_time`,or.fuel_rate `op_fuel_rate`,o.tds_rate `op_tds_rate`,
				tm.name `taxi_model_name_o`, tt.name `taxi_type_name`,
				u.id `user_id`, u.user_name, u.email `user_email`, u.user_contact,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.base_rate `booking_base_rate`,i.kms_done,i.extra_hours_charge,i.extra_kms_charge,i.driver,i.extras,i.tax,i.total,i.sub_total,i.is_billed,i.bill_id,i.status `invoice_status`,i.created `invoice_created`,i.start_km,i.end_km,i.extra_kms,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.hours_done,i.extra_hours,
				bill.is_paid,bill.bill_reference_no,bill.created_at `bill_created`,a.corporate_name,a.taxi_mgmt_fee,a.radio_mgmt_fee,a.is_radio_service_tax_applicable,a.is_radio_mgmt_fee_fixed,i.comment_client,i.comment_taxivaxi,
				 i.status `invoice_status`,
                i.approval_comment, i.proof_of_approval, taa.username `invoice_approved_by`,
                tac.username `accepted_by_username`, tas.username `assigned_by_username`,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
				sga.email `approver1_email`,ga.email `approver2_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
				from bookings `b`
				left join admins `a` on b.admin_id = a.id
				left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
				left join cities `c` on b.city_id = c.id
				left join rates `r` on b.rate_id = r.id
				left join taxi_models `tm` on b.taxi_model_id = tm.id
				left join taxi_types `tt` on b.taxi_type_id = tt.id
				left join user_bookings `ub` on ub.booking_id = b.id
				left join users `u` on ub.user_id = u.id
				left join invoice `i` on b.invoice_id = i.id
				left join bills `bill` on i.bill_id = bill.id
				left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
                left join taxivaxi_admins `taa` ON taa.id = i.invoice_approved_by
                left join taxivaxi_admins `tac` ON tac.id = b.last_accepted_by
                left join taxivaxi_admins `tas` ON tas.id = b.last_assigned_by
				left join `groups` `g` on b.group_id = g.id
    			left join group_authenticater `ga` on ga.id = g.authenticater_id
    			left join subgroups `sg` on b.subgroup_id = sg.id
    			left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
    			left join operator_rates `or` on b.operator_rate_id = or.id
                left join operators `o` on or.operator_id = o.id
				where  b.id = '$booking_id'");
            $result['invoice_status_str'] = '';
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $sms_sender_id = $result['sms_sender_id'];
                $is_whatsapp_sent = $result['is_whatsapp_sent'];
                $is_sms_sent = $result['is_sms_sent'];
                switch ($result['tour_type']) {
                    case '0':
                        {
                            $result['tour_type_name'] = 'Radio';
                            break;
                        }
                    case '1':
                        {
                            $result['tour_type_name'] = 'Local';
                            break;
                        }
                    case '2':
                        {
                            $result['tour_type_name'] = 'Outstation';
                            break;
                        }
                }
                $result2 = array();
                switch ($result['invoice_status']) {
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
                        $result['invoice_status'] = '3';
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
                // $response = array('success' => "0", 'error' => $result['status_auth_taxivaxi'] == '2');
                // $this->response($this->json($response), 200);
                $result['booking_status'] = '';
                if ($result['status_user'] == '1' && $result['status_employee'] == '1'  ) {
                    if ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {
                        if ($result['status_auth_taxivaxi'] == '1') {
                            if ($sms_sender_id == 'TXIVXI') {
                                $result['booking_status'] = 'Accepted By TaxiVaxi';
                            } else if ($sms_sender_id == 'COTRAV') {
                                $result['booking_status'] = 'Accepted By Vendor';
                            }
                        } else if ($result['status_auth_taxivaxi'] == '2') {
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
                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2')
                        $result['booking_status'] = 'Rejected By Approver';
                    else
                        $result['booking_status'] = 'Pending for Approval';
                } else {
                    if($result['status_user'] == '2'){
                        $result['booking_status'] = 'Cancelled By SPOC';
                    }elseif($result['status_employee'] == '2'){
                        $result['booking_status'] = 'Cancelled By Employee';
                    }
                }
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
                $sql2 = mysqli_query($this->db, "SELECT p.*,d.name as desigantion,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`
                    from people `p`
                    left join people_bookings `pb` on pb.people_id = p.id
					LEFT JOIN designations d ON d.id = p.designation
					LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id
					where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $quota = $rlt2['taxi_tour_type'];
                        $quota_values = explode(',', $quota);
                        $quota_names = array();
                        foreach ($quota_values as $quota_value) {
                            switch (trim($quota_value)) {
                                case '1':
                                    $quota_names[] = "Local";
                                    break;
                                case '2':
                                    $quota_names[] = "Outstation";
                                    break;
                                case '3':
                                    $quota_names[] = "Radio";
                                    break;
                                default:
                                    $quota_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        $rlt2['quota_name'] = implode(', ', $quota_names);
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;
                $taxivaxi_comment = '';
                $sql2 = mysqli_query($this->db, "SELECT tc.comment, tc.comment_date, ta.username `comment_by` from
					taxivaxi_taxi_booking_comments `tc`
					left join taxivaxi_admins `ta` on tc.taxivaxi_user_id = ta.id
					where tc.booking_id = '$booking_id' and tc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) 
                {
                    $taxivaxi_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }
                $result['taxivaxi_user_comments'] = $taxivaxi_comment;
                $invoice_comments = '';
                $sql2 = mysqli_query($this->db, "SELECT * from taxi_invoice_comment_log where booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) 
                {
                    $invoice_comments .= "<strong>" . $rlt2['user_name'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }
                $result['invoice_comments'] = $invoice_comments;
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
                    'error' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
        }else{
            $response = array('success' => "0", 'error' => 'You are not authorized to view or manage this booking.', 'id' => $booking_id);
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
    
    private function getBookingTrackingStatus()

    {

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $query = "SELECT b.reference_no,t.tracking_status,t.status_date,ta.username `status_added_by`

			from bookings `b`

			INNER JOIN taxi_booking_tracking_status `t` on b.id = t.booking_id
		
			left join taxivaxi_admins `ta` ON t.user_id = ta.id

			where b.id='$booking_id'";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                }

                $result = array('access_token' => $token_id, 'data' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
                

            } else {

                $response = array(
                    'success' => "0",
                    'error' => 'No Result Found',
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
    
    /*
     * 	Encode array into JSON
     */
    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
    private function getEmailContentData($admin_id){
        $email_content = mysqli_query($this->db, "SELECT * FROM admin_email_customize where admin_id=$admin_id");
        $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
        return $email_content_details;
    }

    private function getTaxivaxiSupportNumbers($admin_id)
    {
        if($admin_id == '1')
            return TAXIVAXI_TCS_TAXI_NUMBER;
        else
            return TAXIVAXI_TAXI_NUMBER;
    }
    
}
// Initiiate Library
$api = new TAXIS;
$api->processApi();
?>