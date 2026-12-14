<?php

ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");
// require_once('../phpMailer/class.phpmailer.php');

//define('BASE_PATH','https://testbiz.taxivaxi.in/images/');
define('BASE_PATH', 'https://corporate.taxivaxi.com/images/');


define('VOUCHER_PAYMENT_RECEIPTS', BASE_PATH . 'voucher_payment_receipts/');
define('PAYMENT_VOUCHERS', BASE_PATH . 'payment_vouchers/');
define('PAID_PAYMENT_VOUCHERS', BASE_PATH . 'paid_payment_vouchers/');
define('VOUCHER_PERMISSION_FILES', BASE_PATH . 'voucher_permission_files/');

define('BASE_FILE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/');

define('VOUCHER_PAYMENT_RECEIPTS_PATH', BASE_FILE_PATH . 'voucher_payment_receipts/');
define('PAYMENT_VOUCHERS_PATH', BASE_FILE_PATH . 'payment_vouchers/');
define('PAID_PAYMENT_VOUCHERS_PATH', BASE_FILE_PATH . 'paid_payment_vouchers/');
define('VOUCHER_PERMISSION_FILES_PATH', BASE_FILE_PATH . 'voucher_permission_files/');

//define("TAXIVAXI_VOUCHER_EMAILS","balwant@taxivaxi.in");
define("TAXIVAXI_VOUCHER_EMAILS", "vinod@taxivaxi.com");
define("TAXIVAXI_VOUCHER_OP_LEVEL1_EMAILS", "vinod@taxivaxi.com");
define("TAXIVAXI_VOUCHER_OP_LEVEL2_EMAILS", "vinod@taxivaxi.com");
require_once(__DIR__ . '/../../sxlsx/PHPExcel/Classes/PHPExcel.php');

class PaymentVoucher extends REST {

    public $data = "";
    private $db = NULL;

    // Helper Functions
    public function __construct() {
        parent::__construct();    // Init parent contructor
        $this->dbConnect();     // Initiate Database connection
    }

    public function __destruct() {
        $this->dbClose();     // Initiate Database connection
    }

