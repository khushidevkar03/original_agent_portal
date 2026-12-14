<?php


require_once ('../tcpdf/tcpdf.php');
include "../common.php";
require_once ("../db.php");
require_once ("../Rest.inc.php");
// require_once ('../phpMailer/class.phpmailer.php');


require '../../../vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;
use Aws\Exception\AwsException;
use Aws\S3\ObjectUploader;

define('AMAZON_BUCKET', 'aws-pdf-bucket');
define('AMAZON_REGION', 'us-east-2');
define('AMAZON_VERSION', '2006-03-01');
define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
define('AMAZON_SECRET', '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');

class PUBLICFORMS extends REST {

    public $data = "";
    private $db = NULL;

    public function __construct() {
        parent::__construct(); // Init parent contructor
        $this->dbConnect(); // Initiate Database connection
    }

    public function __destruct() {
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

    private function dbClose() {
        mysqli_close($this->db);
    }

    /*
     * Public method for access api.
     * This method dynamically call the method based on the query string
     *
     */

    public function processApi() {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".
    }

    // ---------------------------------------------------------------------//
    public function clientSignupRequest() {
        $company_name = $this->_request['company_name'];
        $name = $this->_request['name'];
        $location = $this->_request['location'];
        $email = $this->_request['email'];
        $contact = $this->_request['contact'];
        $remark = $this->_request['remark'];
        //$client_type = $this->_request['client_type'];
        $lead_source = $this->_request['lead_source'];

        
        try {

            $mail_body = 'Dear '.$name.',<br><br>Thank you for signing up with CoTrav! We have successfully received your details and our team will get back to you within the next 24 to 48 hours.<br><br>In the meantime, if you have any immediate questions or need assistance, feel free to reach out to us at:<br><br><strong>Phone</strong>: +91 124 423 4958<br><strong>Email</strong>: info@cotrav.co<br><br>
Our team is here to ensure all your travel needs are met efficiently and smoothly. We look forward to working with you!<br><br><strong>CoTrav Office</strong><br>Unit no. 603, 6th floor, TOWER-B, GLOBAL BUSINESS PARK, Sikanderpur,<br> Sector 26,Gurugram, Haryana 122002<br><br>
Stay connected with us on social media for updates and news:<br>
<a style="font-weight:bold" href="https://www.linkedin.com/company/cotravofficial/posts/?feedView=all" target="_blank">Linkedin</a> | <a style="font-weight:bold" href="https://www.facebook.com/Cotravofficial/" target="_blank">Facebook</a> | <a style="font-weight:bold" href="https://www.instagram.com/cotravofficial" target="_blank">Instagram</a> | <a style="font-weight:bold" href="https://x.com/cotravofficial" target="_blank">Twitter</a><br><br>Thank you for choosing CoTrav!<br><br>Best regards,<br>The CoTrav Team';

            // sendCotravEmail($email, "We've Received Your Details - Thank You!", $mail_body,"info@cotrav.co","","","");
$this->sendAsyncEmail("sendCotravEmail",$email,"We've Received Your Details - Thank You!",$mail_body,"","info@cotrav.co","","","");
            //$mail_body = "Comany Name: " . $company_name . ".<br>Name: " . $name . ".<br>Location: " . $location . ".<br>Contact: " . $contact . ".<br>Email: " . $email . ".<br>Remark: " . $remark . ".";
            $mail_body_corp = '';

            //sendEmail("info@cotrav.co", "New Signup Request | " . $client_type . " | " . $name, $mail_body_corp);
            //sendEmail("vinod@cotrav.co", "New Signup Request | " . $client_type . " | " . $name, $mail_body_corp);

            /*if ($client_type == 'Vendor') {
                $query_lead = "INSERT INTO vendor_leads(company_name,location,name,email,contact,remark,client_type,lead_source) VALUES('$company_name','$location','$name','$email','$contact','$remark','$client_type','$lead_source')";
                $sql = mysqli_query($this->db, $query_lead);
            }*/

            $success = array(
                'success' => "1",
                "error" => ""
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    public function vendorSignupRequest() {
        $company_name = $this->_request['company_name'];
        $name = $this->_request['name'];
        $email = $this->_request['email'];
        $contact = $this->_request['contact'];
        $remark = $this->_request['remark'];
        //$client_type = $this->_request['client_type'];
        $lead_source = $this->_request['lead_source'];

        try {
            $mail_body = 'Dear '.$name.',<br><br>Thank you for registering as a vendor (or operator) with CoTrav. We have received your
details and our team will be reviewing your application. You can expect a response from us within the next 24 to 48 hours.<br><br>If you have any questions in the meantime, please feel free to contact us at:<br><br><strong>Email</strong>: info@cotrav.co<br><br>
We look forward to collaborating with you and providing seamless travel and logistics solutions together.<br><br><strong>CoTrav Office</strong><br>Unit no. 603, 6th floor, TOWER-B, GLOBAL BUSINESS PARK, Sikanderpur,<br> Sector 26,Gurugram, Haryana 122002<br><br>
Stay connected with us on social media for updates and news:<br>
<a style="font-weight:bold" href="https://www.linkedin.com/company/cotravofficial/posts/?feedView=all" target="_blank">Linkedin</a> | <a style="font-weight:bold" href="https://www.facebook.com/Cotravofficial/" target="_blank">Facebook</a> | <a style="font-weight:bold" href="https://www.instagram.com/cotravofficial" target="_blank">Instagram</a> | <a style="font-weight:bold" href="https://x.com/cotravofficial" target="_blank">Twitter</a><br><br>Thank you for partnering with CoTrav!<br><br>Best regards,<br>The CoTrav Team';
            
            sendCotravEmail($email, 'Vendor Registration Successful - Welcome to CoTrav!',$mail_body,'Cotrav<info@cotrav.co>');
            
            $mail_body_corp = '';

            //$mail_body = "Comany Name: " . $company_name . "<br>Name: " . $name . "<br>Email: ". $email. "<br>Contact: " . $contact . "<br>Remark: " . $remark . "<br>User Type: " . $client_type." .";


            //sendEmail("info@cotrav.co", "Contact Us Request | " . $client_type . " | " . $name, $mail_body_corp);
            //sendEmail("vinod@cotrav.co", "Contact Us Request | " . $client_type . " | " . $name, $mail_body_corp);

            /*if ($client_type == 'Vendor') {
                $query_lead = "INSERT INTO vendor_leads(company_name,client_type,name,email,contact,remark,lead_source) VALUES('$company_name','$client_type','$name','$email','$contact','$remark','$lead_source')";
                $sql = mysqli_query($this->db, $query_lead);
            }*/

            $success = array(
                'success' => "1",
                "error" => ""
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    

    private function testTransaction() {
        try {
            mysqli_begin_transaction($this->db);

            mysqli_query($this->db, "UPDATE people set people_name = 'Vinod Kumar Sah' where id = 20");
            mysqli_query($this->db, "UPDATE bookings set driver_name= 'dbd' where id = 83279");

            mysqli_commit($this->db);
        } catch (Exception $e) {

            mysqli_rollback($this->db);
        }
    }

    private function sendErrorResponse($error_msg) {
        $response = array(
            'success' => "0",
            'error' => $error_msg
        );
        $this->response($this->json($response), 200);
    }

    private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token) {
        if ($resultArrLabel != '')
            $result = array(
                'access_token' => $access_token,
                "$resultArrLabel" => $resultArr,
                'message' => $success_msg
            );
        else
            $result = array(
                'access_token' => $access_token,
                'message' => $success_msg
            );
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result
        );
        $this->response($this->json($success), 200);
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


}

// Initiiate Library
$api = new PUBLICFORMS();
$api->processApi();

