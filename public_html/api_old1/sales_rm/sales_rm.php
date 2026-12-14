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
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT a.*, ta.username `rm_name`, ta.contact_no `rm_contact_no`,cd.document_name ,cd.document 
            FROM admins `a` LEFT JOIN taxivaxi_admins `ta` ON ta.id = a.default_rm_id LEFT JOIN company_documents `cd` ON cd.company_id=a.id WHERE 1 GROUP BY a.id");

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
                $results = $this->getClientTaxiMonthlyData($fromDate, $toDate, $company_id);   
            } elseif ($type == 'train') {
                $results = $this->getClientTrainMonthlyData($fromDate, $toDate, $company_id);
            } elseif ($type == 'bus') {
                $results = $this->getClientBusMonthlyData($fromDate, $toDate, $company_id);        
            } elseif ($type == 'hotel') {
                $results = $this->getClientHotelMonthlyData($fromDate, $toDate, $company_id);        
            } elseif ($type == 'flight') {
                $results = $this->getClientFlightMonthlyData($fromDate, $toDate, $company_id);   
            } elseif($type == 'all') {
                $result = [
                    'taxi' => $this->getClientTaxiMonthlyData($fromDate, $toDate, $company_id),
                    'train' => $this->getClientTrainMonthlyData($fromDate, $toDate, $company_id),
                    'bus' => $this->getClientBusMonthlyData($fromDate, $toDate, $company_id),
                    'hotel' => $this->getClientHotelMonthlyData($fromDate, $toDate, $company_id),
                    'flight' => $this->getClientFlightMonthlyData($fromDate, $toDate, $company_id)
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
    
    public function getClientTaxiMonthlyData($fromDate,$toDate,$company_id){
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(ti.tax) `total_gst`,sum(ti.taxivaxi_charge) `total_management_fee`,sum(ti.taxivaxi_tax_charge) `taxivaxi_tax_charge`,sum(ti.sub_total) `total_amount` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN bookings `b` ON b.admin_id=a.id INNER JOIN invoice `ti` ON b.id=ti.booking_id where b.booking_date BETWEEN '$fromDate' AND '$toDate'";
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
                $sql1 = mysqli_query($this->db, "SELECT SUM(i.taxivaxi_tax_charge) AS total_gst, (SUM(i.taxivaxi_charge) + SUM(i.total)) AS taxable_amount, sum(i.total_ex_tax) `total_ex_tax`,sum(i.total) `reimbursement_amount` FROM bookings AS b INNER JOIN invoice AS i ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_date BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                if($taxivaxi_tax_charge > 0){
                    $rlt['taxable_amount']=$rlt1['taxable_amount'];
                    $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                    $rlt['reimbursement_amount']=$rlt1['reimbursement_amount'];
                } else{
                    $rlt['taxable_amount']=$rlt1['total_ex_tax']; 
                    $rlt['total_gst']= $rlt['total_management_fee']*0.18;
                    $rlt['reimbursement_amount']=0;
                }
            }
            $rlt['total_profit']='NA';
            $results[] = $rlt;    
        }     
        return $results;    
    }

    private function getClientTrainMonthlyData($fromDate,$toDate,$company_id){
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(ti.tax) `total_gst`,sum(ti.taxivaxi_charge) `total_management_fee`,sum(ti.sub_total) `total_amount`,SUM(ti.taxivaxi_tax_charge) `taxivaxi_tax_charge` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN train_bookings `b` ON b.admin_id=a.id INNER JOIN train_invoice `ti` ON b.id=ti.booking_id where b.booking_datetime BETWEEN '$fromDate' AND '$toDate'";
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
            $sql1 = mysqli_query($this->db, "SELECT SUM(i.taxivaxi_tax_charge) AS total_gst, (SUM(i.taxivaxi_charge) + SUM(i.total)) AS taxable_amount, sum(i.total_ex_tax) `total_ex_tax`,SUM(i.total) `reimbursement_amount` FROM train_bookings `b` INNER JOIN train_invoice `i` ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
            $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            if($taxivaxi_tax_charge > 0){
                $rlt['taxable_amount']=$rlt1['taxable_amount'];
                $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                $rlt['reimbursement_amount']=$rlt1['reimbursement_amount'];
            } else{
                $rlt['taxable_amount']=$rlt1['total_ex_tax']; 
                $rlt['total_gst']= $rlt['total_management_fee']*0.18;
                $rlt['reimbursement_amount']=0;
            }
        }
        $rlt['total_profit']=number_format($rlt['total_management_fee'],2,'.','');
        $results[] = $rlt;    
        
        }
        return $results;
    }

    private function getClientBusMonthlyData($fromDate,$toDate,$company_id){
        
        $query ="SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(bi.tax) `total_gst`,sum(bi.taxivaxi_charge) `total_management_fee`,sum(bi.sub_total) `total_amount`,SUM(bi.taxivaxi_tax_charge) `taxivaxi_tax_charge` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN bus_bookings `b` ON b.admin_id=a.id INNER JOIN bus_invoice `bi` ON b.id=bi.booking_id where b.booking_datetime BETWEEN '$fromDate' AND '$toDate'";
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
            
                $sql1 = mysqli_query($this->db, "SELECT SUM(bi.taxivaxi_tax_charge) AS total_gst, (SUM(bi.taxivaxi_charge) + SUM(bi.total)) AS taxable_amount, sum(bi.total_ex_tax) `total_ex_tax`,SUM(bi.total) `reimbursement_amount` FROM bus_bookings `b` INNER JOIN bus_invoice `bi` ON b.id = bi.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                if($taxivaxi_tax_charge > 1){
                    $rlt['taxable_amount']=$rlt1['taxable_amount'];
                    $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                    $rlt['reimbursement_amount']=$rlt1['reimbursement_amount'];
                } else{
                    $rlt['taxable_amount']=$rlt1['total_ex_tax']; 
                    $rlt['total_gst']= $rlt['total_management_fee']*0.18;
                    $rlt['reimbursement_amount']=0;
                }
            }
            $rlt['total_profit']='NA';
            $results[] = $rlt;    
        }   
        return $results;
    }

    private function getClientHotelMonthlyData($fromDate,$toDate,$company_id){
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(hi.tax) `total_gst`,sum(hi.taxivaxi_charge) `total_management_fee`,sum(hi.sub_total) `total_amount`,SUM(hi.taxivaxi_tax_charge) `taxivaxi_tax_charge` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN hotel_bookings `b` ON b.admin_id=a.id INNER JOIN hotel_invoice `hi` ON b.id=hi.booking_id where b.booking_date BETWEEN '$fromDate' AND '$toDate'";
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
            
                $sql1 = mysqli_query($this->db, "SELECT SUM(i.tax_on_room) AS total_gst,(SUM(i.taxivaxi_charge) + SUM(i.total)) AS taxable_amount, sum(i.total_ex_tax) `total_ex_tax`,sum(i.total) `reimbursement_amount` FROM hotel_bookings `b` INNER JOIN hotel_invoice `i` ON b.id = i.booking_id WHERE b.admin_id = $admin_id AND b.booking_date BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                if($taxivaxi_tax_charge > 1){
                    $rlt['taxable_amount']=$rlt1['taxable_amount'];
                    $rlt['total_gst']= $rlt1['total_gst'];
                    $rlt['reimbursement_amount']=$rlt1['reimbursement_amount'];
                    
                } else{
                    $rlt['taxable_amount']=$rlt1['total_ex_tax']; 
                    $rlt['total_gst']= $rlt['total_management_fee']*0.18;
                    $rlt['reimbursement_amount']=0;
                }
                $rlt['total_profit']=number_format($this->getHotelProfit($admin_id,$fromDate,$toDate),2,'.','');
            }
            
            $results[] = $rlt;    
        }
        return $results; 
    }

    private function getClientFlightMonthlyData($fromDate,$toDate,$company_id){
        
        $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username`,count(b.id) `total_bookings`,sum(fi.tax) `total_gst`,sum(fi.taxivaxi_charge) `total_management_fee`,sum(fi.sub_total) `total_amount`,sum(fi.paid_by_taxivaxi) `paid_by_taxivaxi`,SUM(fi.taxivaxi_tax_charge) `taxivaxi_tax_charge` from admins `a` LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id LEFT JOIN flight_bookings `b` ON b.admin_id=a.id INNER JOIN flight_invoice `fi` on b.id=fi.booking_id  where b.booking_datetime BETWEEN '$fromDate' AND '$toDate'";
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
                $sql1 = mysqli_query($this->db, "SELECT (SUM(fi.taxivaxi_charge) + SUM(fi.total)) AS taxable_amount,sum(fi.gst_k3) `total_gst`,sum(fi.total) `reimbursement_amount` FROM flight_bookings `b` INNER JOIN flight_invoice `fi` ON b.id = fi.booking_id WHERE b.admin_id = $admin_id AND b.booking_datetime BETWEEN '$fromDate' AND '$toDate'");
                $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                if($taxivaxi_tax_charge > 0){
                    $rlt['taxable_amount']=$rlt1['taxable_amount'];
                    $rlt['total_gst']= $rlt['taxable_amount']* 0.18;
                    $rlt['reimbursement_amount']= $rlt1['reimbursement_amount'];  
                } else{
                    $rlt['taxable_amount']=$rlt1['taxable_amount']-$rlt1['total_gst']; 
                    $rlt['total_gst']= $rlt1['total_gst'];
                    $rlt['reimbursement_amount']=0;
                }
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
    
    public function getClientBillingData(){
        try {
            $token_id = $this->_request['access_token'];
            $this->checkTaxivaxiAdmin($token_id);

            $sql = mysqli_query($this->db, "SELECT a.id, a.corporate_name, a.billing_name, ta.username AS `rm_name`, ta.contact_no AS `rm_contact_no`, b.billing_period,b.basic_value `total_taxable_amount`,
            b.reimbursement_amount,b.management_fee,b.total_tax `total_gst`,b.bill_amount `total_amount`,b.bill_reference_no `bill_no`,b.bill_date,b.created_at,b.bill_copy,b.bill_data `bill_excel_sheet`,b.is_paid `payment_status`,b.payment_date,b.service_date
                FROM admins AS `a` INNER JOIN taxivaxi_admins AS `ta` ON ta.id = a.default_rm_id
                INNER JOIN bills AS `b` ON a.id = b.admin_id");  
            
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
    
    public function getClientAnalyticsData(){
        try {
           
            $token_id = $this->_request['access_token'];
            $this->checkTaxivaxiAdmin($token_id);

            $from_date = $this->_request['from_date'];
            $to_date = $this->_request['to_date'];
           
            $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username` from admins `a` 
            LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id group by a.id";
    
            $sql=mysqli_query($this->db,$query);
    
            if(mysqli_num_rows($sql)>0){
                while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                    $admin_id=$rlt['id'];
                   
                    $query1="SELECT sum(b.bill_amount) `total_bill_amount` from admins `a` INNER JOIN bills `b` ON a.id=b.admin_id where a.id=$admin_id";
                    if(!empty($from_date) && !empty($to_date)){
                        $query1.= " AND b.bill_date BETWEEN '$from_date' AND '$to_date'";
                    }
                  
                    $sql1=mysqli_query($this->db,$query1);
                    $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC);
                    $rlt['total_bill_amount']=$rlt1['total_bill_amount'];
                    $rlt['total_taxi_bookings']=$this->getTaxiBookingCount($admin_id,$from_date,$to_date);
                    $rlt['total_train_bookings']=$this->getTrainBookingCount($admin_id,$from_date,$to_date);
                    $rlt['total_bus_bookings']=$this->getBusBookingCount($admin_id,$from_date,$to_date);
                    $rlt['total_hotel_bookings']=$this->getHotelBookingCount($admin_id,$from_date,$to_date);
                    $rlt['total_flight_bookings']=$this->getFlightBookingCount($admin_id,$from_date,$to_date);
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
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge - i.tax) `total_client_amount`, SUM(osi.system_operator_amount) `total_vendor_amount` from bookings `b` INNER JOIN invoice `i` ON i.booking_id = b.id LEFT JOIN operator_self_invoices `osi` ON osi.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where ta.id = '$rm_id'";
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
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge) `total_client_amount`, SUM(total) `total_vendor_amount` from train_bookings `b` INNER JOIN train_invoice `i` ON i.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where ta.id = '$rm_id'";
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
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge) `total_client_amount`, SUM(i.operator_total) `total_vendor_amount` from bus_bookings `b` INNER JOIN bus_invoice `i` ON i.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where ta.id = '$rm_id'";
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
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge - i.tax) `total_client_amount`, SUM(i.paid_by_taxivaxi) `total_vendor_amount` from hotel_bookings `b` INNER JOIN hotel_invoice `i` ON i.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where ta.id = '$rm_id'";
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
        $query="SELECT count(b.id) `total_bookings`, SUM(i.sub_total - i.taxivaxi_tax_charge) `total_client_amount`, SUM(i.paid_by_taxivaxi) `total_vendor_amount` from flight_bookings `b` INNER JOIN flight_invoice `i` ON i.booking_id = b.id INNER JOIN admins `a` ON b.admin_id = a.id INNER JOIN taxivaxi_admins `ta` ON a.default_rm_id = ta.id where ta.id = '$rm_id'";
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
            $this->checkTaxivaxiAdmin($token_id);
            $result['total_clients']=$this->getTotalClientCount();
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

    private function getTotalClientCount(){
        $query="SELECT count(id) `total_clients` from admins";

        $sql = mysqli_query($this->db,$query);
        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
        return $rlt['total_clients'];
    }

    public function getClientBookingStatusData() {
        $query = "
            SELECT 
                a.id, a.corporate_name, rm.email AS rm_email, rm.contact_no AS rm_contact, rm.username,
                (SELECT MAX(booking_date) FROM bookings WHERE admin_id = a.id) AS last_taxi_booking,
                (SELECT MAX(booking_datetime) FROM train_bookings WHERE admin_id = a.id) AS last_train_booking,
                (SELECT MAX(booking_datetime) FROM bus_bookings WHERE admin_id = a.id) AS last_bus_booking,
                (SELECT MAX(booking_date) FROM hotel_bookings WHERE admin_id = a.id) AS last_hotel_booking,
                (SELECT MAX(booking_datetime) FROM flight_bookings WHERE admin_id = a.id) AS last_flight_booking
            FROM admins a
            LEFT JOIN taxivaxi_admins rm ON a.default_rm_id = rm.id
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
            $this->checkTaxivaxiAdmin($token_id);

            $query = "SELECT a.id,a.corporate_name,rm.email `rm_email`,rm.contact_no `rm_contact`,rm.username `username` from admins `a` 
            LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id group by a.id";
    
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
    
    public function getSalesClientAnalyticsData()
    {
        try {
            
            $token_id = $this->_request['access_token'];
            $this->checkTaxivaxiAdmin($token_id);

            $months = 1;

            $query = "SELECT
                COUNT(DISTINCT a.id) AS total_clients,
            
                COUNT(DISTINCT CASE
                    WHEN cd.id IS NOT NULL THEN a.id
                END) AS agreement_uploaded,
            
                COUNT(DISTINCT CASE
                    WHEN cd.id IS NULL THEN a.id
                END) AS agreement_pending,
            
                COUNT(DISTINCT CASE
                    WHEN MONTH(a.created) = MONTH(CURDATE())
                     AND YEAR(a.created) = YEAR(CURDATE())
                    THEN a.id
                END) AS new_clients_current_month,
            
                COUNT(DISTINCT CASE
                    WHEN a.created >= DATE_FORMAT(
                        IF(MONTH(CURDATE()) >= 4,
                            CONCAT(YEAR(CURDATE()), '-04-01'),
                            CONCAT(YEAR(CURDATE()) - 1, '-04-01')
                        ),
                        '%Y-%m-%d'
                    )
                    THEN a.id
                END) AS financial_year_actual
            
            FROM admins a
            LEFT JOIN company_documents cd
                ON cd.company_id = a.id
                AND (
                    cd.document_name LIKE '%gst%'
                    OR cd.document_name LIKE '%contract%'
                    OR cd.document_name LIKE '%agreement%'
                )
            WHERE a.is_deleted = 0
              AND a.is_active = 1;";

    
            $sql=mysqli_query($this->db,$query);
            
            $result=array();
    
            if(mysqli_num_rows($sql)>0)
            {
                while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                   
                    $result['client_data']=$rlt;
                    

                    
                    $querym = "SELECT a.corporate_name,sum(b.sub_total) as total_billed ,
                     SUM(
                        b.payment_amount_received - b.total_tax
                    ) AS total_received,
                
                    SUM(
                        CASE
                            WHEN b.status = 4 THEN 0
                            ELSE (
                                b.sub_total - (b.payment_diff - b.total_tax)
                            )
                        END
                    ) AS payment_pending,
                     SUM(
                        CASE
                            WHEN b.status = 4 THEN 0
                            ELSE (
                                (
                                    b.sub_total - (b.payment_diff - b.total_tax)
                                ) * 12 / 100 *
                                GREATEST(DATEDIFF(CURDATE(), b.bill_date), 0) / 365
                            )
                        END
                    ) AS cost_of_capital,
                    
                    COALESCE(f.flight_amount,0) AS flight_amount,
                    COALESCE(h.hotel_amount,0) AS hotel_amount,
                   
                    (
                        COALESCE(f.flight_amount,0)
                        + COALESCE(h.hotel_amount,0)
                        
                    ) AS total_billed_amount


                    from bills_offline b 
                    left join admins a on a.id = b.admin_id
                    
                    LEFT JOIN
                    (
                        SELECT
                            fb.admin_id,
                            SUM(
                                CASE
                                    WHEN fi.is_cancelled = 1 THEN
                                        (
                                            (fi.cancellation_charge - fi.cancellation_paid_by_taxivaxi)
                                            + fi.taxivaxi_charge
                                        )
                                    ELSE
                                        (
                                            fi.total - fi.paid_by_taxivaxi + fi.taxivaxi_charge
                                        )
                                END
                            ) AS flight_amount
                        FROM flight_invoice fi
                        INNER JOIN flight_bookings fb
                            ON fb.id = fi.booking_id
                        GROUP BY fb.admin_id
                    ) f ON f.admin_id = a.id
                    
                    LEFT JOIN
                    (
                        SELECT
                            hb.admin_id,
                            SUM(
                                CASE
                                    WHEN hi.is_cancelled = 1 THEN
                                        (
                                            (hi.cancellation_charge - hi.cancellation_paid_by_taxivaxi)
                                            + hi.taxivaxi_charge
                                        )
                                    ELSE
                                        (
                                            hi.total_ex_tax - 
                                            (
                                                CASE
                                                    WHEN hi.is_vendor_gst_applicable = 1 THEN
                                                        CASE
                                                            WHEN hb.dep_datetime >= '2025-09-22' THEN
                                                                CASE
                                                                    WHEN round(hi.paid_by_taxivaxi / hi.vendor_room_nights, 2) > 7875
                                                                        THEN ROUND(hi.paid_by_taxivaxi / 1.18, 2)
                                                                    ELSE
                                                                        ROUND(hi.paid_by_taxivaxi, 2)
                                                                END
                                                            ELSE
                                                                CASE
                                                                    WHEN round(hi.paid_by_taxivaxi / hi.vendor_room_nights, 2) > 8400
                                                                        THEN ROUND(hi.paid_by_taxivaxi / 1.18, 2)
                                                                    ELSE
                                                                        ROUND(hi.paid_by_taxivaxi / 1.12, 2)
                                                                END
                                                        END
                                                    ELSE hi.paid_by_taxivaxi
                                                END
                                            )
                                            + hi.taxivaxi_charge
                                        )
                                END
                            ) AS hotel_amount
                        FROM hotel_invoice hi
                        INNER JOIN hotel_bookings hb
                            ON hb.id = hi.booking_id
                        GROUP BY hb.admin_id
                    ) h ON h.admin_id = a.id
                    
                    

                    WHERE a.is_deleted = 0 AND a.is_active = 1
                    
                    and STR_TO_DATE(
                            SUBSTRING_INDEX(b.billing_period, ' - ', 1),
                            '%Y-%m-%d'
                          ) >= DATE_FORMAT(CURDATE() - INTERVAL $months MONTH, '%Y-%m-01')
                    AND STR_TO_DATE(
                            SUBSTRING_INDEX(b.billing_period, ' - ', 1),
                            '%Y-%m-%d'
                          ) < DATE_FORMAT(CURDATE(), '%Y-%m-01')
                    group by b.admin_id ;";
        
            
                    $sqlm=mysqli_query($this->db,$querym);
                    
                    if(mysqli_num_rows($sqlm)>0)
                    {
                        while($rltm=mysqli_fetch_array($sqlm,MYSQLI_ASSOC)){
                            $result['month_wise_data'][]=$rltm;
                        }
                    }
                }
            }

            $this->handleSuccessResponse("data found Successfully.",$result);

        } catch (Exception $e) {
            $this->handleException($e->getMessage());
        }
           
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
}

// Initiiate Library
$api = new SALESRM();
$api->processApi();