<?php
ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);

require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");

define("BASE_URL_IMG","https://corporate.taxivaxi.com/images/");
define("BASE_URL","https://corporate.taxivaxi.com/");

class API extends REST
{
    public $data = "";
    private $db = NULL;

    public function __construct()
    {
        parent::__construct();             // Init parent constructor
        $this->dbConnect();                // Database connection
    }

    public function __destruct()
    {
        $this->dbClose();
    }

    private function dbConnect()
    {
        $this->db = mysqli_connect(DB_SERVER,DB_USER,DB_PASSWORD);
        if($this->db)
            mysqli_select_db($this->db,DB);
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
            $this->response('',404);
    }

    //----------------------------------Portal Management APIs------------------------------//

 
    private function allportals()
    {
          $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try
        {
          $query = "SELECT p.*, pw.wallet_balance 
                  FROM portals AS p 
                  LEFT JOIN portal_wallets AS pw 
                  ON p.id = pw.portal_id 
                  WHERE p.is_bus = 1 
                     OR p.is_train = 1 
                     OR p.is_hotel = 1 
                     OR p.is_flight = 1
                  ORDER BY pw.wallet_balance DESC";

            $sql = mysqli_query($this->db, $query);

            if(mysqli_num_rows($sql) > 0)
            {
                $portals = array();
                while($row = mysqli_fetch_assoc($sql))
                {
                    $portals[] = $row;
                }

                $result = array('access_token'=> $token_id, 'Portals' => $portals);
                $success = array('success' => "1","error" => "","response"=> $result);
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array('success'=> "0",'error'  => 'No Portal Found');
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e){
            $response = array('success'=> "0",'error'  => $e->getMessage());
            $this->response($this->json($response),200);
        }
    }
    
    private function getInActivePortals()
{
    $token_id = $this->_request['access_token'];
    $auth_id  = $this->checkTaxivaxiAdmin($token_id);

    try {

        $query = "SELECT p.*, pw.wallet_balance 
                  FROM portals AS p 
                  LEFT JOIN portal_wallets AS pw 
                  ON p.id = pw.portal_id 
                  WHERE p.is_bus = 0 
                  AND p.is_train = 0 
                  AND p.is_hotel = 0 
                  AND p.is_flight = 0
                  ORDER BY pw.wallet_balance DESC";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {

            $portals = array();
            while ($row = mysqli_fetch_assoc($sql)) {
                $portals[] = $row;
            }

            $result = array(
                'access_token' => $token_id,
                'Portals'      => $portals
            );

            $success = array(
                'success'  => "1",
                'error'    => "",
                'response' => $result
            );

            $this->response($this->json($success), 200);

        } else {
            $this->response($this->json([
                'success' => "0",
                'error'   => "No Inactive Portals Found"
            ]), 200);
        }

    } catch(Exception $e){
        $this->response($this->json([
            'success'=> "0",
            'error'  => $e->getMessage()
        ]),200);
    }
}




private function addportal() 
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
    }

    $request  = $this->_request;
    $token_id = isset($request['access_token']) ? $request['access_token'] : '';
    $admin_id = $this->checkTaxivaxiAdmin($token_id);

    // Inputs
    $portal_name   = isset($request['portal_name']) ? trim($request['portal_name']) : '';
    $username      = isset($request['username']) ? trim($request['username']) : '';
    $password      = isset($request['password']) ? trim($request['password']) : '';
    $is_agent      = isset($request['is_agent']) ? intval($request['is_agent']) : 0;
    $is_registered = isset($request['is_registered']) ? intval($request['is_registered']) : 0;
    $gst_id        = isset($request['gst_id']) ? trim($request['gst_id']) : '';
    $amount        = isset($request['amount']) ? floatval($request['amount']) : 0;
    $is_default    = isset($request['is_default']) ? intval($request['is_default']) : 0;

    $beneficiary_name       = isset($request['beneficiary_name']) ? trim($request['beneficiary_name']) : '';
    $beneficiary_account_no = isset($request['beneficiary_account_no']) ? trim($request['beneficiary_account_no']) : '';
    $bank_name              = isset($request['bank_name']) ? trim($request['bank_name']) : '';
    $ifsc_code              = isset($request['ifsc_code']) ? trim($request['ifsc_code']) : '';
    $document_name          = isset($request['document']) ? trim($request['document']) : '';
    $service_types          = isset($request['service_type']) ? $request['service_type'] : [];

     $taxivaxi_user = isset($request['taxivaxi_user']) ? intval($request['taxivaxi_user']) : 0;
    $min_balance   = isset($request['min_balance']) ? floatval($request['min_balance']) : 0;

    if (empty($portal_name) || empty($username) || empty($password) || empty($service_types)) {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Missing required parameters or no service selected"
        ]), 200);
    }

    $debug = [];

    try {
        $portal_name_esc = mysqli_real_escape_string($this->db, $portal_name);
        $username_esc    = mysqli_real_escape_string($this->db, $username);
        $password_esc    = mysqli_real_escape_string($this->db, $password);
        $gst_id_esc      = mysqli_real_escape_string($this->db, $gst_id);

        
        $checkDuplicate = mysqli_query($this->db, "
            SELECT id FROM portals 
            WHERE name = '$portal_name_esc' 
            LIMIT 1
        ");

        if (mysqli_num_rows($checkDuplicate) > 0) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Portal name  already exists. Please use a different one."
            ]), 200);
        }

      
        $is_bus    = in_array(4, $service_types) ? 1 : 0;
        $is_train  = in_array(5, $service_types) ? 1 : 0;
        $is_hotel  = in_array(6, $service_types) ? 1 : 0;
        $is_flight = in_array(7, $service_types) ? 1 : 0;

        // Insert portal
        // Insert portal with beneficiary details
