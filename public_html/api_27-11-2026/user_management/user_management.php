<?php
ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', 1);


header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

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



 
   




private function importAllUserOPSInKeyclok()
{
    try {

        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '512M');
        set_time_limit(0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $response = array('success'=> "0",'error'  => 'Invalid Request Method');
            $this->response($this->json($response),405);
            return;
        }

        $token = $this->getAccessToken();

        $query = "SELECT id, username, email, contact_no 
                  FROM taxivaxi_admins
                  WHERE status=1";

        $res = mysqli_query($this->db,$query);

        if(mysqli_num_rows($res)==0){
            $response = array('success'=> "0",'error'  => 'No users found');
            $this->response($this->json($response),200);
        }

        $total_existing = mysqli_num_rows($res);

        $success_count = 0;
        $duplicate_count = 0;
        $fail_count = 0;

        $duplicate_users = array();

        while($row = mysqli_fetch_assoc($res))
        {
            $clean_username = strtolower(str_replace(' ', '.', trim($row['username'])));
            $keycloak_password = "Temp@123";

            $name_parts = explode(' ', trim($row['username']));

            $firstName = $name_parts[0];
            $lastName = isset($name_parts[1]) ? $name_parts[1] : '';
            $contact_no = $row['contact_no'];

            $user_data = array(
                "username" => $row['email'],
                "enabled" => true,
                "email" => $row['email'],
                "emailVerified" => true,
                "firstName" => $firstName,
                "lastName" => $lastName,
                "attributes" => array(
                    "contact_no" => $contact_no
                ),
                "credentials" => array(
                    array(
                        "type" => "password",
                        "value" => $keycloak_password,
                        "temporary" => true
                    )
                ),
                "requiredActions" => array("UPDATE_PASSWORD")
            );

            

            $ch = curl_init();

            curl_setopt_array($ch, array(
                CURLOPT_URL => "https://trialapp.in/admin/realms/cotrav-OPS/users",
                CURLOPT_HTTPHEADER => array(
                    "Authorization: Bearer ".$access_token,
                    "Content-Type: application/json"
                ),
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($user_data),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false
            ));

            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $keycloak_id = NULL;
            $status = 0;
            $fail_reason = NULL;

       

            if($httpcode == 201)
            {
               
                for($i=0; $i<3; $i++)
                {
                    $search_url = "https://trialapp.in/admin/realms/cotrav-OPS/users?email=".$row['email'];

                    $ch = curl_init();

                    curl_setopt_array($ch,array(
                        CURLOPT_URL=>$search_url,
                        CURLOPT_HTTPHEADER=>array(
                            "Authorization: Bearer ".$access_token
                        ),
                        CURLOPT_RETURNTRANSFER=>true,
                        CURLOPT_SSL_VERIFYPEER=>false
                    ));

                    $search_response = curl_exec($ch);
                    curl_close($ch);

                    $users = json_decode($search_response,true);

                    if(isset($users[0]['id'])){
                        $keycloak_id = $users[0]['id'];
                        break;
                    }

                    sleep(1); // wait
                }

                $status = 1;
                $success_count++;
            }
            else if($httpcode == 409)
            {
                $status = 2;
                $fail_reason = "User Already Exists";
                $duplicate_count++;

                $duplicate_users[] = array(
                    "id" => $row['id'],
                    "username" => $row['username'],
                    "email" => $row['email'],
                    "contact_no" => $contact_no
                );
            }
            else
            {
                $status = 3;
                $fail_reason = $response;
                $fail_count++;
            }

           

            if($status != 2)
            {
                $insert_log = "INSERT INTO keycloak_users
                (user_id,username,email,first_name,last_name,contact_no,keycloak_user_id,sync_status,fail_reason)
                VALUES
                (
                '".$row['id']."',
                '".$row['email']."',
                '".$row['email']."',
                '".$firstName."',
                '".$lastName."',
                '".$contact_no."',
                ".($keycloak_id ? "'$keycloak_id'" : "NULL").",
                '$status',
                ".($fail_reason ? "'".mysqli_real_escape_string($this->db,$fail_reason)."'" : "NULL")."
                )";

                mysqli_query($this->db,$insert_log);
            }

          

            if($keycloak_id != NULL){
                $update_admin = "UPDATE taxivaxi_admins
                SET keycloak_user_id='$keycloak_id'
                WHERE id=".$row['id'];

                mysqli_query($this->db,$update_admin);
            }
        }

       

        $result = array(
            "total_existing" => $total_existing,
            "total_success"=>$success_count,
            "total_duplicate"=>$duplicate_count,
            "total_failed"=>$fail_count,
            "duplicate_users"=>$duplicate_users
        );

        $success = array(
            "success"=>"1",
            "error"=>"",
            "message"=>"Bulk user import completed",
            "response"=>$result
        );

        $this->response($this->json($success),200);

    }

    catch(Exception $e){
        $response = array('success'=> "0",'error'  => $e->getMessage());
        $this->response($this->json($response),200);
    }
}



// private function addUserKeyclock()
// {
//     try {

//         $input = json_decode(file_get_contents("php://input"), true);

//         $user = $input['userdetails'] ?? [];
//         $permissions = $input['permission'] ?? [];

//         $username   = trim($user['username'] ?? '');
//         $email      = trim($user['email'] ?? '');
//         $first_name = trim($user['first_name'] ?? '');
//         $last_name  = trim($user['last_name'] ?? '');
//         $contact_no = trim($user['contact_no'] ?? '');

//         if(empty($username) || empty($email)){
//             return $this->response($this->json([
//                 "success" => "0",
//                 "error" => "Username and Email required"
//             ]),200);
//         }

//         $access_token = $this->getAccessToken();

//         if(empty($access_token)){
//             return $this->response($this->json([
//                 "success" => "0",
//                 "error" => "Access token not generated"
//             ]),200);
//         }

//         $realm = "cotrav-OPS";
//         $clientId = "cotrav-OPS-app";

//         $user_data = [
//             "username" => $username,
//             "enabled" => true,
//             "email" => $email,
//             "emailVerified" => true,
//             "firstName" => $first_name,
//             "lastName" => $last_name
//         ];

//         $ch = curl_init();
//         curl_setopt_array($ch, [
//             CURLOPT_URL => "https://trialapp.in/admin/realms/$realm/users",
//             CURLOPT_HTTPHEADER => [
//                 "Authorization: Bearer ".$access_token,
//                 "Content-Type: application/json"
//             ],
//             CURLOPT_POST => true,
//             CURLOPT_POSTFIELDS => json_encode($user_data),
//             CURLOPT_RETURNTRANSFER => true,
//             CURLOPT_SSL_VERIFYPEER => false,
//             CURLOPT_SSL_VERIFYHOST => false
//         ]);

//         $response = curl_exec($ch);
//         $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
//         curl_close($ch);

//         if($httpcode == 201)
//         {
//             $search_url = "https://trialapp.in/admin/realms/$realm/users?username=".$username;

//             $ch = curl_init();
//             curl_setopt_array($ch,[
//                 CURLOPT_URL=>$search_url,
//                 CURLOPT_HTTPHEADER=>[
//                     "Authorization: Bearer ".$access_token
//                 ],
//                 CURLOPT_RETURNTRANSFER=>true,
//                 CURLOPT_SSL_VERIFYPEER=>false,
//                 CURLOPT_SSL_VERIFYHOST=>false
//             ]);

//             $search_response = curl_exec($ch);
//             curl_close($ch);

//             $users = json_decode($search_response,true);

//             if(!isset($users[0]['id'])){
//                 return $this->response($this->json([
//                     "success" => "0",
//                     "error" => "User created but ID not found"
//                 ]),200);
//             }

//             $keycloak_id = $users[0]['id'];

          
//             $status = 1;
//             $fail_reason = NULL;

//             $insert_log = "INSERT INTO keycloak_users
//             (user_id,username,email,first_name,last_name,contact_no,keycloak_user_id,sync_status,fail_reason)
//             VALUES
//             (
//                 NULL,
//                 '".$username."',
//                 '".$email."',
//                 '".$first_name."',
//                 '".$last_name."',
//                 '".$contact_no."',
//                 ".($keycloak_id ? "'$keycloak_id'" : "NULL").",
//                 '".$status."',
//                 NULL
//             )";

//             mysqli_query($this->db,$insert_log);

//             // ✅ UPDATE taxivaxi_admins
//             if($keycloak_id != NULL){
//                 $update_admin = "UPDATE taxivaxi_admins
//                 SET keycloak_user_id='$keycloak_id'
//                 WHERE email='".$email."'";

//                 mysqli_query($this->db,$update_admin);
//             }

//             $clientUuid = $this->getClientUuid($realm, $clientId, $access_token);

//             $assignedRoles = [];

//             if (!empty($permissions) && $clientUuid) {

//                 foreach ($permissions as $roleName) {

//                     $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $access_token);

//                     if ($roleUuid) {

//                         $assigned = $this->assignRoleToUser(
//                             $realm,
//                             $keycloak_id,
//                             $clientUuid,
//                             $roleName,
//                             $roleUuid,
//                             $access_token
//                         );

