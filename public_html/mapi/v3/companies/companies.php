<?php
error_reporting(E_ERROR | E_PARSE);
require_once('../../../api/tcpdf/tcpdf.php');
include "../common.php";
include "../Googl.php";
include "../FCM.php";
include "../../../api/taxis/mail_templates.php";
include "/mail_templates.php";
require_once("../db.php");
require_once("../Rest.inc.php");
require_once('../phpMailer/class.phpmailer.php');
require_once('../email_address_validator.php');

define('BASE_IMG_PATH',"/home2/taxivaxi/public_html/corporate/public_html/images/");
define('BASE_IMG_URL',"https://corporate.taxivaxi.com/images/");

//define('BASE_IMG_PATH',"C:/xampp/htdocs/public_html/business/images/");
//define('BASE_IMG_URL',"http://business.tv/images/");
	
class COMPANIES extends REST 
{

	public $data = "";
	
	private $db = NULL;

	public function __construct(){
		parent::__construct();				// Init parent contructor
		$this->dbConnect();					// Initiate Database connection
	}
	
	public function __destruct() 
	{
		$this->dbClose();					// Initiate Database connection
	}
	/*
	 *  Database connection 
	*/
	private function dbConnect(){
		$this->db = mysqli_connect(DB_SERVER,DB_USER,DB_PASSWORD);
		if($this->db)
			mysqli_select_db($this->db,DB);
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
	public function processApi(){
		$func = strtolower(trim(str_replace("/","",$_REQUEST['request'])));
		if((int)method_exists($this,$func) > 0)
			$this->$func();
		else
			$this->response('',404); // If the method not exist with in this class, response would be "Page not found".
	}
		
	private function _getShortURL()
	{
		$url = "https://taxivaxi-tracking-project.firebaseapp.com/?p=corporate&st=driver&ri=1951434fd86f7c1af10d4b8dc1624460&si=2&k=-L45Fm3c7FYdXE2PKbFl";
		$g = new Googl();
		echo $g->shorten($url);
	}
	
	private function getAdminAppVersion()
	{
		$result = array('Version'=> '1');
		$success = array('success' => "1","error"   => "","response"=>$result);
		$this->response($this->json($success), 200);
	}
	
	private function getAge($date_of_birth)
	{
		$today = date("Y-m-d");
		$date_diff = date_diff(date_create($date_of_birth), date_create($today));
		$age = $date_diff->format('%y');
		return $age;
	}
		
	private function adminlogin()
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];
        $password = $this->_request['password'];

        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try 
        {
            // Input validations
            if (! empty($username) and ! empty($password)) 
            {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) 
                {

                    // $sql = mysqli_query($this->db, "SELECT * from admins where username = '$username' AND password = '$enc_pwd'");
                    $query = "SELECT a.*,al.id `admin_login_id`,al.name,al.contact,al.email `admin_email` from admins `a` inner join admin_logins `al` on a.id = al.admin_id where al.email = '$username' AND al.password = '$enc_pwd'";
                    
                    //echo $query; die;

                    $sql = mysqli_query($this->db, $query);

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $admin_id = $result['id'];
                        $admin_login_id = $result['admin_login_id'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        /* mysqli_query($this->db,"UPDATE admins set access_token = '$token' where id = '$admin_id'"); */
                        mysqli_query($this->db, "INSERT into admins_access_tokens (admin_id, access_token) VALUES ('$admin_login_id', '$token')");
                        $result = array(
                            'access_token' => $token,
                            'admin' => $result,
                            'admin_id' => $admin_id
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
                            'error' => "Invalid Username or Password"
                        );
                        $this->response($this->json($response), 200);
                    }
                } 
				else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Username"
                    );
                    $this->response($this->json($response), 200);
                }
            } 
            else 
            {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username and Password"
                );
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 406);
        }

        // If invalid inputs "Bad Request" status message and reason
        $response = array(
            'success' => "0",
            "error" => "Please Enter Username and Password"
        );
        $this->response($this->json($response), 200);
    }

    private function adminlogout()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        try {
            mysqli_query($this->db, "DELETE from admins_access_tokens  where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from admins where id = '$admin_id' LIMIT 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            }
            $response = array(
                'success' => "1",
                'error' => "",
                "response" => $result
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
		
	private function updateFCMRegID()
	{
		if($this->get_request_method() != "POST"){
			$response = array('success'=> "0",'error'  => "Method Not Acceptable");
			$this->response($this->json($response),406);
		}

		$token_id  = $this->_request['access_token'];
		$admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $admin_login_id = $admin['admin_login_id'];

		$fcm_regid     = $this->_request['fcm_regid'];

		$update_query = "UPDATE admin_logins set fcm_regid = '$fcm_regid' WHERE id = '$admin_login_id'";

		try
		{
			mysqli_query($this->db, $update_query);
			$result= array('user_id'=> $admin_login_id,'message'=> 'FCM RegID Updated Successfully');
			$result = array('access_token'=> $token_id,'user' =>$result);
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}
	    
    private function getAllSpocs()
    {
        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        try {
            $query = "SELECT u.*, sg.subgroup_name, sg.budget `subgroup_budget`, sg.expense `subgroup_expense`, sg.allocated `subgroup_allocated`, sg.unallocated `subgroup_unallocated`, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, g.group_name
				 from users `u` left join subgroups `sg` on u.subgroup_id = sg.id left join `groups` `g` on sg.group_id = g.id left join admins `a` on u.admin_id = a.id WHERE u.admin_id = '$admin_id' and u.status = 1";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $rlt2['SPOC'] = $rlt['user_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['EMP ID'] = $rlt['user_cid'];
                    $rlt2['Email'] = $rlt['email'];
                    $rlt2['Contact'] = $rlt['user_contact'];
                    if ($rlt['status'] == '1')
                        $rlt2['Status'] = "Active";
                    else
                        $rlt2['Status'] = "Inactive";
                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Spocs' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0",'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
	private function sendMultipleRequestCurl($nodes)
    {
        $curl_arr = array();
        $master = curl_multi_init();
        $node_count = count($nodes);

        for ($i = 0; $i < $node_count; $i ++) {
            $url = $nodes[$i];
            $curl_arr[$i] = curl_init($url);
            curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
            // curl_setopt($curl_arr[$i], CURLOPT_POST,1);
            curl_multi_add_handle($master, $curl_arr[$i]);
        }

        do {
            curl_multi_exec($master, $running);
        } while ($running > 0);
    }
	
	// Get All Employees with Details
    private function getAllEmployees()
    {
        $token_id = $this->_request['access_token'];
        
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        
        try 
        {
            $query = "SELECT p.*,g.group_name,sg.subgroup_name,s.user_name `spoc_name` 
					from people `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id";
					
            $query .= " where p.admin_id ='$admin_id' ORDER BY p.people_name";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    array_push($result, $rlt);
                }
 
                $result = array('access_token' => $token_id, 'People' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
	
	//Add New Employee
	private function addEmployee()
    {
        if ($this->get_request_method() != "POST") 
        {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $user_id = $this->_request['spoc_id']; // Spoc Id
        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        $people_contact = $this->_request['people_contact'];
        
        $date_of_birth = $this->_request['date_of_birth'];
        $gender = $this->_request['gender'];
        $home_city = $this->_request['home_city'];
        $aadhar_card_number = $this->_request['aadhar_card_number'];
        
        $age = $this->getAge($date_of_birth);

        try 
        {
            // Get details from spoc table (adminid, groupid, subgroupid)
            $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$user_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $group_id = intval($rlt['group_id']);
            $subgroup_id = intval($rlt['subgroup_id']);

            // Add new people
            mysqli_query($this->db, "INSERT into people (admin_id,group_id,subgroup_id,user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,home_city,gender,date_of_birth, age) VALUES ('$admin_id','$group_id','$subgroup_id','$user_id','$people_cid','$people_name', '$people_contact','$people_email','$aadhar_card_number','$home_city','$gender','$date_of_birth', '$age')");
            mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,home_city,gender,date_of_birth, age) VALUES ('$admin_id','$group_id','$subgroup_id','$user_id','$people_cid','$people_name', '$people_contact','$people_email','$aadhar_card_number','$home_city','$gender','$date_of_birth', '$age')");
            $new_id = mysqli_insert_id($this->db);

            if (! $new_id) 
            {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }

            $result = array('people_id' => $new_id, 'message' => 'Employee Added Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage() . " " . $e->getLine());
            $this->response($this->json($response), 200);
        }
    }
	
	// Edit Employee
    private function editEmployee()
    {
        if ($this->get_request_method() != "POST") 
        {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $people_id = $this->_request['people_id'];
        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_contact = $this->_request['people_contact'];
        $people_email = $this->_request['people_email'];
        $spoc_id = $this->_request['spoc_id'];
        $is_active = $this->_request['is_active'];
        
        $date_of_birth = $this->_request['date_of_birth'];
        $gender = $this->_request['gender'];
        $home_city = $this->_request['home_city'];
        $aadhar_card_number = $this->_request['aadhar_card_number'];
        
        $age = $this->getAge($date_of_birth);
        
        try 
        {
            $sql = mysqli_query($this->db, "SELECT id from people where (people_cid = '$people_cid' OR people_email = '$people_email') and id != '$people_id'");
            if (mysqli_num_rows($sql) > 0) 
            {
            	$response = array('success' => "0", 'error' => 'Employee with same Employee Id or Email Already Exist');
                $this->response($this->json($response), 200);
            }

            $sql = mysqli_query($this->db, "SELECT group_id,subgroup_id from users where id = '$spoc_id'");

            if (mysqli_num_rows($sql) > 0) 
            {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $group_id = $rlt['group_id'];
                $subgroup_id = $rlt['subgroup_id'];
            } 
            else 
            {
            	$response = array('success' => "0", 'error' => 'SPOC Not Valid');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', people_contact = '$people_contact', people_name='$people_name', people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth', age = '$age' WHERE id = '$people_id'");
            
            $query11 = mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', people_contact = '$people_contact', people_name='$people_name', people_email = '$people_email', aadhar_card_number='$aadhar_card_number',home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth', age = '$age' WHERE id = '$people_id'");
            
            if ($query) 
            {
                $sqlp = mysqli_query($this->db, "SELECT p.*, g.group_name, sg.subgroup_name,
					s.user_name `spoc_name` from people `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id
					where p.id ='$people_id'");

                $people_details = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                $result = array('people_id' => $people_id, 'message' => 'Employee Updated Successfully', 'People' => $people_details);
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'Could not edit!!');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
	
	private function getAllTcsTaxiEmployees()
    {
        $token_id = $this->_request['access_token'];

        $admin_id = 0;
		$admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        
        $is_client = '0';
        try {
            $query = "SELECT p.*,g.group_name,sg.subgroup_name,s.user_name `spoc_name` 
					from tcs_taxi_employees `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id";
            if ($user_type == 'spoc')
                $query .= " where p.admin_id IN (SELECT admin_id from users where id = '$admin_id') and p.is_active = '1' ORDER BY p.people_name";
            else
                $query .= " where p.admin_id ='$admin_id' ORDER BY p.people_name";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Employee Name'] = $rlt['people_name'];
                    $rlt2['SPOC'] = $rlt['spoc_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['EMP ID'] = $rlt['people_cid'];
                    $rlt2['Email'] = $rlt['people_email'];
                    $rlt2['Contact'] = $rlt['people_contact'];
                    $rlt2['Age'] = $rlt['age'];
                    $rlt2['Gender'] = $rlt['gender'];
                    $rlt2['ID Proof Type'] = $rlt['id_proof_type'];
                    $rlt2['ID Proof No'] = $rlt['id_proof_no'];
                    $rlt2['Department'] = $rlt['department'];
                    $rlt2['Designation'] = $rlt['designation'];
                    $rlt2['Band'] = $rlt['band'];
                    $rlt2['Reporting Manager'] = $rlt['reporting_manager_name'];
                    $rlt2['Home Location'] = $rlt['home_city'];

                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }

                if ($is_client == '1') {
                    if (! empty($_POST)) {
                        /* Useful $_POST Variables coming from the plugin */
                        $draw = $_POST["draw"]; // counter used by DataTables to ensure that the Ajax returns from server-side processing requests are drawn in sequence by DataTables
                        $orderByColumnIndex = $_POST['order'][0]['column']; // index of the sorting column (0 index based - i.e. 0 is the first record)
                        $orderBy = $_POST['columns'][$orderByColumnIndex]['data']; // Get name of the sorting column from its index
                        $orderType = $_POST['order'][0]['dir']; // ASC or DESC
                        $start = $_POST["start"]; // Paging first record indicator.
                        $length = $_POST['length']; // Number of records that the table can display in the current draw
                        /* END of POST variables */

                        $data = $result;

                        $recordsTotal = count($result);
                        /* SEARCH CASE : Filtered data */
                        if (! empty($_POST['search']['value'])) {

                            /* WHERE Clause for searching */
                            for ($i = 0; $i < count($_POST['columns']); $i ++) {
                                $column = $_POST['columns'][$i]['data']; // we get the name of each column using its index from POST request
                                $where[] = "$column like '%" . $_POST['search']['value'] . "%'";
                            }
                            $where = "AND " . implode(" OR ", $where); // id like '%searchValue%' or name like '%searchValue%' ....
                            /* End WHERE */

                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from tcs_taxi_employees `p`
										left join `groups` `g` on p.group_id = g.id
										left join subgroups `sg` on p.subgroup_id = sg.id
										left join users `s` on p.user_id = s.id
										where p.admin_id =%s %s", $admin_id, $where); // Search query without limit clause (No pagination)

                            $recordsFiltered = count($this->getData($query)); // Count of search result

                            /* SQL Query for search with limit and orderBy clauses */
                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from tcs_taxi_employees `p`
										left join `groups` `g` on p.group_id = g.id
										left join subgroups `sg` on p.subgroup_id = sg.id
										left join users `s` on p.user_id = s.id
										where p.admin_id =%s %s ORDER BY %s %s LIMIT %d, %d", $admin_id, $where, $orderBy, $orderType, $start, $length);
                            $data = $this->getData($query);
                            // $recordsFiltered = count($data);//Count of search result
                        } /* END SEARCH */
                        else {
                            /* SQL Query for search with limit and orderBy clauses */
                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from tcs_taxi_employees `p`
										left join `groups` `g` on p.group_id = g.id
										left join subgroups `sg` on p.subgroup_id = sg.id
										left join users `s` on p.user_id = s.id
										where p.admin_id =%s ORDER BY %s %s LIMIT %d, %d", $admin_id, $orderBy, $orderType, $start, $length);
                            $data = $this->getData($query);
                            $recordsFiltered = count($data); // Count of search result
                        }

                        /* Response to client before JSON encoding */
                        $response = array(
                            "draw" => intval($draw),
                            "recordsTotal" => $recordsTotal,
                            "recordsFiltered" => $recordsFiltered,
                            "data" => $data
                        );

                        echo json_encode($response);
                        die();
                    }
                }

                $result = array(
                    'access_token' => $token_id,
                    'People' => $result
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

    // View People
    private function viewTcsTaxiPeople()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        
        $people_id = $this->_request['people_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from tcs_taxi_employees where id = '$people_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'People' => $result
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
                    'error' => 'No such Employee Found'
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
    
    private function editTcsTaxiPeople()
    {
        if ($this->get_request_method() != "POST") 
        {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);

        $people_id = $this->_request['people_id'];
        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_contact = $this->_request['people_contact'];
        $people_email = $this->_request['people_email'];
        $spoc_id = $this->_request['spoc_id'];
        $is_active = $this->_request['is_active'];
        $tagging_start_date = $this->_request['tagging_start_date'];
        $tagging_end_date = $this->_request['tagging_end_date'];
        $date_of_birth = $this->_request['date_of_birth'];
        $gender = $this->_request['gender'];
        $home_city = $this->_request['home_city'];
        $aadhar_card_number = $this->_request['aadhar_card_number'];
        /*
         * $subgroup_id = $this->_request['subgroup_id'];
         * $group_id = $this->_request['group_id'];
         */
        $sql12 = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$spoc_id' ");
        $rlt = mysqli_fetch_array($sql12, MYSQLI_ASSOC);
        $group_id = intval($rlt['group_id']);
        $subgroup_id = intval($rlt['subgroup_id']);
        
        if($spoc_id == '0' || $spoc_id == 0){
            $is_active = 0;
            $tagging_start_date = '';
            $tagging_end_date = '';
        }
            
        
        try {
            $sql = mysqli_query($this->db, "SELECT id from tcs_taxi_employees where (people_cid = '$people_cid' OR people_email = '$people_email') and id != '$people_id'");
            if (mysqli_num_rows($sql) > 0) {
                
                $this->sendErrorResponse("Employee with same Employee Id or Email Already Exist");
            }
            
            $sqltag = mysqli_query($this->db, "SELECT id FROM tcs_spoc_employee_tagging WHERE is_expired=0 AND employee_id='$people_id' AND ((tagging_start_date BETWEEN '$tagging_start_date' AND '$tagging_end_date') OR (tagging_end_date BETWEEN '$tagging_start_date' AND '$tagging_end_date'))");
            if (mysqli_num_rows($sqltag) > 0) 
            {
                $rlt = mysqli_fetch_array($sqltag, MYSQLI_ASSOC);
                $id = $rlt['id'];
                
                mysqli_query($this->db, "UPDATE tcs_spoc_employee_tagging SET is_expired = 1 WHERE id = '$id'");
                
                //$this->sendErrorResponse("Employee is already tagged for the selected date.");
            }
            

            $query = mysqli_query($this->db, "UPDATE tcs_taxi_employees SET user_id = '$spoc_id', group_id='$group_id', subgroup_id='$subgroup_id' ,is_active='$is_active',tagging_start_date='$tagging_start_date',tagging_end_date='$tagging_end_date' WHERE id = '$people_id'");
            if ($query) 
            {
                //$expire_query = mysqli_query($this->db, "UPDATE tcs_spoc_employee_tagging SET is_expired=1 WHERE employee_id = '$people_id'");
                if($is_active == '0')
                {
					$query = mysqli_query($this->db, "UPDATE tcs_taxi_employees SET user_id = '0', group_id='0', subgroup_id='0' ,is_active='0',tagging_start_date=NULL,tagging_end_date=NULL WHERE id = '$people_id'");
				}
                $query_tagging = "INSERT INTO tcs_spoc_employee_tagging(employee_id,spoc_id,tagging_start_date,tagging_end_date) VALUES('$people_id','$spoc_id','$tagging_start_date','$tagging_end_date')";
                $sql = mysqli_query($this->db, $query_tagging);
                
                $sqlp = mysqli_query($this->db, "SELECT p.*, g.group_name, sg.subgroup_name,
					s.user_name `spoc_name` from tcs_taxi_employees `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id
					where p.id ='$people_id'");

                $people_details = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                $result = array('people_id' => $sqltag, 'message' => 'Employee Tagging Done Successfully', 'People' => $people_details);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'Could not edit!!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllTCSEmployeeTaggingDates()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        $admin = $this->checkAdmin($token_id);
    	$admin_id = $admin['admin_id'];
            
        $employee_id = $this->_request['employee_id'];

        try 
        {
            $sql = mysqli_query($this->db, "SELECT e.*, u.user_name spoc_name, sg.subgroup_name region_name from tcs_spoc_employee_tagging e LEFT JOIN users u ON u.id=e.spoc_id LEFT JOIN subgroups sg ON sg.id=u.subgroup_id WHERE e.employee_id ='$employee_id'");

            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    array_push($result, $rlt);
                }

                $result = array('access_token' => $token_id, 'Dates' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'No Tagging Found');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e)
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function addAssessmentCode()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $assessment_code = $this->_request['assessment_code'];
        $code_desc = mysqli_escape_string($this->db, $this->_request['code_desc']);
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $service_from_date = $this->_request['service_from_date'];
        //$service_from_date .= ' 00:00:00';
        $service_to_date = $this->_request['service_to_date'];
        //$service_to_date .= ' 23:59:59';
        try {

            $sql = mysqli_query($this->db, "SELECT id from assessment_codes where assessment_code = '$assessment_code' and ((('$from_date' between from_date and to_date) OR ('$to_date' between from_date and to_date)) OR is_active = 1)");
            if (mysqli_num_rows($sql) > 0) {
                $response = array(
                    'success' => "0",
                    'error' => 'Assessment Code ' . $assessment_code . ' already exist'
                );
                $this->response($this->json($response), 200);
            }
            try {
                mysqli_query($this->db, "INSERT into assessment_codes (assessment_code, code_desc, from_date, to_date, service_from_date, service_to_date, admin_id) VALUES ('$assessment_code', '$code_desc', '$from_date', '$to_date', '$service_from_date', '$service_to_date', '$admin_id')");
                $id = mysqli_insert_id($this->db);
                if ($id) 
                {
                	$query_sd = "INSERT INTO assessment_code_service_dates(assessment_id,admin_login_id,valid_from,valid_till) VALUES('$id','$admin_id','$service_from_date','$service_to_date')";
            $sql = mysqli_query($this->db, $query_sd);
                
                    $result = array(
                        'access_token' => $token_id,
                        'message' => 'Assessment Code Added Successfully!'
                    );
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } 
                else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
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
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function getAllAssessmentCodes()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $user_type = 'cadmin';

        $is_download = '0';
        $show_all = '0';
        
        

        try {
            

			$query = "select * from assessment_codes where admin_id='$admin_id' AND to_date > '2018-12-31' ORDER BY is_active desc";
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Code Description'] = $rlt['code_desc'];
                    $rlt2['Valid From'] = date('Y-m-d', strtotime($rlt['from_date']));
                    $rlt2['Valid Till'] = date('Y-m-d', strtotime($rlt['to_date']));
                    $rlt2['Service From Date'] = date('Y-m-d', strtotime($rlt['service_from_date']));
                    $rlt2['Service To Date'] = date('Y-m-d', strtotime($rlt['service_to_date']));
                    if ($rlt['is_active'] == '1')
                        $rlt2['Status'] = 'Active';
                    else
                        $rlt2['Status'] = 'Deactivated';

                    $rlt2['Created'] = date('Y-m-d', strtotime($rlt['created']));
                    $rlt2['Last Modified'] = date('Y-m-d', strtotime($rlt['modified']));

                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }
                $result2 = array(
                    'access_token' => $token_id,
                    'AssCodes' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result2
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => 'No Result Found'
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function addAssessmentServiceDate()
    {
        if ($this->get_request_method() != "POST") 
        {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $assessment_id = $this->_request['assessment_id']; // Assessment Id
        $valid_from = $this->_request['valid_from'];
        $valid_till = $this->_request['valid_till'];
        
        try 
        {
            $query_tagging = "INSERT INTO assessment_code_service_dates(assessment_id,admin_login_id,valid_from,valid_till) VALUES('$assessment_id','$admin_id','$valid_from','$valid_till')";
            $sql = mysqli_query($this->db, $query_tagging);
            
            $new_entry_id = mysqli_insert_id($this->db);
            if($new_entry_id)
            {
				$result = array('assessment_id' => $assessment_id, 'message' => 'Service Date Added Successfully');
				$success = array('success' => "1", "error" => "", "response" => $result);
            	$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success' => "0", 'error' => mysqli_error($this->db));
            	$this->response($this->json($response), 200);
			}
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage() . " " . $e->getLine());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAssessmentServiceDates()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = 0;

       	$admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $assessment_id = $this->_request['assessment_id'];

        try 
        {
            $sql = mysqli_query($this->db, "SELECT * from assessment_code_service_dates where is_deleted=0 AND assessment_id = '$assessment_id'");

            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }

                $result = array('access_token' => $token_id, 'Dates' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array(
                    'success' => "0",
                    'error' => 'No Service Date Found'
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
    
    private function searchTaxiBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        
        $admin_id = $admin['admin_id'];

        $booking_id = $this->_request['booking_id'];
        /*$pickup_date = $this->_request['pickup_date'];
        $pickup_location = $this->_request['pickup_location'];
        $city_id = $this->_request['city_id'];
        $spoc_id = $this->_request['spoc_id'];
        $people_id = $this->_request['people_id'];
        $operator_name = $this->_request['operator_name'];
        $external_reference_no = $this->_request['crn_no'];*/

        try {
            $query = "SELECT b.id, b.reference_no, b.ass_code `assessment_code`, c.name `city`, b.pickup_location, b.drop_location, b.pickup_datetime, b.booking_date, b.approved_date, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.no_of_seats, b.operator_id, b.operator_name, b.operator_contact, b.driver_name, b.driver_contact, b.taxi_reg_no, tt.name `taxi_type_name`, b.tour_type, b.taxi_model_name `taxi_model_name_radio`, tm.name `taxi_model_name`, b.operator_package, r.package_name `client_package_name`, b.taxi_type_id, b.city_id, u.user_name `spoc_name`, u.user_contact `spoc_contact`
			from bookings `b`
			left join cities `c` on b.city_id = c.id
			left join rates `r` on r.id = b.rate_id
			left join taxi_types `tt` on b.taxi_type_id = tt.id
			left join taxi_models `tm` on tm.id = b.taxi_model_id
			left join `groups` `g` on b.group_id = g.id
			left join user_bookings `ub` on b.id = ub.booking_id
			left join users `u` on ub.user_id = u.id
			left join admins `a` on b.admin_id = a.id";

            $query .= " WHERE b.admin_id = '$admin_id' AND b.reference_no = '$booking_id'";

            if ($pickup_date) {
                if ($booking_id)
                    $query .= " OR b.pickup_datetime like '$pickup_date%'";
                else
                    $query .= " AND b.pickup_datetime like '$pickup_date%'";
            }

            if ($pickup_location) {
                if ($booking_id)
                    $query .= " OR b.pickup_location like '%$pickup_location%'";
                else
                    $query .= " AND b.pickup_location like '%$pickup_location%'";
            }

            if ($city_id) {
                if ($booking_id)
                    $query .= " OR b.city_id = '$city_id'";
                else
                    $query .= " AND b.city_id = '$city_id'";
            }
            if ($spoc_id) {
                if ($booking_id)
                    $query .= " OR ub.user_id = '$spoc_id'";
                else
                    $query .= " AND ub.user_id = '$spoc_id'";
            }

            if ($operator_name) {
                if ($booking_id)
                    $query .= " OR b.operator_name like '%$operator_name%'";
                else
                    $query .= " AND b.operator_name like '%$operator_name%' AND DATEDIFF( NOW( ) , b.pickup_datetime) < 366";
            }
            if ($external_reference_no) {
                if ($booking_id)
                    $query .= " OR b.external_reference_no like '%$external_reference_no%'";
                else
                    $query .= " AND b.external_reference_no like '%$external_reference_no%'";
            }

        
            $query .= " ORDER BY b.pickup_datetime desc LIMIT 1";
            // echo $query; die;

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC); 
                

                    $booking_id = $rlt['id'];
                    
                    $rlt['pickup_datetime'] = date('d M Y | H:i', strtotime($rlt['pickup_datetime']));
					$rlt['booking_datetime'] = date('d M Y | H:i', strtotime($rlt['approved_date']));

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    if (mysqli_num_rows($sql2) > 0) 
                    {
                    	$i = 0;
                    	$oes = array();
                        while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
                        {
                        	if($i == 0)
                        	{
								$rlt['employee_name'] = $rlt2['employee_name'];
                        		$rlt['employee_contact'] = $rlt2['employee_contact'];
                        		$rlt['employee_email'] = $rlt2['employee_email'];
                        		$rlt['employee_cid'] = $rlt2['employee_cid'];
							}
							$oes[] = $rlt2;
							$i++;
						}
                        $rlt['People'] = $oes;
                    }
                    
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
					$status_taxivaxi      = $rlt['status_auth_taxivaxi'];
					$status_spoc          = $rlt['status_user'];
					$tour_type = $rlt['tour_type'];
					$status_taxivaxi_color= '#022579';

					$status_auth1         = $rlt['status_auth1'];
					$status_auth2         = $rlt['status_auth2'];

					$status_company       = '';
					$status_company_color = '#022579';
					
					
					if($status_spoc == '2'){
						$status_company       = 'Cancelled | SPOC';
						$status_company_color = '#DC040E';
					}
					elseif($status_auth1 == '0' && $status_auth2 == '0'){
						$status_company       = 'Pending | Approver';
						$status_company_color = '#F95705';
					}
					elseif($status_auth1 == '2' || $status_auth2 == '2'){
						$status_company       = 'Rejected | Approver';
						$status_company_color = '#DC040E';
					}
					else
					{
						$status_company       = 'Approved';
						$status_company_color = '#089845';
					}

					switch($status_taxivaxi){
						case '0':
						{
							$status_taxivaxi       = 'Pending';
							$status_taxivaxi_color = '#F95705';
							break;
						}
						case '1':
						{
							$status_taxivaxi       = 'Accepted';
							$status_taxivaxi_color = '#022579';
							break;
						}
						case '2':
						{
							$status_taxivaxi       = 'Rejected';
							$status_taxivaxi_color = '#DC040E';
							break;
						}
						case '3':
						{
							$status_taxivaxi       = 'Assigned';
							$status_taxivaxi_color = '#089845';
							break;
						}
					}
					
					switch($tour_type)
					{
						case '0':
						{
							$rlt['tour_type'] = 'Radio';
							break;
						}
						case '1':
						{
							$rlt['tour_type'] = 'Local';
							break;
						}
						case '2':
						{
							$rlt['tour_type'] = 'Outstation';
							break;
						}
					}
					
					$rlt['status_company'] = $status_company;
					$rlt['status_company_color'] = $status_company_color;
					$rlt['status_tv'] = $status_taxivaxi;
					$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
					
                    //$result[] = $rlt;
                //}
                $result = array('access_token' => $token_id, 'Bookings' => $rlt);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function searchBusBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        
        $admin_id = $admin['admin_id'];

        $booking_id = $this->_request['booking_id'];
        

        try {
            $query = "SELECT b.id, b.reference_no, b.assessment_code, b.assessment_city, b.pickup_city, b.drop_city, b.date_of_journey, b.pickup_datetime_taxivaxi, b.booking_datetime, b.auth_accept_time, b.status_spoc, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.operator_name, b.operator_contact, b.ticket_number, b.pnr_number, b.seat_number, b.bus_type_priority_1, b.bus_type_priority_2, b.bus_type_priority_3, b.bus_type_allocated, p.people_cid `employee_cid`, p.people_name `employee_name`, p.people_contact `employee_contact`, p.people_email `employee_email`, u.user_name `spoc_name`, u.user_contact `spoc_contact`
			from bus_bookings `b`
			left join `groups` `g` on b.group_id = g.id
			left join users `u` on b.user_id = u.id
			left join people `p` ON b.people_id = p.id
			left join admins `a` on b.admin_id = a.id";

            $query .= " WHERE b.admin_id = '$admin_id' AND b.reference_no = '$booking_id'";
        
            $query .= " ORDER BY b.date_of_journey desc LIMIT 1";

			//$response = array('success' => "0", 'error' => $query);
        	//$this->response($this->json($response), 200);
			
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC); 
                

                $booking_id = $rlt['id'];
                
                $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
				$status_taxivaxi      = $rlt['status_auth_taxivaxi'];
				$status_spoc          = $rlt['status_spoc'];
				$status_taxivaxi_color= '#022579';

				if($status_auth_taxivaxi == '3')
					$rlt['date_of_journey'] = date('d M Y | H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
				else
                	$rlt['date_of_journey'] = date('d M Y | H:i', strtotime($rlt['date_of_journey']));
                	
				$rlt['booking_datetime'] = date('d M Y | H:i', strtotime($rlt['auth_accept_time']));

                
            
				$status_auth1         = $rlt['status_auth1'];
				$status_auth2         = $rlt['status_auth2'];

				$status_company       = '';
				$status_company_color = '#022579';
				
				
				if($status_spoc == '2'){
					$status_company       = 'Cancelled | SPOC';
					$status_company_color = '#DC040E';
				}
				elseif($status_auth1 == '0' && $status_auth2 == '0'){
					$status_company       = 'Pending | Approver';
					$status_company_color = '#F95705';
				}
				elseif($status_auth1 == '2' || $status_auth2 == '2'){
					$status_company       = 'Rejected | Approver';
					$status_company_color = '#DC040E';
				}
				else
				{
					$status_company       = 'Approved';
					$status_company_color = '#089845';
				}

				switch($status_taxivaxi){
					case '0':
					{
						$status_taxivaxi       = 'Pending';
						$status_taxivaxi_color = '#F95705';
						break;
					}
					case '1':
					{
						$status_taxivaxi       = 'Accepted';
						$status_taxivaxi_color = '#022579';
						break;
					}
					case '2':
					{
						$status_taxivaxi       = 'Rejected';
						$status_taxivaxi_color = '#DC040E';
						break;
					}
					case '3':
					{
						$status_taxivaxi       = 'Assigned';
						$status_taxivaxi_color = '#089845';
						break;
					}
				}
				
				$rlt['status_company'] = $status_company;
				$rlt['status_company_color'] = $status_company_color;
				$rlt['status_tv'] = $status_taxivaxi;
				$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
					
                $result = array('access_token' => $token_id, 'Bookings' => $rlt);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function searchTrainBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        
        $admin_id = $admin['admin_id'];

        $booking_id = $this->_request['booking_id'];
        

        try {
            $query = "SELECT b.id, b.reference_no, b.assessment_code, b.assessment_city, b.pickup_city, b.drop_city, b.date_of_journey, b.pickup_datetime_taxivaxi, b.booking_datetime, b.auth_accept_time, b.status_spoc, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.operator_name, b.operator_contact, b.ticket_number, b.pnr_number, b.seat_number, b.bus_type_priority_1, b.bus_type_priority_2, b.bus_type_priority_3, b.bus_type_allocated, p.people_cid `employee_cid`, p.people_name `employee_name`, p.people_contact `employee_contact`, p.people_email `employee_email`, u.user_name `spoc_name`, u.user_contact `spoc_contact`
			from bus_bookings `b`
			left join `groups` `g` on b.group_id = g.id
			left join users `u` on b.user_id = u.id
			left join people `p` ON b.people_id = p.id
			left join admins `a` on b.admin_id = a.id";

            $query .= " WHERE b.admin_id = '$admin_id' AND b.reference_no = '$booking_id'";
        
            $query .= " ORDER BY b.date_of_journey desc LIMIT 1";

			//$response = array('success' => "0", 'error' => $query);
        	//$this->response($this->json($response), 200);
			
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC); 
                

                $booking_id = $rlt['id'];
                
                $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
				$status_taxivaxi      = $rlt['status_auth_taxivaxi'];
				$status_spoc          = $rlt['status_spoc'];
				$status_taxivaxi_color= '#022579';

				if($status_auth_taxivaxi == '3')
					$rlt['date_of_journey'] = date('d M Y | H:i', strtotime($rlt['pickup_datetime_taxivaxi']));
				else
                	$rlt['date_of_journey'] = date('d M Y | H:i', strtotime($rlt['date_of_journey']));
                	
				$rlt['booking_datetime'] = date('d M Y | H:i', strtotime($rlt['auth_accept_time']));

                
            
				$status_auth1         = $rlt['status_auth1'];
				$status_auth2         = $rlt['status_auth2'];

				$status_company       = '';
				$status_company_color = '#022579';
				
				
				if($status_spoc == '2'){
					$status_company       = 'Cancelled | SPOC';
					$status_company_color = '#DC040E';
				}
				elseif($status_auth1 == '0' && $status_auth2 == '0'){
					$status_company       = 'Pending | Approver';
					$status_company_color = '#F95705';
				}
				elseif($status_auth1 == '2' || $status_auth2 == '2'){
					$status_company       = 'Rejected | Approver';
					$status_company_color = '#DC040E';
				}
				else
				{
					$status_company       = 'Approved';
					$status_company_color = '#089845';
				}

				switch($status_taxivaxi){
					case '0':
					{
						$status_taxivaxi       = 'Pending';
						$status_taxivaxi_color = '#F95705';
						break;
					}
					case '1':
					{
						$status_taxivaxi       = 'Accepted';
						$status_taxivaxi_color = '#022579';
						break;
					}
					case '2':
					{
						$status_taxivaxi       = 'Rejected';
						$status_taxivaxi_color = '#DC040E';
						break;
					}
					case '3':
					{
						$status_taxivaxi       = 'Assigned';
						$status_taxivaxi_color = '#089845';
						break;
					}
				}
				
				$rlt['status_company'] = $status_company;
				$rlt['status_company_color'] = $status_company_color;
				$rlt['status_tv'] = $status_taxivaxi;
				$rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
					
                $result = array('access_token' => $token_id, 'Bookings' => $rlt);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } 
            else 
            {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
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
    
	//--------------------------------UTILITY------------------------------//

	function getData($query)
    {
        $result = mysqli_query($this->db, $query);
        $data = array();
        foreach ($result as $row) {
            $data[] = $row;
        }
        return $data;
    }
    
	public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL)
	{
		$output_path = getcwd();
		$pos = strrpos($output_path, "/api");
		$output_path = substr($output_path,0,$pos+1);
		if($image_name)
			$img_name = $image_name . "." . $image_ext;
		else
			$img_name = time() . "." . $image_ext;
		$output_path = BASE_IMG_PATH.$folder_name."/".$img_name;
		$output = base64_to_image($base64_string,$output_path);
		return $img_name; //return image name to save in database
	}

	private function clean($string)
	{
		$string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
		$string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

		return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
	}

	/*
	 *	Encode array into JSON
	*/
	private function json($data)
	{
		if(is_array($data)){
			return json_encode($data);
		}
	}
}

// Initiiate Library
$api = new COMPANIES;
$api->processApi();
	
?>