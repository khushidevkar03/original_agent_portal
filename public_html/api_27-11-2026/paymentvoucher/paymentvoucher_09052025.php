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
    
       
        try {
            if($service_type == 'Taxi'){
                 if($is_voucher_section == 1){
                         $query_update = "UPDATE `vendor_payment_voucher` SET vendor_id='$operator_id' ,vendor_name='$vendor_name' ,beneficiary_name='$beneficiary_name' ,account_number='$account_number' ,bank_name='$bank_name' ,bank_ifsc_code='$bank_ifsc_code' , service_type='$service_type' ,online_portal_value='$onlineportal_value' , reimbursement_value='$reimbursement_value' , voucher_type='$voucher_type' , payment_type='$payment_type' , bill_amount= $vendor_bill_amount, adj_dedu_amount=$adjustment_amount , tds=$tds, gst=$gst , net_amount='$netamount' , remarks= '$remarks', approval_file= '$approval_file', billdoc_file='$billdoc_file' , calculation_file='$calculation_file' , booking_id='$booking_id' , voucher_created_by= '$admin_id', voucher_status='$previous_status',voucher_bill_number= '$bill_no',no_of_booking='$no_of_booking',advance_amount='$advance_amount',total_bill_amount='$total_bill_amount',operator_bill_ids='$operator_bill_id',remark_by_account_team='$remarks2' WHERE id = '$voucher_id'";
                        $query = "INSERT INTO vendor_payment_voucher (vendor_id,vendor_name,beneficiary_name,account_number,bank_name,bank_ifsc_code, service_type,online_portal_value, reimbursement_value, voucher_type, payment_type, bill_amount, adj_dedu_amount, tds, gst, net_amount, remarks, approval_file, billdoc_file, calculation_file, booking_id, voucher_created_by, voucher_status,voucher_previous_status, created ,voucher_bill_number,no_of_booking,advance_amount,total_bill_amount,operator_bill_ids)VALUES ('$operator_id','$vendor_name','$beneficiary_name','$account_number','$bank_name','$bank_ifsc_code', '$service_type','$onlineportal_value','$reimbursement_value','$voucher_type','$payment_type',$vendor_bill_amount, $adjustment_amount,$tds,$gst,'$netamount','$remarks','$approval_file','$billdoc_file','$calculation_file','$booking_id','$admin_id','$voucher_status','$voucher_status', NOW() ,'$bill_no','$no_of_booking','$advance_amount','$total_bill_amount','$operator_bill_id');";
                 }else {
                    $query_update = "UPDATE `vendor_payment_voucher` SET vendor_id='$operator_id' ,vendor_name='$vendor_name' ,beneficiary_name='$beneficiary_name' ,account_number='$account_number' ,bank_name='$bank_name' ,bank_ifsc_code='$bank_ifsc_code' , service_type='$service_type' ,online_portal_value='$onlineportal_value' , reimbursement_value='$reimbursement_value' , voucher_type='$voucher_type' , payment_type='$payment_type' , bill_amount= $vendor_bill_amount, adj_dedu_amount=$adjustment_amount , tds=$tds, gst=$gst , net_amount='$netamount' , remarks= '$remarks', approval_file= '$approval_file', billdoc_file='$billdoc_file' , calculation_file='$calculation_file' , booking_id='$booking_id' , voucher_created_by= '$admin_id', voucher_status='$previous_status',voucher_bill_number= '$operator_bill_id',no_of_booking='$no_of_booking',advance_amount='$advance_amount',total_bill_amount='$total_bill_amount',operator_bill_ids='$operator_bill_id',remark_by_account_team='$remarks2' WHERE id = '$voucher_id'";
                    $query = "INSERT INTO vendor_payment_voucher (vendor_id,vendor_name,beneficiary_name,account_number,bank_name,bank_ifsc_code, service_type,online_portal_value, reimbursement_value, voucher_type, payment_type, bill_amount, adj_dedu_amount, tds, gst, net_amount, remarks, approval_file, billdoc_file, calculation_file, booking_id, voucher_created_by, voucher_status,voucher_previous_status, created ,voucher_bill_number,no_of_booking,advance_amount,total_bill_amount,operator_bill_ids)VALUES ('$operator_id','$vendor_name','$beneficiary_name','$account_number','$bank_name','$bank_ifsc_code', '$service_type','$onlineportal_value','$reimbursement_value','$voucher_type','$payment_type',$vendor_bill_amount, $adjustment_amount,$tds,$gst,'$netamount','$remarks','$approval_file','$billdoc_file','$calculation_file','$booking_id','$admin_id','$voucher_status','$voucher_status', NOW() ,'$operator_bill_id','$no_of_booking','$advance_amount','$total_bill_amount','$operator_bill_id')";
                 }
            }else{
                $query_update = "UPDATE `vendor_payment_voucher` SET vendor_id='$operator_id' ,vendor_name='$vendor_name' ,beneficiary_name='$beneficiary_name' ,account_number='$account_number' ,bank_name='$bank_name' ,bank_ifsc_code='$bank_ifsc_code' , service_type='$service_type' ,online_portal_value='$onlineportal_value' , reimbursement_value='$reimbursement_value' , voucher_type='$voucher_type' , payment_type='$payment_type' , bill_amount= $vendor_bill_amount, adj_dedu_amount=$adjustment_amount , tds=$tds, gst=$gst , net_amount='$netamount' , remarks= '$remarks', approval_file= '$approval_file', billdoc_file='$billdoc_file' , calculation_file='$calculation_file' , booking_id='$booking_id' , voucher_created_by= '$admin_id', voucher_status='$previous_status',voucher_bill_number= '$bill_no',no_of_booking='$no_of_booking',advance_amount='$advance_amount',total_bill_amount='$total_bill_amount',operator_bill_ids='$operator_bill_id',remark_by_account_team='$remarks2' WHERE id = '$voucher_id'";
                $query = "INSERT INTO vendor_payment_voucher (vendor_id,vendor_name,beneficiary_name,account_number,bank_name,bank_ifsc_code, service_type,online_portal_value, reimbursement_value, voucher_type, payment_type, bill_amount, adj_dedu_amount, tds, gst, net_amount, remarks, approval_file, billdoc_file, calculation_file, booking_id, voucher_created_by, voucher_status,voucher_previous_status, created ,voucher_bill_number,no_of_booking,advance_amount,total_bill_amount,operator_bill_ids)VALUES ('$operator_id','$vendor_name','$beneficiary_name','$account_number','$bank_name','$bank_ifsc_code', '$service_type','$onlineportal_value','$reimbursement_value','$voucher_type','$payment_type',$vendor_bill_amount, $adjustment_amount,$tds,$gst,'$netamount','$remarks','$approval_file','$billdoc_file','$calculation_file','$booking_id','$admin_id','$voucher_status','$voucher_status', NOW() ,'$bill_no','$no_of_booking','$advance_amount','$total_bill_amount','$operator_bill_id');";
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
                         mysqli_query($this->db, "UPDATE bookings SET is_voucher_created='1',voucher_id = CASE WHEN voucher_id IS NULL OR voucher_id = '' THEN '$last_insert_id' ELSE CONCAT(voucher_id, ',', '$last_insert_id') END WHERE id = '$b_id'");
                        mysqli_query($this->db, "UPDATE bookings SET duty_slip_status = 5 WHERE is_voucher_created='1' AND id = '$b_id'");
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

            $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url' WHERE id = '$last_insert_id';";
            $mesg = mysqli_query($this->db, $query2);

            $voucher_approval_email = $this->get_all_voucher_approval_mail();
            //$voucher_payment_email = $this->get_all_voucher_payment_mail();
            $mail_body = $this->fill_table_details_of_voucher($voucher_data);
            $mail_subject = $voucher_data['id'] . " - Voucher Created Successfully";

            // $Success = sendSwiftMail(TAXIVAXI_VOUCHER_EMAILS, $mail_subject, $mail_body, '', '', $voucher_url);

            $success = array('success' => "1", 'message' => "Taxi Voucher $refrance_no Added Successfully!!!", 'error' => '');
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "01", 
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

        try {
            $query = "INSERT INTO vendor_payment_voucher_paid (voucher_id, date_of_payment, amount_payable, adj_dedu_amount, final_amount, tds, gst, remarks, payment_voucher, other_documents_1, other_documents_2, voucher_paid_by, paid_amount) VALUES ('$voucher_id', '$date_of_payment','$vendor_bill_amount', '$adjustment_amount','$final_amount_pay','$tds','$gst','$remarks','$payment_voucher','$other_documents_1','$other_documents_2','$admin_id', '$final_amount_pay_paid');";

            $mesg = mysqli_query($this->db, $query);
            $last_insert_id = mysqli_insert_id($this->db);

            if (floor($remaining_amount) <= 0) {
                // value in betwwen 0 and 1  THEN UPDATE TO PAID 
                $query21 = "UPDATE vendor_payment_voucher SET voucher_status = '2',"
                        . "voucher_paid_amount = voucher_paid_amount +$final_amount_pay_paid,"
                        . "voucher_remaining_amount= net_amount - (voucher_paid_amount+$tds),"
                        . "voucher_paid_by='$admin_id', payment_status_updated_date=NOW(), tds='$tds' "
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
                        . "voucher_paid_by='$admin_id', payment_status_updated_date=NOW() ,tds='$tds' "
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
                    mysqli_query($this->db,"UPDATE bookings SET op_advance_payment_status='6' WHERE id = '$b_id'");
                }
            }
            
            $voucher_details=array();
            $sq = mysqli_query($this->db,"SELECT v.voucher_reference_no,v.service_type,v.bill_amount,v.payment_type,o.operator_name,o.operator_email,o.operator_contact,GROUP_CONCAT(DISTINCT b.reference_no) `reference_no`,v.net_amount,v.advance_amount,v.adj_dedu_amount,v.tds,v.voucher_paid_amount,vp.payment_voucher,GROUP_CONCAT(DISTINCT osi.bill_number) `op_bill_number`,vp.paid_amount from vendor_payment_voucher `v` INNER JOIN operators `o` ON v.vendor_id = o.id INNER JOIN bookings `b` ON FIND_IN_SET(v.id,b.voucher_id) INNER JOIN vendor_payment_voucher_paid `vp` ON v.id=vp.voucher_id INNER JOIN operator_self_invoices `osi` ON b.id=osi.booking_id WHERE v.id='$voucher_id' limit 1");
            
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
            $operator_contact='8130374111';

            if($service_type == 'Taxi'){
                $mail_body = operatorPaymentAdviceSendEmail($voucher_details);
                if(empty($voucher_details['payment_voucher']))
                sendEmail("ankitg@taxivaxi.com", "Payment Advice", $mail_body, "corporate@taxivaxi.com");
                else
                sendSwiftMail_New("ankitg@taxivaxi.com", 'Payment Advice', $mail_body, 'corporate@taxivaxi.com', '', '', $voucher_details['payment_voucher']);
               
                if($voucher_details['payment_type']=='Bill Payment'){
                 $dynamicDataForBillPayment = [$voucher_details['voucher_reference_no'],$voucher_details['operator_bill_ids'],$voucher_details['booking_id'],$voucher_details['bill_amount'],
                 $voucher_details['advance_amount'],$voucher_details['adj_dedu_amount'],$voucher_details['tds'],$voucher_details['voucher_paid_amount']];

                     sendWhatsappMessageTaxivaxiWithHeader('payment_advice_bill', $dynamicDataForBillPayment, $voucher_details['payment_voucher'], '91'.$operator_contact,$voucher_details['voucher_reference_no']);
                  }
                
                if($voucher_details['payment_type']=='Advance Payment'){
                    $dynamicDataForAdvancePayment = [$voucher_details['voucher_reference_no'],$voucher_details['booking_id'],$voucher_details['net_amount']];

                    sendWhatsappMessageTaxivaxiWithHeader('payment_advice_advance', $dynamicDataForAdvancePayment, $voucher_details['payment_voucher'], '91'.$operator_contact,$voucher_details['voucher_reference_no']);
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
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status' WHERE id = '$voucher_id';";
        } elseif ($status == '1') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_approved_by='$admin_id', voucher_approved_reason='$reject_reason',approved_date=NOW()  WHERE id = '$voucher_id';";
        } elseif ($status == '12') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '123', voucher_account_approved_by='$admin_id', voucher_account_approved_reason='$reject_reason',voucher_account_approved_date=NOW(),voucher_approved_level2_by='$admin_id', voucher_approved_level2_reason='',voucher_approved_level2_date=NOW()  WHERE id = '$voucher_id';";
        // } elseif ($status == '123') {
        //     $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_approved_level2_by='$admin_id', voucher_approved_level2_reason='$reject_reason',voucher_approved_level2_date=NOW()  WHERE id = '$voucher_id';";
        } elseif ($status == '2') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_paid_by='$admin_id',payment_status_updated_date=NOW()  WHERE id = '$voucher_id';";
        } elseif ($status == '3') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_reject_by='$admin_id', voucher_reject_reason='$reject_reason', voucher_previous_status='$voucher_current_status', reject_doc_file_name='$reject_doc_file_name', voucher_reject_date=NOW()  WHERE id = '$voucher_id';";
        } elseif ($status == '7') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status' WHERE id = '$voucher_id';";
        } elseif ($status == '8') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status' WHERE id = '$voucher_id';";
        } else {
                      
            $sq=mysqli_query($this->db,"SELECT service_type,payment_type FROM `vendor_payment_voucher` WHERE `id` = '$voucher_id'");
            $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
            $service_type=$rlt['service_type'];
              
            $payment_type=$rlt['payment_type'];
            if($service_type == 'Taxi' && $payment_type =='1'){
  
                $sql=mysqli_query($this->db,"SELECT id FROM `bookings` WHERE FIND_IN_SET($voucher_id, `voucher_id`)");
                while($rltt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
                    $booking_id=$rltt['id'];
                    mysqli_query($this->db,"UPDATE operator_advance_payments set is_deleted='1' WHERE `booking_id` = $booking_id");
                }
            }

            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_delete_by='$admin_id',voucher_delete_date=NOW(), voucher_previous_status='$voucher_current_status', voucher_delete_reason='$reject_reason' WHERE id = '$voucher_id';";

            if($payment_type == '0'){ //Bill Payment
                mysqli_query($this->db,"UPDATE bookings SET is_voucher_created =0,voucher_undo_reason='$voucher_undo_reason',voucher_id = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', voucher_id, ','), ',$voucher_id,', ',')) WHERE FIND_IN_SET('$voucher_id', voucher_id)");
            }
            if($payment_type == '1'){  //Advance Payment
                mysqli_query($this->db,"UPDATE bookings SET is_advance_voucher_created=0,voucher_undo_reason='$voucher_undo_reason',voucher_id = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', voucher_id, ','), ',$voucher_id,', ',')) WHERE FIND_IN_SET('$voucher_id', voucher_id)");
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

//-----//


    private function getAllVouchers() {

        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        // $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))
            $type = 0;
// left join vendor_payment_voucher_paid `vp` ON v.id = vp.voucher_id 
// vp.payment_voucher
        $query = "select GROUP_CONCAT(DISTINCT osi.bill_number ORDER BY osi.bill_number) AS bill_numbers,osi.pickup_date,v.*,wbv.name as water_bottel_vendor_name,mv.name as meal_vendor_name,b.name as bus_vendor_name,"
                . "f.name as flight_vendor_name,t.name as train_vendor_name,h.hotel_name as hotel_vendor_name,op.operator_name, "
                . "v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , "
                . "tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , "
                . "tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` "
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
                . "left join hotels `h` ON v.vendor_id = h.id LEFT JOIN bookings bo ON FIND_IN_SET(v.id, bo.voucher_id) > 0
    LEFT JOIN operator_self_invoices `osi` ON osi.booking_id = bo.id where v.created > (DATE_SUB(NOW(), INTERVAL 6 MONTH)) AND "
                . "v.voucher_status ='$type' GROUP BY v.id order by v.id desc";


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
            $query = "select v.*,wbv.gst_id `water_bottle_vendor_gst_id`,wbv.name as water_bottel_vendor_name,mv.gst_id `meal_vendor_gst_id`, mv.name as meal_vendor_name,b.name as bus_vendor_name,f.name as flight_vendor_name,t.name as train_vendor_name,h.hotel_name as hotel_vendor_name,op.operator_name, op.gst_id `taxi_vendor_gst_id`, v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` ON v.voucher_approved_level2_by = tc.id left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id left join water_bottle_vendors `wbv` ON v.vendor_id = wbv.id left join meal_vendors `mv` ON v.vendor_id = mv.id left join bus_vendors `b` ON v.vendor_id = b.id left join flight_vendors `f` ON v.vendor_id = f.id left join train_vendors `t` ON v.vendor_id = t.id left join hotels `h` ON v.vendor_id = h.id where v.payment_type='1'";
        }else{
            $query = "select v.*,wbv.gst_id `water_bottle_vendor_gst_id`,wbv.name as water_bottel_vendor_name,mv.gst_id `meal_vendor_gst_id`, mv.name as meal_vendor_name,b.name as bus_vendor_name,f.name as flight_vendor_name,t.name as train_vendor_name,h.hotel_name as hotel_vendor_name,op.operator_name, op.gst_id `taxi_vendor_gst_id`, v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` ON v.voucher_approved_level2_by = tc.id left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id left join water_bottle_vendors `wbv` ON v.vendor_id = wbv.id left join meal_vendors `mv` ON v.vendor_id = mv.id left join bus_vendors `b` ON v.vendor_id = b.id left join flight_vendors `f` ON v.vendor_id = f.id left join train_vendors `t` ON v.vendor_id = t.id left join hotels `h` ON v.vendor_id = h.id where 1";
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
                $query .= " AND v.voucher_status = '$download_status'";
        }

        $query .= " ORDER BY v.id";

        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rlt2['Voucher ID'] = $rlt['voucher_reference_no'];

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

            if (!empty($rlt['voucher_account_approved_date']))
                $rlt2['Account Approve Date & Time '] = date('Y-m-d', strtotime($rlt['voucher_account_approved_date']));
            else
                $rlt2['Account Approve Date & Time'] = "N/A";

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

            if (!empty($rlt['voucher_delete_date']))
                $rlt2['Voucher Deleted Date & Time'] = date('Y-m-d', strtotime($rlt['voucher_delete_date']));
            else
                $rlt2['Voucher Deleted Date & Time'] = "N/A";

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

        $arr = explode(",", $voucher_bill_number);
        $bill_number = "'" . implode("', '", $arr) . "'";

        $query = "SELECT b.reference_no, os.bill_number FROM `operator_self_invoices` `os` inner join bookings `b` on b.id = os.booking_id WHERE b.operator_id = '$voucher_vendor_id' and os.bill_number IN ($bill_number)";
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
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status' WHERE id = '$voucher_id';";
        } elseif ($status == '8') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status',op_level1_comment='$reject_reason' WHERE id = '$voucher_id';";
        } elseif ($status == '1') {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status',op_level2_comment='$reject_reason' WHERE id = '$voucher_id';";
        } else {
            $query = "UPDATE vendor_payment_voucher SET voucher_status = '$status', voucher_previous_status='$voucher_current_status',op_level2_comment='$reject_reason' WHERE id = '$voucher_id';";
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
                    $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url' WHERE id = '$voucher_id';";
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
                    $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url' WHERE id = '$voucher_id';";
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

        $query = "UPDATE vendor_payment_voucher SET bill_amount = '$bill_amount', adj_dedu_amount = '$adj_dedu_amount', gst = '$gst',tds = '$tds',net_amount = '$net_amount' WHERE id = '$voucher_id'";

        try {

            if (mysqli_query($this->db, $query)) {

                $query222 = mysqli_query($this->db, "SELECT * from vendor_payment_voucher WHERE id = '$voucher_id'");
                if (mysqli_num_rows($query222) > 0) {
                    $voucher_data = mysqli_fetch_array($query222, MYSQLI_ASSOC);
                }
                $html = $this->createVoucherPdfHTML($voucher_data);
                $voucher_url = $this->createVoucherSlipPDF($voucher_data, $html);
                $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url' WHERE id = '$voucher_id';";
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
        $query = "select v.*,op.operator_name, "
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
            $expected_operator_id = null;

            $bill_no = '';
            $adjustment_amount = 0;
            $tds = 0;
            $gst = 0;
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
            $vendor_bill_amount = $this->_request['netamount'];
            $netamount=0;
            $booking_ids_array = array();
            $advance_payment_doc = $this->_request['advance_payment_doc'];

            foreach($data_array as $data){
                $sql=mysqli_query($this->db,"SELECT id,operator_id from bookings where reference_no='" . $data[0] . "'");
                
                if(mysqli_num_rows($sql)>0){
                       
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                   
                    if($expected_operator_id == null)
                    $expected_operator_id = $rlt['operator_id'];

                    if($rlt['operator_id']>0){
                    $booking_id=$rlt['id'];
                    if($expected_operator_id != $rlt['operator_id']){
                        $response = array('success' => "0", 'error' => "Operator not same for booking IDs.");
                        $this->response($this->json($response), 200);
                    }else{
                        $netamount += $data[1];
                        $booking_ids_array[]= $data[0];
                        mysqli_query($this->db,"UPDATE bookings SET op_advance_payment_status = '1',is_advance_voucher_created='1' WHERE reference_no = ' $data[0]'");
                        mysqli_query($this->db,"INSERT INTO operator_advance_payments(booking_id,booking_type,payment_amount,payment_date,user_id,comment) VALUES($booking_id,'1','" . $data[1] . "',NOW(),$admin_id,'" . $data[2] . "')");
                    }
                    }else{
                        $op_not_assign_bookings[] = $data[0];
                        $response = array('success' => "0", 'error' => "Operator not assigned for the following booking(s): " . implode(", ", $op_not_assign_bookings));
                        $this->response($this->json($response), 200);
                    }
                }else{
                    $failed_bookings[] = $data[0];
                    $response = array('success' => "0", 'error' => "Data not available for the following booking(s): " . implode(", ", $failed_bookings));
                    $this->response($this->json($response), 200);
                }
            }
            $booking_ids_string = implode(', ', $booking_ids_array);
            $query = "INSERT INTO vendor_payment_voucher (vendor_id,vendor_name,beneficiary_name,account_number,bank_name,bank_ifsc_code, service_type,online_portal_value, reimbursement_value, voucher_type, payment_type, bill_amount, adj_dedu_amount, tds, gst, net_amount, remarks, approval_file, billdoc_file, calculation_file, booking_id, voucher_created_by, voucher_status,voucher_previous_status, created ,voucher_bill_number,advance_payment_doc)VALUES ('$operator_id','$vendor_name','$beneficiary_name','$account_number','$bank_name','$bank_ifsc_code', '$service_type','$onlineportal_value','$reimbursement_value','$voucher_type','$payment_type','$vendor_bill_amount', '$adjustment_amount','$tds',$gst,'$netamount','$booking_ids_string','','','','$booking_id','$admin_id','$voucher_status','$voucher_status', NOW() ,'$bill_no','$advance_payment_doc');";

            $check_voucher_bill_exist_or_not = "SELECT id FROM vendor_payment_voucher WHERE service_type = '$service_type' and vendor_id= '$operator_id' and voucher_bill_number='$bill_no'";
            $result = mysqli_query($this->db, $check_voucher_bill_exist_or_not);
        
            if (!empty($bill_no)) {
                if (mysqli_num_rows($result) == 0) {
                    $mesg = mysqli_query($this->db, $query);
                    $last_insert_id = mysqli_insert_id($this->db);
                   
                //     if ($this->_request['voucher_type'] == '0') 
                //     mysqli_query($this->db,"UPDATE vendor_payment_voucher SET voucher_status = '1',approved_date=NOW(),voucher_approved_by='$admin_id' WHERE id = '$last_insert_id'");

                } else {
                    $success = array('success' => "0", 'message' => "Voucher Already Present..!!!", 'error' => $check_voucher_bill_exist_or_not);
                    $this->response($this->json($success), 200);
                }
            } else {

                $mesg = mysqli_query($this->db, $query);
                $last_insert_id = mysqli_insert_id($this->db);
                
                foreach($booking_ids_array as $booking_ids){
                    mysqli_query($this->db, "UPDATE bookings SET is_advance_voucher_created='1',voucher_id = CASE WHEN voucher_id IS NULL OR voucher_id = '' THEN '$last_insert_id' ELSE CONCAT(voucher_id, ',', '$last_insert_id') END WHERE reference_no = '$booking_ids'");
                }
                
                // if ($this->_request['voucher_type'] == '0') 
                //     mysqli_query($this->db,"UPDATE vendor_payment_voucher SET voucher_status = '1',approved_date=NOW(),voucher_approved_by='$admin_id' WHERE id = '$last_insert_id'");
                if (mysqli_error($this->db)) {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }

            $refrance_no = strtoupper('VCH-' . $service_type . '-' . $last_insert_id);

            $update_refrance_no = "UPDATE vendor_payment_voucher SET voucher_reference_no= '$refrance_no' WHERE id= '$last_insert_id'";
            $mesg = mysqli_query($this->db, $update_refrance_no);

            $query222 = mysqli_query($this->db, "SELECT * from vendor_payment_voucher WHERE id = '$last_insert_id'");
            if (mysqli_num_rows($query222) > 0) {
                $voucher_data = mysqli_fetch_array($query222, MYSQLI_ASSOC);
            }

            $query2 = "UPDATE vendor_payment_voucher SET voucher_create_file = '$voucher_url' WHERE id = '$last_insert_id';";
            $mesg = mysqli_query($this->db, $query2);

            $success = array('success' => "1", 'message' => "Taxi Voucher Added Successfully!!!", 'error' => '');
            $this->response($this->json($success), 200);
            
        }catch(Exception $e){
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
                    mysqli_query($this->db,"UPDATE bookings SET is_voucher_created =0,voucher_undo_reason='$voucher_undo_reason',voucher_id = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', voucher_id, ','), ',$voucher_id,', ',')) WHERE FIND_IN_SET('$voucher_id', voucher_id)");
                }
                if($payment_type == '1'){  //Advance Payment
                    mysqli_query($this->db,"UPDATE bookings SET is_advance_voucher_created=0,voucher_undo_reason='$voucher_undo_reason',voucher_id = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', voucher_id, ','), ',$voucher_id,', ',')) WHERE FIND_IN_SET('$voucher_id', voucher_id)");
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

                $sql=mysqli_query($this->db, "SELECT b.reference_no,oap.payment_amount FROM bookings `b` INNER JOIN operator_advance_payments `oap` ON b.id=oap.booking_id WHERE b.id='$b_id'");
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
            'Operator Package',' Base Package Charge',' Extra Kms Charge',' Extra Hour Charge','Driver Allowance','Fuel Allowance','Others','Total','Tax','Grand Total','Comments Level 2','Adjustment Level 2']);
            $sr_no=1;
            foreach($final_booking_ids as $booking_id){
                $b_id = preg_replace('/[a-zA-Z]+/', '', $booking_id);

                $sql=mysqli_query($this->db, "SELECT b.reference_no,osi.pickup_date,osi.pickup_time,osi.drop_date,osi.drop_time,osi.start_km,osi.end_km,osi.bill_number,osi.operator_bill_date,
                osi.package_name,o.operator_name,tt.name `taxi_type_name`,aoi.base_rate,aoi.extra_hour_charge,aoi.extra_kms_charge,aoi.driver,aoi.fuel_charges,aoi.extras,aoi.total_ex_tax,aoi.tax,aoi.final_bill_amount,osi.comment_level_2,aoi.adjustment,c.name `city`,i.extras `client_extras` FROM bookings `b` INNER JOIN operator_self_invoices `osi` ON b.id=osi.booking_id INNER JOIN operators `o` ON b.operator_id=o.id INNER JOIN taxi_types `tt` ON b.taxi_type_id=tt.id INNER JOIN approve_operator_invoice_details `aoi` ON b.id=aoi.booking_id INNER JOIN cities `c` on b.city_id=c.id INNER JOIN invoice `i` ON b.invoice_id=i.id WHERE b.id='$b_id'");
               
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
}

// Initiiate Library
$api = new PaymentVoucher;
$api->processApi();
?>