//                         if ($assigned) {
//                             $assignedRoles[] = $roleName;
//                         }
//                     }
//                 }
//             }

//             $reset_url = "https://trialapp.in/admin/realms/$realm/users/".$keycloak_id."/execute-actions-email";

//             $actions = json_encode(["UPDATE_PASSWORD"]);

//             $ch = curl_init();
//             curl_setopt_array($ch, [
//                 CURLOPT_URL => $reset_url,
//                 CURLOPT_CUSTOMREQUEST => "PUT",
//                 CURLOPT_POSTFIELDS => $actions,
//                 CURLOPT_HTTPHEADER => [
//                     "Authorization: Bearer ".$access_token,
//                     "Content-Type: application/json"
//                 ],
//                 CURLOPT_RETURNTRANSFER => true,
//                 CURLOPT_SSL_VERIFYPEER => false,
//                 CURLOPT_SSL_VERIFYHOST => false
//             ]);

//             $mail_response = curl_exec($ch);
//             $mail_httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
//             curl_close($ch);

//             return $this->response($this->json([
//                 "success" => "1",
//                 "message" => "User created with roles & permissions",
//                 "keycloak_id" => $keycloak_id,
//                 "assigned_roles" => $assignedRoles,
//                 "mail_status" => ($mail_httpcode == 204) ? "Mail Sent" : "Mail Failed"
//             ]),200);
//         }

//         else if($httpcode == 409)
//         {
//             return $this->response($this->json([
//                 "success" => "0",
//                 "error" => "User already exists"
//             ]),200);
//         }

//         else
//         {
           
//             $status = "failed";
//             $fail_reason = mysqli_real_escape_string($this->db,$response);

//             $insert_log = "INSERT INTO keycloak_users
//             (user_id,username,email,first_name,last_name,contact_no,keycloak_user_id,sync_status,fail_reason)
//             VALUES
//             (
//                 NULL,
//                 '".$username."',
//                 '".$email."',
//                 '".$first_name."',
//                 '".$last_name."',
//                 '".$contact_no."',
//                 NULL,
//                 '".$status."',
//                 '".$fail_reason."'
//             )";

//             mysqli_query($this->db,$insert_log);

//             return $this->response($this->json([
//                 "success" => "0",
//                 "error" => "User creation failed",
//                 "httpcode" => $httpcode,
//                 "response" => $response
//             ]),200);
//         }

//     } catch(Exception $e){

//         return $this->response($this->json([
//             "success" => "0",
//             "error" => $e->getMessage()
//         ]),200);
//     }
// }

private function addUserKeyclock()
{
    try {

        $input = json_decode(file_get_contents("php://input"), true);

        $user = $input['userdetails'] ?? [];
        $permissions = $input['permission'] ?? [];

        $username   = trim($user['username'] ?? '');
        $email      = trim($user['email'] ?? '');
        $first_name = trim($user['first_name'] ?? '');
        $last_name  = trim($user['last_name'] ?? '');
        $contact_no = trim($user['contact_no'] ?? '');

        if(empty($username) || empty($email)){
            return $this->response($this->json([
                "success" => "0",
                "error" => "Username and Email required"
            ]),200);
        }

        $access_token = $this->getAccessToken();

        if(empty($access_token)){
            return $this->response($this->json([
                "success" => "0",
                "error" => "Access token not generated"
            ]),200);
        }

        $realm = "cotrav-OPS";
        $clientId = "cotrav-OPS-app";

        $user_data = [
            "username" => $username,
            "enabled" => true,
            "email" => $email,
            "emailVerified" => true,
            "firstName" => $first_name,
            "lastName" => $last_name
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => "https://trialapp.in/admin/realms/$realm/users",
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer ".$access_token,
                "Content-Type: application/json"
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($user_data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if($httpcode == 201)
        {
            $search_url = "https://trialapp.in/admin/realms/$realm/users?username=".$username;

            $ch = curl_init();
            curl_setopt_array($ch,[
                CURLOPT_URL=>$search_url,
                CURLOPT_HTTPHEADER=>[
                    "Authorization: Bearer ".$access_token
                ],
                CURLOPT_RETURNTRANSFER=>true,
                CURLOPT_SSL_VERIFYPEER=>false,
                CURLOPT_SSL_VERIFYHOST=>false
            ]);

            $search_response = curl_exec($ch);
            curl_close($ch);

            $users = json_decode($search_response,true);

            if(!isset($users[0]['id'])){
                return $this->response($this->json([
                    "success" => "0",
                    "error" => "User created but ID not found"
                ]),200);
            }

            $keycloak_id = $users[0]['id'];

      
            $status = 1;

            $insert_log = "INSERT INTO keycloak_users
            (user_id,username,email,first_name,last_name,contact_no,keycloak_user_id,sync_status,fail_reason)
            VALUES
            (
                NULL,
                '".$username."',
                '".$email."',
                '".$first_name."',
                '".$last_name."',
                '".$contact_no."',
                '". $keycloak_id ."',
                '".$status."',
                NULL
            )";

            mysqli_query($this->db,$insert_log);


            $token = bin2hex(random_bytes(32));

   
        $expiry = date("Y-m-d H:i:s", strtotime("+3 hours"));

      
     mysqli_query($this->db,"
        INSERT INTO user_password_tokens
        (keycloak_user_id,email,token,expiry)
        VALUES
        (
            '".$keycloak_id."',
            '".$email."',
            '".$token."',
            '".$expiry."'
        )");

           
            if($keycloak_id != NULL){
                $update_admin = "UPDATE taxivaxi_admins
                SET keycloak_user_id='$keycloak_id'
                WHERE email='".$email."'";

                mysqli_query($this->db,$update_admin);
            }

            $clientUuid = $this->getClientUuid($realm, $clientId, $access_token);

            $assignedRoles = [];

            if (!empty($permissions) && $clientUuid) {

                foreach ($permissions as $roleName) {

                    $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $access_token);

                    if ($roleUuid) {

                        $assigned = $this->assignRoleToUser(
                            $realm,
                            $keycloak_id,
                            $clientUuid,
                            $roleName,
                            $roleUuid,
                            $access_token
                        );

                        if ($assigned) {
                            $assignedRoles[] = $roleName;
                        }
                    }
                }
            }
              
          
            $redirect_uri = urlencode("https://cotrav-monorepo-frontend.vercel.app/auth/set-password?token=".$token);

            $reset_url = "https://trialapp.in/admin/realms/$realm/users/".$keycloak_id. 
                         "/execute-actions-email?client_id=".$clientId.
                         "&redirect_uri=".$redirect_uri;

                       

            $actions = json_encode(["UPDATE_PASSWORD"]);

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $reset_url,
                CURLOPT_CUSTOMREQUEST => "PUT",
                CURLOPT_POSTFIELDS => $actions,
                CURLOPT_HTTPHEADER => [
                    "Authorization: Bearer ".$access_token,
                    "Content-Type: application/json"
                ],
                CURLOPT_RETURNTRANSFER => true
            ]);

            $mail_response = curl_exec($ch);
            $mail_httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $this->response($this->json([
                "success" => "1",
                "message" => "User created with roles & permissions",
                "keycloak_id" => $keycloak_id,
                "assigned_roles" => $assignedRoles,
                "mail_status" => ($mail_httpcode == 204) ? "Mail Sent" : "Mail Failed"
            ]),200);
        }

        else if($httpcode == 409)
        {
            return $this->response($this->json([
                "success" => "0",
                "error" => "User already exists"
            ]),200);
        }

        else
        {
            $status = "failed";
            $fail_reason = mysqli_real_escape_string($this->db,$response);

            $insert_log = "INSERT INTO keycloak_users
            (user_id,username,email,first_name,last_name,contact_no,keycloak_user_id,sync_status,fail_reason)
            VALUES
            (
                NULL,
                '".$username."',
                '".$email."',
                '".$first_name."',
                '".$last_name."',
                '".$contact_no."',
                NULL,
                '".$status."',
                '".$fail_reason."'
            )";

            mysqli_query($this->db,$insert_log);

            return $this->response($this->json([
                "success" => "0",
                "error" => "User creation failed",
                "httpcode" => $httpcode,
                "response" => $response
            ]),200);
        }

    } catch(Exception $e){

        return $this->response($this->json([
            "success" => "0",
            "error" => $e->getMessage()
        ]),200);
    }
}