    private function dbConnect() {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db)
            mysqli_select_db($this->db, DB);
    }

    private function dbClose() {
        mysqli_close($this->db);
    }

    public function processApi() {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".
    }

    function getData($query) {
        $result = mysqli_query($this->db, $query);
        $data = array();
        foreach ($result as $row) {
            $data[] = $row;
        }

        return $data;
    }

    // Taxi Accounts APIs
    private function taxisAdvanceCreateVoucher() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
       
        // Request Parameters
        $operator_id = $this->_request['operator_id'];
        $service_type = $this->_request['service_type'];
        $payment_type = $this->_request['payment_type'];

        $bill_no = $this->_request['bill_no'];
        if (empty($bill_no))
            $bill_no = '';

        $vendor_bill_amount = $this->_request['vendor_bill_amount'];
        if (empty($vendor_bill_amount)) {
            if ($payment_type == '1')
                $vendor_bill_amount = $this->_request['netamount'];
        }


        $adjustment_amount = $this->_request['adjustment_amount'];
        if (empty($adjustment_amount))
            $adjustment_amount = 0;

        $tds = $this->_request['tds'];
        if (empty($tds))
            $tds = 0;
            
        $system_generated_tds = $this->_request['system_generated_tds'];
        if ($system_generated_tds === '' || $system_generated_tds === null)
            $system_generated_tds = 0;

        $gst = $this->_request['gst'];
        if (empty($gst))
            $gst = 0;

        $netamount = $this->_request['netamount'];
        if (empty($netamount))
            $netamount = 0;

        $onlineportal_value = $this->_request['onlineportal_value'];
        if (empty($onlineportal_value))
            $onlineportal_value = 0;

        $reimbursement_value = $this->_request['reimbursement_value'];
        if (empty($reimbursement_value))
            $reimbursement_value = 0;

        $voucher_type = $this->_request['voucher_type'];
        if (empty($voucher_type))
            $voucher_type = 0;

        $remarks = mysqli_escape_string($this->db, $this->_request['remarks']);
        $approval_file = $this->_request['approval_file'];
        $calculation_file = $this->_request['calculation_file'];
        $billdoc_file = $this->_request['billdoc_file'];
        $booking_id = $this->_request['booking_id'];

        if ($voucher_type == '1')
            $voucher_status = '5';
        else
            $voucher_status = 0;

        $previous_status = $this->_request['previous_status'];

        $vendor_name = $this->_request['vendor_name'];
        $beneficiary_name = $this->_request['beneficiary_name'];
        $account_number = $this->_request['account_number'];
        $bank_name = $this->_request['bank_name'];
        $bank_ifsc_code = $this->_request['bank_ifsc_code'];

        if (empty($vendor_name)) {
            $vendor_name = '';
            $beneficiary_name = '';
            $account_number = '';
            $bank_name = '';
            $bank_ifsc_code = '';
        }

        if (!empty($vendor_name))
            $operator_id = '0';

        $voucher_id = $this->_request['voucher_id'];
        $no_of_booking = $this->_request['no_of_booking'];
        $advance_amount = $this->_request['advance_amount'];
        $total_bill_amount = $this->_request['total_bill_amount'];
         
        if ($service_type == 'Taxi') {
            $clean_remarks = str_replace(["\\r\\n","\r\n", "\r", "\n", "\\r", "\\n"], ' ', $remarks);
        
            $remark = preg_split('/\s+/', trim($clean_remarks));
        
            $remark = array_filter($remark);
        
            $booking_ids_array = array_values($remark);
        }
        
        $operator_bill_id=$this->_request['operator_bill_id'];
        $is_voucher_section=$this->_request['is_voucher_section'];
        $remarks2 = mysqli_escape_string($this->db, $this->_request['remarks2']);
        $qr_code=$this->_request['qr_code'];
        $gross_advance_amount=$this->_request['gross_advance_amount'];
        
        if(empty($qr_code)){
         $qr_code=$this->_request['qr_code_url'];  
        }
   
        if ($gross_advance_amount < $advance_amount) {
            $success = array(
                'success' => "0",
                'message' => "Something went wrong while creating voucher please contact with system admin.",
                'error' => "Something went wrong while creating voucher please contact with system admin."
            );
            $this->response($this->json($success), 200);
            return;
        }
       
        try {
            mysqli_begin_transaction($this->db);
            
            if($service_type == 'Taxi'){
                 if($is_voucher_section == 1){
                        $query_update = "UPDATE `vendor_payment_voucher` SET vendor_id='$operator_id' ,vendor_name='$vendor_name' ,beneficiary_name='$beneficiary_name' ,account_number='$account_number' ,bank_name='$bank_name' ,bank_ifsc_code='$bank_ifsc_code' , service_type='$service_type' ,online_portal_value='$onlineportal_value' , reimbursement_value='$reimbursement_value' , voucher_type='$voucher_type' , payment_type='$payment_type' , bill_amount= $vendor_bill_amount, adj_dedu_amount=$adjustment_amount , tds=$tds, system_generated_tds='$system_generated_tds', gst=$gst , net_amount='$netamount' , approval_file= '$approval_file', billdoc_file='$billdoc_file' , calculation_file='$calculation_file' , booking_id='$booking_id' , voucher_status='$voucher_status',voucher_bill_number= '$bill_no',no_of_booking='$no_of_booking',advance_amount='$advance_amount',total_bill_amount='$total_bill_amount',operator_bill_ids='$operator_bill_id',remark_by_account_team='$remarks2',modified_by='$admin_id',qr_code='$qr_code',gross_advance_amount='$gross_advance_amount' WHERE id = '$voucher_id'";
                        $query = "INSERT INTO vendor_payment_voucher (vendor_id,vendor_name,beneficiary_name,account_number,bank_name,bank_ifsc_code, service_type,online_portal_value, reimbursement_value, voucher_type, payment_type, bill_amount, adj_dedu_amount, tds, system_generated_tds, gst, net_amount, remarks, approval_file, billdoc_file, calculation_file, booking_id, voucher_created_by, voucher_status,voucher_previous_status, created ,voucher_bill_number,no_of_booking,advance_amount,total_bill_amount,operator_bill_ids,modified_by,qr_code,gross_advance_amount)VALUES ('$operator_id','$vendor_name','$beneficiary_name','$account_number','$bank_name','$bank_ifsc_code', '$service_type','$onlineportal_value','$reimbursement_value','$voucher_type','$payment_type',$vendor_bill_amount, $adjustment_amount,$tds,'$system_generated_tds',$gst,'$netamount','$remarks','$approval_file','$billdoc_file','$calculation_file','$booking_id','$admin_id','$voucher_status','$voucher_status', NOW() ,'$bill_no','$no_of_booking','$advance_amount','$total_bill_amount','$operator_bill_id','$admin_id','$qr_code','$gross_advance_amount');";
                 }else {
                    $query_update = "UPDATE `vendor_payment_voucher` SET vendor_id='$operator_id' ,vendor_name='$vendor_name' ,beneficiary_name='$beneficiary_name' ,account_number='$account_number' ,bank_name='$bank_name' ,bank_ifsc_code='$bank_ifsc_code' , service_type='$service_type' ,online_portal_value='$onlineportal_value' , reimbursement_value='$reimbursement_value' , voucher_type='$voucher_type' , payment_type='$payment_type' , bill_amount= $vendor_bill_amount, adj_dedu_amount=$adjustment_amount , tds=$tds, system_generated_tds='$system_generated_tds', gst=$gst , net_amount='$netamount' , approval_file= '$approval_file', billdoc_file='$billdoc_file' , calculation_file='$calculation_file' , booking_id='$booking_id' , voucher_status='$previous_status',voucher_bill_number= '$operator_bill_id',no_of_booking='$no_of_booking',advance_amount='$advance_amount',total_bill_amount='$total_bill_amount',operator_bill_ids='$operator_bill_id',remark_by_account_team='$remarks2',modified_by='$admin_id',qr_code='$qr_code',gross_advance_amount='$gross_advance_amount' WHERE id = '$voucher_id'";
                    $query = "INSERT INTO vendor_payment_voucher (vendor_id,vendor_name,beneficiary_name,account_number,bank_name,bank_ifsc_code, service_type,online_portal_value, reimbursement_value, voucher_type, payment_type, bill_amount, adj_dedu_amount, tds, system_generated_tds, gst, net_amount, remarks, approval_file, billdoc_file, calculation_file, booking_id, voucher_created_by, voucher_status,voucher_previous_status, created ,voucher_bill_number,no_of_booking,advance_amount,total_bill_amount,operator_bill_ids,modified_by,qr_code,gross_advance_amount)VALUES ('$operator_id','$vendor_name','$beneficiary_name','$account_number','$bank_name','$bank_ifsc_code', '$service_type','$onlineportal_value','$reimbursement_value','$voucher_type','$payment_type',$vendor_bill_amount, $adjustment_amount,$tds,'$system_generated_tds',$gst,'$netamount','$remarks','$approval_file','$billdoc_file','$calculation_file','$booking_id','$admin_id','$voucher_status','$voucher_status', NOW() ,'$operator_bill_id','$no_of_booking','$advance_amount','$total_bill_amount','$operator_bill_id','$admin_id','$qr_code','$gross_advance_amount')";
                 }
            }else{
                $query_update = "UPDATE `vendor_payment_voucher` SET vendor_id='$operator_id' ,vendor_name='$vendor_name' ,beneficiary_name='$beneficiary_name' ,account_number='$account_number' ,bank_name='$bank_name' ,bank_ifsc_code='$bank_ifsc_code' , service_type='$service_type' ,online_portal_value='$onlineportal_value' , reimbursement_value='$reimbursement_value' , voucher_type='$voucher_type' , payment_type='$payment_type' , bill_amount= $vendor_bill_amount, adj_dedu_amount=$adjustment_amount , tds=$tds, system_generated_tds='$system_generated_tds', gst=$gst , net_amount='$netamount' , approval_file= '$approval_file', billdoc_file='$billdoc_file' , calculation_file='$calculation_file' , booking_id='$booking_id' , voucher_status='$previous_status',voucher_bill_number= '$bill_no',no_of_booking='$no_of_booking',advance_amount='$advance_amount',total_bill_amount='$total_bill_amount',operator_bill_ids='$operator_bill_id',remark_by_account_team='$remarks2',modified_by='$admin_id',gross_advance_amount='$gross_advance_amount' WHERE id = '$voucher_id'";
                $query = "INSERT INTO vendor_payment_voucher (vendor_id,vendor_name,beneficiary_name,account_number,bank_name,bank_ifsc_code, service_type,online_portal_value, reimbursement_value, voucher_type, payment_type, bill_amount, adj_dedu_amount, tds, system_generated_tds, gst, net_amount, remarks, approval_file, billdoc_file, calculation_file, booking_id, voucher_created_by, voucher_status,voucher_previous_status, created ,voucher_bill_number,no_of_booking,advance_amount,total_bill_amount,operator_bill_ids,modified_by,gross_advance_amount)VALUES ('$operator_id','$vendor_name','$beneficiary_name','$account_number','$bank_name','$bank_ifsc_code', '$service_type','$onlineportal_value','$reimbursement_value','$voucher_type','$payment_type',$vendor_bill_amount, $adjustment_amount,$tds,'$system_generated_tds',$gst,'$netamount','$remarks','$approval_file','$billdoc_file','$calculation_file','$booking_id','$admin_id','$voucher_status','$voucher_status', NOW() ,'$bill_no','$no_of_booking','$advance_amount','$total_bill_amount','$operator_bill_id','$admin_id','$gross_advance_amount');";
           }
           
            if (empty($voucher_id)) {
                if($is_voucher_section == 1){
                    if($service_type == 'Taxi'){
                            foreach($booking_ids_array as $booking_id){
                                $b_id = preg_replace('/[a-zA-Z]+/', '', $booking_id);
                                $sql=mysqli_query($this->db, "SELECT pickup_datetime FROM bookings WHERE id = '$b_id'");
                                $booking_data = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                                $pickup_datetime=$booking_data['pickup_datetime'];
                                if($pickup_datetime >= '2025-02-01'){
                                    $success = array('success' => "0", 'message' => 'Your booking is for February. You can create a voucher in the operator invoice section.','error'=>'');
                                    $this->response($this->json($success), 200);
                                }
                            }
                        }
                }
                
                $check_voucher_bill_exist_or_not = "SELECT id FROM vendor_payment_voucher WHERE service_type = '$service_type' and vendor_id= '$operator_id' and voucher_bill_number='$bill_no'";
                $result = mysqli_query($this->db, $check_voucher_bill_exist_or_not);
           
                if (!empty($bill_no)) {
                    if (mysqli_num_rows($result) == 0) {
                        $mesg = mysqli_query($this->db, $query);
                        $last_insert_id = mysqli_insert_id($this->db);
                    } else {
                        $success = array('success' => "0", 'message' => "Voucher Already Present..!!!", 'error' => $check_voucher_bill_exist_or_not);
                        $this->response($this->json($success), 200);
                    }
                } else {

                    $mesg = mysqli_query($this->db, $query);
                    $last_insert_id = mysqli_insert_id($this->db);

                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }

                if($service_type == 'Taxi'){
                  
                    foreach($booking_ids_array as $booking_id){
                        $b_id = preg_replace('/[a-zA-Z]+/', '', $booking_id);
                         mysqli_query($this->db, "UPDATE bookings SET is_voucher_created='1',modified_by='$admin_id',voucher_id = CASE WHEN voucher_id IS NULL OR voucher_id = '' THEN '$last_insert_id' ELSE CONCAT(voucher_id, ',', '$last_insert_id') END WHERE id = '$b_id'");
                        mysqli_query($this->db, "UPDATE bookings SET duty_slip_status = 5,modified_by='$admin_id' WHERE is_voucher_created='1' AND id = '$b_id'");
                        // mysqli_query($this->db, "UPDATE bookings SET duty_slip_status = 5 WHERE is_voucher_created='1',voucher_id = CASE WHEN voucher_id IS NULL OR voucher_id = '' THEN '$last_insert_id' ELSE CONCAT(voucher_id, ',', '$last_insert_id') END WHERE id = '$b_id'");
                    }
                }
                
                $refrance_no = strtoupper('VCH-' . $service_type . '-' . $last_insert_id);

                $update_refrance_no = "UPDATE vendor_payment_voucher SET voucher_reference_no= '$refrance_no' WHERE id= '$last_insert_id'";
                $mesg = mysqli_query($this->db, $update_refrance_no);
            } else {
 
                mysqli_query($this->db, $query_update);
             
                $last_insert_id = $voucher_id;
            }

            $query222 = mysqli_query($this->db, "SELECT * from vendor_payment_voucher WHERE id = '$last_insert_id'");
            //$mesg = mysqli_query($this->db, $query222);
            if (mysqli_num_rows($query222) > 0) {
                $voucher_data = mysqli_fetch_array($query222, MYSQLI_ASSOC);
            }

            // $html = $this->createVoucherPdfHTML($voucher_data);
            // $voucher_url = $this->createVoucherSlipPDF($voucher_data, $html);

            $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url',modified_by='$admin_id' WHERE id = '$last_insert_id';";
            $mesg = mysqli_query($this->db, $query2);

            $voucher_approval_email = $this->get_all_voucher_approval_mail();
            //$voucher_payment_email = $this->get_all_voucher_payment_mail();
            $mail_body = $this->fill_table_details_of_voucher($voucher_data);
            $mail_subject = $voucher_data['id'] . " - Voucher Created Successfully";

            // $Success = sendSwiftMail(TAXIVAXI_VOUCHER_EMAILS, $mail_subject, $mail_body, '', '', $voucher_url);
            mysqli_commit($this->db);
            $success = array('success' => "1", 'message' => "Taxi Voucher $refrance_no Added Successfully!!!", 'error' => '');
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            mysqli_rollback($this->db); 
            $response = array(
                'success' => "0", 
                'error' => $e->getMessage(),  // Include the exception message
                'trace' => $e->getTraceAsString()  // Optional: Include the stack trace for debugging
            );
            $this->response($this->json($response), 200);
        }
    }

    private function taxisAdvanceMakeVoucherPayment() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters
        $voucher_id = $this->_request['voucher_id'];
        $date_of_payment = $this->_request['date_of_payment'];
        $final_amount_pay = $this->_request['final_amount_pay'];

        $vendor_bill_amount = $this->_request['vendor_bill_amount'];
        if (empty($vendor_bill_amount))
            $vendor_bill_amount = '0.0';

        $adjustment_amount = $this->_request['adjustment_amount'];
        if (empty($adjustment_amount))
            $adjustment_amount = '0.0';

        $tds = $this->_request['tds'];
        if (empty($tds))
            $tds = '0.0';

        $gst = $this->_request['gst'];
        if (empty($gst))
            $gst = '0.0';

        $remarks = $this->_request['remarks'];  // Get the remarks from the request
        $remark = explode(' ', $remarks);
        $booking_ids = implode(',', $remark);
        $booking_ids_array = explode(',',$booking_ids);

        $payment_voucher = $this->_request['payment_voucher'];
        $other_documents_1 = $this->_request['other_documents_1'];
        $other_documents_2 = $this->_request['other_documents_2'];

        $final_amount_pay = $this->_request['final_amount_pay'];

        $final_amount_pay_paid = $this->_request['final_amount_pay_paid'];
        $netamount = $this->_request['netamount'];
        $total_remaning = $this->_request['total_remaning'];

        $per_booking_advance_paid=$final_amount_pay_paid/(count($booking_ids_array));

        if (empty($total_remaning)) {
            $remaining_amount = $final_amount_pay - $final_amount_pay_paid;
        } else {
            $remaining_amount = $total_remaning - $final_amount_pay_paid;
        }

        $type= $this->_request['type'];
                $sq1 = mysqli_query($this->db,"SELECT advance_amount,gross_advance_amount from vendor_payment_voucher WHERE id='$voucher_id' limit 1");
            
            $rlt1 = mysqli_fetch_array($sq1, MYSQLI_ASSOC);
              
            $v_advance_amount=$rlt1['advance_amount'];
            $v_gross_advance_amount=$rlt1['gross_advance_amount'];
            
            if ($v_gross_advance_amount < $v_advance_amount) {
                $success = array(
                    'success' => "0",
                    'message' => "Something went wrong while creating voucher please contact with system admin.",
                    'error' => "Something went wrong while creating voucher please contact with system admin."
                );
                $this->response($this->json($success), 200);
                return;
            }

        try {
            $query = "INSERT INTO vendor_payment_voucher_paid (voucher_id, date_of_payment, amount_payable, adj_dedu_amount, final_amount, tds, gst, remarks, payment_voucher, other_documents_1, other_documents_2, voucher_paid_by, paid_amount) VALUES ('$voucher_id', '$date_of_payment','$vendor_bill_amount', '$adjustment_amount','$final_amount_pay','$tds','$gst','$remarks','$payment_voucher','$other_documents_1','$other_documents_2','$admin_id', '$final_amount_pay_paid');";

            $mesg = mysqli_query($this->db, $query);
            $last_insert_id = mysqli_insert_id($this->db);

            if (floor($remaining_amount) <= 0) {
                // value in betwwen 0 and 1  THEN UPDATE TO PAID 
                $query21 = "UPDATE vendor_payment_voucher SET voucher_status = '2',"
                        . "voucher_paid_amount = voucher_paid_amount +$final_amount_pay_paid,"
                        . "voucher_remaining_amount= net_amount - (voucher_paid_amount+$tds),"
                        . "voucher_paid_by='$admin_id', payment_status_updated_date=NOW(), tds='$tds',modified_by='$admin_id' "
                        . "WHERE id = '$voucher_id'";
                $mesg = mysqli_query($this->db, $query21);

                //$chanage_booking_statu_query = "UPDATE bookings AS b INNER JOIN operator_self_invoices AS op ON b.id = op.booking_id INNER JOIN vendor_payment_voucher AS vp ON vp.voucher_bill_number = op.bill_number
		        //		 SET b.is_op_payment_complete = '1' WHERE  b.id = op.booking_id and b.operator_id = vp.vendor_id and vp.service_type='Taxi'";
                //$mesg = mysqli_query($this->db, $chanage_booking_statu_query);

                $last_insert_id = $voucher_id;
            } else {

                // value NOT in betwwen 0 and 1  THEN UPDATE TO PARTIAL PAYMENT 
                $query2 = "UPDATE vendor_payment_voucher SET voucher_status = '6',"
                        . "voucher_paid_amount = voucher_paid_amount + $final_amount_pay_paid ,"
                        . "voucher_remaining_amount= net_amount - (voucher_paid_amount+$tds), "
                        . "voucher_paid_by='$admin_id', payment_status_updated_date=NOW() ,tds='$tds',modified_by='$admin_id' "
                        . "WHERE id = '$voucher_id'";
                $mesg = mysqli_query($this->db, $query2);

                //$chanage_booking_statu_query = "UPDATE bookings AS b INNER JOIN operator_self_invoices AS op ON b.id = op.booking_id INNER JOIN vendor_payment_voucher AS vp ON vp.voucher_bill_number = op.bill_number
		        //			 SET b.is_op_payment_partial = '1' WHERE  b.id = op.booking_id and b.operator_id = vp.vendor_id and vp.service_type='Taxi'";
                //$mesg = mysqli_query($this->db, $chanage_booking_statu_query);
                $last_insert_id = $voucher_id;
            } 

            if($type == 'Booking advance payment'){
                foreach($booking_ids_array as $booking_id){
                    $b_id = preg_replace('/[a-zA-Z]+/', '', $booking_id);
                    
                    mysqli_query($this->db,"UPDATE operator_advance_payments SET payment_date='$date_of_payment', payment_slip='$payment_voucher',user_id='$admin_id', is_paid='1' where booking_id='$b_id'" );
                    mysqli_query($this->db,"UPDATE bookings SET op_advance_payment_status='6',modified_by='$admin_id' WHERE id = '$b_id'");
                }
            }
            
            $voucher_details=array();
            $sq = mysqli_query($this->db,"SELECT v.voucher_reference_no,v.service_type,v.bill_amount,v.payment_type,o.operator_name,o.operator_email,o.operator_contact,GROUP_CONCAT(DISTINCT b.reference_no) `reference_no`,v.net_amount,v.advance_amount,v.adj_dedu_amount,v.tds,v.voucher_paid_amount,vp.payment_voucher,GROUP_CONCAT(DISTINCT osi.bill_number) `op_bill_number`,vp.paid_amount from vendor_payment_voucher `v` INNER JOIN operators `o` ON v.vendor_id = o.id INNER JOIN bookings `b` ON FIND_IN_SET(v.id,b.voucher_id) INNER JOIN vendor_payment_voucher_paid `vp` ON v.id=vp.voucher_id LEFT JOIN operator_self_invoices `osi` ON b.id=osi.booking_id WHERE v.id='$voucher_id' limit 1");
            
            $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
              
            $voucher_details['voucher_reference_no']=$rlt['voucher_reference_no'];
            
            if($rlt['payment_type'] == '0')
            $voucher_details['payment_type']='Bill Payment';
            if($rlt['payment_type'] == '1')
            $voucher_details['payment_type']='Advance Payment';
             
            $voucher_details['operator_name']=$rlt['operator_name'];
            $voucher_details['operator_email']=$rlt['operator_email'];
            $voucher_details['operator_contact']=$rlt['operator_contact'];
            $voucher_details['booking_id']=$rlt['reference_no'];
            $voucher_details['bill_amount']=$rlt['bill_amount'];
            $voucher_details['operator_bill_ids']=$rlt['op_bill_number'];
            $voucher_details['advance_amount']=$rlt['advance_amount'];
            $voucher_details['adj_dedu_amount']=$rlt['adj_dedu_amount'];
            $voucher_details['tds']=$rlt['tds'];
            $voucher_details['voucher_paid_amount']=$rlt['paid_amount'];
            $voucher_details['payment_voucher']=$rlt['payment_voucher'];
            $voucher_details['net_amount']=$rlt['net_amount'];
            $service_type=$rlt['service_type'];

            if($service_type == 'Taxi'){
                $mail_body = operatorPaymentAdviceSendEmail($voucher_details);
                // if(empty($voucher_details['payment_voucher']))
                // $this->sendAsyncEmail("sendEmail",$voucher_details['operator_email'], "Payment Advice", $mail_body,"",'cab@cotrav.co',"","","");
                // else
                // $this->sendAsyncEmail("sendEmail",$voucher_details['operator_email'], 'Payment Advice', $mail_body,"",'cab@cotrav.co',"","",$voucher_details['payment_voucher']);
               
                if($voucher_details['payment_type']=='Bill Payment'){
                 $dynamicDataForBillPayment = [$voucher_details['voucher_reference_no'],$voucher_details['operator_bill_ids'],$voucher_details['booking_id'],$voucher_details['bill_amount'],
                 $voucher_details['advance_amount'],$voucher_details['adj_dedu_amount'],$voucher_details['tds'],$voucher_details['voucher_paid_amount']];

                        //  sendWhatsappMessageTaxivaxiWithHeader('payment_advice_bill', $dynamicDataForBillPayment, $voucher_details['payment_voucher'], '91'.$voucher_details['operator_contact'],$voucher_details['voucher_reference_no']);
                        $mail_attachments = array();
                        if (!empty($voucher_details['payment_voucher'])) {
                            $mail_attachments[] = $voucher_details['payment_voucher'];
                        }
                        $whatsapp_number = preg_replace('/\D+/', '', (string) $voucher_details['operator_contact']);
                        if (strlen($whatsapp_number) === 10) {
                            $whatsapp_number = '91' . $whatsapp_number;
                        }
        
                        $bill_payment_excel = null;
                        $bill_payment_excel = $this->createTaxiBillPaymentExcel($voucher_id);
                        if ($bill_payment_excel) {
                            $mail_attachments[] = $bill_payment_excel['url'];
                        }
        
                        $email_attachment_string = !empty($mail_attachments) ? implode(',', $mail_attachments) : '';
                        $this->sendAsyncEmail("sendEmail",$voucher_details['operator_email'], 'Payment Advice', $mail_body,"",'cab@cotrav.co',"","",$email_attachment_string);
                    
                        $dynamicDataForPaymentBreakdown = [
                            $voucher_details['payment_type'],
                            $voucher_details['voucher_reference_no'],
                            $voucher_details['booking_id'],
                            $voucher_details['voucher_paid_amount'],
                            date('d-m-Y', strtotime($date_of_payment))
                        ];
                        sendWhatsappMessageTaxivaxiWithHeader1('payment_advice_bill', $dynamicDataForBillPayment, $voucher_details['payment_voucher'], '91'.$voucher_details['operator_contact'], $voucher_details['voucher_reference_no'] . '.pdf');
                    if ($bill_payment_excel) {
                        sendWhatsappMessageTaxivaxiWithHeader1('payment_advice_bill_2', $dynamicDataForBillPayment, $bill_payment_excel['url'],  '91'.$voucher_details['operator_contact'], $bill_payment_excel['filename']);
                       
                    }
                    
                  }
                
                if($voucher_details['payment_type']=='Advance Payment'){
                    $dynamicDataForPaymentBreakdown = [
                        $voucher_details['payment_type'],
                        $voucher_details['voucher_reference_no'],
                        $voucher_details['voucher_paid_amount'],
                        date('d-m-Y', strtotime($date_of_payment))
                    ];
                    $dynamicDataForPaymentBreakdown1 = [
                        $voucher_details['voucher_reference_no'],
                        $voucher_details['voucher_paid_amount'],
                        date('d-m-Y', strtotime($date_of_payment))
                    ];
                    $advance_payment_excel = $this->createTaxiAdvancePaymentExcel($voucher_id);
                    if ($advance_payment_excel) {
                        sendWhatsappMessageTaxivaxiWithHeader1('payment_breakdown', $dynamicDataForPaymentBreakdown, $advance_payment_excel['url'], '91'.$voucher_details['operator_contact'], $advance_payment_excel['filename']);
                        // sendWhatsappMessageTaxivaxiWithHeader1('payment_breakdown', $dynamicDataForPaymentBreakdown, $advance_payment_excel['url'], '8999463315', $advance_payment_excel['filename']);
                    }
                    sendWhatsappMessageTaxivaxiWithHeader1('payment_advance_advice', $dynamicDataForPaymentBreakdown1,  $voucher_details['payment_voucher'], '91'.$voucher_details['operator_contact'], $voucher_details['voucher_reference_no'] . '.pdf');
                    
                    $mail_attachments = array();
                        if (!empty($voucher_details['payment_voucher'])) {
                            $mail_attachments[] = $voucher_details['payment_voucher'];
                        }
                        $whatsapp_number = preg_replace('/\D+/', '', (string) $voucher_details['operator_contact']);
                        if (strlen($whatsapp_number) === 10) {
                            $whatsapp_number = '91' . $whatsapp_number;
                        }
        
                        $mail_attachments[] = $advance_payment_excel['url'];
                        
                        $email_attachment_string = !empty($mail_attachments) ? implode(',', $mail_attachments) : '';
                        $this->sendAsyncEmail("sendEmail",$voucher_details['operator_email'], 'Payment Advice', $mail_body,"",'cab@cotrav.co',"","",$email_attachment_string);
                        
                  
                }
            
            }
             
           
            $success = array('success' => "1", 'message' => "Taxi Voucher Added Successfully!!!", 'error' =>$voucher_details['payment_voucher']);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function paymentVoucherChangeStatus() {
    
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $voucher_id = $this->_request['voucher_id'];
        $status = $this->_request['v_status'];
        $reject_reason = $this->_request['voucher_reason'];
        $reject_doc_file_name = $this->_request['reject_file_log'];
        $voucher_current_status = $this->_request['previous_status'];

        if (empty($voucher_current_status))
            $voucher_current_status = 0;

        if (empty($reject_doc_file_name))
            $reject_doc_file_name = "";


        if (empty($reject_reason))
            $reject_reason = 0;
    
        if ($status == '0') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status',modified_by='$admin_id' WHERE id = '$voucher_id';";
        } elseif ($status == '1') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_approved_by='$admin_id', voucher_approved_reason='$reject_reason',approved_date=NOW(),modified_by='$admin_id'  WHERE id = '$voucher_id';";
        } elseif ($status == '12') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_account_approved_by='$admin_id', voucher_account_approved_reason='$reject_reason',voucher_account_approved_date=NOW(),voucher_approved_level2_by='$admin_id', voucher_approved_level2_reason='',voucher_approved_level2_date=NOW(),modified_by='$admin_id'  WHERE id = '$voucher_id';";
        } elseif ($status == '123') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_approved_level2_by='$admin_id', voucher_approved_level2_reason='$reject_reason',voucher_approved_level2_date=NOW()  WHERE id = '$voucher_id';";
        } elseif ($status == '2') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_paid_by='$admin_id',payment_status_updated_date=NOW(),modified_by='$admin_id'  WHERE id = '$voucher_id';";
        } elseif ($status == '3') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_reject_by='$admin_id', voucher_reject_reason='$reject_reason', voucher_previous_status='$voucher_current_status', reject_doc_file_name='$reject_doc_file_name', voucher_reject_date=NOW(),modified_by='$admin_id'  WHERE id = '$voucher_id';";
        } elseif ($status == '7') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status',modified_by='$admin_id' WHERE id = '$voucher_id';";
        } elseif ($status == '8') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status',modified_by='$admin_id' WHERE id = '$voucher_id';";
        } else {
                      
            $sq=mysqli_query($this->db,"SELECT service_type,payment_type FROM `vendor_payment_voucher` WHERE `id` = '$voucher_id'");
            $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
            $service_type=$rlt['service_type'];
              
            $payment_type=$rlt['payment_type'];
            if($service_type == 'Taxi' && $payment_type =='1'){
                $sql= mysqli_query($this->db, "select id from bookings where voucher_id LIKE '%$voucher_id%' AND is_voucher_created = '1'");
                if (mysqli_num_rows($sql) > 0) {
                   $response = array('success' => "0", 'error' => 'You cannot delete this voucher because a bill voucher has already been created for some booking IDs associated with it.');
                    $this->response($this->json($response), 200);  
                }
                
                mysqli_query($this->db,"UPDATE operator_advance_payments set is_deleted='1' WHERE `voucher_id` = $voucher_id");
            }
            
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_delete_by='$admin_id',voucher_delete_date=NOW(), voucher_previous_status='$voucher_current_status', voucher_delete_reason='$reject_reason',modified_by='$admin_id' WHERE id = '$voucher_id';";

            if($payment_type == '0'){ //Bill Payment
                mysqli_query($this->db,"UPDATE bookings SET is_voucher_created =0,voucher_undo_reason='$voucher_undo_reason',modified_by='$admin_id',voucher_id = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', voucher_id, ','), ',$voucher_id,', ',')) WHERE FIND_IN_SET('$voucher_id', voucher_id)");
            }
            if($payment_type == '1'){  //Advance Payment
                mysqli_query($this->db,"UPDATE bookings SET is_advance_voucher_created=0,voucher_undo_reason='$voucher_undo_reason',modified_by='$admin_id',voucher_id = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', voucher_id, ','), ',$voucher_id,', ',')) WHERE FIND_IN_SET('$voucher_id', voucher_id)");
            }
                
        }

        try {

            if (mysqli_query($this->db, $query)) {
                $query222 = mysqli_query($this->db, "SELECT * from vendor_payment_voucher WHERE id = '$voucher_id'");
                if (mysqli_num_rows($query222) > 0) {
                    $voucher_data = mysqli_fetch_array($query222, MYSQLI_ASSOC);
                }
                //$voucher_approval_email = $this->get_all_voucher_approval_mail();
                //$mail_body = voucherStatusChangeEmail($voucher_data);
                //$mail_subject = $voucher_data['voucher_reference_no']." | Voucher Status Change | TaxiVaxi Corporate";
                //$Success = sendSwiftMail(TAXIVAXI_VOUCHER_EMAILS, $mail_subject, $mail_body, '', '' ,$voucher_data['voucher_create_file']);

                $success = array('success' => "1", "error" => "", "response" => 'Ok');
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found' . $query);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllVouchers() {

        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        // $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;
        if ($type == 0 || $type == 1) {
            $voucherWhere = "v_base.voucher_status ='$type'";
        } else {
            $voucherWhere = "(v_base.created > (DATE_SUB(NOW(), INTERVAL 6 MONTH)) OR v_base.id IN('6498','10970','11686','11684','10984','10982','10510','12178')) AND v_base.voucher_status ='$type'";
        }

        // left join vendor_payment_voucher_paid `vp` ON v.id = vp.voucher_id 
        // vp.payment_voucher
        $query = "select '' as bill_numbers,NULL as pickup_date,v.*,wbv.name as water_bottel_vendor_name,mv.name as meal_vendor_name,b.name as bus_vendor_name,"
                . "f.name as flight_vendor_name,t.name as train_vendor_name,h.hotel_name as hotel_vendor_name,op.operator_name,op.pan_no, "
                . "v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , "
                . "tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , "
                . "tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name`, "
                . "oa.beneficiary_name as op_beneficiary_name, oa.beneficiary_account_no as op_beneficiary_account_no, "
                . "oa.bank_name as op_bank_name, oa.ifsc_code as op_ifsc_code "
                . "from (select * from vendor_payment_voucher `v_base` where $voucherWhere) `v` "
                . "left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id "
                . "left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` "
                . "ON v.voucher_approved_level2_by = tc.id left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id "
                . "left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id "
                . "left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id "
                . "left join water_bottle_vendors `wbv` ON v.vendor_id = wbv.id "
                . "left join meal_vendors `mv` ON v.vendor_id = mv.id "
                . "left join bus_vendors `b` ON v.vendor_id = b.id "
                . "left join flight_vendors `f` ON v.vendor_id = f.id "
                . "left join train_vendors `t` ON v.vendor_id = t.id "
                . "left join hotels `h` ON v.vendor_id = h.id "
                . "left join ("
                . "select oa1.operator_id, oa1.beneficiary_name, oa1.beneficiary_account_no, oa1.bank_name, oa1.ifsc_code "
                . "from operator_accounts oa1 inner join (select operator_id, MAX(id) as max_id from operator_accounts where is_active = 1 and is_approved = 1 group by operator_id) oa2 "
                . "on oa1.id = oa2.max_id "
                . "where oa1.is_active = 1 and oa1.is_approved = 1 "
                . ") `oa` ON v.vendor_id = oa.operator_id "
                . "order by v.id desc";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $voucherReferenceMap = array();
                $allReferenceNos = array();
                $voucherIds = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['voucher_booking_approve_status'] = 'NA';
                    $voucherIds[] = (int) $rlt['id'];

                    if ($type == '0' || $type == '5' || $type == '1') {
                        $remarks = str_replace(array(',', "\\r\\n", "\r\n", "\r", "\n", "\\r", "\\n"), ' ', $rlt['remarks']);
                        $bookingReferences = preg_split('/\s+/', trim($remarks));
                        $bookingReferences = array_filter(array_map('trim', $bookingReferences));
                        $voucherReferenceMap[$rlt['id']] = $bookingReferences;
                        foreach ($bookingReferences as $bookingReference) {
                            $allReferenceNos[$bookingReference] = true;
                        }
                    }

                    array_push($result, $rlt);
                }

                if (!empty($voucherIds)) {
                    $billNumbersByVoucherId = array();
                    $advanceTotalsByVoucherId = array();
                    $billTotalsByVoucherId = array();
                    $voucherIdList = implode(',', array_unique($voucherIds));
                    $billNumberQuery = "SELECT vp.id as voucher_id, "
                            . "GROUP_CONCAT(DISTINCT osi.bill_number ORDER BY osi.bill_number) AS bill_numbers, "
                            . "MAX(osi.pickup_date) as pickup_date "
                            . "FROM vendor_payment_voucher vp "
                            . "LEFT JOIN bookings bo ON FIND_IN_SET(vp.id, bo.voucher_id) > 0 "
                            . "LEFT JOIN operator_self_invoices osi ON osi.booking_id = bo.id "
                            . "WHERE vp.id IN ($voucherIdList) "
                            . "GROUP BY vp.id";
                    $billNumberSql = mysqli_query($this->db, $billNumberQuery);
                    while ($billNumberRow = mysqli_fetch_array($billNumberSql, MYSQLI_ASSOC)) {
                        $billNumbersByVoucherId[$billNumberRow['voucher_id']] = $billNumberRow;
                    }

                    $advanceTotalQuery = "SELECT vp.id AS voucher_id, "
                            . "SUM(CASE WHEN oap.is_deleted = 0 AND (vp.payment_type <> '1' OR oap.voucher_id = vp.id OR oap.voucher_id = '1') THEN oap.payment_amount ELSE 0 END) AS booking_advance_amount, "
                            . "SUM(CASE WHEN oap.is_deleted = 0 AND (vp.payment_type <> '1' OR oap.voucher_id = vp.id OR oap.voucher_id = '1') THEN IF(oap.gross_advance_amount > 0, oap.gross_advance_amount, oap.payment_amount) ELSE 0 END) AS booking_gross_advance_amount "
                            . "FROM vendor_payment_voucher vp "
                            . "LEFT JOIN bookings bo ON FIND_IN_SET(vp.id, bo.voucher_id) > 0 "
                            . "LEFT JOIN operator_advance_payments oap ON oap.booking_id = bo.id "
                            . "WHERE vp.id IN ($voucherIdList) "
                            . "GROUP BY vp.id";
                    $advanceTotalSql = mysqli_query($this->db, $advanceTotalQuery);
                    if ($advanceTotalSql) {
                        while ($advanceTotalRow = mysqli_fetch_array($advanceTotalSql, MYSQLI_ASSOC)) {
                            $advanceTotalsByVoucherId[$advanceTotalRow['voucher_id']] = $advanceTotalRow;
                        }
                    }

                    $billTotalQuery = "SELECT vp.id AS voucher_id, "
                            . "SUM(CASE WHEN aoi.booking_id IS NOT NULL THEN aoi.total_ex_tax ELSE 0 END) AS booking_bill_amount, "
                            . "SUM(CASE WHEN aoi.booking_id IS NOT NULL THEN aoi.tax ELSE 0 END) AS booking_gst, "
                            . "SUM(CASE WHEN aoi.booking_id IS NOT NULL THEN aoi.adjustment ELSE 0 END) AS booking_adjustment_amount, "
                            . "SUM(CASE WHEN aoi.booking_id IS NOT NULL THEN aoi.final_bill_amount ELSE 0 END) AS booking_total_bill_amount, "
                            . "COUNT(DISTINCT aoi.booking_id) AS reconciled_booking_count "
                            . "FROM vendor_payment_voucher vp "
                            . "LEFT JOIN bookings bo ON FIND_IN_SET(vp.id, bo.voucher_id) > 0 "
                            . "LEFT JOIN approve_operator_invoice_details aoi ON aoi.booking_id = bo.id "
                            . "WHERE vp.id IN ($voucherIdList) "
                            . "GROUP BY vp.id";
                    $billTotalSql = mysqli_query($this->db, $billTotalQuery);
                    if ($billTotalSql) {
                        while ($billTotalRow = mysqli_fetch_array($billTotalSql, MYSQLI_ASSOC)) {
                            $billTotalsByVoucherId[$billTotalRow['voucher_id']] = $billTotalRow;
                        }
                    }

                    foreach ($result as &$voucherRow) {
                        if (isset($billNumbersByVoucherId[$voucherRow['id']])) {
                            $voucherRow['bill_numbers'] = $billNumbersByVoucherId[$voucherRow['id']]['bill_numbers'];
                            $voucherRow['pickup_date'] = $billNumbersByVoucherId[$voucherRow['id']]['pickup_date'];
                        }

                        $voucherRow['booking_advance_amount'] = 0;
                        $voucherRow['booking_gross_advance_amount'] = 0;
                        $voucherRow['booking_bill_amount'] = 0;
                        $voucherRow['booking_gst'] = 0;
                        $voucherRow['booking_adjustment_amount'] = 0;
                        $voucherRow['booking_total_bill_amount'] = 0;
                        $voucherRow['reconciled_booking_count'] = 0;
                        if (isset($advanceTotalsByVoucherId[$voucherRow['id']])) {
                            $voucherRow['booking_advance_amount'] = $advanceTotalsByVoucherId[$voucherRow['id']]['booking_advance_amount'];
                            $voucherRow['booking_gross_advance_amount'] = $advanceTotalsByVoucherId[$voucherRow['id']]['booking_gross_advance_amount'];
                        }
                        if (isset($billTotalsByVoucherId[$voucherRow['id']])) {
                            $voucherRow['booking_bill_amount'] = $billTotalsByVoucherId[$voucherRow['id']]['booking_bill_amount'];
                            $voucherRow['booking_gst'] = $billTotalsByVoucherId[$voucherRow['id']]['booking_gst'];
                            $voucherRow['booking_adjustment_amount'] = $billTotalsByVoucherId[$voucherRow['id']]['booking_adjustment_amount'];
                            $voucherRow['booking_total_bill_amount'] = $billTotalsByVoucherId[$voucherRow['id']]['booking_total_bill_amount'];
                            $voucherRow['reconciled_booking_count'] = $billTotalsByVoucherId[$voucherRow['id']]['reconciled_booking_count'];
                        }
                    }
                    unset($voucherRow);
                }

                if (($type == '0' || $type == '5' || $type == '1') && !empty($allReferenceNos)) {
                    $escapedReferenceNos = array();
                    foreach (array_keys($allReferenceNos) as $referenceNo) {
                        $escapedReferenceNos[] = "'" . mysqli_real_escape_string($this->db, $referenceNo) . "'";
                    }

                    $referenceStatusMap = array();
                    if (!empty($escapedReferenceNos)) {
                        $usageQuery = "SELECT b.reference_no, i.status FROM bookings b "
                                . "LEFT JOIN invoice i ON i.booking_id = b.id "
                                . "WHERE b.reference_no IN (" . implode(',', $escapedReferenceNos) . ")";
                        $usageSql = mysqli_query($this->db, $usageQuery);
                        while ($usageRow = mysqli_fetch_array($usageSql, MYSQLI_ASSOC)) {
                            $referenceNo = $usageRow['reference_no'];
                            if (!isset($referenceStatusMap[$referenceNo])) {
                                $referenceStatusMap[$referenceNo] = array(
                                    'invoice_count' => 0,
                                    'has_not_approved' => false,
                                );
                            }

                            if ($usageRow['status'] !== null) {
                                $referenceStatusMap[$referenceNo]['invoice_count']++;
                                if (in_array((string) $usageRow['status'], array('1', '3', '7'), true)) {
                                    $referenceStatusMap[$referenceNo]['has_not_approved'] = true;
                                }
                            }
                        }
                    }

                    foreach ($result as &$voucherRow) {
                        $statusText = 'NA';
                        $voucherReferences = isset($voucherReferenceMap[$voucherRow['id']]) ? $voucherReferenceMap[$voucherRow['id']] : array();
                        $hasInvoice = false;
                        $hasUsageNotApproved = false;

                        foreach ($voucherReferences as $referenceNo) {
                            if (!empty($referenceStatusMap[$referenceNo]['invoice_count'])) {
                                $hasInvoice = true;
                            }
                            if (!empty($referenceStatusMap[$referenceNo]['has_not_approved'])) {
                                $hasUsageNotApproved = true;
                                break;
                            }
                        }

                        if ($hasUsageNotApproved) {
                            $statusText = 'Usage Not Approved';
                        } elseif ($hasInvoice) {
                            $statusText = 'Usage Approved';
                        }

                        $color = ($statusText === 'Usage Not Approved') ? 'red' : 'black';
                        $voucherRow['voucher_booking_approve_status'] = "<span style='color:$color;'>$statusText</span>";
                    }
                    unset($voucherRow);
                }
                $result = array('access_token' => $token_id, 'vouchers' => $result);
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

    private function getAllTotalVoucherPaymentAmountByType() {

        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;
        // left join vendor_payment_voucher_paid `vp` ON v.id = vp.voucher_id 
        // vp.payment_voucher
        $query = "select SUM(v.bill_amount) as total_bill_amount, SUM(v.adj_dedu_amount) as total_adj_dedu_amount,SUM(v.tds) as total_tds, SUM(v.gst) as total_gst, SUM(v.net_amount) as total_net_amount, SUM(v.voucher_paid_amount) as total_voucher_paid_amount, SUM(v.voucher_remaining_amount) as total_voucher_remaining_amount from vendor_payment_voucher `v` where v.voucher_status ='$type'  order by v.id desc";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                }
                $result = array('access_token' => $token_id, 'vouchers_amount' => $result);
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

    private function getAllTotalVoucherPaymentAmountByVendorid() {

        $token_id = $this->_request['access_token'];
        $operator_id = $this->_request['operator_id'];

        if (empty($operator_id))
            $operator_id = $this->_request['vendor_id'];

        $service_type = $this->_request['service_type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "select SUM(v.bill_amount) as total_bill_amount, SUM(v.adj_dedu_amount) as total_adj_dedu_amount,SUM(v.tds) as total_tds, SUM(v.gst) as total_gst, SUM(v.net_amount) as total_net_amount, SUM(v.voucher_paid_amount) as total_voucher_paid_amount, SUM(v.voucher_remaining_amount) as total_voucher_remaining_amount from vendor_payment_voucher `v` where v.vendor_id ='$operator_id' and service_type='$service_type'  order by v.id desc";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'vouchers_amount' => $result);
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

    private function getVendorVoucherDetailsByid() {

        $token_id = $this->_request['access_token'];
        $operator_id = $this->_request['operator_id'];
        $service_type = $this->_request['service_type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($operator_id)) {
            $operator_id = $this->_request['vendor_id'];
        }

        // left join vendor_payment_voucher_paid `vp` ON v.id = vp.voucher_id 
        // vp.payment_voucher
        $query = "select v.*,wbv.name as water_bottel_vendor_name,mv.name as meal_vendor_name,b.name as bus_vendor_name,f.name as flight_vendor_name,t.name as train_vendor_name,h.hotel_name as hotel_vendor_name,op.operator_name, v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` ON v.voucher_approved_level2_by = tc.id left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id left join water_bottle_vendors `wbv` ON v.vendor_id = wbv.id left join meal_vendors `mv` ON v.vendor_id = mv.id left join bus_vendors `b` ON v.vendor_id = b.id left join flight_vendors `f` ON v.vendor_id = f.id left join train_vendors `t` ON v.vendor_id = t.id left join hotels `h` ON v.vendor_id = h.id where v.vendor_id ='$operator_id' AND service_type='$service_type' order by v.id desc";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'vouchers' => $result);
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

    private function getVouchersDetails() {

        $token_id = $this->_request['access_token'];
        $id = $this->_request['id'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query_service_type = "SELECT `service_type` FROM `vendor_payment_voucher` WHERE id='$id' ";
        $sql_service = mysqli_query($this->db, $query_service_type);

        $get_service_type = mysqli_fetch_array($sql_service, MYSQLI_ASSOC);


        if ($get_service_type['service_type'] == "Taxi") {

            $get_details = "o.operator_name as operator_name, o.operator_email as operator_email,o.operator_contact as operator_contact,o.operator_address as operator_address, o.beneficiary_name as operator_beneficiary_name, o.beneficiary_account_no as operator_beneficiary_account_no, o.bank_name as operator_bank_name, o.ifsc_code as operator_ifsc_code";

            $join_string = "left join operators `o` on pv.vendor_id = o.id";
        } elseif ($get_service_type['service_type'] == "Meals") {

            $get_details = " mv.name as operator_name, mv.email as operator_email,mv.contact as operator_contact, mv.address as operator_address, mv.beneficiary_name as operator_beneficiary_name,mv.beneficiary_account_no as operator_beneficiary_account_no , mv.bank_name as operator_bank_name,mv.ifsc_code as operator_ifsc_code";

            $join_string = "left join meal_vendors `mv` on pv.vendor_id = mv.id";
        } elseif ($get_service_type['service_type'] == "WaterBottle") {

            $get_details = "wbv.name as operator_name, wbv.email as operator_email,wbv.contact as operator_contact, wbv.address as operator_address, wbv.beneficiary_name as operator_beneficiary_name, wbv.beneficiary_account_no as operator_beneficiary_account_no , wbv.bank_name as operator_bank_name,wbv.ifsc_code as operator_ifsc_code";

            $join_string = "left join water_bottle_vendors `wbv` on pv.vendor_id = wbv.id";
        } elseif ($get_service_type['service_type'] == "Train") {

            $get_details = "t.name as operator_name, t.email as operator_email,t.contact as operator_contact, t.address as operator_address, t.beneficiary_name as operator_beneficiary_name, t.beneficiary_account_no as operator_beneficiary_account_no , t.bank_name as operator_bank_name,t.ifsc_code as operator_ifsc_code";

            $join_string = "left join train_vendors `t` on pv.vendor_id = t.id";
        } elseif ($get_service_type['service_type'] == "Flight") {

            $get_details = "f.name as operator_name, f.email as operator_email,f.contact as operator_contact, f.address as operator_address, f.beneficiary_name as operator_beneficiary_name, f.beneficiary_account_no as operator_beneficiary_account_no , f.bank_name as operator_bank_name,f.ifsc_code as operator_ifsc_code";

            $join_string = "left join flight_vendors `f` on pv.vendor_id = f.id";
        } elseif ($get_service_type['service_type'] == "Bus") {

            $get_details = "b.name as operator_name, b.email as operator_email,b.contact as operator_contact, b.address as operator_address, b.beneficiary_name as operator_beneficiary_name, b.beneficiary_account_no as operator_beneficiary_account_no , b.bank_name as operator_bank_name,b.ifsc_code as operator_ifsc_code";

            $join_string = "left join bus_vendors `b` on pv.vendor_id = b.id";
        } elseif ($get_service_type['service_type'] == "Hotel") {

            $get_details = "h.hotel_name as operator_name, h.hotel_email as operator_email,h.hotel_contact as operator_contact, h.hotel_address as operator_address, h.beneficiary_name as operator_beneficiary_name, h.beneficiary_account_no as operator_beneficiary_account_no , h.bank_name as operator_bank_name,h.ifsc_code as operator_ifsc_code";

            $join_string = "left join hotels `h` on pv.vendor_id = h.id";
        } else {
            $get_details = "o.operator_name as operator_name, o.operator_email as operator_email,o.operator_contact as operator_contact,o.operator_address as operator_address, o.beneficiary_name as operator_beneficiary_name, o.beneficiary_account_no as operator_beneficiary_account_no, o.bank_name as operator_bank_name, o.ifsc_code as operator_ifsc_code";

            $join_string = "left join operators `o` on pv.vendor_id = o.id";
        }

        $query = "select pv.*,vp.voucher_payment_slip,vp.payment_voucher,vp.other_documents_1,vp.other_documents_2 ,pv.id as payment_voucher_id, pv.vendor_name `voucher_vendor_name`, pv.beneficiary_name `voucher_beneficiary_name`, pv.bank_name `voucher_bank_name`, pv.bank_ifsc_code `voucher_bank_ifsc_code`, pv.account_number `voucher_beneficiary_account_no` , ta.username as voucher_created_by_name, tb.username as voucher_approved_by_name, tc.username as voucher_account_approved_by_name, td.username as voucher_approved_level2_by_name, te.username as voucher_paid_by_name, tf.username as voucher_reject_by_name, tg.username as voucher_delete_by_name," . $get_details . " from vendor_payment_voucher `pv` left join taxivaxi_admins `ta` on pv.voucher_created_by = ta.id left join taxivaxi_admins `tb` on pv.voucher_approved_by = tb.id left join taxivaxi_admins `tc` on pv.voucher_account_approved_by = tc.id left join taxivaxi_admins `td` on pv.voucher_approved_level2_by = td.id left join taxivaxi_admins `te` on pv.voucher_paid_by = te.id left join taxivaxi_admins `tf` on pv.voucher_reject_by = tf.id left join taxivaxi_admins `tg` on pv.voucher_delete_by = tg.id " . $join_string . " left join vendor_payment_voucher_paid `vp` ON pv.id = vp.voucher_id where pv.id = '$id'";

        // $response = array('success' => "0", 'error' => $query);
        // $this->response($this->json($response),200);

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    if ($get_service_type['service_type'] == "Taxi") {
                    $remarks = $rlt['remarks'];
                    $booking_ids = explode(' ', $remarks);
                    $reference_nos = '';
                    
                    foreach ($booking_ids as $booking_id) {
                        $booking_id = trim($booking_id); 
                        $booking_id = rtrim($booking_id, ','); 
                    
                        if ($booking_id !== '') {
                            $reference_nos .= "'$booking_id', ";
                        }
                    }
                    
                    $reference_nos = rtrim($reference_nos, ', ');


                    $query_s = "SELECT i.status, b.reference_no FROM bookings `b` INNER JOIN invoice `i` ON i.booking_id = b.id WHERE b.reference_no IN ($reference_nos)";

                    $sql_s = mysqli_query($this->db, $query_s);
   
                    // Highlight
                    if (mysqli_num_rows($sql_s) > 0) {
                        while ($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC)) {
                               
                            $ref = $rlt_s['reference_no'];
                            $ref_status = $rlt_s['status'];
                            if($ref_status == '1' || $ref_status == '3' || $ref_status == '7')
                                $ref = "<span style='color:red;'>".$ref."</span>";
                            else
                                $ref = "<span style='color:black;'>".$ref."</span>";
                            $refs[] = $ref;
                        }
                        $rlt['remarks'] = implode(' ', $refs);
                          
                    }
                    }
                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                //$result = array('access_token' => $token_id,'vouchers'=>$sql);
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

    private function getAllVouchersPaymentDone() {

        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "SELECT * from vendor_payment_voucher_paid WHERE created > (DATE_SUB(now(), INTERVAL 1 MONTH)) ORDER BY id";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'vouchers_payment' => $result);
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

    private function getOperator_Self_InvoicesByBookingID() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $query = "select * from bookings LEFT JOIN operator_self_invoices ON bookings.id = operator_self_invoices.booking_id  where bookings.id = '$booking_id'";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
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

    function createVendorPaymentHTML($voucher_data) {
        $voucherid = $voucher_data['voucher_id'];

        $service_type = $voucher_data['service_type'];
        if ($service_type == 'Taxi') {
            $sql_getvendorname = mysqli_query($this->db, "SELECT o.operator_name, pv.vendor_name FROM vendor_payment_voucher `pv` LEFT JOIN operators `o` ON pv.vendor_id = o.id WHERE pv.id ='$voucherid' LIMIT 1");
            $rlt_getvendorname = mysqli_fetch_array($sql_getvendorname, MYSQLI_ASSOC);
            $vendor_name = $rlt_getvendorname['operator_name'];
        } elseif ($service_type == 'WaterBottle') {
            $sql_getvendorname = mysqli_query($this->db, "SELECT wbv.name, pv.vendor_name FROM vendor_payment_voucher `pv` LEFT JOIN water_bottle_vendors `wbv` ON pv.vendor_id = wbv.id WHERE pv.id ='$voucherid' LIMIT 1");
            $rlt_getvendorname = mysqli_fetch_array($sql_getvendorname, MYSQLI_ASSOC);
            $vendor_name = $rlt_getvendorname['name'];
        } elseif ($service_type == 'Meals') {
            $sql_getvendorname = mysqli_query($this->db, "SELECT mv.name, pv.vendor_name FROM vendor_payment_voucher `pv` LEFT JOIN meal_vendors `mv` ON pv.vendor_id = mv.id WHERE pv.id ='$voucherid' LIMIT 1");
            $rlt_getvendorname = mysqli_fetch_array($sql_getvendorname, MYSQLI_ASSOC);
            $vendor_name = $rlt_getvendorname['name'];
        } else {
            
        }
        if (empty($vendor_name))
            $vendor_name = $rlt_getvendorname['vendor_name'];


        $html = '<style>
        table, th, td {
          border: 1px solid black;
          border-collapse: collapse;
        }
        th, td {
          padding: 5px;
          text-align: left;    
        }
        </style>
<html>
	<body>
		<center><h4>Voucher Number : VCH-000' . $voucher_data['id'] . '</h4></center>
        <table border="1">
            <tr>
                <th>Vendor Name</th>
                <td>' . $vendor_name . '</td>
                
            </tr>
            
            <tr>
                <th>Date Of Payment</th>
                <td>' . date('d-m-Y', strtotime($voucher_data['date_of_payment'])) . '</td>
            </tr>

           

            <tr>
                <th>Amount Payable</th>
                <td>' . $voucher_data['amount_payable'] . '</td>
            </tr>

            <tr>
                <th>Adjest/Deduction Amount</th>
                <td>' . $voucher_data['adj_dedu_amount'] . '</td>
			</tr>
			
		
            <tr>
                <th>TDS</th>
                <td>' . $voucher_data['tds'] . '</td>
            </tr>

            <tr>
                <th>Net Amount</th>
                <td>' . $voucher_data['final_amount'] . '</td>
            </tr>

            <tr>
                <th>Remark</th>
                <td>' . $voucher_data['remarks'] . '</td>
            </tr>
           
        </table>
    </body>
</html>';
        return $html;
    }

    function createVoucherPdfHTML($voucher_data) {
        $voucherid = $voucher_data['id'];

        $service_type = $voucher_data['service_type'];
        if ($service_type == 'Taxi') {
            $sql_getvendorname = mysqli_query($this->db, "SELECT o.operator_name, pv.vendor_name FROM vendor_payment_voucher `pv` LEFT JOIN operators `o` ON pv.vendor_id = o.id WHERE pv.id ='$voucherid' LIMIT 1");
            $rlt_getvendorname = mysqli_fetch_array($sql_getvendorname, MYSQLI_ASSOC);
            $vendor_name = $rlt_getvendorname['operator_name'];
        } elseif ($service_type == 'WaterBottle') {
            $sql_getvendorname = mysqli_query($this->db, "SELECT wbv.name, pv.vendor_name FROM vendor_payment_voucher `pv` LEFT JOIN water_bottle_vendors `wbv` ON pv.vendor_id = wbv.id WHERE pv.id ='$voucherid' LIMIT 1");
            $rlt_getvendorname = mysqli_fetch_array($sql_getvendorname, MYSQLI_ASSOC);
            $vendor_name = $rlt_getvendorname['name'];
        } else {
            
        }
        if (empty($vendor_name))
            $vendor_name = $rlt_getvendorname['vendor_name'];

        if ($voucher_data['payment_type'] == '0')
            $payment_type = " Bill Payment ";
        elseif ($voucher_data['payment_type'] == '1')
            $payment_type = " Advance ";
        elseif ($voucher_data['payment_type'] == '2')
            $payment_type = " Recharge ";
        else
            $payment_type = " Reimbursement ";

        $html = '<style>
        table, th, td {
          border: 1px solid black;
          border-collapse: collapse;
        }
        th, td {
          padding: 5px;
          text-align: left;    
        }
        </style>
<html>
	<body>
	<center><h4>Voucher Number : VCH-000' . $voucher_data['id'] . '</h4></center>
        <table border="1">
            <tr>
                <th>Vendor Name</th>
                <td>' . $vendor_name . '</td>
                
            </tr>
            
            <tr>
                <th>Service Type</th>
                <td>' . $voucher_data['service_type'] . '</td>
            </tr>

            <tr>
                <th>Payment Type</th>
                <td>' . $payment_type . '</td>
            </tr>

            <tr>
                <th>Amount Payable</th>
                <td>' . $voucher_data['bill_amount'] . '</td>
            </tr>

            <tr>
                <th>Adjest/Deduction Amount</th>
                <td>' . $voucher_data['adj_dedu_amount'] . '</td>
			</tr>
			
		
            <tr>
                <th>TDS</th>
                <td>' . $voucher_data['tds'] . '</td>
            </tr>

            <tr>
                <th>Net Amount</th>
                <td>' . $voucher_data['net_amount'] . '</td>
            </tr>

            <tr>
                <th>Remark</th>
                <td>' . $voucher_data['remarks'] . '</td>
            </tr>
           
        </table>
    </body>
</html>';
        return $html;
    }

    public function createVoucherPDF($voucher_data, $html) {
        $reference_no = $voucher_data['id'];
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor($voucher_data['vendor_id']);
        $pdf->SetTitle($reference_no);
        $pdf->SetSubject($reference_no);
        $pdf->SetKeywords('');

        // remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);


        // set default monospaced font
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // set margins
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        // set auto page breaks
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

        // set image scale factor
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // set some language-dependent strings (optional)
        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
            require_once(dirname(__FILE__) . '/lang/eng.php');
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
        if ($image_name)
            $img_name = $image_name . "." . $image_ext;
        else
            $img_name = time() . "." . $image_ext;

        $output_path = PAID_PAYMENT_VOUCHERS_PATH;
        $pdf->Output($output_path . $reference_no . '.pdf', 'F');

        //============================================================+
        // END OF FILE
        //============================================================+
        $pdf_url = PAID_PAYMENT_VOUCHERS . $reference_no . '.pdf';
        return $pdf_url;
    }

    public function createVoucherSlipPDF($voucher_data, $html) {
        $reference_no = $voucher_data['id'];
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor($voucher_data['vendor_id']);
        $pdf->SetTitle($reference_no);
        $pdf->SetSubject($reference_no);
        $pdf->SetKeywords('');

        // remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);


        // set default monospaced font
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // set margins
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        // set auto page breaks
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

        // set image scale factor
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // set some language-dependent strings (optional)
        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
            require_once(dirname(__FILE__) . '/lang/eng.php');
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
        if ($image_name)
            $img_name = $image_name . "." . $image_ext;
        else
            $img_name = time() . "." . $image_ext;

        $output_path = VOUCHER_PERMISSION_FILES_PATH;
        $pdf->Output($output_path . $reference_no . '.pdf', 'F');

        //============================================================+
        // END OF FILE
        //============================================================+
        $pdf_url = VOUCHER_PERMISSION_FILES . $reference_no . '.pdf';
        return $pdf_url;
    }

    // Helper Functions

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
            // $response = array('success'=> "0",'error'  => "".$sql);
            // $this->response($this->json($response),200);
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
        $output_path = "/home3/taxvaxin/public_html/business/images/" . $folder_name . "/" . $img_name;
        //$output_path .= "images / ".$folder_name." / ".$img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; //return image name to save in database
    }

    private function randomPassword() {
        $alphabet = "abcdefghijklmnopqrstuwxyzABCDEFGHIJKLMNOPQRSTUWXYZ0123456789";
        $pass = array(); //remember to declare $pass as an array
        $alphaLength = strlen($alphabet) - 1; //put the length - 1 in cache
        for ($i = 0; $i < 8; $i++) {
            $n = rand(0, $alphaLength);
            $pass[] = $alphabet[$n];
        }
        return implode($pass); //turn the array into a string
    }

    private function getDistance() {
        $pickup_location = $this->_request['pickup_location'];
        $garage_location = $this->_request['garage_location'];

        $pickup_location = str_replace(' ', '%20', $pickup_location);
        $garage_location = str_replace(' ', '%20', $garage_location);

        $garage_distance = distance($pickup_location, $garage_location);

        $this->sendSuccessResponse('data', array('pickup_location' => $pickup_location, 'garage_location' => $garage_location, 'garage_distance' => $garage_distance), "Garage Distance Found", "NA");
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

    private function sendMultipleRequestCurl($nodes) {
        $curl_arr = array();
        $master = curl_multi_init();
        $node_count = count($nodes);

        for ($i = 0; $i < $node_count; $i++) {
            $url = $nodes[$i];
            $curl_arr[$i] = curl_init($url);
            curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
            //curl_setopt($curl_arr[$i], CURLOPT_POST,1);
            curl_multi_add_handle($master, $curl_arr[$i]);
        }

        do {
            curl_multi_exec($master, $running);
        } while ($running > 0);
    }

    private function sendSMS() {
        $msg = $this->_request['msg'];
        $contact_no = $this->_request['contact_no'];
        sendESMS($contact_no, $msg);
    }

    private function clean($string) {
        $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
        $string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

        return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
    }

    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

    private function get_all_voucher_approval_mail() {
        $query_get_all_voucher_emails = mysqli_query($this->db, "SELECT email FROM taxivaxi_admins WHERE has_voucher_approval_access= '1' ");


        while ($rows = mysqli_fetch_array($query_get_all_voucher_emails)) {
            $all_emails[] = $rows['email'];
        }

        $voucher_access_emails = implode(',', $all_emails);
        $voucher_access_emails = str_replace(' ', '', $voucher_access_emails);
        return $voucher_access_emails;
    }

    private function get_all_voucher_payment_mail() {
        $query_get_all_voucher_emails = mysqli_query($this->db, "SELECT email FROM taxivaxi_admins WHERE has_voucher_payment_access= '1' ");


        while ($rows = mysqli_fetch_array($query_get_all_voucher_emails)) {
            $all_emails[] = $rows['email'];
        }

        $voucher_access_emails = '"' . implode(',', $all_emails) . '"';
        $voucher_access_emails = str_replace(' ', '', $voucher_access_emails);
        return $voucher_access_emails;
    }

    private function fill_table_details_of_voucher($voucher_data) {

        $sql_getvendorname = mysqli_query($this->db, "SELECT o.operator_name, pv.vendor_name FROM vendor_payment_voucher `pv` LEFT JOIN operators `o` ON pv.vendor_id = o.id WHERE pv.id=" . $voucher_data['id']);

        $rlt_getvendorname = mysqli_fetch_array($sql_getvendorname, MYSQLI_ASSOC);
        $vendor_name = $rlt_getvendorname['operator_name'];
        if (empty($vendor_name))
            $vendor_name = $rlt_getvendorname['vendor_name'];


        if ($voucher_data['payment_type'] == '0')
            $payment_type = " Bill Payment ";
        elseif ($voucher_data['payment_type'] == '1')
            $payment_type = " Advance ";
        elseif ($voucher_data['payment_type'] == '2')
            $payment_type = " Recharge ";
        else
            $payment_type = " Reimbursement ";



        $mail_body = "<table border='1'>
		<tr><th>Reference No :</th><td>" . $voucher_data['voucher_reference_no'] . "</td></tr> 
		<tr><th>Vendor Name :</th><td>" . $vendor_name . "</td></tr>
		<tr><th>Service Type :</th><td>" . $voucher_data['service_type'] . "</td></tr>
		<tr><th>Payment Type :</th><td>" . $payment_type . "</td></tr>
		<tr><th>Net Amount :</th><td>" . $voucher_data['net_amount'] . "</td></tr>
		<tr><th>Bill Amount :</th><td>" . $voucher_data['bill_amount'] . "</td></tr>
		<tr><th>Adjustment / Deduction Amount :</th><td>" . $voucher_data['adj_dedu_amount'] . "</td></tr>
		<tr><th>GST :</th><td>" . $voucher_data['tds'] . "</td></tr>
		<tr><th>TDS :</th><td>" . $voucher_data['gst'] . "</td></tr>
		<tr><th>Net Amount Payable :</th><td>" . $voucher_data['net_amount'] . "</td></tr>
		<tr><th>Remark :</th><td>" . $voucher_data['remarks'] . "</td></tr>
		 </table>			
		PFA <br/><br/> Download Attachment";

        return $mail_body;
    }

    private function getPaymentVoucherDownloadReport() {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $download_from_date = $this->_request['download_from_date'];
        $download_to_date = $this->_request['download_to_date'];
        $download_service_type = $this->_request['download_service_type'];
        $download_vendor_id = $this->_request['download_vendor_id'];
        $download_status = $this->_request['download_status'];
        $download_payment_type = $this->_request['download_payment_type'];

        if (empty($download_from_date))
            $download_from_date = "";

        if (empty($download_to_date))
            $download_to_date = "";

        if (empty($download_service_type))
            $download_service_type = "";

        if (empty($download_vendor_id))
            $download_vendor_id = "";

        if (empty($download_status))
            $download_status = "";

        if($download_payment_type == '1'){
            $query = "select v.*,o.pan_no,o.pan_card_document,wbv.gst_id `water_bottle_vendor_gst_id`,wbv.name as water_bottel_vendor_name,mv.gst_id `meal_vendor_gst_id`, mv.name as meal_vendor_name,b.name as bus_vendor_name,f.name as flight_vendor_name,t.name as train_vendor_name,h.hotel_name as hotel_vendor_name,op.operator_name, op.gst_id `taxi_vendor_gst_id`, v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` ON v.voucher_approved_level2_by = tc.id left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id left join water_bottle_vendors `wbv` ON v.vendor_id = wbv.id left join meal_vendors `mv` ON v.vendor_id = mv.id left join bus_vendors `b` ON v.vendor_id = b.id left join flight_vendors `f` ON v.vendor_id = f.id left join train_vendors `t` ON v.vendor_id = t.id left join hotels `h` ON v.vendor_id = h.id INNER JOIN operators `o` ON v.vendor_id=o.id where v.payment_type='1'";
        }else{
            $query = "select v.*,o.pan_no,o.pan_card_document,wbv.gst_id `water_bottle_vendor_gst_id`,wbv.name as water_bottel_vendor_name,mv.gst_id `meal_vendor_gst_id`, mv.name as meal_vendor_name,b.name as bus_vendor_name,f.name as flight_vendor_name,t.name as train_vendor_name,h.hotel_name as hotel_vendor_name,op.operator_name, op.gst_id `taxi_vendor_gst_id`, v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` ON v.voucher_approved_level2_by = tc.id left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id left join water_bottle_vendors `wbv` ON v.vendor_id = wbv.id left join meal_vendors `mv` ON v.vendor_id = mv.id left join bus_vendors `b` ON v.vendor_id = b.id left join flight_vendors `f` ON v.vendor_id = f.id left join train_vendors `t` ON v.vendor_id = t.id left join hotels `h` ON v.vendor_id = h.id INNER JOIN operators `o` ON v.vendor_id=o.id  where 1";
        }
        if (empty($download_from_date)) {
            
        } else {
            if ($download_from_date == $download_to_date) {
                
            } else {
                if ($download_from_date != '')
                    $query .= " AND v.created between '$download_from_date' and NOW()";
                else
                    $query .= " AND v.created between '$download_from_date' and '$download_to_date'";
            }
        }

        /* if(empty($download_to_date)){}
          else
          {
          if($download_from_date == $download_to_date){}else{
          if($download_to_date != '')
          $query .= " AND v.created between NOW() and '$download_to_date'";
          }
          } */

        if (empty($download_service_type)) {
            
        } else {
            if ($download_service_type != '')
                $query .= " AND v.service_type = '$download_service_type'";
        }


        if (empty($download_vendor_id)) {
            
        } else {
            if ($download_vendor_id != '')
                $query .= " AND v.vendor_id = '$download_vendor_id'";
        }

        if (empty($download_status)) {
            
        } else {
            if ($download_status != '')
                $query .= " AND v.created > (DATE_SUB(NOW(), INTERVAL 6 MONTH)) AND v.voucher_status = '$download_status'";
        }

        $query .= " ORDER BY v.id";

        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rlt2['Voucher ID'] = str_replace("-","",$rlt['voucher_reference_no']);

            if ($rlt['service_type'] == 'Taxi') {
                $rlt2['Vendor Name'] = $rlt['operator_name'];
                $rlt2['Vendor GSTIN'] = $rlt['taxi_vendor_gst_id'];
            } elseif ($rlt['service_type'] == 'WaterBottle') {
                $rlt2['Vendor Name'] = $rlt['water_bottel_vendor_name'];
                $rlt2['Vendor GSTIN'] = $rlt['water_bottle_vendor_gst_id'];
            } elseif ($rlt['service_type'] == 'Meals') {
                $rlt2['Vendor Name'] = $rlt['meal_vendor_name'];
                $rlt2['Vendor GSTIN'] = $rlt['meal_vendor_gst_id'];
            } elseif ($rlt['service_type'] == 'Bus') {
                $rlt2['Vendor Name'] = $rlt['bus_vendor_name'];
            } elseif ($rlt['service_type'] == 'Flight') {
                $rlt2['Vendor Name'] = $rlt['flight_vendor_name'];
            } elseif ($rlt['service_type'] == 'Train') {
                $rlt2['Vendor Name'] = $rlt['train_vendor_name'];
            } elseif ($rlt['service_type'] == 'Hotel') {
                $rlt2['Vendor Name'] = $rlt['hotel_vendor_name'];
            } else {
                $rlt2['Vendor Name'] = $rlt['vendor_name'];
            }
            
            if ($rlt['service_type'] == 'Taxi') {
                $rlt2['PAN No'] = $rlt['pan_no'];
                $rlt2['PAN Card Document'] = $rlt['pan_card_document'];
            }

            $rlt2['Service Type'] = $rlt['service_type'];


            if ($rlt['payment_type'] == "0") {
                $rlt2['Payment Type'] = 'Bill Payment';
            } elseif ($rlt['payment_type'] == "1") {
                $rlt2['Payment Type'] = 'Advance';
            } elseif ($rlt['payment_type'] == "2") {
                $rlt2['Payment Type'] = 'Recharge';
            } elseif ($rlt['payment_type'] == "3") {
                $rlt2['Payment Type'] = 'Reimbursement';
            } else {
                $rlt2['Payment Type'] = 'Other';
            }


            $rlt2['Bill Amount'] = $rlt['bill_amount'];
            $rlt2['Adjest/Deduction Amount'] = $rlt['adj_dedu_amount'];
            $rlt2['Advance Amount'] = $rlt['advance_amount'];
            $rlt2['GST'] = $rlt['gst'];
            $rlt2['TDS'] = $rlt['tds'];
            $rlt2['Net Amount'] = $rlt['net_amount'];
            $rlt2['Paid Amount'] = $rlt['voucher_paid_amount'];
            $rlt2['Remaining Amount'] = $rlt['voucher_remaining_amount'];
            $rlt2['Remark'] = $rlt['remarks'];

            if ($rlt['voucher_status'] == '0')
                $rlt2['Status'] = 'Raised';
            elseif ($rlt['voucher_status'] == '1')
                $rlt2['Status'] = 'Pending Accounts Verification';
            elseif ($rlt['voucher_status'] == '12')
                $rlt2['Status'] = 'Pending for Payment Approval';
            elseif ($rlt['voucher_status'] == '123')
                $rlt2['Status'] = 'Pending for Payment';
            elseif ($rlt['voucher_status'] == '2') {
                $rlt2['Status'] = 'Paid';
            } elseif ($rlt['voucher_status'] == '3') {
                $rlt2['Status'] = 'Rejected';
            } elseif ($rlt['voucher_status'] == '4') {
                $rlt2['Status'] = 'Deleted';
            } elseif ($rlt['voucher_status'] == '5') {
                $rlt2['Status'] = 'Urgent';
            } elseif ($rlt['voucher_status'] == '6') {
                $rlt2['Status'] = 'Partial Payment';
            } else
                $rlt2['Status'] = "";


            $rlt2['Raised By'] = $rlt['raised_by_name'];
            if (!empty($rlt['created']))
                $rlt2['Raised Date & Time'] = date('Y-m-d', strtotime($rlt['created']));
            else
                $rlt2['Raised Date & Time'] = "N/A";

            $rlt2['Accept By'] = $rlt['voucher_approved_by_name'];
            $rlt2['Accept Reason'] = $rlt['voucher_approved_reason'];

            if (!empty($rlt['approved_date']))
                $rlt2['Accept Date & Time'] = date('Y-m-d', strtotime($rlt['approved_date']));
            else
                $rlt2['Accept Date & Time'] = "N/A";

            $rlt2['Account Approve By'] = $rlt['account_approved_by_name'];
            $rlt2['Account Approve Reason'] = $rlt['voucher_account_approved_reason'];

            if (!empty($rlt['voucher_account_approved_date'])){
                $rlt2['Account Approve Date & Time '] = date('Y-m-d', strtotime($rlt['voucher_account_approved_date']));
            }else{
                $rlt2['Account Approve Date & Time'] = "N/A";
            }

            $rlt2['Accept Level2 By '] = $rlt['approved_level2_by_name'];
            $rlt2['Accept Level2 Reason '] = $rlt['voucher_approved_level2_reason'];

            if (!empty($rlt['voucher_approved_level2_date']))
                $rlt2['Accept Level2 Date & Time'] = date('Y-m-d', strtotime($rlt['voucher_approved_level2_date']));
            else
                $rlt2['Accept Level2 Date & Time'] = "N/A";

            $rlt2['Paid By'] = $rlt['voucher_paid_name'];
            $rlt2['Voucher Reject By'] = $rlt['voucher_reject_name'];
            $rlt2['Voucher Reject Reason'] = $rlt['voucher_reject_reason'];

            if (!empty($rlt['voucher_reject_date']))
                $rlt2['Voucher Reject Date & Time'] = date('Y-m-d', strtotime($rlt['voucher_reject_date']));
            else
                $rlt2['Voucher Reject Date & Time'] = "N/A";

            $rlt2['Voucher Deleted By'] = $rlt['voucher_delete_name'];
            $rlt2['Voucher Deleted Reason'] = $rlt['voucher_delete_reason'];

            if (!empty($rlt['voucher_delete_date'])){
                $rlt2['Voucher Deleted Date & Time'] = date('Y-m-d', strtotime($rlt['voucher_delete_date']));
            }
            else{
                $rlt2['Voucher Deleted Date & Time'] = "N/A";
            }

            $vendor_id = $rlt['vendor_id'];
            $service_type = $rlt['service_type'];
            if($service_type == 'Taxi'){
                $sql_a = mysqli_query($this->db, "SELECT * FROM operator_accounts where operator_id = '$vendor_id' ORDER BY created desc LIMIT 1");
                $rlt_a = mysqli_fetch_array($sql_a, MYSQLI_ASSOC);
                $rlt2['Beneficiary Name'] = $rlt_a['beneficiary_name'];
                $rlt2['Beneficiary Account No'] =  "\t" . $rlt_a['beneficiary_account_no'];
                $rlt2['Bank Name'] = $rlt_a['bank_name'];
                $rlt2['IFSC Code'] = $rlt_a['ifsc_code'];
            }

            foreach ($rlt2 as $k => $v) {
                if (stripos((string)$k, 'Beneficiary Name') !== false || stripos((string)$k, 'beneficiary_name') !== false) {
                    $v = (string)$v;
                    $v = preg_replace('/[^A-Za-z0-9\s]/', '', $v);
                    $v = preg_replace('/\s+/', ' ', trim($v));
                    $rlt2[$k] = $v;
                }
            }
            
            array_push($result, $rlt2);
        }

        try {
            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'PaymentVoucherData' => $result);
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

    private function getReferenceNoUsingBill_No() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $voucher_bill_number = $this->_request['voucher_bill_number'];
        $voucher_vendor_id = $this->_request['voucher_vendor_id'];
        $voucher_id= $this->_request['voucher_id'];
        $arr = explode(",", $voucher_bill_number);
        $bill_number = "'" . implode("', '", $arr) . "'";

        $query = "SELECT reference_no from bookings WHERE voucher_id like '%$voucher_id%'";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array('access_token' => $token_id, 'References_No' => $result);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => 'No Result Found');
            $this->response($this->json($response), 200);
        }
    }

    private function acceptVoucherOpLevel1() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $voucher_id = $this->_request['voucher_id'];
        $status = $this->_request['v_status'];
        $reject_reason = $this->_request['voucher_reason'];
        $reject_doc_file_name = $this->_request['reject_file_log'];
        $voucher_current_status = $this->_request['previous_status'];

        if (empty($voucher_current_status))
            $voucher_current_status = 0;


        if ($status == '0') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status',modified_by='$admin_id' WHERE id = '$voucher_id';";
        } elseif ($status == '8') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status',op_level1_comment='$reject_reason',modified_by='$admin_id' WHERE id = '$voucher_id';";
        } elseif ($status == '1') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status',op_level2_comment='$reject_reason',modified_by='$admin_id' WHERE id = '$voucher_id';";
        } else {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status',op_level2_comment='$reject_reason',modified_by='$admin_id' WHERE id = '$voucher_id';";
        }


        try {

            if (mysqli_query($this->db, $query)) {
                if ($status == '8') {

                    $query222 = mysqli_query($this->db, "SELECT * from vendor_payment_voucher WHERE id = '$voucher_id'");
                    if (mysqli_num_rows($query222) > 0) {
                        $voucher_data = mysqli_fetch_array($query222, MYSQLI_ASSOC);
                    }
                    $html = $this->createVoucherPdfHTML($voucher_data);
                    $voucher_url = $this->createVoucherSlipPDF($voucher_data, $html);
                    $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url',modified_by='$admin_id' WHERE id = '$voucher_id';";
                    $mesg = mysqli_query($this->db, $query2);
                    $voucher_approval_email = $this->get_all_voucher_approval_mail();
                    $mail_body = voucherPendingForApproverEmail($voucher_data);
                    $mail_subject = $voucher_data['voucher_reference_no'] . " | Voucher Pending for Approver | TaxiVaxi Corporate";
                    $Success = sendSwiftMail(TAXIVAXI_VOUCHER_OP_LEVEL1_EMAILS, $mail_subject, $mail_body, '', '', $voucher_url);
                }

                if ($status == '1') {

                    $query222 = mysqli_query($this->db, "SELECT * from vendor_payment_voucher WHERE id = '$voucher_id'");
                    if (mysqli_num_rows($query222) > 0) {
                        $voucher_data = mysqli_fetch_array($query222, MYSQLI_ASSOC);
                    }
                    $html = $this->createVoucherPdfHTML($voucher_data);
                    $voucher_url = $this->createVoucherSlipPDF($voucher_data, $html);
                    $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url',modified_by='$admin_id' WHERE id = '$voucher_id';";
                    $mesg = mysqli_query($this->db, $query2);
                    $voucher_approval_email = $this->get_all_voucher_approval_mail();
                    $mail_body = voucherPendingForApproverEmail($voucher_data);
                    $mail_subject = $voucher_data['voucher_reference_no'] . " | Voucher Pending for Approver | TaxiVaxi Corporate";
                    $Success = sendSwiftMail(TAXIVAXI_VOUCHER_OP_LEVEL2_EMAILS, $mail_subject, $mail_body, '', '', $voucher_url);
                }


                $success = array('success' => "1", "error" => "", "response" => 'Ok');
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

    private function updateVoucherAdjesmentAmount() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $voucher_id = $this->_request['voucher_id'];
        $bill_amount = $this->_request['bill_amount'];
        $adj_dedu_amount = $this->_request['adjest_amount'];
        $gst = $this->_request['gst_amount'];
        $tds = $this->_request['tds_amount'];
        $net_amount = $this->_request['net_amount'];
        $voucher_reason = $this->_request['voucher_reason'];

        if (empty($voucher_current_status))
            $voucher_current_status = 0;

        $query = "UPDATE vendor_payment_voucher SET bill_amount = '$bill_amount', adj_dedu_amount = '$adj_dedu_amount', gst = '$gst',tds = '$tds',net_amount = '$net_amount',modified_by='$admin_id' WHERE id = '$voucher_id'";

        try {

            if (mysqli_query($this->db, $query)) {

                $query222 = mysqli_query($this->db, "SELECT * from vendor_payment_voucher WHERE id = '$voucher_id'");
                if (mysqli_num_rows($query222) > 0) {
                    $voucher_data = mysqli_fetch_array($query222, MYSQLI_ASSOC);
                }
                $html = $this->createVoucherPdfHTML($voucher_data);
                $voucher_url = $this->createVoucherSlipPDF($voucher_data, $html);
                $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url',modified_by='$admin_id' WHERE id = '$voucher_id';";
                $mesg = mysqli_query($this->db, $query2);

                $success = array('success' => "1", "error" => "", "response" => 'Ok');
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
    
    private function getBookingsOperatorPayment(){
        try{
            $token_id = $this->_request['access_token'];
            // $admin_id = $this->checkTaxivaxiAdmin($token_id);
    
            $status = $this->_request['status'];

            $sql = mysqli_query($this->db, " SELECT b.* 
            FROM bookings b LEFT JOIN vendor_payment_voucher vpv ON CONCAT(' ', vpv.remarks, ' ') LIKE CONCAT('% ', b.reference_no, ' %')
            WHERE b.op_advance_payment_status = '$status' AND b.is_assign = 1 AND
            MONTH(b.pickup_datetime) = MONTH(NOW() - INTERVAL 1 MONTH) AND YEAR(b.pickup_datetime) = YEAR(NOW()) AND vpv.id IS NULL LIMIT 30");
           
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result['bookings'][]=$rlt;
            }

            $success = array( 'success' => "1", "error" => "", "response" => $result );
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function searchBookingByFromDate(){
       try{
            $token_id=$this->_request['access_token'];
            $admin_id=$this->checkTaxivaxiAdmin($token_id);

            $from_date=$this->_request['from_date'];
            $to_date=$this->_request['to_date'];

            $search_by_date=$this->_request['search_by_date'];
            // $operator_id=$this->_request['operator_id'];

            // $query = " SELECT * FROM bookings b WHERE b.op_advance_payment_status = '$status' 
            // AND b.is_assign = 1 AND MONTH(b.booking_date) = MONTH(NOW() - INTERVAL 1 MONTH) AND YEAR(b.booking_date) = YEAR(NOW())
            // AND NOT EXISTS ( SELECT 1 FROM vendor_payment_voucher v WHERE CONCAT(' ', v.remarks, ' ') LIKE CONCAT('% ', b.reference_no, ' %'))";
           
           $query="SELECT b.* 
            FROM bookings b LEFT JOIN vendor_payment_voucher vpv ON CONCAT(' ', vpv.remarks, ' ') LIKE CONCAT('% ', b.reference_no, ' %')
            WHERE b.op_advance_payment_status = '0' AND ";
            if($search_by_date != '1'){
                $query.="b.booking_date between ' $from_date' AND '$to_date' AND vpv.id IS NULL";
            }else{
                $query.="b.pickup_datetime between ' $from_date' AND '$to_date' AND vpv.id IS NULL";
            }

            if(!empty($operator_id)){
                $query .=" AND operator_id ='$operator_id'";
            }
           
            $sql=mysqli_query($this->db,$query);
           
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result['bookings'][]=$rlt;
            }

            $success = array( 'success' => "1", "error" => "", "response" =>$result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getTotalVoucherPaymentAmountByType() {

        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;

        $query = "select SUM(v.bill_amount) as total_bill_amount, SUM(v.adj_dedu_amount) as total_adj_dedu_amount,SUM(v.tds) as total_tds, SUM(v.gst) as total_gst, SUM(v.net_amount) as total_net_amount, SUM(v.voucher_paid_amount) as total_voucher_paid_amount, SUM(v.voucher_remaining_amount) as total_voucher_remaining_amount from vendor_payment_voucher `v` where v.voucher_status ='$type' AND v.created > (DATE_SUB(NOW(), INTERVAL 3 MONTH)) order by v.id desc";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'vouchers_amount' => $result);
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

    private function getAllAdvancePaymentVouchers() {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;
        $query = "select v.*,op.operator_name,op.pan_no, "
                . "v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , "
                . "tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , "
                . "tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` "
                . "left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id "
                . "left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` "
                . "ON v.voucher_approved_level2_by = tc.id left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id "
                . "left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id "
                . "left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id "
                . "left join hotels `h` ON v.vendor_id = h.id where v.created > (DATE_SUB(NOW(), INTERVAL 3 MONTH)) AND "
                . "v.voucher_status ='$type' and service_type='Taxi' AND payment_type='1' order by v.id desc";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'vouchers' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => $query);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function createTaxiAdvancePaymentVoucher(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            
            $operator_id = $this->_request['operator_id'];
            $service_type = $this->_request['service_type'];
            $payment_type = $this->_request['payment_type'];
            $data_array = $this->_request['data_array'];
            $failed_bookings = [];
            $op_not_assign_bookings = [];
            $expected_operator_id = $operator_id;

            $bill_no = '';
            $adjustment_amount = 0;
            $tds = 0;
            $system_generated_tds = 0;
            $gst = isset($this->_request['gst']) ? (float)$this->_request['gst'] : 0;
            $gross_voucher_amount = 0;
            $netamount = 0;
            $onlineportal_value = 0;
            $reimbursement_value = 0;
            $voucher_type = 0;

            if ($voucher_type == '1')
                $voucher_status = '5';
            else
                $voucher_status = 0;

            $previous_status = $this->_request['previous_status'];

            $vendor_name = $this->_request['vendor_name'];
            $beneficiary_name = $this->_request['beneficiary_name'];
            $account_number = $this->_request['account_number'];
            $bank_name = $this->_request['bank_name'];
            $bank_ifsc_code = $this->_request['bank_ifsc_code'];
            $pan_no = strtoupper(trim((string)$this->_request['pan_no']));
            $qr_code=$this->_request['qr_code'];
        
            if(empty($qr_code)){
             $qr_code=$this->_request['qr_code_url'];  
            }

            if (empty($vendor_name)) {
                $vendor_name = '';
                $beneficiary_name = '';
                $account_number = '';
                $bank_name = '';
                $bank_ifsc_code = '';
            }

            if (!empty($vendor_name))
                $operator_id = '0';
            else if (!empty($operator_id)) {
                $operatorSql = mysqli_query($this->db, "SELECT pan_no FROM operators WHERE id = '$operator_id' LIMIT 1");
                if ($operatorSql && mysqli_num_rows($operatorSql) > 0) {
                    $operatorData = mysqli_fetch_array($operatorSql, MYSQLI_ASSOC);
                    if (!empty($operatorData['pan_no'])) {
                        $pan_no = strtoupper(trim($operatorData['pan_no']));
                    }
                }
            }

            $voucher_id = $this->_request['voucher_id'];
            $vendor_bill_amount = 0;
            $booking_ids_array = array();
            $advance_payment_doc = $this->_request['advance_payment_doc'];
            $duplicate_voucher_reason = $this->_request['duplicate_voucher_reason'];
            $advance_voucher_email_copy = $this->_request['email_copy'];
          

            mysqli_begin_transaction($this->db);

            $tds_rate = 0;
            if (strlen($pan_no) >= 4) {
                $pan_type = strtoupper(substr($pan_no, 3, 1));
                if ($pan_type === 'P' || $pan_type === 'H') {
                    $tds_rate = 1;
                } elseif (in_array($pan_type, array('F', 'C', 'A', 'T', 'B', 'L', 'J', 'G'))) {
                    $tds_rate = 2;
                }
            }

            $unique_data = [];
            $seen_refs = [];
            $duplicate_data = [];
            $duplicate_bookings=[];

            foreach ($data_array as $data) {
                if (!in_array($data[0], $seen_refs)) {
                    $unique_data[] = $data;
                    $seen_refs[] = $data[0];
                }else{
                    $duplicate_data[]=$data;
                    $duplicate_bookings[]=$data[0];
                }
            }

            foreach($unique_data as $data){
                
                $sql=mysqli_query($this->db,"SELECT id,operator_id,is_voucher_created from bookings where reference_no='" . $data[0] . "'");
                
                if(mysqli_num_rows($sql)>0){
                       
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                   
                    if($expected_operator_id == null)
                    $expected_operator_id = $rlt['operator_id'];

                    if($rlt['operator_id']>0){
                    $booking_id=$rlt['id'];
                    $is_voucher_created=$rlt['is_voucher_created'];

                    // Block if operator invoice op_level_status is 2 or 3
                    $invoiceCheck = mysqli_query($this->db, "SELECT id FROM operator_invoices WHERE booking_id = '$booking_id' AND op_level_status IN (2, 3) LIMIT 1");
                    if ($invoiceCheck && mysqli_num_rows($invoiceCheck) > 0) {
                        mysqli_rollback($this->db);
                        $response = array('success' => "0", 'error' => "Advance voucher cannot be created for booking " . $data[0] . " as operator invoice is already validated or ready for voucher creation");
                        $this->response($this->json($response), 200);
                    }

                    if($admin_id!='8' && $is_voucher_created=='1'){
                        mysqli_rollback($this->db); 
                        $response = array('success' => "0", 'error' => "Bill Payment voucher has already been created for some booking IDs. If you want to create a new voucher, please contact the system administrator.");
                        $this->response($this->json($response), 200);
                    }
                
                    if($expected_operator_id != $rlt['operator_id']){
                        mysqli_rollback($this->db); 
                        $response = array('success' => "0", 'error' => "Operator not same for booking IDs.");
                        $this->response($this->json($response), 200);
                    }else{
                        $gross_voucher_amount += (float)$data[1];
                        
                        $booking_ids_array[]= $data[0];
                        mysqli_query($this->db,"UPDATE bookings SET op_advance_payment_status = '1',is_advance_voucher_created='1',modified_by='$admin_id' WHERE reference_no = '$data[0]'");
                        $sqlt=mysqli_query($this->db,"SELECT id from operator_advance_payments where booking_id='$booking_id' AND voucher_id=''");
                       
                        if(mysqli_num_rows($sqlt)>0){
                            while($rlt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)){
                                 $advance_id=$rlt['id'];
                                  mysqli_query($this->db,"UPDATE operator_advance_payments SET is_deleted='1' WHERE id='$advance_id'");
                            }
                        }
                        
                        // Backward calculation: data[1] is NET advance, gross = net * 100 / (100 - rate)
                        $booking_gross_advance = $tds_rate > 0
                            ? round((float)$data[1] * 100 / (100 - $tds_rate))
                            : (float)$data[1];
                        mysqli_query($this->db,"INSERT INTO operator_advance_payments(booking_id,booking_type,payment_amount,payment_date,user_id,comment,gross_advance_amount) VALUES($booking_id,'1','" . $data[1] . "',NOW(),$admin_id,'" . $data[2] . "','" . $booking_gross_advance . "')");
                    }
                    }else{
                        mysqli_rollback($this->db); 
                        $op_not_assign_bookings[] = $data[0];
                        $response = array('success' => "0", 'error' => "Operator not assigned for the following booking(s): " . implode(", ", $op_not_assign_bookings));
                        $this->response($this->json($response), 200);
                    }
                }else{
                    mysqli_rollback($this->db); 
                    $failed_bookings[] = $data[0];
                    $response = array('success' => "0", 'error' => "Data not available for the following booking(s): " . implode(", ", $failed_bookings));
                    $this->response($this->json($response), 200);
                }
            }
            
            // Backward calculation: gross_voucher_amount is total NET, derive gross and TDS
            $gross_advance_amount = $tds_rate > 0
                ? round($gross_voucher_amount * 100 / (100 - $tds_rate))
                : $gross_voucher_amount;
            $tds = $gross_advance_amount - $gross_voucher_amount;
            $vendor_bill_amount = $gross_voucher_amount;
            $netamount = $gross_voucher_amount;
            $booking_ids_string = implode(', ', $booking_ids_array);
            $query = "INSERT INTO vendor_payment_voucher (vendor_id,vendor_name,beneficiary_name,account_number,bank_name,bank_ifsc_code, service_type,online_portal_value, reimbursement_value, voucher_type, payment_type, bill_amount, adj_dedu_amount, tds, system_generated_tds, gst, net_amount, remarks, approval_file, billdoc_file, calculation_file, booking_id, voucher_created_by, voucher_status,voucher_previous_status, created ,voucher_bill_number,advance_payment_doc,modified_by,advance_voucher_email_copy,qr_code,gross_advance_amount)VALUES ('$operator_id','$vendor_name','$beneficiary_name','$account_number','$bank_name','$bank_ifsc_code', '$service_type','$onlineportal_value','$reimbursement_value','$voucher_type','$payment_type','$vendor_bill_amount', '$adjustment_amount','$tds','$system_generated_tds',$gst,'$netamount','$booking_ids_string','','','','$booking_id','$admin_id','$voucher_status','$voucher_status', NOW() ,'$bill_no','$advance_payment_doc','$admin_id','$advance_voucher_email_copy','$qr_code','$gross_advance_amount');";

            $check_voucher_bill_exist_or_not = "SELECT id FROM vendor_payment_voucher WHERE service_type = '$service_type' and vendor_id= '$operator_id' and voucher_bill_number='$bill_no'";
            $result = mysqli_query($this->db, $check_voucher_bill_exist_or_not);
        
            if (!empty($bill_no)) {
                if (mysqli_num_rows($result) == 0) {
                    $mesg = mysqli_query($this->db, $query);
                    $last_insert_id = mysqli_insert_id($this->db);
                   
                } else {
                    mysqli_rollback($this->db); 
                    $success = array('success' => "0", 'message' => "Voucher Already Present..!!!", 'error' => $check_voucher_bill_exist_or_not);
                    $this->response($this->json($success), 200);
                }
            } else {

                $mesg = mysqli_query($this->db, $query);
                $last_insert_id = mysqli_insert_id($this->db);
                
                foreach($booking_ids_array as $booking_ids){
                    mysqli_query($this->db, "UPDATE bookings SET is_advance_voucher_created='1',modified_by='$admin_id',voucher_id = CASE WHEN voucher_id IS NULL OR voucher_id = '' THEN '$last_insert_id' ELSE CONCAT(voucher_id, ',', '$last_insert_id') END WHERE reference_no = '$booking_ids'");
                    
                     $sqlt1=mysqli_query($this->db,"SELECT id from bookings where reference_no='$booking_ids'");
                     $rlt = mysqli_fetch_array($sqlt1, MYSQLI_ASSOC);
                     
                     $booking_id=$rlt['id']; 
                      
                     $sqlt=mysqli_query($this->db,"SELECT id from operator_advance_payments where booking_id='$booking_id' AND voucher_id='0'");
                  
                        if(mysqli_num_rows($sqlt)>0){
                           $rlt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
                            $advance_id=$rlt['id'];
                            mysqli_query($this->db, "UPDATE operator_advance_payments SET voucher_id ='$last_insert_id' WHERE id = '$advance_id'");
                        }
                }
                
                foreach($duplicate_voucher_reason as $bookingid => $reason){
                    preg_match("/(\d+)/", $bookingid, $match);
                    $bId=$match[1];
                    $reasonEscaped = mysqli_real_escape_string($this->db, $reason);
                      
                    mysqli_query($this->db,"UPDATE operator_advance_payments SET duplicate_voucher_reason='$reasonEscaped' WHERE booking_id='$bId' AND voucher_id='$last_insert_id'");
                    
                    if (mysqli_error($this->db)) {
                        mysqli_rollback($this->db); 
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }
                
                if (mysqli_error($this->db)) {
                    mysqli_rollback($this->db); 
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }

            $refrance_no = strtoupper('VCH-' . $service_type . '-' . $last_insert_id);

            $update_refrance_no = "UPDATE vendor_payment_voucher SET voucher_reference_no= '$refrance_no',modified_by='$admin_id' WHERE id= '$last_insert_id'";
            $mesg = mysqli_query($this->db, $update_refrance_no);


            $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url',modified_by='$admin_id' WHERE id = '$last_insert_id';";
            $mesg = mysqli_query($this->db, $query2);
            
            $duplicate_data_json = mysqli_real_escape_string($this->db, json_encode($duplicate_data));
            $query3 = "INSERT INTO duplicate_advance_payment_bookings_logs (voucher_id,data,created_at,created_by)VALUES ('$last_insert_id','$duplicate_data_json', NOW() ,'$admin_id')";
            $mesg = mysqli_query($this->db, $query3);
            
            mysqli_commit($this->db);
            if(empty($duplicate_data))
            $success = array('success' => "1", 'message' => "Taxi Voucher Added Successfully!!!", 'error' => '');
            else{
                $duplicate_refs = implode(", ", $duplicate_bookings);
            $success = array('success' => "1", 'message' => "Taxi Voucher Added Successfully!!! but for $duplicate_refs voucher not added.", 'error' => '');
            }
            $this->response($this->json($success), 200);
            
        }catch(Exception $e){
            mysqli_rollback($this->db); 
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getTotalAdvanceVoucherPaymentAmountByType() {

        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;

        $query = "select SUM(v.bill_amount) as total_bill_amount, SUM(v.adj_dedu_amount) as total_adj_dedu_amount,SUM(v.tds) as total_tds, SUM(v.gst) as total_gst, SUM(v.net_amount) as total_net_amount, SUM(v.voucher_paid_amount) as total_voucher_paid_amount, SUM(v.voucher_remaining_amount) as total_voucher_remaining_amount from vendor_payment_voucher `v` where v.voucher_status ='$type' AND v.created > (DATE_SUB(NOW(), INTERVAL 3 MONTH)) AND v.service_type='taxi' AND payment_type='1' order by v.id desc";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'vouchers_amount' => $result);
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
    
    private function undoPaymentVoucher() {
        try {
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
            $voucher_id = $this->_request['voucher_id'];
            $voucher_undo_reason = $this->_request['voucher_undo_reason'];
            $payment_type = $this->_request['payment_type'];
    
                if($payment_type == '0'){ //Bill Payment
                    mysqli_query($this->db,"UPDATE bookings SET is_voucher_created =0,voucher_undo_reason='$voucher_undo_reason',modified_by='$admin_id',voucher_id = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', voucher_id, ','), ',$voucher_id,', ',')) WHERE FIND_IN_SET('$voucher_id', voucher_id)");
                }
                if($payment_type == '1'){  //Advance Payment
                    mysqli_query($this->db,"UPDATE bookings SET is_advance_voucher_created=0,voucher_undo_reason='$voucher_undo_reason',modified_by='$admin_id',voucher_id = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', voucher_id, ','), ',$voucher_id,', ',')) WHERE FIND_IN_SET('$voucher_id', voucher_id)");
                }
                
                mysqli_query($this->db,"DELETE from vendor_payment_voucher WHERE id='$voucher_id'");
                    
                if(mysqli_error($this->db)){
                    $response = array('success' => "0", 'error' => 'No Result Found');
                    $this->response($this->json($response), 200);
                }else{
                     $success = array('success' => "1", "error" => "", "response" => "Payment voucher undo successfully.");
                    $this->response($this->json($success), 200);
                }
            
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAdvancePyamentBreakDownInFile() {
        try {
            $voucher_id = $this->_request['voucher_id'];

            $sql1=mysqli_query($this->db, "SELECT remarks FROM vendor_payment_voucher WHERE id='$voucher_id'");
            $rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $remarks=$rlt['remarks'];
  
            $clean_remarks = str_replace(["\\r\\n","\r\n", "\r", "\n", "\\r", "\\n"], ' ', $remarks);
        
            $remark = preg_split('/\s+/', trim($clean_remarks));
        
            $remark = array_filter($remark);
        
            $booking_ids_array = array_values($remark);
            
            $final_booking_ids = [];

            foreach ($booking_ids_array as $item) {
                $parts = explode(',', $item);
                foreach ($parts as $part) {
                    $trimmed = trim($part);
                    if (!empty($trimmed)) {
                        $final_booking_ids[] = $trimmed;
                    }
                }
            }

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="voucher_' . $voucher_id . '_breakdown.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $output = fopen('php://output', 'w');
            fputcsv($output, ['Sr.no','Booking ID', 'Amount']);
            $sr_no=1;
            
            foreach($final_booking_ids as $booking_id){
                $b_id = preg_replace('/[a-zA-Z]+/', '', $booking_id);

                $sql=mysqli_query($this->db, "SELECT b.reference_no,oap.payment_amount FROM bookings `b` INNER JOIN operator_advance_payments `oap` ON b.id=oap.booking_id WHERE b.id='$b_id' AND (oap.voucher_id ='$voucher_id' OR oap.voucher_id='1') AND oap.is_deleted='0'");
                //  To show voucher id alsoo
                // $sql=mysqli_query($this->db, "SELECT DISTINCT oap.id,b.reference_no,oap.payment_amount,oap.is_paid,oap.comment,ta.username,vv.voucher_reference_no FROM bookings `b` INNER JOIN operator_advance_payments `oap` ON b.id=oap.booking_id INNER JOIN taxivaxi_admins `ta` ON oap.user_id =ta.id inner join vendor_payment_voucher `vv` ON FIND_IN_SET(vv.id,b.voucher_id) WHERE b.id='$b_id' GROUP BY oap.id");
                   while ($row = mysqli_fetch_assoc($sql)) {
                    fputcsv($output, [
                        $sr_no++,
                        $row['reference_no'],
                        $row['payment_amount']
                    ]);
                }
            }
                    
        fclose($output);
        exit;
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getBillPyamentBreakDownInFile() {
        try {
  
            $voucher_id = $this->_request['voucher_id'];

            $sql1=mysqli_query($this->db, "SELECT remarks FROM vendor_payment_voucher WHERE id='$voucher_id'");
            $rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $remarks=$rlt['remarks'];
  
            $clean_remarks = str_replace(["\\r\\n","\r\n", "\r", "\n", "\\r", "\\n"], ' ', $remarks);
        
            $remark = preg_split('/\s+/', trim($clean_remarks));
        
            $remark = array_filter($remark);
        
            $booking_ids_array = array_values($remark);
                        
            $final_booking_ids = [];

            foreach ($booking_ids_array as $item) {
                $parts = explode(',', $item);
                foreach ($parts as $part) {
                    $trimmed = trim($part);
                    if (!empty($trimmed)) {
                        $final_booking_ids[] = $trimmed;
                    }
                }
            }

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="voucher_' . $voucher_id . '_breakdown.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $output = fopen('php://output', 'w');
            fputcsv($output, ['Booking ID','City', 'Pickup Date','Duty Pickup Time','Drop Date','Drop Time','Start Km','End Km','Others(TOLL/PARKING)','Operator Name','Vehicle Type','Operator Bill Number','Operator Bill Date',
            'Operator Package',' Base Package Charge',' Extra Kms Charge',' Extra Hour Charge','Driver Allowance','Fuel Allowance','Others','Total','Tax','Grand Total','Advance Amount','Comments Level 2','Adjustment Level 2']);
            $sr_no=1;
            //   $response = array('success' => "0", 'error' => $final_booking_ids);
            // $this->response($this->json($response), 200);
            foreach($final_booking_ids as $booking_id){
                $b_id = preg_replace('/[a-zA-Z]+/', '', $booking_id);

                $sql=mysqli_query($this->db, "SELECT b.reference_no,osi.pickup_date,osi.pickup_time,osi.drop_date,osi.drop_time,osi.start_km,osi.end_km,osi.bill_number,osi.operator_bill_date,
                osi.package_name,o.operator_name,tt.name `taxi_type_name`,aoi.base_rate,aoi.extra_hour_charge,aoi.extra_kms_charge,aoi.driver,aoi.fuel_charges,aoi.extras,aoi.total_ex_tax,aoi.tax,aoi.final_bill_amount,osi.comment_level_2,aoi.adjustment,c.name `city`,i.extras `client_extras`,SUM(CASE WHEN oap.is_deleted = 0 THEN oap.payment_amount ELSE 0 END) `advance_amount` FROM bookings `b` INNER JOIN operator_self_invoices `osi` ON b.id=osi.booking_id INNER JOIN operators `o` ON b.operator_id=o.id INNER JOIN taxi_types `tt` ON b.taxi_type_id=tt.id LEFT JOIN approve_operator_invoice_details `aoi` ON b.id=aoi.booking_id INNER JOIN cities `c` on b.city_id=c.id INNER JOIN invoice `i` ON b.invoice_id=i.id left join operator_advance_payments `oap` ON b.id=oap.booking_id WHERE b.id='$b_id' GROUP BY b.id");
               
                   while ($row = mysqli_fetch_assoc($sql)) {
                    fputcsv($output, [
                        $row['reference_no'],
                        $row['city'],
                        $row['pickup_date'],
                        $row['pickup_time'],
                        $row['drop_date'],
                        $row['drop_time'],
                        $row['start_km'],
                        $row['end_km'],
                        $row['client_extras'],
                        $row['operator_name'],
                        $row['taxi_type_name'],
                        $row['bill_number'],
                        date('Y-m-d', strtotime($row['operator_bill_date'])),
                        $row['package_name'],
                        $row['base_rate'],
                        $row['extra_kms_charge'],
                        $row['extra_hour_charge'],
                        $row['driver'],
                        $row['fuel_charges'],
                        $row['extras'],
                        $row['total_ex_tax'],
                        $row['tax'],
                        $row['final_bill_amount'],
                        $row['advance_amount'],
                        $row['comment_level_2'],
                        $row['adjustment']
                    ]);
                }
            }
                    
        fclose($output);
        exit;
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function downloadVoucherPendingPayments()
    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);


        // $query="SELECT v.*,o.operator_name,o.beneficiary_name,o.beneficiary_account_no,o.bank_name,o.ifsc_code,o.pan_no,o.pan_card_document FROM vendor_payment_voucher `v` INNER JOIN operators `o` ON v.vendor_id=o.id WHERE v.voucher_status = '123' AND v.service_type='Taxi' AND v.created > (DATE_SUB(NOW(), INTERVAL 6 MONTH)) GROUP BY v.id order by v.id desc";
        $query="SELECT v.*,op.operator_name,oa.beneficiary_name, oa.beneficiary_account_no, oa.bank_name, oa.ifsc_code, op.pan_no, op.pan_card_document FROM vendor_payment_voucher `v` INNER JOIN operators `op` ON v.vendor_id = op.id LEFT JOIN (SELECT oa1.operator_id, oa1.beneficiary_name, oa1.beneficiary_account_no, oa1.bank_name, oa1.ifsc_code FROM operator_accounts oa1 INNER JOIN (SELECT operator_id, MAX(id) AS max_id FROM operator_accounts WHERE is_active = 1 AND is_approved = 1 GROUP BY operator_id) oa2 ON oa1.id = oa2.max_id WHERE oa1.is_active = 1 AND oa1.is_approved = 1 ) `oa` ON v.vendor_id = oa.operator_id WHERE v.voucher_status = '123' AND v.service_type = 'Taxi' AND v.created > (DATE_SUB(NOW(), INTERVAL 6 MONTH)) GROUP BY v.id ORDER BY v.id DESC";
        $sql = mysqli_query($this->db, $query);

        try {
            $result = array();

            $sr_no = 1;

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $rlt2 = array();

                $booking_id = $rlt['id'];

                $rlt2['Transaction Type (N – NFET, R – RTGS & I - Fund Transfer in HDFC Bank account)'] = $sr_no;

                $rlt2['Beneficiary Code (Mandatory In case of Fund Transfer only)'] = '';

                // $rlt2['Beneficiary Account Number'] = '"' . $rlt['beneficiary_account_no']  . '"';
                $rlt2['Beneficiary Account Number'] = $rlt['beneficiary_account_no'];
                $rlt2['Instrument Amount'] = $rlt['net_amount'];

                $rlt2['Beneficiary Name (Upto 40 character without any special character)'] = $rlt['beneficiary_name'];
                
                $rlt2['PAN No'] = $rlt['pan_no'];
                $rlt2['PAN Card Document'] = $rlt['pan_card_document'];

                $rlt2['Drawee Location'] = '';

                $rlt2['Print Location'] = '';

                $rlt2['Bene Address 1'] = '';

                $rlt2['Bene Address 2'] = '';

                $rlt2['Bene Address 3'] = '';

                $rlt2['Bene Address 4'] = '';

                $rlt2['Bene Address 5'] = '';

                $rlt2['Instruction Reference Number'] = '';

                $rlt2['Customer Reference Number(Which needs to be reflected in statement upto character upto 20)'] = str_replace("-","",$rlt['voucher_reference_no']);

                $rlt2['Payment details 1'] = '';

                $rlt2['Payment details 2'] ='';

                $rlt2['Payment details 3'] = '';

                $rlt2['Payment details 4'] = '';

                $rlt2['Payment details 5'] = '';

                $rlt2['Payment details 6'] = '';

                $rlt2['Payment details 7'] = '';

                $rlt2['Cheque Number'] = '';


                $rlt2['Chq / Trn Date (DD/MM/YYYY)'] = '';


                $rlt2['MICR Number'] = '';

                
                $rlt2['IFSC Code'] = $rlt['ifsc_code'];


                $rlt2['Bene Bank Name'] = $rlt['bank_name'];


                $rlt2['Bene Bank Branch Name'] = '';


                $rlt2['Beneficiary email id'] = '';

                
                $rlt2['Payment Details'] = '';

                
                $rlt2['Payment Request Date'] = date("d/m/Y");


                $sr_no++;


            array_push($result, $rlt2);

            }

            if (count($result) > 0) {

                $response = array('success' => "1", 'Bookings' => $result);

                $this->response($this->json($response), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllVoucherBookings(){
        try{
            $voucher_id = $this->_request['voucher_id'];  
            
              $sqlt=mysqli_query($this->db,"SELECT v.*,o.operator_name FROM vendor_payment_voucher `v` INNER JOIN operators `o` ON v.vendor_id = o.id WHERE v.id='$voucher_id' LIMIT 1");
              $rltt=mysqli_fetch_array($sqlt,MYSQLI_ASSOC);
            
              $query = "SELECT b.id,r.package_name `rate_name`, b.reference_no, b.external_reference_no, b.booking_date, b.approved_date, b.pickup_datetime, 

                b.pickup_location, b.drop_location, b.tour_type, b.status_user, b.status_employee, b.status_auth1, b.status_auth2, 
        
                b.status_auth_taxivaxi, b.operator_name, b.operator_contact, b.taxi_reg_no, b.driver_name, b.driver_contact, 
        
                b.is_assign, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`, 
        
                u.user_contact `spoc_contact`, b.is_invoice, b.is_op_invoice, tc.username `accepted_by_name`, tc.contact_no `accepted_by_contact`,b.passenger_details,b.route,osi.bill_number,osi.operator_bill_date,osi.package_name `op_package_name`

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
                    
                    LEFT JOIN operator_self_invoices `osi` ON b.id=osi.booking_id

                    where b.voucher_id like '%$voucher_id%' GROUP BY b.id" ;
                    
                    $sql=mysqli_query($this->db,$query);
                    $result=array();
                    while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                      $result['bookings'][]= $rlt; 
                    }
                    $result['voucher_details']=$rltt;
                    
            $success = array('success' => "1", 'message' => "Data found Successfully.",'response'=>$result);
            $this->response($this->json($success), 200);
        }catch(Exception $e){
     
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    
    }
    
    private function removeBookingFromAdvanceVoucher(){
        try{
            $token_id = $this->_request['access_token'];
            $admin_id = $this->checkTaxivaxiAdmin($token_id);  
            
            $booking_ids = $this->_request['booking_ids'];
            $booking_ids_string = implode(',', $booking_ids);

            $voucher_id = $this->_request['voucher_id'];
            $remove_booking_reason = $this->_request['remove_booking_reason'];
            
            $sql=mysqli_query($this->db,"SELECT v.* FROM vendor_payment_voucher `v` WHERE v.id='$voucher_id' limit 1");
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
            $payment_type=$rlt['payment_type'];
            
            $sql1 = mysqli_query($this->db, "SELECT count(id) `booking_count` FROM bookings WHERE voucher_id like '%$voucher_id%' LIMIT 1");
            $row1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $booking_count=$row1['booking_count'];
        
            mysqli_begin_transaction($this->db);
            
            if($payment_type == '1') {
                if(count($booking_ids) == $booking_count){
                   mysqli_query($this->db,"UPDATE vendor_payment_voucher SET voucher_status='4',voucher_delete_date=NOW(),voucher_delete_reason='Bookings Removed',modified_by='$admin_id',voucher_delete_by='$admin_id' WHERE id='$voucher_id'");
                }
                 
                foreach($booking_ids as $booking_id){

                    $result = mysqli_query($this->db, "SELECT voucher_id FROM bookings WHERE id='$booking_id' LIMIT 1");
                    $row = mysqli_fetch_array($result, MYSQLI_ASSOC);

                    $voucherList = array_values(array_filter(array_map('trim', explode(',', $row['voucher_id']))));
                    
                    $position = array_search($voucher_id, $voucherList);
                    if($position > 0 ){
                        $success = array('success' => "0", 'message' => "These booking cannot be removed. Please contact the system administrator for assistance.");
                        $this->response($this->json($success), 200); 
                    }
    
                    $sql=mysqli_query($this->db,"SELECT v.* FROM vendor_payment_voucher `v` WHERE v.id='$voucher_id' limit 1");
                    $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
              
                    $advance_amount=$rlt['advance_amount'];
                    $net_amount=$rlt['net_amount'];
                    $voucher_bill_number=$rlt['voucher_bill_number'];
                
                    $pattern = '/\b[^,\s]*' . preg_quote($booking_id) . '\b,?\s*/';
                    $remarks = preg_replace($pattern, '', $remarks);
                    $remarks = trim(preg_replace('/,+/', ',', $remarks), " ,");

                    $sql1=mysqli_query($this->db,"SELECT payment_amount FROM operator_advance_payments WHERE voucher_id='$voucher_id' AND booking_id ='$booking_id'");
                    $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC); 
                    $payment_amount=$rlt1['payment_amount'];
                    $updated_net_amount=$net_amount-$payment_amount;

                    if ($row) {
                        $existing_voucher_ids = explode(',', $row['voucher_id']);
                        $updated_voucher_ids = array_filter($existing_voucher_ids, function($id) use ($voucher_id) {
                            return trim($id) !== $voucher_id;
                        });
                
                        $new_voucher_id = implode(',', $updated_voucher_ids);
                
                        mysqli_query($this->db, "UPDATE bookings SET voucher_id='$new_voucher_id', is_advance_voucher_created='0' WHERE id='$booking_id'");
                        mysqli_query($this->db, "UPDATE operator_advance_payments SET is_deleted='1' WHERE voucher_id='$voucher_id' AND booking_id='$booking_id'");
                        
                        $query222=mysqli_query($this->db, "SELECT b.is FROM booking `b` INNER JOIN operator_invoices `oi` ON b.id=oi.booking_id WHERE oi.op_level_status>=2 AND b.is_voucher_created!='1' AND b.id='$booking_id'");
                        if (mysqli_num_rows($query222) > 0) {
                         mysqli_query($this->db, "UPDATE approve_operator_invoice_details SET advance_payment='0' WHERE booking_id='$booking_id'");
                        }
                        
                        if($booking_count > count($booking_ids)){
                          mysqli_query($this->db,"UPDATE vendor_payment_voucher SET net_amount='$updated_net_amount',remarks='$remarks',removed_booking_ids='$booking_ids_string',booking_remove_reason='$remove_booking_reason' WHERE id='$voucher_id'");
                        }
                
                        if(mysqli_error($this->db)){
                          mysqli_rollback($this->db); 
                          $success = array('success' => "0", 'message' => "Bookings not Remove.");
                          $this->response($this->json($success), 200);
                        }
                    }
                }
                
                mysqli_commit($this->db);
                
                $success = array('success' => "1", 'message' => "Bookings Remove Successfully.");
                $this->response($this->json($success), 200);
            }
            
            if($payment_type == '0') {
                
                   $pattern = '/\b[^,\s]*' . preg_quote($booking_id) . '\b,?\s*/';
                   $remarks = preg_replace($pattern, '', $remarks);
                   $remarks = trim(preg_replace('/,+/', ',', $remarks), " ,");

                   $sql1=mysqli_query($this->db,"SELECT * FROM approve_operator_invoice_details WHERE booking_id ='$booking_id'");
                   $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC); 
                   
                   $bill_amount=$bill_amount-$rlt1['final_bill_amount'];
                   $gst=$gst-$rlt1['tax'];
                   $adj_dedu_amount=$adj_dedu_amount-$rlt1['adjustment'];
                   $advance_amount=$advance_amount-$rlt1['advance_payment'];
                   $net_amount=$rlt['total_bill_amount']-$rlt['gst']-$rlt['tds']-$rlt['adj_dedu_amount']-$rlt['advance_amount'];
                  
                          
                if(count($booking_ids) == $booking_count){
                   mysqli_query($this->db,"UPDATE vendor_payment_voucher SET voucher_status='4',voucher_delete_date=NOW(),voucher_delete_reason='Bookings Removed',modified_by='$admin_id',voucher_delete_by='$admin_id' WHERE id='$voucher_id'");
                }

                foreach($booking_ids as $booking_id){

                    $sql = mysqli_query($this->db, "SELECT voucher_id FROM bookings WHERE id = '$booking_id' LIMIT 1");
                    $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                    $voucherList = array_values(array_filter(array_map('trim', explode(',', $row['voucher_id']))));
    
                    // If anny  voucher previously create aginst this booking id.
                    $position = array_search($voucher_id, $voucherList);
                    if($position > 0 ){
                      $success = array('success' => "0", 'message' => "These booking cannot be removed. Please contact the system administrator for assistance.");   
                      $this->response($this->json($success), 200); 
                    }
                    
                    $sql=mysqli_query($this->db,"SELECT v.* FROM vendor_payment_voucher `v` WHERE v.id='$voucher_id' limit 1");
                    $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
                    $bill_amount=$rlt['bill_amount'];
                    $gst=$rlt['gst'];
                    $adj_dedu_amount=$rlt['adj_dedu_amount'];
                    $advance_amount=$rlt['advance_amount'];
                    
                    $net_amount=$rlt['net_amount'];
                    $remarks=$rlt['remarks'];
                    $voucher_bill_number=$rlt['voucher_bill_number'];
                        
                   $pattern = '/\b[^,\s]*' . preg_quote($booking_id) . '\b,?\s*/';
                   $remarks = preg_replace($pattern, '', $remarks);
                   $remarks = trim(preg_replace('/,+/', ',', $remarks), " ,");

                   $sqlt = mysqli_query($this->db, "SELECT bill_number FROM operator_self_invoices WHERE booking_id ='$booking_id'");
                    $rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
                    
                    if (!empty($rltt['bill_number'])) {
                        $bill_to_remove = $rltt['bill_number'];
                        $bills = explode(',', $voucher_bill_number);
                    
                        // Remove only the first matching bill number
                        $removed = false;
                        foreach ($bills as $key => $bill) {
                            if (trim($bill) == $bill_to_remove && !$removed) {
                                unset($bills[$key]);
                                $removed = true;
                            }
                        }
                    
                        // Rebuild the string
                        $voucher_bill_number = implode(',', array_filter(array_map('trim', $bills)));
                    }



                   $sql1=mysqli_query($this->db,"SELECT * FROM approve_operator_invoice_details WHERE booking_id ='$booking_id'");
                   $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC); 
            
                   $updated_bill_amount=$bill_amount-$rlt1['final_bill_amount'];

                   $updated_gst=$gst-$rlt1['tax'];
                   
                   $updated_adj_dedu_amount=$adj_dedu_amount-$rlt1['adjustment'];

                   $updated_advance_amount=$advance_amount-$rlt1['advance_payment'];
                 
                   $updated_net_amount=$updated_bill_amount-$updated_gst-$rlt['tds']-$updated_adj_dedu_amount-$updated_advance_amount;

                    if($booking_count > count($booking_ids)){
                        mysqli_query($this->db,"UPDATE vendor_payment_voucher SET net_amount='$updated_net_amount',remarks='$remarks',removed_booking_ids='$booking_ids_string',booking_remove_reason='$remove_booking_reason',
                        voucher_bill_number='$voucher_bill_number',operator_bill_ids='$voucher_bill_number',bill_amount='$updated_bill_amount',advance_amount='$updated_advance_amount',adj_dedu_amount='$adj_dedu_amount',gst='$updated_gst',total_bill_amount='$updated_bill_amount' WHERE id='$voucher_id'");
                    }
                   
                    $result = mysqli_query($this->db, "SELECT voucher_id FROM bookings WHERE id='$booking_id'");
                    $row1 = mysqli_fetch_array($result, MYSQLI_ASSOC);
                    
                    if ($row1) {
                        $existing_voucher_ids = explode(',', $row1['voucher_id']);
                        $updated_voucher_ids = array_filter($existing_voucher_ids, function($id) use ($voucher_id) {
                            return trim($id) !== $voucher_id;
                        });
                
                        $new_voucher_id = implode(',', $updated_voucher_ids);
                
                        mysqli_query($this->db, "UPDATE bookings SET voucher_id='$new_voucher_id', is_voucher_created='0' WHERE id='$booking_id'");
                        
                        if(mysqli_error($this->db)){
                          mysqli_rollback($this->db); 
                          $success = array('success' => "0", 'message' => "Bookings not Remove.");
                          $this->response($this->json($success), 200);
                        }
                    }
                }
             
                mysqli_commit($this->db);
                
                $success = array('success' => "1", 'message' => "Bookings Remove Successfully.");
                $this->response($this->json($success), 200);
           
            }
            
        }catch(Exception $e){
            mysqli_rollback($this->db); 
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    
     
    }
    
    private function getAdvanceBreakDownAginstVoucherInFile() {
        try {
            $voucher_id = $this->_request['voucher_id'];

            $sql1=mysqli_query($this->db, "SELECT remarks FROM vendor_payment_voucher WHERE id='$voucher_id'");
            $rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $remarks=$rlt['remarks'];
  
            $clean_remarks = str_replace(["\\r\\n","\r\n", "\r", "\n", "\\r", "\\n"], ' ', $remarks);
        
            $remark = preg_split('/\s+/', trim($clean_remarks));
        
            $remark = array_filter($remark);
        
            $booking_ids_array = array_values($remark);
            
            $final_booking_ids = [];

            foreach ($booking_ids_array as $item) {
                $parts = explode(',', $item);
                foreach ($parts as $part) {
                    $trimmed = trim($part);
                    if (!empty($trimmed)) {
                        $final_booking_ids[] = $trimmed;
                    }
                }
            }

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="voucher_' . $voucher_id . '_breakdown.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $output = fopen('php://output', 'w');
            fputcsv($output, ['Sr.no','Booking ID', 'Amount']);
            $sr_no=1;
            
            foreach($final_booking_ids as $booking_id){
                $b_id = preg_replace('/[a-zA-Z]+/', '', $booking_id);

                $sql=mysqli_query($this->db, "SELECT b.reference_no,SUM(CASE WHEN oap.is_deleted = 0 THEN oap.payment_amount ELSE 0 END) `payment_amount` FROM bookings `b` INNER JOIN operator_advance_payments `oap` ON b.id=oap.booking_id WHERE b.id='$b_id' AND (oap.voucher_id ='$voucher_id' OR oap.voucher_id='1') AND is_deleted='0'");
                   while ($row = mysqli_fetch_assoc($sql)) {
                       if(!empty( $row['reference_no'])){
                    fputcsv($output, [
                        $sr_no++,
                        $row['reference_no'],
                        $row['payment_amount']
                    ]);
                }
               }
            }
                    
        fclose($output);
        exit;
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAdvanceVoucherCreatedDetails(){
       try{
            $accessToken = $_POST['access_token'];
            $uploadedFile = $_FILES['advance_payment_doc'];
            $bookingCount=count($_POST['booking_id']);
            $booking_id=$_POST['booking_id'];
            $advance_amount=$_POST['advance_amount'];
            $remark=$_POST['remark'];
            
            for($i=0;$i<$bookingCount;$i++){   
                $data_array[] = array($booking_id[$i],$advance_amount[$i],$remark[$i]);
            }
            
            $unique_data = [];
            $seen_refs = [];
            $duplicate_data = [];
            $duplicate_bookings=[];
            
            foreach ($data_array as $data) {
                if (!in_array($data[0], $seen_refs)) {
                    $unique_data[] = $data;
                    $seen_refs[] = $data[0];
                }else{
                    $duplicate_data[]=$data;
                    $duplicate_bookings[]=$data[0];
                }
            }
            
                $already_created = [];
                $not_created = [];
                $failed_bookings = [];
    
            foreach ($unique_data as $data) {
                 $ref = str_replace(["\\r\\n","\r\n", "\r", "\n", "\\r", "\\n", "\t"], '', $data[0]);
             
                $sql = mysqli_query($this->db, "SELECT is_advance_voucher_created FROM bookings WHERE reference_no='" . mysqli_real_escape_string($this->db, $ref) . "'");
    
                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    if ($rlt['is_advance_voucher_created'] == 1) {
                        $already_created[] = $ref;
                    } else {
                        $not_created[] = $ref;
                    }
                } else {
                    mysqli_rollback($this->db); 
                    $failed_bookings[] = $ref;
                }
            }
    
            if (!empty($failed_bookings)) {
                $response = array(
                    'success' => "1",
                    'already_created' => "",
                    'error' => "",
                    'message' => "Advance voucher already created booking ids not found"
                );
            } else {
                $response = array(
                    'success' => "1",
                    'already_created' => $already_created,
                    'error' => "",
                    'message' => "Advance voucher already created booking ids found"
                );
            }
    
            $this->response($this->json($response), 200);

            
       } catch(Exception $e){
          $response = array('success' => "0", 'error' => $e->getMessage());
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
    
    private function downloadOperatorVoucherReport() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $operator_id= $this->_request['operator_id'];
        $service_type = $this->_request['service_type'];

        $query = "select v.*,wbv.name as water_bottel_vendor_name,mv.name as meal_vendor_name,b.name as 
        bus_vendor_name,f.name as flight_vendor_name,t.name as train_vendor_name,h.hotel_name as hotel_vendor_name,
        op.operator_name, v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` ,
         tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` ,
          tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` 
          left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id 
          left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` ON v.voucher_approved_level2_by = tc.id 
          left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  
          left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id 
        left join water_bottle_vendors `wbv` ON v.vendor_id = wbv.id left join meal_vendors `mv` ON v.vendor_id = mv.id 
        left join bus_vendors `b` ON v.vendor_id = b.id left join flight_vendors `f` ON v.vendor_id = f.id 
        left join train_vendors `t` ON v.vendor_id = t.id left join hotels `h` ON v.vendor_id = h.id where v.vendor_id ='$operator_id' AND service_type='$service_type' order by v.id desc";
 
        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $booking_id = $rlt['id'];
            $rlt2['Voucher ID'] = $rlt['voucher_reference_no'];

            if($rlt['vendor_id'] == '0'){
                     $rlt2['Vendor Name'] = $rlt['voucher_vendor_name'];
                  }else{
                    if($rlt['service_type'] == 'Taxi'){
                       $rlt2['Vendor Name'] = $rlt['operator_name'];
                    }elseif($rlt['service_type'] == 'WaterBottle'){
                       $rlt2['Vendor Name'] = $rlt['water_bottel_vendor_name'];
                    }elseif($rlt['service_type'] == 'Meals'){
                       $rlt2['Vendor Name'] = $rlt['meal_vendor_name'];
                    }elseif($rlt['service_type'] == 'Bus'){
                       $rlt2['Vendor Name'] = $rlt['bus_vendor_name'];
                    }elseif($rlt['service_type'] == 'Flight'){
                       $rlt2['Vendor Name'] = $rlt['flight_vendor_name'];
                    }elseif($rlt['service_type'] == 'Train'){
                       $rlt2['Vendor Name'] = $rlt['train_vendor_name'];
                    }elseif($rlt['service_type'] == 'Hotel'){
                       $rlt2['Vendor Name'] = $rlt['hotel_vendor_name'];
                    }
                    else{
                       $rlt2['Vendor Name'] = $rlt['vendor_name'];
                    }
                }

            
            $rlt2['Service Type'] = $rlt['service_type'];

            if ($rlt['payment_type'] == "0") {  $rlt2['Payment Type'] = 'Bill Payment'; }
                  elseif($rlt['payment_type'] == "1"){  $rlt2['Payment Type'] = 'Advance'; }
                  elseif($rlt['payment_type'] == "2"){  $rlt2['Payment Type'] = 'Recharge'; }
                  elseif($rlt['payment_type'] == "3"){  $rlt2['Payment Type'] = 'Reimbursement'; }
                  else{  $rlt2['Payment Type'] = 'Other'; }
            $rlt2['Bill No'] = $rlt['voucher_bill_number'];

                    
            $rlt2['Bill Amount'] = $rlt['bill_amount'];  

            if($rlt['adj_dedu_amount'] == '0' && $rlt['payment_type'] == "1")
                $rlt2['Adjust/Deduction Amount']='N/A';
            else
                $rlt2['Adjust/Deduction Amount']= $rlt['adj_dedu_amount'];

            $rlt2['Advance Amount'] = $rlt['advance_amount']; 
            $rlt2['GST'] = $rlt['extra_kms_charge'];
             if($rlt['adj_dedu_amount'] == '0' && $rlt['payment_type'] == "1")
                $rlt2['GST'] ='N/A';
            else $rlt2['GST'] = $rlt['gst']; 

            if($rlt['adj_dedu_amount'] == '0' && $rlt['payment_type'] == "1")
                $rlt2['TDS'] ='N/A';
            else $rlt2['TDS'] = $rlt['tds'];

            $rlt2['Net Amount'] = $rlt['net_amount']; 
            
            $rlt2['Paid Amount'] = $rlt['voucher_paid_amount'];   
            $rlt2['Remaining Amount'] = $rlt['voucher_remaining_amount'];
            
            $rlt2['Remark'] = $rlt['remarks'];
            $rlt2['Remark by Account Team'] = $rlt['remark_by_account_team'];
            $rlt2['Status'] = $rlt['fuel_allowance'];

            if($rlt['rlt_status'] == '0')
                $rlt2['Status'] = 'Raised'."<br/> By :(".$rlt['raised_by_name'].' )';
            elseif($rlt['voucher_status'] == '1')
                $rlt2['Status'] = 'Pending Accounts Verification'."<br/> Approved By :(".$rlt['voucher_approved_by_name'].' )';
            elseif($rlt['voucher_status'] == '12')
                $rlt2['Status'] = 'Pending for Payment Approval'."<br/> Approved By :(".$rlt['account_approved_by_name'].' )';
            elseif($rlt['voucher_status'] == '123')
                $rlt2['Status'] = 'Pending for Payment'."<br/> Accept By :(".$rlt['approved_level2_by_name'].' )';
            elseif($rlt['voucher_status'] == '2'){
                $rlt2['Status'] = 'Paid';
            }elseif($rlt['voucher_status'] == '3'){
                $rlt2['Status'] ='Raised For Correction' ."<br/> Rejected By :(".$rlt['voucher_reject_name'].' )' .'<br/> Reason : <b>'.$rlt['voucher_reject_reason'].'</b><br>' ;
            }elseif($rlt['voucher_status'] == '5')
                $rlt2['Status'] ='Urgent'."<br/> Raised By :(".$rlt['raised_by_name'].' )';
            elseif($rlt['voucher_status'] == '6'){
                $rlt2['Status'] = 'Partial Payment';
                $counter = 1;
                for($j=0; $j<$vouchers_paydone_Count; $j++){ 
                      
                    $vouchers_paydone = $vouchers_paydone_Data['response']['vouchers_payment'][$j] ;
                     
                    if($rlt['id'] == $vouchers_paydone['voucher_id']){
                        
                        if(!empty($vouchers_paydone['payment_voucher'])){
                          $rlt2['Status'] = '<br/><a href="'.$vouchers_paydone['payment_voucher'].'" target="_blank" >Download</a> <br/>';
                        }
                        $counter++;
                      }
                }
            }       
            else 
                $rlt2['Status'] ='Deleted'."<br/> By :(".$rlt['voucher_delete_name'].' )'. '<br/> Reason : <b>'.$rlt['voucher_delete_reason'].'</b>';
                  
            
            if($this->status == '0') 
                $rlt2['Date & Time'] =$this->showDate($rlt['created']);
            elseif($this->status == '1')
                $rlt2['Date & Time'] =$this->showDate($rlt['approved_date']);
            elseif($this->status == '12')
                $rlt2['Date & Time'] =$this->showDate($rlt['voucher_account_approved_date']);
            elseif($this->status == '123')
                $rlt2['Date & Time'] =$this->showDate($rlt['voucher_approved_level2_date']);
            elseif($this->status == '2')
                $rlt2['Date & Time'] =$this->showDate($rlt['payment_status_updated_date']);
            elseif($this->status == '3')
                $rlt2['Date & Time'] =$this->showDate($rlt['voucher_reject_date']);
            elseif($this->status == '4')
                $rlt2['Date & Time'] =$this->showDate($rlt['voucher_delete_date']);
            elseif($this->status == '5')
                $rlt2['Date & Time'] =$this->showDate($rlt['created']);
            else
                $rlt2['Date & Time'] =$this->showDate($rlt['payment_status_updated_date']);

            $rlt2['Voucher Created By'] =$rlt['raised_by_name'];
            $rlt2['Voucher Created Date'] =$this->showDate($rlt['created']);
            $rlt2['voucher Approved By'] = $rlt['voucher_approved_by_name'];
            $rlt2['Voucher Approved Date'] = $this->showDate($rlt['approved_date']);
            $rlt2['Voucher Approved Reason'] = $rlt['voucher_approved_reason'];
            $rlt2['Voucher Account Approved By'] = $rlt['account_approved_by_name'];
            $rlt2['Voucher Account_approved_reason'] = $rlt['voucher_account_approved_reason'];
            $rlt2['Voucher Account Approved Date'] = $this->showDate($rlt['voucher_account_approved_date']);
            $rlt2['Voucher Approved Level2 By Name'] = $rlt['approved_level2_by_name'];
            $rlt2['Voucher Approved Level2 Reason'] = $rlt['voucher_approved_level2_reason'];
            $rlt2['Voucher Approved Level2 Date'] = $this->showDate($rlt['voucher_approved_level2_date']);

            $rlt2['Voucher Paid By'] = $rlt['voucher_paid_name'];
            $rlt2['Payment Status Updated Date'] = $this->showDate($rlt['payment_status_updated_date']);
            $rlt2['Voucher Reject By Name'] = $rlt['voucher_reject_name'];

            $rlt2['Voucher Reject Reason'] = $rlt['voucher_reject_reason'];
            $rlt2['Voucher Reject Date'] = $this->showDate($rlt['voucher_reject_date']);
            $rlt2['Reject Doc File Name'] = $rlt['reject_doc_file_name'];
            $rlt2['Voucher Delete By'] = $rlt['voucher_delete_name'];
            $rlt2['Voucher Delete Reason'] = $rlt['voucher_delete_reason'];
            $rlt2['Voucher Delete Date'] = $this->showDate($rlt['voucher_delete_date']);
            $rlt2['Advance Payment Doc'] = $rlt['advance_payment_doc'];
            $rlt2['QR Code'] = $rlt['qr_code'];
            $rlt2['Approval File'] = $rlt['approval_file'];
            $rlt2['Calculation File'] = $rlt['calculation_file'];
            $rlt2['Billdoc File'] = $rlt['billdoc_file'];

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

    private function downloadOperatorBookingPaymentReport() {
        try {
            $token_id = $this->_request['access_token'];
            $this->checkTaxivaxiAdmin($token_id);
            $operator_id = isset($this->_request['operator_id']) ? (int) $this->_request['operator_id'] : 0;
            $service_type = isset($this->_request['service_type'])
                ? mysqli_real_escape_string($this->db, $this->_request['service_type'])
                : 'Taxi';
            if (empty($service_type)) {
                $service_type = 'Taxi';
            }
            $from_date = isset($this->_request['from_date']) ? trim($this->_request['from_date']) : '';
            $to_date = isset($this->_request['to_date']) ? trim($this->_request['to_date']) : '';

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
                $from_date = '2026-04-01';
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                $to_date = date('Y-m-d');
            }
            if ($from_date > $to_date) {
                $temp_date = $from_date;
                $from_date = $to_date;
                $to_date = $temp_date;
            }
            $from_datetime = mysqli_real_escape_string($this->db, $from_date . ' 00:00:00');
            $to_datetime = mysqli_real_escape_string($this->db, $to_date . ' 23:59:59');
            $operator_filter = '';
            if ($operator_id > 0) {
                $operator_filter = " AND b.operator_id = '$operator_id' AND v.vendor_id = '$operator_id'";
            }

            $query = "SELECT DISTINCT
                        b.id AS booking_id,
                        b.reference_no,
                        b.pickup_datetime,
                        b.pickup_location,
                        b.tour_type,
                        c.name AS city_name,
                        op.operator_name,
                        op.pan_no AS operator_pan_no,
                        op.gst_id AS operator_gst_id,
                        tt.name AS taxi_type_name,
                        i.extras AS client_extras,
                        osi.pickup_date AS invoice_pickup_date,
                        osi.pickup_time AS invoice_pickup_time,
                        osi.drop_date,
                        osi.drop_time,
                        osi.start_km,
                        osi.end_km,
                        osi.package_name,
                        osi.second_driver_charges,
                        osi.adjustment_comment_for_vendor,
                        osi.comment_level_2,
                        osi.id AS operator_bill_id,
                        osi.bill_number,
                        osi.operator_bill_date,
                        COALESCE(aoi.base_rate, 0) AS booking_base_rate,
                        COALESCE(aoi.extra_kms_charge, 0) AS booking_extra_kms_charge,
                        COALESCE(aoi.extra_hour_charge, 0) AS booking_extra_hour_charge,
                        COALESCE(aoi.driver, 0) AS booking_driver_allowance,
                        COALESCE(aoi.fuel_charges, 0) AS booking_fuel_charges,
                        COALESCE(aoi.extras, 0) AS booking_toll_parking,
                        COALESCE(aoi.tax, IFNULL(osi.igst, 0) + IFNULL(osi.cgst, 0) + IFNULL(osi.sgst, 0)) AS booking_gst_amount,
                        (
                            COALESCE(aoi.total_ex_tax, osi.bill_amount, 0)
                            + COALESCE(aoi.tax, IFNULL(osi.igst, 0) + IFNULL(osi.cgst, 0) + IFNULL(osi.sgst, 0))
                        ) AS booking_total,
                        COALESCE(aoi.adjustment, osi.adjustment_level_2, 0) AS booking_adjustment,
                        COALESCE(aoi.total_ex_tax, 0) AS booking_total_ex_tax,
                        COALESCE(aoi.advance_payment, 0) AS booking_invoice_advance,
                        COALESCE(aoi.gross_advance_amount, 0) AS booking_invoice_gross_advance,
                        COALESCE(oap_total.total_advance_payment, 0) AS total_advance_payment,
                        COALESCE(oap_total.total_gross_advance_payment, 0) AS total_gross_advance_payment,
                        COALESCE((
                            SELECT SUM(oap.payment_amount)
                            FROM operator_advance_payments oap
                            WHERE oap.booking_id = b.id
                              AND oap.is_deleted = 0
                              AND (oap.voucher_id = v.id OR (v.payment_type = '1' AND oap.voucher_id = '1'))
                        ), 0) AS voucher_booking_advance,
                        COALESCE((
                            SELECT SUM(IF(oap.gross_advance_amount > 0, oap.gross_advance_amount, oap.payment_amount))
                            FROM operator_advance_payments oap
                            WHERE oap.booking_id = b.id
                              AND oap.is_deleted = 0
                              AND (oap.voucher_id = v.id OR (v.payment_type = '1' AND oap.voucher_id = '1'))
                        ), 0) AS voucher_booking_gross_advance,
                        v.id AS voucher_id,
                        v.voucher_reference_no,
                        v.voucher_type,
                        v.payment_type,
                        v.voucher_bill_number,
                        v.tds AS voucher_tds,
                        v.net_amount AS voucher_net_amount,
                        v.advance_amount AS voucher_advance_amount,
                        v.gross_advance_amount AS voucher_gross_advance_amount,
                        v.voucher_status,
                        v.created AS voucher_created_date,
                        vp.payment_ids,
                        vp.first_payment_date,
                        vp.last_payment_date,
                        vp.payment_vouchers
                    FROM bookings b
                    INNER JOIN vendor_payment_voucher v
                        ON FIND_IN_SET(v.id, b.voucher_id) > 0
                    INNER JOIN (
                        SELECT
                            voucher_id,
                            GROUP_CONCAT(id ORDER BY id SEPARATOR ', ') AS payment_ids,
                            MIN(date_of_payment) AS first_payment_date,
                            MAX(date_of_payment) AS last_payment_date,
                            GROUP_CONCAT(DISTINCT payment_voucher ORDER BY id SEPARATOR ', ') AS payment_vouchers
                        FROM vendor_payment_voucher_paid
                        WHERE date_of_payment between '$from_datetime' AND '$to_datetime'
                        GROUP BY voucher_id
                    ) vp ON vp.voucher_id = v.id
                    INNER JOIN operators op ON b.operator_id = op.id
                    LEFT JOIN cities c ON b.city_id = c.id
                    LEFT JOIN taxi_types tt ON b.taxi_type_id = tt.id
                    LEFT JOIN invoice i ON b.invoice_id = i.id
                    LEFT JOIN (
                        SELECT osi.*
                        FROM operator_self_invoices osi
                        INNER JOIN (
                            SELECT booking_id, MAX(id) AS id
                            FROM operator_self_invoices
                            WHERE is_extra_id = 0
                            GROUP BY booking_id
                        ) osi_latest ON osi_latest.id = osi.id
                    ) osi ON b.id = osi.booking_id
                    LEFT JOIN (
                        SELECT aoi.*
                        FROM approve_operator_invoice_details aoi
                        INNER JOIN (
                            SELECT booking_id, MAX(id) AS id
                            FROM approve_operator_invoice_details
                            GROUP BY booking_id
                        ) aoi_latest ON aoi_latest.id = aoi.id
                    ) aoi ON b.id = aoi.booking_id
                    LEFT JOIN (
                        SELECT
                            booking_id,
                            SUM(payment_amount) AS total_advance_payment,
                            SUM(IF(gross_advance_amount > 0, gross_advance_amount, payment_amount)) AS total_gross_advance_payment
                        FROM operator_advance_payments
                        WHERE is_deleted = 0
                        GROUP BY booking_id
                    ) oap_total ON oap_total.booking_id = b.id
                    WHERE v.service_type = '$service_type'
                      AND v.voucher_status = '2'
                      $operator_filter
                    ORDER BY vp.last_payment_date DESC, v.id DESC, b.id DESC";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception('Unable to generate booking payment report');
            }

            $numericValue = function ($value) {
                return is_numeric($value) ? (float) $value : 0;
            };
            $getPanTdsRate = function ($panNo) {
                $panNo = strtoupper(trim((string) $panNo));
                if (strlen($panNo) < 4) {
                    return null;
                }

                $panType = $panNo[3];
                if ($panType == 'P' || $panType == 'H') {
                    return 1;
                }
                if (in_array($panType, array('F', 'C', 'A', 'T', 'B', 'L', 'J', 'G'))) {
                    return 2;
                }

                return null;
            };
            $payment_types = array(
                '0' => 'Bill Payment',
                '1' => 'Advance',
                '2' => 'Recharge',
                '3' => 'Reimbursement'
            );
            $result = array();
            $voucher_tds_totals = array();
            $advance_voucher_totals = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $pickup_datetime = (string) $row['pickup_datetime'];
                $pickup_timestamp = strtotime($pickup_datetime);
                $pickup_date = $this->safeDate($row['invoice_pickup_date']);
                if ($pickup_date === '' && $pickup_timestamp && strpos($pickup_datetime, '0000-00-00') === false) {
                    $pickup_date = date('d-m-Y', $pickup_timestamp);
                }

                $start_km = is_numeric($row['start_km']) ? (float) $row['start_km'] : '';
                $end_km = is_numeric($row['end_km']) ? (float) $row['end_km'] : '';
                $booking_taxable_total = $numericValue($row['booking_total_ex_tax']);
                $booking_grand_total = $numericValue($row['booking_total']);
                $booking_adjustment = $numericValue($row['booking_adjustment']);
                $is_advance_voucher = $row['payment_type'] == '1';
                if ($is_advance_voucher) {
                    $booking_advance_amount = $numericValue($row['voucher_booking_advance']);
                    $booking_gross_advance_deduction = $numericValue($row['voucher_booking_gross_advance']);
                } else {
                    $voucher_advance_amount = $numericValue($row['voucher_advance_amount']);
                    $voucher_gross_advance_amount = $numericValue($row['voucher_gross_advance_amount']);
                    if ($voucher_advance_amount > 0 || $voucher_gross_advance_amount > 0) {
                        $booking_advance_amount = $numericValue($row['booking_invoice_advance']) > 0
                            ? $numericValue($row['booking_invoice_advance'])
                            : $numericValue($row['total_advance_payment']);
                        $booking_gross_advance_deduction = $numericValue($row['booking_invoice_gross_advance']) > 0
                            ? $numericValue($row['booking_invoice_gross_advance'])
                            : $numericValue($row['total_gross_advance_payment']);
                    } else {
                        $booking_advance_amount = 0;
                        $booking_gross_advance_deduction = 0;
                    }
                }

                if ($booking_gross_advance_deduction <= 0 && $booking_advance_amount > 0) {
                    $booking_gross_advance_deduction = $booking_advance_amount;
                }

                $tds_rate = $getPanTdsRate($row['operator_pan_no']);
                $voucher_tds_amount = $numericValue($row['voucher_tds']);
                $is_tds_deducted_on_advance = (
                    $booking_gross_advance_deduction > 0
                    && abs(round($booking_gross_advance_deduction - $booking_advance_amount, 2)) > 0
                );
                $booking_tds_base = $row['payment_type'] == '1'
                    ? $numericValue($row['voucher_booking_advance'])
                    : max(0, $booking_taxable_total - ($is_tds_deducted_on_advance ? $booking_gross_advance_deduction : 0));
                $booking_tds = ($voucher_tds_amount > 0 && $tds_rate !== null && $booking_tds_base > 0)
                    ? round($booking_tds_base * $tds_rate / 100)
                    : 0;
                $booking_net_amount = $is_advance_voucher ? $booking_advance_amount : '';
                $display_tax = $is_advance_voucher ? '' : $numericValue($row['booking_gst_amount']);
                $display_adjustment = $is_advance_voucher ? '' : $booking_adjustment;
                $display_gross_advance_deduction = $is_advance_voucher ? '' : $booking_gross_advance_deduction;
                $result_index = count($result);

                if ($is_advance_voucher) {
                    $voucher_id = $row['voucher_id'];
                    if (!isset($advance_voucher_totals[$voucher_id])) {
                        $advance_voucher_totals[$voucher_id] = array(
                            'expected' => $numericValue($row['voucher_net_amount']),
                            'actual' => 0,
                            'tds_expected' => $voucher_tds_amount,
                            'tds_actual' => 0,
                            'last_index' => $result_index
                        );
                    }

                    $advance_voucher_totals[$voucher_id]['actual'] += $booking_net_amount;
                    $advance_voucher_totals[$voucher_id]['tds_actual'] += $booking_tds;
                    $advance_voucher_totals[$voucher_id]['last_index'] = $result_index;
                } else {
                    $voucher_id = $row['voucher_id'];
                    if (!isset($voucher_tds_totals[$voucher_id])) {
                        $voucher_tds_totals[$voucher_id] = array(
                            'expected' => $voucher_tds_amount,
                            'base_total' => 0,
                            'actual' => 0,
                            'last_index' => $result_index
                        );
                    }

                    $voucher_tds_totals[$voucher_id]['base_total'] += $booking_tds_base;
                    $voucher_tds_totals[$voucher_id]['last_index'] = $result_index;
                }

                $result[] = array(
                    'Voucher ID' => !empty($row['voucher_reference_no'])
                        ? $row['voucher_reference_no']
                        : 'VCH-' . $service_type . '-' . $row['voucher_id'],
                    'Payment Date' => $this->safeDate($row['last_payment_date'], 'd-m-Y'),
                    'Payment Voucher' => $row['payment_vouchers'],
                    'Voucher Type' => isset($payment_types[$row['payment_type']])
                        ? $payment_types[$row['payment_type']]
                        : 'Other',
                    '_voucher_id' => $row['voucher_id'],
                    '_payment_type' => $row['payment_type'],
                    '_voucher_tds' => $numericValue($row['voucher_tds']),
                    '_voucher_net_amount' => $numericValue($row['voucher_net_amount']),
                    '_voucher_advance_amount' => $numericValue($row['voucher_advance_amount']),
                    '_voucher_gross_advance_amount' => $numericValue($row['voucher_gross_advance_amount']),
                    '_booking_tds_base' => $booking_tds_base,
                    '_booking_tds_rate' => $tds_rate,
                    '_booking_taxable_total' => $booking_taxable_total,
                    '_booking_total' => $booking_grand_total,
                    '_booking_adjustment' => $booking_adjustment,
                    '_booking_invoice_advance' => $booking_advance_amount,
                    '_advance_amount' => $numericValue($row['total_advance_payment']),
                    '_gross_advance_amount' => $numericValue($row['total_gross_advance_payment']),
                    '_gross_advance_deduction' => $booking_gross_advance_deduction,
                    '_voucher_booking_advance' => $numericValue($row['voucher_booking_advance']),
                    'Booking ID' => $row['reference_no'],
                    'City' => $row['city_name'],
                    'Pickup Date' => $pickup_date,
                    'Others(TOLL/PARKING)' => $row['client_extras'],
                    'Operator Name' => $row['operator_name'],
                    'PAN' => $row['operator_pan_no'],
                    'GST No' => $row['operator_gst_id'],
                    'Vehicle Type' => $row['taxi_type_name'],
                    'Operator Bill ID' => $row['operator_bill_id'],
                    'Operator Bill Number' => $row['bill_number'],
                    'Bill Date' => $this->safeDate($row['operator_bill_date']),
                    'Operator Bill Date' => $this->safeDate($row['operator_bill_date']),
                    'Operator Package' => $row['package_name'],
                    'Base Package Charge' => $numericValue($row['booking_base_rate']),
                    'Extra Kms Charge' => $numericValue($row['booking_extra_kms_charge']),
                    'Extra Hour Charge' => $numericValue($row['booking_extra_hour_charge']),
                    'Driver Allowance' => $numericValue($row['booking_driver_allowance']),
                    'Fuel Allowance' => $numericValue($row['booking_fuel_charges']),
                    'Others' => $numericValue($row['booking_toll_parking']),
                    'Total' => $booking_taxable_total,
                    'Tax' => $display_tax,
                    'Grand Total' => $booking_grand_total,
                    'Adjustment' => $display_adjustment,
                    'Advance Amount' => $booking_advance_amount,
                    'Gross Advance Amount' => $display_gross_advance_deduction,
                    'TDS' => $booking_tds,
                    'Net Amount' => $booking_net_amount,
                    'Comments Level 2' => $is_advance_voucher ? '' : $row['comment_level_2']
                );
            }

            foreach ($result as $index => $report_row) {
                if (!isset($report_row['_payment_type']) || $report_row['_payment_type'] == '1') {
                    continue;
                }

                $voucher_id = $report_row['_voucher_id'];
                $voucher_tds_expected = isset($voucher_tds_totals[$voucher_id]['expected'])
                    ? (float) $voucher_tds_totals[$voucher_id]['expected']
                    : 0;
                $tds_base_total = isset($voucher_tds_totals[$voucher_id]['base_total'])
                    ? (float) $voucher_tds_totals[$voucher_id]['base_total']
                    : 0;

                $booking_tds = ($voucher_tds_expected > 0 && (float) $report_row['_booking_tds_base'] > 0 && $tds_base_total > 0)
                    ? round(($voucher_tds_expected * (float) $report_row['_booking_tds_base']) / $tds_base_total, 2)
                    : 0;

                $result[$index]['TDS'] = $booking_tds;
                $result[$index]['Net Amount'] = round(
                    (float) $report_row['_booking_total']
                    - (float) $report_row['_booking_adjustment']
                    - (float) $report_row['_gross_advance_deduction']
                    - $booking_tds,
                    2
                );

                $voucher_tds_totals[$voucher_id]['actual'] += $booking_tds;
            }

            foreach ($voucher_tds_totals as $voucher_id => $tds_total) {
                $difference = round((float) $tds_total['expected'] - (float) $tds_total['actual'], 2);
                if (abs($difference) > 0 && isset($result[$tds_total['last_index']])) {
                    $index = $tds_total['last_index'];
                    $result[$index]['TDS'] = round((float) $result[$index]['TDS'] + $difference, 2);
                    $result[$index]['Net Amount'] = round(
                        (float) $result[$index]['_booking_total']
                        - (float) $result[$index]['_booking_adjustment']
                        - (float) $result[$index]['_gross_advance_deduction']
                        - (float) $result[$index]['TDS'],
                        2
                    );
                }
            }

            foreach ($advance_voucher_totals as $voucher_id => $advance_total) {
                $difference = round((float) $advance_total['expected'] - (float) $advance_total['actual'], 2);
                if (abs($difference) > 0 && isset($result[$advance_total['last_index']])) {
                    $index = $advance_total['last_index'];
                    $result[$index]['Advance Amount'] = round((float) $result[$index]['Advance Amount'] + $difference, 2);
                    $result[$index]['Net Amount'] = round((float) $result[$index]['Net Amount'] + $difference, 2);
                }

                $tds_difference = round((float) $advance_total['tds_expected'] - (float) $advance_total['tds_actual'], 2);
                if (abs($tds_difference) > 0 && isset($result[$advance_total['last_index']])) {
                    $index = $advance_total['last_index'];
                    $result[$index]['TDS'] = round((float) $result[$index]['TDS'] + $tds_difference, 2);
                }
            }

            foreach ($result as $index => $report_row) {
                unset($result[$index]['_voucher_id']);
                unset($result[$index]['_payment_type']);
                unset($result[$index]['_voucher_tds']);
                unset($result[$index]['_voucher_net_amount']);
                unset($result[$index]['_voucher_advance_amount']);
                unset($result[$index]['_voucher_gross_advance_amount']);
                unset($result[$index]['_booking_tds_base']);
                unset($result[$index]['_booking_tds_rate']);
                unset($result[$index]['_booking_taxable_total']);
                unset($result[$index]['_booking_total']);
                unset($result[$index]['_booking_adjustment']);
                unset($result[$index]['_booking_invoice_advance']);
                unset($result[$index]['_advance_amount']);
                unset($result[$index]['_gross_advance_amount']);
                unset($result[$index]['_gross_advance_deduction']);
                unset($result[$index]['_voucher_booking_advance']);
            }

            if (count($result) === 0) {
                $response = array('success' => '0', 'error' => 'No booking payment data found');
            } else {
                $response = array(
                    'success' => '1',
                    'error' => '',
                    'response' => array(
                        'access_token' => $token_id,
                        'ReportData' => $result
                    )
                );
            }
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => '0', 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    function showDate($date)
    {
    	if(!$date)
    	{
    		$date = 'NA';
    	}
    	elseif(stripos($date,"0000") > 0 || stripos($date,"1970"))
    	{
    		$date = 'NA';
    	}
    	else
    	{
    		$date = date('d-m-Y m:i',  strtotime($date));
    	}
    	return $date;
    }
    
        private function getVoucherBookingsInFile() {
        try {
            $voucher_id = $this->_request['voucher_id'];

            $sql1=mysqli_query($this->db, "SELECT remarks FROM vendor_payment_voucher WHERE id='$voucher_id'");
            $rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $remarks=$rlt['remarks'];
  
            $clean_remarks = str_replace(["\\r\\n","\r\n", "\r", "\n", "\\r", "\\n"], ' ', $remarks);
        
            $remark = preg_split('/\s+/', trim($clean_remarks));
        
            $remark = array_filter($remark);
          
            $booking_ids_array = array_values($remark);
            
            $final_booking_ids = [];

            foreach ($booking_ids_array as $item) {
                $parts = explode(',', $item);
                foreach ($parts as $part) {
                    $trimmed = trim($part);
                    if (!empty($trimmed)) {
                        $final_booking_ids[] = $trimmed;
                    }
                }
            }

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="voucher_' . $voucher_id . '_breakdown.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $output = fopen('php://output', 'w');
            fputcsv($output, ['Sr.no','Booking ID','City Name','Pickup Date','Pickup Time','Drop Date','Drop Time' ,'Vendor Base Rate','Vendor Extra Km Charge','Vendor Extra Hours Charge','Vendor Driver Allowance','Vendor Fuel Charge','Vendor Extras','IGST','CGST','SGST','Net Amount','Bill Amount','Adjustment','Advance Amount',
            'Net Payable','Bill Number','Bill Date','Comment Mannual','Comment System']);
            $sr_no=1;
         
            foreach($final_booking_ids as $booking_id){
                $b_id = preg_replace('/[a-zA-Z]+/', '', $booking_id);

                $sql=mysqli_query($this->db, "SELECT b.reference_no,osi.pickup_date,osi.pickup_time,osi.drop_date,osi.drop_time,osi.recorded_base_package,osi.recorded_extra_kms_charge,osi.recorded_extra_hours_charge,osi.recorded_driver_allowance,osi.recorded_fuel_charge,osi.adjustment_level_2,osi.amount_payable_level_2,osi.bill_amount,osi.bill_number,osi.operator_bill_date,osi.adjustment_comment_for_vendor,oi.extras,SUM(CASE WHEN oap.is_deleted = 0 THEN oap.payment_amount ELSE 0 END) `total_advance_payment`,aoi.base_rate,aoi.extra_hour_charge,aoi.extra_kms_charge,aoi.driver
                ,aoi.tax,aoi.final_bill_amount,aoi.fuel_charges,aoi.extras `approved_extras`,aoi.total_ex_tax,aoi.sub_total,aoi.adjustment,osi.igst,osi.cgst,osi.sgst,c.name `city_name`,osi.comment_level_2 FROM bookings `b` INNER JOIN operator_self_invoices `osi` ON b.id=osi.booking_id INNER JOIN operator_invoices `oi` ON b.id=oi.booking_id INNER JOIN approve_operator_invoice_details `aoi` ON b.id=aoi.booking_id left JOIN operator_advance_payments `oap` ON b.id=oap.booking_id INNER JOIN cities `c` ON b.city_id=c.id WHERE b.id='$b_id';");
            
                   while ($row = mysqli_fetch_assoc($sql)) {
   
                    fputcsv($output, [
                        $sr_no++,
                        $row['reference_no'],
                        $row['city_name'],
                        $this->safeDate($row['pickup_date']),
                        $row['pickup_time'],
                        $this->safeDate($row['drop_date']),
                        $row['drop_time'],
                        $row['recorded_base_package'],
                        $row['recorded_extra_kms_charge'],
                        $row['recorded_extra_hours_charge'],
                        $row['recorded_driver_allowance'],
                        $row['recorded_fuel_charge'],
                        $row['extras'],
                        $row['igst'],
                        $row['cgst'],
                        $row['sgst'],
                        $row['amount_payable_level_2'],
                        $row['bill_amount'],
                        $row['adjustment_level_2'],
                        $row['total_advance_payment'],
                        $row['bill_amount']-$row['adjustment_level_2']-$row['total_advance_payment'],
                        $row['bill_number'],
                        $row['operator_bill_date'],
                        $row['adjustment_comment_for_vendor'],
                        $row['comment_level_2']
                    ]);
                }
            }
                    
        fclose($output);
        exit;
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
     function safeDate($date, $format = 'd-m-Y') {
        if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
            return '';
        }
        $ts = strtotime($date);
        return $ts ? date($format, $ts) : '';
    }
    
    private function createTaxiAdvancePaymentExcel($voucher_id) {
        $voucher_id = (int) $voucher_id;
        $query = "SELECT b.reference_no, oap.payment_amount, b.pickup_datetime
                  FROM operator_advance_payments oap
                  INNER JOIN bookings b ON b.id = oap.booking_id
                  WHERE oap.voucher_id = '$voucher_id'
                    AND oap.is_deleted = '0'
                  ORDER BY b.pickup_datetime, b.reference_no";
        $result = mysqli_query($this->db, $query);

        if (!$result || mysqli_num_rows($result) === 0) {
            return null;
        }

        $file_name = 'taxi_advance_payment_' . $voucher_id . '_' . date('Ymd_His') . '.xlsx';
        $directory = PAID_PAYMENT_VOUCHERS_PATH;
        if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
            return null;
        }

        $excel = new PHPExcel();
        $sheet = $excel->getActiveSheet();
        $sheet->setTitle('Advance Payments');
        $sheet->fromArray(array('Booking ID', 'Advance Amount', 'Pickup Date'), null, 'A1');

        $row_number = 2;
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $pickup_date = !empty($row['pickup_datetime'])
                ? date('d-M-Y', strtotime($row['pickup_datetime']))
                : '';
            $sheet->fromArray(array(
                $row['reference_no'],
                (float) $row['payment_amount'],
                $pickup_date
            ), null, 'A' . $row_number);
            $row_number++;
        }

        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getColumnDimension('C')->setAutoSize(true);
        $sheet->getStyle('B2:B' . ($row_number - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');

        $writer = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
        $writer->save($directory . $file_name);

        return array(
            'url' => PAID_PAYMENT_VOUCHERS . rawurlencode($file_name),
            'filename' => $file_name
        );
    }
    
    private function calculateVoucherTotalHours($pickup_date, $drop_date, $pickup_time, $drop_time) {
        if (empty($pickup_date) || empty($drop_date) || empty($pickup_time) || empty($drop_time)) {
            return '';
        }

        try {
            $pickup = new DateTime($pickup_date . ' ' . $pickup_time);
            $drop = new DateTime($drop_date . ' ' . $drop_time);
            if ($drop < $pickup) {
                return '';
            }

            $seconds = $drop->getTimestamp() - $pickup->getTimestamp();
            return round($seconds / 3600, 2);
        } catch (Exception $e) {
            return '';
        }
    }
    
    private function createTaxiBillPaymentExcel($voucher_id) {
        $voucher_id = (int) $voucher_id;
        $query = "SELECT b.reference_no,osi.pickup_date,osi.drop_date,osi.start_km,osi.end_km,osi.pickup_time,
                         osi.drop_time,osi.package_name,
                         osi.adjustment_comment_for_vendor,osi.comment_level_2,
                         osi.second_driver_charges,
                         osi.tds AS booking_tds,
                         v.tds AS voucher_tds,
                         v.system_generated_tds AS voucher_system_generated_tds,
                         o.pan_no AS operator_pan_no,
                         IFNULL(osi.igst, 0) + IFNULL(osi.cgst, 0) + IFNULL(osi.sgst, 0) AS gst_amount,
                         aoi.base_rate,
                         aoi.extra_kms_charge,
                         aoi.extra_hour_charge,
                         aoi.driver,
                         aoi.fuel_charges,
                         aoi.extras,
                         aoi.total_ex_tax AS tds_total_ex_tax,
                         aoi.tax,
                         aoi.final_bill_amount,
                         aoi.adjustment,
                         aoi.tds AS tds,
                         aoi.advance_payment AS advance_amount
                  FROM bookings b
                  INNER JOIN operator_self_invoices osi ON b.id = osi.booking_id
                  INNER JOIN vendor_payment_voucher v ON v.id = '$voucher_id'
                  LEFT JOIN operators o ON v.vendor_id = o.id
                  LEFT JOIN approve_operator_invoice_details aoi ON b.id = aoi.booking_id
                  WHERE FIND_IN_SET('$voucher_id', b.voucher_id)
                  GROUP BY b.id
                  ORDER BY osi.pickup_date, osi.pickup_time, b.reference_no";
        $result = mysqli_query($this->db, $query);

        if (!$result || mysqli_num_rows($result) === 0) {
            return null;
        }

        $file_name = 'taxi_bill_payment_' . $voucher_id . '_' . date('Ymd_His') . '.xlsx';
        $directory = PAID_PAYMENT_VOUCHERS_PATH;
        if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
            return null;
        }

        $excel = new PHPExcel();
        $sheet = $excel->getActiveSheet();
        $sheet->setTitle('Bill Payments');
        $headers = array(
            'Booking IDs',
            'Booking Start Date',
            'Booking End Date',
            'Start Km reading',
            'End Km reading',
            'Start Time',
            'End Time',
            'Total running kms',
            'Total hours',
            'Package',
            'Package Base fare',
            'Extra kms Charges',
            'Extra Hrs Charges',
            "Driver's Allowance",
            "2nd Driver's Allowance",
            'Toll and Parking Charges',
            'GST Amt',
            'Total Amt including Gst',
            'TDS',
            'Advance Amount',
            'Deduction amt if any',
            'Net Payable',
            'Reason for deductions'
        );
        $sheet->fromArray($headers, null, 'A1');

        $row_number = 2;
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $start_km = is_numeric($row['start_km']) ? (float) $row['start_km'] : '';
            $end_km = is_numeric($row['end_km']) ? (float) $row['end_km'] : '';
            $total_kms = ($start_km !== '' && $end_km !== '') ? ($end_km - $start_km) : '';
            $base_fare = $row['base_rate'];
            $extra_kms = $row['extra_kms_charge'];
            $extra_hours = $row['extra_hour_charge'];
            $driver_allowance = $row['driver'];
            $toll_parking = $row['extras'];
            $gst_amount = $row['tax'];
            $total_amount = $row['final_bill_amount'];
            $deduction = $row['adjustment'];
            $tds_amount = '';
            $operator_pan_no = strtoupper(trim($row['operator_pan_no']));
            $operator_pan_type = strlen($operator_pan_no) >= 4 ? $operator_pan_no[3] : '';
            $tds_rate = null;
            if ($operator_pan_type == 'P' || $operator_pan_type == 'H') {
                $tds_rate = 1;
            } elseif (in_array($operator_pan_type, array('F', 'C', 'A', 'T', 'B', 'L', 'J', 'G'))) {
                $tds_rate = 2;
            }
            $tds_base_amount = is_numeric($row['tds_total_ex_tax']) ? (float) $row['tds_total_ex_tax'] : 0;
            if($row['voucher_tds']>0){
            if ($tds_rate !== null && $tds_base_amount > 0) {
                $tds_amount = round($tds_base_amount * $tds_rate / 100);
            } else{
                $tds_amount = 0;
            }}else{
                $tds_amount = 0;
            }
            $tds_amount = 0;
            $deduction_reason = !empty($row['adjustment_comment_for_vendor']) ? $row['adjustment_comment_for_vendor'] : $row['comment_level_2'];
                
            $net_payable=$total_amount-$tds_amount-$row['advance_amount']-$deduction;

            $sheet->fromArray(array(
                $row['reference_no'],
                $this->safeDate($row['pickup_date']),
                $this->safeDate($row['drop_date']),
                $start_km,
                $end_km,
                $row['pickup_time'],
                $row['drop_time'],
                $total_kms,
                $this->calculateVoucherTotalHours($row['pickup_date'], $row['drop_date'], $row['pickup_time'], $row['drop_time']),
                $row['package_name'],
                $base_fare,
                $extra_kms,
                $extra_hours,
                $driver_allowance,
                $row['second_driver_charges'],
                $toll_parking,
                $gst_amount,
                $total_amount,
                $tds_amount,
                $row['advance_amount'],
                $deduction,
                $net_payable,
                $deduction_reason
            ), null, 'A' . $row_number);
            $row_number++;
        }

        $sheet->getStyle('A1:V1')->getFont()->setBold(true);
        foreach (range('A', 'V') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->getStyle('D2:E' . ($row_number - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('H2:I' . ($row_number - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('K2:U' . ($row_number - 1))->getNumberFormat()->setFormatCode('#,##0.00');

        $writer = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
        $writer->save($directory . $file_name);

        return array(
            'url' => PAID_PAYMENT_VOUCHERS . rawurlencode($file_name),
            'filename' => $file_name
        );
    }

    private function downloadTaxiVendorBookingData() {
        try {
            $token_id = $this->_request['access_token'];
            $this->checkTaxivaxiAdmin($token_id);
            $operator_id = isset($this->_request['operator_id']) ? (int) $this->_request['operator_id'] : 0;
            if ($operator_id <= 0) {
                throw new Exception('Invalid operator selected');
            }

            $from_date = isset($this->_request['from_date']) ? trim($this->_request['from_date']) : '';
            $to_date = isset($this->_request['to_date']) ? trim($this->_request['to_date']) : '';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
                $from_date = '2026-04-01';
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                $to_date = date('Y-m-d');
            }
            if ($from_date > $to_date) {
                $temp_date = $from_date;
                $from_date = $to_date;
                $to_date = $temp_date;
            }
            $from_date_sql = mysqli_real_escape_string($this->db, $from_date);
            $to_date_sql = mysqli_real_escape_string($this->db, $to_date);

            $query = "SELECT
                        b.reference_no,
                        b.passenger_details,
                        b.taxi_reg_no,
                        b.driver_name,
                        osi.pickup_date,
                        osi.pickup_time,
                        osi.drop_date,
                        osi.drop_time,
                        osi.start_km,
                        osi.end_km,
                        osi.bill_number,
                        osi.operator_bill_date,
                        osi.package_name,
                        o.operator_name,
                        tt.name AS taxi_type_name,
                        COALESCE(aoi.base_rate, 0) AS base_rate,
                        COALESCE(aoi.extra_hour_charge, 0) AS extra_hour_charge,
                        COALESCE(aoi.extra_kms_charge, 0) AS extra_kms_charge,
                        COALESCE(aoi.driver, 0) AS driver,
                        COALESCE(aoi.fuel_charges, 0) AS fuel_charges,
                        COALESCE(aoi.extras, 0) AS extras,
                        COALESCE(aoi.total_ex_tax, 0) AS total_ex_tax,
                        COALESCE(aoi.tax, 0) AS tax,
                        COALESCE(aoi.final_bill_amount, 0) AS final_bill_amount,
                        osi.comment_level_2,
                        COALESCE(aoi.adjustment, 0) AS adjustment,
                        c.name AS city,
                        i.extras AS client_extras,
                        SUM(CASE WHEN oap.is_deleted = 0 THEN oap.payment_amount ELSE 0 END) AS advance_amount
                    FROM bookings b
                    LEFT JOIN (
                        SELECT osi.*
                        FROM operator_self_invoices osi
                        INNER JOIN (
                            SELECT booking_id, MAX(id) AS id
                            FROM operator_self_invoices
                            WHERE is_extra_id = 0
                            GROUP BY booking_id
                        ) osi_latest ON osi_latest.id = osi.id
                    ) osi ON b.id = osi.booking_id
                    INNER JOIN operators o ON b.operator_id = o.id
                    LEFT JOIN taxi_types tt ON b.taxi_type_id = tt.id
                    LEFT JOIN (
                        SELECT aoi.*
                        FROM approve_operator_invoice_details aoi
                        INNER JOIN (
                            SELECT booking_id, MAX(id) AS id
                            FROM approve_operator_invoice_details
                            GROUP BY booking_id
                        ) aoi_latest ON aoi_latest.id = aoi.id
                    ) aoi ON b.id = aoi.booking_id
                    LEFT JOIN cities c ON b.city_id = c.id
                    LEFT JOIN invoice i ON b.invoice_id = i.id
                    LEFT JOIN operator_advance_payments oap ON b.id = oap.booking_id
                    WHERE b.operator_id = '$operator_id'
                     AND DATE(b.pickup_datetime) between '$from_date_sql' AND '$to_date_sql'
                    GROUP BY b.id
                    ORDER BY b.pickup_datetime DESC, b.id DESC";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception('Unable to generate taxi vendor booking data');
            }

            $result = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = array(
                    'Booking ID' => $row['reference_no'],
                    'City' => $row['city'],
                    'Passenger Names' => $row['passenger_details'],
                    'Pickup Date' => $row['pickup_date'],
                    'Duty Pickup Time' => $row['pickup_time'],
                    'Drop Date' => $row['drop_date'],
                    'Drop Time' => $row['drop_time'],
                    'Start Km' => $row['start_km'],
                    'End Km' => $row['end_km'],
                    'Others(TOLL/PARKING)' => $row['client_extras'],
                    'Operator Name' => $row['operator_name'],
                    'Taxi Registration No' => $row['taxi_reg_no'],
                    'Driver Name' => $row['driver_name'],
                    'Vehicle Type' => $row['taxi_type_name'],
                    'Operator Bill Number' => $row['bill_number'],
                    'Operator Bill Date' => $this->safeDate($row['operator_bill_date'], 'Y-m-d'),
                    'Operator Package' => $row['package_name'],
                    ' Base Package Charge' => $row['base_rate'],
                    ' Extra Kms Charge' => $row['extra_kms_charge'],
                    ' Extra Hour Charge' => $row['extra_hour_charge'],
                    'Driver Allowance' => $row['driver'],
                    'Fuel Allowance' => $row['fuel_charges'],
                    'Others' => $row['extras'],
                    'Total' => $row['total_ex_tax'],
                    'Tax' => $row['tax'],
                    'Grand Total' => $row['final_bill_amount'],
                    'Advance Amount' => $row['advance_amount'],
                    'Comments Level 2' => $row['comment_level_2'],
                    'Adjustment Level 2' => $row['adjustment']
                );
            }

            if (count($result) === 0) {
                $response = array('success' => '0', 'error' => 'No booking payment data found');
            } else {
                $response = array(
                    'success' => '1',
                    'error' => '',
                    'response' => array(
                        'access_token' => $token_id,
                        'ReportData' => $result
                    )
                );
            }
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => '0', 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
}

// Initiiate Library
$api = new PaymentVoucher;
$api->processApi();
?>