$insertPortal = "
    INSERT INTO portals 
    (name, username, password, is_agent, is_registered, gst_id, is_default, 
     is_bus, is_train, is_hotel, is_flight, beneficiary_name, beneficiary_account_no, bank_name, ifsc_code, responsible_user, min_balance, created_at)
    VALUES 
    ('$portal_name_esc', '$username_esc', '$password_esc', '$is_agent', '$is_registered', '$gst_id_esc', '$is_default',
     '$is_bus', '$is_train', '$is_hotel', '$is_flight',
     '".mysqli_real_escape_string($this->db, $beneficiary_name)."',
     '".mysqli_real_escape_string($this->db, $beneficiary_account_no)."',
     '".mysqli_real_escape_string($this->db, $bank_name)."',
     '".mysqli_real_escape_string($this->db, $ifsc_code)."',
      '$taxivaxi_user', '$min_balance',
     NOW())
";

        mysqli_query($this->db, $insertPortal);
        $portal_id = mysqli_insert_id($this->db);
        $debug[] = "Portal inserted successfully (ID: $portal_id)";

        // Insert wallet
        $insertWallet = "
            INSERT INTO portal_wallets (portal_id, wallet_balance, created_by, created_at)
            VALUES ('$portal_id', '$amount', '$admin_id', NOW())
        ";
        mysqli_query($this->db, $insertWallet);
        $debug[] = "Wallet inserted";

        // Insert initial transaction
        $insertPassbook = "
            INSERT INTO wallet_passbook (
                portal_id, transaction_type, amount,
                balance_before, balance_after, remarks, created_by, created_at, receipt
            ) VALUES (
                '$portal_id', 'credit', '$amount',
                '0.00', '$amount', 'Initial Wallet', '$admin_id', NOW(),
                '".mysqli_real_escape_string($this->db, $document_name)."'
            )
        ";
        mysqli_query($this->db, $insertPassbook);
        $debug[] = "Passbook inserted";

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => [
                'message' => "Portal Added Successfully",
                'debug'   => $debug
            ]
        ]), 200);

    } catch (Exception $e) {
        $debug[] = "Exception: " . $e->getMessage();
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage(),
            'debug'   => $debug
        ]), 200);
    }
}

private function editportal() 
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
    }

    $request  = $this->_request;
    $portal_id = isset($request['portal_id']) ? intval($request['portal_id']) : 0;

    if ($portal_id <= 0) {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Invalid Portal ID"
        ]), 200);
    }

    $portal_name           = isset($request['portal_name']) ? trim($request['portal_name']) : '';
    $username              = isset($request['username']) ? trim($request['username']) : '';

    $is_default            = isset($request['is_default']) ? intval($request['is_default']) : 0;
    $is_agent              = isset($request['is_agent']) ? intval($request['is_agent']) : 0;
    $is_registered         = isset($request['is_registered']) ? intval($request['is_registered']) : 0;
    $gst_id                = isset($request['gst_id']) ? trim($request['gst_id']) : '';
    $service_types         = isset($request['service_type']) ? $request['service_type'] : [];


    $beneficiary_name       = isset($request['beneficiary_name']) ? trim($request['beneficiary_name']) : '';
    $beneficiary_account_no = isset($request['beneficiary_account_no']) ? trim($request['beneficiary_account_no']) : '';
    $bank_name              = isset($request['bank_name']) ? trim($request['bank_name']) : '';
    $ifsc_code              = isset($request['ifsc_code']) ? trim($request['ifsc_code']) : '';

        $taxivaxi_user          = trim($request['taxivaxi_user'] ?? '');
    $min_balance            = trim($request['min_balance'] ?? '0');

    $debug = [];

    try {
     
        $portal_name_esc       = mysqli_real_escape_string($this->db, $portal_name);
        $username_esc          = mysqli_real_escape_string($this->db, $username);
  
        $gst_id_esc            = mysqli_real_escape_string($this->db, $gst_id);
        $beneficiary_name_esc  = mysqli_real_escape_string($this->db, $beneficiary_name);
        $beneficiary_acc_esc   = mysqli_real_escape_string($this->db, $beneficiary_account_no);
        $bank_name_esc         = mysqli_real_escape_string($this->db, $bank_name);
        $ifsc_code_esc         = mysqli_real_escape_string($this->db, $ifsc_code);

           $taxivaxi_user_esc     = mysqli_real_escape_string($this->db, $taxivaxi_user);
        $min_balance_esc       = mysqli_real_escape_string($this->db, $min_balance);

    
        $is_bus    = in_array(4, $service_types) ? 1 : 0;
        $is_train  = in_array(5, $service_types) ? 1 : 0;
        $is_hotel  = in_array(6, $service_types) ? 1 : 0;
        $is_flight = in_array(7, $service_types) ? 1 : 0;

       
        $updatePortal = "
            UPDATE portals SET
                name                  = '$portal_name_esc',
                username              = '$username_esc',
             
                is_default            = '$is_default',
                is_agent              = '$is_agent',
                is_registered         = '$is_registered',
                gst_id                = '$gst_id_esc',
                is_bus                = '$is_bus',
                is_train              = '$is_train',
                is_hotel              = '$is_hotel',
                is_flight             = '$is_flight',
                beneficiary_name       = '$beneficiary_name_esc',
                beneficiary_account_no = '$beneficiary_acc_esc',
                bank_name              = '$bank_name_esc',
                ifsc_code              = '$ifsc_code_esc',
                  responsible_user       = '$taxivaxi_user_esc',
                min_balance            = '$min_balance_esc',
                modified_at           = NOW()
            WHERE id = '$portal_id'
        ";

        if (mysqli_query($this->db, $updatePortal)) {
            $debug[] = "Portal updated successfully (ID: $portal_id)";
            $this->response($this->json([
                'success'  => "1",
                'error'    => "",
                'response' => [
                    'message' => "Portal Updated Successfully",
                    'debug'   => $debug
                ]
            ]), 200);
        } else {
            $debug[] = "Update failed: " . mysqli_error($this->db);
            $this->response($this->json([
                'success' => "0",
                'error'   => "Failed to update portal",
                'debug'   => $debug
            ]), 200);
        }

    } catch (Exception $e) {
        $debug[] = "Exception: " . $e->getMessage();
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage(),
            'debug'   => $debug
        ]), 200);
    }
}