private function verifyToken()
{
    $input = json_decode(file_get_contents("php://input"), true);

    $keycloak_id = $input['keycloak_id'] ?? '';

    if(empty($keycloak_id)){
        return $this->response($this->json([
            "success" => 0,
            "error" => "Keycloak ID missing"
        ]),200);
    }

    $keycloak_id = mysqli_real_escape_string($this->db, $keycloak_id);

    $query = mysqli_query($this->db,"
        SELECT token, email, expiry 
        FROM user_password_tokens
        WHERE keycloak_user_id='$keycloak_id'
        AND used=0
        ORDER BY id DESC
        LIMIT 1
    ");

    $data = mysqli_fetch_assoc($query);

    if(!$data){
        return $this->response($this->json([
            "success" => 0,
            "error" => "No active token found"
        ]),200);
    }

    if(strtotime($data['expiry']) < time()){
        return $this->response($this->json([
            "success" => 0,
            "error" => "Token expired"
        ]),200);
    }

    return $this->response($this->json([
        "success" => 1,
        "message" => "Token valid",
        "email" => $data['email'],
        "keycloak_id" => $keycloak_id,
        "token" => $data['token'] 
    ]),200);
}


private function setUserPasswordKeycloak()
{
    try {

        $input = json_decode(file_get_contents("php://input"), true);

        $keycloak_id = trim($input['keycloak_id'] ?? '');
        $password    = trim($input['password'] ?? '');

        if(empty($keycloak_id) || empty($password)){
            return $this->response($this->json([
                "success" => "0",
                "error" => "keycloak_id and password required"
            ]),200);
        }

        $access_token = $this->getAccessToken();

        if(empty($access_token)){
            return $this->response($this->json([
                "success" => "0",
                "error" => "Access token not generated"
            ]),200);
        }

        $realm = "cotrav-OPS";

        
        $password_data = [
            "type" => "password",
            "value" => $password,  
            "temporary" => false    
        ];

        $url = "https://trialapp.in/admin/realms/$realm/users/".$keycloak_id."/reset-password";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => "PUT",
            CURLOPT_POSTFIELDS => json_encode($password_data),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer ".$access_token,
                "Content-Type: application/json"
            ],
            CURLOPT_RETURNTRANSFER => true
        ]);

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if($httpcode == 204){
            return $this->response($this->json([
                "success" => "1",
                "message" => "Password set successfully"
            ]),200);
        } else {
            return $this->response($this->json([
                "success" => "0",
                "error" => "Password set failed",
                "httpcode" => $httpcode,
                "response" => $response,
                "curl_error" => $curl_error
            ]),200);
        }

    } catch(Exception $e){

        return $this->response($this->json([
            "success" => "0",
            "error" => $e->getMessage()
        ]),200);
    }
}




private function getSingleUserRolesOPS()
{
    try {

 

        $username = $this->_request['username'];
        $keycloak_id = $this->_request['keycloak_id'];
       

        if(!$username && !$keycloak_id){
            $this->response($this->json([
                "success"=>"0",
                "error"=>"username or keycloak_id required"
            ]),200);
        }

  
        $roleMap = [
            "has_flight_booking_access" => "flight-basic",
            "has_hotel_booking_access" => "hotel-basic",
            "is_resp_gst_operation" => "Hotel-Invoice",
            "is_responsible_for_payment" => "Hotel-Billing",
            "has_bus_booking_access" => "bus-basic",
            "has_train_booking_access" => "train-basic",
            "has_taxi_booking_access" => "taxi-basic"
        ];

 
      $access_token = $this->getAccessToken();


        $realm = "cotrav-OPS";
        $clientId = "cotrav-OPS-app";

        $clientUuid = $this->getClientUuid($realm, $clientId, $access_token);

  
        if($username){
            $clean_username = strtolower(str_replace(' ', '.', trim($username)));
            $query = "SELECT * FROM taxivaxi_admins WHERE username='".$username."' LIMIT 1";
        } else {
            $query = "SELECT * FROM taxivaxi_admins WHERE keycloak_user_id='".$keycloak_id."' LIMIT 1";
        }

        $res = mysqli_query($this->db,$query);
        $row = mysqli_fetch_assoc($res);

        if(!$row){
            $this->response($this->json(["success"=>"0","error"=>"User not found in DB"]),200);
        }

        $clean_username = strtolower(str_replace(' ', '.', trim($row['username'])));

   
        $userId = $keycloak_id ? $keycloak_id : $this->getUserId($realm, $clean_username, $access_token);

        if(!$userId){
            $this->response($this->json(["success"=>"0","error"=>"User not found in Keycloak"]),200);
        }


        $db_roles = [];
        $mapped_roles = [];

        foreach($roleMap as $column => $roleName){
            if(isset($row[$column]) && $row[$column] == 1){
                $db_roles[] = $column;
                $mapped_roles[] = $roleName;
            }
        }

       // $url = "https://trialapp.in/admin/realms/$realm/users/$userId/role-mappings/clients/$clientUuid";
         $url = "https://trialapp.in/admin/realms/$realm/users/$userId/role-mappings/clients/$clientUuid";
        

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer ".$access_token],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $kc_response = curl_exec($ch);
        curl_close($ch);

        $kc_roles = json_decode($kc_response, true);

        $keycloak_roles = [];
        if(is_array($kc_roles)){
            foreach($kc_roles as $r){
                $keycloak_roles[] = $r['name'];
            }
        }


        $missing = array_values(array_diff($mapped_roles, $keycloak_roles));
        $extra = array_values(array_diff($keycloak_roles, $mapped_roles));

 
        $this->response($this->json([
            "success"=>"1",
            "data"=>[
                "username"=>$clean_username,
                "db_roles"=>$db_roles,
                "keycloak_roles"=>$keycloak_roles,
                "missing_in_keycloak"=>$missing,
                "extra_in_keycloak"=>$extra
            ]
        ]),200);

    } catch(Exception $e){
        $this->response($this->json([
            "success"=>"0",
            "error"=>$e->getMessage()
        ]),200);
    }
}


private function assignRolesToAllOPSUsers()
{
    ini_set('max_execution_time', 0);
    ini_set('memory_limit', '512M');
    set_time_limit(0);

    try {

        
        $access_token = $this->getAccessToken();

      
        $realm = "cotrav-OPS";
        $clientId = "cotrav-OPS-app";

        $clientUuid = $this->getClientUuid($realm, $clientId, $access_token);

        if(!$clientUuid){
            $this->response($this->json(array('success'=> "0",'error'=>'Client not found')),200);
        }

       
        $query = "SELECT 
                    email,
                    has_flight_booking_access,
                    has_billing_access,
                    has_hotel_booking_access,
                    has_bus_booking_access,
                    has_train_booking_access,
                    has_taxi_booking_access,
                    is_super_admin,
                    is_resp_gst_operation,
                    is_responsible_for_payment,
                    has_meal_booking_access
                  FROM taxivaxi_admins
                  WHERE status=1 AND id='274'";

        $res = mysqli_query($this->db,$query);

        if(mysqli_num_rows($res)==0){
            $this->response($this->json(array('success'=> "0",'error'=>'No users found')),200);
        }

        $success_count = 0;
        $fail_count = 0;
        $skipped_count = 0;

       
        while($row = mysqli_fetch_assoc($res))
        {
            
            $username = strtolower(trim($row['email']));

            $userId = $this->getUserId($realm, $username, $access_token);

            if(!$userId){
                error_log(" User not found in Keycloak: ".$username);
                $fail_count++;
                continue;
            }

             $roleMapping = [];

         
           if($row['is_super_admin'] == 1){

            $roleMapping = [
                "flight-admin",
                "hotel-admin",
                "taxi-admin",
                "train-admin",
                "bus-admin",
                "meals-admin",
                "waterbottle-admin"
            ];

        } else {

            if($row['has_flight_booking_access'] == 1){
                $roleMapping[] = "flight-basic";
                $roleMapping[] = "flight-billing";
                $roleMapping[] = "flight-invoice";
            }

            if($row['has_hotel_booking_access'] == 1){
                $roleMapping[] = "hotel-basic";
                $roleMapping[] = "hotel-invoice";
            }

            if($row['is_resp_gst_operation'] == 1){
                $roleMapping[] = "hotel-invoice";
            }

            if($row['is_responsible_for_payment'] == 1){
                $roleMapping[] = "hotel-billing";
            }

            if($row['has_bus_booking_access'] == 1){
                $roleMapping[] = "bus-basic";
                $roleMapping[] = "bus-invoice";
                $roleMapping[] = "bus-billing";
            }

            if($row['has_train_booking_access'] == 1){
                $roleMapping[] = "train-basic";
                $roleMapping[] = "train-billing";
                $roleMapping[] = "train-invoice";
            }

            if($row['has_taxi_booking_access'] == 1){
                $roleMapping[] = "taxi-basic";
                $roleMapping[] = "taxi-invoice";
                $roleMapping[] = "taxi-billing";
            }

            if($row['has_meal_booking_access'] == 1){
                $roleMapping[] = "waterbottle-basic";
                $roleMapping[] = "waterbottle-billing";
                $roleMapping[] = "waterbottle-invoice";
                $roleMapping[] = "meals-basic";
                $roleMapping[] = "meals-invoice";
                $roleMapping[] = "meals-billing";
            }
        }

            $roleMapping = array_unique($roleMapping);

            foreach($roleMapping as $roleName)
            {
              
                if($this->isRoleAlreadyAssigned($realm, $userId, $clientUuid, $roleName, $access_token)){
                    $skipped_count++;
                    continue;
                }

                $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $access_token);

                if(!$roleUuid){
                    error_log(" Role not found: ".$roleName);
                    $fail_count++;
                    continue;
                }

                $assigned = $this->assignRoleToUser(
                    $realm,
                    $userId,
                    $clientUuid,
                    $roleName,
                    $roleUuid,
                    $access_token
                );

                if($assigned){
                    $success_count++;
                } else {
                    error_log(" Failed assigning role $roleName to user $username");
                    $fail_count++;
                }
            }
        }

      
        $result = array(
            "total_success"=>$success_count,
            "total_failed"=>$fail_count,
            "total_skipped"=>$skipped_count
        );

        $this->response($this->json(array(
            "success"=>"1",
            "error"=>"",
            "message"=>"Bulk OPS user roles assigned successfully",
            "response"=>$result
        )),200);

    } catch(Exception $e){
        $this->response($this->json(array('success'=> "0",'error'=>$e->getMessage())),200);
    }
}

