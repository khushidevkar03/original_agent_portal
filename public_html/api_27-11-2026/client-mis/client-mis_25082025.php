<?php

ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);

include "../common.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
// require_once '../phpMailer/class.phpmailer.php';
require '../../../vendor/autoload.php';

class ClientMIS extends REST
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
    
    private function getTaxiBookingMIS()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        try 
        {
            $query = "SELECT b.assessment_city, b.id, b.booking_email, b.booking_type, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, 
			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
			g.group_name,sg.subgroup_name,u.user_name,u.user_cid, i.status, b.extra_driver_allowance, a.corporate_name, 
			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,
                        i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,
                        i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,
                        i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
                        i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`, 
                        DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`,
                         oi.total_ex_tax `vendor_total_ex_tax`, oi.extras `vendor_extras`, oi.tax `vendor_tax`, 
            tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`, s.name `state_name` ,GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_cid, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details, SUBSTRING_INDEX(GROUP_CONCAT(DISTINCT p.department ORDER BY pb.id ASC SEPARATOR ','), ',',1) AS passenger_department,i.cancellation_charge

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
            LEFT JOIN people_bookings AS pb ON b.id = pb.booking_id
            LEFT JOIN people AS p ON pb.people_id = p.id
			where 1";
			
            if($admin_id != 'all')
                $query .= " and b.admin_id = '$admin_id'";

            if ($from_date && $to_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.booking_date between '$from_date' and '$to_date'";
                else
                    $query .= " and b.pickup_datetime between '$from_date' and '$to_date'";
            } elseif ($from_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.booking_date between '$from_date' and now()";
                else
                    $query .= " and b.pickup_datetime between '$from_date' and now()";
            }
            
            //$query .= " AND c.state_id IN (5,14,27,28)";
            $query .= "GROUP BY b.id order by b.id asc";
            
            //$response = array('success' => "0", 'error' => $query);
            //$this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $inv_status = $rlt['status'];
                    if($inv_status == '8')
                            continue;
                    $pickup_datetime = $rlt['pickup_datetime'];
                    $hourdiff = floor((time() - strtotime($pickup_datetime))/3600);
                	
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
                    
                    $rlt2 = array();
                    $rlt2['Booking ID'] = '';
                    $rlt2['Client Name'] = $rlt['corporate_name'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    //$rlt2['Booking Type'] = $rlt['booking_type'];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Duty Slip'] = $rlt['duty_slip'];
                    $rlt2['City'] = '';
                    $rlt2['State'] = $rlt['state_name'];
                    $rlt2['Assessment Code'] = '';
                    $rlt2['Assessment City'] = '';
                    $rlt2['Reason for Booking'] = $rlt['reason_booking'];
                    $rlt2['Zone'] = '';
                    $rlt2['Group Name'] = '';
                    $rlt2['Subgroup Name'] = '';
                    $rlt2['SPOC Name'] = '';
                    $rlt2['Passengers'] = '';
                    $rlt2['Booking Date'] = '';
                    $rlt2['Booking Time'] = '';
                    $rlt2['Approver Name'] = '';
                    $rlt2['Approved Date'] = '';
                    $rlt2['Approved Time'] = '';
                    $rlt2['Pickup Location'] = '';
                    $rlt2['Drop Location'] = '';
                    $rlt2['Package Name'] = '';
                    $rlt2['Tour Type'] = '';
                    $rlt2['Vehicle Type'] = '';
                    $rlt2['Driver Name'] = $rlt['driver_name'];
                    $rlt2['Driver Contact'] = $rlt['driver_contact'];
                    $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];
                    $rlt2['No. Of Seats'] = '';
                    $rlt2['Assign Date'] = '';
                    $rlt2['Assign Time'] = '';
                    $rlt2['Rejected By'] = '';
                    $rlt2['Reject Reason'] = '';
                    $rlt2['Reject Date'] = '';
                    $rlt2['Reject Time'] = '';
                    $rlt2['Current Booking Status'] = '';
                    $rlt2['Scheduled Pickup Date'] = '';
                    $rlt2['Scheduled Pickup Time'] = '';
                    $rlt2['Actual Pickup Date'] = 'NA';
                    $rlt2['Actual Pickup Time'] = 'NA';
                    $rlt2['Drop Date'] = '';
                    $rlt2['Drop Time'] = '';
                    $rlt2['Hours/Days Done'] = '';
                    $rlt2['Allowed Hours'] = '';
                    $rlt2['Extra Hours'] = '';
                    $rlt2['Rate per Hour'] = '';
                    $rlt2['Extra Hour Charge'] = '';
                    $rlt2['Start KM'] = $rlt['start_km'];
                    $rlt2['End KM'] = $rlt['end_km'];
                    $rlt2['Kms Done'] = '';
                    $rlt2['Allowed Kms'] = '';
                    $rlt2['Extra Kms'] = '';
                    $rlt2['Rate Per Km'] = '';
                    $rlt2['Extra Km Charge'] = '';
                    $rlt2['Regular Driver Charge'] = $regular_driver_charge;
                    $rlt2['Extra Driver Allowance'] = $extra_driver_charge;
                    $rlt2['Base Price'] = '';
                    
                    $rlt2['Extras (Toll, Parking, etc.)'] = '';
                    $rlt2['Usage Charge (All Charges Excluding Management Fee)'] = '';
                    $rlt2['Management Fee'] = '';
                    $rlt2['Base AMT (Usage Charge + Management Fee))'] = '';
                    $rlt2['GST'] = '';
                    $rlt2['Sub Total'] = '';
                    $rlt2['Duty Slip Uploaded'] = $rlt['invoice_created'];
                    $rlt2['Tentative Bill ID'] = $rlt['tentative_bill_id'];
                    $rlt2['Proforma Invoice ID'] = $rlt['proforma_invoice_id'];
                    $rlt2['Bill ID'] = '';
                    $rlt2['Bill Date'] = '';
                    
                    //Vendor Columns
                    $rlt2['Vendor Base Amount (Including Extras)'] = $rlt['vendor_total_ex_tax'] + $rlt['vendor_extras'];
                    $rlt2['Vendor GST'] = $rlt['vendor_tax'];
                    $rlt2['Vendor Total'] = $rlt['vendor_total_ex_tax'] + $rlt['vendor_extras'] + $rlt['vendor_tax'];

                    $booking_id = $rlt['id'];
                    
                    if($rlt['status_user'] == 2 && $rlt['status_auth_taxivaxi'] == 2 && ($rlt['status_auth1'] == 2 || $rlt['status_auth2'] == 2) && $rlt['is_invoice'] == 0)
                        continue;

                    $rlt2['Passengers'] = $rlt['passenger_details'];
                    $rlt2['Department'] = $rlt['passenger_department'];

                    $booking_datetime = $rlt['booking_date'];
                    $booking_date = explode(' ', $booking_datetime)[0];
                    $booking_time = explode(' ', $booking_datetime)[1];
                    $pickup_datetime = $rlt['pickup_datetime'];
                    $pickup_date = explode(' ', $pickup_datetime)[0];
                    $pickup_time = explode(' ', $pickup_datetime)[1];
                    $user_cancel_datetime = $rlt['user_cancel_date'];
                    $approved_datetime = $rlt['approved_date'];
                    $rejected_datetime = $rlt['rejected_date'];
                    $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];
                    $assign_datetime = $rlt['assign_date'];

                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $rlt2['City'] = $rlt['city'];
                    $rlt2['Assessment Code'] = $rlt['ass_code'];
                    $rlt2['Assessment City'] = $rlt['assessment_city'];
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
                    $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                    $rlt2['Vehicle Type'] = $rlt['taxi_type'];
                    $rlt2['Package Name'] = $rlt['package_name'];
                    $rlt2['Pickup Location'] = $rlt['pickup_location'];
                    $rlt2['Drop Location'] = $rlt['drop_location'];

                    $rlt2['Booking Date'] = $booking_date;
                    $rlt2['Booking Time'] = $booking_time;
                    $rlt2['Scheduled Pickup Date'] = $pickup_date;
                    $rlt2['Scheduled Pickup Time'] = $pickup_time;
                   

                    if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {
                        $rlt2['Actual Pickup Date'] = $rlt['pickup_date'];
                        $rlt2['Actual Pickup Time'] = $rlt['pickup_time'];
                        $rlt2['Drop Date'] = $rlt['drop_date'];
                        $rlt2['Drop Time'] = $rlt['drop_time'];
                    }
                    

                    if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
                        $rlt['Approver Status'] = 'Approved';
                        if ($rlt['status_auth1'] == '1')
                            $rlt2['Approver Name'] = $rlt['approver1_name'];
                        else
                            $rlt2['Approver Name'] = $rlt['approver2_name'];
                    }
                   
                    if ($approved_datetime) {
                        $rlt2['Approved Date'] = explode(' ', $approved_datetime)[0];
                        $rlt2['Approved Time'] = explode(' ', $approved_datetime)[1];
                    }

                    if ($rejected_datetime) {
                        $rlt2['Reject Date'] = explode(' ', $rejected_datetime)[0];
                        $rlt2['Reject Time'] = explode(' ', $rejected_datetime)[1];
                    }
                    
                    
                    if($rlt['Approver Status'] != 'Approved')
                    {
			$rlt2['Approved Date'] = '';
                        $rlt2['Approved Time'] = '';
                    }
			
                    if ($assign_datetime) {
                        $rlt2['Assign Date'] = explode(' ', $assign_datetime)[0];
                        $rlt2['Assign Time'] = explode(' ', $assign_datetime)[1];
                    }

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') 
                    {
                        if ($rlt['status_auth1'] == '2')
                            $rlt2['Rejected By'] = $rlt['approver1_name'];
                        else
                            $rlt2['Rejected By'] = $rlt['approver2_name'];

                        $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
                    } 
                    elseif ($rlt['status_auth_taxivaxi'] == '2') 
                    {
                        $rlt2['Rejected By'] = "TaxiVaxi";
                        $rlt2['Reject Date'] = explode(' ', $rlt['tv_accept_reject_date'])[0];
                        $rlt2['Reject Time'] = explode(' ', $rlt['tv_accept_reject_date'])[1];
                        $rlt2['Reject Reason'] = $rlt['cancel_reason'];
                    }

                    if($rlt['is_billed'] == '1')
                    {
                            $rlt2['Current Booking Status'] = 'Billed';
                    }
                    elseif($rlt['tentative_bill_id'] > 0)
                    {
                            $rlt2['Current Booking Status'] = 'Shared for Validation';
                    }
                    elseif($rlt['is_invoice'] == '1')
                    {
                            $rlt2['Current Booking Status'] = 'Pending for Validation';
                    }
                    elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
                        $rlt2['Current Booking Status'] = 'Cancelled';
                    elseif ($rlt['status_auth_taxivaxi'] == '1')
                        $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
                    elseif ($rlt['status_auth_taxivaxi'] == '3')
                        $rlt2['Current Booking Status'] = 'Assigned';
                    elseif ($rlt['status_auth_taxivaxi'] == '0') {
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                            $rlt2['Current Booking Status'] = 'Pending | Approver';
                        else
                            $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
                    }

                    $rlt2['Zone'] = $rlt['zone_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Hours/Days Done'] = "";
                    $rlt2['Allowed Hours'] = "";
                    $rlt2['Extra Hours'] = "";
                    $rlt2['Rate per Hour'] = "";
                    $rlt2['Extra Hour Charge'] = "";
                    $rlt2['Kms Done'] = "";
                    $rlt2['Allowed Kms'] = "";
                    $rlt2['Extra Kms'] = "";
                    $rlt2['Rate Per Km'] = "";
                    $rlt2['Extra Km Charge'] = "";
                    //$rlt2['Driver/Night Charge'] = "";
                    $rlt2['Base Price'] = "";
                    
                    $rlt2['Extras (Toll, Parking, etc.)'] = "";
                    if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                        $rlt2['Hours/Days Done'] = $rlt['hours_done'];
                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                        $rlt2['Kms Done'] = $rlt['kms_done'];
                        $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                        $rlt2['Extra Kms'] = $rlt['extra_kms'];
                        $rlt2['Rate Per Km'] = $rlt['km_rate'];
                        $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                        //$rlt2['Driver/Night Charge'] = $rlt['driver'];
                        $rlt2['Base Price'] = $rlt['base_rate'];
                        
                        $rlt2['Extras (Toll, Parking, etc.)'] = $rlt['extras'];
                    }
                    $rlt2['Usage Charge (All Charges Excluding Management Fee)'] = $rlt['total'] - $rlt['tax'];
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Base AMT (Usage Charge + Management Fee))'] = $rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'];
                    $rlt2['GST'] = $rlt['taxivaxi_tax_charge'] + $rlt['tax'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                    $rlt2['Bill Date'] = $rlt['bill_date'];
                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
              
                    array_push($result, $rlt2);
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

    private function getHotelBookingMIS()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        try {
            $query = "SELECT b.id, b.billing_entity, b.tr_no, b.zone_name,
                        b.reference_no as booking_id,b.reason_booking,b.from_city,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,b.assessment_city, b.tba_update_date,
                        b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time, b.auth_reject_reason, b.taxivaxi_reject_reason, b.is_tba_booking, b.is_offline, b.daily_breakfast, b.is_ac_room,
                        rt.name `room_type_name`, rt2.name `room_type_name2`, a.corporate_name, b.billing_entity, 
                        b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.hotel_contact, b.room_occupancy,g.group_name,ga.name `approver2_name`,
                        sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, i.taxivaxi_tax_rate, i.created `invoice_created`, i.room_igst_rate, i.room_cgst_rate, i.room_sgst_rate, i.mgmt_fee_igst_rate, i.mgmt_fee_cgst_rate, i.mgmt_fee_sgst_rate, i.mgmt_fee_igst, i.mgmt_fee_cgst, i.mgmt_fee_sgst,i.is_cancelled, i.cancellation_charge,
                        bill.bill_reference_no, DATE(bill.created_at) `bill_date`,s.name `state`
                        from hotel_bookings `b`
                        inner join admins `a` ON b.admin_id = a.id
                        INNER JOIN cities `c` ON b.city_id=c.id 
                        INNER JOIN states `s` ON c.state_id=s.id
                        left join room_types `rt` on b.room_type = rt.id
                        left join room_types `rt2` on b.room_type_2 = rt2.id
                        left join users `u` on u.id = b.user_id
                        left join `groups` `g` on b.group_id = g.id
                        left join group_authenticater `ga` on ga.id = g.authenticater_id
                        left join subgroups `sg` on b.subgroup_id = sg.id
                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                        left join hotel_invoice i on i.booking_id = b.id
                        left join bills `bill` on i.bill_id = bill.id
                        where 1";

            if($admin_id != "all")
            {
                $query .= " and b.admin_id = '$admin_id'";
            }
            if ($from_date && $to_date) {
                if ($date_type == "booking_date") {
                    $query .= " and b.booking_date between '$from_date' and '$to_date'";
                } 
                elseif($date_type == "checkin_date") {
                    $query .= " and b.arrival_datetime between '$from_date' and '$to_date'";
                }
                else
                {
                    $query .= " and b.dep_datetime between '$from_date' and '$to_date'";
                }

            } 
            
            $query .= " order by b.id asc";

            
            //$response = array('success' => "0", 'error' => $query);
            //$this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $rlt2 = array();
                    
                    $rlt2 = array();
                    $rlt2['Booking ID'] = mysqli_escape_string($this->db, $rlt['booking_id']);
                    $rlt2['Client Name'] = $rlt['corporate_name'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Hotel Voucher'] = $rlt['voucher'];
                    $rlt2['City'] = $rlt['city'];
                    $rlt2['State'] = $rlt['state'];
                    $rlt2['Assessment Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);
                    $rlt2['Assessment City'] =  mysqli_escape_string($this->db, $rlt['assessment_city']);
                    $rlt2['Reason for Booking'] = mysqli_escape_string($this->db, $rlt['reason_booking']);
                    $rlt2['Zone'] = mysqli_escape_string($this->db, $rlt['zone_name']);
                    $rlt2['Group Name'] = mysqli_escape_string($this->db, $rlt['group_name']);
                    $rlt2['Subgroup Name'] = mysqli_escape_string($this->db, $rlt['subgroup_name']);
                    $rlt2['SPOC Name'] = mysqli_escape_string($this->db, $rlt['user_name']);
                    $rlt2['No. of Guests'] = '';
                    $rlt2['Employees Name'] = '';
                    $rlt2['Booking Date'] = '';
                    $rlt2['Booking Time'] = '';
                    $rlt2['Approved Date'] = '';
                    $rlt2['Approved Time'] = '';
                    $rlt2['Approver Name'] = '';
                    $rlt2['Is TBA Booking'] = '';
                    $rlt2['TBA Update Date'] = '';
                    $rlt2['TBA Update Time'] = '';
                    $rlt2['Is Offline Booking'] = '';
                    $rlt2['Assign Date'] = '';
                    $rlt2['Assign Time'] = '';
                    
                    $rlt2['Preferred Hotel'] = '';
                    $rlt2['Assigned Hotel'] = '';
                    $rlt2['Assigned Hotel Address'] = '';
                    $rlt2['Hotel Contact'] = '';
                    $rlt2['Room Type'] = '';
                    $rlt2['Room Occupancy'] = '';
                    $rlt2['Daily Breakfast'] = '';
                    $rlt2['Is Room AC'] = 'No';
                   
                    $rlt2['Check IN Date'] = '';
                    $rlt2['Check IN Time'] = '';
                    $rlt2['Check OUT Date'] = '';
                    $rlt2['Check OUT Time'] = '';
                    $rlt2['TAT'] = 'NA';
                    $rlt2['No. of Nights'] = $rlt['days'];

                    $rlt2['Rejected By'] = '';
                    $rlt2['Reject Reason'] = '';
                    $rlt2['Reject Date'] = '';
                    $rlt2['Reject Time'] = '';
                    $rlt2['Current Booking Status'] = '';
                   
                    $rlt2['Per Night Price'] = '';
                    $rlt2['Total Room Price'] = '';
                    $rlt2['Tax On Room'] = '';
                    $rlt2['Cancellation Charge'] = '';
                    $rlt2['Management Fee'] = '';
                    $rlt2['Service Tax (On Mgmt. Fee)'] = '';
                    $rlt2['Sub Total'] = '';
                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                    $rlt2['Bill Date'] = $rlt['bill_date'];
                    
                    
                    $rlt2['Daily Breakfast'] = mysqli_escape_string($this->db, $rlt['daily_breakfast']);
                    
                    if ($rlt['is_ac_room'] == '1') {
                        $rlt2['Is Room AC'] = 'Yes';
                    }

                    
                    
                    $rlt2['Booking Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[0]);
                    $rlt2['Booking Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[1]);
                    $rlt2['Check IN Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['arrival_datetime'])[0]);
                    $rlt2['Check IN Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['arrival_datetime'])[1]);
                    $rlt2['Check OUT Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['dep_datetime'])[0]);
                    $rlt2['Check OUT Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['dep_datetime'])[1]);
                    $rlt2['TBA Update Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['tba_update_date'])[0]);
                    $rlt2['TBA Update Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['tba_update_date'])[1]);
                    
                    if($rlt['auth_accept_time'] != NULL && $rlt['auth_accept_time'] != '0000-00-00 00:00:00')
                    {
                        if($rlt['tba_update_date'] != NULL && ($rlt['auth_accept_time'] > $rlt['tba_update_date']))
                        {
                            $start = new DateTime($rlt['auth_accept_time']);
                            $end = new DateTime($rlt['arrival_datetime']);

                            $interval = $start->diff($end);
                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction
                            $rlt2['TAT'] = $hours;
                        }
                        elseif($rlt['tba_update_date'] == NULL)
                        {
                            $start = new DateTime($rlt['auth_accept_time']);
                            $end = new DateTime($rlt['arrival_datetime']);

                            $interval = $start->diff($end);
                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction
                            $rlt2['TAT'] = $hours;
                        }
                        elseif($rlt['tba_update_date'] > $rlt['auth_accept_time'])
                        {
                            $start = new DateTime($rlt['tba_update_date']);
                            $end = new DateTime($rlt['arrival_datetime']);

                            $interval = $start->diff($end);
                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction
                            $rlt2['TAT'] = $hours;
                        }
                    }
                        

                    if($rlt['is_billed'] == '1')
                    {
                        $rlt2['Current Booking Status'] = 'Billed';
                    }
                    elseif($rlt['tentative_bill_id'] > 0)
                    {
                        $rlt2['Current Booking Status'] = 'Shared for Validation';
                    }
                    elseif($rlt['is_invoice'] == '1')
                    {
                        $rlt2['Current Booking Status'] = 'Pending for Validation';
                    }
                    elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
                        $rlt2['Current Booking Status'] = 'Cancelled';
                    elseif ($rlt['status_auth_taxivaxi'] == '1')
                        $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
                    elseif ($rlt['status_auth_taxivaxi'] == '3')
                        $rlt2['Current Booking Status'] = 'Assigned';
                    elseif ($rlt['status_auth_taxivaxi'] == '0') 
                    {
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                            $rlt2['Current Booking Status'] = 'Pending | Approver';
                        else
                            $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
                    }
                   

                    if ($rlt['is_tba_booking'] == '1') {
                        $rlt2['Is TBA Booking'] = 'Yes';
                    } else {
                        $rlt2['Is TBA Booking'] = 'No';
                    }

                    if ($rlt['is_offline'] == '1') {
                        $rlt2['Is Offline Booking'] = 'Yes';
                    } else {
                        $rlt2['Is Offline Booking'] = 'No';
                    }

                    if ($rlt['room_occupancy'] == 'Single') {
                        $rlt2['No. of Guests'] = '1';
                    } else {
                        $rlt2['No. of Guests'] = '2';
                    }

                    $booking_id = $rlt['id'];
                    $passenger_names = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_hotel_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Employees Name'] = mysqli_escape_string($this->db, $passenger_names);

                    $rlt2['Approved Date'] = "";
                    $rlt2['Approved Time'] = "";
                    $rlt2['Reject Date'] = "";
                    $rlt2['Reject Time'] = "";

                    if ($rlt['auth_accept_time']) {
                        $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                        $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                    }

                    if ($rlt['auth_reject_time']) {
                        $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
                        $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];
                    }

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                        if ($rlt['status_auth1'] == '2') {
                            $rlt2['Rejected By'] = $rlt['approver1_name'];
                        } else {
                            $rlt2['Rejected By'] = $rlt['approver2_name'];
                        }

                        $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
                    } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                        $rlt2['Rejected By'] = "TaxiVaxi";
                        $rlt2['Reject Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['taxivaxi_reject_time'])[0]);
                        $rlt2['Reject Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['taxivaxi_reject_time'])[1]);
                        $rlt2['Reject Reason'] = mysqli_escape_string($this->db, $rlt['taxivaxi_reject_reason']);
                    }

                    
                    if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
                        //$rlt2['Approver Status'] = 'Approved';
                        if ($rlt['status_auth1'] == '1') {
                            $rlt2['Approver Name'] = $rlt['approver1_name'];
                        } else {
                            $rlt2['Approver Name'] = $rlt['approver2_name'];
                        }

                    }
                    

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['invoice_created'])[0]);
                        $rlt2['Assign Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['invoice_created'])[1]);
                    }

                    

                    
                    $rlt2['Room Type'] = mysqli_escape_string($this->db, $rlt['assigned_room_type']);
                    $rlt2['Room Occupancy'] = mysqli_escape_string($this->db, $rlt['room_occupancy']);
                    $rlt2['Preferred Hotel'] = mysqli_escape_string($this->db, $rlt['preferred_hotel']);
                    $rlt2['Assigned Hotel'] = mysqli_escape_string($this->db, $rlt['assigned_hotel']);
                    $rlt2['Assigned Hotel Address'] = mysqli_escape_string($this->db, $rlt['assigned_hotel_address']);
                    $rlt2['Hotel Contact'] = mysqli_escape_string($this->db, " ".$rlt['hotel_contact']);

                    $rlt2['Per Night Price'] = $rlt['total_ex_tax'] / $rlt['days'];
                    $rlt2['Total Room Price'] = $rlt['total_ex_tax'];
                    $rlt2['Tax On Room'] = $rlt['tax_on_room'];
                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    array_push($result, $rlt2);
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

    private function getFlightBookingMIS()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        try {
            $query = "SELECT b.id, DATE(booking_datetime) `booking_date`, TIME(booking_datetime) `booking_time`,
                        b.reference_no,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,
                        b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,
                        b.no_of_stops,b.departure_datetime_taxivaxi,b.is_invoice,b.assessment_city,b.zone_name,
                        b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,
                        b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,
                        b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, 
                        sg.subgroup_name, u.user_name `spoc_name`, u.user_cid,i.total, i.is_cancelled `is_invoice_cancelled`, 
                        i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.tax, i.tax_rate, i.taxivaxi_charge, 
                        i.taxivaxi_tax_charge, i.sub_total, i.is_auto_cleared_by_spoc, i.status `invoice_status`, 
                        i.meal_price, i.is_billed, bill.bill_reference_no, DATE(bill.created_at) `bill_date`, a.corporate_name, 
                        b.billing_entity, b.booking_email, i.voucher, i.ticket
                        from flight_bookings `b`
                        inner join admins `a` ON b.admin_id = a.id
                        left join users `u` on u.id = b.user_id
                        left join `groups` `g` on b.group_id = g.id
                        left join group_authenticater `ga` on ga.id = g.authenticater_id
                        left join subgroups `sg` on b.subgroup_id = sg.id
                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                        left join flight_invoice i on i.booking_id = b.id
                        left join bills `bill` on i.bill_id = bill.id
                        where 1";
            if($admin_id != 'all')
            {
                $query .= " and b.admin_id = '$admin_id'";
            }
            if ($from_date && $to_date) 
            {
                if ($date_type == "booking_date") {
                    $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
                } 
                else 
                {
                    $query .= " AND (CASE is_invoice	
					WHEN 0 THEN b.departure_date between '$from_date' and '$to_date' 
					WHEN 1 THEN b.departure_datetime_taxivaxi between '$from_date' and '$to_date'
					END)";
                    //$query .= " and b.departure_date between '$from_date' and '$to_date'";
                }

            } 
            
            $query .= " order by b.id asc";
            
            //$response = array('success' => "0", 'error' => $query);
            //$this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $booking_id = $rlt['id'];
                    $rlt2['Booking ID'] = $rlt['reference_no'];
                    $rlt2['Client Name'] = $rlt['corporate_name'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Voucher (Without Price)'] = $rlt['voucher'];
                    $rlt2['Ticket (With Price)'] = $rlt['ticket'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Assessment City'] =  $rlt['assessment_city'];
                    $rlt2['Reason for Booking'] = $rlt['reason_of_booking'];
                    $rlt2['Zone'] = $rlt['zone_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['spoc_name'];
                    $rlt2['Passengers'] = '';
                    $rlt2['Booking Date'] = $rlt['booking_date'];
                    $rlt2['Booking Time'] = $rlt['booking_time'];
                    $rlt2['Approver Name'] = '';
                    $rlt2['Approved Date'] = '';
                    $rlt2['Approved Time'] = '';
                    $rlt2['Usage Type'] = $rlt['usage_type'];
                    $rlt2['Trip Type'] = $rlt['trip_type'];
                    $rlt2['Flight Type'] = $rlt['flight_type'];
                    $rlt2['Seat Type'] = $rlt['seat_type'];
                    $rlt2['From City'] = $rlt['from_city'];
                    $rlt2['To City'] = $rlt['to_city'];
                    $rlt2['Departure Date'] = $rlt['departure_date'];
                    $rlt2['Departure Time'] = "NA";
                    $rlt2['Arrival Date'] = "NA";
                    $rlt2['Arrival Time'] = "NA";

                    if ($rlt['is_invoice'] == '1') {
                        $rlt2['Departure Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                        $rlt2['Departure Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                        $no_of_stops = $rlt['no_of_stops'];
                        $flights = array();
                        $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id'");
                        while ($flt = mysqli_fetch_array($sql2)) {
                            array_push($flights, $flt);
                        }

                        $arrival_time = $flights[$no_of_stops]['arrival_datetime'];

                        $rlt2['Arrival Date'] = explode(' ', $arrival_time)[0];
                        $rlt2['Arrival Time'] = explode(' ', $arrival_time)[1];
                    }

                    $rlt2['Booking Status'] = $rlt['booking_status'];
                    if($rlt['is_billed'] == '1')
                    {
                        $rlt2['Booking Status'] = 'Billed';
                    }
                    elseif($rlt['tentative_bill_id'] > 0)
                    {
                        $rlt2['Booking Status'] = 'Shared for Validation';
                    }
                    elseif($rlt['is_invoice'] == '1')
                    {
                        $rlt2['Booking Status'] = 'Pending for Validation';
                    }

                    $rlt2['SPOC Cancel Date'] = "";
                    $rlt2['SPOC Cancel Time'] = "";

                    if ($rlt['spoc_cancel_date']) {
                        $rlt2['SPOC Cancel Date'] = explode(' ', $rlt['spoc_cancel_date'])[0];
                        $rlt2['SPOC Cancel Time'] = explode(' ', $rlt['spoc_cancel_date'])[1];
                    }

                    
                    $passenger_names = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . "(" . $rlt3['people_cid'] . "), ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Passengers'] = $passenger_names;

                    $rlt2['Approved Date'] = "";
                    $rlt2['Approved Time'] = "";
                    $rlt2['Reject Date'] = "";
                    $rlt2['Reject Time'] = "";

                    if ($rlt['auth_accept_time']) {
                        $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                        $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                    }

                    if ($rlt['auth_reject_time']) {
                        $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
                        $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];
                    }

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }

                    
                    $rlt2['Flight Name'] = $rlt['flight_name'];
                    $rlt2['Flight Number'] = $rlt['flight_number'];
                    $rlt2['PNR Number'] = $rlt['pnr_number'];
                    $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

                    $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                    $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Meal Charges'] = $rlt['meal_price'];
                    $rlt2['Cancellation Charge'] = "NA";
                    //$rlt2['Cancellation Paid By TaxiVaxi'] = "NA";
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (@18%)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                    $rlt2['Bill Date'] = 'NA';
                    
                    if ($rlt['is_invoice_cancelled'] == '1') {
                        $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                        //$rlt2['Cancellation Paid By TaxiVaxi'] = $rlt['cancellation_paid_by_taxivaxi'];
                    }
                   
                    if($rlt2['Bill ID'] != '')
                        $rlt2['Bill Date'] = date('Y-m-d',strtotime($rlt['bill_reference_no']));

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
    
    private function getTrainBookingMIS() {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        try {
            $query = "SELECT b.id, b.assessment_city, b.reason_of_booking, b.booking_email, b.billing_entity, 
                    b.reference_no as booking_id,b.from_city,b.to_city,b.quota,b.booking_datetime,b.assessment_code,
                    b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,
                    b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,
                    b.taxivaxi_assign_time,b.pickup_datetime_taxivaxi,b.time_range,b.coach_type_priority_1,
                    b.coach_type_allocated,g.group_name,g.zone_name,ga.name `approver2_name`,b.pnr_number,b.train_name,b.auth_reject_reason,b.taxivaxi_comment,i.total_ex_surcharge,i.surcharge,
                    sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,
                    i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, i.is_cancelled, i.ticket,  
                    i.cancellation_charge, bill.bill_reference_no, DATE(bill.created_at) `bill_date`,
                    a.corporate_name
                    from train_bookings `b`
                    INNER JOIN admins `a` ON b.admin_id = a.id 
                    INNER JOIN users `u` on u.id = b.user_id 
                    LEFT JOIN `groups` `g` on b.group_id = g.id 
                    LEFT JOIN group_authenticater `ga` on ga.id = g.authenticater_id 
                    LEFT JOIN subgroups `sg` on b.subgroup_id = sg.id 
                    LEFT JOIN subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                    LEFT JOIN train_invoice i on i.booking_id = b.id 
                    LEFT JOIN bills `bill` on i.bill_id = bill.id 
                    where 1";

            if($admin_id != 'all')
            {
                $query .= " and b.admin_id = '$admin_id'";
            }
            if ($from_date && $to_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
                /* else
                  $query .= " and b.date_of_journey between '$from_date' and '$to_date'"; */
                else
                    $query .= " and 
					(CASE is_assign	
					WHEN 0 THEN b.date_of_journey between '$from_date' and '$to_date' 
					WHEN 1 THEN b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'
					END)";
            } 
            
            $query .= " order by b.id asc";

            //$response = array('success' => "0", 'error' => $query);
            //$this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];
                    if (($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1') && (strtotime($from_date) < time() && strtotime($to_date) < time()))
                        continue;
                    if (($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') && (strtotime($from_date) < time() && strtotime($to_date) < time()))
                        continue;

                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $rlt2['Client Name'] = $rlt['corporate_name'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Ticket'] = $rlt['ticket'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Assessment City'] = $rlt['assessment_city'];
                    $rlt2['Reason for Booking'] = $rlt['reason_of_booking'];
                    $rlt2['Zone'] = $rlt['zone_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];

                    

                    $rlt2['Approved Date'] = "";
                    $rlt2['Approved Time'] = "";

                    if ($rlt['auth_accept_time']) {
                        $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                        $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                    }

                    

                    $rlt2['From'] = $rlt['from_city'];
                    $rlt2['To'] = $rlt['to_city'];

                    if ($rlt['pickup_datetime_taxivaxi']) {
                        $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                        $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                    } else {
                        $time_range = $rlt['time_range'];
                        $journey_datetime = explode("::", $time_range)[1];
                        $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                        $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                    }

                    $passenger_names = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_train_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Passengers'] = $passenger_names;

                    

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }

                    $rlt2['Quota Used'] = $rlt['quota'];
                    $rlt2['Coach Type Allocated'] = $rlt['coach_type_allocated'];
                    $rlt2['PNR Number'] = $rlt['pnr_number'];
                    $rlt2['Train Name'] = $rlt['train_name'];

                    $rlt2['Rejected By'] = "";
                    $rlt2['Reject Reason'] = "";
                    $rlt2['Reject Date'] = "";
                    $rlt2['Reject Time'] = "";
                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                        $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
                        $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];

                        if ($rlt['status_auth1'] == '2')
                            $rlt2['Rejected By'] = $rlt['approver1_name'];
                        else
                            $rlt2['Rejected By'] = $rlt['approver2_name'];

                        $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
                    } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                        $rlt2['Rejected By'] = "TaxiVaxi";
                        $rlt2['Reject Date'] = explode(' ', $rlt['taxivaxi_reject_time'])[0];
                        $rlt2['Reject Time'] = explode(' ', $rlt['taxivaxi_reject_time'])[1];
                        $rlt2['Reject Reason'] = $rlt['taxivaxi_comment'];
                    }

                    $rlt2['Current Booking Status'] = '';

                    if($rlt['is_billed'] == '1')
                    {
                            $rlt2['Current Booking Status'] = 'Billed';
                    }
                    elseif($rlt['tentative_bill_id'] > 0)
                    {
                            $rlt2['Current Booking Status'] = 'Shared for Validation';
                    }
                    elseif($rlt['is_invoice'] == '1')
                    {
                            $rlt2['Current Booking Status'] = 'Pending for Validation';
                    }
                    elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
                        $rlt2['Current Booking Status'] = 'Cancelled';
                    elseif ($rlt['status_auth_taxivaxi'] == '1')
                        $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
                    elseif ($rlt['status_auth_taxivaxi'] == '3')
                        $rlt2['Current Booking Status'] = 'Assigned';
                    elseif ($rlt['status_auth_taxivaxi'] == '0') {
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                            $rlt2['Current Booking Status'] = 'Pending | Approver';
                        else
                            $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
                    }

                    $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                    $rlt2['Cancellation Charge'] = '0';
                    if ($rlt['is_cancelled'] == '1')
                        $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                    $rlt2['Transaction Charge'] = $rlt['surcharge'];
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (On Mgmt. Fee @18%)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                   /* $rlt2['Is Auto Approved'] = 'NA';
                    if ($rlt['is_auto_cleared_by_spoc'] == '1')
                        $rlt2['Is Auto Approved'] = 'Yes';
                    elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
                        $rlt2['Is Auto Approved'] = 'No';*/

                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                    $rlt2['Bill Date'] = $rlt['bill_date'];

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
    
    private function getBusBookingMIS() 
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        try {
            $query = "SELECT b.id, b.assessment_city, b.reason_of_booking, b.booking_email, b.billing_entity, 
                    b.reference_no as booking_id,b.pickup_city,b.drop_city,b.booking_datetime,b.assessment_code,
                    b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,
                    b.operator_name, b.operator_contact, 
                    b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,
                    b.taxivaxi_assign_time,b.pickup_datetime_taxivaxi,b.time_range,b.bus_type_priority_1,
                    b.bus_type_allocated,g.group_name,g.zone_name,ga.name `approver2_name`,b.pnr_number,
                    b.ticket_number, b.auth_reject_reason,b.taxivaxi_comment,
                    sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,
                    i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, i.is_cancelled, i.ticket,  
                    i.cancellation_charge, bill.bill_reference_no, DATE(bill.created_at) `bill_date`,
                    a.corporate_name
                    from bus_bookings `b`
                    INNER JOIN admins `a` ON b.admin_id = a.id 
                    INNER JOIN users `u` on u.id = b.user_id 
                    LEFT JOIN `groups` `g` on b.group_id = g.id 
                    LEFT JOIN group_authenticater `ga` on ga.id = g.authenticater_id 
                    LEFT JOIN subgroups `sg` on b.subgroup_id = sg.id 
                    LEFT JOIN subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                    LEFT JOIN bus_invoice i on i.booking_id = b.id 
                    LEFT JOIN bills `bill` on i.bill_id = bill.id 
                    where 1";

            if($admin_id != 'all')
            {
                $query .= " and b.admin_id = '$admin_id'";
            }
            if ($from_date && $to_date) {
                if ($date_type == "booking_date")
                    $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
                /* else
                  $query .= " and b.date_of_journey between '$from_date' and '$to_date'"; */
                else
                    $query .= " and 
                        (CASE is_assign	
                        WHEN 0 THEN b.date_of_journey between '$from_date' and '$to_date' 
                        WHEN 1 THEN b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'
                        END)";
            } 
            
            $query .= " order by b.id asc";

            //$response = array('success' => "0", 'error' => $query);
            //$this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];
                    if (($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1') && (strtotime($from_date) < time() && strtotime($to_date) < time()))
                        continue;
                    if (($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') && (strtotime($from_date) < time() && strtotime($to_date) < time()))
                        continue;

                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $rlt2['Client Name'] = $rlt['corporate_name'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Ticket'] = $rlt['ticket'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Assessment City'] = $rlt['assessment_city'];
                    $rlt2['Reason for Booking'] = $rlt['reason_of_booking'];
                    $rlt2['Zone'] = $rlt['zone_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];

                    

                    $rlt2['Approved Date'] = "";
                    $rlt2['Approved Time'] = "";

                    if ($rlt['auth_accept_time']) {
                        $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                        $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                    }

                    

                    $rlt2['From'] = $rlt['from_city'];
                    $rlt2['To'] = $rlt['to_city'];

                    if ($rlt['pickup_datetime_taxivaxi']) {
                        $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                        $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                    } else {
                        $time_range = $rlt['time_range'];
                        $journey_datetime = explode("::", $time_range)[1];
                        $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                        $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                    }

                    $passenger_names = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Passengers'] = $passenger_names;

                    

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }

                    $rlt2['Operator Name'] = $rlt['operator_name'];
                    $rlt2['Operator Contact'] = $rlt['operator_contact'];
                    $rlt2['PNR Number'] = $rlt['pnr_number'];
                    $rlt2['Ticket Number'] = $rlt['ticket_number'];
                    

                    $rlt2['Rejected By'] = "";
                    $rlt2['Reject Reason'] = "";
                    $rlt2['Reject Date'] = "";
                    $rlt2['Reject Time'] = "";
                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                        $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
                        $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];

                        if ($rlt['status_auth1'] == '2')
                            $rlt2['Rejected By'] = $rlt['approver1_name'];
                        else
                            $rlt2['Rejected By'] = $rlt['approver2_name'];

                        $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
                    } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                        $rlt2['Rejected By'] = "TaxiVaxi";
                        $rlt2['Reject Date'] = explode(' ', $rlt['taxivaxi_reject_time'])[0];
                        $rlt2['Reject Time'] = explode(' ', $rlt['taxivaxi_reject_time'])[1];
                        $rlt2['Reject Reason'] = $rlt['taxivaxi_comment'];
                    }

                    $rlt2['Current Booking Status'] = '';

                    if($rlt['is_billed'] == '1')
                    {
                            $rlt2['Current Booking Status'] = 'Billed';
                    }
                    elseif($rlt['tentative_bill_id'] > 0)
                    {
                            $rlt2['Current Booking Status'] = 'Shared for Validation';
                    }
                    elseif($rlt['is_invoice'] == '1')
                    {
                            $rlt2['Current Booking Status'] = 'Pending for Validation';
                    }
                    elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
                        $rlt2['Current Booking Status'] = 'Cancelled';
                    elseif ($rlt['status_auth_taxivaxi'] == '1')
                        $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
                    elseif ($rlt['status_auth_taxivaxi'] == '3')
                        $rlt2['Current Booking Status'] = 'Assigned';
                    elseif ($rlt['status_auth_taxivaxi'] == '0') {
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                            $rlt2['Current Booking Status'] = 'Pending | Approver';
                        else
                            $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
                    }

                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Cancellation Charge'] = '0';
                    if ($rlt['is_cancelled'] == '1')
                        $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (On Mgmt. Fee @18%)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                   /* $rlt2['Is Auto Approved'] = 'NA';
                    if ($rlt['is_auto_cleared_by_spoc'] == '1')
                        $rlt2['Is Auto Approved'] = 'Yes';
                    elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
                        $rlt2['Is Auto Approved'] = 'No';*/

                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                    $rlt2['Bill Date'] = $rlt['bill_date'];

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
$api = new ClientMIS();
$api->processApi();
