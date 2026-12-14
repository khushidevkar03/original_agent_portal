<?php

ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
// error_reporting(E_ALL);
require_once ('tcpdf/tcpdf.php');
include "common.php";
include "mail_templates.php";
require_once ("db.php");
include "GCM.php";
require_once ("Rest.inc.php");
// require_once ('phpMailer/class.phpmailer.php');
include 'simplexlsx.class.php';

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");
// define("TAXIVAXI_NUMBER", "7891022360");
define("TAXIVAXI_NUMBER", "9560073077, 8700910040, 8130374111"); //Vinod Singh, Sashikanta, Ankit
define("TAXIVAXI_RADIO_NUMBER", "7982368406, 8788490327"); //Nitin, Jana
define("TAXIVAXI_LOC_OT_NUMBER", "9560073077, 8700910040, 8130374111"); //Vinod Singh, Ankit
define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 9649874123");  //Jana, Rekha
// define("TAXIVAXI_NUMBER", "9582058187");
define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
define("TAXIVAXI_TAXI_EMAILS", "vinod.singh@taxivaxi.in,ankitg@taxivaxi.com");
define("TAXIVAXI_BUS_TRAIN_EMAILS", "rekhatayal29@gmail.com,jana.shinde@taxivaxi.in");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");

require '../../vendor/autoload.php';
require_once __DIR__ . "/razorpay-php/Razorpay.php";
use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;
use Aws\Exception\AwsException;
use Aws\S3\ObjectUploader;

define('AMAZON_BUCKET', 'aws-pdf-bucket');
define('AMAZON_REGION', 'us-east-2');
define('AMAZON_VERSION', '2006-03-01');
define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
define('AMAZON_SECRET', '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');

class API extends REST {

    public $data = "";
    private $db = NULL;
    private $procAvailability = array();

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
    public function companySignupRequest() {
        $company_name = $this->_request['company_name'];
        $name = $this->_request['name'];
        $location = $this->_request['location'];
        $email = $this->_request['email'];
        $contact = $this->_request['contact'];
        $remark = $this->_request['remark'];
        $client_type = $this->_request['client_type'];
        $lead_source = $this->_request['lead_source'];

        if ($client_type == '') {
            $client_type = 'Client';
        }

        try {

            $mail_body = '<!DOCTYPE html>
				<html lang="en">
				<head>
					<meta charset="utf-8">
					<meta name="description" content="Hello World">
				</head>
				<body>
					<div class="container-fluid" style="background-color: #EEEEEE; width: 100%; max-width: 700px;">
						<table style="width: 100%; max-width: 700px; background-color: #EEEEEE; padding: 2vw;">
							<tr>
								<th>
									<center>
										<img src="http://www.taxivaxi.in/email_template_resources/logo.png" style="width: 40%; max-width: 300px;" />
									</center>
								</th>
							</tr>
							<tr>
								<td>
									<div style="width: 100%;">
										<p style="font-variant: small-caps; color: black; font-family: sans-serif; font-weight: bold;">Sign Up Successful</p>
										<hr style="width: 190px; border: 1px solid #AAAAAA; float: left; margin-top: -10px;" />
										<br />
										<p style="color: black; font-family: sans-serif;">Thanks ' . $name . ',</p>
										<p style="color: black; font-family: sans-serif;">A TaxiVaxi Official would be contacting you in 24 hours to discuss business solutions for your team.</p>
										<p style="color: black; font-family: sans-serif;">In the meantime, would you like to go back to the portal <a href="http://corporate.taxivaxi.com/">Click Here</a></p>
									</div>
								</td>
							</tr>
						</table>
						<table style="width: 100%; max-width: 700px; background-color: #CCCCCC; padding: 0px 2vw;">
							<tr>
								<th>
									<center>
										<p style="color: black; font-family: sans-serif;">Thanks and Regards,</p>
										<a href="#"><img src="http://www.taxivaxi.in/email_template_resources/logo.png" style="width: 30%; max-width: 200px;" /></a>
										<br />
										<br />
										<a href="#"><img src="http://www.taxivaxi.in/email_template_resources/googleplay.png" style="width: 30%; max-width: 200px;" /></a>
										<table cellpadding="5" style="width: 70%; padding-top: 20px;">
												<col width="40%">
												<col width="60%">
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Customer Care:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">011 39595267, 022 33836163</td>
												</tr>
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Email:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">info@taxivaxi.com</td>
												</tr>
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Address:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">6/813 Main Market, Mehrauli, New Delhi 110030</td>
												</tr>
												<tr>
													&nbsp;&nbsp;</span> </h4>
												</tr>
											</table>
									</center>
								</th>
							</tr>
						</table>
					</div>
				</body>';
				
            $this->sendAsyncEmail("sendEmail",$email, "New Signup Request",$mail_body,"",'bus-train@cotrav.co',"","","");

            //$mail_body = "Comany Name: " . $company_name . ".<br>Name: " . $name . ".<br>Location: " . $location . ".<br>Contact: " . $contact . ".<br>Email: " . $email . ".<br>Remark: " . $remark . ".";
            $mail_body_corp = '<!DOCTYPE html>
				<html lang="en">
				<head>
					<meta charset="utf-8">
					<meta name="description" content="Hello World">
				</head>
				<body>
					<div class="container-fluid" style="background-color: #EEEEEE; width: 100%; max-width: 700px;">
						<table style="width: 100%; max-width: 700px; background-color: #EEEEEE; padding: 2vw;">
							<tr>
								<th>
									<center>
										<img src="http://www.taxivaxi.in/email_template_resources/logo.png" style="width: 40%; max-width: 300px;" />
									</center>
								</th>
							</tr>
							<tr>
								<td>
									<div style="width: 100%;">
										<p style="font-variant: small-caps; color: black; font-family: sans-serif; font-weight: bold;">Contact Us Request | ' . $client_type . '</p>
										<hr style="width: 190px; border: 1px solid #AAAAAA; float: left; margin-top: -10px;" />
										<br />
										<span style="color: black; font-family: sans-serif;">Request Type: ' . $client_type . '</span><br/>
										<span style="color: black; font-family: sans-serif;">Comany Name:' . $company_name . '</span><br/>
                                                                                <span style="color: black; font-family: sans-serif;">Name: ' . $name . '</span><br/>
                                                                                    <span style="color: black; font-family: sans-serif;">Location: ' . $location . '</span><br/>
                                                                                <span style="color: black; font-family: sans-serif;">Email: ' . $email . '</span><br/>
                                                                                <span style="color: black; font-family: sans-serif;">Contact: ' . $contact . '</span><br/>
                                                                                <span style="color: black; font-family: sans-serif;">Remark: ' . $remark . '</span>
									</div>
								</td>
							</tr>
						</table>
						<table style="width: 100%; max-width: 700px; background-color: #CCCCCC; padding: 0px 2vw;">
							<tr>
								<th>
									<center>
										<p style="color: black; font-family: sans-serif;">Thanks and Regards,</p>
										<a href="#"><img src="http://www.taxivaxi.in/email_template_resources/logo.png" style="width: 30%; max-width: 200px;" /></a>
										<br />
										<br />
										<a href="#"><img src="http://www.taxivaxi.in/email_template_resources/googleplay.png" style="width: 30%; max-width: 200px;" /></a>
										<table cellpadding="5" style="width: 70%; padding-top: 20px;">
												<col width="40%">
												<col width="60%">
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Customer Care:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">011 39595267, 022 33836163</td>
												</tr>
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Email:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">info@taxivaxi.com</td>
												</tr>
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Address:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">6/813 Main Market, Mehrauli, New Delhi 110030</td>
												</tr>
												<tr>
													&nbsp;&nbsp;</span> </h4>
												</tr>
											</table>
									</center>
								</th>
							</tr>
						</table>
					</div>
				</body>';

    
            $this->sendAsyncEmail("sendEmail","corporate@taxivaxi.com", "New Signup Request | " . $client_type . " | " . $name, $mail_body_corp,"",'bookings@cotrav.co',"","","");
            $this->sendAsyncEmail("sendEmail","neeraj.tayal@taxivaxi.com", "New Signup Request | " . $client_type . " | " . $name, $mail_body_corp,"",'bookings@cotrav.co',"","","");

            if ($client_type == 'Vendor') {
                $query_lead = "INSERT INTO vendor_leads(company_name,location,name,email,contact,remark,client_type,lead_source) VALUES('$company_name','$location','$name','$email','$contact','$remark','$client_type','$lead_source')";
                $sql = mysqli_query($this->db, $query_lead);
            }

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    public function companyContactusRequest() {
        $company_name = $this->_request['company_name'];
        $name = $this->_request['name'];
        $email = $this->_request['email'];
        $contact = $this->_request['contact'];
        $remark = $this->_request['remark'];
        $client_type = $this->_request['client_type'];
        $lead_source = $this->_request['lead_source'];

        try {
            $mail_body = '<!DOCTYPE html>
				<html lang="en">
				<head>
					<meta charset="utf-8">
					<meta name="description" content="Hello World">
				</head>
				<body>
					<div class="container-fluid" style="background-color: #EEEEEE; width: 100%; max-width: 700px;">
						<table style="width: 100%; max-width: 700px; background-color: #EEEEEE; padding: 2vw;">
							<tr>
								<th>
									<center>
										<img src="http://www.taxivaxi.in/email_template_resources/logo.png" style="width: 40%; max-width: 300px;" />
									</center>
								</th>
							</tr>
							<tr>
								<td>
									<div style="width: 100%;">
										<p style="font-variant: small-caps; color: black; font-family: sans-serif; font-weight: bold;">Thanks For Reaching to Us</p>
										<hr style="width: 190px; border: 1px solid #AAAAAA; float: left; margin-top: -10px;" />
										<br />
										<p style="color: black; font-family: sans-serif;">Thanks ' . $name . ',</p>
										<p style="color: black; font-family: sans-serif;">A TaxiVaxi Official would be contacting you in 24 hours to discuss business solutions for your team.</p>
										<p style="color: black; font-family: sans-serif;">In the meantime, would you like to go back to the portal <a href="http://corporate.taxivaxi.com/">Click Here</a></p>
									</div>
								</td>
							</tr>
						</table>
						<table style="width: 100%; max-width: 700px; background-color: #CCCCCC; padding: 0px 2vw;">
							<tr>
								<th>
									<center>
										<p style="color: black; font-family: sans-serif;">Thanks and Regards,</p>
										<a href="#"><img src="http://www.taxivaxi.in/email_template_resources/logo.png" style="width: 30%; max-width: 200px;" /></a>
										<br />
										<br />
										<a href="#"><img src="http://www.taxivaxi.in/email_template_resources/googleplay.png" style="width: 30%; max-width: 200px;" /></a>
										<table cellpadding="5" style="width: 70%; padding-top: 20px;">
												<col width="40%">
												<col width="60%">
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Customer Care:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">011 39595267, 022 33836163</td>
												</tr>
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Email:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">info@taxivaxi.com</td>
												</tr>
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Address:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">6/813 Main Market, Mehrauli, New Delhi 110030</td>
												</tr>
												<tr>
													&nbsp;&nbsp;</span> </h4>
												</tr>
											</table>
									</center>
								</th>
							</tr>
						</table>
					</div>
				</body>';
				
            $this->sendAsyncEmail("sendEmail",$email, "Contact Us Request", $mail_body,"",'bookings@cotrav.co',"","","");
            $mail_body_corp = '<!DOCTYPE html>
				<html lang="en">
				<head>
					<meta charset="utf-8">
					<meta name="description" content="Hello World">
				</head>
				<body>
					<div class="container-fluid" style="background-color: #EEEEEE; width: 100%; max-width: 700px;">
						<table style="width: 100%; max-width: 700px; background-color: #EEEEEE; padding: 2vw;">
							<tr>
								<th>
									<center>
										<img src="http://www.taxivaxi.in/email_template_resources/logo.png" style="width: 40%; max-width: 300px;" />
									</center>
								</th>
							</tr>
							<tr>
								<td>
									<div style="width: 100%;">
										<p style="font-variant: small-caps; color: black; font-family: sans-serif; font-weight: bold;">Contact Us Request | ' . $client_type . '</p>
										<hr style="width: 190px; border: 1px solid #AAAAAA; float: left; margin-top: -10px;" />
										<br />
										<span style="color: black; font-family: sans-serif;">Request Type: ' . $client_type . '</span><br/>
										<span style="color: black; font-family: sans-serif;">Comany Name:' . $company_name . '</span><br/>
                                                                                <span style="color: black; font-family: sans-serif;">Name: ' . $name . '</span><br/>
                                                                                <span style="color: black; font-family: sans-serif;">Email: ' . $email . '</span><br/>
                                                                                <span style="color: black; font-family: sans-serif;">Contact: ' . $contact . '</span><br/>
                                                                                <span style="color: black; font-family: sans-serif;">Remark: ' . $remark . '</span>
									</div>
								</td>
							</tr>
						</table>
						<table style="width: 100%; max-width: 700px; background-color: #CCCCCC; padding: 0px 2vw;">
							<tr>
								<th>
									<center>
										<p style="color: black; font-family: sans-serif;">Thanks and Regards,</p>
										<a href="#"><img src="http://www.taxivaxi.in/email_template_resources/logo.png" style="width: 30%; max-width: 200px;" /></a>
										<br />
										<br />
										<a href="#"><img src="http://www.taxivaxi.in/email_template_resources/googleplay.png" style="width: 30%; max-width: 200px;" /></a>
										<table cellpadding="5" style="width: 70%; padding-top: 20px;">
												<col width="40%">
												<col width="60%">
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Customer Care:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">011 39595267, 022 33836163</td>
												</tr>
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Email:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">info@taxivaxi.com</td>
												</tr>
												<tr>
													<td style="font-size: 110%; font-weight: 700; font-family: Arial, Helvetica, sans-serif; line-height: 130%; color: #333333;">Address:</td>
													<td style="margin: 3% font-size: 150% font-weight: 400; font-family: Arial, Helvetica, sans-serif; color: #444444; margin-top: -5px;">6/813 Main Market, Mehrauli, New Delhi 110030</td>
												</tr>
												<tr>
													&nbsp;&nbsp;</span> </h4>
												</tr>
											</table>
									</center>
								</th>
							</tr>
						</table>
					</div>
				</body>';

            //$mail_body = "Comany Name: " . $company_name . "<br>Name: " . $name . "<br>Email: ". $email. "<br>Contact: " . $contact . "<br>Remark: " . $remark . "<br>User Type: " . $client_type." .";


            $this->sendAsyncEmail("sendEmail","corporate@taxivaxi.com", "Contact Us Request | " . $client_type . " | " . $name, $mail_body_corp,"",'bookings@cotrav.co',"","","");
            $this->sendAsyncEmail("sendEmail","neeraj.tayal@taxivaxi.com", "Contact Us Request | " . $client_type . " | " . $name, $mail_body_corp,"",'bookings@cotrav.co',"","","");

            if ($client_type == 'Vendor') {
                $query_lead = "INSERT INTO vendor_leads(company_name,client_type,name,email,contact,remark,lead_source) VALUES('$company_name','$client_type','$name','$email','$contact','$remark','$lead_source')";
                $sql = mysqli_query($this->db, $query_lead);
            }

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    // -------------------------------PROFILES------------------------------//
    public function getAllDeactivatedSpocs() {
        $access_token = $this->_request['access_token'];
        $admin = $this->checkAdmin($access_token);
        $admin_id = $admin['admin_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from users
					where status = '0' and admin_id = '$admin_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $access_token,
                    'Dspocs' => $result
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

    private function viewPeopleProfile() {
        $people_id = $this->_request['people_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from people
					where id = '$people_id'");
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

    private function viewSpocProfile() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT
					u.*,
					a.corporate_name,
					g.group_name,
					sg.subgroup_name
					from users `u`
					left join admins `a` on u.admin_id = a.id
					left join `groups` `g` on u.group_id = g.id
					left join subgroups `sg` on u.subgroup_id = sg.id
					where u.id = '$user_id'");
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

    private function spocChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql = mysqli_query($this->db, "select id from users where id = $user_id and password = md5('$current_password')");

            // If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array(
                        'success' => "0",
                        'error' => 'New Password and Re-Password Doed Not Match!!'
                    );
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE users set password = md5('$new_password') WHERE id = $user_id";
                    mysqli_query($this->db, $query);
                    $result = array(
                        'user_id' => $user_id,
                        'message' => 'Password Changed Successfully'
                    );
                    $result = array(
                        'access_token' => $token_id,
                        'user' => $result
                    );
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array(
                        'success' => "0",
                        'error' => $e->getMessage()
                    );
                    $this->response($this->json($response), 200);
                }
            } else { // else insert new value
                $response = array(
                    'success' => "0",
                    'error' => 'Please enter correct old password'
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

    private function viewAuthtwoProfile() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT
					ga.*,
					a.corporate_name,
					g.group_name
					from group_authenticater `ga`
					left join `groups` `g` on ga.group_id = g.id
					left join admins `a` on g.admin_id = a.id
					where ga.id = '$auth_id'");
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

    private function authtwoChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql = mysqli_query($this->db, "select id from group_authenticater where id = $auth_id and password = md5('$current_password')");

            // If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array(
                        'success' => "0",
                        'error' => 'New Password and Re-Password Doed Not Match!!'
                    );
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE group_authenticater set password = md5('$new_password') WHERE id = $auth_id";
                    mysqli_query($this->db, $query);
                    $result = array(
                        'user_id' => $user_id,
                        'message' => 'Password Changed Successfully'
                    );
                    $result = array(
                        'access_token' => $token_id,
                        'user' => $result
                    );
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array(
                        'success' => "0",
                        'error' => $e->getMessage()
                    );
                    $this->response($this->json($response), 200);
                }
            } else { // else insert new value
                $response = array(
                    'success' => "0",
                    'error' => 'Please enter correct old password'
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

    private function viewAuthoneProfile() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT
					sga.*,
					a.corporate_name,
					g.group_name,
					sg.subgroup_name
					from subgroup_authenticater `sga`
					left join subgroups `sg` on sga.subgroup_id = sg.id
					left join `groups` `g` on sg.group_id = g.id
					left join admins `a` on sg.admin_id = a.id
					where sga.id = '$auth_id'");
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

    private function authoneChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql = mysqli_query($this->db, "select id from subgroup_authenticater where id = $auth_id and password = md5('$current_password')");

            // If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array(
                        'success' => "0",
                        'error' => 'New Password and Re-Password Doed Not Match!!'
                    );
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE subgroup_authenticater set password = md5('$new_password') WHERE id = $auth_id";
                    mysqli_query($this->db, $query);
                    $result = array(
                        'user_id' => $user_id,
                        'message' => 'Password Changed Successfully'
                    );
                    $result = array(
                        'access_token' => $token_id,
                        'user' => $result
                    );
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array(
                        'success' => "0",
                        'error' => $e->getMessage()
                    );
                    $this->response($this->json($response), 200);
                }
            } else { // else insert new value
                $response = array(
                    'success' => "0",
                    'error' => 'Please enter correct old password'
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

    private function viewAdminProfile() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $auth_id = $admin['admin_id'];
        $admin_login_id = $admin['admin_login_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					a.id, a.corporate_name,al.name `contact_name`,al.email,al.contact
					from admins `a` inner join admin_logins `al` on a.id = al.admin_id
					where al.id = '$admin_login_id'");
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

    private function adminChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $auth_id = $admin['admin_id'];
        $admin_login_id = $admin['admin_login_id'];

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql = mysqli_query($this->db, "select id from admin_logins where id = '$admin_login_id' and password = md5('$current_password')");

            // If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array(
                        'success' => "0",
                        'error' => 'New Password and Re-Password Does Not Match!!'
                    );
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE admin_logins set password = md5('$new_password') WHERE id = '$admin_login_id'";
                    mysqli_query($this->db, $query);
                    $result = array(
                        'user_id' => $user_id,
                        'message' => 'Password Changed Successfully'
                    );
                    $result = array(
                        'access_token' => $token_id,
                        'user' => $result
                    );
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array(
                        'success' => "0",
                        'error' => $e->getMessage()
                    );
                    $this->response($this->json($response), 200);
                }
            } else { // else insert new value
                $response = array(
                    'success' => "0",
                    'error' => 'Please enter correct old password'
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

    private function viewTaxiVaxiAdminProfile() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT * from taxivaxi_admins `ta`where id = '$auth_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            }
            
            $sql1 = mysqli_query($this->db, "SELECT environment FROM api_settings WHERE is_active_environment='1' AND provider='Travelport' LIMIT 1");

            if (mysqli_num_rows($sql1) > 0) {
                $rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                $active_environment=$rlt['environment'];
            }
            
            $response = array(
                'success' => "1",
                'error' => "",
                "response" => $result,
                'active_environment'=>$active_environment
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

    private function taxivaxiAdminChangePassword() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $current_password = $this->_request['current_password'];
        $new_password = $this->_request['new_password'];
        $confirm_new_password = $this->_request['confirm_new_password'];

        try {
            $sql = mysqli_query($this->db, "select id from taxivaxi_admins where id = '$auth_id' and password = md5('$current_password')");

            // If password match
            if (mysqli_num_rows($sql) > 0) {
                if ($new_password != $confirm_new_password) {
                    $response = array(
                        'success' => "0",
                        'error' => 'New Password and Re-Password Does Not Match!!'
                    );
                    $this->response($this->json($response), 200);
                }
                try {
                    $query = "UPDATE taxivaxi_admins set password = md5('$new_password') WHERE id = '$auth_id'";
                    mysqli_query($this->db, $query);
                    $result = array(
                        'user_id' => $user_id,
                        'message' => 'Password Changed Successfully'
                    );
                    $result = array(
                        'access_token' => $token_id,
                        'user' => $result
                    );
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } catch (Exception $ex) {
                    $response = array(
                        'success' => "0",
                        'error' => $e->getMessage()
                    );
                    $this->response($this->json($response), 200);
                }
            } else { // else insert new value
                $response = array(
                    'success' => "0",
                    'error' => 'Please enter correct old password'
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

    // ----------------------------------HOME------------------------------//
    private function adminHome() {
        $token_id = $this->_request['access_token'];
        /*
         * $response = array('success' => "0", 'error' => $token_id);
         * $this->response($this->json($response),200);
         */
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT count(*) as `bk_count` from bookings
				where (status_auth1 = 1 or status_auth2 = 1) and status_user = 1
				and admin_id = '$admin_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            } else {
                $result['bk_count'] = 0;
            }

            $sql2 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`, sum(i.sub_total) as `invoice_amount`
				from bookings `b`
				left join invoice `i` on b.invoice_id = i.id
				where b.admin_id = '$admin_id' and b.is_invoice = '1'");
            if (mysqli_num_rows($sql2) > 0) {
                $result2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
            } else {
                $result2['invoice_amount'] = 0;
            }

            $sql3 = mysqli_query($this->db, "SELECT count(*) as `un_ass_bk_count`
				from bookings
				where ((status_auth1 = 1 or status_auth2 = 1) and status_user = 1 and status_auth_taxivaxi != 2) and is_assign=0
				and is_invoice=0 and admin_id='$admin_id'");
            if (mysqli_num_rows($sql3) > 0) {
                $result3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
            } else {
                $result3['un_ass_bk_count'] = 0;
            }

            // Bus
            $sql4 = mysqli_query($this->db, "SELECT count(*) as `bk_count`
				from bus_bookings
				where (status_auth1 = 1 or status_auth2 = 1) and status_spoc = 1 and admin_id='$admin_id' ");
            if (mysqli_num_rows($sql4) > 0) {
                $result4 = mysqli_fetch_array($sql4, MYSQLI_ASSOC);
            } else {
                $result4['bk_count'] = 0;
            }

            $sql5 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(i.sub_total) as `invoice_amount`
				from bus_bookings `b`
				left join bus_invoice `i` on b.invoice_id = i.id
				where  b.is_invoice = '1' and b.admin_id='$admin_id' ");
            if (mysqli_num_rows($sql5) > 0) {
                $result5 = mysqli_fetch_array($sql5, MYSQLI_ASSOC);
            } else {
                $result5['invoice_amount'] = 0;
            }

            // $bk_time = strtotime($rlt['pickup_datetime']) + (12*60*60);
            $sql6 = mysqli_query($this->db, "SELECT count(*) as `un_ass_bk_count`
				from bus_bookings
				where ((status_auth1 = 1 or status_auth2 = 1) and status_spoc = 1 and status_auth_taxivaxi != 2) and is_assign=0
				and admin_id = '$admin_id'
				");
            if (mysqli_num_rows($sql6) > 0) {
                $result6 = mysqli_fetch_array($sql6, MYSQLI_ASSOC);
            } else {
                $result6['un_ass_bk_count'] = 0;
            }

            // Train Bookings
            $train_bookings['booking_count'] = 0;
            $train_bookings['unassigned_bookings'] = 0;
            $train_bookings['invoice_generated'] = 0;
            $train_bookings['bill_amount'] = 0;

            $sql = mysqli_query($this->db, "SELECT count(*) `train_booking_count` from train_bookings where ((status_auth1 = 1 or status_auth2 = 1) and status_spoc = 1 and admin_id = '$admin_id')");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $train_bookings['booking_count'] = $rlt['train_booking_count'];
            }

            $sql = mysqli_query($this->db, "SELECT count(*) `unassigned_bookings` from train_bookings where is_assign = 0 and status_spoc = 1 and (status_auth1 = 1 OR status_auth2 = 1) and admin_id = '$admin_id'");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $train_bookings['unassigned_bookings'] = $rlt['unassigned_bookings'];
            }

            $sql = mysqli_query($this->db, "SELECT count(*) `invoice_generated` from train_bookings where is_invoice = 1 and admin_id = '$admin_id'");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $train_bookings['invoice_generated'] = $rlt['invoice_generated'];
            }

            $sql = mysqli_query($this->db, "SELECT sum(sub_total) `bill_amount` from train_invoice where booking_id in (select id from train_bookings where admin_id = '$admin_id')");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $train_bookings['bill_amount'] = $rlt['bill_amount'];
            }

            // Hotel Bookings
            $hotel_bookings['booking_count'] = 0;
            $hotel_bookings['unassigned_bookings'] = 0;
            $hotel_bookings['invoice_generated'] = 0;
            $hotel_bookings['bill_amount'] = 0;

            $sql = mysqli_query($this->db, "SELECT count(*) `hotel_booking_count` from hotel_bookings where ((status_auth1 = 1 or status_auth2 = 1) and status_spoc = 1 and admin_id = '$admin_id')");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $hotel_bookings['booking_count'] = $rlt['hotel_booking_count'];
            }

            $sql = mysqli_query($this->db, "SELECT count(*) `unassigned_bookings` from hotel_bookings where is_assign = 0 and status_spoc = 1 and (status_auth1 = 1 OR status_auth2 = 1) and admin_id = '$admin_id'");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $hotel_bookings['unassigned_bookings'] = $rlt['unassigned_bookings'];
            }

            $sql = mysqli_query($this->db, "SELECT count(*) `invoice_generated` from hotel_bookings where is_invoice = 1 and admin_id = '$admin_id'");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $hotel_bookings['invoice_generated'] = $rlt['invoice_generated'];
            }

            $sql = mysqli_query($this->db, "SELECT sum(sub_total) `bill_amount` from hotel_invoice where booking_id in (select id from hotel_bookings where admin_id = '$admin_id')");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $hotel_bookings['bill_amount'] = $rlt['bill_amount'];
            }

            $result = array(
                'access_token' => $token,
                'Bookings' => $result,
                'Amount' => $result2,
                'Unassigned' => $result3,
                'BusBookings' => $result4,
                'BusAmount' => $result5,
                'BusUnassigned' => $result6,
                'TrainBookings' => $train_bookings,
                'HotelBookings' => $hotel_bookings
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    private function adminDashboard() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        try {
            $query = "CALL `adminHome`($admin_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    private function spocDashboard() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkEmployee($token_id);

        try {
            $query = "CALL `spocHome`($spoc_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    private function authoneHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);

        try {
            $query = "CALL `authoneHome`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    private function authtwoHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);

        try {
            $query = "CALL `authtwoHome`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    private function taxivaxiHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $query = "CALL `taxivaxiHome`";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    private function spocHome() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT count(*) as `bk_count`
				from bookings `b`
				left join user_bookings `ub` on b.id = ub.booking_id
				left join users `u` on ub.user_id = u.id
				where u.id = '$auth_id' ");
            $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $sql2 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(i.sub_total) as `invoice_amount`
				from bookings `b`
				left join invoice `i` on b.invoice_id = i.id
				left join user_bookings `ub` on b.id = ub.booking_id
				left join users `u` on ub.user_id = u.id
				where u.id = '$auth_id' and b.is_invoice = '1'");
            $result2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

            $sql3 = mysqli_query($this->db, "SELECT count(*) as `bk_count`
				from bus_bookings where user_id = '$auth_id' ");
            $result3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);

            $sql4 = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(sub_total) as `invoice_amount`
				from bus_invoice where id IN (select invoice_id from bus_bookings where user_id='$auth_id' and is_invoice='1')");
            $result4 = mysqli_fetch_array($sql4, MYSQLI_ASSOC);

            $sql = mysqli_query($this->db, "SELECT count(*) as `bk_count`
				from train_bookings where user_id = '$auth_id' ");
            $train_bookings = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $sql = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(sub_total) as `invoice_amount`
				from train_invoice where id IN (select invoice_id from train_bookings where user_id='$auth_id' and is_invoice='1')");
            $train_invoices = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $sql = mysqli_query($this->db, "SELECT count(*) as `bk_count`
				from hotel_bookings where user_id = '$auth_id' ");
            $hotel_bookings = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $sql = mysqli_query($this->db, "SELECT count(*) as `invoice_count`,sum(sub_total) as `invoice_amount`
				from hotel_invoice where id IN (select invoice_id from hotel_bookings where user_id='$auth_id' and is_invoice='1')");
            $hotel_invoices = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $result = array(
                'access_token' => $token,
                'Bookings' => $result,
                'Amount' => $result2,
                'BusBookings' => $result3,
                'BusAmount' => $result4,
                'TrainBookings' => $train_bookings,
                'TrainAmount' => $train_invoices,
                'HotelBookings' => $hotel_bookings,
                'HotelAmount' => $hotel_invoices
            );

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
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

    // ----------------------------------COMPANY - Profile------------------------------//
    private function addAdminProfileImage() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        // Request Parameters
        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];

        try {
            $img_name = $this->save_image($img_string, $img_ext, 'admin_profile_images', $admin_id);
            $image_url = BASE_URL_IMG . "images/admin_profile_images/" . $img_name;
            $query = "update admins set profile_image = '$image_url' where id = '$admin_id'";
            mysqli_query($this->db, $query);

            $result = array(
                'admin_id' => $admin_id,
                'image' => $image_url
            );
            $result = array(
                'access_token' => $token_id,
                'booking' => $result
            );
            $success = array(
                'success' => "1",
                'message' => "Profile Image added successfully",
                'error' => "",
                "response" => $result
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

    private function addSpocProfileImage() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkEmployee($token_id);

        // Request Parameters
        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];

        try {
            $img_name = $this->save_image($img_string, $img_ext, 'spoc_profile_images', $admin_id);
            $image_url = BASE_URL_IMG . "images/spoc_profile_images/" . $img_name;
            $query = "update users set profile_image = '$image_url' where id = '$admin_id'";
            mysqli_query($this->db, $query);

            $result = array(
                'admin_id' => $admin_id,
                'image' => $image_url
            );
            $result = array(
                'access_token' => $token_id,
                'booking' => $result
            );
            $success = array(
                'success' => "1",
                'message' => "Profile Image added successfully",
                'error' => "",
                "response" => $result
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

    private function addAuthoneProfileImage() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkAuthone($token_id);

        // Request Parameters
        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];

        try {
            $img_name = $this->save_image($img_string, $img_ext, 'authone_profile_images', $admin_id);
            $image_url = BASE_URL_IMG . "images/authone_profile_images/" . $img_name;
            $query = "update subgroup_authenticater set profile_image = '$image_url' where id = '$admin_id'";
            mysqli_query($this->db, $query);

            $result = array(
                'admin_id' => $admin_id,
                'image' => $image_url
            );
            $result = array(
                'access_token' => $token_id,
                'booking' => $result
            );
            $success = array(
                'success' => "1",
                'message' => "Profile Image added successfully",
                'error' => "",
                "response" => $result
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

    private function addAuthtwoProfileImage() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkAuthtwo($token_id);

        // Request Parameters
        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];

        try {
            $img_name = $this->save_image($img_string, $img_ext, 'authtwo_profile_images', $admin_id);
            $image_url = BASE_URL_IMG . "images/authtwo_profile_images/" . $img_name;
            $query = "update group_authenticater set profile_image = '$image_url' where id = '$admin_id'";
            mysqli_query($this->db, $query);

            $result = array(
                'admin_id' => $admin_id,
                'image' => $image_url
            );
            $result = array(
                'access_token' => $token_id,
                'booking' => $result
            );
            $success = array(
                'success' => "1",
                'message' => "Profile Image added successfully",
                'error' => "",
                "response" => $result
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

    // --------------------------------------------OLA---------------------------------------------//
    private function olaBook() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {
            $sql = mysqli_query($this->db, "select * from bookings where id='$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $address = $result['pickup_location'];
                $latlng = getLatLong($address);
                $pickup_lat = floatval($latlng['lat']);
                $pickup_lng = floatval($latlng['long']);
                $pickup_mode = 'NOW';
                $category = 'mini';
                $r = olaMakeBooking($pickup_lat, $pickup_lng, $pickup_mode, $category);
                // var_dump($r); die;
                // If Mini not available, check for Sedan and Prime
                if ($r['status'] != '') {
                    $category = 'micro';
                    $r = olaMakeBooking($pickup_lat, $pickup_lng, $pickup_mode, $category);
                    if ($r['status'] != '') {
                        $category = 'prime';
                        $r = olaMakeBooking($pickup_lat, $pickup_lng, $pickup_mode, $category);
                    }
                    /*
                     * $category = 'sedan';
                     * $r = olaMakeBooking($pickup_lat, $pickup_lng, $pickup_mode, $category);
                     * if($r['status'] != '')
                     * {
                     * $category = 'prime';
                     * $r = olaMakeBooking($pickup_lat, $pickup_lng, $pickup_mode, $category);
                     * }
                     */
                }

                // Success
                if ($r['status'] == '') {
                    $crn = $r['crn'];
                    $driver_name = $r['driver_name'];
                    $driver_number = $r['driver_number'];
                    $cab_type = $r['cab_type'];
                    $cab_number = $r['cab_number'];
                    $car_model = $r['car_model'];
                    $eta = $r['eta'];

                    mysqli_query($this->db, "UPDATE bookings SET
							external_reference_no='$crn', operator_name='OLA', driver_name='$driver_name',
							driver_contact='$driver_number', taxi_type_name='$cab_type',
							taxi_reg_no = '$cab_number', taxi_model_name='$car_model', is_assign = 1,
							status_auth_taxivaxi = 3,
							status = 'Assigned', assign_date=now() where id='$booking_id'");

                    $sqlb = mysqli_query($this->db, "SELECT
							b.*,
							r.package_name,
							a.contact_name `tcs_name`, a.contact_no `tcs_no`
							from bookings `b`
							left join rates `r` on b.rate_id = r.id
							left join admins `a` on b.admin_id = a.id
							where b.id = '$booking_id' ");
                    $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                    // For sms to tcs
                    $booking_details['tcs_name'] = $resultb['tcs_name'];
                    $booking_details['tcs_no'] = $resultb['tcs_no'];

                    // Generete common varialble for email
                    // $pickup_datetime = date();
                    $booking_details['id'] = $resultb['id'];
                    $booking_details['reference_no'] = $resultb['reference_no'];
                    $booking_details['pickup_location'] = $resultb['pickup_location'];
                    $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];

                    if ($resultb['tour_type'] == '0') {
                        $booking_details['trip'] = 'Radio Taxi';
                    } elseif ($resultb['tour_type'] == '1') {
                        $booking_details['trip'] = 'Local Package';
                    } else {
                        $booking_details['trip'] = 'Outstation';
                    }

                    if ($resultb['tour_type'] == '0') {
                        $booking_details['package'] = 'Pick-Drop';
                    } elseif ($resultb['tour_type'] == '1') {
                        $booking_details['package'] = $resultb['package_name'];
                    } else {
                        $booking_details['package'] = $resultb['days'] . " Days";
                    }

                    $booking_details['taxi_model_name'] = $resultb['taxi_model_name'];
                    $booking_details['taxi_type_name'] = $resultb['taxi_type_name'];
                    $booking_details['taxi_reg_no'] = $resultb['taxi_reg_no'];
                    $booking_details['driver_name'] = $resultb['driver_name'];
                    $booking_details['driver_contact'] = $resultb['driver_contact'];

                    // Generate spoc details for email
                    $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,
							a.corporate_name
							from user_bookings `b`
							left join users `u` on b.user_id = u.id
							left join admins `a` on b.admin_id = a.id
							where b.booking_id = '$booking_id'");
                    $c = 1;
                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                        $booking_details['name'] = $resultt['user_name'];
                        $booking_details['email'] = $resultt['email'];
                        $booking_details['user_cid'] = $resultt['user_cid'];
                        $booking_details['user_contact'] = $resultt['user_contact'];
                        $booking_details['corporate_name'] = $resultt['corporate_name'];
                    }
                    $user_details = '';
                    $company_name = '';
                    for ($i = 1; $i <= 1; $i++) {
                        $e_id = $booking_details['user_cid'];
                        $n = $booking_details['name'];
                        $c = $booking_details['corporate_name'];
                        $company_name = $c;
                        $e = $booking_details['email'];
                        $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                    }

                    // Generate employee details for email
                    $sqlt = mysqli_query($this->db, "SELECT
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
                    $employee_details = '';
                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                        $e_id = $resultt['people_cid'];
                        $n = $resultt['people_name'];
                        $c = $resultt['people_contact'];
                        $e = $resultt['people_email'];
                        $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
                    }

                    // Communicate to all spocs
                    for ($i = 1; $i <= 1; $i++) {
                        $mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " - " . $company_name . " Booking Assigned", $mail_body,"",'cab@cotrav.co',"","","");
                    }

                    // Communicate to all employees
                    $sqlt = mysqli_query($this->db, "SELECT
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                        $mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);
                        $this->sendAsyncEmail("sendEmail",$resultt['people_email'], $booking_details['reference_no'] . " - " . $company_name . " Booking Assigned", $mail_body,"",'cab@cotrav.co',"","","");
                    }

                    // SMS to spoc
                    $m = "Dear " . $booking_details['name'] . ",\n\nFor your booking with id " . $booking_details['reference_no'] . ".\nDriver: " . $driver_name . " (" . $driver_number . ")\nTaxi: " . $car_model . " (" . $cab_number . ")\nCRN: " . $crn . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    sendESMS($booking_details['user_contact'], $m);
                    // sendESMS("9881102875", $m);
                    // SMS to all Employees
                    $sqlt = mysqli_query($this->db, "SELECT
							p.people_cid, p.people_name, p.people_email, p.people_contact
							from people_bookings `pb`
							left join people `p` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                        $n = $resultt['people_name'];

                        $m = "Dear " . $n . ",\n\nFor your booking with id " . $booking_details['reference_no'] . ".\nDriver: " . $driver_name . " (" . $driver_number . ")\nTaxi: " . $car_model . " (" . $cab_number . ")\nCRN: " . $crn . "\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                        sendESMS($resultt['people_contact'], $m);
                    }

                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => 'Booked Successfully with Ref No:CRN' . $crn . '!!'
                    );
                    $this->response($this->json($success), 200);
                } else {
                    $success = array(
                        'success' => "0",
                        "error" => $r['message']
                    );
                    $this->response($this->json($success), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    'error' => "No such Booking Found"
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

    private function olaCancelbook() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];

        try {
            $sql = mysqli_query($this->db, "select * from bookings where id='$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $crn = $result['external_reference_no'];
                $r = olaCancelBooking($crn);

                // Success
                if ($r['status'] == '1') {
                    mysqli_query($this->db, "UPDATE bookings SET
							operator_name='', driver_name='Cancelled',
							driver_contact='Cancelled', taxi_type_name='Cancelled',
							taxi_reg_no = 'Cancelled', taxi_model_name='Cancelled', is_assign = 0,
							status_auth_taxivaxi = 1,
							status = '' where id='$booking_id'");

                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $r['message']
                    );
                    $this->response($this->json($success), 200);
                } else {
                    $success = array(
                        'success' => "0",
                        "error" => $r['message']
                    );
                    $this->response($this->json($success), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    'error' => "No such Booking Found"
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

    public function getRadioEstimates() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);

        $pickup_location = $this->_request['pickup_location'];
        $drop_location = $this->_request['drop_location'];

        $latlng = getLatLong($pickup_location);
        $pickup_lat = floatval($latlng['lat']);
        $pickup_lng = floatval($latlng['long']);

        $latlng = getLatLong($drop_location);
        $drop_lat = floatval($latlng['lat']);
        $drop_lng = floatval($latlng['long']);

        $r = olaRadioEstimates($pickup_lat, $pickup_lng, $drop_lat, $drop_lng);
        return $r;
    }

    // --------------------------------------------------------------------------------//
    private function login() {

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

        try {
            // Input validations
            if (!empty($username) and!empty($password)) {
                //if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                $sql = mysqli_query($this->db, "SELECT a.*,al.id `admin_login_id`,al.name,al.contact,al.email `admin_email` from admins `a` inner join admin_logins `al` on a.id = al.admin_id where al.username = '$username' AND al.password = '$enc_pwd'");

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
                //} 
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username and Password"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function logout() {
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

    // Add Admin
    private function addCompany() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $corporate_name = $this->_request['corporate_name'];
        $corporate_code = $this->_request['corporate_code'];
        $contact_name = $this->_request['contact_name'];
        $contact_no = $this->_request['contact_no'];

        $email = $this->_request['email'];
        $username = $this->_request['username'];
        $password = md5($this->_request['password']);
        $billing_name = $this->_request['billing_name'];
        $billing_address_line1 = $this->_request['billing_address_line1'];

        $billing_address_line2 = $this->_request['billing_address_line2'];
        $billing_address_line3 = $this->_request['billing_address_line3'];
        $has_auth_level = $this->_request['has_auth_level'];
        $has_billing_spoc_auth_level = $this->_request['has_billing_spoc_auth_level'];

        $has_billing_admin_auth_level = $this->_request['has_billing_admin_auth_level'];
        $has_assessment_codes = $this->_request['has_assessment_codes'];
        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];

        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $gst_id = $this->_request['gst_id'];
        $default_rm_id = isset($this->_request['default_rm_id']) ? preg_replace('/[^0-9,]/', '', $this->_request['default_rm_id']) : '';
        if ($default_rm_id == '' && isset($this->_request['defult_rm_id'])) {
            $default_rm_id = preg_replace('/[^0-9,]/', '', $this->_request['defult_rm_id']);
        }
        
        if(empty($gst_id))
        $billing_state_id='07';
        else{
            $billing_state_id = substr($gst_id, 0, 2);  
        }

        try {
            // Add new group
            mysqli_query($this->db, "INSERT into admins
					(corporate_name,corporate_code,contact_name,contact_no,
						username, email,password,billing_name, billing_address_line1,
						billing_address_line2, billing_address_line3, has_auth_level, has_billing_spoc_auth_level,
						has_billing_admin_auth_level, has_assessment_codes, is_radio, is_local,
						is_outstation, is_bus, is_train, is_hotel, is_flight, gst_id, default_rm_id)
				VALUES ('$corporate_name','$corporate_code','$contact_name', '$contact_no',
				'$username','$email','$password','$billing_name', '$billing_address_line1',
				'$billing_address_line2','$billing_address_line3','$has_auth_level', '$has_billing_spoc_auth_level',
				'$has_billing_admin_auth_level','$has_assessment_codes','$is_radio', '$is_local',
				'$is_outstation', '$is_bus', '$is_train', '$is_hotel','$is_flight','$gst_id','$default_rm_id')");

            $admin_id = mysqli_insert_id($this->db);
            if ($admin_id) {
                mysqli_query($this->db, "INSERT INTO `admin_logins`(`admin_id`, `email`, `username`, `password`, `name`, `contact`) VALUES ($admin_id,'$email','$username','$password','$contact_name','$contact_no')");

                $admin_login_id = mysqli_insert_id($this->db);

                mysqli_query($this->db, "INSERT INTO billing_entities (admin_id,entity_name,address_1,address_2,address_3,contact_name,contact_no, contact_email, gst_id,billing_state_id) VALUES ('$admin_id','$billing_name','$billing_address_line1','$billing_address_line2','$billing_address_line3','$contact_name','$contact_no','$contact_email','$gst_id','$billing_state_id')");

                //Add Group and Group Authenticater
                mysqli_query($this->db, "INSERT into `groups` (admin_id,group_name,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id','$contact_name', '$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal')");
                $group_id = mysqli_insert_id($this->db);
                mysqli_query($this->db, "INSERT into group_authenticater (group_id, cid, name, contact_no, email, password, admin_id) VALUES ('$group_id','$contact_no','$contact_name','$contact_name','$email', '$password', '$admin_id')");
                $auth2_id = mysqli_insert_id($this->db);
                mysqli_query($this->db, "UPDATE `groups` SET authenticater_id ='$auth2_id' where id='$group_id'");
                
                //Add Subgroup and Subgroup Authenticater
                mysqli_query($this->db, "INSERT into subgroups (admin_id, group_id, subgroup_name, is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id', '$group_id', '$contact_name','$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal')");
                $subgroup_id = mysqli_insert_id($this->db);
                mysqli_query($this->db, "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, password, admin_id) VALUES ('$subgroup_id','$contact_no','$contact_name','$contact_name','$email', '$password', '$admin_id')");
                $auth1_id = mysqli_insert_id($this->db);
                mysqli_query($this->db, "UPDATE `subgroups` SET authenticater_id ='$auth1_id' where id='$subgroup_id'");
                //Add SPOC
                mysqli_query($this->db, "INSERT into users (admin_id, group_id, subgroup_id,user_cid,user_name,user_contact,email,"
                        . "username,password, status,is_radio,is_local,is_outstation, is_bus, is_train, "
                        . "is_hotel, is_flight) VALUES ('$admin_id', '$group_id', '$subgroup_id','$contact_no',"
                        . "'$contact_name', '$contact_no','$email', '$email', '$password', '1', "
                        . "'$is_radio', '$is_local','$is_outstation', '$is_bus', '$is_train', '$is_hotel', "
                        . "'$is_flight')");
                $spoc_id = mysqli_insert_id($this->db);
                
                //Add Employee
                mysqli_query($this->db, "INSERT INTO people 
                    (people_cid, people_name, people_contact, people_email, user_id, subgroup_id, group_id, admin_id, is_frro) 
                    VALUES 
                    ('$contact_no', '$contact_name', '$contact_no', '$email', '$spoc_id', '$subgroup_id', '$group_id', '$admin_id', 0)");
                        
                if ($admin_login_id) 
                {
                    // Send Email
                    /*
                     * $mail_body = sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email,
                     * $auth_password, $rlt['contact_no'], $rlt['email']);
                     * sendEmail($auth_email,"[".$company_name."] Registered as Approver Level 2",$mail_body);
                     */
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => "Company Created SuccessFully"
                    );
                    $this->response($this->json($success), 200);
                } else {
                    $this->sendErrorResponse(mysqli_error($this->db));
                }
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db)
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

    private function editCompanyDetails() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $admin_id = $this->_request['admin_id'];
        $corporate_name = $this->_request['corporate_name'];
        $corporate_code = $this->_request['corporate_code'];
        $contact_name = $this->_request['contact_name'];
        $contact_no = $this->_request['contact_no'];

        $email = $this->_request['email'];
        $billing_name = $this->_request['billing_name'];
        $billing_address_line1 = $this->_request['billing_address_line1'];

        $billing_address_line2 = $this->_request['billing_address_line2'];
        $billing_address_line3 = $this->_request['billing_address_line3'];
        $has_auth_level = $this->_request['has_auth_level'];
        $has_billing_spoc_auth_level = $this->_request['has_billing_spoc_auth_level'];

        $has_billing_admin_auth_level = $this->_request['has_billing_admin_auth_level'];
        $has_assessment_codes = $this->_request['has_assessment_codes'];
        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];

        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $gst_id = $this->_request['gst_id'];
        $defult_rm_id = isset($this->_request['defult_rm_id']) ? preg_replace('/[^0-9,]/', '', $this->_request['defult_rm_id']) : '';

        try {
            $sql = mysqli_query($this->db, "SELECT * from admins where (email = '$email' OR contact_no = '$contact_no') and id != '$admin_id'");
            if (mysqli_num_rows($sql) > 0) {
                $response = array(
                    'success' => "0",
                    'error' => 'Company with same contact no or email already exist!!!'
                );
                $this->response($this->json($response), 200);
            }
            mysqli_query($this->db, "UPDATE admins set corporate_name = '$corporate_name',corporate_code = '$corporate_code',contact_name = '$contact_name' ,contact_no = '$contact_no',email = '$email', billing_name = '$billing_name', billing_address_line1 = '$billing_address_line1', billing_address_line2 = '$billing_address_line2', billing_address_line3 = '$billing_address_line3', has_auth_level = '$has_auth_level', has_billing_spoc_auth_level = '$has_billing_spoc_auth_level', has_billing_admin_auth_level = '$has_billing_admin_auth_level', has_assessment_codes = '$has_assessment_codes', is_radio = '$is_radio', is_local = '$is_local', is_outstation = '$is_outstation', is_bus = '$is_bus', username = '$email',is_train = '$is_train', is_hotel = '$is_hotel', is_flight = '$is_flight', gst_id = '$gst_id',default_rm_id = '$defult_rm_id' WHERE id = '$admin_id'");

            if (!mysqli_error($this->db)) {
                // Send Email
                // $mail_body = sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email,
                // $auth_password, $rlt['contact_no'], $rlt['email']);
                // sendEmail($auth_email,"[".$company_name."] Registered as Approver Level 2",$mail_body);

                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => array(
                        'message' => "Details for $corporate_name Edited Successfully"
                    )
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db)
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

    // ----------------------------------Bookings-Company Admin------------------------------//
    private function getTaxiVaxiBusBookingReport() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $is_invoice = $this->_request['is_invoice'];
        $invoice_status = $this->_request['invoice_status'];
        $admin_id = $this->_request['admin_id'];
        /*
         * $subgroup_id = $this->_request['subgroup_id'];
         * $spoc_id = $this->_request['spoc_id'];
         */
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        /*
         * $response = array('success' => "0", 'error' => 'Data Taken');
         * $this->response($this->json($response),200);
         */

        try {
            $query = "SELECT b.reference_no as booking_id,b.operator_name,b.operator_contact,b.pickup_city,b.drop_city,b.booking_datetime,b.assessment_code,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.pickup_datetime_taxivaxi,b.time_range,b.bus_type_priority_1,bus_type_allocated,g.group_name,ga.name `approver2_name`,sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc from bus_bookings `b`
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join bus_invoice i on i.booking_id = b.id where 1";

            if ($from_date) {
                $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and now()";
            }
            if ($from_date && $to_date) {
                $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
            }
            if ($is_invoice) { // For invoice report
                $query .= " and b.is_invoice = 1";
            }
            $query .= " order by b.id asc";

            /*
             * $response = array('success' => "0", 'error' => $query);
             * $this->response($this->json($response),200);
             */

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $rlt2['Operator Name'] = $rlt['operator_name'];
                    $rlt2['Operator Contact'] = $rlt['operator_contact'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Pickup City'] = $rlt['pickup_city'];
                    $rlt2['Drop City'] = $rlt['drop_city'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    if ($rlt['pickup_datetime_taxivaxi']) {
                        $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                        $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                    } else {
                        $time_range = $rlt['time_range'];
                        $journey_datetime = explode("::", $time_range)[1];
                        $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                        $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                    }

                    /*
                     * switch($rlt['status_spoc'])
                     * {
                     * case '1':
                     * {
                     * $rlt2['SPOC Status'] = 'Active';
                     * break;
                     * }
                     * case '2':
                     * {
                     * $rlt2['SPOC Status'] = 'Cancelled';
                     * break;
                     * }
                     * }
                     *
                     * $rlt2['SPOC Cancel Date'] = "";
                     * $rlt2['SPOC Cancel Time'] = "";
                     *
                     * if($rlt['spoc_cancel_date'])
                     * {
                     * $rlt2['SPOC Cancel Date'] = explode(' ',$rlt['spoc_cancel_date'])[0];
                     * $rlt2['SPOC Cancel Time'] = explode(' ',$rlt['spoc_cancel_date'])[1];
                     * }
                     *
                     * switch($rlt['status_auth1'])
                     * {
                     * case '0':
                     * {
                     * $rlt2['Approver1 Status'] = 'No Action';
                     * break;
                     * }
                     * case '1':
                     * {
                     * $rlt2['Approver1 Status'] = 'Approved';
                     * break;
                     * }
                     * case '2':
                     * {
                     * $rlt2['Approver1 Status'] = 'Cancelled';
                     * break;
                     * }
                     * }
                     */

                    $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                    /*
                     * switch($rlt['status_auth2'])
                     * {
                     * case '0':
                     * {
                     * $rlt2['Approver2 Status'] = 'No Action';
                     * break;
                     * }
                     * case '1':
                     * {
                     * $rlt2['Approver2 Status'] = 'Approved';
                     * break;
                     * }
                     * case '2':
                     * {
                     * $rlt2['Approver2 Status'] = 'Cancelled';
                     * break;
                     * }
                     * }
                     */

                    $rlt2['Approver2 Name'] = $rlt['approver2_name'];

                    /*
                     * $rlt2['Approved Date'] = "";
                     * $rlt2['Approved Time'] = "";
                     * $rlt2['Reject Date'] = "";
                     * $rlt2['Reject Time'] = "";
                     *
                     * if($rlt['auth_accept_time'])
                     * {
                     * $rlt2['Approved Date'] = explode(' ',$rlt['auth_accept_time'])[0];
                     * $rlt2['Approved Time'] = explode(' ',$rlt['auth_accept_time'])[1];
                     * }
                     *
                     * if($rlt['auth_reject_time'])
                     * {
                     * $rlt2['Reject Date'] = explode(' ',$rlt['auth_reject_time'])[0];
                     * $rlt2['Reject Time'] = explode(' ',$rlt['auth_reject_time'])[1];
                     * }
                     *
                     * switch($rlt['status_auth_taxivaxi'])
                     * {
                     * case '0':
                     * {
                     * $rlt2['TaxiVaxi Status'] = 'No Action';
                     * break;
                     * }
                     * case '1':
                     * {
                     * $rlt2['TaxiVaxi Status'] = 'Accepted';
                     * break;
                     * }
                     * case '2':
                     * {
                     * $rlt2['TaxiVaxi Status'] = 'Cancelled';
                     * break;
                     * }
                     * case '3':
                     * {
                     * $rlt2['TaxiVaxi Status'] = 'Assigned';
                     * break;
                     * }
                     * }
                     */

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }

                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Bus Type Allocated'] = $rlt['bus_type_allocated'];
                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    /*
                     * if($rlt['is_auto_cleared_by_spoc'] == '1')
                     * $rlt2['Is Auto Approved'] = 'Yes';
                     * else
                     * $rlt2['Is Auto Approved'] = 'No';
                     */
                    array_push($result, $rlt2);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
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

    private function getTaxiVaxiTrainBookingReport() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $is_invoice = $this->_request['is_invoice'];
        $invoice_status = $this->_request['invoice_status'];
        $group_id = $this->_request['group_id'];
        $subgroup_id = $this->_request['subgroup_id'];
        $spoc_id = $this->_request['spoc_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date)
            $to_date = $to_date . " 23:59:59";

        try {
            $query = "SELECT
					b.reference_no as booking_id,b.from_city,b.to_city,b.quota,b.booking_datetime,b.assessment_code,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.pickup_datetime_taxivaxi,b.time_range,b.coach_type_priority_1,coach_type_allocated,g.group_name,ga.name `approver2_name`,
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc
					from train_bookings `b`
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join train_invoice i on i.booking_id = b.id
					where 1";
            if ($from_date) {
                $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and now()";
            }
            if ($from_date && $to_date) {
                $query .= " and b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
            }
            if ($is_invoice) {
                $query .= " and b.is_invoice = 1";
            }
            $query .= " order by b.id asc";
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Pickup City'] = $rlt['from_city'];
                    $rlt2['Drop City'] = $rlt['to_city'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    if ($rlt['pickup_datetime_taxivaxi']) {
                        $rlt2['Journey Date'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[0];
                        $rlt2['Journey Time'] = explode(' ', $rlt['pickup_datetime_taxivaxi'])[1];
                    } else {
                        $time_range = $rlt['time_range'];
                        $journey_datetime = explode("::", $time_range)[1];
                        $rlt2['Journey Date'] = explode(' ', $journey_datetime)[0];
                        $rlt2['Journey Time'] = explode(' ', $journey_datetime)[1];
                    }

                    /*
                     * switch($rlt['status_spoc'])
                     * {
                     * case '1':
                     * {
                     * $rlt2['SPOC Status'] = 'Active';
                     * break;
                     * }
                     * case '2':
                     * {
                     * $rlt2['SPOC Status'] = 'Cancelled';
                     * break;
                     * }
                     * }
                     *
                     * $rlt2['SPOC Cancel Date'] = "";
                     * $rlt2['SPOC Cancel Time'] = "";
                     *
                     * if($rlt['spoc_cancel_date'])
                     * {
                     * $rlt2['SPOC Cancel Date'] = explode(' ',$rlt['spoc_cancel_date'])[0];
                     * $rlt2['SPOC Cancel Time'] = explode(' ',$rlt['spoc_cancel_date'])[1];
                     * }
                     *
                     * switch($rlt['status_auth1'])
                     * {
                     * case '0':
                     * {
                     * $rlt2['Approver1 Status'] = 'No Action';
                     * break;
                     * }
                     * case '1':
                     * {
                     * $rlt2['Approver1 Status'] = 'Approved';
                     * break;
                     * }
                     * case '2':
                     * {
                     * $rlt2['Approver1 Status'] = 'Cancelled';
                     * break;
                     * }
                     * }
                     */

                    $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                    /*
                     * switch($rlt['status_auth2'])
                     * {
                     * case '0':
                     * {
                     * $rlt2['Approver2 Status'] = 'No Action';
                     * break;
                     * }
                     * case '1':
                     * {
                     * $rlt2['Approver2 Status'] = 'Approved';
                     * break;
                     * }
                     * case '2':
                     * {
                     * $rlt2['Approver2 Status'] = 'Cancelled';
                     * break;
                     * }
                     * }
                     */

                    $rlt2['Approver2 Name'] = $rlt['approver2_name'];

                    /*
                     * $rlt2['Approved Date'] = "";
                     * $rlt2['Approved Time'] = "";
                     * $rlt2['Reject Date'] = "";
                     * $rlt2['Reject Time'] = "";
                     *
                     * if($rlt['auth_accept_time'])
                     * {
                     * $rlt2['Approved Date'] = explode(' ',$rlt['auth_accept_time'])[0];
                     * $rlt2['Approved Time'] = explode(' ',$rlt['auth_accept_time'])[1];
                     * }
                     *
                     * if($rlt['auth_reject_time'])
                     * {
                     * $rlt2['Reject Date'] = explode(' ',$rlt['auth_reject_time'])[0];
                     * $rlt2['Reject Time'] = explode(' ',$rlt['auth_reject_time'])[1];
                     * }
                     *
                     * switch($rlt['status_auth_taxivaxi'])
                     * {
                     * case '0':
                     * {
                     * $rlt2['TaxiVaxi Status'] = 'No Action';
                     * break;
                     * }
                     * case '1':
                     * {
                     * $rlt2['TaxiVaxi Status'] = 'Accepted';
                     * break;
                     * }
                     * case '2':
                     * {
                     * $rlt2['TaxiVaxi Status'] = 'Cancelled';
                     * break;
                     * }
                     * case '3':
                     * {
                     * $rlt2['TaxiVaxi Status'] = 'Assigned';
                     * break;
                     * }
                     * }
                     */

                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }

                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $rlt2['Coach Type Allocated'] = $rlt['coach_type_allocated'];
                    $rlt2['Quota Used'] = $rlt['quota'];
                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    /*
                     * if($rlt['is_auto_cleared_by_spoc'] == '1')
                     * $rlt2['Is Auto Approved'] = 'Yes';
                     * else
                     * $rlt2['Is Auto Approved'] = 'No';
                     */
                    array_push($result, $rlt2);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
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

    private function getAllAuthoneInvoices() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        try {
            $sql = mysqli_query($this->db, "SELECT
					b.*,
					i.sub_total `bill_amount`,
					u.user_cid, u.user_name
					from bookings `b`
					left join user_bookings `ub` on ub.booking_id = b.id
					left join invoice `i` on b.invoice_id = i.id
					left join users `u` on ub.user_id = u.id
					left join subgroup_authenticater `sa` on b.subgroup_id = sa.subgroup_id
					where b.is_invoice = 1  and sa.id = '$auth_id'
					order by b.id desc");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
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

    private function getAllAuthtwoInvoices() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        try {
            $sql = mysqli_query($this->db, "SELECT
					b.*,
					i.sub_total `bill_amount`,
					u.user_cid, u.user_name
					from bookings `b`
					left join user_bookings `ub` on ub.booking_id = b.id
					left join invoice `i` on b.invoice_id = i.id
					INNER join users `u` on ub.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on g.authenticater_id = ga.id
					where b.is_invoice = 1  and ga.id = '$auth_id'
					order by b.id desc");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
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

    private function getAllAuthtwoBusInvoices() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $type_id = $this->_request['type'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					b.*, a.corporate_code,
					i.sub_total `bill_amount`, i.bill_id,
					u.user_cid, u.user_name
					from bus_bookings `b`
					left join bus_invoice `i` on b.invoice_id = i.id
					INNER join admins `a` on b.admin_id = a.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on g.authenticater_id = ga.id
					where ga.id = '$auth_id' and i.status = '$type_id'
					order by b.id desc;");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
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

    private function getAllTaxivaxiadminInvoices() {
        $token_id = $this->_request['access_token'];
        $type = intval($this->_request['type']);
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            $sql;
            if ($type != 3) { // This can be 3 or 7
                $sql = mysqli_query($this->db, "SELECT
						b.*,
						c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,i.spoc_accept_time,i.admin_accept_time,i.created `invoice_created`,i.is_auto_cleared_by_spoc, bill.bill_reference_no,
						u.user_cid, u.user_name,
						a.corporate_code, a.corporate_name
						from bookings `b`
						left join user_bookings `ub` on ub.booking_id = b.id
						left join invoice `i` on b.invoice_id = i.id
						left join users `u` on ub.user_id = u.id
						left join admins `a` on b.admin_id=a.id
						left join cities `c` on b.city_id = c.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join taxi_models `tm` on b.taxi_model_id = tm.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 and i.status = $type
						order by b.id desc");
            } else {
                $sql = mysqli_query($this->db, "SELECT
						b.*,
						c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,i.created `invoice_created`,bill.bill_reference_no,
						u.user_cid, u.user_name,
						a.corporate_code, a.corporate_name
						from bookings `b`
						left join user_bookings `ub` on ub.booking_id = b.id
						left join invoice `i` on b.invoice_id = i.id
						left join users `u` on ub.user_id = u.id
						left join admins `a` on b.admin_id=a.id
						left join cities `c` on b.city_id = c.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						left join taxi_models `tm` on b.taxi_model_id = tm.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 and (i.status =3 or i.status=7)
						order by b.id desc");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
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

    // ----------------------------------GROUPS------------------------------//
    // Get All Groups with Details
    private function getAllGroups() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT
					g.*,
					a.corporate_name, a.budget `admin_budget`, a.expense `admin_expense`,
					a.allocated `admin_allocated`, a.unallocated `admin_unallocated`,
					ga.name `group_auth_name`, ga.email `group_auth_email`, ga.cid `group_auth_cid` ,
					ga.contact_no `group_auth_contact`
					from `groups` `g`
					INNER join admins `a` on g.admin_id = a.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					where g.admin_id ='$admin_id'");

            $sql2 = mysqli_query($this->db, "select budget, unallocated from admins where id='$admin_id'");
            $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $temp = array(
                        'group_id' => $rlt['id'],
                        'admin_id' => $rlt['admin_id'],
                        'group_name' => $rlt['group_name'],
                        'zone_name' => $rlt['zone_name'],
                        'admin_name' => $rlt['admin_name'],
                        'budget' => $rlt['budget'],
                        'admin_budget' => $rlt['admin_budget'],
                        'expense' => $rlt['expense'],
                        'admin_expense' => $rlt['admin_expense'],
                        'allocated' => $rlt['allocated'],
                        'admin_allocated' => $rlt['admin_allocated'],
                        'unallocated' => $rlt['unallocated'],
                        'admin_unallocated' => $rlt['admin_unallocated'],
                        'is_radio' => $rlt['is_radio'],
                        'is_outstation' => $rlt['is_outstation'],
                        'group_auth_name' => $rlt['group_auth_name'],
                        'group_auth_email' => $rlt['group_auth_email'],
                        'group_auth_cid' => $rlt['group_auth_cid'],
                        'group_auth_contact' => $rlt['group_auth_contact']
                    );

                    array_push($result, $temp);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Groups' => $result
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                    'admin_unallocated' => $rlt2['unallocated']
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => 'No Result Found',
                    'id' => $admin_id,
                    'admin_budget' => $rlt2['budget'],
                    'admin_unallocated' => $rlt2['unallocated']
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

    // Add group
    private function addGroup() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $group_name = $this->_request['group_name'];
        $budget = $this->_request['budget'];
        $auth_cid = $this->_request['auth_cid'];
        $auth_name = $this->_request['auth_name'];
        $auth_contact = $this->_request['auth_contact'];
        $auth_email = $this->_request['auth_email'];
        $auth_password = $this->_request['auth_password'];
        $enc_pwd = md5($auth_password);

        $is_radio = 0;
        $is_local = 0;
        $is_outstation = 0;
        $is_bus = 0;
        $is_train = 0;
        $is_hotel = 0;
        $is_flight = 0;
        $is_meal = 0;

        if ($this->_request['is_radio'])
            $is_radio = $this->_request['is_radio'];
        if ($this->_request['is_local'])
            $is_local = $this->_request['is_local'];
        if ($this->_request['is_outstation'])
            $is_outstation = $this->_request['is_outstation'];
        if ($this->_request['is_bus'])
            $is_bus = $this->_request['is_bus'];
        if ($this->_request['is_train'])
            $is_train = $this->_request['is_train'];
        if ($this->_request['is_hotel'])
            $is_hotel = $this->_request['is_hotel'];
        if ($this->_request['is_flight'])
            $is_flight = $this->_request['is_flight'];
        if ($this->_request['is_meal'])
            $is_meal = $this->_request['is_meal'];

        try {
            $new_id = 0; //New Group ID
            // Add new group

            $sql = mysqli_query($this->db, "SELECT id from `groups` where group_name = '$group_name' and admin_id = '$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $new_id = $rlt['id'];
            } else {
                mysqli_query($this->db, "INSERT into `groups` (admin_id,group_name, zone_name, is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id','$group_name', '$group_name', '$is_radio', '$is_local', '$is_outstation', '$is_bus', '$is_train', '$is_hotel', '$is_flight', '$is_meal')");

                $new_id = mysqli_insert_id($this->db);

                if (mysqli_error($this->db)) {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }

            if ($new_id) {
                // Update admins allocated and unallocated field
                $sql = mysqli_query($this->db, "SELECT admins.contact_no, admins.email, admins.corporate_name,ssi.sender_id `sms_sender_id` from admins left join sms_sender_ids `ssi` on admins.sms_sender_id = ssi.id where admins.id = '$admin_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $company_name = $rlt['corporate_name'];

                $sms_sender_id = $rlt['sms_sender_id'];
                // Add new group Authenticator

                $sql = mysqli_query($this->db, "SELECT id from group_authenticater where email = '$auth_email' ");

                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_id = $rlt['id'];
                } else {
                    mysqli_query($this->db, "INSERT into group_authenticater (group_id, cid, name, contact_no, email, password, admin_id) VALUES ('$new_id','$auth_cid','$auth_name','$auth_contact','$auth_email', '$enc_pwd', '$admin_id')");
                    $group_id = mysqli_insert_id($this->db);

                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }

                // Update Groups auath_id
                $query = mysqli_query($this->db, "UPDATE `groups` SET authenticater_id='$group_id' WHERE id = $new_id");
                
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email, $auth_password, $rlt['contact_no'], $rlt['email']);
                    $this->sendAsyncEmail("sendEmail",$auth_email, $company_name . " | " . $group_name . " | Registered as Approver Level 2", $mail_body,"",'bookings@cotrav.co',"","","");
                    
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = sendCotravRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email, $auth_password, $rlt['contact_no'], $rlt['email']);
                    $this->sendAsyncEmail("sendEmail",$auth_email, $company_name . " | " . $group_name . " | Registered as Approver Level 2", $mail_body,"",'bookings@cotrav.co',"","","");
                }

                // Send Email
                

                $result = array('group_id' => $new_id, 'message' => 'Group ' . $group_name . ' Added Successfully');

                $success = array('success' => "1", 'error' => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    // View Group
    private function viewGroup() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $group_id = $this->_request['group_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					g.*,
					ga.name `auth_name`, ga.email `auth_email`, ga.cid `auth_cid`
					from `groups` `g`
					INNER join group_authenticater `ga` on g.authenticater_id  = ga.id
					where g.id = '$group_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Group' => $result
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
                    'error' => 'No such Group Found'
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

    // Edit Group
    private function editGroup() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $group_id = $this->_request['group_id'];
        $group_name = $this->_request['group_name'];
        $budget = $this->_request['budget'];
        $auth_cid = $this->_request['auth_cid'];
        $auth_name = $this->_request['auth_name'];
        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];
        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $is_meal = $this->_request['is_meal'];

        try {
            // Get old value of groups budget
            $sql2 = mysqli_query($this->db, "SELECT budget from groups where id = '$group_id' ");
            $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
            $old_budget = floatval($rlt2['budget']);
            $diff = floatval($budget) - floatval($old_budget);

            $query = mysqli_query($this->db, "UPDATE `groups` SET group_name='$group_name', budget='$budget', is_radio = '$is_radio', is_local = '$is_local', is_outstation = '$is_outstation', is_bus='$is_bus', is_train = '$is_train', is_hotel = '$is_hotel', is_flight = '$is_flight', is_meal = '$is_meal' WHERE id = $group_id");
            /* $query2 = mysqli_query($this->db,"UPDATE group_authenticater SET name='$auth_name', cid='$auth_cid' WHERE id = (SELECT authenticater_id from groups where id = '$group_id')"); */
            if ($query) {
                $result = array(
                    'user_id' => $user_id,
                    'message' => 'Group Updated Successfully'
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
                );

                // Update admins allocated and unallocated field
                $sql = mysqli_query($this->db, "SELECT allocated, unallocated from admins where id = '$admin_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                if ($dff >= 0) {
                    $admin_new_allocated = floatval($rlt['allocated']) + floatval($diff);
                    $admin_new_unallocated = floatval($rlt['unallocated']) - floatval($diff);
                } else {
                    $admin_new_allocated = floatval($rlt['allocated']) - floatval($diff);
                    $admin_new_unallocated = floatval($rlt['unallocated']) + floatval($budget);
                }

                mysqli_query($this->db, "UPDATE admins SET allocated = '$admin_new_allocated', unallocated = '$admin_new_unallocated' where id = '$admin_id'");

                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => 'Could not edit!!'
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

    // Delete Group
    private function deleteGroup() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $group_id = $this->_request['group_id'];

        try {
            // Get groups budget
            $sql = mysqli_query($this->db, "SELECT budget from `groups` where id = '$group_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $group_budget = floatval($rlt['budget']);

            $query = mysqli_query($this->db, "DELETE FROM `groups` WHERE id = $group_id");

            // get admins current allocated and inallocated
            $sql = mysqli_query($this->db, "SELECT allocated, unallocated from admins where id = '$admin_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $admin_allocated = floatval($rlt['allocated']) - $group_budget;
            $admin_unallocated = floatval($rlt['unallocated']) + $group_budget;

            // update admins allocated and unallocated
            $query = mysqli_query($this->db, "UPDATE admins SET allocated = '$admin_allocated', unallocated = '$admin_unallocated' where id = '$admin_id'");
            if ($query) {
                $result = array(
                    'group_id' => $group_id,
                    'message' => 'Group Deleted Successfully'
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
                    'error' => mysqli_error($this->db)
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

    // ----------------------------------SUB-GROUPS------------------------------//
    // Get All Subgroups with Details
    private function getAllSubgroups() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT
					sg.*,
					a.corporate_name, a.budget `admin_budget`, a.expense `admin_expense`,
					a.allocated `admin_allocated`, a.unallocated `admin_unallocated`,
					g.group_name, g.budget `group_budget`, g.expense `group_expense`,
					g.allocated `group_allocated`, g.unallocated `group_unallocated`,
					g.is_radio `group_is_radio`, g.is_outstation `group_is_outstation`, g.is_bus `group_is_bus`,
					sga.name `subgroup_auth_name`, sga.email `subgroup_auth_email`, sga.cid `subgroup_auth_cid`,
					sga.contact_no `subgroup_auth_contact`
					from subgroups `sg`
					left join `groups` `g` on sg.group_id = g.id
					left join admins `a` on sg.admin_id = a.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					where g.admin_id ='$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $temp = array(
                        'subgroup_id' => $rlt['id'],
                        'group_id' => $rlt['group_id'],
                        'admin_id' => $rlt['admin_id'],
                        'subgroup_name' => $rlt['subgroup_name'],
                        'group_name' => $rlt['group_name'],
                        'admin_name' => $rlt['corporate_name'],
                        'budget' => $rlt['budget'],
                        'group_budget' => $rlt['group_budget'],
                        'admin_budget' => $rlt['admin_budget'],
                        'expense' => $rlt['expense'],
                        'group_expense' => $rlt['group_expense'],
                        'admin_expense' => $rlt['admin_expense'],
                        'allocated' => $rlt['allocated'],
                        'group_allocated' => $rlt['group_allocated'],
                        'admin_allocated' => $rlt['admin_allocated'],
                        'unallocated' => $rlt['unallocated'],
                        'group_unallocated' => $rlt['group_unallocated'],
                        'admin_unallocated' => $rlt['admin_unallocated'],
                        'is_radio' => $rlt['is_radio'],
                        'group_is_radio' => $rlt['group_is_radio'],
                        'is_outstation' => $rlt['is_outstation'],
                        'group_is_outstation' => $rlt['group_is_outstation'],
                        'subgroup_auth_name' => $rlt['subgroup_auth_name'],
                        'subgroup_auth_email' => $rlt['subgroup_auth_email'],
                        'subgroup_auth_cid' => $rlt['subgroup_auth_cid'],
                        'subgroup_auth_contact' => $rlt['subgroup_auth_contact']
                    );

                    array_push($result, $temp);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Subgroups' => $result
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

    // Add subgroup
    private function addSubgroup() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $group_id = $this->_request['group_id'];
        $subgroup_name = $this->_request['subgroup_name'];
        $budget = $this->_request['budget'];

        $auth_cid = $this->_request['auth_cid'];
        $auth_name = $this->_request['auth_name'];
        $auth_contact = $this->_request['auth_contact'];
        $auth_email = $this->_request['auth_email'];
        $auth_password = $this->_request['auth_password'];
        $enc_pwd = md5($auth_password);

        $is_radio = 0;
        $is_local = 0;
        $is_outstation = 0;
        $is_bus = 0;
        $is_train = 0;
        $is_hotel = 0;
        $is_flight = 0;
        $is_meal = 0;

        if ($this->_request['is_radio'])
            $is_radio = $this->_request['is_radio'];
        if ($this->_request['is_local'])
            $is_local = $this->_request['is_local'];
        if ($this->_request['is_outstation'])
            $is_outstation = $this->_request['is_outstation'];
        if ($this->_request['is_bus'])
            $is_bus = $this->_request['is_bus'];
        if ($this->_request['is_train'])
            $is_train = $this->_request['is_train'];
        if ($this->_request['is_hotel'])
            $is_hotel = $this->_request['is_hotel'];
        if ($this->_request['is_flight'])
            $is_flight = $this->_request['is_flight'];
        if ($this->_request['is_meal'])
            $is_meal = $this->_request['is_meal'];

        try {
            $new_id = 0; //New Subgorup ID
            // Add new group

            $sql = mysqli_query($this->db, "SELECT id from subgroups where subgroup_name = '$subgroup_name' and admin_id = '$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $new_id = $rlt['id'];
            } else {
                mysqli_query($this->db, "INSERT into subgroups (admin_id,group_id,subgroup_name, is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id','$group_id','$subgroup_name', '$is_radio', '$is_local','$is_outstation', '$is_bus', '$is_train', '$is_hotel', '$is_flight', '$is_meal')");

                $new_id = mysqli_insert_id($this->db);
            }

            if ($new_id) {

                $result = array(
                    'subgroup_id' => $new_id,
                    'message' => 'Sub-group Added Successfully'
                );

                // Update groups allocated and unallocated field
                /* $sql = mysqli_query($this->db, "SELECT g.allocated, g.unallocated, a.corporate_name from groups `g` left join admins `a` on g.admin_id=a.id where g.id = '$group_id' ");
                  $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                  $group_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                  $group_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                  $company_name = $rlt['corporate_name'];
                  mysqli_query($this->db, "UPDATE groups SET allocated = '$group_new_allocated', unallocated = '$group_new_unallocated' where id = '$group_id'"); */

                // Add new group Authenticator
                $sql = mysqli_query($this->db, "SELECT id from subgroup_authenticater where email = '$auth_email' ");

                if (mysqli_num_rows($sql) > 0) {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $subgroup_id = $rlt['id'];
                } else {
                    mysqli_query($this->db, "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, password, admin_id) VALUES ('$new_id','$auth_cid','$auth_name','$auth_contact','$auth_email', '$enc_pwd', '$admin_id')");
                    $subgroup_id = mysqli_insert_id($this->db);
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }
                // Update Groups auath_id
                $query = mysqli_query($this->db, "UPDATE subgroups SET authenticater_id='$subgroup_id' WHERE id = $new_id");

                // Send Email to Auth 1
                $sql = mysqli_query($this->db, "SELECT admins.*,ssi.sender_id `sms_sender_id` from admins left join sms_sender_ids `ssi` on admins.sms_sender_id = ssi.id where admins.id = '$admin_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $sms_sender_id = $rlt['sms_sender_id'];
                $company_name = $rlt['corporate_name'];
                
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = sendRegistrationEmailToAuthenticator1($auth_name, $subgroup_name, $auth_email, $auth_password, $rlt['contact_no'], $rlt['email']);
                     $this->sendAsyncEmail("sendEmail",$auth_email, $company_name . " | " . $subgroup_name . " | Registered as Approver Level 1", $mail_body,"",'bookings@cotrav.co',"","","");
                    
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = sendCotravRegistrationEmailToAuthenticator1($auth_name, $subgroup_name, $auth_email, $auth_password, $rlt['contact_no'], $rlt['email']);
                     $this->sendAsyncEmail("sendCotravEmail",$auth_email, $company_name . " | " . $subgroup_name . " | Registered as Approver Level 1", $mail_body,"",'bookings@cotrav.co',"","","");
                }
                

                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage() . " " . $e->getLine()
            );
            $this->response($this->json($response), 200);
        }
    }

    // View Subgroup
    private function viewSubgroup() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $subgroup_id = $this->_request['subgroup_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					sg.*,
					g.is_radio `group_is_radio`, g.is_local `group_is_local`, g.is_outstation `group_is_outstation`, g.is_bus `group_is_bus`, g.is_train `group_is_train`, g.is_hotel `group_is_hotel`, g.is_flight `group_is_flight`, g.is_meal `group_is_meal`, g.unallocated `group_unallocated`,
					sga.name `auth_name`, sga.email `auth_email`, sga.cid `auth_cid`
					from subgroups `sg`
					left join `groups` `g` on sg.group_id = g.id
					left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
					where sg.id = '$subgroup_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Subgroup' => $result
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
                    'error' => 'No such Subgroup Found'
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

    // Edit Subgroup
    private function editSubgroup() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $subgroup_id = $this->_request['subgroup_id'];
        $group_id = $this->_request['group_id'];
        $subgroup_name = $this->_request['subgroup_name'];
        $budget = $this->_request['budget'];
        $auth_cid = $this->_request['auth_cid'];
        $auth_name = $this->_request['auth_name'];
        $is_radio = $this->_request['is_radio'];
        $is_local = $this->_request['is_local'];
        $is_outstation = $this->_request['is_outstation'];
        $is_bus = $this->_request['is_bus'];
        $is_train = $this->_request['is_train'];
        $is_hotel = $this->_request['is_hotel'];
        $is_flight = $this->_request['is_flight'];
        $is_meal = $this->_request['is_meal'];

        try {
            // Get old value of subgroup budget and old value of subgroup groupid
            $sql2 = mysqli_query($this->db, "SELECT budget, group_id from subgroups where id = '$subgroup_id' ");
            $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
            $old_budget = floatval($rlt2['budget']);
            $old_group_id = $rlt2['group_id'];
            $diff = floatval($budget) - floatval($old_budget);

            $query = mysqli_query($this->db, "UPDATE subgroups SET group_id = '$group_id',  subgroup_name='$subgroup_name', budget='$budget', is_radio = '$is_radio', is_local = '$is_local', is_outstation = '$is_outstation', is_bus = '$is_bus', is_train = '$is_train', is_hotel = '$is_hotel', is_flight = '$is_flight', is_meal = '$is_meal' WHERE id = '$subgroup_id'");
            /* $query2 = mysqli_query($this->db,"UPDATE subgroup_authenticater SET name='$auth_name' WHERE id = (SELECT authenticater_id from subgroups where id = '$subgroup_id')"); */
            if ($query) {
                $result = array(
                    'subgroup_id' => $subgroup_id,
                    'message' => 'Subgroup Updated Successfully'
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
                );

                // Update groups allocated and unallocated field
                $sql = mysqli_query($this->db, "SELECT allocated, unallocated from `groups` where id = '$group_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                if ($old_group_id == $group_id) {
                    if ($dff >= 0) {
                        $group_new_allocated = floatval($rlt['allocated']) + floatval($diff);
                        $group_new_unallocated = floatval($rlt['unallocated']) - floatval($diff);
                    } else {
                        $group_new_allocated = floatval($rlt['allocated']) - floatval($diff);
                        $group_new_unallocated = floatval($rlt['unallocated']) + floatval($budget);
                    }
                    mysqli_query($this->db, "UPDATE `groups` SET allocated = '$group_new_allocated', unallocated = '$group_new_unallocated' where id = '$group_id'");
                } else {
                    $sql3 = mysqli_query($this->db, "SELECT allocated, unallocated from `groups` where id = '$old_group_id' ");
                    $rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);

                    $new_group_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                    $new_group_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                    mysqli_query($this->db, "UPDATE `groups` SET allocated = '$new_group_new_allocated', unallocated = '$new_group_new_unallocated' where id = '$group_id'");

                    $old_group_new_allocated = floatval($rlt3['allocated']) - floatval($old_budget);
                    $old_group_new_unallocated = floatval($rlt3['unallocated']) + floatval($old_budget);
                    mysqli_query($this->db, "UPDATE `groups` SET allocated = '$old_group_new_allocated', unallocated = '$old_group_new_unallocated' where id = '$old_group_id'");
                }

                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => 'Could not edit!!'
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

    // Delete Subgroup
    private function deleteSubgroup() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $subgroup_id = $this->_request['subgroup_id'];

        try {
            // Get subgroups budget
            $sql = mysqli_query($this->db, "SELECT budget, group_id from subgroups where id = '$subgroup_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $subgroup_budget = floatval($rlt['budget']);
            $group_id = $rlt['group_id'];

            $query = mysqli_query($this->db, "DELETE FROM subgroups WHERE id = $subgroup_id");

            // get groups current allocated and inallocated
            $sql = mysqli_query($this->db, "SELECT allocated, unallocated from `groups` where id = '$group_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $group_allocated = floatval($rlt['allocated']) - $subgroup_budget;
            $group_unallocated = floatval($rlt['unallocated']) + $subgroup_budget;

            // update groups allocated and unallocated
            $query = mysqli_query($this->db, "UPDATE `groups` SET allocated = '$group_allocated', unallocated = '$group_unallocated' where id = '$group_id'");
            if ($query) {
                $result = array(
                    'group_id' => $group_id,
                    'message' => 'Sub-group Deleted Successfully'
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
                    'error' => mysqli_error($this->db)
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

    // ----------------------------------Spocs -Dashboard------------------------------//
    // Get All Spocs with Details
    private function getAllSpocs() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $is_download = $this->_request['is_download'];
        $only_active = $this->_request['only_active'];

        if (!$user_type || $user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        } else if ($user_type == 'cauthone') {
            $admin_id = $this->checkAuthoneGetAdmin($token_id);
        } else {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $this->_request['admin_id'];
        }

        try {
            $query = "SELECT u.*, sg.subgroup_name, sg.budget `subgroup_budget`, sg.expense `subgroup_expense`, 
            sg.allocated `subgroup_allocated`, sg.unallocated `subgroup_unallocated`, sg.is_radio `subgroup_is_radio`, 
            sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, g.group_name, p.people_name
			from users `u` 
            left join people `p` on u.user_cid = p.people_cid
            left join subgroups `sg` on u.subgroup_id = sg.id 
            left join `groups` `g` on sg.group_id = g.id 
            left join admins `a` on u.admin_id = a.id WHERE 1";

            if ($admin_id)
                $query .= " AND u.admin_id = '$admin_id'";
            if ($only_active == 'yes')
                $query .= " AND u.status = 1";
            
            $query .= " group by u.id ORDER BY u.user_name";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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
                $result = array(
                    'access_token' => $token_id,
                    'Employees' => $result
                );
                $success = array('success' => "1","error" => "","response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0",'error' => 'No Result Found','id' => $admin_id);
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
    
    private function getAllUsers() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $booking_id = $this->_request['booking_id'];
        $service = $this->_request['service'];
        // $service = 'taxi';
        
        try {
            $admin_id = 0;
            if($service === 'taxi'){
                $query = "SELECT b.admin_id from bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }else if($service === 'bus'){
                $query = "SELECT b.admin_id from bus_bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }else if($service === 'flight'){
                $query = "SELECT b.admin_id from flight_bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }else if($service === 'hotel'){
                $query = "SELECT b.admin_id from hotel_bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }else if($service === 'train'){
                $query = "SELECT b.admin_id from train_bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }
            
            
            $query = "SELECT u.*, sg.subgroup_name, sg.budget `subgroup_budget`, sg.expense `subgroup_expense`, 
            sg.allocated `subgroup_allocated`, sg.unallocated `subgroup_unallocated`, sg.is_radio `subgroup_is_radio`, 
            sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, g.group_name, p.people_name
			from users `u` 
            left join people `p` on u.user_cid = p.people_cid
            left join subgroups `sg` on u.subgroup_id = sg.id 
            left join `groups` `g` on sg.group_id = g.id 
            left join admins `a` on u.admin_id = a.id WHERE 1 AND u.status = 1";
            
            if($admin_id)
                $query .= " AND u.admin_id = '$admin_id'";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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
                    
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Employees' => $result
                );
                $success = array('success' => "1","error" => "","response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0",'error' => 'No Result Found','id' => $admin_id);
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

    // Add Spoc
    private function addSpoc() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'cauthone') {
            $admin_id = $this->checkAuthoneGetAdmin($token_id);
        } else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }

        $is_bus = 0;
        $is_flight = 0;
        $is_hotel = 0;
        $is_local = 0;
        $is_meal = 0;
        $is_outstation = 0;
        $is_radio = 0;
        $is_train = 0;
        $is_frro = 0;
        $has_single_employee = 0;

        if ($this->_request['has_single_employee'])
            $has_single_employee = $this->_request['has_single_employee'];
        $user_cid = $this->_request['user_cid'];
        $user_name = $this->_request['user_name'];
        $user_contact = $this->_request['user_contact'];
        $email = $this->_request['email'];
        $username = $this->_request['username'];
        $subgroup_id = $this->_request['subgroup_id'];
        $gender = $this->_request['gender'];
        $status = $this->_request['status'];
        if ($this->_request['is_radio'])
            $is_radio = $this->_request['is_radio'];
        if ($this->_request['is_local'])
            $is_local = $this->_request['is_local'];
        if ($this->_request['is_outstation'])
            $is_outstation = $this->_request['is_outstation'];
        if ($this->_request['is_bus'])
            $is_bus = $this->_request['is_bus'];
        if ($this->_request['is_train'])
            $is_train = $this->_request['is_train'];
        if ($this->_request['is_hotel'])
            $is_hotel = $this->_request['is_hotel'];
        if ($this->_request['is_flight'])
            $is_flight = $this->_request['is_flight'];
        if ($this->_request['is_meal'])
            $is_meal = $this->_request['is_meal'];
        if ($this->_request['is_frro'])
            $is_frro = $this->_request['is_frro'];


        $acquired_spoc_id = $this->_request['acquired_spoc_id'];

        $password = $this->randomPassword();
        $enc_pwd = md5($password);

        try {
            /*
             * if($has_single_employee == '0')
             * {
             * $sql_spoc_exist = mysqli_query($this->db, "SELECT id from users where subgroup_id = '$subgroup_id' and status = 1");
             * if(mysqli_num_rows($sql_spoc_exist) > 0)
             * {
             * $response = array('success' => "0", 'error' => 'SPOC for the selected region already exist');
             * $this->response($this->json($response),200);
             * }
             * }
             */

            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level from admins where id = '$admin_id' ");
            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
            $has_auth_level = intval($rlt_auth_check['has_auth_level']);
            if ($has_auth_level == '1') {
                // Add new group
                mysqli_query($this->db, "INSERT into users (admin_id,subgroup_id,user_cid,user_name,user_contact,email,username,password,status,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal, is_frro, has_single_employee) VALUES ('$admin_id','$subgroup_id','$user_cid','$user_name', '$user_contact','$email', '$username', '$enc_pwd', '$status', '$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal', '$is_frro', '$has_single_employee')");

                $new_id = mysqli_insert_id($this->db);
                if ($new_id) {
                    // Get group_id from subgroup_id
                    $sql = mysqli_query($this->db, "SELECT s.group_id, a.corporate_name from subgroups `s` left join admins `a` on s.admin_id=a.id where s.id = '$subgroup_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_id = intval($rlt['group_id']);
                    $company_name = $rlt['corporate_name'];
                    // Update group_id for new employee
                    mysqli_query($this->db, "UPDATE users SET group_id = '$group_id' where id = '$new_id'");

                    mysqli_query($this->db, "INSERT INTO people (people_cid, people_name, people_contact, people_email, user_id, subgroup_id, group_id, admin_id, is_frro, gender) VALUES ('$user_cid','$user_name','$user_contact', '$email','$new_id', '$subgroup_id', '$group_id', '$admin_id', '$is_frro', '$gender') ");

                    // Get all the employees of acquired spoc and update employees details with new group, subgroup and spoc ids
                    $sql_people = mysqli_query($this->db, "SELECT * from people where user_id = '$acquired_spoc_id'");
                    while ($rlt_people = mysqli_fetch_array($sql_people, MYSQLI_ASSOC)) {
                        $p_id = $rlt_people['id'];
                        mysqli_query($this->db, "UPDATE people SET group_id='$group_id', subgroup_id='$subgroup_id',
								user_id='$new_id' WHERE id='$p_id' ");
                    }

                    // Update the status of acquired spoc as 2(i.e., Employees acquired)
                    mysqli_query($this->db, "UPDATE users SET status='2' where id='$acquired_spoc_id'");

                    $result = array(
                        'employee_id' => $new_id,
                        'message' => 'Employee Added Successfully'
                    );

                    // Update subgroups allocated and unallocated field
                    /* $sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
                      $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                      $subgroup_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                      $subgroup_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                      mysqli_query($this->db, "UPDATE subgroups SET allocated = '$subgroup_new_allocated', unallocated = '$subgroup_new_unallocated' where id = '$subgroup_id'"); */

                    $sql = mysqli_query($this->db, "SELECT sga.email from subgroups `sg` INNER JOIN subgroup_authenticater `sga` ON sg.authenticater_id = sga.id where sg.id = '$subgroup_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $approver_email = $rlt['email'];

                    // Send Email to User
                    $user_manual_path = "https://cotrav.co/manual/";
                    $sql = mysqli_query($this->db, "SELECT admins.*,ssi.sender_id `sms_sender_id` from admins left join sms_sender_ids `ssi` on admins.sms_sender_id = ssi.id where admins.id = '$admin_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $sms_sender_id = $rlt['sms_sender_id'];
                    
                    if($sms_sender_id == 'TXIVXI'){
                        $mail_body = sendRegistrationEmailToAuthenticatorSpoc($user_name, $username, $password, $rlt['contact_no'], $rlt['email'], $is_frro);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = sendCotravRegistrationEmailToAuthenticatorSpoc($user_name, $username, $password, $rlt['contact_no'], $rlt['email'], $is_frro);
                    }
                    
                    if($sms_sender_id == 'TXIVXI'){
                        if ($has_single_employee == 1) {
                            if ($is_frro == '1') {
                                $this->sendAsyncEmail("sendEmail",$approver_email, $company_name . " | Registered as User", $mail_body,"",'bookings@cotrav.co',"","",$user_manual_path);
                            } 
                            else
                            {
                                $this->sendAsyncEmail("sendEmail",$email, $company_name . " | Registered as User", $mail_body,"",'bookings@cotrav.co',"","","");
                            }
                        } else
                            $this->sendAsyncEmail("sendEmail",$email, $company_name . " | " . $user_name . " | Registered as Spoc", $mail_body,"",'bookings@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        if ($has_single_employee == 1) {
                            if ($is_frro == '1') {
                                $this->sendAsyncEmail("sendCotravEmail",$approver_email, $company_name . " | Registered as User", $mail_body,"",'bookings@cotrav.co',"","",$user_manual_path);
                            } 
                            else
                            {
                                $this->sendAsyncEmail("sendCotravEmail",$email, $company_name . " | Registered as User", $mail_body,"",'bookings@cotrav.co',"","","");
                            }
                        } else
                            $this->sendAsyncEmail("sendCotravEmail",$email, $company_name . " | " . $user_name . " | Registered as Spoc", $mail_body,"",'bookings@cotrav.co',"","","");
                    }

                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }
            } 
            else {
                // Add Group
                mysqli_query($this->db, "INSERT into `groups` (admin_id,group_name,budget,unallocated,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id','$user_name','0', '0', '$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal')");

                $new_id = mysqli_insert_id($this->db);
                if ($new_id) {
                    $result = array(
                        'group_id' => $new_id,
                        'message' => 'Group Added Successfully'
                    );
                    $budget = 0;
                    // Update admins allocated and unallocated field
                    $sql = mysqli_query($this->db, "SELECT contact_no, email, allocated, unallocated, corporate_name from admins where id = '$admin_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $admin_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                    $admin_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                    $company_name = $rlt['corporate_name'];
                    mysqli_query($this->db, "UPDATE admins SET allocated = '$admin_new_allocated', unallocated = '$admin_new_unallocated' where id = '$admin_id'");

                    // Add new group Authenticator
                    $sql = mysqli_query($this->db, "SELECT id from group_authenticater where email = '$email' ");

                    if (mysqli_num_rows($sql) > 0) {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $group_id = $rlt['id'];
                    } else {
                        mysqli_query($this->db, "INSERT into group_authenticater (group_id, cid, name, contact_no, email, password, admin_id) VALUES ('$new_id','$user_cid','$user_name','$user_contact','$email', '$enc_pwd', '$admin_id')");
                        $group_id = mysqli_insert_id($this->db);
                    }

                    // Update Groups auath_id
                    $query = mysqli_query($this->db, "UPDATE `groups` SET authenticater_id='$group_id' WHERE id = $new_id");

                    // Send Email
                    // $mail_body = sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email,
                    // $auth_password, $rlt['contact_no'], $rlt['email']);
                    // sendEmail($auth_email,"[".$company_name."] Registered as Approver Level 2",$mail_body);
                    // $success = array('success' => "1", "error" => "","response"=>$result);
                    // $this->response($this->json($success), 200);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }

                // ADD Subgroup
                $group_id = $new_id;
                mysqli_query($this->db, "INSERT into subgroups (admin_id,group_id,subgroup_name,budget,unallocated,is_radio,is_local,is_outstation, is_bus) VALUES ('$admin_id','$group_id','$user_name','0', '0', '$is_radio', '$is_local','$is_outstation', '$is_bus')");
                $new_id = mysqli_insert_id($this->db);
                if ($new_id) {
                    $budget = 0;
                    $result = array(
                        'subgroup_id' => $new_id,
                        'message' => 'Sub-group Added Successfully'
                    );

                    // Update groups allocated and unallocated field
                    $sql = mysqli_query($this->db, "SELECT g.allocated, g.unallocated, a.corporate_name from groups `g` left join admins `a` on g.admin_id=a.id where g.id = '$group_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                    $group_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                    $company_name = $rlt['corporate_name'];
                    mysqli_query($this->db, "UPDATE `groups` SET allocated = '$group_new_allocated', unallocated = '$group_new_unallocated' where id = '$group_id'");

                    // Add new group Authenticator
                    $sql = mysqli_query($this->db, "SELECT id from subgroup_authenticater where email = '$email' ");

                    if (mysqli_num_rows($sql) > 0) {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $subgroup_id = $rlt['id'];
                    } else {
                        mysqli_query($this->db, "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, password, admin_id) VALUES ('$new_id','$user_cid','$user_name','$user_contact','$email', '$enc_pwd', '$admin_id')");
                        $subgroup_id = mysqli_insert_id($this->db);
                    }
                    // Update Groups auath_id
                    $query = mysqli_query($this->db, "UPDATE subgroups SET authenticater_id='$subgroup_id' WHERE id = $new_id");

                    // Send Email to Auth 1
                    // $sql = mysqli_query($this->db, "SELECT * from admins where id = '$admin_id' ");
                    // $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    // $mail_body = sendRegistrationEmailToAuthenticator1($auth_name, $subgroup_name, $auth_email,
                    // $auth_password, $rlt['contact_no'], $rlt['email']);
                    // sendEmail($auth_email,"[".$company_name."] Registered as Approver Level 1",$mail_body);
                    // $success = array('success' => "1", "error" => "","response"=>$result);
                    // $this->response($this->json($success), 200);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }

                // Add Spoc
                $subgroup_id = $new_id;
                mysqli_query($this->db, "INSERT into users (admin_id,subgroup_id,user_cid,user_name,user_contact,email,username,password,budget,status,is_radio,is_local,is_outstation, is_bus) VALUES ('$admin_id','$subgroup_id','$user_cid','$user_name', '$user_contact','$email', '$username', '$enc_pwd',0, '$status', '$is_radio', '$is_local','$is_outstation', '$is_bus')");

                $new_id = mysqli_insert_id($this->db);
                if ($new_id) {
                    $budget = 0;
                    // Get group_id from subgroup_id
                    $sql = mysqli_query($this->db, "SELECT s.group_id, a.corporate_name from subgroups `s` left join admins `a` on s.admin_id=a.id where s.id = '$subgroup_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_id = intval($rlt['group_id']);
                    $company_name = $rlt['corporate_name'];
                    // Update group_id for new employee
                    mysqli_query($this->db, "UPDATE users SET group_id = '$group_id' where id = '$new_id'");

                    $result = array(
                        'employee_id' => $new_id,
                        'message' => 'Employee Added Successfully'
                    );

                    // Update subgroups allocated and unallocated field
                    $sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $subgroup_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                    $subgroup_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                    mysqli_query($this->db, "UPDATE subgroups SET allocated = '$subgroup_new_allocated', unallocated = '$subgroup_new_unallocated' where id = '$subgroup_id'");

                    // Send Email to Auth 1
                    $sql = mysqli_query($this->db, "SELECT admins.*,ssi.sender_id `sms_sender_id` from admins left join sms_sender_ids `ssi` on admins.sms_sender_id = ssi.id where admins.id = '$admin_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $sms_sender_id = $rlt['sms_sender_id'];
                    
                    if($sms_sender_id == 'TXIVXI'){
                        $mail_body = sendRegistrationEmailToAuthenticatorSpoc($user_name, $username, $password, $rlt['contact_no'], $rlt['email']);
                        $this->sendAsyncEmail("sendEmail",$email, $company_name . " | " . $user_name . " | Registered as Spoc", $mail_body,"",'bookings@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = sendCotravRegistrationEmailToAuthenticatorSpoc($user_name, $username, $password, $rlt['contact_no'], $rlt['email']);
                        $this->sendAsyncEmail("sendCotravEmail",$email, $company_name . " | " . $user_name . " | Registered as Spoc", $mail_body,"",'bookings@cotrav.co',"","","");
                    }
                    
                   
                    

                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage() . " " . $e->getLine()
            );
            $this->response($this->json($response), 200);
        }
    }

    //Add User - In case Employees are the SPOC for themselves
    private function addUser() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $is_bus = 0;
        $is_flight = 0;
        $is_hotel = 0;
        $is_local = 0;
        $is_meal = 0;
        $is_outstation = 0;
        $is_radio = 0;
        $is_train = 0;
        $is_frro = 0;
        $has_single_employee = 0;

        if ($this->_request['has_single_employee'])
            $has_single_employee = $this->_request['has_single_employee'];
        $user_cid = $this->_request['user_cid'];
        $user_name = $this->_request['user_name'];
        $user_contact = $this->_request['user_contact'];
        $email = $this->_request['email'];
        $username = $this->_request['username'];
        $subgroup_id = $this->_request['subgroup_id'];
        $gender = $this->_request['gender'];
        $status = $this->_request['status'];
        if ($this->_request['is_radio'])
            $is_radio = $this->_request['is_radio'];
        if ($this->_request['is_local'])
            $is_local = $this->_request['is_local'];
        if ($this->_request['is_outstation'])
            $is_outstation = $this->_request['is_outstation'];
        if ($this->_request['is_bus'])
            $is_bus = $this->_request['is_bus'];
        if ($this->_request['is_train'])
            $is_train = $this->_request['is_train'];
        if ($this->_request['is_hotel'])
            $is_hotel = $this->_request['is_hotel'];
        if ($this->_request['is_flight'])
            $is_flight = $this->_request['is_flight'];
        if ($this->_request['is_meal'])
            $is_meal = $this->_request['is_meal'];
        if ($this->_request['is_frro'])
            $is_frro = $this->_request['is_frro'];


        $acquired_spoc_id = $this->_request['acquired_spoc_id'];

        $date_of_birth = $this->_request['date_of_birth'];
        $home_city = $this->_request['home_city'];
        $department = $this->_request['department'];
        $designation = $this->_request['designation'];
        $band = $this->_request['band'];
        $cost_centre_code = $this->_request['cost_centre_code'];

        $password = $this->randomPassword();
        $enc_pwd = md5($password);

        try 
        {
           
            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level from admins where id = '$admin_id' ");
            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
            $has_auth_level = intval($rlt_auth_check['has_auth_level']);
            if ($has_auth_level == '1') {
                // Add new group
                mysqli_query($this->db, "INSERT into users (admin_id,subgroup_id,user_cid,user_name,user_contact,email,username,password,status,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal, is_frro, has_single_employee) VALUES ('$admin_id','$subgroup_id','$user_cid','$user_name', '$user_contact','$email', '$username', '$enc_pwd', '$status', '$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal', '$is_frro', '$has_single_employee')");

                $new_id = mysqli_insert_id($this->db);
                if ($new_id) {
                    // Get group_id from subgroup_id
                    $sql = mysqli_query($this->db, "SELECT s.group_id, a.corporate_name from subgroups `s` left join admins `a` on s.admin_id=a.id where s.id = '$subgroup_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_id = intval($rlt['group_id']);
                    $company_name = $rlt['corporate_name'];
                    // Update group_id for new employee
                    mysqli_query($this->db, "UPDATE users SET group_id = '$group_id' where id = '$new_id'");

                    mysqli_query($this->db, "INSERT INTO people (people_cid, people_name, people_contact, people_email, user_id, 
                    subgroup_id, group_id, admin_id, is_frro, gender, date_of_birth, home_city, department, designation, band, 
                    cost_centre_code) VALUES ('$user_cid','$user_name','$user_contact', '$email',
                    '$new_id', '$subgroup_id', '$group_id', '$admin_id', '$is_frro', '$gender', '$date_of_birth', '$home_city', 
                    '$department', '$designation', '$band', '$cost_centre_code') ");

                    // Get all the employees of acquired spoc and update employees details with new group, subgroup and spoc ids
                    $sql_people = mysqli_query($this->db, "SELECT * from people where user_id = '$acquired_spoc_id'");
                    while ($rlt_people = mysqli_fetch_array($sql_people, MYSQLI_ASSOC)) {
                        $p_id = $rlt_people['id'];
                        mysqli_query($this->db, "UPDATE people SET group_id='$group_id', subgroup_id='$subgroup_id',
								user_id='$new_id' WHERE id='$p_id' ");
                    }

                    // Update the status of acquired spoc as 2(i.e., Employees acquired)
                    mysqli_query($this->db, "UPDATE users SET status='2' where id='$acquired_spoc_id'");

                    $result = array(
                        'employee_id' => $new_id,
                        'message' => 'Employee Added Successfully'
                    );

                    // Update subgroups allocated and unallocated field
                    /* $sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
                      $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                      $subgroup_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                      $subgroup_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                      mysqli_query($this->db, "UPDATE subgroups SET allocated = '$subgroup_new_allocated', unallocated = '$subgroup_new_unallocated' where id = '$subgroup_id'"); */

                    $sql = mysqli_query($this->db, "SELECT sga.email from subgroups `sg` INNER JOIN subgroup_authenticater `sga` ON sg.authenticater_id = sga.id where sg.id = '$subgroup_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $approver_email = $rlt['email'];

                    // Send Email to User
                    $user_manual_path = "https://cotrav.co/manual/";
                    $sql = mysqli_query($this->db, "SELECT * from admins where id = '$admin_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $mail_body = sendRegistrationEmailToAuthenticatorSpoc($user_name, $username, $password, $rlt['contact_no'], $rlt['email'], $is_frro);
                    if ($has_single_employee == 1) {
                        if ($is_frro == '1') {
                            $this->sendAsyncEmail("sendEmail",$approver_email, $company_name . " | Registered as User", $mail_body,"",'bookings@cotrav.co',"","",$user_manual_path);
                        } 
                        else
                        {
                            $this->sendAsyncEmail("sendEmail",$email, $company_name . " | Registered as User", $mail_body,"",'bookings@cotrav.co',"","","");
                        }
                    } else
                        $this->sendAsyncEmail("sendEmail",$email, $company_name . " | " . $user_name . " | Registered as Spoc", $mail_body,"",'bookings@cotrav.co',"","","");

                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }
            } 
            else {
                // Add Group
                mysqli_query($this->db, "INSERT into `groups` (admin_id,group_name,budget,unallocated,is_radio,is_local,is_outstation, is_bus, is_train, is_hotel, is_flight, is_meal) VALUES ('$admin_id','$user_name','0', '0', '$is_radio', '$is_local','$is_outstation', '$is_bus','$is_train','$is_hotel','$is_flight','$is_meal')");

                $new_id = mysqli_insert_id($this->db);
                if ($new_id) {
                    $result = array(
                        'group_id' => $new_id,
                        'message' => 'Group Added Successfully'
                    );
                    $budget = 0;
                    // Update admins allocated and unallocated field
                    $sql = mysqli_query($this->db, "SELECT contact_no, email, allocated, unallocated, corporate_name from admins where id = '$admin_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $admin_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                    $admin_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                    $company_name = $rlt['corporate_name'];
                    mysqli_query($this->db, "UPDATE admins SET allocated = '$admin_new_allocated', unallocated = '$admin_new_unallocated' where id = '$admin_id'");

                    // Add new group Authenticator
                    $sql = mysqli_query($this->db, "SELECT id from group_authenticater where email = '$email' ");

                    if (mysqli_num_rows($sql) > 0) {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $group_id = $rlt['id'];
                    } else {
                        mysqli_query($this->db, "INSERT into group_authenticater (group_id, cid, name, contact_no, email, password, admin_id) VALUES ('$new_id','$user_cid','$user_name','$user_contact','$email', '$enc_pwd', '$admin_id')");
                        $group_id = mysqli_insert_id($this->db);
                    }

                    // Update Groups auath_id
                    $query = mysqli_query($this->db, "UPDATE `groups` SET authenticater_id='$group_id' WHERE id = $new_id");

                    // Send Email
                    // $mail_body = sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email,
                    // $auth_password, $rlt['contact_no'], $rlt['email']);
                    // sendEmail($auth_email,"[".$company_name."] Registered as Approver Level 2",$mail_body);
                    // $success = array('success' => "1", "error" => "","response"=>$result);
                    // $this->response($this->json($success), 200);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }

                // ADD Subgroup
                $group_id = $new_id;
                mysqli_query($this->db, "INSERT into subgroups (admin_id,group_id,subgroup_name,budget,unallocated,is_radio,is_local,is_outstation, is_bus) VALUES ('$admin_id','$group_id','$user_name','0', '0', '$is_radio', '$is_local','$is_outstation', '$is_bus')");
                $new_id = mysqli_insert_id($this->db);
                if ($new_id) {
                    $budget = 0;
                    $result = array(
                        'subgroup_id' => $new_id,
                        'message' => 'Sub-group Added Successfully'
                    );

                    // Update groups allocated and unallocated field
                    $sql = mysqli_query($this->db, "SELECT g.allocated, g.unallocated, a.corporate_name from `groups` `g` left join admins `a` on g.admin_id=a.id where g.id = '$group_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                    $group_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                    $company_name = $rlt['corporate_name'];
                    mysqli_query($this->db, "UPDATE `groups` SET allocated = '$group_new_allocated', unallocated = '$group_new_unallocated' where id = '$group_id'");

                    // Add new group Authenticator
                    $sql = mysqli_query($this->db, "SELECT id from subgroup_authenticater where email = '$email' ");

                    if (mysqli_num_rows($sql) > 0) {
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $subgroup_id = $rlt['id'];
                    } else {
                        mysqli_query($this->db, "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, password, admin_id) VALUES ('$new_id','$user_cid','$user_name','$user_contact','$email', '$enc_pwd', '$admin_id')");
                        $subgroup_id = mysqli_insert_id($this->db);
                    }
                    // Update Groups auath_id
                    $query = mysqli_query($this->db, "UPDATE subgroups SET authenticater_id='$subgroup_id' WHERE id = $new_id");

                    
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }

                // Add Spoc
                $subgroup_id = $new_id;
                mysqli_query($this->db, "INSERT into users (admin_id,subgroup_id,user_cid,user_name,user_contact,email,username,password,budget,status,is_radio,is_local,is_outstation, is_bus) VALUES ('$admin_id','$subgroup_id','$user_cid','$user_name', '$user_contact','$email', '$username', '$enc_pwd',0, '$status', '$is_radio', '$is_local','$is_outstation', '$is_bus')");

                $new_id = mysqli_insert_id($this->db);
                if ($new_id) {
                    $budget = 0;
                    // Get group_id from subgroup_id
                    $sql = mysqli_query($this->db, "SELECT s.group_id, a.corporate_name from subgroups `s` left join admins `a` on s.admin_id=a.id where s.id = '$subgroup_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_id = intval($rlt['group_id']);
                    $company_name = $rlt['corporate_name'];
                    // Update group_id for new employee
                    mysqli_query($this->db, "UPDATE users SET group_id = '$group_id' where id = '$new_id'");

                    $result = array(
                        'employee_id' => $new_id,
                        'message' => 'Employee Added Successfully'
                    );

                    // Update subgroups allocated and unallocated field
                    $sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $subgroup_new_allocated = floatval($rlt['allocated']) + floatval($budget);
                    $subgroup_new_unallocated = floatval($rlt['unallocated']) - floatval($budget);
                    mysqli_query($this->db, "UPDATE subgroups SET allocated = '$subgroup_new_allocated', unallocated = '$subgroup_new_unallocated' where id = '$subgroup_id'");

                    // Send Email to Auth 1
                    $sql = mysqli_query($this->db, "SELECT * from admins where id = '$admin_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $mail_body = sendRegistrationEmailToAuthenticatorSpoc($user_name, $username, $password, $rlt['contact_no'], $rlt['email']);

                    $this->sendAsyncEmail("sendEmail",$email, $company_name . " | " . $user_name . " | Registered as Spoc", $mail_body,"",'bookings@cotrav.co',"","","");
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage() . " " . $e->getLine()
            );
            $this->response($this->json($response), 200);
        }
    }

    // View Spoc
    private function viewSpoc() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = $this->_request['admin_id'];
        if (strtolower($user_type) != "taxivaxi") {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $employee_id = $this->_request['spoc_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT e.*, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, 
            sg.is_outstation `subgroup_is_outstation`, sg.is_bus `subgroup_is_bus`, sg.is_train `subgroup_is_train`, 
            sg.is_hotel `subgroup_is_hotel`, sg.is_flight `subgroup_is_flight`, sg.is_meal `subgroup_is_meal`, 
            sg.unallocated `subgroup_unallocated` from users `e` left join subgroups `sg` on e.subgroup_id = sg.id 
            where e.id = '$employee_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Employee' => $result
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

    //In case Employees are the SPOC for themselves
    private function viewUser() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = $this->_request['admin_id'];
        if (strtolower($user_type) != "taxivaxi") {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $employee_id = $this->_request['spoc_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT e.*, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, 
            sg.is_outstation `subgroup_is_outstation`, sg.is_bus `subgroup_is_bus`, sg.is_train `subgroup_is_train`, 
            sg.is_hotel `subgroup_is_hotel`, sg.is_flight `subgroup_is_flight`, sg.is_meal `subgroup_is_meal`, 
            sg.unallocated `subgroup_unallocated`, p.date_of_birth, p.designation, p.department, p.band, p.cost_centre_code, 
            p.home_city 
            FROM users `e` 
            LEFT JOIN subgroups `sg` ON e.subgroup_id = sg.id 
            LEFT JOIN people `p` ON p.user_id = e.id
            where e.id = '$employee_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Employee' => $result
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

    // Edit Spoc
    private function editSpoc() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $user_id = $this->_request['user_id'];
        $user_cid = $this->_request['user_cid'];
        $user_name = $this->_request['user_name'];
        $user_contact = $this->_request['user_contact'];
        $email = $this->_request['email'];

        $is_bus = 0;
        $is_flight = 0;
        $is_hotel = 0;
        $is_local = 0;
        $is_meal = 0;
        $is_outstation = 0;
        $is_radio = 0;
        $is_train = 0;

        if ($this->_request['is_radio'])
            $is_radio = $this->_request['is_radio'];
        if ($this->_request['is_local'])
            $is_local = $this->_request['is_local'];
        if ($this->_request['is_outstation'])
            $is_outstation = $this->_request['is_outstation'];
        if ($this->_request['is_bus'])
            $is_bus = $this->_request['is_bus'];
        if ($this->_request['is_train'])
            $is_train = $this->_request['is_train'];
        if ($this->_request['is_hotel'])
            $is_hotel = $this->_request['is_hotel'];
        if ($this->_request['is_flight'])
            $is_flight = $this->_request['is_flight'];
        if ($this->_request['is_meal'])
            $is_meal = $this->_request['is_meal'];
        $status = $this->_request['status'];

        try {
            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level from admins where id = '$admin_id' ");
            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
            $has_auth_level = intval($rlt_auth_check['has_auth_level']);
            if ($has_auth_level == 1) {

                $query = mysqli_query($this->db, "UPDATE users SET user_cid = '$user_cid', user_name='$user_name', user_contact = '$user_contact', email = '$email', is_radio = '$is_radio', is_local = '$is_local',is_outstation = '$is_outstation', is_bus='$is_bus', is_train='$is_train', is_hotel='$is_hotel', is_flight='$is_flight', is_meal='$is_meal', status = $status WHERE id = '$user_id'");
                if ($query) {
                    $result = array(
                        'employee_id' => $user_id,
                        'message' => 'SPOC Updated Successfully'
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
                        'error' => mysqli_error($this->db)
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $query = mysqli_query($this->db, "UPDATE users SET user_cid = '$user_cid', user_name='$user_name', email = '$email', user_contact = '$user_contact', status = $status WHERE id = '$user_id'");
                if ($query) {
                    $result = array(
                        'employee_id' => $user_id,
                        'message' => 'SPOC Updated Successfully'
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
                        'error' => 'Could not edit!!'
                    );
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    //edit User - In case of Employee is Self SPOC
    private function editUser() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $user_id = $this->_request['user_id'];
        $user_cid = $this->_request['user_cid'];
        $user_name = $this->_request['user_name'];
        $user_contact = $this->_request['user_contact'];
        $email = $this->_request['email'];

        $is_bus = 0;
        $is_flight = 0;
        $is_hotel = 0;
        $is_local = 0;
        $is_meal = 0;
        $is_outstation = 0;
        $is_radio = 0;
        $is_train = 0;

        if ($this->_request['is_radio'])
            $is_radio = $this->_request['is_radio'];
        if ($this->_request['is_local'])
            $is_local = $this->_request['is_local'];
        if ($this->_request['is_outstation'])
            $is_outstation = $this->_request['is_outstation'];
        if ($this->_request['is_bus'])
            $is_bus = $this->_request['is_bus'];
        if ($this->_request['is_train'])
            $is_train = $this->_request['is_train'];
        if ($this->_request['is_hotel'])
            $is_hotel = $this->_request['is_hotel'];
        if ($this->_request['is_flight'])
            $is_flight = $this->_request['is_flight'];
        if ($this->_request['is_meal'])
            $is_meal = $this->_request['is_meal'];
        $status = $this->_request['status'];

        $date_of_birth = $this->_request['date_of_birth'];
        $home_city = $this->_request['home_city'];
        $department = $this->_request['department'];
        $designation = $this->_request['designation'];
        $band = $this->_request['band'];
        $cost_centre_code = $this->_request['cost_centre_code'];

        try {
            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level from admins where id = '$admin_id' ");
            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
            $has_auth_level = intval($rlt_auth_check['has_auth_level']);
            if ($has_auth_level == 1) {

                $sql = mysqli_query($this->db, "UPDATE users SET user_cid = '$user_cid', user_name='$user_name', 
                user_contact = '$user_contact', email = '$email', is_radio = '$is_radio', is_local = '$is_local',
                is_outstation = '$is_outstation', is_bus='$is_bus', is_train='$is_train', is_hotel='$is_hotel', 
                is_flight='$is_flight', is_meal='$is_meal', status = $status WHERE id = '$user_id'");
                if ($sql) 
                {
                    $query = "UPDATE people set people_cid = '$user_cid', people_name = '$user_name', 
                    people_contact = 'user_contact', people_email = '$email', date_of_birth = '$date_of_birth', 
                    home_city = '$home_city', department = '$department', designation = '$designation', band = '$band', 
                    cost_centre_code = '$cost_centre_code' WHERE user_id = '$user_id'";
                    $sql_p = mysqli_query($this->db, $query);
                    if(!mysqli_error($this->db))
                    {
                        $result = array('employee_id' => $user_id,'message' => 'SPOC Updated Successfully');
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    }
                    else
                    {
                        $response = array('success' => "0",'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                } 
                else 
                {
                    $response = array('success' => "0",'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            } else {
                $sql = mysqli_query($this->db, "UPDATE users SET user_cid = '$user_cid', user_name='$user_name', email = '$email', user_contact = '$user_contact', status = $status WHERE id = '$user_id'");
                
                
                if ($sql) {
                    $result = array(
                        'employee_id' => $user_id,
                        'message' => 'SPOC Updated Successfully'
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
                        'error' => 'Could not edit!!'
                    );
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    // Delete Spoc
    private function deleteSpoc() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $employee_id = $this->_request['employee_id'];

        try {
            // Get employee budget
            $sql = mysqli_query($this->db, "SELECT budget, subgroup_id from users where id = '$employee_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $employee_budget = floatval($rlt['budget']);
            $subgroup_id = $rlt['subgroup_id'];

            $query = mysqli_query($this->db, "DELETE FROM users WHERE id = $employee_id");

            // get subgroups current allocated and unallocated
            $sql = mysqli_query($this->db, "SELECT allocated, unallocated from subgroups where id = '$subgroup_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $subgroup_allocated = floatval($rlt['allocated']) - $employee_budget;
            $subgroup_unallocated = floatval($rlt['unallocated']) + $employee_budget;

            // update subgroups allocated and unallocated
            $query = mysqli_query($this->db, "UPDATE subgroups SET allocated = '$subgroup_allocated', unallocated = '$subgroup_unallocated' where id = '$subgroup_id'");
            if ($query) {
                $result = array(
                    'group_id' => $group_id,
                    'message' => 'Employee Deleted Successfully'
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
                    'error' => mysqli_error($this->db)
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

    // *********************************************************************************************************************//
    // SPOCS
    // **************************************************************************************************//
    // ----------------------------------Spoc - Profile------------------------------//
    private function spoclogin() {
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

        try {
            // Input validations
            if (!empty($username) and!empty($password)) {
                /*
                 * if(filter_var($username, FILTER_VALIDATE_EMAIL))
                 * {
                 */

                $sql = mysqli_query($this->db, "SELECT u.*, a.has_auth_level, a.has_assessment_codes, a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from users `u` left join admins `a` on u.admin_id=a.id  where u.username = '$username' AND u.password = '$enc_pwd'");

                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $user_id = $result['id'];

                    if ($result['logo'] != NULL && $result['logo'] != "") {
                        $base_url = BASE_URL . "images/users/";
                        $img_url = $base_url . $result['logo'];
                        $result['logo'] = $img_url;
                    } else
                        $result['logo'] = "";
                    // If success everythig is good send header as "OK" and user details
                    if ($result['status'] == '1') {
                        mysqli_query($this->db, "INSERT into users_access_tokens (user_id, access_token) VALUES ('$user_id', '$token')");
                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                            'error' => "Your Account has been Deactivated!!"
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => "Invalid Username or Password"
                    );
                    $this->response($this->json($response), 200);
                }

                /*
                 * }
                 * else
                 * {
                 * $response = array('success' => "0", "error" => "Invalid Username");
                 * $this->response($this->json($response),200);
                 * }
                 */
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username and Password"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function spoclogout() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);

        try {
            mysqli_query($this->db, "DELETE from users_access_tokens  where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from users where id = '$user_id' LIMIT 1");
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

    private function employeelogin() {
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

        try {
            // Input validations
            if (!empty($username) and!empty($password)) {
                /*
                 * if(filter_var($username, FILTER_VALIDATE_EMAIL))
                 * {
                 */

                $sql = mysqli_query($this->db, "SELECT u.* from people `u` where u.people_email = '$username' AND u.employee_password = '$enc_pwd'");

                if (mysqli_num_rows($sql) > 0) {
                    $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $user_id = $result['id'];


                    // If success everythig is good send header as "OK" and user details
                    if ($result['is_active'] == '1') {
                        mysqli_query($this->db, "INSERT into people_access_tokens (people_id, access_token) VALUES ('$user_id', '$token')");
                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                            'error' => "Your Account has been Deactivated!!"
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => "Invalid Username or Password"
                    );
                    $this->response($this->json($response), 200);
                }

                /*
                 * }
                 * else
                 * {
                 * $response = array('success' => "0", "error" => "Invalid Username");
                 * $this->response($this->json($response),200);
                 * }
                 */
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username and Password"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function employeelogout() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkEmployee($token_id);

        try {
            mysqli_query($this->db, "DELETE from people_access_tokens  where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from people where id = '$user_id' LIMIT 1");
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

    // Employee By Spoc Id
    public function employeeBySpoc() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        
        $billing_entity = $this->_request['billing_entity'];
        $spoc_id = 0;
        if ($user_type == 'Taxivaxi') {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $spoc_id = $this->_request['spoc_id'];
        }elseif($user_type == 'admin'){
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
            $spoc_id = $this->_request['spoc_id'];
        } else
            $spoc_id = $this->checkEmployee($token_id);
        try {
            $sql = mysqli_query($this->db, "SELECT * from users where id = '$spoc_id' LIMIT 1");
            $rlt1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            
            if($spoc_id){
                $admin_id = $rlt1['admin_id'];
            }
            
            $has_single_employee = $rlt1['has_single_employee'];
            $has_access_all_employees = $rlt1['has_access_all_employees'];
            
            
                        $rlt1['flight_type'] = 0;
                    

                        $queryp = "SELECT p.billing_entity_id,
                            fbp.max_budget AS flight_budget,fbp.cabin_class_allowed as flight_cabin_class_allowed,fbp.trip_type as flight_type
                        FROM people p
                        INNER JOIN designations d ON d.id = p.designation
                        INNER JOIN flight_budget_policies fbp ON fbp.designation_id = d.id 
                        INNER JOIN users u ON u.id = p.user_id 
                        where u.id = '$spoc_id'
                        LIMIT 1";
                        $sqlp = mysqli_query($this->db, $queryp);
                            
                        if (mysqli_num_rows($sqlp) > 0) {
                            $resultp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                            $rlt1['flight_type'] = $resultp['flight_type'];
                        }
                        
                        
                        $sqla = mysqli_query($this->db, "SELECT has_booking_restrict_asper_policies FROM admins WHERE id='$admin_id' LIMIT 1");

                        if ($sqla && mysqli_num_rows($sqla) > 0) {
                            $rlta = mysqli_fetch_assoc($sqla);
                            $rlt1['has_booking_restrict_asper_policies'] = $rlta['has_booking_restrict_asper_policies'];
                        } else {
                            $rlt1['has_booking_restrict_asper_policies'] = 0;
                        }


                        $spoc_details = $result;
            
            $billing_entity_id = 0;
            $billing_entity_wise_employee =0;
            
            $sqle = mysqli_query($this->db, "SELECT be.id,a.billing_entity_wise_employee from billing_entities be
            left join admins a on a.id =be.admin_id
            where be.entity_name = '$billing_entity' and be.admin_id = '$admin_id' LIMIT 1");
            
            
            
            if (mysqli_num_rows($sqle) > 0) {
                $rlte = mysqli_fetch_array($sqle, MYSQLI_ASSOC);
                $billing_entity_id = $rlte['id'];
                $billing_entity_wise_employee = $rlte['billing_entity_wise_employee'];
            }
            
            // echo $billing_entity_id;die;

            $query = "SELECT people.*,d.name as designation_name 
            from people 
            left join designations `d` on people.designation = d.id
            where people.user_id = '$spoc_id' and people.is_active = 1 AND people.is_deleted = 0 ";
            
            //$query = "SELECT * from people where admin_id = '$admin_id' and is_active = 1 order by people_name";


            if ($user_type == 'Taxivaxi' || $user_type == 'admin') {
                $query = "SELECT people.*,d.name as designation_name 
                from people 
                left join designations `d` on people.designation = d.id
                where people.admin_id = '$admin_id' and people.is_active = 1 AND people.is_deleted = 0 ";
            }

            if ($has_single_employee == '1')
                $query = "SELECT people.*,d.name as designation_name 
                from people 
                left join designations `d` on people.designation = d.id
                where people.user_id = '$spoc_id' and people.is_active = 1 ";
                
            if ($has_access_all_employees == '1') {
                $query = "SELECT people.*,d.name as designation_name 
                from people 
                left join designations `d` on people.designation = d.id
                where people.admin_id = '$admin_id' and people.is_active = 1 AND people.is_deleted = 0 ";
            }
            
            if($billing_entity_wise_employee == 1){
                if($billing_entity_id != 0){
                    $query .= " and people.billing_entity_id ='$billing_entity_id' ";
                }
            }
            
            
            
            $query .= " order by people.people_name";
            
            // echo $query;die;

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Spoc' => $rlt1, 'People' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id, 'Spoc' => $rlt1);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function getEmployeesByCompany() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        if ($user_type == 'Taxivaxi') {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $this->_request['admin_id'];
        } else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        try {
            $query = "SELECT * from people where admin_id = '$admin_id' and is_active = 1 AND is_deleted = 0 order by people_name";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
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
                    'error' => 'No Result Found'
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

    // ----------------------------------People -Dashboard------------------------------//
    // Get All People with Details
    private function getAllPeople() {
        $token_id = $this->_request['access_token'];
        $is_download = $this->_request['is_download'];
        $user_type = $this->_request['user_type'];

        $admin_id = 0;

        if ($user_type == 'spoc') {
            $admin_id = $this->checkEmployee($token_id);
        } else if ($user_type == 'cauthone') {
            $admin_id = $this->checkAuthoneGetAdmin($token_id);
        } else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $is_client = $this->_request['is_client'];
        try {
                $query = "SELECT p.*,be.entity_name,a.has_reporting_manager,g.group_name,sg.subgroup_name,s.user_name `spoc_name`,d.name as designation_name,b.band_name,rm.people_name as reporting_manager_name,c.name as city_name,rm.people_cid as rm_people_cid,rmd.name as rm_designation,rm.people_name as reporting_manager_names
					from people `p`
					left join `groups` `g` on p.group_id = g.id
					left join `admins` `a` on a.id = p.admin_id
					left join billing_entities `be` on be.id = p.billing_entity_id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join designations `d` on d.id = p.designation
					left join bands `b` on b.id = d.band_id
					left join people `rm` on rm.id = p.reporting_manager_id
					left join designations `rmd` on rmd.id = rm.designation
					left join cities `c` on c.id = p.home_city
					left join users `s` on p.user_id = s.id WHERE p.is_deleted = 0 ";
				
			if ($user_type == 'spoc')
                $query .= " AND p.admin_id IN (SELECT admin_id from users where id = '$admin_id') and p.is_active = '1' ORDER BY p.people_name";
            else
                $query .= " AND p.admin_id ='$admin_id' and p.people_name != '' ORDER BY p.people_name";


            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Employee Name'] = $rlt['people_name'];
                    $rlt2['SPOC'] = $rlt['spoc_name'];
                    
                    $has_reporting_manager = $rlt['has_reporting_manager'];
                    
                    if(!$has_reporting_manager){
                        $rlt2['Group Name'] = $rlt['group_name'];
                        $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    }
                    
                    $rlt2['EMP ID'] = $rlt['people_cid'];
                    $rlt2['Email'] = $rlt['people_email'];
                    $rlt2['Contact'] = $rlt['people_contact'];
                    $rlt2['Age'] = $rlt['age'];
                    $rlt2['Gender'] = $rlt['gender'];
                    $rlt2['ID Proof Type'] = $rlt['id_proof_type'];
                    $rlt2['ID Proof No'] = $rlt['id_proof_no'];
                    $rlt2['Department'] = $rlt['department'];
                    $rlt2['Designation'] = $rlt['designation_name'];
                    $rlt2['band_name'] = $rlt['band_name'];
                    $rlt2['Band'] = $rlt['band'];
                    
                    if($has_reporting_manager){
                        $rlt2['Reporting Manager Id'] = $rlt['rm_people_cid'];
                        $rlt2['Reporting Manager'] = $rlt['reporting_manager_name'];
                        $rlt2['Reporting Manager Designation'] = $rlt['rm_designation'];
                    }
                    $rlt2['Home Location'] = $rlt['home_city'];
                    if( $rlt['is_active'] =='1')
                    $rlt2['Status'] = 'Active';
                    else
                    $rlt2['Status'] = 'Deactive';
                    
                    $booking_access = $rlt['has_booking_access']; 
                    
                    $rlt2['booking_access'] =$booking_access;
                    $rlt['booking_access'] = explode(',', $booking_access);
                    $rlt2['Billing Entity'] = $rlt['entity_name'];
                    
                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }

                //var_dump($result); die;

                if ($is_client == '1') {
                    if (!empty($_POST)) {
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
                        if (!empty($_POST['search']['value'])) {

                            /* WHERE Clause for searching */
                            for ($i = 0; $i < count($_POST['columns']); $i++) {
                                $column = $_POST['columns'][$i]['data']; // we get the name of each column using its index from POST request
                                $where[] = "$column like '%" . $_POST['search']['value'] . "%'";
                            }
                            $where = "AND " . implode(" OR ", $where); // id like '%searchValue%' or name like '%searchValue%' ....
                            /* End WHERE */

                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from people `p`
										left join `groups` `g` on p.group_id = g.id
										left join subgroups `sg` on p.subgroup_id = sg.id
										left join users `s` on p.user_id = s.id
										where p.admin_id =%s %s", $admin_id, $where); // Search query without limit clause (No pagination)

                            $recordsFiltered = count($this->getData($query)); // Count of search result

                            /* SQL Query for search with limit and orderBy clauses */
                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from people `p`
										left join `groups` `g` on p.group_id = g.id
										left join subgroups `sg` on p.subgroup_id = sg.id
										left join users `s` on p.user_id = s.id
										where p.admin_id =%s %s ORDER BY %s %s LIMIT %d, %d", $admin_id, $where, $orderBy, $orderType, $start, $length);
                            $data = $this->getData($query);
                            // $recordsFiltered = count($data);//Count of search result
                        } /* END SEARCH */ else {
                            /* SQL Query for search with limit and orderBy clauses */
                            $query = sprintf("SELECT p.*,g.group_name,sg.subgroup_name, s.user_name `spoc_name`
								        from people `p`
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

                        //echo json_encode($response);
                        //die();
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

    function getData($query) {
        $result = mysqli_query($this->db, $query);
        $data = array();
        foreach ($result as $row) {
            $data[] = $row;
        }
        return $data;
    }

    // Add People
    // private function addPeople() {
    //     if ($this->get_request_method() != "POST") {
    //         $response = array(
    //             'success' => "0",
    //             'error' => "Method Not Acceptable"
    //         );
    //         $this->response($this->json($response), 406);
    //     }

    //     $token_id = $this->_request['access_token'];
    //     $admin = $this->checkAdmin($token_id);
    //     $admin_id = $admin['admin_id'];

    //     $user_id = $this->_request['user_id']; // Spoc Id
    //     $reporting_manager_id = $this->_request['reporting_manager_id']; // Spoc Id
    //     $people_cid = $this->_request['people_cid'];
    //     $people_name = $this->_request['people_name'];
    //     $people_email = $this->_request['people_email'];
    //     $people_contact = $this->_request['people_contact'];
    //     $has_booking_access = $this->_request['has_booking_access'];

    //     $date_of_birth = $this->_request['date_of_birth'];
    //     $gender = $this->_request['gender'];
    //     $home_city = $this->_request['home_city'];
    //     $aadhar_card_number = $this->_request['aadhar_card_number'];
        
    //     $designation = $this->_request['designation_id'];
        
    //     $designation_name = $this->_request['designation_name'];
        
    //     $has_booking_access = json_decode($has_booking_access);
        
    //     $booking_access = '';
    //     foreach($has_booking_access as $access)
    //     {
    //         $booking_access .= $access.",";
    //     }
    //     $booking_access = rtrim($booking_access,",");
        
    //     $group_id = 0;
    //     $subgroup_id = 0;

    //     try {
            
    //         $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
            
    //         if (mysqli_num_rows($sqla) > 0) {
    //             $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                
    //             if($reporting_manager_id){
    //                 $sqle = mysqli_query($this->db, "SELECT * from people where id = '$reporting_manager_id' and admin_id ='$admin_id' ");
    //                 $rlte = mysqli_fetch_array($sqle, MYSQLI_ASSOC);
                    
    //                 $people_email_rm = $rlte['people_email'];
    //                 $people_cid_rm = $rlte['people_cid'];
    //                 $people_name_rm = $rlte['people_name'];
    //                 $people_contact_rm = $rlte['people_contact'];
                    
    //                 $sqlg =  mysqli_query($this->db, "SELECT * from `group_authenticater`
    //                 where email = '$people_email_rm' ");
                    
                    
    //                 if (mysqli_num_rows($sqlg) > 0) {
    //                     $rltg = mysqli_fetch_array($sqlg, MYSQLI_ASSOC);
    //                     $group_id = intval($rltg['group_id']);
    //                 }else{
    //                     $queryg1 = "INSERT into `groups` (admin_id,group_name) VALUES ('$admin_id','$people_name_rm')";
    //                     $group_id = mysqli_insert_id($this->db);
                        
                        
    //                     if (mysqli_query($this->db, $queryg1)) {
    //                         $group_id = mysqli_insert_id($this->db);
    //                     } else {
    //                         $error = mysqli_error($this->db);
    //                         $response = array(
    //                             'success' => "0",
    //                             'error' => "Error: $error"
    //                         );
    //                     }
                        
    //                     $queryg2 = "INSERT into group_authenticater (group_id, cid, name, contact_no, email, admin_id) VALUES ('$group_id','$people_cid_rm','$people_name_rm','$people_contact_rm','$people_email_rm', '$admin_id')";
                    
    //                     if (mysqli_query($this->db, $queryg2)) {
    //                         $new_id = mysqli_insert_id($this->db);
    //                         mysqli_query($this->db, "update `groups` set authenticater_id ='$new_id' where id = '$group_id'");
    //                     } else {
    //                         $error = mysqli_error($this->db); 
    //                         $response = array('success' => "0", 'error' => $error);
    //                     }
    //                 }
                    
    //                 $sqls =  mysqli_query($this->db, "SELECT subgroup_id,email from `subgroup_authenticater` 
    //                 where email = '$people_email_rm' ");
                    
                     
                    
                    
    //                 if (mysqli_num_rows($sqls) > 0) {
    //                     $rlts = mysqli_fetch_array($sqls, MYSQLI_ASSOC);
    //                     $subgroup_id = intval($rlts['subgroup_id']);
                       
    //                 }else{
    //                     $querys1 = "INSERT into subgroups (admin_id, group_id, subgroup_name) VALUES ('$admin_id', '$group_id', '$people_name_rm')";
                        
    //                     if (mysqli_query($this->db, $querys1)) {
    //                         $subgroup_id = mysqli_insert_id($this->db);
    //                     } else {
    //                         $error = mysqli_error($this->db);
    //                         $response = array(
    //                             'success' => "0",
    //                             'error' => "Error: $error"
    //                         );
    //                     }
                        
    //                     $querys2 = "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, admin_id) VALUES ('$subgroup_id','$people_cid_rm','$people_name_rm','$people_contact_rm','$people_email_rm', '$admin_id')";
                        
    //                     if (mysqli_query($this->db, $querys2)) {
    //                         $new_id = mysqli_insert_id($this->db);
                            
    //                         mysqli_query($this->db, "update `subgroups` set authenticater_id ='$new_id' where id = '$subgroup_id'");
                            
    //                     } else {
    //                         $error = mysqli_error($this->db); 
    //                         $response = array('success' => "0", 'error' => $error);
    //                     }
    //                 }
    //             }else{
    //                 $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$user_id' ");
    //                 $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //                 $group_id = intval($rlt['group_id']);
    //                 $subgroup_id = intval($rlt['subgroup_id']);
    //             }
    //         }
    //         else{
    //             $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$user_id' ");
    //             $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //             $group_id = intval($rlt['group_id']);
    //             $subgroup_id = intval($rlt['subgroup_id']);
    //         }
            
            
            
            
            
            
    //         if ($designation) {
                
    //             $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
    //             if (mysqli_num_rows($sqla) > 0) {
    //                 if($reporting_manager_id){
    //                     $query1 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, reporting_manager_id) 
    //                               VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation', '$reporting_manager_id')";
    //                     $query2 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, reporting_manager_id) 
    //                               VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation', '$reporting_manager_id')";
    //                 }else{
    //                     $query1 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, is_self_approver) 
    //                               VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation', 1)";
    //                     $query2 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, is_self_approver) 
    //                               VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation', 1)";
    //                 }
    //             }else{
    //                 $query1 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation) 
    //                               VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation')";
    //                     $query2 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation) 
    //                               VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation')";
    //             }
            
    //             if (mysqli_query($this->db, $query1) && mysqli_query($this->db, $query2)) {
    //                 $new_id = mysqli_insert_id($this->db);
    //                 $response = array('success' => "1", 'message' => "Data inserted successfully.");
    //             } else {
    //                 $error = mysqli_error($this->db); 
    //                 $response = array('success' => "0", 'error' => $error);
    //             }
    //         } else {
    //             $query3 = "INSERT INTO designations (admin_id, name) VALUES ('$admin_id', '$designation_name')";
            
    //             if (mysqli_query($this->db, $query3)) {
    //                 $new_designation_id = mysqli_insert_id($this->db);
                    
    //                 $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
    //                 if (mysqli_num_rows($sqla) > 0) {
            
    //                     if($reporting_manager_id){
    //                         $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, reporting_manager_id) 
    //                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id', '$reporting_manager_id')";
    //                         $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, reporting_manager_id) 
    //                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id', '$reporting_manager_id')";
    //                     }else{
    //                         $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, is_self_approver) 
    //                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id', 1)";
    //                         $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, is_self_approver) 
    //                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id', 1)";
    //                     }
    //                 }else{
    //                     $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation) 
    //                             VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id')";
    //                     $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation) 
    //                             VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id')";
    //                 }
            
    //                 if (mysqli_query($this->db, $query4) && mysqli_query($this->db, $query5)) {
    //                     $new_id = mysqli_insert_id($this->db);
    //                     $response = array('success' => "1", 'message' => "Data inserted successfully.");
    //                 } else {
    //                     $error = mysqli_error($this->db);  
    //                     $response = array('success' => "0", 'error' => $error);
    //                 }
    //             } else {
    //                 $error = mysqli_error($this->db);  
    //                 $response = array('success' => "0", 'error' => $error);
    //             }
    //         }
            
    //         $this->response($this->json($response), 200);


    //     } catch (Exception $e) {
    //         $response = array(
    //             'success' => "0",
    //             'error' => $e->getMessage() . " " . $e->getLine()
    //         );
    //         $this->response($this->json($response), 200);
    //     }
    // }
    
    private function addPeople() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $user_id = $this->_request['user_id']; // Spoc Id
        $reporting_manager_id = $this->_request['reporting_manager_id']; // Spoc Id
        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        $people_contact = $this->_request['people_contact'];
        $has_booking_access = $this->_request['has_booking_access'];

        $date_of_birth = $this->_request['date_of_birth'];
        $gender = $this->_request['gender'];
        $home_city = $this->_request['home_city'];
        $aadhar_card_number = $this->_request['aadhar_card_number'];
        
        $designation = $this->_request['designation_id'];
        
        $designation_name = $this->_request['designation_name'];
        $billing_entity_id = $this->_request['billing_entity_id'];
        
        $has_booking_access = json_decode($has_booking_access);
        
        $booking_access = '';
        foreach($has_booking_access as $access)
        {
            $booking_access .= $access.",";
        }
        $booking_access = rtrim($booking_access,",");
        
        $group_id = 0;
        $subgroup_id = 0;

        try {
            
            $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
            
            if (mysqli_num_rows($sqla) > 0) {
                $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                
                if($reporting_manager_id){
                    $sqle = mysqli_query($this->db, "SELECT * from people where id = '$reporting_manager_id' and admin_id ='$admin_id' ");
                    $rlte = mysqli_fetch_array($sqle, MYSQLI_ASSOC);
                    
                    $people_email_rm = $rlte['people_email'];
                    $people_cid_rm = $rlte['people_cid'];
                    $people_name_rm = $rlte['people_name'];
                    $people_contact_rm = $rlte['people_contact'];
                    
                    $sqlg =  mysqli_query($this->db, "SELECT * from `group_authenticater`
                    where email = '$people_email_rm' ");
                    
                    
                    if (mysqli_num_rows($sqlg) > 0) {
                        $rltg = mysqli_fetch_array($sqlg, MYSQLI_ASSOC);
                        $group_id = intval($rltg['group_id']);
                    }else{
                        $queryg1 = "INSERT into `groups` (admin_id,group_name) VALUES ('$admin_id','$people_name_rm')";
                        $group_id = mysqli_insert_id($this->db);
                        
                        
                        if (mysqli_query($this->db, $queryg1)) {
                            $group_id = mysqli_insert_id($this->db);
                        } else {
                            $error = mysqli_error($this->db);
                            $response = array(
                                'success' => "0",
                                'error' => "Error: $error"
                            );
                        }
                        
                        $queryg2 = "INSERT into group_authenticater (group_id, cid, name, contact_no, email, admin_id) VALUES ('$group_id','$people_cid_rm','$people_name_rm','$people_contact_rm','$people_email_rm', '$admin_id')";
                    
                        if (mysqli_query($this->db, $queryg2)) {
                            $new_id = mysqli_insert_id($this->db);
                            mysqli_query($this->db, "update `groups` set authenticater_id ='$new_id' where id = '$group_id'");
                        } else {
                            $error = mysqli_error($this->db); 
                            $response = array('success' => "0", 'error' => $error);
                        }
                    }
                    
                    $sqls =  mysqli_query($this->db, "SELECT subgroup_id,email from `subgroup_authenticater` 
                    where email = '$people_email_rm' ");
                    
                     
                    
                    
                    if (mysqli_num_rows($sqls) > 0) {
                        $rlts = mysqli_fetch_array($sqls, MYSQLI_ASSOC);
                        $subgroup_id = intval($rlts['subgroup_id']);
                       
                    }else{
                        $querys1 = "INSERT into subgroups (admin_id, group_id, subgroup_name) VALUES ('$admin_id', '$group_id', '$people_name_rm')";
                        
                        if (mysqli_query($this->db, $querys1)) {
                            $subgroup_id = mysqli_insert_id($this->db);
                        } else {
                            $error = mysqli_error($this->db);
                            $response = array(
                                'success' => "0",
                                'error' => "Error: $error"
                            );
                        }
                        
                        $querys2 = "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, admin_id) VALUES ('$subgroup_id','$people_cid_rm','$people_name_rm','$people_contact_rm','$people_email_rm', '$admin_id')";
                        
                        if (mysqli_query($this->db, $querys2)) {
                            $new_id = mysqli_insert_id($this->db);
                            
                            mysqli_query($this->db, "update `subgroups` set authenticater_id ='$new_id' where id = '$subgroup_id'");
                            
                        } else {
                            $error = mysqli_error($this->db); 
                            $response = array('success' => "0", 'error' => $error);
                        }
                    }
                }else{
                    $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$user_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_id = intval($rlt['group_id']);
                    $subgroup_id = intval($rlt['subgroup_id']);
                }
            }
            else{
                $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$user_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $group_id = intval($rlt['group_id']);
                $subgroup_id = intval($rlt['subgroup_id']);
            }
            
            
            $sq = mysqli_query($this->db, "select al.id `admin_login_id` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");
            if (mysqli_num_rows($sq) > 0) {
                $admin = mysqli_fetch_array($sq, MYSQLI_ASSOC);
                $admin_login_id=$admin['admin_login_id'];
            }
            
            
            
            if ($designation) {
                
                $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
            
                
                if (mysqli_num_rows($sqla) > 0) {
                    if($reporting_manager_id){
                        $query1 = "INSERT INTO people (admin_id, group_id, subgroup_id,billing_entity_id, user_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, reporting_manager_id,modified_by) 
                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation', '$reporting_manager_id','$admin_login_id')";
                        $query2 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, reporting_manager_id) 
                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation', '$reporting_manager_id')";
                    }else{
                        $query1 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, is_self_approver,modified_by) 
                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation', 1,'$admin_login_id')";
                        $query2 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, is_self_approver) 
                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation', 1)";
                    }
                }else{
                    $query1 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id, billing_entity_id,people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation,modified_by) 
                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation','$admin_login_id')";
                        $query2 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation) 
                                   VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$designation')";
                }
                
          
                
            
                if (mysqli_query($this->db, $query1) && mysqli_query($this->db, $query2)) {
                    $new_id = mysqli_insert_id($this->db);
                    
                    $result = array(
                        'people_id' => $new_id,
                        'message' => 'Employee Added Successfully'
                    );
            
                    $response = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                } else {
                    $error = mysqli_error($this->db); 
                    $response = array('success' => "0", 'error' => $error);
                }
            } else {
                
                if($designation_name){
                    $query3 = "INSERT INTO designations (admin_id, name) VALUES ('$admin_id', '$designation_name')";
            
                    if (mysqli_query($this->db, $query3)) {
                        $new_designation_id = mysqli_insert_id($this->db);
                        
                        $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
                 
                
                        if (mysqli_num_rows($sqla) > 0) {
                
                            if($reporting_manager_id){
                                $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, reporting_manager_id,modified_by) 
                                           VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id', '$reporting_manager_id','$admin_login_id')";
                                $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, reporting_manager_id) 
                                           VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id', '$reporting_manager_id')";
                            }else{
                                $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, is_self_approver,modified_by) 
                                           VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id', 1,'$admin_login_id')";
                                $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation, is_self_approver) 
                                           VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id', 1)";
                            }
                        }else{
                            $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation,modified_by) 
                                    VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id','$admin_login_id')";
                            $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, designation) 
                                    VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id', '$billing_entity_id','$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$new_designation_id')";
                        }
                
                        if (mysqli_query($this->db, $query4) && mysqli_query($this->db, $query5)) {
                            $new_id = mysqli_insert_id($this->db);
                            
                            $result = array(
                                'people_id' => $new_id,
                                'message' => 'Employee Added Successfully'
                            );
                    
                            $response = array(
                                'success' => "1",
                                "error" => "",
                                "response" => $result
                            );
                    
                        } else {
                            $error = mysqli_error($this->db);  
                            $response = array('success' => "0", 'error' => $error);
                        }
                    } else {
                        $error = mysqli_error($this->db);  
                        $response = array('success' => "0", 'error' => $error);
                    }
                }else{
                    
                    $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
                    if (mysqli_num_rows($sqla) > 0) {
            
                        if($reporting_manager_id){
                            $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id, billing_entity_id,people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, reporting_manager_id,modified_by) 
                                       VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$reporting_manager_id','$admin_login_id')";
                            $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, reporting_manager_id) 
                                       VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', '$reporting_manager_id')";
                        }else{
                            $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access,  is_self_approver,modified_by) 
                                       VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', 1,'$admin_login_id')";
                            $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access, is_self_approver) 
                                       VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access', 1)";
                        }
                    }else{
                        $query4 = "INSERT INTO people (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access,modified_by ) 
                                VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access','$admin_login_id')";
                        $query5 = "INSERT INTO tcs_taxi_employees (admin_id, group_id, subgroup_id, user_id,billing_entity_id, people_cid, people_name, people_contact, people_email, aadhar_card_number, home_city, gender, date_of_birth, has_booking_access) 
                                VALUES ('$admin_id', '$group_id', '$subgroup_id', '$user_id','$billing_entity_id', '$people_cid', '$people_name', '$people_contact', '$people_email', '$aadhar_card_number', '$home_city', '$gender', '$date_of_birth', '$booking_access')";
                    }
                    
                    if (mysqli_query($this->db, $query4) && mysqli_query($this->db, $query5)) {
                        $new_id = mysqli_insert_id($this->db);
                        $result = array(
                            'people_id' => $new_id,
                            'message' => 'Employee Added Successfully'
                        );
                
                        $response = array(
                            'success' => "1",
                            "error" => "",
                            "response" => $result
                        );
                    } else {
                        $error = mysqli_error($this->db);  
                        $response = array('success' => "0", 'error' => $error);
                    }
                
                }
                
            }
            
            $this->response($this->json($response), 200);


        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage() . " " . $e->getLine()
            );
            $this->response($this->json($response), 200);
        }
    }

    // View People
    private function viewPeople() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        if ($user_type == 'spoc')
            $admin_id = $this->checkEmployee($token_id);
        else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $people_id = $this->_request['people_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT
					*
					from people
					where id = '$people_id'");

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

    // Edit People
    // private function editPeople() {
    //     if ($this->get_request_method() != "POST") {
    //         $response = array(
    //             'success' => "0",
    //             'error' => "Method Not Acceptable"
    //         );
    //         $this->response($this->json($response), 406);
    //     }

    //     $token_id = $this->_request['access_token'];
    //     $user_type = $this->_request['user_type'];
    //     $admin_id = 0;

    //     if ($user_type == 'spoc')
    //         $admin_id = $this->checkEmployee($token_id);
    //     else {
    //         $admin = $this->checkAdmin($token_id);
    //         $admin_id = $admin['admin_id'];
    //     }
        
    //     $reporting_manager_id = $this->_request['reporting_manager_id']; // Spoc Id

    //     $people_id = $this->_request['people_id'];
    //     $people_cid = $this->_request['people_cid'];
    //     $people_name = $this->_request['people_name'];
    //     $people_contact = $this->_request['people_contact'];
    //     $people_email = $this->_request['people_email'];
    //     $spoc_id = $this->_request['spoc_id'];
    //     $is_active = $this->_request['is_active'];

    //     $date_of_birth = $this->_request['date_of_birth'];
    //     $gender = $this->_request['gender'];
    //     $home_city = $this->_request['home_city'];
    //     $aadhar_card_number = $this->_request['aadhar_card_number'];
    //     /*
    //      * $subgroup_id = $this->_request['subgroup_id'];
    //      * $group_id = $this->_request['group_id'];
    //      */
         
    //     $has_booking_access = $this->_request['has_booking_access'];
    //     $has_booking_access = json_decode($has_booking_access);
        
    //     $designation = $this->_request['designation_id'];
        
    //     $designation_name = $this->_request['designation_name'];
        
    //     $booking_access = '';
    //     foreach($has_booking_access as $access)
    //     {
    //         $booking_access .= $access.",";
    //     }
    //     $booking_access = rtrim($booking_access,",");

    //     try {
            
    //         $sql = mysqli_query($this->db, "SELECT id from people where (people_cid = '$people_cid' OR people_email = '$people_email') and id != '$people_id'");
    //         if (mysqli_num_rows($sql) > 0) {
    //             $this->sendErrorResponse("Employee with same Employee Id or Email Already Exist");
    //         }
            
    //         $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
    //         if (mysqli_num_rows($sqla) > 0) {
            
    //             if($reporting_manager_id){
    //                 $sqle = mysqli_query($this->db, "SELECT * from people where id = '$reporting_manager_id' and admin_id ='$admin_id' ");
    //                 $rlte = mysqli_fetch_array($sqle, MYSQLI_ASSOC);
                    
    //                 $people_email_rm = $rlte['people_email'];
    //                 $people_cid_rm = $rlte['people_cid'];
    //                 $people_name_rm = $rlte['people_name'];
    //                 $people_contact_rm = $rlte['people_contact'];
                    
    //                 $sqlg =  mysqli_query($this->db, "SELECT * from `group_authenticater`
    //                 where email = '$people_email_rm' ");
                    
                    
                    
                    
                    
    //                 if (mysqli_num_rows($sqlg) > 0) {
    //                     $rltg = mysqli_fetch_array($sqlg, MYSQLI_ASSOC);
    //                     $group_id = intval($rltg['group_id']);
    //                 }else{
    //                     $queryg1 = "INSERT into `groups` (admin_id,group_name) VALUES ('$admin_id','$people_name_rm')";
    //                     $group_id = mysqli_insert_id($this->db);
                        
                        
    //                     if (mysqli_query($this->db, $queryg1)) {
    //                         $group_id = mysqli_insert_id($this->db);
    //                     } else {
    //                         $error = mysqli_error($this->db);
    //                         $response = array(
    //                             'success' => "0",
    //                             'error' => "Error: $error"
    //                         );
    //                     }
                        
    //                     $queryg2 = "INSERT into group_authenticater (group_id, cid, name, contact_no, email, admin_id) VALUES ('$group_id','$people_cid_rm','$people_name_rm','$people_contact_rm','$people_email_rm', '$admin_id')";
                    
    //                     if (mysqli_query($this->db, $queryg2)) {
    //                         $new_id = mysqli_insert_id($this->db);
                            
    //                         mysqli_query($this->db, "update `groups` set authenticater_id ='$new_id' where id = '$group_id'");
    //                     } else {
    //                         $error = mysqli_error($this->db); 
    //                         $response = array('success' => "0", 'error' => $error);
    //                     }
    //                 }
                    
                    
                   
                    
    //                 $sqls =  mysqli_query($this->db, "SELECT subgroup_id,email from `subgroup_authenticater` 
    //                 where email = '$people_email_rm' ");
                
                 
                
                
    //                 if (mysqli_num_rows($sqls) > 0) {
    //                     $rlts = mysqli_fetch_array($sqls, MYSQLI_ASSOC);
    //                     $subgroup_id = intval($rlts['subgroup_id']);
                       
    //                 }else{
    //                     $querys1 = "INSERT into subgroups (admin_id, group_id, subgroup_name) VALUES ('$admin_id', '$group_id', '$people_name_rm')";
                        
    //                     if (mysqli_query($this->db, $querys1)) {
    //                         $subgroup_id = mysqli_insert_id($this->db);
    //                     } else {
    //                         $error = mysqli_error($this->db);
    //                         $response = array(
    //                             'success' => "0",
    //                             'error' => "Error: $error"
    //                         );
    //                     }
                        
    //                     $querys2 = "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, admin_id) VALUES ('$subgroup_id','$people_cid_rm','$people_name_rm','$people_contact_rm','$people_email_rm', '$admin_id')";
                        
    //                     if (mysqli_query($this->db, $querys2)) {
    //                         $new_id = mysqli_insert_id($this->db);
    //                         mysqli_query($this->db, "update `subgroups` set authenticater_id ='$new_id' where id = '$subgroup_id'");
    //                     } else {
    //                         $error = mysqli_error($this->db); 
    //                         $response = array('success' => "0", 'error' => $error);
    //                     }
    //                 }
    //             }
    //             else{
    //                 $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$spoc_id' ");
    //                 $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //                 $group_id = intval($rlt['group_id']);
    //                 $subgroup_id = intval($rlt['subgroup_id']);
    //             }
           
    //         }else{
    //             $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$spoc_id' ");
    //             $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //             $group_id = intval($rlt['group_id']);
    //             $subgroup_id = intval($rlt['subgroup_id']);
    //         }
            
            
            
            
            
    //         if ($designation) {

    //             $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
    //             if (mysqli_num_rows($sqla) > 0) {
    //                 if($reporting_manager_id){
    //                     $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
    //                             . "people_contact = '$people_contact', people_name='$people_name', "
    //                             . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
    //                             . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
    //                             . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',reporting_manager_id='$reporting_manager_id',is_self_approver=0 "
    //                             . "WHERE id = '$people_id'");
    //                 }else{
    //                     $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
    //                             . "people_contact = '$people_contact', people_name='$people_name', "
    //                             . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
    //                             . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
    //                             . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=1 "
    //                             . "WHERE id = '$people_id'");
    //                 }
    //             }else{
    //                 $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
    //                             . "people_contact = '$people_contact', people_name='$people_name', "
    //                             . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
    //                             . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
    //                             . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=0 "
    //                             . "WHERE id = '$people_id'");
    //             }
                        
    //         }else {
    //             $query3 = "INSERT INTO designations (admin_id, name) VALUES ('$admin_id', '$designation_name')";
            
    //             if (mysqli_query($this->db, $query3)) {
    //                 $designation = mysqli_insert_id($this->db);
                    
    //                 $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
    //                 if (mysqli_num_rows($sqla) > 0) {
    //                     if($reporting_manager_id){
    //                         $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
    //                             . "people_contact = '$people_contact', people_name='$people_name', "
    //                             . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
    //                             . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
    //                             . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',reporting_manager_id='$reporting_manager_id',is_self_approver=0 "
    //                             . "WHERE id = '$people_id'");
    //                     }else{
    //                         $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
    //                             . "people_contact = '$people_contact', people_name='$people_name', "
    //                             . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
    //                             . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
    //                             . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=1 "
    //                             . "WHERE id = '$people_id'");
    //                     }
    //                 }else{
    //                     $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
    //                             . "people_contact = '$people_contact', people_name='$people_name', "
    //                             . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
    //                             . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
    //                             . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=0 "
    //                             . "WHERE id = '$people_id'");
    //                 }
    //             }
                
    //         }

    //         $sql = mysqli_query($this->db, "SELECT id from tcs_taxi_employees where people_cid = '$people_cid' and admin_id = '$admin_id'");
    //         if (mysqli_num_rows($sql) > 0) 
    //         {
    //             $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //             $taxi_emp_id = $rlt['id'];
    //             //Update TCS Tax Employees
                
    //             $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
    //                 if (mysqli_num_rows($sqla) > 0) {
    //                     if($reporting_manager_id){
    //                         mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
    //                                 . "people_contact = '$people_contact', people_name='$people_name', "
    //                                 . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
    //                                 . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',reporting_manager_id='$reporting_manager_id',is_self_approver=0"
    //                                 . " WHERE id = '$taxi_emp_id'");
    //                     }else{
    //                         mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
    //                                 . "people_contact = '$people_contact', people_name='$people_name', "
    //                                 . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
    //                                 . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=1"
    //                                 . " WHERE id = '$taxi_emp_id'");
    //                     }
    //                 }else{
    //                     mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
    //                                 . "people_contact = '$people_contact', people_name='$people_name', "
    //                                 . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
    //                                 . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=0 "
    //                                 . " WHERE id = '$taxi_emp_id'");
    //                 }
                
    //             if(mysqli_error($this->db))
    //             {
    //                 $response = array('success' => "0", 'error' => 'Employee Updated, but Problem in Updating TCS Taxi Employees');
    //                 $this->response($this->json($response), 200);
    //             }
    //         }
    //         else
    //         {
    //             //Check Email and Update
    //             $sql = mysqli_query($this->db, "SELECT id from tcs_taxi_employees where people_email = '$people_email' and admin_id = '$admin_id'");
    //             if (mysqli_num_rows($sql) > 0) 
    //             {
    //                 $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //                 $taxi_emp_id = $rlt['id'];
    //                 //Update TCS Tax Employees
                    
    //                 $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
    //                 if (mysqli_num_rows($sqla) > 0) {
    //                     if($reporting_manager_id){
    //                         mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
    //                                 . "people_contact = '$people_contact', people_name='$people_name', "
    //                                 . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
    //                                 . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',reporting_manager_id='$reporting_manager_id',is_self_approver=0"
    //                                 . " WHERE id = '$taxi_emp_id'");
    //                     }else{
    //                         mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
    //                                 . "people_contact = '$people_contact', people_name='$people_name', "
    //                                 . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
    //                                 . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=1"
    //                                 . " WHERE id = '$taxi_emp_id'");
    //                     }
    //                 }else{
    //                     mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
    //                                 . "people_contact = '$people_contact', people_name='$people_name', "
    //                                 . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
    //                                 . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=0"
    //                                 . " WHERE id = '$taxi_emp_id'");
    //                 }

    //                 if(mysqli_error($this->db))
    //                 {
    //                     $response = array('success' => "0", 'error' => 'Employee Updated, but Problem in Updating TCS Taxi Employees');
    //                     $this->response($this->json($response), 200);
    //                 }
    //             }
    //             else
    //             {
    //                 //Insert New Taxi Employee 
                    
    //                  $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
    //                 if (mysqli_num_rows($sqla) > 0) {
    //                     if($reporting_manager_id){
    //                         mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,"
    //                              . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
    //                              . "home_city,gender,date_of_birth,has_booking_access,designation,reporting_manager_id,is_self_approver) "
    //                              . "VALUES ('$admin_id','$group_id','$subgroup_id','$spoc_id','$people_cid',"
    //                              . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
    //                              . "'$home_city','$gender','$date_of_birth','$booking_access','$designation','$reporting_manager_id',0)");
    //                     }else{
    //                         mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,"
    //                              . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
    //                              . "home_city,gender,date_of_birth,has_booking_access,designation,is_self_approver) "
    //                              . "VALUES ('$admin_id','$group_id','$subgroup_id','$spoc_id','$people_cid',"
    //                              . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
    //                              . "'$home_city','$gender','$date_of_birth','$booking_access','$designation',1)");
    //                     }
    //                 }else{
    //                     mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,"
    //                              . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
    //                              . "home_city,gender,date_of_birth,has_booking_access,designation,is_self_approver) "
    //                              . "VALUES ('$admin_id','$group_id','$subgroup_id','$spoc_id','$people_cid',"
    //                              . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
    //                              . "'$home_city','$gender','$date_of_birth','$booking_access','$designation',0)");
    //                 }

    //                  if(mysqli_error($this->db))
    //                  {
    //                      $response = array('success' => "0", 'error' => 'Employee Updated, but Problem in Adding TCS Taxi Employees');
    //                      $this->response($this->json($response), 200);
    //                  }
    //             }
    //         }

    //         //$query11 = mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', people_contact = '$people_contact', people_name='$people_name', people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth' WHERE id = '$people_id'");
    //         if ($query) {
    //             $sqlp = mysqli_query($this->db, "SELECT p.*, g.group_name, sg.subgroup_name,
				// 	s.user_name `spoc_name` from people `p`
				// 	left join `groups` `g` on p.group_id = g.id
				// 	left join subgroups `sg` on p.subgroup_id = sg.id
				// 	left join users `s` on p.user_id = s.id
				// 	where p.id ='$people_id'");

    //             $people_details = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
    //             $result = array(
    //                 'people_id' => $people_id,
    //                 'message' => 'Employee Updated Successfully',
    //                 'People' => $people_details
    //             );
    //             $success = array(
    //                 'success' => "1",
    //                 "error" => "",
    //                 "response" => $result
    //             );

    //             $this->response($this->json($success), 200);
    //         } else {
    //             $response = array(
    //                 'success' => "0",
    //                 'error' => 'Could not edit!!'
    //             );
    //             $this->response($this->json($response), 200);
    //         }
    //     } catch (Exception $e) {
    //         $response = array(
    //             'success' => "0",
    //             'error' => $e->getMessage()
    //         );
    //         $this->response($this->json($response), 200);
    //     }
    // }
    
    private function editPeople() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        if ($user_type == 'spoc')
            $admin_id = $this->checkEmployee($token_id);
        else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
            $sq = mysqli_query($this->db, "select al.id `admin_login_id` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");
            if (mysqli_num_rows($sq) > 0) {
                $admin = mysqli_fetch_array($sq, MYSQLI_ASSOC);
                $admin_login_id=$admin['admin_login_id'];
            }
        }
        
        $reporting_manager_id = $this->_request['reporting_manager_id']; // Spoc Id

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
        /*
         * $subgroup_id = $this->_request['subgroup_id'];
         * $group_id = $this->_request['group_id'];
         */
         
        $has_booking_access = $this->_request['has_booking_access'];
        $has_booking_access = json_decode($has_booking_access);
        
        $designation = $this->_request['designation_id'];
        
        $designation_name = $this->_request['designation_name'];
        $billing_entity_id = $this->_request['billing_entity_id'];
        
        $booking_access = '';
        foreach($has_booking_access as $access)
        {
            $booking_access .= $access.",";
        }
        $booking_access = rtrim($booking_access,",");

        try {
            $sql1 = mysqli_query($this->db, "SELECT id from people where people_cid = '$people_cid' and id != '$people_id' LIMIT 1");
            if (mysqli_num_rows($sql1) > 0) {
                $this->sendErrorResponse("Employee with same Employee Id Already Exist");
            }
            
            $sql = mysqli_query($this->db, "SELECT id from people where (people_cid = '$people_cid' OR people_email = '$people_email') and id != '$people_id'");
            if (mysqli_num_rows($sql) > 0) {
                $this->sendErrorResponse("Employee with same Employee Id or Email Already Exist");
            }
            
            $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
            if (mysqli_num_rows($sqla) > 0) {
            
                if($reporting_manager_id){
                    $sqle = mysqli_query($this->db, "SELECT * from people where id = '$reporting_manager_id' and admin_id ='$admin_id' ");
                    $rlte = mysqli_fetch_array($sqle, MYSQLI_ASSOC);
                    
                    $people_email_rm = $rlte['people_email'];
                    $people_cid_rm = $rlte['people_cid'];
                    $people_name_rm = $rlte['people_name'];
                    $people_contact_rm = $rlte['people_contact'];
                    
                    $sqlg =  mysqli_query($this->db, "SELECT * from `group_authenticater`
                    where email = '$people_email_rm' ");
                    
                    
                    
                    
                    
                    if (mysqli_num_rows($sqlg) > 0) {
                        $rltg = mysqli_fetch_array($sqlg, MYSQLI_ASSOC);
                        $group_id = intval($rltg['group_id']);
                    }else{
                        $queryg1 = "INSERT into `groups` (admin_id,group_name) VALUES ('$admin_id','$people_name_rm')";
                        $group_id = mysqli_insert_id($this->db);
                        
                        
                        if (mysqli_query($this->db, $queryg1)) {
                            $group_id = mysqli_insert_id($this->db);
                        } else {
                            $error = mysqli_error($this->db);
                            $response = array(
                                'success' => "0",
                                'error' => "Error: $error"
                            );
                        }
                        
                        $queryg2 = "INSERT into group_authenticater (group_id, cid, name, contact_no, email, admin_id) VALUES ('$group_id','$people_cid_rm','$people_name_rm','$people_contact_rm','$people_email_rm', '$admin_id')";
                    
                        if (mysqli_query($this->db, $queryg2)) {
                            $new_id = mysqli_insert_id($this->db);
                            
                            mysqli_query($this->db, "update `groups` set authenticater_id ='$new_id' where id = '$group_id'");
                        } else {
                            $error = mysqli_error($this->db); 
                            $response = array('success' => "0", 'error' => $error);
                        }
                    }
                    
                    
                   
                    
                    $sqls =  mysqli_query($this->db, "SELECT subgroup_id,email from `subgroup_authenticater` 
                    where email = '$people_email_rm' ");
                
                 
                
                
                    if (mysqli_num_rows($sqls) > 0) {
                        $rlts = mysqli_fetch_array($sqls, MYSQLI_ASSOC);
                        $subgroup_id = intval($rlts['subgroup_id']);
                       
                    }else{
                        $querys1 = "INSERT into subgroups (admin_id, group_id, subgroup_name) VALUES ('$admin_id', '$group_id', '$people_name_rm')";
                        
                        if (mysqli_query($this->db, $querys1)) {
                            $subgroup_id = mysqli_insert_id($this->db);
                        } else {
                            $error = mysqli_error($this->db);
                            $response = array(
                                'success' => "0",
                                'error' => "Error: $error"
                            );
                        }
                        
                        $querys2 = "INSERT into subgroup_authenticater (subgroup_id, cid, name, contact_no, email, admin_id) VALUES ('$subgroup_id','$people_cid_rm','$people_name_rm','$people_contact_rm','$people_email_rm', '$admin_id')";
                        
                        if (mysqli_query($this->db, $querys2)) {
                            $new_id = mysqli_insert_id($this->db);
                            mysqli_query($this->db, "update `subgroups` set authenticater_id ='$new_id' where id = '$subgroup_id'");
                        } else {
                            $error = mysqli_error($this->db); 
                            $response = array('success' => "0", 'error' => $error);
                        }
                    }
                }
                else{
                    $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$spoc_id' ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $group_id = intval($rlt['group_id']);
                    $subgroup_id = intval($rlt['subgroup_id']);
                }
           
            }else{
                $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$spoc_id' ");
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $group_id = intval($rlt['group_id']);
                $subgroup_id = intval($rlt['subgroup_id']);
            }
            
            if ($designation) {

                $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
            
                if (mysqli_num_rows($sqla) > 0) {
                    if($reporting_manager_id){
                        $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',reporting_manager_id='$reporting_manager_id',is_self_approver=0,modified_by='$admin_login_id' "
                                . "WHERE id = '$people_id'");
                    }else{
                        $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=1,modified_by='$admin_login_id' "
                                . "WHERE id = '$people_id'");
                    }
                }else{
                    $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=0,modified_by='$admin_login_id' "
                                . "WHERE id = '$people_id'");
                }
                        
            }else {
                
                if($designation_name){
                    $query3 = "INSERT INTO designations (admin_id, name) VALUES ('$admin_id', '$designation_name')";
                
                    if (mysqli_query($this->db, $query3)) {
                        $designation = mysqli_insert_id($this->db);
                        
                        $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
                 
                
                        if (mysqli_num_rows($sqla) > 0) {
                            if($reporting_manager_id){
                                $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                    . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',reporting_manager_id='$reporting_manager_id',is_self_approver=0,modified_by='$admin_login_id' "
                                    . "WHERE id = '$people_id'");
                            }else{
                                $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                    . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=1,modified_by='$admin_login_id' "
                                    . "WHERE id = '$people_id'");
                            }
                        }else{
                            $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                    . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=0,modified_by='$admin_login_id' "
                                    . "WHERE id = '$people_id'");
                        }
                    }
                }else{
                    $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
                 
                
                        if (mysqli_num_rows($sqla) > 0) {
                            if($reporting_manager_id){
                                $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                    . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',reporting_manager_id='$reporting_manager_id',is_self_approver=0,modified_by='$admin_login_id' "
                                    . "WHERE id = '$people_id'");
                            }else{
                                $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                    . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',is_self_approver=1,modified_by='$admin_login_id' "
                                    . "WHERE id = '$people_id'");
                            }
                        }else{
                            $query = mysqli_query($this->db, "UPDATE people SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',"
                                    . "group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',is_self_approver=0,modified_by='$admin_login_id' "
                                    . "WHERE id = '$people_id'");
                        }
                    
                }
                
            }

            $sql = mysqli_query($this->db, "SELECT id from tcs_taxi_employees where people_cid = '$people_cid' and admin_id = '$admin_id'");
            if (mysqli_num_rows($sql) > 0) 
            {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $taxi_emp_id = $rlt['id'];
                //Update TCS Tax Employees
                
                $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
                if($designation){
                    if (mysqli_num_rows($sqla) > 0) {
                        if($reporting_manager_id){
                            mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',reporting_manager_id='$reporting_manager_id',is_self_approver=0,is_active='$is_active'"
                                    . " WHERE id = '$taxi_emp_id'");
                        }else{
                            mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=1,is_active='$is_active'"
                                    . " WHERE id = '$taxi_emp_id'");
                        }
                    }else{
                        mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=0,is_active='$is_active' "
                                    . " WHERE id = '$taxi_emp_id'");
                    }
                }else{
                    if (mysqli_num_rows($sqla) > 0) {
                        if($reporting_manager_id){
                            mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name', billing_entity_id='$billing_entity_id',"
                                    . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',reporting_manager_id='$reporting_manager_id',is_self_approver=0,is_active='$is_active'"
                                    . " WHERE id = '$taxi_emp_id'");
                        }else{
                            mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                    . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',is_self_approver=1,is_active='$is_active'"
                                    . " WHERE id = '$taxi_emp_id'");
                        }
                    }else{
                        mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                    . "people_contact = '$people_contact', people_name='$people_name', billing_entity_id='$billing_entity_id',"
                                    . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                    . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',is_self_approver=0,is_active='$is_active' "
                                    . " WHERE id = '$taxi_emp_id'");
                    }
                }
            
                    
                
                if(mysqli_error($this->db))
                {
                    $response = array('success' => "0", 'error' => 'Employee Updated, but Problem in Updating TCS Taxi Employees');
                    $this->response($this->json($response), 200);
                }
            }
            else
            {
                //Check Email and Update
                $sql = mysqli_query($this->db, "SELECT id from tcs_taxi_employees where people_email = '$people_email' and admin_id = '$admin_id'");
                if (mysqli_num_rows($sql) > 0) 
                {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $taxi_emp_id = $rlt['id'];
                    //Update TCS Tax Employees
                    
                    $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
             
                    if($designation){
                        if (mysqli_num_rows($sqla) > 0) {
                            if($reporting_manager_id){
                                mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                        . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                        . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                        . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',reporting_manager_id='$reporting_manager_id',is_self_approver=0,is_active='$is_active'"
                                        . " WHERE id = '$taxi_emp_id'");
                            }else{
                                mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                        . "people_contact = '$people_contact', people_name='$people_name', billing_entity_id='$billing_entity_id',"
                                        . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                        . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=1,is_active='$is_active'"
                                        . " WHERE id = '$taxi_emp_id'");
                            }
                        }else{
                            mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                        . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                        . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                        . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',designation ='$designation',is_self_approver=0,is_active='$is_active'"
                                        . " WHERE id = '$taxi_emp_id'");
                        }
                    }else{
                        if (mysqli_num_rows($sqla) > 0) {
                            if($reporting_manager_id){
                                mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                        . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                        . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                        . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',reporting_manager_id='$reporting_manager_id',is_self_approver=0,is_active='$is_active'"
                                        . " WHERE id = '$taxi_emp_id'");
                            }else{
                                mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                        . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                        . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                        . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',is_self_approver=1,is_active='$is_active'"
                                        . " WHERE id = '$taxi_emp_id'");
                            }
                        }else{
                            mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', "
                                        . "people_contact = '$people_contact', people_name='$people_name',billing_entity_id='$billing_entity_id', "
                                        . "people_email = '$people_email', aadhar_card_number='$aadhar_card_number',"
                                        . "home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth',has_booking_access='$booking_access',is_self_approver=0,is_active='$is_active'"
                                        . " WHERE id = '$taxi_emp_id'");
                        }
                    }
                    

                    if(mysqli_error($this->db))
                    {
                        $response = array('success' => "0", 'error' => 'Employee Updated, but Problem in Updating TCS Taxi Employees');
                        $this->response($this->json($response), 200);
                    }
                }
                else
                {
                    //Insert New Taxi Employee 
                    
                    $sqla = mysqli_query($this->db, "SELECT has_reporting_manager from admins where id ='$admin_id' and has_reporting_manager = 1 ");
                    
                    if($designation){
                        if (mysqli_num_rows($sqla) > 0) {
                            if($reporting_manager_id){
                                mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,billing_entity_id,"
                                     . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
                                     . "home_city,gender,date_of_birth,has_booking_access,designation,reporting_manager_id,is_self_approver) "
                                     . "VALUES ('$admin_id','$group_id','$subgroup_id','$billing_entity_id','$spoc_id','$people_cid',"
                                     . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
                                     . "'$home_city','$gender','$date_of_birth','$booking_access','$designation','$reporting_manager_id',0)");
                            }else{
                                mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,billing_entity_id,"
                                     . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
                                     . "home_city,gender,date_of_birth,has_booking_access,designation,is_self_approver) "
                                     . "VALUES ('$admin_id','$group_id','$subgroup_id','$billing_entity_id','$spoc_id','$people_cid',"
                                     . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
                                     . "'$home_city','$gender','$date_of_birth','$booking_access','$designation',1)");
                            }
                        }else{
                            mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,billing_entity_id,"
                                     . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
                                     . "home_city,gender,date_of_birth,has_booking_access,designation,is_self_approver) "
                                     . "VALUES ('$admin_id','$group_id','$subgroup_id','$billing_entity_id','$spoc_id','$people_cid',"
                                     . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
                                     . "'$home_city','$gender','$date_of_birth','$booking_access','$designation',0)");
                        }
            
                    }else{
                        if (mysqli_num_rows($sqla) > 0) {
                            if($reporting_manager_id){
                                mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,billing_entity_id,"
                                     . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
                                     . "home_city,gender,date_of_birth,has_booking_access,reporting_manager_id,is_self_approver) "
                                     . "VALUES ('$admin_id','$group_id','$subgroup_id','$billing_entity_id','$spoc_id','$people_cid',"
                                     . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
                                     . "'$home_city','$gender','$date_of_birth','$booking_access','$reporting_manager_id',0)");
                            }else{
                                mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,billing_entity_id,"
                                     . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
                                     . "home_city,gender,date_of_birth,has_booking_access,is_self_approver) "
                                     . "VALUES ('$admin_id','$group_id','$subgroup_id','$billing_entity_id','$spoc_id','$people_cid',"
                                     . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
                                     . "'$home_city','$gender','$date_of_birth','$booking_access',1)");
                            }
                        }else{
                            mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,billing_entity_id,"
                                     . "user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,"
                                     . "home_city,gender,date_of_birth,has_booking_access,is_self_approver) "
                                     . "VALUES ('$admin_id','$group_id','$subgroup_id','$billing_entity_id','$spoc_id','$people_cid',"
                                     . "'$people_name', '$people_contact','$people_email','$aadhar_card_number',"
                                     . "'$home_city','$gender','$date_of_birth','$booking_access',0)");
                        }
                    }

                     if(mysqli_error($this->db))
                     {
                         $response = array('success' => "0", 'error' => 'Employee Updated, but Problem in Adding TCS Taxi Employees');
                         $this->response($this->json($response), 200);
                     }
                }
            }

            //$query11 = mysqli_query($this->db, "UPDATE tcs_taxi_employees SET people_cid = '$people_cid', people_contact = '$people_contact', people_name='$people_name', people_email = '$people_email', user_id = '$spoc_id', subgroup_id='$subgroup_id',group_id='$group_id',is_active='$is_active',aadhar_card_number='$aadhar_card_number',home_city='$home_city',gender='$gender',date_of_birth='$date_of_birth' WHERE id = '$people_id'");
            if ($query) {
                $sqlp = mysqli_query($this->db, "SELECT p.*, g.group_name, sg.subgroup_name,
					s.user_name `spoc_name` from people `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id
					where p.id ='$people_id'");

                $people_details = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                $result = array(
                    'people_id' => $people_id,
                    'message' => 'Employee Updated Successfully',
                    'People' => $people_details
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
                    'error' => 'Could not edit!!'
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

    // Delete People
    private function deletePeople() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $people_id = $this->_request['people_id'];

        try {
            $query = mysqli_query($this->db, "DELETE FROM people WHERE id = $people_id");

            if ($query) {
                $result = array(
                    'people_id' => $people_id,
                    'message' => 'Employee Deleted Successfully'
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
                    'error' => mysqli_error($this->db)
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

    // *********************************************************************************************************************//
    // Sub-Group Auth (Level 1)
    // **************************************************************************************************//
    private function authonelogin() {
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

        try {
            // Input validations
            if (!empty($username) and!empty($password)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $sql = mysqli_query($this->db, "SELECT sa.*, sg.budget, sg.is_radio, sg.is_local, sg.is_outstation, sg.is_bus, sg.is_train, sg.is_hotel, sg.is_flight, sg.is_frro, a.has_auth_level, a.has_assessment_codes, a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from subgroup_authenticater `sa` left join subgroups `sg` on sa.subgroup_id = sg.id left join admins `a` on sa.admin_id=a.id where sa.status = 1 and sa.email = '$username' AND sa.password = '$enc_pwd' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];
                        if ($result['status'] == '0') {
                            $response = array(
                                'success' => "0",
                                "error" => "You are not allowed to login into system"
                            );
                            $this->response($this->json($response), 200);
                        }

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "INSERT into subgroup_authenticater_acess_tokens (subgroup_authenticater_id, access_token) VALUES ('$user_id', '$token')");
                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Username"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username and Password"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function authonelogout() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkAuthone($token_id);

        try {
            mysqli_query($this->db, "DELETE from subgroup_authenticater_acess_tokens  where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$user_id' LIMIT 1");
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

    private function authtwologin() {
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

        try {
            if (!empty($username) and!empty($password)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $sql = mysqli_query($this->db, "SELECT ga.*, g.budget, g.is_radio, g.is_local, g.is_outstation, g.is_bus, g.is_train, a.has_auth_level, a.has_assessment_codes, a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from group_authenticater `ga` left join `groups` `g` on ga.group_id = g.id left join admins `a` on g.admin_id=a.id where ga.email = '$username' AND ga.password = '$enc_pwd' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "INSERT into group_authenticater_access_tokens (group_authenticater_id, access_token) VALUES ('$user_id', '$token')");
                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Username"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username and Password"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function authtwologout() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkAuthtwo($token_id);

        try {
            mysqli_query($this->db, "DELETE from group_authenticater_access_tokens where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from group_authenticater where id = '$user_id' LIMIT 1");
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

    private function taxivaxiforgot() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];

        $password = randomPassword();
        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $sql = mysqli_query($this->db, "SELECT * from taxivaxi_admins where email = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        $tsql = mysqli_query($this->db,"SELECT * from taxivaxi_admins where email = '$username'");
                        $tresult = mysqli_fetch_array($tsql, MYSQLI_ASSOC);
                        $tpassword = $tresult['password'];
                        mysqli_query($this->db, "UPDATE taxivaxi_admins set old_password = '$tpassword' where email = '$username'");
                        mysqli_query($this->db, "UPDATE taxivaxi_admins set password = '$enc_pwd' where email = '$username'");

                        $details['name'] = $result['username'];
                        $admin_name = $details['name'];
                        $details['password'] = $password;
                        $details['login_type'] = 'TaxiVaxi Agent';
                        $details['url'] = "https://".$_SERVER['SERVER_NAME']."/taxivaxi/login";

                        $mail_body = forgotPasswordMail($details);
                         $this->sendAsyncEmail("sendEmail",$result['email'], "Password Reset Successfully | $admin_name", $mail_body,"",'bookings@cotrav.co',"","","");

                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                            'error' => "$username is not registered in our system. Please contact your System Administrator."
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Email"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Email ID"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function spocforgot() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];

        $password = randomPassword();
        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $sql = mysqli_query($this->db, "SELECT * from users where username = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];
                        $user_password = $result['password'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "UPDATE users set old_password = '$user_password' where username = '$username'");
                        mysqli_query($this->db, "UPDATE users set password = '$enc_pwd' where username = '$username'");

                        $details['name'] = $result['user_name'];
                        $details['password'] = $password;
                        $details['login_type'] = 'SPOC/User';
                        $details['url'] = "https://".$_SERVER['SERVER_NAME']."/login";

                        $mail_body = forgotPasswordMail($details);
                         $this->sendAsyncEmail("sendEmail",$result['email'], "Password Reset | ".$details['name']." | ".$details['login_type'], $mail_body,"",'bookings@cotrav.co',"","","");

                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                            'error' => "Not such Email exisis with us!!"
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Username"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username/Email"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function adminforgot() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];

        $password = randomPassword();
        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $sql = mysqli_query($this->db, "SELECT * from admin_logins where email = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];
                        $user_password = $result['password'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "UPDATE admin_logins set old_password = '$user_password' where email = '$username'");
                        mysqli_query($this->db, "UPDATE admin_logins set password = '$enc_pwd' where email = '$username'");

                        $details['name'] = $result['name'];
                        $details['password'] = $password;
                        $details['login_type'] = 'Admin';
                        $details['url'] = "https://".$_SERVER['SERVER_NAME']."/login";

                        $mail_body = forgotPasswordMail($details);
                        $this->sendAsyncEmail("sendEmail",$result['email'], "Password Reset | ".$details['name']." | ".$details['login_type'], $mail_body,"",'bookings@cotrav.co',"","","");

                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                            'error' => "Not such Email exisis with us!!"
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Email"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username/Email"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function authoneforgot() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];

        $password = randomPassword();
        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $sql = mysqli_query($this->db, "SELECT * from subgroup_authenticater where email = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];
                        $user_password = $result['password'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "UPDATE subgroup_authenticater set old_password = '$user_password' where email = '$username'");
                        mysqli_query($this->db, "UPDATE subgroup_authenticater set password = '$enc_pwd' where email = '$username'");

                        $details['name'] = $result['name'];
                        $details['password'] = $password;
                        $details['login_type'] = 'Approver1';
                        $details['url'] = "https://".$_SERVER['SERVER_NAME']."/login";

                        $mail_body = forgotPasswordMail($details);
                        $this->sendAsyncEmail("sendEmail",$result['email'], "Password Reset | ".$details['name']." | ".$details['login_type'], $mail_body,"",'bookings@cotrav.co',"","","");

                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                            'error' => "Not such Email exisis with us!!"
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Username"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username/Email"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function authtwoforgot() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];

        $password = randomPassword();
        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $sql = mysqli_query($this->db, "SELECT * from group_authenticater where email = '$username' LIMIT 1");

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];
                        $user_password = $result['password'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "UPDATE group_authenticater set old_password = '$user_password' where email = '$username'");
                        mysqli_query($this->db, "UPDATE group_authenticater set password = '$enc_pwd' where email = '$username'");

                        $details['name'] = $result['name'];
                        $details['password'] = $password;
                        $details['login_type'] = 'Approver2';
                        $details['url'] = "https://".$_SERVER['SERVER_NAME']."/login";

                        $mail_body = forgotPasswordMail($details);
                        $this->sendAsyncEmail("sendEmail",$result['email'], "Password Reset | ".$details['name']." | ".$details['login_type'], $mail_body,"",'bookings@cotrav.co',"","","");

                        $result = array(
                            'access_token' => $token,
                            'user' => $result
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
                            'error' => "Not such Email exisis with us!!"
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array(
                        'success' => "0",
                        "error" => "Invalid Username"
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Username/Email"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    // *********************************************************************************************************************//
    // Taxivaxi Portal
    // **************************************************************************************************//
    private function taxivaxilogin() {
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
        $http_user_agent = $this->_request['http_user_agent'];
        $ip = $this->_request['ip'];

        $enc_pwd = md5($password);

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username) and!empty($password)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $query = "SELECT * from taxivaxi_admins where email = '$username' AND password = '$enc_pwd' AND status = 1 LIMIT 1";
                    $sql = mysqli_query($this->db, $query);

                    //$response = array('success' => "0", 'error' => mysqli_error($this->db));
                    //$this->response($this->json($response), 200);

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "INSERT into taxivaxi_admins_access_tokens (taxivaxi_admin_id, access_token, http_user_agent, ip) VALUES ('$user_id', '$token','$http_user_agent','$ip')");
                        //mysqli_query($this->db, "SET SESSION `@user_type` = 'taxivaxi', `@user_id`='$user_id'");
                        $result = array('access_token' => $token, 'user' => $result);
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    } else {
                        $response = array('success' => "0", 'error' => "Invalid Username or Password");
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array('success' => "0", "error" => "Invalid Username");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", "error" => "Please Enter Username and Password");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }

        // If invalid inputs "Bad Request" status message and reason
        $response = array('success' => "0", "error" => "Please Enter Username and Password");
        $this->response($this->json($response), 200);
    }
    
    private function taxivaxiloginwithotp() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status

        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $username = $this->_request['username'];
        
        $http_user_agent = $this->_request['http_user_agent'];
        $ip = $this->_request['ip'];
        
        $validation_code = mt_rand(1000, 9999);

        //Temporary
        $validation_code = 1234;


        

        $token = uniqid(mt_rand(), true);
        $token = md5(uniqid(mt_rand(), true));

        try {
            // Input validations
            if (!empty($username)) {
                if (filter_var($username, FILTER_VALIDATE_EMAIL)) {

                    $query = "SELECT * from taxivaxi_admins where email = '$username' LIMIT 1";
                    $sql = mysqli_query($this->db, $query);

                    //$response = array('success' => "0", 'error' => mysqli_error($this->db));
                    //$this->response($this->json($response), 200);

                    if (mysqli_num_rows($sql) > 0) {
                        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $user_id = $result['id'];

                        if ($result['logo'] != NULL && $result['logo'] != "") {
                            $base_url = BASE_URL . "images/users/";
                            $img_url = $base_url . $result['logo'];
                            $result['logo'] = $img_url;
                        } else
                            $result['logo'] = "";
                        // If success everythig is good send header as "OK" and user details
                        mysqli_query($this->db, "INSERT into taxivaxi_admins_access_tokens (taxivaxi_admin_id, access_token, http_user_agent, ip) VALUES ('$user_id', '$token','$http_user_agent','$ip')");
                        //mysqli_query($this->db, "SET SESSION `@user_type` = 'taxivaxi', `@user_id`='$user_id'");
                        
                        // $body = "Dear " . $rlt2['username'] . ",<br><br>Welcome to Cotrav!!!<br><br><strong>$validation_code</strong> is One Time Password to access your profile and bookings on Cotrav Portal.<br><br>Regards,<br>Cotrav Team";
                        // sendCotravEmail($username, "Cotrav | Verify Your Email", $body, "bookings@cotrav.co");
                        
                        $result['validation_code'] = $validation_code;
                    
                        $result = array('access_token' => $token, 'user' => $result);
                        $success = array('success' => "1", "error" => "", "response" => $result);
                        $this->response($this->json($success), 200);
                    } else {
                        $response = array('success' => "0", 'error' => "Invalid Username");
                        $this->response($this->json($response), 200);
                    }
                } else {
                    $response = array('success' => "0", "error" => "Invalid Username");
                    $this->response($this->json($response), 200);
                }
            } else {
                $response = array('success' => "0", "error" => "Please Enter Username");
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }

        // If invalid inputs "Bad Request" status message and reason
        $response = array('success' => "0", "error" => "Please Enter Username and Password");
        $this->response($this->json($response), 200);
    }

    private function taxivaxilogout() {
        $token_id = $this->_request['access_token'];
        $user_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            mysqli_query($this->db, "DELETE from taxivaxi_admins_access_tokens  where access_token = '$token_id'");
            $sql = mysqli_query($this->db, "select * from taxivaxi_admins where id = '$user_id' LIMIT 1");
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

    private function _addTaxi($operator_id, $taxi_reg_no, $taxi_model_id, $taxi_type_id) {
        $sql = mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id') ON DUPLICATE KEY UPDATE taxi_model_id='$taxi_model_id'");
        $taxi_id = mysqli_insert_id($this->db);
        if (!$taxi_id)
            return 0;
        else
            return $taxi_id;
    }

    private function _addDriver($operator_id, $driver_name, $driver_contact) {
        $sql = mysqli_query($this->db, "INSERT INTO operator_drivers (operator_id, driver_name, driver_contact) VALUES ('$operator_id','$driver_name','$driver_contact') ON DUPLICATE KEY UPDATE driver_name='$driver_name'");
        $driver_id = mysqli_insert_id($this->db);
        if (!$driver_id)
            return 0;
        else
            return $driver_id;
    }

    private function reportOperatorIssue() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $operator_issue_description = $this->_request['operator_issue_description'];
        $operator_penalty = $this->_request['operator_penalty'];

        try {
            mysqli_query($this->db, "UPDATE bookings SET
					operator_issue_description='$operator_issue_description',
					operator_penalty='$operator_penalty',
					has_operator_issue=1
					where id='$booking_id'");

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Update Successfully"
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

    // -----------------------------------------Utility-----------------------------------//
    private function getAllCities() {
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];

        if ($user == "Taxivaxi") {
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
            $query = "select cities.*,s.name state from cities
            left join states s on s.id=cities.state_id where cities.is_active_for_other_service=1 
            order by cities.name";
        } elseif ($user == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $auth_id = $admin['admin_id'];
            $query = "select cities.*,s.name from cities 
            left join states s on s.id=cities.state_id
            where cities.id in (select rates.city_id from rates where rates.admin_id = '$auth_id') AND cities.is_active_for_other_service=1 ORDER BY cities.name";
        } elseif($user == 'spoc')  {
            $employee_id = $this->checkEmployee($token_id);
            $sql3 = mysqli_query($this->db, "SELECT admin_id FROM users where id='$employee_id'");
            $result3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
            $admin_id = $result3['admin_id'];
            $query = "select cities.*,s.name from cities
            left join states s on s.id=cities.state_id
            where cities.id in (select rates.city_id from rates where rates.admin_id = '$admin_id') AND cities.is_active_for_other_service=1 ORDER BY cities.name";
        }else{
            $query = "select cities.*,s.name state from cities
            left join states s on s.id=cities.state_id where cities.is_active_for_other_service=1 
            order by cities.name";
        }

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Cities' => $result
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
                    'error' => 'No Result Found'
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

    private function getAllCountries() {
        $token_id = $this->_request['access_token'];

        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $query = "SELECT id, country_name,isd_code,country_code from countries order by country_name";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Countries' => $result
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
                    'error' => 'No Result Found'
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

    private function getAllAssessmentCities() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = $this->_request['admin_id'];

        //Authenticate User with user_type
        switch ($user_type) {
            case 'spoc': {
                    $auth_id = $this->checkEmployee($token_id);
                    break;
                }
            case 'taxivaxi': {
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
        }

        $query = "SELECT * from assessment_cities where admin_id = '$admin_id'";

        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Cities' => $result);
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

    private function getAllTaxiTypes() {
        $token_id = $this->_request['access_token'];
        // $employee_id = $this->checkEmployee($token_id);

        $admin_id = $this->_request['admin_id'];

        try {
            $sql = mysqli_query($this->db, "select * from taxi_types");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array(
                    'access_token' => $token_id,
                    'TaxiTypes' => $result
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
                    'error' => 'No Result Found'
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

    private function getRateByCityAndTaxi() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        if ($user_type != 'Taxivaxi')
            $employee_id = $this->checkEmployee($token_id);
        $city_id = $this->_request['city_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];
        $admin_id = $this->_request['admin_id'];
        $tour_type = $this->_request['tour_type'];
        try {
            $query = "select * from rates  where city_id='$city_id' and taxi_type_id='$taxi_type_id' and admin_id='$admin_id' and tour_type = '$tour_type' AND active_till > now()";
            if($user_type != 'Taxivaxi')
                $query = "select * from rates  where city_id='$city_id' and taxi_type_id='$taxi_type_id' and admin_id='$admin_id' and tour_type = '$tour_type' AND is_active = 1";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Pkages' => $result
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
                    'error' => 'No Result Found'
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

    public function invoiceStatusBilled() {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $tour_type = $this->_request['tour_type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_count = count(explode(",", $invoice_ids));

        $sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM invoice WHERE id IN(" . $invoice_ids . ")";
        $sql = mysqli_query($this->db, $sql_query2);
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $sum_amount = $result['sub_total'];

        $bk_id = intval(explode(",", $booking_ids)[0]);
        $sql_query3 = "SELECT b.admin_id, a.corporate_code, be.id `billing_entity_id` 
        FROM bookings `b` 
        LEFT JOIN admins `a` ON b.admin_id = a.id 
        LEFT JOIN billing_entities `be` ON be.entity_name = b.billing_entity
        WHERE b.id='$bk_id' LIMIT 1";
        $sql3 = mysqli_query($this->db, $sql_query3);
        $result3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $admin_id = intval($result3['admin_id']);
        $corporate_code = $result3['corporate_code'];
        $billing_entity_id = $result3['billing_entity_id'];

        $po_date = date('Y-m-d', time());
        $po_number = '';

        if ($admin_id == '24') { // HCL
            $po_number = '7000044318';
            $po_date = '2017-12-06';
        }

        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id, invoice_count, po_number, po_date, billing_entity_id) VALUES ('$invoice_ids', '$booking_ids', '$sum_amount', '$tour_type', '$admin_id', '$invoice_count','$po_number','$po_date','$billing_entity_id')");
        $bill_id = (string) mysqli_insert_id($this->db);
        $b_id = intval($bill_id);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($b_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $sql_query = "UPDATE invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);

        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result['sub_total'],
            "bill_id" => $bill_ref_no
        );
        $this->response($this->json($success), 200);
    }

    public function businvoiceStatusBilled() {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM bus_invoice WHERE id IN(" . $invoice_ids . ")";
        $sql = mysqli_query($this->db, $sql_query2);
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $sum_amount = $result['sub_total'];

        $bk_id = explode(",", $booking_ids)[0];
        $sql_query3 = "SELECT b.admin_id, a.corporate_code FROM bus_bookings `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bk_id'";
        $sql3 = mysqli_query($this->db, $sql_query3);
        $result = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $admin_id = $result['admin_id'];
        $corporate_code = $result['corporate_code'];

        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id) VALUES ('$invoice_ids', '$booking_ids', '$sum_amount', 3, '$admin_id')");
        $bill_id = (string) mysqli_insert_id($this->db);

        $sql_query = "UPDATE bus_invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result['sub_total'],
            "bill_id" => $bill_ref_no
        );
        $this->response($this->json($success), 200);
    }

    public function createBillTrainInvoice() {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $invoice_count = count(explode(',', $invoice_ids));
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query2 = "SELECT SUM(sub_total) AS `sub_total` FROM train_invoice WHERE id IN(" . $invoice_ids . ")";
        $sql = mysqli_query($this->db, $sql_query2);
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $sum_amount = $result['sub_total'];

        $bk_id = explode(",", $booking_ids)[0];
        $sql_query3 = "SELECT b.admin_id, a.corporate_code FROM train_bookings `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bk_id'";
        $sql3 = mysqli_query($this->db, $sql_query3);
        $result = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
        $admin_id = $result['admin_id'];
        $corporate_code = $result['corporate_code'];

        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id, invoice_count) VALUES ('$invoice_ids', '$booking_ids', '$sum_amount', 4, '$admin_id','$invoice_count')");
        $bill_id = (string) mysqli_insert_id($this->db);

        $sql_query = "UPDATE train_invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result['sub_total'],
            "bill_id" => $bill_ref_no
        );
        $this->response($this->json($success), 200);
    }

    public function invoiceStatusPaid() {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query = "UPDATE invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);

        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result['sub_total'],
            "bill_id" => $sql_query
        );
        $this->response($this->json($success), 200);
    }

    private function getAllBills() {
        $token_id = $this->_request['access_token'];
        $paid_status = intval($this->_request['type']);
        $user = $this->_request['user'];

        try {
            if ($user == 'Admin') {
                $admin = $this->checkAdmin($token_id);
                $auth_id = $admin['admin_id'];
                $sql = mysqli_query($this->db, "SELECT b.*, a.corporate_code FROM bills `b` left join admins `a` on b.admin_id=a.id WHERE b.admin_id='$auth_id' ORDER BY created_at desc");
            } elseif ($user == 'Taxivaxi') {
                $sql = mysqli_query($this->db, "SELECT b.*, a.corporate_code, a.corporate_name FROM bills `b` left join admins `a` on b.admin_id=a.id WHERE b.created_at > '2018-01-01' AND b.is_paid=$paid_status");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    switch ($rlt['bill_type']) {
                        case '0': {
                                $rlt['bill_type_str'] = 'Radio';
                                break;
                            }
                        case '1': {
                                $rlt['bill_type_str'] = 'Local';
                                break;
                            }
                        case '2': {
                                $rlt['bill_type_str'] = 'Outstation';
                                break;
                            }
                        case '3': {
                                $rlt['bill_type_str'] = 'Bus';
                                break;
                            }
                        case '4': {
                                $rlt['bill_type_str'] = 'Train';
                                break;
                            }
                        case '5': {
                                $rlt['bill_type_str'] = 'Hotel';
                                break;
                            }
                        case '6': {
                                $rlt['bill_type_str'] = 'Flight';
                                break;
                            }
                        case '7': {
                                $rlt['bill_type_str'] = 'Meal';
                                break;
                            }
                        case '8': {
                                $rlt['bill_type_str'] = 'Water Bottle';
                                break;
                            }
                        case '9': {
                                $rlt['bill_type_str'] = 'Reverse Logistics';
                                break;
                            }
                        case '10': {
                                $rlt['bill_type_str'] = 'Warehouse';
                                break;
                            }
                        case '11': {
                                $rlt['bill_type_str'] = 'Travel';
                                break;
                            }
                    }
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bills' => $result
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

    private function getAllRates() {
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];
        $is_download = $this->_request['is_download'];

        try {
            if ($user == 'Admin') { // If User is Company Admin
                $admin = $this->checkAdmin($token_id);
                $admin_id = $admin['admin_id'];
                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, a.corporate_name FROM rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id left join admins `a` on r.admin_id = a.id WHERE r.admin_id='$admin_id' AND r.is_active = 1 AND NOW() between r.active_from and r.active_till");
            } elseif ($user == 'Taxivaxi') { // If User is TaxiVaxi Admin
                $admin_id = '';
                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, a.corporate_name FROM rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id left join admins `a` on r.admin_id = a.id WHERE r.is_active = 1 AND NOW() between r.active_from and r.active_till");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Company Name'] = $rlt['corporate_name'];
                    $rlt2['Package Name'] = $rlt['package_name'];
                    $rlt2['City Id'] = $rlt['city_id'];
                    $rlt2['City Name'] = $rlt['city_name'];
                    $rlt2['Taxi Type Id'] = $rlt['taxi_type_id'];
                    $rlt2['Taxi Type'] = $rlt['taxi_type'];
                    $rlt2['Base Rate'] = $rlt['base_rate'];
                    $rlt2['Kms Included'] = $rlt['kms'];
                    $rlt2['Hours Included'] = $rlt['hours'];
                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                    $rlt2['Rate Per Hour'] = $rlt['hour_rate'];
                    $rlt2['Driver Charge'] = $rlt['night_rate'];
                    
                                switch ($rlt['tour_type']) {
                                    case '0': {
                                            $rlt['tour_type_name'] = 'Radio';
                                            break;
                                        }
                                    case '1': {
                                            $rlt['tour_type_name'] = 'Local';
                                            break;
                                        }
                                    case '2': {
                                            $rlt['tour_type_name'] = 'Outstation';
                                            break;
                                        }
                                }

                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Rates' => $result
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

    private function getAllOperators() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT * FROM operators WHERE is_deleted = 0");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $operator_id = $rlt['id'];
                    $sql_a = mysqli_query($this->db, "SELECT * FROM operator_accounts where operator_id = '$operator_id' AND is_approved=1 ORDER BY created desc LIMIT 1");
                    $rlt_a = mysqli_fetch_array($sql_a, MYSQLI_ASSOC);
                    $rlt['beneficiary_name'] = $rlt_a['beneficiary_name'];
                    $rlt['beneficiary_account_no'] = $rlt_a['beneficiary_account_no'];
                    $rlt['bank_name'] = $rlt_a['bank_name'];
                    $rlt['ifsc_code'] = $rlt_a['ifsc_code'];
                    
                    $sql_access = mysqli_query($this->db, "SELECT * FROM operator_access_tokens where operator_id = '$operator_id' ORDER BY created desc LIMIT 1");
                    if (mysqli_num_rows($sql_access) > 0) {
                        $rlt['is_mobile_app'] =1;
                    }else{
                        $rlt['is_mobile_app'] = 0;
                    }
                    
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Operators' => $result);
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

    private function getAllCompanies() {
        $token_id = $this->_request['access_token'];
        // $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT a.*, ta.username `rm_name`, ta.contact_no `rm_contact_no` 
            FROM admins `a` LEFT JOIN taxivaxi_admins `ta` ON ta.id = a.default_rm_id WHERE a.id != '25' AND a.is_deleted=0");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['employee_mandatory_fields'] = $this->getClientEmployeeMandatoryFields(
                        $rlt['id'],
                        isset($rlt['has_booking_restrict_asper_policies']) ? $rlt['has_booking_restrict_asper_policies'] : 0
                    );
                    array_push($result, $rlt);
                }
                // var_dump($result);
                $result = array(
                    'access_token' => $token_id,
                    'Companies' => $result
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
                    'error' => 'No Result Found'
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
    
    private function getAllSBTCompanies() {
        
        try {
            $sql = mysqli_query($this->db, "SELECT a.*, ta.username `rm_name`, ta.contact_no `rm_contact_no` 
            FROM admins `a` LEFT JOIN taxivaxi_admins `ta` ON ta.id = a.default_rm_id WHERE 1");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                // var_dump($result);
                $result = array(
                    'Companies' => $result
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
                    'error' => 'No Result Found'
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

    public function billStatusPaid() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $bill_type = $this->_request['bill_type'];
        $payment_date = $this->_request['payment_date'];
        $payment_amount = $this->_request['payment_amount'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_account_no = $this->_request['payment_account_no'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query = "UPDATE bills SET
				is_paid=1, payment_date='$payment_date', payment_amount='$payment_amount',
				payment_mode='$payment_mode', payment_account_no='$payment_account_no'
				WHERE id='$bill_id'";
        $query = mysqli_query($this->db, $sql_query);

        $invoice_ids = '';
        $sql = mysqli_query($this->db, "SELECT invoice_ids FROM bills WHERE id IN (" . $bill_id . ")");
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
                $invoice_ids = $invoice_ids . $rlt['invoice_ids'] . ",";
        }
        $invoice_ids = rtrim($invoice_ids, ",");

        $sql_query2 = '';
        if ($bill_type == '3')
            $sql_query2 = "UPDATE bus_invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
        else
            $sql_query2 = "UPDATE invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
        $query2 = mysqli_query($this->db, $sql_query2);

        $success = array(
            'success' => "1",
            "error" => "",
            "response" => "Success"
        );
        $this->response($this->json($success), 200);
    }

    public function editBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $billing_entity = $this->_request['billing_entity'];
        $bill_reference_no = $this->_request['bill_reference_no'];
        $bill_copy = $this->_request['bill_copy'];
        $add_payment = $this->_request['add_payment'];
        $payment_date = $this->_request['payment_date'];
        $payment_amount = $this->_request['payment_amount'];
        $payable_amount = $this->_request['payable_amount'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_account_no = $this->_request['payment_reference_no'];
        $tds = $this->_request['tds'];
        $is_paid = $this->_request['is_paid'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $outstanding_amount = $payable_amount;

        $sql = mysqli_query($this->db, "SELECT b.*, a.billing_name, a.billing_address_line1, a.billing_address_line2, a.billing_address_line3, a.corporate_code FROM bills `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bill_id'");

        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $outstanding_amount = $rlt['outstanding_amount'];
            $outstanding_amount = $outstanding_amount - $payment_amount;

            $sql_query = "UPDATE bills SET
					tds = '$tds', billing_entity = '$billing_entity', bill_reference_no = '$bill_reference_no', payable_amount = '$payable_amount', bill_copy = '$bill_copy'
					WHERE id='$bill_id'";

            if ($add_payment == '1') {
                mysqli_query($this->db, "INSERT INTO bill_payments (bill_id,payment_amount,payment_date,payment_mode,payment_reference_no) VALUES ($bill_id,'$payment_amount','$payment_date','$payment_mode','$payment_account_no')");

                $sql_query = "UPDATE bills SET
					is_paid='$is_paid', payment_date='$payment_date', payment_amount= '$payment_amount', tds = '$tds', 
					payment_mode='$payment_mode', payment_account_no='$payment_account_no', billing_entity = '$billing_entity', bill_reference_no = '$bill_reference_no', outstanding_amount = '$outstanding_amount'
					WHERE id='$bill_id'";
            }

            $query = mysqli_query($this->db, $sql_query);

            if ($is_paid == '1') {
                $invoice_ids = '';
                $sql = mysqli_query($this->db, "SELECT invoice_ids FROM bills WHERE id IN (" . $bill_id . ")");
                if (mysqli_num_rows($sql) > 0) {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
                        $invoice_ids = $invoice_ids . $rlt['invoice_ids'] . ",";
                }
                $invoice_ids = rtrim($invoice_ids, ",");

                $sql_query2 = '';

                if ($bill_type == '6')
                    $sql_query2 = "UPDATE flight_invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
                elseif ($bill_type == '5')
                    $sql_query2 = "UPDATE hotel_invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
                elseif ($bill_type == '4')
                    $sql_query2 = "UPDATE train_invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
                elseif ($bill_type == '3')
                    $sql_query2 = "UPDATE bus_invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
                else
                    $sql_query2 = "UPDATE invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";
                $query2 = mysqli_query($this->db, $sql_query2);
            }

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => "Success"
            );
            $this->response($this->json($success), 200);
        } else {
            $response = array(
                'success' => "0",
                'error' => "Bill Not Found"
            );
            $this->response($this->json($response), 200);
        }
    }

    public function viewBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        // $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "SELECT b.*, a.billing_name, a.billing_address_line1, a.billing_address_line2, a.billing_address_line3, a.corporate_code FROM bills `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bill_id'");
        $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $invoice_ids = $result['invoice_ids'];

        $result2 = array();
        $sql2 = '';
        if ($result['bill_type'] == '3')
            $sql2 = mysqli_query($this->db, "SELECT b.reference_no,i.* FROM bus_invoice `i` left join bus_bookings `b` on b.invoice_id = i.id WHERE i.id IN ($invoice_ids)");
        elseif ($result['bill_type'] == '4')
            $sql2 = mysqli_query($this->db, "SELECT b.reference_no,i.* FROM train_invoice `i` left join train_bookings `b` on b.invoice_id = i.id WHERE i.id IN (" . (string) $result['invoice_ids'] . ")");
        elseif ($result['bill_type'] == '5')
            $sql2 = mysqli_query($this->db, "SELECT b.reference_no,i.* FROM hotel_invoice `i` left join hotel_bookings `b` on b.invoice_id = i.id WHERE i.id IN (" . (string) $result['invoice_ids'] . ")");
        elseif ($result['bill_type'] == '6')
            $sql2 = mysqli_query($this->db, "SELECT b.reference_no,i.* FROM flight_invoice `i` left join flight_bookings `b` on b.invoice_id = i.id WHERE i.id IN (" . (string) $result['invoice_ids'] . ")");
        else
            $sql2 = mysqli_query($this->db, "SELECT b.reference_no,i.* FROM invoice `i` left join bookings `b` on b.invoice_id = i.id WHERE i.id IN ($invoice_ids)");

        while ($rlt = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
            array_push($result2, $rlt);
        }

        $result_s = array(
            'access_token' => $token_id,
            'Bill' => $result,
            'Invoices' => $result2
        );
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result_s
        );
        $this->response($this->json($success), 200);
    }

    // End Billing
    private function addAssessmentCode() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $assessment_code = $this->_request['assessment_code'];
        $code_desc = mysqli_escape_string($this->db, $this->_request['code_desc']);
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $service_from_date = $this->_request['service_from_date'];
        $service_from_datetime = $service_from_date . ' 00:00:00';
        $service_to_date = $this->_request['service_to_date'];
        $service_to_datetime = $service_to_date . ' 23:59:59';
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
                
                $sql = mysqli_query($this->db, "SELECT id from admins where id = '$admin_id' and has_assessment_code_validity = 0");
                
                if (mysqli_num_rows($sql) > 0) {
                    $to_date = "2040-01-01";
                    $service_to_date = "2040-01-01";
                }
                
                mysqli_query($this->db, "INSERT into assessment_codes (assessment_code, code_desc, from_date, to_date, service_from_date, service_to_date, admin_id) VALUES ('$assessment_code', '$code_desc', '$from_date', '$to_date', '$service_from_datetime', '$service_to_datetime', '$admin_id')");
                $id = mysqli_insert_id($this->db);
                if ($id) {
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
                } else {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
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
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function addBulkAssessmentCodes() {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
    
        try {
            if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Excel file is missing or failed to upload.');
            }
    
            $xlsx = new SimpleXLSX($_FILES['excel_file']['tmp_name']);
            $rows = $xlsx->rows();
    
            $inserted = 0;
            $duplicates = 0;
    
            // Skip the header row
            array_shift($rows);
    
            foreach ($rows as $row) {
                $assessment_code = mysqli_escape_string($this->db, trim($row[0]));
                $code_desc = mysqli_escape_string($this->db, trim($row[1]));
                
                
                $from_date = date('Y-m-d'); // today's date
                $to_date = "2040-01-01";
                
                $service_from_date = date('Y-m-d'); // same as from_date
                $service_to_date = "2040-01-01";
                
                $service_from_datetime = $service_from_date . ' 00:00:00';
                $service_to_datetime = $service_to_date . ' 23:59:59';
    
                // Check for duplicate
                $sql_check = mysqli_query($this->db, "SELECT id FROM assessment_codes 
                    WHERE assessment_code = '$assessment_code' 
                    AND ((('$from_date' BETWEEN from_date AND to_date) 
                        OR ('$to_date' BETWEEN from_date AND to_date)) 
                        OR is_active = 1)");
    
                if (mysqli_num_rows($sql_check) > 0) {
                    $duplicates++;
                    continue;
                }
    
                // Date validity check
                $sql_validity = mysqli_query($this->db, "SELECT id FROM admins 
                    WHERE id = '$admin_id' AND has_assessment_code_validity = 0");
    
                if (mysqli_num_rows($sql_validity) > 0) {
                    $to_date = "2040-01-01";
                    $service_to_date = "2040-01-01";
                    $service_to_datetime = $service_to_date . ' 23:59:59';
                }
    
                // Insert main record
                $insert = mysqli_query($this->db, "INSERT INTO assessment_codes 
                    (assessment_code, code_desc, from_date, to_date, service_from_date, service_to_date, admin_id) 
                    VALUES ('$assessment_code', '$code_desc', '$from_date', '$to_date', '$service_from_datetime', '$service_to_datetime', '$admin_id')");
    
                $id = mysqli_insert_id($this->db);
                if ($id) {
                    mysqli_query($this->db, "INSERT INTO assessment_code_service_dates 
                        (assessment_id, admin_login_id, valid_from, valid_till) 
                        VALUES ('$id', '$admin_id', '$service_from_date', '$service_to_date')");
                    $inserted++;
                }
            }
    
            $response = array(
                'success' => "1",
                'message' => "$inserted records inserted successfully. $duplicates duplicates skipped.",
                'error' => ''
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


    /* Core Integra */

    private function cilogin() {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $password = $this->_request['password'];

        try {
            if ($password == '2FZTQVr4YV6XpJRX') {
                $response = array(
                    'success' => "0",
                    "error" => "",
                    'message' => 'Login Successfull'
                );
                $this->response($this->json($response), 200);
            } else {
                $response = array(
                    'success' => "0",
                    "error" => "Please Enter Valid Password"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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

    private function getAllCITaxiInvoices() {
        $token_id = $this->_request['access_token'];

        if ($token_id != '2FZTQVr4YV6XpJRX') {
            $response = array(
                'success' => "0",
                'error' => 'You are not authorized to this page'
            );
            $this->response($this->json($response), 200);
        }
        try {
            $sql = mysqli_query($this->db, "SELECT
					b.*,
					i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,bills.created_at `bill_raised`,bills.payment_date,bills.payment_account_no `payment_ref_no`,i.created `invoice_created`,
					u.user_cid, u.user_name,
					a.corporate_code
					from bookings `b`
					left join user_bookings `ub` on ub.booking_id = b.id
					left join invoice `i` on b.invoice_id = i.id
					left join bills on i.bill_id = bills.id
					left join users `u` on ub.user_id = u.id
					left join admins `a` on b.admin_id=a.id
					where b.is_invoice = '1' and b.admin_id = '1' and i.status = '5'
					order by b.id desc");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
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

    private function getAllCIBusInvoices() {
        $token_id = $this->_request['access_token'];

        if ($token_id != '2FZTQVr4YV6XpJRX') {
            $response = array(
                'success' => "0",
                'error' => 'You are not authorized to this page'
            );
            $this->response($this->json($response), 200);
        }
        try {
            $sql = mysqli_query($this->db, "SELECT
					b.*,
					i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,bills.created_at `bill_raised`,bills.payment_date,bills.payment_account_no `payment_ref_no`,i.created `invoice_created`,
					u.user_cid, u.user_name,
					a.corporate_code
					from bus_bookings `b`
					left join invoice `i` on b.invoice_id = i.id
					left join bills on i.bill_id = bills.id
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id=a.id
					where b.is_invoice = '1' and b.admin_id = '1' and i.status = '5'
					order by b.id desc");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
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

    /* Core Integra - Ends */

    /* Operators */

    private function getOperatorDetails() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $operator_id = $this->_request['operator_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from operators where id = '$operator_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT name,email,phone from operator_contacts where operator_id = '$operator_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }
                $result['Contacts'] = $result2;

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT a.*, ta.username `added_by_name` from operator_accounts `a` INNER JOIN taxivaxi_admins `ta` ON a.added_by = ta.id where operator_id = '$operator_id' AND is_approved='1'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }
                $result['Accounts'] = $result2;
                
                $result4 = array();
                $sql4 = mysqli_query($this->db, "SELECT a.*, ta.username `added_by_name` from unapprove_operator_accounts `a` INNER JOIN taxivaxi_admins `ta` ON a.edited_by = ta.id where operator_id = '$operator_id'");
                while ($rlt4 = mysqli_fetch_array($sql4, MYSQLI_ASSOC)) {
                    array_push($result4, $rlt4);
                }
                $result['Unapprove Accounts'] = $result4;
                
                $result3 = array();
                $sql3 = mysqli_query($this->db, "SELECT od.document_name,od.document from operator_documents `od` where operator_id = '$operator_id'");
                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                    array_push($result3, $rlt3);
                }
                $result['Documents'] = $result3;

                $result = array(
                    'access_token' => $token_id,
                    'Operator' => $result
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
                    'error' => 'No Result Found'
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

    private function getAllOperatorRates() {
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];
        $is_download = $this->_request['is_download'];

        try {
            if ($user == 'Operator') {
                $operator_id = $this->checkTaxivaxiAdmin($token_id);
                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type` FROM operator_rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id WHERE r.admin_id='$admin_id' ");
            } elseif ($user == 'Taxivaxi') {
                $admin_id = '';
                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, o.operator_name FROM operator_rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id left join operators `o` on r.operator_id = o.id order by o.id");
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Operator Id'] = $rlt['operator_id'];
                    $rlt2['Operator Name'] = $rlt['operator_name'];
                    $rlt2['Package Name'] = $rlt['package_name'];
                    $rlt2['City Id'] = $rlt['city_id'];
                    $rlt2['City Name'] = $rlt['city_name'];
                    $rlt2['Taxi Type Id'] = $rlt['taxi_type_id'];
                    $rlt2['Taxi Type'] = $rlt['taxi_type'];
                    $rlt2['Base Rate'] = $rlt['base_rate'];
                    $rlt2['Kms Included'] = $rlt['kms'];
                    $rlt2['Hours Included'] = $rlt['hours'];
                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                    $rlt2['Rate Per Hour'] = $rlt['hour_rate'];
                    $rlt2['Driver Charge'] = $rlt['night_rate'];

                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Rates' => $result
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

    private function getOperatorRateDetails() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $rate_id = $this->_request['rate_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from operator_rates where id = '$rate_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Rate' => $result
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
                    'error' => 'No Result Found'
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

    private function getOperatorPackage() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $city_id = $this->_request['city_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];
        $package_name = $this->_request['package_name'];
        $operator_id = $this->_request['operator_id'];

        try {
            $query = "SELECT * from operator_rates where city_id = '$city_id' and taxi_type_id = '$taxi_type_id' and package_name like '$package_name' and operator_id = '$operator_id'";
            $sql = mysqli_query($this->db, $query);

            /*
             * $response = array('success' => "0", 'error' => $query);
             * $this->response($this->json($response),200);
             */

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array(
                    'access_token' => $token_id,
                    'Rate' => $result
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
                    'error' => 'No Detail Found for the Selected Taxi Type and Package for the selected operator'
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

    private function getCompanyDetails() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from admins where id = '$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $default_rms = array();
                $defult_rm_id = isset($result['default_rm_id']) ? preg_replace('/[^0-9,]/', '', $result['default_rm_id']) : '';
                if ($defult_rm_id != '') {
                    $rm_sql = mysqli_query($this->db, "SELECT id, username, email FROM taxivaxi_admins WHERE FIND_IN_SET(id, '$defult_rm_id') ORDER BY FIELD(id, $defult_rm_id)");
                    while ($rm = mysqli_fetch_array($rm_sql, MYSQLI_ASSOC)) {
                        $default_rms[] = $rm;
                    }
                }

                $result = array(
                    'access_token' => $token_id,
                    'Company' => $result,
                    'DefaultRms' => $default_rms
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
                    'error' => 'No Result Found'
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

    private function getOperatorPackagesbyBookingId() {
        $token_id = $this->_request['access_token'];
        $booking_id = $this->_request['booking_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type` FROM operator_rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id left join bookings `b` on r.operator_id = b.operator_id and r.city_id = b.city_id and r.taxi_type_id = b.taxi_type_id WHERE b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Rates' => $result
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

    private function sendSMSTaxiVaxi() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $pickup_location = $this->_request['pickup_location'];
        $drop_location = $this->_request['drop_location'];
        $pickup_datetime = $this->_request['pickup_datetime'];
        // $pickup_time = $this->_request['pickup_time'];
        $passenger_name = $this->_request['passenger_name'];
        $passenger_contact = $this->_request['passenger_contact'];
        $driver_name = $this->_request['driver_name'];
        $driver_contact = $this->_request['driver_contact'];
        $taxi_model = $this->_request['taxi_model'];
        $taxi_reg_no = $this->_request['taxi_reg_no'];
        $taxivaxi_number = $this->_request['taxivaxi_number'];

        // $pickup_datetime = $pickup_date." ".$pickup_time;
        $pickup_datetime = date("d M Y H:i", strtotime($pickup_datetime));

        $msg = "Dear $passenger_name,\n\nThe car and driver has been allocated to your booking with Id $booking_id. The details are:\n\nPickup: $pickup_location on $pickup_datetime\nDrop: $drop_location\nCar: $taxi_model ($taxi_reg_no)\nDriver: $driver_name ($driver_contact)\n\nFor any assistance, please call us at $taxivaxi_number\n\nRegards\nTaxiVaxi Corporate";
        $resp = sendESMS($passenger_contact, $msg);
        $this->sendSuccessResponse('', null, 'Message Sent Successfully', $token_id);
    }

    private function getCityId($city_name) {
        $sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1");
        if (mysqli_num_rows($sql) > 0) {
            $res = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $city_id = $res['id'];
            return $city_id;
        }
        return 0;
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

    public function checkEmployee($token_id) {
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
            $sql = mysqli_query($this->db, "select user_id from users_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['user_id'];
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
    
    
    public function checkPeople($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT people_id from people_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $employee = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $employee_id = $employee['people_id'];
                return $employee_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkAuthone($token_id) {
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
            $sql = mysqli_query($this->db, "SELECT
					subgroup_authenticater_id from subgroup_authenticater_acess_tokens
 					where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['subgroup_authenticater_id'];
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

    public function checkAuthoneGetAdmin($token_id) {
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
            $sql = mysqli_query($this->db, "SELECT
					t.subgroup_authenticater_id, s.admin_id from subgroup_authenticater_acess_tokens t 
                                        left join subgroup_authenticater a on a.id = t.subgroup_authenticater_id
                                        left join subgroups s on s.id = a.subgroup_id
 					where t.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['admin_id'];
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

    public function checkAuthtwo($token_id) {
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
            $sql = mysqli_query($this->db, "select group_authenticater_id from group_authenticater_access_tokens
 where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['group_authenticater_id'];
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

    public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL) {
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name)
            $img_name = $image_name . "." . $image_ext;
        else
            $img_name = time() . "." . $image_ext;
        $output_path = "/home2/taxivaxi/public_html/corporate/public_html/images/" . $folder_name . "/" . $img_name;
        // $output_path .= "images/".$folder_name."/".$img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; // return image name to save in database
    }

    // Generate Password
    private function randomPassword() {
        $alphabet = "abcdefghijklmnopqrstuwxyzABCDEFGHIJKLMNOPQRSTUWXYZ0123456789";
        $pass = array(); // remember to declare $pass as an array
        $alphaLength = strlen($alphabet) - 1; // put the length -1 in cache
        for ($i = 0; $i < 8; $i++) {
            $n = rand(0, $alphaLength);
            $pass[] = $alphabet[$n];
        }
        return implode($pass); // turn the array into a string
    }

    private function getAllCodes() {
        $token_id = $this->_request['access_token'];
       
        $admin_id = $this->_request['admin_id'];
        $user_type = $this->_request['user_type'];

        $user_id = 0;
        if($user_type == 'spoc')
            $user_id = $this->checkEmployee($token_id);

        $is_download = $this->_request['is_download'];
        $show_all = $this->_request['show_all_assessment_codes'];

        try {
            $query = '';

            if ($show_all == '1')
                $query = "select * from assessment_codes ORDER BY is_active desc";
            elseif ($user_type == 'cadmin')
                $query = "select * from assessment_codes where admin_id='$admin_id' AND to_date > '2018-12-31' ORDER BY is_active desc";
            else
                $query = "select * from assessment_codes where admin_id='$admin_id' AND to_date > '2018-12-31' and is_active = 1 and to_date >= DATE(NOW())";
            
            if($user_id == '1242')  //Bhavana Mohite
            {
                $query = "select * from assessment_codes where admin_id='$admin_id' AND assessment_code = 'Manufacturing Team Activity (1019503)'";
            }

            if($user_id == '306') //Ramya Shruthi
            {
                $query = "select * from assessment_codes WHERE admin_id = '$admin_id' AND assessment_code = 'Manufacturing Team Activity (1074691)'";
            }
            if($user_id == '1159') //Omkar Khonde
            {
                $query = "select * from assessment_codes WHERE admin_id = '$admin_id' AND assessment_code = 'GAMELab Activity (1078751)'";
            }
            if($user_id == '757') //Hema B N
            {
                $query = "select * from assessment_codes WHERE admin_id = '$admin_id' AND assessment_code IN ('Career Counselling Team Activity (1064758)', 'Skill Development Activity (1062680)')";
            }
            
                //   $success = array(
                //     'success' => "1",
                //     "error" => "",
                //     "response" => $query
                // );
                // $this->response($this->json($success), 200);
                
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
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getCodeDetails() {
        $token_id = $this->_request['access_token'];
        $auth = $this->checkAdmin($token_id);
        $admin_id = $auth['admin_id'];
        $assessment_id = $this->_request['assessment_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from assessment_codes where id = '$assessment_id' and admin_id = '$admin_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result['service_from_date'] = date('Y-m-d', strtotime($result['service_from_date']));
                $result['service_to_date'] = date('Y-m-d', strtotime($result['service_to_date']));

                $result = array(
                    'access_token' => $token_id,
                    'AssCode' => $result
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
                    'error' => 'No Result Found'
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

    private function editAssessmentCode() {
        $token_id = $this->_request['access_token'];
        $auth = $this->checkAdmin($token_id);
        $admin_id = $auth['admin_id'];
        $admin_login_id = $auth['admin_login_id'];
        $assessment_id = $this->_request['assessment_id'];
        $code_desc = mysqli_escape_string($this->db, $this->_request['code_desc']);
        $assessment_code = $this->_request['assessment_code'];
        $old_assessment_code = $this->_request['old_assessment_code'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $service_from_date = $this->_request['service_from_date'];
        $service_to_date = $this->_request['service_to_date'];
        $is_active = $this->_request['is_active'];

        $service_from_date .= ' 00:00:00';
        $service_to_date .= ' 23:59:59';

        try {

            //mysqli_query($this->db, "UPDATE assessment_codes set code_desc = '$code_desc', assessment_code = '$assessment_code' ,from_date = '$from_date',to_date = '$to_date',is_active = '$is_active' WHERE id = '$assessment_id'");

            $query = "CALL UpdateAssessmentCode($assessment_id, '$assessment_code', '$old_assessment_code', '$code_desc', '$from_date', '$to_date', $is_active, '$admin_login_id')";

            $sql = mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $result = array(
                    'access_token' => $token_id,
                    'message' => "Assessment Edited Successfully!!!"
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
                    'error' => mysqli_error($this->db)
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

    private function getBillReport() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        elseif ($user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }

        $bill_id = $this->_request['bill_id'];
        $bill_type = $this->_request['bill_type'];
        $bill_ref_no = '';

        if ($bill_type == '0' || $bill_type == '1' || $bill_type == '2') { // Radio,Local or Outstation
            $bill_type = '1';
        }

        $only_tax_on_mgmt_fee = 0;

        $sql = mysqli_query($this->db, "SELECT bill_reference_no, created_at from bills where id = '$bill_id'");

        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $bill_ref_no = $rlt['bill_reference_no'];

            if (strtotime($rlt['created_at']) >= strtotime('2017-11-30'))
                $only_tax_on_mgmt_fee = 1;
        } else
            $this->sendErrorResponse("No Result Found");

        try {
            $result = array();
            switch ($bill_type) {
                case '1': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
						b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
						from user_bookings `ub`
						left join bookings `b` on ub.booking_id = b.id
						INNER join admins `a` on b.admin_id = a.id
						left join cities `c` on b.city_id = c.id
						left join rates `r` on b.rate_id = r.id
						left join taxi_types `tt` on tt.id = b.taxi_type_id
						INNER join users `u` on u.id = ub.user_id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on ga.id = g.authenticater_id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 and i.bill_id = '$bill_id'
						order by b.id asc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $user_cancel_datetime = $rlt['user_cancel_date'];
                                $approved_datetime = $rlt['approved_date'];
                                $rejected_datetime = $rlt['rejected_date'];
                                $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];
                                $assign_datetime = $rlt['assign_date'];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['ass_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . " (" . $rlt4['people_cid'] . "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                switch ($rlt['tour_type']) {
                                    case '0': {
                                            $rlt2['Tour Type'] = 'Radio';
                                            break;
                                        }
                                    case '1': {
                                            $rlt2['Tour Type'] = 'Local';
                                            break;
                                        }
                                    case '2': {
                                            $rlt2['Tour Type'] = 'Outstation';
                                            break;
                                        }
                                }

                                $rlt2['City'] = $rlt['city_name'];
                                $rlt2['Package Name'] = $rlt['package_name'];
                                $rlt2['Taxi Type'] = $rlt['taxi_type'];
                                $rlt2['Pickup Location'] = $rlt['pickup_location'];
                                $rlt2['Drop Location'] = $rlt['drop_location'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Pickup Date'] = $pickup_date;
                                $rlt2['Pickup Time'] = $pickup_time;

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    }
                                    if ($rlt['tour_type'] == '2')
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    $rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax']), 2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'], 2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                        }
                        break;
                    }

                case '3': // Bus
                    {
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						INNER join admins `a` on b.admin_id = a.id
						INNER join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on ga.id = g.authenticater_id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 and i.bill_id = '$bill_id'
						order by b.id asc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_code'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $rlt2['Passenger'] = $rlt['people_name'];
                                $rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                //$rlt2['Reimbursement Tax (On Cancellation)'] = $rlt['tax'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /* $rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                  $rlt2['Non Taxable Amount'] = $rlt['total'];
                                  if ($rlt['is_cancelled'] == 1) {
                                  $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                  $rlt2['Non Taxable Amount'] = 0;
                                  } */
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                        }
                        break;
                    }
                case '4': // Train
                    {
                        $query = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						INNER join admins `a` on b.admin_id = a.id
						INNER join users `u` on u.id = b.user_id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on ga.id = g.authenticater_id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 and i.bill_id = '$bill_id'
						order by b.id asc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_train_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
                                $rlt2['Tour Type'] = 'Train';
                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                //$rlt2['Reimbursement Tax (On Cancellation)'] = $rlt['tax'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /* $rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                  $rlt2['Non Taxable Amount'] = $rlt['total_ex_surcharge'] + $rlt['surcharge'];
                                  if ($rlt['is_cancelled'] == 1) {
                                  $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                  $rlt2['Non Taxable Amount'] = $rlt['surcharge'];
                                  } */
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                        }
                        break;
                    }

                case '5': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						INNER join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						INNER join users `u` on u.id = b.user_id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on ga.id = g.authenticater_id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 and i.bill_id = '$bill_id'
						order by b.id asc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime_taxivaxi'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

                                $rlt2 = array();
                                $rlt2['Booking ID'] = $rlt['reference_no'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                                        $passengers .= $rlt4['people_name'] . " (" . $rlt4['people_cid'] . "), ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;

                                $rlt2['City/Area'] = $rlt['city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                                $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
                                $rlt2['No. of Nights'] = $rlt['days'];
                                $rlt2['Room Type'] = $rlt['assigned_room_type'];

                                // $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                                $room_tax_rate = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];
                                $str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                $rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room']), 2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room'], 2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                        }
                        break;
                    }

                case '6': // Flight
                    {
                        $query = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						INNER join admins `a` on a.id = b.admin_id
						INNER join users `u` on u.id = b.user_id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on ga.id = g.authenticater_id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 and i.bill_id = '$bill_id'
						order by b.id asc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $booking_id = $rlt['id'];

                                $booking_datetime = $rlt['booking_datetime'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $rlt2['Booking ID'] = $rlt['booking_id'];
                                $rlt2['Company Name'] = $rlt['corporate_name'];
                                $rlt2['Assessment Code'] = $rlt['assessment_code'];
                                $rlt2['Zone'] = $rlt['zone_name'];
                                $rlt2['Group Name'] = $rlt['group_name'];
                                $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                                $rlt2['SPOC Name'] = $rlt['user_name'];
                                $passenger_names = '';
                                $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                    $passenger_names .= $rlt3['people_name'] . ", ";
                                }

                                $passenger_names = rtrim($passenger_names, ", ");
                                $rlt2['Passengers'] = $passenger_names;

                                $rlt2['Tour Type'] = 'Flight';
                                $rlt2['Assessment City'] = $rlt['assessment_city'];

                                $rlt2['Flight Type'] = $rlt['flight_type'];
                                $rlt2['Seat Type'] = $rlt['seat_type'];

                                $rlt2['From City'] = $rlt['from_city'];
                                $rlt2['To City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                $rlt2['Trip Type'] = $rlt['trip_type'];
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Flight Name'] = $rlt['flight_name'];
                                $rlt2['Flight Number'] = $rlt['flight_number'];
                                $rlt2['PNR Number'] = $rlt['pnr_number'];
                                $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Cancellation Charge'] = "NA";
                                /* $rlt2['Tax On Cancellation'] = "NA";
                                  if ($rlt['is_invoice_cancelled'] == '1') {
                                  $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                  $rlt2['Tax On Cancellation (Reimbursement)'] = $rlt['tax'];
                                  } */
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];

                                array_push($result, $rlt2);
                            }
                        }
                        break;
                    }
            }
            if (count($result) > 0) {

                $result = array(
                    'access_token' => $token_id,
                    'BillData' => $result,
                    'bill_reference_no' => $bill_ref_no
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
                    'error' => 'No Result Found'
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

    private function getCustomBillReport() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        elseif ($user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }

        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $company_id = $this->_request['company_id'];
        $bill_type = $this->_request['bill_type'];
        $bill_status = $this->_request['bill_status'];

        $query_p = '';

        $query1 = "SELECT bills.id, bills.bill_type, bills.admin_id, bills.bill_reference_no, bills.basic_value, bills.management_fee, bills.extras, bills.created_at, a.corporate_name, bills.bill_amount, bills.tds, bills.total_tax, bills.payable_amount, bills.outstanding_amount, bills.payment_date, a.billing_state_id, a.gst_id, bills.payment_mode, bills.billing_entity, bills.invoice_count, bills.booking_ids, be.gst_id `entity_gst_id`, bills.comment, bills.is_tax_invoice, bills.po_number, bills.tax_invoice_id from bills left join admins `a` on bills.admin_id = a.id left join billing_entities `be` on be.entity_name = bills.billing_entity and be.admin_id = bills.admin_id where bills.is_tax_invoice = 0 and bills.created_at between '$from_date' and '$to_date'";

        switch ($bill_type) {
            case 'taxi': {
                    $query1 .= " AND bills.bill_type in (0,1,2)";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact from people `p` INNER JOIN people_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'bus': {
                    $query1 .= " AND bills.bill_type = 3";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact from people `p` INNER JOIN bus_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'train': {
                    $query1 .= " AND bills.bill_type = 4";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact from people `p` INNER JOIN people_train_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'hotel': {
                    $query1 .= " AND bills.bill_type = 5";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact from people `p` INNER JOIN people_hotel_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'flight': {
                    $query1 .= " AND bills.bill_type = 6";
                    $query_p = "SELECT p.people_name, p.people_cid, p.people_contact from people `p` INNER JOIN people_flight_bookings `pb` ON p.id = pb.people_id";
                    break;
                }
            case 'all': {
                    // $query1 .= " AND bills.bill_type in (0,1,2,3,4,5,6)";
                    break;
                }
        }

        switch ($bill_status) {
            case 'paid': {
                    $query1 .= " AND bills.is_paid = 1";
                    break;
                }
            case 'unpaid': {
                    $query1 .= " AND bills.is_paid = 0";
                    break;
                }
            case 'all': {
                    break;
                }
        }

        if ($company_id != 'all')
            $query1 .= " AND bills.admin_id = '$company_id'";

        $query1 .= " ORDER BY bills.id";

        /*
         * $response = array('success' => "0", 'error' => $query1);
         * $this->response($this->json($response),200);
         */

        $sql1 = mysqli_query($this->db, $query1);

        $i = 0;
        $result = array();
        while ($rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC)) {
            $query_people = $query_p;

            $bill_id = $rlt1['id'];
            $bill_type = $rlt1['bill_type'];
            $admin_id = $rlt1['admin_id'];
            $corporate_code = $rlt1['corporate_code'];
            $booking_ids = $rlt1['booking_ids'];
            // $booking_id = 0;

            $passenger_name = '';
            $passenger_contact = '';
            $passenger_id = '';

            if ($bill_type == '3')
                $query_people .= " WHERE pb.id = '$booking_ids' LIMIT 1";
            else
                $query_people .= " WHERE pb.booking_id = '$booking_ids' LIMIT 1";

            // $this->sendErrorResponse($query_people);

            $sql_p = mysqli_query($this->db, $query_people);
            if (mysqli_num_rows($sql_p) > 0) {
                $rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC);
                $passenger_name = $rlt_p['people_name'];
                $passenger_contact = $rlt_p['people_contact'];
                $passenger_id = $rlt_p['people_cid'];
            }

            /*
             * if(count($booking_ids) == 1)
             * {
             * $booking_id = $booking_ids[0];
             *
             * if($booking_id != 0)
             * {
             * if($bill_type == '3')
             * $query_p .= " WHERE pb.id = '$booking_id' LIMIT 1";
             * else
             * $query_p .= " WHERE pb.booking_id = '$booking_id' LIMIT 1";
             *
             * $sql_p = mysqli_query($this->db, $query_p);
             * if(mysqli_num_rows($sql_p) > 0)
             * {
             * $rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC);
             * $passenger_name = $rlt_p['people_name'];
             * $passenger_contact = $rlt_p['people_contact'];
             * $passenger_id = $rlt_p['people_cid'];
             * }
             * }
             * }
             */

            $query = "";

            if ($bill_type == '0' || $bill_type == '1' || $bill_type == '2' || $bill_type == '9')
                $query = "SELECT b.id,b.reference_no,i.created,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate,i.extras,i.driver, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.total_ex_tax, a.billing_state_id, a.gst_id
					from bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id'
					order by b.id asc";
            elseif ($bill_type == '3')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, a.gst_id, i.operator_total `paid_by_taxivaxi`
					from bus_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join bus_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id'
					order by b.id asc";
            elseif ($bill_type == '4')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total_ex_surcharge, i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, i.surcharge, a.gst_id
					from train_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join train_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id'
					order by b.id asc";
            elseif ($bill_type == '5')
                $query = "SELECT b.id,b.reference_no as booking_id,b.days,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.total_ex_tax, b.days, b.assigned_hotel, b.assigned_room_type, b.portal_used, i.paid_by_taxivaxi, a.billing_state_id, a.gst_id, i.tax_on_room, i.paid_by_taxivaxi
					from hotel_bookings `b`
					left join admins `a` on b.admin_id = a.id
					inner join hotel_invoice `i` on i.booking_id = b.id
					inner join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id'
					order by b.id asc";
            elseif ($bill_type == '6')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, a.gst_id, i.booking_comment, i.paid_by_taxivaxi
					from flight_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join flight_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id'
					order by b.id asc";
            elseif ($bill_type == '7')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, a.gst_id, i.booking_comment
					from flight_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join flight_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id'
					order by b.id asc";
            elseif ($bill_type == '8')
                $query = "SELECT b.id,b.reference_no as booking_id,i.created,i.is_cancelled,i.cancellation_charge,a.corporate_name,i.total,i.tax,i.sub_total,i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.billing_state_id, a.gst_id, i.booking_comment
					from flight_bookings `b`
					left join admins `a` on b.admin_id = a.id
					left join flight_invoice `i` on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.is_invoice = 1 and bill.id = '$bill_id'
					order by b.id asc";

            $i++;
            $rlt2['S.No'] = $i;
            $rlt2['Bill No.'] = $rlt1['bill_reference_no'];
            $rlt2['Bill Type'] = '';
            switch ($rlt1['bill_type']) {
                case '0': {
                        $rlt2['Bill Type'] = 'Radio';
                        break;
                    }
                case '1': {
                        $rlt2['Bill Type'] = 'Local';
                        break;
                    }
                case '2': {
                        $rlt2['Bill Type'] = 'Outstation';
                        break;
                    }
                case '3': {
                        $rlt2['Bill Type'] = 'Bus';
                        break;
                    }
                case '4': {
                        $rlt2['Bill Type'] = 'Train';
                        break;
                    }
                case '5': {
                        $rlt2['Bill Type'] = 'Hotel';
                        break;
                    }
                case '6': {
                        $rlt2['Bill Type'] = 'Flight';
                        break;
                    }
                case '7': {
                        $rlt2['Bill Type'] = 'Meals';
                        break;
                    }
                case '8': {
                        $rlt2['Bill Type'] = 'Water Bottle';
                        break;
                    }
                case '9': {
                        $rlt2['Bill Type'] = 'Reverse Logistics';
                        break;
                    }
                case '10': {
                        $rlt2['Bill Type'] = 'Warehouse';
                        break;
                    }
                case '11': {
                        $rlt2['Bill Type'] = 'Travel';
                        break;
                    }
                case '12': {
                        $rlt2['Bill Type'] = 'Shuttle';
                        break;
                    }
                case '13': {
                        $rlt2['Bill Type'] = 'Event';
                        break;
                    }
                case '14': {
                        $rlt2['Bill Type'] = 'Others';
                        break;
                    }
            }

            $rlt2['Bill Date'] = date('d-m-Y', strtotime($rlt1['created_at']));
            $rlt2['Company Name'] = $rlt1['corporate_name'];
            $rlt2['PO Number'] = $rlt1['po_number'];
            //$rlt2['No. Of Bookings'] = $rlt1['invoice_count'];
            //$rlt2['Booking IDs'] = '';
            //$rlt2['Passenger Name'] = $passenger_name;
            //$rlt2['Passenger Contact'] = $passenger_contact;
            $rlt2['BASIC VALUE'] = $rlt1['basic_value'];
            $rlt2['EXTRAS'] = $rlt1['extras'];
            $rlt2['DRIVER CHARGE'] = '0';
            $rlt2['MANAGEMENT FEE'] = $rlt1['management_fee'];
            $rlt2['PG Charges'] = '0';
            //$rlt2['NIGHTS'] = '0';
            $rlt2['CGST'] = '0';
            $rlt2['SGST'] = '0';
            $rlt2['IGST'] = '0';
            $rlt2['TOTAL TAX'] = $rlt1['total_tax'];
            $rlt2['TOTAL AMOUNT'] = $rlt1['bill_amount'];
            //$rlt2['CALCULATED TDS'] = $rlt1['tds'];
            $rlt2['PAYMENT DATE'] = $rlt1['payment_date'];
            $rlt2['GST Number'] = $rlt1['gst_id'];
            $rlt2['Billing Entity'] = $rlt1['billing_entity'];
            //$rlt2['Is Tax Invoice'] = $rlt1['is_tax_invoice'];
            //$rlt2['Paid By TaxiVaxi'] = 0;
            $rlt2['Comment'] = $rlt1['comment'];

            $paid_by_taxivaxi = 0;
            $only_tax_on_mgmt_fee = 0;

            if (strtotime($rlt1['created_at']) >= strtotime('2017-11-30') && $admin_id == '1')
                $only_tax_on_mgmt_fee = 1;

            $gst_id = $rlt1['entity_gst_id'];

            if (!$gst_id) {
                $gst_id = $rlt1['gst_id'];
            }

            $gst_code = '';

            if ($gst_id)
                $gst_code = substr($gst_id, 0, 2);

            // $rlt2['Nature of Payment'] = $rlt1['payment_mode'];
            // $rlt2['Total Bill Amount'] = round($rlt1['bill_amount'],2);

            $sql = mysqli_query($this->db, $query);

            $basic_value = 0;
            $basic_service_tax = 0;
            $service_tax = 0;
            $service_tax_mgmt_fee = 0;
            $total_tax = 0;
            $sub_total = 0;
            $extras = 0;
            $driver = 0;
            $tax = 0;
            $tds = 0;
            $gst = 0;
            $sub_total = 0;
            $taxivaxi_charge = 0;
            $nights = 0;
            $pg_charge = 0;

            $booking_ref_nos = '';

            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    // $rlt2['Comment'] = $rlt['booking_comment'];
                    $date1 = strtotime('2016-06-01 00:00:00');
                    $date2 = strtotime($rlt['created']);

                    $booking_ref_nos .= $rlt['booking_id'] . ", ";

                    $is_kkc_applicable = 0;

                    if ($date2 > $date1)
                        $is_kkc_applicable = 1;

                    if ($rlt1['bill_type'] == '0' || $rlt1['bill_type'] == '3' || $rlt1['bill_type'] == '4' || $rlt1['bill_type'] == '5' || $rlt1['bill_type'] == '6') {
                        $taxivaxi_charge += $rlt['taxivaxi_charge'];

                        if ($rlt1['bill_type'] == '3' || $rlt1['bill_type'] == '5' || $rlt1['bill_type'] == '6')
                            $paid_by_taxivaxi += $rlt['paid_by_taxivaxi'];

                        if ($rlt1['bill_type'] == '4')
                            $paid_by_taxivaxi += $rlt['total'];

                        $taxable_amount = $rlt['total'];
                        if ($rlt1['bill_type'] == '5') {
                            if ($only_tax_on_mgmt_fee)
                                $taxable_amount = $rlt['total_ex_tax'] + $rlt['tax_on_room'];
                            else
                                $taxable_amount = $rlt['total_ex_tax'];
                        } elseif ($rlt1['bill_type'] == '4')
                            $taxable_amount = $rlt['total_ex_surcharge'];
                        if ($rlt['is_cancelled'] == '1')
                            $taxable_amount = $rlt['cancellation_charge'];

                        $basic_price = $taxable_amount;

                        $basic_value += $basic_price;
                        if ($rlt1['bill_type'] == '5') {
                            $nights += $rlt['days'];
                            if ($only_tax_on_mgmt_fee)
                                $gst += $rlt['taxivaxi_tax_charge'];
                            else
                                $gst += $rlt['tax_on_room'] + $rlt['taxivaxi_tax_charge'];
                        } else
                            $gst += $rlt['tax'] + $rlt['taxivaxi_tax_charge'];

                        if ($rlt1['bill_type'] == '4')
                            $pg_charge += $rlt['surcharge'];
                    } else {
                        $taxivaxi_charge += $rlt['taxivaxi_charge'];
                        $driver += $rlt['driver'];
                        $extras += $rlt['extras'];

                        if ($only_tax_on_mgmt_fee)
                            $taxable_amount = $rlt['total_ex_tax'] + $rlt['tax'] - $rlt['driver'];
                        else
                            $taxable_amount = $rlt['total_ex_tax'] - $rlt['driver'];
                        /*
                         * if($is_kkc_applicable)
                         * $taxable_amount += (0.005 * $rlt['taxivaxi_charge']);
                         */

                        $basic_price = $taxable_amount; // + $rlt['extras'];

                        $basic_value += $basic_price;

                        if ($only_tax_on_mgmt_fee)
                            $gst += $rlt['taxivaxi_tax_charge'];
                        else
                            $gst += $rlt['tax'] + $rlt['taxivaxi_tax_charge'];
                    }
                }

                $tds += 0.02 * ($basic_value + $taxivaxi_charge + $extras);
                $total_tax = $gst;
                $cgst = 0;
                $sgst = 0;
                $igst = 0;

                if ($gst_code == '07') {
                    $cgst = $gst / 2;
                    $sgst = $gst / 2;
                } else {
                    $igst = $gst;
                }
                $sub_total = $rlt1['bill_amount'];

                //$rlt2['Booking IDs'] = rtrim($booking_ref_nos, ', ');
                $rlt2['BASIC VALUE'] = round($basic_value, 2);
                $rlt2['EXTRAS'] = $extras;
                $rlt2['DRIVER CHARGE'] = $driver;
                $rlt2['MANAGEMENT FEE'] = $taxivaxi_charge;
                //$rlt2['NIGHTS'] = $nights;
                $rlt2['PG Charges'] = $pg_charge;
                $rlt2['CGST'] = round($cgst, 2);
                $rlt2['SGST'] = round($sgst, 2);
                $rlt2['IGST'] = round($igst, 2);
                $rlt2['TOTAL TAX'] = round($total_tax, 2);
                $rlt2['TOTAL AMOUNT'] = round($sub_total, 2);
                //$rlt2['CALCULATED TDS'] = round($tds, 2);

                $outstanding_amount = $sub_total - $tds;
                $payable_amount = $outstanding_amount;

                $rlt2['PAYMENT DATE'] = $rlt1['payment_date'];
                $rlt2['GST Number'] = $gst_id;
                $rlt2['Billing Entity'] = $rlt1['billing_entity'];
                $rlt2['Tax Invoice ID'] = $rlt1['tax_invoice_id'];
                //$rlt2['Paid By TaxiVaxi'] = round($paid_by_taxivaxi, 2);
                // $rlt2['Nature of Payment'] = $rlt1['payment_mode'];
                array_push($result, $rlt2);
            } else {
                $total_tax = $rlt2['TOTAL TAX'];
                $gst = $total_tax;
                $cgst = 0;
                $sgst = 0;
                $igst = 0;

                if ($gst_code == '07') {
                    $cgst = $gst / 2;
                    $sgst = $gst / 2;
                } else {
                    $igst = $gst;
                }

                $tds += 0.02 * ($rlt2['TOTAL AMOUNT'] - $rlt2['TOTAL TAX']);

                $rlt2['CGST'] = round($cgst, 2);
                $rlt2['SGST'] = round($sgst, 2);
                $rlt2['IGST'] = round($igst, 2);
                $rlt2['CALCULATED TDS'] = round($tds, 2);

                array_push($result, $rlt2);
                continue;
            }
        }

        try {
            if (count($result) > 0) {
                $result = array(
                    'access_token' => $token_id,
                    'BillData' => $result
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
                    'error' => 'No Result Found'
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

    private function getTourPackageSuggestion() { // In case of Local Taxi
        $expected_hrs = $this->_request['expected_hrs'];
        $expected_kms = $this->_request['expected_kms'];
        $city_id = $this->_request['city_id'];
        $admin_id = $this->_request['admin_id'];
        $taxi_type_id = $this->_request['taxi_type_id'];

        $suggested_package = "";
        $suggested_package_price = 0;
        try {
            $sql = mysqli_query($this->db, "select * from rates  where city_id='$city_id' and taxi_type_id='$taxi_type_id' and admin_id='$admin_id' and tour_type = 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $package_name = $rlt['package_name'];
                    $base_rate = $rlt['base_rate'];
                    $hour_rate = $rlt['hour_rate'];
                    $km_rate = $rlt['km_rate'];
                    $extra_hours = $expected_hrs - $rlt['hours'];
                    if ($extra_hours < 0)
                        $extra_hours = 0;
                    $extra_kms = $expected_kms - $rlt['kms'];
                    if ($extra_kms < 0)
                        $extra_kms = 0;
                    $estimated_price = $base_rate + ($hour_rate * $extra_hours) + ($km_rate * $extra_kms);
                    if ($suggested_package_price == 0) {
                        $suggested_package_price = $estimated_price;
                        $suggested_package = $package_name;
                    } elseif ($estimated_price < $suggested_package_price) {
                        $suggested_package = $package_name;
                        $suggested_package_price = $estimated_price;
                    }
                }
                $result = array(
                    'access_token' => $token_id,
                    'suggested_package' => $suggested_package,
                    'suggested_package_price' => $suggested_package_price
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
                    'error' => 'No Result Found'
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

    private function addBillingEntity() {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        $admin_id = $this->_request['admin_id'];
        $entity_name = mysqli_escape_string($this->db, $this->_request['entity_name']);
        $billing_company_name = mysqli_escape_string($this->db, $this->_request['billing_company_name']);
        $billing_city = mysqli_escape_string($this->db, $this->_request['billing_city']);
        $billing_address1 = mysqli_escape_string($this->db, $this->_request['billing_address1']);
        $billing_address2 = mysqli_escape_string($this->db, $this->_request['billing_address2']);
        $billing_address3 = mysqli_escape_string($this->db, $this->_request['billing_address3']);
        $contact_name = mysqli_escape_string($this->db, $this->_request['contact_name']);
        $contact_no = mysqli_escape_string($this->db, $this->_request['contact_no']);
        $contact_email = mysqli_escape_string($this->db, $this->_request['contact_email']);
        $gst_id = mysqli_escape_string($this->db, $this->_request['gst_id']);
         $billing_state_id = '07'; 

         if (!empty($gst_id) && strlen($gst_id) >= 2) {
            $billing_state_id = substr($gst_id, 0, 2);
        }

         $query = "INSERT INTO billing_entities 
            (admin_id, entity_name, billing_company_name, billing_city, billing_state_id,
            address_1, address_2, address_3, contact_name, contact_no, contact_email,
            gst_id, added_by, last_modified_by)
            VALUES ('$admin_id', '$entity_name', '$billing_company_name', '$billing_city', '$billing_state_id', '$billing_address1', '$billing_address2', '$billing_address3','$contact_name', '$contact_no', '$contact_email', '$gst_id', $taxivaxi_user_id, $taxivaxi_user_id)";
            
        mysqli_query($this->db, $query);

        // $this->sendErrorResponse($query);
        $entity_id = mysqli_insert_id($this->db);
        if (!$entity_id) {
            $this->sendErrorResponse(mysqli_error($this->db));
        } else {
            $this->sendSuccessResponse('response', array(), "Billing Entity Added Successfully", $access_token);
        }
    }

    private function getAllBillingEntities() {
        $access_token = $this->_request['access_token'];
        $admin_id = $this->_request['admin_id'];
        
        $user_type = $this->_request['user'];
        
         if ($user_type == 'spoc') {
            $spoc_id = $this->checkEmployee($access_token);
            
            $sqlp = mysqli_query($this->db, "SELECT admin_id from users where id = '$spoc_id' ");
            if (mysqli_num_rows($sqlp) > 0) {
                $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                $admin_id = $rltp['admin_id'];
            }
        } elseif($user_type == 'admin') {
            // echo $access_token;die;
            $admin = $this->checkAdmin($access_token);
            $admin_id = $admin['admin_id'];
            
        }else{
            $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        }

        $query = "SELECT * from billing_entities where is_deleted =0 ";
        if ($admin_id) {
            $query .= " and admin_id = '$admin_id'";
        }

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql)) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $rlt;
            }

            $result = array(
                'access_token' => $token_id,
                'BillingEntities' => $result
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
            );
            $this->response($this->json($success), 200);
        } else {
            $this->sendErrorResponse("No Bill Entity Found");
        }
    }

    // Utilities
    private function addCity() {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        $state_id = $this->_request['state_id'];
        $city_name = mysqli_escape_string($this->db, $this->_request['city_name']);

        mysqli_query($this->db, "INSERT INTO cities (name,state_id,city_code) VALUES ('$city_name','$state_id','$city_name')");

        $city_id = mysqli_insert_id($this->db);
        if (!$city_id) {
            $this->sendErrorResponse(mysqli_error($this->db));
        } else {
            $this->sendSuccessResponse('response', array(), "City Added Successfully", $access_token);
        }
    }

    private function editCity() {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        $city_id = $this->_request['city_id'];
        $state_id = $this->_request['state_id'];
        $city_name = mysqli_escape_string($this->db, $this->_request['city_name']);

        mysqli_query($this->db, "UPDATE cities set name = '$city_name', state_id = '$state_id', city_code = '$city_code' where city_id = '$city_id'");

        $city_id = mysqli_insert_id($this->db);
        if (!$city_id) {
            $this->sendErrorResponse(mysqli_error($this->db));
        } else {
            $this->sendSuccessResponse('response', array(), "City Added Successfully", $access_token);
        }
    }

    private function addTravelRequestCode() { // Add BTA
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $admin_id = $this->_request['admin_id'];
        $spoc_id = $this->_request['spoc_id'];
        $group_id = $this->_request['group_id'];
        $subgroup_id = $this->_request['subgroup_id'];

        $tr_no = $this->_request['tr_no'];
        $valid_from = $this->_request['valid_from'];
        $valid_to = $this->_request['valid_to'];
        $remarks = $this->_request['remarks'];
        $people_id = $this->_request['people_id'];
        $project_code = $this->_request['project_code'];
        $booking_email = $this->_request['booking_email'];
        $is_oyo_booking = $this->_request['is_oyo_booking'];
        $budget_per_night = $this->_request['budget_per_night'];

        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        $people_contact = $this->_request['people_contact'];

        try {
            if (!$people_id) {
                $has_dummy_email = 0;
                if (!$people_email) {
                    $people_email = 'a' . time() . $i . "@taxivaxi.com";
                    $has_dummy_email = 1;
                }

                $sqlp = mysqli_query($this->db, "SELECT id from PEOPLE where people_email = '$people_email' OR (people_cid = '$people_cid' AND admin_id = '$admin_id')");
                if (mysqli_num_rows($sqlp) > 0) {
                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $people_id = $rltp['id'];
                } else {
                    $query = "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$people_cid','$people_name','$people_contact','$people_email',$has_dummy_email)";

                    mysqli_query($this->db, $query);
                    $people_id = mysqli_insert_id($this->db);
                }
            }

            if (!$people_id) {
                $response = array(
                    'success' => "0",
                    'error' => "Employee Not Added Successfully in BTA. Please Try Again!"
                );
                $this->response($this->json($response), 200);
            }

            $query = "INSERT INTO travel_request_codes (admin_id, tr_no, valid_from, valid_to, remarks, people_id, project_code, booking_email, is_oyo_booking, budget_per_night, taxivaxi_user_id) VALUES ('$admin_id', '$tr_no', '$valid_from', '$valid_to', '$remarks', '$people_id', '$project_code', '$booking_email', '$is_oyo_booking', '$budget_per_night', '$auth_id')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $tr_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Travel Request/BTA Code "' . $tr_no . '" Added Successfully!'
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
                    'error' => mysqli_error($this->db)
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

    private function editTravelRequestCode() {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $tr_id = $this->_request['tr_id'];

        $admin_id = $this->_request['admin_id'];
        $spoc_id = $this->_request['spoc_id'];
        $group_id = $this->_request['group_id'];
        $subgroup_id = $this->_request['subgroup_id'];

        $tr_no = $this->_request['tr_no'];
        $valid_from = $this->_request['valid_from'];
        $valid_to = $this->_request['valid_to'];
        $remarks = $this->_request['remarks'];
        $people_id = $this->_request['people_id'];
        $project_code = $this->_request['project_code'];
        $booking_email = $this->_request['booking_email'];
        $is_oyo_booking = $this->_request['is_oyo_booking'];
        $budget_per_night = $this->_request['budget_per_night'];

        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        $people_contact = $this->_request['people_contact'];

        try {
            /*
             * if(!$people_id)
             * {
             * $has_dummy_email = 0;
             * if(!$people_email)
             * {
             * $people_email = 'a'.time().$i."@taxivaxi.com";
             * $has_dummy_email = 1;
             * }
             *
             * $sqlp = mysqli_query($this->db,"SELECT id from PEOPLE where people_email = '$people_email' OR (people_cid = '$people_cid' AND admin_id = '$admin_id')");
             * if(mysqli_num_rows($sqlp) > 0)
             * {
             * $rltp = mysqli_fetch_array($sqlp,MYSQLI_ASSOC);
             * $people_id = $rltp['id'];
             * }
             * else
             * {
             * $query = "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$people_cid','$people_name','$people_contact','$people_email',$has_dummy_email)";
             *
             * mysqli_query($this->db,$query);
             * $people_id = mysqli_insert_id($this->db);
             * }
             * }
             */
            $query = "UPDATE travel_request_codes SET valid_from = '$valid_from', valid_to = '$valid_to', remarks = '$remarks', project_code = '$project_code', booking_email = '$booking_email', is_oyo_booking = '$is_oyo_booking', budget_per_night = '$budget_per_night' WHERE id = '$tr_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $query = "INSERT INTO travel_request_code_edit_log (tr_id, admin_id, tr_no, valid_from, valid_to, remarks, people_id, project_code, booking_email, is_oyo_booking, budget_per_night, taxivaxi_user_id) VALUES ('$tr_id', '$admin_id', '$tr_no', '$valid_from', '$valid_to', '$remarks', '$people_id', '$project_code', '$booking_email', '$is_oyo_booking', '$budget_per_night', '$taxivaxi_admin_id')";
                mysqli_query($this->db, $query);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Travel Request/BTA Code "' . $tr_no . '" Edited Successfully!'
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
                    'error' => mysqli_error($this->db)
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

    private function getTravelRequestCodes() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $user_type = $this->_request['user_type'];

        $type = $this->_request['type'];

        try {
            $query = "SELECT tr.*,a.corporate_name,p.people_name, p.people_cid, p. people_contact, p.people_email 
				FROM travel_request_codes `tr` 
				INNER JOIN admins `a` ON tr.admin_id = a.id 
				INNER JOIN people `p` on p.id = tr.people_id WHERE 1";

            switch ($type) {
                case '1': // Upcoming
                    {
                        $query .= " and valid_from > DATE(now())";
                        break;
                    }
                case '2': // Active
                    {
                        $query .= " and DATE(now()) between valid_from and valid_to";
                        break;
                    }
                case '3': // Archived
                    {
                        $query .= " and valid_to < DATE(now())";
                        break;
                    }
                default: {
                        $query .= "";
                        break;
                    }
            }

            if ($admin_id)
                $query .= " and tr.admin_id = '$admin_id'";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result2 = array(
                    'access_token' => $token_id,
                    'TravelRequestCodes' => $result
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
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAdminTravelRequestCodes() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->_request['admin_id'];

        try {
            $query = "SELECT tr.*,a.corporate_name,p.people_name, p.people_cid, p. people_contact, p.people_email 
				FROM travel_request_codes `tr` 
				INNER JOIN admins `a` ON tr.admin_id = a.id 
				INNER JOIN people `p` on p.id = tr.people_id WHERE tr.admin_id = '$admin_id'";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $valid_from = strtotime($rlt['valid_from']);
                    $valid_to = strtotime($rlt['valid_to']);
                    $current_date_time = strtotime(date('Y-m-d 00:00'), time());
                    if ($valid_from > $current_date_time)
                        $rlt['code_type'] = '1';
                    elseif ($valid_from <= $current_date_time && $current_date_time <= $valid_to)
                        $rlt['code_type'] = '2';
                    elseif ($valid_to < $current_date_time)
                        $rlt['code_type'] = '3';

                    array_push($result, $rlt);
                }

                $result2 = array(
                    'access_token' => $token_id,
                    'TravelRequestCodes' => $result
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
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function viewTravelRequestCode() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $tr_id = $this->_request['tr_id'];

        try {
            $query = "SELECT tr.*,a.corporate_name,p.id `people_id`, p.people_name, p.people_cid, p. people_contact, p.people_email, p.user_id, p.subgroup_id, p.group_id, ta.username `created_by`
				FROM travel_request_codes `tr` 
				INNER JOIN admins `a` ON tr.admin_id = a.id 
				INNER JOIN people `p` on p.id = tr.people_id 
				LEFT JOIN taxivaxi_admins `ta` on ta.id = tr.taxivaxi_user_id
				WHERE tr.id = '$tr_id'";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $tr_no = $rlt['tr_no'];

                $query_b = "SELECT b.id, b.reference_no,b.status,b.booking_date,b.arrival_datetime,b.dep_datetime,b.days,b.auth_accept_time,b.room_occupancy,b.assigned_hotel,b.city,b.assigned_room_type, b.portal_used, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id where b.tr_no = '$tr_no' and b.status_spoc = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,3,4) order by b.arrival_datetime asc";

                $sql_b = mysqli_query($this->db, $query_b);
                if (mysqli_num_rows($sql_b) > 0) {
                    while ($rlt_b = mysqli_fetch_array($sql_b, MYSQLI_ASSOC)) {
                        $result[] = $rlt_b;
                    }
                }
                $result2 = array(
                    'access_token' => $token_id,
                    'TravelRequestCode' => $rlt,
                    'Bookings' => $result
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
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getIDNameAllCompanies() {
        $token_id = $this->_request['access_token'];
        // $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT id,corporate_name FROM admins");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                // var_dump($result);
                $result = array(
                    'access_token' => $token_id,
                    'Companies' => $result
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
                    'error' => 'No Result Found'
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

    private function getDistance() {
        $pickup_location = $this->_request['pickup_location'];
        $garage_location = $this->_request['garage_location'];

        $pickup_location = str_replace(' ', '%20', $pickup_location);
        $garage_location = str_replace(' ', '%20', $garage_location);

        $garage_distance = distance($pickup_location, $garage_location);

        $this->sendSuccessResponse('data', array(
            'pickup_location' => $pickup_location,
            'garage_location' => $garage_location,
            'garage_distance' => $garage_distance
                ), "Garage Distance Found", "NA");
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

    private function addBill() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters        
        $bill_type_for_tds_id = $this->_request['bill_type_for_tds_id'];
        $taxivaxi_billing_entity = $this->_request['taxivaxi_billing_entity'];
        $bill_type_id = 0;
        $service_type_id = 0;

        if ($this->_request['bill_type_id'])
            $bill_type_id = $this->_request['bill_type_id'];
        if ($this->_request['service_type_id'])
            $service_type_id = $this->_request['service_type_id'];

        $service_usage_from_date = $this->_request['service_usage_from_date'];
        $service_usage_from_to = $this->_request['service_usage_from_to'];
        $reimbursement_amount = $this->_request['reimbursement_amount'];
        $total_tax_percentage = $this->_request['total_tax_percentage'];
        $total_tax_cgst = $this->_request['total_tax_cgst'];
        $total_tax_sgst = $this->_request['total_tax_sgst'];
        $total_tax_igst = $this->_request['total_tax_igst'];
        $taxivax_account_id = $this->_request['taxivax_account_id'];


        $bill_no = $this->_request['bill_no'];
        $company_id = $this->_request['company_id'];
        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);
        $bill_type = $service_type_id - 1;
        $service_date = $service_usage_from_date;
        $po_number = mysqli_escape_string($this->db, $this->_request['po_number']);
        $basic_value = $this->_request['basic_value'];
        $management_fee = 0;
        if ($this->_request['management_fee'])
            $management_fee = $this->_request['management_fee'];
        $extras = $this->_request['extra'];
        $bill_amount = $this->_request['bill_amount'];
        $tds = $this->_request['tds'];
        $total_tax = $total_tax_cgst + $total_tax_sgst + $total_tax_igst;
        $invoice_count = $this->_request['invoice_count'];
        $comment = mysqli_escape_string($this->db, $this->_request['comment']);
        $bill_date = $this->_request['bill_date'];
        $bill_data = $this->_request['bill_data'];
        $bill_copy = $this->_request['bill_copy'];
        $bill_copy_byclient = $this->_request['bill_copy_byclient'];

        $payable_amount = $bill_amount - $tds;

        try {
            $get_corp_code = "SELECT `corporate_code` FROM `admins` WHERE `id` = '$company_id'";

            $rlt_get_corp_code1 = mysqli_query($this->db, $get_corp_code);
            $rlt_get_corp_code = mysqli_fetch_array($rlt_get_corp_code1, MYSQLI_ASSOC);
            $corporate_code = $rlt_get_corp_code['corporate_code'];

            $bill_reference_no = strtoupper($corporate_code . 'BILL' . $bill_no);

            $query = "INSERT INTO `bills` (`id`,`billing_entity`, `bill_type`, `service_date`, `po_number`, `basic_value`, `management_fee`, `extras`, `bill_amount`, `tds`, `calculated_tds`, `total_tax`, `created_at`, `modified_at`, `bill_reference_no`, `admin_id`, `invoice_count`, `comment`, `bill_date`, `bill_data`, `bill_copy`,payable_amount,bill_type_for_tds_id,taxivaxi_billing_entity, service_type_id,service_usage_from_date,service_usage_from_to,reimbursement_amount,total_tax_percentage,total_tax_cgst,total_tax_sgst,total_tax_igst,taxivax_account_id,bill_copy_byclient) VALUES ('$bill_no', '$billing_entity', '$bill_type', '$service_date', '$po_number', '$basic_value', '$management_fee', '$extras', '$bill_amount', '$tds', '$tds', '$total_tax', '$bill_date', now(), '$bill_reference_no', '$company_id', '$invoice_count', '$comment', '$bill_date', '$bill_data', '$bill_copy','$payable_amount','$bill_type_for_tds_id','$taxivaxi_billing_entity', '$service_type_id','$service_usage_from_date','$service_usage_from_to','$reimbursement_amount','$total_tax_percentage','$total_tax_cgst','$total_tax_sgst','$total_tax_igst','$taxivax_account_id','$bill_copy_byclient')";

            mysqli_query($this->db, $query);

            if (mysqli_error($this->db)) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }

            /* $sql = 'select b.*,tbe.billing_entity_name,tbe.billing_company_name,tbe.billing_city,tbe.address_1,tbe.address_2,tbe.address_3,tbe.gst_id,tbe.pan_no,tbe.cin_number,cbe.entity_name client_entity_name, cbe.billing_company_name,cbe.billing_city client_billing_city,cbe.contact_name,cbe.address_1 client_address_1,cbe.address_2 client_address_2,cbe.address_3 client_address_3, cbe.gst_id client_gst_id, cbe.pan_no client_pan_no, tba.beneficiary_name,tba.bank_name,tba.bank_branch,tba.account_number,tba.ifsc_code,tba.micr_code from bills b 
              LEFT JOIN taxivaxi_billing_entities tbe ON tbe.id=b.taxivaxi_billing_entity
              LEFT JOIN billing_entities cbe ON cbe.entity_name=b.billing_entity
              LEFT JOIN taxivaxi_bank_accounts tba ON tba.id=b.taxivax_account_id
              where b.id ='.$bill_no;
              $rlt_fdsa = mysqli_query($this->db, $sql);
              $rlt = mysqli_fetch_array($rlt_fdsa, MYSQLI_ASSOC);

              $bill_html = $this->createBillHTML($rlt);
              $filename = $this->createPDF($rlt,$bill_html,1);
              $query_update = mysqli_query($this->db,"UPDATE bills SET bill_copy='$filename' WHERE id = $bill_no"); */


            $success = array('success' => "1", 'message' => "$bill_no - Bill Added Successully", 'error' => "");
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getLastBillNumber() {
        $result = mysqli_query($this->db, "SHOW TABLE STATUS LIKE 'bills' ");
        $data = mysqli_fetch_array($result, MYSQLI_ASSOC);
        $next_increment = $data['Auto_increment'];

        $response = array(
            'success' => "1",
            'id' => $next_increment
        );
        $this->response($this->json($response), 200);
    }

    private function saveMultipleBillPayments() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $voucher_id = $this->_request['voucher_id'];
        $voucher_remain_amount = $this->_request['voucher_remain_amount'];
        $voucher_reference_no = $this->_request['voucher_reference_no'];

        // Request Parameters
        $company_id = $this->_request['company_id'];

        $bill_ids = $this->_request['bill_ids'];
        $pay_bill_amount = $this->_request['pay_bill_amount'];
        $pay_tds = $this->_request['pay_tds'];
        $pay_payable_amount = $this->_request['pay_payable_amount'];
        $pay_payment_amount = $this->_request['pay_payment_amount'];
        $pay_tds_reduce = $this->_request['pay_tds_reduce'];
        $pay_payment_mode = $this->_request['pay_payment_mode'];
        $pay_reference_no = $this->_request['pay_reference_no'];
        $pay_comment = $this->_request['pay_comment'];
        $pay_date = $this->_request['pay_date'];

        $remaning_amount = $pay_payable_amount - $pay_payment_amount;

        try {

            if ($voucher_id) {

                $update_remaning_amount = $voucher_remain_amount - $pay_payment_amount;

                $update_paid_query = "UPDATE client_payment_vouchers SET total_payment_amount = total_payment_amount + '$pay_payment_amount', remaining_amount = '$update_remaning_amount' WHERE id = '$voucher_id'";

                $mesg = mysqli_query($this->db, $update_paid_query);

                if ($update_remaning_amount >= 50) {

                    $query_paid2 = "INSERT INTO `client_payment_voucher_payments` (`client_voucher_id`, `payment_amount`, `reference_no`, `payment_date`) VALUES ( '$voucher_id', '$pay_payment_amount', '$pay_reference_no', '$pay_date');";
                    mysqli_query($this->db, $query_paid2);

                    $update_paid_query = "UPDATE bills SET is_paid = '2' WHERE id IN ($bill_ids)";
                    $mesg = mysqli_query($this->db, $update_paid_query);

                    $idsss = explode(",", $bill_ids);

                    foreach ($idsss as $id) {
                        $id = trim($id);
                        $query_paid2 = "INSERT INTO `bill_payments` (`bill_id`, `payment_amount`, `payment_date`, `payment_mode`,`payment_reference_no`) VALUES ( '$id', '$pay_payment_amount', '$pay_date', '$pay_payment_mode','$pay_reference_no');";
                        mysqli_query($this->db, $query_paid2);
                    }
                } else {

                    $query_paid = "INSERT INTO `client_payment_voucher_payments` (`client_voucher_id`, `payment_amount`, `reference_no`, `payment_date`) VALUES ( '$voucher_id', '$pay_payment_amount', '$pay_reference_no', '$pay_date');";
                    mysqli_query($this->db, $query_paid);

                    $update_paid_query = "UPDATE bills SET is_paid = '1', outstanding_amount = 0 WHERE id IN ($bill_ids)";
                    $mesg = mysqli_query($this->db, $update_paid_query);

                    $idsss = explode(",", $bill_ids);

                    foreach ($idsss as $id) {
                        $id = trim($id);
                        $query_paid2 = "INSERT INTO `bill_payments` (`bill_id`, `payment_amount`, `payment_date`, `payment_mode`,`payment_reference_no`) VALUES ( '$id', '$pay_payment_amount', '$pay_date', '$pay_payment_mode','$pay_reference_no');";
                        mysqli_query($this->db, $query_paid2);
                    }
                }
            } else {

                $query = "INSERT INTO `client_payment_vouchers` (`bill_ids`, `total_bill_amount`, `total_tds`, `total_payable_amount`, `total_payment_amount`, `remaining_amount`, `tds_paid`, `payment_mode`,`payment_reference_no`, `comment`,`payment_date`) VALUES ( '$bill_ids', '$pay_bill_amount', '$pay_tds', '$pay_payable_amount', '$pay_payment_amount', '$remaning_amount','$pay_tds_reduce', '$pay_payment_mode', '$pay_reference_no', '$pay_comment','$pay_date');";
                mysqli_query($this->db, $query);

                $last_insert_id = mysqli_insert_id($this->db);

                $get_corp_code = "SELECT `corporate_code` FROM `admins` WHERE `id` = '$company_id'";
                $rlt_get_corp_code1 = mysqli_query($this->db, $get_corp_code);
                $rlt_get_corp_code = mysqli_fetch_array($rlt_get_corp_code1, MYSQLI_ASSOC);
                $corporate_code = $rlt_get_corp_code['corporate_code'];
                $refrance_no = strtoupper($corporate_code . '_VOUCHER_' . $last_insert_id);

                $update_paid_query1 = "UPDATE client_payment_vouchers SET voucher_reference_no = '$refrance_no' WHERE id = '$last_insert_id'";
                $mesg = mysqli_query($this->db, $update_paid_query1);

                if ($remaning_amount >= 50) {

                    $query_paid2 = "INSERT INTO `client_payment_voucher_payments` (`client_voucher_id`, `payment_amount`, `reference_no`, `payment_date`) VALUES ( '$last_insert_id', '$pay_payment_amount', '$pay_reference_no', '$pay_date');";
                    mysqli_query($this->db, $query_paid2);

                    $update_paid_query = "UPDATE bills SET is_paid = '2' WHERE id IN ($bill_ids)";
                    $mesg = mysqli_query($this->db, $update_paid_query);

                    $idsss = explode(",", $bill_ids);

                    foreach ($idsss as $id) {
                        $id = trim($id);
                        $query_paid2 = "INSERT INTO `bill_payments` (`bill_id`, `payment_amount`, `payment_date`, `payment_mode`,`payment_reference_no`) VALUES ( '$id', '$pay_payment_amount', '$pay_date', '$pay_payment_mode','$pay_reference_no');";
                        mysqli_query($this->db, $query_paid2);
                    }
                } else {

                    $query_paid = "INSERT INTO `client_payment_voucher_payments` (`client_voucher_id`, `payment_amount`, `reference_no`, `payment_date`) VALUES ( '$last_insert_id', '$pay_payment_amount', '$pay_reference_no', '$pay_date');";
                    mysqli_query($this->db, $query_paid);

                    $update_paid_query = "UPDATE bills SET is_paid = '1' WHERE id IN ($bill_ids)";
                    $mesg = mysqli_query($this->db, $update_paid_query);

                    $idsss = explode(",", $bill_ids);

                    foreach ($idsss as $id) {
                        $id = trim($id);
                        $query_paid2 = "INSERT INTO `bill_payments` (`bill_id`, `payment_amount`, `payment_date`, `payment_mode`,`payment_reference_no`) VALUES ( '$id', '$pay_payment_amount', '$pay_date', '$pay_payment_mode','$pay_reference_no');";
                        mysqli_query($this->db, $query_paid2);
                    }
                }
            }

            $success = array(
                'success' => "1",
                'message' => "Multiple Bills Paid Successully",
                'error' => $update_paid_query1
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

    private function getAllClientPaymentVouchers() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "SELECT * FROM `client_payment_vouchers` WHERE 1 ";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'ClientVouchers' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getClientVouchersDetailsByid() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $voucher_id = $this->_request['id'];
        $query = "SELECT * FROM `client_payment_vouchers` WHERE id ='$voucher_id' ";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'ClientVouchers' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getClientVouchersPaymentByid() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $voucher_id = $this->_request['id'];
        $query = "SELECT * FROM `client_payment_voucher_payments` WHERE client_voucher_id ='$voucher_id' ";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'vouchers_payment' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function downloadTicketbyServiceType() {

        $token_id = $this->_request['access_token'];
        $admin = $this->checkTaxivaxiAdmin($token_id);

        $company_id = $this->_request['company_id'];
        $service_type = $this->_request['service_type'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $date_type = $this->_request['date_type'];

        if ($service_type == 'taxi') 
        {
            $query = "SELECT b.id, b.duty_slip, b.reference_no from bookings `b` WHERE b.admin_id = '$company_id' AND (b.pickup_datetime between '$from_date' AND '$to_date')";
        } 
        elseif ($service_type == 'bus') 
        {
            $query = "SELECT b.id, i.ticket, b.reference_no from bus_bookings `b` INNER JOIN bus_invoice `i` ON i.booking_id = b.id WHERE b.admin_id = '$company_id' AND (b.pickup_datetime_taxivaxi between '$from_date' AND '$to_date')";
        } 
        elseif ($service_type == 'train') 
        {
            $query = "SELECT b.id, i.ticket, b.reference_no from train_bookings `b` INNER JOIN train_invoice `i` ON i.booking_id = b.id WHERE b.admin_id = '$company_id' AND (b.pickup_datetime_taxivaxi between '$from_date' AND '$to_date')";
        } 
        elseif ($service_type == 'flight') 
        {
            $query = "SELECT b.id, i.voucher,i.ticket, b.reference_no from flight_bookings `b` INNER JOIN flight_invoice `i` ON i.booking_id = b.id WHERE b.admin_id = '$company_id'";
            if($date_type == "booking_date")
                 $query .= "AND (b.booking_datetime between '$from_date' AND '$to_date')";
            else
                $query .= "AND (b.departure_datetime_taxivaxi between '$from_date' AND '$to_date')";
            
        } 
        elseif ($service_type == 'hotel') 
        {
            $query = "SELECT b.id, i.voucher, i.seller_voucher, i.hotel_voucher from hotel_bookings `b` INNER JOIN hotel_invoice `i` ON i.booking_id = b.id WHERE b.admin_id = '$company_id' AND (b.dep_datetime between '$from_date' AND '$to_date')";
        } 
        elseif ($service_type == 'bill') 
        {
            $query = "SELECT b.id, b.bill_copy, b.bill_reference_no from bills `b` WHERE b.admin_id = '$company_id' AND (b.created_at between '$from_date' AND '$to_date')";
        }


        try {

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'TicketData' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error 2' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    // Get All People with Details
    private function getAllPeopleForFrro() {
        $token_id = $this->_request['access_token'];
        $is_download = $this->_request['is_download'];
        $user_type = $this->_request['user_type'];

        $admin_id = 0;

        if ($user_type == 'spoc') {
            $admin_id = $this->checkEmployee($token_id);
        } else if ($user_type == 'cauthone') {
            $admin_id = $this->checkAuthoneGetAdmin($token_id);
        } else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $is_client = $this->_request['is_client'];
        try {
            $query = "SELECT p.*,g.group_name,sg.subgroup_name,s.user_name `spoc_name` , q.*
					from people `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id
                                        left join frro_questionnaire_employee_details `q` on p.id = q.employee_id";
            if ($user_type == 'spoc')
                $query .= " where p.admin_id IN (SELECT admin_id from users where id = '$admin_id') and p.is_active = '1'";
            else
                $query .= " where p.admin_id ='$admin_id'";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Employee Name'] = $rlt['people_name'];
                    $rlt2['EMP ID'] = $rlt['people_cid'];
                    $rlt2['Email'] = $rlt['people_email'];
                    $rlt2['Contact'] = $rlt['people_contact'];
                    $rlt2['Age'] = $rlt['age'];
                    $rlt2['Gender'] = $rlt['gender'];
                    $rlt2['SPOC'] = $rlt['spoc_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['ID Proof Type'] = $rlt['id_proof_type'];
                    $rlt2['ID Proof No'] = $rlt['id_proof_no'];
                    $rlt2['Department'] = $rlt['department'];
                    $rlt2['Designation'] = $rlt['designation'];
                    $rlt2['Band'] = $rlt['band'];
                    $rlt2['Reporting Manager'] = $rlt['reporting_manager_name'];
                    $rlt2['Home Location'] = $rlt['home_city'];

                    $rlt2['Passport Number'] = $rlt['passport_no'];
                    if (!empty($rlt['passport_issue_date']) || $rlt['passport_issue_date'] == '1970-01-01') {
                        $rlt2['Passport Issue Date'] = date('d-m-Y', strtotime($rlt['passport_issue_date']));
                    } else {
                        $rlt2['Passport Issue Date'] = '';
                    }

                    if (!empty($rlt['passport_expiry_date']) || $rlt['passport_expiry_date'] == '1970-01-01') {
                        $rlt2['Passport Expiry Date'] = date('d-m-Y', strtotime($rlt['passport_expiry_date']));
                    } else {
                        $rlt2['Passport Expiry Date'] = '';
                    }


                    $rlt2['Visa Number'] = $rlt['visa_number'];

                    if (!empty($rlt['visa_expiry_date']) || $rlt['visa_expiry_date'] == '1970-01-01') {
                        $rlt2['Visa Expiry Date'] = date('d-m-Y', strtotime($rlt['visa_expiry_date']));
                    } else {
                        $rlt2['Visa Expiry Date'] = '';
                    }


                    $rlt2['Current Location'] = $rlt['current_location'];
                    $rlt2['Current Stay Address'] = $rlt['current_stay_address'];

                    if (!empty($rlt['company_contract_expiry_date']) || $rlt['company_contract_expiry_date'] == '1970-01-01') {
                        $rlt2['Company Contract Expiry Date'] = date('d-m-Y', strtotime($rlt['company_contract_expiry_date']));
                    } else {
                        $rlt2['Company Contract Expiry Date'] = '';
                    }

                    if (!empty($rlt['formc_expiry_date']) || $rlt['formc_expiry_date'] == '1970-01-01') {
                        $rlt2['Form-C Expiry Date'] = date('d-m-Y', strtotime($rlt['formc_expiry_date']));
                    } else {
                        $rlt2['Form-C Expiry Date'] = '';
                    }

                    $rlt2['Lease Status'] = $rlt['lease_status'];

                    $rlt2['Father Name'] = $rlt['father_name'];
                    $rlt2['Mother Name'] = $rlt['mother_name'];
                    $rlt2['Spouse Name'] = $rlt['spouse_name'];
                    $rlt2['Height'] = $rlt['height'];
                    $rlt2['Relegion'] = $rlt['relegion'];
                    $rlt2['Out India Address'] = $rlt['outind_address'];
                    $rlt2['Out India City'] = $rlt['outind_city'];
                    $rlt2['Out India Country'] = $rlt['outind_country'];
                    $rlt2['India Address'] = $rlt['ind_address'];
                    $rlt2['India City'] = $rlt['ind_city'];
                    $rlt2['India Country'] = $rlt['ind_country'];
                    $rlt2['Embarkation Place'] = $rlt['embarkation_place'];
                    $rlt2['Embarkation City'] = $rlt['embarkation_city'];
                    $rlt2['Embarkation Country'] = $rlt['embarkation_country'];

                    if (!empty($rlt['date_of_arrival']) || $rlt['date_of_arrival'] == '1970-01-01') {
                        $rlt2['date_of_arrival'] = date('d-m-Y', strtotime($rlt['date_of_arrival']));
                    } else {
                        $rlt2['date_of_arrival'] = '';
                    }


                    $rlt2['Disembarkation Place'] = $rlt['disembarkation_place'];
                    $rlt2['Mode Of Journey'] = $rlt['mode_of_journey'];
                    $rlt2['Trip Number'] = $rlt['trip_number'];
                    $rlt2['Purpose Of Visit'] = $rlt['purpose_of_visit'];
                    $rlt2['Is Military'] = $rlt['is_military'];

                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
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

    private function getBillTypeForTDS() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "SELECT * FROM `bill_type_for_tds` WHERE 1";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'Type' => $result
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
                'error' => 'No Result Found' . $query
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getTaxivaxiBillingEntities() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "SELECT * FROM `taxivaxi_billing_entities` WHERE 1 ";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'BillingEntities' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAllServiceTypes() {

        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        
        if($user_type == 'admin'){
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else{
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
        }
        
        $query = "SELECT * FROM `service_types` WHERE is_deleted = 0";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'ServiceTypes' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllServiceTypesCotrav() {

        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        
        if($user_type == 'admin'){
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else{
            $admin_id = $this->checkTaxivaxiAdmin($token_id);
        }
        
        if($admin_id === '1'){
            $query = "SELECT * FROM `service_types` WHERE id in (1,2,3,4,5,6,7)";
        }else{
            $query = "SELECT * FROM `service_types` WHERE id in (2,3,4,5,6,7)";
        }
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                if($rlt['service_name'] == 'Local'){
                    $rlt['service_name'] = "Local Cab";
                }elseif($rlt['service_name'] == 'Outstation'){
                    $rlt['service_name'] = "Outstation Cab";
                }else{
                    $rlt['service_name'] = $rlt['service_name'];
                }
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'ServiceTypes' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxivaxiBankAccounts() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "SELECT * FROM `taxivaxi_bank_accounts` WHERE 1 ";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'Accounts' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAllClientPurchaseOrders() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $client_id = $this->_request['admin_id'];

        $query = "SELECT * FROM `client_purchase_orders` WHERE is_active=1 and admin_id=" . $client_id;
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'PONumbers' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }

    public function createPDF($rlt, $html, $is_bill = 0, $is_voucher = 0) {
        $reference_no = $rlt['reference_no'];
        if ($is_bill)
            $reference_no = $rlt['bill_reference_no'];
        //$reference_no = time();
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('TaxiVaxi');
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

        $pdf->SetFont('dejavusans', '', 10, '', true);

        // Add a page
        // This method has several options, check the source code documentation for more information.
        $pdf->AddPage();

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

        //$output_path = "/home2/taxivaxi/public_html/corporate/public_html/images/bills/";
        $output_path = "C:/xampp/htdocs/corp.tv/public_html/images/bills/";

        $pdf->Output($output_path . $reference_no . '.pdf', 'F');
        $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '.pdf';


        $s3Client = new S3Client([
            'region' => AMAZON_REGION,
            'version' => AMAZON_VERSION,
            'credentials' => [
                'key' => AMAZON_KEY,
                'secret' => AMAZON_SECRET,
            ]
        ]);

        $directory_name = 'Bill/' . date('Y') . '/' . date('m') . '/' . date('d');
        $bucket = 'aws-taxivaxi-bucket';

        $key = $directory_name . '/' . $reference_no . '.pdf';
        $source = fopen($output_path . $reference_no . '.pdf', 'rb');

        $uploader = new ObjectUploader(
                $s3Client,
                $bucket,
                $key,
                $source
        );

        try {
            $result = $uploader->upload();
            if ($result["@metadata"]["statusCode"] == '200') {
                //print('<p>File successfully uploaded to ' . $result["ObjectURL"] . '.</p>');
                return $result["ObjectURL"];
            } else {
                return $output_path . $reference_no . '.pdf';
            }
            //print($result);
        } catch (MultipartUploadException $e) {
            rewind($source);
            $uploader = new MultipartUploader($s3Client, $source, [
                'state' => $e->getState(),
            ]);
            return $uploader;
        }

        return $output_path . $reference_no . '.pdf';


        //============================================================+
        // END OF FILE
        //============================================================+
    }

    function createBillHTML($rlt) {
        $html = '<!DOCTYPE html>
<html>
<head>
<title>Local Invoice</title>

</head>
<body style="font-family: Arial;">

<div style="font-size:9px;">
<table border="0" cellspacing="0" cellpadding="0">
<tbody>
<tr>
<td colspan="4">';
        $html .= '<img src="https://corporate.taxivaxi.com/image/header.jpg">';
        $html .= '</td>
</tr>
</tbody>
</table>

<div style="border-left: 1px solid #444;border-right: 1px solid #444;border-bottom: 1px solid #444;">
<table border="1" width="100%" cellspacing="0" cellpadding="3" style="border-left: 0px solid #fff;border-right: 0px solid #fff;">
<tbody>

<tr align="center">
<td colspan="4">
<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;margin: 3px 0;">TAX INVOICE</p>
</td>
</tr>

<tr>
<td width="50%" style="border-right: 1px solid #444;">
<table width="100%" style="">
<tbody>
<tr>
<th align="left" width="40%;">BILLED BY : </th>';
        $html .= '<td width="60%;">' . $rlt['billing_entity_name'] . ',<br>
' . $rlt['billing_company_name'] . ',<br>
' . $rlt['address_1'] . ',<br>
' . $rlt['address_2'] . ',
' . $rlt['address_3'] . ',
' . $rlt['billing_city'] . ',<br>
India
</td>';
        $html .= '</tr>
<tr>
<th align="left" width="40%;">BILL DATE : </th>
<td width="60%;">' . date('d-m-Y', strtotime($rlt['bill_date'])) . '</td>
</tr>
<tr>
<th align="left" width="40%;">BILL NUMBER : </th>
<td width="60%;">' . $rlt['bill_reference_no'] . '</td>
</tr>';
        $html .= '<tr>
<th align="left" width="40%;">GSTIN : </th>
<td width="60%;">' . $rlt['gst_id'] . '</td>
</tr>
<tr>
<th align="left" width="40%;">Pan Number : </th>
<td>' . $rlt['pan_no'] . '</td>
</tr>
<tr>
<th align="left" width="40%;">CIN Number : </th>
<td width="60%;">' . $rlt['cin_number'] . '</td>
</tr>';
        $html .= '</tbody>
</table>
</td>

<td width="50%">
<table width="100%" style="">
<tbody>
<tr>
<th align="left" width="40%;">BILL TO : </th>
<td width="60%;">' . $rlt['client_entity_name'] . ',' . $rlt['billing_company_name'] . '<br>
' . $rlt['client_address_1'] . ',' . $rlt['client_address_2'] . ',' . $rlt['client_address_2'] . '<br>
</td>
</tr>
<tr>
<th align="left" width="40%;">GSTIN : </th>
<td width="60%;">' . $rlt['client_gst_id'] . '
</td>
</tr>
<tr>
<th align="left" width="40%;">Booked By : </th>
<td width="60%;">' . $rlt['user_name'] . ' | ' . $rlt['user_contact'] . '</td>
</tr>
<tr>
<th align="left" width="40%;">SAC Code : </th>
<td width="60%;">998559</td>
</tr>
</tbody>
</table>
</td>
</tr>

<tr align="center">
<td colspan="2">
<p style="margin: 3px 0;">USAGE TYPE: <b>' . $rlt['bill_reference_no'] . '</b></p>
</td>
</tr>

<tr align="center">
<td colspan="2">
<p style="margin: 3px 0;">BOOKING ID: <b>' . $rlt['bill_reference_no'] . '</b></p>
</td>
</tr>
</tbody>
</table>


<div style="margin: 1% 0;">

<table border="0">
<tbody>


<tr>
<td width="50%" style="">
<table width="100%" style="padding-left:5px;">
<tbody>
<tr>
<th align="left" width="60%;">&nbsp;</th>
<td width="40%;">&nbsp;</td>
</tr>
<tr>
<th align="left" width="60%;">&nbsp;</th>
<td width="40%;">&nbsp;</td>
</tr>
<tr>
<th align="left" width="60%;">&nbsp;</th>
<td width="40%;">&nbsp;</td>
</tr>
<tr>
<th align="left" width="60%;">&nbsp;</th>
<td width="40%;">&nbsp;</td>
</tr>
</tbody>
</table>
</td>

<td width="50%">
<table width="100%" style="">
<tbody>
<tr>
<th align="left" width="70%;">&nbsp;</th>
<td width="30%;">&nbsp;</td>
</tr>
<tr>
<th align="left" width="70%;">&nbsp;</th>
<td width="30%;">&nbsp;</td>
</tr>
<tr>
<th align="left" width="70%;">&nbsp;</th>
<td width="30%;">&nbsp;</td>
</tr>

</tbody>
</table>
</td>
</tr>
</tbody>
</table>
</div>

<div>
<table border="0" style="padding-left:5px;">
<tr></tr>
<tr>
<th align="left">Reimbursement Amount</th>
<td>' . $rlt['reimbursement_amount'] . '</td>
</tr>
<tr>
<th align="left">Taxable Amount</th>
<td>' . $rlt['basic_value'] . '</td>
</tr>
<tr>
<th align="left">Extra Amount</th>
<td>' . $rlt['extras'] . '</td>
</tr>
<tr>
<th align="left">TDS</th>
<td>' . number_format(round($rlt['tds'], 2), 2, '.', ',') . '</td>
</tr>
<tr>
<th align="left">CGST</th>
<td>' . $rlt['total_tax_cgst'] . '</td>
</tr>
<tr>
<th align="left">SGST</th>
<td>' . $rlt['total_tax_sgst'] . '</td>
</tr>
<tr>
<th align="left">IGST</th>
<td>' . $rlt['total_tax_igst'] . '</td>
</tr>
<tr>
<th align="left" style="font-size: 11px;"><b>TOTAL</b></th>
<td style="font-size: 11px;"><b>INR ' . number_format(round($rlt['bill_amount'], 2), 2, '.', ',') . '</b></td>
</tr>
</table>
</div>

</div>

<div style="">
<table border="0" cellpadding="2" cellspacing="0" width="100%" style="">';
        $html .= '<tr>
<td style="border: 1px solid #444;">For ' . $rlt['billing_company_name'] . '</td>
</tr>';
        $html .= '<tr>
<td style="height: 40px;border-left:1px solid #444;border-right:1px solid #444;"></td>
</tr>
<tr>
<td style="border-bottom: 1px solid #444;border-left:1px solid #444;border-right:1px solid #444;">Authorized Signatory</td>
</tr>
</table>
</div>

<div style="">
<table border="0" cellpadding="2" cellspacing="0" width="100%" style="">';
        $html .= '<tr><td style="width:30%">Bank Name</td><td>' . $rlt['bank_name'] . '</td></tr>
<tr><td>Beneficiary Name</td><td>' . $rlt['beneficiary_name'] . '</td></tr>
<tr><td>Account Number</td><td>' . $rlt['account_number'] . '</td></tr>
<tr><td>Branch</td><td>' . $rlt['bank_branch'] . '</td></tr>
<tr><td>MICR Code</td><td>' . $rlt['micr_code'] . '</td></tr>
<tr><td>IFSC Code</td><td>' . $rlt['ifsc_code'] . '</td></tr>';
        $html .= '
</table>
</div>

</div>

</body>
</html>';
        return $html;
    }

    private function getAllPurchaseOrders() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = "SELECT client_purchase_orders.*,admins.corporate_name,service_types.service_name FROM `client_purchase_orders` left join admins on admins.id = client_purchase_orders.admin_id left join service_types on service_types.id = client_purchase_orders.service_type WHERE 1";
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                array_push($result, $rlt);
            }
            $result = array(
                'access_token' => $token_id,
                'PONumbers' => $result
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
                'error' => 'No Result Found'
            );
            $this->response($this->json($response), 200);
        }
    }

    private function addBillTypeForTDS() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $name = $this->_request['name'];
        $tds_percentage = $this->_request['tds_percentage'];
        $is_active = $this->_request['is_active'];

        $id = $this->_request['id'];

        if ($id) {
            $query = "UPDATE bill_type_for_tds SET name='$name', tds_percentage='$tds_percentage', is_active='$is_active' where id='$id'";
        } else {
            $query = "INSERT into bill_type_for_tds (name, tds_percentage, is_active) VALUES ('$name', '$tds_percentage','$is_active')";
        }
        $sql = mysqli_query($this->db, $query);
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => "Action Successfully..!"
        );
        $this->response($this->json($success), 200);
    }

    private function addBillServiceType() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['id'];
        $name = $this->_request['name'];

        if ($id) {
            $query = "UPDATE service_types SET service_name='$name' where id='$id'";
        } else {
            $query = "INSERT into service_types (service_name) VALUES ('$name')";
        }
        $sql = mysqli_query($this->db, $query);
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => "Action Successfully..!"
        );
        $this->response($this->json($success), 200);
    }

    private function addNewPoNumbers() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['id'];
        $cadmin_id = $this->_request['admin_id'];
        $po_numbers = $this->_request['po_numbers'];
        $po_date = $this->_request['po_date'];
        $is_active = $this->_request['is_active'];
        $po_attachment = $this->_request['po_attachment'];
        $po_amount = $this->_request['po_amount'];
        $billed_amount = 0;
        $remaining_amount = $po_amount;
        $service_type = $this->_request['service_type'];
        $subject = mysqli_escape_string($this->db, $this->_request['subject']);

        if ($id) {
            if (!empty($po_attachment))
                $query = "UPDATE client_purchase_orders SET admin_id='$cadmin_id', po_numbers='$po_numbers',po_date='$po_date',is_active='$is_active',po_attachment='$po_attachment',po_amount='$po_amount',billed_amount='$billed_amount',remaining_amount='$remaining_amount',service_type='$service_type',subject='$subject' where id='$id'";
            else
                $query = "UPDATE client_purchase_orders SET admin_id='$cadmin_id', po_numbers='$po_numbers',po_date='$po_date',is_active='$is_active',po_amount='$po_amount',billed_amount='$billed_amount',remaining_amount='$remaining_amount',service_type='$service_type',subject='$subject' where id='$id'";
        } else {
            $query = "INSERT into client_purchase_orders (admin_id,po_numbers,po_date,is_active,po_attachment,po_amount,billed_amount,remaining_amount,service_type,subject) VALUES ('$cadmin_id','$po_numbers','$po_date','$is_active','$po_attachment','$po_amount','$billed_amount','$remaining_amount','$service_type','$subject')";
        }
        $sql = mysqli_query($this->db, $query);

        //$this->sendErrorResponse($query);
        if (mysqli_error($this->db)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        } else {
            $success = array('success' => "1", "error" => "", "response" => "$po_numbers added successfully");
            $this->response($this->json($success), 200);
        }
    }

    private function addNewTaxiVaxiBillingEntities() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['id'];
        $billing_entity_name = $this->_request['billing_entity_name'];
        $billing_company_name = $this->_request['billing_company_name'];
        $billing_state = $this->_request['billing_state'];
        $billing_city = $this->_request['billing_city'];
        $address_1 = $this->_request['address_1'];
        $address_2 = $this->_request['address_2'];
        $address_3 = $this->_request['address_3'];
        $gst_id = $this->_request['gst_id'];
        $pan_no = $this->_request['pan_no'];
        $cin_number = $this->_request['cin_number'];

        if ($id) {
            $query = "UPDATE taxivaxi_billing_entities SET billing_entity_name='$billing_entity_name', billing_company_name='$billing_company_name', billing_state = '$billing_state' billing_city='$billing_city', address_1='$address_1', address_2='$address_2', address_3='$address_3', gst_id='$gst_id', pan_no='$pan_no', cin_number='$cin_number' where id='$id'";
        } else {
            $query = "INSERT into taxivaxi_billing_entities (billing_entity_name, billing_company_name, billing_state, billing_city, address_1, address_2, address_3, gst_id, pan_no, cin_number) VALUES ('$billing_entity_name', '$billing_company_name', '$billing_state', '$billing_city', '$address_1', '$address_2', '$address_3', '$gst_id', '$pan_no', '$cin_number')";
        }
        $sql = mysqli_query($this->db, $query);
        $success = array('success' => "1", "error" => "", "response" => "Action Successfully..!");
        $this->response($this->json($success), 200);
    }

    private function addNewTaxiVaxiBankAccounts() {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['id'];
        $bank_name = $this->_request['bank_name'];
        $beneficiary_name = $this->_request['beneficiary_name'];
        $bank_branch = $this->_request['bank_branch'];
        $account_number = $this->_request['account_number'];
        $ifsc_code = $this->_request['ifsc_code'];
        $micr_code = $this->_request['micr_code'];
        $is_active = $this->_request['is_active'];

        if ($id) {
            $query = "UPDATE taxivaxi_bank_accounts SET bank_name='$bank_name',beneficiary_name='$beneficiary_name',bank_branch='$bank_branch',account_number='$account_number',ifsc_code='$ifsc_code',micr_code='$micr_code',is_active='$is_active' where id='$id'";
        } else {
            $query = "INSERT into taxivaxi_bank_accounts (bank_name,beneficiary_name,bank_branch,account_number,ifsc_code,micr_code,is_active) VALUES ('$bank_name','$beneficiary_name','$bank_branch','$account_number','$ifsc_code','$micr_code','$is_active')";
        }
        $sql = mysqli_query($this->db, $query);
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => "Action Successfully..!"
        );
        $this->response($this->json($success), 200);
    }

    private function getAllTcsTaxiEmployees() {
        $token_id = $this->_request['access_token'];
        $is_download = $this->_request['is_download'];
        $user_type = $this->_request['user_type'];

        $admin_id = 0;

        if ($user_type == 'spoc') {
            $admin_id = $this->checkEmployee($token_id);
        } else if ($user_type == 'cauthone') {
            $admin_id = $this->checkAuthoneGetAdmin($token_id);
        } else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $is_client = $this->_request['is_client'];
        try {
            $query = "SELECT p.*,g.group_name,sg.subgroup_name,s.user_name `spoc_name` 
					from tcs_taxi_employees `p`
					left join `groups` `g` on p.group_id = g.id
					left join subgroups `sg` on p.subgroup_id = sg.id
					left join users `s` on p.user_id = s.id";
            if ($user_type == 'spoc')
                $query .= " where p.admin_id IN (SELECT admin_id from users where id = '$admin_id') and p.is_active = '1'";
            else
                $query .= " where p.admin_id ='$admin_id'";

            $query .= " ORDER BY p.is_active desc";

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
                    if (!empty($_POST)) {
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
                        if (!empty($_POST['search']['value'])) {

                            /* WHERE Clause for searching */
                            for ($i = 0; $i < count($_POST['columns']); $i++) {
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
                        } /* END SEARCH */ else {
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
    private function viewTcsTaxiPeople() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        if ($user_type == 'spoc')
            $admin_id = $this->checkEmployee($token_id);
        else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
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

    private function editTcsTaxiPeople() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        if ($user_type == 'spoc')
            $admin_id = $this->checkEmployee($token_id);
        else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }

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

        if ($spoc_id == '0' || $spoc_id == 0) {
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
            if (mysqli_num_rows($sqltag) > 0) {
                $rlt = mysqli_fetch_array($sqltag, MYSQLI_ASSOC);
                $id = $rlt['id'];

                mysqli_query($this->db, "UPDATE tcs_spoc_employee_tagging SET is_expired = 1 WHERE id = '$id'");

                //$this->sendErrorResponse("Employee is already tagged for the selected date.");
            }


            $query = mysqli_query($this->db, "UPDATE tcs_taxi_employees SET user_id = '$spoc_id', group_id='$group_id', subgroup_id='$subgroup_id' ,is_active='$is_active',tagging_start_date='$tagging_start_date',tagging_end_date='$tagging_end_date' WHERE id = '$people_id'");
            if ($query) {
                //$expire_query = mysqli_query($this->db, "UPDATE tcs_spoc_employee_tagging SET is_expired=1 WHERE employee_id = '$people_id'");
                if ($is_active == '0') {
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
                $result = array(
                    'people_id' => $sqltag,
                    'message' => 'Employee Tagging Done Successfully',
                    'People' => $people_details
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
                    'error' => 'Could not edit!!'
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

    private function addTcsTaxiPeople() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $user_id = $this->_request['user_id']; // Spoc Id
        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        $people_contact = $this->_request['people_contact'];
        $date_of_birth = $this->_request['date_of_birth'];
        $gender = $this->_request['gender'];
        $home_city = $this->_request['home_city'];
        $aadhar_card_number = $this->_request['aadhar_card_number'];
        $tagging_start_date = $this->_request['tagging_start_date'];
        $tagging_end_date = $this->_request['tagging_end_date'];


        try {
            // Get details from spoc table (adminid, groupid, subgroupid)
            $sql = mysqli_query($this->db, "SELECT admin_id, group_id, subgroup_id from users where id = '$user_id' ");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $group_id = intval($rlt['group_id']);
            $subgroup_id = intval($rlt['subgroup_id']);

            // Add new people
            mysqli_query($this->db, "INSERT into tcs_taxi_employees (admin_id,group_id,subgroup_id,user_id,people_cid,people_name,people_contact,people_email,aadhar_card_number,home_city,gender,date_of_birth,tagging_start_date,tagging_end_date) VALUES ('$admin_id','$group_id','$subgroup_id','$user_id','$people_cid','$people_name', '$people_contact','$people_email','$aadhar_card_number','$home_city','$gender','$date_of_birth','$tagging_start_date','$tagging_end_date')");
            $new_id = mysqli_insert_id($this->db);

            if (!$new_id) {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db)
                );
                $this->response($this->json($response), 200);
            }

            //$expire_query = mysqli_query($this->db, "UPDATE tcs_spoc_employee_tagging SET is_expired=1 WHERE employee_id = '$new_id'");
            $query_tagging = "INSERT INTO tcs_spoc_employee_tagging(employee_id,spoc_id,tagging_start_date,tagging_end_date) VALUES('$new_id','$user_id','$tagging_start_date','$tagging_end_date')";
            $sql = mysqli_query($this->db, $query_tagging);

            $result = array(
                'people_id' => $new_id,
                'message' => 'Employee Added Successfully'
            );

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage() . " " . $e->getLine()
            );
            $this->response($this->json($response), 200);
        }
    }

    public function taxiTcsEmployeeBySpoc() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        if ($user_type == 'Taxivaxi') {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $spoc_id = $this->_request['spoc_id'];
        } else
            $spoc_id = $this->checkEmployee($token_id);


        try {
            $sql = mysqli_query($this->db, "SELECT * from users where id = '$spoc_id' LIMIT 1");
            $rlt1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $admin_id = $rlt1['admin_id'];
            $has_single_employee = $rlt1['has_single_employee'];

            $query = "SELECT p.id, tte.people_cid, tte.people_name, tte.people_email, tte.people_contact, tte.home_city, tte.admin_id, tte.group_id, tte.subgroup_id, tte.user_id, tte.age, tte.gender, tte.fcm_regid, tte.date_of_birth  from tcs_taxi_employees `tte` inner join people `p` on p.people_email = tte.people_email and p.admin_id = tte.admin_id where tte.user_id = '$spoc_id' and tte.is_active = 1 order by people_name";
            //$query = "SELECT * from tcs_taxi_employees where admin_id = '$admin_id' and is_active = 1 order by people_name";


            if ($user_type == 'Taxivaxi') {
                $query = "SELECT * from tcs_taxi_employees where admin_id = '$admin_id' and is_active = 1 order by people_name";
            }

            if ($has_single_employee == '1')
                $query = "SELECT * from tcs_taxi_employees where user_id = '$spoc_id' and is_active = 1 LIMIT 1";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Spoc' => $rlt1, 'People' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id, 'Spoc' => $rlt1);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function addAssessmentServiceDate() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        $assessment_id = $this->_request['assessment_id']; // Spoc Id
        $valid_from = $this->_request['valid_from'];
        $valid_till = $this->_request['valid_till'];

        try {

            $query_tagging = "INSERT INTO assessment_code_service_dates(assessment_id,admin_login_id,valid_from,valid_till) VALUES('$assessment_id','$admin_id','$valid_from','$valid_till')";
            $sql = mysqli_query($this->db, $query_tagging);

            $result = array(
                'assessment_id' => $assessment_id,
                'message' => 'Service Date Added Successfully'
            );

            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage() . " " . $e->getLine()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAllAssessmentServiceDates() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        if ($user_type == 'spoc')
            $admin_id = $this->checkEmployee($token_id);
        else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $assessment_id = $this->_request['assessment_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from assessment_code_service_dates where is_deleted=0 AND assessment_id = '$assessment_id' AND valid_till >= DATE(NOW())");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }

                $result = array(
                    'access_token' => $token_id,
                    'Dates' => $result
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

    private function getAllCodesByServiceDate() {
        $token_id = $this->_request['access_token'];
        // $employee_id = $this->checkEmployee($token_id);
        $admin_id = $this->_request['admin_id'];
        $user_type = $this->_request['user_type'];

        $is_download = $this->_request['is_download'];
        $show_all = $this->_request['show_all_assessment_codes'];

        try {
            $query = '';

            if ($show_all == '1')
                $query = "select * from assessment_codes ORDER BY is_active desc";
            elseif ($user_type == 'cadmin') {
                if ($admin_id == 1 || $admin_id == '1')
                    $query = "SELECT * from assessment_codes WHERE DATE(NOW()) between from_date and to_date and admin_id = '$admin_id'";
                else
                    $query = "select * from assessment_codes where admin_id='$admin_id' ORDER BY is_active desc";
            } else
                $query = "SELECT * from assessment_codes WHERE DATE(NOW()) between from_date and to_date and admin_id = '$admin_id'";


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
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTCSEmployeeTaggingDates() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        if ($user_type == 'spoc')
            $admin_id = $this->checkEmployee($token_id);
        else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $employee_id = $this->_request['employee_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT e.*, u.user_name spoc_name, sg.subgroup_name region_name from tcs_spoc_employee_tagging e LEFT JOIN users u ON u.id=e.spoc_id LEFT JOIN subgroups sg ON sg.id=u.subgroup_id WHERE e.employee_id ='$employee_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }

                $result = array(
                    'access_token' => $token_id,
                    'Dates' => $result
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

    private function deleteAssessmentServiceDates() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        if ($user_type == 'spoc')
            $admin_id = $this->checkEmployee($token_id);
        else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $assessment_id = $this->_request['assessment_id'];
        $current_date_time = strtotime(date('Y-m-d hh:mm'), time());
        try {
            $sql = mysqli_query($this->db, "UPDATE assessment_code_service_dates SET is_deleted=1,deleted_date=NOW() WHERE id = '$assessment_id'");

            if ($sql) {
                $result = array();

                $result = array(
                    'access_token' => $token_id,
                    'Dates' => $result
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
                    'error' => 'No such Code Found'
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

    private function changeEmployeeServiceDateStatus() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        $admin_id = 0;

        if ($user_type == 'spoc')
            $admin_id = $this->checkEmployee($token_id);
        else {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        $id = $this->_request['id'];
        $selected_val = $this->_request['selected_val'];

        try {
            $sql = mysqli_query($this->db, "UPDATE tcs_spoc_employee_tagging SET is_expired='$selected_val' WHERE id = '$id'");

            if ($sql) {
                $result = array();

                $result = array(
                    'access_token' => $token_id,
                    'Dates' => $result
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
                    'error' => 'No such Row Found'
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

    public function getEmployeeBySpocAndPickupDate() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $pickup_datetime = $this->_request['pickup_datetime'];

        if ($user_type == 'Taxivaxi') {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $spoc_id = $this->_request['spoc_id'];
        } else
            $spoc_id = $this->checkEmployee($token_id);
        try {
            $sql = mysqli_query($this->db, "SELECT * from users where id = '$spoc_id' LIMIT 1");
            $rlt1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $admin_id = $rlt1['admin_id'];
            $has_single_employee = $rlt1['has_single_employee'];

            $pickup_datetimemysql = date('Y-m-d', strtotime($pickup_datetime));

            $query = "SELECT distinct p.id, p.people_name FROM tcs_taxi_employees `tte` INNER JOIN people p ON p.people_cid = tte.people_cid INNER JOIN tcs_spoc_employee_tagging `t` ON tte.id = t.employee_id WHERE p.user_id = '$spoc_id' AND DATE('$pickup_datetimemysql') BETWEEN t.tagging_start_date and t.tagging_end_date AND t.is_expired = 0";
            //$query = "SELECT * from tcs_taxi_employees where admin_id = '$admin_id' and is_active = 1 order by people_name";


            if ($user_type == 'Taxivaxi') {
                $query = "SELECT * from tcs_taxi_employees where admin_id = '$admin_id' and is_active = 1 order by people_name";
            }

            if ($has_single_employee == '1')
                $query = "SELECT * from tcs_taxi_employees where user_id = '$spoc_id' and is_active = 1 LIMIT 1";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Spoc' => $rlt1, 'People' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $query, 'Spoc' => $pickup_datetime);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function checkSuperAdmin($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable",
            );
            $this->response($this->json($response), 406);
        }
        if (empty($token_id)) {
            $response = array(
                'success' => "0",
                'error' => "Access Token Empty",
            );
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select tat.taxivaxi_admin_id from taxivaxi_admins_access_tokens `tat` left join taxivaxi_admins `ta` ON tat.taxivaxi_admin_id=ta.id  where access_token = '$token_id' && is_super_admin=1");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $user_id = $user['taxivaxi_admin_id'];
                return $user_id;
            } else {
                $response = array(
                    'success' => "0",
                    'error' => "Access Token Invalid",
                );
                $this->response($this->json($response), 200);
            }
        }
    }

    private function totalBookingDetails() {
        $token_id = $this->_request['access_token'];
        /*
         * $response = array('success' => "0", 'error' => $token_id);
         * $this->response($this->json($response),200);
         */
        $admin = $this->checkSuperAdmin($token_id);

        try {
            $query = "CALL `getAllBookingsDetails`";
            $sql = mysqli_query($this->db, $query);

            $results = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $results[] = $row;
            }

            $result = array(
                'access_token' => $accessToken, // Replace with appropriate access token variable or value
                'TotalBookings' => $results,
            );

            $success = array(
                'success' => "1",
                "error" => "0",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getMonthlyTotalBooking() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkSuperAdmin($token_id);
        $monthNo = $this->_request['monthNo'];

        try {
            $query = "CALL `getMonthWiseBookingDetails`($monthNo)";
            $sql = mysqli_query($this->db, $query);

            $results = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $results[] = $row;
            }

            $result = array(
                'access_token' => $accessToken, // Replace with appropriate access token variable or value
                'TotalBookings' => $results,
            );

            $success = array(
                'success' => "1",
                "error" => "0",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAssignedBookingDetailsByAssignDate() {
        $token_id = $this->_request['access_token'];
        $this->checkSuperAdmin($token_id);
        $bookingType = $this->_request['bookingType'];

        try {
            $query = "CALL `getBookingDetailsByAssignDate`";
            $sql = mysqli_query($this->db, $query);

            $results = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $results[] = $row;
            }

            $result = array(
                'access_token' => $accessToken, // Replace with appropriate access token variable or value
                'TotalBookings' => $results,
            );

            $success = array(
                'success' => "1",
                "error" => "0",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getMonthlyBookingDetails() {
        $token_id = $this->_request['access_token'];
        $this->checkSuperAdmin($token_id);
        $monthNo = $this->_request['month'];
        $yearNo = $this->_request['year'];

        try {
            $query = "CALL `getMonthWiseBookingDetails`($monthNo,$yearNo)";
            $sql = mysqli_query($this->db, $query);

            $results = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $results[] = $row;
            }

            $result = array(
                'access_token' => $token_id, // Replace with appropriate access token variable or value
                'TotalBookings' => $results,
            );

            $success = array(
                'success' => "1",
                "error" => "0",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

    private function taxivaxiAdminBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $query = "CALL `taxivaxiAdminTotalBookings`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings,
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getAdminYearlyBookingDetails() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $yearNo = $this->_request['year'];
        $monthNo = $this->_request['month'];

        try {
            $query = "CALL `getAdminYearlyBookingDetails`($auth_id,$yearNo,$monthNo)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings,
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

    private function searchRegex() {
        try {
            $from = $this->_request['from'];
            $to = $this->_request['to'];

            mysqli_query($this->db, "SELECT * from bookings where pickup_location like '%$from%' and pickup_location like '%$to%'");
        } catch (Exception $e) {
            echo "123";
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

    private function sendMultipleRequestCurl($nodes) {
        $curl_arr = array();
        $master = curl_multi_init();
        $node_count = count($nodes);

        for ($i = 0; $i < $node_count; $i++) {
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

    private function sendSMS() {
        $msg = $this->_request['msg'];
        $contact_no = $this->_request['contact_no'];
        $sms_sender_id = $this->_request['sms_sender_id'];
        if ($sms_sender_id)
            sendESMS($contact_no, $msg, $sms_sender_id);
        else
            sendESMS($contact_no, $msg);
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


    private function addNewEmployee() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        if(empty($subgroup_id) || empty($group_id)){
            $sqlpp=mysqli_query($this->db,"SELECT subgroup_id,group_id from users where id='$spoc_id' limit 1");
            $rltpp = mysqli_fetch_array($sqlpp, MYSQLI_ASSOC);
            $subgroup_id=$rltpp['subgroup_id'];
            $group_id=$rltpp['group_id'];
        }
       

        $company_id = $this->_request['company_id'];
        $subgroup_id = $this->_request['subgroup_id'];
        $group_id = $this->_request['group_id'];
        $spoc_id = $this->_request['spoc_id'];

        $people_cid = $this->_request['people_cid'];
        $people_name = $this->_request['people_name'];
        $people_email = $this->_request['people_email'];
        
        $mandatory_fields = array();
        $setting_sql = mysqli_query($this->db, "SELECT has_booking_restrict_asper_policies FROM admins WHERE id = '" . (int) $company_id . "' LIMIT 1");
        if ($setting_sql && mysqli_num_rows($setting_sql) > 0) {
            $setting = mysqli_fetch_array($setting_sql, MYSQLI_ASSOC);
            $mandatory_fields = $this->getClientEmployeeMandatoryFields(
                $company_id,
                $setting['has_booking_restrict_asper_policies']
            );
        }

        $designation = $this->_request['designation'];
        $department = $this->_request['department'];
        if (!empty($mandatory_fields)) {
            $missing_fields = array();
            if (in_array('employee_id', $mandatory_fields) && trim((string) $people_cid) === '') {
                $missing_fields[] = 'Employee ID';
            }
            if (in_array('position', $mandatory_fields) && trim((string) $designation) === '') {
                $missing_fields[] = 'Position';
            }
            if (in_array('department', $mandatory_fields) && trim((string) $department) === '') {
                $missing_fields[] = 'Department';
            }

            if (!empty($missing_fields)) {
                $response = array(
                    'success' => "0",
                    'error' => implode(', ', $missing_fields) . ' required for selected company'
                );
                $this->response($this->json($response), 200);
            }
        }
        
        if(empty($people_cid)){
            $people_cid = time();
        }
        if(empty($people_email)){
            $people_email = time() . '@cotrav.co';
        }
        $people_contact = $this->_request['people_contact'];
        
        $gender = $this->_request['gender'];
        $date_of_birth = $this->_request['date_of_birth'];
        
        $age = $this->getAge($date_of_birth);

        $id_proof_type = $this->_request['id_proof_type'];
        $id_proof_no = $this->_request['id_proof_no'];
        $is_active = 1;
        
        $designation = $this->_request['designation'];
        $department = $this->_request['department'];
        $is_cxo = $this->_request['is_cxo'];
        $home_city = $this->_request['home_city'];
        $home_address = $this->_request['home_address'];
        $assistant_id = $this->_request['assistant_id'];
        
        if (empty($assistant_id))
            $assistant_id = 0;
        try {
            $sqlp = mysqli_query($this->db, "select id from people where people_email = '$people_email' OR (people_cid = '$people_cid' AND admin_id = '$company_id')");
            if (mysqli_num_rows($sqlp) > 0) {
                $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                $success = array('success' => "1", "error" => "", "alreadyexist" => "Employee with same ID or Email already exist");
                $this->response($this->json($success), 200);
            }else{
               
                $query = "INSERT into people (admin_id,subgroup_id,group_id,user_id,people_cid,
                        people_name,people_email,people_contact,age,gender,id_proof_type,id_proof_no,
                        is_active,is_cxo,assistant_id,designation, department, home_city,home_address,
                        date_of_birth) VALUES ('$company_id','$subgroup_id','$group_id',
                        '$spoc_id', '$people_cid','$people_name','$people_email',
                        '$people_contact','$age','$gender','$id_proof_type','$id_proof_no','$is_active',
                        '$is_cxo','$assistant_id','$designation', '$department', '$home_city','$home_address',
                        '$date_of_birth')";
                
                mysqli_query($this->db, $query);
                $new_id = mysqli_insert_id($this->db);
                
                if ($new_id) {
                    $result=[];
                    $result['employee_id'] = $new_id;
                    $result['name'] = $people_name;
                    $result['number'] = $people_contact;
                    $response = array('status' => 'success', 'message' => "Employee Added Successfully." ,'result' =>$result);
                    $this->response($this->json($response), 200);
                } else {
                    $response = array('success' => $query, 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage() . " " . $e->getLine());
            $this->response($this->json($response), 200);
        }
    }

    private function getAge($birthDate)
    {
        $currentDate = date("d-m-Y");
        $age = date_diff(date_create($birthDate), date_create($currentDate));
        return $age->format("%y"); 
    }

    private function getAllAssistantAdmin(){
        $token_id = $this->_request['access_token'];
        $company_id = $this->_request['company_id'];
        try{
            $query_p = "SELECT p.id,p.people_name
            from people `p` where admin_id = '$company_id'";
    
            $sql_p = mysqli_query($this->db, $query_p);
    
            $result =[];
            if (mysqli_num_rows($sql_p) > 0) {
                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                    $result[] = $rlt_p;
                }
            }
    
            $success = array('success' => "1", "error" => "", "assistant" => $result);
    
            $this->response($this->json($success), 200);
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getFeedbackDetails()
    {
        $type_id = $this->_request['type_id'];
        
        $query = "SELECT id,feedback_detail FROM feedback_details WHERE type_id = '$type_id'";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                array_push($logs,$rlt);
            }
            
            $response = array(
                'success' => "1",
                'error' => "0",
                'result' => $logs
            );
            $this->response($this->json($response), 200);
            
        }else{
            $response = array(
                'success' => "0",
                'error' => "1",
                'message' => "No Result Found"
            );
            $this->response($this->json($response), 200);
        }
    }


    private function getAllTaxivaxiBillingEntities() {
        $access_token = $this->_request['access_token'];
        // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        // $admin_id = $this->_request['admin_id'];
        
        $booking_id = $this->_request['booking_id'];
        $service = $this->_request['service'];
        // $service = 'taxi';
        
            $admin_id = 0;
            if($service === 'taxi'){
                $query = "SELECT b.admin_id from bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }else if($service === 'bus'){
                $query = "SELECT b.admin_id from bus_bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }else if($service === 'flight'){
                $query = "SELECT b.admin_id from flight_bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }else if($service === 'hotel'){
                $query = "SELECT b.admin_id from hotel_bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }else if($service === 'train'){
                $query = "SELECT b.admin_id from train_bookings `b` WHERE id = '$booking_id'";
                $sql = mysqli_query($this->db, $query);
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
            }
            

        $query = "SELECT * from billing_entities";
        if ($admin_id) {
            $query .= " WHERE admin_id = '$admin_id'";
        }

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql)) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $rlt;
            }

            $result = array(
                'access_token' => $token_id,
                'BillingEntities' => $result
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result
            );
            $this->response($this->json($success), 200);
        } else {
            $this->sendErrorResponse("No Bill Entity Found");
        }
    }
    
    private function allDesignations(){
        $admin_id = $this->_request['admin_id'];
        
        $query = "SELECT id,name FROM designations WHERE admin_id = '$admin_id'";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                if (trim($rlt['name']) !== '') {
                    array_push($logs, $rlt);
                }
            }
            
            $response = array(
                'success' => "1",
                'error' => "0",
                'result' => $logs
            );
            $this->response($this->json($response), 200);
            
        }else{
            $response = array(
                'success' => "0",
                'error' => "1",
                'message' => "No Result Found"
            );
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function allTravelPolicy(){
        $token_id = $this->_request['access_token'];
        $people_id = $this->checkPeople($token_id);
        
        $admin_id = $this->_request['admin_id'];
        
        $query = "SELECT 
            d.name AS designation_name,
            bbp.max_budget AS bus_budget,bbp.class as bus_class,
            fbp.max_budget AS flight_budget,fbp.cabin_class_allowed as flight_cabin_class_allowed,
            trbp.max_budget AS train_budget,trbp.quota as train_quota,
            tbp.max_budget AS taxi_budget,tbp.tour_type as taxi_tour_type,
            hbp.max_budget AS hotel_budget,hbp.tier as hotel_tier,hbp.meal_plan as hotel_meal_plan, GROUP_CONCAT(DISTINCT c.name ORDER BY c.name ASC) AS hotel_city_names,
            GROUP_CONCAT(DISTINCT hc.hotel_category ORDER BY hc.hotel_category ASC) AS hotel_categories,
            GROUP_CONCAT(DISTINCT tc.name ORDER BY tc.name ASC) AS taxi_city_names,
            COALESCE(aec.train_support_email, default_aec.train_support_email) AS train_support_email,
            COALESCE(aec.bus_support_email, default_aec.bus_support_email) AS bus_support_email,
            COALESCE(aec.cab_support_email, default_aec.cab_support_email) AS cab_support_email,
            COALESCE(aec.hotel_support_email, default_aec.hotel_support_email) AS hotel_support_email,
            COALESCE(aec.flight_support_email, default_aec.flight_support_email) AS flight_support_email
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        LEFT JOIN admins a ON a.id = p.admin_id
        LEFT JOIN bus_budget_policies bbp ON bbp.designation_id = d.id
        LEFT JOIN flight_budget_policies fbp ON fbp.designation_id = d.id
        LEFT JOIN train_budget_policies trbp ON trbp.designation_id = d.id
        LEFT JOIN taxi_budget_policies tbp ON tbp.designation_id = d.id
        LEFT JOIN hotel_budget_policies hbp ON hbp.designation_id = d.id
        LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)
        LEFT JOIN hotel_categories hc ON FIND_IN_SET(hc.id, hbp.hotel_category_id)
        LEFT JOIN cities tc ON FIND_IN_SET(tc.id, tbp.city_ids)
        left join admin_email_customize `aec` on aec.admin_id = a.id
        LEFT JOIN admin_email_customize default_aec ON default_aec.admin_id = 0
        WHERE p.id = '$people_id' 
        group by p.id";
        
        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        $bus = $rlt['bus_class'];
                        
        
                        $bus_values = explode(',', $bus);
                        
                        $bus_names = array();
                        
                        foreach ($bus_values as $bus_value) {
                            switch (trim($bus_value)) {
                                case '1':
                                    $bus_names[] = "AC Sleeper";
                                    break;
                                case '2':
                                    $bus_names[] = "AC Seater";
                                    break;
                                case '3':
                                    $bus_names[] = "NON AC Sleeper";
                                    break;
                                case '4':
                                    $bus_names[] = "NON AC Seater";
                                    break;
                                default:
                                    $bus_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['bus_eligibilty'] = implode(', ', $bus_names);
                        
                        
                        $train = $rlt['train_quota'];
        
                        $train_values = explode(',', $train);
                        
                        $train_names = array();
                        
                        foreach ($train_values as $train_value) {
                            switch (trim($train_value)) {
                                case '1':
                                    $train_names[] = "Tatkal";
                                    break;
                                case '2':
                                    $train_names[] = "Premium Tatkal";
                                    break;
                                case '3':
                                    $train_names[] = "General";
                                    break;
                                default:
                                    $train_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['train_eligibility'] = implode(', ', $train_names);
                        
                        $taxi = $rlt['taxi_tour_type'];
        
                        $taxi_values = explode(',', $taxi);
                        
                        $taxi_names = array();
                        
                        foreach ($taxi_values as $taxi_value) {
                            switch (trim($taxi_value)) {
                                case '1':
                                    $taxi_names[] = "Local";
                                    break;
                                case '2':
                                    $taxi_names[] = "Outstation";
                                    break;
                                case '3':
                                    $taxi_names[] = "Radio";
                                    break;
                                default:
                                    $taxi_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['taxi_eligibility'] = implode(', ', $taxi_names);
                        
                        
                        $flight = $rlt['flight_cabin_class_allowed'];
        
                        $flight_values = explode(',', $flight);
                        
                        $flight_names = array();
                        
                        foreach ($flight_values as $flight_value) {
                            switch (trim($flight_value)) {
                                case '1':
                                    $flight_names[] = "First Class";
                                    break;
                                case '2':
                                    $flight_names[] = "Business";
                                    break;
                                case '3':
                                    $flight_names[] = "Premium Economy";
                                    break;
                                case '4':
                                    $flight_names[] = "Economy";
                                    break;
                                default:
                                    $flight_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['flight_eligibility'] = implode(', ', $flight_names);
                        
                        
                        $meal = $rlt['hotel_meal_plan'];
        
                        $meal_values = explode(',', $meal);
                        
                        $meal_names = array();
                        
                        foreach ($meal_values as $meal_value) {
                            switch (trim($meal_value)) {
                                case '1':
                                    $meal_names[] = "Breakfast";
                                    break;
                                case '2':
                                    $meal_names[] = "Lunch";
                                    break;
                                case '3':
                                    $meal_names[] = "Dinner";
                                    break;
                                case '4':
                                    $meal_names[] = "Snacks";
                                    break;
                                default:
                                    $meal_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        
                        $rlt['hotel_eligibility_meal'] = implode(', ', $meal_names);
                        
                        $tier = $rlt['hotel_tier'];
                        
                            switch ($tier) {
                                case '1':
                                    $tier_name = "Tier 1";
                                    break;
                                case '2':
                                    $tier_name = "Tier 2";
                                    break;
                                case '3':
                                    $tier_name = "Tier 3";
                                    break;
                            }
                        $rlt['hotel_eligibility_tier'] = $tier_name;
                array_push($logs,$rlt);
            }
            
            $response = array(
                'success' => "1",
                'error' => "0",
                'result' => $logs
            );
            $this->response($this->json($response), 200);
            
        }else{
            $response = array(
                'success' => "0",
                'error' => "1",
                'message' => "No Result Found"
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function changeApiEnvironment() {

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $environment = $this->_request['environment'];
        $provider =$this->_request['provider'];

        try {
            mysqli_query($this->db, "UPDATE api_settings SET is_active_environment='0' WHERE provider='$provider'");

            $sql = mysqli_query($this->db, "UPDATE api_settings SET is_active_environment='1' WHERE environment='$environment' AND provider='$provider'");
            if(mysqli_error($this->db)){
                    $success = array('success' => "1","error" => "","response" => 'Api Environment Change Successfully.');
                    $this->response($this->json($success), 200);
            }else{
                    $success = array('success' => "1","error" => "","response" => 'Api Environment Change Successfully.');
                    $this->response($this->json($success), 200); 
            }
        } catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage() );
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function excaltionmatrixbyadmin() {

        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];
        
        
        
        if($user == 'admin'){
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else if($user == 'approver2'){
            $admin = $this->checkAuthtwoadmin($token_id);
            $admin_id = $admin['admin_id'];
        }else if($user == 'approver1'){
            $admin = $this->checkAuthoneadmin($token_id);
            $admin_id = $admin['admin_id'];
        }else if($user == 'spoc'){
            $admin = $this->checkSpocAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else{
            $admin = $this->checkPeopleadmin($token_id);
            $admin_id = $admin['admin_id'];
        }
        
        
        try {
            $query = "SELECT ta.email, ta.contact_no, ta.username, st.service_name, st.id as service_type_id, el.level_name, el.description
                      FROM escalation_contacts ec
                      LEFT JOIN taxivaxi_admins ta ON ta.id = ec.taxivaxi_user_id
                      LEFT JOIN service_types st ON st.id = ec.service_type_id
                      LEFT JOIN escalation_levels el ON el.id = ec.escalation_level_id
                      WHERE ec.admin_id = '$admin_id'";
            
            $sql = mysqli_query($this->db, $query);
    
            if (mysqli_num_rows($sql) > 0) {
                $groupedResults = array();
    
                // Fetch each row and group by service_type_id, including service_name
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $service_type_id = $rlt['service_type_id'];
                    $service_name = $rlt['service_name'];
    
                    // If the service_type_id doesn't exist in the groupedResults array, create an empty array
                    if (!isset($groupedResults[$service_name])) {
                        $groupedResults[$service_name] = array();
                    }
    
                    // Push the contact details to the relevant service_name group
                    array_push($groupedResults[$service_name], $rlt);
                }
    
                // Prepare the response
                $response = array(
                    'success' => "1",
                    'error' => "0",
                    'result' => $groupedResults
                );
                $this->response($this->json($response), 200);
    
            } else {
                $response = array(
                    'success' => "0",
                    'error' => "1",
                    'message' => "No Result Found"
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    public function checkPeopleadmin($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT people_access_tokens.people_id,people.admin_id from people_access_tokens 
            left join people on people.id = people_access_tokens.people_id
            where people_access_tokens.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $employee = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                // $employee_id = $employee['people_id'];
                return $employee;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    
    public function checkAuthoneadmin($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT
					subgroup_authenticater_acess_tokens.subgroup_authenticater_id,subgroup_authenticater.admin_id from subgroup_authenticater_acess_tokens
					left join subgroup_authenticater on subgroup_authenticater.id = subgroup_authenticater_acess_tokens.subgroup_authenticater_id
 					where subgroup_authenticater_acess_tokens.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                // $user_id = $user['subgroup_authenticater_id'];
                return $user;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    public function checkAuthtwoadmin($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select group_authenticater_access_tokens.group_authenticater_id,group_authenticater.admin_id from group_authenticater_access_tokens
            left join group_authenticater on group_authenticater.id = group_authenticater_access_tokens.group_authenticater_id
            where group_authenticater_access_tokens.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                // $user_id = $user['group_authenticater_id'];
                return $user;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    
    public function checkSpocAdmin($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select users_access_tokens.user_id,users.admin_id from users_access_tokens 
            left join users on users.id = users_access_tokens.user_id
            where users_access_tokens.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                // $user_id = $user['user_id'];
                return $user;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
    private function getCityAssessmentCenter() {
        $token_id = $this->_request['access_token'];
       
        $user_type = $this->_request['user_type'];
        $cityId = $this->_request['cityId'];

        $user_id = 0;
        if($user_type == 'spoc')
            $user_id = $this->checkEmployee($token_id);

        $is_download = $this->_request['is_download'];
        $show_all = $this->_request['show_all_assessment_codes'];

        try {
            $query = '';

            $query = "select ac.id `center_id`,ac.center_code,ac.center_name,ass_c.name `city_name`,ass_c.state_name,ass_c.country_name,ass_c.zone_name from assessment_center `ac` INNER JOIN assessment_cities `ass_c` ON ac.assessment_city_id=ass_c.id WHERE ac.assessment_city_id='$cityId' ORDER BY ac.is_active desc";

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result2 = array(
                    'access_token' => $token_id,
                    'AssCenters' => $result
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
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

    private function getServiceTaxivaxiAdmin() {
        $token_id = $this->_request['access_token'];
       
        $service_type = $this->_request['service_type'];
        if($service_type == 'Taxi')
        $access='has_taxi_booking_access';
        if($service_type == 'Flight')
        $access='has_flight_booking_access';
        if($service_type == 'Train')
        $access='has_train_booking_access';
        if($service_type == 'Bus')
        $access='has_bus_booking_access';
        if($service_type == 'Hotel')
        $access='has_hotel_booking_access';
        
        try {
            
            $query="SELECT * from taxivaxi_admins `ta` where $access = '1' AND status='1' AND is_operation_agent='1'";
            $result=array();
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] =$rlt;
                }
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
    
    private function addSpocRm() {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->_request['spoc_id'];
        $rm_id = $this->_request['rm_id'];
       
        $service_type = $this->_request['service_type'];
        if($service_type == 'Taxi')
        $update_field='taxi_rm_ids';
        if($service_type == 'Flight')
        $update_field='flight_rm_ids';
        if($service_type == 'Train')
        $update_field='train_rm_ids';
        if($service_type == 'Bus')
        $update_field='bus_rm_ids';
        if($service_type == 'Hotel')
        $update_field='hotel_rm_ids';
        
        try {
            $sqlt=mysqli_query($this->db,"select $update_field from users where id='$spoc_id' limit 1");
            $rlt=mysqli_fetch_array($sqlt,MYSQLI_ASSOC);
            $existing_rm_ids=$rlt[$update_field];
            $rm_array = $existing_rm_ids ? explode(',', $existing_rm_ids) : [];
            
            if (!in_array($rm_id, $rm_array)) {
            $rm_array[] = $rm_id;
            $updated_rm_ids = implode(',', $rm_array);
            
            $query="UPDATE users SET $update_field = '$updated_rm_ids' where id='$spoc_id'";
            $sql = mysqli_query($this->db, $query);

            if(mysqli_error($this->db)){
                $response = array('success' => "0",'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200); 
            }else{
                $response = array('success' => "1",'error' => "","response" => 'Rm assign successfully..');
                $this->response($this->json($response), 200);
            }
             }else{
                 $response = array( 'success' => "1", 'error' => "", "response" => 'Rm already assign..' );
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
    
    
    private function getAllCompanyWiseSpocs() {

            $admin_id = $this->_request['admin_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT u.*,a.corporate_name, sg.subgroup_name, sg.budget `subgroup_budget`, sg.expense `subgroup_expense`, sg.allocated `subgroup_allocated`, sg.unallocated `subgroup_unallocated`, sg.is_radio `subgroup_is_radio`, sg.is_local `subgroup_is_local`, sg.is_outstation `subgroup_is_outstation`, g.group_name
				from users `u` left join subgroups `sg` on u.subgroup_id = sg.id left join `groups` `g` on sg.group_id = g.id left join admins `a` on u.admin_id = a.id WHERE u.admin_id = '$admin_id' AND u.status = 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                 
                        array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Employees' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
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
    
    
    private function getAllEvents() {
        $token_id   = $this->_request['access_token'];
        $admin_id   = $this->checkTaxivaxiAdmin($token_id);
        $admin_id   = $this->_request['admin_id'];

    try {
        if(empty($admin_id))
        $sql = "SELECT e.*,c.name `city_name`,a.corporate_code,a.id `admin_id`,a.corporate_name,aem.contact_person_name,aem.contact_no FROM events e left join admin_events_mapping `aem` ON e.id=aem.event_id left join admins `a` ON aem.admin_id=a.id INNER JOIN cities `c` ON e.event_city_id = c.id where e.status='active' ORDER BY e.id;";
       else
       $sql = "SELECT e.*,c.name `city_name`,a.corporate_code,a.id `admin_id`,a.corporate_name,aem.contact_person_name,aem.contact_no FROM events e left join admin_events_mapping `aem` ON e.id=aem.event_id left join admins `a` ON aem.admin_id=a.id INNER JOIN cities `c` ON e.event_city_id = c.id where e.status='active' AND a.id='$admin_id' ORDER BY e.id;";
        $query = mysqli_query($this->db, $sql);

        if (!$query) {
            throw new Exception("DB Error: " . mysqli_error($this->db));
        }

        $result = [];
        while ($row = mysqli_fetch_assoc($query)) {
            $result[] = $row;
        }

        if (!empty($result)) {
            $success = [
                'success' => "1",'error'   => "",
                'response'=> [
                    'access_token' => $token_id,
                    'events'       => $result
                ]
            ];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success' => "0",'error'   => "No Result Found"];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 500);
    }
}

    private function addevents()
    {
    if ($this->get_request_method() != "POST") {
        $response = array('success' => "0", 'error' => "Method Not Acceptable");
        $this->response($this->json($response), 406);
    }

    $request = $this->_request;
        $token_id   = $request['access_token'];
        $auth_id   = $this->checkTaxivaxiAdmin($token_id);

    try {
        
        $admin_id      = mysqli_escape_string($this->db, $request['admin_id']);
        $event_code       = mysqli_escape_string($this->db, $request['event_code']);
        $event_name       = mysqli_escape_string($this->db, $request['event_name']);
        $event_city_id   = $request['event_city_id'];
        $event_location     = mysqli_escape_string($this->db, $request['event_location']);
        $event_start_date   = $request['event_start_date'];
        $event_end_date   = $request['event_end_date'];
        $event_description   = mysqli_escape_string($this->db, $request['event_description']);
        $organizer_name   = mysqli_escape_string($this->db, $request['organizer_name']);
        $organizer_contact   = $request['organizer_contact'];
        $person_name   = mysqli_escape_string($this->db, $request['person_name']);
        $person_contact   = $request['person_contact'];
        
            $sql = mysqli_query($this->db, "SELECT id from events where event_code='$event_code'");

            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $event_id=$rlt['id'];
                
                 $sql1 = mysqli_query($this->db, "SELECT id from admin_events_mapping where event_id='$event_id' AND admin_id='$admin_id'");
                 if (mysqli_num_rows($sql1) > 0) {
                       $response = array('success' => "0",'error' => "event already added.");
                       $this->response($this->json($response), 200);
                 }else{
                  
                     $sql2 = mysqli_query($this->db, "INSERT INTO admin_events_mapping(admin_id,event_id,contact_person_name,contact_no) values('$admin_id','$event_id','$person_name','$person_contact')");
                    if(!mysqli_error($this->db)){
                              $success = array('success' => "1", 'error' => "", 'response' => "Event Added Successfully");
                         $this->response($this->json($success), 200);
                     }else{
                       $response = array('success' => "0",'error' => "Event not added.");
                       $this->response($this->json($response), 200);  
                     }
               }
                 
            }else{
                
                   $insertQuery =  mysqli_query($this->db, "INSERT INTO events ( event_code, event_name, event_city_id,event_location,event_start_date,event_end_date,event_description,organizer_name,organizer_contact,created_by,created_at,status
                    ) VALUES ('$event_code', '$event_name', '$event_city_id', '$event_location', '$event_start_date', '$event_end_date',
                    '$event_description', '$organizer_name', '$organizer_contact','$auth_id',now(),'active')");
                    
                     $event_id = mysqli_insert_id($this->db);
                     $sql2 = mysqli_query($this->db, "INSERT INTO admin_events_mapping(admin_id,event_id,contact_person_name,contact_no) values('$admin_id','$event_id','$person_name','$person_contact')");
                     if(!mysqli_error($this->db)){
                              $success = array('success' => "1", 'error' => "", 'response' => "Event Added Successfully");
                         $this->response($this->json($success), 200);
                     }else{
                       $response = array('success' => "0",'error' => "Event not added.");
                       $this->response($this->json($response), 200);  
                     }

            }

   
    } catch (Exception $e) {
        $response = array(
            'success' => "0",
            'error' => $e->getMessage() . " on line " . $e->getLine()
        );
        $this->response($this->json($response), 200);
    }
}

   private function editevents()
    {
    if ($this->get_request_method() != "POST") {
        $response = array('success' => "0", 'error' => "Method Not Acceptable");
        $this->response($this->json($response), 406);
    }

    $request = $this->_request;
    $token_id = $request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);

    try {
        $event_id           = $request['event_id'];
        $event_code         = $request['event_code'];
        $event_name         = $request['event_name'];
        $event_city_id      = $request['event_city_id'];
        $event_location     = $request['event_location'];
        $event_start_date   = $request['event_start_date'];
        $event_end_date     = $request['event_end_date'];
        $event_description  = $request['event_description'];
        $organizer_name     = $request['organizer_name'];
        $organizer_contact  = $request['organizer_contact'];
        $status             = $request['status'];
        $admin_id             = $request['admin_id'];
        $person_name   = $request['person_name'];
        $person_contact   = $request['person_contact'];

        // Escape inputs to prevent SQL errors/injection
        $event_code = mysqli_real_escape_string($this->db, $event_code);
        $event_name = mysqli_real_escape_string($this->db, $event_name);
        $event_city_id = mysqli_real_escape_string($this->db, $event_city_id);
        $event_location = mysqli_real_escape_string($this->db, $event_location);
        $event_description = mysqli_real_escape_string($this->db, $event_description);
        $organizer_name = mysqli_real_escape_string($this->db, $organizer_name);
        $person_name = mysqli_real_escape_string($this->db, $person_name);
  

        $sql = "UPDATE events SET 
                event_code='$event_code',
                event_name='$event_name',
                event_city_id='$event_city_id',
                event_location='$event_location',
                event_start_date='$event_start_date',
                event_end_date='$event_end_date',
                event_description='$event_description',
                organizer_name='$organizer_name',
                organizer_contact='$organizer_contact',
                created_by='$auth_id',
                status='$status'
            WHERE id='$event_id'
        ";

        $updateQuery = mysqli_query($this->db, $sql);

        if (!$updateQuery) {
            throw new Exception("Update Error: " . mysqli_error($this->db));
        }

        $sql1 = "UPDATE admin_events_mapping SET contact_person_name='$person_name',contact_no='$person_contact' WHERE event_id='$event_id' AND admin_id='$admin_id'";

        $updateQuery1 = mysqli_query($this->db, $sql1);

        if (!$updateQuery1) {
            throw new Exception("Update Error: " . mysqli_error($this->db));
        }
        
        $success = array('success' => "1", 'error' => "", 'response' => "Event Edited Successfully");
        $this->response($this->json($success), 200);

    } catch (Exception $e) {
        $response = array(
            'success' => "0",
            'error' => $e->getMessage() . " on line " . $e->getLine()
        );
        $this->response($this->json($response), 200);
    }
}

    private function getEventDetails() {

           $event_id   = $this->_request['event_id'];

    try {
        $sql = "SELECT e.*,c.name `city_name` FROM events e INNER JOIN cities `c` ON e.event_city_id = c.id where e.id='$event_id'";
        $query = mysqli_query($this->db, $sql);

        if (!$query) {
            throw new Exception("DB Error: " . mysqli_error($this->db));
        }

        $row = mysqli_fetch_assoc($query);

        if (!empty($row)) {
            $success = [
                'success' => "1",'error'   => "",
                'response'=> [
                    'access_token' => $token_id,
                    'events'       => $row
                ]
            ];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success' => "0",'error'   => "No Result Found"];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 500);
    }
}

    private function getPoNumbers() {
        $token_id   = $this->_request['access_token'];
        if ($this->_request['user_type'] == 'Taxivaxi') {
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        } 
        elseif($this->_request['user_type'] == 'employee')
        {
            $emp_id = $this->checkPeople($token_id);
        }
        else
        {
            $spoc_id = $this->checkEmployee($token_id);
        }
        $admin_id   = $this->_request['admin_id'];

    try {
        if(empty($admin_id))
        $sql = "SELECT po.*,a.corporate_code,a.id `admin_id`,a.corporate_name,a.is_po_required FROM client_purchase_orders `po` INNER join admins `a` ON po.admin_id=a.id where po.is_active='1' ORDER BY po.id";
       else
       $sql = "SELECT po.*,a.corporate_code,a.id `admin_id`,a.corporate_name,a.is_po_required FROM client_purchase_orders `po` INNER join admins `a` ON po.admin_id=a.id where po.is_active='1' AND po.admin_id='$admin_id' ORDER BY po.id";
        $query = mysqli_query($this->db, $sql);

        if (!$query) {
            throw new Exception("DB Error: " . mysqli_error($this->db));
        }

        $result = [];
        while ($row = mysqli_fetch_assoc($query)) {
            $result[] = $row;
        }

        if (!empty($result)) {
            $success = [
                'success' => "1",'error'   => "",
                'response'=> [
                    'access_token' => $token_id,
                    'po_details'       => $result
                ]
            ];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success' => "0",'error'   => "No Result Found"];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error'   => $e->getMessage()
        ];
        $this->response($this->json($response), 500);
    }
}

    private function getOperationAgentDashboard() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $include_email_pending_details = (!empty($this->_request['include_email_pending_details']) && $this->_request['include_email_pending_details'] == '1');
        $skip_financial_enrichment = (!empty($this->_request['skip_financial_enrichment']) && (string)$this->_request['skip_financial_enrichment'] === '1');
        $include_all_agents = (!empty($this->_request['include_all_agents']) && (string)$this->_request['include_all_agents'] === '1');
        // Keep dashboard fast by default. Heavy financial recomputation can be forced only when explicitly needed.
        $force_financial_enrichment = (!empty($this->_request['force_financial_enrichment']) && (string)$this->_request['force_financial_enrichment'] === '1');

        try {
            $allServices = array('taxi', 'bus', 'train', 'flight', 'hotel');
            $normalizeServiceKey = function ($rawService) {
                $svc = strtolower(trim((string)$rawService));
                if ($svc === 'cab') $svc = 'taxi';
                if ($svc === 'air' || $svc === 'airline') $svc = 'flight';
                return $svc;
            };
            $requestedAllowedServices = array();
            if (isset($this->_request['allowed_services'])) {
                $allowedRaw = $this->_request['allowed_services'];
                $allowedParts = array();
                if (is_array($allowedRaw)) {
                    $allowedParts = $allowedRaw;
                } else {
                    $allowedRaw = trim((string)$allowedRaw);
                    if ($allowedRaw !== '') {
                        $decodedAllowed = json_decode($allowedRaw, true);
                        if (is_array($decodedAllowed)) {
                            $allowedParts = $decodedAllowed;
                        } else {
                            $allowedParts = explode(',', $allowedRaw);
                        }
                    }
                }
                foreach ($allowedParts as $svcRaw) {
                    $svc = $normalizeServiceKey($svcRaw);
                    if (in_array($svc, $allServices, true)) {
                        $requestedAllowedServices[$svc] = true;
                    }
                }
            }
            $effectiveAllowedServices = array_fill_keys($allServices, true);
            $adminAccessSql = mysqli_query(
                $this->db,
                "SELECT IFNULL(is_super_admin,0) AS is_super_admin, IFNULL(has_taxi_booking_access,0) AS has_taxi_booking_access, IFNULL(has_bus_booking_access,0) AS has_bus_booking_access, IFNULL(has_train_booking_access,0) AS has_train_booking_access, IFNULL(has_flight_booking_access,0) AS has_flight_booking_access, IFNULL(has_hotel_booking_access,0) AS has_hotel_booking_access FROM taxivaxi_admins WHERE id = '" . (int)$auth_id . "' LIMIT 1"
            );
            if ($adminAccessSql && ($adminAccess = mysqli_fetch_assoc($adminAccessSql))) {
                $isSuperAdmin = ((int)($adminAccess['is_super_admin'] ?? 0) === 1);
                if (!$isSuperAdmin) {
                    $effectiveAllowedServices = array(
                        'taxi' => ((int)($adminAccess['has_taxi_booking_access'] ?? 0) === 1),
                        'bus' => ((int)($adminAccess['has_bus_booking_access'] ?? 0) === 1),
                        'train' => ((int)($adminAccess['has_train_booking_access'] ?? 0) === 1),
                        'flight' => ((int)($adminAccess['has_flight_booking_access'] ?? 0) === 1),
                        'hotel' => ((int)($adminAccess['has_hotel_booking_access'] ?? 0) === 1),
                    );
                }
            }
            if (!empty($requestedAllowedServices)) {
                foreach ($effectiveAllowedServices as $svc => $isAllowed) {
                    $effectiveAllowedServices[$svc] = (!empty($effectiveAllowedServices[$svc]) && !empty($requestedAllowedServices[$svc]));
                }
            }
            $servicesForWork = array();
            foreach ($allServices as $svc) {
                if (!empty($effectiveAllowedServices[$svc])) {
                    $servicesForWork[] = $svc;
                }
            }
            if (empty($servicesForWork)) {
                $servicesForWork = array();
            }

            $from_date = !empty($this->_request['from_date']) ? $this->_request['from_date'] : date('Y-m-01');
            $to_date = !empty($this->_request['to_date']) ? $this->_request['to_date'] : date('Y-m-d');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
                $from_date = date('Y-m-01');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                $to_date = date('Y-m-d');
            }

            $spDashboard = $this->getOperationAgentDashboardFromProcedure($auth_id, $from_date, $to_date, $include_email_pending_details);
            if (!is_array($spDashboard)) {
                $roleFlags = $this->getOperationAgentRoleFlags($auth_id);
                $expectedProc = !empty($roleFlags['is_super_admin'])
                    ? 'getOperationAgentDashboardSuperAdmin(from_date, to_date)'
                    : 'getOperationAgentDashboardUser(auth_id, from_date, to_date)';
                $response = array(
                    'success' => "0",
                    'error' => "Dashboard procedure not available. Please create and use {$expectedProc}."
                );
                $this->response($this->json($response), 200);
                return;
            }
            if (!empty($spDashboard['error'])) {
                $response = array(
                    'success' => "0",
                    'error' => $spDashboard['error']
                );
                $this->response($this->json($response), 200);
                return;
            }

            if (!$skip_financial_enrichment && $force_financial_enrichment) {
                // Enrich service-wise analytics with monthly loss/profit metrics.
                // UI shows "Bookings This Month", so compute financials for current month window.
                $month_from_date = date('Y-m-01');
                $month_to_date = date('Y-m-t');
                $services = $servicesForWork;
                $derivedMetrics = $this->getOperationAgentDerivedMetricsFromAssignedRows($spDashboard, $month_from_date, $month_to_date);
                foreach ($services as $svc) {
                    if (!isset($spDashboard[$svc]) || !is_array($spDashboard[$svc])) {
                        $spDashboard[$svc] = array();
                    }
                    $lossBookings = (int)$this->getOperationAgentAssignedLossCount($svc, $auth_id, $month_from_date, $month_to_date);
                    $lossAmount = (float)$this->getOperationAgentAssignedLossAmount($svc, $auth_id, $month_from_date, $month_to_date);
                    $totalProfit = (float)$this->getOperationAgentAssignedProfitAmount($svc, $auth_id, $month_from_date, $month_to_date);
                    $missingUserMobileEmail = (int)$this->getOperationAgentMissingUserMobileEmailCount($svc, $auth_id, $month_from_date, $month_to_date);

                    if ($lossBookings === 0 && $lossAmount == 0.0 && $totalProfit == 0.0 && isset($derivedMetrics['service'][$svc])) {
                        $lossBookings = (int)$derivedMetrics['service'][$svc]['loss_bookings'];
                        $lossAmount = (float)$derivedMetrics['service'][$svc]['loss_amount'];
                        $totalProfit = (float)$derivedMetrics['service'][$svc]['total_profit'];
                    }
                    if ($missingUserMobileEmail === 0 && isset($derivedMetrics['service'][$svc])) {
                        $missingUserMobileEmail = (int)$derivedMetrics['service'][$svc]['missing_user_mobile_email'];
                    }

                    $spDashboard[$svc]['loss_bookings'] = $lossBookings;
                    $spDashboard[$svc]['loss_amount'] = $lossAmount;
                    $spDashboard[$svc]['total_profit'] = $totalProfit;
                    $spDashboard[$svc]['missing_user_mobile_email'] = $missingUserMobileEmail;
                }

                // Service Wise Detailed Analytics needs assigned-by-wise financials.
                // Keep Operations Analytics unchanged; enrich only summary rows.
                if (!empty($spDashboard['service_assigned_by_summary']) && is_array($spDashboard['service_assigned_by_summary'])) {
                    $agentServiceFinancialCache = array();
                    $agentServiceMissingUserCache = array();
                    foreach ($spDashboard['service_assigned_by_summary'] as $idx => $summaryRow) {
                        if (!is_array($summaryRow)) {
                            continue;
                        }
                        $serviceKey = strtolower(trim((string)($summaryRow['service'] ?? $summaryRow['service_name'] ?? $summaryRow['booking_service'] ?? $summaryRow['service_type'] ?? '')));
                        $serviceKey = ($serviceKey === 'cab') ? 'taxi' : $serviceKey;
                        $agentId = (int)($summaryRow['agent_id'] ?? $summaryRow['assigned_by_id'] ?? $summaryRow['taxivaxi_user_id'] ?? $summaryRow['assigned_to_id'] ?? $summaryRow['operator_id'] ?? $summaryRow['user_id'] ?? 0);
                        if ($agentId <= 0 || !in_array($serviceKey, $services, true)) {
                            $spDashboard['service_assigned_by_summary'][$idx]['loss_bookings'] = (int)($summaryRow['loss_bookings'] ?? 0);
                            $spDashboard['service_assigned_by_summary'][$idx]['total_loss'] = (float)($summaryRow['total_loss'] ?? 0);
                            $spDashboard['service_assigned_by_summary'][$idx]['total_profit'] = (float)($summaryRow['total_profit'] ?? 0);
                            $spDashboard['service_assigned_by_summary'][$idx]['missing_user_mobile_email'] = (int)($summaryRow['missing_user_mobile_email'] ?? 0);
                            continue;
                        }

                        $cacheKey = $serviceKey . '|' . $agentId . '|' . $month_from_date . '|' . $month_to_date;
                        if (!isset($agentServiceFinancialCache[$cacheKey])) {
                            $rowFinancials = array(
                                'loss_bookings' => (int)$this->getOperationAgentAssignedLossCount($serviceKey, $agentId, $month_from_date, $month_to_date),
                                'total_loss' => (float)$this->getOperationAgentAssignedLossAmount($serviceKey, $agentId, $month_from_date, $month_to_date),
                                'total_profit' => (float)$this->getOperationAgentAssignedProfitAmount($serviceKey, $agentId, $month_from_date, $month_to_date),
                            );
                            // Keep procedure-provided summary financials if helper recomputation returns zero.
                            $existingLossBookings = (int)($summaryRow['loss_bookings'] ?? 0);
                            $existingTotalLoss = (float)($summaryRow['total_loss'] ?? 0);
                            $existingTotalProfit = (float)($summaryRow['total_profit'] ?? 0);
                            if (
                                $rowFinancials['loss_bookings'] === 0 &&
                                $rowFinancials['total_loss'] == 0.0 &&
                                $rowFinancials['total_profit'] == 0.0 &&
                                ($existingTotalLoss != 0.0 || $existingTotalProfit != 0.0)
                            ) {
                                $rowFinancials['loss_bookings'] = ($existingTotalLoss != 0.0 ? $existingLossBookings : 0);
                                $rowFinancials['total_loss'] = $existingTotalLoss;
                                $rowFinancials['total_profit'] = $existingTotalProfit;
                            }
                            if (
                                $rowFinancials['loss_bookings'] === 0 &&
                                $rowFinancials['total_loss'] == 0.0 &&
                                $rowFinancials['total_profit'] == 0.0 &&
                                isset($derivedMetrics['agent'][$cacheKey])
                            ) {
                                $rowFinancials['loss_bookings'] = (int)$derivedMetrics['agent'][$cacheKey]['loss_bookings'];
                                $rowFinancials['total_loss'] = (float)$derivedMetrics['agent'][$cacheKey]['loss_amount'];
                                $rowFinancials['total_profit'] = (float)$derivedMetrics['agent'][$cacheKey]['total_profit'];
                            }
                            $agentServiceFinancialCache[$cacheKey] = $rowFinancials;
                        }
                        if (!isset($agentServiceMissingUserCache[$cacheKey])) {
                            $missingCnt = (int)$this->getOperationAgentMissingUserMobileEmailCount(
                                $serviceKey,
                                $agentId,
                                $month_from_date,
                                $month_to_date
                            );
                            if ($missingCnt === 0 && isset($derivedMetrics['agent'][$cacheKey])) {
                                $missingCnt = (int)$derivedMetrics['agent'][$cacheKey]['missing_user_mobile_email'];
                            }
                            $agentServiceMissingUserCache[$cacheKey] = $missingCnt;
                        }

                        $spDashboard['service_assigned_by_summary'][$idx]['loss_bookings'] = $agentServiceFinancialCache[$cacheKey]['loss_bookings'];
                        $spDashboard['service_assigned_by_summary'][$idx]['total_loss'] = $agentServiceFinancialCache[$cacheKey]['total_loss'];
                        $spDashboard['service_assigned_by_summary'][$idx]['total_profit'] = $agentServiceFinancialCache[$cacheKey]['total_profit'];
                        $spDashboard['service_assigned_by_summary'][$idx]['missing_user_mobile_email'] = $agentServiceMissingUserCache[$cacheKey];
                    }

                    // Operations Analytics table is service-wise for logged-in OA.
                    // If direct helper values are zero, fallback to aggregated values
                    // from service_assigned_by_summary (same payload/source).
                    $serviceSummaryAggregate = array();
                    foreach ($spDashboard['service_assigned_by_summary'] as $summaryRow) {
                        if (!is_array($summaryRow)) {
                            continue;
                        }
                        $serviceKey = strtolower(trim((string)($summaryRow['service'] ?? $summaryRow['service_name'] ?? $summaryRow['booking_service'] ?? $summaryRow['service_type'] ?? '')));
                        $serviceKey = ($serviceKey === 'cab') ? 'taxi' : $serviceKey;
                        if (!in_array($serviceKey, $services, true)) {
                            continue;
                        }
                        if (!isset($serviceSummaryAggregate[$serviceKey])) {
                            $serviceSummaryAggregate[$serviceKey] = array(
                                'loss_bookings' => 0,
                                'loss_amount' => 0.0,
                                'total_profit' => 0.0,
                            );
                        }
                        $serviceSummaryAggregate[$serviceKey]['loss_bookings'] += (int)($summaryRow['loss_bookings'] ?? 0);
                        $serviceSummaryAggregate[$serviceKey]['loss_amount'] += (float)($summaryRow['total_loss'] ?? 0);
                        $serviceSummaryAggregate[$serviceKey]['total_profit'] += (float)($summaryRow['total_profit'] ?? 0);
                    }

                    foreach ($services as $svc) {
                        if (!isset($spDashboard[$svc]) || !is_array($spDashboard[$svc])) {
                            continue;
                        }
                        $currLossBookings = (int)($spDashboard[$svc]['loss_bookings'] ?? 0);
                        $currLossAmount = (float)($spDashboard[$svc]['loss_amount'] ?? 0);
                        $currTotalProfit = (float)($spDashboard[$svc]['total_profit'] ?? 0);
                        if (
                            $currLossBookings === 0 &&
                            $currLossAmount == 0.0 &&
                            $currTotalProfit == 0.0 &&
                            !empty($serviceSummaryAggregate[$svc]) &&
                            (
                                (int)$serviceSummaryAggregate[$svc]['loss_bookings'] > 0 ||
                                (float)$serviceSummaryAggregate[$svc]['loss_amount'] != 0.0 ||
                                (float)$serviceSummaryAggregate[$svc]['total_profit'] != 0.0
                            )
                        ) {
                            $spDashboard[$svc]['loss_bookings'] = (int)$serviceSummaryAggregate[$svc]['loss_bookings'];
                            $spDashboard[$svc]['loss_amount'] = (float)$serviceSummaryAggregate[$svc]['loss_amount'];
                            $spDashboard[$svc]['total_profit'] = (float)$serviceSummaryAggregate[$svc]['total_profit'];
                        }
                    }
                }
            }
            // Fast mode: keep response lightweight, but still populate service-wise
            // financial fields needed by Operations Analytics without agent-wise recomputation.
            if ($skip_financial_enrichment && !$force_financial_enrichment) {
                $month_from_date = date('Y-m-01');
                $month_to_date = date('Y-m-t');
                $services = $servicesForWork;
                foreach ($services as $svc) {
                    if (!isset($spDashboard[$svc]) || !is_array($spDashboard[$svc])) {
                        $spDashboard[$svc] = array();
                    }
                    $lossBookings = (int)$this->getOperationAgentAssignedLossCount($svc, $auth_id, $month_from_date, $month_to_date);
                    $financials = $this->getOperationAgentAssignedFinancialAmounts($svc, $auth_id, $month_from_date, $month_to_date);
                    $lossAmount = (float)($financials['loss_amount'] ?? 0);
                    $totalProfit = (float)($financials['total_profit'] ?? 0);
                    $missingUserMobileEmail = (int)$this->getOperationAgentMissingUserMobileEmailCount($svc, $auth_id, $month_from_date, $month_to_date);
                    $spDashboard[$svc]['loss_bookings'] = $lossBookings;
                    $spDashboard[$svc]['loss_amount'] = $lossAmount;
                    $spDashboard[$svc]['total_profit'] = $totalProfit;
                    $spDashboard[$svc]['missing_user_mobile_email'] = $missingUserMobileEmail;
                }
            }
            // if ($include_all_agents) {
            //     $this->overrideDashboardAssignedWithAllAgents($spDashboard, $from_date, $to_date);
            // }

            // Final service-level pruning so payload only contains allowed services.
            foreach ($allServices as $svc) {
                if (empty($effectiveAllowedServices[$svc])) {
                    unset($spDashboard[$svc]);
                }
            }
            if (!empty($spDashboard['email_pending']) && is_array($spDashboard['email_pending'])) {
                foreach ($allServices as $svc) {
                    if (empty($effectiveAllowedServices[$svc])) {
                        unset($spDashboard['email_pending'][$svc]);
                    }
                }
            }
            if (!empty($spDashboard['email_pending_details']) && is_array($spDashboard['email_pending_details'])) {
                foreach ($allServices as $svc) {
                    if (empty($effectiveAllowedServices[$svc])) {
                        unset($spDashboard['email_pending_details'][$svc]);
                    }
                }
            }
            if (!empty($spDashboard['service_client_pending']) && is_array($spDashboard['service_client_pending'])) {
                $filteredScp = array();
                foreach ($spDashboard['service_client_pending'] as $row) {
                    $svc = $normalizeServiceKey($row['service'] ?? '');
                    if (!empty($effectiveAllowedServices[$svc])) {
                        $filteredScp[] = $row;
                    }
                }
                $spDashboard['service_client_pending'] = $filteredScp;
            }
            if (!empty($spDashboard['service_assigned_by_summary']) && is_array($spDashboard['service_assigned_by_summary'])) {
                $filteredSummary = array();
                foreach ($spDashboard['service_assigned_by_summary'] as $row) {
                    $svc = $normalizeServiceKey($row['service'] ?? $row['service_name'] ?? $row['booking_service'] ?? $row['service_type'] ?? '');
                    if (!empty($effectiveAllowedServices[$svc])) {
                        $filteredSummary[] = $row;
                    }
                }
                $spDashboard['service_assigned_by_summary'] = $filteredSummary;
            }

            $result = array('access_token' => $token_id, 'dashboard' => $spDashboard);
            $success = array('success' => "1", 'error' => "", 'response' => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getOperationAgentEmailPendingSummary() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $include = (!empty($this->_request['include_email_pending_details']) && $this->_request['include_email_pending_details'] == '1') ? 1 : 0;
        $from_date = !empty($this->_request['from_date']) ? (string)$this->_request['from_date'] : '';
        $to_date = !empty($this->_request['to_date']) ? (string)$this->_request['to_date'] : '';
        $hasDateFilter = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date));
        if ($hasDateFilter && $from_date > $to_date) {
            $tmp = $from_date;
            $from_date = $to_date;
            $to_date = $tmp;
        }
        if ($hasDateFilter) {
            // Guard against timezone-shifted month-start coming as previous month's last date
            // (e.g. 2026-04-30 instead of 2026-05-01).
            $firstOfCurrentMonth = date('Y-m-01');
            $lastOfPreviousMonth = date('Y-m-t', strtotime('last day of previous month'));
            if ($from_date === $lastOfPreviousMonth && $to_date >= $firstOfCurrentMonth) {
                $from_date = $firstOfCurrentMonth;
            }
        }
        // Keep summary API lightweight even with date filter; procedures already
        // apply from/to range for counts.
        $include = 0;

        try {
            $hodServices = $this->getOperationAgentHodServices($auth_id);
            $isHodDashboardRequest = !empty($hodServices);
            if ($isHodDashboardRequest) {
                $emailPendingPayload = $this->getOperationAgentHodEmailPendingDirect($hodServices, $from_date, $to_date, $include);
            } else {
                $emailPendingPayload = $this->getOperationAgentEmailPendingFromProcedure($auth_id, $include, $from_date, $to_date);
                if (
                    !is_array($emailPendingPayload) ||
                    !empty($emailPendingPayload['error']) ||
                    $this->isOperationAgentEmailPendingTotalZero($emailPendingPayload)
                ) {
                    $emailPendingPayload = $this->getOperationAgentEmailPendingDirect($auth_id, $from_date, $to_date, $include);
                }
            }
            if (!is_array($emailPendingPayload) || !empty($emailPendingPayload['error'])) {
                $response = array(
                    'success' => "0",
                    'error' => !empty($emailPendingPayload['error']) ? $emailPendingPayload['error'] : 'Email pending summary not available.'
                );
                $this->response($this->json($response), 200);
                return;
            }

            $emailPendingSummary = (array)($emailPendingPayload['email_pending'] ?? array());
            if ($isHodDashboardRequest) {
                $emailPendingSummary = $this->filterOperationAgentEmailPendingForHod($emailPendingSummary, $hodServices);
            }
            $result = array(
                'access_token' => $token_id,
                'email_pending' => $emailPendingSummary
            );

            $success = array('success' => "1", 'error' => "", 'response' => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function overrideDashboardAssignedWithAllAgents(&$dashboard, $from_date, $to_date) {
        if (!is_array($dashboard)) {
            return;
        }

        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $todayEsc = mysqli_real_escape_string($this->db, date('Y-m-d'));
        $totalAssignedToday = 0;

        if (!isset($dashboard['taxi']) || !is_array($dashboard['taxi'])) {
            $dashboard['taxi'] = array();
        }
        $sql = mysqli_query($this->db, "SELECT COUNT(*) as cnt FROM bookings WHERE is_assign = 1 AND DATE(assign_date) = '$todayEsc'");
        $dashboard['taxi']['assigned_today'] = $sql ? (int)(mysqli_fetch_array($sql, MYSQLI_ASSOC)['cnt'] ?? 0) : 0;
        if ($sql) { mysqli_free_result($sql); }
        $totalAssignedToday += (int)$dashboard['taxi']['assigned_today'];
        $taxiAssigned = array();
        $sql = mysqli_query($this->db, "SELECT IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) as client_name, b.id as booking_id, b.reference_no, b.booking_date as booking_date, b.assign_date as assigned_date, IFNULL(ta.username, 'NA') as assigned_by_name FROM bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON ta.id = IFNULL(b.last_assigned_by, b.assigned_by) WHERE b.is_assign = 1 AND DATE(b.assign_date) BETWEEN '$fromEsc' AND '$toEsc' ORDER BY b.assign_date DESC LIMIT 5000");
        if ($sql) { while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) { $taxiAssigned[] = $row; } mysqli_free_result($sql); }
        $dashboard['taxi']['client_assigned'] = $taxiAssigned;

        if (!isset($dashboard['bus']) || !is_array($dashboard['bus'])) {
            $dashboard['bus'] = array();
        }
        $sql = mysqli_query($this->db, "SELECT COUNT(*) as cnt FROM bus_bookings WHERE is_assign = 1 AND DATE(taxivaxi_assign_time) = '$todayEsc'");
        $dashboard['bus']['assigned_today'] = $sql ? (int)(mysqli_fetch_array($sql, MYSQLI_ASSOC)['cnt'] ?? 0) : 0;
        if ($sql) { mysqli_free_result($sql); }
        $totalAssignedToday += (int)$dashboard['bus']['assigned_today'];
        $busAssigned = array();
        $sql = mysqli_query($this->db, "SELECT IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) as client_name, b.id as booking_id, b.reference_no, b.booking_datetime as booking_date, b.taxivaxi_assign_time as assigned_date, IFNULL(ta.username, 'NA') as assigned_by_name FROM bus_bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assign_by WHERE b.is_assign = 1 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc' ORDER BY b.taxivaxi_assign_time DESC LIMIT 5000");
        if ($sql) { while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) { $busAssigned[] = $row; } mysqli_free_result($sql); }
        $dashboard['bus']['client_assigned'] = $busAssigned;

        if (!isset($dashboard['train']) || !is_array($dashboard['train'])) {
            $dashboard['train'] = array();
        }
        $sql = mysqli_query($this->db, "SELECT COUNT(*) as cnt FROM train_bookings WHERE is_assign = 1 AND DATE(taxivaxi_assign_time) = '$todayEsc'");
        $dashboard['train']['assigned_today'] = $sql ? (int)(mysqli_fetch_array($sql, MYSQLI_ASSOC)['cnt'] ?? 0) : 0;
        if ($sql) { mysqli_free_result($sql); }
        $totalAssignedToday += (int)$dashboard['train']['assigned_today'];
        $trainAssigned = array();
        $sql = mysqli_query($this->db, "SELECT IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) as client_name, b.id as booking_id, b.reference_no, b.booking_datetime as booking_date, b.taxivaxi_assign_time as assigned_date, IFNULL(ta.username, 'NA') as assigned_by_name FROM train_bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assign_by WHERE b.is_assign = 1 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc' ORDER BY b.taxivaxi_assign_time DESC LIMIT 5000");
        if ($sql) { while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) { $trainAssigned[] = $row; } mysqli_free_result($sql); }
        $dashboard['train']['client_assigned'] = $trainAssigned;

        if (!isset($dashboard['flight']) || !is_array($dashboard['flight'])) {
            $dashboard['flight'] = array();
        }
        $sql = mysqli_query($this->db, "SELECT COUNT(*) as cnt FROM flight_bookings WHERE is_assign = 1 AND DATE(taxivaxi_assign_time) = '$todayEsc'");
        $dashboard['flight']['assigned_today'] = $sql ? (int)(mysqli_fetch_array($sql, MYSQLI_ASSOC)['cnt'] ?? 0) : 0;
        if ($sql) { mysqli_free_result($sql); }
        $totalAssignedToday += (int)$dashboard['flight']['assigned_today'];
        $flightAssigned = array();
        $sql = mysqli_query($this->db, "SELECT IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) as client_name, b.id as booking_id, b.reference_no, b.booking_datetime as booking_date, b.taxivaxi_assign_time as assigned_date, IFNULL(ta.username, 'NA') as assigned_by_name FROM flight_bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assigned_by WHERE b.is_assign = 1 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc' ORDER BY b.taxivaxi_assign_time DESC LIMIT 5000");
        if ($sql) { while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) { $flightAssigned[] = $row; } mysqli_free_result($sql); }
        $dashboard['flight']['client_assigned'] = $flightAssigned;

        if (!isset($dashboard['hotel']) || !is_array($dashboard['hotel'])) {
            $dashboard['hotel'] = array();
        }
        $sql = mysqli_query($this->db, "SELECT COUNT(*) as cnt FROM hotel_bookings WHERE is_assign = 1 AND DATE(taxivaxi_assign_time) = '$todayEsc'");
        $dashboard['hotel']['assigned_today'] = $sql ? (int)(mysqli_fetch_array($sql, MYSQLI_ASSOC)['cnt'] ?? 0) : 0;
        if ($sql) { mysqli_free_result($sql); }
        $totalAssignedToday += (int)$dashboard['hotel']['assigned_today'];
        $hotelAssigned = array();
        $sql = mysqli_query($this->db, "SELECT IFNULL(a.corporate_name, g.group_name) as client_name, b.id as booking_id, b.reference_no, b.booking_date as booking_date, b.taxivaxi_assign_time as assigned_date, IFNULL(ta.username, 'NA') as assigned_by_name FROM hotel_bookings b LEFT JOIN `groups` g ON b.group_id = g.id LEFT JOIN admins a ON g.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON ta.id = IFNULL(b.last_assigned_by, b.assigned_by) WHERE b.is_assign = 1 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc' ORDER BY b.taxivaxi_assign_time DESC LIMIT 5000");
        if ($sql) { while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) { $hotelAssigned[] = $row; } mysqli_free_result($sql); }
        $dashboard['hotel']['client_assigned'] = $hotelAssigned;

        if (!isset($dashboard['summary']) || !is_array($dashboard['summary'])) {
            $dashboard['summary'] = array();
        }
        $dashboard['summary']['total_assigned_today'] = $totalAssignedToday;
    }

    private function getOperationAgentEmailPendingFilterTime($service, $booking) {
        $service = strtolower(trim((string)$service));
        $serviceDateFields = array(
            'taxi' => array('pickup_datetime', 'journey_datetime', 'booking_date', 'booking_datetime', 'created'),
            'bus' => array('journey_datetime', 'date_of_journey', 'pickup_datetime_taxivaxi', 'booking_datetime', 'booking_date', 'created'),
            'train' => array('journey_datetime', 'date_of_journey', 'pickup_datetime_taxivaxi', 'booking_datetime', 'booking_date', 'created'),
            'flight' => array('departure_datetime_taxivaxi', 'departure_date', 'booking_datetime', 'booking_date', 'created'),
            'hotel' => array('arrival_datetime'),
        );

        $fields = isset($serviceDateFields[$service]) ? $serviceDateFields[$service] : array('booking_datetime', 'created');
        foreach ($fields as $field) {
            if (!empty($booking[$field])) {
                $ts = strtotime((string)$booking[$field]);
                if ($ts !== false) {
                    return $ts;
                }
            }
        }
        return 0;
    }

    private function getOperationAgentServiceDetailedAnalytics() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $requestedService = strtolower(trim((string)($this->_request['service'] ?? '')));
        $requestedFromDate = trim((string)($this->_request['from_date'] ?? ''));
        $requestedToDate = trim((string)($this->_request['to_date'] ?? ''));
        $includeAllAgents = (!empty($this->_request['include_all_agents']) && (string)$this->_request['include_all_agents'] === '1');
        $isManagerDashboardRequest = (!empty($this->_request['manager_dashboard']) && (string)$this->_request['manager_dashboard'] === '1');
        $hasExplicitDateFilter = (
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedFromDate) &&
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedToDate)
        );
        if ($requestedService === 'cab') {
            $requestedService = 'taxi';
        }

        try {
            // Default window is current month; can be overridden via from_date/to_date.
            $month_from_date = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedFromDate) ? $requestedFromDate : date('Y-m-01'));
            $month_to_date = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedToDate) ? $requestedToDate : date('Y-m-d'));
            if ($month_from_date > $month_to_date) {
                $tmp = $month_from_date;
                $month_from_date = $month_to_date;
                $month_to_date = $tmp;
            }
            if ($isManagerDashboardRequest && !$this->isOperationAgentManager($auth_id)) {
                $isManagerDashboardRequest = false;
            }

            if ($isManagerDashboardRequest) {
                $serviceLabelMap = array('taxi' => 'Taxi', 'bus' => 'Bus', 'train' => 'Train', 'flight' => 'Flight', 'hotel' => 'Hotel');
                $procServiceFilter = isset($serviceLabelMap[$requestedService]) ? $serviceLabelMap[$requestedService] : '';
                $spDashboard = $this->getOperationAgentManagerServiceDetailedFromProcedure($auth_id, $month_from_date, $month_to_date, $procServiceFilter);
                if (!is_array($spDashboard)) {
                    $spDashboard = $this->getOperationAgentManagerDashboardFromProcedure($auth_id, $month_from_date, $month_to_date);
                    if (is_array($spDashboard)) {
                        // Fallback only: derive from HOD-scoped client_assigned rows when the
                        // manager detailed procedure is not installed on the target DB.
                        unset($spDashboard['service_assigned_by_summary']);
                    }
                }
            } else {
                $spDashboard = $this->getOperationAgentServiceDetailedFromProcedure($auth_id, $month_from_date, $month_to_date);
            }
            if (!is_array($spDashboard)) {
                $response = array(
                    'success' => "0",
                    'error' => 'Detailed analytics not available.'
                );
                $this->response($this->json($response), 200);
                return;
            }
            if (!empty($spDashboard['error'])) {
                $response = array(
                    'success' => "0",
                    'error' => $spDashboard['error']
                );
                $this->response($this->json($response), 200);
                return;
            }
            if ($includeAllAgents) {
                $this->overrideDashboardAssignedWithAllAgents($spDashboard, $month_from_date, $month_to_date);
            }

            $serviceMap = array(
                'taxi' => 'Taxi',
                'bus' => 'Bus',
                'train' => 'Train',
                'flight' => 'Flight',
                'hotel' => 'Hotel',
            );
            if ($requestedService !== '' && isset($serviceMap[$requestedService])) {
                $serviceMap = array($requestedService => $serviceMap[$requestedService]);
            } else {
                $requestedService = '';
            }
            $grouped = array();
            foreach ($serviceMap as $svcKey => $svcLabel) {
                $grouped[$svcKey] = array();
            }

            $agentServiceFinancialCache = array();
            $agentServiceMissingUserCache = array();
            $derivedMetrics = $this->getOperationAgentDerivedMetricsFromAssignedRows($spDashboard, $month_from_date, $month_to_date);
            $normalDirectMetrics = $isManagerDashboardRequest ? array() : $this->getOperationAgentNormalDirectDetailedMetrics($auth_id, $month_from_date, $month_to_date, $requestedService, $includeAllAgents);
            $isSuperAdminAllAgentsRequest = ($includeAllAgents && !$isManagerDashboardRequest);

            if (
                !empty($spDashboard['service_assigned_by_summary']) &&
                is_array($spDashboard['service_assigned_by_summary'])
            ) {
                foreach ($spDashboard['service_assigned_by_summary'] as $summaryRow) {
                    if (!is_array($summaryRow)) {
                        continue;
                    }

                    $serviceLabel = trim((string)($summaryRow['service'] ?? $summaryRow['service_name'] ?? $summaryRow['booking_service'] ?? $summaryRow['service_type'] ?? ''));
                    $serviceKey = strtolower($serviceLabel);
                    if ($serviceKey === 'cab') {
                        $serviceKey = 'taxi';
                    }
                    if (!isset($serviceMap[$serviceKey])) {
                        continue;
                    }

                    $agentId = (int)($summaryRow['agent_id'] ?? $summaryRow['assigned_by_id'] ?? $summaryRow['taxivaxi_user_id'] ?? $summaryRow['assigned_to_id'] ?? $summaryRow['operator_id'] ?? $summaryRow['user_id'] ?? 0);
                    $agentName = trim((string)($summaryRow['agent_name'] ?? $summaryRow['assigned_by_name'] ?? $summaryRow['operator_name'] ?? $summaryRow['name'] ?? 'Unknown'));
                    if ($agentName === '') {
                        $agentName = 'Unknown';
                    }

                    $lossBookings = 0;
                    $cancelledBookings = 0;
                    $dateChangeBookings = 0;
                    $totalLoss = 0.0;
                    $totalProfit = 0.0;
                    $missingUserMobileEmail = 0;
                    $domesticBookings = 0;
                    $internationalBookings = 0;
                    $boardingPassUploadedCount = 0;
                    $additionalServicesBookingCount = 0;
                    if ($agentId > 0) {
                        $cacheKey = $serviceKey . '|' . $agentId . '|' . $month_from_date . '|' . $month_to_date;
                        if (!isset($agentServiceFinancialCache[$cacheKey])) {
                            $existingLossBookings = (int)($summaryRow['loss_bookings'] ?? 0);
                            $existingTotalLoss = (float)($summaryRow['total_loss'] ?? 0);
                            $existingTotalProfit = (float)($summaryRow['total_profit'] ?? 0);
                            if ($isSuperAdminAllAgentsRequest) {
                                $rowFinancials = array(
                                    'loss_bookings' => $existingLossBookings,
                                    'total_loss' => $existingTotalLoss,
                                    'total_profit' => $existingTotalProfit,
                                );
                            } else {
                                $rowFinancials = array(
                                    'loss_bookings' => (int)$this->getOperationAgentAssignedLossCount($serviceKey, $agentId, $month_from_date, $month_to_date),
                                    'total_loss' => (float)$this->getOperationAgentAssignedLossAmount($serviceKey, $agentId, $month_from_date, $month_to_date),
                                    'total_profit' => (float)$this->getOperationAgentAssignedProfitAmount($serviceKey, $agentId, $month_from_date, $month_to_date),
                                );
                                // Keep procedure-provided summary financials if helper recomputation returns zero.
                                if ($rowFinancials['loss_bookings'] === 0 && $existingLossBookings > 0 && $existingTotalLoss != 0.0) {
                                    $rowFinancials['loss_bookings'] = $existingLossBookings;
                                }
                                if ($rowFinancials['total_loss'] == 0.0 && $existingTotalLoss != 0.0) {
                                    $rowFinancials['total_loss'] = $existingTotalLoss;
                                }
                                if ($rowFinancials['total_profit'] == 0.0 && $existingTotalProfit != 0.0) {
                                    $rowFinancials['total_profit'] = $existingTotalProfit;
                                }
                            }
                            if (isset($derivedMetrics['agent'][$cacheKey])) {
                                if ($rowFinancials['loss_bookings'] === 0) {
                                    $rowFinancials['loss_bookings'] = (int)$derivedMetrics['agent'][$cacheKey]['loss_bookings'];
                                }
                                if ($rowFinancials['total_loss'] == 0.0) {
                                    $rowFinancials['total_loss'] = (float)$derivedMetrics['agent'][$cacheKey]['loss_amount'];
                                }
                                if ($rowFinancials['total_profit'] == 0.0) {
                                    $rowFinancials['total_profit'] = (float)$derivedMetrics['agent'][$cacheKey]['total_profit'];
                                }
                            }
                            $agentServiceFinancialCache[$cacheKey] = $rowFinancials;
                        }
                        if (!isset($agentServiceMissingUserCache[$cacheKey])) {
                            $missingCnt = (int)($summaryRow['missing_user_mobile_email'] ?? 0);
                            if (!$isSuperAdminAllAgentsRequest) {
                                $missingCnt = (int)$this->getOperationAgentMissingUserMobileEmailCount(
                                    $serviceKey,
                                    $agentId,
                                    $month_from_date,
                                    $month_to_date
                                );
                            }
                            if ($missingCnt === 0 && isset($derivedMetrics['agent'][$cacheKey])) {
                                $missingCnt = (int)$derivedMetrics['agent'][$cacheKey]['missing_user_mobile_email'];
                            }
                            $agentServiceMissingUserCache[$cacheKey] = $missingCnt;
                        }

                        $lossBookings = (int)$agentServiceFinancialCache[$cacheKey]['loss_bookings'];
                        $cancelledBookings = (int)($summaryRow['cancelled_bookings'] ?? $summaryRow['cancelled_booking_count'] ?? $summaryRow['cancelled_count'] ?? 0);
                        $totalLoss = (float)$agentServiceFinancialCache[$cacheKey]['total_loss'];
                        $totalProfit = (float)$agentServiceFinancialCache[$cacheKey]['total_profit'];
                        $missingUserMobileEmail = (int)$agentServiceMissingUserCache[$cacheKey];
                        if ($serviceKey === 'flight') {
                            $dateChangeBookings = (int)($summaryRow['date_change_bookings'] ?? $summaryRow['date_changes_bookings'] ?? $summaryRow['date_change_booking_count'] ?? 0);
                            $domesticBookings = (int)($summaryRow['domestic_bookings'] ?? $summaryRow['domestic_booking_count'] ?? $summaryRow['domestic_assigned_count'] ?? 0);
                            $internationalBookings = (int)($summaryRow['international_bookings'] ?? $summaryRow['international_booking_count'] ?? $summaryRow['international_assigned_count'] ?? 0);
                            $boardingPassUploadedCount = (int)($summaryRow['boarding_pass_uploaded_count'] ?? $summaryRow['boarding_pass_count'] ?? $summaryRow['boarding_passes_uploaded'] ?? 0);
                            $additionalServicesBookingCount = (int)($summaryRow['additional_services_booking_count'] ?? $summaryRow['additional_service_bookings'] ?? $summaryRow['additional_services_bookings'] ?? 0);
                        }
                    }

                    $directKey = $serviceKey . '|' . $agentId;
                    if (!empty($normalDirectMetrics[$directKey])) {
                        $directMetric = $normalDirectMetrics[$directKey];
                        if ((int)($directMetric['assigned_count'] ?? 0) > 0) {
                            $summaryRow['assigned_count'] = (int)$directMetric['assigned_count'];
                        }
                        if ((float)($directMetric['average_passengers_per_booking'] ?? 0) > 0) {
                            $summaryRow['average_passengers_per_booking'] = (float)$directMetric['average_passengers_per_booking'];
                        }
                        if ((int)($directMetric['cancelled_bookings'] ?? 0) > 0) {
                            $cancelledBookings = (int)$directMetric['cancelled_bookings'];
                        }
                        if ($serviceKey === 'flight') {
                            $dateChangeBookings = (int)($directMetric['date_change_bookings'] ?? $dateChangeBookings);
                            $domesticBookings = (int)($directMetric['domestic_bookings'] ?? $domesticBookings);
                            $internationalBookings = (int)($directMetric['international_bookings'] ?? $internationalBookings);
                            $boardingPassUploadedCount = (int)($directMetric['boarding_pass_uploaded_count'] ?? $boardingPassUploadedCount);
                            $additionalServicesBookingCount = (int)($directMetric['additional_services_booking_count'] ?? $additionalServicesBookingCount);
                        }
                    }

                    $serviceDetailedRow = array(
                        'agent_id' => $agentId,
                        'agent_name' => $agentName,
                        'assigned_count' => (int)($summaryRow['assigned_count'] ?? 0),
                        'domestic_bookings' => $domesticBookings,
                        'international_bookings' => $internationalBookings,
                        'boarding_pass_uploaded_count' => $boardingPassUploadedCount,
                        'additional_services_booking_count' => $additionalServicesBookingCount,
                        'average_passengers_per_booking' => number_format((float)($summaryRow['average_passengers_per_booking'] ?? $summaryRow['avg_passengers_per_booking'] ?? $summaryRow['avg_passengers'] ?? 0), 2, '.', ''),
                        'cancelled_bookings' => $cancelledBookings,
                        'escalations' => 'NA',
                        'loss_bookings' => $lossBookings,
                        'total_loss' => $totalLoss,
                        'missing_user_mobile_email' => $missingUserMobileEmail,
                        'missing_passport_pan' => 0,
                        'total_profit' => $totalProfit,
                    );
                    if ($serviceKey === 'flight') {
                        $serviceDetailedRow['date_change_bookings'] = $dateChangeBookings;
                    }
                    $grouped[$serviceKey][] = $serviceDetailedRow;
                }
            }

            // Fallback: when summary rows are unavailable, derive service-wise assigned-by
            // analytics from client_assigned payload (same approach as legacy view logic).
            $hasAnyRows = false;
            foreach ($grouped as $rowsCheck) {
                if (!empty($rowsCheck)) {
                    $hasAnyRows = true;
                    break;
                }
            }
            if (!$hasAnyRows) {
                foreach ($serviceMap as $serviceKey => $serviceLabel) {
                    $assignedRows = $spDashboard[$serviceKey]['client_assigned'] ?? array();
                    if (empty($assignedRows) || !is_array($assignedRows)) {
                        continue;
                    }

                    $agentSummary = array();
                    foreach ($assignedRows as $assignedRow) {
                        if (!is_array($assignedRow)) {
                            continue;
                        }
                        $assignedDateRaw = (string)($assignedRow['assigned_date'] ?? $assignedRow['assigned_datetime'] ?? $assignedRow['created'] ?? $assignedRow['booking_date'] ?? '');
                        $assignedTs = ($assignedDateRaw !== '') ? strtotime($assignedDateRaw) : false;
                        if ($assignedTs !== false) {
                            $assignedDateKey = date('Y-m-d', $assignedTs);
                            if ($assignedDateKey < $month_from_date || $assignedDateKey > $month_to_date) {
                                continue;
                            }
                        } else {
                            continue;
                        }

                        $agentId = (string)($assignedRow['assigned_by_id'] ?? $assignedRow['taxivaxi_user_id'] ?? $assignedRow['agent_id'] ?? $assignedRow['assigned_to_id'] ?? '');
                        $agentName = trim((string)($assignedRow['assigned_by_name'] ?? $assignedRow['assigned_by'] ?? $assignedRow['agent_name'] ?? $assignedRow['assigned_to_name'] ?? $assignedRow['updated_by_name'] ?? 'Unknown'));
                        if ($agentName === '') {
                            $agentName = 'Unknown';
                        }
                        $agentKey = ($agentId !== '' ? $agentId : strtolower($agentName));

                        if (!isset($agentSummary[$agentKey])) {
                            $agentSummary[$agentKey] = array(
                                'agent_id' => ($agentId !== '' ? (int)$agentId : 0),
                                'agent_name' => $agentName,
                                'assigned_count' => 0,
                                'domestic_bookings' => 0,
                                'international_bookings' => 0,
                                'boarding_pass_uploaded_count' => 0,
                                'additional_services_booking_count' => 0,
                                'passenger_count' => 0,
                                'cancelled_bookings' => 0,
                                'escalations' => 'NA',
                                'loss_bookings' => 0,
                                'total_loss' => 0.0,
                                'missing_user_mobile_email' => 0,
                                'missing_passport_pan' => 0,
                                'total_profit' => 0.0,
                            );
                            if ($serviceKey === 'flight') {
                                $agentSummary[$agentKey]['date_change_bookings'] = 0;
                            }
                        }
                        $agentSummary[$agentKey]['assigned_count']++;
                        $statusAuthTaxivaxi = (int)($assignedRow['status_auth_taxivaxi'] ?? $assignedRow['booking_status'] ?? 0);
                        $isCancelledRaw = strtolower(trim((string)($assignedRow['is_cancelled'] ?? $assignedRow['cancelled_status'] ?? '')));
                        if ($statusAuthTaxivaxi === 2 || $isCancelledRaw === '1' || $isCancelledRaw === 'yes' || $isCancelledRaw === 'true' || $isCancelledRaw === 'cancelled') {
                            $agentSummary[$agentKey]['cancelled_bookings']++;
                        }
                        if ($serviceKey === 'flight' && strpos((string)($assignedRow['reference_no'] ?? $assignedRow['booking_id'] ?? ''), '-DC') !== false) {
                            $agentSummary[$agentKey]['date_change_bookings']++;
                        }
                        if ($serviceKey === 'flight' && strpos((string)($assignedRow['reference_no'] ?? $assignedRow['booking_id'] ?? ''), '-AS') !== false) {
                            $agentSummary[$agentKey]['additional_services_booking_count']++;
                        }
                        if ($serviceKey === 'flight') {
                            $flightType = strtolower(trim((string)($assignedRow['flight_type'] ?? '')));
                            if ($flightType === 'domestic') {
                                $agentSummary[$agentKey]['domestic_bookings']++;
                            } elseif ($flightType === 'international') {
                                $agentSummary[$agentKey]['international_bookings']++;
                            }
                            $agentSummary[$agentKey]['boarding_pass_uploaded_count'] += (int)($assignedRow['boarding_pass_uploaded_count'] ?? $assignedRow['boarding_pass_count'] ?? $assignedRow['boarding_passes_uploaded'] ?? 0);
                        }
                        $agentSummary[$agentKey]['passenger_count'] += $this->getAssignedRowPassengerCount($assignedRow);

                        $clientPrice = (float)$this->getAssignedRowClientPrice($assignedRow);
                        $paidByTaxivaxi = (float)$this->getAssignedRowPaidByTaxivaxi($assignedRow);
                        if ($paidByTaxivaxi > $clientPrice) {
                            $agentSummary[$agentKey]['loss_bookings']++;
                            $agentSummary[$agentKey]['total_loss'] += ($paidByTaxivaxi - $clientPrice);
                        } else {
                            $agentSummary[$agentKey]['total_profit'] += ($clientPrice - $paidByTaxivaxi);
                        }

                        $userEmail = trim((string)($assignedRow['user_email'] ?? $assignedRow['email'] ?? $assignedRow['spoc_email'] ?? ''));
                        $userMobile = trim((string)($assignedRow['user_mobile'] ?? $assignedRow['contact'] ?? $assignedRow['spoc_contact'] ?? $assignedRow['phone'] ?? ''));
                        if ($userEmail === '' || $userMobile === '') {
                            $agentSummary[$agentKey]['missing_user_mobile_email']++;
                        }

                        if ($serviceKey === 'flight' || $serviceKey === 'hotel') {
                            $internationalRaw = trim((string)($assignedRow['is_international'] ?? $assignedRow['international'] ?? $assignedRow['trip_type'] ?? $assignedRow['booking_type'] ?? $assignedRow['travel_type'] ?? $assignedRow['journey_type'] ?? $assignedRow['service_type'] ?? ''));
                            $internationalVal = strtolower($internationalRaw);
                            $isInternational = false;
                            if ($internationalVal !== '') {
                                if ($internationalVal === '1' || $internationalVal === 'true' || $internationalVal === 'yes' || $internationalVal === 'y') {
                                    $isInternational = true;
                                } elseif (strpos($internationalVal, 'international') !== false || strpos($internationalVal, 'int') === 0 || strpos($internationalVal, 'overseas') !== false || strpos($internationalVal, 'abroad') !== false) {
                                    $isInternational = true;
                                } elseif (strpos($internationalVal, 'domestic') !== false) {
                                    $isInternational = false;
                                }
                            }

                            if ($isInternational) {
                                $passportNo = trim((string)($assignedRow['passport_no'] ?? $assignedRow['passport_number'] ?? ''));
                                $panNo = trim((string)($assignedRow['pan_no'] ?? $assignedRow['pan_number'] ?? ''));
                                // International booking: count when either PAN or Passport is missing.
                                if ($passportNo === '' || $panNo === '') {
                                    $agentSummary[$agentKey]['missing_passport_pan']++;
                                }
                            }
                        }
                    }

                    if (!empty($agentSummary)) {
                        foreach ($agentSummary as $agentKey => $agentRow) {
                            $agentId = (int)($agentRow['agent_id'] ?? 0);
                            if ($agentId > 0 && !$isSuperAdminAllAgentsRequest) {
                                $procLossBookings = (int)$this->getOperationAgentAssignedLossCount($serviceKey, $agentId, $month_from_date, $month_to_date);
                                $procLossAmount = (float)$this->getOperationAgentAssignedLossAmount($serviceKey, $agentId, $month_from_date, $month_to_date);
                                $procProfitAmount = (float)$this->getOperationAgentAssignedProfitAmount($serviceKey, $agentId, $month_from_date, $month_to_date);
                                $procMissingUser = (int)$this->getOperationAgentMissingUserMobileEmailCount($serviceKey, $agentId, $month_from_date, $month_to_date);

                                // Prefer procedure/helper values; keep row-derived values only if proc side is all zero.
                                if ($procLossBookings !== 0 || $procLossAmount != 0.0 || $procProfitAmount != 0.0) {
                                    $agentSummary[$agentKey]['loss_bookings'] = $procLossBookings;
                                    $agentSummary[$agentKey]['total_loss'] = $procLossAmount;
                                    $agentSummary[$agentKey]['total_profit'] = $procProfitAmount;
                                }
                                if ($procMissingUser !== 0) {
                                    $agentSummary[$agentKey]['missing_user_mobile_email'] = $procMissingUser;
                                }
                            }
                    }
                    foreach ($agentSummary as $agentKey => $agentRow) {
                        $assignedCountForAverage = (int)($agentRow['assigned_count'] ?? 0);
                        $passengerCountForAverage = (int)($agentRow['passenger_count'] ?? 0);
                        $agentSummary[$agentKey]['average_passengers_per_booking'] = ($assignedCountForAverage > 0)
                            ? number_format(($passengerCountForAverage / $assignedCountForAverage), 2, '.', '')
                            : '0.00';
                        unset($agentSummary[$agentKey]['passenger_count']);
                    }
                    $grouped[$serviceKey] = array_values($agentSummary);
                }
            }
            }

            if (!empty($normalDirectMetrics)) {
                foreach ($normalDirectMetrics as $metricKey => $directMetric) {
                    $keyParts = explode('|', (string)$metricKey);
                    $serviceKey = $keyParts[0] ?? '';
                    $agentId = (int)($directMetric['agent_id'] ?? ($keyParts[1] ?? 0));
                    if ($serviceKey === '' || $agentId <= 0 || !isset($serviceMap[$serviceKey])) {
                        continue;
                    }
                    if (!isset($grouped[$serviceKey]) || !is_array($grouped[$serviceKey])) {
                        $grouped[$serviceKey] = array();
                    }

                    $foundIdx = null;
                    foreach ($grouped[$serviceKey] as $idx => $row) {
                        if ((int)($row['agent_id'] ?? 0) === $agentId) {
                            $foundIdx = $idx;
                            break;
                        }
                    }

                    $directCacheKey = $serviceKey . '|' . $agentId . '|' . $month_from_date . '|' . $month_to_date;
                    $directFinancials = array(
                        'loss_bookings' => 0,
                        'total_loss' => 0.0,
                        'missing_user_mobile_email' => 0,
                        'total_profit' => 0.0,
                    );
                    if (isset($derivedMetrics['agent'][$directCacheKey])) {
                        $directFinancials['loss_bookings'] = (int)$derivedMetrics['agent'][$directCacheKey]['loss_bookings'];
                        $directFinancials['total_loss'] = (float)$derivedMetrics['agent'][$directCacheKey]['loss_amount'];
                        $directFinancials['missing_user_mobile_email'] = (int)$derivedMetrics['agent'][$directCacheKey]['missing_user_mobile_email'];
                        $directFinancials['total_profit'] = (float)$derivedMetrics['agent'][$directCacheKey]['total_profit'];
                    }
                    if (!$isSuperAdminAllAgentsRequest) {
                        $directFinancials['loss_bookings'] = (int)$this->getOperationAgentAssignedLossCount($serviceKey, $agentId, $month_from_date, $month_to_date);
                        $directFinancials['total_loss'] = (float)$this->getOperationAgentAssignedLossAmount($serviceKey, $agentId, $month_from_date, $month_to_date);
                        $directFinancials['missing_user_mobile_email'] = (int)$this->getOperationAgentMissingUserMobileEmailCount($serviceKey, $agentId, $month_from_date, $month_to_date);
                        $directFinancials['total_profit'] = (float)$this->getOperationAgentAssignedProfitAmount($serviceKey, $agentId, $month_from_date, $month_to_date);
                    }

                    $directRow = array(
                        'agent_id' => $agentId,
                        'agent_name' => $directMetric['agent_name'] ?? 'Unknown',
                        'assigned_count' => (int)($directMetric['assigned_count'] ?? 0),
                        'domestic_bookings' => (int)($directMetric['domestic_bookings'] ?? 0),
                        'international_bookings' => (int)($directMetric['international_bookings'] ?? 0),
                        'boarding_pass_uploaded_count' => (int)($directMetric['boarding_pass_uploaded_count'] ?? 0),
                        'additional_services_booking_count' => (int)($directMetric['additional_services_booking_count'] ?? 0),
                        'average_passengers_per_booking' => number_format((float)($directMetric['average_passengers_per_booking'] ?? 0), 2, '.', ''),
                        'cancelled_bookings' => (int)($directMetric['cancelled_bookings'] ?? 0),
                        'escalations' => 'NA',
                        'loss_bookings' => (int)$directFinancials['loss_bookings'],
                        'total_loss' => (float)$directFinancials['total_loss'],
                        'missing_user_mobile_email' => (int)$directFinancials['missing_user_mobile_email'],
                        'missing_passport_pan' => 0,
                        'total_profit' => (float)$directFinancials['total_profit'],
                    );
                    if ($serviceKey === 'flight') {
                        $directRow['date_change_bookings'] = (int)($directMetric['date_change_bookings'] ?? 0);
                    }

                    if ($foundIdx === null) {
                        $grouped[$serviceKey][] = $directRow;
                    } else {
                        foreach ($directRow as $field => $value) {
                            if (in_array($field, array('agent_id', 'agent_name', 'escalations'), true)) {
                                if (empty($grouped[$serviceKey][$foundIdx][$field])) {
                                    $grouped[$serviceKey][$foundIdx][$field] = $value;
                                }
                                continue;
                            }
                            if (is_numeric($value) || preg_match('/^\d+(\.\d+)?$/', (string)$value)) {
                                $grouped[$serviceKey][$foundIdx][$field] = $value;
                            }
                        }
                    }
                }
            }

            $result = array(
                'access_token' => $token_id,
                'requested_service' => ($requestedService !== '' ? $requestedService : null),
                'service_detailed_analytics' => $grouped,
            );
            $success = array('success' => "1", 'error' => "", 'response' => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getOperationAgentDashboardFromProcedure($auth_id, $from_date, $to_date, $include_email_pending_details = false) {
        $auth_id = (int)$auth_id;
        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? $from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? $to_date : date('Y-m-d');
        $roleFlags = $this->getOperationAgentRoleFlags($auth_id);
        $isSuperAdmin = !empty($roleFlags['is_super_admin']);

        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);

        $procCalls = array();
        if ($isSuperAdmin) {
            // Preferred: dedicated super-admin dashboard procedure
            $procCalls[] = array('cache' => 'getOperationAgentDashboardSuperAdmin_2', 'sql' => "CALL getOperationAgentDashboardSuperAdmin('$fromEsc', '$toEsc')");
        } else {
            // Preferred: dedicated normal operation-agent dashboard procedure
            $procCalls[] = array('cache' => 'getOperationAgentDashboardUser_3', 'sql' => "CALL getOperationAgentDashboardUser('$auth_id', '$fromEsc', '$toEsc')");
        }

        foreach ($procCalls as $procCall) {
            $cacheKey = $procCall['cache'];
            if (isset($this->procAvailability[$cacheKey]) && $this->procAvailability[$cacheKey] === false) {
                continue;
            }
            $procSql = $procCall['sql'];
            $procResult = @mysqli_query($this->db, $procSql);
            if ($procResult) {
                $this->procAvailability[$cacheKey] = true;
                $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
                mysqli_free_result($procResult);
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra);
                    }
                }

                if (!empty($row['dashboard_json'])) {
                    $decoded = json_decode($row['dashboard_json'], true);
                    if (is_array($decoded)) {
                        // Keep email-pending fetch opt-in so home dashboard can load faster.
                        // Pending-email cards are loaded asynchronously via dedicated endpoint.
                        if ($include_email_pending_details) {
                            $emailPendingPayload = $this->getOperationAgentEmailPendingFromProcedure($auth_id, 1, $from_date, $to_date);
                            if (is_array($emailPendingPayload)) {
                                if (!empty($emailPendingPayload['email_pending']) && is_array($emailPendingPayload['email_pending'])) {
                                    $decoded['email_pending'] = $emailPendingPayload['email_pending'];
                                }
                                if (!empty($emailPendingPayload['email_pending_details']) && is_array($emailPendingPayload['email_pending_details'])) {
                                    $decoded['email_pending_details'] = $emailPendingPayload['email_pending_details'];
                                }
                            }
                        }
                        return $decoded;
                    }
                }
                if (!empty($row['dashboard']) && is_array($row['dashboard'])) {
                    return $row['dashboard'];
                }
                return null;
            }
            $this->procAvailability[$cacheKey] = false;
        }

        return null;
    }

    private function getOperationAgentEmailPendingFromProcedure($auth_id, $include_email_pending_details = 0, $from_date = '', $to_date = '') {
        $auth_id = (int)$auth_id;
        $roleFlags = $this->getOperationAgentRoleFlags($auth_id);
        $isSuperAdmin = !empty($roleFlags['is_super_admin']);
        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? (string)$from_date : '';
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? (string)$to_date : '';
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);

        $procCalls = array();
        if ($isSuperAdmin) {
            $procCalls[] = array('cache' => 'getOperationAgentEmailPendingForSuperadmin_3', 'sql' => "CALL getOperationAgentEmailPendingForSuperadmin('$auth_id', '$fromEsc', '$toEsc')");
        } else {
            $procCalls[] = array('cache' => 'getOperationAgentEmailPending_3', 'sql' => "CALL getOperationAgentEmailPending('$auth_id', '$fromEsc', '$toEsc')");
        }

        foreach ($procCalls as $procCall) {
            $cacheKey = $procCall['cache'];
            if (isset($this->procAvailability[$cacheKey]) && $this->procAvailability[$cacheKey] === false) {
                continue;
            }
            $procSql = $procCall['sql'];
            $procResult = @mysqli_query($this->db, $procSql);
            if ($procResult) {
                $this->procAvailability[$cacheKey] = true;
                $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
                mysqli_free_result($procResult);
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra);
                    }
                }

                if (!empty($row['email_pending_json'])) {
                    $decoded = json_decode($row['email_pending_json'], true);
                    if (is_array($decoded) && empty($decoded['error'])) {
                        return $decoded;
                    }
                }
                return null;
            }
            $this->procAvailability[$cacheKey] = false;
        }

        return null;
    }

    private function getOperationAgentRoleFlags($auth_id) {
        $auth_id = (int)$auth_id;
        $sql = "SELECT IFNULL(is_super_admin,0) AS is_super_admin, IFNULL(is_operation_agent,0) AS is_operation_agent
                FROM taxivaxi_admins
                WHERE id = '$auth_id'
                LIMIT 1";
        $query = mysqli_query($this->db, $sql);
        if ($query) {
            $row = mysqli_fetch_assoc($query);
            mysqli_free_result($query);
            if (is_array($row)) {
                return array(
                    'is_super_admin' => ((int)($row['is_super_admin'] ?? 0) === 1),
                    'is_operation_agent' => ((int)($row['is_operation_agent'] ?? 0) === 1),
                );
            }
        }
        return array('is_super_admin' => false, 'is_operation_agent' => false);
    }

    private function getOperationAgentAssignedLossCount($service, $auth_id, $from_date, $to_date) {
        $service = strtolower(trim((string)$service));
        $auth_id = (int)$auth_id;
        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? $from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? $to_date : date('Y-m-t');

        // Keep loss-booking logic aligned with loss-amount logic to avoid
        // count/amount mismatches in service analytics.
        $directCount = $this->getOperationAgentLossCountDirect($service, $auth_id, $from_date, $to_date);

        $serviceEsc = mysqli_real_escape_string($this->db, $service);
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);

        if (!isset($this->procAvailability['getOperationAgentAssignedLossCount']) || $this->procAvailability['getOperationAgentAssignedLossCount'] === true) {
            $procSql = "CALL getOperationAgentAssignedLossCount('$serviceEsc', '$auth_id', '$fromEsc', '$toEsc')";
            $procResult = @mysqli_query($this->db, $procSql);
            if ($procResult) {
                $this->procAvailability['getOperationAgentAssignedLossCount'] = true;
                $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
                $cnt = (int)($row['cnt'] ?? 0);
                mysqli_free_result($procResult);
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra);
                    }
                }
                if ($directCount !== null) {
                    return (int)$directCount;
                }
                return $cnt;
            }
            $this->procAvailability['getOperationAgentAssignedLossCount'] = false;
        }

        if ($directCount !== null) {
            return (int)$directCount;
        }
        return 0;
    }

    private function getOperationAgentLossCountDirect($service, $auth_id, $from_date, $to_date) {
        $auth_id = (int)$auth_id;
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);

        if ($service === 'taxi') {
            $sql = "SELECT COUNT(*) AS cnt
                FROM bookings b
                LEFT JOIN invoice i ON i.booking_id = b.id
                LEFT JOIN approve_operator_invoice_details aoid ON aoid.booking_id = b.id
                WHERE b.is_assign = 1
                  AND (b.last_assigned_by = $auth_id OR b.assigned_by = $auth_id)
                  AND DATE(b.assign_date) BETWEEN '$fromEsc' AND '$toEsc'
                  AND ((IFNULL(i.total_ex_tax,0)+IFNULL(i.extras,0))-(IFNULL(aoid.final_bill_amount,0)-IFNULL(aoid.tax,0))) < 0";
        } elseif ($service === 'bus') {
            $sql = "SELECT COUNT(*) AS cnt
                FROM bus_bookings b
                LEFT JOIN bus_invoice bi ON bi.booking_id = b.id
                WHERE b.is_assign = 1
                  AND b.last_assign_by = $auth_id
                  AND DATE(COALESCE(b.taxivaxi_assign_time, b.last_assign_time, b.booking_datetime)) BETWEEN '$fromEsc' AND '$toEsc'
                  AND ROUND((
                    CASE
                        WHEN IFNULL(bi.is_cancelled,0) = 1 OR IFNULL(b.is_cancelled,0) = 1
                            THEN IFNULL(bi.cancellation_charge,0)-IFNULL(bi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(bi.total,0)+IFNULL(bi.operator_commission,0)-IFNULL(bi.operator_total,0)
                    END
                  ), 2) < 0";
        } elseif ($service === 'flight') {
            $sql = "SELECT COUNT(*) AS cnt
                FROM flight_bookings b
                LEFT JOIN flight_invoice fi ON fi.booking_id = b.id
                WHERE b.is_assign = 1
                  AND b.last_assigned_by = $auth_id
                  AND DATE(COALESCE(b.taxivaxi_assign_time)) BETWEEN '$fromEsc' AND '$toEsc'
                  AND (
                        CASE
                            WHEN b.is_cancelled = 1 THEN IFNULL(fi.cancellation_charge,0) - IFNULL(fi.cancellation_paid_by_taxivaxi,0)
                            ELSE IFNULL(fi.total,0) - IFNULL(fi.paid_by_taxivaxi,0)
                        END
                  ) < 0";
        } elseif ($service === 'hotel') {
            $sql = "SELECT COUNT(*) AS cnt
                FROM hotel_bookings b
                LEFT JOIN hotel_invoice hi ON hi.booking_id = b.id
                WHERE b.is_assign = 1
                  AND b.last_assigned_by = $auth_id
                  AND DATE(COALESCE(b.arrival_datetime)) BETWEEN '$fromEsc' AND '$toEsc'
                  AND (
                        CASE
                            WHEN b.is_cancelled = 1 THEN IFNULL(hi.cancellation_charge,0) - IFNULL(hi.cancellation_paid_by_taxivaxi,0)
                            ELSE IFNULL(hi.total_ex_tax,0) - IFNULL(hi.paid_by_taxivaxi,0)
                        END
                  ) < 0";
        } elseif ($service === 'train') {
            $sql = "SELECT COUNT(*) AS cnt
                FROM train_bookings b
                LEFT JOIN train_invoice ti ON ti.booking_id = b.id
                WHERE b.is_assign = 1
                  AND b.last_assign_by = $auth_id
                  AND DATE(COALESCE(b.taxivaxi_assign_time, b.booking_datetime, b.created)) BETWEEN '$fromEsc' AND '$toEsc'
                  AND (
                    CASE
                        WHEN (IFNULL(ti.total,0) != 0 OR IFNULL(ti.paid_by_taxivaxi,0) != 0)
                            THEN IFNULL(ti.total,0)-IFNULL(ti.paid_by_taxivaxi,0)
                        ELSE IFNULL(b.client_price,0)-IFNULL(b.paid_by_taxivaxi,0)
                    END
                  ) < 0";
        } else {
            return null;
        }

        $res = @mysqli_query($this->db, $sql);
        if ($res) {
            $row = mysqli_fetch_array($res, MYSQLI_ASSOC);
            mysqli_free_result($res);
            return (int)($row['cnt'] ?? 0);
        }

        return null;
    }

    private function getOperationAgentAssignedLossAmount($service, $auth_id, $from_date, $to_date) {
        $financials = $this->getOperationAgentAssignedFinancialAmounts($service, $auth_id, $from_date, $to_date);
        return (float)($financials['loss_amount'] ?? 0);
    }

    private function getOperationAgentAssignedProfitAmount($service, $auth_id, $from_date, $to_date) {
        $financials = $this->getOperationAgentAssignedFinancialAmounts($service, $auth_id, $from_date, $to_date);
        return (float)($financials['total_profit'] ?? 0);
    }

    private function getOperationAgentAssignedFinancialAmounts($service, $auth_id, $from_date, $to_date) {
        $service = strtolower(trim((string)$service));
        $auth_id = (int)$auth_id;
        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? $from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? $to_date : date('Y-m-t');

        $serviceEsc = mysqli_real_escape_string($this->db, $service);
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);

        if (!isset($this->procAvailability['getOperationAgentAssignedFinancialAmount']) || $this->procAvailability['getOperationAgentAssignedFinancialAmount'] === true) {
            $procSql = "CALL getOperationAgentAssignedFinancialAmount('$serviceEsc', '$auth_id', '$fromEsc', '$toEsc')";
            $procResult = @mysqli_query($this->db, $procSql);
            if ($procResult) {
                $this->procAvailability['getOperationAgentAssignedFinancialAmount'] = true;
                $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
                $lossAmount = $this->getFinancialValueFromRow($row, array('loss_amount', 'loss', 'total_loss', 'loss_amt', 'assigned_loss'));
                $totalProfit = $this->getFinancialValueFromRow($row, array('total_profit', 'profit', 'profit_amount', 'total_profit_amount', 'assigned_profit'));
                mysqli_free_result($procResult);
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra);
                    }
                }
                if ($lossAmount != 0.0 || $totalProfit != 0.0) {
                    return array(
                        'loss_amount' => $lossAmount,
                        'total_profit' => $totalProfit,
                    );
                }
            }
            $this->procAvailability['getOperationAgentAssignedFinancialAmount'] = false;
        }

        if (!isset($this->procAvailability['getOperationAgentAssignedLossAmount']) || $this->procAvailability['getOperationAgentAssignedLossAmount'] === true) {
            $procSql = "CALL getOperationAgentAssignedLossAmount('$serviceEsc', '$auth_id', '$fromEsc', '$toEsc')";
            $procResult = @mysqli_query($this->db, $procSql);
            if ($procResult) {
                $this->procAvailability['getOperationAgentAssignedLossAmount'] = true;
                $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
                $amount = $this->getFinancialValueFromRow($row, array('loss_amount', 'loss', 'total_loss', 'loss_amt', 'assigned_loss'));
                $totalProfit = $this->getFinancialValueFromRow($row, array('total_profit', 'profit', 'profit_amount', 'total_profit_amount', 'assigned_profit'));
                mysqli_free_result($procResult);
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra);
                    }
                }
                if ($amount != 0.0 || $totalProfit != 0.0) {
                    return array(
                        'loss_amount' => $amount,
                        'total_profit' => $totalProfit,
                    );
                }
            }
            $this->procAvailability['getOperationAgentAssignedLossAmount'] = false;
        }

        return $this->getOperationAgentFinancialDirect($service, $auth_id, $from_date, $to_date);
    }

    private function getOperationAgentFinancialDirect($service, $auth_id, $from_date, $to_date) {
        $auth_id = (int)$auth_id;
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);

        if ($service === 'taxi') {
            $sql = "SELECT
                IFNULL(SUM(CASE WHEN ((IFNULL(i.total_ex_tax,0)+IFNULL(i.extras,0))-(IFNULL(aoid.final_bill_amount,0)-IFNULL(aoid.tax,0))) < 0
                    THEN ABS((IFNULL(i.total_ex_tax,0)+IFNULL(i.extras,0))-(IFNULL(aoid.final_bill_amount,0)-IFNULL(aoid.tax,0))) ELSE 0 END), 0) AS loss_amount,
                IFNULL(SUM(CASE WHEN ((IFNULL(i.total_ex_tax,0)+IFNULL(i.extras,0))-(IFNULL(aoid.final_bill_amount,0)-IFNULL(aoid.tax,0))) > 0
                    THEN ((IFNULL(i.total_ex_tax,0)+IFNULL(i.extras,0))-(IFNULL(aoid.final_bill_amount,0)-IFNULL(aoid.tax,0))) ELSE 0 END), 0) AS total_profit
                FROM bookings b
                LEFT JOIN invoice i ON i.booking_id = b.id
                LEFT JOIN approve_operator_invoice_details aoid ON aoid.booking_id = b.id
                WHERE b.is_assign = 1
                  AND (b.last_assigned_by = $auth_id OR b.assigned_by = $auth_id)
                  AND DATE(b.assign_date) BETWEEN '$fromEsc' AND '$toEsc'";
        } elseif ($service === 'bus') {
            $sql = "SELECT
                IFNULL(SUM(CASE WHEN ROUND((
                    CASE
                        WHEN IFNULL(bi.is_cancelled,0) = 1 OR IFNULL(b.is_cancelled,0) = 1
                            THEN IFNULL(bi.cancellation_charge,0)-IFNULL(bi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(bi.total,0)+IFNULL(bi.operator_commission,0)-IFNULL(bi.operator_total,0)
                    END
                ), 2) < 0 THEN ABS(ROUND(
                    CASE
                        WHEN IFNULL(bi.is_cancelled,0) = 1 OR IFNULL(b.is_cancelled,0) = 1
                            THEN IFNULL(bi.cancellation_charge,0)-IFNULL(bi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(bi.total,0)+IFNULL(bi.operator_commission,0)-IFNULL(bi.operator_total,0)
                    END, 2
                ) ELSE 0 END), 0) AS loss_amount,
                IFNULL(SUM(CASE WHEN ROUND((
                    CASE
                        WHEN IFNULL(bi.is_cancelled,0) = 1 OR IFNULL(b.is_cancelled,0) = 1
                            THEN IFNULL(bi.cancellation_charge,0)-IFNULL(bi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(bi.total,0)+IFNULL(bi.operator_commission,0)-IFNULL(bi.operator_total,0)
                    END
                ), 2) > 0 THEN ROUND((
                    CASE
                        WHEN IFNULL(bi.is_cancelled,0) = 1 OR IFNULL(b.is_cancelled,0) = 1
                            THEN IFNULL(bi.cancellation_charge,0)-IFNULL(bi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(bi.total,0)+IFNULL(bi.operator_commission,0)-IFNULL(bi.operator_total,0)
                    END
                ), 2) ELSE 0 END), 0) AS total_profit
                FROM bus_bookings b
                LEFT JOIN bus_invoice bi ON bi.booking_id = b.id
                WHERE b.is_assign = 1
                  AND b.last_assign_by = $auth_id
                  AND DATE(COALESCE(b.taxivaxi_assign_time, b.last_assign_time, b.booking_datetime)) BETWEEN '$fromEsc' AND '$toEsc'";
        } elseif ($service === 'flight') {
            $sql = "SELECT
                IFNULL(SUM(CASE WHEN (
                    CASE
                        WHEN b.is_cancelled = 1 THEN IFNULL(fi.cancellation_charge,0) - IFNULL(fi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(fi.total,0) - IFNULL(fi.paid_by_taxivaxi,0)
                    END
                ) < 0
                    THEN ABS(
                        CASE
                            WHEN b.is_cancelled = 1 THEN IFNULL(fi.cancellation_charge,0) - IFNULL(fi.cancellation_paid_by_taxivaxi,0)
                            ELSE IFNULL(fi.total,0) - IFNULL(fi.paid_by_taxivaxi,0)
                        END
                    ) ELSE 0 END), 0) AS loss_amount,
                IFNULL(SUM(CASE WHEN (
                    CASE
                        WHEN b.is_cancelled = 1 THEN IFNULL(fi.cancellation_charge,0) - IFNULL(fi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(fi.total,0) - IFNULL(fi.paid_by_taxivaxi,0)
                    END
                ) > 0
                    THEN (
                        CASE
                            WHEN b.is_cancelled = 1 THEN IFNULL(fi.cancellation_charge,0) - IFNULL(fi.cancellation_paid_by_taxivaxi,0)
                            ELSE IFNULL(fi.total,0) - IFNULL(fi.paid_by_taxivaxi,0)
                        END
                    ) ELSE 0 END), 0) AS total_profit
                FROM flight_bookings b
                LEFT JOIN flight_invoice fi ON fi.booking_id = b.id
                WHERE b.is_assign = 1
                  AND b.last_assigned_by = $auth_id
                  AND DATE(COALESCE(b.taxivaxi_assign_time)) BETWEEN '$fromEsc' AND '$toEsc'";
        } elseif ($service === 'train') {
            $sql = "SELECT
                IFNULL(SUM(CASE WHEN (
                    CASE
                        WHEN (IFNULL(ti.total,0) != 0 OR IFNULL(ti.paid_by_taxivaxi,0) != 0)
                            THEN IFNULL(ti.total,0)-IFNULL(ti.paid_by_taxivaxi,0)
                        ELSE IFNULL(b.client_price,0)-IFNULL(b.paid_by_taxivaxi,0)
                    END
                ) < 0 THEN ABS(
                    CASE
                        WHEN (IFNULL(ti.total,0) != 0 OR IFNULL(ti.paid_by_taxivaxi,0) != 0)
                            THEN IFNULL(ti.total,0)-IFNULL(ti.paid_by_taxivaxi,0)
                        ELSE IFNULL(b.client_price,0)-IFNULL(b.paid_by_taxivaxi,0)
                    END
                ) ELSE 0 END), 0) AS loss_amount,
                IFNULL(SUM(CASE WHEN (
                    CASE
                        WHEN (IFNULL(ti.total,0) != 0 OR IFNULL(ti.paid_by_taxivaxi,0) != 0)
                            THEN IFNULL(ti.total,0)-IFNULL(ti.paid_by_taxivaxi,0)
                        ELSE IFNULL(b.client_price,0)-IFNULL(b.paid_by_taxivaxi,0)
                    END
                ) > 0 THEN (
                    CASE
                        WHEN (IFNULL(ti.total,0) != 0 OR IFNULL(ti.paid_by_taxivaxi,0) != 0)
                            THEN IFNULL(ti.total,0)-IFNULL(ti.paid_by_taxivaxi,0)
                        ELSE IFNULL(b.client_price,0)-IFNULL(b.paid_by_taxivaxi,0)
                    END
                ) ELSE 0 END), 0) AS total_profit
                FROM train_bookings b
                LEFT JOIN train_invoice ti ON ti.booking_id = b.id
                WHERE b.is_assign = 1
                  AND b.last_assign_by = $auth_id
                  AND DATE(COALESCE(b.taxivaxi_assign_time, b.booking_datetime, b.created)) BETWEEN '$fromEsc' AND '$toEsc'";
        } elseif ($service === 'hotel') {
            $sql = "SELECT
                IFNULL(SUM(CASE WHEN (
                    CASE
                        WHEN b.is_cancelled = 1 THEN IFNULL(hi.cancellation_charge,0) - IFNULL(hi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(hi.total_ex_tax,0) - IFNULL(hi.paid_by_taxivaxi,0)
                    END
                ) < 0
                    THEN ABS(
                        CASE
                            WHEN b.is_cancelled = 1 THEN IFNULL(hi.cancellation_charge,0) - IFNULL(hi.cancellation_paid_by_taxivaxi,0)
                            ELSE IFNULL(hi.total_ex_tax,0) - IFNULL(hi.paid_by_taxivaxi,0)
                        END
                    ) ELSE 0 END), 0) AS loss_amount,
                IFNULL(SUM(CASE WHEN (
                    CASE
                        WHEN b.is_cancelled = 1 THEN IFNULL(hi.cancellation_charge,0) - IFNULL(hi.cancellation_paid_by_taxivaxi,0)
                        ELSE IFNULL(hi.total_ex_tax,0) - IFNULL(hi.paid_by_taxivaxi,0)
                    END
                ) > 0
                    THEN (
                        CASE
                            WHEN b.is_cancelled = 1 THEN IFNULL(hi.cancellation_charge,0) - IFNULL(hi.cancellation_paid_by_taxivaxi,0)
                            ELSE IFNULL(hi.total_ex_tax,0) - IFNULL(hi.paid_by_taxivaxi,0)
                        END
                    ) ELSE 0 END), 0) AS total_profit
                FROM hotel_bookings b
                LEFT JOIN hotel_invoice hi ON hi.booking_id = b.id
                WHERE b.is_assign = 1
                  AND (b.last_assigned_by = $auth_id OR b.assigned_by = $auth_id)
                  AND DATE(b.arrival_datetime) BETWEEN '$fromEsc' AND '$toEsc'";
        } else {
            return array('loss_amount' => 0.0, 'total_profit' => 0.0);
        }

        $result = mysqli_query($this->db, $sql);
        if (!$result) {
            return array('loss_amount' => 0.0, 'total_profit' => 0.0);
        }
        $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
        mysqli_free_result($result);
        return array(
            'loss_amount' => (float)($row['loss_amount'] ?? 0.0),
            'total_profit' => (float)($row['total_profit'] ?? 0.0),
        );
    }

    private function getFinancialValueFromRow($row, $preferredKeys = array()) {
        if (!is_array($row) || count($row) == 0) {
            return 0.0;
        }

        foreach ($preferredKeys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return (float)$row[$key];
            }
        }

        foreach ($row as $key => $value) {
            $k = strtolower((string)$key);
            if (($value === null || $value === '') || strpos($k, 'count') !== false || strpos($k, 'cnt') !== false) {
                continue;
            }
            if (strpos($k, 'profit') !== false || strpos($k, 'loss') !== false || strpos($k, 'amount') !== false || strpos($k, 'total') !== false) {
                return (float)$value;
            }
        }

        foreach ($row as $value) {
            if ($value !== null && $value !== '' && is_numeric($value)) {
                return (float)$value;
            }
        }

        return 0.0;
    }

    private function getAssignedRowClientPrice($row) {
        return $this->getFinancialValueFromRow($row, array(
            'client_price',
            'total',
            'client_total',
            'customer_total',
            'booking_amount',
            'amount',
            'fare',
            'final_amount',
            'gross_amount',
            'grand_total'
        ));
    }

    private function getAssignedRowPaidByTaxivaxi($row) {
        return $this->getFinancialValueFromRow($row, array(
            'paid_by_taxivaxi',
            'operator_total',
            'vendor_total',
            'supplier_total',
            'cost_price',
            'purchase_amount',
            'payable_to_operator',
            'payable_amount',
            'net_cost',
            'net_amount'
        ));
    }

    private function getOperationAgentMissingBookingFieldsCount($service, $metric, $auth_id, $from_date, $to_date) {
        $service = strtolower(trim((string)$service));
        $metric = strtolower(trim((string)$metric));
        $auth_id = (int)$auth_id;
        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? $from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? $to_date : date('Y-m-t');

        $serviceEsc = mysqli_real_escape_string($this->db, $service);
        $metricEsc = mysqli_real_escape_string($this->db, $metric);
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);

        if (!isset($this->procAvailability['getOperationAgentMissingBookingFieldsCount']) || $this->procAvailability['getOperationAgentMissingBookingFieldsCount'] === true) {
            $procSql = "CALL getOperationAgentMissingBookingFieldsCount('$serviceEsc', '$metricEsc', '$auth_id', '$fromEsc', '$toEsc')";
            $procResult = @mysqli_query($this->db, $procSql);
            if ($procResult) {
                $this->procAvailability['getOperationAgentMissingBookingFieldsCount'] = true;
                $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
                $cnt = (int)($row['cnt'] ?? 0);
                mysqli_free_result($procResult);
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra);
                    }
                }
                return $cnt;
            }
            $this->procAvailability['getOperationAgentMissingBookingFieldsCount'] = false;
        }

        // No SQL fallback. If procedure is unavailable/fails, return 0.
        return 0;
    }

    private function getOperationAgentMissingUserMobileEmailCount($service, $auth_id, $from_date, $to_date) {
        $metricCandidates = array(
            'user_mobile_email_missing',
            'user_details_missing',
            'user_mobile_email',
            'mobile_email_missing'
        );
        $maxCount = 0;
        foreach ($metricCandidates as $metric) {
            $cnt = (int)$this->getOperationAgentMissingBookingFieldsCount($service, $metric, $auth_id, $from_date, $to_date);
            if ($cnt > $maxCount) {
                $maxCount = $cnt;
            }
        }
        return $maxCount;
    }

    private function getOperationAgentDerivedMetricsFromAssignedRows($spDashboard, $from_date, $to_date) {
        $result = array(
            'service' => array(),
            'agent' => array()
        );

        $services = array('taxi', 'bus', 'train', 'flight', 'hotel');
        foreach ($services as $serviceKey) {
            $result['service'][$serviceKey] = array(
                'loss_bookings' => 0,
                'loss_amount' => 0.0,
                'total_profit' => 0.0,
                'missing_user_mobile_email' => 0
            );

            $assignedRows = $spDashboard[$serviceKey]['client_assigned'] ?? array();
            if (!is_array($assignedRows) || empty($assignedRows)) {
                continue;
            }

            foreach ($assignedRows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $assignedDateRaw = (string)($row['assigned_date'] ?? $row['assigned_datetime'] ?? $row['created'] ?? $row['booking_date'] ?? '');
                $assignedTs = ($assignedDateRaw !== '') ? strtotime($assignedDateRaw) : false;
                if ($assignedTs !== false) {
                    $assignedDate = date('Y-m-d', $assignedTs);
                    if ($assignedDate < $from_date || $assignedDate > $to_date) {
                        continue;
                    }
                }

                $agentId = (int)($row['assigned_by_id'] ?? $row['taxivaxi_user_id'] ?? $row['agent_id'] ?? $row['assigned_to_id'] ?? 0);
                if ($agentId <= 0) {
                    continue;
                }

                $cacheKey = $serviceKey . '|' . $agentId . '|' . $from_date . '|' . $to_date;
                if (!isset($result['agent'][$cacheKey])) {
                    $result['agent'][$cacheKey] = array(
                        'loss_bookings' => 0,
                        'loss_amount' => 0.0,
                        'total_profit' => 0.0,
                        'missing_user_mobile_email' => 0
                    );
                }

                $clientPrice = (float)$this->getAssignedRowClientPrice($row);
                $paidByTaxivaxi = (float)$this->getAssignedRowPaidByTaxivaxi($row);

                if ($paidByTaxivaxi > $clientPrice) {
                    $delta = ($paidByTaxivaxi - $clientPrice);
                    $result['service'][$serviceKey]['loss_bookings']++;
                    $result['service'][$serviceKey]['loss_amount'] += $delta;
                    $result['agent'][$cacheKey]['loss_bookings']++;
                    $result['agent'][$cacheKey]['loss_amount'] += $delta;
                } else {
                    $delta = ($clientPrice - $paidByTaxivaxi);
                    $result['service'][$serviceKey]['total_profit'] += $delta;
                    $result['agent'][$cacheKey]['total_profit'] += $delta;
                }

                $userEmail = trim((string)($row['user_email'] ?? $row['email'] ?? $row['spoc_email'] ?? ''));
                $userMobile = trim((string)($row['user_mobile'] ?? $row['contact'] ?? $row['spoc_contact'] ?? $row['phone'] ?? ''));
                if ($userEmail === '' || $userMobile === '') {
                    $result['service'][$serviceKey]['missing_user_mobile_email']++;
                    $result['agent'][$cacheKey]['missing_user_mobile_email']++;
                }
            }
        }

        return $result;
    }
    
    
    private function getOperationAgentTaxiEmailPendingBookings() {
        $this->_request['service'] = 'taxi';
        $this->getOperationAgentEmailPendingBookings();
    }

    private function getOperationAgentBusEmailPendingBookings() {
        $this->_request['service'] = 'bus';
        $this->getOperationAgentEmailPendingBookings();
    }

    private function getOperationAgentTrainEmailPendingBookings() {
        $this->_request['service'] = 'train';
        $this->getOperationAgentEmailPendingBookings();
    }

    private function getOperationAgentFlightEmailPendingBookings() {
        $this->_request['service'] = 'flight';
        $this->getOperationAgentEmailPendingBookings();
    }

    private function getOperationAgentHotelEmailPendingBookings() {
        $this->_request['service'] = 'hotel';
        $this->getOperationAgentEmailPendingBookings();
    }

        private function getOperationAgentEmailPendingBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $service = strtolower(trim((string)($this->_request['service'] ?? '')));
        $email_type = strtolower(trim((string)($this->_request['email_type'] ?? 'booking')));
        $from_date = trim((string)($this->_request['from_date'] ?? ''));
        $to_date = trim((string)($this->_request['to_date'] ?? ''));

        try {
            if (!in_array($service, array('taxi', 'bus', 'train', 'flight', 'hotel')) || !in_array($email_type, array('booking', 'cancellation'))) {
                $response = array('success' => "0", 'error' => 'Invalid service or email type');
                $this->response($this->json($response), 200);
                return;
            }

            $admin_sql = mysqli_query($this->db, "SELECT id, is_super_admin, is_operation_agent, has_hotel_booking_access, has_taxi_booking_access, has_bus_booking_access, has_train_booking_access, has_flight_booking_access FROM taxivaxi_admins WHERE id = '$auth_id'");
            if (mysqli_num_rows($admin_sql) == 0) {
                $response = array('success' => "0", 'error' => 'Admin not found');
                $this->response($this->json($response), 200);
                return;
            }
            $admin = mysqli_fetch_array($admin_sql, MYSQLI_ASSOC);
            if ($admin['is_operation_agent'] != '1' && $admin['is_super_admin'] != '1') {
                $response = array('success' => "0", 'error' => 'Not an operation agent');
                $this->response($this->json($response), 200);
                return;
            }
            $access_map = array(
                'taxi' => 'has_taxi_booking_access',
                'bus' => 'has_bus_booking_access',
                'train' => 'has_train_booking_access',
                'flight' => 'has_flight_booking_access',
                'hotel' => 'has_hotel_booking_access',
            );
            $access_col = $access_map[$service];
            if ($admin['is_super_admin'] != '1' && (empty($admin[$access_col]) || $admin[$access_col] != '1')) {
                $response = array('success' => "0", 'error' => 'Access denied for service');
                $this->response($this->json($response), 200);
                return;
            }

            $has_date_filter = false;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                if ($from_date > $to_date) {
                    $tmp = $from_date;
                    $from_date = $to_date;
                    $to_date = $tmp;
                }
                $has_date_filter = true;
            } else {
                $from_date = date('Y-m-01');
                $to_date = date('Y-m-d');
                $has_date_filter = true;
            }

            $date_sql = '';
            $query = '';

            if ($service === 'taxi') {
                $date_sql = $has_date_filter
                    ? ($email_type === 'cancellation'
                        ? " AND DATE(b.assign_date) BETWEEN '$from_date' AND '$to_date' "
                        : " AND DATE(b.assign_date) BETWEEN '$from_date' AND '$to_date' ")
                    : '';
                if ($email_type === 'booking') {
                    $query = "SELECT b.id, b.reference_no, IFNULL(a.corporate_name, '-') as client_name, IFNULL(NULLIF(c.name, ''), '-') as city, b.booking_date as booking_date, b.pickup_datetime as pickup_datetime, b.pickup_datetime as journey_datetime, IFNULL(ta.username, '-') as assigned_by_name, IFNULL(ta.username, '-') as approved_by_name, '-' as cancelled_by_name, CASE b.tour_type WHEN 0 THEN 'Radio' WHEN 1 THEN 'Local' WHEN 2 THEN 'Outstation' ELSE '-' END as tour_type_name, IFNULL(b.ass_code, '-') as assessment_code, IFNULL(b.pickup_location, IFNULL(c.name, '-')) as pickup_point, IFNULL(b.drop_location, IFNULL(b.drop_city_name, '-')) as drop_point, IFNULL(NULLIF(b.operator_name, ''), '-') as operator_name, IFNULL(NULLIF(b.operator_contact, ''), '') as operator_contact, IFNULL(NULLIF(b.taxi_reg_no, ''), '') as taxi_reg_no, IFNULL(NULLIF(b.driver_name, ''), '') as driver_name, IFNULL(NULLIF(b.driver_contact, ''), '') as driver_contact, '-' as spoc_name, '-' as spoc_contact, '-' as passenger_details, b.booking_email, b.cancelled_email FROM bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN cities c ON b.city_id = c.id LEFT JOIN taxivaxi_admins ta ON ta.id = IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by) WHERE b.is_assign = 1 AND (b.booking_email = '' OR b.booking_email IS NULL) AND b.admin_id != 76 AND b.admin_id != 1 $date_sql ORDER BY b.id DESC LIMIT 2000";
                } else {
                    $query = "SELECT b.id, b.reference_no, IFNULL(a.corporate_name, '-') as client_name, IFNULL(NULLIF(c.name, ''), '-') as city, b.booking_date as booking_date, b.pickup_datetime as pickup_datetime, b.pickup_datetime as journey_datetime, IFNULL(ta.username, '-') as assigned_by_name, IFNULL(ta.username, '-') as approved_by_name, IFNULL(tcr.cancelled_by_name, '-') as cancelled_by_name, CASE b.tour_type WHEN 0 THEN 'Radio' WHEN 1 THEN 'Local' WHEN 2 THEN 'Outstation' ELSE '-' END as tour_type_name, IFNULL(b.ass_code, '-') as assessment_code, IFNULL(b.pickup_location, IFNULL(c.name, '-')) as pickup_point, IFNULL(b.drop_location, IFNULL(b.drop_city_name, '-')) as drop_point, IFNULL(NULLIF(b.operator_name, ''), '-') as operator_name, IFNULL(NULLIF(b.operator_contact, ''), '') as operator_contact, IFNULL(NULLIF(b.taxi_reg_no, ''), '') as taxi_reg_no, IFNULL(NULLIF(b.driver_name, ''), '') as driver_name, IFNULL(NULLIF(b.driver_contact, ''), '') as driver_contact, '-' as spoc_name, '-' as spoc_contact, '-' as passenger_details, b.booking_email, b.cancelled_email FROM bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN cities c ON b.city_id = c.id LEFT JOIN taxivaxi_admins ta ON ta.id = IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by) LEFT JOIN (SELECT l.booking_id, IFNULL(ta2.username, '-') as cancelled_by_name FROM taxi_booking_reject_log l INNER JOIN (SELECT booking_id, MAX(id) as latest_id FROM taxi_booking_reject_log GROUP BY booking_id) lr ON lr.latest_id = l.id LEFT JOIN taxivaxi_admins ta2 ON ta2.id = l.taxivaxi_user_id) tcr ON tcr.booking_id = b.id WHERE b.is_assign = 1 AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL) AND b.admin_id != 76 $date_sql ORDER BY b.id DESC LIMIT 2000";
                }
            } elseif ($service === 'bus') {
                $date_sql = $has_date_filter
                    ? ($email_type === 'cancellation'
                        ? " AND DATE(COALESCE(b.taxivaxi_assign_time, b.last_assign_time)) BETWEEN '$from_date' AND '$to_date' "
                        : " AND DATE(CASE WHEN b.pickup_datetime_taxivaxi IS NOT NULL THEN b.pickup_datetime_taxivaxi WHEN b.time_range IS NOT NULL AND b.time_range <> '' AND LOCATE('::', b.time_range) > 0 THEN SUBSTRING_INDEX(b.time_range, '::', -1) ELSE b.date_of_journey END) BETWEEN '$from_date' AND '$to_date' ")
                    : '';
                if ($email_type === 'booking') {
                    $query = "SELECT b.id, b.reference_no, IFNULL(a.corporate_name, '-') as client_name, b.booking_datetime as booking_date, IFNULL(ta.username, '-') as assigned_by_name, '-' as cancelled_by_name, IFNULL(b.assessment_code, '-') as assessment_code, IFNULL(NULLIF(b.bus_type_allocated, ''), IFNULL(NULLIF(b.bus_type_priority_1, ''), '-')) as tour_type_name, CASE WHEN b.pickup_datetime_taxivaxi IS NOT NULL THEN b.pickup_datetime_taxivaxi WHEN b.time_range IS NOT NULL AND b.time_range <> '' AND LOCATE('::', b.time_range) > 0 THEN SUBSTRING_INDEX(b.time_range, '::', -1) ELSE b.date_of_journey END AS journey_datetime, IFNULL(NULLIF(b.pickup_city, ''), '-') as pickup_point, IFNULL(NULLIF(b.drop_city, ''), '-') as drop_point, IFNULL(b.boarding_point, '-') as boarding_point, IFNULL(u.user_name, '-') as spoc_name, IFNULL(u.user_contact, '-') as spoc_contact, IFNULL(NULLIF((SELECT GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') FROM people_bus_bookings pb LEFT JOIN people p ON p.id = pb.people_id WHERE pb.booking_id = b.id), ''), '-') as passenger_details, b.booking_email, b.cancelled_email FROM bus_bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id LEFT JOIN users u ON b.user_id = u.id WHERE b.is_assign = 1 AND (b.booking_email = '' OR b.booking_email IS NULL) AND b.admin_id != 76 AND b.admin_id != 1 $date_sql ORDER BY b.id DESC LIMIT 2000";
                } else {
                    $query = "SELECT b.id, b.reference_no, IFNULL(a.corporate_name, '-') as client_name, b.booking_datetime as booking_date, IFNULL(ta.username, '-') as assigned_by_name, IFNULL(bcr.cancelled_by_name, '-') as cancelled_by_name, IFNULL(b.assessment_code, '-') as assessment_code, IFNULL(NULLIF(b.bus_type_allocated, ''), IFNULL(NULLIF(b.bus_type_priority_1, ''), '-')) as tour_type_name, COALESCE(b.taxivaxi_assign_time, b.last_assign_time) as journey_datetime, IFNULL(NULLIF(b.pickup_city, ''), '-') as pickup_point, IFNULL(NULLIF(b.drop_city, ''), '-') as drop_point, IFNULL(b.boarding_point, '-') as boarding_point, IFNULL(u.user_name, '-') as spoc_name, IFNULL(u.user_contact, '-') as spoc_contact, IFNULL(NULLIF((SELECT GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') FROM people_bus_bookings pb LEFT JOIN people p ON p.id = pb.people_id WHERE pb.booking_id = b.id), ''), '-') as passenger_details, b.booking_email, b.cancelled_email FROM bus_bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id LEFT JOIN users u ON b.user_id = u.id LEFT JOIN (SELECT l.booking_id, IFNULL(ta2.username, '-') as cancelled_by_name FROM bus_booking_reject_log l INNER JOIN (SELECT booking_id, MAX(id) as latest_id FROM bus_booking_reject_log GROUP BY booking_id) lr ON lr.latest_id = l.id LEFT JOIN taxivaxi_admins ta2 ON ta2.id = l.taxivaxi_user_id) bcr ON bcr.booking_id = b.id WHERE b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL) AND b.admin_id != 76 $date_sql ORDER BY b.id DESC LIMIT 2000";
                }
            } elseif ($service === 'train') {
                $date_sql = $has_date_filter
                    ? ($email_type === 'cancellation'
                        ? " AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' "
                        : " AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' ")
                    : '';
                if ($email_type === 'booking') {
                    $query = "SELECT b.id, b.reference_no, IFNULL(a.corporate_name, '-') as corporate_name, IFNULL(a.corporate_name, '-') as client_name, b.booking_datetime as booking_date, b.auth_accept_time, b.status_auth_taxivaxi, IFNULL(ta.username, '-') as assigned_by_name, '-' as cancelled_by_name, IFNULL(b.assessment_code, '-') as assessment_code, IFNULL(NULLIF(b.coach_type_allocated, ''), IFNULL(NULLIF(b.coach_type_priority_1, ''), '-')) as tour_type_name, CASE WHEN b.pickup_datetime_taxivaxi IS NOT NULL THEN b.pickup_datetime_taxivaxi WHEN b.time_range IS NOT NULL AND b.time_range <> '' AND LOCATE('::', b.time_range) > 0 THEN SUBSTRING_INDEX(b.time_range, '::', -1) ELSE b.date_of_journey END as journey_datetime, IFNULL(NULLIF(b.from_city, ''), '-') as pickup_point, IFNULL(NULLIF(b.to_city, ''), '-') as drop_point, b.no_of_seats, IFNULL(u.user_name, '-') as spoc_name, IFNULL(u.user_contact, '-') as spoc_contact, IFNULL(NULLIF((SELECT GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') FROM people_train_bookings pb LEFT JOIN people p ON p.id = pb.people_id WHERE pb.booking_id = b.id), ''), '-') as passenger_details, b.booking_email, b.cancelled_email FROM train_bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id LEFT JOIN train_invoice ti ON ti.booking_id = b.id LEFT JOIN users u ON b.user_id = u.id WHERE b.is_assign = 1 AND (b.booking_email = '' OR b.booking_email IS NULL) AND b.admin_id != 76 AND b.admin_id != 1 $date_sql ORDER BY b.id DESC LIMIT 2000";
                } else {
                    $query = "SELECT b.id, b.reference_no, IFNULL(a.corporate_name, '-') as corporate_name, IFNULL(a.corporate_name, '-') as client_name, b.booking_datetime as booking_date, b.auth_accept_time, b.status_auth_taxivaxi, IFNULL(ta.username, '-') as assigned_by_name, IFNULL(tcr.cancelled_by_name, '-') as cancelled_by_name, IFNULL(b.assessment_code, '-') as assessment_code, IFNULL(NULLIF(b.coach_type_allocated, ''), IFNULL(NULLIF(b.coach_type_priority_1, ''), '-')) as tour_type_name, CASE WHEN b.pickup_datetime_taxivaxi IS NOT NULL THEN b.pickup_datetime_taxivaxi WHEN b.time_range IS NOT NULL AND b.time_range <> '' AND LOCATE('::', b.time_range) > 0 THEN SUBSTRING_INDEX(b.time_range, '::', -1) ELSE b.date_of_journey END as journey_datetime, IFNULL(NULLIF(b.from_city, ''), '-') as pickup_point, IFNULL(NULLIF(b.to_city, ''), '-') as drop_point, b.no_of_seats, IFNULL(u.user_name, '-') as spoc_name, IFNULL(u.user_contact, '-') as spoc_contact, IFNULL(NULLIF((SELECT GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') FROM people_train_bookings pb LEFT JOIN people p ON p.id = pb.people_id WHERE pb.booking_id = b.id), ''), '-') as passenger_details, b.booking_email, b.cancelled_email FROM train_bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id LEFT JOIN users u ON b.user_id = u.id LEFT JOIN (SELECT l.booking_id, IFNULL(ta2.username, '-') as cancelled_by_name FROM train_booking_reject_log l INNER JOIN (SELECT booking_id, MAX(id) as latest_id FROM train_booking_reject_log GROUP BY booking_id) lr ON lr.latest_id = l.id LEFT JOIN taxivaxi_admins ta2 ON ta2.id = l.taxivaxi_user_id) tcr ON tcr.booking_id = b.id WHERE b.is_assign = 1 AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL) AND b.admin_id != 76 $date_sql ORDER BY b.id DESC LIMIT 2000";
                }
            } elseif ($service === 'flight') {
                $date_sql = $has_date_filter
                    ? ($email_type === 'cancellation'
                        ? " AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' "
                        : " AND DATE(b.taxivaxi_assign_time) BETWEEN '$from_date' AND '$to_date' ")
                    : '';
                if ($email_type === 'booking') {
                    $query = "SELECT b.id, b.reference_no, IFNULL(a.corporate_name, '-') as client_name, b.booking_datetime as booking_date, IFNULL(ta.username, '-') as assigned_by_name, '-' as cancelled_by_name, b.trip_type, b.from_city, b.to_city, b.departure_date, b.return_date, b.usage_type, b.seat_type, b.flight_name, b.flight_number, b.no_of_seats, b.passenger_details, b.assessment_code, b.reason_of_booking, IFNULL(u.user_name, '-') as spoc_name, IFNULL(u.user_contact, '-') as spoc_contact, b.booking_email, b.cancelled_email FROM flight_bookings b LEFT JOIN `groups` g ON b.group_id = g.id LEFT JOIN admins a ON g.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON b.last_assigned_by = ta.id LEFT JOIN users u ON b.user_id = u.id WHERE b.is_assign = 1 AND (b.booking_email = '' OR b.booking_email IS NULL) $date_sql ORDER BY b.id DESC LIMIT 2000";
                } else {
                    $query = "SELECT b.id, b.reference_no, IFNULL(a.corporate_name, '-') as client_name, b.booking_datetime as booking_date, '-' as assigned_by_name, '-' as cancelled_by_name, b.trip_type, b.from_city, b.to_city, b.departure_date, b.return_date, b.usage_type, b.seat_type, b.flight_name, b.flight_number, b.no_of_seats, b.passenger_details, b.assessment_code, b.reason_of_booking, IFNULL(u.user_name, '-') as spoc_name, IFNULL(u.user_contact, '-') as spoc_contact, b.booking_email, b.cancelled_email FROM flight_bookings b LEFT JOIN admins a ON b.admin_id = a.id LEFT JOIN users u ON b.user_id = u.id WHERE (IFNULL(b.last_assigned_by, 0) = $auth_id) AND b.is_assign = 1 AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL) AND b.admin_id != 76 ORDER BY b.id DESC LIMIT 2000";
                }
            } elseif ($service === 'hotel') {
                $date_sql = $has_date_filter
                    ? " AND DATE(hb.arrival_datetime) BETWEEN '$from_date' AND '$to_date' "
                    : '';
                $hotel_select = "hb.id, hb.reference_no, IFNULL(a.corporate_name, '-') as client_name, hb.auth_accept_time as auth_accept_time, hb.auth_accept_time as booking_date, COALESCE(hb.booking_date, hb.auth_accept_time, hb.created, hb.arrival_datetime) as booking_datetime, IFNULL(ta.username, '-') as assign_by_name, IFNULL(NULLIF(hb.city, ''), IFNULL(c.name, '-')) as city, IFNULL(NULLIF(hb.nearby_location, ''), '-') as nearby_location, IFNULL(NULLIF(hb.assigned_hotel, ''), '-') as assigned_hotel, hb.tba_update_date, IFNULL(hb.is_tba_booking, '0') as is_tba_booking, IFNULL(hb.no_of_seats, '0') as no_of_seats, IFNULL(NULLIF(hb.ass_code, ''), '-') as ass_code, hb.arrival_datetime, hb.dep_datetime, IFNULL(hb.days, '0') as days, IFNULL(NULLIF(hb.room_occupancy, ''), '-') as room_occupancy, IFNULL(NULLIF(u.user_name, ''), '-') as spoc_name, IFNULL(NULLIF(u.user_contact, ''), '-') as spoc_contact, IFNULL(NULLIF((SELECT GROUP_CONCAT(DISTINCT tr_sub2.username ORDER BY tr_sub2.username SEPARATOR ', ') FROM taxivaxi_admins tr_sub2 WHERE u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub2.id, u.hotel_rm_ids) > 0), ''), '-') as spoc_rm, IFNULL(NULLIF((SELECT GROUP_CONCAT(DISTINCT CONCAT(p2.people_name, ' (', p2.people_contact, ')') ORDER BY p2.people_name SEPARATOR ', ') FROM people_hotel_bookings phb2 LEFT JOIN people p2 ON p2.id = phb2.people_id WHERE phb2.booking_id = hb.id), ''), '-') as passenger_details, hb.status_auth_taxivaxi, hb.hotel_assign_status, IFNULL(NULLIF(hb.assigned_room_type, ''), '-') as assigned_room_type, IFNULL(NULLIF(hb.portal_used, ''), '-') as portal_used, IFNULL(NULLIF(hcr.cancelled_by_name, ''), IFNULL(thc.username, '-')) as cancelled_by_name, hb.booking_email, hb.cancelled_email";
                if ($email_type === 'booking') {
                    $query = "SELECT $hotel_select FROM hotel_bookings hb INNER JOIN admins a ON hb.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON ta.id = IFNULL(NULLIF(hb.last_assigned_by, 0), hb.taxivaxi_user_id) LEFT JOIN users u ON hb.user_id = u.id LEFT JOIN cities c ON hb.city_id = c.id LEFT JOIN taxivaxi_admins thc ON thc.id = hb.last_rejected_by LEFT JOIN (SELECT l.booking_id, IFNULL(ta2.username, '-') as cancelled_by_name FROM hotel_booking_reject_log l INNER JOIN (SELECT booking_id, MAX(id) as latest_id FROM hotel_booking_reject_log GROUP BY booking_id) lr ON lr.latest_id = l.id LEFT JOIN taxivaxi_admins ta2 ON ta2.id = l.taxivaxi_user_id) hcr ON hcr.booking_id = hb.id WHERE (hb.booking_email = '' OR hb.booking_email IS NULL) AND hb.admin_id != 76 AND hb.is_assign = 1 AND ((a.has_auth_level_after_options = 1) OR (a.is_hotel_options_required_pre_approval = 1 AND hb.status_spoc = 1 AND hb.status_employee = 1 AND (hb.status_auth1 IN (0,1,4) OR hb.status_auth2 IN (0,1,4))) OR (hb.status_spoc = 1 AND hb.status_employee = 1 AND (hb.status_auth1 IN (1,4) OR hb.status_auth2 IN (1,4)))) $date_sql ORDER BY hb.id DESC";
                } else {
                    $query = "SELECT $hotel_select FROM hotel_bookings hb LEFT JOIN admins a ON hb.admin_id = a.id LEFT JOIN taxivaxi_admins ta ON ta.id = IFNULL(NULLIF(hb.last_assigned_by, 0), hb.taxivaxi_user_id) LEFT JOIN users u ON hb.user_id = u.id LEFT JOIN cities c ON hb.city_id = c.id LEFT JOIN taxivaxi_admins thc ON thc.id = hb.last_rejected_by LEFT JOIN (SELECT l.booking_id, IFNULL(ta2.username, '-') as cancelled_by_name FROM hotel_booking_reject_log l INNER JOIN (SELECT booking_id, MAX(id) as latest_id FROM hotel_booking_reject_log GROUP BY booking_id) lr ON lr.latest_id = l.id LEFT JOIN taxivaxi_admins ta2 ON ta2.id = l.taxivaxi_user_id) hcr ON hcr.booking_id = hb.id WHERE hb.status_auth_taxivaxi = 2 AND (hb.cancelled_email = '' OR hb.cancelled_email IS NULL) AND hb.admin_id != 76 $date_sql ORDER BY hb.id DESC";
                }
            }

            $bookings = array();
            if (!empty($query)) {
                $sql = mysqli_query($this->db, $query);
                if ($sql) {
                    while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                        $bookings[] = $row;
                    }
                }
            }

            // Taxi list enrichment in batch (for only fetched IDs) to avoid
            // expensive full-table aggregation in main query.
            if ($service === 'taxi' && !empty($bookings)) {
                $bookingIds = array();
                foreach ($bookings as $bRow) {
                    $bookingIds[] = (int)($bRow['id'] ?? 0);
                }
                $bookingIds = array_values(array_unique(array_filter($bookingIds)));
                if (!empty($bookingIds)) {
                    $idCsv = implode(',', $bookingIds);

                    $spocMap = array();
                    $sqlSpoc = mysqli_query($this->db, "SELECT ub.booking_id, IFNULL(NULLIF(u.user_name, ''), '-') as spoc_name, IFNULL(NULLIF(u.user_contact, ''), '-') as spoc_contact FROM user_bookings ub INNER JOIN (SELECT booking_id, MAX(id) AS max_id FROM user_bookings WHERE booking_id IN ($idCsv) GROUP BY booking_id) t ON t.booking_id = ub.booking_id AND t.max_id = ub.id LEFT JOIN users u ON u.id = ub.user_id");
                    if ($sqlSpoc) {
                        while ($rSpoc = mysqli_fetch_array($sqlSpoc, MYSQLI_ASSOC)) {
                            $spocMap[(int)$rSpoc['booking_id']] = array(
                                'spoc_name' => $rSpoc['spoc_name'],
                                'spoc_contact' => $rSpoc['spoc_contact']
                            );
                        }
                    }

                    $passengerMap = array();
                    $sqlPax = mysqli_query($this->db, "SELECT pb.booking_id, GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details FROM people_bookings pb LEFT JOIN people p ON p.id = pb.people_id WHERE pb.booking_id IN ($idCsv) GROUP BY pb.booking_id");
                    if ($sqlPax) {
                        while ($rPax = mysqli_fetch_array($sqlPax, MYSQLI_ASSOC)) {
                            $passengerMap[(int)$rPax['booking_id']] = !empty($rPax['passenger_details']) ? $rPax['passenger_details'] : '-';
                        }
                    }

                    foreach ($bookings as &$bRef) {
                        $bid = (int)($bRef['id'] ?? 0);
                        if (isset($spocMap[$bid])) {
                            $bRef['spoc_name'] = $spocMap[$bid]['spoc_name'];
                            $bRef['spoc_contact'] = $spocMap[$bid]['spoc_contact'];
                        }
                        if (isset($passengerMap[$bid])) {
                            $bRef['passenger_details'] = $passengerMap[$bid];
                        }
                    }
                    unset($bRef);
                }
            }

            
            $result = array(
                'access_token' => $token_id,
                'service' => $service,
                'email_type' => $email_type,
                'from_date' => $from_date,
                'to_date' => $to_date,
                'total_count' => count($bookings),
                'bookings' => $bookings
            );
            $success = array('success' => "1", 'error' => "", 'response' => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getOperationAgentBusTrainAssignedCount() {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $from_date = date('Y-m-01');
            $to_date = date('Y-m-d');
            $fromEsc = mysqli_real_escape_string($this->db, $from_date);
            $toEsc = mysqli_real_escape_string($this->db, $to_date);

            $query = "
                SELECT
                    assigned_by_id,
                    assigned_by_name,
                    SUM(bus_assigned_count) AS bus_assigned_count,
                    SUM(train_assigned_count) AS train_assigned_count,
                    (SUM(bus_assigned_count) + SUM(train_assigned_count)) AS total_assigned_count
                FROM (
                    SELECT
                        b.last_assign_by AS assigned_by_id,
                        IFNULL(NULLIF(ta.username, ''), CONCAT('User #', b.last_assign_by)) AS assigned_by_name,
                        COUNT(*) AS bus_assigned_count,
                        0 AS train_assigned_count
                    FROM bus_bookings b
                    LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assign_by
                    WHERE b.is_assign = 1
                      AND IFNULL(b.last_assign_by, 0) > 0
                      AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'
                    GROUP BY b.last_assign_by, assigned_by_name

                    UNION ALL

                    SELECT
                        b.last_assign_by AS assigned_by_id,
                        IFNULL(NULLIF(ta.username, ''), CONCAT('User #', b.last_assign_by)) AS assigned_by_name,
                        0 AS bus_assigned_count,
                        COUNT(*) AS train_assigned_count
                    FROM train_bookings b
                    LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assign_by
                    WHERE b.is_assign = 1
                      AND IFNULL(b.last_assign_by, 0) > 0
                      AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'
                    GROUP BY b.last_assign_by, assigned_by_name
                ) assigned_counts
                GROUP BY assigned_by_id, assigned_by_name
                HAVING total_assigned_count > 0
                ORDER BY total_assigned_count DESC, assigned_by_name ASC
            ";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
                return;
            }

            $result = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = array(
                    'assigned_by_id' => (int)($row['assigned_by_id'] ?? 0),
                    'assigned_by_name' => $row['assigned_by_name'] ?? 'NA',
                    'bus_assigned_count' => (int)($row['bus_assigned_count'] ?? 0),
                    'train_assigned_count' => (int)($row['train_assigned_count'] ?? 0),
                    'total_assigned_count' => (int)($row['total_assigned_count'] ?? 0),
                );
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'access_token' => $token_id,
                    'from_date' => $from_date,
                    'to_date' => $to_date,
                    'assigned_counts' => $result
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getOperationAgentServiceProductivitySummary() {
        $token_id = $this->_request['access_token'];

        try {
            $from_date = (!empty($this->_request['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->_request['from_date']))
                ? $this->_request['from_date']
                : date('Y-m-01');
            $to_date = (!empty($this->_request['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->_request['to_date']))
                ? $this->_request['to_date']
                : date('Y-m-d');
            if ($from_date > $to_date) {
                $tmp = $from_date;
                $from_date = $to_date;
                $to_date = $tmp;
            }

            $fromEsc = mysqli_real_escape_string($this->db, $from_date);
            $toEsc = mysqli_real_escape_string($this->db, $to_date);
            $workingDays = 26;

            $countSql = function ($query) {
                $sql = mysqli_query($this->db, $query);
                if (!$sql) {
                    throw new Exception(mysqli_error($this->db));
                }
                $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                return (int)($row['cnt'] ?? 0);
            };

            $busCount = $countSql("SELECT COUNT(*) AS cnt FROM bus_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $trainCount = $countSql("SELECT COUNT(*) AS cnt FROM train_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $flightCount = $countSql("SELECT COUNT(*) AS cnt FROM flight_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $hotelTcsCount = $countSql("SELECT COUNT(*) AS cnt FROM hotel_bookings b WHERE b.is_assign = 1 AND b.admin_id = 1 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $hotelNonTcsCount = $countSql("SELECT COUNT(*) AS cnt FROM hotel_bookings b WHERE b.is_assign = 1 AND b.admin_id != 1 AND b.admin_id != 76 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $taxiCount = $countSql("SELECT COUNT(*) AS cnt FROM bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND DATE(b.assign_date) BETWEEN '$fromEsc' AND '$toEsc'");

             $busTrainRmCount = $countSql("
                SELECT COUNT(DISTINCT assigned_by_id) AS cnt
                FROM (
                    SELECT b.last_assign_by AS assigned_by_id
                    FROM bus_bookings b
                    WHERE b.is_assign = 1
                      AND b.admin_id != 76
                      AND IFNULL(b.last_assign_by,0) > 0
                      AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'
                    UNION
                    SELECT b.last_assign_by AS assigned_by_id
                    FROM train_bookings b
                    WHERE b.is_assign = 1
                      AND b.admin_id != 76
                      AND IFNULL(b.last_assign_by,0) > 0
                      AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'
                ) assigned_users
            ");
            $flightRmCount = $countSql("SELECT COUNT(DISTINCT b.last_assigned_by) AS cnt FROM flight_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND IFNULL(b.last_assigned_by,0) > 0 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $hotelTcsRmCount = $countSql("SELECT COUNT(DISTINCT IFNULL(NULLIF(b.last_assigned_by,0), b.taxivaxi_user_id)) AS cnt FROM hotel_bookings b WHERE b.is_assign = 1 AND b.admin_id = 1 AND IFNULL(IFNULL(NULLIF(b.last_assigned_by,0), b.taxivaxi_user_id),0) > 0 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $hotelNonTcsRmCount = $countSql("SELECT COUNT(DISTINCT IFNULL(NULLIF(b.last_assigned_by,0), b.taxivaxi_user_id)) AS cnt FROM hotel_bookings b WHERE b.is_assign = 1 AND b.admin_id != 1 AND b.admin_id != 76 AND IFNULL(IFNULL(NULLIF(b.last_assigned_by,0), b.taxivaxi_user_id),0) > 0 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $taxiRmCount = $countSql("SELECT COUNT(DISTINCT IFNULL(NULLIF(b.last_assigned_by,0), b.assigned_by)) AS cnt FROM bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND IFNULL(IFNULL(NULLIF(b.last_assigned_by,0), b.assigned_by),0) > 0 AND DATE(b.assign_date) BETWEEN '$fromEsc' AND '$toEsc'");

            $rowsConfig = array(
                array('service_type' => 'Bus / Train', 'rm_count' => $busTrainRmCount, 'total_bookings' => ($busCount + $trainCount)),
                array('service_type' => 'Flight', 'rm_count' => $flightRmCount, 'total_bookings' => $flightCount),
                array('service_type' => 'Hotel TCS', 'rm_count' => $hotelTcsRmCount, 'total_bookings' => $hotelTcsCount),
                array('service_type' => 'Hotel Non TCS Upto 3 Star', 'rm_count' => $hotelNonTcsRmCount, 'total_bookings' => $hotelNonTcsCount),
                array('service_type' => 'Taxi', 'rm_count' => $taxiRmCount, 'total_bookings' => $taxiCount),
            );

            $result = array();
            foreach ($rowsConfig as $row) {
                $rmCount = (float)$row['rm_count'];
                $totalBookings = (int)$row['total_bookings'];
                $result[] = array(
                    'service_type' => $row['service_type'],
                    'rm_count' => $rmCount,
                    'total_bookings' => $totalBookings,
                    'per_person_per_day' => ($rmCount > 0 && $workingDays > 0) ? number_format(($totalBookings / $rmCount / $workingDays), 2, '.', '') : '0.00',
                );
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'access_token' => $token_id,
                    'from_date' => $from_date,
                    'to_date' => $to_date,
                    'month_label' => date('F', strtotime($from_date)),
                    'working_days' => $workingDays,
                    'summary' => $result
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
        private function getClientwiseOutstandingBillAmount() {
        $token_id = $this->_request['access_token'];
        // $this->checkTaxivaxiAdmin($token_id);

        try {
            $query = "
                SELECT
                    GROUP_CONCAT(DISTINCT bo.id ORDER BY bo.id SEPARATOR ',') AS bill_ids,
                    bo.admin_id,
                    IFNULL(NULLIF(a.corporate_name, ''), CONCAT('Client #', bo.admin_id)) AS client_name,
                    IFNULL(NULLIF(be.entity_name, ''), 'NA') AS billing_entity_name,
                    SUM(IFNULL(bo.payment_amount_received, 0)) AS payment_amount_received,
                    SUM(IFNULL(bo.bill_amount, 0)) AS total_billed_amount,
                    SUM(IFNULL(bo.bill_amount, 0)) AS outstanding_amount
                FROM bills_offline bo
                LEFT JOIN admins a ON a.id = bo.admin_id
                LEFT JOIN billing_entities be ON be.id = bo.billing_entity_id
                WHERE bo.status = 2
                GROUP BY bo.admin_id, client_name, bo.billing_entity_id, billing_entity_name
                HAVING outstanding_amount > 0
                ORDER BY outstanding_amount DESC, client_name ASC, billing_entity_name ASC
            ";
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
                return;
            }

            $rows = array();
            $overallTotalBilledAmount = 0;
            $overallTotalReceived = 0;
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $paymentAmountReceived = round((float)($row['payment_amount_received'] ?? 0), 2);
                $taxiAmount = 0;
                $busAmount = 0;
                $trainAmount = 0;
                $flightAmount = 0;
                $hotelAmount = 0;
                $totalBilledAmount = round((float)($row['total_billed_amount'] ?? 0), 2);
                $outstandingAmount = round((float)($row['outstanding_amount'] ?? 0), 2);
                $overallTotalBilledAmount = round($overallTotalBilledAmount + $totalBilledAmount, 2);
                $overallTotalReceived = round($overallTotalReceived + $paymentAmountReceived, 2);

                $rows[] = array(
                    'bill_ids' => $row['bill_ids'] ?? '',
                    'admin_id' => (int)($row['admin_id'] ?? 0),
                    'client_name' => $row['client_name'] ?? 'NA',
                    'billing_entity_name' => $row['billing_entity_name'] ?? 'NA',
                    'payment_amount_received' => number_format($paymentAmountReceived, 2, '.', ''),
                    'outstanding_amount' => number_format($outstandingAmount, 2, '.', ''),
                    'taxi_amount' => number_format($taxiAmount, 2, '.', ''),
                    'bus_amount' => number_format($busAmount, 2, '.', ''),
                    'train_amount' => number_format($trainAmount, 2, '.', ''),
                    'flight_amount' => number_format($flightAmount, 2, '.', ''),
                    'hotel_amount' => number_format($hotelAmount, 2, '.', ''),
                    'total_billed_amount' => number_format($totalBilledAmount, 2, '.', ''),
                );
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'access_token' => $token_id,
                    'total_billed_amount' => number_format($overallTotalBilledAmount, 2, '.', ''),
                    'total_received' => number_format($overallTotalReceived, 2, '.', ''),
                    'rows' => $rows,
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllRMs() {
        $token_id   = $this->_request['access_token'];
        // if ($this->_request['user_type'] == 'Taxivaxi') {
        //     $auth_id = $this->checkTaxivaxiAdmin($token_id);
        // } 
        // elseif($this->_request['user_type'] == 'employee')
        // {
        //     $auth_id = $this->checkPeople($token_id);
        // }
        // elseif($this->_request['user_type'] == 'spoc')
        // {
        //     $auth_id = $this->checkEmployee($token_id);
        // }
        // elseif($this->_request['user_type'] == 'approver1'){
        //     $auth_id = $this->checkAuthone($token_id);
        // }
        // elseif($this->_request['user_type'] == 'approver2'){
        //     $auth_id = $this->checkAuthtwo($token_id);
        // }else{
        //     $admin = $this->checkAdmin($token_id);
        //     $auth_id = $admin['admin_id'];
        // }
        // $admin_id   = $this->_request['admin_id'];

        try {
            
    
            $result = [
                "status" => true,
                "message" => "Support categories fetched successfully",
                "data" => [
                    [
                        "title" => "Taxi",
                        "color" => "#FFC107",
                        "icon" => "local_taxi",
                        "supportPeople" => [
                            [
                                "name" => "Vinod Singh",
                                "email" => "vinod.singh@taxivaxi.com",
                                "phone" => "+919560073077"
                            ]
                        ]
                    ],
                    [
                        "title" => "Hotel",
                        "color" => "#2196F3",
                        "icon" => "hotel",
                        "supportPeople" => [
                            [
                                "name" => "Pawan Kumar",
                                "email" => "pawan.kumar@cotrav.co",
                                "phone" => "+917979033267"
                            ],
                            [
                                "name" => "Shivam Mavi",
                                "email" => "shivam.mavi@cotrav.co",
                                "phone" => "+9177302089097"
                            ]
                        ]
                    ],
                    [
                        "title" => "Train",
                        "color" => "#4CAF50",
                        "icon" => "train",
                        "supportPeople" => [
                            [
                                "name" => "Jana Shinde",
                                "email" => "jana.shinde@taxivaxi.in",
                                "phone" => "+918788490327"
                            ],
                            [
                                "name" => "Ritika Dhamija",
                                "email" => "ritika.dhamija@cotrav.co",
                                "phone" => "+919625257041"
                            ]
                        ]
                    ],
                    [
                        "title" => "Bus",
                        "color" => "#FF9800",
                        "icon" => "directions_bus",
                        "supportPeople" => [
                            [
                                "name" => "Jana Shinde",
                                "email" => "jana.shinde@taxivaxi.in",
                                "phone" => "+918788490327"
                            ],
                            [
                                "name" => "Ritika Dhamija",
                                "email" => "ritika.dhamija@cotrav.co",
                                "phone" => "+919625257041"
                            ]
                        ]
                    ],
                    [
                        "title" => "Flight",
                        "color" => "#9C27B0",
                        "icon" => "flight",
                        "supportPeople" => [
                            [
                                "name" => "Akhilesh Kumar",
                                "email" => "akhilesh.kumar@cotrav.co",
                                "phone" => "+918750940991"
                            ],
                            [
                                "name" => "Naved Ahmad",
                                "email" => "naved.ahmad@cotrav.co",
                                "phone" => "+918010412355"
                            ]
                        ]
                    ]
                ]
            ];
           
    
            if (!empty($result)) {
                $success = [
                    'success' => "1",'error'   => "",
                    'response'=> [
                        'access_token' => $token_id,
                        'rms'       => $result
                    ]
                ];
                $this->response($this->json($success), 200);
            } else {
                $response = ['success' => "0",'error'   => "No Result Found"];
                $this->response($this->json($response), 200);
            }
    
        } catch (Exception $e) {
            $response = [
                'success' => "0",
                'error'   => $e->getMessage()
            ];
            $this->response($this->json($response), 500);
        }
    }
    
    private function getOperationAgentManagerDashboard() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $include_email_pending_details = (!empty($this->_request['include_email_pending_details']) && $this->_request['include_email_pending_details'] == '1');

        try {
            if (!$this->isOperationAgentManager($auth_id)) {
                $response = array(
                    'success' => "0",
                    'error' => "HOD dashboard is not available for this user."
                );
                $this->response($this->json($response), 200);
                return;
            }

            if (!empty($this->_request['check_only']) && (string)$this->_request['check_only'] === '1') {
                $result = array('access_token' => $token_id, 'is_hod_dashboard' => 1, 'is_manager_dashboard' => 1);
                $success = array('success' => "1", 'error' => "", 'response' => $result);
                $this->response($this->json($success), 200);
                return;
            }

            $from_date = !empty($this->_request['from_date']) ? $this->_request['from_date'] : date('Y-m-01');
            $to_date = !empty($this->_request['to_date']) ? $this->_request['to_date'] : date('Y-m-d');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
                $from_date = date('Y-m-01');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                $to_date = date('Y-m-d');
            }

            $dashboard = $this->getOperationAgentManagerDashboardFromProcedure($auth_id, $from_date, $to_date, $include_email_pending_details);
            if (!is_array($dashboard)) {
                $response = array(
                    'success' => "0",
                    'error' => "HOD dashboard procedure not available. Please create/update getOperationAgentDashboardSuperAdmin(from_date, to_date)."
                );
                $this->response($this->json($response), 200);
                return;
            }

            $result = array('access_token' => $token_id, 'dashboard' => $dashboard);
            if (!empty($dashboard['email_pending']) && is_array($dashboard['email_pending'])) {
                $result['email_pending'] = $dashboard['email_pending'];
            }
            if (!empty($dashboard['email_pending_details']) && is_array($dashboard['email_pending_details'])) {
                $result['email_pending_details'] = $dashboard['email_pending_details'];
            }
            $success = array('success' => "1", 'error' => "", 'response' => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getOperationAgentManagerDashboardFromProcedure($auth_id, $from_date, $to_date, $include_email_pending_details = false) {
        $auth_id = (int)$auth_id;
        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? $from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? $to_date : date('Y-m-d');
        $hodServices = $this->getOperationAgentHodServices($auth_id);
        if (empty($hodServices)) {
            return null;
        }

        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $procSql = "CALL getOperationAgentDashboardSuperAdmin('$fromEsc', '$toEsc')";
        $procResult = @mysqli_query($this->db, $procSql);
        if (!$procResult) {
            return null;
        }

        $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
        mysqli_free_result($procResult);
        while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
            if ($extra = mysqli_store_result($this->db)) {
                mysqli_free_result($extra);
            }
        }

        if (!empty($row['dashboard_json'])) {
            $decoded = json_decode($row['dashboard_json'], true);
            if (is_array($decoded)) {
                $this->filterOperationAgentDashboardForHod($decoded, $hodServices);
                $this->enrichOperationAgentDashboardAssignedComments($decoded);
                if ($include_email_pending_details) {
                    $emailPendingPayload = $this->getOperationAgentEmailPendingFromProcedure($auth_id, 1, $from_date, $to_date, true);
                    if (!is_array($emailPendingPayload) || !empty($emailPendingPayload['error']) || $this->isOperationAgentEmailPendingTotalZero($emailPendingPayload)) {
                        $emailPendingPayload = $this->getOperationAgentHodEmailPendingDirect($hodServices, $from_date, $to_date, 1);
                    }
                    if (is_array($emailPendingPayload)) {
                        if (!empty($emailPendingPayload['email_pending']) && is_array($emailPendingPayload['email_pending'])) {
                            $decoded['email_pending'] = $this->filterOperationAgentEmailPendingForHod($emailPendingPayload['email_pending'], $hodServices);
                        }
                        if (!empty($emailPendingPayload['email_pending_details']) && is_array($emailPendingPayload['email_pending_details'])) {
                            $decoded['email_pending_details'] = $this->filterOperationAgentEmailPendingForHod($emailPendingPayload['email_pending_details'], $hodServices);
                        }
                    }
                }
                return $decoded;
            }
        }
        return null;
    }
    
    private function isOperationAgentManager($auth_id) {
        return !empty($this->getOperationAgentHodServices($auth_id));
    }

    private function getOperationAgentHodServices($auth_id) {
        $auth_id = (int)$auth_id;
        if ($auth_id <= 0) {
            return array();
        }
        // Temporary rollout: enable HOD dashboard only for this Taxivaxi admin.
        if ($auth_id !== 103) {
            return array();
        }
        $sql = "SELECT
                    IFNULL(is_taxi_hod,0) AS is_taxi_hod,
                    IFNULL(is_bus_hod,0) AS is_bus_hod,
                    IFNULL(is_train_hod,0) AS is_train_hod,
                    IFNULL(is_hotel_hod,0) AS is_hotel_hod,
                    IFNULL(is_flight_hod,0) AS is_flight_hod
                FROM taxivaxi_admins
                WHERE id = '$auth_id'
                LIMIT 1";
        $query = mysqli_query($this->db, $sql);
        if ($query) {
            $row = mysqli_fetch_assoc($query);
            mysqli_free_result($query);
            if (!$row) {
                return array();
            }
            $services = array();
            if (!empty($row['is_taxi_hod'])) {
                $services['taxi'] = true;
            }
            if (!empty($row['is_bus_hod'])) {
                $services['bus'] = true;
            }
            if (!empty($row['is_train_hod'])) {
                $services['train'] = true;
            }
            if (!empty($row['is_hotel_hod'])) {
                $services['hotel'] = true;
            }
            if (!empty($row['is_flight_hod'])) {
                $services['flight'] = true;
            }
            return $services;
        }
        return array();
    }
    
    private function filterOperationAgentDashboardForHod(&$dashboard, $hodServices) {
        $serviceKeys = array('taxi', 'bus', 'train', 'flight', 'hotel');
        foreach ($serviceKeys as $serviceKey) {
            if (!empty($hodServices[$serviceKey])) {
                continue;
            }
            if (!isset($dashboard[$serviceKey]) || !is_array($dashboard[$serviceKey])) {
                $dashboard[$serviceKey] = array();
            }
            $dashboard[$serviceKey]['count'] = 0;
            $dashboard[$serviceKey]['assigned_today'] = 0;
            $dashboard[$serviceKey]['assigned_month'] = 0;
            $dashboard[$serviceKey]['client_assigned'] = array();
            $dashboard[$serviceKey]['loss_bookings'] = 0;
            $dashboard[$serviceKey]['loss_amount'] = 0;
            $dashboard[$serviceKey]['total_loss'] = 0;
            $dashboard[$serviceKey]['total_profit'] = 0;
            $dashboard[$serviceKey]['missing_user_mobile_email'] = 0;
            $dashboard[$serviceKey]['missing_passport_pan'] = 0;
        }

        $dashboard['service_client_pending'] = $this->filterOperationAgentRowsByHodServices(
            isset($dashboard['service_client_pending']) && is_array($dashboard['service_client_pending']) ? $dashboard['service_client_pending'] : array(),
            $hodServices
        );
        $dashboard['service_assigned_by_summary'] = $this->filterOperationAgentRowsByHodServices(
            isset($dashboard['service_assigned_by_summary']) && is_array($dashboard['service_assigned_by_summary']) ? $dashboard['service_assigned_by_summary'] : array(),
            $hodServices
        );

        $totalPending = 0;
        $totalAssignedToday = 0;
        foreach ($serviceKeys as $serviceKey) {
            if (empty($hodServices[$serviceKey])) {
                continue;
            }
            $totalPending += (int)($dashboard[$serviceKey]['count'] ?? 0);
            $totalAssignedToday += (int)($dashboard[$serviceKey]['assigned_today'] ?? 0);
        }
        $dashboard['summary'] = array(
            'total_pending' => $totalPending,
            'total_assigned_today' => $totalAssignedToday
        );
        $dashboard['hod_services'] = array_keys($hodServices);
    }
    
    private function getOperationAgentManagerBusTrainAssignedCount() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            if (!$this->isOperationAgentManager($auth_id)) {
                $response = array('success' => "0", 'error' => "Manager dashboard is not available for this user.");
                $this->response($this->json($response), 200);
                return;
            }

            $from_date = (!empty($this->_request['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->_request['from_date']))
                ? $this->_request['from_date']
                : date('Y-m-01');
            $to_date = (!empty($this->_request['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->_request['to_date']))
                ? $this->_request['to_date']
                : date('Y-m-d');
            if ($from_date > $to_date) {
                $tmp = $from_date;
                $from_date = $to_date;
                $to_date = $tmp;
            }

            $rows = $this->getOperationAgentManagerBusTrainAssignedCountFromProcedure($auth_id, $from_date, $to_date);
            if (!is_array($rows)) {
                $response = array('success' => "0", 'error' => "Manager bus/train assigned count procedure not available. Please create getOperationAgentDashboardManagerBusTrainAssignedCount(auth_id, from_date, to_date).");
                $this->response($this->json($response), 200);
                return;
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'access_token' => $token_id,
                    'from_date' => $from_date,
                    'to_date' => $to_date,
                    'assigned_counts' => $rows
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getOperationAgentManagerServiceDetailedAnalytics() {
        $this->_request['manager_dashboard'] = '1';
        $this->_request['include_all_agents'] = '0';
        $this->getOperationAgentServiceDetailedAnalytics();
    }

    private function filterOperationAgentRowsByHodServices($rows, $hodServices) {
        $filtered = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $serviceKey = strtolower(trim((string)($row['service'] ?? $row['service_type'] ?? $row['service_name'] ?? $row['booking_service'] ?? '')));
            if ($serviceKey === 'cab') {
                $serviceKey = 'taxi';
            }
            if ($serviceKey === 'bus / train' || $serviceKey === 'bus/train') {
                if (!empty($hodServices['bus']) || !empty($hodServices['train'])) {
                    $filtered[] = $row;
                }
                continue;
            }
            if ($serviceKey !== '' && !empty($hodServices[$serviceKey])) {
                $filtered[] = $row;
            }
        }
        return $filtered;
    }

    private function filterOperationAgentEmailPendingForHod($emailPending, $hodServices) {
        if (!is_array($emailPending) || !is_array($hodServices)) {
            return array();
        }

        $filtered = array();
        foreach (array('taxi', 'bus', 'train', 'flight', 'hotel') as $serviceKey) {
            if (!empty($hodServices[$serviceKey]) && array_key_exists($serviceKey, $emailPending)) {
                $filtered[$serviceKey] = $emailPending[$serviceKey];
            }
        }
        return $filtered;
    }
    
    private function getOperationAgentHodBusTrainAssignedCountRows($hodServices, $from_date, $to_date) {
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $parts = array();

        if (!empty($hodServices['bus'])) {
            $parts[] = "
                SELECT
                    b.last_assign_by AS assigned_by_id,
                    IFNULL(NULLIF(ta.username, ''), CONCAT('User #', b.last_assign_by)) AS assigned_by_name,
                    COUNT(*) AS bus_assigned_count,
                    0 AS train_assigned_count
                FROM bus_bookings b
                LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assign_by
                WHERE b.is_assign = 1
                  AND IFNULL(b.last_assign_by, 0) > 0
                  AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'
                GROUP BY b.last_assign_by, assigned_by_name
            ";
        }

        if (!empty($hodServices['train'])) {
            $parts[] = "
                SELECT
                    b.last_assign_by AS assigned_by_id,
                    IFNULL(NULLIF(ta.username, ''), CONCAT('User #', b.last_assign_by)) AS assigned_by_name,
                    0 AS bus_assigned_count,
                    COUNT(*) AS train_assigned_count
                FROM train_bookings b
                LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assign_by
                WHERE b.is_assign = 1
                  AND IFNULL(b.last_assign_by, 0) > 0
                  AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'
                GROUP BY b.last_assign_by, assigned_by_name
            ";
        }

        if (empty($parts)) {
            return array();
        }

        $query = "
            SELECT
                assigned_by_id,
                assigned_by_name,
                SUM(bus_assigned_count) AS bus_assigned_count,
                SUM(train_assigned_count) AS train_assigned_count,
                (SUM(bus_assigned_count) + SUM(train_assigned_count)) AS total_assigned_count
            FROM (" . implode(" UNION ALL ", $parts) . ") assigned_counts
            GROUP BY assigned_by_id, assigned_by_name
            HAVING total_assigned_count > 0
            ORDER BY total_assigned_count DESC, assigned_by_name ASC
        ";
        $sql = mysqli_query($this->db, $query);
        if (!$sql) {
            throw new Exception(mysqli_error($this->db));
        }

        $rows = array();
        while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rows[] = array(
                'assigned_by_id' => (int)($row['assigned_by_id'] ?? 0),
                'assigned_by_name' => $row['assigned_by_name'] ?? 'NA',
                'bus_assigned_count' => (int)($row['bus_assigned_count'] ?? 0),
                'train_assigned_count' => (int)($row['train_assigned_count'] ?? 0),
                'total_assigned_count' => (int)($row['total_assigned_count'] ?? 0),
            );
        }
        mysqli_free_result($sql);
        return $rows;
    }

        private function getOperationAgentHodServiceProductivitySummaryRows($hodServices, $from_date, $to_date) {
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $workingDays = 26;
        $rowsConfig = array();

        $db = $this->db;
        $countSql = function ($query) use ($db) {
            $sql = mysqli_query($db, $query);
            if (!$sql) {
                return 0;
            }
            $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            mysqli_free_result($sql);
            return (int)($row['cnt'] ?? 0);
        };

        if (!empty($hodServices['taxi'])) {
            $taxiCount = $countSql("SELECT COUNT(*) AS cnt FROM bookings b WHERE b.is_assign = 1 AND b.last_assigned_by > 0 AND b.admin_id != 76 AND DATE(b.assign_date) BETWEEN '$fromEsc' AND '$toEsc'");
            $rowsConfig[] = array('service_type' => 'Taxi', 'rm_count' => 6, 'total_bookings' => $taxiCount);
        }

        if (!empty($hodServices['bus']) || !empty($hodServices['train'])) {
            $busCount = !empty($hodServices['bus'])
                ? $countSql("SELECT COUNT(*) AS cnt FROM bus_bookings b WHERE b.is_assign = 1 AND b.last_assign_by > 0 AND b.admin_id != 76 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'")
                : 0;
            $trainCount = !empty($hodServices['train'])
                ? $countSql("SELECT COUNT(*) AS cnt FROM train_bookings b WHERE b.is_assign = 1 AND b.last_assign_by > 0 AND b.admin_id != 76 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'")
                : 0;
            $rowsConfig[] = array('service_type' => 'Bus / Train', 'rm_count' => 4, 'total_bookings' => ($busCount + $trainCount));
        }

        if (!empty($hodServices['flight'])) {
            $flightCount = $countSql("SELECT COUNT(*) AS cnt FROM flight_bookings b WHERE b.is_assign = 1 AND b.last_assigned_by > 0 AND b.admin_id != 76 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $rowsConfig[] = array('service_type' => 'Flight', 'rm_count' => 8, 'total_bookings' => $flightCount);
        }

        if (!empty($hodServices['hotel'])) {
            $hotelTcsCount = $countSql("SELECT COUNT(*) AS cnt FROM hotel_bookings b WHERE b.is_assign = 1 AND b.last_assigned_by > 0 AND b.admin_id = 1 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $hotelNonTcsCount = $countSql("SELECT COUNT(*) AS cnt FROM hotel_bookings b WHERE b.is_assign = 1 AND b.last_assigned_by > 0 AND b.admin_id != 1 AND b.admin_id != 76 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc'");
            $rowsConfig[] = array('service_type' => 'Hotel TCS', 'rm_count' => 4, 'total_bookings' => $hotelTcsCount);
            $rowsConfig[] = array('service_type' => 'Hotel Non TCS', 'rm_count' => 4, 'total_bookings' => $hotelNonTcsCount);
        }

        $rows = array();
        foreach ($rowsConfig as $row) {
            $rmCount = (float)$row['rm_count'];
            $totalBookings = (int)$row['total_bookings'];
            $rows[] = array(
                'service_type' => $row['service_type'],
                'rm_count' => $rmCount,
                'total_bookings' => $totalBookings,
                'per_person_per_day' => ($rmCount > 0 && $workingDays > 0) ? number_format(($totalBookings / $rmCount / $workingDays), 2, '.', '') : '0.00',
            );
        }
        return $rows;
    }
    
    private function getOperationAgentHodEmailPendingDirect($hodServices, $from_date = '', $to_date = '', $include_email_pending_details = 0) {
        if (empty($hodServices) || !is_array($hodServices)) {
            return null;
        }

        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? (string)$from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? (string)$to_date : date('Y-m-d');
        if ($from_date > $to_date) {
            $tmp = $from_date;
            $from_date = $to_date;
            $to_date = $tmp;
        }

        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $db = $this->db;
        $countSql = function($query) use ($db) {
            if (!$db) {
                return 0;
            }
            $sql = mysqli_query($db, $query);
            if (!$sql) {
                return 0;
            }
            $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            mysqli_free_result($sql);
            return (int)($row['cnt'] ?? 0);
        };

        $emailPending = array(
            'taxi' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
            'bus' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
            'train' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
            'flight' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
            'hotel' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
        );

        if (!empty($hodServices['hotel'])) {
            $emailPending['hotel']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM hotel_bookings hb INNER JOIN admins a ON hb.admin_id = a.id WHERE (hb.booking_email = '' OR hb.booking_email IS NULL) AND hb.admin_id != 76 AND hb.is_assign = 1 AND hb.admin_id != 1 AND DATE(hb.arrival_datetime) BETWEEN '$fromEsc' AND '$toEsc'");
            $emailPending['hotel']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM hotel_bookings hb WHERE hb.status_auth_taxivaxi = 2 AND (hb.cancelled_email = '' OR hb.cancelled_email IS NULL) AND hb.admin_id != 76 AND DATE(hb.arrival_datetime) BETWEEN '$fromEsc' AND '$toEsc'");
        }
        if (!empty($hodServices['taxi'])) {
            $emailPending['taxi']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM bookings b WHERE b.is_assign = 1 AND DATE(b.assign_date) BETWEEN '$fromEsc' AND '$toEsc' AND (b.booking_email = '' OR b.booking_email IS NULL) AND b.admin_id != 76 AND b.admin_id != 1");
            $emailPending['taxi']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM bookings b WHERE b.is_assign = 1 AND DATE(b.assign_date) BETWEEN '$fromEsc' AND '$toEsc' AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL) AND b.admin_id != 76");
        }
        if (!empty($hodServices['bus'])) {
            $emailPending['bus']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM bus_bookings b LEFT JOIN bus_invoice bi ON bi.booking_id = b.id WHERE b.is_assign = 1 AND DATE(COALESCE(b.taxivaxi_assign_time, b.last_assign_time)) BETWEEN '$fromEsc' AND '$toEsc' AND (b.booking_email = '' OR b.booking_email IS NULL) AND b.admin_id != 76 AND b.admin_id != 1");
            $emailPending['bus']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM bus_bookings b WHERE DATE(COALESCE(b.taxivaxi_assign_time, b.last_assign_time)) BETWEEN '$fromEsc' AND '$toEsc' AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL) AND b.admin_id != 76");
        }
        if (!empty($hodServices['train'])) {
            $emailPending['train']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM train_bookings b LEFT JOIN train_invoice ti ON ti.booking_id = b.id WHERE b.is_assign = 1 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc' AND (b.booking_email = '' OR b.booking_email IS NULL) AND b.admin_id != 76 AND b.admin_id != 1");
            $emailPending['train']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM train_bookings b WHERE b.is_assign = 1 AND DATE(b.taxivaxi_assign_time) BETWEEN '$fromEsc' AND '$toEsc' AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL) AND b.admin_id != 76");
        }
        if (!empty($hodServices['flight'])) {
            $emailPending['flight']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM flight_bookings b LEFT JOIN `groups` g ON b.group_id = g.id LEFT JOIN admins a ON g.admin_id = a.id WHERE b.is_assign = 1 AND b.admin_id != 76 AND DATE(COALESCE(b.taxivaxi_assign_time, b.booking_datetime)) BETWEEN '$fromEsc' AND '$toEsc' AND (b.booking_email = '' OR b.booking_email IS NULL)");
            $emailPending['flight']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM flight_bookings b WHERE b.is_assign = 1 AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL) AND b.admin_id != 76 AND DATE(COALESCE(b.taxivaxi_assign_time, b.booking_datetime)) BETWEEN '$fromEsc' AND '$toEsc'");
        }

        $emailPending = $this->filterOperationAgentEmailPendingForHod($emailPending, $hodServices);
        $response = array('email_pending' => $emailPending);
        if (!empty($include_email_pending_details)) {
            $details = array();
            foreach ($emailPending as $service => $counts) {
                $details[$service] = array('booking' => array(), 'cancellation' => array());
            }
            $response['email_pending_details'] = $details;
        }
        return $response;
    }
    private function isOperationAgentEmailPendingTotalZero($emailPendingPayload) {
        if (empty($emailPendingPayload['email_pending']) || !is_array($emailPendingPayload['email_pending'])) {
            return true;
        }
        foreach ($emailPendingPayload['email_pending'] as $serviceCounts) {
            if (!is_array($serviceCounts)) {
                continue;
            }
            if ((int)($serviceCounts['booking_email_pending'] ?? 0) > 0 || (int)($serviceCounts['cancellation_email_pending'] ?? 0) > 0) {
                return false;
            }
        }
        return true;
    }
    private function create_order_razorpay() {
        $this->createRazorpayOrder();
    }

    private function createRazorpayOrder() {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $keyId = 'rzp_test_5V2dfV0DMydP0L';
        $keySecret = 'Php0ypQ3WiiFJbByPH9urxYT';
        if ($keyId == '' || $keySecret == '') {
            $this->sendErrorResponse('Razorpay credentials are not configured.');
        }

        $amount = isset($this->_request['amount']) ? trim($this->_request['amount']) : '';
        $receipt = isset($this->_request['receipt']) ? trim($this->_request['receipt']) : '';
        $currency = isset($this->_request['currency']) && trim($this->_request['currency']) != '' ? strtoupper(trim($this->_request['currency'])) : 'INR';
        
        $token_id = isset($this->_request['access_token']) ? trim($this->_request['access_token']) : '';
        $user = isset($this->_request['user']) ? trim($this->_request['user']) : '';
        $is_hotel = isset($this->_request['is_hotel']) ? trim($this->_request['is_hotel']) : 0;
        
        
        
        

        if (!is_numeric($amount) || (float)$amount <= 0) {
            $this->sendErrorResponse('Please enter a valid amount greater than zero.');
        }
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $this->sendErrorResponse('Please enter a valid currency code.');
        }

        $amountInPaise = (int)round(((float)$amount) * 100);
        if (isset($this->_request['amount_in_paise']) && (string)$this->_request['amount_in_paise'] == '1') {
            $amountInPaise = (int)$amount;
        }
        if ($amountInPaise <= 0) {
            $this->sendErrorResponse('Please enter a valid amount.');
        }

        try {
            $api = new \Razorpay\Api\Api($keyId, $keySecret);
            $orderData = array(
                'amount' => $amountInPaise,
                'currency' => $currency,
                'payment_capture' => 1
            );
            if ($receipt != '') {
                $orderData['receipt'] = substr($receipt, 0, 40);
            }

            $order = $api->order->create($orderData);
            $orderArray = method_exists($order, 'toArray') ? $order->toArray() : array(
                'id' => $order->id,
                'amount' => $order->amount,
                'currency' => $order->currency,
                'status' => $order->status
            );
            
            if ($is_hotel) {
                
                if($user == 'employee'){
                    $user_id = $this->checkPeople($token_id);
                }else{
                    $user_id = $this->checkEmployee($token_id);
                }

                $razorpayOrderId = mysqli_real_escape_string($this->db, $order->id);
                $razorpayAmount = (float)$amount;
                $razorpayStatus = mysqli_real_escape_string($this->db, $order->status);
                $razorpayResponse = mysqli_real_escape_string($this->db, json_encode($orderArray));
            
                // mysqli_query(
                //     $this->db,
                //     "UPDATE hotel_bookings 
                //      SET is_sbt_razorpay_payment = 1 
                //      WHERE id = '$bookingId'"
                // );
            
                // mysqli_query(
                //     $this->db,
                //     "UPDATE hotel_invoice 
                //      SET razorpay_order_id = '$razorpayOrderId',
                //          razorpay_amount = '$razorpayAmount',
                //          razorpay_status = '$razorpayStatus'
                //     WHERE booking_id = '$bookingId'"
                // );
                
                
                mysqli_query(
                    $this->db,
                    "INSERT INTO sbt_razorpay_payments 
                     (order_id,response,created_by,created_user,amount,razorpay_status,is_hotel,status)
                     VALUES 
                     ('$razorpayOrderId','$razorpayResponse','$user_id','$user','$razorpayAmount','$razorpayStatus',1,1)"
                );
                $razorpayPaymentId = mysqli_insert_id($this->db);
                
                mysqli_query(
                    $this->db,
                    "INSERT INTO sbt_razorpay_payment_logs 
                     (payment_id,status,user_id,user_type)
                     VALUES 
                     ('$razorpayPaymentId','INSERTED','$user_id','$user')"
                );
                
                
                $orderArray['razorpay_payment_id'] = $razorpayPaymentId;
                
                $this->sendSuccessResponse('order', $orderArray, 'Razorpay order created successfully', $token_id);
            }
            
            
            
            
            $this->sendSuccessResponse('order', $orderArray, 'Razorpay order created successfully', $token_id);
        } catch (Exception $e) {
            $this->sendErrorResponse($e->getMessage());
        }
    }
    
    public function getClientThemeDetails()  {
        if ($this->get_request_method() != "GET" && $this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        $domain_name_for_client = isset($this->_request['domain_name_for_client']) ? trim($this->_request['domain_name_for_client']) : '';

        try {
            $domain_name_for_client = mysqli_real_escape_string($this->db, $domain_name_for_client);
            if($domain_name_for_client =='demo' || $domain_name_for_client =='portal'){
                
                $admin_sql = mysqli_query($this->db, "SELECT id,website_logo,terms_and_conditions_link,has_password_login FROM admins WHERE id = 76 LIMIT 1");
            }else{
            $admin_sql = mysqli_query($this->db, "SELECT id,website_logo,terms_and_conditions_link,has_password_login FROM admins WHERE LOWER(domain_name_for_client) = LOWER('$domain_name_for_client') LIMIT 1");
            }
            if (!$admin_sql) {
                throw new Exception("Admin Query Error: " . mysqli_error($this->db));
            }

            if (mysqli_num_rows($admin_sql) == 0) {
                $response = array('success' => "0", 'error' => "No client found for the provided domain_name_for_client");
                $this->response($this->json($response), 200);
            }

            $admin = mysqli_fetch_array($admin_sql, MYSQLI_ASSOC);
            $admin_id = $admin['id'];

            $theme_customize = array();
            $theme_sql = mysqli_query($this->db, "SELECT * FROM admin_theme_customize WHERE admin_id = '$admin_id' LIMIT 1");

            if (!$theme_sql) {
                throw new Exception("Theme Query Error: " . mysqli_error($this->db));
            }

            if (mysqli_num_rows($theme_sql) > 0) {
                $theme_customize = mysqli_fetch_array($theme_sql, MYSQLI_ASSOC);
                unset($theme_customize['id']);
                unset($theme_customize['admin_id']);
                unset($theme_customize['billing_entity_id']);
                unset($theme_customize['created_at']);
                unset($theme_customize['updated_at']);
            }

            $client_theme_data = array_merge(
                array('website_logo'=>$admin['website_logo'],'terms_and_conditions_link'=>$admin['terms_and_conditions_link'],'has_password_login'=>$admin['has_password_login'],
                'background_color'=>$theme_customize['background_color'],
                'card_bg_color'=>'',
                'tab_bg_color'=>$theme_customize['tab_bg_color'],
                'tab_hover_color'=>$theme_customize['header_bg_color'],
                'button_bg_color'=>$theme_customize['header_bg_color'],
                'button_text_color'=>$theme_customize['header_text_color'],
                'button_hover_color'=>$theme_customize['button_hover_color'],
                'terms_and_conditions_color'=>$theme_customize['header_bg_color'],
                'forgot_password_color'=>$theme_customize['header_bg_color'],
                'main_color'=>$theme_customize['header_bg_color'],
                'main_hover_color'=>$theme_customize['header_hover_color'],
                'text_color'=>$theme_customize['text_color'],
                'icon_bg_color'=>$theme_customize['header_text_color'],
                'icon_color'=>$theme_customize['header_bg_color'],
                'illustration_image'=>$theme_customize['illustration_image'],
                'login_header_text'=>$theme_customize['login_header_text']),
                $theme_customize
            );

            $response = array(
                'success' => "1",
                'error' => "",
                'response' => $client_theme_data
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAssignedRowPassengerCount($row) {
        if (!is_array($row) || count($row) == 0) {
            return 1;
        }

        $countKeys = array(
            'passenger_count',
            'passengers_count',
            'no_of_passengers',
            'no_of_seats',
            'seats',
            'pax_count',
            'total_passengers'
        );
        foreach ($countKeys as $key) {
            if (isset($row[$key]) && is_numeric($row[$key]) && (int)$row[$key] > 0) {
                return (int)$row[$key];
            }
        }

        $detailKeys = array(
            'passenger_details',
            'passengers',
            'travellers',
            'traveler_details',
            'people_details'
        );
        foreach ($detailKeys as $key) {
            if (empty($row[$key])) {
                continue;
            }
            $raw = trim((string)$row[$key]);
            if ($raw === '' || $raw === '-') {
                continue;
            }

            $decoded = json_decode($raw, true);
            if (is_array($decoded) && count($decoded) > 0) {
                return count($decoded);
            }

            $parts = preg_split('/\s*,\s*|\s*\|\s*|\s*;\s*/', $raw);
            $parts = array_values(array_filter($parts, function($part) {
                return trim((string)$part) !== '';
            }));
            if (count($parts) > 0) {
                return count($parts);
            }
        }

        return 1;
    }

    
    private function getOperationAgentServiceDetailedFromProcedure($auth_id, $from_date, $to_date) {
        $auth_id = (int)$auth_id;
        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? $from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? $to_date : date('Y-m-d');
        $roleFlags = $this->getOperationAgentRoleFlags($auth_id);
        $isSuperAdmin = !empty($roleFlags['is_super_admin']);

        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);

        $procCalls = array();
        if ($isSuperAdmin) {
            $procCalls[] = array(
                'cache' => 'getOperationAgentServiceDetailedSuperAdmin_2',
                'sql' => "CALL getOperationAgentServiceDetailedSuperAdmin('$fromEsc', '$toEsc')"
            );
        } else {
            $procCalls[] = array(
                'cache' => 'getOperationAgentServiceDetailedUser_3',
                'sql' => "CALL getOperationAgentServiceDetailedUser('$auth_id', '$fromEsc', '$toEsc')"
            );
        }

        foreach ($procCalls as $procCall) {
            $cacheKey = $procCall['cache'];
            if (isset($this->procAvailability[$cacheKey]) && $this->procAvailability[$cacheKey] === false) {
                continue;
            }
            $procSql = $procCall['sql'];
            $procResult = @mysqli_query($this->db, $procSql);
            if ($procResult) {
                $this->procAvailability[$cacheKey] = true;
                $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
                mysqli_free_result($procResult);
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra);
                    }
                }

                if (!empty($row['dashboard_json'])) {
                    $decoded = json_decode($row['dashboard_json'], true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
                if (!empty($row['analytics_json'])) {
                    $decoded = json_decode($row['analytics_json'], true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
                if (!empty($row['dashboard']) && is_array($row['dashboard'])) {
                    return $row['dashboard'];
                }
                return null;
            }
            $this->procAvailability[$cacheKey] = false;
        }
        return null;
    }
    
    private function getOperationAgentManagerServiceDetailedFromProcedure($auth_id, $from_date, $to_date) {
        $auth_id = (int)$auth_id;
        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? $from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? $to_date : date('Y-m-d');

        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $procCalls = array(
            array(
                'cache' => 'getOperationAgentServiceDetailedManagerV2_1',
                'sql' => "CALL getOperationAgentServiceDetailedManagerV2('$auth_id', '$fromEsc', '$toEsc')"
            )
        );

        foreach ($procCalls as $procCall) {
            $cacheKey = $procCall['cache'];
            if (isset($this->procAvailability[$cacheKey]) && $this->procAvailability[$cacheKey] === false) {
                continue;
            }
            $procResult = @mysqli_query($this->db, $procCall['sql']);
            if ($procResult) {
                $this->procAvailability[$cacheKey] = true;
                $row = mysqli_fetch_array($procResult, MYSQLI_ASSOC);
                mysqli_free_result($procResult);
                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    if ($extra = mysqli_store_result($this->db)) {
                        mysqli_free_result($extra);
                    }
                }

                if (!empty($row['dashboard_json'])) {
                    $decoded = json_decode($row['dashboard_json'], true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
                if (!empty($row['analytics_json'])) {
                    $decoded = json_decode($row['analytics_json'], true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
                return null;
            }
            $this->procAvailability[$cacheKey] = false;
        }
        return null;
    }
    
    private function operationAgentTableExists($tableName) {
        $tableName = trim((string)$tableName);
        if ($tableName === '' || !preg_match('/^[A-Za-z0-9_]+$/', $tableName)) {
            return false;
        }
        $tableEsc = mysqli_real_escape_string($this->db, $tableName);
        $sql = mysqli_query($this->db, "SHOW TABLES LIKE '$tableEsc'");
        if (!$sql) {
            return false;
        }
        $exists = (mysqli_num_rows($sql) > 0);
        mysqli_free_result($sql);
        return $exists;
    }

    private function getOperationAgentManagerServiceProductivitySummary() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            if (!$this->isOperationAgentManager($auth_id)) {
                $response = array('success' => "0", 'error' => "Manager dashboard is not available for this user.");
                $this->response($this->json($response), 200);
                return;
            }
            $hodServices = $this->getOperationAgentHodServices($auth_id);

            $from_date = (!empty($this->_request['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->_request['from_date']))
                ? $this->_request['from_date']
                : date('Y-m-01');
            $to_date = (!empty($this->_request['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->_request['to_date']))
                ? $this->_request['to_date']
                : date('Y-m-d');
            if ($from_date > $to_date) {
                $tmp = $from_date;
                $from_date = $to_date;
                $to_date = $tmp;
            }

            $rows = $this->getOperationAgentHodServiceProductivitySummaryRows($hodServices, $from_date, $to_date);
            if (!is_array($rows)) {
                $response = array('success' => "0", 'error' => "HOD service productivity summary is not available.");
                $this->response($this->json($response), 200);
                return;
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'access_token' => $token_id,
                    'from_date' => $from_date,
                    'to_date' => $to_date,
                    'month_label' => date('F', strtotime($from_date)),
                    'working_days' => 26,
                    'summary' => $rows
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function enrichOperationAgentDashboardAssignedComments(&$dashboard) {
        if (!is_array($dashboard)) {
            return;
        }
        foreach (array('taxi', 'bus', 'train', 'flight', 'hotel') as $serviceKey) {
            if (empty($dashboard[$serviceKey]['client_assigned']) || !is_array($dashboard[$serviceKey]['client_assigned'])) {
                continue;
            }
            $bookingIds = array();
            foreach ($dashboard[$serviceKey]['client_assigned'] as $row) {
                $bookingId = (int)($row['booking_id'] ?? 0);
                if ($bookingId > 0) {
                    $bookingIds[] = $bookingId;
                }
            }
            $commentsByBooking = $this->getOperationAgentAssignedBookingCommentsByService($serviceKey, $bookingIds);
            foreach ($dashboard[$serviceKey]['client_assigned'] as $idx => $row) {
                $bookingId = (int)($row['booking_id'] ?? 0);
                $comments = ($bookingId > 0 && !empty($commentsByBooking[$bookingId])) ? $commentsByBooking[$bookingId] : array();
                $dashboard[$serviceKey]['client_assigned'][$idx]['hod_comment_count'] = count($comments);
                $dashboard[$serviceKey]['client_assigned'][$idx]['hod_comments'] = array_slice($comments, 0, 50);
            }
        }
    }
    
    private function getOperationAgentAssignedBookingCommentsByService($serviceKey, $bookingIds) {
        $serviceKey = strtolower(trim((string)$serviceKey));
        $ids = array();
        foreach ((array)$bookingIds as $bookingId) {
            $bookingId = (int)$bookingId;
            if ($bookingId > 0) {
                $ids[$bookingId] = $bookingId;
            }
        }
        if (empty($ids)) {
            return array();
        }

        $idList = implode(',', array_values($ids));
        $config = null;
        if ($serviceKey === 'taxi' && $this->operationAgentTableExists('taxi_booking_tracking_status')) {
            $config = array(
                'table' => 'taxi_booking_tracking_status',
                'text_col' => 'tracking_status',
                'date_col' => 'status_date',
                'user_col' => 'user_id',
                'label' => 'Taxi',
            );
        } elseif ($serviceKey === 'bus' && $this->operationAgentTableExists('bus_booking_tracking_status')) {
            $config = array(
                'table' => 'bus_booking_tracking_status',
                'text_col' => 'tracking_status',
                'date_col' => 'status_date',
                'user_col' => 'user_id',
                'label' => 'Bus',
            );
        } elseif ($serviceKey === 'train' && $this->operationAgentTableExists('train_booking_tracking_status')) {
            $config = array(
                'table' => 'train_booking_tracking_status',
                'text_col' => 'tracking_status',
                'date_col' => 'status_date',
                'user_col' => 'user_id',
                'label' => 'Train',
            );
        } elseif ($serviceKey === 'flight' && $this->operationAgentTableExists('flight_booking_tracking_status')) {
            $config = array(
                'table' => 'flight_booking_tracking_status',
                'text_col' => 'tracking_status',
                'date_col' => 'status_date',
                'user_col' => 'user_id',
                'label' => 'Flight',
            );
        } elseif ($serviceKey === 'hotel' && $this->operationAgentTableExists('hotel_booking_tracking_status')) {
            $config = array(
                'table' => 'hotel_booking_tracking_status',
                'text_col' => 'tracking_status',
                'date_col' => 'status_date',
                'user_col' => 'user_id',
                'label' => 'Hotel',
            );
        }

        if (!$config) {
            return array();
        }

        $table = $config['table'];
        $textCol = $config['text_col'];
        $dateCol = $config['date_col'];
        $userCol = $config['user_col'];
        $labelEsc = mysqli_real_escape_string($this->db, $config['label']);
        $query = "SELECT
                    '$labelEsc' AS service_type,
                    c.booking_id,
                    c.$textCol AS comment_text,
                    c.$dateCol AS comment_date,
                    c.remark_category,
                    IFNULL(ta.username, 'NA') AS comment_by
                  FROM $table c
                  LEFT JOIN taxivaxi_admins ta ON ta.id = c.$userCol
                  WHERE c.booking_id IN ($idList)
                    AND IFNULL(c.$textCol, '') != ''
                    AND c.remark_category = 'HOD Remarks'
                  ORDER BY c.booking_id ASC, c.$dateCol DESC";
        $sql = mysqli_query($this->db, $query);
        if (!$sql) {
            return array();
        }

        $commentsByBooking = array();
        while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $bookingId = (int)($row['booking_id'] ?? 0);
            if ($bookingId <= 0) {
                continue;
            }
            if (!isset($commentsByBooking[$bookingId])) {
                $commentsByBooking[$bookingId] = array();
            }
            $commentsByBooking[$bookingId][] = array(
                'service_type' => $row['service_type'] ?? '',
                'booking_id' => $bookingId,
                'comment' => $row['comment_text'] ?? '',
                'remark_category' => $row['remark_category'] ?? '',
                'comment_by' => $row['comment_by'] ?? 'NA',
                'comment_date' => $row['comment_date'] ?? '',
            );
        }
        mysqli_free_result($sql);
        return $commentsByBooking;
    }
    
    private function getOperationAgentManagerBusTrainAssignedCountFromProcedure($auth_id, $from_date, $to_date) {
    }
    
        private function getOperationAgentNormalDirectDetailedMetrics($auth_id, $from_date, $to_date, $serviceFilter = '', $includeAllAgents = false) {
        $auth_id = (int)$auth_id;
        $includeAllAgents = !empty($includeAllAgents);
        $serviceFilter = strtolower(trim((string)$serviceFilter));
        if ($serviceFilter !== '' && !in_array($serviceFilter, array('taxi', 'bus', 'train', 'flight', 'hotel'), true)) {
            return array();
        }

        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $taxiAssignAgentWhere = $includeAllAgents ? "IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by) > 0" : "IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by) = $auth_id";
        $taxiRejectAgentWhere = $includeAllAgents ? "IFNULL(trl.taxivaxi_user_id, 0) > 0" : "trl.taxivaxi_user_id = $auth_id";
        $busAssignAgentWhere = $includeAllAgents ? "b.last_assign_by > 0" : "b.last_assign_by = $auth_id";
        $busRejectAgentWhere = $includeAllAgents ? "IFNULL(b.last_rejected_by, 0) > 0" : "b.last_rejected_by = $auth_id";
        $trainAssignAgentWhere = $includeAllAgents ? "b.last_assign_by > 0" : "b.last_assign_by = $auth_id";
        $trainRejectAgentWhere = $includeAllAgents ? "IFNULL(b.last_rejected_by, 0) > 0" : "b.last_rejected_by = $auth_id";
        $flightAssignAgentWhere = $includeAllAgents ? "b.last_assigned_by > 0" : "b.last_assigned_by = $auth_id";
        $flightBoardingPassAgentWhere = $includeAllAgents ? "IFNULL(fpd.boarding_pass_added_by, 0) > 0" : "fpd.boarding_pass_added_by = $auth_id";
        $flightRejectAgentWhere = $includeAllAgents ? "IFNULL(b.last_rejected_by, 0) > 0" : "b.last_rejected_by = $auth_id";
        $hotelAssignExpr = "IFNULL(NULLIF(b.last_assigned_by, 0), IFNULL(NULLIF(b.assigned_by, 0), b.taxivaxi_user_id))";
        $hotelAssignAgentWhere = $includeAllAgents ? "$hotelAssignExpr > 0" : "$hotelAssignExpr = $auth_id";
        $hotelRejectAgentWhere = $includeAllAgents ? "IFNULL(b.last_rejected_by, 0) > 0" : "b.last_rejected_by = $auth_id";
        $queries = array();

        if ($serviceFilter === '' || $serviceFilter === 'taxi') {
            $queries[] = "
                SELECT 'taxi' AS service_key,
                       agents.agent_id,
                       IFNULL(ta.username, 'Unknown') AS agent_name,
                       IFNULL(txa.assigned_count, 0) AS assigned_count,
                       IFNULL(txa.average_passengers_per_booking, 0) AS average_passengers_per_booking,
                       IFNULL(txc.cancelled_bookings, 0) AS cancelled_bookings,
                       0 AS date_change_bookings,
                       0 AS domestic_bookings,
                       0 AS international_bookings,
                       0 AS boarding_pass_uploaded_count,
                       0 AS additional_services_booking_count
                FROM (
                    SELECT IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by) AS agent_id
                    FROM bookings b
                    WHERE b.is_assign = 1
                      AND b.admin_id != 76
                      AND $taxiAssignAgentWhere
                      AND b.assign_date >= '$fromEsc'
                      AND b.assign_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by)

                    UNION

                    SELECT trl.taxivaxi_user_id AS agent_id
                    FROM taxi_booking_reject_log trl
                    INNER JOIN bookings b ON b.id = trl.booking_id
                    WHERE b.status_auth_taxivaxi = 2
                      AND b.admin_id != 76
                      AND $taxiRejectAgentWhere
                      AND b.rejected_date >= '$fromEsc'
                      AND b.rejected_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY trl.taxivaxi_user_id
                ) agents
                LEFT JOIN taxivaxi_admins ta ON ta.id = agents.agent_id
                LEFT JOIN (
                    SELECT IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by) AS agent_id,
                           COUNT(*) AS assigned_count,
                           ROUND(AVG(GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1))), 2) AS average_passengers_per_booking
                    FROM bookings b
                    WHERE b.is_assign = 1
                      AND b.admin_id != 76
                      AND $taxiAssignAgentWhere
                      AND b.assign_date >= '$fromEsc'
                      AND b.assign_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by)
                ) txa ON txa.agent_id = agents.agent_id
                LEFT JOIN (
                    SELECT trl.taxivaxi_user_id AS agent_id,
                           COUNT(DISTINCT trl.booking_id) AS cancelled_bookings
                    FROM taxi_booking_reject_log trl
                    INNER JOIN bookings b ON b.id = trl.booking_id
                    WHERE b.status_auth_taxivaxi = 2
                      AND b.admin_id != 76
                      AND $taxiRejectAgentWhere
                      AND b.rejected_date >= '$fromEsc'
                      AND b.rejected_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY trl.taxivaxi_user_id
                ) txc ON txc.agent_id = agents.agent_id
            ";
        }

        if ($serviceFilter === '' || $serviceFilter === 'bus') {
            $queries[] = "
                SELECT 'bus' AS service_key,
                       agents.agent_id,
                       IFNULL(ta.username, 'Unknown') AS agent_name,
                       IFNULL(ba.assigned_count, 0) AS assigned_count,
                       IFNULL(ba.average_passengers_per_booking, 0) AS average_passengers_per_booking,
                       IFNULL(bc.cancelled_bookings, 0) AS cancelled_bookings,
                       0 AS date_change_bookings,
                       0 AS domestic_bookings,
                       0 AS international_bookings,
                       0 AS boarding_pass_uploaded_count,
                       0 AS additional_services_booking_count
                FROM (
                    SELECT b.last_assign_by AS agent_id
                    FROM bus_bookings b
                    WHERE b.is_assign = 1
                      AND b.admin_id != 76
                      AND $busAssignAgentWhere
                      AND b.taxivaxi_assign_time >= '$fromEsc'
                      AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY b.last_assign_by

                    UNION

                    SELECT b.last_rejected_by AS agent_id
                    FROM bus_bookings b
                    WHERE (b.status_auth_taxivaxi = 2 OR IFNULL(b.is_cancelled, 0) = 1)
                      AND b.admin_id != 76
                      AND $busRejectAgentWhere
                      AND b.last_reject_date >= '$fromEsc'
                      AND b.last_reject_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY b.last_rejected_by
                ) agents
                LEFT JOIN taxivaxi_admins ta ON ta.id = agents.agent_id
                LEFT JOIN (
                    SELECT b.last_assign_by AS agent_id,
                           COUNT(*) AS assigned_count,
                           ROUND(AVG(GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1))), 2) AS average_passengers_per_booking
                    FROM bus_bookings b
                    WHERE b.is_assign = 1
                      AND b.admin_id != 76
                      AND $busAssignAgentWhere
                      AND b.taxivaxi_assign_time >= '$fromEsc'
                      AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY b.last_assign_by
                ) ba ON ba.agent_id = agents.agent_id
                LEFT JOIN (
                    SELECT b.last_rejected_by AS agent_id,
                           COUNT(*) AS cancelled_bookings
                    FROM bus_bookings b
                    WHERE (b.status_auth_taxivaxi = 2 OR IFNULL(b.is_cancelled, 0) = 1)
                      AND b.admin_id != 76
                      AND $busRejectAgentWhere
                      AND b.last_reject_date >= '$fromEsc'
                      AND b.last_reject_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY b.last_rejected_by
                ) bc ON bc.agent_id = agents.agent_id
            ";
        }

        if ($serviceFilter === '' || $serviceFilter === 'train') {
            $queries[] = "
                SELECT 'train' AS service_key,
                       agents.agent_id,
                       IFNULL(ta.username, 'Unknown') AS agent_name,
                       IFNULL(tra.assigned_count, 0) AS assigned_count,
                       IFNULL(tra.average_passengers_per_booking, 0) AS average_passengers_per_booking,
                       IFNULL(trc.cancelled_bookings, 0) AS cancelled_bookings,
                       0 AS date_change_bookings,
                       0 AS domestic_bookings,
                       0 AS international_bookings,
                       0 AS boarding_pass_uploaded_count,
                       0 AS additional_services_booking_count
                FROM (
                    SELECT b.last_assign_by AS agent_id
                    FROM train_bookings b
                    WHERE b.is_assign = 1
                      AND b.admin_id != 76
                      AND $trainAssignAgentWhere
                      AND b.taxivaxi_assign_time >= '$fromEsc'
                      AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY b.last_assign_by

                    UNION

                    SELECT b.last_rejected_by AS agent_id
                    FROM train_bookings b
                    WHERE (b.status_auth_taxivaxi = 2 OR IFNULL(b.is_cancelled, 0) = 1)
                      AND b.admin_id != 76
                      AND $trainRejectAgentWhere
                      AND b.last_reject_date >= '$fromEsc'
                      AND b.last_reject_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY b.last_rejected_by
                ) agents
                LEFT JOIN taxivaxi_admins ta ON ta.id = agents.agent_id
                LEFT JOIN (
                    SELECT b.last_assign_by AS agent_id,
                           COUNT(*) AS assigned_count,
                           ROUND(AVG(GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1))), 2) AS average_passengers_per_booking
                    FROM train_bookings b
                    WHERE b.is_assign = 1
                      AND b.admin_id != 76
                      AND $trainAssignAgentWhere
                      AND b.taxivaxi_assign_time >= '$fromEsc'
                      AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY b.last_assign_by
                ) tra ON tra.agent_id = agents.agent_id
                LEFT JOIN (
                    SELECT b.last_rejected_by AS agent_id,
                           COUNT(*) AS cancelled_bookings
                    FROM train_bookings b
                    WHERE (b.status_auth_taxivaxi = 2 OR IFNULL(b.is_cancelled, 0) = 1)
                      AND b.admin_id != 76
                      AND $trainRejectAgentWhere
                      AND b.last_reject_date >= '$fromEsc'
                      AND b.last_reject_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                    GROUP BY b.last_rejected_by
                ) trc ON trc.agent_id = agents.agent_id
            ";
        }

        if ($serviceFilter === '' || $serviceFilter === 'flight') {
            $queries[] = "
            SELECT 'flight' AS service_key,
                   agents.agent_id,
                   IFNULL(ta.username, 'Unknown') AS agent_name,
                   IFNULL(fa.assigned_count, 0) AS assigned_count,
                   IFNULL(fa.average_passengers_per_booking, 0) AS average_passengers_per_booking,
                   IFNULL(fc.cancelled_bookings, 0) AS cancelled_bookings,
                   IFNULL(fa.date_change_bookings, 0) AS date_change_bookings,
                   IFNULL(fa.domestic_bookings, 0) AS domestic_bookings,
                   IFNULL(fa.international_bookings, 0) AS international_bookings,
                   IFNULL(bpc.boarding_pass_uploaded_count, 0) AS boarding_pass_uploaded_count,
                   IFNULL(fa.additional_services_booking_count, 0) AS additional_services_booking_count
            FROM (
                SELECT b.last_assigned_by AS agent_id
                FROM flight_bookings b
                WHERE b.is_assign = 1
                  AND b.admin_id != 76
                  AND $flightAssignAgentWhere
                  AND b.taxivaxi_assign_time >= '$fromEsc'
                  AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY b.last_assigned_by

                UNION

                SELECT fpd.boarding_pass_added_by AS agent_id
                FROM flight_passenger_details fpd
                INNER JOIN flight_booking_flights fbf ON fbf.id = fpd.flight_booking_flight_id
                INNER JOIN flight_bookings fb ON fb.id = fbf.booking_id
                WHERE IFNULL(fpd.boarding_pass, '') != ''
                  AND $flightBoardingPassAgentWhere
                  AND fb.admin_id != 76
                  AND fb.taxivaxi_assign_time >= '$fromEsc'
                  AND fb.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY fpd.boarding_pass_added_by

                UNION

                SELECT b.last_rejected_by AS agent_id
                FROM flight_bookings b
                WHERE (b.status_auth_taxivaxi = 2 OR IFNULL(b.is_cancelled, 0) = 1)
                  AND b.admin_id != 76
                  AND $flightRejectAgentWhere
                  AND b.last_reject_date >= '$fromEsc'
                  AND b.last_reject_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY b.last_rejected_by
            ) agents
            LEFT JOIN taxivaxi_admins ta ON ta.id = agents.agent_id
            LEFT JOIN (
                SELECT b.last_assigned_by AS agent_id,
                       COUNT(*) AS assigned_count,
                       ROUND(AVG(GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1))), 2) AS average_passengers_per_booking,
                       SUM(CASE WHEN b.reference_no LIKE '%-DC%' THEN 1 ELSE 0 END) AS date_change_bookings,
                       SUM(CASE WHEN LOWER(IFNULL(b.flight_type, '')) = 'domestic' THEN 1 ELSE 0 END) AS domestic_bookings,
                       SUM(CASE WHEN LOWER(IFNULL(b.flight_type, '')) = 'international' THEN 1 ELSE 0 END) AS international_bookings,
                       SUM(CASE WHEN b.reference_no LIKE '%-AS%' THEN 1 ELSE 0 END) AS additional_services_booking_count
                FROM flight_bookings b
                WHERE b.is_assign = 1
                  AND b.admin_id != 76
                  AND $flightAssignAgentWhere
                  AND b.taxivaxi_assign_time >= '$fromEsc'
                  AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY b.last_assigned_by
            ) fa ON fa.agent_id = agents.agent_id
            LEFT JOIN (
                SELECT b.last_rejected_by AS agent_id,
                       COUNT(*) AS cancelled_bookings
                FROM flight_bookings b
                WHERE (b.status_auth_taxivaxi = 2 OR IFNULL(b.is_cancelled, 0) = 1)
                  AND b.admin_id != 76
                  AND $flightRejectAgentWhere
                  AND b.last_reject_date >= '$fromEsc'
                  AND b.last_reject_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY b.last_rejected_by
            ) fc ON fc.agent_id = agents.agent_id
            LEFT JOIN (
                SELECT fpd.boarding_pass_added_by AS agent_id,
                       COUNT(DISTINCT fbf.booking_id) AS boarding_pass_uploaded_count
                FROM flight_passenger_details fpd
                INNER JOIN flight_booking_flights fbf ON fbf.id = fpd.flight_booking_flight_id
                INNER JOIN flight_bookings fb ON fb.id = fbf.booking_id
                WHERE IFNULL(fpd.boarding_pass, '') != ''
                  AND $flightBoardingPassAgentWhere
                  AND fb.admin_id != 76
                  AND fb.taxivaxi_assign_time >= '$fromEsc'
                  AND fb.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY fpd.boarding_pass_added_by
            ) bpc ON bpc.agent_id = agents.agent_id
            ";
        }

        if ($serviceFilter === '' || $serviceFilter === 'hotel') {
            $queries[] = "
            SELECT 'hotel' AS service_key,
                   agents.agent_id,
                   IFNULL(ta.username, 'Unknown') AS agent_name,
                   IFNULL(ha.assigned_count, 0) AS assigned_count,
                   IFNULL(ha.average_passengers_per_booking, 0) AS average_passengers_per_booking,
                   IFNULL(hc.cancelled_bookings, 0) AS cancelled_bookings,
                   0 AS date_change_bookings,
                   0 AS domestic_bookings,
                   0 AS international_bookings,
                   0 AS boarding_pass_uploaded_count,
                   0 AS additional_services_booking_count
            FROM (
                SELECT $hotelAssignExpr AS agent_id
                FROM hotel_bookings b
                WHERE b.is_assign = 1
                  AND b.admin_id != 76
                  AND $hotelAssignAgentWhere
                  AND COALESCE(b.taxivaxi_assign_time, b.booking_date) >= '$fromEsc'
                  AND COALESCE(b.taxivaxi_assign_time, b.booking_date) < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY $hotelAssignExpr

                UNION

                SELECT b.last_rejected_by AS agent_id
                FROM hotel_bookings b
                WHERE (b.status_auth_taxivaxi = 2 OR IFNULL(b.is_cancelled, 0) = 1)
                  AND b.admin_id != 76
                  AND $hotelRejectAgentWhere
                  AND b.last_reject_date >= '$fromEsc'
                  AND b.last_reject_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY b.last_rejected_by
            ) agents
            LEFT JOIN taxivaxi_admins ta ON ta.id = agents.agent_id
            LEFT JOIN (
                SELECT $hotelAssignExpr AS agent_id,
                       COUNT(*) AS assigned_count,
                       ROUND(AVG(GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1))), 2) AS average_passengers_per_booking
                FROM hotel_bookings b
                WHERE b.is_assign = 1
                  AND b.admin_id != 76
                  AND $hotelAssignAgentWhere
                  AND COALESCE(b.taxivaxi_assign_time, b.booking_date) >= '$fromEsc'
                  AND COALESCE(b.taxivaxi_assign_time, b.booking_date) < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY $hotelAssignExpr
            ) ha ON ha.agent_id = agents.agent_id
            LEFT JOIN (
                SELECT b.last_rejected_by AS agent_id,
                       COUNT(*) AS cancelled_bookings
                FROM hotel_bookings b
                WHERE (b.status_auth_taxivaxi = 2 OR IFNULL(b.is_cancelled, 0) = 1)
                  AND b.admin_id != 76
                  AND $hotelRejectAgentWhere
                  AND b.last_reject_date >= '$fromEsc'
                  AND b.last_reject_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
                GROUP BY b.last_rejected_by
            ) hc ON hc.agent_id = agents.agent_id
            ";
        }

        $metrics = array();
        foreach ($queries as $query) {
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                continue;
            }
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $serviceKey = strtolower((string)($row['service_key'] ?? ''));
                $agentId = (int)($row['agent_id'] ?? 0);
                if ($serviceKey === '' || $agentId <= 0) {
                    continue;
                }
                $metrics[$serviceKey . '|' . $agentId] = array(
                    'agent_id' => $agentId,
                    'agent_name' => $row['agent_name'] ?? 'Unknown',
                    'assigned_count' => (int)($row['assigned_count'] ?? 0),
                    'average_passengers_per_booking' => (float)($row['average_passengers_per_booking'] ?? 0),
                    'cancelled_bookings' => (int)($row['cancelled_bookings'] ?? 0),
                    'date_change_bookings' => (int)($row['date_change_bookings'] ?? 0),
                    'domestic_bookings' => (int)($row['domestic_bookings'] ?? 0),
                    'international_bookings' => (int)($row['international_bookings'] ?? 0),
                    'boarding_pass_uploaded_count' => (int)($row['boarding_pass_uploaded_count'] ?? 0),
                    'additional_services_booking_count' => (int)($row['additional_services_booking_count'] ?? 0),
                );
            }
            mysqli_free_result($sql);
        }
        return $metrics;
    }
    private function getOperationAgentServiceDetailedDirectDashboard($auth_id, $from_date, $to_date, $isSuperAdmin = false) {
        $auth_id = (int)$auth_id;
        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $dashboard = array();

        $fetchRows = function($query) {
            $rows = array();
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                return $rows;
            }
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rows[] = $row;
            }
            mysqli_free_result($sql);
            return $rows;
        };

        $taxiAgentWhere = $isSuperAdmin ? "IFNULL(NULLIF(b.last_assigned_by,0), b.assigned_by) > 0" : "IFNULL(NULLIF(b.last_assigned_by,0), b.assigned_by) = $auth_id";
        $dashboard['taxi'] = array('client_assigned' => $fetchRows("
            SELECT IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) AS client_name,
                   b.id AS booking_id,
                   b.reference_no,
                   b.booking_date AS booking_date,
                   b.assign_date AS assigned_date,
                   IFNULL(NULLIF(b.last_assigned_by,0), b.assigned_by) AS assigned_by_id,
                   IFNULL(ta.username, 'NA') AS assigned_by_name,
                   b.status_auth_taxivaxi,
                   GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1)) AS passenger_count,
                   b.client_price,
                   b.paid_by_taxivaxi
            FROM bookings b
            LEFT JOIN admins a ON b.admin_id = a.id
            LEFT JOIN taxivaxi_admins ta ON ta.id = IFNULL(NULLIF(b.last_assigned_by,0), b.assigned_by)
            WHERE b.is_assign = 1
              AND b.admin_id != 76
              AND $taxiAgentWhere
              AND b.assign_date >= '$fromEsc'
              AND b.assign_date < DATE_ADD('$toEsc', INTERVAL 1 DAY)
            ORDER BY b.assign_date DESC
            LIMIT 5000
        "));

        $busAgentWhere = $isSuperAdmin ? "b.last_assign_by > 0" : "b.last_assign_by = $auth_id";
        $dashboard['bus'] = array('client_assigned' => $fetchRows("
            SELECT IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) AS client_name,
                   b.id AS booking_id,
                   b.reference_no,
                   b.booking_datetime AS booking_date,
                   b.taxivaxi_assign_time AS assigned_date,
                   b.last_assign_by AS assigned_by_id,
                   IFNULL(ta.username, 'NA') AS assigned_by_name,
                   b.status_auth_taxivaxi,
                   b.is_cancelled,
                   GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1)) AS passenger_count
            FROM bus_bookings b
            LEFT JOIN admins a ON b.admin_id = a.id
            LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assign_by
            WHERE b.is_assign = 1
              AND b.admin_id != 76
              AND $busAgentWhere
              AND b.taxivaxi_assign_time >= '$fromEsc'
              AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
            ORDER BY b.taxivaxi_assign_time DESC
            LIMIT 5000
        "));

        $trainAgentWhere = $isSuperAdmin ? "b.last_assign_by > 0" : "b.last_assign_by = $auth_id";
        $dashboard['train'] = array('client_assigned' => $fetchRows("
            SELECT IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) AS client_name,
                   b.id AS booking_id,
                   b.reference_no,
                   b.booking_datetime AS booking_date,
                   b.taxivaxi_assign_time AS assigned_date,
                   b.last_assign_by AS assigned_by_id,
                   IFNULL(ta.username, 'NA') AS assigned_by_name,
                   b.status_auth_taxivaxi,
                   b.is_cancelled,
                   GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1)) AS passenger_count,
                   b.client_price,
                   b.paid_by_taxivaxi
            FROM train_bookings b
            LEFT JOIN admins a ON b.admin_id = a.id
            LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assign_by
            WHERE b.is_assign = 1
              AND b.admin_id != 76
              AND $trainAgentWhere
              AND b.taxivaxi_assign_time >= '$fromEsc'
              AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
            ORDER BY b.taxivaxi_assign_time DESC
            LIMIT 5000
        "));

        $flightAgentWhere = $isSuperAdmin ? "b.last_assigned_by > 0" : "b.last_assigned_by = $auth_id";
        $dashboard['flight'] = array('client_assigned' => $fetchRows("
            SELECT IFNULL(a.corporate_name, CONCAT('Client #', b.admin_id)) AS client_name,
                   b.id AS booking_id,
                   b.reference_no,
                   b.booking_datetime AS booking_date,
                   b.taxivaxi_assign_time AS assigned_date,
                   b.last_assigned_by AS assigned_by_id,
                   IFNULL(ta.username, 'NA') AS assigned_by_name,
                   b.status_auth_taxivaxi,
                   b.is_cancelled,
                   b.flight_type,
                   GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1)) AS passenger_count,
                   IFNULL(bp.boarding_pass_uploaded_count, 0) AS boarding_pass_uploaded_count,
                   b.client_price,
                   b.paid_by_taxivaxi
            FROM flight_bookings b
            LEFT JOIN admins a ON b.admin_id = a.id
            LEFT JOIN taxivaxi_admins ta ON ta.id = b.last_assigned_by
            LEFT JOIN (
                SELECT fbf.booking_id, COUNT(DISTINCT fbf.booking_id) AS boarding_pass_uploaded_count
                FROM flight_passenger_details fpd
                INNER JOIN flight_booking_flights fbf ON fbf.id = fpd.flight_booking_flight_id
                WHERE IFNULL(fpd.boarding_pass, '') != ''
                  AND IFNULL(fpd.boarding_pass_added_by, 0) > 0
                GROUP BY fbf.booking_id
            ) bp ON bp.booking_id = b.id
            WHERE b.is_assign = 1
              AND b.admin_id != 76
              AND $flightAgentWhere
              AND b.taxivaxi_assign_time >= '$fromEsc'
              AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY)
            ORDER BY b.taxivaxi_assign_time DESC
            LIMIT 5000
        "));

        $hotelAgentExpr = "IFNULL(NULLIF(b.last_assigned_by,0), IFNULL(NULLIF(b.assigned_by,0), b.taxivaxi_user_id))";
        $hotelAgentWhere = $isSuperAdmin ? "$hotelAgentExpr > 0" : "$hotelAgentExpr = $auth_id";
        $dashboard['hotel'] = array('client_assigned' => $fetchRows("
            SELECT IFNULL(a.corporate_name, g.group_name) AS client_name,
                   b.id AS booking_id,
                   b.reference_no,
                   b.booking_date AS booking_date,
                   b.taxivaxi_assign_time AS assigned_date,
                   $hotelAgentExpr AS assigned_by_id,
                   IFNULL(ta.username, 'NA') AS assigned_by_name,
                   b.status_auth_taxivaxi,
                   b.is_cancelled,
                   GREATEST(1, IFNULL(NULLIF(b.no_of_seats, 0), 1)) AS passenger_count,
                   b.client_price,
                   b.paid_by_taxivaxi
            FROM hotel_bookings b
            LEFT JOIN `groups` g ON b.group_id = g.id
            LEFT JOIN admins a ON g.admin_id = a.id
            LEFT JOIN taxivaxi_admins ta ON ta.id = $hotelAgentExpr
            WHERE b.is_assign = 1
              AND b.admin_id != 76
              AND $hotelAgentWhere
              AND COALESCE(b.taxivaxi_assign_time, b.booking_date) >= '$fromEsc'
              AND COALESCE(b.taxivaxi_assign_time, b.booking_date) < DATE_ADD('$toEsc', INTERVAL 1 DAY)
            ORDER BY COALESCE(b.taxivaxi_assign_time, b.booking_date) DESC
            LIMIT 5000
        "));

        return $dashboard;
    }
    
        private function getOperationAgentAssignedHodComments() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $service = strtolower(trim((string)($this->_request['service'] ?? '')));
            if ($service === 'cab') {
                $service = 'taxi';
            } elseif ($service === 'air' || $service === 'airline') {
                $service = 'flight';
            }

            $allowedServices = array('taxi' => true, 'bus' => true, 'train' => true, 'flight' => true, 'hotel' => true);
            if (empty($allowedServices[$service])) {
                $response = array('success' => "0", 'error' => "Invalid service.");
                $this->response($this->json($response), 200);
                return;
            }

            $hodServices = $this->getOperationAgentHodServices($auth_id);
            if (!empty($hodServices) && empty($hodServices[$service])) {
                $response = array('success' => "0", 'error' => "Service is not available for this HOD.");
                $this->response($this->json($response), 200);
                return;
            }

            $bookingIdsRaw = $this->_request['booking_ids'] ?? ($this->_request['booking_id'] ?? '');
            if (is_array($bookingIdsRaw)) {
                $bookingIds = $bookingIdsRaw;
            } else {
                $bookingIds = preg_split('/\s*,\s*/', (string)$bookingIdsRaw, -1, PREG_SPLIT_NO_EMPTY);
            }
            $commentsByBooking = $this->getOperationAgentAssignedBookingCommentsByService($service, $bookingIds);

            $payload = array();
            foreach ($bookingIds as $bookingId) {
                $bookingId = (int)$bookingId;
                if ($bookingId <= 0 || isset($payload[$bookingId])) {
                    continue;
                }
                $items = !empty($commentsByBooking[$bookingId]) ? $commentsByBooking[$bookingId] : array();
                $payload[$bookingId] = array(
                    'count' => count($items),
                    'items' => array_slice($items, 0, 50),
                );
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'service' => $service,
                    'comments_by_booking' => $payload,
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getAllAdmins() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];
        $is_download = $this->_request['is_download'];
        $only_active = $this->_request['only_active'];

        if (!$user_type || $user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        } else if ($user_type == 'cauthone') {
            $admin_id = $this->checkAuthoneGetAdmin($token_id);
        } else {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
            $admin_id = $this->_request['admin_id'];
        }

        try {
            $query = "SELECT al.*,a.corporate_name from admin_logins al
            left join admins a on a.id = al.admin_id WHERE al.status =1  group by al.id ";
            
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2['Name'] = $rlt['user_name'];
                    $rlt2['User Name'] = $rlt['group_name'];
                    $rlt2['Email'] = $rlt['subgroup_name'];
                    $rlt2['Company Name '] = $rlt['corporate_name'];
                    $rlt2['Contact'] = $rlt['contact'];
                    if ($rlt['status'] == '1')
                        $rlt2['Status'] = "Active";
                    else
                        $rlt2['Status'] = "Inactive";
                    if ($is_download == '1')
                        array_push($result, $rlt2);
                    else
                        array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'Employees' => $result
                );
                $success = array('success' => "1","error" => "","response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0",'error' => 'No Result Found','id' => $admin_id);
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
    
    private function refundRazorpayPayment()
    {
        $raw = file_get_contents("php://input");
        $this->_request = json_decode($raw, true);
        
        if (!is_array($this->_request)) {
            $this->_request = [];
        }

        if ($this->get_request_method() != "POST") {
    
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
    
            $this->response($this->json($response), 406);
        }
    
        $keyId = 'rzp_test_5V2dfV0DMydP0L';
        $keySecret = 'Php0ypQ3WiiFJbByPH9urxYT';
    
        $orderId = isset($this->_request['order_id'])
            ? trim($this->_request['order_id'])
            : '';
    
        $razorpayPaymentId = isset($this->_request['razorpay_payment_id'])
            ? (int)trim($this->_request['razorpay_payment_id'])
            : 0;
    
        $user_id = isset($this->_request['created_by'])
            ? trim($this->_request['created_by'])
            : '';
    
        $user = isset($this->_request['user'])
            ? trim($this->_request['user'])
            : '';
    
        if ($orderId == '') {
            $this->sendErrorResponse('Razorpay Order ID is required.');
        }
    
        if ($razorpayPaymentId <= 0) {
            $this->sendErrorResponse('Payment record ID is required.');
        }
    
        /*
         * Get local payment record
         */
        $sql = mysqli_query(
            $this->db,
            "SELECT amount, status
             FROM sbt_razorpay_payments
             WHERE id = '$razorpayPaymentId'
             AND order_id = '" . mysqli_real_escape_string($this->db, $orderId) . "'
             LIMIT 1"
        );
    
        if (!$sql || mysqli_num_rows($sql) == 0) {
            $this->sendErrorResponse('Payment record not found.');
        }
    
        $rlt = mysqli_fetch_assoc($sql);
    
        $amount = (float)$rlt['amount'];
        $paymentStatus = (int)$rlt['status'];
    
        if ($paymentStatus == 5) {
            $this->sendErrorResponse('Payment is already refunded.');
        }
    
        if ($amount <= 0) {
            $this->sendErrorResponse('Invalid payment amount.');
        }
    
       
    
        try {
    
            $api = new \Razorpay\Api\Api(
                $keyId,
                $keySecret
            );
    
            /*
             * Fetch Razorpay order
             */
            $order = $api->order->fetch($orderId);
    
            /*
             * Get order payments
             */
            $payments = $order->payments();
    
            $capturedPaymentId = '';
    
            foreach ($payments['items'] as $payment) {
    
                if ($payment['status'] == 'captured') {
                    $capturedPaymentId = $payment['id'];
                    break;
                }
            }
    
            if ($capturedPaymentId == '') {
                $this->sendErrorResponse(
                    'No captured payment found for this order.'
                );
            }
    
            /*
             * Fetch captured payment
             */
            $payment = $api->payment->fetch($capturedPaymentId);
    
            if ($payment->status != 'captured') {
                $this->sendErrorResponse(
                    'Refund is possible only for captured payment. Current status: ' .
                    $payment->status
                );
            }
    
            $amountInPaise = (int)round($amount * 100);
    
            if ($amountInPaise > $payment->amount) {
                $this->sendErrorResponse(
                    'Refund amount cannot be greater than payment amount.'
                );
            }
    
            /*
             * Create refund
             */
            $refund = $api->payment
                ->fetch($capturedPaymentId)
                ->refund(array(
                    'amount' => $amountInPaise
                ));
    
            $refundArray = method_exists($refund, 'toArray')
                ? $refund->toArray()
                : array(
                    'id' => $refund->id,
                    'amount' => $refund->amount,
                    'status' => $refund->status
                );
    
            $refundResponse = mysqli_real_escape_string(
                $this->db,
                json_encode($refundArray)
            );
    
            /*
             * Update payment master
             */
            $update = mysqli_query(
                $this->db,
                "UPDATE sbt_razorpay_payments
                 SET razorpay_status = 'refunded',
                     status = 5,
                     response = '$refundResponse',
                     last_updated_by = '$user_id',
                     last_updated_date = NOW()
                 WHERE id = '$razorpayPaymentId'"
            );
    
            if (!$update) {
                $this->sendErrorResponse(
                    mysqli_error($this->db)
                );
            }
    
            /*
             * Insert refund log
             */
            $log = mysqli_query(
                $this->db,
                "INSERT INTO sbt_razorpay_payment_logs
                (
                    payment_id,
                    status,
                    user_id,
                    user_type
                )
                VALUES
                (
                    '$razorpayPaymentId',
                    'REFUNDED',
                    '$user_id',
                    '$user'
                )"
            );
    
            if (!$log) {
                $this->sendErrorResponse(
                    mysqli_error($this->db)
                );
            }
    
            $refundArray['payment_record_id'] = $razorpayPaymentId;
            $refundArray['razorpay_payment_id'] = $capturedPaymentId;
    
            $this->sendSuccessResponse(
                'refund',
                $refundArray,
                'Amount refunded successfully',
                $token_id
            );
    
        } catch (Exception $e) {
    
            $this->sendErrorResponse(
                $e->getMessage()
            );
        }
    }
    
    
    
    private function updateCompanyDefaultRm() {
        if ($this->get_request_method() != "POST") {
            $response = array(
                'success' => "0",
                'error' => "Method Not Acceptable"
            );
            $this->response($this->json($response), 406);
        }

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = preg_replace('/[^0-9]/', '', $this->_request['admin_id']);
        $defult_rm_id = isset($this->_request['defult_rm_id']) ? preg_replace('/[^0-9,]/', '', $this->_request['defult_rm_id']) : '';

        try {
            if ($admin_id == '') {
                $response = array('success' => "0", 'error' => 'Company id is required');
                $this->response($this->json($response), 200);
            }

            $rm_ids = array();
            foreach (explode(',', $defult_rm_id) as $rm_id) {
                $rm_id = trim($rm_id);
                if ($rm_id != '' && !in_array($rm_id, $rm_ids)) {
                    $rm_ids[] = $rm_id;
                }
            }
            $defult_rm_id = implode(',', $rm_ids);

            $companySql = mysqli_query($this->db, "SELECT id FROM admins WHERE id = '$admin_id' AND is_deleted = 0 LIMIT 1");
            if (!$companySql || mysqli_num_rows($companySql) == 0) {
                $response = array('success' => "0", 'error' => 'Company not found');
                $this->response($this->json($response), 200);
            }

            if ($defult_rm_id != '') {
                $rmSql = mysqli_query($this->db, "SELECT COUNT(id) `rm_count` FROM taxivaxi_admins WHERE FIND_IN_SET(id, '$defult_rm_id')");
                if (!$rmSql) {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
                $rmCount = mysqli_fetch_array($rmSql, MYSQLI_ASSOC);
                if (intval($rmCount['rm_count']) != count($rm_ids)) {
                    $response = array('success' => "0", 'error' => 'Invalid RM selected');
                    $this->response($this->json($response), 200);
                }
            }

            mysqli_query($this->db, "UPDATE admins SET default_rm_id = '$defult_rm_id',last_modified_by=$auth_id WHERE id = '$admin_id'");

            if (!mysqli_error($this->db)) {
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => array(
                        'admin_id' => $admin_id,
                        'default_rm_id' => $defult_rm_id,
                        'message' => "Default RM updated successfully"
                    )
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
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
    
    private function getOperationAgentEmailPendingDirect($auth_id, $from_date = '', $to_date = '', $include_email_pending_details = 0) {
        $auth_id = (int)$auth_id;
        if ($auth_id <= 0) {
            return null;
        }

        $from_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from_date) ? (string)$from_date : date('Y-m-01');
        $to_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to_date) ? (string)$to_date : date('Y-m-d');
        if ($from_date > $to_date) {
            $tmp = $from_date;
            $from_date = $to_date;
            $to_date = $tmp;
        }

        $fromEsc = mysqli_real_escape_string($this->db, $from_date);
        $toEsc = mysqli_real_escape_string($this->db, $to_date);
        $db = $this->db;
        $countSql = function($query) use ($db) {
            if (!$db) {
                return 0;
            }
            $sql = mysqli_query($db, $query);
            if (!$sql) {
                return 0;
            }
            $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            mysqli_free_result($sql);
            return (int)($row['cnt'] ?? 0);
        };

        $taxiAgentExpr = "IFNULL(NULLIF(b.last_assigned_by, 0), b.assigned_by)";
        $hotelAgentExpr = "IFNULL(NULLIF(b.last_assigned_by, 0), IFNULL(NULLIF(b.assigned_by, 0), b.taxivaxi_user_id))";
        $emailPending = array(
            'taxi' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
            'bus' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
            'train' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
            'flight' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
            'hotel' => array('booking_email_pending' => 0, 'cancellation_email_pending' => 0),
        );

        $emailPending['taxi']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND b.admin_id != 1 AND $taxiAgentExpr = '$auth_id' AND b.assign_date >= '$fromEsc' AND b.assign_date < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND (b.booking_email = '' OR b.booking_email IS NULL)");
        $emailPending['taxi']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND $taxiAgentExpr = '$auth_id' AND b.assign_date >= '$fromEsc' AND b.assign_date < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL)");

        $emailPending['bus']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM bus_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND b.admin_id != 1 AND b.last_assign_by = '$auth_id' AND COALESCE(b.taxivaxi_assign_time, b.last_assign_time) >= '$fromEsc' AND COALESCE(b.taxivaxi_assign_time, b.last_assign_time) < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND (b.booking_email = '' OR b.booking_email IS NULL)");
        $emailPending['bus']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM bus_bookings b WHERE b.admin_id != 76 AND b.last_assign_by = '$auth_id' AND COALESCE(b.taxivaxi_assign_time, b.last_assign_time) >= '$fromEsc' AND COALESCE(b.taxivaxi_assign_time, b.last_assign_time) < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL)");

        $emailPending['train']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM train_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND b.admin_id != 1 AND b.last_assign_by = '$auth_id' AND b.taxivaxi_assign_time >= '$fromEsc' AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND (b.booking_email = '' OR b.booking_email IS NULL)");
        $emailPending['train']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM train_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND b.last_assign_by = '$auth_id' AND b.taxivaxi_assign_time >= '$fromEsc' AND b.taxivaxi_assign_time < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL)");

        $emailPending['flight']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM flight_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND b.last_assigned_by = '$auth_id' AND COALESCE(b.taxivaxi_assign_time, b.booking_datetime) >= '$fromEsc' AND COALESCE(b.taxivaxi_assign_time, b.booking_datetime) < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND (b.booking_email = '' OR b.booking_email IS NULL)");
        $emailPending['flight']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM flight_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND b.last_assigned_by = '$auth_id' AND COALESCE(b.taxivaxi_assign_time, b.booking_datetime) >= '$fromEsc' AND COALESCE(b.taxivaxi_assign_time, b.booking_datetime) < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL)");

        $emailPending['hotel']['booking_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM hotel_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND b.admin_id != 1 AND $hotelAgentExpr = '$auth_id' AND COALESCE(b.taxivaxi_assign_time, b.booking_date) >= '$fromEsc' AND COALESCE(b.taxivaxi_assign_time, b.booking_date) < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND (b.booking_email = '' OR b.booking_email IS NULL)");
        $emailPending['hotel']['cancellation_email_pending'] = $countSql("SELECT COUNT(*) AS cnt FROM hotel_bookings b WHERE b.is_assign = 1 AND b.admin_id != 76 AND $hotelAgentExpr = '$auth_id' AND COALESCE(b.taxivaxi_assign_time, b.booking_date) >= '$fromEsc' AND COALESCE(b.taxivaxi_assign_time, b.booking_date) < DATE_ADD('$toEsc', INTERVAL 1 DAY) AND b.status_auth_taxivaxi = 2 AND (b.cancelled_email = '' OR b.cancelled_email IS NULL)");

        $response = array('email_pending' => $emailPending);
        if (!empty($include_email_pending_details)) {
            $response['email_pending_details'] = array();
        }
        return $response;
    }
    
    
    function getClientEmployeeMandatoryFields($admin_id, $has_booking_restrict_asper_policies = 0) {
        $admin_id = (int) $admin_id;
        $allowed_fields = array('employee_id', 'position', 'department');

        $sql = mysqli_query(
            $this->db,
            "SELECT mandatory_fields FROM client_employee_mandatory_fields
            WHERE admin_id = '$admin_id' AND is_active = 1 LIMIT 1"
        );

        if ($sql && mysqli_num_rows($sql) > 0) {
            $setting = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $fields = json_decode($setting['mandatory_fields'], true);
            $mandatory_fields = array();

            if (is_array($fields)) {
                foreach ($fields as $field) {
                    $field = trim((string) $field);
                    if (in_array($field, $allowed_fields) && !in_array($field, $mandatory_fields)) {
                        $mandatory_fields[] = $field;
                    }
                }
            }

            return $mandatory_fields;
        }

        if ((int) $has_booking_restrict_asper_policies === 1) {
            return array('employee_id', 'position', 'department');
        }

        return array();
    }
    
  
}

// Initiiate Library
$api = new API();
$api->processApi();