// private function getUserRolesAudit()
// {
//     $keycloak_user_id = isset($this->_request['keycloak_id']) ? trim($this->_request['keycloak_id']) : '';

//     if (!$keycloak_user_id) {
//         $this->response($this->json([
//             "success" => "0",
//             "error" => "Keycloak ID required"
//         ]), 200);
//     }

//     try {
    
//        // $token_url = "https://trialapp.in/realms/master/protocol/openid-connect/token";
//          $token_url = "https://64.227.190.56/realms/master/protocol/openid-connect/token";
//         $token_data = [
//             'grant_type' => 'password',
//             'client_id' => 'admin-cli',
//             'username' => 'admin',
//             'password' => 'admin123'
//         ];

//         $ch = curl_init();
//         curl_setopt_array($ch, [
//             CURLOPT_URL => $token_url,
//             CURLOPT_POST => true,
//             CURLOPT_POSTFIELDS => http_build_query($token_data),
//             CURLOPT_RETURNTRANSFER => true,
//             CURLOPT_SSL_VERIFYPEER => false
//         ]);
//         $response = curl_exec($ch);
//         $result = json_decode($response, true);
//         curl_close($ch);

//         if (!isset($result['access_token'])) {
//             $this->response($this->json([
//                 "success" => "0",
//                 "error" => "Token failed"
//             ]), 200);
//         }

//         $access_token = $result['access_token'];

//         // 🔐 REALM + CLIENT
//         $realm = "cotrav-OPS";
//         $clientId = "cotrav-OPS-app";
//         $clientUuid = $this->getClientUuid($realm, $clientId, $access_token);

//         if (!$clientUuid) {
//             $this->response($this->json([
//                 "success" => "0",
//                 "error" => "Client not found"
//             ]), 200);
//         }

//         // 📦 GET USER FROM DB
//         $q = "SELECT * FROM taxivaxi_admins WHERE keycloak_user_id='$keycloak_user_id' LIMIT 1";
//         $res = mysqli_query($this->db, $q);
//         $row = mysqli_fetch_assoc($res);

//         if (!$row) {
//             $this->response($this->json([
//                 "success" => "0",
//                 "error" => "User not found in DB"
//             ]), 200);
//         }

//         // 🔁 ROLE MAP
//         $roleMap = [
//             "has_flight_booking_access" => ["flight-basic", "flight-billing", "flight-invoice", "flight-admin"],
//             "has_hotel_booking_access"  => ["hotel-basic", "hotel-billing", "hotel-invoice", "hotel-admin"],
//             "has_bus_booking_access"    => ["bus-basic", "bus-billing", "bus-invoice", "bus-admin"],
//             "has_train_booking_access"  => ["train-basic", "train-billing", "train-invoice", "train-admin"],
//             "has_taxi_booking_access"   => ["taxi-basic", "taxi-billing", "taxi-invoice", "taxi-admin"],
//             "has_meal_booking_access"   => [
//                 "meals-basic","meals-billing","meals-invoice","meals-admin",
//                 "waterbottle-basic","waterbottle-billing","waterbottle-invoice","waterbottle-admin"
//             ]
//         ];

        
//         $userRoles = $this->getKeycloakRoles($realm, $keycloak_user_id, $clientUuid, $access_token);

//         $services = [];

//         foreach ($roleMap as $dbColumn => $roles) {
//             $dbValue = isset($row[$dbColumn]) ? (int)$row[$dbColumn] : 0;

//             foreach ($roles as $roleName) {
//                 $assigned = in_array($roleName, $userRoles) ? 1 : 0;

               
//                 $parts = explode('-', strtolower($roleName));
//                 $service = $parts[0];

              
//                 $permissions = $this->getRolePermissions($realm, $clientUuid, $roleName, $access_token);

//                 if (!isset($services[$service])) {
//                     $services[$service] = [];
//                 }

//                 $services[$service][$roleName] = [
//                     "db_role" => $dbColumn,
                    
//                     "db_value" => ($assigned == 1) ? 1 : $dbValue,
//                     "assigned_in_keycloak" => $assigned,
//                     "permissions" => $permissions
//                 ];
//             }
//         }

      
//         $this->response($this->json([
//             "success" => "1",
//             "keycloak_id" => $keycloak_user_id,
//             "username" => $row['username'],
//             "services" => $services
//         ]), 200);

//     } catch (Exception $e) {
//         $this->response($this->json([
//             "success" => "0",
//             "error" => $e->getMessage()
//         ]), 200);
//     }
// }


private function getUserRoles($realm, $userId, $clientUuid, $token)
{
    $url = "https://trialapp.in/admin/realms/$realm/users/$userId/role-mappings/clients/$clientUuid";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $token",
            "Content-Type: application/json"
        ],
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    return array_column($data, 'name');
}

private function shouldAssignRole($permissions)
{
    foreach ($permissions as $perm => $value) {
        if ((int)$value === 1) {
            return true;
        }
    }
    return false;
}

private function removeRoleFromUser($realm, $userId, $clientUuid, $roleName, $roleUuid, $token)
{
    $url = "https://trialapp.in/admin/realms/$realm/users/$userId/role-mappings/clients/$clientUuid";

    $data = [[
        "id" => $roleUuid,
        "name" => $roleName
    ]];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => "DELETE",
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $token",
            "Content-Type: application/json"
        ],
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    curl_exec($ch);

    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    return ($status == 204);
}


private function getUserRolesAudit()
{
    
    $keycloak_user_id = isset($this->_request['keycloak_id']) ? trim($this->_request['keycloak_id']) : '';

    if (!$keycloak_user_id) {
        $this->response($this->json([
            "success" => "0",
            "error" => "Keycloak ID required"
        ]), 200);
    }

    try {

        $access_token = $this->getAccessToken();


        $realm = "cotrav-OPS";
        $clientId = "cotrav-OPS-app";
        $clientUuid = $this->getClientUuid($realm, $clientId, $access_token);

        if (!$clientUuid) {
            $this->response($this->json([
                "success" => "0",
                "error" => "Client not found"
            ]), 200);
        }

      
        $q = "SELECT * FROM taxivaxi_admins WHERE keycloak_user_id='$keycloak_user_id' LIMIT 1";
        $res = mysqli_query($this->db, $q);
        $row = mysqli_fetch_assoc($res);

        if (!$row) {
            $this->response($this->json([
                "success" => "0",
                "error" => "User not found in DB"
            ]), 200);
        }

      
        $roleMap = [
            "has_flight_booking_access" => ["flight-basic", "flight-billing", "flight-invoice", "flight-admin"],
            "has_hotel_booking_access"  => ["hotel-basic", "hotel-billing", "hotel-invoice", "hotel-admin"],
            "has_bus_booking_access"    => ["bus-basic", "bus-billing", "bus-invoice", "bus-admin"],
            "has_train_booking_access"  => ["train-basic", "train-billing", "train-invoice", "train-admin"],
            "has_taxi_booking_access"   => ["taxi-basic", "taxi-billing", "taxi-invoice", "taxi-admin"],
            "has_meal_booking_access"   => [
            "meals-basic","meals-billing","meals-invoice","meals-admin",
            "waterbottle-basic","waterbottle-billing","waterbottle-invoice","waterbottle-admin"
            ]
        ];

      
        $userRoles = $this->getKeycloakRoles($realm, $keycloak_user_id, $clientUuid, $access_token);

        $services = [];

        foreach ($roleMap as $dbColumn => $roles) {

            $dbValue = isset($row[$dbColumn]) ? (int)$row[$dbColumn] : 0;

            foreach ($roles as $roleName) {

                
                $parts = explode('-', strtolower($roleName));
                $service = $parts[0];

              
                $permissionsList = $this->getRolePermissions($realm, $clientUuid, $roleName, $access_token);

                $assigned = 0;

                if (in_array($roleName, $userRoles)) {
                    $assigned = 1;
                }

               
                elseif (!empty($permissionsList)) {

                    $allPermissionsAssigned = 1;

                    foreach ($permissionsList as $perm) {
                        if (!in_array($perm, $userRoles)) {
                            $allPermissionsAssigned = 0;
                            break;
                        }
                    }

                    $assigned = $allPermissionsAssigned;
                }

            
                $formattedPermissions = [];

                if (!empty($permissionsList)) {
                    foreach ($permissionsList as $perm) {
                        $formattedPermissions[$perm] = in_array($perm, $userRoles) ? 1 : 0;
                    }
                }

                if (!isset($services[$service])) {
                    $services[$service] = [];
                }

                $services[$service][$roleName] = [
                    "db_role" => $dbColumn,
                    "db_value" => $assigned, 
                    "assigned_in_keycloak" => $assigned,
                    "permissions" => $formattedPermissions
                ];
            }
        }

       
        $this->response($this->json([
            "success" => "1",
            "keycloak_id" => $keycloak_user_id,
            "username" => $row['username'],
            "services" => $services
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            "success" => "0",
            "error" => $e->getMessage()
        ]), 200);
    }
}

