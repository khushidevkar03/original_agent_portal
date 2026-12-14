<?php
ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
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


define("TAXIVAXI_NUMBER", "9560073077, 8882888775, 9625504125"); //Vinod Singh, Ankit Gupta, Ankit Gupta
define("TAXIVAXI_RADIO_NUMBER", "9654649395, 8788490327"); //Nitin Virat, Jana Shinde
define("TAXIVAXI_LOC_OT_NUMBER", "9560073077, 8882888775, 9625504125");
define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 9649874123");  //Jana, Rekha
define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
define("TAXIVAXI_TAXI_EMAILS", "vinod.singh@taxivaxi.in,sashikanta.dey@taxivaxi.com");
define("TAXIVAXI_BUS_TRAIN_EMAILS", "jana.shinde@taxivaxi.in");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");

// define("BASE_IMG_PATH","C:\\xampp\\htdocs\\corp.tv\\public_html\\images\\");
// define("BASE_URL_IMG","https://business.tv/images/");
// define("BASE_URL","https://business.tv/");

define("BASE_IMG_PATH", "/home3/taxivaxi/public_html/corporate/public_html/images/");
define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");

require_once ('../../../vendor/autoload.php');

use PHPExcel;
use PHPExcel_IOFactory;
use PHPExcel_Writer_Excel2007;


class REPORTS extends REST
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
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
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
    public function checkTaxivaxiAdmin($token_id) {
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

    public function checkAdmin($token_id) {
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
     
    private function getAllRecords(){
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        
        
        $query = "SELECT r.* 
		from reports `r`
		where user_id = $admin_id ORDER BY created_at DESC";


        // $response = array(
        //     'success' => "1",
        //     'response' => $query
        // );
        // $this->response($this->json($response), 200);

        // $query = "SELECT r.* 
        // from reports `r` ORDER BY created_at DESC";

        $sql = mysqli_query($this->db, $query);
                    
        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $rlt;
            }
            $response = array(
                'success' => "1",
                'response' => $result
            );
            $this->response($this->json($response), 200);

        }else{
            $response = array(
                'success' => "0",
                'error' => "1",
                'message' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
            
        }
        
    }

    private function getReportStatus(){
        $token_id = $this->_request['access_token'];
        $report_id = $this->_request['report_id'];
        

        
        $query = "SELECT generate_csv,created_at, status 
		from reports
		where id = $report_id";
        $sql = mysqli_query($this->db, $query);
        if($sql) {
            $result = mysqli_fetch_assoc($sql);
            $generateCsv = $result['generate_csv'];
            $created_date = $result['created_at'];
            $status = $result['status'];


            $response = array(
                'success' => 1,
                'response' =>  $generateCsv,
                'created_date' =>$created_date,
                'status' => $status
            );
            http_response_code(200);
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        } else {
            $response = array(
                'success' => 0,
                'error' => 'Database query failed'
            );
            http_response_code(500); 
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        }
    }

    private function getCustomBillReport() {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        $from_date = $this->_request['from_date'];
        $report = $this->_request['report'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $company_id = $this->_request['company_id'];
        $bill_type = $this->_request['bill_type'];
        $bill_status = $this->_request['bill_status'];

        $todate = $this->_request['to_date'];
        $subject = "custom_bill_report_from_{$from_date}_to_{$todate}";
        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date) 
		VALUES ('$taxivaxi_admin_id','$subject','$from_date','$todate')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }
        

        
        $query_p = '';

        $query1 = "SELECT bills.id, bills.bill_type, bills.admin_id, bills.bill_reference_no, bills.basic_value, bills.management_fee, bills.extras, bills.created_at, a.corporate_name, bills.bill_amount, bills.tds, bills.total_tax, bills.payable_amount, bills.outstanding_amount, bills.payment_date, a.billing_state_id, a.gst_id, bills.payment_mode, bills.billing_entity, bills.invoice_count, bills.booking_ids, be.gst_id `entity_gst_id`, bills.comment, bills.is_tax_invoice, bills.po_number, bills.tax_invoice_id from bills left join admins `a` on bills.admin_id = a.id left join billing_entities `be` on be.entity_name = bills.billing_entity and be.admin_id = bills.admin_id where bills.is_tax_invoice = 0 and bills.created_at between '$from_date' and '$to_date'";

        switch ($bill_type) {
            case 'taxi': {
                    $query1 .= " AND bills.bill_type in (0,1,2)";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact,p.designation from people `p` INNER JOIN people_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'bus': {
                    $query1 .= " AND bills.bill_type = 3";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact,p.designation from people `p` INNER JOIN bus_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'train': {
                    $query1 .= " AND bills.bill_type = 4";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact,p.designation from people `p` INNER JOIN people_train_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'hotel': {
                    $query1 .= " AND bills.bill_type = 5";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact,p.designation from people `p` INNER JOIN people_hotel_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'flight': {
                    $query1 .= " AND bills.bill_type = 6";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact,p.designation from people `p` INNER JOIN people_flight_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'all': {
                    // $query1 .= " AND bills.bill_type in (0,1,2,3,4,5,6)";
                    break;
                }
        }

        switch ($bill_status) {
            case 'paid': {
                    $query1 .= " AND bills.is_paid = 1";
                    break;
                }
            case 'unpaid': {
                    $query1 .= " AND bills.is_paid = 0";
                    break;
                }
            case 'all': {
                    break;
                }
        }

        if ($company_id != 'all')
            $query1 .= " AND bills.admin_id = '$company_id'";

        $query1 .= " ORDER BY bills.id";

        /*
         * $response = array('success' => "0", 'error' => $query1);
         * $this->response($this->json($response),200);
         */

        $sql1 = mysqli_query($this->db, $query1);

        $i = 0;
        $result = array();
        while ($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)) {
            $query_people = $query_p;

            $bill_id = $rlt1['id'];
            $bill_type = $rlt1['bill_type'];
            $admin_id = $rlt1['admin_id'];
            $corporate_code = $rlt1['corporate_code'];
            $booking_ids = $rlt1['booking_ids'];
            // $booking_id = 0;

            $passenger_name = '';
            $passenger_contact = '';
            $passenger_id = '';

            if ($bill_type == '3')
                $query_people .= " WHERE pb.id = '$booking_ids' LIMIT 1";
            else
                $query_people .= " WHERE pb.booking_id = '$booking_ids' LIMIT 1";

            // $this->sendErrorResponse($query_people);

            $sql_p = mysqli_query($this->db, $query_people);
            if (mysqli_num_rows($sql_p) > 0) {
                $rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC);
                $passenger_name = $rlt_p['people_name'];
                $passenger_contact = $rlt_p['people_contact'];
                $passenger_id = $rlt_p['people_cid'];
            }

            
            $query = "";

            if ($bill_type == '0' || $bill_type == '1' || $bill_type == '2' || $bill_type == '9')
                $query = "SELECT b.id,b.reference_no,i.created,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate,i.extras,i.driver, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.total_ex_tax, a.billing_state_id, a.gst_id
					from bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id' and b.is_deleted = 0 
					order by b.id asc";
            elseif ($bill_type == '3')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, a.gst_id, i.operator_total `paid_by_taxivaxi`
					from bus_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join bus_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id' and b.is_deleted = 0 
					order by b.id asc";
            elseif ($bill_type == '4')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total_ex_surcharge, i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, i.surcharge, a.gst_id
					from train_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join train_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id' and b.is_deleted = 0 
					order by b.id asc";
            elseif ($bill_type == '5')
                $query = "SELECT b.id,b.reference_no as booking_id,b.days,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.total_ex_tax, b.days, b.assigned_hotel, b.assigned_room_type, b.portal_used, i.paid_by_taxivaxi, a.billing_state_id, a.gst_id, i.tax_on_room, i.paid_by_taxivaxi
					from hotel_bookings `b`
					left join admins `a` on b.admin_id = a.id
					inner join hotel_invoice `i` on i.booking_id = b.id
					inner join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id' and b.is_deleted = 0 
					order by b.id asc";
            elseif ($bill_type == '6')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, a.gst_id, i.booking_comment, i.paid_by_taxivaxi
					from flight_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join flight_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id' and b.is_deleted = 0 
					order by b.id asc";
            elseif ($bill_type == '7')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, a.gst_id, i.booking_comment
					from flight_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join flight_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id' and b.is_deleted = 0 
					order by b.id asc";
            elseif ($bill_type == '8')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, a.gst_id, i.booking_comment
					from flight_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join flight_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id' and b.is_deleted = 0 
					order by b.id asc";

            $i++;
            $rlt2['S.No'] = $i;
            $rlt2['Bill No.'] = $rlt1['bill_reference_no'];
            $rlt2['Bill Type'] = '';
            switch ($rlt1['bill_type']) {
                case '0': {
                        $rlt2['Bill Type'] = 'Radio';
                        break;
                    }
                case '1': {
                        $rlt2['Bill Type'] = 'Local';
                        break;
                    }
                case '2': {
                        $rlt2['Bill Type'] = 'Outstation';
                        break;
                    }
                case '3': {
                        $rlt2['Bill Type'] = 'Bus';
                        break;
                    }
                case '4': {
                        $rlt2['Bill Type'] = 'Train';
                        break;
                    }
                case '5': {
                        $rlt2['Bill Type'] = 'Hotel';
                        break;
                    }
                case '6': {
                        $rlt2['Bill Type'] = 'Flight';
                        break;
                    }
                case '7': {
                        $rlt2['Bill Type'] = 'Meals';
                        break;
                    }
                case '8': {
                        $rlt2['Bill Type'] = 'Water Bottle';
                        break;
                    }
                case '9': {
                        $rlt2['Bill Type'] = 'Reverse Logistics';
                        break;
                    }
                case '10': {
                        $rlt2['Bill Type'] = 'Warehouse';
                        break;
                    }
                case '11': {
                        $rlt2['Bill Type'] = 'Travel';
                        break;
                    }
                case '12': {
                        $rlt2['Bill Type'] = 'Shuttle';
                        break;
                    }
                case '13': {
                        $rlt2['Bill Type'] = 'Event';
                        break;
                    }
                case '14': {
                        $rlt2['Bill Type'] = 'Others';
                        break;
                    }
            }

            $rlt2['Bill Date'] = $this->safeDate($rlt1['created_at']);
            $rlt2['Company Name'] = $rlt1['corporate_name'];
            $rlt2['PO Number'] = $rlt1['po_number'];
            //$rlt2['No. Of Bookings'] = $rlt1['invoice_count'];
            //$rlt2['Booking IDs'] = '';
            //$rlt2['Passenger Name'] = $passenger_name;
            //$rlt2['Passenger Contact'] = $passenger_contact;
            $rlt2['BASIC VALUE'] = $rlt1['basic_value'];
            $rlt2['EXTRAS'] = $rlt1['extras'];
            $rlt2['DRIVER CHARGE'] = '0';
            $rlt2['MANAGEMENT FEE'] = $rlt1['management_fee'];
            $rlt2['PG Charges'] = '0';
            //$rlt2['NIGHTS'] = '0';
            $rlt2['CGST'] = '0';
            $rlt2['SGST'] = '0';
            $rlt2['IGST'] = '0';
            $rlt2['TOTAL TAX'] = $rlt1['total_tax'];
            $rlt2['TOTAL AMOUNT'] = $rlt1['bill_amount'];
            //$rlt2['CALCULATED TDS'] = $rlt1['tds'];
            $rlt2['PAYMENT DATE'] = $this->safeDate($rlt1['payment_date']);
            $rlt2['GST Number'] = $rlt1['gst_id'];
            $rlt2['Billing Entity'] = $rlt1['billing_entity'];
            //$rlt2['Is Tax Invoice'] = $rlt1['is_tax_invoice'];
            //$rlt2['Paid By TaxiVaxi'] = 0;
            $rlt2['Comment'] = $rlt1['comment'];

            $paid_by_taxivaxi = 0;
            $only_tax_on_mgmt_fee = 0;

            if (strtotime($rlt1['created_at']) >= strtotime('2017-11-30') && $admin_id == '1')
                $only_tax_on_mgmt_fee = 1;

            $gst_id = $rlt1['entity_gst_id'];

            if (!$gst_id) {
                $gst_id = $rlt1['gst_id'];
            }

            $gst_code = '';

            if ($gst_id)
                $gst_code = substr($gst_id, 0, 2);

            // $rlt2['Nature of Payment'] = $rlt1['payment_mode'];
            // $rlt2['Total Bill Amount'] = round($rlt1['bill_amount'],2);

            $sql = mysqli_query($this->db, $query);

            $basic_value = 0;
            $basic_service_tax = 0;
            $service_tax = 0;
            $service_tax_mgmt_fee = 0;
            $total_tax = 0;
            $sub_total = 0;
            $extras = 0;
            $driver = 0;
            $tax = 0;
            $tds = 0;
            $gst = 0;
            $sub_total = 0;
            $taxivaxi_charge = 0;
            $nights = 0;
            $pg_charge = 0;

            $booking_ref_nos = '';

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    // $rlt2['Comment'] = $rlt['booking_comment'];
                    $date1 = strtotime('2016-06-01 00:00:00');
                    $date2 = strtotime($rlt['created']);

                    $booking_ref_nos .= $rlt['booking_id'] . ", ";

                    $is_kkc_applicable = 0;

                    if ($date2 > $date1)
                        $is_kkc_applicable = 1;

                    if ($rlt1['bill_type'] == '0' || $rlt1['bill_type'] == '3' || $rlt1['bill_type'] == '4' || $rlt1['bill_type'] == '5' || $rlt1['bill_type'] == '6') {
                        $taxivaxi_charge += $rlt['taxivaxi_charge'];

                        if ($rlt1['bill_type'] == '3' || $rlt1['bill_type'] == '5' || $rlt1['bill_type'] == '6')
                            $paid_by_taxivaxi += $rlt['paid_by_taxivaxi'];

                        if ($rlt1['bill_type'] == '4')
                            $paid_by_taxivaxi += $rlt['total'];

                        $taxable_amount = $rlt['total'];
                        if ($rlt1['bill_type'] == '5') {
                            if ($only_tax_on_mgmt_fee)
                                $taxable_amount = $rlt['total_ex_tax'] + $rlt['tax_on_room'];
                            else
                                $taxable_amount = $rlt['total_ex_tax'];
                        } elseif ($rlt1['bill_type'] == '4')
                            $taxable_amount = $rlt['total_ex_surcharge'];
                        if ($rlt['is_cancelled'] == '1')
                            $taxable_amount = $rlt['cancellation_charge'];

                        $basic_price = $taxable_amount;

                        $basic_value += $basic_price;
                        if ($rlt1['bill_type'] == '5') {
                            $nights += $rlt['days'];
                            if ($only_tax_on_mgmt_fee)
                                $gst += $rlt['taxivaxi_tax_charge'];
                            else
                                $gst += $rlt['tax_on_room'] + $rlt['taxivaxi_tax_charge'];
                        } else
                            $gst += $rlt['tax'] + $rlt['taxivaxi_tax_charge'];

                        if ($rlt1['bill_type'] == '4')
                            $pg_charge += $rlt['surcharge'];
                    } else {
                        $taxivaxi_charge += $rlt['taxivaxi_charge'];
                        $driver += $rlt['driver'];
                        $extras += $rlt['extras'];

                        if ($only_tax_on_mgmt_fee)
                            $taxable_amount = $rlt['total_ex_tax'] + $rlt['tax'] - $rlt['driver'];
                        else
                            $taxable_amount = $rlt['total_ex_tax'] - $rlt['driver'];
                        /*
                         * if($is_kkc_applicable)
                         * $taxable_amount += (0.005 * $rlt['taxivaxi_charge']);
                         */

                        $basic_price = $taxable_amount; // + $rlt['extras'];

                        $basic_value += $basic_price;

                        if ($only_tax_on_mgmt_fee)
                            $gst += $rlt['taxivaxi_tax_charge'];
                        else
                            $gst += $rlt['tax'] + $rlt['taxivaxi_tax_charge'];
                    }
                }

                $tds += 0.02 * ($basic_value + $taxivaxi_charge + $extras);
                $total_tax = $gst;
                $cgst = 0;
                $sgst = 0;
                $igst = 0;

                if ($gst_code == '07') {
                    $cgst = $gst / 2;
                    $sgst = $gst / 2;
                } else {
                    $igst = $gst;
                }
                $sub_total = $rlt1['bill_amount'];

                //$rlt2['Booking IDs'] = rtrim($booking_ref_nos, ', ');
                $rlt2['BASIC VALUE'] = round($basic_value, 2);
                $rlt2['EXTRAS'] = $extras;
                $rlt2['DRIVER CHARGE'] = $driver;
                $rlt2['MANAGEMENT FEE'] = $taxivaxi_charge;
                //$rlt2['NIGHTS'] = $nights;
                $rlt2['PG Charges'] = $pg_charge;
                $rlt2['CGST'] = round($cgst, 2);
                $rlt2['SGST'] = round($sgst, 2);
                $rlt2['IGST'] = round($igst, 2);
                $rlt2['TOTAL TAX'] = round($total_tax, 2);
                $rlt2['TOTAL AMOUNT'] = round($sub_total, 2);
                //$rlt2['CALCULATED TDS'] = round($tds, 2);

                $outstanding_amount = $sub_total - $tds;
                $payable_amount = $outstanding_amount;

                $rlt2['PAYMENT DATE'] = $this->safeDate($rlt1['payment_date']);
                $rlt2['GST Number'] = $gst_id;
                $rlt2['Billing Entity'] = $rlt1['billing_entity'];
                $rlt2['Tax Invoice ID'] = $rlt1['tax_invoice_id'];
                //$rlt2['Paid By TaxiVaxi'] = round($paid_by_taxivaxi, 2);
                // $rlt2['Nature of Payment'] = $rlt1['payment_mode'];
                array_push($result, $rlt2);
                
            } else {
                $total_tax = $rlt2['TOTAL TAX'];
                $gst = $total_tax;
                $cgst = 0;
                $sgst = 0;
                $igst = 0;

                if ($gst_code == '07') {
                    $cgst = $gst / 2;
                    $sgst = $gst / 2;
                } else {
                    $igst = $gst;
                }

                $tds += 0.02 * ($rlt2['TOTAL AMOUNT'] - $rlt2['TOTAL TAX']);

                $rlt2['CGST'] = round($cgst, 2);
                $rlt2['SGST'] = round($sgst, 2);
                $rlt2['IGST'] = round($igst, 2);
                $rlt2['CALCULATED TDS'] = round($tds, 2);

                array_push($result, $rlt2);
                continue;
            }
        }

        try {
            if (count($result) > 0) {
                $res = generateCSVResponse($taxivaxi_admin_id,$result,$from_date,$todate,'custom_bill');

                $sql2 = mysqli_query($this->db, "update reports set generate_csv = '$res' where id = '$inserted_id'");

                $response = array(
                    'success' => "1",
                    'message' => "Report Generated Successfully"
                );
                $this->response($this->json($response), 200);
                
            } else {
                $sql2 = mysqli_query($this->db, "update reports set generate_csv = 'No Result Found' where id = '$inserted_id'");
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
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

    private function getOperatorInvoiceReport()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        $report = $this->_request['report'];

		$date_type = $this->_request['date_type'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $operator_id = $this->_request['operator_id'];
        $company_id = $this->_request['company_id'];


        $todate = $this->_request['to_date'];
        $subject = "operator_invoice_report_from_{$from_date}_to_{$todate}";
        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date) 
		VALUES ('$taxivaxi_admin_id','$subject','$from_date','$todate')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }
        
        $query = "SELECT b.approved_date,b.assign_date,b.id, b.reference_no, b.booking_date, b.pickup_location, b.drop_location,b.booking_email,b.cancelled_email, b.is_invoice,i.is_billed,
            b.admin_id,b.operator_id,b.city_id,b.taxi_type_id,b.operator_rate_id,b.is_extra_driver_charge_applied,b.extra_driver_allowance,
            b.driver_name, b.driver_contact, b.ass_code, i.id `invoice_id`, i.pickup_date, i.pickup_time, i.drop_date,b.status_auth_taxivaxi,b.status_user, b.status_employee,b.status_auth1,b.status_auth2,
            i.drop_time, i.start_km, i.end_km, i.extras, i.total_ex_tax `client_total_ex_tax`, i.total `reimbursement_amount`, 
            tt.name `taxi_type`, tm.name `taxi_model_name`, b.taxi_reg_no, os.id `operator_self_invoice_id`, os.package_name, 
            os.recorded_base_package, os.recorded_extra_kms_charge, os.recorded_extra_hours_charge, 
            os.recorded_driver_allowance, os.recorded_fuel_charge, os.bill_amount, 
            os.system_operator_amount, os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 
            b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, os.basic_service_tax, os.kkc, os.sbc, 
            os.tds, os.operator_bill_date, o.gst_id, i.created, a.corporate_name, b.tour_type, 
            c.name `city_name`, b.billing_entity, or.base_rate,or.hour_rate,or.km_rate,or.fuel_rate,or.night_rate,or.driver_day_rate,or.kms `operator_rate_kms`,or.hours `operator_rate_hours`,o.night_start_time,o.night_end_time,tbills.bill_reference_no `tentative_bill_id`,
            oi.id `operator_invoice_id`,oi.rate_id `operator_invoice_rate_id`,oi.base_rate `operator_invoice_base_rate`,oi.extra_kms_charge `operator_invoice_extra_kms_charge`,oi.extra_hours_charge `operator_invoice_extra_hours_charge`,oi.driver `operator_invoice_driver`,oi.fuel_allowance `operator_invoice_fuel_allowance`,oi.total_ex_tax `operator_invoice_total_ex_tax`,oi.extras `operator_invoice_extras`,
            oir.id `operator_invoice_rate_present`,oir.base_rate `operator_invoice_rate_base_rate`,oir.km_rate `operator_invoice_rate_km_rate`,oir.hour_rate `operator_invoice_rate_hour_rate`,oir.fuel_rate `operator_invoice_rate_fuel_rate`,oir.night_rate `operator_invoice_rate_night_rate`,
            ai.id `approve_operator_invoice_id`,ai.base_rate `approve_base_rate`,ai.extra_hour_charge,ai.extra_kms_charge,ai.driver `approve_driver`,ai.tax `approve_tax`,ai.advance_payment `approve_advance_payment`,ai.fuel_charges `approve_fuel_charge`,ai.extras `approve_extras`,ai.adjustment `approve_adjustment`,ai.total_ex_tax `approve_total_ex_tax`,
            tac.username `created_by`,taa.username `assigned_by`,tar.username `rejected_by`,rl.reject_time,b.offline_bill_id,GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
            from bookings `b` 
            inner join admins `a` ON a.id = b.admin_id
            inner join taxi_types `tt` on b.taxi_type_id = tt.id 
            left join cities `c` on c.id = b.city_id
            left join operator_self_invoices `os` on os.booking_id = b.id 
            left join operator_invoices `oi` on oi.booking_id = b.id 
            left join operators `o` on b.operator_id = o.id 
            left join operator_rates `or` on b.operator_rate_id = or.id 
            left join operator_rates `oir` on oi.rate_id = oir.id 
            inner join invoice `i` on b.invoice_id = i.id 
            left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
            left join approve_operator_invoice_details `ai` on b.id = ai.booking_id 
            LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id  
            LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id 
            LEFT JOIN taxi_booking_reject_log `rl` ON b.id=rl.booking_id
            LEFT JOIN taxivaxi_admins `tar` ON rl.taxivaxi_user_id = tar.id 
            LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            where os.operator_bill_date between '$from_date' and '$to_date' and b.is_deleted = 0 ";

		if($date_type == 'booking_date')
			$query .= "b.booking_date between  '$from_date' and '$to_date'";
		if($date_type == 'pickup_date')
			$query .= "b.pickup_datetime between  '$from_date' and '$to_date'";
		if($date_type == 'client_bill_date')
			$query .= "bill.created_at  '$from_date' and '$to_date'";
			
		switch($date_type)
		{
			case 'booking_date':
			{
                            $query = "SELECT b.approved_date,b.id,b.admin_id,b.operator_id,b.city_id,b.taxi_type_id,b.operator_rate_id,b.is_extra_driver_charge_applied,b.extra_driver_allowance, b.assign_date,b.booking_email,b.cancelled_email, b.ass_code, b.taxi_reg_no, tm.name `taxi_model_name`, b.is_invoice,i.is_billed,
                                b.duty_slip, b.reference_no, b.booking_date, b.pickup_location, b.status_auth_taxivaxi,b.status_user, b.status_employee,b.status_auth1,b.status_auth2,
                                b.drop_location, b.driver_name, b.driver_contact, 
                                DATE(b.pickup_datetime) `booking_pickup_date`, 
                                TIME(b.pickup_datetime) `booking_pickup_time`, i.id `invoice_id`, i.pickup_date, i.pickup_time, 
                                i.drop_date, i.drop_time, i.start_km, i.end_km, i.extras, 
                                i.total_ex_tax `client_total_ex_tax`, i.total `reimbursement_amount`, tt.name `taxi_type`, os.id `operator_self_invoice_id`, os.package_name, 
                                os.recorded_base_package, os.recorded_extra_kms_charge, 
                                os.recorded_extra_hours_charge, os.recorded_driver_allowance, 
                                os.recorded_fuel_charge, os.bill_amount, os.system_operator_amount, 
                                os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 
                                b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, 
                                os.basic_service_tax, os.kkc, os.sbc, os.tds, os.operator_bill_date, o.gst_id, 
                                i.created, bills.bill_reference_no, bills.created_at, a.corporate_name, 
                                b.tour_type, c.name `city_name`, b.billing_entity, or.base_rate,or.hour_rate,or.km_rate,or.fuel_rate,or.night_rate,or.driver_day_rate,or.kms `operator_rate_kms`,or.hours `operator_rate_hours`,o.night_start_time,o.night_end_time,tbills.bill_reference_no `tentative_bill_id`,
                                oi.id `operator_invoice_id`,oi.rate_id `operator_invoice_rate_id`,oi.base_rate `operator_invoice_base_rate`,oi.extra_kms_charge `operator_invoice_extra_kms_charge`,oi.extra_hours_charge `operator_invoice_extra_hours_charge`,oi.driver `operator_invoice_driver`,oi.fuel_allowance `operator_invoice_fuel_allowance`,oi.total_ex_tax `operator_invoice_total_ex_tax`,oi.extras `operator_invoice_extras`,
                                oir.id `operator_invoice_rate_present`,oir.base_rate `operator_invoice_rate_base_rate`,oir.km_rate `operator_invoice_rate_km_rate`,oir.hour_rate `operator_invoice_rate_hour_rate`,oir.fuel_rate `operator_invoice_rate_fuel_rate`,oir.night_rate `operator_invoice_rate_night_rate`,
                                ai.id `approve_operator_invoice_id`,ai.base_rate `approve_base_rate`,ai.extra_hour_charge,ai.extra_kms_charge,ai.driver `approve_driver`,ai.tax `approve_tax`,ai.advance_payment `approve_advance_payment`,ai.fuel_charges `approve_fuel_charge`,ai.extras `approve_extras`,ai.adjustment `approve_adjustment`,ai.total_ex_tax `approve_total_ex_tax`,
                                tac.username `created_by`,taa.username `assigned_by`,tar.username `rejected_by`,rl.reject_time,b.offline_bill_id,COALESCE(MAX(CASE WHEN IFNULL(i.tentative_bill_id, 0) > 0 THEN tbills.tax_invoice_id ELSE NULL END), GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ')) AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
				from bookings `b` 
				inner join admins `a` ON a.id = b.admin_id
				inner join taxi_types `tt` on b.taxi_type_id = tt.id 
				left join cities `c` on c.id = b.city_id
				left join taxi_models `tm` on tm.id = b.taxi_model_id 
				left join operator_self_invoices `os` on os.booking_id = b.id 
				left join operator_invoices `oi` on oi.booking_id = b.id 
				left join operators `o` on b.operator_id = o.id 
				left join invoice `i` on b.invoice_id = i.id 
				left join bills on i.bill_id = bills.id 
				left join operator_rates `or` on b.operator_rate_id = or.id 
				left join operator_rates `oir` on oi.rate_id = oir.id 
				left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
				left join approve_operator_invoice_details `ai` on b.id = ai.booking_id 
				LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id  
                LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id 
                LEFT JOIN taxi_booking_reject_log `rl` ON b.id=rl.booking_id
                LEFT JOIN taxivaxi_admins `tar` ON rl.taxivaxi_user_id = tar.id 
                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
				where b.status_user !=2 and b.status_auth1 != 2 and b.status_auth2 !=2 and b.status_auth_taxivaxi != 2 and b.booking_date between '$from_date' and '$to_date' and b.is_deleted = 0 ";
				break;
			}
			case 'pickup_date':
			{
                            $query = "SELECT b.approved_date,b.id,b.admin_id,b.operator_id,b.city_id,b.taxi_type_id,b.operator_rate_id,b.is_extra_driver_charge_applied,b.extra_driver_allowance, b.assign_date,b.booking_email,b.cancelled_email, b.ass_code, b.taxi_reg_no, tm.name `taxi_model_name`, b.is_invoice,i.is_billed,
                                b.duty_slip, b.reference_no, b.booking_date, b.pickup_location, b.drop_location, b.status_auth_taxivaxi,b.status_user, b.status_employee,b.status_auth1,b.status_auth2,
                                b.driver_name, b.driver_contact, DATE(b.pickup_datetime) `booking_pickup_date`, 
                                TIME(b.pickup_datetime) `booking_pickup_time`, i.id `invoice_id`, i.pickup_date, i.pickup_time, 
                                i.drop_date, i.drop_time, i.start_km, i.end_km, i.extras, 
                                i.total_ex_tax `client_total_ex_tax`, i.total `reimbursement_amount`, tt.name `taxi_type`, os.id `operator_self_invoice_id`, os.package_name, 
                                os.recorded_base_package, os.recorded_extra_kms_charge, 
                                os.recorded_extra_hours_charge, os.recorded_driver_allowance, 
                                os.recorded_fuel_charge, os.bill_amount, os.system_operator_amount, 
                                os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 
                                b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, 
                                os.basic_service_tax, os.kkc, os.sbc, os.tds, os.operator_bill_date, o.gst_id, 
                                i.created, bills.bill_reference_no, bills.created_at, a.corporate_name, 
                                b.tour_type, c.name `city_name`, b.billing_entity, or.base_rate,or.hour_rate,or.km_rate,or.fuel_rate,or.night_rate,or.driver_day_rate,or.kms `operator_rate_kms`,or.hours `operator_rate_hours`,o.night_start_time,o.night_end_time,tbills.bill_reference_no `tentative_bill_id`,
                                oi.id `operator_invoice_id`,oi.rate_id `operator_invoice_rate_id`,oi.base_rate `operator_invoice_base_rate`,oi.extra_kms_charge `operator_invoice_extra_kms_charge`,oi.extra_hours_charge `operator_invoice_extra_hours_charge`,oi.driver `operator_invoice_driver`,oi.fuel_allowance `operator_invoice_fuel_allowance`,oi.total_ex_tax `operator_invoice_total_ex_tax`,oi.extras `operator_invoice_extras`,
                                oir.id `operator_invoice_rate_present`,oir.base_rate `operator_invoice_rate_base_rate`,oir.km_rate `operator_invoice_rate_km_rate`,oir.hour_rate `operator_invoice_rate_hour_rate`,oir.fuel_rate `operator_invoice_rate_fuel_rate`,oir.night_rate `operator_invoice_rate_night_rate`,
                                ai.id `approve_operator_invoice_id`,ai.base_rate `approve_base_rate`,ai.extra_hour_charge,ai.extra_kms_charge,ai.driver `approve_driver`,ai.tax `approve_tax`,ai.advance_payment `approve_advance_payment`,ai.fuel_charges `approve_fuel_charge`,ai.extras `approve_extras`,ai.adjustment `approve_adjustment`,ai.total_ex_tax `approve_total_ex_tax`,
                                 tac.username `created_by`,taa.username `assigned_by`,tar.username `rejected_by`,rl.reject_time,b.offline_bill_id,COALESCE(MAX(CASE WHEN IFNULL(i.tentative_bill_id, 0) > 0 THEN tbills.tax_invoice_id ELSE NULL END), GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ')) AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
				from bookings `b` 
				inner join admins `a` ON a.id = b.admin_id
				inner join taxi_types `tt` on b.taxi_type_id = tt.id 
				left join cities `c` on c.id = b.city_id
				left join taxi_models `tm` on tm.id = b.taxi_model_id 
				left join operator_self_invoices `os` on os.booking_id = b.id 
				left join operator_invoices `oi` on oi.booking_id = b.id 
				left join operators `o` on b.operator_id = o.id 
				left join invoice `i` on b.invoice_id = i.id 
				left join bills on i.bill_id = bills.id 
				left join operator_rates `or` on b.operator_rate_id = or.id 
				left join operator_rates `oir` on oi.rate_id = oir.id 
				left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
				left join approve_operator_invoice_details `ai` on b.id = ai.booking_id 
				LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id  
                LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id 
                LEFT JOIN taxi_booking_reject_log `rl` ON b.id=rl.booking_id
                LEFT JOIN taxivaxi_admins `tar` ON rl.taxivaxi_user_id = tar.id 
                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
				where b.status_user !=2 and b.status_auth1 != 2 and b.status_auth2 !=2 and b.status_auth_taxivaxi != 2 and b.pickup_datetime between '$from_date' and '$to_date' and b.is_deleted = 0 ";
				break;
			}
			case 'client_bill_date':
			{
                            $query = "SELECT b.approved_date,b.id,b.admin_id,b.operator_id,b.city_id,b.taxi_type_id,b.operator_rate_id,b.is_extra_driver_charge_applied,b.extra_driver_allowance, b.assign_date,b.booking_email,b.cancelled_email, b.ass_code, b.taxi_reg_no, tm.name `taxi_model_name`, b.is_invoice,i.is_billed,
                                b.duty_slip, b.reference_no, b.booking_date, b.pickup_location, b.drop_location, b.status_auth_taxivaxi,b.status_user, b.status_employee,b.status_auth1,b.status_auth2,
                                b.driver_name, b.driver_contact, DATE(b.pickup_datetime) `booking_pickup_date`, 
                                TIME(b.pickup_datetime) `booking_pickup_time`, i.id `invoice_id`, i.pickup_date, i.pickup_time, 
                                i.drop_date, i.drop_time, i.start_km, i.end_km, i.extras, 
                                i.total_ex_tax `client_total_ex_tax`, i.total `reimbursement_amount`, tt.name `taxi_type`, os.id `operator_self_invoice_id`, os.package_name, 
                                os.recorded_base_package, os.recorded_extra_kms_charge, 
                                os.recorded_extra_hours_charge, os.recorded_driver_allowance, 
                                os.recorded_fuel_charge, os.bill_amount, os.system_operator_amount, 
                                os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 
                                b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, os.basic_service_tax, 
                                os.kkc, os.sbc, os.tds, os.operator_bill_date, o.gst_id, i.created, 
                                bills.bill_reference_no, bills.created_at, a.corporate_name, b.tour_type, 
                                c.name `city_name`, b.billing_entity, or.base_rate,or.hour_rate,or.km_rate,or.fuel_rate,or.night_rate,or.driver_day_rate,or.kms `operator_rate_kms`,or.hours `operator_rate_hours`,o.night_start_time,o.night_end_time,tbills.bill_reference_no `tentative_bill_id` ,
                                oi.id `operator_invoice_id`,oi.rate_id `operator_invoice_rate_id`,oi.base_rate `operator_invoice_base_rate`,oi.extra_kms_charge `operator_invoice_extra_kms_charge`,oi.extra_hours_charge `operator_invoice_extra_hours_charge`,oi.driver `operator_invoice_driver`,oi.fuel_allowance `operator_invoice_fuel_allowance`,oi.total_ex_tax `operator_invoice_total_ex_tax`,oi.extras `operator_invoice_extras`,
                                oir.id `operator_invoice_rate_present`,oir.base_rate `operator_invoice_rate_base_rate`,oir.km_rate `operator_invoice_rate_km_rate`,oir.hour_rate `operator_invoice_rate_hour_rate`,oir.fuel_rate `operator_invoice_rate_fuel_rate`,oir.night_rate `operator_invoice_rate_night_rate`,
                                ai.id `approve_operator_invoice_id`,ai.base_rate `approve_base_rate`,ai.extra_hour_charge,ai.extra_kms_charge,ai.driver `approve_driver`,ai.tax `approve_tax`,ai.advance_payment `approve_advance_payment`,ai.fuel_charges `approve_fuel_charge`,ai.extras `approve_extras`,ai.adjustment `approve_adjustment`,ai.total_ex_tax `approve_total_ex_tax`,
                                 tac.username `created_by`,taa.username `assigned_by`,tar.username `rejected_by`,rl.reject_time,b.offline_bill_id,COALESCE(MAX(CASE WHEN IFNULL(i.tentative_bill_id, 0) > 0 THEN tbills.tax_invoice_id ELSE NULL END), GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ')) AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
				from bookings `b` 
				inner join admins `a` ON a.id = b.admin_id
				inner join taxi_types `tt` on b.taxi_type_id = tt.id 
				left join cities `c` on c.id = b.city_id
				left join taxi_models `tm` on tm.id = b.taxi_model_id 
				left join operator_self_invoices `os` on os.booking_id = b.id 
				left join operator_invoices `oi` on oi.booking_id = b.id 
				left join operators `o` on b.operator_id = o.id 
				inner join invoice `i` on b.invoice_id = i.id 
				inner join bills on i.bill_id = bills.id 
				left join operator_rates `or` on b.operator_rate_id = or.id 
				left join operator_rates `oir` on oi.rate_id = oir.id 
				left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
				left join approve_operator_invoice_details `ai` on b.id = ai.booking_id 
				LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id  
                LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id 
                LEFT JOIN taxi_booking_reject_log `rl` ON b.id=rl.booking_id
                LEFT JOIN taxivaxi_admins `tar` ON rl.taxivaxi_user_id = tar.id 
                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
				where  b.status_user !=2 and b.status_auth1 != 2 and b.status_auth2 !=2 and b.status_auth_taxivaxi != 2 and bills.created_at between '$from_date' and '$to_date' and b.is_deleted = 0 ";
				break;
			}
			case 'operator_bill_date':
			{
                            $query = "SELECT b.approved_date,b.id,b.admin_id,b.operator_id,b.city_id,b.taxi_type_id,b.operator_rate_id,b.is_extra_driver_charge_applied,b.extra_driver_allowance, b.assign_date,b.booking_email,b.cancelled_email, b.ass_code, b.taxi_reg_no, tm.name `taxi_model_name`, b.is_invoice,i.is_billed,
                                b.duty_slip, b.reference_no, b.booking_date, b.pickup_location, b.drop_location, b.status_auth_taxivaxi,b.status_user, b.status_employee,b.status_auth1,b.status_auth2,
                                b.driver_name, b.driver_contact, DATE(b.pickup_datetime) `booking_pickup_date`, 
                                TIME(b.pickup_datetime) `booking_pickup_time`, i.id `invoice_id`, i.pickup_date, i.pickup_time, 
                                i.drop_date, i.drop_time, i.start_km, i.end_km, i.extras, 
                                i.total_ex_tax `client_total_ex_tax`, i.total `reimbursement_amount`, tt.name `taxi_type`, os.id `operator_self_invoice_id`, os.package_name, 
                                os.recorded_base_package, os.recorded_extra_kms_charge, 
                                os.recorded_extra_hours_charge, os.recorded_driver_allowance, 
                                os.recorded_fuel_charge, os.bill_amount, os.system_operator_amount, 
                                os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 
                                b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, os.basic_service_tax, 
                                os.kkc, os.sbc, os.tds, os.operator_bill_date, o.gst_id, i.created, 
                                bills.bill_reference_no, bills.created_at, a.corporate_name, b.tour_type, 
                                c.name `city_name`, b.billing_entity, or.base_rate,or.hour_rate,or.km_rate,or.fuel_rate,or.night_rate,or.driver_day_rate,or.kms `operator_rate_kms`,or.hours `operator_rate_hours`,o.night_start_time,o.night_end_time,tbills.bill_reference_no `tentative_bill_id` ,
                                oi.id `operator_invoice_id`,oi.rate_id `operator_invoice_rate_id`,oi.base_rate `operator_invoice_base_rate`,oi.extra_kms_charge `operator_invoice_extra_kms_charge`,oi.extra_hours_charge `operator_invoice_extra_hours_charge`,oi.driver `operator_invoice_driver`,oi.fuel_allowance `operator_invoice_fuel_allowance`,oi.total_ex_tax `operator_invoice_total_ex_tax`,oi.extras `operator_invoice_extras`,
                                oir.id `operator_invoice_rate_present`,oir.base_rate `operator_invoice_rate_base_rate`,oir.km_rate `operator_invoice_rate_km_rate`,oir.hour_rate `operator_invoice_rate_hour_rate`,oir.fuel_rate `operator_invoice_rate_fuel_rate`,oir.night_rate `operator_invoice_rate_night_rate`,
                                ai.id `approve_operator_invoice_id`,ai.base_rate `approve_base_rate`,ai.extra_hour_charge,ai.extra_kms_charge,ai.driver `approve_driver`,ai.tax `approve_tax`,ai.advance_payment `approve_advance_payment`,ai.fuel_charges `approve_fuel_charge`,ai.extras `approve_extras`,ai.adjustment `approve_adjustment`,ai.total_ex_tax `approve_total_ex_tax`,
                                 tac.username `created_by`,taa.username `assigned_by`,tar.username `rejected_by`,rl.reject_time,b.offline_bill_id,COALESCE(MAX(CASE WHEN IFNULL(i.tentative_bill_id, 0) > 0 THEN tbills.tax_invoice_id ELSE NULL END), GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ')) AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
				from bookings `b` 
				inner join admins `a` ON a.id = b.admin_id
				inner join taxi_types `tt` on b.taxi_type_id = tt.id 
				left join cities `c` on c.id = b.city_id
				left join taxi_models `tm` on tm.id = b.taxi_model_id 
				left join operator_self_invoices `os` on os.booking_id = b.id 
				left join operator_invoices `oi` on oi.booking_id = b.id 
				left join operators `o` on b.operator_id = o.id 
				inner join invoice `i` on b.invoice_id = i.id 
				left join operator_rates `or` on b.operator_rate_id = or.id 
				left join operator_rates `oir` on oi.rate_id = oir.id 
				left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
				left join approve_operator_invoice_details `ai` on b.id = ai.booking_id 
				LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id  
                LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id 
                LEFT JOIN taxi_booking_reject_log `rl` ON b.id=rl.booking_id
                LEFT JOIN taxivaxi_admins `tar` ON rl.taxivaxi_user_id = tar.id  
                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
				left join bills on i.bill_id = bills.id where b.status_user !=2 and b.status_auth1 != 2 and b.status_auth2 !=2 and b.status_auth_taxivaxi != 2 and os.operator_bill_date between '$from_date' and '$to_date' and b.is_deleted = 0 ";
				break;
			}
		}
		
        if ($operator_id != 'all')
            $query .= " AND b.operator_id = '$operator_id'";
        if ($company_id != 'all')
            $query .= " AND b.admin_id = '$company_id'";
        $query .= " GROUP BY b.id ORDER BY b.id";

        /*
         * $response = array('success' => "0", 'error' => $query);
         * $this->response($this->json($response),200);
         */

        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $rlt2['Client Name'] = $rlt['corporate_name'];
            $rlt2['Billing Entity'] = $rlt['billing_entity'];
            $rlt2['Assessment Code'] = $rlt['ass_code'];
            if($rlt['created_by'])
                $rlt2['Created By'] = $rlt['created_by'];
            else
                $rlt2['Created By'] = '';
                
             if($rlt['assigned_by'])
                $rlt2['Assigned By'] = $rlt['assigned_by'];
            else
                $rlt2['Assigned By'] = '';
            
            $rlt2['Assign Date'] = "";
            $rlt2['Assign Time'] = "";

            if ($rlt['assign_date']) {
                $rlt2['Assign Date'] = $this->safeDate(explode(' ', $rlt['assign_date'])[0]);
                $rlt2['Assign Time'] = explode(' ', $rlt['assign_date'])[1];
            }
            
            $rlt2['Approved Date'] = "";
            $rlt2['Approved Time'] = "";
            
            if ($rlt['approved_date']) {
                $rlt2['Approved Date'] = $this->safeDate(explode(' ', $rlt['approved_date'])[0]);
                $rlt2['Approved Time'] = explode(' ', $rlt['approved_date'])[1];
            }


            if($rlt['rejected_by'])
                $rlt2['Cancelled By'] = $rlt['rejected_by'];
            else
                $rlt2['Cancelled By'] = '';
             
            $rlt2['Cancelled Date'] = "";
            $rlt2['Cancelled Time'] = "";
            
            if ($rlt['reject_time']) {
                $rlt2['Cancelled Date'] = $this->safeDate(explode(' ', $rlt['reject_time'])[0]);
                $rlt2['Cancelled Time'] = explode(' ', $rlt['reject_time'])[1];
            }
            
                
            if(empty($rlt['assessment_center_code']))
                $rlt2['Assessment Center Code'] = 'NA';
            else
                $rlt2['Assessment Center Code'] = $rlt['assessment_center_code'];
                    
            if(empty($rlt['assessment_center_name']))
                $rlt2['Assessment Center Name'] = 'NA';
            else
                $rlt2['Assessment Center Name'] = $rlt['assessment_center_name'];
                    
            if($rlt['city_name'])
            	$rlt2['City'] = $rlt['city_name'];
            else
            	$rlt2['City'] = 'NA';
            
            $rlt2['Tour Type'] = 'NA';
        	switch($rlt['tour_type'])
        	{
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
                    elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
                        $rlt2['Booking Status'] = 'Cancelled';
                    elseif ($rlt['status_auth_taxivaxi'] == '1')
                        $rlt2['Booking Status'] = 'Accepted By TaxiVaxi';
                    elseif ($rlt['status_auth_taxivaxi'] == '3')
                        $rlt2['Booking Status'] = 'Assigned';
                    elseif ($rlt['status_auth_taxivaxi'] == '0') {
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                            $rlt2['Booking Status'] = 'Pending | Approver';
                        else
                            $rlt2['Booking Status'] = 'Pending | TaxiVaxi';
                    }
                    
                     if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                            $rlt2['Booking Status'] = 'Billing Data sent for Verification';
                    if($rlt['bill_status']==1)
                            $rlt2['Booking Status'] = 'Billing Data Verified';
                    if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                            $rlt2['Booking Status'] = 'Billed';
                    

            $rlt2['Pickup Location'] = $rlt['pickup_location'];
            $rlt2['Drop Location'] = $rlt['drop_location'];
            $rlt2['Booking Email'] = $rlt['booking_email'];
            $rlt2['Cancelled Email'] = $rlt['cancelled_email'];
            $rlt2['Booking Date'] = $this->safeDate($rlt['booking_date']);
            $rlt2['Booking Time'] = date('H:i', strtotime($rlt['booking_date']));
            
            if($rlt['invoice_id'])
            {
				$rlt2['Pickup Date'] = $this->safeDate($rlt['pickup_date']);
           		$rlt2['Pickup Time'] = $rlt['pickup_time'];
            	$rlt2['Drop Date'] = $this->safeDate($rlt['drop_date']);
            	$rlt2['Drop Time'] = $rlt['drop_time'];
			}
           	else
           	{
				$rlt2['Pickup Date'] = $this->safeDate($rlt['booking_pickup_date']);
           		$rlt2['Pickup Time'] = $rlt['booking_pickup_time'];
            	$rlt2['Drop Date'] = 'NA';
            	$rlt2['Drop Time'] = 'NA';
			}
            
            $rlt2['Duty Slip'] = $rlt['duty_slip'];
            $rlt2['Start Km'] = $rlt['start_km'];
            $rlt2['End Km'] = $rlt['end_km'];
            $rlt2['Others'] = $rlt['extras'];
            $rlt2['Taxi Type'] = $rlt['taxi_type'];
            $rlt2['Package Name'] = $rlt['package_name'];
            $rlt2['Reimbursement Amount'] = $rlt['reimbursement_amount'];
            $rlt2['Recorded Base Package'] = $rlt['recorded_base_package'];
            $rlt2['Recorded Extra Km Charge'] = $rlt['recorded_extra_kms_charge'];
            $rlt2['Recorded Extra Hour Charge'] = $rlt['recorded_extra_hours_charge'];
            $rlt2['Recorded Driver Allowance'] = $rlt['recorded_driver_allowance'];
            $rlt2['Recorded Fuel Charge'] = $rlt['recorded_fuel_charge'];
            $rlt2['Recorded Bill Amount'] = $rlt['bill_amount'];
            $rlt2['System Bill Amount'] = $rlt['system_operator_amount'];
            $rlt2['Comment'] = $rlt['comment_level_2'];
            $rlt2['Adjustment Amount'] = $rlt['adjustment_level_2'];
            $rlt2['Amount Payable'] = $rlt['amount_payable_level_2'];
            $rlt2['Operator Name'] = $rlt['operator_name'];
            $rlt2['Driver Name'] = $rlt['driver_name'];
            $rlt2['Drive Contact'] = $rlt['driver_contact'];
            $rlt2['Taxi Model'] = $rlt['taxi_model_name'];
            $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];
            $rlt2['Operator Bill Number'] = $rlt['bill_number'];
            $rlt2['IGST'] = $rlt['igst'];
            $rlt2['CGST'] = $rlt['cgst'];
            $rlt2['SGST'] = $rlt['sgst'];
            /*$rlt2['Basic Service Tax'] = $rlt['basic_service_tax'];
            $rlt2['KKC'] = $rlt['kkc'];
            $rlt2['SBC'] = $rlt['sbc'];*/
            $rlt2['TDS'] = $rlt['tds'];
            if($rlt['invoice_id'])
            {
				$rlt2['Operator Bill Date'] = $this->safeDate($rlt['operator_bill_date']);
            	$rlt2['GST ID'] = $rlt['gst_id'];
            	$rlt2['Company Invoice Created'] = $rlt['created'];
            	$rlt2['Client Bill ID'] = $rlt['bill_reference_no'];
				$rlt2['Client Bill Date'] = $this->safeDate($rlt['created_at']);
			}
            else
            {
				$rlt2['Operator Bill Date'] = 'NA';
            	$rlt2['GST ID'] = $rlt['gst_id'];
            	$rlt2['Company Invoice Created'] = 'NA';
            	$rlt2['Client Bill ID'] = 'NA';
				$rlt2['Client Bill Date'] = 'NA';
			}	
			
			$rlt2['Operator Base Rate'] = empty($rlt['base_rate']) ? 'NA' :$rlt['base_rate'];
            $rlt2['Operator Per Km Rate'] = empty($rlt['km_rate']) ? 'NA' :$rlt['km_rate'];
            $rlt2['Operator Per Hour Rate'] = empty($rlt['hour_rate']) ? 'NA' :$rlt['hour_rate'];
            $rlt2['Operator Fuel Rate'] = empty($rlt['fuel_rate']) ? 'NA' :$rlt['fuel_rate'];
            $rlt2['Operator Driver Night Allowance'] = empty($rlt['night_rate']) ? 'NA' :$rlt['night_rate'];
            $rlt2['Operator Driver Day Allowance'] = empty($rlt['driver_day_rate']) ? 'NA' :$rlt['driver_day_rate'];
            
            $rlt2['Approve Base Package'] = $rlt['approve_base_rate'];
            $rlt2['Approve Extra Km Charge'] = $rlt['extra_kms_charge'];
            $rlt2['Approve Extra Hour Charge'] = $rlt['extra_hour_charge'];
            $rlt2['Approve Driver Allowance'] = $rlt['approve_driver'];
            $rlt2['Approve Fuel Charge'] = $rlt['approve_fuel_charge'];
            $rlt2['Approve Extras'] = $rlt['approve_extras'];
            $rlt2['Approve Total Ex Tax'] = $rlt['approve_total_ex_tax'];
            $rlt2['Approve Tax'] = $rlt['approve_tax'];
            $rlt2['Approve Adjustment'] = $rlt['approve_adjustment'];
            $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_ids'];
            $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_ids'];
            $profitability = '';
            $profitability_basis = '';
            $client_extras = floatval($rlt['extras']);
            $client_amount = floatval($rlt['client_total_ex_tax']) + $client_extras;

            if (empty($rlt['invoice_id'])) {
                $profitability = 'NA';
                $profitability_basis = 'NA';
            } elseif (!empty($rlt['approve_operator_invoice_id'])) {
                $operator_cost = floatval($rlt['approve_total_ex_tax']) - floatval($rlt['approve_adjustment']);
                $profitability = $client_amount - $operator_cost;
                $profitability_basis = 'Calculated on basis of approved operator usage';
            } elseif (!empty($rlt['operator_self_invoice_id'])) {
                $operator_self_recorded_cost = floatval($rlt['recorded_base_package'])
                    + floatval($rlt['recorded_extra_kms_charge'])
                    + floatval($rlt['recorded_extra_hours_charge'])
                    + floatval($rlt['recorded_driver_allowance'])
                    + floatval($rlt['recorded_fuel_charge']);
                $operator_invoice_total_ex_tax = floatval($rlt['operator_invoice_total_ex_tax']);

                if (abs($operator_self_recorded_cost) < 0.005) {
                    if (!empty($rlt['operator_invoice_id']) && abs($operator_invoice_total_ex_tax) >= 0.005) {
                        $operator_cost = $operator_invoice_total_ex_tax + $client_extras;
                        $profitability = $client_amount - $operator_cost;
                        $profitability_basis = 'Calculated on basis of operator usage as per package';
                    } elseif (!empty($rlt['operator_invoice_id'])) {
                        $profitability = 'NA';
                        $profitability_basis = 'Unable to calculate profitability because ' . $this->getZeroOperatorInvoiceReasonForReport($rlt);
                    } else {
                        $profitability = 'NA';
                        $profitability_basis = 'Operator invoice not found for calculation';
                    }
                } else {
                    $operator_cost = $operator_self_recorded_cost + floatval($rlt['operator_invoice_extras']);
                    $profitability = $client_amount - $operator_cost;
                    $profitability_basis = 'Calculated on basis of operator usage';
                }
            } elseif (!empty($rlt['operator_invoice_id'])) {
                $operator_cost = floatval($rlt['operator_invoice_total_ex_tax']) + $client_extras;
                $profitability = $client_amount - $operator_cost;
                $profitability_basis = 'Calculated on basis of operator usage as per package';
            } else {
                $minimum_usage = $this->calculateMinimumOperatorUsageForReport($rlt);
                if ($minimum_usage['success']) {
                    $operator_cost = $minimum_usage['operator_cost'] + $client_extras;
                    $profitability = $client_amount - $operator_cost;
                    $profitability_basis = 'Calculated expected profit on basis of minimum usage as per package';
                } else {
                    $profitability = 'NA';
                    $profitability_basis = 'NA';
                }
            }
            $rlt2['Profitability'] = ($profitability === '' || $profitability === 'NA') ? $profitability : number_format($profitability, 2, '.', '');
            $rlt2['Profitability Basis'] = $profitability_basis;
	
            array_push($result, $rlt2);
        }

        try {
            if (count($result) > 0) {

                $res = generateCSVResponse($taxivaxi_admin_id,$result,$from_date,$todate,'operator_invoice');

                $sql2 = mysqli_query($this->db, "update reports set generate_csv = '$res' where id = '$inserted_id'");

                $response = array(
                    'success' => "1",
                    'message' => "Report Generated Successfully"
                );
                $this->response($this->json($response), 200);

                
            } else {
                $sql2 = mysqli_query($this->db, "update reports set generate_csv = 'No Result Found' where id = '$inserted_id'");
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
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

    private function getHotelVendorInvoiceReport()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        $report = $this->_request['report'];

        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $hotel_id = $this->_request['hotel_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $admin_id = $this->_request['company_id'];
        $date_type = $this->_request['date_type'];

        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }

        $todate = $this->_request['to_date'];
        

        $subject = "Hotel Invoice Report from {$from_date} to {$to_date}";
        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
        VALUES ('$taxivaxi_admin_id','$subject','$from_date','$to_date', 'Report is Being Downloaded')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }


        /* if(strtotime($from_date) < strtotime('2017-10-01'))
        {
        $response = array('success' => "0", 'error' => 'Report Available Only After 1st Oct 2017. Please contact Admin for previous dates report.');
        $this->response($this->json($response),200);
        } */

        $query = "SELECT b.admin_id,b.auth_accept_time,b.hotel_id,b.id,i.vendor_gst_bill_voucher,taa.username `assigned_by`,tar.username `rejected_by`,b.hotel_type, b.booking_email,b.cancelled_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.city, b.tba_update_date, b.taxivaxi_assign_time, "
            . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type, "
            . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "
            . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "
            . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "
            . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, DATE(i.created) `invoice_created`, i.seller_voucher, i.hotel_voucher, i.commission_earned, i.sub_total, "
            . "bills.bill_reference_no, DATE(bills.created_at) `bill_date`, b.billing_entity, a.corporate_name, "
            . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, i.status `invoice_status`, "
            . "b.status `booking_status`, tac.username `created_by`, b.is_prepaid_booking, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,SUM(hpr.amount_paid) `amount_paid`,hpr.accepted_by,hpr.accepted_date,tahpr.username as accepted_name,GROUP_CONCAT(DISTINCT DATE(al.action_date) ORDER BY al.action_date DESC SEPARATOR ', ') AS approved_action_date,GROUP_CONCAT(DISTINCT al.username ORDER BY al.action_date DESC SEPARATOR ', ') AS approved_action_by,s.name `state` , GROUP_CONCAT(DISTINCT 
                    CONCAT(
                        p.people_name, 
                        IF(d.name IS NOT NULL, CONCAT(' (', d.name, ')'), '')
                    ) 
                    ORDER BY p.people_name SEPARATOR ', '
                ) AS passenger_names,i.voucher,
                
                GROUP_CONCAT(DISTINCT p.people_cid ORDER BY p.people_name SEPARATOR ', ') AS passenger_ids,
                
                GROUP_CONCAT(DISTINCT p.people_contact ORDER BY p.people_name SEPARATOR ', ') AS passenger_contacts,
                
                GROUP_CONCAT(DISTINCT p.people_email ORDER BY p.people_name SEPARATOR ', ') AS passenger_emails,
                
                GROUP_CONCAT(DISTINCT IFNULL(d.name, 'NA') ORDER BY p.people_name SEPARATOR ', ') AS designations,
                
                MAX(p.department) AS department,COALESCE(MAX(CASE WHEN IFNULL(i.tentative_bill_id, 0) > 0 THEN tbills.tax_invoice_id ELSE NULL END), GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ')) AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,i.client_extras,i.extras,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `RM_details`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status "
            . "FROM hotel_bookings `b` "
            . "INNER JOIN admins `a` ON b.admin_id = a.id 
            
                INNER JOIN cities `c` ON b.city_id=c.id 
                INNER JOIN states `s` ON c.state_id=s.id "
            . "LEFT JOIN hotel_invoice `i` on b.id = i.booking_id "
            . "LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id "
            . "LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id "
            . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
            . "LEFT JOIN hotel_payment_requests `hpr` ON hpr.booking_id = b.id "
            . "LEFT JOIN (
                        SELECT hpral.request_id, hpral.action,hpral.action_date, hpral.user_id ,ta.username
                        FROM hotel_payment_request_action_logs hpral
                        left join taxivaxi_admins `ta` on hpral.user_id = ta.id
                        WHERE hpral.action = 'Approved Payment'
                        GROUP BY hpral.request_id
                    ) AS al ON al.request_id = hpr.id "
            . "LEFT JOIN taxivaxi_admins `tahpr` on hpr.accepted_by = tahpr.id "
            . "INNER JOIN users `u` on b.user_id = u.id "
            . "LEFT JOIN bills on bills.id = i.bill_id 
                LEFT JOIN tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                LEFT JOIN proforma_invoices `pi` ON pi.id = i.pi_id "
                . "LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id  "
                . "LEFT JOIN people AS p ON pb.people_id = p.id  "
                . "LEFT JOIN designations d ON p.designation = d.id  "
                ."LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0"
            . " LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 WHERE 1  and b.is_deleted = 0 ";
        
        if ($date_type == 'booking_date') {
            $query .= " AND b.booking_date between '$from_date' and '$to_date'";
        } elseif ($date_type == 'checkin_date') {
            $query .= " AND b.arrival_datetime between '$from_date' and '$to_date'";
        } else {
            $query .= " AND b.dep_datetime between '$from_date' and '$to_date'";
        }

        if ($hotel_id != 'all') {
            $query .= " AND b.hotel_id = '$hotel_id'";
        }

        if ($admin_id != 'all') {
            $query .= " AND b.admin_id = '$admin_id'";
        }
        
        $query .= "  group BY b.id ORDER BY b.id";
        
        // $response = array('success' => "0", 'error' => $query);
        // $this->response($this->json($response), 200);

        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
        {

            $booking_id = $rlt['id'];
            $invoice_status = $rlt['invoice_status'];
            if($invoice_status == '8')
                continue;
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $rlt2['Client Name'] = $rlt['corporate_name'];
            $rlt2['Billing Entity'] = $rlt['billing_entity'];
            $rlt2['Booking Status'] = $rlt['booking_status'];
            
            //  $rlt2['Hotel Voucher'] = $rlt['voucher'];
            if($rlt['is_cancelled'] == '1')
                $rlt2['Booking Status'] = 'Invoice Cancelled';
            $rlt2['Bill Status']='';
            if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                $rlt2['Bill Status'] = 'Billing Data sent for Verification';
            if($rlt['bill_status']==1)
                $rlt2['Bill Status'] = 'Billing Data Verified';
            if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                $rlt2['Bill Status'] = 'Billed';
                            
            if($rlt['created_by'])
                $rlt2['Created By'] = $rlt['created_by'];
            else
                $rlt2['Created By'] = 'SPOC';

            if($rlt['assigned_by'])
                $rlt2['Assigned By'] = $rlt['assigned_by'];
            else
                $rlt2['Assigned By'] = '';

            if($rlt['rejected_by'])
                $rlt2['Cancelled By'] = $rlt['rejected_by'];
            else
                $rlt2['Cancelled By'] = '';
            //$rlt2['TaxiVaxi SPOC'] = $rlt['assigned_by'];
            $rlt2['Booking Date'] = $this->safeDate(explode(' ', $rlt['auth_accept_time'])[0]);
            $rlt2['Booking Time'] = explode(' ', $rlt['auth_accept_time'])[1];
            $rlt2['TBA Update Date'] = $this->safeDate(explode(' ', $rlt['tba_update_date'])[0]);
            $rlt2['TBA Update  Time'] = explode(' ', $rlt['tba_update_date'])[1];
            $rlt2['Assign Date'] = $this->safeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
            $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
            $rlt2['Project Code'] = $rlt['ass_code'];
            $rlt2['BTA Code'] = $rlt['tr_no'];
            $rlt2['Booking Email'] = $rlt['booking_email'];
            $rlt2['Cancelled Email'] = $rlt['cancelled_email'];
            $rlt2['Checkout Acknowledge Email'] = $rlt['checkout_acknowledge_mail'];
            $rlt2['City'] = $rlt['city'];
            $rlt2['State'] = $rlt['state'];
            $rlt2['SPOC Name'] = $rlt['user_name'];
            $rlt2['Passenger IDs'] = '';
            $rlt2['Passenger Names'] = '';
            $rlt2['Passenger Designations'] = '';
            $rlt2['Passenger Emails'] = '';
            $rlt2['Passenger Contacts'] = '';
            
            $rlt2['Hotel Id'] = $rlt['hotel_id'];
            $rlt2['Hotel Name'] = $rlt['assigned_hotel'];
            $rlt2['Hotel Contact'] = " ".$rlt['hotel_contact'];
            $rlt2['Hotel Address'] = $rlt['assigned_hotel_address'];
            $rlt2['Hotel Type'] = $rlt['hotel_type'];
            $rlt2['Room Type'] = $rlt['assigned_room_type'];
            $rlt2['Room Occupancy'] = $rlt['room_occupancy'];
            $rlt2['Daily Breakfast'] = $rlt['daily_breakfast'];
            $rlt2['Is AC Room'] = 'No';
            if ($rlt['is_ac_room'] == '1') {
                $rlt2['Is AC Room'] = 'Yes';
            }
            
            $rlt2['Approved Date'] = $this->safeDate(explode(' ', $rlt['auth_accept_time'])[0]);
            $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];

            $rlt2['Check IN Date'] = $this->safeDate(explode(' ', $rlt['arrival_datetime'])[0]);
            $rlt2['Check IN Time'] = explode(' ', $rlt['arrival_datetime'])[1];
            $rlt2['Check-Out Date'] = $this->safeDate(explode(' ', $rlt['dep_datetime'])[0]);
            $rlt2['Check-Out Time'] = explode(' ', $rlt['dep_datetime'])[1];

            $rlt2['Nights'] = $rlt['days'];
            $rlt2['Portal Used'] = $rlt['portal_used'];
            $rlt2['Voucher No.'] = $rlt['voucher_number'];
            $rlt2['Agent Booking ID'] = $rlt['agent_id'];
            $rlt2['Cancellation Date'] = $this->safeDate($rlt['reject_time']);
            $rlt2['Cancellation Reason'] = $rlt['reject_reason'];
            $rlt2['Per Night Price'] = round($rlt['total_ex_tax'] / $rlt['days'], 2);
            $rlt2['Room Price'] = $rlt['total_ex_tax'];
            $rlt2['Tax On Room Price'] = $rlt['tax_on_room'];
            $rlt2['Total Room Price'] = $rlt['total'];
            $rlt2['Cancellation Charge'] = '';
            $rlt2['Cancellation Charge Paid By Taxivaxi'] = '';
            if ($rlt['is_cancelled'] == '1') {
                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                $rlt2['Cancellation Charge Paid By Taxivaxi'] = $rlt['cancellation_paid_by_taxivaxi'];
            }
            
            if($rlt['accepted_name']){
                $rlt2['Accepted By'] = $rlt['accepted_name'];
            }else{
                $rlt2['Accepted By'] = '';
            }
            
            if($rlt['accepted_name']){
                 $rlt2['Accepted Date'] = $this->safeDate(explode(' ', $rlt['accepted_date'])[0]);
            }else{
                $rlt2['Accepted Date'] = '';
            }
            
            if($rlt['approved_action_by']){
                 $rlt2['Budget Approved By'] = $rlt['approved_action_by'];
            }else{
                $rlt2['Budget Approved By'] = '';
            }
            
            if($rlt['approved_action_by']){
                 $rlt2['Budget Approved Date'] = $this->safeDate($rlt['approved_action_date']);
            }else{
                $rlt2['Budget Approved Date'] = '';
            }
            
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt2['Tax On Management Fee'] = $rlt['taxivaxi_tax_charge'];
            $rlt2['Total Client Price'] = $rlt['sub_total'];
            $rlt2['Vendor Per Night Price'] = round($rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'], 2);
            $rlt2['Vendor Room Nights'] = $rlt['vendor_room_nights'];
            $rlt2['Total Vendor Amount'] = $rlt['paid_by_taxivaxi'];
            $rlt2['Total Amount Paid'] = '0';
            $rlt2['Balance Amount'] = $rlt['paid_by_taxivaxi'];
            $rlt2['Is Prepaid'] = $rlt['is_prepaid_booking'] ? 'Yes': 'No';
            
            /*$rlt2['Vendor Taxable Amount'] = '';
            $rlt2['Vendor Non Taxable Amount'] = ''; //From 19-02-2018 15:00
            $rlt2['Vendor GST Amount'] = '';*/
            

            $rlt2['Is Vendor GST Applicable'] = 'No';
            if ($rlt['is_vendor_gst_applicable'] == '1') {
                $rlt2['Is Vendor GST Applicable'] = 'Yes';
            }
            
            $rlt2['Taxable Amount'] = '0.00';
            $rlt2['GST Amount'] = '0.00';
            
            if ($rlt['is_vendor_gst_applicable'] == '1') 
            {
                            if($rlt['dep_datetime'] >= '2025-09-22'){
                                if($rlt2['Vendor Per Night Price'] > 7875) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi'],2);
                                }
                            }else{
                                if($rlt2['Vendor Per Night Price'] > 8400) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);
                                }
                            }
                            
                            
                            
                $rlt2['Taxable Amount'] = $taxable_amount;  
                $rlt2['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  
            }
            else
            {
                $rlt2['Taxable Amount'] = $rlt['paid_by_taxivaxi'];
                $rlt2['GST Amount'] = '0.00';
            }

            $rlt2['Commission Earned'] = $rlt['commission_earned'];

            $amount_paid = '';
            $payment_date = '';
            $payment_receipt = '';
            $total_amount_paid = 0;
            
            $query_p = "SELECT amount_paid, payment_date, voucher from hotel_payment_requests WHERE booking_id = '$booking_id'";     
            $sql_p = mysqli_query($this->db, $query_p);
            
            while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                $amount_paid .= $rlt_p['amount_paid'] . ", ";
                $total_amount_paid += $rlt_p['amount_paid'];
                $payment_date .= $rlt_p['payment_date'] . ", ";
                $payment_receipt .= $rlt_p['voucher']. ", ";
            }
            
            $rlt2['Total Amount Paid'] = round($total_amount_paid,2);
            $rlt2['Balance Amount'] = round($rlt['paid_by_taxivaxi'] - $total_amount_paid,2);
            
            if($rlt['is_prepaid_booking'] == '1')
            {
                $rlt2['Total Amount Paid'] = number_format($rlt['paid_by_taxivaxi'],2);
                $rlt2['Balance Amount'] = number_format(0,2);
            }

            $rlt2['Payment Amount(s)'] = rtrim($amount_paid, ", ");
            $rlt2['Payment Date(s)'] = rtrim($payment_date, ", ");
            $rlt2['Payment Receipts'] = rtrim($payment_receipt,", ");

            /*$rlt2['Vendor Amount Paid To'] = $rlt['vendor_amount_paid_to'];
            $rlt2['Vendor GST Paid To'] = $rlt['vendor_tax_paid_to'];
            $rlt2['Vendor Bill Date'] = $this->safeDate($rlt['vendor_bill_date']));
            $rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];
            $rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];
            $rlt2['HSN/SAC Code'] = $rlt['sac_code'];*/
            $rlt2['Invoice Created'] = $this->getReportDateFormat($rlt['invoice_created']);
           
            $rlt2['Department'] = '';
            $first = true;

            // $sql_p = mysqli_query($this->db, "SELECT p.*,d.name as designations,pb.id from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id left join designations d on d.id = p.designation where pb.booking_id = '$booking_id'  group by p.id");
            // if (mysqli_num_rows($sql_p) > 0) 
            // {
            //     while($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC))
            //     {
            //         if ($first) {
            //             $rlt2['Department'] = $rlt_p['department'];
            //             $first = false;
            //         }
            //         $rlt2['Passenger IDs'] .= $rlt_p['people_cid'].", ";
            //         /*if($rlt_p['designations']){
            //             $rlt2['Passenger Names'] .= $rlt_p['people_name'] . " (" . $rlt_p['designations'] .") ". ", ";
            //         }else{
            //             $rlt2['Passenger Names'] .= $rlt_p['people_name'] . ", ";
            //         }*/
            //         $rlt2['Passenger Names'] .= $rlt_p['people_name'] . ", ";
            //         $rlt2['Passenger Emails'] .= $rlt_p['people_email'].", ";
            //         $rlt2['Passenger Contacts'] .= $rlt_p['people_contact'].", ";
            //         if($rlt_p['designations'])    
            //             $rlt2['Passenger Designations'] .= $rlt_p['designations'].", ";
            //         else
            //             $rlt2['Passenger Designations'] .= "NA, ";
            //     }
            // }
            
            // $rlt2['Passenger IDs'] = rtrim($rlt2['Passenger IDs'], ', ');
            // $rlt2['Passenger Names'] = rtrim($rlt2['Passenger Names'], ', ');
            // $rlt2['Passenger Emails'] = rtrim($rlt2['Passenger Emails'], ', ');
            // $rlt2['Passenger Contacts'] = rtrim($rlt2['Passenger Contacts'], ', ');
            // $rlt2['Passenger Designations'] = rtrim($rlt2['Passenger Designations'], ', ');
            $rlt2['Department'] = $rlt['department'];
            $rlt2['Passenger Names'] = $rlt['passenger_names'];
            $rlt2['Passenger IDs'] = $rlt['passenger_ids'];
            $rlt2['Passenger Emails'] = $rlt['passenger_emails'];
            $rlt2['Passenger Contacts'] = $rlt['passenger_contacts'];
            
            $rlt2['Passenger Designations'] = $rlt['designations'];

            // $rlt2['Tentative Bill ID'] = $rlt['tentative_bill_id'];
            // $rlt2['Proforma Invoice ID'] = $rlt['proforma_invoice_id'];
            $rlt2['Bill Voucher'] = $rlt['vendor_gst_bill_voucher'];
            
             $tracking_status = '';
                    $sql3 = mysqli_query($this->db, "SELECT fbts.tracking_status from hotel_booking_tracking_status `fbts` left join bookings `b` on fbts.booking_id=b.id where fbts.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) 
                    {
                        $tracking_status .= $rlt3['tracking_status'].", ";
                    }
                    $tracking_status = rtrim($tracking_status,", ");

                    $rlt2['Comment'] = $tracking_status;
                    
            
            $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_ids'];
            $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_ids'];
            $rlt2['Bill Date'] =$rlt['bill_dates'];
            $rlt2['RM Details'] = $rlt['RM_details'];
            $rlt2 = $this->applyBillingClientAmounts('hotel', $rlt, $rlt2);
            array_push($result, $rlt2);
        }
        

        try {
            if (count($result) > 0) {

                $res = generateCSVResponse($taxivaxi_admin_id,$result,$from_date,$todate,'hotel_invoice');

                $sql2 = mysqli_query($this->db, "update reports set status = 'Report Generated', generate_csv = '$res' where id = '$inserted_id'");

                $response = array(
                    'success' => "1",
                    'message' => "Report Generated Successfully"
                );
                $this->response($this->json($response), 200);

                
            } else {
                $sql2 = mysqli_query($this->db, "update reports set status = 'No Result Found' where id = '$inserted_id'");
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) 
        {
            mysqli_query($this->db, "update reports set status = 'Error' where id = '$inserted_id'");
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getBusVendorInvoiceReport() {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $report = $this->_request['report'];
        $date_type = $this->_request['date_type']; //Booking Date or Service Date
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $admin_id = $this->_request['company_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        /* if(strtotime($from_date) < strtotime('2017-10-01'))
          {
          $response = array('success' => "0", 'error' => 'Report Available Only After 1st Oct 2017. Please contact Admin for previous dates report.');
          $this->response($this->json($response),200);
          } */

        $todate = $this->_request['to_date'];
        $subject = "Bus Invoice Report From {$from_date} to {$todate}";
        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
        VALUES ('$taxivaxi_admin_id','$subject','$from_date','$to_date', 'Report is Being Downloaded')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }

        $query = "SELECT b.admin_id,b.auth_accept_time,b.id,b.taxivaxi_assign_time, b.reference_no,ta.username as assigned_by,b.created_type,tc.username `created_by_name`,tar.username `rejected_by`, b.pickup_city, b.drop_city, b.booking_datetime,b.booking_email,b.cancelled_email, "
                . "b.pickup_datetime_taxivaxi, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, "
                . "b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.no_of_seats,  "
                . "b.assessment_code, u.user_name, i.vendor_gst_id, "
                . "i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, "
                . "i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, "
                . "i.operator_commission, i.operator_commission_is_percent, i.created `invoice_created`,"
                . "i.is_cancelled, i.cancellation_charge,i.cancellation_paid_by_taxivaxi, a.corporate_name, b.billing_entity, "
                . "bills.bill_reference_no, bills.created_at `bill_date`, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason` , GROUP_CONCAT(DISTINCT 
                    CONCAT(
                        p.people_name, 
                        IF(d.name IS NOT NULL, CONCAT(' (', d.name, ')'), '')
                    ) 
                    ORDER BY p.people_name SEPARATOR ', '
                ) AS passenger_names,i.ticket,
                
                GROUP_CONCAT(DISTINCT p.people_cid ORDER BY p.people_name SEPARATOR ', ') AS passenger_ids,
                
                GROUP_CONCAT(DISTINCT p.people_contact ORDER BY p.people_name SEPARATOR ', ') AS passenger_contacts,
                
                GROUP_CONCAT(DISTINCT IFNULL(ac.center_code, 'NA') ORDER BY p.people_name SEPARATOR ', ') AS assessment_center_codes,
                
                GROUP_CONCAT(DISTINCT IFNULL(ac.center_name, 'NA') ORDER BY p.people_name SEPARATOR ', ') AS assessment_center_names,
                
                MAX(p.department) AS department,b.offline_bill_id,COALESCE(MAX(CASE WHEN IFNULL(i.tentative_bill_id, 0) > 0 THEN tbills.tax_invoice_id ELSE NULL END), GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ')) AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status "
                . "FROM bus_bookings `b` "
                . "INNER JOIN admins `a` ON b.admin_id = a.id "
                . "INNER JOIN users `u` on u.id = b.user_id "
                . "LEFT JOIN bus_invoice `i` on b.invoice_id = i.id 
                    left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                    left join proforma_invoices `pi` ON pi.id = i.pi_id "
                . "LEFT JOIN bills ON bills.id = i.bill_id "
                . "LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id "
                . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
                . "left join taxivaxi_admins `tc` ON b.created_by = tc.id  "
                . "LEFT JOIN people_bus_bookings AS pb ON b.id = pb.booking_id  "
                . "LEFT JOIN people AS p ON pb.people_id = p.id  "
                . "LEFT JOIN designations d ON p.designation = d.id  "
                . "LEFT JOIN assessment_center ac ON pb.assessment_center_id = ac.id  "
                . "LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 "
                . "WHERE i.status != 8 and b.is_deleted = 0 ";

        if ($date_type == "booking_date") {
            $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
        }else if ($date_type == "assign_date") {
            $query .= " and b.taxivaxi_assign_time between '$from_date' and '$to_date'";
        } else {
            $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
        }
        if ($admin_id != 'all') {
            $query .= " and b.admin_id = '$admin_id'";
        }
        
        $query .= "  GROUP BY b.id ORDER BY b.id";
        
        //$response = array('success' => "0", 'error' => $query);
        //$this->response($this->json($response), 200);
        
        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $rlt2['Client Name'] = $rlt['corporate_name'];
            $rlt2['Billing Entity'] = $rlt['billing_entity'];
            $rlt2['Booking Email'] = $rlt['booking_email'];
            $rlt2['Cancelled Email'] = $rlt['cancelled_email'];
            $rlt2['Ticket'] = $rlt['ticket'];
            $rlt2['Assessment Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);
        
            $rlt2['Travel request Code'] = $rlt['tr_no'];
            $rlt2['From City'] = mysqli_escape_string($this->db, $rlt['pickup_city']);
            $rlt2['To City'] = mysqli_escape_string($this->db, $rlt['drop_city']);
            $rlt2['SPOC Name'] = $rlt['user_name'];
            $rlt2['No Of Seats'] = $rlt['no_of_seats'];
            $rlt2['Passengers'] = '';
            $rlt2['Passenger IDs'] = '';
            $rlt2['Passenger Contacts'] = '';
            $rlt2['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
            $rlt2['Booking Time'] = date('H:i', strtotime($rlt['booking_datetime']));
            $rlt2['Boarding Date'] = $this->safeDate($rlt['pickup_datetime_taxivaxi']);
            if($rlt['created_type']=='Taxivaxi')
            $rlt2['Created By'] = $rlt['created_by_name'];
        else
        $rlt2['Created By'] = '';
            $rlt2['Assigned By'] = $rlt['assigned_by'];
            
            $rlt2['Assign Date'] = "";
            $rlt2['Assign Time'] = "";
            $rlt2['Approved Date'] = "";
            $rlt2['Approved Time'] = "";
            
            if ($rlt['auth_accept_time']) {
                $rlt2['Approved Date'] = $this->safeDate(explode(' ', $rlt['auth_accept_time'])[0]);
                $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
            }

            if ($rlt['taxivaxi_assign_time']) {
                $rlt2['Assign Date'] = $this->safeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
                $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
            }

            if($rlt['rejected_by'])
                $rlt2['Cancelled By'] = $rlt['rejected_by'];
            else
                $rlt2['Cancelled By'] = '';

            if ($rlt['is_cancelled'] == '1') {
                $rlt2['Booking Status'] = 'Invoice Cancelled';
            }else if(!empty($rlt['invoice_created'])){
                $rlt2['Booking Status'] = 'Invoice Created';
            }else{
                $rlt2['Booking Status'] = '';
            }
            
            $rlt2['Bill Status']='';
            if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                $rlt2['Bill Status'] = 'Billing Data sent for Verification';
            if($rlt['bill_status']==1)
                $rlt2['Bill Status'] = 'Billing Data Verified';
            if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                $rlt2['Bill Status'] = 'Billed';
                            
            $rlt2['Boarding Time'] = date('H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
            $rlt2['Boarding Point'] = mysqli_escape_string($this->db, $rlt['boarding_point_taxivaxi']);
            $rlt2['Portal Used'] = mysqli_escape_string($this->db, $rlt['portal_used']);
            $rlt2['Operator Name'] = mysqli_escape_string($this->db, $rlt['operator_name']);
            $rlt2['Operator Contact'] = mysqli_escape_string($this->db, $rlt['operator_contact']);
            $rlt2['Ticket No.'] = mysqli_escape_string($this->db, $rlt['ticket_number']);
            $rlt2['PNR No.'] = mysqli_escape_string($this->db, $rlt['pnr_number']);
            $rlt2['Bus Type'] = $rlt['bus_type_allocated'];
            $rlt2['Ticket Price'] = $rlt['total'];
            $rlt2['Cancellation Charge'] = '';
            $rlt2['Cancellation Charge Paid By Taxivaxi'] = '';
            if ($rlt['is_cancelled'] == '1') {
                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                $rlt2['Cancellation Charge Paid By Taxivaxi'] = $rlt['cancellation_paid_by_taxivaxi'];
            }
            $rlt2['Cancellation Date'] = $this->safeDate($rlt['reject_time']);
            $rlt2['Cancellation Reason'] = $rlt['reject_reason'];
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt2['Tax On Management Fee'] = $rlt['taxivaxi_tax_charge'];
            $rlt2['Sub Total'] = $rlt['sub_total'];
            $rlt2['Vendor Amount'] = $rlt['operator_total'];
            $rlt2['Vendor GST Amount'] = $rlt['vendor_tax_amount'];
            $rlt2['Vendor Bill Date'] = $this->safeDate($rlt['vendor_bill_date']);
            //$rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];
            //$rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];
            //$rlt2['HSN/SAC Code'] = $rlt['sac_code'];
            $operator_commission = $rlt['operator_commission'];
            $is_commission_percent = $rlt['operator_commission_is_percent'];
            if ($is_commission_percent == '1') {
                $operator_commission = ($operator_commission * $rlt['operator_total']) / 100;
            }

            $rlt2['Commission Earned'] = round($operator_commission, 2);

            $rlt2['Invoice Created'] = date('Y-m-d', strtotime($rlt['invoice_created']));

            $passenger_names = '';
            $passenger_ids = '';
            $passenger_contacts = '';
            $assessment_center_names = '';
            $assessment_center_codes = '';
            
            $rlt2['Department'] = '';
            $first = true;

            // $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.department, p.people_cid, p.people_contact,d.name as designation,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name` from people_bus_bookings `pb` left join people `p` on pb.people_id = p.id left join designations d on d.id = p.designation LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id where pb.booking_id = '" . $rlt['id'] . "'");

            // while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
            //         if ($first) {
            //             $rlt2['Department'] = $rlt3['department'];
            //             $first = false;
            //         }


            //     if($rlt3['designation']){
            //         $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
            //     }else{
            //         $passenger_names .= $rlt3['people_name'] . ", ";
            //     }
                
            //     $passenger_ids .= $rlt3['people_cid'] . ", ";
            //     $passenger_contacts .= $rlt3['people_contact'] . ", ";
            //     $assessment_center_names .= !empty($rlt3['assessment_center_name']) ? $rlt3['assessment_center_name'] . ", " : "NA, ";
            //     $assessment_center_codes .= !empty($rlt3['assessment_center_code']) ? $rlt3['assessment_center_code'] . ", " : "NA, ";
            // }

            // $passenger_names = rtrim($passenger_names, ", ");
            // $rlt2['Passengers'] = $passenger_names;
            // $rlt2['Passenger IDs'] = rtrim($passenger_ids, ", ");
            // $rlt2['Passenger Contacts'] = rtrim($passenger_contacts, ", ");
            // $rlt2['Assessment Center Codes'] = rtrim($assessment_center_codes, ", ");
            // $rlt2['Assessment Center Names'] = rtrim($assessment_center_names, ", ");
            $rlt2['Department'] = $rlt['department'];
            $rlt2['Passengers'] = $rlt['passenger_names'];
            $rlt2['Passenger IDs'] = $rlt['passenger_ids'];
            $rlt2['Passenger Contacts'] = $rlt['passenger_contacts'];
            $rlt2['Assessment Center Codes'] = $rlt['assessment_center_codes'];
            $rlt2['Assessment Center Names'] = $rlt['assessment_center_names'];

                    
            // $rlt2['Client Bill ID'] = $rlt['bill_reference_no'];
            // if($rlt2['Client Bill ID'] != '')
            //     $rlt2['Bill Created'] = date('Y-m-d', strtotime($rlt['bill_date']));
            // else
            //     $rlt2['Bill Created'] = 'NA';

            // $rlt2['Tentative Bill ID'] = $rlt['tentative_bill_id'];
            // $rlt2['Proforma Invoice ID'] = $rlt['proforma_invoice_id'];

            $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_ids'];
            $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_ids'];
            $rlt2['Bill Date'] =$rlt['bill_dates'];

            $rlt2 = $this->applyBillingClientAmounts('bus', $rlt, $rlt2);
            array_push($result, $rlt2);
        }

        try {
            if (count($result) > 0) {

                $res = generateCSVResponse($taxivaxi_admin_id,$result,$from_date,$todate,'bus_invoice');

                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '$res' WHERE id = '$inserted_id'");

                $response = array(
                    'success' => "1",
                    'message' => "Report Generated Successfully"
                );
                $this->response($this->json($response), 200);

                
            } else {
                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$inserted_id'");
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getTrainVendorInvoiceReport() {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $report = $this->_request['report'];

        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $admin_id = $this->_request['company_id'];
        $date_type = $this->_request['date_type']; //Booking Date or Service Date
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        /* if(strtotime($from_date) < strtotime('2017-10-01'))
          {
          $response = array('success' => "0", 'error' => 'Report Available Only After 1st Oct 2017. Please contact Admin for previous dates report.');
          $this->response($this->json($response),200);
          } */

        $todate = $this->_request['to_date'];
        $subject = "Train Invoice Report From {$from_date} to {$todate}";
        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
        VALUES ('$taxivaxi_admin_id','$subject','$from_date','$to_date', 'Report is Being Downloaded')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }

        $query = "SELECT b.admin_id,b.auth_accept_time,b.id,b.taxivaxi_assign_time,b.status_auth_taxivaxi,b.status_auth1,b.status_auth2,ta.username `assigned_by`,tc.username `created_by_name`,tar.username `rejected_by`,b.reference_no,b.booking_email, b.cancelled_email,b.from_city, b.to_city, b.pickup_datetime_taxivaxi, b.no_of_seats,b.status_employee, "
                . "b.boarding_point_taxivaxi, b.booking_datetime, b.train_number, b.train_name,b.status_spoc, "
                . "b.pnr_number, b.coach_type_allocated, b.quota, b.tr_no, b.assessment_code, u.user_name, "
                . "i.vendor_gst_id,i.status as train_invoice_status, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,"
                . "i.total_ex_tax, i.total_ex_surcharge, i.surcharge, i.total, i.taxivaxi_charge, "
                . "i.taxivaxi_tax_charge, i.sub_total, i.created `invoice_created`, i.is_cancelled, i.status `invoice_status`, "
                . "i.cancellation_charge, b.billing_entity, a.corporate_name, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`, GROUP_CONCAT(DISTINCT 
                    CONCAT(
                        p.people_name, 
                        IF(d.name IS NOT NULL, CONCAT(' (', d.name, ')'), '')
                    ) 
                    ORDER BY p.people_name SEPARATOR ', '
                ) AS passenger_names,
                
                GROUP_CONCAT(DISTINCT p.people_cid ORDER BY p.people_name SEPARATOR ', ') AS passenger_ids,
                
                GROUP_CONCAT(DISTINCT p.people_contact ORDER BY p.people_name SEPARATOR ', ') AS passenger_contacts,
                
                GROUP_CONCAT(DISTINCT IFNULL(ac.center_code, 'NA') ORDER BY p.people_name SEPARATOR ', ') AS assessment_center_codes,
                
                GROUP_CONCAT(DISTINCT IFNULL(ac.center_name, 'NA') ORDER BY p.people_name SEPARATOR ', ') AS assessment_center_names,
                
                MAX(p.department) AS department,b.offline_bill_id,COALESCE(MAX(CASE WHEN IFNULL(i.tentative_bill_id, 0) > 0 THEN tbills.tax_invoice_id ELSE NULL END), GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ')) AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status "
                . "from train_bookings `b` "
                . "INNER JOIN admins `a` ON b.admin_id = a.id "
                . "inner join users `u` on b.user_id = u.id "
                . "left join taxivaxi_admins `ta` on b.last_assign_by = ta.id "
                . "left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id 
                "
                . "left join taxivaxi_admins `tc` ON b.taxivaxi_user_id = tc.id "
                . "left join train_invoice `i` on b.invoice_id = i.id 
                    left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                    left join proforma_invoices `pi` ON pi.id = i.pi_id "
                    . "LEFT JOIN people_train_bookings AS pb ON b.id = pb.booking_id  "
                . "LEFT JOIN people AS p ON pb.people_id = p.id  "
                . "LEFT JOIN designations d ON p.designation = d.id  "
                . "LEFT JOIN assessment_center ac ON pb.assessment_center_id = ac.id  "
                . "LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 "
                . "where 1 and b.is_deleted = 0 ";

        if ($date_type == "booking_date") {
            $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
        }else if ($date_type == "assign_date") {
            $query .= " and b.taxivaxi_assign_time between '$from_date' and '$to_date'";
        } else {
            $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
        }
        if ($admin_id != 'all') {
            $query .= " and b.admin_id = '$admin_id'";
        }
        $query .= " GROUP BY b.id ORDER BY b.id";

        // $response = array('success' => "0", 'error' => $query);
        // $this->response($this->json($response),200);

        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
        {
            if($rlt['invoice_status'] == '8')
                continue;
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $rlt2['Client Name'] = $rlt['corporate_name'];
            $rlt2['Billing Entity'] = $rlt['billing_entity'];
            $rlt2['Booking Email'] = $rlt['booking_email'];
            $rlt2['Cancelled Email'] = $rlt['cancelled_email'];
            $rlt2['Assessment Code'] = $rlt['assessment_code'];

            $rlt2['Travel Request Code'] = $rlt['tr_no'];
            $rlt2['From City'] = $rlt['from_city'];
            $rlt2['To City'] = $rlt['to_city'];
            $rlt2['SPOC Name'] = $rlt['user_name'];
            $rlt2['No Of Seats'] = $rlt['no_of_seats'];
            $rlt2['Passengers'] = '';
            $rlt2['Passenger IDs'] = '';
            $rlt2['Passenger Contacts'] = '';
            $rlt2['Boarding Date'] = $this->safeDate($rlt['pickup_datetime_taxivaxi']);
            $rlt2['Boarding Time'] = date('H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
            $rlt2['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
             $rlt2['Created By'] = $rlt['created_by_name'];
            $rlt2['Assigned By'] = $rlt['assigned_by'];
            
            $rlt2['Assign Date'] = "";
            $rlt2['Assign Time'] = "";

            if ($rlt['taxivaxi_assign_time']) {
                $rlt2['Assign Date'] = $this->safeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
                $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
            }
            
            $rlt2['Approved Date'] = "";
            $rlt2['Approved Time'] = "";
            
            if ($rlt['auth_accept_time']) {
                $rlt2['Approved Date'] = $this->safeDate(explode(' ', $rlt['auth_accept_time'])[0]);
                $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
            }

            if($rlt['rejected_by'])
                $rlt2['Cancelled By'] = $rlt['rejected_by'];
            else
                $rlt2['Cancelled By'] = '';
                
            if ($rlt['is_cancelled'] == '1') {
                $rlt2['Booking Status'] = 'Invoice Cancelled';
            }else if ($rlt['status_spoc'] == '2') {
                $rlt2['Booking Status'] = 'Cancelled by Spoc';
            }else if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                $rlt2['Booking Status'] = 'Cancelled by Approver';
            }else if ($rlt['status_employee'] == '2') {
                $rlt2['Booking Status'] = 'Cancelled by Employee';
            }else if ($rlt['status_auth_taxivaxi'] == '2') {
                $rlt2['Booking Status'] = 'Rejected';
            }else if(!empty($rlt['invoice_created'])){
                $rlt2['Booking Status'] = 'Invoice Created';
            }else{
                if ($rlt['status_auth_taxivaxi'] == '1')
                        $rlt2['Booking Status'] = 'Accepted By TaxiVaxi';
                    elseif ($rlt['status_auth_taxivaxi'] == '3')
                        $rlt2['Booking Status'] = 'Assigned';
                    elseif ($rlt['status_auth_taxivaxi'] == '0') {
                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                            $rlt2['Booking Status'] = 'Pending | Approver';
                        else
                            $rlt2['Booking Status'] = 'Pending | TaxiVaxi';
                    }
            }

            $rlt2['Bill Status']='';
            if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                $rlt2['Bill Status'] = 'Billing Data sent for Verification';
            if($rlt['bill_status']==1)
                $rlt2['Bill Status'] = 'Billing Data Verified';
            if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                $rlt2['Bill Status'] = 'Billed';
                
                            
            $rlt2['Booking Time'] = date('H:i', strtotime($rlt['booking_datetime']));
            $rlt2['Boarding Point'] = $rlt['boarding_point_taxivaxi'];
            $rlt2['Train Name'] = $rlt['train_name'];
            $rlt2['Train No.'] = $rlt['train_number'];
            $rlt2['PNR No.'] = $rlt['pnr_number'];
            $rlt2['Coach Type'] = $rlt['coach_type_allocated'];
            $rlt2['Quota Used'] = $rlt['quota'];
            $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
            $rlt2['Cancellation Charge'] = '';
            $rlt2['Cancellation Date'] = $this->safeDate($rlt['reject_time']);
            $rlt2['Cancellation Reason'] = $rlt['reject_reason'];
            $rlt2['Surcharge'] = $rlt['surcharge'];
            $rlt2['Total Price'] = $rlt['total'];
            if ($rlt['is_cancelled'] == '1') {
                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                $rlt2['Total Price'] = $rlt['cancellation_charge'] + $rlt['surcharge'];
            }
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt2['Tax On Mgmt Fee'] = $rlt['taxivaxi_tax_charge'];
            $rlt2['Sub Total'] = $rlt['sub_total'];
            $rlt2['Vendor Taxable Amount'] = $rlt['total_ex_tax'];
            $rlt2['Vendor GST Amount'] = $rlt['vendor_tax_amount'];
            $rlt2['Vendor Bill Date'] = $this->safeDate($rlt['vendor_bill_date']);
            $rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];
            $rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];
            $rlt2['HSN/SAC Code'] = $rlt['sac_code'];
            $rlt2['Invoice Created'] = $rlt['invoice_created'];

            $passenger_names = '';
            $passenger_ids = '';
            $passenger_contacts = '';
            $assessment_center_names = '';
            $assessment_center_codes = '';
            
            $rlt2['Department'] = '';
            $first = true;


            // $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.department,p.people_cid, p.people_contact,d.name as designation,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name` from people_train_bookings `pb` left join people `p` on pb.people_id = p.id left join designations d on d.id = p.designation LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id where pb.booking_id = '" . $rlt['id'] . "'");

            // while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                
            //         if ($first) {
            //             $rlt2['Department'] = $rlt3['department'];
            //             $first = false;
            //         }


            //     if($rlt3['designation']){
            //         $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
            //     }else{
            //         $passenger_names .= $rlt3['people_name'] . ", ";
            //     }
            //     $passenger_ids .= $rlt3['people_cid'] . ", ";
            //     $passenger_contacts .= $rlt3['people_contact'] . ", ";
            //     $assessment_center_names .= !empty($rlt3['assessment_center_name']) ? $rlt3['assessment_center_name'] . ", " : "NA, ";
            //     $assessment_center_codes .= !empty($rlt3['assessment_center_code']) ? $rlt3['assessment_center_code'] . ", " : "NA, ";
            // }

            // $passenger_names = rtrim($passenger_names, ", ");
            // $rlt2['Passengers'] = $passenger_names;
            // $rlt2['Passenger IDs'] = rtrim($passenger_ids, ", ");
            // $rlt2['Passenger Contacts'] = rtrim($passenger_contacts, ", ");
            // $rlt2['Assessment Center Codes'] = rtrim($assessment_center_codes, ", ");
            // $rlt2['Assessment Center Names'] = rtrim($assessment_center_names, ", ");
            $rlt2['Department'] = $rlt['department'];
            $rlt2['Passengers'] = $rlt['passenger_names'];
            $rlt2['Passenger IDs'] = $rlt['passenger_ids'];
            $rlt2['Passenger Contacts'] = $rlt['passenger_contacts'];
            $rlt2['Assessment Center Codes'] = $rlt['assessment_center_codes'];
            $rlt2['Assessment Center Names'] = $rlt['assessment_center_names'];
            
            // $rlt2['Tentative Bill ID'] = $rlt['tentative_bill_id'];
            // $rlt2['Proforma Invoice ID'] = $rlt['proforma_invoice_id'];
        
            $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_ids'];
            $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_ids'];
            $rlt2['Bill Date'] =$rlt['bill_dates'];
            
            

            $rlt2 = $this->applyBillingClientAmounts('train', $rlt, $rlt2);
            array_push($result, $rlt2);
           
        }

        try {
            if (count($result) > 0) {

                $res = generateCSVResponse($taxivaxi_admin_id,$result,$from_date,$todate,'train_invoice');

                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '$res' WHERE id = '$inserted_id'");

                $response = array(
                    'success' => "1",
                    'message' => "Report Generated Successfully"
                );
                $this->response($this->json($response), 200);

                
            } else {
                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$inserted_id'");
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getTaxiVaxiFlightBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        $report = $this->_request['report'];

        $admin_id = $this->_request['company_id'];
        $is_invoice = $this->_request['is_invoice'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $date_type = $this->_request['date_type'];
        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }

        $todate = $this->_request['to_date'];
        $subject = "Flight Invoice Report From {$from_date} to {$todate}";

        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
        VALUES ('$taxivaxi_admin_id','$subject','$from_date','$to_date', 'Report is Being Downloaded')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }

        try {
            $query = "SELECT b.admin_id,b.id,ta.username as created_by,tc.username as assign_by,tar.username `rejected_by`,b.assessment_city, b.tr_no, b.portal_used, b.booking_email,b.cancelled_email,
                    b.reference_no as booking_id, b.reason_of_booking, b.from_city, b.to_city, b.usage_type,
                    b.trip_type, b.seat_type, b.flight_type, b.booking_datetime, b.assessment_code, 
                    b.status `booking_status`, b.no_of_stops, b.departure_datetime_taxivaxi, b.preferred_flight, 
                    b.is_invoice, b.no_of_seats, b.status_spoc,b.status_approver,b.status_auth_taxivaxi, 
                    b.auth_accept_time, b.auth_reject_time, b.spoc_cancel_date, b.taxivaxi_accept_time, 
                    b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.departure_date, b.return_date,
                    GROUP_CONCAT(DISTINCT TRIM(tbb.username) ORDER BY tbb.username SEPARATOR ', ') AS booked_by_name,
                    b.flight_name, b.flight_number, GROUP_CONCAT(DISTINCT 
                    CONCAT(
                        fbf.pnr_no
                    ) 
                    ORDER BY fbf.pnr_no SEPARATOR ', '
                ) AS pnr_number, b.ticket_number, g.group_name, g.zone_name,
                    sg.subgroup_name, u.user_name, u.user_cid, i.total, i.is_cancelled `is_invoice_cancelled`, 
                    i.cancellation_charge, i.tax, i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, 
                    i.sub_total, i.is_auto_cleared_by_spoc, i.meal_price, i.total_ex_tax_fees, i.tax_and_fees, 
                    i.gst_k3, i.paid_by_taxivaxi,i.cancellation_paid_by_taxivaxi, bill.bill_reference_no, 
                    DATE(bill.created_at) `bill_date`, fc.refund_amount, fcp.date_change_charges, fcp.seat_charges, 
                    fcp.meal_charges, fcp.extra_baggage_charges, fcp.fast_forward_charges, fcp.vip_service_charges, 
                    fc.date_change_charges `cancel_date_change_charges`,fc.seat_charges `cancel_seat_charges`, 
                    fc.meal_charges `cancel_meal_charges`, fc.extra_baggage_charges `cancel_extra_baggage_charges`, 
                    fc.fast_forward_charges `cancel_fast_forward_charges`, fc.vip_service_charges `cancel_vip_service_charges`, 
                    a.corporate_name, b.billing_entity,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`, GROUP_CONCAT(DISTINCT 
                    CONCAT(
                        p.people_name, 
                        IF(d.name IS NOT NULL, CONCAT(' (', d.name, ')'), '')
                    ) 
                    ORDER BY p.people_name SEPARATOR ', '
                ) AS passenger_names,i.voucher,i.ticket,
                
                GROUP_CONCAT(DISTINCT p.people_cid ORDER BY p.people_name SEPARATOR ', ') AS passenger_ids,
                
                GROUP_CONCAT(DISTINCT p.people_contact ORDER BY p.people_name SEPARATOR ', ') AS passenger_contacts,
                
                GROUP_CONCAT(DISTINCT IFNULL(ac.center_code, 'NA') ORDER BY p.people_name SEPARATOR ', ') AS assessment_center_codes,
                
                GROUP_CONCAT(DISTINCT IFNULL(ac.center_name, 'NA') ORDER BY p.people_name SEPARATOR ', ') AS assessment_center_names,
                
                MAX(p.department) AS department ,frl.client_date_change_charge,frl.client_seat_charge,frl.client_meal_charge,frl.client_extra_baggage_charge,frl.client_fast_forward_charge,frl.client_vip_service_charge,frl.client_other_charges,frl.cancel_reason_remark,b.offline_bill_id,COALESCE(MAX(CASE WHEN IFNULL(i.tentative_bill_id, 0) > 0 THEN tbills.tax_invoice_id ELSE NULL END), GROUP_CONCAT(DISTINCT TRIM(ob.tax_invoice_id) ORDER BY ob.id SEPARATOR ', ')) AS tax_invoice_ids,GROUP_CONCAT(DISTINCT TRIM(ob.reimbursement_invoice_id) ORDER BY ob.id SEPARATOR ', ') AS reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date ORDER BY ob.id SEPARATOR ', ') AS bill_dates,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
                    FROM flight_bookings `b`
                    INNER JOIN admins `a` ON b.admin_id = a.id 
                    left join users `u` on u.id = b.user_id
                    left join `groups` `g` on b.group_id = g.id
                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                    left join subgroups `sg` on b.subgroup_id = sg.id
                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    left join flight_invoice i on i.booking_id = b.id 
                    left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                    left join bills `bill` on i.bill_id = bill.id
                    left join flight_charges_paid_by_taxivaxi `fcp` on fcp.booking_id=b.id
                    left join flight_cancellation_paid_by_taxivaxi `fc` on fc.booking_id=b.id
                    left join taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
                    left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                    left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
                    LEFT JOIN people_flight_bookings pb ON b.id = pb.booking_id
                    LEFT JOIN people p ON pb.people_id = p.id
                    LEFT JOIN designations d ON p.designation = d.id
                    LEFT JOIN assessment_center ac ON pb.assessment_center_id = ac.id
                    LEFT JOIN flight_booking_reject_log `frl` ON frl.booking_id=b.id
                    LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
                    left JOIN flight_booking_flights `fbf` ON b.id=fbf.booking_id 
                    left join taxivaxi_admins `tbb` ON FIND_IN_SET(tbb.id, b.booked_by) 
                    where 1 and b.is_deleted = 0 ";

            if ($date_type == "booking_date") {
                $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
            }else if ($date_type == "assign_date") {
                $query .= " and b.taxivaxi_assign_time between '$from_date' and '$to_date'";
            } elseif ($is_invoice == '1') {
                $query .= " and b.departure_datetime_taxivaxi between '$from_date' and '$to_date'";
            } else {
                $query .= " and b.departure_date between '$from_date' and '$to_date'";
            }

            if ($is_invoice) {
                $query .= " and b.is_invoice = 1";
            }
            if ($admin_id != 'all') {
                $query .= " and b.admin_id = '$admin_id'";
            }

            $query .= "  GROUP BY b.id order by b.id asc";
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt2 = array();
                    $rlt2['Actual Booking ID'] = $rlt['id'];
                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $booking_id = $rlt['id'];
                    $rlt2['Client Name'] = $rlt['corporate_name'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Voucher (Without Price)'] = $rlt['voucher'];
                    $rlt2['Cancelled Email'] = $rlt['cancelled_email'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Travel Request Code'] = $rlt['tr_no'];
                    $rlt2['Assessment City'] = $rlt['assessment_city'];
                     
                    $rlt2['Booking Date'] = $this->safeDate(explode(' ', $rlt['booking_datetime'])[0]);
                    $rlt2['Booking Time'] = date('H:i', strtotime($rlt['booking_datetime']));
                    $rlt2['Created By'] = $rlt['created_by'];
                    $rlt2['Assigned By'] = $rlt['assign_by'];

                    if($rlt['rejected_by'])
                        $rlt2['Cancelled By'] = $rlt['rejected_by'];
                    else
                        $rlt2['Cancelled By'] = '';

                    $rlt2['Usage Type'] = $rlt['usage_type'];
                    $rlt2['Trip Type'] = $rlt['trip_type'];
                    $rlt2['Flight Type'] = $rlt['flight_type'];
                    $rlt2['Seat Type'] = $rlt['seat_type'];
                    $rlt2['From City'] = $rlt['from_city'];
                    $rlt2['To City'] = $rlt['to_city'];
                    $rlt2['Preferred Flight'] = $rlt['preferred_flight'];
                    $rlt2['Departure Date'] = $this->safeDate($rlt['departure_date']);
                    $rlt2['Departure Time'] = "NA";
                    $rlt2['Arrival Date'] = "NA";
                    $rlt2['Arrival Time'] = "NA";

                    if ($rlt['is_invoice'] == '1') {
                        $rlt2['Departure Date'] = $this->safeDate(explode(' ', $rlt['departure_datetime_taxivaxi'])[0]);
                        $rlt2['Departure Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                        $no_of_stops = $rlt['no_of_stops'];
                        $flights = array();
                        $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id'");
                        while ($flt = mysqli_fetch_array($sql2)) {
                            array_push($flights, $flt);
                        }

                        $arrival_time = $flights[$no_of_stops]['arrival_datetime'];

                        $rlt2['Arrival Date'] = $this->safeDate(explode(' ', $arrival_time)[0]);
                        $rlt2['Arrival Time'] = explode(' ', $arrival_time)[1];
                    }

                    $rlt2['Booking Status'] = $rlt['booking_status'];

                    if ($rlt['is_invoice_cancelled']) {
                        $rlt2['Booking Status'] = 'Ticket Cancelled';
                    }
                    
                    $rlt2['Bill Status']='';
                    if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                        $rlt2['Bill Status'] = 'Billing Data sent for Verification';
                    if($rlt['bill_status']==1)
                        $rlt2['Bill Status'] = 'Billing Data Verified';
                    if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                        $rlt2['Bill Status'] = 'Billed';
                    
                    $rlt2['SPOC Cancel Date'] = "";
                    $rlt2['SPOC Cancel Time'] = "";

                    if ($rlt['spoc_cancel_date']) {
                        $rlt2['SPOC Cancel Date'] = $this->safeDate(explode(' ', $rlt['spoc_cancel_date'])[0]);
                        $rlt2['SPOC Cancel Time'] = explode(' ', $rlt['spoc_cancel_date'])[1];
                    }

                    $rlt2['No Of Seats'] = $rlt['no_of_seats'];

                    $booking_id = $rlt['id'];
                    $passenger_names = '';
                    $passenger_ids = '';
                    $passenger_contacts = '';
                    $assessment_center_names = '';
                    $assessment_center_codes = '';
                    
                    $rlt2['Department'] = '';
                    $first = true;

                    $rlt2['Department'] = $rlt['department'];
                    $rlt2['Passengers'] = $rlt['passenger_names'];
                    $rlt2['Passenger IDs'] = $rlt['passenger_ids'];
                    $rlt2['Passenger Contacts'] = $rlt['passenger_contacts'];
                    $rlt2['Assessment Center Codes'] = $rlt['assessment_center_codes'];
                    $rlt2['Assessment Center Names'] = $rlt['assessment_center_names'];
            
                    $rlt2['Approved Date'] = "";
                    $rlt2['Approved Time'] = "";
                    $rlt2['Reject Date'] = "";
                    $rlt2['Reject Time'] = "";

                    if ($rlt['auth_accept_time']) {
                        $rlt2['Approved Date'] = $this->safeDate(explode(' ', $rlt['auth_accept_time'])[0]);
                        $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                    }

                    if ($rlt['auth_reject_time']) {
                        $rlt2['Reject Date'] = $this->safeDate(explode(' ', $rlt['auth_reject_time'])[0]);
                        $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];
                    }

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = $this->safeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }

                    $rlt2['Zone'] = $rlt['zone_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Flight Name'] = $rlt['flight_name'];
                    $rlt2['Flight Number'] = $rlt['flight_number'];
                    $rlt2['Ticket Number'] = $rlt['ticket_number'];
                    $rlt2['PNR Number'] = $rlt['pnr_number'];
                    $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

                    $rlt2['Boarding Date'] = $this->safeDate(explode(' ', $rlt['departure_datetime_taxivaxi'])[0]);
                    $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                    $rlt2['Total Excluding Tax and Fees'] = $rlt['total_ex_tax_fees'];
                    $rlt2['Date Change Charges'] = $rlt['date_change_charges'];
                    $rlt2['Seat Charges'] = $rlt['seat_charges'];
                    $rlt2['Meal Charges'] = $rlt['meal_charges'];
                    $rlt2['Extra Baggage Charges'] = $rlt['extra_baggage_charges'];
                    $rlt2['Fast Forward Charges'] = $rlt['fast_forward_charges'];
                    $rlt2['Vip Service Charges'] = $rlt['vip_service_charges'];

                    $rlt2['Tax and Fees'] = $rlt['tax_and_fees'];
                    $rlt2['GST/K3'] = $rlt['gst_k3'];
                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Refund Amount'] = $rlt['refund_amount'];
                    // $rlt2['Meal Charges'] = $rlt['meal_price'];
                    $rlt2['Cancellation Charge'] = "NA";
                    $rlt2['Tax On Cancellation'] = "NA";
                    $rlt2['Cancel Date Change Charges'] = "NA";
                    $rlt2['Cancel Seat Charges'] = "NA";
                    $rlt2['Cancel Meal Charges'] = "NA";
                    $rlt2['Cancel Extra Baggage Charges'] = "NA";
                    $rlt2['Cancel Fast Forward Charges'] = "NA";
                    $rlt2['Cancel Vip Service Charges'] = "NA";
                    $rlt2['Total Cancellation Paid By Taxivaxi'] = 'NA';
                    $rlt2['Cancellation Date'] = $this->safeDate($rlt['reject_time']);
                    $rlt2['Cancellation Reason'] = $rlt['reject_reason'];
                    $rlt2['Cancellation Reason Remark'] =$rlt['cancel_reason_remark'];
                    
                    $rlt2['Client Cancel Date Change Charges'] ='NA';
                    $rlt2['Client Cancel Seat Charges'] ='NA';
                    $rlt2['Client Cancel Meal Charges'] = 'NA';
                    $rlt2['Client Cancel Extra Baggage Charges'] = 'NA';
                    $rlt2['Client Cancel Fast Forward Charges'] = 'NA';
                    $rlt2['Client Cancel Vip Service Charges'] = 'NA';
                    $rlt2['Client Cancel Other Charges'] = 'NA';
                    

                    if ($rlt['is_invoice_cancelled'] == '1') {
                        $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                        $rlt2['Tax On Cancellation'] = $rlt['tax'];
                        $rlt2['Cancel Date Change Charges'] = $rlt['cancel_date_change_charges'];
                        $rlt2['Cancel Seat Charges'] = $rlt['cancel_seat_charges'];
                        $rlt2['Cancel Meal Charges'] = $rlt['cancel_meal_charges'];
                        $rlt2['Cancel Extra Baggage Charges'] = $rlt['cancel_extra_baggage_charges'];
                        $rlt2['Cancel Fast Forward Charges'] = $rlt['cancel_fast_forward_charges'];
                        $rlt2['Cancel Vip Service Charges'] = $rlt['cancel_vip_service_charges'];
                        $rlt2['Total Cancellation Paid By Taxivaxi'] = $rlt['cancellation_paid_by_taxivaxi'];
                        
                        $rlt2['Client Cancel Date Change Charges'] = $rlt['client_date_change_charge'];
                        $rlt2['Client Cancel Seat Charges'] = $rlt['client_seat_charge'];
                        $rlt2['Client Cancel Meal Charges'] = $rlt['client_meal_charge'];
                        $rlt2['Client Cancel Extra Baggage Charges'] = $rlt['client_extra_baggage_charge'];
                        $rlt2['Client Cancel Fast Forward Charges'] = $rlt['client_fast_forward_charge'];
                        $rlt2['Client Cancel Vip Service Charges'] = $rlt['client_vip_service_charge'];
                        $rlt2['Client Cancel Other Charges'] = $rlt['client_other_charges'];
                    }

                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (@18%)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];
                    $rlt2['Paid By TaxiVaxi'] = $rlt['paid_by_taxivaxi'];
                    $rlt2['Portal Used'] = $rlt['portal_used'];

                    $tracking_status = '';
                    $sql3 = mysqli_query($this->db, "SELECT fbts.tracking_status from flight_booking_tracking_status `fbts` left join bookings `b` on fbts.booking_id=b.id where fbts.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) 
                    {
                        $tracking_status .= $rlt3['tracking_status'].", ";
                    }
                    $tracking_status = rtrim($tracking_status,", ");

                    $rlt2['Comment'] = $tracking_status;
                    $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_ids'];
                    $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_ids'];
                    $rlt2['Bill Date'] =$rlt['bill_dates'];
                    $rlt2['Booked By'] ='';
                    if(!empty($rlt['booked_by_name']))
                    $rlt2['Booked By'] =$rlt['booked_by_name'];
                    $rlt2 = $this->applyBillingClientAmounts('flight', $rlt, $rlt2);
                    array_push($result, $rlt2);
                }
                if (count($result) > 0) {

                    $res = generateCSVResponse($taxivaxi_admin_id,$result,$from_date,$todate,'flight_booking');
    
                    $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '$res' WHERE id = '$inserted_id'");
    
                    $response = array(
                        'success' => "1",
                        'message' => "Report Generated Successfully"
                    );
                    $this->response($this->json($response), 200);
    
                    
                } else {
                    $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
                    $response = array(
                        'success' => "0",
                        'error' => "1",
                        'message' => 'No Result Found'
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) 
        {
            $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$inserted_id'");
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }



    private function getWaterBottleBookingReport()
	{
		$token_id = $this->_request['access_token'];
		$user_type = 'taxivaxi';
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        $report = $this->_request['report'];
		

		$from_date = $this->_request['from_date'];
		$to_date   = $this->_request['to_date'];
		$company_id= $this->_request['company_id'];
		$city_id   = $this->_request['city_id'];
		$vendor_id = $this->_request['vendor_id'];
		$status    = $this->_request['status'];

        $todate = $this->_request['to_date'];
        $subject = "Water Bottle Booking Report From {$from_date} to {$todate}";
        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
        VALUES ('$taxivaxi_admin_id','$subject','$from_date','$to_date', 'Report is Being Downloaded')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }

		$query     = "SELECT b.*,b.assessment_city, c.name `city`, a.corporate_name,
		dc.center_name, dc.center_code, dc.center_address, dc.center_pincode,
		v.name `vendor_name`,
		bc.contact_person_name,bc.contact_person_contact, bc.vendor_contact_person_name, bc.vendor_contact_person_contact, cat.category, wbb.name `brand_name`
		from water_bottle_bookings `b`
		INNER JOIN water_bottle_brands `wbb` on b.brand_id = wbb.id
		LEFT JOIN water_bottle_vendors `v` on b.vendor_id = v.id
		INNER JOIN water_bottle_categories `cat` on b.category_id = cat.id
		INNER JOIN water_bottle_delivery_centers `dc` on b.center_id = dc.id
		INNER JOIN cities `c` on dc.city_id = c.id
		INNER JOIN water_bottle_booking_contacts `bc` on bc.booking_id = b.id
		INNER JOIN admins `a` on b.company_id = a.id WHERE 1";


		if($from_date && $to_date){
			$query .= " AND b.assessment_date between '$from_date' and '$to_date'";
		}
		switch($status){
			case 'delivered':
			{
				$query .= " AND b.status in ('Delivered','Verified')";
				break;
			}
			case 'undelivered':
			{
				$query .= " AND b.status NOT IN ('Delivered','Verified')";
				break;
			}
			case 'all':
			{
				break;
			}
			default:
			{
				break;
			}
		}

		if($company_id != 'all' && $company_id != '')
		$query .= " AND b.company_id = '$company_id'";

		if($vendor_id != 'all')
		$query .= " AND b.vendor_id = '$vendor_id'";

		$query .= " ORDER BY b.id";

		/*$response = array('success' => "0", 'error' => $query);
		$this->response($this->json($response),200);*/

		$sql1   = mysqli_query($this->db, $query);

		$i      = 0;
		$result = array();
		while($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)){
			$i++;
			$rlt2['S.No'] = $i;
			$rlt2['Booking ID'] = $rlt1['reference_no'];
			$rlt2['City'] = $rlt1['city'];
			$rlt2['Center Code'] = $rlt1['center_code'];
			$rlt2['Center Name'] = $rlt1['center_name'];
			$rlt2['Center Address'] = $rlt1['center_address'];
			$rlt2['Center Pincode'] = $rlt1['center_pincode'];
			$rlt2['Assessment Code'] = $rlt1['assessment_code'];
			$rlt2['SPOC Name'] = $rlt1['contact_person_name'];
			$rlt2['Contact Number'] = $rlt1['contact_person_contact'];
			$rlt2['Email ID'] = $rlt1['contact_person_email'];
			$rlt2['Candidates Mapped'] = $rlt1['candidates_mapped'];
			$rlt2['Units Required'] = $rlt1['units_required'];
			$rlt2['Units Per Carton'] = $rlt1['units_per_carton'];
			$rlt2['No. Of Cartons'] = $rlt1['no_of_cartons'];
			$rlt2['Units to be Delivered'] = $rlt1['units_to_be_delivered'];
			$rlt2['Price Per Unit'] = $rlt1['per_unit_price'];
			$rlt2['Delivery Charges'] = $rlt1['delivery_fee'];

			if($user_type == 'taxivaxi'){
				$rlt2['Vendor Name'] = $rlt1['vendor_name'];
				$rlt2['Brand Name'] = $rlt1['brand_name'];
				$rlt2['Vendor Contact Person Name'] = $rlt1['vendor_contact_person_name'];
				$rlt2['Vendor Contact Person Contact'] = $rlt1['vendor_contact_person_contact'];
				$rlt2['Vendor Price Per Unit'] = $rlt1['vendor_per_unit_price'];
				$rlt2['Vendor Delivery Fee'] = $rlt1['vendor_delivery_fee'];
			}

			$rlt2['Status'] = $rlt1['status'];
			if($user_type != 'taxivaxi' && $rlt1['status'] == 'Vendor Assigned'){
				$rlt2['Status'] = 'In Process';
			}
			$rlt2['Scheduled Delivery Date'] = taxivaxi_date($rlt1['due_delivery_date'],FALSE);
			$rlt2['Delivery Date'] = taxivaxi_date($rlt1['delivery_date'],FALSE);

			array_push($result, $rlt2);

		}

		try
		{
			if (count($result) > 0) {

                $res = generateCSVResponse($taxivaxi_admin_id,$result,$from_date,$todate,'water_bottle_booking');

                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '$res' WHERE id = '$inserted_id'");

                $response = array(
                    'success' => "1",
                    'message' => "Report Generated Successfully"
                );
                $this->response($this->json($response), 200);

                
            } else {
                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
		}
		catch(Exception $e)
        {
            $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$inserted_id'");
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

    private function downloadMealBookingReport()
	{
			$token_id = $this->_request['access_token'];
			$taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
			
			$report = $this->_request['report'];
			
			$booking_type = $this->_request['booking_type'];
			$filter_by = $this->_request['filter_by'];
			$download_from_date = $this->_request['from_date'];
			$download_to_date = $this->_request['to_date'];
			$booking_company_id = $this->_request['company_id'];
			$booking_status = $this->_request['status'];
			$vendor_id = $this->_request['vendor_id'];

            $todate = $this->_request['to_date'];
            $subject = "Meal Booking Report From {$download_from_date} to {$download_to_date}";
            $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
            VALUES ('$taxivaxi_admin_id','$subject','$download_from_date','$download_to_date', 'Report is Being Downloaded')");

            if (!mysqli_error($this->db)) {
                $inserted_id = mysqli_insert_id($this->db);
            }
			
			if(empty($booking_type))
				$booking_type ="1";

				switch($booking_type)
				{
					case '1':  //Active (Unassigned)
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no, mdc.location_code,
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left join meal_delivery_centres `mdc` on mdc.id = b.location_id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id
						where b.delivery_date > DATE_SUB(NOW(), INTERVAL 1 DAY) AND is_deleted = 0 
						AND b.status_spoc != 2 AND b.status_approver = 1 AND b.status_auth_taxivaxi NOT IN (2,3)
						order by b.id desc";
						break;
					}

					
					case '2': //Active (Assigned)
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id 
						where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 1 DAY) < b.delivery_date 
						AND is_deleted = 0 ";
						break;
					}
					case '4':  //Archived Assigned
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id 
						where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 1 DAY) > b.delivery_date 
						AND is_deleted = 0";
						break;
					}
					case '3':  //Archived Unassigned
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id where b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 1 DAY) > b.delivery_date 
						AND is_deleted = 0";
						break;
					}

					case '5': //Cancelled /Rejected
					{
						$query = "SELECT distinct b.*,c.name `city`,	g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state_name`, mv.name `vendor_name`, mv.contact `vendor_contact`, mv.service_tax_number `vendor_gst_id`, qt.delivery_fee, qt.meal_type, qt.quantity, vr.price `vendor_per_unit_price`, r.price `company_per_unit_price`, bc.contact_name, bc.contact_no, bc.contact_email, qt.vendor_booking_reference_no
						from meal_bookings `b`
						left join cities `c` on b.city_id = c.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id 
						left join admins `a` on g.admin_id = a.id
						left join states `s` on c.state_id = s.id
						left JOIN meal_booking_quant_time `qt` on qt.booking_id = b.id
						left JOIN meal_booking_contacts `bc` on bc.booking_id = b.id
						LEFT JOIN meal_vendors `mv` on qt.vendor_id = mv.id
						LEFT JOIN meal_vendor_rates `vr` on vr.vendor_id = qt.vendor_id and vr.meal_type = qt.meal_type and vr.city_id = b.city_id 
						LEFT JOIN meal_rates `r` on r.admin_id = b.admin_id and r.meal_type = qt.meal_type and r.city_id = b.city_id 
						where b.status_spoc = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2";
						break;
					}
					
				}

				// if service type = 0 means Booking Date else Service date
				if($filter_by == '0'){
					if( $download_from_date == $download_to_date){}
					else
					$query .= " AND b.created between '$download_from_date' and '$download_to_date'";
				}	
				elseif($filter_by == '0' && $booking_type == '2' || $booking_type == '3' || $booking_type == '4'){
					if( $download_from_date == $download_to_date){}
						else
						$query .= " AND b.delivery_date between '$download_from_date' and '$download_to_date'";
				}else{
					if( $download_from_date == $download_to_date){}
						else
						$query .= " AND b.created between '$download_from_date' and '$download_to_date'";
				}

				if(!empty($booking_company_id)){
					$query .= " AND b.admin_id = '$booking_company_id'";
				}

			$query .= " order by b.delivery_date desc";
					
			$sql1 = mysqli_query($this->db, $query);
		
			
			$result = array();
			while($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC))
			{
				$i++;
				$booking_id = $rlt1['id'];
				$rlt2['S.No'] = $i;
				$rlt2['Booking ID'] = $rlt1['reference_no'];
				$rlt2['City'] = $rlt1['city'];
				$rlt2['State'] = $rlt1['state_name'];
				$rlt2['Center Name'] = $rlt1['location_name'];
				$rlt2['Center Address'] = $rlt1['location_address'];
				$rlt2['Assessment Code'] = $rlt1['assessment_code'];
				$rlt2['Contact Name'] = $rlt1['contact_name'];
				$rlt2['Contact Number'] = $rlt1['contact_no'];
				$rlt2['Email ID'] = $rlt1['contact_email'];
				$rlt2['Delivery Date'] = taxivaxi_date($rlt1['delivery_date'],FALSE);
				$rlt2['Meal Type'] = $rlt1['meal_type'];
				$rlt2['Quantity'] = $rlt1['quantity'];
				$rlt2['Company Per Unit Price'] = $rlt1['company_per_unit_price'];
				$rlt2['Company Price'] = $rlt1['company_per_unit_price'] * $rlt1['quantity'];
				
				if($user_type == 'taxivaxi')
				{
					$rlt2['Vendor Name'] = $rlt1['vendor_name'];
					$rlt2['Vendor Contact'] = $rlt1['vendor_contact'];
					$rlt2['Vendor Per Unit Price'] = $rlt1['vendor_per_unit_price'];
					$rlt2['Vendor_Price'] = $rlt1['vendor_per_unit_price'] * $rlt1['quantity'];
					$rlt2['Delivery Charges'] = $rlt1['delivery_fee'];
					if($rlt1['vendor_gst_id'])
						$rlt2['GST'] = $rlt1['vendor_per_unit_price'] * $rlt1['quantity'] * 0.05;
					else
						$rlt2['GST'] = '0';
					$rlt2['Vendor Booking ID'] = $rlt1['vendor_booking_reference_no'];
				}
				
				array_push($result, $rlt2);	
			}

			try
			{
				if (count($result) > 0) {

                    $res = generateCSVResponse($taxivaxi_admin_id,$result,$download_from_date,$todate,'meal_booking');
    
                    $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '$res' WHERE id = '$inserted_id'");
    
                    $response = array(
                        'success' => "1",
                        'message' => "Report Generated Successfully"
                    );
                    $this->response($this->json($response), 200);
    
                    
                } else {
                    $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
                    $response = array(
                        'success' => "0",
                        'error' => "1",
                        'message' => 'No Result Found'
                    );
                    $this->response($this->json($response), 200);
                }
			}
			catch (Exception $e)
			{
                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$inserted_id'");
				$response = array('success' => "0", 'error' => $e->getMessage());
				$this->response($this->json($response),200);
			}
	}

    private function getTaxiVaxiVisaBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        $report = $this->_request['report'];


        $usage_type = $this->_request['usage_type'];
        $from_date = $this->_request['download_from_date'];
        $to_date = $this->_request['download_to_date'];
        $date_type = $this->_request['filter_by'];

        $company_id = $this->_request['booking_company_id'];

        $todate = $this->_request['download_to_date'];
        $subject = "Visa Booking Report From {$from_date} to {$to_date}";
        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
        VALUES ('$taxivaxi_admin_id','$subject','$from_date','$to_date', 'Report is Being Downloaded')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }

        
        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }
        try {
            $query = "SELECT b.*, g.group_name, a.corporate_name,visa_type_details.visa_type as purposeoftravel,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `created_by_name`
                                from visa_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.created_by = tb.id
                                left join visa_type_details on b.purpose_of_travel = visa_type_details.id
                                WHERE 1";

            if ($date_type == "booking_date") {
                $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
            } 

           
            if ($company_id != 'all') {
                $query .= " and b.admin_id = '$company_id'";
            }

            if ($usage_type != 'all') 
            {
                if($usage_type == 'Others')
                    $query.= " and b.usage_type NOT IN ('Visa Services','Travel Insurance')";
                $query .= " and b.usage_type = '$usage_type'";
            }

            $query .= " order by b.id asc";

            // $response = array('success' => "0", 'error' => $query);
            // $this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['reference_no'];
                    $rlt2['Company Name'] = $rlt['corporate_name'];
                    $booking_id = $rlt['id'];
                    $rlt2['Booking Date'] = $this->safeDate(explode(' ', $rlt['booking_datetime'])[0]);
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Cancelled Email'] = $rlt['cancelled_email'];
                    $rlt2['Travel Request Code'] = $rlt['tr_no'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Usage Type'] = $rlt['usage_type'];
                    $rlt2['Resident Country'] = $rlt['resident_country'];
                    $rlt2['Visa Country'] = $rlt['visa_country'];
                    $rlt2['Type Of Entry'] = $rlt['type_of_entry'];
                    $rlt2['Duration Of Stay'] = $rlt['duration_of_stay'];
                    $rlt2['Visa/Embassy Charges'] = $rlt['visa_charges'];
                    $rlt2['Service Charges'] = $rlt['service_fees'];
                    $rlt2['GST'] = $rlt['GST'];
                    $rlt2['Vendor Charges'] = $rlt['vendor_charges'];
                    $rlt2['Total'] = $rlt['total_payable'];
                    $rlt2['Purpose of Travel'] = $rlt['purposeoftravel'];
                    $rlt2['SPOC Name'] = $rlt['spoc_name'];
                    $rlt2['No. Of Employees'] = $rlt['no_of_employees'];
                    $rlt2['Employees'] = '';
                    $rlt2['No. Of Family Members'] = $rlt['no_of_fam_members'];
                    $rlt2['Family Memebers'] = '';
                    $rlt2['Created By'] = $rlt['created_by_name'];
                    $rlt2['Status'] = $rlt['status'];
                    $rlt2['Remarks'] = $rlt['remarks'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    $rlt2['Agent Name'] = $rlt['case_handled_by'];
                    $rlt2['Agent Team'] = $rlt['case_team'];
                    $rlt2['Vendor Name'] = $rlt['case_team_option'];
                    $rlt2['Comments'] = $rlt['case_team_option_comments'];
                    $rlt2['Invoice Status'] = $rlt['invoice_status'];
                    $rlt2['Invoice Comment'] = $rlt['invoice_status_comment'];
                    $rlt2['Payment Status'] = $rlt['payment_status'];
                    $rlt2['Payment Comment'] = $rlt['payment_status_comment'];
                    $rlt2['Under Process Date'] = $rlt['under_process_datetime'];
                    $rlt2['Pending Application Date'] = $rlt['pending_application_datetime'];
                    $rlt2['Approved Date'] = $rlt['approved_datetime'];
                    $rlt2['Rejected Date'] = $rlt['rejected_datetime'];
                    $rlt2['Document Required Date'] = $rlt['doument_required_datetime'];
                    $rlt2['Application Withdrawal Process Date'] = $rlt['application_withdrawal_datetime'];
                    $rlt2['Interview Required Date'] = $rlt['interview_required_datetime'];

                    $passenger_names = '';
                    $passenger_ids = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid,p.designation from people_visa_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        if($rlt3['designation']){
                            $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
                        }else{
                            $passenger_names .= $rlt3['people_name'] . ", ";
                        }
                        $passenger_ids .= $rlt3['people_cid'] . ", ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Employees'] = $passenger_names;
                    //$rlt2['Passenger IDs'] = rtrim($passenger_ids, ", ");


                    $fam_member_names = '';
                    $fam_member_ids = '';
                    $sql4 = mysqli_query($this->db, "SELECT vbfm.member_name, vbfm.id from visa_booking_family_details `vbfm` where vbfm.booking_id = '$booking_id'");

                    while ($rlt4 = mysqli_fetch_array($sql4, MYSQLI_ASSOC)) {
                        $fam_member_names .= $rlt4['member_name'] . ", ";
                        $fam_member_ids .= $rlt4['id'] . ", ";
                    }

                    $fam_member_names = rtrim($fam_member_names, ", ");
                    $rlt2['Family Memebers'] = $fam_member_names;
                    $rlt2['Bill Id'] = $rlt['offline_bill_id'];
                    $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_ids'];
                    $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_ids'];
                    array_push($result, $rlt2);
                    
                }
                if (count($result) > 0) {

                    $res = generateCSVResponse($taxivaxi_admin_id,$result,$from_date,$todate,'visa_booking');
    
                    $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '$res' WHERE id = '$inserted_id'");
    
                    $response = array(
                        'success' => "1",
                        'message' => "Report Generated Successfully"
                    );
                    $this->response($this->json($response), 200);
    
                    
                } else {
                    $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
                    $response = array(
                        'success' => "0",
                        'error' => "1",
                        'message' => 'No Result Found'
                    );
                    $this->response($this->json($response), 200);
                }

                
            } else {
                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
                    $response = array(
                        'success' => "0",
                        'error' => "1",
                        'message' => 'No Result Found'
                    );
                    $this->response($this->json($response), 200);
            }
        } catch (Exception $e) 
        {
            $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$inserted_id'");
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getTaxiVaxiBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_type = $this->_request['booking_type'];
        $filter_by = $this->_request['filter_by'];
        $download_from_date = $this->_request['download_from_date'];
        $download_to_date = $this->_request['download_to_date'];
        $download_to_date .= " 23:59:59";
        $booking_company_id = $this->_request['booking_company_id'];
        $booking_status = $this->_request['booking_status'];
        $invoice_id = $this->_request['invoice_id'];
        $to_date = $this->_request['download_to_date'];

        $query = "SELECT a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`,b.assessment_city, b.id, b.driver_name,
                b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, 
                b.operator_package, b.external_reference_no,
		b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,
                r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,
                b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, 
                b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,
                b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
		g.group_name,sg.subgroup_name,u.user_name,u.user_cid,
		i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,
                i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,
                i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc,
                bill.bill_reference_no, DATE(bill.created_at) `bill_date`,os.recorded_base_package, os.recorded_extra_kms_charge, 
                os.recorded_extra_hours_charge, os.recorded_driver_allowance, os.recorded_fuel_charge, os.bill_amount, 
                os.system_operator_amount, os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2,   
                os.bill_number, os.igst, os.cgst, os.sgst, os.basic_service_tax, os.kkc, os.sbc, os.tds, os.operator_bill_date, 
                o.gst_id, i.created,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
		from user_bookings `ub`
		left join bookings `b` on ub.booking_id = b.id
		left join cities `c` on b.city_id = c.id
		left join taxi_types `tt` on b.taxi_type_id = tt.id
		left join rates `r` on b.rate_id = r.id
		left join users `u` on u.id = ub.user_id
		left join subgroups `sg` on b.subgroup_id = sg.id
		left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
		left join `groups` `g` on b.group_id = g.id
		left join group_authenticater `ga` on g.authenticater_id = ga.id
		left join invoice `i` on i.booking_id = b.id
		left join bills `bill` on i.bill_id = bill.id
		left join operator_self_invoices `os` on os.booking_id = b.id 
		left join operators `o` on b.operator_id = o.id
		LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
		left join admins `a` on b.admin_id = a.id where 1 and b.is_deleted = 0  ";

        $booking_category = "";
        $today = date('Y-m-d');
        try {
            if (empty($invoice_id)) 
            {
                switch ($booking_status) {
                    case '1': // Active (Unassigned)
                        {
                            $query .= "AND b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";
                            $booking_category = "Active Unassigned";
                            break;
                        }
                    case '3': // Archived Assigned
                        {
                            $query .= "AND b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime ";
                            $booking_category = "Archived Assigned";
                            break;
                        }
                    case '5': // Archived Unassigned
                        {
                            $query .= "AND b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime  ";
                            $booking_category = "Archived Unassigned";
                            break;
                        }
                    case '4': // Cancelled / Rejected
                        {
                            $query .= "AND (b.status_user = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2) ";
                            $booking_category = "Cancelled";
                            break;
                        }
                    case '2': // Active (Assigned)
                        {
                            $query .= "AND b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";
                            $booking_category = "Active Assigned";
                            break;
                        }
                    case 'operator_issue':
                        {
                            $query .= "AND b.has_operator_issue = 1 ";
                            $booking_category = "Operator Issue";
                            break;
                        }
                    case '6':
                        {
                            $query .= "AND b.has_operator_issue = 1 ";
                            $booking_category = "";
                            break;
                        }
                    case 'today':
                        {
                            $query .= "AND b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.pickup_datetime like '%$today%' ";
                            $booking_category = "Today";
                            break;
                        }
                    case '0':
                        {
                            $query .= "AND b.status_user = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.pickup_datetime like '%$today%' ";
                            $booking_category = "";
                            break;
                        }
                    case 'upcoming':
                        {
                            $query .= "AND DATE_SUB(NOW(), INTERVAL 2 HOUR) < b.pickup_datetime ";
                            $booking_category = "Upcoming";
                            break;
                        }
                    case 'all':
                        {
                            $query .= "";
                            $booking_category = "All";
                            break;
                        }
                }
            } 
            else 
            {
                if ($booking_status != 3) // This can be 3 or 7
                {
                    $query .= "AND b.is_invoice = 1 and i.status = $booking_status";
                } else {
                    $query .= "AND b.is_invoice = 1 and (i.status =3 or i.status=7)";
                }
            }

            if ($filter_by == '0') 
            {
                $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";
            } 
            else 
            {
                $query .= " AND b.pickup_datetime between '$download_from_date' and '$download_to_date'";
            }

            if (!empty($booking_company_id)) {
                $query .= " AND b.admin_id = '$booking_company_id'";
            }

            $query .= " group by b.id order by b.id asc";

            $subject = "{$booking_category} Taxi Booking Report from {$download_from_date} to {$to_date}";
            $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
            VALUES ('$admin_id','$subject','$download_from_date','$to_date', 'Report is Being Downloaded')");
    
            if (!mysqli_error($this->db)) {
                $inserted_id = mysqli_insert_id($this->db);
            }

            //$response = array('success'=> "0",'error' => $query);
            //$this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);
            
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $is_invoice = 0;
                    $is_invoice = $rlt['is_invoice'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    //Initialize CSV File with Headers
            
                    $rlt2 = array();
                    $rlt2['Booking ID'] = '';
                    $rlt2['CRN No.'] = '';
                    $rlt2['Billing Entity'] = '';
                    $rlt2['City'] = '';
                    $rlt2['Assessment Code'] = '';
                    $rlt2['Assessment City'] = '';
                    $rlt2['Reason for Booking'] = '';
                    $rlt2['Zone'] = '';
                    $rlt2['Group Name'] = '';
                    $rlt2['Subgroup Name'] = '';
                    $rlt2['SPOC Name'] = '';
                    $rlt2['Passengers'] = '';
                    $rlt2['Booking Date'] = '';
                    $rlt2['Booking Time'] = '';
                    $rlt2['SPOC Status'] = '';
                    $rlt2['Approver Name'] = '';
                    $rlt2['Approved Date'] = '';
                    $rlt2['Approved Time'] = '';
                    $rlt2['Approver Status'] = '';
                    $rlt2['Pickup Location'] = '';
                    $rlt2['Drop Location'] = '';
                    $rlt2['Pickup Date'] = '';
                    $rlt2['Pickup Time'] = '';
                    $rlt2['Drop Date'] = '';
                    $rlt2['Drop Time'] = '';
                    $rlt2['Package Name'] = '';
                    $rlt2['Tour Type'] = '';
                    $rlt2['Vehicle Type'] = '';
                    $rlt2['Driver Name'] = '';
                    $rlt2['Driver Contact'] = '';
                    $rlt2['Taxi Reg No.'] = '';
                    $rlt2['Operator Name'] = '';
                    $rlt2['Operator Package'] = '';
                    $rlt2['No. Of Seats'] = '';
                    $rlt2['TaxiVaxi Status'] = '';
                    $rlt2['Assign Date'] = '';
                    $rlt2['Assign Time'] = '';
                    $rlt2['Rejected By'] = '';
                    $rlt2['Reject Reason'] = '';
                    $rlt2['Reject Date'] = '';
                    $rlt2['Reject Time'] = '';
                    $rlt2['Current Booking Status'] = '';
                    $rlt2['Estimated Amount'] = '';
                    $rlt2['Hours Done'] = '';
                    $rlt2['Allowed Hours'] = '';
                    $rlt2['Extra Hours'] = '';
                    $rlt2['Rate per Hour'] = '';
                    $rlt2['Extra Hour Charge'] = '';
                    $rlt2['Kms Done'] = '';
                    $rlt2['Allowed Kms'] = '';
                    $rlt2['Extra Kms'] = '';
                    $rlt2['Rate Per Km'] = '';
                    $rlt2['Extra Km Charge'] = '';
                    $rlt2['Driver/Night Charge'] = '';
                    $rlt2['Base Price'] = '';
                    $rlt2['Reimbursement Tax'] = '';
                    $rlt2['Extras'] = '';
                    $rlt2['Usage Charge'] = '';
                    $rlt2['Management Fee'] = '';
                    $rlt2['GST'] = '';
                    $rlt2['Sub Total'] = '';
                    $rlt2['Bill ID'] = '';
                    $rlt2['Bill Date'] = '';
                    $rlt2['Operator Data Start'] = "";
                    $rlt2['Recorded Base Package'] = '';
                    $rlt2['Recorded Extra Km Charge'] = '';
                    $rlt2['Recorded Extra Hour Charge'] = '';
                    $rlt2['Recorded Driver Allowance'] = '';
                    $rlt2['Recorded Fuel Charge'] = '';
                    $rlt2['Recorded Bill Amount'] = '';
                    $rlt2['System Bill Amount'] = '';
                    $rlt2['Comment'] = '';
                    $rlt2['Adjustment Amount'] = '';
                    $rlt2['Amount Payable'] = '';
                    $rlt2['Operator Bill Number'] = '';
                    $rlt2['IGST'] = '';
                    $rlt2['CGST'] = '';
                    $rlt2['SGST'] = '';
                    $rlt2['TDS'] = '';
                    $rlt2['Operator Bill Date'] = '';
                    $rlt2['GST ID'] = '';
                    
                    $rlt2['Booking ID'] = $rlt['reference_no'];
                    $rlt2['CRN No.'] = $rlt['external_reference_no'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    $rlt2['City'] = '';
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
                    $rlt2['SPOC Status'] = '';
                    $rlt2['Approver Name'] = '';
                    $rlt2['Approved Date'] = '';
                    $rlt2['Approved Time'] = '';
                    $rlt2['Approver Status'] = '';
                    $rlt2['Pickup Location'] = '';
                    $rlt2['Drop Location'] = '';
                    $rlt2['Pickup Date'] = '';
                    $rlt2['Pickup Time'] = '';
                    $rlt2['Drop Date'] = '';
                    $rlt2['Drop Time'] = '';
                    $rlt2['Package Name'] = '';
                    $rlt2['Tour Type'] = '';
                    $rlt2['Vehicle Type'] = '';
                    $rlt2['Driver Name'] = $rlt['driver_name'];
                    $rlt2['Driver Contact'] = $rlt['driver_contact'];
                    $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];
                    $rlt2['Operator Name'] = $rlt['operator_name'];
                    $rlt2['Operator Package'] = $rlt['operator_package'];
                    $rlt2['No. Of Seats'] = '';
                    $rlt2['TaxiVaxi Status'] = '';
                    $rlt2['Assign Date'] = '';
                    $rlt2['Assign Time'] = '';
                    $rlt2['Rejected By'] = '';
                    $rlt2['Reject Reason'] = '';
                    $rlt2['Reject Date'] = '';
                    $rlt2['Reject Time'] = '';
                    $rlt2['Current Booking Status'] = '';
                    $rlt2['Estimated Amount'] = '';
                    

                    if ($is_invoice == '1') 
                    {
                        $rlt2['Recorded Base Package'] = $rlt['recorded_base_package'];
                        $rlt2['Recorded Extra Km Charge'] = $rlt['recorded_extra_kms_charge'];
                        $rlt2['Recorded Extra Hour Charge'] = $rlt['recorded_extra_hours_charge'];
                        $rlt2['Recorded Driver Allowance'] = $rlt['recorded_driver_allowance'];
                        $rlt2['Recorded Fuel Charge'] = $rlt['recorded_fuel_charge'];
                        $rlt2['Recorded Bill Amount'] = $rlt['bill_amount'];
                        $rlt2['System Bill Amount'] = $rlt['system_operator_amount'];
                        $rlt2['Comment'] = $rlt['comment_level_2'];
                        $rlt2['Adjustment Amount'] = $rlt['adjustment_level_2'];
                        $rlt2['Amount Payable'] = $rlt['amount_payable_level_2'];
                        $rlt2['Operator Name'] = $rlt['operator_name'];
                        $rlt2['Operator Bill Number'] = $rlt['bill_number'];
                        $rlt2['IGST'] = $rlt['igst'];
                        $rlt2['CGST'] = $rlt['cgst'];
                        $rlt2['SGST'] = $rlt['sgst'];
                        
                        $rlt2['TDS'] = $rlt['tds'];
                        $rlt2['Operator Bill Date'] = $this->safeDate($rlt['operator_bill_date']);
                        $rlt2['GST ID'] = $rlt['gst_id'];
                    }

                    $booking_id = $rlt['id'];

                    $passenger_names = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid,d.name as designation from people_bookings `pb` left join people `p` on pb.people_id = p.id left join designations d on d.id = p.designation where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        if($rlt3['designation']){
                            $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
                        }else{
                            $passenger_names .= $rlt3['people_name'] . ", ";
                        }
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Passengers'] = $passenger_names;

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

                    $rlt2['Booking Date'] = $this->safeDate($booking_date);
                    $rlt2['Booking Time'] = $booking_time;
                    $rlt2['Pickup Date'] = $this->safeDate($pickup_date);
                    $rlt2['Pickup Time'] = $pickup_time;
                    switch ($rlt['status_user']) {
                        case '1':
                            {
                                $rlt2['SPOC Status'] = 'Active';
                                break;
                            }
                        case '2':
                            {
                                $rlt2['SPOC Status'] = 'Cancelled';
                                break;
                            }
                    }

                    if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {
                        $rlt2['Pickup Date'] = $this->safeDate($rlt['pickup_date']);
                        $rlt2['Pickup Time'] = $rlt['pickup_time'];
                        $rlt2['Drop Date'] = $this->safeDate($rlt['drop_date']);
                        $rlt2['Drop Time'] = $rlt['drop_time'];
                    }

                    /*
                     * $rlt2['SPOC Cancel Date'] = "";
                     * $rlt2['SPOC Cancel Time'] = "";
                     * if($user_cancel_datetime)
                     * {
                     * $rlt2['SPOC Cancel Date'] = explode(' ',$user_cancel_datetime)[0];
                     * $rlt2['SPOC Cancel Time'] = explode(' ',$user_cancel_datetime)[1];
                     * }
                     */

                    if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
                        $rlt2['Approver Status'] = 'No Action';
                    }
                    if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
                        $rlt2['Approver Status'] = 'Approved';
                        if ($rlt['status_auth1'] == '1')
                            $rlt2['Approver Name'] = $rlt['approver1_name'];
                        else
                            $rlt2['Approver Name'] = $rlt['approver2_name'];
                    }
                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
                        $rlt2['Approver Status'] = 'Cancelled';
                    }

                    if ($approved_datetime) {
                        $rlt2['Approved Date'] = $this->safeDate(explode(' ', $approved_datetime)[0]);
                        $rlt2['Approved Time'] = explode(' ', $approved_datetime)[1];
                    }

                    if ($rejected_datetime) {
                        $rlt2['Reject Date'] = $this->safeDate(explode(' ', $rejected_datetime)[0]);
                        $rlt2['Reject Time'] = explode(' ', $rejected_datetime)[1];
                    }
                    switch ($rlt['status_auth_taxivaxi']) {
                        case '0':
                            {
                                $rlt2['TaxiVaxi Status'] = 'No Action';
                                break;
                            }
                        case '1':
                            {
                                $rlt2['TaxiVaxi Status'] = 'Accepted';
                                break;
                            }
                        case '2':
                            {
                                $rlt2['TaxiVaxi Status'] = 'Cancelled';
                                break;
                            }
                        case '3':
                            {
                                $rlt2['TaxiVaxi Status'] = 'Assigned';
                                break;
                            }
                    }

                    if ($assign_datetime) {
                        $rlt2['Assign Date'] = $this->safeDate(explode(' ', $assign_datetime)[0]);
                        $rlt2['Assign Time'] = explode(' ', $assign_datetime)[1];
                    }

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {

                        if ($rlt['status_auth1'] == '2')
                            $rlt2['Rejected By'] = $rlt['approver1_name'];
                        else
                            $rlt2['Rejected By'] = $rlt['approver2_name'];

                        $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
                    } elseif ($rlt['status_auth_taxivaxi'] == '2') {
                        $rlt2['Rejected By'] = "TaxiVaxi";
                        $rlt2['Reject Date'] = $this->safeDate(explode(' ', $rlt['tv_accept_reject_date'])[0]);
                        $rlt2['Reject Time'] = explode(' ', $rlt['tv_accept_reject_date'])[1];
                        $rlt2['Reject Reason'] = $rlt['taxivaxi_comment'];
                    }

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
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
                    
                    if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL )
                        $rlt2['Current Booking Status'] = 'Billing Data sent for Verification';
                    if($rlt['bill_status']==1)
                        $rlt2['Current Booking Status'] = 'Billing Data Verified';
                    if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
                        $rlt2['Current Booking Status'] = 'Billed';

                    $rlt2['Zone'] = $rlt['zone_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    if ($is_invoice == '1') {
                        if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                            $rlt2['Hours Done'] = $rlt['hours_done'];
                            $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                            $rlt2['Extra Hours'] = $rlt['extra_hours'];
                            $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                            $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                            $rlt2['Kms Done'] = $rlt['kms_done'];
                            $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                            $rlt2['Extra Kms'] = $rlt['extra_kms'];
                            $rlt2['Rate Per Km'] = $rlt['km_rate'];
                            $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                            $rlt2['Driver/Night Charge'] = $rlt['driver'];
                            $rlt2['Base Price'] = $rlt['base_rate'];
                            $rlt2['Reimbursement Tax'] = $rlt['tax'];
                            $rlt2['Extras'] = $rlt['extras'];
                        }
                        $rlt2['Usage Charge'] = $rlt['total'];
                        $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                        $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                        $rlt2['Sub Total'] = $rlt['sub_total'];

                        $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                        $rlt2['Bill Date'] = $rlt['bill_date'];
                    }

                    $rlt2['Estimated Amount'] = '';
                    

                    if ($rlt['tour_type'] == '0' || $rlt['status_user'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_auth_taxivaxi'] == '2' || $rlt['is_invoice'] == '1')
                        $rlt2['Estimated Amount'] = '';
                    else
                        $rlt2['Estimated Amount'] = ($rlt['rate_base_rate'] + $rlt['rate_night_rate']) * 1.18;
                   
                    array_push($result, $rlt2);
                    
                }
                
                $res = generateCSVResponse($admin_id,$result,$download_from_date,$to_date,'taxi_booking');

                $sql2 = mysqli_query($this->db, "update reports set generate_csv = '$res' where id = '$inserted_id'");


                $response = array(
                    'success' => "1",
                    'message' => "Report Generated Successfully"
                );
                $this->response($this->json($response), 200);

            } 
            else 
            {
                $sql2 = mysqli_query($this->db, "update reports set status = 'No Result Found' where id = '$inserted_id'");
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $sql2 = mysqli_query($this->db, "update reports set status = 'Error' where id = '$inserted_id'");
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getReportDateFormat($str_date)
    {
        if (is_null($str_date) || $str_date === '') 
            return "NA";
        else
        {
            if($str_date === '0000-00-00' || $str_date === '1970-01-01')
                return "NA";
            else
                return date('Y-m-d', strtotime($str_date));
        }
    }
    
    
    // private function getBillingReportDemo()
    // {
        
    //     $token_id = $this->_request['access_token'];
    //     $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
       
    //     $services_billed_arrays = $this->_request['services_billed'];
        
    //     $admin_id = $this->_request['company_id'];
    //     $from_date = $this->_request['from_date'];
    //     $to_date = $this->_request['to_date'];
    //     $filter_status_type = $this->_request['filter_status_type'];
        
    //     $date_type = $this->_request['date_type'];
        
    //     if ($to_date) {
    //         $to_date = $to_date . " 23:59:59";
    //     }


    //     $todate = $this->_request['to_date'];
    //     $subject = "Billing Report From {$from_date} to {$todate}";
        
    //     $from_date_obj = new DateTime($from_date);
    //     $to_date_obj = new DateTime($to_date);
        
    //     // Format the dates to the desired format
    //     $formatted_from_date = $from_date_obj->format('d M Y');
    //     $formatted_to_date = $to_date_obj->format('d M Y');
        
    //     $dashboard_heading = "Billing Period {$formatted_from_date} to {$formatted_to_date}";

    //     $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
    //     VALUES ('$taxivaxi_admin_id','$subject','$from_date','$to_date', 'Report is Being Downloaded')");

    //     if (!mysqli_error($this->db)) {
    //         $inserted_id = mysqli_insert_id($this->db);
    //     }
       

    //     try {
            
        
    //         // $result = array();
            
    //         $result = ['Flight' => [], 'Hotel' => [],'Train' => [],'Bus' => [],'Cab' => [],'Total' => []];
    //         $total=array();
            
    //         $query = "SELECT corporate_name from admins where id='$admin_id'";
    //         $sql = mysqli_query($this->db, $query);
    //         $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //         $total['Billing Entity'] = $rlt['corporate_name'];
            
    //         $is_kama_client = ($admin_id == '56');

    //         if ($is_kama_client) {
    //             $result = array(
    //                 'Kama Billing' => array()
    //             );
    //         }
               
    //         foreach($services_billed_arrays as $services_billed_array){
               
    //             if($services_billed_array == '1'){
    //                 $query = "SELECT b.admin_id,b.id,ta.username as created_by,tc.username as assign_by,tar.username `rejected_by`,b.assessment_city, b.tr_no, b.portal_used, b.booking_email,b.cancelled_email,
    //                 b.reference_no as booking_id, b.reason_of_booking, b.from_city, b.to_city, b.usage_type,
    //                 b.trip_type, b.seat_type, b.flight_type, b.booking_datetime, b.assessment_code, 
    //                 b.status `booking_status`, b.no_of_stops, b.departure_datetime_taxivaxi, b.preferred_flight, 
    //                 b.is_invoice, b.no_of_seats, b.status_spoc,b.status_approver,b.status_auth_taxivaxi, 
    //                 b.auth_accept_time, b.auth_reject_time, b.spoc_cancel_date, b.taxivaxi_accept_time, 
    //                 b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.departure_date, b.return_date, 
    //                 b.flight_name, b.flight_number, b.pnr_number, b.ticket_number, g.group_name, g.zone_name,
    //                 sg.subgroup_name, u.user_name, u.user_cid, i.total, i.is_cancelled `is_invoice_cancelled`, 
    //                 i.cancellation_charge, i.tax, i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, 
    //                 i.sub_total, i.is_auto_cleared_by_spoc, i.meal_price, i.total_ex_tax_fees, i.tax_and_fees, 
    //                 i.gst_k3, i.paid_by_taxivaxi,i.cancellation_paid_by_taxivaxi, bill.bill_reference_no, 
    //                 DATE(bill.created_at) `bill_date`, fcp.date_change_charges, fcp.seat_charges, 
    //                 fcp.meal_charges, fcp.extra_baggage_charges, fcp.fast_forward_charges, fcp.vip_service_charges, 
    //                 fc.date_change_charges `cancel_date_change_charges`,fc.seat_charges `cancel_seat_charges`, 
    //                 fc.meal_charges `cancel_meal_charges`, fc.extra_baggage_charges `cancel_extra_baggage_charges`, 
    //                 fc.fast_forward_charges `cancel_fast_forward_charges`, fc.vip_service_charges `cancel_vip_service_charges`, 
    //                 a.corporate_name, b.billing_entity,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason` ,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
    //                 ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,
    //                 IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason
    //                 FROM flight_bookings `b`
    //                 INNER JOIN admins `a` ON b.admin_id = a.id 
    //                 left join users `u` on u.id = b.user_id
    //                 left join `groups` `g` on b.group_id = g.id
    //                 left join group_authenticater `ga` on ga.id = g.authenticater_id
    //                 left join subgroups `sg` on b.subgroup_id = sg.id
    //                 left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
    //                 left join flight_invoice i on i.booking_id = b.id
    //                 left join bills `bill` on i.bill_id = bill.id
    //                 left join flight_charges_paid_by_taxivaxi `fcp` on fcp.booking_id=b.id
    //                 left join flight_cancellation_paid_by_taxivaxi `fc` on fc.booking_id=b.id
    //                 left join taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
    //                 left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
    //                 left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
    //                 LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
    //                 LEFT JOIN (
    //                     SELECT review_log.*
    //                     FROM booking_review_acknowledgements review_log
    //                     INNER JOIN (
    //                         SELECT service_type, booking_id, MAX(id) AS latest_id
    //                         FROM booking_review_acknowledgements
    //                         GROUP BY service_type, booking_id
    //                     ) latest_review
    //                         ON latest_review.latest_id = review_log.id
    //                 ) review
    //                     ON review.service_type = 'flight'
    //                     AND review.booking_id = b.id
    //                 where 1 and i.status NOT IN (8) and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date' ";

    //                 if ($admin_id != 'all') {
    //                     $query .= " and b.admin_id = '$admin_id'";
    //                 }
                    
    //                 $query .= " group by b.id order by b.id asc";
                    
    //                 // var_dump($query);die;
    //                 $sql = mysqli_query($this->db, $query);
                    
    //                 $totalSubTotal = 0;
    //                 if (mysqli_num_rows($sql) > 0) {
    //                     $i =0;
    //                     while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                             $i++;
                                
    //                             $rlt2 = $this->getbillingdataflight($rlt, $i);
                                
    //                             if ($is_kama_client) {
    //                                 $rlt2 = $this->getbillingdatakamaflight($rlt, $i);
                                    
    //                             }
                                
    //                             // var_dump($rlt2);die;
                                
    //                             if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                                 $totalSubTotal += $rlt2['Sub Total'];
    //                                 $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
    //                             }elseif($filter_status_type=='Booking Pending for Billing'){
    //                                 if($rlt2['Booking Status']!='Billed' && $rlt2['Booking Status']!='Billing Data Verified'){
    //                                     $totalSubTotal += $rlt2['Sub Total'];
    //                                     $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
    //                                 }
    //                             }else{
    //                                 if($filter_status_type==$rlt2['Booking Status']){
    //                                     $totalSubTotal += $rlt2['Sub Total'];
    //                                     $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
    //                                 }
                                        
    //                             }
    //                     }
                        
    //                 }
                    
                    
    //                 $lastRow = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type' => '',
    //                     'Travel Type' => '',
    //                     'From City' => '',
    //                     'To City' => '',
    //                     'Departure Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Train/ Flight/ Bus Name' => '',
    //                     'Train/ Flight/ Bus No' => '',
    //                     'Seat Type' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'Ticket Price' => '',
    //                     'Cancellation Charge' => '',
    //                     'Management Fee' => '',
    //                     'GST (@ 18%)' => '',
    //                     'Sub Total' => $totalSubTotal  
    //                 );
                    
                    
                
    //                 if (!$is_kama_client) {
    //                     array_push($result['Flight'], $lastRow);
    //                 }
    //                 $total['Flight Count'] = $i;
    //                 $total['Flight Charges'] = $totalSubTotal;

                    
    //             }else if($services_billed_array == '4'){
                    
    //                 $query = "SELECT b.admin_id,b.id,taa.username `assigned_by`,tar.username `rejected_by`,b.hotel_type, b.booking_email,b.cancelled_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.city, b.tba_update_date, b.taxivaxi_assign_time, "
    //                 . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type, "
    //                 . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "
    //                 . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "
    //                 . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "
    //                 . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, DATE(i.created) `invoice_created`, i.seller_voucher, i.hotel_voucher, i.commission_earned, i.sub_total, "
    //                 . "bills.bill_reference_no, DATE(bills.created_at) `bill_date`, b.billing_entity, a.corporate_name, "
    //                 . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, "
    //                 . "b.status `booking_status`, tac.username `created_by`, b.is_prepaid_booking, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
    //                 . "FROM hotel_bookings `b` "
    //                 . "INNER JOIN admins `a` ON b.admin_id = a.id "
    //                 . "LEFT JOIN hotel_invoice `i` on b.id = i.booking_id "
    //                 . "LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id "
    //                 . "LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id "
    //                 . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
    //                 . "INNER JOIN users `u` on b.user_id = u.id "
    //                 . "LEFT JOIN bills on bills.id = i.bill_id 
    //                     LEFT JOIN tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
    //                     LEFT JOIN proforma_invoices `pi` ON pi.id = i.pi_id 
    //                     LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
    //                     LEFT JOIN (
    //                     SELECT review_log.*
    //                     FROM booking_review_acknowledgements review_log
    //                     INNER JOIN (
    //                         SELECT service_type, booking_id, MAX(id) AS latest_id
    //                         FROM booking_review_acknowledgements
    //                         GROUP BY service_type, booking_id
    //                     ) latest_review
    //                         ON latest_review.latest_id = review_log.id
    //                 ) review
    //                     ON review.service_type = 'hotel'
    //                     AND review.booking_id = b.id "
    //                 . "WHERE i.status NOT IN (8) and b.is_assign = 1 AND b.arrival_datetime between '$from_date' and '$to_date'";
                
    //                 if ($admin_id != 'all') {
    //                     $query .= " AND b.admin_id = '$admin_id'";
    //                 }
                
    //                 $query .= " group by b.id ORDER BY b.id";
    //                 $sql = mysqli_query($this->db, $query);
    //                 $i = 0;
    //                 $totalSubTotal=0;
    //                 while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                     $i++;
                        
                        
                        
    //                     $rlt3 = $this->getbillingdatahotel($rlt, $i);
                        
    //                     if ($is_kama_client) {
    //                         $rlt3 = $this->getbillingdatakamahotel($rlt, $i);
    //                     }
                        
    //                     if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                         $totalSubTotal +=$rlt3['Sub Total'];
    //                         $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
    //                     }elseif($filter_status_type=='Booking Pending for Billing'){
    //                         if($rlt3['Booking Status']!='Billed' && $rlt3['Booking Status']!='Billing Data Verified'){
    //                             $totalSubTotal +=$rlt3['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
    //                         }
    //                     }else{
    //                         if($filter_status_type==$rlt3['Booking Status']){
    //                             $totalSubTotal +=$rlt3['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
    //                         }
    //                     }
                        
                        
    //                 }  
                    
    //                 $lastRow2 = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type' => '',
    //                     'Travel Type' => '',
    //                     'City' => '',
    //                     'Check IN Date' => '',
    //                     'Check-Out Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Hotel Name' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'No. of Nights' => '',
    //                     'Per Night Price' => '',
    //                     'Total Room Price' => '',
    //                     'Tax On Room Price' => '',
    //                     'Cancellation Charge' => '',
    //                     'Management Fee' => '',
    //                     'GST (@ 18%)' => '',
    //                     'Sub Total' => $totalSubTotal  
    //                 );
                
    //                 if (!$is_kama_client) {
    //                     array_push($result['Hotel'], $lastRow2);
    //                 }
    //                 $total['Hotel Count'] = $i;
    //                 $total['Hotel Charges'] = $totalSubTotal;
    //             }else if($services_billed_array == '2'){
                    
    //                 $query = "SELECT b.admin_id,b.id,ta.username `assigned_by`,tar.username `rejected_by`,b.reference_no, b.from_city, b.to_city, b.pickup_datetime_taxivaxi, b.no_of_seats, "
    //                         . "b.boarding_point_taxivaxi, b.booking_datetime, b.train_number, b.train_name,b.taxivaxi_assign_time, "
    //                         . "b.pnr_number, b.coach_type_allocated, b.quota, b.tr_no, b.assessment_code, u.user_name, "
    //                         . "i.vendor_gst_id,i.status as train_invoice_status, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,"
    //                         . "i.total_ex_tax, i.total_ex_surcharge, i.surcharge, i.total, i.taxivaxi_charge, "
    //                         . "i.taxivaxi_tax_charge, i.sub_total, i.created `invoice_created`, i.is_cancelled, "
    //                         . "i.cancellation_charge, b.billing_entity, a.corporate_name, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
    //                         . "from train_bookings `b` "
    //                         . "INNER JOIN admins `a` ON b.admin_id = a.id "
    //                         . "inner join users `u` on b.user_id = u.id "
    //                         . "left join taxivaxi_admins `ta` on b.last_assign_by = ta.id "
    //                         . "left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
    //                         . "inner join train_invoice `i` on b.invoice_id = i.id 
    //                             left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
    //                             left join proforma_invoices `pi` ON pi.id = i.pi_id
    //                             LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
    //                             LEFT JOIN (
    //                             SELECT review_log.*
    //                             FROM booking_review_acknowledgements review_log
    //                             INNER JOIN (
    //                                 SELECT service_type, booking_id, MAX(id) AS latest_id
    //                                 FROM booking_review_acknowledgements
    //                                 GROUP BY service_type, booking_id
    //                             ) latest_review
    //                                 ON latest_review.latest_id = review_log.id
    //                         ) review
    //                             ON review.service_type = 'train'
    //                             AND review.booking_id = b.id "
    //                         . "where 1 and i.status NOT IN (8) and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date' ";
            
    //                 if ($admin_id != 'all') {
    //                     $query .= " and b.admin_id = '$admin_id'";
    //                 }
    //                 $query .= " group by b.id ORDER BY b.id";
                    
    //                 // $response = array(
    //                 //     'success' => "1",
    //                 //     'message' => $query
    //                 // );
    //                 // $this->response($this->json($response), 200);
            
    //                 $sql = mysqli_query($this->db, $query);
    //                 $i=0;
    //                 $totalSubTotal=0;
    //                 while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                     $i++;
                        
    //                     $rlt4 = $this->getbillingdatatrain($rlt, $i);
                        
    //                     if ($is_kama_client) {
    //                         $rlt4 = $this->getbillingdatakamatrain($rlt, $i);
    //                     }
                            
    //                     if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                         $totalSubTotal +=$rlt4['Sub Total'];
    //                         // array_push($result['Train'], $rlt4);
    //                         $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
    //                     }elseif($filter_status_type=='Booking Pending for Billing'){
    //                         if($rlt4['Booking Status']!='Billed' && $rlt4['Booking Status']!='Billing Data Verified'){
    //                             $totalSubTotal +=$rlt4['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
    //                             // array_push($result['Train'], $rlt4); 
    //                         }
    //                     }else{
    //                         if($filter_status_type==$rlt4['Booking Status']){
    //                             $totalSubTotal +=$rlt4['Sub Total'];
    //                             // array_push($result['Train'], $rlt4);
    //                             $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
    //                         }
    //                     }
                        
                        
                        
    //                 } 
                    
    //                 $lastRow3 = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type' => '',
    //                     'Travel Type' => '',
    //                     'From City' => '',
    //                     'To City' => '',
    //                     'Departure Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Train/ Flight/ Bus Name' => '',
    //                     'Quota Used' => '',
    //                     'Seat Type' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'Total Price' => '',
    //                     'Cancellation Charge' => '',
    //                     'Management Fee' => '',
    //                     'GST (@ 18%)' => '',
    //                     'Sub Total' => $totalSubTotal  
    //                 );
                
    //                 if (!$is_kama_client) {
    //                     array_push($result['Train'], $lastRow3);
    //                 }
                    
                    
    //                 $total['Train Count'] = $i;
    //                 $total['Train Charges'] = $totalSubTotal;
    //             }
    //             else if($services_billed_array == '3'){
                    
    //                 $query = "SELECT b.admin_id,b.id, b.reference_no,ta.username as assigned_by,tar.username `rejected_by`, b.pickup_city, b.drop_city, b.booking_datetime, "
    //                         . "b.pickup_datetime_taxivaxi, b.boarding_point_taxivaxi, b.portal_used, b.operator_name,b.taxivaxi_assign_time, "
    //                         . "b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.no_of_seats,  "
    //                         . "b.assessment_code, u.user_name, i.vendor_gst_id, "
    //                         . "i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, "
    //                         . "i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, "
    //                         . "i.operator_commission, i.operator_commission_is_percent, i.created `invoice_created`,"
    //                         . "i.is_cancelled, i.cancellation_charge, a.corporate_name, b.billing_entity, "
    //                         . "bills.bill_reference_no, bills.created_at `bill_date`, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
    //                         . "FROM bus_bookings `b` "
    //                         . "INNER JOIN admins `a` ON b.admin_id = a.id "
    //                         . "INNER JOIN users `u` on u.id = b.user_id "
    //                         . "LEFT JOIN bus_invoice `i` on b.invoice_id = i.id 
    //                             left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
    //                             left join proforma_invoices `pi` ON pi.id = i.pi_id "
    //                         . "LEFT JOIN bills ON bills.id = i.bill_id "
    //                         . "LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id "
    //                         . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
    //                         LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
    //                         LEFT JOIN (
    //                     SELECT review_log.*
    //                     FROM booking_review_acknowledgements review_log
    //                     INNER JOIN (
    //                         SELECT service_type, booking_id, MAX(id) AS latest_id
    //                         FROM booking_review_acknowledgements
    //                         GROUP BY service_type, booking_id
    //                     ) latest_review
    //                         ON latest_review.latest_id = review_log.id
    //                 ) review
    //                     ON review.service_type = 'bus'
    //                     AND review.booking_id = b.id "
    //                         . "WHERE i.status NOT IN (8) and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date'";
            
    //                 if ($admin_id != 'all') {
    //                     $query .= " and b.admin_id = '$admin_id'";
    //                 }
    //                 $query .= " group by b.id ORDER BY b.id";
                    
    //                 $sql = mysqli_query($this->db, $query);
    //                 $i=0;
    //                 $totalSubTotal=0;
    //                 while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                     $i++;
                        
    //                     $rlt5 = $this->getbillingdatabus($rlt, $i);
                        
    //                     if ($is_kama_client) {
    //                         $rlt5 = $this->getbillingdatakamabus($rlt, $i);
    //                     }

    //                     if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                         $totalSubTotal +=$rlt5['Sub Total'];
    //                         $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
    //                     }elseif($filter_status_type=='Booking Pending for Billing'){
    //                         if($rlt5['Booking Status']!='Billed' && $rlt5['Booking Status']!='Billing Data Verified'){
    //                             $totalSubTotal +=$rlt5['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
    //                         }
    //                     }else{
    //                         if($filter_status_type==$rlt5['Booking Status']){
    //                             $totalSubTotal +=$rlt5['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
    //                         }
    //                     }
                        
    //                 }  
                    
    //                 $lastRow4 = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type' => '',
    //                     'Travel Type' => '',
    //                     'From City' => '',
    //                     'To City' => '',
    //                     'Departure Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'Train/ Flight/ Bus Name' => '',
    //                     'Train/ Flight/ Bus No' => '',
    //                     'Seat Type' => '',
    //                     'Ticket Price' => '',
    //                     'Cancellation Charge' => '',
    //                     'Management Fee' => '',
    //                     'GST (@ 18%)' => '',
    //                     'Sub Total' => $totalSubTotal  
    //                 );
                
    //                 if (!$is_kama_client) {
    //                     array_push($result['Bus'], $lastRow4);
    //                 }
                    
    //                 $total['Bus Count'] = $i;
                    
    //                 $total['Bus Charges'] = $totalSubTotal;
    //             }
    //             else if($services_billed_array == '5'){
                    
    //               $query = "SELECT b.admin_id,b.assessment_city, b.id, b.booking_email,b.cancelled_email, b.booking_type, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, 
    //         			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
    //         			g.group_name,sg.subgroup_name,u.user_name,u.user_cid, i.status, b.extra_driver_allowance, a.corporate_name,
    //         			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,
    //                                 i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,
    //                                 i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,
    //                                 i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
    //                                 i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`, 
    //                                 DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`,
    //                                  oi.total_ex_tax `vendor_total_ex_tax`, oi.extras `vendor_extras`, oi.tax `vendor_tax`, 
    //                     tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`, s.name `state_name`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,
    //                     IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason
    //         			from user_bookings `ub`
    //         			inner join bookings `b` on ub.booking_id = b.id
    //                     inner join admins `a` on a.id = b.admin_id
    //         			left join cities `c` on c.id = b.city_id  
    //                     left join states `s` on s.id = c.state_id
    //         			left join taxi_types `tt` on b.taxi_type_id = tt.id
    //         			left join rates `r` on b.rate_id = r.id
    //         			left join users `u` on u.id = ub.user_id
    //         			left join subgroups `sg` on b.subgroup_id = sg.id
    //         			left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
    //         			left join `groups` `g` on b.group_id = g.id
    //         			left join group_authenticater `ga` on g.authenticater_id = ga.id 
    //                     left join invoice `i` on i.booking_id = b.id
    //                     left join operator_invoices `oi` on oi.booking_id = b.id
    //         			left join bills `bill` on i.bill_id = bill.id 
    //                     left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
    //                     left join proforma_invoices `pi` ON pi.id = i.pi_id 
    //                     LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
    //                     LEFT JOIN (
    //                     SELECT review_log.*
    //                         FROM booking_review_acknowledgements review_log
    //                         INNER JOIN (
    //                             SELECT service_type, booking_id, MAX(id) AS latest_id
    //                             FROM booking_review_acknowledgements
    //                             GROUP BY service_type, booking_id
    //                         ) latest_review
    //                             ON latest_review.latest_id = review_log.id
    //                     ) review
    //                         ON review.service_type = 'taxi'
    //                         AND review.booking_id = b.id
    //         			where 1 and i.status NOT IN (8) and b.is_assign = 1 and b.pickup_datetime between '$from_date' and '$to_date'";
            			
    //                     if($admin_id != 'all')
    //                         $query .= " and b.admin_id = '$admin_id'";
            
                        
    //                     $query .= " group by b.id order by b.id asc";
    //                 $sql = mysqli_query($this->db, $query);
    //                 $i=0;
    //                 $totalSubTotal=0;
    //                 while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                     $i++;
    //                     $rlt6 = $this->getbillingdatacab($rlt, $i);
                         
    //                     if ($is_kama_client) {
    //                         $rlt6 = $this->getbillingdatakamacab($rlt, $i);
    //                     }
                            
    //                     if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                         $totalSubTotal += $rlt6['Total Amount'];
    //                         $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
    //                     }elseif($filter_status_type=='Booking Pending for Billing'){
    //                         if($rlt6['Booking Status']!='Billed' && $rlt6['Booking Status']!='Billing Data Verified'){
    //                             $totalSubTotal += $rlt6['Total Amount'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
    //                         }
    //                     }else{
    //                         if($filter_status_type==$rlt6['Booking Status']){
    //                             $totalSubTotal += $rlt6['Total Amount'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
    //                         }
    //                     }
                        
    //                 }  
                    
    //                 $lastRow5 = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type/ Package Name' => '',
    //                     'Travel Type' => '',
    //                     'City' =>'',
    //                     'Departure Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'Pickup Location' => '',
    //                     'Actual Pickup Date' => '',
    //                     'Actual Pickup Time' => '',
    //                     'Drop Date' => '',
    //                     'Drop Time' => '',
    //                     'Hours/Days Done' => '',
    //                     'Allowed Hours' => '',
    //                     'Extra Hours' => '',
    //                     'Rate per Hour' => '',
    //                     'Start KM' => '',
    //                     'End KM' => '',
    //                     'Kms Done' => '',
    //                     'Allowed Kms' => '',
    //                     'Extra Kms' => '',
    //                     'Rate Per Km' => '',
    //                     'Base Price' => '',
    //                     'Extra Hour Charge' => '',
    //                     'Extra Km Charge' => '',
    //                     'Regular Driver Charge' => '',
    //                     'Extra Driver Allowance' => '',
    //                     'Sub Total' => '',
    //                     'Other Extras (Toll, Parking, etc.)' => '',
    //                     'Total Base Amount' => '',
    //                     'GST' => '',
    //                     'Total Amount' => $totalSubTotal  
    //                 );
                
    //                 if (!$is_kama_client) {
    //                     array_push($result['Cab'], $lastRow5);
    //                 }
                    
    //                 $total['Cab Count'] = $i;
    //                 $total['Cab Charges'] = $totalSubTotal;
    //             }
    //             else if($services_billed_array == '6'){
              
    //             $query = "SELECT b.admin_id,b.id,ta.username as created_by,tc.username as assign_by,tar.username `rejected_by`,b.assessment_city, b.tr_no, b.portal_used, b.booking_email,b.cancelled_email,
    //                 b.reference_no as booking_id, b.reason_of_booking, b.from_city, b.to_city, b.usage_type,
    //                 b.trip_type, b.seat_type, b.flight_type, b.booking_datetime, b.assessment_code,
    //                 b.status `booking_status`, b.no_of_stops, b.departure_datetime_taxivaxi, b.preferred_flight, 
    //                 b.is_invoice, b.no_of_seats, b.status_spoc,b.status_approver,b.status_auth_taxivaxi, 
    //                 b.auth_accept_time, b.auth_reject_time, b.spoc_cancel_date, b.taxivaxi_accept_time, 
    //                 b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.departure_date, b.return_date, 
    //                 b.flight_name, b.flight_number, b.pnr_number, b.ticket_number, g.group_name, g.zone_name,
    //                 sg.subgroup_name, u.user_name, u.user_cid, i.total, i.is_cancelled `is_invoice_cancelled`, 
    //                 i.cancellation_charge, i.tax, i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, 
    //                 i.sub_total, i.is_auto_cleared_by_spoc, i.meal_price, i.total_ex_tax_fees, i.tax_and_fees, 
    //                 i.gst_k3, i.paid_by_taxivaxi,i.cancellation_paid_by_taxivaxi, bill.bill_reference_no, 
    //                 DATE(bill.created_at) `bill_date`, fcp.date_change_charges, fcp.seat_charges, 
    //                 fcp.meal_charges, fcp.extra_baggage_charges, fcp.fast_forward_charges, fcp.vip_service_charges, 
    //                 fc.date_change_charges `cancel_date_change_charges`,fc.seat_charges `cancel_seat_charges`, 
    //                 fc.meal_charges `cancel_meal_charges`, fc.extra_baggage_charges `cancel_extra_baggage_charges`, 
    //                 fc.fast_forward_charges `cancel_fast_forward_charges`, fc.vip_service_charges `cancel_vip_service_charges`, 
    //                 a.corporate_name, b.billing_entity,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,
    //                 IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason
    //                 FROM flight_bookings `b`
    //                 INNER JOIN admins `a` ON b.admin_id = a.id 
    //                 left join users `u` on u.id = b.user_id
    //                 left join `groups` `g` on b.group_id = g.id
    //                 left join group_authenticater `ga` on ga.id = g.authenticater_id
    //                 left join subgroups `sg` on b.subgroup_id = sg.id
    //                 left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
    //                 left join flight_invoice i on i.booking_id = b.id
    //                 left join bills `bill` on i.bill_id = bill.id
    //                 left join flight_charges_paid_by_taxivaxi `fcp` on fcp.booking_id=b.id
    //                 left join flight_cancellation_paid_by_taxivaxi `fc` on fc.booking_id=b.id
    //                 left join taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
    //                 left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
    //                 left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
    //               LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
    //               LEFT JOIN (
    //                     SELECT review_log.*
    //                     FROM booking_review_acknowledgements review_log
    //                     INNER JOIN (
    //                         SELECT service_type, booking_id, MAX(id) AS latest_id
    //                         FROM booking_review_acknowledgements
    //                         GROUP BY service_type, booking_id
    //                     ) latest_review
    //                         ON latest_review.latest_id = review_log.id
    //                 ) review
    //                     ON review.service_type = 'flight'
    //                     AND review.booking_id = b.id 
    //                 where 1 and i.status NOT IN (8) and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date' ";

    //                 if ($admin_id != 'all') {
    //                     $query .= " and b.admin_id = '$admin_id'";
    //                 }
        
        
    //                 $query .= " group by b.id order by b.id asc";
    //                 $sql = mysqli_query($this->db, $query);
                    
    //                 $totalSubTotal = 0;
           
    //                 if (mysqli_num_rows($sql) > 0) {
    //                     $i =0;
    //                     while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                             $i++;
                            
    //                             $rlt2 = $this->getbillingdataflight($rlt, $i);
                                
    //                             if ($is_kama_client) {
    //                                 $rlt2 = $this->getbillingdatakamaflight($rlt, $i);
                                    
    //                             }
                                
    //                             // var_dump($rlt2);die;
                                
    //                             if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                                 $totalSubTotal += $rlt2['Sub Total'];
    //                                 $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
    //                             }elseif($filter_status_type=='Booking Pending for Billing'){
    //                                 if($rlt2['Booking Status']!='Billed' && $rlt2['Booking Status']!='Billing Data Verified'){
    //                                     $totalSubTotal += $rlt2['Sub Total'];
    //                                     $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
    //                                 }
    //                             }else{
    //                                 if($filter_status_type==$rlt2['Booking Status']){
    //                                     $totalSubTotal += $rlt2['Sub Total'];
    //                                     $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
    //                                 }
                                        
    //                             }
    //                     }
    //                 }
                    
                    
    //                 $lastRow = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type' => '',
    //                     'Travel Type' => '',
    //                     'From City' => '',
    //                     'To City' => '',
    //                     'Departure Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Train/ Flight/ Bus Name' => '',
    //                     'Train/ Flight/ Bus No' => '',
    //                     'Seat Type' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'Ticket Price' => '',
    //                     'Cancellation Charge' => '',
    //                     'Management Fee' => '',
    //                     'GST (@ 18%)' => '',
    //                     'Sub Total' => $totalSubTotal  
    //                 );
                
    //                 array_push($result['Flight'], $lastRow);
    //                 $total['Flight Count'] = $i;
    //                 $total['Flight Charges'] = $totalSubTotal;
                    
    //                 $query = "SELECT b.admin_id,b.id,taa.username `assigned_by`,tar.username `rejected_by`,b.hotel_type, b.booking_email,b.cancelled_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.city, b.tba_update_date, b.taxivaxi_assign_time, "
    //                 . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type,"
    //                 . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "
    //                 . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "
    //                 . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "
    //                 . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, DATE(i.created) `invoice_created`, i.seller_voucher, i.hotel_voucher, i.commission_earned, i.sub_total, "
    //                 . "bills.bill_reference_no, DATE(bills.created_at) `bill_date`, b.billing_entity, a.corporate_name, "
    //                 . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, "
    //                 . "b.status `booking_status`, tac.username `created_by`, b.is_prepaid_booking, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
    //                 . "FROM hotel_bookings `b` "
    //                 . "INNER JOIN admins `a` ON b.admin_id = a.id "
    //                 . "LEFT JOIN hotel_invoice `i` on b.id = i.booking_id "
    //                 . "LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id "
    //                 . "LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id "
    //                 . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
    //                 . "INNER JOIN users `u` on b.user_id = u.id "
    //                 . "LEFT JOIN bills on bills.id = i.bill_id 
    //                     LEFT JOIN tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
    //                     LEFT JOIN proforma_invoices `pi` ON pi.id = i.pi_id
    //                     LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
    //                     LEFT JOIN (
    //                     SELECT review_log.*
    //                     FROM booking_review_acknowledgements review_log
    //                     INNER JOIN (
    //                         SELECT service_type, booking_id, MAX(id) AS latest_id
    //                         FROM booking_review_acknowledgements
    //                         GROUP BY service_type, booking_id
    //                     ) latest_review
    //                         ON latest_review.latest_id = review_log.id
    //                 ) review
    //                     ON review.service_type = 'hotel'
    //                     AND review.booking_id = b.id "
    //                 . "WHERE i.status NOT IN (8) and b.is_assign = 1 AND i.status != 8 AND b.arrival_datetime between '$from_date' and '$to_date'";
                
    //                 if ($admin_id != 'all') {
    //                     $query .= " AND b.admin_id = '$admin_id'";
    //                 }
                
    //                 $query .= " group by b.id ORDER BY b.id";
                    
    //                 // var_dump($query);die;
    //                 $sql = mysqli_query($this->db, $query);
    //                 $i = 0;
    //                 $totalSubTotal=0;
    //                 while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                     $i++;
                        
    //                     $rlt3 = $this->getbillingdatahotel($rlt, $i);
                        
    //                     if ($is_kama_client) {
    //                         $rlt3 = $this->getbillingdatakamahotel($rlt, $i);
    //                     }
                        
                        
                        
    //                     if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                         $totalSubTotal +=$rlt3['Sub Total'];
    //                         $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
    //                     }elseif($filter_status_type=='Booking Pending for Billing'){
    //                         if($rlt3['Booking Status']!='Billed' && $rlt3['Booking Status']!='Billing Data Verified'){
    //                             $totalSubTotal +=$rlt3['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
    //                         }
    //                     }else{
    //                         if($filter_status_type==$rlt3['Booking Status']){
    //                             $totalSubTotal +=$rlt3['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
    //                         }
    //                     }
                        
    //                 }  
                    
    //                 $lastRow2 = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type' => '',
    //                     'Travel Type' => '',
    //                     'City' => '',
    //                     'Check IN Date' => '',
    //                     'Check-Out Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Hotel Name' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'No. of Nights' => '',
    //                     'Per Night Price' => '',
    //                     'Total Room Price' => '',
    //                     'Tax On Room Price' => '',
    //                     'Cancellation Charge' => '',
    //                     'Management Fee' => '',
    //                     'GST (@ 18%)' => '',
    //                     'Sub Total' => $totalSubTotal  
    //                 );
                
    //                 array_push($result['Hotel'], $lastRow2);
    //                 $total['Hotel Count'] = $i;
    //                 $total['Hotel Charges'] = $totalSubTotal;
                    
                    
    //                  $query = "SELECT b.admin_id,b.id,ta.username `assigned_by`,tar.username `rejected_by`,b.reference_no, b.from_city, b.to_city, b.pickup_datetime_taxivaxi, b.no_of_seats, "
    //                         . "b.boarding_point_taxivaxi, b.booking_datetime, b.train_number, b.train_name,b.taxivaxi_assign_time, "
    //                         . "b.pnr_number, b.coach_type_allocated, b.quota, b.tr_no, b.assessment_code, u.user_name, "
    //                         . "i.vendor_gst_id,i.status as train_invoice_status, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,"
    //                         . "i.total_ex_tax, i.total_ex_surcharge, i.surcharge, i.total, i.taxivaxi_charge, "
    //                         . "i.taxivaxi_tax_charge, i.sub_total, i.created `invoice_created`, i.is_cancelled, "
    //                         . "i.cancellation_charge, b.billing_entity, a.corporate_name, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
    //                         . "from train_bookings `b` "
    //                         . "INNER JOIN admins `a` ON b.admin_id = a.id "
    //                         . "inner join users `u` on b.user_id = u.id "
    //                         . "left join taxivaxi_admins `ta` on b.last_assign_by = ta.id "
    //                         . "left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
    //                         . "inner join train_invoice `i` on b.invoice_id = i.id 
    //                             left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
    //                             left join proforma_invoices `pi` ON pi.id = i.pi_id
    //                             LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
    //                             LEFT JOIN (
    //                     SELECT review_log.*
    //                     FROM booking_review_acknowledgements review_log
    //                     INNER JOIN (
    //                         SELECT service_type, booking_id, MAX(id) AS latest_id
    //                         FROM booking_review_acknowledgements
    //                         GROUP BY service_type, booking_id
    //                     ) latest_review
    //                         ON latest_review.latest_id = review_log.id
    //                 ) review
    //                     ON review.service_type = 'train'
    //                     AND review.booking_id = b.id "
    //                         . "where 1 and i.status NOT IN (8) and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date' ";
            
    //                 if ($admin_id != 'all') {
    //                     $query .= " and b.admin_id = '$admin_id'";
    //                 }
    //                 $query .= " group by b.id ORDER BY b.id";
                    
    //                 // $response = array(
    //                 //     'success' => "1",
    //                 //     'message' => $query
    //                 // );
    //                 // $this->response($this->json($response), 200);
            
    //                 $sql = mysqli_query($this->db, $query);
    //                 $i=0;
    //                 $totalSubTotal=0;
    //                 while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                     $i++;
    //                     $rlt4 = $this->getbillingdatatrain($rlt, $i);
                        
    //                     if ($is_kama_client) {
    //                         $rlt4 = $this->getbillingdatakamatrain($rlt, $i);
    //                     }
                            
    //                     if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                         $totalSubTotal +=$rlt4['Sub Total'];
    //                         // array_push($result['Train'], $rlt4);
    //                         $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
    //                     }elseif($filter_status_type=='Booking Pending for Billing'){
    //                         if($rlt4['Booking Status']!='Billed' && $rlt4['Booking Status']!='Billing Data Verified'){
    //                             $totalSubTotal +=$rlt4['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
    //                             // array_push($result['Train'], $rlt4); 
    //                         }
    //                     }else{
    //                         if($filter_status_type==$rlt4['Booking Status']){
    //                             $totalSubTotal +=$rlt4['Sub Total'];
    //                             // array_push($result['Train'], $rlt4);
    //                             $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
    //                         }
    //                     }
                        
    //                 } 
                    
    //                 $lastRow3 = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type' => '',
    //                     'Travel Type' => '',
    //                     'From City' => '',
    //                     'To City' => '',
    //                     'Departure Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Train/ Flight/ Bus Name' => '',
    //                     'Quota Used' => '',
    //                     'Seat Type' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'Total Price' => '',
    //                     'Cancellation Charge' => '',
    //                     'Management Fee' => '',
    //                     'GST (@ 18%)' => '',
    //                     'Sub Total' => $totalSubTotal  
    //                 );
                
    //                 array_push($result['Train'], $lastRow3);
                    
    //                 $total['Train Count'] = $i;
    //                 $total['Train Charges'] = $totalSubTotal;
                    
                    
    //                 $query = "SELECT b.admin_id,b.id, b.reference_no,ta.username as assigned_by,tar.username `rejected_by`, b.pickup_city, b.drop_city, b.booking_datetime, "
    //                         . "b.pickup_datetime_taxivaxi, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, "
    //                         . "b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.no_of_seats,b.taxivaxi_assign_time,  "
    //                         . "b.assessment_code, u.user_name, i.vendor_gst_id, "
    //                         . "i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, "
    //                         . "i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, "
    //                         . "i.operator_commission, i.operator_commission_is_percent, i.created `invoice_created`,"
    //                         . "i.is_cancelled, i.cancellation_charge, a.corporate_name, b.billing_entity, "
    //                         . "bills.bill_reference_no, bills.created_at `bill_date`, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
    //                         . "FROM bus_bookings `b` "
    //                         . "INNER JOIN admins `a` ON b.admin_id = a.id "
    //                         . "INNER JOIN users `u` on u.id = b.user_id "
    //                         . "LEFT JOIN bus_invoice `i` on b.invoice_id = i.id 
    //                             left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
    //                             left join proforma_invoices `pi` ON pi.id = i.pi_id "
    //                         . "LEFT JOIN bills ON bills.id = i.bill_id "
    //                         . "LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id "
    //                         . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
    //                          LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
    //                          LEFT JOIN (
    //                             SELECT review_log.*
    //                             FROM booking_review_acknowledgements review_log
    //                             INNER JOIN (
    //                                 SELECT service_type, booking_id, MAX(id) AS latest_id
    //                                 FROM booking_review_acknowledgements
    //                                 GROUP BY service_type, booking_id
    //                             ) latest_review
    //                                 ON latest_review.latest_id = review_log.id
    //                         ) review
    //                             ON review.service_type = 'bus'
    //                             AND review.booking_id = b.id "
    //                         . "WHERE i.status NOT IN (8) and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date'";
            
    //                 if ($admin_id != 'all') {
    //                     $query .= " and b.admin_id = '$admin_id'";
    //                 }
    //                 $query .= " group by b.id ORDER BY b.id";
                    
    //                 // var_dump($query);die;
                    
    //                 $sql = mysqli_query($this->db, $query);
    //                 $i=0;
    //                 $totalSubTotal=0;
    //                 while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                     $i++;
    //                     $rlt5 = $this->getbillingdatabus($rlt, $i);
                        
    //                     if ($is_kama_client) {
    //                         $rlt5 = $this->getbillingdatakamabus($rlt, $i);
    //                     }

    //                     if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                         $totalSubTotal +=$rlt5['Sub Total'];
    //                         $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
    //                     }elseif($filter_status_type=='Booking Pending for Billing'){
    //                         if($rlt5['Booking Status']!='Billed' && $rlt5['Booking Status']!='Billing Data Verified'){
    //                             $totalSubTotal +=$rlt5['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
    //                         }
    //                     }else{
    //                         if($filter_status_type==$rlt5['Booking Status']){
    //                             $totalSubTotal +=$rlt5['Sub Total'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
    //                         }
    //                     }
    //                 }  
                    
    //                 $lastRow4 = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type' => '',
    //                     'Travel Type' => '',
    //                     'From City' => '',
    //                     'To City' => '',
    //                     'Departure Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'Train/ Flight/ Bus Name' => '',
    //                     'Train/ Flight/ Bus No' => '',
    //                     'Seat Type' => '',
    //                     'Ticket Price' => '',
    //                     'Cancellation Charge' => '',
    //                     'Management Fee' => '',
    //                     'GST (@ 18%)' => '',
    //                     'Sub Total' => $totalSubTotal  
    //                 );
                
    //                 array_push($result['Bus'], $lastRow4);
                    
    //                 $total['Bus Count'] = $i;
                    
    //                 $total['Bus Charges'] = $totalSubTotal;
                    
    //               $query = "SELECT b.admin_id,b.assessment_city, b.id, b.booking_email,b.cancelled_email, b.booking_type, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, 
    //         			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
    //         			g.group_name,sg.subgroup_name,u.user_name,u.user_cid, i.status, b.extra_driver_allowance, a.corporate_name, 
    //         			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,
    //                                 i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,
    //                                 i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,
    //                                 i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
    //                                 i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`, 
    //                                 DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`,
    //                                  oi.total_ex_tax `vendor_total_ex_tax`, oi.extras `vendor_extras`, oi.tax `vendor_tax`, 
    //                     tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`, s.name `state_name`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,
    //                     IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason
    //         			from user_bookings `ub`
    //         			inner join bookings `b` on ub.booking_id = b.id
    //                                 inner join admins `a` on a.id = b.admin_id
    //         			left join cities `c` on c.id = b.city_id  
    //                     left join states `s` on s.id = c.state_id
    //         			left join taxi_types `tt` on b.taxi_type_id = tt.id
    //         			left join rates `r` on b.rate_id = r.id
    //         			left join users `u` on u.id = ub.user_id
    //         			left join subgroups `sg` on b.subgroup_id = sg.id
    //         			left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
    //         			left join `groups` `g` on b.group_id = g.id
    //         			left join group_authenticater `ga` on g.authenticater_id = ga.id 
    //                     left join invoice `i` on i.booking_id = b.id
    //                     left join operator_invoices `oi` on oi.booking_id = b.id
    //         			left join bills `bill` on i.bill_id = bill.id 
    //                     left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
    //                     left join proforma_invoices `pi` ON pi.id = i.pi_id 
    //                     LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
    //                     LEFT JOIN (
    //                         SELECT review_log.*
    //                         FROM booking_review_acknowledgements review_log
    //                         INNER JOIN (
    //                             SELECT service_type, booking_id, MAX(id) AS latest_id
    //                             FROM booking_review_acknowledgements
    //                             GROUP BY service_type, booking_id
    //                         ) latest_review
    //                             ON latest_review.latest_id = review_log.id
    //                     ) review
    //                         ON review.service_type = 'taxi'
    //                         AND review.booking_id = b.id 
    //         			where 1 and i.status NOT IN (8) and b.is_assign = 1 and b.pickup_datetime between '$from_date' and '$to_date'";
            			
    //                     if($admin_id != 'all')
    //                         $query .= " and b.admin_id = '$admin_id'";
            
                        
    //                     $query .= " group by b.id order by b.id asc";
    //                 $sql = mysqli_query($this->db, $query);
    //                 $i=0;
    //                 $totalSubTotal=0;
    //                 while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                     $i++;
    //                     $rlt6 = $this->getbillingdatacab($rlt, $i);
                         
    //                     if ($is_kama_client) {
    //                         $rlt6 = $this->getbillingdatakamacab($rlt, $i);
    //                     }
                            
    //                     if(empty($filter_status_type) || $filter_status_type == 'All'){
    //                         $totalSubTotal += $rlt6['Total Amount'];
    //                         $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
    //                     }elseif($filter_status_type=='Booking Pending for Billing'){
    //                         if($rlt6['Booking Status']!='Billed' && $rlt6['Booking Status']!='Billing Data Verified'){
    //                             $totalSubTotal += $rlt6['Total Amount'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
    //                         }
    //                     }else{
    //                         if($filter_status_type==$rlt6['Booking Status']){
    //                             $totalSubTotal += $rlt6['Total Amount'];
    //                             $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
    //                         }
    //                     }
    //                 }  
                    
    //                 $lastRow5 = array(
    //                     'Count' => $i,
    //                     'Booking ID' => '',
    //                     'Usage Type' => '',
    //                     'Billing Entity' => '',
    //                     'Booking Date' => '',
    //                     'Trip Type/ Package Name' => '',
    //                     'Travel Type' => '',
    //                     'City' =>'',
    //                     'Departure Date' => '',
    //                     'Booking Status' => '',
    //                     'SPOC Name' => '',
    //                     'No Of Users' => '',
    //                     'User Name' => '',
    //                     'Booking and Cancellation Email Status' => '',
    //                     'Pickup Location' => '',
    //                     'Actual Pickup Date' => '',
    //                     'Actual Pickup Time' => '',
    //                     'Drop Date' => '',
    //                     'Drop Time' => '',
    //                     'Hours/Days Done' => '',
    //                     'Allowed Hours' => '',
    //                     'Extra Hours' => '',
    //                     'Rate per Hour' => '',
    //                     'Start KM' => '',
    //                     'End KM' => '',
    //                     'Kms Done' => '',
    //                     'Allowed Kms' => '',
    //                     'Extra Kms' => '',
    //                     'Rate Per Km' => '',
    //                     'Base Price' => '',
    //                     'Extra Hour Charge' => '',
    //                     'Extra Km Charge' => '',
    //                     'Regular Driver Charge' => '',
    //                     'Extra Driver Allowance' => '',
    //                     'Sub Total' => '',
    //                     'Other Extras (Toll, Parking, etc.)' => '',
    //                     'Total Base Amount' => '',
    //                     'GST' => '',
    //                     'Total Amount' => $totalSubTotal  
    //                 );
                
    //                 array_push($result['Cab'], $lastRow5);
                    
    //                 $total['Cab Count'] = $i;
    //                 $total['Cab Charges'] = $totalSubTotal;
    //             }
                
    //         }
            
    //         if (!$is_kama_client) {
    //             $total['Total Count'] = $total['Flight Count'] + $total['Hotel Count'] + $total['Train Count'] + $total['Bus Count'] + $total['Cab Count'];
    //             $total['Total Charges'] = $total['Flight Charges'] + $total['Hotel Charges'] + $total['Train Charges'] + $total['Bus Charges'] + $total['Cab Charges'];
            
    //             array_push($result['Total'], $total);
    //         }
            
    //         // $total['Total Count'] = $total['Flight Count'] + $total['Hotel Count'] + $total['Train Count'] + $total['Bus Count'] + $total['Cab Count'];
    //         // $total['Total Charges'] = $total['Flight Charges'] + $total['Hotel Charges'] + $total['Train Charges'] + $total['Bus Charges'] + $total['Cab Charges'];
           
                    
    //         // array_push($result['Total'], $total);
            
    //             // if ($result['Hotel'][0]['Count'] == '0') {
    //             //     unset($result['Hotel']);
    //             // }
                
    //             // if ($result['Train'][0]['Count'] == '0') {
    //             //     unset($result['Train']);
    //             // }
                
    //             // if ($result['Cab'][0]['Count'] == '0') {
    //             //     unset($result['Cab']);
    //             // }
                
    //             // if ($result['Bus'][0]['Count'] == '0') {
    //             //     unset($result['Bus']);
    //             // }
                
    //             // if ($result['Flight'][0]['Count'] == '0') {
    //             //     unset($result['Flight']);
    //             // }
                
    //         if (!$is_kama_client) {
                
    //              if ($result['Hotel'][0]['Count'] == '0' || $result['Hotel'][0]['Count'] == '') {
    //                 unset($result['Hotel']);
    //             }
                
    //             if ($result['Train'][0]['Count'] == '0' || $result['Train'][0]['Count'] == '') {
    //                 unset($result['Train']);
    //             }
                
    //             if ($result['Cab'][0]['Count'] == '0' || $result['Cab'][0]['Count'] == '') {
    //                 unset($result['Cab']);
    //             }
                
    //             if ($result['Bus'][0]['Count'] == '0' || $result['Bus'][0]['Count'] == '') {
    //                 unset($result['Bus']);
    //             }
                
    //             if ($result['Flight'][0]['Count'] == '0' || $result['Flight'][0]['Count'] == '') {
    //                 unset($result['Flight']);
    //             }
                
    //             if ($result['Total'][0]['Billing Entity'] == '' || $result['Total'][0]['Total Charges'] == '0') {
    //                 unset($result['Total']);
    //             }
    //         }
            
    //         // var_dump($result);die;
               
    
    //         if (count($result) > 0) {

    //             if($admin_id == '56'){
            
    //                 if(isset($result['Kama Billing']) && count($result['Kama Billing']) > 0){
            
    //                     $res = $this->generateKamaBillingExcel(
    //                         $taxivaxi_admin_id,
    //                         $result['Kama Billing'],
    //                         $from_date,
    //                         $todate
    //                     );
            
    //                 }else{
    //                     $res = 'No Result Found';
    //                 }
            
    //             }else{
            
    //                 $res = $this->generateBillingXlsxResponse(
    //                     $taxivaxi_admin_id,
    //                     $result,
    //                     $from_date,
    //                     $todate,
    //                     'billing_format',
    //                     $dashboard_heading
    //                 );
            
    //             }
            
    //             $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '$res' WHERE id = '$inserted_id'");
            
    //             $response = array(
    //                 'success' => 1,
    //                 'message' => "Report Generated Successfully",
    //                 'response' => $res
    //             );
    //             $this->response($this->json($response), 200);
            
    //         } else {
            
    //             $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
            
    //             $response = array(
    //                 'success' => "0",
    //                 'error' => "1",
    //                 'message' => 'No Result Found'
    //             );
    //             $this->response($this->json($response), 200);
    //         }
            
    //     } catch (Exception $e) 
    //     {
    //         $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$inserted_id'");
    //         $response = array('success' => "0", 'error' => $e->getMessage());
    //         $this->response($this->json($response), 200);
    //     }
    // }
    
    private function generateBillingXlsxResponse($user_id, $data, $from_date, $to_date, $booking_type, $dashboard_heading, $include_dashboard = true) {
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
        '   borders' => [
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
            $flightLastColumn = PHPExcel_Cell::stringFromColumnIndex(count($data['Flight'][0]) - 1);
    
            // Write the header for Flight Data
            $flightSheet->fromArray(array_keys($data['Flight'][0]), null, 'A1');  // Column headers
            
            $flightSheet->getStyle('A1:' . $flightLastColumn . '1')->applyFromArray([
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
            
            $flightSheet->getStyle('A2:' . $flightLastColumn . ($row - 1))->applyFromArray([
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
            $flightSheet->getStyle('A' . $lastRow . ':' . $flightLastColumn . $lastRow)->applyFromArray([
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
            
            $this->applyEmailStatusColor($flightSheet);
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
            
            $this->applyEmailStatusColor($trainSheet);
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
            
            $this->applyEmailStatusColor($busSheet);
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
            
            $this->applyEmailStatusColor($hotelSheet);
        }
    
        // --- Cab Data Sheet ---
        function indexToColumnLetter($index) {
            $letters = '';
            while ($index >= 0) {
                $letters = chr($index % 26 + 65) . $letters;
                $index = floor($index / 26) - 1;
            }
            return $letters;
        }
        
        if (!empty($data['Cab']) && is_array($data['Cab'])) {
            $cabSheet = $objPHPExcel->createSheet();
            $cabSheet->setTitle('Cab Bookings');
        
            // Write the header for Cab Data
            $cabSheet->fromArray(array_keys($data['Cab'][0]), null, 'A1');
            
            $cabSheet->getStyle('A1:' . indexToColumnLetter(count($data['Cab'][0]) - 1) . '1')->applyFromArray([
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
            $cabSheet->getStyle('A2:' . indexToColumnLetter(count($data['Cab'][0]) - 1) . ($row - 1))->applyFromArray([
                'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER],
                'borders' => [
                    'outline' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                    'inside' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ]
            ]);
        
            // Style the last row
            $lastRow = $row - 1;
            $cabSheet->getStyle('A' . $lastRow . ':' . indexToColumnLetter(count($data['Cab'][0]) - 1) . $lastRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => ['rgb' => 'bbc6e5']],
                'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER],
                'borders' => [
                    'outline' => ['style' => PHPExcel_Style_Border::BORDER_NONE],
                    'inside' => ['style' => PHPExcel_Style_Border::BORDER_NONE],
                ]
            ]);
            
            $this->applyEmailStatusColor($cabSheet);
        }

    
        if (!$include_dashboard && $objPHPExcel->getSheetCount() > 1) {
            $objPHPExcel->removeSheetByIndex(0);
            $objPHPExcel->setActiveSheetIndex(0);
        }

        // Save the file as an .xlsx Excel file
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save($file_path);
    
        // Return the URL of the generated Excel file
        $xlsx_file = get_image_url() . "reports/" . $filename;
        return $xlsx_file;
    }
    
    function safeDate($date, $format = 'd-m-Y') {
        if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
            return '';
        }
        $ts = strtotime($date);
        return $ts ? date($format, $ts) : '';
    }

    /**
     * Keep service-wise Excel downloads aligned with getBillingReport().
     * Only client-specific amount columns are changed; the detailed service
     * report columns and vendor calculations remain untouched.
     */
    private function applyBillingClientAmounts($service, $source, $row)
    {
        $adminId = isset($source['admin_id']) ? (int)$source['admin_id'] : 0;
        $service = strtolower((string)$service);

        if ($adminId === 56) {
            if ($service === 'flight') {
                $baseAmount = (float)$source['total'] - (float)$source['gst_k3'];
            } elseif ($service === 'hotel') {
                $baseAmount = (float)$source['total_ex_tax'];
            } else {
                $baseAmount = (float)$source['total'];
            }

            $gstAmount = $baseAmount * 0.18;
            $totalAmount = $baseAmount + $gstAmount;
            $managementFee = $totalAmount * 0.02;
            $managementTax = $managementFee * 0.18;
            $grandTotal = $totalAmount + $managementFee + $managementTax;

            if ($service === 'hotel') {
                $row['Room Price'] = round($baseAmount, 2);
                $row['Tax On Room Price'] = round($gstAmount, 2);
                $row['Total Room Price'] = round($totalAmount, 2);
                $row['Management Fee'] = round($managementFee, 2);
                $row['Tax On Management Fee'] = round($managementTax, 2);
                $row['Total Client Price'] = round($grandTotal, 2);
            } elseif ($service === 'train') {
                $row['Total Price'] = round($baseAmount, 2);
                $row['GST Amount'] = round($gstAmount, 2);
                $row['Total Amount'] = round($totalAmount, 2);
                $row['Management Fee'] = round($managementFee, 2);
                $row['Tax On Mgmt Fee'] = round($managementTax, 2);
                $row['Sub Total'] = round($grandTotal, 2);
            } elseif ($service === 'bus') {
                $row['Ticket Price'] = round($baseAmount, 2);
                $row['GST Amount'] = round($gstAmount, 2);
                $row['Total Amount'] = round($totalAmount, 2);
                $row['Management Fee'] = round($managementFee, 2);
                $row['Tax On Management Fee'] = round($managementTax, 2);
                $row['Sub Total'] = round($grandTotal, 2);
            } else {
                $row['Ticket Price'] = round((float)$source['total'], 2);
                $row['Total Base Amount'] = round($baseAmount, 2);
                $row['GST Amount'] = round($gstAmount, 2);
                $row['Total Amount'] = round($totalAmount, 2);
                $row['Management Fee'] = round($managementFee, 2);
                $row['Service Tax (@18%)'] = round($managementTax, 2);
                $row['Sub Total'] = round($grandTotal, 2);
            }
            return $row;
        }

        if ($adminId === 89 && $service === 'hotel') {
            // DexIT excludes room tax from Total Client Price in its billing report.
            $row['Total Client Price'] = round(
                (float)$source['total_ex_tax'] +
                (float)$source['taxivaxi_charge'] +
                (float)$source['taxivaxi_tax_charge'],
                2
            );
            return $row;
        }

        if ($adminId === 13) {
            if ($service === 'hotel') {
                $row['Tax On Management Fee'] = 0;
                $row['Total Client Price'] = round(
                    (float)$source['total_ex_tax'] + (float)$source['taxivaxi_charge'],
                    2
                );
            } elseif ($service === 'train') {
                $totalPrice = !empty($source['is_cancelled'])
                    ? (float)$source['cancellation_charge'] + (float)$source['surcharge']
                    : (float)$source['total'];
                $row['Tax On Mgmt Fee'] = 0;
                $row['Sub Total'] = round($totalPrice + (float)$source['taxivaxi_charge'], 2);
            } elseif ($service === 'bus') {
                $row['Tax On Management Fee'] = 0;
                $row['Sub Total'] = round(
                    (float)$source['total'] + (float)$source['taxivaxi_charge'],
                    2
                );
            }
            return $row;
        }

        if (($adminId === 282 || $adminId === 286) && $service === 'flight') {
            $ticketPrice = (float)$source['total'] * 0.98;
            $row['Ticket Price'] = round($ticketPrice, 2);
            $row['Management Fee'] = 0;
            $row['GST (@ 18%)'] = round($ticketPrice * 0.18, 2);
        }

        return $row;
    }

    private function getbillingdataflight($rlt, $i,$is_operation_agent_assigned_report = false){
        
        $admin_id = $rlt['admin_id'];
        $rlt2 = array();

        $rlt2['Count'] = $i;
        $rlt2['Actual Booking ID'] = $rlt['id'];
        $rlt2['Booking ID'] = $rlt['booking_id'];
                                    
        $rlt2['Usage Type'] = $rlt['usage_type'];
                                    
        $rlt2['Billing Entity'] = $rlt['billing_entity'];
        $rlt2['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
                                    
        $rlt2['Trip Type'] = $rlt['trip_type'];
        $rlt2['Travel Type'] = $rlt['flight_type'];
                                    
        $rlt2['From City'] = $rlt['from_city'];
        $rlt2['To City'] = $rlt['to_city'];
        $rlt2['Departure Date'] =$this->safeDate($rlt['departure_date']);
                                    
        $rlt2['Assign Date'] = "";
        $rlt2['Assign Time'] = "";
                        
        $rlt2['Assign Date'] = $this->safeDate(explode(' ', $rlt['taxivaxi_assign_time'])[0]);
        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                            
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
        
        if($admin_id == '637'){
            $rlt2['Project Name'] = $rlt['tr_no'];
        }
                                    
                                    
        $passenger_name = '';
        $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.people_contact,d.name as designation from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id left join designations d on d.id = p.designation where pb.booking_id = '" . $rlt['id'] . "'");
                    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
            // if($rlt3['designation']){
            //     $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] .") ". ", ";
            // }else{
            //     $passenger_names .= $rlt3['people_name'] . ", ";
            // }
            
            $employee_id = $rlt3['people_cid']; // Employee ID field
        
            if (!empty($rlt3['designation'])) {
                $passenger_name .= $rlt3['people_name'] . ' (' .
                                   $rlt3['designation'] . '), ';
            } else {
                $passenger_name .= $rlt3['people_name'] . ', ';
            }
                                        
        }
        
        
                        
        $passenger_names = rtrim($passenger_name, ", ");
        $rlt2['User Name'] = $passenger_name;
                                    
        $rlt2['Train/ Flight/ Bus Name'] = $rlt['flight_name'];
        $rlt2['Train/ Flight/ Bus No'] = $rlt['flight_number'];
        $rlt2['Seat Type'] = $rlt['seat_type'];
        // $rlt2['Booking and Cancellation Email Status'] = $rlt['review_status'];
        
        $rlt2['Refund Amount'] = $rlt['refund_amount'];
        
        if ($is_operation_agent_assigned_report) {
            $rlt2['Ticket Price'] = $rlt['total'];
            $rlt2['GST/K3'] = $rlt['gst_k3'];
                                        
            $rlt2['Cancellation Charge'] = "NA";
            if ($rlt['is_invoice_cancelled']) {
                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
            }
                                        
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                        
            // $rlt2['Sub Total'] = $rlt['taxivaxi_charge'] + ($rlt['total'] - $rlt['gst_k3']);
            $rlt2['Sub Total'] = $rlt['sub_total'];
        }else{
        if($admin_id == '13'){
                                    
            $rlt2['Ticket Price'] = $rlt['total'];
            $rlt2['GST/K3'] = $rlt['gst_k3'];
                                        
            $rlt2['Ticket price without GST'] = $rlt['total'] - $rlt['gst_k3'];
                                        
            $rlt2['Cancellation Charge'] = "NA";
            if ($rlt['is_invoice_cancelled']) {
                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
            }
                                        
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                        
            // $rlt2['Sub Total'] = $rlt['taxivaxi_charge'] + ($rlt['total'] - $rlt['gst_k3']);
            $rlt2['Sub Total'] = $rlt['sub_total'];
        }
        elseif($admin_id == '286' || $admin_id == '282'){
            $get_2 = $rlt['total'] * 0.02;
            $rlt2['Ticket Price'] = $rlt['total'] - $get_2;
            $rlt2['Cancellation Charge'] = "NA";
            if ($rlt['is_invoice_cancelled']) {
                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
            }
                                    
            $rlt2['Management Fee'] = 0;
            $rlt2['GST (@ 18%)'] = $rlt2['Ticket Price'] * 0.18;
            // $rlt2['Sub Total'] = $rlt2['Ticket Price'] + $rlt2['GST (@ 18%)'];
            $rlt2['Sub Total'] = $rlt['sub_total'];
        }
        else{
            $rlt2['Ticket Price'] = $rlt['total'];
            $rlt2['Cancellation Charge'] = "NA";
            if ($rlt['is_invoice_cancelled']) {
                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
            }
                                    
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt2['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
            $rlt2['Sub Total'] = $rlt['sub_total'];
        }
        
        
            // Add operation-agent assigned flight report specific columns here.
        }
        
        return $rlt2;
    }
    
    private function getbillingdatahotel($rlt, $i,$is_operation_agent_assigned_report = false)
    {
        $admin_id = $rlt['admin_id'];
        $rlt3 = array();
    
        $rlt3['Count'] = $i;
        $rlt3['Booking ID'] = $rlt['reference_no'];
        $rlt3['Usage Type'] = 'Hotel';
        $rlt3['Billing Entity'] = $rlt['billing_entity'];
        $rlt3['Booking Date'] = $this->safeDate(explode(' ', $rlt['auth_accept_time'])[0]);
        $rlt3['Trip Type'] = 'NA';
        $rlt3['Travel Type'] = 'Domestic';
        $rlt3['City'] = $rlt['city'];
    
        $rlt3['Check IN Date'] = $this->safeDate(explode(' ', $rlt['arrival_datetime'])[0]);
        $rlt3['Check-Out Date'] = $this->safeDate(explode(' ', $rlt['dep_datetime'])[0]);
    
        $rlt3['Assign Date'] = "";
        $rlt3['Assign Time'] = "";
    
        if (!empty($rlt['taxivaxi_assign_time'])) {
            $assign = explode(' ', $rlt['taxivaxi_assign_time']);
            $rlt3['Assign Date'] = $this->safeDate($assign[0]);
            $rlt3['Assign Time'] = isset($assign[1]) ? $assign[1] : '';
        }
    
        if ($rlt['is_cancelled']) {
            $rlt3['Booking Status'] = 'Booking Cancelled';
        } else {
            $rlt3['Booking Status'] = 'Booking Confirmed';
        }
    
        if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL)
            $rlt3['Booking Status'] = 'Billing Data sent for Verification';
        if($rlt['bill_status']==1)
            $rlt3['Booking Status'] = 'Billing Data Verified';
        if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
            $rlt3['Booking Status'] = 'Billed';
    
        $rlt3['SPOC Name'] = $rlt['user_name'];
        $rlt3['No of Users'] = $rlt['room_occupancy'];
        
        if($admin_id == '637'){
            $rlt2['Project Name'] = $rlt['tr_no'];
        }
    
        $passenger_name = '';

        $sql_p = mysqli_query($this->db, "
            SELECT p.*, d.name AS designations
            FROM people p
            INNER JOIN people_hotel_bookings pb
                ON p.id = pb.people_id
            LEFT JOIN designations d
                ON d.id = p.designation
            WHERE pb.booking_id = '".$rlt['id']."'
            GROUP BY p.id
        ");
        
        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
        
            $employee_id = $rlt_p['people_cid']; // Employee ID field
        
            if (!empty($rlt_p['designations'])) {
                $passenger_name .= $rlt_p['people_name'] . ' (' .
                                   $rlt_p['designations'] . '), ';
            } else {
                $passenger_name .= $rlt_p['people_name'] . ', ';
            }
        }


        $rlt3['User Name'] = rtrim($passenger_name, ", ");
        $rlt3['Hotel Name'] = $rlt['assigned_hotel'];
        // $rlt3['Booking and Cancellation Email Status'] = $rlt['review_status'];
        $rlt3['No. of Nights'] = $rlt['days'];
        $rlt3['Per Night Price'] = ($rlt['days'] > 0) ? round($rlt['total_ex_tax'] / $rlt['days'], 2) : 0;
        $rlt3['Total Room Price'] = $rlt['total_ex_tax'];
    
        if ($is_operation_agent_assigned_report) {
            $rlt3['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt3['Sub Total'] = $rlt['total_ex_tax'] + $rlt['taxivaxi_charge'];
        }else{
        if($admin_id == '13'){
            $rlt3['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt3['Sub Total'] = $rlt['total_ex_tax'] + $rlt['taxivaxi_charge'];
        } else {
            $rlt3['Tax On Room Price'] = $rlt['tax_on_room'];
            $rlt3['Cancellation Charge'] = 'NA';
    
            if ($rlt['is_cancelled']) {
                $rlt3['Cancellation Charge'] = $rlt['cancellation_charge'];
            }
    
            $rlt3['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt3['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
            $rlt3['Sub Total'] = $rlt['sub_total'];
        }
        }
    
        return $rlt3;
    }
    
    private function getbillingdatatrain($rlt, $i,$is_operation_agent_assigned_report = false)
    {
        $admin_id = $rlt['admin_id'];
        $rlt4 = array();
    
        $rlt4['Count'] = $i;
        $rlt4['Booking ID'] = $rlt['reference_no'];
        $rlt4['Usage Type'] = 'Train';
        $rlt4['Billing Entity'] = $rlt['billing_entity'];
        $rlt4['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
        $rlt4['Trip Type'] = 'One Way';
        $rlt4['Travel Type'] = 'Domestic';
        $rlt4['From City'] = $rlt['from_city'];
        $rlt4['To City'] = $rlt['to_city'];
        $rlt4['Departure Date'] = $this->safeDate($rlt['pickup_datetime_taxivaxi']);
    
        $rlt4['Assign Date'] = "";
        $rlt4['Assign Time'] = "";
    
        if (!empty($rlt['taxivaxi_assign_time'])) {
            $assign = explode(' ', $rlt['taxivaxi_assign_time']);
            $rlt4['Assign Date'] = $this->safeDate($assign[0]);
            $rlt4['Assign Time'] = isset($assign[1]) ? $assign[1] : '';
        }
    
        if ($rlt['is_cancelled']) {
            $rlt4['Booking Status'] = 'Booking Cancelled';
        } else {
            $rlt4['Booking Status'] = 'Booking Confirmed';
        }
    
        if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL)
            $rlt4['Booking Status'] = 'Billing Data sent for Verification';
        if($rlt['bill_status']==1)
            $rlt4['Booking Status'] = 'Billing Data Verified';
        if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
            $rlt4['Booking Status'] = 'Billed';
    
        $rlt4['SPOC Name'] = $rlt['user_name'];
        $rlt4['No Of Users'] = $rlt['no_of_seats'];
        
        if($admin_id == '637'){
            $rlt2['Project Name'] = $rlt['tr_no'];
        }
    
        $passenger_name = '';
        $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid, d.name as designation 
            FROM people_train_bookings pb 
            LEFT JOIN people p ON pb.people_id = p.id 
            LEFT JOIN designations d ON d.id = p.designation 
            WHERE pb.booking_id = '" . $rlt['id'] . "'");
    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
            // if($rlt3['designation']){
            //     $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] . "), ";
            // } else {
            //     $passenger_names .= $rlt3['people_name'] . ", ";
            // }
            
            $employee_id = $rlt3['people_cid']; // Employee ID field
        
            if (!empty($rlt3['designation'])) {
                $passenger_name .= $rlt3['people_name'] . ' (' .
                                   $rlt3['designation'] . '), ';
            } else {
                $passenger_name .= $rlt3['people_name'] . ', ';
            }
        }
    
        $rlt4['User Name'] = rtrim($passenger_name, ", ");
        $rlt4['Train/ Flight/ Bus Name'] = $rlt['train_name'];
        $rlt4['Quota Used'] = $rlt['quota'];
        $rlt4['Seat Type'] = $rlt['coach_type_allocated'];
        // $rlt4['Booking and Cancellation Email Status'] = $rlt['review_status'];
    
        $surcharge = $rlt['surcharge'];
        $rlt4['Total Price'] = $rlt['total'];
        $rlt4['Cancellation Charge'] = 'NA';
    
        if ($rlt['is_cancelled']) {
            $rlt4['Cancellation Charge'] = $rlt['cancellation_charge'];
            $rlt4['Total Price'] = $rlt['cancellation_charge'] + $surcharge;
        }
        if ($is_operation_agent_assigned_report) {
            $rlt4['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt4['Sub Total'] = $rlt4['Total Price'] + $rlt['taxivaxi_charge'];
        }else{
            if($admin_id == '13'){
                $rlt4['Management Fee'] = $rlt['taxivaxi_charge'];
                $rlt4['Sub Total'] = $rlt4['Total Price'] + $rlt['taxivaxi_charge'];
            } else {
                $rlt4['Management Fee'] = $rlt['taxivaxi_charge'];
                $rlt4['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
                $rlt4['Sub Total'] = $rlt['sub_total'];
            }
        }
    
        return $rlt4;
    }
    
    private function getbillingdatabus($rlt, $i,$is_operation_agent_assigned_report = false)
    {
        $admin_id = $rlt['admin_id'];
        $rlt5 = array();
    
        $rlt5['Count'] = $i;
        $rlt5['Booking ID'] = $rlt['reference_no'];
        $rlt5['Usage Type'] = 'Bus';
        $rlt5['Billing Entity'] = $rlt['billing_entity'];
        $rlt5['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
        $rlt5['Trip Type'] = 'One Way';
        $rlt5['Travel Type'] = 'Domestic';
        $rlt5['From City'] = mysqli_escape_string($this->db, $rlt['pickup_city']);
        $rlt5['To City'] = mysqli_escape_string($this->db, $rlt['drop_city']);
        $rlt5['Departure Date'] = $this->safeDate($rlt['pickup_datetime_taxivaxi']);
    
        $rlt5['Assign Date'] = "";
        $rlt5['Assign Time'] = "";
    
        if (!empty($rlt['taxivaxi_assign_time'])) {
            $assign = explode(' ', $rlt['taxivaxi_assign_time']);
            $rlt5['Assign Date'] = $this->safeDate($assign[0]);
            $rlt5['Assign Time'] = isset($assign[1]) ? $assign[1] : '';
        }
    
        if ($rlt['is_cancelled']) {
            $rlt5['Booking Status'] = 'Booking Cancelled';
        } else {
            $rlt5['Booking Status'] = 'Booking Confirmed';
        }
    
        if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL)
            $rlt5['Booking Status'] = 'Billing Data sent for Verification';
        if($rlt['bill_status']==1)
            $rlt5['Booking Status'] = 'Billing Data Verified';
        if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
            $rlt5['Booking Status'] = 'Billed';
    
        $rlt5['SPOC Name'] = $rlt['user_name'];
        $rlt5['No Of Users'] = $rlt['no_of_seats'];
        
        if($admin_id == '637'){
            $rlt2['Project Name'] = $rlt['tr_no'];
        }
    
        $passenger_name = '';
        $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid, d.name as designation 
            FROM people_bus_bookings pb 
            LEFT JOIN people p ON pb.people_id = p.id 
            LEFT JOIN designations d ON d.id = p.designation 
            WHERE pb.booking_id = '" . $rlt['id'] . "'");
    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
            // if($rlt3['designation']){
            //     $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] . "), ";
            // } else {
            //     $passenger_names .= $rlt3['people_name'] . ", ";
            // }
            
            $employee_id = $rlt3['people_cid']; // Employee ID field
        
            if (!empty($rlt3['designation'])) {
                $passenger_name .= $rlt3['people_name'] . ' (' .
                                   $rlt3['designation'] . '), ';
            } else {
                $passenger_name .= $rlt3['people_name'] . ', ';
            }
        }
    
        $rlt5['User Name'] = rtrim($passenger_name, ", ");
        // $rlt5['Booking and Cancellation Email Status'] = $rlt['review_status'];
        $rlt5['Train/ Flight/ Bus Name'] = mysqli_escape_string($this->db, $rlt['operator_name']);
        $rlt5['Train/ Flight/ Bus No'] = mysqli_escape_string($this->db, $rlt['ticket_number']);
        $rlt5['Seat Type'] = $rlt['bus_type_allocated'];
        $rlt5['Ticket Price'] = $rlt['total'];
        $rlt5['Cancellation Charge'] = 'NA';
    
        if ($rlt['is_cancelled']) {
            $rlt5['Cancellation Charge'] = $rlt['cancellation_charge'];
        }
        if ($is_operation_agent_assigned_report) {
            $rlt5['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt5['Sub Total'] = $rlt['total'] + $rlt['taxivaxi_charge'];
        }else{
        if($admin_id == '13'){
            $rlt5['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt5['Sub Total'] = $rlt['total'] + $rlt['taxivaxi_charge'];
        } else {
            $rlt5['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt5['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
            $rlt5['Sub Total'] = $rlt['sub_total'];
        }
        }
    
        return $rlt5;
    }
    
    private function getbillingdatacab($rlt, $i)
    {
        $admin_id = $rlt['admin_id'];
        $rlt6 = array();
    
        $rlt6['Count'] = $i;
        $rlt6['Booking ID'] = $rlt['booking_id'];
        $rlt6['Usage Type'] = 'Cab';
        $rlt6['Billing Entity'] = $rlt['billing_entity'];
        $rlt6['Booking Date'] = $this->safeDate($rlt['booking_date']);
        $rlt6['Trip Type/ Package Name'] = $rlt['package_name'];
    
        $rlt6['Travel Type'] = 'NA';
    
        switch($rlt['tour_type']){
            case '0': $rlt6['Travel Type'] = 'Radio'; break;
            case '1': $rlt6['Travel Type'] = 'Local'; break;
            case '2': $rlt6['Travel Type'] = 'Outstation'; break;
        }
    
        $rlt6['City'] = $rlt['city'];
    
        $pickup_datetime = $rlt['pickup_datetime'];
        $pickup_date = explode(' ', $pickup_datetime)[0];
        $rlt6['Departure Date'] = $this->safeDate($pickup_date);
    
        if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2'){
            $rlt6['Booking Status'] = 'Booking Cancelled';
        } else {
            $rlt6['Booking Status'] = 'Booking Confirmed';
        }
    
        if($rlt['bill_status']==0 && $rlt['bill_status']!=NULL)
            $rlt6['Booking Status'] = 'Billing Data sent for Verification';
        if($rlt['bill_status']==1)
            $rlt6['Booking Status'] = 'Billing Data Verified';
        if($rlt['bill_status']==6 || $rlt['bill_status']==7 || $rlt['bill_status']==2 || $rlt['bill_status']==3 || $rlt['bill_status']==4)
            $rlt6['Booking Status'] = 'Billed';
    
        $rlt6['Assign Date'] = "";
        $rlt6['Assign Time'] = "";
    
        if (!empty($rlt['assign_date'])) {
            $assign = explode(' ', $rlt['assign_date']);
            $rlt6['Assign Date'] = $this->safeDate($assign[0]);
            $rlt6['Assign Time'] = isset($assign[1]) ? $assign[1] : '';
        }
    
        $rlt6['SPOC Name'] = $rlt['user_name'];
        $rlt6['No. Of Users'] = $rlt['no_of_seats'];
        
        if($admin_id == '637'){
            $rlt2['Project Name'] = $rlt['tr_no'];
        }
        
        $rlt6['Vehicle Type'] = $rlt['taxi_type'];
    
        $passenger_names = '';
        $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, d.name as designation 
            FROM people_bookings pb 
            LEFT JOIN people p ON pb.people_id = p.id 
            LEFT JOIN designations d ON d.id = p.designation 
            WHERE pb.booking_id = '" . $rlt['id'] . "'");
    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
            // if($rlt3['designation']){
            //     $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['designation'] . "), ";
            // } else {
            //     $passenger_names .= $rlt3['people_name'] . ", ";
            // }
            
            $employee_id = $rlt3['people_cid']; // Employee ID field
        
            if (!empty($rlt3['designation'])) {
                $passenger_names .= $rlt3['people_name'] . ' (' .
                                   $rlt3['designation'] . '), ';
            } else {
                $passenger_names .= $rlt3['people_name'] . ', ';
            }
        }
    
        $rlt6['User Name'] = rtrim($passenger_names, ", ");
        // $rlt6['Booking and Cancellation Email Status'] = $rlt['review_status'];
        $rlt6['Pickup Location'] = $rlt['pickup_location'];
        $rlt6['Actual Pickup Date'] = 'NA';
        $rlt6['Actual Pickup Time'] = 'NA';
        $rlt6['Drop Date'] = '';
        $rlt6['Drop Time'] = '';
    
        if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {
            $rlt6['Actual Pickup Date'] = $this->safeDate($rlt['pickup_date']);
            $rlt6['Actual Pickup Time'] = $rlt['pickup_time'];
            $rlt6['Drop Date'] = $this->safeDate($rlt['drop_date']);
            $rlt6['Drop Time'] = $rlt['drop_time'];
        }
    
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
        $regular_driver_charge = $driver_charge_per_day * $rlt['hours_done'];
    
        if($rlt['extra_driver_allowance'] > 0){
            $extra_driver_charge_per_day = $rlt['extra_driver_allowance'] - $driver_charge_per_day;
            $extra_driver_charge = $extra_driver_charge_per_day * $rlt['hours_done'];
        } else {
            $regular_driver_charge = $rlt['driver'];
            $extra_driver_charge = '0';
        }
    
        $rlt6['Regular Driver Charge'] = $regular_driver_charge;
        $rlt6['Extra Driver Allowance'] = $extra_driver_charge;
        $rlt6['Cancellation Charge'] = $rlt['cancellation_charge'];
    
        $rlt6['Other Extras (Toll, Parking, etc.)'] = "";
        if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
            $rlt6['Other Extras (Toll, Parking, etc.)'] = $rlt['extras'];
        }
    
        $rlt6['Total Base Amount'] = $rlt['base_rate'] + $rlt['extra_hours_charge'] + $rlt['extra_kms_charge'] + $regular_driver_charge + $extra_driver_charge + $rlt['extras'];
        $rlt6['GST'] = $rlt['taxivaxi_tax_charge'] + $rlt['tax'];
        $rlt6['Total Amount'] = $rlt6['Total Base Amount'] + $rlt['taxivaxi_tax_charge'] + $rlt['tax'];
    
        if($admin_id == '13'){
            $rlt6['Sub Total'] = $rlt6['Total Amount'];
        } else {
            $rlt6['Sub Total'] = $rlt6['Total Amount'];
        }
    
        return $rlt6;
    }
    
    private function getBillingReport()
    {
        
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
       
        $services_billed_arrays = $this->_request['services_billed'];
        
        $admin_id = $this->_request['company_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $filter_status_type = $this->_request['filter_status_type'];
        
        $date_type = $this->_request['date_type'];
        
        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }


        $todate = $this->_request['to_date'];
        $subject = "Billing Report From {$from_date} to {$todate}";
        
        $from_date_obj = new DateTime($from_date);
        $to_date_obj = new DateTime($to_date);
        
        // Format the dates to the desired format
        $formatted_from_date = $from_date_obj->format('d M Y');
        $formatted_to_date = $to_date_obj->format('d M Y');
        
        $dashboard_heading = "Billing Period {$formatted_from_date} to {$formatted_to_date}";

        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date, status) 
        VALUES ('$taxivaxi_admin_id','$subject','$from_date','$to_date', 'Report is Being Downloaded')");

        if (!mysqli_error($this->db)) {
            $inserted_id = mysqli_insert_id($this->db);
        }
       

        try {
            
        
            // $result = array();
            
            $result = ['Flight' => [], 'Hotel' => [],'Train' => [],'Bus' => [],'Cab' => [],'Total' => []];
            $total=array();
            
            $query = "SELECT corporate_name from admins where id='$admin_id'";
            $sql = mysqli_query($this->db, $query);
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $total['Billing Entity'] = $rlt['corporate_name'];
            
            $is_kama_client = ($admin_id == '56');
            $is_dexit_client = ($admin_id == '89');
            
            if ($is_kama_client) {
                $result = array(
                    'Kama Billing' => array()
                );
            } elseif ($is_dexit_client) {
                // DexIT's billing dump is a hotel-only format supplied by the client.
                $result = array('DexIT Hotel Billing' => array());
                $services_billed_arrays = array('4');
            }
            
               
            foreach($services_billed_arrays as $services_billed_array){
               
                if($services_billed_array == '1'){
                    $query = "SELECT b.admin_id,b.id,ta.username as created_by,tc.username as assign_by,tar.username `rejected_by`,b.assessment_city, b.tr_no, b.portal_used, b.booking_email,b.cancelled_email,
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
                    DATE(bill.created_at) `bill_date`, fc.refund_amount, fcp.date_change_charges, fcp.seat_charges, 
                    fcp.meal_charges, fcp.extra_baggage_charges, fcp.fast_forward_charges, fcp.vip_service_charges, 
                    fc.date_change_charges `cancel_date_change_charges`,fc.seat_charges `cancel_seat_charges`, 
                    fc.meal_charges `cancel_meal_charges`, fc.extra_baggage_charges `cancel_extra_baggage_charges`, 
                    fc.fast_forward_charges `cancel_fast_forward_charges`, fc.vip_service_charges `cancel_vip_service_charges`, 
                    a.corporate_name, b.billing_entity,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason` ,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
                    ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,
                    IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason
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
                    LEFT JOIN (
                        SELECT review_log.*
                        FROM booking_review_acknowledgements review_log
                        INNER JOIN (
                            SELECT service_type, booking_id, MAX(id) AS latest_id
                            FROM booking_review_acknowledgements
                            GROUP BY service_type, booking_id
                        ) latest_review
                            ON latest_review.latest_id = review_log.id
                    ) review
                        ON review.service_type = 'flight'
                        AND review.booking_id = b.id
                    where 1  and b.is_deleted = 0 and i.status NOT IN (8) and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date' ";

                    if ($admin_id != 'all') {
                        $query .= " and b.admin_id = '$admin_id'";
                    }
                    
                    $query .= " group by b.id order by b.id asc";
                    
                    // var_dump($query);die;
                    $sql = mysqli_query($this->db, $query);
                    
                    $totalSubTotal = 0;
                    if (mysqli_num_rows($sql) > 0) {
                        $i =0;
                        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $i++;
                                
                                $rlt2 = $this->getbillingdataflight($rlt, $i);
                                
                                if ($is_kama_client) {
                                    $rlt2 = $this->getbillingdatakamaflight($rlt, $i);
                                    
                                }
                                
                                // var_dump($rlt2);die;
                                
                                if(empty($filter_status_type) || $filter_status_type == 'All'){
                                    $totalSubTotal += $rlt2['Sub Total'];
                                    $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
                                }elseif($filter_status_type=='Booking Pending for Billing'){
                                    if($rlt2['Booking Status']!='Billed' && $rlt2['Booking Status']!='Billing Data Verified'){
                                        $totalSubTotal += $rlt2['Sub Total'];
                                        $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
                                    }
                                }else{
                                    if($filter_status_type==$rlt2['Booking Status']){
                                        $totalSubTotal += $rlt2['Sub Total'];
                                        $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
                                    }
                                        
                                }
                        }
                        
                    }
                    
                    
                    $lastRow = array(
                        'Count' => $i,
                        'Actual Booking ID' => '',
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
                        // 'Booking and Cancellation Email Status' => '',
                        'Refund Amount',
                        'Ticket Price' => '',
                        'Cancellation Charge' => '',
                        'Management Fee' => '',
                        'GST (@ 18%)' => '',
                        'Sub Total' => $totalSubTotal  
                    );
                    
                    
                
                    if (!$is_kama_client) {
                        array_push($result['Flight'], $lastRow);
                    }
                    $total['Flight Count'] = $i;
                    $total['Flight Charges'] = $totalSubTotal;

                    
                }else if($services_billed_array == '4'){
                    
                    $query = "SELECT b.admin_id,b.id,b.hotel_id,taa.username `assigned_by`,tar.username `rejected_by`,b.hotel_type, b.booking_email,b.cancelled_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.reason_booking, b.city, b.tba_update_date, b.taxivaxi_assign_time, "
                    . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type, "
                    . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "
                    . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "
                    . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "
                    . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, DATE(i.created) `invoice_created`, i.seller_voucher, i.hotel_voucher, i.voucher, i.vendor_gst_bill_voucher, i.commission_earned, i.sub_total, "
                    . "bills.bill_reference_no, DATE(bills.created_at) `bill_date`, b.billing_entity, a.corporate_name, "
                    . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, "
                    . "b.status `booking_status`, i.status invoice_status, tac.username `created_by`, b.is_prepaid_booking, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status,ob.bill_generated_at,GROUP_CONCAT(DISTINCT ob.tax_invoice_id) tax_invoice_ids,GROUP_CONCAT(DISTINCT ob.reimbursement_invoice_id) reimbursement_invoice_ids,GROUP_CONCAT(DISTINCT ob.bill_date) bill_dates,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no, s.name state, IFNULL(GROUP_CONCAT(DISTINCT trm.username ORDER BY trm.username SEPARATOR ', '), '') RM_details, IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
                    . "FROM hotel_bookings `b` "
                    . "INNER JOIN admins `a` ON b.admin_id = a.id "
                    . "LEFT JOIN cities c ON c.id=b.city_id LEFT JOIN states s ON s.id=c.state_id "
                    . "LEFT JOIN hotel_invoice `i` on b.id = i.booking_id "
                    . "LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id "
                    . "LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id "
                    . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
                    . "INNER JOIN users `u` on b.user_id = u.id "
                    . "LEFT JOIN taxivaxi_admins trm ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids<>'' AND FIND_IN_SET(trm.id,u.hotel_rm_ids)>0 "
                    . "LEFT JOIN bills on bills.id = i.bill_id 
                        LEFT JOIN tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                        LEFT JOIN proforma_invoices `pi` ON pi.id = i.pi_id 
                        LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
                        LEFT JOIN (
                        SELECT review_log.*
                        FROM booking_review_acknowledgements review_log
                        INNER JOIN (
                            SELECT service_type, booking_id, MAX(id) AS latest_id
                            FROM booking_review_acknowledgements
                            GROUP BY service_type, booking_id
                        ) latest_review
                            ON latest_review.latest_id = review_log.id
                    ) review
                        ON review.service_type = 'hotel'
                        AND review.booking_id = b.id "
                    . "WHERE i.status NOT IN (8)  and b.is_deleted = 0 and b.is_assign = 1 AND b.arrival_datetime between '$from_date' and '$to_date'";
                
                    if ($admin_id != 'all') {
                        $query .= " AND b.admin_id = '$admin_id'";
                    }
                
                    $query .= " group by b.id ORDER BY b.id";
                    $sql = mysqli_query($this->db, $query);
                    $i = 0;
                    $totalSubTotal=0;
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $i++;
                        
                        
                        
                        $rlt3 = $this->getbillingdatahotel($rlt, $i);
                        
                        if ($is_kama_client) {
                            $rlt3 = $this->getbillingdatakamahotel($rlt, $i);
                        } elseif ($is_dexit_client) {
                            $rlt3 = $this->getbillingdatadexithotel($rlt, $i);
                        }
                        
                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                            $totalSubTotal +=$rlt3['Sub Total'];
                            if ($is_dexit_client) array_push($result['DexIT Hotel Billing'], $rlt3);
                            else $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
                        }elseif($filter_status_type=='Booking Pending for Billing'){
                            if($rlt3['Booking Status']!='Billed' && $rlt3['Booking Status']!='Billing Data Verified'){
                                $totalSubTotal +=$rlt3['Sub Total'];
                                if ($is_dexit_client) array_push($result['DexIT Hotel Billing'], $rlt3);
                                else $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
                            }
                        }else{
                            if($filter_status_type==$rlt3['Booking Status']){
                                $totalSubTotal +=$rlt3['Sub Total'];
                                if ($is_dexit_client) array_push($result['DexIT Hotel Billing'], $rlt3);
                                else $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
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
                        // 'Booking and Cancellation Email Status' => '',
                        'No. of Nights' => '',
                        'Per Night Price' => '',
                        'Total Room Price' => '',
                        'Tax On Room Price' => '',
                        'Cancellation Charge' => '',
                        'Management Fee' => '',
                        'GST (@ 18%)' => '',
                        'Sub Total' => $totalSubTotal  
                    );
                
                    if (!$is_kama_client && !$is_dexit_client) {
                        array_push($result['Hotel'], $lastRow2);
                    }
                    $total['Hotel Count'] = $i;
                    $total['Hotel Charges'] = $totalSubTotal;
                }else if($services_billed_array == '2'){
                    
                    $query = "SELECT b.admin_id,b.id,ta.username `assigned_by`,tar.username `rejected_by`,b.reference_no, b.from_city, b.to_city, b.pickup_datetime_taxivaxi, b.no_of_seats, "
                            . "b.boarding_point_taxivaxi, b.booking_datetime, b.train_number, b.train_name,b.taxivaxi_assign_time, "
                            . "b.pnr_number, b.coach_type_allocated, b.quota, b.tr_no, b.assessment_code, u.user_name, "
                            . "i.vendor_gst_id,i.status as train_invoice_status, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,"
                            . "i.total_ex_tax, i.total_ex_surcharge, i.surcharge, i.total, i.taxivaxi_charge, "
                            . "i.taxivaxi_tax_charge, i.sub_total, i.created `invoice_created`, i.is_cancelled, "
                            . "i.cancellation_charge, b.billing_entity, a.corporate_name, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
                            . "from train_bookings `b` "
                            . "INNER JOIN admins `a` ON b.admin_id = a.id "
                            . "inner join users `u` on b.user_id = u.id "
                            . "left join taxivaxi_admins `ta` on b.last_assign_by = ta.id "
                            . "left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
                            . "inner join train_invoice `i` on b.invoice_id = i.id 
                                left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                left join proforma_invoices `pi` ON pi.id = i.pi_id
                                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
                                LEFT JOIN (
                                SELECT review_log.*
                                FROM booking_review_acknowledgements review_log
                                INNER JOIN (
                                    SELECT service_type, booking_id, MAX(id) AS latest_id
                                    FROM booking_review_acknowledgements
                                    GROUP BY service_type, booking_id
                                ) latest_review
                                    ON latest_review.latest_id = review_log.id
                            ) review
                                ON review.service_type = 'train'
                                AND review.booking_id = b.id "
                            . "where 1 and i.status NOT IN (8)  and b.is_deleted = 0 and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date' ";
            
                    if ($admin_id != 'all') {
                        $query .= " and b.admin_id = '$admin_id'";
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
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $i++;
                        
                        $rlt4 = $this->getbillingdatatrain($rlt, $i);
                        
                        if ($is_kama_client) {
                            $rlt4 = $this->getbillingdatakamatrain($rlt, $i);
                        }
                            
                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                            $totalSubTotal +=$rlt4['Sub Total'];
                            // array_push($result['Train'], $rlt4);
                            $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
                        }elseif($filter_status_type=='Booking Pending for Billing'){
                            if($rlt4['Booking Status']!='Billed' && $rlt4['Booking Status']!='Billing Data Verified'){
                                $totalSubTotal +=$rlt4['Sub Total'];
                                $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
                                // array_push($result['Train'], $rlt4); 
                            }
                        }else{
                            if($filter_status_type==$rlt4['Booking Status']){
                                $totalSubTotal +=$rlt4['Sub Total'];
                                // array_push($result['Train'], $rlt4);
                                $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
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
                        // 'Booking and Cancellation Email Status' => '',
                        'Total Price' => '',
                        'Cancellation Charge' => '',
                        'Management Fee' => '',
                        'GST (@ 18%)' => '',
                        'Sub Total' => $totalSubTotal  
                    );
                
                    if (!$is_kama_client) {
                        array_push($result['Train'], $lastRow3);
                    }
                    
                    
                    $total['Train Count'] = $i;
                    $total['Train Charges'] = $totalSubTotal;
                }
                else if($services_billed_array == '3'){
                    
                    $query = "SELECT b.admin_id,b.id, b.reference_no,ta.username as assigned_by,tar.username `rejected_by`, b.pickup_city, b.drop_city, b.booking_datetime, "
                            . "b.pickup_datetime_taxivaxi, b.boarding_point_taxivaxi, b.portal_used, b.operator_name,b.taxivaxi_assign_time, "
                            . "b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.no_of_seats,  "
                            . "b.assessment_code, u.user_name, i.vendor_gst_id, "
                            . "i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, "
                            . "i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, "
                            . "i.operator_commission, i.operator_commission_is_percent, i.created `invoice_created`,"
                            . "i.is_cancelled, i.cancellation_charge, a.corporate_name, b.billing_entity, "
                            . "bills.bill_reference_no, bills.created_at `bill_date`, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
                            . "FROM bus_bookings `b` "
                            . "INNER JOIN admins `a` ON b.admin_id = a.id "
                            . "INNER JOIN users `u` on u.id = b.user_id "
                            . "LEFT JOIN bus_invoice `i` on b.invoice_id = i.id 
                                left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                left join proforma_invoices `pi` ON pi.id = i.pi_id "
                            . "LEFT JOIN bills ON bills.id = i.bill_id "
                            . "LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id "
                            . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
                            LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
                            LEFT JOIN (
                        SELECT review_log.*
                        FROM booking_review_acknowledgements review_log
                        INNER JOIN (
                            SELECT service_type, booking_id, MAX(id) AS latest_id
                            FROM booking_review_acknowledgements
                            GROUP BY service_type, booking_id
                        ) latest_review
                            ON latest_review.latest_id = review_log.id
                    ) review
                        ON review.service_type = 'bus'
                        AND review.booking_id = b.id "
                            . "WHERE i.status NOT IN (8)  and b.is_deleted = 0 and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date'";
            
                    if ($admin_id != 'all') {
                        $query .= " and b.admin_id = '$admin_id'";
                    }
                    $query .= " group by b.id ORDER BY b.id";
                    
                    $sql = mysqli_query($this->db, $query);
                    $i=0;
                    $totalSubTotal=0;
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $i++;
                        
                        $rlt5 = $this->getbillingdatabus($rlt, $i);
                        
                        if ($is_kama_client) {
                            $rlt5 = $this->getbillingdatakamabus($rlt, $i);
                        }

                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                            $totalSubTotal +=$rlt5['Sub Total'];
                            $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
                        }elseif($filter_status_type=='Booking Pending for Billing'){
                            if($rlt5['Booking Status']!='Billed' && $rlt5['Booking Status']!='Billing Data Verified'){
                                $totalSubTotal +=$rlt5['Sub Total'];
                                $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
                            }
                        }else{
                            if($filter_status_type==$rlt5['Booking Status']){
                                $totalSubTotal +=$rlt5['Sub Total'];
                                $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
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
                        // 'Booking and Cancellation Email Status' => '',
                        'Train/ Flight/ Bus Name' => '',
                        'Train/ Flight/ Bus No' => '',
                        'Seat Type' => '',
                        'Ticket Price' => '',
                        'Cancellation Charge' => '',
                        'Management Fee' => '',
                        'GST (@ 18%)' => '',
                        'Sub Total' => $totalSubTotal  
                    );
                
                    if (!$is_kama_client) {
                        array_push($result['Bus'], $lastRow4);
                    }
                    
                    $total['Bus Count'] = $i;
                    
                    $total['Bus Charges'] = $totalSubTotal;
                }
                else if($services_billed_array == '5'){
                    
                   $query = "SELECT b.admin_id,b.assessment_city, b.id, b.booking_email,b.cancelled_email, b.booking_type, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, 
            			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
            			g.group_name,sg.subgroup_name,u.user_name,u.user_cid, i.status, b.extra_driver_allowance, a.corporate_name,
            			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,
                                    i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,
                                    i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,
                                    i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
                                    i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`,i.cancellation_charge,
                                    DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`,
                                     oi.total_ex_tax `vendor_total_ex_tax`, oi.extras `vendor_extras`, oi.tax `vendor_tax`, 
                        tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`, s.name `state_name`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,
                        IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason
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
                        LEFT JOIN (
                        SELECT review_log.*
                            FROM booking_review_acknowledgements review_log
                            INNER JOIN (
                                SELECT service_type, booking_id, MAX(id) AS latest_id
                                FROM booking_review_acknowledgements
                                GROUP BY service_type, booking_id
                            ) latest_review
                                ON latest_review.latest_id = review_log.id
                        ) review
                            ON review.service_type = 'taxi'
                            AND review.booking_id = b.id
            			where 1 and i.status NOT IN (8)  and b.is_deleted = 0 and b.is_assign = 1 and b.pickup_datetime between '$from_date' and '$to_date'";
            			
                        if($admin_id != 'all')
                            $query .= " and b.admin_id = '$admin_id'";
            
                        
                        $query .= " group by b.id order by b.id asc";
                    $sql = mysqli_query($this->db, $query);
                    $i=0;
                    $totalSubTotal=0;
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $i++;
                        $rlt6 = $this->getbillingdatacab($rlt, $i);
                         
                        if ($is_kama_client) {
                            $rlt6 = $this->getbillingdatakamacab($rlt, $i);
                        }
                            
                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                            $totalSubTotal += $rlt6['Total Amount'];
                            $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
                        }elseif($filter_status_type=='Booking Pending for Billing'){
                            if($rlt6['Booking Status']!='Billed' && $rlt6['Booking Status']!='Billing Data Verified'){
                                $totalSubTotal += $rlt6['Total Amount'];
                                $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
                            }
                        }else{
                            if($filter_status_type==$rlt6['Booking Status']){
                                $totalSubTotal += $rlt6['Total Amount'];
                                $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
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
                        // 'Booking and Cancellation Email Status' => '',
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
                        'Cancellation Charge' => '',
                        'Sub Total' => '',
                        'Other Extras (Toll, Parking, etc.)' => '',
                        'Total Base Amount' => '',
                        'GST' => '',
                        'Total Amount' => $totalSubTotal  
                    );
                
                    if (!$is_kama_client) {
                        array_push($result['Cab'], $lastRow5);
                    }
                    
                    $total['Cab Count'] = $i;
                    $total['Cab Charges'] = $totalSubTotal;
                }
                else if($services_billed_array == '6'){
              
                $query = "SELECT b.admin_id,b.id,ta.username as created_by,tc.username as assign_by,tar.username `rejected_by`,b.assessment_city, b.tr_no, b.portal_used, b.booking_email,b.cancelled_email,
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
                    DATE(bill.created_at) `bill_date`, fc.refund_amount, fcp.date_change_charges, fcp.seat_charges, 
                    fcp.meal_charges, fcp.extra_baggage_charges, fcp.fast_forward_charges, fcp.vip_service_charges, 
                    fc.date_change_charges `cancel_date_change_charges`,fc.seat_charges `cancel_seat_charges`, 
                    fc.meal_charges `cancel_meal_charges`, fc.extra_baggage_charges `cancel_extra_baggage_charges`, 
                    fc.fast_forward_charges `cancel_fast_forward_charges`, fc.vip_service_charges `cancel_vip_service_charges`, 
                    a.corporate_name, b.billing_entity,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,
                    IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason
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
                   LEFT JOIN (
                        SELECT review_log.*
                        FROM booking_review_acknowledgements review_log
                        INNER JOIN (
                            SELECT service_type, booking_id, MAX(id) AS latest_id
                            FROM booking_review_acknowledgements
                            GROUP BY service_type, booking_id
                        ) latest_review
                            ON latest_review.latest_id = review_log.id
                    ) review
                        ON review.service_type = 'flight'
                        AND review.booking_id = b.id 
                    where 1 and i.status NOT IN (8)  and b.is_deleted = 0 and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date' ";

                    if ($admin_id != 'all') {
                        $query .= " and b.admin_id = '$admin_id'";
                    }
        
        
                    $query .= " group by b.id order by b.id asc";
                    $sql = mysqli_query($this->db, $query);
                    
                    $totalSubTotal = 0;
           
                    if (mysqli_num_rows($sql) > 0) {
                        $i =0;
                        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $i++;
                            
                                $rlt2 = $this->getbillingdataflight($rlt, $i);
                                
                                if ($is_kama_client) {
                                    $rlt2 = $this->getbillingdatakamaflight($rlt, $i);
                                    
                                }
                                
                                // var_dump($rlt2);die;
                                
                                if(empty($filter_status_type) || $filter_status_type == 'All'){
                                    $totalSubTotal += $rlt2['Sub Total'];
                                    $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
                                }elseif($filter_status_type=='Booking Pending for Billing'){
                                    if($rlt2['Booking Status']!='Billed' && $rlt2['Booking Status']!='Billing Data Verified'){
                                        $totalSubTotal += $rlt2['Sub Total'];
                                        $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
                                    }
                                }else{
                                    if($filter_status_type==$rlt2['Booking Status']){
                                        $totalSubTotal += $rlt2['Sub Total'];
                                        $this->pushBillingRow($is_kama_client, $result, 'Flight', $rlt2);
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
                        // 'Booking and Cancellation Email Status' => '',
                        'Ticket Price' => '',
                        'Cancellation Charge' => '',
                        'Management Fee' => '',
                        'GST (@ 18%)' => '',
                        'Sub Total' => $totalSubTotal  
                    );
                
                    array_push($result['Flight'], $lastRow);
                    $total['Flight Count'] = $i;
                    $total['Flight Charges'] = $totalSubTotal;
                    
                    $query = "SELECT b.admin_id,b.id,taa.username `assigned_by`,tar.username `rejected_by`,b.hotel_type, b.booking_email,b.cancelled_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.city, b.tba_update_date, b.taxivaxi_assign_time, "
                    . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type,"
                    . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "
                    . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "
                    . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "
                    . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, DATE(i.created) `invoice_created`, i.seller_voucher, i.hotel_voucher, i.commission_earned, i.sub_total, "
                    . "bills.bill_reference_no, DATE(bills.created_at) `bill_date`, b.billing_entity, a.corporate_name, "
                    . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, "
                    . "b.status `booking_status`, tac.username `created_by`, b.is_prepaid_booking, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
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
                        LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
                        LEFT JOIN (
                        SELECT review_log.*
                        FROM booking_review_acknowledgements review_log
                        INNER JOIN (
                            SELECT service_type, booking_id, MAX(id) AS latest_id
                            FROM booking_review_acknowledgements
                            GROUP BY service_type, booking_id
                        ) latest_review
                            ON latest_review.latest_id = review_log.id
                    ) review
                        ON review.service_type = 'hotel'
                        AND review.booking_id = b.id "
                    . "WHERE i.status NOT IN (8)  and b.is_deleted = 0 and b.is_assign = 1 AND i.status != 8 AND b.arrival_datetime between '$from_date' and '$to_date'";
                
                    if ($admin_id != 'all') {
                        $query .= " AND b.admin_id = '$admin_id'";
                    }
                
                    $query .= " group by b.id ORDER BY b.id";
                    $sql = mysqli_query($this->db, $query);
                    $i = 0;
                    $totalSubTotal=0;
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $i++;
                        
                        $rlt3 = $this->getbillingdatahotel($rlt, $i);
                        
                        if ($is_kama_client) {
                            $rlt3 = $this->getbillingdatakamahotel($rlt, $i);
                        }
                        
                        // var_dump($rlt3);die;
                        
                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                            $totalSubTotal +=$rlt3['Sub Total'];
                            $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
                        }elseif($filter_status_type=='Booking Pending for Billing'){
                            if($rlt3['Booking Status']!='Billed' && $rlt3['Booking Status']!='Billing Data Verified'){
                                $totalSubTotal +=$rlt3['Sub Total'];
                                $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
                            }
                        }else{
                            if($filter_status_type==$rlt3['Booking Status']){
                                $totalSubTotal +=$rlt3['Sub Total'];
                                $this->pushBillingRow($is_kama_client, $result, 'Hotel', $rlt3);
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
                        // 'Booking and Cancellation Email Status' => '',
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
                    
                    
                     $query = "SELECT b.admin_id,b.id,ta.username `assigned_by`,tar.username `rejected_by`,b.reference_no, b.from_city, b.to_city, b.pickup_datetime_taxivaxi, b.no_of_seats, "
                            . "b.boarding_point_taxivaxi, b.booking_datetime, b.train_number, b.train_name,b.taxivaxi_assign_time, "
                            . "b.pnr_number, b.coach_type_allocated, b.quota, b.tr_no, b.assessment_code, u.user_name, "
                            . "i.vendor_gst_id,i.status as train_invoice_status, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,"
                            . "i.total_ex_tax, i.total_ex_surcharge, i.surcharge, i.total, i.taxivaxi_charge, "
                            . "i.taxivaxi_tax_charge, i.sub_total, i.created `invoice_created`, i.is_cancelled, "
                            . "i.cancellation_charge, b.billing_entity, a.corporate_name, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
                            . "from train_bookings `b` "
                            . "INNER JOIN admins `a` ON b.admin_id = a.id "
                            . "inner join users `u` on b.user_id = u.id "
                            . "left join taxivaxi_admins `ta` on b.last_assign_by = ta.id "
                            . "left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
                            . "inner join train_invoice `i` on b.invoice_id = i.id 
                                left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                left join proforma_invoices `pi` ON pi.id = i.pi_id
                                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
                                LEFT JOIN (
                        SELECT review_log.*
                        FROM booking_review_acknowledgements review_log
                        INNER JOIN (
                            SELECT service_type, booking_id, MAX(id) AS latest_id
                            FROM booking_review_acknowledgements
                            GROUP BY service_type, booking_id
                        ) latest_review
                            ON latest_review.latest_id = review_log.id
                    ) review
                        ON review.service_type = 'train'
                        AND review.booking_id = b.id "
                            . "where 1  and b.is_deleted = 0 and i.status NOT IN (8) and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date' ";
            
                    if ($admin_id != 'all') {
                        $query .= " and b.admin_id = '$admin_id'";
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
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $i++;
                        $rlt4 = $this->getbillingdatatrain($rlt, $i);
                        
                        if ($is_kama_client) {
                            $rlt4 = $this->getbillingdatakamatrain($rlt, $i);
                        }
                            
                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                            $totalSubTotal +=$rlt4['Sub Total'];
                            // array_push($result['Train'], $rlt4);
                            $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
                        }elseif($filter_status_type=='Booking Pending for Billing'){
                            if($rlt4['Booking Status']!='Billed' && $rlt4['Booking Status']!='Billing Data Verified'){
                                $totalSubTotal +=$rlt4['Sub Total'];
                                $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
                                // array_push($result['Train'], $rlt4); 
                            }
                        }else{
                            if($filter_status_type==$rlt4['Booking Status']){
                                $totalSubTotal +=$rlt4['Sub Total'];
                                // array_push($result['Train'], $rlt4);
                                $this->pushBillingRow($is_kama_client, $result, 'Train', $rlt4);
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
                        // 'Booking and Cancellation Email Status' => '',
                        'Total Price' => '',
                        'Cancellation Charge' => '',
                        'Management Fee' => '',
                        'GST (@ 18%)' => '',
                        'Sub Total' => $totalSubTotal  
                    );
                
                    array_push($result['Train'], $lastRow3);
                    
                    $total['Train Count'] = $i;
                    $total['Train Charges'] = $totalSubTotal;
                    
                    
                    $query = "SELECT b.admin_id,b.id, b.reference_no,ta.username as assigned_by,tar.username `rejected_by`, b.pickup_city, b.drop_city, b.booking_datetime, "
                            . "b.pickup_datetime_taxivaxi, b.boarding_point_taxivaxi, b.portal_used, b.operator_name, "
                            . "b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.no_of_seats,b.taxivaxi_assign_time,  "
                            . "b.assessment_code, u.user_name, i.vendor_gst_id, "
                            . "i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, "
                            . "i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, "
                            . "i.operator_commission, i.operator_commission_is_percent, i.created `invoice_created`,"
                            . "i.is_cancelled, i.cancellation_charge, a.corporate_name, b.billing_entity, "
                            . "bills.bill_reference_no, bills.created_at `bill_date`, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no ,IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason "
                            . "FROM bus_bookings `b` "
                            . "INNER JOIN admins `a` ON b.admin_id = a.id "
                            . "INNER JOIN users `u` on u.id = b.user_id "
                            . "LEFT JOIN bus_invoice `i` on b.invoice_id = i.id 
                                left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                left join proforma_invoices `pi` ON pi.id = i.pi_id "
                            . "LEFT JOIN bills ON bills.id = i.bill_id "
                            . "LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id "
                            . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
                             LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 
                             LEFT JOIN (
                                SELECT review_log.*
                                FROM booking_review_acknowledgements review_log
                                INNER JOIN (
                                    SELECT service_type, booking_id, MAX(id) AS latest_id
                                    FROM booking_review_acknowledgements
                                    GROUP BY service_type, booking_id
                                ) latest_review
                                    ON latest_review.latest_id = review_log.id
                            ) review
                                ON review.service_type = 'bus'
                                AND review.booking_id = b.id "
                            . "WHERE i.status NOT IN (8)  and b.is_deleted = 0 and b.is_assign = 1 and b.taxivaxi_assign_time between '$from_date' and '$to_date'";
            
                    if ($admin_id != 'all') {
                        $query .= " and b.admin_id = '$admin_id'";
                    }
                    $query .= " group by b.id ORDER BY b.id";
                    
                    // var_dump($query);die;
                    
                    $sql = mysqli_query($this->db, $query);
                    $i=0;
                    $totalSubTotal=0;
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $i++;
                        $rlt5 = $this->getbillingdatabus($rlt, $i);
                        
                        if ($is_kama_client) {
                            $rlt5 = $this->getbillingdatakamabus($rlt, $i);
                        }

                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                            $totalSubTotal +=$rlt5['Sub Total'];
                            $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
                        }elseif($filter_status_type=='Booking Pending for Billing'){
                            if($rlt5['Booking Status']!='Billed' && $rlt5['Booking Status']!='Billing Data Verified'){
                                $totalSubTotal +=$rlt5['Sub Total'];
                                $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
                            }
                        }else{
                            if($filter_status_type==$rlt5['Booking Status']){
                                $totalSubTotal +=$rlt5['Sub Total'];
                                $this->pushBillingRow($is_kama_client, $result, 'Bus', $rlt5);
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
                        // 'Booking and Cancellation Email Status' => '',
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
                    
                   $query = "SELECT b.admin_id,b.assessment_city, b.id, b.booking_email,b.cancelled_email, b.booking_type, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, 
            			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
            			g.group_name,sg.subgroup_name,u.user_name,u.user_cid, i.status, b.extra_driver_allowance, a.corporate_name, 
            			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,
                                    i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,
                                    i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,
                                    i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
                                    i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`, i.cancellation_charge,
                                    DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`,
                                     oi.total_ex_tax `vendor_total_ex_tax`, oi.extras `vendor_extras`, oi.tax `vendor_tax`, 
                        tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`, s.name `state_name`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no,
                        IFNULL(review.review_status, '') AS review_status,IFNULL(review.review_reason, '') AS review_reason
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
                        LEFT JOIN (
                            SELECT review_log.*
                            FROM booking_review_acknowledgements review_log
                            INNER JOIN (
                                SELECT service_type, booking_id, MAX(id) AS latest_id
                                FROM booking_review_acknowledgements
                                GROUP BY service_type, booking_id
                            ) latest_review
                                ON latest_review.latest_id = review_log.id
                        ) review
                            ON review.service_type = 'taxi'
                            AND review.booking_id = b.id 
            			where 1  and b.is_deleted = 0 and i.status NOT IN (8) and b.is_assign = 1 and b.pickup_datetime between '$from_date' and '$to_date'";
            			
                        if($admin_id != 'all')
                            $query .= " and b.admin_id = '$admin_id'";
            
                        
                        $query .= " group by b.id order by b.id asc";
                    $sql = mysqli_query($this->db, $query);
                    $i=0;
                    $totalSubTotal=0;
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $i++;
                        $rlt6 = $this->getbillingdatacab($rlt, $i);
                         
                        if ($is_kama_client) {
                            $rlt6 = $this->getbillingdatakamacab($rlt, $i);
                        }
                            
                        if(empty($filter_status_type) || $filter_status_type == 'All'){
                            $totalSubTotal += $rlt6['Total Amount'];
                            $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
                        }elseif($filter_status_type=='Booking Pending for Billing'){
                            if($rlt6['Booking Status']!='Billed' && $rlt6['Booking Status']!='Billing Data Verified'){
                                $totalSubTotal += $rlt6['Total Amount'];
                                $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
                            }
                        }else{
                            if($filter_status_type==$rlt6['Booking Status']){
                                $totalSubTotal += $rlt6['Total Amount'];
                                $this->pushBillingRow($is_kama_client, $result, 'Cab', $rlt6);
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
                        // 'Booking and Cancellation Email Status' => '',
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
                        'Cancellation Charge' => '',
                        'Sub Total' => '',
                        'Other Extras (Toll, Parking, etc.)' => '',
                        'Total Base Amount' => '',
                        'GST' => '',
                        'Total Amount' => $totalSubTotal  
                    );
                
                    array_push($result['Cab'], $lastRow5);
                    
                    $total['Cab Count'] = $i;
                    $total['Cab Charges'] = $totalSubTotal;
                }
                
            }
            
            if (!$is_kama_client && !$is_dexit_client) {
                $total['Total Count'] = $total['Flight Count'] + $total['Hotel Count'] + $total['Train Count'] + $total['Bus Count'] + $total['Cab Count'];
                $total['Total Charges'] = $total['Flight Charges'] + $total['Hotel Charges'] + $total['Train Charges'] + $total['Bus Charges'] + $total['Cab Charges'];
            
                array_push($result['Total'], $total);
            }
            
            // $total['Total Count'] = $total['Flight Count'] + $total['Hotel Count'] + $total['Train Count'] + $total['Bus Count'] + $total['Cab Count'];
            // $total['Total Charges'] = $total['Flight Charges'] + $total['Hotel Charges'] + $total['Train Charges'] + $total['Bus Charges'] + $total['Cab Charges'];
           
                    
            // array_push($result['Total'], $total);
            
                // if ($result['Hotel'][0]['Count'] == '0') {
                //     unset($result['Hotel']);
                // }
                
                // if ($result['Train'][0]['Count'] == '0') {
                //     unset($result['Train']);
                // }
                
                // if ($result['Cab'][0]['Count'] == '0') {
                //     unset($result['Cab']);
                // }
                
                // if ($result['Bus'][0]['Count'] == '0') {
                //     unset($result['Bus']);
                // }
                
                // if ($result['Flight'][0]['Count'] == '0') {
                //     unset($result['Flight']);
                // }
                
            if (!$is_kama_client && !$is_dexit_client) {
                
                 if ($result['Hotel'][0]['Count'] == '0' || $result['Hotel'][0]['Count'] == '') {
                    unset($result['Hotel']);
                }
                
                if ($result['Train'][0]['Count'] == '0' || $result['Train'][0]['Count'] == '') {
                    unset($result['Train']);
                }
                
                if ($result['Cab'][0]['Count'] == '0' || $result['Cab'][0]['Count'] == '') {
                    unset($result['Cab']);
                }
                
                if ($result['Bus'][0]['Count'] == '0' || $result['Bus'][0]['Count'] == '') {
                    unset($result['Bus']);
                }
                
                if ($result['Flight'][0]['Count'] == '0' || $result['Flight'][0]['Count'] == '') {
                    unset($result['Flight']);
                }
                
                if ($result['Total'][0]['Billing Entity'] == '' || $result['Total'][0]['Total Charges'] == '0') {
                    unset($result['Total']);
                }
            }
            
            // var_dump($result);die;
               
    
            if (count($result) > 0) {

                if($admin_id == '56'){
            
                    if(isset($result['Kama Billing']) && count($result['Kama Billing']) > 0){
            
                        $res = $this->generateKamaBillingExcel(
                            $taxivaxi_admin_id,
                            $result['Kama Billing'],
                            $from_date,
                            $todate
                        );
            
                    }else{
                        $res = 'No Result Found';
                    }
            
                } elseif ($is_dexit_client) {
                    if (isset($result['DexIT Hotel Billing']) && count($result['DexIT Hotel Billing']) > 0) {
                        $res = $this->generateDexITHotelBillingExcel($result['DexIT Hotel Billing']);
                    } else {
                        $res = 'No Result Found';
                    }
                }else{
            
                    $res = $this->generateBillingXlsxResponse(
                        $taxivaxi_admin_id,
                        $result,
                        $from_date,
                        $todate,
                        'billing_format',
                        $dashboard_heading
                    );
            
                }
            
                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '$res' WHERE id = '$inserted_id'");
            
                $response = array(
                    'success' => 1,
                    'message' => "Report Generated Successfully",
                    'response' => $res
                );
                $this->response($this->json($response), 200);
            
            } else {
            
                $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'No Result Found' WHERE id = '$inserted_id'");
            
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
            
        } catch (Exception $e) 
        {
            $sql2 = mysqli_query($this->db, "UPDATE reports SET status = 'Error' WHERE id = '$inserted_id'");
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getbillingdatakamaflight($rlt, $i)
    {
        $row = array();
    
        $passenger_names = '';
        $employee_ids = '';
        $departments = '';
    
        $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.department
            FROM people_flight_bookings pb
            LEFT JOIN people p ON pb.people_id = p.id
            WHERE pb.booking_id = '".$rlt['id']."'");
    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
    
            $passenger_names .= $rlt3['people_name'].", ";
            $employee_ids .= $rlt3['people_cid'].", ";
            $departments .= (!empty($rlt3['department']) ? $rlt3['department'] : 'NA').", ";
        }
    
        $passenger_names = rtrim($passenger_names, ", ");
        $employee_ids = rtrim($employee_ids, ", ");
        $departments = rtrim($departments, ", ");
    
        $ticketPrice = floatval($rlt['total']);
        $gstK3 = floatval($rlt['gst_k3']);
    
        $baseAmount = $ticketPrice - $gstK3;
    
        $gstAmount = $baseAmount * 18 / 100;
        $totalAmount = $baseAmount + $gstAmount;
    
        $managementFee = $totalAmount * 2 / 100;
        $taxOnManagementFee = $managementFee * 18 / 100;
    
        $grandTotal = $totalAmount + $managementFee + $taxOnManagementFee;
    
        $row['Count'] = $i;
        $row['Actual Booking ID'] = $rlt['id'];
        $row['Booking ID'] = $rlt['booking_id'];
        $row['Usage Type'] = $rlt['usage_type'];
        $row['Status'] = 'Tax Invoice';
        $row['SPOC Name'] = $rlt['user_name'];
        $row['Travel Type'] = 'Flight';
        $row['Employee Name'] = $passenger_names;
        $row['Legal Entity'] = $rlt['corporate_name'];
        $row['Emplyee ID'] = $employee_ids;
        $row['Department'] = $departments;
        $row['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
        $row['Departure Date'] = $this->safeDate($rlt['departure_date']);
        $row['From City'] = $rlt['from_city'];
        $row['To City'] = $rlt['to_city'];
        $row['Hotel or Airline Name / Train Name'] = $rlt['flight_name'];
        $row['Flight no. or Train N. Vehicle No'] = $rlt['flight_number'];
        // $row['Booking and Cancellation Email Status'] = $rlt['review_status'];
    
        $row['Approved Fare'] = round($ticketPrice,2);
        $row['Refund Amount'] = round(floatval($rlt['refund_amount']),2);
        $row['Total Base Amount'] = round($baseAmount,2);
        $row['GST Amount'] = round($gstAmount,2);
        $row['Total Amount'] = round($totalAmount,2);
        $row['Management Fee'] = round($managementFee,2);
        $row['Tax on Management Fee'] = round($taxOnManagementFee,2);
        $row['Grand Total'] = round($grandTotal,2);
        
        $row['Taxable Invoice Number'] = $rlt['offline_bill_reference_no'];
        $row['Invoice Date'] = $this->safeDate($rlt['offline_bill_date']);
        $row['Reimbursement Invoice Number'] = $rlt['reimbursement_invoice_id'];
        $row['Invoice Submission Date'] = $this->safeDate($rlt['bill_generated_at']);
    
        $row['Sub Total'] = round($grandTotal,2);
    
        return $row;
    }
    
    
    private function getbillingdatakamahotel($rlt, $i)
    {
        $row = array();
    
        $passenger_names = '';
        $employee_ids = '';
        $departments = '';
    
        $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.department
            FROM people_hotel_bookings pb
            LEFT JOIN people p ON pb.people_id = p.id
            WHERE pb.booking_id = '".$rlt['id']."'");
    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
    
            $passenger_names .= $rlt3['people_name'].", ";
            $employee_ids .= $rlt3['people_cid'].", ";
            $departments .= (!empty($rlt3['department']) ? $rlt3['department'] : 'NA').", ";
        }
    
        $passenger_names = rtrim($passenger_names, ", ");
        $employee_ids = rtrim($employee_ids, ", ");
        $departments = rtrim($departments, ", ");
    
        $baseAmount = floatval($rlt['total_ex_tax']);
    
        $gstAmount = $baseAmount * 18 / 100;
        $totalAmount = $baseAmount + $gstAmount;
    
        $managementFee = $totalAmount * 2 / 100;
        $taxOnManagementFee = $managementFee * 18 / 100;
    
        $grandTotal = $totalAmount + $managementFee + $taxOnManagementFee;
    
        $row['Count'] = $i;
        $row['Actual Booking ID'] = $rlt['id'];
        $row['Booking ID'] = $rlt['reference_no'];
        $row['Usage Type'] = 'Hotel';
        $row['Status'] = 'Tax Invoice';
        $row['SPOC Name'] = $rlt['user_name'];
        $row['Travel Type'] = 'Hotel';
        $row['Employee Name'] = $passenger_names;
        $row['Legal Entity'] = $rlt['corporate_name'];
        $row['Emplyee ID'] = $employee_ids;
        $row['Department'] = $departments;
        $row['Base Rate Per Night'] = ($rlt['days'] > 0) ? round($rlt['total_ex_tax'] / $rlt['days'], 2) : 0;
        
        $rlt3['Total Excluding GST'] = $rlt['total_ex_tax'];
    
        
    
        $row['Booking Date'] = $this->safeDate($rlt['booking_date']);
    
        $row['Hotel or Airline Name / Train Name'] = $rlt['assigned_hotel'];
        // $row['Booking and Cancellation Email Status'] = $rlt['review_status'];
        $row['Stay City'] = $rlt['city'];
    
        $checkin_date = 'NA';
        $checkin_time = 'NA';
        $checkout_date = 'NA';
        $checkout_time = 'NA';
        
        if (!empty($rlt['arrival_datetime'])) {
            $checkin_parts = explode(' ', $rlt['arrival_datetime']);
        
            if (!empty($checkin_parts[0])) {
                $checkin_date = $this->safeDate($checkin_parts[0]);
            }
        
            if (!empty($checkin_parts[1])) {
                $checkin_time = date('H:i', strtotime($checkin_parts[1]));
            }
        }
        
        if (!empty($rlt['dep_datetime'])) {
            $checkout_parts = explode(' ', $rlt['dep_datetime']);
        
            if (!empty($checkout_parts[0])) {
                $checkout_date = $this->safeDate($checkout_parts[0]);
            }
        
            if (!empty($checkout_parts[1])) {
                $checkout_time = date('H:i', strtotime($checkout_parts[1]));
            }
        }
        
        $row['Check IN Date'] = $checkin_date;
        $row['Check IN Time'] = $checkin_time;
        $row['Check-Out Date'] = $checkout_date;
        $row['Check-Out Time'] = $checkout_time;
    
        $row['No of Nights'] = $rlt['days'];
    
        $row['Approved Fare'] = round($baseAmount,2);
        $row['Total Base Amount'] = round($baseAmount,2);
        $row['GST Amount'] = round($gstAmount,2);
        $row['Total Amount'] = round($totalAmount,2);
        $row['Management Fee'] = round($managementFee,2);
        $row['Tax on Management Fee'] = round($taxOnManagementFee,2);
        $row['Grand Total'] = round($grandTotal,2);
    
        $row['Taxable Invoice Number'] = $rlt['offline_bill_reference_no'];
        $row['Invoice Date'] = $this->safeDate($rlt['offline_bill_date']);
        $row['Reimbursement Invoice Number'] = $rlt['reimbursement_invoice_id'];
        $row['Invoice Submission Date'] = $this->safeDate($rlt['bill_generated_at']);
    
        $row['Sub Total'] = round($grandTotal,2);
    
        return $row;
    }
    
    private function getbillingdatakamatrain($rlt, $i)
    {
        $row = array();
    
        $passenger_names = '';
        $employee_ids = '';
        $departments = '';
    
        $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.department
            FROM people_train_bookings pb
            LEFT JOIN people p ON pb.people_id = p.id
            WHERE pb.booking_id = '".$rlt['id']."'");
    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
    
            $passenger_names .= $rlt3['people_name'].", ";
            $employee_ids .= $rlt3['people_cid'].", ";
            $departments .= (!empty($rlt3['department']) ? $rlt3['department'] : 'NA').", ";
        }
    
        $passenger_names = rtrim($passenger_names, ", ");
        $employee_ids = rtrim($employee_ids, ", ");
        $departments = rtrim($departments, ", ");
    
        $baseAmount = floatval($rlt['total']);
    
        $gstAmount = $baseAmount * 18 / 100;
        $totalAmount = $baseAmount + $gstAmount;
    
        $managementFee = $totalAmount * 2 / 100;
        $taxOnManagementFee = $managementFee * 18 / 100;
    
        $grandTotal = $totalAmount + $managementFee + $taxOnManagementFee;
    
        $row['Count'] = $i;
        $row['Actual Booking ID'] = $rlt['id'];
        $row['Booking ID'] = $rlt['reference_no'];
        $row['Usage Type'] = 'Train';
        $row['Travel Type'] = 'Train';
        $row['Employee Name'] = $passenger_names;
        $row['Emplyee ID'] = $employee_ids;
        $row['Department'] = $departments;
    
        $row['From City'] = $rlt['from_city'];
        $row['To City'] = $rlt['to_city'];
    
        $row['Hotel or Airline Name / Train Name'] = $rlt['train_name'];
        $row['Flight no. or Train N. Vehicle No'] = $rlt['train_number'];
        // $row['Booking and Cancellation Email Status'] = $rlt['review_status'];
    
        $row['Approved Fare'] = round($baseAmount,2);
        $row['Total Base Amount'] = round($baseAmount,2);
        $row['GST Amount'] = round($gstAmount,2);
        $row['Total Amount'] = round($totalAmount,2);
        $row['Management Fee'] = round($managementFee,2);
        $row['Tax on Management Fee'] = round($taxOnManagementFee,2);
        $row['Grand Total'] = round($grandTotal,2);
        
        $row['Taxable Invoice Number'] = $rlt['offline_bill_reference_no'];
        $row['Invoice Date'] = $this->safeDate($rlt['offline_bill_date']);
        $row['Reimbursement Invoice Number'] = $rlt['reimbursement_invoice_id'];
        $row['Invoice Submission Date'] = $this->safeDate($rlt['bill_generated_at']);
    
        $row['Sub Total'] = round($grandTotal,2);
    
        return $row;
    }
    
    private function getbillingdatakamabus($rlt, $i)
    {
        $row = array();
    
        $passenger_names = '';
        $employee_ids = '';
        $departments = '';
    
        $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.department
            FROM people_bus_bookings pb
            LEFT JOIN people p ON pb.people_id = p.id
            WHERE pb.booking_id = '".$rlt['id']."'");
    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
            $passenger_names .= $rlt3['people_name'].", ";
            $employee_ids .= $rlt3['people_cid'].", ";
            $departments .= (!empty($rlt3['department']) ? $rlt3['department'] : 'NA').", ";
        }
    
        $baseAmount = floatval($rlt['total']);
        $gstAmount = $baseAmount * 18 / 100;
        $totalAmount = $baseAmount + $gstAmount;
        $managementFee = $totalAmount * 2 / 100;
        $taxOnManagementFee = $managementFee * 18 / 100;
        $grandTotal = $totalAmount + $managementFee + $taxOnManagementFee;
    
        $row['Count'] = $i;
        $row['Actual Booking ID'] = $rlt['id'];
        $row['Booking ID'] = $rlt['reference_no'];
        $row['Usage Type'] = 'Bus';
        $row['Status'] = 'Tax Invoice';
        $row['SPOC Name'] = $rlt['user_name'];
        $row['Travel Type'] = 'Bus';
        $row['Employee Name'] = rtrim($passenger_names, ", ");
        $row['Legal Entity'] = $rlt['corporate_name'];
        $row['Emplyee ID'] = rtrim($employee_ids, ", ");
        $row['Department'] = rtrim($departments, ", ");
        $row['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
        $row['Departure Date'] = $this->safeDate($rlt['pickup_datetime_taxivaxi']);
        $row['From City'] = $rlt['pickup_city'];
        $row['To City'] = $rlt['drop_city'];
        $row['Hotel or Airline Name / Train Name'] = $rlt['operator_name'];
        $row['Flight no. or Train N. Vehicle No'] = $rlt['ticket_number'];
        // $row['Booking and Cancellation Email Status'] = $rlt['review_status'];
    
        $row['Approved Fare'] = round($baseAmount, 2);
        $row['Total Base Amount'] = round($baseAmount, 2);
        $row['GST Amount'] = round($gstAmount, 2);
        $row['Total Amount'] = round($totalAmount, 2);
        $row['Management Fee'] = round($managementFee, 2);
        $row['Tax on Management Fee'] = round($taxOnManagementFee, 2);
        $row['Grand Total'] = round($grandTotal, 2);
        
        $row['Taxable Invoice Number'] = $rlt['offline_bill_reference_no'];
        $row['Invoice Date'] = $this->safeDate($rlt['offline_bill_date']);
        $row['Reimbursement Invoice Number'] = $rlt['reimbursement_invoice_id'];
        $row['Invoice Submission Date'] = $this->safeDate($rlt['bill_generated_at']);
        
        $row['Sub Total'] = round($grandTotal, 2);
    
        return $row;
    }
    
    private function getbillingdatakamacab($rlt, $i)
    {
        $row = array();
    
        $passenger_names = '';
        $employee_ids = '';
        $departments = '';
    
        $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.department
            FROM people_bookings pb
            LEFT JOIN people p ON pb.people_id = p.id
            WHERE pb.booking_id = '".$rlt['id']."'");
    
        while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
            $passenger_names .= $rlt3['people_name'].", ";
            $employee_ids .= $rlt3['people_cid'].", ";
            $departments .= (!empty($rlt3['department']) ? $rlt3['department'] : 'NA').", ";
        }
    
        $baseAmount = floatval($rlt['sub_total']);
        if ($baseAmount <= 0) {
            $baseAmount = floatval($rlt['total_ex_tax']);
        }
    
        $gstAmount = $baseAmount * 18 / 100;
        $totalAmount = $baseAmount + $gstAmount;
        $managementFee = $totalAmount * 2 / 100;
        $taxOnManagementFee = $managementFee * 18 / 100;
        $grandTotal = $totalAmount + $managementFee + $taxOnManagementFee;
    
        $tourType = 'NA';
        if ($rlt['tour_type'] == '0') $tourType = 'Radio';
        if ($rlt['tour_type'] == '1') $tourType = 'Local';
        if ($rlt['tour_type'] == '2') $tourType = 'Outstation';
    
        $row['Count'] = $i;
        $row['Actual Booking ID'] = $rlt['id'];
        $row['Booking ID'] = $rlt['booking_id'];
        $row['Usage Type'] = 'Cab';
        $row['Status'] = 'Tax Invoice';
        $row['SPOC Name'] = $rlt['user_name'];
        $row['Travel Type'] = 'Cab - '.$tourType;
        $row['Employee Name'] = rtrim($passenger_names, ", ");
        $row['Legal Entity'] = $rlt['corporate_name'];
        $row['Emplyee ID'] = rtrim($employee_ids, ", ");
        $row['Department'] = rtrim($departments, ", ");
        $row['Booking Date'] = $this->safeDate($rlt['booking_date']);
        $row['Departure Date'] = $this->safeDate(explode(' ', $rlt['pickup_datetime'])[0]);
        $row['From City'] = $rlt['city'];
        $row['To City'] = $rlt['drop_location'];
        $row['Vehicle Type'] = $rlt['taxi_type'];
        $row['Flight no. or Train N. Vehicle No'] = $rlt['taxi_reg_no'];
        // $row['Booking and Cancellation Email Status'] = $rlt['review_status'];
    
        $row['Approved Fare'] = round($baseAmount, 2);
        $row['Total Base Amount'] = round($baseAmount, 2);
        $row['GST Amount'] = round($gstAmount, 2);
        $row['Total Amount'] = round($totalAmount, 2);
        $row['Management Fee'] = round($managementFee, 2);
        $row['Tax on Management Fee'] = round($taxOnManagementFee, 2);
        $row['Grand Total'] = round($grandTotal, 2);
        
        $row['Taxable Invoice Number'] = $rlt['offline_bill_reference_no'];
        $row['Invoice Date'] = $this->safeDate($rlt['offline_bill_date']);
        $row['Reimbursement Invoice Number'] = $rlt['reimbursement_invoice_id'];
        $row['Invoice Submission Date'] = $this->safeDate($rlt['bill_generated_at']);
        
        $row['Sub Total'] = round($grandTotal, 2);
    
        return $row;
    }
    
    private function getbillingdatadexithotel($rlt, $i)
    {
        $dateTime = function ($value, $part) {
            if (empty($value)) return '';
            $pieces = preg_split('/\s+/', trim($value));
            return $part === 'date'
                ? $this->safeDate($pieces[0])
                : (isset($pieces[1]) ? substr($pieces[1], 0, 8) : '');
        };

        $people = array('ids'=>array(), 'names'=>array(), 'designations'=>array(), 'emails'=>array(), 'contacts'=>array(), 'departments'=>array());
        $peopleQuery = mysqli_query($this->db, "SELECT p.people_cid,p.people_name,p.people_email,p.people_contact,p.department,d.name designation
            FROM people_hotel_bookings pb
            INNER JOIN people p ON p.id=pb.people_id
            LEFT JOIN designations d ON d.id=p.designation
            WHERE pb.booking_id='".(int)$rlt['id']."' GROUP BY p.id");
        while ($person = mysqli_fetch_array($peopleQuery, MYSQLI_ASSOC)) {
            $people['ids'][] = $person['people_cid'];
            $people['names'][] = $person['people_name'];
            $people['designations'][] = $person['designation'] ? $person['designation'] : 'NA';
            $people['emails'][] = $person['people_email'];
            $people['contacts'][] = $person['people_contact'];
            $people['departments'][] = $person['department'];
        }

        $payments = array(); $paymentDates = array(); $paymentReceipts = array(); $paid = 0;
        $acceptedBy = ''; $acceptedDate = ''; $approvedBy = array(); $approvedDates = array();
        $paymentQuery = mysqli_query($this->db, "SELECT hpr.id,hpr.amount_paid,hpr.payment_date,hpr.voucher,hpr.accepted_date,ta.username accepted_name
            FROM hotel_payment_requests hpr LEFT JOIN taxivaxi_admins ta ON ta.id=hpr.accepted_by
            WHERE hpr.booking_id='".(int)$rlt['id']."' ORDER BY hpr.id");
        while ($payment = mysqli_fetch_array($paymentQuery, MYSQLI_ASSOC)) {
            $payments[] = $payment['amount_paid'];
            $paymentDates[] = $payment['payment_date'];
            $paymentReceipts[] = $payment['voucher'];
            $paid += (float)$payment['amount_paid'];
            if ($acceptedBy === '' && !empty($payment['accepted_name'])) {
                $acceptedBy = $payment['accepted_name'];
                $acceptedDate = $dateTime($payment['accepted_date'], 'date');
            }
            $approvalQuery = mysqli_query($this->db, "SELECT ta.username,al.action_date FROM hotel_payment_request_action_logs al
                LEFT JOIN taxivaxi_admins ta ON ta.id=al.user_id
                WHERE al.request_id='".(int)$payment['id']."' AND al.action='Approved Payment' ORDER BY al.action_date");
            while ($approval = mysqli_fetch_array($approvalQuery, MYSQLI_ASSOC)) {
                if ($approval['username']) $approvedBy[] = $approval['username'];
                if ($approval['action_date']) $approvedDates[] = $dateTime($approval['action_date'], 'date');
            }
        }

        $comments = array();
        $commentQuery = mysqli_query($this->db, "SELECT tracking_status FROM hotel_booking_tracking_status WHERE booking_id='".(int)$rlt['id']."'");
        while ($comment = mysqli_fetch_array($commentQuery, MYSQLI_ASSOC)) $comments[] = $comment['tracking_status'];

        $roomPrice = (float)$rlt['total_ex_tax'];
        $managementFee = (float)$rlt['taxivaxi_charge'];
        $managementTax = (float)$rlt['taxivaxi_tax_charge'];
        $vendorTotal = (float)$rlt['paid_by_taxivaxi'];
        $vendorNights = (float)$rlt['vendor_room_nights'];
        $vendorPerNight = $vendorNights > 0 ? round($vendorTotal / $vendorNights, 2) : 0;
        $taxable = $vendorTotal;
        if ((int)$rlt['is_vendor_gst_applicable'] === 1) {
            if ($rlt['dep_datetime'] >= '2025-09-22') $taxable = $vendorPerNight > 7875 ? round($vendorTotal / 1.18, 2) : $vendorTotal;
            else $taxable = $vendorPerNight > 8400 ? round($vendorTotal / 1.18, 2) : round($vendorTotal / 1.12, 2);
        }

        $billStatus = '';
        if ($rlt['bill_status'] !== null) {
            if ((int)$rlt['bill_status'] === 0) $billStatus = 'Billing Data sent for Verification';
            elseif ((int)$rlt['bill_status'] === 1) $billStatus = 'Billing Data Verified';
            else $billStatus = 'Billed';
        }
        $bookingStatus = (int)$rlt['is_cancelled'] === 1 ? 'Booking Cancelled' : 'Booking Confirmed';
        if ($rlt['bill_status'] !== null) {
            if ((int)$rlt['bill_status'] === 0) $bookingStatus = 'Billing Data sent for Verification';
            elseif ((int)$rlt['bill_status'] === 1) $bookingStatus = 'Billing Data Verified';
            else $bookingStatus = 'Billed';
        }
        $totalPaid = (int)$rlt['is_prepaid_booking'] === 1 ? $vendorTotal : $paid;

        return array(
            'Count'=>$i, 'Actual Booking ID'=>$rlt['id'], 'Booking ID'=>$rlt['reference_no'], 'Usage Type'=>'Hotel',
            'Client Name'=>$rlt['corporate_name'], 'Billing Entity'=>$rlt['billing_entity'], 'Booking Status'=>$bookingStatus,
            'Bill Status'=>$billStatus, 'Created By'=>$rlt['created_by'] ? $rlt['created_by'] : 'SPOC',
            'Assigned By'=>$rlt['assigned_by'], 'Cancelled By'=>$rlt['rejected_by'],
            'Booking Date'=>$dateTime($rlt['auth_accept_time'],'date'), 'Booking Time'=>$dateTime($rlt['auth_accept_time'],'time'),
            'TBA Update Date'=>$dateTime($rlt['tba_update_date'],'date'), 'TBA Update Time'=>$dateTime($rlt['tba_update_date'],'time'),
            'Assign Date'=>$dateTime($rlt['taxivaxi_assign_time'],'date'), 'Assign Time'=>$dateTime($rlt['taxivaxi_assign_time'],'time'),
            // DexIT terminology: assessment code is Project, booking reason is
            // PO Duration, and the Travel Request/BTA number is the PO Number.
            'Assessment Code / Project Code'=>$rlt['ass_code'], 'Reason for Booking'=>$rlt['reason_booking'], 'Travel Request/BTA number'=>$rlt['tr_no'],
            'Booking Email'=>$rlt['booking_email'], 'Cancelled Email'=>$rlt['cancelled_email'],
            'Checkout Acknowledge Email'=>$rlt['checkout_acknowledge_mail'], 'City'=>$rlt['city'], 'State'=>$rlt['state'],
            'SPOC Name'=>$rlt['user_name'], 'Passenger IDs'=>implode(', ',array_filter($people['ids'])),
            'Passenger Names'=>implode(', ',array_filter($people['names'])), 'Passenger Designations'=>implode(', ',array_filter($people['designations'])),
            'Passenger Emails'=>implode(', ',array_filter($people['emails'])), 'Passenger Contacts'=>implode(', ',array_filter($people['contacts'])),
            'Hotel Id'=>$rlt['hotel_id'], 'Hotel Name'=>$rlt['assigned_hotel'], 'Hotel Contact'=>' '.$rlt['hotel_contact'],
            'Hotel Address'=>$rlt['assigned_hotel_address'], 'Hotel Type'=>$rlt['hotel_type'], 'Room Type'=>$rlt['assigned_room_type'],
            'Room Occupancy'=>$rlt['room_occupancy'], 'Daily Breakfast'=>$rlt['daily_breakfast'], 'Is AC Room'=>(int)$rlt['is_ac_room']===1?'Yes':'No',
            'Approved Date'=>$dateTime($rlt['auth_accept_time'],'date'), 'Approved Time'=>$dateTime($rlt['auth_accept_time'],'time'),
            'Check IN Date'=>$dateTime($rlt['arrival_datetime'],'date'), 'Check IN Time'=>$dateTime($rlt['arrival_datetime'],'time'),
            'Check-Out Date'=>$dateTime($rlt['dep_datetime'],'date'), 'Check-Out Time'=>$dateTime($rlt['dep_datetime'],'time'),
            'Nights'=>$rlt['days'], 'Portal Used'=>$rlt['portal_used'], 'Voucher No.'=>$rlt['voucher_number'], 'Agent Booking ID'=>$rlt['agent_id'],
            'Cancellation Date'=>$this->safeDate($rlt['reject_time']), 'Cancellation Reason'=>$rlt['reject_reason'],
            'Per Night Price'=>(float)$rlt['days']>0?round($roomPrice/(float)$rlt['days'],2):0, 'Room Price'=>$roomPrice,
            'Tax On Room Price'=>(float)$rlt['tax_on_room'], 'Total Room Price'=>(float)$rlt['total'],
            'Cancellation Charge'=>(int)$rlt['is_cancelled']===1?$rlt['cancellation_charge']:'',
            'Cancellation Charge Paid By Taxivaxi'=>(int)$rlt['is_cancelled']===1?$rlt['cancellation_paid_by_taxivaxi']:'',
            'Accepted By'=>$acceptedBy, 'Accepted Date'=>$acceptedDate,
            'Budget Approved By'=>implode(', ',array_unique($approvedBy)), 'Budget Approved Date'=>implode(', ',array_unique($approvedDates)),
            'Management Fee'=>$managementFee, 'Tax On Management Fee'=>$managementTax,
            'Total Client Price currently as per portal'=>(float)$rlt['sub_total'],
            'Total Client Price'=>round($roomPrice+$managementFee+$managementTax,2),
            'Vendor Per Night Price'=>$vendorPerNight, 'Vendor Room Nights'=>$vendorNights, 'Total Vendor Amount'=>$vendorTotal,
            'Total Amount Paid'=>round($totalPaid,2), 'Balance Amount'=>round($vendorTotal-$totalPaid,2),
            'Is Prepaid'=>(int)$rlt['is_prepaid_booking']===1?'Yes':'No',
            'Is Vendor GST Applicable'=>(int)$rlt['is_vendor_gst_applicable']===1?'Yes':'No',
            'Taxable Amount'=>$taxable, 'GST Amount'=>round($vendorTotal-$taxable,2), 'Commission Earned'=>$rlt['commission_earned'],
            'Payment Amount(s)'=>implode(', ',$payments), 'Payment Date(s)'=>implode(', ',$paymentDates), 'Payment Receipts'=>implode(', ',$paymentReceipts),
            'Invoice Created'=>$this->getReportDateFormat($rlt['invoice_created']), 'Department'=>implode(', ',array_unique(array_filter($people['departments']))),
            'Bill Voucher'=>$rlt['vendor_gst_bill_voucher'], 'Comment'=>implode(', ',$comments), 'Tax Invoice Id'=>$rlt['tax_invoice_ids'],
            'Reimbursement Invoice Id'=>$rlt['reimbursement_invoice_ids'], 'Bill Date'=>$rlt['bill_dates'], 'RM Details'=>$rlt['RM_details'],
            'Sub Total'=>round($roomPrice+$managementFee+$managementTax,2)
        );
    }

    private function generateDexITHotelBillingExcel($data)
    {
        $objPHPExcel = new PHPExcel();
        $sheet = $objPHPExcel->setActiveSheetIndex(0);
        $sheet->setTitle('Dexit Standard client Sheetform');

        // Keep this mapping local to DexIT. The generic and Kama billing exports
        // must continue to use their existing column sets.
        $columns = array(
            'S.NO' => 'Count',
            'Booking id ' => 'Booking ID',
            'Usage Type' => 'Usage Type',
            'Client Name' => 'Client Name',
            'Team Name ' => 'Passenger Names',
            'Passenger Emails' => 'Passenger Emails',
            'Contact Number ' => 'Passenger Contacts',
            'PO Number ' => 'Travel Request/BTA number',
            'PO Duration ' => 'Reason for Booking',
            'Project' => 'Assessment Code / Project Code',
            'Territory Name ' => 'State',
            'Location' => 'City',
            'Hotel address' => 'Hotel Address',
            'Preferred Hotel' => 'Hotel Name',
            'Check IN Date' => 'Check IN Date',
            'Check IN Time' => 'Check IN Time',
            'Check-Out Date' => 'Check-Out Date',
            'Check-Out Time' => 'Check-Out Time',
            'Room Occupancy' => 'Room Occupancy',
            'No. of Nights' => 'Nights',
            'Per Night Price' => 'Per Night Price',
            // Both columns intentionally retain the existing Room price value.
            'Amount' => 'Room Price',
            'Actual Billing' => 'Room Price',
            'Vendor Services Fee' => 'Management Fee',
            'GST' => 'Tax On Management Fee',
            'Total Billing ' => 'Total Client Price'
        );

        // DexIT requires a single, concise header row.
        $headers = array_keys($columns);
        foreach ($headers as $column => $header) {
            $sheet->setCellValueByColumnAndRow($column, 1, $header);
        }
        foreach ($data as $index => $row) {
            foreach ($columns as $header => $sourceKey) {
                $column = array_search($header, $headers);
                $sheet->setCellValueByColumnAndRow(
                    $column,
                    $index + 2,
                    isset($row[$sourceKey]) ? $row[$sourceKey] : ''
                );
            }
        }
        $lastColumn = PHPExcel_Cell::stringFromColumnIndex(count($headers)-1);
        $lastRow = count($data)+1;
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFont()->setBold(true);
        $sheet->getStyle('A1:'.$lastColumn.$lastRow)->applyFromArray(array('borders'=>array('allborders'=>array('style'=>PHPExcel_Style_Border::BORDER_THIN))));
        $sheet->freezePane('A2');
        foreach (range(0, count($headers)-1) as $column) $sheet->getColumnDimension(PHPExcel_Cell::stringFromColumnIndex($column))->setAutoSize(true);
        $fileName = 'dexit_hotel_billing_report_'.time().'.xlsx';
        $folder = BASE_IMG_PATH.'reports/';
        if (!is_dir($folder)) mkdir($folder, 0777, true);
        PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007')->save($folder.$fileName);
        return BASE_URL_IMG.'reports/'.$fileName;
    }

    private function generateKamaBillingExcel($taxivaxi_admin_id, $data, $from_date, $to_date)
    {
        $objPHPExcel = new PHPExcel();
        $objPHPExcel->setActiveSheetIndex(0);
    
        $sheet = $objPHPExcel->getActiveSheet();
        $sheet->setTitle('Kama Billing');
    
        $headers = array(
            'S. No.',
            'Actual Booking ID',
            'Booking ID',
            'Usage Type',
            'Status',
            'SPOC Name',
            'Travel Type',
            'Employee Name',
            'Legal Entity',
            'Emplyee ID',
            'Department',
            'Travel Request Number',
            'Purpose of Travel',
            'Booking Date',
            'Departure Date',
            'From City',
            'To City',
            'Hotel or Airline Name / Train Name',
            'Flight no. or Train N. Vehicle No',
            // 'Booking and Cancellation Email Status',
            'Ticket no.',
            'Stay City',
            'Check IN Date',
            'Check IN Time',
            'Check-Out Date',
            'Check-Out Time',
            'No of Nights',
            'Base Rate Per Night',
            'Approved Fare',
            'Refund Amount',
            'Total Excluding GST',
            'Total Base Amount',
            'GST Amount',
            'Total Amount',
            'Management Fee',
            'Tax on Management Fee',
            'Grand Total',
            'Remarks',
            'Reimbursement Invoice Number',
            'Taxable Invoice Number',
            'Invoice Date',
            'Invoice Submission Date'
        );
    
        // Header row
        $col = 0;
        foreach ($headers as $header) {
            $sheet->setCellValueByColumnAndRow($col, 1, $header);
            $col++;
        }
    
        // Header style
        $sheet->getStyle('A1:AO1')->getFont()->setBold(true);
        $sheet->getStyle('A1:AO1')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:AO1')->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:AO1')->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID);
        $sheet->getStyle('A1:AO1')->getFill()->getStartColor()->setRGB('D9EAF7');
    
        $rowNo = 2;
        $srNo = 1;
        $export_keys = array_slice($headers, 1);
    
        foreach ($data as $row) {
            $sheet->setCellValue('A'.$rowNo, $srNo);

            foreach ($export_keys as $column_index => $key) {
                $sheet->setCellValueByColumnAndRow(
                    $column_index + 1,
                    $rowNo,
                    isset($row[$key]) ? $row[$key] : ''
                );
            }
    
            $srNo++;
            $rowNo++;
        }
    
        // Border
        $lastRow = $rowNo - 1;
        if ($lastRow >= 1) {
            $sheet->getStyle('A1:AO'.$lastRow)->applyFromArray(array(
                'borders' => array(
                    'allborders' => array(
                        'style' => PHPExcel_Style_Border::BORDER_THIN
                    )
                )
            ));
        }
    
        // Number format
        $amountColumns = array('AA','AB','AC','AD','AE','AF','AG','AH','AI','AJ');
        foreach ($amountColumns as $amountColumn) {
            $sheet->getStyle($amountColumn.'2:'.$amountColumn.$lastRow)
                  ->getNumberFormat()
                  ->setFormatCode('#,##0.00');
        }
    
        // Auto width A to Z
        foreach (range('A', 'Z') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
    
        // Auto width AA to AO
        for ($col = 'AA'; $col <= 'AO'; $col++) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    
        $sheet->freezePane('A2');
    
        $file_name = 'kama_billing_report_' . time() . '.xlsx';
    
        $folder = BASE_IMG_PATH . 'reports/';
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }
    
        $file_path = $folder . $file_name;
        $file_url = BASE_URL_IMG . 'reports/' . $file_name;
    
        $writer = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $writer->save($file_path);
    
        return $file_url;
    }
    
    private function pushBillingRow($is_kama_client, &$result, $service, $row)
    {
        if ($is_kama_client) {
            array_push($result['Kama Billing'], $row);
        } else {
            array_push($result[$service], $row);
        }
    }

    private function trimReportDateTime($value)
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '';
        }
        return preg_replace('/(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})\.\d+/', '$1', $value);
    }

    private function reportDateOnly($value)
    {
        $value = $this->trimReportDateTime($value);
        if ($value === '') {
            return '';
        }
        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d', $timestamp) : substr($value, 0, 10);
    }

   private function buildOperationAgentAssignedBillingRow($sr, $service, $row)
    {
        $clientPrice = (float)($row['client_price'] ?? 0);
        $assignedBy = trim((string)($row['assigned_by'] ?? ''));
        $assignedAt = $this->trimReportDateTime($row['assigned_at'] ?? '');

        return array(
            'S. No.' => $sr,
            'Actual Booking Id' => $row['id'] ?? '',
            'Booking ID' => $row['reference_no'] ?? '',
            'Status' => 'Assigned',
            'SPOC Name' => $row['traveller_name'] ?? '',
            'Travel Type' => $service,
            'Employee Name' => $row['traveller_name'] ?? '',
            'Legal Entity' => $row['client_name'] ?? '',
            'Emplyee ID' => '',
            'Department' => '',
            'Travel Request Number' => '',
            'Purpose of Travel' => '',
            'Booking Date' => $this->reportDateOnly($row['booking_date'] ?? ''),
            'Departure Date' => $this->reportDateOnly($row['journey_date'] ?? ''),
            'From City' => $row['from_loc'] ?? '',
            'To City' => $row['to_loc'] ?? '',
            'Hotel or Airline Name / Train Name' => '',
            'Flight no. or Train N. Vehicle No' => '',
            // 'Booking and Cancellation Email Status'=>'',
            'Ticket no.' => '',
            'Stay City' => ($service === 'Hotel') ? ($row['from_loc'] ?? '') : '',
            'Check IN Date' => ($service === 'Hotel') ? $this->reportDateOnly($row['journey_date'] ?? '') : '',
            'Check IN Time' => '',
            'Check-Out Date' => '',
            'Check-Out Time' => '',
            'No of Nights' => '',
            'Base Rate Per Night' => '',
            'Approved Fare' => number_format($clientPrice, 2, '.', ''),
            'Total Excluding GST' => number_format($clientPrice, 2, '.', ''),
            'Total Base Amount' => number_format($clientPrice, 2, '.', ''),
            'GST Amount' => '',
            'Total Amount' => number_format($clientPrice, 2, '.', ''),
            'Management Fee' => '',
            'Tax on Management Fee' => '',
            'Grand Total' => number_format($clientPrice, 2, '.', ''),
            'Remarks' => trim('Assigned By: ' . ($assignedBy !== '' ? $assignedBy : 'N/A') . ($assignedAt !== '' ? '; Assigned Date: ' . $assignedAt : '')),
            'Reimbursement Invoice Number' => '',
            'Taxable Invoice Number' => '',
            'Invoice Date' => '',
            'Invoice Submission Date' => ''
        );
    }

    private function buildOperationAgentAssignedServiceReportRow($sr, $service, $row)
    {
        $baseAmount = (float)($row['client_price'] ?? 0);
        $gstAmount = $baseAmount * 18 / 100;
        $totalAmount = $baseAmount + $gstAmount;
        $managementFee = $totalAmount * 2 / 100;
        $taxOnManagementFee = $managementFee * 18 / 100;
        $grandTotal = $totalAmount + $managementFee + $taxOnManagementFee;
        $assignedBy = trim((string)($row['assigned_by'] ?? ''));
        $assignedAt = $this->trimReportDateTime($row['assigned_at'] ?? '');
        $remarks = trim('Assigned By: ' . ($assignedBy !== '' ? $assignedBy : 'N/A') . ($assignedAt !== '' ? '; Assigned Date: ' . $assignedAt : ''));

        $amounts = array(
            'Approved Fare' => round($baseAmount, 2),
            'Total Base Amount' => round($baseAmount, 2),
            'GST Amount' => round($gstAmount, 2),
            'Total Amount' => round($totalAmount, 2),
            'Management Fee' => round($managementFee, 2),
            'Tax on Management Fee' => round($taxOnManagementFee, 2),
            'Grand Total' => round($grandTotal, 2),
            'Remarks' => $remarks,
            'Sub Total' => round($grandTotal, 2)
        );

        if ($service === 'Taxi') {
            return array_merge(array(
                'Count' => $sr,
                'Actual Booking ID' => $row['id'] ?? '',
                'Booking ID' => $row['reference_no'] ?? '',
                'Status' => 'Tax Invoice',
                'SPOC Name' => $row['traveller_name'] ?? '',
                'Travel Type' => 'Cab',
                'Employee Name' => $row['traveller_name'] ?? '',
                'Legal Entity' => $row['client_name'] ?? '',
                'Emplyee ID' => '',
                'Department' => '',
                'Booking Date' => $this->reportDateOnly($row['booking_date'] ?? ''),
                'Departure Date' => $this->reportDateOnly($row['journey_date'] ?? ''),
                'From City' => $row['from_loc'] ?? '',
                'To City' => $row['to_loc'] ?? '',
                'Vehicle Type' => $row['vehicle_type'] ?? '',
                'Flight no. or Train N. Vehicle No' => $row['vehicle_no'] ?? '',
                // 'Booking and Cancellation Email Status' =>$row['review_status'] ?? ''
            ), $amounts);
        }

        if ($service === 'Bus') {
            return array_merge(array(
                'Count' => $sr,
                'Actual Booking ID' => $row['id'] ?? '',
                'Booking ID' => $row['reference_no'] ?? '',
                'Status' => 'Tax Invoice',
                'SPOC Name' => $row['traveller_name'] ?? '',
                'Travel Type' => 'Bus',
                'Employee Name' => $row['traveller_name'] ?? '',
                'Legal Entity' => $row['client_name'] ?? '',
                'Emplyee ID' => '',
                'Department' => '',
                'Booking Date' => $this->reportDateOnly($row['booking_date'] ?? ''),
                'Departure Date' => $this->reportDateOnly($row['journey_date'] ?? ''),
                'From City' => $row['from_loc'] ?? '',
                'To City' => $row['to_loc'] ?? '',
                'Hotel or Airline Name / Train Name' => $row['operator_name'] ?? '',
                'Flight no. or Train N. Vehicle No' => $row['ticket_number'] ?? '',
                // 'Booking and Cancellation Email Status' =>$row['review_status'] ?? ''
            ), $amounts);
        }

        if ($service === 'Train') {
            return array_merge(array(
                'Count' => $sr,
                'Actual Booking ID' => $row['id'] ?? '',
                'Booking ID' => $row['reference_no'] ?? '',
                'Travel Type' => 'Train',
                'Employee Name' => $row['traveller_name'] ?? '',
                'Emplyee ID' => '',
                'Department' => '',
                'From City' => $row['from_loc'] ?? '',
                'To City' => $row['to_loc'] ?? '',
                'Hotel or Airline Name / Train Name' => $row['train_name'] ?? '',
                'Flight no. or Train N. Vehicle No' => $row['train_number'] ?? '',
                // 'Booking and Cancellation Email Status' =>$row['review_status'] ?? ''
            ), $amounts);
        }

        if ($service === 'Flight') {
            return array_merge(array(
                'Count' => $sr,
                'Actual Booking ID' => $row['id'] ?? '',
                'Booking ID' => $row['reference_no'] ?? '',
                'Status' => 'Tax Invoice',
                'SPOC Name' => $row['traveller_name'] ?? '',
                'Travel Type' => 'Flight',
                'Employee Name' => $row['traveller_name'] ?? '',
                'Legal Entity' => $row['client_name'] ?? '',
                'Emplyee ID' => '',
                'Department' => '',
                'Booking Date' => $this->reportDateOnly($row['booking_date'] ?? ''),
                'Departure Date' => $this->reportDateOnly($row['journey_date'] ?? ''),
                'From City' => $row['from_loc'] ?? '',
                'To City' => $row['to_loc'] ?? '',
                'Hotel or Airline Name / Train Name' => $row['flight_name'] ?? '',
                'Flight no. or Train N. Vehicle No' => $row['flight_number'] ?? '',
                // 'Booking and Cancellation Email Status' =>$row['review_status'] ?? ''
            ), $amounts);
        }

        return array_merge(array(
            'Count' => $sr,
            'Actual Booking ID' => $row['id'] ?? '',
            'Booking ID' => $row['reference_no'] ?? '',
            'Status' => 'Tax Invoice',
            'SPOC Name' => $row['traveller_name'] ?? '',
            'Travel Type' => 'Hotel',
            'Employee Name' => $row['traveller_name'] ?? '',
            'Legal Entity' => $row['client_name'] ?? '',
            'Emplyee ID' => '',
            'Department' => '',
            'Base Rate Per Night' => '',
            'Booking Date' => $this->reportDateOnly($row['booking_date'] ?? ''),
            'Hotel or Airline Name / Train Name' => $row['hotel_name'] ?? '',
            'Stay City' => $row['stay_city'] ?? '',
            'Check IN Date' => $this->reportDateOnly($row['checkin_datetime'] ?? ''),
            'Check IN Time' => !empty($row['checkin_datetime']) ? date('H:i', strtotime($row['checkin_datetime'])) : '',
            'Check-Out Date' => $this->reportDateOnly($row['checkout_datetime'] ?? ''),
            'Check-Out Time' => !empty($row['checkout_datetime']) ? date('H:i', strtotime($row['checkout_datetime'])) : '',
            'No of Nights' => $row['days'] ?? ''
        ), $amounts);
    }

    private function addOperationAgentAssignedBillingRow(&$result, &$total, $service, $row)
    {
        $result[$service][] = $row;
        $total[$service . ' Count']++;
        $total[$service . ' Charges'] += isset($row['Sub Total']) ? (float)$row['Sub Total'] : 0;
        $total['Total Count']++;
        $total['Total Charges'] += isset($row['Sub Total']) ? (float)$row['Sub Total'] : 0;
    }

    private function appendOperationAgentAssignedTotalRows(&$result, &$total)
    {
        foreach (array('Flight', 'Hotel', 'Train', 'Bus', 'Cab') as $service) {
            if (empty($result[$service])) {
                continue;
            }

            $totalRow = array_fill_keys(array_keys($result[$service][0]), '');
            if (array_key_exists('Count', $totalRow)) {
                $totalRow['Count'] = $total[$service . ' Count'];
            }
            if (array_key_exists('Sub Total', $totalRow)) {
                $totalRow['Sub Total'] = round($total[$service . ' Charges'], 2);
            }
            $result[$service][] = $totalRow;
        }

        $result['Total'][] = $total;
    }

    private function addOperationAgentAssignedBookingEmailColumn(&$row, $bookingEmail)
    {
        if (array_key_exists('Booking Email', $row)) {
            $row['Booking Email'] = $bookingEmail;
            return;
        }

        $updatedRow = array();
        foreach ($row as $key => $value) {
            $updatedRow[$key] = $value;
            if ($key === 'Booking ID') {
                $updatedRow['Booking Email'] = $bookingEmail;
            }
        }

        $row = $updatedRow;
    }

    private function keepOperationAgentAssignedCabColumns(&$row)
    {
        $columns = array(
            'Count',
            'Booking ID',
            'Booking Email',
            'Usage Type',
            'Billing Entity',
            'Booking Date',
            'Trip Type/ Package Name',
            'Travel Type',
            'City',
            'Departure Date',
            'Booking Status',
            'Assign Date',
            'Assign Time',
            'SPOC Name',
            'No. Of Users',
            'Vehicle Type',
            'User Name',
            'Pickup Location',
            'Actual Pickup Date',
            'Actual Pickup Time',
            'Drop Date',
            'Drop Time',
            'Start KM',
            'End KM'
        );

        $fixedRow = array();
        foreach ($columns as $column) {
            if (array_key_exists($column, $row)) {
                $fixedRow[$column] = $row[$column];
            }
        }

        $row = $fixedRow;
    }

    private function fillOperationAgentAssignedCabPickupColumns(&$reportRow, $sourceRow)
    {
        if (!empty($sourceRow['pickup_date'])) {
            $reportRow['Actual Pickup Date'] = $this->safeDate($sourceRow['pickup_date']);
        } elseif (!empty($sourceRow['pickup_datetime'])) {
            $reportRow['Actual Pickup Date'] = $this->safeDate($sourceRow['pickup_datetime']);
        }
        if (!empty($sourceRow['pickup_time'])) {
            $reportRow['Actual Pickup Time'] = $sourceRow['pickup_time'];
        } elseif (!empty($sourceRow['pickup_datetime'])) {
            $reportRow['Actual Pickup Time'] = date('H:i', strtotime($sourceRow['pickup_datetime']));
        }
        if (!empty($sourceRow['drop_date'])) {
            $reportRow['Drop Date'] = $this->safeDate($sourceRow['drop_date']);
        }
        if (!empty($sourceRow['drop_time'])) {
            $reportRow['Drop Time'] = $sourceRow['drop_time'];
        }
    }

    private function getoperationagentassignedreport()
    {
        $token_id = $this->_request['access_token'];
        $auth_id  = $this->checkTaxivaxiAdmin($token_id);

        $from_date = !empty($this->_request['from_date'])
            ? mysqli_real_escape_string($this->db, $this->_request['from_date'])
            : date('Y-m-d');
        $to_date = !empty($this->_request['to_date'])
            ? mysqli_real_escape_string($this->db, $this->_request['to_date'])
            : date('Y-m-d');
        $service_filter = !empty($this->_request['service'])
            ? strtolower(trim($this->_request['service']))
            : '';
        $allowed_services = array('taxi', 'bus', 'train', 'flight', 'hotel');
        if (!in_array($service_filter, $allowed_services, true)) {
            $this->response($this->json(array(
                'success' => '0',
                'error' => '1',
                'message' => 'Please select a valid service for report download.'
            )), 200);
        }

        $role_rs  = mysqli_query($this->db, "SELECT IFNULL(is_super_admin,0) AS is_sa FROM taxivaxi_admins WHERE id='$auth_id' LIMIT 1");
        $role_row = mysqli_fetch_assoc($role_rs);
        $is_super_admin = !empty($role_row['is_sa']);

        $service_title = ucfirst($service_filter);
        $subject = mysqli_real_escape_string($this->db, "OA Assigned {$service_title} Bookings {$from_date} to {$to_date}");
        mysqli_query($this->db, "INSERT INTO reports (user_id, subject, from_date, to_date, status)
            VALUES ('$auth_id', '$subject', '$from_date', '$to_date', 'Report is Being Downloaded')");
        $inserted_id = mysqli_insert_id($this->db);

        // Auth filter: super-admin sees all agents, regular agent sees only own
        $af  = $is_super_admin ? '' : "AND b.last_assigned_by = '$auth_id'";  // taxi, flight, hotel
        $af2 = $is_super_admin ? '' : "AND b.last_assign_by   = '$auth_id'";  // bus, train

        $result = array('Flight' => array(), 'Hotel' => array(), 'Train' => array(), 'Bus' => array(), 'Cab' => array(), 'Total' => array());
        $total = array(
            'Billing Entity' => 'Client-wise Booking Assigned Details',
            'Flight Count' => 0,
            'Flight Charges' => 0,
            'Hotel Count' => 0,
            'Hotel Charges' => 0,
            'Train Count' => 0,
            'Train Charges' => 0,
            'Bus Count' => 0,
            'Bus Charges' => 0,
            'Cab Count' => 0,
            'Cab Charges' => 0,
            'Total Count' => 0,
            'Total Charges' => 0
        );
        $sr = 0;
        $query_errors = [];

        try {
            // ── TAXI ──────────────────────────────────────────────────────────
            // Taxi travellers live in user_bookings, not directly on bookings
            $q = "SELECT
                b.id,
                b.admin_id,
                IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) AS client_name,
                b.reference_no,
                b.reference_no                   AS booking_id,
                b.booking_email,
                b.billing_entity,
                b.tour_type,
                IFNULL(c.name,'')                AS city,
                IFNULL(tt.name,'')               AS taxi_type,
                IFNULL(r.package_name,'')         AS package_name,
                IFNULL(r.night_rate,0)            AS rate_night_rate,
                b.no_of_seats,
                b.status_user,
                b.status_auth1,
                b.status_auth2,
                b.status_auth_taxivaxi,
                b.is_invoice,
                i.id                              AS invoice_id,
                b.booking_date,
                b.pickup_datetime               AS journey_date,
                b.pickup_datetime,
                IFNULL(b.pickup_location,'N/A') AS pickup_location,
                IFNULL(b.drop_location,'N/A')   AS drop_location,
                IFNULL(b.pickup_location,'N/A') AS from_loc,
                IFNULL(b.drop_location,'N/A')   AS to_loc,
                IFNULL(GROUP_CONCAT(DISTINCT u.user_name ORDER BY u.user_name SEPARATOR ', '),'N/A') AS traveller_name,
                IFNULL(u.user_name,'N/A')        AS user_name,
                IFNULL(ta.username,'N/A')       AS assigned_by,
                b.assign_date                   AS assigned_at,
                b.assign_date,
                IFNULL(b.taxi_type_name,'')      AS vehicle_type,
                IFNULL(b.taxi_reg_no,'')         AS vehicle_no,
                i.pickup_date,
                i.pickup_time,
                i.drop_date,
                i.drop_time,
                IFNULL(i.hours_done,0)            AS hours_done,
                IFNULL(i.allowed_hrs,0)           AS allowed_hrs,
                IFNULL(i.extra_hours,0)           AS extra_hours,
                IFNULL(i.hour_rate,0)             AS hour_rate,
                IFNULL(i.start_km,0)              AS start_km,
                IFNULL(i.end_km,0)                AS end_km,
                IFNULL(i.kms_done,0)              AS kms_done,
                IFNULL(i.allowed_kms,0)           AS allowed_kms,
                IFNULL(i.extra_kms,0)             AS extra_kms,
                IFNULL(i.km_rate,0)               AS km_rate,
                IFNULL(i.base_rate,0)             AS base_rate,
                IFNULL(i.extra_hours_charge,0)    AS extra_hours_charge,
                IFNULL(i.extra_kms_charge,0)      AS extra_kms_charge,
                IFNULL(i.driver,0)                AS driver,
                IFNULL(i.extras,0)                AS extras,
                IFNULL(i.taxivaxi_tax_charge,0)   AS taxivaxi_tax_charge,
                IFNULL(i.tax,0)                   AS tax,
                IFNULL(b.extra_driver_allowance,0) AS extra_driver_allowance,
                NULL                              AS bill_status,
                CASE WHEN IFNULL(i.is_cancelled,0)=1
                     THEN IFNULL(i.cancellation_charge,0)
                     ELSE IFNULL(i.total_ex_tax,0)+IFNULL(i.extras,0) END AS client_price,
                CASE WHEN IFNULL(i.is_cancelled,0)=1 THEN 0
                     ELSE IFNULL(oi.total_ex_tax,0)+IFNULL(oi.extras,0) END AS paid_by_taxivaxi
            FROM bookings b
            LEFT JOIN admins a            ON b.admin_id        = a.id
            LEFT JOIN cities c            ON b.city_id         = c.id
            LEFT JOIN taxi_types tt       ON b.taxi_type_id    = tt.id
            LEFT JOIN rates r             ON b.rate_id         = r.id
            LEFT JOIN user_bookings ub    ON ub.booking_id     = b.id
            LEFT JOIN users  u            ON u.id              = ub.user_id
            LEFT JOIN taxivaxi_admins ta   ON ta.id             = b.last_assigned_by
            LEFT JOIN invoice i            ON i.booking_id      = b.id
            LEFT JOIN operator_invoices oi ON oi.booking_id     = b.id
            WHERE b.is_assign = 1 and b.is_deleted = 0 
              AND '$service_filter' = 'taxi'
              AND DATE(b.assign_date) BETWEEN '$from_date' AND '$to_date'
              $af
            GROUP BY b.id
            ORDER BY b.assign_date ASC";
            $rs = mysqli_query($this->db, $q);
            if ($rs === false) {
                $query_errors[] = 'Taxi: ' . mysqli_error($this->db);
            } else {
                while ($row = mysqli_fetch_assoc($rs)) {
                    $sr++;
                    $report_row = $this->getbillingdatacab($row, $sr);
                    $this->addOperationAgentAssignedBookingEmailColumn($report_row, $row['booking_email']);
                    $this->fillOperationAgentAssignedCabPickupColumns($report_row, $row);
                    $this->keepOperationAgentAssignedCabColumns($report_row);
                    $this->addOperationAgentAssignedBillingRow($result, $total, 'Cab', $report_row);
                }
            }

            // BUS
            $q = "SELECT
                b.admin_id,
                b.id,
                IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) AS client_name,
                b.reference_no,
                b.booking_email,
                b.billing_entity,
                b.pickup_city,
                b.drop_city,
                b.booking_datetime,
                b.pickup_datetime_taxivaxi,
                IFNULL(b.pickup_city,'N/A') AS from_loc,
                IFNULL(b.drop_city,'N/A')   AS to_loc,
                b.no_of_seats,
                IFNULL(u.user_name,'N/A')   AS traveller_name,
                IFNULL(u.user_name,'N/A')   AS user_name,
                IFNULL(ta.username,'N/A')   AS assigned_by,
                b.taxivaxi_assign_time      AS assigned_at,
                b.taxivaxi_assign_time,
                IFNULL(b.operator_name,'')   AS operator_name,
                IFNULL(b.ticket_number,'')   AS ticket_number,
                IFNULL(b.bus_type_allocated,'') AS bus_type_allocated,
                IFNULL(i.total,0)            AS total,
                IFNULL(i.is_cancelled,0)     AS is_cancelled,
                IFNULL(i.cancellation_charge,0) AS cancellation_charge,
                IFNULL(i.taxivaxi_charge,0)  AS taxivaxi_charge,
                IFNULL(i.taxivaxi_tax_charge,0) AS taxivaxi_tax_charge,
                IFNULL(i.sub_total,0)        AS sub_total,
                MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status,
                CASE WHEN IFNULL(i.is_cancelled,0)=1
                     THEN IFNULL(i.cancellation_charge,0)
                     ELSE IFNULL(i.total,0)+IFNULL(i.operator_commission,0) END AS client_price,
                CASE WHEN IFNULL(i.is_cancelled,0)=1
                     THEN IFNULL(i.cancellation_paid_by_taxivaxi,0)
                     ELSE IFNULL(i.operator_total,0) END AS paid_by_taxivaxi
            FROM bus_bookings b
            LEFT JOIN admins a           ON b.admin_id       = a.id
            LEFT JOIN users  u           ON b.user_id         = u.id
            LEFT JOIN taxivaxi_admins ta  ON ta.id            = b.last_assign_by
            LEFT JOIN bus_invoice i       ON b.invoice_id     = i.id
            LEFT JOIN bills_offline ob    ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE b.is_assign = 1 and b.is_deleted = 0 
              AND '$service_filter' = 'bus'
              AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date'
              AND (i.status IS NULL OR i.status NOT IN (8))
              $af2
            GROUP BY b.id
            ORDER BY b.taxivaxi_assign_time ASC";
            $rs = mysqli_query($this->db, $q);
            if ($rs === false) {
                $query_errors[] = 'Bus: ' . mysqli_error($this->db);
            } else {
                while ($row = mysqli_fetch_assoc($rs)) {
                    $sr++;
                    $report_row = $this->getbillingdatabus($row, $sr,true);
                    $this->addOperationAgentAssignedBookingEmailColumn($report_row, $row['booking_email']);
                    $this->addOperationAgentAssignedBillingRow($result, $total, 'Bus', $report_row);
                }
            }
            // TRAIN
            $q = "SELECT
                b.admin_id,
                b.id,
                IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) AS client_name,
                b.reference_no,
                b.booking_email,
                b.billing_entity,
                b.from_city,
                b.to_city,
                b.pickup_datetime_taxivaxi,
                b.no_of_seats,
                b.booking_datetime,
                b.date_of_journey           AS journey_date,
                IFNULL(b.from_city, IFNULL(b.boarding_point_taxivaxi,'N/A')) AS from_loc,
                IFNULL(b.to_city,'N/A')      AS to_loc,
                IFNULL(u.user_name,'N/A')   AS traveller_name,
                IFNULL(u.user_name,'N/A')   AS user_name,
                IFNULL(ta.username,'N/A')   AS assigned_by,
                b.taxivaxi_assign_time       AS assigned_at,
                b.taxivaxi_assign_time,
                IFNULL(b.train_name,'')      AS train_name,
                IFNULL(b.train_number,'')    AS train_number,
                IFNULL(b.coach_type_allocated,'') AS coach_type_allocated,
                IFNULL(b.quota,'')           AS quota,
                IFNULL(i.surcharge,0)        AS surcharge,
                IFNULL(i.total,0)            AS total,
                IFNULL(i.is_cancelled,0)     AS is_cancelled,
                IFNULL(i.cancellation_charge,0) AS cancellation_charge,
                IFNULL(i.taxivaxi_charge,0)  AS taxivaxi_charge,
                IFNULL(i.taxivaxi_tax_charge,0) AS taxivaxi_tax_charge,
                IFNULL(i.sub_total,0)        AS sub_total,
                MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status,
                IFNULL(i.total_ex_tax,0)     AS client_price,
                0                            AS paid_by_taxivaxi
            FROM train_bookings b
            LEFT JOIN admins a           ON b.admin_id       = a.id
            LEFT JOIN users  u           ON b.user_id         = u.id
            LEFT JOIN taxivaxi_admins ta  ON ta.id            = b.last_assign_by
            LEFT JOIN train_invoice i     ON b.invoice_id     = i.id
            LEFT JOIN bills_offline ob    ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE b.is_assign = 1 and b.is_deleted = 0 
              AND '$service_filter' = 'train'
              AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date'
              AND (i.status IS NULL OR i.status NOT IN (8))
              $af2
            GROUP BY b.id
            ORDER BY b.taxivaxi_assign_time ASC";
            $rs = mysqli_query($this->db, $q);
            if ($rs === false) {
                $query_errors[] = 'Train: ' . mysqli_error($this->db);
            } else {
                while ($row = mysqli_fetch_assoc($rs)) {
                    $sr++;
                    $report_row = $this->getbillingdatatrain($row, $sr,true);
                    $this->addOperationAgentAssignedBookingEmailColumn($report_row, $row['booking_email']);
                    $this->addOperationAgentAssignedBillingRow($result, $total, 'Train', $report_row);
                }
            }
            // FLIGHT
            $q = "SELECT
                b.admin_id,
                b.id,
                IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) AS client_name,
                b.reference_no,
                b.reference_no        AS booking_id,
                b.booking_email,
                b.billing_entity,
                b.usage_type,
                b.trip_type,
                b.flight_type,
                b.no_of_seats,
                b.seat_type,
                b.booking_datetime,
                b.departure_date      AS journey_date,
                b.departure_date,
                b.from_city,
                b.to_city,
                IFNULL(b.from_city,'N/A') AS from_loc,
                IFNULL(b.to_city,'N/A')   AS to_loc,
                IFNULL(u.user_name,'N/A') AS traveller_name,
                IFNULL(u.user_name,'N/A') AS user_name,
                IFNULL(ta.username,'N/A') AS assigned_by,
                b.taxivaxi_assign_time    AS assigned_at,
                b.taxivaxi_assign_time,
                IFNULL(b.flight_name,'')   AS flight_name,
                IFNULL(b.flight_number,'') AS flight_number,
                IFNULL(i.total,0)           AS total,
                IFNULL(i.is_cancelled,0)    AS is_invoice_cancelled,
                IFNULL(i.cancellation_charge,0) AS cancellation_charge,
                IFNULL(i.taxivaxi_charge,0) AS taxivaxi_charge,
                IFNULL(i.taxivaxi_tax_charge,0) AS taxivaxi_tax_charge,
                IFNULL(i.sub_total,0)       AS sub_total,
                IFNULL(i.gst_k3,0)          AS gst_k3,
                MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status,
                CASE WHEN IFNULL(i.is_cancelled,0)=1
                     THEN IFNULL(i.cancellation_charge,0)
                     ELSE IFNULL(i.total,0) END AS client_price,
                CASE WHEN IFNULL(i.is_cancelled,0)=1
                     THEN IFNULL(i.cancellation_paid_by_taxivaxi,0)
                     ELSE IFNULL(i.paid_by_taxivaxi,0) END AS paid_by_taxivaxi
            FROM flight_bookings b
            LEFT JOIN admins a           ON b.admin_id         = a.id
            LEFT JOIN users  u           ON b.user_id           = u.id
            LEFT JOIN taxivaxi_admins ta  ON ta.id              = b.last_assigned_by
            LEFT JOIN flight_invoice i    ON i.booking_id       = b.id
            LEFT JOIN bills_offline ob    ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE b.is_assign = 1 and b.is_deleted = 0 
              AND '$service_filter' = 'flight'
              AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date'
              AND (i.status IS NULL OR i.status NOT IN (8))
              $af
            GROUP BY b.id
            ORDER BY b.taxivaxi_assign_time ASC";
            $rs = mysqli_query($this->db, $q);
            if ($rs === false) {
                $query_errors[] = 'Flight: ' . mysqli_error($this->db);
            } else {
                while ($row = mysqli_fetch_assoc($rs)) {
                    $sr++;
                    $report_row = $this->getbillingdataflight($row, $sr,true);
                    $this->addOperationAgentAssignedBookingEmailColumn($report_row, $row['booking_email']);
                    $this->addOperationAgentAssignedBillingRow($result, $total, 'Flight', $report_row);
                }
            }
            // HOTEL
            $q = "SELECT
                b.admin_id,
                b.id,
                IFNULL(a.corporate_name, g.group_name) AS client_name,
                b.reference_no,
                b.booking_email,
                b.billing_entity,
                b.auth_accept_time,
                b.city,
                b.booking_date,
                b.booking_date              AS journey_date,
                IFNULL(b.city,'Hotel')       AS from_loc,
                IFNULL(b.city,'Hotel')       AS to_loc,
                g.group_name                AS traveller_name,
                IFNULL(u.user_name, g.group_name) AS user_name,
                IFNULL(ta.username,'N/A')   AS assigned_by,
                b.taxivaxi_assign_time       AS assigned_at,
                b.taxivaxi_assign_time,
                IFNULL(b.assigned_hotel,'')  AS hotel_name,
                IFNULL(b.assigned_hotel,'')  AS assigned_hotel,
                IFNULL(b.city,'')            AS stay_city,
                b.arrival_datetime           AS checkin_datetime,
                b.arrival_datetime,
                b.dep_datetime               AS checkout_datetime,
                b.dep_datetime,
                b.room_occupancy,
                b.days                       AS days,
                IFNULL(i.total_ex_tax,0)     AS total_ex_tax,
                IFNULL(i.tax_on_room,0)      AS tax_on_room,
                IFNULL(i.taxivaxi_charge,0)  AS taxivaxi_charge,
                IFNULL(i.taxivaxi_tax_charge,0) AS taxivaxi_tax_charge,
                IFNULL(i.sub_total,0)        AS sub_total,
                IFNULL(i.is_cancelled,0)     AS is_cancelled,
                IFNULL(i.cancellation_charge,0) AS cancellation_charge,
                MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status,
                CASE WHEN IFNULL(i.is_cancelled,0)=1
                     THEN IFNULL(i.cancellation_charge,0)
                     ELSE IFNULL(i.total_ex_tax,0) END AS client_price,
                CASE WHEN IFNULL(i.is_cancelled,0)=1
                     THEN IFNULL(i.cancellation_paid_by_taxivaxi,0)
                     ELSE IFNULL(i.paid_by_taxivaxi,0) END AS paid_by_taxivaxi
            FROM hotel_bookings b
            INNER JOIN `groups` g         ON b.group_id         = g.id
            LEFT JOIN users u             ON b.user_id           = u.id
            LEFT JOIN admins a             ON g.admin_id         = a.id
            LEFT JOIN taxivaxi_admins ta   ON ta.id              = b.last_assigned_by
            LEFT JOIN hotel_invoice i      ON i.booking_id       = b.id
            LEFT JOIN bills_offline ob     ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE b.is_assign = 1 and b.is_deleted = 0 
              AND '$service_filter' = 'hotel'
              AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date'
              AND (i.status IS NULL OR i.status NOT IN (8))
              $af
            GROUP BY b.id
            ORDER BY b.taxivaxi_assign_time ASC";
            $rs = mysqli_query($this->db, $q);
            if ($rs === false) {
                $query_errors[] = 'Hotel: ' . mysqli_error($this->db);
            } else {
                while ($row = mysqli_fetch_assoc($rs)) {
                    $sr++;
                    $report_row = $this->getbillingdatahotel($row, $sr,true);
                    $this->addOperationAgentAssignedBookingEmailColumn($report_row, $row['booking_email']);
                    $this->addOperationAgentAssignedBillingRow($result, $total, 'Hotel', $report_row);
                }
            }
            if ($total['Total Count'] > 0) {
                $this->appendOperationAgentAssignedTotalRows($result, $total);
                $dashboard_heading = "Assigned Booking Report From {$from_date} to {$to_date}";
                $file_url = $this->generateBillingXlsxResponse($auth_id, $result, $from_date, $to_date, 'oa_assigned', $dashboard_heading, false);
                mysqli_query($this->db, "UPDATE reports SET status = 'Report Generated', generate_csv = '" . mysqli_real_escape_string($this->db, $file_url) . "' WHERE id = '$inserted_id'");
                $response = ['success' => '1', 'message' => 'Report Generated Successfully', 'file_url' => $file_url, 'response' => $file_url];
            } elseif (!empty($query_errors)) {
                $err_str = mysqli_real_escape_string($this->db, implode('; ', $query_errors));
                mysqli_query($this->db, "UPDATE reports SET generate_csv = 'Query Error: $err_str' WHERE id = '$inserted_id'");
                $response = ['success' => '0', 'error' => '1', 'message' => 'DB Error: ' . implode(' | ', $query_errors)];
            } else {
                mysqli_query($this->db, "UPDATE reports SET generate_csv = 'No Result Found' WHERE id = '$inserted_id'");
                $response = ['success' => '0', 'error' => '1', 'message' => 'No bookings found for the selected date range.'];
            }
        } catch (Exception $e) {
            $err = mysqli_real_escape_string($this->db, $e->getMessage());
            mysqli_query($this->db, "UPDATE reports SET generate_csv = 'Error: $err' WHERE id = '$inserted_id'");
            $response = ['success' => '0', 'error' => '1', 'message' => 'Report generation failed: ' . $e->getMessage()];
        }

        $this->response($this->json($response), 200);
    }
    
    private function applyEmailStatusColor($sheet)
    {
        $highestCol = $sheet->getHighestColumn();
        $highestRow = $sheet->getHighestRow();
    
        $bookingCol = '';
        $cancelCol = '';
    
        // Find header columns (assuming row 1 is header)
        for ($col = 'A'; $col <= $highestCol; $col++) {
            $header = trim($sheet->getCell($col . '1')->getValue());
    
            if ($header == 'Booking and Cancellation Email Status') {
                $bookingCol = $col;
            }
    
        }
    
        // Apply color for Booking Email Status column
        if ($bookingCol != '') {
            for ($row = 2; $row <= $highestRow; $row++) {
                $cell = $bookingCol . $row;
                $value = strtolower(trim($sheet->getCell($cell)->getValue()));
    
                if ($value == 'ok') {
                    $sheet->getStyle($cell)->getFont()->getColor()->setRGB('28A745'); // Green
                } elseif ($value == 'not ok') {
                    $sheet->getStyle($cell)->getFont()->getColor()->setRGB('DC3545'); // Red
                }
            }
        }
    
        
    }
    
        private function getZeroOperatorInvoiceReasonForReport($row)
    {
        $rate_id = !empty($row['operator_invoice_rate_id']) ? $row['operator_invoice_rate_id'] : $row['operator_rate_id'];
        if (empty($rate_id) || $rate_id == '0') {
            return 'Operator rate id missing';
        }

        if (empty($row['operator_invoice_rate_present'])) {
            return 'Operator rate not found';
        }

        $saved_component_total = floatval($row['operator_invoice_base_rate'])
            + floatval($row['operator_invoice_extra_kms_charge'])
            + floatval($row['operator_invoice_extra_hours_charge'])
            + floatval($row['operator_invoice_driver'])
            + floatval($row['operator_invoice_fuel_allowance']);

        if (abs($saved_component_total) >= 0.005) {
            return 'Operator invoice total is 0 but component amounts are present';
        }

        $rate_component_total = floatval($row['operator_invoice_rate_base_rate'])
            + floatval($row['operator_invoice_rate_km_rate'])
            + floatval($row['operator_invoice_rate_hour_rate'])
            + floatval($row['operator_invoice_rate_fuel_rate'])
            + floatval($row['operator_invoice_rate_night_rate']);

        if (abs($rate_component_total) < 0.005) {
            return 'Operator rate present but all rate amounts are 0';
        }

        return 'Operator invoice saved with zero calculated components';
    }
    
        private function calculateMinimumOperatorUsageForReport($row)
    {
        if (empty($row['invoice_id'])) {
            return array('success' => false);
        }

        if (empty($row['operator_rate_id']) || $row['operator_rate_id'] == '0') {
            return array('success' => false);
        }

        if (empty($row['base_rate']) && empty($row['km_rate']) && empty($row['hour_rate']) && empty($row['fuel_rate']) && empty($row['night_rate'])) {
            return array('success' => false);
        }

        if ($row['start_km'] === '' || $row['end_km'] === '' || $row['start_km'] === null || $row['end_km'] === null) {
            return array('success' => false);
        }

        if (empty($row['pickup_date']) || empty($row['pickup_time']) || empty($row['drop_date']) || empty($row['drop_time'])) {
            return array('success' => false);
        }

        $total_km = floatval($row['end_km']) - floatval($row['start_km']);
        if ($total_km < 0) {
            return array('success' => false);
        }

        $pickup_datetime = $row['pickup_date'] . ' ' . $row['pickup_time'];
        $drop_datetime = $row['drop_date'] . ' ' . $row['drop_time'];
        $pickup_time = strtotime($pickup_datetime);
        $drop_time = strtotime($drop_datetime);
        if ($pickup_time === false || $drop_time === false || $drop_time < $pickup_time) {
            return array('success' => false);
        }

        $allowed_km = floatval($row['operator_rate_kms']);
        $allowed_hours = floatval($row['operator_rate_hours']);
        $base_rate = floatval($row['base_rate']);
        $km_rate = floatval($row['km_rate']);
        $hour_rate = floatval($row['hour_rate']);
        $fuel_rate = floatval($row['fuel_rate']);
        $night_rate = floatval($row['night_rate']);

        if (isset($row['tour_type']) && $row['tour_type'] == '0') {
            return array('success' => false);
        }

        if (isset($row['tour_type']) && $row['tour_type'] == '1') {
            $hours_done = ceil(($drop_time - $pickup_time) / 3600);
            $extra_km = $total_km - $allowed_km;
            if ($extra_km < 0) {
                $extra_km = 0;
            }

            $extra_hours = $hours_done - $allowed_hours;
            if ($extra_hours < 0) {
                $extra_hours = 0;
            }

            $operator_cost = $base_rate
                + ($extra_km * $km_rate)
                + ($extra_hours * $hour_rate)
                + ($extra_km * $fuel_rate)
                + $this->getOperatorNightChargeForReport(
                    $row['pickup_time'],
                    $row['drop_time'],
                    $row['night_start_time'],
                    $row['night_end_time'],
                    $night_rate
                );
        } else {
            $days = $this->getReportDateDifferenceInDays($row['pickup_date'], $row['drop_date']);
            if ($days <= 0) {
                return array('success' => false);
            }

            $allowed_km = $allowed_km * $days;
            $base_rate = $base_rate * $days;
            $extra_km = $total_km - $allowed_km;
            if ($extra_km < 0) {
                $extra_km = 0;
            }

            $operator_cost = $base_rate
                + ($extra_km * $km_rate)
                + ($extra_km * $fuel_rate)
                + ($night_rate * $days);
        }

        return array('success' => true, 'operator_cost' => $operator_cost);
    }
    
    private function getOperatorNightChargeForReport($pickup_time, $drop_time, $night_start_time, $night_end_time, $night_rate)
    {
        if (empty($pickup_time) || empty($drop_time) || empty($night_start_time) || empty($night_end_time)) {
            return 0;
        }

        if (
            (strtotime($pickup_time) >= strtotime($night_start_time) && strtotime($pickup_time) <= strtotime($night_end_time)) ||
            (strtotime($drop_time) >= strtotime($night_start_time) && strtotime($drop_time) <= strtotime($night_end_time))
        ) {
            return floatval($night_rate);
        }

        return 0;
    }
    
    private function getReportDateDifferenceInDays($from_date, $to_date)
    {
        if (empty($from_date) || empty($to_date)) {
            return 0;
        }

        $from_time = strtotime($from_date);
        $to_time = strtotime($to_date);
        if ($from_time === false || $to_time === false || $to_time < $from_time) {
            return 0;
        }

        return (int)floor(($to_time - $from_time) / 86400) + 1;
    }
    
    
    private function downloadhoteldocuments()
    {
        register_shutdown_function(function () {
            $error = error_get_last();
            $fatalTypes = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR);
            if ($error && in_array($error['type'], $fatalTypes, true)) {
                if (!headers_sent()) {
                    header('HTTP/1.1 500 Internal Server Error');
                    header('Content-Type: application/json');
                }
                echo json_encode(array(
                    'success' => '0',
                    'error' => 'Hotel document download failed: '.$error['message']
                ));
            }
        });

        $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');

        $documentType = isset($this->_request['document_type'])
            ? strtolower(trim((string)$this->_request['document_type']))
            : '';
        if (!in_array($documentType, array('hotel_bill', 'payment_receipt'), true)) {
            $this->response($this->json(array('success'=>'0', 'error'=>'Select Hotel Bill or Hotel Payment Receipt / Voucher.')), 400);
        }

        $bookingIdsInput = isset($this->_request['booking_ids']) ? (string)$this->_request['booking_ids'] : '';
        $bookingIds = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,\r\n]+/', $bookingIdsInput)))));
        if (count($bookingIds) > 200) {
            $this->response($this->json(array('success'=>'0', 'error'=>'A maximum of 200 hotel booking IDs can be downloaded at once.')), 400);
        }

        $safeBookingIds = array();
        foreach ($bookingIds as $bookingId) {
            if (!preg_match('/^[A-Za-z0-9_-]+$/', $bookingId)) {
                $this->response($this->json(array('success'=>'0', 'error'=>'Invalid hotel booking ID: '.$bookingId)), 400);
            }
            $safeBookingIds[] = "'".mysqli_real_escape_string($this->db, $bookingId)."'";
        }

        $companyId = isset($this->_request['company_id']) ? (int)$this->_request['company_id'] : 0;
        $fromDate = isset($this->_request['from_date']) ? trim((string)$this->_request['from_date']) : '';
        $toDate = isset($this->_request['to_date']) ? trim((string)$this->_request['to_date']) : '';
        $hasClientDateFilter = $companyId > 0 && $fromDate !== '' && $toDate !== '';
        if (!$bookingIds && !$hasClientDateFilter) {
            $this->response($this->json(array('success'=>'0', 'error'=>'Enter Booking IDs, or select Client with From Date and To Date.')), 400);
        }

        $bookingFilters = array();
        if ($bookingIds) {
            $bookingFilters[] = 'b.reference_no IN ('.implode(',', $safeBookingIds).')';
        }
        if ($hasClientDateFilter) {
            if (!$this->isValidHotelDocumentDate($fromDate) || !$this->isValidHotelDocumentDate($toDate) || $fromDate > $toDate) {
                $this->response($this->json(array('success'=>'0', 'error'=>'Select a valid From Date and To Date.')), 400);
            }
            $safeFromDate = mysqli_real_escape_string($this->db, $fromDate);
            $safeToDate = mysqli_real_escape_string($this->db, $toDate);
            $bookingFilters[] = "(b.admin_id='$companyId'"
                ." AND b.booking_date>='$safeFromDate 00:00:00'"
                ." AND b.booking_date<='$safeToDate 23:59:59')";
        }
        $bookingWhere = '('.implode(' OR ', $bookingFilters).')';

        if ($documentType === 'hotel_bill') {
            $query = "SELECT i.id document_id,b.id booking_id,b.reference_no,u.user_name spoc_name,
                    i.vendor_gst_bill_voucher document_url
                FROM hotel_bookings b
                INNER JOIN hotel_invoice i ON i.booking_id=b.id
                LEFT JOIN users u ON u.id=b.user_id
                WHERE b.is_deleted=0 AND $bookingWhere
                  AND i.vendor_gst_bill_voucher IS NOT NULL
                  AND TRIM(i.vendor_gst_bill_voucher)<>''
                ORDER BY b.id,i.id";
            $fileLabel = 'hotel-bill';
        } else {
            $query = "SELECT pr.id document_id,b.id booking_id,b.reference_no,u.user_name spoc_name,
                    pr.voucher document_url
                FROM hotel_bookings b
                INNER JOIN hotel_payment_requests pr ON pr.booking_id=b.id
                LEFT JOIN users u ON u.id=b.user_id
                WHERE b.is_deleted=0 AND $bookingWhere
                  AND pr.is_deleted=0
                  AND pr.voucher IS NOT NULL AND TRIM(pr.voucher)<>''
                ORDER BY b.id,pr.id";
            $fileLabel = 'hotel-payment-receipt';
        }

        $result = mysqli_query($this->db, $query);
        if (!$result) {
            $this->response($this->json(array('success'=>'0', 'error'=>'Unable to load hotel documents: '.mysqli_error($this->db))), 500);
        }
        if (!class_exists('ZipArchive')) {
            $this->response($this->json(array('success'=>'0', 'error'=>'ZIP extension is not available on this server.')), 500);
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'hotel_docs_');
        $zip = new ZipArchive();
        if ($zipPath === false || $zip->open($zipPath, ZipArchive::OVERWRITE) !== true) {
            if ($zipPath && is_file($zipPath)) @unlink($zipPath);
            $this->response($this->json(array('success'=>'0', 'error'=>'Unable to create hotel document ZIP.')), 500);
        }

        $documents = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $spocKey = trim((string)$row['spoc_name']);
            if ($spocKey === '') $spocKey = 'Unknown SPOC';
            $row['spoc_key'] = $spocKey;
            $row['document_urls'] = array_filter(array_map('trim', explode(',', (string)$row['document_url'])));
            $documents[] = $row;
        }

        $added = 0;
        $usedNames = array();
        foreach ($documents as $row) {
            foreach ($row['document_urls'] as $documentUrl) {
                $content = $this->readHotelDocument($documentUrl, $documentType);
                if ($content === false || $content === '') continue;

                $urlPath = parse_url($documentUrl, PHP_URL_PATH);
                $extension = strtolower(pathinfo($urlPath ? $urlPath : $documentUrl, PATHINFO_EXTENSION));
                if (!preg_match('/^[a-z0-9]{1,8}$/', $extension)) $extension = 'pdf';
                $reference = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string)$row['reference_no']);
                if ($reference === '') $reference = 'booking-'.$row['booking_id'];
                $baseName = $reference.'-'.$fileLabel.'-'.$row['document_id'];
                $safeSpocName = trim(preg_replace('/[^A-Za-z0-9 _-]+/', '-', $row['spoc_key']), ' .-_');
                if ($safeSpocName === '') $safeSpocName = 'Unknown-SPOC';
                $folder = $safeSpocName.'/';
                $entryName = $folder.$baseName.'.'.$extension;
                $suffix = 2;
                while (isset($usedNames[strtolower($entryName)])) {
                    $entryName = $folder.$baseName.'-'.$suffix.'.'.$extension;
                    $suffix++;
                }
                $usedNames[strtolower($entryName)] = true;
                if ($zip->addFromString($entryName, $content)) $added++;
            }
        }
        $zip->close();

        if (!$added || !is_file($zipPath) || filesize($zipPath) <= 0) {
            if (is_file($zipPath)) @unlink($zipPath);
            $this->response($this->json(array('success'=>'0', 'error'=>'No hotel documents were found for the selected filters.')), 404);
        }

        $downloadName = $fileLabel.'s-'.date('Y-m-d-His').'.zip';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="'.$downloadName.'"');
        header('Content-Length: '.filesize($zipPath));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($zipPath);
        @unlink($zipPath);
        exit;
    }

    private function downloadhoteldocumentsbybookingids()
    {
        // Retain the old URL as an alias while consumers move to downloadHotelDocuments.
        $this->downloadhoteldocuments();
    }

    private function isValidHotelDocumentDate($value)
    {
        $date = DateTime::createFromFormat('Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value;
    }

    private function readHotelDocument($documentUrl, $documentType)
    {
        $documentUrl = trim((string)$documentUrl);
        if ($documentUrl === '') return false;

        $publicRoot = dirname(dirname(__DIR__));
        $urlPath = parse_url($documentUrl, PHP_URL_PATH);
        $relativePath = ltrim($urlPath ? rawurldecode($urlPath) : $documentUrl, '/');
        if (strpos($relativePath, 'images/') === 0) $relativePath = substr($relativePath, 7);
        $folder = $documentType === 'hotel_bill' ? 'bills' : 'hotel_payment_vouchers';
        $candidates = array(
            $publicRoot.'/images/'.$relativePath,
            $publicRoot.'/images/'.$folder.'/'.basename($relativePath)
        );
        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) return file_get_contents($candidate);
        }

        if (!preg_match('#^https?://#i', $documentUrl)) return false;
        $host = strtolower((string)parse_url($documentUrl, PHP_URL_HOST));
        $allowedHost = $host === 'corporate.taxivaxi.com'
            || substr($host, -14) === '.amazonaws.com';
        if (!$allowedHost) return false;

        $context = stream_context_create(array('http'=>array(
            'timeout'=>20,
            'follow_location'=>1,
            'max_redirects'=>3,
            'user_agent'=>'TaxiVaxi-Hotel-Document-Downloader/1.0'
        )));
        return @file_get_contents(str_replace(' ', '%20', $documentUrl), false, $context);
    }
    
    
}

// Initiiate Library
$api = new REPORTS();
$api->processApi();