private function sendMailToLowBalancePortals()
{
    try {
 
        $query = "
        SELECT 
                pw.wallet_balance,
                p.id AS portal_id,
                p.name AS portal_name,
                p.min_balance,
                p.responsible_user,
                ta.email AS responsible_email,
                ta.username
            FROM portal_wallets AS pw
            LEFT JOIN portals AS p ON pw.portal_id = p.id
            LEFT JOIN taxivaxi_admins AS ta ON ta.id = p.responsible_user
            WHERE pw.wallet_balance < p.min_balance
        ";

        $sql = mysqli_query($this->db, $query);

        if (!$sql) {
            throw new Exception('Database Error: ' . mysqli_error($this->db));
        }

        if (mysqli_num_rows($sql) > 0) {
            while ($portal = mysqli_fetch_assoc($sql)) {

                $mail_body = sendLowBalanceNotificationEmail($portal);

              
                $recipient_email = !empty($portal['responsible_email'])
                    ? $portal['responsible_email']
                    : ''; // fallback email

               //$subject = "Low Portal Wallet Balance Alert – " . htmlspecialchars($portal['portal_name']);

                $mail_sent =  sendEmailforaccountdetail(
                    $recipient_email,
                    "Low Portal Wallet Balance Alert  " . '',
                    $mail_body
                );
            }

            $this->response($this->json([
                'success' => "1",
                'error' => "",
                'message' => "Notifications sent successfully."
            ]), 200);

        } else {
            $this->response($this->json([
                'success'=> "0",
                'error'  => 'No portals with low balance found.'
            ]), 200);
        }

    } catch(Exception $e) {
        $this->response($this->json([
            'success'=> "0",
            'error'  => $e->getMessage()
        ]), 200);
    }
}