private function getUserAccess()
{
    $keycloak_user_id = isset($this->_request['keycloak_id']) ? trim($this->_request['keycloak_id']) : '';

    if(!$keycloak_user_id){
        $this->response($this->json([
            "success"=>"0",
            "error"=>"Keycloak ID required"
        ]),200);
        return;
    }

    try {

         $access_token = $this->getAccessToken();

     
        $q = "SELECT * FROM taxivaxi_admins WHERE keycloak_user_id='$keycloak_user_id' LIMIT 1";
        $res = mysqli_query($this->db, $q);
        $row = mysqli_fetch_assoc($res);

        if(!$row){
            $this->response($this->json([
                "success"=>"0",
                "error"=>"User not found in DB"
            ]),200);
            return;
        }

  
        $userRoles = $this->getKeycloakRoles($realm, $keycloak_user_id, $clientUuid, $access_token);

        $services = [];

        foreach($userRoles as $roleOrPermission){

           
            if(strpos($roleOrPermission, '.') !== false){

                $parts = explode('.', strtolower($roleOrPermission));
                $service = $parts[0];

                $dbColumn = "has_".$service."_booking_access";
                $dbValue  = isset($row[$dbColumn]) ? (int)$row[$dbColumn] : 0;

                if(!isset($services[$service])){
                    $services[$service] = [
                        "db_role" => $dbColumn,
                        "db_value" => $dbValue,
                        "assigned_in_keycloak" => 1,
                        "permissions" => []
                    ];
                }

                if(!in_array(strtolower($roleOrPermission), $services[$service]['permissions'])){
                    $services[$service]['permissions'][] = strtolower($roleOrPermission);
                }
            }

            // 👉 ROLE
            else{

                $parts = explode('-', strtolower($roleOrPermission));
                $service = $parts[0];

                $dbColumn = "has_".$service."_booking_access";
                $dbValue  = isset($row[$dbColumn]) ? (int)$row[$dbColumn] : 0;

                $permissions = $this->getRolePermissionsDirect(
                    $realm,
                    $clientUuid,
                    $roleOrPermission,
                    $access_token
                );

                if(!isset($services[$service])){
                    $services[$service] = [
                        "db_role" => $dbColumn,
                        "db_value" => $dbValue,
                        "assigned_in_keycloak" => 1,
                        "permissions" => []
                    ];
                }

                foreach($permissions as $perm){
                    $perm = strtolower($perm);
                    if(!in_array($perm, $services[$service]['permissions'])){
                        $services[$service]['permissions'][] = $perm;
                    }
                }
            }
        }

      
        $allPermissions = [];

        foreach($userRoles as $roleOrPermission){

            if(strpos($roleOrPermission, '.') !== false){
                $allPermissions[] = strtolower($roleOrPermission);
            } else {

                $permissions = $this->getRolePermissionsDirect(
                    $realm,
                    $clientUuid,
                    $roleOrPermission,
                    $access_token
                );

                foreach($permissions as $perm){
                    $allPermissions[] = strtolower($perm);
                }
            }
        }

        $allPermissions = array_unique($allPermissions);

       
        $assignedPermissions = [];

        foreach($services as $service){
            foreach($service['permissions'] as $perm){
                $assignedPermissions[] = strtolower($perm);
            }
        }

        $assignedPermissions = array_unique($assignedPermissions);

       
        foreach($services as $serviceName => $serviceData){

            $newPermissions = [];

            foreach($allPermissions as $perm){

                if(strpos($perm, $serviceName.'.') === 0){
                    $newPermissions[$perm] = in_array($perm, $assignedPermissions) ? 1 : 0;
                }
            }

            $services[$serviceName]['permissions'] = $newPermissions;
        }

       

        $this->response($this->json([
            "success"=>"1",
            "keycloak_id"=>$keycloak_user_id,
            "username"=>$row['username'],
            "services"=>$services
        ]),200);

    } catch(Exception $e){
        $this->response($this->json([
            "success"=>"0",
            "error"=>$e->getMessage()
        ]),200);
    }
}

private function getRolePermissionsDirect($realm, $clientUuid, $roleName, $access_token)
{

    $url = "https://trialapp.in/admin/realms/$realm/clients/$clientUuid/roles/$roleName";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $access_token"],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (!isset($data['attributes'])) {
        return [];
    }

    $permissions = [];


    foreach ($data['attributes'] as $key => $value) {
        if (is_array($value)) {
            foreach ($value as $perm) {
                if(strpos($perm, '.') !== false){
                    $permissions[] = $perm;
                }
            }
        }
    }

    return $permissions;
}


private function getKeycloakRoles($realm, $userId, $clientUuid, $token)
{
  
    $url = "https://trialapp.in/admin/realms/$realm/users/$userId/role-mappings/clients/$clientUuid/composite";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $token",
            "Content-Type: application/json"
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $roles = json_decode($response, true);

    $result = [];

    foreach ($roles as $role) {
        if (isset($role['name'])) {
            $result[] = $role['name'];
        }
    }

    return $result;
}

private function getAllClientRoles($realm, $clientUuid, $token)
{
    $url = "https://trialapp.in/admin/realms/$realm/clients/$clientUuid/roles";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer ".$token,
            "Content-Type: application/json"
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);

    if(curl_errno($ch)){
        error_log("CURL ERROR (getAllClientRoles): ".curl_error($ch));
    }

    curl_close($ch);

    $roles = json_decode($response, true);

    $result = [];

    if(is_array($roles)){
        foreach($roles as $role){
            if(isset($role['name'])){
                $result[] = $role['name'];
            }
        }
    }

    return $result;
}








private function isRoleAlreadyAssigned($realm, $userId, $clientUuid, $roleName, $access_token)
{
    $url = "https://trialapp.in/admin/realms/$realm/users/$userId/role-mappings/clients/$clientUuid";

    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => array(
            "Authorization: Bearer ".$access_token
        ),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ));

    $response = curl_exec($ch);
    curl_close($ch);

    $roles = json_decode($response, true);

    if(!is_array($roles)) return false;

    foreach($roles as $role){
        if(isset($role['name']) && $role['name'] == $roleName){
            return true;
        }
    }

    return false;
}

private function assignSingleUserRoleTest()
{
    try {


        $token_url = "https://trialapp.in/realms/master/protocol/openid-connect/token";

        $token_data = array(
            'grant_type' => 'password',
            'client_id' => 'admin-cli',
            'username' => 'admin',
            'password' => 'admin123'
        );

        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $token_url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($token_data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false
        ));

        $response = curl_exec($ch);
        $result = json_decode($response, true);
        curl_close($ch);

        if (!isset($result['access_token'])) {
            $this->response($this->json(['success'=>"0",'error'=>"Token failed"]),200);
        }

        $access_token = $result['access_token'];

   
        $realm = "cotrav-OPS";
        $clientId = "cotrav-OPS-app";

        $clientUuid = $this->getClientUuid($realm, $clientId, $access_token);

        if(!$clientUuid){
            $this->response($this->json(['success'=>"0",'error'=>"Client not found"]),200);
        }

   
        $query = "SELECT * FROM taxivaxi_admins WHERE id=143 LIMIT 1";
        $res = mysqli_query($this->db,$query);
        $row = mysqli_fetch_assoc($res);

        if(!$row){
            $this->response($this->json(['success'=>"0",'error'=>"User not found"]),200);
        }

        $clean_username = strtolower(str_replace(' ', '.', trim($row['username'])));

        $userId = $this->getUserId($realm, $clean_username, $access_token);

        if(!$userId){
            $this->response($this->json(['success'=>"0",'error'=>"User not found in Keycloak"]),200);
        }

 
        $roleMapping = [];

        if($row['has_flight_booking_access'] == 1)
            $roleMapping[] = "flight-basic";
        if($row['has_hotel_booking_access'] == 1)
            $roleMapping[] = "hotel-basic";
        if($row['is_resp_gst_operation'] == 1)
            $roleMapping[] = "hotel-invoice";
        if($row['is_responsible_for_payment'] == 1)
            $roleMapping[] = "hotel-billing";
        if($row['has_bus_booking_access'] == 1)
            $roleMapping[] = "bus-basic";
        if($row['has_train_booking_access'] == 1)
            $roleMapping[] = "train-basic";
        if($row['has_taxi_booking_access'] == 1)
            $roleMapping[] = "taxi-basic";

        $assigned_roles = [];
        $failed_roles = [];

        foreach($roleMapping as $roleName)
        {
            $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $access_token);

            if(!$roleUuid){
                $failed_roles[] = $roleName;
                continue;
            }

            $assigned = $this->assignRoleToUser(
                $realm,
                $userId,
                $clientUuid,
                $roleName,
                $roleUuid,
                $access_token
            );

            if($assigned){
                $assigned_roles[] = $roleName;
            } else {
                $failed_roles[] = $roleName;
            }
        }

  
        $this->response($this->json([
            "success"=>"1",
            "username"=>$clean_username,
            "assigned_roles"=>$assigned_roles,
            "failed_roles"=>$failed_roles
        ]),200);

    } catch(Exception $e){
        $this->response($this->json([
            "success"=>"0",
            "error"=>$e->getMessage()
        ]),200);
    }
}



