<?php

ignore_user_abort(true);
set_time_limit(0);
ini_set('max_execution_time', 0);
ini_set('memory_limit', '-1');

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

error_reporting(E_ERROR | E_PARSE);
// error_reporting(E_ALL);
require '../pdfcrowd.php';
require_once ('../tcpdf/tcpdf.php');
require '../api2pdf.php';
include "../common.php";
include "../mail_templates.php";
include "../tp_mail_templates.php";
require_once ("../db.php");
include "../FCM.php";
require_once ("../Rest.inc.php");
// require_once ('../phpMailer/class.phpmailer.php');



require_once ('../../../vendor/autoload.php');

use PHPExcel;
use PHPExcel_IOFactory;
use PHPExcel_Writer_Excel2007;


class BILLINGREPORTS extends REST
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
    private function dbConnect() {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db)
            mysqli_select_db($this->db, DB);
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
        $request = isset($_REQUEST['request']) ? $_REQUEST['request'] : 'getbillingdata';
        $func = strtolower(trim(str_replace("/", "", $request)));
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".
    }

    /*
     * function taxivaxi_date_format(string strdate)
     * {
     * return date('d-m-Y H:i', strtotime(strdate));
     * }
     */
    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

    private function input($key, $default = '')
    {
        if (isset($this->_request[$key]) && $this->_request[$key] !== '') return $this->_request[$key];
        if (isset($_REQUEST[$key]) && $_REQUEST[$key] !== '') return $_REQUEST[$key];
        if (php_sapi_name() === 'cli' && isset($_SERVER['argv'])) {
            foreach ($_SERVER['argv'] as $arg) {
                if (strpos($arg, '=') !== false) {
                    list($k, $v) = explode('=', $arg, 2);
                    if ($k === $key && $v !== '') return $v;
                }
            }
        }
        return $default;
    }

    private function finishHttpRequest()
    {
        if (php_sapi_name() === 'cli') return;
        if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); return; }
        @ob_flush(); @flush();
    }

    private function hasServiceRows($result, $service)
    {
        return isset($result[$service]) && is_array($result[$service]) && !empty($result[$service]) && !empty($result[$service][0]['Count']);
    }

    private function agetBillingReport($silent = false)
    {
        $services_billed_arrays = ['6'];
        $from_date_input = $this->input('from_date', '2026-06-01');
        $to_date_input = $this->input('to_date', '2026-06-30');
        $filter_status_type = $this->input('filter_status_type', 'All');
        $from_date = date('Y-m-d 00:00:00', strtotime($from_date_input));
        $to_date = date('Y-m-d 23:59:59', strtotime($to_date_input));
        $todate = date('Y-m-d', strtotime($to_date_input));
        $billing_period = date('Y-m-d', strtotime($from_date)) .' - '. date('Y-m-d', strtotime($to_date));
        $subject = "Billing Report From {$from_date_input} to {$todate}";
        
        $from_date_obj = new DateTime($from_date);
        $to_date_obj = new DateTime($to_date);
        
        // Format the dates to the desired format
        $formatted_from_date = $from_date_obj->format('d M Y');
        $formatted_to_date = $to_date_obj->format('d M Y');
        
        $dashboard_heading = "Billing Period {$formatted_from_date} to {$formatted_to_date}";

        

        try {
            
        
            // $result = array();
            
            $result = ['Flight' => [], 'Hotel' => [],'Train' => [],'Bus' => [],'Cab' => [],'Total' => []];
            $total=array();
            
            
            
            $activeAdminsQuery = "SELECT * from admins where is_active=1";
            $activeAdminsSql = mysqli_query($this->db, $activeAdminsQuery);
            $reference_nos =[];
            while ($adminRow = mysqli_fetch_assoc($activeAdminsSql)) {
                $admin_id = $adminRow['id'];
                $taxivaxi_billing_entity = $adminRow['taxivaxi_billing_entity_id'];
                $email_ids = $adminRow['client_email_ids'];   
                
                $billing_date_basis = $adminRow['billing_date_basis'];
                $hotel_service_date_basis = $adminRow['hotel_service_date_basis'];
                
                $querytaxivaxibilling = "SELECT * from taxivaxi_billing_entities where id=$taxivaxi_billing_entity";
                $sqltaxivaxibilling = mysqli_query($this->db, $querytaxivaxibilling);
                
                $rlttaxivaxi = mysqli_fetch_array($sqltaxivaxibilling, MYSQLI_ASSOC);
                $taxivaxi_billing_state_id = $rlttaxivaxi['billing_state_id'];
                
                    // Active admins loop correctly because outer result variables are not reused below.
                $querybilling = "SELECT * from billing_entities where admin_id=$admin_id";
                $sqlbilling = mysqli_query($this->db, $querybilling);
                while ($rltbilling = mysqli_fetch_assoc($sqlbilling)) {
                    $billing_entity = $rltbilling['id'];
                    $billing_entity_name = $rltbilling['entity_name'];
                    
                    
                    
                    $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,admin_id,billing_entity_id,subject,from_date,to_date, status) 
                    VALUES ('142','$admin_id','$billing_entity','$subject','$from_date','$to_date', 'Report is Being Downloaded')");
            
                    $report_id = 0;
                    if (!mysqli_error($this->db)) {
                        $inserted_id = mysqli_insert_id($this->db);
                        $report_id = $inserted_id;
                    }

                    $result = ['Flight' => [], 'Hotel' => [], 'Train' => [], 'Bus' => [], 'Cab' => [], 'Total' => []];
                    $total = [
                        'Billing Entity' => '',
                        'Flight Count' => 0, 'Flight Charges' => 0,
                        'Hotel Count' => 0, 'Hotel Charges' => 0,
                        'Train Count' => 0, 'Train Charges' => 0,
                        'Bus Count' => 0, 'Bus Charges' => 0,
                        'Cab Count' => 0, 'Cab Charges' => 0,
                        'Total Count' => 0, 'Total Charges' => 0
                    ];

                    $total['Billing Entity'] = $rltbilling['billing_company_name'];
                    
                    $client_billing_state_id = $rltbilling['billing_state_id'];
                       
                    
                      
                            $query = "SELECT b.id,ta.username as created_by,tc.username as assign_by,tar.username `rejected_by`,b.assessment_city, b.tr_no, b.portal_used, b.booking_email,b.cancelled_email,
                            b.reference_no as booking_id, b.reason_of_booking, b.from_city, b.to_city, b.usage_type,
                            b.trip_type, b.seat_type, b.flight_type, b.booking_datetime, b.assessment_code,
                            b.status `booking_status`, b.no_of_stops, b.departure_datetime_taxivaxi, b.preferred_flight, 
                            b.is_invoice, b.no_of_seats, b.status_spoc,b.status_approver,b.status_auth_taxivaxi, 
                            b.auth_accept_time, b.auth_reject_time, b.spoc_cancel_date, b.taxivaxi_accept_time, 
                            b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.departure_date, b.return_date, 
                            b.flight_name, b.flight_number, b.pnr_number, b.ticket_number, g.group_name, g.zone_name,
                            sg.subgroup_name, u.user_name, u.user_cid, i.total, i.is_cancelled `is_invoice_cancelled`, 
                            i.cancellation_charge, i.tax, i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, 
                            i.sub_total, i.is_auto_cleared_by_spoc, i.meal_price, i.total_ex_tax_fees, i.tax_and_fees, 
                            i.gst_k3, i.paid_by_taxivaxi,i.cancellation_paid_by_taxivaxi, bill.bill_reference_no, 
                            DATE(bill.created_at) `bill_date`, fcp.date_change_charges, fcp.seat_charges, 
                            fcp.meal_charges, fcp.extra_baggage_charges, fcp.fast_forward_charges, fcp.vip_service_charges, 
                            fc.date_change_charges `cancel_date_change_charges`,fc.seat_charges `cancel_seat_charges`, 
                            fc.meal_charges `cancel_meal_charges`, fc.extra_baggage_charges `cancel_extra_baggage_charges`, 
                            fc.fast_forward_charges `cancel_fast_forward_charges`, fc.vip_service_charges `cancel_vip_service_charges`, 
                            a.corporate_name, b.billing_entity,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status 
                            FROM flight_bookings `b`
                            INNER JOIN admins `a` ON b.admin_id = a.id 
                            left join users `u` on u.id = b.user_id
                            left join `groups` `g` on b.group_id = g.id
                            left join group_authenticater `ga` on ga.id = g.authenticater_id
                            left join subgroups `sg` on b.subgroup_id = sg.id
                            left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                            left join flight_invoice i on i.booking_id = b.id
                            left join bills `bill` on i.bill_id = bill.id
                            left join flight_charges_paid_by_taxivaxi `fcp` on fcp.booking_id=b.id
                            left join flight_cancellation_paid_by_taxivaxi `fc` on fc.booking_id=b.id
                            left join taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
                            left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                            left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
                            LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
                            where 1 and b.admin_id != '1' and i.status NOT IN (8) and b.is_assign = 1 AND (b.offline_bill_id IS NULL OR b.offline_bill_id = '' OR b.offline_bill_id = '0')";
                            
                            
                           
                
                            if($billing_date_basis == 'service_date'){
                                $query .= " and b.taxivaxi_assign_time between '$from_date' and '$to_date'"; 
                            }else{
                                $query .= " and b.booking_datetime between '$from_date' and '$to_date'"; 
                            }
                
        
                            if ($admin_id != 'all') {
                                $query .= " and b.admin_id = '$admin_id' and b.billing_entity='$billing_entity_name'";
                            }
                            
                            
                
                
                            $query .= " group by b.id order by b.id asc";
                            //  var_dump($query);die;
                            $sql = mysqli_query($this->db, $query);
                            
                            $totalSubTotal = 0;
                            $i =0;
                            if (mysqli_num_rows($sql) > 0) {
                                
                                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                        $i++;
                                    
                                    
                                        $rlt2['Count'] = $i;
                                        $rlt2['Booking ID'] = $rlt['booking_id'];
                                        
                                        $rlt2['Usage Type'] = $rlt['usage_type'];
                                        
                                        $rlt2['Billing Entity'] = $rlt['billing_entity'];
                                        $rlt2['Booking Date'] = $this->asafeDate($rlt['booking_datetime']);
                                        
                                        $rlt2['Trip Type'] = $rlt['trip_type'];
                                        $rlt2['Travel Type'] = $rlt['flight_type'];
                                        
                                        $rlt2['From City'] = $rlt['from_city'];
                                        $rlt2['To City'] = $rlt['to_city'];
                                        $rlt2['Departure Date'] =$this->asafeDate($rlt['departure_date']);
                                        
                                        $rlt2['Assign Date'] = "";
                                        $rlt2['Assign Time'] = "";
                            
                                        $rlt2['Assign Date'] = $this->asafeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
                                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                                
                                        $rlt2['Booking Status'] = $rlt['booking_status'];
                    
                                        if ($rlt['is_invoice_cancelled']) {
                                            $rlt2['Booking Status'] = 'Booking Cancelled';
                                        }else{
                                            $rlt2['Booking Status'] = 'Booking Confirmed';
                                        }
                                        
                                        if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                                            $rlt2['Booking Status'] = 'Billing Data sent for Verification';
                                        if($rlt['bill_status']==1)
                                            $rlt2['Booking Status'] = 'Billing Data Verified';
                                        if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                                            $rlt2['Booking Status'] = 'Billed';
                                        
                                        
                                        $rlt2['SPOC Name'] = $rlt['user_name'];
                                        $rlt2['No Of Users'] = $rlt['no_of_seats'];
                                        
                                        
                                        $passenger_names = '';
                                        $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.people_contact,d.name as designation from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id left join designations d on d.id = p.designation where pb.booking_id = '" . $rlt['id'] . "'");
                        
                                        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                            if($rlt3['designation']){
                                                $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
                                            }else{
                                                $passenger_names .= $rlt3['people_name'] . ", ";
                                            }
                                            
                                        }
                            
                                        $passenger_names = rtrim($passenger_names, ", ");
                                        $rlt2['User Name'] = $passenger_names;
                                        
                                        $rlt2['Train/ Flight/ Bus Name'] = $rlt['flight_name'];
                                        $rlt2['Train/ Flight/ Bus No'] = $rlt['flight_number'];
                                        $rlt2['Seat Type'] = $rlt['seat_type'];
                                        
                                        $rlt2['Ticket Price'] = $rlt['total'];
                                        $rlt2['Cancellation Charge'] = "NA";
                                        if ($rlt['is_invoice_cancelled']) {
                                            $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                        }
                                        
                                        $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                        $rlt2['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
                                        $rlt2['Sub Total'] = $rlt['sub_total'];
                                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                                            $totalSubTotal += $rlt['sub_total'];
                                            array_push($result['Flight'], $rlt2);
                                        }elseif($filter_status_type=='Booking Pending for Billing'){
                                            if($rlt2['Booking Status']!='Billed' && $rlt2['Booking Status']!='Billing Data Verified'){
                                               $totalSubTotal += $rlt['sub_total'];
                                                array_push($result['Flight'], $rlt2);
                                            }
                                        }else{
                                            if($filter_status_type==$rlt2['Booking Status']){
                                                $totalSubTotal += $rlt['sub_total'];
                                                array_push($result['Flight'], $rlt2);
                                            }
                                        }
                                }
                            }
                            
                            
                            $lastRow = array(
                                'Count' => $i,
                                'Booking ID' => '',
                                'Usage Type' => '',
                                'Billing Entity' => '',
                                'Booking Date' => '',
                                'Trip Type' => '',
                                'Travel Type' => '',
                                'From City' => '',
                                'To City' => '',
                                'Departure Date' => '',
                                'Booking Status' => '',
                                'SPOC Name' => '',
                                'No Of Users' => '',
                                'User Name' => '',
                                'Train/ Flight/ Bus Name' => '',
                                'Train/ Flight/ Bus No' => '',
                                'Seat Type' => '',
                                'Ticket Price' => '',
                                'Cancellation Charge' => '',
                                'Management Fee' => '',
                                'GST (@ 18%)' => '',
                                'Sub Total' => $totalSubTotal  
                            );
                        
                            array_push($result['Flight'], $lastRow);
                            $total['Flight Count'] = $i;
                            $total['Flight Charges'] = $totalSubTotal;
                            
                            $query = "SELECT b.id,taa.username `assigned_by`,tar.username `rejected_by`,b.hotel_type, b.booking_email,b.cancelled_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.city, b.tba_update_date, b.taxivaxi_assign_time, "
                            . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type,"
                            . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "
                            . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "
                            . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "
                            . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, DATE(i.created) `invoice_created`, i.seller_voucher, i.hotel_voucher, i.commission_earned, i.sub_total, "
                            . "bills.bill_reference_no, DATE(bills.created_at) `bill_date`, b.billing_entity, a.corporate_name, "
                            . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, "
                            . "b.status `booking_status`, tac.username `created_by`, b.is_prepaid_booking, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status  "
                            . "FROM hotel_bookings `b` "
                            . "INNER JOIN admins `a` ON b.admin_id = a.id "
                            . "LEFT JOIN hotel_invoice `i` on b.id = i.booking_id "
                            . "LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id "
                            . "LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id "
                            . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
                            . "INNER JOIN users `u` on b.user_id = u.id "
                            . "LEFT JOIN bills on bills.id = i.bill_id 
                                LEFT JOIN tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                LEFT JOIN proforma_invoices `pi` ON pi.id = i.pi_id
                                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 "
                            . "WHERE i.status NOT IN (8) and b.admin_id != '1' and b.is_assign = 1 AND i.status != 8 AND (b.offline_bill_id IS NULL OR b.offline_bill_id = '' OR b.offline_bill_id = '0')";
                        
                            if ($admin_id != 'all') {
                                $query .= " AND b.admin_id = '$admin_id' and b.billing_entity='$billing_entity_name'";
                            }
                            
                            
                            if($billing_date_basis == 'service_date'){
                                if($hotel_service_date_basis == 'checkin'){
                                    $query .= " and b.arrival_datetime between '$from_date' and '$to_date'"; 
                                }else{
                                    $query .= " and b.dep_datetime between '$from_date' and '$to_date'"; 
                                }
                            }else{
                                $query .= " and b.booking_date between '$from_date' and '$to_date'"; 
                            }
                        
                            $query .= " group by b.id ORDER BY b.id";
                            $sql = mysqli_query($this->db, $query);
                            $i = 0;
                            $totalSubTotal=0;
                            if (mysqli_num_rows($sql) > 0) {
                                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $i++;
                                $rlt3['Count'] = $i;
                                $rlt3['Booking ID'] = $rlt['reference_no'];
                                $rlt3['Usage Type'] = 'Hotel';
                                $rlt3['Billing Entity'] = $rlt['billing_entity'];
                                $rlt3['Booking Date'] = $this->asafeDate(explode(' ', $rlt['auth_accept_time'])[0]);
                                $rlt3['Trip Type'] = 'NA';
                                $rlt3['Travel Type'] = 'Domestic';
                                $rlt3['City'] = $rlt['city'];
                                
                                $rlt3['Check IN Date'] = $this->asafeDate(explode(' ', $rlt['arrival_datetime'])[0]);
                                $rlt3['Check-Out Date'] = explode(' ', $rlt['dep_datetime'])[0];
                                
                                $rlt3['Assign Date'] = "";
                                $rlt3['Assign Time'] = "";
                    
                                $rlt3['Assign Date'] = $this->asafeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
                                $rlt3['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                                
                                if($rlt['is_cancelled'])
                                    $rlt3['Booking Status'] = 'Booking Cancelled';
                                else
                                    $rlt3['Booking Status'] = 'Booking Confirmed';
                                    
                                if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                                    $rlt3['Booking Status'] = 'Billing Data sent for Verification';
                                if($rlt['bill_status']==1)
                                    $rlt3['Booking Status'] = 'Billing Data Verified';
                                if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                                    $rlt3['Booking Status'] = 'Billed';
                                    
                                $rlt3['SPOC Name'] = $rlt['user_name'];
                                $rlt3['No of Users'] = $rlt['room_occupancy'];
                                
                                $passenger_name ='';
                                
                                $sql_p = mysqli_query($this->db, "SELECT p.*,d.name as designations from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id left join designations d on d.id = p.designation where pb.booking_id = '" . $rlt['id'] . "'  group by p.id");
                                if (mysqli_num_rows($sql_p) > 0) 
                                {
                                    while($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC))
                                    {
                                        if($rlt_p['designations']){
                                            $passenger_name .= $rlt_p['people_name'] . " (" . $rlt_p['designations'] .") ". ", ";
                                        }else{
                                            $passenger_name .= $rlt_p['people_name'] . ", ";
                                        }
                                    }
                                }
                                
                                $rlt3['User Name'] = rtrim($passenger_name, ", ");
                        
                                $rlt3['Hotel Name'] = $rlt['assigned_hotel'];
                                $rlt3['No. of Nights'] = $rlt['days'];
                                $rlt3['Per Night Price'] = round($rlt['total_ex_tax'] / $rlt['days'], 2);
                                
                                $rlt3['Total Room Price'] = $rlt['total_ex_tax'];
                                $rlt3['Tax On Room Price'] = $rlt['tax_on_room'];
                                $rlt3['Cancellation Charge'] = 'NA';
                                if ($rlt['is_cancelled']) {
                                    $rlt3['Cancellation Charge'] = $rlt['cancellation_charge'];
                                }
                                $rlt3['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt3['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt3['Sub Total'] = $rlt['sub_total'];
                                
                                if(empty($filter_status_type) || $filter_status_type == 'All'){
                                    $totalSubTotal +=$rlt['sub_total'];
                                    array_push($result['Hotel'], $rlt3);
                                }elseif($filter_status_type=='Booking Pending for Billing'){
                                            if($rlt3['Booking Status']!='Billed' && $rlt3['Booking Status']!='Billing Data Verified'){
                                               $totalSubTotal +=$rlt['sub_total'];
                                        array_push($result['Hotel'], $rlt3);
                                            }
                                }else{
                                    if($filter_status_type==$rlt3['Booking Status']){
                                        $totalSubTotal +=$rlt['sub_total'];
                                        array_push($result['Hotel'], $rlt3);
                                    }
                                }
                                
                            }  
                            }
                            
                            $lastRow2 = array(
                                'Count' => $i,
                                'Booking ID' => '',
                                'Usage Type' => '',
                                'Billing Entity' => '',
                                'Booking Date' => '',
                                'Trip Type' => '',
                                'Travel Type' => '',
                                'City' => '',
                                'Check IN Date' => '',
                                'Check-Out Date' => '',
                                'Booking Status' => '',
                                'SPOC Name' => '',
                                'No Of Users' => '',
                                'User Name' => '',
                                'Hotel Name' => '',
                                'No. of Nights' => '',
                                'Per Night Price' => '',
                                'Total Room Price' => '',
                                'Tax On Room Price' => '',
                                'Cancellation Charge' => '',
                                'Management Fee' => '',
                                'GST (@ 18%)' => '',
                                'Sub Total' => $totalSubTotal  
                            );
                        
                            array_push($result['Hotel'], $lastRow2);
                            $total['Hotel Count'] = $i;
                            $total['Hotel Charges'] = $totalSubTotal;
                            
                            
                             $query = "SELECT b.id,ta.username `assigned_by`,tar.username `rejected_by`,b.reference_no, b.from_city, b.to_city, b.pickup_datetime_taxivaxi, b.no_of_seats, "
                                    . "b.boarding_point_taxivaxi, b.booking_datetime, b.train_number, b.train_name,b.taxivaxi_assign_time, "
                                    . "b.pnr_number, b.coach_type_allocated, b.quota, b.tr_no, b.assessment_code, u.user_name, "
                                    . "i.vendor_gst_id,i.status as train_invoice_status, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,"
                                    . "i.total_ex_tax, i.total_ex_surcharge, i.surcharge, i.total, i.taxivaxi_charge, "
                                    . "i.taxivaxi_tax_charge, i.sub_total, i.created `invoice_created`, i.is_cancelled, "
                                    . "i.cancellation_charge, b.billing_entity, a.corporate_name, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status "
                                    . "from train_bookings `b` "
                                    . "INNER JOIN admins `a` ON b.admin_id = a.id "
                                    . "inner join users `u` on b.user_id = u.id "
                                    . "left join taxivaxi_admins `ta` on b.last_assign_by = ta.id "
                                    . "left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
                                    . "inner join train_invoice `i` on b.invoice_id = i.id 
                                        left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                        left join proforma_invoices `pi` ON pi.id = i.pi_id
                                        LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 "
                                    . "where 1 and i.status NOT IN (8) and b.admin_id != '1' and b.is_assign = 1 AND (b.offline_bill_id IS NULL OR b.offline_bill_id = '' OR b.offline_bill_id = '0')";
                    
                            if ($admin_id != 'all') {
                                $query .= " and b.admin_id = '$admin_id' and b.billing_entity='$billing_entity_name'";
                            }
                            
                            if($billing_date_basis == 'service_date'){
                                $query .= " and b.taxivaxi_assign_time between '$from_date' and '$to_date'"; 
                            }else{
                                $query .= " and b.booking_datetime between '$from_date' and '$to_date'"; 
                            }
                            
                            $query .= " group by b.id ORDER BY b.id";
                            
                            // $response = array(
                            //     'success' => "1",
                            //     'message' => $query
                            // );
                            // $this->response($this->json($response), 200);
                    
                            $sql = mysqli_query($this->db, $query);
                            $i=0;
                            $totalSubTotal=0;
                            if (mysqli_num_rows($sql) > 0) {
                                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $i++;
                                $rlt4['Count'] = $i;
                                $rlt4['Booking ID'] = $rlt['reference_no'];
                                
                                $rlt4['Usage Type'] = 'Train';
                                
                                $rlt4['Billing Entity'] = $rlt['billing_entity'];
                                $rlt4['Booking Date'] = $this->asafeDate($rlt['booking_datetime']);
                                
                                $rlt4['Trip Type'] = 'One Way';
                                $rlt4['Travel Type'] = 'Domestic';
                                
                                $rlt4['From City'] = $rlt['from_city'];
                                $rlt4['To City'] = $rlt['to_city'];
                                $rlt4['Departure Date'] =$this->asafeDate($rlt['pickup_datetime_taxivaxi']);
                                
                                $rlt4['Assign Date'] = "";
                                $rlt4['Assign Time'] = "";
                    
                                $rlt4['Assign Date'] = $this->asafeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
                                $rlt4['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                                
                                if ($rlt['is_cancelled']) {
                                    $rlt4['Booking Status'] = 'Booking Cancelled';
                                }else{
                                    $rlt4['Booking Status'] = 'Booking Confirmed';
                                }
                                
                                if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                                    $rlt4['Booking Status'] = 'Billing Data sent for Verification';
                                if($rlt['bill_status']==1)
                                    $rlt4['Booking Status'] = 'Billing Data Verified';
                                if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                                    $rlt4['Booking Status'] = 'Billed';
                                    
                                $rlt4['SPOC Name'] = $rlt['user_name'];
                                $rlt4['No Of Users'] = $rlt['no_of_seats'];
                                
                                $passenger_names = '';
                                
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.people_contact,d.name as designation from people_train_bookings `pb` left join people `p` on pb.people_id = p.id left join designations d on d.id = p.designation where pb.booking_id = '" . $rlt['id'] . "'");
                    
                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                    
                                    if($rlt3['designation']){
                                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
                                    }else{
                                        $passenger_names .= $rlt3['people_name'] . ", ";
                                    }
                                    
                                }
                
                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt4['User Name'] = $passenger_names;
                        
                                $rlt4['Train/ Flight/ Bus Name'] = $rlt['train_name'];
                                $rlt4['Quota Used'] = $rlt['quota'];
                                $rlt4['Seat Type'] = $rlt['coach_type_allocated'];
                                
                                $surcharge = $rlt['surcharge'];
                                $rlt4['Total Price'] = $rlt['total'];
                                $rlt4['Cancellation Charge'] = 'NA';
                                if ($rlt['is_cancelled']) {
                                    $rlt4['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt4['Total Price'] = $rlt['cancellation_charge'] + $surcharge;
                                }
                                $rlt4['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt4['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt4['Sub Total'] = $rlt['sub_total'];
                                
                                if(empty($filter_status_type) || $filter_status_type == 'All'){
                                    $totalSubTotal +=$rlt['sub_total'];
                                    array_push($result['Train'], $rlt4);
                                }elseif($filter_status_type=='Booking Pending for Billing'){
                                            if($rlt4['Booking Status']!='Billed' && $rlt4['Booking Status']!='Billing Data Verified'){
                                               $totalSubTotal +=$rlt['sub_total'];
                                        array_push($result['Train'], $rlt4); 
                                            }
                                }else{
                                    if($filter_status_type==$rlt4['Booking Status']){
                                        $totalSubTotal +=$rlt['sub_total'];
                                        array_push($result['Train'], $rlt4);
                                    }
                                }
                                
                            } 
                            }
                            
                            $lastRow3 = array(
                                'Count' => $i,
                                'Booking ID' => '',
                                'Usage Type' => '',
                                'Billing Entity' => '',
                                'Booking Date' => '',
                                'Trip Type' => '',
                                'Travel Type' => '',
                                'From City' => '',
                                'To City' => '',
                                'Departure Date' => '',
                                'Booking Status' => '',
                                'SPOC Name' => '',
                                'No Of Users' => '',
                                'User Name' => '',
                                'Train/ Flight/ Bus Name' => '',
                                'Quota Used' => '',
                                'Seat Type' => '',
                                'Total Price' => '',
                                'Cancellation Charge' => '',
                                'Management Fee' => '',
                                'GST (@ 18%)' => '',
                                'Sub Total' => $totalSubTotal  
                            );
                        
                            array_push($result['Train'], $lastRow3);
                            
                            $total['Train Count'] = $i;
                            $total['Train Charges'] = $totalSubTotal;
                            
                            
                            $query = "SELECT b.id, b.reference_no,ta.username as assigned_by,tar.username `rejected_by`, b.pickup_city, b.drop_city, b.booking_datetime, "
                                    . "b.pickup_datetime_taxivaxi, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, "
                                    . "b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.no_of_seats,b.taxivaxi_assign_time,  "
                                    . "b.assessment_code, u.user_name, i.vendor_gst_id, "
                                    . "i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, "
                                    . "i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, "
                                    . "i.operator_commission, i.operator_commission_is_percent, i.created `invoice_created`,"
                                    . "i.is_cancelled, i.cancellation_charge, a.corporate_name, b.billing_entity, "
                                    . "bills.bill_reference_no, bills.created_at `bill_date`, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status "
                                    . "FROM bus_bookings `b` "
                                    . "INNER JOIN admins `a` ON b.admin_id = a.id "
                                    . "INNER JOIN users `u` on u.id = b.user_id "
                                    . "LEFT JOIN bus_invoice `i` on b.invoice_id = i.id 
                                        left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                        left join proforma_invoices `pi` ON pi.id = i.pi_id "
                                    . "LEFT JOIN bills ON bills.id = i.bill_id "
                                    . "LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id "
                                    . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
                                     LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 "
                                    . "WHERE i.status NOT IN (8) and b.admin_id != '1' and b.is_assign = 1 AND (b.offline_bill_id IS NULL OR b.offline_bill_id = '' OR b.offline_bill_id = '0')";
                    
                            if ($admin_id != 'all') {
                                $query .= " and b.admin_id = '$admin_id' and b.billing_entity='$billing_entity_name'";
                            }
                            
                            if($billing_date_basis == 'service_date'){
                                $query .= " and b.taxivaxi_assign_time between '$from_date' and '$to_date'"; 
                            }else{
                                $query .= " and b.booking_datetime between '$from_date' and '$to_date'"; 
                            }
                            
                            $query .= " group by b.id ORDER BY b.id";
                            
                            $sql = mysqli_query($this->db, $query);
                            $i=0;
                            $totalSubTotal=0;
                            if (mysqli_num_rows($sql) > 0) {
                                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $i++;
                                $rlt5['Count'] = $i;
                                $rlt5['Booking ID'] = $rlt['reference_no'];
                                $rlt5['Usage Type'] = 'Bus';
                                $rlt5['Billing Entity'] = $rlt['billing_entity'];
                                $rlt5['Booking Date'] = $this->asafeDate($rlt['booking_datetime']);
                                $rlt5['Assign Date'] = "";
                                $rlt5['Assign Time'] = "";
                    
                                $rlt5['Assign Date'] = $this->asafeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
                                $rlt5['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                                
                                $rlt5['Trip Type'] = 'One Way';
                                $rlt5['Travel Type'] ='Domestic';
                                
                                $rlt5['From City'] = mysqli_escape_string($this->db, $rlt['pickup_city']);
                                $rlt5['To City'] = mysqli_escape_string($this->db, $rlt['drop_city']);
                                $rlt5['Departure Date'] = $this->asafeDate($rlt['pickup_datetime_taxivaxi']);
                                if ($rlt['is_cancelled']) {
                                    $rlt5['Booking Status'] = 'Booking Cancelled';
                                }else{
                                    $rlt5['Booking Status'] = 'Booking Confirmed';
                                }
                                
                                if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                                    $rlt5['Booking Status'] = 'Billing Data sent for Verification';
                                if($rlt['bill_status']==1)
                                    $rlt5['Booking Status'] = 'Billing Data Verified';
                                if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                                    $rlt5['Booking Status'] = 'Billed';
                                    
                                $rlt5['SPOC Name'] = $rlt['user_name'];
                                $rlt5['No Of Users'] = $rlt['no_of_seats'];
                                
                                $passenger_names = '';
                                
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.people_contact,d.name as designation from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id left join designations d on d.id = p.designation where pb.booking_id = '" . $rlt['id'] . "'");
                
                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    if($rlt3['designation']){
                                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
                                    }else{
                                        $passenger_names .= $rlt3['people_name'] . ", ";
                                    }
                                    
                                }
                    
                                $passenger_names = rtrim($passenger_names, ", ");
                                
                                $rlt5['User Name'] = $passenger_names;
                                $rlt5['Train/ Flight/ Bus Name'] = mysqli_escape_string($this->db, $rlt['operator_name']);;
                                $rlt5['Train/ Flight/ Bus No'] =  mysqli_escape_string($this->db, $rlt['ticket_number']);
                                $rlt5['Seat Type'] = $rlt['bus_type_allocated'];
                                
                                $rlt5['Ticket Price'] = $rlt['total'];
                                $rlt5['Cancellation Charge'] = 'NA';
                                if ($rlt['is_cancelled']) {
                                    $rlt5['Cancellation Charge'] = $rlt['cancellation_charge'];
                                }
                                $rlt5['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt5['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt5['Sub Total'] = $rlt['sub_total'];
                        
                                if(empty($filter_status_type) || $filter_status_type == 'All'){
                                    $totalSubTotal +=$rlt['sub_total'];
                                    array_push($result['Bus'], $rlt5);
                                }elseif($filter_status_type=='Booking Pending for Billing'){
                                            if($rlt5['Booking Status']!='Billed' && $rlt5['Booking Status']!='Billing Data Verified'){
                                                $totalSubTotal +=$rlt['sub_total'];
                                                array_push($result['Bus'], $rlt5);
                                            }
                                }else{
                                    if($filter_status_type==$rlt5['Booking Status']){
                                        $totalSubTotal +=$rlt['sub_total'];
                                        array_push($result['Bus'], $rlt5);
                                    }
                                }
                            }  
                            }
                            
                            $lastRow4 = array(
                                'Count' => $i,
                                'Booking ID' => '',
                                'Usage Type' => '',
                                'Billing Entity' => '',
                                'Booking Date' => '',
                                'Trip Type' => '',
                                'Travel Type' => '',
                                'From City' => '',
                                'To City' => '',
                                'Departure Date' => '',
                                'Booking Status' => '',
                                'SPOC Name' => '',
                                'No Of Users' => '',
                                'User Name' => '',
                                'Train/ Flight/ Bus Name' => '',
                                'Train/ Flight/ Bus No' => '',
                                'Seat Type' => '',
                                'Ticket Price' => '',
                                'Cancellation Charge' => '',
                                'Management Fee' => '',
                                'GST (@ 18%)' => '',
                                'Sub Total' => $totalSubTotal  
                            );
                        
                            array_push($result['Bus'], $lastRow4);
                            
                            $total['Bus Count'] = $i;
                            
                            $total['Bus Charges'] = $totalSubTotal;
                            
                            $query = "SELECT b.assessment_city, b.id, b.booking_email,b.cancelled_email, b.booking_type, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, 
                    			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
                    			g.group_name,sg.subgroup_name,u.user_name,u.user_cid, i.status, b.extra_driver_allowance, a.corporate_name, 
                    			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,
                                            i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,
                                            i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,
                                            i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
                                            i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`, 
                                            DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`,
                                             oi.total_ex_tax `vendor_total_ex_tax`, oi.extras `vendor_extras`, oi.tax `vendor_tax`, 
                                tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`, s.name `state_name`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status 
                    			from user_bookings `ub`
                    			inner join bookings `b` on ub.booking_id = b.id
                                            inner join admins `a` on a.id = b.admin_id
                    			left join cities `c` on c.id = b.city_id  
                                left join states `s` on s.id = c.state_id
                    			left join taxi_types `tt` on b.taxi_type_id = tt.id
                    			left join rates `r` on b.rate_id = r.id
                    			left join users `u` on u.id = ub.user_id
                    			left join subgroups `sg` on b.subgroup_id = sg.id
                    			left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
                    			left join `groups` `g` on b.group_id = g.id
                    			left join group_authenticater `ga` on g.authenticater_id = ga.id 
                                left join invoice `i` on i.booking_id = b.id
                                left join operator_invoices `oi` on oi.booking_id = b.id
                    			left join bills `bill` on i.bill_id = bill.id 
                                left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
                                left join proforma_invoices `pi` ON pi.id = i.pi_id 
                                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
                    			where 1 and i.status NOT IN (8) and b.admin_id != '1' and b.is_assign = 1 AND (b.offline_bill_id IS NULL OR b.offline_bill_id = '' OR b.offline_bill_id = '0')";
                    			
                                if($admin_id != 'all')
                                    $query .= " and b.admin_id = '$admin_id' and b.billing_entity='$billing_entity_name'";
                    
                                if($billing_date_basis == 'service_date'){
                                    $query .= " and b.pickup_datetime between '$from_date' and '$to_date'"; 
                                }else{
                                    $query .= " and b.booking_datetime between '$from_date' and '$to_date'"; 
                                }
                            
                                $query .= " group by b.id order by b.id asc";
                            $sql = mysqli_query($this->db, $query);
                            $i=0;
                            $totalSubTotal=0;
                            if (mysqli_num_rows($sql) > 0) {
                                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $i++;
                                $rlt6['Count'] = $i;
                                $rlt6['Booking ID'] = $rlt['booking_id'];
                                $rlt6['Usage Type'] = 'Cab';
                                $rlt6['Billing Entity'] = $rlt['billing_entity'];
                                $rlt6['Booking Date'] = $this->asafeDate($rlt['booking_date']);
                                $rlt6['Trip Type/ Package Name'] =$rlt['package_name'];
                                
                                $rlt6['Travel Type'] = 'NA';
                               
                                switch($rlt['tour_type'])
                            	{
                            		case '0':
                            		{
                            			$rlt6['Travel Type'] = 'Radio';
                            			break;
                            		}
                            		case '1':
                            		{
                            			$rlt6['Travel Type'] = 'Local';
                            			break;
                            		}
                            		case '2':
                            		{
                            			$rlt6['Travel Type'] = 'Outstation';
                            			break;
                            		}
                            	}
                            	
                                $rlt6['City'] = $rlt['city'];
                                
                            	$pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $rlt6['Departure Date'] = $this->asafeDate($pickup_date);
                                // $rlt6['Booking Status'] = 'Booking Confirmed';
                                
                                 if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2'){
                                    $rlt6['Booking Status'] = 'Booking Cancelled';
                                }else{
                                    $rlt6['Booking Status'] = 'Booking Confirmed';
                                }
                                
                                if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                                    $rlt6['Booking Status'] = 'Billing Data sent for Verification';
                                if($rlt['bill_status']==1)
                                    $rlt6['Booking Status'] = 'Billing Data Verified';
                                if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                                    $rlt6['Booking Status'] = 'Billed';
                                
                                $rlt6['SPOC Name'] = $rlt['user_name'];
                                $rlt6['No. Of Users'] = $rlt['no_of_seats'];
                                $rlt6['Vehicle Type'] = $rlt['taxi_type'];
                                
                                $passenger_names = '';
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid,d.name as designation from people_bookings `pb` left join people `p` on pb.people_id = p.id left join designations d on d.id = p.designation where pb.booking_id = '" . $rlt['id'] . "'");
            
                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    if($rlt3['designation']){
                                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
                                    }else{
                                        $passenger_names .= $rlt3['people_name'] . ", ";
                                    }
                                    // $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
                                }
            
                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt6['User Name'] = $passenger_names;
                                
                                
                                $rlt6['Pickup Location'] = $rlt['pickup_location'];
                                $rlt6['Actual Pickup Date'] = 'NA';
                                $rlt6['Actual Pickup Time'] = 'NA';
                                $rlt6['Drop Date'] = '';
                                $rlt6['Drop Time'] = '';
                                
                                if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {
                                    $rlt6['Actual Pickup Date'] = $this->asafeDate($rlt['pickup_date']);
                                    $rlt6['Actual Pickup Time'] = $rlt['pickup_time'];
                                    $rlt6['Drop Date'] = $this->asafeDate($rlt['drop_date']);
                                    $rlt6['Drop Time'] = $rlt['drop_time'];
                                }
                                
                                
                                $rlt6['Assign Date'] = "";
                                $rlt6['Assign Time'] = "";
                    
                                $rlt6['Assign Date'] = $this->asafeDate(explode(' ', $rlt['assign_date'])[0]);
                                $rlt6['Assign Time'] = explode(' ', $rlt['assign_date'])[1];
                    
                                $rlt6['Hours/Days Done'] = "";
                                $rlt6['Allowed Hours'] = "";
                                $rlt6['Extra Hours'] = "";
                                $rlt6['Rate per Hour'] = "";
                                
                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    $rlt6['Hours/Days Done'] = $rlt['hours_done'];
                                    $rlt6['Allowed Hours'] = $rlt['allowed_hrs'];
                                    $rlt6['Extra Hours'] = $rlt['extra_hours'];
                                    $rlt6['Rate per Hour'] = $rlt['hour_rate'];
                                    
                                }
                                
                                $rlt6['Start KM'] = $rlt['start_km'];
                                $rlt6['End KM'] = $rlt['end_km'];
                            
                                $rlt6['Kms Done'] = '';
                                $rlt6['Allowed Kms'] = '';
                                $rlt6['Extra Kms'] = '';
                                $rlt6['Rate Per Km'] = '';
                                $rlt6['Base Price'] = "";
                                
                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    $rlt6['Kms Done'] = $rlt['kms_done'];
                                    $rlt6['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt6['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt6['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt6['Base Price'] = $rlt['base_rate'];
                                }
                                
                                $rlt6['Extra Hour Charge'] = "";
                                $rlt6['Extra Km Charge'] = "";
                                
                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    $rlt6['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    $rlt6['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                }
                                
                                
                                $driver_charge_per_day = $rlt['rate_night_rate'];
                                $extra_driver_charge = 0; 
                                $regular_driver_charge = 0;
                                $regular_driver_charge = $driver_charge_per_day * $rlt['hours_done'];
                                
                                if($rlt['extra_driver_allowance'] > 0)
                                {
                                    $extra_driver_charge_per_day = $rlt['extra_driver_allowance'] - $driver_charge_per_day;
                                    $extra_driver_charge = $extra_driver_charge_per_day * $rlt['hours_done'];
                                }
                                else
                                {
                                    $regular_driver_charge = $rlt['driver'];
                                    $extra_driver_charge = '0';
                                }
                                
                                
                                $rlt6['Regular Driver Charge'] = $regular_driver_charge;
                                $rlt6['Extra Driver Allowance'] = $extra_driver_charge;
                                $rlt6['Sub Total'] = $rlt['sub_total'];
                                
                                $rlt6['Other Extras (Toll, Parking, etc.)'] = "";
                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    $rlt6['Other Extras (Toll, Parking, etc.)'] = $rlt['extras'];
                                }
                                
                                // $rlt6['Total Base Amount'] = $rlt['sub_total'] + $rlt['extras'];
                                $rlt6['Total Base Amount'] = $rlt['base_rate'] + $rlt['extra_hours_charge'] + $rlt['extra_kms_charge'] + $regular_driver_charge + $extra_driver_charge + $rlt['extras'];
                                $rlt6['GST'] = $rlt['taxivaxi_tax_charge'] + $rlt['tax'];
                                // $rlt6['Total Amount'] = $rlt['sub_total'] + $rlt['extras'] + $rlt['taxivaxi_tax_charge'] + $rlt['tax'];
                                $rlt6['Total Amount'] = $rlt6['Total Base Amount'] + $rlt['taxivaxi_tax_charge'] + $rlt['tax'];
                                
                                if(empty($filter_status_type) || $filter_status_type=='All'){
                                     $totalSubTotal += $rlt6['Total Amount'];
                                    array_push($result['Cab'], $rlt6);
                                }else{
                                    if($filter_status_type==$rlt6['Booking Status']){
                                         $totalSubTotal += $rlt6['Total Amount'];
                                        array_push($result['Cab'], $rlt6);
                                    }
                                }
                            }  
                            }
                            
                            $lastRow5 = array(
                                'Count' => $i,
                                'Booking ID' => '',
                                'Usage Type' => '',
                                'Billing Entity' => '',
                                'Booking Date' => '',
                                'Trip Type/ Package Name' => '',
                                'Travel Type' => '',
                                'City' =>'',
                                'Departure Date' => '',
                                'Booking Status' => '',
                                'SPOC Name' => '',
                                'No Of Users' => '',
                                'User Name' => '',
                                'Pickup Location' => '',
                                'Actual Pickup Date' => '',
                                'Actual Pickup Time' => '',
                                'Drop Date' => '',
                                'Drop Time' => '',
                                'Hours/Days Done' => '',
                                'Allowed Hours' => '',
                                'Extra Hours' => '',
                                'Rate per Hour' => '',
                                'Start KM' => '',
                                'End KM' => '',
                                'Kms Done' => '',
                                'Allowed Kms' => '',
                                'Extra Kms' => '',
                                'Rate Per Km' => '',
                                'Base Price' => '',
                                'Extra Hour Charge' => '',
                                'Extra Km Charge' => '',
                                'Regular Driver Charge' => '',
                                'Extra Driver Allowance' => '',
                                'Sub Total' => '',
                                'Other Extras (Toll, Parking, etc.)' => '',
                                'Total Base Amount' => '',
                                'GST' => '',
                                'Total Amount' => $totalSubTotal  
                            );
                        
                            array_push($result['Cab'], $lastRow5);
                            
                            $total['Cab Count'] = $i;
                            $total['Cab Charges'] = $totalSubTotal;


                    
                    $total['Total Count'] = $total['Flight Count'] + $total['Hotel Count'] + $total['Train Count'] + $total['Bus Count'] + $total['Cab Count'];
                    $total['Total Charges'] = $total['Flight Charges'] + $total['Hotel Charges'] + $total['Train Charges'] + $total['Bus Charges'] + $total['Cab Charges'];
                    
                        
                    array_push($result['Total'], $total);
                    
                    $services_billed_array =[];
                
                    if (!$this->hasServiceRows($result, 'Hotel')) {
                        unset($result['Hotel']);
                    }else{
                        $services_billed_array[] = 18;
                    }
                    
                    if (!$this->hasServiceRows($result, 'Train')) {
                        unset($result['Train']);
                    }else{
                        $services_billed_array[] = 4;
                    }
                    
                    if (!$this->hasServiceRows($result, 'Cab')) {
                        unset($result['Cab']);
                    }else{
                        $services_billed_array[] = 16;
                    }
                    
                    if (!$this->hasServiceRows($result, 'Bus')) {
                        unset($result['Bus']);
                    }else{
                        $services_billed_array[] = 3;
                    }
                    
                    if (!$this->hasServiceRows($result, 'Flight')) {
                        unset($result['Flight']);
                    }else{
                        $services_billed_array[] = 7;
                    }
                    
                    if (empty($result['Total']) || empty($result['Total'][0]['Total Count'])) {
                        unset($result['Total']);
                    }
                   
                    
                    
                    if (count($result) > 0) {
                        $booking_type = 'billing_format_' . $admin_id . '_BE_' . $billing_entity;

                        $res = $this->agenerateBillingXlsxResponse(142,$result,$from_date,$todate,$booking_type,$dashboard_heading);
            
                        mysqli_query($this->db, "UPDATE reports SET admin_id ='$admin_id',status = 'Report Generated by System', generate_csv = '$res' WHERE id = '$report_id'");
            
                        $taxivaxi_admin_id = 142;
                        $company_id = $admin_id;
                        
                        $details = $this->input('details', '');
                        
                        $comment = $this->input('comment', 'System generated');
                        
                        $services_billed = '';
                        foreach($services_billed_array as $service_id)
                        {
                            $services_billed .= $service_id.",";
                        }
                        $services_billed = rtrim($services_billed,",");
                
                        $bill_data = $res;
                        // $data_array = $this->_request['data_array'];
                        $failed_bookings = [];
                        // if (isset($this->_request['data_array'])) {
                        //     $data_array = json_decode($this->_request['data_array'], true);
                        // }
                        
                        // $taxivaxi_billing_state_id = $rlttaxivaxi['billing_state_id'];
                        // $client_billing_state_id = $rltbilling['billing_state_id'];
                        
                        try 
                        {
                            $query = "INSERT INTO bills_offline (taxivaxi_billing_entity, admin_id, billing_entity_id, services_billed, 
                            bill_data,comment,created_by,email_ids,billing_period,system_generated)
                            VALUES ('$taxivaxi_billing_entity', '$company_id', '$billing_entity', '$services_billed',
                            '$bill_data','$comment','$taxivaxi_admin_id','$email_ids','$billing_period','1')";
                               
                            
                            mysqli_query($this->db, $query);
                            
                            
                            if (!mysqli_error($this->db)) {
                                $inserted_id = mysqli_insert_id($this->db);
                
                                $cq = mysqli_query($this->db, "SELECT corporate_code FROM admins where id='$company_id'");
                                $cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);
                                $corporate_code = $cqr['corporate_code'];
                
                                $inserted_id_padded = str_pad($inserted_id, 5, '0', STR_PAD_LEFT);
                    
                                
                                $reference_no = "TV" . $corporate_code . $inserted_id_padded;
                                
                                $reference_nos[] =$reference_no;
                               
                                $gst_percentage = 18;
                                if($taxivaxi_billing_state_id == $client_billing_state_id){
                                    $cgst_percentage = 9;
                                    $sgst_percentage = 9;
                                    $igst_percentage = 0;
                                }else{
                                    $cgst_percentage = 0;
                                    $sgst_percentage = 0;
                                    $igst_percentage = 18;
                                }
                                
                                $reimbursement_amounts =0;
                                $basic_values =0;
                                $bill_amounts =0;
                                $total_taxes =0;
                                $cgst_taxes =0;
                                $sgst_taxes =0;
                                $igst_taxes =0;
                                
                                $data_array=[];
                                $data_array['Flight']=[];
                                $data_array['Hotel']=[];
                                $data_array['Cab']=[];
                                $data_array['Bus']=[];
                                $data_array['Train']=[];

                                $flight_no_of_bookings = $flight_gst = $flight_basic_value = $flight_reimbursement_amount = $flight_cgst_tax = $flight_sgst_tax = $flight_igst_tax = $flight_bill_amount = $flight_sub_total = 0;
                                $hotel_no_of_bookings = $hotel_gst = $hotel_basic_value = $hotel_reimbursement_amount = $hotel_cgst_tax = $hotel_sgst_tax = $hotel_igst_tax = $hotel_bill_amount = $hotel_sub_total = 0;
                                $train_no_of_bookings = $train_gst = $train_basic_value = $train_reimbursement_amount = $train_cgst_tax = $train_sgst_tax = $train_igst_tax = $train_bill_amount = $train_sub_total = 0;
                                $bus_no_of_bookings = $bus_gst = $bus_basic_value = $bus_reimbursement_amount = $bus_cgst_tax = $bus_sgst_tax = $bus_igst_tax = $bus_bill_amount = $bus_sub_total = 0;
                                $cab_no_of_bookings = $cab_gst = $cab_basic_value = $cab_reimbursement_amount = $cab_cgst_tax = $cab_sgst_tax = $cab_igst_tax = $cab_bill_amount = $cab_sub_total = 0;
                                
                                
                                if($this->hasServiceRows($result, 'Flight')){
                                
                                    foreach($result["Flight"] as $flight){
                                        if (empty($flight['Booking ID'])) { continue; }
                                        $flight_booking_id = $flight['Booking ID'];
                                        // var_dump($flight);die;
                                        $data_array['Flight'][] = $flight['Booking ID'];
                                        $flight_no_of_bookings++;
                                        $flight_gst += $flight["GST (@ 18%)"];
                                        $flight_subject = "Flight Service";
                                        $flight_basic_value +=$flight["Management Fee"];
                                        $flight_reimbursement_amount +=$flight["Ticket Price"];
                                        
                                        mysqli_query($this->db,"UPDATE flight_bookings SET offline_bill_id='$inserted_id' WHERE reference_no='$flight_booking_id'"); 
                                    }
                                    
                                    if($taxivaxi_billing_state_id == $client_billing_state_id){
                                        $flight_cgst_tax = $flight_gst/2;
                                        $flight_sgst_tax = $flight_gst/2;
                                        $flight_igst_tax = 0;
                                    }else{
                                        $flight_cgst_tax = 0;
                                        $flight_sgst_tax = 0;
                                        $flight_igst_tax = $flight_gst;
                                    }
                                    
                                    $flight_bill_amount = $flight_reimbursement_amount + $flight_basic_value + $flight_gst;
                                    $flight_sub_total = $flight_bill_amount - $flight_cgst_tax - $flight_sgst_tax - $flight_igst_tax;
                                    
                                    $query = "INSERT INTO bills_offline_services (bill_offline_id, service_type, no_of_bookings, reimbursement_amount, 
                                        	taxable_amount, cgst_amount, sgst_amount, igst_amount,total_amount,sub_total,billing_period,gst_tax,cgst_tax,sgst_tax,igst_tax,subject)
                                        VALUES ('$inserted_id', '7', '$flight_no_of_bookings', '$flight_reimbursement_amount',
                                        '$flight_basic_value', '$flight_cgst_tax','$flight_sgst_tax', '$flight_igst_tax', '$flight_bill_amount','$flight_sub_total','$billing_period','$gst_percentage','$cgst_percentage','$sgst_percentage','$igst_percentage','$flight_subject')";
                                        
                                    mysqli_query($this->db, $query);
                                    
                                }
                                
                                
                                if($this->hasServiceRows($result, 'Hotel')){
                                
                                    foreach($result["Hotel"] as $hotel){
                                        if (empty($hotel['Booking ID'])) { continue; }
                                        $hotel_booking_id = $hotel['Booking ID'];
                                        // var_dump($hotel);die;
                                        $data_array['Hotel'][] = $hotel['Booking ID'];
                                        $hotel_no_of_bookings++;
                                        $hotel_gst += $hotel["GST (@ 18%)"] + $hotel["Tax On Room Price"] ;
                                        $hotel_subject = "Accomodation Service";
                                        $hotel_basic_value += ($hotel["Management Fee"] + $hotel["Total Room Price"]);
                                        $hotel_reimbursement_amount += 0;
                                        
                                        mysqli_query($this->db,"UPDATE hotel_bookings SET offline_bill_id='$inserted_id' WHERE reference_no='$hotel_booking_id'"); 
                                    }
                                    
                                    if($taxivaxi_billing_state_id == $client_billing_state_id){
                                        $hotel_cgst_tax = $hotel_gst/2;
                                        $hotel_sgst_tax = $hotel_gst/2;
                                        $hotel_igst_tax = 0;
                                    }else{
                                        $hotel_cgst_tax = 0;
                                        $hotel_sgst_tax = 0;
                                        $hotel_igst_tax = $hotel_gst;
                                    }
                                    
                                    $hotel_bill_amount = $hotel_reimbursement_amount + $hotel_basic_value + $hotel_gst;
                                    $hotel_sub_total = $hotel_bill_amount - $hotel_cgst_tax - $hotel_sgst_tax - $hotel_igst_tax;
                                    
                                    $query = "INSERT INTO bills_offline_services (bill_offline_id, service_type, no_of_bookings, reimbursement_amount, 
                                        	taxable_amount, cgst_amount, sgst_amount, igst_amount,total_amount,sub_total,billing_period,gst_tax,cgst_tax,sgst_tax,igst_tax,subject)
                                        VALUES ('$inserted_id', '18', '$hotel_no_of_bookings', '$hotel_reimbursement_amount',
                                        '$hotel_basic_value', '$hotel_cgst_tax','$hotel_sgst_tax', '$hotel_igst_tax', '$hotel_bill_amount','$hotel_sub_total','$billing_period','$gst_percentage','$cgst_percentage','$sgst_percentage','$igst_percentage','$hotel_subject')";
                                        
                                    mysqli_query($this->db, $query);
                                    
                                }
                                
                                if($this->hasServiceRows($result, 'Train')){
                                
                                    foreach($result["Train"] as $train){
                                        if (empty($train['Booking ID'])) { continue; }
                                        $train_booking_id = $train['Booking ID'];
                                        // var_dump($train);die;
                                        $data_array['Train'][] = $train['Booking ID'];
                                        $train_no_of_bookings++;
                                        $train_gst += $train["GST (@ 18%)"];
                                        $train_subject = "Train Service";
                                        $train_basic_value += $train["Management Fee"];
                                        $train_reimbursement_amount += $train["Total Price"];
                                        
                                        mysqli_query($this->db,"UPDATE train_bookings SET offline_bill_id='$inserted_id' WHERE reference_no='$train_booking_id'"); 
                                    }
                                    
                                    if($taxivaxi_billing_state_id == $client_billing_state_id){
                                        $train_cgst_tax = $train_gst/2;
                                        $train_sgst_tax = $train_gst/2;
                                        $train_igst_tax = 0;
                                    }else{
                                        $train_cgst_tax = 0;
                                        $train_sgst_tax = 0;
                                        $train_igst_tax = $train_gst;
                                    }
                                    
                                    $train_bill_amount = $train_reimbursement_amount + $train_basic_value + $train_gst;
                                    $train_sub_total = $train_bill_amount - $train_cgst_tax - $train_sgst_tax - $train_igst_tax;
                                    
                                    $query = "INSERT INTO bills_offline_services (bill_offline_id, service_type, no_of_bookings, reimbursement_amount, 
                                        	taxable_amount, cgst_amount, sgst_amount, igst_amount,total_amount,sub_total,billing_period,gst_tax,cgst_tax,sgst_tax,igst_tax,subject)
                                        VALUES ('$inserted_id', '4', '$train_no_of_bookings', '$train_reimbursement_amount',
                                        '$train_basic_value', '$train_cgst_tax','$train_sgst_tax', '$train_igst_tax', '$train_bill_amount','$train_sub_total','$billing_period','$gst_percentage','$cgst_percentage','$sgst_percentage','$igst_percentage','$train_subject')";
                                        
                                    mysqli_query($this->db, $query);
                                    
                                }
                                
                                if($this->hasServiceRows($result, 'Bus')){
                                
                                    foreach($result["Bus"] as $bus){
                                        if (empty($bus['Booking ID'])) { continue; }
                                        $bus_booking_id = $bus['Booking ID'];
                                        // var_dump($bus);die;
                                        $data_array['Bus'][] = $bus['Booking ID'];
                                        $bus_no_of_bookings++;
                                        $bus_gst += $bus["GST (@ 18%)"];
                                        $bus_subject = "Bus Service";
                                        $bus_basic_value += $bus["Management Fee"];
                                        $bus_reimbursement_amount += $bus["Ticket Price"];
                                        
                                        mysqli_query($this->db,"UPDATE bus_bookings SET offline_bill_id='$inserted_id' WHERE reference_no='$bus_booking_id'"); 
                                    }
                                    
                                    if($taxivaxi_billing_state_id == $client_billing_state_id){
                                        $bus_cgst_tax = $bus_gst/2;
                                        $bus_sgst_tax = $bus_gst/2;
                                        $bus_igst_tax = 0;
                                    }else{
                                        $bus_cgst_tax = 0;
                                        $bus_sgst_tax = 0;
                                        $bus_igst_tax = $bus_gst;
                                    }
                                    
                                    $bus_bill_amount = $bus_reimbursement_amount + $bus_basic_value + $bus_gst;
                                    $bus_sub_total = $bus_bill_amount - $bus_cgst_tax - $bus_sgst_tax - $bus_igst_tax;
                                    
                                    $query = "INSERT INTO bills_offline_services (bill_offline_id, service_type, no_of_bookings, reimbursement_amount, 
                                        	taxable_amount, cgst_amount, sgst_amount, igst_amount,total_amount,sub_total,billing_period,gst_tax,cgst_tax,sgst_tax,igst_tax,subject)
                                        VALUES ('$inserted_id', '3', '$bus_no_of_bookings', '$bus_reimbursement_amount',
                                        '$bus_basic_value', '$bus_cgst_tax','$bus_sgst_tax', '$bus_igst_tax', '$bus_bill_amount','$bus_sub_total','$billing_period','$gst_percentage','$cgst_percentage','$sgst_percentage','$igst_percentage','$bus_subject')";
                                        
                                    mysqli_query($this->db, $query);
                                    
                                }
                                 
                                if($this->hasServiceRows($result, 'Cab')){
                                
                                    foreach($result["Cab"] as $cab){
                                        if (empty($cab['Booking ID'])) { continue; }
                                        $cab_booking_id = $cab['Booking ID'];
                                        // var_dump($cab);die;
                                        $data_array['Cab'][] = $cab['Booking ID'];
                                        $cab_no_of_bookings++;
                                        
                                        $cab_subject = "Taxi Service";
                                        $cab_basic_value += $cab["Total Base Amount"];
                                        $cab_gst +=  $cab["GST"];
                                        $cab_reimbursement_amount += 0;
                                        
                                        mysqli_query($this->db,"UPDATE bookings SET offline_bill_id='$inserted_id' WHERE reference_no='$cab_booking_id'"); 
                                    }
                                    
                                    if($taxivaxi_billing_state_id == $client_billing_state_id){
                                        $cab_cgst_tax = $cab_gst/2;
                                        $cab_sgst_tax = $cab_gst/2;
                                        $cab_igst_tax = 0;
                                    }else{
                                        $cab_cgst_tax = 0;
                                        $cab_sgst_tax = 0;
                                        $cab_igst_tax = $cab_gst;
                                    }
                                    
                                    $cab_bill_amount = $cab_reimbursement_amount + $cab_basic_value + $cab_gst;
                                    $cab_sub_total = $cab_bill_amount - $cab_cgst_tax - $cab_sgst_tax - $cab_igst_tax;
                                    
                                    $query = "INSERT INTO bills_offline_services (bill_offline_id, service_type, no_of_bookings, reimbursement_amount, 
                                        	taxable_amount, cgst_amount, sgst_amount, igst_amount,total_amount,sub_total,billing_period,gst_tax,cgst_tax,sgst_tax,igst_tax,subject)
                                        VALUES ('$inserted_id', '16', '$cab_no_of_bookings', '$cab_reimbursement_amount',
                                        '$cab_basic_value', '$cab_cgst_tax','$cab_sgst_tax', '$cab_igst_tax', '$cab_bill_amount','$cab_sub_total','$billing_period','$gst_percentage','$cgst_percentage','$sgst_percentage','$igst_percentage','$cab_subject')";
                                        
                                    mysqli_query($this->db, $query);
                                    
                                }
                                
                                $cgst_taxes = $cab_cgst_tax + $bus_cgst_tax + $train_cgst_tax + $hotel_cgst_tax + $flight_cgst_tax;
                                $sgst_taxes = $cab_sgst_tax + $bus_sgst_tax + $train_sgst_tax + $hotel_sgst_tax + $flight_sgst_tax;
                                $igst_taxes = $cab_igst_tax + $bus_igst_tax + $train_igst_tax + $hotel_igst_tax + $flight_igst_tax;
                                $bill_amounts = $cab_bill_amount + $bus_bill_amount + $train_bill_amount + $hotel_bill_amount + $flight_bill_amount;
                                $sub_total= $cab_sub_total + $bus_sub_total + $train_sub_total + $hotel_sub_total + $flight_sub_total;
                                $reimbursement_amounts=$cab_reimbursement_amount + $bus_reimbursement_amount + $train_reimbursement_amount + $hotel_reimbursement_amount + $flight_reimbursement_amount;
                                $basic_values= $cab_basic_value + $bus_basic_value + $train_basic_value + $hotel_basic_value + $flight_basic_value;
                
                                mysqli_query($this->db, "update bills_offline set bill_reference_no = '$reference_no',cgst_percentage = '$cgst_percentage',sgst_percentage = '$sgst_percentage',
                                igst_percentage = '$igst_percentage',total_cgst = '$cgst_taxes',total_sgst = '$sgst_taxes',total_igst = '$igst_taxes'
                                where id = '$inserted_id'");
                                
                                
                                $bus_booking_ids    =$data_array['Bus'];
                                $train_booking_ids  =$data_array['Train'];
                                $taxi_booking_ids   =$data_array['Cab'];
                                $hotel_booking_ids  =$data_array['Hotel'];
                                $flight_booking_ids =$data_array['Flight'];
                    
                                    $bus_booking_ids_str    = implode(',', $bus_booking_ids);
                                    $train_booking_ids_str  = implode(',', $train_booking_ids);
                                    $taxi_booking_ids_str   = implode(',', $taxi_booking_ids);
                                    $hotel_booking_ids_str  = implode(',', $hotel_booking_ids);
                                    $flight_booking_ids_str = implode(',', $flight_booking_ids);
                
                
                                    mysqli_query($this->db, "UPDATE bills_offline SET is_bill_id_updated='1',bus_booking_ids='$bus_booking_ids_str',train_booking_ids='$train_booking_ids_str',
                                    taxi_booking_ids='$taxi_booking_ids_str',hotel_booking_ids='$hotel_booking_ids_str',flight_booking_ids='$flight_booking_ids_str' WHERE id='$inserted_id'");
                                    
                                    
                                
                                
                                
                                $payable_amount = $bill_amounts - (($basic_values * 2) / 100);
                                
                                mysqli_query($this->db, "UPDATE bills_offline SET sub_total = '$sub_total', reimbursement_amount = '$reimbursement_amounts', basic_value = '$basic_values',
                                total_tax='$total_taxes', bill_amount = '$bill_amounts',payable_amount = '$payable_amount',bill_reference_no = '$reference_no' WHERE id = '$inserted_id'");
                                
                                
                                mysqli_query($this->db, "INSERT INTO bills_offline_balance_logs (bill_offline_id,admin_id,action_by,balance, created_by)
                                    VALUES ('$inserted_id','$company_id','add','$bill_amounts', '$taxivaxi_admin_id')");
                                    
                                $sqlbalance = mysqli_query($this->db,"SELECT * from bill_offline_admin_opening_balance
                                    WHERE admin_id = ". $company_id ."");
                                
                                $total_balance =0;
                                    
                                if($sqlbalance > 0){
                                    $rltbalance = mysqli_fetch_array($sqlbalance, MYSQLI_ASSOC);
                                    $balance = $rltbalance['balance'];
                                    $total_balance = $balance + $bill_amounts;
                                    mysqli_query($this->db, "UPDATE bill_offline_admin_opening_balance SET balance = '$total_balance' WHERE admin_id = '$company_id'");
                                }else{
                                    $balance = 0;
                                    $total_balance = $balance + $bill_amounts;
                                    mysqli_query($this->db, "INSERT INTO bill_offline_admin_opening_balance (admin_id,balance,opening_balance,selected_year)
                                    VALUES ('$company_id','$total_balance','$total_balance','25')");
                                }
                                    
                                
                                
                                
                                
                                mysqli_query($this->db,"UPDATE bills_offline SET closing_balance = '$total_balance',opening_balance = '$balance' WHERE id = '$inserted_id'");
                                    
                                
                                
                                
                                
                                file_put_contents('booking.log', print_r($data_array, true), FILE_APPEND);
                                
                                mysqli_query($this->db, "UPDATE bills_offline SET is_bill_id_updated='1' WHERE id='$inserted_id'");
                                    
                                // var_dump($data_array);die;
                                // $success = array('success' => "1", 'message' => "Bill #$reference_no Added Succuessfully", 'error' => "");
                                // $this->response($this->json($success), 200);
                            }else{
                                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
                            }
                
                        } 
                        catch (Exception $e) {
                            $response = array(
                                'success' => "0",
                                'error' => $e->getMessage()
                            );
                            $this->response($this->json($response), 200);
                        }
            
                            
                    } else {
                        mysqli_query($this->db, "UPDATE reports SET admin_id ='$admin_id',status = 'No Result Found' WHERE id = '$report_id'");
                        
                    }
                }
            }
               
                $response = array(
                            'success' => 1,
                            'res' =>$reference_nos,
                            'message' => "Report Generated Successfully"
                        );
                        if ($silent) {
                            return $response;
                        }
                        $this->response($this->json($response), 200);
                
            
        } catch (Exception $e) 
        {
            $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$report_id'");
            $response = array('success' => "0", 'error' => $e->getMessage());
            if ($silent) {
                error_log('Billing report error: ' . $e->getMessage());
                return $response;
            }
            $this->response($this->json($response), 200);
        }
    }
    
    private function agenerateBillingXlsxResponse($user_id, $data, $from_date, $to_date, $booking_type,$dashboard_heading) {
        $filename = "{$booking_type}_booking_report_from_{$from_date}_to_{$to_date}_{$user_id}_";
        $filename .= time() . ".xlsx";
        $save_path = $_SERVER['DOCUMENT_ROOT'] . 'images/reports/';
        
        // Ensure the directory exists
        if (!is_dir($save_path)) {
            mkdir($save_path, 0755, true);
        }
    
        $file_path = $save_path . $filename;
    
        // Create a new PHPExcel object
        $objPHPExcel = new PHPExcel();
    
        // // --- Dashboard Sheet ---
        $dashboardSheet = $objPHPExcel->getActiveSheet(); // Default sheet is Dashboard
        $dashboardSheet->setTitle('Dashboard'); // Name the sheet
        
        $dashboardSheet->setCellValue('A1', $dashboard_heading);

        // Build columns dynamically based on the data present
        $columns = ['Billing Entity'];  // Start with "Billing Entity" column
        $totalRow = ['Total'];           // Start total row with "Total"
    
        // Initialize total sum for charges
        if ($data['Total'][0]['Flight Count'] > 0) {
            $columns[] = 'Flight Count';
            $columns[] = 'Flight Charges';
        }
        if ($data['Total'][0]['Hotel Count'] > 0) {
            $columns[] = 'Hotel Count';
            $columns[] = 'Hotel Charges';
        }
        if ($data['Total'][0]['Train Count'] > 0) {
            $columns[] = 'Train Count';
            $columns[] = 'Train Charges';
        }
        if ($data['Total'][0]['Bus Count'] > 0) {
            $columns[] = 'Bus Count';
            $columns[] = 'Bus Charges';
        }
        if ($data['Total'][0]['Cab Count'] > 0) {
            $columns[] = 'Cab Count';
            $columns[] = 'Cab Charges';
       }
        if ($data['Total'][0]['Total Count'] > 0) {
            $columns[] = 'Total Count';
            $columns[] = 'Total Charges';
        }
        
        $dashboardSheet->setCellValue('A1', $dashboard_heading);

        // Merge cells for the main heading (A1 to the last column of the table)
        $dashboardSheet->mergeCells('A1:' . chr(65 + count($columns) - 1) . '1'); // Merge across all columns
        $dashboardSheet->getRowDimension('1')->setRowHeight(30);
        
        $dashboardSheet->getStyle('A1:' . chr(65 + count($columns) - 1) . '1')->applyFromArray([
            'font' => [
                'bold' => true, // Make the font bold
            ],
            'alignment' => [
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
            ],
            'borders' => [
                'outline' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'], // Black border color
                ],
                'inside' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ]
        ]);
    
        // Set header row for the Dashboard sheet
        $dashboardSheet->fromArray($columns, null, 'A2');  // Column headers
        
        $dashboardSheet->getStyle('A2:' . chr(65 + count($columns) - 1) . '2')->applyFromArray([
            'font' => [
                'bold' => true, // Make the font bold
            ],
            'fill' => [
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'startcolor' => ['rgb' => 'e9cbae'], // Light blue background color for the headers
            ],
            'alignment' => [
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
            ],
            'borders' => [
                'outline' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'], // Black border color
                ],
                'inside' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ]
        ]);
    
        // Add the actual data for the "Total" row
        $dashboardRow = [
            $data['Total'][0]['Billing Entity']
        ];

        // Add the corresponding values for each category
        if ($data['Total'][0]['Flight Count'] > 0) {
            $dashboardRow[] = $data['Total'][0]['Flight Count'];
            $dashboardRow[] = $data['Total'][0]['Flight Charges'];
        }
         if ($data['Total'][0]['Hotel Count'] > 0) {
            $dashboardRow[] = $data['Total'][0]['Hotel Count'];
            $dashboardRow[] = $data['Total'][0]['Hotel Charges'];
        }
        if ($data['Total'][0]['Train Count'] > 0) {
            $dashboardRow[] = $data['Total'][0]['Train Count'];
            $dashboardRow[] = $data['Total'][0]['Train Charges'];
        }
        if ($data['Total'][0]['Bus Count'] > 0) {
            $dashboardRow[] = $data['Total'][0]['Bus Count'];
            $dashboardRow[] = $data['Total'][0]['Bus Charges'];
        }
        if ($data['Total'][0]['Cab Count'] > 0) {
            $dashboardRow[] = $data['Total'][0]['Cab Count'];
            $dashboardRow[] = $data['Total'][0]['Cab Charges'];
        }
        if ($data['Total'][0]['Total Count'] > 0) {
            $dashboardRow[] = $data['Total'][0]['Total Count'];
            $dashboardRow[] = $data['Total'][0]['Total Charges'];
        }
    
        // Set the "Total" row data
        $dashboardSheet->fromArray($dashboardRow, null, 'A3');  // Add data row
        
        $dashboardSheet->getStyle('A3:' . chr(65 + count($columns) - 1) . '3')->applyFromArray([
            'borders' => [
                'outline' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
                'inside' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ]
        ]);
    
        // --- Add the third row for total charges ---
        $thirdRow = ['Total'];
    
        // Add empty columns for non-charged fields
        $emptyCount = count($columns) - 1; // excluding the first "Total" column
    
        // Fill the row with empty cells for each category (except the last one for "Total Charges")
        for ($i = 0; $i < $emptyCount - 1; $i++) {
            $thirdRow[] = '';  // Empty cell for non-charged fields
        }
    
        // Add the total charges in the last column
        $thirdRow[] = $data['Total'][0]['Total Charges'];
    
        $dashboardSheet->fromArray($thirdRow, null, 'A4');
        
        $dashboardSheet->getStyle('A4:' . chr(65 + count($columns) - 1) . '4')->applyFromArray([
            'font' => [
                'bold' => true, // Make the font bold
            ],
            'fill' => [
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'startcolor' => ['rgb' => 'bbc6e5'], // Light blue background color for the headers
            ],
            'alignment' => [
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
            ],
            'borders' => [
                'outline' => [
                    'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                ],
                'inside' => [
                    'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                ],
            ]
        ]);
    
        
        // --- Flight Data Sheet ---
        if (!empty($data['Flight'])) {
            $flightSheet = $objPHPExcel->createSheet(); // Create new sheet for Flight data
            $flightSheet->setTitle('Flight Bookings'); // Name the sheet
    
            // Write the header for Flight Data
            $flightSheet->fromArray(array_keys($data['Flight'][0]), null, 'A1');  // Column headers
            
            $flightSheet->getStyle('A1:' . chr(65 + count($data['Flight'][0]) - 1) . '1')->applyFromArray([
                'font' => [
                    'bold' => true, // Make the font bold
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'fill' => [
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'startcolor' => ['rgb' => 'e9cbae'], // Light blue background color for the headers
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ]
            ]);
    
            // Write the flight data
            $row = 2; // Start from the second row
            foreach ($data['Flight'] as $flight) {
                $flightSheet->fromArray($flight, null, 'A' . $row); // Add flight data rows
                $row++;
            }
            
            $flightSheet->getStyle('A2:' . chr(65 + count($data['Flight'][0]) - 1) . ($row - 1))->applyFromArray([
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'], // Black border color
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ]
            ]);
            
            
            $lastRow = $row - 1;  // The last row with data
            $flightSheet->getStyle('A' . $lastRow . ':' . chr(65 + count($data['Flight'][0]) - 1) . $lastRow)->applyFromArray([
                'font' => [
                    'bold' => true, // Make the font bold
                ],
                'fill' => [
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'startcolor' => ['rgb' => 'bbc6e5'], // Light blue background color for the last row
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                    ],
                ]
            ]);
        }
    
        // --- Train Data Sheet ---
        if (!empty($data['Train'])) {
            $trainSheet = $objPHPExcel->createSheet(); // Create new sheet for Train data
            $trainSheet->setTitle('Train Bookings'); // Name the sheet
    
            // Write the header for Train Data
            $trainSheet->fromArray(array_keys($data['Train'][0]), null, 'A1');  // Column headers
            
            $trainSheet->getStyle('A1:' . chr(65 + count($data['Train'][0]) - 1) . '1')->applyFromArray([
                'font' => [
                    'bold' => true, // Make the font bold
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'fill' => [
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'startcolor' => ['rgb' => 'e9cbae'], // Light blue background color for the headers
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ]
            ]);
    
            // Write the train data
            $row = 2; // Start from the second row
            foreach ($data['Train'] as $train) {
                $trainSheet->fromArray($train, null, 'A' . $row); // Add train data rows
                $row++;
            }
            
            $trainSheet->getStyle('A2:' . chr(65 + count($data['Train'][0]) - 1) . ($row - 1))->applyFromArray([
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'], // Black border color
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ]
            ]);
            
            
            $lastRow = $row - 1;  // The last row with data
            $trainSheet->getStyle('A' . $lastRow . ':' . chr(65 + count($data['Train'][0]) - 1) . $lastRow)->applyFromArray([
                'font' => [
                    'bold' => true, // Make the font bold
                ],
                'fill' => [
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'startcolor' => ['rgb' => 'bbc6e5'], // Light blue background color for the last row
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                    ],
                ]
            ]);
        }
    
        // --- Bus Data Sheet ---
        if (!empty($data['Bus'])) {
            $busSheet = $objPHPExcel->createSheet(); // Create new sheet for Bus data
            $busSheet->setTitle('Bus Bookings'); // Name the sheet
    
            // Write the header for Bus Data
            $busSheet->fromArray(array_keys($data['Bus'][0]), null, 'A1');  // Column headers
            
            $busSheet->getStyle('A1:' . chr(65 + count($data['Bus'][0]) - 1) . '1')->applyFromArray([
                'font' => [
                    'bold' => true, // Make the font bold
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'fill' => [
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'startcolor' => ['rgb' => 'e9cbae'], // Light blue background color for the headers
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ]
            ]);
    
            // Write the bus data
            $row = 2; // Start from the second row
            foreach ($data['Bus'] as $bus) {
                $busSheet->fromArray($bus, null, 'A' . $row); // Add bus data rows
                $row++;
            }
            
            $busSheet->getStyle('A2:' . chr(65 + count($data['Bus'][0]) - 1) . ($row - 1))->applyFromArray([
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'], // Black border color
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ]
            ]);
            
            
            $lastRow = $row - 1;  // The last row with data
            $busSheet->getStyle('A' . $lastRow . ':' . chr(65 + count($data['Bus'][0]) - 1) . $lastRow)->applyFromArray([
                'font' => [
                    'bold' => true, // Make the font bold
                ],
                'fill' => [
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'startcolor' => ['rgb' => 'bbc6e5'], // Light blue background color for the last row
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                    ],
                ]
            ]);
        }
    
        // --- Hotel Data Sheet ---
        if (!empty($data['Hotel'])) {
            $hotelSheet = $objPHPExcel->createSheet(); // Create new sheet for Hotel data
            $hotelSheet->setTitle('Hotel Bookings'); // Name the sheet
    
            // Write the header for Hotel Data
            $hotelSheet->fromArray(array_keys($data['Hotel'][0]), null, 'A1');  // Column headers
            
            $hotelSheet->getStyle('A1:' . chr(65 + count($data['Hotel'][0]) - 1) . '1')->applyFromArray([
                'font' => [
                    'bold' => true, // Make the font bold
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'fill' => [
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'startcolor' => ['rgb' => 'e9cbae'], // Light blue background color for the headers
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ]
            ]);
    
            // Write the hotel data
            $row = 2; // Start from the second row
            foreach ($data['Hotel'] as $hotel) {
                $hotelSheet->fromArray($hotel, null, 'A' . $row); // Add hotel data rows
                $row++;
            }
            
            $hotelSheet->getStyle('A2:' . chr(65 + count($data['Hotel'][0]) - 1) . ($row - 1))->applyFromArray([
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'], // Black border color
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ]
            ]);
            
            
            $lastRow = $row - 1;  // The last row with data
            $hotelSheet->getStyle('A' . $lastRow . ':' . chr(65 + count($data['Hotel'][0]) - 1) . $lastRow)->applyFromArray([
                'font' => [
                    'bold' => true, // Make the font bold
                ],
                'fill' => [
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'startcolor' => ['rgb' => 'bbc6e5'], // Light blue background color for the last row
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, // Center the text
                ],
                'borders' => [
                    'outline' => [
                        'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                    ],
                    'inside' => [
                        'style' => PHPExcel_Style_Border::BORDER_NONE, // No border for the last row
                    ],
                ]
            ]);
        }
    
        // --- Cab Data Sheet ---
        if (!empty($data['Cab']) && is_array($data['Cab'])) {
            $cabSheet = $objPHPExcel->createSheet();
            $cabSheet->setTitle('Cab Bookings');
        
            // Write the header for Cab Data
            $cabSheet->fromArray(array_keys($data['Cab'][0]), null, 'A1');
            
            $cabSheet->getStyle('A1:' . $this->indexToColumnLetter(count($data['Cab'][0]) - 1) . '1')->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER],
                'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => ['rgb' => 'e9cbae']],
                'borders' => [
                    'outline' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                    'inside' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ]
            ]);
        
            // Write the cab data
            $row = 2;
            foreach ($data['Cab'] as $cab) {
                $cabSheet->fromArray($cab, null, 'A' . $row);
                $row++;
            }
        
            // Style the data
            $cabSheet->getStyle('A2:' . $this->indexToColumnLetter(count($data['Cab'][0]) - 1) . ($row - 1))->applyFromArray([
                'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER],
                'borders' => [
                    'outline' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                    'inside' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ]
            ]);
        
            // Style the last row
            $lastRow = $row - 1;
            $cabSheet->getStyle('A' . $lastRow . ':' . $this->indexToColumnLetter(count($data['Cab'][0]) - 1) . $lastRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => ['rgb' => 'bbc6e5']],
                'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER],
                'borders' => [
                    'outline' => ['style' => PHPExcel_Style_Border::BORDER_NONE],
                    'inside' => ['style' => PHPExcel_Style_Border::BORDER_NONE],
                ]
            ]);
        }

    
        // Save the file as an .xlsx Excel file
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save($file_path);
    
        // Return the URL of the generated Excel file
        $xlsx_file = get_image_url() . "reports/" . $filename;
        return $xlsx_file;
    }

    private function indexToColumnLetter($index) {
        $letters = '';
        while ($index >= 0) {
            $letters = chr($index % 26 + 65) . $letters;
            $index = floor($index / 26) - 1;
        }
        return $letters;
    }
    
    function asafeDate($date, $format = 'd-m-Y') {
        if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
            return '';
        }
        $ts = strtotime($date);
        return $ts ? date($format, $ts) : '';
    }
    
    private function getBillingData()
    {
        $async = $this->input('async', php_sapi_name() === 'cli' ? '0' : '1');
        if ($async == '1' && php_sapi_name() !== 'cli') {
            echo $this->json([
                'success' => '1',
                'message' => 'Billing report started. Process will continue after Postman/browser connection closes.'
            ]);
            $this->finishHttpRequest();
            return $this->agetBillingReport(true);
        }
        return $this->agetBillingReport(false);
    }


    
    
    
}

// Initiiate Library
$api = new BILLINGREPORTS();
$api->processApi();


