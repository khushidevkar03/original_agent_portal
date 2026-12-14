<?php

ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
require '../pdfcrowd.php';
require_once '../tcpdf/tcpdf.php';
include "../common.php";
include "../chat-api.php";
include "mail_templates.php";
include "ct_mail_templates.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
// require_once '../phpMailer/class.phpmailer.php';

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
//define("BASE_URL_IMG","http://business.tv/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");
// define("FLIGHT_TICKET_BASE", "https://demo.taxivaxi.com/images/flight_tickets/");

define("TAXIVAXI_FLIGHT_NUMBER", "8010412355, 8178001970");
define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
define("TAXIVAXI_FLIGHT_EMAILS", "flight@taxivaxi.com");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");

require '../../../vendor/autoload.php';

use Aws\S3\ObjectUploader;
use Aws\S3\S3Client;

define('AMAZON_BUCKET', 'aws-pdf-bucket');
define('AMAZON_REGION', 'us-east-2');
define('AMAZON_VERSION', '2006-03-01');
define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
define('AMAZON_SECRET', 'UQaKFSMnNbvH+T0cBjsOdThAhdyYVcNK/vl5vH+r');

class GENERATEBOOKING extends REST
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
     *  Database connection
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

    public function get_base_url()
    {
        $base_url = "https://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $http = "https://";
        }

        $base_url .= $_SERVER["SERVER_NAME"];
        return $base_url;
    }

    public function get_image_url()
    {
        $base_url = "http://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $http = "https://";
        }

        $base_url .= $_SERVER["SERVER_NAME"] . "/images/";
        return $base_url;
    }



    //----------------------------------Bookings-Company Admin------------------------------//

    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

    //Flight Booking
    public function addFlightBookings() {
        $headers = apache_request_headers();
        $access_token = isset($headers['Access-Token']) ? str_replace('Bearer ', '', $headers['Access-Token']) : null;

        $valid_access_token = '262ed951d856b4baa3698807aca0674f';

        if ($access_token !== $valid_access_token) {
            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');
            $this->response($this->json($response), 401);
            return;
        }
        try{
            $input = json_decode(file_get_contents('php://input'), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $response = array('success' => "0", 'error' => 'Invalid JSON format.');
                $this->response($this->json($response), 400); 
                return;
            }
        
            $required_fields = ['client_id','booking_details','price_details','flight_details'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field])) {
                    $response = array('success' => "0", 'error' => "Missing field: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $booking_fields = ['booking_id','flight_type', 'origin', 'destination', 'class', 'departure_date','return_date','no_of_passengers','project_code','booking_datetime','trip_type','vendor_ticket','cost_center_code','billing_entity','pnr_number','approval_time'];
            foreach ($booking_fields as $field) {
                if (!isset($input['booking_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $group_id = 245;
            $subgroup_id = 302;
            $approver_id = 0;
            $spoc_id = 534;
            $booking_id = isset($input['booking_details']['booking_id']) ? $input['booking_details']['booking_id'] : '';
            $flight_type = isset($input['booking_details']['flight_type']) ? $input['booking_details']['flight_type'] : '';
            $from_city = isset($input['booking_details']['origin']) ? $input['booking_details']['origin'] : '';
            $to_city = isset($input['booking_details']['destination']) ? $input['booking_details']['destination'] : '';
            $seat_type = isset($input['booking_details']['class']) ? $input['booking_details']['class'] : '';
            $departure_date = isset($input['booking_details']['departure_date']) ? $input['booking_details']['departure_date'] : '';
            $return_date = isset($input['booking_details']['return_date']) ? $input['booking_details']['return_date'] : '';
            $no_of_seats = isset($input['booking_details']['no_of_passengers']) ? $input['booking_details']['no_of_passengers'] : '';
            $project_code = isset($input['booking_details']['project_code']) ? $input['booking_details']['project_code'] : '';
            $reason_booking = isset($input['booking_details']['reason_booking']) ? $input['booking_details']['reason_booking'] : '';
            $spoc_comment = isset($input['booking_details']['comment']) ? $input['booking_details']['comment'] : '';
            $status_approver = 1;
            $status_auth_taxivaxi=3;
            $auth_accept_time = isset($input['booking_details']['approval_time']) ? $input['booking_details']['approval_time'] : '';
            $status = 'Assigned';
            $booking_datetime = isset($input['booking_details']['booking_datetime']) ? $input['booking_details']['booking_datetime'] : '';
            $usage_type = 'Flight';
            $auth_id = 8;
            $booking_email = isset($input['booking_details']['booking_email']) ? $input['booking_details']['booking_email'] : '';
            $zone_name =isset($input['booking_details']['zone_name']) ? $input['booking_details']['zone_name'] : '';
            $trip_type = isset($input['booking_details']['trip_type']) ? $input['booking_details']['trip_type'] : '';
            $vendor_ticket = isset($input['booking_details']['vendor_ticket']) ? $input['booking_details']['vendor_ticket'] : '';
            $cost_center_code = isset($input['booking_details']['cost_center_code']) ? $input['booking_details']['cost_center_code'] : '';
            $billing_entity = isset($input['booking_details']['billing_entity']) ? $input['booking_details']['billing_entity'] : '';
            $portal_used = 'Traversia';
            $pnr_number = isset($input['booking_details']['pnr_number']) ? $input['booking_details']['pnr_number'] : '';
            $vendor_bill_no = isset($input['booking_details']['vendor_bill_no']) ? $input['booking_details']['vendor_bill_no'] : '';
            
            // Validate 'price_details' section
            $price_fields = ['seat_charges', 'meal_charges', 'extra_baggage_charges', 'fast_forward_charges', 'vip_service_charges', 'gst', 'tax_and_fees', 'mark_up_price','service_fees','tax_on_service_fees','airfare_charge','baggage_charges'];
            foreach ($price_fields as $field) {
                if (!isset($input['price_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in price_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            //Price Details
            $client_ticket_price = isset($input['price_details']['client_ticket_price']) ? $input['price_details']['client_ticket_price'] : 0;
            $mmt_fare = 0;
            $seat_charges = isset($input['price_details']['seat_charges']) ? $input['price_details']['seat_charges'] : '';
            $meal_charges = isset($input['price_details']['meal_charges']) ? $input['price_details']['meal_charges'] : '';
            $extra_baggage_charges = isset($input['price_details']['extra_baggage_charges']) ? $input['price_details']['extra_baggage_charges'] : '';
            $fast_forward_charges = isset($input['price_details']['fast_forward_charges']) ? $input['price_details']['fast_forward_charges'] : '';
            $vip_service_charges = isset($input['price_details']['vip_service_charges']) ? $input['price_details']['vip_service_charges'] : '';
            $gst = isset($input['price_details']['gst']) ? $input['price_details']['gst'] : '';
            $tax_and_fees = isset($input['price_details']['tax_and_fees']) ? $input['price_details']['tax_and_fees'] : '';
            $mark_up_price = isset($input['price_details']['mark_up_price']) ? $input['price_details']['mark_up_price'] : '';
            $service_fees = isset($input['price_details']['service_fees']) ? $input['price_details']['service_fees'] : '';
            $tax_percentage_on_service_fees = isset($input['price_details']['tax_percentage_on_service_fees']) ? $input['price_details']['tax_percentage_on_service_fees'] : 0;
            $tax_on_service_fees = isset($input['price_details']['tax_on_service_fees']) ? $input['price_details']['tax_on_service_fees'] : '';
            $date_change_charges = isset($input['price_details']['date_change_charges']) ? $input['price_details']['date_change_charges'] : 0;
            $total_ex_tax_fees = isset($input['price_details']['airfare_charge']) ? $input['price_details']['airfare_charge'] : '';
            $baggage_policy = isset($input['price_details']['baggage_charges']) ? $input['price_details']['baggage_charges'] : '';
            

            if (!isset($input['flight_details']['no_of_stops'])) {
                $response = array('success' => "0", 'error' => "Missing field in flight_details: no_of_stops.");
                $this->response($this->json($response), 400);
                return;
            }

            if (!isset($input['flight_details']['no_of_stops_return'])) {
                $response = array('success' => "0", 'error' => "Missing field in flight_details: no_of_stops_return.");
                $this->response($this->json($response), 400);
                return;
            }

            $no_of_stops = isset($input['flight_details']['no_of_stops']) ? $input['flight_details']['no_of_stops'] : 0;
            $no_of_stops_return = isset($input['flight_details']['no_of_stops_return']) ? $input['flight_details']['no_of_stops_return'] : 0;
            $total_passengers = isset($input['booking_details']['no_of_passengers']) ? $input['booking_details']['no_of_passengers'] : 0;

            $external_corporate_id=$input['client_id'];
            $query_p = "SELECT id FROM admins WHERE external_corporate_id = '$external_corporate_id'";
            $sql = mysqli_query($this->db,$query_p);
            $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $admin_id = $details['id'];

            $departure_datetime_taxivaxi =  $input['flight_details']['details'][0]['departure_datetime'];
            $departure_point_taxivaxi = $input['flight_details']['details'][0]['origin_code'];
            $flight_number = $input['flight_details']['details'][0]['flight_no'];
            //Add Flight booking
            $insert_query = "INSERT into flight_bookings(external_booking_id,admin_id, group_id, subgroup_id,approver_id,user_id, from_city, to_city, seat_type, departure_date, return_date,no_of_seats,assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,taxivaxi_user_id, billing_entity, booking_email, tr_no, zone_name, trip_type,flight_type,pnr_number,portal_used,no_of_stops,is_assign,no_of_stops_return,client_fare,mmt_fare,status_auth_taxivaxi,departure_datetime_taxivaxi,departure_point_taxivaxi,flight_number) VALUES ('$booking_id','$admin_id', '$group_id', '$subgroup_id','$approver_id','$spoc_id', '$from_city', '$to_city', '$seat_type','$departure_date','$return_date', $no_of_seats,'$project_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time','$status', '$booking_datetime', '$usage_type','$auth_id', '$billing_entity', '$booking_email', '$project_code','$zone_name','$trip_type','$flight_type','$pnr_number','$portal_used','$no_of_stops',1,'$no_of_stops_return','$client_ticket_price','$mmt_fare','$status_auth_taxivaxi','$departure_datetime_taxivaxi','$departure_point_taxivaxi','$flight_number')";

            mysqli_query($this->db, $insert_query);
            $insert_id = mysqli_insert_id($this->db);
            $reference_no = "TV" . "FLY" . str_pad($insert_id, 4, "0", STR_PAD_LEFT);

            $query = "UPDATE flight_bookings set reference_no = '$reference_no' where id = '$insert_id'";
            mysqli_query($this->db, $query);

            $flights = array();
            $return_flights = array();

            //Onward and return flight and also passengers
            foreach ($input['flight_details']['details'] as $i => $flight) {
                $this->validateSection($flight, '', ['flight_no', 'airline', 'cabin_baggage', 'checkin_baggage', 'origin_code', 'destination_code', 'departure_datetime', 'arrival_datetime', 'pnr', 'is_return']);
                $flight_no = isset($flight['flight_no']) ? $flight['flight_no'] : '';
                $airline = isset($flight['airline']) ? $flight['airline'] : '';
                $cabin_baggage = isset($flight['cabin_baggage']) ? $flight['cabin_baggage'] : '';
                $checkin_baggage = isset($flight['checkin_baggage']) ? $flight['checkin_baggage'] : '';
                $origin_code = isset($flight['origin_code']) ? $flight['origin_code'] : '';
                $destination_code = isset($flight['destination_code']) ? $flight['destination_code'] : '';
                $departure_time = isset($flight['departure_datetime']) ? $flight['departure_datetime'] : '';
                $arrival_time = isset($flight['arrival_datetime']) ? $flight['arrival_datetime'] : '';
                $pnr = isset($flight['pnr']) ? $flight['pnr'] : '';
                $is_return = isset($flight['is_return']) ? $flight['is_return'] : '';
                
                if($is_return == '1'){
                    $return_flights[$i]['from_city'] = $origin_code;
                    $return_flights[$i]['to_city'] = $destination_code;
                    $return_flights[$i]['departure_datetime'] = $departure_time;
                    $return_flights[$i]['arrival_datetime'] = $arrival_time;
                    $return_flights[$i]['flight_name'] = $airline;
                    $return_flights[$i]['checked_bg'] = $checkin_baggage;
                    $return_flights[$i]['cabin_bg'] = $cabin_baggage;
                    $return_flights[$i]['flight_no'] = $flight_no;
                    $return_flights[$i]['pnr_no'] = $pnr;
                    $return_flights[$i]['gst_k3'] = $this->_request['gst_k3'];
                    $return_flights[$i]['total'] = $this->_request['total'];
                    $return_flights[$i]['seat_type'] = $seat_type;
                }else{
                    $flights[$i]['from_city'] = $origin_code;
                    $flights[$i]['to_city'] = $destination_code;
                    $flights[$i]['departure_datetime'] = $departure_time;
                    $flights[$i]['arrival_datetime'] = $arrival_time;
                    $flights[$i]['flight_name'] = $airline;
                    $flights[$i]['checked_bg'] = $checkin_baggage;
                    $flights[$i]['cabin_bg'] = $cabin_baggage;
                    $flights[$i]['flight_no'] = $flight_no;
                    $flights[$i]['pnr_no'] = $pnr;
                    $flights[$i]['gst_k3'] = $this->_request['gst_k3'];
                    $flights[$i]['total'] = $this->_request['total'];
                    $flights[$i]['seat_type'] = $seat_type;
                }
                

                $flights_query = "INSERT into flight_booking_flights(booking_id,flight_name,flight_no, pnr_no, from_city,to_city,departure_datetime, arrival_datetime, is_return, seat_type, cabin_luggage, checked_in_luggage) VALUES ('$insert_id','$airline','$flight_no', '$pnr', '$origin_code','$destination_code','$departure_time', '$arrival_time', '$is_return', '$seat_type','$cabin_baggage','$checkin_baggage')";

                mysqli_query($this->db, $flights_query);
                $flights_id = mysqli_insert_id($this->db);

                foreach ($flight['passenger_details'] as $j => $passenger) {
                    $this->validateSection($passenger, '', ['emp_id','seat_no','ticket_no','addons']);
                   
                    $query_p = "SELECT people_cid FROM people WHERE external_people_id = '".$passenger['emp_id']."'";
                    $sql = mysqli_query($this->db,$query_p);
                    $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $emp_id = $details['people_cid'];

                    $seat_no = isset($passenger['seat_no']) ? $passenger['seat_no'] : '';
                    $ticket_no = isset($passenger['ticket_no']) ? $passenger['ticket_no'] : '';
                    $addons = isset($passenger['addons']) ? $passenger['addons'] : '';
                   
                    $query_p = "SELECT id FROM people WHERE people_cid = '$emp_id'";
                    $sql = mysqli_query($this->db,$query_p);
                    
                    $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $people_id = $details['id'];

                    if($is_return == '1'){
                        $return_flights[$i]['people'][$j]['people_id'] = $people_id;
                        $return_flights[$i]['people'][$j]['ticket_no'] = $ticket_no;
                        $return_flights[$i]['people'][$j]['meal_include'] = $addons;
                    }else{
                        $flights[$i]['people'][$j]['people_id'] = $people_id;
                        $flights[$i]['people'][$j]['ticket_no'] = $ticket_no;
                        $flights[$i]['people'][$j]['meal_include'] = $addons;
                    }

                    
                    $checke_id = "SELECT id FROM people_flight_bookings WHERE booking_id = '$insert_id' AND people_id = '$people_id'";
                    $sql_id = mysqli_query($this->db,$checke_id);

                    if (!mysqli_num_rows($sql_id) > 0) {
                        $q = "INSERT into people_flight_bookings (booking_id, people_id) VALUES ('$insert_id', '$people_id')";
                        mysqli_query($this->db, $q);
                    }

                    
                    $flights_query = "INSERT into flight_passenger_details (flight_booking_flight_id,seat_no,ticket_no, people_id, meal_include) VALUES ('$flights_id','$seat_no','$ticket_no', '$people_id', '$addons')";
                    mysqli_query($this->db, $flights_query);

                }
            }
          
            $passenger_name_contact_no_new = '';
            $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_flight_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$insert_id'");
         
            if(mysqli_num_rows($sql) > 0)
            {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $passenger_name_contact_no_new .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";
                }
                $passenger_name_contact_no_new = rtrim($passenger_name_contact_no_new,"<br>");

                mysqli_query($this->db, "UPDATE flight_bookings set passenger_details = '$passenger_name_contact_no_new' where id = '$insert_id'");

            }

           

            mysqli_query($this->db, "INSERT INTO flight_charges_paid_by_taxivaxi (booking_id, date_change_charges, meal_charges, seat_charges, extra_baggage_charges, fast_forward_charges, vip_service_charges) VALUES ('$insert_id', '$date_change_charges', '$meal_charges', '$seat_charges', '$extra_baggage_charges', '$fast_forward_charges', '$vip_service_charges')");

            $sql = mysqli_query($this->db, "SELECT * from flight_charges_paid_by_taxivaxi where flight_charges_paid_by_taxivaxi.booking_id = '$insert_id' ORDER BY booking_id DESC LIMIT 1");
                while ($rltt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $paid_by_taxivaxi_charges[] = $rltt;
                }

            // get all booking data 
            $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.flight_mgmt_fee,a.flight_mgmt_fee_international,
            a.flight_mgmt_fee_business, a.flight_mgmt_fee_web_checkin, a.billing_state_id, a.notification_to_passengers,
            u.user_name, u.email `user_email`, u.user_contact,u.user_cid,
            p.people_name,p.people_contact,p.people_email,p.has_dummy_email, ssi.sender_id `sms_sender_id`
            from flight_bookings `b`
            left join users `u` on b.user_id = u.id
            left join people_flight_bookings `pb` on pb.booking_id = b.id
            left join people `p` on pb.people_id = p.id
            left join admins `a` on b.admin_id = a.id
            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
            where  b.id = '$insert_id' LIMIT 1");
            $resultb = $resultb;
            $booking_details = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
            $sms_sender_id = $booking_details['sms_sender_id'];
            $flight_mgmt_fee = $booking_details['flight_mgmt_fee'];

            $sqlp = mysqli_query($this->db, "SELECT p.* FROM people p INNER JOIN people_flight_bookings pb ON p.id = pb.people_id WHERE pb.booking_id = '$insert_id'");
            while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                $people[] = $rltp;
            }

            $booking_details['People'] = $people;
            $booking_details['total_ex_tax_fees'] = $total_ex_tax_fees;
            $booking_details['tax_and_fees'] = $tax_and_fees;
            $booking_details['gst_k3'] = $gst;
            $booking_details['pnr_number'] = $pnr_number;

            $total = $total_ex_tax_fees + $tax_and_fees + $gst + $date_change_charges + $seat_charges + $meal_charges + $extra_baggage_charges + $fast_forward_charges + $vip_service_charges;

            $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
            if ($flight_type == 'Domestic') {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
            } else {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee_international']; //Percentage
                if ($admin_id == 1) {
                    $flight_mgmt_fee = (($total / $no_of_seats) * $flight_mgmt_fee) / 100;
                }

            }

            if ($flight_mgmt_fee < $resultb['flight_mgmt_fee']) {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
            }

            if ($seat_type == 'Business') {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee_business'];
            }

            if ($resultb['usage_type'] == 'Web Checkin') {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee_web_checkin'];
            }

            if ($trip_type == 'Round Trip')
            //If Round Trip
            {
                $flight_mgmt_fee = $flight_mgmt_fee * 2;
            }

            $flight_mgmt_fee = round($flight_mgmt_fee * $no_of_seats, 2);

            $taxivaxi_tax_rate = 18;

            $mgmt_fee_igst_rate = 18; //floatval($this->_request['mgmt_fee_igst_rate']);
            $mgmt_fee_cgst_rate = 9; //floatval($this->_request['mgmt_fee_cgst_rate']);
            $mgmt_fee_sgst_rate = 9; //floatval($this->_request['mgmt_fee_sgst_rate']);
            $mgmt_fee_igst = ($taxivaxi_charge * $mgmt_fee_igst_rate) / 100; //floatval($this->_request['mgmt_fee_igst']);
            $mgmt_fee_cgst = ($taxivaxi_charge * $mgmt_fee_cgst_rate) / 100; //floatval($this->_request['mgmt_fee_cgst']);
            $mgmt_fee_sgst = ($taxivaxi_charge * $mgmt_fee_sgst_rate) / 100; //floatval($this->_request['mgmt_fee_sgst']);

            $billing_state_id = $booking_details['billing_state_id'];
            if ($billing_state_id != 35) {
                // If not Delhi
                $mgmt_fee_cgst_rate = 0;
                $mgmt_fee_sgst_rate = 0;
                $mgmt_fee_igst = ($flight_mgmt_fee * $mgmt_fee_igst_rate) / 100;
                $taxivaxi_tax_charge = $mgmt_fee_igst;
            } else {
                $mgmt_fee_igst_rate = 0;
                $mgmt_fee_cgst = ($flight_mgmt_fee * $mgmt_fee_cgst_rate) / 100;
                $mgmt_fee_sgst = ($flight_mgmt_fee * $mgmt_fee_sgst_rate) / 100;
                $taxivaxi_tax_charge = $mgmt_fee_cgst + $mgmt_fee_sgst;
            }

            
            $sub_total = $total + $flight_mgmt_fee + $taxivaxi_tax_charge;
            $booking_details['total'] = $total;
            $booking_details['mgmt_fee_cgst_rate'] = $mgmt_fee_cgst_rate;
            $booking_details['mgmt_fee_sgst_rate'] = $mgmt_fee_sgst_rate;
            $booking_details['mgmt_fee_igst_rate'] = $mgmt_fee_igst_rate;
            $booking_details['mgmt_fee_cgst'] = $mgmt_fee_cgst;
            $booking_details['mgmt_fee_sgst'] = $mgmt_fee_sgst;
            $booking_details['mgmt_fee_igst'] = $mgmt_fee_igst;
            $booking_details['taxivaxi_charge'] = $flight_mgmt_fee;
            $booking_details['sub_total'] = $sub_total;
            $booking_details['baggage_policy'] = $baggage_policy;
            $booking_details['is_pricing_display'] = 0;

            // tikcet and voucher
            $ticket_html = '';
            $voucher_html = '';

            $rlta = mysqli_query($this->db, "SELECT * from airlines where airline_short_name = '$airline' and flightType='$flight_type' LIMIT 1");
            while ($rlta = mysqli_fetch_array($rlta, MYSQLI_ASSOC)) {
                $airlineDetails[] = $rlta;
            }
            
            $booking_details['paid_by_taxivaxi_charges'] = $paid_by_taxivaxi_charges;
            if ($sms_sender_id == 'TLPARO') {
                $ticket_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);
            } else if ($sms_sender_id == 'TXIVXI'){
                $ticket_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
               
            } else if ($sms_sender_id == 'COTRAV'){
                $ticket_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
            }

            if ($sms_sender_id == 'TLPARO') {
                $voucher_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);
            } else if ($sms_sender_id == 'TXIVXI'){
                $voucher_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
            } else if ($sms_sender_id == 'COTRAV'){
                $voucher_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
            }

            
            $file_path = $this->createPDF($booking_details, $ticket_html, 0, 0);
            

            $file_name = basename($file_path);
            $ticket = $this->get_image_url() . "flight_tickets/" . $file_name;

            $voucher_file_path = $this->createPDF($booking_details, $voucher_html, 0, 1);
            $voucher_file_name = basename($voucher_file_path);
            $voucher = $this->get_image_url() . "flight_tickets/" . $voucher_file_name;

            // $paid_by_taxivaxi = $client_ticket_price - $mark_up_price;
            $paid_by_taxivaxi = $mark_up_price;
            //Invoice created
            mysqli_query($this->db, "INSERT INTO flight_invoice (booking_id,ticket,voucher,vendor_ticket,total,taxivaxi_charge,taxivaxi_tax_rate,mgmt_fee_igst_rate,mgmt_fee_cgst_rate,mgmt_fee_sgst_rate,mgmt_fee_igst,mgmt_fee_cgst,mgmt_fee_sgst,taxivaxi_tax_charge,sub_total,created_by,paid_by_taxivaxi, tax_and_fees, total_ex_tax_fees, gst_k3) VALUES 
            ('$insert_id','$ticket', '$voucher', '$vendor_ticket','$total','$flight_mgmt_fee','$taxivaxi_tax_rate','$mgmt_fee_igst_rate','$mgmt_fee_cgst_rate','$mgmt_fee_sgst_rate','$mgmt_fee_igst','$mgmt_fee_cgst','$mgmt_fee_sgst','$taxivaxi_tax_charge','$sub_total','$auth_id','$paid_by_taxivaxi','$tax_and_fees','$total_ex_tax_fees','$gst')");

            $invoice_id = mysqli_insert_id($this->db);

            mysqli_query($this->db, "UPDATE flight_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Invoice Created' where id = '$insert_id'");

            mysqli_query($this->db, "INSERT INTO flight_invoice_log (booking_id,ticket_price,paid_by_taxivaxi,created_by) VALUES ('$insert_id','$total','$paid_by_taxivaxi','$auth_id')");

            $success = ['success' => "1", "error" => "","response" => "Booking ID '$reference_no' Generated Successfully"];
            $this->response($this->json($success), 200);

        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function addHotelBookings() {
        $headers = apache_request_headers();
        $access_token = isset($headers['Access-Token']) ? str_replace('Bearer ', '', $headers['Access-Token']) : null;

        $valid_access_token = '262ed951d856b4baa3698807aca0674f';

        if ($access_token !== $valid_access_token) {
            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');
            $this->response($this->json($response), 401);
            return;
        }
        try{
            $input = json_decode(file_get_contents('php://input'), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $response = array('success' => "0", 'error' => 'Invalid JSON format.');
                $this->response($this->json($response), 400); 
                return;
            }
        
            $required_fields = ['company','booking_details','price_details'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field])) {
                    $response = array('success' => "0", 'error' => "Missing field: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $company_fields = ['company_name', 'company_code', 'contact_person_email', 'contact_person_contact_no', 'contact_person_name'];
            foreach ($company_fields as $field) {
                if (!isset($input['company'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in company: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $booking_fields = ['booking_id','from_city','project_code','cost_center_code','check_in_date', 'check_out_date', 'billing_entity', 'room_occupancy', 'seller_voucher','voucher_number'];
            foreach ($booking_fields as $field) {
                if (!isset($input['booking_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $booking_fields1 = ['assigned_hotel', 'assigned_room_type','assigned_hotel_address','hotel_contact','hotel_email','is_ac_room', 'is_prepaid_booking','assigned_hotel_city'];
            foreach ($booking_fields1 as $field) {
                if (!isset($input['booking_details']['hotel_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $booking_fields2 = ['is_vendor_registered','vendor_gst_id', 'vendor_bill_no','vendor_bill_date','sac_code'];
            foreach ($booking_fields2 as $field) {
                if (!isset($input['booking_details']['vendor_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $price_fields = [ 'room_price', 'vendor_room_nights', 'mark_up_price'];
            foreach ($price_fields as $field) {
                if (!isset($input['price_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in price_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }


            $com_name = isset($input['company']['company_name']) ? $input['company']['company_name'] : '';
            $com_code = isset($input['company']['company_code']) ? $input['company']['company_code'] : '';
            $com_person_code = isset($input['company']['contact_person_code']) ? $input['company']['contact_person_code'] : '';
            $com_person_email = isset($input['company']['contact_person_email']) ? $input['company']['contact_person_email'] : ''; 
            $com_person_contact = isset($input['company']['contact_person_contact_no']) ? $input['company']['contact_person_contact_no'] : '';
            $com_person_name = isset($input['company']['contact_person_name']) ? $input['company']['contact_person_name'] : '';

            $group_id = 245;
            $subgroup_id = 302;
            $approver_id = 0;
            $spoc_id = 534;
            $auth_id = 8;
            $vendor_invoice_comment =  isset($input['booking_details']['vendor_invoice_comment']) ? $input['booking_details']['vendor_invoice_comment'] : '';
            $taxivaxi_comment = isset($input['booking_details']['taxivaxi_comment']) ? $input['booking_details']['taxivaxi_comment'] : '';
            $is_offline = isset($input['booking_details']['is_offline']) ? $input['booking_details']['is_offline'] : '';
            $booking_email = isset($input['booking_details']['booking_email']) ? $input['booking_details']['booking_email'] : '';
            $zone_name = isset($input['booking_details']['zone_name']) ? $input['booking_details']['zone_name'] : '';
            $booking_id = isset($input['booking_details']['booking_id']) ? $input['booking_details']['booking_id'] : '';
            $from_city = isset($input['booking_details']['from_city']) ? $input['booking_details']['from_city'] : '';
            $city = isset($input['booking_details']['assigned_hotel_city']) ? $input['booking_details']['assigned_hotel_city'] : '';
            $no_of_seats = isset($input['booking_details']['no_of_seats']) ? $input['booking_details']['no_of_seats'] : '';
            $booking_datetime = isset($input['booking_details']['booking_datetime']) ? $input['booking_details']['booking_datetime'] : '';
            $project_code = isset($input['booking_details']['project_code']) ? $input['booking_details']['project_code'] : '';
            $cost_center_code = isset($input['booking_details']['cost_center_code']) ? $input['booking_details']['cost_center_code'] : '';
            $check_in_date = isset($input['booking_details']['check_in_date']) ? $input['booking_details']['check_in_date'] : '';
            $check_out_date = isset($input['booking_details']['check_out_date']) ? $input['booking_details']['check_out_date'] : '';
            $billing_entity = isset($input['booking_details']['billing_entity']) ? $input['booking_details']['billing_entity'] : '';
            $room_occupancy = isset($input['booking_details']['room_occupancy']) ? $input['booking_details']['room_occupancy'] : '';
            $portal_used = 'Traversia';
            $seller_voucher = isset($input['booking_details']['seller_voucher']) ? $input['booking_details']['seller_voucher'] : '';
            $voucher_number = isset($input['booking_details']['voucher_number']) ? $input['booking_details']['voucher_number'] : '';
            $assigned_hotel = isset($input['booking_details']['hotel_details']['assigned_hotel']) ? $input['booking_details']['hotel_details']['assigned_hotel'] : '';
            $assigned_room_type = isset($input['booking_details']['hotel_details']['assigned_room_type']) ? $input['booking_details']['hotel_details']['assigned_room_type'] : '';
            $assigned_hotel_address = isset($input['booking_details']['hotel_details']['assigned_hotel_address']) ? $input['booking_details']['hotel_details']['assigned_hotel_address'] : '';
            $hotel_contact = isset($input['booking_details']['hotel_details']['hotel_contact']) ? $input['booking_details']['hotel_details']['hotel_contact'] : '';
            $nearby_location = isset($input['booking_details']['hotel_details']['hotel_contact']) ? $input['booking_details']['hotel_details']['hotel_contact'] : '';
            $hotel_email = isset($input['booking_details']['hotel_details']['hotel_email']) ? $input['booking_details']['hotel_details']['hotel_email'] : '';
            $breakfast = isset($input['booking_details']['hotel_details']['breakfast']) ? $input['booking_details']['hotel_details']['breakfast'] : '';
            $meal_plan = isset($input['booking_details']['hotel_details']['meal_plan']) ? $input['booking_details']['hotel_details']['meal_plan'] : '';
            $is_ac_room = isset($input['booking_details']['hotel_details']['is_ac_room']) ? $input['booking_details']['hotel_details']['is_ac_room'] : '';
            $extra_bed = isset($input['booking_details']['hotel_details']['extra_bed']) ? $input['booking_details']['hotel_details']['extra_bed'] : '';
            $is_prepaid_booking = isset($input['booking_details']['hotel_details']['is_prepaid_booking']) ? $input['booking_details']['hotel_details']['is_prepaid_booking'] : '';
            $is_vendor_registered = isset($input['booking_details']['vendor_details']['is_vendor_registered']) ? $input['booking_details']['vendor_details']['is_vendor_registered'] : '';
            $vendor_gst_id = isset($input['booking_details']['vendor_details']['vendor_gst_id']) ? $input['booking_details']['vendor_details']['vendor_gst_id'] : '';
            $vendor_bill_no = isset($input['booking_details']['vendor_details']['vendor_bill_no']) ? $input['booking_details']['vendor_details']['vendor_bill_no'] : '';
            $vendor_bill_date = isset($input['booking_details']['vendor_details']['assigned_hotel_address']) ? $input['booking_details']['vendor_details']['vendor_bill_date'] : '';
            $sac_code = isset($input['booking_details']['vendor_details']['sac_code']) ? $input['booking_details']['vendor_details']['sac_code'] : '';
            $agent_id = $voucher_number;
            $status = 'Assigned';
            $is_vendor_gst_applicable = isset($input['booking_details']['vendor_details']['is_vendor_gst_applicable']) ? $input['booking_details']['vendor_details']['is_vendor_gst_applicable'] : 0;

            //Price 
            $room_price = isset($input['price_details']['room_price']) ? $input['price_details']['room_price'] : 0;
            $vendor_room_nights = isset($input['price_details']['vendor_room_nights']) ? $input['price_details']['vendor_room_nights'] : 0;
            $mark_up_price = isset($input['price_details']['vendor_tax_paid_to']) ? $input['price_details']['vendor_tax_paid_to'] : 0;
            $vendor_taxable_amount = isset($input['price_details']['vendor_taxable_amount']) ? $input['price_details']['vendor_taxable_amount'] : 0;
            $vendor_non_taxable_amount = isset($input['price_details']['vendor_non_taxable_amount']) ? $input['price_details']['vendor_non_taxable_amount'] : 0;
            $vendor_tax_amount = isset($input['price_details']['vendor_tax_amount']) ? $input['price_details']['vendor_tax_amount'] : 0;
            $vendor_tax_category = isset($input['price_details']['vendor_tax_category']) ? $input['price_details']['vendor_tax_category'] : 0;
            $commission_earned = isset($input['price_details']['commission_earned']) ? $input['price_details']['commission_earned'] : 0;
            

            
            $query_p = "SELECT id FROM admins WHERE corporate_name = '$com_name' AND corporate_code = '$com_code' AND email = '$com_person_email' AND contact_no = '$com_person_contact' AND contact_name = '$com_person_name'";
            $sql = mysqli_query($this->db,$query_p);

            $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $admin_id = $details['id'];

            
            $city_p = "SELECT id FROM cities WHERE name = '$city'";
            $city_sql = mysqli_query($this->db,$city_p);

            $city_details = mysqli_fetch_array($city_sql, MYSQLI_ASSOC);
            $city_id = $city_details['id'];
            
            $hotel_p = "SELECT id FROM hotels WHERE city_id = '$city_id' AND hotel_name = '$assigned_hotel' AND hotel_email = '$hotel_email' AND hotel_contact = '$hotel_contact'";
            $hotel_sql = mysqli_query($this->db,$hotel_p);

            $hotel_details = mysqli_fetch_array($hotel_sql, MYSQLI_ASSOC);
            $hotel_id = $hotel_details['id'];

            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code, corporate_name FROM admins WHERE id='$admin_id'");
            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
            $has_auth_level = $rlt_auth_check['has_auth_level'];
            $corporate_code = $rlt_auth_check['corporate_code'];
            $corporate_name = $rlt_auth_check['corporate_name'];
            

            $query = "INSERT into hotel_bookings (external_booking_id,room_type, room_type_2,from_city,city,city_id,booking_date,arrival_datetime, dep_datetime, arrival_details, days, tr_no, contact_1, daily_breakfast,user_id,admin_id,group_id, subgroup_id,  no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time, billing_entity, is_offline, taxivaxi_user_id, booking_email, zone_name) values ('$booking_id','$assigned_room_type','$room_type_2','$from_city', '$city', '$city_id','$check_in_date', '$check_out_date', '$arrival_details','$days', '$project_code', '$hotel_contact', '$breakfast', '$booking_datetime', '$spoc_id','$admin_id','$group_id', '$subgroup_id', '$no_of_seats','$nearby_location','$project_code','$room_occupancy','$extra_bed','Booking Requested','1','0','$booking_datetime', '$billing_entity','$is_offline', '$auth_id','$booking_email','$zone_name')";
            
            mysqli_query($this->db, $query);
            $insert_id = mysqli_insert_id($this->db);
            $reference_no = "TV" . $corporate_code . "HTL" . $insert_id;

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set reference_no = '$reference_no',voucher_number = '$voucher_number',assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact',assigned_hotel_address = '$assigned_hotel_address', is_assign = 1,meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id' WHERE id = '$insert_id'");

            foreach ($input['passenger_details'] as $passenger) {
                $this->validateSection($passenger, '', ['name','emp_id','phone','traveler_type','gender','dob','email']);

                $name = isset($passenger['name']) ? $passenger['name'] : '';
                $emp_id = isset($passenger['emp_id']) ? $passenger['emp_id'] : '';
                $phone = isset($passenger['phone']) ? $passenger['phone'] : '';
                $traveler_type = isset($passenger['traveler_type']) ? $passenger['traveler_type'] : '';
                $gender = isset($passenger['gender']) ? $passenger['gender'] : '';
                $dob = isset($passenger['dob']) ? $passenger['dob'] : '';
                $email = isset($passenger['email']) ? $passenger['email'] : '';
                $addressdetails = isset($passenger['address']['addressdetails']) ? $passenger['address']['addressdetails'] : '';
                $street = isset($passenger['address']['street']) ? $passenger['address']['street'] : '';
                $person_city = isset($passenger['address']['city']) ? $passenger['address']['city'] : '';
                $state = isset($passenger['address']['state']) ? $passenger['address']['state'] : '';
                $postalcode = isset($passenger['address']['postalcode']) ? $passenger['address']['postalcode'] : '';
                $countrycode = isset($passenger['address']['countrycode']) ? $passenger['address']['countrycode'] : '';

                $query_p = "SELECT id FROM people WHERE people_cid = '$emp_id' AND people_email = '$email'";
                $sql = mysqli_query($this->db,$query_p);
                    
                $details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $people_id = $details['id'];
                
                $q = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$insert_id', '$people_id')";
                mysqli_query($this->db, $q);

            }

            $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 
                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 
                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 
                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,
                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, 
                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 
                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`
                    from hotel_bookings `b`
                    left join hotel_invoice `i` on b.invoice_id = i.id
                    left join users `u` on b.user_id = u.id
                    left join people_hotel_bookings `pb` on pb.booking_id = b.id
                    left join people `p` on pb.people_id = p.id
                    left join room_types `rt` on b.assigned_room_type = rt.name
                    left join admins `a` on b.admin_id = a.id
                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    where  b.id = '$insert_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                
                $booking_details = $resultb;
                $is_vendor_registered = $booking_details['is_vendor_registered'];
                $vendor_gst_id = $booking_details['vendor_gst_id'];
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];

                if ($admin_id != '1') {
                    $booking_details['room_type_name'] = $assigned_room_type;
                }
                if ($booking_details['is_ac_room'] == '0') {
                    $booking_details['is_ac_room'] = "No";
                } else {
                    $booking_details['is_ac_room'] = "Yes";
                }

            $booking_details['voucher_number'] = $voucher_number;

            $oes = array();
            $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$insert_id' ORDER BY pb.id");

            if (mysqli_num_rows($sqlp) > 0) {
                while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                    $oes[] = $rltp;
                }
            }
            $booking_details['People'] = $oes;

            $voucher = '';

            if ($status == 'Assigned') { //If not TBA Booking, Generate Voucher
                if ($sms_sender_id == 'TXIVXI'){
                    $voucher_html = $this->createVoucherHTML($booking_details);
                    $file_path = $this->createPDF($booking_details, $voucher_html);
                }else if ($sms_sender_id == 'COTRAV'){
                    $voucher_html = $this->createCotravVoucherHTML($booking_details);
                    $file_path = $this->createCotravPDF($booking_details, $voucher_html);
                }
                    
                $voucher = BASE_URL_IMG . "hotel_vouchers/" . $reference_no . '.pdf';
            }
           
            $taxivaxi_tax_rate = 18;
            $is_hotel_mgmt_fee_per_booking = $resultb['is_hotel_mgmt_fee_per_booking'];
            $days = $booking_details['days'];
            $hotel_mgmt_fee = 0;

            $bucket_price = 0;
            if ($no_of_seats == '1') {
                $bucket_price = $resultb['price_1'];
            } elseif ($no_of_seats == '2') {
                $bucket_price = $resultb['price_2'];
            }

            if($admin_id == '1')
                $room_price = $bucket_price * $days;

            $per_day_price = $room_price / $days;

            $total_ex_tax = $room_price;

            $room_igst = 0;
            $room_cgst = 0;
            $room_sgst = 0;
            $room_igst_rate = 0;
            $room_cgst_rate = 0;
            $room_sgst_rate = 0;

            if($admin_id != '1')
                $room_igst_rate = 18;

            $room_igst = ($room_igst_rate * $total_ex_tax) / 100;
            $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;
            $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;

            $tax_on_room = $room_cgst + $room_igst + $room_sgst;

            $total = $total_ex_tax + $tax_on_room;

            if ($days > 14) {
                $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];
            } elseif ($days > 7) {
                $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];
            } else {
                $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];
            }

            $billing_state_id = $booking_details['billing_state_id'];
            $mgmt_fee_igst = 0;
            $mgmt_fee_cgst = 0;
            $mgmt_fee_sgst = 0;
            $mgmt_fee_igst_rate = 0;
            $mgmt_fee_cgst_rate = 0;
            $mgmt_fee_sgst_rate = 0;

            if ($billing_state_id == '35') {
                $mgmt_fee_cgst_rate = 9;
                $mgmt_fee_sgst_rate = 9;
            } else {
                $mgmt_fee_igst_rate = 18;
            }

            $management_fee = $hotel_mgmt_fee * $days;
                
            if($is_hotel_mgmt_fee_per_booking)
                $management_fee = $hotel_mgmt_fee;
                
            if($admin_id == '56') //If Kama, apply 2% management fee
            {
                $management_fee = 0.02 * $total;
            }

            $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;
            $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;
            $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;

            //$taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_sbc + $taxivaxi_kkc;
            $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;
            $sub_total = $total + $management_fee + $taxivaxi_tax_charge;
            $invoice_status = 5;
            

            $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;

            mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,"
                . "total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, "
                . "mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, "
                . "mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, "
                . "room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,"
                . "paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, "
                . "vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, "
                . "vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, "
                . "vendor_tax_category, commission_earned, is_vendor_gst_applicable) VALUES "
                . "('$insert_id','$voucher','$seller_voucher','$total','$total_ex_tax',"
                . "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "
                . "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "
                . "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "
                . "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"
                . "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"
                . "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "
                . "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "
                . "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"
                . "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable')");

            $invoice_id = mysqli_insert_id($this->db);

            mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$insert_id'");

            //Insert Assign Log
            mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,comment,total, daily_breakfast, meal_plan) VALUES ('$insert_id','$auth_id','$assigned_hotel','$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$breakfast', '$meal_plan')");

            mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$insert_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");
            
            // $success = ['success' => "1", "error" => "","response" => $passenger_data];

            $success = ['success' => "1", "error" => "","response" => "Booking ID '$reference_no' Generated Successfully."];
            $this->response($this->json($success), 200);

        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    public function addBusBookings() {
        $headers = apache_request_headers();
        $access_token = isset($headers['Access-Token']) ? str_replace('Bearer ', '', $headers['Access-Token']) : null;

        $valid_access_token = '262ed951d856b4baa3698807aca0674f';

        if ($access_token !== $valid_access_token) {
            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');
            $this->response($this->json($response), 401);
            return;
        }
        try{
            $input = json_decode(file_get_contents('php://input'), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $response = array('success' => "0", 'error' => 'Invalid JSON format.');
                $this->response($this->json($response), 400); 
                return;
            }
        
            $required_fields = ['company','booking_details','price_details'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field])) {
                    $response = array('success' => "0", 'error' => "Missing field: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $company_fields = ['company_name', 'code', 'contact_person_email', 'contact_person_contact_no', 'contact_person_name'];
            foreach ($company_fields as $field) {
                if (!isset($input['company'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in company: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            

            $booking_fields = ['booking_id','reference_no','project_code','cost_center_code','boarding_point', 'pickup_datetime', 'dropping_point', 'drop_datetime', 'ticket_number','pnr_number','portal_used','bus_type_allocated','ticket_url','generate_ticket','no_of_seats'];
            foreach ($booking_fields as $field) {
                if (!isset($input['booking_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $booking_fields1 = ['name','contact'];
            foreach ($booking_fields1 as $field) {
                if (!isset($input['booking_details']['operator_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $booking_fields2 = ['is_vendor_registered','vendor_gst_id', 'vendor_bill_no','vendor_bill_date','sac_code'];
            foreach ($booking_fields2 as $field) {
                if (!isset($input['booking_details']['vendor_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in booking_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $price_fields = ['total_price', 'mark_up_price', 'client_price'];
            foreach ($price_fields as $field) {
                if (!isset($input['price_details'][$field])) {
                    $response = array('success' => "0", 'error' => "Missing field in price_details: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }

            $company = [
                "company_name" => isset($input['company']['company_name']) ? $input['company']['company_name'] : '',
                "code" => isset($input['company']['code']) ? $input['company']['code'] : '',
                "contact_person_email" => isset($input['company']['contact_person_email']) ? $input['company']['contact_person_email'] : '',
                "contact_person_contact_no" => isset($input['company']['contact_person_contact_no']) ? $input['company']['contact_person_contact_no'] : '',
                "contact_person_name" => isset($input['company']['contact_person_name']) ? $input['company']['contact_person_name'] : ''
            ];
        
            $booking_details = [
                "booking_id" => isset($input['booking_details']['booking_id']) ? $input['booking_details']['booking_id'] : '',
                "reference_no" => isset($input['booking_details']['reference_no']) ? $input['booking_details']['reference_no'] : '',
                "project_code" => isset($input['booking_details']['project_code']) ? $input['booking_details']['project_code'] : '',
                "cost_center_code" => isset($input['booking_details']['cost_center_code']) ? $input['booking_details']['cost_center_code'] : '',
                "boarding_point" => isset($input['booking_details']['boarding_point']) ? $input['booking_details']['boarding_point'] : '',
                "pickup_datetime" => isset($input['booking_details']['pickup_datetime']) ? $input['booking_details']['pickup_datetime'] : '',
                "dropping_point" => isset($input['booking_details']['dropping_point']) ? $input['booking_details']['dropping_point'] : '',
                "drop_datetime" => isset($input['booking_details']['drop_datetime']) ? $input['booking_details']['drop_datetime'] : '',
                "ticket_number" => isset($input['booking_details']['ticket_number']) ? $input['booking_details']['ticket_number'] : '',
                "pnr_number" => isset($input['booking_details']['pnr_number']) ? $input['booking_details']['pnr_number'] : '',
                "portal_used" => isset($input['booking_details']['portal_used']) ? $input['booking_details']['portal_used'] : '',
                "bus_type_allocated" => isset($input['booking_details']['bus_type_allocated']) ? $input['booking_details']['bus_type_allocated'] : '',
                "ticket_url" => isset($input['booking_details']['ticket_url']) ? $input['booking_details']['ticket_url'] : '',
                "generate_ticket" => isset($input['booking_details']['generate_ticket']) ? $input['booking_details']['generate_ticket'] : '',
                "no_of_seats" => isset($input['booking_details']['no_of_seats']) ? $input['booking_details']['no_of_seats'] : '',
                "operator_details" => [
                    "name" => isset($input['booking_details']['operator_details']['name']) ? $input['booking_details']['operator_details']['name'] : '',
                    "contact" => isset($input['booking_details']['operator_details']['assigned_hotel']) ? $input['booking_details']['operator_details']['assigned_hotel'] : ''
                ],
                "vendor_details" => [
                    "is_vendor_registered" => isset($input['booking_details']['vendor_details']['is_vendor_registered']) ? $input['booking_details']['vendor_details']['is_vendor_registered'] : '',
                    "vendor_gst_id" => isset($input['booking_details']['vendor_details']['vendor_gst_id']) ? $input['booking_details']['vendor_details']['vendor_gst_id'] : '',
                    "vendor_bill_no" => isset($input['booking_details']['vendor_details']['vendor_bill_no']) ? $input['booking_details']['vendor_details']['vendor_bill_no'] : '',
                    "vendor_bill_date" => isset($input['booking_details']['vendor_details']['assigned_hotel_address']) ? $input['booking_details']['vendor_details']['vendor_bill_date'] : '',
                    "sac_code" => isset($input['booking_details']['vendor_details']['sac_code']) ? $input['booking_details']['vendor_details']['sac_code'] : ''
                ]
            ];

            $price_details = [
                "total_price" => isset($input['price_details']['service_tax_paid']) ? $input['price_details']['service_tax_paid'] : '',
                "mark_up_price" => isset($input['price_details']['vendor_tax_amount']) ? $input['price_details']['vendor_tax_amount'] : '',
                "client_price" => isset($input['price_details']['vendor_taxable_amount']) ? $input['price_details']['vendor_taxable_amount'] : '',
            ];
            $passenger_details_data =[];
            foreach ($input['passenger_details'] as $passenger) {
                $this->validateSection($passenger, '', ['name','seat_no','phone','traveler_type','gender','dob','email']);
                $passenger_data = [
                    "name" => isset($passenger['name']) ? $passenger['name'] : '',
                    "seat_no" => isset($passenger['seat_no']) ? $passenger['seat_no'] : '',
                    "phone" => isset($passenger['phone']) ? $passenger['phone'] : '',
                    "traveler_type" => isset($passenger['traveler_type']) ? $passenger['traveler_type'] : '',
                    "gender" => isset($passenger['gender']) ? $passenger['gender'] : '',
                    "dob" => isset($passenger['dob']) ? $passenger['dob'] : '',
                    "email" => isset($passenger['email']) ? $passenger['email'] : '',
                    "address" => [
                        "addressdetails" => isset($passenger['address']['addressdetails']) ? $passenger['address']['addressdetails'] : '',
                        "street" => isset($passenger['address']['street']) ? $passenger['address']['street'] : '',
                        "city" => isset($passenger['address']['city']) ? $passenger['address']['city'] : '',
                        "state" => isset($passenger['address']['state']) ? $passenger['address']['state'] : '',
                        "postalcode" => isset($passenger['address']['postalcode']) ? $passenger['address']['postalcode'] : '',
                        "countrycode" => isset($passenger['address']['countrycode']) ? $passenger['address']['countrycode'] : ''
                    ]
                ];

                $passenger_details_data[] = $passenger_data;
            }
            
        
            
            // $success = ['success' => "1", "error" => "","response" => $passenger_details_data];

            $success = ['success' => "1", "error" => "","response" => "Booking Generated Successfully."];
            $this->response($this->json($success), 200);

        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function addCorporate() {
        try{
        $headers = apache_request_headers();
        $access_token = isset($headers['Access-Token']) ? str_replace('Bearer ', '', $headers['Access-Token']) : null;

        $valid_access_token = '262ed951d856b4baa3698807aca0674f';

        if ($access_token !== $valid_access_token) {
            $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');
            $this->response($this->json($response), 401);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $response = array('success' => "0", 'error' => 'Invalid JSON format.');
            $this->response($this->json($response), 400); 
        }

        $required_fields = ['company_id','client_Name','corporate_code','address1','address2','address3',
        'pin','email1','mobileNo','nationality','GST_No','contact_Person', 'pan_No', 'username','password', 'billing_entity'];
        
        foreach ($required_fields as $field) {
            if (!isset($input[$field])) {
                $response = array('success' => "0", 'error' => "Missing field: $field.");
                $this->response($this->json($response), 400);
                return;
            }
        }        

        $external_corporate_id=$input['company_id'];
        $corporate_name=$input['client_Name'];
        $corporate_code=$input['corporate_code'];
        $email=$input['email1'];
        $contact_email=$input['email1'];
        $gst_id = $input['GST_No'];
        $username = $input['username'];
        $password = md5($input['password']);
        $contact_no = $input['mobileNo'];
        $billing_address_line1 = $input['address1'];
        $billing_address_line2 = $input['address2'];
        $billing_address_line3 = $input['address3'];
        $billing_name = $input['billing_entity'];
        $contact_name = $input['contact_Person'];
      
        $has_auth_level = 0;
        $has_billing_spoc_auth_level =0;
        $has_billing_admin_auth_level = 0;
        $has_assessment_codes = 0;
        $is_radio = 0;
        $is_local = 0;
        $is_outstation = 0;
        $is_bus = 0;
        $is_train = 0;
        $is_hotel = 0;
        $is_flight = 1;

        $sql = mysqli_query($this->db, "SELECT id, external_corporate_id FROM admins WHERE corporate_code='$corporate_code' LIMIT 1");
  
        if(mysqli_num_rows($sql) > 0){
            $row1=mysqli_fetch_array($sql,MYSQLI_ASSOC);
         
            if ($row1['external_corporate_id'] == '') {
                $query = "UPDATE admins SET external_corporate_id = '$external_corporate_id' WHERE corporate_code = '$corporate_code'";
                $updateResult = mysqli_query($this->db, $query);
                
                if ($updateResult) {
                    $result = $this->getCorporateDetails($corporate_code);
                    $this->handleSuccessResponse("Corporate code $corporate_code mapped successfully.",$result);
                } else {
                    $this->handleErrorResponse("Corporate code not mapped");
                }
            } else {
                 
                $result = $this->getCorporateDetails($corporate_code);
                $this->handleSuccessResponse("Corporate code $corporate_code is already mapped.",$result);
            }
        } else {

                mysqli_query($this->db, "INSERT into admins (external_corporate_id,corporate_name,corporate_code,contact_name,contact_no,
                username, email,password,billing_name, billing_address_line1,
                billing_address_line2, billing_address_line3, has_auth_level, has_billing_spoc_auth_level,
                has_billing_admin_auth_level, has_assessment_codes, is_radio, is_local,
                is_outstation, is_bus, is_train, is_hotel, is_flight, gst_id,sms_sender_id)
                VALUES ('$external_corporate_id','$corporate_name','$corporate_code','$contact_name', '$contact_no',
                '$username','$email','$password','$billing_name', '$billing_address_line1',
                '$billing_address_line2','$billing_address_line3','$has_auth_level', '$has_billing_spoc_auth_level',
                '$has_billing_admin_auth_level','$has_assessment_codes','$is_radio', '$is_local',
                '$is_outstation', '$is_bus', '$is_train', '$is_hotel','$is_flight','$gst_id','5')");

                $admin_id = mysqli_insert_id($this->db);
                
                if ($admin_id) {
                    mysqli_query($this->db, "INSERT INTO `admin_logins`(`admin_id`, `email`, `username`, `password`, `name`, `contact`) VALUES ($admin_id,'$email','$username','$password','$contact_name','$contact_no')");
                    $admin_login_id = mysqli_insert_id($this->db);
                   
                    mysqli_query($this->db, "INSERT INTO billing_entities (admin_id,entity_name,address_1,address_2,address_3,contact_name,contact_no, contact_email, gst_id) VALUES ('$admin_id','$billing_name','$billing_address_line1','$billing_address_line2','$billing_address_line3','$contact_name','$contact_no','$contact_email','$gst_id')");
                   
                    //Add Group and Group Authenticater
                    mysqli_query($this->db, "INSERT into groups (admin_id,group_name,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id','$contact_name', '$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal')");
                    $group_id = mysqli_insert_id($this->db);
                   
                    mysqli_query($this->db, "INSERT into group_authenticater (group_id, cid, name, contact_no, email, password, admin_id) VALUES ('$group_id','$contact_no','$contact_name','$contact_name','$email', '$password', '$admin_id')");
                    if(mysqli_error($this->db)){
                        $result = $this->getCorporateDetails($corporate_code);
                        $this->handleSuccessResponse("Corporate code $corporate_code is already mapped.",$result);
                    }
                    $auth2_id = mysqli_insert_id($this->db);
                
                    //Add Subgroup and Subgroup Authenticater
                    mysqli_query($this->db, "INSERT into subgroups (admin_id, group_id, subgroup_name, is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id', '$group_id', '$contact_name','$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal')");
                    if(mysqli_error($this->db)){
                        $this->handleErrorResponse("Corporate code not mapped");
                    }
                    $subgroup_id = mysqli_insert_id($this->db);

                    mysqli_query($this->db, "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, password, admin_id) VALUES ('$subgroup_id','$contact_no','$contact_name','$contact_name','$email', '$password', '$admin_id')");
                    if(mysqli_error($this->db)){
                        $this->handleErrorResponse("Corporate code not mapped");
                    }
                    $auth1_id = mysqli_insert_id($this->db);
                    
                    //Add SPOC
                    mysqli_query($this->db, "INSERT into users (admin_id, group_id, subgroup_id,user_cid,user_name,user_contact,email,"
                            . "username,password, status,is_radio,is_local,is_outstation, is_bus, is_train, "
                            . "is_hotel, is_flight) VALUES ('$admin_id', '$group_id', '$subgroup_id','$contact_no',"
                            . "'$contact_name', '$contact_no','$email', '$email', '$password', '1', "
                            . "'$is_radio', '$is_local','$is_outstation', '$is_bus', '$is_train', '$is_hotel', "
                            . "'$is_flight')");
                    $spoc_id = mysqli_insert_id($this->db);
                    if(mysqli_error($this->db)){
                        $this->handleErrorResponse("Corporate code not mapped");
                    }
                    //Add Employee
                    mysqli_query($this->db, "INSERT INTO people (people_cid, people_name, people_contact, "
                    . "people_email, user_id, subgroup_id, group_id, admin_id, is_frro, gender) "
                    . "VALUES ('$contact_no','$contact_name','$contact_no', '$email','$spoc_id', "
                    . "'$subgroup_id', '$group_id', '$admin_id','', 'Male') ");

                    if(mysqli_error($this->db)){
                        $this->handleErrorResponse("Corporate code not mapped");
                    }
                    
                    if ($admin_login_id) 
                    {
                        $result=$this->getCorporateDetails($corporate_code);
                        $this->handleSuccessResponse("Corporate code $corporate_code mapped successfully.",$result);
                    } else {
                        $this->handleErrorResponse("Corporate code not mapped");
                    }
                } else {
                    $this->handleErrorResponse(mysqli_error($this->db));
                }        
        }
        }catch(Exception $e){
            $this->handleErrorResponse($e->getMessage());
        }
    }

    private function getCorporateDetails($corporate_code){
       $query= "select external_corporate_id `client_id`,corporate_name,corporate_code,contact_name,contact_no, username, email,password,billing_name, billing_address_line1 `address1`, billing_address_line2 `address2`, billing_address_line3 `address3`,gst_id from admins where corporate_code='$corporate_code' limit 1";

        $sql=mysqli_query($this->db, $query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt;

    }

    private function getEmployeeDetails($email){
        $query= "select admin_id `partnerID`,external_people_id `employeeCode`, people_name `name`,people_email `email_Id`,people_contact,age,gender,is_cxo,designation, department, home_city `city`,home_address `address`,date_of_birth `dob`,traveler_type,band `band_name` from people where people_email='$email'";
 
         $sql=mysqli_query($this->db, $query);
         $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
         return $rlt;
     }

    public function addEmployee() {
        try {

            $headers = apache_request_headers();
            $access_token = isset($headers['Access-Token']) ? str_replace('Bearer ', '', $headers['Access-Token']) : null;
    
            $valid_access_token = '262ed951d856b4baa3698807aca0674f';
    
            if ($access_token !== $valid_access_token) {
                $response = array('success' => "0", 'error' => 'Unauthorized: Invalid access token.');
                $this->response($this->json($response), 401);
            }
    
            $input = json_decode(file_get_contents('php://input'), true);
    
            if (json_last_error() !== JSON_ERROR_NONE) {
                $response = array('success' => "0", 'error' => 'Invalid JSON format.');
                $this->response($this->json($response), 400); 
            }
    
            $required_fields = ['partnerID','companyBranchID','UserID','title','fname','lastName',
            'phoneNumber','email_Id','employeeCode','band_id','department_id','location', 'accountCode', 'street','city', 'state','postalcode','country','gender','dob','nationality','residency',
            'approver1','approver2','designation','passportNo','issuingCountry','passportIssueDate','passportExpiryDate',
            'dobOnPassport','addressonPassport','billingEntity','band_name','department','address','countrycode','traveler_type','people_company_id'];
            
            foreach ($required_fields as $field) {
                if (!isset($input[$field])) {
                    $response = array('success' => "0", 'error' => "Missing field: $field.");
                    $this->response($this->json($response), 400);
                    return;
                }
            }        

            $company_id = $input['partnerID'];
        
            $sql = mysqli_query($this->db, "SELECT id FROM subgroups WHERE admin_id='$company_id' LIMIT 1");
            $row = mysqli_fetch_assoc($sql);
            $subgroup_id = $row['id'];
            
            $sql1 = mysqli_query($this->db, "SELECT id FROM groups WHERE admin_id='$company_id' LIMIT 1");
            $row1 = mysqli_fetch_assoc($sql1);
            $group_id = $row1['id'];

            $sql2 = mysqli_query($this->db, "SELECT id FROM users WHERE admin_id='$company_id' LIMIT 1");
            $row2 = mysqli_fetch_assoc($sql2);
            $spoc_id = $row2['id'];

            $external_people_id=$input['employeeCode'];
            
            // $core_employee_id = $this->_request['core_employee_id'];

            $people_cid = $this->_request['people_cid'];
            
            $title=mysqli_real_escape_string($this->db, $input['title']);
            $fname=mysqli_real_escape_string($this->db, $input['fname']);
            $lastName=mysqli_real_escape_string($this->db, $input['lastName']);

            $people_name = $title." ".$fname. " ".$lastName;

            $people_email = $input['email_Id'];
            $people_contact = $input['phoneNumber'];
            $gender = $input['gender'];
            $date_of_birth = $input['dob'];
            $age = $this->getAge($date_of_birth);
            
            $id_proof_type = '';
            $id_proof_no = '';
            $is_active = 1;
            $has_dummy_email = '';
            $designation = $input['designation'];
            $department = $input['department'];
            $is_cxo = '';
            $home_city = $input['city'];
            $home_address = $input['address'];
            $assistant_id = 0;
            $band_name = $input['band_name'];
            $traveler_type = $input['traveler_type'];
            $people_cid = $input['people_company_id'];
            
            $sql3 = mysqli_query($this->db, "SELECT id FROM people WHERE people_email='$people_email' LIMIT 1");
            
            if(mysqli_num_rows($sql3) > 0){
                $sqltt = mysqli_query($this->db, "SELECT id FROM people WHERE people_email='$people_email' AND external_people_id='' LIMIT 1");
                 if(mysqli_num_rows($sql3) > 0 ){
                     $sqltt = mysqli_query($this->db, "update people SET external_people_id='$external_people_id' WHERE people_email='$people_email'");
                     $result=$this->getEmployeeDetails($people_email);
                    $this->handleSuccessResponse('Employee already exits.',$result); 
                    
                 }else{
                    $result=$this->getEmployeeDetails($people_email);
                    $this->handleSuccessResponse('Employee already exits.',$result); 
                 }
               
               
            }else{
                $query = "INSERT into people (external_people_id ,admin_id,subgroup_id,group_id,user_id,core_employee_id,people_cid,"
                        . "people_name,people_email,people_contact,age,gender,id_proof_type,id_proof_no,"
                        . "is_active,has_dummy_email,fcm_regid,is_cxo,designation, department, home_city,home_address,"
                        . "assistant_id,date_of_birth,traveler_type,band) VALUES ('$external_people_id','$company_id','$subgroup_id','$group_id',"
                        . "'$spoc_id','$core_employee_id', '$people_cid','$people_name','$people_email',"
                        . "'$people_contact','$age','$gender','$id_proof_type','$id_proof_no','$is_active',"
                        . "'$has_dummy_email','$fcm_regid','$is_cxo','$designation', '$department', '$home_city','$home_address',"
                        . "$assistant_id,'$date_of_birth','$traveler_type','$band_name')";

                mysqli_query($this->db, $query);
                
                $new_id = mysqli_insert_id($this->db);
          
                if ($new_id) {
                    mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,subgroup_id,group_id,user_id,core_employee_id,people_cid,people_name,people_email,people_contact,age,gender,is_active,fcm_regid,is_cxo,designation,home_city,home_address,assistant_id,date_of_birth) VALUES ('$company_id','$subgroup_id','$group_id','$spoc_id','$core_employee_id', '$people_cid','$people_name','$people_email','$people_contact','$age','$gender','$is_active','$fcm_regid','$is_cxo','$designation','$home_city','$home_address',$assistant_id,'$date_of_birth')");
                    $result=$this->getEmployeeDetails($people_email);
                    $this->handleSuccessResponse('Employee Added Successfully',$result);
                } else {
                    $this->handleErrorResponse("Employee not added");
                }
            }
    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage() . " " . $e->getLine());
        $this->response($this->json($response), 200);
    }
    }

    private function handleSuccessResponse($response,$result){
        $success = [ 'success' => "1", "error" => "", "response" => $response,"data" => $result];
        $this->response($this->json($success), 200);
    }

    private function handleErrorResponse($response){
        $response = array('success' => "0", 'error' => $response);
        $this->response($this->json($response), 200);
    }

    private function getAge($birthDate)
    {
        $currentDate = date("d-m-Y");
        $age = date_diff(date_create($birthDate), date_create($currentDate));
        return $age->format("%y"); 
    }

    private function validateSection($input, $section, $fields, $allow_missing_address = false) {
        if ($section !== '' && !isset($input[$section])) {
            throw new Exception("Missing section: $section");
        }
    
        foreach ($fields as $field) {
            if ($section === 'address' && !$allow_missing_address) {
                if (!isset($input[$field])) {
                    throw new Exception("Missing field in address: $field");
                }
            } elseif (!isset($input[$field])) {
                throw new Exception("Missing field in $section: $field");
            }
        }
    }

    public function createTravelParoTicketHTML($rlt, $flights)
    {
        $booking_ref_no = $rlt['reference_no'];
        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";

        switch ($no_of_stops) {
            case 0:{
                    $str_stops = "Non Stop";
                    break;
                }
            case 1:{
                    $str_stops = "1 Stop";
                    break;
                }
            default:{
                    $str_stops = "$no_of_stops Stops";
                    break;
                }
        }

        $html = '
				<!DOCTYPE html>
			<html>
			<head>
				<title>Airline Ticket</title>
				</head>
			<body style="padding: 10px; padding-bottom: 10px">
				<div style="font-size:9px; min-height: 100%; position: relative;">
					<div class="head-img">
						<img src="tp-head-format.png">
					</div>


						<table border="1" width="100%" cellspacing="0" cellpadding="3">
							<tbody>

								<tr align="center">
									<td colspan="4">
										<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;">Airline Ticket</p>
									</td>
								</tr>

								<tr>
									<td style="width:35%;">
										<p style="margin:0;padding-left:5px;">PAROTRAVEL Infosolutions Private Limited<br>
											New Delhi<br>
											India
										</p>
									</td>
									<td align="center" style="width:30%;">
										<p style="font-size: 34px;padding-left: 0 !important;margin:15px;">E-Ticket</p>
									</td>
									<td width="35%;">
										<table width="100%" style="font-size:8px;">
											<tbody>
												<tr>
													<th align="left" width="40%;">GSTIN : </th>
													<td width="60%;">07AAJCP3829J1Z2</td>
												</tr>
												<tr>
													<th align="left">Pan Number : </th>
													<td>AAJCP3829J</td>
												</tr>
												<tr>
													<th align="left">CIN Number : </th>
													<td>U63030DL2017PTC322477</td>
												</tr>
											</tbody>
										</table>
									</td>
								</tr>

								<tr align="center">
									<td colspan="3">
										<p>Issue Date: ' . $assign_time . '</p>
									</td>
								</tr>

								<tr align="center">
									<td colspan="3">
										<p>[ ' . $str_stops . ' ] | <b>' . $rlt['seat_type'] . '</b></p>
									</td>
								</tr>
							</tbody>
						</table>';

        foreach ($flights as $flight) {
            $html .= '<table border="0" width="100%" cellpadding="0" cellspacing="0">
						<tbody>
							<tr style="height:20px;">
								<td colspan="5" style=""></td>
							</tr>
							<tr>
								<th align="left" style="font-weight: bold">Airline Name</th>
								<th align="left" style="font-weight: bold">Flight Number</th>
								<th align="left" style="font-weight: bold">Ticket Number</th>
								<th align="left" style="font-weight: bold">From</th>
								<th align="left" style="font-weight: bold">To</th>
							</tr>

							<tr>
								<td style="padding: 4px;padding-left: 0;">' . $flight['flight_name'] . '</td>
								<td style="padding: 4px;padding-left: 0;">' . $flight['flight_no'] . '</td>
								<td style="padding: 4px;padding-left: 0;">' . $rlt['ticket_number'] . '</td>
								<td style="padding: 4px;padding-left: 0;">' . $flight['from_city'] . '</td>
								<td style="padding: 4px;padding-left: 0;">' . $flight['to_city'] . '</td>
							</tr>
							<tr style="height:10px;">
								<td colspan="5" style="border-top: 1px dotted #444;padding-right: 0 !important;"></td>
							</tr>
							<tr>
								<th align="left" style="font-weight: bold">Passenger Name</th>
								<th align="left" style="font-weight: bold">PNR Number</th>
								<th align="left" style="font-weight: bold">Travel Date</th>
								<th align="left" style="font-weight: bold">Departure Time</th>
								<th align="left" style="font-weight: bold">Arrival Time</th>
							</tr>';
            foreach ($rlt['People'] as $people) {
                $html .= '<tr>
									<td style="padding: 4px;padding-left: 0;">' . $people['people_name'] . '</td>
									<td style="padding: 4px;padding-left: 0;">' . $flight['pnr_no'] . '</td>
									<td style="padding: 4px;padding-left: 0;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
									<td style="padding: 4px;padding-left: 0;">' . date('H:i | (M d, Y)', strtotime($flight['departure_datetime'])) . '</td>
									<td style="padding: 4px;padding-left: 0;">' . date('H:i | (M d, Y)', strtotime($flight['arrival_datetime'])) . '</td>
								</tr>';
            }

            $html .= '<tr style="height:20px;">
								<td colspan="5" style=""></td>
							</tr>';
        }

        if ($rlt['admin_id'] != '20') {
            $html .= '<tr>
						<td colspan="5" align="right" style="font-weight:600;">Total Fare Including Surcharge:	<b>INR ' . $rlt['total'] . '</b></td>
					</tr>';
        } else {
            '<tr>
						<td colspan="5">&nbsp;</td>
					</tr>';
        }

        $html .= '</tbody>
			</table>';

        $html .= '<div class="foot">
						<label><b>Baggage Policy:</b></label>
						<p>The Baggage Policy is applicable as per the terms of the Airline. Please check with the Airline for the same.</p>
						<br>
						<p>
							<strong>*Please reach the airport 2 hrs prior to the flight time to avoid last minute issues if any.</p>
						</p>
					</div>


				</div>
				<!--<div id="footer" style="position: absolute; bottom: 0; background-color: #efefef; text-align: center; width: 100%;">PAROTRAVEL INFOSOLUTIONS PRIVATE LIMITED</div>-->
			</body>
			</html>';
        return $html;
    }

    public function createTicketHTML($rlt, $airlineDetails, $flights, $return_flights, $is_voucher = 1)
    {
        $booking_ref_no = $rlt['reference_no'];
        $taxivaxi_assign_time = $rlt['taxivaxi_assign_time'];
        $booking_datetime = $rlt['booking_datetime'];
        $departure_date = $rlt['departure_date'];

        $issue_date = $booking_datetime;
        if (strtotime($booking_datetime) > strtotime($departure_date)) {
            $issue_date = $departure_date;
        }

        $issue_date = date('d-m-Y', strtotime($issue_date));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";
        $People = $rlt['People'];
        $paid_by_taxivaxi_charges = $rlt['paid_by_taxivaxi_charges'][0];
        $pnr_no = $flights['pnr_no'];

        switch ($no_of_stops) {
            case 0:{
                    $str_stops = "Non Stop";
                    break;
                }
            case 1:{
                    $str_stops = "1 Stop";
                    break;
                }
            default:{
                    $str_stops = "$no_of_stops Stops";
                    break;
                }
        }

        $html = '<!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <title>Taxivaxi Flight Ticket</title>
        </head>
        <body style="font-family: Arial, Helvetica, sans-serif;">
            <table style="width: 100%;">
                <tbody>
                    <tr>
                        <td>
                            <table style="background-color: #ffffff;
                            width: 100%;font-family: Arial, Helvetica, sans-serif;
                            margin-left: auto; margin-right: auto;">
                                <tbody>

                                    <tr>
                                        <td>
                                            <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                <tbody>
                                                    <tr>
                                                        <td style=" width: 60%;background-color:#ffffff;
        font-size: 10px;
        border: 11px solid #ffffff;">TaxiVaxi<br>BAI Infosolutions Private Limited<br>6th floor, Unit no. 603 Global Business Park,<br>Tower B, Gurugram Haryana 122002<br><a href="mailto:info@taxivaxi.com">info@taxivaxi.com</a><br>+911244234958<br></td>
                                                        <td style="width: 40%;background-color:#ffffff;
        border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                                                        </tr>
                                                        <tr><td style="background-color:#ffffff;"></td></tr>
                                                        <tr>
                                                        <td style="width: 100%; background-color:#ffffff; font-size: 13px; text-align:center; padding-bottom: 5px;"><strong>Flight Ticket Voucher</strong></td>
                                                    </tr>

                                                </tbody>
                                            </table>
                                        </td>
                                    </tr><hr>
                                    <tr>
                                        <td style=" background-color: #ffffff; height: 2px;" class="blueline">
                                            </td>
                                    </tr>

                                    <tr style="width: 100%;">
                                                    <td style="width: 100%;">
                                                            <table style="width: 100%;">
                                                            <tbody>
                                                                    <tr style="width: 100%;">
                                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;padding: 8px;"><strong>TaxiVaxi Booking ID</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;">' . $rlt['reference_no'] . '</td>
                                                                    </tr>
                                                                    <tr style="width: 100%;">
                                                                    <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                    font-weight: 600;line-height:20px;padding: 8px;"><strong>Journey Type</strong></th>
                                                    <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif; font-weight: 600;line-height:20px;padding: 8px;">' . $rlt['trip_type'] . '  ';
                if ($no_of_stops > 1) {
                    $html = $html . '[' . $no_of_stops . ' Stops]';
                } else if ($no_of_stops >= 1) {
                    $html = $html . '[' . $no_of_stops . ' Stop]';
                } else {
                    $html = $html . '[Non-Stop]';
                }$html = $html . '</td>
                                                                </tr>
                                                                </tbody>
                                                </table></td></tr>';

                foreach ($People as $people) {
                    $total_records = count($People);
                    $record_index = array_search($people, $People) + 1;

                    if ($record_index > 1) {
                        $html .= '<tr style="page-break-after: always;">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr> <tr>
                                            <td>
                                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                    <tbody>
                                                        <tr>
                                                        <td style="width: 100%;background-color:#ffffff;
                                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                                                            </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                            <tr>
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    } else {
                        $html .= '<tr style="">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    }
                    $html = $html . '<tr style="width: 100%; ">
                                                            <td style="width: 100%;border-left:12px solid #ffffff" >
                                                                <table style="width: 100%;">
                                                                <thead>
                                                                    <tr>
                                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                        background-color: #ffa900;line-height:19px;height:22px;
                                                                        border: 1px solid #000000;border-top: 1px solid #000000;display: block; vertical-align: top;
                                                                        padding: 8px;"><strong>Passenger Details ' . $record_index . '/' . $total_records . '</strong></th>
                                                                    </tr>
                                                                </thead>

                                                            <tbody>
                                                            <tr>
                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Name</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $people['people_name'] . '</td>
                                                        </tr>
                                                        <tr>
                                                        <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Mobile</strong></th>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"> ' . $people['people_contact'] . '</td>
                                                    </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                    </tr>
                                                    <tr>
                                                    <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Onward Flight Details</td></tr>';

                    foreach ($flights as $i => $flight) {
                        $html = $html . '<tr style="width: 100%;">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #ffa900;line-height:19px;height:22px;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($i + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a> | <a href="tel:' . $airlineDetails[0]['customer_support_no'] . '" target="_blank" >' . $airlineDetails[0]['customer_support_no'] . '</a>
                                                                            </i>
                                                                        </td>

                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #ffa900;line-height:19px;height:22px;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                            <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                    }
                    if ($rlt['trip_type'] == 'Round Trip') {
                        $html = $html . '<tr> <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Return Flight Details</td></tr>';

                        foreach ($return_flights as $j => $flight) {
                            $html = $html . '<tr style="width: 100%;" nobr="true">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #ffa900;line-height:19px;height:22px;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($j + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a>
                                                                            </i>
                                                                        </td>
                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #ffa900;line-height:19px;height:22px;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                                        <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                        }
                    }
                }

                $html = $html . '<tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                            background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Terms & Conditions</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr style="background-color:#f7f7cb">
                                                    <td style="width:100%">
                                                    1. When booking a flight, customers must provide accurate and complete information. A reservation is considered confirmed only after receiving a booking reference number. At the time of check-in, the booking reference number must be provided.<br>
                                                    2. All fares are contingent on availability and are subject to change without notice. At the time of booking, the applicable fare will be charged. Unless expressly stated in the fare rules, fares are non-refundable.<br>
                                                    3. At the time of booking, full payment must be made using an acceptable payment method. Inability to pay may result in the cancellation of the reservation.<br>
                                                    4. Domestic flights require check-in at least 120 minutes prior to departure, while international flights require check-in 180 minutes prior to departure. Inability to check in on time may result in cancellation of the reservation with no refund.<br>
                                                    5. According to the airlines baggage policy, each passenger is permitted a certain number of checked and carry-on bags. There may be additional charges for excess baggage. The airline is not liable for any loss or damage to baggag<br>
                                                    6.	Depending on the fare rules, cancellations or changes to a reservation might incur a fee. If applicable, refunds will be processed using the original payment method.<br>
                                                    7.	Due to operational or safety considerations, the airline reserves the right to cancel, reschedule, or delay flights. In such situations, the airline will make reasonable efforts to notify passengers and offer alternative travel options or refunds in accordance with applicable regulations.<br>
                                                    8.	The airline reserves the right to refuse boarding to any passenger deemed unfit for travel, lacking valid travel documents, or posing a security risk.<br>
                                                    9.	At the time of booking, passengers requiring special assistance must notify the airline. However, the airline cannot guarantee the availability of particular services.<br>
                                                    10.	The applicable laws and international conventions limit the airlines liability for any loss, damage, or injury resulting from the carriage of passengers and their baggage.<br>
                                                    11.	The laws of India shall govern these terms and conditions and their interpretation. Any disputes arising out of these terms and conditions are subject to the exclusive jurisdiction of the Indian courts.<br>';
                $html .= htmlspecialchars_decode($rlt['terms_and_conditions']);
                $html .= '</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                <tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                            background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Important Notice</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:100%"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="4" style="font-size: 11px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;
                                                        padding: 8px;"><strong>Tips for a hassle-free travel experience</strong></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;width: 25%;
                                                        padding: 8px;text-align: center;"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"></td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">Free mandatory web Check-in</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">180 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">90 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">60 min before departure</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: normal;line-height:18px;padding: 8px;text-align: center;">
                                                            Check-in online for free 48 hr to 60 min before flight.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Reach the airport to allow yourself sufficient time for necessary procedures.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Drop your bags and proceed for boarding.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">Boarding gate closes.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 15px;width: 100%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;height:20px;line-height:30px;color: #013871;font-weight:bold;
                                                        padding: 8px;text-align: center;"><strong>For Your Benefits</strong></th>
                                                    </tr>
                                                    <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr >
                                                </thead>
                                                <tbody>
                                                <tr>
                                                <td style="font-size: 10px;font-weight: 900;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;text-align: center;">
                                                    <a href="' . $airlineDetails[0]['state_regulation_policy'] . ' " target="_blank">
                                                        
                                                    </a>
                                                </td>
                                            </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr style="page-break-after:always">
                                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
                            </tr><tr>
                            <td>
                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                    <tbody>
                                        <tr>
                                        <td style="width: 100%;background-color:#ffffff;
                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                                            </tr>


                                    </tbody>
                                </table>
                            </td>
                        </tr>
                            <tr>
                            <td style=" background-color: #ffffff;
                                height: 4px;" class="blueline"></td>
                            </tr>

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #ffa900;height:22px;line-height:19px;vertical-align:top;"><strong>For your information</strong></th>

                                                        </tr>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;border-bottom:10px solid #ffffff;
                                                        background-color: #ffffff;color:#ffffff;height:20px;line-height:20px;display:block;vertical-align:top;
                                                        padding: 8px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                    <td style="text-align: center; padding: 68px;">
                                                    
                                                </td>
                                                        <td style="padding: 90px;">
                                                            
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >


                                    <tr nobr="true">
                                    <td style="width: 100%; padding-left: 0;">
                                    <table style="width: 100%;">
                                        <tbody>';
                if ($is_voucher == '0') {
                    $html = $html . '<tr>
                                                        <td style="width:50%;font-size: 10px;font-weight: 600;line-height:15px;margin-left:0;">
                                                        <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                            <thead>
                                                                <tr>
                                                                    <th colspan="3" style="font-size: 10px;
                                                                    font-weight: 600;line-height:20px;padding: 20px;border: 1px solid #dadada;padding: 8px;">
                                                                        &nbsp;<strong>Fare Summary</strong>
                                                                    </th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Airfare Charges
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total_ex_tax_fees']) . '
                                                                        </td>
                                                                    </tr>

                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;padding-left:8px;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            &nbsp;&nbsp;GST/K3
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['gst_k3']) . '
                                                                        </td>
                                                                    </tr>';

                    if (!empty($paid_by_taxivaxi_charges['seat_charges']) && $paid_by_taxivaxi_charges['seat_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Seat Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['seat_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }
                    if (!empty($paid_by_taxivaxi_charges['meal_charges']) && $paid_by_taxivaxi_charges['meal_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;padding-left:8px;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Meal Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['meal_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['date_change_charges']) && $paid_by_taxivaxi_charges['date_change_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Date Change Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['date_change_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['extra_baggage_charges']) && $paid_by_taxivaxi_charges['extra_baggage_charges'] !=
                        0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Extra Baggage Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['extra_baggage_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['fast_forward_charges']) && $paid_by_taxivaxi_charges['fast_forward_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Fast Forward Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['fast_forward_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['vip_service_charges']) && $paid_by_taxivaxi_charges['vip_service_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            VIP Service Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['vip_service_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($rlt['total_cancellation_paid_by_taxivaxi']) && $rlt['total_cancellation_paid_by_taxivaxi'] != 0) {
                        $html = $html . '<tr>
                                                                            <td
                                                                                style="font-size: 10px;width:50%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Client Cancellation Paid
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                                INR
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                                ' . $this->toLocalNumberFormat($rlt['total_cancellation_paid_by_taxivaxi']) . '
                                                                            </td>
                                                                        </tr>';
                    }

                    $html = $html . '

                <tr>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    Others
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    INR
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                    ' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '
                    </td>
            </tr><tr>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            Total Fare
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total']) . '
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </td>

                                                    </tr>';
                }
                $html = $html . '</tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >

                                    <tr>
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%; font-weight: 600;font-family: Arial, Helvetica, sans-serif; background-color: #ffa900;line-height:19px;height:22px;display:block;vertical-align:top; padding: 8px;text-align:center"> BAI INFOSOLUTIONS PRIVATE LIMITED<br>Tower B, 6th floor, Unit no. 603, GLOBAL BUSINESS PARK, Sikanderpur, Sector 26, Gurugram, Haryana 122002.<br>+911244234958<br>info@taxivaxi.com</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                <tr>
                                                    <td style="font-size: 10px; width: 100%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                <tr style="padding-top: 90px;">
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                    <td style="font-size: 10px; width: 30%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px; text-align: center;">
                                                    <img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" style="width: 190px;text-aligh:center;"> </td>
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;background-color: #f1f1f1;color:#666;width: 100%;
                                                            font-weight: normal;line-height:15px;text-align: center;">
                                                            Copyright ' . date("Y") . ' TaxiVaxi All rights reserved.
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td style=" background-color: #f1f1f1;
                                                        height: 4px;" class="blueline"></td>
                                                    </tr >
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </body>
        </html>';
        return $html;
    }

    public function createCotravTicketHTML($rlt, $airlineDetails, $flights, $return_flights, $is_voucher = 1)
    {
        $booking_ref_no = $rlt['reference_no'];
        $taxivaxi_assign_time = $rlt['taxivaxi_assign_time'];
        $booking_datetime = $rlt['booking_datetime'];
        $departure_date = $rlt['departure_date'];

        $issue_date = $booking_datetime;
        if (strtotime($booking_datetime) > strtotime($departure_date)) {
            $issue_date = $departure_date;
        }

        $issue_date = date('d-m-Y', strtotime($issue_date));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";
        $People = $rlt['People'];
        $paid_by_taxivaxi_charges = $rlt['paid_by_taxivaxi_charges'][0];
        $pnr_no = $flights['pnr_no'];

        switch ($no_of_stops) {
            case 0:{
                    $str_stops = "Non Stop";
                    break;
                }
            case 1:{
                    $str_stops = "1 Stop";
                    break;
                }
            default:{
                    $str_stops = "$no_of_stops Stops";
                    break;
                }
        }

        $html = '<!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <title>Cotrav Flight Ticket</title>
        </head>
        <body style="font-family: Arial, Helvetica, sans-serif;">
            <table style="width: 100%;">
                <tbody>
                    <tr>
                        <td>
                            <table style="background-color: #ffffff;
                            width: 100%;font-family: Arial, Helvetica, sans-serif;
                            margin-left: auto; margin-right: auto;">
                                <tbody>

                                    <tr>
                                        <td>
                                            <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                <tbody>
                                                    <tr>
                                                        <td style=" width: 60%;background-color:#ffffff;
        font-size: 10px;
        border: 11px solid #ffffff;">Cotrav<br>BAI Infosolutions Private Limited<br>6th floor, Unit no. 603 Global Business Park,<br>Tower B, Gurugram Haryana 122002<br><a href="mailto:info@cotrav.co">info@cotrav.co</a><br>+911244234958<br></td>
                                                        <td style="width: 40%;background-color:#ffffff;
        border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                                                        </tr>
                                                        <tr><td style="background-color:#ffffff;"></td></tr>
                                                        <tr>
                                                        <td style="width: 100%; background-color:#ffffff; font-size: 13px; text-align:center; padding-bottom: 5px;"><strong>Flight Ticket Voucher</strong></td>
                                                    </tr>

                                                </tbody>
                                            </table>
                                        </td>
                                    </tr><hr>
                                    <tr>
                                        <td style=" background-color: #ffffff; height: 2px;" class="blueline">
                                            </td>
                                    </tr>

                                    <tr style="width: 100%;">
                                                    <td style="width: 100%;">
                                                            <table style="width: 100%;">
                                                            <tbody>
                                                                    <tr style="width: 100%;">
                                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;padding: 8px;"><strong>Cotrav Booking ID</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;">' . $rlt['reference_no'] . '</td>
                                                                    </tr>
                                                                    <tr style="width: 100%;">
                                                                    <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                    font-weight: 600;line-height:20px;padding: 8px;"><strong>Journey Type</strong></th>
                                                    <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif; font-weight: 600;line-height:20px;padding: 8px;">' . $rlt['trip_type'] . '  ';
                if ($no_of_stops > 1) {
                    $html = $html . '[' . $no_of_stops . ' Stops]';
                } else if ($no_of_stops >= 1) {
                    $html = $html . '[' . $no_of_stops . ' Stop]';
                } else {
                    $html = $html . '[Non-Stop]';
                }$html = $html . '</td>
                                                                </tr>
                                                                </tbody>
                                                </table></td></tr>';

                foreach ($People as $people) {
                    $total_records = count($People);
                    $record_index = array_search($people, $People) + 1;

                    if ($record_index > 1) {
                        $html .= '<tr style="page-break-after: always;">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr> <tr>
                                            <td>
                                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                    <tbody>
                                                        <tr>
                                                        <td style="width: 100%;background-color:#ffffff;
                                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                                                            </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                            <tr>
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    } else {
                        $html .= '<tr style="">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    }
                    $html = $html . '<tr style="width: 100%; ">
                                                            <td style="width: 100%;border-left:12px solid #ffffff" >
                                                                <table style="width: 100%;">
                                                                <thead>
                                                                    <tr>
                                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                        background-color: #785eff;line-height:19px;height:22px;
                                                                        border: 1px solid #000000;border-top: 1px solid #000000;display: block; vertical-align: top;
                                                                        padding: 8px;"><strong>Passenger Details ' . $record_index . '/' . $total_records . '</strong></th>
                                                                    </tr>
                                                                </thead>

                                                            <tbody>
                                                            <tr>
                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Name</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $people['people_name'] . '</td>
                                                        </tr>
                                                        <tr>
                                                        <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Mobile</strong></th>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"> ' . $people['people_contact'] . '</td>
                                                    </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                    </tr>
                                                    <tr>
                                                    <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Onward Flight Details</td></tr>';

                    foreach ($flights as $i => $flight) {
                        $html = $html . '<tr style="width: 100%;">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #785eff;line-height:19px;height:22px;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($i + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a> | <a href="tel:' . $airlineDetails[0]['customer_support_no'] . '" target="_blank" >' . $airlineDetails[0]['customer_support_no'] . '</a>
                                                                            </i>
                                                                        </td>

                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #785eff;line-height:19px;height:22px;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                            <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                    }
                    if ($rlt['trip_type'] == 'Round Trip') {
                        $html = $html . '<tr> <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Return Flight Details</td></tr>';

                        foreach ($return_flights as $j => $flight) {
                            $html = $html . '<tr style="width: 100%;" nobr="true">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #785eff;line-height:19px;height:22px;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($j + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a>
                                                                            </i>
                                                                        </td>
                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #785eff;line-height:19px;height:22px;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                                        <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                        }
                    }
                }

                $html = $html . '<tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                            background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Terms & Conditions</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr style="background-color:#f7f7cb">
                                                    <td style="width:100%">
                                                    1. When booking a flight, customers must provide accurate and complete information. A reservation is considered confirmed only after receiving a booking reference number. At the time of check-in, the booking reference number must be provided.<br>
                                                    2. All fares are contingent on availability and are subject to change without notice. At the time of booking, the applicable fare will be charged. Unless expressly stated in the fare rules, fares are non-refundable.<br>
                                                    3. At the time of booking, full payment must be made using an acceptable payment method. Inability to pay may result in the cancellation of the reservation.<br>
                                                    4. Domestic flights require check-in at least 120 minutes prior to departure, while international flights require check-in 180 minutes prior to departure. Inability to check in on time may result in cancellation of the reservation with no refund.<br>
                                                    5. According to the airlines baggage policy, each passenger is permitted a certain number of checked and carry-on bags. There may be additional charges for excess baggage. The airline is not liable for any loss or damage to baggag<br>
                                                    6.	Depending on the fare rules, cancellations or changes to a reservation might incur a fee. If applicable, refunds will be processed using the original payment method.<br>
                                                    7.	Due to operational or safety considerations, the airline reserves the right to cancel, reschedule, or delay flights. In such situations, the airline will make reasonable efforts to notify passengers and offer alternative travel options or refunds in accordance with applicable regulations.<br>
                                                    8.	The airline reserves the right to refuse boarding to any passenger deemed unfit for travel, lacking valid travel documents, or posing a security risk.<br>
                                                    9.	At the time of booking, passengers requiring special assistance must notify the airline. However, the airline cannot guarantee the availability of particular services.<br>
                                                    10.	The applicable laws and international conventions limit the airlines liability for any loss, damage, or injury resulting from the carriage of passengers and their baggage.<br>
                                                    11.	The laws of India shall govern these terms and conditions and their interpretation. Any disputes arising out of these terms and conditions are subject to the exclusive jurisdiction of the Indian courts.<br>';
                $html .= htmlspecialchars_decode($rlt['terms_and_conditions']);
                $html .= '</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                <tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                            background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Important Notice</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:100%"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="4" style="font-size: 11px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;
                                                        padding: 8px;"><strong>Tips for a hassle-free travel experience</strong></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;width: 25%;
                                                        padding: 8px;text-align: center;"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"></td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">Free mandatory web Check-in</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">180 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">90 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">60 min before departure</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: normal;line-height:18px;padding: 8px;text-align: center;">
                                                            Check-in online for free 48 hr to 60 min before flight.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Reach the airport to allow yourself sufficient time for necessary procedures.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Drop your bags and proceed for boarding.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">Boarding gate closes.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 15px;width: 100%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;height:20px;line-height:30px;color: #013871;font-weight:bold;
                                                        padding: 8px;text-align: center;"><strong>For Your Benefits</strong></th>
                                                    </tr>
                                                    <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr >
                                                </thead>
                                                <tbody>
                                                <tr>
                                                <td style="font-size: 10px;font-weight: 900;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;text-align: center;">
                                                    <a href="' . $airlineDetails[0]['state_regulation_policy'] . ' " target="_blank">
                                                        <img alt="state_itinerary.png" src="state_wise_regulation.png" width="auto">
                                                    </a>
                                                </td>
                                            </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr style="page-break-after:always">
                                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
                            </tr><tr>
                            <td>
                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                    <tbody>
                                        <tr>
                                        <td style="width: 100%;background-color:#ffffff;
                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                                            </tr>


                                    </tbody>
                                </table>
                            </td>
                        </tr>
                            <tr>
                            <td style=" background-color: #ffffff;
                                height: 4px;" class="blueline"></td>
                            </tr>

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #785eff;height:22px;line-height:19px;vertical-align:top;"><strong>For your information</strong></th>

                                                        </tr>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;border-bottom:10px solid #ffffff;
                                                        background-color: #ffffff;color:#ffffff;height:20px;line-height:20px;display:block;vertical-align:top;
                                                        padding: 8px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                    <td style="text-align: center; padding: 68px;">
                                                    
                                                </td>
                                                        <td style="padding: 90px;">
                                                            
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >


                                    <tr nobr="true">
                                    <td style="width: 100%; padding-left: 0;">
                                    <table style="width: 100%;">
                                        <tbody>';
                if ($is_voucher == '0') {
                    $html = $html . '<tr>
                                                        <td style="width:50%;font-size: 10px;font-weight: 600;line-height:15px;margin-left:0;">
                                                        <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                            <thead>
                                                                <tr>
                                                                    <th colspan="3" style="font-size: 10px;
                                                                    font-weight: 600;line-height:20px;padding: 20px;border: 1px solid #dadada;padding: 8px;">
                                                                        &nbsp;<strong>Fare Summary</strong>
                                                                    </th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Airfare Charges
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total_ex_tax_fees']) . '
                                                                        </td>
                                                                    </tr>

                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;padding-left:8px;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            &nbsp;&nbsp;GST/K3
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['gst_k3']) . '
                                                                        </td>
                                                                    </tr>';

                    if (!empty($paid_by_taxivaxi_charges['seat_charges']) && $paid_by_taxivaxi_charges['seat_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Seat Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['seat_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }
                    if (!empty($paid_by_taxivaxi_charges['meal_charges']) && $paid_by_taxivaxi_charges['meal_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;padding-left:8px;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Meal Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['meal_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['date_change_charges']) && $paid_by_taxivaxi_charges['date_change_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Date Change Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['date_change_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['extra_baggage_charges']) && $paid_by_taxivaxi_charges['extra_baggage_charges'] !=
                        0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Extra Baggage Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['extra_baggage_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['fast_forward_charges']) && $paid_by_taxivaxi_charges['fast_forward_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Fast Forward Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['fast_forward_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['vip_service_charges']) && $paid_by_taxivaxi_charges['vip_service_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            VIP Service Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['vip_service_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($rlt['total_cancellation_paid_by_taxivaxi']) && $rlt['total_cancellation_paid_by_taxivaxi'] != 0) {
                        $html = $html . '<tr>
                                                                            <td
                                                                                style="font-size: 10px;width:50%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Client Cancellation Paid
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                                INR
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                                ' . $this->toLocalNumberFormat($rlt['total_cancellation_paid_by_taxivaxi']) . '
                                                                            </td>
                                                                        </tr>';
                    }

                    $html = $html . '

                <tr>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    Others
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    INR
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                    ' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '
                    </td>
            </tr><tr>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            Total Fare
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total']) . '
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </td>

                                                    </tr>';
                }
                $html = $html . '</tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >

                                    <tr>
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%; font-weight: 600;font-family: Arial, Helvetica, sans-serif; background-color: #785eff;line-height:19px;height:22px;display:block;vertical-align:top; padding: 8px;text-align:center"> BAI INFOSOLUTIONS PRIVATE LIMITED<br>Tower B, 6th floor, Unit no. 603, GLOBAL BUSINESS PARK, Sikanderpur, Sector 26, Gurugram, Haryana 122002.<br>+911244234958<br>info@cotrav.co</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                <tr>
                                                    <td style="font-size: 10px; width: 100%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                <tr style="padding-top: 90px;">
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                    <td style="font-size: 10px; width: 30%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px; text-align: center;">
                                                    <img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" style="width: 190px;text-aligh:center;"> </td>
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;background-color: #f1f1f1;color:#666;width: 100%;
                                                            font-weight: normal;line-height:15px;text-align: center;">
                                                            Copyright ' . date("Y") . ' Cotrav All rights reserved.
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td style=" background-color: #f1f1f1;
                                                        height: 4px;" class="blueline"></td>
                                                    </tr >
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </body>
        </html>';
        return $html;
    }

    public function createPDF($rlt, $html, $is_bill = 0, $is_voucher = 0)
    {
        $reference_no = $rlt['reference_no'];
        if ($is_bill) {
            $reference_no = $rlt['bill_reference_no'];
        }

        //$reference_no = time();
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('TaxiVaxi');
        $pdf->SetTitle($reference_no);
        $pdf->SetSubject($reference_no);
        $pdf->SetKeywords('');

        // remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);

        // $pdf->setHtmlHeader(false);
        // set default monospaced font
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // set margins
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        // set auto page breaks
        $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);

        // set image scale factor
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // set some language-dependent strings (optional)
        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
            require_once dirname(__FILE__) . '/lang/eng.php';
            $pdf->setLanguageArray($l);
        }

        //echo dirname(__FILE__); die;
        // ---------------------------------------------------------
        // set default font subsetting mode
        $pdf->setFontSubsetting(true);

        // Set font
        // dejavusans is a UTF-8 Unicode font, if you only need to
        // print standard ASCII chars, you can use core fonts like
        // helvetica or times to reduce file size.
        $pdf->SetFont('dejavusans', '', 10, '', true);

        // Add a page
        // This method has several options, check the source code documentation for more information.
        $pdf->AddPage();

        // $pdf->setHeaderCallback(function($pdf) {
        //     if ($pdf->getPage() > 1) {
        //         $image_file = 'https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png';
        //         $pdf->Image($image_file, 10, 10, 30, '', 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        //     }
        // });
        // if ($pdf->getPage() > 1) {
        // $pdf->SetHeaderData('https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png', 30, 'Document Title', 'Document Subject', array(0,0,0), array(0,0,0));
        // }
        // set text shadow effect
        //$pdf->setTextShadow(array('enabled'=>true, 'depth_w'=>0.2, 'depth_h'=>0.2, 'color'=>array(196,196,196), 'opacity'=>1, 'blend_mode'=>'Normal'));
        // Set some content to print
        // Print text using writeHTMLCell()

        $pdf->writeHTML($html, true, false, true, false, '');
        // ---------------------------------------------------------
        // Close and output PDF document
        // This method has several options, check the source code documentation for more information.
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name) {
            $img_name = $image_name . "." . $image_ext;
        } else {
            $img_name = time() . "." . $image_ext;
        }

        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/flight_tickets/";
        //$output_path = $_SERVER['DOCUMENT_ROOT'];
        //$output_path = "C:\\xampp\\htdocs\\corp.tv\\public_html\\images\\flight_tickets\\";
        if (!$is_bill) {
            $people = $rlt['People'][0];
            $people_name = str_ireplace(' ', '_', $people['people_name']);
            $from_city = $rlt['from_city'];
            $to_city = $rlt['to_city'];
            //$pdf->Output($output_path.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf', 'F');
            //$pdf_url = FLIGHT_TICKET_BASE.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf';
            //return $output_path.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf';
            if ($is_voucher == '1') {
                $pdf->Output($output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf', 'F');
                $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf';
                return $output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf';
            } else {
                $pdf->Output($output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf', 'F');
                $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf';
                return $output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf';
            }
        } else {
            $pdf->Output($output_path . $reference_no . '.pdf', 'F');
            $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '.pdf';
            return $output_path . $reference_no . '.pdf';
        }

        //============================================================+
        // END OF FILE
        //============================================================+
    }

    public function createVoucherHTML($rlt)
    {
        $city = $rlt['city'];
        $booking_ref_no = $rlt['reference_no'];
        $voucher_no = $rlt['voucher_number'];
        $room_type = $rlt['assigned_room_type'];
        $hotel_name = $rlt['assigned_hotel'];
        $hotel_address = $rlt['assigned_hotel_address'];
        $room_occupancy = $rlt['room_occupancy'];
        $hotel_contact = $rlt['hotel_contact'];
        $hotel_email = $rlt['hotel_email'];
        $checkin_date = $rlt['arrival_datetime'];
        $pickup_datetime_taxivaxi = $rlt['arrival_datetime'];
        $checkin_date = date('d-m-Y', strtotime($rlt['arrival_datetime']));
        $checkin_time = date('h:i A', strtotime($rlt['arrival_datetime']));
        $checkout_date = date('d-m-Y', strtotime($rlt['dep_datetime']));
        $checkout_time = date('h:i A', strtotime($rlt['dep_datetime']));
        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));

        $person_name = $rlt['people_name'];
        $person_contact = $rlt['people_contact'];
        $person_email = $rlt['people_email'];
        $no_of_seats = $rlt['no_of_seats'];
        $days = $rlt['days'];
        $agent_booking_id = $rlt['agent_id'];
        $is_ac_room = $rlt['is_ac_room'];
        $daily_breakfast = $rlt['daily_breakfast'];
        $meal_plan = $rlt['meal_plan'];

        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>Confirmation Voucher</title>
            <!-- <link href="https://fonts.googleapis.com/css?family=Open+Sans|PT+Sans" rel="stylesheet"> -->
        </head>

        <body style="font-family: PT Sans;">

            <table border="1" cellpadding="0" style="width: 620px">

                <table cellpadding="0" cellspacing="5" style="width: 620px">
                    <tr>
                        <td style="width: 30%">
                            <span style="font-size:10px">' . $assign_time . '</span>
                        </td>
                        <td colspan="2">
                            <strong style="font-size: 16px; text-decoration: underline">Hotel Confirmation Voucher</strong><br>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span style="font-size: 10px">Taxivaxi Booking Id: ' . $booking_ref_no . '</span><br>
                        </td>
                        <td>&nbsp;</td>
                        <td style="width: 37%; text-align: right;">&nbsp;
                            <!--<img src="https://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>
                            <span style="font-size: 12px">BAI INFOSOLUTIONS PVT LTD</span>-->
                        </td><!-- LOGO -->
                    </tr>
                </table><!-- End of TABLE 1 -->

                <table cellpadding="0" cellspacing="5" style="width: 620px">
                    <tbody>
                        <tr>
                            <td colspan="3"><strong style="font-size: 13px">Dear ' . $person_name . '</strong></td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr bgcolor="#bd8100">
                            <td colspan="3" style="text-align: center; vertical-align: middle; height: 30px; font-weight: bold; font-size: 13px; color: #fff">
                                Your Booking is Confirmed
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="font-size: 10px;border-right: 2px solid #ccc; width: 300px">
                                <span>Thank You For using Taxivaxi.com to book your hotels.</span><br>
                                <span>For Your Reference,</span><br>
                                <span>Your TaxiVaxi Booking ID is <b>' . $booking_ref_no . '</b></span><br>
                                <span>Agent Booking ID is <b>' . $agent_booking_id . '</b></span><br>
                                <span>Your Voucher ID(To be Used at the Hotel) is <b>' . $voucher_no . '</b></span><br><br>
                            </td>
                            <td width="10px">&nbsp;</td>
                            <td width="180px" style="font-size: 10px;">
                                <span>User Details</span><br>';

                $i = 1;
                foreach ($rlt['People'] as $people) {
                    $html .= '<span><b>Name: </b> ' . $people['people_name'] . '</span><br>';
                    $html .= '<span><b>Email :</b> ' . $people['people_email'] . '</span>';
                    if ($i == $rlt['no_of_seats'] - 1) {
                        $html .= "<br><br>";
                    }

                }
                $html .= '</td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan="3" bgcolor="#fff9e8" style="padding: 8px;padding-bottom: 4px; text-align: center; width: 600px">
                                <span style="font-size: 10px;float: none;">THIS IS YOUR HOTEL CONFIRMATION VOUCHER</span><br>
                                <span style="font-size: 10px;float: none;">A PRINTED COPY OF THIS MUST BE PRESENTED AT THE HOTEL AT THE TIME OF CHECK-IN</span>
                            </td>
                        </tr>
                    </tbody>
                </table><!-- End of TABLE 2 -->

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%;">
                    <tbody>
                        <tr>
                            <td colspan="2"><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Details</strong></td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>
                        <tr>
                            <td width="200px" style="font-size: 10px;">
                                <span>' . $hotel_name . '</span><br>
                                <span style="margin: 0">' . $hotel_address . '</span><br>
                                <!--<span style="margin: 0">Mall Road, Shimla</span><br>-->
                                <br>
                                <span style="margin: 0">Contact: ' . $hotel_contact . '</span><br>
                                <span style="margin: 0">E-Mail: ' . $hotel_email . '</span>
                            </td>
                            <td width="396px">
                                <table width="400px">
                                    <thead>
                                    <tr style="font-size: 10px; text-align: left">
                                        <th>Check in</th>
                                        <th>Check out</th>
                                        <th>#Nights</th>
                                        <th>Travellers</th>
                                        <th>Is Room AC</th>
                                        <th>Meal Plan</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                        <tr style="font-size: 10px;">
                                            <td>' . $checkin_date . ' <br>(' . $checkin_time . ')</td>
                                            <td>' . $checkout_date . ' <br>(' . $checkout_time . ')</td>
                                            <td>' . $days . '</td>
                                            <td>' . $no_of_seats . '</td>
                                            <td>' . $is_ac_room . '</td>
                                            <td>' . $meal_plan . '</td>
                                        </tr>
                                    </tbody>

                                </table>
                                <br>
                                <span style="font-size: 12px;"><b>Room Type:</b> ' . $room_type . '</span>
                            </td>
                        </tr>

                    </tbody>
                </table><!-- End of TABLE 3 -->

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Cancellation Policy</strong>
                            <hr style="border: 2px solid #3498DB; margin: 0px">
                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <span style="font-size: 10px;margin: 0;">The standard cancellation charges shall be applicable as per the contract or as conveyed at the time of booking.</span>
                                <!--<ul style="margin: 0;font-size: 10px;">
                                    <li>The standard cancellation charges shall be applicable as per the contract or as conveyed by our team at the time of booking.</li>
                                    <ul>
                                        <li>If the booking is cancelled 7 days before the check-in, no charges shall apply.</li>
                                        <li>  If the booking is cancelled within 7 days of the check-in but before 3 days from check-in 50% of the total charge shall be applicable.</li>
                                        <li>If the booking is cancelled within 3 days of check-in 100% of the total charge shall be applicable.</li>
                                    </ul>
                                    <li> Please note that some of the hotels have different cancellation policy and it may vary from the above. In case of variable cancellation charges, the same shall be applicable on actual</li>
                                </ul>-->
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">General Hotel Policy</strong>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <ul style="margin: 0;font-size: 10px;">
                                    <li>The standard checkin time is 12:00 PM and the standard checkout time is 12:00 PM. Early checkin or late checkout is strictly subjected to availability and may be chargeable by the hotel. Any early checkin or late checkout request must be directed and reconfirmed with hotel directly.</li>
                                    <li>Valid ID proof is required at the time of check in for all guests.</li>
                                    <li>Locals and unmarried couples are not allowed ( 30 KM area radius from hotel take as a local area).</li>
                                    <li>Most hotels do not allow unmarried / unrelated couples to checkin.</li>
                                    <li>This is at full discretion of the hotel management. No refund would be applicable in case the hotel denies checkin under such circumstances .</li>
                                    <li>In case the hotel policy changes for check-in or check-out or any other services, TaxiVaxi takes no responsibility of the same.</li>
                                </ul>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Terms & Conditions</strong>
                            <hr style="border: 2px solid #3498DB;">

                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <span style="font-size: 10px; margin: 0;">TaxiVaxi only provides a platform to enable transaction between agent, clients, users & agent\'s customers.</span>
                                <span style="font-size: 12px;margin: 0;">Platform is responsible for</span>
                                    <ul style="margin: 0;font-size: 10px;">
                                        <li>Issuing a valid hotel voucher (a voucher that should be accepted by the hotel).</li>
                                        <li>Providing support in the event of cancellation.</li>
                                        <li>Providing customer support and information in case of any inconvenience.</li>
                                    </ul>
                                <span style="font-size: 12px;margin: 0;">Platform is not responsible for</span>
                                    <ul style="margin: 0;font-size: 10px;">
                                        <li>The hotel employees being rude.</li>
                                        <li>Deficiency in service by agent or hotel.</li>
                                        <li>The hotel canceling the booking due to unavoidable reasons.</li>
                                    </ul>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">TaxiVaxi Contact Information</strong>
                            <hr style="border: 2px solid #3498DB;">

                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td style="display: inline-block;">
                                <span style="font-size: 10px;margin: 0;"><b>Email: </b>hotel@taxivaxi.com</span><br>
                                <!--<span style="font-size: 10px;margin: 0;"><b>Contact: </b>011 3959 5267</span>-->
                            </td>
                        </tr>
                    </tbody>
                </table>

            </table><!-- End of MAIN TABLE -->

        </body>
        </html>';
        return $html;
    }

    public function createCotravVoucherHTML($rlt)
    {
        $city = $rlt['city'];
        $booking_ref_no = $rlt['reference_no'];
        $voucher_no = $rlt['voucher_number'];
        $room_type = $rlt['assigned_room_type'];
        $hotel_name = $rlt['assigned_hotel'];
        $hotel_address = $rlt['assigned_hotel_address'];
        $room_occupancy = $rlt['room_occupancy'];
        $hotel_contact = $rlt['hotel_contact'];
        $hotel_email = $rlt['hotel_email'];
        $checkin_date = $rlt['arrival_datetime'];
        $pickup_datetime_taxivaxi = $rlt['arrival_datetime'];
        $checkin_date = date('d-m-Y', strtotime($rlt['arrival_datetime']));
        $checkin_time = date('h:i A', strtotime($rlt['arrival_datetime']));
        $checkout_date = date('d-m-Y', strtotime($rlt['dep_datetime']));
        $checkout_time = date('h:i A', strtotime($rlt['dep_datetime']));
        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));

        $person_name = $rlt['people_name'];
        $person_contact = $rlt['people_contact'];
        $person_email = $rlt['people_email'];
        $no_of_seats = $rlt['no_of_seats'];
        $days = $rlt['days'];
        $agent_booking_id = $rlt['agent_id'];
        $is_ac_room = $rlt['is_ac_room'];
        $daily_breakfast = $rlt['daily_breakfast'];
        $meal_plan = $rlt['meal_plan'];

        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>Confirmation Voucher</title>
            <!-- <link href="https://fonts.googleapis.com/css?family=Open+Sans|PT+Sans" rel="stylesheet"> -->
        </head>

        <body style="font-family: PT Sans;">

            <table border="1" cellpadding="0" style="width: 620px">

                <table cellpadding="0" cellspacing="5" style="width: 620px">
                    <tr>
                        <td style="width: 30%">
                            <span style="font-size:10px">' . $assign_time . '</span>
                        </td>
                        <td colspan="2">
                            <strong style="font-size: 16px; text-decoration: underline">Hotel Confirmation Voucher</strong><br>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span style="font-size: 10px">Cotrav Booking Id: ' . $booking_ref_no . '</span><br>
                        </td>
                        <td>&nbsp;</td>
                        <td style="width: 37%; text-align: right;">&nbsp;
                            <!--<img src="https://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>
                            <span style="font-size: 12px">BAI INFOSOLUTIONS PVT LTD</span>-->
                        </td><!-- LOGO -->
                    </tr>
                </table><!-- End of TABLE 1 -->

                <table cellpadding="0" cellspacing="5" style="width: 620px">
                    <tbody>
                        <tr>
                            <td colspan="3"><strong style="font-size: 13px">Dear ' . $person_name . '</strong></td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr bgcolor="#bd8100">
                            <td colspan="3" style="text-align: center; vertical-align: middle; height: 30px; font-weight: bold; font-size: 13px; color: #fff">
                                Your Booking is Confirmed
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="font-size: 10px;border-right: 2px solid #ccc; width: 300px">
                                <span>Thank You For using cotrav.co to book your hotels.</span><br>
                                <span>For Your Reference,</span><br>
                                <span>Your Cotrav Booking ID is <b>' . $booking_ref_no . '</b></span><br>
                                <span>Agent Booking ID is <b>' . $agent_booking_id . '</b></span><br>
                                <span>Your Voucher ID(To be Used at the Hotel) is <b>' . $voucher_no . '</b></span><br><br>
                            </td>
                            <td width="10px">&nbsp;</td>
                            <td width="180px" style="font-size: 10px;">
                                <span>User Details</span><br>';

                $i = 1;
                foreach ($rlt['People'] as $people) {
                    $html .= '<span><b>Name: </b> ' . $people['people_name'] . '</span><br>';
                    $html .= '<span><b>Email :</b> ' . $people['people_email'] . '</span>';
                    if ($i == $rlt['no_of_seats'] - 1) {
                        $html .= "<br><br>";
                    }

                }
                $html .= '</td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan="3" bgcolor="#fff9e8" style="padding: 8px;padding-bottom: 4px; text-align: center; width: 600px">
                                <span style="font-size: 10px;float: none;">THIS IS YOUR HOTEL CONFIRMATION VOUCHER</span><br>
                                <span style="font-size: 10px;float: none;">A PRINTED COPY OF THIS MUST BE PRESENTED AT THE HOTEL AT THE TIME OF CHECK-IN</span>
                            </td>
                        </tr>
                    </tbody>
                </table><!-- End of TABLE 2 -->

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%;">
                    <tbody>
                        <tr>
                            <td colspan="2"><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Details</strong></td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>
                        <tr>
                            <td width="200px" style="font-size: 10px;">
                                <span>' . $hotel_name . '</span><br>
                                <span style="margin: 0">' . $hotel_address . '</span><br>
                                <!--<span style="margin: 0">Mall Road, Shimla</span><br>-->
                                <br>
                                <span style="margin: 0">Contact: ' . $hotel_contact . '</span><br>
                                <span style="margin: 0">E-Mail: ' . $hotel_email . '</span>
                            </td>
                            <td width="396px">
                                <table width="400px">
                                    <thead>
                                    <tr style="font-size: 10px; text-align: left">
                                        <th>Check in</th>
                                        <th>Check out</th>
                                        <th>#Nights</th>
                                        <th>Travellers</th>
                                        <th>Is Room AC</th>
                                        <th>Meal Plan</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                        <tr style="font-size: 10px;">
                                            <td>' . $checkin_date . ' <br>(' . $checkin_time . ')</td>
                                            <td>' . $checkout_date . ' <br>(' . $checkout_time . ')</td>
                                            <td>' . $days . '</td>
                                            <td>' . $no_of_seats . '</td>
                                            <td>' . $is_ac_room . '</td>
                                            <td>' . $meal_plan . '</td>
                                        </tr>
                                    </tbody>

                                </table>
                                <br>
                                <span style="font-size: 12px;"><b>Room Type:</b> ' . $room_type . '</span>
                            </td>
                        </tr>

                    </tbody>
                </table><!-- End of TABLE 3 -->

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Cancellation Policy</strong>
                            <hr style="border: 2px solid #3498DB; margin: 0px">
                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <span style="font-size: 10px;margin: 0;">The standard cancellation charges shall be applicable as per the contract or as conveyed at the time of booking.</span>
                                <!--<ul style="margin: 0;font-size: 10px;">
                                    <li>The standard cancellation charges shall be applicable as per the contract or as conveyed by our team at the time of booking.</li>
                                    <ul>
                                        <li>If the booking is cancelled 7 days before the check-in, no charges shall apply.</li>
                                        <li>  If the booking is cancelled within 7 days of the check-in but before 3 days from check-in 50% of the total charge shall be applicable.</li>
                                        <li>If the booking is cancelled within 3 days of check-in 100% of the total charge shall be applicable.</li>
                                    </ul>
                                    <li> Please note that some of the hotels have different cancellation policy and it may vary from the above. In case of variable cancellation charges, the same shall be applicable on actual</li>
                                </ul>-->
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">General Hotel Policy</strong>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <ul style="margin: 0;font-size: 10px;">
                                    <li>The standard checkin time is 12:00 PM and the standard checkout time is 12:00 PM. Early checkin or late checkout is strictly subjected to availability and may be chargeable by the hotel. Any early checkin or late checkout request must be directed and reconfirmed with hotel directly.</li>
                                    <li>Valid ID proof is required at the time of check in for all guests.</li>
                                    <li>Locals and unmarried couples are not allowed ( 30 KM area radius from hotel take as a local area).</li>
                                    <li>Most hotels do not allow unmarried / unrelated couples to checkin.</li>
                                    <li>This is at full discretion of the hotel management. No refund would be applicable in case the hotel denies checkin under such circumstances .</li>
                                    <li>In case the hotel policy changes for check-in or check-out or any other services, Cotrav takes no responsibility of the same.</li>
                                </ul>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Terms & Conditions</strong>
                            <hr style="border: 2px solid #3498DB;">

                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <span style="font-size: 10px; margin: 0;">Cotrav only provides a platform to enable transaction between agent, clients, users & agent\'s customers.</span>
                                <span style="font-size: 12px;margin: 0;">Platform is responsible for</span>
                                    <ul style="margin: 0;font-size: 10px;">
                                        <li>Issuing a valid hotel voucher (a voucher that should be accepted by the hotel).</li>
                                        <li>Providing support in the event of cancellation.</li>
                                        <li>Providing customer support and information in case of any inconvenience.</li>
                                    </ul>
                                <span style="font-size: 12px;margin: 0;">Platform is not responsible for</span>
                                    <ul style="margin: 0;font-size: 10px;">
                                        <li>The hotel employees being rude.</li>
                                        <li>Deficiency in service by agent or hotel.</li>
                                        <li>The hotel canceling the booking due to unavoidable reasons.</li>
                                    </ul>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Cotrav Contact Information</strong>
                            <hr style="border: 2px solid #3498DB;">

                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td style="display: inline-block;">
                                <span style="font-size: 10px;margin: 0;"><b>Email: </b>hotel@cotrav.co</span><br>
                                <!--<span style="font-size: 10px;margin: 0;"><b>Contact: </b>011 3959 5267</span>-->
                            </td>
                        </tr>
                    </tbody>
                </table>

            </table><!-- End of MAIN TABLE -->

        </body>
        </html>';
        return $html;
    }

    public function toLocalNumberFormat($value)
    {
        return number_format(round($value, 2), 2, '.', ',');
    }

    

}

// Initiiate Library
$api = new GENERATEBOOKING;
$api->processApi();