private function importAllUserClientInKeyclok()
{
try {

        /* ==========================
        STEP 1 : GET KEYCLOAK TOKEN
        ========================== */

    $token_url = "https://trialapp.in/realms/master/protocol/openid-connect/token";

        $token_data = array(
            'grant_type' => 'password',
            'client_id' => 'admin-cli',
            'username' => 'admin',
            'password' => 'admin123'
        );

        $ch = curl_init();

        curl_setopt_array($ch, array(
            CURLOPT_URL => $token_url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($token_data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false
        ));

        $response = curl_exec($ch);
        $result = json_decode($response, true);
        curl_close($ch);

        if (!isset($result['access_token'])) {

            $response = array('success'=> "0",'error'  => 'Token not generated');
            $this->response($this->json($response),200);
        }

        $access_token = $result['access_token'];


        /* ==========================
        STEP 2 : GET CLIENT USERS
        ========================== */

        $query = "SELECT id, corporate_name, email, username
                FROM admins
                WHERE is_active = 1
                LIMIT 2";

        $res = mysqli_query($this->db,$query);

        if(mysqli_num_rows($res)==0){

            $response = array('success'=> "0",'error'  => 'No users found');
            $this->response($this->json($response),200);
        }


        $success_count = 0;
        $duplicate_count = 0;
        $fail_count = 0;


        /* ==========================
        STEP 3 : LOOP USERS
        ========================== */

        while($row = mysqli_fetch_assoc($res))
        {

            /* ==========================
            GET NAME FROM USERNAME
            ========================== */

            $username = trim($row['username']);

            $name_part = explode('@', $username)[0]; // vaibhav.kharat
            $name_parts = explode('.', $name_part);

            $firstName = ucfirst($name_parts[0]);
            $lastName  = isset($name_parts[1]) ? ucfirst($name_parts[1]) : '';

            $clean_username = $username;

            $keycloak_password = "Temp@123";


            $user_data = array(

                "username" => $clean_username,
                "enabled" => true,
                "email" => $row['email'],
                "emailVerified" => true,

                "firstName" => $firstName,
                "lastName" => $lastName,

                "credentials" => array(
                    array(
                        "type" => "password",
                        "value" => $keycloak_password,
                        "temporary" => true
                    )
                ),

                "requiredActions" => array(
                    "UPDATE_PASSWORD"
                )
            );


            /* ==========================
            CREATE USER IN KEYCLOAK
            ========================== */

            $ch = curl_init();

            curl_setopt_array($ch, array(

                CURLOPT_URL => "https://trialapp.in/admin/realms/cotrav-client/users",

                CURLOPT_HTTPHEADER => array(
                    "Authorization: Bearer ".$access_token,
                    "Content-Type: application/json"
                ),

                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($user_data),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false
            ));

            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            curl_close($ch);


            $keycloak_id = NULL;
            $status = 0;
            $fail_reason = NULL;


            /* ==========================
            SUCCESS
            ========================== */

            if($httpcode == 201)
            {

                $search_url = "https://trialapp.in/admin/realms/cotrav-client/users?username=".$clean_username;

                $ch = curl_init();

                curl_setopt_array($ch,array(
                    CURLOPT_URL=>$search_url,
                    CURLOPT_HTTPHEADER=>array(
                        "Authorization: Bearer ".$access_token
                    ),
                    CURLOPT_RETURNTRANSFER=>true,
                    CURLOPT_SSL_VERIFYPEER=>false
                ));

                $search_response = curl_exec($ch);
                curl_close($ch);

                $users = json_decode($search_response,true);

                if(isset($users[0]['id'])){
                    $keycloak_id = $users[0]['id'];
                }

                $status = 1;
                $success_count++;
            }

            else if($httpcode == 409)
            {
                $status = 2;
                $fail_reason = "User Already Exists";
                $duplicate_count++;
            }

            else
            {
                $status = 3;
                $fail_reason = $response;
                $fail_count++;
            }


            /* ==========================
            SAVE LOG TABLE
            ========================== */

            $insert_log = "INSERT INTO keycloak_users_client
            (user_id,username,email,password,keycloak_user_id,sync_status,fail_reason)
            VALUES
            (
            '".$row['id']."',
            '".$clean_username."',
            '".$row['email']."',
            '$keycloak_password',
            ".($keycloak_id ? "'$keycloak_id'" : "NULL").",
            '$status',
            ".($fail_reason ? "'".mysqli_real_escape_string($this->db,$fail_reason)."'" : "NULL")."
            )";

            mysqli_query($this->db,$insert_log);


            /* ==========================
            UPDATE ADMINS TABLE
            ========================== */

            if($keycloak_id != NULL){

                $update_admin = "UPDATE admins
                SET keycloak_user_id='$keycloak_id'
                WHERE id=".$row['id'];

                mysqli_query($this->db,$update_admin);
            }

            }


                /* ==========================
                FINAL RESPONSE
                ========================== */

                $result = array(
                    "total_success"=>$success_count,
                    "total_duplicate"=>$duplicate_count,
                    "total_failed"=>$fail_count
                );

                $success = array(
                    "success"=>"1",
                    "error"=>"",
                    "message"=>"Bulk client users imported to Keycloak successfully",
                    "response"=>$result
                );

                $this->response($this->json($success),200);


                }

                catch(Exception $e){


                $response = array('success'=> "0",'error'  => $e->getMessage());
                $this->response($this->json($response),200);


            }

}

private function addClientUserKeyclock()
{
try {


    $username = $this->_request['username'];
    $email    = $this->_request['email'];
    $password = $this->_request['password'];
    $name     = $this->_request['name'];

   

    $token_url = "https://trialapp.in/realms/master/protocol/openid-connect/token";

    $token_data = array(
        'grant_type' => 'password',
        'client_id' => 'admin-cli',
        'username' => 'admin',
        'password' => 'admin'
    );

    $ch = curl_init();

    curl_setopt_array($ch, array(
        CURLOPT_URL => $token_url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($token_data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ));

    $response = curl_exec($ch);
    $result = json_decode($response, true);
    curl_close($ch);

    if (!isset($result['access_token'])) {

        $response = array('success'=> "0",'error'  => 'Token not generated');
        $this->response($this->json($response),200);
    }

    $access_token = $result['access_token'];



    $check_email_url = "https://trialapp.in/admin/realms/cotrav-client/users?email=".$email;

    $ch = curl_init();

    curl_setopt_array($ch,array(
        CURLOPT_URL=>$check_email_url,
        CURLOPT_HTTPHEADER=>array(
            "Authorization: Bearer ".$access_token
        ),
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_SSL_VERIFYPEER=>false
    ));

    $email_response = curl_exec($ch);
    curl_close($ch);

    $keycloak_users = json_decode($email_response,true);

    if(!empty($keycloak_users))
    {
        $response = array(
            'success'=> "0",
            'error'  => 'Email already exists in Keycloak'
        );

        $this->response($this->json($response),200);
    }



    $name_parts = explode(' ', trim($name));
    $firstName = $name_parts[0];
    $lastName  = isset($name_parts[1]) ? $name_parts[1] : '';

    $user_data = array(

        "username" => $username,
        "enabled" => true,
        "email" => $email,
        "emailVerified" => true,

        "firstName" => $firstName,
        "lastName" => $lastName,

        "credentials" => array(
            array(
                "type" => "password",
                "value" => $password,
                "temporary" => false
            )
        )
    );

    $ch = curl_init();

    curl_setopt_array($ch, array(

        CURLOPT_URL => "https://trialapp.in/admin/realms/cotrav-client/users",

        CURLOPT_HTTPHEADER => array(
            "Authorization: Bearer ".$access_token,
            "Content-Type: application/json"
        ),

        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($user_data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ));

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    $keycloak_id = NULL;
    $status = 0;
    $fail_reason = NULL;

  

    if($httpcode == 201)
    {

        $search_url = "https://trialapp.in/admin/realms/cotrav-client/users?username=".$username;

        $ch = curl_init();

        curl_setopt_array($ch,array(
            CURLOPT_URL=>$search_url,
            CURLOPT_HTTPHEADER=>array(
                "Authorization: Bearer ".$access_token
            ),
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_SSL_VERIFYPEER=>false
        ));

        $search_response = curl_exec($ch);
        curl_close($ch);

        $users = json_decode($search_response,true);

        if(isset($users[0]['id'])){
            $keycloak_id = $users[0]['id'];
        }

        $status = 1;
    }

    else if($httpcode == 409)
    {
        $status = 2;
        $fail_reason = "User Already Exists";
    }

    else
    {
        $status = 3;
        $fail_reason = $response;
    }

  

    $insert_log = "INSERT INTO keycloak_users_client
    (username,email,keycloak_user_id,sync_status,fail_reason)
    VALUES
    (
    '$username',
    '$email',
    ".($keycloak_id ? "'$keycloak_id'" : "NULL").",
    '$status',
    ".($fail_reason ? "'".mysqli_real_escape_string($this->db,$fail_reason)."'" : "NULL")."
    )";

    mysqli_query($this->db,$insert_log);

  

    if($keycloak_id != NULL){

        $update_admin = "UPDATE admins
        SET keycloak_user_id='$keycloak_id'
        WHERE email='$email'";

        mysqli_query($this->db,$update_admin);
    }



    if($status == 1){

        $result = array(
            "username"=>$username,
            "email"=>$email,
            "keycloak_user_id"=>$keycloak_id
        );

        $success = array(
            "success" => "1",
            "error" => "",
            "message" => "Client user added successfully",
            "response"=> $result
        );

        $this->response($this->json($success), 200);

    }

    else{

        $response = array('success'=> "0",'error'  => $fail_reason);
        $this->response($this->json($response),200);
    }

    }

    catch(Exception $e){

        $response = array('success'=> "0",'error'  => $e->getMessage());
        $this->response($this->json($response),200);
    }


}

private function getRoleUuid($realm, $clientUuid, $roleName, $access_token)
{
   // $url = "https://trialapp.in/admin/realms/$realm/clients/$clientUuid/roles/$roleName";

    $url = "https://trialapp.in/admin/realms/$realm/clients/$clientUuid/roles/$roleName";


    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => array(
            "Authorization: Bearer ".$access_token,
            "Content-Type: application/json"
        ),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ));

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    return isset($result['id']) ? $result['id'] : false;
}

private function assignRoleToUser($realm, $userId, $clientUuid, $roleName, $roleUuid, $token)
{
    $url = "https://trialapp.in/admin/realms/$realm/users/$userId/role-mappings/clients/$clientUuid";

    $data = [[
        "id" => $roleUuid,
        "name" => $roleName
    ]];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $token",
            "Content-Type: application/json"
        ],
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    curl_exec($ch);

    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    return ($status == 204);
}


