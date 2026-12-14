<?php

ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);

include "../common.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
require '../../../vendor/autoload.php';
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");

class SALESRM extends REST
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

    public function getAllClientRmData() {
        $token_id = $this->_request['access_token'];
        $rm_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT a.*, ta.username `rm_name`, ta.contact_no `rm_contact_no`,cd.document_name ,cd.document 
            FROM admins `a` LEFT JOIN taxivaxi_admins `ta` ON ta.id = a.default_rm_id LEFT JOIN company_documents `cd` ON cd.company_id=a.id WHERE (ta.id = '$rm_id' OR ta.manager_id = '$rm_id') GROUP BY a.id");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $sql1 = mysqli_query($this->db, "SELECT cd.document_name ,cd.document 
                    FROM admins `a` LEFT JOIN company_documents `cd` ON cd.company_id=a.id WHERE cd.document_name = 'Signed Contract Copy' AND cd.company_id='".$rlt['id']."'");
                  
                  $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                    $rlt['bus_mgmt_fee'] = $rlt['bus_mgmt_fee'];
                    $rlt['train_mgmt_fee'] = $rlt['train_mgmt_fee'];
                    $rlt['train_mgmt_fee_tatkal'] = $rlt['train_mgmt_fee_tatkal'];
                    $rlt['hotel_mgmt_fee_0_7_days'] = $rlt['hotel_mgmt_fee_0_7'];
                    $rlt['hotel_mgmt_fee_8_14_days'] = $rlt['hotel_mgmt_fee_8_14'];
                    $rlt['hotel_mgmt_fee_greater_15_days'] = $rlt['hotel_mgmt_fee_15'];
                    $rlt['is_hotel_mgmt_fee_per_booking'] = $rlt['is_hotel_mgmt_fee_per_booking'];
                    $rlt['flight_mgmt_fee'] = $rlt['flight_mgmt_fee'];
                    $rlt['flight_mgmt_fee_international'] = $rlt['flight_mgmt_fee_international'];
                    $rlt['is_flight_mgmt_fee_per_booking'] = $rlt['is_flight_mgmt_fee_per_booking'];
                    
                    if($rlt1['document_name'] == 'Signed Contract Copy'){
                        $rlt['document'] = $rlt1['document'];
                    }else{
                        $rlt['document'] = 'Signed Contract Copy';
                        $rlt['document'] = 'NA';
                    }
                    array_push($result, $rlt);
                }
        
                $result = array( 'access_token' => $token_id, 'Companies' => $result  );
                $this->handleSuccessResponse('Data found successfully',$result);

            } else {
                $this->handleErrorResponse('No Data Found');
            }
        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
    }

    // add senior client details against client
    public function addClientSenior()
    {
        try {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $company_id = $this->_request['company_id'];
        $person_name = $this->_request['person_name'];
        $email = $this->_request['email'];
        $mobile = $this->_request['mobile'];
        $designation = $this->_request['designation'];
        $remark = $this->_request['remark'];

           $query="INSERT INTO client_mgmt_details(client_id,name,email,mobile,designation,remark,modified_by) values('$company_id','$person_name','$email','$mobile','$designation','$remark','$taxivaxi_admin_id')";

           $sql = mysqli_query($this->db, $query);
            $senior_client_id=mysqli_insert_id($this->db);
            
            if ($senior_client_id) {
                $result = array('access_token' => $token_id, 'senior_client_id' => $senior_client_id);
                $this->handleSuccessResponse("Senior client details added successfully",$result);
            } else {
                $this->handleErrorResponse($query);
            }
        } catch (Exception $e) {
            $this->handleException("Senior client details not added.");
        }
    }

    public function editClientSenior()
    {
        try {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $client_id = $this->_request['client_id'];
        $person_name = $this->_request['person_name'];
        $email = $this->_request['email'];
        $mobile = $this->_request['mobile'];
        $designation = $this->_request['designation'];
        $remark = $this->_request['remark'];

        $query="UPDATE client_mgmt_details SET name='$person_name',email='$email',mobile='$mobile',designation='$designation',remark='$remark',modified_by='$taxivaxi_admin_id' where id='$client_id'"; 

           $sql = mysqli_query($this->db, $query);
            
            if (mysqli_error($this->db)) {
                $this->handleErrorResponse($query);
            } else {
                $result = array('access_token' => $token_id, 'senior_client_id' => $senior_client_id);
                $this->handleSuccessResponse("Senior client details updated successfully",$result);
            }
        } catch (Exception $e) {
            $this->handleException("Senior client details not added.");
        }
    }

    public function getClientCommercials(){
        try{
            $token_id = $this->_request['access_token'];
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $company_id = $this->_request['company_id'];

            $sql=mysqli_query($this->db,"select r.package_name,tt.name `taxi_type` ,r.km_rate,r.hour_rate,r.base_rate,r.night_rate,r.driver_day_rate,c.name `city` from rates `r` INNER JOIN cities `c` ON r.city_id=c.id INNER JOIN taxi_types `tt` on tt.id=r.taxi_type_id WHERE r.admin_id=$company_id");

            $result=array();
            while ($rlt=mysqli_fetch_array($sql, MYSQLI_ASSOC)){
              $result['cab_client_commercials'][] = $rlt;
            }

            $sql1=mysqli_query($this->db,"select sum(bi.total) `bus_ticket_charges` from bus_invoice `bi` INNER JOIN bus_bookings `b` ON bi.booking_id=b.id WHERE b.admin_id=$company_id");
            $rlt1=mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $result['ticket_charges']['bus'] = $rlt1;

            $sql2=mysqli_query($this->db,"select sum(ti.total) `train_ticket_charges` from train_invoice_temp `ti` INNER JOIN bookings `b` ON ti.booking_id=b.id WHERE b.admin_id=$company_id");
            $rlt2=mysqli_fetch_array($sql2, MYSQLI_ASSOC);
            $result['ticket_charges']['train'] = $rlt2;

            $sql3=mysqli_query($this->db,"select sum(hi.total) `hotel_ticket_charges` from hotel_invoice `hi` INNER JOIN hotel_bookings `b` ON hi.booking_id=b.id WHERE b.admin_id=$company_id");
            $rlt3=mysqli_fetch_array($sql3, MYSQLI_ASSOC);
            $result['ticket_charges']['hotel'] = $rlt3;

            $sql4=mysqli_query($this->db,"select sum(fi.total) `flight_ticket_charges` from flight_invoice `fi` INNER JOIN flight_bookings `b` ON fi.booking_id=b.id WHERE b.admin_id=$company_id");
            $rlt4=mysqli_fetch_array($sql4, MYSQLI_ASSOC);
            $result['ticket_charges']['flight'] = $rlt4;

            $sql5=mysqli_query($this->db,"select sum(mi.total) `meal_ticket_charges` from meal_invoice `mi` INNER JOIN meal_bookings `b` ON mi.booking_id=b.id WHERE b.admin_id=$company_id");
            $rlt5=mysqli_fetch_array($sql4, MYSQLI_ASSOC);
            $result['meal_charges']['meal'] = $rlt5;
            
            $this->handleSuccessResponse('Data found successfully',$result);
        }catch (Exception $e) {
            $this->handleException("Senior client details not added.");
        }
    }

    // view details of client with rm (client document, senior client)
    public function viewClientSalesRmDetails() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT a.*,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id where a.id = '$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                     
                $results = array( 'access_token' => $token_id, 'Company' => $results );
                $this->handleSuccessResponse("Data found Successfully.",$result);
            } else {
                $this->handleErrorResponse('No Result Found');
            }
        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
    }

    // get all senior client
    public function getSeniorClientDetails() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];

        try {
            $query="SELECT * FROM client_mgmt_details WHERE client_id=$admin_id";

            $sql = mysqli_query($this->db, $query);
            $result['senior_client'] = []; // Initialize the array

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result['senior_client'][] = $rlt;
            }
        
            if (count($result['senior_client']) > 0) { // Correctly check count
                $this->handleSuccessResponse("Data found successfully.", $result);
            } else {
                $this->handleErrorResponse("No data found");
            }

            } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
    }

    // get client month wise & yearwise * company wise data with rm 
    public function getClientData()
    {
        $token_id = $this->_request['access_token'];
        $rm_id = $this->checkTaxivaxiAdmin($token_id);
        
        if(empty($this->_request['from_date']) && empty($this->_request['to_date']) && (empty($this->_request['month']) && empty($this->_request['year']))){
        $monthNo= date('m') ;
        $yearNo=date("Y");
       
        $type = $this->_request['type'];

        $date= $this->getFromAndToDate($yearNo,$monthNo);
        $fromDate=$date['from_date'];
        $toDate=$date['to_date'];
        }else if(!empty($this->_request['month']) || !empty($this->_request['year'])){
            if(empty($this->_request['month'])){
                $monthNo= date('m');
            }else{
                $monthNo= $this->_request['month'];
            }

            if(empty($this->_request['year'])){
                $yearNo=date("Y");
            }else{
                $yearNo= $this->_request['year'];
            }

            $type = $this->_request['type'];
    
            $date= $this->getFromAndToDate($yearNo,$monthNo);
            $fromDate=$date['from_date'];
            $toDate=$date['to_date'];
        } else{
            $fromDate=$this->_request['from_date'];
            $toDate=$this->_request['to_date'];
            $type = $this->_request['type'];
        }

        $company_ids=$this->_request['company_id'];
        if(!empty($company_ids))
        $company_id=implode(',' , $company_ids);
        else{
            $company_id='';
        }

        try {
            if ($type == 'taxi') {     
                $results = $this->getClientTaxiMonthlyData($fromDate, $toDate, $company_id, $rm_id);   
            } elseif ($type == 'train') {
                $results = $this->getClientTrainMonthlyData($fromDate, $toDate, $company_id, $rm_id);
            } elseif ($type == 'bus') {
                $results = $this->getClientBusMonthlyData($fromDate, $toDate, $company_id, $rm_id);        
            } elseif ($type == 'hotel') {
                $results = $this->getClientHotelMonthlyData($fromDate, $toDate, $company_id, $rm_id);        
            } elseif ($type == 'flight') {
                $results = $this->getClientFlightMonthlyData($fromDate, $toDate, $company_id, $rm_id);   
            } elseif($type == 'all') {
                $result = [
                    'taxi' => $this->getClientTaxiMonthlyData($fromDate, $toDate, $company_id, $rm_id),
                    'train' => $this->getClientTrainMonthlyData($fromDate, $toDate, $company_id, $rm_id),
                    'bus' => $this->getClientBusMonthlyData($fromDate, $toDate, $company_id, $rm_id),
                    'hotel' => $this->getClientHotelMonthlyData($fromDate, $toDate, $company_id, $rm_id),
                    'flight' => $this->getClientFlightMonthlyData($fromDate, $toDate, $company_id, $rm_id)
                ];
            
                $results = [];
            
                foreach (['taxi', 'train', 'bus', 'hotel', 'flight'] as $serviceType) {
                    if (!empty($result[$serviceType])) {
                        foreach ($result[$serviceType] as $service) {
                            $clientId = $service['id'];
            
                            $clientFound = false;
                            foreach ($results as &$existingClient) {
                                if ($existingClient['id'] === $clientId) {
                                    $existingClient['total_bookings'] += $service['total_bookings'];
                                    $existingClient['total_gst'] += $service['total_gst'];
                                    $existingClient['total_management_fee'] += $service['total_management_fee'];
                                    $existingClient['total_amount'] += $service['total_amount'];
                                    $existingClient['taxable_amount'] += $service['taxable_amount'];
                                    $existingClient['reimbursement_amount'] += $service['reimbursement_amount'];
                                    if (is_numeric($service['total_profit'])) {
                                        $existingClient['total_profit'] += $service['total_profit'];
                                    }
                                    $clientFound = true; 
                                    break;
                                }
                            }

                            if (!$clientFound) {
                                $results[] = [
                                    'id' => $clientId,
                                    'corporate_name' => $service['corporate_name'],
                                    'rm_email' => $service['rm_email'],
                                    'rm_contact' => $service['rm_contact'],
                                    'username' => $service['username'],
                                    'total_bookings' => $service['total_bookings'],
                                    'total_gst' => $service['total_gst'],
                                    'total_management_fee' => $service['total_management_fee'],
                                    'total_amount' => $service['total_amount'],
                                    'taxable_amount' => $service['taxable_amount'],
                                    'reimbursement_amount' => $service['reimbursement_amount'],
                                    'total_profit' => is_numeric($service['total_profit']) ? $service['total_profit'] : 0 // Initialize total profit
                                ];
                            }
                        }
                    }
                }}
            
        
            $finalResult = [
                'results' => $results,
                'fromDate' => $fromDate,
                'toDate' => $toDate
            ];
        
            $this->handleSuccessResponse("Data found successfully.", $finalResult);
        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
        
    }
    
    public function getClientTaxiMonthlyData($fromDate,$toDate,$company_id, $rm_id){
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(ti.tax) `total_gst`,sum(ti.taxivaxi_charge) `total_management_fee`,sum(ti.taxivaxi_tax_charge) `taxivaxi_tax_charge`,sum(ti.sub_total) `total_amount` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN bookings `b` ON b.admin_id=a.id INNER JOIN invoice `ti` ON b.id=ti.booking_id where (rm.id = '$rm_id' OR rm.manager_id = '$rm_id') AND b.booking_date BETWEEN '$fromDate' AND '$toDate'";
        if(!empty($company_id))
        $query .= " AND a.id in($company_id)";
        $query .=" group by a.id";

        $sql=mysqli_query($this->db, $query);

        $results = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $admin_id=$rlt['id'];
            $taxivaxi_tax_charge=$rlt['taxivaxi_tax_charge'];
           
            if($admin_id == 1){
                $sql1 = mysqli_query($this->db, "SELECT SUM(i.taxivaxi_tax_charge) AS total_gst, (SUM(i.taxivaxi_charge) + SUM(i.total)) AS taxable_amount FROM bookings AS b INNER JOIN invoice AS i ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_date BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                $rlt['reimbursement_amount']=0;
            }else{
                $sql1 = mysqli_query($this->db, "SELECT SUM(i.taxivaxi_tax_charge + i.tax) AS total_gst, (SUM(i.taxivaxi_charge) + SUM(i.total_ex_tax) + SUM(i.extras)) AS taxable_amount, sum(i.total_ex_tax) `total_ex_tax`,sum(0) `reimbursement_amount` FROM bookings AS b INNER JOIN invoice AS i ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_date BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                $rlt['reimbursement_amount']=$rlt1['reimbursement_amount'];
            }
            $rlt['total_profit']='NA';
            $results[] = $rlt;    
        }     
        return $results;    
    }

    private function getClientTrainMonthlyData($fromDate,$toDate,$company_id, $rm_id){
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(ti.tax) `total_gst`,sum(ti.taxivaxi_charge) `total_management_fee`,sum(ti.sub_total) `total_amount`,SUM(ti.taxivaxi_tax_charge) `taxivaxi_tax_charge` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN train_bookings `b` ON b.admin_id=a.id INNER JOIN train_invoice `ti` ON b.id=ti.booking_id where (rm.id = '$rm_id' OR rm.manager_id = '$rm_id') AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'";
        if(!empty($company_id))
        $query .= " AND a.id in($company_id)";
        $query .= " group by a.id";
         
        $sql = mysqli_query($this->db,$query);

        $results = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
        $admin_id=$rlt['id'];
        $taxivaxi_tax_charge=$rlt['taxivaxi_tax_charge'];
     
        if($admin_id == 1){
            $sql1 = mysqli_query($this->db, "SELECT SUM(i.taxivaxi_tax_charge) AS total_gst, (SUM(i.taxivaxi_charge) + SUM(i.total)) AS taxable_amount FROM train_bookings AS b INNER JOIN train_invoice `i` ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
            $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $rlt['taxable_amount']=$rlt1['taxable_amount'];
            $rlt['total_gst']= $rlt['taxable_amount']* 1.18;
            $rlt['reimbursement_amount']=0;
        }else{
            $sql1 = mysqli_query($this->db, "SELECT SUM(i.taxivaxi_tax_charge) AS total_gst, (SUM(i.taxivaxi_charge)) AS taxable_amount, sum(i.total_ex_tax) `total_ex_tax`,SUM(i.total) `reimbursement_amount` FROM train_bookings `b` INNER JOIN train_invoice `i` ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
            $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $rlt['taxable_amount']=$rlt1['taxable_amount'];
            $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
            $rlt['reimbursement_amount']=$rlt1['reimbursement_amount'];
        }
        $rlt['total_profit']=number_format($rlt['total_management_fee'],2,'.','');
        $results[] = $rlt;    
        
        }
        return $results;
    }

    private function getClientBusMonthlyData($fromDate,$toDate,$company_id, $rm_id){
        
        $query ="SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(bi.tax) `total_gst`,sum(bi.taxivaxi_charge) `total_management_fee`,sum(bi.sub_total) `total_amount`,SUM(bi.taxivaxi_tax_charge) `taxivaxi_tax_charge` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN bus_bookings `b` ON b.admin_id=a.id INNER JOIN bus_invoice `bi` ON b.id=bi.booking_id where (rm.id = '$rm_id' OR rm.manager_id = '$rm_id') AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'";
        if(!empty($company_id))
        $query .= " AND a.id IN($company_id)";
        $query .=" group by a.id";

        $sql = mysqli_query($this->db, $query);
        $results = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $admin_id=$rlt['id'];
            $taxivaxi_tax_charge=$rlt['taxivaxi_tax_charge'];
        
            if($admin_id == 1){
                $sql1 = mysqli_query($this->db, "SELECT SUM(bi.taxivaxi_tax_charge) AS total_gst, (SUM(bi.taxivaxi_charge) + SUM(bi.total)) AS taxable_amount FROM bus_bookings AS b INNER JOIN bus_invoice `bi` ON b.id = bi.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt['taxable_amount']* 1.18;
                $rlt['reimbursement_amount']=0;
            }else{
            
                $sql1 = mysqli_query($this->db, "SELECT SUM(bi.taxivaxi_tax_charge) AS total_gst, (SUM(bi.taxivaxi_charge)) AS taxable_amount, sum(bi.total_ex_tax) `total_ex_tax`,SUM(bi.total) `reimbursement_amount` FROM bus_bookings `b` INNER JOIN bus_invoice `bi` ON b.id = bi.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                $rlt['reimbursement_amount']=$rlt1['reimbursement_amount'];
            }
            $rlt['total_profit']='NA';
            $results[] = $rlt;    
        }   
        return $results;
    }

    private function getClientHotelMonthlyData($fromDate,$toDate,$company_id, $rm_id){
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(hi.tax) `total_gst`,sum(hi.taxivaxi_charge) `total_management_fee`,sum(hi.sub_total) `total_amount`,SUM(hi.taxivaxi_tax_charge) `taxivaxi_tax_charge` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN hotel_bookings `b` ON b.admin_id=a.id INNER JOIN hotel_invoice `hi` ON b.id=hi.booking_id where (rm.id = '$rm_id' OR rm.manager_id = '$rm_id') AND b.booking_date BETWEEN '$fromDate' AND '$toDate'";
        if(!empty($company_id))
        $query .= " AND a.id IN($company_id)";
        $query .= " group by a.id";

        $sql = mysqli_query($this->db, $query);

        $results = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $admin_id=$rlt['id'];
            $taxivaxi_tax_charge=$rlt['taxivaxi_tax_charge'];
        
            if($admin_id == 1){
                $sql1 = mysqli_query($this->db, "SELECT SUM(i.taxivaxi_tax_charge) AS total_gst, (SUM(i.taxivaxi_charge) + SUM(i.total)) AS taxable_amount FROM hotel_bookings AS b INNER JOIN hotel_invoice `i` ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_date BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                $rlt['reimbursement_amount']=0;
                $rlt['total_profit']=number_format($this->getHotelProfit($admin_id,$fromDate,$toDate),2,'.','');
            }else{
            
                $sql1 = mysqli_query($this->db, "SELECT SUM(i.tax_on_room + i.taxivaxi_tax_charge) AS total_gst,(SUM(i.taxivaxi_charge) + SUM(i.total_ex_tax)) AS taxable_amount, sum(i.total_ex_tax) `total_ex_tax`,sum(0) `reimbursement_amount` FROM hotel_bookings `b` INNER JOIN hotel_invoice `i` ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_date BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt1['total_gst'];
                $rlt['reimbursement_amount']=$rlt1['reimbursement_amount'];
                $rlt['total_profit']=number_format($this->getHotelProfit($admin_id,$fromDate,$toDate),2,'.','');
            }
            
            $results[] = $rlt;    
        }
        return $results; 
    }

    private function getClientFlightMonthlyData($fromDate,$toDate,$company_id, $rm_id){
        
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(fi.tax) `total_gst`,sum(fi.taxivaxi_charge) `total_management_fee`,sum(fi.sub_total) `total_amount`,sum(fi.paid_by_taxivaxi) `paid_by_taxivaxi`,SUM(fi.taxivaxi_tax_charge) `taxivaxi_tax_charge` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN flight_bookings `b` ON b.admin_id=a.id INNER JOIN flight_invoice `fi` on b.id=fi.booking_id  where (rm.id = '$rm_id' OR rm.manager_id = '$rm_id') AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'";
        if(!empty($company_id))
        $query .= " AND a.id IN($company_id)";
        $query .= " group by a.id";
   
        $sql = mysqli_query($this->db, $query);

        $results = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $admin_id=$rlt['id'];
            $taxivaxi_tax_charge=$rlt['taxivaxi_tax_charge'];
        
            if($admin_id == 1){
                $sql1 = mysqli_query($this->db, "SELECT SUM(fi.taxivaxi_tax_charge) AS total_gst, (SUM(fi.taxivaxi_charge) + SUM(fi.total)) AS taxable_amount FROM flight_bookings AS b INNER JOIN flight_invoice `fi` ON b.id = fi.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt['taxable_amount'] * 0.18;
                $rlt['reimbursement_amount']=0;
            }else{
                $sql1 = mysqli_query($this->db, "SELECT (SUM(fi.taxivaxi_charge)) AS taxable_amount,sum(fi.total) `reimbursement_amount` FROM flight_bookings `b` INNER JOIN flight_invoice `fi` ON b.id = fi.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                $rlt['reimbursement_amount']= $rlt1['reimbursement_amount'];
            }
            $rlt['total_profit']=number_format(($rlt['total_amount']-$rlt['paid_by_taxivaxi']-$taxivaxi_tax_charge),2,'.','');
        $results[] = $rlt;    
        }  
        return $results;
    }

    public function getAllClientReportData() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT a.id,a.corporate_name,a.corporate_code,a.contact_name,a.contact_no,a.email,a.billing_name,
            a.billing_address_line1,a.billing_address_line2,a.billing_address_line3,
            a.bus_mgmt_fee,a.train_mgmt_fee,a.train_mgmt_fee_tatkal,a.is_hotel_mgmt_fee_per_booking,
            a.hotel_mgmt_fee_0_7,a.hotel_mgmt_fee_8_14,a.hotel_mgmt_fee_15,a.is_flight_mgmt_fee_per_booking,a.flight_mgmt_fee,
            ta.username `rm_name`, ta.contact_no `rm_contact_no`
            FROM admins `a` LEFT JOIN taxivaxi_admins `ta` ON ta.id = a.default_rm_id LEFT JOIN company_documents `cd` ON cd.company_id=a.id WHERE 1 GROUP BY a.id");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt1['Client Id'] = $rlt['id'];
                    $rlt1['Client Portal Name'] = $rlt['corporate_name'];
                    $rlt1['Client Legal Name (Billing Details)'] = $rlt['billing_name'];
                    $rlt1['Billing Address'] = 
                    (empty($rlt['billing_address_line1']) ? 'NA' : htmlspecialchars($rlt['billing_address_line1'])) . ", " .
                    (empty($rlt['billing_address_line2']) ? 'NA' : htmlspecialchars($rlt['billing_address_line2'])) . " " .
                    htmlspecialchars($rlt['billing_address_line3']);
                    $rlt1['Relationship Manager'] = $rlt['rm_name']." ". $rlt['rm_contact_no'];
                    $rlt1['Bus mgmt fee'] = $rlt['bus_mgmt_fee'];
                    $rlt1['Bus mgmt fee'] = $rlt['bus_mgmt_fee'];
                    $rlt1['Train mgmt fee'] = $rlt['train_mgmt_fee'];
                    $rlt1['Train mgmt fee(Tatkal)'] = $rlt['train_mgmt_fee_tatkal'];
                    $rlt1['Hotel mgmt fee(0 to 7 days)'] = $rlt['hotel_mgmt_fee_0_7'];
                    $rlt1['Hotel mgmt fee(8 to 14 days)'] = $rlt['hotel_mgmt_fee_8_14'];
                    $rlt1['Hotel mgmt fee(Greater or equal 15 days)'] = $rlt['hotel_mgmt_fee_15'];

                    if($rlt['is_hotel_mgmt_fee_per_booking'] == 0)
                    $rlt1['Is hotel mgmt fee per booking'] = "No";
                    else
                    $rlt1['Is hotel mgmt fee per booking'] = "Yes";

                    $rlt1['Flight mgmt fee'] = $rlt['flight_mgmt_fee'];

                    if($rlt['is_flight_mgmt_fee_per_booking'] == 0)
                    $rlt1['Is flight mgmt fee per booking'] = 'No';
                    else
                    $rlt1['Is flight mgmt fee per booking'] = 'Yes';
                    array_push($result, $rlt1);
                }
        
                $result = array( 'access_token' => $token_id, 'Companies' => $result  );
                $this->handleSuccessResponse('Data found successfully',$result);

            } else {
                $this->handleErrorResponse('No Data Found');
            }
        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
    }
    
    public function getClientBillingData()
    {
        try 
        {
            $token_id = $this->_request['access_token'];
            $rm_id = $this->checkTaxivaxiAdmin($token_id);

            $sql = mysqli_query($this->db, "SELECT a.id, a.corporate_name, a.billing_name, ta.username AS `rm_name`, ta.contact_no AS `rm_contact_no`, b.billing_period,b.basic_value `total_taxable_amount`, b.reimbursement_amount,b.management_fees  `management_fee`,b.total_tax `total_gst`,b.bill_amount `total_amount`,b.bill_reference_no `bill_no`,b.bill_date,b.created,b.bill_copy,b.bill_data `bill_excel_sheet`,b.payment_status `payment_status`,b.payment_date,b.billing_period FROM admins AS `a` INNER JOIN taxivaxi_admins AS `ta` ON ta.id = a.default_rm_id INNER JOIN bills_offline AS `b` ON a.id = b.admin_id WHERE (ta.id = '$rm_id' OR ta.manager_id = '$rm_id')");  
            
                if (mysqli_num_rows($sql) > 0) {
                    $result = array();
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        if($rlt['payment_status']== 1){
                        $rlt['payment_status']='Paid';
                        $rlt['outstanding_from_bill_date']='NA';
                        $rlt['outstanding_from_service_date']='NA';
                        }
                    else {
                    $rlt['payment_status']='Not Paid';
                    $bill_date=new DateTime($rlt['bill_date']);
                    $curr_date=new DateTime();
                    $service_date=new DateTime($rlt['service_date']);
                   
                    $bill_interval = $bill_date->diff($curr_date);
                    $rlt['outstanding_from_bill_date'] = $bill_interval->invert ? -$bill_interval->days : $bill_interval->days;
                    
                    $service_interval = $service_date->diff($curr_date);
                    $rlt['outstanding_from_service_date'] = $service_interval->invert ? -$service_interval->days : $service_interval->days;
                 
                    }
                        array_push($result, $rlt);
                    }
            
                    $result = array( 'access_token' => $token_id, 'biiling_data' => $result  );
                    $this->handleSuccessResponse('Data found successfully',$result);
    
                } else {
                    $this->handleErrorResponse('No Data Found');
                }
            } catch (Exception $e) {
                $this->handleException($e->getMessage());
            }
    }
    
    public function getClientAnalyticsData()
    {
        try {
            set_time_limit(300);
            $token_id = $this->_request['access_token'];
            $rm_id = $this->checkTaxivaxiAdmin($token_id);
            $userSql = mysqli_query($this->db, "SELECT is_super_admin FROM taxivaxi_admins WHERE id = '$rm_id' LIMIT 1");
            $userData = $userSql ? mysqli_fetch_array($userSql, MYSQLI_ASSOC) : null;
            $is_super_admin = ($userData && (int)$userData['is_super_admin'] === 1);

            $from_date = $this->_request['from_date'];
            $to_date = $this->_request['to_date'];
           
            $clientScope = $is_super_admin ? "1=1" : "a.default_rm_id = '$rm_id'";
            $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username` from admins `a` 
            LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id WHERE $clientScope GROUP BY a.id";
    
            $sql=mysqli_query($this->db,$query);

            // Grouped aggregations instead of 3,000+ separate queries in a loop
            // 1. Bill amounts
            $billMap = array();
            $billQuery = "SELECT admin_id, sum(bill_amount) as total_bill_amount FROM bills";
            if(!empty($from_date) && !empty($to_date)){
                $billQuery .= " WHERE bill_date BETWEEN '$from_date' AND '$to_date'";
            }
            $billQuery .= " GROUP BY admin_id";
            $billSql = mysqli_query($this->db, $billQuery);
            if ($billSql) {
                while($bRow = mysqli_fetch_assoc($billSql)) {
                    $billMap[$bRow['admin_id']] = $bRow['total_bill_amount'];
                }
            }

            // 2. Taxi bookings
            $taxiMap = array();
            $taxiQuery = "SELECT admin_id, count(id) as total_bookings FROM bookings";
            if(!empty($from_date) && !empty($to_date)){
                $taxiQuery .= " WHERE booking_date BETWEEN '$from_date' AND '$to_date'";
            }
            $taxiQuery .= " GROUP BY admin_id";
            $taxiSql = mysqli_query($this->db, $taxiQuery);
            if ($taxiSql) {
                while($tRow = mysqli_fetch_assoc($taxiSql)) {
                    $taxiMap[$tRow['admin_id']] = $tRow['total_bookings'];
                }
            }

            // 3. Train bookings
            $trainMap = array();
            $trainQuery = "SELECT admin_id, count(id) as total_bookings FROM train_bookings";
            if(!empty($from_date) && !empty($to_date)){
                $trainQuery .= " WHERE booking_datetime BETWEEN '$from_date' AND '$to_date'";
            }
            $trainQuery .= " GROUP BY admin_id";
            $trainSql = mysqli_query($this->db, $trainQuery);
            if ($trainSql) {
                while($trRow = mysqli_fetch_assoc($trainSql)) {
                    $trainMap[$trRow['admin_id']] = $trRow['total_bookings'];
                }
            }

            // 4. Bus bookings
            $busMap = array();
            $busQuery = "SELECT admin_id, count(id) as total_bookings FROM bus_bookings";
            if(!empty($from_date) && !empty($to_date)){
                $busQuery .= " WHERE booking_datetime BETWEEN '$from_date' AND '$to_date'";
            }
            $busQuery .= " GROUP BY admin_id";
            $busSql = mysqli_query($this->db, $busQuery);
            if ($busSql) {
                while($buRow = mysqli_fetch_assoc($busSql)) {
                    $busMap[$buRow['admin_id']] = $buRow['total_bookings'];
                }
            }

            // 5. Hotel bookings
            $hotelMap = array();
            $hotelQuery = "SELECT admin_id, count(id) as total_bookings FROM hotel_bookings";
            if(!empty($from_date) && !empty($to_date)){
                $hotelQuery .= " WHERE booking_date BETWEEN '$from_date' AND '$to_date'";
            }
            $hotelQuery .= " GROUP BY admin_id";
            $hotelSql = mysqli_query($this->db, $hotelQuery);
            if ($hotelSql) {
                while($hRow = mysqli_fetch_assoc($hotelSql)) {
                    $hotelMap[$hRow['admin_id']] = $hRow['total_bookings'];
                }
            }

            // 6. Flight bookings
            $flightMap = array();
            $flightQuery = "SELECT admin_id, count(id) as total_bookings FROM flight_bookings";
            if(!empty($from_date) && !empty($to_date)){
                $flightQuery .= " WHERE booking_datetime BETWEEN '$from_date' AND '$to_date'";
            }
            $flightQuery .= " GROUP BY admin_id";
            $flightSql = mysqli_query($this->db, $flightQuery);
            if ($flightSql) {
                while($fRow = mysqli_fetch_assoc($flightSql)) {
                    $flightMap[$fRow['admin_id']] = $fRow['total_bookings'];
                }
            }

            $result = array();
            if(mysqli_num_rows($sql)>0){
                while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                    $admin_id=$rlt['id'];
                    $rlt['total_bill_amount'] = isset($billMap[$admin_id]) ? (float)$billMap[$admin_id] : 0.0;
                    $rlt['total_taxi_bookings'] = isset($taxiMap[$admin_id]) ? (int)$taxiMap[$admin_id] : 0;
                    $rlt['total_train_bookings'] = isset($trainMap[$admin_id]) ? (int)$trainMap[$admin_id] : 0;
                    $rlt['total_bus_bookings'] = isset($busMap[$admin_id]) ? (int)$busMap[$admin_id] : 0;
                    $rlt['total_hotel_bookings'] = isset($hotelMap[$admin_id]) ? (int)$hotelMap[$admin_id] : 0;
                    $rlt['total_flight_bookings'] = isset($flightMap[$admin_id]) ? (int)$flightMap[$admin_id] : 0;
                    $rlt['reimbursement_amount'] = 0.0;
                    $rlt['total_gst'] = 0.0;
                    $rlt['total_amount'] = $rlt['total_bill_amount'];
                    $result[]=$rlt;
                }
            }

            $this->handleSuccessResponse("data found Successfully.",$result);

        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
           
    }
    
    private function getTaxiBookings($admin_id){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_taxi_bookings` from bookings";
        }else{
            $query="SELECT a.id,count(tb.id) `total_taxi_bookings` from admins `a`  INNER JOIN bookings `tb` ON tb.admin_id=a.id where a.id=$admin_id";
            
        }
        
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_taxi_bookings'];
    }

    private function getRMTaxiBookings($rm_id, $from_date, $to_date)
    {
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge - i.tax) `total_client_amount`, SUM(osi.system_operator_amount) `total_vendor_amount` from bookings `b` INNER JOIN invoice `i` ON i.booking_id = b.id LEFT JOIN operator_self_invoices `osi` ON osi.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where (ta.id = '$rm_id' OR ta.manager_id = '$rm_id')";
            if(!empty($from_date) && !empty($to_date)){
                $query.= " AND b.pickup_datetime BETWEEN '$from_date' AND '$to_date'";
            }
        
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt;
    }

    private function getTrainBookings($admin_id){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_train_bookings` from train_bookings";
        }else{
        $query="SELECT a.id,count(tb.id) `total_train_bookings` from admins `a`  INNER JOIN train_bookings `tb` ON tb.admin_id=a.id where a.id=$admin_id";
        
        }

        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_train_bookings'];
    }

    private function getRMTrainBookings($rm_id, $from_date, $to_date)
    {
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge) `total_client_amount`, SUM(total) `total_vendor_amount` from train_bookings `b` INNER JOIN train_invoice `i` ON i.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where (ta.id = '$rm_id' OR ta.manager_id = '$rm_id')";
            if(!empty($from_date) && !empty($to_date)){
                $query.= " AND b.booking_datetime BETWEEN '$from_date' AND '$to_date'";
            }
        
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt;
    }

    private function getBusBookings($admin_id){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_bus_bookings` from bus_bookings";
        }else{
        $query="SELECT a.id,count(bb.id) `total_bus_bookings` from admins `a`  INNER JOIN bus_bookings `bb` ON bb.admin_id=a.id where a.id=$admin_id";
       
        }

        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_bus_bookings'];
    }

    private function getRMBusBookings($rm_id, $from_date, $to_date)
    {
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge) `total_client_amount`, SUM(i.operator_total) `total_vendor_amount` from bus_bookings `b` INNER JOIN bus_invoice `i` ON i.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where (ta.id = '$rm_id' OR ta.manager_id = '$rm_id')";
            if(!empty($from_date) && !empty($to_date)){
                $query.= " AND b.booking_datetime BETWEEN '$from_date' AND '$to_date'";
            }
        
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt;
    }

    private function getHotelBookings($admin_id){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_hotel_bookings` from hotel_bookings";
        }else{
        $query="SELECT a.id,count(hb.id) `total_hotel_bookings` from admins `a`  INNER JOIN hotel_bookings `hb` ON hb.admin_id=a.id where a.id=$admin_id";
        
        }   

        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_hotel_bookings'];
    }

    private function getRMHotelBookings($rm_id, $from_date, $to_date)
    {
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge - i.tax) `total_client_amount`, SUM(i.paid_by_taxivaxi) `total_vendor_amount` from hotel_bookings `b` INNER JOIN hotel_invoice `i` ON i.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where (ta.id = '$rm_id' OR ta.manager_id = '$rm_id')";
            if(!empty($from_date) && !empty($to_date)){
                $query.= " AND b.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
            }
        
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt;
    }

    private function getFlightBookings($admin_id){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_flight_bookings` from flight_bookings";
        }else{
        $query="SELECT a.id,count(fb.id) `total_flight_bookings` from admins `a`  INNER JOIN flight_bookings `fb` ON fb.admin_id=a.id where a.id=$admin_id";
        if(!empty($from_date) && !empty($to_date)){
            $query.= " AND fb.booking_datetime BETWEEN '$from_date' AND '$to_date'";
        }
        }

        $sql = mysqli_query($this->db, $query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_flight_bookings'];
    }

    private function getRMFlightBookings($rm_id, $from_date, $to_date)
    {
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge) `total_client_amount`, SUM(i.paid_by_taxivaxi) `total_vendor_amount` from flight_bookings `b` INNER JOIN flight_invoice `i` ON i.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where (ta.id = '$rm_id' OR ta.manager_id = '$rm_id')";
            if(!empty($from_date) && !empty($to_date)){
                $query.= " AND b.booking_datetime BETWEEN '$from_date' AND '$to_date'";
            }
        
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt;
    }
    
    private function getTaxiBooking(){
        $query="SELECT count(id) `total_taxi_bookings` from bookings";
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_taxi_bookings'];
    }

    private function getTrainBooking(){
        $query="SELECT count(id) `total_train_bookings` from train_bookings";
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_train_bookings'];
    }

    private function getBusBooking(){
        $query="SELECT count(id) `total_bus_bookings` from bus_bookings";
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_bus_bookings'];
    }

    private function getHotelBooking(){
        $query="SELECT count(id) `total_hotel_bookings` from hotel_bookings";
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_hotel_bookings'];
    }

    private function getFlightBooking(){
        $query="SELECT count(id) `total_flight_bookings` from flight_bookings";
        $sql = mysqli_query($this->db, $query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_flight_bookings'];
    }
    
    private function getWaterBottlesBooking(){
        $query="SELECT count(id) `total_flight_bookings` from water_bottle_bookings";
        $sql = mysqli_query($this->db, $query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_flight_bookings'];
    }
    
    private function getEventBooking(){
        $query="SELECT count(id) `total_flight_bookings` from water_bottle_bookings";
        $sql = mysqli_query($this->db, $query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_flight_bookings'];
    }
    
    private function getVisaBooking(){
        $query="SELECT count(id) `total_flight_bookings` from visa_bookings";
        $sql = mysqli_query($this->db, $query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_flight_bookings'];
    }

    private function getTaxiBookingCount($admin_id,$from_date,$to_date){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_taxi_bookings` from bookings";
        }else{
            $query="SELECT a.id,count(tb.id) `total_taxi_bookings` from admins `a`  INNER JOIN bookings `tb` ON tb.admin_id=a.id where a.id=$admin_id";
            if(!empty($from_date) && !empty($to_date)){
                $query.= " AND tb.booking_date BETWEEN '$from_date' AND '$to_date'";
            }
        }
        
        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_taxi_bookings'];
    }

    private function getTrainBookingCount($admin_id,$from_date,$to_date){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_train_bookings` from train_bookings";
        }else{
        $query="SELECT a.id,count(tb.id) `total_train_bookings` from admins `a`  INNER JOIN train_bookings `tb` ON tb.admin_id=a.id where a.id=$admin_id";
        if(!empty($from_date) && !empty($to_date)){
            $query.= " AND tb.booking_datetime BETWEEN '$from_date' AND '$to_date'";
        }
        }

        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_train_bookings'];
    }

    private function getBusBookingCount($admin_id,$from_date,$to_date){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_bus_bookings` from bus_bookings";
        }else{
        $query="SELECT a.id,count(bb.id) `total_bus_bookings` from admins `a`  INNER JOIN bus_bookings `bb` ON bb.admin_id=a.id where a.id=$admin_id";
        if(!empty($from_date) && !empty($to_date)){
            $query.= " AND bb.booking_datetime BETWEEN '$from_date' AND '$to_date'";
        }
        }

        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_bus_bookings'];
    }

    private function getHotelBookingCount($admin_id,$from_date,$to_date){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_hotel_bookings` from hotel_bookings";
        }else{
        $query="SELECT a.id,count(hb.id) `total_hotel_bookings` from admins `a`  INNER JOIN hotel_bookings `hb` ON hb.admin_id=a.id where a.id=$admin_id";
        if(!empty($from_date) && !empty($to_date)){
            $query.= " AND hb.booking_date BETWEEN '$from_date' AND '$to_date'";
        }
        }   

        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_hotel_bookings'];
    }

    private function getFlightBookingCount($admin_id,$from_date,$to_date){
        if(empty($admin_id)){
            $query="SELECT count(id) `total_flight_bookings` from flight_bookings";
        }else{
        $query="SELECT a.id,count(fb.id) `total_flight_bookings` from admins `a`  INNER JOIN flight_bookings `fb` ON fb.admin_id=a.id where a.id=$admin_id";
        if(!empty($from_date) && !empty($to_date)){
            $query.= " AND fb.booking_datetime BETWEEN '$from_date' AND '$to_date'";
        }
        }

        $sql = mysqli_query($this->db, $query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_flight_bookings'];
    }

    private function getClientTaxiAnalyticsData(){
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings` from admins `a` 
        LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id 
        INNER JOIN bookings `b` ON b.admin_id=a.id group by a.id";

        $sql=mysqli_query($this->db,$query);

        if(mysqli_num_rows($sql)>0){
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $admin_id=$rlt['id'];
                $sql1=mysqli_query($this->db,"SELECT sum(b.bill_amount) `total_bill_amount` from admins `a` INNER JOIN bills `b` ON a.id=b.admin_id where a.id=$admin_id");
                $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC);
                $rlt['total_bill_amount']=$rlt1['total_bill_amount'];
                $result[]=$rlt;
            }
        }

        return $result;
    }

    private function getHotelProfit($admin_id,$fromDate,$toDate){
        $sql=mysqli_query($this->db,"SELECT hi.paid_by_taxivaxi `paid_by_taxivaxi`,hi.total_ex_tax `paid_by_client`,
        hi.vendor_room_nights, hi.is_vendor_gst_applicable from hotel_bookings `hb` 
        INNER JOIN hotel_invoice `hi` ON hb.id=hi.booking_id where hb.admin_id=$admin_id AND hb.booking_date between '$fromDate' AND '$toDate'");

        $hotel_data = [];

        $total_profit = 0;

        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $vendor_price = $rlt['paid_by_taxivaxi'];
                $vendor_room_nights = $rlt['vendor_room_nights'];
                $client_price = $rlt['paid_by_client'];
                $is_vendor_gst_applicable = $rlt['is_vendor_gst_applicable'];

                $vendor_per_night_price = $vendor_price / $vendor_room_nights;
                $vendor_price_ex_tax = $vendor_price;

                if ($is_vendor_gst_applicable == '1') {
                    $vendor_price_ex_tax = $vendor_price / 1.12;  // 12% GST
                    if ($vendor_per_night_price >= 8850) {
                        $vendor_price_ex_tax = $vendor_price / 1.18;  // 18% GST for higher prices
                    }
                }
                $profit = $client_price - $vendor_price_ex_tax;
                $total_profit += $profit;
            }
        }
        return $total_profit;
    }

    public function getClientDashboardData(){
        try{
            $token_id = $this->_request['access_token'];
            $rm_id = $this->checkTaxivaxiAdmin($token_id);

            $result['total_clients']=$this->getTotalClientCount($rm_id);
            $result['total_taxi_bookings']=$this->getTaxiBookingCount('','','');
            $result['total_train_bookings']=$this->getTrainBookingCount('','','');
            $result['total_bus_bookings']=$this->getBusBookingCount('','','');
            $result['total_hotel_bookings']=$this->getHotelBookingCount('','','');
            $result['total_flight_bookings']=$this->getFlightBookingCount('','','');
            $result['total_bookings']=$result['total_taxi_bookings']+$result['total_train_bookings']+$result['total_bus_bookings']+$result['total_hotel_bookings']+$result['total_flight_bookings'];

            $query="SELECT sum(bill_amount) `total_bill_amount` from bills";          
            $sql=mysqli_query($this->db,$query);
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
            $result['total_bill_amount']=number_format($rlt['total_bill_amount'],2,'.','');

            $this->handleSuccessResponse("data found Successfully.",$result);
        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
    }

    private function getTotalClientCount($rm_id)
    {
        $query="SELECT count(id) `total_clients` from admins WHERE default_rm_id = '$rm_id'";

        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_clients'];
    }

    public function getClientBookingStatusData() 
    {
        $token_id = $this->_request['access_token'];
        $rm_id = $this->checkTaxivaxiAdmin($token_id);
        $query = "
            SELECT 
                a.id, a.corporate_name, rm.email AS rm_email, rm.contact_no AS rm_contact, rm.username,
                (SELECT MAX(booking_date) FROM bookings WHERE admin_id = a.id) AS last_taxi_booking,
                (SELECT MAX(booking_datetime) FROM train_bookings WHERE admin_id = a.id) AS last_train_booking,
                (SELECT MAX(booking_datetime) FROM bus_bookings WHERE admin_id = a.id) AS last_bus_booking,
                (SELECT MAX(booking_date) FROM hotel_bookings WHERE admin_id = a.id) AS last_hotel_booking,
                (SELECT MAX(booking_datetime) FROM flight_bookings WHERE admin_id = a.id) AS last_flight_booking
            FROM admins a
            LEFT JOIN taxivaxi_admins rm ON a.default_rm_id = rm.id WHERE (rm.id = '$rm_id' OR rm.manager_id = '$rm_id') 
            GROUP BY a.id; ";
    
        $sql = mysqli_query($this->db, $query);
    
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt1['taxi_last_booking_days'] = $this->getLastBookingDays($rlt['last_taxi_booking']);
                $rlt1['train_last_booking_days'] = $this->getLastBookingDays($rlt['last_train_booking']);
                $rlt1['bus_last_booking_days'] = $this->getLastBookingDays($rlt['last_bus_booking']);
                $rlt1['hotel_last_booking_days'] = $this->getLastBookingDays($rlt['last_hotel_booking']);
                $rlt1['flight_last_booking_days'] = $this->getLastBookingDays($rlt['last_flight_booking']);
    
                $rlt['last_taxi_booking_month'] = !empty($rlt['last_taxi_booking']) ? date('F (Y)', strtotime($rlt['last_taxi_booking'])) : null;
                $rlt['last_train_booking_month'] = !empty($rlt['last_train_booking']) ? date('F (Y)', strtotime($rlt['last_train_booking'])) : null;
                $rlt['last_bus_booking_month'] = !empty($rlt['last_bus_booking']) ? date('F (Y)', strtotime($rlt['last_bus_booking'])) : null;
                $rlt['last_hotel_booking_month'] = !empty($rlt['last_hotel_booking']) ? date('F (Y)', strtotime($rlt['last_hotel_booking'])) : null;
                $rlt['last_flight_booking_month'] = !empty($rlt['last_flight_booking']) ? date('F (Y)', strtotime($rlt['last_flight_booking'])) : null;
    
                $rlt['status'] = 'Inactive'; 

                if (
                    ($rlt1['taxi_last_booking_days'] <= 45 && !empty($rlt['last_taxi_booking'])) || 
                    ($rlt1['train_last_booking_days'] <= 45 && !empty($rlt['last_train_booking'])) || 
                    ($rlt1['bus_last_booking_days'] <= 45 && !empty($rlt['last_bus_booking'])) || 
                    ($rlt1['hotel_last_booking_days'] <= 45 && !empty($rlt['last_hotel_booking'])) || 
                    ($rlt1['flight_last_booking_days'] <= 45 && !empty($rlt['last_flight_booking']))
                ) {
                    $rlt['status'] = 'Active';
                }
                $result[] = $rlt;
            }
        }
    
        $this->handleSuccessResponse("Data found successfully.", $result);
    }

    public function getClientBookingsData()
    {
        try {
            $token_id = $this->_request['access_token'];
            $rm_id = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = (int)$this->_request['admin_id'];
            $serviceFilter = isset($this->_request['service']) ? strtolower(trim($this->_request['service'])) : 'all';
            $fromDate = isset($this->_request['from_date']) ? trim($this->_request['from_date']) : '';
            $toDate = isset($this->_request['to_date']) ? trim($this->_request['to_date']) : '';

            if (!empty($fromDate) && empty($toDate)) {
                $toDate = date('Y-m-d');
            }

            if ($admin_id <= 0) {
                $this->handleErrorResponse('Client not found');
                return;
            }

            $clientSql = mysqli_query($this->db, "SELECT a.id,a.corporate_name,a.is_radio,a.is_local,a.is_outstation,a.is_bus,a.is_train,a.is_hotel,a.is_flight
                FROM admins a
                LEFT JOIN taxivaxi_admins ta ON ta.id = a.default_rm_id
                WHERE a.id = '$admin_id' AND (ta.id = '$rm_id' OR ta.manager_id = '$rm_id')
                LIMIT 1");

            if (!$clientSql || mysqli_num_rows($clientSql) == 0) {
                $this->handleErrorResponse('No Data Found');
                return;
            }

            $company = mysqli_fetch_array($clientSql, MYSQLI_ASSOC);
            $services = $this->getClientBookingServices($company);
            $availableServices = $services;
            if ($serviceFilter != 'all') {
                if (!isset($services[$serviceFilter])) {
                    $this->handleErrorResponse('Service not available for this client');
                    return;
                }
                $services = array($serviceFilter => $services[$serviceFilter]);
            }
            $resultServices = array();

            foreach ($services as $key => $service) {
                $rows = $this->getClientBookingRows($admin_id, $key, $fromDate, $toDate);
                $resultServices[$key] = array(
                    'label' => $service,
                    'columns' => $this->getClientBookingColumns($key),
                    'rows' => $rows
                );
            }

            $this->handleSuccessResponse("Data found successfully.", array(
                'access_token' => $token_id,
                'company' => $company,
                'filters' => array(
                    'service' => $serviceFilter,
                    'from_date' => $fromDate,
                    'to_date' => $toDate
                ),
                'available_services' => $availableServices,
                'services' => $resultServices
            ));
        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
    }

    private function getClientBookingServices($company)
    {
        $services = array();
        if ($company['is_flight'] == '1') {
            $services['flight'] = 'Flight';
        }
        if ($company['is_hotel'] == '1') {
            $services['hotel'] = 'Hotel';
        }
        if ($company['is_train'] == '1') {
            $services['train'] = 'Train';
        }
        if ($company['is_bus'] == '1') {
            $services['bus'] = 'Bus';
        }
        if ($company['is_radio'] == '1' || $company['is_local'] == '1' || $company['is_outstation'] == '1') {
            $services['cab'] = 'Taxi';
        }
        return $services;
    }

    private function getClientBookingColumns($service)
    {
        $common = array('Booking ID','Usage Type','Billing Entity','Booking Date');

        if ($service == 'hotel') {
            return array_merge($common, array('Trip Type','Travel Type','City','Check IN Date','Check-Out Date','Assign Date','Assign Time','Booking Status','SPOC Name','No of Users','User Name','Hotel Name','No. of Nights','Per Night Price','Total Room Price','Tax On Room Price','Cancellation Charge','Management Fee','GST (@ 18%)','Sub Total','Reimbursement Amount','Taxable Amount','Base Amount','GST Amount','Total'));
        }

        if ($service == 'train') {
            return array_merge($common, array('Trip Type','Travel Type','From City','To City','Departure Date','Assign Date','Assign Time','Booking Status','SPOC Name','No Of Users','User Name','Train/ Flight/ Bus Name','Quota Used','Seat Type','Total Price','Cancellation Charge','Management Fee','GST (@ 18%)','Sub Total','Reimbursement Amount','Taxable Amount','Base Amount','GST Amount','Total'));
        }

        if ($service == 'cab') {
            return array_merge($common, array('Trip Type/ Package Name','Travel Type','City','Departure Date','Booking Status','Assign Date','Assign Time','SPOC Name','No. Of Users','Vehicle Type','User Name','Pickup Location','Actual Pickup Date','Actual Pickup Time','Drop Date','Drop Time','Hours/Days Done','Allowed Hours','Extra Hours','Rate per Hour','Start KM','End KM','Kms Done','Allowed Kms','Extra Kms','Rate Per Km','Base Price','Extra Hour Charge','Extra Km Charge','Regular Driver Charge','Extra Driver Allowance','Other Extras (Toll, Parking, etc.)','Total Base Amount','GST','Total Amount','Sub Total','Reimbursement Amount','Taxable Amount','Base Amount','GST Amount','Total'));
        }

        return array_merge($common, array('Trip Type','Travel Type','From City','To City','Departure Date','Assign Date','Assign Time','Booking Status','SPOC Name','No Of Users','User Name','Train/ Flight/ Bus Name','Train/ Flight/ Bus No','Seat Type','Ticket Price','Cancellation Charge','Management Fee','GST (@ 18%)','Sub Total','Reimbursement Amount','Taxable Amount','Base Amount','GST Amount','Total'));
    }
    private function getClientBookingRows($admin_id, $service, $fromDate = '', $toDate = '')
    {
        if ($service == 'flight') {
            return $this->getClientFlightBookingRows($admin_id, $fromDate, $toDate);
        }
        if ($service == 'hotel') {
            return $this->getClientHotelBookingRows($admin_id, $fromDate, $toDate);
        }
        if ($service == 'train') {
            return $this->getClientTrainBookingRows($admin_id, $fromDate, $toDate);
        }
        if ($service == 'bus') {
            return $this->getClientBusBookingRows($admin_id, $fromDate, $toDate);
        }
        return $this->getClientCabBookingRows($admin_id, $fromDate, $toDate);
    }

    private function getClientBookingDateCondition($column, $fromDate, $toDate)
    {
        if (empty($fromDate) && empty($toDate)) {
            return '';
        }

        $safeColumn = preg_replace('/[^A-Za-z0-9_.]/', '', $column);
        $fromDate = mysqli_real_escape_string($this->db, $fromDate);
        $toDate = mysqli_real_escape_string($this->db, $toDate);

        if (!empty($fromDate) && !empty($toDate)) {
            return " AND $safeColumn BETWEEN '$fromDate 00:00:00' AND '$toDate 23:59:59'";
        }

        if (!empty($fromDate)) {
            return " AND $safeColumn >= '$fromDate 00:00:00'";
        }

        return " AND $safeColumn <= '$toDate 23:59:59'";
    }

    private function getClientFlightBookingRows($admin_id, $fromDate = '', $toDate = '')
    {
        $query = "SELECT b.admin_id,b.id,b.reference_no AS booking_id,b.usage_type,b.trip_type,b.flight_type,b.booking_datetime,b.from_city,b.to_city,b.departure_date,b.taxivaxi_assign_time,b.no_of_seats,b.flight_name,b.flight_number,b.seat_type,b.billing_entity,u.user_name,i.id AS service_invoice_id,i.total,i.is_cancelled AS is_invoice_cancelled,i.cancellation_charge,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status
            FROM flight_bookings b
            LEFT JOIN users u ON u.id = b.user_id
            LEFT JOIN flight_invoice i ON i.booking_id = b.id
            LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE i.status NOT IN (8) AND b.is_assign = 1 AND b.admin_id = '$admin_id'" . $this->getClientBookingDateCondition('b.booking_datetime', $fromDate, $toDate) . "
            GROUP BY b.id ORDER BY b.id DESC";
        $sql = mysqli_query($this->db, $query);
        $rows = array(); $i = 0;
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $i++;
            $row = $this->baseClientBookingRow('Flight', $rlt, $i);
            $row['Booking ID'] = $rlt['booking_id'];
            $row['Usage Type'] = $rlt['usage_type'];
            $row['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
            $row['Trip Type'] = $rlt['trip_type'];
            $row['Travel Type'] = $rlt['flight_type'];
            $row['From City'] = $rlt['from_city'];
            $row['To City'] = $rlt['to_city'];
            $row['Departure Date'] = $this->safeDate($rlt['departure_date']);
            $this->setAssignColumns($row, $rlt['taxivaxi_assign_time']);
            $row['Booking Status'] = $this->clientBillingStatus($rlt['is_invoice_cancelled'], $rlt['bill_status']);
            $row['SPOC Name'] = $rlt['user_name'];
            $row['No Of Users'] = $rlt['no_of_seats'];
            $row['User Name'] = $this->getPassengerNames('people_flight_bookings', $rlt['id']);
            $row['Train/ Flight/ Bus Name'] = $rlt['flight_name'];
            $row['Train/ Flight/ Bus No'] = $rlt['flight_number'];
            $row['Seat Type'] = $rlt['seat_type'];
            $row['Ticket Price'] = $rlt['total'];
            $row['Cancellation Charge'] = $rlt['is_invoice_cancelled'] ? $rlt['cancellation_charge'] : 'NA';
            $row['Management Fee'] = $rlt['taxivaxi_charge'];
            $row['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
            $amounts = $this->getClientBookingAmountColumns('Flight', $rlt);
            $row['Reimbursement Amount'] = $amounts['reimbursement_amount'];
            $row['Sub Total'] = $rlt['sub_total'];
            $row['Taxable Amount'] = $amounts['taxable_amount'];
            $row['Base Amount'] = $amounts['base_amount'];
            $row['GST Amount'] = $amounts['gst_amount'];
            $row['Total'] = $amounts['total_amount'];
            $rows[] = $row;
        }
        return $rows;
    }

    private function getClientHotelBookingRows($admin_id, $fromDate = '', $toDate = '')
    {
        $query = "SELECT b.admin_id,b.id,b.reference_no,b.auth_accept_time,b.city,b.arrival_datetime,b.dep_datetime,b.taxivaxi_assign_time,b.room_occupancy,b.assigned_hotel,b.days,b.billing_entity,u.user_name,i.id AS service_invoice_id,i.total,i.total_ex_tax,i.tax_on_room,i.is_cancelled,i.cancellation_charge,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status
            FROM hotel_bookings b
            LEFT JOIN hotel_invoice i ON b.id = i.booking_id
            LEFT JOIN users u ON b.user_id = u.id
            LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE i.status NOT IN (8) AND b.is_assign = 1 AND b.admin_id = '$admin_id'" . $this->getClientBookingDateCondition('b.auth_accept_time', $fromDate, $toDate) . "
            GROUP BY b.id,i.id ORDER BY b.id DESC";
        $sql = mysqli_query($this->db, $query);
        $rows = array(); $i = 0;
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $i++;
            $row = $this->baseClientBookingRow('Hotel', $rlt, $i);
            $row['Booking ID'] = $rlt['reference_no'];
            $row['Usage Type'] = 'Hotel';
            $row['Booking Date'] = $this->safeDate($rlt['auth_accept_time']);
            $row['Trip Type'] = 'NA';
            $row['Travel Type'] = 'Domestic';
            $row['City'] = $rlt['city'];
            $row['Check IN Date'] = $this->safeDate($rlt['arrival_datetime']);
            $row['Check-Out Date'] = $this->safeDate($rlt['dep_datetime']);
            $this->setAssignColumns($row, $rlt['taxivaxi_assign_time']);
            $row['Booking Status'] = $this->clientBillingStatus($rlt['is_cancelled'], $rlt['bill_status']);
            $row['SPOC Name'] = $rlt['user_name'];
            $row['No of Users'] = $rlt['room_occupancy'];
            $row['User Name'] = $this->getPassengerNames('people_hotel_bookings', $rlt['id']);
            $row['Hotel Name'] = $rlt['assigned_hotel'];
            $row['No. of Nights'] = $rlt['days'];
            $row['Per Night Price'] = ($rlt['days'] > 0) ? round($rlt['total_ex_tax'] / $rlt['days'], 2) : 0;
            $row['Total Room Price'] = $rlt['total_ex_tax'];
            $row['Tax On Room Price'] = $rlt['tax_on_room'];
            $row['Cancellation Charge'] = $rlt['is_cancelled'] ? $rlt['cancellation_charge'] : 'NA';
            $row['Management Fee'] = $rlt['taxivaxi_charge'];
            $row['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
            $amounts = $this->getClientBookingAmountColumns('Hotel', $rlt);
            $row['Reimbursement Amount'] = $amounts['reimbursement_amount'];
            $row['Sub Total'] = $rlt['sub_total'];
            $row['Taxable Amount'] = $amounts['taxable_amount'];
            $row['Base Amount'] = $amounts['base_amount'];
            $row['GST Amount'] = $amounts['gst_amount'];
            $row['Total'] = $amounts['total_amount'];
            $rows[] = $row;
        }
        return $rows;
    }

    private function getClientTrainBookingRows($admin_id, $fromDate = '', $toDate = '')
    {
        $query = "SELECT b.admin_id,b.id,b.reference_no,b.from_city,b.to_city,b.pickup_datetime_taxivaxi,b.no_of_seats,b.booking_datetime,b.train_name,b.taxivaxi_assign_time,b.coach_type_allocated,b.quota,b.billing_entity,u.user_name,i.id AS service_invoice_id,i.total,i.surcharge,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_cancelled,i.cancellation_charge,MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status
            FROM train_bookings b
            INNER JOIN users u ON b.user_id = u.id
            INNER JOIN train_invoice i ON b.invoice_id = i.id
            LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE i.status NOT IN (8) AND b.is_assign = 1 AND b.admin_id = '$admin_id'" . $this->getClientBookingDateCondition('b.booking_datetime', $fromDate, $toDate) . "
            GROUP BY b.id ORDER BY b.id DESC";
        $sql = mysqli_query($this->db, $query);
        $rows = array(); $i = 0;
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $i++;
            $row = $this->baseClientBookingRow('Train', $rlt, $i);
            $row['Booking ID'] = $rlt['reference_no'];
            $row['Usage Type'] = 'Train';
            $row['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
            $row['Trip Type'] = 'One Way';
            $row['Travel Type'] = 'Domestic';
            $row['From City'] = $rlt['from_city'];
            $row['To City'] = $rlt['to_city'];
            $row['Departure Date'] = $this->safeDate($rlt['pickup_datetime_taxivaxi']);
            $this->setAssignColumns($row, $rlt['taxivaxi_assign_time']);
            $row['Booking Status'] = $this->clientBillingStatus($rlt['is_cancelled'], $rlt['bill_status']);
            $row['SPOC Name'] = $rlt['user_name'];
            $row['No Of Users'] = $rlt['no_of_seats'];
            $row['User Name'] = $this->getPassengerNames('people_train_bookings', $rlt['id']);
            $row['Train/ Flight/ Bus Name'] = $rlt['train_name'];
            $row['Quota Used'] = $rlt['quota'];
            $row['Seat Type'] = $rlt['coach_type_allocated'];
            $row['Total Price'] = $rlt['is_cancelled'] ? ($rlt['cancellation_charge'] + $rlt['surcharge']) : $rlt['total'];
            $row['Cancellation Charge'] = $rlt['is_cancelled'] ? $rlt['cancellation_charge'] : 'NA';
            $row['Management Fee'] = $rlt['taxivaxi_charge'];
            $row['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
            $amounts = $this->getClientBookingAmountColumns('Train', $rlt);
            $row['Reimbursement Amount'] = $amounts['reimbursement_amount'];
            $row['Sub Total'] = $rlt['sub_total'];
            $row['Taxable Amount'] = $amounts['taxable_amount'];
            $row['Base Amount'] = $amounts['base_amount'];
            $row['GST Amount'] = $amounts['gst_amount'];
            $row['Total'] = $amounts['total_amount'];
            $rows[] = $row;
        }
        return $rows;
    }

    private function getClientBusBookingRows($admin_id, $fromDate = '', $toDate = '')
    {
        $query = "SELECT b.admin_id,b.id,b.reference_no,b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.operator_name,b.taxivaxi_assign_time,b.ticket_number,b.bus_type_allocated,b.no_of_seats,b.billing_entity,u.user_name,i.id AS service_invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_cancelled,i.cancellation_charge,MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status
            FROM bus_bookings b
            INNER JOIN users u ON u.id = b.user_id
            LEFT JOIN bus_invoice i ON b.invoice_id = i.id
            LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE i.status NOT IN (8) AND b.is_assign = 1 AND b.admin_id = '$admin_id'" . $this->getClientBookingDateCondition('b.booking_datetime', $fromDate, $toDate) . "
            GROUP BY b.id ORDER BY b.id DESC";
        $sql = mysqli_query($this->db, $query);
        $rows = array(); $i = 0;
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $i++;
            $row = $this->baseClientBookingRow('Bus', $rlt, $i);
            $row['Booking ID'] = $rlt['reference_no'];
            $row['Usage Type'] = 'Bus';
            $row['Booking Date'] = $this->safeDate($rlt['booking_datetime']);
            $row['Trip Type'] = 'One Way';
            $row['Travel Type'] = 'Domestic';
            $row['From City'] = $rlt['pickup_city'];
            $row['To City'] = $rlt['drop_city'];
            $row['Departure Date'] = $this->safeDate($rlt['pickup_datetime_taxivaxi']);
            $this->setAssignColumns($row, $rlt['taxivaxi_assign_time']);
            $row['Booking Status'] = $this->clientBillingStatus($rlt['is_cancelled'], $rlt['bill_status']);
            $row['SPOC Name'] = $rlt['user_name'];
            $row['No Of Users'] = $rlt['no_of_seats'];
            $row['User Name'] = $this->getPassengerNames('people_bus_bookings', $rlt['id']);
            $row['Train/ Flight/ Bus Name'] = $rlt['operator_name'];
            $row['Train/ Flight/ Bus No'] = $rlt['ticket_number'];
            $row['Seat Type'] = $rlt['bus_type_allocated'];
            $row['Ticket Price'] = $rlt['total'];
            $row['Cancellation Charge'] = $rlt['is_cancelled'] ? $rlt['cancellation_charge'] : 'NA';
            $row['Management Fee'] = $rlt['taxivaxi_charge'];
            $row['GST (@ 18%)'] = $rlt['taxivaxi_tax_charge'];
            $amounts = $this->getClientBookingAmountColumns('Bus', $rlt);
            $row['Reimbursement Amount'] = $amounts['reimbursement_amount'];
            $row['Sub Total'] = $rlt['sub_total'];
            $row['Taxable Amount'] = $amounts['taxable_amount'];
            $row['Base Amount'] = $amounts['base_amount'];
            $row['GST Amount'] = $amounts['gst_amount'];
            $row['Total'] = $amounts['total_amount'];
            $rows[] = $row;
        }
        return $rows;
    }

    private function getClientCabBookingRows($admin_id, $fromDate = '', $toDate = '')
    {
        $query = "SELECT b.admin_id,b.id,b.reference_no AS booking_id,b.tour_type,c.name AS city,tt.name AS taxi_type,r.package_name,r.base_rate AS rate_base_rate,r.night_rate AS rate_night_rate,b.pickup_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.assign_date,b.is_invoice,b.no_of_seats,b.extra_driver_allowance,b.billing_entity,u.user_name,i.id AS service_invoice_id,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_hours_charge,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.total_ex_tax,i.sub_total,i.tax,i.taxivaxi_charge,i.taxivaxi_tax_charge,MAX(CASE WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status ELSE NULL END) AS bill_status
            FROM user_bookings ub
            INNER JOIN bookings b ON ub.booking_id = b.id
            LEFT JOIN cities c ON c.id = b.city_id
            LEFT JOIN taxi_types tt ON b.taxi_type_id = tt.id
            LEFT JOIN rates r ON b.rate_id = r.id
            LEFT JOIN users u ON u.id = ub.user_id
            LEFT JOIN invoice i ON i.booking_id = b.id
            LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
            WHERE i.status NOT IN (8) AND b.is_assign = 1 AND b.admin_id = '$admin_id'" . $this->getClientBookingDateCondition('b.booking_date', $fromDate, $toDate) . "
            GROUP BY b.id ORDER BY b.id DESC";
        $sql = mysqli_query($this->db, $query);
        $rows = array(); $i = 0;
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $i++;
            $row = $this->baseClientBookingRow('Cab', $rlt, $i);
            $row['Booking ID'] = $rlt['booking_id'];
            $row['Usage Type'] = 'Cab';
            $row['Booking Date'] = $this->safeDate($rlt['booking_date']);
            $row['Trip Type/ Package Name'] = $rlt['package_name'];
            $row['Travel Type'] = $this->getCabTravelType($rlt['tour_type']);
            $row['City'] = $rlt['city'];
            $row['Departure Date'] = $this->safeDate($rlt['pickup_datetime']);
            $row['Booking Status'] = ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2') ? 'Booking Cancelled' : 'Booking Confirmed';
            if ($rlt['bill_status'] !== null && $rlt['bill_status'] !== '') {
                $row['Booking Status'] = $this->clientBillingStatus(0, $rlt['bill_status']);
            }
            $this->setAssignColumns($row, $rlt['assign_date']);
            $row['SPOC Name'] = $rlt['user_name'];
            $row['No. Of Users'] = $rlt['no_of_seats'];
            $row['Vehicle Type'] = $rlt['taxi_type'];
            $row['User Name'] = $this->getPassengerNames('people_bookings', $rlt['id']);
            $row['Pickup Location'] = $rlt['pickup_location'];
            $row['Actual Pickup Date'] = ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') ? $this->safeDate($rlt['pickup_date']) : 'NA';
            $row['Actual Pickup Time'] = ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') ? $rlt['pickup_time'] : 'NA';
            $row['Drop Date'] = $this->safeDate($rlt['drop_date']);
            $row['Drop Time'] = $rlt['drop_time'];
            $row['Hours/Days Done'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['hours_done'] : '';
            $row['Allowed Hours'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['allowed_hrs'] : '';
            $row['Extra Hours'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['extra_hours'] : '';
            $row['Rate per Hour'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['hour_rate'] : '';
            $row['Start KM'] = $rlt['start_km'];
            $row['End KM'] = $rlt['end_km'];
            $row['Kms Done'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['kms_done'] : '';
            $row['Allowed Kms'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['allowed_kms'] : '';
            $row['Extra Kms'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['extra_kms'] : '';
            $row['Rate Per Km'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['km_rate'] : '';
            $row['Base Price'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['base_rate'] : '';
            $row['Extra Hour Charge'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['extra_hours_charge'] : '';
            $row['Extra Km Charge'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['extra_kms_charge'] : '';
            $regularDriverCharge = $rlt['extra_driver_allowance'] > 0 ? ($rlt['rate_night_rate'] * $rlt['hours_done']) : $rlt['driver'];
            $extraDriverCharge = $rlt['extra_driver_allowance'] > 0 ? (($rlt['extra_driver_allowance'] - $rlt['rate_night_rate']) * $rlt['hours_done']) : 0;
            $row['Regular Driver Charge'] = $regularDriverCharge;
            $row['Extra Driver Allowance'] = $extraDriverCharge;
            $row['Other Extras (Toll, Parking, etc.)'] = ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') ? $rlt['extras'] : '';
            $row['Total Base Amount'] = $rlt['base_rate'] + $rlt['extra_hours_charge'] + $rlt['extra_kms_charge'] + $regularDriverCharge + $extraDriverCharge + $rlt['extras'];
            $row['GST'] = $rlt['taxivaxi_tax_charge'] + $rlt['tax'];
            $row['Total Amount'] = $row['Total Base Amount'] + $row['GST'];
            $amounts = $this->getClientBookingAmountColumns('Cab', $rlt);
            $row['Reimbursement Amount'] = $amounts['reimbursement_amount'];
            $row['Sub Total'] = $rlt['sub_total'];
            $row['Taxable Amount'] = $amounts['taxable_amount'];
            $row['Base Amount'] = $amounts['base_amount'];
            $row['GST Amount'] = $amounts['gst_amount'];
            $row['Total'] = $amounts['total_amount'];
            $rows[] = $row;
        }
        return $rows;
    }

    private function baseClientBookingRow($serviceType, $rlt, $i)
    {
        return array(
            'Billing Entity' => isset($rlt['billing_entity']) ? $rlt['billing_entity'] : ''
        );
    }

    private function safeDate($date, $format = 'd-m-Y')
    {
        if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
            return '';
        }
        $ts = strtotime($date);
        return $ts ? date($format, $ts) : '';
    }

    private function setAssignColumns(&$row, $dateTime)
    {
        $row['Assign Date'] = '';
        $row['Assign Time'] = '';
        if (!empty($dateTime)) {
            $assign = explode(' ', $dateTime);
            $row['Assign Date'] = $this->safeDate($assign[0]);
            $row['Assign Time'] = isset($assign[1]) ? $assign[1] : '';
        }
    }

    private function clientBillingStatus($isCancelled, $billStatus)
    {
        $status = $isCancelled ? 'Booking Cancelled' : 'Booking Confirmed';
        if ($billStatus === '0' || $billStatus === 0) {
            $status = 'Billing Data sent for Verification';
        } else if ($billStatus == 1) {
            $status = 'Billing Data Verified';
        } else if ($billStatus == 2 || $billStatus == 3 || $billStatus == 4 || $billStatus == 6 || $billStatus == 7) {
            $status = 'Billed';
        }
        return $status;
    }

    private function getCabTravelType($tourType)
    {
        if ($tourType == '0') return 'Radio';
        if ($tourType == '1') return 'Local';
        if ($tourType == '2') return 'Outstation';
        return 'NA';
    }

    private function getPassengerNames($mappingTable, $bookingId)
    {
        $allowedTables = array('people_flight_bookings','people_hotel_bookings','people_train_bookings','people_bus_bookings','people_bookings');
        if (!in_array($mappingTable, $allowedTables)) {
            return '';
        }
        $bookingId = (int)$bookingId;
        $names = '';
        $sql = mysqli_query($this->db, "SELECT p.people_name,d.name AS designation
            FROM $mappingTable pb
            LEFT JOIN people p ON pb.people_id = p.id
            LEFT JOIN designations d ON d.id = p.designation
            WHERE pb.booking_id = '$bookingId'");
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $names .= $rlt['people_name'];
            if (!empty($rlt['designation'])) {
                $names .= ' (' . $rlt['designation'] . ')';
            }
            $names .= ', ';
        }
        return rtrim($names, ', ');
    }

    private function billingInvoiceColumns($serviceType, $bookingId, $invoiceId)
    {
        $bookingId = (int)$bookingId;
        $safeServiceType = mysqli_real_escape_string($this->db, (string)$serviceType);
        if ($bookingId <= 0) {
            return array('taxable'=>'','reimbursement'=>'','taxable_status'=>'','reimbursement_status'=>'','category'=>'Taxable');
        }

        $bookingTables = array('Cab'=>'bookings','Bus'=>'bus_bookings','Train'=>'train_bookings','Hotel'=>'hotel_bookings','Flight'=>'flight_bookings');
        if (!isset($bookingTables[$serviceType])) {
            return array('taxable'=>'','reimbursement'=>'','taxable_status'=>'','reimbursement_status'=>'','category'=>'Taxable');
        }

        $billIds = array();
        $bookingTable = $bookingTables[$serviceType];
        $bookingQuery = mysqli_query($this->db, "SELECT offline_bill_id FROM $bookingTable WHERE id='$bookingId' LIMIT 1");
        if ($bookingQuery && mysqli_num_rows($bookingQuery)) {
            $bookingRow = mysqli_fetch_assoc($bookingQuery);
            foreach (explode(',', (string)$bookingRow['offline_bill_id']) as $storedId) {
                if ((int)$storedId > 0) $billIds[(int)$storedId] = true;
            }
        }
        $mappingQuery = mysqli_query($this->db, "SELECT bill_offline_id FROM bills_offline_booking_mappings
            WHERE service_type='$safeServiceType' AND booking_id='$bookingId' AND is_active=1");
        if ($mappingQuery) {
            while ($mapping = mysqli_fetch_assoc($mappingQuery)) {
                if ((int)$mapping['bill_offline_id'] > 0) $billIds[(int)$mapping['bill_offline_id']] = true;
            }
        }

        $row = $this->offlineInvoiceReportColumns(implode(',', array_keys($billIds)));
        $taxable = trim((string)$row['taxable']);
        $reimbursement = trim((string)$row['reimbursement']);
        return array(
            'taxable' => $taxable,
            'reimbursement' => $reimbursement,
            'taxable_status' => (string)$row['taxable_status'],
            'reimbursement_status' => (string)$row['reimbursement_status'],
            'category' => $taxable !== '' ? 'Taxable' : ($reimbursement !== '' ? 'Reimbursement' : 'Taxable')
        );
    }

    private function offlineInvoiceReportColumns($offlineBillIds)
    {
        $ids = array();
        foreach (explode(',', (string)$offlineBillIds) as $id) {
            if ((int)$id > 0) $ids[(int)$id] = true;
        }
        if (!count($ids)) {
            return array('taxable'=>'','reimbursement'=>'','taxable_status'=>'','reimbursement_status'=>'');
        }
        $idList = implode(',', array_keys($ids));
        $query = mysqli_query($this->db, "SELECT
            GROUP_CONCAT(DISTINCT NULLIF(TRIM(tax_invoice_id),'') ORDER BY id SEPARATOR ', ') taxable,
            GROUP_CONCAT(DISTINCT NULLIF(TRIM(reimbursement_invoice_id),'') ORDER BY id SEPARATOR ', ') reimbursement,
            GROUP_CONCAT(DISTINCT CASE WHEN NULLIF(TRIM(tax_invoice_id),'') IS NOT NULL THEN CONCAT(tax_invoice_id,' - ',CASE status WHEN 0 THEN 'Review Pending' WHEN 1 THEN 'Verified' WHEN 2 THEN 'Unpaid' WHEN 3 THEN 'Partially Paid' WHEN 4 THEN 'Paid' WHEN 6 THEN 'Generated' WHEN 7 THEN 'DSC Completed' WHEN 11 THEN 'Approved' ELSE CONCAT('Status ',status) END) END ORDER BY id SEPARATOR ', ') taxable_status,
            GROUP_CONCAT(DISTINCT CASE WHEN NULLIF(TRIM(reimbursement_invoice_id),'') IS NOT NULL THEN CONCAT(reimbursement_invoice_id,' - ',CASE status WHEN 0 THEN 'Review Pending' WHEN 1 THEN 'Verified' WHEN 2 THEN 'Unpaid' WHEN 3 THEN 'Partially Paid' WHEN 4 THEN 'Paid' WHEN 6 THEN 'Generated' WHEN 7 THEN 'DSC Completed' WHEN 11 THEN 'Approved' ELSE CONCAT('Status ',status) END) END ORDER BY id SEPARATOR ', ') reimbursement_status
            FROM bills_offline WHERE id IN ($idList) AND is_deleted=0");
        if (!$query) {
            return array('taxable'=>'','reimbursement'=>'','taxable_status'=>'','reimbursement_status'=>'');
        }
        return mysqli_fetch_assoc($query);
    }
    

    private function getTaxiLastBookingDetails($admin_id){
        
        $query = "SELECT b.booking_date from bookings `b` INNER JOIN admins `a` ON a.id=b.admin_id where a.id=$admin_id ORDER BY b.booking_date DESC LIMIT 1";
 
        $sql=mysqli_query($this->db,$query);

        if(mysqli_num_rows($sql)>0){
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);              
            $booking_date=$rlt['booking_date'];
            $result['taxi_last_booking_month']= date('F',strtotime($booking_date));
            $result['taxi_last_booking_days']=$this->getLastBookingDays($booking_date);
        }

        return $result;
    }

    private function getTrainLastBookingDetails($admin_id){
        
        $query = "SELECT b.booking_datetime from train_bookings `b` INNER JOIN admins `a` ON a.id=b.admin_id where a.id=$admin_id ORDER BY b.booking_datetime DESC LIMIT 1";
 
        $sql=mysqli_query($this->db,$query);

        if(mysqli_num_rows($sql)>0){
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);              
            $booking_date=$rlt['booking_datetime'];
            $result['train_last_booking_month']= date('F',strtotime($booking_date));
            $result['train_last_booking_days']=$this->getLastBookingDays($booking_date);
        }
        return $result;
    }

    private function getBusLastBookingDetails($admin_id){
        
        $query = "SELECT b.booking_datetime from bus_bookings `b` INNER JOIN admins `a` ON a.id=b.admin_id where a.id=$admin_id ORDER BY b.booking_datetime DESC LIMIT 1";
 
        $sql=mysqli_query($this->db,$query);

        if(mysqli_num_rows($sql)>0){
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);              
            $booking_date=$rlt['booking_datetime'];
            $result['bus_last_booking_month']= date('F',strtotime($booking_date));
            $result['bus_last_booking_days']=$this->getLastBookingDays($booking_date);
        }
        return $result;
    }

    private function getHotelLastBookingDetails($admin_id){
        
        $query = "SELECT b.booking_date from hotel_bookings `b` INNER JOIN admins `a` ON a.id=b.admin_id where a.id=$admin_id ORDER BY b.booking_date DESC LIMIT 1";
 
        $sql=mysqli_query($this->db,$query);

        if(mysqli_num_rows($sql)>0){
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);              
            $booking_date=$rlt['booking_date'];
            $result['hotel_last_booking_month']= date('F',strtotime($booking_date));
            $result['hotel_last_booking_days']=$this->getLastBookingDays($booking_date);
        }
        return $result;
    }

    private function getFlightLastBookingDetails($admin_id){
        
        $query = "SELECT b.booking_datetime from flight_bookings `b` INNER JOIN admins `a` ON a.id=b.admin_id where a.id=$admin_id ORDER BY b.booking_datetime DESC LIMIT 1";
 
        $sql=mysqli_query($this->db,$query);

        if(mysqli_num_rows($sql)>0){
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);              
            $booking_date=$rlt['booking_datetime'];
            $result['flight_last_booking_month']= date('F',strtotime($booking_date));
            $result['flight_last_booking_days']=$this->getLastBookingDays($booking_date);
        }
        return $result;
    }

    private function getLastBookingDays($booking_date){
        $from_date=new DateTime($booking_date);
        $to_date=new DateTime(date('Y-m-d'));
        $interval=$from_date->diff($to_date);
        $days=$interval->days;
        return $days;
    }

    private function checkTaxivaxiAdmin($token_id) {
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
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['taxivaxi_admin_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    public function getFromAndToDate($year, $month)
    {
        $curr_year = date("Y");
        $curr_d = date("Y-m-d 23:59:59");
        $current_year = $year;
        $monthNo = $month;
        $prev_year = $current_year - 1;

        if ($monthNo == 0) {
            if ($curr_year == $current_year && (date("m") >= 4 && date("m") <= 12)) {
                $from_date = $current_year . '-04-01';
                $to_date = $current_year . '-12-31 23:59:59';
            } elseif ($curr_year == $$current_year && (date("m") >= 1 && date("m") <= 3)) {
                $from_date = $current_year . '-01-01';
                $to_date = $current_year . '-03-31 23:59:59';
            } else {
                $from_date = $current_year . '-04-01';
                $to_date = $curr_d;
            }
        } else {
            if ($monthNo == 1) {
                $from_date = $current_year . '-01-01';
                $to_date = $current_year . '-01-31 23:59:59';
            }

            if ($monthNo == 2) {
                $from_date = $current_year . '-02-01';
                $to_date = $current_year . '-02-29 23:59:59';
            }

            if ($monthNo == 3) {
                $from_date = $current_year . '-03-01';
                $to_date = $current_year . '-03-31 23:59:59';
            }

            if ($monthNo == 4) {
                $from_date = $current_year . '-04-01';
                $to_date = $current_year . '-04-30 23:59:59';
            }

            if ($monthNo == 5) {
                $from_date = $current_year . '-05-01';
                $to_date = $current_year . '-05-31 23:59:59';
            }

            if ($monthNo == 6) {
                $from_date = $current_year . '-06-01';
                $to_date = $current_year . '-06-30 23:59:59';
            }

            if ($monthNo == 7) {
                $from_date = $current_year . '-07-01';
                $to_date = $current_year . '-07-31 23:59:59';
            }

            if ($monthNo == 8) {
                $from_date = $current_year . '-08-01';
                $to_date = $current_year . '-08-31 23:59:59';
            }

            if ($monthNo == 9) {
                $from_date = $current_year . '-09-01';
                $to_date = $current_year . '-09-30 23:59:59';
            }

            if ($monthNo == 10) {
                $from_date = $current_year . '-10-01';
                $to_date = $current_year . '-10-31 23:59:59';
            }

            if ($monthNo == 11) {
                $from_date = $current_year . '-11-01';
                $to_date = $current_year . '-11-30 23:59:59';
            }

            if ($monthNo == 12) {
                $from_date = $current_year . '-12-01';
                $to_date = $current_year . '-12-31 23:59:59';
            }
        }
        return array('from_date' => $from_date, 'to_date' => $to_date);

    }
    
    public function getClientWiseAnalytics(){
        try {
           
           
            $token_id = $this->_request['access_token'];
            $rm_id = $this->checkTaxivaxiAdmin($token_id);

            $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username` from admins `a` 
            LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id WHERE (rm.id = '$rm_id' OR rm.manager_id = '$rm_id') group by a.id";
    
            $sql=mysqli_query($this->db,$query);
            
            $result=array();
    
            if(mysqli_num_rows($sql)>0){
                while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                    $admin_id=$rlt['id'];
                   
                    $query1="SELECT sum(b.bill_amount) `total_bill_amount` from admins `a` INNER JOIN bills `b` ON a.id=b.admin_id where a.id=$admin_id";
                    
                    $sql1=mysqli_query($this->db,$query1);
                    $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC);
                    $rlt['total_bill_amount']=$rlt1['total_bill_amount'];
                    $rlt['total_taxi_bookings']=$this->getTaxiBookings($admin_id);
                    $rlt['total_train_bookings']=$this->getTrainBookings($admin_id);
                    $rlt['total_bus_bookings']=$this->getBusBookings($admin_id);
                    $rlt['total_hotel_bookings']=$this->getHotelBookings($admin_id);
                    $rlt['total_flight_bookings']=$this->getFlightBookings($admin_id);
                    $result[]=$rlt;
                }
            }

            $this->handleSuccessResponse("data found Successfully.",$result);

        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
           
           
    }
    
    public function getServiceWiseAnalytics(){
        try {
           
            $token_id = $this->_request['access_token'];
            $this->checkTaxivaxiAdmin($token_id);

            $query = "SELECT st.id as service_id,st.service_name from service_types `st`where st.is_deleted = 0 ";
    
            $sql=mysqli_query($this->db,$query);
            
            $result=array();
    
            if(mysqli_num_rows($sql)>0){
                while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                    $service_id = $rlt['service_id'];
                    
                    if($service_id == '16'){
                        $rlt['total_bookings'] = $this->getTaxiBooking();
                    }else if($service_id == '5'){
                        $rlt['total_bookings'] = $this->getTrainBooking();
                    }else if($service_id == '4'){
                        $rlt['total_bookings'] = $this->getBusBooking();
                    }else if($service_id == '18'){
                        $rlt['total_bookings'] = $this->getHotelBooking();
                    }else if($service_id == '7'){
                        $rlt['total_bookings'] = $this->getFlightBooking();
                    }else if($service_id == '9'){
                        $rlt['total_bookings'] = $this->getWaterBottlesBooking();
                    }else if($service_id == '14'){
                        // $rlt['total_bookings'] = $this->getEventBooking();
                        $rlt['total_bookings'] = 0;
                    }else if($service_id == '20'){
                        $rlt['total_bookings'] = $this->getVisaBooking();
                    }else{
                        $rlt['total_bookings'] = 0;
                    }
                    
                    $result[]=$rlt;
                    
                }
            }

            $this->handleSuccessResponse("data found Successfully.",$result);

        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
           
    }
    
    public function getRMWiseAnalytics()
    {
        try {
            
            $token_id = $this->_request['access_token'];
            $this->checkTaxivaxiAdmin($token_id);

            $from_date = '2024-04-01';
            $to_date = '2025-04-01';

            $query = "SELECT rm.id as rm_id, 
                 GROUP_CONCAT(a.id) as admin_ids, 
                 GROUP_CONCAT(a.corporate_name) as corporate_names, 
                 COUNT(a.id) as admin_count, 
                 rm.email as rm_email, 
                 rm.contact_no as rm_contact, 
                 rm.username as username
                  FROM taxivaxi_admins rm
                  INNER JOIN admins a ON a.default_rm_id = rm.id 
                  WHERE (rm.id = '$rm_id' OR rm.manager_id = '$rm_id') 
                  GROUP BY rm.id";

    
            $sql=mysqli_query($this->db,$query);
            
            $result=array();
    
            if(mysqli_num_rows($sql)>0)
            {
                while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                    $rm_id=$rlt['rm_id'];
                    
                    if($rm_id)
                    {
                        
                        $total_taxi_bookings = 0;
                        $total_train_bookings = 0;
                        $total_bus_bookings = 0;
                        $total_hotel_bookings = 0;
                        $total_flight_bookings = 0;
                    
                        $rlt_taxi = $this->getRMTaxiBookings($rm_id, $from_date, $to_date);
                        $rlt_bus = $this->getRMBusBookings($rm_id, $from_date, $to_date);
                        $rlt_train = $this->getRMTrainBookings($rm_id, $from_date, $to_date);
                        $rlt_flight = $this->getRMFlightBookings($rm_id, $from_date, $to_date);
                        $rlt_hotel = $this->getRMHotelBookings($rm_id, $from_date, $to_date);
                        
                        
                        $rlt['total_taxi_bookings'] = $rlt_taxi['total_bookings'];
                        $rlt['total_train_bookings'] = $rlt_train['total_bookings'];
                        $rlt['total_bus_bookings'] = $rlt_bus['total_bookings'];
                        $rlt['total_hotel_bookings'] = $rlt_hotel['total_bookings'];
                        $rlt['total_flight_bookings'] = $rlt_flight['total_bookings'];

                        $rlt['total_client_price'] =  $rlt_taxi['total_client_amount'] + $rlt_bus['total_client_amount'] + $rlt_train['total_client_amount'] + $rlt_flight['total_client_amount'] + $rlt_hotel['total_client_amount'];

                        $rlt['total_vendor_price'] =  $rlt_taxi['total_vendor_amount'] + $rlt_bus['total_vendor_amount'] + $rlt_train['total_vendor_amount'] + $rlt_flight['total_vendor_amount'] + $rlt_hotel['total_vendor_amount'];
                        
                    }
                    
                    
                    
                    $result[]=$rlt;
                }
            }

            $this->handleSuccessResponse("data found Successfully.",$result);

        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
           
    }
    
    private function getClientBookingAmountColumns($serviceType, $rlt)
    {
        $adminId = isset($rlt['admin_id']) ? (int)$rlt['admin_id'] : 0;
        $total = isset($rlt['total']) ? (float)$rlt['total'] : 0;
        $totalExTax = isset($rlt['total_ex_tax']) ? (float)$rlt['total_ex_tax'] : 0;
        $extras = isset($rlt['extras']) ? (float)$rlt['extras'] : 0;
        $taxivaxiCharge = isset($rlt['taxivaxi_charge']) ? (float)$rlt['taxivaxi_charge'] : 0;
        $taxivaxiTaxCharge = isset($rlt['taxivaxi_tax_charge']) ? (float)$rlt['taxivaxi_tax_charge'] : 0;
        $tax = isset($rlt['tax']) ? (float)$rlt['tax'] : 0;
        $taxOnRoom = isset($rlt['tax_on_room']) ? (float)$rlt['tax_on_room'] : 0;
        $subTotal = isset($rlt['sub_total']) ? (float)$rlt['sub_total'] : 0;

        if ($serviceType == 'Cab') {
            $taxableAmount = $totalExTax + $extras + $taxivaxiCharge;
            return array(
                'reimbursement_amount' => number_format(0, 2, '.', ''),
                'taxable_amount' => number_format($taxableAmount, 2, '.', ''),
                'base_amount' => number_format($taxableAmount, 2, '.', ''),
                'gst_amount' => number_format($tax, 2, '.', ''),
                'total_amount' => number_format($subTotal, 2, '.', '')
            );
        }

        if ($adminId == 1) {
            $taxableAmount = $total + $taxivaxiCharge;
            return array(
                'reimbursement_amount' => number_format(0, 2, '.', ''),
                'taxable_amount' => number_format($taxableAmount, 2, '.', ''),
                'base_amount' => number_format($taxableAmount, 2, '.', ''),
                'gst_amount' => number_format($taxivaxiTaxCharge, 2, '.', ''),
                'total_amount' => number_format($subTotal, 2, '.', '')
            );
        }

        if ($serviceType == 'Hotel') {
            $taxableAmount = $total + $taxivaxiCharge;
            return array(
                'reimbursement_amount' => number_format(0, 2, '.', ''),
                'taxable_amount' => number_format($taxableAmount, 2, '.', ''),
                'base_amount' => number_format($taxableAmount, 2, '.', ''),
                'gst_amount' => number_format($taxOnRoom + $taxivaxiTaxCharge, 2, '.', ''),
                'total_amount' => number_format($subTotal, 2, '.', '')
            );
        }

        return array(
            'reimbursement_amount' => number_format($total, 2, '.', ''),
            'taxable_amount' => number_format($taxivaxiCharge, 2, '.', ''),
            'base_amount' => number_format($total + $taxivaxiCharge, 2, '.', ''),
            'gst_amount' => number_format($taxivaxiTaxCharge, 2, '.', ''),
            'total_amount' => number_format($subTotal, 2, '.', '')
        );
    }
    
    

    private function handleSuccessResponse($message,$data){
        $response = array('success' => "1", 'message' => $message,'data'=>$data);
        $this->response($this->json($response), 200);
    }

    private function handleException($message){
        $response = array('success' => "0", 'message' => $message);
        $this->response($this->json($response), 200);
    }

    private function handleErrorResponse($error){
        $response = array('success' => "0", 'error' => $error);
        $this->response($this->json($response), 200);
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
    
    public function getSalesRmDashboardData()
    {
        try {
            $token_id = $this->_request['access_token'];
            $rm_id = $this->checkTaxivaxiAdmin($token_id);

            // Check if current user is super admin
            $userSql = mysqli_query($this->db, "SELECT id, username, is_super_admin, manager_id FROM taxivaxi_admins WHERE id = '$rm_id' LIMIT 1");
            $userData = mysqli_fetch_array($userSql, MYSQLI_ASSOC);
            $is_super_admin = ($userData && (int)$userData['is_super_admin'] === 1);

            // Fetch list of active RMs (for dropdown filter if super admin)
            $rmsList = array();
            $rmSql = mysqli_query($this->db, "SELECT id, username, email FROM taxivaxi_admins WHERE status = 1 ORDER BY username ASC");
            if ($rmSql && mysqli_num_rows($rmSql) > 0) {
                while ($rmRow = mysqli_fetch_array($rmSql, MYSQLI_ASSOC)) {
                    $rmsList[] = array(
                        'id' => $rmRow['id'],
                        'username' => $rmRow['username'],
                        'email' => $rmRow['email']
                    );
                }
            }

            // Read filter parameters
            $filter_type = !empty($this->_request['filter_type']) ? trim((string)$this->_request['filter_type']) : 'yearly';
            $year = !empty($this->_request['year']) ? (int)$this->_request['year'] : (int)date('Y');
            $month = !empty($this->_request['month']) ? (int)$this->_request['month'] : (int)date('m');
            $quarter = !empty($this->_request['quarter']) ? trim((string)$this->_request['quarter']) : 'Q1';
            $from_date_input = !empty($this->_request['from_date']) ? trim((string)$this->_request['from_date']) : '';
            $to_date_input = !empty($this->_request['to_date']) ? trim((string)$this->_request['to_date']) : '';
            $selected_rm = isset($this->_request['filter_rm_id']) ? trim((string)$this->_request['filter_rm_id']) : ($is_super_admin ? 'all' : (string)$rm_id);

            $clientWhere = "a.is_deleted = 0";
            if (!$is_super_admin) {
                $selected_rm = (string)(int)$rm_id;
            } elseif (is_numeric($selected_rm)) {
                $selected_rm = (string)(int)$selected_rm;
            } else {
                $selected_rm = 'all';
            }
            if ($selected_rm !== 'all') {
                $clientWhere .= " AND FIND_IN_SET('$selected_rm', REPLACE(a.default_rm_id, ' ', '')) > 0";
            }

            // Fast-track AJAX request for Red Flag Bills
            if (!empty($this->_request['ajax_red_flag'])) {
                $rf_year = !empty($this->_request['rf_year']) ? (int)$this->_request['rf_year'] : (int)date('Y');
                $rf_month = isset($this->_request['rf_month']) && $this->_request['rf_month'] !== '' ? $this->_request['rf_month'] : (string)(int)date('m');
                $red_flag_bills = $this->getRedFlagBills($rf_year, $rf_month, $clientWhere);
                $this->handleSuccessResponse("Red flag bills fetched successfully.", array(
                    'red_flag_bills' => $red_flag_bills,
                    'filters' => array(
                        'rf_year' => $rf_year,
                        'rf_month' => $rf_month
                    )
                ));
                return;
            }

            // Fast-track AJAX request for Credit Table
            if (!empty($this->_request['ajax_credit_table'])) {
                $credit_clients = $this->getCreditLimitData($clientWhere);
                $this->handleSuccessResponse("Credit table fetched successfully.", array(
                    'credit_limit_clients' => $credit_clients
                ));
                return;
            }

            // Determine date bounds
            if ($filter_type === 'monthly') {
                $from_date = sprintf('%04d-%02d-01 00:00:00', $year, $month);
                $last_day = (int)date('t', strtotime(sprintf('%04d-%02d-01', $year, $month)));
                $to_date = sprintf('%04d-%02d-%02d 23:59:59', $year, $month, $last_day);
            } elseif ($filter_type === 'quarterly') {
                if ($quarter === 'Q1') {
                    $from_date = $year . '-01-01 00:00:00';
                    $to_date = $year . '-03-31 23:59:59';
                } elseif ($quarter === 'Q2') {
                    $from_date = $year . '-04-01 00:00:00';
                    $to_date = $year . '-06-30 23:59:59';
                } elseif ($quarter === 'Q3') {
                    $from_date = $year . '-07-01 00:00:00';
                    $to_date = $year . '-09-30 23:59:59';
                } else {
                    $from_date = $year . '-10-01 00:00:00';
                    $to_date = $year . '-12-31 23:59:59';
                }
            } elseif ($filter_type === 'custom') {
                $from_date = !empty($from_date_input) ? $from_date_input . ' 00:00:00' : $year . '-01-01 00:00:00';
                $to_date = !empty($to_date_input) ? $to_date_input . ' 23:59:59' : $year . '-12-31 23:59:59';
            } else { // yearly
                $from_date = $year . '-01-01 00:00:00';
                $to_date = $year . '-12-31 23:59:59';
            }

            $clientQuery = "SELECT a.id, a.corporate_name, a.default_rm_id, a.is_active, a.is_deleted, ta.username AS rm_name
                FROM admins `a`
                LEFT JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id
                WHERE $clientWhere
                GROUP BY a.id
                ORDER BY a.corporate_name ASC";
            $clientSql = mysqli_query($this->db, $clientQuery);

            $rmNameMap = array();
            $allRmSql = mysqli_query($this->db, "SELECT id, username FROM taxivaxi_admins");
            if ($allRmSql) {
                while ($rmRow = mysqli_fetch_array($allRmSql, MYSQLI_ASSOC)) {
                    $rmNameMap[(string)(int)$rmRow['id']] = trim((string)$rmRow['username']);
                }
            }

            $allClients = array();
            $adminIds = array();
            $total_clients = 0;
            $active_clients = 0;

            if ($clientSql && mysqli_num_rows($clientSql) > 0) {
                while ($r = mysqli_fetch_array($clientSql, MYSQLI_ASSOC)) {
                    $rmNamesOrdered = array();
                    foreach (explode(',', (string)$r['default_rm_id']) as $singleRmId) {
                        $cleanRmId = (string)(int)trim($singleRmId);
                        if ($cleanRmId !== '0' && isset($rmNameMap[$cleanRmId]) && $rmNameMap[$cleanRmId] !== '' && !in_array($rmNameMap[$cleanRmId], $rmNamesOrdered, true)) {
                            $rmNamesOrdered[] = $rmNameMap[$cleanRmId];
                        }
                    }
                    if (!empty($rmNamesOrdered)) {
                        $r['rm_name'] = implode(', ', $rmNamesOrdered);
                    }
                    $allClients[$r['id']] = $r;
                    $adminIds[] = (int)$r['id'];
                    $total_clients++;
                    if ((int)$r['is_active'] === 1) {
                        $active_clients++;
                    }
                }
            }

            if (empty($adminIds)) {
                $emptyData = array(
                    'kpis' => array(
                        'total_clients' => 0,
                        'active_clients' => 0,
                        'inactive_clients_3m' => 0,
                        'total_bookings' => 0,
                        'total_revenue' => 0.0,
                        'avg_rev_per_client' => 0.0
                    ),
                    'top_clients' => array(),
                    'new_clients_performance' => array(),
                    'red_flag_bills' => array(),
                    'filters' => array(
                        'filter_type' => $filter_type,
                        'year' => $year,
                        'month' => $month,
                        'quarter' => $quarter,
                        'rf_year' => $year,
                        'rf_month' => $month,
                        'from_date' => substr($from_date, 0, 10),
                        'to_date' => substr($to_date, 0, 10),
                        'filter_rm_id' => $selected_rm,
                        'is_super_admin' => $is_super_admin,
                        'rms_list' => $rmsList
                    )
                );
                $this->handleSuccessResponse("Dashboard data fetched successfully.", $emptyData);
                return;
            }

            $adminIdStr = implode(',', $adminIds);

            // Inactive clients (active clients with 0 bookings in last 90 days across 5 core services)
            $inactiveSql = "SELECT COUNT(DISTINCT a.id) AS inactive_cnt
                FROM admins `a`
                LEFT JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id
                WHERE $clientWhere AND a.is_active = 1
                AND NOT EXISTS (SELECT 1 FROM flight_bookings fb WHERE fb.admin_id = a.id AND fb.booking_datetime >= DATE_SUB(NOW(), INTERVAL 90 DAY))
                AND NOT EXISTS (SELECT 1 FROM hotel_bookings hb WHERE hb.admin_id = a.id AND hb.booking_date >= DATE_SUB(NOW(), INTERVAL 90 DAY))
                AND NOT EXISTS (SELECT 1 FROM bookings cb WHERE cb.admin_id = a.id AND cb.booking_date >= DATE_SUB(NOW(), INTERVAL 90 DAY))
                AND NOT EXISTS (SELECT 1 FROM train_bookings tb WHERE tb.admin_id = a.id AND tb.booking_datetime >= DATE_SUB(NOW(), INTERVAL 90 DAY))
                AND NOT EXISTS (SELECT 1 FROM bus_bookings bb WHERE bb.admin_id = a.id AND bb.booking_datetime >= DATE_SUB(NOW(), INTERVAL 90 DAY))";
            $inactiveRes = mysqli_query($this->db, $inactiveSql);
            $inactiveRow = $inactiveRes ? mysqli_fetch_array($inactiveRes, MYSQLI_ASSOC) : null;
            $inactive_clients_3m = $inactiveRow ? (int)$inactiveRow['inactive_cnt'] : 0;

            // 1. Flights
            $flights = array();
            $fRes = mysqli_query($this->db, "SELECT fb.admin_id, COUNT(fb.id) AS cnt, COALESCE(SUM(fi.sub_total), 0) AS amt,
                COALESCE(SUM(CASE WHEN fi.id IS NOT NULL THEN (IFNULL(fi.sub_total, 0) - IFNULL(fi.paid_by_taxivaxi, 0) - IFNULL(fi.taxivaxi_tax_charge, 0)) ELSE 0 END), 0) AS profit
                FROM flight_bookings `fb`
                LEFT JOIN flight_invoice `fi` ON fb.id = fi.booking_id
                WHERE fb.admin_id IN ($adminIdStr) AND fb.booking_datetime BETWEEN '$from_date' AND '$to_date'
                GROUP BY fb.admin_id");
            if ($fRes) {
                while ($r = mysqli_fetch_array($fRes, MYSQLI_ASSOC)) {
                    $flights[$r['admin_id']] = array('cnt' => (int)$r['cnt'], 'amt' => (float)$r['amt'], 'profit' => (float)$r['profit']);
                }
            }

            // 2. Hotels
            $hotels = array();
            $hRes = mysqli_query($this->db, "SELECT hb.admin_id, COUNT(hb.id) AS cnt, COALESCE(SUM(hi.sub_total), 0) AS amt,
                COALESCE(SUM(
                    IFNULL(hi.total_ex_tax, 0) - IFNULL(hi.paid_by_taxivaxi, 0) /
                    CASE
                        WHEN hi.is_vendor_gst_applicable = '1' AND hi.vendor_room_nights > 0 THEN
                            CASE
                                WHEN hb.dep_datetime >= '2025-09-22' THEN
                                    CASE WHEN hi.paid_by_taxivaxi / hi.vendor_room_nights > 7875 THEN 1.18 ELSE 1 END
                                WHEN hi.paid_by_taxivaxi / hi.vendor_room_nights > 8400 THEN 1.18
                                ELSE 1.12
                            END
                        ELSE 1
                    END
                ), 0) AS profit
                FROM hotel_bookings `hb`
                LEFT JOIN hotel_invoice `hi` ON hb.id = hi.booking_id
                WHERE hb.admin_id IN ($adminIdStr) AND hb.booking_date BETWEEN '$from_date' AND '$to_date'
                GROUP BY hb.admin_id");
            if ($hRes) {
                while ($r = mysqli_fetch_array($hRes, MYSQLI_ASSOC)) {
                    $hotels[$r['admin_id']] = array('cnt' => (int)$r['cnt'], 'amt' => (float)$r['amt'], 'profit' => (float)$r['profit']);
                }
            }

            // 3. Cabs / Taxis
            $cabs = array();
            $cRes = mysqli_query($this->db, "SELECT cb.admin_id, COUNT(cb.id) AS cnt, COALESCE(SUM(ci.sub_total), 0) AS amt,
                COALESCE(SUM(CASE WHEN ci.id IS NOT NULL THEN IFNULL(ci.total, 0) - IFNULL(osi.amount_payable, 0) ELSE 0 END), 0) AS profit
                FROM bookings `cb`
                LEFT JOIN invoice `ci` ON cb.id = ci.booking_id
                LEFT JOIN operator_self_invoices `osi` ON osi.booking_id = cb.id
                WHERE cb.admin_id IN ($adminIdStr) AND cb.booking_date BETWEEN '$from_date' AND '$to_date'
                GROUP BY cb.admin_id");
            if ($cRes) {
                while ($r = mysqli_fetch_array($cRes, MYSQLI_ASSOC)) {
                    $cabs[$r['admin_id']] = array('cnt' => (int)$r['cnt'], 'amt' => (float)$r['amt'], 'profit' => (float)$r['profit']);
                }
            }

            // 4. Trains
            $trains = array();
            $tRes = mysqli_query($this->db, "SELECT tb.admin_id, COUNT(tb.id) AS cnt, COALESCE(SUM(ti.sub_total), 0) AS amt,
                COALESCE(SUM(CASE WHEN ti.id IS NOT NULL THEN IFNULL(ti.taxivaxi_charge, 0) ELSE 0 END), 0) AS profit
                FROM train_bookings `tb`
                LEFT JOIN train_invoice `ti` ON tb.id = ti.booking_id
                WHERE tb.admin_id IN ($adminIdStr) AND tb.booking_datetime BETWEEN '$from_date' AND '$to_date'
                GROUP BY tb.admin_id");
            if ($tRes) {
                while ($r = mysqli_fetch_array($tRes, MYSQLI_ASSOC)) {
                    $trains[$r['admin_id']] = array('cnt' => (int)$r['cnt'], 'amt' => (float)$r['amt'], 'profit' => (float)$r['profit']);
                }
            }

            // 5. Buses
            $buses = array();
            $bRes = mysqli_query($this->db, "SELECT bb.admin_id, COUNT(bb.id) AS cnt, COALESCE(SUM(bi.sub_total), 0) AS amt,
                COALESCE(SUM(CASE WHEN bi.id IS NOT NULL THEN
                    IFNULL(bi.total, 0)
                    + CASE WHEN IFNULL(bi.operator_commission_is_percent, 0) = 1
                        THEN (IFNULL(bi.operator_commission, 0) * IFNULL(bi.operator_total, 0)) / 100
                        ELSE IFNULL(bi.operator_commission, 0)
                    END
                    - IFNULL(bi.operator_total, 0)
                    ELSE 0 END), 0) AS profit
                FROM bus_bookings `bb`
                LEFT JOIN bus_invoice `bi` ON bb.id = bi.booking_id
                WHERE bb.admin_id IN ($adminIdStr) AND bb.booking_datetime BETWEEN '$from_date' AND '$to_date'
                GROUP BY bb.admin_id");
            if ($bRes) {
                while ($r = mysqli_fetch_array($bRes, MYSQLI_ASSOC)) {
                    $buses[$r['admin_id']] = array('cnt' => (int)$r['cnt'], 'amt' => (float)$r['amt'], 'profit' => (float)$r['profit']);
                }
            }

            // 6. VISA & FRRO
            $visaFrro = array();
            $vRes = mysqli_query($this->db, "SELECT vb.admin_id, COUNT(vb.id) AS cnt, COALESCE(SUM(vb.total_payable), 0) AS amt,
                COALESCE(SUM(IFNULL(vb.total_payable, 0) - IFNULL(vb.paid_by_taxivaxi, 0) - IFNULL(vb.service_fees, 0)), 0) AS profit
                FROM visa_bookings `vb`
                WHERE vb.admin_id IN ($adminIdStr) AND vb.booking_datetime BETWEEN '$from_date' AND '$to_date'
                GROUP BY vb.admin_id");
            if ($vRes) {
                while ($r = mysqli_fetch_array($vRes, MYSQLI_ASSOC)) {
                    $visaFrro[$r['admin_id']] = array('cnt' => (int)$r['cnt'], 'amt' => (float)$r['amt'], 'profit' => (float)$r['profit']);
                }
            }

            $frRes = mysqli_query($this->db, "SELECT frb.admin_id, COUNT(frb.id) AS cnt, COALESCE(SUM(fri.sub_total), 0) AS amt
                FROM frro_bookings `frb`
                LEFT JOIN frro_invoice `fri` ON frb.id = fri.booking_id
                WHERE frb.admin_id IN ($adminIdStr) AND frb.booking_datetime BETWEEN '$from_date' AND '$to_date'
                GROUP BY frb.admin_id");
            if ($frRes) {
                while ($r = mysqli_fetch_array($frRes, MYSQLI_ASSOC)) {
                    $aid = $r['admin_id'];
                    if (!isset($visaFrro[$aid])) {
                        $visaFrro[$aid] = array('cnt' => 0, 'amt' => 0.0, 'profit' => 0.0);
                    }
                    $visaFrro[$aid]['cnt'] += (int)$r['cnt'];
                    $visaFrro[$aid]['amt'] += (float)$r['amt'];
                }
            }

            // Aggregate metrics per client
            $topClients = array();
            $total_period_bookings = 0;
            $total_period_revenue = 0.0;

            foreach ($allClients as $aid => $client) {
                $fCnt = isset($flights[$aid]) ? $flights[$aid]['cnt'] : 0;
                $fAmt = isset($flights[$aid]) ? $flights[$aid]['amt'] : 0.0;
                $fProfit = isset($flights[$aid]) ? $flights[$aid]['profit'] : 0.0;
                $hCnt = isset($hotels[$aid]) ? $hotels[$aid]['cnt'] : 0;
                $hAmt = isset($hotels[$aid]) ? $hotels[$aid]['amt'] : 0.0;
                $hProfit = isset($hotels[$aid]) ? $hotels[$aid]['profit'] : 0.0;
                $cCnt = isset($cabs[$aid]) ? $cabs[$aid]['cnt'] : 0;
                $cAmt = isset($cabs[$aid]) ? $cabs[$aid]['amt'] : 0.0;
                $cProfit = isset($cabs[$aid]) ? $cabs[$aid]['profit'] : 0.0;
                $tCnt = isset($trains[$aid]) ? $trains[$aid]['cnt'] : 0;
                $tAmt = isset($trains[$aid]) ? $trains[$aid]['amt'] : 0.0;
                $tProfit = isset($trains[$aid]) ? $trains[$aid]['profit'] : 0.0;
                $bCnt = isset($buses[$aid]) ? $buses[$aid]['cnt'] : 0;
                $bAmt = isset($buses[$aid]) ? $buses[$aid]['amt'] : 0.0;
                $bProfit = isset($buses[$aid]) ? $buses[$aid]['profit'] : 0.0;
                $vCnt = isset($visaFrro[$aid]) ? $visaFrro[$aid]['cnt'] : 0;
                $vAmt = isset($visaFrro[$aid]) ? $visaFrro[$aid]['amt'] : 0.0;
                $vProfit = isset($visaFrro[$aid]) ? $visaFrro[$aid]['profit'] : 0.0;

                $clientTotCnt = $fCnt + $hCnt + $cCnt + $tCnt + $bCnt + $vCnt;
                $clientTotAmt = $fAmt + $hAmt + $cAmt + $tAmt + $bAmt + $vAmt;
                $clientGrossProfit = $fProfit + $hProfit + $cProfit + $tProfit + $bProfit + $vProfit;

                $total_period_bookings += $clientTotCnt;
                $total_period_revenue += $clientTotAmt;

                // Add to client list
                $topClients[] = array(
                    'admin_id' => $aid,
                    'client_name' => $client['corporate_name'],
                    'rm_name' => !empty($client['rm_name']) ? $client['rm_name'] : 'N/A',
                    'flights_cnt' => $fCnt,
                    'flights_amt' => $fAmt,
                    'flights_profit' => round($fProfit, 2),
                    'hotels_cnt' => $hCnt,
                    'hotels_amt' => $hAmt,
                    'hotels_profit' => round($hProfit, 2),
                    'cabs_cnt' => $cCnt,
                    'cabs_amt' => $cAmt,
                    'cabs_profit' => round($cProfit, 2),
                    'trains_cnt' => $tCnt,
                    'trains_amt' => $tAmt,
                    'trains_profit' => round($tProfit, 2),
                    'buses_cnt' => $bCnt,
                    'buses_amt' => $bAmt,
                    'buses_profit' => round($bProfit, 2),
                    'visa_frro_cnt' => $vCnt,
                    'visa_frro_amt' => $vAmt,
                    'visa_frro_profit' => round($vProfit, 2),
                    'total_cnt' => $clientTotCnt,
                    'total_amt' => $clientTotAmt,
                    'gross_profit' => round($clientGrossProfit, 2)
                );
            }

            // Sort by total booking count DESC, then total revenue DESC, then gross profit DESC
            usort($topClients, function($a, $b) {
                if ($b['total_cnt'] !== $a['total_cnt']) {
                    return $b['total_cnt'] <=> $a['total_cnt'];
                }
                if ($b['total_amt'] !== $a['total_amt']) {
                    return $b['total_amt'] <=> $a['total_amt'];
                }
                return $b['gross_profit'] <=> $a['gross_profit'];
            });

            // Assign rank
            foreach ($topClients as $idx => &$tc) {
                $tc['rank'] = $idx + 1;
            }
            unset($tc);

            // Keep Top 5 ranked first, followed by all remaining clients in the table
            $allRankedClients = $topClients;

            $avg_rev_per_client = $active_clients > 0 ? ($total_period_revenue / $active_clients) : 0.0;

            // Compute New Client Performance with explicit or default period filters
            $nc_year = !empty($this->_request['nc_year']) ? (int)$this->_request['nc_year'] : $year;
            $nc_month = !empty($this->_request['nc_month']) ? (int)$this->_request['nc_month'] : (
                $filter_type === 'monthly' ? $month : (int)date('m')
            );
            $nc_quarter = !empty($this->_request['nc_quarter']) ? trim((string)$this->_request['nc_quarter']) : (
                $filter_type === 'quarterly' ? $quarter : ''
            );
            if (empty($nc_quarter)) {
                if ($nc_month >= 4 && $nc_month <= 6) {
                    $nc_quarter = 'Q1';
                } elseif ($nc_month >= 7 && $nc_month <= 9) {
                    $nc_quarter = 'Q2';
                } elseif ($nc_month >= 10 && $nc_month <= 12) {
                    $nc_quarter = 'Q3';
                } else {
                    $nc_quarter = 'Q4';
                }
            }

            $new_clients_performance = $this->computeNewClientsPerformance($nc_year, $nc_month, $nc_quarter, $filter_type, $from_date, $to_date, $clientWhere);

            // Compute Red Flag Bills (bills_offline overdue & unpaid)
            $rf_year = !empty($this->_request['rf_year']) ? (int)$this->_request['rf_year'] : (int)date('Y');
            $rf_month = isset($this->_request['rf_month']) && $this->_request['rf_month'] !== '' ? $this->_request['rf_month'] : (string)(int)date('m');
            $red_flag_bills = $this->getRedFlagBills($rf_year, $rf_month, $clientWhere);

            // Compute Credit Limit Clients Data
            $credit_limit_clients = $this->getCreditLimitData($clientWhere);

            // Compute Client Exposure Data (Billed, Unbilled, Credit Allowed, Pending, Total)
            $client_exposure_data = $this->getClientExposureData($clientWhere);

            $output = array(
                'kpis' => array(
                    'total_clients' => $total_clients,
                    'active_clients' => $active_clients,
                    'inactive_clients_3m' => $inactive_clients_3m,
                    'total_bookings' => $total_period_bookings,
                    'total_revenue' => $total_period_revenue,
                    'avg_rev_per_client' => $avg_rev_per_client
                ),
                'top_clients' => $allRankedClients,
                'new_clients_performance' => $new_clients_performance,
                'red_flag_bills' => $red_flag_bills,
                'credit_limit_clients' => $credit_limit_clients,
                'client_exposure_data' => $client_exposure_data,
                'filters' => array(
                    'filter_type' => $filter_type,
                    'year' => $year,
                    'month' => $month,
                    'quarter' => $quarter,
                    'nc_year' => $nc_year,
                    'nc_month' => $nc_month,
                    'nc_quarter' => $nc_quarter,
                    'rf_year' => $rf_year,
                    'rf_month' => $rf_month,
                    'from_date' => substr($from_date, 0, 10),
                    'to_date' => substr($to_date, 0, 10),
                    'filter_rm_id' => $selected_rm,
                    'is_super_admin' => $is_super_admin,
                    'rms_list' => $rmsList
                )
            );

            $this->handleSuccessResponse("Dashboard data fetched successfully.", $output);

        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
    }
    
    private function computeNewClientsPerformance($year, $month, $quarter, $filter_type, $from_date_input, $to_date_input, $clientWhere = 'a.is_deleted = 0')
    {
        $y = (int)$year > 0 ? (int)$year : (int)date('Y');
        $m = (int)$month > 0 ? (int)$month : (int)date('m');

        // 1. Monthly bounds
        $m_from = sprintf('%04d-%02d-01 00:00:00', $y, $m);
        $m_last_day = (int)date('t', strtotime($m_from));
        $m_to = sprintf('%04d-%02d-%02d 23:59:59', $y, $m, $m_last_day);
        $m_sub_label = date('01 M Y', strtotime($m_from)) . ' - ' . date('t M Y', strtotime($m_from));

        // Determine Financial Year bounds starting 1 Apr:
        // If selected month is Jan-Mar ($m <= 3), FY started on 1 Apr of ($y - 1).
        // If selected month is Apr-Dec ($m >= 4), FY started on 1 Apr of $y.
        if ($m <= 3) {
            $fy_start_y = $y - 1;
            $fy_end_y = $y;
        } else {
            $fy_start_y = $y;
            $fy_end_y = $y + 1;
        }

        // 2. Financial Quarters (starting 1 Apr):
        // Q1: 01 Apr - 30 Jun (of FY start year)
        // Q2: 01 Jul - 30 Sep (of FY start year)
        // Q3: 01 Oct - 31 Dec (of FY start year)
        // Q4: 01 Jan - 31 Mar (of FY end year)
        if ($quarter === 'Q1') {
            $q_from = sprintf('%04d-04-01 00:00:00', $fy_start_y);
            $q_to = sprintf('%04d-06-30 23:59:59', $fy_start_y);
            $q_name = 'Q1 (Apr - Jun)';
        } elseif ($quarter === 'Q2') {
            $q_from = sprintf('%04d-07-01 00:00:00', $fy_start_y);
            $q_to = sprintf('%04d-09-30 23:59:59', $fy_start_y);
            $q_name = 'Q2 (Jul - Sep)';
        } elseif ($quarter === 'Q3') {
            $q_from = sprintf('%04d-10-01 00:00:00', $fy_start_y);
            $q_to = sprintf('%04d-12-31 23:59:59', $fy_start_y);
            $q_name = 'Q3 (Oct - Dec)';
        } else { // Q4
            $quarter = 'Q4';
            $q_from = sprintf('%04d-01-01 00:00:00', $fy_end_y);
            $q_to = sprintf('%04d-03-31 23:59:59', $fy_end_y);
            $q_name = 'Q4 (Jan - Mar)';
        }
        $q_sub_label = $q_name . ' (' . date('d M Y', strtotime($q_from)) . ' - ' . date('d M Y', strtotime($q_to)) . ')';

        // 3. Annually bounds (Financial Year Cycle starting 1 Apr to 31 Mar)
        $fy_from = sprintf('%04d-04-01 00:00:00', $fy_start_y);
        $fy_to = sprintf('%04d-03-31 23:59:59', $fy_end_y);
        $fy_sub_label = 'FY ' . $fy_start_y . '-' . substr((string)$fy_end_y, -2) . ' (01 Apr ' . $fy_start_y . ' - 31 Mar ' . $fy_end_y . ')';

        $result = array(
            'monthly' => $this->calculateNewClientPeriodData($m_from, $m_to, 'Monthly', $m_sub_label, $clientWhere),
            'quarterly' => $this->calculateNewClientPeriodData($q_from, $q_to, 'Quarterly', $q_sub_label, $clientWhere),
            'annually' => $this->calculateNewClientPeriodData($fy_from, $fy_to, 'Annually', $fy_sub_label, $clientWhere)
        );

        if ($filter_type === 'custom' && !empty($from_date_input) && !empty($to_date_input)) {
            $c_from = $from_date_input . (strlen($from_date_input) == 10 ? ' 00:00:00' : '');
            $c_to = $to_date_input . (strlen($to_date_input) == 10 ? ' 23:59:59' : '');
            $c_sub = date('d M Y', strtotime($c_from)) . ' - ' . date('d M Y', strtotime($c_to));
            $result['custom'] = $this->calculateNewClientPeriodData($c_from, $c_to, 'Custom Period', $c_sub, $clientWhere);
        }

        return $result;
    }
	


  private function calculateNewClientPeriodData($start, $end, $title, $subTitle, $clientWhere = 'a.is_deleted = 0')
    {
        $clientsQuery = "SELECT a.id, a.corporate_name,
            COALESCE(NULLIF(a.contact_name, ''), u.user_name, 'N/A') AS spoc_name,
            COALESCE(NULLIF(a.contact_no, ''), u.user_contact, a.billing_contact, 'N/A') AS spoc_contact,
            COALESCE(NULLIF(a.email, ''), u.email, '') AS spoc_email,
            a.created
            FROM admins a
            LEFT JOIN users u ON a.id = u.admin_id
            WHERE $clientWhere AND a.created BETWEEN '$start' AND '$end'
            GROUP BY a.id
            ORDER BY a.created DESC";
        $clientsSql = mysqli_query($this->db, $clientsQuery);

        $clientMap = array();
        $clientIds = array();
        if ($clientsSql && mysqli_num_rows($clientsSql) > 0) {
            while ($cRow = mysqli_fetch_array($clientsSql, MYSQLI_ASSOC)) {
                $cId = (int)$cRow['id'];
                $clientMap[$cId] = array(
                    'id' => $cId,
                    'corporate_name' => $cRow['corporate_name'],
                    'spoc_name' => !empty($cRow['spoc_name']) ? $cRow['spoc_name'] : 'N/A',
                    'spoc_contact' => !empty($cRow['spoc_contact']) ? $cRow['spoc_contact'] : 'N/A',
                    'spoc_email' => !empty($cRow['spoc_email']) ? $cRow['spoc_email'] : '',
                    'created' => $cRow['created'],
                    'rev' => 0.0,
                    'bookings' => 0
                );
                $clientIds[] = $cId;
            }
        }

        $count = count($clientMap);
        if ($count === 0) {
            return array(
                'title' => $title,
                'sub_title' => $subTitle,
                'from_date' => $start,
                'to_date' => $end,
                'count' => 0,
                'revenue' => 0.0,
                'gross_profit' => 0.0,
                'clients' => array()
            );
        }

        $idStr = implode(',', $clientIds);

        // 1. Flights
        $fSql = mysqli_query($this->db, "SELECT 
            fb.admin_id,
            COUNT(fb.id) AS cnt,
            COALESCE(SUM(fi.sub_total), 0) AS rev,
            COALESCE(SUM(fi.sub_total - fi.paid_by_taxivaxi - fi.taxivaxi_tax_charge), 0) AS profit
            FROM flight_bookings fb
            INNER JOIN flight_invoice fi ON fb.id = fi.booking_id AND fi.is_cancelled = 0
            WHERE fb.admin_id IN ($idStr) AND fb.booking_datetime BETWEEN '$start' AND '$end'
            GROUP BY fb.admin_id");
        $fTotRev = 0.0;
        $fTotProfit = 0.0;
        if ($fSql && mysqli_num_rows($fSql) > 0) {
            while ($fRow = mysqli_fetch_array($fSql, MYSQLI_ASSOC)) {
                $aid = (int)$fRow['admin_id'];
                $r = (float)$fRow['rev'];
                $p = (float)$fRow['profit'];
                $c = (int)$fRow['cnt'];
                $fTotRev += $r;
                $fTotProfit += $p;
                if (isset($clientMap[$aid])) {
                    $clientMap[$aid]['rev'] += $r;
                    $clientMap[$aid]['bookings'] += $c;
                }
            }
        }

        // 2. Hotels
        $hSql = mysqli_query($this->db, "SELECT 
            hb.admin_id, hi.sub_total, hi.paid_by_taxivaxi, hi.total_ex_tax, hi.vendor_room_nights, hi.is_vendor_gst_applicable
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id AND hi.is_cancelled = 0
            WHERE hb.admin_id IN ($idStr) AND hb.booking_date BETWEEN '$start' AND '$end'");
        $hRev = 0.0;
        $hProfit = 0.0;
        if ($hSql && mysqli_num_rows($hSql) > 0) {
            while ($hRow = mysqli_fetch_array($hSql, MYSQLI_ASSOC)) {
                $aid = (int)$hRow['admin_id'];
                $st = (float)$hRow['sub_total'];
                $hRev += $st;
                $vp = (float)$hRow['paid_by_taxivaxi'];
                $vrn = (float)$hRow['vendor_room_nights'];
                $vpn = $vrn > 0 ? $vp / $vrn : $vp;
                $vp_ex = $vp;
                if ($hRow['is_vendor_gst_applicable'] == '1') {
                    $vp_ex = ($vpn >= 8850) ? ($vp / 1.18) : ($vp / 1.12);
                }
                $hProfit += ((float)$hRow['total_ex_tax'] - $vp_ex);
                if (isset($clientMap[$aid])) {
                    $clientMap[$aid]['rev'] += $st;
                    $clientMap[$aid]['bookings'] += 1;
                }
            }
        }

        // 3. Cabs / Taxis (In monthly-client-data, Taxi profit is 'NA', so profit is 0.0 while revenue is tracked)
        $cSql = mysqli_query($this->db, "SELECT 
            cb.admin_id,
            COUNT(cb.id) AS cnt,
            COALESCE(SUM(ci.sub_total), 0) AS rev
            FROM bookings cb
            INNER JOIN invoice ci ON cb.id = ci.booking_id AND ci.is_cancelled = 0
            WHERE cb.admin_id IN ($idStr) AND cb.booking_date BETWEEN '$start' AND '$end'
            GROUP BY cb.admin_id");
        $cTotRev = 0.0;
        $cTotProfit = 0.0;
        if ($cSql && mysqli_num_rows($cSql) > 0) {
            while ($cRow = mysqli_fetch_array($cSql, MYSQLI_ASSOC)) {
                $aid = (int)$cRow['admin_id'];
                $r = (float)$cRow['rev'];
                $c = (int)$cRow['cnt'];
                $cTotRev += $r;
                if (isset($clientMap[$aid])) {
                    $clientMap[$aid]['rev'] += $r;
                    $clientMap[$aid]['bookings'] += $c;
                }
            }
        }

        // 4. Trains
        $tSql = mysqli_query($this->db, "SELECT 
            tb.admin_id,
            COUNT(tb.id) AS cnt,
            COALESCE(SUM(ti.sub_total), 0) AS rev,
            COALESCE(SUM(ti.taxivaxi_charge), 0) AS profit
            FROM train_bookings tb
            INNER JOIN train_invoice ti ON tb.id = ti.booking_id AND ti.is_cancelled = 0
            WHERE tb.admin_id IN ($idStr) AND tb.booking_datetime BETWEEN '$start' AND '$end'
            GROUP BY tb.admin_id");
        $tTotRev = 0.0;
        $tTotProfit = 0.0;
        if ($tSql && mysqli_num_rows($tSql) > 0) {
            while ($tRow = mysqli_fetch_array($tSql, MYSQLI_ASSOC)) {
                $aid = (int)$tRow['admin_id'];
                $r = (float)$tRow['rev'];
                $p = (float)$tRow['profit'];
                $c = (int)$tRow['cnt'];
                $tTotRev += $r;
                $tTotProfit += $p;
                if (isset($clientMap[$aid])) {
                    $clientMap[$aid]['rev'] += $r;
                    $clientMap[$aid]['bookings'] += $c;
                }
            }
        }

        // 5. Buses (In monthly-client-data, Bus profit is 'NA', so profit is 0.0 while revenue is tracked)
        $bSql = mysqli_query($this->db, "SELECT 
            bb.admin_id,
            COUNT(bb.id) AS cnt,
            COALESCE(SUM(bi.sub_total), 0) AS rev
            FROM bus_bookings bb
            INNER JOIN bus_invoice bi ON bb.id = bi.booking_id AND bi.is_cancelled = 0
            WHERE bb.admin_id IN ($idStr) AND bb.booking_datetime BETWEEN '$start' AND '$end'
            GROUP BY bb.admin_id");
        $bTotRev = 0.0;
        $bTotProfit = 0.0;
        if ($bSql && mysqli_num_rows($bSql) > 0) {
            while ($bRow = mysqli_fetch_array($bSql, MYSQLI_ASSOC)) {
                $aid = (int)$bRow['admin_id'];
                $r = (float)$bRow['rev'];
                $c = (int)$bRow['cnt'];
                $bTotRev += $r;
                if (isset($clientMap[$aid])) {
                    $clientMap[$aid]['rev'] += $r;
                    $clientMap[$aid]['bookings'] += $c;
                }
            }
        }

        // 6. VISA & FRRO
        $vSql = mysqli_query($this->db, "SELECT vb.admin_id, COUNT(vb.id) AS cnt, 
            COALESCE(SUM(vb.total_payable), 0) AS rev,
            COALESCE(SUM(vb.total_payable - vb.paid_by_taxivaxi - vb.service_fees), 0) AS profit
            FROM visa_bookings vb
            WHERE vb.admin_id IN ($idStr) AND vb.booking_datetime BETWEEN '$start' AND '$end'
            GROUP BY vb.admin_id");
        $vTotRev = 0.0;
        $vTotProfit = 0.0;
        if ($vSql && mysqli_num_rows($vSql) > 0) {
            while ($vRow = mysqli_fetch_array($vSql, MYSQLI_ASSOC)) {
                $aid = (int)$vRow['admin_id'];
                $r = (float)$vRow['rev'];
                $p = (float)$vRow['profit'];
                $vTotRev += $r;
                $vTotProfit += $p;
                if (isset($clientMap[$aid])) {
                    $clientMap[$aid]['rev'] += $r;
                    $clientMap[$aid]['bookings'] += (int)$vRow['cnt'];
                }
            }
        }

        $frSql = mysqli_query($this->db, "SELECT frb.admin_id, COUNT(frb.id) AS cnt, COALESCE(SUM(fri.sub_total), 0) AS rev
            FROM frro_bookings frb
            INNER JOIN frro_invoice fri ON frb.id = fri.booking_id
            WHERE frb.admin_id IN ($idStr) AND frb.booking_datetime BETWEEN '$start' AND '$end'
            GROUP BY frb.admin_id");
        $frTotRev = 0.0;
        if ($frSql && mysqli_num_rows($frSql) > 0) {
            while ($frRow = mysqli_fetch_array($frSql, MYSQLI_ASSOC)) {
                $aid = (int)$frRow['admin_id'];
                $r = (float)$frRow['rev'];
                $frTotRev += $r;
                if (isset($clientMap[$aid])) {
                    $clientMap[$aid]['rev'] += $r;
                    $clientMap[$aid]['bookings'] += (int)$frRow['cnt'];
                }
            }
        }

        $totalRevenue = $fTotRev + $hRev + $cTotRev + $tTotRev + $bTotRev + $vTotRev + $frTotRev;
        // Total Gross Profit matching monthly-client-data (Taxi & Bus profit are 'NA' / 0.0)
        $totalProfit = $fTotProfit + $hProfit + $tTotProfit + $vTotProfit;

        $clientList = array_values($clientMap);
        usort($clientList, function($a, $b) {
            if ($b['rev'] != $a['rev']) {
                return $b['rev'] <=> $a['rev'];
            }
            if ($b['bookings'] != $a['bookings']) {
                return $b['bookings'] <=> $a['bookings'];
            }
            return strcmp($a['corporate_name'], $b['corporate_name']);
        });

        return array(
            'title' => $title,
            'sub_title' => $subTitle,
            'from_date' => $start,
            'to_date' => $end,
            'count' => $count,
            'revenue' => $totalRevenue,
            'gross_profit' => $totalProfit,
            'clients' => $clientList
        );
    }

    public function getRedFlagBills($year = 0, $month = '', $clientWhere = 'a.is_deleted = 0')
    {
        $y = (int)$year > 0 ? (int)$year : (int)date('Y');
        $mStr = trim((string)$month);

        $dateCondition = "";
        if ($mStr === 'all' || $mStr === '') {
            $prefix = sprintf('%04d-', $y);
            $dateCondition = "AND (bo.billing_period LIKE '$prefix%' OR (bo.billing_period NOT LIKE '____-__%' AND bo.created LIKE '$prefix%'))";
        } else {
            $m = (int)$mStr;
            $prefix = sprintf('%04d-%02d', $y, $m);
            $dateCondition = "AND (bo.billing_period LIKE '$prefix%' OR (bo.billing_period NOT LIKE '____-__%' AND bo.created LIKE '$prefix%'))";
        }

        $query = "SELECT 
            bo.id, 
            bo.admin_id, 
            COALESCE(NULLIF(a.corporate_name, ''), 'Unknown Client') AS corporate_name, 
            bo.bill_amount, 
            bo.payment_amount_received,
            bo.billing_period, 
            bo.bill_date, 
            bo.payment_status, 
            bo.created 
        FROM bills_offline bo 
        LEFT JOIN admins a ON bo.admin_id = a.id 
        WHERE bo.is_deleted = 0 
          AND bo.payment_status != 1
          $dateCondition";

        if (!empty($clientWhere)) {
            $query .= " AND ($clientWhere)";
        }

        $query .= " ORDER BY bo.id DESC";

        $sql = mysqli_query($this->db, $query);
        $results = array();
        $today = new DateTime();

        if ($sql && mysqli_num_rows($sql) > 0) {
            while ($r = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rawPeriod = trim($r['billing_period']);
                $parts = explode(' - ', $rawPeriod);
                $startDate = isset($parts[0]) ? trim($parts[0]) : '';
                $endDate = isset($parts[1]) ? trim($parts[1]) : $startDate;

                $overdueDays = 0;
                if (!empty($endDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
                    $endDt = new DateTime($endDate);
                    if ($today > $endDt) {
                        $diff = $today->diff($endDt);
                        $overdueDays = (int)$diff->days;
                    }
                } elseif (!empty($r['created'])) {
                    $createdDt = new DateTime($r['created']);
                    if ($today > $createdDt) {
                        $diff = $today->diff($createdDt);
                        $overdueDays = (int)$diff->days;
                    }
                }

                $billAmt = (float)$r['bill_amount'];
                $paidAmt = (float)$r['payment_amount_received'];
                $pendingAmt = $billAmt - $paidAmt;
                if ($pendingAmt < 0) {
                    $pendingAmt = 0.0;
                }

                $formattedPeriod = $rawPeriod;
                if (!empty($startDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
                    if (!empty($endDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
                        $formattedPeriod = date('d M Y', strtotime($startDate)) . ' - ' . date('d M Y', strtotime($endDate));
                    } else {
                        $formattedPeriod = date('d M Y', strtotime($startDate));
                    }
                }

                $results[] = array(
                    'id' => (int)$r['id'],
                    'admin_id' => (int)$r['admin_id'],
                    'client_name' => $r['corporate_name'],
                    'billed_amount' => $billAmt,
                    'payment_amount_received' => $paidAmt,
                    'pending_amount' => $pendingAmt,
                    'planned_period' => $formattedPeriod,
                    'raw_planned_period' => $rawPeriod,
                    'payment_status' => (int)$r['payment_status'],
                    'status_label' => ((int)$r['payment_status'] === 2 ? 'Partial' : 'Unpaid'),
                    'overdue_days' => $overdueDays,
                    'overdue_text' => $overdueDays > 0 ? ($overdueDays . ' Days') : 'Current'
                );
            }
        }

        return $results;
    }
    
    public function getCreditLimitData($clientWhere = 'a.is_deleted = 0')
    {
        $where = "a.is_deleted = 0 AND a.corporate_name IS NOT NULL AND a.corporate_name != ''";
        if (!empty($clientWhere)) {
            $where .= " AND ($clientWhere)";
        }

        $query = "SELECT 
            a.id, 
            COALESCE(NULLIF(a.corporate_name, ''), 'Unknown Client') AS corporate_name, 
            COALESCE(a.credit_limit, 0) AS credit_limit,
            COALESCE(SUM(
                CASE 
                    WHEN bo.payment_status != 1 AND bo.is_deleted = 0 THEN 
                        GREATEST(0, bo.bill_amount - IFNULL(bo.payment_amount_received, 0) - IFNULL(bo.payment_tds, 0))
                    ELSE 0 
                END
            ), 0) AS limit_utilised,
            COUNT(CASE WHEN bo.payment_status != 1 AND bo.is_deleted = 0 THEN 1 END) AS pending_bills_count
        FROM admins a
        LEFT JOIN bills_offline bo ON a.id = bo.admin_id AND bo.is_deleted = 0
        WHERE $where
        GROUP BY a.id
        ORDER BY a.corporate_name ASC";

        $sql = mysqli_query($this->db, $query);
        $results = array();

        if ($sql && mysqli_num_rows($sql) > 0) {
            while ($r = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $creditLimit = (float)$r['credit_limit'];
                $limitUtilised = (float)$r['limit_utilised'];
                $balance = $creditLimit - $limitUtilised;
                $pendingBills = (int)$r['pending_bills_count'];

                $status = 'no_limit';
                $statusLabel = 'No Limit Set';
                if ($creditLimit > 0 && $balance < 0) {
                    $status = 'over_limit';
                    $statusLabel = 'Over Limit';
                } elseif ($creditLimit > 0 && $balance >= 0) {
                    $status = 'within_limit';
                    $statusLabel = 'Within Limit';
                }

                $results[] = array(
                    'id' => (int)$r['id'],
                    'client_name' => $r['corporate_name'],
                    'credit_limit' => $creditLimit,
                    'limit_utilised' => $limitUtilised,
                    'balance' => $balance,
                    'pending_bills_count' => $pendingBills,
                    'status' => $status,
                    'status_label' => $statusLabel
                );
            }
        }

        return $results;
    }

   public function getClientExposureData($clientWhere = 'a.is_deleted = 0')
    {
        $where = "a.is_deleted = 0 AND a.corporate_name IS NOT NULL AND a.corporate_name != ''";
        if (!empty($clientWhere)) {
            $where .= " AND ($clientWhere)";
        }

        $query = "SELECT 
            a.id, 
            COALESCE(NULLIF(a.corporate_name, ''), 'Unknown Client') AS corporate_name, 
            COALESCE(a.credit_limit, 0) AS credit_allowed,
            COALESCE(SUM(CASE WHEN bo.is_deleted = 0 AND (bo.is_tax_invoice = 2 OR bo.status IN (2,3,4)) THEN bo.bill_amount ELSE 0 END), 0) AS billed_amount,
            COALESCE(SUM(CASE WHEN bo.is_deleted = 0 AND (bo.is_tax_invoice != 2 AND bo.status IN (0,1)) THEN bo.bill_amount ELSE 0 END), 0) AS unbilled_amount,
            COALESCE(SUM(CASE WHEN bo.is_deleted = 0 AND bo.payment_status != 1 THEN GREATEST(0, bo.bill_amount - IFNULL(bo.payment_amount_received, 0) - IFNULL(bo.payment_tds, 0)) ELSE 0 END), 0) AS pending_amount
        FROM admins a
        LEFT JOIN bills_offline bo ON a.id = bo.admin_id AND bo.is_deleted = 0
        WHERE $where
        GROUP BY a.id
        ORDER BY a.corporate_name ASC";

        $sql = mysqli_query($this->db, $query);
        $results = array();

        if ($sql && mysqli_num_rows($sql) > 0) {
            while ($r = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $billed = (float)$r['billed_amount'];
                $unbilled = (float)$r['unbilled_amount'];
                $creditAllowed = (float)$r['credit_allowed'];
                $pending = (float)$r['pending_amount'];
                $total = $pending + $unbilled;

                $results[] = array(
                    'id' => (int)$r['id'],
                    'client_name' => $r['corporate_name'],
                    'billed' => $billed,
                    'unbilled' => $unbilled,
                    'credit_allowed' => $creditAllowed,
                    'pending' => $pending,
                    'total' => $total
                );
            }
        }

        return $results;
    }

}

// Initiiate Library
$api = new SALESRM();
$api->processApi();
