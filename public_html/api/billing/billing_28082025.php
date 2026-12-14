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
require_once __DIR__ . '/billing_recent_apis.php';
// require_once('../phpMailer/class.phpmailer.php');


class Billing extends REST {

    use BillingRecentApis;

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
    
    
    
    public function createBillHTML($rlt)
    {
        $html = '<!DOCTYPE html>
		<html>
		<head>
			<title>Proforma Invoice</title>

		</head>
		<body style="font-family: Arial;">

                    <div style="font-size:9px;">
                        <!--<table border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                                <tr>
                                    <td colspan="4">
                                            <img src="taxi-head-format.png">
                                    </td>
                                </tr>
                            </tbody>
                        </table>-->

                        <div style="border-left: 1px solid #444;border-right: 1px solid #444;border-bottom: 1px solid #444;">
                            <table border="1" width="100%" cellspacing="0" cellpadding="3" style="border-left: 0px solid #fff;border-right: 0px solid #fff;">
				<tbody>
                                    <tr align="center">
                                        <td colspan="4">
                                            <p style="font-size: 14px;font-weight: 600;text-transform: uppercase;margin: 3px 0;">INVOICE</p>
                                        </td>
                                    </tr>

                                    <tr>
					<td width="50%" style="border-right: 1px solid #444;">
                                            <table width="100%" style="">
						<tbody>
                                                    <tr>
                                                        <th align="left" width="40%;">BILLED BY : </th>
                                                        <td width="60%;">BAI Infosolutions Private Limited<br>
                                                                1/1075/1/2 GF 4, Mehrauli<br>
                                                                New Delhi 110030<br>
                                                                India
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="40%;">BILL DATE : </th>
                                                        <td width="60%;">' . date('d-m-Y', strtotime($rlt['bill_date'])) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="40%;">BILL NUMBER : </th>
                                                        <td width="60%;">' . $rlt['bill_reference_no'] . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="40%;">GSTIN : </th>
                                                        <td width="60%;">07AAGCB3556P1Z7</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="40%;">Pan Number : </th>
                                                        <td>AAGCB3556P</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="40%;">CIN Number : </th>
                                                        <td width="60%;">U72200DL2015PTC283027</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>

                                        <td width="50%">
                                            <table width="100%" style="">
                                                <tbody>
                                                    <tr>
                                                        <th align="left" width="40%;">BILL TO : </th>
                                                        <td width="60%;">' . $rlt['billing_entity'] . '<br>
                                                        ' . $rlt['billing_address'] . '
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="40%;">GSTIN : </th>
                                                        <td width="60%;">' . $rlt['gst_id'] . '
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="40%;">Booked By : </th>
                                                        <td width="60%;">' . $rlt['user_name'] . ' | ' . $rlt['user_contact'] . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="40%;">HSN/SAC Code : </th>
                                                        <td width="60%;">998559</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr align="center">
                                        <td colspan="2">
                                                <p style="margin: 3px 0;">USAGE TYPE: <b>'.$rlt['usage_type'].'</b></p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

			<div>
                            <table border="0" style="" cellpadding="0" cellspacing="0">
				<tbody>
                                    <tr>
                                        <td width="50%" style="">
                                            <table width="100%" style="padding-left:5px;">
                                                <tbody>

                                                    <tr>
                                                        <th align="left" width="50%;">Check-In Date | Time</th>
                                                        <td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="50%;">Check-Out Date | Time</th>
                                                        <td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['dep_datetime'])) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="50%;">City</th>
                                                        <td width="50%;">' . $rlt['city'] . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="50%;">No. Of Nights</th>
                                                        <td width="50%;">' . $rlt['days'] . '</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>

                                        <td width="50%">
                                            <table width="100%" style="">
                                                <tbody>
                                                    <tr>
                                                        <th align="left" width="50%;">Hotel Name</th>
                                                        <td width="50%;">' . $rlt['assigned_hotel'] . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="50%;">Room Type</th>
                                                        <td width="50%;">' . $rlt['assigned_room_type'] . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="50%;">Guest Name</th>
                                                        <td>' . $rlt['people_name'] . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th align="left" width="50%;">Guest Contact</th>
                                                        <td width="50%;">' . $rlt['people_contact'] . '</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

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
                                    <th align="left">Tarrif (Per Night) [In INR]</th>
                                    <td>' . $rlt['per_night_price'] . '</td>
                                </tr>
                                <tr>
                                    <th align="left">No. Of Nights</th>
                                    <td>' . $rlt['days'] . '</td>
                                </tr>
                                <tr>
                                    <th align="left">Total Room Price [In INR]</th>
                                    <td>' . number_format($rlt['total_ex_tax'], 2) . '</td>
                                </tr>' . $rlt['gst_html'] . $rlt['mgmt_fee_html'] . '
                                <tr>
                                    <th align="left" style="font-size: 11px;"><b>TOTAL</b></th>
                                    <td style="font-size: 11px;"><b>INR ' . number_format($rlt['sub_total'], 2) . '</b></td>
                                </tr>
                            </table>
                        </div>

                    </div>

                    <div style="">
                        <table border="0" cellpadding="2" cellspacing="0" width="100%" style="">
                            <tr>
                                    <td style="border: 1px solid #444;">For BAI Infosolutions Private Ltd</td>
                            </tr>
                            <tr>
                                    <td style="height: 40px;border-left:1px solid #444;border-right:1px solid #444;"></td>
                            </tr>
                            <tr>
                                    <td style="border-bottom: 1px solid #444;border-left:1px solid #444;border-right:1px solid #444;">Authorized Signatory</td>
                            </tr>
                        </table>
                    </div>
		</div>

            </body>
	</html>';
        
        return $html;
    }
    
    public function createBillPDF($rlt, $html)
    {
        $ref_no = $rlt['bill_reference_no'];
        $a2p_client = new Api2PdfLibrary('ed6d7938-e4a2-47fa-aaac-77a3cdb82e59');
        $api_response = $a2p_client->wkhtmltopdf_from_html($html, $inline = true, $filename = $ref_no . '.pdf');
        $api_response = json_decode(json_encode($api_response), true);
        $pdf_url = $api_response['pdf'];
        //$output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/bills/";
        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/bills/";
        $this->downloadFile($pdf_url, $output_path, $ref_no . '.pdf');
        return $output_path . $ref_no . '.pdf';
    }

    
    public function createNewBillHTML($rlt)
    {
        $bill_date = $rlt['bill_date'];
        $due_date = date('Y-m-d', strtotime($bill_date . ' +30 days'));
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>'.$rlt['head'].'</title>
        </head>
        <body style="font-family: Arial;">
            <table width="100%" cellspacing="0" cellpadding="1" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;">
                <tr>
                    <td style="padding:5px;text-align:center;">
                        <span style="text-align:center;font-size:14px;font-weight:bold;padding-left:130px">'.$rlt['head'].'<span>
                        <span style="float:right;font-size:11px;font-weight:normal;">ORIGINAL FOR RECIPIENT</span>
                    </td>
                    
                </tr>
            </table>
            <table width="100%" cellspacing="0" cellpadding="3" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;height:180px" >
                <tr>
                    <td width="50%">
                        <table>
                            <tr>
                                <td width="10%">
                                    <table>
                                        <tr>
                                            <td rowspan="7">
                                                <img src="https://corporate.taxivaxi.com/images/300x300%20bai%20logo.png" alt="BAI Logo" width="120" height="120">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="40%">
                                    <table>
                                        <tr>
                                            <td style="font-weight:bold">BAI INFOSOLUTIONS PRIVATE LIMITED</td>
                                        </tr>
                                        <tr>
                                            <td style="font-weight:bold;font-size:14px;">GSTIN ' .$rlt['gst_id']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_1']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_2']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_3']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Mobile</span> 9881102875</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Email</span> vinod@taxivaxi.com</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" style="border-left:2px solid black;">
                        
                        <table style="width:103%;margin-left:-1.5%;margin-top:-18%;height:100px;">   
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;border-bottom:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice #
                                                <span>: ' . (!empty($rlt['bill_reference_no']) ? $rlt['bill_reference_no'] : '') . '<span>
                                            </td>
                                            <td style="border-bottom:2px solid black;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice Date
                                                <span>: ' . (!empty($rlt['bill_date']) ? date('M d, Y', strtotime($rlt['bill_date'])) : '') . '<span>
                                            </td>
                                        </tr>
                                    
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Place Of Supply
                                                <span>: ' . (!empty($rlt['gst_code']) ? $rlt['gst_code'] : '') . '-' . (!empty($rlt['billing_state']) ? $rlt['billing_state'] : '') . '<span>
                                            </td>
                                            <td style="width:50%;font-size:14px;font-weight:bold;">
                                                Due Date
                                                <span>: ' . (!empty($due_date) ? date('M d, Y', strtotime($due_date)) : '') . '<span>
                                            </td>
                                        </tr>
                                        
                                   
                                        
                                   
                            
                                
                        </table>       
                            
                        
                    </td>
                </tr>
            </table>
            <table style="margin-right:1%;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td style="width:25%;border-top:2px solid black;border-right:2px solid black;">
                        <table>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Client Details:</td>
                            </tr>
                           
                            <tr>
                                <td style="font-weight:bold;">' . (!empty($rlt['billing_entity_name']) && $rlt['billing_entity_name']!= 'NA' ? $rlt['billing_entity_name'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">' . (!empty($rlt['billing_entity_gst']) && $rlt['billing_entity_gst']!= 'NA' ? 'GST ' . $rlt['billing_entity_gst'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">Contact Name ' . (!empty($rlt['billing_entity_contact_name']) && $rlt['billing_entity_contact_name']!= 'NA' ? $rlt['billing_entity_contact_name'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Billing address:</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_1']) ? $rlt['billing_entity_adddress_1'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_2']) && $rlt['billing_entity_adddress_2']!= 'NA' ? $rlt['billing_entity_adddress_2'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_3']) && $rlt['billing_entity_adddress_3']!= 'NA' ? $rlt['billing_entity_adddress_3'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">Ph. ' . (!empty($rlt['billing_entity_contact_no']) && $rlt['billing_entity_contact_no']!= 'NA' ? $rlt['billing_entity_contact_no'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_contact_email']) && $rlt['billing_entity_contact_email']!= 'NA' ? $rlt['billing_entity_contact_email'] : '') . '</td>
                            </tr>
                        </table>
                    </td>
                    <td width="25%">
                        <table style="width:101.8%;padding-left:5px;margin-left:-0.8%;margin-top:-90px;border-top:2px solid black;height:300px" >
                            <tr>
                                <td>
                                    <div style="width:100%;margin-top:-140px;" >
                                        <span style="font-size:14px;font-weight:bold;">Shipping address:</span><br>
                                        <span style="font-size:14px;">' . (!empty($rlt['billing_address_line1']) ? $rlt['billing_address_line1'] : '') . '</span><br>
                                        <span style="font-size:14px;">' . (!empty($rlt['billing_address_line2']) && $rlt['billing_address_line2']!= 'NA' ? $rlt['billing_address_line2'] : '') . '</span><br>
                                        <span style="font-size:14px;">' . (!empty($rlt['billing_address_line3']) && $rlt['billing_address_line3']!= 'NA' ? $rlt['billing_address_line3'] : '') . '</span><br>
                                        <span style="font-size:14px;">Ph. ' . (!empty($rlt['contact_no']) && $rlt['contact_no']!= 'NA' ? $rlt['contact_no'] : '') . '</span><br>
                                        <span style="font-size:14px;">' . (!empty($rlt['email'])  && $rlt['email']!= 'NA' ? $rlt['email'] : '') . '</span>
                                    </div>
                                </td>
                            </tr>
                           
                       
                        </table>
                    </td>
                </tr>
            </table>
            <table style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <thead>
                    <tr>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Sr No.</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Subject / Billing Period</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Service Type</th>
                        <th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;border-right:2px solid black;">'.$rlt['reimbursement'].'</th>
                        <th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;border-right:2px solid black;">Taxable Amount</th>
                        <th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;border-right:2px solid black;">Tax Amount</th>
                        <th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom:2px solid black;">
                        <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">1</td>
                        <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($rlt['billing_period']) && $rlt['billing_period']!= 'NA' ? $rlt['billing_period'] : 'NA') . '</td>
                        <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($rlt['service_names']) && $rlt['service_names']!= 'NA' ? $rlt['service_names'] : 'NA') . '</td>
                        <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt['reimbursement_amount'], 2, '.', ',').'</td>
                        <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt['basic_value'], 2, '.', ',').'</td>
                        <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt['total_tax'], 2, '.', ',').'</td>
                        <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;">'.number_format($rlt['bill_amount'], 2, '.', ',').'</td>
                    </tr>
                    <tr></tr>
                   
                    <tr>
                        <td colspan="6" style="font-weight:bold;font-size:18px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;">Total Amount</td>
                        <td style="font-weight:bold;font-size:18px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['bill_amount'], 2, '.', ',').'</td>
                    </tr>
                    <tr>
                        <td colspan="7" style="font-size:14px;padding:10px;border-top:2px solid black;">Total Amount (in words) : </td>
                    </tr>
                </tbody>
            </table>
            <table style="border:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td width="60%">
                        <table>
                            <tr>
                                <td width="80%">
                                    <table>
                                        <tr>
                                            <td colspan="2" style="font-size:14px;font-weight:bold;">Bank Details</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Bank</td>
                                            <td style="font-size:12px;font-weight:bold;">ICICI Bank</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Account No.</td>
                                            <td style="font-size:12px;font-weight:bold;">555705000060</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">IFSC</td>
                                            <td style="font-size:12px;font-weight:bold;">ICIC0005557</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Branch</td>
                                            <td style="font-size:12px;font-weight:bold;">Gurgaon-Sector 38</td>
                                        </tr>
                                        <tr>
                                            <td colspan="2" style="font-size:12px;">BAI Infosolutions Private Limited </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="20%">
                                    <table>
                                        <tr>
                                            <td width="100%" style="font-size:12px;font-weight:bold;text-align:center">Pay using UPI:</td>
                                        </tr>
                                        <tr>
                                            <td width="100%" rowspan="4">
                                            <img src="https://corporate.taxivaxi.com/images/bai_qr_code.png" alt="BAI Logo" width="120">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="40%" style="border-left:2px solid black;">
                        <table >
                            <tr>
                                <td style="font-size:12px;"><span style="float:right;">For BAI INFOSOLUTIONS PVT. LTD.</span></td>
                            </tr>
                        </table>
                        <table style="margin-top:20%;">
                            <tr><td style="font-size:12px;"><span style="float:right;">Authorized Signatory</span></td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>';

        return $html;
    }
    
    public function createBillingWiseNewBillHTML($rlt2,$rlt)
    {
        $services = $rlt['services'];
        $bill_date = $rlt['bill_date'];
        if($rlt['payment_date']){
            $due_date = $rlt['payment_date'];
        }else{
            $due_date = date('Y-m-d', strtotime($bill_date . ' +30 days'));
        }
        
        if (!empty($rlt['billing_period'])) {
            $dates = explode(' - ', $rlt['billing_period']);
            $start_date = date('d/m/Y', strtotime($dates[0]));
            $end_date = date('d/m/Y', strtotime($dates[1]));
            
            $billing_period =  $start_date . ' to ' . $end_date;
        }
        
        $totalAmount = $rlt2['sub_total'];
        
        $totawrd = $this->numberToWords($totalAmount);
        
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>'.$rlt['head'].'</title>
            <style>
            .page-break {
                page-break-after: always;
            }
            </style>
        </head>
        <body style="font-family: Arial;">
            <table width="100%" cellspacing="0" cellpadding="1" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;">
                <tr>
                    <td style="padding:5px;text-align:center;">
                        <span style="text-align:center;font-size:14px;font-weight:bold;padding-left:130px">'.$rlt['head'].'<span>
                        <span style="float:right;font-size:11px;font-weight:normal;">ORIGINAL FOR RECIPIENT</span>
                    </td>
                    
                </tr>
            </table>
            <table width="100%" cellspacing="0" cellpadding="3" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;height:180px" >
                <tr>
                    <td width="50%">
                        <table>
                            <tr>
                                <td width="10%">
                                    <table>
                                        <tr>
                                            <td rowspan="7">
                                                <img src="https://corporate.taxivaxi.com/images/300x300%20bai%20logo.png" alt="BAI Logo" width="120" height="120">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="40%">
                                    <table>
                                        <tr>
                                            <td style="font-weight:bold">BAI INFOSOLUTIONS PRIVATE LIMITED</td>
                                        </tr>
                                        <tr>
                                            <td style="font-weight:bold;font-size:14px;">GSTIN ' .$rlt['gst_id']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_1']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_2']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_3']. '</td>
                                        </tr>
                                        <!--<tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Mobile</span> 9625541655</td>
                                        </tr>-->
                                        <tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Email</span> accounts@cotrav.co</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" style="border-left:2px solid black;">
                        
                        <table style="width:103%;margin-left:-1.5%;margin-top:-18%;height:100px;">   
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;border-bottom:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice #
                                                <span>:' . (!empty($rlt2['bill_reference_no']) ? $rlt2['bill_reference_no'] : '') . ' <span>
                                            </td>
                                            <td style="border-bottom:2px solid black;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice Date
                                                <span>: ' . (!empty($rlt['bill_date']) ? date('M d, Y', strtotime($rlt['bill_date'])) : '') . '<span>
                                            </td>
                                        </tr>
                                    
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Place Of Supply 
                                                <span>: ' . (!empty($rlt['entity_state_id']) ? $rlt['entity_state_id'] : '') . '-' . (!empty($rlt['billing_state_name']) ? $rlt['billing_state_name'] : '') . '<span>
                                            </td>
                                            <td style="width:50%;font-size:14px;font-weight:bold;">';
                                            // if($rlt['admin_id'] != '84' ){
                                            //     $html .='Due Date <span>:  ' . (!empty($due_date) ? date('M d, Y', strtotime($due_date)) : '') . ' <span>';
                                            // }
                                           $html .=' </td>
                                        </tr>
                                        
                                   
                                        
                                   
                            
                                
                        </table>       
                            
                        
                    </td>
                </tr>
            </table>
            <table style="margin-right:1%;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td style="width:25%;border-top:2px solid black;border-right:2px solid black;">
                        <table>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Client Details:</td>
                            </tr>
                            
                            <tr>
                                <td style="font-weight:bold;">' . (!empty($rlt['billing_entity_name']) && $rlt['billing_entity_name']!= 'NA' ? $rlt['billing_entity_name'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">' . (!empty($rlt['billing_entity_gst']) && $rlt['billing_entity_gst'] != 'NA' ? 'GST ' . $rlt['billing_entity_gst'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Billing address:</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_1']) ? $rlt['billing_entity_adddress_1'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_2']) && $rlt['billing_entity_adddress_2'] != 'NA' ? $rlt['billing_entity_adddress_2'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_3']) && $rlt['billing_entity_adddress_3'] != 'NA' ? $rlt['billing_entity_adddress_3'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">Ph. ' . (!empty($rlt['billing_entity_contact_no']) && $rlt['billing_entity_contact_no'] != 'NA' ? $rlt['billing_entity_contact_no'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_contact_email']) && $rlt['billing_entity_contact_email'] != 'NA' ? $rlt['billing_entity_contact_email'] : '') . '</td>
                            </tr>
                        </table>
                    </td>
                    <td width="25%">
                        <table style="width:101.8%;padding-left:5px;margin-left:-0.8%;margin-top:-90px;border-top:2px solid black;height:300px" >
                            <tr>
                                <td>
                                    <div style="width:100%;margin-top:-140px;" >
                                        <span style="font-size:14px;font-weight:bold;">Service Period:</span><br>
                                        <span style="font-size:14px;">' . (!empty($billing_period) ? $billing_period : '') . '</span><br>
                                        
                                    </div>
                                </td>
                            </tr>
                           
                       
                        </table>
                    </td>
                </tr>
            </table>
            <table style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <thead>
                    <tr>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Sr No.</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Service Type</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">SAC Code</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Subject</th>
                        <th style="padding:10px 2px;text-align:center;font-size:12px;font-weight:normal;border-right:2px solid black;">No. Of Bookings</th>';
                        if($rlt2['invoice_type'] == '1'){
                            $html .='<th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;border-right:2px solid black;">Taxable Amount</th>';
                        }
                        $html .='<th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal">Amount</th>
                    </tr>
                </thead>
                <tbody>';
                    if($rlt2['invoice_type'] == '1'){
                        
                            $html .='<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">1</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($rlt2['service']) && $rlt2['service']!= 'NA' ? $rlt2['service'] : 'NA') . ' Service</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($rlt2['sac_code']) && $rlt2['sac_code']!= 'NA' ? $rlt2['sac_code'] : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($rlt2['subject']) && $rlt2['subject']!= 'NA' ? nl2br(htmlspecialchars($rlt2['subject'])) : 'NA') . '</td>
                                <td style="text-align:center;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $rlt2['no_of_bookings'] .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt2['taxable_amount'], 2, '.', ',').'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;">'.number_format($rlt2['taxable_amount'], 2, '.', ',').'</td>
                            </tr>';
                       
                    }else{
                        
                            $html .='<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">1</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($rlt2['service']) && $rlt2['service']!= 'NA' ? $rlt2['service_name'] : 'NA') . ' Service</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($rlt2['sac_code']) && $rlt2['sac_code']!= 'NA' ? $rlt2['sac_code'] : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($rlt2['subject']) && $rlt2['subject']!= 'NA' ? nl2br(htmlspecialchars($rlt2['subject'])) : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $rlt2['no_of_bookings'] .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt2['reimbursement_amount'], 2, '.', ',').'</td>
                            </tr>';
                        
                    }
                    
                    if($rlt2['invoice_type'] == '1'){
                    
                        $html.='<tr></tr>
                        
                        <tr>
                            <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Sub Total</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['taxable_amount'], 2, '.', ',').'</td>
                        </tr>
                        
                        <tr>
                            <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Taxable Amount</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt2['taxable_amount'], 2, '.', ',').'</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;"></td>
                        
                        </tr>';
                        
                        if($rlt['igst_amount'] > 0){
                            $html .= '<tr>
                                <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">IGST @ '. $rlt['igst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['igst_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }else if($rlt['cgst_amount'] > 0 || $rlt['sgst_amount'] > 0){
                            $html .= '<tr>
                                <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">CGST @ '. $rlt['cgst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['cgst_amount'], 2, '.', ',').'</td>
                            </tr>
                            <tr>
                                <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">SGST @ '. $rlt['cgst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['cgst_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }else{
                            if($rlt['entity_state_id'] == $rlt['gst_code']){
                                $html .= '<tr>
                                    <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">CGST @ '. $rlt['cgst_percentage'] .'</td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['cgst_amount'], 2, '.', ',').'</td>
                                </tr>
                                <tr>
                                    <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">SGST @ '. $rlt['cgst_percentage'] .'</td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['cgst_amount'], 2, '.', ',').'</td>
                                </tr>';
                            }else{
                                $html .= '<tr>
                                    <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">IGST @ '. $rlt['igst_percentage'] .'</td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['igst_amount'], 2, '.', ',').'</td>
                                </tr>';
                            }
                        }
                    }
                   
                    $html .= '<tr>
                        <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:15px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Total Amount</td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['sub_total'], 2, '.', ',').'</td>
                    </tr>
                    <tr>
                        <td colspan="8" style="font-size:14px;padding:10px;border-top:2px solid black;">Total Amount (in words) : '.$totawrd.' </td>
                    </tr>
                </tbody>
            </table>
            <table style="border:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td width="60%">
                        <table>
                            <tr>
                                <td width="80%">
                                    <table>
                                        <tr>
                                            <td colspan="2" style="font-size:14px;font-weight:bold;">Bank Details</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Beneficiary Name</td>
                                            <td style="font-size:12px;font-weight:bold;">BAI Infosolutions Private Limited </td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Bank Name</td>
                                            <td style="font-size:12px;font-weight:bold;">ICICI Bank</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Account Number</td>
                                            <td style="font-size:12px;font-weight:bold;">555705000060</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">IFSC</td>
                                            <td style="font-size:12px;font-weight:bold;">ICIC0005557</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Branch</td>
                                            <td style="font-size:12px;font-weight:bold;">Gurgaon-Sector 38</td>
                                        </tr>
                                        
                                    </table>
                                </td>
                                <td width="20%">
                                    <table>
                                        <tr>
                                            <td width="100%" style="font-size:12px;font-weight:bold;text-align:center"></td>
                                        </tr>
                                        <tr>
                                            <td width="100%" rowspan="4">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="40%" style="border-left:2px solid black;">
                        <table >
                            <tr>
                                <td style="font-size:12px;"><span style="float:right;">For BAI INFOSOLUTIONS PVT. LTD.</span></td>
                            </tr>
                        </table>
                        <table style="margin-top:20%;">
                            <tr><td style="font-size:12px;"><span style="float:right;">Authorized Signatory</span></td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>';

        return $html;
    }

    public function createServiceNewBillHTML($rlt)
    {
        $services = $rlt['services'];
        $bill_date = $rlt['bill_date'];
        if($rlt['payment_date']){
            $due_date = $rlt['payment_date'];
        }else{
            $due_date = date('Y-m-d', strtotime($bill_date . ' +30 days'));
        }
        
        if (!empty($rlt['billing_period'])) {
            $dates = explode(' - ', $rlt['billing_period']);
            $start_date = date('d/m/Y', strtotime($dates[0]));
            $end_date = date('d/m/Y', strtotime($dates[1]));
            
            $billing_period =  $start_date . ' to ' . $end_date;
        }
        
        $totalAmount = $rlt['total_amount'];
        
        $totawrd = $this->numberToWords($totalAmount);
        
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>'.$rlt['head'].'</title>
            <style>
            .page-break {
                page-break-after: always;
            }
            </style>
        </head>
        <body style="font-family: Arial;">
            <table width="100%" cellspacing="0" cellpadding="1" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;">
                <tr>
                    <td style="padding:5px;text-align:center;">
                        <span style="text-align:center;font-size:14px;font-weight:bold;padding-left:130px">'.$rlt['head'].'<span>
                        <span style="float:right;font-size:11px;font-weight:normal;">ORIGINAL FOR RECIPIENT</span>
                    </td>
                    
                </tr>
            </table>
            <table width="100%" cellspacing="0" cellpadding="3" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;height:180px" >
                <tr>
                    <td width="50%">
                        <table>
                            <tr>
                                <td width="10%">
                                    <table>
                                        <tr>
                                            <td rowspan="7">
                                                <img src="https://corporate.taxivaxi.com/images/300x300%20bai%20logo.png" alt="BAI Logo" width="120" height="120">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="40%">
                                    <table>
                                        <tr>
                                            <td style="font-weight:bold">BAI INFOSOLUTIONS PRIVATE LIMITED</td>
                                        </tr>
                                        <tr>
                                            <td style="font-weight:bold;font-size:14px;">GSTIN ' .$rlt['gst_id']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_1']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_2']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_3']. '</td>
                                        </tr>
                                        <!--<tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Mobile</span> 9625541655</td>
                                        </tr>-->
                                        <tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Email</span> accounts@cotrav.co</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" style="border-left:2px solid black;">
                        
                        <table style="width:103%;margin-left:-1.5%;margin-top:-18%;height:100px;">   
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;border-bottom:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice #
                                                <span>:' . (!empty($rlt['bill_reference_no']) ? $rlt['bill_reference_no'] : '') . ' <span>
                                            </td>
                                            <td style="border-bottom:2px solid black;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice Date
                                                <span>: ' . (!empty($rlt['bill_date']) ? date('M d, Y', strtotime($rlt['bill_date'])) : '') . '<span>
                                            </td>
                                        </tr>
                                    
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Place Of Supply 
                                                <span>: ' . (!empty($rlt['entity_state_id']) ? $rlt['entity_state_id'] : '') . '-' . (!empty($rlt['billing_state_name']) ? $rlt['billing_state_name'] : '') . '<span>
                                            </td>
                                            <td style="width:50%;font-size:14px;font-weight:bold;">';
                                            // if($rlt['admin_id'] != '84' ){
                                            //     $html .='Due Date <span>:  ' . (!empty($due_date) ? date('M d, Y', strtotime($due_date)) : '') . ' <span>';
                                            // }
                                           $html .=' </td>
                                        </tr>
                                        
                                   
                                        
                                   
                            
                                
                        </table>       
                            
                        
                    </td>
                </tr>
            </table>
            <table style="margin-right:1%;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td style="width:25%;border-top:2px solid black;border-right:2px solid black;">
                        <table>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Client Details:</td>
                            </tr>
                           
                            <tr>
                                <td style="font-weight:bold;">' . (!empty($rlt['billing_entity_name']) && $rlt['billing_entity_name']!= 'NA' ? $rlt['billing_entity_name'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">' . (!empty($rlt['billing_entity_gst']) && $rlt['billing_entity_gst'] != 'NA' ? 'GST ' . $rlt['billing_entity_gst'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Billing address:</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_1']) ? $rlt['billing_entity_adddress_1'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_2']) && $rlt['billing_entity_adddress_2'] != 'NA' ? $rlt['billing_entity_adddress_2'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_3']) && $rlt['billing_entity_adddress_3'] != 'NA' ? $rlt['billing_entity_adddress_3'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">Ph. ' . (!empty($rlt['billing_entity_contact_no']) && $rlt['billing_entity_contact_no'] != 'NA' ? $rlt['billing_entity_contact_no'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_contact_email']) && $rlt['billing_entity_contact_email'] != 'NA' ? $rlt['billing_entity_contact_email'] : '') . '</td>
                            </tr>
                        </table>
                    </td>
                    <td width="25%">
                        <table style="width:101.8%;padding-left:5px;margin-left:-0.8%;margin-top:-90px;border-top:2px solid black;height:300px" >
                            <tr>
                                <td>
                                    <div style="width:100%;margin-top:-140px;" >
                                        <span style="font-size:14px;font-weight:bold;">Service Period:</span><br>
                                        <span style="font-size:14px;">' . (!empty($billing_period) ? $billing_period : '') . '</span><br>
                                        
                                    </div>
                                </td>
                            </tr>
                           
                       
                        </table>
                    </td>
                </tr>
            </table>
            <table style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <thead>
                    <tr>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Sr No.</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Service Type</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">SAC Code</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Subject</th>
                        <th style="padding:10px 2px;text-align:center;font-size:12px;font-weight:normal;border-right:2px solid black;">No. Of Bookings</th>';
                        if($rlt['reimbursement_amounts'] > 0){
                            $html .='<th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;border-right:2px solid black;">'.$rlt['reimbursement'].'</th>';
                        }
                        $html .='<th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;border-right:2px solid black;">Taxable Amount</th>
                        <th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal">Amount</th>
                    </tr>
                </thead>
                <tbody>';
                    if($rlt['reimbursement_amounts'] > 0){
                        foreach($services as $index => $service){
                            $html .='<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.($index + 1).'</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($service['service_name']) && $service['service_name']!= 'NA' ? $service['service_name'] : 'NA') . ' Service</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($service['sac_code']) && $service['sac_code']!= 'NA' ? $service['sac_code'] : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($service['subject']) && $service['subject']!= 'NA' ? nl2br(htmlspecialchars($service['subject'])) : 'NA') . '</td>
                                <td style="text-align:center;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $service['no_of_bookings'] .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($service['reimbursement_amount'], 2, '.', ',').'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($service['taxable_amount'], 2, '.', ',').'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;">'.number_format($service['sub_total'], 2, '.', ',').'</td>
                            </tr>';
                        }
                    }else{
                        foreach($services as $index => $service){
                            $html .='<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.($index + 1).'</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($service['service_name']) && $service['service_name']!= 'NA' ? $service['service_name'] : 'NA') . ' Service</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($service['sac_code']) && $service['sac_code']!= 'NA' ? $service['sac_code'] : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($service['subject']) && $service['subject']!= 'NA' ? nl2br(htmlspecialchars($service['subject'])) : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $service['no_of_bookings'] .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($service['taxable_amount'], 2, '.', ',').'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;">'.number_format($service['sub_total'], 2, '.', ',').'</td>
                            </tr>';
                        }
                    }
                    
                    $html.='<tr></tr>
                    
                    <tr>
                        <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Sub Total</td>
                        <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                        <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['sub_total'], 2, '.', ',').'</td>
                    </tr>
                    
                    <tr>
                        <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Taxable Amount</td>
                        <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt['taxable_amount'], 2, '.', ',').'</td>
                        <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;"></td>
                    
                    </tr>';
                    
                    if($rlt['igst_amount'] > 0){
                        $html .= '<tr>
                            <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">IGST @ '. $rlt['igst_percentage'] .'</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['igst_amount'], 2, '.', ',').'</td>
                        </tr>';
                    }else if($rlt['cgst_amount'] > 0 || $rlt['sgst_amount'] > 0){
                        $html .= '<tr>
                            <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">CGST @ '. $rlt['cgst_percentage'] .'</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['cgst_amount'], 2, '.', ',').'</td>
                        </tr>
                        <tr>
                            <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">SGST @ '. $rlt['cgst_percentage'] .'</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['cgst_amount'], 2, '.', ',').'</td>
                        </tr>';
                    }else{
                        if($rlt['entity_state_id'] == $rlt['gst_code']){
                            $html .= '<tr>
                                <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">CGST @ '. $rlt['cgst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['cgst_amount'], 2, '.', ',').'</td>
                            </tr>
                            <tr>
                                <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">SGST @ '. $rlt['cgst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['cgst_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }else{
                            $html .= '<tr>
                                <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">IGST @ '. $rlt['igst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['igst_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }
                    }
                   
                    $html .= '<tr>
                        <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:15px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Total Amount</td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['total_amount'], 2, '.', ',').'</td>
                    </tr>
                    <tr>
                        <td colspan="8" style="font-size:14px;padding:10px;border-top:2px solid black;">Total Amount (in words) : '.$totawrd.' </td>
                    </tr>
                </tbody>
            </table>
            <table style="border:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td width="60%">
                        <table>
                            <tr>
                                <td width="80%">
                                    <table>
                                        <tr>
                                            <td colspan="2" style="font-size:14px;font-weight:bold;">Bank Details</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Beneficiary Name</td>
                                            <td style="font-size:12px;font-weight:bold;">BAI Infosolutions Private Limited </td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Bank Name</td>
                                            <td style="font-size:12px;font-weight:bold;">ICICI Bank</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Account Number</td>
                                            <td style="font-size:12px;font-weight:bold;">555705000060</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">IFSC</td>
                                            <td style="font-size:12px;font-weight:bold;">ICIC0005557</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Branch</td>
                                            <td style="font-size:12px;font-weight:bold;">Gurgaon-Sector 38</td>
                                        </tr>
                                        
                                    </table>
                                </td>
                                <td width="20%">
                                    <table>
                                        <tr>
                                            <td width="100%" style="font-size:12px;font-weight:bold;text-align:center"></td>
                                        </tr>
                                        <tr>
                                            <td width="100%" rowspan="4">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="40%" style="border-left:2px solid black;">
                        <table >
                            <tr>
                                <td style="font-size:12px;"><span style="float:right;">For BAI INFOSOLUTIONS PVT. LTD.</span></td>
                            </tr>
                        </table>
                        <table style="margin-top:20%;">
                            <tr><td style="font-size:12px;"><span style="float:right;">Authorized Signatory</span></td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>';

        return $html;
    }
    
    public function createReimbursementServiceNewBillHTML($rlt)
    {
        $services = $rlt['services'];
        $bill_date = $rlt['bill_date'];
        if($rlt['payment_date']){
            $due_date = $rlt['payment_date'];
        }else{
            $due_date = date('Y-m-d', strtotime($bill_date . ' +30 days'));
        }
        
        if (!empty($rlt['billing_period'])) {
            $dates = explode(' - ', $rlt['billing_period']);
            $start_date = date('d/m/Y', strtotime($dates[0]));
            $end_date = date('d/m/Y', strtotime($dates[1]));
            
            $billing_period =  $start_date . ' to ' . $end_date;
        }
        
        $totalAmount = 0;

        if (!empty($services) && is_array($services)) {
            foreach ($services as $service) {
                $totalAmount += (float)($service['reimbursement_amount'] ?? 0);
            }
        }
        
        // $totalAmount = $rlt['total_amount'];
        
        $totawrd = $this->numberToWords($totalAmount);
        
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>REIMBURSERMENT INVOICE</title>
            <style>
        body{
            font-family: Arial;
            position: relative;
            min-height: 1000px;
            padding-bottom: 60px;
        }
        .page-break{
            page-break-after: always;
        }

        .invoice-footer{
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            padding-top: 8px;
        }
    </style>
        </head>
        <body style="font-family: Arial;">
            <table width="100%" cellspacing="0" cellpadding="1" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;">
                <tr>
                    <td style="padding:5px;text-align:center;">
                        <span style="text-align:center;font-size:14px;font-weight:bold;padding-left:130px">REIMBURSERMENT INVOICE<span>
                        <span style="float:right;font-size:11px;font-weight:normal;">ORIGINAL FOR RECIPIENT</span>
                    </td>
                    
                </tr>
            </table>
            <table width="100%" cellspacing="0" cellpadding="3" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;height:180px" >
                <tr>
                    <td width="50%">
                        <table>
                            <tr>
                                <td width="10%">
                                    <table>
                                        <tr>
                                            <td rowspan="7">
                                                <img src="https://corporate.taxivaxi.com/images/300x300%20bai%20logo.png" alt="BAI Logo" width="120" height="120">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="40%">
                                    <table>
                                        <tr>
                                            <td style="font-weight:bold">BAI INFOSOLUTIONS PRIVATE LIMITED</td>
                                        </tr>
                                        <tr>
                                            <td style="font-weight:bold;font-size:14px;">GSTIN ' .$rlt['gst_id']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_1']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_2']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_3']. '</td>
                                        </tr>
                                        <!--<tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Mobile</span> 9625541655</td>
                                        </tr>-->
                                        <tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Email</span> accounts@cotrav.co</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" style="border-left:2px solid black;">
                        
                        <table style="width:103%;margin-left:-1.5%;margin-top:-18%;height:100px;">   
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;border-bottom:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice #
                                                <span>:' . (!empty($rlt['reimbursement_invoice_id']) ? $rlt['reimbursement_invoice_id'] : '') . ' <span>
                                            </td>
                                            <td style="border-bottom:2px solid black;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice Date
                                                <span>: ' . (!empty($rlt['bill_date']) ? date('M d, Y', strtotime($rlt['bill_date'])) : '') . '<span>
                                            </td>
                                        </tr>
                                    
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Place Of Supply 
                                                <span>: ' . (!empty($rlt['entity_state_id']) ? $rlt['entity_state_id'] : '') . '-' . (!empty($rlt['billing_state_name']) ? $rlt['billing_state_name'] : '') . '<span>
                                            </td>
                                            <td style="width:50%;font-size:14px;font-weight:bold;">';
                                            // if($rlt['admin_id'] != '84' ){
                                            //     $html .='Due Date <span>:  ' . (!empty($due_date) ? date('M d, Y', strtotime($due_date)) : '') . ' <span>';
                                            // }
                                           $html .=' </td>
                                        </tr>
                                        
                                   
                                        
                                   
                            
                                
                        </table>       
                            
                        
                    </td>
                </tr>
            </table>
            <table style="margin-right:1%;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td style="width:25%;border-top:2px solid black;border-right:2px solid black;">
                        <table>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Client Details:</td>
                            </tr>
                            
                            <tr>
                                <td style="font-weight:bold;">' . (!empty($rlt['billing_entity_name']) && $rlt['billing_entity_name']!= 'NA' ? $rlt['billing_entity_name'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">' . (!empty($rlt['billing_entity_gst']) && $rlt['billing_entity_gst'] != 'NA' ? 'GST ' . $rlt['billing_entity_gst'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Billing address:</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_1']) ? $rlt['billing_entity_adddress_1'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_2']) && $rlt['billing_entity_adddress_2'] != 'NA' ? $rlt['billing_entity_adddress_2'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_3']) && $rlt['billing_entity_adddress_3'] != 'NA' ? $rlt['billing_entity_adddress_3'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">Ph. ' . (!empty($rlt['billing_entity_contact_no']) && $rlt['billing_entity_contact_no'] != 'NA' ? $rlt['billing_entity_contact_no'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_contact_email']) && $rlt['billing_entity_contact_email'] != 'NA' ? $rlt['billing_entity_contact_email'] : '') . '</td>
                            </tr>
                        </table>
                    </td>
                    <td width="25%">
                        <table style="width:101.8%;padding-left:5px;margin-left:-0.8%;margin-top:-90px;border-top:2px solid black;height:300px" >
                            <tr>
                                <td>
                                    <div style="width:100%;margin-top:-140px;" >
                                        <span style="font-size:14px;font-weight:bold;">Service Period:</span><br>
                                        <span style="font-size:14px;">' . (!empty($billing_period) ? $billing_period : '') . '</span><br>
                                        
                                    </div>
                                </td>
                            </tr>
                           
                       
                        </table>
                    </td>
                </tr>
            </table>
            <table style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <thead>
                    <tr>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Sr No.</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Service Type</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Subject</th>
                        <th style="padding:10px 2px;text-align:center;font-size:12px;font-weight:normal;border-right:2px solid black;">No.</th>
                        <th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal">Amount</th>
                    </tr>
                </thead>
                <tbody>';
                foreach($services as $index => $service){
                        $html .= '<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.($index + 1).'</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($service['service_name']) && $service['service_name']!= 'NA' ? $service['service_name'] : 'NA') . ' Service</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($service['subject']) && $service['subject']!= 'NA' ? nl2br(htmlspecialchars($service['subject'])) : 'NA') . '</td>
                                <td style="text-align:center;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $service['no_of_bookings'] .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($service['reimbursement_amount'], 2, '.', ',').'</td>
                           </tr>
                           <tr></tr>';
                }
                    
                    
                   
                    $html .= '<tr>
                        <td colspan="4" style="font-weight:bold;font-size:15px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Total Amount</td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($totalAmount, 2, '.', ',').'</td>
                    </tr>
                    <tr>
                        <td colspan="5" style="font-size:14px;padding:10px;border-top:2px solid black;">Total Amount (in words) : '.$totawrd.' </td>
                    </tr>
                </tbody>
            </table>
            <table style="border:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td width="60%">
                        <table>
                            <tr>
                                <td width="80%">
                                    <table>
                                        <tr>
                                            <td colspan="2" style="font-size:14px;font-weight:bold;">Bank Details</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Beneficiary Name</td>
                                            <td style="font-size:12px;font-weight:bold;">BAI Infosolutions Private Limited </td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Bank Name</td>
                                            <td style="font-size:12px;font-weight:bold;">ICICI Bank</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Account Number</td>
                                            <td style="font-size:12px;font-weight:bold;">555705000060</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">IFSC</td>
                                            <td style="font-size:12px;font-weight:bold;">ICIC0005557</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Branch</td>
                                            <td style="font-size:12px;font-weight:bold;">Gurgaon-Sector 38</td>
                                        </tr>
                                        
                                    </table>
                                </td>
                                <td width="20%">
                                    <table>
                                        <tr>
                                            <td width="100%" style="font-size:12px;font-weight:bold;text-align:center"></td>
                                        </tr>
                                        <tr>
                                            <td width="100%" rowspan="4">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="40%" style="border-left:2px solid black;">
                        <table >
                            <tr>
                                <td style="font-size:12px;"><span style="float:right;">For BAI INFOSOLUTIONS PVT. LTD.</span></td>
                            </tr>
                        </table>
                        <table style="margin-top:20%;">
                            <tr><td style="font-size:12px;"><span style="float:right;">Authorized Signatory</span></td></tr>
                        </table>
                    </td>
                </tr>
            </table>
            <div class="invoice-footer">
                TDS should not be deducted on reimbursement invoice
            </div>
        </body>
        </html>';

        return $html;
    }
    
    public function createNewBillPDFVoucher($rlt, $html)
    {
        $ref_no = $rlt['name'] . '_' . time();
        $folder = $rlt['foldername'];
        $a2p_client = new Api2PdfLibrary('ed6d7938-e4a2-47fa-aaac-77a3cdb82e59');
        $api_response = $a2p_client->wkhtmltopdf_from_html($html, $inline = true, $filename = $ref_no . '.pdf');
        if (is_object($api_response) && isset($api_response->pdf)) {
            $pdf_url = $api_response->pdf;
            $output_path = $_SERVER['DOCUMENT_ROOT'] . "/images/$folder/";
            $pdf_file = $output_path . $ref_no . '.pdf';
            $this->downloadFile($pdf_url, $output_path, $ref_no . '.pdf');

            $pdf_file = $this->get_image_url() . "$folder/" . $ref_no . '.pdf';
            $url =$pdf_file;
    
            return $url;
        } else {
            return null; 
        }
    }

   

    public function downloadFile($url, $toDir, $withName)
    {

        // open file in rb mode
        if ($fp_remote = fopen($url, 'rb')) {

            // local filename
            $local_file = $toDir . "/" . $withName;

            // read buffer, open in wb mode for writing
            if ($fp_local = fopen($local_file, 'wb')) {

                // read the file, buffer size 8k
                while ($buffer = fread($fp_remote, 8192)) {

                    // write buffer in  local file
                    fwrite($fp_local, $buffer);
                }

                // close local
                fclose($fp_local);
            } else {
                // could not open the local URL
                fclose($fp_remote);
                return false;
            }

            // close remote
            fclose($fp_remote);

            return true;
        } else {
            // could not open the remote URL
            return false;
        }
    }
    

    private function generateTentativeBills() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $bill_type = $this->_request['service_type'];
        $bill_ref_no = '';
        $subject = $this->_request['subject'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $assessment_code = $this->_request['assessment_code'];
        $admin_id = $this->_request['admin_id'];
        $billing_entity_id = $this->_request['billing_entity'];
        $date_type = $this->_request['date_type'];
        $taxivaxi_billing_entity = $this->_request['taxivaxi_billing_entity'];

        $only_tax_on_mgmt_fee = 0;
        $bill_amount = 0;
        $payable_amount = 0;
        $total_tax = 0;
        $tds = 0;
        $k = 0;
        $count = 0;
        $updated = 0;
        $bill_id = 0;
        $bill_reference_no = "";
        $querererer = "";
        $data_found_flag = 0;

        if ($admin_id == '1')
            $only_tax_on_mgmt_fee = 0;
        else
            $only_tax_on_mgmt_fee = 1;


        $query = "SELECT id FROM tentative_bills ORDER BY id DESC LIMIT 1";
        $sql = mysqli_query($this->db, $query);
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $bill_id = $rlt['id'] + 1;
        }
        else 
        {
            $bill_id = 1;
        }
        if (date('Ymd') == date('Ymd', strtotime($from_date)) && date('Ymd') == date('Ymd', strtotime($to_date))) {
            $from_date = '';
            $to_date = '';
        }
        $bill_reference_no = "TENTATIVE" . str_pad($bill_id, 10, "0", STR_PAD_LEFT);

        $assessment_codes_with_comma = '';
        if ($assessment_code) { // For invoice report
            $assessment_codes_with_comma = "'" . implode("', '", $assessment_code) . "'";
        }

        $query = '';
        $query1 = '';
        $query2 = '';

        try {
            $result = array();
            switch ($bill_type) {

                case '1': // Radio
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                    where b.is_invoice = 1 AND i.status = 6 AND b.tour_type = 0";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_date between '$from_date' and '$to_date'";
                                    break;
                                case '1':
                                    $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; // + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            }
                            $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date, assessment_code, subject, date_type) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', implode(', ', $assessment_code), '$subject', $date_type)");
                        }
                        break;
                    }

                case '2': // Local
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                    where b.is_invoice = 1 AND i.status = 6 AND b.tour_type = 1";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));
                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_date between '$from_date' and '$to_date'";
                                    break;
                                case '1':
                                    $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.ass_code  IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; // + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            }
                            $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code, subject, date_type) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject', $date_type)");
                        }
                        break;
                    }

                case '3': // Outstation
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                    where b.is_invoice = 1 AND i.status = 6 AND b.tour_type = 2 ";
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));
                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_date between '$from_date' and '$to_date'";
                                    break;
                                case '1':
                                    $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; // + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            }
                            $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date, billed_to_date, assessment_code, subject, date_type) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject', $date_type)");
                        }
                        break;
                    }


                case '4': // Bus
                    {
                        $query = "SELECT DISTINCT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
                                                left join billing_entities `be` ON be.entity_name = b.billing_entity
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        
                        if($billing_entity_id != "0")
                        {
                            $query .= " AND be.id = '$billing_entity_id'";
                        }
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_datetime between '$from_date' and '$to_date'";
                                    break;
                                case '1':
                                    $query .= " AND b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.assessment_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.pickup_datetime_taxivaxi desc";

                        //$response = array('success' => "0",'error' => $query);
                        //$this->response($this->json($response), 200);
                        
                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) 
                        {
                            $base_amount = 0;
                            $management_fee = 0;
                            $gst = 0;
                            $sub_total = 0;
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                            {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update bus_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /* $rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                  $rlt2['Non Taxable Amount'] = $rlt['total'];
                                  if ($rlt['is_cancelled'] == 1) {
                                  $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                  $rlt2['Non Taxable Amount'] = 0;
                                  } */
                                
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                $sub_total += $rlt2['Total'];
                                
                                array_push($result, $rlt2);
                            }
                        }

                        $tds = ($bill_amount - $total_tax) * 0.02;
                        $payable_amount = $bill_amount - $tds;
                        $from_date = date("Y-m-d", strtotime($from_date));
                        $to_date = date("Y-m-d", strtotime($to_date));
                        if ($assessment_code) {
                            $assessment_code = implode(', ', $assessment_code);
                        }
                        $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (billing_entity_id , bill_type, bill_amount, "
                                . "basic_value, management_fee, bill_reference_no, "
                                . "admin_id, invoice_count, payable_amount, outstanding_amount, tds, calculated_tds, total_tax, "
                                . "is_tax_invoice,billed_from_date,billed_to_date, assessment_code, subject, date_type, taxivaxi_billing_entity) values ('$billing_entity_id', '$bill_type', "
                                . "'$bill_amount', '$base_amount', '$management_fee', '$bill_reference_no', '$admin_id', '$count', '$payable_amount', '$payable_amount', '$tds',"
                                . "'$tds', '$total_tax', 0, '$from_date', '$to_date', '$assessment_code', '$subject', $date_type, $taxivaxi_billing_entity)");


                        break;
                    }

                case '5': // Train
                    {
                        $query = "SELECT DISTINCT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
                                                left join billing_entities `be` ON be.entity_name = b.billing_entity
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        
                        if($billing_entity_id != "0")
                        {
                            $query .= " AND be.id = '$billing_entity_id' ";
                        }
                        
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_datetime between '$from_date' and '$to_date'";
                                    break;
                                case '1':
                                    $query .= " AND b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.pickup_datetime_taxivaxi between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.assessment_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.pickup_datetime_taxivaxi desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) 
                        {
                            $base_amount = 0;
                            $management_fee = 0;
                            $gst = 0;
                            $sub_total = 0;
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                /* $rlt2['Taxable Amount'] = $rlt['taxivaxi_charge'];
                                  $rlt2['Non Taxable Amount'] = $rlt['total_ex_surcharge'] + $rlt['surcharge'];
                                  if ($rlt['is_cancelled'] == 1) {
                                  $rlt2['Taxable Amount'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
                                  $rlt2['Non Taxable Amount'] = $rlt['surcharge'];
                                  } */
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                $sub_total += $rlt2['Total'];
                                
                                array_push($result, $rlt2);
                            }

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            }
                            $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (billing_entity_id, bill_type,"
                                    . "bill_amount, basic_value, management_fee, bill_reference_no,admin_id,invoice_count,payable_amount,"
                                    . "outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,"
                                    . "billed_from_date,billed_to_date,assessment_code, subject, date_type, taxivaxi_billing_entity) "
                                    . "values ('$billing_entity_id', '$bill_type','$bill_amount', '$base_amount', '$management_fee', "
                                    . "'$bill_reference_no','$admin_id',"
                                    . "'$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', "
                                    . "0, '$from_date', '$to_date', '$assessment_code', '$subject', $date_type, $taxivaxi_billing_entity)");
                        }
                        break;
                    }

                case '6': // Hotel
                    {
                        $query = "SELECT DISTINCT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
                                                left join billing_entities `be` ON be.entity_name = b.billing_entity
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        if($billing_entity_id != "0")
                        {
                            $query .= " AND be.id = '$billing_entity_id'";
                        }
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_date between '$from_date' and '$to_date'";
                                    break;
                                case '3':
                                    $query .= " AND b.arrival_datetime between '$from_date' and '$to_date'";
                                    break;
                                case '4':
                                    $query .= " AND b.dep_datetime between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.dep_datetime between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) 
                        {
                            $base_amount = 0;
                            $management_fee = 0;
                            $gst = 0;
                            $sub_total = 0;
                            
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update hotel_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; //+ $rlt['tax_on_room'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                //$str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                //$rlt2[$str_room_tax] = $rlt['tax_on_room'];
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
                                
                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                $sub_total += $rlt2['Total'];
                                
                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            }
                            $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (billing_entity_id, bill_type,bill_amount,"
                                    . "basic_value, management_fee, bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,"
                                    . "tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,"
                                    . "billed_to_date,assessment_code, subject, date_type, taxivaxi_billing_entity) "
                                    . "values ('$billing_entity_id', '$bill_type','$bill_amount', '$base_amount', '$management_fee', '$bill_reference_no','$admin_id','$count',"
                                    . "'$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', "
                                    . "'$to_date', '$assessment_code', '$subject', $date_type, $taxivaxi_billing_entity)");
                        }
                        break;
                    }

                case '7': // Flight
                    {
                        $query = "SELECT DISTINCT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						INNER JOIN admins `a` on a.id = b.admin_id
                                                left join billing_entities `be` ON be.entity_name = b.billing_entity
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 ";
                        
                        if($billing_entity_id != "0")
                        {
                            $query .= " AND be.id = '$billing_entity_id'";
                        }
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_datetime between '$from_date' and '$to_date'";
                                    break;
                                case '1':
                                    $query .= " AND b.departure_datetime_taxivaxi between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.departure_datetime_taxivaxi between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.assessment_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.departure_datetime_taxivaxi asc";
                        
                       

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) 
                        {
                            $base_amount = 0;
                            $management_fee = 0;
                            $gst = 0;
                            $sub_total = 0;
                            
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                if ($rlt['is_invoice_cancelled'] == '1') {
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                }
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                $sub_total += $rlt2['Total'];

                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            }
                            $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (billing_entity_id, bill_type,bill_amount,"
                                    . "basic_value, management_fee, bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, "
                                    . "calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,"
                                    . "assessment_code, subject, date_type, taxivaxi_billing_entity) "
                                    . "values ('$billing_entity_id', '$bill_type','$bill_amount', '$base_amount', '$management_fee', '$bill_reference_no','$admin_id','$count',"
                                    . "'$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', "
                                    . "'$to_date', '$assessment_code', '$subject', $date_type, $taxivaxi_billing_entity)");
                        }

                        break;
                    }


                case '16': // Travel (Taxi)
                    {
                        $query = "SELECT DISTINCT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id 
                                    left join billing_entities `be` ON be.entity_name = b.billing_entity
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                    where b.is_invoice = 1 AND i.status = 6 and i.tentative_bill_id = 0";
                        
                        if($billing_entity_id != "0")
                        {
                            $query .= " AND be.id = '$billing_entity_id'";
                        }
                        
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2': //Booking Date
                                    $query .= " AND b.booking_date between '$from_date' and '$to_date'";
                                    break;
                                case '1': //Travel Date
                                    $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.pickup_datetime between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.pickup_datetime desc";
                        
                        //$response = array('success' => "0", 'error' => $query);
                        //$this->response($this->json($response), 200);

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) 
                        {
                            $base_amount = 0;
                            $management_fee = 0;
                            $extras = 0;
                            $sub_total = 0;
                            
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update invoice set status = 9, tentative_bill_id = '$bill_id' where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; // + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    //$rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    //$rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }
                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($admin_id != '1') {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'], 2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'], 2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                $sub_total += $rlt2['Total'];
                                
                                array_push($result, $rlt2);
                            }

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            }
                            $query_ins = "INSERT into tentative_bills (billing_entity_id, bill_type,bill_amount, basic_value, management_fee, bill_reference_no,admin_id,"
                                    . "invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, "
                                    . "is_tax_invoice,billed_from_date,billed_to_date,assessment_code,subject, date_type, taxivaxi_billing_entity) "
                                    . "values ('$billing_entity_id', '$bill_type','$bill_amount', '$base_amount', '$management_fee', '$bill_reference_no','$admin_id','$count',"
                                    . "'$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', "
                                    . "'$to_date', '$assessment_code','$subject', $date_type, $taxivaxi_billing_entity)";
                            //$response = array('success' => "0", 'error' => $querererer);
                            //$this->response($this->json($response), 200);

                            $sql3 = mysqli_query($this->db, $query_ins);
                        }
                        break;
                    }

                case '17': //Non-Taxi (Bus, Train and Flight together)
                    {
                        $result = array();
                        
                        $base_amount = 0;
                        $management_fee = 0;
                            
                        $query = "SELECT DISTINCT b.id, b.reference_no, b.no_of_seats,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
                                                left join billing_entities `be` ON be.entity_name = b.billing_entity
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 and i.tentative_bill_id = 0";
                        
                        if($billing_entity_id != "0")
                        {
                            $query .= " AND be.id = '$billing_entity_id'";
                        }
                        
                        if ($from_date && $to_date) {
                            $from_date1 = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date1 = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_datetime between '$from_date1' and '$to_date1'";
                                    break;
                                case '1':
                                    $query .= " AND b.pickup_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                                    break;
                                default:
                                    $query .= " AND b.pickup_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.assessment_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.pickup_datetime_taxivaxi desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update bus_invoice set status = 9, tentative_bill_id = '$bill_id' where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_bus_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
                                $rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }

                        $query1 = "SELECT DISTINCT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
                                                left join billing_entities `be` ON be.entity_name = b.billing_entity
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 and i.tentative_bill_id = 0";
                        
                        if($billing_entity_id != "0")
                        {
                            $query1 .= " AND be.id = '$billing_entity_id'";
                        }
                        
                        if ($from_date && $to_date) {
                            $from_date1 = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date1 = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query1 .= " AND b.booking_datetime between '$from_date1' and '$to_date1'";
                                    break;
                                case '1':
                                    $query1 .= " AND b.pickup_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                                    break;
                                default:
                                    $query1 .= " AND b.pickup_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query1 .= " AND b.assessment_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query1 .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query1 .= " AND b.admin_id = '$admin_id'";
                        }
                        $query1 .= " order by b.pickup_datetime_taxivaxi desc";

                        $sql = mysqli_query($this->db, $query1);

                        if (mysqli_num_rows($sql) > 0) {


                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update train_invoice set status = 9, tentative_bill_id = '$bill_id' where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        ///Flight SQL 
                        $query2 = "SELECT DISTINCT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
                                                left join billing_entities `be` ON be.entity_name = b.billing_entity
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						left join assessment_codes `ac` on b.assessment_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 and i.tentative_bill_id = 0";
                        
                        if($billing_entity_id != "0")
                        {
                            $query2 .= " AND be.id = '$billing_entity_id'";
                        }
                        
                        if ($from_date && $to_date) {
                            $from_date1 = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date1 = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query2 .= " AND b.booking_datetime between '$from_date1' and '$to_date1'";
                                    break;
                                case '1':
                                    $query2 .= " AND b.departure_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                                    break;
                                default:
                                    $query2 .= " AND b.departure_datetime_taxivaxi between '$from_date1' and '$to_date1'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query2 .= " AND b.assessment_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query2 .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query2 .= " AND b.admin_id = '$admin_id'";
                        }
                        $query2 .= " order by b.departure_datetime_taxivaxi desc";

                        $sql = mysqli_query($this->db, $query2);

                        if (mysqli_num_rows($sql) > 0) {


                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update flight_invoice set status = 9, tentative_bill_id = '$bill_id' where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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

                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Journey Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];


                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = "NA";

                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];

                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                
                                array_push($result, $rlt2);
                            }

                            $data_found_flag = 1;
                        }

                        if ($data_found_flag) {
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            } else
                                $assessment_code = '';
                            $querererer = "INSERT into tentative_bills (billing_entity_id, bill_type,bill_amount, basic_value, management_fee,"
                                    . "bill_reference_no,admin_id,invoice_count,payable_amount,"
                                    . "outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice, "
                                    . "billed_from_date, billed_to_date, assessment_code, subject, date_type, taxivaxi_billing_entity) "
                                    . "values ('$billing_entity_id', '$bill_type','$bill_amount', '$base_amount', '$management_fee', '$bill_reference_no','$admin_id',"
                                    . "'$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', "
                                    . "0, '$from_date', '$to_date', '$assessment_code', '$subject', $date_type, $taxivaxi_billing_entity)";

                            $sql3 = mysqli_query($this->db, $querererer);
                        }

                        break;
                    }

                case '18': // Hotel
                    {
                        $query = "SELECT DISTINCT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,
                        i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
                        i.is_auto_cleared_by_spoc, i.is_cancelled `is_invoice_cancelled`, i.cancellation_charge, 
                        bill.bill_reference_no, a.corporate_name, a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
                                                left join billing_entities `be` ON be.entity_name = b.billing_entity
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						left join assessment_codes `ac` on b.ass_code = ac.assessment_code
                                                where b.is_invoice = 1 AND i.status = 6 and i.tentative_bill_id = 0";
                        
                        if($billing_entity_id != "0")
                        {
                            $query .= " AND be.id = '$billing_entity_id'";
                        }
                        
                        if ($from_date && $to_date) {
                            $from_date = date("Y-m-d H:i:s", strtotime($from_date . " 00:00:00"));
                            $to_date = date("Y-m-d H:i:s", strtotime($to_date . " 23:59:59"));

                            switch ($date_type) {
                                case '2':
                                    $query .= " AND b.booking_date between '$from_date' and '$to_date'";
                                    break;
                                case '3':
                                    $query .= " AND b.arrival_datetime between '$from_date' and '$to_date'";
                                    break;
                                case '4':
                                    $query .= " AND b.dep_datetime between '$from_date' and '$to_date'";
                                    break;
                                default:
                                    $query .= " AND b.dep_datetime between '$from_date' and '$to_date'";
                                    break;
                            }
                        }
                        if ($assessment_code) { // For invoice report
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)";
                        } else {
                            if ($admin_id == '1')
                                $query .= " AND ac.has_seperate_billing = 0";
                        }
                        if ($admin_id) { // For invoice report
                            $query .= " AND b.admin_id = '$admin_id'";
                        }
                        $query .= " order by b.arrival_datetime asc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $base_amount = 0;
                            $management_fee = 0;
                            
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update hotel_invoice set status = 9, tentative_bill_id = '$bill_id' WHERE id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; //+ $rlt['tax_on_room'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                //$str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                //$rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                if ($only_tax_on_mgmt_fee == 1) {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                } else {
                                    $rlt2['Base AMT'] = round($rlt['sub_total'] - ($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room']), 2);
                                    $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax_on_room'], 2);
                                }

                                $rlt2['Total'] = $rlt['sub_total'];
                                
                                $base_amount +=  $rlt2['Base AMT'];
                                $management_fee += $rlt2['Management Fee'];
                                
                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;
                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            if ($assessment_code) {
                                $assessment_code = implode(', ', $assessment_code);
                            }
                            $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (billing_entity_id, bill_type,"
                                    . "bill_amount, basic_value, management_fee, bill_reference_no,admin_id,invoice_count,payable_amount,"
                                    . "outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,"
                                    . "billed_to_date,assessment_code, subject, date_type, taxivaxi_billing_entity) "
                                    . "values ('$billing_entity_id', '$bill_type','$bill_amount', '$base_amount', '$management_fee', '$bill_reference_no',"
                                    . "'$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', "
                                    . "0, '$from_date', '$to_date', '$assessment_code', '$subject', $date_type, $taxivaxi_billing_entity)");
                        }
                        break;
                    }
            }
            if (count($result) > 0) {

                $result = array(
                    'access_token' => $token_id,
                    'BillData' => $result,
                    'bill_reference_no' => $bill_reference_no
                );
                $success = array(
                    'success' => "1",
                    'error' => "",
                    'response' => $result,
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

    public function undoTentativeBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        $bill_type = $this->_request['bill_type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "SELECT b.*, a.billing_name, a.billing_address_line1, a.billing_address_line2, a.billing_address_line3, a.corporate_code FROM tentative_bills `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bill_id'");

        if (mysqli_num_rows($sql) > 0) 
        {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $bill_reference_no = $rlt['bill_reference_no'];
            $is_pi_generated = $rlt['is_pi_generated'];
            $is_bill_generated = $rlt['is_generated_bill'];

            if($is_bill_generated == 1)
            {
                $response = array('success' => "0",'error' => "Bill Already Generated!!! Cannot delete $bill_reference_no");
                $this->response($this->json($response), 200);
            }
            if($is_pi_generated == 1)
            {
                $response = array('success' => "0",'error' => "Proforma Invoice Already Generated!!! Cannot delete $bill_reference_no");
                $this->response($this->json($response), 200);
            }

            switch ($bill_type) {

                case '1': //taxi
                    {
                        $sql = mysqli_query($this->db, "UPDATE invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '2': //taxi
                    {
                        $sql = mysqli_query($this->db, "UPDATE invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '3': //taxi
                    {
                        $sql = mysqli_query($this->db, "UPDATE invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '4'://bus
                    {
                        $sql = mysqli_query($this->db, "UPDATE bus_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '5': {
                        $sql = mysqli_query($this->db, "UPDATE train_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '6': {
                        $sql = mysqli_query($this->db, "UPDATE hotel_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '7': {
                        $sql = mysqli_query($this->db, "UPDATE flight_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '16': //taxi
                    {
                        $sql = mysqli_query($this->db, "UPDATE invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '17': {
                        $sql = mysqli_query($this->db, "UPDATE bus_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        $sql = mysqli_query($this->db, "UPDATE train_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        $sql = mysqli_query($this->db, "UPDATE flight_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }

                case '18': {
                        $sql = mysqli_query($this->db, "UPDATE hotel_invoice SET tentative_bill_id=0, status=6 WHERE tentative_bill_id = '$bill_id'");
                        break;
                    }
            }

            $sql = mysqli_query($this->db, "DELETE FROM `tentative_bills` WHERE id = '$bill_id'");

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

    private function getBillReportTentative() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        elseif ($user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }

        $bill_type = $this->_request['bill_type'];
        $bill_id = $this->_request['bill_id'];
        $bill_reference_no = "TENTATIVE" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);

        if ($admin_id == '1')
            $only_tax_on_mgmt_fee = 0;
        else
            $only_tax_on_mgmt_fee = 1;

        try {
            $result = array();
            switch ($bill_type) {

                case '1': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }

                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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


                case '2': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }

                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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


                case '3': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }

                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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


                case '4': // Bus
                    {
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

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
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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


                case '5': // Train
                    {
                        $query = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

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
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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


                case '6': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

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
                                //$str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                //$rlt2[$str_room_tax] = $rlt['tax_on_room'];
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


                case '7': // Flight
                    {
                        $query = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1";
                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $from_date = date("Y-m-d", strtotime($from_date));
                            $to_date = date("Y-m-d", strtotime($to_date));
                            $sql3 = mysqli_query($this->db, "INSERT into tentative_bills (bill_type,bill_amount,bill_reference_no,admin_id,invoice_count,payable_amount,outstanding_amount,tds, calculated_tds, total_tax, is_tax_invoice,billed_from_date,billed_to_date,assessment_code) values ('$bill_type','$bill_amount','$bill_reference_no','$admin_id','$count','$payable_amount','$payable_amount','$tds','$tds','$total_tax', 0, '$from_date', '$to_date', '$assessment_code')");
                        }

                        break;
                    }


                case '16': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

                                    $rlt2['Kms Done'] = $rlt['kms_done'];
                                    $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
                                    $rlt2['Extra Kms'] = $rlt['extra_kms'];
                                    $rlt2['Rate Per Km'] = $rlt['km_rate'];
                                    $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
                                    $rlt2['Driver/Night Charge'] = $rlt['driver'];
                                    $rlt2['Base Price'] = $rlt['base_rate'];
                                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                    //$rlt2['Reimbursement Tax'] = $rlt['tax'];
                                    $rlt2['Extras'] = $rlt['extras'];
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    //$rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }

                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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


                case '17': // Bus Train Flight
                    {
                        //Bus SQL
                        $result = array();
                        $query = "SELECT b.id,b.reference_no, b.no_of_seats,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";
                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;

                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update bus_invoice set tentative_bill_id = '$bill_id' where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);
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
                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_bus_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
                                $rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }

                        $query1 = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1";
                        if ($bill_id) { // For invoice report
                            $query1 .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query1 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query1);

                        if (mysqli_num_rows($sql) > 0) {

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;


                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];


                                $bill_amount += doubleval($rlt['sub_total']);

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
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];

                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        ///Flight SQL 
                        $query2 = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        if ($bill_id) { // For invoice report
                            $query2 .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query2 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query2);

                        if (mysqli_num_rows($sql) > 0) {


                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;


                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];


                                $bill_amount += doubleval($rlt['sub_total']);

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

                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Journey Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];


                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = "NA";

                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];


                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }

                        if ($data_found_flag) {
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '18': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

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
                                //$str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                //$rlt2[$str_room_tax] = $rlt['tax_on_room'];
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
            }
            if (count($result) > 0) {

                $result = array(
                    'access_token' => $token_id,
                    'BillData' => $result,
                    'bill_reference_no' => $bill_reference_no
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

    private function getBillReportTentativeRebilled() {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user_type'];
        if ($user_type == 'taxivaxi')
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        elseif ($user_type == 'cadmin') {
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }

        $bill_type = $this->_request['bill_type'];
        $bill_id = $this->_request['bill_id'];
        $bill_reference_no = "TENTATIVE" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);

        $only_tax_on_mgmt_fee = 1;
        $bill_amount = 0;
        $payable_amount = 0;
        $total_tax = 0;
        $tds = 0;
        $count = 0;
        $bill_reference_no = "";
        $data_found_flag = 0;
        try {
            $result = array();
            switch ($bill_type) {


                case '1': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; // + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }

                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '2': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; // + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }

                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '3': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; // + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_datetime = $rlt['pickup_datetime'];
                                $pickup_date = explode(' ', $pickup_datetime)[0];
                                $pickup_time = explode(' ', $pickup_datetime)[1];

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
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }

                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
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

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '4': // Bus
                    {
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,p.people_name,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join people `p` on p.id = b.people_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update bus_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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

                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_bus_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
                                $rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];

                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;

                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];

                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = '0';
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];

                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                        }

                        $tds = ($bill_amount - $total_tax) * 0.02;
                        $payable_amount = $bill_amount - $tds;

                        $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");


                        break;
                    }


                case '5': // Train
                    {
                        $query = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];

                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '6': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update hotel_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; //+ $rlt['tax_on_room'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                //$str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                //$rlt2[$str_room_tax] = $rlt['tax_on_room'];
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
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '7': // Flight
                    {

                        $query = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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

                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Journey Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];


                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = '0';
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];

                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];

                                array_push($result, $rlt2);
                            }
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '16': // Taxi
                    {
                        $query = "SELECT b.id,b.reference_no,b.zone_name,
                                    b.ass_code,b.tour_type,c.name `city_name`,r.package_name, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,
                                    g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.is_cancelled, i.cancellation_charge, a.corporate_code,a.corporate_name, i.pickup_date, i.pickup_time, i.drop_date, i.drop_time
                                    from user_bookings `ub`
                                    left join bookings `b` on ub.booking_id = b.id
                                    left join admins `a` on b.admin_id = a.id
                                    left join cities `c` on b.city_id = c.id
                                    left join rates `r` on b.rate_id = r.id
                                    left join taxi_types `tt` on tt.id = b.taxi_type_id
                                    left join users `u` on u.id = ub.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join invoice `i` on i.booking_id = b.id
                                    where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; // + $rlt['tax'];
                                $bill_amount += doubleval($rlt['sub_total']);

                                $booking_datetime = $rlt['booking_date'];
                                $booking_date = explode(' ', $booking_datetime)[0];
                                $booking_time = explode(' ', $booking_datetime)[1];

                                $pickup_date = 'NA';
                                $pickup_time = 'NA';
                                $drop_date = 'NA';
                                $drop_time = 'NA';

                                if($rlt['tour_type'] == '0')
                                {
                                    $pickup_datetime = $rlt['pickup_datetime'];
                                    $pickup_date = explode(' ', $pickup_datetime)[0];
                                    $pickup_time = explode(' ', $pickup_datetime)[1];
                                }
                                else
                                {
                                    $pickup_date = $rlt['pickup_date'];
                                    $pickup_time = $rlt['pickup_time'];
                                    $drop_date = $rlt['drop_date'];
                                    $drop_time = $rlt['drop_time'];
                                }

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
                                $rlt2['Drop Date'] = $drop_date;
                                $rlt2['Drop Time'] = $drop_time;
                                

                                if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
                                    if ($rlt['tour_type'] == '1') {
                                        $rlt2['Hours Done'] = $rlt['hours_done'];
                                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
                                        $rlt2['Extra Hours'] = $rlt['extra_hours'];
                                        $rlt2['Rate per Hour'] = $rlt['hour_rate'];
                                        $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
                                    } else {
                                        $rlt2['Hours Done'] = "";
                                        $rlt2['Allowed Hours'] = "";
                                        $rlt2['Extra Hours'] = "";
                                        $rlt2['Rate per Hour'] = "";
                                        $rlt2['Extra Hour Charge'] = "";
                                    }
                                    if ($rlt['tour_type'] == '2') {
                                        $rlt2['Days Done'] = $rlt['hours_done'];
                                    } else {
                                        $rlt2['Days Done'] = "";
                                    }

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
                                } else {
                                    $rlt2['Hours Done'] = "";
                                    $rlt2['Allowed Hours'] = "";
                                    $rlt2['Extra Hours'] = "";
                                    $rlt2['Rate per Hour'] = "";
                                    $rlt2['Extra Hour Charge'] = "";
                                    $rlt2['Days Done'] = "";
                                    $rlt2['Kms Done'] = "";
                                    $rlt2['Allowed Kms'] = "";
                                    $rlt2['Extra Kms'] = "";
                                    $rlt2['Rate Per Km'] = "";
                                    $rlt2['Extra Km Charge'] = "";
                                    $rlt2['Driver/Night Charge'] = "";
                                    $rlt2['Base Price'] = "";
                                    $rlt2['Cancellation Charge'] = "";
                                    $rlt2['Reimbursement Tax'] = "";
                                    $rlt2['Extras'] = "";
                                }

                                $rlt2['Usage Charge'] = $rlt['total'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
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

                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '17': // Bus Train Flight
                    {
                        //Bus SQL
                        $result = array();
                        $query = "SELECT b.id,b.reference_no,
						b.assessment_code, b.pickup_city,b.drop_city,b.booking_datetime,b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time,ga.name `approver2_name`,sga.name `approver1_name`, b.no_of_seats,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled,
						a.corporate_name,a.corporate_code,g.zone_name
						from bus_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join bus_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1 ";
                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update bus_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                $passengers = '';
                                $sql2 = mysqli_query($this->db, "SELECT p.people_name from people `p` left join people_bus_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");

                                if (mysqli_num_rows($sql2) > 0) {
                                    // echo "Here"; die;
                                    while ($rlt4 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                                        $passengers .= $rlt4['people_name'] . ", ";
                                    }
                                }

                                $rlt2['Passengers'] = $passengers;
                                $rlt2['Tour Type'] = 'Bus';
                                $rlt2['Pickup City'] = $rlt['pickup_city'];
                                $rlt2['Drop City'] = $rlt['drop_city'];
                                $rlt2['Booking Date'] = $booking_date;
                                $rlt2['Booking Time'] = $booking_time;
                                $rlt2['Journey Date'] = $pickup_date;
                                $rlt2['Journey Time'] = $pickup_time;
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'] - $rlt['tax'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'] + $rlt['tax'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];
                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }

                        $query1 = "SELECT b.id,b.reference_no,b.assessment_code, b.from_city,b.to_city,b.booking_datetime,
						b.pickup_datetime_taxivaxi,b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_accept_time, b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.no_of_seats, 
						ga.name `approver2_name`,sga.name `approver1_name`,
						g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.cancellation_charge, i.tax,i.is_cancelled, i.total_ex_surcharge, i.surcharge,
						a.corporate_name,a.corporate_code,g.zone_name
						from train_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join train_invoice `i` on i.booking_id = b.id
						where b.is_invoice = 1";
                        if ($bill_id) { // For invoice report
                            $query1 .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query1 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query1);

                        if (mysqli_num_rows($sql) > 0) {


                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update train_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total_ex_surcharge'];
                                $rlt2['Payment Gateway Charge'] = $rlt['surcharge'];
                                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];

                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }
                        ///Flight SQL 
                        $query2 = "SELECT b.id,b.assessment_city,b.zone_name,b.departure_datetime_taxivaxi,
						b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_seats,
						b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name, a.corporate_name,
						sg.subgroup_name,u.user_name,u.user_cid,i.id as invoice_id,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
						from flight_bookings `b`
						left join admins `a` on a.id = b.admin_id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join flight_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";
                        if ($bill_id) { // For invoice report
                            $query2 .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query2 .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query2);

                        if (mysqli_num_rows($sql) > 0) {


                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update flight_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge'];
                                $bill_amount += doubleval($rlt['sub_total']);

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

                                $rlt2['Pickup City'] = $rlt['from_city'];
                                $rlt2['Drop City'] = $rlt['to_city'];
                                $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                                $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                                $rlt2['Journey Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                                $rlt2['Journey Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                                $rlt2['Tour Type'] = 'Flight';
                                $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
                                $rlt2['Ticket Price'] = $rlt['total'];
                                $rlt2['Payment Gateway Charge'] = "";
                                $rlt2['Cancellation Charge'] = "NA";

                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
                                $rlt2['Sub Total'] = $rlt['sub_total'];
                                $rlt2['Base AMT'] = round($rlt['sub_total'] - $rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['GST'] = round($rlt['taxivaxi_tax_charge'], 2);
                                $rlt2['Total'] = $rlt['sub_total'];


                                array_push($result, $rlt2);
                            }
                            $data_found_flag = 1;
                        }

                        if ($data_found_flag) {
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }


                case '18': // Hotel
                    {
                        $query = "SELECT b.id, b.zone_name,
						b.reference_no,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,
						b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
						rt.name `room_type_name`, rt2.name `room_type_name2`,
						b.status_spoc,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,ga.name `approver2_name`,
						sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.id as invoice_id,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no,a.corporate_name,a.corporate_code
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on u.id = b.user_id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on ga.id = g.authenticater_id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						left join hotel_invoice i on i.booking_id = b.id
						left join bills `bill` on i.bill_id = bill.id
						where b.is_invoice = 1 ";

                        if ($bill_id) { // For invoice report
                            $query .= " AND i.tentative_bill_id = '$bill_id'";
                        }
                        $query .= " order by b.id desc";

                        $sql = mysqli_query($this->db, $query);

                        if (mysqli_num_rows($sql) > 0) {
                            $result = array();

                            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                                $bid = $rlt['id'];

                                $count++;
                                $sub_total = $rlt['sub_total'];
                                $invoice_id = $rlt['invoice_id'];
                                $sql2 = mysqli_query($this->db, "update hotel_invoice set tentative_bill_id = '$bill_id', status = 9 where id = '$invoice_id'");
                                $total_tax += $rlt['taxivaxi_tax_charge']; //+ $rlt['tax_on_room'];
                                $bill_amount += doubleval($rlt['sub_total']);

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
                                //$str_room_tax = "Tax On Room Price (Reimbursement)";
                                $rlt2['Room Price'] = $rlt['total_ex_tax'];
                                //$rlt2[$str_room_tax] = $rlt['tax_on_room'];
                                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                                $rlt2['Service Tax'] = $rlt['taxivaxi_tax_charge'];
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
                            $tds = ($bill_amount - $total_tax) * 0.02;
                            $payable_amount = $bill_amount - $tds;


                            $sql3 = mysqli_query($this->db, "UPDATE tentative_bills SET bill_amount='$bill_amount',admin_id=1,invoice_count='$count',payable_amount='$payable_amount',outstanding_amount='$payable_amount',tds='$tds', calculated_tds='$tds', total_tax='$total_tax', is_tax_invoice=0 WHERE id='$bill_id'");
                        }
                        break;
                    }
            }

            if (count($result) > 0) {

                $result = array(
                    'access_token' => $token_id,
                    'BillData' => $result,
                    'bill_reference_no' => $bill_reference_no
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

    private function getAllCodesBilledSpectrally() {
        $token_id = $this->_request['access_token'];
        // $employee_id = $this->checkEmployee($token_id);
        $admin_id = $this->_request['admin_id'];
        $user_type = $this->_request['user_type'];

        $is_download = $this->_request['is_download'];
        $show_all = $this->_request['show_all_assessment_codes'];

        try {
            $query = '';

            if ($show_all == '1')
                $query = "select * from assessment_codes where has_seperate_billing=1 ORDER BY is_active desc";
            elseif ($user_type == 'cadmin')
                $query = "select * from assessment_codes where admin_id='$admin_id' AND to_date > '2018-12-31' AND where has_seperate_billing=1 ORDER BY is_active desc";
            else
                $query = "select * from assessment_codes where admin_id='$admin_id' AND to_date > '2018-12-31' and is_active = 1 and to_date >= DATE(NOW() AND where has_seperate_billing=1)";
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

    private function getTentativeBillDetail() 
    {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];

        try {
                $sql = mysqli_query($this->db, "SELECT bill.*, s.service_name, a.corporate_name, be.entity_name `billing_entity`, 
                be.billing_company_name, be.address_1, be.address_2, be.address_3, be.gst_id, be.pan_no, 
                tbe.billing_entity_name `taxivaxi_billing_entity`, tbe.billing_company_name `taxivaxi_company_name`, 
                tbe.address_1 `taxivaxi_address_1`, tbe.address_2 `taxivaxi_address_2`, tbe.address_3 `taxivaxi_address_3`, 
                tbe.gst_id `taxivaxi_gst_id`, tbe.pan_no `taxivaxi_pan_no`, 
                tbe.cin_number `taxivaxi_cin_number`
                FROM tentative_bills `bill` 
                LEFT JOIN admins `a` on a.id = bill.admin_id
                LEFT JOIN service_types `s` ON s.id = bill.bill_type
                LEFT JOIN billing_entities `be` ON be.id = bill.billing_entity_id
                LEFT JOIN taxivaxi_billing_entities `tbe` ON tbe.id = bill.taxivaxi_billing_entity
                WHERE bill.id = '$bill_id'");
            
                if (mysqli_num_rows($sql) > 0) 
                {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $sql_1 = mysqli_query($this->db, "SELECT i.id `invoice_id`, b.id `booking_id`, 'Taxi' as service_type, 
                    b.reference_no, (i.total - i.tax) as `usage_charge`, 
                    i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                    i.cancellation_charge, b.booking_date, b.pickup_datetime `service_date` FROM invoice `i` INNER JOIN bookings `b` ON i.booking_id = b.id 
                    where i.tentative_bill_id = '$bill_id' 
                    UNION
                    SELECT i.id `invoice_id`, b.id `booking_id`, 'Bus' as service_type, b.reference_no, (i.total) as `usage_charge`, i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                    i.cancellation_charge, b.booking_datetime `booking_date`, b.pickup_datetime_taxivaxi `service_date` FROM bus_invoice `i` INNER JOIN bus_bookings `b` ON i.booking_id = b.id WHERE i.tentative_bill_id = '$bill_id' 
                    UNION
                    SELECT i.id `invoice_id`, b.id `booking_id`, 'Train' as service_type, b.reference_no, (i.total) as `usage_charge`, i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                    i.cancellation_charge, b.booking_datetime `booking_date`, b.pickup_datetime_taxivaxi `service_date` FROM train_invoice `i` INNER JOIN train_bookings `b` ON i.booking_id = b.id WHERE i.tentative_bill_id = '$bill_id' 
                    UNION
                    SELECT i.id `invoice_id`, b.id `booking_id`, 'Flight' as service_type, b.reference_no, (i.total) as `usage_charge`, i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                    i.cancellation_charge, b.booking_datetime `booking_date`, b.departure_datetime_taxivaxi `service_date` FROM flight_invoice `i` INNER JOIN flight_bookings `b` ON i.booking_id = b.id WHERE i.tentative_bill_id = '$bill_id' 
                    UNION
                    SELECT i.id `invoice_id`, b.id `booking_id`, 'Hotel' as service_type, b.reference_no, (i.total) as `usage_charge`, i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                    i.cancellation_charge, b.booking_date, b.arrival_datetime `service_date` FROM flight_invoice `i` INNER JOIN hotel_bookings `b` ON i.booking_id = b.id WHERE i.tentative_bill_id = '$bill_id'");
                    
                    $bookings = array();
                    while ($rlt_1 = mysqli_fetch_array($sql_1, MYSQLI_ASSOC)) 
                    {
                        $bookings[] = $rlt_1;
                    }
                    
                    $rlt['bookings'] = $bookings;
                    $result = $rlt;
                    
                    $result = array(
                        'access_token' => $token_id,
                        'TentativeBill' => $result
                    );
                    $success = array('success' => "1","error" => "","response" => $result);
                    $this->response($this->json($success), 200);
                } 
                else {
                    $response = array('success' => "0",'error' => 'No Result Found');
                    $this->response($this->json($response), 200);
                }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function removeFromTentativeBill() 
    {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'],","); 
        $tentative_bill_id = $this->_request['tentative_bill_id'];

        $agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        $invoice_ids_arr = explode(",",$invoice_ids);
        $invoice_count = count($invoice_ids_arr);
        

        $base_amount = 0;
        $gst = 0;
        $total = 0;
        $management_fee = 0;
        $extras = 0;
        $usage_charge = 0;

        foreach($invoice_ids_arr as $invoice_id_str)
        {
            $invoice_detail_arr = explode("_",$invoice_id_str);
            $invoice_id = $invoice_detail_arr[0];
            $service_type = $invoice_detail_arr[1];

            //echo $invoice_id; die;

            switch($service_type)
            {
                case 'Taxi':
                {
                    $query = "SELECT i.id, (i.total - i.tax) as `usage_charge`, 
                    i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                    i.cancellation_charge FROM invoice `i` INNER JOIN bookings `b` ON i.booking_id = b.id 
                    where i.id = '$invoice_id'";

                    mysqli_query($this->db, "UPDATE invoice SET status = 6, previous_status = 9, tentative_bill_id = 0, pi_id = 0 WHERE id = '$invoice_id'");
                    break;
                }
                case 'Bus':
                {
                    $query = "SELECT i.id, i.total as `usage_charge`, 
                    i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                    i.cancellation_charge FROM bus_invoice `i` INNER JOIN bus_bookings `b` ON i.booking_id = b.id 
                    where i.id = '$invoice_id'";

                    mysqli_query($this->db, "UPDATE bus_invoice SET status = 6, previous_status = 9, tentative_bill_id = 0, pi_id=0 WHERE id = '$invoice_id'");
                    break;
                }
                case 'Train':
                    {
                        $query = "SELECT i.id, i.total as `usage_charge`, 
                        i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                        i.cancellation_charge FROM train_invoice `i` INNER JOIN train_bookings `b` ON i.booking_id = b.id 
                        where i.id = '$invoice_id'";

                        mysqli_query($this->db, "UPDATE train_invoice SET status = 6, previous_status = 9, tentative_bill_id = 0, pi_id=0 WHERE id = '$invoice_id'");
                        break;
                    }
                case 'Flight':
                    {
                        $query = "SELECT i.id, i.total as `usage_charge`, 
                        i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                        i.cancellation_charge FROM flight_invoice `i` INNER JOIN flight_bookings `b` ON i.booking_id = b.id 
                        where i.id = '$invoice_id'";

                        mysqli_query($this->db, "UPDATE flight_invoice SET status = 6, previous_status = 9, tentative_bill_id = 0, pi_id =0 WHERE id = '$invoice_id'");
                        break;
                    }
                case 'Hotel':
                    {
                        $query = "SELECT i.id, i.total as `usage_charge`, 
                        i.taxivaxi_charge `management_fee`, (i.tax + i.taxivaxi_tax_charge) `gst`, i.sub_total , i.is_cancelled, 
                        i.cancellation_charge FROM hotel_invoice `i` INNER JOIN hotel_bookings `b` ON i.booking_id = b.id 
                        where i.id = '$invoice_id'";

                        mysqli_query($this->db, "UPDATE hotel_invoice SET status = 6, previous_status = 9, tentative_bill_id = 0, pi_id = 0 WHERE id = '$invoice_id'");
                        break;
                    }
            }

            $sql = mysqli_query($this->db, $query);
            if(mysqli_num_rows($sql) > 0)
            {
                $rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC);
                $usage_charge += $rlt['usage_charge'];
                $gst += $rlt['gst'];
                $total += $rlt['total'];
                $management_fee += $rlt['management_fee'];
                $base_value = $rlt['usage_charge'] + $rlt['management_fee'];
                $base_amount += $base_value;
            }

        }


        
        //Update Tentative Bill Table
        $sql = mysqli_query($this->db, "UPDATE tentative_bills SET basic_value = basic_value - $base_amount, 
        management_fee = management_fee - $management_fee, total_tax = total_tax - $gst, bill_amount = bill_amount - $total, 
        invoice_count = invoice_count - $invoice_count WHERE id = '$tentative_bill_id'");

        //Update Proforma Invoice Table
        $sql = mysqli_query($this->db, "UPDATE proforma_invoices `pi` INNER JOIN tentative_bills `tb` ON tb.pi_id = pi.id 
        SET pi.usage_charge = pi.usage_charge - $usage_charge, 
        pi.base_amount = pi.base_amount - $base_amount, pi.management_fee = pi.management_fee - $management_fee, pi.gst = pi.gst - $gst, 
        pi.total = pi.total - $total  WHERE tb.id = '$tentative_bill_id'");

        if(!mysqli_error($this->db)) 
        {
            $sql = mysqli_query($this->db,"SELECT pi.* from proforma_invoices `pi` INNER JOIN tentative_bills `tb` ON tb.pi_id = pi.id 
            where tb.id = '$tentative_bill_id'");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $html = $this->createBillHTML($rlt);
            $pi_ref_no = $rlt['reference_no'];
            $this->createBillPDF($html,$pi_ref_no);
            
            //$document_root = $_SERVER['DOCUMENT_ROOT'] . "images/bills/";
        
            $success = array('success' => "1", "error" => "", "pi_id" => $pi_ref_no);
            $this->response($this->json($success), 200);                        
        }
        else
        {
            $success = array('success' => "0", "error" => mysqli_error($this->db));
            $this->response($this->json($success), 200);     
        }
        
    }
    
    public function createProformaInvoice() 
    {
        $token_id = $this->_request['access_token'];
        $tentative_bill_ids = rtrim($this->_request['tentative_bill_ids'], ",");
        $billing_entity_id = $this->_request['billing_entity_id'];
        $admin_id = $this->_request['admin_id'];
        $agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        $sql = mysqli_query($this->db, "SELECT SUM(basic_value) `base_amount`, SUM(total_tax) `gst`, "
                . "SUM(bill_amount) `total`, SUM(management_fee) `management_fee`, SUM(extras) `extras` "
                . "FROM tentative_bills WHERE id in ($tentative_bill_ids)");

        if (mysqli_num_rows($sql) > 0)
        {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $base_amount = $rlt['base_amount'];
            $gst = $rlt['gst'];
            $total = $rlt['total'];
            $management_fee = $rlt['management_fee'];
            $extras = $rlt['extras'];
            $usage_charge = $base_amount - $management_fee - $extras;
            
            $sql = mysqli_query($this->db, "INSERT INTO proforma_invoices(admin_id, billing_entity_id, "
                    . "usage_charge, management_fee, extras, base_amount, gst, total, tentative_bill_ids, "
                    . "created_by, last_modified_by, invoice_date) VALUES "
                    . "('$admin_id', '$billing_entity_id', '$usage_charge', '$management_fee', '$extras', "
                    . "'$base_amount', '$gst', '$total', '$tentative_bill_ids', $agent_id, $agent_id, now())");

            /*$sql = mysqli_query($this->db, "SELECT b.*, a.billing_name, a.billing_address_line1, "
                    . "a.billing_address_line2, a.billing_address_line3, a.corporate_code "
                    . "FROM tentative_bills `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bill_id'");*/

            $pi_id = mysqli_insert_id($this->db);

            
            $pi_ref_no = "PI" . str_pad($pi_id, 10, "0", STR_PAD_LEFT);
            

            $sql_query = "UPDATE proforma_invoices SET reference_no = '$pi_ref_no' WHERE id = $pi_id";
            mysqli_query($this->db, $sql_query);

            $sql_query = "UPDATE tentative_bills SET is_pi_generated = 1, pi_id = '$pi_id' WHERE id IN ($tentative_bill_ids)";
            mysqli_query($this->db, $sql_query);

            

            $sql = mysqli_query($this->db, "SELECT id, bill_type FROM tentative_bills WHERE id in ($tentative_bill_ids)");
            while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
            {
                $bill_type = $rlt['bill_type'];
                $tentative_bill_id = $rlt['id'];
               
                switch ($bill_type) {
                    case '4': //Bus
                        {
                            mysqli_query($this->db, "UPDATE bus_invoice SET status = 10, previous_status = 9, pi_id = '$pi_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '5': //Bus
                        {
                            mysqli_query($this->db, "UPDATE train_invoice SET status = 10, previous_status = 9, pi_id = '$pi_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '7': //Flight
                        {
                            mysqli_query($this->db, "UPDATE flight_invoice SET status = 10, previous_status = 9, pi_id = '$pi_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '16': //Taxi
                        {
                            mysqli_query($this->db, "UPDATE invoice SET status = 10, previous_status = 9, pi_id = '$pi_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '17': //Non-Taxi
                        {
                            mysqli_query($this->db, "UPDATE bus_invoice SET status = 10, previous_status = 9, pi_id = '$pi_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                            mysqli_query($this->db, "UPDATE train_invoice SET status = 10, previous_status = 9, pi_id = '$pi_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                            mysqli_query($this->db, "UPDATE flight_invoice SET status = 10, previous_status = 9, pi_id = '$pi_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '18': //Accommodation
                        {
                            mysqli_query($this->db, "UPDATE hotel_invoice SET status = 10, previous_status = 9, pi_id = '$pi_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                }
            }
            $sql = mysqli_query($this->db,"SELECT be.entity_name as billing_entity_name,
                    be.contact_name as billing_entity_contact_name,
                    be.contact_email as billing_entity_contact_email,
                    be.contact_no as billing_entity_contact_no,
                    be.address_1 as billing_entity_adddress_1,
                    be.address_2 as billing_entity_adddress_2,
                    be.address_3 as billing_entity_adddress_3,
                    be.gst_id as billing_entity_gst,tbe.gst_code,tbe.billing_state,tb.subject as billing_period,a.*,proforma_invoices.id as id,
            proforma_invoices.reference_no as bill_reference_no,proforma_invoices.invoice_date as bill_date,
            proforma_invoices.usage_charge as reimbursement_amount,proforma_invoices.management_fee as management_fee,
            proforma_invoices.extras,proforma_invoices.base_amount as basic_value,
            proforma_invoices.gst as total_tax,proforma_invoices.total as bill_amount
            from proforma_invoices 
            left join admins `a` on proforma_invoices.admin_id = a.id
            left join taxivaxi_billing_entities `tbe` on proforma_invoices.taxivaxi_billing_entity = tbe.id
            left join tentative_bills `tb` on proforma_invoices.tentative_bill_ids = tb.id
            left join billing_entities `be` on proforma_invoices.billing_entity_id = be.id
            where proforma_invoices.id = '$pi_id'");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $rlt['head'] = 'PROFORMA INVOICE';
            $rlt['basehead'] = 'Invoice';
            $rlt['billno'] = 'Subject';
            $rlt['reimbursement'] = 'Usage Cost';
            $rlt['name'] = $pi_ref_no;
            $rlt['foldername'] = 'bills';
            $html = $this->createNewBillHTML($rlt);
            $this->createNewBillPDFVoucher($rlt,$html);
            
            //$document_root = $_SERVER['DOCUMENT_ROOT'] . "images/bills/";
        
            $success = array('success' => "1", "error" => "", "pi_id" => $pi_ref_no);
            $this->response($this->json($success), 200);                        
        }
        else
        {
            $success = array('success' => "0", "error" => "Something Went Wrong!!!");
            $this->response($this->json($success), 200);     
        }
        
    }

    private function getAllProformaInvoices() 
    {
        $token_id = $this->_request['access_token'];
        $type = intval($this->_request['type']);
        $user = $this->_request['user'];

        try {
            if ($user == 'Admin') {
                $admin = $this->checkAdmin($token_id);
                $auth_id = $admin['admin_id'];
                $sql = mysqli_query($this->db, "SELECT pi.*, a.corporate_code, be.entity_name `billing_entity` 
                FROM proforma_invoices `pi` 
                left join admins `a` on pi.admin_id=a.id
                left join billing_entities `be` ON be.id = pi.billing_entity_id
                WHERE pi.admin_id='$auth_id' 
                ORDER BY created_at desc");
            } 
            elseif ($user == 'Taxivaxi') 
            {
                $query = "SELECT pi.*, a.corporate_name, be.entity_name `billing_entity` 
                FROM proforma_invoices `pi` 
                left join admins `a` on a.id = pi.admin_id
                left join billing_entities `be` ON be.id = pi.billing_entity_id ";

                if($type == '0')
                    $query .= " WHERE pi.is_billed = 0 ORDER BY pi.created_at DESC";
                else
                $query .= " WHERE pi.is_billed = 1 ORDER BY pi.created_at DESC";
                $sql = mysqli_query($this->db, $query);
            }

            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $tentative_bill_ids = $rlt['tentative_bill_ids'];
                    $sql_1 = mysqli_query($this->db, "SELECT st.service_name, tb.subject FROM service_types `st`
                    INNER JOIN tentative_bills `tb` ON tb.bill_type = st.id 
                    WHERE tb.id in ($tentative_bill_ids)");
                    $service_types = "";
                    while ($rlt_1 = mysqli_fetch_array($sql_1, MYSQLI_ASSOC)) 
                    {
                        $service_types .= $rlt_1['service_name'].", ";
                    }
                    $service_types = rtrim($service_types,", ");
                    $rlt['service_types'] = $service_types;
                    array_push($result, $rlt);
                }
                $result = array(
                    'access_token' => $token_id,
                    'ProformaInvoices' => $result
                );
                $success = array('success' => "1","error" => "","response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0",'error' => 'No Result Found');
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

    private function getProformaInvoiceDetail() 
    {
        $token_id = $this->_request['access_token'];
        $pi_id = $this->_request['pi_id'];

        try {
                $sql = mysqli_query($this->db, "SELECT pi.*, a.corporate_name, be.entity_name `billing_entity`, be.billing_company_name, 
                be.address_1, be.address_2, be.address_3, be.gst_id 
                FROM proforma_invoices `pi` 
                left join admins `a` on a.id = pi.admin_id
                left join billing_entities `be` ON be.id = pi.billing_entity_id
                WHERE pi.id = '$pi_id'");
            
                if (mysqli_num_rows($sql) > 0) 
                {
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $sql_1 = mysqli_query($this->db, "SELECT b.*, a.corporate_name, s.service_name FROM tentative_bills `b` INNER JOIN admins `a` ON b.admin_id = a.id 
                    left join service_types `s` on b.bill_type = s.id WHERE b.pi_id = '$pi_id'");
                    $tentative_bills = array();
                    while ($rlt_1 = mysqli_fetch_array($sql_1, MYSQLI_ASSOC)) 
                    {
                        $tentative_bills[] = $rlt_1;
                    }
                    
                    $rlt['tentative_bills'] = $tentative_bills;
                    $result = $rlt;
                    
                    $result = array(
                        'access_token' => $token_id,
                        'ProformaInvoice' => $result
                    );
                    $success = array('success' => "1","error" => "","response" => $result);
                    $this->response($this->json($success), 200);
                } else {
                    $response = array('success' => "0",'error' => 'No Result Found');
                    $this->response($this->json($response), 200);
                }
        } 
        catch (Exception $e) 
        {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    public function removeFromProformaInvoice() 
    {
        $token_id = $this->_request['access_token'];
        $tentative_bill_ids = $this->_request['tentative_bill_ids']; 
        $pi_id = $this->_request['pi_id'];
        $agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        $tentative_bids_arr = explode(",",$tentative_bill_ids);
        

        foreach($tentative_bids_arr as $tentative_bill_id)
        {
            mysqli_query($this->db, "UPDATE tentative_bills SET is_pi_generated = 0, pi_id = 0 WHERE id = '$tentative_bill_id'");
        }


        $base_amount = 0;
        $gst = 0;
        $total = 0;
        $management_fee = 0;
        $extras = 0;
        $usage_charge = 0;
        $tentative_bids = "";

        $sql = mysqli_query($this->db, "SELECT id, basic_value `base_amount`, total_tax `gst`, "
                . "bill_amount `total`, management_fee, extras "
                . "FROM tentative_bills WHERE pi_id = '$pi_id'");

        if (mysqli_num_rows($sql) > 0)
        {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $base_amount += $rlt['base_amount'];
            $gst += $rlt['gst'];
            $total += $rlt['total'];
            $management_fee += $rlt['management_fee'];
            $extras += $rlt['extras'];
            $usage_charge += $base_amount - $management_fee - $extras;
            $tentative_bids .= $rlt['id'].",";
        }
        $tentative_bids = rtrim($tentative_bids,",");

        $sql = mysqli_query($this->db, "UPDATE proforma_invoices SET usage_charge = '$usage_charge', management_fee = '$management_fee',
                extras = '$extras', base_amount = '$base_amount', gst = '$gst', total = '$total', 
                tentative_bill_ids = '$tentative_bids' WHERE id = '$pi_id' ");

            
            $sql = mysqli_query($this->db, "SELECT id, bill_type FROM tentative_bills WHERE id in ($tentative_bill_ids)");
        if(mysqli_num_rows($sql) > 0)
        {
            while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
            {
                $bill_type = $rlt['bill_type'];
                $tentative_bill_id = $rlt['id'];
                switch ($bill_type) {
                    case '4': //Bus
                        {
                            mysqli_query($this->db, "UPDATE bus_invoice SET status = 9, previous_status = 10, pi_id = 0 WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '5': //Bus
                        {
                            mysqli_query($this->db, "UPDATE train_invoice SET status = 9, previous_status = 10, pi_id = 0 WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '7': //Flight
                        {
                            mysqli_query($this->db, "UPDATE flight_invoice SET status = 9, previous_status = 10, pi_id = 0 WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '16': //Taxi
                        {
                            mysqli_query($this->db, "UPDATE invoice SET status = 9, previous_status = 10, pi_id = 0 WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '17': //Non-Taxi
                        {
                            mysqli_query($this->db, "UPDATE bus_invoice SET status = 9, previous_status = 10, pi_id = 0 WHERE tentative_bill_id = '$tentative_bill_id'");
                            mysqli_query($this->db, "UPDATE train_invoice SET status = 9, previous_status = 10, pi_id = 0 WHERE tentative_bill_id = '$tentative_bill_id'");
                            mysqli_query($this->db, "UPDATE flight_invoice SET status = 9, previous_status = 10, pi_id = 0 WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                    case '18': //Accommodation
                        {
                            mysqli_query($this->db, "UPDATE hotel_invoice SET status = 9, previous_status = 10, pi_id = 0 WHERE tentative_bill_id = '$tentative_bill_id'");
                            break;
                        }
                }
            }
            

            $sql = mysqli_query($this->db,"SELECT * from proforma_invoices where id = '$pi_id'");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $html = $this->createBillHTML($rlt);
            $pi_ref_no = $rlt['reference_no'];
            $this->createBillPDF($html,$pi_ref_no);
            
            //$document_root = $_SERVER['DOCUMENT_ROOT'] . "images/bills/";
        
            $success = array('success' => "1", "error" => "", "pi_id" => $pi_ref_no);
            $this->response($this->json($success), 200);                        
        }
        else
        {
            $success = array('success' => "0", "error" => "Something Went Wrong!!!");
            $this->response($this->json($success), 200);     
        }
        
    }
    
    public function createFinalBill() {
        $token_id = $this->_request['access_token'];
        $pi_id = $this->_request['bill_id'];
        $bill_reference_no = $this->_request['bill_reference_no'];
        $bill_type = $this->_request['bill_type'];
        $billing_entity = $this->_request['billing_entity'];
        $bill_date = $this->_request['bill_date'];
        $po_number = $this->_request['po_number'];
        $po_date = $this->_request['po_date'];
        $admin_id = $this->_request['admin_id'];

        $agent_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "SELECT pi.*, a.billing_name, a.billing_address_line1, a.billing_address_line2, 
        a.billing_address_line3, a.corporate_code 
        FROM proforma_invoices `pi` 
        LEFT JOIN admins `a` on pi.admin_id=a.id 
        WHERE pi.id='$pi_id'");

        if (mysqli_num_rows($sql) > 0) 
        {

            $query = "INSERT INTO bills(billing_entity_id, billing_entity, created_at, po_number, po_date, bill_type, bill_amount,
            basic_value, management_fee, extras, total_tax, bill_reference_no, admin_id, is_tax_invoice, services_billed, bill_date) 
            SELECT billing_entity_id, '$billing_entity','$bill_date','$po_number','$po_date',0, total, base_amount, management_fee, 
                    extras, gst, '$bill_reference_no', admin_id, 1, '$bill_type', '$bill_date'
                    FROM proforma_invoices WHERE id ='$pi_id'";

            //$response = array('success' => "0",'error' => $query);
            //$this->response($this->json($response), 200);

            mysqli_query($this->db, $query);

            $bill_id = (string) mysqli_insert_id($this->db);
            $b_id = intval($bill_id);

            $sqlbillingperiod = mysqli_query($this->db, "
                SELECT tb.subject
                FROM proforma_invoices `pi`
                LEFT JOIN tentative_bills `tb` ON tb.id = pi.tentative_bill_ids
                WHERE pi.id = '$pi_id'
                GROUP BY tb.subject
                HAVING COUNT(DISTINCT tb.id) = (
                    SELECT COUNT(*)
                    FROM proforma_invoices
                    WHERE id = '$pi_id'
                )
            ");

            

            if ($sqlbillingperiod) {
                $row = mysqli_fetch_assoc($sqlbillingperiod);
                if ($row) {
                    $subject = $row['subject'];
                    $updateQuery = mysqli_query($this->db,"UPDATE bills SET billing_period = '$subject' WHERE id = $bill_id"); 
                    
                }
            }

            //Update Proforma Invoice | Map Bill ID
            $sql = mysqli_query($this->db, "UPDATE `proforma_invoices` SET is_billed=1, tax_invoice_id='$b_id' WHERE id = '$pi_id'");

            //SELECT All Tentative Bills from Proforma Invoices AND UPDATE
            $services_billed = '';
            $query = "SELECT id, bill_type from tentative_bills WHERE pi_id = '$pi_id'";
            $sql = mysqli_query($this->db,$query);

            if(mysqli_num_rows($sql) > 0)
            {
                while($rlt = mysqli_fetch_array($sql,MYSQLI_ASSOC))
                {
                    $tentative_bill_id = $rlt['id'];
                    $bill_type = $rlt['bill_type'];
                    $services_billed .= $bill_type.",";

                    //UPDATE Tentative Bill | Map Bill ID
                    $sql = mysqli_query($this->db, "UPDATE `tentative_bills` SET is_generated_bill=1, generated_bill='$b_id' 
                    WHERE id = '$tentative_bill_id'");

                    //Update Invoices | Change Status and Map Bill ID
                    switch ($bill_type) {
                        case '4': //Bus
                            {
                                mysqli_query($this->db, "UPDATE bus_invoice SET status = 4, previous_status = 9, 
                                is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                                break;
                            }
                        case '5': //Bus
                            {
                                mysqli_query($this->db, "UPDATE train_invoice SET status = 4, previous_status = 9, 
                                is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                                break;
                            }
                        case '7': //Flight
                            {
                                mysqli_query($this->db, "UPDATE flight_invoice SET status = 4, previous_status = 9, 
                                is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                                break;
                            }
                        case '16': //Taxi
                            {
                                mysqli_query($this->db, "UPDATE invoice SET status = 4, previous_status = 9, is_billed = 1, 
                                bill_id = '$b_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                                break;
                            }
                        case '17': //Non-Taxi
                            {
                                mysqli_query($this->db, "UPDATE bus_invoice SET status = 4, previous_status = 9, 
                                is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                                mysqli_query($this->db, "UPDATE train_invoice SET status = 4, previous_status = 9, 
                                is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                                mysqli_query($this->db, "UPDATE flight_invoice SET status = 4, previous_status = 9, 
                                is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                                break;
                            }
                        case '18': //Accommodation
                            {
                                mysqli_query($this->db, "UPDATE hotel_invoice SET status = 4, previous_status = 9, 
                                is_billed = 1, bill_id = '$b_id' WHERE tentative_bill_id = '$tentative_bill_id'");
                                break;
                            }
                    }
                    $services_billed = rtrim($services_billed, ',');
                    $query = "UPDATE bills SET tax_invoice_id = '$bill_id', services_billed = '$services_billed'
                    WHERE id='$bill_id'";
                    mysqli_query($this->db, $query);
                    $success = array('success' => "1", "error" => "", "message" => "$bill_reference_no Created Successfully");
                    $this->response($this->json($success), 200);
            
                }
            }
        } else {
            $response = array(
                'success' => "0",
                'error' => "Bill Not Found"
            );
            $this->response($this->json($response), 200);
        }
    }

    public function getUnbilledEntities()
    {
        $prevMonth = strtotime("-1 month");
        $prevMonthStr = date("M Y", $prevMonth);
        $start_date = date("Y-m-01", $prevMonth);
        $end_date = date("Y-m-t 23:59:59", strtotime($start_date));
        echo $end_date;
    }

    private function addNewBill() 
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $taxivaxi_billing_entity = $this->_request['taxivaxi_billing_entity'];
        $company_id = $this->_request['company_id'];
        $billing_entity = $this->_request['billing_entity'];
        $billing_period = $this->_request['billing_period'];
        $services_billed_array = $this->_request['services_billed'];
        $services_billed = '';
        foreach($services_billed_array as $service_id)
        {
            $services_billed .= $service_id.",";
        }
        $services_billed = rtrim($services_billed,",");

        $bill_no = $this->_request['bill_no'];
        $bill_date = date('Y-m-d H:i', strtotime($this->_request['bill_date']));

        $reimbursement_amount = $this->_request['reimbursement_amount'];
        $basic_value = $this->_request['basic_value'];
        $management_fee = 0;
        if ($this->_request['management_fee'])
            $management_fee = $this->_request['management_fee'];
        $total_tax = $this->_request['total_tax'];
        $bill_amount = $this->_request['bill_amount'];
        
        $bill_data = $this->_request['bill_data'];
        $bill_copy = $this->_request['bill_copy'];

        try 
        {
            $query = "INSERT INTO bills (taxivaxi_billing_entity, admin_id, billing_entity_id, billing_period, services_billed, 
            bill_reference_no, bill_date, reimbursement_amount, basic_value, management_fee, total_tax, bill_amount, bill_data, 
            bill_copy)
            VALUES ('$taxivaxi_billing_entity', '$company_id', '$billing_entity', '$billing_period', '$services_billed', '$bill_no',
            '$bill_date', '$reimbursement_amount', '$basic_value', '$management_fee', '$total_tax', '$bill_amount', '$bill_data', 
            '$bill_copy')";

            mysqli_query($this->db, $query);
            
            if (!mysqli_error($this->db)) {
                $inserted_id = mysqli_insert_id($this->db);
                $sql = mysqli_query($this->db,"
                SELECT 
                    be.entity_name as billing_entity_name,
                    be.contact_name as billing_entity_contact_name,
                    be.contact_email as billing_entity_contact_email,
                    be.contact_no as billing_entity_contact_no,
                    be.address_1 as billing_entity_adddress_1,
                    be.address_2 as billing_entity_adddress_2,
                    be.address_3 as billing_entity_adddress_3,
                    be.gst_id as billing_entity_gst,
                    tbe.gst_code,
                    tbe.billing_state,
                    a.*,
                    bills.*,
                    tbe.address_1,
                    tbe.address_2,
                    tbe.address_3,
                    tbe.gst_id,
                    GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names
                FROM 
                    bills 
                LEFT JOIN 
                    admins AS a ON bills.admin_id = a.id
                LEFT JOIN 
                    taxivaxi_billing_entities AS tbe ON bills.taxivaxi_billing_entity = tbe.id
                LEFT JOIN 
                    billing_entities AS be ON bills.billing_entity_id = be.id
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, bills.services_billed)
                WHERE 
                    bills.id = ". $inserted_id ."
                GROUP BY 
                be.entity_name, 
                tbe.gst_code, 
                tbe.billing_state, 
                bills.id,
                tbe.address_1,
                tbe.address_2,
                tbe.address_3,
                tbe.gst_id
                ");
               
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $rlt['head'] = 'TAX INVOICE';
                $rlt['basehead'] = 'Bill';
                $rlt['billno'] = 'Period';
                $rlt['reimbursement'] = 'Reimbursement Amount';
                $rlt['name'] = 'bill_voucher_'.$rlt['id'];
                $rlt['foldername'] = 'bill_vouchers';
                $html = $this->createNewBillHTML($rlt);
                $bill_ref_no = $rlt['bill_reference_no'];
                $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);

                mysqli_query($this->db, "UPDATE bills SET bill_voucher = '$pdf_path' WHERE id = '$inserted_id'");

                $success = array('success' => "1", 'message' => "Bill $bill_no Added Succuessfully", 'error' => "");
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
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
    }
    
    private function createNewBill() 
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $this->offlineBillMappingTables();

        $taxivaxi_billing_entity = $this->_request['taxivaxi_billing_entity'];
        $company_id = $this->_request['company_id'];
        $billing_entity = $this->_request['billing_entity'];
        $billing_period = $this->_request['billing_period'];
        $services_billed_array = $this->_request['services_billed'];
        $is_ac_room = $this->_request['is_ac_room'];
        $is_tax_invoice = $this->_request['is_tax_invoice'];
        $email_ids = $this->_request['email_ids'];
        $cc_emails = $this->_request['cc_emails'];
        
        $details = $this->_request['details'];
        
        $comment = $this->_request['comment'];
        $bill_no = $this->_request['bill_no'];
        $bill_date = $this->_request['bill_date'];
        $bill_copy = $this->_request['bill_copy'];
        
        $is_add_payment = $this->_request['is_add_payment'];
        $payment_date = $this->_request['payment_date'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_amount_received = $this->_request['payment_amount_received'];
        $payment_tds = $this->_request['payment_tds'];
        $payment_total_amount = $this->_request['payment_total_amount'];
        $payment_reference_no = $this->_request['payment_reference_no'];
        $payment_receipt = $this->_request['payment_receipt'];
        $event_id = $this->_request['event_id'];
        
        $services_billed = '';
        foreach($services_billed_array as $service_id)
        {
            $services_billed .= $service_id.",";
        }
        $services_billed = rtrim($services_billed,",");

        $bill_data = $this->_request['bill_data'];
        // $data_array = $this->_request['data_array'];
        $failed_bookings = [];
        if (isset($this->_request['data_array'])) {
            $data_array = json_decode($this->_request['data_array'], true);
        }
        
        try 
        {
            mysqli_query($this->db,"UPDATE admins set client_email_ids = '$email_ids' WHERE id = ". $company_id ."");
            
            if($is_tax_invoice == 2){
                $query = "INSERT INTO bills_offline (tax_invoice_id,bill_date,is_tax_invoice,taxivaxi_billing_entity, admin_id, billing_entity_id, services_billed, 
                bill_data,bill_copy,comment,created_by,email_ids,billing_period,event_id)
                VALUES ('$bill_no','$bill_date','$is_tax_invoice','$taxivaxi_billing_entity', '$company_id', '$billing_entity', '$services_billed',
                '$bill_data','$bill_copy','$comment','$admin_id','$email_ids','$billing_period','$event_id')";
            }else{
                $query = "INSERT INTO bills_offline (is_tax_invoice,taxivaxi_billing_entity, admin_id, billing_entity_id, services_billed, 
                bill_data,bill_copy,comment,created_by,email_ids,billing_period,event_id)
                VALUES ('$is_tax_invoice','$taxivaxi_billing_entity', '$company_id', '$billing_entity', '$services_billed',
                '$bill_data','$bill_copy','$comment','$admin_id','$email_ids','$billing_period','$event_id')";
            }
            
            mysqli_query($this->db, $query);
            
            
            
            if (!mysqli_error($this->db)) {
                $inserted_id = mysqli_insert_id($this->db);

                $cq = mysqli_query($this->db, "SELECT corporate_code FROM admins where id='$company_id'");
                $cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);
                $corporate_code = $cqr['corporate_code'];

                $inserted_id_padded = str_pad($inserted_id, 5, '0', STR_PAD_LEFT);
    
                
                $reference_no = "TV" . $corporate_code . $inserted_id_padded;
               
                
                
                if($is_add_payment){
                    mysqli_query($this->db, "update bills_offline set payment_date = '$payment_date',payment_mode ='$payment_mode',payment_amount_received = '$payment_amount_received',
                    payment_tds = '$payment_tds',payment_reference_no = '$payment_reference_no',payment_receipt = '$payment_receipt'
                    where id = '$inserted_id'");
                    
                    $query = "INSERT INTO bills_offline_payment_log (bill_offline_id,payment_date,payment_mode,payment_amount_received, payment_tds, payment_total_amount, 
                    payment_reference_no,payment_receipt,created_by)
                    VALUES ('$inserted_id','$payment_date','$payment_mode', '$payment_amount_received', '$payment_tds', '$payment_total_amount',
                    '$payment_reference_no','$payment_receipt','$admin_id')";
                    
                    mysqli_query($this->db, $query);
                    
                }
                
                $reimbursement_amounts =0;
                $basic_values =0;
                $bill_amounts =0;
                $total_taxes =0;
                $cgst_taxes =0;
                $sgst_taxes =0;
                $igst_taxes =0;
                
                foreach($details as $index => $detail){
                    $no_of_bookings = $detail["no_of_bookings"];
                    $reimbursement_amount = $detail["reimbursement_amount"];
                    $subject = mysqli_real_escape_string($this->db,$detail["subject"]);
                    $gst_percentage = $detail["gst_percentage"];
                    $cgst_percentage = $detail["cgst_percentage"];
                    $sgst_percentage = $detail["sgst_percentage"];
                    $igst_percentage = $detail["igst_percentage"];
                    $basic_value = $detail["basic_value"];
                    $cgst_tax = $detail["cgst_tax"];
                    $sgst_tax = $detail["sgst_tax"];
                    $igst_tax = $detail["igst_tax"];
                    $bill_amount = $detail["bill_amount"];

                    $reimbursement_amounts +=$reimbursement_amount;
                    $basic_values +=$basic_value;
                    $bill_amounts +=$bill_amount;
                    if($cgst_tax || $sgst_tax){
                        $tax = $cgst_tax + $sgst_tax;
                        $total_taxes += $tax;
                        $cgst_taxes += $cgst_tax;
                        $sgst_taxes += $sgst_tax;
                    }else{
                        $total_taxes += $igst_tax;
                        $igst_taxes += $igst_tax;
                    }
                    
                    $sub_total = $bill_amount - $cgst_tax - $sgst_tax - $igst_tax;
                    
                    $query = "INSERT INTO bills_offline_services (bill_offline_id, service_type, no_of_bookings, reimbursement_amount, 
                    	taxable_amount, cgst_amount, sgst_amount, igst_amount,total_amount,sub_total,billing_period,gst_tax,cgst_tax,sgst_tax,igst_tax,subject)
                    VALUES ('$inserted_id', '$index', '$no_of_bookings', '$reimbursement_amount',
                    '$basic_value', '$cgst_tax','$sgst_tax', '$igst_tax', '$bill_amount','$sub_total','$billing_period','$gst_percentage','$cgst_percentage','$sgst_percentage','$igst_percentage','$subject')";
                    
                    mysqli_query($this->db, $query);
                }

                $cgst_percentages = 0;
                $sgst_percentages = 0;
                $igst_percentages = 0;
                
                if($cgst_taxes > 0 || $sgst_taxes > 0){
                    $cgst_percentage = ($cgst_taxes/$basic_values) * 100;
                    $cgst_percentage = number_format($cgst_percentage, 2);
                    $cgst_percentages = $cgst_percentage . '%';
                    $sgst_percentage = ($sgst_taxes/$basic_values) * 100;
                    $sgst_percentage = number_format($sgst_percentage, 2);
                    $sgst_percentages = $sgst_percentage . '%';
                }else{
                    $igst_percentage = ($igst_taxes/$basic_values) * 100;
                    $igst_percentage = number_format($igst_percentage, 2);
                    $igst_percentages = $igst_percentage . '%';
                }
                
                
                
                
                $sql = mysqli_query($this->db,"
                SELECT 
                    be.entity_name as billing_entity_name,a.sms_sender_id,
                    be.billing_company_name,
                    be.contact_name as billing_entity_contact_name,
                    be.contact_email as billing_entity_contact_email,
                    be.contact_no as billing_entity_contact_no,
                    be.address_1 as billing_entity_adddress_1,
                    be.address_2 as billing_entity_adddress_2,
                    be.address_3 as billing_entity_adddress_3,
                    be.gst_id as billing_entity_gst,
                    be.billing_state_id as entity_state_id,
                    be.billing_state as billing_state_name,
                    tbe.gst_code,
                    tbe.billing_state,
                    a.*,
                    bills_offline.*,
                    tbe.address_1,
                    tbe.address_2,
                    tbe.address_3,
                    tbe.gst_id,
                    GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names
                FROM 
                    bills_offline 
                LEFT JOIN 
                    admins AS a ON bills_offline.admin_id = a.id
                LEFT JOIN 
                    taxivaxi_billing_entities AS tbe ON bills_offline.taxivaxi_billing_entity = tbe.id
                LEFT JOIN 
                    billing_entities AS be ON bills_offline.billing_entity_id = be.id
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, bills_offline.services_billed)
                WHERE 
                    bills_offline.id = ". $inserted_id ."
                GROUP BY 
                be.entity_name, 
                tbe.gst_code, 
                tbe.billing_state, 
                bills_offline.id,
                tbe.address_1,
                tbe.address_2,
                tbe.address_3,
                tbe.gst_id
                ");
               
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                $sms_sender_id = $rlt['sms_sender_id'];
                
                mysqli_query($this->db, "update bills_offline set bill_reference_no = '$reference_no',cgst_percentage = '$cgst_percentage',sgst_percentage = '$sgst_percentage',
                igst_percentage = '$igst_percentage',total_cgst = '$cgst_taxes',total_sgst = '$sgst_taxes',total_igst = '$igst_taxes'
                where id = '$inserted_id'");
                
                
                if($is_tax_invoice == 2){
                    $sqlservice = mysqli_query($this->db,"SELECT bos.*,service_types.service_name,service_types.sac_code FROM bills_offline_services bos 
                    LEFT JOIN bills_offline ON bos.bill_offline_id = bills_offline.id
                    LEFT JOIN service_types ON service_types.id = bos.service_type 
                    WHERE bills_offline.id = ". $inserted_id ."");
                    
                    while ($rltservice = mysqli_fetch_array($sqlservice, MYSQLI_ASSOC)) {
                        $rlt['services'][] = $rltservice;
                    }
                    
                    if($cgst_percentages != 0 || $sgst_percentages != 0){
                        $rlt['cgst_percentage'] = $cgst_percentages;
                        $rlt['sgst_percentage'] = $sgst_percentages;
                        $rlt['cgst_amount'] = $cgst_taxes;
                        $rlt['sgst_amount'] = $sgst_taxes;
                    }else{
                        $rlt['igst_percentage'] = $igst_percentages;
                        $rlt['igst_amount'] = $igst_taxes;
                    }
                    
                    $rlt['sub_total'] = $bill_amounts - $cgst_taxes - $sgst_taxes - $igst_taxes;
                    $sub_total = $bill_amounts - $cgst_taxes - $sgst_taxes - $igst_taxes;
                    $rlt['taxable_amount'] = $basic_values;
                    $rlt['total_amount'] = $bill_amounts;
                    
                    
                    $rlt['head'] = 'TAX INVOICE';
                    $rlt['basehead'] = 'Bill';
                    $rlt['billno'] = 'Period';
                    $rlt['reimbursement'] = 'Reimbursement Amount';
                    $rlt['reimbursement_amounts'] = $reimbursement_amounts;
                    $rlt['name'] = 'bill_voucher_'.$rlt['id'];
                    $rlt['foldername'] = 'bill_vouchers';
                    $rlt['bill_reference_no'] = $bill_no;
                    
                    if($reimbursement_amounts > 0){
                        $rlt['colspan'] = 6;
                    }else{
                        $rlt['colspan'] = 5;
                    }
                
                
                    $html = $this->createServiceNewBillHTML($rlt);
                    $bill_ref_no = $rlt['bill_reference_no'];
                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
    
                    mysqli_query($this->db, "UPDATE bills_offline SET bill_voucher = '$pdf_path',status = 2 WHERE id = '$inserted_id'");
                    
                }
                
                
                $payable_amount = $bill_amounts - (($basic_values * 2) / 100);
                
               
                
                mysqli_query($this->db, "UPDATE bills_offline SET sub_total = '$sub_total', reimbursement_amount = '$reimbursement_amounts', basic_value = '$basic_values',
                total_tax='$total_taxes', bill_amount = '$bill_amounts',payable_amount = '$payable_amount',bill_reference_no = '$reference_no' WHERE id = '$inserted_id'");
                
                
                mysqli_query($this->db, "INSERT INTO bills_offline_balance_logs (bill_offline_id,admin_id,action_by,balance, created_by)
                    VALUES ('$inserted_id','$company_id','add','$bill_amounts', '$admin_id')");
                    
                $sqlbalance = mysqli_query($this->db,"SELECT * from bill_offline_admin_opening_balance
                    WHERE admin_id = ". $company_id ."");
                    
                $rltbalance = mysqli_fetch_array($sqlbalance, MYSQLI_ASSOC);
                $balance = $rltbalance['balance'];
                
                $total_balance = $balance + $bill_amounts;
                
                mysqli_query($this->db,"UPDATE bills_offline SET closing_balance = '$total_balance',opening_balance = '$balance' WHERE id = '$inserted_id'");
                    
                mysqli_query($this->db, "UPDATE bill_offline_admin_opening_balance SET balance = '$total_balance' WHERE admin_id = '$company_id'");
                $is_tax_invoice=1;
     
                if($is_tax_invoice == 1){
                    $billing_entity_name = $rlt['billing_entity_name'];
                    $service_names = $rlt['service_names'];
                    $admin_name = $rlt['contact_name'];
                    $email_ids = explode(",", $email_ids);
                    
                    $cc_emails = isset($this->_request['cc_emails']) && !empty($this->_request['cc_emails']) 
                    ? explode(",", $this->_request['cc_emails']) 
                    : [];
            
                    list($start_date, $end_date) = explode(" - ", $billing_period);

                    $start = new DateTime($start_date);
                    $end = new DateTime($end_date);
                    
                    $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
                    $end_formatted = $end->format('d M Y'); 

                    $mail_subject = $billing_entity_name. " | CoTrav Billing Summary for Approval | " . $start_formatted . " to " . $end_formatted ;
                    $bill_period= $start_formatted . " to " . $end_formatted;
                      
                    // foreach($email_ids as $email_id){
                        $default_cc = "himanshi.rehani@cotrav.co,accounts@cotrav.co";
                        $default_cc_array = explode(',', $default_cc);
                        
                        $cc = !empty($cc_emails) ? array_merge($default_cc_array, $cc_emails) : $default_cc_array;
                        
                        $cc = implode(',', $cc);
                        
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>Please find attached the MIS / Billing Summary for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges. </p>
                                
                                <p>We kindly request that you review and validate the same at your earliest convenience so that we can raise the Tax Invoice accordingly.</p>
                                
                                
                                <p>Please note that we will raise the invoice once we receive the approval and once the invoice is raised, it will be difficult to change the invoice because the invoice generation process is computerized.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                        
                            $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$bill_data);
                        }else if($sms_sender_id == '5'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>Please find attached the MIS / Billing Summary for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges. </p>
                                
                                <p>We kindly request that you review and validate the same at your earliest convenience so that we can raise the Tax Invoice accordingly.</p>
                                
                                
                                <p>Please note that we will raise the invoice once we receive the approval and once the invoice is raised, it will be difficult to change the invoice because the invoice generation process is computerized.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";

                            $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$bill_data);
                        }
                        
                        // sendEmail($email_id, $mail_subject, $mail_body);

                      
                    // }
                    
                }
                
                $paid_amount = $payment_amount_received + $payment_tds;
                
                if($is_add_payment){
                    if($bill_amounts == $paid_amount || $paid_amount > $bill_amounts || $paid_amount >= ($bill_amounts - 10)){
                        mysqli_query($this->db, "UPDATE bills_offline SET status =4 ,payment_status = 1 WHERE id = '$inserted_id'");        
                    }else{
                        $diff = $bill_amounts - $payment_amount_received - $payment_tds;
                        mysqli_query($this->db, "UPDATE bills_offline SET status =3 ,payment_status = 2,payment_diff = '$diff' WHERE id = '$inserted_id'");        
                    }
                }
                 file_put_contents('booking.log', print_r($data_array, true), FILE_APPEND);
                
                $hasError = false;
                    $train_booking_ids = array();
                    $bus_booking_ids = array();
                    $hotel_booking_ids = array();
                    $flight_booking_ids = array();
                    $taxi_booking_ids = array();
                    
                foreach($data_array as $data){
                    $booking_id = preg_replace('/\D/', '', $data[0]);
                    $usage_type=$data[1];
                    $service_invoice_id=isset($data[2])?(int)$data[2]:0;
                    
                    $logLine = "Booking ID: $booking_id | Usage Type: $usage_type" . PHP_EOL;

                    // Allow only valid usage types
                    if (!in_array($usage_type, array('Cab', 'Bus', 'Train', 'Hotel', 'Flight'))) {
                        continue;
                    }
                
                    // Skip if booking id is empty after cleanup
                    if (empty($booking_id)) {
                        continue;
                    }

                    $serviceInvoiceTables=array('Cab'=>'invoice','Bus'=>'bus_invoice','Train'=>'train_invoice','Hotel'=>'hotel_invoice','Flight'=>'flight_invoice');
                    $invoiceTable=$serviceInvoiceTables[$usage_type];
                    if ($service_invoice_id<=0) {
                        $candidateInvoices=mysqli_query($this->db,"SELECT id FROM $invoiceTable WHERE booking_id='$booking_id' ORDER BY id");
                        if (!$candidateInvoices) throw new Exception('Unable to find invoice for booking #'.$booking_id.': '.mysqli_error($this->db));
                        if (mysqli_num_rows($candidateInvoices)>1) throw new Exception($usage_type.' booking #'.$booking_id.' has multiple invoices. Download a fresh Billing Report containing the Invoice ID column and upload that file.');
                        if (mysqli_num_rows($candidateInvoices)===1) $service_invoice_id=(int)mysqli_fetch_assoc($candidateInvoices)['id'];
                    }
                    if ($service_invoice_id<=0) throw new Exception('No '.$usage_type.' invoice found for booking #'.$booking_id.'.');
                    $previousInvoiceStatuses=array();
                    $invoiceWhere="id='$service_invoice_id' AND booking_id='$booking_id'";
                    $previousStatusQuery=mysqli_query($this->db,"SELECT id,status FROM $invoiceTable WHERE $invoiceWhere");
                    if (!$previousStatusQuery) throw new Exception('Unable to read previous invoice status: '.mysqli_error($this->db));
                    if ($service_invoice_id>0&&mysqli_num_rows($previousStatusQuery)!==1) throw new Exception($usage_type.' Invoice #'.$service_invoice_id.' does not belong to booking #'.$booking_id.'.');
                    while ($previousStatus=mysqli_fetch_assoc($previousStatusQuery)) {
                        $previousInvoiceStatuses[(int)$previousStatus['id']]=(int)$previousStatus['status'];
                    }
                    $safeUsageType=mysqli_real_escape_string($this->db,$usage_type);
                    $baselineQuery=mysqli_query($this->db,"SELECT previous_invoice_statuses FROM bills_offline_booking_mappings
                        WHERE service_type='$safeUsageType' AND booking_id='$booking_id' AND is_active=1
                          AND previous_invoice_statuses IS NOT NULL AND previous_invoice_statuses<>''
                        ORDER BY id ASC LIMIT 1");
                    if (!$baselineQuery) throw new Exception('Unable to read invoice status history: '.mysqli_error($this->db));
                    if (mysqli_num_rows($baselineQuery)) {
                        $baselineStatuses=json_decode(mysqli_fetch_assoc($baselineQuery)['previous_invoice_statuses'],true);
                        if (is_array($baselineStatuses)) {
                            foreach ($previousInvoiceStatuses as $invoiceId=>$currentStatus) {
                                if (array_key_exists($invoiceId,$baselineStatuses)) $previousInvoiceStatuses[$invoiceId]=(int)$baselineStatuses[$invoiceId];
                            }
                        }
                    }
                    foreach ($previousInvoiceStatuses as $invoiceId=>$currentStatus) {
                        $invoiceId=(int)$invoiceId;
                        $normalizedBaseline=mysqli_query($this->db,"SELECT s.previous_status
                            FROM bills_offline_booking_invoice_statuses s
                            INNER JOIN bills_offline_booking_mappings m ON m.id=s.mapping_id
                            WHERE m.service_type='$safeUsageType' AND m.booking_id='$booking_id' AND m.is_active=1
                              AND s.invoice_id='$invoiceId' ORDER BY m.id ASC LIMIT 1");
                        if (!$normalizedBaseline) throw new Exception('Unable to read invoice baseline status: '.mysqli_error($this->db));
                        if (mysqli_num_rows($normalizedBaseline)) $previousInvoiceStatuses[$invoiceId]=(int)mysqli_fetch_assoc($normalizedBaseline)['previous_status'];
                    }
                    $previousStatusesJson=mysqli_real_escape_string($this->db,json_encode($previousInvoiceStatuses));
                       
                        
                    switch ($usage_type) {
                        case 'Cab':
                            $this->appendOfflineBillId('bookings',$usage_type,$booking_id,$inserted_id); $result=true;
                            mysqli_query($this->db,"UPDATE invoice SET status='9' WHERE $invoiceWhere");
                            $taxi_booking_ids[]=$booking_id;
                            break;
                    
                        case 'Bus':
                            $this->appendOfflineBillId('bus_bookings',$usage_type,$booking_id,$inserted_id); $result=true;
                            mysqli_query($this->db,"UPDATE bus_invoice SET status='9' WHERE $invoiceWhere");
                            $bus_booking_ids[]=$booking_id;
                            break;
                    
                        case 'Train':
                            $this->appendOfflineBillId('train_bookings',$usage_type,$booking_id,$inserted_id); $result=true;
                            mysqli_query($this->db,"UPDATE train_invoice SET status='9' WHERE $invoiceWhere");
                            $train_booking_ids[]=$booking_id;
                            break;
                    
                        case 'Hotel':
                            $this->appendOfflineBillId('hotel_bookings',$usage_type,$booking_id,$inserted_id); $result=true;
                            mysqli_query($this->db,"UPDATE hotel_invoice SET status='9' WHERE $invoiceWhere");
                            $hotel_booking_ids[]=$booking_id;
                            break;
                    
                        case 'Flight':
                            $this->appendOfflineBillId('flight_bookings',$usage_type,$booking_id,$inserted_id); $result=true;
                            mysqli_query($this->db,"UPDATE flight_invoice SET status='9' WHERE $invoiceWhere");
                            $flight_booking_ids[]=$booking_id;
                            break;
                        default:
                            $result = false;
                    }

                    if ($result) {
                        $mappingResult=mysqli_query($this->db,"INSERT INTO bills_offline_booking_mappings
                            (bill_offline_id,service_type,booking_id,previous_invoice_statuses,is_active,created_by)
                            VALUES('$inserted_id','$safeUsageType','$booking_id','$previousStatusesJson',1,'$admin_id')
                            ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),previous_invoice_statuses='$previousStatusesJson',is_active=1,removed_by=NULL,removed_at=NULL");
                        if (!$mappingResult) throw new Exception('Unable to map booking with offline bill: '.mysqli_error($this->db));
                        $mappingId=(int)mysqli_insert_id($this->db);
                        foreach ($previousInvoiceStatuses as $invoiceId=>$previousStatus) {
                            $invoiceId=(int)$invoiceId; $previousStatus=(int)$previousStatus;
                            if ($invoiceId>0&&!mysqli_query($this->db,"INSERT INTO bills_offline_booking_invoice_statuses(mapping_id,invoice_id,previous_status)
                                VALUES('$mappingId','$invoiceId','$previousStatus') ON DUPLICATE KEY UPDATE previous_status=VALUES(previous_status)")) {
                                throw new Exception('Unable to save invoice status history: '.mysqli_error($this->db));
                            }
                        }
                    }
                    
                    
                    
                    if (!$result) {
                        $hasError = true;
                        break; 
                    }

                }
                
                if (!$hasError) {
                    
                    $bus_booking_ids_str    = implode(',', $bus_booking_ids);
                    $train_booking_ids_str  = implode(',', $train_booking_ids);
                    $taxi_booking_ids_str   = implode(',', $taxi_booking_ids);
                    $hotel_booking_ids_str  = implode(',', $hotel_booking_ids);
                    $flight_booking_ids_str = implode(',', $flight_booking_ids);


                    mysqli_query($this->db, "UPDATE bills_offline SET is_bill_id_updated='1',bus_booking_ids='$bus_booking_ids_str',train_booking_ids='$train_booking_ids_str',
                    taxi_booking_ids='$taxi_booking_ids_str',hotel_booking_ids='$hotel_booking_ids_str',flight_booking_ids='$flight_booking_ids_str' WHERE id='$inserted_id'");
                    
                    
                }
            
                    
                $success = array('success' => "1", 'message' => "Bill #$reference_no Added Succuessfully", 'error' => "");
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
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
    }
    
    private function createNewFlightPassengerBill() 
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $taxivaxi_billing_entity = $this->_request['taxivaxi_billing_entity'];
        $company_id = $this->_request['company_id'];
        $billing_entity = $this->_request['billing_entity'];
        $billing_period = $this->_request['billing_period'];
        $services_billed_array = $this->_request['services_billed'];
        $is_ac_room = $this->_request['is_ac_room'];
        $is_tax_invoice = $this->_request['is_tax_invoice'];
        $email_ids = $this->_request['email_ids'];
        $cc_emails = $this->_request['cc_emails'];
        
        $details = $this->_request['details'];
        
        $comment = $this->_request['comment'];
        $bill_no = $this->_request['bill_no'];
        $bill_date = $this->_request['bill_date'];
        $bill_copy = $this->_request['bill_copy'];
        
        $is_add_payment = $this->_request['is_add_payment'];
        $payment_date = $this->_request['payment_date'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_amount_received = $this->_request['payment_amount_received'];
        $payment_tds = $this->_request['payment_tds'];
        $payment_total_amount = $this->_request['payment_total_amount'];
        $payment_reference_no = $this->_request['payment_reference_no'];
        $payment_receipt = $this->_request['payment_receipt'];
        $event_id = $this->_request['event_id'];
        $booking_id = $this->_request['booking_id'];
        
        $services_billed = '';
        foreach($services_billed_array as $service_id)
        {
            $services_billed .= $service_id.",";
        }
        $services_billed = rtrim($services_billed,",");

        $bill_data = $this->_request['bill_data'];
        // $data_array = $this->_request['data_array'];
        $failed_bookings = [];
        if (isset($this->_request['data_array'])) {
            $data_array = json_decode($this->_request['data_array'], true);
        }
        
        try 
        {
            mysqli_query($this->db,"UPDATE admins set client_email_ids = '$email_ids' WHERE id = ". $company_id ."");
            
            if($is_tax_invoice == 2){
                $query = "INSERT INTO bills_offline (tax_invoice_id,bill_date,is_tax_invoice,taxivaxi_billing_entity, admin_id, billing_entity_id, services_billed, 
                bill_data,bill_copy,comment,created_by,email_ids,billing_period,event_id)
                VALUES ('$bill_no','$bill_date','$is_tax_invoice','$taxivaxi_billing_entity', '$company_id', '$billing_entity', '$services_billed',
                '$bill_data','$bill_copy','$comment','$admin_id','$email_ids','$billing_period','$event_id')";
            }else{
                $query = "INSERT INTO bills_offline (is_tax_invoice,taxivaxi_billing_entity, admin_id, billing_entity_id, services_billed, 
                bill_data,bill_copy,comment,created_by,email_ids,billing_period,event_id)
                VALUES ('$is_tax_invoice','$taxivaxi_billing_entity', '$company_id', '$billing_entity', '$services_billed',
                '$bill_data','$bill_copy','$comment','$admin_id','$email_ids','$billing_period','$event_id')";
            }
            
            mysqli_query($this->db, $query);
            
            
            
            if (!mysqli_error($this->db)) {
                $inserted_id = mysqli_insert_id($this->db);

                $cq = mysqli_query($this->db, "SELECT corporate_code FROM admins where id='$company_id'");
                $cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);
                $corporate_code = $cqr['corporate_code'];

                $inserted_id_padded = str_pad($inserted_id, 5, '0', STR_PAD_LEFT);
    
                
                $reference_no = "TV" . $corporate_code . $inserted_id_padded;
               
                
                
                if($is_add_payment){
                    mysqli_query($this->db, "update bills_offline set payment_date = '$payment_date',payment_mode ='$payment_mode',payment_amount_received = '$payment_amount_received',
                    payment_tds = '$payment_tds',payment_reference_no = '$payment_reference_no',payment_receipt = '$payment_receipt'
                    where id = '$inserted_id'");
                    
                    $query = "INSERT INTO bills_offline_payment_log (bill_offline_id,payment_date,payment_mode,payment_amount_received, payment_tds, payment_total_amount, 
                    payment_reference_no,payment_receipt,created_by)
                    VALUES ('$inserted_id','$payment_date','$payment_mode', '$payment_amount_received', '$payment_tds', '$payment_total_amount',
                    '$payment_reference_no','$payment_receipt','$admin_id')";
                    
                    mysqli_query($this->db, $query);
                    
                }
                
                $reimbursement_amounts =0;
                $basic_values =0;
                $bill_amounts =0;
                $total_taxes =0;
                $cgst_taxes =0;
                $sgst_taxes =0;
                $igst_taxes =0;
                
                foreach($details as $index => $detail){
                    $no_of_bookings = $detail["no_of_bookings"];
                    $reimbursement_amount = $detail["reimbursement_amount"];
                    $subject = mysqli_real_escape_string($this->db,$detail["subject"]);
                    
                    $gst_percentage = $detail["gst_percentage"];
                    $cgst_percentage = $detail["cgst_percentage"];
                    $sgst_percentage = $detail["sgst_percentage"];
                    $igst_percentage = $detail["igst_percentage"];
                    $basic_value = $detail["basic_value"];
                    $cgst_tax = $detail["cgst_tax"];
                    $sgst_tax = $detail["sgst_tax"];
                    $igst_tax = $detail["igst_tax"];
                    $bill_amount = $detail["bill_amount"];

                    $reimbursement_amounts +=$reimbursement_amount;
                    $basic_values +=$basic_value;
                    $bill_amounts +=$bill_amount;
                    if($cgst_tax || $sgst_tax){
                        $tax = $cgst_tax + $sgst_tax;
                        $total_taxes += $tax;
                        $cgst_taxes += $cgst_tax;
                        $sgst_taxes += $sgst_tax;
                    }else{
                        $total_taxes += $igst_tax;
                        $igst_taxes += $igst_tax;
                    }
                    
                    $sub_total = $bill_amount - $cgst_tax - $sgst_tax - $igst_tax;
                    
                    $query = "INSERT INTO bills_offline_services (bill_offline_id, service_type, no_of_bookings, reimbursement_amount, 
                    	taxable_amount, cgst_amount, sgst_amount, igst_amount,total_amount,sub_total,billing_period,gst_tax,cgst_tax,sgst_tax,igst_tax,subject)
                    VALUES ('$inserted_id', '$index', '$no_of_bookings', '$reimbursement_amount',
                    '$basic_value', '$cgst_tax','$sgst_tax', '$igst_tax', '$bill_amount','$sub_total','$billing_period','$gst_percentage','$cgst_percentage','$sgst_percentage','$igst_percentage','$subject')";
                    
                    mysqli_query($this->db, $query);
                }

                $cgst_percentages = 0;
                $sgst_percentages = 0;
                $igst_percentages = 0;
                
                if($cgst_taxes > 0 || $sgst_taxes > 0){
                    $cgst_percentage = ($cgst_taxes/$basic_values) * 100;
                    $cgst_percentage = number_format($cgst_percentage, 2);
                    $cgst_percentages = $cgst_percentage . '%';
                    $sgst_percentage = ($sgst_taxes/$basic_values) * 100;
                    $sgst_percentage = number_format($sgst_percentage, 2);
                    $sgst_percentages = $sgst_percentage . '%';
                }else{
                    $igst_percentage = ($igst_taxes/$basic_values) * 100;
                    $igst_percentage = number_format($igst_percentage, 2);
                    $igst_percentages = $igst_percentage . '%';
                }
                
                $sql = mysqli_query($this->db,"
                SELECT 
                    be.entity_name as billing_entity_name,a.sms_sender_id,
                    be.billing_company_name,
                    be.contact_name as billing_entity_contact_name,
                    be.contact_email as billing_entity_contact_email,
                    be.contact_no as billing_entity_contact_no,
                    be.address_1 as billing_entity_adddress_1,
                    be.address_2 as billing_entity_adddress_2,
                    be.address_3 as billing_entity_adddress_3,
                    be.gst_id as billing_entity_gst,
                    be.billing_state_id as entity_state_id,
                    be.billing_state as billing_state_name,
                    tbe.gst_code,
                    tbe.billing_state,
                    a.*,bills_offline.*,
                    tbe.address_1,
                    tbe.address_2,
                    tbe.address_3,
                    tbe.gst_id,
                    GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names
                FROM 
                    bills_offline 
                LEFT JOIN 
                    admins AS a ON bills_offline.admin_id = a.id
                LEFT JOIN 
                    taxivaxi_billing_entities AS tbe ON bills_offline.taxivaxi_billing_entity = tbe.id
                LEFT JOIN 
                    billing_entities AS be ON bills_offline.billing_entity_id = be.id
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, bills_offline.services_billed)
                WHERE 
                    bills_offline.id = ". $inserted_id ."
                GROUP BY 
                be.entity_name, 
                tbe.gst_code, 
                tbe.billing_state, 
                bills_offline.id,
                tbe.address_1,
                tbe.address_2,
                tbe.address_3,
                tbe.gst_id
                ");
               
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                $sms_sender_id = $rlt['sms_sender_id'];
                
                mysqli_query($this->db, "update bills_offline set bill_reference_no = '$reference_no',cgst_percentage = '$cgst_percentage',sgst_percentage = '$sgst_percentage',
                igst_percentage = '$igst_percentage',total_cgst = '$cgst_taxes',total_sgst = '$sgst_taxes',total_igst = '$igst_taxes'
                where id = '$inserted_id'");
                
                
                if($is_tax_invoice == 2){
                    $sqlbooking = mysqli_query($this->db,
                        "SELECT no_of_seats, total_ex_tax_fees,fi.tax_and_fees,fi.gst_k3,fi.taxivaxi_charge,fi.taxivaxi_tax_charge,fi.sub_total,fi.total 
                         FROM flight_invoice fi
                         INNER JOIN flight_bookings fb ON fi.booking_id = fb.id
                         WHERE fi.booking_id = '$booking_id'"
                    );
                    
                    $booking = mysqli_fetch_array($sqlbooking, MYSQLI_ASSOC);
                    $passenger_count = $booking['no_of_seats']; 
                    $booking_reimbursment_amount = $booking['total'];
                    $reimbursment_amount_per_passenger = $booking_reimbursment_amount / $passenger_count;
                    $taxable_amount=$booking['taxivaxi_charge'];
                    $taxable_amount_per_passenger = $taxable_amount / $passenger_count;
                    $total_per_passenger = $booking['sub_total'] / $passenger_count;
                 
                    $tax_amount=$booking['taxivaxi_tax_charge'];
                    $tax_amount_per_passenger = $tax_amount / $passenger_count;


                    $sqlservice = mysqli_query($this->db,"SELECT p.people_name,p.id,p.people_email,p.people_contact,fbf.flight_name,fbf.flight_no,fbf.pnr_no,fbf.from_city,fbf.to_city,fi.vendor_tax_amount,fi.paid_by_taxivaxi,fi.sac_code,fi.total_ex_tax_fees,fi.tax_and_fees,fi.gst_k3,fi.total,fi.taxivaxi_charge,fi.taxivaxi_tax_charge,fpd.ticket_no,fb.departure_date from people `p`
							INNER JOIN people_flight_bookings pb ON pb.people_id = p.id
                            INNER JOIN flight_booking_flights `fbf` ON pb.booking_id=fbf.booking_id
                            INNER JOIN flight_bookings `fb` ON fb.id=fbf.booking_id
                            INNER JOIN flight_invoice `fi` ON fb.id=fi.booking_id
                            INNER JOIN flight_passenger_details `fpd` ON fbf.id=fpd.flight_booking_flight_id
                            LEFT JOIN designations d ON d.id = p.designation
                            LEFT JOIN flight_budget_policies fbp ON fbp.band_id = d.band_id
                            LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id
							where pb.booking_id = '$booking_id' group by fpd.id");
                    
                    while ($rltservice = mysqli_fetch_array($sqlservice, MYSQLI_ASSOC)) {
                        $rltservice['reimbursment_amount'] = round($reimbursment_amount_per_passenger, 2);
                        $rltservice['taxable_amount'] = round($taxable_amount_per_passenger, 2);
                        $rltservice['tax_amount'] = round($tax_amount_per_passenger, 2);
                        $rltservice['total_taxable_non_taxable_amount'] = round($total_per_passenger, 2);
                        
                        $rlt['passengers'][] = $rltservice;
                    }
                    
               
                    
                    if($cgst_percentages != 0 || $sgst_percentages != 0){
                        $rlt['cgst_percentage'] = $cgst_percentages;
                        $rlt['sgst_percentage'] = $sgst_percentages;
                        $rlt['cgst_amount'] = $cgst_taxes;
                        $rlt['sgst_amount'] = $sgst_taxes;
                    }else{
                        $rlt['igst_percentage'] = $igst_percentages;
                        $rlt['igst_amount'] = $igst_taxes;
                    }
                    
                    $rlt['sub_total'] = $bill_amounts - $cgst_taxes - $sgst_taxes - $igst_taxes;
                    $sub_total = $bill_amounts - $cgst_taxes - $sgst_taxes - $igst_taxes;
                    $rlt['taxable_amount'] = $basic_values;
                    $rlt['total_amount'] = $bill_amounts;
                    
                    
                    $rlt['head'] = 'TAX INVOICE';
                    $rlt['basehead'] = 'Bill';
                    $rlt['billno'] = 'Period';
                    $rlt['reimbursement'] = 'Reimbursement Amount';
                    $rlt['reimbursement_amounts'] = $reimbursement_amounts;
                    $rlt['name'] = 'bill_voucher_'.$rlt['id'];
                    $rlt['foldername'] = 'bill_vouchers';
                    $rlt['bill_reference_no'] = $bill_no;
               
                    if($reimbursement_amounts > 0){
                        $rlt['colspan'] = 7;
                    }else{
                        $rlt['colspan'] = 5;
                    }
                
             
                   $html = $this->createServiceNewPassengerWiseBillHTML($rlt); 

                  
                    $bill_ref_no = $rlt['bill_reference_no'];
                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
    
                    mysqli_query($this->db, "UPDATE bills_offline SET bill_voucher = '$pdf_path',status = 2 WHERE id = '$inserted_id'");
                    
                }
                
                
                $payable_amount = $bill_amounts - (($basic_values * 2) / 100);
                
               
                
                mysqli_query($this->db, "UPDATE bills_offline SET sub_total = '$sub_total', reimbursement_amount = '$reimbursement_amounts', basic_value = '$basic_values',
                total_tax='$total_taxes', bill_amount = '$bill_amounts',payable_amount = '$payable_amount',bill_reference_no = '$reference_no' WHERE id = '$inserted_id'");
                
                
                mysqli_query($this->db, "INSERT INTO bills_offline_balance_logs (bill_offline_id,admin_id,action_by,balance, created_by)
                    VALUES ('$inserted_id','$company_id','add','$bill_amounts', '$admin_id')");
                    
                $sqlbalance = mysqli_query($this->db,"SELECT * from bill_offline_admin_opening_balance
                    WHERE admin_id = ". $company_id ."");
                    
                $rltbalance = mysqli_fetch_array($sqlbalance, MYSQLI_ASSOC);
                $balance = $rltbalance['balance'];
                
                $total_balance = $balance + $bill_amounts;
                
                mysqli_query($this->db,"UPDATE bills_offline SET closing_balance = '$total_balance',opening_balance = '$balance' WHERE id = '$inserted_id'");
                    
                mysqli_query($this->db, "UPDATE bill_offline_admin_opening_balance SET balance = '$total_balance' WHERE admin_id = '$company_id'");
                $is_tax_invoice=1;
     
                if($is_tax_invoice == 1){
                    $billing_entity_name = $rlt['billing_entity_name'];
                    $service_names = $rlt['service_names'];
                    $admin_name = $rlt['contact_name'];
                    $email_ids = explode(",", $email_ids);
                    
                    $cc_emails = isset($this->_request['cc_emails']) && !empty($this->_request['cc_emails']) 
                    ? explode(",", $this->_request['cc_emails']) 
                    : [];
            
                    list($start_date, $end_date) = explode(" - ", $billing_period);

                    $start = new DateTime($start_date);
                    $end = new DateTime($end_date);
                    
                    $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
                    $end_formatted = $end->format('d M Y'); 

                    $mail_subject = $billing_entity_name. " | CoTrav Billing Summary for Approval | " . $start_formatted . " to " . $end_formatted ;
                    $bill_period= $start_formatted . " to " . $end_formatted;
                      
                    // foreach($email_ids as $email_id){
                        $default_cc = "himanshi.rehani@cotrav.co,accounts@cotrav.co";
                        $default_cc_array = explode(',', $default_cc);
                        
                        $cc = !empty($cc_emails) ? array_merge($default_cc_array, $cc_emails) : $default_cc_array;
                        
                        $cc = implode(',', $cc);
                        
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>Please find attached the MIS / Billing Summary for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges. </p>
                                
                                <p>We kindly request that you review and validate the same at your earliest convenience so that we can raise the Tax Invoice accordingly.</p>
                                
                                
                                <p>Please note that we will raise the invoice once we receive the approval and once the invoice is raised, it will be difficult to change the invoice because the invoice generation process is computerized.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                        
                            // $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "bookings@cotrav.co",$cc,"",$bill_data);
                        }else if($sms_sender_id == '5'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>Please find attached the MIS / Billing Summary for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges. </p>
                                
                                <p>We kindly request that you review and validate the same at your earliest convenience so that we can raise the Tax Invoice accordingly.</p>
                                
                                
                                <p>Please note that we will raise the invoice once we receive the approval and once the invoice is raised, it will be difficult to change the invoice because the invoice generation process is computerized.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";

                            // $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$bill_data);
                        }
                        
                        // sendEmail($email_id, $mail_subject, $mail_body);

                      
                    // }
                    
                }
                
                $paid_amount = $payment_amount_received + $payment_tds;
                
                if($is_add_payment){
                    if($bill_amounts == $paid_amount || $paid_amount > $bill_amounts || $paid_amount >= ($bill_amounts - 10)){
                        mysqli_query($this->db, "UPDATE bills_offline SET status =4 ,payment_status = 1 WHERE id = '$inserted_id'");        
                    }else{
                        $diff = $bill_amounts - $payment_amount_received - $payment_tds;
                        mysqli_query($this->db, "UPDATE bills_offline SET status =3 ,payment_status = 2,payment_diff = '$diff' WHERE id = '$inserted_id'");        
                    }
                }
                 file_put_contents('booking.log', print_r($data_array, true), FILE_APPEND);
                 $hasError = false;
                foreach($data_array as $data){
                    $booking_id = preg_replace('/\D/', '', $data[0]);
                    $usage_type=$data[1];
                    $logLine = "Booking ID: $booking_id | Usage Type: $usage_type" . PHP_EOL;

                    // Append to log file
                   
                    
                 switch ($usage_type) {
                    case 'Cab':
                        $result=mysqli_query($this->db,"UPDATE bookings SET offline_bill_id='$inserted_id' WHERE id='$booking_id'"); 
                        break;
                
                    case 'Bus':
                        $result=mysqli_query($this->db,"UPDATE bus_bookings SET offline_bill_id='$inserted_id' WHERE id='$booking_id'"); 
                        break;
                
                    case 'Train':
                        $result=mysqli_query($this->db,"UPDATE train_bookings SET offline_bill_id='$inserted_id' WHERE id='$booking_id'"); 
                        break;
                
                    case 'Hotel':
                        $result=mysqli_query($this->db,"UPDATE hotel_bookings SET offline_bill_id='$inserted_id' WHERE id='$booking_id'"); 
                        break;
                
                    case 'Flight':
                        $result=mysqli_query($this->db,"UPDATE flight_bookings SET offline_bill_id='$inserted_id' WHERE id='$booking_id'"); 
                        break;
                    default:
                        $result = false;
                }

                if (!$result) {
                    $hasError = true;
                    break; 
                }
                }
                
                if (!$hasError) {
                    mysqli_query($this->db, "UPDATE bills_offline SET is_bill_id_updated='1' WHERE id='$inserted_id'");
                }
            
                    
                $success = array('success' => "1", 'message' => "Bill #$reference_no Added Succuessfully", 'error' => $pdf_path);
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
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
    }

    private function editClientBill() 
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $bill_id = $this->_request['bill_id'];
        $taxivaxi_billing_entity = $this->_request['taxivaxi_billing_entity'];
        $company_id = $this->_request['company_id'];
        $billing_period = $this->_request['billing_period'];
        $billing_entity = $this->_request['billing_entity'];
        $services_billed_array = $this->_request['services_billed'];
        $is_ac_room = $this->_request['is_ac_room'];
        $email_ids = $this->_request['email_ids'];
        
        $details = $this->_request['details'];
        
        $comment = $this->_request['comment'];
        $bill_no = $this->_request['bill_no'];
        $bill_date = $this->_request['bill_date'];
        $bill_copy = $this->_request['bill_copy'];
        
        $is_add_payment = $this->_request['is_add_payment'];
        $payment_date = $this->_request['payment_date'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_amount_received = $this->_request['payment_amount_received'];
        $payment_tds = $this->_request['payment_tds'];
        $payment_total_amount = $this->_request['payment_total_amount'];
        $payment_reference_no = $this->_request['payment_reference_no'];
        $payment_receipt = $this->_request['payment_receipt'];
        
        $services_billed = '';
        foreach($services_billed_array as $service_id)
        {
            $services_billed .= $service_id.",";
        }
        $services_billed = rtrim($services_billed,",");

        $bill_data = $this->_request['bill_data'];

        $is_tax_invoice = $this->_request['is_tax_invoice'];
        
        try 
        {
                
            
            mysqli_query($this->db,"UPDATE admins set client_email_ids = '$email_ids' WHERE id = ". $company_id ."");
            
            if($is_tax_invoice == 2){
                $query = "UPDATE bills_offline SET tax_invoice_id = '$bill_no',bill_date='$bill_date',is_tax_invoice = '$is_tax_invoice',taxivaxi_billing_entity = '$taxivaxi_billing_entity',
                admin_id = '$company_id',billing_entity_id = '$billing_entity',services_billed = '$services_billed',
                bill_data = '$bill_data',bill_copy = '$bill_copy',
                comment = '$comment',modified_by = '$admin_id',email_ids = '$email_ids',billing_period ='$billing_period'
                WHERE id = '$bill_id'";
            }else{
                $query = "UPDATE bills_offline SET is_tax_invoice = '$is_tax_invoice',taxivaxi_billing_entity = '$taxivaxi_billing_entity',
                admin_id = '$company_id',billing_entity_id = '$billing_entity',services_billed = '$services_billed',
                bill_data = '$bill_data',bill_copy = '$bill_copy',
                comment = '$comment',modified_by = '$admin_id',email_ids = '$email_ids',billing_period ='$billing_period'
                WHERE id = '$bill_id'";
            }
           
            mysqli_query($this->db, $query);
            
            if (!mysqli_error($this->db)) {
                
                if($is_add_payment){
                    mysqli_query($this->db, "update bills_offline set payment_date = '$payment_date',payment_mode ='$payment_mode',payment_amount_received = '$payment_amount_received',
                    payment_tds = '$payment_tds',payment_reference_no = '$payment_reference_no',payment_receipt = '$payment_receipt'
                    where id = '$bill_id'");
                    
                    $query = "INSERT INTO bills_offline_payment_log (bill_offline_id,payment_date,payment_mode,payment_amount_received, payment_tds, payment_total_amount, 
                    payment_reference_no,payment_receipt,created_by)
                    VALUES ('$bill_id',$payment_date','$payment_mode', '$payment_amount_received', '$payment_tds', '$payment_total_amount',
                    '$payment_reference_no','$payment_receipt','$admin_id')";
                    
                    mysqli_query($this->db, $query);
                    
                }
                
                $reimbursement_amounts =0;
                $basic_values =0;
                $bill_amounts =0;
                $total_taxes =0;
                $cgst_taxes =0;
                $sgst_taxes =0;
                $igst_taxes =0;

                $sql_zone = mysqli_query($this->db, "SELECT id,service_type
                from bills_offline_services 
                where bill_offline_id = '$bill_id'");
                
               

                while ($rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC)) 
                {
                    $service_type = $rlt_zone['service_type'];
                    $bill_offline_id = $rlt_zone['id'];

                    $is_found_in_details = false;

                    foreach ($details as $index => $detail) {
                        if ($service_type == $index) {
                            $is_found_in_details = true;
                            break; 
                        }
                    }

                    if (!$is_found_in_details) {
                        $query = "UPDATE bills_offline_services 
                        SET is_deleted = 1, delete_datetime = NOW()
                        WHERE id = '$bill_offline_id'";
                
                        mysqli_query($this->db, $query);

                        $deletequery = "INSERT INTO bills_offline_services_delete_log (deleted_by,bill_offline_service_id) VALUES ('$admin_id','$bill_offline_id')";
                        
                        mysqli_query($this->db, $deletequery);
                    }

                }
                
                
                foreach($details as $index => $detail){
                    $billing_peried = $detail["billing_period"];
                    $subject = mysqli_real_escape_string($this->db,$detail["subject"]);
                    $gst_percentage = $detail["gst_percentage"];
                    $cgst_percentage = $detail["cgst_percentage"];
                    $sgst_percentage = $detail["sgst_percentage"];
                    $igst_percentage = $detail["igst_percentage"];
                    $no_of_bookings = $detail["no_of_bookings"];
                    $reimbursement_amount = $detail["reimbursement_amount"];
                    $basic_value = $detail["basic_value"];
                    $cgst_tax = $detail["cgst_tax"];
                    $sgst_tax = $detail["sgst_tax"];
                    $igst_tax = $detail["igst_tax"];
                    $bill_amount = $detail["bill_amount"];

                    $reimbursement_amounts +=$reimbursement_amount;
                    $basic_values +=$basic_value;
                    $bill_amounts +=$bill_amount;
                    if($cgst_tax || $sgst_tax){
                        $tax = $cgst_tax + $sgst_tax;
                        $total_taxes += $tax;
                        $cgst_taxes += $cgst_tax;
                        $sgst_taxes += $sgst_tax;
                    }else{
                        $total_taxes += $igst_tax;
                        $igst_taxes += $igst_tax;
                    }
                    $sub_total = $bill_amount - $cgst_tax - $sgst_tax - $igst_tax;

                    $sql_zone = mysqli_query($this->db, "SELECT id,service_type
                    from bills_offline_services 
                    where bill_offline_id = '$bill_id'
                    AND service_type = '$index'");

                    $rlt = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
                    
                    

                    if(!empty($rlt)){
                        
                        $bill_offline_id = $rlt['id'];

                        $query = "UPDATE bills_offline_services SET no_of_bookings = '$no_of_bookings',reimbursement_amount = '$reimbursement_amount',taxable_amount = '$basic_value', 
                        cgst_amount = '$cgst_tax',sgst_amount = '$sgst_tax',igst_amount = '$igst_tax',is_deleted = 0,subject = '$subject',
                        total_amount = '$bill_amount',sub_total = '$sub_total',billing_period = '$billing_peried',gst_tax ='$gst_percentage',cgst_tax='$cgst_percentage',sgst_tax='$sgst_percentage',igst_tax='$igst_percentage'
                        WHERE id = '$bill_offline_id'";

                        mysqli_query($this->db, $query);
                        
                    }else{
                        
                        
                        $query = "INSERT INTO bills_offline_services (bill_offline_id, service_type, no_of_bookings, reimbursement_amount, 
                        taxable_amount, cgst_amount, sgst_amount, igst_amount,total_amount,sub_total,created_by,billing_period,gst_tax,cgst_tax,sgst_tax,igst_tax,subject)
                        VALUES ('$bill_id', '$index', '$no_of_bookings', '$reimbursement_amount',
                        '$basic_value', '$cgst_tax','$sgst_tax', '$igst_tax', '$bill_amount','$sub_total','$admin_id','$billing_peried','$gst_percentage','$cgst_percentage','$sgst_percentage','$igst_percentage','$subject')";
                        
                        mysqli_query($this->db, $query);
                    }
                    
                    
                    
                    
                    
                    $sqlbalance = mysqli_query($this->db,"SELECT * from bill_offline_admin_opening_balance
                        WHERE admin_id = ". $company_id ."");
                        
                    $rltbalance = mysqli_fetch_array($sqlbalance, MYSQLI_ASSOC);
                    $balance = $rltbalance['balance'];
                    
                    $sqlbalancelog = mysqli_query($this->db,"SELECT * from bills_offline_balance_logs
                        WHERE admin_id = $company_id and bill_offline_id =$bill_id
                        ORDER BY id DESC 
                        LIMIT 1");
                        
                    
                        
                    $rltbalancelog = mysqli_fetch_array($sqlbalancelog, MYSQLI_ASSOC);
                    
                    $balance_log = $rltbalancelog['balance'];
                    $total_balance = $balance - $balance_log;
                    
                    
                    $total_balance = $total_balance + $bill_amount;
                    
                    mysqli_query($this->db, "UPDATE bill_offline_admin_opening_balance SET balance = '$total_balance' WHERE admin_id = '$company_id'");
                    
                    mysqli_query($this->db,"UPDATE bills_offline SET closing_balance = '$total_balance' WHERE id = '$bill_offline_id'");
                    
                    mysqli_query($this->db, "INSERT INTO bills_offline_balance_logs (bill_offline_id,admin_id,action_by,balance, created_by)
                    VALUES ('$bill_id','$company_id','edit','$bill_amount', '$admin_id')");
                }

                

                $cgst_percentages = 0;
                $sgst_percentages = 0;
                $igst_percentages = 0;
                
                if($cgst_taxes > 0 || $cgst_taxes > 0){
                    $cgst_percentage = ($cgst_taxes/$basic_values) * 100;
                    $cgst_percentage = number_format($cgst_percentage, 2);
                    $cgst_percentages = $cgst_percentage . '%';
                    $sgst_percentage = ($sgst_taxes/$basic_values) * 100;
                    $sgst_percentage = number_format($sgst_percentage, 2);
                    $sgst_percentages = $sgst_percentage . '%';
                }else{
                    $igst_percentage = ($igst_taxes/$basic_values) * 100;
                    $igst_percentage = number_format($igst_percentage, 2);
                    $igst_percentages = $igst_percentage . '%';
                }
                
                
                $sql = mysqli_query($this->db,"
                SELECT 
                    be.entity_name as billing_entity_name,
                    be.billing_company_name,
                    be.contact_name as billing_entity_contact_name,
                    be.contact_email as billing_entity_contact_email,
                    be.contact_no as billing_entity_contact_no,
                    be.address_1 as billing_entity_adddress_1,
                    be.address_2 as billing_entity_adddress_2,
                    be.address_3 as billing_entity_adddress_3,
                    be.gst_id as billing_entity_gst,
                    be.billing_state_id as entity_state_id,
                    be.billing_state as billing_state_name,
                    tbe.gst_code,
                    tbe.billing_state,
                    a.*,
                    bills_offline.*,
                    tbe.address_1,
                    tbe.address_2,
                    tbe.address_3,
                    tbe.gst_id,
                    GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names
                FROM 
                    bills_offline 
                LEFT JOIN 
                    admins AS a ON bills_offline.admin_id = a.id
                LEFT JOIN 
                    taxivaxi_billing_entities AS tbe ON bills_offline.taxivaxi_billing_entity = tbe.id
                LEFT JOIN 
                    billing_entities AS be ON bills_offline.billing_entity_id = be.id
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, bills_offline.services_billed)
                WHERE 
                    bills_offline.id = ". $bill_id ."
                GROUP BY 
                be.entity_name, 
                tbe.gst_code, 
                tbe.billing_state, 
                bills_offline.id,
                tbe.address_1,
                tbe.address_2,
                tbe.address_3,
                tbe.gst_id
                ");
               
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $sms_sender_id = $rlt['sms_sender_id'];
                
                
                mysqli_query($this->db, "update bills_offline set cgst_percentage = '$cgst_percentage',sgst_percentage = '$sgst_percentage',
                igst_percentage = '$igst_percentage',total_cgst = '$cgst_taxes',total_sgst = '$sgst_taxes',total_igst = '$igst_taxes'
                where id = '$bill_id'");
                    
                if($is_tax_invoice == 2){
                    $sqlservice = mysqli_query($this->db,"SELECT bos.*,service_types.service_name,service_types.sac_code FROM bills_offline_services bos 
                    LEFT JOIN bills_offline ON bos.bill_offline_id = bills_offline.id
                    LEFT JOIN service_types ON service_types.id = bos.service_type 
                    WHERE bills_offline.id = ". $bill_id ."");
                    
                    while ($rltservice = mysqli_fetch_array($sqlservice, MYSQLI_ASSOC)) {
                        $rlt['services'][] = $rltservice;
                    }
                    
                    if($cgst_percentages != 0 || $sgst_percentages != 0){
                        $rlt['cgst_percentage'] = $cgst_percentages;
                        $rlt['sgst_percentage'] = $sgst_percentages;
                        $rlt['cgst_amount'] = $cgst_taxes;
                        $rlt['sgst_amount'] = $sgst_taxes;
                    }else{
                        $rlt['igst_percentage'] = $igst_percentages;
                        $rlt['igst_amount'] = $igst_taxes;
                    }
                    
                    $rlt['sub_total'] = $bill_amounts - $cgst_taxes - $sgst_taxes - $igst_taxes;
                    $sub_total = $bill_amounts - $cgst_taxes - $sgst_taxes - $igst_taxes;
                    $rlt['taxable_amount'] = $basic_values;
                    $rlt['total_amount'] = $bill_amounts;
                    
                    
                    $rlt['head'] = 'TAX INVOICE';
                    $rlt['basehead'] = 'Bill';
                    $rlt['billno'] = 'Period';
                    $rlt['reimbursement'] = 'Reimbursement Amount';
                    $rlt['reimbursement_amounts'] = $reimbursement_amounts;
                    $rlt['name'] = 'bill_voucher_'.$rlt['id'];
                    $rlt['foldername'] = 'bill_vouchers';
                    $rlt['bill_reference_no'] = $bill_no;
                    
                    if($reimbursement_amounts > 0){
                        $rlt['colspan'] = 6;
                    }else{
                        $rlt['colspan'] = 5;
                    }
                    
                    $html = $this->createServiceNewBillHTML($rlt);
                    $bill_ref_no = $rlt['bill_reference_no'];
                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
    
                    mysqli_query($this->db, "UPDATE bills_offline SET bill_voucher = '$pdf_path',status = 2 WHERE id = '$bill_id'");
                    
                }
                
                $payable_amount = $bill_amounts - (($basic_values * 2) / 100);
                
                mysqli_query($this->db, "UPDATE bills_offline SET sub_total = '$sub_total', reimbursement_amount = '$reimbursement_amounts', basic_value = '$basic_values',
                total_tax='$total_taxes', bill_amount = '$bill_amounts',payable_amount = '$payable_amount' WHERE id = '$bill_id'");
                
                if($is_tax_invoice = 1){
                    $billing_entity_name = $rlt['billing_entity_name'];
                    $service_names = $rlt['service_names'];
                    $admin_name = $rlt['contact_name'];
                    $email_ids = explode(",", $email_ids);
                    
                    $cc_emails = isset($this->_request['cc_emails']) && !empty($this->_request['cc_emails']) 
                    ? explode(",", $this->_request['cc_emails']) 
                    : [];
                    
                    list($start_date, $end_date) = explode(" - ", $billing_period);

                    $start = new DateTime($start_date);
                    $end = new DateTime($end_date);
                    
                    $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
                    $end_formatted = $end->format('d M Y'); 

                    $mail_subject = $billing_entity_name. " | CoTrav Billing Summary for Approval | " . $start_formatted . " to " . $end_formatted ;
                    $bill_period= $start_formatted . " to " . $end_formatted;
                    // foreach($email_ids as $email_id){
                        $default_cc = "himanshi.rehani@cotrav.co,accounts@cotrav.co";
                        $default_cc_array = explode(',', $default_cc);
                        
                        $cc = !empty($cc_emails) ? array_merge($default_cc_array, $cc_emails) : $default_cc_array;
                        
                        $cc = implode(',', $cc);
                        
                        // $default_cc ="himanshi.rehani@cotrav.co,accounts@cotrav.co";
                        
                        // $cc = !empty($cc_emails) ? array_merge($default_cc, $cc_emails) : $default_cc;
                        
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>Please find attached the MIS / Billing Summary for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges. </p>
                                
                                <p>We kindly request that you review and validate the same at your earliest convenience so that we can raise the Tax Invoice accordingly.</p>
                                
                                
                                <p>Please note that we will raise the invoice once we receive the approval and once the invoice is raised, it will be difficult to change the invoice because the invoice generation process is computerized.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                        

                            $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$bill_data);
                        }else if($sms_sender_id == '5'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>Please find attached the MIS / Billing Summary for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges. </p>
                                
                                <p>We kindly request that you review and validate the same at your earliest convenience so that we can raise the Tax Invoice accordingly.</p>
                                
                                
                                <p>Please note that we will raise the invoice once we receive the approval and once the invoice is raised, it will be difficult to change the invoice because the invoice generation process is computerized.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";
                        

                             $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$bill_data);
                        }
                        
                        // sendEmail($email_id, $mail_subject, $mail_body);

                        // $response = array('success' => "0", 'error' => $mail_body);
                        // $this->response($this->json($response), 200);
                    // }
                    
                }
                
                $paid_amount = $payment_amount_received + $payment_tds;
                
                if($is_add_payment){
                    if($bill_amounts == $paid_amount  || $paid_amount > $bill_amounts || $paid_amount >= ($bill_amounts - 10)){
                        mysqli_query($this->db, "UPDATE bills_offline SET status = 4 ,payment_status = 1 WHERE id = '$bill_id'");        
                    }else{
                        $diff = $bill_amounts - $payment_amount_received - $payment_tds;
                        mysqli_query($this->db, "UPDATE bills_offline SET status = 3 ,payment_status = 2,payment_diff = '$diff' WHERE id = '$bill_id'");        
                    }
                }
                $bill_ref_no = $rlt['bill_reference_no'];
                $success = array('success' => "1", 'message' => "Bill $bill_ref_no Updated Succuessfully", 'error' => "");
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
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
    }
    
    private function getAllAdminOfflineBills() {
        
        $token_id = $this->_request['access_token'];
        $type = intval($this->_request['type']);
        $user = $this->_request['user'];
        
        
        
        $client_id = $this->_request['client_id'];
        $search_date = $this->_request['search_date'];
        
        $search_admin_id = $this->_request['search_admin_id'];
        $search_billing_entity = $this->_request['search_billing_entity'];
        $search_billing_reference_id = $this->_request['search_billing_reference_id'];
        $search_service_period = $this->_request['search_service_period'];
        $search_invoice_no = $this->_request['search_invoice_no'];
        $search_bill_date = $this->_request['search_bill_date'];
        
        $bill_reference_no = $this->_request['bill_reference_no'];
        
        $current_year = date('y'); // 26, 27, 28...
        
        // $current_year = 26;
        
        $admin_id = 0;

        try {
            if ($user == 'Admin') 
            {
                $admin = $this->checkAdmin($token_id);
                $admin_id = $admin['admin_id'];
            } 
            else
            {
                $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
            }
            
            if ($user == 'Admin'){
                $query = "SELECT b.reimbursement_invoice_id,b.payment_receipt as main_receipt,a.client_email_ids,b.id,b.tax_invoice_id,b.payment_diff,b.payment_total_amount,b.approve_email,b.payable_amount,b.payment_amount_received,b.payment_status, b.basic_value, b.management_fees,b.reimbursement_amount, b.total_tax `gst`, b.extras, b.bill_amount, b.status, b.created,b.modified, b.bill_date, b.admin_id,
                b.bill_reference_no, b.bill_data, b.bill_copy, b.billing_period, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,b.created_by,b.modified_by,created_taxivaxi.username as created_name,modified_taxivaxi.username as modified_name, a.corporate_name,
                be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,b.bill_date,b.approve_time as client_verified_at,b.approver_id,client_verified.contact_name as client_verified_by,b.verified_at as taxivaxi_verified_at,b.verified_by,taxivaxi_verified.username as taxivaxi_verified_by,
                b.bill_generated_at,b.bill_generated_by,bill_generated.username as bill_generated_name,b.payment_modified_at,b.payment_modified_by,payment_added.username as payment_added_name,b.payment_date,b.month_late_remark,boaob.balance as closing_balance,boaob.opening_balance,b.dsc_copy,b.opening_balance as op_balance,b.closing_balance as cl_balance,e.event_name,e.event_code
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id 
                LEFT JOIN bill_offline_admin_opening_balance boaob
                ON boaob.billing_entity_id = be.id
                AND boaob.selected_year = '$current_year'
                LEFT JOIN taxivaxi_admins `created_taxivaxi` ON created_taxivaxi.id = b.created_by
                LEFT JOIN taxivaxi_admins `modified_taxivaxi` ON modified_taxivaxi.id = b.modified_by
                LEFT JOIN admins `client_verified` ON client_verified.id = b.approver_id
                LEFT JOIN taxivaxi_admins `taxivaxi_verified` ON taxivaxi_verified.id = b.verified_by
                LEFT JOIN taxivaxi_admins `bill_generated` ON bill_generated.id = b.bill_generated_by
                LEFT JOIN events `e` ON b.event_id = e.id
                LEFT JOIN taxivaxi_admins `payment_added` ON payment_added.id = b.payment_modified_by";
                
                $query .= " where   b.is_deleted = 0 ";
                
                if($admin_id)
                    $query .= " and b.admin_id = '$admin_id'";
            }else{
                $query = "SELECT b.system_generated,b.reimbursement_invoice_id,b.biling_type,b.dsc_copy,b.payment_receipt as main_receipt,a.client_email_ids,b.id,b.tax_invoice_id,b.payment_diff,b.payment_total_amount,b.approve_email,b.payable_amount,b.payment_amount_received,b.payment_status, b.basic_value, b.management_fees,b.reimbursement_amount, b.total_tax `gst`, b.extras, b.bill_amount, b.status, b.created,b.modified, b.bill_date, b.admin_id,
                b.bill_reference_no, b.bill_data, b.bill_copy, b.billing_period, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,b.created_by,b.modified_by,created_taxivaxi.username as created_name,modified_taxivaxi.username as modified_name, a.corporate_name,
                be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,b.bill_date,b.approve_time as client_verified_at,b.approver_id,client_verified.contact_name as client_verified_by,b.verified_at as taxivaxi_verified_at,b.verified_by,taxivaxi_verified.username as taxivaxi_verified_by,
                b.bill_generated_at,b.bill_generated_by,bill_generated.username as bill_generated_name,b.payment_modified_at,b.payment_modified_by,payment_added.username as payment_added_name,b.payment_date,b.month_late_remark,boaob.balance as closing_balance,boaob.opening_balance,b.dsc_copy,b.opening_balance as op_balance,b.closing_balance as cl_balance,
                (CASE 
                WHEN b.status = 2 AND b.bill_generated_at IS NOT NULL AND DATEDIFF(CURDATE(), b.bill_generated_at) > 30 
                THEN 1 
                END) AS days_count,e.event_name,e.event_code
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id 
                LEFT JOIN bill_offline_admin_opening_balance boaob
                ON boaob.billing_entity_id = be.id
                AND boaob.selected_year = '$current_year'
                LEFT JOIN taxivaxi_admins `created_taxivaxi` ON created_taxivaxi.id = b.created_by
                LEFT JOIN taxivaxi_admins `modified_taxivaxi` ON modified_taxivaxi.id = b.modified_by
                LEFT JOIN admins `client_verified` ON client_verified.id = b.approver_id
                LEFT JOIN taxivaxi_admins `taxivaxi_verified` ON taxivaxi_verified.id = b.verified_by
                LEFT JOIN taxivaxi_admins `bill_generated` ON bill_generated.id = b.bill_generated_by
                LEFT JOIN events `e` ON b.event_id = e.id
                LEFT JOIN taxivaxi_admins `payment_added` ON payment_added.id = b.payment_modified_by WHERE 1 and b.is_deleted = 0 ";
                
                if($client_id)
                    $query .= "and  b.admin_id = '$client_id'";
                if($type)
                    $query .= " AND b.status = '$type'";
                
                    
                if($search_date){
                    list($from_date, $to_date) = explode(' - ', $search_date);
                    $query .= " AND b.created BETWEEN '$from_date' AND '$to_date'";
                }
                
                if($search_admin_id){
                    $query .= " and b.admin_id = '$search_admin_id'";
                }
                
                if($search_billing_reference_id){
                    $query .= " and (b.id = '$search_billing_reference_id' || b.bill_reference_no = '$search_billing_reference_id')";
                }
                
                if($search_invoice_no){
                    $query .= " and b.tax_invoice_id = '$search_invoice_no'";
                }
                
                if($search_billing_entity){
                    $query .= " and b.billing_entity_id = '$search_billing_entity'";
                }
                
                
                if($search_bill_date){
                    $query .= " and b.bill_date = '$search_bill_date'";
                }
                
                if($search_service_period){
                    $query .= " and b.billing_period = '$search_service_period'";
                }
                
                if($bill_reference_no){
                    $query .= " and (b.id = '$bill_reference_no' || b.bill_reference_no = '$bill_reference_no' || b.tax_invoice_id = '$bill_reference_no')";
                }
                    
                
            }
            
            
            
            $query .= " ORDER by b.created DESC";
            
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $this->ensureOfflineBillDscFilesTable();
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $bill_id = $rlt['id'];
                    $is_tax_invoice = $rlt['is_tax_invoice'];
                    //get list of services billed
                    $services_billed = "";
                    $service_type_ids = $rlt['services_billed'];
                    $query =  "SELECT service_name from service_types WHERE id in ($service_type_ids)";
                    $sql_s = mysqli_query($this->db, $query);
                    while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                    {
                        $services_billed .= $rlt_s['service_name'].", ";
                    }
                    $services_billed = rtrim($services_billed, ", ");
                    $rlt['services_billed'] = $services_billed;

                    $tax_bill_copy = array();
                    $generated_invoices = array();
                        $query_s =  "SELECT gl.id,gl.voucher,gl.service_type,gl.booking_id,
                            df.dsc_copy,df.original_name,df.uploaded_at
                            FROM bills_offline_generate_log gl
                            LEFT JOIN bills_offline_dsc_files df ON df.generate_log_id=gl.id AND df.bill_offline_id=gl.bill_offline_id
                            WHERE gl.bill_offline_id = '$bill_id' ORDER BY gl.id";
                        $sql_s = mysqli_query($this->db, $query_s);
                        while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                        {
                            $tax_bill_copy[] = $rlt_s['voucher']; // push in array
                            $generated_invoices[] = array(
                                'generate_log_id'=>(int)$rlt_s['id'],
                                'voucher'=>$rlt_s['voucher'],
                                'service_type'=>$rlt_s['service_type'],
                                'booking_id'=>$rlt_s['booking_id'],
                                'dsc_copy'=>$rlt_s['dsc_copy'],
                                'original_name'=>$rlt_s['original_name'],
                                'uploaded_at'=>$rlt_s['uploaded_at']
                            );
                        }
                    
                    $rlt['tax_bill_copy'] = $tax_bill_copy;
                    $rlt['generated_invoices'] = $generated_invoices;
                    $rlt['dsc_files'] = array_values(array_filter($generated_invoices,function($invoice){return !empty($invoice['dsc_copy']);}));
                    $rlt['type'] = $type;
                    
                    $bill_type = $rlt['status'];

                    array_push($result, $rlt);
                }
                
                
            
                $result = array(
                    'access_token' => $token_id,
                    'Bills' => $result,
                    'bill_type' => $bill_type
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0",'error' => 'No Result Found');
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
    
    private function getCotravAllAdminOfflineBills() {
        $token_id = $this->_request['access_token'];
        
        $type = $this->_request['type'];
        $user = $this->_request['user'];

        $admin_id = 0;

        try {
            if ($user == 'Admin') 
            {
                $admin = $this->checkAdmin($token_id);
                $admin_id = $admin['admin_id'];
            } 
            elseif ($user == 'Taxivaxi') 
            {
                $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
            }

            $query = "SELECT b.tax_invoice_id,b.payment_date,b.payment_status,b.id, b.basic_value, b.management_fees,b.reimbursement_amount, b.total_tax `gst`, b.extras, b.bill_amount, b.status, b.created, b.bill_date, b.admin_id,
            b.bill_reference_no, b.bill_data, b.bill_copy, b.billing_period, b.taxivaxi_billing_entity, b.services_billed, b.bill_type, a.corporate_name,
            be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,bp.payment_receipt,b.approve_time as client_verified_at,b.approver_id,client_verified.contact_name as client_verified_by,b.verified_at as taxivaxi_verified_at,b.verified_by,taxivaxi_verified.username as taxivaxi_verified_by
            FROM bills_offline `b` 
            LEFT JOIN admins `a` ON b.admin_id = a.id 
            LEFT JOIN admins `client_verified` ON client_verified.id = b.approver_id
            LEFT JOIN taxivaxi_admins `taxivaxi_verified` ON taxivaxi_verified.id = b.verified_by
            LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id 
            LEFT JOIN bill_payments `bp` ON bp.bill_id = b.id where 1 ";

            if($admin_id)
                $query .= " and  b.admin_id = '$admin_id'";
            if($type)
                $query .= " AND b.status = '$type'";
            else
                $query .= " AND b.status = 0";
            
            $query .= " and b.is_deleted = 0 ORDER by b.bill_date DESC";
            
            // $response = array('success' => "0",'error' => $query);
            // $this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $bill_id = $rlt['id'];
                    $is_tax_invoice = $rlt['is_tax_invoice'];
                    //get list of services billed
                    $services_billed = "";
                    $service_type_ids = $rlt['services_billed'];
                    $query =  "SELECT service_name from service_types WHERE id in ($service_type_ids)";
                    $sql_s = mysqli_query($this->db, $query);
                    while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                    {
                        $services_billed .= $rlt_s['service_name'].", ";
                    }
                    $services_billed = rtrim($services_billed, ", ");
                    $rlt['services_billed'] = $services_billed;

                    //get booking_id in case of Bill Vouchers
                    $booking_id = "NA";
                    if(!$is_tax_invoice)
                    {
                        $query =  "SELECT b.reference_no from invoice `i` INNER JOIN bookings `b` ON i.booking_id = b.id WHERE i.bill_id = '$bill_id'";
                        $sql_s = mysqli_query($this->db, $query);
                        while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                        {
                            $booking_id = $rlt_s['reference_no'];
                        }
                    }
                    $rlt['booking_id'] = $booking_id;
                    $rlt['type'] = $type;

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
                $response = array('success' => "0",'error' => 'No Result Found');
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
    
    public function verifiedBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['verify_bill_id'];
        $comment = $this->_request['comment'];
        $user = $this->_request['user'];
        $approve_email = $this->_request['approve_email'];
        
        if ($user == 'Admin') 
        {
            $admin = $this->checkAdmin($token_id);
            $auth_id = $admin['admin_id'];
        } else if($user == 'Taxivaxi'){
            $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        }
        
        try 
        {
            if ($user == 'Admin') {
                
                
                mysqli_query($this->db, "update bills_offline set status = '1',approve_time = now(),approver_id = '$auth_id' where id = '$bill_id'");
                
                $query = "INSERT INTO bills_offline_approve_log (bill_offline_id,approver_id, comment)
                VALUES ('$bill_id','$auth_id', '$comment')";
    
    
                mysqli_query($this->db, $query);
                
                if (!mysqli_error($this->db)) {
                    
                    $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE id='$bill_id' and is_deleted = 0 ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $train_booking_ids  = !empty($rlt['train_booking_ids']) ? explode(',', $rlt['train_booking_ids']) : [];
                    $bus_booking_ids    = !empty($rlt['bus_booking_ids']) ? explode(',', $rlt['bus_booking_ids']) : [];
                    $taxi_booking_ids   = !empty($rlt['taxi_booking_ids']) ? explode(',', $rlt['taxi_booking_ids']) : [];
                    $hotel_booking_ids  = !empty($rlt['hotel_booking_ids']) ? explode(',', $rlt['hotel_booking_ids']) : [];
                    $flight_booking_ids = !empty($rlt['flight_booking_ids']) ? explode(',', $rlt['flight_booking_ids']) : [];
                    
                    $tables = [
                        'invoice'        => $taxi_booking_ids,
                        'bus_invoice'    => $bus_booking_ids,
                        'train_invoice'  => $train_booking_ids,
                        'hotel_invoice'  => $hotel_booking_ids,
                        'flight_invoice' => $flight_booking_ids
                    ];
                    
                    foreach ($tables as $table => $bookingIds) {
                        foreach ($bookingIds as $booking_id) {
                            mysqli_query(
                                $this->db,
                                "UPDATE $table SET status='6' WHERE booking_id='$booking_id'"
                            );
                        }
                    }
                    
                    $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE  id =$bill_id and is_deleted = 0 ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $result = "Bill Id ". $rlt['bill_reference_no'] ." Verifed";
                    $success = array('success' => "1", 'message' => $result, 'error' => "");
                    $this->response($this->json($success), 200);
                }else{
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
            }elseif($user == 'Taxivaxi'){
                
                mysqli_query($this->db, "update bills_offline set status = '1',approve_email = '$approve_email',verified_at = now(),verified_by = '$taxivaxi_agent_id' where id = '$bill_id'");
                
                $query = "INSERT INTO bills_offline_approve_log (bill_offline_id,approver_id, comment)
                VALUES ('$bill_id','$taxivaxi_agent_id', '$comment')";
    
    
                mysqli_query($this->db, $query);
                
                $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE id='$bill_id' and is_deleted = 0 ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $train_booking_ids  = !empty($rlt['train_booking_ids']) ? explode(',', $rlt['train_booking_ids']) : [];
                    $bus_booking_ids    = !empty($rlt['bus_booking_ids']) ? explode(',', $rlt['bus_booking_ids']) : [];
                    $taxi_booking_ids   = !empty($rlt['taxi_booking_ids']) ? explode(',', $rlt['taxi_booking_ids']) : [];
                    $hotel_booking_ids  = !empty($rlt['hotel_booking_ids']) ? explode(',', $rlt['hotel_booking_ids']) : [];
                    $flight_booking_ids = !empty($rlt['flight_booking_ids']) ? explode(',', $rlt['flight_booking_ids']) : [];
                    
                    $tables = [
                        'invoice'        => $taxi_booking_ids,
                        'bus_invoice'    => $bus_booking_ids,
                        'train_invoice'  => $train_booking_ids,
                        'hotel_invoice'  => $hotel_booking_ids,
                        'flight_invoice' => $flight_booking_ids
                    ];
                    
                    foreach ($tables as $table => $bookingIds) {
                        foreach ($bookingIds as $booking_id) {
                            mysqli_query(
                                $this->db,
                                "UPDATE $table SET status='6' WHERE booking_id='$booking_id'"
                            );
                        }
                    }
                
                $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE  id =$bill_id and is_deleted = 0 ");
                    
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result = "Bill Id ". $rlt['bill_reference_no'] ." Verifed";
                
                $success = array('success' => "1", 'message' => $result, 'error' => "");
                $this->response($this->json($success), 200);
            }
            
                    
            
                    
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    
    public function billingSheetReminder() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['reminder_bill_id'];
        $comment = $this->_request['comment'];
        $user = $this->_request['user'];
        
        $company_id = $this->_request['reminder_admin_id'];
        $email_ids = $this->_request['reminder_email_id'];
        $cc_email_ids = $this->_request['cc_reminder_email_id'];
        
        
        $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            
            // mysqli_query($this->db,"UPDATE admins set client_email_ids = '$email_ids' WHERE id = ". $company_id ."");
            
            
            $sql = mysqli_query($this->db,"SELECT bills_offline.*,a.sms_sender_id,a.corporate_name,a.contact_name FROM bills_offline 
            left join admins a on a.id=bills_offline.admin_id
            WHERE  bills_offline.id =$bill_id and bills_offline.is_deleted = 0 ");
                  
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $rlt['sms_sender_id'];
            $date = $rlt['created'];
            $corporate_name = $rlt['corporate_name'];
            $admin_name = $rlt['contact_name'];
            $billing_period = $rlt['billing_period'];
            
            $bill_data = $rlt['bill_data'];
            
            $email_ids = explode(",", $email_ids);
            
            $query = "SELECT count(id) AS total,MAX(created) AS last_reminder_date  FROM bills_offline_reminder WHERE bill_offline_id = '$bill_id' AND reminder_type = '1'";
            
            $last_reminder_date ='';
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $no_of_reminder = $rlt['total'] + 1;
                $last_reminder_date = $rlt['last_reminder_date'];
                if($last_reminder_date){
                    $last_reminder_date = date('d M Y H:i', strtotime($last_reminder_date));
                }else{
                    $last_reminder_date = date('d M Y H:i', strtotime($date));
                }
                
            }else{
                $no_of_reminder = 1;
                
            }
            
            // foreach($email_ids as $email_id){
                    list($start_date, $end_date) = explode(" - ", $billing_period);

                    $start = new DateTime($start_date);
                    $end = new DateTime($end_date);
                    
                    $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
                    $end_formatted = $end->format('d M Y');
                    $bill_period= $start_formatted . " to " . $end_formatted;
                
                    $mail_subject = "Reminder $no_of_reminder | " . $corporate_name . " | CoTrav Billing Summary for Approval | "  . $bill_period;
                    $cc ="himanshi.rehani@cotrav.co,accounts@cotrav.co";
                    if(!empty($cc_email_ids))
                    $cc.=",".$cc_email_ids;
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We have sent a mail earlier on $last_reminder_date for the approval on the billing for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges.  </p>
                                
                                <p>We are awaiting for the approval. Please note that the approval is required to proceed with the next steps and ensure timely processing of bills.</p>
                                
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                        
                            // sendEmail($email_id, $mail_subject, $m,'',$cc);
                            $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$bill_data);
                            
                        }else if($sms_sender_id == '5'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We have sent a mail earlier on $last_reminder_date for the approval on the billing for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges.  </p>
                                
                                <p>We are awaiting for the approval. Please note that the approval is required to proceed with the next steps and ensure timely processing of bills.</p>
                                
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";
                        

                            // sendAccountCotravEmail($email_id, $mail_subject, $m,'',$cc);
                            
                            $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$bill_data);
                        }
            // }
            
            
            
            
            mysqli_query($this->db, "update bills_offline set last_reminder_type = 1,last_reminder_by = '$taxivaxi_agent_id',last_reminder_remark = '$comment' where id = '$bill_id'");
                
            $query = "INSERT INTO bills_offline_reminder (bill_offline_id,reminder_by, reminder_type,remark)
            VALUES ('$bill_id','$taxivaxi_agent_id',1, '$comment')";
    
    
            mysqli_query($this->db, $query);
                
            
                
            $result = "Reminder has been sent.";
                
            $success = array('success' => "1", 'message' => $result, 'error' => "");
            $this->response($this->json($success), 200);

            
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    public function viewReminder() {
        $bill_id = $this->_request['bill_id'];
        
        $type= $this->_request['type'];
        try 
        {
            
            $sql = mysqli_query($this->db,"SELECT bills_offline_reminder.*,ta.username FROM bills_offline_reminder 
            left join taxivaxi_admins ta on ta.id = bills_offline_reminder.reminder_by
            WHERE  bills_offline_reminder.bill_offline_id =$bill_id and bills_offline_reminder.reminder_type = $type");
            
            $result =[];
                    
            while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
                array_push($result,$rlt);
            }
            
            if(!empty($result)){
                $success = array('success' => "1", 'response' => $result, 'error' => "");
                $this->response($this->json($success), 200);
            }else{
                $success = array('success' => "0", 'message' => "No result Found", 'error' => "");
                $this->response($this->json($success), 200);
            }
            
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    public function billOfflineFullPaymentReminder() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['payment_full_reminder_bill_id'];
        $comment = $this->_request['comment'];
        $user = $this->_request['user'];
        
        $company_id = $this->_request['payment_full_reminder_admin_id'];
        $email_ids = $this->_request['payment_full_reminder_email_id'];
        $cc_emails = $this->_request['cc_emails'];
        
        
        $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            
            // mysqli_query($this->db,"UPDATE admins set client_email_ids = '$email_ids' WHERE id = ". $company_id ."");
            
            $query = "SELECT count(id) AS total,MAX(created) AS last_reminder_date  FROM bills_offline_reminder WHERE bill_offline_id = '$bill_id' AND reminder_type = '3'";
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $no_of_reminder = $rlt['total'] + 1;
            }else{
                $no_of_reminder = 1;
            }
            
            $sql = mysqli_query($this->db,"SELECT bills_offline.*,a.sms_sender_id,a.corporate_name,a.contact_name FROM bills_offline 
            left join admins a on a.id=bills_offline.admin_id
            WHERE  bills_offline.id =$bill_id and bills_offline.is_deleted = 0 ");
                    
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $rlt['sms_sender_id'];
            $corporate_name = $rlt['corporate_name'];
            $admin_name = $rlt['contact_name'];
            
            $bill_generated_at = $rlt['bill_generated_at'];
            $invoice_date = date('d M Y H:i', strtotime($bill_generated_at));
            
            $billing_period = $rlt['billing_period'];
            $tax_invoice_id = $rlt['tax_invoice_id'];
            $bill_amount = $rlt['bill_amount'];
            
                    list($start_date, $end_date) = explode(" - ", $billing_period);

                    $start = new DateTime($start_date);
                    $end = new DateTime($end_date);
                    
                    $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
                    $end_formatted = $end->format('d M Y');
                    $bill_period= $start_formatted . " to " . $end_formatted;
            
            $email_ids = explode(",", $email_ids);
            
            $cc_emails = isset($this->_request['cc_emails']) && !empty($this->_request['cc_emails']) 
                    ? explode(",", $this->_request['cc_emails']) 
                    : [];
            
            // foreach($email_ids as $email_id){
                
                
                $mail_subject = "Reminder For Payment $no_of_reminder | " . $tax_invoice_id . " | ". $bill_period . " | " . $corporate_name ;
                
                $default_cc = "himanshi.rehani@cotrav.co,accounts@cotrav.co";
                        $default_cc_array = explode(',', $default_cc);
                        
                        $cc = !empty($cc_emails) ? array_merge($default_cc_array, $cc_emails) : $default_cc_array;
                        
                        $cc = implode(',', $cc);
                        
                // $cc ="himanshi.rehani@cotrav.co,accounts@cotrav.co";
                        
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We thank you for approving the billing details for the period: <strong>" . $bill_period . "</strong></p>
                                
                                <p>Based on the approval, we have generated the Tax Invoice with the details: </p>
                                
                                    <ul>
                                    <li>Invoice ID: $tax_invoice_id</li>
                                    <li>Invoice Date: $invoice_date</li>
                                    <li>Total Amount:$bill_amount</li>
                                    
                                    </ul>
                                
                                <p>We request for your support for the payment of the attached bill. Request you to please process the payment on the same and please update by when the payment will be processed. </p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Thank you for your prompt attention. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                        
                             $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"","");
                            
                        }else if($sms_sender_id == '5'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We thank you for approving the billing details for the period: <strong>" . $bill_period . "</strong></p>
                                
                                <p>Based on the approval, we have generated the Tax Invoice with the details: </p>
                                
                                    <ul>
                                    <li>Invoice ID: $tax_invoice_id</li>
                                    <li>Invoice Date: $invoice_date</li>
                                    <li>Total Amount: $bill_amount</li>
                                    
                                    </ul>
                                
                                <p>We request for your support for the payment of the attached bill. Request you to please process the payment on the same and please update by when the payment will be processed. </p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Thank you for your prompt attention. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";
                        
                            $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"","");
                        }
            // }
            
            
            
            
            mysqli_query($this->db, "update bills_offline set last_reminder_type = 3,last_reminder_by = '$taxivaxi_agent_id',last_reminder_remark = '$comment' where id = '$bill_id'");
                
            $query = "INSERT INTO bills_offline_reminder (bill_offline_id,reminder_by, reminder_type,remark)
            VALUES ('$bill_id','$taxivaxi_agent_id',3, '$comment')";
    
    
            mysqli_query($this->db, $query);
                
            
                
            $result = "Reminder has been sent.";
                
            $success = array('success' => "1", 'message' => $result, 'error' => "");
            $this->response($this->json($success), 200);

            
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    public function billOfflinePartialPaymentReminder() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['payment_partial_reminder_bill_id'];
        $comment = $this->_request['comment'];
        $user = $this->_request['user'];
        
        $company_id = $this->_request['payment_partial_reminder_admin_id'];
        $email_ids = $this->_request['payment_partial_reminder_email_id'];
        $cc_emails = $this->_request['cc_emails'];
        
        
        $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            
            // mysqli_query($this->db,"UPDATE admins set client_email_ids = '$email_ids' WHERE id = ". $company_id ."");
            
            $query = "SELECT count(id) AS total,MAX(created) AS last_reminder_date  FROM bills_offline_reminder WHERE bill_offline_id = '$bill_id' AND reminder_type = '2'";
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $no_of_reminder = $rlt['total'] + 1;
            }else{
                $no_of_reminder = 1;
            }
            
            
            
            $sql = mysqli_query($this->db,"SELECT bills_offline.*,a.sms_sender_id,a.corporate_name,a.contact_name FROM bills_offline 
            left join admins a on a.id=bills_offline.admin_id
            WHERE  bills_offline.id =$bill_id and bills_offline.is_deleted = 0 ");
                    
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $rlt['sms_sender_id'];
            $corporate_name = $rlt['corporate_name'];
            $admin_name = $rlt['contact_name'];
            
            $bill_reference_no = $rlt['bill_reference_no'];
            $bill_amount = $rlt['bill_amount'];
            $payment_amount_received = $rlt['payment_amount_received'];
            $payment_date = $rlt['payment_date'];
            $payment_diff = $rlt['payment_diff'];
            $bill_date = $rlt['bill_date'];
            
            $payment_date = date('d M Y H:i', strtotime($payment_date));
            $bill_date = date('d M Y H:i', strtotime($bill_date));
            
            $billing_period = $rlt['billing_period'];
            
            list($start_date, $end_date) = explode(" - ", $billing_period);

                    $start = new DateTime($start_date);
                    $end = new DateTime($end_date);
                    
                    $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
                    $end_formatted = $end->format('d M Y');
                    $bill_period= $start_formatted . " to " . $end_formatted;
            
            $email_ids = explode(",", $email_ids);
            
            $cc_emails = isset($this->_request['cc_emails']) && !empty($this->_request['cc_emails']) 
                    ? explode(",", $this->_request['cc_emails']) 
                    : [];
            
            // foreach($email_ids as $email_id){
                
                
                $mail_subject = "Reminder of Balance Payment $no_of_reminder | " . $bill_reference_no . " | "  . $bill_period;
                
                 $default_cc = "himanshi.rehani@cotrav.co,accounts@cotrav.co";
                        $default_cc_array = explode(',', $default_cc);
                        
                        $cc = !empty($cc_emails) ? array_merge($default_cc_array, $cc_emails) : $default_cc_array;
                        
                        $cc = implode(',', $cc);
                        
                // $cc ="himanshi.rehani@cotrav.co,accounts@cotrav.co";
                        
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We would like to confirm that payment for Invoice #$tax_invoice_id has been successfully received with the following details:</p>
                                
                                
                                
                                    <ul>
                                    <li>Billing ID: $bill_reference_no</li>
                                    <li>Bill Date:$bill_date</li>
                                    <li>Billing Amount :$bill_amount</li>
                                    <li>Payment Received Date :$payment_date</li>
                                    <li>Amount Received :$payment_amount_received</li>
                                    <li>Balance Amount :$payment_diff</li>
                                    
                                    </ul>
                                
                                <p>We thank you for the payment and your continuous support. We request if the balance payment can be processed so that we can settle the bills accordingly.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Thank you for your prompt attention. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                        
                       
                             $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"","");
                            
                        }else if($sms_sender_id == '5'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We would like to confirm that payment for Invoice #$tax_invoice_id has been successfully received with the following details:</p>
                                
                                
                                
                                    <ul>
                                    <li>Billing ID:$bill_reference_no </li>
                                    <li>Bill Date:$bill_date</li>
                                    <li>Billing Amount :$bill_amount</li>
                                    <li>Payment Received Date :$payment_date</li>
                                    <li>Amount Received :$payment_amount_received</li>
                                    <li>Balance Amount :$payment_diff</li>
                                    
                                    </ul>
                                
                                <p>We thank you for the payment and your continuous support. We request if the balance payment can be processed so that we can settle the bills accordingly.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Thank you for your prompt attention. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";
                        

                            $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"","");
                        }
            // }
            
            
            
            
            mysqli_query($this->db, "update bills_offline set last_reminder_type =2,last_reminder_by = '$taxivaxi_agent_id',last_reminder_remark = '$comment' where id = '$bill_id'");
                
            $query = "INSERT INTO bills_offline_reminder (bill_offline_id,reminder_by, reminder_type,remark)
            VALUES ('$bill_id','$taxivaxi_agent_id',2, '$comment')";
    
    
            mysqli_query($this->db, $query);
                
            
                
            $result = "Reminder has been sent.";
                
            $success = array('success' => "1", 'message' => $result, 'error' => "");
            $this->response($this->json($success), 200);

            
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    public function sentToClientDscCopy() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['sent_client_bill_id'];
        $comment = $this->_request['sent_client_comment'];
        $user = $this->_request['user'];
        
        $company_id = $this->_request['sent_client_admin_id'];
        $email_ids = $this->_request['sent_client_email_id'];
        $cc_emails = $this->_request['sent_client_cc'];
        
        $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            $bill_id=(int)$bill_id;
            $this->ensureOfflineBillDscFilesTable();
            
            
            $sql = mysqli_query($this->db,"SELECT bills_offline.*,be.entity_name,a.sms_sender_id,a.corporate_name,a.contact_name FROM bills_offline 
            left join admins a on a.id=bills_offline.admin_id
            left join billing_entities be on be.id =bills_offline.billing_entity_id
            WHERE  bills_offline.id =$bill_id and bills_offline.is_deleted = 0 ");
            
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $rlt['sms_sender_id'];
            
            $admin_name = $rlt['contact_name'];
            $corporate_name = $rlt['entity_name'];
            $tax_invoice_id = $rlt['tax_invoice_id'];
            $billing_period = $rlt['billing_period'];
            
            
            $bill_generated_at = $rlt['bill_generated_at'];
            $invoice_date = date('d M Y H:i', strtotime($bill_generated_at));
            
            $bill_amount = $rlt['bill_amount'];
            // $tax_invoice_id = $rlt['tax_invoice_id'];
            
            list($start_date, $end_date) = explode(" - ", $billing_period);

                    $start = new DateTime($start_date);
                    $end = new DateTime($end_date);
                    
                    $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
                    $end_formatted = $end->format('d M Y');
                    $bill_period= $start_formatted . " to " . $end_formatted;
            
            /* Attach every invoice-wise signed copy, not only the last legacy
             * bills_offline.dsc_copy value. Do not send a partially signed bill. */
            $dscFiles=array();
            $dscQuery=mysqli_query($this->db,"SELECT df.dsc_copy
                FROM bills_offline_generate_log gl
                LEFT JOIN bills_offline_dsc_files df
                    ON df.bill_offline_id=gl.bill_offline_id AND df.generate_log_id=gl.id
                WHERE gl.bill_offline_id='$bill_id'
                ORDER BY gl.id");
            if(!$dscQuery)throw new Exception('Unable to load DSC attachments: '.mysqli_error($this->db));
            $generatedCount=mysqli_num_rows($dscQuery);
            while($dscRow=mysqli_fetch_assoc($dscQuery)){
                if(!empty($dscRow['dsc_copy']))$dscFiles[]=$dscRow['dsc_copy'];
            }
            if($generatedCount>1&&count($dscFiles)!==$generatedCount){
                throw new Exception('All generated invoices must have a DSC file before sending this bill to the client.');
            }
            if(!$dscFiles&&!empty($rlt['dsc_copy']))$dscFiles[]=$rlt['dsc_copy'];
            if(!$dscFiles)throw new Exception('No DSC files are available to send for this bill.');
            $dscAttachments=$this->createDscInvoiceZip($dscFiles,$bill_id,$rlt['bill_reference_no']);
            
            $email_ids = explode(",", $email_ids);
            
            $cc_emails = isset($this->_request['sent_client_cc']) && !empty($this->_request['sent_client_cc']) 
            ? explode(",", $this->_request['sent_client_cc']) 
            : [];
            
            // $cc_emails = explode(",", $cc_emails);
            
            // foreach($email_ids as $email_id){
                
                
                
                $mail_subject = "Tax Invoice | " . $bill_period . " | ". $corporate_name . " | " . $tax_invoice_id;
                
                $default_cc = "himanshi.rehani@cotrav.co,accounts@cotrav.co";
                $default_cc_array = explode(',', $default_cc);
                        
                $cc = !empty($cc_emails) ? array_merge($default_cc_array, $cc_emails) : $default_cc_array;
                        
                $cc = implode(',', $cc);
                        
                // $default_cc ="himanshi.rehani@cotrav.co,accounts@cotrav.co";
                
                // $cc = !empty($cc_emails) ? array_merge($default_cc, $cc_emails) : $default_cc;
                        
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We thank you for approving the billing details for the period: <strong>" . $bill_period . "</strong></p>
                                
                                <p>Based on the approval, we have generated the Tax Invoice with the details:</p>
                                
                                 <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Invoice ID: $tax_invoice_id</li>
                                    <li>Invoice Date: $invoice_date</li>
                                    <li>Total Amount:$bill_amount</li>
                                    
                                    </ul>
                                    
                                <p>Kindly review and process the payment as per the agreed terms.  </p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Thank you for your prompt attention.</p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                            
                        $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$dscAttachments);
                            // sendEmail($email_id, $mail_subject, $m,'',$cc);
                            
                        }else if($sms_sender_id == '5'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                               <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We thank you for approving the billing details for the period: <strong>" . $bill_period . "</strong></p>
                                
                                <p>Based on the approval, we have generated the Tax Invoice with the details:</p>
                                
                                 <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Invoice ID: $tax_invoice_id</li>
                                    <li>Invoice Date: $invoice_date</li>
                                    <li>Total Amount:$bill_amount</li>
                                    
                                    </ul>
                                    
                                <p>Kindly review and process the payment as per the agreed terms.  </p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Thank you for your prompt attention.</p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";
 
                            $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$dscAttachments);

                        }
            // }
            
            
            
                    // $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE id='$bill_id'");
                    // $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    // $train_booking_ids  = !empty($rlt['train_booking_ids']) ? explode(',', $rlt['train_booking_ids']) : [];
                    // $bus_booking_ids    = !empty($rlt['bus_booking_ids']) ? explode(',', $rlt['bus_booking_ids']) : [];
                    // $taxi_booking_ids   = !empty($rlt['taxi_booking_ids']) ? explode(',', $rlt['taxi_booking_ids']) : [];
                    // $hotel_booking_ids  = !empty($rlt['hotel_booking_ids']) ? explode(',', $rlt['hotel_booking_ids']) : [];
                    // $flight_booking_ids = !empty($rlt['flight_booking_ids']) ? explode(',', $rlt['flight_booking_ids']) : [];
                    
                    // $tables = [
                    //     'invoice'        => $taxi_booking_ids,
                    //     'bus_invoice'    => $bus_booking_ids,
                    //     'train_invoice'  => $train_booking_ids,
                    //     'hotel_invoice'  => $hotel_booking_ids,
                    //     'flight_invoice' => $flight_booking_ids
                    // ];
                    
                    // foreach ($tables as $table => $bookingIds) {
                    //     foreach ($bookingIds as $booking_id) {
                    //         mysqli_query(
                    //             $this->db,
                    //             "UPDATE $table SET status='12' WHERE booking_id='$booking_id'"
                    //         );
                    //     }
                    // }
            
                
            
                
            $safeComment=mysqli_real_escape_string($this->db,(string)$comment);
            if(!mysqli_query($this->db,"UPDATE bills_offline SET status=2 WHERE id='$bill_id'"))
                throw new Exception('Unable to update bill status: '.mysqli_error($this->db));
            if(!mysqli_query($this->db,"INSERT INTO bills_offline_sent_to_client_logs (bill_offline_id,sent_by,remark)
                VALUES ('$bill_id','".(int)$taxivaxi_agent_id."','$safeComment')"))
                throw new Exception('Unable to save sent-to-client log: '.mysqli_error($this->db));

            $result = count($dscFiles)." DSC invoice file(s) packed into one ZIP and queued for email successfully";
                
            $success = array('success' => "1", 'message' => $result, 'error' => "");
            $this->response($this->json($success), 200);

            
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    
    public function uploaddsc() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['dsc_bill_id'];
        $comment = $this->_request['dsc_remark'];
        $user = $this->_request['user'];
        
        $dsc_copy = isset($this->_request['dsc_file'])?$this->_request['dsc_file']:'';
        $dscFiles=json_decode(isset($this->_request['dsc_files_json'])?$this->_request['dsc_files_json']:'[]',true);
        
        
        $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            $this->ensureOfflineBillDscFilesTable();
            $bill_id=(int)$bill_id;$taxivaxi_agent_id=(int)$taxivaxi_agent_id;
            $safeComment=mysqli_real_escape_string($this->db,(string)$comment);
            $billCheck=mysqli_query($this->db,"SELECT id FROM bills_offline WHERE id='$bill_id' AND is_deleted=0 LIMIT 1");
            if(!$billCheck||!mysqli_num_rows($billCheck))throw new Exception('Bill not found.');
            if(!is_array($dscFiles))$dscFiles=array();
            if(!count($dscFiles)&&$dsc_copy!==''){
                $firstLog=mysqli_query($this->db,"SELECT id,voucher FROM bills_offline_generate_log WHERE bill_offline_id='$bill_id' ORDER BY id LIMIT 1");
                if($firstLog&&mysqli_num_rows($firstLog)){
                    $first=mysqli_fetch_assoc($firstLog);
                    $dscFiles[]=array('generate_log_id'=>$first['id'],'url'=>$dsc_copy,'name'=>'DSC Copy','invoice_copy'=>$first['voucher']);
                }
            }
            if(!count($dscFiles))throw new Exception('Please upload at least one DSC file.');

            mysqli_begin_transaction($this->db);
            $uploaded=0;$latestCopy='';
            foreach($dscFiles as $file){
                $generateLogId=isset($file['generate_log_id'])?(int)$file['generate_log_id']:0;
                $url=isset($file['url'])?trim((string)$file['url']):'';
                if(!$generateLogId||$url==='')continue;
                $logQuery=mysqli_query($this->db,"SELECT voucher FROM bills_offline_generate_log WHERE id='$generateLogId' AND bill_offline_id='$bill_id' LIMIT 1");
                if(!$logQuery||!mysqli_num_rows($logQuery))throw new Exception('One generated invoice does not belong to this bill.');
                $log=mysqli_fetch_assoc($logQuery);
                $safeUrl=mysqli_real_escape_string($this->db,$url);
                $safeName=mysqli_real_escape_string($this->db,isset($file['name'])?(string)$file['name']:'DSC Copy');
                $safeInvoice=mysqli_real_escape_string($this->db,$log['voucher']);
                if(!mysqli_query($this->db,"INSERT INTO bills_offline_dsc_files
                    (bill_offline_id,generate_log_id,invoice_copy,dsc_copy,original_name,remark,uploaded_by)
                    VALUES('$bill_id','$generateLogId','$safeInvoice','$safeUrl','$safeName','$safeComment','$taxivaxi_agent_id')
                    ON DUPLICATE KEY UPDATE invoice_copy=VALUES(invoice_copy),dsc_copy=VALUES(dsc_copy),original_name=VALUES(original_name),remark=VALUES(remark),uploaded_by=VALUES(uploaded_by),uploaded_at=NOW()"))
                    throw new Exception(mysqli_error($this->db));
                if(!mysqli_query($this->db,"INSERT INTO bills_offline_dsc_log (bill_offline_id,dsc_copy,remark,dsc_added_by)
                    VALUES('$bill_id','$safeUrl','$safeComment','$taxivaxi_agent_id')"))throw new Exception(mysqli_error($this->db));
                $uploaded++;$latestCopy=$url;
            }
            if(!$uploaded)throw new Exception('No valid DSC file was uploaded.');
            $counts=mysqli_query($this->db,"SELECT
                (SELECT COUNT(*) FROM bills_offline_generate_log WHERE bill_offline_id='$bill_id') generated_count,
                (SELECT COUNT(*) FROM bills_offline_dsc_files WHERE bill_offline_id='$bill_id') dsc_count");
            $count=mysqli_fetch_assoc($counts);$complete=(int)$count['generated_count']>0&&(int)$count['dsc_count']>=(int)$count['generated_count'];
            $safeLatest=mysqli_real_escape_string($this->db,$latestCopy);
            if(!mysqli_query($this->db,"UPDATE bills_offline SET dsc_copy='$safeLatest',status='".($complete?7:6)."' WHERE id='$bill_id'"))throw new Exception(mysqli_error($this->db));
            mysqli_commit($this->db);
            $result=$uploaded.' DSC file(s) uploaded successfully'.($complete?'.':' — upload the remaining signed invoices to complete DSC.');
            $success=array('success'=>'1','message'=>$result,'error'=>'','response'=>array('uploaded'=>$uploaded,'complete'=>$complete));
            $this->response($this->json($success),200);
            
                    // $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE id='$bill_id'");
                    // $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    // $train_booking_ids  = !empty($rlt['train_booking_ids']) ? explode(',', $rlt['train_booking_ids']) : [];
                    // $bus_booking_ids    = !empty($rlt['bus_booking_ids']) ? explode(',', $rlt['bus_booking_ids']) : [];
                    // $taxi_booking_ids   = !empty($rlt['taxi_booking_ids']) ? explode(',', $rlt['taxi_booking_ids']) : [];
                    // $hotel_booking_ids  = !empty($rlt['hotel_booking_ids']) ? explode(',', $rlt['hotel_booking_ids']) : [];
                    // $flight_booking_ids = !empty($rlt['flight_booking_ids']) ? explode(',', $rlt['flight_booking_ids']) : [];
                    
                    // $tables = [
                    //     'invoice'        => $taxi_booking_ids,
                    //     'bus_invoice'    => $bus_booking_ids,
                    //     'train_invoice'  => $train_booking_ids,
                    //     'hotel_invoice'  => $hotel_booking_ids,
                    //     'flight_invoice' => $flight_booking_ids
                    // ];
                    
                    // foreach ($tables as $table => $bookingIds) {
                    //     foreach ($bookingIds as $booking_id) {
                    //         mysqli_query(
                    //             $this->db,
                    //             "UPDATE $table SET status='11' WHERE booking_id='$booking_id'"
                    //         );
                    //     }
                    // }
                
            
                
            $result = "DSC Uploaded Successfully";
                
            $success = array('success' => "1", 'message' => $result, 'error' => "");
            $this->response($this->json($success), 200);

            
            

        } 
        catch (Exception $e) {
            @mysqli_rollback($this->db);
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    public function paymentGenerateBill() {
        $token_id = $this->_request['access_token'];
        $generate_bill_id = $this->_request['generate_bill_id'];
        $tax_invoice_id = $this->_request['bill_reference_no'];
        $bill_date = $this->_request['bill_date'];
        $bill_copy = $this->_request['bill_copy'];
        
        $billing_type = $this->_request['billing_type'];
        $invoice_type = $this->_request['invoice_type'];
        
        $from_billing_invoice = $this->_request['from_billing_invoice'];
        $to_billing_invoice = $this->_request['to_billing_invoice'];
        
        $reimbursement_invoice_id = $this->_request['reimbursement_invoice_id'];
        
        $user = $this->_request['user'];
        $action = isset($this->_request['action']) ? $this->_request['action'] : null;
        
              
        if($user == 'Taxivaxi'){
            $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        }   
        
        try 
        {
            if($user == 'Taxivaxi'){
                
                $query= mysqli_query($this->db,"UPDATE bills_offline SET bill_copy ='$bill_copy',bill_date = '$bill_date',tax_invoice_id = '$tax_invoice_id',
                bill_generated_by = '$taxivaxi_agent_id', bill_generated_at =now(),reimbursement_invoice_id ='$reimbursement_invoice_id' WHERE id = '$generate_bill_id'");
                
                if(mysqli_error($this->db)) {
                    $success = array('success' => "0", "error" => mysqli_error($this->db));
                    $this->response($this->json($success), 200); 
                } 
                
                
                
                $sql = mysqli_query($this->db,"
                SELECT 
                    be.entity_name as billing_entity_name,
                    be.billing_company_name,
                    be.contact_name as billing_entity_contact_name,
                    be.contact_email as billing_entity_contact_email,
                    be.contact_no as billing_entity_contact_no,
                    be.address_1 as billing_entity_adddress_1,
                    be.address_2 as billing_entity_adddress_2,
                    be.address_3 as billing_entity_adddress_3,
                    be.gst_id as billing_entity_gst,
                    be.billing_state_id as entity_state_id,
                    be.billing_state as billing_state_name,
                    tbe.gst_code,
                    tbe.billing_state,
                    a.*,
                    bills_offline.*,
                    bills_offline.bill_reference_no,
                    tbe.address_1,
                    tbe.address_2,
                    tbe.address_3,
                    tbe.gst_id,
                    GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names
                FROM 
                    bills_offline 
                LEFT JOIN 
                    admins AS a ON bills_offline.admin_id = a.id
                LEFT JOIN 
                    taxivaxi_billing_entities AS tbe ON bills_offline.taxivaxi_billing_entity = tbe.id
                LEFT JOIN 
                    billing_entities AS be ON bills_offline.billing_entity_id = be.id
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, bills_offline.services_billed)
                WHERE 
                    bills_offline.id = ". $generate_bill_id ."
                GROUP BY 
                be.entity_name, 
                tbe.gst_code, 
                tbe.billing_state, 
                bills_offline.id,
                tbe.address_1,
                tbe.address_2,
                tbe.address_3,
                tbe.gst_id
                ");
                
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                
                $taxi_bookings   = !empty($rlt['taxi_booking_ids']) ? explode(',', $rlt['taxi_booking_ids']) : [];
                $bus_bookings    = !empty($rlt['bus_booking_ids']) ? explode(',', $rlt['bus_booking_ids']) : [];
                $train_bookings  = !empty($rlt['train_booking_ids']) ? explode(',', $rlt['train_booking_ids']) : [];
                $hotel_bookings  = !empty($rlt['hotel_booking_ids']) ? explode(',', $rlt['hotel_booking_ids']) : [];
                $flight_bookings = !empty($rlt['flight_booking_ids']) ? explode(',', $rlt['flight_booking_ids']) : [];
                
                
                $sqlservice = mysqli_query($this->db,"SELECT bos.*,service_types.service_name,service_types.sac_code FROM bills_offline_services bos 
                    LEFT JOIN bills_offline ON bos.bill_offline_id = bills_offline.id
                    LEFT JOIN service_types ON service_types.id = bos.service_type 
                    WHERE bos.is_deleted=0 AND bills_offline.id = ". $generate_bill_id ."");
                    
                    $mainsubject = '';
                    
                    while ($rltservice = mysqli_fetch_array($sqlservice, MYSQLI_ASSOC)) {
                        $rlt['services'][] = $rltservice;
                        $mainsubject = $rltservice['subject'];
                    }
                if($rlt['cgst_percentage'] != 0 || $rlt['sgst_percentage'] != 0){
                        $rlt['cgst_percentage'] = $rlt['cgst_percentage'] . '%';
                        $rlt['sgst_percentage'] = $rlt['sgst_percentage'] . '%';
                        $rlt['cgst_amount'] = $rlt['total_cgst'];
                        $rlt['sgst_amount'] =  $rlt['total_sgst'];
                }else if($rlt['igst_percentage'] != 0){
                        $rlt['igst_percentage'] = $rlt['igst_percentage'] . '%';
                        $rlt['igst_amount'] =  $rlt['total_igst'];
                }else{
                    $rlt['cgst_percentage'] = '9%';
                    $rlt['sgst_percentage'] = '9%';
                    $rlt['cgst_amount'] = 0;
                    $rlt['sgst_amount'] =  0;
                    $rlt['igst_percentage'] = '18%';
                    $rlt['igst_amount'] =  0;
                }
                
                $rlt['sub_total'] = $rlt['bill_amount'] - $rlt['total_cgst'] - $rlt['total_sgst'] - $rlt['total_igst'];
                $sub_total = $rlt['bill_amount'] - $rlt['total_cgst'] - $rlt['total_sgst'] - $rlt['total_igst'];
                $rlt['taxable_amount'] = $rlt['basic_value'];
                $rlt['total_amount'] = $rlt['bill_amount'];
                
                
                
                    
                $rlt['head'] = 'TAX INVOICE';
                $rlt['basehead'] = 'Bill';
                $rlt['billno'] = 'Period';
                $rlt['reimbursement'] = 'Reimbursement Amount';
                $rlt['reimbursement_amounts'] = $rlt['reimbursement_amount'];
                $rlt['name'] = 'bill_voucher_'.$rlt['id'];
                $rlt['foldername'] = 'bill_vouchers';
                $rlt['bill_reference_no'] = $tax_invoice_id;
                
                if($rlt['reimbursement_amount'] > 0){
                    $rlt['colspan'] = 6;
                }else{
                    $rlt['colspan'] = 5;
                }
                
                $extrahtml ='';
                $html ='';
                $billing_type_name ='';
                
                if(!empty($billing_type)){
                
                    if($billing_type == '1'){
                        $rlt['reimbursement_amounts'] = 0;

                        if ($rlt['reimbursement_amount'] > 0) {
                            $rlt['colspan'] = 5;
                        } else {
                            $rlt['colspan'] = 4;
                        }
                    
                        // Taxable invoice calculation
                        $rlt['sub_total'] = $rlt['bill_amount']
                            - $rlt['total_cgst']
                            - $rlt['total_sgst']
                            - $rlt['total_igst']
                            - $rlt['reimbursement_amount'];
                    
                        $rlt['total_amount'] = $rlt['bill_amount'] - $rlt['reimbursement_amount'];
                    
                        foreach ($rlt['services'] as &$service) {
                            $service['sub_total'] = $service['taxable_amount'];
                        }
                        unset($service);
                    
                        // Page 1: Taxable Invoice
                        $taxable_html = $this->createServiceNewBillHTML($rlt);
                    
                        // Page 2: Reimbursement Invoice
                        $reimbursement_html = $this->createReimbursementServiceNewBillHTML($rlt);
                    
                        // Combine both with page break
                        $html = $taxable_html;
                        $html .= '<div style="page-break-after: always;"></div>';
                        $html .= $reimbursement_html;
                    
                        $billing_type_name = 'Reimbursement Invoice and Taxable Invoice';
                    }elseif($billing_type == '2'){
                        $html = $this->createReimbursementServiceNewBillHTML($rlt);
                        $billing_type_name ='Reimbursement Invoice';
                    }elseif($billing_type == '4'){
                        
                        $tax_invoice_ids = array();
                        $reimbursement_invoice_ids = array();
                        
                        $rlt2=array();
                        
                        $rlt2['no_of_bookings'] =1;
                        
                        if($invoice_type == '1'){
                            $rlt2['head'] = 'TAX';
                            $rlt2['colspan'] = '5';
                        }else{
                            $rlt2['head'] = 'REIMBURSMENT';
                            $rlt2['colspan'] = '5';
                        }
                        
                        $rlt2['invoice_type'] = $invoice_type;
                        
                        if(!empty($taxi_bookings)){
                            
                            $rlt2['service'] = "Travel (Taxi)";
                        
                            foreach($taxi_bookings as $taxi_booking){
                                
                                if($invoice_type == '1'){
                                    $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                    
                                    $tax_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }else{
                                    $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                    $reimbursement_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }
                                
                                $rlt2['sac_code'] = '998559';
                            
                                $sqle = mysqli_query($this->db,"SELECT b.admin_id,b.assessment_city, b.id, b.booking_email,b.cancelled_email, b.booking_type, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, 
                    			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
                    			g.group_name,sg.subgroup_name,u.user_name,u.user_cid, i.status, b.extra_driver_allowance, a.corporate_name,
                    			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,
                                            i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,
                                            i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,
                                            i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
                                            i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`, 
                                            DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`,
                                             oi.total_ex_tax `vendor_total_ex_tax`, oi.extras `vendor_extras`, oi.tax `vendor_tax`, 
                                tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`, s.name `state_name`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no
                    			from user_bookings `ub`
                    			inner join bookings `b` on ub.booking_id = b.id
                                inner join admins `a` on a.id = b.admin_id
                    			left join cities `c` on c.id = b.city_id  
                                left join states `s` on s.id = c.state_id
                    			left join taxi_types `tt` on b.taxi_type_id = tt.id
                    			left join rates `r` on b.rate_id = r.id
                    			left join users `u` on u.id = ub.user_id
                    			left join subgroups `sg` on b.subgroup_id = sg.id
                    			left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
                    			left join `groups` `g` on b.group_id = g.id
                    			left join group_authenticater `ga` on g.authenticater_id = ga.id 
                                left join invoice `i` on i.booking_id = b.id
                                left join operator_invoices `oi` on oi.booking_id = b.id
                    			left join bills `bill` on i.bill_id = bill.id 
                                left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id 
                                left join proforma_invoices `pi` ON pi.id = i.pi_id 
                                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
                    			where b.id='$taxi_booking' group by b.id ");
                    			
                    			if (mysqli_num_rows($sqle) > 0) {
                                
                                    $rlte = mysqli_fetch_array($sqle, MYSQLI_ASSOC);
                                    
                                    $driver_charge_per_day = $rlte['rate_night_rate'];
                                    $extra_driver_charge = 0;
                                    $regular_driver_charge = $driver_charge_per_day * $rlte['hours_done'];
                                
                                    if($rlte['extra_driver_allowance'] > 0){
                                        $extra_driver_charge_per_day = $rlte['extra_driver_allowance'] - $driver_charge_per_day;
                                        $extra_driver_charge = $extra_driver_charge_per_day * $rlte['hours_done'];
                                    } else {
                                        $regular_driver_charge = $rlte['driver'];
                                        $extra_driver_charge = '0';
                                    }
                                
                                    $taxable_amount = $rlte['base_rate'] + $rlte['extra_hours_charge'] + $rlte['extra_kms_charge'] + $regular_driver_charge + $extra_driver_charge + $rlte['extras'];
                                    $tax_charge = $rlte['taxivaxi_tax_charge'] + $rlte['tax'];
                                    $total = $taxable_amount + $rlte['taxivaxi_tax_charge'] + $rlte['tax'];
                                    
                                    $rlt2['taxable_amount'] = $taxable_amount;
                                    $gst = $tax_charge;
                                    $rlt2['cgst_amount'] = $gst/2;
                                    $rlt2['igst_amount'] = $gst;
                                    $rlt2['sgst_amount'] = $gst/2;
                                    $rlt2['sub_total'] = $total;
                                    
                                    $sql3 = mysqli_query($this->db, "SELECT p.people_name
                                        FROM people_bookings pb
                                        LEFT JOIN people p ON pb.people_id = p.id
                                        WHERE pb.booking_id = '".$taxi_booking."'");
                                        
                                    $passenger_names ='';
                                
                                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                        $passenger_names .= $rlt3['people_name'].", ";
                                    }
                                    
                                    $rlt2['subject'] =
                                    'Booking ID: ' . $rlte['booking_id'] . "\n" .
                                    'User Name: ' . $passenger_names . "\n" .
                                    'Pickup Date: ' . date('d M Y', strtotime($rlte['pickup_datetime'])) . "\n" .
                                    'Booking Date: ' . date('d M Y', strtotime($rlte['booking_date'])) . "\n" .
                                    'Location: ' . $rltf['pickup_location'] . ' - ' . $rlte['drop_location'];
                                    
                                    $html = $this->createBillingWiseNewBillHTML($rlt2,$rlt);
                                    $billing_type_name ='Booking-wise Invoice';
                                    
                                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
                                    
                                    $query = "INSERT INTO bills_offline_generate_log (bill_offline_id, created_by,voucher,remark,service_type,booking_id)
                                    VALUES ('$generate_bill_id', '$taxivaxi_agent_id','$pdf_path','Billing Type - $billing_type_name','16',$taxi_booking)";
                        
                                    mysqli_query($this->db, $query);
                        
                            
                                    $from_billing_invoice++;
                    			}
                            }
                        }
                        
                        if(!empty($bus_bookings)){
                            
                            $rlt2['service'] = "Bus";
                        
                            foreach($bus_bookings as $bus_booking){
                                
                                // if($invoice_type == '1'){
                                //     $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                // }else{
                                //     $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                // }
                                
                                if($invoice_type == '1'){
                                    $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                    
                                    $tax_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }else{
                                    $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                    $reimbursement_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }
                                
                                $rlt2['sac_code'] = '998559';
                            
                                $sqlb = mysqli_query($this->db,"SELECT b.admin_id,b.id, b.reference_no,ta.username as assigned_by,tar.username `rejected_by`, b.pickup_city, b.drop_city, b.booking_datetime, "
                                . "b.pickup_datetime_taxivaxi, b.boarding_point_taxivaxi, b.portal_used, b.operator_name,b.taxivaxi_assign_time, "
                                . "b.operator_contact, b.ticket_number, b.pnr_number, b.bus_type_allocated, b.tr_no, b.no_of_seats,  "
                                . "b.assessment_code, u.user_name, i.vendor_gst_id, "
                                . "i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,i.total_ex_tax, "
                                . "i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.operator_total, "
                                . "i.operator_commission, i.operator_commission_is_percent, i.created `invoice_created`,"
                                . "i.is_cancelled, i.cancellation_charge, a.corporate_name, b.billing_entity, "
                                . "bills.bill_reference_no, bills.created_at `bill_date`, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no "
                                . "FROM bus_bookings `b` "
                                . "INNER JOIN admins `a` ON b.admin_id = a.id "
                                . "INNER JOIN users `u` on u.id = b.user_id "
                                . "LEFT JOIN bus_invoice `i` on b.invoice_id = i.id 
                                    left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                    left join proforma_invoices `pi` ON pi.id = i.pi_id "
                                . "LEFT JOIN bills ON bills.id = i.bill_id "
                                . "LEFT JOIN taxivaxi_admins ta ON b.last_assign_by = ta.id "
                                . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
                                LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 "
                                . "where b.id='$bus_booking' group by b.id ");
                    			
                    			if (mysqli_num_rows($sqlb) > 0) {
                                
                                    $rltb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                                    
                                    $rlt2['taxable_amount'] = $rltb['total'];
                                    $gst = $rltb['taxivaxi_tax_charge'];;
                                    $rlt2['cgst_amount'] = $gst/2;
                                    $rlt2['igst_amount'] = $gst;
                                    $rlt2['sgst_amount'] = $gst/2;
                                    $rlt2['sub_total'] = $rlt2['taxable_amount'] + $gst;
                                    
                                    $sql3 = mysqli_query($this->db, "SELECT p.people_name
                                        FROM people_bus_bookings pb
                                        LEFT JOIN people p ON pb.people_id = p.id
                                        WHERE pb.booking_id = '".$bus_booking."'");
                                        
                                    $passenger_names ='';
                                
                                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                        $passenger_names .= $rlt3['people_name'].", ";
                                    }
                                    
                                    $rlt2['subject'] =
                                    'Booking ID: ' . $rltb['reference_no'] . "\n" .
                                    'User Name: ' . $passenger_names . "\n" .
                                    'Journey Date: ' . date('d M Y', strtotime($rltb['date_of_journey'])) . "\n" .
                                    'Booking Date: ' . date('d M Y', strtotime($rltb['booking_datetime'])) . "\n" .
                                    'From & To City: ' . $rltf['pickup_city'] . ' - ' . $rltb['drop_city'];
                                    
                                    
                                    $html = $this->createBillingWiseNewBillHTML($rlt2,$rlt);
                                    $billing_type_name ='Booking-wise Invoice';
                                    
                                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
                                    
                                    $query = "INSERT INTO bills_offline_generate_log (bill_offline_id, created_by,voucher,remark,service_type,booking_id)
                                    VALUES ('$generate_bill_id', '$taxivaxi_agent_id','$pdf_path','Billing Type - $billing_type_name','4',$bus_booking)";
                        
                                    mysqli_query($this->db, $query);
                        
                            
                                    $from_billing_invoice++;
                    			}
                            }
                        }
                        
                        if(!empty($flight_bookings)){
                            
                            $rlt2['service'] = "Flight";
                        
                            foreach($flight_bookings as $flight_booking){
                                
                                // if($invoice_type == '1'){
                                //     $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                // }else{
                                //     $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                // }
                                
                                if($invoice_type == '1'){
                                    $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                    
                                    $tax_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }else{
                                    $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                    $reimbursement_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }
                                
                                $rlt2['sac_code'] = '998559';
                            
                                $sqlf = mysqli_query($this->db,"SELECT b.admin_id,b.id,ta.username as created_by,tc.username as assign_by,tar.username `rejected_by`,b.assessment_city, b.tr_no, b.portal_used, b.booking_email,b.cancelled_email,
                                    b.reference_no as booking_id, b.reason_of_booking, b.from_city, b.to_city, b.usage_type,
                                    b.trip_type, b.seat_type, b.flight_type, b.booking_datetime, b.assessment_code, 
                                    b.status `booking_status`, b.no_of_stops, b.departure_datetime_taxivaxi, b.preferred_flight, 
                                    b.is_invoice, b.no_of_seats, b.status_spoc,b.status_approver,b.status_auth_taxivaxi, 
                                    b.auth_accept_time, b.auth_reject_time, b.spoc_cancel_date, b.taxivaxi_accept_time, 
                                    b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.departure_date, b.return_date, 
                                    b.flight_name, b.flight_number, b.pnr_number, b.ticket_number, g.group_name, g.zone_name,
                                    sg.subgroup_name, u.user_name, u.user_cid, i.total, i.is_cancelled `is_invoice_cancelled`, 
                                    i.cancellation_charge, i.tax, i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, 
                                    i.sub_total, i.is_auto_cleared_by_spoc, i.meal_price, i.total_ex_tax_fees, i.tax_and_fees, 
                                    i.gst_k3, i.paid_by_taxivaxi,i.cancellation_paid_by_taxivaxi, bill.bill_reference_no, 
                                    DATE(bill.created_at) `bill_date`, fcp.date_change_charges, fcp.seat_charges, 
                                    fcp.meal_charges, fcp.extra_baggage_charges, fcp.fast_forward_charges, fcp.vip_service_charges, 
                                    fc.date_change_charges `cancel_date_change_charges`,fc.seat_charges `cancel_seat_charges`, 
                                    fc.meal_charges `cancel_meal_charges`, fc.extra_baggage_charges `cancel_extra_baggage_charges`, 
                                    fc.fast_forward_charges `cancel_fast_forward_charges`, fc.vip_service_charges `cancel_vip_service_charges`, 
                                    a.corporate_name, b.billing_entity,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason` ,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status
                                    ,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no
                                    FROM flight_bookings `b`
                                    INNER JOIN admins `a` ON b.admin_id = a.id 
                                    left join users `u` on u.id = b.user_id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                                    left join subgroups `sg` on b.subgroup_id = sg.id
                                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                                    left join flight_invoice i on i.booking_id = b.id
                                    left join bills `bill` on i.bill_id = bill.id
                                    left join flight_charges_paid_by_taxivaxi `fcp` on fcp.booking_id=b.id
                                    left join flight_cancellation_paid_by_taxivaxi `fc` on fc.booking_id=b.id
                                    left join taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
                                    left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                                    left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id
                                    LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0
                                    where b.id='$flight_booking' group by b.id ");
                    			
                    			if (mysqli_num_rows($sqlf) > 0) {
                                
                                    $rltf = mysqli_fetch_array($sqlf, MYSQLI_ASSOC);
                                    
                                    $rlt2['taxable_amounts'] = $rltf['total'];
                                    $gst_2per = $rltf['total'] * 0.02;
                                    $rlt2['taxable_amount'] = $rlt2['taxable_amounts'] - $gst_2per;
                                    $gst = $rlt2['taxable_amount'] * 0.18;
                                    $rlt2['cgst_amount'] = $gst/2;
                                    $rlt2['igst_amount'] = $gst;
                                    $rlt2['sgst_amount'] = $gst/2;
                                    $rlt2['sub_total'] = $rlt2['taxable_amount'] + $gst;
                                    
                                    $sql3 = mysqli_query($this->db, "SELECT p.people_name
                                        FROM people_flight_bookings pb
                                        LEFT JOIN people p ON pb.people_id = p.id
                                        WHERE pb.booking_id = '".$flight_booking."'");
                                        
                                    $passenger_names ='';
                                
                                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                        $passenger_names .= $rlt3['people_name'].", ";
                                    }
                                    
                                    $rlt2['subject'] =
                                    'Booking ID: ' . $rltf['booking_id'] . "\n" .
                                    'User Name: ' . $passenger_names . "\n" .
                                    'Departure Date: ' . date('d M Y', strtotime($rltf['departure_datetime_taxivaxi'])) . "\n" .
                                    'Booking Date: ' . date('d M Y', strtotime($rltf['booking_datetime'])) . "\n" .
                                    'From & To City: ' . $rltf['from_city'] . ' - ' . $rltf['to_city'];
                                    
                                    $html = $this->createBillingWiseNewBillHTML($rlt2,$rlt);
                                    $billing_type_name ='Booking-wise Invoice';
                                    
                                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
                                    
                                    $query = "INSERT INTO bills_offline_generate_log (bill_offline_id, created_by,voucher,remark,service_type,booking_id)
                                    VALUES ('$generate_bill_id', '$taxivaxi_agent_id','$pdf_path','Billing Type - $billing_type_name','7',$flight_booking)";
                        
                                    mysqli_query($this->db, $query);
                        
                            
                                    $from_billing_invoice++;
                    			}
                            }
                        }
                        
                        if(!empty($hotel_bookings)){
                            
                            $rlt2['service'] = "Accomodation";
                        
                            foreach($hotel_bookings as $hotel_booking){
                                
                                // if($invoice_type == '1'){
                                //     $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                // }else{
                                //     $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                // }
                                
                                if($invoice_type == '1'){
                                    $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                    
                                    $tax_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }else{
                                    $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                    $reimbursement_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }
                                
                                
                                $rlt2['sac_code'] = '998559';
                            
                                $sqlh = mysqli_query($this->db,"SELECT b.admin_id,b.id,taa.username `assigned_by`,tar.username `rejected_by`,b.hotel_type, b.booking_email,b.cancelled_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.city, b.tba_update_date, b.taxivaxi_assign_time, "
                                . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type, "
                                . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "
                                . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "
                                . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "
                                . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, DATE(i.created) `invoice_created`, i.seller_voucher, i.hotel_voucher, i.commission_earned, i.sub_total, "
                                . "bills.bill_reference_no, DATE(bills.created_at) `bill_date`, b.billing_entity, a.corporate_name, "
                                . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, "
                                . "b.status `booking_status`, tac.username `created_by`, b.is_prepaid_booking, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no  "
                                . "FROM hotel_bookings `b` "
                                . "INNER JOIN admins `a` ON b.admin_id = a.id "
                                . "LEFT JOIN hotel_invoice `i` on b.id = i.booking_id "
                                . "LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id "
                                . "LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id "
                                . "LEFT JOIN taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
                                . "INNER JOIN users `u` on b.user_id = u.id "
                                . "LEFT JOIN bills on bills.id = i.bill_id 
                                    LEFT JOIN tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                    LEFT JOIN proforma_invoices `pi` ON pi.id = i.pi_id 
                                    LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 "
                                . "where b.id='$hotel_booking' group by b.id ");
                    			
                    			if (mysqli_num_rows($sqlh) > 0) {
                                
                                    $rlth = mysqli_fetch_array($sqlh, MYSQLI_ASSOC);
                                    
                                    $rlt2['taxable_amount'] = $rlth['total_ex_tax'];
                                    $gst = $rlth['tax_on_room'];;
                                    $rlt2['cgst_amount'] = $gst/2;
                                    $rlt2['igst_amount'] = $gst;
                                    $rlt2['sgst_amount'] = $gst/2;
                                    $rlt2['sub_total'] = $rlt2['taxable_amount'] + $gst;
                                    
                                    $sql3 = mysqli_query($this->db, "SELECT p.people_name
                                        FROM people_hotel_bookings pb
                                        LEFT JOIN people p ON pb.people_id = p.id
                                        WHERE pb.booking_id = '".$hotel_booking."'");
                                        
                                    $passenger_names ='';
                                
                                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                        $passenger_names .= $rlt3['people_name'].", ";
                                    }
                                    
                                    $rlt2['subject'] =
                                    'Booking ID: ' . $rlth['reference_no'] . "\n" .
                                    'User Name: ' . $passenger_names . "\n" .
                                    'Check-in Date: ' . date('d M Y', strtotime($rlth['arrival_datetime'])) . "\n" .
                                    'Check-out Date: ' . date('d M Y', strtotime($rlth['dep_datetime'])) . "\n" .
                                    'City: ' . $rlth['city'];
                                    
                                    $html = $this->createBillingWiseNewBillHTML($rlt2,$rlt);
                                    $billing_type_name ='Booking-wise Invoice';
                                    
                                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
                                    
                                    $query = "INSERT INTO bills_offline_generate_log (bill_offline_id, created_by,voucher,remark,service_type,booking_id)
                                    VALUES ('$generate_bill_id', '$taxivaxi_agent_id','$pdf_path','Billing Type - $billing_type_name','18',$hotel_booking)";
                        
                                    mysqli_query($this->db, $query);
                        
                            
                                    $from_billing_invoice++;
                    			}
                            }
                        }
                        
                        if(!empty($train_bookings)){
                            
                            $rlt2['service'] = "Train";
                        
                            foreach($train_bookings as $train_booking){
                                
                                // if($invoice_type == '1'){
                                //     $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                // }else{
                                //     $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                // }
                                
                                if($invoice_type == '1'){
                                    $rlt2['bill_reference_no'] = 'BAIG/26-27/'.$from_billing_invoice;
                                    
                                    $tax_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }else{
                                    $rlt2['bill_reference_no'] = 'BAIR/26-27/'.$from_billing_invoice;
                                    $reimbursement_invoice_ids[] = 'BAIG/26-27/'.$from_billing_invoice;
                                }
                                
                                $rlt2['sac_code'] = '998559';
                            
                                $sqlt = mysqli_query($this->db,"SELECT b.admin_id,b.id,ta.username `assigned_by`,tar.username `rejected_by`,b.reference_no, b.from_city, b.to_city, b.pickup_datetime_taxivaxi, b.no_of_seats, "
                                . "b.boarding_point_taxivaxi, b.booking_datetime, b.train_number, b.train_name,b.taxivaxi_assign_time, "
                                . "b.pnr_number, b.coach_type_allocated, b.quota, b.tr_no, b.assessment_code, u.user_name, "
                                . "i.vendor_gst_id,i.status as train_invoice_status, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount,"
                                . "i.total_ex_tax, i.total_ex_surcharge, i.surcharge, i.total, i.taxivaxi_charge, "
                                . "i.taxivaxi_tax_charge, i.sub_total, i.created `invoice_created`, i.is_cancelled, "
                                . "i.cancellation_charge, b.billing_entity, a.corporate_name, tbills.bill_reference_no `tentative_bill_id`, pi.reference_no `proforma_invoice_id`,b.last_reject_date `reject_time`,b.last_reject_reason `reject_reason`,MAX(CASE     WHEN ob.status IN (0,1,2,3,4,6,7) THEN ob.status     ELSE NULL END) AS bill_status,ob.bill_generated_at,ob.reimbursement_invoice_id,ob.bill_date as offline_bill_date,ob.bill_reference_no as offline_bill_reference_no "
                                . "from train_bookings `b` "
                                . "INNER JOIN admins `a` ON b.admin_id = a.id "
                                . "inner join users `u` on b.user_id = u.id "
                                . "left join taxivaxi_admins `ta` on b.last_assign_by = ta.id "
                                . "left join taxivaxi_admins `tar` ON b.last_rejected_by = tar.id "
                                . "inner join train_invoice `i` on b.invoice_id = i.id 
                                    left join tentative_bills `tbills` ON tbills.id = i.tentative_bill_id
                                    left join proforma_invoices `pi` ON pi.id = i.pi_id
                                    LEFT JOIN bills_offline ob ON FIND_IN_SET(ob.id, REPLACE(IFNULL(b.offline_bill_id,''), ' ', '')) > 0 "
                                . "where b.id='$train_booking' group by b.id ");
                    			
                    			if (mysqli_num_rows($sqlt) > 0) {
                                
                                    $rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
                                    
                                    $rlt2['taxable_amount'] = $rltt['total'];
                                    $gst = $rltt['taxivaxi_tax_charge'];;
                                    $rlt2['cgst_amount'] = $gst/2;
                                    $rlt2['igst_amount'] = $gst;
                                    $rlt2['sgst_amount'] = $gst/2;
                                    $rlt2['sub_total'] = $rlt2['taxable_amount'] + $gst;
                                    
                                    $sql3 = mysqli_query($this->db, "SELECT p.people_name
                                        FROM people_train_bookings pb
                                        LEFT JOIN people p ON pb.people_id = p.id
                                        WHERE pb.booking_id = '".$train_booking."'");
                                        
                                    $passenger_names ='';
                                
                                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                                        $passenger_names .= $rlt3['people_name'].", ";
                                    }
                                    
                                    $rlt2['subject'] =
                                    'Booking ID: ' . $rltt['reference_no'] . "\n" .
                                    'User Name: ' . $passenger_names . "\n" .
                                    'Journey Date: ' . date('d M Y', strtotime($rltt['date_of_journey'])) . "\n" .
                                    'Booking Date: ' . date('d M Y', strtotime($rltt['booking_datetime'])) . "\n" .
                                    'From & To City: ' . $rltf['from_city'] . ' - ' . $rltt['to_city'];
                                    
                                    $html = $this->createBillingWiseNewBillHTML($rlt2,$rlt);
                                    $billing_type_name ='Booking-wise Invoice';
                                    
                                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
                                    
                                    $query = "INSERT INTO bills_offline_generate_log (bill_offline_id, created_by,voucher,remark,service_type,booking_id)
                                    VALUES ('$generate_bill_id', '$taxivaxi_agent_id','$pdf_path','Billing Type - $billing_type_name','5',$train_booking)";
                        
                                    mysqli_query($this->db, $query);
                        
                            
                                    $from_billing_invoice++;
                    			}
                            }
                        }
                        
                        $tax_invoice_ids = implode(',', $tax_invoice_ids);
                        $reimbursement_invoice_ids = implode(',', $reimbursement_invoice_ids);

                        mysqli_query($this->db, "UPDATE bills_offline SET biling_type='$billing_type',tax_invoice_id = '$tax_invoice_ids',reimbursement_invoice_id = '$reimbursement_invoice_ids',bill_voucher = '$pdf_path',is_tax_invoice = 2,status = 6 WHERE id = '$generate_bill_id'");
                         
                        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                        $result = "Bill Id #". $tax_invoice_id ." Generated";
                        
                        $success = array('success' => "1", 'message' => $result, 'error' => "");
                        $this->response($this->json($success), 200);
                        
                    
                    } elseif ($billing_type == '5') {

                        if (empty($flight_bookings)) {
                            $success = [
                                'success' => '0',
                                'message' => '',
                                'error'   => 'No flight bookings found for this bill.'
                            ];
                    
                            $this->response($this->json($success), 200);
                            return;
                        }
                    
                        /*
                         * Prevent the same database booking ID from being
                         * inserted repeatedly when flight_booking_ids contains duplicates.
                         */
                        $flight_bookings = array_values(
                            array_unique(
                                array_filter(
                                    array_map('trim', $flight_bookings)
                                )
                            )
                        );
                        
                        /*
                         * TAX invoice data.
                         */
                        $taxInvoiceData = [
                            'invoice_type'          => '1',
                            'head'                  => 'TAX INVOICE',
                            'bill_reference_no'     => $tax_invoice_id,
                            'service'               => 'Flight',
                            'sac_code'              => '998559',
                            'rows'                  => [],
                            'no_of_bookings'        => 0,
                            'taxable_amount'        => 0,
                            'cgst_amount'           => 0,
                            'sgst_amount'           => 0,
                            'igst_amount'           => 0,
                            'sub_total'             => 0,
                            'total_amount'          => 0,
                            'colspan'               => 5
                        ];
                    
                        /*
                         * REIMBURSEMENT invoice data.
                         */
                        $reimbursementInvoiceData = [
                            'invoice_type'          => '2',
                            'head'                  => 'REIMBURSEMENT INVOICE',
                            'bill_reference_no'     => $reimbursement_invoice_id,
                            'service'               => 'Flight',
                            'sac_code'              => '998559',
                            'rows'                  => [],
                            'no_of_bookings'        => 0,
                            'taxable_amount'        => 0,
                            'cgst_amount'           => 0,
                            'sgst_amount'           => 0,
                            'igst_amount'           => 0,
                            'sub_total'             => 0,
                            'total_amount'          => 0,
                            'colspan'               => 4
                        ];
                    
                        $tax_invoice_ids = [
                            $taxInvoiceData['bill_reference_no']
                        ];
                    
                        $reimbursement_invoice_ids = [
                            $reimbursementInvoiceData['bill_reference_no']
                        ];
                    
                        $processedBookingIds = [];
                    
                        foreach ($flight_bookings as $flight_booking) {
                    
                            $flight_booking = (int) $flight_booking;
                    
                            if ($flight_booking <= 0) {
                                continue;
                            }
                    
                            $sqlf = mysqli_query(
                                $this->db,
                                "SELECT
                                    b.admin_id,
                                    b.id,
                                    b.reference_no AS booking_id,
                                    b.from_city,
                                    b.to_city,
                                    b.booking_datetime,
                                    b.departure_datetime_taxivaxi,
                                    b.departure_date,
                                    b.return_date,
                                    b.flight_name,
                                    b.flight_number,
                                    b.pnr_number,
                                    b.ticket_number,
                                    b.no_of_seats,
                                    b.trip_type,
                                    b.seat_type,
                    
                                    u.user_name,
                                    u.user_cid,
                    
                                    i.total,
                                    i.total_ex_tax_fees,
                                    i.tax_and_fees,
                                    i.tax,
                                    i.tax_rate,
                                    i.taxivaxi_charge,
                                    i.taxivaxi_tax_charge,
                                    i.sub_total,
                                    i.paid_by_taxivaxi,
                                    i.cancellation_paid_by_taxivaxi,
                                    i.cancellation_charge,
                                    i.is_cancelled AS is_invoice_cancelled,
                    
                                    a.corporate_name,
                                    b.billing_entity
                    
                                FROM flight_bookings b
                    
                                INNER JOIN admins a
                                    ON a.id = b.admin_id
                    
                                LEFT JOIN users u
                                    ON u.id = b.user_id
                    
                                LEFT JOIN flight_invoice i
                                    ON i.booking_id = b.id
                    
                                WHERE b.id = '$flight_booking'
                    
                                GROUP BY b.id"
                            );
                    
                            if (!$sqlf) {
                                $success = [
                                    'success' => '0',
                                    'message' => '',
                                    'error'   => mysqli_error($this->db)
                                ];
                    
                                $this->response($this->json($success), 200);
                                return;
                            }
                    
                            if (mysqli_num_rows($sqlf) === 0) {
                                continue;
                            }
                    
                            $flight = mysqli_fetch_array(
                                $sqlf,
                                MYSQLI_ASSOC
                            );
                    
                            /*
                             * Passenger names.
                             */
                            $passengerNames = [];
                    
                            $sqlPassengers = mysqli_query(
                                $this->db,
                                "SELECT p.people_name
                                 FROM people_flight_bookings pfb
                                 LEFT JOIN people p
                                    ON pfb.people_id = p.id
                                 WHERE pfb.booking_id = '$flight_booking'"
                            );
                    
                            if ($sqlPassengers) {
                                while (
                                    $passenger = mysqli_fetch_array(
                                        $sqlPassengers,
                                        MYSQLI_ASSOC
                                    )
                                ) {
                                    if (!empty($passenger['people_name'])) {
                                        $passengerNames[] =
                                            trim($passenger['people_name']);
                                    }
                                }
                            }
                    
                            $passengerName = !empty($passengerNames)
                                ? implode(', ', $passengerNames)
                                : (
                                    !empty($flight['user_name'])
                                        ? $flight['user_name']
                                        : 'NA'
                                );
                    
                            /*
                             * Subject is the same in both invoices.
                             */
                            $subjectLines = [];
                            
                            $subjectLines[] =
                                $mainsubject;
                            
                    
                            $subjectLines[] =
                                'User Name: ' . $passengerName;
                    
                            $subjectLines[] =
                                'Booking ID: ' . $flight['booking_id'];
                    
                            $subjectLines[] =
                                'Sector: ' .
                                $flight['from_city'] .
                                ' - ' .
                                $flight['to_city'];
                    
                            if (!empty($flight['pnr_number'])) {
                                $subjectLines[] =
                                    'PNR: ' . $flight['pnr_number'];
                            }
                    
                            // if (!empty($flight['flight_name'])) {
                            //     $flightDetails = $flight['flight_name'];
                    
                            //     if (!empty($flight['flight_number'])) {
                            //         $flightDetails .=
                            //             ' - ' . $flight['flight_number'];
                            //     }
                    
                            //     $subjectLines[] =
                            //         'Flight: ' . $flightDetails;
                            // }
                    
                            // if (
                            //     !empty(
                            //         $flight['departure_datetime_taxivaxi']
                            //     )
                            // ) {
                            //     $subjectLines[] =
                            //         'Departure Date: ' .
                            //         date(
                            //             'd M Y',
                            //             strtotime(
                            //                 $flight[
                            //                     'departure_datetime_taxivaxi'
                            //                 ]
                            //             )
                            //         );
                            // }
                    
                            $subject = implode(
                                "\n",
                                $subjectLines
                            );
                    
                            /*
                             * Same TAX calculation as billing_type == 4.
                             */
                            $taxableAmount =
                                (float) $flight['taxivaxi_charge'];
                    
                            // $gst2Percent =
                            //     $flightTotal * 0.02;
                    
                            // $taxableAmount =
                            //     $flightTotal - $gst2Percent;
                    
                            $gstAmount =
                                $taxableAmount * 0.18;
                    
                            $taxAmount =
                                $taxableAmount + $gstAmount;
                    
                            /*
                             * Reimbursement amount uses the flight total,
                             * same as billing_type == 4 reimbursement.
                             */
                            $reimbursementAmount = $flight['total'];
                            /*
                             * Tax invoice row.
                             */
                            $taxInvoiceData['rows'][] = [
                                'booking_db_id'        => $flight_booking,
                                'booking_id'           => $flight['booking_id'],
                                'service'              => 'Flight',
                                'service_name'         => 'Flight',
                                'sac_code'             => '998559',
                                'subject'              => $subject,
                                'no_of_bookings'       => 1,
                                'taxable_amount'       => round(
                                    $taxableAmount,
                                    2
                                ),
                                'gst_amount'           => round(
                                    $gstAmount,
                                    2
                                ),
                                'reimbursement_amount' => 0,
                                'amount'               => round(
                                    $taxAmount,
                                    2
                                )
                            ];
                    
                            /*
                             * Reimbursement invoice row.
                             * Same booking ID, passenger and subject.
                             */
                            $reimbursementInvoiceData['rows'][] = [
                                'booking_db_id'        => $flight_booking,
                                'booking_id'           => $flight['booking_id'],
                                'service'              => 'Flight',
                                'service_name'         => 'Flight',
                                'sac_code'             => '998559',
                                'subject'              => $subject,
                                'no_of_bookings'       => 1,
                                'taxable_amount'       => 0,
                                'gst_amount'           => 0,
                                'reimbursement_amount' => round(
                                    $reimbursementAmount,
                                    2
                                ),
                                'amount'               => round(
                                    $reimbursementAmount,
                                    2
                                )
                            ];
                    
                            /*
                             * Tax invoice totals.
                             */
                            $taxInvoiceData['no_of_bookings']++;
                    
                            $taxInvoiceData['taxable_amount'] +=
                                $taxableAmount;
                    
                            /*
                             * Initially keep full GST in IGST.
                             * It is split into CGST and SGST below
                             * when supplier and client states match.
                             */
                            $taxInvoiceData['igst_amount'] +=
                                $gstAmount;
                    
                            $taxInvoiceData['total_amount'] +=
                                $taxAmount;
                    
                            /*
                             * Reimbursement invoice totals.
                             */
                            $reimbursementInvoiceData[
                                'no_of_bookings'
                            ]++;
                    
                            $reimbursementInvoiceData[
                                'total_amount'
                            ] += $reimbursementAmount;
                    
                            $processedBookingIds[] =
                                $flight_booking;
                        }
                    
                        if (
                            empty($taxInvoiceData['rows']) ||
                            empty($reimbursementInvoiceData['rows'])
                        ) {
                            $success = [
                                'success' => '0',
                                'message' => '',
                                'error'   =>
                                    'No valid flight invoice records found.'
                            ];
                    
                            $this->response($this->json($success), 200);
                            return;
                        }
                    
                        /*
                         * Decide whether GST is IGST or CGST/SGST.
                         */
                        $supplierStateId =
                            !empty($rlt['gst_code'])
                                ? (int) $rlt['gst_code']
                                : 0;
                    
                        $clientStateId =
                            !empty($rlt['entity_state_id'])
                                ? (int) $rlt['entity_state_id']
                                : 0;
                    
                        if (
                            $supplierStateId > 0 &&
                            $clientStateId > 0 &&
                            $supplierStateId === $clientStateId
                        ) {
                            $totalGst =
                                $taxInvoiceData['igst_amount'];
                    
                            $taxInvoiceData['cgst_amount'] =
                                round($totalGst / 2, 2);
                    
                            $taxInvoiceData['sgst_amount'] =
                                round($totalGst / 2, 2);
                    
                            $taxInvoiceData['igst_amount'] = 0;
                        }
                    
                        /*
                         * Round final totals.
                         */
                        $taxInvoiceData['taxable_amount'] =
                            round(
                                $taxInvoiceData['taxable_amount'],
                                2
                            );
                    
                        $taxInvoiceData['cgst_amount'] =
                            round(
                                $taxInvoiceData['cgst_amount'],
                                2
                            );
                    
                        $taxInvoiceData['sgst_amount'] =
                            round(
                                $taxInvoiceData['sgst_amount'],
                                2
                            );
                    
                        $taxInvoiceData['igst_amount'] =
                            round(
                                $taxInvoiceData['igst_amount'],
                                2
                            );
                    
                        $taxInvoiceData['total_amount'] =
                            round(
                                $taxInvoiceData['total_amount'],
                                2
                            );
                    
                        $taxInvoiceData['sub_total'] =
                            $taxInvoiceData['total_amount'];
                    
                        $reimbursementInvoiceData['total_amount'] =
                            round(
                                $reimbursementInvoiceData[
                                    'total_amount'
                                ],
                                2
                            );
                    
                        $reimbursementInvoiceData['sub_total'] =
                            $reimbursementInvoiceData[
                                'total_amount'
                            ];
                    
                        /*
                         * Separate $rlt copies are necessary because the
                         * tax invoice has GST and reimbursement has no GST.
                         */
                        $taxRlt = $rlt;
                    
                        $taxRlt['head'] =
                            'TAX INVOICE';
                    
                        $taxRlt['cgst_amount'] =
                            $taxInvoiceData['cgst_amount'];
                    
                        $taxRlt['sgst_amount'] =
                            $taxInvoiceData['sgst_amount'];
                    
                        $taxRlt['igst_amount'] =
                            $taxInvoiceData['igst_amount'];
                    
                        $reimbursementRlt = $rlt;
                    
                        $reimbursementRlt['head'] =
                            'REIMBURSEMENT INVOICE';
                    
                        $reimbursementRlt['cgst_amount'] = 0;
                        $reimbursementRlt['sgst_amount'] = 0;
                        $reimbursementRlt['igst_amount'] = 0;
                    
                        /*
                         * Correct function calls: three parameters only.
                         */
                        $taxable_html =
                            $this->createCombineBillingWiseNewBillHTML(
                                $taxInvoiceData,
                                $taxRlt,
                                $taxInvoiceData['rows']
                            );
                    
                        $reimbursement_html =
                            $this->createCombineBillingWiseNewBillHTML(
                                $reimbursementInvoiceData,
                                $reimbursementRlt,
                                $reimbursementInvoiceData['rows']
                            );
                    
                        /*
                         * Tax invoice page followed by reimbursement page.
                         */
                        $html = $taxable_html;
                    
                        $html .=
                            '<div style="page-break-after: always;"></div>';
                    
                        $html .= $reimbursement_html;
                    
                        $billing_type_name =
                            'Combined Flight Tax and Reimbursement Invoice';
                    
                        /*
                         * Preview.
                         */
                        if ($action != 'yes') {
                            $success = [
                                'success'      => '0',
                                'preview_html' => $html,
                                'message'      =>
                                    'Please review the preview and confirm.'
                            ];
                    
                            $this->response(
                                $this->json($success),
                                200
                            );
                    
                            return;
                        }
                    
                        /*
                         * Generate one PDF containing both invoices.
                         */
                        $pdf_path =
                            $this->createNewBillPDFVoucher(
                                $taxRlt,
                                $html
                            );
                    
                        $bookingIdsForLog =
                            implode(
                                ',',
                                $processedBookingIds
                            );
                    
                        $escapedPdfPath =
                            mysqli_real_escape_string(
                                $this->db,
                                $pdf_path
                            );
                    
                        $escapedBookingIds =
                            mysqli_real_escape_string(
                                $this->db,
                                $bookingIdsForLog
                            );
                    
                        $logQuery =
                            "INSERT INTO bills_offline_generate_log
                            (
                                bill_offline_id,
                                created_by,
                                voucher,
                                remark,
                                service_type,
                                booking_id
                            )
                            VALUES
                            (
                                '$generate_bill_id',
                                '$taxivaxi_agent_id',
                                '$escapedPdfPath',
                                'Billing Type - $billing_type_name',
                                '7',
                                '$escapedBookingIds'
                            )";
                    
                        mysqli_query(
                            $this->db,
                            $logQuery
                        );
                    
                        $taxInvoiceIds =
                            mysqli_real_escape_string(
                                $this->db,
                                implode(
                                    ',',
                                    $tax_invoice_ids
                                )
                            );
                    
                        $reimbursementInvoiceIds =
                            mysqli_real_escape_string(
                                $this->db,
                                implode(
                                    ',',
                                    $reimbursement_invoice_ids
                                )
                            );
                    
                        $updateBill = mysqli_query(
                            $this->db,
                            "UPDATE bills_offline
                             SET
                                biling_type = '$billing_type',
                                tax_invoice_id = '$taxInvoiceIds',
                                reimbursement_invoice_id =
                                    '$reimbursementInvoiceIds',
                                bill_voucher = '$escapedPdfPath',
                                is_tax_invoice = 2,
                                status = 6
                             WHERE id = '$generate_bill_id'"
                        );
                    
                        if (!$updateBill) {
                            $success = [
                                'success' => '0',
                                'message' => '',
                                'error'   => mysqli_error($this->db)
                            ];
                    
                            $this->response(
                                $this->json($success),
                                200
                            );
                    
                            return;
                        }
                    
                        foreach (
                            $processedBookingIds as $bookingId
                        ) {
                            $bookingId = (int) $bookingId;
                    
                            mysqli_query(
                                $this->db,
                                "UPDATE flight_invoice
                                 SET status = '4'
                                 WHERE booking_id = '$bookingId'"
                            );
                        }
                    
                        $result =
                            'Tax Invoice #' .
                            $taxInvoiceData['bill_reference_no'] .
                            ' and Reimbursement Invoice #' .
                            $reimbursementInvoiceData[
                                'bill_reference_no'
                            ] .
                            ' Generated';
                    
                        
                    }else{
                        $html = $this->createServiceNewBillHTML($rlt);
                        $billing_type_name ='Combine Invoice';
                    }
                }else{
                
                    $html = $this->createServiceNewBillHTML($rlt);
                }
                
                if ($action == 'yes') {
                    
                    
                
                    $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);
                    mysqli_query($this->db, "UPDATE bills_offline SET bill_voucher = '$pdf_path',is_tax_invoice = 2,status = 6 WHERE id = '$generate_bill_id'");
                    
                    $query = "INSERT INTO bills_offline_generate_log (bill_offline_id, created_by,voucher,remark)
                    VALUES ('$generate_bill_id', '$taxivaxi_agent_id','$pdf_path','Billing Type - $billing_type_name')";
        
                    mysqli_query($this->db, $query);
                    
                    $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE id='$generate_bill_id' and is_deleted = 0 ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $train_booking_ids  = !empty($rlt['train_booking_ids']) ? explode(',', $rlt['train_booking_ids']) : [];
                    $bus_booking_ids    = !empty($rlt['bus_booking_ids']) ? explode(',', $rlt['bus_booking_ids']) : [];
                    $taxi_booking_ids   = !empty($rlt['taxi_booking_ids']) ? explode(',', $rlt['taxi_booking_ids']) : [];
                    $hotel_booking_ids  = !empty($rlt['hotel_booking_ids']) ? explode(',', $rlt['hotel_booking_ids']) : [];
                    $flight_booking_ids = !empty($rlt['flight_booking_ids']) ? explode(',', $rlt['flight_booking_ids']) : [];
                    
                    $tables = [
                        'invoice'        => $taxi_booking_ids,
                        'bus_invoice'    => $bus_booking_ids,
                        'train_invoice'  => $train_booking_ids,
                        'hotel_invoice'  => $hotel_booking_ids,
                        'flight_invoice' => $flight_booking_ids
                    ];
                    
                    foreach ($tables as $table => $bookingIds) {
                        foreach ($bookingIds as $booking_id) {
                            mysqli_query(
                                $this->db,
                                "UPDATE $table SET status='4' WHERE booking_id='$booking_id'"
                            );
                        }
                    }
                    
                   
                    
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $result = "Bill Id #". $tax_invoice_id ." Generated";
                    
                    $success = array('success' => "1", 'message' => $result, 'error' => "");
                    $this->response($this->json($success), 200);
                } else {
                    $success = array('success' => "0" ,'preview_html' => $html, 'message' => "Please review the preview and confirm.");
                    $this->response($this->json($success), 200);
                }
                
            }
            
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    private function getAllBills() {
        $token_id = $this->_request['access_token'];
        $type = intval($this->_request['type']);
        $user = $this->_request['user'];
        
        $admin_id = 0;

        try {
            if ($user == 'Admin') 
            {
                $admin = $this->checkAdmin($token_id);
                $admin_id = $admin['admin_id'];
            } 
            elseif ($user == 'Taxivaxi') 
            {
                $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
            }

            $query = "SELECT b.id,b.reimbursement_amount, b.billing_entity, b.basic_value, b.management_fee, b.total_tax `gst`, b.extras, b.bill_amount, 
            b.is_paid, b.created_at, b.bill_date, b.admin_id, b.bill_reference_no, b.is_tax_invoice, b.tax_invoice_id, 
            b.bill_data, b.bill_copy, b.billing_period, b.is_archived, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,
            a.corporate_name, be.entity_name, be.gst_id, b.total_tax,b.bill_voucher
            FROM bills `b` 
            INNER JOIN admins `a` ON b.admin_id = a.id 
            INNER JOIN billing_entities `be` ON be.id = b.billing_entity_id 
            WHERE 1";

                if($admin_id)
                    $query .= " AND b.admin_id = '$admin_id'";
                
                
            
            
            switch($type)
            {
                case '0': //Unpaid
                    {
                        $query .= " AND b.is_tax_invoice = 1 AND b.is_paid = 0 AND b.is_archived = 0";
                        break;
                    }
                case '1': //Paid
                    {
                        $query .= " AND b.is_tax_invoice = 1 AND b.is_paid = 1 AND b.is_archived = 0";
                        break;
                    }
                case '3': //Bill Voucher
                    {
                        $query .= " AND b.is_tax_invoice = 0 AND b.is_archived = 0";
                        break;
                    }
                case '4': //Archived
                    {
                        $query .= " AND b.is_archived = 1";
                        break;
                    }
            }

            $query .= " ORDER by b.bill_date DESC";
            

            //$response = array('success' => "0",'error' => $query);
            //$this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $bill_id = $rlt['id'];
                    $is_tax_invoice = $rlt['is_tax_invoice'];
                    //get list of services billed
                    $services_billed = "";
                    $service_type_ids = $rlt['services_billed'];
                    $query =  "SELECT service_name from service_types WHERE id in ($service_type_ids)";
                    $sql_s = mysqli_query($this->db, $query);
                    while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                    {
                        $services_billed .= $rlt_s['service_name'].", ";
                    }
                    $services_billed = rtrim($services_billed, ", ");
                    $rlt['services_billed'] = $services_billed;

                    //get booking_id in case of Bill Vouchers
                    $booking_id = "NA";
                    if(!$is_tax_invoice)
                    {
                        $query =  "SELECT b.reference_no from invoice `i` INNER JOIN bookings `b` ON i.booking_id = b.id WHERE i.bill_id = '$bill_id'";
                        $sql_s = mysqli_query($this->db, $query);
                        while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                        {
                            $booking_id = $rlt_s['reference_no'];
                        }
                    }
                    $rlt['booking_id'] = $booking_id;
                    $rlt['type'] = $type;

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
                $response = array('success' => "0",'error' => 'No Result Found');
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

    private function getAllAdminBills() {
        
        $token_id = $this->_request['access_token'];
        $type = intval($this->_request['type']);
        $user = $this->_request['user'];

        $admin_id = 0;

        try {
            if ($user == 'Admin') 
            {
                $admin = $this->checkAdmin($token_id);
                $admin_id = $admin['admin_id'];
            } 
            elseif ($user == 'Taxivaxi') 
            {
                $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
            }

            $query = "SELECT b.id, b.billing_entity, b.basic_value, b.management_fee, b.total_tax `gst`, b.extras, b.bill_amount, 
            b.is_paid, b.created_at, b.bill_date, b.admin_id, b.bill_reference_no, b.is_tax_invoice, b.tax_invoice_id, 
            b.bill_data, b.bill_copy, b.billing_period, b.is_archived, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,
            a.corporate_name, be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,bp.payment_date,bp.payment_receipt
            FROM bills `b` 
            INNER JOIN admins `a` ON b.admin_id = a.id 
            INNER JOIN billing_entities `be` ON be.id = b.billing_entity_id 
            INNER JOIN bill_payments `bp` ON bp.bill_id = b.id 
            WHERE 1";

            if($admin_id)
                $query .= " AND b.admin_id = '$admin_id'";
            
            
            $query .= " ORDER by b.bill_date DESC";
            

            //$response = array('success' => "0",'error' => $query);
            //$this->response($this->json($response), 200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $bill_id = $rlt['id'];
                    $is_tax_invoice = $rlt['is_tax_invoice'];
                    //get list of services billed
                    $services_billed = "";
                    $service_type_ids = $rlt['services_billed'];
                    $query =  "SELECT service_name from service_types WHERE id in ($service_type_ids)";
                    $sql_s = mysqli_query($this->db, $query);
                    while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                    {
                        $services_billed .= $rlt_s['service_name'].", ";
                    }
                    $services_billed = rtrim($services_billed, ", ");
                    $rlt['services_billed'] = $services_billed;

                    //get booking_id in case of Bill Vouchers
                    $booking_id = "NA";
                    if(!$is_tax_invoice)
                    {
                        $query =  "SELECT b.reference_no from invoice `i` INNER JOIN bookings `b` ON i.booking_id = b.id WHERE i.bill_id = '$bill_id'";
                        $sql_s = mysqli_query($this->db, $query);
                        while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                        {
                            $booking_id = $rlt_s['reference_no'];
                        }
                    }
                    $rlt['booking_id'] = $booking_id;
                    $rlt['type'] = $type;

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
                $response = array('success' => "0",'error' => 'No Result Found');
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

    private function addPayment() 
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters        
        $bill_id = $this->_request['bill_id'];
        $payment_amount = $this->_request['payment_amount'];
        $tds_amount = $this->_request['tds_amount'];
        $total_amount = $this->_request['total_amount'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_reference_no = $this->_request['payment_reference_no'];
        $added_by = $admin_id;
        $last_modified_by = $admin_id;
        $payment_date = date('Y-m-d', strtotime($this->_request['payment_date']));
        $payment_receipt = $this->_request['payment_receipt'];

        

        try 
        {
            $query = "INSERT INTO bill_payments (bill_id, payment_amount, tds_amount, total_amount, payment_mode, 
            payment_reference_no, payment_date, payment_receipt, added_by, last_modified_by)
            VALUES ('$bill_id', '$payment_amount', '$tds_amount', '$total_amount', '$payment_mode', '$payment_reference_no', 
            '$payment_date', '$payment_receipt', '$added_by', '$last_modified_by')";

            //$response = array('success' => "0", 'error' => $query);
            //$this->response($this->json($response), 200);

            mysqli_query($this->db, $query);

            if (mysqli_error($this->db)) 
            {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
            else
            {
                mysqli_query($this->db, "UPDATE bills SET is_paid = 1 WHERE id = '$bill_id'");
            }

            $success = array('success' => "1", 'message' => "Payment Added Successully", 'error' => "");
            $this->response($this->json($success), 200);
        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function addBillOfflinePayment() 
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        

        // Request Parameters        
        $bill_id = $this->_request['bill_id'];
        $payment_amount = $this->_request['payment_amount'];
        $tds_amount = $this->_request['tds_amount'];
        $total_amount = $this->_request['total_amount'];
        $payment_mode = $this->_request['payment_mode'];
        $payment_reference_no = $this->_request['payment_reference_no'];
        $added_by = $admin_id;
        $last_modified_by = $admin_id;
        $payment_date = date('Y-m-d', strtotime($this->_request['payment_date']));
        $payment_receipt = $this->_request['payment_receipt'];
        
        if($payment_receipt){
            $payment_receipt = $payment_receipt;
        }else{
            $payment_receipt ='';
        }

        

        try 
        {
            
            $sql= mysqli_query($this->db, "SELECT 
                    be.entity_name as billing_entity_name,a.sms_sender_id,
                    be.billing_company_name,
                    be.contact_name as billing_entity_contact_name,
                    be.contact_email as billing_entity_contact_email,
                    be.contact_no as billing_entity_contact_no,
                    be.address_1 as billing_entity_adddress_1,
                    be.address_2 as billing_entity_adddress_2,
                    be.address_3 as billing_entity_adddress_3,
                    be.gst_id as billing_entity_gst,
                    be.billing_state_id as entity_state_id,
                    be.billing_state as billing_state_name,
                    tbe.gst_code,
                    tbe.billing_state,
                    a.*,
                    bills_offline.*,
                    tbe.address_1,
                    tbe.address_2,
                    tbe.address_3,
                    tbe.gst_id,
                    GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names
                FROM 
                    bills_offline 
                LEFT JOIN 
                    admins AS a ON bills_offline.admin_id = a.id
                LEFT JOIN 
                    taxivaxi_billing_entities AS tbe ON bills_offline.taxivaxi_billing_entity = tbe.id
                LEFT JOIN 
                    billing_entities AS be ON bills_offline.billing_entity_id = be.id
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, bills_offline.services_billed)
                WHERE 
                    bills_offline.id = ". $bill_id ."
                GROUP BY 
                be.entity_name, 
                tbe.gst_code, 
                tbe.billing_state, 
                bills_offline.id,
                tbe.address_1,
                tbe.address_2,
                tbe.address_3,
                tbe.gst_id");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            
            if (!$rlt) {
                $response = array('success' => "0", 'error' => "Bill not found.");
                $this->response($this->json($response), 200);
            }

            $company_id = (int) $rlt['admin_id'];
            $billing_entity_id = (int) $rlt['billing_entity_id'];
            $bill_created_at = !empty($rlt['created']) ? $rlt['created'] : $rlt['bill_date'];
            $bill_created_timestamp = strtotime($bill_created_at);
            $bill_financial_year = (int) date(
                'y',
                (int) date('n', $bill_created_timestamp) >= 4
                    ? $bill_created_timestamp
                    : strtotime('-1 year', $bill_created_timestamp)
            );
            $balance_amount = (float) $payment_amount + (float) $tds_amount;
            
            
            $payment_amount_received = $rlt['payment_amount_received'];
            $payment_tds = $rlt['payment_tds'];
            $payment_total_amount = $rlt['payment_total_amount'];
            
            $bill_amount = $rlt['bill_amount'];
            
            $tpayment_amount = $payment_amount + $payment_amount_received;
            
            $ttds_amount = $payment_tds + $tds_amount;
            
            $ttotal_amount = $tpayment_amount + $ttds_amount;
            
            if($ttotal_amount > $bill_amount){
                $response = array('success' => "0", 'error' => "The entered amount exceeds the original bill amount. Please verify and try again.");
                $this->response($this->json($response), 200);
            }
            
            if($rlt['status'] == 3){
                $query = "INSERT INTO bills_offline_payment_log (bill_offline_id, payment_date,payment_mode,payment_amount_received,payment_total_amount,payment_reference_no,payment_receipt,created_by,payment_tds)
                VALUES ('$bill_id', '$payment_date', '$payment_mode','$payment_amount', '$total_amount','$payment_reference_no', 
                '$payment_receipt', '$added_by','$tds_amount')";
            }else{
                $query = "INSERT INTO bills_offline_payment_log (bill_offline_id, payment_date,payment_mode,payment_amount_received,payment_tds,payment_total_amount,payment_reference_no,payment_receipt,created_by)
                VALUES ('$bill_id', '$payment_date', '$payment_mode','$payment_amount','$tds_amount', '$total_amount','$payment_reference_no', 
                '$payment_receipt', '$added_by')";
            }
            
            mysqli_query($this->db, $query);
            
            
            
            if($rlt['status'] == 3){
                mysqli_query($this->db, "update bills_offline set payment_date = '$payment_date',payment_mode ='$payment_mode',payment_amount_received = '$tpayment_amount',
                payment_reference_no = '$payment_reference_no',payment_receipt = '$payment_receipt',payment_modified_by = '$added_by',payment_modified_at = now(),payment_tds = '$ttds_amount'
                where id = '$bill_id'");
            }else{
                mysqli_query($this->db, "update bills_offline set payment_date = '$payment_date',payment_mode ='$payment_mode',payment_amount_received = '$tpayment_amount',
                payment_tds = '$ttds_amount',payment_reference_no = '$payment_reference_no',payment_receipt = '$payment_receipt',payment_modified_by = '$added_by',payment_modified_at = now()
                where id = '$bill_id'");
            }
            
            $bill_reference_no = $rlt['bill_reference_no'];
            $billing_period = $rlt['billing_period'];
            $sms_sender_id = $rlt['sms_sender_id'];
            $billing_entity_name = $rlt['billing_entity_name'];
            $tax_invoice_id = $rlt['tax_invoice_id'];
            $bill_date = $rlt['bill_date'];
            $admin_name = $rlt['contact_name'];
            
            $bill_date = date("d F Y", strtotime($bill_date)); 
            $payment_date = date("d F Y", strtotime($payment_date));
            
            $service_names = $rlt['service_names'];
            
            // $email_ids = $rlt['client_email_ids'];
            
            $email_ids = "manoj.jetley@cotrav.co,accounts@cotrav.co,himanshi.rehani@cotrav.co";
            
            $email_ids = "pratiksha.choudhary@cotrav.co";
            
            $email_ids = explode(",", $email_ids);
            list($start_date, $end_date) = explode(" - ", $billing_period);

            $start = new DateTime($start_date);
            $end = new DateTime($end_date);
                    
            $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
            $end_formatted = $end->format('d M Y'); 

            $bill_period= $start_formatted . " to " . $end_formatted;
            
            if($bill_amount == $ttotal_amount || $ttotal_amount > $bill_amount || $ttotal_amount >= ($bill_amount - 10)){
                
                
                mysqli_query($this->db, "UPDATE bills_offline SET payment_status = 1,status=4,payment_diff =0 WHERE id = '$bill_id'");  
                
                    $mail_subject = "Acknowledgment of Payment Received | " . $bill_reference_no . " | "  . $bill_period;
                    $cc ="himanshi.rehani@cotrav.co,accounts@cotrav.co";
                    // foreach($email_ids as $email_id){
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We would like to confirm that payment for Invoice #$tax_invoice_id has been successfully received with the following details: </p>
                                
                                <ul>
                                    <li>Billing ID: $bill_reference_no</li>
                                    <li>Bill Date:$bill_date</li>
                                    <li>Billing Amount :$bill_amount</li>
                                    <li>Payment Received Date :$payment_date</li>
                                    <li>Amount Received :$tpayment_amount</li>
                                    <li>TDS Amount :$ttds_amount</li>
                                    
                                </ul>
                                
                                <p>We thank you for your support and continued cooperation.</p>
                                
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Thank you for your prompt attention. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                        
                             $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"","");
                            
                        }else if($sms_sender_id == '5'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>We would like to confirm that payment for Invoice #$tax_invoice_id has been successfully received with the following details: </p>
                                
                                <ul>
                                    <li>Billing ID: $bill_reference_no</li>
                                    <li>Bill Date:$bill_date</li>
                                    <li>Billing Amount :$bill_amount</li>
                                    <li>Payment Received Date :$payment_date</li>
                                    <li>Amount Received :$tpayment_amount</li>
                                    <li>TDS Amount :$ttds_amount</li>
                                    
                                </ul>
                                
                                <p>We thank you for your support and continued cooperation.</p>
                                
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                
                                <p>Thank you for your prompt attention. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";
                        
                             $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"","");
                        }
                        
                    // }
                    
                    $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE id='$bill_id' and is_deleted = 0 ");
                    $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    $train_booking_ids  = !empty($rlt['train_booking_ids']) ? explode(',', $rlt['train_booking_ids']) : [];
                    $bus_booking_ids    = !empty($rlt['bus_booking_ids']) ? explode(',', $rlt['bus_booking_ids']) : [];
                    $taxi_booking_ids   = !empty($rlt['taxi_booking_ids']) ? explode(',', $rlt['taxi_booking_ids']) : [];
                    $hotel_booking_ids  = !empty($rlt['hotel_booking_ids']) ? explode(',', $rlt['hotel_booking_ids']) : [];
                    $flight_booking_ids = !empty($rlt['flight_booking_ids']) ? explode(',', $rlt['flight_booking_ids']) : [];
                    
                    $tables = [
                        'invoice'        => $taxi_booking_ids,
                        'bus_invoice'    => $bus_booking_ids,
                        'train_invoice'  => $train_booking_ids,
                        'hotel_invoice'  => $hotel_booking_ids,
                        'flight_invoice' => $flight_booking_ids
                    ];
                    
                    foreach ($tables as $table => $bookingIds) {
                        foreach ($bookingIds as $booking_id) {
                            mysqli_query(
                                $this->db,
                                "UPDATE $table SET status='5' WHERE booking_id='$booking_id'"
                            );
                        }
                    }
            }else{
                $diff = $bill_amount - $ttotal_amount;
                mysqli_query($this->db, "UPDATE bills_offline SET payment_status = 2,payment_diff = '$diff',status=3 WHERE id = '$bill_id'");  
                
                    // $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE id='$bill_id'");
                    // $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    
                    // $train_booking_ids  = !empty($rlt['train_booking_ids']) ? explode(',', $rlt['train_booking_ids']) : [];
                    // $bus_booking_ids    = !empty($rlt['bus_booking_ids']) ? explode(',', $rlt['bus_booking_ids']) : [];
                    // $taxi_booking_ids   = !empty($rlt['taxi_booking_ids']) ? explode(',', $rlt['taxi_booking_ids']) : [];
                    // $hotel_booking_ids  = !empty($rlt['hotel_booking_ids']) ? explode(',', $rlt['hotel_booking_ids']) : [];
                    // $flight_booking_ids = !empty($rlt['flight_booking_ids']) ? explode(',', $rlt['flight_booking_ids']) : [];
                    
                    // $tables = [
                    //     'invoice'        => $taxi_booking_ids,
                    //     'bus_invoice'    => $bus_booking_ids,
                    //     'train_invoice'  => $train_booking_ids,
                    //     'hotel_invoice'  => $hotel_booking_ids,
                    //     'flight_invoice' => $flight_booking_ids
                    // ];
                    
                    // foreach ($tables as $table => $bookingIds) {
                    //     foreach ($bookingIds as $booking_id) {
                    //         mysqli_query(
                    //             $this->db,
                    //             "UPDATE $table SET status='13' WHERE booking_id='$booking_id'"
                    //         );
                    //     }
                    // }
            }

            /*
             * Rebuild the complete client/entity/FY running balance after the
             * payment is accepted. Updating only the current bill (or every
             * ledger belonging to the client) leaves later bills and entities
             * with an incorrect opening/closing balance.
             */
            mysqli_query($this->db, "INSERT INTO bills_offline_balance_logs
                (bill_offline_id, admin_id, action_by, balance, created_by)
                VALUES ('$bill_id', '$company_id', 'payment', '$balance_amount', '$admin_id')");

            $this->reconcileAllOpeningBalanceLedgers(
                $company_id,
                $billing_entity_id,
                $bill_financial_year
            );
            

            if (mysqli_error($this->db)) 
            {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
            

            $success = array('success' => "1", 'message' => "Payment Added Successully", 'error' => "");
            $this->response($this->json($success), 200);
        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    public function viewBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        //$admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "SELECT b.*, a.billing_name, a.billing_address_line1, a.billing_address_line2, 
        a.billing_address_line3, a.corporate_code FROM bills `b` left join admins `a` on b.admin_id=a.id WHERE b.id='$bill_id'");
        $result = array();

        if(mysqli_num_rows($sql) > 0)
        {
            $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        }
    
        $result_s = array('access_token' => $token_id,'Bill' => $result);
        $success = array('success' => "1","error" => "","response" => $result_s);
        $this->response($this->json($success), 200);
    }

    private function editNewBill() 
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $bill_id = $this->_request['bill_id'];

        $taxivaxi_billing_entity = $this->_request['taxivaxi_billing_entity'];
        $company_id = $this->_request['company_id'];
        $billing_entity = $this->_request['billing_entity'];
        $billing_period = $this->_request['billing_period'];
        $edit_comment = $this->_request['edit_comment'];
        $services_billed_array = $this->_request['services_billed'];
        $services_billed = '';
        foreach($services_billed_array as $service_id)
        {
            $services_billed .= $service_id.",";
        }
        $services_billed = rtrim($services_billed,",");

        $bill_no = $this->_request['bill_no'];
        $bill_date = date('Y-m-d H:i', strtotime($this->_request['bill_date']));

        $reimbursement_amount = $this->_request['reimbursement_amount'];
        $basic_value = $this->_request['basic_value'];
        $management_fee = 0;
        if ($this->_request['management_fee'])
            $management_fee = $this->_request['management_fee'];
        $total_tax = $this->_request['total_tax'];
        $bill_amount = $this->_request['bill_amount'];
        
        $bill_data = $this->_request['bill_data'];
        $bill_copy = $this->_request['bill_copy'];

        
        try 
        {
            $query = "UPDATE bills SET taxivaxi_billing_entity ='$taxivaxi_billing_entity',admin_id = '$company_id',billing_entity_id ='$billing_entity',
            billing_period = '$billing_period',services_billed = '$services_billed',bill_reference_no = '$bill_no',bill_date = '$bill_date',
            reimbursement_amount = '$reimbursement_amount',basic_value = '$basic_value',management_fee = '$management_fee',total_tax = '$total_tax',
            bill_amount = '$bill_amount',bill_data = '$bill_data',bill_copy = '$bill_copy',edit_comment = '$edit_comment'
            WHERE id = '$bill_id'";


            mysqli_query($this->db, $query);
            
            if (!mysqli_error($this->db)) {
                $sql = mysqli_query($this->db,"
                SELECT 
                    be.entity_name as billing_entity_name,
                    be.contact_name as billing_entity_contact_name,
                    be.contact_email as billing_entity_contact_email,
                    be.contact_no as billing_entity_contact_no,
                    be.address_1 as billing_entity_adddress_1,
                    be.address_2 as billing_entity_adddress_2,
                    be.address_3 as billing_entity_adddress_3,
                    be.gst_id as billing_entity_gst,
                    tbe.gst_code,
                    tbe.billing_state,
                    a.*,
                    bills.*,
                    tbe.address_1,
                    tbe.address_2,
                    tbe.address_3,
                    tbe.gst_id,
                    GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names
                FROM 
                    bills 
                LEFT JOIN 
                    admins AS a ON bills.admin_id = a.id
                LEFT JOIN 
                    taxivaxi_billing_entities AS tbe ON bills.taxivaxi_billing_entity = tbe.id
                LEFT JOIN 
                    billing_entities AS be ON bills.billing_entity_id = be.id
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, bills.services_billed)
                WHERE 
                    bills.id = ". $bill_id ."
                GROUP BY 
                be.entity_name, 
                tbe.gst_code, 
                tbe.billing_state, 
                bills.id,
                tbe.address_1,
                tbe.address_2,
                tbe.address_3,
                tbe.gst_id
                ");
               
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $rlt['head'] = 'TAX INVOICE';
                $rlt['basehead'] = 'Bill';
                $rlt['billno'] = 'Period';
                $rlt['reimbursement'] = 'Reimbursement Amount';
                $rlt['name'] = 'bill_voucher_'.$rlt['id'];
                $rlt['foldername'] = 'bill_vouchers';
                $html = $this->createNewBillHTML($rlt);
                $bill_ref_no = $rlt['bill_reference_no'];
                $pdf_path = $this->createNewBillPDFVoucher($rlt,$html);

                mysqli_query($this->db, "UPDATE bills SET bill_voucher = '$pdf_path' WHERE id = '$bill_id'");

                $success = array('success' => "1", 'message' => "Bill $bill_no Added Succuessfully", 'error' => "");
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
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
    }
    
    public function viewOfflineBills() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        //$admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "SELECT b.*,be.entity_name,be.billing_state_id, a.billing_name, a.billing_address_line1, a.billing_address_line2, 
        a.billing_address_line3, a.corporate_code FROM bills_offline `b` left join admins `a` on b.admin_id=a.id left join billing_entities `be` on be.id=b.billing_entity_id WHERE b.id='$bill_id' and b.is_deleted = 0 ");
        $result = array();

        if(mysqli_num_rows($sql) > 0)
        {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $result[] = $rlt;
            $sqlservice = mysqli_query($this->db, "SELECT b.* FROM bills_offline_services `b` WHERE bill_offline_id='$bill_id' AND is_deleted = 0");
            $services = array();
            while($service = mysqli_fetch_array($sqlservice, MYSQLI_ASSOC)){
                 $services[] = $service;
            }
            $result['Services'] = $services;
            
        }
    
        $result_s = array('access_token' => $token_id,'Bill' => $result);
        $success = array('success' => "1","error" => "","response" => $result_s);
        $this->response($this->json($success), 200);
    }
    
    public function getallpaymentDetails() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['bill_id'];
        //$admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "SELECT b.*,a.username as payment_added_name FROM bills_offline_payment_log b left join taxivaxi_admins `a` on b.created_by=a.id WHERE b.bill_offline_id='$bill_id'");
        $result = array();

        if(mysqli_num_rows($sql) > 0)
        {
            while($service = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
                 $result[] = $service;
            }
        }
    
        $result_s = array('access_token' => $token_id,'Bill' => $result);
        $success = array('success' => "1","error" => "","response" => $result_s);
        $this->response($this->json($success), 200);
    }
    
    private function getdownloadOfflineBillDetail ()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $type = $this->_request['bill_type'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $client = $this->_request['client'];
        
        $filter_by = $this->_request['filter_by'];
        
        
        $query = "SELECT b.payment_tds,b.payment_receipt as main_receipt,b.id,b.tax_invoice_id,b.payment_diff,b.payment_total_amount,b.approve_email,b.payable_amount,b.payment_amount_received,b.payment_status, b.basic_value, b.management_fees,b.reimbursement_amount, b.total_tax `gst`, b.extras, b.bill_amount, b.status, b.created,b.modified, b.bill_date, b.admin_id,
                b.bill_reference_no, b.bill_data, b.bill_copy, b.billing_period, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,b.created_by,b.modified_by,created_taxivaxi.username as created_name,modified_taxivaxi.username as modified_name, a.corporate_name,
                be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,b.bill_date,b.approve_time as client_verified_at,b.approver_id,client_verified.contact_name as client_verified_by,b.verified_at as taxivaxi_verified_at,b.verified_by,taxivaxi_verified.username as taxivaxi_verified_by,
                b.bill_generated_at,b.bill_generated_by,bill_generated.username as bill_generated_name,b.payment_modified_at,b.payment_modified_by,payment_added.username as payment_added_name,b.payment_date,
                GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names,b.closing_balance,b.opening_balance
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN bill_offline_admin_opening_balance `boaob` ON boaob.admin_id = a.id
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id 
                LEFT JOIN taxivaxi_admins `created_taxivaxi` ON created_taxivaxi.id = b.created_by
                LEFT JOIN taxivaxi_admins `modified_taxivaxi` ON modified_taxivaxi.id = b.modified_by
                LEFT JOIN admins `client_verified` ON client_verified.id = b.approver_id
                LEFT JOIN taxivaxi_admins `taxivaxi_verified` ON taxivaxi_verified.id = b.verified_by
                LEFT JOIN taxivaxi_admins `bill_generated` ON bill_generated.id = b.bill_generated_by
                LEFT JOIN taxivaxi_admins `payment_added` ON payment_added.id = b.payment_modified_by
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, b.services_billed)
                    where 1 and b.is_deleted = 0 ";
                
        if($type)
            $query .= " and b.status = '$type'";
        
        if($client){
            if($client != "all")
                $query .= " and b.admin_id = '$client'";
        }
            
        
        if($filter_by === 'booking'){
            if($from_date && $to_date)
                $query .= " AND b.created BETWEEN '$from_date' AND '$to_date'";
        }else if($filter_by === 'service'){
            if($from_date && $to_date)
                $query .= " AND STR_TO_DATE(SUBSTRING_INDEX(b.billing_period, ' - ', 1), '%Y-%m-%d') <= '$to_date' 
                    AND STR_TO_DATE(SUBSTRING_INDEX(b.billing_period, ' - ', -1), '%Y-%m-%d') >= '$from_date'";
        }else if($filter_by === 'bill'){
            if($from_date && $to_date)
                $query .= " AND b.bill_date BETWEEN '$from_date' AND '$to_date'";
        }else{
            if($from_date && $to_date)
                $query .= " AND b.payment_date BETWEEN '$from_date' AND '$to_date'";
        }
            
        $query.=" GROUP BY 
        b.id" ;
        $sql = mysqli_query($this->db, $query);
        
        try {
            $result = array();
            
            
            $querytotal = "SELECT sum(b.bill_amount) as total_bill_amount ,a.corporate_name,be.entity_name,boaob.opening_balance,sum(b.payment_amount_received) as amount_received,
                sum(b.payment_tds) as tds,b.admin_id,b.created,b.billing_period,b.bill_date,b.payment_date,
                COUNT(CASE WHEN b.payment_status != 1 THEN 1 END) AS entries_pending_billing,
                SUM(CASE WHEN b.payment_status != 1 THEN b.bill_amount END) AS amount_pending_billing,
                SUM(CASE WHEN b.payment_status != 1 THEN b.payment_amount_received END) AS amount_pending_received,
                SUM(CASE WHEN b.payment_status != 1 THEN b.payment_tds END) AS amount_pending_tds
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN bill_offline_admin_opening_balance `boaob` ON boaob.admin_id = a.id
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id where 1 and b.is_deleted = 0 ";
                
               if($type)
                    $querytotal .= " and b.status = '$type'";
                
                if($client){
                    if($client != 'all')
                        $querytotal .= " and b.admin_id = '$client'";
                }
                    
                
                if($filter_by === 'booking'){
                    if($from_date && $to_date)
                        $querytotal .= " AND b.created BETWEEN '$from_date' AND '$to_date'";
                }else if($filter_by === 'service'){
                    if($from_date && $to_date)
                        $querytotal .= " AND STR_TO_DATE(SUBSTRING_INDEX(b.billing_period, ' - ', 1), '%Y-%m-%d') <= '$to_date' 
                            AND STR_TO_DATE(SUBSTRING_INDEX(b.billing_period, ' - ', -1), '%Y-%m-%d') >= '$from_date'";
                }else if($filter_by === 'bill'){
                    if($from_date && $to_date)
                        $querytotal .= " AND b.bill_date BETWEEN '$from_date' AND '$to_date'";
                }else{
                    if($from_date && $to_date)
                        $querytotal .= " AND b.payment_date BETWEEN '$from_date' AND '$to_date'";
                }
                    
               
                $sqltotal = mysqli_query($this->db, $querytotal);
                
                $rlttotal = mysqli_fetch_array($sqltotal, MYSQLI_ASSOC);
            $date = date('d F Y');
                
            $summaryData = [
                ["Summary Title" => "Name of the Client", "Value" => $rlttotal['corporate_name']],
                ["Summary Title" => "Ledger Date", "Value" => $date],
                ["Summary Title" => "Opening Balance", "Value" => $rlttotal['opening_balance']],
                ["Summary Title" => "Total Billing Done", "Value" => $rlttotal['total_bill_amount']],
                ["Summary Title" => "Total Payment Received", "Value" => $rlttotal['amount_received'] + $rlttotal['tds']],
                ["Summary Title" => "Amount Outstanding", "Value" => $rlttotal['total_bill_amount'] - ($rlttotal['amount_received'] + $rlttotal['tds']) ],
                ["Summary Title" => "", "Value" => ""],  // Blank line
                ["Summary Title" => "Entries Pending Billing", "Value" => $rlttotal['entries_pending_billing']],
                ["Summary Title" => "Amount Pending Billing", "Value" => $rlttotal['amount_pending_billing']],
                ["Summary Title" => "Amount Received against Pending Billing", "Value" => $rlttotal['amount_pending_received'] + $rlttotal['amount_pending_tds']],
                ["Summary Title" => "Net Receivable for Pending Billing", "Value" => $rlttotal['amount_pending_billing'] - ($rlttotal['amount_pending_received'] + $rlttotal['amount_pending_tds']) ],
                ["Summary Title" => "", "Value" => ""]   // Another blank line
            ];
            
            
             foreach ($summaryData as $data) {
                $result[] = [
                    '', '', '', '',  // Columns A to D are empty
                    'Summary Title' => $data['Summary Title'], // Column E
                    'Value' => $data['Value']  // Column F
                ];
            }

    
            $sr_no = 1;
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt2 = array();
                $period = $rlt['billing_period'];

                // Split the period into start and end dates
                $dates = explode(' - ', $period);
                
                // Format both start and end dates
                $start_date = date('d F Y', strtotime($dates[0])); // Convert "2025-04-02" to "02 April 2025"
                $end_date = date('d F Y', strtotime($dates[1]));
                
                $payment_status = "Unpaid";
                if($rlt['payment_status'] == '1'){
                    $payment_status = "Paid";
                }else if($rlt['payment_status'] == '2'){
                    $payment_status = "Partial";
                }

                $booking_id = $rlt['id'];
                $rlt2['SR No.'] = $sr_no;
                $rlt2['Bill Reference No.'] = $rlt['bill_reference_no'];
                $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_id'];
                $rlt2['Company Name'] = $rlt['corporate_name'];
                $rlt2['Billing Entity'] = $rlt['entity_name'];
                
                if($rlt['billing_period']){
                    $rlt2['Service Period'] = $start_date . ' - ' . $end_date;
                }else{
                    $rlt2['Service Period'] = 'NA';
                }
                
                
                if($rlt['bill_generated_by']){
                    $rlt2['Billing Status'] = 'Billed';
                    $rlt2['Bill Date'] = date('d F Y', strtotime($rlt['bill_date']));
                }else{
                    $rlt2['Billing Status'] = 'Billing Pending';
                    $rlt2['Bill Date'] = 'Billing Pending';
                }
                
                
                $rlt2['Services'] = $rlt['service_names'];
                $rlt2['Reimbursement Amount'] = $rlt['reimbursement_amount'];
                $rlt2['Taxable Amount'] = $rlt['basic_value'];
                $rlt2['GST'] = $rlt['total_tax'];
                $rlt2['Total Amount'] = $rlt['bill_amount'];
                $rlt2['Payment Status'] = $payment_status;
                
                if($rlt['modified_by']){
                    $rlt2['Payment Date'] = date('d F Y', strtotime($rlt['payment_date']));
                }else{
                    $rlt2['Payment Date'] = 'NA';
                }
                
                
                
                $rlt2['Amount received in Bank'] = $rlt['payment_amount_received'];
                $rlt2['TDS'] = $rlt['payment_tds'];
                $rlt2['Total Amount Received'] = $rlt['payment_amount_received'] + $rlt['payment_tds'];
                $rlt2[''] = '';
                
                $rlt2['Opening Ledger Balance'] = $rlt['opening_balance'];
                $rlt2['Amount Billed'] = $rlt['bill_amount'];
                $rlt2['Amount Received'] = $rlt['payment_amount_received'] + $rlt['payment_tds'];
                $rlt2['Closing Ledger Balance'] = $rlt['closing_balance'];
                $rlt2[''] = '';
                $rlt2[''] = '';
                
                $rlt2['Entry Created By'] = $rlt['created_name'];
                $rlt2['Created Date'] = date('d F Y', strtotime($rlt['created']));
                $rlt2['Modified By'] = $rlt['modified_name'];
                if($rlt['modified_by']){
                    $rlt2['Modified Date'] = date('d F Y', strtotime($rlt['modified']));
                }else{
                    $rlt2['Modified Date'] ='NA';
                }
                
                $rlt2['Bill Generated By'] = $rlt['bill_generated_name'];
                
                if($rlt['bill_generated_by']){
                    $rlt2['Bill Generated Date'] = date('d F Y', strtotime($rlt['bill_generated_at']));
                }else{
                    $rlt2['Bill Generated Date'] = 'NA';
                }
                
                
                $sr_no++;

                $result[] = $rlt2;
            }
            
            

            if (count($result) > 0) {
                $response = array('success' => "1", 'Bookings' => $result);
                $this->response($this->json($response), 200);
                
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getdownloadbillingAnaltic ()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $date = $this->_request['analytic_download_date'];
        $client = $this->_request['admin_id'];
        $filter_by = $this->_request['filter_by'];
        
        
        $query = "SELECT b.payment_tds,b.payment_receipt as main_receipt,b.id,b.tax_invoice_id,b.payment_diff,b.payment_total_amount,b.approve_email,b.payable_amount,b.payment_amount_received,b.payment_status, b.basic_value, b.management_fees,b.reimbursement_amount, b.total_tax `gst`, b.extras, b.bill_amount, b.status, b.created,b.modified, b.bill_date, b.admin_id,
                b.bill_reference_no, b.bill_data, b.bill_copy, b.billing_period, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,b.created_by,b.modified_by,created_taxivaxi.username as created_name,modified_taxivaxi.username as modified_name, a.corporate_name,
                be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,b.bill_date,b.approve_time as client_verified_at,b.approver_id,client_verified.contact_name as client_verified_by,b.verified_at as taxivaxi_verified_at,b.verified_by,taxivaxi_verified.username as taxivaxi_verified_by,
                b.bill_generated_at,b.bill_generated_by,bill_generated.username as bill_generated_name,b.payment_modified_at,b.payment_modified_by,payment_added.username as payment_added_name,b.payment_date,
                GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names,b.closing_balance,b.opening_balance
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN bill_offline_admin_opening_balance `boaob` ON boaob.admin_id = a.id
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id 
                LEFT JOIN taxivaxi_admins `created_taxivaxi` ON created_taxivaxi.id = b.created_by
                LEFT JOIN taxivaxi_admins `modified_taxivaxi` ON modified_taxivaxi.id = b.modified_by
                LEFT JOIN admins `client_verified` ON client_verified.id = b.approver_id
                LEFT JOIN taxivaxi_admins `taxivaxi_verified` ON taxivaxi_verified.id = b.verified_by
                LEFT JOIN taxivaxi_admins `bill_generated` ON bill_generated.id = b.bill_generated_by
                LEFT JOIN taxivaxi_admins `payment_added` ON payment_added.id = b.payment_modified_by
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, b.services_billed) WHERE 1 ";
                
        
            
        if($filter_by == '1'){
            if($date){
                list($from_date, $to_date) = explode(' - ', $date);
                $query .= " and b.created BETWEEN '$from_date' AND '$to_date'";
            }
        }else if($filter_by == '2'){
            if($date){
                list($from_date, $to_date) = explode(' - ', $date);
                $query .= " and b.bill_date BETWEEN '$from_date' AND '$to_date'";
            }
        }
        
        
        if($client != 'all'){
            $query .= " and b.admin_id = '$client'";
        }
        
        
            
        $query.=" and b.is_deleted = 0 GROUP BY 
        a.id" ;
        $sql = mysqli_query($this->db, $query);
        
        try {
            $result = array();
            
            
            $querytotal = "SELECT sum(b.bill_amount) as total_bill_amount ,a.corporate_name,be.entity_name,boaob.opening_balance,sum(b.payment_amount_received) as amount_received,
                sum(b.payment_tds) as tds,b.admin_id,b.created,b.billing_period,b.bill_date,b.payment_date,
                COUNT(CASE WHEN b.payment_status != 1 THEN 1 END) AS entries_pending_billing,
                SUM(CASE WHEN b.payment_status != 1 THEN b.bill_amount END) AS amount_pending_billing,
                SUM(CASE WHEN b.payment_status != 1 THEN b.payment_amount_received END) AS amount_pending_received,
                SUM(CASE WHEN b.payment_status != 1 THEN b.payment_tds END) AS amount_pending_tds
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN bill_offline_admin_opening_balance `boaob` ON boaob.admin_id = a.id
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id where 1 and b.is_deleted =0  ";
                
           
                
                if($filter_by == '1'){
                    if($date){
                        list($from_date, $to_date) = explode(' - ', $date);
                        $query .= " and b.created BETWEEN '$from_date' AND '$to_date'";
                    }
                }else if($filter_by == '2'){
                    if($date){
                        list($from_date, $to_date) = explode(' - ', $date);
                        $query .= " and b.bill_date BETWEEN '$from_date' AND '$to_date'";
                    }
                }
                
                
                if($client != 'all'){
                    $query .= " and b.admin_id = '$client'";
                }
                    
               
                $sqltotal = mysqli_query($this->db, $querytotal);
                
                $rlttotal = mysqli_fetch_array($sqltotal, MYSQLI_ASSOC);
            $date = date('d F Y');
                
            $summaryData = [
                ["Summary Title" => "Name of the Client", "Value" => $rlttotal['corporate_name']],
                ["Summary Title" => "Ledger Date", "Value" => $date],
                ["Summary Title" => "Opening Balance", "Value" => $rlttotal['opening_balance']],
                ["Summary Title" => "Total Billing Done", "Value" => $rlttotal['total_bill_amount']],
                ["Summary Title" => "Total Payment Received", "Value" => $rlttotal['amount_received'] + $rlttotal['tds']],
                ["Summary Title" => "Amount Outstanding", "Value" => $rlttotal['total_bill_amount'] - ($rlttotal['amount_received'] + $rlttotal['tds']) ],
                ["Summary Title" => "", "Value" => ""],  // Blank line
                ["Summary Title" => "Entries Pending Billing", "Value" => $rlttotal['entries_pending_billing']],
                ["Summary Title" => "Amount Pending Billing", "Value" => $rlttotal['amount_pending_billing']],
                ["Summary Title" => "Amount Received against Pending Billing", "Value" => $rlttotal['amount_pending_received'] + $rlttotal['amount_pending_tds']],
                ["Summary Title" => "Net Receivable for Pending Billing", "Value" => $rlttotal['amount_pending_billing'] - ($rlttotal['amount_pending_received'] + $rlttotal['amount_pending_tds']) ],
                ["Summary Title" => "", "Value" => ""]   // Another blank line
            ];
            
            
             foreach ($summaryData as $data) {
                $result[] = [
                    '', '', '', '',  // Columns A to D are empty
                    'Summary Title' => $data['Summary Title'], // Column E
                    'Value' => $data['Value']  // Column F
                ];
            }

    
            $sr_no = 1;
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt2 = array();
                $period = $rlt['billing_period'];

                // Split the period into start and end dates
                $dates = explode(' - ', $period);
                
                // Format both start and end dates
                $start_date = date('d F Y', strtotime($dates[0])); // Convert "2025-04-02" to "02 April 2025"
                $end_date = date('d F Y', strtotime($dates[1]));
                
                $payment_status = "Unpaid";
                if($rlt['payment_status'] == '1'){
                    $payment_status = "Paid";
                }else if($rlt['payment_status'] == '2'){
                    $payment_status = "Partial";
                }

                $booking_id = $rlt['id'];
                $rlt2['SR No.'] = $sr_no;
                $rlt2['Bill Reference No.'] = $rlt['bill_reference_no'];
                $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_id'];
                $rlt2['Company Name'] = $rlt['corporate_name'];
                $rlt2['Billing Entity'] = $rlt['entity_name'];
                
                if($rlt['billing_period']){
                    $rlt2['Service Period'] = $start_date . ' - ' . $end_date;
                }else{
                    $rlt2['Service Period'] = 'NA';
                }
                
                
                if($rlt['bill_generated_by']){
                    $rlt2['Billing Status'] = 'Billed';
                    $rlt2['Bill Date'] = date('d F Y', strtotime($rlt['bill_date']));
                }else{
                    $rlt2['Billing Status'] = 'Billing Pending';
                    $rlt2['Bill Date'] = 'Billing Pending';
                }
                
                
                $rlt2['Services'] = $rlt['service_names'];
                $rlt2['Reimbursement Amount'] = $rlt['reimbursement_amount'];
                $rlt2['Taxable Amount'] = $rlt['basic_value'];
                $rlt2['GST'] = $rlt['total_tax'];
                $rlt2['Total Amount'] = $rlt['bill_amount'];
                $rlt2['Payment Status'] = $payment_status;
                
                if($rlt['modified_by']){
                    $rlt2['Payment Date'] = date('d F Y', strtotime($rlt['payment_date']));
                }else{
                    $rlt2['Payment Date'] = 'NA';
                }
                
                
                
                $rlt2['Amount received in Bank'] = $rlt['payment_amount_received'];
                $rlt2['TDS'] = $rlt['payment_tds'];
                $rlt2['Total Amount Received'] = $rlt['payment_amount_received'] + $rlt['payment_tds'];
                $rlt2[''] = '';
                
                $rlt2['Opening Ledger Balance'] = $rlt['opening_balance'];
                $rlt2['Amount Billed'] = $rlt['bill_amount'];
                $rlt2['Amount Received'] = $rlt['payment_amount_received'] + $rlt['payment_tds'];
                $rlt2['Closing Ledger Balance'] = $rlt['closing_balance'];
                $rlt2[''] = '';
                $rlt2[''] = '';
                
                $rlt2['Entry Created By'] = $rlt['created_name'];
                $rlt2['Created Date'] = date('d F Y', strtotime($rlt['created']));
                $rlt2['Modified By'] = $rlt['modified_name'];
                if($rlt['modified_by']){
                    $rlt2['Modified Date'] = date('d F Y', strtotime($rlt['modified']));
                }else{
                    $rlt2['Modified Date'] ='NA';
                }
                
                $rlt2['Bill Generated By'] = $rlt['bill_generated_name'];
                
                if($rlt['bill_generated_by']){
                    $rlt2['Bill Generated Date'] = date('d F Y', strtotime($rlt['bill_generated_at']));
                }else{
                    $rlt2['Bill Generated Date'] = 'NA';
                }
                
                
                $sr_no++;

                $result[] = $rlt2;
            }
            
            

            if (count($result) > 0) {
                $response = array('success' => "1", 'Bookings' => $result);
                $this->response($this->json($response), 200);
                
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    public function billDashboard() {
        $token_id = $this->_request['access_token'];
        
        $month = $this->_request['month'];
        $search_admin_id = $this->_request['search_admin_id'];
        

        $query= "SELECT a.corporate_name,b.created, COUNT(b.id) AS total_bill_count,rm.contact_no `rm_contact`,rm.username `rm_name`,
            COUNT(CASE WHEN b.status = 0 THEN 1 END) AS status_0_count,
            COUNT(CASE WHEN b.status = 1 THEN 1 END) AS status_1_count,
            COUNT(CASE WHEN b.status = 2 THEN 1 END) AS status_2_count,
            COUNT(CASE WHEN b.status = 3 THEN 1 END) AS status_3_count,
            COUNT(CASE WHEN b.status = 4 THEN 1 END) AS status_4_count,
            SUM(CASE WHEN b.status = 0 THEN b.bill_amount ELSE 0 END) AS status_0_bill_amount_sum,
            SUM(CASE WHEN b.status = 1 THEN b.bill_amount ELSE 0 END) AS status_1_bill_amount_sum,
            SUM(CASE WHEN b.status = 2 THEN b.bill_amount ELSE 0 END) AS status_2_bill_amount_sum,
            SUM(CASE WHEN b.status = 3 THEN b.bill_amount ELSE 0 END) AS status_3_bill_amount_sum,
            SUM(CASE WHEN b.status = 4 THEN b.bill_amount ELSE 0 END) AS status_4_bill_amount_sum,
            SUM(b.bill_amount) AS total_bill_amount_sum
            FROM admins a
            LEFT JOIN taxivaxi_admins `rm` ON a.default_rm_id=rm.id
            LEFT JOIN bills_offline b ON b.admin_id = a.id";
        
        if($search_admin_id){
            if($search_admin_id != 'all'){
                $query .= " WHERE b.admin_id = '$search_admin_id'";
            }
        }
        
        if($month){
            if($month != 'all'){
                if($month == 'last_year'){
                    $lastYear = date('Y') - 1;  
                    $query .= " AND YEAR(b.created) = '$lastYear'";
                }else{
                    $selectedMonthYear = DateTime::createFromFormat('F Y', $month);
                    $monthNumber = $selectedMonthYear->format('m');
                    $year = $selectedMonthYear->format('Y');
        
                    $query .= " AND MONTH(b.created) = '$monthNumber' AND YEAR(b.created) = '$year'";
                }
                
            }
        }
        
            
        
        $query .= " GROUP BY a.corporate_name";
        
        
            
        $sql = mysqli_query($this->db,$query);
        $result = array();

        if(mysqli_num_rows($sql) > 0)
        {
            while($service = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
                 $result[] = $service;
            }
        }
        
        
        $query1 = "SELECT COUNT(b.id) AS total_bill_count,
            COUNT(CASE WHEN b.status = 0 THEN 1 END) AS status_0,
            COUNT(CASE WHEN b.status = 1 THEN 1 END) AS status_1,
            COUNT(CASE WHEN b.status = 2 THEN 1 END) AS status_2,
            COUNT(CASE WHEN b.status = 3 THEN 1 END) AS status_3,
            COUNT(CASE WHEN b.status = 4 THEN 1 END) AS status_4,
            COUNT(CASE WHEN b.status = 2 AND b.bill_generated_at IS NOT NULL AND DATEDIFF(CURDATE(), b.bill_generated_at) > 30 THEN 1 END) AS older_than_30_days_count,
            SUM(
                CASE 
                    WHEN b.status = 2 
                    AND b.bill_generated_at IS NOT NULL 
                    AND DATEDIFF(CURDATE(), b.bill_generated_at) > 30 
                    THEN b.bill_amount 
                    ELSE 0 
                END
            ) AS older_than_30_days_amount,
            SUM(CASE WHEN b.status = 0 THEN b.bill_amount ELSE 0 END) AS status_0_bill_amount_sum,
            SUM(CASE WHEN b.status = 1 THEN b.bill_amount ELSE 0 END) AS status_1_bill_amount_sum,
            SUM(CASE WHEN b.status = 2 THEN b.bill_amount ELSE 0 END) AS status_2_bill_amount_sum,
            SUM(CASE WHEN b.status = 3 THEN b.bill_amount ELSE 0 END) AS status_3_bill_amount_sum,
            SUM(CASE WHEN b.status = 4 THEN b.bill_amount ELSE 0 END) AS status_4_bill_amount_sum,
            SUM(b.bill_amount) AS total_bill_amount_sum
            FROM bills_offline b where 1 and b.is_deleted = 0 ";
            
            
        if($search_admin_id){
            if($search_admin_id != 'all'){
                $query1 .= " and b.admin_id = '$search_admin_id'";
            }
        }
        
        if($month){
            if($month != 'all'){
                if($month == 'last_year'){
                    $lastYear = date('Y') - 1;  
                    $query1 .= " AND YEAR(b.created) = '$lastYear'";
                }else{
                    $selectedMonthYear = DateTime::createFromFormat('F Y', $month);
                    $monthNumber = $selectedMonthYear->format('m');
                    $year = $selectedMonthYear->format('Y');
        
                    $query1 .= " AND MONTH(b.created) = '$monthNumber' AND YEAR(b.created) = '$year'";
                }
                
            }
        }
            
        $sql1 = mysqli_query($this->db, $query1);
        
        $service1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
    
        $result_s = array('access_token' => $token_id,'Dashboard' => $result,'Tabs' => $service1);
        $success = array('success' => "1","error" => "","response" => $result_s);
        $this->response($this->json($success), 200);
    }
    
    private function addmonthRemark() 
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        

        // Request Parameters        
        $bill_id = $this->_request['bill_id'];
        $month_remark = $this->_request['month_remark'];
        

        try 
        {
            
            mysqli_query($this->db, "update bills_offline set month_late_remark = '$month_remark', month_late_remark_by = $admin_id,month_late_remark_at=now() where id = '$bill_id'");
            
            if (mysqli_error($this->db)) 
            {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
            

            $success = array('success' => "1", 'message' => "Remark Added Successully", 'error' => "");
            $this->response($this->json($success), 200);
        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }
    
    
    
    private function getdownloadDashboardOfflineBill ()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $status = $this->_request['status'];
        $search_download_date = $this->_request['search_download_date'];
        $admin_id = $this->_request['admin_id'];
        
        $query = "SELECT b.payment_tds,b.payment_receipt as main_receipt,b.id,b.tax_invoice_id,b.payment_diff,b.payment_total_amount,b.approve_email,b.payable_amount,b.payment_amount_received,b.payment_status, b.basic_value, b.management_fees,b.reimbursement_amount, b.total_tax `gst`, b.extras, b.bill_amount, b.status, b.created,b.modified, b.bill_date, b.admin_id,
                b.bill_reference_no, b.bill_data, b.bill_copy, b.billing_period, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,b.created_by,b.modified_by,created_taxivaxi.username as created_name,modified_taxivaxi.username as modified_name, a.corporate_name,
                be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,b.bill_date,b.approve_time as client_verified_at,b.approver_id,client_verified.contact_name as client_verified_by,b.verified_at as taxivaxi_verified_at,b.verified_by,taxivaxi_verified.username as taxivaxi_verified_by,
                b.bill_generated_at,b.bill_generated_by,bill_generated.username as bill_generated_name,b.payment_modified_at,b.payment_modified_by,payment_added.username as payment_added_name,b.payment_date,
                GROUP_CONCAT(st.service_name SEPARATOR ', ') AS service_names,b.closing_balance,b.opening_balance
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN bill_offline_admin_opening_balance `boaob` ON boaob.admin_id = a.id 
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id 
                LEFT JOIN taxivaxi_admins `created_taxivaxi` ON created_taxivaxi.id = b.created_by
                LEFT JOIN taxivaxi_admins `modified_taxivaxi` ON modified_taxivaxi.id = b.modified_by
                LEFT JOIN admins `client_verified` ON client_verified.id = b.approver_id
                LEFT JOIN taxivaxi_admins `taxivaxi_verified` ON taxivaxi_verified.id = b.verified_by
                LEFT JOIN taxivaxi_admins `bill_generated` ON bill_generated.id = b.bill_generated_by
                LEFT JOIN taxivaxi_admins `payment_added` ON payment_added.id = b.payment_modified_by
                LEFT JOIN 
                    (SELECT id, service_name FROM service_types) AS st ON FIND_IN_SET(st.id, b.services_billed) where  b.is_deleted = 0 ";
                
        
        if($admin_id){
            if($admin_id != 'all'){
                $query .= " and b.admin_id = '$admin_id'";
            }
        }
            
            
        if($status){
            if($status != 'all'){
                $query .= " AND b.status = '$status'";
            }
        }
            
        
        
        if($search_download_date){
            list($from_date, $to_date) = explode(' - ', $search_download_date);
            $query .= " AND b.created BETWEEN '$from_date' AND '$to_date'";
        }
        
       $query.= " GROUP BY 
        b.id" ;
            
        $sql = mysqli_query($this->db, $query);
        
        // $success = array('success' => "1","error" => "","response" => $query);
        // $this->response($this->json($success), 200);
        
        
        try {
            $result = array();
            
            
            $querytotal = "SELECT sum(b.bill_amount) as total_bill_amount ,a.corporate_name,be.entity_name,boaob.opening_balance,sum(b.payment_amount_received) as amount_received,
                sum(b.payment_tds) as tds,b.admin_id,b.created,b.billing_period,b.bill_date,b.payment_date,
                COUNT(CASE WHEN b.payment_status != 1 THEN 1 END) AS entries_pending_billing,
                SUM(CASE WHEN b.payment_status != 1 THEN b.bill_amount END) AS amount_pending_billing,
                SUM(CASE WHEN b.payment_status != 1 THEN b.payment_amount_received END) AS amount_pending_received,
                SUM(CASE WHEN b.payment_status != 1 THEN b.payment_tds END) AS amount_pending_tds
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN bill_offline_admin_opening_balance `boaob` ON boaob.admin_id = a.id
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id where b.is_deleted = 0 ";
                
           
                
                if($admin_id){
                    if($admin_id != 'all'){
                        $querytotal .= " and b.admin_id = '$admin_id'";
                    }
                }
                    
                    
                if($status){
                    if($status != 'all'){
                        $querytotal .= " AND b.status = '$status'";
                    }
                }
                    
                
                
                if($search_download_date){
                    list($from_date, $to_date) = explode(' - ', $search_download_date);
                    $querytotal .= " AND b.created BETWEEN '$from_date' AND '$to_date'";
                }
                    
               
                $sqltotal = mysqli_query($this->db, $querytotal);
                
                $rlttotal = mysqli_fetch_array($sqltotal, MYSQLI_ASSOC);
            $date = date('d F Y');
                
            $summaryData = [
                ["Summary Title" => "Name of the Client", "Value" => $rlttotal['corporate_name']],
                ["Summary Title" => "Ledger Date", "Value" => $date],
                ["Summary Title" => "Opening Balance", "Value" => $rlttotal['opening_balance']],
                ["Summary Title" => "Total Billing Done", "Value" => $rlttotal['total_bill_amount']],
                ["Summary Title" => "Total Payment Received", "Value" => $rlttotal['amount_received'] + $rlttotal['tds']],
                ["Summary Title" => "Amount Outstanding", "Value" => $rlttotal['total_bill_amount'] - ($rlttotal['amount_received'] + $rlttotal['tds']) ],
                ["Summary Title" => "", "Value" => ""],  // Blank line
                ["Summary Title" => "Entries Pending Billing", "Value" => $rlttotal['entries_pending_billing']],
                ["Summary Title" => "Amount Pending Billing", "Value" => $rlttotal['amount_pending_billing']],
                ["Summary Title" => "Amount Received against Pending Billing", "Value" => $rlttotal['amount_pending_received'] + $rlttotal['amount_pending_tds']],
                ["Summary Title" => "Net Receivable for Pending Billing", "Value" => $rlttotal['amount_pending_billing'] - ($rlttotal['amount_pending_received'] + $rlttotal['amount_pending_tds']) ],
                ["Summary Title" => "", "Value" => ""]   // Another blank line
            ];
            
            
             foreach ($summaryData as $data) {
                $result[] = [
                    '', '', '', '',  // Columns A to D are empty
                    'Summary Title' => $data['Summary Title'], // Column E
                    'Value' => $data['Value']  // Column F
                ];
            }

    
            $sr_no = 1;
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt2 = array();
                $period = $rlt['billing_period'];

                // Split the period into start and end dates
                $dates = explode(' - ', $period);
                
                // Format both start and end dates
                $start_date = date('d F Y', strtotime($dates[0])); // Convert "2025-04-02" to "02 April 2025"
                $end_date = date('d F Y', strtotime($dates[1]));
                
                $payment_status = "Unpaid";
                if($rlt['payment_status'] == '1'){
                    $payment_status = "Paid";
                }else if($rlt['payment_status'] == '2'){
                    $payment_status = "Partial";
                }

                $booking_id = $rlt['id'];
                $rlt2['SR No.'] = $sr_no;
                $rlt2['Bill Reference No.'] = $rlt['bill_reference_no'];
                $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_id'];
                $rlt2['Company Name'] = $rlt['corporate_name'];
                $rlt2['Billing Entity'] = $rlt['entity_name'];
                
                if($rlt['billing_period']){
                    $rlt2['Service Period'] = $start_date . ' - ' . $end_date;
                }else{
                    $rlt2['Service Period'] = 'NA';
                }
                
                
                if($rlt['bill_generated_by']){
                    $rlt2['Billing Status'] = 'Billed';
                    $rlt2['Bill Date'] = date('d F Y', strtotime($rlt['bill_date']));
                }else{
                    $rlt2['Billing Status'] = 'Billing Pending';
                    $rlt2['Bill Date'] = 'Billing Pending';
                }
                
                
                $rlt2['Services'] = $rlt['service_names'];
                $rlt2['Reimbursement Amount'] = $rlt['reimbursement_amount'];
                $rlt2['Taxable Amount'] = $rlt['basic_value'];
                $rlt2['GST'] = $rlt['total_tax'];
                $rlt2['Total Amount'] = $rlt['bill_amount'];
                $rlt2['Payment Status'] = $payment_status;
                
                if($rlt['modified_by']){
                    $rlt2['Payment Date'] = date('d F Y', strtotime($rlt['payment_date']));
                }else{
                    $rlt2['Payment Date'] = 'NA';
                }
                
                
                
                $rlt2['Amount received in Bank'] = $rlt['payment_amount_received'];
                $rlt2['TDS'] = $rlt['payment_tds'];
                $rlt2['Total Amount Received'] = $rlt['payment_amount_received'] + $rlt['payment_tds'];
                $rlt2[''] = '';
                
                $rlt2['Opening Ledger Balance'] = $rlt['opening_balance'];
                $rlt2['Amount Billed'] = $rlt['bill_amount'];
                $rlt2['Amount Received'] = $rlt['payment_amount_received'] + $rlt['payment_tds'];
                $rlt2['Closing Ledger Balance'] = $rlt['closing_balance'];
                $rlt2[''] = '';
                $rlt2[''] = '';
                
                $rlt2['Entry Created By'] = $rlt['created_name'];
                $rlt2['Created Date'] = date('d F Y', strtotime($rlt['created']));
                $rlt2['Modified By'] = $rlt['modified_name'];
                if($rlt['modified_by']){
                    $rlt2['Modified Date'] = date('d F Y', strtotime($rlt['modified']));
                }else{
                    $rlt2['Modified Date'] ='NA';
                }
                
                $rlt2['Bill Generated By'] = $rlt['bill_generated_name'];
                
                if($rlt['bill_generated_by']){
                    $rlt2['Bill Generated Date'] = date('d F Y', strtotime($rlt['bill_generated_at']));
                }else{
                    $rlt2['Bill Generated Date'] = 'NA';
                }
                
                
                $sr_no++;

                $result[] = $rlt2;
            }
            
            

            if (count($result) > 0) {
                $response = array('success' => "1", 'Bookings' => $result);
                $this->response($this->json($response), 200);
                
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
        
        try {
            $result = array();
            $sr_no = 1;
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt2 = array();
                $booking_id = $rlt['id'];
                $rlt2['SR No.'] = $sr_no;
                $rlt2['Bill Reference No.'] = $rlt['bill_reference_no'];
                $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_id'];
                $rlt2['Company Name (Billing Entity)'] = $rlt['corporate_name'];
                $rlt2['Billing Entity'] = $rlt['entity_name'];
                $rlt2['Billing Period'] = $rlt['billing_period'];
                $rlt2['Bill Date'] = $rlt['bill_date'];
                $rlt2['Services'] = $rlt['service_names'];
                $rlt2['Reimbursement Amount'] = $rlt['reimbursement_amount'];
                $rlt2['Taxable Amount'] = $rlt['basic_value'];
                $rlt2['GST'] = $rlt['total_tax'];
                $rlt2['Total Bill Amounts'] = $rlt['bill_amount'];
                $rlt2['Created By'] = $rlt['created_name'];
                $rlt2['Created Time'] = $rlt['created'];
                $rlt2['Modified By'] = $rlt['modified_name'];
                $rlt2['Modified Time'] = $rlt['modified'];
                $rlt2['Bill Generated By'] = $rlt['bill_generated_name'];
                $rlt2['Bill Generated Time'] = $rlt['bill_generated_at'];
                $rlt2['Payment Satus'] = ($type == 2 || $type == 3) ? 'Pending' : 'Paid';
                $rlt2['Payment Date'] = $rlt['payment_date'];
                $rlt2['Opening Balance'] = $rlt['opening_balance'];
                $rlt2['Closing Balance'] = $rlt['closing_balance'];
                
                
                $sr_no++;

                array_push($result, $rlt2);
            }
            
            

            if (count($result) > 0) {
                $response = array('success' => "1", 'Bookings' => $result);
                $this->response($this->json($response), 200);
                
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function numberToWords($amount)
    {
        $no = floor($amount);
        $decimal = round($amount - $no, 2) * 100;
        $decimalPart = ($decimal > 0) ? " And " . $this->convertNumberToWords($decimal) . " Paise" : "";
    
        return $this->convertNumberToWords($no) . " Rupees" . $decimalPart . " Only";
    }


    private function convertNumberToWords($num)
    {
        $ones = array("", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine",
                  "Ten", "Eleven", "Twelve", "Thirteen", "Fourteen", "Fifteen", "Sixteen",
                  "Seventeen", "Eighteen", "Nineteen");
        $tens = array("", "", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety");
    
        if ($num == 0) {
            return "Zero";
        }
    
        $words = "";
        $part = [];
        
        // Extract crores, lakhs, thousands, and the last three digits separately
        if ($num >= 10000000) {
            $part['Crore'] = floor($num / 10000000);
            $num %= 10000000;
        }
        if ($num >= 100000) {
            $part['Lakh'] = floor($num / 100000);
            $num %= 100000;
        }
        if ($num >= 1000) {
            $part['Thousand'] = floor($num / 1000);
            $num %= 1000;
        }
        if ($num >= 100) {
            $part['Hundred'] = floor($num / 100);
            $num %= 100;
        }
        if ($num > 0) {
            $part['Remaining'] = $num;
        }
    
        // Convert each part to words
        foreach (['Crore', 'Lakh', 'Thousand', 'Hundred', 'Remaining'] as $key) {
            if (isset($part[$key])) {
                if ($key === 'Hundred') {
                    $words .= $ones[$part[$key]] . " Hundred ";
                } else {
                    if ($part[$key] < 20) {
                        $words .= $ones[$part[$key]] . " ";
                    } else {
                        $words .= $tens[floor($part[$key] / 10)] . " " . $ones[$part[$key] % 10] . " ";
                    }
                    $words .= ($key !== 'Remaining') ? $key . " " : "";
                }
            }
        }
    
        return trim($words);
    }
    
    
    private function splitNumbers($number)
    {
        $parts = [];
    
        // First, split into crore, lakh, thousand, hundred
        if ($number >= 10000000) {
            $crore = floor($number / 10000000);
            $parts[] = $crore;
            $number %= 10000000;
        }
    
        if ($number >= 100000) {
            $lakh = floor($number / 100000);
            $parts[] = $lakh;
            $number %= 100000;
        }
    
        if ($number >= 1000) {
            $thousand = floor($number / 1000);
            $parts[] = $thousand;
            $number %= 1000;
        }
    
        if ($number >= 100) {
            $hundred = floor($number / 100);
            $parts[] = $hundred;
            $number %= 100;
        }
    
        // The rest is the unit part (less than 100)
        if ($number > 0) {
            $parts[] = $number;
        }
    
        return $parts;
    }

    private function searchbilling(){
        $search_admin_id = $this->_request['admin_id'];
        $search_billing_entity = $this->_request['search_billing_entity'];
        $search_billing_reference_id = $this->_request['search_billing_reference_id'];
        $search_service_period = $this->_request['search_service_period'];
        $search_invoice_no = $this->_request['search_invoice_no'];
        $search_bill_date = $this->_request['search_bill_date'];
        
        
        try {
            
            $query= "Select * from bills_offline b where b.is_deleted = 0 ";
        
                if($search_admin_id){
                    $query .= " and b.admin_id = '$search_admin_id'";
                }
                
                if($search_billing_reference_id){
                    $query .= " and (b.id = '$search_billing_reference_id' || b.bill_reference_no = '$search_billing_reference_id')";
                }
                
                if($search_invoice_no){
                    $query .= " and b.tax_invoice_id = '$search_invoice_no'";
                }
                
                if($search_billing_entity){
                    $query .= " and b.billing_entity_id = '$search_billing_entity'";
                }
                
                
                if($search_bill_date){
                    $query .= " and b.bill_date = '$search_bill_date'";
                }
                
                if($search_service_period){
                    $query .= " and b.billing_period = '$search_service_period'";
                }
            
            
                $sql = mysqli_query($this->db,$query);
                
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    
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
                $response = array('success' => "0",'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    private function getCurrentFinancialYear()
    {
        return (date('n') >= 4) ? (int) date('y') : (int) date('y', strtotime('-1 year'));
    }

    private function reconcileOpeningBalanceLedger($ledger_id)
    {
        $ledger_id = (int) $ledger_id;
        $ledger_sql = mysqli_query($this->db, "
            SELECT id, admin_id, billing_entity_id, opening_balance, selected_year
            FROM bill_offline_admin_opening_balance
            WHERE id = '$ledger_id'
            FOR UPDATE
        ");

        if (!$ledger_sql || mysqli_num_rows($ledger_sql) !== 1) {
            throw new Exception("Opening balance ledger not found.");
        }

        $ledger = mysqli_fetch_assoc($ledger_sql);
        $client_id = (int) $ledger['admin_id'];
        $billing_entity_id = (int) $ledger['billing_entity_id'];
        $financial_year = (int) $ledger['selected_year'];
        $financial_year_start = sprintf('20%02d-04-01 00:00:00', $financial_year);
        $financial_year_end = sprintf('20%02d-04-01 00:00:00', ($financial_year + 1) % 100);
        $closing_balance = round((float) $ledger['opening_balance'], 2);
        $bill_count = 0;
        $approved_bill_total = 0;

        $bills_sql = mysqli_query($this->db, "
            SELECT id, bill_amount
            FROM bills_offline
            WHERE admin_id = '$client_id'
              AND billing_entity_id = '$billing_entity_id'
              AND is_deleted = 0
              AND COALESCE(system_generated,0) = 0
              AND bill_date >= '$financial_year_start'
              AND bill_date < '$financial_year_end'
              AND status IN (1,2,3,4,6,7,11)
            ORDER BY bill_date ASC, id ASC
            FOR UPDATE
        ");

        if (!$bills_sql) {
            throw new Exception("Unable to read bills for reconciliation: " . mysqli_error($this->db));
        }

        while ($bill = mysqli_fetch_assoc($bills_sql)) {
            $bill_id = (int) $bill['id'];
            $opening_balance = $closing_balance;
            $approved_bill_total += (float) $bill['bill_amount'];
            $closing_balance = round($opening_balance + (float) $bill['bill_amount'], 2);

            $updated = mysqli_query($this->db, "
                UPDATE bills_offline
                SET opening_balance = '$opening_balance',
                    closing_balance = '$closing_balance'
                WHERE id = '$bill_id'
            ");

            if (!$updated) {
                throw new Exception("Unable to update bill balance: " . mysqli_error($this->db));
            }
            $bill_count++;
        }

        /* The selected ledger adds bills, payments and receipts from its own FY.
         * Receipt-generated
         * payment-log rows are excluded because the complete receipt is counted
         * once from client_receipts, whether mapped or still available.
         */
        $direct_payment_total = 0;
        $direct_payment_sql = mysqli_query($this->db, "
            SELECT COALESCE(SUM(COALESCE(NULLIF(p.payment_total_amount,0),
                COALESCE(p.payment_amount_received,0)+COALESCE(p.payment_tds,0))), 0) AS payment_total
            FROM bills_offline_payment_log p
            INNER JOIN bills_offline b ON b.id = p.bill_offline_id
            WHERE b.admin_id = '$client_id'
              AND b.billing_entity_id = '$billing_entity_id'
              AND b.is_deleted = 0
              AND p.payment_date >= '$financial_year_start'
              AND p.payment_date < '$financial_year_end'
              AND NOT EXISTS (
                  SELECT 1
                  FROM client_receipt_invoice_mapping m
                  INNER JOIN client_receipts r ON r.id = m.receipt_id
                  WHERE m.bill_offline_id = p.bill_offline_id
                    AND r.transaction_date = p.payment_date
                    AND p.payment_reference_no = IF(NULLIF(r.reference_number, '') IS NULL, r.receipt_number, r.reference_number)
              )
        ");
        if (!$direct_payment_sql) throw new Exception("Unable to calculate dated payments: " . mysqli_error($this->db));
        $direct_payment_total = round((float) mysqli_fetch_assoc($direct_payment_sql)['payment_total'], 2);

        $receipt_total = 0;
        $receiptAdjustment=$this->clientReceiptAdjustmentExpressions();
        $receipt_sql = mysqli_query($this->db, "
            /* Against-opening-balance receipts reduce opening_balance itself;
             * only the remaining receipt amount reduces closing balance here. */
            SELECT COALESCE(SUM(amount_received
                - COALESCE(opening_balance_amount,0) - {$receiptAdjustment['opening_tds']} - {$receiptAdjustment['opening_other']}), 0) AS receipt_total
            FROM client_receipts
            WHERE client_id = '$client_id'
              AND billing_entity_id = '$billing_entity_id'
              AND status <> 'cancelled'
              AND transaction_date >= '$financial_year_start'
              AND transaction_date < '$financial_year_end'
        ");
        if (!$receipt_sql) throw new Exception("Unable to calculate dated receipts: " . mysqli_error($this->db));
        $receipt_total = round((float) mysqli_fetch_assoc($receipt_sql)['receipt_total'], 2);
        $ledger_closing_balance = round($closing_balance - $direct_payment_total - $receipt_total, 2);

        $ledger_updated = mysqli_query($this->db, "
            UPDATE bill_offline_admin_opening_balance
            SET balance = '$ledger_closing_balance'
            WHERE id = '$ledger_id'
        ");

        if (!$ledger_updated) {
            throw new Exception("Unable to update closing balance: " . mysqli_error($this->db));
        }

        return array(
            'ledger_id' => $ledger_id,
            'bill_count' => $bill_count,
            'opening_balance' => round((float) $ledger['opening_balance'], 2),
            'closing_balance' => $ledger_closing_balance,
            'approved_bill_amount' => round($approved_bill_total, 2),
            'direct_payment_amount' => $direct_payment_total,
            'receipt_amount' => $receipt_total,
            'financial_year' => sprintf('20%02d-%02d', $financial_year, ($financial_year + 1) % 100)
        );
    }

    private function reconcileAllOpeningBalanceLedgers($client_id, $billing_entity_id, $ensure_financial_year = null)
    {
        $client_id = (int) $client_id;
        $billing_entity_id = (int) $billing_entity_id;
        $reconciled = array();

        if ($ensure_financial_year !== null) {
            $ensure_financial_year = (int) $ensure_financial_year;
            $ledger_sql = mysqli_query($this->db, "SELECT id FROM bill_offline_admin_opening_balance
                WHERE admin_id='$client_id' AND billing_entity_id='$billing_entity_id'
                  AND selected_year='$ensure_financial_year' LIMIT 1");
            if (!$ledger_sql) throw new Exception("Unable to find the client ledger: " . mysqli_error($this->db));
            if ($ledger = mysqli_fetch_assoc($ledger_sql)) {
                $ledger_id = (int) $ledger['id'];
            } else {
                if (!mysqli_query($this->db, "INSERT INTO bill_offline_admin_opening_balance
                    (admin_id,balance,opening_balance,billing_entity_id,selected_year)
                    VALUES('$client_id','0','0','$billing_entity_id','$ensure_financial_year')"))
                    throw new Exception("Unable to create the client ledger: " . mysqli_error($this->db));
                $ledger_id = (int) mysqli_insert_id($this->db);
            }
            $this->reconcileOpeningBalanceLedger($ledger_id);
            $reconciled[$ledger_id] = true;
        }

        $ledgers = mysqli_query($this->db, "SELECT id FROM bill_offline_admin_opening_balance
            WHERE admin_id='$client_id' AND billing_entity_id='$billing_entity_id' ORDER BY selected_year");
        if (!$ledgers) throw new Exception("Unable to read client ledgers: " . mysqli_error($this->db));
        while ($ledger = mysqli_fetch_assoc($ledgers)) {
            $ledger_id = (int) $ledger['id'];
            if (isset($reconciled[$ledger_id])) continue;
            $this->reconcileOpeningBalanceLedger($ledger_id);
        }
    }

    private function addopeningbalance()
    {
        $performed_by = $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
        $client_id = isset($this->_request['client_id']) ? (int) $this->_request['client_id'] : 0;
        $billing_entity = isset($this->_request['billing_entity']) ? (int) $this->_request['billing_entity'] : 0;
        $amount = isset($this->_request['amount']) ? $this->_request['amount'] : null;
        $comment = isset($this->_request['comment']) ? trim($this->_request['comment']) : '';
        $currentYear = $this->getCurrentFinancialYear();

        if ($client_id <= 0 || $billing_entity <= 0 || !is_numeric($amount) || $comment === '') {
            $this->response($this->json(array(
                'success' => "0",
                'error' => "A valid client, billing entity, opening balance and comment are required."
            )), 200);
        }
        $amount = round((float) $amount, 2);
        $this->ensureOpeningBalanceLogTable();

        try {
            mysqli_begin_transaction($this->db);
            $sql = mysqli_query($this->db, "
                SELECT id
                FROM bill_offline_admin_opening_balance
                WHERE billing_entity_id = '$billing_entity'
                  AND admin_id = '$client_id'
                  AND selected_year = '$currentYear'
                FOR UPDATE
            ");

            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }
            if (mysqli_num_rows($sql) > 0) {
                throw new Exception("The opening balance for this client, entity and financial year already exists.");
            }

            $query = "
                INSERT INTO bill_offline_admin_opening_balance
                (admin_id, balance, opening_balance, billing_entity_id, selected_year)
                VALUES
                ('$client_id', '$amount', '$amount', '$billing_entity', '$currentYear')
            ";
    
            if (!mysqli_query($this->db, $query)) {
                throw new Exception("Unable to add opening balance: " . mysqli_error($this->db));
            }
            $ledger_id = mysqli_insert_id($this->db);
            $reconciliation = $this->reconcileOpeningBalanceLedger($ledger_id);
            $ledger = array('id'=>$ledger_id,'admin_id'=>$client_id,'billing_entity_id'=>$billing_entity,'selected_year'=>$currentYear);
            $this->logOpeningBalanceAction($ledger, 'created', 'opening_balance', null, 0, $amount, 0,
                $reconciliation['closing_balance'], $comment, $reconciliation, $performed_by);
            mysqli_commit($this->db);

            $this->response($this->json(array(
                'success' => "1",
                'message' => "Opening balance added and reconciled successfully.",
                'response' => $reconciliation
            )), 200);
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $this->response($this->json(array(
                'success' => "0",
                'error' => $e->getMessage()
            )), 200);
        }
    }
    
    private function updatebalance(){
        $sql_admins = mysqli_query($this->db, "SELECT DISTINCT admin_id FROM bills_offline");

        while ($admin = mysqli_fetch_array($sql_admins, MYSQLI_ASSOC)) {
            
            
            $admin_id = $admin['admin_id'];
        
            $sql_totals = mysqli_query($this->db, "
                SELECT 
                    IFNULL(SUM(bill_amount), 0) AS total_bill,
                    IFNULL(SUM(payment_amount_received), 0) AS total_received,
                    IFNULL(SUM(payment_tds), 0) AS total_tds
                FROM bills_offline 
                WHERE admin_id = '$admin_id' and is_deleted = 0
            ");
            
            
        
            $totals = mysqli_fetch_array($sql_totals, MYSQLI_ASSOC);
            
            $sql = mysqli_query($this->db, "SELECT opening_balance FROM bill_offline_admin_opening_balance where admin_id = '$admin_id'");
            
            
            
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $opening_balance = $rlt['opening_balance'];
        
            $balance = $opening_balance + $totals['total_bill'] - $totals['total_received'] - $totals['total_tds'];
            
            // Now update the balance in bill_offline_admin_opening_balance
            $update_balance = mysqli_query($this->db, "
                UPDATE bill_offline_admin_opening_balance 
                SET balance = '$balance' 
                WHERE admin_id = '$admin_id'
            ");
        }
    }
    
    private function getsearchOfflineBillDetail(){
        $bill_reference_no = $this->_request['bill_reference_no'];
        $token_id = $this->_request['access_token'];

        try {
            
            $query= "Select * from bills_offline b where b.is_deleted = 0 and (b.id = '$bill_reference_no' || b.bill_reference_no = '$bill_reference_no' || b.tax_invoice_id = '$bill_reference_no') LIMIT 1";
        
            $sql = mysqli_query($this->db,$query);
            
                
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            

                
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0",'error' => 'No Result Found');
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
    
    public function createServiceNewPassengerWiseBillHTML($rltt)
    {
        $rlt=$rltt;
       
        $services = $rlt['services'];
        $bill_date = $rlt['bill_date'];
        if($rlt['payment_date']){
            $due_date = $rlt['payment_date'];
        }else{
            $due_date = date('Y-m-d', strtotime($bill_date . ' +30 days'));
        }
        
        $totalAmount = $rlt['total_amount'];
        
        $totawrd = $this->numberToWords($totalAmount);
        
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>'.$rlt['head'].'</title>
        </head>
        <body style="font-family: Arial;">
            <table width="100%" cellspacing="0" cellpadding="1" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;">
                <tr>
                    <td style="padding:5px;text-align:center;">
                        <span style="text-align:center;font-size:14px;font-weight:bold;padding-left:130px">'.$rlt['head'].'<span>
                        <span style="float:right;font-size:11px;font-weight:normal;">ORIGINAL FOR RECIPIENT</span>
                    </td>
                    
                </tr>
            </table>
            <table width="100%" cellspacing="0" cellpadding="3" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;height:180px" >
                <tr>
                    <td width="50%">
                        <table>
                            <tr>
                                <td width="10%">
                                    <table>
                                        <tr>
                                            <td rowspan="7">
                                                <img src="https://corporate.taxivaxi.com/images/300x300%20bai%20logo.png" alt="BAI Logo" width="120" height="120">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="40%">
                                    <table>
                                        <tr>
                                            <td style="font-weight:bold">BAI INFOSOLUTIONS PRIVATE LIMITED</td>
                                        </tr>
                                        <tr>
                                            <td style="font-weight:bold;font-size:14px;">GSTIN ' .$rlt['gst_id']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_1']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_2']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_3']. '</td>
                                        </tr>
                                        <!--<tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Mobile</span> 9625541655</td>
                                        </tr>-->
                                        <tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Email</span> accounts@cotrav.co</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" style="border-left:2px solid black;">
                        
                        <table style="width:103%;margin-left:-1.5%;margin-top:-18%;height:100px;">   
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;border-bottom:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice #
                                                <span>:' . (!empty($rlt['bill_reference_no']) ? $rlt['bill_reference_no'] : '') . ' <span>
                                            </td>
                                            <td style="border-bottom:2px solid black;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice Date
                                                <span>: ' . (!empty($rlt['bill_date']) ? date('M d, Y', strtotime($rlt['bill_date'])) : '') . '<span>
                                            </td>
                                        </tr>
                                    
                                        <tr>
                                
                                            <td style="padding-left:5px;height:0px;font-size:14px;font-weight:bold;">
                                                Place Of Supply 
                                                <span>: ' . (!empty($rlt['entity_state_id']) ? $rlt['entity_state_id'] : '') . '-' . (!empty($rlt['billing_state_name']) ? $rlt['billing_state_name'] : '') . '<span>
                                            </td>';
                                            
                                           $html .=' 
                                        </tr>
              
                        </table>       
                            
                        
                    </td>
                </tr>
            </table>
            <table style="margin-right:1%;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td style="width:25%;border-top:2px solid black;border-right:2px solid black;">
                        <table>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Client Details:</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">' . (!empty($rlt['billing_company_name']) && $rlt['billing_company_name'] != 'NA' ? $rlt['billing_company_name'] : $rlt['billing_entity_name']) . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">' . (!empty($rlt['billing_entity_gst']) && $rlt['billing_entity_gst'] != 'NA' ? 'GST ' . $rlt['billing_entity_gst'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Billing address:</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_1']) ? $rlt['billing_entity_adddress_1'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_2']) && $rlt['billing_entity_adddress_2'] != 'NA' ? $rlt['billing_entity_adddress_2'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_3']) && $rlt['billing_entity_adddress_3'] != 'NA' ? $rlt['billing_entity_adddress_3'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">Ph. ' . (!empty($rlt['billing_entity_contact_no']) && $rlt['billing_entity_contact_no'] != 'NA' ? $rlt['billing_entity_contact_no'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_contact_email']) && $rlt['billing_entity_contact_email'] != 'NA' ? $rlt['billing_entity_contact_email'] : '') . '</td>
                            </tr>
                        </table>
                    </td>
                  
                </tr>
            </table>
            <table style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <thead>
                    <tr>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Sr No.</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Ticket No</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Passenger Name</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Sector</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Flight Details</th>';
                        if($rlt['reimbursement_amounts'] > 0){
                            $html .='<th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;border-right:2px solid black;">'.$rlt['reimbursement'].'</th>';
                        }
                        $html .='<th style="padding:10px 2px;text-align:center;font-size:12px;font-weight:normal;border-right:2px solid black;">Taxable Amount</th>';
                        if($rlt['reimbursement_amounts'] > 0){
                            $html .='<th style="padding:10px 2px;text-align:center;font-size:12px;font-weight:normal;border-right:2px solid black;">Tax Amount</th>';
                        }
                         $html .='<th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;">Amount</th>
                    </tr>
                </thead>
                <tbody>';
                 if($rlt['reimbursement_amounts'] > 0){
                        foreach($rlt['passengers'] as $index => $passenger){
                            $html .='<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.($index + 1).'</td>
                                 <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $passenger['ticket_no'] . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . $passenger['people_name'] .'<br>SAC Code - ' . (!empty($passenger['sac_code']) ? $passenger['sac_code'] : 'NA') .'</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $passenger['from_city'] . '-' . $passenger['to_city'] .'</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . $passenger['flight_no'] . ' ' . date("d-M-Y", strtotime($passenger['departure_date'])) .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($passenger['reimbursment_amount'], 2, '.', ',').'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($passenger['taxable_amount'], 2, '.', ',').'</td>
                                 <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($passenger['tax_amount'], 2, '.', ',').'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;">'.number_format($passenger['total_taxable_non_taxable_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }
                    }else{
                        foreach($rlt['passengers'] as $index => $passenger){
                            $html .='<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.($index + 1).'</td>
                                 <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . $passenger['ticket_no'] .'</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . $passenger['people_name'] .'<br>SAC Code - ' . (!empty($passenger['sac_code']) ? $passenger['sac_code'] : 'NA') .'</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . $passenger['from_city'] . '-' . $passenger['to_city'] .'</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . $passenger['flight_no'] . ' ' . date("d-M-Y", strtotime($passenger['departure_date'])) .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($passenger['taxable_amount'], 2, '.', ',').'</td>
                                
                                 <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;">'.number_format($passenger['total_taxable_non_taxable_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }
                    }
                    
                    $html.='<tr></tr>
                    
                    <tr>
                        <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Sub Total</td>
                        <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                        <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['sub_total'], 2, '.', ',').'</td>
                    </tr>
                    
                    <tr>
                        <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Taxable Amount</td>
                        <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt['taxable_amount'], 2, '.', ',').'</td>
                        <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;"></td>
                    
                    </tr>';
                    
                    if($rlt['igst_amount'] > 0){
                        $html .= '<tr>
                            <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">IGST @ '. $rlt['igst_percentage'] .'</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['igst_amount'], 2, '.', ',').'</td>
                        </tr>';
                    }else if($rlt['cgst_amount'] > 0 || $rlt['sgst_amount'] > 0){
                        $html .= '<tr>
                            <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">CGST @ '. $rlt['cgst_percentage'] .'</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['cgst_amount'], 2, '.', ',').'</td>
                        </tr>
                        <tr>
                            <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">SGST @ '. $rlt['cgst_percentage'] .'</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['cgst_amount'], 2, '.', ',').'</td>
                        </tr>';
                    }else{
                        if($rlt['entity_state_id'] == $rlt['gst_code']){
                            $html .= '<tr>
                                <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">CGST @ '. $rlt['cgst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['cgst_amount'], 2, '.', ',').'</td>
                            </tr>
                            <tr>
                                <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">SGST @ '. $rlt['cgst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['cgst_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }else{
                            $html .= '<tr>
                                <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">IGST @ '. $rlt['igst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['igst_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }
                    }
                   
                    $html .= '<tr>
                        <td colspan="'. $rlt['colspan'] .'" style="font-weight:bold;font-size:15px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Total Amount</td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt['total_amount'], 2, '.', ',').'</td>
                    </tr>
                    <tr>
                        <td colspan="9" style="font-size:14px;padding:10px;border-top:2px solid black;">Total Amount (in words) : '.$totawrd.' </td>
                    </tr>
                </tbody>
            </table>
            <table style="border:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td width="60%">
                        <table>
                            <tr>
                                <td width="80%">
                                    <table>
                                        <tr>
                                            <td colspan="2" style="font-size:14px;font-weight:bold;">Bank Details</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Beneficiary Name</td>
                                            <td style="font-size:12px;font-weight:bold;">BAI Infosolutions Private Limited </td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Bank Name</td>
                                            <td style="font-size:12px;font-weight:bold;">ICICI Bank</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Account Number</td>
                                            <td style="font-size:12px;font-weight:bold;">555705000060</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">IFSC</td>
                                            <td style="font-size:12px;font-weight:bold;">ICIC0005557</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Branch</td>
                                            <td style="font-size:12px;font-weight:bold;">Gurgaon-Sector 38</td>
                                        </tr>
                                        
                                    </table>
                                </td>
                                <td width="20%">
                                    <table>
                                        <tr>
                                            <td width="100%" style="font-size:12px;font-weight:bold;text-align:center"></td>
                                        </tr>
                                        <tr>
                                            <td width="100%" rowspan="4">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="40%" style="border-left:2px solid black;">
                        <table >
                            <tr>
                                <td style="font-size:12px;"><span style="float:right;">For BAI INFOSOLUTIONS PVT. LTD.</span></td>
                            </tr>
                        </table>
                        <table style="margin-top:20%;">
                            <tr><td style="font-size:12px;"><span style="float:right;">Authorized Signatory</span></td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>';

        return $html;
    }
    
    private function getSytemAllAdminOfflineBills() {
        
        $token_id = $this->_request['access_token'];
        $type = intval($this->_request['type']);
        $user = $this->_request['user'];
        
        
        
        $client_id = $this->_request['client_id'];
        $search_date = $this->_request['search_date'];
        
        $search_admin_id = $this->_request['search_admin_id'];
        $search_billing_entity = $this->_request['search_billing_entity'];
        $search_billing_reference_id = $this->_request['search_billing_reference_id'];
        $search_service_period = $this->_request['search_service_period'];
        $search_invoice_no = $this->_request['search_invoice_no'];
        $search_bill_date = $this->_request['search_bill_date'];

        $admin_id = 0;

        try {
            // if ($user == 'Admin') 
            // {
            //     $admin = $this->checkAdmin($token_id);
            //     $admin_id = $admin['admin_id'];
            // } 
            // else
            // {
            //     $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
            // }
            
            if ($user == 'Admin'){
                $query = "SELECT b.payment_receipt as main_receipt,a.client_email_ids,b.id,b.tax_invoice_id,b.payment_diff,b.payment_total_amount,b.approve_email,b.payable_amount,b.payment_amount_received,b.payment_status, b.basic_value, b.management_fees,b.reimbursement_amount, b.total_tax `gst`, b.extras, b.bill_amount, b.status, b.created,b.modified, b.bill_date, b.admin_id,
                b.bill_reference_no, b.bill_data, b.bill_copy, b.billing_period, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,b.created_by,b.modified_by,created_taxivaxi.username as created_name,modified_taxivaxi.username as modified_name, a.corporate_name,
                be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,b.bill_date,b.approve_time as client_verified_at,b.approver_id,client_verified.contact_name as client_verified_by,b.verified_at as taxivaxi_verified_at,b.verified_by,taxivaxi_verified.username as taxivaxi_verified_by,
                b.bill_generated_at,b.bill_generated_by,bill_generated.username as bill_generated_name,b.payment_modified_at,b.payment_modified_by,payment_added.username as payment_added_name,b.payment_date,b.month_late_remark,boaob.balance as closing_balance,boaob.opening_balance,b.dsc_copy,b.opening_balance as op_balance,b.closing_balance as cl_balance,e.event_name,e.event_code
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN bill_offline_admin_opening_balance `boaob` ON boaob.admin_id = a.id 
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id 
                LEFT JOIN taxivaxi_admins `created_taxivaxi` ON created_taxivaxi.id = b.created_by
                LEFT JOIN taxivaxi_admins `modified_taxivaxi` ON modified_taxivaxi.id = b.modified_by
                LEFT JOIN admins `client_verified` ON client_verified.id = b.approver_id
                LEFT JOIN taxivaxi_admins `taxivaxi_verified` ON taxivaxi_verified.id = b.verified_by
                LEFT JOIN taxivaxi_admins `bill_generated` ON bill_generated.id = b.bill_generated_by
                LEFT JOIN events `e` ON b.event_id = e.id
                LEFT JOIN taxivaxi_admins `payment_added` ON payment_added.id = b.payment_modified_by where b.is_deleted = 0 ";
                
                if($admin_id)
                    $query .= " and b.admin_id = '$admin_id'";
            }else{
                $query = "SELECT b.account_status,b.account_verified_by,bill_verified.username as bill_verified_name,b.account_verified_at,b.reject_remark,b.dsc_copy,b.payment_receipt as main_receipt,a.client_email_ids,b.id,b.tax_invoice_id,b.payment_diff,b.payment_total_amount,b.approve_email,b.payable_amount,b.payment_amount_received,b.payment_status, b.basic_value, b.management_fees,b.reimbursement_amount, b.total_tax `gst`, b.extras, b.bill_amount, b.status, b.created,b.modified, b.bill_date, b.admin_id,
                b.bill_reference_no, b.bill_data, b.bill_copy, b.billing_period, b.taxivaxi_billing_entity, b.services_billed, b.bill_type,b.created_by,b.modified_by,created_taxivaxi.username as created_name,modified_taxivaxi.username as modified_name, a.corporate_name,
                be.entity_name, be.gst_id, b.total_tax,b.bill_voucher,b.bill_date,b.approve_time as client_verified_at,b.approver_id,client_verified.contact_name as client_verified_by,b.verified_at as taxivaxi_verified_at,b.verified_by,taxivaxi_verified.username as taxivaxi_verified_by,
                b.bill_generated_at,b.bill_generated_by,bill_generated.username as bill_generated_name,b.payment_modified_at,b.payment_modified_by,payment_added.username as payment_added_name,b.payment_date,b.month_late_remark,boaob.balance as closing_balance,boaob.opening_balance,b.dsc_copy,b.opening_balance as op_balance,b.closing_balance as cl_balance,
                (CASE 
                WHEN b.status = 2 AND b.bill_generated_at IS NOT NULL AND DATEDIFF(CURDATE(), b.bill_generated_at) > 30 
                THEN 1 
                END) AS days_count,e.event_name,e.event_code
                FROM bills_offline `b` 
                LEFT JOIN admins `a` ON b.admin_id = a.id 
                LEFT JOIN bill_offline_admin_opening_balance `boaob` ON boaob.admin_id = a.id 
                LEFT JOIN billing_entities `be` ON be.id = b.billing_entity_id 
                LEFT JOIN taxivaxi_admins `created_taxivaxi` ON created_taxivaxi.id = b.created_by
                LEFT JOIN taxivaxi_admins `modified_taxivaxi` ON modified_taxivaxi.id = b.modified_by
                LEFT JOIN admins `client_verified` ON client_verified.id = b.approver_id
                LEFT JOIN taxivaxi_admins `taxivaxi_verified` ON taxivaxi_verified.id = b.verified_by
                LEFT JOIN taxivaxi_admins `bill_generated` ON bill_generated.id = b.bill_generated_by
                LEFT JOIN taxivaxi_admins `bill_verified` ON bill_verified.id = b.account_verified_by
                LEFT JOIN events `e` ON b.event_id = e.id
                LEFT JOIN taxivaxi_admins `payment_added` ON payment_added.id = b.payment_modified_by WHERE b.system_generated = '1' and b.is_deleted = 0 ";
                
                if($type != '20'){
                    $query .= "and  b.status = '$type'";
                }else{
                    $query .= "and  b.status not in (21,6,7,2,3,4,5)";
                }
                
                
                
                if($client_id)
                    $query .= "and  b.admin_id = '$client_id'";
                
                    
                if($search_date){
                    list($from_date, $to_date) = explode(' - ', $search_date);
                    $query .= " AND b.created BETWEEN '$from_date' AND '$to_date'";
                }
                
                if($search_admin_id){
                    $query .= " and b.admin_id = '$search_admin_id'";
                }
                
                if($search_billing_reference_id){
                    $query .= " and (b.id = '$search_billing_reference_id' || b.bill_reference_no = '$search_billing_reference_id')";
                }
                
                if($search_invoice_no){
                    $query .= " and b.tax_invoice_id = '$search_invoice_no'";
                }
                
                if($search_billing_entity){
                    $query .= " and b.billing_entity_id = '$search_billing_entity'";
                }
                
                
                if($search_bill_date){
                    $query .= " and b.bill_date = '$search_bill_date'";
                }
                
                if($search_service_period){
                    $query .= " and b.billing_period = '$search_service_period'";
                }
                    
                
            }
            
            
            
            $query .= " ORDER by b.created DESC";
            
            // print_r($query);die;
            
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $bill_id = $rlt['id'];
                    $is_tax_invoice = $rlt['is_tax_invoice'];
                    //get list of services billed
                    $services_billed = "";
                    $service_type_ids = $rlt['services_billed'];
                    $query =  "SELECT service_name from service_types WHERE id in ($service_type_ids)";
                    $sql_s = mysqli_query($this->db, $query);
                    while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                    {
                        $services_billed .= $rlt_s['service_name'].", ";
                    }
                    $services_billed = rtrim($services_billed, ", ");
                    $rlt['services_billed'] = $services_billed;

                    // //get booking_id in case of Bill Vouchers
                    // $booking_id = "NA";
                    // if(!$is_tax_invoice)
                    // {
                    //     $query =  "SELECT b.reference_no from invoice `i` INNER JOIN bookings `b` ON i.booking_id = b.id WHERE i.bill_id = '$bill_id'";
                    //     $sql_s = mysqli_query($this->db, $query);
                    //     while($rlt_s = mysqli_fetch_array($sql_s, MYSQLI_ASSOC))
                    //     {
                    //         $booking_id = $rlt_s['reference_no'];
                    //     }
                    // }
                    // $rlt['booking_id'] = $booking_id;
                    $rlt['type'] = $type;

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
                $response = array('success' => "0",'error' => 'No Result Found');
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
    
    
    private function getAllGeneratedTentativeBills() {
        $token_id = $this->_request['access_token'];
        $type = intval($this->_request['type']);
        $user = $this->_request['user'];

        if(!$type)
            $type = '0';

        try {
            if ($user == 'Admin') {
                $admin = $this->checkAdmin($token_id);
                $auth_id = $admin['admin_id'];
                $sql = mysqli_query($this->db, "SELECT b.*, a.corporate_code, c.assessment_code as assessment_code_name, s.service_name FROM tentative_bills `b` left join admins `a` on b.admin_id=a.id left join assessment_codes `c` on b.assessment_code=c.id left join service_types `s` on b.bill_type=s.id WHERE b.admin_id='$auth_id' ORDER BY created_at desc");
            } elseif ($user == 'Taxivaxi') 
            {
                $query = "SELECT b.*, a.corporate_code, a.corporate_name, 
                c.assessment_code as assessment_code_name, s.service_name 
                FROM tentative_bills `b` 
                LEFT JOIN admins `a` ON b.admin_id=a.id 
                LEFT JOIN assessment_codes `c` on b.assessment_code=c.id 
                LEFT JOIN service_types `s` on b.bill_type=s.id ";

                if($type == '0')
                {
                    $query .= "WHERE is_generated_bill = 0 AND is_pi_generated = 0 ORDER BY id DESC";
                }
                if($type == '1')
                {
                    $query .= "WHERE is_pi_generated = 1 AND is_generated_bill = 0 ORDER BY id DESC";
                }
                if($type == '2')
                {
                    $query .= "WHERE is_generated_bill = 1 ORDER BY id DESC";
                }
                
                $sql = mysqli_query($this->db, $query);
            }

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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
    
    public function accountVerifiedBill() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['verify_bill_id'];
        $comment = $this->_request['comment'];
        $user = $this->_request['user'];
        $approve_email = $this->_request['approve_email'];
        
       
        $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        
        try 
        {
          
                
                mysqli_query($this->db, "update bills_offline set account_status = '1',account_verified_at = now(),account_verified_by = '$taxivaxi_agent_id' where id = '$bill_id'");
                
                $query = "INSERT INTO bills_offline_approve_log (bill_offline_id,approver_id, comment)
                VALUES ('$bill_id','$taxivaxi_agent_id', 'Account Verified')";
    
    
                mysqli_query($this->db, $query);
                
                $sql = mysqli_query($this->db,"SELECT * FROM bills_offline WHERE  id =$bill_id and is_deleted = 0 ");
                    
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result = "Bill Id ". $rlt['bill_reference_no'] ." Verifed";
                
                $success = array('success' => "1", 'message' => $result, 'error' => "");
                $this->response($this->json($success), 200);

            
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    public function sendFileEmailContent() {
        $token_id = $this->_request['access_token'];
        $bill_id = $this->_request['reminder_bill_id'];
        $comment = $this->_request['comment'];
        $user = $this->_request['user'];
        
        $company_id = $this->_request['reminder_admin_id'];
        $email_ids = $this->_request['reminder_email_id'];
        $cc_email_ids = $this->_request['cc_reminder_email_id'];
        
        
        $taxivaxi_agent_id = $this->checkTaxivaxiAdmin($token_id);
        
        try 
        {
            
            // mysqli_query($this->db,"UPDATE admins set client_email_ids = '$email_ids' WHERE id = ". $company_id ."");
            mysqli_query($this->db, "update bills_offline set status = '21' where id = '$bill_id'");
            
            $sql = mysqli_query($this->db,"SELECT bills_offline.*,be.entity_name,a.sms_sender_id,a.corporate_name,a.contact_name FROM bills_offline 
            left join admins a on a.id=bills_offline.admin_id
            left join billing_entities be on be.id =bills_offline.billing_entity_id
            WHERE  bills_offline.id =$bill_id and bills_offline.is_deleted = 0 ");
                  
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $rlt['sms_sender_id'];
            $date = $rlt['created'];
            $corporate_name = $rlt['corporate_name'];
            $admin_name = $rlt['contact_name'];
            $billing_period = $rlt['billing_period'];
            $billing_entity_name = $rlt['entity_name'];
            
            $bill_data = $rlt['bill_data'];
            
            $email_ids = explode(",", $email_ids);
            
            $query = "SELECT count(id) AS total,MAX(created) AS last_reminder_date  FROM bills_offline_reminder WHERE bill_offline_id = '$bill_id' AND reminder_type = '1'";
            
            $last_reminder_date ='';
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $no_of_reminder = $rlt['total'] + 1;
                $last_reminder_date = $rlt['last_reminder_date'];
                if($last_reminder_date){
                    $last_reminder_date = date('d M Y H:i', strtotime($last_reminder_date));
                }else{
                    $last_reminder_date = date('d M Y H:i', strtotime($date));
                }
                
            }else{
                $no_of_reminder = 1;
                
            }
            
            $bill_url = $bill_data;

            // URL → local path
            $file_path = $_SERVER['DOCUMENT_ROOT'] . str_replace("https://demo.taxivaxi.com", "", $bill_url);
            

            // foreach($email_ids as $email_id){
                    list($start_date, $end_date) = explode(" - ", $billing_period);

                    $start = new DateTime($start_date);
                    $end = new DateTime($end_date);
                    
                    $start_formatted = $start->format('d M Y');  // Converts to 03 Feb 2025
                    $end_formatted = $end->format('d M Y');
                    $bill_period= $start_formatted . " to " . $end_formatted;
                
                    $mail_subject = $billing_entity_name. " | CoTrav Billing Summary for Approval | " . $start_formatted . " to " . $end_formatted ;
                    $cc ="himanshi.rehani@cotrav.co,billing@cotrav.co";
                    if(!empty($cc_email_ids))
                    $cc.=",".$cc_email_ids;
                    
                        if($sms_sender_id == '1'){
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>Please find attached the MIS / Billing Summary for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges. </p>
                                
                                <p>We kindly request that you review and validate the same at your earliest convenience so that we can raise the Tax Invoice accordingly.</p>
                                
                                
                                <p>Please note that we will raise the invoice once we receive the approval and once the invoice is raised, it will be difficult to change the invoice because the invoice generation process is computerized.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                    
                                    <br><br>
                                    
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>Taxivaxi Corporate</p>
                            </body>
                            </html>
                            ";
                        
                            $this->sendAsyncEmail("sendEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$bill_data);
                        }else if($sms_sender_id == '5'){
                            
                            $m = "
                            <html>
                            <head>
                                <style>
                                    /* Overall font and text settings */
                                    body {
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                        color: #333333;
                                    }
                            
                                    /* Styling for the table */
                                    table {
                                        width: 100%;
                                        border-collapse: collapse;
                                        margin-top: 20px;
                                    }
                            
                                    /* Table header styling */
                                    th {
                                        background-color: #f2f2f2;
                                        padding: 10px;
                                        text-align: left;
                                        font-weight: bold;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table data styling */
                                    td {
                                        padding: 10px;
                                        border: 1px solid #ddd;
                                    }
                            
                                    /* Table row hover effect */
                                    tr:hover {
                                        background-color: #f9f9f9;
                                    }
                            
                                    /* Email body header */
                                    h2 {
                                        font-size: 14px;
                                        color: #333333;
                                        font-weight: bold;
                                    }
                                </style>
                            </head>
                            <body>
                                <p>Dear $admin_name,</p>
                                
                                <p>I hope this email finds you well.</p>
                                
                                <p>Please find attached the MIS / Billing Summary for the period of <strong>" . $bill_period . "</strong> detailing the services rendered and corresponding charges. </p>
                                
                                <p>We kindly request that you review and validate the same at your earliest convenience so that we can raise the Tax Invoice accordingly.</p>
                                
                                
                                <p>Please note that we will raise the invoice once we receive the approval and once the invoice is raised, it will be difficult to change the invoice because the invoice generation process is computerized.</p>
                                
                                <p>If you have any queries which require clarification, please reach out to us at below details: </p>
                                
                                    <ul>
                                    <li>Name: Shekhar Suman</li>
                                    <li>Email ID:shekhar.suman@cotrav.co</li>
                                    <li>Contact Number:7282975519</li>
                                    
                                    </ul>
                                    <br><br>
                                    
                                
                                <p>Your prompt attention to this matter will ensure accurate and timely processing. </p>
                                
                                <br><br>
                                <p>Regards,<br>Billing and Accounts Team</p>
                                <p>CoTrav</p>
                            </body>
                            </html>
                            ";
                            
                            $this->sendAsyncEmail("sendCotravEmail",implode(',', $email_ids), $mail_subject , $m,"", "accounts@cotrav.co",$cc,"",$file_path);
                            // $success = array('success' => "1", 'message' => $file_path, 'error' => "");
                            // $this->response($this->json($success), 200);
                        }
            // }
            
            
            
            
            mysqli_query($this->db, "update bills_offline set last_reminder_type = 1,last_reminder_by = '$taxivaxi_agent_id',last_reminder_remark = '$comment' where id = '$bill_id'");
                
            $query = "INSERT INTO bills_offline_reminder (bill_offline_id,reminder_by, reminder_type,remark)
            VALUES ('$bill_id','$taxivaxi_agent_id',1, '$comment')";
    
    
            mysqli_query($this->db, $query);
                
            
                
            $result = "Reminder has been sent.";
                
            $success = array('success' => "1", 'message' => $result, 'error' => "");
            $this->response($this->json($success), 200);

            
            

        } 
        catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }

    }
    
    private function getOpeningBalanceList()
    {
        try {
            $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
            $currentYear = $this->getCurrentFinancialYear();
    
            $sql = mysqli_query($this->db,"
                SELECT
                    ob.id,
                    ob.admin_id,
                    ob.billing_entity_id,
                    ob.opening_balance,
                    ob.balance,
                    ob.selected_year,
                    ca.corporate_name,
                    be.entity_name
                FROM bill_offline_admin_opening_balance ob
                LEFT JOIN admins ca
                    ON ca.id = ob.admin_id
                LEFT JOIN billing_entities be
                    ON be.id = ob.billing_entity_id
                WHERE ob.selected_year='$currentYear'
                ORDER BY ca.corporate_name ASC, be.entity_name ASC
            ");
    
            $data=array();
    
            while($row=mysqli_fetch_assoc($sql)){
                $data[]=$row;
            }
    
            $response=array(
                "success"=>"1",
                "response"=>$data
            );
    
            $this->response($this->json($response),200);
    
        }catch(Exception $e){
    
            $response=array(
                "success"=>"0",
                "error"=>$e->getMessage()
            );
    
            $this->response($this->json($response),200);
        }
    }
    
    private function updateopeningbalance()
    {
        $performed_by = $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
        $id = isset($this->_request['id']) ? (int) $this->_request['id'] : 0;
        $amount = isset($this->_request['opening_balance']) ? $this->_request['opening_balance'] : null;
        $comment = isset($this->_request['comment']) ? trim($this->_request['comment']) : '';

        if ($id <= 0 || !is_numeric($amount) || $comment === '') {
            $this->response($this->json(array(
                'success' => "0",
                'error' => "A valid ledger, opening balance and edit comment are required."
            )), 200);
        }
        $amount = round((float) $amount, 2);
        $this->ensureOpeningBalanceLogTable();

        try {
            mysqli_begin_transaction($this->db);
            $before_sql = mysqli_query($this->db, "SELECT id,admin_id,billing_entity_id,selected_year,opening_balance,balance FROM bill_offline_admin_opening_balance WHERE id='$id' FOR UPDATE");
            if (!$before_sql || mysqli_num_rows($before_sql) !== 1) throw new Exception("Opening balance ledger not found.");
            $before = mysqli_fetch_assoc($before_sql);
            $updated = mysqli_query($this->db, "
                UPDATE bill_offline_admin_opening_balance
                SET opening_balance = '$amount'
                WHERE id = '$id'
            ");
            if (!$updated || mysqli_affected_rows($this->db) < 0) {
                throw new Exception("Unable to update opening balance: " . mysqli_error($this->db));
            }

            $reconciliation = $this->reconcileOpeningBalanceLedger($id);
            $this->logOpeningBalanceAction($before, 'edited', 'opening_balance', null,
                $before['opening_balance'], $amount, $before['balance'], $reconciliation['closing_balance'],
                $comment, $reconciliation, $performed_by);
            mysqli_commit($this->db);
            $this->response($this->json(array(
                'success' => "1",
                'message' => "Opening balance updated and reconciled successfully.",
                'response' => $reconciliation
            )), 200);
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $this->response($this->json(array(
                'success' => "0",
                'error' => $e->getMessage()
            )), 200);
        }
    }

    private function reconcileopeningbalance()
    {
        $performed_by = $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
        $id = isset($this->_request['id']) ? (int) $this->_request['id'] : 0;
        $comment = isset($this->_request['comment']) ? trim($this->_request['comment']) : '';

        if ($id <= 0 || $comment === '') {
            $this->response($this->json(array(
                'success' => "0",
                'error' => "A valid opening balance ledger and reconciliation comment are required."
            )), 200);
        }
        $this->ensureOpeningBalanceLogTable();

        try {
            mysqli_begin_transaction($this->db);
            $before_sql = mysqli_query($this->db, "SELECT id,admin_id,billing_entity_id,selected_year,opening_balance,balance FROM bill_offline_admin_opening_balance WHERE id='$id' FOR UPDATE");
            if (!$before_sql || mysqli_num_rows($before_sql) !== 1) throw new Exception("Opening balance ledger not found.");
            $before = mysqli_fetch_assoc($before_sql);
            $reconciliation = $this->reconcileOpeningBalanceLedger($id);
            $this->logOpeningBalanceAction($before, 'reconciled', 'manual_reconciliation', null,
                $before['opening_balance'], $before['opening_balance'], $before['balance'],
                $reconciliation['closing_balance'], $comment, $reconciliation, $performed_by);
            mysqli_commit($this->db);

            $this->response($this->json(array(
                'success' => "1",
                'message' => "Balance reconciled successfully.",
                'response' => $reconciliation
            )), 200);
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $this->response($this->json(array(
                'success' => "0",
                'error' => $e->getMessage()
            )), 200);
        }
    }

    private function clientledger()
    {
        $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
        $financialYear = isset($this->_request['financial_year']) && is_numeric($this->_request['financial_year'])
            ? (int) $this->_request['financial_year']
            : $this->getCurrentFinancialYear();
        $clientId = isset($this->_request['client_id']) ? (int) $this->_request['client_id'] : 0;
        $entityId = isset($this->_request['billing_entity_id']) ? (int) $this->_request['billing_entity_id'] : 0;
        $start = sprintf('20%02d-04-01 00:00:00', $financialYear);
        $end = sprintf('20%02d-04-01 00:00:00', ($financialYear + 1) % 100);
        $filters = "";
        if ($clientId > 0) $filters .= " AND a.id = '$clientId'";
        if ($entityId > 0) $filters .= " AND be.id = '$entityId'";

        try {
            $receiptAdjustment=$this->clientReceiptAdjustmentExpressions();
            $unbilledInvoiceSql=$this->clientLedgerUnbilledInvoiceSql($start,$end);
            $query = "
                SELECT
                    ob.id AS ledger_id,
                    a.id AS client_id,
                    be.id AS billing_entity_id,
                    '$financialYear' AS selected_year,
                    a.corporate_name,
                    be.entity_name,
                    COALESCE(ob.opening_balance, 0) AS opening_balance,
                    COALESCE(ub.unbilled_not_sent_amount, 0) AS unbilled_not_sent_amount,
                    COALESCE(bt.unbilled_sent_amount, 0) AS unbilled_sent_amount,
                    COALESCE(bt.verified_not_raised_amount, 0) AS verified_not_raised_amount,
                    COALESCE(bt.bills_raised_amount, 0) AS bills_raised_amount,
                    COALESCE(rt.receipt_total, 0) AS client_receipt_amount,
                    COALESCE(ob.opening_balance, 0)
                        + COALESCE(ub.unbilled_not_sent_amount, 0)
                        + COALESCE(bt.unbilled_sent_amount, 0)
                        + COALESCE(bt.verified_not_raised_amount, 0)
                        + COALESCE(bt.bills_raised_amount, 0)
                        - COALESCE(rt.receipt_total, 0) AS closing_balance
                FROM admins a
                INNER JOIN billing_entities be ON be.admin_id = a.id AND be.is_deleted = 0
                LEFT JOIN bill_offline_admin_opening_balance ob
                    ON ob.admin_id = a.id
                    AND ob.billing_entity_id = be.id
                    AND ob.selected_year = '$financialYear'
                LEFT JOIN (
                    SELECT admin_id, billing_entity_id,
                        SUM(CASE WHEN status = 0 AND COALESCE(is_tax_invoice,0) <> 2 THEN bill_amount ELSE 0 END) AS unbilled_sent_amount,
                        SUM(CASE WHEN status = 1 AND COALESCE(is_tax_invoice,0) <> 2 THEN bill_amount ELSE 0 END) AS verified_not_raised_amount,
                        SUM(CASE WHEN is_tax_invoice = 2 THEN bill_amount ELSE 0 END) AS bills_raised_amount
                    FROM bills_offline
                    WHERE is_deleted = 0
                      AND system_generated = 0
                      AND (
                          (is_tax_invoice = 2 AND bill_date >= '$start' AND bill_date < '$end')
                          OR
                          (status IN (0,1) AND COALESCE(is_tax_invoice,0) <> 2
                              AND created >= '$start' AND created < '$end')
                      )
                    GROUP BY admin_id, billing_entity_id
                ) bt ON bt.admin_id = a.id AND bt.billing_entity_id = be.id
                LEFT JOIN (
                    SELECT admin_id,billing_entity_id,SUM(amount) unbilled_not_sent_amount
                    FROM ($unbilledInvoiceSql) unbilled_invoices
                    GROUP BY admin_id,billing_entity_id
                ) ub ON ub.admin_id=a.id AND ub.billing_entity_id=be.id
                LEFT JOIN (
                    SELECT client_id, billing_entity_id,
                        SUM(amount_received
                            - COALESCE(opening_balance_amount,0) - {$receiptAdjustment['opening_tds']} - {$receiptAdjustment['opening_other']}) AS receipt_total
                    FROM client_receipts
                    WHERE status <> 'cancelled'
                      AND transaction_date >= '$start' AND transaction_date < '$end'
                    GROUP BY client_id, billing_entity_id
                ) rt ON rt.client_id = a.id AND rt.billing_entity_id = be.id
                WHERE a.is_deleted = 0 $filters
                ORDER BY a.corporate_name ASC, be.entity_name ASC
            ";
            $sql = mysqli_query($this->db, $query);
            if (!$sql) throw new Exception(mysqli_error($this->db));

            $rows = array();
            $totals = array(
                'opening_balance' => 0,
                'unbilled_not_sent_amount' => 0,
                'unbilled_sent_amount' => 0,
                'verified_not_raised_amount' => 0,
                'bills_raised_amount' => 0,
                'client_receipt_amount' => 0,
                'closing_balance' => 0
            );
            while ($row = mysqli_fetch_assoc($sql)) {
                foreach ($totals as $field => $value) $totals[$field] += (float) $row[$field];
                $rows[] = $row;
            }

            $this->response($this->json(array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'financial_year' => sprintf('20%02d-%02d', $financialYear, ($financialYear + 1) % 100),
                    'rows' => $rows,
                    'totals' => $totals
                )
            )), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success'=>"0", 'error'=>$e->getMessage())), 200);
        }
    }


    public function createCombineBillingWiseNewBillHTML($rlt2,$rlt,$flightdatas)
    {
        $services = $rlt['services'];
        $bill_date = $rlt['bill_date'];
        if($rlt['payment_date']){
            $due_date = $rlt['payment_date'];
        }else{
            $due_date = date('Y-m-d', strtotime($bill_date . ' +30 days'));
        }
        
        if (!empty($rlt['billing_period'])) {
            $dates = explode(' - ', $rlt['billing_period']);
            $start_date = date('d/m/Y', strtotime($dates[0]));
            $end_date = date('d/m/Y', strtotime($dates[1]));
            
            $billing_period =  $start_date . ' to ' . $end_date;
        }
        
        $totalAmount = $rlt2['sub_total'];
        
        $totawrd = $this->numberToWords($totalAmount);
        
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>'.$rlt['head'].'</title>
            <style>
            .page-break {
                page-break-after: always;
            }
            </style>
        </head>
        <body style="font-family: Arial;">
            <table width="100%" cellspacing="0" cellpadding="1" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;">
                <tr>
                    <td style="padding:5px;text-align:center;">
                        <span style="text-align:center;font-size:14px;font-weight:bold;padding-left:130px">'.$rlt['head'].'<span>
                        <span style="float:right;font-size:11px;font-weight:normal;">ORIGINAL FOR RECIPIENT</span>
                    </td>
                    
                </tr>
            </table>
            <table width="100%" cellspacing="0" cellpadding="3" style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;height:180px" >
                <tr>
                    <td width="50%">
                        <table>
                            <tr>
                                <td width="10%">
                                    <table>
                                        <tr>
                                            <td rowspan="7">
                                                <img src="https://corporate.taxivaxi.com/images/300x300%20bai%20logo.png" alt="BAI Logo" width="120" height="120">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="40%">
                                    <table>
                                        <tr>
                                            <td style="font-weight:bold">BAI INFOSOLUTIONS PRIVATE LIMITED</td>
                                        </tr>
                                        <tr>
                                            <td style="font-weight:bold;font-size:14px;">GSTIN ' .$rlt['gst_id']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_1']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_2']. '</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">' .$rlt['address_3']. '</td>
                                        </tr>
                                        <!--<tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Mobile</span> 9625541655</td>
                                        </tr>-->
                                        <tr>
                                            <td style="font-size:14px;"><span style="font-weight:bold;">Email</span> accounts@cotrav.co</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" style="border-left:2px solid black;">
                        
                        <table style="width:103%;margin-left:-1.5%;margin-top:-18%;height:100px;">   
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;border-bottom:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice #
                                                <span>:' . (!empty($rlt2['bill_reference_no']) ? $rlt2['bill_reference_no'] : '') . ' <span>
                                            </td>
                                            <td style="border-bottom:2px solid black;width:50%;font-size:14px;font-weight:bold;">
                                                Invoice Date
                                                <span>: ' . (!empty($rlt['bill_date']) ? date('M d, Y', strtotime($rlt['bill_date'])) : '') . '<span>
                                            </td>
                                        </tr>
                                    
                                        <tr>
                                
                                            <td style="padding-left:5px;border-right:2px solid black;height:50px;width:50%;font-size:14px;font-weight:bold;">
                                                Place Of Supply 
                                                <span>: ' . (!empty($rlt['entity_state_id']) ? $rlt['entity_state_id'] : '') . '-' . (!empty($rlt['billing_state_name']) ? $rlt['billing_state_name'] : '') . '<span>
                                            </td>
                                            <td style="width:50%;font-size:14px;font-weight:bold;">';
                                            // if($rlt['admin_id'] != '84' ){
                                            //     $html .='Due Date <span>:  ' . (!empty($due_date) ? date('M d, Y', strtotime($due_date)) : '') . ' <span>';
                                            // }
                                           $html .=' </td>
                                        </tr>
                                        
                                   
                                        
                                   
                            
                                
                        </table>       
                            
                        
                    </td>
                </tr>
            </table>
            <table style="margin-right:1%;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td style="width:25%;border-top:2px solid black;border-right:2px solid black;">
                        <table>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Client Details:</td>
                            </tr>
                            
                            <tr>
                                <td style="font-weight:bold;">' . (!empty($rlt['billing_entity_name']) && $rlt['billing_entity_name']!= 'NA' ? $rlt['billing_entity_name'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">' . (!empty($rlt['billing_entity_gst']) && $rlt['billing_entity_gst'] != 'NA' ? 'GST ' . $rlt['billing_entity_gst'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;font-weight:bold;">Billing address:</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_1']) ? $rlt['billing_entity_adddress_1'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_2']) && $rlt['billing_entity_adddress_2'] != 'NA' ? $rlt['billing_entity_adddress_2'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_adddress_3']) && $rlt['billing_entity_adddress_3'] != 'NA' ? $rlt['billing_entity_adddress_3'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">Ph. ' . (!empty($rlt['billing_entity_contact_no']) && $rlt['billing_entity_contact_no'] != 'NA' ? $rlt['billing_entity_contact_no'] : '') . '</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">' . (!empty($rlt['billing_entity_contact_email']) && $rlt['billing_entity_contact_email'] != 'NA' ? $rlt['billing_entity_contact_email'] : '') . '</td>
                            </tr>
                        </table>
                    </td>
                    <td width="25%">
                        <table style="width:101.8%;padding-left:5px;margin-left:-0.8%;margin-top:-90px;border-top:2px solid black;height:300px" >
                            <tr>
                                <td>
                                    <div style="width:100%;margin-top:-140px;" >
                                        <span style="font-size:14px;font-weight:bold;">Service Period:</span><br>
                                        <span style="font-size:14px;">' . (!empty($billing_period) ? $billing_period : '') . '</span><br>
                                        
                                    </div>
                                </td>
                            </tr>
                           
                       
                        </table>
                    </td>
                </tr>
            </table>
            <table style="border-top:2px solid black;border-left:2px solid black;border-right:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <thead>
                    <tr>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Sr No.</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Service Type</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">SAC Code</th>
                        <th style="padding:10px 2px;text-align:left;font-size:12px;font-weight:normal;border-right:2px solid black;">Subject</th>
                        <th style="padding:10px 2px;text-align:center;font-size:12px;font-weight:normal;border-right:2px solid black;">No. Of Bookings</th>';
                        if($rlt2['invoice_type'] == '1'){
                            $html .='<th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal;border-right:2px solid black;">Taxable Amount</th>';
                        }
                        $html .='<th style="padding:10px 2px;text-align:right;font-size:12px;font-weight:normal">Amount</th>
                    </tr>
                </thead>
                <tbody>';
                    if($rlt2['invoice_type'] == '1'){
                        foreach($flightdatas as $i => $flightdata){
                        
                            $html .='<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . ($i + 1) . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($flightdata['service']) && $flightdata['service']!= 'NA' ? $flightdata['service'] : 'NA') . ' Service</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($flightdata['sac_code']) && $flightdata['sac_code']!= 'NA' ? $flightdata['sac_code'] : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($flightdata['subject']) && $flightdata['subject']!= 'NA' ? nl2br(htmlspecialchars($flightdata['subject'])) : 'NA') . '</td>
                                <td style="text-align:center;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $flightdata['no_of_bookings'] .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($flightdata['taxable_amount'], 2, '.', ',').'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;">'.number_format($flightdata['taxable_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }
                       
                    }else{
                        foreach($flightdatas as $i => $flightdata){
                            $html .='<tr style="border-bottom:2px solid black;">
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . ($i + 1) . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($flightdata['service']) && $flightdata['service']!= 'NA' ? $flightdata['service_name'] : 'NA') . ' Service</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($flightdata['sac_code']) && $flightdata['sac_code']!= 'NA' ? $flightdata['sac_code'] : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">' . (!empty($flightdata['subject']) && $flightdata['subject']!= 'NA' ? nl2br(htmlspecialchars($flightdata['subject'])) : 'NA') . '</td>
                                <td style="text-align:left;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'. $flightdata['no_of_bookings'] .'</td>
                                <td style="text-align:right;font-size:14px;padding:20px 2px;border-top:2px solid black;border-right:2px solid black;">'.number_format($flightdata['reimbursement_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }
                        
                    }
                    
                    if($rlt2['invoice_type'] == '1'){
                    
                        $html.='<tr></tr>
                        
                        <tr>
                            <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Sub Total</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['taxable_amount'], 2, '.', ',').'</td>
                        </tr>
                        
                        <tr>
                            <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Taxable Amount</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;">'.number_format($rlt2['taxable_amount'], 2, '.', ',').'</td>
                            <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;"></td>
                        
                        </tr>';
                        
                        if($rlt['igst_amount'] > 0){
                            $html .= '<tr>
                                <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">IGST @ '. $rlt['igst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['igst_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }else if($rlt['cgst_amount'] > 0 || $rlt['sgst_amount'] > 0){
                            $html .= '<tr>
                                <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">CGST @ '. $rlt['cgst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['cgst_amount'], 2, '.', ',').'</td>
                            </tr>
                            <tr>
                                <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">SGST @ '. $rlt['cgst_percentage'] .'</td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['cgst_amount'], 2, '.', ',').'</td>
                            </tr>';
                        }else{
                            if($rlt['entity_state_id'] == $rlt['gst_code']){
                                $html .= '<tr>
                                    <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">CGST @ '. $rlt['cgst_percentage'] .'</td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['cgst_amount'], 2, '.', ',').'</td>
                                </tr>
                                <tr>
                                    <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">SGST @ '. $rlt['cgst_percentage'] .'</td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['cgst_amount'], 2, '.', ',').'</td>
                                </tr>';
                            }else{
                                $html .= '<tr>
                                    <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:14px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">IGST @ '. $rlt['igst_percentage'] .'</td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                                    <td style="font-weight:bold;font-size:14px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['igst_amount'], 2, '.', ',').'</td>
                                </tr>';
                            }
                        }
                    }
                   
                    $html .= '<tr>
                        <td colspan="'. $rlt2['colspan'] .'" style="font-weight:bold;font-size:15px;text-align:left;padding:10px;border-top:2px solid black;border-right:2px solid black;">Total Amount</td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;border-right:2px solid black;"></td>
                        <td style="font-weight:bold;font-size:15px;text-align:right;padding:10px;border-top:2px solid black;">'.number_format($rlt2['sub_total'], 2, '.', ',').'</td>
                    </tr>
                    <tr>
                        <td colspan="8" style="font-size:14px;padding:10px;border-top:2px solid black;">Total Amount (in words) : '.$totawrd.' </td>
                    </tr>
                </tbody>
            </table>
            <table style="border:2px solid black;" width="100%" cellspacing="0" cellpadding="3" >
                <tr>
                    <td width="60%">
                        <table>
                            <tr>
                                <td width="80%">
                                    <table>
                                        <tr>
                                            <td colspan="2" style="font-size:14px;font-weight:bold;">Bank Details</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Beneficiary Name</td>
                                            <td style="font-size:12px;font-weight:bold;">BAI Infosolutions Private Limited </td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Bank Name</td>
                                            <td style="font-size:12px;font-weight:bold;">ICICI Bank</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Account Number</td>
                                            <td style="font-size:12px;font-weight:bold;">555705000060</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">IFSC</td>
                                            <td style="font-size:12px;font-weight:bold;">ICIC0005557</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:12px;">Branch</td>
                                            <td style="font-size:12px;font-weight:bold;">Gurgaon-Sector 38</td>
                                        </tr>
                                        
                                    </table>
                                </td>
                                <td width="20%">
                                    <table>
                                        <tr>
                                            <td width="100%" style="font-size:12px;font-weight:bold;text-align:center"></td>
                                        </tr>
                                        <tr>
                                            <td width="100%" rowspan="4">
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="40%" style="border-left:2px solid black;">
                        <table >
                            <tr>
                                <td style="font-size:12px;"><span style="float:right;">For BAI INFOSOLUTIONS PVT. LTD.</span></td>
                            </tr>
                        </table>
                        <table style="margin-top:20%;">
                            <tr><td style="font-size:12px;"><span style="float:right;">Authorized Signatory</span></td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>';

        return $html;
    }
    
    private function creditNoteTables()
    {
        if (!mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS client_credit_notes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,bill_offline_id BIGINT UNSIGNED NOT NULL,credit_note_number VARCHAR(100) NOT NULL,
            credit_note_date DATE NOT NULL,invoice_number VARCHAR(255) NOT NULL,note_type ENUM('taxable','reimbursement','both') NOT NULL DEFAULT 'both',
            taxable_amount DECIMAL(15,2) NOT NULL DEFAULT 0,reimbursement_amount DECIMAL(15,2) NOT NULL DEFAULT 0,gst_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
            total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,reason TEXT,pdf_url VARCHAR(500),created_by BIGINT UNSIGNED NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),UNIQUE KEY uq_credit_note_number(credit_note_number),KEY idx_credit_bill(bill_offline_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new Exception(mysqli_error($this->db));
        }
        if (!mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS client_credit_note_services (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,credit_note_id BIGINT UNSIGNED NOT NULL,service_type_id BIGINT UNSIGNED NULL,service_name VARCHAR(150) NOT NULL,
            credit_type ENUM('taxable','reimbursement') NOT NULL DEFAULT 'taxable',quantity DECIMAL(12,2) NOT NULL DEFAULT 1,sac_code VARCHAR(30) NULL,
            taxable_amount DECIMAL(15,2) NOT NULL DEFAULT 0,reimbursement_amount DECIMAL(15,2) NOT NULL DEFAULT 0,gst_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
            cgst_amount DECIMAL(15,2) NOT NULL DEFAULT 0,sgst_amount DECIMAL(15,2) NOT NULL DEFAULT 0,igst_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
            PRIMARY KEY(id),KEY idx_credit_note(credit_note_id),KEY idx_credit_service_type(service_type_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new Exception(mysqli_error($this->db));
        }
        $serviceTypeColumn = mysqli_query($this->db, "SHOW COLUMNS FROM client_credit_note_services LIKE 'service_type_id'");
        if ($serviceTypeColumn && !mysqli_num_rows($serviceTypeColumn) && !mysqli_query($this->db, "ALTER TABLE client_credit_note_services ADD service_type_id BIGINT UNSIGNED NULL AFTER credit_note_id, ADD KEY idx_credit_service_type(service_type_id)")) {
            throw new Exception(mysqli_error($this->db));
        }
        $creditTypeColumn = mysqli_query($this->db, "SHOW COLUMNS FROM client_credit_note_services LIKE 'credit_type'");
        if ($creditTypeColumn && !mysqli_num_rows($creditTypeColumn) && !mysqli_query($this->db, "ALTER TABLE client_credit_note_services ADD credit_type ENUM('taxable','reimbursement') NOT NULL DEFAULT 'taxable' AFTER service_name")) {
            throw new Exception(mysqli_error($this->db));
        }
        $serviceColumns=array(
            'quantity'=>"DECIMAL(12,2) NOT NULL DEFAULT 1 AFTER credit_type",
            'sac_code'=>"VARCHAR(30) NULL AFTER quantity",
            'cgst_amount'=>"DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER gst_amount",
            'sgst_amount'=>"DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER cgst_amount",
            'igst_amount'=>"DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER sgst_amount"
        );
        foreach ($serviceColumns as $column=>$definition) {
            $columnResult=mysqli_query($this->db,"SHOW COLUMNS FROM client_credit_note_services LIKE '$column'");
            if (!$columnResult) throw new Exception(mysqli_error($this->db));
            if (!mysqli_num_rows($columnResult) && !mysqli_query($this->db,"ALTER TABLE client_credit_note_services ADD $column $definition")) throw new Exception(mysqli_error($this->db));
        }
        if (!mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS client_credit_note_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,credit_note_id BIGINT UNSIGNED NOT NULL,bill_offline_id BIGINT UNSIGNED NOT NULL,
            action VARCHAR(30) NOT NULL,action_by BIGINT UNSIGNED NOT NULL,details LONGTEXT,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),KEY idx_credit_note_log(credit_note_id),KEY idx_credit_bill_log(bill_offline_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new Exception(mysqli_error($this->db));
        }
    }

    private function creditNoteBill($billId, $lock = false)
    {
        $billId = (int)$billId;
        $q = mysqli_query($this->db, "SELECT b.*,a.corporate_name,
            be.entity_name,be.billing_company_name client_company_name,be.gst_id client_gst_id,be.address_1 client_address_1,be.address_2 client_address_2,be.address_3 client_address_3,
            tbe.billing_company_name taxivaxi_company_name,tbe.gst_id taxivaxi_gst_id,tbe.pan_no taxivaxi_pan_no,tbe.cin_number taxivaxi_cin_number,
            tbe.address_1 taxivaxi_address_1,tbe.address_2 taxivaxi_address_2,tbe.address_3 taxivaxi_address_3,
            (SELECT bank_name FROM taxivaxi_bank_accounts WHERE is_active=1 ORDER BY id DESC LIMIT 1) taxivaxi_bank_name,
            (SELECT beneficiary_name FROM taxivaxi_bank_accounts WHERE is_active=1 ORDER BY id DESC LIMIT 1) taxivaxi_beneficiary_name,
            (SELECT account_number FROM taxivaxi_bank_accounts WHERE is_active=1 ORDER BY id DESC LIMIT 1) taxivaxi_account_number,
            (SELECT ifsc_code FROM taxivaxi_bank_accounts WHERE is_active=1 ORDER BY id DESC LIMIT 1) taxivaxi_ifsc_code
            FROM bills_offline b LEFT JOIN admins a ON a.id=b.admin_id LEFT JOIN billing_entities be ON be.id=b.billing_entity_id
            LEFT JOIN taxivaxi_billing_entities tbe ON tbe.id=b.taxivaxi_billing_entity
            WHERE b.id='$billId' AND b.is_deleted=0 AND b.status IN(2,3,4)" . ($lock ? " FOR UPDATE" : ""));
        if (!$q || !mysqli_num_rows($q)) throw new Exception("Unpaid, Partial or Paid bill not found.");
        return mysqli_fetch_assoc($q);
    }

    private function creditNoteServices($billId)
    {
        $billId = (int)$billId;
        $query = mysqli_query($this->db, "SELECT bos.service_type service_type_id,st.service_name,st.sac_code,COALESCE(bos.no_of_bookings,1) quantity,
                COALESCE(bos.taxable_amount,0) taxable_amount,COALESCE(bos.reimbursement_amount,0) reimbursement_amount,
                COALESCE(bos.cgst_amount,0)+COALESCE(bos.sgst_amount,0)+COALESCE(bos.igst_amount,0) gst_amount,
                COALESCE(bos.cgst_amount,0) cgst_amount,COALESCE(bos.sgst_amount,0) sgst_amount,COALESCE(bos.igst_amount,0) igst_amount,
                COALESCE(bos.cgst_tax,0) cgst_tax,COALESCE(bos.sgst_tax,0) sgst_tax,COALESCE(bos.igst_tax,0) igst_tax,
                COALESCE(used.taxable_amount,0) used_taxable,COALESCE(used.reimbursement_amount,0) used_reimbursement,COALESCE(used.gst_amount,0) used_gst
            FROM bills_offline_services bos
            INNER JOIN service_types st ON st.id=bos.service_type
            LEFT JOIN (
                SELECT cns.service_type_id,SUM(cns.taxable_amount) taxable_amount,SUM(cns.reimbursement_amount) reimbursement_amount,SUM(cns.gst_amount) gst_amount
                FROM client_credit_note_services cns INNER JOIN client_credit_notes cn ON cn.id=cns.credit_note_id
                WHERE cn.bill_offline_id='$billId' GROUP BY cns.service_type_id
            ) used ON used.service_type_id=bos.service_type
            WHERE bos.bill_offline_id='$billId' AND bos.is_deleted=0 ORDER BY st.service_name");
        if (!$query) throw new Exception(mysqli_error($this->db));
        $result = array();
        while ($row = mysqli_fetch_assoc($query)) {
            $result[] = array(
                'service_type_id'=>(int)$row['service_type_id'],
                'service_name'=>$row['service_name'],
                'sac_code'=>$row['sac_code'],'quantity'=>(float)$row['quantity'],
                'cgst_amount'=>(float)$row['cgst_amount'],'sgst_amount'=>(float)$row['sgst_amount'],'igst_amount'=>(float)$row['igst_amount'],
                'cgst_tax'=>$row['cgst_tax'],'sgst_tax'=>$row['sgst_tax'],'igst_tax'=>$row['igst_tax'],
                'taxable_amount'=>max(0,round((float)$row['taxable_amount']-(float)$row['used_taxable'],2)),
                'reimbursement_amount'=>max(0,round((float)$row['reimbursement_amount']-(float)$row['used_reimbursement'],2)),
                'gst_amount'=>max(0,round((float)$row['gst_amount']-(float)$row['used_gst'],2))
            );
        }
        return $result;
    }

    private function creditNoteHistory($billId)
    {
        $billId=(int)$billId; $notes=array(); $noteIds=array();
        $query=mysqli_query($this->db,"SELECT cn.*,ta.username created_by_name
            FROM client_credit_notes cn LEFT JOIN taxivaxi_admins ta ON ta.id=cn.created_by
            WHERE cn.bill_offline_id='$billId' ORDER BY cn.created_at DESC,cn.id DESC");
        if (!$query) throw new Exception(mysqli_error($this->db));
        while ($row=mysqli_fetch_assoc($query)) {
            $row['services']=array(); $row['logs']=array();
            $notes[(int)$row['id']]=$row; $noteIds[]=(int)$row['id'];
        }
        if (!count($noteIds)) return array();
        $ids=implode(',',$noteIds);
        $services=mysqli_query($this->db,"SELECT * FROM client_credit_note_services WHERE credit_note_id IN($ids) ORDER BY id");
        if (!$services) throw new Exception(mysqli_error($this->db));
        while ($row=mysqli_fetch_assoc($services)) $notes[(int)$row['credit_note_id']]['services'][]=$row;
        $logs=mysqli_query($this->db,"SELECT l.id,l.credit_note_id,l.action,l.details,l.created_at,l.action_by,ta.username action_by_name
            FROM client_credit_note_logs l LEFT JOIN taxivaxi_admins ta ON ta.id=l.action_by
            WHERE l.bill_offline_id='$billId' AND l.credit_note_id IN($ids) ORDER BY l.created_at DESC,l.id DESC");
        if (!$logs) throw new Exception(mysqli_error($this->db));
        while ($row=mysqli_fetch_assoc($logs)) {
            $row['details']=json_decode($row['details'],true);
            $notes[(int)$row['credit_note_id']]['logs'][]=$row;
        }
        return array_values($notes);
    }

    private function creditNotePdf($note, $bill, $rows)
    {
        $pages = array();
        if ((float)$note['taxable_amount'] > 0) $pages[] = array('field'=>'taxable_amount','gst'=>true,'invoice'=>$bill['tax_invoice_id']);
        if ((float)$note['reimbursement_amount'] > 0) $pages[] = array('field'=>'reimbursement_amount','gst'=>false,'invoice'=>$bill['reimbursement_invoice_id']);
        if (!count($pages)) throw new Exception('Credit Note does not contain an eligible amount.');

        $escape=function($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');};
        $money=function($value){return number_format((float)$value,2,'.',',');};
        $sellerName=!empty($bill['taxivaxi_company_name'])?$bill['taxivaxi_company_name']:'BAI Infosolutions Private Limited';
        $clientName=!empty($bill['client_company_name'])?$bill['client_company_name']:(!empty($bill['entity_name'])?$bill['entity_name']:$bill['corporate_name']);
        $sellerAddress=implode('<br>',array_map($escape,array_filter(array($bill['taxivaxi_address_1'],$bill['taxivaxi_address_2'],$bill['taxivaxi_address_3']))));
        $clientAddress=implode('<br>',array_map($escape,array_filter(array($bill['client_address_1'],$bill['client_address_2'],$bill['client_address_3']))));
        $creditNoteCin=!empty($note['cin_number'])?$note['cin_number']:$bill['taxivaxi_cin_number'];
        $bankName='ICICI BANK';
        $beneficiary='BAI INFOSOLUTIONS PRIVATE LIMITED';
        $accountNumber='555705000060';
        $ifsc='ICIC0005557';

        $html='<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page{size:A4;margin:9mm 11mm 12mm}
            *{box-sizing:border-box}html,body{margin:0;padding:0;color:#111;font-family:Arial,Helvetica,sans-serif;font-size:12.5px;line-height:1.4}
            .cn-page{min-height:273mm;position:relative;padding-bottom:27mm;page-break-after:always}.cn-page:last-child{page-break-after:auto}
            .cn-top{border-collapse:collapse;table-layout:fixed;width:100%}.cn-logo{height:31mm;padding-left:1mm;text-align:left;vertical-align:middle;width:60%}.cn-logo img{display:block;height:27mm;margin:0;width:27mm;object-fit:contain}
            .cn-registration{font-size:12.5px;line-height:1.45;padding:0 1mm 3mm 0;text-align:right;vertical-align:bottom;white-space:nowrap;width:40%}.cn-registration b{font-weight:700}
            .cn-brand-line{height:3mm;background:#d82451;background:-webkit-linear-gradient(left,#65245e 0%,#ef2850 64%,#ffc30b 100%);border-radius:2px}
            .cn-document{border:1px solid #222;border-collapse:collapse;margin-top:5mm;table-layout:fixed;width:100%}
            .cn-document th,.cn-document td{border:1px solid #333}.cn-title{font-size:13.5px;font-weight:700;line-height:8mm;text-align:center}
            .cn-party{border-right:0!important;font-size:12.5px;height:53mm;padding:5mm 3mm 3mm 2mm;vertical-align:top}.cn-seller{font-size:12.5px;font-weight:700;line-height:1.5;margin-bottom:7mm;text-align:left}
            .cn-party-grid{border:0;border-collapse:collapse;font-size:12.5px;width:100%}.cn-party-grid td{border:0;padding:0 0 5mm;vertical-align:top}.cn-party-label{font-weight:700;width:34%}.cn-party-value{font-weight:700}
            .cn-meta{border-left:0!important;font-size:12.5px;font-weight:700;line-height:1.55;padding:4mm 4mm 2mm 0;text-align:right;vertical-align:top}.cn-meta div{letter-spacing:.05px;margin-bottom:.7mm;white-space:nowrap}.cn-meta div:last-child{margin-bottom:0}
            .cn-items{border-collapse:collapse;table-layout:fixed;width:100%}.cn-items th,.cn-items td{border:1px solid #555;padding:1.8mm 2mm}.cn-items th{font-size:12.5px;font-weight:700;height:14mm;line-height:1.3;text-align:center;vertical-align:middle}
            .cn-items td{font-size:12.5px;height:8mm;line-height:1.35}.cn-items .particular{font-weight:700}.cn-items .center{text-align:center}.cn-items .number{text-align:right}.cn-items .filler td{height:8mm}
            .cn-items .summary-label{font-weight:700}.cn-items .net td{font-size:12.5px;font-weight:700}.cn-sign{border:1px solid #333;border-collapse:collapse;width:100%}.cn-sign td{font-size:12.5px;height:34mm;padding:2mm 3mm;vertical-align:top}.cn-signatory{display:block;margin-top:21mm}
            .cn-bank{border-collapse:collapse;margin:7mm 0 0 2mm;width:64%}.cn-bank td{font-size:11.5px;padding:.6mm 0;vertical-align:top}.cn-bank td:first-child{width:44%}.cn-bank td:last-child{font-weight:500}
            .cn-footer{bottom:0;left:2mm;position:absolute;right:2mm}.cn-footer-line{height:2mm;background:#d82451;background:-webkit-linear-gradient(left,#65245e 0%,#ef2850 64%,#ffc30b 100%)}.cn-footer-address{font-size:11.5px;line-height:1.4;padding:1.5mm 0 0;text-align:left}
        </style></head><body>';
        foreach ($pages as $index => $page) {
            $body=''; $amount=0; $gst=0; $cgst=0; $sgst=0; $igst=0; $cgstRate=0; $sgstRate=0; $igstRate=0; $sacCodes=array();
            $serviceCount=0;
            foreach ($rows as $row) {
                $value=(float)$row[$page['field']]; if ($value<=0) continue;
                $serviceCount++;
                $amount+=$value;
                if ($page['gst']) {
                    $gst+=(float)$row['gst_amount']; $cgst+=(float)$row['cgst_amount']; $sgst+=(float)$row['sgst_amount']; $igst+=(float)$row['igst_amount'];
                    $cgstRate=max($cgstRate,(float)$row['cgst_tax']); $sgstRate=max($sgstRate,(float)$row['sgst_tax']); $igstRate=max($igstRate,(float)$row['igst_tax']);
                }
                if (!empty($row['sac_code'])) $sacCodes[]=$row['sac_code'];
                $reimbursement=$page['field']==='reimbursement_amount'?$value:0; $taxable=$page['field']==='taxable_amount'?$value:0;
                $body.='<tr><td class="particular">'.$escape($row['service_name']).'</td>'
                    .'<td class="center">'.number_format(max(1,(float)$row['quantity']),0).'</td>'
                    .'<td class="number">'.($reimbursement?$money($reimbursement):'-').'</td>'
                    .'<td class="number">'.($taxable?$money($taxable):'-').'</td>'
                    .'<td class="number">'.$money($value).'</td></tr>';
            }
            for ($filler=$serviceCount;$filler<3;$filler++) $body.='<tr class="filler"><td></td><td></td><td></td><td></td><td></td></tr>';
            $taxRows='';
            if ($page['gst'] && $cgst>0) $taxRows.='<tr><td colspan="4" class="summary-label">CGST'.($cgstRate?' @ '.rtrim(rtrim(number_format($cgstRate,2,'.',''),'0'),'.').'%':'').'</td><td class="number">'.$money($cgst).'</td></tr>';
            if ($page['gst'] && $sgst>0) $taxRows.='<tr><td colspan="4" class="summary-label">SGST'.($sgstRate?' @ '.rtrim(rtrim(number_format($sgstRate,2,'.',''),'0'),'.').'%':'').'</td><td class="number">'.$money($sgst).'</td></tr>';
            if ($page['gst'] && $igst>0) $taxRows.='<tr><td colspan="4" class="summary-label">IGST'.($igstRate?' @ '.rtrim(rtrim(number_format($igstRate,2,'.',''),'0'),'.').'%':'').'</td><td class="number">'.$money($igst).'</td></tr>';
            if ($page['gst'] && !$taxRows && $gst>0) $taxRows.='<tr><td colspan="4" class="summary-label">GST</td><td class="number">'.$money($gst).'</td></tr>';
            $sac=implode(', ',array_unique($sacCodes)); $invoice=$page['invoice']?$page['invoice']:$note['invoice_number'];
            $summaryLabel=$page['gst']?'Taxable Amount':'Reimbursement Amount';
            $summaryReimbursement=$page['gst']?'-':$money($amount);
            $summaryTaxable=$page['gst']?$money($amount):'-';
            $html.='<section class="cn-page">'
                .'<table class="cn-top"><tr><td class="cn-logo"><img src="https://corporate.taxivaxi.com/images/300x300%20bai%20logo.png"></td><td class="cn-registration"><b>CIN No. '.$escape($creditNoteCin).'</b><br><b>GSTIN: '.$escape($bill['taxivaxi_gst_id']).'</b></td></tr><tr><td colspan="2"><div class="cn-brand-line"></div></td></tr></table>'
                .'<table class="cn-document"><tr><th colspan="2" class="cn-title">CREDIT NOTE</th></tr><tr><td width="62%" class="cn-party"><div class="cn-seller">'.$escape($sellerName).'<br>'.$sellerAddress.'</div><table class="cn-party-grid"><tr><td class="cn-party-label">Bill To</td><td class="cn-party-value">'.$escape($clientName).'</td></tr><tr><td class="cn-party-label">Address</td><td class="cn-party-value">'.$clientAddress.'</td></tr><tr><td class="cn-party-label">Client GSTIN</td><td class="cn-party-value">'.$escape($bill['client_gst_id']).'</td></tr></table></td>'
                .'<td width="38%" class="cn-meta"><div>Credit Note Date - '.$escape(date('d M Y',strtotime($note['credit_note_date']))).'</div><div>GSTIN - '.$escape($bill['taxivaxi_gst_id']).'</div><div>PAN No. - '.$escape($bill['taxivaxi_pan_no']).'</div><div>CIN No. - '.$escape($creditNoteCin).'</div><div>Credit Note No. - '.$escape($note['credit_note_number']).'</div><div>Bill Number - '.$escape($invoice).'</div><div>SAC Code - '.$escape($sac).'</div></td></tr></table>'
                .'<table class="cn-items"><colgroup><col style="width:29%"><col style="width:16%"><col style="width:22%"><col style="width:17%"><col style="width:16%"></colgroup><thead><tr><th>Particulars</th><th>Qty</th><th>Reimbursement Amount</th><th>Taxable Amount</th><th>Total Amount<br>(In Rs)</th></tr></thead><tbody>'.$body
                .'<tr><td colspan="2" class="summary-label">'.$summaryLabel.'</td><td class="number">'.$summaryReimbursement.'</td><td class="number">'.$summaryTaxable.'</td><td></td></tr>'.$taxRows
                .'<tr class="net"><td colspan="4">Net Invoice Amount</td><td class="number">'.$money($amount+$gst).'</td></tr></tbody></table>'
                .'<table class="cn-sign"><tr><td>For '.$escape($sellerName).'<span class="cn-signatory">Authorized Signatory</span></td></tr></table>'
                .'<table class="cn-bank"><tr><td>Bank Name</td><td>'.$escape($bankName).'</td></tr><tr><td>Beneficiary Name</td><td>'.$escape($beneficiary).'</td></tr><tr><td>Account Number</td><td>'.$escape($accountNumber).'</td></tr><tr><td>IFSC Code</td><td>'.$escape($ifsc).'</td></tr></table>'
                .'<div class="cn-footer"><div class="cn-footer-line"></div><div class="cn-footer-address">'.$sellerAddress.'</div></div></section>';
        }
        $html.='</body></html>';
        $creditNoteDirectory=$_SERVER['DOCUMENT_ROOT'].'/images/credit_notes';
        if (!is_dir($creditNoteDirectory) && !mkdir($creditNoteDirectory,0755,true)) throw new Exception('Unable to create Credit Note PDF directory.');
        $pdfData=array('name'=>'credit_note_'.$note['id'],'foldername'=>'credit_notes');
        $url=$this->createNewBillPDFVoucher($pdfData,$html);
        if (!$url) throw new Exception('Unable to generate Credit Note PDF.');
        return $url;
    }

    public function creditNoteBills()
    {
        $this->checkTaxivaxiAdmin($this->_request['access_token']);
        $status = isset($this->_request['status']) ? (int)$this->_request['status'] : 0;
        if (!in_array($status, array(2, 3, 4), true)) {
            $this->response($this->json(array('success'=>'0','error'=>'Valid Unpaid, Partial or Paid status is required.')),200);
        }
        $q = mysqli_query($this->db, "SELECT b.id,b.bill_reference_no,b.tax_invoice_id,b.reimbursement_invoice_id,b.bill_amount,
            a.corporate_name,be.entity_name FROM bills_offline b
            LEFT JOIN admins a ON a.id=b.admin_id LEFT JOIN billing_entities be ON be.id=b.billing_entity_id
            WHERE b.is_deleted=0 AND b.status='$status' ORDER BY b.bill_date DESC,b.id DESC");
        if (!$q) {
            $this->response($this->json(array('success'=>'0','error'=>mysqli_error($this->db))),200);
        }
        $rows = array();
        while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
        $this->response($this->json(array('success'=>'1','message'=>'','response'=>$rows)),200);
    }

    public function billDetails()
    {
        $this->checkTaxivaxiAdmin($this->_request['access_token']);
        try {
            $this->creditNoteTables();
            $bill=$this->creditNoteBill((int)$this->_request['bill_id']); $billId=(int)$bill['id'];
            $q=mysqli_query($this->db,"SELECT COALESCE(SUM(taxable_amount),0) taxable_amount,COALESCE(SUM(reimbursement_amount),0) reimbursement_amount,COALESCE(SUM(gst_amount),0) gst_amount FROM client_credit_notes WHERE bill_offline_id='$billId'");
            $used=$q?mysqli_fetch_assoc($q):array('taxable_amount'=>0,'reimbursement_amount'=>0,'gst_amount'=>0);
            $response=array('id'=>$billId,'bill_reference_no'=>$bill['bill_reference_no'],'tax_invoice_id'=>$bill['tax_invoice_id'],'reimbursement_invoice_id'=>$bill['reimbursement_invoice_id'],
                'corporate_name'=>$bill['corporate_name'],'entity_name'=>$bill['entity_name'],'services'=>$this->creditNoteServices($billId),'credit_notes'=>$this->creditNoteHistory($billId),
                'taxable_amount'=>max(0,(float)$bill['basic_value']-(float)$used['taxable_amount']),'reimbursement_amount'=>max(0,(float)$bill['reimbursement_amount']-(float)$used['reimbursement_amount']),
                'gst_amount'=>max(0,(float)$bill['total_tax']-(float)$used['gst_amount']));
            $this->response($this->json(array('success'=>'1','message'=>'','response'=>$response)),200);
        } catch (Exception $e) {
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
        }
    }

    public function creditNoteBillHistory()
    {
        $this->checkTaxivaxiAdmin($this->_request['access_token']);
        try {
            $this->creditNoteTables();
            $bill=$this->creditNoteBill((int)$this->_request['bill_id']);
            $billId=(int)$bill['id'];
            $this->response($this->json(array('success'=>'1','message'=>'','response'=>array(
                'bill'=>array('id'=>$billId,'bill_reference_no'=>$bill['bill_reference_no'],'tax_invoice_id'=>$bill['tax_invoice_id'],
                    'reimbursement_invoice_id'=>$bill['reimbursement_invoice_id'],'corporate_name'=>$bill['corporate_name'],'entity_name'=>$bill['entity_name']),
                'credit_notes'=>$this->creditNoteHistory($billId)
            ))),200);
        } catch (Exception $e) {
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
        }
    }

    public function createCreditNote()
    {
        $userId=$this->checkTaxivaxiAdmin($this->_request['access_token']);
        $billId=(int)$this->_request['bill_id']; $number=trim((string)$this->_request['credit_note_number']);
        $date=(string)$this->_request['credit_note_date']; $reason=trim((string)$this->_request['reason']);
        $cinNumber=trim((string)$this->_request['cin_number']);
        $rows=json_decode((string)$this->_request['services_json'],true);
        if (!$number||!$cinNumber||!$date||!$reason||!is_array($rows)||!count($rows)||!strtotime($date)||$date>date('Y-m-d')) {
            $this->response($this->json(array('success'=>'0','error'=>'Valid Credit Note No., CIN No., date, reason and service details are required.')),200);
        }
        try {
            $this->creditNoteTables(); mysqli_begin_transaction($this->db); $bill=$this->creditNoteBill($billId,true);
            $eligibleServices=array();
            foreach ($this->creditNoteServices($billId) as $eligibleService) $eligibleServices[(int)$eligibleService['service_type_id']]=$eligibleService;
            $taxable=0; $reimbursement=0; $gst=0; $clean=array(); $rowTotals=array(); $selectedCreditType=null;
            foreach ($rows as $row) {
                $serviceTypeId=(int)$row['service_type_id']; $service=trim((string)$row['service_name']); $creditType=(string)$row['credit_type'];
                $t=round((float)$row['taxable_amount'],2); $r=round((float)$row['reimbursement_amount'],2); $g=round((float)$row['gst_amount'],2);
                if (!$serviceTypeId||!isset($eligibleServices[$serviceTypeId])||$service===''||!in_array($creditType,array('taxable','reimbursement'),true)||$t<0||$r<0||$g<0) throw new Exception('Every service requires a valid billed service and Credit Type.');
                if ($selectedCreditType===null) $selectedCreditType=$creditType;
                if ($selectedCreditType!==$creditType) throw new Exception('One Credit Note can have only one Credit Type. Select either Taxable or Reimbursement.');
                $service=$eligibleServices[$serviceTypeId]['service_name'];
                if ($creditType==='taxable') $r=0; else { $t=0; $g=0; }
                if ($g>0 && $t<=0) throw new Exception($service.' GST Credit requires a Taxable Credit amount.');
                if ($t+$r+$g<=0) continue; $taxable+=$t; $reimbursement+=$r; $gst+=$g;
                if (!isset($rowTotals[$serviceTypeId])) $rowTotals[$serviceTypeId]=array('taxable_amount'=>0,'reimbursement_amount'=>0,'gst_amount'=>0);
                $rowTotals[$serviceTypeId]['taxable_amount']+=$t; $rowTotals[$serviceTypeId]['reimbursement_amount']+=$r; $rowTotals[$serviceTypeId]['gst_amount']+=$g;
                $eligible=$eligibleServices[$serviceTypeId]; $originalGst=(float)$eligible['cgst_amount']+(float)$eligible['sgst_amount']+(float)$eligible['igst_amount'];
                if ((float)$eligible['igst_amount']>0) { $cgst=0; $sgst=0; $igst=$g; }
                else { $cgst=$originalGst>0?round($g*(float)$eligible['cgst_amount']/$originalGst,2):0; $sgst=round($g-$cgst,2); $igst=0; }
                $clean[]=array('service_type_id'=>$serviceTypeId,'service_name'=>$service,'credit_type'=>$creditType,
                    'quantity'=>$eligible['quantity'],'sac_code'=>$eligible['sac_code'],'taxable_amount'=>$t,'reimbursement_amount'=>$r,'gst_amount'=>$g,
                    'cgst_amount'=>$cgst,'sgst_amount'=>$sgst,'igst_amount'=>$igst,'cgst_tax'=>$eligible['cgst_tax'],'sgst_tax'=>$eligible['sgst_tax'],'igst_tax'=>$eligible['igst_tax']);
            }
            foreach ($rowTotals as $serviceTypeId=>$rowTotal) {
                $eligible=$eligibleServices[$serviceTypeId];
                if ($rowTotal['taxable_amount']>(float)$eligible['taxable_amount']+.001||$rowTotal['reimbursement_amount']>(float)$eligible['reimbursement_amount']+.001||$rowTotal['gst_amount']>(float)$eligible['gst_amount']+.001) {
                    throw new Exception($eligible['service_name'].' Credit Note exceeds its remaining eligible amount.');
                }
            }
            $taxable=round($taxable,2); $reimbursement=round($reimbursement,2); $gst=round($gst,2);
            if (!count($clean)) throw new Exception('Enter a Credit Note amount for at least one service.');
            $q=mysqli_query($this->db,"SELECT COALESCE(SUM(taxable_amount),0) taxable_amount,COALESCE(SUM(reimbursement_amount),0) reimbursement_amount,COALESCE(SUM(gst_amount),0) gst_amount FROM client_credit_notes WHERE bill_offline_id='$billId' FOR UPDATE");
            if (!$q) throw new Exception('Unable to verify earlier Credit Notes.'); $used=mysqli_fetch_assoc($q);
            if ($taxable>max(0,(float)$bill['basic_value']-(float)$used['taxable_amount'])+.001||$reimbursement>max(0,(float)$bill['reimbursement_amount']-(float)$used['reimbursement_amount'])+.001||$gst>max(0,(float)$bill['total_tax']-(float)$used['gst_amount'])+.001) throw new Exception('Credit Note exceeds the remaining eligible amount.');
            $invoiceNumber=trim((string)$this->_request['invoice_number']);
            $expectedInvoice=$selectedCreditType==='taxable'?$bill['tax_invoice_id']:$bill['reimbursement_invoice_id'];
            if ($expectedInvoice!==null && $expectedInvoice!=='' && $invoiceNumber!==$expectedInvoice) throw new Exception('Selected invoice does not match the Credit Type.');
            $no=mysqli_real_escape_string($this->db,$number); $dt=mysqli_real_escape_string($this->db,$date); $why=mysqli_real_escape_string($this->db,$reason); $invoice=mysqli_real_escape_string($this->db,$invoiceNumber);
            $type=$selectedCreditType; $total=round($taxable+$reimbursement+$gst,2);
            if (!mysqli_query($this->db,"INSERT INTO client_credit_notes(bill_offline_id,credit_note_number,credit_note_date,invoice_number,note_type,taxable_amount,reimbursement_amount,gst_amount,total_amount,reason,created_by) VALUES('$billId','$no','$dt','$invoice','$type','$taxable','$reimbursement','$gst','$total','$why','$userId')")) throw new Exception(mysqli_errno($this->db)==1062?'Credit Note Number already exists.':mysqli_error($this->db));
            $id=mysqli_insert_id($this->db);
            foreach ($clean as $row) {
                $service=mysqli_real_escape_string($this->db,$row['service_name']); $sac=mysqli_real_escape_string($this->db,$row['sac_code']); $quantity=(float)$row['quantity'];
                $serviceTypeId=(int)$row['service_type_id']; $creditType=mysqli_real_escape_string($this->db,$row['credit_type']);
                if (!mysqli_query($this->db,"INSERT INTO client_credit_note_services(credit_note_id,service_type_id,service_name,credit_type,quantity,sac_code,taxable_amount,reimbursement_amount,gst_amount,cgst_amount,sgst_amount,igst_amount) VALUES('$id','$serviceTypeId','$service','$creditType','$quantity','$sac','{$row['taxable_amount']}','{$row['reimbursement_amount']}','{$row['gst_amount']}','{$row['cgst_amount']}','{$row['sgst_amount']}','{$row['igst_amount']}')")) throw new Exception(mysqli_error($this->db));
            }
            $note=array('id'=>$id,'credit_note_number'=>$number,'credit_note_date'=>$date,'invoice_number'=>$invoiceNumber,'cin_number'=>$cinNumber,'taxable_amount'=>$taxable,'reimbursement_amount'=>$reimbursement,'reason'=>$reason);
            $url=$this->creditNotePdf($note,$bill,$clean); $safeUrl=mysqli_real_escape_string($this->db,$url);
            if (!mysqli_query($this->db,"UPDATE client_credit_notes SET pdf_url='$safeUrl' WHERE id='$id'")) throw new Exception(mysqli_error($this->db));
            $logDetails=mysqli_real_escape_string($this->db,json_encode(array('credit_note_number'=>$number,'invoice_number'=>$invoiceNumber,'cin_number'=>$cinNumber,'total_amount'=>$total,'pdf_url'=>$url,'services'=>$clean)));
            if (!mysqli_query($this->db,"INSERT INTO client_credit_note_logs(credit_note_id,bill_offline_id,action,action_by,details) VALUES('$id','$billId','generated','$userId','$logDetails')")) throw new Exception(mysqli_error($this->db));
            mysqli_commit($this->db);
            $this->response($this->json(array('success'=>'1','message'=>'Credit Note generated successfully.','response'=>array('id'=>$id,'pdf_url'=>$url,'total_amount'=>$total))),200);
        } catch (Exception $e) {
            mysqli_rollback($this->db); $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
        }
    }
    
    // Recent ledger, receipt, DSC and offline-bill APIs are maintained in
    // billing_recent_apis.php via BillingRecentApis.


}

// Initiiate Library
$api = new Billing();
$api->processApi();
