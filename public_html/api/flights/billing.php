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
require_once('../phpMailer/class.phpmailer.php');


class Billing extends REST
{
    public $data = "";

    private $db = NULL;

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
        if ($this->db)
            mysqli_select_db($this->db, DB);
    }

    private function dbClose()
    {
        mysqli_close($this->db);
    }
    
    public function processApi()
    {
            $func = strtolower(trim(str_replace("/","",$_REQUEST['request'])));
            if((int)method_exists($this,$func) > 0)
            $this->$func();
            else
            $this->response('',404); // If the method not exist with in this class, response would be "Page not found".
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
    
    private function generateTentativeBills()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $bill_type = $this->_request['service_type'];
        $bill_ref_no = '';
		$subject = $this->_request['subject'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $assessment_code = $this->_request['assessment_code'];
        $admin_id = $this->_request['admin_id'];

        $only_tax_on_mgmt_fee = 1;
        $bill_amount = 0;
        $payable_amount = 0;
        $total_tax = 0;
        $tds = 0;
        $k=0;
        $count = 0;
        $updated = 0;
        $bill_id = 0;
        $bill_reference_no = "";
        $querererer = "";
        $data_found_flag = 0;
        
        $query = "SELECT AUTO_INCREMENT `bill_id` FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'taxivaxi_corporate' AND TABLE_NAME = 'tentative_bills'";
        $sql = mysqli_query($this->db, $query);
        if(mysqli_num_rows($sql) > 0)
        {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $bill_id = $rlt['bill_id'];
        }
        if(date('Ymd') == date('Ymd', strtotime($from_date)) && date('Ymd') == date('Ymd', strtotime($to_date))){
            $from_date = '';
            $to_date = '';
        }
        $bill_reference_no = "TENTATIVE". str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        
        $assessment_code_quma_seprate = '';
        if ($assessment_code) // For invoice report
        {
            $assessment_code_quma_seprate = "'" . implode ( "', '", $assessment_code ) . "'";
        }
        
        $query = '';
        $query1 = '';
        $query2 = '';
        
        try {
            $result = array();
            switch ($bill_type) {
                
                case '1': // Radio
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                    where b.is_invoice = 1 AND i.status = 6 AND b.tour_type = 0";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.ass_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];// + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if($assessment_code) {$assessment_code = implode(', ', $assessment_code);}
                            $sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date, assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', implode(', ', $assessment_code), '$subject')");
	
                        }
                        break;
                    }

                case '2': // Local
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                    where b.is_invoice = 1 AND i.status = 6 AND b.tour_type = 1";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.ass_code  IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];// + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if($assessment_code) {$assessment_code = implode(', ', $assessment_code);}
                            $sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject')");
	
                        }
                        break;
                    }
                
                case '3': // Outstation
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                    where b.is_invoice = 1 AND i.status = 6 AND b.tour_type = 2 ";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.ass_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];// + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if($assessment_code) {$assessment_code = implode(', ', $assessment_code);}
                            $sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date, billed_to_date, assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject')");
	
                        }
                        break;
                    }
                    
                    
                case '4': // Bus
                    {
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.date_of_journey between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.assessment_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update bus_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_code'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
								
                                $rlt2['Passenger'] = $rlt['people_name'];
								$rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                //$rlt2['Reimbursement Tax (On Cancellation)'] = $rlt['tax'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /*$rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                $rlt2['Non Taxable Amount'] = $rlt['total'];
                                if ($rlt['is_cancelled'] == 1) {
                                    $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                    $rlt2['Non Taxable Amount'] = 0;
                                }*/
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                        }
                        
                        $tds = ($bill_amount - $total_tax) * 0.02;
                        $payable_amount = $bill_amount - $tds;
                        $from_date = date("Y-m-d", strtotime($from_date));
                        $to_date = date("Y-m-d", strtotime($to_date));
                        if($assessment_code) {$assessment_code = implode(', ', $assessment_code);}
                        $sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date, assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject')");
	
                        
                        break;
                    }
                
                case '5': // Train
                    {
                        $query = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.date_of_journey between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.assessment_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
								$rlt2['Tour Type'] = 'Train';
                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
								$rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                //$rlt2['Reimbursement Tax (On Cancellation)'] = $rlt['tax'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /*$rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                $rlt2['Non Taxable Amount'] = $rlt['total_ex_surcharge'] + $rlt['surcharge'];
                                if ($rlt['is_cancelled'] == 1) {
                                    $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                    $rlt2['Non Taxable Amount'] = $rlt['surcharge'];
                                }*/
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if($assessment_code) {$assessment_code = implode(', ', $assessment_code);}
                            $sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject')");
	
                        }
                        break;
                    }

                case '6': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.arrival_datetime between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.ass_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";
                        
                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update hotel_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; //+ $rlt['tax_on_room'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                                        $passengers .= $rlt4['people_name'] . " (" . $rlt4['people_cid'] . "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                $rlt2['City/Area'] = $rlt['city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                                $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
                                $rlt2['No. of Nights'] = $rlt['days'];
                                $rlt2['Room Type'] = $rlt['assigned_room_type'];

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                                $room_tax_rate = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];
                                $str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                $rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
							if ($assessment_code)
							{
								$assessment_code = implode(', ', $assessment_code);
							}
							$sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject')");
	
                        }
                        break;
                    }
                    
                case '7': // Flight
                    {
                        $query = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.departure_datetime_taxivaxi between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.assessment_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_id = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $rlt2['Booking ID'] = $rlt['booking_id'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
                                $passenger_names = '';
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    $passenger_names .= $rlt3['people_name'] . ", ";
                                }

                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt2['Passengers'] = $passenger_names;

                                $rlt2['Flight Type'] = $rlt['flight_type'];
                                $rlt2['Seat Type'] = $rlt['seat_type'];
                                
								$rlt2['From City'] = $rlt['from_city'];
                                $rlt2['To City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                $rlt2['Trip Type'] = $rlt['trip_type'];
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Flight Name'] = $rlt['flight_name'];
                                $rlt2['Flight Number'] = $rlt['flight_number'];
                                $rlt2['PNR Number'] = $rlt['pnr_number'];
                                $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Cancellation Charge'] = "NA";
                                /*$rlt2['Tax On Cancellation'] = "NA";
                                if ($rlt['is_invoice_cancelled'] == '1') {
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Tax On Cancellation (Reimbursement)'] = $rlt['tax'];
                                }*/
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];

                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if($assessment_code) {$assessment_code = implode(', ', $assessment_code);}
                            $sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject')");
	
                        }
                        
                        break;
                    }
                    
                    
                case '16': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                    where b.is_invoice = 1 AND i.status = 6";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.ass_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];// + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($admin_id != '1') 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } 
                                else 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
							if ($assessment_code)
							{
								$assessment_code = implode(', ', $assessment_code);
							}
							$querererer = "INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code,subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code','$subject')";
							$sql3 = mysqli_query($this->db,$querererer);
	
                        }
                        break;
                    }
                
                case '17':
                    {
                        $result = array();
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if ($from_date && $to_date) {
                            $from_date1 = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date1 = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.pickup_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.assessment_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update bus_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_code'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];			
                                $rlt2['Passenger'] = $rlt['people_name'];
				$rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
                                $rlt2['No. Of Seats'] = '1';
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        
                        $query1 = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if ($from_date && $to_date) {
                            $from_date1 = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date1 = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query1 .= " AND b.pickup_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query1 .= " AND b.assessment_code IN ($assessment_code_quma_seprate)";
                        }
                        else{
                            $query1 .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query1 .= " AND b.admin_id = '$admin_id'";
                        }
                        $query1 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query1);

                        if (mysqli_num_rows($sql) > 0) {
                            

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
				$rlt2['Tour Type'] = 'Train';
                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
				$rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        ///Flight SQL 
                        $query2 = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if ($from_date && $to_date) {
                            $from_date1 = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date1 = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query2 .= " AND b.departure_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query2 .= " AND b.assessment_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query2 .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query2 .= " AND b.admin_id = '$admin_id'";
                        }
                        $query2 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query2);

                        if (mysqli_num_rows($sql) > 0) {
                            

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_id = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $rlt2['Booking ID'] = $rlt['booking_id'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
                                $passenger_names = '';
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    $passenger_names .= $rlt3['people_name'] . ", ";
                                }

                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt2['Passengers'] = $passenger_names;
                                $rlt2['Tour Type'] = 'Flight';

                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Journey Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = "NA";
                                
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                

                                array_push($result, $rlt2);
                            }
                        
                        $data_found_flag = 1;   
                        }
                        
                        if($data_found_flag){
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if($assessment_code) {$assessment_code = implode(', ', $assessment_code);}
                            $querererer = "INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice, billed_from_date, billed_to_date, assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject')";
                            $sql3 = mysqli_query($this->db, $querererer);
	
                        }
                        
                        break;
                        }
                    
                case '18': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date." 00:00:00") );
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date." 23:59:59") );
                            $query .= " AND b.arrival_datetime between '$from_date' and '$to_date'";
                        }
                        if ($assessment_code) // For invoice report
                        {
                            $query .= " AND b.ass_code IN ($assessment_code_quma_seprate)";
                        }else{
                            $query.= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) // For invoice report
                        {
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id asc";
                        
                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update hotel_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; //+ $rlt['tax_on_room'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                                        $passengers .= $rlt4['people_name'] . " (" . $rlt4['people_cid'] . "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                $rlt2['City/Area'] = $rlt['city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                                $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
                                $rlt2['No. of Nights'] = $rlt['days'];
                                $rlt2['Room Type'] = $rlt['assigned_room_type'];

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                                $room_tax_rate = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];
                                $str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                $rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee == 1) 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } 
                                else 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if($assessment_code) {$assessment_code = implode(', ', $assessment_code);}
                            $sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code, subject) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject')");
	
                        }
                        break;
                    }

    
            }
            if (count($result) > 0) {
            	
                $result = array(
                    'access_token' => $token_id,
                    'BillData' => $result,
                    'bill_reference_no' => $bill_reference_no
                );
                $success = array(
                    'success' => "1",
                    'error' => "",
                    'response' => $result,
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

    
    private function getAllGeneratedTentativeBills()
    {
        $token_id = $this->_request['access_token'];
        $paid_status = intval($this->_request['type']);
        $user = $this->_request['user'];

        try {
            if ($user == 'Admin') {
                $admin = $this->checkAdmin($token_id);
                $auth_id = $admin['admin_id'];
                $sql = mysqli_query($this->db, "SELECT b.*, a.corporate_code, c.assessment_code as assessment_code_name, s.service_name FROM tentative_bills `b` left join admins `a` on b.admin_id=a.id left join assessment_codes `c` on b.assessment_code=c.id left join service_types `s` on b.bill_type=s.id WHERE b.admin_id='$auth_id' ORDER BY created_at desc");
            } elseif ($user == 'Taxivaxi') {
                $sql = mysqli_query($this->db, "SELECT b.*, a.corporate_code, a.corporate_name, c.assessment_code as assessment_code_name, s.service_name FROM tentative_bills `b` left join admins `a` on b.admin_id=a.id left join assessment_codes `c` on b.assessment_code=c.id left join service_types `s` on b.bill_type=s.id WHERE 1 order by id DESC");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bills' => $result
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
    
    
    public function undoTentativeBill()
    {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $bill_type = $this->_request['bill_type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "SELECT b.*, a.billing_name, a.billing_address_line1, a.billing_address_line2, a.billing_address_line3, a.corporate_code FROM tentative_bills `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bill_id'");

        if (mysqli_num_rows($sql) > 0) {
            
            switch ($bill_type) {
                
                case '1': //taxi
                {
                    $sql = mysqli_query($this->db, "UPDATE invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                    
                 case '2': //taxi
                {
                    $sql = mysqli_query($this->db, "UPDATE invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                    
                case '3': //taxi
                {
                    $sql = mysqli_query($this->db, "UPDATE invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                
                case '4'://bus
                {
                    $sql = mysqli_query($this->db, "UPDATE bus_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                
                case '5':
                {
                    $sql = mysqli_query($this->db, "UPDATE train_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                
                case '6':
                {
                    $sql = mysqli_query($this->db, "UPDATE hotel_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                
                case '7':
                {
                    $sql = mysqli_query($this->db, "UPDATE flight_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                    
                case '16': //taxi
                {
                    $sql = mysqli_query($this->db, "UPDATE invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                
                case '17':
                {
                    $sql = mysqli_query($this->db, "UPDATE bus_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    $sql = mysqli_query($this->db, "UPDATE train_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    $sql = mysqli_query($this->db, "UPDATE flight_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                    
                case '18':
                {
                    $sql = mysqli_query($this->db, "UPDATE hotel_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                    break;
                }
                
            }
            
            $sql = mysqli_query($this->db, "DELETE FROM `tentative_bills` WHERE id = '$bill_id'");

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Success"
            );
            $this->response($this->json($success), 200);
        } else {
            $response = array(
                'success' => "0",
                'error' => "Bill Not Found"
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function getBillReportTentative()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        elseif ($user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }

        $bill_type = $this->_request['bill_type'];
        $bill_id = $this->_request['bill_id'];
        $bill_reference_no = "TENTATIVE". str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        
        $only_tax_on_mgmt_fee = 1;
        
        try {
            $result = array();
            switch ($bill_type) {
               
                case '1': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                        }
                        break;
                    }
                
                
                case '2': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                        }
                        break;
                    }
                
                
                case '3': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                        }
                        break;
                    }   
                    
                
                case '4': // Bus
                    {
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                               

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_code'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
								
                                $rlt2['Passenger'] = $rlt['people_name'];
								$rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                //$rlt2['Reimbursement Tax (On Cancellation)'] = $rlt['tax'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /*$rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                $rlt2['Non Taxable Amount'] = $rlt['total'];
                                if ($rlt['is_cancelled'] == 1) {
                                    $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                    $rlt2['Non Taxable Amount'] = 0;
                                }*/
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                        }

                        break;
                    }
                
                
                case '5': // Train
                    {
                        $query = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";

                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
								$rlt2['Tour Type'] = 'Train';
                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
								$rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                //$rlt2['Reimbursement Tax (On Cancellation)'] = $rlt['tax'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /*$rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                $rlt2['Non Taxable Amount'] = $rlt['total_ex_surcharge'] + $rlt['surcharge'];
                                if ($rlt['is_cancelled'] == 1) {
                                    $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                    $rlt2['Non Taxable Amount'] = $rlt['surcharge'];
                                }*/
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }

                        }
                        break;
                    }

                
                case '6': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";
                        
                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                                        $passengers .= $rlt4['people_name'] . " (" . $rlt4['people_cid'] . "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                $rlt2['City/Area'] = $rlt['city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                                $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
                                $rlt2['No. of Nights'] = $rlt['days'];
                                $rlt2['Room Type'] = $rlt['assigned_room_type'];

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                                $room_tax_rate = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];
                                $str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                $rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }

                        }
                        break;
                    }

                    
                case '7': // Flight
                    {
                        $query = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1";
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_id = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $rlt2['Booking ID'] = $rlt['booking_id'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
                                $passenger_names = '';
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    $passenger_names .= $rlt3['people_name'] . ", ";
                                }

                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt2['Passengers'] = $passenger_names;

                                $rlt2['Flight Type'] = $rlt['flight_type'];
                                $rlt2['Seat Type'] = $rlt['seat_type'];
                                
								$rlt2['From City'] = $rlt['from_city'];
                                $rlt2['To City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                $rlt2['Trip Type'] = $rlt['trip_type'];
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Flight Name'] = $rlt['flight_name'];
                                $rlt2['Flight Number'] = $rlt['flight_number'];
                                $rlt2['PNR Number'] = $rlt['pnr_number'];
                                $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Cancellation Charge'] = "NA";
                                /*$rlt2['Tax On Cancellation'] = "NA";
                                if ($rlt['is_invoice_cancelled'] == '1') {
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Tax On Cancellation (Reimbursement)'] = $rlt['tax'];
                                }*/
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];

                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            $sql3 = mysqli_query($this->db,"INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code')");
	
                        }
                        
                        break;
                    }
                    
                    
                case '16': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                        }
                        break;
                    }
                    
                
                case '17': // Bus Train Flight
                    {
                        //Bus SQL
                        $result = array();
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                               
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update bus_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);
                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_code'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];			
                                $rlt2['Passenger'] = $rlt['people_name'];
				$rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
                                $rlt2['No. Of Seats'] = '1';
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        
                        $query1 = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1";
                        if ($bill_id) // For invoice report
                        {
                            $query1 .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query1 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query1);

                        if (mysqli_num_rows($sql) > 0) {
                            
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                
                                
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                
                                
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
				$rlt2['Tour Type'] = 'Train';
                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
				$rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        ///Flight SQL 
                        $query2 = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        if ($bill_id) // For invoice report
                        {
                            $query2 .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query2 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query2);

                        if (mysqli_num_rows($sql) > 0) {
                            

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                
                                
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                
                                
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_id = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $rlt2['Booking ID'] = $rlt['booking_id'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
                                $passenger_names = '';
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    $passenger_names .= $rlt3['people_name'] . ", ";
                                }

                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt2['Passengers'] = $passenger_names;
                                $rlt2['Tour Type'] = 'Flight';

                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Journey Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = "NA";
                                
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                

                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        
                        if($data_found_flag){
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                            break;
                        }
            
                
                case '18': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";
                        
                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                                        $passengers .= $rlt4['people_name'] . " (" . $rlt4['people_cid'] . "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                $rlt2['City/Area'] = $rlt['city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                                $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
                                $rlt2['No. of Nights'] = $rlt['days'];
                                $rlt2['Room Type'] = $rlt['assigned_room_type'];

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                                $room_tax_rate = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];
                                $str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                $rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }

                        }
                        break;
                    }       
            }
            if (count($result) > 0) {
            	
                $result = array(
                    'access_token' => $token_id,
                    'BillData' => $result,
                    'bill_reference_no' => $bill_reference_no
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
    
    
    private function getBillReportTentativeRebilled()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        elseif ($user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }

        $bill_type = $this->_request['bill_type'];
        $bill_id = $this->_request['bill_id'];
        $bill_reference_no = "TENTATIVE". str_pad($bill_id, 4, "0", STR_PAD_LEFT);

        $only_tax_on_mgmt_fee = 1;
        $bill_amount = 0;
        $payable_amount = 0;
        $total_tax = 0;
        $tds = 0;
        $count = 0;
        $bill_reference_no = "";
        $data_found_flag = 0;
        try {
            $result = array();
            switch ($bill_type) {
                

                case '1': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];// + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        }
                        break;
                    }
                    
                    
                case '2': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];// + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        }
                        break;
                    }
                    
                    
                case '3': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];// + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        }
                        break;
                    }
                    
                    
                case '4': // Bus
                    {
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update bus_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_code'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
								
                                $rlt2['Passenger'] = $rlt['people_name'];
								$rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                //$rlt2['Reimbursement Tax (On Cancellation)'] = $rlt['tax'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /*$rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                $rlt2['Non Taxable Amount'] = $rlt['total'];
                                if ($rlt['is_cancelled'] == 1) {
                                    $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                    $rlt2['Non Taxable Amount'] = 0;
                                }*/
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                        }
                        
                        $tds = ($bill_amount - $total_tax) * 0.02;
                        $payable_amount = $bill_amount - $tds;
                        
                        $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        
                        break;
                    }
                
                    
                case '5': // Train
                    {
                        $query = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
								$rlt2['Tour Type'] = 'Train';
                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
								$rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                //$rlt2['Reimbursement Tax (On Cancellation)'] = $rlt['tax'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /*$rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                $rlt2['Non Taxable Amount'] = $rlt['total_ex_surcharge'] + $rlt['surcharge'];
                                if ($rlt['is_cancelled'] == 1) {
                                    $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                    $rlt2['Non Taxable Amount'] = $rlt['surcharge'];
                                }*/
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        }
                        break;
                    }

                    
                case '6': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";
                        
                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update hotel_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; //+ $rlt['tax_on_room'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                                        $passengers .= $rlt4['people_name'] . " (" . $rlt4['people_cid'] . "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                $rlt2['City/Area'] = $rlt['city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                                $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
                                $rlt2['No. of Nights'] = $rlt['days'];
                                $rlt2['Room Type'] = $rlt['assigned_room_type'];

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                                $room_tax_rate = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];
                                $str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                $rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        }
                        break;
                    }
                    
                
                case '7': // Flight
                    {
                    
                        $query = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_id = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $rlt2['Booking ID'] = $rlt['booking_id'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
                                $passenger_names = '';
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    $passenger_names .= $rlt3['people_name'] . ", ";
                                }

                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt2['Passengers'] = $passenger_names;

                                $rlt2['Flight Type'] = $rlt['flight_type'];
                                $rlt2['Seat Type'] = $rlt['seat_type'];
                                
				$rlt2['From City'] = $rlt['from_city'];
                                $rlt2['To City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                $rlt2['Trip Type'] = $rlt['trip_type'];
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Flight Name'] = $rlt['flight_name'];
                                $rlt2['Flight Number'] = $rlt['flight_number'];
                                $rlt2['PNR Number'] = $rlt['pnr_number'];
                                $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Cancellation Charge'] = "NA";
                                /*$rlt2['Tax On Cancellation'] = "NA";
                                if ($rlt['is_invoice_cancelled'] == '1') {
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Tax On Cancellation (Reimbursement)'] = $rlt['tax'];
                                }*/
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];

                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        }
                        break;
                    }
            
               
                case '16': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join groups `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];// + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (".$rlt4['people_cid']. "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0':
                                        {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1':
                                        {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2':
                                        {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }else{
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2'){
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    }else{
                                        $rlt2['Days Done'] = "";
                                    }
                                        
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }else{
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        }
                        break;
                    }
                    
                    
                case '17': // Bus Train Flight
                    {
                        //Bus SQL
                        $result = array();
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update bus_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_code'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];			
                                $rlt2['Passenger'] = $rlt['people_name'];
				$rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
                                $rlt2['No. Of Seats'] = '1';
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        
                        $query1 = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1";
                        if ($bill_id) // For invoice report
                        {
                            $query1 .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query1 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query1);

                        if (mysqli_num_rows($sql) > 0) {
                            

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
				$rlt2['Tour Type'] = 'Train';
                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
				$rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        ///Flight SQL 
                        $query2 = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        if ($bill_id) // For invoice report
                        {
                            $query2 .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query2 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query2);

                        if (mysqli_num_rows($sql) > 0) {
                            

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_id = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $rlt2['Booking ID'] = $rlt['booking_id'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
                                $passenger_names = '';
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    $passenger_names .= $rlt3['people_name'] . ", ";
                                }

                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt2['Passengers'] = $passenger_names;

                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Journey Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                $rlt2['Tour Type'] = 'Flight';
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = "NA";
                                
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                

                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        
                        if($data_found_flag){
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                            break;
                        }
                        

                case '18': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join groups `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        
                        if ($bill_id) // For invoice report
                        {
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";
                        
                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];
                                
                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db,"update hotel_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; //+ $rlt['tax_on_room'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                                        $passengers .= $rlt4['people_name'] . " (" . $rlt4['people_cid'] . "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                $rlt2['City/Area'] = $rlt['city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                                $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
                                $rlt2['No. of Nights'] = $rlt['days'];
                                $rlt2['Room Type'] = $rlt['assigned_room_type'];

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                                $room_tax_rate = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];
                                $str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                $rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) 
                                {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'],2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'],2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room']),2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room'],2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            
                            
                            $sql3 = mysqli_query($this->db,"UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
	
                        }
                        break;
                    }
            }
            
            if (count($result) > 0) {
            	
                $result = array(
                    'access_token' => $token_id,
                    'BillData' => $result,
                    'bill_reference_no' => $bill_reference_no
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
    
    private function getAllCodesBilledSpectrally()
    {
        $token_id = $this->_request['access_token'];
        // $employee_id = $this->checkEmployee($token_id);
        $admin_id = $this->_request['admin_id'];
        $user_type = $this->_request['user_type'];

        $is_download = $this->_request['is_download'];
        $show_all = $this->_request['show_all_assessment_codes'];

        try {
            $query = '';

            if($show_all == '1')
				$query = "select * from assessment_codes where has_seperate_billing=1 ORDER BY is_active desc";
            elseif ($user_type == 'cadmin')
                $query = "select * from assessment_codes where admin_id='$admin_id' AND to_date > '2018-12-31' AND where has_seperate_billing=1 ORDER BY is_active desc";
            else
                $query = "select * from assessment_codes where admin_id='$admin_id' AND to_date > '2018-12-31' and is_active = 1 and to_date >= DATE(NOW() AND where has_seperate_billing=1)";
            $sql = mysqli_query($this->db, $query);
            
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Code Description'] = $rlt['code_desc'];
                    $rlt2['Valid From'] = date('Y-m-d', strtotime($rlt['from_date']));
                    $rlt2['Valid Till'] = date('Y-m-d', strtotime($rlt['to_date']));
                    $rlt2['Service From Date'] = date('Y-m-d', strtotime($rlt['service_from_date']));
                    $rlt2['Service To Date'] = date('Y-m-d', strtotime($rlt['service_to_date']));
                    if ($rlt['is_active'] == '1')
                        $rlt2['Status'] = 'Active';
                    else
                        $rlt2['Status'] = 'Deactivated';

                    $rlt2['Created'] = date('Y-m-d', strtotime($rlt['created']));
                    $rlt2['Last Modified'] = date('Y-m-d', strtotime($rlt['modified']));

                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }
                $result2 = array(
                    'access_token' => $token_id,
                    'AssCodes' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result2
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
    
    public function createFinalBill()
    {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $bill_type = $this->_request['bill_type'];
        $billing_entity = $this->_request['billing_entity'];
        $bill_date = $this->_request['bill_date'];
        $po_number = $this->_request['po_number'];
        $po_date = $this->_request['po_date'];
        $admin_id = $this->_request['admin_id'];

        $agenet_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "SELECT b.*, a.billing_name, a.billing_address_line1, a.billing_address_line2, a.billing_address_line3, a.corporate_code FROM tentative_bills `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bill_id'");

        if (mysqli_num_rows($sql) > 0) {
            
            mysqli_query($this->db, "INSERT INTO bills(billing_entity,created_at,po_number,po_date,bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice) "
                . "SELECT '$billing_entity','$bill_date','$po_number','$po_date',bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice FROM tentative_bills WHERE id ='$bill_id'");
            $bill_id1 = (string) mysqli_insert_id($this->db);
            $b_id = intval($bill_id1);
            
            $get_corp_code = "SELECT `corporate_code` FROM `admins` WHERE `id` = '$admin_id'";
            $rlt_get_corp_code1 = mysqli_query($this->db, $get_corp_code);
            $rlt_get_corp_code = mysqli_fetch_array($rlt_get_corp_code1, MYSQLI_ASSOC);
            $corporate_code = $rlt_get_corp_code['corporate_code'];

            $bill_ref_no = $corporate_code . "BILL" . str_pad($b_id, 4, "0", STR_PAD_LEFT);
            $sql_query = "UPDATE bills SET is_tax_invoice = 1, tax_invoice_id = '$b_id', bill_reference_no='$bill_ref_no' WHERE id='$bill_id1'";
            $query = mysqli_query($this->db, $sql_query);
            
            $sql = mysqli_query($this->db, "UPDATE `tentative_bills` SET is_generated_bill=1, generated_bill='$b_id' WHERE id = '$bill_id'");
            
            switch($bill_type)
            {
            	case '16': //Taxi
            	{
            		mysqli_query($this->db, "UPDATE invoice SET status = 4, previous_status = 9, is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$bill_id'");
            		break;
            	}
            	case '17': //Non-Taxi
            	{
            		mysqli_query($this->db, "UPDATE bus_invoice SET status = 4, previous_status = 9, is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$bill_id'");
            		mysqli_query($this->db, "UPDATE train_invoice SET status = 4, previous_status = 9, is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$bill_id'");
            		mysqli_query($this->db, "UPDATE flight_invoice SET status = 4, previous_status = 9, is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$bill_id'");
            		break;
            	}
            	case '18': //Accommodation
            	{
            		mysqli_query($this->db, "UPDATE hotel_invoice SET status = 4, previous_status = 9, is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$bill_id'");
            		break;
            	}
            }

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Success"
            );
            
            $this->response($this->json($success), 200);
        } else {
            $response = array(
                'success' => "0",
                'error' => "Bill Not Found"
            );
            $this->response($this->json($response), 200);
        }
    }
    
}
// Initiiate Library
$api = new Billing();
$api->processApi();