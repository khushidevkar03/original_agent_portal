<?php


ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
require_once('../tcpdf/tcpdf.php');
require "../api2pdf.php";
include "../common.php";
include "../mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");

class API extends REST
{
    private $db;

    public function __construct() {
        parent::__construct(); // Init parent contructor
        $this->dbConnect(); // Initiate Database connection
    }

    public function __destruct() {
        $this->dbClose(); // Initiate Database connection
    }

   private function dbConnect() {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db)
            mysqli_select_db($this->db, DB);
    }

    private function dbClose() {
        if ($this->db) {
            mysqli_close($this->db);
        }
    }

    public function processApi() {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".
    }
    
    public function get_base_url() {
        $base_url = "https://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on")
            $http = "https://";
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
    private function clean($string) {
        $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
        $string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

        return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
    }

    /*
     * Encode array into JSON
     */

    private function json($data) {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

    /** Portal-native MVC endpoint. The controller sends an operation name and
     * this API remains the only layer that reads or writes MICE tables. */
    private function portal()
    {
        try {
            $adminId = $this->authenticate();
            $operation = isset($this->_request['operation']) ? $this->_request['operation'] : '';
            // Schema creation/migration is expensive. Run it only before MICE writes,
            // never while loading dashboards, projects, events or client masters.
            if ($operation === 'save_project' || $operation === 'save_service') {
                $this->ensureSchema();
            }
            switch ($operation) {
                case 'dashboard': $data = $this->portalDashboard($adminId); break;
                case 'masters': $data = $this->portalMasters(
                    isset($this->_request['client_admin_id']) ? (int)$this->_request['client_admin_id'] : 0,
                    isset($this->_request['master_scope']) ? $this->_request['master_scope'] : 'all'
                ); break;
                case 'employee_search': $data = $this->portalEmployeeSearch(
                    isset($this->_request['client_admin_id']) ? (int)$this->_request['client_admin_id'] : 0,
                    isset($this->_request['search']) ? $this->_request['search'] : '',
                    isset($this->_request['ids']) ? $this->_request['ids'] : ''
                ); break;
                case 'city_search': $data = $this->portalCitySearch(
                    isset($this->_request['search']) ? $this->_request['search'] : '',
                    isset($this->_request['ids']) ? $this->_request['ids'] : ''
                ); break;
                case 'event_search': $data = $this->portalEventSearch(
                    isset($this->_request['client_admin_id']) ? (int)$this->_request['client_admin_id'] : 0,
                    isset($this->_request['search']) ? $this->_request['search'] : '',
                    isset($this->_request['ids']) ? $this->_request['ids'] : ''
                ); break;
                case 'create_event': $data = $this->portalCreateEvent($adminId); break;
                case 'projects': $data = $this->portalProjects($adminId); break;
                case 'project': $data = $this->portalProject((int)$this->_request['id'], $adminId); break;
                case 'save_project': $data = $this->portalSaveProject($adminId); break;
                case 'save_service': $data = $this->portalSaveService($adminId); break;
                case 'archive_project': $data = $this->portalArchiveProject($adminId); break;
                case 'rollback_project': $data = $this->portalRollbackProject($adminId); break;
                case 'packages': $data = $this->portalPackages($adminId); break;
                case 'package': $data = $this->portalPackage((int)$this->_request['id'], $adminId); break;
                case 'package_masters': $data = $this->portalPackageMasters(isset($this->_request['state_id']) ? (int)$this->_request['state_id'] : 0); break;
                case 'save_package': $data = $this->portalSavePackage($adminId); break;
                case 'delete_package': $data = $this->portalDeletePackage($adminId); break;
                default: $this->respond(array('success'=>'0','error'=>'Invalid MICE operation.'), 400);
            }
            $this->respond(array('success'=>'1','error'=>'','response'=>array('data'=>$data)));
        } catch (Exception $e) {
            $this->respond(array('success'=>'0','error'=>$e->getMessage()), 500);
        } catch (Throwable $e) {
            $this->respond(array('success'=>'0','error'=>$e->getMessage()), 500);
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
    

    private function portalDashboard($adminId)
    {
        $summary = array('total_projects'=>0,'active_projects'=>0,'upcoming_projects'=>0,'total_pax'=>0,'estimated_cost'=>0,'quoted_amount'=>0);
        $sql = "SELECT COUNT(*) total_projects,SUM(status IN ('Confirmed','In Progress')) active_projects,SUM(start_date>=CURDATE()) upcoming_projects,COALESCE(SUM(participants),0) total_pax,COALESCE(SUM(estimated_cost),0) estimated_cost,COALESCE(SUM(quoted_amount),0) quoted_amount FROM mice_trips WHERE admin_id=".(int)$adminId." AND is_deleted=0";
        $result=mysqli_query($this->db,$sql); if(!$result) throw new Exception(mysqli_error($this->db));
        if($row=mysqli_fetch_assoc($result)) $summary=array_merge($summary,$row);
        $summary['recent_projects']=$this->portalProjects($adminId,8); return $summary;
    }

    private function portalMasters($clientId = 0, $scope = 'all')
    {
        // Clients and cities are required only for the first page render. The
        // client-specific AJAX request should return only dependent masters.
        $clients = $clientId > 0 ? array() : $this->rows("SELECT id,corporate_name,corporate_code FROM admins WHERE is_deleted=0 ORDER BY corporate_name");
        $taxiTypes=$roomTypes=$airlines=$serviceCities=$countries=$visaTypes=$visaEntries=$visaDurations=array();
        $cities = array();
        $assessmentCodes=$spocs=$employees=$billingEntities=$events=array();
        if ($clientId > 0) {
            if ($scope === 'services' || $scope === 'all' || $scope === 'employees') {
                $taxiTypes = $this->optionalRows("SELECT id,name FROM taxi_types ORDER BY name");
                $roomTypes = $this->optionalRows("SELECT id,name FROM room_types ORDER BY name");
                $airlines = $this->optionalRows("SELECT id,airline_short_name AS name FROM airlines WHERE airline_short_name<>'' ORDER BY airline_short_name");
                $serviceCities = $this->optionalRows("SELECT id,name FROM cities ORDER BY name");
                $countries = $this->optionalRows("SELECT id,country_name AS name FROM countries ORDER BY country_name");
                $visaTypes = $this->optionalRows("SELECT id,visa_type AS name FROM visa_type_details ORDER BY visa_type");
                $visaEntries = $this->optionalRows("SELECT DISTINCT entry AS name FROM visa_details WHERE entry<>'' ORDER BY entry");
                $visaDurations = $this->optionalRows("SELECT DISTINCT stay_validity AS name FROM visa_details WHERE stay_validity<>'' ORDER BY stay_validity");
            }
            // Client installations do not always have every optional master table/column.
            // A missing optional source must not prevent the rest of the project form loading.
            if ($scope !== 'employees' && $scope !== 'services') {
                $assessmentCodes = $this->optionalRows("SELECT id,admin_id,assessment_code,code_desc FROM assessment_codes WHERE is_active=1 AND admin_id=".$clientId." ORDER BY assessment_code");
                $spocs = $this->optionalRows("SELECT id,admin_id,user_name,email,user_contact FROM users WHERE admin_id=".$clientId." AND status=1 ORDER BY user_name");
                $billingEntities = $this->optionalRows("SELECT id,admin_id,entity_name FROM billing_entities WHERE admin_id=".$clientId." AND is_deleted=0 ORDER BY entity_name");
            }
            if ($scope !== 'core' && $scope !== 'services') {
                $employees = $this->optionalRows("SELECT id,admin_id,user_id,people_name,people_email,people_contact,people_cid FROM people WHERE admin_id=".$clientId." AND is_active=1 ORDER BY people_name");
            }
        }
        return array('clients'=>$clients,'events'=>$events,'cities'=>$cities,'service_cities'=>$serviceCities,'taxi_types'=>$taxiTypes,'room_types'=>$roomTypes,'airlines'=>$airlines,'countries'=>$countries,'visa_types'=>$visaTypes,'visa_entries'=>$visaEntries,'visa_durations'=>$visaDurations,'assessment_codes'=>$assessmentCodes,'spocs'=>$spocs,'employees'=>$employees,'billing_entities'=>$billingEntities);
    }

    private function portalEmployeeSearch($clientId, $search = '', $ids = '')
    {
        if ($clientId <= 0) return array();
        $where = 'admin_id='.(int)$clientId.' AND is_active=1';
        $idList = array_filter(array_map('intval', explode(',', (string)$ids)));
        if ($idList) {
            $where .= ' AND id IN ('.implode(',', $idList).')';
        } else {
            $term = $this->esc(trim((string)$search));
            if ($term !== '') {
                $where .= " AND (people_name LIKE '%$term%' OR people_cid LIKE '%$term%' OR people_email LIKE '%$term%' OR people_contact LIKE '%$term%')";
            }
        }
        return $this->optionalRows("SELECT id,user_id,people_name,people_email,people_contact,people_cid FROM people WHERE $where ORDER BY people_name LIMIT 50");
    }

    private function portalCitySearch($search = '', $ids = '')
    {
        $where = '1=1';
        $idList = array_filter(array_map('intval', explode(',', (string)$ids)));
        if ($idList) $where .= ' AND id IN ('.implode(',', $idList).')';
        else {
            $term = $this->esc(trim((string)$search));
            if ($term !== '') $where .= " AND name LIKE '%$term%'";
        }
        return $this->optionalRows("SELECT id,name FROM cities WHERE $where ORDER BY name LIMIT 50");
    }

    private function portalEventSearch($clientId, $search = '', $ids = '')
    {
        if ($clientId <= 0) return array();
        $where = "e.status='active' AND aem.admin_id=".(int)$clientId;
        $idList = array_filter(array_map('intval', explode(',', (string)$ids)));
        if ($idList) $where .= ' AND e.id IN ('.implode(',', $idList).')';
        else {
            $term = $this->esc(trim((string)$search));
            if ($term !== '') $where .= " AND (e.event_name LIKE '%$term%' OR e.event_code LIKE '%$term%')";
        }
        return $this->optionalRows("SELECT e.id,e.event_code,e.event_name,e.event_city_id city_id,e.event_start_date,e.event_end_date,e.event_location,c.name city_name
            FROM events e INNER JOIN admin_events_mapping aem ON aem.event_id=e.id
            LEFT JOIN cities c ON c.id=e.event_city_id WHERE $where
            ORDER BY e.event_start_date DESC,e.event_name LIMIT 50");
    }

    private function portalCreateEvent($ownerId)
    {
        $clientId = (int)(isset($this->_request['client_admin_id']) ? $this->_request['client_admin_id'] : 0);
        $cityId = (int)(isset($this->_request['city_id']) ? $this->_request['city_id'] : 0);
        $name = trim(isset($this->_request['event_name']) ? $this->_request['event_name'] : '');
        if (!$clientId || !$cityId || $name === '') throw new Exception('Client, event name and city are required to add a new event.');
        $code = trim(isset($this->_request['event_code']) ? $this->_request['event_code'] : '');
        if ($code === '') $code = 'EVT-'.date('ymd-His');
        $location = trim(isset($this->_request['venue']) ? $this->_request['venue'] : '');
        $start = !empty($this->_request['start_date']) ? "'".$this->esc($this->_request['start_date'])."'" : 'NULL';
        $end = !empty($this->_request['end_date']) ? "'".$this->esc($this->_request['end_date'])."'" : 'NULL';
        $sql = "INSERT INTO events (event_code,event_name,event_city_id,event_location,event_start_date,event_end_date,event_description,created_by,created_at,status) VALUES ('".$this->esc($code)."','".$this->esc($name)."',$cityId,'".$this->esc($location)."',$start,$end,'Created from MICE project',".(int)$ownerId.",NOW(),'active')";
        if (!mysqli_query($this->db,$sql)) throw new Exception('Unable to add event: '.mysqli_error($this->db));
        $eventId=(int)mysqli_insert_id($this->db);
        if (!mysqli_query($this->db,"INSERT INTO admin_events_mapping (admin_id,event_id,contact_person_name,contact_no) VALUES ($clientId,$eventId,'','')")) throw new Exception('Unable to link event with client: '.mysqli_error($this->db));
        return array('id'=>$eventId,'event_code'=>$code,'event_name'=>$name);
    }

    private function portalProjects($adminId, $limit=0)
    {
        $where='t.admin_id='.(int)$adminId.' AND t.is_deleted=0';
        if(!empty($this->_request['status'])) $where.=" AND t.status='".$this->esc($this->_request['status'])."'";
        if(!empty($this->_request['search'])) { $q=$this->esc($this->_request['search']); $where.=" AND (t.trip_code LIKE '%$q%' OR t.event_name LIKE '%$q%' OR t.client_name LIKE '%$q%' OR t.city LIKE '%$q%')"; }
        $sql="SELECT t.*,a.username owner_name,COUNT(DISTINCT b.id) service_records,COALESCE(SUM(b.purchase_total),0) actual_cost FROM mice_trips t LEFT JOIN taxivaxi_admins a ON a.id=t.admin_id LEFT JOIN mice_bookings b ON b.trip_id=t.id AND b.is_deleted=0 WHERE $where GROUP BY t.id ORDER BY t.created_at DESC,t.id DESC".($limit?' LIMIT '.(int)$limit:'');
        return $this->rows($sql);
    }

    private function portalProject($id,$adminId)
    {
        $result=mysqli_query($this->db,"SELECT t.*,a.username owner_name FROM mice_trips t LEFT JOIN taxivaxi_admins a ON a.id=t.admin_id WHERE t.id=".(int)$id." AND t.admin_id=".(int)$adminId." AND t.is_deleted=0 LIMIT 1");
        if(!$result) throw new Exception(mysqli_error($this->db)); $project=mysqli_fetch_assoc($result); if(!$project) return null;
        $project['services']=$this->rows('SELECT * FROM mice_bookings WHERE trip_id='.(int)$id.' AND is_deleted=0 ORDER BY sort_order,id');
        foreach($project['services'] as &$service){
            $details=json_decode($service['payload_json'],true);$service['details']=is_array($details)?$details:array();
            $service['passengers']=$this->portalServicePassengers($service,$project);
        }unset($service); return $project;
    }

    private function portalServicePassengers(array $service,array $project)
    {
        $sourceTable=isset($service['source_booking_table'])?$service['source_booking_table']:'';$sourceId=(int)(isset($service['source_booking_id'])?$service['source_booking_id']:0);
        $mapping=array(
            'flight_bookings'=>array('people_flight_bookings','booking_id'),
            'hotel_bookings'=>array('people_hotel_bookings','booking_id'),
            'bookings'=>array('people_bookings','booking_id'),
            'bus_bookings'=>array('people_bus_bookings','booking_id'),
            'train_bookings'=>array('people_train_bookings','booking_id'),
            'visa_bookings'=>array('people_visa_bookings','booking_id')
        );
        if($sourceId>0&&isset($mapping[$sourceTable])){
            $map=$mapping[$sourceTable];$rows=$this->optionalRows("SELECT DISTINCT p.id,p.people_name,p.people_cid,p.people_email,p.people_contact FROM `".$map[0]."` pb INNER JOIN people p ON p.id=pb.people_id WHERE pb.`".$map[1]."`=$sourceId ORDER BY p.people_name");
            if($rows)return $rows;
        }
        $details=isset($service['details'])&&is_array($service['details'])?$service['details']:array();$ids=isset($details['Employee IDs'])&&is_array($details['Employee IDs'])?$details['Employee IDs']:json_decode(isset($project['employee_ids'])?$project['employee_ids']:'[]',true);
        if(!is_array($ids))return array();$ids=array_values(array_unique(array_filter(array_map('intval',$ids))));if(!$ids)return array();
        return $this->optionalRows('SELECT id,people_name,people_cid,people_email,people_contact FROM people WHERE id IN ('.implode(',',$ids).') ORDER BY people_name');
    }

    private function portalSaveProject($adminId)
    {
        $id=!empty($this->_request['id'])?(int)$this->_request['id']:0;
        $tripCode=trim(isset($this->_request['trip_code'])?$this->_request['trip_code']:'');
        if($tripCode!==''){
            $dupSql="SELECT id FROM mice_trips WHERE admin_id=".(int)$adminId." AND trip_code='".$this->esc($tripCode)."'".($id?" AND id!=".$id:"")." LIMIT 1";
            $dupRes=mysqli_query($this->db,$dupSql);
            if($dupRes&&mysqli_num_rows($dupRes)>0)throw new Exception('Project ID ('.$tripCode.') already exists. Please use a different Project ID.');
        }
        $fields=array('event_id','client_admin_id','spoc_id','billing_entity_id','employee_count','employee_ids','city_id','assessment_code','trip_code','event_name','client_name','category','selected_services','status','vendor_name','booking_reason','booking_date','booking_time','city','venue','start_date','end_date','participants','estimated_cost','quoted_amount','notes'); $sets=array();
        foreach($fields as $field){$value=isset($this->_request[$field])?$this->_request[$field]:'';$sets[$field]=($value===''&&in_array($field,array('start_date','end_date')))?'NULL':"'".$this->esc($value)."'";}
        if($id){$parts=array();foreach($sets as $k=>$v)$parts[]="`$k`=$v";$sql='UPDATE mice_trips SET '.implode(',',$parts).',updated_at=NOW() WHERE id='.$id.' AND admin_id='.(int)$adminId.' AND is_deleted=0';if(!mysqli_query($this->db,$sql))throw new Exception(mysqli_error($this->db));return $id;}
        $columns=array_keys($sets);$columns[]='admin_id';$columns[]='payload_json';$columns[]='created_at';$columns[]='updated_at';$values=array_values($sets);$values[]=(int)$adminId;$values[]="'{}'";$values[]='NOW()';$values[]='NOW()';
        $sql='INSERT INTO mice_trips (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',$values).')';if(!mysqli_query($this->db,$sql))throw new Exception(mysqli_error($this->db));return (int)mysqli_insert_id($this->db);
    }

    private function portalSaveService($adminId)
    {
        $projectId=(int)$this->_request['project_id'];$project=$this->portalProject($projectId,$adminId);if(!$project)throw new Exception('Project not found or access denied.');
        $uid='MICE-'.$projectId.'-'.strtoupper(substr(md5(uniqid('',true)),0,10));$fields=array('service_type','booking_reference','status','vendor_name','service_date','description','purchase_base','purchase_gst','purchase_total','selling_base','selling_gst','selling_total');$values=array();
        foreach($fields as $field){$value=isset($this->_request[$field])?$this->_request[$field]:'';$values[]=($field==='service_date'&&$value==='')?'NULL':"'".$this->esc($value)."'";}
        $payload=isset($this->_request['payload_json'])?$this->_request['payload_json']:'{}';
        $details=json_decode($payload,true);if(!is_array($details))$details=array();
        if(!mysqli_begin_transaction($this->db))throw new Exception('Unable to start MICE booking transaction.');
        try {
            $source=$this->createPortalServiceBooking($project,$details,$adminId);
            if(!empty($source['reference'])){$referenceIndex=array_search('booking_reference',$fields,true);if($referenceIndex!==false)$values[$referenceIndex]="'".$this->esc($source['reference'])."'";}
            $sql="INSERT INTO mice_bookings (trip_id,record_uid,`".implode('`,`',$fields)."`,payload_json,source_booking_table,source_booking_id,sort_order,created_at,updated_at) VALUES ($projectId,'".$this->esc($uid)."',".implode(',',$values).",'".$this->esc($payload)."','".$this->esc($source['table'])."',".($source['id']?(int)$source['id']:'NULL').",0,NOW(),NOW())";
            if(!mysqli_query($this->db,$sql))throw new Exception(mysqli_error($this->db));$miceId=(int)mysqli_insert_id($this->db);
            mysqli_commit($this->db);return $miceId;
        } catch(Exception $e){mysqli_rollback($this->db);throw $e;}
    }

    private function createPortalServiceBooking(array $project,array $details,$ownerId)
    {
        $type=trim(isset($this->_request['service_type'])?$this->_request['service_type']:'');
        if(!in_array($type,array('Flight','Hotel','Taxi','Bus','Train','Visa'),true))return array('table'=>'','id'=>0);
        $clientId=(int)$project['client_admin_id'];$spocId=(int)$project['spoc_id'];
        $userResult=mysqli_query($this->db,"SELECT group_id,subgroup_id FROM users WHERE id=$spocId AND admin_id=$clientId LIMIT 1");
        if(!$userResult||!mysqli_num_rows($userResult))throw new Exception('MICE SPOC does not belong to the selected client.');
        $user=mysqli_fetch_assoc($userResult);$groupId=(int)$user['group_id'];$subgroupId=(int)$user['subgroup_id'];
        $billing='';$billingId=(int)$project['billing_entity_id'];
        if($billingId){$be=mysqli_query($this->db,"SELECT entity_name FROM billing_entities WHERE id=$billingId AND admin_id=$clientId LIMIT 1");if(!$be||!mysqli_num_rows($be))throw new Exception('MICE billing entity does not belong to the selected client.');$billing=$this->esc(mysqli_fetch_assoc($be)['entity_name']);}
        $employeeIds=isset($details['Employee IDs'])&&is_array($details['Employee IDs'])?$details['Employee IDs']:json_decode($project['employee_ids'],true);
        if(!is_array($employeeIds))$employeeIds=array();$employeeIds=array_values(array_unique(array_filter(array_map('intval',$employeeIds))));
        if(!$employeeIds)throw new Exception('Select at least one traveller for the MICE service booking.');
        $valid=array();$people=mysqli_query($this->db,"SELECT id FROM people WHERE admin_id=$clientId AND id IN (".implode(',',$employeeIds).")");
        if(!$people)throw new Exception(mysqli_error($this->db));while($person=mysqli_fetch_assoc($people))$valid[]=(int)$person['id'];
        if(count($valid)!==count($employeeIds))throw new Exception('One or more selected travellers do not belong to the MICE client.');
        switch($type){
            case 'Flight': return $this->createMiceFlightBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds);
            case 'Hotel': return $this->createMiceHotelBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds);
            case 'Taxi': return $this->createMiceTaxiBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds);
            case 'Bus': return $this->createMiceBusBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds);
            case 'Train': return $this->createMiceTrainBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds);
            case 'Visa': return $this->createMiceVisaBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds);
        }
    }

    private function createMiceFlightBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds)
    {
        $from=trim(isset($details['Origin'])?$details['Origin']:'');$to=trim(isset($details['Destination'])?$details['Destination']:'');
        $departure=trim(isset($details['Departure Date'])?$details['Departure Date']:'');$return=trim(isset($details['Return Date'])?$details['Return Date']:'');
        if($from===''||$to===''||$departure==='')throw new Exception('Origin, destination and departure date are required for a MICE Flight booking.');
        $seat=trim(isset($details['Class'])&&$details['Class']!==''?$details['Class']:'Economy');
        $reason=trim((string)$project['booking_reason']);$assessment=trim((string)$project['assessment_code']);$eventId=(int)$project['event_id'];$tripType=$return!==''?'Round Trip':'One Way';$bookingDateTime=$this->miceBookingDateTime($project);
        $id=$this->insertServiceRow('flight_bookings',array(
            'admin_id'=>$clientId,'group_id'=>$groupId,'subgroup_id'=>$subgroupId,'approver_id'=>0,'user_id'=>$spocId,
            'from_city'=>$from,'to_city'=>$to,'seat_type'=>$seat,'departure_date'=>$departure,'return_date'=>$return!==''?$return:null,
            'preferred_flight'=>trim(isset($details['Airline'])?$details['Airline']:''),'no_of_seats'=>count($employeeIds),
            'assessment_code'=>$assessment,'reason_of_booking'=>$reason,'spoc_comment'=>'MICE booking',
            'status_spoc'=>1,'status_employee'=>1,'status_approver'=>1,'status_auth1'=>1,'status_auth2'=>1,'status'=>'Approved','status_auth_taxivaxi'=>0,
            'booking_datetime'=>$bookingDateTime,'usage_type'=>'MICE','taxivaxi_user_id'=>$ownerId,'billing_entity'=>$billing,'billing_entity_id'=>$billingId,
            'tr_no'=>trim((string)$project['trip_code']),'trip_type'=>$tripType,'flight_type'=>'Domestic','event_id'=>$eventId?:null,
            'created_by'=>$ownerId,'created_type'=>'MICE','is_app_web'=>1,'is_deleted'=>0,'created'=>array('raw'=>'NOW()'),'modified'=>array('raw'=>'NOW()')
        ));
        $reference='TVFLY'.str_pad($id,4,'0',STR_PAD_LEFT);
        if(!mysqli_query($this->db,"UPDATE flight_bookings SET reference_no='".$this->esc($reference)."' WHERE id=$id"))throw new Exception(mysqli_error($this->db));
        foreach($employeeIds as $employeeId)$this->insertServiceRow('people_flight_bookings',array('booking_id'=>$id,'people_id'=>(int)$employeeId,'boarding_pass_added_by'=>0));
        return array('table'=>'flight_bookings','id'=>$id,'reference'=>$reference);
    }

    private function createMiceHotelBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds)
    {
        $checkin=trim(isset($details['Check-in Date'])?$details['Check-in Date']:'');$checkout=trim(isset($details['Check-out Date'])?$details['Check-out Date']:'');$hotel=trim(isset($details['Hotel Name'])?$details['Hotel Name']:'');
        if($hotel===''||$checkin===''||$checkout==='')throw new Exception('Hotel name, check-in and check-out dates are required for a MICE Hotel booking.');
        $days=max(1,(int)round((strtotime($checkout)-strtotime($checkin))/86400));$cityId=(int)$project['city_id'];$city=trim((string)$project['city']);
        if($city===''&&$cityId){$cityResult=mysqli_query($this->db,"SELECT name FROM cities WHERE id=$cityId LIMIT 1");if($cityResult&&mysqli_num_rows($cityResult))$city=trim((string)mysqli_fetch_assoc($cityResult)['name']);}
        $roomName=trim(isset($details['Room Category'])?$details['Room Category']:'');$roomType=0;if($roomName!==''){$roomResult=mysqli_query($this->db,"SELECT id FROM room_types WHERE name='".$this->esc($roomName)."' LIMIT 1");if($roomResult&&mysqli_num_rows($roomResult))$roomType=(int)mysqli_fetch_assoc($roomResult)['id'];}
        $reason=trim((string)$project['booking_reason']);$assessment=trim((string)$project['assessment_code']);$eventId=(int)$project['event_id'];$meal=trim(isset($details['Meal Plan'])?$details['Meal Plan']:'');$bookingDateTime=$this->miceBookingDateTime($project);
        $id=$this->insertServiceRow('hotel_bookings',array(
            'room_type'=>$roomType,'room_type_2'=>0,'from_city'=>'','city'=>$city,'city_id'=>$cityId,'booking_date'=>$bookingDateTime,
            'arrival_datetime'=>$checkin.' 12:00:00','dep_datetime'=>$checkout.' 11:00:00','preferred_hotel'=>$hotel,'days'=>$days,
            'tr_no'=>trim((string)$project['trip_code']),'created'=>array('raw'=>'NOW()'),'modified'=>array('raw'=>'NOW()'),
            'user_id'=>$spocId,'admin_id'=>$clientId,'group_id'=>$groupId,'subgroup_id'=>$subgroupId,'reason_booking'=>$reason,
            'no_of_seats'=>count($employeeIds),'ass_code'=>$assessment,'status'=>'Booking Requested',
            'status_spoc'=>1,'status_employee'=>1,'status_auth1'=>1,'status_auth2'=>1,'status_auth_taxivaxi'=>0,
            'auth_accept_time'=>array('raw'=>'NOW()'),'assessment_city'=>$city,'billing_entity'=>$billing,'taxivaxi_billing_entity_id'=>$billingId,
            'is_offline'=>1,'taxivaxi_user_id'=>$ownerId,'event_id'=>$eventId?:null,'meal_plan'=>$meal,
            'created_by'=>$ownerId,'created_type'=>'MICE','is_app_web'=>1,'is_deleted'=>0
        ));
        $reference=$this->miceReference($clientId,'HTL',$id);
        if(!mysqli_query($this->db,"UPDATE hotel_bookings SET reference_no='".$this->esc($reference)."' WHERE id=$id"))throw new Exception(mysqli_error($this->db));
        foreach($employeeIds as $employeeId)$this->insertServiceRow('people_hotel_bookings',array('booking_id'=>$id,'people_id'=>(int)$employeeId));
        return array('table'=>'hotel_bookings','id'=>$id,'reference'=>$reference);
    }

    private function createMiceTaxiBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds)
    {
        $pickup=trim(isset($details['Pickup Location'])?$details['Pickup Location']:'');$drop=trim(isset($details['Drop Location'])?$details['Drop Location']:'');$date=trim(isset($details['Pickup Date'])?$details['Pickup Date']:'');
        if($pickup===''||$drop===''||$date==='')throw new Exception('Pickup location, drop location and pickup date are required for a MICE Taxi booking.');
        $trip=trim(isset($details['Trip Type'])?$details['Trip Type']:'Local');$tourType=$trip==='Radio'?0:($trip==='Outstation'?2:1);$vehicle=trim(isset($details['Vehicle Type'])?$details['Vehicle Type']:'');$taxiTypeId=0;
        if($vehicle!==''){$vehicleSql=mysqli_query($this->db,"SELECT id FROM taxi_types WHERE name='".$this->esc($vehicle)."' LIMIT 1");if($vehicleSql&&mysqli_num_rows($vehicleSql))$taxiTypeId=(int)mysqli_fetch_assoc($vehicleSql)['id'];}
        $cityId=(int)$project['city_id'];$city=trim((string)$project['city']);$assessment=trim((string)$project['assessment_code']);$reason=trim((string)$project['booking_reason']);$eventId=(int)$project['event_id'];$pickupTime=trim(isset($details['Pickup Time'])&&$details['Pickup Time']!==''?$details['Pickup Time']:'09:00');$pickupDate=$date.' '.$pickupTime.':00';$bookingDateTime=$this->miceBookingDateTime($project);
        $id=$this->insertServiceRow('bookings',array(
            'tour_type'=>$tourType,'city_id'=>$cityId,'pickup_location'=>$pickup,'drop_location'=>$drop,'booking_date'=>$bookingDateTime,'pickup_datetime'=>$pickupDate,
            'rate_id'=>0,'taxi_type_id'=>$taxiTypeId,'days'=>1,'drop_city_name'=>$drop,'created'=>array('raw'=>'NOW()'),'modified'=>array('raw'=>'NOW()'),
            'admin_id'=>$clientId,'group_id'=>$groupId,'subgroup_id'=>$subgroupId,'ass_code'=>$assessment,'reason_booking'=>$reason,'no_of_seats'=>count($employeeIds),
            'status_user'=>1,'status_employee'=>1,'status_auth1'=>1,'status_auth2'=>1,'status_auth_taxivaxi'=>0,
            'assessment_city'=>$city,'billing_entity'=>$billing,'taxivaxi_user_id'=>$ownerId,'booking_type'=>'MICE',
            'approved_date'=>array('raw'=>'NOW()'),'event_id'=>$eventId?:0,'created_by'=>$ownerId,'created_type'=>'MICE','is_app_web'=>1,'is_deleted'=>0,'modified_by'=>$ownerId
        ));
        $reference=$this->miceReference($clientId,'',$id);
        if(!mysqli_query($this->db,"UPDATE bookings SET reference_no='".$this->esc($reference)."' WHERE id=$id"))throw new Exception(mysqli_error($this->db));
        $this->insertServiceRow('user_bookings',array('admin_id'=>$clientId,'group_id'=>$groupId,'subgroup_id'=>$subgroupId,'booking_id'=>$id,'user_id'=>$spocId));
        foreach($employeeIds as $employeeId)$this->insertServiceRow('people_bookings',array('booking_id'=>$id,'people_id'=>(int)$employeeId,'assessment_center_id'=>0));
        return array('table'=>'bookings','id'=>$id,'reference'=>$reference);
    }

    private function createMiceBusBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds)
    {
        $from=trim(isset($details['Origin'])?$details['Origin']:'');$to=trim(isset($details['Destination'])?$details['Destination']:'');$date=trim(isset($details['Journey Date'])?$details['Journey Date']:'');if($from===''||$to===''||$date==='')throw new Exception('Origin, destination and journey date are required for a MICE Bus booking.');
        $bus=trim(isset($details['Bus Type'])?$details['Bus Type']:'');$operator=trim(isset($details['Operator'])?$details['Operator']:'');$assessment=trim((string)$project['assessment_code']);$reason=trim((string)$project['booking_reason']);$city=trim((string)$project['city']);$bookingDateTime=$this->miceBookingDateTime($project);
        $id=$this->insertServiceRow('bus_bookings',array(
            'admin_id'=>$clientId,'group_id'=>$groupId,'subgroup_id'=>$subgroupId,'people_id'=>(int)$employeeIds[0],'user_id'=>$spocId,
            'pickup_city'=>$from,'drop_city'=>$to,'time_range'=>'Any','date_of_journey'=>$date.' 00:00:00','bus_type_priority_1'=>$bus,'boarding_point'=>'',
            'no_of_seats'=>count($employeeIds),'assessment_code'=>$assessment,'reason_of_booking'=>$reason,'booking_datetime'=>$bookingDateTime,
            'created'=>array('raw'=>'NOW()'),'modified'=>array('raw'=>'NOW()'),'status_spoc'=>1,'status_employee'=>1,'status_auth1'=>1,'status_auth2'=>1,'status_auth_taxivaxi'=>0,
            'assessment_city'=>$city,'billing_entity'=>$billing,'auth_accept_time'=>array('raw'=>'NOW()'),'tr_no'=>trim((string)$project['trip_code']),
            'preferred_bus'=>$operator,'is_assign'=>0,'is_cancelled'=>0,'is_deleted'=>0,'booked_by'=>(string)$ownerId,'created_by'=>$ownerId,'created_type'=>'MICE','is_app_web'=>1
        ));
        $reference=$this->miceReference($clientId,'BUS',$id);
        if(!mysqli_query($this->db,"UPDATE bus_bookings SET reference_no='".$this->esc($reference)."' WHERE id=$id"))throw new Exception(mysqli_error($this->db));
        foreach($employeeIds as $employeeId)$this->insertServiceRow('people_bus_bookings',array('booking_id'=>$id,'people_id'=>(int)$employeeId));
        return array('table'=>'bus_bookings','id'=>$id,'reference'=>$reference);
    }

    private function createMiceTrainBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds)
    {
        $from=trim(isset($details['Origin'])?$details['Origin']:'');$to=trim(isset($details['Destination'])?$details['Destination']:'');$date=trim(isset($details['Journey Date'])?$details['Journey Date']:'');if($from===''||$to===''||$date==='')throw new Exception('Origin, destination and journey date are required for a MICE Train booking.');
        $class=trim(isset($details['Class'])?$details['Class']:'');$train=trim(isset($details['Train Number'])?$details['Train Number']:'');$assessment=trim((string)$project['assessment_code']);$reason=trim((string)$project['booking_reason']);$city=trim((string)$project['city']);$eventId=(int)$project['event_id'];$bookingDateTime=$this->miceBookingDateTime($project);
        $id=$this->insertServiceRow('train_bookings',array(
            'admin_id'=>$clientId,'group_id'=>$groupId,'subgroup_id'=>$subgroupId,'user_id'=>$spocId,'from_city'=>$from,'to_city'=>$to,
            'time_range'=>'Any','date_of_journey'=>$date.' 00:00:00','coach_type_priority_1'=>$class,'preferred_trains'=>$train,'boarding_point'=>'',
            'no_of_seats'=>count($employeeIds),'assessment_code'=>$assessment,'reason_of_booking'=>$reason,'booking_datetime'=>$bookingDateTime,
            'auth_accept_time'=>array('raw'=>'NOW()'),'created'=>array('raw'=>'NOW()'),'modified'=>array('raw'=>'NOW()'),
            'status_spoc'=>1,'status_employee'=>1,'status_auth1'=>1,'status_auth2'=>1,'status_auth_taxivaxi'=>0,'booking_status'=>1,
            'assessment_city'=>$city,'billing_entity'=>$billing,'tr_no'=>trim((string)$project['trip_code']),'taxivaxi_user_id'=>$ownerId,'event_id'=>$eventId?:null,
            'booked_by'=>(string)$ownerId,'created_by'=>$ownerId,'created_type'=>'MICE','is_app_web'=>1,'is_deleted'=>0
        ));
        $reference=$this->miceReference($clientId,'TRN',$id);
        if(!mysqli_query($this->db,"UPDATE train_bookings SET reference_no='".$this->esc($reference)."' WHERE id=$id"))throw new Exception(mysqli_error($this->db));
        foreach($employeeIds as $employeeId)$this->insertServiceRow('people_train_bookings',array('booking_id'=>$id,'people_id'=>(int)$employeeId,'assessment_center_id'=>0));
        return array('table'=>'train_bookings','id'=>$id,'reference'=>$reference);
    }

    private function createMiceVisaBooking($project,$details,$ownerId,$clientId,$groupId,$subgroupId,$spocId,$billingId,$billing,$employeeIds)
    {
        $country=trim(isset($details['Destination Country'])?$details['Destination Country']:'');$visaType=trim(isset($details['Visa Type'])?$details['Visa Type']:'');$entry=trim(isset($details['Type of Entry'])?$details['Type of Entry']:'');if($country===''||$visaType===''||$entry==='')throw new Exception('Destination country, visa type and type of entry are required for a MICE Visa booking.');
        $countryId=0;$countrySql=mysqli_query($this->db,"SELECT id FROM countries WHERE country_name='".$this->esc($country)."' LIMIT 1");if($countrySql&&mysqli_num_rows($countrySql))$countryId=(int)mysqli_fetch_assoc($countrySql)['id'];
        $purpose=$visaType;$typeSql=mysqli_query($this->db,"SELECT id FROM visa_type_details WHERE visa_type='".$this->esc($visaType)."' LIMIT 1");if($typeSql&&mysqli_num_rows($typeSql))$purpose=(int)mysqli_fetch_assoc($typeSql)['id'];$duration=trim(isset($details['Duration of Stay'])?$details['Duration of Stay']:'');$assessment=trim((string)$project['assessment_code']);$reason=trim((string)$project['booking_reason']);$bookingDateTime=$this->miceBookingDateTime($project);
        $id=$this->insertServiceRow('visa_bookings',array(
            'reference_no'=>'','admin_id'=>$clientId,'group_id'=>$groupId,'subgroup_id'=>$subgroupId,'user_id'=>$spocId,
            'resident_country'=>'India','resident_country_id'=>0,'visa_country'=>$country,'visa_country_id'=>$countryId,
            'purpose_of_travel'=>$purpose,'type_of_entry'=>$entry,'duration_of_stay'=>$duration,'no_of_employees'=>count($employeeIds),'no_of_fam_members'=>0,
            'assessment_code'=>$assessment,'remarks'=>$reason,'status'=>0,'booking_datetime'=>$bookingDateTime,'usage_type'=>'MICE',
            'billing_entity'=>$billing,'billing_entity_id'=>$billingId,'tr_no'=>trim((string)$project['trip_code']),'created_by'=>$ownerId,
            'created'=>array('raw'=>'NOW()'),'modified'=>array('raw'=>'NOW()')
        ));
        $reference='TVVISA'.str_pad($id,8,'0',STR_PAD_LEFT);
        if(!mysqli_query($this->db,"UPDATE visa_bookings SET reference_no='$reference' WHERE id=$id"))throw new Exception(mysqli_error($this->db));
        foreach($employeeIds as $employeeId)$this->insertServiceRow('people_visa_bookings',array('booking_id'=>$id,'people_id'=>(int)$employeeId));
        return array('table'=>'visa_bookings','id'=>$id,'reference'=>$reference);
    }

    private $tableColumnsCache=array();

    private function insertServiceRow($table,array $data)
    {
        if(!isset($this->tableColumnsCache[$table])){
            $cols=array();
            $res=mysqli_query($this->db,"SHOW COLUMNS FROM `".$this->esc($table)."`");
            if(!$res)throw new Exception('Unable to inspect table '.$table.': '.mysqli_error($this->db));
            while($r=mysqli_fetch_assoc($res))$cols[$r['Field']]=$r;
            $this->tableColumnsCache[$table]=$cols;
        }
        $schema=$this->tableColumnsCache[$table];
        $row=array();
        foreach($data as $col=>$val){if(isset($schema[$col]))$row[$col]=$val;}
        foreach($schema as $col=>$meta){
            if(array_key_exists($col,$row))continue;
            if($meta['Null']==='NO'&&$meta['Default']===null&&$meta['Extra']===''){
                $t=strtolower($meta['Type']);
                if(preg_match('/^(tinyint|smallint|mediumint|int|bigint|decimal|double|float)/',$t))$row[$col]=0;
                elseif(preg_match('/^(datetime|timestamp|date)$/',$t))$row[$col]=array('raw'=>'NOW()');
                elseif($t==='time')$row[$col]='00:00:00';
                elseif(preg_match("/^enum\('([^']*)'/",$meta['Type'],$m))$row[$col]=$m[1];
                else $row[$col]='';
            }
        }
        $colsSql=array();$valsSql=array();
        foreach($row as $col=>$val){
            $colsSql[]='`'.$this->esc($col).'`';
            if(is_array($val)&&isset($val['raw']))$valsSql[]=$val['raw'];
            elseif($val===null)$valsSql[]='NULL';
            elseif(is_int($val)||is_float($val))$valsSql[]=(string)$val;
            else $valsSql[]="'".$this->esc((string)$val)."'";
        }
        $sql="INSERT INTO `".$this->esc($table)."` (".implode(',',$colsSql).") VALUES (".implode(',',$valsSql).")";
        if(!mysqli_query($this->db,$sql))throw new Exception('Unable to create linked booking in '.$table.': '.mysqli_error($this->db));
        return (int)mysqli_insert_id($this->db);
    }

    private function portalRollbackProject($adminId)
    {
        $id=(int)$this->_request['id'];
        if($id>0){
            mysqli_query($this->db,'DELETE FROM mice_trips WHERE id='.$id.' AND admin_id='.(int)$adminId.' AND NOT EXISTS (SELECT 1 FROM mice_bookings WHERE trip_id='.$id.')');
        }
        return true;
    }

    private function ensurePackageSchema()
    {
        $sql="CREATE TABLE IF NOT EXISTS `mice_packages` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `admin_id` bigint unsigned NOT NULL,
            `package_name` varchar(255) NOT NULL DEFAULT '',
            `description` longtext,
            `state_id` int unsigned DEFAULT NULL,
            `state_name` varchar(150) NOT NULL DEFAULT '',
            `city_id` int unsigned DEFAULT NULL,
            `city_name` varchar(150) NOT NULL DEFAULT '',
            `products_price` decimal(15,2) NOT NULL DEFAULT 0.00,
            `image_path` varchar(500) NOT NULL DEFAULT '',
            `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
            `created_at` datetime NOT NULL,
            `updated_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_mice_pkg_admin` (`admin_id`,`is_deleted`),
            KEY `idx_mice_pkg_loc` (`state_id`,`city_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        if(!mysqli_query($this->db,$sql))throw new Exception('Unable to initialize MICE packages table: '.mysqli_error($this->db));
    }

    private function portalPackageMasters($stateId = 0)
    {
        $states=$this->optionalRows("SELECT id,name FROM states ORDER BY name");
        $cities=$stateId>0?$this->optionalRows("SELECT id,name,state_id FROM cities WHERE state_id=".(int)$stateId." ORDER BY name"):array();
        return array('states'=>$states,'cities'=>$cities);
    }

    private function portalPackages($adminId)
    {
        $this->ensurePackageSchema();
        $where='p.admin_id='.(int)$adminId.' AND p.is_deleted=0';
        if(!empty($this->_request['search'])){
            $q=$this->esc($this->_request['search']);
            $where.=" AND (p.package_name LIKE '%$q%' OR p.state_name LIKE '%$q%' OR p.city_name LIKE '%$q%')";
        }
        return $this->rows("SELECT p.*,a.username owner_name FROM mice_packages p LEFT JOIN taxivaxi_admins a ON a.id=p.admin_id WHERE $where ORDER BY p.id DESC");
    }

    private function portalPackage($id,$adminId)
    {
        $this->ensurePackageSchema();
        $res=mysqli_query($this->db,"SELECT * FROM mice_packages WHERE id=".(int)$id." AND admin_id=".(int)$adminId." AND is_deleted=0 LIMIT 1");
        if(!$res)throw new Exception(mysqli_error($this->db));
        return mysqli_fetch_assoc($res)?:null;
    }

    private function portalSavePackage($adminId)
    {
        $this->ensurePackageSchema();
        $id=!empty($this->_request['id'])?(int)$this->_request['id']:0;
        $packageName=trim(isset($this->_request['package_name'])?$this->_request['package_name']:'');
        $description=trim(isset($this->_request['description'])?$this->_request['description']:'');
        $stateId=(int)(isset($this->_request['state_id'])?$this->_request['state_id']:0);
        $cityId=(int)(isset($this->_request['city_id'])?$this->_request['city_id']:0);
        $productsPrice=round((float)(isset($this->_request['products_price'])?$this->_request['products_price']:0),2);
        $imagePath=trim(isset($this->_request['image_path'])?$this->_request['image_path']:'');
        if($packageName==='')throw new Exception('Package Name is required.');
        if(trim(strip_tags($description))==='')throw new Exception('Description is required.');
        if($stateId<=0)throw new Exception('State is required.');
        if($cityId<=0)throw new Exception('City is required.');
        if($productsPrice<0)throw new Exception('Products Price cannot be negative.');

        $stateName='';
        $stRes=mysqli_query($this->db,"SELECT name FROM states WHERE id=$stateId LIMIT 1");
        if($stRes&&mysqli_num_rows($stRes))$stateName=trim((string)mysqli_fetch_assoc($stRes)['name']);
        $cityName='';
        $ctRes=mysqli_query($this->db,"SELECT name FROM cities WHERE id=$cityId LIMIT 1");
        if($ctRes&&mysqli_num_rows($ctRes))$cityName=trim((string)mysqli_fetch_assoc($ctRes)['name']);

        if($id>0){
            $existing=$this->portalPackage($id,$adminId);
            if(!$existing)throw new Exception('Package not found.');
            if($imagePath==='')$imagePath=$existing['image_path'];
            $sql="UPDATE mice_packages SET package_name='".$this->esc($packageName)."',description='".$this->esc($description)."',state_id=$stateId,state_name='".$this->esc($stateName)."',city_id=$cityId,city_name='".$this->esc($cityName)."',products_price=$productsPrice,image_path='".$this->esc($imagePath)."',updated_at=NOW() WHERE id=$id AND admin_id=".(int)$adminId." AND is_deleted=0";
            if(!mysqli_query($this->db,$sql))throw new Exception(mysqli_error($this->db));
            return $id;
        }
        if($imagePath==='')throw new Exception('Package image is required.');
        $sql="INSERT INTO mice_packages (admin_id,package_name,description,state_id,state_name,city_id,city_name,products_price,image_path,is_deleted,created_at,updated_at) VALUES (".(int)$adminId.",'".$this->esc($packageName)."','".$this->esc($description)."',$stateId,'".$this->esc($stateName)."',$cityId,'".$this->esc($cityName)."',$productsPrice,'".$this->esc($imagePath)."',0,NOW(),NOW())";
        if(!mysqli_query($this->db,$sql))throw new Exception(mysqli_error($this->db));
        return (int)mysqli_insert_id($this->db);
    }

    private function portalDeletePackage($adminId)
    {
        $this->ensurePackageSchema();
        $id=(int)$this->_request['id'];
        if(!mysqli_query($this->db,'UPDATE mice_packages SET is_deleted=1,updated_at=NOW() WHERE id='.$id.' AND admin_id='.(int)$adminId))throw new Exception(mysqli_error($this->db));
        return true;
    }

    private function miceReference($clientId,$module,$id)
    {
        $code='';$sql=mysqli_query($this->db,'SELECT corporate_code FROM admins WHERE id='.(int)$clientId.' LIMIT 1');if($sql&&mysqli_num_rows($sql))$code=trim((string)mysqli_fetch_assoc($sql)['corporate_code']);return 'TV'.$code.$module.(int)$id;
    }

    private function miceBookingDateTime(array $project)
    {
        $date=!empty($project['booking_date'])?$project['booking_date']:date('Y-m-d');$time=!empty($project['booking_time'])?$project['booking_time']:date('H:i');$timestamp=strtotime($date.' '.$time);return date('Y-m-d H:i:s',$timestamp?:time());
    }

    private function portalArchiveProject($adminId)
    {
        $id=(int)$this->_request['id'];if(!mysqli_query($this->db,'UPDATE mice_trips SET is_deleted=1,updated_at=NOW() WHERE id='.$id.' AND admin_id='.(int)$adminId))throw new Exception(mysqli_error($this->db));return true;
    }

    private function rows($sql){$out=array();$result=mysqli_query($this->db,$sql);if(!$result)throw new Exception(mysqli_error($this->db));while($row=mysqli_fetch_assoc($result))$out[]=$row;return $out;}
    private function optionalRows($sql){$out=array();$result=mysqli_query($this->db,$sql);if(!$result){error_log('MICE optional master query failed: '.mysqli_error($this->db));return $out;}while($row=mysqli_fetch_assoc($result))$out[]=$row;return $out;}
    private function esc($value){return mysqli_real_escape_string($this->db,(string)$value);}

    private function getworkspace()
    {
        $adminId = $this->authenticate();
        $this->ensureSchema();
        $trips = array();
        $stmt = mysqli_prepare($this->db, 'SELECT payload_json FROM mice_trips WHERE admin_id = ? ORDER BY created_at DESC, id DESC');
        mysqli_stmt_bind_param($stmt, 'i', $adminId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $trip = json_decode($row['payload_json'], true);
            if (is_array($trip)) {
                $trips[] = $trip;
            }
        }
        mysqli_stmt_close($stmt);

        $meta = array('v' => 1, 'activity' => array(), 'seq' => array('project' => 101), 'bseq' => array());
        $stmt = mysqli_prepare($this->db, 'SELECT meta_json FROM mice_workspace_meta WHERE admin_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'i', $adminId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $stored = json_decode($row['meta_json'], true);
            if (is_array($stored)) {
                $meta = array_merge($meta, $stored);
            }
        }
        mysqli_stmt_close($stmt);
        $meta['projects'] = $trips;
        $meta['demo'] = false;
        $this->respond(array('success' => '1', 'error' => '', 'response' => array('workspace' => $meta)));
    }

    private function saveworkspace()
    {
        if ($this->get_request_method() !== 'POST') {
            $this->respond(array('success' => '0', 'error' => 'Method not acceptable.'), 406);
        }
        $adminId = $this->authenticate();
        $this->ensureSchema();
        $workspace = json_decode(isset($this->_request['workspace']) ? $this->_request['workspace'] : '', true);
        if (!is_array($workspace) || !isset($workspace['projects']) || !is_array($workspace['projects'])) {
            $this->respond(array('success' => '0', 'error' => 'Invalid workspace payload.'), 422);
        }

        mysqli_begin_transaction($this->db);
        try {
            $incomingCodes = array();
            foreach ($workspace['projects'] as $project) {
                if (!is_array($project) || empty($project['id'])) {
                    continue;
                }
                $code = substr((string)$project['id'], 0, 64);
                $incomingCodes[] = $code;
                $payload = json_encode($project, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $event = substr(isset($project['event']) ? $project['event'] : '', 0, 255);
                $client = substr(isset($project['client']) ? $project['client'] : '', 0, 255);
                $category = substr(isset($project['category']) ? $project['category'] : '', 0, 64);
                $status = substr(isset($project['status']) ? $project['status'] : 'Draft', 0, 32);
                $start = !empty($project['startDate']) ? $project['startDate'] : null;
                $end = !empty($project['endDate']) ? $project['endDate'] : null;
                $eventId = !empty($project['portalEventId']) ? (int)$project['portalEventId'] : null;
                $stmt = mysqli_prepare($this->db, 'INSERT INTO mice_trips (admin_id,event_id,trip_code,event_name,client_name,category,status,start_date,end_date,payload_json,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE event_id=VALUES(event_id),event_name=VALUES(event_name),client_name=VALUES(client_name),category=VALUES(category),status=VALUES(status),start_date=VALUES(start_date),end_date=VALUES(end_date),payload_json=VALUES(payload_json),updated_at=NOW()');
                mysqli_stmt_bind_param($stmt, 'iissssssss', $adminId, $eventId, $code, $event, $client, $category, $status, $start, $end, $payload);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);
                $tripId = (int)mysqli_insert_id($this->db);
                if (!$tripId) {
                    $stmt = mysqli_prepare($this->db, 'SELECT id FROM mice_trips WHERE admin_id=? AND trip_code=?');
                    mysqli_stmt_bind_param($stmt, 'is', $adminId, $code);
                    mysqli_stmt_execute($stmt);
                    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                    $tripId = (int)$row['id'];
                    mysqli_stmt_close($stmt);
                }
                $this->syncBookings($tripId, isset($project['records']) ? $project['records'] : array());
            }

            if ($incomingCodes) {
                $escaped = array_map(function ($code) { return "'" . mysqli_real_escape_string($this->db, $code) . "'"; }, $incomingCodes);
                mysqli_query($this->db, 'DELETE FROM mice_trips WHERE admin_id=' . (int)$adminId . ' AND trip_code NOT IN (' . implode(',', $escaped) . ')');
            } else {
                mysqli_query($this->db, 'DELETE FROM mice_trips WHERE admin_id=' . (int)$adminId);
            }

            $meta = $workspace;
            unset($meta['projects']);
            $metaJson = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $stmt = mysqli_prepare($this->db, 'INSERT INTO mice_workspace_meta (admin_id,meta_json,updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE meta_json=VALUES(meta_json),updated_at=NOW()');
            mysqli_stmt_bind_param($stmt, 'is', $adminId, $metaJson);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
            mysqli_commit($this->db);
            $this->respond(array('success' => '1', 'error' => '', 'response' => array('saved_at' => date('c'), 'trip_count' => count($incomingCodes))));
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $this->respond(array('success' => '0', 'error' => $e->getMessage()), 500);
        }
    }

    private function syncBookings($tripId, $records)
    {
        mysqli_query($this->db, 'DELETE FROM mice_bookings WHERE trip_id=' . (int)$tripId);
        $order = 0;
        foreach ((array)$records as $service => $bookings) {
            foreach ((array)$bookings as $booking) {
                if (!is_array($booking) || empty($booking['id'])) {
                    continue;
                }
                $fields = isset($booking['f']) && is_array($booking['f']) ? $booking['f'] : array();
                $uid = substr($booking['id'], 0, 80);
                $serviceName = substr($service, 0, 64);
                $reference = substr(isset($fields['Booking ID']) ? $fields['Booking ID'] : '', 0, 100);
                $status = substr(isset($fields['Booking Status']) ? $fields['Booking Status'] : '', 0, 32);
                $vendor = substr(isset($fields['Vendor Name']) ? $fields['Vendor Name'] : '', 0, 255);
                $payload = json_encode($booking, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $stmt = mysqli_prepare($this->db, 'INSERT INTO mice_bookings (trip_id,record_uid,service_type,booking_reference,status,vendor_name,payload_json,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())');
                mysqli_stmt_bind_param($stmt, 'issssssi', $tripId, $uid, $serviceName, $reference, $status, $vendor, $payload, $order);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);
                $order++;
            }
        }
    }

    private function authenticate()
    {
        $token = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $adminId = $this->checkTaxivaxiAdmin($token);
        if (!$adminId) {
            $this->respond(array('success' => '0', 'error' => 'Unauthorized.'), 401);
        }
        return (int)$adminId;
    }

    private function ensureSchema()
    {
        $createStatements = array(
            "CREATE TABLE IF NOT EXISTS `mice_trips` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT, `admin_id` bigint unsigned NOT NULL,
                `event_id` bigint unsigned DEFAULT NULL, `client_admin_id` bigint unsigned DEFAULT NULL, `group_id` bigint unsigned DEFAULT NULL, `subgroup_id` bigint unsigned DEFAULT NULL, `spoc_id` bigint unsigned DEFAULT NULL, `billing_entity_id` bigint unsigned DEFAULT NULL, `employee_count` int unsigned NOT NULL DEFAULT 0, `employee_ids` longtext, `city_id` bigint unsigned DEFAULT NULL, `assessment_code` varchar(255) NOT NULL DEFAULT '', `trip_code` varchar(64) NOT NULL,
                `event_name` varchar(255) NOT NULL DEFAULT '', `client_name` varchar(255) NOT NULL DEFAULT '',
                `category` varchar(64) NOT NULL DEFAULT '', `selected_services` longtext, `status` varchar(32) NOT NULL DEFAULT 'Draft',
                `vendor_name` varchar(255) NOT NULL DEFAULT '', `booking_reason` varchar(500) NOT NULL DEFAULT '', `booking_date` date DEFAULT NULL, `booking_time` time DEFAULT NULL,
                `start_date` date DEFAULT NULL, `end_date` date DEFAULT NULL, `city` varchar(150) NOT NULL DEFAULT '',
                `venue` varchar(255) NOT NULL DEFAULT '', `participants` int unsigned NOT NULL DEFAULT 0,
                `estimated_cost` decimal(15,2) NOT NULL DEFAULT 0.00, `quoted_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
                `notes` text, `is_deleted` tinyint(1) NOT NULL DEFAULT 0, `payload_json` longtext NOT NULL,
                `created_at` datetime NOT NULL, `updated_at` datetime NOT NULL, PRIMARY KEY (`id`),
                UNIQUE KEY `uq_mice_trip_admin_code` (`admin_id`,`trip_code`),
                KEY `idx_mice_trip_status` (`admin_id`,`status`), KEY `idx_mice_trip_event` (`event_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `mice_bookings` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT, `trip_id` bigint unsigned NOT NULL,
                `record_uid` varchar(80) NOT NULL, `service_type` varchar(64) NOT NULL,
                `booking_reference` varchar(100) NOT NULL DEFAULT '', `status` varchar(32) NOT NULL DEFAULT '',
                `vendor_name` varchar(255) NOT NULL DEFAULT '', `service_date` date DEFAULT NULL, `description` text,
                `purchase_base` decimal(15,2) NOT NULL DEFAULT 0.00, `purchase_gst` decimal(15,2) NOT NULL DEFAULT 0.00,
                `purchase_total` decimal(15,2) NOT NULL DEFAULT 0.00, `selling_base` decimal(15,2) NOT NULL DEFAULT 0.00,
                `selling_gst` decimal(15,2) NOT NULL DEFAULT 0.00, `selling_total` decimal(15,2) NOT NULL DEFAULT 0.00,
                `source_booking_table` varchar(64) NOT NULL DEFAULT '', `source_booking_id` bigint unsigned DEFAULT NULL,
                `is_deleted` tinyint(1) NOT NULL DEFAULT 0, `payload_json` longtext NOT NULL,
                `sort_order` int unsigned NOT NULL DEFAULT 0, `created_at` datetime NOT NULL, `updated_at` datetime NOT NULL,
                PRIMARY KEY (`id`), UNIQUE KEY `uq_mice_booking_trip_record` (`trip_id`,`record_uid`),
                KEY `idx_mice_booking_service` (`service_type`), KEY `idx_mice_booking_source` (`source_booking_table`,`source_booking_id`),
                CONSTRAINT `fk_mice_booking_trip` FOREIGN KEY (`trip_id`) REFERENCES `mice_trips` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `mice_workspace_meta` (
                `admin_id` bigint unsigned NOT NULL, `meta_json` longtext NOT NULL,
                `updated_at` datetime NOT NULL, PRIMARY KEY (`admin_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        foreach ($createStatements as $createSql) {
            if (!mysqli_query($this->db, $createSql)) {
                throw new Exception('Unable to initialize MICE tables: ' . mysqli_error($this->db));
            }
        }

        $eventColumn = mysqli_query($this->db, "SELECT COUNT(*) total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mice_trips' AND COLUMN_NAME='event_id'");
        if (!$eventColumn || (int)mysqli_fetch_assoc($eventColumn)['total'] === 0) {
            if (!mysqli_query($this->db, 'ALTER TABLE mice_trips ADD event_id BIGINT UNSIGNED NULL AFTER admin_id, ADD KEY idx_mice_trip_event (event_id)')) {
                throw new Exception('Unable to link MICE trips with Events: ' . mysqli_error($this->db));
            }
        }

        $required = array(
            'mice_trips' => array(
                'client_admin_id'=>'bigint unsigned DEFAULT NULL','group_id'=>'bigint unsigned DEFAULT NULL','subgroup_id'=>'bigint unsigned DEFAULT NULL','spoc_id'=>'bigint unsigned DEFAULT NULL','billing_entity_id'=>'bigint unsigned DEFAULT NULL','employee_count'=>'int unsigned NOT NULL DEFAULT 0','employee_ids'=>'longtext','city_id'=>'bigint unsigned DEFAULT NULL','assessment_code'=>"varchar(255) NOT NULL DEFAULT ''",'selected_services'=>'longtext','vendor_name'=>"varchar(255) NOT NULL DEFAULT ''",'booking_reason'=>"varchar(500) NOT NULL DEFAULT ''",'booking_date'=>'date DEFAULT NULL','booking_time'=>'time DEFAULT NULL','city'=>"varchar(150) NOT NULL DEFAULT ''",'venue'=>"varchar(255) NOT NULL DEFAULT ''",'participants'=>'int unsigned NOT NULL DEFAULT 0',
                'estimated_cost'=>'decimal(15,2) NOT NULL DEFAULT 0.00','quoted_amount'=>'decimal(15,2) NOT NULL DEFAULT 0.00','notes'=>'text','is_deleted'=>'tinyint(1) NOT NULL DEFAULT 0'
            ),
            'mice_bookings' => array(
                'service_date'=>'date DEFAULT NULL','description'=>'text','purchase_base'=>'decimal(15,2) NOT NULL DEFAULT 0.00','purchase_gst'=>'decimal(15,2) NOT NULL DEFAULT 0.00',
                'purchase_total'=>'decimal(15,2) NOT NULL DEFAULT 0.00','selling_base'=>'decimal(15,2) NOT NULL DEFAULT 0.00','selling_gst'=>'decimal(15,2) NOT NULL DEFAULT 0.00',
                'selling_total'=>'decimal(15,2) NOT NULL DEFAULT 0.00','source_booking_table'=>"varchar(64) NOT NULL DEFAULT ''",'source_booking_id'=>'bigint unsigned DEFAULT NULL','is_deleted'=>'tinyint(1) NOT NULL DEFAULT 0'
            )
        );
        foreach($required as $table=>$columns){foreach($columns as $column=>$definition){
            $check=mysqli_query($this->db,"SHOW COLUMNS FROM `$table` LIKE '".mysqli_real_escape_string($this->db,$column)."'");
            if(!$check || mysqli_num_rows($check)===0){if(!mysqli_query($this->db,"ALTER TABLE `$table` ADD COLUMN `$column` $definition"))throw new Exception('Unable to update MICE schema: '.mysqli_error($this->db));}
        }}
        $sourceIndex=mysqli_query($this->db,"SHOW INDEX FROM mice_bookings WHERE Key_name='idx_mice_booking_source'");
        if($sourceIndex&&mysqli_num_rows($sourceIndex)===0&&!mysqli_query($this->db,'ALTER TABLE mice_bookings ADD KEY idx_mice_booking_source (source_booking_table,source_booking_id)'))throw new Exception('Unable to index MICE booking links: '.mysqli_error($this->db));
    }

    private function respond(array $data, $status = 200)
    {
        $this->response(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $status);
        exit;
    }
}

$api = new API();
$api->processApi();
