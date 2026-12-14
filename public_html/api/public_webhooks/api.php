<?php

ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

error_reporting(E_ERROR | E_PARSE);

// ini_set('display_errors', 1);  
// error_reporting(E_ALL);

require '../pdfcrowd.php';
include "../common.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
require '../../../vendor/autoload.php';



class API extends REST

{
    const EEMA_API_KEY = 'EEMA_WEBHOOK_2026@TVX';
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

    public function processApi()
    {
        if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
            $this->response('', 200);
        }

        $request_path = isset($_REQUEST['request']) ? $_REQUEST['request'] : '';
        $func = strtolower(trim(str_replace("/", "", $request_path)));
        if ($func === '') {
            $func = 'index';
        }

        if ((int) method_exists($this, $func) > 0) {

            $this->$func();

        } else {

            $this->response('', 404);

        }

        // If the method not exist with in this class, response would be "Page not found".

    }
    
    private function getRequestHeader($header_name)
    {
        $header_value = '';

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $key => $value) {
                    if (strtolower($key) === strtolower($header_name)) {
                        $header_value = $value;
                        break;
                    }
                }
            }
        }

        if ($header_value === '') {
            $server_key = 'HTTP_' . strtoupper(str_replace('-', '_', $header_name));
            if (isset($_SERVER[$server_key])) {
                $header_value = $_SERVER[$server_key];
            }
        }

        return $header_value;
    }
    
    private function eemaHotelAttendeeWebhook()
    {
        try {
            $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : '';
            if ($method !== 'POST') {
                return $this->webhookErrorResponse('Invalid request method. Use POST only.');
            }
            
            $incoming_api_key = trim($this->getRequestHeader('X-Api-Key'));
            if ($incoming_api_key === '' || !hash_equals(self::EEMA_API_KEY, $incoming_api_key)) {
                return $this->webhookErrorResponse('Unauthorized request. Invalid or missing X-Api-Key.');
            }

            $content_type = isset($_SERVER['CONTENT_TYPE']) ? strtolower(trim($_SERVER['CONTENT_TYPE'])) : '';
            if (strpos($content_type, 'application/json') === false) {
                return $this->webhookErrorResponse('Invalid content type. Use application/json.');
            }

            $raw_body = file_get_contents("php://input");
            if (!$raw_body) {
                return $this->webhookErrorResponse('Invalid request body. JSON payload is required.');
            }

            $json_input = json_decode($raw_body, true);
            if (!is_array($json_input) || json_last_error() !== JSON_ERROR_NONE) {
                return $this->webhookErrorResponse('Invalid JSON payload.');
            }

            $request_id = trim(isset($json_input['id']) ? $json_input['id'] : '');
            $action = trim(isset($json_input['action']) ? $json_input['action'] : '');
            $action = strtolower($action);
            $category = trim(isset($json_input['category']) ? $json_input['category'] : '');
            $old_category = trim(isset($json_input['old_category']) ? $json_input['old_category'] : '');
            $old_request_id = trim(isset($json_input['old_request_id']) ? $json_input['old_request_id'] : '');
            $old_id = ($old_request_id !== '') ? $old_request_id : trim(isset($json_input['old_id']) ? $json_input['old_id'] : '');
            $first_name = trim(isset($json_input['first_name']) ? $json_input['first_name'] : '');
            $last_name = trim(isset($json_input['last_name']) ? $json_input['last_name'] : '');
            $company = trim(isset($json_input['company']) ? $json_input['company'] : '');
            $email = trim(isset($json_input['email']) ? $json_input['email'] : '');
            $phone = trim(isset($json_input['phone']) ? $json_input['phone'] : '');
            $country_code = trim(isset($json_input['country_code']) ? $json_input['country_code'] : '');
            $unique_code = trim(isset($json_input['unique_code']) ? $json_input['unique_code'] : '');
            $m_badge = trim(
                (isset($json_input['m-badge']) ? $json_input['m-badge'] :
                (isset($json_input['m_badge']) ? $json_input['m_badge'] : ''))
            );
            $is_deleted = ($action === 'block') ? 1 : 0;

            if ($request_id === '' || $action === '') {
                return $this->webhookErrorResponse('Validation failed: id and action are required.');
            }

            $allowed_actions = array('create', 'update', 'change_category', 'ticket_transfer', 'block', 'unblock');
            if (!in_array($action, $allowed_actions, true)) {
                return $this->webhookErrorResponse('Validation failed: action must be one of create, update, change_category, ticket_transfer, block, unblock.');
            }

            if (in_array($action, array('create', 'update', 'change_category'), true) && ($category === '' || $first_name === '' || $email === '')) {
                return $this->webhookErrorResponse('Validation failed: category, first_name and email are required for this action.');
            }

            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $this->webhookErrorResponse('Validation failed: invalid email format.');
            }

            if ($action === 'change_category' && $old_category === '') {
                return $this->webhookErrorResponse('Validation failed: old_category is required when action is change_category.');
            }
            
            if ($action === 'ticket_transfer' && $old_id === '') {
                return $this->webhookErrorResponse('Validation failed: old_request_id is required when action is ticket_transfer.');
            }

     
            $request_id_esc = mysqli_real_escape_string($this->db, $request_id);
            $action_esc = mysqli_real_escape_string($this->db, $action);
            $category_esc = mysqli_real_escape_string($this->db, $category);
            $old_category_esc = mysqli_real_escape_string($this->db, $old_category);
            $old_id_esc = mysqli_real_escape_string($this->db, $old_id);
            $first_name_esc = mysqli_real_escape_string($this->db, $first_name);
            $last_name_esc = mysqli_real_escape_string($this->db, $last_name);
            $company_esc = mysqli_real_escape_string($this->db, $company);
            $email_esc = mysqli_real_escape_string($this->db, $email);
            $phone_esc = mysqli_real_escape_string($this->db, $phone);
            $country_code_esc = mysqli_real_escape_string($this->db, $country_code);
            $unique_code_esc = mysqli_real_escape_string($this->db, $unique_code);
            $m_badge_esc = mysqli_real_escape_string($this->db, $m_badge);
            $is_deleted_esc = (int) $is_deleted;
            $record_id = 0;
            $operation = 'create';
            $update_actions = array('update', 'change_category', 'ticket_transfer', 'block', 'unblock');
            if (in_array($action, $update_actions, true)) {
                if ($action == 'ticket_transfer') {
                    $check_query = "SELECT id FROM eema_hotel_attendees WHERE request_id = '$old_id_esc' LIMIT 1";
                } else {
                    $check_query = "SELECT id FROM eema_hotel_attendees WHERE request_id = '$request_id_esc' LIMIT 1";
                }
                $check_sql = mysqli_query($this->db, $check_query);
                if (!$check_sql || mysqli_num_rows($check_sql) === 0) {
                    if ($action == 'ticket_transfer') {
                        return $this->webhookErrorResponse("No existing record found for old_request_id to ticket_transfer.");
                    }
                    return $this->webhookErrorResponse("No existing record found for this id to $action.");
                }

                $existing = mysqli_fetch_array($check_sql, MYSQLI_ASSOC);
                $record_id = (int) $existing['id'];

                if (in_array($action, array('block', 'unblock'), true)) {
                    $update_query = "UPDATE eema_hotel_attendees SET is_deleted = $is_deleted_esc WHERE request_id = '$request_id_esc' LIMIT 1";
                } else {
                    if($action == 'ticket_transfer'){
                        if ($request_id !== $old_id) {
                            $target_check_sql = mysqli_query($this->db, "SELECT id FROM eema_hotel_attendees WHERE request_id = '$request_id_esc' LIMIT 1");
                            if ($target_check_sql && mysqli_num_rows($target_check_sql) > 0) {
                                return $this->webhookErrorResponse("Target id already exists. Please use a unique id.");
                            }
                        }
                        $update_query = "UPDATE eema_hotel_attendees
                            SET request_id ='$request_id_esc',
                                old_request_id = '$old_id_esc'
                            WHERE request_id = '$old_id_esc' LIMIT 1";
                    }else{
                    $update_query = "UPDATE eema_hotel_attendees SET category = '$category_esc',old_category = '$old_category_esc', old_request_id = '$old_id_esc',first_name = '$first_name_esc', last_name = '$last_name_esc',company = '$company_esc',email = '$email_esc',phone = '$phone_esc',country_code = '$country_code_esc', unique_code = '$unique_code_esc',m_badge = '$m_badge_esc',is_deleted = $is_deleted_esc WHERE request_id = '$request_id_esc' LIMIT 1";
                    }
                }

                if (!mysqli_query($this->db, $update_query)) {
                    return $this->webhookErrorResponse($update_query);
                }
                $operation = $action;
            } else {
                $duplicate_check_sql = mysqli_query($this->db, "SELECT id FROM eema_hotel_attendees WHERE request_id = '$request_id_esc' LIMIT 1");
                if ($duplicate_check_sql && mysqli_num_rows($duplicate_check_sql) > 0) {
                    return $this->webhookErrorResponse('Validation failed: request_id must be unique.');
                }

                $insert_query = "INSERT INTO eema_hotel_attendees (request_id, category, old_category, old_request_id, first_name, last_name, company, email, phone, country_code, unique_code, m_badge, is_deleted) VALUES (
                    '$request_id_esc','$category_esc', '$old_category_esc', '$old_id_esc', '$first_name_esc', '$last_name_esc', '$company_esc', '$email_esc', '$phone_esc', '$country_code_esc', '$unique_code_esc', '$m_badge_esc', $is_deleted_esc)";

                if (!mysqli_query($this->db, $insert_query)) {
                    return $this->webhookErrorResponse('Could not create record.');
                }
                $record_id = (int) mysqli_insert_id($this->db);
            }

            // For actions like block/unblock, request may contain only id+action.
            // Always return latest attendee identity fields from DB.
            $latest_id_esc = ($action == 'ticket_transfer') ? $request_id_esc : $request_id_esc;
            $latest_query = "SELECT first_name, last_name, email FROM eema_hotel_attendees WHERE request_id = '$latest_id_esc' LIMIT 1";
            $latest_sql = mysqli_query($this->db, $latest_query);
            if ($latest_sql && mysqli_num_rows($latest_sql) > 0) {
                $latest_row = mysqli_fetch_array($latest_sql, MYSQLI_ASSOC);
                if ($first_name === '') {
                    $first_name = isset($latest_row['first_name']) ? $latest_row['first_name'] : '';
                }
                if ($last_name === '') {
                    $last_name = isset($latest_row['last_name']) ? $latest_row['last_name'] : '';
                }
                if ($email === '') {
                    $email = isset($latest_row['email']) ? $latest_row['email'] : '';
                }
            }

            $result = array(
                'id' => $request_id,
                'fname' => $first_name,
                'lname' => $last_name,
                'email' => $email,
            );
            return $this->webhookSuccessResponse($result);
        } catch (Exception $e) {
            return $this->webhookErrorResponse($e->getMessage());
        }
    }

    private function webhookSuccessResponse($body = array())
    {
        $response = array(
            'body' => $body,
            'status' => true,
            'message' => 'Data received successfully'
        );
        return $this->response($this->json($response), 200);
    }

    private function webhookErrorResponse($message, $body = array())
    {
        $response = array(
            'body' => $body,
            'status' => false,
            'message' => $message
        );
        return $this->response($this->json($response), 200);
    }
    
    
private function geteemahotelattendees()
{
    try {

        $rows = array();
        $sql = mysqli_query(
            $this->db,
            "SELECT id, request_id, category, old_category, old_request_id, old_request_id AS old_id,
                    first_name, last_name, company, email, phone, country_code, unique_code, m_badge,unique_order_id,
                    is_deleted, created_at, modified_at
             FROM eema_hotel_attendees
             ORDER BY id DESC"
        );

        if (!$sql) {
            $response = array('success' => "0", 'error' => 'Could not fetch attendees.');
            return $this->response($this->json($response), 200);
        }

        while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rows[] = $row;
        }

        $success = array(
            'success' => "1",
            'error' => '',
            'response' => array(
                'Attendees' => $rows,
                'total_records' => count($rows)
            )
        );
        return $this->response($this->json($success), 200);
    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        return $this->response($this->json($response), 200);
    }
}

    
    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

}

// Initiiate Library

$api = new API;

$api->processApi();