private function allportalswithwallet()
    {
          $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try
        {
            $query = "SELECT 
    pw.*, 
    bp.name AS portal_name, 
    st.service_name
FROM portal_wallets AS pw
LEFT JOIN bus_booking_portals AS bp ON pw.portal_id = bp.id
LEFT JOIN service_types AS st ON pw.service_id = st.id   WHERE pw.service_id = '4'
ORDER BY pw.id DESC";
            $sql = mysqli_query($this->db, $query);

            if(mysqli_num_rows($sql) > 0)
            {
                $portals = array();
                while($row = mysqli_fetch_assoc($sql))
                {
                    $portals[] = $row;
                }

                $result = array('access_token'=> $token_id, 'Portals' => $portals);
                $success = array('success' => "1","error" => "","response"=> $result);
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array('success'=> "0",'error'  => 'No Portal Found');
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e){
            $response = array('success'=> "0",'error'  => $e->getMessage());
            $this->response($this->json($response),200);
        }
    }



       private function TrainBookingPortalswithwallet()
{
    $token_id = $this->_request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);
    try {
        $query = "SELECT 
            pw.*, 
            tbp.name AS portal_name, 
            st.service_name
        FROM portal_wallets AS pw
        LEFT JOIN  train_booking_portals  AS tbp ON pw.portal_id = tbp.id
        LEFT JOIN service_types AS st ON pw.service_id = st.id
        WHERE pw.service_id = '5'
        ORDER BY pw.id DESC";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $portals = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $portals[] = $row;
            }
            $result = ['access_token'=> $token_id, 'Portals' => $portals];
            $success = ['success' => "1", "error" => "", "response" => $result];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success'=> "0", 'error'  => 'No Portal Found'];
            $this->response($this->json($response), 200);
        }
    } catch (Exception $e) {
        $response = ['success'=> "0", 'error'  => $e->getMessage()];
        $this->response($this->json($response), 200);
    }
}



   private function AllHotelBookingPortalswithwallet()
{
    $token_id = $this->_request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);
    try {
        $query = "SELECT 
            pw.*, 
            hbp.name AS portal_name, 
            st.service_name
        FROM portal_wallets AS pw
        LEFT JOIN hotel_booking_portals AS hbp ON pw.portal_id = hbp.id
        LEFT JOIN service_types AS st ON pw.service_id = st.id
        WHERE pw.service_id = '6'
        ORDER BY pw.id DESC";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $portals = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $portals[] = $row;
            }
            $result = ['access_token'=> $token_id, 'Portals' => $portals];
            $success = ['success' => "1", "error" => "", "response" => $result];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success'=> "0", 'error'  => 'No Portal Found'];
            $this->response($this->json($response), 200);
        }
    } catch (Exception $e) {
        $response = ['success'=> "0", 'error'  => $e->getMessage()];
        $this->response($this->json($response), 200);
    }
}


   private function AllFlightBookingPortalswithwallet()
{
    $token_id = $this->_request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);
    try {
        $query = "SELECT 
            pw.*, 
            fbp.name AS portal_name, 
            st.service_name
        FROM portal_wallets AS pw
        LEFT JOIN flight_booking_portals AS fbp ON pw.portal_id = fbp.id
        LEFT JOIN service_types AS st ON pw.service_id = st.id
        WHERE pw.service_id = '7'
        ORDER BY pw.id DESC";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $portals = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $portals[] = $row;
            }
            $result = ['access_token'=> $token_id, 'Portals' => $portals];
            $success = ['success' => "1", "error" => "", "response" => $result];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success'=> "0", 'error'  => 'No Portal Found'];
            $this->response($this->json($response), 200);
        }
    } catch (Exception $e) {
        $response = ['success'=> "0", 'error'  => $e->getMessage()];
        $this->response($this->json($response), 200);
    }
}

	private function addPortalWalletBalance() 
    {
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
    }

    $request  = $this->_request;
    $token_id = isset($request['access_token']) ? $request['access_token'] : '';
    $admin_id = $this->checkTaxivaxiAdmin($token_id);

    $portal_id   = isset($request['portal_id']) ? intval($request['portal_id']) : 0;
    $amount      = isset($request['amount']) ? floatval($request['amount']) : 0;
    $document_name = isset($request['document']) ? trim($request['document']) : '';

    $transaction_referance_no = isset($request['transaction_referance_no']) 
        ? trim($request['transaction_referance_no']) : '';

    $payment_date = isset($request['payment_date']) ? $request['payment_date'] : NULL;

    $wallet_option = isset($request['wallet_option']) ? trim($request['wallet_option']) : '';
    $other_comment = isset($request['other_comment']) ? trim($request['other_comment']) : '';

    // OPTIONAL
    $transaction_type = isset($request['transaction_type']) ? trim($request['transaction_type']) : '';

    if (!$portal_id || !$amount) {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Missing required parameters"
        ]), 200);
    }

    try {

        $checkSql = "SELECT wallet_balance FROM portal_wallets WHERE portal_id='$portal_id' LIMIT 1";
        $res = mysqli_query($this->db, $checkSql);
        $existing_balance = 0;

        $remark = 'Wallet Top-up';

            if ($wallet_option == 'adjustment_amount') {
                $remark = 'Adjustment Amount';
            }

        if (mysqli_num_rows($res) > 0) {

            $row = mysqli_fetch_assoc($res);
            $existing_balance = floatval($row['wallet_balance']);

           
            $new_balance = $existing_balance + $amount;
            $final_transaction_type = 'credit';

           
            if ($wallet_option == 'adjustment_amount') {

                if ($transaction_type == 'debit') {
                    $new_balance = $existing_balance - $amount;
                    $final_transaction_type = 'debit';
                } else {
                    $new_balance = $existing_balance + $amount;
                    $final_transaction_type = 'credit';
                }
            }

            $updateSql = "UPDATE portal_wallets 
                          SET 
                              wallet_balance = '$new_balance',
                              modified_by = '$admin_id',
                              modified_at = NOW()
                          WHERE portal_id = '$portal_id'";

            if (!mysqli_query($this->db, $updateSql)) {
                throw new Exception("Wallet Update Error: " . mysqli_error($this->db));
            }

        } else {

            // DEFAULT
            $new_balance = $amount;
            $final_transaction_type = 'credit';

            // ONLY IF ADJUSTMENT
            if ($wallet_option == 'adjustment_amount') {

                if ($transaction_type == 'debit') {
                    $new_balance = -$amount;
                    $final_transaction_type = 'debit';
                } else {
                    $new_balance = $amount;
                    $final_transaction_type = 'credit';
                }
            }

            $insertWallet = "INSERT INTO portal_wallets 
                            (portal_id, wallet_balance, created_by, created_at)
                             VALUES 
                            ('$portal_id', '$new_balance', '$admin_id', NOW())";

            if (!mysqli_query($this->db, $insertWallet)) {
                throw new Exception("Wallet Insert Error: " . mysqli_error($this->db));
            }
        }

        //  PASSBOOK (FINAL TYPE)
        $insertPassbook = "
            INSERT INTO wallet_passbook (
                portal_id,
                transaction_type,
                amount,
                balance_before,
                balance_after,
                remarks,
                wallet_option,
                other_comment,
                transaction_referance_no,
                payment_date,
                receipt,
                created_by,
                created_at
            ) VALUES (
                '$portal_id',
                '$final_transaction_type',
                '$amount',
                '$existing_balance',
                '$new_balance',
                '$remark',
                '$wallet_option',
                '$other_comment',
                '$transaction_referance_no',
                '$payment_date',
                '$document_name',
                '$admin_id',
                NOW()
            )
        ";

        if (!mysqli_query($this->db, $insertPassbook)) {
            throw new Exception("Passbook Insert Error: " . mysqli_error($this->db));
        }

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => "Wallet balance updated successfully"
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 200);
    }
}

   private function gettransactionhistoryportalwise()
    {
          $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

    
        $portal_id = $this->_request['portal_id'];
        try
        {
            $query = "SELECT
            wp.id,
            wp.portal_id,
            p.name AS portal_name,
            wp.transaction_type,
            wp.amount,
            wp.balance_before,
            wp.balance_after,
            wp.transaction_date,
            wp.remarks,
            p.beneficiary_name,
            p.beneficiary_account_no,
            p.bank_name,
            p.ifsc_code,
            wp.receipt,
            ta.username AS created_by_username,
            wp.booking_id,
            wp.payment_date,
                wp.wallet_option,
                wp.other_comment
            FROM wallet_passbook AS wp
            LEFT JOIN portals AS p ON wp.portal_id = p.id
            LEFT JOIN taxivaxi_admins AS ta ON wp.created_by = ta.id
            WHERE wp.portal_id=$portal_id AND wp.amount != 0
            ORDER BY wp.id DESC
            LIMIT 10";


            $sql = mysqli_query($this->db, $query);

            if(mysqli_num_rows($sql) > 0)
            {
                $transaction_history = array();
                while($row = mysqli_fetch_assoc($sql))
                {
                    $transaction_history[] = $row;
                }

                $result = array('access_token'=> $token_id, 'transaction_history' => $transaction_history);
                $success = array('success' => "1","error" => "","response"=> $result);
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array('success'=> "0",'error'  => 'No Portal Found');
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e){
            $response = array('success'=> "0",'error'  => $e->getMessage());
            $this->response($this->json($response),200);
        }
    }

    private function getTransactionHistoryPortalWiseAll()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
        $portal_id = $this->_request['portal_id'];
    
        try
        {
            $portalQuery = "SELECT is_flight, is_train FROM portals WHERE id = $portal_id LIMIT 1";
            $portalSql = mysqli_query($this->db, $portalQuery);
            $portalRow = mysqli_fetch_assoc($portalSql);
    
            $is_flight = ($portalRow && $portalRow['is_flight'] == 1) ? true : false;
            $is_train  = ($portalRow && $portalRow['is_train'] == 1) ? true : false;
    
            $show_pnr = ($is_flight || $is_train) ? true : false;
    
            $query = "SELECT
                wp.id,
                wp.portal_id,
                p.name AS portal_name,
                wp.transaction_type,
                wp.amount,
                wp.balance_before,
                wp.balance_after,
                wp.transaction_date,
                wp.remarks,
                p.beneficiary_name,
                p.beneficiary_account_no,
                p.bank_name,
                p.ifsc_code,
                wp.receipt,
                ta.username AS created_by_username,
                wp.payment_date,
                wp.wallet_option,
                wp.other_comment,
                wp.booking_id,
                COALESCE(fb.pnr_number, tb.pnr_number) AS pnr_number
                FROM wallet_passbook AS wp
                LEFT JOIN portals AS p ON wp.portal_id = p.id
                LEFT JOIN taxivaxi_admins AS ta ON wp.created_by = ta.id
                LEFT JOIN flight_bookings AS fb ON wp.booking_id = fb.reference_no
                LEFT JOIN train_bookings AS tb ON wp.booking_id = tb.reference_no
                WHERE wp.portal_id=$portal_id AND wp.amount != 0
                ORDER BY wp.id DESC";
    
            $sql = mysqli_query($this->db, $query);
    
            if(mysqli_num_rows($sql) > 0)
            {
                $transaction_history = array();
    
                while($row = mysqli_fetch_assoc($sql))
                {
                    $transaction_history[] = $row;
                }
    
                $result = array(
                    'access_token'=> $token_id,
                    'transaction_history' => $transaction_history,
                    'is_flight' => $is_flight,
                    'is_train' => $is_train,
                    'show_pnr' => $show_pnr
                );
    
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
                );
    
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array(
                    'success'=> "0",
                    'error'  => 'No Portal Found'
                );
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e)
        {
            $response = array(
                'success'=> "0",
                'error'  => $e->getMessage()
            );
            $this->response($this->json($response),200);
        }
    }
    
    private function getTransactionHistoryDateWise()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
        $portal_id = intval($this->_request['portal_id']);
        $from_date = isset($this->_request['from_date']) ? $this->_request['from_date'] : null;
        $to_date = isset($this->_request['to_date']) ? $this->_request['to_date'] : null;
        $transaction_type = isset($this->_request['transaction_type']) ? $this->_request['transaction_type'] : '';
    
        try
        {
            $portalQuery = "SELECT is_flight, is_train FROM portals WHERE id = $portal_id LIMIT 1";
            $portalSql = mysqli_query($this->db, $portalQuery);
            $portalRow = mysqli_fetch_assoc($portalSql);
    
            $is_flight = ($portalRow && $portalRow['is_flight'] == 1) ? true : false;
            $is_train  = ($portalRow && $portalRow['is_train'] == 1) ? true : false;
            $show_pnr  = ($is_flight || $is_train) ? true : false;
    
            $query = "SELECT
                wp.id,
                wp.portal_id,
                p.name AS portal_name,
                wp.transaction_type,
                wp.amount,
                wp.balance_before,
                wp.balance_after,
                wp.transaction_date,
                wp.payment_date,
                wp.remarks,
                wp.receipt,
                wp.wallet_option,
                wp.other_comment,
                ta.username AS created_by_username,
                wp.booking_id,
                COALESCE(fb.pnr_number, tb.pnr_number) AS pnr_number
            FROM wallet_passbook AS wp
            LEFT JOIN portals AS p ON wp.portal_id = p.id
            LEFT JOIN taxivaxi_admins AS ta ON wp.created_by = ta.id
            LEFT JOIN flight_bookings AS fb ON wp.booking_id = fb.reference_no
            LEFT JOIN train_bookings AS tb ON wp.booking_id = tb.reference_no
            WHERE wp.portal_id = $portal_id AND wp.amount != 0";
    
            if ($from_date && $to_date) {
                $query .= " AND DATE(COALESCE(wp.payment_date, wp.transaction_date)) 
                            BETWEEN '$from_date' AND '$to_date'";
            }
    
            if (!empty($transaction_type)) {
                $query .= " AND wp.transaction_type = '$transaction_type'";
            }
    
            $query .= " ORDER BY wp.id DESC";
    
            $sql = mysqli_query($this->db, $query);
    
            if(mysqli_num_rows($sql) > 0)
            {
                $transaction_history = array();
    
                while($row = mysqli_fetch_assoc($sql))
                {
                    $transaction_history[] = $row;
                }
    
                $result = array(
                    'access_token'=> $token_id,
                    'transaction_history' => $transaction_history,
                    'is_flight' => $is_flight,
                    'is_train' => $is_train,
                    'show_pnr' => $show_pnr
                );
    
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response"=> $result
                );
    
                $this->response($this->json($success), 200);
            }
            else
            {
                $result = array(
                    'access_token'=> $token_id,
                    'transaction_history' => array(),
                    'is_flight' => $is_flight,
                    'is_train' => $is_train,
                    'show_pnr' => $show_pnr
                );
    
                $response = array(
                    'success'=> "0",
                    'error'  => 'No transactions found',
                    'response'=> $result
                );
    
                $this->response($this->json($response),200);
            }
    
        }
        catch(Exception $e)
        {
            $response = array(
                'success'=> "0",
                'error'  => $e->getMessage()
            );
    
            $this->response($this->json($response),200);
        }
    }




    private function gettraintransactionhistoryportalwise()
    {
          $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $service_id = $this->_request['service_id'];
        $portal_id = $this->_request['portal_id'];
        try
        {
            $query = "SELECT 
    wp.*, 
    ta.username,
    tbp.name AS portal_name, 
    st.service_name
FROM wallet_passbook AS wp
LEFT JOIN train_booking_portals AS tbp ON wp.portal_id = tbp.id
LEFT JOIN taxivaxi_admins AS ta ON wp.created_by = ta.id
LEFT JOIN service_types AS st ON wp.service_id = st.id  WHERE wp.service_id = $service_id AND wp.`portal_id`=$portal_id";
            $sql = mysqli_query($this->db, $query);

            if(mysqli_num_rows($sql) > 0)
            {
                $transaction_history = array();
                while($row = mysqli_fetch_assoc($sql))
                {
                    $transaction_history[] = $row;
                }

                $result = array('access_token'=> $token_id, 'transaction_history' => $transaction_history);
                $success = array('success' => "1","error" => "","response"=> $result);
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array('success'=> "0",'error'  => 'No Portal Found');
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e){
            $response = array('success'=> "0",'error'  => $e->getMessage());
            $this->response($this->json($response),200);
        }
    }

     private function gethoteltransactionhistoryportalwise()
    {
          $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $service_id = $this->_request['service_id'];
        $portal_id = $this->_request['portal_id'];
        try
        {
            $query = "SELECT 
    wp.*, 
    ta.username,
    hbp.name AS portal_name, 
    st.service_name
FROM wallet_passbook AS wp
LEFT JOIN hotel_booking_portals AS hbp ON wp.portal_id = hbp.id
LEFT JOIN taxivaxi_admins AS ta ON wp.created_by = ta.id
LEFT JOIN service_types AS st ON wp.service_id = st.id  WHERE wp.service_id = $service_id AND wp.`portal_id`=$portal_id";
            $sql = mysqli_query($this->db, $query);

            if(mysqli_num_rows($sql) > 0)
            {
                $transaction_history = array();
                while($row = mysqli_fetch_assoc($sql))
                {
                    $transaction_history[] = $row;
                }

                $result = array('access_token'=> $token_id, 'transaction_history' => $transaction_history);
                $success = array('success' => "1","error" => "","response"=> $result);
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array('success'=> "0",'error'  => 'No Portal Found');
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e){
            $response = array('success'=> "0",'error'  => $e->getMessage());
            $this->response($this->json($response),200);
        }
    }

     private function getflighttransactionhistoryportalwise()
    {
          $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $service_id = $this->_request['service_id'];
        $portal_id = $this->_request['portal_id'];
        try
        {
            $query = "SELECT 
    wp.*, 
    ta.username,
    fbp.name AS portal_name, 
    st.service_name
FROM wallet_passbook AS wp
LEFT JOIN flight_booking_portals AS fbp ON wp.portal_id = fbp.id
LEFT JOIN taxivaxi_admins AS ta ON wp.created_by = ta.id
LEFT JOIN service_types AS st ON wp.service_id = st.id  WHERE wp.service_id = $service_id AND wp.`portal_id`=$portal_id";
            $sql = mysqli_query($this->db, $query);

            if(mysqli_num_rows($sql) > 0)
            {
                $transaction_history = array();
                while($row = mysqli_fetch_assoc($sql))
                {
                    $transaction_history[] = $row;
                }

                $result = array('access_token'=> $token_id, 'transaction_history' => $transaction_history);
                $success = array('success' => "1","error" => "","response"=> $result);
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array('success'=> "0",'error'  => 'No Portal Found');
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e){
            $response = array('success'=> "0",'error'  => $e->getMessage());
            $this->response($this->json($response),200);
        }
    }

    public function checkTaxivaxiAdmin($token_id)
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
    
    private function addapplicense()
    {
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
    }

    $request  = $this->_request;
    $token_id = $request['access_token'] ?? '';
    $admin_id = $this->checkTaxivaxiAdmin($token_id);

    
    $app_name             = trim($request['portal_name'] ?? '');
    $responsible_user     = trim($request['responsible_user'] ?? '');
    $app_url              = trim($request['app_url'] ?? '');
    $license_expiry_date  = trim($request['license_expiry_date'] ?? '');

    if (empty($app_name)) {
        $this->response($this->json([
            'success' => "0",
            'error'   => "App name is required"
        ]), 200);
    }

    try {
       
        $app_name_esc         = mysqli_real_escape_string($this->db, $app_name);
        $responsible_user_esc = mysqli_real_escape_string($this->db, $responsible_user);
        $app_url_esc          = mysqli_real_escape_string($this->db, $app_url);

        $license_expiry_sql = !empty($license_expiry_date)
            ? "'" . mysqli_real_escape_string($this->db, $license_expiry_date) . "'"
            : "NULL";

        // Duplicate check
        $checkDuplicate = mysqli_query($this->db, "
            SELECT id FROM license_management
            WHERE app_name = '$app_name_esc'
            LIMIT 1
        ");

        if (mysqli_num_rows($checkDuplicate) > 0) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "App name already exists"
            ]), 200);
        }

        // INSERT
        $insertSql = "
            INSERT INTO license_management
            (
                app_name,
                responsible_user,
                app_url,
                license_expiry_date,
                status,
                created_by,
                created_at
            )
            VALUES
            (
                '$app_name_esc',
                '$responsible_user_esc',
                '$app_url_esc',
                $license_expiry_sql,
                '1',
                '$admin_id',
                NOW()
            )
        ";

        mysqli_query($this->db, $insertSql);

        $this->response($this->json([
            'success' => "1",
            'response' => [
                'message' => "App License Added Successfully"
            ]
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 200);
    }
}


    private function editapplincense()
    {
    if ($this->get_request_method() !== "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Allowed"
        ]), 406);
    }

    $request  = $this->_request;
    $token_id = $request['access_token'] ?? '';
    $admin_id = $this->checkTaxivaxiAdmin($token_id);

    $portal_id            = intval($request['portal_id'] ?? 0);
    $app_url              = trim($request['app_url'] ?? '');
    $license_expiry_date  = trim($request['license_expiry_date'] ?? '');
    $responsible_user     = trim($request['responsible_user'] ?? '');
    $status               = isset($request['status']) ? intval($request['status']) : 1;

    if ($portal_id <= 0) {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Invalid Portal ID"
        ]), 200);
    }

    $app_url_esc          = mysqli_real_escape_string($this->db, $app_url);
    $responsible_user_esc = mysqli_real_escape_string($this->db, $responsible_user);
    $status_esc           = ($status === 0) ? 0 : 1;

    $license_expiry_sql = !empty($license_expiry_date)
        ? "'" . mysqli_real_escape_string($this->db, $license_expiry_date) . "'"
        : "NULL";

    $updateSql = "
        UPDATE license_management SET
            app_url = '$app_url_esc',
            responsible_user = '$responsible_user_esc',
            license_expiry_date = $license_expiry_sql,
            status = '$status_esc',
            updated_at = NOW()
        WHERE id = '$portal_id'
        LIMIT 1
    ";

    mysqli_query($this->db, $updateSql);

    $this->response($this->json([
        'success' => "1",
        'response' => [
            'message' => "App License Updated Successfully"
        ]
    ]), 200);
}


    private function alllicensemanagment()
    {
          $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try
        {
            $query = "SELECT 
            lm.*,

                ta.username as responsible_person
            FROM  license_management AS lm 
            LEFT JOIN taxivaxi_admins as ta ON ta.id = lm.responsible_user 
            ORDER BY lm.id DESC";

            $sql = mysqli_query($this->db, $query);

            if(mysqli_num_rows($sql) > 0)
            {
                $portals = array();
                while($row = mysqli_fetch_assoc($sql))
                {
                    $portals[] = $row;
                }

                $result = array('access_token'=> $token_id, 'Portals' => $portals);
                $success = array('success' => "1","error" => "","response"=> $result);
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array('success'=> "0",'error'  => 'No Portal Found');
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e){
            $response = array('success'=> "0",'error'  => $e->getMessage());
            $this->response($this->json($response),200);
        }
    }
	
	private function sendMailToLicenseExpiryDate()
    {
    try {
        $today = date('Y-m-d');
        $seven_days_later = date('Y-m-d', strtotime('+7 days'));

       
        $query = "
            SELECT 
                lm.id AS portal_id,
                lm.app_name AS portal_name,
                lm.app_url,
                lm.license_expiry_date,
                lm.responsible_user,
                ta.email AS responsible_email,
                ta.username
            FROM license_management AS lm
            LEFT JOIN taxivaxi_admins AS ta ON ta.id = lm.responsible_user
           WHERE lm.status = 1 
         AND lm.license_expiry_date BETWEEN '$today' AND '$seven_days_later'
        ";

        $result = mysqli_query($this->db, $query);
        if (!$result) {
            throw new Exception('Database Error: ' . mysqli_error($this->db));
        }

        $num_rows = mysqli_num_rows($result);
        if ($num_rows > 0) {

            while ($portal = mysqli_fetch_assoc($result)) {

                $recipient_email = !empty($portal['responsible_email']) ? $portal['responsible_email'] : '';

            
                $mail_body = sendLicenseExpiryNotificationEmail($portal);

                
                if (!empty($recipient_email)) {
                    sendEmailforaccountdetail(
                        $recipient_email,
                        "App License Expiry Notification - " . $portal['portal_name'],
                        $mail_body
                    );
                }
            }

            $this->response($this->json([
                'success' => "1",
                'error' => "",
                'message' => "License expiry notifications sent successfully."
            ]), 200);

        } else {
            $this->response($this->json([
                'success' => "0",
                'error' => "No portals with license expiring within 7 days found."
            ]), 200);
        }

    } catch(Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error' => $e->getMessage()
        ]), 200);
    }
}

    private function importPortalWalletBalance()
    {
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error' => "Invalid request method"
        ]), 405);
    }

    if (!isset($_FILES['excel_file'])) {
        $this->response($this->json([
            'success' => "0",
            'error' => "File not uploaded"
        ]), 200);
    }

    $token_id = $_POST['access_token'] ?? '';
    $admin_id = $this->checkTaxivaxiAdmin($token_id);

    if (!$admin_id) {
        $this->response($this->json([
            'success' => "0",
            'error' => "Invalid access token"
        ]), 401);
    }

    $filePath = $_FILES['excel_file']['tmp_name'];

    if (!file_exists($filePath)) {
        $this->response($this->json([
            'success' => "0",
            'error' => "Uploaded file not found"
        ]), 200);
    }

    $handle = fopen($filePath, "r");
    if ($handle === false) {
        $this->response($this->json([
            'success' => "0",
            'error' => "Unable to read file"
        ]), 200);
    }

   
    fgetcsv($handle);

    $result = [
        'updated'  => 0,
        'inserted' => 0,
        'skipped'  => 0,
        'errors'   => []
    ];

    while (($row = fgetcsv($handle)) !== false) {

        $portal_name    = trim($row[0] ?? '');
        $min_balance    = floatval($row[1] ?? 0);
        $wallet_balance = floatval($row[2] ?? 0);

        if ($portal_name === '') {
            $result['skipped']++;
            continue;
        }

        $portalQuery = mysqli_query($this->db, "
            SELECT id FROM portals
            WHERE name = '".mysqli_real_escape_string($this->db, $portal_name)."'
            LIMIT 1
        ");

        if (!$portalQuery || mysqli_num_rows($portalQuery) == 0) {
            $result['errors'][] = "Portal not found: {$portal_name}";
            continue;
        }

        $portal    = mysqli_fetch_assoc($portalQuery);
        $portal_id = $portal['id'];

      
        mysqli_query($this->db, "
            UPDATE portals
            SET min_balance = '{$min_balance}'
            WHERE id = '{$portal_id}'
        ");

   
        $walletQuery = mysqli_query($this->db, "
            SELECT wallet_balance FROM portal_wallets
            WHERE portal_id = '{$portal_id}'
            LIMIT 1
        ");

        if (mysqli_num_rows($walletQuery) > 0) {

            $wallet      = mysqli_fetch_assoc($walletQuery);
            $old_balance = floatval($wallet['wallet_balance']);

           
            $new_total_balance = $old_balance + $wallet_balance;
            $diff              = $wallet_balance; // added amount
            $type              = 'credit';

            mysqli_query($this->db, "
                UPDATE portal_wallets
                SET wallet_balance = '{$new_total_balance}'
                WHERE portal_id = '{$portal_id}'
            ");

    
            if ($diff != 0) {
                mysqli_query($this->db, "
                    INSERT INTO wallet_passbook
                    (portal_id, transaction_type, amount, balance_before, balance_after, remarks, created_by, created_at)
                    VALUES (
                        '{$portal_id}',
                        '{$type}',
                        '{$wallet_balance}',
                        '{$old_balance}',
                        '{$new_total_balance}',
                        'Wallet updated via CSV import',
                        '{$admin_id}',
                        NOW()
                    )
                ");
            }

            $result['updated']++;

        } else {

         
            mysqli_query($this->db, "
                INSERT INTO portal_wallets
                (portal_id, wallet_balance, created_by, created_at)
                VALUES (
                    '{$portal_id}',
                    '{$wallet_balance}',
                    '{$admin_id}',
                    NOW()
                )
            ");

            mysqli_query($this->db, "
                INSERT INTO wallet_passbook
                (portal_id, transaction_type, amount, balance_before, balance_after, remarks, created_by, created_at)
                VALUES (
                    '{$portal_id}',
                    'credit',
                    '{$wallet_balance}',
                    '0.00',
                    '{$wallet_balance}',
                    'Initial wallet via CSV import',
                    '{$admin_id}',
                    NOW()
                )
            ");

            $result['inserted']++;
        }
    }

    fclose($handle);

    $this->response($this->json([
        'success' => "1",
        'message' => "CSV processed successfully",
        'data' => $result
    ]), 200);
}

    // Encode array into JSON
    private function json($data)
    {
        if(is_array($data))
            return json_encode($data);
    }
}

// Init API
$api = new API;
$api->processApi();
?>