private function getRolePermissions($realm, $clientUuid, $roleName, $token)
{
    $url = "https://trialapp.in/admin/realms/$realm/clients/$clientUuid/roles/$roleName/composites";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $token"
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $roles = json_decode($response, true);

    $permissions = [];

    if (is_array($roles)) {
        foreach ($roles as $role) {
            if (isset($role['name'])) {
                $permissions[] = $role['name'];
            }
        }
    }

    return $permissions;
}





private function assignRoleToUserKeycloak()
{
    try {

        $input = json_decode(file_get_contents("php://input"), true);

        $keycloak_user_id = trim($input['keycloak_id'] ?? '');
        $roles = $input['roles'] ?? [];

        if (!$keycloak_user_id || empty($roles)) {
            return $this->response($this->json([
                "success" => "0",
                "error"   => "Missing data"
            ]), 200);
        }

        
        $finalPermissions = [];

    
        $groupRolesToRemove = [];

        
        $groupRolesToAssign = [];

        foreach ($roles as $serviceRoles) {

            foreach ($serviceRoles as $roleKey => $permissions) {

                $allZero = true;
                $hasOne  = false; 

                foreach ($permissions as $perm => $val) {

                    
                    $finalPermissions[$perm] = $val;

                    if ($val == 1) {
                        $allZero = false;
                        $hasOne  = true; 
                    }
                }

            
                if ($allZero) {
                    $groupRolesToRemove[] = $roleKey;
                }

            
                if ($hasOne) {
                    $groupRolesToAssign[] = $roleKey;
                }
            }
        }

      
        $rolesToAssign = [];
        $rolesToRemove = [];

        foreach ($finalPermissions as $perm => $val) {
            if ($val == 1) {
                $rolesToAssign[] = $perm;
            } else {
                $rolesToRemove[] = $perm;
            }
        }

        
        $rolesToAssign = array_merge($rolesToAssign, $groupRolesToAssign);

       
        $rolesToRemove = array_merge($rolesToRemove, $groupRolesToRemove);

     
        $rolesToAssign = array_values(array_unique($rolesToAssign));
        $rolesToRemove = array_values(array_unique($rolesToRemove));

        
        $token = $this->getAccessToken();
        $realm = "cotrav-OPS";
        $clientId = "cotrav-OPS-app";

        $clientUuid = $this->getClientUuid($realm, $clientId, $token);

        if (!$clientUuid) {
            return $this->response($this->json([
                "success" => "0",
                "error"   => "Client not found"
            ]), 200);
        }

        
        $existingRoles = $this->getUserRoles($realm, $keycloak_user_id, $clientUuid, $token);

        $assigned = 0;
        $removed  = 0;

   
        foreach ($rolesToAssign as $roleName) {

            if (in_array($roleName, $existingRoles)) continue;

            $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $token);

            if ($roleUuid && $this->assignRoleToUser(
                $realm,
                $keycloak_user_id,
                $clientUuid,
                $roleName,
                $roleUuid,
                $token
            )) {
                $assigned++;
                $existingRoles[] = $roleName;
            }
        }

      
        foreach ($rolesToRemove as $roleName) {

            if (!in_array($roleName, $existingRoles)) continue;

            $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $token);

            if ($roleUuid && $this->removeRoleFromUser(
                $realm,
                $keycloak_user_id,
                $clientUuid,
                $roleName,
                $roleUuid,
                $token
            )) {
                $removed++;
                $existingRoles = array_diff($existingRoles, [$roleName]);
            }
        }

        
        return $this->response($this->json([
            "success"     => "1",
            "assigned"    => $assigned,
            "removed"     => $removed,
            "assign_list" => $rolesToAssign,
            "remove_list" => $rolesToRemove
        ]), 200);

    } catch (Exception $e) {

        return $this->response($this->json([
            "success" => "0",
            "error"   => $e->getMessage()
        ]), 200);
    }
}


// private function assignSpecialPermissionToUser()
// {
//     try {

//         $input = json_decode(file_get_contents("php://input"), true);

//         $keycloak_user_id = trim($input['keycloak_id'] ?? '');
//         $rolesData = $input['roles'] ?? [];

//         if (!$keycloak_user_id || empty($rolesData)) {
//             return $this->response($this->json([
//                 "success" => "0",
//                 "error"   => "Missing data"
//             ]), 200);
//         }

     
//         $rolesToAssign = [];
//         $rolesToRemove = [];

       
//         if (!empty($rolesData['addpermission'])) {
//             foreach ($rolesData['addpermission'] as $item) {

//                 if (strpos($item, '-') !== false) {
                  
//                     $rolesToAssign[] = $item;
//                 } elseif (strpos($item, '.') !== false) {
                
//                     $rolesToAssign[] = $item;
//                 }
//             }
//         }

        
//         if (!empty($rolesData['removepermission'])) {
//             foreach ($rolesData['removepermission'] as $item) {

//                 if (strpos($item, '-') !== false) {
              
//                     $rolesToRemove[] = $item;
//                 } elseif (strpos($item, '.') !== false) {
                 
//                     $rolesToRemove[] = $item;
//                 }
//             }
//         }

      
//         $rolesToAssign = array_values(array_unique($rolesToAssign));
//         $rolesToRemove = array_values(array_unique($rolesToRemove));

     
//         $token = $this->getAccessToken();
//         $realm = "cotrav-OPS";
//         $clientId = "cotrav-OPS-app";

//         $clientUuid = $this->getClientUuid($realm, $clientId, $token);

//         if (!$clientUuid) {
//             return $this->response($this->json([
//                 "success" => "0",
//                 "error"   => "Client not found"
//             ]), 200);
//         }

        
//         $existingRoles = $this->getUserRoles($realm, $keycloak_user_id, $clientUuid, $token);

//         $assigned = 0;
//         $removed  = 0;

        
//         foreach ($rolesToAssign as $roleName) {

//             if (in_array($roleName, $existingRoles)) continue;

//             $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $token);

//             if ($roleUuid && $this->assignRoleToUser(
//                 $realm,
//                 $keycloak_user_id,
//                 $clientUuid,
//                 $roleName,
//                 $roleUuid,
//                 $token
//             )) {
//                 $assigned++;
//                 $existingRoles[] = $roleName;
//             }
//         }

        
//         foreach ($rolesToRemove as $roleName) {

//             if (!in_array($roleName, $existingRoles)) continue;

//             $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $token);

//             if ($roleUuid && $this->removeRoleFromUser(
//                 $realm,
//                 $keycloak_user_id,
//                 $clientUuid,
//                 $roleName,
//                 $roleUuid,
//                 $token
//             )) {
//                 $removed++;
//                 $existingRoles = array_diff($existingRoles, [$roleName]);
//             }
//         }

//         return $this->response($this->json([
//             "success"     => "1",
//              "message"     => "Roles and permissions assigned successfully",
//             "assigned"    => $assigned,
//             "removed"     => $removed,
//             "assign_list" => $rolesToAssign,
//             "remove_list" => $rolesToRemove
//         ]), 200);

//     } catch (Exception $e) {

//         return $this->response($this->json([
//             "success" => "0",
//             "error"   => $e->getMessage()
//         ]), 200);
//     }
// }


private function assignSpecialPermissionToUser()
{
    try {

        $input = json_decode(file_get_contents("php://input"), true);

        $keycloak_user_id = trim($input['keycloak_id'] ?? '');
        $rolesData = $input['roles'] ?? [];

        if (!$keycloak_user_id || empty($rolesData)) {
            return $this->response($this->json([
                "success" => "0",
                "error"   => "Missing data"
            ]), 200);
        }

        $rolesToAssign = [];
        $rolesToRemove = [];

   
        if (!empty($rolesData['addpermission'])) {
            foreach ($rolesData['addpermission'] as $item) {

                if (strpos($item, '-') !== false || strpos($item, '.') !== false) {
                    $rolesToAssign[] = $item;
                }
            }
        }

        $token = $this->getAccessToken();
        $realm = "cotrav-OPS";
        $clientId = "cotrav-OPS-app";

        $clientUuid = $this->getClientUuid($realm, $clientId, $token);

        if (!$clientUuid) {
            return $this->response($this->json([
                "success" => "0",
                "error"   => "Client not found"
            ]), 200);
        }

       
        $existingRoles = $this->getUserRoles($realm, $keycloak_user_id, $clientUuid, $token);

       
        if (!empty($rolesData['removepermission'])) {
            foreach ($rolesData['removepermission'] as $item) {

                if (strpos($item, '-') !== false || strpos($item, '.') !== false) {

                
                    $rolesToRemove[] = $item;

                 
                    if (strpos($item, '-') !== false) {

                   
                        $prefix = explode('-', $item)[0];

                        
                        foreach ($existingRoles as $existingRole) {

                            if (strpos($existingRole, $prefix . '.') === 0) {
                                $rolesToRemove[] = $existingRole;
                            }
                        }
                    }
                }
            }
        }

        $rolesToAssign = array_values(array_unique($rolesToAssign));
        $rolesToRemove = array_values(array_unique($rolesToRemove));

        $assigned = 0;
        $removed  = 0;

        // ASSIGN
        foreach ($rolesToAssign as $roleName) {

            if (in_array($roleName, $existingRoles)) continue;

            $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $token);

            if ($roleUuid && $this->assignRoleToUser(
                $realm,
                $keycloak_user_id,
                $clientUuid,
                $roleName,
                $roleUuid,
                $token
            )) {
                $assigned++;
                $existingRoles[] = $roleName;
            }
        }

        // REMOVE
        foreach ($rolesToRemove as $roleName) {

            if (!in_array($roleName, $existingRoles)) continue;

            $roleUuid = $this->getRoleUuid($realm, $clientUuid, $roleName, $token);

            if ($roleUuid && $this->removeRoleFromUser(
                $realm,
                $keycloak_user_id,
                $clientUuid,
                $roleName,
                $roleUuid,
                $token
            )) {
                $removed++;
                $existingRoles = array_diff($existingRoles, [$roleName]);
            }
        }

        return $this->response($this->json([
            "success"     => "1",
            "message"     => "Roles and permissions assigned successfully",
            "assigned"    => $assigned,
            "removed"     => $removed,
            "assign_list" => $rolesToAssign,
            "remove_list" => $rolesToRemove
        ]), 200);

    } catch (Exception $e) {

        return $this->response($this->json([
            "success" => "0",
            "error"   => $e->getMessage()
        ]), 200);
    }
}


private function getAccessToken()
{
    $token_url = "https://trialapp.in/realms/master/protocol/openid-connect/token";

    $postData = [
        'grant_type' => 'password',
        'client_id'  => 'admin-cli',
        'username'   => 'admin',
        'password'   => 'admin123'
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $token_url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($postData),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        log_message('error', 'TOKEN ERROR: ' . curl_error($ch));
        curl_close($ch);
        return false;
    }

    curl_close($ch);

    $result = json_decode($response, true);

    if (!isset($result['access_token'])) {
        log_message('error', 'TOKEN NOT FOUND: ' . $response);
        return false;
    }

    return $result['access_token'];
}

private function getUserId($realm, $username, $token)
{
    $url = "https://trialapp.in/admin/realms/$realm/users?username=".$username;

    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => array("Authorization: Bearer ".$token),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ));

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    return isset($data[0]['id']) ? $data[0]['id'] : null;
}

private function getAllKeycloakRoles()
{
    try {

        $clientId = "cotrav-OPS-app";
        $realm = "cotrav-OPS";


        $access_token = $this->getAccessToken();

        $clientUuid = $this->getClientUuid($realm, $clientId, $access_token);

        if (!$clientUuid) {
            $this->response($this->json([
                'success' => "0",
                'error' => "Client not found"
            ]), 200);
        }

      
        $url = "https://trialapp.in/admin/realms/$realm/clients/$clientUuid/roles";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer $access_token"],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $roles_response = curl_exec($ch);
        curl_close($ch);

        $roles = json_decode($roles_response, true);

        if (!is_array($roles)) {
            $this->response($this->json([
                'success' => "0",
                'error' => "Invalid roles response"
            ]), 200);
        }

        $role_names = array_map(function($r){
            return $r['name'];
        }, $roles);

       
        $groupedRoles = $this->groupRolesDynamic($role_names);

        
        $this->response($this->json([
            'success' => "1",
            'error' => "",
            'roles' => $groupedRoles
        ]), 200);

    } catch (Exception $e) {

        $this->response($this->json([
            'success' => "0",
            'error' => $e->getMessage()
        ]), 200);
    }
}

private function groupRolesDynamic($role_names)
{
    $grouped = [];

    foreach ($role_names as $role) {

        
        if (strpos($role, '-') !== false) {

            list($module, $category) = explode('-', $role, 2);

            $module = ucfirst($module);
            $category = ucfirst($category);

            if (!isset($grouped[$module])) {
                $grouped[$module] = [];
            }

            if (!isset($grouped[$module][$category])) {
                $grouped[$module][$category] = [];
            }
        }

    
        if (strpos($role, '.') !== false) {

            $parts = explode('.', $role);
            $module = ucfirst($parts[0]);

            if (!isset($grouped[$module])) {
                $grouped[$module] = [];
            }

         
            if (isset($parts[1]) && $parts[1] == 'bill') {
                $category = 'Billing';
            } elseif (isset($parts[1]) && $parts[1] == 'inv') {
                $category = 'Invoice';
            } elseif (isset($parts[1]) && $parts[1] == 'pro-inv') {
                $category = 'Invoice';
            } else {
                $category = 'Basic';
            }

            if (!isset($grouped[$module][$category])) {
                $grouped[$module][$category] = [];
            }

            $grouped[$module][$category][] = $role;
        }
    }

   
    foreach ($grouped as $module => $categories) {

        if (isset($categories['Admin'])) {

            $allPermissions = [];

            foreach ($categories as $cat => $perms) {
                if ($cat != 'Admin') {
                    $allPermissions = array_merge($allPermissions, $perms);
                }
            }

            $grouped[$module]['Admin'] = array_values(array_unique($allPermissions));
        }
    }

    return $grouped;
}




private function getAllKeycloakUsers() 
{
    try {

        $query = "
            SELECT *,
            CASE 
                WHEN sync_status = 1 THEN 'Imported'
                WHEN sync_status = 2 THEN 'Duplicate'
                WHEN sync_status = 3 THEN 'Failed'
                ELSE 'Unknown'
            END as sync_status_text
            FROM keycloak_users
            ORDER BY id DESC
        ";

        $sql = mysqli_query($this->db, $query);

        $users = [];

        while($row = mysqli_fetch_assoc($sql)){
            $users[] = $row;
        }

        if(!empty($users)){
            $response = [
                'success' => "1",
                'error'   => "",
                'response'=> [
                    'total_users' => count($users),
                    'total_imported' => count(array_filter($users, fn($u) => $u['sync_status'] == 1)),
                    'total_duplicate' => count(array_filter($users, fn($u) => $u['sync_status'] == 2)),
                    'total_failed' => count(array_filter($users, fn($u) => $u['sync_status'] == 3)),
                    'users' => $users
                ]
            ];
        } else {
            $response = [
                'success' => "0",
                'error'   => "No users found",
                'response'=> []
            ];
        }

        $this->response($this->json($response), 200);

    } catch(Exception $e){
        $this->response($this->json([
            'success'=>"0",
            'error'=>$e->getMessage()
        ]),200);
    }
}

private function getClientUuid($realm, $clientId, $token)
{
    $url = "https://trialapp.in/admin/realms/$realm/clients?clientId=$clientId";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $token"],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $clients = json_decode($response, true);

    return $clients[0]['id'] ?? null;
}


  
	

 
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
